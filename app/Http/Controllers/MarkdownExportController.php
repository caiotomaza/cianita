<?php

namespace App\Http\Controllers;

use App\Models\Vault;
use App\Services\Identity\AccessResolver;
use App\Services\Notes\FolderService;
use App\Services\Notes\NoteWriteService;
use App\Support\Experimental\Portability\PortableVaultCandidate;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use ZipArchive;

/** Exportação síncrona limitada a Markdown ativo de cofre integralmente autorizado. */
final class MarkdownExportController extends Controller
{
    public function __invoke(Request $request, Vault $vault, FolderService $folders, NoteWriteService $storage): Response
    {
        $progress = new \App\Services\Notes\TransferProgress($request);
        $progress->check();
        $actor = $request->user();
        return AccessResolver::withVault($actor, $vault->id, 'export', function (Vault $locked) use ($actor, $folders, $storage, $progress): Response {
            $capacity = \App\Services\Notes\ImportCapacity::budget();
            $maxEntries = $capacity['entries'];
            $maxBytes = $capacity['bytes'];
            abort_if($maxBytes < 1 || $maxEntries < 1, 413, 'Capacidade disponível insuficiente para exportação.');
            $snapshot = AccessResolver::snapshot($actor, $locked->id);
            $tree = $folders->overview($actor, $locked->id);
            $paths = [];
            $entries = [];
            foreach ($tree['folders'] as $folder) {
                if ($folder['archived']) {
                    continue;
                }
                abort_unless(AccessResolver::scopeAllows($snapshot, 'read', $folder['id']), 403);
                $paths[$folder['id']] = $folder['path'];
                $entries[] = ['path' => $folder['path'], 'kind' => 'directory', 'bytes' => ''];
                abort_if(count($entries) > $maxEntries, 422, 'Limite de itens da exportação local.');
            }
            $records = AccessResolver::filterNotes($locked->notes()->getQuery()->where('version', '>=', 1), $snapshot, 'read')->orderBy('id')->limit($maxEntries + 1)->get();
            abort_if(count($entries) + $records->count() > $maxEntries, 422, 'Limite de itens da exportação local.');
            // Não produzir um ZIP silenciosamente incompleto nem expor conteúdo protegido.
            abort_if($records->contains(fn ($record) => $record->password_locked), 423, 'Há notas protegidas. Desbloqueie-as antes de exportar.');
            $total = 0;
            foreach ($records as $index => $record) {
                $progress->check($index, $records->count());
                abort_if($record->folder_id !== null && ! isset($paths[$record->folder_id]), 409, 'Organização de pasta indisponível.');
                $prefix = $record->folder_id === null ? '' : $paths[$record->folder_id].'/';
                $path = $prefix.$record->title.($record->original_sha256 !== null || str_ends_with(strtolower($record->title), '.md') ? '' : '.md');
                abort_if(PortableVaultCandidate::pathKey($path, true) === null, 409, 'Título ou caminho incompatível com exportação portável.');
                if ($record->original_sha256 !== null) {
                    abort_if($record->original_size > $maxBytes - $total, 413, 'Capacidade insuficiente para exportação.');
                    try {
                        $original = (new \App\Services\Notes\DurableMarkdown)->verifiedOriginal($record->originalPath(), $record->original_sha256, $record->original_size);
                        $bytes = file_get_contents($original);
                    } catch (\Throwable) { abort(503, 'Original indisponível.'); }
                    abort_unless(is_string($bytes), 503);
                } else {
                    $bytes = $storage->read($record);
                }
                $total += strlen($bytes);
                abort_if($total > $maxBytes, 422, 'Limite de tamanho da exportação local.');
                $entries[] = ['path' => $path, 'kind' => 'file', 'bytes' => $bytes];
            }
            $manifest = PortableVaultCandidate::manifest($entries, $maxEntries, $maxBytes, true);
            abort_if($manifest === null, 409, 'Colisão ou caminho não portável. Renomeie os itens antes de exportar.');
            // Arquivo temporário de posse exclusiva; nunca em public/ ou volume de notas.
            $path = tempnam(sys_get_temp_dir(), 'cianita-export-');
            abort_if($path === false, 503);
            $zip = new ZipArchive;
            try {
                abort_unless(chmod($path, 0600) && $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true, 503);
                try {
                    abort_unless(PortableVaultCandidate::populate($zip, $entries, $maxEntries, $maxBytes, true), 422, 'Exportação não compatível com os limites locais.');
                    for ($i = 0; $i < $zip->numFiles; $i++) {
                        $progress->check();
                        $name = $zip->getNameIndex($i);
                        abort_unless(is_string($name), 503);
                        if (! str_ends_with($name, '/')) {
                            abort_unless($zip->setCompressionIndex($i, ZipArchive::CM_STORE), 503);
                        }
                    }
                } finally {
                    $closed = $zip->close();
                }
                abort_unless($closed, 503);
                $verified = PortableVaultCandidate::inspect($path, $maxBytes * 2, $maxBytes, $maxEntries, 1000, false, true);
                abort_unless($verified !== null && $verified['manifest'] === $manifest, 503, 'Validação do ZIP falhou.');
                $payload = file_get_contents($path);
                abort_unless(is_string($payload) && hash_equals($verified['archive_sha256'], hash('sha256', $payload)), 503);
                return response($payload, 200, ['Content-Length' => (string) strlen($payload), 'X-Cianita-Files' => (string) count(array_filter($entries, fn ($entry) => $entry['kind'] !== 'directory')), 'Content-Type' => 'application/zip', 'Content-Disposition' => 'attachment; filename="cianita-cofre-'.$locked->id.'.zip"']);
            } finally {
                // Somente o arquivo temporário criado por esta requisição.
                @unlink($path);
            }
        });
    }
}
