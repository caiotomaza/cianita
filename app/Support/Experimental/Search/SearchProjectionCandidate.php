<?php

namespace App\Support\Experimental\Search;

use App\Models\Note;
use App\Models\NoteRevision;
use App\Support\Experimental\Knowledge\MarkdownMetadataCandidate;
use App\Support\NoteReference;

/** Derivado da revisão verificada; não contém caminho físico, link resolvido ou conteúdo documental. */
final class SearchProjectionCandidate
{
    public static function build(Note $note, NoteRevision $revision, string $body): ?array
    {
        if ($note->trashed() || $note->version < 1 || $note->vault_id < 1
            || NoteReference::canonicalUuid((string) $note->getKey()) !== $note->getKey()
            || NoteReference::canonicalUuid((string) $revision->getKey()) !== $revision->getKey()
            || $note->revision_id !== $revision->getKey() || $revision->note_id !== $note->getKey()
            || $revision->vault_id !== $note->vault_id || $revision->status !== 'committed'
            || $revision->version < 1 || $revision->version > $note->version || $revision->title !== $note->title
            || ! is_string($revision->sha256) || ! hash_equals($revision->sha256, hash('sha256', $body))) {
            return null;
        }
        $title = SearchTextCandidate::fold($note->title);
        $text = SearchTextCandidate::fold($body);
        $metadata = MarkdownMetadataCandidate::analyze($body);
        $snippet = SearchTextCandidate::snippet($body);
        if ($title === null || $text === null || $snippet === null || $metadata === null) {
            return null;
        }
        $terms = $metadata['tags'];
        foreach ($metadata['properties'] as $key => $value) {
            $terms[] = $key;
            array_push($terms, ...(array) $value);
        }
        $properties = SearchTextCandidate::fold(implode(' ', $terms));
        if ($properties === null) {
            return null;
        }

        return [
            'id' => $note->getKey(), 'vault_id' => $note->vault_id, 'version' => $note->version,
            'revision_id' => $revision->getKey(), 'sha256' => $revision->sha256,
            'title' => $note->title, 'title_fold' => $title, 'metadata' => $properties,
            'body_fold' => $text, 'snippet' => $snippet,
        ];
    }
}
