<?php

namespace App\Support\Experimental\Search;

use App\Support\VaultMembership;
use PDO;
use RuntimeException;

/**
 * Laboratório PostgreSQL somente com transação e tabela temporária.
 * Não ligar a HTTP, jobs, cache, dados reais ou conexão de produção.
 */
final class PostgresSearchCandidate
{
    public function __construct(private readonly PDO $db)
    {
        $this->guard();
    }

    private function guard(): void
    {
        if (getenv('CI') !== 'true' || getenv('CIANITA_SEARCH_LAB') !== '1' || $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'pgsql'
            || ! $this->db->inTransaction()) {
            throw new RuntimeException('Laboratório PostgreSQL descartável obrigatório.');
        }
    }

    public function install(): void
    {
        $this->guard();
        $this->db->exec("SET LOCAL statement_timeout = '2s'");
        $this->db->exec(<<<'SQL'
            CREATE TEMP TABLE cianita_search_candidate (
                id uuid PRIMARY KEY, vault_id bigint NOT NULL, version integer NOT NULL,
                revision_id uuid NOT NULL, sha256 char(64) NOT NULL, title text NOT NULL,
                title_fold text NOT NULL, snippet text NOT NULL, vector tsvector NOT NULL
            ) ON COMMIT DROP;
            CREATE INDEX cianita_search_vector ON cianita_search_candidate USING gin (vector);
            CREATE INDEX cianita_search_scope ON cianita_search_candidate (vault_id, id);
            SQL);
    }

    /** Recebe somente projeções internas verificadas; a origem não é o cliente. */
    public function rebuild(array $rows): void
    {
        $this->guard();
        if (! array_is_list($rows) || count($rows) > 2000) {
            throw new RuntimeException('Limite experimental de reconstrução.');
        }
        $bytes = 0;
        foreach ($rows as $row) {
            foreach (['title_fold', 'metadata', 'body_fold', 'snippet'] as $field) {
                if (! is_string($row[$field] ?? null)) {
                    throw new RuntimeException('Projeção experimental inválida.');
                }
                $bytes += strlen($row[$field]);
            }
            if ($bytes > 8 * 1024 * 1024) {
                throw new RuntimeException('Limite experimental de reconstrução.');
            }
        }
        $this->db->exec('SAVEPOINT cianita_search_rebuild');
        try {
            $this->db->exec('DELETE FROM pg_temp.cianita_search_candidate');
            $insert = $this->db->prepare(<<<'SQL'
                INSERT INTO pg_temp.cianita_search_candidate
                    (id, vault_id, version, revision_id, sha256, title, title_fold, snippet, vector)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?,
                    setweight(to_tsvector('pg_catalog.portuguese', CAST(? AS text)), 'A') ||
                    setweight(to_tsvector('pg_catalog.portuguese', CAST(? AS text)), 'B') ||
                    setweight(to_tsvector('pg_catalog.portuguese', CAST(? AS text)), 'D'))
                SQL);
            foreach ($rows as $row) {
                $insert->execute([
                    $row['id'], $row['vault_id'], $row['version'], $row['revision_id'], $row['sha256'],
                    $row['title'], $row['title_fold'], $row['snippet'], $row['title_fold'], $row['metadata'], $row['body_fold'],
                ]);
            }
            $this->db->exec('ANALYZE pg_temp.cianita_search_candidate');
            $this->db->exec('RELEASE SAVEPOINT cianita_search_rebuild');
        } catch (\Throwable) {
            $this->db->exec('ROLLBACK TO SAVEPOINT cianita_search_rebuild');
            $this->db->exec('RELEASE SAVEPOINT cianita_search_rebuild');
            throw new RuntimeException('Reconstrução experimental não confirmada.');
        }
    }

    /** ACL direta atual em cada statement, nunca a partir do índice. */
    private function visibleSql(int $scopes): string
    {
        $placeholders = implode(', ', array_fill(0, $scopes, '?'));
        $roles = implode(', ', array_fill(0, count(VaultMembership::rolesFor('view')), '?'));

        return <<<SQL
            FROM pg_temp.cianita_search_candidate i
            JOIN notes n ON n.id = i.id AND n.vault_id = i.vault_id
                AND n.version = i.version AND n.revision_id = i.revision_id AND n.title = i.title
            JOIN note_revisions r ON r.id = n.revision_id AND r.note_id = n.id
                AND r.vault_id = n.vault_id AND r.sha256 = i.sha256 AND r.title = n.title
                AND r.status = 'committed' AND r.version BETWEEN 1 AND n.version
            JOIN vaults v ON v.id = n.vault_id
            WHERE n.deleted_at IS NULL AND n.version >= 1
                AND n.vault_id IN ($placeholders)
                AND EXISTS (SELECT 1 FROM users u WHERE u.id = ?)
                AND (v.owner_id = ? OR EXISTS (
                    SELECT 1 FROM vault_user m
                    WHERE m.vault_id = v.id AND m.user_id = ? AND m.role IN ($roles)
                ))
            SQL;
    }

    private function bindings(array $scope, int $actor): array
    {
        return [...$scope, $actor, $actor, $actor, ...VaultMembership::rolesFor('view')];
    }

    private function plan(int $actor, array $vaults, string $query, int $offset, int $limit): ?array
    {
        $scope = SearchTextCandidate::scope($vaults);
        $text = SearchTextCandidate::query($query);
        if ($actor < 1 || $scope === null || $text === null || ! SearchTextCandidate::pagination($offset, $limit)) {
            return null;
        }
        $visible = $this->visibleSql(count($scope));
        $sql = <<<SQL
            WITH q AS (SELECT plainto_tsquery('pg_catalog.portuguese', CAST(? AS text)) AS term),
            matched AS MATERIALIZED (
                SELECT i.id, i.vault_id, i.version, i.title, i.snippet, i.vector
                $visible
                AND i.vector @@ (SELECT term FROM q)
            ), ranked AS (
                SELECT id, vault_id, version, title, snippet,
                    ts_rank(vector, (SELECT term FROM q)) AS score
                FROM matched ORDER BY score DESC, id ASC LIMIT ? OFFSET ?
            )
            SELECT (SELECT count(*) FROM matched) AS total,
                COALESCE((SELECT jsonb_agg(to_jsonb(ranked) - 'score' ORDER BY score DESC, id ASC) FROM ranked), '[]'::jsonb) AS hits
            SQL;

        return [$sql, [$text, ...$this->bindings($scope, $actor), $limit, $offset]];
    }

    private function execute(string $sql, array $bindings): array
    {
        $this->guard();
        $statement = $this->db->prepare($sql);
        foreach ($bindings as $index => $value) {
            $statement->bindValue($index + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function search(int $actor, array $vaults, string $query, int $offset = 0, int $limit = 20): ?array
    {
        $plan = $this->plan($actor, $vaults, $query, $offset, $limit);
        if ($plan === null) {
            return null;
        }
        $result = $this->execute(...$plan)[0];

        return ['total' => (int) $result['total'], 'hits' => json_decode($result['hits'], true, 512, JSON_THROW_ON_ERROR)];
    }

    public function suggest(int $actor, array $vaults, string $prefix): ?array
    {
        $scope = SearchTextCandidate::scope($vaults);
        $text = SearchTextCandidate::query($prefix);
        if ($actor < 1 || $scope === null || $text === null) {
            return null;
        }
        $visible = $this->visibleSql(count($scope));
        $sql = <<<SQL
            SELECT DISTINCT i.title $visible
            AND i.title_fold LIKE ? ESCAPE '!'
            ORDER BY i.title LIMIT 10
            SQL;

        return array_column($this->execute($sql, [...$this->bindings($scope, $actor), SearchTextCandidate::prefix($text)]), 'title');
    }

    /** EXPLAIN sem executar a consulta; não retornar plano com termos reais. */
    public function explain(int $actor, array $vaults, string $query): ?array
    {
        $plan = $this->plan($actor, $vaults, $query, 0, 20);

        return $plan === null ? null : $this->execute('EXPLAIN (FORMAT JSON) '.$plan[0], $plan[1]);
    }
}
