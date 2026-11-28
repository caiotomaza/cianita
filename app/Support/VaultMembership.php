<?php

namespace App\Support;

/**
 * Papéis de vínculo aceitos no modelo atual. A titularidade é owner_id,
 * nunca um papel recebido do cliente ou um privilégio da instância.
 */
final class VaultMembership
{
    /** @return list<string> */
    public static function rolesFor(string $ability): array
    {
        return match ($ability) {
            'view' => ['viewer', 'editor'],
            'update' => ['editor'],
            default => [],
        };
    }
}
