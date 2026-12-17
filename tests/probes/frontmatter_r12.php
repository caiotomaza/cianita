<?php
require __DIR__.'/../../app/Support/Experimental/Knowledge/MarkdownFrontmatter.php';
use App\Support\Experimental\Knowledge\MarkdownFrontmatter as F;
$checks = 0;
function check(bool $ok, string $name): void {
    global $checks;
    if (!$ok) { throw new RuntimeException($name); }
    ++$checks; echo "PASS $name\n";
}
$source = "---\r\ntipo: \"referência\"\r\nrevisado_em: \"2026-12-07\"\r\ntags: [\"redes\", \"teste\"]\r\nfontes: [\"A, B\", \"C §§1–2:34\"]\r\n---\r\n\r\n# Nota\r\n";
$hash = hash('sha256',$source); $result = F::split($source);
check($result['properties']['tipo']==='referência','scalar');
check($result['properties']['tags']===['redes','teste'],'flow list');
check($result['properties']['fontes']===['A, B','C §§1–2:34'],'quoted commas and Unicode');
check($result['body']==="\r\n# Nota\r\n",'CRLF exact body');
check(hash('sha256',$source)===$hash,'original bytes');
check(F::split("---\na:\n  - A\n  - B\n---\ntexto")['properties']===['a'=>['A','B']],'block list');
check(F::split("---\na: []\n---\ntexto")['properties']===['a'=>[]],'empty list');
check(F::split("---\n---\ntexto")['body']==='texto','empty header');
check(F::split("# Nota\n\n---\ntexto")['body']==="# Nota\n\n---\ntexto",'internal rule');
check(F::split("---\na: x")['raw']===null,'unclosed frontmatter preserved');
foreach (['&anchor x','*anchor','!!php/object x','[a, [b]]','[a, ]','[a,,b]','["a" lixo]','{a: b}'] as $invalid) {
    $r=F::split("---\na: $invalid\n---\n# Nota");
    check($r['properties']===null && $r['raw']!==null && $r['body']==='# Nota','unsupported '.$invalid);
}
check(F::split("---\na: A\na: B\n---\n")['properties']===null,'duplicate keys');
check(F::split("---\na: [".implode(',',array_fill(0,65,'x'))."]\n---\n")['properties']===null,'item budget');
check(F::split("---\na: 'texto'\n---\n")['properties']===['a'=>'texto'],'single quotes');
check(F::split("\xEF\xBB\xBF---\na: x\n---\n# Nota")['body']==='# Nota','BOM presentation');
echo "$checks checks passed\n";
