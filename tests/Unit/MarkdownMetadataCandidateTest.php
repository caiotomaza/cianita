<?php

namespace Tests\Unit;

use App\Support\Experimental\Knowledge\MarkdownMetadataCandidate;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MarkdownMetadataCandidateTest extends TestCase
{
    public function test_derives_properties_tags_aliases_and_links_without_mutating_source(): void
    {
        $source = "---\r\ntitle: Café\r\ntags:\r\n  - redes\r\n  - \"#infra\"\r\naliases:\r\n  - Café antigo\r\n---\r\n\r\n# Título\r\n\r\n[[Café|ver]] [nota](pasta/nota.md) #infra #rede/lan\r\n";
        $hash = hash('sha256', $source);
        $result = MarkdownMetadataCandidate::analyze($source);
        $this->assertNotNull($result);
        $this->assertSame($hash, $result['sha256']);
        $this->assertSame($hash, hash('sha256', $source));
        $this->assertSame('Café', $result['properties']['title']);
        $this->assertSame(['redes', 'infra', 'rede/lan'], $result['tags']);
        $this->assertSame(['Café antigo'], $result['aliases']);
        $this->assertSame([
            ['kind' => 'wiki', 'destination' => 'Café'],
            ['kind' => 'relative', 'destination' => 'pasta/nota.md'],
        ], $result['links']);
        $this->assertSame($result, MarkdownMetadataCandidate::analyze($source));
    }

    public function test_code_escapes_image_and_link_labels_do_not_generate_references(): void
    {
        $source = <<<'MARKDOWN'
~~~md
[[secreto]] #interno
~~~

    [[indentado]] #codigo

\[[literal]] \#literal

![#imagem](foto.png) [#rotulo](nota.md) ![[embed]]

[[visivel]] #ok
MARKDOWN;
        $result = MarkdownMetadataCandidate::analyze($source);
        $this->assertNotNull($result);
        $this->assertSame(['ok'], $result['tags']);
        $this->assertSame([
            ['kind' => 'relative', 'destination' => 'nota.md'],
            ['kind' => 'wiki', 'destination' => 'visivel'],
        ], $result['links']);
    }

    public static function invalidSources(): array
    {
        return [
            'unclosed' => ["---\ntitle: A\n"],
            'anchor' => ["---\na: &ref texto\n---\n"],
            'alias' => ["---\na: *ref\n---\n"],
            'tag' => ["---\na: !!php/object x\n---\n"],
            'nested' => ["---\na:\n  b: x\n---\n"],
            'merge key' => ["---\n<<: x\n---\n"],
            'nested flow list' => ["---\ntags: [a, [b]]\n---\n"],
            'bad flow list' => ["---\ntags: [a, ]\n---\n"],
            'duplicate' => ["---\na: x\na: y\n---\n"],
            'multiline' => ["---\na: |\n  texto\n---\n"],
            'bad tag' => ["---\ntags: \"a b\"\n---\n"],
            'bad alias' => ["---\naliases: \"../nota\"\n---\n"],
            'property overflow' => ["---\n".implode("\n", array_map(fn ($n) => 'p'.$n.': x', range(1, 33)))."\n---\n"],
            'list overflow' => ["---\ntags:\n".str_repeat("  - a\n", 65)."---\n"],
            'scalar overflow' => ["---\na: ".str_repeat('a', 257)."\n---\n"],
            'source overflow' => [str_repeat('x', 65537)],
            'links overflow' => [str_repeat("[[a]]\n", 129)],
            'tags overflow' => [str_repeat("#a\n", 129)],
            'invalid UTF8' => ["\xff"],
            'NUL' => ["x\0y"],
            'BOM' => ["\xEF\xBB\xBF---\na: x\n---"],
            'raw html' => ['<div>[[x]]</div>'],
            'inline html' => ['Texto <span>[[x]]</span>'],
        ];
    }

    #[DataProvider('invalidSources')]
    public function test_unsupported_or_oversized_source_has_no_partial_index(string $source): void
    {
        $this->assertNull(MarkdownMetadataCandidate::analyze($source));
    }

    public function test_empty_and_unicode_tag_are_deterministic(): void
    {
        $result = MarkdownMetadataCandidate::analyze('');
        $this->assertSame(['sha256' => hash('sha256', ''), 'properties' => [], 'tags' => [], 'aliases' => [], 'links' => []], $result);
        $this->assertSame(['Café'], MarkdownMetadataCandidate::analyze("#Cafe\u{0301} #Café")['tags']);
        $this->assertNotNull(MarkdownMetadataCandidate::analyze(str_repeat('x', 65536)));
    }
}
