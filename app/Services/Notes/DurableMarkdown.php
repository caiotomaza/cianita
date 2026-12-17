<?php

namespace App\Services\Notes;

use Illuminate\Support\Facades\Storage;
use RuntimeException;

/** Objetos privados locais; sem garantia de sobrevivência a falha elétrica física. */
final class DurableMarkdown
{
    private function absolute(string $path, bool $createDirectories = false): string
    {
        $root = Storage::disk('local')->path('');
        $root = rtrim($root, DIRECTORY_SEPARATOR);
        if (! is_dir($root) || realpath($root) !== $root || is_link($root)) {
            throw new RuntimeException('Raiz de Markdown indisponivel.');
        }
        $parts = explode('/', $path);
        $file = array_pop($parts);
        $directory = $root;
        foreach ([...$parts, $file] as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..' || str_contains($segment, '\\') || str_contains($segment, "\0")) {
                throw new RuntimeException('Caminho de Markdown invalido.');
            }
        }
        foreach ($parts as $segment) {
            $parent = $directory;
            $directory .= '/'.$segment;
            clearstatcache(true, $directory);
            if (! is_dir($directory) && $createDirectories && ! is_link($directory)) {
                if (! @mkdir($directory, 0700) && ! is_dir($directory)) {
                    throw new RuntimeException('Diretorio de Markdown indisponivel.');
                }
            }
            if (! is_dir($directory) || is_link($directory) || realpath($directory) !== $directory) {
                throw new RuntimeException('Diretorio de Markdown inseguro.');
            }
            if ($createDirectories) {
                $this->syncDirectory($parent);
            }
        }

        return $directory.'/'.$file;
    }

    public function publish(string $path, string $body, string $sha256): void
    {
        $target = $this->absolute($path, true);
        // Reexecução após commit incerto: jamais sobrescrever objeto já existente.
        if (file_exists($target) || is_link($target)) {
            $this->verifyDurable($path, $sha256);

            return;
        }
        $temporary = $target.'.pending-'.bin2hex(random_bytes(16));
        $stream = @fopen($temporary, 'xb');
        if ($stream === false) {
            throw new RuntimeException('Temporario exclusivo indisponivel.');
        }
        try {
            if (! @chmod($temporary, 0600)) {
                throw new RuntimeException('Permissao de temporario invalida.');
            }
            self::writeAndSync($stream, $body);
        } finally {
            fclose($stream);
        }
        // Hardlink no mesmo filesystem; EEXIST nunca substitui objeto.
        if (! @link($temporary, $target)) {
            throw new RuntimeException('Publicacao exclusiva falhou.');
        }
        $this->syncDirectory(dirname($target));
        if (! @unlink($temporary)) {
            throw new RuntimeException('Limpeza de temporario proprio falhou.');
        }
        $this->syncDirectory(dirname($target));
        $this->verifyDurable($path, $sha256);
    }

    /** Publica original opaco, sem carregar seu conteúdo integral na memória. */
    public function publishOriginal(string $path, string $source, string $sha256, int $size): void
    {
        $target = $this->absolute($path, true);
        if (file_exists($target) || is_link($target)) {
            $this->verifiedOriginal($path, $sha256, $size);
            return;
        }
        $temporary = $target.'.pending-'.bin2hex(random_bytes(16));
        $input = @fopen($source, 'rb');
        if ($input === false) {
            throw new RuntimeException('Original indisponível.');
        }
        $output = @fopen($temporary, 'xb');
        if ($output === false) {
            fclose($input);
            throw new RuntimeException('Temporário indisponível.');
        }
        try {
            if (! chmod($temporary, 0600) || stream_copy_to_stream($input, $output, $size + 1) !== $size
                || ! fflush($output) || ! fsync($output)) {
                throw new RuntimeException('Gravação do original incompleta.');
            }
        } finally {
            fclose($input);
            fclose($output);
        }
        if (! hash_equals($sha256, (string) hash_file('sha256', $temporary)) || ! @link($temporary, $target)) {
            throw new RuntimeException('Publicação do original não confirmada.');
        }
        $this->syncDirectory(dirname($target));
        if (! @unlink($temporary)) {
            throw new RuntimeException('Alias temporário não removido.');
        }
        $this->syncDirectory(dirname($target));
        $this->verifiedOriginal($path, $sha256, $size);
    }

    public function verifiedOriginal(string $path, string $sha256, int $size): string
    {
        $this->recoverPublicationAlias($path, $sha256);
        $absolute = $this->absolute($path);
        if ($this->size($path) !== $size || ! hash_equals($sha256, (string) hash_file('sha256', $absolute))) {
            throw new RuntimeException('Original divergente.');
        }
        return $absolute;
    }

    /** @param resource $stream */
    public static function writeAndSync($stream, string $body): void
    {
        $length = strlen($body);
        $offset = 0;
        while ($offset < $length) {
            $written = @fwrite($stream, substr($body, $offset));
            if ($written === false || $written === 0) {
                throw new RuntimeException('Escrita ou sincronizacao de Markdown falhou.');
            }
            $offset += $written;
        }
        if (! @fflush($stream) || ! @fsync($stream)) {
            throw new RuntimeException('Escrita ou sincronizacao de Markdown falhou.');
        }
    }

    /** Tamanho lógico do objeto regular, sem ler ou modificar conteúdo. Não é verificação de hash. */
    public function size(string $path): int
    {
        $absolute = $this->absolute($path);
        clearstatcache(true, $absolute);
        $stat = @lstat($absolute);
        if ($stat === false || ($stat['mode'] & 0170000) !== 0100000 || $stat['nlink'] !== 1 || is_link($absolute) || $stat['size'] < 0) {
            throw new RuntimeException('Objeto Markdown ausente ou inseguro.');
        }

        return $stat['size'];
    }

    public function read(string $path): string
    {
        $absolute = $this->absolute($path);
        clearstatcache(true, $absolute);
        $stat = @lstat($absolute);
        if ($stat === false || ($stat['mode'] & 0170000) !== 0100000 || $stat['nlink'] !== 1 || is_link($absolute)) {
            throw new RuntimeException('Objeto Markdown ausente ou inseguro.');
        }
        $body = @file_get_contents($absolute);
        if ($body === false) {
            throw new RuntimeException('Leitura de Markdown falhou.');
        }

        return $body;
    }

    /** Exclusivamente objetos registrados pela retenção; nunca percorre diretórios. */
    public function removeRetired(string $path, ?string $sha256): void
    {
        if (! preg_match('~\\Avaults/[1-9][0-9]*/notes/[0-9a-f-]{36}(?:(?:/revisions/[0-9a-f-]{36})?\\.md|/original\\.bin)\\z~', $path)) {
            throw new RuntimeException('Caminho de descarte inválido.');
        }
        $root = rtrim(Storage::disk('local')->path(''), DIRECTORY_SEPARATOR);
        if (! is_dir($root) || is_link($root) || realpath($root) !== $root) {
            throw new RuntimeException('Raiz de descarte indisponível.');
        }
        $cursor = $root;
        $parts = explode('/', $path);
        $filename = array_pop($parts);
        foreach ($parts as $part) {
            $cursor .= '/'.$part;
            clearstatcache(true, $cursor);
            if (is_link($cursor)) {
                throw new RuntimeException('Diretório de descarte inseguro.');
            }
            if (! file_exists($cursor)) {
                return;
            }
            if (! is_dir($cursor) || realpath($cursor) !== $cursor) {
                throw new RuntimeException('Diretório de descarte inválido.');
            }
        }
        $target = $cursor.'/'.$filename;
        clearstatcache(true, $target);
        if (is_link($target)) {
            throw new RuntimeException('Objeto de descarte inseguro.');
        }
        if (! file_exists($target)) {
            $this->syncDirectory($cursor);
            return;
        }
        if (! is_file($target) || $this->size($path) < 0 || ($sha256 !== null && ! hash_equals($sha256, (string) hash_file('sha256', $target)))) {
            throw new RuntimeException('Objeto de descarte divergente.');
        }
        if (! @unlink($target)) {
            throw new RuntimeException('Falha de descarte.');
        }
        $this->syncDirectory($cursor);
    }

    public function verifyDurable(string $path, string $sha256): void
    {
        $this->recoverPublicationAlias($path, $sha256);
        if (! hash_equals($sha256, hash('sha256', $this->read($path)))) {
            throw new RuntimeException('Hash Markdown divergente.');
        }
        $absolute = $this->absolute($path);
        $stream = @fopen($absolute, 'rb');
        if ($stream === false) {
            throw new RuntimeException('Objeto Markdown indisponivel.');
        }
        try {
            if (! @fsync($stream)) {
                throw new RuntimeException('Sincronizacao de objeto falhou.');
            }
        } finally {
            fclose($stream);
        }
        $root = rtrim(Storage::disk('local')->path(''), DIRECTORY_SEPARATOR);
        $directory = dirname($absolute);
        do {
            $this->syncDirectory($directory);
            if ($directory === $root) {
                break;
            }
            $directory = dirname($directory);
        } while (str_starts_with($directory.'/', $root.'/'));
    }

    /** Recupera somente o alias temporário próprio, não elimina os bytes do objeto. */
    private function recoverPublicationAlias(string $path, string $sha256): void
    {
        $target = $this->absolute($path);
        clearstatcache(true, $target);
        $stat = @lstat($target);
        if ($stat === false || $stat['nlink'] !== 2 || ($stat['mode'] & 0170000) !== 0100000) {
            return;
        }
        $matches = [];
        foreach (glob($target.'.pending-*') ?: [] as $candidate) {
            if (preg_match('/\.pending-[0-9a-f]{32}\z/', $candidate) !== 1) {
                continue;
            }
            clearstatcache(true, $candidate);
            $other = @lstat($candidate);
            if ($other !== false && $other['ino'] === $stat['ino'] && $other['dev'] === $stat['dev']
                && ($other['mode'] & 0170000) === 0100000) {
                $matches[] = $candidate;
            }
        }
        $observed = @hash_file('sha256', $target);
        if (count($matches) !== 1 || ! is_string($observed) || ! hash_equals($sha256, $observed)) {
            throw new RuntimeException('Links de publicacao ambiguos.');
        }
        $this->syncDirectory(dirname($target));
        if (! @unlink($matches[0])) {
            throw new RuntimeException('Alias de publicacao nao resolvido.');
        }
        $this->syncDirectory(dirname($target));
    }

    private function syncDirectory(string $path): void
    {
        $stream = @fopen($path, 'r');
        if ($stream === false) {
            throw new RuntimeException('Diretorio indisponivel para sincronizacao.');
        }
        try {
            if (! @fsync($stream)) {
                throw new RuntimeException('Filesystem sem sincronizacao de diretorio comprovada.');
            }
        } finally {
            fclose($stream);
        }
    }
}
