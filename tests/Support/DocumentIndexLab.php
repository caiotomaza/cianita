<?php

namespace Tests\Support;

use App\Support\Experimental\Search\DocumentTextCandidate;
use App\Support\Experimental\Search\SearchTextCandidate;
use App\Support\VaultMembership;
use PDO;
use RuntimeException;

/** Somente fixtures PostgreSQL descartáveis; não é serviço de busca operacional. */
final class DocumentIndexLab
{
    public function __construct(private readonly PDO $db)
    {
        $this->guard();
    }

    private function guard(): void
    {
        if (getenv('CI') !== 'true' || getenv('CIANITA_SEARCH_LAB') !== '1'
            || $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'pgsql' || ! $this->db->inTransaction()
            || $this->db->query('SELECT current_database()')->fetchColumn() !== 'cianita_test') {
            throw new RuntimeException('Banco descartável obrigatório.');
        }
    }

    public function install(): void
    {
        $this->guard();
        $this->db->exec(<<<'SQL'
            SET LOCAL statement_timeout = '2s';
            CREATE TEMP TABLE document_sources_lab (
                id uuid PRIMARY KEY, vault_id bigint NOT NULL, source_key char(64) NOT NULL,
                state text NOT NULL, format text NOT NULL, metadata jsonb NOT NULL
            ) ON COMMIT DROP;
            CREATE TEMP TABLE document_index_lab (
                id uuid PRIMARY KEY, vault_id bigint NOT NULL, source_key char(64) NOT NULL,
                format text NOT NULL, text_sha256 char(64) NOT NULL, state text NOT NULL,
                snippet text NOT NULL, vector tsvector NOT NULL
            ) ON COMMIT DROP;
            CREATE INDEX document_vector_lab ON document_index_lab USING gin (vector);
            SQL);
    }

    /** Fonte sintética, substitui o modelo de originais ainda inexistente. */
    public function fixture(array $source): void
    {
        $key = DocumentTextCandidate::key($source);
        if ($key === null) {
            throw new RuntimeException('Fixture inválida.');
        }
        $this->execute(<<<'SQL'
            INSERT INTO pg_temp.document_sources_lab (id, vault_id, source_key, state, format, metadata)
            VALUES (?, ?, ?, ?, ?, CAST(? AS jsonb))
            ON CONFLICT (id) DO UPDATE SET vault_id = EXCLUDED.vault_id, source_key = EXCLUDED.source_key,
                state = EXCLUDED.state, format = EXCLUDED.format, metadata = EXCLUDED.metadata
            SQL, [$source['id'], $source['vault_id'], $key, $source['state'], $source['format'], json_encode($source, JSON_THROW_ON_ERROR)]);
    }

    private function acl(int $actor, array $scope): array
    {
        $vaults = implode(', ', array_fill(0, count($scope), '?'));
        $roles = VaultMembership::rolesFor('view');
        $roleSlots = implode(', ', array_fill(0, count($roles), '?'));
        $sql = <<<SQL
            d.state = 'committed' AND d.vault_id IN ($vaults)
            AND EXISTS (SELECT 1 FROM users u WHERE u.id = ?)
            AND (v.owner_id = ? OR EXISTS (SELECT 1 FROM vault_user m
                WHERE m.vault_id = d.vault_id AND m.user_id = ? AND m.role IN ($roleSlots)))
            SQL;

        return [$sql, [...$scope, $actor, $actor, $actor, ...$roles]];
    }

    private function execute(string $sql, array $bindings): \PDOStatement
    {
        $this->guard();
        $statement = $this->db->prepare($sql);
        foreach ($bindings as $i => $value) {
            $statement->bindValue($i + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->execute();

        return $statement;
    }

    /** Checagem no início; nenhuma ACL é persistida na projeção. */
    public function start(int $actor, array $vaults, string $id): ?array
    {
        $scope = SearchTextCandidate::scope($vaults);
        if ($actor < 1 || $scope === null || preg_match('/\A[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\z/', $id) !== 1) {
            return null;
        }
        [$acl, $bindings] = $this->acl($actor, $scope);
        $row = $this->execute("SELECT d.metadata, d.source_key FROM pg_temp.document_sources_lab d JOIN vaults v ON v.id = d.vault_id WHERE d.id = ? AND $acl", [$id, ...$bindings])->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }
        $source = json_decode($row['metadata'], true, 512, JSON_THROW_ON_ERROR);

        return DocumentTextCandidate::key($source) === $row['source_key'] ? $source : null;
    }

    /** Revalida fonte e ACL também no statement de publicação. */
    public function publish(int $actor, array $vaults, string $id, array $output): bool
    {
        $source = $this->start($actor, $vaults, $id);
        if ($source === null) {
            return false;
        }
        $row = DocumentTextCandidate::project($source, $output, true, true, true);
        if ($row === null) {
            return false;
        }
        [$acl, $bindings] = $this->acl($actor, SearchTextCandidate::scope($vaults));
        $sql = <<<SQL
            INSERT INTO pg_temp.document_index_lab (id, vault_id, source_key, format, text_sha256, state, snippet, vector)
            SELECT d.id, d.vault_id, d.source_key, d.format, ?, ?, ?,
                to_tsvector('pg_catalog.portuguese', CAST(? AS text))
            FROM pg_temp.document_sources_lab d JOIN vaults v ON v.id = d.vault_id
            WHERE d.id = ? AND d.source_key = ? AND $acl
            ON CONFLICT (id) DO UPDATE SET vault_id = EXCLUDED.vault_id, source_key = EXCLUDED.source_key,
                format = EXCLUDED.format, text_sha256 = EXCLUDED.text_sha256, state = EXCLUDED.state,
                snippet = EXCLUDED.snippet, vector = EXCLUDED.vector
            SQL;

        return $this->execute($sql, [$row['text_sha256'], $row['state'], $row['snippet'], $row['text_fold'], $id, $row['key'], ...$bindings])->rowCount() === 1;
    }

    /** Rebuild em savepoint: lote inválido não substitui a geração anterior. */
    public function rebuild(int $actor, array $scope, array $outputs): bool
    {
        $this->guard();
        $scope = SearchTextCandidate::scope($scope);
        if ($actor < 1 || $outputs === [] || count($outputs) > 32 || $scope === null) {
            return false;
        }
        $this->db->exec('SAVEPOINT document_rebuild_lab');
        try {
            [$acl, $bindings] = $this->acl($actor, $scope);
            $this->execute("DELETE FROM pg_temp.document_index_lab i USING pg_temp.document_sources_lab d, vaults v WHERE i.id = d.id AND i.vault_id = d.vault_id AND v.id = d.vault_id AND $acl", $bindings);
            foreach ($outputs as $id => $output) {
                if (! is_string($id) || ! is_array($output) || ! $this->publish($actor, $scope, $id, $output)) {
                    throw new RuntimeException('Lote recusado.');
                }
            }
            $this->db->exec('RELEASE SAVEPOINT document_rebuild_lab');

            return true;
        } catch (\Throwable) {
            $this->db->exec('ROLLBACK TO SAVEPOINT document_rebuild_lab');
            $this->db->exec('RELEASE SAVEPOINT document_rebuild_lab');

            return false;
        }
    }

    /** Filtro, total, ranking e snippet na mesma instrução; índice não concede acesso. */
    public function search(int $actor, array $vaults, string $query, ?string $format = null): ?array
    {
        $scope = SearchTextCandidate::scope($vaults);
        $term = SearchTextCandidate::query($query);
        if ($actor < 1 || $scope === null || $term === null || ($format !== null && ! in_array($format, ['pdf', 'docx', 'xlsx'], true))) {
            return null;
        }
        [$acl, $bindings] = $this->acl($actor, $scope);
        $filter = $format === null ? '' : ' AND d.format = ?';
        $sql = <<<SQL
            WITH q AS (SELECT plainto_tsquery('pg_catalog.portuguese', CAST(? AS text)) AS term),
            matched AS MATERIALIZED (
                SELECT i.id, i.vault_id, i.format, i.snippet, i.vector
                FROM pg_temp.document_index_lab i
                JOIN pg_temp.document_sources_lab d ON d.id = i.id AND d.vault_id = i.vault_id
                    AND d.source_key = i.source_key AND d.format = i.format
                JOIN vaults v ON v.id = d.vault_id
                WHERE $acl AND i.state = 'ready' AND i.vector @@ (SELECT term FROM q)$filter
            ), ranked AS (
                SELECT id, vault_id, format, snippet, ts_rank(vector, (SELECT term FROM q)) AS score
                FROM matched ORDER BY score DESC, id LIMIT 20
            )
            SELECT (SELECT count(*) FROM matched) AS total,
                COALESCE((SELECT jsonb_agg(to_jsonb(ranked) - 'score' ORDER BY score DESC, id) FROM ranked), '[]'::jsonb) AS hits
            SQL;
        $result = $this->execute($sql, [$term, ...$bindings, ...($format === null ? [] : [$format])])->fetch(PDO::FETCH_ASSOC);

        return ['total' => (int) $result['total'], 'hits' => json_decode($result['hits'], true, 512, JSON_THROW_ON_ERROR)];
    }
}
