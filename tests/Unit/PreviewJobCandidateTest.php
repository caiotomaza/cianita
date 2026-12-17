<?php

namespace Tests\Unit;

use App\Support\Experimental\Documents\PreviewJobCandidate;
use PHPUnit\Framework\TestCase;

class PreviewJobCandidateTest extends TestCase
{
    private const ID = '9e81d3a1-8c68-43bc-bd62-f5af1069be1b';

    private function key(int $vault = 1, int $version = 1, string $renderer = 'renderer-1', string $policy = 'policy-1'): string
    {
        return PreviewJobCandidate::key($vault, self::ID, $version, str_repeat('a', 64), $renderer, $policy);
    }

    public function test_key_is_stable_and_bound_to_scope_version_hash_renderer_and_policy(): void
    {
        $key = $this->key();
        $this->assertSame($key, $this->key());
        $this->assertNotSame($key, $this->key(2));
        $this->assertNotSame($key, $this->key(1, 2));
        $this->assertNotSame($key, $this->key(1, 1, 'renderer-2'));
        $this->assertNotSame($key, $this->key(1, 1, 'renderer-1', 'policy-2'));
        $this->assertNotSame($key, PreviewJobCandidate::key(1, self::ID, 1, str_repeat('b', 64), 'renderer-1', 'policy-1'));
        $this->assertNull(PreviewJobCandidate::key(1, '../x', 1, str_repeat('a', 64), 'renderer-1', 'policy-1'));
        $this->assertNull(PreviewJobCandidate::pending($key, 1, 1, 0));
    }

    public function test_start_publish_and_read_require_current_scope_and_evidence(): void
    {
        $key = $this->key();
        $lease = str_repeat('c', 64);
        $out = str_repeat('d', 64);
        $q = PreviewJobCandidate::pending($key, 7, 3, 2);
        $this->assertSame($q, $q->start($key, 7, 3, true, true, false, $lease));
        $this->assertSame($q, $q->start($key, 7, 3, true, false, true, $lease));
        $this->assertSame($q, $q->start($key, 7, 4, true, true, true, $lease));
        $p = $q->start($key, 7, 3, true, true, true, $lease);
        $this->assertSame('processing', $p->state);
        $this->assertSame($p, $p->complete($lease, $key, 7, 3, true, true, true, $out, true, true, false));
        $this->assertSame($p, $p->start($key, 7, 3, true, true, true, $lease));
        $this->assertFalse($p->readable($key, 7, 3, true, true, true, $out));
        $this->assertSame($p, $p->complete($lease, $key, 7, 3, true, true, true, $out, true, false, true));
        $this->assertSame('revoked', $p->complete($lease, $key, 7, 4, true, true, true, $out, true, true, true)->failure);
        $this->assertSame('invalid_output', $p->complete($lease, $key, 7, 3, true, true, true, $out, false, true, true)->failure);
        $v = $p->complete($lease, $key, 7, 3, true, true, true, $out, true, true, true);
        $this->assertSame('available', $v->state);
        $this->assertTrue($v->readable($key, 7, 3, true, true, true, $out));
        $this->assertFalse($v->readable($key, 8, 3, true, true, true, $out));
        $this->assertFalse($v->readable($key, 7, 3, false, true, true, $out));
        $this->assertFalse($v->readable($this->key(1, 2), 7, 3, true, true, true, $out));
        $this->assertFalse($v->readable($key, 7, 3, true, true, true, str_repeat('e', 64)));
    }

    public function test_lease_cannot_be_reused_after_multiple_retries(): void
    {
        $key = $this->key();
        $a = str_repeat('a', 64);
        $b = str_repeat('b', 64);
        $p = PreviewJobCandidate::pending($key, 7, 3, 3)->start($key, 7, 3, true, true, true, $a);
        $q = $p->fail($a, 'timeout', true)->retry($key, 7, 3, true, true);
        $p2 = $q->start($key, 7, 3, true, true, true, $b);
        $q2 = $p2->fail($b, 'timeout', true)->retry($key, 7, 3, true, true);
        $this->assertSame($q2, $q2->start($key, 7, 3, true, true, true, $a));
        $this->assertSame($q2, $q2->start($key, 7, 3, true, true, true, $b));
        $this->assertSame('processing', $q2->start($key, 7, 3, true, true, true, str_repeat('c', 64))->state);
    }

    public function test_retry_is_bounded_requires_process_stop_and_rejects_stale_lease(): void
    {
        $key = $this->key();
        $a = str_repeat('a', 64);
        $b = str_repeat('b', 64);
        $p = PreviewJobCandidate::pending($key, 7, 3, 2)->start($key, 7, 3, true, true, true, $a);
        $this->assertSame($p, $p->fail($a, 'timeout', false));
        $failed = $p->fail($a, 'timeout', true);
        $this->assertSame('failed', $failed->state);
        $this->assertSame($failed, $failed->retry($key, 7, 3, false, true));
        $q = $failed->retry($key, 7, 3, true, true);
        $this->assertSame('pending', $q->state);
        $this->assertSame($q, $q->start($key, 7, 3, true, true, true, $a));
        $p2 = $q->start($key, 7, 3, true, true, true, $b);
        $this->assertSame(2, $p2->attempt);
        $this->assertSame($p2, $p2->fail($a, 'timeout', true));
        $this->assertSame($p2, $p2->complete($a, $key, 7, 3, true, true, true, $a, true, true, true));
        $f2 = $p2->fail($b, 'crash', true);
        $this->assertSame($f2, $f2->retry($key, 7, 3, true, true));
        $unsupported = $p->fail($a, 'unsupported', true);
        $this->assertSame('unsupported', $unsupported->state);
        $this->assertSame($unsupported, $unsupported->retry($key, 7, 3, true, true));
        $this->assertSame('internal', $p->fail($a, 'segredo em stderr', true)->failure);
    }
}
