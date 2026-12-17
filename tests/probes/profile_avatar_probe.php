<?php

// Sem Laravel: exercita PNG, publicação e remoção em diretório descartável.
use App\Services\Identity\ProfileAvatar;

$root = sys_get_temp_dir().'/cianita-avatar-probe-'.bin2hex(random_bytes(8));
function storage_path(string $path): string
{
    global $root;
    return $root.'/'.$path;
}
require __DIR__.'/../../app/Services/Identity/ProfileAvatar.php';
mkdir($root.'/app/private', 0700, true);
function chunk(string $type, string $data): string
{
    return pack('N', strlen($data)).$type.$data.hash('crc32b', $type.$data, true);
}
function expect(bool $value, string $label): void
{
    if (! $value) {
        throw new RuntimeException($label);
    }
    echo "PASS $label\n";
}
function png(int $width, int $height, string $raw, string $extra = ''): string
{
    return "\x89PNG\r\n\x1a\n".chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 6, 0, 0, 0)).$extra.chunk('IDAT', gzcompress($raw)).chunk('IEND', '');
}
try {
    $image = png(1, 1, "\0\xff\0\0\xff");
    expect(ProfileAvatar::validate(base64_encode($image)) === $image, 'PNG válido');
    expect(ProfileAvatar::validate(base64_encode(png(1, 1, "\0\xff\0\0\xff", chunk('tEXt', 'name'."\0".'private')))) === $image, 'metadados removidos');
    foreach (['SVG' => '<svg/>', 'dimensão' => png(257, 1, str_repeat("\0", 1029)), 'truncado' => substr($image, 0, -2), 'CRC' => substr_replace($image, "\x01", -1, 1), 'dados expandidos' => png(1, 1, str_repeat("\0", 1000)), 'filtro inválido' => png(1, 1, "\x05\0\0\0\0"), 'bytes após IEND' => $image.'html'] as $label => $invalid) {
        $rejected = false;
        try { ProfileAvatar::validate(base64_encode($invalid)); } catch (InvalidArgumentException) { $rejected = true; }
        expect($rejected, 'rejeita '.$label);
    }
    ProfileAvatar::write(7, $image);
    expect(ProfileAvatar::exists(7) && ProfileAvatar::read(7) === $image && ProfileAvatar::read(8) === null, 'publicação por conta');
    $new = png(1, 1, "\0\0\xff\0\xff");
    ProfileAvatar::write(7, $new);
    expect(ProfileAvatar::read(7) === $new, 'substituição atômica');
    ProfileAvatar::remove(7);
    expect(! ProfileAvatar::exists(7), 'remoção explícita');
    symlink('/etc/passwd', $root.'/app/private/avatars/7.png');
    expect(ProfileAvatar::read(7) === null, 'não segue symlink');
} finally {
    @unlink($root.'/app/private/avatars/7.png');
    @rmdir($root.'/app/private/avatars');
    @rmdir($root.'/app/private');
    @rmdir($root.'/app');
    @rmdir($root);
}
