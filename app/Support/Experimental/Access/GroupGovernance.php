<?php

namespace App\Support\Experimental\Access;

use DateTimeImmutable;

/**
 * Regras candidatas da D01. Não consulta o banco, não autoriza requisições
 * e não persiste transições. O chamador futuro deverá obter dados sob lock.
 */
final class GroupGovernance
{
    /**
     * Estado candidato, sem autorização do ator. Estados terminais nunca
     * retornam a pendente; expiração usa limite inclusivo e relógio do servidor.
     */
    public static function nextInvitationState(string $state, string $action, DateTimeImmutable $expiresAt, DateTimeImmutable $now): ?string
    {
        if ($state !== 'pending') {
            return null;
        }

        if ($now >= $expiresAt) {
            return $action === 'expire' ? 'expired' : null;
        }

        return match ($action) {
            'accept' => 'accepted',
            'decline' => 'declined',
            'revoke' => 'revoked',
            default => null,
        };
    }

    /**
     * Validação candidata de resposta pelo destinatário identificado.
     * Aceite não concede acesso: depende de criação atômica de vínculo.
     */
    public static function responseCandidate(int $groupId, int $invitationGroupId, int $actorId, int $recipientId, bool $accountActive, bool $groupActive, string $state, string $action, DateTimeImmutable $expiresAt, DateTimeImmutable $now): ?string
    {
        if ($groupId < 1 || $groupId !== $invitationGroupId || $actorId < 1
            || $actorId !== $recipientId || ! $accountActive || ! $groupActive
            || ! in_array($action, ['accept', 'decline'], true)) {
            return null;
        }

        return self::nextInvitationState($state, $action, $expiresAt, $now);
    }

    /**
     * Visibilidade candidata do grupo, nunca de seus cofres.
     * Exige vínculo efetivo, não um convite ou papel da instância.
     */
    public static function hasActiveMembership(int $groupId, bool $groupActive, array $members, int $userId): bool
    {
        $snapshot = self::snapshot($groupId, $members);

        return $groupActive && $snapshot !== null && ($snapshot[$userId]['active'] ?? false);
    }

    /**
     * Avalia uma alteração candidata em uma lista completa de membros.
     * Transferir significa promover destinatário e demover ator a membro,
     * em uma única transação futura. O retorno não executa a operação.
     */
    public static function membershipChangeCandidate(int $groupId, bool $groupActive, array $members, int $actorId, int $targetId, string $action, ?string $newRole = null): bool
    {
        $snapshot = self::snapshot($groupId, $members);
        if (! $groupActive || $snapshot === null || ! ($snapshot[$actorId]['active'] ?? false)
            || ! isset($snapshot[$targetId])) {
            return false;
        }

        $actor = $snapshot[$actorId];
        $target = $snapshot[$targetId];
        $owners = count(array_filter($snapshot, fn (array $member): bool => $member['active'] && $member['role'] === 'owner'));
        if ($owners === 0) {
            return false;
        }

        if ($action === 'leave') {
            return $newRole === null && $actorId === $targetId && ($actor['role'] !== 'owner' || $owners > 1);
        }

        // Delegação a gestores depende de decisão formal. PoC: somente proprietário.
        if ($actor['role'] !== 'owner' || $actorId === $targetId || $target['role'] === 'owner') {
            return false;
        }

        return match ($action) {
            'remove' => $newRole === null,
            'transfer' => $newRole === null && $target['active'],
            'change-role' => $target['active'] && in_array($newRole, ['manager', 'member'], true) && $newRole !== $target['role'],
            default => false,
        };
    }

    /**
     * @return array<int, array{role: string, active: bool}>|null
     */
    private static function snapshot(int $groupId, array $members): ?array
    {
        if ($groupId < 1 || ! array_is_list($members)) {
            return null;
        }

        $result = [];
        foreach ($members as $member) {
            if (! is_array($member) || ($member['group_id'] ?? null) !== $groupId
                || ! is_int($member['user_id'] ?? null) || $member['user_id'] < 1
                || isset($result[$member['user_id']])
                || ! in_array($member['role'] ?? null, ['owner', 'manager', 'member'], true)
                || ! is_bool($member['account_active'] ?? null)
                || ! is_bool($member['membership_active'] ?? null)) {
                return null;
            }

            $result[$member['user_id']] = [
                'role' => $member['role'],
                'active' => $member['account_active'] && $member['membership_active'],
            ];
        }

        return $result;
    }
}
