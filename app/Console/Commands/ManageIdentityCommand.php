<?php

namespace App\Console\Commands;

use App\Services\Identity\AccountService;
use Illuminate\Console\Command;
use Throwable;

class ManageIdentityCommand extends Command
{
    protected $signature = 'cianita:user:manage {action : admin ou recover} {email}';

    protected $description = 'Concede administração explicitamente ou recupera credenciais pelo console local';

    public function handle(AccountService $accounts): int
    {
        $email = (string) $this->argument('email');
        try {
            if ($this->argument('action') === 'admin') {
                if (! $this->confirm('Conceder administração da instância à conta indicada?')) {
                    return self::FAILURE;
                }
                $accounts->grantAdmin($email);
            } elseif ($this->argument('action') === 'recover') {
                $password = $this->secret('Nova senha (mínimo 12 caracteres)');
                if (! is_string($password) || strlen($password) < 12 || $password !== $this->secret('Confirme a senha')) {
                    $this->error('Dados inválidos.');

                    return self::FAILURE;
                }
                $accounts->recover($email, $password);
            } else {
                return self::INVALID;
            }
        } catch (Throwable) {
            $this->error('Operação recusada. Verifique a conta e o estado da instância.');

            return self::FAILURE;
        }
        $this->info('Operação concluída. Alterações de credenciais exigem novo login.');

        return self::SUCCESS;
    }
}
