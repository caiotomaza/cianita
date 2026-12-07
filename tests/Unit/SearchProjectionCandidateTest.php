<?php

namespace Tests\Unit;

use App\Models\Note;
use App\Models\NoteRevision;
use App\Support\Experimental\Search\SearchProjectionCandidate;
use Tests\TestCase;

class SearchProjectionCandidateTest extends TestCase
{
    private const NOTE = '9e81d3a1-8c68-43bc-bd62-f5af1069be1b';

    private const REVISION = '8e81d3a1-8c68-43bc-bd62-f5af1069be1b';

    private function records(string $body): array
    {
        $note = new Note;
        $note->setRawAttributes(['id' => self::NOTE, 'vault_id' => 1, 'title' => 'Café', 'version' => 2, 'revision_id' => self::REVISION]);
        $revision = new NoteRevision;
        $revision->setRawAttributes(['id' => self::REVISION, 'note_id' => self::NOTE, 'vault_id' => 1,
            'title' => 'Café', 'version' => 1, 'status' => 'committed', 'sha256' => hash('sha256', $body)]);

        return [$note, $revision];
    }

    public function test_projection_uses_logical_version_and_verified_source_metadata(): void
    {
        $body = "---\narea: Operações\n---\n#revisão\nCafé";
        [$note, $revision] = $this->records($body);
        $result = SearchProjectionCandidate::build($note, $revision, $body);
        $this->assertNotNull($result);
        $this->assertSame(2, $result['version']);
        $this->assertSame('cafe', $result['title_fold']);
        $this->assertStringContainsString('operacoes', $result['metadata']);
        $this->assertStringContainsString('revisao', $result['metadata']);
        $this->assertArrayNotHasKey('path', $result);
        $this->assertSame($revision->sha256, $result['sha256']);
    }

    public function test_projection_rejects_uncommitted_divergent_or_unsupported_source(): void
    {
        $body = 'Café';
        foreach ([['vault_id', 2], ['note_id', self::REVISION], ['status', 'prepared'], ['version', 3], ['title', 'Outro'], ['sha256', str_repeat('b', 64)]] as [$key, $value]) {
            [$note, $revision] = $this->records($body);
            $revision->setAttribute($key, $value);
            $this->assertNull(SearchProjectionCandidate::build($note, $revision, $body));
        }
        [$note, $revision] = $this->records($body);
        $this->assertNull(SearchProjectionCandidate::build($note, $revision, 'Alterado'));
        $note->revision_id = null;
        $this->assertNull(SearchProjectionCandidate::build($note, $revision, $body));
        [$note, $revision] = $this->records('<script>synthetic</script>');
        $this->assertNull(SearchProjectionCandidate::build($note, $revision, '<script>synthetic</script>'));
    }
}
