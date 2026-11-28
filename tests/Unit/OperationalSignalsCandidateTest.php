<?php

namespace Tests\Unit;

use App\Support\Experimental\OperationalSignalsCandidate as Signals;
use PHPUnit\Framework\TestCase;

class OperationalSignalsCandidateTest extends TestCase
{
    public function test_unknown_is_not_healthy_and_thresholds_are_explicit(): void
    {
        $this->assertSame(['space' => 'ok', 'failed_jobs' => 'ok', 'queue' => 'ok', 'reconciliation' => 'ok', 'backup' => 'ok'], Signals::classify(10, 10, 0, 2, 2, 0, 5, 10, 5));
        $this->assertSame(['space' => 'alert', 'failed_jobs' => 'alert', 'queue' => 'alert', 'reconciliation' => 'alert', 'backup' => 'alert'], Signals::classify(9, 10, 1, 3, 2, 1, 4, 10, 5));
        $this->assertSame(array_fill_keys(['space', 'failed_jobs', 'queue', 'reconciliation', 'backup'], 'unknown'), Signals::classify(null, 10, null, null, 2, null, null, 10, 5));
        $this->assertNull(Signals::classify(10, 0, 0, 0, 2, 0, 5, 10, 5));
        $this->assertNull(Signals::classify(10, 10, -1, 0, 2, 0, 5, 10, 5));
        $this->assertNull(Signals::classify(10, 10, 0, 0, 2, 0, 11, 10, 5));
    }

    public function test_audit_allowlist_never_copies_context(): void
    {
        $event = ['event' => 'grant', 'actor' => 1, 'target' => 2, 'at' => 10, 'result' => 'allowed'];
        $this->assertSame($event, Signals::auditEvent($event + ['password' => 'private', 'body' => 'note', 'headers' => ['Authorization' => 'token']]));
        $this->assertNull(Signals::auditEvent(array_replace($event, ['event' => "grant\ninjection"])));
        $this->assertNull(Signals::auditEvent(array_replace($event, ['target' => 'private/path'])));
        $this->assertNull(Signals::auditEvent(array_replace($event, ['actor' => null])));
        $this->assertNull(Signals::auditEvent(array_replace($event, ['target' => null])));
        $this->assertSame(['event' => 'login', 'actor' => null, 'target' => null, 'at' => 10, 'result' => 'denied'], Signals::auditEvent(['event' => 'login', 'at' => 10, 'result' => 'denied', 'email' => 'private']));
    }

    public function test_audit_access_is_not_a_vault_role_or_implicit_admin_right(): void
    {
        $this->assertTrue(Signals::canReadAudit('instance-operator', true, true, true, 1, 1));
        foreach (['owner', 'admin', 'editor', 'viewer', 'instance-admin'] as $role) {
            $this->assertFalse(Signals::canReadAudit($role, true, true, true, 1, 1));
        }
        $this->assertFalse(Signals::canReadAudit('instance-operator', true, false, true, 1, 1));
        $this->assertFalse(Signals::canReadAudit('instance-operator', true, true, false, 1, 1));
        $this->assertFalse(Signals::canReadAudit('instance-operator', false, true, true, 1, 1));
        $this->assertFalse(Signals::canReadAudit('instance-operator', true, true, true, 1, 2));
    }
}
