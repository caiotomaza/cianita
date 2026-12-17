<?php

namespace Tests\Unit;

use App\Support\Readiness;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class ReadinessTest extends TestCase
{
    public function test_all_probes_must_confirm_ready(): void
    {
        $yes = static fn (): bool => true;
        $this->assertSame(['ready' => true, 'checks' => ['database' => 'ready', 'redis' => 'ready', 'storage' => 'ready']], Readiness::assess($yes, $yes, $yes));
        $result = Readiness::assess(static fn () => throw new RuntimeException('private-secret'), static fn () => 'PONG', $yes);
        $this->assertSame(['ready' => false, 'checks' => ['database' => 'unavailable', 'redis' => 'unavailable', 'storage' => 'ready']], $result);
        $this->assertStringNotContainsString('private-secret', json_encode($result));
        $this->assertFalse(Readiness::assess($yes, $yes, static fn (): bool => false)['ready']);
    }

    public function test_redis_reply_is_not_truthiness(): void
    {
        foreach ([true, 'PONG', '+PONG'] as $value) {
            $this->assertTrue(Readiness::redisPong($value));
        }
        foreach ([false, null, 1, 'error', 'pong', []] as $value) {
            $this->assertFalse(Readiness::redisPong($value));
        }
    }
}
