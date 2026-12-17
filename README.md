# Cianita

**R41 · 17/12/2026** — [Desenvolvimento na pasta original e stack única](LEIA-ME-LOCAL.md). Sem empacotamento automático.

**R40 · 17/12/2026** — [Transferências, editor e validação](docs/R40.md) · [Iniciar no Windows](LEIA-ME-LOCAL.md). Versão experimental para laboratório isolado.

**Revisão anterior r37:** [perfil e pesquisa do Meu espaço](docs/DESIGN/PERFIL_E_PESQUISA_R37.md) e [entrega](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R37.md). Experimental, não homologada.

**Revisão anterior r36:** [login e identidade](docs/DESIGN/LOGIN_R36.md) e [entrega](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R36.md). Experimental, sem homologação de autenticação persistente.

**Revisão anterior r35:** [retomada do workspace e histórico de edições](docs/DESIGN/RETOMADA_WORKSPACE_R35.md) e [entrega](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R35.md). Experimental; build, integração e recuperação pendentes.

**Revisão anterior r34:** [progresso e histórico de importações](docs/DESIGN/IMPORTACAO_E_FEEDBACK_R33.md#refinamento-r34) e [entrega](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R34.md). Experimental; build integrado e recuperação pendentes.

**Revisão anterior r32:** [contorno Lista/Grade](docs/DESIGN/CONTORNO_LISTA_GRADE_R32.md) e [entrega](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R32.md). Experimental; build e recuperação pendentes.

**Revisão anterior r31:** [barra de endereço de arquivos](docs/DESIGN/BARRA_DE_ENDERECO_R31.md), [entrega e testes](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R31.md). Experimental, build integral e recuperação continuam pendentes.

**Revisão anterior r30:** [correção de compilação](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R30.md), sobre r29. Build integral ainda pendente de comprovação. Os registros anteriores são históricos; backup permanece bloqueado.

**Revisão experimental r29 (sobre a r28):** [auditoria integrada](docs/DESENVOLVIMENTO/AUDITORIA_INTEGRADA_R28.md), [regras permanentes](docs/REGRAS_PERMANENTES_DE_DESENVOLVIMENTO.md) e [padrão de segurança](docs/SEGURANCA/PADRAO_PERMANENTE_SEGURANCA_ESTABILIDADE_TESTES.md). [Implementação parcial r29](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R29.md): gate estrutural local, menu/editor e defesa de expurgo. Backup bloqueado por incompatibilidade de schema; não homologada. Sem GitHub/Codex.

**Cianita** é uma plataforma web independente e self-hosted para gestão de conhecimento pessoal e coletivo, organização de notas Markdown e acervos documentais privados, com controle de acesso, portabilidade, segurança e recuperação de dados. A aplicação está em desenvolvimento incremental; consulte o estado das funcionalidades abaixo. O projeto utiliza **Laravel 13, PHP 8.4 (mínimo 8.4.1), Vue 3, TypeScript, PostgreSQL, Redis e Docker Compose**.

> **Estado: base inicial (alpha).** O núcleo está em desenvolvimento e ainda não está pronto para guardar dados insubstituíveis. A rotina manual de backup/restore do núcleo está em validação de laboratório; não há agendamento ou homologação de produção. os lockfiles PHP/Node já estão versionados, mas persistência e recuperação ainda exigem homologação.

**Documentação do projeto:** [índice canônico](docs/README.md), [Handbook de engenharia](docs/HANDBOOK.md), [Runbook operacional](docs/RUNBOOK.md) e [plano de desenvolvimento/implantação](docs/PLANEJAMENTO.md). O estágio atual é alpha; as etapas propostas não representam funcionalidades implementadas.

Para contribuir ou retomar o desenvolvimento com qualquer agente, consulte [AGENTS.md](AGENTS.md), [contexto e continuidade](docs/DESENVOLVIMENTO/CONTEXTO_E_CONTINUIDADE.md) e [roteiro Alpha](docs/DESENVOLVIMENTO/ROTEIRO_ALPHA.md). Na linha local, o checkpoint deve ser revalidado contra o estado da pasta atual, manifesto e testes locais; referências Git/CI abaixo são históricas e não autorizam acesso remoto.

## O que funciona nesta base

- Login por sessão Laravel (CSRF, regeneração de sessão e limite de tentativas).
- Criação de usuários pelo console administrativo, sem cadastro público.
- Criação e seleção de cofres.
- Modelo de permissões por cofre: proprietário, editor e leitor.
- Criação, leitura, edição e arquivamento lógico de notas Markdown; restauração pelo backend, interface pendente.
- Markdown persistido em volume privado (não acessível diretamente pelo servidor web).
- Controle otimista por versão: edições desatualizadas retornam HTTP 409.
- Interface Vue responsiva, com temas claro, escuro e sistema, editor Markdown e workspace editorial compacto no pacote local r7.
- Contêineres isolados para aplicação, PostgreSQL, Redis e worker opcional.
- Endpoint Laravel `/up` e testes iniciais de isolamento/CRUD.

**Nesta cópia local:** gestão de compartilhamentos, modos de leitura Markdown, arquivo/restauração, referências, pesquisa de conteúdo e portabilidade Markdown limitada foram adicionados, ainda sem teste do runtime. Acervo, leitores PDF/DOCX/XLSX, portabilidade integral, MFA, auditoria integral, API/n8n e demais gates seguem pendentes. Consulte [entrega local](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_2026-12-12.md).

## Revisão local r26

[Entrega r26](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R26.md): recolhimento discreto por hover/foco (visível em toque) e [padrões web v0.3](docs/DESIGN/PADROES_DESIGN_WEB_V03.md) consolidados. Experimental; sem alteração de layout adicional, stack ou schema.

## Revisão local r25

[Entrega r25](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R25.md): menu contextual em Leitura, recolhimento hierárquico de títulos e estabilidade visual do código. Experimental.

## Revisão local r24

[Entrega r24](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R24.md): blocos de código com quebra visual, largura editorial padrão ampliada e indicador de edição afastado do texto. Experimental.

## Revisão local r23

[Entrega r23](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R23.md): edição interpretada sem caixas ou lápis, cópia restrita a código, rolagens independentes e barras alinhadas à esquerda. Experimental.

## Revisão local r22

[Entrega r22](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R22.md): edição interpretada por trecho/célula, cópia de código, navegação agrupada, prévia com orçamento adaptativo e ZIP multipart em stream. Candidato experimental, sem homologação integrada.

## Revisão local r21

[Entrega r21](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R21.md): fechamento coletivo de abas de notas com confirmação de descarte, sem alterar arquivos.

## Revisão local r20

[Entrega r20](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R20.md): bloqueios individuais de edição e acesso por senha da conta. Migration nova; usar dados isolados na stack cianita, sem upgrade implícito.

## Revisão local r19

[Entrega r19](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R19.md): casa à esquerda, trio de navegação centralizado no cabeçalho do cofre e alternância à direita.

## Revisão local r18

[Entrega r18](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R18.md): busca alinhada à borda externa do painel de gestão, com largura adaptativa.

## Revisão local r17

[Entrega r17](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R17.md): título da aba acompanha somente o cofre aberto; nas páginas gerais, `Cianita`.

## Revisão local r16

[Entrega r16](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R16.md): abertura em leitura sem passagem pela origem, carregamento e erro explícitos, respostas obsoletas descartadas. Limite de prévia existente permanece.

## Revisão local r15

[Entrega r15](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R15.md): imagens incorporadas e links internos autenticados, títulos de notas, correção da importação de pastas vazias e iconografia textual. Build e integração pendentes; usar apenas laboratório isolado.

## Revisão local r13

[Entrega r13](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R13.md): iconografia uniforme, árvore recolhida e mapa mental sem teto agregado de nós. Sem schema novo; validação integrada pendente.

## Revisão local r12

[Entrega r12](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R12.md): leitura com propriedades, callouts, tabelas compactas e iconografia proporcional. Sem alteração de esquema ou homologação integrada.

## Revisão local r11 (histórico)

[Entrega r11](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R11.md): avisos com expiração, lixeira única, restauração contextual, movimentação autorizada e alinhamento. Limpeza definitiva continua bloqueada por padrão.

## Revisão local r10 (histórico)

[Entrega r10](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R10.md): importação mista, leitor experimental e iconografia SVG. Novo esquema; ambiente descartável independente.

## Revisão local r9 (histórico)

[Entrega r9](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R9.md): importação por nota e lixeira de cofres/subárvores/notas com retenção de 30 dias. Revisão experimental com migração não homologada e limpeza física desabilitada. Usar somente dados de teste.

## Revisão local r8

[Entrega r8](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R8.md) e [contrato de interface r8](docs/DESIGN/INTERACOES_R8.md): editor contínuo por linhas, cards de grupos, modal de membros, inspeção administrativa restrita e fotos privadas. Preserva o histórico de notas, schema e locks; não é release homologada.

## Revisão local r7

[Entrega r7](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R7.md) e [contrato vigente](docs/DESIGN/INTERACOES_R7.md): controles retangulares, administração em Contas, autosave versionado de 5 s e mapa mental em aba própria. Sem nova migration, sem alteração remota, sem homologação integral.

## Revisão local r6 (histórico)

[Entrega r6](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R6.md) e [contrato de interação r6](docs/DESIGN/INTERACOES_R6.md): diálogos integrados, configurações, grafo por cofre, wikilinks navegáveis, lixeira por cofre e medição detalhada. Sem homologação integral, sem cota efetiva, sem alteração remota.

## Revisão local r5 (histórico)

[Relatório r5](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R5.md) e [contrato atual](docs/DESIGN/MEU_ESPACO_E_WORKSPACE.md): Meu espaço (lista/grade de cofres, seleção e ações rápidas, compartilhados, recentes, estrelas, lixeira de notas e medição limitada de Markdown), workspace editorial r3, configurações e ajuda. Cota por usuário pendente. Pacote local sem operações remotas; não release homologada. Consulte [LEIA-ME-LOCAL.md](LEIA-ME-LOCAL.md) para iniciar no Windows/Docker.

## Histórico da revisão local r4

[Relatório r4](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R4.md) e [contrato visual](docs/DESIGN/SELECAO_DE_COFRES_E_MENUS.md): página inicial de cofres, importação limitada de pasta/ZIP Markdown, ações separadas de árvore e edição, histórico do proprietário e recuperação como nova versão. Implementação de frontend exercitada com API simulada, PHP lint aprovado, testes de integração do backend adicionados e ainda não executados. Sem mudança de schema, locks ou volumes.

### Histórico da revisão visual r3

[Identidade visual](docs/DESIGN/IDENTIDADE_VISUAL.md) e [relatório de validação](docs/DESENVOLVIMENTO/ENTREGA_VISUAL_LOCAL_R3.md). Um explorador de pastas e notas, abas e leitura centralizada, com identidade própria. Os componentes Vue foram exercitados em Chromium com API simulada; Vite/Docker/Laravel completos permanecem sem homologação. Não altera esquema, autorização, dependências ou armazenamento.

## Desenvolvimento local

Use a pasta atual e somente a stack `cianita`. Execute `INICIAR.cmd` no Windows e acesse [a aplicação](http://127.0.0.1:8080/login). Rode `python -B scripts/validate_local.py --full` para validar. Consulte [operação e regras permanentes](LEIA-ME-LOCAL.md). Procedimentos de revisões anteriores são históricos.

## Pré-requisitos

Docker Engine com plugin Docker Compose (ou instalação equivalente compatível), conectividade para baixar imagens/dependências e uma porta local livre. O projeto não foi testado ainda em máquinas de usuários.

## Primeira inicialização — somente laboratório

Na pasta atual, confirme o daemon Docker e o projeto padrão `cianita`, sem overrides `COMPOSE_*` e sem outros operadores concorrentes. O auxiliar requer Python 3 em sistema POSIX, com suporte a hard link e fsync; a aplicação roda exclusivamente no Compose. Não executar em host real nesta fase.

```bash
python3 scripts/bootstrap.py init &&
docker compose -p cianita build app &&
docker compose -p cianita up -d --wait db redis &&
docker compose -p cianita run --rm --no-deps app php artisan cianita:bootstrap --initial &&
docker compose -p cianita run --rm app php artisan migrate --force
```

Somente após sucesso de toda a sequência, provisionar conta fictícia e iniciar a aplicação:

```bash
docker compose -p cianita run --rm -it app php artisan cianita:user:create exemplo@dominio.invalid
docker compose -p cianita up -d
```

`init` cria `.env` somente se ausente e sem evidência de instalação anterior; gera chave e senha aleatórias sem exibi-las. Se `.env` existe, apenas valida, sem substituir bytes ou regenerar chave. `check` é somente leitura. A pré-validação inicial recusa banco ocupado ou storage/Redis incompatíveis com banco vazio. Não executa migrations; a migration acima é explícita e condicionada ao sucesso das etapas anteriores. Guardar cópia protegida da configuração fora do repositório. Não confundir chave válida em formato com comprovação de que é a chave histórica correta.

Acesse `http://localhost:8080/login`. A publicação é restrita ao loopback. Para instância existente, **não repetir a migration de instalação**: consultar [Runbook](docs/RUNBOOK.md) e [implantação/upgrade](docs/INFRAESTRUTURA/IMPLANTACAO_E_AMBIENTES.md). Não expor à internet nem utilizar dados importantes.

### Operação

```shell
docker compose -p cianita ps
docker compose -p cianita logs --tail=100 app
docker compose -p cianita exec app php artisan about
docker compose -p cianita --profile workers up -d
```

O último comando ativa o worker opcional. `docker compose -p cianita down` preserva volumes por padrão; **`docker compose -p cianita down -v` remove os volumes e pode destruir os dados**. Não use isso para atualização ou troubleshooting de rotina.

## Estrutura

```text
app/
  Console/Commands/           provisionamento de usuários
  Http/Controllers/            autenticação e API web de notas
  Models/                      User, Vault, Note
  Policies/                    autorização por cofre
database/migrations/           esquema persistente
resources/js/                  interface Vue 3
resources/views/               páginas Blade e login
docker/                        servidor HTTP FrankenPHP/Caddy
docs/                          arquitetura e planejamento
compose.yaml                   app, banco, cache e worker
```

**Importante:** Notas novas usam objetos privados imutáveis sob `storage/app/private/vaults/{id}/notes/{uuid}/revisions/` conforme [ADR 0002](docs/DECISOES/0002-consistencia-de-notas.md); notas legadas no caminho anterior `storage/app/private/vaults/{id}/notes/{uuid}.md` permanecem de leitura até migração supervisionada. O PostgreSQL guarda títulos, associações, versões e permissões. Os arquivos físicos ainda não reproduzem a estrutura lógica de um acervo Markdown importado: importação e exportação interoperáveis requerem desenvolvimento e validação adicionais.

## Desenvolvimento e verificação

A CI usa PHP 8.4 (mínimo do lock 8.4.1) e Node 22 (mínimo 22.12 nessa linha). Use os serviços de teste da stack cianita. Os lockfiles são versionados; usar `composer install`, `composer validate --strict`, `composer check-platform-reqs` e `npm ci --engine-strict`. `composer setup` apenas chama o verificador de configuração, sem instalar dependências, gerar chaves ou migrar dados. O script Composer `dev` foi retirado. `npm run dev` permanece ferramenta de assets, não servidor de produção. Consultar [testes](docs/DESENVOLVIMENTO/TESTES_E_QUALIDADE.md). Permanecem os bloqueadores #3 e #4.

## Backup e recuperação — laboratório

A tarefa 02 introduz `scripts/backup.py capture/verify/restore`, manifesto v3 autenticado, lock offline de escritores e bloqueio persistente de destino incompleto. Consulte o [procedimento operacional](docs/INFRAESTRUTURA/BACKUP_E_RESTAURACAO.md); a validação depende dos checks do SHA exato. Não execute no NAS ou sobre dados importantes antes dos gates e da autorização do operador. Não há expurgo automático, backup agendado ou upgrade entre builds homologado.

## Segurança e dados

- O banco e o Redis não publicam portas no host.
- Não há registro público de contas; o provisionamento inicial exige acesso ao console do container.
- O acesso aos arquivos Markdown depende de autorização na API; nunca sirva o diretório `storage/app/private` pelo proxy.
- Notas arquivadas permanecem no disco e podem exigir recuperação administrativa.
- Banco de dados e sistema de arquivos **não formam uma transação atômica**. Uma falha durante gravações ou commit pode exigir reconciliação manual.
- **Sem um procedimento validado de backup e restauração, não utilize esta versão como repositório único de notas importantes.**

Leia [Arquitetura](docs/ARCHITECTURE.md) para decisões e limitações.

## Licença

O repositório mantém a licença original **GNU AGPL-3.0** em [LICENSE](LICENSE). A base Laravel foi iniciada a partir do template oficial [laravel/laravel](https://github.com/laravel/laravel), distribuído sob a licença MIT; consulte [atribuições](docs/THIRD_PARTY.md).

Histórico de mudanças: [CHANGELOG.md](CHANGELOG.md). Propostas de evolução: [baseline ERS](docs/BASELINE_ERS_001.md), sem aprovação automática de novos requisitos.

### Journal de notas — tarefa 03

[ADR 0017](docs/DECISOES/0017-journal-duravel-autorizado.md): objetos privados exclusivos com sincronização, ator e epoch persistidos, autorização transacional, idempotência e aborto supervisionado sem apagar conteúdo. O backup passa a registrar core-v2 e contrato de recuperação v3. Migração legada e durabilidade física permanecem pendentes; verificar CI no SHA real.

### Migração supervisionada de notas legadas (laboratório)

Consulte o [procedimento de backup e migração](docs/INFRAESTRUTURA/BACKUP_E_RESTAURACAO.md). A aplicação exige snapshot autenticado, comprovante de restore independente, dry-run e plan-id exato. Não execute sobre dados reais; aceite condicionado às evidências da CI.

### Identidade e administração (tarefa 05, em validação)

O administrador é concedido explicitamente pelo operador local, sem leitura implícita de cofres. A interface administrativa é separada do workspace. Consulte o [Runbook](docs/RUNBOOK.md) para provisionamento e recuperação administrativa; não há cadastro público ou MFA nesta etapa. Uso em host real ainda bloqueado.

### Atualização da tarefa 06 — 11/12/2026

Implementação candidata permite grupos privados, convite a conta existente, gestão restrita e espaço coletivo. Associação de cofre não concede leitura por papel de grupo: grants diretos continuam em vigor. Ver [guia](docs/GUIA_DO_USUARIO.md) e [ADR 0004](docs/DECISOES/0004-identidade-e-espacos.md). Não é release nem produção.

### Pastas e organização (07, em validação)

Árvore lógica persistente por cofre, raiz implícita, pastas, renomeação/movimento com prévia, arquivamento/restauração e organização de notas sem mover Markdown. Titular organiza, ACL direta autoriza leitura. Ver [guia](docs/GUIA_DO_USUARIO.md) e [ADR 0005](docs/DECISOES/0005-caminhos-logicos.md); sem ACL granular, movimento entre cofres ou arquivamento de cofre inteiro até controles de audiência.
