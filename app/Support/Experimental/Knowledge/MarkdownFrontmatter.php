<?php

namespace App\Support\Experimental\Knowledge;

/** Projeção somente leitura de propriedades planas; nunca interpreta tags ou objetos YAML. */
final class MarkdownFrontmatter
{
    /** @return array{body:string,properties:?array,raw:?string} */
    public static function split(string $source): array
    {
        $text = str_starts_with($source, "\xEF\xBB\xBF") ? substr($source, 3) : $source;
        if (preg_match('/\A---(?:\r\n|\n|\r)(.*?)(?<=\n|\r)---(?:\r\n|\n|\r|\z)/s', $text, $match) !== 1) {
            return ['body' => $source, 'properties' => [], 'raw' => null];
        }
        $raw = $match[1];

        return ['body' => substr($text, strlen($match[0])), 'properties' => self::parse(preg_split('/\r\n|\n|\r/', rtrim($raw, "\r\n"))), 'raw' => $raw];
    }

    /** Mapeamento plano, valores literais, listas em bloco ou em linha. */
    public static function parse(array $lines): ?array
    {
        if (strlen(implode("\n", $lines)) > 8192 || count($lines) > 128) {
            return null;
        }
        $result = [];
        $sequence = null;
        $items = 0;
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            if (preg_match('/\A {2,}- (.+)\z/u', $line, $match) === 1 && $sequence !== null) {
                $value = self::scalar($match[1]);
                if ($value === null || ++$items > 64) {
                    return null;
                }
                $result[$sequence][] = $value;
                continue;
            }
            if (preg_match('/\A([a-zA-Z][a-zA-Z0-9_-]{0,31}):(?: (.*))?\z/u', $line, $match) !== 1
                || array_key_exists($match[1], $result) || count($result) >= 32) {
                return null;
            }
            $key = $match[1];
            $sequence = null;
            $raw = $match[2] ?? '';
            if ($raw === '') {
                $sequence = $key;
                $result[$key] = [];
            } elseif (str_starts_with($raw, '[')) {
                $value = self::flowList($raw);
                if ($value === null || ($items += count($value)) > 64) {
                    return null;
                }
                $result[$key] = $value;
            } else {
                $value = self::scalar($raw);
                if ($value === null) {
                    return null;
                }
                $result[$key] = $value;
            }
        }

        return $result;
    }

    private static function flowList(string $raw): ?array
    {
        if (! str_ends_with($raw, ']')) {
            return null;
        }
        $rest = trim(substr($raw, 1, -1));
        $values = [];
        while ($rest !== '') {
            if (preg_match('/\A\s*("[^"\\\\\r\n]*"|\'[^\'\r\n]*\'|[^,\[\]"\']+?)\s*(,|\z)/u', $rest, $match) !== 1) {
                return null;
            }
            $value = self::scalar(trim($match[1]));
            if ($value === null || count($values) >= 64) {
                return null;
            }
            $values[] = $value;
            $rest = trim(substr($rest, strlen($match[0])));
            if ($match[2] === ',' && $rest === '') {
                return null;
            }
        }

        return $values;
    }

    private static function scalar(string $value): ?string
    {
        if (strlen($value) > 256) {
            return null;
        }
        if (preg_match('/\A[\p{L}\p{N}_][\p{L}\p{M}\p{N} _.\/-]*\z/u', $value) === 1 && trim($value) === $value) {
            return $value;
        }
        if (preg_match('/\A"([^"\\\\\p{C}\p{Zl}\p{Zp}]*)"\z/u', $value, $match) === 1
            || preg_match("/\\A'([^'\\p{C}\\p{Zl}\\p{Zp}]*)'\\z/u", $value, $match) === 1) {
            return $match[1];
        }

        return null;
    }
}
