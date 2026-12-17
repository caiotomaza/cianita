# Estrutura do repositório e convenções técnicas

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

Os ensaios de DOCX/PDF/XLSX que não carregam Composer usam listas explícitas dos arquivos mínimos por domínio; o contexto de build do parser XLSX copia somente três classes e seus arquivos de entrada, preservando o sandbox sem acesso a credenciais, rede ou aplicação. A [primeira CI da refatoração](https://github.com/caiotomaza/cianita/actions/runs/47823993119) detectou referências dinâmicas ao diretório antigo; as listas foram corrigidas e os checks devem ser repetidos no novo SHA.

## Fundação visual

`resources/css/tokens.css` concentra tokens semânticos; `resources/css/app.css` aplica os tokens. `resources/js/components/AppButton.vue` compartilha o botão nativo; os demais componentes e composables permanecem nas áreas existentes. `docs/DESIGN/README.md` indexa o Design System; `tests/frontend/design-tokens.test.mjs`, `tests/frontend/workspace-ui.test.mjs` e `tests/browser/interface.mjs` exercitam a fundação. Não criar árvore paralela de componentes nem catálogo de estados fictícios.

Tarefa 04: `app/Services/Notes/LegacyMigrationService.php` publica baselines sob lock e `scripts/migrate_legacy.php` é bridge interno do guard exclusivo, não rota HTTP. O operador usa `scripts/backup.py`; testes PG em `tests/Feature/LegacyMigrationServiceTest.php` e provas operacionais em `tests/probes/backup_operational_probe.py`.

### Atualização da tarefa 05 — 11/12/2026

05: app/Services/Identity/AccountService.php centraliza identidade; app/Models/PersonalSpace.php, RequireActiveAccount, UserPolicy e FormRequests/Controllers de contas/transferência; telas em resources/views/admin e resources/views/vaults; navegação Vue existente; tests/Feature/AccountIdentityTest.php e probes atualizados. Migrations e backup schema versionados.

### Atualização da tarefa 06 — 11/12/2026

app/Services/Identity/GroupService.php centraliza transações e auditoria; KnowledgeGroup, KnowledgeGroupPolicy, GroupRequest, GroupController, resources/views/groups/index.blade.php e entrada Vue; GroupRecoveryContract valida novo schema. Testes Feature GroupOperationsTest, Integration GroupOwnershipPostgresTest, probes e browser. Não criar ACL paralela.

### Tarefa 07

FolderService e FolderNames em Services/Notes, FolderRequest/FolderController, Folder model e views/folders; TreeRecoveryContract em Services/Backup. LogicalTree permanece classe pura reutilizada, sem autoridade de ACL. Testes FolderOperationsTest, FolderTreePostgresTest, LogicalTreeTest, BackupRecoveryCandidateTest, browser e probes.

### ACL granular (08)

Services/Identity/AccessResolver e GrantService, migration acl_grants, AclRecoveryContract, testes GranularAccessTest e GranularRevocationPostgresTest. Reutiliza AclCandidate puro; nenhum motor paralelo. Workspace e FolderService consomem projeções autorizadas.
