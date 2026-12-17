# Contexto e continuidade entre agentes

> **Regra vigente desde a R41.** Siga o [fluxo local](../../LEIA-ME-LOCAL.md) na pasta original e exclusivamente na stack `cianita`. Procedimentos anteriores de cópia, stacks paralelas e empacotamento são históricos. ZIP e hash externo somente sob solicitação explícita.

**Checkpoint r37:** [entrega](ENTREGA_LOCAL_R37.md) e [contrato](../DESIGN/PERFIL_E_PESQUISA_R37.md). Baseline r36; escopo visual do Meu espaço, sem mudança de API, dados, sessão ou stack. Homologação pendente.

**Checkpoint r36:** [entrega](ENTREGA_LOCAL_R36.md), [contrato](../DESIGN/LOGIN_R36.md), origem r35. A URL oficial foi confirmada pelo mantenedor. Nenhuma migration/lockfile alterada; runtime e recuperação continuam não homologados.

**Checkpoint r35:** [entrega](ENTREGA_LOCAL_R35.md) e [contrato](../DESIGN/RETOMADA_WORKSPACE_R35.md). Origem r34 verificada. Sem migration ou alteração de stack; backend de histórico estendido, backup e build não homologados.

**Checkpoint r34:** [entrega](ENTREGA_LOCAL_R34.md) e [contrato](../DESIGN/IMPORTACAO_E_FEEDBACK_R33.md#refinamento-r34). Origem r33 adotada como baseline; percentual global e histórico de painel; sem mudança backend/infraestrutura. Build, integração e backup não homologados.

**Checkpoint r33:** [entrega](ENTREGA_LOCAL_R33.md) e [contrato](../DESIGN/IMPORTACAO_E_FEEDBACK_R33.md). Fila local e feedback, sem job persistente; RPD v1.1; origem r32; build, integração e backup não homologados.

**Checkpoint r32:** [entrega](ENTREGA_LOCAL_R32.md), [contrato de contorno](../DESIGN/CONTORNO_LISTA_GRADE_R32.md). Origem r31 conferida; build integrado e recuperação continuam pendentes.
**Checkpoint r31:** [entrega da barra de endereço](ENTREGA_LOCAL_R31.md) e [contrato](../DESIGN/BARRA_DE_ENDERECO_R31.md). Origem r30 verificada; sem build integrado ou homologação.

**Checkpoint r30:** [incidente de build e correção](ENTREGA_LOCAL_R30.md); origem r29 verificada, build ainda não comprovado. Não usar como homologação.

**Checkpoint r29:** origem r28 SHA-256 `c79e3bf1bd5a3d8e92fd6bdb5a70f338cf2e3ab3b543451af55fa21a87916786`; [entrega, achados e resultados](ENTREGA_LOCAL_R29.md), manifesto na raiz. Sem aprovação integrada; recuperação permanece P0. Não usar histórico abaixo como evidência atual.

**Checkpoint histórico verificado em 07/12/2026.** Atualizar quando mudar o estado de uma entrega, bloqueador ou decisão; conferir a pasta atual, manifesto e evidências locais antes de reutilizar qualquer informação. Referências remotas são exclusivamente históricas; não consultar GitHub/Codex. Este registro é memória técnica, não substitui requisitos, ADRs ou evidência do SHA.

## Produto e fontes de verdade

A Cianita é independente, self-hosted, para notas Markdown e acervo privado pessoal/coletivo; não SaaS. Prioridades e protocolo: [AGENTS.md](../../AGENTS.md). Visão: [produto](../VISAO_DO_PRODUTO.md). Arquitetura: [ARCHITECTURE](../ARCHITECTURE.md). Escopo aprovado: [RF/RNF](../ESCOPO_E_REQUISITOS.md); expansão candidata: [CIANITA-ERS-001 rev. 0.1](../BASELINE_ERS_001.md) (documento de referência de 21 páginas, SHA-256 do PDF cfb44f1e436647e4c4cb5924620526ff8c6f2af94e2ddceab8cdaeb4b26bd2f7 registrado na homologação; PDF original não incorporado por esta mudança). A pesquisa comparativa e UX em [PESQUISA](../PESQUISA/ESTUDO_OBSIDIAN.md) são não normativas. Não inventar aprovação de D01–D08.

## Histórico e ponto de retomada

| Marco | Evidência |
| --- | --- |
| Fundação Laravel/Vue/Docker e centralização documental | [#1](https://github.com/caiotomaza/cianita/pull/1), [#8](https://github.com/caiotomaza/cianita/pull/8), [#10](https://github.com/caiotomaza/cianita/pull/10) |
| Lockfiles, bootstrap de laboratório, journal experimental | [#11](https://github.com/caiotomaza/cianita/pull/11), [#12](https://github.com/caiotomaza/cianita/pull/12), [#13](https://github.com/caiotomaza/cianita/pull/13) |
| Primeira rodada de 25 prompts (00–24) | PRs #14, #16–19, #21–40; correção de dependências #20; integrados em develop. Muitos são PoCs, não features operacionais. |
| Homologação histórica | [#37](https://github.com/caiotomaza/cianita/pull/37), [matriz](../MATRIZ_HOMOLOGACAO_ERS.md), [relatório](HOMOLOGACAO_ALPHA.md): BLOQUEADA |
| Limpeza de branches antigas | Confirmada na auditoria de 07/12; antes de #41 só main/develop. Proteção/autoexclusão ainda pendentes #9. |
| Segunda rodada v2 | Roteiro de integração operacional não iniciado no SHA de develop consultado; [roteiro local ao repo](ROTEIRO_ALPHA.md) preserva sequência e dependências. |
| Identidade, pesquisa UX e continuidade | [PR #41](https://github.com/caiotomaza/cianita/pull/41), ainda aberto na consulta. Head anterior 043c1a59900f9f3f4a68591fbdabfc37994c8b6e. Esta nota está no trabalho documental do mesmo PR, não significa merge. |

Baseline develop 0d9aaf247c1768771466603b42be729bbc912907; main 2f8b85127f9dbb9cc809b9021146658f5643f544. Última CI histórica de develop [46257158684](https://github.com/caiotomaza/cianita/actions/runs/46257158684), 29/11/2026, oito jobs aprovados. Nova CI [47818232544](https://github.com/caiotomaza/cianita/actions/runs/47818232544) do PR #41 **falhou em composer audit --locked**: 14 avisos em laravel/framework (1 high, 12 medium, 1 low); [job e logs](https://github.com/caiotomaza/cianita/actions/runs/47818232544/job/146625751867). O diff documental não mudou dependências. Não inferir explorabilidade. [Comentário de evidência](https://github.com/caiotomaza/cianita/pull/41#issuecomment-7481735211). Corrigir em PR de segurança separado de develop com resolução real do Composer, locks, auditoria, regressão e CI. Não ignorar advisories, fabricar lockfile ou mesclar docs com CI falhando. Reavaliar #41 sobre develop corrigida.

## Atualização do checkpoint — conciliação de PRs

Em 07/12/2026, develop avançou para [4a05ff6](https://github.com/caiotomaza/cianita/commit/4a05ff6daaedbc660fc9e2c9d39e4d2d3845f88c). [#43](https://github.com/caiotomaza/cianita/pull/43) integrado em 58884f39bff36f7740484e349f9292c0b6149d04, Laravel 13.45.0 e auditoria sem avisos na resolução; [#42](https://github.com/caiotomaza/cianita/pull/42) integrado em 4a05ff6daaedbc660fc9e2c9d39e4d2d3845f88c, formaliza [RP-01–07](../REGRAS_DO_PRODUTO.md), [design normativo](../DESIGN/PADROES_DE_INTERFACE.md) e [Android Kotlin futuro](../MOBILE/CLIENTE_ANDROID.md). As CIs pós-merge estavam em execução na consulta inicial; verificar resultado no SHA. Apenas #41 permanecia aberto; seus conflitos foram conciliados na branch de trabalho, preservando lockfile e regras integradas. S0 integrado, S1 em validação. Reconsultar estado antes de concluir limpeza. Não há aprovação integral de D01–D08 nem mudança de estado funcional.

## Estado funcional delimitado

Rotas web ativas: login/logout por sessão, cofres, CRUD de notas e restauração backend. Interface Vue com temas, abas, acesso direto e textarea. Cinco migrations, PostgreSQL metadados e Markdown privado; journal ativo experimental, sem migração legada operacional. Backup/restore do núcleo ensaiado em projetos descartáveis, não comando suportado. Grupos, espaços, pastas, ACL granular, leitores, busca, portabilidade, MFA e API não são fluxos operacionais completos. app/Support/Experimental e resources/js/experimental guardam candidatos; tests/Integration e tests/integration têm ensaios; não anunciar como features.

Matriz de 80 RF/RNF (30 canônicos + 50 CX): 7 verificados em laboratório, 37 parciais, 29 PoCs, 6 diferidos, 1 pendente; 32 P0 na matriz (2 verificados em laboratório, 21 parciais, 9 PoCs). T01–T09 parciais, D01–D08 propostas. Classificação histórica, não porcentagem de conclusão ou homologação. Não rebaixar prioridades sem decisão.

## Bloqueadores e próximas ações

| Ordem | Ação | Referência |
| --- | --- | --- |
| S0 | Correção Laravel integrada via #43; confirmar CI e auditoria no SHA atual | [CI #41](https://github.com/caiotomaza/cianita/actions/runs/47818232544) |
| S1 | Validar conciliação #41 com #42/#43, integrar se checks aprovados; confirmar CI e limpar branch se permitido | [PR #41](https://github.com/caiotomaza/cianita/pull/41) |
| 00–01 | Conciliar ERS/decisões, política alpha, APP_KEY/bootstrap, PHP mínimo real e colisão de capitalização em testes | [roteiro](ROTEIRO_ALPHA.md) |
| 02–04 | Backup/restore operacional, journal durável, revogação e migração legada | [#4](https://github.com/caiotomaza/cianita/issues/4), [#3](https://github.com/caiotomaza/cianita/issues/3) |
| 05–09 | Identidade, grupos, árvore e ACL operacional | [#6](https://github.com/caiotomaza/cianita/issues/6) |
| 10–25 | Jornadas completas, portabilidade, hardening, backup integral, aceite controlado | [#5](https://github.com/caiotomaza/cianita/issues/5), [roteiro](ROTEIRO_ALPHA.md) |
| 26–27 | Pré-release autorizada e somente depois teste em máquina real | [DoD](DEFINICAO_DE_PRONTO.md) |
| 28–30 | Evoluções opcionais após alpha | [#7](https://github.com/caiotomaza/cianita/issues/7) |

[#9](https://github.com/caiotomaza/cianita/issues/9) permanece pendente de ação administrativa autorizada. Não alterar main, releases ou regras de GitHub por esta atualização documental. Nenhuma execução em host real antes da primeira alpha. Não repetir os 25 prompts originais.

## Registro de raciocínio e passagem de trabalho

A cada mudança relevante, registrar **por que**, alternativas consideradas, decisão (proposta/aceita), consequências, risco residual, critério de aceite, requisito e fonte. Use ADR existente ou nova para decisão duradoura, issue para trabalho pendente, changelog para mudança integrada, e esta nota para checkpoint de continuidade; não duplicar descrições extensas nem publicar raciocínio privado, dados pessoais ou logs brutos.

Modelo de passagem (preencher com valores reais; omitir o que não se aplica com justificativa):

- Data/fuso; tarefa/objetivo; modo e autorização; RF/RNF/CX/ADR/issue.
- Base develop SHA; branch; head SHA; PR; estado de merge; SHA pós-merge e CI; limpeza de branch.
- O que foi implementado e o que permaneceu proposto/experimental; arquivos e decisão técnica.
- Validação: ambiente controlado, comandos, exit codes, run/job, evidências saneadas; testes não executados e motivo.
- Riscos/bloqueadores, pré-requisitos, reversão (incluindo dados), docs/changelog atualizados.
- Próxima ação concreta, dependências e gate de parada. Se não integrado, não registrar como concluído.

## Como iniciar novo chat ou agente

Leia AGENTS.md, esta nota e o roteiro, reconsulte develop, PRs, issues e CI e selecione somente a próxima tarefa desbloqueada. Não dependa do histórico de conversa nem da presença da skill; os procedimentos essenciais residem neste repo. Consultar o PDF original quando necessário para detalhe não reproduzido na baseline; não preencher lacunas de fonte por suposição. A atualização da nota é obrigatória quando o checkpoint mudar, não em toda edição cosmética.

## Checkpoint — organização e nomenclatura

Baseline [8be6fd8](https://github.com/caiotomaza/cianita/commit/8be6fd8f2c93a18968908785bf69692e44c10421), PR #41 integrado após #42 e #43; [CI pós-merge](https://github.com/caiotomaza/cianita/actions/runs/47822325442) aprovada. Não há PRs abertos na consulta inicial. S0 e S1 concluídos quanto à integração; limpeza de refs/proteções administrativas permanece pendente. A reorganização atual preserva código e contratos de dados; o [mapa de estrutura](ESTRUTURA_DO_REPOSITORIO.md) registra caminhos e verificação. Não marcar a tarefa 00 ou qualquer feature operacional do roteiro como concluída por esta refatoração. Próxima ação do produto: tarefa 00, depois fundação/backup/integridade, conforme gates.

## Checkpoint — tarefa 00 (rodada operacional)

Consulta inicial autenticada em 07/12/2026: develop `bba5af04b8ac49089982eef0c752d4729c7c4bad`, [CI 47825031294](https://github.com/caiotomaza/cianita/actions/runs/47825031294) oito jobs aprovados; #41–44 merged, #2 fechada, #3–7/#9 abertas, zero PRs abertas na consulta. Main/develop desprotegidas, autoexclusão desativada; quatro heads integradas ainda presentes. [ADR 0013](../DECISOES/0013-baseline-e-politica-alpha.md) formaliza direção D01–D08, escopo e gates, mantendo lacunas técnicas e administrativas. Alpha permanece BLOQUEADA. Próxima tarefa 00A, depois 01, somente após integração desta alteração e gates pertinentes; nenhuma publicação ou teste em host real. Consultar PR e CI deste trabalho para confirmar integração, não presumir pelo checkpoint.

## Checkpoint — tarefa 00A

Base de trabalho: `bb639a242c77171c747e8802def9372021d80e52`; PR #45 integrado e [CI pós-merge](https://github.com/caiotomaza/cianita/actions/runs/47831528564) aprovada. Branch `feat/design-system-fundacao`: tokens, componentes, painéis ajustáveis, temas, estado de edição e testes da fundação; [ADR 0014](../DECISOES/0014-fundacao-design-system.md). A aprovação desta implementação depende dos checks no SHA exato e da integração via PR. Não promover critérios integrais de acessibilidade ou homologação; leitor de tela, zoom real, jornadas completas e hardware continuam nos gates posteriores. A próxima tarefa 01 depende da integração de 00A. Nenhuma release ou instalação em host real autorizada. Consultar PR e CI para confirmar estado atual.

## Checkpoint — tarefa 01 (11/12/2026)

Base inicial `1bd6c9f8418987d077811ff139facdc8c2ad4ed0` (00A). Auditoria detectou seis avisos médios novos; reparo isolado #47 integrou Laravel 13.46.0 no SHA `cba13f1fdc522eb517f3806c60fa4d04cfc78d1d`, CI [pós-merge](https://github.com/caiotomaza/cianita/actions/runs/48828274286) 8/8. A tarefa 01 incorpora essa base na branch `fix/bootstrap-estrutura-segura`. Implementa [ADR 0015](../DECISOES/0015-bootstrap-seguro.md); consultar PR e CI do HEAD atual antes de classificar como integrada. Próxima tarefa 02 somente após merge e validação pós-merge. #3/#4/#9 e gate alpha permanecem; sem dados reais ou deploy.

## Checkpoint — tarefa 02 (11/12/2026)

Base `c76096f8be58cf3c752d95426361cc38ad658888`; #48 integrada e [CI pós-merge](https://github.com/caiotomaza/cianita/actions/runs/48830721190) 8/8. Branch `feat/backup-restore-operacional`: [ADR 0016](../DECISOES/0016-backup-operacional.md), comandos de backup/restore, lock, manifesto HMAC e schema registrado, novos jobs independentes. Conferir PR/CI no SHA real e não avançar tarefa 03 enquanto gate não estiver comprovado. CI temporária de schema 48833890867 mediu hashes reais; consulta suplementar de tabelas teve erro de quoting, não usada como evidência. Workflow temporário retirado. #4 permanece aberta; sem host real, release ou deploy.

## Checkpoint — tarefa 03 (11/12/2026)

Dependência #49 integrada: `3b23383277afdb23951bab495ae4e69be828d55b`, [CI pós-merge 48841892076](https://github.com/caiotomaza/cianita/actions/runs/48841892076) 10/10 aprovada. Branch `fix/journal-integridade-operacional`: [ADR 0017](../DECISOES/0017-journal-duravel-autorizado.md), migration aditiva e core-v2, serviço ativo, autorização e resolução. Ensaio inicial de migration 48842586636 falhou por delimitador PL/pgSQL; corrigido e medido em 48842988671. Validar CI integral do SHA final e merge real; tarefa 04 somente após gate. #3/#4/#6/#9 permanecem abertas para escopos remanescentes. Sem host real ou release.

Diagnóstico de recuperação da tarefa 03: restore bloqueado por fingerprint distinto após pg_restore nos primeiros runs. [CI 48845522459](https://github.com/caiotomaza/cianita/actions/runs/48845522459) demonstrou somente casts equivalentes na CHECK, com dois hashes exatos registrados em core-v2; não flexibilizar para schema desconhecido. Confirmar restore operacional e CI integral no novo SHA antes do merge e tarefa 04.

## Checkpoint — tarefa 04 (parcial, 11/12/2026)

Base verificada `b5d06ab430bad533dd75a041dc12cdb4f2791ced`, #49/#50 integradas; [CI 48847046540](https://github.com/caiotomaza/cianita/actions/runs/48847046540) 10/10. Branch `feat/migracao-legada-operacional`: dry-run offline autenticado, contrato e testes; consultar PR/CI do head antes de classificar como verificado. A constraint journal_transition_check e os contratos de reconciliação/backup ainda só admitem create/update com incremento. Não representar baseline como edição fictícia. Retomar nesta branch/PR com operação de baseline explícita, prova autenticada de restore do snapshot específico, aplicação supervisionada, recuperação, schema registrado e testes PG/fault injection. Não avançar tarefa 05 ou encerrar #3/#4. Sem host real, release ou deploy.

Medição transitória de DDL para a tarefa 04: operação baseline e contrato v4; registrar fingerprints somente após CI real. Não integrar enquanto faltarem aplicação, testes e registro de schema.

Implementação de aplicação: guard migrate, comprovante HMAC de restore, checkpoint autenticado, objetos determinísticos e publicação transacional sem alterar versão ou timestamps. Verificar schema registrado e ensaios antes do merge; não promover alpha.

Core-v3 registrado com hashes efetivamente medidos na [CI 48855128907](https://github.com/caiotomaza/cianita/actions/runs/48855128907), DDL migrado/restaurado com casts equivalentes. O job integral falhou porque o registro não existia naquele SHA, não utilizar como gate aprovado. Retirada medição temporária. A CI parcial anterior 48854407979 passou dry-run e 9 jobs, falhou transferência no restore; revalidar.

Testes de serviço e inspeção adicionados ao gate PostgreSQL; conferir resultado CI antes de classificar como verificado.

Probe de restauração agora ensaia migração e edição após restore independente; conferir resultados reais da PR #51. Ainda falta prova de restore do snapshot pós-migração e testes específicos de falta de espaço/conflito.

Gate legacy-post-restore acrescentado para o fluxo pós-edição em terceiro runner; confirmar os 11 checks e prova real do SHA atual. #9 permanece aberto.

Cenários adicionais de revogação, lock PG e ENOSPC em tmpfs privado, sem encher volume original. A CI anterior 48855991721 confirmou 4 casos do serviço PG (34 testes/319 assertions no filtro total); revalidar todos no head novo.

Tarefa 04: aplicação com receipt HMAC e checkpoint, reconciliação do original, registro core-v3/v4, ensaios PostgreSQL e três runners estão na PR #51. CI de 11 jobs deve validar a jornada; o ensaio 48855991721 confirmou 4 casos iniciais do serviço PG, mas não substitui a CI final. Tarefas 02/03 integradas; sem alteração de main, produção, host pessoal ou release. Não avançar 05 até integração e critérios comprovados. Não confundir transferência e DDL anteriores com homologação.

CI 48856411972: Pint apontou importação de QueryException no teste de lock; corrigido, revalidar sem dispensar gate.

A CI 48856669392 aprovou PHP e PostgreSQL (6 testes do serviço, 36 testes/325 assertions no filtro total); resultado do novo head necessário. Consolidação do changelog e hardening de publicação de receipt/checkpoint, pré-validação de independência e contrato de originais preservados. Não declarar gate concluído por CI intermediária.

### Atualização da tarefa 05 — 11/12/2026

Checkpoint 11/12/2026 — 04 integrada em develop ab345cbeae254b3df02778f95a08b589e9628813 (#51). 05 em feat/identidade-operacional (#52), com D01 implementada, incluindo status, papel global, espaço, sessões, recuperação CLI e transferência. CI 48865335692: PHP 564/1845 e PostgreSQL direcionado 43/387 aprovados, job PG falhou em etapa FTS por função residual (corrigida no harness), Docker falhou em auth 504 externo. DDL medido em 48864911200. Gate integral, merge e limpeza dependem de evidência; não avançar 06 antes. Sem host real, release ou deploy.

### Bloqueio da tarefa 06 — 11/12/2026

Em consulta ao remoto, develop permanece ab345cbeae254b3df02778f95a08b589e9628813; PR #52 não integrada. A CI 48866094880 (head fa3577749cc32c7ecea57323ba7daa05f4c75245) confirmou 43 testes/387 assertions direcionados de PostgreSQL, depois falhou no teardown de SearchCommittedRevocationTest pela FK restritiva de personal_spaces. Corrigida a limpeza de fixtures exclusivamente nos três harnesses descartáveis, sem enfraquecer a FK. Docker falhou na consulta de manifesto com HTTP 504; captura falhou em fixture sem causa específica; pós-merge de 04 (48863720291) falhou em target-init. Melhorado diagnóstico por subfase e retry limitado somente de consulta de manifesto; não afirmar causa raiz do restore ou captura sem novo resultado. Não avançar 06: nenhuma branch/schema/grupo criada, manter #6 aberta e retomar gate de #52. Não usar dados reais.

Retomada: CI 48868102076 confirmou PHP, frontend e quatro probes de documentos/sandbox. PostgreSQL não iniciou: três pulls do digest pinado falharam em auth.docker.io por timeout; captura falhou em fixture-db-redis, causa específica não determinada. Tentativa de rerun isolado do job PG recusada pela API 403 porque o run ainda está ativo. O intercâmbio agora detecta produtor terminal sem sucesso na tentativa atual e encerra em erro sem esperar o timeout integral; não altera política de backup/restore. Falha de registry não prova defeito do schema nem aprovação de testes PG. Não há homologação humana adicional exigida para integração em develop: somente evidências técnicas e regras de integração vigentes. Não dispensar teste crítico, não alterar digests ou proteções para forçar sucesso.

### Tarefa 06 — execução 11/12/2026

05 integrada na PR #52, develop 01ccaf899a4745bd1d40c25edf4e359eeb7b6121; CI pré-merge 48868765079 11/11, inclusive restaurações independentes e reexecução isolada do Docker. 06 parte exclusivamente desse SHA em feat/grupos-operacionais. Implementação de grupos/espaço único, convites, sucessão, revogação, associação sem ACL implícita, auditoria, UI/API e contrato de backup v6. DDL novo exige fingerprint medido; registro e validação integral ainda pendentes. Nenhuma implantação ou aprovação humana adicional solicitada; #6 permanece aberta, 07 não iniciada.

Medição DDL de 06: CI 48872809225, job 150293533383, fingerprints core-v5 registrados. Filtro PG: 46 aprovados e 2 falhas por seleção não determinística de convite pelo helper, corrigida por destinatário/estado. PR #53 ainda em validação.

### Retomada antes da tarefa 07 — 11/12/2026

06 ainda não integrada. CI 48873360319 (head aba294a70b3a1904ebaaad3f6418862909ceca45): oito jobs aprovados; Docker falhou na linha 354 do E2E, após aceite confirmado e resposta 200 de /groups, porque o seletor href^="/groups/" não reconhece a URL absoluta produzida por route(). Corrigido para o link na seção Meus grupos, sem reduzir asserções de autorização. Restore falhou antes dos ensaios, no build Docker com exit 1 (causa específica não registrada); terceiro runner interrompeu por falha do produtor. No head de código anterior d08eef8bca95c61ccc68f4c40950e22c87412c65, captura/restore independente e restore pós-migração passaram (CI 48873202895); essa evidência não substitui o SHA final. Revalidar PR #53. 07 depende de 05/06 integradas; não criar branch a partir de base incompleta.

CI 48891846422: 10/11 aprovados, incluindo navegador, PostgreSQL, captura e restores independentes. Única falha: job Docker, probe pareado, fase capture. Inspeção identificou dependência GroupRecoveryContract ausente nos requires do bridge PHP sem Composer; o contrato operacional via autoload passou. Correção explícita e regressão em processo PHP separado com criação/verificação de manifesto v6, sem reduzir cobertura. Revalidar o novo head antes de integrar; nenhuma alteração de schema ou runtime.

### Tarefa 07 — árvore lógica (11/12/2026)

06 integrada na PR #53, develop 1e148beae42241f7bc78c9e42cc49ea1d2fe928c. Consultada CI pós-merge 48895008600: sete aprovados e quatro em execução. 07 em feat/pastas-operacionais: schema incremental, serviço, API, UI de árvore, preview, vínculos de notas e backup v7; registro do fingerprint depende de DDL medido. Testes de regra, HTTP, PG e navegador adicionados. Sem ACL por pasta até 08, sem mover bytes, sem exclusão física. Validação e merge pendentes.

CI 48895751479: DDL core-v6 medido, filtro PG 50 aprovados/545 assertions, teste concorrente e regressões aprovados. Registro incluído, contrato v7/bridge, rename de cofre e documentação sincronizados. Limites e riscos na ADR 0005. Arquivamento de cofre inteiro e movimento com audiência desconhecida negados até 08–09. PR #54 ainda pendente de validação final; 08 não iniciada.

### Retomada antes da tarefa 08 — 11/12/2026

PR #54 integrada, develop 90dd9b0ac2cd6f34478c5915bf32eed22eadd833. CI 48896315787 (job 150375624551) e pós-merge 48897449404 (job 150379539351) reproduziram falha no ensaio de upgrade: arquivos sintéticos criados em app/private, glob de sha256sum apontava para private; o job interrompeu antes da migration de pastas. Não é evidência de perda de dados nem de aprovação do upgrade. Reparo isolado fix/ensaio-upgrade-pastas usa variável única e dois caminhos explícitos para hashes; mantém cmp de metadados, validação de raiz, sha256sum -c, DDL e testes posteriores. Nenhum schema, runtime ou proteção alterado. Tarefa 08 depende de 05–07 com gate aprovado; análise de AclCandidate, ADR 0006 e JournalAuthorization iniciada, sem ativação de grants ou branch de ACL enquanto a dependência estiver falhando.

### Retomada da dependência 08 — 11/12/2026

07 e correção #55 integradas. Develop inicial 1e2f55712d81542efff9c353be505bb868aee58c; CI da PR 48897722468 11/11 aprovada; PG pós-merge 48898615812 job 150383555841 aprovou upgrade, 50 testes/551 assertions e SIGKILL. Tarefas 09 e 10 recebidas mas dependem de 08, que não havia branch/PR operacional. Retomada isolada em feat/acl-operacional: AccessResolver passa a centralizar acesso direto atual, com regras AclCandidate alimentadas somente pelo banco, identidade/owner revalidados e leitura de nota serializada com revogação. Não há ainda nova persistência de grants, herança operacional, integração de grupos, audiência, delegação ou contrato de backup de ACL. Não declarar 08 concluída ou mesclar PR parcial; 09 e 10 permanecem bloqueadas. Sem host real ou main.

08, incremento 2: PR #56 já integrada em 1629fe5f1f45ddd095f386b6edb026c7f7a41dd3. Branch feat/acl-operacional-v2 contém grants persistidos, resolver por escopo, filtros SQL e reautorização. Contrato de backup, testes e DDL ainda precisam ser registrados nesta branch antes de integração. Não iniciar 09 enquanto incompleto.

Contrato candidato v8 e bridge standalone incluem ACL; delegação limitada a uma origem não derivada, sem redelegação, revogação de origem e vínculo do emissor. Fingerprint core-v7 deve ser medido em CI antes de registro. Vínculos históricos seguem como grant direto de origem legada no pivot, sem espelhamento. Movimentos/arquivo/restauro de pasta sob grant granular são negados até comparação completa de audiência.

Feature GranularAccessTest adicionada; revogação em origem e cadeia, teste de emissão sem união e grupo, filtro SQL, move de nota com audiência igual. Resta medir DDL core-v7, registrar fingerprints e confirmar CI/restore; UI de compartilhamentos pertence a 09.

CI pós-merge #56 48900920899: 11/11 aprovados. PR #57 CI 48902644017 mediu DDL original/restaurado core-v7 (job 150397341650); falhas iniciais: registro de schema ausente e indentação do VaultController (Pint), corrigidos; novos testes de revogação PG e restore granular. Sem alterar migration após medição. Não declarar aprovação final antes dos checks.

CI 48902880711 cc45acdc6a884783f320ca616b3d460349087fa5: 578/2121 PHP, 54/633 PG, concorrência granular 1/10, SIGKILL e frontend aprovados. Ajuste do HTTP 403/404 e provas de origem independente, E2E de entrada compartilhada, destino de criação autorizado, upgrade de vínculo direto. Validação final pendente; 09–11 não iniciadas.

CI 48903336384 (2986f8ccf181f13d82ce89f60dc3ac369d9e28fb) repetiu 578/2121 PHP, 54/633 PG, concorrência granular 1/10, SIGKILL e frontend aprovados, com upgrade aditivo. PR #57 contém a implementação operacional da ACL granular e docs sincronizadas; merge condicionado ao gate integral do head final. A tarefa 09 deve usar GrantService e AccessResolver existentes, sem motor paralelo, criar gestão de grants/convites e auditoria persistente. 10 e 11 ainda não iniciadas. Limite: move/archive/restore de pasta com grant granular ativo permanece negado; note move compara audiência. Risco de serialização ampla documentado. Não promover alpha.

## Checkpoint — 11/12/2026, America/Fortaleza (UTC−03)

Consulta em develop [6c32256](https://github.com/caiotomaza/cianita/commit/6c32256ce3d4a607c2450b978a72df6b124d7c4e), árvore não truncada de 355 arquivos; nenhum PR aberto, main 2f8b851 intacta, nenhuma release publicada. #45 (00), #46 (00A), #48 (01), #49 (02), #50 (03), #51 (04), #52 (05), #53 (06), #54/#55 (07) e #56/#57 (08) integradas; #47 atualizou dependências por seis advisories. #57 integrada em 6c32256ce3d4a607c2450b978a72df6b124d7c4e. [CI pós-merge 48905466717](https://github.com/caiotomaza/cianita/actions/runs/48905466717): na consulta, 7/11 aprovados e 4 em execução (docker, backup-capture, backup-restore, legacy-post-restore), sem falha observada; reconsultar, não inferir conclusão. #56 pós-merge 48900920899 e #55 pós-merge 48898615812 aprovadas. Restou a ref feat/acl-operacional de #56; confirmar ausência de trabalho exclusivo/dependências e capacidade antes de excluir.

Estado atualizado: 11 migrations, bootstrap protegido, backup/restore operacional autenticado e contratos até core-v7/8, journal com ator/epoch, migração legada supervisionada, contas e espaços pessoais, grupos/convites, pastas, ACL granular persistida e resolver/GrantService integrados. A gestão de concessões por UI/endpoints e auditoria completa ainda não existem; mover/arquivar/restaurar pasta sob grant granular ativo permanece negado por falta de comparação de audiência integral. Editor, links/propriedades, acervo, previews/leitores, busca, import/export, MFA e operação integral pendentes. Matriz mantém todos T01–T09 parciais, RP-01–06 bloqueados; não repetir 00–08 automaticamente nem confundir PR merged com homologação. #3/#4/#5/#6/#9 permanecem abertas, #7 pós-alpha. D01/D02/D07/D08 decididas; D03–D06 parciais conforme ADR 0013.

**Diretriz do mantenedor:** [ADR 0018](../DECISOES/0018-integracao-temporaria-alpha.md) dispensa esperar término da CI remota para merge ordinário em develop; não dispensa testes, proteção efetiva ou aceite. Próximo passo: conferir evidências atuais do #57, corrigir somente regressões/lacunas impeditivas da 08 e avançar 09 com GrantService/AccessResolver existentes, sem recomeçar as etapas já integradas. Retomar roteiro 09–23, restaurar CI estrita antes de 24 e publicar somente após 24–26. Teste físico pós-alpha autorizado. Este checkpoint é histórico, não afirma conclusão da CI ou mudança de configuração administrativa.

## Entrega por ZIP local — 12/12/2026

A pedido do mantenedor, trabalhou-se exclusivamente na cópia local sem GitHub. [Relatório e rastreabilidade](ENTREGA_LOCAL_2026-12-12.md) contém as alterações e lacunas; nenhuma evidência de merge remoto, homologação ou release. A primeira execução local Windows usa dados fictícios e instância isolada, por autorização expressa do mantenedor. Não promover status da matriz com base apenas na presença de código.

## Revisão visual local r2 — 12/12/2026

Pacote local derivado de r1, não commit remoto. Implementação visual e evidências delimitadas em [ENTREGA_VISUAL_LOCAL_R2](ENTREGA_VISUAL_LOCAL_R2.md). Sem alterações em banco, backend ou dependências. Não reclassificar os bloqueadores da alpha nem inferir build Docker validado.

## Revisão visual local r3 — 12/12/2026

O mantenedor rejeitou o layout r2 e forneceu uma captura de referência. Novo explorador único e composição editorial, com marca azul própria. [Relatório](ENTREGA_VISUAL_LOCAL_R3.md). Sem alteração remota, de backend ou do escopo de homologação. Os testes de Vue com API simulada não provam build ou segurança do runtime. Usar pasta nova e iniciador; não atualizar volumes antigos automaticamente.


## Revisão local r4 — 12/12/2026

O mantenedor definiu nova página inicial de cofres e menus contextuais inspirados nas referências fornecidas; acrescentou importação de pasta/ZIP e histórico de revisões. [Relatório](ENTREGA_LOCAL_R4.md), [contrato](../DESIGN/SELECAO_DE_COFRES_E_MENUS.md). Fonte local r3; código e testes reais adicionados, validação de Vue com API simulada e lint; backend integrado, Docker e homologação não executados. Não inferir merge, release, portabilidade integral ou T01–T09 aprovados. Não atualizar volumes anteriores automaticamente.

## Revisão local r5 — 12/12/2026

Cianita-Local-r4.zip é a base da cópia r5. Sem ações remotas. Home Meu espaço substitui seleção r4; workspace r3 preservado, menus/configurações/ajuda, favoritos/recentes, lixeira global de notas e bytes lógicos medidos. 68 testes JS, 58 verificações Chromium com API simulada, 192 PHP lint; runtime Laravel/PostgreSQL/Docker não executado. Cotas, avatar, acervo, MFA, portabilidade e homologação integral pendentes. Próxima ação: ensaio integrado em instância nova autorizada, depois correções e quota com ADR/testes. [Entrega r5](ENTREGA_LOCAL_R5.md), [contrato atual](../DESIGN/MEU_ESPACO_E_WORKSPACE.md). Não confundir com estado atual de develop.


## Revisão local r6 — 13/12/2026

Base r5, com feedback do primeiro ensaio local Fedora: o usuário demonstrou login, Meu espaço e workspace; o build anterior exigiu hotfix do SVG. A r6 incorpora essa correção e as mudanças solicitadas em administração/grupos, compartilhamento, configurações, grafo, lixeira e armazenamento. [Contrato](../DESIGN/INTERACOES_R6.md), [relatório](ENTREGA_LOCAL_R6.md). Não houve ação GitHub nem alteração de migrations. Próximo gate: executar build Vite real, PHPUnit/PostgreSQL e smoke autenticado de todos os fluxos em laboratório; validar erros de formulário, revogação, restauração de pastas e medição parcial. Cotas, exclusão de cofres, acervo e demais bloqueadores permanecem.

## Checkpoint local r7 — 13/12/2026

Base local r6, sem consulta ou alteração remota. [Entrega r7](ENTREGA_LOCAL_R7.md) e [contrato de interface](../DESIGN/INTERACOES_R7.md). Teste do usuário no Fedora confirmou a execução da r5 e avaliação visual da r6; não atribuir homologação à r7. Próxima ação: build e smoke reais em ambiente isolado, conflitos/ACL/restore, continuidade de acervo, MFA, portabilidade e quota.

## Checkpoint local r8

A r8 acrescenta diretório de grupos em cards, inspeção administrativa de metadados somente leitura e auditada, fotos privadas e editor contínuo por linhas. Ver [entrega r8](ENTREGA_LOCAL_R8.md) e [contrato r8](../DESIGN/INTERACOES_R8.md). Nenhuma alteração remota. Validação integrada Laravel/PostgreSQL, build Vite e backup/restore com avatares pendentes; não declarar release ou finalizar o roteiro Alpha por esta revisão.

## Checkpoint local r11 — 13/12/2026

Baseline `Cianita-Local-r10.zip`, SHA-256 `f701a6d721daf733facd8c9c9a253e7b44f43d2f7b387ebf12c43e297a42f1fe`. Trabalho isolado local, sem consultas remotas. [Entrega r11](ENTREGA_LOCAL_R11.md) e [contrato](../DESIGN/INTERACOES_R11.md) são a fonte vigente. Não reutilizar instrução histórica de consultar GitHub. A ausência de integração Laravel/PostgreSQL, Vite e recuperação impede homologação e ativação de descarte.

## Checkpoint local r12 — 13/12/2026

Baseline r11 adotada em teste pelo mantenedor, SHA-256 `c6a67c8872bff14795e626aeed5518037ff06fc5e597a225b2d2bf419eca7b17`. [Entrega r12](ENTREGA_LOCAL_R12.md) e [leitura](../DESIGN/LEITURA_MARKDOWN_R12.md). Sem GitHub/Codex, sem migração ou alterações de lockfiles. Não declarar homologação do runtime nem recuperar/destruir dados com base no teste de CSS.

## Checkpoint local r13 — 13/12/2026

Baseline r12 adotada pelo mantenedor, SHA-256 `8d7d69cc75a884db4e3521255eb4e848362066a60120b15943228d40c80bd3fd`. [Entrega r13](ENTREGA_LOCAL_R13.md), [contrato](../DESIGN/NAVEGACAO_E_ICONOGRAFIA_R13.md). Execução `2026-12-13_12-02-44__validacao__r13`. Sem GitHub/Codex, schema novo, alteração de lockfiles ou deploy. A antiga escala de ícones e limites agregados do grafo foram substituídos. Integração e recuperação pendentes.

## Checkpoint local r15 — 14/12/2026

Baseline r14 cumulativa (r13 confirmada no host). Imagens e referências de documentos/títulos implementadas, tipagem de seleção e ícones corrigidos; corpus privado inspecionado apenas localmente. Testes puros e CSS executados; Laravel/Vite/Docker/PG/Redis e backup/restore ainda bloqueiam homologação. Sem repositório remoto. [Entrega r15](ENTREGA_LOCAL_R15.md).

## Checkpoint local r16 — 14/12/2026

Baseline cumulativa r15, SHA-256 `b33006541949ba83b87f6b4090a2af4c5cb187be4994eeef3e17243bb36902b8`; versão efetiva no host não confirmada nesta solicitação. Correção da abertura em leitura e invalidação de respostas. [Entrega](ENTREGA_LOCAL_R16.md). Execução `2026-12-14_09-25-44__validacao__r16`. Sem GitHub/Codex, alteração de schema ou deploy. Build e integração pendentes.

## Checkpoint local r17 — 14/12/2026

Baseline cumulativa r16, SHA-256 `407c385abbaefd1fac83992e81b295b109206a19aff026ebcfaea7cc8cbe88a5`; adoção no host não confirmada. Título reativo do navegador e títulos Blade, sem schema, deploy ou alterações remotas. [Entrega](ENTREGA_LOCAL_R17.md). Execução `2026-12-14_09-28-25__validacao__r17`. Gates de integração/recuperação preservados.

## Checkpoint local r18 — 14/12/2026

Baseline cumulativa r17, SHA-256 `71d2dd8d355a6bbd4534469a2de77f512ad7460d7247154e24588203889576f4`, pacote verificado; versão exata em execução no host não comprovada. Ajuste CSS do painel e título de revisão na ajuda/Sobre, sem alteração de backend, schema, locks ou deploy. Execução `2026-12-14_09-34-34__validacao__r18`. [Entrega](ENTREGA_LOCAL_R18.md). Gates anteriores preservados.

## Checkpoint local r19 — 14/12/2026

Baseline cumulativa r18, SHA-256 `25798279b8e9823c543077d161922d95e39ae9b2c5fbd07996ff4d293c03957a`, conferido; execução no host não confirmada. Alteração local de ordem e geometria da barra de ferramentas do cofre, sem backend/schema/deploy. Execução `2026-12-14_09-44-14__validacao__r19`. [Entrega](ENTREGA_LOCAL_R19.md). Gates anteriores preservados.

### Revisão local r20 — 14/12/2026

Baseline r19 `08007087de6f18badb8446d7ab10256bf6c64cf23465058d3a61dcdb898d93c4`; preservada. Bloqueio de edição e senha por nota com migration aditiva; [ADR 0019](../DECISOES/0019-protecao-individual-notas.md). 109 testes frontend e 214 arquivos PHP lint aprovados; backend, build e recuperação não homologados. Próximo gate: ensaio em laboratório independente, não upgrade nem expurgo. [Entrega](ENTREGA_LOCAL_R20.md).

### Revisão local r21 — 14/12/2026

Baseline cumulativa r20 `4e54c12a3e86ffbfe2c5f57801b3fcb62cbbff9a6d8586d0fcd4668ed918ea0b`, conferida e preservada; execução no host não confirmada. Menu coletivo de abas, somente frontend, sem mudança de schema, locks ou deploy. Execução `2026-12-14_09-54-22__validacao__r21`. [Entrega](ENTREGA_LOCAL_R21.md). Gates de recuperação da r20 preservados.

## Checkpoint local r22 — 14/12/2026

Baseline adotada `Cianita-Local-r21.zip` SHA-256 `e9ac8ae0853a9442455be102016c54f3f504b316dfa23d6e86c84844d6bb3712`, preservada. Implementação de edição interpretada por trecho/célula, cópia de blocos, centralização de grupo, prévia adaptativa, ZIP multipart com staging. Correção de sintomas observados; causa da falha específica no host não comprovada sem log HTTP; `vault-dispositivos` indisponível. [Entrega r22](ENTREGA_LOCAL_R22.md). Sem migration nova ou alteração de dependências. Gates de build, integração, segurança e recuperação continuam pendentes; seguir modo local ZIP, sem GitHub/Codex.

### Revisão local r23 — 14/12/2026

Baseline adotada r22 `6649dc1426590c813cd5523d9353ed56555013028128728659a31b74986902f2` conferida; correções de interface sem schema/locks/backend. Execução `2026-12-14_10-41-25__validacao__r23`. [Entrega](ENTREGA_LOCAL_R23.md). Sem homologação; preservar gates anteriores e instâncias independentes.

### Revisão local r24 — 15/12/2026

Baseline adotada r23 `865a427962879a5bcb72942aae668980bb58c9489034da4995a97adf2a1375ae`, execução `2026-12-15_10-30-03__validacao__r24`. Ajustes editoriais sem schema/backend/locks; [entrega](ENTREGA_LOCAL_R24.md). Sem homologação, preservar instâncias e gates anteriores; não consultar GitHub.

### Revisão local r25 — 15/12/2026

Baseline adotada r24 `532f68d0f4725d65452aad48e2ce41fe3f1da6f3321ac87b0d22fe74d1cd5570` conferida e preservada. Execução `2026-12-15_10-50-46__validacao__r25`. Menu contextual, colapso e geometria de código; [entrega](ENTREGA_LOCAL_R25.md), sem backend/schema/locks. Gates anteriores pendentes. Não consultar GitHub/Codex.

### Revisão local r26 — 15/12/2026

Baseline r25 `174f0ecb8a209e695082b1ce30003a9276091668f86533c2b4490ebdc71d5f5e` conferida e preservada. Mudança operacional isolada em CSS da seta. Pesquisa v0.2 preservada; [guia v0.3](../DESIGN/PADROES_DESIGN_WEB_V03.md) concilia as decisões anteriores. [Entrega r26](ENTREGA_LOCAL_R26.md), sem backend/schema/locks. Gates anteriores pendentes. Não consultar GitHub/Codex.

### Revisão local r28 — 15/12/2026

Baseline r26 enviada pelo mantenedor, SHA-256 `605ed094d26585cd526a604d18de6f8688c00d09b6b1e549d62b9e7631d11df8`. Integra regras e segurança recebidas, sem mudança operacional. [Auditoria](AUDITORIA_INTEGRADA_R28.md), ID `2026-12-15_11-24-31__auditoria__r26`. r27 mencionada nas fontes não foi recebida como ZIP; r28 evita colisão. Backup bloqueado, testes parciais, nenhuma homologação. Próximo gate: reparar contrato de recuperação em ambiente PG17/FS real, sem expurgo.
