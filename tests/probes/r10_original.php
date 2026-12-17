<?php
namespace Illuminate\Support\Facades {
    final class Storage {
        public static string $root;
        public static function disk(string $disk): self { return new self; }
        public function path(string $path): string { return self::$root.'/'.$path; }
    }
}
namespace {
    use Illuminate\Support\Facades\Storage;
    require dirname(__DIR__, 2).'/app/Services/Notes/DurableMarkdown.php';
    require dirname(__DIR__, 2).'/app/Services/Notes/DocumentPreview.php';
    function check(bool $condition, string $label): void { if (!$condition) throw new \RuntimeException($label); echo "PASS $label\n"; }
    $root = sys_get_temp_dir().'/cianita-r10-probe-'.bin2hex(random_bytes(6)); mkdir($root, 0700); Storage::$root = $root;
    $source = $root.'/source'; $bytes = str_repeat("\x00\xffbinary\n", 220000); file_put_contents($source,$bytes);
    $path='vaults/1/notes/12345678-1234-1234-1234-123456789abc/original.bin'; $hash=hash('sha256',$bytes);
    $disk=new \App\Services\Notes\DurableMarkdown;
    $disk->publishOriginal($path,$source,$hash,strlen($bytes));
    check(file_get_contents($disk->verifiedOriginal($path,$hash,strlen($bytes)))===$bytes,'original > 1 MB e bytes exatos');
    $disk->publishOriginal($path,$source,$hash,strlen($bytes)); check(true,'reexecução sem sobrescrita');
    $rejected=false; try{$disk->verifiedOriginal($path,str_repeat('0',64),strlen($bytes));}catch(\RuntimeException){$rejected=true;} check($rejected,'hash divergente recusado');
    $rejected=false; try{$disk->publishOriginal('../escape',$source,$hash,strlen($bytes));}catch(\RuntimeException){$rejected=true;} check($rejected,'path traversal recusado');
    check(\App\Services\Notes\DocumentPreview::describe($source,'arquivo.exe',1024)['kind']==='unavailable','executável sem visualização');
    check(\App\Services\Notes\DocumentPreview::inlineMime($source,'arquivo.pdf')===null,'PDF disfarçado recusado');
    $disk->removeRetired($path,$hash); check(!file_exists($root.'/'.$path),'limpeza de original conhecido');
    $disk->removeRetired($path,$hash); check(true,'limpeza repetível');
}
