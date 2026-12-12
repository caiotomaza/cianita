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

    public function create(string $name, string $email, string $password, ?User $actor = null): User
    {
        $user = $this->transaction(function () use ($name, $email, $password, $actor): User {
            $this->administrator($actor);
            $this->uniqueEmail($email);

            return User::query()->create(['name' => $name, 'email' => self::email($email), 'password' => Hash::make($password)]);
        });
        $this->audit('create', $user, $actor);

        return $user;
    }

    public function edit(User $actor, int $id, string $name, string $email): void
    {
        $user = $this->transaction(function () use ($actor, $id, $name, $email): User {
            $this->administrator($actor);
            $user = User::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            $this->uniqueEmail($email, $id);
            $user->update(['name' => $name, 'email' => self::email($email)]);

            return $user;
        });
        $this->audit('edit', $user, $actor);
    }

    public function status(User $actor, int $id, bool $active): void
    {
        $user = $this->transaction(function () use ($actor, $id, $active): User {
            // Ordem global: cofres -> contas. Escrita de nota usa a mesma ordem.
            $vaults = Vault::query()->orderBy('id')->lockForUpdate()->get();
            $this->administrator($actor);
            $user = User::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            if ($user->is_active === $active) {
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
            $user->is_active = $active;
            $user->save();

            return $user;
        });
        $this->audit($active ? 'reactivate' : 'deactivate', $user, $actor);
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
            $user->save();

            return $user;
        });
        $this->audit('recover', $user, null);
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
        abort_unless($fresh?->is_active && $fresh->is_instance_admin && $fresh->credential_epoch === $actor->credential_epoch, 403);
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
