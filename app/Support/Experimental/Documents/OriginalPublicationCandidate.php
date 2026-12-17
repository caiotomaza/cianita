<?php

namespace App\Support\Experimental\Documents;

/**
 * Máquina pura de estados. Evidências e autorização são fornecidas pelo servidor;
 * não prova que scanner, filesystem, transação ou ACL foram realmente executados.
 */
final class OriginalPublicationCandidate
{
    private function __construct(
        public readonly string $state,
        private readonly string $sha256,
        private readonly int $size,
        private readonly string $policy,
        private readonly string $scannerMode,
    ) {}

    public static function quarantine(string $bytes, string $policy, string $scannerMode): ?self
    {
        if ($bytes === '' || preg_match('/\A[a-zA-Z0-9_-]{1,64}\z/', $policy) !== 1
            || ! in_array($scannerMode, ['required', 'disabled-approved'], true)) {
            return null;
        }

        return new self('quarantined', hash('sha256', $bytes), strlen($bytes), $policy, $scannerMode);
    }

    /** Resultado estrutural e scanner devem corresponder ao mesmo original e política. */
    public function validate(string $observedHash, int $observedSize, string $policy, bool $policyApproved, string $structure, string $scan): self
    {
        if ($this->state !== 'quarantined' || ! $policyApproved || $policy !== $this->policy) {
            return $this;
        }
        if (! $this->matches($observedHash, $observedSize) || $structure === 'rejected' || $scan === 'infected') {
            return $this->transition('blocked');
        }
        if ($structure !== 'passed' || ($this->scannerMode === 'required' && $scan !== 'clean')
            || ($this->scannerMode === 'disabled-approved' && $scan !== 'not-required')) {
            // Inclui indisponível, erro, timeout, desconhecido e análise parcial.
            return $this;
        }

        return $this->transition('validated');
    }

    /** PREPARED não permite leitura; flags não substituem locks e reservas reais. */
    public function prepare(string $policy, bool $policyApproved, bool $authorized, bool $quotaReserved): self
    {
        if ($this->state !== 'validated' || $policy !== $this->policy || ! $policyApproved || ! $authorized || ! $quotaReserved) {
            return $this;
        }

        return $this->transition('prepared');
    }

    /** Só representa publicação após observação do commit e hash do objeto final. */
    public function commit(string $observedHash, int $observedSize, string $policy, bool $policyApproved, bool $authorized, bool $quotaReserved, bool $commitObserved): self
    {
        if ($this->state !== 'prepared' || ! $policyApproved || $policy !== $this->policy || ! $authorized || ! $quotaReserved) {
            return $this;
        }
        if (! $this->matches($observedHash, $observedSize)) {
            return $this->transition('blocked');
        }

        return $commitObserved ? $this->transition('committed') : $this;
    }

    /** Predicado de laboratório: negar estado/versão de política ou hash divergente. */
    public function readable(string $observedHash, int $observedSize, string $policy, bool $policyApproved, bool $authorized, bool $active): bool
    {
        return $this->state === 'committed' && $policyApproved && $policy === $this->policy && $authorized && $active
            && $this->matches($observedHash, $observedSize);
    }

    private function matches(string $hash, int $size): bool
    {
        return $size === $this->size && hash_equals($this->sha256, $hash);
    }

    private function transition(string $state): self
    {
        return new self($state, $this->sha256, $this->size, $this->policy, $this->scannerMode);
    }
}
