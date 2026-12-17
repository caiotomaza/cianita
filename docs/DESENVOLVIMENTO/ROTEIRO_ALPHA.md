# Roteiro de integração operacional — Alpha (v2)

**Planejamento operacional**, decisões delimitadas na ADR 0013; não é release nem aceite técnico. Adaptação condensada do plano de 31 prompts v2 (29/11/2026) entregue ao mantenedor. Baseline histórica 0d9aaf247c1768771466603b42be729bbc912907; revalidar a cada tarefa. [Continuidade](CONTEXTO_E_CONTINUIDADE.md), [requisitos](../ESCOPO_E_REQUISITOS.md), [ERS candidata](../BASELINE_ERS_001.md), [roadmap](../ROADMAP.md), [matriz](../MATRIZ_HOMOLOGACAO_ERS.md). O roteiro não substitui critérios detalhados dos requisitos e não incorpora o arquivo externo de 333 KB na íntegra.

## Política de execução

O [contrato RP-01–07](../REGRAS_DO_PRODUTO.md) e [design normativo](../DESIGN/PADROES_DE_INTERFACE.md) integrados no #42 prevalecem sobre propostas de UX e ampliam critérios de aceite: gestão granular (05–09), portabilidade usuário/cofre/pasta (18), workspace responsivo e acessível (19), runtime exclusivamente Compose e HTTPS/protocolos (21), gates RP completos para produto inicial (24–26). Tarefa 00 concilia rastreabilidade e política de pré-release conforme ADR 0013, sem aprovar em bloco a ERS. [Android Kotlin/APK](../MOBILE/CLIENTE_ANDROID.md) é evolução posterior com gate próprio; não depende de n8n nem bloqueia MVP web.

Uma tarefa por novo chat/execução, branches curtas desde develop atualizado, PR para develop, changelog/documentação/testes obrigatórios. Usar componentes candidatos existentes quando seguros; não entregar outra PoC como conclusão. Dividir tarefas grandes em PRs revisáveis; não executar dependências críticas em paralelo. Avançar quando pré-requisitos funcionais e riscos críticos estiverem cobertos; durante a [ADR 0018](../DECISOES/0018-integracao-temporaria-alpha.md), não usar CI remota pendente isoladamente como bloqueio de integração/continuidade. Registrar dívida de validação, corrigir falhas observadas e restabelecer gate estrito antes de 24. Prioridade transversal: corrigir falha atual de segurança antes de integrar documentação e seguir o roteiro. D01–D08 seguem direção delimitada da [ADR 0013](../DECISOES/0013-baseline-e-politica-alpha.md); não assumir valores de retenção, cotas, RPO/RTO ou host.

## Sequência e aceite mínimo

| ID | Branch sugerida | Dependência / resultado operacional exigido |
| --- | --- | --- |
| 00 | docs/consolida-baseline-ers | Revalidar base, conciliar ERS, D01–D08, prioridades e política pré-release/testes; deliberação explícita |
| 00A | feat/design-system-fundacao | 00; formalizar tokens e fundação visual própria, acessibilidade e testes; [Design System](../DESIGN/README.md) e ADR 0014; pesquisa não normativa; validar CI no SHA |
| 01 | fix/bootstrap-estrutura-segura | 00; APP_KEY não regenerada, compatibilidade PHP/locks, testes portáveis e bootstrap/upgrade separados |
| 02 | feat/backup-restore-operacional | 00–01; captura pareada autenticada e restore independente em ambiente descartável; comandos suportados |
| 03 | fix/journal-integridade-operacional | 02; autoria, reautorização, invariantes PG, fsync/commit incerto, idempotência, falhas e resolução supervisionada |
| 04 | feat/migracao-legada-operacional | 02–03; inventário/dry-run, cópia, hash, transação, reexecução, preservação de originais |
| 05 | feat/identidade-operacional | 02–04/D01; contas, administração, status, sessão/recuperação e espaço pessoal, sem privilégio implícito |
| 06 | feat/grupos-operacionais | 05/D01/D02; grupos, convites, espaços coletivos, proteção titularidade |
| 07 | feat/pastas-operacionais | 05–06/D01/D02; árvore persistente, caminhos, colisões e movimentação |
| 08 | feat/acl-operacional | 05–07/D02; autorização granular transacional, revogação e testes PG negativos |
| 09 | feat/compartilhamento-operacional | 08; concessões/delegação/revogação auditáveis, interface |
| 10 | feat/editor-operacional | 03–04,08–09; edição/preview sanitizado, conflito, rascunho autorizado, lixeira/restauração |
| 11 | feat/referencias-operacionais | 07–10; wikilinks, tags, frontmatter, backlinks, homônimos, roundtrip |
| 12 | feat/acervo-operacional | 02–04,07–09/D03–D05; originais privados, upload/quarentena/scanner/cotas/download |
| 13 | feat/previews-operacionais | 08–09,12/D03–D04; job, sandbox, estados, autorização e publicação de derivados |
| 14 | feat/visualizador-pdf-operacional | 12–13/D03–D04; leitor autorizado, Range e revogação |
| 15 | feat/visualizador-docx-operacional | 12–14/D03–D04; conversão isolada e leitura, sem execução Office |
| 16 | feat/visualizador-xlsx-operacional | 12–13/D03–D04; grade paginada somente leitura de valores, sem fórmulas ativas |
| 17 | feat/busca-operacional | 08–12/D08; índice PostgreSQL reconstruível, pesquisa/autocomplete autorizados; busca básica P1 conforme D08 |
| 18 | feat/portabilidade-operacional | 03–04,07–12,17; import/export real, manifesto, colisões, roundtrip instância limpa |
| 19 | refactor/workspace-integrado | 05–18; UX própria, PT-BR, acessibilidade, navegação, estados/erros |
| 20 | feat/seguranca-operacional | 05–09,12–19; MFA, sessões, auditoria e hardening |
| 21 | feat/observabilidade-operacional | 13,20/D04–D06; HTTPS/proxy controlado, filas, métricas, alertas, operação |
| 22 | feat/backup-integral-operacional | 02–04,05–21; backup integral/restore e upgrade entre builds com novo schema |
| 23 | ci/gates-alpha-reproduziveis | 01–22; auditorias, pinning, SBOM, licenças, gates de CI e artefato rastreável |
| 24 | test/aceite-alpha-controlado | 00–23; T01–T09 no escopo aceito em laboratório; evidências reais, sem lacunas críticas aplicáveis |
| 25 | chore/prepara-candidata-alpha | 24 aprovado; preparar candidata, limitações e notas sem publicar |
| 26 | docs/release-alpha-laboratorio | 25 aprovado e autorização separada; pré-release de laboratório, tag develop somente conforme política ADR 0013 e autorização específica; main intacta |
| 27 | test/validacao-host-pos-alpha | 26 publicada e acesso/autorização do operador; primeiro teste físico com dados fictícios, não produção |
| 28 | feat/indexacao-documental-operacional | 17,20–27 e decisão pós-alpha; indexação extraível, autorizada |
| 29 | feat/grafo-favoritos-operacionais | 11,17,19,27 e decisão pós-alpha; grafo/outline/favoritos |
| 30 | feat/api-webhooks-operacionais | 08–09,18,20–23,27 e decisão pós-alpha; tokens/webhooks/n8n |

## Gates

A (00–04): confiabilidade e recuperação do núcleo, sem perda/sobrescrita silenciosa. B (05–09): modelo persistente e autorização/revogação concorrente. C (10–19): jornadas operacionais e isolamento, arquivos hostis e portabilidade. D (20–25): segurança, observabilidade, backup/upgrade integral, aceite em laboratório. E (26): publicação separada de pré-release identificável, sem deploy. F (27): avaliação do destino físico e recuperação após publicação; produção estável continua sujeita a gates completos. 28–30 são posteriores/opcionais; não forçar alteração de escopo.

Ambientes pré-release exclusivamente controlados, inclusive restore em segundo runner/VM descartável. Não exigir máquina física antecipadamente, não afirmar teste de host alvo, durabilidade física, capacidade ou RPO/RTO real sem execução. Política detalhada de publicação e conciliação dos documentos de gate: [ADR 0013](../DECISOES/0013-baseline-e-politica-alpha.md).

## Prompt reutilizável para qualquer agente

Copiar e preencher ID/objetivo conforme tabela, acrescentando requisitos/aceite relevantes. É um modelo para trabalho futuro, não instrução de executar todas as tarefas de uma vez.

```text
TAREFA [ID] — [objetivo e critérios verificáveis]
Repositório: https://github.com/caiotomaza/cianita/tree/develop
Branch exclusiva: [branch da tabela].
Use AGENTS.md e docs/README.md, HANDBOOK, CONTEXTO_E_CONTINUIDADE,
ROTEIRO_ALPHA, requisitos, ADRs, matriz, issues, código e testes atuais.
Se disponível, use a skill de engenharia de software. Não dependa dela.
ANALISAR → PLANEJAR → APLICAR → VALIDAR → REGISTRAR → INTEGRAR.
Confirme dependências e SHA atual de develop; se bloqueado, registre causa.
Implemente a jornada operacional usando candidatos existentes quando adequados.
Não declare PoC, PR ou teste isolado como entrega completa.
Faça testes unitários reais e integração/PG/E2E/falhas conforme impacto.
Somente ambientes controlados e dados sintéticos antes da alpha;
nenhum teste na máquina do usuário/NAS/host de destino.
Atualize CHANGELOG.md em [Não lançado], docs/ADRs/requisitos/matriz/risco
e checkpoint conforme impacto. Registre evidências saneadas conforme AGENTS.
Commit semântico PT-BR, push, PR para develop, diff e CI no SHA exato.
Durante ADR 0018, merge ordinário em develop na mesma execução se permitido
sem aguardar CI remota; registrar estado, confirmar integração e limpar branch
exclusiva se possível, sem esperar CI pós-merge. Não ignorar falha relevante
conhecida; corrigir regressões e preservar pendência de aceite. Antes da 24,
restaurar CI estrita; gates de publicação e main nunca são flexibilizados.
Não altere main, proteção, release, licença ou produção sem autorização própria.
```

Para 26 e 27, este modelo não é autorização de publicação/deploy/acesso físico. Necessária solicitação específica do mantenedor após os gates. Ver [DoD](DEFINICAO_DE_PRONTO.md).

## Continuidade 31–35

Sequência de gates sem inventar prompts detalhados ausentes: 31–33 estabilização pós-alpha, correções, consolidação de evidências físicas e preparação de candidata final (escopo/branches específicos em pedidos próprios); 34 PR develop → main, revisão humana independente e CI/gates completos; 35 publicação v1.0.0 estável sobre main homologada, autorização separada, sem deploy implícito. 28–30 condicionais, Android gate separado; beta/RC público opcional. 00A formaliza design próprio a partir de pesquisa não normativa.

Checkpoint tarefa 04: PR #51 implementa aplicação e validações; confirmar CI de 11 jobs e critérios específicos antes de avançar 05.

### Atualização da tarefa 05 — 11/12/2026

05: código, schema, UI, recuperação administrativa local, transferência e backup core-v4 implementados na PR #52; gate integral pendente. Tarefa 06 não iniciada.

### Atualização da tarefa 06 — 11/12/2026

05 integrada (#52, CI 48868765079 11/11). 06 em PR #53, implementação candidata de owner único, convites, UI/API, associação e backup core-v5; validação integral pendente. 07 não iniciada.

### Atualização 07

06 integrada #53 em 1e148beae42241f7bc78c9e42cc49ea1d2fe928c; 07 implementada na PR #54, fingerprint core-v6 medido, gates finais pendentes. 08 não iniciada.

### Atualização 08

#56 integrada e validada; #57 continua a ACL granular (08). DDL core-v7 medido e contrato 8 registrado; CI PHP/PG e concorrência aprovadas em head intermediário. Revalidar head final, E2E e restore antes de integrar; 09 exige gestão/auditoria completa.
