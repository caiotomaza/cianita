# Handbook de engenharia — Cianita

> **Regra vigente desde a R41.** Siga o [fluxo local](../LEIA-ME-LOCAL.md) na pasta original e exclusivamente na stack `cianita`. Procedimentos anteriores de cópia, stacks paralelas e empacotamento são históricos. ZIP e hash externo somente sob solicitação explícita.

**R38** — [ADR 0020](DECISOES/0020-contas-grupos-recuperacao.md). Serializar alterações de identidade, impedir grupo sem administrador, restringir operações de senha ao titular e nunca registrar códigos ou credenciais SMTP.

**r37:** [contrato de perfil/pesquisa](DESIGN/PERFIL_E_PESQUISA_R37.md). Não reintroduzir atalhos de conta no cabeçalho ou o contador/atalho de armazenamento no rodapé; não alterar as guardas de sessão e importação.

**r36:** [login e sessão](DESIGN/LOGIN_R36.md). Relembrar utiliza a sessão existente com limite absoluto; desmarcar conserva inatividade. Não autoriza recaller ou alteração de ACL.

**r35:** [contrato de retomada](DESIGN/RETOMADA_WORKSPACE_R35.md). A preferência local não concede autorização nem recupera rascunhos; histórico de edição usa journal confirmado. Auditoria integral continua planejada.

**r34:** [contrato de progresso e histórico](DESIGN/IMPORTACAO_E_FEEDBACK_R33.md#refinamento-r34). Manter percentual acumulado por pasta e histórico por janela do painel; somente o novo lote executa; temporizadores reiniciados. RPD v1.2.

**r33:** [contrato de importação e feedback](DESIGN/IMPORTACAO_E_FEEDBACK_R33.md), [entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R33.md); preservar autorização, progressos reais e independência das ações. RPD v1.1 incorpora decisão recente.

> **Entrada técnica da documentação canônica.** Estado atual: **alpha experimental**, ZIP r32 experimental, [contorno Lista/Grade](DESIGN/CONTORNO_LISTA_GRADE_R32.md), sobre r31, [barra de endereço](DESIGN/BARRA_DE_ENDERECO_R31.md), sobre a [correção de build](DESENVOLVIMENTO/ENTREGA_LOCAL_R30.md) sobre a [implementação parcial r29](DESENVOLVIMENTO/ENTREGA_LOCAL_R29.md). Evidências de `develop` de novembro de 2026 são históricas. Este handbook aponta para documentos especializados; não substitui o código, os testes ou as ADRs.

## Orientação para desenvolvimento

- **Retomada:** ler [AGENTS.md](../AGENTS.md), [contexto e continuidade](DESENVOLVIMENTO/CONTEXTO_E_CONTINUIDADE.md) e [roteiro Alpha](DESENVOLVIMENTO/ROTEIRO_ALPHA.md) antes de agir; conferir a pasta atual, manifesto e gates locais; não consultar GitHub/Codex nem repetir PoCs ou depender de chats anteriores. Referências remotas são históricas.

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

## Entrada para uma tarefa — fluxo local vigente

1. Ler AGENTS, [regras permanentes](REGRAS_PERMANENTES_DE_DESENVOLVIMENTO.md), [padrão de segurança](SEGURANCA/PADRAO_PERMANENTE_SEGURANCA_ESTABILIDADE_TESTES.md), requisitos, ADRs e código pertinentes; conferir versão/hash da árvore local.
2. Analisar e planejar critérios, riscos, testes negativos e recuperação.
3. Implementar somente o escopo autorizado na pasta atual; em auditoria, registrar documentação sem modificar código operacional.
4. Testar e validar localmente; preservar evidência de falhas e testes não executados. Não usar GitHub/Codex nem promover com P0/P1 ou evidência crítica ausente.
5. Registrar, revisar diff, atualizar docs/changelog e registrar a validação local; manter baseline anterior.

A licença permanece **AGPL-3.0-only**. Consultar a [auditoria r28](DESENVOLVIMENTO/AUDITORIA_INTEGRADA_R28.md). CI antiga não comprova a versão atual.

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

## Modo local r5

O mantenedor solicitou pacote ZIP sem GitHub/Codex. Aplicar o modo vigente no [AGENTS](../AGENTS.md), consultar [interface r5](DESIGN/MEU_ESPACO_E_WORKSPACE.md) e [relatório](DESENVOLVIMENTO/ENTREGA_LOCAL_R5.md). Integração e teste remoto não são requisitos da entrega local nem autorizados. Preservar código, documentação, evidências e segredos; validação parcial não homologa.

### Contrato HTTP local r11

`GET /api/space/trash?cursor=...` retorna `items`, `next_cursor` e `can_empty`; mantém `data`, `archived_folders`, `deleted_vaults` como projeções da página. Cursor não concede autorização, listagem reavalia ACL e usa data/tipo/ID. `POST /api/space/trash/empty` exige `confirm` aceito e gate `trash.auto_purge`, restringe a operação aos cofres próprios e retorna `removed`/`deferred`. Restauração e movimentação usam endpoints versionados existentes. [Contrato](DESIGN/INTERACOES_R11.md).

### Contrato HTTP local r12

`POST /api/vaults/{vault}/notes/{note}/preview`: resposta `data.frontmatter` é `null` sem cabeçalho delimitado ou `{properties,raw}` com propriedades planas e `raw` apenas no fallback não suportado. `html` contém o corpo reconstruído por allowlist com marcação gerada de callouts e tabela. `metadata` e `version` preservados. Nenhuma alteração de ACL, escrita ou limites de prévia. [Leitura r12](DESIGN/LEITURA_MARKDOWN_R12.md).

### Contrato local r13

Iconografia uniforme via `--icon-size` e `AppIcon`, abertura explícita da árvore via `retainExpandedFolders`, `layoutGraph` com estratégia adaptativa e `graphFrame` para enquadramento. O grafo usa a consulta e o snapshot autorizados de `KnowledgeController`, com leitura em lotes e sinalização de análise parcial. [Contrato](DESIGN/NAVEGACAO_E_ICONOGRAFIA_R13.md) e [HTTP](ARQUITETURA/CONTRATOS_HTTP_E_EVENTOS.md).

## Histórico — procedimento remoto anterior (inativo)

### Entrada para uma tarefa no fluxo remoto histórico

1. Verificar `AGENTS.md` da raiz e a versão da branch `develop`; ler issue, requisitos e ADR pertinente.
2. Abrir branch curta de `develop`; definir teste negativo de acesso entre cofres e casos de falha quando houver persistência.
3. Modificar uma fatia revisável de código, testes, changelog e documentação afetada, sem mudanças cosméticas no restante.
4. Rodar verificações apropriadas; registrar o que foi **executado**, **falhou** ou **não executado**.
5. Abrir PR para `develop`, revisar diff, testes e estado dos checks; integrar sem aguardar CI remota enquanto vigente a [ADR 0018](DECISOES/0018-integracao-temporaria-alpha.md). Confirmar merge antes de excluir branch; aceite segue pendente até evidência, gate estrito retorna antes de 24.

A licença permanece **AGPL-3.0-only**. Uma aprovação de CI isolada não comprova integridade dos dados, segurança de produção ou restauração.

