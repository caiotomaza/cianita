<?php

namespace App\Support\Experimental\Knowledge;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use InvalidArgumentException;
use League\CommonMark\GithubFlavoredMarkdownConverter;
use RuntimeException;

/** Ensaio isolado, não usar como endpoint, autorização ou sanitizador geral. */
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

    public static function render(string $source): string
    {
        // Limite experimental de bytes, não política de quota do produto.
        if (strlen($source) > 65536 || str_contains($source, "\0") || preg_match('//u', $source) !== 1) {
            throw new InvalidArgumentException('Fonte inválida para o ensaio.');
        }

        $converter = new GithubFlavoredMarkdownConverter([
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
            'max_delimiters_per_line' => 200,
        ]);
        $rendered = (string) $converter->convert($source);
        // A saída intermediária nunca é entregue ao navegador.
        $document = new DOMDocument;
        if (! $document->loadHTML('<!doctype html><html><head><meta charset="UTF-8"></head><body>'.$rendered.'</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            throw new RuntimeException('Prévia experimental indisponível.');
        }
        $body = $document->getElementsByTagName('body')->item(0);
        if ($body === null) {
            throw new RuntimeException('Prévia experimental indisponível.');
        }

        return self::children($body);
    }

    private static function children(DOMNode $node): string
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
                $output .= self::children($child);
            } elseif ($tag === 'img') {
                $output .= '[Imagem: '.self::escape($child->getAttribute('alt')).']';
            } elseif ($tag === 'input' && $child->getAttribute('type') === 'checkbox') {
                $output .= $child->hasAttribute('checked') ? '[x] ' : '[ ] ';
            } elseif ($tag === 'br' || $tag === 'hr') {
                $output .= '<'.$tag.'>';
            } elseif (in_array($tag, self::TAGS, true)) {
                $output .= '<'.$tag.'>'.self::children($child).'</'.$tag.'>';
            }
            // Elementos desconhecidos e seus descendentes são descartados.
        }

        return $output;
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
