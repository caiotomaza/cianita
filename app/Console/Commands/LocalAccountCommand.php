<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Identity\AccessResolver;
use App\Services\Identity\AccountService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Provisionamento exclusivo do pacote de laboratório; não é um endpoint HTTP. */
final class LocalAccountCommand extends Command
{
    protected $signature = 'cianita:local-account';

    protected $description = 'Prepara a primeira conta do laboratório local; não redefine credenciais existentes';

    public function handle(AccountService $accounts): int
    {
        if (getenv('CIANITA_LOCAL_LAB') !== '1') {
            $this->error('Comando exclusivo do laboratório local.');
            return self::FAILURE;
        }
        try {
            $migrator = app('migrator');
            $expected = array_keys($migrator->getMigrationFiles([database_path('migrations')]));
            $ran = $migrator->repositoryExists() ? $migrator->getRepository()->getRan() : [];
            sort($expected);
            sort($ran);
            if ($expected !== $ran) {
                $this->error('Schema não corresponde ao pacote. Nenhuma migration automática de upgrade será feita.');
                return self::FAILURE;
            }
            $password = rtrim((string) fgets(STDIN), "\r\n");
            if (strlen($password) < 20 || strlen($password) > 72) {
                $this->error('Credencial local inválida.');
                return self::FAILURE;
            }
            $created = DB::transaction(function () use ($accounts, $password): bool {
                AccessResolver::serialize();
                $existing = User::query()->where('email', 'admin@cianita.test')->first();
                if ($existing !== null) {
                    abort_unless($existing->is_active && $existing->is_instance_admin, 409);
                    return false;
                }
                abort_if(User::query()->exists(), 409);
                $accounts->create('Administrador local', 'admin@cianita.test', $password);
                $accounts->grantAdmin('admin@cianita.test');
                return true;
            });
            $this->info($created ? 'Conta inicial criada.' : 'Conta existente preservada.');
            return self::SUCCESS;
        } catch (Throwable) {
            $this->error('Provisionamento recusado. Preserve as configurações e os volumes.');
            return self::FAILURE;
        }
    }
}
