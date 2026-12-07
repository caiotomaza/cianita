import base64
import json
import os
import posixpath
import re
import subprocess
from pathlib import Path

BASE = "8be6fd8f2c93a18968908785bf69692e44c10421"
def run(*args):
    return subprocess.check_output(args)
def read_tree():
    out = {}
    for rec in run("git", "ls-tree", "-rz", BASE).split(b"\0"):
        if not rec:
            continue
        meta, path = rec.split(b"\t", 1)
        mode, kind, sha = meta.decode().split()
        assert kind == "blob"
        out[path.decode()] = (mode, sha)
    return out

original = read_tree()
moves = {}
groups = {
    "Access": "AclCandidate GroupGovernance SecondFactorCandidate",
    "Documents": "DocxConversionCandidate DocxPackageCandidate OoxmlInventoryCandidate OriginalPublicationCandidate PreviewJobCandidate PreviewStagingCandidate PrivateRangeCandidate UploadCandidate XlsxGridCandidate XlsxPackageCandidate",
    "Knowledge": "LogicalTree MarkdownMetadataCandidate MarkdownPreviewCandidate NavigationCandidate ReferenceGraphCandidate ReferenceInlineParser ReferenceToken",
    "Search": "DocumentTextCandidate PostgresSearchCandidate SearchProjectionCandidate SearchTextCandidate",
    "Portability": "PortableExportCandidate PortableVaultCandidate",
    "Integrations": "ApiTokenCandidate WebhookCandidate",
}
namespaces = {}
for group, members in groups.items():
    for name in members.split():
        old = "app/Support/Experimental/" + name + ".php"
        new = "app/Support/Experimental/" + group + "/" + name + ".php"
        moves[old] = new
        namespaces[name] = ("App\\Support\\Experimental", "App\\Support\\Experimental\\" + group)
for group, members in {"Notes":"NoteWriteService JournalInspection LegacyMigrationPlanner", "Backup":"BackupManifest BackupRecoveryCandidate"}.items():
    for name in members.split():
        moves["app/Services/" + name + ".php"] = "app/Services/" + group + "/" + name + ".php"
        namespaces[name] = ("App\\Services", "App\\Services\\" + group)
for path in original:
    if path.startswith("tests/integration/"):
        moves[path] = path.replace("tests/integration/", "tests/probes/", 1)
moves.update({
    "resources/js/use-theme.ts":"resources/js/composables/useTheme.ts",
    "resources/js/theme-preference.ts":"resources/js/features/preferences/theme-preference.ts",
    "resources/js/vault-access.ts":"resources/js/features/vaults/vault-access.ts",
    "resources/js/workspace-ui.ts":"resources/js/features/workspace/workspace-ui.ts",
    "scripts/smoke_laboratorio.py":"scripts/smoke_http.py",
    "scripts/smoke_interface.py":"scripts/smoke_browser.py",
    "tests/Feature/ExampleTest.php":"tests/Feature/ApplicationRoutesTest.php",
})
removed = {"tests/Unit/ExampleTest.php"}
assert all(x in original for x in moves)
assert not set(moves.values()).intersection(original)
assert len(set(moves.values())) == len(moves)
content = {p:Path(p).read_text(encoding="utf-8") for p in original}
final = {}
def relative_import(m, source, target):
    raw = m.group(2)
    resolved = posixpath.normpath(posixpath.join(posixpath.dirname(source), raw))
    candidates = [resolved, resolved + ".ts", resolved + ".vue", resolved + ".mjs", resolved + ".js"]
    resolved_file = next((x for x in candidates if x in original), None)
    if resolved_file is None:
        return m.group(0)
    new_file = moves.get(resolved_file, resolved_file)
    if source == target and resolved_file == new_file:
        return m.group(0)
    new_rel = posixpath.relpath(new_file, posixpath.dirname(target))
    if resolved_file != resolved:
        # preserve omission of an extension
        new_rel = posixpath.splitext(new_rel)[0]
    if not new_rel.startswith("."):
        new_rel = "./" + new_rel
    return m.group(1) + new_rel + m.group(1)

for p, text in content.items():
    if p in removed:
        continue
    dest = moves.get(p, p)
    if p.endswith((".ts",".vue",".mjs",".js")):
        text = re.sub(r"(['\"])(\.{1,2}/[^'\"\r\n]+)\1", lambda m:relative_import(m,p,dest), text)
    # Update fully qualified names, including double-escaped string representations.
    for name,(old_ns,new_ns) in namespaces.items():
        for sep in ["\\","\\\\"]:
            before = old_ns.replace("\\",sep) + sep + name
            after = new_ns.replace("\\",sep) + sep + name
            text = re.sub(re.escape(before)+r"(?![A-Za-z0-9_])", lambda _:after, text)
    if p.startswith("app/") and p.endswith(".php"):
        name = Path(p).stem
        own = re.search(r"(?m)^namespace ([^;]+);$", text)
        if name in namespaces:
            old_ns,new_ns = namespaces[name]
            assert own and own.group(1) == old_ns, p
            text = text.replace("namespace "+old_ns+";", "namespace "+new_ns+";", 1)
        elif own:
            old_ns = new_ns = own.group(1)
        else:
            old_ns = new_ns = ""
        imports = []
        for other,(other_old,other_new) in namespaces.items():
            if other == name or old_ns != other_old or new_ns == other_new:
                continue
            # PHP classes originally visible in the same namespace need an import when separated.
            if re.search(r"(?<![\\\w])"+re.escape(other)+r"(?!\w)", text) and not re.search(r"(?m)^use "+re.escape(other_new+"\\"+other)+r";$",text):
                imports.append("use "+other_new+"\\"+other+";")
        if imports:
            anchor = "namespace "+new_ns+";"
            text = text.replace(anchor, anchor+"\n\n"+"\n".join(sorted(imports)), 1)
    if p.endswith(".php") and re.search(r"use\s+App\\(?:Services|Support\\Experimental)\\\{", text):
        raise RuntimeError("Grouped import needs manual review: "+p)
    # Update current repository paths. Preserve links pinned to historical commits.
    preserved = {}
    def protect(m):
        key = "__CIANITA_HISTORICAL_LINK_"+str(len(preserved))+"__"
        preserved[key] = m.group(0)
        return key
    text = re.sub(r"https://github\.com/caiotomaza/cianita/(?:blob|tree)/[0-9a-f]{7,40}/[^\s)>]+", protect, text)
    for old,new in sorted(moves.items(), key=lambda pair:len(pair[0]),reverse=True):
        text = text.replace(old,new)
    text = text.replace("tests/integration/", "tests/probes/").replace("tests/integration`","tests/probes`").replace("tests/integration'", "tests/probes'").replace('tests/integration"', 'tests/probes"')
    # Python sibling imports and subprocess path fragments.
    text = re.sub(r"\bsmoke_laboratorio\b","smoke_http",text)
    text = re.sub(r"\bsmoke_interface\b","smoke_browser",text)
    if p=="tests/Feature/ExampleTest.php":
        text=text.replace("class ExampleTest extends TestCase","class ApplicationRoutesTest extends TestCase")
    for k,v in preserved.items():
        text=text.replace(k,v)
    final[dest] = text

def add(path, text):
    assert path not in final, path
    final[path] = text
def replace(path, old, new):
    assert old in final[path], (path,old)
    final[path] = final[path].replace(old,new,1)
def append(path,text):
    final[path] = final[path].rstrip()+"\n\n"+text.strip()+"\n"

# Stable naming convention and repository hygiene.
append(".gitignore", "# Python laboratory tooling\n__pycache__/\n*.py[cod]\n.pytest_cache/")
append(".dockerignore", "# Editor and test runner caches\n**/__pycache__\n**/.pytest_cache\n.idea\n.vscode")
append(".editorconfig", "[*.{js,mjs,ts,vue}]\nindent_size = 4\n\n[package.json]\nindent_size = 2\n\n[package-lock.json]\nindent_size = 2")
replace(".gitattributes", ".styleci.yml export-ignore\n", "")
replace("docs/DESENVOLVIMENTO/PADROES_DE_CODIGO.md", "`app/Actions` ou `app/Services` (futuro)", "`app/Services` e `app/Actions` (quando necessário)")
append("docs/DESENVOLVIMENTO/PADROES_DE_CODIGO.md", """## Convenções de nomes e limites de módulos

A [estrutura do repositório](ESTRUTURA_DO_REPOSITORIO.md) é a referência de organização atual. PHP usa namespace PSR-4 e arquivo PascalCase da classe; métodos e variáveis camelCase, migrations e colunas snake_case. Vue usa componentes PascalCase, composables useX em camelCase, módulos TypeScript puros kebab-case; nomes e contratos internos em inglês técnico, interface e documentação PT-BR. Python e scripts de laboratório usam snake_case, diretórios de ferramentas em minúsculas; suites PHP preservam Unit, Feature e Integration. Não usar nomes distintos apenas por capitalização. Não criar pastas vazias nem renomear rotas, variáveis de ambiente, volumes, tabelas ou migrations para fins estéticos. Candidatos em Support/Experimental continuam não operacionais; promover apenas por implementação e testes reais. """)
append("AGENTS.md", """## 8. Organização e nomenclatura

Consultar [estrutura do repositório](docs/DESENVOLVIMENTO/ESTRUTURA_DO_REPOSITORIO.md) e [padrões de código](docs/DESENVOLVIMENTO/PADROES_DE_CODIGO.md). Preservar PSR-4, PascalCase PHP/Vue, composables useX, módulos TS kebab-case, scripts snake_case, docs PT-BR. Não recriar a colisão de capitalização tests/Integration e diretório de probes; scripts de ensaio ficam em tests/probes. Agrupar por responsabilidade real, preservar contratos e caminhos de dados; não reordenar migrations aplicadas. Validar estrutura via python3 scripts/check_repository_structure.py e os testes da ferramenta, além da CI vigente.""")
append("docs/HANDBOOK.md", """## Mapa de estrutura e nomenclatura

Consulte [estrutura do repositório](DESENVOLVIMENTO/ESTRUTURA_DO_REPOSITORIO.md) para localizar serviços de notas/backup, candidatos por domínio, módulos de frontend, suites PHP, probes e smoke tests. Os diretórios documentais canônicos continuam estáveis. O [checkpoint](DESENVOLVIMENTO/CONTEXTO_E_CONTINUIDADE.md) registra integrações e bloqueadores; reorganização não ativa PoCs.""")
replace("docs/README.md","## Pontos de entrada","## Pontos de entrada\n\n- [Estrutura do repositório e nomenclatura](DESENVOLVIMENTO/ESTRUTURA_DO_REPOSITORIO.md) — mapa técnico, mudanças de caminho, convenções e verificação.")
append("docs/DESENVOLVIMENTO/TESTES_E_QUALIDADE.md", """## Verificação estrutural

`python3 scripts/check_repository_structure.py` valida caminhos Git sem colisões por capitalização e namespaces PHP PSR-4 nas camadas da aplicação e suites PHP. `python3 -m unittest discover -s tests/probes -p test_repository_structure.py` valida a ferramenta com casos positivos e negativos. Probes de integração ficam em tests/probes, separados de tests/Integration (PHPUnit); npm test continua em tests/frontend. Smoke HTTP e navegador em scripts/smoke_http.py e scripts/smoke_browser.py. A remoção de ExampleTest unitário tautológico não remove cobertura de domínio; o teste Feature de rotas passou a ApplicationRoutesTest, mantendo as duas verificações reais.""")
append("docs/DESENVOLVIMENTO/FLUXO_GIT_CI_CD.md", """## Verificação estrutural e atualização do inventário

O job PHP também verifica nomenclatura de caminhos e namespaces e testa o verificador em Python. Os oito jobs atuais são php, frontend, docker, postgres-integrity, preview-sandbox-probe, pdfjs-probe, docx-probe e xlsx-probe. Ensaios em tests/probes e scripts/smoke_http.py / scripts/smoke_browser.py; a CI continua executando PHPUnit em tests/Integration quando explícito, testes de navegador, portabilidade, sandbox e backup/restauração em projetos descartáveis. Não é homologação de produto. A [CI histórica do develop 8be6fd8](https://github.com/caiotomaza/cianita/actions/runs/47822325442) foi aprovada; revalidar cada SHA.""")
append("docs/DESENVOLVIMENTO/CONTEXTO_E_CONTINUIDADE.md", """## Checkpoint — organização e nomenclatura

Baseline [8be6fd8](https://github.com/caiotomaza/cianita/commit/8be6fd8f2c93a18968908785bf69692e44c10421), PR #41 integrado após #42 e #43; [CI pós-merge](https://github.com/caiotomaza/cianita/actions/runs/47822325442) aprovada. Não há PRs abertos na consulta inicial. S0 e S1 concluídos quanto à integração; limpeza de refs/proteções administrativas permanece pendente. A reorganização atual preserva código e contratos de dados; o [mapa de estrutura](ESTRUTURA_DO_REPOSITORIO.md) registra caminhos e verificação. Não marcar a tarefa 00 ou qualquer feature operacional do roteiro como concluída por esta refatoração. Próxima ação do produto: tarefa 00, depois fundação/backup/integridade, conforme gates. """)
replace("CHANGELOG.md","### Alterado\n","### Alterado\n\n- Reorganiza serviços PHP por responsabilidade e candidatos experimentais por domínio, módulos de frontend por funcionalidade/composable, probes de integração em tests/probes e smoke tests com nomes técnicos; elimina colisão de capitalização em Windows e adiciona verificação estrutural automatizada. Mantém rotas, migrations, dados, configuração de runtime e cobertura funcional; não ativa PoCs.\n")
add("docs/DESENVOLVIMENTO/ESTRUTURA_DO_REPOSITORIO.md", """# Estrutura do repositório e convenções técnicas

**Decisão de organização:** refatoração interna da base Laravel/Vue, sem mudança de escopo, contrato de produto, persistência ou release. Baseline 8be6fd8 (273 arquivos). RP-05; [padrões de código](PADROES_DE_CODIGO.md), [AGENTS](../../AGENTS.md), [requisitos](../ESCOPO_E_REQUISITOS.md). Os nomes de pastas de documentação, migrations históricas e interfaces operacionais são preservados.

| Camada | Caminho e responsabilidade |
| --- | --- |
| Entrada HTTP | app/Http/Controllers, Middleware, routes/ |
| Persistência | app/Models, Policies, database/migrations; nome de migration aplicado é contrato |
| Operações de notas | app/Services/Notes: gravação, journal e candidato de migração |
| Recuperação | app/Services/Backup: manifesto e candidato de recuperação |
| Experimentação | app/Support/Experimental/Access, Documents, Knowledge, Search, Portability, Integrations; sinais operacionais isolados na raiz experimental |
| Suporte ativo | app/Support: políticas HTTP, referência, readiness e membros |
| Vue | resources/js/App.vue, app.ts, components/, composables/useTheme.ts, features/preferences, vaults, workspace; experimental/ isolado |
| Testes PHP | tests/Unit, Feature, Integration, Fixtures, Support; namespaces Tests correspondentes |
| Ensaios | tests/probes (PHP/Python/shell, sandboxes e fixtures), tests/browser (Chrome/CDP), tests/frontend (Node) |
| Operação de laboratório | scripts/smoke_http.py, scripts/smoke_browser.py, scripts/check_repository_structure.py |
| Runtime | Dockerfile, compose.yaml, docker/, config/, bootstrap/, public/, storage/ privado |
| Documentação | docs/README.md, HANDBOOK.md, RUNBOOK.md e áreas canônicas, incluindo DESIGN, MOBILE e PESQUISA |
| Integração | .github/workflows/ci.yml e template de PR; manifests/locks na raiz |

## Mapeamento e compatibilidade

| Antes | Depois |
| --- | --- |
| app/Services/NoteWriteService.php, JournalInspection.php, LegacyMigrationPlanner.php | app/Services/Notes/ |
| app/Services/BackupManifest.php, BackupRecoveryCandidate.php | app/Services/Backup/ |
| app/Support/Experimental/*.php | subpastas de domínio conforme classe; OperationalSignalsCandidate fica na raiz |
| resources/js/use-theme.ts | resources/js/composables/useTheme.ts |
| resources/js/theme-preference.ts | resources/js/features/preferences/theme-preference.ts |
| resources/js/vault-access.ts | resources/js/features/vaults/vault-access.ts |
| resources/js/workspace-ui.ts | resources/js/features/workspace/workspace-ui.ts |
| tests/integration/ (ensaios CLI) | tests/probes/ (mesma profundidade) |
| scripts/smoke_laboratorio.py | scripts/smoke_http.py |
| scripts/smoke_interface.py | scripts/smoke_browser.py |
| tests/Feature/ExampleTest.php | tests/Feature/ApplicationRoutesTest.php |
| tests/Unit/ExampleTest.php | removido: assertTrue(true), não verificava comportamento |

Nomes antigos dos scripts internos deixam de ser utilizados; CI, imports, referências atuais e documentação são atualizados conjuntamente. Links históricos fixados em commits continuam apontando à revisão original. Classes e funções de negócio mantêm nomes e comportamento; namespaces internos acompanham PSR-4. Não renomear rotas HTTP, comandos Artisan, configurações/env, tabela, coluna, volume, migration ou formato de dados nesta refatoração. Composer e npm locks permanecem iguais. Não mover código para src/ nem criar microsserviços; App.vue será extraído progressivamente durante entregas operacionais com testes de caracterização, não nesta mudança de caminhos. Reversão: revert do PR, sem rollback de schema.

## Verificação

`python3 scripts/check_repository_structure.py` e `python3 -m unittest discover -s tests/probes -p test_repository_structure.py`. O verificador identifica colisões de caminho independente de caixa e namespace PSR-4 incompatível com o diretório. CI existente conserva auditorias, PHP lint/Pint/PHPUnit, TypeScript/build, integração PostgreSQL, Docker, backup e leitores. Ver [qualidade](TESTES_E_QUALIDADE.md) e [fluxo](FLUXO_GIT_CI_CD.md). Resultados devem ser consultados no SHA/PR real; este documento não presume aprovação da CI nem homologação. Nenhum host real antes da alpha.
""")
add("scripts/check_repository_structure.py", r'''"""Check tracked source paths for case collisions and PSR-4 namespace placement."""
import re
import subprocess
from pathlib import Path, PurePosixPath


def case_collisions(paths):
    """Detect collisions in any path prefix, including directory names."""
    seen = {}
    conflicts = set()
    for path in paths:
        parts = PurePosixPath(path).parts
        for i in range(1, len(parts) + 1):
            prefix = "/".join(parts[:i])
            key = prefix.casefold()
            old = seen.setdefault(key, prefix)
            if old != prefix:
                conflicts.add(tuple(sorted((old, prefix))))
    return sorted(conflicts)


def expected_namespace(path):
    """Return the PSR-4 namespace for PHP classes in managed directories."""
    parts = PurePosixPath(path).parts
    if not path.endswith(".php"):
        return None
    if parts[0] == "app":
        return "\\".join(("App", *parts[1:-1]))
    if parts[0] == "tests" and (path == "tests/TestCase.php" or parts[1] in {
        "Unit", "Feature", "Integration", "Fixtures", "Support"
    }):
        return "\\".join(("Tests", *parts[1:-1]))
    return None


def namespace_issue(path, source):
    expected = expected_namespace(path)
    if expected is None:
        return None
    found = re.search(r"(?m)^namespace\s+([^;]+);", source)
    actual = found.group(1).strip() if found else None
    if actual != expected:
        return f"{path}: namespace {actual!r}; expected {expected!r}"
    return None


def main():
    root = Path(__file__).resolve().parents[1]
    raw = subprocess.check_output(["git", "ls-files", "-z"], cwd=root)
    paths = [p.decode("utf-8") for p in raw.split(b"\0") if p]
    issues = [f"case collision: {a} / {b}" for a, b in case_collisions(paths)]
    for path in paths:
        if expected_namespace(path) is not None:
            issue = namespace_issue(path, (root / path).read_text(encoding="utf-8"))
            if issue:
                issues.append(issue)
    if issues:
        print("\n".join(issues))
        return 1
    print(f"Repository structure verified: {len(paths)} tracked paths.")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
''')
add("tests/probes/test_repository_structure.py", r'''"""Regression tests for the repository layout verifier."""
import sys
import unittest
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[2] / "scripts"))
from check_repository_structure import case_collisions, expected_namespace, namespace_issue


class RepositoryStructureTest(unittest.TestCase):
    def test_detects_directory_collision_even_with_different_filenames(self):
        self.assertEqual(
            case_collisions(["tests/Integration/FeatureTest.php", "tests/integration/probe.py"]),
            [("tests/Integration", "tests/integration")],
        )

    def test_detects_file_collision(self):
        self.assertEqual(case_collisions(["docs/README.md", "docs/readme.md"]),
                         [("docs/README.md", "docs/readme.md")])

    def test_accepts_distinct_suites(self):
        self.assertEqual(case_collisions(["tests/Integration/FeatureTest.php",
                                          "tests/probes/probe.py"]), [])

    def test_checks_psr4_namespace(self):
        path = "app/Services/Notes/NoteWriteService.php"
        self.assertEqual(expected_namespace(path), r"App\Services\Notes")
        self.assertIsNone(namespace_issue(path, r"<?php" + "\n" + r"namespace App\Services\Notes;"))
        self.assertIsNotNone(namespace_issue(path, r"<?php" + "\n" + r"namespace App\Services;"))

    def test_cli_probe_does_not_require_namespace(self):
        self.assertIsNone(expected_namespace("tests/probes/backup_contract.php"))
        self.assertIsNone(namespace_issue("tests/probes/backup_contract.php", "<?php"))


if __name__ == "__main__":
    unittest.main()
''')
replace(".github/workflows/ci.yml","      - name: Validar manifesto e lockfile Composer","      - name: Validar estrutura e nomenclatura do repositório\n        run: |\n          python3 scripts/check_repository_structure.py\n          python3 -m unittest discover -s tests/probes -p test_repository_structure.py\n      - name: Validar manifesto e lockfile Composer")
# Write deterministic candidate in runner. Never include generator/temporary workflow.
for p in original:
    if p not in final:
        Path(p).unlink()
for p,text in final.items():
    dest = Path(p)
    dest.parent.mkdir(parents=True,exist_ok=True)
    dest.write_text(text,encoding="utf-8",newline="\n")
# Test with actual staged paths (on disposable checkout only).
subprocess.run(["git","add","-A","--",*sorted(set(original)|set(final))],check=True)
subprocess.run(["python3","scripts/check_repository_structure.py"],check=True)
subprocess.run(["python3","-m","unittest","discover","-s","tests/probes","-p","test_repository_structure.py"],check=True)
# Composer/Pint from the existing lock. No runtime or lock changes.
subprocess.run(["composer","install","--no-interaction","--prefer-dist","--no-progress","--no-scripts"],check=True)
changed_php = [p for p in final if p.endswith(".php") and (p not in original or final[p]!=content[p])]
subprocess.run(["vendor/bin/pint",*changed_php],check=True)
subprocess.run(["composer","dump-autoload","--optimize","--strict-psr","--no-scripts"],check=True)
# Verify exact retained locks.
for p in ["composer.lock","package-lock.json","composer.json","package.json","compose.yaml","Dockerfile","LICENSE"]:
    assert run("git","hash-object",p).decode().strip()==original[p][1], p
# Produce a manifest of actual blob IDs and only changed payloads; tracked public source only.
manifest=[]
for p in sorted(set(original)|set(final)):
    if p not in final:
        manifest.append({"path":p,"delete":True})
        continue
    data=Path(p).read_bytes()
    sha=run("git","hash-object",p).decode().strip()
    if p in original and sha==original[p][1]:
        continue
    mode=original.get(p,("100644",""))[0]
    if p not in original:
        old=next((x for x,y in moves.items() if y==p),None)
        if old:
            mode=original[old][0]
    known = any(v[1]==sha for v in original.values())
    item={"path":p,"mode":mode,"sha":sha,"size":len(data),"known":known}
    manifest.append(item)
    if not known:
        for i in range(0,len(data),3072):
            print("REORG_CHUNK "+base64.b64encode(p.encode()).decode()+" "+str(i//3072)+" "+base64.b64encode(data[i:i+3072]).decode())
print("REORG_MANIFEST "+base64.b64encode(json.dumps(manifest,ensure_ascii=False).encode()).decode())
print("REORG_SUMMARY "+json.dumps({"original":len(original),"final":len(final),"moves":len(moves),"changed_entries":len(manifest),"changed_php":len(changed_php)}))
