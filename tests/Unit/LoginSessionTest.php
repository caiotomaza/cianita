<?php

namespace Tests\Unit;

use App\Support\LoginSession;
use PHPUnit\Framework\TestCase;

class LoginSessionTest extends TestCase
{
    public function test_remembered_session_has_fixed_expiry_without_inactivity_extension(): void
    {
        $start = 1800000000;
        $state = LoginSession::issue(true, $start);
        $end = $start + LoginSession::MAX_MINUTES * 60;
        $this->assertTrue(LoginSession::valid($state, $start + 86400, 120));
        $this->assertSame($end, LoginSession::cookieExpiry($state, $start + 86400, 120));
        $state['last_seen_at'] = $end - 1;
        $this->assertTrue(LoginSession::valid($state, $end - 1, 120));
        $this->assertFalse(LoginSession::valid($state, $end, 120));
        $this->assertSame(0, LoginSession::cookieExpiry($state, $end, 120));
    }

    public function test_unremembered_session_expires_on_inactivity_and_never_persists_cookie(): void
    {
        $start = 1800000000;
        $state = LoginSession::issue(false, $start);
        $this->assertTrue(LoginSession::valid($state, $start + 7199, 120));
        $this->assertFalse(LoginSession::valid($state, $start + 7200, 120));
        $this->assertSame(0, LoginSession::cookieExpiry($state, $start, 120));
        $state['last_seen_at'] = $start + 60;
        $this->assertTrue(LoginSession::valid($state, $start + 7259, 120));
    }

    public function test_missing_or_corrupt_policy_is_denied(): void
    {
        $start = 1800000000;
        foreach ([null, [], ['remember' => true], LoginSession::issue(true, $start + 1), ['remember' => '1', 'issued_at' => $start, 'last_seen_at' => $start]] as $state) {
            $this->assertFalse(LoginSession::valid($state, $start, 120));
            $this->assertSame(0, LoginSession::cookieExpiry($state, $start, 120));
        }
    }
}
