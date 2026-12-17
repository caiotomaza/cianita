# Implantação e ambientes

> **Procedimento de laboratório/alpha.** A Cianita possui lockfiles desde a PR #11; ainda carece de proteção de branches e restore validado; produção aqui descreve critérios futuros, não passos de publicação aberta.

## Ambientes e promoção

| Ambiente | Objetivo | Fonte de código | Dados |
| --- | --- | --- | --- |
| Desenvolvimento local | Ciclo rápido e testes | Feature ou `develop` | Fictícios |
| CI | Validar PHP, frontend e Docker | Commit de PR/branch | Efêmeros |
| Homologação (planejada) | Testar release e restore | Candidato oriundo de `develop` | Sintéticos |
| Produção (não homologada) | Dados reais após gates | `main` e tag aprovada | Protegidos com backup externo |

**`main` é alvo da linha estável, não prova de que já exista versão implantável.** O pipeline atual é CI, não CD: não publica imagens nem faz deploy automático.

## Laboratório Docker — instalação nova

Pré-requisitos: Docker Engine/Compose, Python 3 auxiliar POSIX, conectividade e porta local livre. Usar checkout da branch/commit autorizado.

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

Verificar `/up` e `/login` e realizar CRUD sintético. Não usar `down -v`.

### Conferência de laboratório

Com os contêineres iniciados e usando apenas dados artificiais, verificar a rede e a prontidão sem expor segredos:

```bash
docker compose ps
docker compose exec -T db sh -c 'pg_isready -U "$POSTGRES_USER" -d "$POSTGRES_DB"'
docker compose exec -T redis redis-cli ping
curl --fail --silent --show-error http://127.0.0.1:8080/up
curl --fail --silent --show-error --output /dev/null http://127.0.0.1:8080/login
# Para PostgreSQL e Redis, bindings internos devem ter valor null:
docker inspect --format '{{json .NetworkSettings.Ports}}' "$(docker compose ps -q db)"
docker inspect --format '{{json .NetworkSettings.Ports}}' "$(docker compose ps -q redis)"
```

Se `CIANITA_PORT` for diferente de 8080, adequar as URLs HTTP. A CI adiciona um smoke automatizado de autenticação real, CRUD e negações com contas artificiais. **Somente em ambiente novo, descartável e sem notas valiosas**, após os passos anteriores, executá-lo com:

```bash
CIANITA_SMOKE_LAB=1 python3 scripts/smoke_http.py
```

O script interage com a CLI de criação de contas, reinicia `db`, `redis` e `app` e confirma leitura posterior de nota sintética. Isso não substitui testes de restore, estabilidade após crash, E2E de navegador ou validação no NAS. Não usar em volume de dados reais.

### Worker opcional

```bash
docker compose --profile workers up -d
docker compose logs --tail=100 app
```

O worker não significa que tarefas de backup ou n8n já foram implementadas.

## Publicação futura e HTTPS

Fora de loopback, projetar proxy TLS seguro. Checklist: domínio/URL corretos; certificado; trusted proxies; `Secure` cookies; headers de segurança; somente HTTPS exposto; DB/Redis privados; autenticação forte; backup e restore exercitados; rollback testado. Tailscale pode fornecer rede privada, mas sua configuração é **externa** ao projeto atual.

## Upgrade e rollback

O bootstrap não é um atualizador. Em instância existente, preservar `.env` e o par banco/volume, confirmar versão, validar backup e restauração independente, revisar migrations e estabelecer plano de recuperação e janela exclusiva antes de autorizar qualquer migration. Executar `python3 scripts/bootstrap.py check` e, com serviços compatíveis disponíveis, `docker compose run --rm --no-deps app php artisan cianita:bootstrap` (sem `--initial`) para inspeção. Estado existente não autoriza migration. Se chave ausente, inválida ou dados inconsistentes, interromper e recuperar configuração original; não gerar outra chave. Os comandos não mantêm lock entre preflight e migration; impedir concorrência por controle operacional. Upgrade real e rollback de dados continuam não homologados. Nunca usar `down -v`, `volume prune` ou rollback automático. Ver [operação](OPERACAO_E_INCIDENTES.md), [backup](BACKUP_E_RESTAURACAO.md) e [ADR 0015](../DECISOES/0015-bootstrap-seguro.md).

## Tarefa 21 — limite da homologação
A instalação limpa em runner Linux amd64 e os ensaios de restore em volumes novos são evidências de laboratório. Host externo/NAS/arm64, upgrade entre builds, proxy remoto e runtime offline integral não foram executados. Não publicar candidata, não apontar para dados reais. Ver [relatório](../DESENVOLVIMENTO/HOMOLOGACAO_ALPHA.md) e [DoD](../DESENVOLVIMENTO/DEFINICAO_DE_PRONTO.md).
