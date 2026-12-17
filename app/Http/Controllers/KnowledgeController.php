<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchKnowledgeRequest;
use App\Models\Vault;
use App\Services\Identity\AccessResolver;
use App\Services\Notes\FolderService;
use App\Services\Notes\NoteWriteService;
use App\Support\Experimental\Knowledge\AttachmentReferenceIndex;
use App\Support\Experimental\Knowledge\MarkdownMetadataCandidate;
use App\Support\Experimental\Knowledge\MarkdownFrontmatter;
use App\Support\Experimental\Knowledge\MarkdownPreviewCandidate;
use App\Support\Experimental\Knowledge\ReferenceGraphCandidate;
use App\Support\NoteReference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

/** Consulta sem índice persistido; nunca carrega conteúdo de fora do escopo autorizado. */
final class KnowledgeController extends Controller
{
    public function preview(Request $request, Vault $vault, string $note, NoteWriteService $storage, FolderService $folders): JsonResponse
    {
        $actor = $request->user();
        return AccessResolver::withVault($actor, $vault->id, 'read', function (Vault $locked) use ($actor, $request, $note, $storage, $folders): JsonResponse {
            $snapshot = AccessResolver::snapshot($actor, $locked->id);
            $id = NoteReference::canonicalUuid($note);
            abort_if($id === null, 404);
            $record = AccessResolver::filterNotes($locked->notes()->getQuery()->where('version', '>=', 1), $snapshot, 'read')->whereKey($id)->firstOrFail();
            abort_if($record->password_locked, 423, 'Nota protegida.');
            abort_if($record->original_sha256 !== null, 422, 'Documento somente leitura.');
            $source = $storage->read($record);
            if ($request->exists('body')) {
                abort_if($record->edit_locked, 423, 'Nota em somente leitura.');
                abort_unless(AccessResolver::scopeAllows($snapshot, 'write', $record->folder_id), 403);
                $source = $request->input('body') ?? '';
            }
            $maxBytes = intdiv(\App\Services\Notes\ImportCapacity::budget()['bytes'], 8);
            abort_unless(is_string($source), 422, 'Fonte inválida.');
            abort_if(MarkdownPreviewCandidate::estimatedCost($source) > $maxBytes, 413, 'Recursos insuficientes para preparar a prévia. A fonte permanece preservada.');
            try {
                $index = null;
                $resolve = function (string $destination, string $kind) use (&$index, $actor, $locked, $snapshot, $record, $folders): ?string {
                    if ($snapshot['partial']) {
                        return null;
                    }
                    $index ??= $this->attachmentIndex($actor, $locked, $snapshot, $record->folder_id, $folders);
                    return $index->resolve($destination, $kind);
                };
                $presentation = MarkdownPreviewCandidate::presentation($source, $resolve, $locked->id, $maxBytes);
                $metadata = MarkdownMetadataCandidate::analyze($source, true);
            } catch (InvalidArgumentException) {
                abort(422, 'Fonte não suportada pela prévia.');
            }
            return response()->json(['data' => $presentation + ['metadata' => $metadata, 'frontmatter' => $this->frontmatterPresentation($source), 'version' => $record->version]]);
        }, true);
    }

    private function attachmentIndex(\App\Models\User $actor, Vault $vault, array $snapshot, ?int $sourceFolder, FolderService $folders): AttachmentReferenceIndex
    {
        $paths = [];
        foreach ($folders->overview($actor, $vault->id)['folders'] as $folder) {
            if (! $folder['archived']) {
                $paths[$folder['id']] = $folder['path'];
            }
        }
        if ($sourceFolder !== null && ! isset($paths[$sourceFolder])) {
            return new AttachmentReferenceIndex([]);
        }
        $query = AccessResolver::filterNotes($vault->notes()->getQuery()->where('version', '>=', 1)->whereNotNull('original_sha256')->where('password_locked', false), $snapshot, 'read');
        $query = AccessResolver::filterNotes($query, $snapshot, 'download');
        $records = (function () use ($query, $paths): \Generator {
            foreach ($query->select(['id', 'title', 'folder_id'])->lazyById(256) as $record) {
                if ($record->folder_id !== null && ! isset($paths[$record->folder_id])) {
                    continue;
                }
                if (AttachmentReferenceIndex::isDocument($record->title)) {
                    yield ['id' => $record->id, 'path' => ($record->folder_id === null ? '' : $paths[$record->folder_id].'/').$record->title];
                }
            }
        })();
        return new AttachmentReferenceIndex($records, $sourceFolder === null ? '' : $paths[$sourceFolder]);
    }

    private function frontmatterPresentation(string $source): ?array
    {
        $header = MarkdownFrontmatter::split($source);
        if ($header['raw'] === null) {
            return null;
        }
        return ['properties' => $header['properties'], 'raw' => $header['properties'] === null ? $header['raw'] : null];
    }

    public function search(SearchKnowledgeRequest $request, Vault $vault, NoteWriteService $storage): JsonResponse
    {
        $actor = $request->user();
        return AccessResolver::withVault($actor, $vault->id, 'read', function (Vault $locked) use ($actor, $request, $storage): JsonResponse {
            $data = $request->validated();
            $term = trim($data['query']);
            abort_if(mb_strlen($term) < 2, 422);
            $snapshot = AccessResolver::snapshot($actor, $locked->id);
            $records = AccessResolver::filterNotes($locked->notes()->getQuery()->where('version', '>=', 1), $snapshot, 'read')->where('password_locked', false)->orderBy('id')->limit(201)->get();
            $partial = $records->count() > 200;
            $bytes = 0;
            $results = [];
            foreach ($records->take(200) as $record) {
                $body = $storage->read($record);
                $bytes += strlen($body);
                if ($bytes > 8 * 1024 * 1024) {
                    $partial = true;
                    break;
                }
                if (mb_stripos($record->title, $term) === false && mb_stripos($body, $term) === false) {
                    continue;
                }
                if (count($results) >= 50) {
                    $partial = true;
                    break;
                }
                $results[] = ['id' => $record->id, 'vault_id' => $record->vault_id, 'title' => $record->title, 'version' => $record->version];
            }
            return response()->json(['data' => $results, 'partial' => $partial]);
        }, true);
    }

    public function references(Request $request, Vault $vault, string $note, NoteWriteService $storage, FolderService $folders): JsonResponse
    {
        $actor = $request->user();
        return AccessResolver::withVault($actor, $vault->id, 'read', function (Vault $locked) use ($actor, $note, $storage, $folders): JsonResponse {
            $snapshot = AccessResolver::snapshot($actor, $locked->id);
            $id = NoteReference::canonicalUuid($note);
            abort_if($id === null, 404);
            $query = AccessResolver::filterNotes($locked->notes()->getQuery()->where('version', '>=', 1), $snapshot, 'read');
            $record = (clone $query)->whereKey($id)->firstOrFail();
            abort_if($record->password_locked, 423, 'Nota protegida.');
            $unavailable = fn () => response()->json(['data' => ['available' => false, 'version' => $record->version, 'links' => [], 'backlinks' => []]]);
            if ($snapshot['partial']) {
                return $unavailable();
            }
            $data = $this->graphSnapshot($actor, $locked, $snapshot, $storage, $folders);
            if ($data === null || $data['graph'] === null || ! isset($data['derived'][$id])) {
                return $unavailable();
            }
            ['graph' => $graph, 'derived' => $derived, 'titles' => $titles] = $data;
            $links = [];
            foreach ($derived[$id]['analysis']['links'] as $ordinal => $link) {
                $resolved = $graph->resolve($id, $ordinal);
                $links[] = ['destination' => $link['destination'], 'state' => $resolved['state'], 'id' => $resolved['id'] ?? null];
            }
            $backlinks = array_map(fn ($source) => ['id' => $source, 'title' => $titles[$source]], $graph->backlinks($id));
            return response()->json(['data' => ['available' => true, 'version' => $record->version, 'links' => $links, 'backlinks' => $backlinks]]);
        }, true);
    }

    private function graphSnapshot(\App\Models\User $actor, Vault $locked, array $snapshot, NoteWriteService $storage, FolderService $folders, bool $allowUnanalyzed = false): ?array
    {
        if ($snapshot['partial']) {
            return null;
        }
        $query = AccessResolver::filterNotes($locked->notes()->getQuery()->where('version', '>=', 1), $snapshot, 'read');
        $records = $query->whereNull('original_sha256')->where('password_locked', false)->lazyById(256);
        $tree = $folders->overview($actor, $locked->id);
        $paths = [];
        foreach ($tree['folders'] as $folder) {
            if (! $folder['archived']) {
                $paths[$folder['id']] = $folder['path'];
            }
        }
        $visible = [];
        $derived = [];
        $titles = [];
        $partial = false;
        $validPaths = true;
        foreach ($records as $item) {
            $titles[$item->id] = $item->title;
            if ($item->folder_id !== null && ! isset($paths[$item->folder_id])) {
                if (! $allowUnanalyzed) {
                    return null;
                }
                $validPaths = false;
                continue;
            }
            $body = $storage->read($item);
            $analysis = $item->revision_id === null ? null : (MarkdownMetadataCandidate::analyze($body, true) ?? MarkdownMetadataCandidate::analyze($body));
            if ($analysis === null) {
                if (! $allowUnanalyzed) {
                    return null;
                }
                $partial = true;
            }
            $name = $item->title.(str_ends_with(strtolower($item->title), '.md') ? '' : '.md');
            $path = ($item->folder_id === null ? '' : $paths[$item->folder_id].'/').$name;
            $visible[] = ['id' => $item->id, 'vault_id' => $locked->id, 'version' => $item->version, 'path' => $path,
                'sha256' => hash('sha256', $body), 'active' => true, 'editable' => ! $item->edit_locked && AccessResolver::scopeAllows($snapshot, 'write', $item->folder_id)];
            $derived[$item->id] = ['vault_id' => $locked->id, 'version' => $item->version, 'analysis' => $analysis === null ? null : [
                'sha256' => $analysis['sha256'], 'aliases' => $analysis['aliases'], 'links' => $analysis['links'], 'outline' => $analysis['outline'] ?? [],
            ]];
            unset($body, $analysis);
        }
        $graph = $validPaths ? ReferenceGraphCandidate::fromSnapshot($locked->id, $visible, $derived, $allowUnanalyzed) : null;
        if ($graph === null && ! $allowUnanalyzed) {
            return null;
        }
        return ['graph' => $graph, 'derived' => $derived, 'titles' => $titles, 'partial' => $partial || $graph === null];
    }

    public function graph(Request $request, Vault $vault, NoteWriteService $storage, FolderService $folders): JsonResponse
    {
        $actor = $request->user();
        return AccessResolver::withVault($actor, $vault->id, 'read', function (Vault $locked) use ($actor, $storage, $folders): JsonResponse {
            $snapshot = AccessResolver::snapshot($actor, $locked->id);
            $data = $this->graphSnapshot($actor, $locked, $snapshot, $storage, $folders, true);
            if ($data === null) {
                return response()->json(['data' => ['available' => false, 'nodes' => [], 'edges' => []]]);
            }
            $nodes = [];
            $edges = [];
            foreach ($data['titles'] as $id => $title) {
                $nodes[] = ['id' => $id, 'title' => $title];
                foreach (($data['derived'][$id]['analysis']['links'] ?? []) as $ordinal => $link) {
                    $target = $data['graph']?->resolve($id, $ordinal)['id'] ?? null;
                    if ($target !== null && $target !== $id && isset($data['titles'][$target])) {
                        $edges[$id.':'.$target] = ['source' => $id, 'target' => $target];
                    }
                }
            }
            return response()->json(['data' => ['available' => true, 'partial' => $data['partial'], 'nodes' => $nodes, 'edges' => array_values($edges)]]);
        }, true);
    }

    public function image(Request $request, Vault $vault, string $note): Response
    {
        $actor = $request->user();
        return AccessResolver::withVault($actor, $vault->id, 'download', function (Vault $locked) use ($actor, $note): Response {
            $snapshot = AccessResolver::snapshot($actor, $locked->id);
            $id = NoteReference::canonicalUuid($note);
            abort_if($id === null, 404);
            $query = AccessResolver::filterNotes($locked->notes()->getQuery()->where('version', '>=', 1)->whereNotNull('original_sha256')->where('password_locked', false), $snapshot, 'read');
            $record = AccessResolver::filterNotes($query, $snapshot, 'download')->whereKey($id)->firstOrFail();
            abort_unless(AttachmentReferenceIndex::isImage($record->title), 415);
            try {
                $path = (new \App\Services\Notes\DurableMarkdown)->verifiedOriginal($record->originalPath(), $record->original_sha256, $record->original_size);
                $mime = \App\Services\Notes\DocumentPreview::inlineMime($path, $record->title);
            } catch (\Throwable) {
                abort(503, 'Original indisponível.');
            }
            abort_unless(in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true), 415);
            return response()->file($path, ['Content-Type' => $mime, 'Content-Disposition' => 'inline', 'X-Content-Type-Options' => 'nosniff']);
        }, true);
    }

    public function download(Request $request, Vault $vault, string $note, NoteWriteService $storage): Response
    {
        $actor = $request->user();
        return AccessResolver::withVault($actor, $vault->id, 'download', function (Vault $locked) use ($actor, $note, $storage, $request): Response {
            $snapshot = AccessResolver::snapshot($actor, $locked->id);
            $id = NoteReference::canonicalUuid($note);
            abort_if($id === null, 404);
            $record = AccessResolver::filterNotes($locked->notes()->getQuery()->where('version', '>=', 1), $snapshot, 'download')->whereKey($id)->firstOrFail();
            abort_if($record->password_locked, 423, 'Nota protegida.');
            if ($record->original_sha256 !== null) {
                try {
                    $path = (new \App\Services\Notes\DurableMarkdown)->verifiedOriginal($record->originalPath(), $record->original_sha256, $record->original_size);
                } catch (\Throwable) { abort(503, 'Original indisponível.'); }
                if ($request->boolean('inline')) {
                    $mime = \App\Services\Notes\DocumentPreview::inlineMime($path, $record->title);
                    abort_if($mime === null, 415, 'Formato sem visualização nativa.');
                    return response()->file($path, ['Content-Type' => $mime, 'Content-Disposition' => 'inline']);
                }
                return response()->download($path, $record->title, ['Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff']);
            }
            return response($storage->read($record), 200, [
                'Content-Type' => 'text/markdown; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$record->id.'.md"',
            ]);
        }, true);
    }
}