<?php

namespace App\Services\Identity;

use App\Models\User;
use App\Models\Vault;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

final class AccountService
{
    public static function email(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public function create(string $name, string $email, string $password, ?string $username = null, ?User $actor = null, ?int $storageLimitBytes = null): User
    {
        $user = $this->transaction(function () use ($name, $email, $password, $username, $actor, $storageLimitBytes): User {
            $this->administrator($actor);
            $this->uniqueEmail($email);
            if ($username !== null) {
                $this->uniqueUsername($username);
            }

            $account = User::query()->create([
                'name' => $name,
                'username' => $username,
                'email' => self::email($email),
                'password' => Hash::make($password),
                'storage_limit_bytes' => $storageLimitBytes ?? 0,
            ]);
            if ($actor !== null) {
                $account->password_required = true;
                $account->save();
            }

            return $account;
        });
        $this->audit('create', $user, $actor);

        return $user;
    }

    public function edit(User $actor, int $id, string $name, string $email, ?string $username = null, ?int $storageLimitBytes = null): void
    {
        $user = $this->transaction(function () use ($actor, $id, $name, $email, $username, $storageLimitBytes): User {
            $this->administrator($actor);
            $user = User::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_if($user->removed_at, 409, 'Conta excluída.');
            $this->uniqueEmail($email, $id);
            if ($username !== null) {
                $this->uniqueUsername($username, $id);
                $user->username = $username;
            }
            if (self::email($email) !== $user->email) {
                $user->email_verified_at = null;
            }
            $user->update(['name' => $name, 'email' => self::email($email), 'storage_limit_bytes' => $storageLimitBytes ?? 0]);

            return $user;
        });
        $this->audit('edit', $user, $actor);
    }

    public function status(User $actor, int $id, bool $active, bool $remove = false): void
    {
        $user = $this->transaction(function () use ($actor, $id, $active, $remove): User {
            // Ordem global: cofres -> contas. Escrita de nota usa a mesma ordem.
            $vaults = Vault::query()->orderBy('id')->lockForUpdate()->get();
            $this->administrator($actor);
            $user = User::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_if($user->removed_at, 409, 'Conta excluída.');
            if ($user->is_active === $active && ! $remove) {
                return $user;
            }
            if (! $active) {
                abort_if($id === $actor->getKey(), 409, 'Não é possível desativar a própria conta.');
                abort_if($user->is_instance_admin && ! User::query()->where('is_active', true)->where('is_instance_admin', true)->whereKeyNot($id)->exists(), 409, 'Último administrador ativo.');
                abort_if(Vault::query()->where('owner_id', $id)->exists(), 409, 'Transfira a titularidade dos cofres antes de desativar a conta.');
                app(GroupService::class)->revokeAccount($id, $actor->id);
                $parents = DB::table('acl_grants')->where('user_id', $id)->pluck('id');
                DB::table('acl_grants')->whereNull('revoked_at')->where(fn ($q) => $q->where('user_id', $id)
                    ->orWhereIn('delegated_from_id', $parents)->orWhere(fn ($q) => $q->where('issuer_id', $id)->whereNotNull('delegated_from_id')))
                    ->update(['revoked_at' => now(), 'updated_at' => now()]);
            }
            $this->revoke($user, $vaults);
            if (! $active) {
                $user->recovery_digests = null;
                $user->codes_requested = true;
            }
            if ($remove) {
                $user->removed_at = now();
            }
            $user->is_active = $active;
            $user->save();

            return $user;
        });
        $this->audit($remove ? 'remove' : ($active ? 'reactivate' : 'deactivate'), $user, $actor);
    }

    public function transfer(User $actor, int $vaultId, string $recipientEmail, string $password): void
    {
        $recipient = $this->transaction(function () use ($actor, $vaultId, $recipientEmail, $password): User {
            $vault = Vault::query()->whereKey($vaultId)->lockForUpdate()->firstOrFail();
            $fresh = User::query()->whereKey($actor->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($fresh->is_active && $fresh->credential_epoch === $actor->credential_epoch && $vault->owner_id === $fresh->id, 403);
            if (! Hash::check($password, $fresh->password)) {
                throw ValidationException::withMessages(['password' => 'Credenciais inválidas.']);
            }
            $target = User::query()->whereRaw('lower(trim(email)) = ?', [self::email($recipientEmail)])->lockForUpdate()->first();
            if ($target === null || ! $target->is_active || $target->id === $fresh->id
                || ! $vault->members()->whereKey($target->id)->wherePivot('role', 'editor')->exists()) {
                throw ValidationException::withMessages(['recipient_email' => 'O destinatário não é elegível para transferência.']);
            }

            $vault->owner_id = $target->id;
            // PostgreSQL já incrementa pelo trigger journal_owner_epoch.
            if (DB::getDriverName() !== 'pgsql') {
                $vault->authorization_epoch++;
            }
            $vault->save();

            return $target;
        });
        Log::notice('identity_event', ['action' => 'transfer', 'vault_id' => $vaultId, 'actor_id' => $actor->id, 'target_id' => $recipient->id, 'result' => 'ok']);
    }

    // Apenas console do operador. Não existe endpoint que altere papel global.
    public function grantAdmin(string $email): void
    {
        $user = $this->transaction(function () use ($email): User {
            $user = $this->byEmail($email);
            abort_unless($user->is_active, 409, 'Conta inativa.');
            if ($user->is_instance_admin) {
                return $user;
            }
            $user->is_instance_admin = true;
            $user->credential_epoch++;
            $user->remember_token = null;
            $user->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();

            return $user;
        });
        $this->audit('grant-admin', $user, null);
    }

    // Recuperação local: senha digitada em terminal protegido, nenhuma URL/token.
    public function recover(string $email, string $password): void
    {
        $user = $this->transaction(function () use ($email, $password): User {
            $vaults = Vault::query()->orderBy('id')->lockForUpdate()->get();
            $user = $this->byEmail($email);
            $this->revoke($user, $vaults);
            $user->password = Hash::make($password);
            $user->password_required = false;
            $user->recovery_digests = null;
            $user->codes_requested = true;
            $user->save();

            return $user;
        });
        $this->audit('recover', $user, null);
    }

    public function requestAction(User $actor, int $id, string $action): User
    {
        $account = $this->transaction(function () use ($actor, $id, $action): User {
            $this->administrator($actor);
            $target = User::query()->where('is_active', true)->lockForUpdate()->findOrFail($id);
            if ($action === 'reset') {
                $target->password_required = true;
            } else {
                $target->codes_requested = true;
            }
            $target->save();

            return $target;
        });
        $this->audit('request-'.$action, $account, $actor);

        return $account;
    }

    public function codes(User $actor, ?string $password, bool $recentLogin): array
    {
        $codes = $this->transaction(function () use ($actor, $password, $recentLogin): array {
            $user = User::query()->lockForUpdate()->findOrFail($actor->id);
            abort_unless($user->is_active && ! $user->password_required && $user->credential_epoch === $actor->credential_epoch, 403);
            if ($password !== null) {
                RecoveryCodes::verify($user, $password);
            } else {
                abort_unless($recentLogin && $user->codes_requested, 403);
            }

            return RecoveryCodes::issue($user);
        });
        $this->audit('issue-codes', $actor, $actor);

        return $codes;
    }

    public function changePassword(?User $actor, array $data): User
    {
        $account = $this->transaction(function () use ($actor, $data): User {
            $vaults = Vault::query()->orderBy('id')->lockForUpdate()->get();
            if ($actor) {
                $user = User::query()->lockForUpdate()->findOrFail($actor->id);
                abort_unless($user->is_active && $user->credential_epoch === $actor->credential_epoch, 403);
                RecoveryCodes::verify($user, $data['current_password']);
            } else {
                $user = User::query()->whereRaw('lower(trim(email)) = ?', [self::email($data['email'])])->lockForUpdate()->first();
                RecoveryCodes::consume($user, $data['code']);
            }
            if (Hash::check($data['password'], $user->password)) {
                throw ValidationException::withMessages(['password' => 'Escolha uma senha diferente da atual.']);
            }
            $this->revoke($user, $vaults);
            $user->password = Hash::make($data['password']);
            $user->password_required = false;
            $user->save();

            return $user;
        });
        $this->audit($actor ? 'change-password' : 'recover-code', $account, $actor);

        return $account;
    }

    private function transaction(Closure $action): mixed
    {
        return DB::transaction(function () use ($action): mixed {
            if (DB::getDriverName() === 'pgsql') {
                DB::select('SELECT pg_advisory_xact_lock(2147439121)');
            }

            return $action();
        });
    }

    private function administrator(?User $actor): void
    {
        if ($actor === null) {
            return; // Chamadas internas de console, nunca valor oriundo de HTTP.
        }
        $fresh = User::query()->whereKey($actor->getKey())->lockForUpdate()->first();
        abort_unless($fresh?->is_active && ! $fresh->password_required && $fresh->is_instance_admin && $fresh->credential_epoch === $actor->credential_epoch, 403);
    }

    private function byEmail(string $email): User
    {
        return User::query()->whereRaw('lower(trim(email)) = ?', [self::email($email)])->lockForUpdate()->firstOrFail();
    }

    private function uniqueEmail(string $email, ?int $except = null): void
    {
        $query = User::query()->whereRaw('lower(trim(email)) = ?', [self::email($email)]);
        if ($except !== null) {
            $query->whereKeyNot($except);
        }
        if ($query->exists()) {
            throw ValidationException::withMessages(['email' => 'E-mail já utilizado.']);
        }
    }

    private function uniqueUsername(string $username, ?int $except = null): void
    {
        if (User::query()->when($except, fn ($q) => $q->whereKeyNot($except))->whereRaw('lower(trim(username)) = ?', [mb_strtolower(trim($username))])->exists()) {
            throw ValidationException::withMessages(['username' => 'Nome de usuário já utilizado.']);
        }
    }

    private function revoke(User $user, iterable $vaults): void
    {
        $user->credential_epoch++;
        $user->remember_token = null;
        DB::table('sessions')->where('user_id', $user->id)->delete();
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        $membership = DB::table('vault_user')->where('user_id', $user->id)->pluck('vault_id')->all();
        foreach ($vaults as $vault) {
            if ($vault->owner_id === $user->id || in_array($vault->id, $membership, true)
                || DB::table('acl_grants')->where('vault_id', $vault->id)->whereNull('revoked_at')->exists()) {
                Vault::query()->whereKey($vault->id)->increment('authorization_epoch');
            }
        }
    }

    private function audit(string $action, User $user, ?User $actor): void
    {
        Log::notice('identity_event', ['action' => $action, 'target_id' => $user->id, 'actor_id' => $actor?->id, 'result' => 'ok']);
    }
}
