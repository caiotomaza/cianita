# Cianita

**Cianita** é uma plataforma web independente e self-hosted para gestão de conhecimento pessoal e coletivo, organização de notas Markdown e acervos documentais privados, com controle de acesso, portabilidade, segurança e recuperação de dados. A aplicação está em desenvolvimento incremental; consulte o estado das funcionalidades abaixo. O projeto utiliza **Laravel 13, PHP 8.4 (mínimo 8.4.1), Vue 3, TypeScript, PostgreSQL, Redis e Docker Compose**.

> **Estado: base inicial (alpha).** O núcleo está em desenvolvimento e ainda não está pronto para guardar dados insubstituíveis. A rotina manual de backup/restore do núcleo está em validação de laboratório; não há agendamento ou homologação de produção. os lockfiles PHP/Node já estão versionados, mas persistência e recuperação ainda exigem homologação.

**Documentação do projeto:** [índice canônico](docs/README.md), [Handbook de engenharia](docs/HANDBOOK.md), [Runbook operacional](docs/RUNBOOK.md) e [plano de desenvolvimento/implantação](docs/PLANEJAMENTO.md). O estágio atual é alpha; as etapas propostas não representam funcionalidades implementadas.

Para contribuir ou retomar o desenvolvimento com qualquer agente, consulte [AGENTS.md](AGENTS.md), [contexto e continuidade](docs/DESENVOLVIMENTO/CONTEXTO_E_CONTINUIDADE.md) e [roteiro Alpha](docs/DESENVOLVIMENTO/ROTEIRO_ALPHA.md). O checkpoint deve ser revalidado contra Git/CI atuais.

## O que funciona nesta base

- Login por sessão Laravel (CSRF, regeneração de sessão e limite de tentativas).
- Criação de usuários pelo console administrativo, sem cadastro público.
- Criação e seleção de cofres.
- Modelo de permissões por cofre: proprietário, editor e leitor.
- Criação, leitura, edição e arquivamento lógico de notas Markdown; restauração pelo backend, interface pendente.
- Markdown persistido em volume privado (não acessível diretamente pelo servidor web).
- Controle otimista por versão: edições desatualizadas retornam HTTP 409.
- Interface Vue responsiva, escura, com editor de texto Markdown.
- Contêineres isolados para aplicação, PostgreSQL, Redis e worker opcional.
- Endpoint Laravel `/up` e testes iniciais de isolamento/CRUD.

**Ainda não implementado:** importação/exportação de cofres, interface de gestão de membros, API com tokens, integração n8n, anexos, pesquisa, backlinks, visualização Markdown, grafo, auditoria e edição colaborativa. Consulte [ROADMAP](docs/ROADMAP.md).

## Pré-requisitos

Docker Engine com plugin Docker Compose (ou instalação equivalente compatível), conectividade para baixar imagens/dependências e uma porta local livre. O projeto não foi testado ainda em máquinas de usuários.

## Primeira inicialização — somente laboratório

Em CI ou VM descartável, confirme o daemon Docker e o projeto padrão `cianita`, sem overrides `COMPOSE_*` e sem outros operadores concorrentes. O auxiliar requer Python 3 em sistema POSIX, com suporte a hard link e fsync; a aplicação roda exclusivamente no Compose. Não executar em host real nesta fase.

```bash
python3 scripts/bootstrap.py init &&
docker compose build app &&
docker compose up -d --wait db redis &&
docker compose run --rm --no-deps app php artisan cianita:bootstrap --initial &&
docker compose run --rm app php artisan migrate --force
```

Somente após sucesso de toda a sequência, provisionar conta fictícia e iniciar a aplicação:

```bash
docker compose run --rm -it app php artisan cianita:user:create exemplo@dominio.invalid
docker compose up -d
```

`init` cria `.env` somente se ausente e sem evidência de instalação anterior; gera chave e senha aleatórias sem exibi-las. Se `.env` existe, apenas valida, sem substituir bytes ou regenerar chave. `check` é somente leitura. A pré-validação inicial recusa banco ocupado ou storage/Redis incompatíveis com banco vazio. Não executa migrations; a migration acima é explícita e condicionada ao sucesso das etapas anteriores. Guardar cópia protegida da configuração fora do repositório. Não confundir chave válida em formato com comprovação de que é a chave histórica correta.

Acesse `http://localhost:8080/login`. A publicação é restrita ao loopback. Para instância existente, **não repetir a migration de instalação**: consultar [Runbook](docs/RUNBOOK.md) e [implantação/upgrade](docs/INFRAESTRUTURA/IMPLANTACAO_E_AMBIENTES.md). Não expor à internet nem utilizar dados importantes.

### Operação

```shell
docker compose ps
docker compose logs --tail=100 app
docker compose exec app php artisan about
docker compose --profile workers up -d
```

O último comando ativa o worker opcional. `docker compose down` preserva volumes por padrão; **`docker compose down -v` remove os volumes e pode destruir os dados**. Não use isso para atualização ou troubleshooting de rotina.

### Smoke test de laboratório (CI e host descartável)

O workflow `.github/workflows/ci.yml` foi configurado para executar `scripts/smoke_http.py` **após** o build e as migrations PostgreSQL. O teste cria duas contas artificiais pelo comando `cianita:user:create` em pseudoterminal, realiza login real com CSRF, testa CRUD, acesso negado entre usuários, HTTP 409, leitura após reinício de app/DB/Redis e ausência de bindings de portas do banco/Redis no host. **Passagem do teste depende do resultado da CI do SHA correspondente.** Não é teste de backup/restore nem de navegador E2E.

Somente em **instância descartável, nova, com volumes de laboratório e sem dados importantes**, já inicializada:

```bash
CIANITA_SMOKE_LAB=1 python3 scripts/smoke_http.py
```

Esse comando **cria contas e notas fictícias e reinicia serviços**. Não executá-lo no NAS/instância de uso real. Para verificações apenas de leitura, consultar o [Runbook](docs/RUNBOOK.md).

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

A CI usa PHP 8.4 (mínimo do lock 8.4.1) e Node 22 (mínimo 22.12 nessa linha). O ambiente nativo é apenas auxiliar de testes em runner/VM descartável, nunca um caminho de implantação. Os lockfiles são versionados; usar `composer install`, `composer validate --strict`, `composer check-platform-reqs` e `npm ci --engine-strict`. `composer setup` apenas chama o verificador de configuração, sem instalar dependências, gerar chaves ou migrar dados. O script Composer `dev` foi retirado. `npm run dev` permanece ferramenta de assets, não servidor de produção. Consultar [testes](docs/DESENVOLVIMENTO/TESTES_E_QUALIDADE.md). Permanecem os bloqueadores #3 e #4.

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
