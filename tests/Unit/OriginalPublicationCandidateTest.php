<?php

namespace Tests\Unit;

use App\Support\Experimental\Documents\OriginalPublicationCandidate;
use PHPUnit\Framework\TestCase;

class OriginalPublicationCandidateTest extends TestCase
{
    private const BYTES = 'dados sinteticos';

    private static function quarantined(string $mode = 'required'): OriginalPublicationCandidate
    {
        return OriginalPublicationCandidate::quarantine(self::BYTES, 'policy-1', $mode);
    }

    public function test_every_stage_requires_matching_original_and_explicit_evidence(): void
    {
        $hash = hash('sha256', self::BYTES);
        $size = strlen(self::BYTES);
        $q = self::quarantined();
        $this->assertFalse($q->readable($hash, $size, 'policy-1', true, true, true));
        $this->assertSame($q, $q->prepare('policy-1', true, true, true));
        $v = $q->validate($hash, $size, 'policy-1', true, 'passed', 'clean');
        $this->assertSame('validated', $v->state);
        $this->assertSame($v, $v->prepare('policy-1', true, false, true));
        $this->assertSame($v, $v->prepare('policy-1', true, true, false));
        $p = $v->prepare('policy-1', true, true, true);
        $this->assertSame('prepared', $p->state);
        $this->assertFalse($p->readable($hash, $size, 'policy-1', true, true, true));
        $this->assertSame($p, $p->commit($hash, $size, 'policy-1', true, true, true, false));
        $this->assertSame($p, $p->commit($hash, $size, 'policy-1', true, false, true, true));
        $this->assertSame($p, $p->commit($hash, $size, 'policy-2', true, true, true, true));
        $this->assertSame('blocked', $p->commit($hash, $size - 1, 'policy-1', true, true, true, true)->state);
        $c = $p->commit($hash, $size, 'policy-1', true, true, true, true);
        $this->assertSame('committed', $c->state);
        $this->assertTrue($c->readable($hash, $size, 'policy-1', true, true, true));
        $this->assertFalse($c->readable($hash, $size, 'policy-1', true, false, true));
        $this->assertFalse($c->readable($hash, $size, 'policy-1', true, true, false));
        $this->assertFalse($c->readable($hash, $size, 'policy-2', true, true, true));
        $this->assertFalse($c->readable(str_repeat('a', 64), $size, 'policy-1', true, true, true));
        $this->assertFalse($c->readable($hash, $size, 'policy-1', false, true, true));
        $this->assertSame('quarantined', $q->state);
    }

    public function test_scanner_error_or_missing_approval_never_releases_original(): void
    {
        $q = self::quarantined();
        $hash = hash('sha256', self::BYTES);
        $size = strlen(self::BYTES);
        foreach (['unavailable', 'timeout', 'error', 'not-required', 'unknown'] as $scan) {
            $this->assertSame($q, $q->validate($hash, $size, 'policy-1', true, 'passed', $scan));
        }
        $this->assertSame($q, $q->validate($hash, $size, 'policy-1', false, 'passed', 'clean'));
        $this->assertSame($q, $q->validate($hash, $size, 'policy-1', true, 'preflight-only', 'clean'));
        $this->assertSame($q, $q->validate($hash, $size, 'policy-2', true, 'passed', 'clean'));
        $blocked = $q->validate($hash, $size, 'policy-1', true, 'passed', 'infected');
        $this->assertSame('blocked', $blocked->state);
        $this->assertSame($blocked, $blocked->validate($hash, $size, 'policy-1', true, 'passed', 'clean'));
        $this->assertSame('blocked', $q->validate(str_repeat('0', 64), $size, 'policy-1', true, 'passed', 'clean')->state);
        $this->assertSame('blocked', $q->validate($hash, $size, 'policy-1', true, 'rejected', 'clean')->state);
    }

    public function test_optional_scanner_is_not_a_fallback_from_required_mode(): void
    {
        $hash = hash('sha256', self::BYTES);
        $size = strlen(self::BYTES);
        $q = self::quarantined('disabled-approved');
        $this->assertSame($q, $q->validate($hash, $size, 'policy-1', false, 'passed', 'not-required'));
        $this->assertSame($q, $q->validate($hash, $size, 'policy-1', true, 'passed', 'unavailable'));
        $this->assertSame('validated', $q->validate($hash, $size, 'policy-1', true, 'passed', 'not-required')->state);
        $this->assertNull(OriginalPublicationCandidate::quarantine(self::BYTES, 'policy-1', 'optional'));
        $this->assertNull(OriginalPublicationCandidate::quarantine('', 'policy-1', 'required'));
        $this->assertNull(OriginalPublicationCandidate::quarantine(self::BYTES, '', 'required'));
    }
}
