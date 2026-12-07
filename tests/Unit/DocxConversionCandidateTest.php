<?php

namespace Tests\Unit;

use App\Support\Experimental\Documents\DocxConversionCandidate;
use App\Support\Experimental\Documents\PreviewJobCandidate;
use PHPUnit\Framework\TestCase;

class DocxConversionCandidateTest extends TestCase
{
    public function test_command_is_fixed_and_has_no_user_supplied_arguments(): void
    {
        $this->assertSame([
            '/usr/bin/libreoffice', '-env:UserInstallation=file:///tmp/profile', '--headless',
            '--nologo', '--nodefault', '--norestore', '--infilter=Office Open XML Text',
            '--convert-to', 'pdf:writer_pdf_Export', '--outdir', '/tmp/output', '/tmp/input/original.docx',
        ], DocxConversionCandidate::argv());
    }

    public function test_output_limits_and_hash_do_not_claim_publication(): void
    {
        $bytes = "%PDF-1.7\n1 0 obj\n<<>>\nendobj\n%%EOF\n";
        $this->assertSame(['sha256' => hash('sha256', $bytes), 'size' => strlen($bytes), 'pages' => 1, 'state' => 'candidate'],
            DocxConversionCandidate::output($bytes, 1, strlen($bytes), 1));
        $this->assertNull(DocxConversionCandidate::output($bytes, 2, strlen($bytes), 1));
        $this->assertNull(DocxConversionCandidate::output($bytes, 1, strlen($bytes) - 1, 1));
        $this->assertNull(DocxConversionCandidate::output('not PDF', 1, 1000, 1));
    }

    public function test_key_changes_with_renderer_original_version_and_scope_and_revalidation_blocks_delivery(): void
    {
        $id = '9e81d3a1-8c68-43bc-bd62-f5af1069be1b';
        $hash = str_repeat('a', 64);
        $key = DocxConversionCandidate::key(1, $id, 1, $hash, 'lo-1', 'policy-1');
        $this->assertNotNull($key);
        $this->assertNotSame($key, DocxConversionCandidate::key(2, $id, 1, $hash, 'lo-1', 'policy-1'));
        $this->assertNotSame($key, DocxConversionCandidate::key(1, $id, 2, $hash, 'lo-1', 'policy-1'));
        $this->assertNotSame($key, DocxConversionCandidate::key(1, $id, 1, str_repeat('b', 64), 'lo-1', 'policy-1'));
        $this->assertNotSame($key, DocxConversionCandidate::key(1, $id, 1, $hash, 'lo-2', 'policy-1'));
        $this->assertNull(DocxConversionCandidate::key(1, $id, 1, $hash, 'lo; arbitrary', 'policy-1'));
        $lease = str_repeat('b', 64);
        $job = PreviewJobCandidate::pending($key, 7, 1, 2)->start($key, 7, 1, true, true, true, $lease);
        $failed = $job->complete($lease, $key, 7, 2, false, true, true, $hash, true, true, true);
        $this->assertSame('revoked', $failed->failure);
        $this->assertFalse($failed->readable($key, 7, 2, true, true, true, $hash));
    }

    public function test_failure_classification_is_neutral_and_requires_stop(): void
    {
        $this->assertSame('unavailable', DocxConversionCandidate::failure(true, false, null, false));
        $this->assertSame('timeout', DocxConversionCandidate::failure(true, true, 137, false));
        $this->assertSame('crash', DocxConversionCandidate::failure(false, true, 1, false));
        $this->assertSame('invalid_output', DocxConversionCandidate::failure(false, true, 0, false));
        $this->assertSame('candidate', DocxConversionCandidate::failure(false, true, 0, true));
    }
}
