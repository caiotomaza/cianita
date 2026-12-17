# Estratégia de testes, qualidade e evidências

> **Regra vigente desde a R41.** Siga o [fluxo local](../../LEIA-ME-LOCAL.md) na pasta original e exclusivamente na stack `cianita`. Procedimentos anteriores de cópia, stacks paralelas e empacotamento são históricos. ZIP e hash externo somente sob solicitação explícita.

[R41 · Atualização, isolamento dos testes e recuperação](../R41.md)

**r37:** [perfil e pesquisa](../DESIGN/PERFIL_E_PESQUISA_R37.md). `tests/frontend/space-profile.test.mjs` exercita contratos e handlers extraídos com DOM controlado; `tests/probes/space_layout_r11.py` substitui geometria r18 por centro/50%; `tests/browser/space-profile-r37.py` exige laboratório autenticado e Chrome/Chromium real. Resultados e limites na [entrega](ENTREGA_LOCAL_R37.md).

**r36:** [login e sessão](../DESIGN/LOGIN_R36.md). Exercitar expiração absoluta, inatividade, cookie e revogação em PostgreSQL real; testes de interface verificam checkbox, dois SVGs e rodapé responsivo. Evidência atual na [entrega](ENTREGA_LOCAL_R36.md).

**r35:** testes `workspace-session.test.mjs` para publicação de árvore, preferência e ACL projetada; `NoteProtectionTest` para autoria e negação real (execução pendente). Teste E2E de rolagem/retomada e atualização concorrente obrigatório para homologar. [Contrato](../DESIGN/RETOMADA_WORKSPACE_R35.md).

**r34:** `tests/frontend/import-queue.test.mjs` cobre percentual acumulado (282 entradas sintéticas), ZIP, lotes sucessivos e callbacks obsoletos. `python -B tests/probes/import_progress_r34.py` valida geometria com CSS real e DOM sintético. [Entrega](ENTREGA_LOCAL_R34.md). E2E Vue/HTTP continua pendente.

**r33:** regressões em `tests/frontend/import-queue.test.mjs`, `import-transport.test.mjs` e ensaio sintético `python -B tests/probes/import_feedback_r33.py <diretório>`. Gate integrado: build, navegador/HTTP, sessão, ACL e escrita concorrente real. [Entrega](ENTREGA_LOCAL_R33.md).

**r32:** [DS-CTRL-32-T01–T04](../DESIGN/CONTORNO_LISTA_GRADE_R32.md). Executar `python -B tests/probes/space_toggle_r32.py <saída> <chromium>` para ensaio de CSS/SVG com DOM sintético; não substitui build e E2E. [Resultados](ENTREGA_LOCAL_R32.md).
**r31:** [NAV31-T01–T05](../DESIGN/BARRA_DE_ENDERECO_R31.md); testes Node de resolução, temporizador e transporte controlado não substituem navegador/HTTP real. [Resultados](ENTREGA_LOCAL_R31.md).

**r30:** TS2367 expôs lacuna dos testes de fonte. Regressão estrutural aprovada; `npm run build` com `vue-tsc --noEmit` continua obrigatório. [Evidências](ENTREGA_LOCAL_R30.md).

**r29:** executar `python -B scripts/validate_local.py --full` com dados sintéticos isolados na stack cianita, sem .env, estado de instalação ou conteúdo privado, dependências instaladas por lockfile. Tarefas `.vscode/tasks.json`; em Windows probes POSIX exigem Linux/WSL isolado. O gate falha quando faltar evidência. `backup_schema.py` é diagnóstico, não backup. Os testes históricos core-v7 não substituem o teste obrigatório do schema atual, que falha. [Resultados](ENTREGA_LOCAL_R29.md).

**Validação r28:** [auditoria da r26](AUDITORIA_INTEGRADA_R28.md) e matriz RPD-T01–T15 nas [regras permanentes](../REGRAS_PERMANENTES_DE_DESENVOLVIMENTO.md). Testes isolados não substituem build, Laravel, HTTP, PostgreSQL, Redis e recuperação. Gate local prevalece sobre históricos de CI.

## Implementado

- PHPUnit em `tests/Feature` e `tests/Unit`, com regras de domínio e experimentais; npm test executa testes unitários TypeScript pelo Node 22.
- `VaultAndNoteTest` testa sessão obrigatória, criação de cofre/nota, isolamento entre usuários, leitor sem escrita, editor compartilhado, versão `409`, soft delete e resposta privada `no-store`.
- CI roda lint PHP, testes SQLite, `vue-tsc`/build Vite e smoke test Docker com PostgreSQL. O job Docker também executa `scripts/smoke_http.py` com contas artificiais, login real/CSRF, CRUD, isolamento, HTTP 409, checagem de bindings e persistência após restart; confirmar o resultado no SHA exato.
- A correção experimental acrescenta NoteConsistencyTest com falhas injetadas, hashes e reconciliador, mais um job PostgreSQL 17 na CI, sujeito a verificação no SHA. O job executa harness SIGKILL real e isolado em PostgreSQL; [CI pós-merge #13](https://github.com/caiotomaza/cianita/actions/runs/43769686204) aprovada. **Ainda não há** simulação de falha elétrica/fsync/disco cheio, restauração em host limpo, suíte E2E de navegador ou análise estática abrangente.

## Estratégia futura por camadas

| Camada | Exemplos | Quando obrigar |
| --- | --- | --- |
| Unitária | Normalização de caminhos, regras puras, manifestos, escopos | Todo PR relevante |
| Feature HTTP | Input, auth, policies, versões e erros | Todo endpoint |
| Integração | PostgreSQL, arquivos em disco, workers, exportação | Alterações de persistência |
| E2E | Login → cofre → nota → permissão → exportação | MVP |
| Segurança | IDOR, CSRF, XSS, SSRF, ZIP traversal, tokens | Antes de exposição |
| Resiliência | Kill/crash, disco cheio, falha commit, conflito | Antes de dados importantes |
| Recuperação | Restore em host novo e checagem de hashes | Antes de release |
| Carga | Pesquisa, tamanho e volume de notas/anexos | Após fluxo estável |

## Matriz de casos de aceite

- **Isolamento:** A não lê nota de B mesmo que altere IDs de URL; testar em todas as APIs novas.
- **Papéis:** leitor não escreve; editor não eleva papéis; último proprietário protegido.
- **Concorrência:** cliente stale recebe `409`; rascunho preservado no navegador.
- **Integridade:** crash entre escrita Markdown e commit DB, temporário órfão, falta de espaço e restore parcial.
- **Import/export:** preservação de links, estrutura, Unicode, frontmatter e anexos; arquivos maliciosos rejeitados.
- **Integrações:** HMAC errado, replay, outro cofre, escopo incorreto, evento duplicado ou fora de ordem.
- **Backup:** recuperar snapshot pareado, chaves corretas, permissões e hashes.

**Esses casos não estão todos implementados.** Somente marcar concluído com testes reais executados e vinculados à issue.

## Execução local existente

```bash
composer validate --strict --no-check-publish
composer install --no-interaction --prefer-dist
composer audit --locked
vendor/bin/pint --test
npm ci
npm audit --audit-level=high
npm run typecheck
npm run build
php artisan test
```

O `phpunit.xml` usa SQLite em memória; não substituir por ele a validação de migrations e HTTP contra PostgreSQL real no Compose. O `composer.lock` e o `package-lock.json` devem permanecer versionados. Em uma instalação limpa, usar `composer install` e `npm ci` (nunca resolver versões silenciosamente). Ver [atualização de dependências](../INFRAESTRUTURA/ATUALIZACAO_DE_DEPENDENCIAS.md). Ver [laboratório Docker](../INFRAESTRUTURA/IMPLANTACAO_E_AMBIENTES.md) para testes em contêiner.

## Ambientes e registro de execução

Até publicar a primeira alpha, executar apenas em CI, contêineres/VMs descartáveis, projetos/volumes separados e fixtures sintéticas. Nunca testar em máquina pessoal, NAS ou host físico de destino nesta etapa; restore independente pode usar segundo runner/VM. Testes físicos, energia, capacidade e RPO/RTO do destino ficam pós-release, não presumidos. Em cada regra alterada, unitários reais e integração/E2E conforme risco; N/A justificado para docs/config sem regra testável. Não ignorar falha de auditoria preexistente.

Para execuções relevantes usar ID YYYY-MM-DD_HH-MM-SS__acao__alvo compartilhado entre .artifacts/logs/ID.log, .artifacts/relatorios/ID.relatorio.md e .artifacts/evidencias/ID.evidencias.json (fora de Git); backups protegidos em .artifacts/backups/. CI pode usar artefatos protegidos e run/job real. Registrar fuso, ambiente, SHA, comandos, exit codes, resultados e limitações sem conteúdo privado; não fabricar arquivos ausentes. Ver [AGENTS](../../AGENTS.md) e [continuidade](CONTEXTO_E_CONTINUIDADE.md).

## Evidências e gates

Guardar logs **saneados**, resultados de CI e testes de recovery por commit/tag. Nunca anexar notas, cookies, senhas ou tokens a bugs públicos. Falhas críticas de autorização, integridade e restore bloqueiam promoção à `main` mesmo se build e testes comuns passarem.

## Prova de conceito de inventário da issue #4

`tests/Unit/BackupManifestTest.php` testa a classe pura sem Laravel, DB ou disco: determinismo, objetos desconhecidos e vazios, caminhos hostis, duplicação/colisões, campos inválidos, dump ausente/vazio, versão/estado, divergências de tamanho/hash, entrada extra/ausente e erros sem nomes privados. A CI acrescenta execução unitária explícita no job postgres-integrity (separada da integração existente); não substitui o gate php nem sua auditoria de dependências. Ver [contrato candidato e limitações](../INFRAESTRUTURA/BACKUP_E_RESTAURACAO.md). Lock concorrente, falha de cópia/destino, dump inválido real, restore em volumes novos e falhas de armazenamento ainda não implementados/testados. Não declarar backup funcional.

## PoC de classificação de legado (tarefa 02)

`tests/Unit/LegacyMigrationPlannerTest.php` testa classificação em memória, versão lógica/arquivamento, hashes de corpus sintético (Unicode, CRLF, vazio e bytes arbitrários), reexecução determinística, referências inválidas, journal pendente, escopo e relatório restrito. Step Unit explícito no job postgres-integrity, independente dos testes de integração; não substitui a auditoria Composer nem prova cópia de bytes. Não há migrador, dry-run operacional, lock, validação de snapshot real, cópia ou publicação. Testes PostgreSQL/FS reais de migração, concorrência, falha entre fases, restore anterior e edição pós-migração permanecem pendentes. Ver [ADR 0002](../DECISOES/0002-consistencia-de-notas.md).

## PoC de durabilidade e classificação do journal

`tests/Unit/JournalInspectionTest.php` valida escopo, sequência de versões, estados, hash declarado/observado, referência anterior, reexecução e caminhos UUID sem I/O. `tests/Integration/JournalPublicationProbeTest.php` executa em Linux com diretório temporário sintético: sincroniza arquivo e diretório, publica por hardlink sem sobrescrever e simula ENOSPC via /dev/full (não enche volume real). A CI executa a suíte unitária e a prova de filesystem separadamente dos testes PostgreSQL; não substitui gates existentes. Não comprova perda de energia, fsync de diretórios recém-criados, comportamento de NAS, commit físico ou resolução de PREPARED sem objeto. Ver [ADR 0002](../DECISOES/0002-consistencia-de-notas.md).

## Identidade e autorização (tarefa 04)

`tests/Unit/VaultMembershipTest.php` verifica a lista de papéis reconhecidos por operação; `VaultAndNoteTest` verifica listagem, leitura/escrita negada para papel desconhecido, revalidação de concessão em novas requisições e titularidade independente do pivot. O smoke HTTP do Compose usa cookies/CSRF reais e dados sintéticos: replay de sessão pré-login, logout sem/com CSRF, replay de sessão encerrada, mensagens de credenciais inválidas equivalentes e HTTP 429. Não confundir igualdade da mensagem com resistência temporal à enumeração, nem smoke HTTP com E2E de navegador. Não testa conta desativada, papel administrativo de instância ou reset (não implementados). Ver [ADR 0004](../DECISOES/0004-identidade-e-espacos.md).

## Grupos e convites (tarefa 05)

`tests/Unit/GroupGovernanceTest.php` exercita regras candidatas puras: estados terminais, expiração inclusiva, destinatário/escopo, snapshot inválido, conta/vínculo inativo, último proprietário, saída/transferência e ausência de concessão por papel de grupo. `VaultAndNoteTest` amplia a regressão HTTP de papéis inválidos no pivot (manager/member) em PostgreSQL. Não há grupo real, transação concorrente, convite persistido, espaço ou UI; T01/T02 não foram integralmente executados. Ver [ADR 0004](../DECISOES/0004-identidade-e-espacos.md).

## Árvore lógica (tarefa 06)

`tests/Unit/LogicalTreeTest.php` verifica normalização NFC, caracteres/segmentos rejeitados, colisão por case fold na raiz e entre irmãos, ciclos, ancestrais ausentes, limites, vínculo de nota e comparação de mapas de audiência fornecidos. Executa como Unit separado também no job postgres-integrity; não é integração de árvore no PostgreSQL. Sem migration, corrida de nomes/moves, UI ou roundtrip T06; testes HTTP e hashes existentes são regressões do núcleo, não prova de operação de pasta. Ver [ADR 0005](../DECISOES/0005-caminhos-logicos.md).

## ACL (tarefa 07)

`NoteReferenceTest` cobre UUID canônico/malformado; `AclCandidateTest` testa matriz P/A/E/L/I (I sem concessão), grants diretos/herdados/grupo, escopo, invalidez, união sem poderes administrativos implícitos, revogação no snapshot e audiência. São Unit, não autorização operacional de pasta. `VaultAndNoteTest` amplia regressões HTTP existentes no PostgreSQL: UUID existente/ausente/malformado, outro cofre, leitor, revogação, arquivamento/restauração e hash. Sem ACL persistida, corrida revogação/journal/job, migração de grants, breadcrumbs ou moves; T01/T02 parciais. Ver [ADR 0006](../DECISOES/0006-acl-cofres-pastas.md).

## Compartilhamentos (tarefa 08)

Unit PHP em VaultMembershipTest descreve acesso efetivo e rejeita papéis inválidos; VaultAndNoteTest testa listagem real de próprio/compartilhado, origem, papel, downgrade, revogação e ausência de membro privado em PostgreSQL. Unit frontend em tests/frontend/vault-access.test.mjs usa Node 22 nativo e TypeScript strip-types; sem dependência adicional nem modificação de lock. npm test testa agrupamento, estados, edição e perda de seleção. Não é E2E Vue, não comprova revogação em outra sessão, grants de pasta, autocomplete ou auditoria. Build/typecheck e smoke existentes continuam obrigatórios.

## Verificação adicional da issue #3

A suíte de integração cobre versões imutáveis, 409, cofre incorreto, 503 quando arquivo/hash falham, interrupção antes/depois de escrita e commit, repetição da reconciliação e arquivamento/restore. Exigir resultado do job PostgreSQL 17 no **commit exato**, além da suíte SQLite e lint/Pint. A segunda camada inicia processos PHP independentes: envia SIGKILL em checkpoints e disputa a edição entre dois escritores com conexões PostgreSQL separadas, exigindo uma vitória e um 409. As guardas restringem execução à CI e ao banco descartável. Mesmo SIGKILL não prova falha física, persistência pós-energia ou restauração independente. Esses riscos permanecem bloqueadores de homologação.

### Validação documental

Conferir links Markdown relativos (inclusive caminhos com maiúsculas/minúsculas) contra a árvore Git candidata, IDs canônicos sem duplicatas/renumeração e CX provisórios, entradas de changelog e ausência de segredos/dados privados. Registrar escopo e limites (por exemplo, âncoras/URLs externas não verificadas), comandos e resultados. Docs/config sem regra de código testável têm unitário N/A justificado; não criar teste trivial. Ver [matriz ERS](../BASELINE_ERS_001.md).

## Interface (tarefa 09)

workspace-ui.test.mjs verifica temas e storage por conta, seleção de metadados, abas, filtro, breadcrumb, data PT-BR e erros neutros. VaultAndNoteTest cobre identificação da conta em resposta e página privada sem cache, e validação PT-BR. O ensaio scripts/smoke_browser.py usa Chrome/Chromium real no runner descartável, Node CDP e fixtures sintéticas, com requisições HTTP externas da página bloqueadas. Verifica temas e sistema, novo login, separação de contas, abas/filtro, foco por teclado, pares de contraste 4,5:1 e viewport 390/320. Não é auditoria WCAG completa, teste de todos os componentes/zoom, teste de ACL concorrente, revogação entre sessões ou bloqueio de rede de todo o host. Verificar execução no SHA exato; sem dependência npm nova. A opção --no-sandbox é restrita a navegador de CI descartável com dados fictícios.

O smoke HTTP termina comprovando 429 no login (throttle:5,1). O job aguarda a expiração natural dessa janela antes do navegador, que compartilha o IP do runner. Não limpar cache, alterar o limite ou permitir falha do ensaio; diagnóstico de falha registra apenas estado da página e status HTTP, sem credenciais/conteúdo.

## Tarefa 10 — testes da PoC (não E2E)

MarkdownPreviewCandidateTest (Unit PHP) verifica estruturas GFM, Unicode/CRLF e fonte inalterada, corpus hostil, destinos inertes, classificação conservadora e rejeição de fonte inválida. draft-candidate.test.mjs (Unit Node 22) verifica confirmação exata, 409, comparação/rebase manual, versão igual, 503/rede, respostas atrasadas, escopo, revogação, leitor, descarte, preservação em resposta inválida e correção após 422. Ambos entram nos comandos existentes de CI; resultado depende do SHA exato. Não testam integração da UI, navegador, CSP, lixeira, armazenamento real ou ACL concorrente. T03/T08 e CX-RNF-02/05 continuam parciais. Exigir os cenários da [nota do editor](../ARQUITETURA/EDITOR_E_INTEROPERABILIDADE.md) antes da ativação.

A regressão `VaultAndNoteTest::test_markdown_http_preserves_exact_source_and_prior_revision` exercita middleware, controller, serviço, armazenamento de teste e API: Unicode composto/decomposto, espaços, CRLF, corpo apenas com whitespace, corpo vazio, título normalizado e título inválido. Executada pelas suítes Feature existentes, inclusive filtro PostgreSQL da CI. Teste unitário adicional N/A para a configuração nativa do middleware; a PoC mantém testes Unit próprios. Não equivale a roundtrip no navegador ou restore real.

## Tarefa 11 — ensaios de análise e grafo

MarkdownMetadataCandidateTest (Unit PHP): estrutura de propriedades, tags/aliases, links, Unicode/CRLF, hash, código/escapes, HTML, limites e construções YAML não suportadas. ReferenceGraphCandidateTest (Unit PHP): resolução/collision NFC/case fold, aliases, ausência, ambiguidade sem IDs, filtro de backlinks, dados privados invisíveis, versão/hash, escopo, arquivamento, prévia de rename/move, leitores e colisões visíveis. Testes puros integram a suíte Unit existente; verificar SHA e resultados. Não são Feature/integração de ACL, índice PostgreSQL, concorrência, roundtrip de filesystem ou E2E. Sem novos endpoints/schema/JS; os gates operacionais continuam pendentes. Ver [editor](../ARQUITETURA/EDITOR_E_INTEROPERABILIDADE.md).

## Tarefa 12 — PoCs de acervo

UploadCandidateTest: bytes sintéticos UTF-8/CRLF, SHA-256, extensão, MIME real fileinfo, cabeçalhos PDF/PNG, truncamento, dimensões, nomes e cotas/reservas incluindo overflow. OoxmlInventoryCandidateTest: inventário sintético (não ZIP real), partes mínimas, macro, symlink, criptografia, nomes, duplicatas, profundidade, razão e expansão. OriginalPublicationCandidateTest: transições, scanner indisponível, política explícita, hash/tamanho e flags de autorização/reserva/commit. PrivateRangeCandidateTest: Range único, limites, sufixo, overflow, sintaxe e múltiplos recusados. Unit PHP puro; não são Feature/PG, testes de scanner, validação de ZIP/XML/PDF completo, filesystem/crash de documentos ou E2E. Nenhum frontend novo. Gates operacionais descritos na [ADR 0007](../DECISOES/0007-originais-privados.md); T05 não homologado.

## Tarefa 13 — previews e sandbox
PreviewJobCandidateTest e PreviewStagingCandidateTest: chave, versão/hash, autorização fornecida, retry, lease, estados, limites e inventário de limpeza. Ensaio Docker real tests/probes/preview_sandbox_probe.py em CI descartável, não é teste de conversor nem PG/Redis de preview; T02/T05 continuam pendentes. Ver [ADR 0008](../DECISOES/0008-previews-isolados.md).

## Tarefa 14 — ensaio PDF
pdf-viewer-candidate.test.mjs: escopo/flags, tickets obsoletos, páginas, zoom/pixels, Range, busca literal, falta de texto/OCR e erros/ações. pdfjs_probe.py gera corpus sintético e valida digest da distribuição; pdfjs-probe.mjs e pdfjs-lab-client.mjs exercitam Chrome real com PDF.js em origem efêmera e CSP, sem endpoint do app. Sem Feature de acervo, Range HTTP autorizado, revogação real, auditoria de acessibilidade, corpus integral ou execução offline do app. Ver [ADR 0008](../DECISOES/0008-previews-isolados.md).

## Tarefa 15 — leitor DOCX
DocxPackageCandidateTest usa ZIP/XML sintético real com casos positivos, macro, XXE, DDE, links, partes desconhecidas, limites e hash; DocxConversionCandidateTest cobre argv, hash, chave, falha e reautorização candidata. docx_probe.py executa corpus sintético, conversão Docker e verificação amostral Poppler/PDF.js; timeout com processo sintético. Sem integração de acervo, scanner, fila/ACL/Range real, corpus amplo ou auditoria a11y. Ver [ADR 0008](../DECISOES/0008-previews-isolados.md).

## Tarefa 16 — XLSX
XlsxPackageCandidateTest e XlsxGridCandidateTest: ZIP/XML real sintético, cache/ausência, tipos, datas, texto, ocultas, conteúdo hostil, limites e autorização candidata por página. xlsx-grid-candidate.test.mjs: texto literal, tipos, serial e rótulos. xlsx_probe.py executa parser em contêiner isolado por fixture; xlsx-probe.mjs testa grade real em Chrome com viewport 390px, teclado, zoom, abas, revogação sintética e ausência de requisições externas observadas. Sem E2E operacional de ACL/HTTP/PG/Redis, teste real de timeout do parser ou auditoria a11y integral. Ver [ADR 0008](../DECISOES/0008-previews-isolados.md).

## Tarefa 17 — busca
SearchTextCandidateTest e SearchProjectionCandidateTest: regras unitárias de normalização, entrada, escopo, snippet, versão/hash e metadados. search-candidate.test.mjs: tickets e respostas obsoletas. SearchPostgresCandidateTest: integração PostgreSQL 17 com schema real, fixtures, filesystem de teste, ranking, acentos, escopo, contagem, sugestões, revogação direta, archive/restore/rebuild, índices e EXPLAIN; mediana e máximo de 10 consultas no corpus sintético sem metas inventadas. SearchCommittedRevocationTest valida retirada confirmada em conexão escritora e nova consulta em conexão leitora READ COMMITTED, sem atualizar índice. Sem HTTP/E2E de busca, grupos/pastas, Redis ou restore integral. Ver [ADR 0009](../DECISOES/0009-busca-autorizada.md).

## Tarefa 18 — portabilidade
PortableVaultCandidateTest e PortableExportCandidateTest são Unit de regras; PortableZipCandidateTest é Integration com ZIP/FS real sintético. portability_probe.py verifica ZIP com biblioteca Python independente, reempacota e revalida em PHP. Não são E2E da aplicação, PG/Redis de lote, scanner ou restore. T02/T05/T06 parciais. Ver [ADR 0010](../DECISOES/0010-portabilidade-cofres.md).

## Tarefa 19 — hardening local
Unit LocalHttpPolicyTest, ReadinessTest, SecondFactorCandidateTest e OperationalSignalsCandidateTest; Feature LocalSecurityHeadersTest. operation_probe.sh usa runner descartável, para/reinicia Redis e PostgreSQL sem remover volumes, verifica readiness 0/1, privilégio/portas e segunda instância efêmera apenas em rede interna. Smoke HTTP/CSRF/brute force e navegador existentes continuam gates. Proxy TLS de produção, 2FA concorrente/recuperação HTTP, alertas e auditoria operacional ainda não testáveis; T09 parcial. Ver [ADR 0011](../DECISOES/0011-hardening-operacional.md).

Ensaio local adicional: cookies/headers HTTP reais, negação de Host não-loopback e spoof de protocolo, perda de acesso ao diretório privado efêmero e TLS direto em segundo contêiner Caddy com CA local verificada pelo cliente; sem proxy confiável, abertura de porta ou instalação de CA no host. Não homologa TLS remoto.

## Tarefa 20 — recuperação
BackupRecoveryCandidateTest cobre manifesto v2, legado/histórico/opaco, ACL inválida, corrupção, incompletude, retenção e reconstrução. backup_probe.py usa PostgreSQL, Redis e filesystem reais em três projetos descartáveis: captura offline, corrupção/falta de dump, rollback de restore parcial, migration Laravel falha, hashes/ACL/login/revogação e escrita após restore. Resultado depende do job Docker no SHA exato; sem testes de versão histórica/host físico/backup off-host. [ADR 0012](../DECISOES/0012-backup-pareado-laboratorio.md).

## Tarefa 21 — gate documental e integrado
`HomologationMatrixTest` verifica a cobertura e prioridade dos RF/RNF/CX/T/D e rejeita promoção indevida da matriz bloqueada; não mede cobertura funcional. O backup_probe amplia o smoke HTTP com UUID cruzado, editor, downgrade a viewer e revogação após restore mantendo sessão, em fixture exclusiva. `homologation_probe.py` coleta amostra de /up, CPU/RAM, espaço e contagens reais; não é teste de carga. PostgreSQL do job de integridade alinhado ao digest do Compose. T01–T09 permanecem parciais. [Relatório](HOMOLOGACAO_ALPHA.md).

## Tarefa 22 — busca documental P2
DocumentTextCandidateTest verifica texto/no_text, autorização, hash/versão, controles e limites, snippet e XLSX visível. DocumentIndexLabTest usa PostgreSQL real e duas conexões para revogação após commit, filtro/total/snippet, rejeição de stale e rebuild com rollback e escopo. Probes de leitores alimentam bridge de texto sintético; Redis descartável comprova saturação de reservas concorrentes. Não confundir com worker/fila e fluxo integrado de acervo. [ADR 0009](../DECISOES/0009-busca-autorizada.md).

## Tarefa 23 — navegação opcional
NavigationCandidateTest e navigation-candidate.test.mjs: isolamento, arestas deduplicadas, outline, favoritos, limites e estado. NavigationPostgresLabTest: ACL direta atual, outra conexão READ COMMITTED, hashes e nova leitura após revogação; grupo/pasta e preferências apenas fixtures. navigation-probe.mjs: Chrome real, corpus 64 nós, teclado/foco, texto literal, revogação simulada. Não é homologação de UI ativa ou ACL granular. [ADR 0005](../DECISOES/0005-caminhos-logicos.md).

## Tarefa 24 — automação experimental

ApiTokenCandidateTest e WebhookCandidateTest (Unit PHP) cobrem escopos, ACL atual fornecida, conta/cofre/pasta cruzados, validade/revogação, assinatura, janela, alteração de bytes, destinos inválidos/IPs mistos, duplicação e backoff. VaultAndNoteTest acrescenta ensaio com Policy real e vínculo reavaliado após downgrade/revogação, em SQLite e job PostgreSQL existente. Sem HTTP externo, Redis de dedup/rate limit, outbox concorrente, egress efetivo ou workflow n8n em execução; estes continuam critérios da #7, não homologados. [ADR 0003](../DECISOES/0003-api-e-eventos.md).

## Verificação estrutural

`python3 scripts/check_repository_structure.py` valida caminhos Git sem colisões por capitalização e namespaces PHP PSR-4 nas camadas da aplicação e suites PHP. `python3 -m unittest discover -s tests/probes -p test_repository_structure.py` valida a ferramenta com casos positivos e negativos. Probes de integração ficam em tests/probes, separados de tests/Integration (PHPUnit); npm test continua em tests/frontend. Smoke HTTP e navegador em scripts/smoke_http.py e scripts/smoke_browser.py. A remoção de ExampleTest unitário tautológico não remove cobertura de domínio; o teste Feature de rotas passou a ApplicationRoutesTest, mantendo as duas verificações reais.

## Gate documental atualizado (tarefa 00)

A [matriz](../MATRIZ_HOMOLOGACAO_ERS.md) e HomologationMatrix preservam 97 IDs, aceitam estado de direção DECIDIDA/PARCIAL sem inferir implementação e verificam 12 RP/MOB com seis gates WEB bloqueados e seis MOBILE planejados. [ADR 0013](../DECISOES/0013-baseline-e-politica-alpha.md) separa T01–T09/P0/P1 de laboratório do gate físico; restore independente obrigatório, resultados no mesmo runner parciais. Validação no SHA exato, sem testes em máquina do operador.

## Fundação do Design System (00A)

Os testes de tokens e estado do workspace, o ensaio real de interface em navegador, as capturas sintéticas e as métricas de referência seguem [TESTES_VISUAIS](../DESIGN/TESTES_VISUAIS.md). O reflow por viewport e a ampliação tipográfica de 200% são evidências distintas de zoom real do navegador. Não substituem avaliação com tecnologias assistivas nem testes físicos ou jornadas futuras. Confirmar aprovação no SHA do PR e pós-merge antes de avançar; sem promoção automática dos requisitos.

## Bootstrap — tarefa 01

Job PHP: `composer validate --strict`, `composer check-platform-reqs --lock`, `python3 -m unittest discover -s tests/probes -p test_bootstrap.py`, instalação auditada, `composer check-platform-reqs`, Pint/PHPUnit incluindo `BootstrapStateTest`. O teste de processo usa Docker simulado para falhas e preservação do arquivo, com execução real de `composer setup`. Job Docker: `CIANITA_BOOTSTRAP_LAB=1 python3 tests/probes/bootstrap_compose_probe.py context` verifica sentinelas com Git e contexto real BuildKit antes do build; `init/check`, `cianita:bootstrap --initial` e migration explícita; após smoke, fase `existing` compara estado PostgreSQL, storage e configuração sintéticos, testa recusa de instalação e recuperação sem `.env`. Só executar em runner efêmero; não em NAS. Nenhum resultado de CI presumido: conferir SHA e logs. Suites `tests/Integration`, `tests/probes` e demais gates permanecem. Não comprova backup/restore de produção nem crash físico.

## Backup operacional — tarefa 02

Unitários Python `python3 -m unittest discover -s tests/probes -p test_backup_format.py`: HMAC, chave divergente, inventário, diretórios vazios, caminhos/links, publicação exclusiva e seleção de registro de schema futuro. Preservar unitários PHP v1/v2 e probe histórico. Jobs `backup-capture` e `backup-restore` são concorrentes em runners GitHub distintos: destinatário efêmero publica somente certificado público, origem transfere snapshot e contexto sintético cifrados separadamente por CMS AES-256-GCM; API autenticada do mesmo run e SHA-256 do ZIP, chave privada permanece no runner B. Conferir boot ID/runner distintos, commit e evidências de cada job. Falhas: pg_dump real com opção inválida injetada só no teste, RLIMIT_FSIZE, symlink, schema/journal desconhecidos, escrita CLI/worker durante lock, reexecução, checksum, assinatura, APP_KEY, dump inválido e tar falho após commit PG com marker persistente. Restore real testa login/ACL, sessão antiga, legado, histórico e perda no ponto (não incluir alteração posterior). Rerun de intercâmbio exige ambos os jobs da mesma tentativa; não baixar backups reais como artefatos. Evidências só após CI do SHA exato, não afirmar independência se teste falhar. Dez jobs passam a compor CI integral; #9 permanece.

## Journal operacional — tarefa 03

NoteConsistencyTest: replay idempotente, mudança de payload, ator, revogação de PREPARED, aborto repetido, criação invisível, corrupção de histórico, pontos de falha e versões. Harness `crash_notes_process.php`: SIGKILL em fases reais PG/FS, dois editores, revoke/regrant entre prepare/publicação, segunda conexão com lock_timeout durante publicação, FKs cruzadas e unicidade/estado/versão rejeitados por SQLSTATE real. `JournalPublicationProbeTest` usa a implementação real de write/fsync com `/dev/full`; não enche disco do runner. CI PostgreSQL e testes de contrato de recuperação v3, backup-capture/backup-restore em runners distintos incluem autoria e criação abortada. Não confundir rollback da transação/commit incerto observado com garantia de energia. Testes SQLite não validam triggers/FKs PostgreSQL. Conferir o SHA e logs; CI mantém dez jobs.

No harness FTS, `migrate:fresh` não remove funções PostgreSQL independentes; limpeza explícita das duas funções de teste só no banco sintético `cianita_test`, CI e flag de laboratório. Não se altera o protocolo de migration em runtime. Fixtures de serviço passam ator explícito, sem fabricar identidade no serviço.

O harness SIGKILL exige código de saída zero **e** linha final APROVADO. Foi identificado no run 48844263304 que o handler global Laravel podia registrar invariante falha e retornar zero; não utilizar esse resultado como aprovação do crash. Hook de setup corrigido; execução 48844418637 confirmou linha final e os cenários. Catch explícito falha com código 1 sem SQL e o workflow exige marcador de conclusão. Validar novamente no SHA integrado.

Em restore esperado como sucesso, o probe também emite fase e mensagem redigida se o CLI retornar bloqueio; não suprimir diagnóstico do gate.

## Pré-verificação operacional de legado

`LegacyMigrationPlannerTest` cobre resumo redigido de ativos, arquivados, versões altas, tombstone, revisão já registrada, limite e ambiguidade. `backup_operational_probe.py capture` exercita o dry-run real após captura autenticada, repetição determinística, comparação de estado e rejeição após escrita posterior. Verificar resultados no SHA da PR; não cobre publicação, crash/ENOSPC do migrador ou restore posterior à migração. Testes de backup/restore existentes permanecem.

### Migração supervisionada de legado (tarefa 04)

`LegacyMigrationServiceTest` executa em PG e filesystem sintético: baseline arquivada versão alta, Unicode/CRLF, metadados/original, reexecução, falha entre cópia e commit, versão zero, revogação, lock concorrente e hash divergente. Probe operacional: restauração independente vinculada ao comprovante, dry-run, aplicação sem comprovante/ID errado rejeitada, ENOSPC real em tmpfs limitado, falha após cópia real e rollback, marcador bloqueia runtime, retomada e edição HTTP autorizada. Terceiro runner recebe snapshot pós-migração cifrado e testa restauração e ACL. A CI passa a 11 jobs; #9 deve considerar novo check. Nenhum resultado presumido. Queda de energia física continua fora do laboratório.

## Evidência intermediária — identidade (05)

CI 48865335692, head 581a02889232bc6a77cd2554fe477003e7526bfb, merge de teste a5571f23d90452dae6c4427d6783c8326c2e89bb: PHP 564 testes aprovados (1845 assertions), seis omitidos por exigirem PostgreSQL; portabilidade 3/94; frontend aprovado. O job PostgreSQL executou 43 testes/387 assertions incluindo identidade e transferência, mas falhou posteriormente no harness FTS porque migrate:fresh não limpa funções PostgreSQL. Correção limitada ao harness descartável remove também cianita_personal_space(), sem tocar no DDL registrado. Docker falhou antes do build em autenticação do registry (HTTP 504); isso não é aceite de smoke/E2E. Medição DDL/restore do schema isolado: CI 48864911200. Cobertura de recuperação usa o procedimento CLI, sem emissão de token (expiração/replay de token não aplicável); revogação de sessão e geração anterior são testadas. Fixtures e testes são sintéticos. Evidência intermediária não substitui os checks do head final.

### Correção do harness de identidade

A CI 48866094880 revelou falha FK 23503 na remoção de conta sintética após asserções de revogação de busca. Nos três testes PG sem RefreshDatabase, remover apenas o espaço pessoal pertencente às fixtures antes da conta; manter proteção do schema no runtime. Docker 504 na consulta de manifesto: retry limitado de leitura, sem ignorar exit code, e limpeza somente se houver configuração. Probe de backup discrimina fases sem expor argv/SQL/credenciais; não reexecutar restore sobre destino parcial. Gate 05 permanece pendente e 06 bloqueada.

O intercâmbio de artefatos dos três runners consulta o produtor pelo nome e pela tentativa exata se o artefato ainda não existe. Produtor terminal sem sucesso encerra a prova imediatamente em falha; API indisponível conserva limite e validação criptográfica. Teste unitário cobre isolamento de produtor, falha, cancelamento, timeout, sucesso e ambiguidade. Não retomar somente consumidor em nova tentativa sem os produtores da mesma tentativa.

## Grupos — testes operacionais 06

CI 48872809225, head 6aa59f1249fe532b14df29de93796e961c315d31: DDL/pg_restore medidos em PG17 (job 150293533383); Pint aprovado, filtro PG 46 aprovados/2 falhas (466 assertions), ambas no helper que selecionava primeiro convite com timestamp empatado. Corrigida seleção por destinatário/estado, sem relaxar assert. PHP falhou por registro core-v5 ausente; incluídos fingerprints medidos. GroupOperationsTest cobre convite/replay/expiração/IDOR, revogação, papéis, arquivo, sucessão e isolamento; GroupOwnershipPostgresTest usa transações sobrepostas em duas conexões reais, lock timeout e constraints; browser cria grupo e aceita convite; backup/restore verifica grupo e ACL direta. Resultados finais no novo SHA pendentes. Transcrição local das regras puras da PoC: 37 verificações, sem Laravel/PG; não é prova operacional.

## Árvore operacional (07)

CI 48895751479 / job 150373694167: PostgreSQL real aprovou DDL original e restaurado e filtro dirigido com 50 testes/545 assertions, incluindo FolderOperationsTest, integração de duas conexões e constraints, regressões e SIGKILL. Registro core-v6 inserido com fingerprints medidos; PHP inicial falhou por schema ainda não registrado. FolderNames/LogicalTree cobrem nomes, normalização e limites; FolderOperationsTest cobre isolamento, versões, colisões, ciclo, preview, arquivamento, renomeação, hashes e journal; FolderTreePostgresTest transações concorrentes, FK e root uniqueness; contrato/bridge v7 verifica árvore e rejeita inconsistência. Browser cria/renomeia pasta; restore testa árvore preservada. Verificar novos resultados do SHA final, não presumir aprovação integral.

A medição de schema também passa a aplicar a migration de pastas separadamente sobre core-v5 com duas notas legadas, uma arquivada, comparar a representação JSON de todos os campos anteriores e os SHA-256 dos objetos sintéticos, e exigir folder_id nulo. Resultado do novo ensaio ainda não observado.

Retomada 08: CI 48896315787 e 48897449404 falharam em sha256sum antes da migration de pastas por divergência de caminho da fixture (app/private versus private). Reparo isolado mantém exatamente as duas notas, compara metadados e verifica hashes após upgrade. A validação integral do reparo ainda não foi observada.

## ACL granular (08)

CI 48903336384: 578 PHP/2121 assertions (6 casos SQLite omitidos), 54 PG/633 assertions, GranularRevocationPostgresTest 1/10 em duas conexões reais, SIGKILL e frontend aprovados. GranularAccessTest cobre grupo, herança, escopo, origem única, revoke/regrant e move recusado; BackupRecoveryCandidateTest inclui v8 e bridge standalone. Novo E2E de subárvore e migração de vínculo direto foram adicionados. Probes de restore verificam escrita de pasta e negação de raiz, revogação de origem independente; resultados do head final pendentes. Não usar fixtures em host real.

## Integração temporária sem espera de CI

[ADR 0018](../DECISOES/0018-integracao-temporaria-alpha.md): manter workflows, checks, testes reais e evidências. Durante implementação pré-alpha, registrar CI pendente sem polling obrigatório para merge ordinário em develop; aceite não concluído até prova. Reconsultar resultado na próxima execução, corrigir falha relevante, repetir ensaios afetados. Antes de 24, restaurar gate estrito e comprovar os onze jobs ou todos os vigentes no SHA final. Nenhum teste físico pré-release.

## Revisão local r13

`graph-management.test.mjs`: 65/282/1000/10000 nós, deduplicação, destinos externos, enquadramento; `library-tree.test.mjs`: estado recolhido, abertura explícita, filtro temporário e poda de IDs; `design-tokens.test.mjs`: dimensão única. `NavigationCandidateTest` substitui assert de rejeição antiga por cobertura acima dos antigos tetos, preservando negativas. `ReferenceGraphCandidateTest` verifica análise parcial e alias incerto; `LocalKnowledgeFlowsTest` inclui 282 notas, vínculo, ACL e análise parcial. PHP Feature e PHPUnit não executados no executor. [Entrega](ENTREGA_LOCAL_R13.md).

### Revisão local r15

Probe de resolução de anexos (PHP puro), fixture CSS Chromium e regressões PHPUnit de parser/ACL/títulos; integração real pendente. Não distribuir corpus privado como fixture. [Relatório](ENTREGA_LOCAL_R15.md).

### Revisão local r16

`note-opening.test.mjs` executa as funções reais `openNote`/`loadPreview` extraídas do SFC, com promessas controladas. Testa abertura pendente, fonte vazia/grande, erro, escolha explícita, originais e versão/rascunho divergentes; valida guardas do template por inspeção. Não é teste DOM/Vite ou HTTP integrado. [Entrega](ENTREGA_LOCAL_R16.md).

### Revisão local r17

`tests/frontend/browser-title.test.mjs`: regressões da função de título, autorização e vínculo reativo no SFC, títulos iniciais Blade. 104 testes frontend aprovados no laboratório; não é ensaio de navegador real. [Entrega](ENTREGA_LOCAL_R17.md).

### Revisão local r18

`tests/probes/space_layout_r11.py` passa a conferir bordas externas, largura responsiva, não sobreposição dos controles, inset interno, overflow e fechamento de aviso. 20 combinações e 140 asserções aprovadas em DOM sintético com CSS real. 104 testes frontend aprovados. [Entrega](ENTREGA_LOCAL_R18.md).

### Revisão local r19

`tests/probes/library_toolbar_r19.py`: 140 cenários e 1424 asserções geométricas, markup derivado do SFC e CSS real, sem montagem Vue ou HTTP. Verifica ordem, handlers declarados, centralização, alvos, SVG, não sobreposição e larguras em estados aberto/recolhido/grafo. [Entrega](ENTREGA_LOCAL_R19.md).

### Revisão local r20

`note-opening.test.mjs` e `note-protection.test.mjs`: exercitam funções reais extraídas do SFC, com transporte controlado (sem montagem Vue ou HTTP). `NoteProtectionTest.php`: casos de API para bloqueio de edição, senha incorreta, ACL, concorrência, histórico, download, pesquisa, grafo e exportação; execução integrada pendente. [Entrega](ENTREGA_LOCAL_R20.md).

### Revisão local r21

`tests/frontend/close-all-tabs.test.mjs`: sete regressões exercitam funções reais extraídas de App.vue com estado controlado (limpeza, confirmação, cancelamento, concorrência, grafo e ligação do menu). `tests/probes/tab_menu_r21.py`: geometria sintética em Chromium com CSS real, 120 cenários e 780 verificações. Não substituem montagem Vue, build ou integração HTTP. [Entrega](ENTREGA_LOCAL_R21.md).

### r22 — novos testes de regressão

`npm test`: inclui mapeamento de trechos, células simples, preservação de quebras/Unicode e transporte ZIP, com estados controlados. `tests/probes/staged_zip_r22.php`: stream real em disco e verificação de CRC/tamanho/hash; não é descompressão PHP nem Laravel. `tests/probes/library_toolbar_r22.py`: substitui r19 como critério vigente de geometria. `tests/probes/code_copy_r22.py`: funções DOM reais, HTML sintético e clipboard simulado. Testes PHPUnit novos de parser/ZIP e HTTP exigem runtime completo; ver [entrega](ENTREGA_LOCAL_R22.md).

### r23 — edição em fluxo e rolagem

`tests/probes/inline_reading_r23.py <caminho do Vue global com compilador>` monta o componente e CSS reais com prévia/clipboard sintéticos. `library_toolbar_r23.py` substitui o critério de centralização histórico r22. Os testes puros verificam cercas e falha de atualização. Sem build Vite ou E2E HTTP. [Entrega](ENTREGA_LOCAL_R23.md).

### r24 — refinamento editorial

`python tests/probes/editorial_layout_r24.py` verifica largura e alinhamento, quebra visual de código longo, cópia literal, foco sem reflow e contenção do viewport; usa Chromium, CSS e funções reais com markup/clipboard sintéticos. Repetir `inline_reading_r23.py` para regressão da edição. [Entrega](ENTREGA_LOCAL_R24.md).

## Regressão r25

Preservar menu interpretado, correspondência seleção/fonte, transformações autorizadas, títulos aninhados, código sem mudança inicial de geometria, e extração que falha sem remover conteúdo. `tests/probes/reading_menu_r25.py` e regressões r23/r24; evidência e escopo em [entrega r25](ENTREGA_LOCAL_R25.md).

## Regressão r26

`python tests/probes/heading_fold_r26.py`: hover no título e gutter, ausência em repouso, foco/Enter/Espaço, toque, geometria e SVG em DOM sintético com CSS real; `reading_menu_r25.py <Vue global local>` preserva componente/menu/recolhimento/código. Não substituir teste integrado por ensaios sintéticos. Ver [entrega r26](ENTREGA_LOCAL_R26.md).
