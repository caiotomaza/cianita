<?php

namespace App\Support\Experimental\Knowledge;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Extension\CommonMark\Node\Block\HtmlBlock;
use League\CommonMark\Extension\CommonMark\Node\Inline\Code;
use League\CommonMark\Extension\CommonMark\Node\Inline\HtmlInline;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Node\Node;
use League\CommonMark\Parser\MarkdownParser;
use Normalizer;

/**
 * Derivação pura de metadados. Não grava, renderiza, busca URLs ou interpreta YAML geral.
 * Null indica fonte fora do subconjunto, nunca um documento vazio.
 */
final class MarkdownMetadataCandidate
{
    public static function analyze(string $source, bool $includeOutline = false): ?array
    {
        if (strlen($source) > 65536 || str_contains($source, "\0") || preg_match('//u', $source) !== 1
            || str_starts_with($source, "\xEF\xBB\xBF")) {
            return null;
        }

        $lines = preg_split('/\r\n|\n|\r/', $source);
        if ($lines === false) {
            return null;
        }

        $properties = [];
        if ($lines[0] === '---') {
            $end = array_search('---', array_slice($lines, 1), true);
            if ($end === false) {
                return null;
            }
            $header = array_slice($lines, 1, $end);
            $properties = self::properties($header);
            if ($properties === null) {
                return null;
            }
            $lines = array_slice($lines, $end + 2);
        }

        $tags = [];
        foreach ((array) ($properties['tags'] ?? []) as $tag) {
            $tag = self::tag($tag);
            if ($tag === null) {
                return null;
            }
            $tags[] = $tag;
        }
        $aliases = [];
        foreach ((array) ($properties['aliases'] ?? []) as $alias) {
            $alias = LogicalTree::segment($alias, 128);
            if ($alias === null) {
                return null;
            }
            $aliases[] = $alias;
        }

        $environment = new Environment(['max_nesting_level' => 20, 'max_delimiters_per_line' => 200]);
        $environment->addExtension(new CommonMarkCoreExtension);
        $environment->addExtension(new GithubFlavoredMarkdownExtension);
        $environment->addInlineParser(new ReferenceInlineParser, 200);
        $document = (new MarkdownParser($environment))->parse(implode("\n", $lines));

        $links = [];
        $outline = [];
        foreach ($document->iterator() as $node) {
            // Não indexar parcialmente um corpo com HTML de semântica desconhecida.
            if ($node instanceof HtmlBlock || $node instanceof HtmlInline) {
                return null;
            }
            if ($includeOutline && $node instanceof Heading) {
                $heading = self::heading($node);
                if ($heading === null || count($outline) >= 128) {
                    return null;
                }
                $outline[] = ['ordinal' => count($outline), 'level' => $node->getLevel(), 'text' => $heading];
            }
            if (self::insideLinkOrImage($node)) {
                continue;
            }
            if ($node instanceof Link) {
                $links[] = ['kind' => 'relative', 'destination' => $node->getUrl()];
            } elseif ($node instanceof ReferenceToken && $node->kind === 'wiki') {
                $links[] = ['kind' => 'wiki', 'destination' => $node->value];
            } elseif ($node instanceof ReferenceToken && $node->kind === 'tag') {
                $tag = self::tag($node->value);
                if ($tag === null) {
                    return null;
                }
                $tags[] = $tag;
            }
            if (count($links) > 128 || count($tags) > 128) {
                return null;
            }
        }
        foreach ($links as $link) {
            if (strlen($link['destination']) > 1024) {
                return null;
            }
        }

        return [
            'sha256' => hash('sha256', $source),
            'properties' => $properties,
            'tags' => array_values(array_unique($tags)),
            'aliases' => array_values(array_unique($aliases)),
            'links' => $links,
            ...($includeOutline ? ['outline' => $outline] : []),
        ];
    }

    /** Texto literal da AST, sem destino de link, imagem, HTML ou token de referência. */
    private static function heading(Heading $heading): ?string
    {
        $text = '';
        foreach ($heading->iterator() as $node) {
            if (! $node instanceof Text && ! $node instanceof Code) {
                continue;
            }
            for ($parent = $node->parent(); $parent !== null && $parent !== $heading; $parent = $parent->parent()) {
                if ($parent instanceof Image) {
                    continue 2;
                }
            }
            $text .= $node->getLiteral();
        }
        $plain = preg_replace('/[\p{C}\p{Z}\s]+/u', ' ', $text);

        return $plain !== null && strlen($plain) <= 256 ? trim($plain) : null;
    }

    private static function insideLinkOrImage(Node $node): bool
    {
        for ($parent = $node->parent(); $parent !== null; $parent = $parent->parent()) {
            if ($parent instanceof Link || $parent instanceof Image) {
                return true;
            }
        }

        return false;
    }

    private static function tag(string $value): ?string
    {
        $value = str_starts_with($value, '#') ? substr($value, 1) : $value;
        $value = Normalizer::normalize($value, Normalizer::FORM_C);
        if ($value === false || strlen($value) > 128
            || preg_match('/\A[\p{L}\p{N}_][\p{L}\p{M}\p{N}_-]*(?:\/[\p{L}\p{N}_][\p{L}\p{M}\p{N}_-]*)*\z/u', $value) !== 1) {
            return null;
        }

        return $value;
    }

    /** Mapeamento plano de strings ou sequência em bloco; sem parser YAML geral. */
    private static function properties(array $lines): ?array
    {
        if (strlen(implode("\n", $lines)) > 8192 || count($lines) > 128) {
            return null;
        }
        $result = [];
        $sequence = null;
        $items = 0;
        foreach ($lines as $line) {
            if ($line === '') {
                continue;
            }
            if (preg_match('/\A  - (.+)\z/u', $line, $match) === 1 && $sequence !== null) {
                $value = self::scalar($match[1]);
                if ($value === null || ++$items > 64) {
                    return null;
                }
                $result[$sequence][] = $value;

                continue;
            }
            if (preg_match('/\A([a-zA-Z][a-zA-Z0-9_-]{0,31}):(?: (.+))?\z/u', $line, $match) !== 1
                || array_key_exists($match[1], $result) || count($result) >= 32) {
                return null;
            }
            $key = $match[1];
            $sequence = null;
            if (! isset($match[2])) {
                $sequence = $key;
                $result[$key] = [];
            } else {
                $value = self::scalar($match[2]);
                if ($value === null) {
                    return null;
                }
                $result[$key] = $value;
            }
        }

        return $result;
    }

    private static function scalar(string $value): ?string
    {
        if (strlen($value) > 256) {
            return null;
        }
        if (preg_match('/\A[\p{L}\p{N}_][\p{L}\p{M}\p{N} _.\/-]*\z/u', $value) === 1 && trim($value) === $value) {
            return $value;
        }
        // Apenas aspas duplas com texto literal sem escapes/controles.
        if (preg_match('/\A"([^"\\\\\p{C}\p{Zl}\p{Zp}]*)"\z/u', $value, $match) === 1) {
            return $match[1];
        }

        return null;
    }
}
