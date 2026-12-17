<?php

namespace App\Services\Identity;

use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

final class InstanceMail
{
    public function settings(): array
    {
        $config = DB::table('instance_mail')->find(1);

        return ['sender' => $config?->sender, 'enabled' => (bool) $config?->enabled,
            'configured' => (bool) $config?->secret];
    }

    public function save(User $actor, array $data): array
    {
        DB::transaction(function () use ($actor, $data): void {
            AccessResolver::serialize();
            $admin = User::query()->lockForUpdate()->findOrFail($actor->id);
            abort_unless($admin->is_active && $admin->is_instance_admin && ! $admin->password_required
                && $admin->credential_epoch === $actor->credential_epoch, 403);
            RecoveryCodes::verify($admin, $data['current_password']);
            $prev = DB::table('instance_mail')->find(1);
            $sender = $data['sender'] ?? null;
            $secret = $prev?->sender === $sender ? $prev?->secret : null;
            if (! empty($data['app_password'])) {
                $secret = Crypt::encryptString(str_replace(' ', '', $data['app_password']));
            }
            if ($data['enabled'] && (! $sender || ! $secret)) {
                throw ValidationException::withMessages(['sender' => 'Informe o e-mail do Google e a senha de app.']);
            }
            DB::table('instance_mail')->updateOrInsert(['id' => 1], [
                'sender' => $sender, 'secret' => $sender ? $secret : null,
                'enabled' => $data['enabled'],
            ]);
        });
        Log::notice('instance-mail-updated', ['actor_id' => $actor->id]);

        return $this->settings();
    }

    public function notify(string $recipient, bool $test = false): string
    {
        $config = DB::table('instance_mail')->find(1);
        if (! $config?->enabled) {
            return 'disabled';
        }
        try {
            $mailer = Mail::build(['transport' => 'smtp', 'scheme' => 'smtps', 'host' => 'smtp.gmail.com',
                'port' => 465, 'username' => $config->sender, 'password' => Crypt::decryptString($config->secret),
                'timeout' => 8, 'verify_peer' => true]);
            $body = $test ? 'O envio de e-mail da Cianita está funcionando.'
                : 'A administração solicitou a troca da sua senha. Entre na Cianita pelo endereço habitual e escolha uma nova senha. Nunca compartilhe códigos de recuperação.';
            $sent = $mailer->raw($body, fn ($message) => $message->from($config->sender, 'Cianita')
                ->to($recipient)->subject($test ? 'Cianita | Teste de envio' : 'Cianita | Troca de senha solicitada'));

            return $sent ? 'sent' : 'failed';
        } catch (Throwable) {
            Log::warning('instance-mail-failed');

            return 'failed';
        }
    }
}
