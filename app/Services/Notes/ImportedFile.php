<?php

namespace App\Services\Notes;

use App\Models\Note;
use App\Models\User;
use App\Models\Vault;

/** Originais opacos são privados e nunca executados; Markdown válido permanece editável. */
final class ImportedFile
{
    public static function store(NoteWriteService $storage, Vault $vault, User $actor, string $filename, string $source, ?int $folder, string $key): Note
    {
        $size = filesize($source);
        $hash = hash_file('sha256', $source);
        abort_if($size === false || $hash === false, 422, 'Arquivo indisponível.');
        $markdown = str_ends_with(strtolower($filename), '.md');
        $title = $markdown ? substr($filename, 0, -3) : $filename;
        abort_if(FolderNames::normalize($filename) !== $filename || FolderNames::normalize($title) !== $title
            || mb_strlen($title) > 180 || ($markdown && str_ends_with(strtolower($title), '.md')), 422, 'Nome incompatível.');
        $disk = disk_free_space(\Illuminate\Support\Facades\Storage::disk('local')->path(''));
        abort_if($disk === false || $size > $disk, 413, 'Espaço insuficiente no servidor.');
        if ($markdown) {
            abort_if($size > ImportCapacity::budget()['bytes'], 413, 'Memória insuficiente para editar este Markdown.');
            $body = file_get_contents($source);
            abort_if(! is_string($body) || preg_match('//u', $body) !== 1 || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $body) !== 0, 422, 'Markdown não está em UTF-8 válido.');
            return $storage->write($vault, null, $title, $body, null, $actor, $key, $folder, true);
        }
        return $storage->write($vault, null, $title, '', null, $actor, $key, $folder, true,
            ['source' => $source, 'sha256' => $hash, 'size' => $size]);
    }
}
