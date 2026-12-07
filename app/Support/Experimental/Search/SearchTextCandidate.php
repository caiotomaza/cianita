<?php

namespace App\Support\Experimental\Search;

use Normalizer;

/** Regras puras; nenhuma autorização ou consulta é executada aqui. */
final class SearchTextCandidate
{
    public static function fold(string $text): ?string
    {
        if (strlen($text) > 65536 || preg_match('//u', $text) !== 1 || str_contains($text, "\0")) {
            return null;
        }
        $decomposed = Normalizer::normalize(mb_convert_case($text, MB_CASE_FOLD, 'UTF-8'), Normalizer::FORM_D);
        if ($decomposed === false) {
            return null;
        }

        return preg_replace('/\p{M}+/u', '', $decomposed);
    }

    public static function query(string $text): ?string
    {
        if (strlen($text) > 160 || preg_match('/\A[\p{L}\p{M}\p{N} \t]+\z/u', $text) !== 1) {
            return null;
        }
        $folded = self::fold($text);
        if ($folded === null) {
            return null;
        }
        $terms = preg_split('/[ \t]+/', trim($folded), -1, PREG_SPLIT_NO_EMPTY);
        if ($terms === false || $terms === [] || count($terms) > 8) {
            return null;
        }
        foreach ($terms as $term) {
            if (mb_strlen($term, 'UTF-8') < 2 || mb_strlen($term, 'UTF-8') > 40
                || preg_match('/\A[\p{L}\p{N}]+\z/u', $term) !== 1) {
                return null;
            }
        }

        return implode(' ', $terms);
    }

    /** LIKE literal; escapar também o próprio caractere de escape. */
    public static function prefix(string $text): string
    {
        return strtr($text, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
    }

    /** Escopo solicitado restringe resultados, nunca concede acesso. */
    public static function scope(array $vaults): ?array
    {
        if (! array_is_list($vaults) || $vaults === [] || count($vaults) > 16) {
            return null;
        }
        foreach ($vaults as $vault) {
            if (! is_int($vault) || $vault < 1) {
                return null;
            }
        }

        return array_values(array_unique($vaults));
    }

    public static function pagination(int $offset, int $limit): bool
    {
        return $offset >= 0 && $offset <= 1000 && $limit >= 1 && $limit <= 20;
    }

    /** Texto simples para textContent/interpolação Vue, nunca v-html. */
    public static function snippet(string $body): ?string
    {
        if (self::fold($body) === null) {
            return null;
        }
        $plain = preg_replace('/[\p{C}\p{Z}\s]+/u', ' ', $body);
        $plain = trim(str_replace(['<', '>'], ['‹', '›'], $plain));
        $prefix = mb_substr($plain, 0, 160, 'UTF-8');

        return $prefix.(mb_strlen($plain, 'UTF-8') > 160 ? '…' : '');
    }
}
