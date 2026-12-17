<?php

namespace App\Console\Commands;

use App\Support\Readiness;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

final class ReadinessCommand extends Command
{
    protected $signature = 'cianita:ready';

    protected $description = 'Verifica dependências locais sem escrever dados nem expor detalhes privados';

    public function handle(): int
    {
        $status = Readiness::assess(
            static function (): bool {
                $connection = DB::connection();
                $connection->selectOne('SELECT 1');
                $schema = $connection->getSchemaBuilder();
                foreach (['users', 'vaults', 'notes', 'note_revisions', 'sessions', 'instance_mail'] as $table) {
                    if (! $schema->hasTable($table)) {
                        return false;
                    }
                }

                return $schema->hasColumns('users', ['username', 'password_required', 'codes_requested', 'recovery_digests', 'last_login_at', 'removed_at'])
                    && $schema->hasColumn('group_memberships', 'co_admin')
                    && $schema->hasColumns('note_revisions', ['actor_id', 'authorization_epoch', 'request_id', 'abort_reason'])
                    && $schema->hasColumn('vaults', 'authorization_epoch')
                    && $schema->hasColumns('notes', ['original_sha256', 'original_size', 'edit_locked', 'password_locked']);
            },
            static fn (): bool => Readiness::redisPong(Redis::connection()->ping()),
            static function (): bool {
                $root = storage_path('app/private');
                $expected = realpath(storage_path('app'));
                $actual = realpath($root);

                return $expected !== false && $actual === $expected.DIRECTORY_SEPARATOR.'private'
                    && ! is_link($root) && is_dir($root) && is_readable($root) && is_writable($root)
                    && @disk_free_space($root) > 0;
            },
        );
        foreach ($status['checks'] as $name => $result) {
            $this->line($name.': '.$result);
        }

        return $status['ready'] ? self::SUCCESS : self::FAILURE;
    }
}
