# Matriz de homologação integrada — tarefa 21

**Estado r31: BLOQUEADA.** [CX-NAV-31](DESIGN/BARRA_DE_ENDERECO_R31.md) implementado experimentalmente, testes unitários/transportes controlados não comprovam integração. Nenhum requisito promovido.

**Estado r30: BLOQUEADA.** [Correção pontual do build](DESENVOLVIMENTO/ENTREGA_LOCAL_R30.md); nenhum requisito promovido.

**Estado r29: BLOQUEADA.** [Evidências delimitadas da implementação parcial](DESENVOLVIMENTO/ENTREGA_LOCAL_R29.md); não promover requisitos com base em testes Node ou sintaxe PHP.

**Vigência r28:** a matriz histórica abaixo é preservada, não revalidada como estado atual. A [auditoria r28](DESENVOLVIMENTO/AUDITORIA_INTEGRADA_R28.md) registra evidências do ZIP r26 e mantém homologação BLOQUEADA. Fluxos locais de árvore, ACL, busca, importação, exportação e lixeira têm implementação experimental posterior à matriz; nenhum estado é promovido sem teste integrado.

**Referência auditada:** `c41a6e2f91c474581c884982887b13442016f35d` (develop), 28/11/2026 UTC. **Resultado: BLOQUEADA.** Candidata `1.0.0-alpha.1` é meta, não versão publicada ou aprovada. Fontes: [requisitos canônicos](ESCOPO_E_REQUISITOS.md), [baseline ERS 0.1](BASELINE_ERS_001.md), [relatório de homologação](DESENVOLVIMENTO/HOMOLOGACAO_ALPHA.md). Evidências históricas preservadas; escopo e decisões conciliados pela [ADR 0013](DECISOES/0013-baseline-e-politica-alpha.md). DECIDIDA significa direção, PARCIAL em decisão indica condições pendentes, não implementação. VERIFICADO-LAB significa comportamento delimitado por ensaio, não aprovação formal, nem validação NAS. PARCIAL inclui código ativo incompleto; POC indica regra/ensaio sem fluxo operacional completo; PENDENTE sem implementação suficiente; DIFERIDO apenas P2/P3; PROPOSTA, PARCIAL ou DECIDIDA para decisões. Nenhum resultado de laboratório autoriza release.

| ID | Prioridade | Estado | Evidência delimitada | Lacuna / condição |
| --- | --- | --- | --- | --- |
| RF-01 | P1 | VERIFICADO-LAB | #19/#35; login, CSRF, throttle, logout e replay HTTP | Validação de ambiente alvo |
| RF-02 | P1 | VERIFICADO-LAB | CLI provisiona conta, sem autorregistro; smoke #12/#36 | Administração web não faz parte do RF vigente |
| RF-03 | P1 | VERIFICADO-LAB | VaultController, VaultAndNoteTest e smoke | Sem espaços de grupo |
| RF-04 | P0 | PARCIAL | #23/#24; Policies e papéis diretos, revogação HTTP | ACL granular, gestão e concorrência #6 |
| RF-05 | P0 | PARCIAL | #13/#18; journal, 409, SIGKILL e arquivos imutáveis | Migração legada, fsync e commit incerto #3 |
| RF-06 | P1 | PARCIAL | #13; archive/restore backend | Restauração na interface |
| RF-07 | P1 | PARCIAL | #21/#24; convites PoC e listagem de acesso direto | Gestão, revogação e auditoria #6 |
| RF-08 | P1 | PARCIAL | #25/#26; texto simples/abas e PoC preview | Preview ativo, atalhos e auditoria acessibilidade |
| RF-09 | P1 | POC | #22/#27; árvore, metadados e referências candidatas | Persistência e operações reais |
| RF-10 | P1 | POC | #28–32; triagem, Range, sandbox e leitores isolados | Upload/download e cotas operacionais |
| RF-11 | P1 | POC | #34; ZIP real/manifesto e roundtrip externo sintético | Importação/exportação na instância #5 |
| RF-12 | P1 | POC | #33; FTS PostgreSQL temporária autorizada | Busca básica operacional obrigatória; texto documental P2 |
| RF-13 | P0 | PARCIAL | #36; dump/FS e restore em volumes novos | Host limpo independente, retenção, RPO/RTO #4 |
| RF-14 | P2 | DIFERIDO | ADR 0003, sem API externa | Tokens e escopos #7 |
| RF-15 | P2 | DIFERIDO | ADR 0003, sem webhooks | HMAC, idempotência e n8n #7 |
| RF-16 | P1 | PARCIAL | #35; readiness e sinais candidatos | Auditoria, filas, alertas e backup periódico |
| RF-17 | P1 | POC | #35; TOTP/recuperação em memória | Fluxo HTTP, persistência, revogação |
| RF-18 | P3 | DIFERIDO | #25; temas básicos, tarefa 23 grafo candidato | Grafo/offline diferidos; temas P1 avaliados em CX-RF-17/RP-03 |
| RNF-01 | P0 | PARCIAL | #19/#23/#33/#36; testes negativos de cofre | Jobs, ACL de pastas, downloads e busca ativa #6 |
| RNF-02 | P0 | PARCIAL | #35; projeção candidata sem payload | Redação de todas as camadas e auditoria |
| RNF-03 | P0 | PARCIAL | #13/#18; 409, SIGKILL e publicação Linux isolada | Crash físico, disco cheio e legado #3 |
| RNF-04 | P0 | PARCIAL | #11/#20; locks, digests e auditorias; pin PG nesta tarefa | Build não provado bit a bit, SBOM/scan imagens |
| RNF-05 | P1 | VERIFICADO-LAB | #35/#36; Compose, portas privadas e smoke | NAS/arm64 e ambiente externo não executados |
| RNF-06 | P1 | POC | #34; roundtrip ZIP independente | Exportação real fora da aplicação #5 |
| RNF-07 | P0 | PARCIAL | #36; restore pareado no mesmo runner | Host distinto, RPO/RTO e backup externo #4 |
| RNF-08 | P0 | PARCIAL | #35; CSP, CSRF, cookies, TLS direto e origem | Proxy HTTPS remoto, MFA e demais superfícies |
| RNF-09 | P1 | PARCIAL | #25; navegador, teclado, 320/390px, contraste amostral | Auditoria ampla de acessibilidade e leitores |
| RNF-10 | P0 | PARCIAL | #36; rollback migration sintética real | Upgrade entre builds e recuperação host #3/#4 |
| RNF-11 | P1 | PARCIAL | LICENSE, composer e THIRD_PARTY preservados | Inventário transitivo e SBOM final |
| RNF-12 | P0 | VERIFICADO-LAB | #35; no-store e testes HTTP no núcleo | Revalidar novos endpoints antes da ativação |
| CX-RF-01 | P1 | PENDENTE | CLI/cofres atuais #19; sem entidade espaço | D01; espaço pessoal único |
| CX-RF-02 | P1 | POC | #21; governança de grupo pura | D01; transação grupo/espaço |
| CX-RF-03 | P1 | POC | #22; LogicalTree e ciclos/colisões | Árvore persistente e mutações |
| CX-RF-04 | P1 | PARCIAL | #19; CreateUserCommand e sessão | D01; gestão/desativação e recuperação |
| CX-RF-05 | P0 | VERIFICADO-LAB | #19/#35; smoke HTTP, fixação, CSRF, throttle e logout | Escopo ainda proposto; host alvo |
| CX-RF-06 | P1 | POC | #35; SecondFactorCandidate | Recuperação senha/MFA operacional e concorrência |
| CX-RF-07 | P1 | POC | #21; convites e ciclo de vida em memória | D01; convite real, grupo privado |
| CX-RF-08 | P0 | POC | #21; último titular e transferência candidata | D01; persistência e auditoria |
| CX-RF-09 | P0 | POC | #21/#23; snapshots de conta inativa | Desativação persistente e preservação autoria |
| CX-RF-10 | P0 | PARCIAL | #23/#24; cofre privado e papéis diretos | D02; ACL por pasta/grupo |
| CX-RF-11 | P0 | PARCIAL | #23; AclCandidate e Policy atual | Delegação real e trilha |
| CX-RF-12 | P0 | POC | #23; herança, escopo, negar padrão | D02; persistência, concorrência |
| CX-RF-13 | P0 | PARCIAL | #19/#23/#33/#36; revogação direta e FTS temporária | Jobs, tokens, previews, exportação e cache |
| CX-RF-14 | P0 | POC | #22/#23/#27; árvore/audiência/prévia | Movimento transacional real |
| CX-RF-15 | P1 | PARCIAL | #24; interface do próprio acesso | Gestão dos grants, auditoria |
| CX-RF-16 | P1 | PARCIAL | #25; interface existente em PT-BR | Administração/leitores/erros futuros |
| CX-RF-17 | P1 | PARCIAL | #25; três temas, contraste selecionado e preferência por conta | Auditoria completa e integração |
| CX-RF-18 | P1 | PARCIAL | #25; abas, filtro de títulos, mobile e teclado | Árvore/breadcrumb/busca autorizada |
| CX-RF-19 | P1 | PARCIAL | #13/#26; fonte exata e preview candidato | Preview ativo e restauração UI |
| CX-RF-20 | P0 | PARCIAL | #13/#26; versão 409 e estado de conflito candidato | Recuperação durável de rascunho e legado |
| CX-RF-21 | P1 | POC | #26/#27; Markdown GFM e frontmatter limitado | Integração editor e corpus |
| CX-RF-22 | P1 | POC | #27; aliases, backlinks e grafo candidato | Resolução persistente autorizada |
| CX-RF-23 | P1 | POC | #27; tags/propriedades/invalidação | Índice real e prévia de mudanças |
| CX-RF-24 | P2 | DIFERIDO | #27 e tarefa 23; grafo, outline e favoritos candidatos com interface de laboratório | P2, D08 e ACL granular não aprovadas; persistência e UI ativa pendentes |
| CX-RF-25 | P1 | POC | #28; OriginalPublicationCandidate e Range | Acervo persistente, download/hash |
| CX-RF-26 | P1 | POC | #30–32; leitores PDF/DOCX/XLSX em laboratório | Integração autorizada e acessibilidade |
| CX-RF-27 | P1 | POC | #29; PreviewJobCandidate e staging | Worker/idempotência e estado real |
| CX-RF-28 | P0 | POC | #28/#31/#32; MIME/OOXML/limites candidatos | Scanner, upload, cotas e ZIP hostil completo |
| CX-RF-29 | P0 | POC | #28/#29; quarentena candidata | Política/scanner e falha real |
| CX-RF-30 | P0 | POC | #29/#31/#32; sandboxes descartáveis | Conversor operacional, timeout/recursos |
| CX-RF-31 | P0 | POC | #28–32; checagens de escopo/versão/hash | ACL/Range/revogação real |
| CX-RF-32 | P1 | POC | #30–32; rejeições e estados candidatos | Erros HTTP/UI PT-BR e política |
| CX-RF-33 | P1 | POC | #33; FTS temporária e revogação em PG | Busca real e modelo integral; D08 |
| CX-RF-34 | P2 | DIFERIDO | #33 e tarefa 22; projeção de texto e FTS temporária em ensaios separados | P2; acervo, fila, ACL granular e extração documental operacional |
| CX-RF-35 | P1 | POC | #34; ZIP real, limites e colisões | Importação/pasta e preview real #5 |
| CX-RF-36 | P1 | POC | #34; roundtrip ZIP externo | Roundtrip em instância e originais #5 |
| CX-RF-37 | P0 | POC | #34; ticket e revogação candidatos | Download HTTP e concorrência #5 |
| CX-RNF-01 | P0 | PARCIAL | #23/#33/#36; isolamento e ACL direta | Grupo/pasta, busca, jobs e originais ativos |
| CX-RNF-02 | P0 | PARCIAL | #35; TLS direto, cookies, CSP e no-store | Proxy real e acesso remoto bloqueado |
| CX-RNF-03 | P0 | PARCIAL | #35; eventos allowlist candidatos | Logs integrados/retention e revisão de todas as camadas |
| CX-RNF-04 | P0 | PARCIAL | #11/#20/#35; locks e digests | SBOM, varredura e licenças completas |
| CX-RNF-05 | P1 | PARCIAL | #25; foco, teclado, mobile e contraste amostral | Auditoria WCAG, leitores e zoom |
| CX-RNF-06 | P1 | PARCIAL | #35; login/assets em rede interna isolada | Jornadas integrais offline e leitores |
| CX-RNF-07 | P1 | PARCIAL | #18/#28; /dev/full isolado e capacidade candidata | Saturação real de volume/cotas |
| CX-RNF-08 | P1 | PARCIAL | #36; tempos de fixture; amostra de recursos nesta tarefa | Carga representativa e metas do operador |
| CX-RNF-09 | P0 | PARCIAL | #36; captura pareada e manifesto v2 | Destino off-host e criptografia |
| CX-RNF-10 | P0 | PARCIAL | #36; restore de núcleo em projetos novos | Host independente e acervo ampliado |
| CX-RNF-11 | P0 | PARCIAL | #36; migration sintética e rollback PG | Upgrade real entre builds |
| CX-RNF-12 | P1 | PARCIAL | #35; readiness e classificação de sinais | Métricas contínuas, alertas, backup e filas |
| CX-RNF-13 | P1 | POC | #35; evento e acesso restrito candidatos | Auditoria persistente e retenção |
| T01 | — | PARCIAL | VaultAndNoteTest, NoteConsistencyTest, ACL/FTS candidatos #23/#33 | Pasta/grupo, busca e arquivos ativos |
| T02 | — | PARCIAL | Revogação direta HTTP, FTS temporária, ticket candidato #19/#33/#34/#36 | Revogação concorrente preview/export/job |
| T03 | — | PARCIAL | 409 no HTTP e draft-candidate.test.mjs #26 | Rascunho recuperável na interface integrada |
| T04 | — | PARCIAL | SIGKILL PG, /dev/full isolado e hashes #13/#18 | Disco cheio controlado, commit incerto e legado; queda física pós-alpha |
| T05 | — | PARCIAL | Triagem, ZIP/OOXML, sandbox e leitores sintéticos #28–34 | Upload real, scanner, corpus hostil integral |
| T06 | — | PARCIAL | ZIP PHP/Python roundtrip #34 | Instância limpa com pastas/links/originais |
| T07 | — | PARCIAL | Restore pareado PG/FS/ACL e rollback #36 | Restore independente controlado e acervo; host físico/RPO/RTO pós-alpha |
| T08 | — | PARCIAL | Navegador real e PDF/DOCX/XLSX separados #25/#30–32 | Leitores integrados, acessibilidade ampla |
| T09 | — | PARCIAL | Locks, Compose, readiness, TLS direto e rede isolada #35/#36 | Runtime integral offline, proxy e auditoria em laboratório; host alvo pós-alpha |
| D01 | — | DECIDIDA | ADR 0013; evidências históricas mantidas na baseline | Modelo e migração 05–07; #6 |
| D02 | — | DECIDIDA | ADR 0013; evidências históricas mantidas na baseline | ACL/revogação transacional 08–09; #6 |
| D03 | — | PARCIAL | ADR 0013; evidências históricas mantidas na baseline | Licenças, corpus, fidelidade e sandbox 12–16 |
| D04 | — | PARCIAL | ADR 0013; evidências históricas mantidas na baseline | Medir limites laboratoriais; host pós-alpha |
| D05 | — | PARCIAL | ADR 0013; evidências históricas mantidas na baseline | Retenção e descarte supervisionado; sem expurgo primário |
| D06 | — | PARCIAL | ADR 0013; evidências históricas mantidas na baseline | Restore independente e medições; RPO/RTO físicos após publicação |
| D07 | — | DECIDIDA | ADR 0013; evidências históricas mantidas na baseline | Licenças/atribuições 23; sem relicença |
| D08 | — | DECIDIDA | ADR 0013; evidências históricas mantidas na baseline | RF-12 P1; temas CX-RF-17 P1; aceite 05–24 |

Revisão obrigatória a cada mudança de escopo ou estado. Alterar evidências com SHA/run e aprovação quando aplicável; não apagar IDs ou reduzir prioridade para obter verde. As referências #NN são PRs/ issues identificadas no relatório; o verificador testa a integridade da matriz, não valida a execução do produto nem aprova decisões.

## Gates complementares (97 IDs históricos preservados)

| ID | Gate | Estado | Rastreabilidade | Lacuna |
| --- | --- | --- | --- | --- |
| RP-01 | WEB | BLOQUEADO | RF-01–04/07/09/17, CX-RF-01–15, T01/T02 | Gestão/ACL granular |
| RP-02 | WEB | BLOQUEADO | RF-08, RNF-09, CX-RNF-05/08, T03/T08 | UX e desempenho |
| RP-03 | WEB | BLOQUEADO | RF-08/09/18, CX-RF-16–23, T08 | Workspace, temas e editor |
| RP-04 | WEB | BLOQUEADO | RF-10/11/13, CX-RF-25/28/35–37, T01/T05/T06/T07 | Roundtrip usuário/cofre/pasta |
| RP-05 | WEB | BLOQUEADO | RNF-02/04/10/11, T09, #9 | Engenharia, CI e governança |
| RP-06 | WEB | BLOQUEADO | RNF-05/08/12, CX-RNF-02/06, T09 | HTTPS/proxy e protocolos |
| RP-07 | MOBILE | PLANEJADO | MOB-01–05 | Android/API própria |
| MOB-01 | MOBILE | PLANEJADO | RP-07, T08 como referência | Kotlin, temas, acessibilidade |
| MOB-02 | MOBILE | PLANEJADO | RP-07, RNF-08 | LAN/VPN e HTTPS |
| MOB-03 | MOBILE | PLANEJADO | RP-07, RF-04/05, T01–03 | API, ACL e concorrência |
| MOB-04 | MOBILE | PLANEJADO | RP-07, RNF-04/10 | APK assinado e upgrade |
| MOB-05 | MOBILE | PLANEJADO | RP-07, RNF-01/02/08 | Segurança de conteúdo |

Todos P0/P1 aplicáveis, T01–T09 e RP-01–06 são gate web. RP-07/MOB não bloqueiam web. Critérios exclusivamente físicos permanecem NÃO EXECUTADOS e bloqueiam estabilidade; não dispensam equivalentes controlados. Alpha BLOQUEADA até 24; estável BLOQUEADO até homologação física e promoção autorizada.

### Adendo 00A — evidência incremental

A [fundação visual](DESIGN/README.md) acrescenta testes de contraste, temas, estado, teclado e reflow das telas existentes, sujeitos à CI do PR e pós-merge. A matriz conserva os estados de homologação e prioridades anteriores: a evidência isolada não encerra T08 nem os requisitos relacionados; zoom real, leitor de tela e avaliação integrada permanecem pendentes. Nenhuma promoção de gate alpha ou estável.

## Evidência complementar — tarefa 01

RNF-03/04/05/10/11, CX-RNF-02/03/04/06/11 e T04/T09: [ADR 0015](DECISOES/0015-bootstrap-seguro.md), validação de plataforma, contexto Docker e preservação sintética no preflight; conferir CI final. Não alterar classificação de requisitos, não declarar restore/upgrade ou host físico homologados.

## Evidência complementar — tarefa 02

RF-13, RNF-03/07/10, CX-RNF-09/10/11, T04/T07/T09: comandos operacionais e guard de captura/restore do núcleo, manifesto HMAC e schema registrado, ensaio de falhas e restore entre runners (ADR 0016). Status de verificação condicionado ao SHA e logs dos dez jobs; preservar PARCIAL enquanto faltar evidência crítica. Não confundir ponto recuperado sintético com RPO/RTO físico, nem mesmo commit com upgrade entre builds. #4 permanece para acervo ampliado, política de retenção, destino físico e homologação.

## Evidência complementar — tarefa 03

RF-04/05, RNF-01/02/03/10, CX-RF-13/20, CX-RNF-01/03/07/11, T01–T04/T07: [ADR 0017](DECISOES/0017-journal-duravel-autorizado.md), publicação durável local, serialização/epoch, autoria, idempotência, constraints, resolução e restore core-v2. Classificações permanecem PARCIAL enquanto faltar migração legada, durabilidade física, ACL ampliada ou gates integrais. Evidência depende dos resultados do SHA real.

Tarefa 04 (parcial): RF-05/06/13, RNF-03/07/10, CX-RF-19/20, CX-RNF-09–11 e T03/T04/T07 — inventário offline autenticado e dry-run; sem aplicação, schema de baseline, prova de restauração do snapshot específico ou fluxo pós-migração. Sem promoção de status; #3/#4 e alpha continuam bloqueados.

Evolução tarefa 04: operação baseline, core-v3/v4, aplicação com comprovante e checkpoint; ensaios PostgreSQL, ACL e restore independente pós-edição adicionados, condicionados à CI. RF-05/06/13, RNF-03/07/10, CX-RF-19/20, CX-RNF-09–11, T03/T04/T07 permanecem PARCIAL até gates completos. Não marcar #3/#4 encerradas por antecipação.

### Atualização da tarefa 05 — 11/12/2026

Tarefa 05 — PARCIAL. RP-01/T01/T02 e RF-01/02/03/04/07: PHP e suíte PostgreSQL direcionada aprovados no head 581a028, DDL/backfill medidos no run 48864911200; regressão posterior do harness FTS corrigida, smoke Docker/E2E e restore independente integral do novo schema não comprovados. Não homologar por evidência intermediária.

### Atualização da tarefa 06 — 11/12/2026

05 integrada em develop 01ccaf899a4745bd1d40c25edf4e359eeb7b6121, CI 48868765079 11/11, restore e Docker reexecutado. 06: RP-01/T01/T02 e RF-03/04/07, CX-RF-02/07/08/09/13, CX-RNF-01/13 PARCIAL; DDL core-v5 medido, grupo/convite/associação e testes implementados, checks finais não confirmados. Não fechar #6 ou avançar 07 antes do gate.

### Evidência 06/07 — 11/12/2026

06 integrada #53, develop 1e148beae42241f7bc78c9e42cc49ea1d2fe928c; 07 PARCIAL, RF-09/RNF-01/03/06, CX-RF-03/10/14/22/23, CX-RNF-01, RP-01/T01/T06. DDL e filtro PostgreSQL 50 testes/545 assertions aprovados no run 48895751479; ainda sem comprovação de todos os checks no SHA final. Não fechar #6, não promover gate alpha.

### Tarefa 08 — evidências incrementais

PR #56 integrada em 1629fe5f1f45ddd095f386b6edb026c7f7a41dd3, CI pós-merge 48900920899 11/11 aprovada. PR #57 implementa ACL granular. CI 48903336384 head 2986f8ccf181f13d82ce89f60dc3ac369d9e28fb: 578 PHP/2121 assertions, 54 PG/633 assertions, integração concorrente 1/10, SIGKILL e frontend aprovados. E2E e restore do head final ainda pendentes de evidência. RF-04/07, CX-RF-10–14 e T01/T02 permanecem PARCIAL até conclusão dos gates. #6 não fechada.


## Evidência local r4 — sem alteração de gate

CX-RF-18/19/20 e RF-05/08: catálogo inicial, menu contextual, indicador e consulta de histórico de conteúdo do titular implementados localmente; CX-RF-36/37 e RF-11: importação pasta/ZIP Markdown e exportação limitadas. Ensaios Vue com API simulada, testes backend novos pendentes; não classificar como VERIFICADO-LAB integrado ou aceite T01/T02/T03/T06/T08. Ver [relatório r4](DESENVOLVIMENTO/ENTREGA_LOCAL_R4.md).

## Delta local r5 (não equivale a evidência de homologação)

RP-02/03 e RF-03/04/06/08/09/16: gerenciador e workspace separados, lixeira e medição lógica de Markdown; validação sintética do frontend. RNF/CX de quota, isolamento, recuperação e produção permanecem bloqueados; novos endpoints exigem integração PostgreSQL. Não elevar status da matriz pela captura de interface. [Relatório](DESENVOLVIMENTO/ENTREGA_LOCAL_R5.md).

## Revisão local r12

RF-08/09/18, CX-RF-21/22/23 e CX-RNF-05: apresentação de frontmatter, callouts, tabela e SVG em código; 22 asserções da projeção PHP, 86 testes frontend e 144 asserções de layout delimitadas. Testes Feature/PHPUnit/PG, Vite, corpus real e acessibilidade assistiva pendentes; manter status de homologação anterior. [Entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R12.md).

## Revisão local r13

CX-RF-18/22/24: código candidato sem teto agregado do grafo e com abertura explícita de pastas; SVG uniforme. Testes TS para 65/282/1000/10000 nós e ensaio sintético de componente não homologam o endpoint. T01/T02/T08 e gates integrados permanecem pendentes. [Entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R13.md).

### Revisão local r15

RF-08/09/10/11: avanço experimental em leitura de anexos e navegação. Evidência de resolução pura e CSS não substitui gates T01/T06, ACL HTTP, build ou recuperação. Estados e prioridade permanecem sem promoção. [Entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R15.md).
