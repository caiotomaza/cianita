<?php

namespace App\Support\Experimental\Documents;

/** Contrato de laboratório; nunca dispara processo ou autoriza documentos. */
final class DocxConversionCandidate
{
    public static function argv(): array
    {
        return [
            '/usr/bin/libreoffice', '-env:UserInstallation=file:///tmp/profile', '--headless',
            '--nologo', '--nodefault', '--norestore', '--infilter=Office Open XML Text',
            '--convert-to', 'pdf:writer_pdf_Export', '--outdir', '/tmp/output', '/tmp/input/original.docx',
        ];
    }

    public static function key(int $vault, string $document, int $version, string $originalHash, string $renderer, string $policy): ?string
    {
        return PreviewJobCandidate::key($vault, $document, $version, $originalHash, 'docx-pdf-'.$renderer, $policy);
    }

    /** Triagem de derivado, não validação PDF integral nem publicação. */
    public static function output(string $bytes, int $pages, int $maxBytes, int $maxPages): ?array
    {
        if ($pages < 1 || $maxPages < 1 || $pages > $maxPages) {
            return null;
        }
        $result = UploadCandidate::screen('preview.pdf', $bytes, $maxBytes, 128, 1, 1);
        if ($result === null) {
            return null;
        }

        return ['sha256' => $result['sha256'], 'size' => $result['size'], 'pages' => $pages, 'state' => 'candidate'];
    }

    public static function failure(bool $timedOut, bool $stopped, ?int $exitCode, bool $outputValidated): string
    {
        if (! $stopped) {
            return 'unavailable';
        }
        if ($timedOut) {
            return 'timeout';
        }
        if ($exitCode !== 0) {
            return 'crash';
        }

        return $outputValidated ? 'candidate' : 'invalid_output';
    }
}
