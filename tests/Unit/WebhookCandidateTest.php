<?php

namespace Tests\Unit;

use App\Support\Experimental\Integrations\WebhookCandidate;
use PHPUnit\Framework\TestCase;

class WebhookCandidateTest extends TestCase
{
    private const SUB = '00000000-0000-4000-8000-000000000001';

    private const EVENT = '00000000-0000-4000-8000-000000000002';

    public function test_signature_binds_exact_bytes_event_destination_and_time(): void
    {
        $key = str_repeat('s', 32);
        $body = '{"revision":1}';
        $signature = WebhookCandidate::sign($key, self::SUB, self::EVENT, 100, $body);
        $this->assertSame(hash_hmac('sha256', "v1\n".self::SUB."\n".self::EVENT."\n100\n".$body, $key), $signature);
        $this->assertTrue(WebhookCandidate::verify($key, self::SUB, self::EVENT, 100, $body, $signature, 130, 30));
        $this->assertFalse(WebhookCandidate::verify($key, self::SUB, self::EVENT, 100, $body, $signature, 131, 30));
        $this->assertFalse(WebhookCandidate::verify($key, self::SUB, self::EVENT, 100, $body, $signature, 99, 30));
        $this->assertFalse(WebhookCandidate::verify($key, self::SUB, self::EVENT, 100, $body.' ', $signature, 100, 30));
        $this->assertFalse(WebhookCandidate::verify($key, self::EVENT, self::SUB, 100, $body, $signature, 100, 30));
        $this->assertFalse(WebhookCandidate::verify($key, self::SUB, self::EVENT, 101, $body, $signature, 101, 30));
        $this->assertNull(WebhookCandidate::sign('short', self::SUB, self::EVENT, 100, $body));
        $this->assertNull(WebhookCandidate::sign($key, self::SUB, self::EVENT, 100, str_repeat('a', 4097)));
    }

    public function test_ssrf_candidate_denies_non_global_or_mixed_dns_and_url_variants(): void
    {
        $url = 'https://workflow.example/webhook/synthetic';
        $this->assertTrue(WebhookCandidate::destination($url, [$url], ['8.8.8.8', '2606:4700:4700::1111']));
        $this->assertFalse(WebhookCandidate::destination($url, [], ['8.8.8.8']));
        $this->assertFalse(WebhookCandidate::destination($url, [$url], []));
        foreach (['127.0.0.1', '10.0.0.1', '169.254.169.254', '100.64.0.1', '::1', 'fc00::1', 'fe80::1', '::ffff:8.8.8.8', 'invalid'] as $ip) {
            $this->assertFalse(WebhookCandidate::destination($url, [$url], ['8.8.8.8', $ip]));
        }
        foreach (['http://workflow.example/webhook', 'https://user@workflow.example/webhook', 'https://workflow.example:8443/webhook', 'https://workflow.example/webhook?token=x', 'https://workflow.example/../webhook', 'https://127.0.0.1/webhook'] as $invalid) {
            $this->assertFalse(WebhookCandidate::destination($invalid, [$invalid], ['8.8.8.8']));
        }
    }

    public function test_deduplication_and_backoff_are_bounded_and_revocation_stops_retry(): void
    {
        $key = WebhookCandidate::deliveryKey(self::SUB, self::EVENT);
        $this->assertSame($key, WebhookCandidate::deliveryKey(self::SUB, self::EVENT));
        $this->assertNotSame($key, WebhookCandidate::deliveryKey(self::EVENT, self::SUB));
        $this->assertNull(WebhookCandidate::deliveryKey('invalid', self::EVENT));
        $hash = hash('sha256', 'synthetic');
        $this->assertSame('new', WebhookCandidate::classify($hash, null));
        $this->assertSame('duplicate', WebhookCandidate::classify($hash, $hash));
        $this->assertSame('conflict', WebhookCandidate::classify($hash, str_repeat('a', 64)));
        $this->assertSame('invalid', WebhookCandidate::classify('invalid', null));
        $this->assertSame(10, WebhookCandidate::retryDelay(1, 5, 10, 25, true, true));
        $this->assertSame(20, WebhookCandidate::retryDelay(2, 5, 10, 25, true, true));
        $this->assertSame(25, WebhookCandidate::retryDelay(3, 5, 10, 25, true, true));
        $this->assertNull(WebhookCandidate::retryDelay(5, 5, 10, 25, true, true));
        $this->assertNull(WebhookCandidate::retryDelay(1, 5, 10, 25, false, true));
        $this->assertNull(WebhookCandidate::retryDelay(1, 5, 10, 25, true, false));
    }
}
