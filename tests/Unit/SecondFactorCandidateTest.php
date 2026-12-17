<?php

namespace Tests\Unit;

use App\Support\Experimental\Access\SecondFactorCandidate as Factor;
use PHPUnit\Framework\TestCase;

class SecondFactorCandidateTest extends TestCase
{
    public function test_rfc6238_sha1_vectors_truncated_to_six_digits(): void
    {
        $secret = '12345678901234567890'; // Vetor público RFC, não credencial.
        foreach ([59 => '287082', 1111111109 => '081804', 1111111111 => '050471', 1234567890 => '005924', 2000000000 => '279037', 20000000000 => '353130'] as $time => $code) {
            $this->assertSame(intdiv($time, 30), Factor::verify($secret, $code, $time, -1));
        }
    }

    public function test_window_replay_clock_and_invalid_inputs(): void
    {
        $secret = '12345678901234567890';
        $this->assertSame(1, Factor::verify($secret, '287082', 30, -1));
        $this->assertSame(1, Factor::verify($secret, '287082', 60, -1));
        $this->assertNull(Factor::verify($secret, '287082', 90, -1));
        $this->assertNull(Factor::verify($secret, '287082', 59, 1));
        $this->assertNull(Factor::verify($secret, '287082', 59, 2));
        $this->assertNull(Factor::verify($secret, '287082', -1, -1));
        $this->assertNull(Factor::verify($secret, '287082', 59, -2));
        $this->assertNull(Factor::verify($secret, '28708x', 59, -1));
        $this->assertNull(Factor::verify('short', '287082', 59, -1));
        $this->assertNull(Factor::verify($secret, '000000', 59, -1));
    }

    public function test_recovery_is_single_use_scoped_expiring_and_reauthenticated(): void
    {
        $key = str_repeat('k', 32);
        $code = str_repeat('a', 32);
        $other = str_repeat('b', 32);
        $digest = Factor::recoveryDigest($key, 1, 2, $code);
        $otherDigest = Factor::recoveryDigest($key, 1, 2, $other);
        $this->assertNotNull($digest);
        $this->assertNotSame($digest, Factor::recoveryDigest($key, 2, 2, $code));
        $this->assertNotSame($digest, Factor::recoveryDigest($key, 1, 3, $code));
        $this->assertNull(Factor::recoveryDigest('short', 1, 2, $code));
        $this->assertNull(Factor::recoveryDigest($key, 1, 2, '123456'));
        $left = Factor::consume($key, 1, 2, $code, [$digest, $otherDigest], 9, 10, true);
        $this->assertSame([$otherDigest], $left);
        $this->assertNull(Factor::consume($key, 1, 2, $code, $left, 9, 10, true));
        $this->assertNull(Factor::consume($key, 1, 2, $code, [$digest], 10, 10, true));
        $this->assertNull(Factor::consume($key, 1, 2, $code, [$digest], 9, 10, false));
        $this->assertNull(Factor::consume($key, 1, 3, $code, [$digest], 9, 10, true));
        $this->assertNull(Factor::consume($key, 2, 2, $code, [$digest], 9, 10, true));
        $this->assertNull(Factor::consume($key, 1, 2, $code, [$digest, $digest], 9, 10, true));
    }

    public function test_session_generation_revocation_and_expiry(): void
    {
        $this->assertTrue(Factor::sessionCurrent(1, 1, 2, 2, true, 5, 9, 10));
        $this->assertFalse(Factor::sessionCurrent(1, 1, 2, 3, true, 5, 9, 10));
        $this->assertFalse(Factor::sessionCurrent(1, 1, 2, 2, false, 5, 9, 10));
        $this->assertFalse(Factor::sessionCurrent(1, 2, 2, 2, true, 5, 9, 10));
        $this->assertFalse(Factor::sessionCurrent(1, 1, 2, 2, true, 5, 10, 10));
        $this->assertFalse(Factor::sessionCurrent(1, 1, 2, 2, true, 5, 4, 10));
    }
}
