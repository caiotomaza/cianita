<?php

namespace Tests\Unit;

use App\Support\Experimental\Documents\UploadCandidate;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class UploadCandidateTest extends TestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aH2sAAAAASUVORK5CYII=';

    public function test_screen_preserves_original_bytes_and_never_approves_publication(): void
    {
        $bytes = "# Café\r\n\r\n";
        $result = UploadCandidate::screen('Café.MD', $bytes, strlen($bytes), 128, 10, 100);
        $this->assertSame([
            'extension' => 'md',
            'mime' => 'text/plain',
            'size' => strlen($bytes),
            'sha256' => hash('sha256', $bytes),
            'dimensions' => null,
            'state' => 'quarantined',
        ], $result);
        $this->assertSame("# Café\r\n\r\n", $bytes);
        $this->assertNull(UploadCandidate::screen('Café.MD', $bytes, strlen($bytes) - 1, 128, 10, 100));
    }

    public function test_png_header_and_dimension_boundaries(): void
    {
        $bytes = base64_decode(self::PNG, true);
        $result = UploadCandidate::screen('foto.png', $bytes, 4096, 128, 1, 1);
        $this->assertNotNull($result);
        $this->assertSame([1, 1], $result['dimensions']);
        $this->assertSame(hash('sha256', $bytes), $result['sha256']);
        $this->assertNull(UploadCandidate::screen('foto.png', substr($bytes, 0, -1), 4096, 128, 1, 1));
        $largeHeader = substr_replace($bytes, pack('N', 2), 16, 4);
        $this->assertNull(UploadCandidate::screen('foto.png', $largeHeader, 4096, 128, 1, 100));
        $this->assertNull(UploadCandidate::screen('foto.png', $largeHeader, 4096, 128, 10, 1));
        $this->assertNull(UploadCandidate::screen('foto.jpg', $bytes, 4096, 128, 10, 100));
    }

    public function test_pdf_signature_is_only_quarantine_and_truncated_pdf_is_rejected(): void
    {
        $bytes = "%PDF-1.7\n1 0 obj\n<<>>\nendobj\n%%EOF\n";
        $result = UploadCandidate::screen('teste.pdf', $bytes, 4096, 128, 10, 100);
        $this->assertSame('quarantined', $result['state']);
        $this->assertSame('application/pdf', $result['mime']);
        $this->assertNull(UploadCandidate::screen('teste.pdf', substr($bytes, 0, -6), 4096, 128, 10, 100));
    }

    public function test_jpeg_webp_and_zip_signatures_are_only_preflight(): void
    {
        $jpeg = base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/2wBDAQkJCQwLDBgNDRgyIRwhMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjL/wAARCAABAAIDASIAAhEBAxEB/8QAHwAAAQUBAQEBAQEAAAAAAAAAAAECAwQFBgcICQoL/8QAtRAAAgEDAwIEAwUFBAQAAAF9AQIDAAQRBRIhMUEGE1FhByJxFDKBkaEII0KxwRVS0fAkM2JyggkKFhcYGRolJicoKSo0NTY3ODk6Q0RFRkdISUpTVFVWV1hZWmNkZWZnaGlqc3R1dnd4eXqDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uHi4+Tl5ufo6erx8vP09fb3+Pn6/8QAHwEAAwEBAQEBAQEBAQAAAAAAAAECAwQFBgcICQoL/8QAtREAAgECBAQDBAcFBAQAAQJ3AAECAxEEBSExBhJBUQdhcRMiMoEIFEKRobHBCSMzUvAVYnLRChYkNOEl8RcYGRomJygpKjU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6goOEhYaHiImKkpOUlZaXmJmaoqOkpaanqKmqsrO0tba3uLm6wsPExcbHyMnK0tPU1dbX2Nna4uPk5ebn6Onq8vP09fb3+Pn6/9oADAMBAAIRAxEAPwD3+iiigD//2Q==', true);
        $webp = base64_decode('UklGRiQAAABXRUJQVlA4IBgAAAAwAQCdASoCAAEAAUAmJaQAA3AA/vz0AAA=', true);
        foreach (['foto.jpeg' => $jpeg, 'foto.webp' => $webp] as $name => $bytes) {
            $result = UploadCandidate::screen($name, $bytes, 4096, 128, 2, 2);
            $this->assertNotNull($result);
            $this->assertSame([2, 1], $result['dimensions']);
            $this->assertSame('quarantined', $result['state']);
            $this->assertSame(hash('sha256', $bytes), $result['sha256']);
            $this->assertNull(UploadCandidate::screen($name, substr($bytes, 0, -1), 4096, 128, 2, 2));
            $this->assertNull(UploadCandidate::screen($name, $bytes, 4096, 128, 2, 1));
        }

        // ZIP sintético real, com XML fictício, deliberadamente NÃO é DOCX válido.
        $zip = base64_decode('UEsDBBQAAAAIAGCRfF2KTcHKCQAAAAcAAAATAAAAW0NvbnRlbnRfVHlwZXNdLnhtbLMpSS0u0bcDAFBLAwQUAAAACABgkXxdik3BygkAAAAHAAAACwAAAF9yZWxzLy5yZWxzsylJLS7RtwMAUEsDBBQAAAAIAGCRfF2KTcHKCQAAAAcAAAARAAAAd29yZC9kb2N1bWVudC54bWyzKUktLtG3AwBQSwECFAMUAAAACABgkXxdik3BygkAAAAHAAAAEwAAAAAAAAAAAAAAgAEAAAAAW0NvbnRlbnRfVHlwZXNdLnhtbFBLAQIUAxQAAAAIAGCRfF2KTcHKCQAAAAcAAAALAAAAAAAAAAAAAACAAToAAABfcmVscy8ucmVsc1BLAQIUAxQAAAAIAGCRfF2KTcHKCQAAAAcAAAARAAAAAAAAAAAAAACAAWwAAAB3b3JkL2RvY3VtZW50LnhtbFBLBQYAAAAAAwADALkAAACkAAAAAAA=', true);
        $result = UploadCandidate::screen('arquivo.docx', $zip, 4096, 128, 2, 2);
        $this->assertNotNull($result);
        $this->assertSame('quarantined', $result['state']);
        $this->assertSame(hash('sha256', $zip), $result['sha256']);
        $this->assertNull(UploadCandidate::screen('arquivo.zip', $zip, 4096, 128, 2, 2));
    }

    public static function rejected(): array
    {
        return [
            ['../nota.md', 'texto'],
            ['a/b.md', 'texto'],
            ['a\\b.md', 'texto'],
            ['C:nota.md', 'texto'],
            ['CON.md', 'texto'],
            ['.md', 'texto'],
            ['a.md.', 'texto'],
            ['nota%2f.md', 'texto'],
            ['arquivo.exe.pdf', "%PDF-1.7\n%%EOF"],
            ['arquivo.svg', '<svg/>'],
            ['arquivo.docm', 'texto'],
            ['arquivo.xlsx', 'texto'],
            ['arquivo.jpg', 'texto'],
            ['arquivo.webp', 'texto'],
            ['arquivo.pdf', "MZ\x00\x01"],
            ['arquivo.md', "MZ\x00\x01"],
            ['arquivo.md', "\xff"],
            ['arquivo.md', ''],
        ];
    }

    #[DataProvider('rejected')]
    public function test_rejects_unsafe_name_mime_or_signature(string $name, string $bytes): void
    {
        $this->assertNull(UploadCandidate::screen($name, $bytes, 4096, 128, 10, 100));
    }

    public function test_admission_accounts_for_quota_pending_uploads_and_disk_reserve(): void
    {
        $this->assertTrue(UploadCandidate::fits(10, 70, 20, 100, 7, 2, 10, 40, 20, 10));
        $this->assertFalse(UploadCandidate::fits(11, 70, 20, 100, 7, 2, 10, 40, 20, 10));
        $this->assertFalse(UploadCandidate::fits(10, 70, 20, 100, 7, 3, 10, 40, 20, 10));
        $this->assertFalse(UploadCandidate::fits(10, 70, 20, 100, 7, 2, 10, 39, 20, 10));
        $this->assertFalse(UploadCandidate::fits(1, -1, 0, 100, 0, 0, 10, 100, 0, 0));
        $this->assertFalse(UploadCandidate::fits(1, PHP_INT_MAX, PHP_INT_MAX, PHP_INT_MAX, 0, 0, 1, 100, 0, 0));
        $this->assertTrue(UploadCandidate::fits(PHP_INT_MAX, 0, 0, PHP_INT_MAX, 0, 0, 1, PHP_INT_MAX, 0, 0));
        $this->assertFalse(UploadCandidate::fits(0, 0, 0, 100, 0, 0, 1, 100, 0, 0));
    }
}
