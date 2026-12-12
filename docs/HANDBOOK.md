# Handbook de engenharia — Cianita

> **Entrada técnica da documentação canônica.** Estado verificado em `develop` em 15/11/2026: aplicação **alpha**. Este handbook aponta para documentos especializados; não substitui o código, os testes ou as ADRs.

## Orientação para desenvolvimento

- **Retomada:** ler [AGENTS.md](../AGENTS.md), [contexto e continuidade](DESENVOLVIMENTO/CONTEXTO_E_CONTINUIDADE.md) e [roteiro Alpha](DESENVOLVIMENTO/ROTEIRO_ALPHA.md) antes de agir; conferir o estado Git/CI atual, não repetir PoCs nem depender de chats anteriores.

- **Baseline candidata:** [ERS e rastreabilidade](BASELINE_ERS_001.md), sem substituir requisitos vigentes.
- **Produto e limites:** [visão do produto](VISAO_DO_PRODUTO.md), [requisitos com IDs e status](ESCOPO_E_REQUISITOS.md) e [roadmap](ROADMAP.md).
- **Ordem de implementação e entregas verificáveis:** [plano de desenvolvimento e implantação](PLANEJAMENTO.md), [riscos](REGISTRO_DE_RISCOS.md) e [definição de pronto](DESENVOLVIMENTO/DEFINICAO_DE_PRONTO.md).
- **Arquitetura:** [visão geral](ARCHITECTURE.md), [modelo de dados](ARQUITETURA/MODELO_DE_DADOS.md) e [contratos HTTP](ARQUITETURA/CONTRATOS_HTTP_E_EVENTOS.md).
- **Segurança:** [autenticação e autorização](ARQUITETURA/AUTENTICACAO_E_AUTORIZACAO.md), [matriz de acesso](SEGURANCA/MATRIZ_DE_ACESSO.md) e [modelo de ameaças](SEGURANCA/MODELO_DE_AMEACAS.md).
- **Engenharia:** [convenções de código](DESENVOLVIMENTO/PADROES_DE_CODIGO.md), [testes](DESENVOLVIMENTO/TESTES_E_QUALIDADE.md) e [Git/CI/CD](DESENVOLVIMENTO/FLUXO_GIT_CI_CD.md).
- **Operação:** [runbook](RUNBOOK.md), [Docker](INFRAESTRUTURA/TOPOLOGIA_DOCKER.md), [configuração/segredos](INFRAESTRUTURA/CONFIGURACAO_E_SEGREDOS.md) e [backup/restauração](INFRAESTRUTURA/BACKUP_E_RESTAURACAO.md).

## Pesquisa de produto e UX

Consultar [estudo comparativo](PESQUISA/ESTUDO_OBSIDIAN.md) e [proposta de experiência própria](PESQUISA/PROPOSTA_UX_CIANITA.md) para desenvolver editor, navegação, acervo e fluxos de recuperação. São referências não normativas, subordinadas à ERS, às ADRs e aos gates de integridade/autorização. Não transformar padrões de terceiros em dependência ou copiar identidade visual.

## Estrutura real e limites entre camadas

| Local | Responsabilidade no código atual | Evolução permitida |
| --- | --- | --- |
| `app/Http/Controllers/` e `routes/` | Borda HTTP, sessão, cofres e notas | Controllers enxutos e FormRequests quando houver complexidade |
| `app/Models/`, `app/Policies/` | Metadados Eloquent e autorização | Toda nova operação de cofre mantém checagem no servidor |
| `app/Console/` | Provisionamento via CLI | Sem autorregistro público por padrão |
| `database/migrations/` | Esquema do PostgreSQL | Mudanças com testes, avaliação de dados e recuperação |
| `resources/js/`, `resources/views/` | Vue/TypeScript e integração com Laravel | Melhorias incrementais, sem segundo backend |
| `storage/app/private/` | Conteúdo Markdown em volume privado | Sem publicação web direta, sem tratar UUID físico como caminho lógico |
| `docker/`, `compose.yaml`, `Dockerfile` | Contêineres e ambiente | Conservar PostgreSQL, Redis, FrankenPHP e volumes persistentes |
| `tests/` e `.github/workflows/ci.yml` | Testes e verificações em CI | Ampliar testes PostgreSQL, falha, autorização e recuperação |
| `docs/` | Documentação canônica em Markdown | Preservar links relativos e diretórios existentes |

**Decidido:** manter a estrutura convencional Laravel na raiz. Não mover `app/` para `src/`, nem subdividir prematuramente em pacotes, módulos físicos ou microsserviços. Uma extração para Actions/Services ocorre por necessidade de domínio e junto de testes.

## Decisões arquiteturais

- [ADR 0001 — monólito modular](DECISOES/0001-monolito-modular.md): **aceita**.
- [ADR 0002 — consistência entre PostgreSQL e Markdown](DECISOES/0002-consistencia-de-notas.md): **adotada experimentalmente** na PR #13; SIGKILL em CI verificado, sem prova de durabilidade física, migração legada ou restauração.
- [ADR 0003 — API/eventos externos](DECISOES/0003-api-e-eventos.md): **proposta**, sem n8n integrado.

## Entrada para uma tarefa

1. Verificar `AGENTS.md` da raiz e a versão da branch `develop`; ler issue, requisitos e ADR pertinente.
2. Abrir branch curta de `develop`; definir teste negativo de acesso entre cofres e casos de falha quando houver persistência.
3. Modificar uma fatia revisável de código, testes, changelog e documentação afetada, sem mudanças cosméticas no restante.
4. Rodar verificações apropriadas; registrar o que foi **executado**, **falhou** ou **não executado**.
5. Abrir PR para `develop`, revisar diff, testes e estado dos checks; integrar sem aguardar CI remota enquanto vigente a [ADR 0018](DECISOES/0018-integracao-temporaria-alpha.md). Confirmar merge antes de excluir branch; aceite segue pendente até evidência, gate estrito retorna antes de 24.

A licença permanece **AGPL-3.0-only**. Uma aprovação de CI isolada não comprova integridade dos dados, segurança de produção ou restauração.

## Contratos obrigatórios de evolução

Toda tarefa deve confrontar [RP-01–06](REGRAS_DO_PRODUTO.md) com RF/RNF e ADRs pertinentes. O [guia normativo de design](DESIGN/PADROES_DE_INTERFACE.md) e [Design System](DESIGN/README.md) orientam frontend, enquanto [padrões de código](DESENVOLVIMENTO/PADROES_DE_CODIGO.md) e [DoD](DESENVOLVIMENTO/DEFINICAO_DE_PRONTO.md) governam manutenção, validação e entrega.

## Cliente móvel planejado

[Kotlin/APK nativo](MOBILE/CLIENTE_ANDROID.md), API versionada futura, servidor Compose como fonte de verdade, HTTPS sobre rede do operador. Nenhum contrato móvel operacional; preservar gates do núcleo.

## Mapa de estrutura e nomenclatura

Consulte [estrutura do repositório](DESENVOLVIMENTO/ESTRUTURA_DO_REPOSITORIO.md) para localizar serviços de notas/backup, candidatos por domínio, módulos de frontend, suites PHP, probes e smoke tests. Os diretórios documentais canônicos continuam estáveis. O [checkpoint](DESENVOLVIMENTO/CONTEXTO_E_CONTINUIDADE.md) registra integrações e bloqueadores; reorganização não ativa PoCs.

## Direção de engenharia vigente

[ADR 0013](DECISOES/0013-baseline-e-politica-alpha.md) consolida D01–D08, busca básica e leitores P1, mantendo propostas técnicas não deliberadas; ver [matriz](MATRIZ_HOMOLOGACAO_ERS.md) e [roteiro](DESENVOLVIMENTO/ROTEIRO_ALPHA.md). Nenhuma nova operação implementada.

## Bootstrap e ambiente de engenharia

[ADR 0015](DECISOES/0015-bootstrap-seguro.md) separa criação de configuração, preflight de dados e migrations explícitas. `composer setup` não provisiona nem instala; apenas verifica. PHP 8.4.1+ na linha 8.4 e Node 22.12+ na linha 22 são a baseline de testes; runtime exclusivamente Compose. Consultar [dependências](INFRAESTRUTURA/ATUALIZACAO_DE_DEPENDENCIAS.md), [implantação](INFRAESTRUTURA/IMPLANTACAO_E_AMBIENTES.md) e [testes](DESENVOLVIMENTO/TESTES_E_QUALIDADE.md).

## Recuperação operacional do núcleo

O [ADR 0016](DECISOES/0016-backup-operacional.md) introduz comandos de operador Compose, sem socket no runtime, esquema explícito e autenticação do manifesto. O script host Python é auxiliar, não runtime nativo; testes antigos da ADR 0012 permanecem como regressão. Ver [backup](INFRAESTRUTURA/BACKUP_E_RESTAURACAO.md) e [qualidade](DESENVOLVIMENTO/TESTES_E_QUALIDADE.md). A CI passa de oito para dez jobs, sem dispensar os oito anteriores; #9 deve considerar os dois novos checks. Não usar evidência de laboratório como homologação de produção.

## Journal operacional — tarefa 03

[ADR 0017](DECISOES/0017-journal-duravel-autorizado.md): toda publicação usa vault → ator → nota → revisão; mutações de grants PostgreSQL serializam no vault e invalidam epoch. Extensão de contas/grupos/pastas deverá preservar a fronteira transacional. Não criar pendência em nome de ator implícito; preservar autoria histórica nula. Backup core-v2, testes PostgreSQL e restore independente exigidos. Ver [runbook](RUNBOOK.md).

### Migração de legado

O operador confiável usa `plan-legacy` e `apply-legacy` conforme [backup](INFRAESTRUTURA/BACKUP_E_RESTAURACAO.md), com operação baseline e marcador de falha. Não usar API, não atribuir autoria, não publicar sem restore independente do ponto.

## Identidade operacional

Referência: ADR 0004, ADR 0013 (D01), matriz de acesso e Runbook. A tarefa 05 introduz `Services/Identity/AccountService`, policies, FormRequests e telas administrativas separadas. Revalide estado e geração da credencial em qualquer nova superfície e sob lock em publicação; administração global nunca substitui autorização de cofre. Use a mesma ordem de locks de identidade/cofre/conta, não introduza exclusão física ou caminho paralelo de autenticação. A FK/trigger e o contrato de backup são parte do modelo, não apenas UI. Gate de integração depende de evidência no SHA correspondente.

## Engenharia de grupos (06)

`GroupService`, `KnowledgeGroupPolicy`, `GroupRequest` e `GroupController` compartilham regras entre UI/API. Locks de identidade (advisory 2147439121) serializam conta/sucessão/convites; constraints PG diferidas garantem espaço/titular/contas ativas. Nunca adicionar bypass em VaultPolicy/JournalAuthorization por papel de grupo. Associação não é ACL. Mudança de esquema exige contrato e ensaios de recuperação; ver ADR 0004, Runbook e matriz.

## Engenharia de árvore (07)

FolderService concentra mutações e leitura sob lock do cofre e conta, FolderNames reutiliza LogicalTree e TreeRecoveryContract verifica modelo no backup. Não usar caminhos lógicos no storage; note move só altera metadados e versão, sem interferir no journal. Não introduzir ACL paralela ou desvincular nota arquivada automaticamente. Ver ADR 0005, contrato HTTP, modelo e Runbook.

## ACL granular (08)

Usar AccessResolver para escopo de objetos e filtro de queries; nunca tratar can_edit do cofre como autorização da nota. Ordem advisory de identidade → cofre → conta → nota/revisão, GrantService com origem única, sem reusar cache de capacidade. Contratos futuros de jobs devem revalidar início/publicação/download. Ver ADR 0006 e matriz.
