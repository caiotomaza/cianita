<?php

namespace Tests\Unit;

use App\Support\Experimental\Search\SearchTextCandidate;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SearchTextCandidateTest extends TestCase
{
    public function test_portuguese_query_folds_case_accents_and_whitespace(): void
    {
        $this->assertSame('cafe revisao', SearchTextCandidate::query("  CAFÉ\tRevisão "));
        $this->assertSame('acao', SearchTextCandidate::query("Ac\u{0327}a\u{0303}o"));
        $this->assertSame('cafe', SearchTextCandidate::fold('Café'));
        $this->assertSame(str_repeat('a', 40), SearchTextCandidate::query(str_repeat('a', 40)));
    }

    public static function invalidQueries(): array
    {
        return [
            [''], ['   '], ['a'], ['café a'], ["x\0y"], ["x\ny"], ["\xff"],
            ["cafe' OR 1=1"], ['cafe:*'], ['cafe | segredo'], ['cafe%'], ['cafe_'],
            [str_repeat('a', 41)], [implode(' ', array_fill(0, 9, 'cafe'))], [str_repeat('é', 81)],
            ["\u{0301}\u{0300}"],
        ];
    }

    #[DataProvider('invalidQueries')]
    public function test_query_rejects_invalid_or_abusive_input(string $query): void
    {
        $this->assertNull(SearchTextCandidate::query($query));
    }

    public function test_like_literal_escape_scope_and_pagination(): void
    {
        $this->assertSame('a!!b!%c!_%', SearchTextCandidate::prefix('a!b%c_'));
        $this->assertSame([3, 2], SearchTextCandidate::scope([3, 2, 3]));
        foreach ([[], [0], [-1], ['3'], [true], [2 => 3], range(1, 17)] as $scope) {
            $this->assertNull(SearchTextCandidate::scope($scope));
        }
        $this->assertTrue(SearchTextCandidate::pagination(1000, 20));
        $this->assertTrue(SearchTextCandidate::pagination(0, 1));
        foreach ([[-1, 20], [1001, 1], [0, 0], [0, 21], [PHP_INT_MAX, 20]] as $args) {
            $this->assertFalse(SearchTextCandidate::pagination(...$args));
        }
    }

    public function test_snippet_is_bounded_plain_text_and_not_markup(): void
    {
        $this->assertSame('‹img src=x onerror=alert(1)› Café', SearchTextCandidate::snippet("<img src=x onerror=alert(1)>\nCafé"));
        $this->assertSame(str_repeat('é', 160).'…', SearchTextCandidate::snippet(str_repeat('é', 161)));
        $this->assertSame('', SearchTextCandidate::snippet(''));
        $this->assertNull(SearchTextCandidate::snippet("\xff"));
        $this->assertNull(SearchTextCandidate::snippet(str_repeat('a', 65537)));
    }
}
