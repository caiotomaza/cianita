<?php

namespace App\Support\Experimental\Integrations;

use SensitiveParameter;

/** Contrato puro: o chamador fornece identidade, objeto e ACL atuais do servidor. */
final class ApiTokenCandidate
{
    private const ACTIONS = ['read', 'create', 'write'];

    private function __construct(
        private readonly string $digest,
        private readonly int $actor,
        private readonly int $vault,
        private readonly ?int $folder,
        private readonly array $scopes,
        private readonly int $issuedAt,
        private readonly int $expiresAt,
    ) {}

    public static function digest(#[SensitiveParameter] string $token): ?string
    {
        return preg_match('/\A[0-9a-f]{64}\z/', $token) === 1 ? hash('sha256', $token) : null;
    }

    public static function fromRecord(string $digest, int $actor, int $vault, ?int $folder, array $scopes, int $issuedAt, int $expiresAt): ?self
    {
        if (preg_match('/\A[0-9a-f]{64}\z/', $digest) !== 1 || $actor < 1 || $vault < 1
            || ($folder !== null && $folder < 1) || $issuedAt < 1 || $expiresAt <= $issuedAt
            || ! array_is_list($scopes) || $scopes === []) {
            return null;
        }
        foreach ($scopes as $scope) {
            if (! in_array($scope, self::ACTIONS, true)) {
                return null;
            }
        }
        if (count(array_unique($scopes)) !== count($scopes)) {
            return null;
        }

        return new self($digest, $actor, $vault, $folder, $scopes, $issuedAt, $expiresAt);
    }

    public function permits(
        #[SensitiveParameter] string $token,
        int $actor,
        int $vault,
        ?int $folder,
        string $action,
        int $now,
        bool $active,
        bool $revoked,
        array $currentCapabilities,
    ): bool {
        $digest = self::digest($token);

        return $digest !== null && hash_equals($this->digest, $digest)
            && $active && ! $revoked && $now >= $this->issuedAt && $now < $this->expiresAt
            && $actor === $this->actor && $vault === $this->vault
            && ($this->folder === null || $folder === $this->folder)
            && ($folder === null || $folder > 0)
            && in_array($action, $this->scopes, true)
            && in_array($action, $currentCapabilities, true);
    }

    /** Limites candidatos, não uma implementação de rate limiting ou consulta. */
    public static function pageSize(int $size, int $maximum): ?int
    {
        return $maximum > 0 && $size > 0 && $size <= $maximum ? $size : null;
    }
}
