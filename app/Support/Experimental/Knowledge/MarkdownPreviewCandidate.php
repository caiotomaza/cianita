<?php

namespace App\Support\Experimental\Knowledge;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use InvalidArgumentException;
use App\Support\NoteReference;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Parser\MarkdownParser;
use League\CommonMark\Node\Block\AbstractBlock;
use League\CommonMark\Renderer\HtmlRenderer;
use RuntimeException;

/** Prévia Markdown limitada; não é autorização nem sanitizador de HTML geral. */
final class MarkdownPreviewCandidate
{
    private const TAGS = ['p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li', 'blockquote', 'pre', 'code', 'em', 'strong', 'del', 'table', 'thead', 'tbody', 'tr', 'th', 'td'];

    public static function classifyDestination(string $value): string
    {
        // Uma referência lógica candidata nunca implica autorização.
        return preg_match('/\A[A-Za-z0-9_-][A-Za-z0-9_.-]*(?:\/[A-Za-z0-9_-][A-Za-z0-9_.-]*)*\z/D', $value) === 1
            ? 'unresolved'
            : 'blocked';
    }

    public static function render(string $source, ?callable $resolve = null, ?int $vaultId = null): string
    {
        self::validateSource($source, 65536);
        $converter = new MarkdownConverter(self::environment());

        return self::sanitize((string) $converter->convert(MarkdownFrontmatter::split($source)['body']), $resolve, $vaultId);
    }

    /** Parser único para o documento: referências e listas continuam com o contexto integral.
     * Intervalos são linhas da fonte original (1-based, inclusive), nunca HTML convertido em Markdown.
     */
    public static function presentation(string $source, ?callable $resolve, int $vaultId, int $maxBytes): array
    {
        self::validateSource($source, $maxBytes);
        $body = MarkdownFrontmatter::split($source)['body'];
        $prefix = substr($source, 0, strlen($source) - strlen($body));
        $lineOffset = preg_match_all('/\r\n|\r|\n/', $prefix);
        $lines = preg_split('/\r\n|\r|\n/', $body);
        $lineCount = preg_match_all('/\r\n|\r|\n/', $source) + 1;
        $environment = self::environment();
        $document = (new MarkdownParser($environment))->parse($body);
        $renderer = new HtmlRenderer($environment);
        $blocks = [];
        $last = 0;
        foreach ($document->children() as $node) {
            $html = self::sanitize($renderer->renderNodes([$node]), $resolve, $vaultId);
            if ($html === '') {
                continue;
            }
            // Extensions may supply nodes without source coordinates. Never infer an edit range from HTML alone.
            $start = $node instanceof AbstractBlock ? $node->getStartLine() : null;
            $end = $node instanceof AbstractBlock ? $node->getEndLine() : null;
            if ($node instanceof \League\CommonMark\Extension\Table\Table && is_int($start) && is_int($end) && $start > 0) {
                // Some table parsers start at the separator, rather than the replaced header paragraph.
                $separator = '/\A\s*\|?(?:\s*:?-+:?\s*\|)+\s*:?-*:?[ \t]*\z/';
                if ($start > 1 && preg_match($separator, $lines[$start - 1] ?? '') === 1
                    && str_contains($lines[$start - 2] ?? '', '|') && preg_match($separator, $lines[$start - 2]) !== 1) {
                    $start--;
                }
                if (preg_match($separator, $lines[$start] ?? '') !== 1) {
                    $start = null;
                }
            }
            $valid = is_int($start) && is_int($end) && $start > 0 && $end >= $start
                && $start + $lineOffset > $last && $end + $lineOffset <= $lineCount;
            $range = $valid ? ['start' => $start + $lineOffset, 'end' => $end + $lineOffset] : null;
            if ($valid) {
                $last = $range['end'];
            }
            $blocks[] = ['html' => $html, 'range' => $range];
        }

        return ['html' => implode("\n", array_column($blocks, 'html')), 'blocks' => $blocks];
    }

    /** Custo conservador do AST; orçamento é derivado da memória disponível pelo chamador. */
    public static function estimatedCost(string $source): int
    {
        // Muitas linhas/elementos curtos podem consumir mais memória que um texto longo.
        $cost = strlen($source) + 64 * (substr_count($source, "\n") + substr_count($source, "\r") - substr_count($source, "\r\n") + 1);
        foreach (['*', '_', '`', '[', '<', '|', '>', '#'] as $marker) {
            $cost += 16 * substr_count($source, $marker);
        }

        return $cost;
    }

    private static function validateSource(string $source, int $maxBytes): void
    {
        if ($maxBytes < 1 || strlen($source) > $maxBytes || str_contains($source, "\0") || preg_match('//u', $source) !== 1) {
            throw new InvalidArgumentException('Fonte inválida para a prévia.');
        }
    }

    private static function environment(): Environment
    {
        $environment = new Environment([
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
            'max_delimiters_per_line' => 200,
        ]);
        $environment->addExtension(new CommonMarkCoreExtension);
        $environment->addExtension(new GithubFlavoredMarkdownExtension);
        $environment->addInlineParser(new AttachmentInlineParser, 210);
        $environment->addRenderer(ReferenceToken::class, new AttachmentTokenRenderer);

        return $environment;
    }

    private static function sanitize(string $rendered, ?callable $resolve, ?int $vaultId): string
    {
        // A saída intermediária nunca é entregue ao navegador.
        $document = new DOMDocument;
        if (! $document->loadHTML('<!doctype html><html><head><meta charset="UTF-8"></head><body>'.$rendered.'</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            throw new RuntimeException('Prévia experimental indisponível.');
        }
        $body = $document->getElementsByTagName('body')->item(0);
        if ($body === null) {
            throw new RuntimeException('Prévia experimental indisponível.');
        }

        return self::children($body, $resolve, $vaultId);
    }

    private static function children(DOMNode $node, ?callable $resolve, ?int $vaultId): string
    {
        $output = '';
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMText) {
                $output .= self::escape($child->data);

                continue;
            }
            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = $child->tagName;
            if ($tag === 'a') {
                $output .= self::children($child, $resolve, $vaultId);
            } elseif ($tag === 'img') {
                $output .= self::attachment($child->getAttribute('src'), $child->getAttribute('alt'), 'markdown-image', $resolve, $vaultId);
            } elseif ($tag === 'span' && $child->hasAttribute('data-cianita-attachment')) {
                $parts = explode('|', $child->getAttribute('data-cianita-attachment'), 2);
                $kind = $child->getAttribute('data-cianita-kind');
                $output .= self::attachment($parts[0], $parts[1] ?? $parts[0], $kind, $resolve, $vaultId);
            } elseif ($tag === 'input' && $child->getAttribute('type') === 'checkbox') {
                $output .= $child->hasAttribute('checked') ? '[x] ' : '[ ] ';
            } elseif ($tag === 'br' || $tag === 'hr') {
                $output .= '<'.$tag.'>';
            } elseif ($tag === 'blockquote' && ($callout = self::callout($child, $resolve, $vaultId)) !== null) {
                $output .= $callout;
            } elseif ($tag === 'table') {
                $output .= '<div class="md-table-scroll"><table>'.self::children($child, $resolve, $vaultId).'</table></div>';
            } elseif (in_array($tag, self::TAGS, true)) {
                $output .= '<'.$tag.'>'.self::children($child, $resolve, $vaultId).'</'.$tag.'>';
            }
            // Elementos desconhecidos e seus descendentes são descartados.
        }

        return $output;
    }

    /** Somente classes e ícone definidos pela aplicação; nenhum atributo vem da nota. */
    private static function callout(DOMElement $quote, ?callable $resolve, ?int $vaultId): ?string
    {
        $paragraph = $quote->firstElementChild;
        $first = $paragraph?->firstChild;
        if ($paragraph?->tagName !== 'p' || ! $first instanceof DOMText
            || preg_match('/\A\[!([a-zA-Z-]+)\]([+-]?)[ \t]*/', $first->data, $match) !== 1) {
            return null;
        }
        $type = strtolower($match[1]);
        [$tone, $label, $path] = match ($type) {
            'warning', 'caution', 'attention' => ['warning', 'Atenção', 'M12 3 22 21H2Z M12 9v5 M12 17h.01'],
            'danger', 'error', 'bug', 'failure', 'fail', 'missing' => ['error', 'Atenção', 'M12 3 22 21H2Z M12 9v5 M12 17h.01'],
            'tip', 'hint', 'important', 'success', 'check', 'done' => ['success', 'Dica', 'M5 12l4 4L19 6'],
            default => ['info', 'Nota', 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20 M12 11v6 M12 7h.01'],
        };
        // Preservar o restante do parágrafo, inclusive marcação inline, sem HTML de usuário.
        $first->data = substr($first->data, strlen($match[0]));
        $icon = '<svg class="callout-icon app-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="'.$path.'"></path></svg>';
        $title = $quote->ownerDocument->createElement('div');
        $body = $quote->ownerDocument->createElement('p');
        $inBody = false;
        foreach ($paragraph->childNodes as $node) {
            if (! $inBody && $node instanceof DOMText && str_contains($node->data, "\n")) {
                [$before, $after] = explode("\n", $node->data, 2);
                $title->appendChild($quote->ownerDocument->createTextNode($before));
                $body->appendChild($quote->ownerDocument->createTextNode($after));
                $inBody = true;
            } elseif (! $inBody && $node instanceof DOMElement && $node->tagName === 'br') {
                $inBody = true;
            } else {
                ($inBody ? $body : $title)->appendChild($node->cloneNode(true));
            }
        }
        $content = self::children($title, $resolve, $vaultId);
        $paragraphBody = self::children($body, $resolve, $vaultId);
        $quote->removeChild($paragraph);
        if (trim($content) === '') {
            $content = self::escape($label);
        }
        $bodyHtml = trim($paragraphBody) === '' ? '' : '<p>'.$paragraphBody.'</p>';

        return '<aside class="md-callout md-callout--'.$tone.'"><div class="md-callout-heading">'.$icon.'<div>'.$content.'</div></div>'.$bodyHtml.self::children($quote, $resolve, $vaultId).'</aside>';
    }

    /** O único URL ativo é construído com identificadores validados pelo servidor. */
    private static function attachment(string $destination, string $label, string $kind, ?callable $resolve, ?int $vaultId): string
    {
        if ($kind === 'wiki') {
            // Não há href; ao clicar o servidor resolve a referência da versão salva.
            return $resolve === null ? self::escape('[['.$destination.($label === $destination ? '' : '|'.$label).']]')
                : '<button type="button" class="wiki-note-link" data-wikilink="'.self::escape($destination).'">'.self::escape($label).'</button>';
        }
        $id = $resolve !== null && $vaultId !== null && $vaultId > 0 && in_array($kind, ['embed', 'markdown-image', 'document'], true)
            ? $resolve($destination, $kind) : null;
        if (! is_string($id) || NoteReference::canonicalUuid($id) !== $id) {
            return $kind === 'markdown-image' ? '[Imagem: '.self::escape($label).']'
                : '<span class="md-attachment-unavailable">'.self::escape($label).' — anexo indisponível</span>';
        }
        if ($kind === 'document') {
            return '<button type="button" class="wiki-note-link" data-file-link="'.$id.'">'.self::escape($label).'</button>';
        }

        return '<img class="md-embedded-image" src="/vaults/'.$vaultId.'/notes/'.$id.'/image" alt="'.self::escape($label).'" loading="lazy" decoding="async">';
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
