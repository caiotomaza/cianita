<?php

namespace App\Support;

final class NoteReference
{
    public static function canonicalUuid(string $reference): ?string
    {
        if (preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/i', $reference) !== 1) {
            return null;
        }

        return strtolower($reference);
    }
}
