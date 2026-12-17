<?php
// Testa a cópia de stream real, sem afirmar que ZipArchive/Laravel foram executados.
require dirname(__DIR__, 2).'/app/Support/Experimental/Portability/ZipEntryStage.php';
use App\Support\Experimental\Portability\ZipEntryStage;

$dir = sys_get_temp_dir().'/stage-r22-'.bin2hex(random_bytes(12));
if (! mkdir($dir, 0700)) exit(2);
$count = 0;
function check(bool $condition): void {
    global $count;
    if (! $condition) throw new RuntimeException('Falha na verificação '.($count + 1));
    $count++;
}
try {
    $size = 70 * 1024 * 1024;
    $f = fopen($dir.'/source', 'xb');
    $chunk = random_bytes(1024 * 1024);
    for ($i=0; $i<70; $i++) if (fwrite($f, $chunk) !== strlen($chunk)) throw new RuntimeException('Escrita incompleta');
    fclose($f); unset($chunk);
    $sha = hash_file('sha256', $dir.'/source');
    $crc = (int) hexdec(hash_file('crc32b', $dir.'/source'));
    $in = fopen($dir.'/source', 'rb');
    $result = ZipEntryStage::write($in, $dir.'/valid', $size, $crc); fclose($in);
    check($result === ['size'=>$size, 'sha256'=>$sha]);
    check(filesize($dir.'/valid') === $size);
    check(hash_file('sha256',$dir.'/valid') === $sha);
    check((fileperms($dir.'/valid') & 0777) === 0600);
    check(memory_get_peak_usage(true) < 32*1024*1024);
    $in = fopen('php://memory','w+b'); fwrite($in,'abc'); rewind($in);
    check(ZipEntryStage::write($in,$dir.'/short',4,crc32('abc')) === null); rewind($in);
    check(ZipEntryStage::write($in,$dir.'/long',2,crc32('abc')) === null); rewind($in);
    check(ZipEntryStage::write($in,$dir.'/crc',3,crc32('abd')) === null); rewind($in);
    check(@ZipEntryStage::write($in,$dir.'/valid',3,crc32('abc')) === null);
    check(hash_file('sha256',$dir.'/valid') === $sha); fclose($in);
    $in = fopen('php://memory','w+b');
    check(ZipEntryStage::write($in,$dir.'/empty',0,crc32('')) === ['size'=>0,'sha256'=>hash('sha256','')]); fclose($in);
    echo "$count verificações aprovadas; stream de 70 MiB; pico de memória PHP ".memory_get_peak_usage(true)." bytes.\n";
} finally {
    foreach (new FilesystemIterator($dir) as $file) unlink($file->getPathname());
    rmdir($dir);
}
