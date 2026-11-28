<?php

namespace Tests\Unit;

use App\Support\NoteReference;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class NoteReferenceTest extends TestCase
{
    public static function references(): array
    {
        return [
            'lowercase' => ['9e81d3a1-8c68-43bc-bd62-f5af1069be1b', '9e81d3a1-8c68-43bc-bd62-f5af1069be1b'],
            'uppercase' => ['9E81D3A1-8C68-43BC-BD62-F5AF1069BE1B', '9e81d3a1-8c68-43bc-bd62-f5af1069be1b'],
            'empty' => ['', null],
            'traversal' => ['../notas', null],
            'invalid hex' => ['ge81d3a1-8c68-43bc-bd62-f5af1069be1b', null],
            'whitespace' => [' 9e81d3a1-8c68-43bc-bd62-f5af1069be1b', null],
            'newline' => ["9e81d3a1-8c68-43bc-bd62-f5af1069be1b\n", null],
            'braces' => ['{9e81d3a1-8c68-43bc-bd62-f5af1069be1b}', null],
            'short' => ['9e81d3a1', null],
            'null byte' => ["9e81d3a1-8c68-43bc-bd62-f5af1069be1b\0", null],
        ];
    }

    #[DataProvider('references')]
    public function test_canonical_reference(string $reference, ?string $expected): void
    {
        $this->assertSame($expected, NoteReference::canonicalUuid($reference));
    }
}
