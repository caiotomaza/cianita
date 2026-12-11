<?php

namespace App\Services\Notes;

use App\Support\Experimental\Knowledge\LogicalTree;
use Normalizer;

final class FolderNames
{
    // Limites defensivos do algoritmo, não cotas comerciais ou de armazenamento.
    public const MAX_NODES = 4096;

    public const MAX_DEPTH = 64;

    public const MAX_SEGMENT_BYTES = 240;

    public const MAX_PATH_BYTES = 4096;

    public static function normalize(string $name): ?string
    {
        return LogicalTree::segment($name, self::MAX_SEGMENT_BYTES);
    }

    public static function key(string $name): ?string
    {
        $name = self::normalize($name);
        if ($name === null) {
            return null;
        }
        $folded = Normalizer::normalize(mb_convert_case($name, MB_CASE_FOLD, 'UTF-8'), Normalizer::FORM_C);

        return $folded === false ? null : hash('sha256', $folded);
    }

    public static function paths(int $vaultId, array $folders): ?array
    {
        return LogicalTree::paths($vaultId, $folders, self::MAX_NODES, self::MAX_DEPTH, self::MAX_SEGMENT_BYTES, self::MAX_PATH_BYTES);
    }
}
