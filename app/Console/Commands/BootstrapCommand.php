<?php

namespace App\Console\Commands;

use App\Support\BootstrapState;
use App\Support\Readiness;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use RuntimeException;
use Throwable;

final class BootstrapCommand extends Command
{
    protected $signature = 'cianita:bootstrap {--initial : Exige banco, storage e Redis novos}';

    protected $description = 'Pré-valida a configuração e distingue instalação nova de atualização, sem executar migrations';

    public function handle(): int
    {
        if (config('app.cipher') !== 'AES-256-CBC' || ! BootstrapState::validKey(config('app.key'))) {
            $this->error('APP_KEY inválida ou ausente. Recupere a configuração original; não regenere a chave.');

            return self::FAILURE;
        }

        if (config('database.default') !== 'pgsql'
            || config('database.connections.pgsql.host') !== 'db'
            || (string) config('database.connections.pgsql.port') !== '5432'
            || config('database.connections.pgsql.url')
            || config('filesystems.default') !== 'local'
            || config('filesystems.disks.local.root') !== storage_path('app/private')
            || config('database.redis.client') !== 'phpredis'
            || file_exists(public_path('storage')) || is_link(public_path('storage'))) {
            $this->error('Topologia Compose ou fronteira de storage inválida.');

            return self::FAILURE;
        }

        try {
            $row = DB::connection('pgsql')->selectOne(<<<'SQL'
                SELECT (
                    EXISTS (SELECT 1 FROM pg_catalog.pg_class c JOIN pg_catalog.pg_namespace n ON n.oid = c.relnamespace
                            WHERE n.nspname !~ '^pg_' AND n.nspname <> 'information_schema')
                    OR EXISTS (SELECT 1 FROM pg_catalog.pg_namespace WHERE nspname !~ '^pg_' AND nspname NOT IN ('public', 'information_schema'))
                    OR EXISTS (SELECT 1 FROM pg_catalog.pg_proc p JOIN pg_catalog.pg_namespace n ON n.oid = p.pronamespace
                               WHERE n.nspname !~ '^pg_' AND n.nspname <> 'information_schema')
                    OR EXISTS (SELECT 1 FROM pg_catalog.pg_type t JOIN pg_catalog.pg_namespace n ON n.oid = t.typnamespace
                               WHERE n.nspname !~ '^pg_' AND n.nspname <> 'information_schema')
                    OR EXISTS (SELECT 1 FROM pg_catalog.pg_extension WHERE extname <> 'plpgsql')
                )::integer AS occupied
                SQL);
            if (! in_array($row->occupied ?? null, [0, 1, '0', '1'], true)) {
                throw new RuntimeException('Estado de banco desconhecido.');
            }
            $databaseOccupied = (int) $row->occupied === 1;
            $storageOccupied = BootstrapState::storageOccupied(storage_path());
            $redisOccupied = false;
            foreach (['default', 'cache'] as $name) {
                if (config("database.redis.$name.host") !== 'redis'
                    || (string) config("database.redis.$name.port") !== '6379'
                    || config("database.redis.$name.url")) {
                    throw new RuntimeException('Redis fora da topologia.');
                }
                $redis = Redis::connection($name);
                if (! Readiness::redisPong($redis->ping())) {
                    throw new RuntimeException('Redis indisponível.');
                }
                $size = $redis->dbsize();
                if (! is_int($size) || $size < 0) {
                    throw new RuntimeException('Estado Redis desconhecido.');
                }
                $redisOccupied = $redisOccupied || $size > 0;
            }
        } catch (Throwable) {
            $this->error('Pré-validação de PostgreSQL, Redis ou storage falhou. Preserve os dados; confira as dependências.');

            return self::FAILURE;
        }

        $state = BootstrapState::classify($databaseOccupied, $storageOccupied, $redisOccupied);
        $this->line('estado: '.$state);
        if ($state === 'inconsistente' || ($this->option('initial') && $state !== 'nova')) {
            $this->error('Instalação nova recusada. Preserve banco, storage e chave; revise recuperação.');

            return self::FAILURE;
        }

        $this->info($state === 'nova'
            ? 'Pré-validação inicial aprovada; migrations são ação explícita.'
            : 'Instância existente: nenhuma migration executada. Exija backup/restore e plano de upgrade.');

        return self::SUCCESS;
    }
}
