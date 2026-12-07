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
                $this->assertSame('Fonte inválida para o ensaio.', $exception->getMessage());
            }
        }
    }
}
