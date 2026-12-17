<?php

namespace App\Support\Experimental\Documents;

/** PoC sem fila, banco, I/O ou autorização real. */
final class PreviewJobCandidate
{
    private function __construct(
        public readonly string $key,
        public readonly string $state,
        public readonly int $attempt,
        public readonly ?string $failure,
        private readonly int $maxAttempts,
        private readonly int $actor,
        private readonly int $generation,
        private readonly ?string $lease = null,
        private readonly ?string $outputHash = null,
        private readonly array $usedLeases = [],
    ) {}

    public static function key(int $vault, string $document, int $version, string $hash, string $renderer, string $policy): ?string
    {
        if ($vault < 1 || $version < 1 || preg_match('/\A[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\z/', $document) !== 1
            || ! self::hashValid($hash) || preg_match('/\A[a-zA-Z0-9_.-]{1,80}\z/', $renderer) !== 1
            || preg_match('/\A[a-zA-Z0-9_.-]{1,80}\z/', $policy) !== 1) {
            return null;
        }

        return hash('sha256', implode(':', [$vault, $document, $version, $hash, $renderer, $policy]));
    }

    public static function pending(string $key, int $actor, int $generation, int $maxAttempts): ?self
    {
        if (! self::hashValid($key) || $actor < 1 || $generation < 1 || $maxAttempts < 1 || $maxAttempts > 5) {
            return null;
        }

        return new self($key, 'pending', 0, null, $maxAttempts, $actor, $generation);
    }

    public function start(string $key, int $actor, int $generation, bool $authorized, bool $originalApproved, bool $sandboxVerified, string $lease): self
    {
        if ($this->state !== 'pending' || ! $this->matches($key, $actor, $generation, $authorized, $originalApproved)
            || ! $sandboxVerified || ! self::hashValid($lease) || in_array($lease, $this->usedLeases, true) || $this->attempt >= $this->maxAttempts) {
            return $this;
        }

        return new self($this->key, 'processing', $this->attempt + 1, null, $this->maxAttempts, $actor, $generation, $lease, null, [...$this->usedLeases, $lease]);
    }

    public function complete(string $lease, string $key, int $actor, int $generation, bool $authorized, bool $originalApproved, bool $sandboxVerified, string $outputHash, bool $outputValidated, bool $commitObserved, bool $processStopped): self
    {
        if ($this->state !== 'processing' || $lease !== $this->lease || ! $processStopped) {
            return $this;
        }
        if (! $this->matches($key, $actor, $generation, $authorized, $originalApproved)) {
            return $this->fail($lease, 'revoked', true);
        }
        if (! $sandboxVerified || ! $outputValidated || ! self::hashValid($outputHash)) {
            return $this->fail($lease, 'invalid_output', true);
        }
        if (! $commitObserved) {
            return $this;
        }

        return new self($this->key, 'available', $this->attempt, null, $this->maxAttempts, $actor, $generation, null, $outputHash, $this->usedLeases);
    }

    /** Não aceita stderr, exceções ou caminhos como mensagem. */
    public function fail(string $lease, string $reason, bool $processStopped): self
    {
        if ($this->state !== 'processing' || $lease !== $this->lease || ! $processStopped) {
            return $this;
        }
        $reason = in_array($reason, ['timeout', 'unavailable', 'unsupported', 'invalid_output', 'revoked', 'limit', 'crash'], true) ? $reason : 'internal';
        $state = $reason === 'unsupported' ? 'unsupported' : 'failed';

        return new self($this->key, $state, $this->attempt, $reason, $this->maxAttempts, $this->actor, $this->generation, $this->lease, null, $this->usedLeases);
    }

    public function retry(string $key, int $actor, int $generation, bool $authorized, bool $originalApproved): self
    {
        if ($this->state !== 'failed' || ! in_array($this->failure, ['timeout', 'unavailable', 'crash'], true)
            || $this->attempt >= $this->maxAttempts || ! $this->matches($key, $actor, $generation, $authorized, $originalApproved)) {
            return $this;
        }

        return new self($this->key, 'pending', $this->attempt, null, $this->maxAttempts, $actor, $generation, $this->lease, null, $this->usedLeases);
    }

    /** Leitura exige autorização atual do solicitante; nunca por chave isolada. */
    public function readable(string $key, int $actor, int $generation, bool $authorized, bool $originalApproved, bool $sandboxVerified, string $outputHash): bool
    {
        return $this->state === 'available' && $sandboxVerified && $this->outputHash === $outputHash
            && $this->matches($key, $actor, $generation, $authorized, $originalApproved);
    }

    private function matches(string $key, int $actor, int $generation, bool $authorized, bool $originalApproved): bool
    {
        return $authorized && $originalApproved && $key === $this->key && $actor === $this->actor && $generation === $this->generation;
    }

    private static function hashValid(string $value): bool
    {
        return preg_match('/\A[0-9a-f]{64}\z/', $value) === 1;
    }
}
