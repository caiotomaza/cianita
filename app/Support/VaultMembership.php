<?php

namespace App\Support;

/**
 * Papéis de vínculo aceitos no modelo atual. A titularidade é owner_id,
 * nunca um papel recebido do cliente ou um privilégio da instância.
 */
final class VaultMembership
{
    /**
     * Descreve o acesso efetivo atual, sem poder de concessão.
     *
     * @return array{access_origin: string, access_role: string, can_edit: bool}|null
     */
    public static function visibleAccess(int $ownerId, int $actorId, ?string $role): ?array
    {
        if ($ownerId < 1 || $actorId < 1) {
            return null;
        }

        if ($ownerId === $actorId) {
            return ['access_origin' => 'owned', 'access_role' => 'owner', 'can_edit' => true];
        }

        if (in_array($role, self::rolesFor('view'), true) === false) {
            return null;
        }

        return ['access_origin' => 'direct', 'access_role' => $role, 'can_edit' => in_array($role, self::rolesFor('update'), true)];
    }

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
