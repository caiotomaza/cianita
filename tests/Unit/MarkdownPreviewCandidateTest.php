<?php

namespace Tests\Unit;

use App\Support\Experimental\Knowledge\MarkdownPreviewCandidate;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MarkdownPreviewCandidateTest extends TestCase
{
    public function test_gfm_structure_and_original_bytes_are_preserved(): void
    {
        $source = "---\r\nnome: Café\r\n---\r\n\r\n# Título 😀\r\n\r\n- [x] feito\r\n- [ ] aberto\r\n\r\n> citação\r\n\r\n| A | B |\r\n| --- | --- |\r\n| 1 | 2 |\r\n\r\n~~~\r\ncódigo\r\n~~~\r\n\r\n";
        $hash = hash('sha256', $source);
        $preview = MarkdownPreviewCandidate::render($source);

        foreach (['<h1>Título 😀</h1>', '<ul>', '[x]', '[ ]', '<blockquote>', '<table>', '<code>código'] as $expected) {
            $this->assertStringContainsString($expected, $preview);
        }
        $this->assertSame($hash, hash('sha256', $source));
        $this->assertStringEndsWith("\r\n\r\n", $source);
    }

    public function test_frontmatter_is_not_a_heading_and_callout_is_safe(): void
    {
        $source = "---\ntipo: referencia\ntags: [a, b]\n---\n\n# Nota\n\n> [!warning] Aviso **importante**\n> Texto do corpo\n\n| A | B |\n| --- | --- |\n| 1 | 2 |\n\n> [!note] <script>alert(1)</script>";
        $preview = MarkdownPreviewCandidate::render($source);
        $this->assertStringNotContainsString('tipo:', $preview);
        $this->assertStringNotContainsString('[!warning]', $preview);
        $this->assertStringContainsString('md-callout--warning', $preview);
        $this->assertStringContainsString('Aviso <strong>importante</strong>', $preview);
        $this->assertStringContainsString('<p>Texto do corpo</p>', $preview);
        $this->assertStringContainsString('md-table-scroll', $preview);
        $this->assertStringNotContainsString('<script>', $preview);
    }

    public function test_hostile_markup_and_every_link_or_image_are_inert(): void
    {
        $source = <<<'MARKDOWN'
<script>alert(1)</script>

<svg onload="alert(1)"></svg>

<img src="https://evil.example/track" onerror="alert(1)">

[externo](https://evil.example/) [interno](pasta/nota.md) [perigoso](javascript:alert%281%29)

![foto](https://evil.example/track) ![local](pasta/a.png) ![x](data:image/svg+xml;base64,AAAA)

[entidade](jav&#x61;script:alert%281%29) <https://evil.example/>

&lt;img src=x onerror=alert(1)&gt;

~~~html
<script>alert(1)</script>
~~~
MARKDOWN;
        $preview = MarkdownPreviewCandidate::render($source);

        foreach (['<script', '<svg', '<img', '<a ', '<iframe', '<input'] as $active) {
            $this->assertStringNotContainsString($active, $preview);
        }
        $this->assertDoesNotMatchRegularExpression('/<[^>]+\s(?:href|src|style|on\w+)\s*=/i', $preview);
        $this->assertStringContainsString('interno', $preview);
        $this->assertStringContainsString('[Imagem: foto]', $preview);
        $this->assertStringContainsString('&lt;script&gt;', $preview);
    }

    public function test_resolved_images_and_document_links_are_safe_and_preserve_callouts(): void
    {
        $id = '00000000-0000-4000-8000-000000000001';
        $index = new \App\Support\Experimental\Knowledge\AttachmentReferenceIndex([
            ['id' => $id, 'path' => 'Imagens/Figura 1.png'],
            ['id' => '00000000-0000-4000-8000-000000000002', 'path' => 'Manual.pdf'],
        ], 'Notas');
        $source = <<<'MARKDOWN'
> [!note] Exemplo
> ![[Imagens/Figura 1.png]]

![legenda](../Imagens/Figura%201.png)

[[Manual.pdf|Ler manual]] [[Outra#Seção|Título]]

`![[Imagens/Figura 1.png]]`

\![[Imagens/Figura 1.png]]

![[ausente.png]] ![remota](https://example.invalid/image.png)

<img src="/vaults/7/notes/00000000-0000-4000-8000-000000000001/image" onerror="alert(1)">
MARKDOWN;
        $html = MarkdownPreviewCandidate::render($source, $index->resolve(...), 7);
        $this->assertSame(2, substr_count($html, '<img class="md-embedded-image"'));
        $this->assertStringContainsString('src="/vaults/7/notes/'.$id.'/image"', $html);
        $this->assertStringContainsString('md-callout--info', $html);
        $this->assertStringContainsString('data-file-link="00000000-0000-4000-8000-000000000002"', $html);
        $this->assertStringContainsString('data-wikilink="Outra#Seção"', $html);
        $this->assertStringContainsString('anexo indisponível', $html);
        $this->assertStringNotContainsString('src="https://', $html);
        $this->assertStringNotContainsString('<img src=', $html);
        $this->assertDoesNotMatchRegularExpression('/<[^>]+\sonerror=/', $html);
    }

    public function test_destinations_are_never_authorized_by_syntax(): void
    {
        foreach (['nota.md', 'pasta/nota-1.md'] as $candidate) {
            $this->assertSame('unresolved', MarkdownPreviewCandidate::classifyDestination($candidate));
        }
        foreach (['', '//host/x', '/api/x', '../nota.md', 'a/../b', 'a\\b', '%2e%2e/x', 'https://host/x', 'javascript:alert(1)', "java\tscript:x", 'data:x', 'a?b', 'a#b', 'café.md'] as $blocked) {
            $this->assertSame('blocked', MarkdownPreviewCandidate::classifyDestination($blocked));
        }
    }

    public function test_empty_and_invalid_source_boundaries(): void
    {
        $this->assertSame('', MarkdownPreviewCandidate::render(''));
        foreach (["a\0b", "\xff", str_repeat('a', 65537)] as $invalid) {
            try {
                MarkdownPreviewCandidate::render($invalid);
                $this->fail('Fonte inválida aceita.');
            } catch (InvalidArgumentException $exception) {
                $this->assertSame('Fonte inválida para a prévia.', $exception->getMessage());
            }
        }
    }
    public function test_runtime_presentation_maps_original_lines_and_large_notes(): void
    {
        $source = "---\r\ntipo: teste\r\n---\r\n\r\n# Título\r\n\r\n| A | B |\r\n| --- | --- |\r\n| 1 | 2 |\r\n\r\n```sh\r\necho ok\r\n```\r\n";
        $result = MarkdownPreviewCandidate::presentation($source, null, 1, 200000);
        $this->assertStringContainsString('<h1>Título</h1>', $result['html']);
        $this->assertSame(['start' => 5, 'end' => 5], $result['blocks'][0]['range']);
        $this->assertSame(['start' => 7, 'end' => 9], $result['blocks'][1]['range']);
        $this->assertSame(['start' => 11, 'end' => 13], $result['blocks'][2]['range']);
        $large = str_repeat("Texto sintético.\n\n", 5000);
        $this->assertGreaterThan(65536, strlen($large));
        $this->assertCount(5000, MarkdownPreviewCandidate::presentation($large, null, 1, 200000)['blocks']);
    }

    public function test_runtime_presentation_keeps_untrusted_markup_inert(): void
    {
        $result = MarkdownPreviewCandidate::presentation("<script>alert(1)</script>\n\n![x](https://example.invalid/x.png)", null, 1, 200000);
        $this->assertStringNotContainsString('<script>', $result['html']);
        $this->assertStringNotContainsString('src="https://', $result['html']);
    }
}
