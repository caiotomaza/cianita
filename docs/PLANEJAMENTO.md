# Plano de desenvolvimento, organização e implantação

> **Baseline verificada:** `develop` em 15/11/2026 (alpha). Este documento especifica sequência de execução e critérios de aceite; não marca como implementado o que está apenas planejado. Não há previsão de duração sem medições de esforço e ambiente.

## Continuidade do plano

O [roteiro de integração operacional v2](DESENVOLVIMENTO/ROTEIRO_ALPHA.md) detalha as 31 tarefas posteriores à primeira rodada de PoCs. O [checkpoint](DESENVOLVIMENTO/CONTEXTO_E_CONTINUIDADE.md) registra o estado real e bloqueadores. Não repetir a rodada original nem confundir integração com conclusão. Antes da primeira alpha, somente testes em CI, contêineres ou VMs descartáveis; máquina física de destino após publicação, mediante autorização. Política de pré-release e gates delimitados pela ADR 0013; produção mantém requisitos completos.

## Objetivo e restrições

Entregar uma plataforma web **self-hosted** de cofres Markdown para uso pessoal ou pequenos grupos, em NAS/homelab; não desenvolver SaaS, multiempresa ou serviços externos obrigatórios. Priorizar **integridade de dados > segurança > recuperabilidade > confiabilidade > manutenibilidade > usabilidade > desempenho**.

Preservar o monólito Laravel 13 + Vue 3/TypeScript, PostgreSQL para metadados, Markdown privado para conteúdo, Redis, Docker Compose e FrankenPHP. Conservar **AGPL-3.0-only** e obrigações aplicáveis ao software disponibilizado por rede.

## Diagnóstico de partida

| Área | Estado verificado | Consequência |
| --- | --- | --- |
| Base Laravel/Vue/Compose | **Implementado (alpha)** por PR [#1](https://github.com/caiotomaza/cianita/pull/1) | É possível desenvolver incrementos sobre `develop` |
| Documentação central | **Implementada** por PR [#8](https://github.com/caiotomaza/cianita/pull/8) | Preservar pastas e links existentes |
| Autenticação/cofres/notas | **Implementado (base)**, com testes iniciais | Ampliar testes negativos e fluxos de erro |
| Controle otimista de versão | **Implementado** (HTTP 409) | Recuperação do rascunho e falha de persistência ainda precisam de teste |
| Lockfiles PHP/Node | **Implementado na PR #11**, [#2](https://github.com/caiotomaza/cianita/issues/2) | Instalar por locks; monitorar advisories e atualizar digests deliberadamente |
| Consistência banco/Markdown | **Journal experimental integrado #13; bloqueador P0 remanescente**, [#3](https://github.com/caiotomaza/cianita/issues/3) | A transação de banco não abrange arquivos |
| Backup e restauração | **Bloqueador P0**, [#4](https://github.com/caiotomaza/cianita/issues/4) | Não usar como cópia única de notas importantes |
| Proteção/limpeza de branches | **Pendente de configuração administrativa**, [#9](https://github.com/caiotomaza/cianita/issues/9) | Evitar merges incorretos e branches residuais |
| Anexos/importação/n8n | **Planejados**, [#5](https://github.com/caiotomaza/cianita/issues/5) e [#7](https://github.com/caiotomaza/cianita/issues/7) | Não expandir superfície antes dos controles centrais |

## Etapa G0 — Governança e fundação de engenharia

**Objetivo:** estabelecer fluxo rastreável para alterações pequenas e seguras.

1. Preservar `main` como branch padrão/linha de release e `develop` como integração; branches temporárias saem de `develop`.
2. Resolver [#9](https://github.com/caiotomaza/cianita/issues/9): proteção real de `main` e `develop` e checks de CI obrigatórios no gate final (ADR 0018; não alterar configurações na exceção), configuração nativa **Automatically delete head branches** e eliminação de refs antigas já integradas. Uma PR fechada sem merge **não** autoriza exclusão sem revisão.
3. Revisar `AGENTS.md`, o template de PR, [fluxo Git](DESENVOLVIMENTO/FLUXO_GIT_CI_CD.md) e [definição de pronto](DESENVOLVIMENTO/DEFINICAO_DE_PRONTO.md). O merge para develop segue revisão de diff, verificações disponíveis e [ADR 0018](DECISOES/0018-integracao-temporaria-alpha.md): temporariamente não aguardar jobs remotos; manter gates críticos e restabelecer CI estrita antes da homologação.
4. Manter `docs/README.md` como índice canônico e [Handbook](HANDBOOK.md)/[Runbook](RUNBOOK.md) como portas de entrada. Preservar diretórios documentais `ARQUITETURA/`, `DECISOES/`, `DESENVOLVIMENTO/`, `INFRAESTRUTURA/` e `SEGURANCA/`; não renomear em massa sem benefício e migração de links testada.

**Aceite:** duas branches permanentes com regras ativas; novo PR comum tem base `develop`, checks comprovados e limpeza de sua branch; documentação consistente com estado real. **Configuração de GitHub não é efetuada por este plano.**

## Etapa F1 — Núcleo confiável (P0, ordem crítica)

| Ordem | Trabalho | Evidência de aceite |
| --- | --- | --- |
| F1.1 (concluído no escopo #2) | [#2 — reprodutibilidade](https://github.com/caiotomaza/cianita/issues/2): gerar, revisar e versionar `composer.lock` e `package-lock.json`; usar `npm ci`; revisar imagens e dependências | Instalação do zero e build CI com versões fixadas, lint, testes, typecheck e smoke test em PostgreSQL |
| F1.2 | [#4 — backup/restore inicial](https://github.com/caiotomaza/cianita/issues/4): ponto lógico coerente de PostgreSQL + Markdown legado/revisões/journal; manifesto e SHA-256, segredos separados | Restore isolado do núcleo com hashes, login, isolamento por cofre e leitura/escrita verificáveis; destino independente/RPO/RTO e host limpo permanecem gates operacionais |
| F1.3 | [#3 — integridade](https://github.com/caiotomaza/cianita/issues/3): migração legada supervisionada após restore inicial e conclusão da durabilidade/reconciliação da [ADR 0002](DECISOES/0002-consistencia-de-notas.md) | Fault injection, SIGKILL, disco cheio, commit incerto, hashes e originais preservados, sem perda ou substituição silenciosa; aprovação final depende de prova |
| F1.4 | Endurecer testes/segurança do núcleo: autorização em todas as rotas, 409, CSRF, XSS, paths e versões | Testes negativos e de integração **com PostgreSQL real**, além da suíte rápida; resultados anexados ao PR |

**Dependência:** a PR #13 já introduziu o journal experimental. A ordem restante proposta é backup/restore inicial do núcleo atual (#4), migração legada supervisionada, depois concluir durabilidade/reconciliação (#3); ampliar backup integral após evolução do modelo. A solução de backup precisa conhecer o protocolo de consistência do storage, mas não depende de entidades futuras. Testes com SQLite não substituem o PostgreSQL para invariantes de transação, locking e crash. Uma CI verde não substitui restauração validada.

## Etapa F2 — MVP útil de cofres

1. **Permissões e contas:** implementar [#6 — membros](https://github.com/caiotomaza/cianita/issues/6), revogação, auditoria de concessões e remoções, impedir escalada e último proprietário sem sucessor. Distinguir administrador da instância do proprietário de cofre.
2. **Editor confiável:** mover orquestração de persistência de controllers grandes para services/actions conforme a necessidade; melhorar Markdown/preview com sanitização, atalhos, estados de erro e rascunho recuperável após HTTP 409.
3. **Estrutura lógica:** especificar caminhos, pastas, títulos, `[[links]]`, backlinks, frontmatter e tags preservados. UUID físico não equivale ao caminho do Obsidian.
4. **Anexos privados:** validar extensões e tipo real, limites, autorização em upload/download, symlinks e caminhos; testar IDOR e arquivos maliciosos.
5. **Portabilidade:** implementar [#5 — importação/exportação](https://github.com/caiotomaza/cianita/issues/5), ZIP com manifesto versionado, prévia de conflitos e testes de ida e volta. Nunca afirmar compatibilidade de plugins ou sincronização nativa com Obsidian.
6. **Busca autorizada e restauração de notas arquivadas:** somente após política e esquema suficientes; índices reconstruíveis, sem vazamento entre cofres.

**Aceite:** jornadas completas de login, criar cofre, editar, compartilhar, anexar e exportar/reimportar em dados de teste, com isolamento, falhas de rede e concorrência ensaiados. Veja [requisitos](ESCOPO_E_REQUISITOS.md) e [roadmap](ROADMAP.md).

## Etapa F3 — Homologação e aplicação no NAS/homelab

**A implantação experimental de laboratório não é release.** A sequência abaixo é **planejada**, condicionada a F1 e critérios de segurança, sem execução implícita:

1. Definir máquina, volumes persistentes, capacidade, backup fora do host, redundância elétrica/energia e responsáveis pela recuperação. Não inventar SLA/RPO/RTO.
2. Separar desenvolvimento, CI, homologação e instância final por dados, credenciais e endpoints. Testar em host limpo com dados sintéticos antes de usar notas pessoais.
3. Fixar artefatos/imagens por revisão verificável, proteger `.env`/`APP_KEY` e restringir rede. Aplicação via loopback/HTTPS por proxy; acesso remoto preferencialmente VPN autenticada. PostgreSQL, Redis e storage não devem expor serviços.
4. Executar build, migrations revisadas, verificações PostgreSQL/Redis, smoke tests HTTP e CRUD com autorização. Serviço `healthy` não é prova de funcionalidade.
5. Ensaiar backup e **restauração independente**, incluindo falha parcial, permissões, hashes e continuidade de chaves; registrar tempos de recuperação medidos.
6. Promover `develop` a `main` só em PR de release com gates completos, tag no commit correto, changelog e rollback/roll-forward compatível com dados.
7. Monitorar logs sem conteúdo de notas, integridade, espaço, processos e resultados de backup; registrar falhas e executar exercícios periódicos de restore.

Referências operacionais: [Runbook](RUNBOOK.md), [implantação](INFRAESTRUTURA/IMPLANTACAO_E_AMBIENTES.md), [backup](INFRAESTRUTURA/BACKUP_E_RESTAURACAO.md) e [DoD](DESENVOLVIMENTO/DEFINICAO_DE_PRONTO.md).

## Etapa F4 — Automações e melhorias posteriores

Só depois de autorização robusta, auditoria e recuperação: [#7 — API com escopos por cofre e n8n](https://github.com/caiotomaza/cianita/issues/7), tokens revogáveis, webhooks assinados e idempotência. 2FA, métricas e alarmes entram na operação conforme riscos. Grafos, PWA/offline, colaboração simultânea e IA permanecem **exploratórios**, não pressupostos.

## Organização de pastas — decisão de manutenção

```text
AGENTS.md / README.md / CONTRIBUTING.md   entradas e regras da raiz
app/           Laravel (HTTP, Models, Policies; Services/Actions quando necessários)
bootstrap/ config/ database/ routes/ tests/   convenções nativas Laravel
resources/js/  Vue 3 e TypeScript
resources/views/  Blade e integração web
docker/        configuração FrankenPHP/Caddy
compose.yaml / Dockerfile   definição de serviços e imagem
docs/
  README.md    índice canônico
  HANDBOOK.md  entrada de engenharia
  RUNBOOK.md   entrada de operação
  PLANEJAMENTO.md  plano e dependências
  ARQUITETURA/ DECISOES/ DESENVOLVIMENTO/ INFRAESTRUTURA/ SEGURANCA/
.artifacts/    evidências locais fora do Git (não versionar)
```

**Não reorganizar** diretórios padrão do Laravel apenas para impor um layout genérico `src/`. Mudanças de módulos e caminhos físicos precisam de motivação, teste, atualização dos imports/autoload e ADR quando alterarem contrato ou persistência.

## Governança de tarefa, evidências e critérios de parada

- **Issue:** problema, risco, RF/RNF, escopo, aceite, testes positivos/negativos, recuperação e docs afetadas.
- **PR:** base `develop`, Conventional Commits em pt-BR, diff revisado, CI no SHA do head, análise de segurança e links para evidências. Atualizar changelog em [Não lançado] e documentação afetada no mesmo commit lógico; conferir links e IDs, justificar N/A e registrar evidências reais.
- **Rastreabilidade local:** identificar execuções relevantes como `YYYY-MM-DD_HH-MM-SS__acao__alvo` e guardar `.log`, `.relatorio.md` e `.evidencias.json` em `.artifacts/` ignorado, sem dados privados. CI guarda artefatos protegidos com retenção.
- **Parar e investigar:** perda ou divergência de Markdown/DB, acesso cruzado, segredos expostos, migração irreversível sem recuperação, falha relevante de CI observada ou restore não confiável; CI pendente isoladamente não bloqueia merge ordinário na exceção ADR 0018.
- **Entrega concluída:** commit/PR realmente integrados em `develop`, resultado de checks no commit exato, documentação revisada e confirmação da branch final. **Release** e **deploy** são processos separados, sem promoção automática.

Backlog existente: [issues](https://github.com/caiotomaza/cianita/issues); critérios de qualidade: [DoD](DESENVOLVIMENTO/DEFINICAO_DE_PRONTO.md).

## Baseline candidata

A [ERS CIANITA-ERS-001 rev. 0.1](BASELINE_ERS_001.md) propõe decomposição de F2 e novos requisitos. D01–D08 precisam de decisão formal; não executar ampliação irreversível por pressuposição. F0 administrativo permanece pendente na #9.

**Tarefa 20 (F3/P0):** ensaio candidato de captura/restore do núcleo atual também reduz incerteza do F1.2, sem liberar migração legada real. Modelo integral de acervo e ACL ainda não persistido; D05/D06, #3/#4/#6 e gates de host/upgrade/backup independente continuam pendentes. Ver [ADR 0012](DECISOES/0012-backup-pareado-laboratorio.md).

**Tarefa 21:** [matriz](MATRIZ_HOMOLOGACAO_ERS.md) e [relatório](DESENVOLVIMENTO/HOMOLOGACAO_ALPHA.md) auditam os incrementos. Gate final bloqueado; retornar à ordem crítica F1.2 (#4) → F1 (#3) → ACL (#6) → acervo/portabilidade (#5) conforme decisões aceitas. Não promover main, não anunciar candidata aprovada.

**Tarefa 22 (F4/P2):** PoC e ensaios isolados de texto documental; escopo de operação permanece diferido, condicionado à aprovação formal e aos bloqueadores #3/#4/#6. [ADR 0009](DECISOES/0009-busca-autorizada.md).

**Tarefa 23 (F4/P2):** navegação candidata por lista de adjacência, outline e favoritos; operação diferida, sem promoção de RF-18 ou gate alpha. [ADR 0005](DECISOES/0005-caminhos-logicos.md).

**Tarefa 24 (F3/F4/P2):** regras candidatas de API/eventos sem ativação. Completar #3/#4/#6 e gate operacional antes de expor automações; #7 permanece aberta. [ADR 0003](DECISOES/0003-api-e-eventos.md).

## Política vigente — tarefa 00

[ADR 0013](DECISOES/0013-baseline-e-politica-alpha.md) e [roteiro](DESENVOLVIMENTO/ROTEIRO_ALPHA.md) prevalecem sobre propostas históricas: alpha controlada com todos P0/P1 aplicáveis e restore independente, publicação separada em develop, primeiro host físico autorizado depois, estabilização e promoção humana para main. RPO/RTO reais, limites físicos e retenção pendentes; não liberar dados reais.

## Decisão complementar — 00A

A [fundação visual](DESIGN/README.md) é introduzida antes de 01 para reduzir divergência nas jornadas futuras. Componentes e estados somente quando exigidos por fluxos reais. [ADR 0014](DECISOES/0014-fundacao-design-system.md); os gates de laboratório, integração, acessibilidade e homologação permanecem distintos. Não autoriza publicação.
