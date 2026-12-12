# Escopo e requisitos rastreáveis

Este é o registro **normativo do comportamento desejado**. Status reconciliados com a revisão de `develop` de 28/11/2026 (PRs #11–13 integradas), não uma promessa de lançamento. `P0` é bloqueador de confiabilidade ou segurança; `P1`, essencial ao MVP; `P2`, evolução de valor; `P3`, exploratório.

## Funcionais

| ID | Requisito e critério de aceitação resumido | Prioridade | Status |
| --- | --- | --- | --- |
| RF-01 | Autenticação por sessão, login com limitação de tentativas e logout que invalida a sessão | P1 | Implementado (base) |
| RF-02 | Provisionamento administrativo de usuários, sem autorregistro público | P1 | Implementado via CLI |
| RF-03 | Criar/listar cofres visíveis ao usuário | P1 | Implementado (base) |
| RF-04 | Papéis por cofre e autorização no backend, inclusive impedir acesso a outro cofre | P0 | Implementado (base); papéis inválidos negados na tarefa 04; tarefa 07 autoriza antes de resolver nota; ACL e gestão pendentes |
| RF-05 | CRUD de notas Markdown com conteúdo persistente e versão de concorrência | P0 | Journal/revisões e endurecimento da tarefa 03 em validação; migração legada e durabilidade física pendentes |
| RF-06 | Arquivar nota sem apagar arquivo; oferecer restauração pela interface | P1 | Arquivar e restaurar pelo backend implementados (#13); restauração na interface planejada |
| RF-07 | Gestão de membros por convite, edição, remoção e revogação | P1 | Planejado; PoC de regras e listagem do próprio acesso direto (sem gestão operacional) — [#6](https://github.com/caiotomaza/cianita/issues/6) |
| RF-08 | Editor Markdown com sintaxe, preview seguro, atalhos e acessibilidade | P1 | Texto simples, abas e melhorias de navegação implementados; editor avançado e auditoria pendentes |
| RF-09 | Pastas, links `[[nota]]`, backlinks, tags e frontmatter preservados | P1 | Planejado; PoC de invariantes de árvore, sem pastas operacionais |
| RF-10 | Upload/download de anexos privados com validação, cotas e políticas | P1 | Planejado |
| RF-11 | Importar cofres Markdown/Obsidian e exportar ZIP/Markdown com verificação de roundtrip | P1 | Planejado — [#5](https://github.com/caiotomaza/cianita/issues/5) |
| RF-12 | Busca básica autorizada e índice reconstruível (CX-RF-33); texto documental P2 (CX-RF-34) | P1 | Planejado; PoC PostgreSQL sem ativação; promoção P2 → P1 delimitada por D08 |
| RF-13 | Gerar backup consistente, restaurar em host limpo e verificar integridade | P0 | Parcial — rotina manual de núcleo em validação de laboratório; [#4](https://github.com/caiotomaza/cianita/issues/4) |
| RF-14 | API externa com tokens por cofre e rate limiting | P2 | Planejado — [#7](https://github.com/caiotomaza/cianita/issues/7) |
| RF-15 | Webhooks assinados, retries e idempotência para n8n | P2 | Planejado — [#7](https://github.com/caiotomaza/cianita/issues/7) |
| RF-16 | Auditoria, monitoramento de aplicação, filas e backup | P1 | Healthcheck e readiness local implementados; auditoria/monitoramento completo planejados |
| RF-17 | 2FA e gerenciamento de sessões/tokens | P1 | Planejado; PoC isolada de segundo fator, sem ativação |
| RF-18 | Grafo, temas e offline; temas P1 via CX-RF-17/RP-03, grafo/outline/favoritos P2 via CX-RF-24, offline P3 | P3 | Temas e grafo candidatos em laboratório; operação/offline pendentes; D08 delimita escopo |

## Não funcionais

| ID | Requisito verificável | Prioridade | Evidência necessária |
| --- | --- | --- | --- |
| RNF-01 | Cofres isolados em API, dados persistentes, jobs, pesquisa e downloads | P0 | Testes negativos/IDOR e revisão de policies |
| RNF-02 | Nenhum segredo, conteúdo de nota ou dado sensível em logs e telemetria | P0 | Revisão + testes de redaction |
| RNF-03 | Criação/edição recuperável após falha DB/filesystem, sem sobrescrita silenciosa | P0 | [#3](https://github.com/caiotomaza/cianita/issues/3), fault injection e reconciliação |
| RNF-04 | Build determinístico e dependências com versões travadas e auditadas | P0 | [#2](https://github.com/caiotomaza/cianita/issues/2), lockfiles e CI |
| RNF-05 | Implantação self-hosted com Docker Compose, sem banco/cache expostos | P1 | Config e smoke test |
| RNF-06 | Exportação útil sem dependência exclusiva do aplicativo | P1 | Teste fora da Cianita |
| RNF-07 | Procedimento de backup/restore com RPO/RTO definidos e testados | P0 | Logs de exercícios e checksums |
| RNF-08 | HTTPS em acesso remoto, cookies seguros e proteção CSRF/XSS/SSRF | P0 | Testes de ambiente e segurança |
| RNF-09 | Acessibilidade de tarefas centrais por teclado e dispositivos móveis | P1 | Auditoria automatizada e manual |
| RNF-10 | Atualização com migrações revisadas e plano de rollback de aplicação/dados | P0 | Simulação de upgrade e restore |
| RNF-11 | Licenças e atribuições preservadas | P1 | Revisão de [THIRD_PARTY](THIRD_PARTY.md) e SBOM futura |
| RNF-12 | Respostas HTTP privadas não armazenadas por caches intermediários | P0 | Teste do middleware `no-store` |

## Critério para classificar como MVP

Alpha de laboratório exige todos P0/P1 aplicáveis, incluindo RF-13, RNF-07/10, busca básica RF-12, CX-RF-17/26/33, RP-01–06 e T01–T09. Restore independente e integridade obrigatórios; RPO/RTO físicos, capacidade e host alvo são gates pós-publicação/estáveis. Ver [ADR 0013](DECISOES/0013-baseline-e-politica-alpha.md).

## Contratos ainda abertos

As decisões de formato de manifesto, escopos de tokens, política de versionamento de API, tamanho máximo de anexos, cotas, RPO/RTO e modelo de pesquisa precisam de ADR ou especificação técnica antes de codificar. Não inventar comportamento como se estivesse implementado.

## Rastreabilidade

IDs devem aparecer em issues, critérios de aceite, testes e PRs. Referências: [fluxos e qualidade](DESENVOLVIMENTO/TESTES_E_QUALIDADE.md), [permissões](SEGURANCA/MATRIZ_DE_ACESSO.md), [roadmap](ROADMAP.md).

A [baseline candidata CIANITA-ERS-001](BASELINE_ERS_001.md) mapeia RF-01–18 e RNF-01–12 aos novos CX e aos testes. RF-12 histórico P2 passa a P1 para busca básica por D08; RF-18 P3 permanece para exploração. A CI histórica não equivale a aceite integral dos RNFs.

### Tarefa 10 — evidência delimitada

RF-05, RF-06 e RF-08 mantêm prioridades e status operacionais: PoC isolada de estado de conflito e preview sem ativação, sem nova interface de restauração. CX-RF-19/20/21 provisórios e T03/T08 não homologados; ver [editor](ARQUITETURA/EDITOR_E_INTEROPERABILIDADE.md).

### Tarefa 11 — evidência delimitada

RF-09 P1 e RF-12 P2 preservados. Análise Markdown/frontmatter restrito, tags, aliases, grafo visível/invalidação e prévia de caminho sem escrita existem somente como PoCs. CX-RF-21/22/23 e CX-RNF-01 provisórios; T01/T06 não homologados, sem busca/índice PostgreSQL, ACL por pasta, movimento ou roundtrip externo. Ver [editor](ARQUITETURA/EDITOR_E_INTEROPERABILIDADE.md).

### Tarefa 12 — evidência delimitada

RF-10 P1 preservado. Triagem de originais, cálculo de capacidade, regras de inventário OOXML, máquina de estados de quarentena/publicação e cálculo Range existem como PoCs isoladas. CX-RF-25/28/29/32, CX-RNF-01/07 e T05 provisórios/parciais; sem originais persistidos, scanner, ACL operacional, publicação, download, cotas concorrentes ou visualizador. Ver [ADR 0007](DECISOES/0007-originais-privados.md).

### Tarefa 13 — evidência delimitada
RF-10 mantém status planejado/parcial. CX-RF-27/29–32, CX-RNF-01/03/06/07 e T02/T05 provisórios; estados, chave, retry, staging e ensaio Docker sintético, sem job/conversão operacional. Ver [ADR 0008](DECISOES/0008-previews-isolados.md).

### Tarefa 14 — evidência delimitada
RF-10 permanece parcial/planejado. CX-RF-25/26/28–32, CX-RNF-01/05/06, T05/T08 provisórios: regras de leitor e ensaio PDF.js isolado, sem serviço de leitura, autorização Range, seleção de texto, UX/a11y ou corpus integral. OCR fora do MVP. Ver [ADR 0008](DECISOES/0008-previews-isolados.md).

### Tarefa 15 — evidência delimitada
RF-10 preservado. CX-RF-26/27/28–32, CX-RNF-01/06/07 e T05/T08 provisórios/parciais: validador candidato DOCX real, comando fixo, derivado e ensaio isolado. Sem upload, leitor operacional, reautorização HTTP/PG/Redis ou D03/D04 aprovadas. Ver [ADR 0008](DECISOES/0008-previews-isolados.md).

### Tarefa 16 — evidência delimitada
RF-10 preservado; CX-RF-26/27/28–32, CX-RNF-01/05/07, T05/T08 provisórios/parciais: parser XLSX limitado, valores armazenados, abas visíveis, chave/hash e paginação candidata, grade experimental e ensaio CI. Sem leitor operacional, upload, scanner, ACL/PG/Redis ou D03/D04 aprovadas. Ver [ADR 0008](DECISOES/0008-previews-isolados.md).

### Tarefa 17 — evidência delimitada
RF-12 permanece P2; CX-RF-33 P1, CX-RNF-01/07/08, T01/T02 e D08 provisórios. PoC de FTS em índice temporário PostgreSQL, ACL direta, revisão/hash, rebuild, consulta e estado cliente candidato. Sem busca operacional, caminhos, grupos/pastas, acervo ou texto documental. Ver [ADR 0009](DECISOES/0009-busca-autorizada.md).

### Tarefa 18 — portabilidade
RF-11 e RNF-06 permanecem planejados/parciais. CX-RF-35–37, CX-RNF-01/07, T02/T05/T06 provisórios: manifesto, ZIP real, colisões, escopo e ticket candidatos; sem importação/exportação operacional, roundtrip em instância limpa ou ACL granular. [ADR 0010](DECISOES/0010-portabilidade-cofres.md); #5 aberta.

### Tarefa 19 — hardening local
RF-16 parcial (readiness local), RF-17 planejado (PoC isolada), RNF-02/08/12 e CX-RF-05/06, CX-RNF-02/03/04/06/12/13, T09 parciais/provisórios. Sem 2FA, recuperação, auditoria ou monitoramento completo e TLS remoto. IDs e prioridades vigentes preservados; ver [ADR 0011](DECISOES/0011-hardening-operacional.md).

### Tarefa 20 — recuperação
RF-13, RNF-07/10, CX-RNF-09–13 e T07 parcialmente cobertos por ensaio do núcleo atual; requisitos e prioridades originais preservados. Sem aceitação integral, destino off-host, RPO/RTO, política D05/D06 ou acervo persistido. [ADR 0012](DECISOES/0012-backup-pareado-laboratorio.md).

### Tarefa 21 — avaliação integrada
[Matriz de homologação](MATRIZ_HOMOLOGACAO_ERS.md): todos os 30 RF/RNF canônicos e 50 CX candidatos preservados, sem aceite implícito. T01–T09 parciais; candidata alpha BLOQUEADA. [Relatório](DESENVOLVIMENTO/HOMOLOGACAO_ALPHA.md).

### Tarefa 22 — texto documental opcional
RF-12 P2 preservado; CX-RF-34 P2 e CX-RNF-01/03/07, T02/T05 provisórios/parciais. PoC de extração, índice temporário e reservas isoladas; busca documental operacional diferida e D08 não aprovada. Sem efeito sobre gate alpha. [ADR 0009](DECISOES/0009-busca-autorizada.md).

### Tarefa 24 — API e automações
RF-14/15 permanecem P2 planejados, com PoC pura de token/assinatura/destino/deduplicação/retry. RNF-01/02, CX-RF-13, CX-RNF-01/03/13 provisórios e parciais; sem API, tokens emitidos, outbox, auditoria ou n8n ativo. #7 aberta. [ADR 0003](DECISOES/0003-api-e-eventos.md).

## Regras transversais aprovadas em 07/12/2026

O [contrato RP-01–06](REGRAS_DO_PRODUTO.md) é obrigatório para evolução e aceite do produto inicial. Aprova gestão de usuários/grupos/ACL de pasta, UX responsiva e temas básicos, portabilidade em escopos usuário/cofre/pasta, engenharia DevOps e runtime exclusivamente Docker com HTTPS/protocolos modernos. RP mapeia RF/RNF/CX e testes sem substituir IDs, evidência ou prioridades históricas; decisões técnicas não deliberadas e parâmetros seguem pendentes conforme ADR 0013. A matriz anterior permanece um snapshot histórico; sua revisão de aceite deve contemplar os RP antes da homologação. Não marcar implementação ou P0/P1 como concluídos por atualização documental.

## Evolução Android

[MOB-01–05](MOBILE/CLIENTE_ANDROID.md) documentam RP-07 (Kotlin/APK nativo). Dependências RF-01/04/05/07/17 e RNF-01/02/03/05/08/09/12, API versionada aprovada. Administração da instância sem leitura implícita de conteúdo. RP-01–06 são objetivos web; RP-07 gate posterior. Nenhum CX histórico ou status operacional promovido.

## Deliberação vigente — tarefa 00

[ADR 0013](DECISOES/0013-baseline-e-politica-alpha.md) prevalece sobre propostas e prioridades históricas acima apenas nos pontos expressos. Todos P0/P1 aplicáveis e RP-01–06 são gates web; RP-07/MOB-01–05 gate próprio. Nenhuma promoção de implementação.

### Fundação visual 00A

[ADR 0014](DECISOES/0014-fundacao-design-system.md) e [Design System](DESIGN/README.md) detalham a fundação para os requisitos existentes de temas, workspace, acessibilidade e experiência responsiva. A implementação parcial em 00A não altera IDs, prioridades, escopo autorizado, critérios de aceite nem o gate de homologação T08. Evidências de navegador dependem do SHA exato aprovado; a avaliação integral de acessibilidade e jornadas permanece em 19/24.

## Rastreabilidade — tarefa 02

RF-13, RNF-03/07/10, CX-RNF-09/10/11 e T04/T07/T09: [ADR 0016](DECISOES/0016-backup-operacional.md); ver CI dos comandos e restore independente no SHA. Não promover aceite integral; acervo ampliado, retenção aprovada, upgrade real, capacidade física e RPO/RTO permanecem abertos.

Tarefa 04 (parcial): RF-05/06/13, RNF-03/07/10, CX-RF-19/20 e CX-RNF-09–11 — pré-verificação offline de legado, sem publicação ou alteração de schema; T03/T04/T07 ainda não homologados. Prioridades e IDs preservados.

Evolução tarefa 04: baseline legada sem edição fictícia, migração supervisionada autenticada e recuperação; RF-05/06/13 e RNF-03/07/10 mantêm prioridades e aceite condicionado a T03/T04/T07.

### Atualização da tarefa 05 — 11/12/2026

Tarefa 05: RF-01/02/03/04/07, RNF-01/02/08 — identidade, administração e espaço pessoal implementados na branch; validação integral pendente. Não estende grupos/ACL nem MFA.

### Atualização da tarefa 06 — 11/12/2026

RF-03/04/07; RNF-01/02: grupos privados, espaço coletivo 1:1, convites, papéis, sucessão, revogação e associação direta implementados na branch; validação final pendente. Sem ACL herdada ou autorização implícita; IDs e prioridades preservados.

### Atualização 07 — 11/12/2026

RF-09; RNF-01/03/06: árvore lógica, NFC, colisões por pai/cofre, FKs, raiz, versão, preview/aviso, arquivamento/restauração de pasta, movimento de nota e rename de cofre implementados na branch. Operações de audiência desconhecida negadas até 08–09. Validação final pendente.

### Tarefa 08 — implementação candidata

RF-04/07, RNF-01/02/08/12: grants de usuário/grupo/cofre/pasta, herança, filtros SQL, revalidação de journal, delegação de origem única e revogação, sem acesso administrativo implícito. RF-07 gestão/auditoria completa na 09. Não declarar aceite até CI integral do SHA e E2E/restore.
