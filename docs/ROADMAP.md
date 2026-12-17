# Roadmap orientado por riscos e dependências

**R38** — [Configurações e ajuda implementadas em laboratório](DESENVOLVIMENTO/ENTREGA_LOCAL_R38.md). Pendem SMTP real, Docker Desktop, acessibilidade integral, contrato de backup e restauração.

**r37:** [perfil e pesquisa](DESIGN/PERFIL_E_PESQUISA_R37.md) implementados experimentalmente; validar build e aplicação Vue/Laravel em laboratório antes de homologar. Prioridades de segurança e recuperação mantidas.

**r36:** opção Relembrar e identidade do login implementadas experimentalmente. Pendem teste de reabertura real do navegador e PostgreSQL, replay/revogação, build e recuperação. [Contrato](DESIGN/LOGIN_R36.md).

**r35:** retomada local e metadados de autoria em implementação experimental; validar E2E. RF-16: trilha de eventos, retenção, integridade, filtros, exportação e sincronização de preferências planejadas, sem alterar a prioridade do bloqueador de backup. [Contrato](DESIGN/RETOMADA_WORKSPACE_R35.md).

**r34:** refinamento visual e histórico de importações implementado; validar no navegador com backend real. Sem alteração dos bloqueadores de backup, segurança, exportação e retomada durável.

**r33:** fluxo de importação e feedback implementado no cliente; validação integrada de concorrência, retomada durável, exportação, desempenho sob carga e gates anteriores continuam pendentes. [Entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R33.md).

**Atualização r29:** [implementação parcial](DESENVOLVIMENTO/ENTREGA_LOCAL_R29.md); gates estruturais locais disponíveis, paridade e expurgo parcialmente tratados. P0 de recuperação continua aberto. Histórico r28: as marcas de CI/branches abaixo são evidências históricas, não tarefas remotas autorizadas nem aceites da r26. Primeiro resolver incompatibilidade do backup com as 14 migrations e comprovar restore PostgreSQL/FS em ambiente limpo; manter expurgo bloqueado; depois hardening, paridade editorial e gates integrados. Ver [auditoria](DESENVOLVIMENTO/AUDITORIA_INTEGRADA_R28.md) e [segurança](SEGURANCA/PADRAO_PERMANENTE_SEGURANCA_ESTABILIDADE_TESTES.md).

> O roadmap não estabelece datas ou versões numéricas fictícias. Cada marco só é concluído com evidências de teste, revisão e documentação. A ordem privilegia **integridade e recuperação de dados** antes de expansão da superfície do produto.

## Marco F0 — Fundação alpha (implementado, com ressalvas)

- [x] Laravel, Vue/TypeScript, PostgreSQL, Redis, Docker Compose e HTTP local.
- [x] Login de sessão e criação de usuário administrativo por CLI.
- [x] Cofres e papéis proprietário/editor/leitor na camada de autorização.
- [x] Notas Markdown em volume privado, versões otimistas e exclusão lógica.
- [x] CI PHP, build de frontend e smoke test Docker no GitHub Actions.
- [x] Documentação arquitetural e guias de contribuição.
- [x] Registrar baseline candidata e changelog.
- [x] Conciliar direção D01–D08 conforme ADR 0013 (não implica aceite técnico).
- [ ] Resolver condições técnicas e parâmetros D03–D06 antes das funcionalidades dependentes.
- [ ] Proteção efetiva das branches, configuração de exclusão automática e limpeza das refs já integradas ([#9](https://github.com/caiotomaza/cianita/issues/9)); documentar ≠ configurar.
- [ ] Validar implantação em host limpo fora da CI.

**Saída:** fundação demonstrável, **não release para guardar conteúdo insubstituível**.

## Marco F1 — Confiabilidade do núcleo (bloqueadores P0)

- [x] [#2](https://github.com/caiotomaza/cianita/issues/2): lockfiles gerados por Composer/npm, instalação por locks, auditorias e imagens base pinadas por digest; validado pela CI da PR #11.
- [x] Journal/revisões imutáveis e reconciliação experimental, com ensaios de falha e SIGKILL no PostgreSQL de CI ([#13](https://github.com/caiotomaza/cianita/pull/13)).
- [ ] [#3](https://github.com/caiotomaza/cianita/issues/3): migração legada supervisionada, durabilidade física e demais cenários de falha; depende de backup/restore inicial comprovado.
- [ ] [#4](https://github.com/caiotomaza/cianita/issues/4): backup consistente, checksums e restauração em host limpo.
- [ ] Testes de autorização em rotas, arquivos, concorrência e recuperação.
- [ ] Definição operacional de RPO/RTO e validação em ensaio.

**Ordem proposta:** backup/restore inicial do núcleo já existente → migração legada → conclusão da consistência. Backup integral evolui com o modelo. Ver [baseline candidata](BASELINE_ERS_001.md); mudanças de escopo/prioridades permanecem propostas.

**Gate:** não perder ou sobrescrever notas silenciosamente em cenários de falha ensaiados; restauração comprovada.

## Marco F2 — MVP de conhecimento

Identidade e espaço pessoal (Tarefa 04) dependem dos gates de F0–F1 e aprovação da [ADR candidata 0004](DECISOES/0004-identidade-e-espacos.md) (D01/titularidade). A correção de papéis inválidos e o smoke de sessão não equivalem a administração web ou espaço pessoal implementados.

- [ ] [#6](https://github.com/caiotomaza/cianita/issues/6): convites, gestão de membros e revogação imediata. Tarefa 05: PoC pura de regras de grupos; operação bloqueada por Tarefa 04, D01 e governança de grupos. Tarefa 07: endurecimento da resolução de notas e PoC de ACL; D02, grupos/pastas e revogação no journal pendentes (ADR 0006). Tarefa 08: listagem do próprio acesso direto; gestão de grants, auditoria e revogação completa pendentes.
- [ ] Editor CodeMirror com preview Markdown sanitizado e acessível.
- [ ] Pastas, links `[[...]]`, backlinks, tags e frontmatter sem conversão destrutiva. Tarefa 06: PoC de árvore; D01, política de caminhos e dependências operacionais pendentes (ADR 0005).
- [ ] Anexos com upload seguro, autorização e cotas.
- [ ] [#5](https://github.com/caiotomaza/cianita/issues/5): importação/exportação interoperável e testes roundtrip.
- [ ] Restauração de notas arquivadas na interface.
- [ ] Validação de usabilidade responsiva, teclado e leitura. Tarefa 09: interface modular, temas locais por conta e abas no cofre ativo em laboratório; D08 (temas P1) permanece proposta, RF-18 P3 preservado. Sem navegação de grupo/pasta nem auditoria WCAG integral.

**Gate:** jornadas de criação/edição/compartilhamento e portabilidade passam E2E, com isolamento por cofre.

## Marco F3 — Operação e automação

- [ ] Hardening HTTPS, 2FA, auditoria, métricas e alarmes.
- [ ] Painel operacional para falhas, filas, espaço e resultado de backups.
- [ ] [#7](https://github.com/caiotomaza/cianita/issues/7): API versionada com tokens restritos e webhooks n8n assinados.
- [ ] Política de upgrades, retenção de backups e exercícios de recuperação recorrentes.
- [ ] Testes de segurança e carga representativa.

**Gate:** automações não burlam permissões; incidentes detectáveis e reversíveis.

## Marco F4 — Evolução opcional

Pesquisa avançada e grafo, PWA/offline, colaboração multiusuário em tempo real, plugins, temas, storage externo/HA e IA local **somente após ADR, demanda demonstrada e testes de consistência**. Esses itens não são compromisso do MVP.

## Dependências críticas

`F0 → F1 → F2 → F3` é o fluxo principal. Algumas frentes de UX podem ser prototipadas em paralelo, mas **nenhuma release estável** deve contornar os gates de F1. Tokens e webhooks não devem ser abertos antes de autorização e auditoria. Compatibilidade Obsidian depende de modelo de caminhos/anexos e testes de roundtrip.

Veja [planejamento](PLANEJAMENTO.md), [requisitos](ESCOPO_E_REQUISITOS.md), [DoD](DESENVOLVIMENTO/DEFINICAO_DE_PRONTO.md) e [riscos](REGISTRO_DE_RISCOS.md).

### Tarefa 10 — editor e conflitos

PoC isolada de parser GFM/projeção inerte e máquina de rascunho versionado em memória, sem ativação na UI/API. F2b continua parcial: CodeMirror, preview em navegador, lixeira visual, ACL operacional, CSP e E2E de concorrência ainda pendentes; #3/#4/#6 permanecem abertas. Ver [editor](ARQUITETURA/EDITOR_E_INTEROPERABILIDADE.md).

### Tarefa 11 — links e metadados

PoCs isoladas de análise, resolução/backlinks, invalidação e prévia de caminho; não ativadas. F2b permanece parcial: política de caminhos, ACL, editor, índice PostgreSQL reconstruível, movimentação e testes T01/T06 operacionais pendentes. Ver [editor](ARQUITETURA/EDITOR_E_INTEROPERABILIDADE.md).

### Tarefa 12 — acervo privado

PoCs de triagem de bytes, inventário OOXML, capacidade, quarentena/publicação e Range; [ADR 0007](DECISOES/0007-originais-privados.md) proposta. F2c parcial: D04, caminhos/ACL, journal de documentos, backup/restore, validação estrutural completa, scanner, upload/download e T05 pendentes. Não liberar leitores de documentos antes dos controles operacionais.

### Tarefa 13 — previews isolados
PoC de estados, idempotência e staging, ensaio Docker sintético; [ADR 0008](DECISOES/0008-previews-isolados.md) proposta. Conversão desabilitada, D03/D04 e T02/T05 pendentes; #3/#4/#6 abertas.

### Tarefa 14 — leitor PDF
Estado candidato TS e laboratório de renderização PDF.js real com release pinado; leitor desabilitado. D03/D04, ACL, acervo persistido, sandbox de conversão real, Range e T05/T08 integrais pendentes. Ver [ADR 0008](DECISOES/0008-previews-isolados.md).

### Tarefa 15 — leitor DOCX
Subconjunto candidato OOXML, contrato de conversão e ensaio LibreOffice/PDF.js em laboratório; sem ativação. D03/D04, acervo/ACL, scanner, fila, publicação e T05/T08 integrais pendentes. Ver [ADR 0008](DECISOES/0008-previews-isolados.md).

### Tarefa 16 — grade XLSX
Parser OOXML candidato, valores armazenados, abas visíveis e grade paginada ensaiada sem ativação. D03/D04, ACL, quarentena, persistência de derivados e T05/T08 integrais pendentes. Ver [ADR 0008](DECISOES/0008-previews-isolados.md).

### Tarefa 17 — busca textual
PoC PostgreSQL temporária e estado cliente candidato; RF-12 P2 preservado e promoção CX-RF-33 P1 depende de D08. Caminhos, ACL de grupos/pastas, acervo, índice persistente, UI, revogação concorrente, backup/restore e T01/T02 integrais pendentes. Ver [ADR 0009](DECISOES/0009-busca-autorizada.md).

### Tarefa 18 — portabilidade
PoC reversível de ZIP/manifesto, colisões, escopo e ticket; ensaio externo sintético. F2b/F2c parciais: importação/exportação reais bloqueadas por integridade, ACL, árvore e acervo não operacionais, D02/D04/D05 e #3/#4/#6. #5 aberta; ver [ADR 0010](DECISOES/0010-portabilidade-cofres.md).

### Tarefa 19 — hardening
F3 parcial: headers/origem local, readiness, rede e menor privilégio; PoC TOTP/recuperação e sinais/auditoria. TLS/proxy real, retenção, MFA operacional, backup/restore e host limpo pendentes. Sem abertura remota ou promoção de main; [ADR 0011](DECISOES/0011-hardening-operacional.md).

### Tarefa 20 — backup integral e upgrade
F3/P0 parcial: ensaio candidato de backup/restore do núcleo atual (também atende parte do F1.2), não há rotina de produção ou modelo integral persistido. D05/D06, #3/#4/#6, retenção, criptografia, off-host, upgrade histórico e host limpo permanecem bloqueadores. [ADR 0012](DECISOES/0012-backup-pareado-laboratorio.md).

### Tarefa 21 — gate integrado
**BLOQUEADO:** [matriz](MATRIZ_HOMOLOGACAO_ERS.md) e [relatório](DESENVOLVIMENTO/HOMOLOGACAO_ALPHA.md). Integração 00–20 não representa implementação integral; preservar gates P0/P1, #3/#4/#5/#6/#9 e D01–D08. Meta `1.0.0-alpha.1` não homologada; nenhuma release/deploy.

### Tarefa 22 — texto documental (F4/P2)
PoC reversível e ensaios separados de extração, FTS e saturação de reservas; indexação operacional permanece diferida. [ADR 0009](DECISOES/0009-busca-autorizada.md). Nenhum P0/P1 ou gate de homologação desbloqueado.

### Tarefa 23 — grafo, outline e favoritos (F4/P2)
PoC reversível de navegação por relações visíveis, outline da AST e preferências por conta/cofre; sem ativação, D08 não aprovada e bloqueadores #3/#4/#6 mantidos. [ADR 0005](DECISOES/0005-caminhos-logicos.md).

### Tarefa 24 — API e n8n (F3/F4/P2)
PoC reversível de regras de token e webhook; API externa e automações permanecem diferidas. #7 aberta, decisão específica, ACL, recuperação, auditoria e gate alpha bloqueados. [ADR 0003](DECISOES/0003-api-e-eventos.md).

## Regras de aceite de evolução — 07/12/2026

[RP-01–06](REGRAS_DO_PRODUTO.md) passam a reger os próximos trabalhos e a homologação do produto inicial. F2 deve entregar gestão operacional de usuários/grupos/permissões por pasta, portabilidade por usuário/cofre/pasta e experiência de workspace responsiva com temas básicos; estes últimos não ficam condicionados a grafo/offline de F4. F0/F1/F3 preservam gates e exigem runtime exclusivamente Docker, HTTPS, segurança, operação e recuperação comprovadas. Não alterar prioridades históricas ou fechar D01–D08 em bloco; conciliar detalhes técnicos, testes e matriz antes de release. Não liberar implementação dependente de ADR pendente ou P0 aberto.

## Evolução planejada — Android nativo

Após F1/F2 e controles pertinentes F3, aprovar ADR de API/auth móvel, PoC Kotlin e implementação incremental MOB-01–05. Validar LAN/VPN/HTTPS, revogação, concorrência, falha de rede, acessibilidade e APK assinado. [Plano móvel](MOBILE/CLIENTE_ANDROID.md). Sem prazo/release fictícios, sem iniciar dependências operacionais antes de resolver P0.

## Direção vigente — tarefa 00 operacional

[ADR 0013](DECISOES/0013-baseline-e-politica-alpha.md) formaliza D01/D02/D07/D08, D03–D06 parciais. Busca básica RF-12 P1, temas CX-RF-17/RP-03 P1, acervo/leitores P1; texto documental, grafo/outline/favoritos e API/n8n P2 pós-alpha. Evidências antigas mantêm estado histórico. [Roteiro](DESENVOLVIMENTO/ROTEIRO_ALPHA.md) 00A e 00–35; 24 laboratório, 26 publicação separada, 27 validação física, 34/35 promoção/publicação estável. P0/P1 aplicáveis bloqueadores; RP-07 móvel separado.

### Fundação de interface 00A

A [ADR 0014](DECISOES/0014-fundacao-design-system.md) define a fundação visual que precede a tarefa 01. A [fundação](DESIGN/README.md) aplica-se às telas existentes; jornadas completas de domínio e avaliação integral de acessibilidade permanecem nos marcos do roteiro. Conclusão da etapa condicionada à CI e integração, não à simples criação da documentação.

### Tarefa 04 operacional — parcial

Inventário e dry-run autenticado em laboratório. Aplicação de baseline sem incremento, compatibilidade de schema/backup, prova de restore por snapshot, retomada e falhas permanecem P0. Não avançar 05; refs #3/#4.

Tarefa 04: aplicação de baseline e ensaios operacionais adicionados; aceite condicionado à CI integral, fault injection e evidência de restore pós-migração. Não avançar tarefa 05 enquanto o gate 04 não estiver comprovado.

### Atualização da tarefa 05 — 11/12/2026

05 — identidade, administração e espaço pessoal: implementação candidata em feat/identidade-operacional, PR #52. 06 depende do gate integral de 05; #6 permanece aberta.

### Atualização da tarefa 06 — 11/12/2026

05 integrada #52, develop 01ccaf899a4745bd1d40c25edf4e359eeb7b6121. 06 em feat/grupos-operacionais, PR #53: grupos, convites, espaços coletivos e backup core-v5 implementados, validação final pendente. 07 não iniciada; #6 aberta.

### Estado 06/07 — 11/12/2026

06 integrada #53; 07 em feat/pastas-operacionais, PR #54, árvore lógica, organização de notas, UI/API e contrato core-v6; validação final pendente. 08 tratará ACL persistida, audiência e revogação; não introduzir concessões de pasta antes disso.

### Estado 08

PR #56 integrada, primeira etapa validada 11/11 após merge. PR #57 continua 08 com grants persistidos, filtro granular, revogação, delegação, core-v7 e UI de entrada compartilhada. Validação final pendente. 09–11 ainda dependem dos gates funcionais; não repetir tarefa 07.

### Revisão local r11

Lixeira unificada e paginada, avisos transitórios, movimentação contextual e alinhamento implementados; testes integrados, exclusão definitiva e recuperação continuam bloqueados. Sem mudança do roadmap de leitores Office ou importação por blocos. [Entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R11.md).

### Revisão local r12

Refinamento editorial implementado no código com ensaios isolados de propriedades e geometria. Paridade de renderização e resolução autorizada em cofres grandes, corpus integrado, build real e recuperação ainda pendentes; não promover gate alpha. [Entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R12.md).

## Revisão local r13 — navegação

Retirado o teto agregado de nós/arestas no mapa mental, com layout adaptativo e árvore recolhida. Pendências: homologar grafo completo com PostgreSQL e corpus sintético grande, medir custo de snapshot/lock, melhorar índice derivado e renderização sob demanda, ampliar parser com segurança. Backup/restore, visualizadores Office completos e importação por streaming continuam gates. [Entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R13.md).

### Revisão local r15

Incorporação raster e navegação de referências de documentos/títulos implementadas experimentalmente; medir pipeline real e recuperação antes de promover, manter ZIP streaming e leitores completos como pendências. [Entrega r15](DESENVOLVIMENTO/ENTREGA_LOCAL_R15.md).
