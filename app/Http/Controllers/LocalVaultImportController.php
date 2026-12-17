<?php

namespace App\Http\Controllers;

use App\Http\Requests\EntryImportRequest;
use App\Models\User;
use App\Models\Vault;
use App\Services\Identity\AccessResolver;
use App\Services\Notes\FolderService;
use App\Services\Notes\ImportCapacity;
use App\Services\Notes\ImportedFile;
use App\Services\Notes\LocalVaultImport;
use App\Services\Notes\NoteWriteService;
use App\Support\Experimental\Portability\PortableVaultCandidate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;
use Illuminate\Support\Facades\Validator;

final class LocalVaultImportController extends Controller
{
    public function __invoke(Request $request, FolderService $folders, NoteWriteService $storage): JsonResponse
    {
        Gate::authorize("create", Vault::class);
        if ($request->hasFile("archive")) {
            $name = $request->input("name");
            $kind = $request->input("kind");
            $archive = $request->file("archive");
            abort_unless(is_string($name) && strlen($name) >= 1 && strlen($name) <= 120, 422);
            abort_unless(is_string($kind) && $kind === "zip", 422);
            abort_unless($archive !== null && $archive->isValid(), 422, "Upload ZIP incompleto.");
            $filename = $archive->getClientOriginalName();
            abort_unless(preg_match('/\.zip$/iu', $filename) && mb_strlen($filename) > 4, 422);
            $name = mb_substr($filename, 0, -4);
            $capacity = ImportCapacity::budget();
            $disk = disk_free_space(\Illuminate\Support\Facades\Storage::disk("local")->path(""));
            $temp = disk_free_space(sys_get_temp_dir());
            $expanded = (int) min(($disk ?: 0) / 3, ($temp ?: 0) / 3);
            abort_if($expanded < 1 || $capacity["entries"] < 1 || $capacity["bytes"] < 1, 413, "Capacidade insuficiente para ZIP.");
            $stage = sys_get_temp_dir() . "/cianita-stage-" . bin2hex(random_bytes(16));
            abort_unless(mkdir($stage, 0700), 503, "Área temporária indisponível.");
            try {
                $archiveInspect = PortableVaultCandidate::inspect($archive->getPathname(), (int) $archive->getSize(), $expanded, $capacity["entries"], 1000, true, true, $stage, $capacity["bytes"], (new \App\Services\Notes\TransferProgress($request))->check(...));
                abort_if($archiveInspect === null, 422, "ZIP inválido, incompatível ou acima da capacidade disponível.");
                $plan = LocalVaultImport::plan($name, $archiveInspect["entries"], false, $capacity["entries"], $expanded, true, $archiveInspect["staged"]);
                abort_if($plan === null, 422, "Caminhos incompatíveis. Nenhum cofre criado.");
                return $this->publish($request, $folders, $storage, $plan, "zip", $archiveInspect["ignored"]);
            } finally {
                foreach (new \FilesystemIterator($stage) as $file) {
                    if ($file->isFile() && ! $file->isLink() && ctype_digit($file->getFilename())) @unlink($file->getPathname());
                }
                @rmdir($stage);
            }
        }
        $capacity = ImportCapacity::budget();
        $maxBytes = $capacity["bytes"];
        $maxEntries = $capacity["entries"];
        abort_if($maxBytes < 1 || $maxEntries < 1 || strlen($request->getContent()) > $maxBytes * 2, 413,
            "Capacidade disponível insuficiente para esta importação.");
        $raw = json_decode($request->getContent(), true);
        abort_unless(is_array($raw), 422);
        $input = Validator::make($raw, ["name" => ["required", "string", "max:120"], "kind" => ["required", "in:folder,folder-plan,zip"],
            "entries" => ["required_if:kind,folder,folder-plan", "prohibited_if:kind,zip", "array", "max:".$maxEntries],
            "entries.*.path" => ["required", "string", "max:1024"],
            "entries.*.kind" => ["nullable", "in:file,directory"],
            "entries.*.encoded" => ["nullable", "string", "max:".($maxBytes * 2)],
            "encoded" => ["required_if:kind,zip", "prohibited_if:kind,folder,folder-plan", "string", "max:".($maxBytes * 2)]])->validate();
        $entries = [];
        $ignored = 0;
        $unwrap = false;
        if ($input["kind"] === "zip") {
            $bytes = base64_decode($input["encoded"], true);
            abort_if($bytes === false || strlen($bytes) > $maxBytes, 422);
            $path = tempnam(sys_get_temp_dir(), "cianita-import-");
            abort_if($path === false, 503);
            try {
                abort_unless(chmod($path, 0600) && file_put_contents($path, $bytes) === strlen($bytes), 503);
                $archiveInspect = PortableVaultCandidate::inspect($path, $maxBytes, $maxBytes, $maxEntries, 1000, true, true);
                abort_if($archiveInspect === null, 422, "ZIP não suportado, inválido ou acima dos limites.");
                $entries = $archiveInspect["entries"];
                $ignored = $archiveInspect["ignored"];
                $unwrap = false;
            } finally {
                @unlink($path);
            }
        } else {
            $total = 0;
            foreach ($input["entries"] as $entry) {
                $kind = $entry["kind"] ?? "file";
                abort_unless(in_array($kind, ["file", "directory"], true), 422);
                if ($kind === "directory") {
                    $entries[] = ["path" => $entry["path"], "kind" => "directory", "bytes" => ""];
                    continue;
                }
                $bytes = $input["kind"] === "folder-plan" ? "" : base64_decode($entry["encoded"] ?? "", true);
                abort_if($bytes === false, 422);
                $total += strlen($bytes);
                abort_if($total > $maxBytes, 422);
                $entries[] = ["path" => $entry["path"], "kind" => "file", "bytes" => $bytes];
            }
        }
        $plan = LocalVaultImport::plan($input["name"], $entries, $unwrap, $maxEntries, $maxBytes, true);
        abort_if($plan === null, 422, "Nomes, caminhos ou Markdown incompatíveis. Nenhum cofre criado.");
        return $this->publish($request, $folders, $storage, $plan, $input["kind"], $ignored);
    }

    private function publish(Request $request, FolderService $folders, NoteWriteService $storage, array $plan, string $kind, int $ignored): JsonResponse
    {
        $progress = new \App\Services\Notes\TransferProgress($request);
        $progress->check();
        $actor = $request->user();
        $vault = DB::transaction(function () use ($actor, $plan): Vault {
            AccessResolver::serialize();
            $fresh = User::query()->whereKey($actor->id)->lockForUpdate()->firstOrFail();
            abort_unless($fresh->is_active && $fresh->credential_epoch === $actor->credential_epoch, 403);

            $bytes = 0;
            foreach ($plan['notes'] as $entry) {
                $bytes += $entry['staged']['size'] ?? strlen($entry['body'] ?? '');
            }
            app(\App\Services\Notes\StorageQuotaService::class)->ensureCapacity($fresh, $bytes);

            return $fresh->personalSpace()->firstOrFail()->vaults()->create(["name" => $plan["name"]]);
        });
        $ids = ["" => null];
        $count = 0;
        $complete = true;
        $failure = null;
        $phase = "folders";
        try {
            foreach ($plan["folders"] as $path) {
                $progress->check();
                $parent = str_contains($path, "/") ? dirname($path) : "";
                $folder = $folders->create($actor, $vault->id, ["name" => basename($path), "parent_id" => $ids[$parent], "tree_version" => (int) $vault->fresh()->tree_version]);
                $ids[$path] = $folder->id;
            }
            $phase = "files";
            foreach ($kind === "folder-plan" ? [] : $plan["notes"] as $note) {
                $progress->check($count, count($plan["notes"]));
                if (isset($note["staged"])) {
                    $file = $note["staged"];
                    if (filesize($file["source"]) !== $file["size"] || hash_file("sha256", $file["source"]) !== $file["sha256"]) throw new \RuntimeException("Staging divergente.");
                    ImportedFile::store($storage, $vault, $actor, $note["filename"], $file["source"], $ids[$note["parent"]], (string) Str::uuid());
                    $count++;
                    continue;
                }
                $temp = tempnam(sys_get_temp_dir(), "cianita-entry-");
                if ($temp === false) { throw new \RuntimeException("Temporário indisponível."); }
                try {
                    if (! chmod($temp, 0600) || file_put_contents($temp, $note["body"]) !== strlen($note["body"])) { throw new \RuntimeException("Escrita incompleta."); }
                    ImportedFile::store($storage, $vault, $actor, $note["filename"], $temp, $ids[$note["parent"]], (string) Str::uuid());
                } finally { @unlink($temp); }
                $count++;
            }
        } catch (Throwable $exception) {
            $complete = false;
            $status = $exception instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface ? $exception->getStatusCode() : 503;
            $failure = ["stage" => $phase, "status" => $status];
            Log::warning("local_import_incomplete", ["vault_id" => $vault->id, "actor_id" => $actor->id, "confirmed" => $count, "stage" => $phase, "status" => $status]);
        }
        abort_unless(AccessResolver::allows($actor, $vault->id, "read"), 403);

        return response()->json(["data" => ["id" => $vault->id, "name" => $vault->name, "complete" => $complete,
            "notes" => $count, "total" => count($plan["notes"]), "ignored" => $ignored, "failure" => $failure] + ($kind === "folder-plan" ? ["folders" => (object) $ids] : [])], 201);
    }

    public function entry(EntryImportRequest $request, Vault $vault, NoteWriteService $storage): JsonResponse
    {
        $progress = new \App\Services\Notes\TransferProgress($request);
        $progress->check();
        $actor = $request->user();
        abort_unless($vault->owner_id === $actor->id && AccessResolver::allows($actor, $vault->id, "import"), 403);
        $data = $request->validated();
        $key = $request->header("Idempotency-Key");
        abort_unless(is_string($key) && Str::isUuid($key), 422);
        $file = $request->file("file");
        abort_unless($file->isValid(), 422, "Upload incompleto.");
        $note = ImportedFile::store($storage, $vault, $actor, $file->getClientOriginalName(), $file->getPathname(),
            isset($data["folder_id"]) ? (int) $data["folder_id"] : null, $key);
        return response()->json(["data" => ["id" => $note->id]], 201);
    }
}
