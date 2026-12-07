<?php

use App\Support\Experimental\Documents\XlsxPackageCandidate;

foreach (['LogicalTree', 'OoxmlInventoryCandidate', 'XlsxPackageCandidate'] as $class) {
    require __DIR__.'/'.$class.'.php';
}
if (PHP_SAPI !== 'cli' || file_exists('/app/.env') || file_exists('/app/storage') || file_exists('/var/run/docker.sock')
    || getenv('APP_KEY') !== false || getenv('DB_PASSWORD') !== false || getenv('REDIS_PASSWORD') !== false
    || posix_getuid() !== 1000) {
    exit(2);
}
$status = file_get_contents('/proc/self/status');
if (preg_match('/^CapEff:\s+0+$/m', $status) !== 1 || preg_match('/^NoNewPrivs:\s+1$/m', $status) !== 1) {
    exit(2);
}
$interfaces = scandir('/sys/class/net');
if ($interfaces !== ['.', '..', 'lo'] || @stream_socket_client('tcp://192.0.2.1:80', $errno, $error, 1) !== false) {
    exit(2);
}
umask(0077);
$bytes = stream_get_contents(STDIN, 1024 * 1024 + 1);
if ($bytes === false || strlen($bytes) > 1024 * 1024 || file_put_contents('/tmp/original.xlsx', $bytes) !== strlen($bytes)) {
    exit(2);
}
$hash = hash('sha256', $bytes);
$result = XlsxPackageCandidate::inspect('/tmp/original.xlsx');
if (hash_file('sha256', '/tmp/original.xlsx') !== $hash) {
    exit(2);
}
if ($result === null) {
    exit(1);
}
echo json_encode($result, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
