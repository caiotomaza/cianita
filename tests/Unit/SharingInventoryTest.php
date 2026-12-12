<?php

namespace Tests\Unit;

use App\Services\Identity\SharingInventory;
use PHPUnit\Framework\TestCase;

class SharingInventoryTest extends TestCase
{
    public function test_origin_is_relative_to_the_requested_scope(): void
    {
        $this->assertSame('direct', SharingInventory::origin(null, null));
        $this->assertSame('direct', SharingInventory::origin(4, 4));
        $this->assertSame('inherited', SharingInventory::origin(null, 4));
        $this->assertSame('inherited', SharingInventory::origin(3, 4));
    }
}
