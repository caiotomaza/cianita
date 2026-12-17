<?php

namespace Tests\Unit;

use App\Support\LocalHttpPolicy;
use PHPUnit\Framework\TestCase;

class LocalHttpPolicyTest extends TestCase
{
    public function test_only_explicit_loopback_hosts_are_admitted(): void
    {
        foreach (['localhost', 'LOCALHOST', '127.0.0.1', '[::1]', '::1'] as $host) {
            $this->assertTrue(LocalHttpPolicy::permits($host));
        }
        foreach (['', 'localhost.example.invalid', '127.1', '0.0.0.0', '192.168.1.2', 'example.invalid', 'localhost.'] as $host) {
            $this->assertFalse(LocalHttpPolicy::permits($host));
        }
    }

    public function test_headers_deny_external_content_and_private_cache(): void
    {
        $headers = LocalHttpPolicy::headers();
        $this->assertStringContainsString('no-store', $headers['Cache-Control']);
        $this->assertStringContainsString("frame-ancestors 'none'", $headers['Content-Security-Policy']);
        $this->assertStringNotContainsString('unsafe-inline', $headers['Content-Security-Policy']);
        $this->assertStringNotContainsString('unsafe-eval', $headers['Content-Security-Policy']);
        $this->assertSame('nosniff', $headers['X-Content-Type-Options']);
    }
}
