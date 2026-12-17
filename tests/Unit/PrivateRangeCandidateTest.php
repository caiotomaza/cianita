<?php

namespace Tests\Unit;

use App\Support\Experimental\Documents\PrivateRangeCandidate;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PrivateRangeCandidateTest extends TestCase
{
    public function test_full_and_single_ranges_with_exact_boundaries(): void
    {
        $this->assertSame(['status' => 200, 'offset' => 0, 'length' => 10, 'content_range' => null], PrivateRangeCandidate::plan(null, 10));
        $this->assertSame(['status' => 200, 'offset' => 0, 'length' => 0, 'content_range' => null], PrivateRangeCandidate::plan(null, 0));
        foreach (['bytes=2-4' => [2, 3, 'bytes 2-4/10'], 'bytes=9-' => [9, 1, 'bytes 9-9/10'], 'bytes=0-999' => [0, 10, 'bytes 0-9/10'], 'bytes=-3' => [7, 3, 'bytes 7-9/10'], 'bytes=-20' => [0, 10, 'bytes 0-9/10'], 'bytes=0002-0004' => [2, 3, 'bytes 2-4/10']] as $header => [$offset, $length, $range]) {
            $this->assertSame(['status' => 206, 'offset' => $offset, 'length' => $length, 'content_range' => $range], PrivateRangeCandidate::plan($header, 10));
        }
        $this->assertSame(PHP_INT_MAX, PrivateRangeCandidate::plan('bytes=0-', PHP_INT_MAX)['length']);
    }

    public static function rejectedRanges(): array
    {
        return [
            ['', 10],
            ['bytes=-', 10],
            ['bytes=-0', 10],
            ['bytes=10-', 10],
            ['bytes=5-4', 10],
            ['bytes=0-1,3-4', 10],
            ['bytes=+1-2', 10],
            ['bytes=0 - 1', 10],
            ["bytes=0-1\r\nX-Fake: x", 10],
            ['items=0-1', 10],
            ['bytes=0-1', 0],
            [null, -1],
            ['bytes=0-'.PHP_INT_MAX.'0', 10],
            ['bytes=-'.str_repeat('9', 129), 10],
        ];
    }

    #[DataProvider('rejectedRanges')]
    public function test_invalid_and_unsatisfiable_ranges_do_not_return_a_slice(?string $range, int $size): void
    {
        $this->assertNull(PrivateRangeCandidate::plan($range, $size));
    }
}
