<?php

namespace Tests\Unit;

use App\Support\Experimental\Integrations\ApiTokenCandidate;
use PHPUnit\Framework\TestCase;

class ApiTokenCandidateTest extends TestCase
{
    public function test_scope_and_current_acl_are_intersected_without_escalation(): void
    {
        $raw = str_repeat('a', 64);
        $digest = ApiTokenCandidate::digest($raw);
        $this->assertNotSame($raw, $digest);
        $token = ApiTokenCandidate::fromRecord($digest, 1, 2, 3, ['read', 'write'], 100, 200);
        $this->assertTrue($token->permits($raw, 1, 2, 3, 'read', 100, true, false, ['read']));
        $this->assertFalse($token->permits($raw, 1, 2, 3, 'write', 199, true, false, ['read']));
        $this->assertFalse($token->permits($raw, 1, 2, 3, 'create', 199, true, false, ['create']));
        $this->assertFalse($token->permits($raw, 1, 3, 3, 'read', 199, true, false, ['read']));
        $this->assertFalse($token->permits($raw, 1, 2, 4, 'read', 199, true, false, ['read']));
        $this->assertFalse($token->permits($raw, 1, 2, null, 'read', 199, true, false, ['read']));
        $this->assertFalse($token->permits($raw, 2, 2, 3, 'read', 199, true, false, ['read']));
        $this->assertFalse($token->permits(str_repeat('b', 64), 1, 2, 3, 'read', 199, true, false, ['read']));
    }

    public function test_expiration_revocation_and_invalid_records_fail_closed(): void
    {
        $raw = str_repeat('a', 64);
        $digest = ApiTokenCandidate::digest($raw);
        $token = ApiTokenCandidate::fromRecord($digest, 1, 2, null, ['read'], 100, 200);
        $this->assertTrue($token->permits($raw, 1, 2, 4, 'read', 199, true, false, ['read']));
        $this->assertFalse($token->permits($raw, 1, 2, 4, 'read', 200, true, false, ['read']));
        $this->assertFalse($token->permits($raw, 1, 2, 4, 'read', 99, true, false, ['read']));
        $this->assertFalse($token->permits($raw, 1, 2, 4, 'read', 199, true, true, ['read']));
        $this->assertFalse($token->permits($raw, 1, 2, 4, 'read', 199, false, false, ['read']));
        $this->assertFalse($token->permits($raw, 1, 2, 4, 'read', 199, true, false, []));
        $this->assertNull(ApiTokenCandidate::digest('invalid'));
        $this->assertNull(ApiTokenCandidate::fromRecord($digest, 1, 2, null, ['read', 'read'], 100, 200));
        $this->assertNull(ApiTokenCandidate::fromRecord($digest, 1, 2, null, ['share'], 100, 200));
        $this->assertNull(ApiTokenCandidate::fromRecord($digest, 1, 2, null, ['read'], 100, 100));
        $this->assertSame(20, ApiTokenCandidate::pageSize(20, 20));
        $this->assertNull(ApiTokenCandidate::pageSize(21, 20));
        $this->assertNull(ApiTokenCandidate::pageSize(0, 20));
    }
}
