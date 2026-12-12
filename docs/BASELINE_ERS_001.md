# CIANITA-ERS-001 — baseline candidata e rastreabilidade

**Revisão:** 0.1, proposta de 28/11/2026. **Estado:** baseline histórica candidata, direção conciliada pela [ADR 0013](DECISOES/0013-baseline-e-politica-alpha.md); não substitui [requisitos canônicos](ESCOPO_E_REQUISITOS.md), não homologa produção. Fonte: PDF `Cianita_Especificacao_de_Requisitos_v0.1.pdf`, 21 páginas, SHA-256 `cfb44f1e436647e4c4cb5924620526ff8c6f2af94e2ddceab8cdaeb4b26bd2f7` (conferido no arquivo de origem). Esta nota é síntese rastreável; preservar o PDF original no acervo de engenharia. Não incluir anexos privados no Git.

## Baseline verificada

Referência consultada: [develop 2f639da9611b92c0ec5e5d303b64cc27963a0c90](https://github.com/caiotomaza/cianita/commit/2f639da9611b92c0ec5e5d303b64cc27963a0c90). [CI 43769686204](https://github.com/caiotomaza/cianita/actions/runs/43769686204): php, frontend, docker e postgres-integrity concluídos com sucesso. [PR #11](https://github.com/caiotomaza/cianita/pull/11) e [CI](https://github.com/caiotomaza/cianita/actions/runs/43766846427) comprovam locks/auditorias/build; [PR #12](https://github.com/caiotomaza/cianita/pull/12) smoke autenticado; [PR #13](https://github.com/caiotomaza/cianita/pull/13) e [CI](https://github.com/caiotomaza/cianita/actions/runs/43769401899) comprovam ensaio PostgreSQL e SIGKILL em runner descartável. Não comprovam fsync, falha elétrica, disco cheio, migração legada ou restore em host limpo.

Manifestos: PHP ^8.3, Laravel ^13.17, runtime/CI PHP 8.4, Vue ^3.5, TypeScript ^5.9, Vite ^7, CI Node 22; Compose PostgreSQL 17/Redis 7 por digest, FrankenPHP. Lockfiles presentes: Laravel 13.42.0, PHPUnit 12.5.44, Pint 1.32.3, Vue 3.5.45, Vite 7.3.8, TypeScript 5.9.3, vue-tsc 3.3.14 (versões resolvidas consultadas no SHA inicial). Ressalva: serviço PostgreSQL do job postgres-integrity usa tag 17-alpine sem digest; alinhar em mudança CI controlada, sem atualização indiscriminada. Reprodutibilidade das entradas não equivale a identidade bit a bit. Sem alteração de AGPL-3.0-only.

## Decisões originalmente pendentes (p. 20)

Registro histórico; vigência delimitada na [ADR 0013](DECISOES/0013-baseline-e-politica-alpha.md).

| ID | Proposta / conflito | Condição de aceite |
| --- | --- | --- |
| D01 | Acervo como finalidade do cofre; espaços pessoais/coletivos agrupam cofres | Aprovar modelo e titularidade/migração antes de criar entidades |
| D02 | ACL aditiva por cofre/pasta; sem deny por pasta no MVP; administrador da instância sem leitura implícita | ADR de herança, delegação, revogação, cálculo de audiência; testes negativos |
| D03 | PDF.js, LibreOffice local e parser OOXML como candidatos | PoC de fidelidade, licenças, corpus benigno/hostil e sandbox |
| D04 | Cotas, limites de upload/descompressão, páginas/células, tempo e concorrência | Medir e aprovar limites no host alvo |
| D05 | Retenção, lixeira, histórico, logs, derivados e descarte supervisionado | Aprovar política; preservar originais e órfãos até então |
| D06 | RPO/RTO, NAS/CPU, capacidade, HTTPS/VPN, backup independente | Operador define objetivos e mede restauração |
| D07 | Preservar AGPL-3.0-only, vigente; eventual mudança somente em decisão separada | Nenhuma relicença nesta tarefa; observar seção 13 |
| D08 | Temas, grupos, leitores e busca básica P1; grafo e texto documental P2 | Aprovar alteração de escopo/prioridades; RF-12 P2 e RF-18 P3 continuam vigentes |

A matriz de acesso da p. 8 é **alvo proposto**: P proprietário, A administrador delegado, E editor, L leitor, I administrador da instância sem concessão. P/A/E/L leem e baixam; P/A/E editam, criam e arquivam/restauram; P e A com delegação explícita importam/exportam em lote e concedem/revogam; só P transfere/exclui cofre. I administra instância, sem acesso automático ao conteúdo. Não é DRM nem E2EE; root/operador tem acesso técnico. A topologia da p. 14 propõe conversor isolado sem credenciais, rede ou acesso global ao storage; não é serviço existente. Preservar monólito modular.

## Matriz de conciliação (pp. 5–17)

Mapeamento **proposto** muitos-para-muitos; “—” indica requisito novo sem equivalente direto. Todos os CX permanecem PROPOSTOS, inclusive quando existe comportamento parcial. Coluna de evidência descreve o código/CI da baseline, não aceite integral. T01–T09 são cenários futuros descritos abaixo. Número de issue/PR é referência relacionada, não comprovação de todo o CX. “Nova” significa backlog a conciliar, não issue criada. Prioridades são da ERS, sem alterar RF/RNF canônicos.

| CX | P | RF/RNF relacionados | Comportamento / aceite resumido | Evidência e estado atual | Teste de aceite | Issue/PR |
| --- | --- | --- | --- | --- | --- | --- |
| CX-RF-01 | P1 | RF-02, RF-03 | Espaço pessoal único; reexecução sem duplicação | CLI/cofres sem espaços; novo | Provisionar duas vezes | Nova |
| CX-RF-02 | P1 | RF-03, RF-07 | Grupo e espaço criados atomicamente | Sem grupos; novo | Rollback da criação | Nova |
| CX-RF-03 | P1 | RF-09 | Árvore aninhada; impedir ciclos/colisões | Sem árvore | T01/T06; ciclos | Nova |
| CX-RF-04 | P1 | RF-02, RF-17 | Administrar/desativar contas; CLI de recuperação; sessão revogada | CreateUserCommand; CLI parcial | T02; desativação | Nova |
| CX-RF-05 | P0 | RF-01; RNF-08 | Sessão, CSRF, throttle, regeneração e logout | routes/web.php; smoke #12; parcial | T01; fixação/CSRF/brute force | PR #12 |
| CX-RF-06 | P1 | RF-17 | Senha e 2FA; recuperação de uso único sem segredo em log | Sem 2FA/recuperação | T09; expiração/reuso | Nova |
| CX-RF-07 | P1 | RF-07 | Grupos/convites; acesso somente após aceite | Sem gestão de membros | T01/T02; convite | Issue #6 |
| CX-RF-08 | P0 | RF-04, RF-07 | Papéis de grupo; último proprietário e sucessão auditada | VaultPolicy; papéis cofre, parcial | T01/T02; último dono | Issue #6 |
| CX-RF-09 | P0 | RF-02, RF-07; RNF-01 | Desativação revoga acesso preservando autoria/dados | Sem ciclo de conta | T02; preservação | Nova |
| CX-RF-10 | P0 | RF-04, RF-07; RNF-01 | Compartilhar cofre/pasta; negar irmãos/ancestrais privados | VaultPolicy; cofre parcial | T01 | Issue #6 |
| CX-RF-11 | P0 | RF-04, RF-07 | Papéis/delegação; editor não concede acesso | VaultPolicy; owner/editor/viewer, parcial | T01; escalada | Issue #6 |
| CX-RF-12 | P0 | RF-04; RNF-01 | Herança de concessão; negar por padrão; grupo reavaliado | Sem ACL de pasta/grupo | T01/T02 | Issue #6 |
| CX-RF-13 | P0 | RF-07; RNF-01 | Revogação efetiva após commit, inclusive cache/jobs | Sem fluxo revogação | T02 | Issue #6 |
| CX-RF-14 | P0 | RF-09; RNF-01 | Movimentação autorizada origem/destino e audiência explícita | Sem árvore/movimento | T01/T06 | Nova |
| CX-RF-15 | P1 | RF-07, RF-16 | Tela de compartilhamento auditada sem link anônimo | Sem tela | T01/T02 | Issue #6 |
| CX-RF-16 | P1 | RF-08; RNF-09 | Interface PT-BR integral, sem traduzir conteúdo | App.vue parcial | T08 | Nova |
| CX-RF-17 | P1 | RF-18; RNF-09 | Claro/escuro/sistema, preferência persistida e contraste | App.vue escuro; sem seletor | T08 | Nova |
| CX-RF-18 | P1 | RF-08, RF-09, RF-12; RNF-09 | Explorador, abas, breadcrumb, teclado e mobile | App.vue básico | T08 | Nova |
| CX-RF-19 | P1 | RF-05, RF-06, RF-08 | Markdown, preview seguro, restauração, Unicode intacto | NoteController/NoteWriteService; restore backend | T03/T06/T08 | PR #13 |
| CX-RF-20 | P0 | RF-05; RNF-03 | Versão, 409 e rascunho comparável/recuperável | NoteConsistencyTest; 409, parcial | T03/T04 | Issue #3 / PR #13 |
| CX-RF-21 | P1 | RF-08, RF-09; RNF-08 | Markdown e frontmatter; parser limitado, corpus preservado | Sem preview/parser | T05/T06/T08 | Nova |
| CX-RF-22 | P1 | RF-09; RNF-01 | Links, aliases, backlinks autorizados e ambiguidade | Sem links resolvidos | T01/T06 | Nova |
| CX-RF-23 | P1 | RF-09 | Tags/propriedades; índice reconstruível; prévia de mudanças | Sem índice | T06; versão/ACL | Nova |
| CX-RF-24 | P2 | RF-18; RNF-01 | Grafo/outline/favoritos sem revelar nós privados | Sem grafo | T01/T08 | Nova |
| CX-RF-25 | P1 | RF-10; RNF-03 | Originais privados; download mantém SHA-256 | Sem documentos | T05/T08; hash | Nova |
| CX-RF-26 | P1 | RF-10 | Leitura PDF/DOCX/XLSX local sem editar | Sem leitores | T08; corpus | Nova |
| CX-RF-27 | P1 | RF-10, RF-16 | Estados de preview; erro preserva original e retry idempotente | Sem preview | T05/T08 | Nova |
| CX-RF-28 | P0 | RF-10; RNF-08 | Extensão/MIME/assinatura/estrutura/cota; rejeitar ZIP bomb e traversal | Sem upload | T05 | Nova |
| CX-RF-29 | P0 | RF-10; RNF-08 | Quarentena; scanner indisponível não libera | Sem quarentena | T05; scanner offline | Nova |
| CX-RF-30 | P0 | RF-10; RNF-01, RNF-08 | Conversor sem rede/segredos, limitado e isolado | Sem conversor | T05; timeout/egress | Nova |
| CX-RF-31 | P0 | RF-04, RF-10; RNF-01, RNF-12 | Preview por versão/hash; ACL na leitura/publicação | Sem preview | T02/T05 | Nova |
| CX-RF-32 | P1 | RF-10; RNF-02 | Erro PT-BR; rejeitar criptografados/incompatíveis sem stack trace | Sem leitor | T05/T08 | Nova |
| CX-RF-33 | P1 | RF-12; RNF-01 | Busca autorizada em nome/caminho/tags/texto; sem vazamentos | Sem busca | T01; trechos/contagens | Nova |
| CX-RF-34 | P2 | RF-12; RNF-01 | Texto documental em índice PG reconstruível e revogável | Sem índice | T02; reconstrução | Nova |
| CX-RF-35 | P1 | RF-11; RNF-08 | Importação com prévia/manifesto; sem sobrescrita/traversal | Sem importação | T05/T06 | Issue #5 |
| CX-RF-36 | P1 | RF-11; RNF-06 | ZIP com originais/estrutura/hash; roundtrip limpo | Sem exportação | T06 | Issue #5 |
| CX-RF-37 | P0 | RF-11; RNF-01, RNF-12 | Exportação autorizada, expiração e revogação do download | Sem exportação | T01/T02/T06 | Issue #5 |
| CX-RNF-01 | P0 | RF-04; RNF-01 | Isolamento por objeto/escopo em todas as operações | VaultAndNoteTest/NoteConsistencyTest; parcial | T01/T02 | PR #13 / issue #6 |
| CX-RNF-02 | P0 | RNF-05, RNF-08, RNF-12 | HTTPS, cookies, CSRF, CSP, no-store; sem DB/Redis público | Middleware no-store e Compose loopback; parcial | T01/T09; proxy/XSS | PR #12 |
| CX-RNF-03 | P0 | RNF-02 | Sem segredo/conteúdo/nome privado desnecessário nos logs | Política e smoke sintético; redaction abrangente pendente | Revisão e testes de redação | Nova |
| CX-RNF-04 | P0 | RNF-04, RNF-11 | Lockfiles/digests, auditoria, licenças, menor privilégio | PR #11; locks e digests de runtime; lacuna CI PG e inventário | T09; auditoria/SBOM | Issue #2 fechada / PR #11 |
| CX-RNF-05 | P1 | RNF-09 | Teclado, foco, contraste e WCAG 2.2 AA como objetivo | Sem auditoria comprovada | T08 | Nova |
| CX-RNF-06 | P1 | RNF-05 | Runtime sem internet inclusive assets/leitores | Build local; offline não ensaiado | T09; rede bloqueada | Nova |
| CX-RNF-07 | P1 | RF-10; RNF-03 | Cotas, saturação controlada, sem perda silenciosa | Journal experimental; disco cheio pendente | T04/T05 | Issue #3 |
| CX-RNF-08 | P1 | RF-16 | Medir latência/recursos/filas/erros em hardware identificado | Sem baseline de desempenho | Carga sintética | Nova |
| CX-RNF-09 | P0 | RF-13; RNF-07 | Backup lógico pareado com manifesto/hash e destino independente | Sem backup | T07 | Issue #4 |
| CX-RNF-10 | P0 | RF-13; RNF-07 | Restore limpo, hashes, ACL e smoke | Sem restore | T07 | Issue #4 |
| CX-RNF-11 | P0 | RNF-10; RF-13 | Upgrade com backup prévio e recuperação de app/dados | Migration aditiva #13; recuperação pendente | T04/T07 | Issues #3/#4 |
| CX-RNF-12 | P1 | RF-16 | Readiness, espaço, idade backup, fila e reconciliação | /up; saúde db/redis; parcial | T09; dependência/job falho | Nova |
| CX-RNF-13 | P1 | RF-16; RNF-02 | Auditoria restrita com ator, alvo opaco, instante e resultado | Sem trilha completa | T02; acesso/retenção | Nova |

### Inventário dos requisitos canônicos (todos preservados)

Estado no SHA inicial; evidências parciais não equivalem a aceite. Os CX relacionados estão na tabela anterior; RF-14/15 continuam no backlog próprio, sem novo CX direto.

| ID | Estado/evidência | Verificação / lacuna | Referência |
| --- | --- | --- | --- |
| RF-01 | Base sessão/throttle em routes/web.php | Smoke autenticado; fixação/logout completo a ampliar | #12 |
| RF-02 | CLI CreateUserCommand | Smoke; gestão web pendente | #12 |
| RF-03 | VaultController | Smoke e VaultAndNoteTest | #12 |
| RF-04 | VaultPolicy / papéis | VaultAndNoteTest; revogação e gestão pendentes | #6, #13 |
| RF-05 | NoteWriteService experimental | NoteConsistencyTest, 409/SIGKILL; legado/durabilidade pendentes | #3, #13 |
| RF-06 | Archive/restore backend | NoteConsistencyTest; UI pendente | #13 |
| RF-07 | Planejado | T01/T02 | #6 |
| RF-08 | App.vue básico | T08, preview seguro e acessibilidade pendentes | Backlog |
| RF-09 | Planejado | T06 | Backlog |
| RF-10 | Planejado | T01/T05 | Backlog |
| RF-11 | Planejado | T06 | #5 |
| RF-12 | Planejado P2 | T01; promoção a P1 proposta D08 | Backlog |
| RF-13 | Bloqueador, sem backup/restore | T07 | #4 |
| RF-14 | Planejado, ADR 0003 | Tokens/escopos/rate limit | #7 |
| RF-15 | Planejado, ADR 0003 | HMAC/replay/idempotência | #7 |
| RF-16 | /up e healthchecks parciais | T09; auditoria/backup/filas | Backlog |
| RF-17 | Planejado | 2FA/recuperação/revogação | Backlog |
| RF-18 | Exploração P3 | T08; temas P1 propostos D08 | Backlog |
| RNF-01 | Isolamento do núcleo parcial | VaultAndNoteTest; T01/T02 nas novas operações | #13 |
| RNF-02 | Política de logs | Testes de redação abrangentes pendentes | Backlog |
| RNF-03 | Journal experimental | NoteConsistencyTest + SIGKILL; durabilidade e legado pendentes | #3/#13 |
| RNF-04 | Locks e entradas de build verificados | T09; tag PG CI não pinada; auditoria contínua | #2/#11 |
| RNF-05 | Compose e smoke reais no runner | T09; NAS/host limpo pendente | #12 |
| RNF-06 | Planejado | T06 | #5 |
| RNF-07 | Bloqueador | T07 e RPO/RTO | #4 |
| RNF-08 | CSRF e loopback parciais | T01/T05/T09; HTTPS e XSS/SSRF | Backlog |
| RNF-09 | Interface básica | T08 | Backlog |
| RNF-10 | Migration aditiva, sem restore verificado | T07; upgrade e recuperação | #3/#4 |
| RNF-11 | AGPL e atribuições registradas | Revisão de licenças/SBOM futura | Backlog |
| RNF-12 | Middleware no-store | VaultAndNoteTest; novos endpoints pendentes | #13 |

## Aceite transversal (p. 18)

| ID | Critério futuro |
| --- | --- |
| T01 | Negar acesso cruzado por UUID, pasta, URL, busca e demais operações; não expor metadados |
| T02 | Revogar acesso durante preview/exportação; negar novas operações e downloads |
| T03 | Dois clientes com mesma versão: 409 e rascunho recuperável, sem sobrescrita |
| T04 | SIGKILL, disco cheio, commit incerto e hash divergente; revisão anterior válida |
| T05 | Upload hostil: MIME falso, ZIP bomb, XML externo, macro, PDF ativo e timeout contidos |
| T06 | Roundtrip externo com Unicode, caminhos, links e hashes |
| T07 | Restore em host limpo com hashes, ACL, login e smoke |
| T08 | PT-BR, temas, teclado, navegação, zoom e leitores sem edição |
| T09 | Build por locks/digests, PG/Redis, portas privadas e runtime offline |

## Ordem de execução e gates

A sequência proposta não muda o [roadmap vigente](ROADMAP.md): F0 baseline/governança; F1 backup inicial do núcleo atual → migração legada supervisionada → conclusão da durabilidade/reconciliação; F2 identidade/grupos/ACL → Markdown/estrutura → acervo/leitores/busca/portabilidade conforme decisões aceitas; F3 hardening/backup integral/upgrade/homologação; F4 opcionais por ADR. Evitar dependência circular: o backup inicial precisa cobrir o journal já existente, não entidades futuras; migração requer restore inicial comprovado. RPO/RTO, retenção e destino independente continuam pendentes. Não usar dados importantes, publicar release ou implantar produção enquanto gates críticos faltarem.

## Registro de governança

Consulta 28/11/2026: main default, develop integração, ambas sem proteção, rulesets vazios, exclusão automática desabilitada. PRs #11–13 mescladas em develop, heads ainda presentes; nenhuma PR aberta no início. A [issue #9](https://github.com/caiotomaza/cianita/issues/9) permanece aberta até configuração e limpeza verificadas; o acesso de integração ao endpoint de proteção retornou 403. A alteração documental não ativa regras. Ver [fluxo Git](DESENVOLVIMENTO/FLUXO_GIT_CI_CD.md), [DoD](DESENVOLVIMENTO/DEFINICAO_DE_PRONTO.md), [changelog](../CHANGELOG.md).

## Atualização de rastreabilidade — tarefa 05 (PoC)

CX-RF-02/07/08/09, CX-RNF-01/13 e T01/T02: proposta de invariantes de grupo/convite na [ADR 0004](DECISOES/0004-identidade-e-espacos.md), classe experimental pura e regressão de papéis inválidos por cofre. Não altera os IDs/prioridades da matriz histórica, não aprova D01/D02/D05, não implementa fluxo de convite, grupo/espaço, desativação, auditoria ou ACL; #6 permanece aberta.

## Atualização de rastreabilidade — tarefa 06 (PoC)

RF-09, CX-RF-03/14/23, RNF-01 e T01/T06: [ADR 0005](DECISOES/0005-caminhos-logicos.md) e regras puras de árvore/audiência. CX-RF-23 envolve tags/propriedades e estratégia de links; não declarar implementado por validar caminhos. Sem entidade/rota, ACL, movimento, migração ou roundtrip; IDs e prioridades históricos preservados.

## Atualização de rastreabilidade — tarefa 07

RF-04/07, RNF-01/12, CX-RF-10–14, CX-RNF-01/13 e T01/T02: correção da ordem de autorização e busca por cofre no núcleo; [ADR 0006](DECISOES/0006-acl-cofres-pastas.md) e resolver puro candidato. Sem aprovação D02, ACL persistida, migração, auditoria ou revogação concorrente; #6 permanece aberta. IDs e prioridades históricos preservados.

## Atualização de rastreabilidade — tarefa 08

RF-07, CX-RF-10–15, CX-RNF-13 e T01/T02: apresentação do acesso próprio/direto já autorizado, teste de listagem/downgrade/revogação entre requisições e estados de frontend. Não há gestão de grants/convites, grupos, herança, auditoria ou T01/T02 integrais. IDs e prioridades históricos preservados; #6 aberta.

## Atualização de rastreabilidade — tarefa 09

RF-08/18, RNF-09, CX-RF-16–18, CX-RNF-05/06 e T08: interface modular e temas locais por conta, abas restritas ao cofre, filtro de títulos autorizados, mensagens e datas PT-BR; validações unitárias, HTTP e ensaio de navegador local. T08 integral ainda pendente (ACL, árvore, leitores, auditoria de acessibilidade, recuperação e zoom); CX-RNF-06 exige ensaio de rede de runtime integral. D08 registrada como proposta, sem promoção de prioridade canônica.

## Atualização de rastreabilidade — tarefa 10

RF-05/06/08, CX-RF-19/20/21, CX-RNF-02/05 e T03/T08: tarefa 10 limitada a PoC isolada de parser GFM/projeção sem atributos e estado de rascunho versionado em memória, com Unit PHP/Node. Não altera a interface/API nem comprova conflito em dois navegadores, CSP, restore UI ou anexos autorizados. D02/D05 e dependências #3/#4/#6 continuam abertas; IDs e prioridades existentes preservados. Ver [editor](ARQUITETURA/EDITOR_E_INTEROPERABILIDADE.md).

Tarefa 10: correção delimitada de normalização do corpo Markdown no HTTP existente, com regressão de fonte/hash; não comprova roundtrip da interface nem promove CX provisórios. PoCs continuam inativas.

## Atualização de rastreabilidade — tarefa 11

RF-09/12, CX-RF-21/22/23, CX-RNF-01 e T01/T06: PoCs puras de análise AST, frontmatter limitado, tags, aliases, resolução/backlinks por snapshot visível e versão/hash, prévia de caminho com referências preservadas. Sem ativação, índice PG, ACL, escrita/move ou roundtrip externo. IDs e prioridades anteriores preservados (RF-12 P2); D02/D04/D05, política de caminhos/ambiguidades e issues #3/#4/#5/#6 pendentes. Ver [editor](ARQUITETURA/EDITOR_E_INTEROPERABILIDADE.md).

## Atualização de rastreabilidade — tarefa 12

RF-10, CX-RF-25/28/29/32, CX-RNF-01/07, T05: [ADR 0007](DECISOES/0007-originais-privados.md) proposta; triagem de bytes, inventário OOXML sintético, capacidade, máquina de estados e cálculo Range. Sem upload real, scanner, índice, ACL, publicação, download ou T05 integral. D04, D02/D05 e issues #3/#4/#6 continuam bloqueando ativação. IDs e prioridades existentes preservados; CX não aprovados.

## Atualização de rastreabilidade — tarefa 13
CX-RF-27/29–32, CX-RNF-01/03/06/07, T02/T05: PoCs de estado/identidade/staging e ensaio Docker sintético; [ADR 0008](DECISOES/0008-previews-isolados.md) proposta, D03/D04 não aceitas. Sem conversor, worker dedicado, scheduler ou cache operacional; sem aceite integral.

## Atualização de rastreabilidade — tarefa 14
CX-RF-25/26/28–32, CX-RNF-01/05/06, T05/T08: PoC TS de estado de leitor e ensaio real PDF.js em CI com release fixado por digest; não aprova D03/D04 nem habilita leitor, Range, quarentena ou ACL operacional. RF-10 preservado. Ver [ADR 0008](DECISOES/0008-previews-isolados.md).

## Atualização de rastreabilidade — tarefa 15
CX-RF-26/27/28–32, CX-RNF-01/06/07, T05/T08: validação limitada DOCX ZIP/XML real, regras de conversão e laboratório LibreOffice/PDF.js; sem aceite integral, D03/D04 pendentes. RF-10 preservado. Ver [ADR 0008](DECISOES/0008-previews-isolados.md).

## Atualização de rastreabilidade — tarefa 16
CX-RF-26/27/28–32, CX-RNF-01/05/07 e T05/T08: PoC de leitura OOXML XLSX, abas visíveis, cache armazenado, paginação e laboratório Docker/Chrome; RF-10 preservado. D03/D04 pendentes, sem aceite integral ou ativação. Ver [ADR 0008](DECISOES/0008-previews-isolados.md).

## Atualização de rastreabilidade — tarefa 17
RF-12 P2 preservado; CX-RF-33, CX-RNF-01/07/08, T01/T02 parciais: PoC de busca PostgreSQL por título, tags/propriedades e texto de revisão verificada, ACL direta atual, total/sugestões e rebuild; sem rota, UI, caminhos, ACL de grupo/pasta ou acervo operacional. D08 não aprovada; ver [ADR 0009](DECISOES/0009-busca-autorizada.md).

### Tarefa 18 — evidência parcial de portabilidade
RF-11, RNF-06, CX-RF-35–37, CX-RNF-01/07, T02/T05/T06: [ADR 0010](DECISOES/0010-portabilidade-cofres.md), PoC de manifesto, ZIP real, prévia, escopo e ticket, ensaio externo. Não substitui matriz nem aprova D02/D04/D05; sem operações ativas ou homologação, #5 aberta.

### Tarefa 19 — evidência parcial
RF-16/17, RNF-02/08/12, CX-RF-05/06, CX-RNF-02/03/04/06/12/13 e T09: [ADR 0011](DECISOES/0011-hardening-operacional.md), proteção HTTP local, readiness, isolamento de rede/privilégios e PoC MFA/auditoria/sinais. Não aprova D01/D02/D05/D06, não homologa TLS remoto, recuperação, logs integrais ou NAS.

### Tarefa 20 — evidência parcial de recuperação
RF-13, RNF-07/10, CX-RNF-09–13 e T07: [ADR 0012](DECISOES/0012-backup-pareado-laboratorio.md), ensaio pareado do núcleo atual; não aprova D05/D06, não homologa backup integral do futuro acervo, retenção, off-host, host físico ou upgrade entre builds. #4 aberta.

### Tarefa 21 — auditoria integrada
A [matriz de homologação](MATRIZ_HOMOLOGACAO_ERS.md) atualiza a evidência da baseline histórica sem substituir RF/RNF ou aprovar os CX. [Relatório](DESENVOLVIMENTO/HOMOLOGACAO_ALPHA.md): gate BLOQUEADO, D01–D08 propostos, T01–T09 parciais. A lacuna da tag PG móvel no job postgres-integrity é tratada pelo digest já usado em Compose.

### Tarefa 22 — evidência candidata de texto documental
CX-RF-34 P2, CX-RNF-01/03/07 e T02/T05: projeção PDF/DOCX/XLSX, FTS temporária, revogação direta e reserva Redis de laboratório conforme [ADR 0009](DECISOES/0009-busca-autorizada.md). Sem aprovação D02/D03/D04/D05/D06/D08, acervo persistente, scanner, fila/worker, ACL granular ou busca ativa.

### Tarefa 23 — navegação opcional
CX-RF-24 P2 e CX-RNF-01/05, T01/T08 parciais: grafo/outline/favoritos em snapshot candidato, ensaios de ACL direta, regras de grupos/pastas e interface descartável. RF-18 P3 preservado; D08 e ACL granular não aprovadas, sem persistência/ativação. [ADR 0005](DECISOES/0005-caminhos-logicos.md).

## Adendo de decisão de objetivos — 07/12/2026

O mantenedor definiu os [RP-01–06](REGRAS_DO_PRODUTO.md) como regras obrigatórias de evolução. Gestão de grupos/pastas, portabilidade por usuário/cofre/pasta, temas básicos e UX responsiva são objetivos aceitos; o restante do escopo e modelos técnicos D01–D08 não recebem aprovação automática. A matriz acima continua registrando a baseline candidata e suas prioridades históricas; nenhuma evidência foi promovida. Conciliar individualmente os CX/ADRs e atualizar matriz de homologação em trabalho de aceite.

## Complemento posterior à baseline

A visão de 07/12/2026 inclui [RP-07/MOB-01–05](MOBILE/CLIENTE_ANDROID.md), cliente Android posterior aos gates do núcleo. Preservar ERS histórica, MVP web e decisões D01–D08 pendentes. AGPL-3.0-only vigente.

## Conciliação vigente — tarefa 00

[ADR 0013](DECISOES/0013-baseline-e-politica-alpha.md) formaliza D01/D02/D07/D08 quanto à direção, D03–D06 parciais. Tabelas e evidências anteriores são históricas. RF-12 P2 → P1 para busca básica; RF-18 P3 para exploração, temas P1 via CX-RF-17/RP-03, grafo/outline/favoritos P2 via CX-RF-24. Todos CX P0/P1 aplicáveis integram laboratório, sem promoção de evidência. T07 restore independente controlado antes da alpha; validação física após publicação. RP-01–06 e RP-07/MOB-01–05 rastreados separadamente na [matriz](MATRIZ_HOMOLOGACAO_ERS.md).

### Rastreabilidade complementar — 00A

A [ADR 0014](DECISOES/0014-fundacao-design-system.md) formaliza o Design System próprio para a fundação das jornadas existentes, sem redefinir RF/RNF/CX ou promover sua homologação. Tokens, temas, estado, navegação responsiva e controles compõem evidência parcial de UX; ver [testes visuais](DESIGN/TESTES_VISUAIS.md) e consultar CI no SHA exato. T08 continua dependente de jornadas integradas, tecnologias assistivas, zoom e evidências posteriores.

### Atualização da tarefa 05 — 11/12/2026

Tarefa 05: D01 (ADR 0013) materializada em contas ativas/inativas, papel global explícito, espaço pessoal único e transferência restrita. CX-RF-01/04/05/06/09 e CX-RNF-01/02/03/13: implementação candidata; T01/T02 e RP-01 ainda sujeitos à evidência integral. IDs/prioridades preservados.

### Atualização da tarefa 06 — 11/12/2026

CX-RF-02/07/08/09/13; CX-RNF-01/13; D01/D02; RP-01; T01/T02: implementação candidata de grupos e espaço coletivo, preservando grants diretos até 08. Não aprovar integralmente baseline ERS ou alterar IDs.

### Atualização 07 — 11/12/2026

CX-RF-03/10/14/22/23, CX-RNF-01, T01/T06, RP-01: persistência e organização implementadas na PR #54, links não reescritos; namespace de exportação, ACL granular e mudança de audiência ficam nos gates correspondentes. IDs e prioridades preservados.

### Tarefa 08 — implementação candidata

D02, CX-RF-10–14, CX-RNF-01/02/13 e T01/T02: ACL persistida aditiva com escopos, origem explícita e legado preservado; revogação transacional e filtro de metadados; nenhum deny ou delegação por união. RP-01 continua dependente da gestão de compartilhamentos 09 e homologação.
