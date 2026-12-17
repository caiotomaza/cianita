<?php

namespace App\Services\Notes;

use App\Models\Folder;
use App\Models\User;
use App\Models\Vault;
use App\Services\Identity\AccessResolver;
use App\Support\NoteReference;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class FolderService
{
    public function overview(User $actor, int $vaultId): array
    {
        return $this->locked($actor, $vaultId, false, function (Vault $vault) use ($actor): array {
            $rows = $this->rows($vault);
            $this->paths($vault, $rows);
            $owner = $vault->owner_id === $actor->id;
            $snapshot = AccessResolver::snapshot($actor, $vault->id);
            abort_if($snapshot === null, 403);
            $visible = [];
            foreach ($rows as $row) {
                if ((! $row['archived'] || $owner) && AccessResolver::scopeAllows($snapshot, 'read', $row['id'])) {
                    $visible[$row['id']] = $row;
                }
            }
            $folders = [];
            foreach ($visible as $row) {
                if ($row['archived'] && ! $owner) {
                    continue;
                }
                unset($row['name_key']);
                $parts = [$row['name']];
                $parent = $row['parent_id'];
                while ($parent !== null && isset($visible[$parent])) {
                    array_unshift($parts, $visible[$parent]['name']);
                    $parent = $visible[$parent]['parent_id'];
                }
                if ($row['parent_id'] !== null && ! isset($visible[$row['parent_id']])) {
                    $row['parent_id'] = null;
                }
                $folders[] = $row + ['path' => implode('/', $parts), 'can_create' => ! $row['archived'] && AccessResolver::scopeAllows($snapshot, 'create', $row['id']),
                    'can_share' => ! $row['archived'] && AccessResolver::scopeAllows($snapshot, 'share', $row['id'])];
            }

            return ['vault_id' => $vault->id, 'vault_name' => $snapshot['name'], 'tree_version' => $owner ? (int) $vault->tree_version : null,
                'can_manage' => $owner, 'folders' => $folders,
                'notes' => AccessResolver::filterNotes($vault->notes()->getQuery()->where('version', '>=', 1), $snapshot, 'read')->orderBy('title')->get(['id', 'title', 'folder_id', 'version'])];
        });
    }

    public function renameVault(User $actor, int $vaultId, string $name, int $version): array
    {
        return $this->locked($actor, $vaultId, true, function (Vault $vault) use ($name, $version): array {
            $this->expectTree($vault, $version);
            $vault->name = $name;
            $this->bump($vault);

            return ['vault_id' => $vault->id, 'name' => $vault->name, 'tree_version' => (int) $vault->tree_version];
        });
    }

    public function create(User $actor, int $vaultId, array $data): Folder
    {
        return $this->locked($actor, $vaultId, true, function (Vault $vault) use ($data): Folder {
            $this->expectTree($vault, (int) $data['tree_version']);
            $rows = $this->rows($vault);
            $parent = isset($data['parent_id']) ? (int) $data['parent_id'] : null;
            $this->activeParent($rows, $parent);
            $name = $this->name($data['name']);
            $folder = Folder::query()->create(['vault_id' => $vault->id, 'parent_id' => $parent, 'name' => $name,
                'name_key' => FolderNames::key($name), 'version' => 1]);
            $this->paths($vault, $this->rows($vault));
            $this->bump($vault);

            return $folder;
        });
    }

    public function action(User $actor, int $vaultId, int $folderId, string $action, array $data): array
    {
        return $this->locked($actor, $vaultId, true, function (Vault $vault) use ($folderId, $action, $data): array {
            $this->expectTree($vault, (int) $data['tree_version']);
            if (in_array($action, ['move', 'archive', 'restore'], true)) {
                $this->requireUniformAudience($vault);
            }
            $folder = Folder::query()->where('vault_id', $vault->id)->whereKey($folderId)->lockForUpdate()->firstOrFail();
            abort_unless($folder->version === (int) $data['version'], 409, 'Versão da pasta desatualizada.');
            $rows = $this->rows($vault);
            $before = $this->paths($vault, $rows);
            $index = array_search($folderId, array_column($rows, 'id'), true);
            abort_if($index === false, 503);
            if ($action === 'archive') {
                abort_if($folder->archived_at !== null, 409);
                $descendants = array_keys(array_filter($before, fn (string $path, int $id): bool => $id === $folderId || str_starts_with($path, $before[$folderId].'/'), ARRAY_FILTER_USE_BOTH));
                $batch = (string) \Illuminate\Support\Str::uuid();
                $time = now();
                $notes = $vault->notes()->whereIn('folder_id', $descendants)->lockForUpdate()->get();
                $storage = app(NoteWriteService::class);
                foreach ($notes as $note) {
                    abort_if($note->version < 1 || $note->version >= 2147483647 || $storage->hasPending($note), 409, 'Há gravações pendentes na pasta.');
                    $storage->read($note);
                }
                abort_if(Folder::query()->whereIn('id', $descendants)->whereNull('archived_at')->where('version', '>=', 2147483647)->exists(), 409);
                DB::table('notes')->where('vault_id', $vault->id)->whereIn('folder_id', $descendants)->whereNull('deleted_at')
                    ->update(['deleted_at' => $time, 'trash_batch' => $batch, 'version' => DB::raw('version + 1'), 'updated_at' => $time]);
                DB::table('folders')->where('vault_id', $vault->id)->whereIn('id', $descendants)->where('id', '!=', $folderId)->whereNull('archived_at')
                    ->update(['archived_at' => $time, 'trash_batch' => $batch, 'version' => DB::raw('version + 1'), 'updated_at' => $time]);
                $folder->archived_at = $time;
                $folder->trash_batch = $batch;
            } elseif ($action === 'restore') {
                abort_if($folder->archived_at === null, 409);
                abort_if(TrashRetention::expired($folder->archived_at), 410, 'Prazo de restauração encerrado.');
                $this->activeParent($rows, $folder->parent_id);
                if ($folder->trash_batch !== null) {
                    $batch = $folder->trash_batch;
                    $notes = \App\Models\Note::onlyTrashed()->where('vault_id', $vault->id)->where('trash_batch', $batch)->lockForUpdate()->get();
                    $storage = app(NoteWriteService::class);
                    foreach ($notes as $note) {
                        abort_if($note->version >= 2147483647 || $storage->hasPending($note), 409);
                        $storage->read($note);
                    }
                    abort_if(Folder::query()->where('vault_id', $vault->id)->where('trash_batch', $batch)->where('version', '>=', 2147483647)->exists(), 409);
                    DB::table('folders')->where('vault_id', $vault->id)->where('trash_batch', $batch)->where('id', '!=', $folderId)
                        ->update(['archived_at' => null, 'trash_batch' => null, 'version' => DB::raw('version + 1'), 'updated_at' => now()]);
                    DB::table('notes')->where('vault_id', $vault->id)->where('trash_batch', $batch)
                        ->update(['deleted_at' => null, 'trash_batch' => null, 'version' => DB::raw('version + 1'), 'updated_at' => now()]);
                }
                $folder->archived_at = null;
                $folder->trash_batch = null;
            } else {
                abort_if($folder->archived_at !== null, 409);
                if ($action === 'rename') {
                    $folder->name = $this->name($data['name']);
                    $folder->name_key = FolderNames::key($folder->name);
                } elseif ($action === 'move') {
                    $parent = isset($data['parent_id']) ? (int) $data['parent_id'] : null;
                    $this->activeParent($rows, $parent);
                    $folder->parent_id = $parent;
                } else {
                    abort(404);
                }
                $rows[$index]['name'] = $folder->name;
                $rows[$index]['parent_id'] = $folder->parent_id;
                $rows[$index]['name_key'] = $folder->name_key;
                $after = $this->paths($vault, $rows);
                // A ACL vigente é uniforme por cofre. Não há alteração de audiência,
                // nem reescrita de links. Prévia não publica nem modifica estado.
                $impact = ['from' => $before[$folderId], 'to' => $after[$folderId],
                    'changed_paths' => count(array_filter($after, fn (string $path, int $id): bool => $path !== $before[$id], ARRAY_FILTER_USE_BOTH)),
                    'warning' => 'Referências Markdown podem precisar de ajuste; nenhum link será reescrito.'];
                if (! ($data['confirm'] ?? false)) {
                    return ['preview' => $impact, 'tree_version' => (int) $vault->tree_version, 'version' => $folder->version];
                }
            }
            abort_if($folder->version >= 2147483647, 409);
            $folder->version++;
            $folder->save();
            $this->paths($vault, $this->rows($vault));
            $this->bump($vault);

            return ['folder' => $folder, 'tree_version' => (int) $vault->tree_version];
        });
    }

    public function moveNote(User $actor, int $vaultId, string $reference, array $data): array
    {
        return $this->locked($actor, $vaultId, true, function (Vault $vault) use ($reference, $data): array {
            $this->expectTree($vault, (int) $data['tree_version']);
            $id = NoteReference::canonicalUuid($reference);
            abort_if($id === null, 404);
            $note = $vault->notes()->whereKey($id)->where('version', '>=', 1)->lockForUpdate()->firstOrFail();
            abort_unless($note->version === (int) $data['version'], 409, 'Versão da nota desatualizada.');
            $storage = app(NoteWriteService::class);
            abort_if($note->revision_id === null || $storage->hasPending($note) || $note->version >= 2147483647, 409, 'Nota requer reconciliação ou migração.');
            $rows = $this->rows($vault);
            $parent = isset($data['parent_id']) ? (int) $data['parent_id'] : null;
            $this->activeParent($rows, $parent);
            $this->requireSameNoteAudience($vault, $note->folder_id, $parent);
            $paths = $this->paths($vault, $rows);
            $storage->read($note);
            if (! ($data['confirm'] ?? false)) {
                return ['preview' => ['from' => $note->folder_id === null ? 'Raiz' : $paths[$note->folder_id],
                    'to' => $parent === null ? 'Raiz' : $paths[$parent],
                    'warning' => 'Nenhum link ou arquivo Markdown será alterado.'],
                    'tree_version' => (int) $vault->tree_version, 'version' => $note->version];
            }
            if ($note->folder_id !== $parent) {
                $note->folder_id = $parent;
                $note->version++;
                $note->save();
                $this->bump($vault);
            }

            return ['note' => $note, 'tree_version' => (int) $vault->tree_version];
        });
    }

    private function locked(User $actor, int $vaultId, bool $write, Closure $callback): mixed
    {
        try {
            return DB::transaction(function () use ($actor, $vaultId, $write, $callback): mixed {
                $vault = AccessResolver::lock($actor, $vaultId, $write ? 'transfer' : 'read', ! $write);

                return $callback($vault);
            });
        } catch (QueryException $error) {
            // Não divulgar SQL, bindings ou nomes privados.
            abort(in_array((string) $error->getCode(), ['23505', '23514', '23503', '23000'], true) ? 409 : 503,
                'Operação de árvore não confirmada.');
        }
    }

    private function requireSameNoteAudience(Vault $vault, ?int $source, ?int $destination): void
    {
        // O lock de identidade/cofre estabiliza a audiência; só capacidades
        // da nota, não poderes administrativos do cofre, participam da comparação.
        $content = ['read', 'download', 'write', 'archive', 'restore'];
        foreach (User::query()->where('is_active', true)->orderBy('id')->cursor() as $actor) {
            $snapshot = AccessResolver::snapshot($actor, $vault->id);
            foreach ($content as $ability) {
                abort_if(AccessResolver::scopeAllows($snapshot, $ability, $source) !== AccessResolver::scopeAllows($snapshot, $ability, $destination),
                    409, 'Movimento altera audiência; nenhuma alteração aplicada.');
            }
        }
    }

    private function requireUniformAudience(Vault $vault): void
    {
        abort_if(DB::table('acl_grants')->where('vault_id', $vault->id)->whereNotNull('folder_id')->whereNull('revoked_at')->exists(),
            409, 'Operação exige comparação de audiência da subárvore; nenhuma alteração aplicada.');
    }

    private function rows(Vault $vault): array
    {
        return Folder::query()->where('vault_id', $vault->id)->orderBy('id')->limit(FolderNames::MAX_NODES + 1)->get()
            ->map(fn (Folder $folder): array => ['id' => $folder->id, 'vault_id' => $folder->vault_id,
                'parent_id' => $folder->parent_id, 'name' => $folder->name, 'name_key' => $folder->name_key,
                'version' => $folder->version, 'archived' => $folder->archived_at !== null])->all();
    }

    private function paths(Vault $vault, array $rows): array
    {
        $paths = FolderNames::paths($vault->id, $rows);
        abort_if($paths === null, 409, 'Árvore inválida, colisão de nomes ou limite defensivo.');
        foreach ($rows as $row) {
            abort_unless(FolderNames::key($row['name']) === $row['name_key'], 503, 'Normalização divergente.');
        }

        return $paths;
    }

    private function activeParent(array $rows, ?int $parent): void
    {
        if ($parent !== null) {
            $indexed = array_column($rows, null, 'id');
            abort_unless(isset($indexed[$parent]) && ! $indexed[$parent]['archived'], 404);
        }
    }

    private function name(string $name): string
    {
        $normalized = FolderNames::normalize($name);
        if ($normalized === null) {
            throw ValidationException::withMessages(['folder_name' => 'Nome de pasta inválido.']);
        }

        return $normalized;
    }

    private function expectTree(Vault $vault, int $expected): void
    {
        abort_unless((int) $vault->tree_version === $expected, 409, 'Árvore desatualizada. Recarregue antes de alterar.');
    }

    private function bump(Vault $vault): void
    {
        abort_if((int) $vault->tree_version >= 2147483647, 409);
        $vault->tree_version = (int) $vault->tree_version + 1;
        $vault->save();
    }
}
