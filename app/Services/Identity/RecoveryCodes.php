<?php

namespace App\Services\Identity;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class RecoveryCodes
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private static function digest(User $user, string $code): string
    {
        return hash_hmac('sha256', 'recovery:'.$user->id.':'.$code, app('encrypter')->getKey());
    }

    // O chamador detém o lock da conta até o commit.
    public static function issue(User $user): array
    {
        $codes = [];
        while (count($codes) < 6) {
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= self::ALPHABET[random_int(0, 31)];
            }
            if (! in_array($code, $codes, true)) {
                $codes[] = $code;
            }
        }
        $user->recovery_digests = array_map(fn ($code) => self::digest($user, $code), $codes);
        $user->codes_requested = false;
        $user->save();

        return $codes;
    }

    public static function consume(?User $user, string $code): void
    {
        $remaining = $user?->recovery_digests ?? [];
        $digest = self::digest($user ?? new User, strtoupper($code));
        $matched = false;
        foreach ($remaining as $index => $stored) {
            if (hash_equals($stored, $digest)) {
                unset($remaining[$index]);
                $matched = true;
            }
        }
        if (! $user?->is_active || ! $matched) {
            throw ValidationException::withMessages(['code' => 'E-mail ou código inválido.']);
        }
        $user->recovery_digests = array_values($remaining);
        if (! $remaining) {
            $user->codes_requested = true;
        }
    }

    public static function verify(User $user, string $password): void
    {
        if (! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'A senha atual está incorreta.']);
        }
    }
}
