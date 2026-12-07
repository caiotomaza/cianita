<?php

namespace App\Support\Experimental\Documents;

use App\Support\Experimental\Knowledge\LogicalTree;
use finfo;

/**
 * Triagem de bytes já disponíveis em memória. Não é validação estrutural,
 * scanner, autorização, rotina de upload ou permissão de publicação.
 */
final class UploadCandidate
{
    private const MIME = [
        'md' => ['text/plain', 'text/markdown', 'text/x-markdown'],
        'pdf' => ['application/pdf'],
        'docx' => ['application/zip', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        'xlsx' => ['application/zip', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        'png' => ['image/png'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'webp' => ['image/webp'],
    ];

    /** Limites de ensaio explícitos, fornecidos pelo servidor, nunca pelo cliente. */
    public static function screen(string $name, string $bytes, int $maxBytes, int $maxNameBytes, int $maxDimension, int $maxPixels): ?array
    {
        $size = strlen($bytes);
        if ($maxBytes < 1 || $maxDimension < 1 || $maxPixels < 1 || $size < 1 || $size > $maxBytes
            || LogicalTree::segment($name, $maxNameBytes) === null) {
            return null;
        }

        // Nome é apenas metadado. Não normalizar o nome original silenciosamente.
        $dot = strrpos($name, '.');
        if ($dot === false || $dot === 0) {
            return null;
        }
        $extension = strtolower(substr($name, $dot + 1));
        if (! isset(self::MIME[$extension])) {
            return null;
        }
        // Bloqueia extensões intermediárias executáveis usuais, sem pretender
        // classificar todas as formas de nome enganoso.
        if (preg_match('/\.(?:exe|dll|com|bat|cmd|msi|scr|ps1|php[0-9]*|phtml|js|vbs|sh|svg|docm|xlsm)\./i', $name) !== 0) {
            return null;
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        if (! in_array($mime, self::MIME[$extension], true)) {
            return null;
        }

        $signature = match ($extension) {
            'md' => preg_match('//u', $bytes) === 1 && preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $bytes) === 0,
            'pdf' => preg_match('/\A%PDF-(?:1\.[0-7]|2\.0)(?:\r\n|\r|\n)/', $bytes) === 1 && str_ends_with(rtrim($bytes, " \r\n\t"), '%%EOF'),
            'docx', 'xlsx' => str_starts_with($bytes, "PK\x03\x04"),
            'png' => str_starts_with($bytes, "\x89PNG\r\n\x1A\n\x00\x00\x00\x0DIHDR") && str_ends_with($bytes, "\x00\x00\x00\x00IEND\xAE\x42\x60\x82"),
            'jpg', 'jpeg' => str_starts_with($bytes, "\xFF\xD8\xFF") && str_ends_with($bytes, "\xFF\xD9"),
            'webp' => $size >= 20 && substr($bytes, 0, 4) === 'RIFF' && substr($bytes, 8, 4) === 'WEBP'
                && unpack('Vlength', substr($bytes, 4, 4))['length'] === $size - 8,
            default => false,
        };
        if (! $signature) {
            return null;
        }

        $dimensions = null;
        if (in_array($extension, ['png', 'jpg', 'jpeg', 'webp'], true)) {
            // Somente inspeção do cabeçalho, sem decodificar pixels. Não prova
            // integridade de todos os chunks/frames nem ausência de conteúdo ativo.
            $image = @getimagesizefromstring($bytes);
            if ($image === false || ($image['mime'] ?? null) !== $mime
                || $image[0] < 1 || $image[1] < 1 || $image[0] > $maxDimension || $image[1] > $maxDimension
                || $image[0] > intdiv($maxPixels, $image[1])) {
                return null;
            }
            $dimensions = [$image[0], $image[1]];
        }

        return [
            'extension' => $extension,
            'mime' => $mime,
            'size' => $size,
            'sha256' => hash('sha256', $bytes),
            'dimensions' => $dimensions,
            'state' => 'quarantined',
        ];
    }

    /** Cálculo de admissão em snapshot; não reserva espaço ou serializa escritores. */
    public static function fits(int $incoming, int $used, int $reserved, int $quota, int $count, int $pendingCount, int $maxCount, int $free, int $pendingDisk, int $minFree): bool
    {
        if ($incoming < 1 || $used < 0 || $reserved < 0 || $quota < 1 || $count < 0 || $pendingCount < 0
            || $maxCount < 1 || $free < 0 || $pendingDisk < 0 || $minFree < 0
            || $used > $quota || $reserved > $quota - $used || $count >= $maxCount
            || $pendingCount >= $maxCount - $count || $minFree > $free || $pendingDisk > $free - $minFree) {
            return false;
        }

        return $incoming <= $quota - $used - $reserved && $incoming <= $free - $minFree - $pendingDisk;
    }
}
