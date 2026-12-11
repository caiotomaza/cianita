# Topologia de infraestrutura Docker

**Fonte do estado real:** `compose.yaml`, `Dockerfile`, `docker/Caddyfile`, `.env.example`. A configuração passou por build/smoke test na CI, mas **não** constitui implantação homologada em host definitivo.

## Topologia atual

```mermaid
flowchart LR
 U[Navegador local] -->|127.0.0.1:8080 por padrão| A[app: FrankenPHP/Caddy + Laravel + Vue]
 A -->|rede Compose interna| D[(db: PostgreSQL 17)]
 A -->|rede Compose interna| R[(redis: Redis 7)]
 A -->|volume| S[(cianita_storage)]
 W[worker opcional] --> D
 W --> R
 W --> S
 D --> PD[(cianita_pgdata)]
 R --> RD[(cianita_redisdata)]
```

A rede backend é interna; app tem também frontend. A aplicação `app` atende em `:8080` dentro do contêiner. A porta do host é publicada em `127.0.0.1`, por padrão 8080 (configurável por `CIANITA_PORT`). Outros dispositivos não acessam diretamente sem proxy/rede apropriados. PostgreSQL e Redis não publicam portas no host. O worker compartilha imagem e volume do app, mas inicia somente com `--profile workers`.

## Serviços e dependências

| Serviço | Imagem / build | Persistência | Comportamento |
| --- | --- | --- | --- |
| `app` | Build multi-stage: Node 22 + `dunglas/frankenphp:1-php8.4-bookworm` | `cianita_storage:/app/storage` | Inicia após db/redis saudáveis, healthcheck HTTP `/up` e CLI `cianita:ready` |
| `db` | `postgres:17-alpine` | `cianita_pgdata` | `pg_isready`, credenciais do ambiente |
| `redis` | `redis:7-alpine` | `cianita_redisdata` | `redis-cli ping`, AOF e snapshot Redis |
| `worker` | `cianita:local` | Mesmo storage do app | `php artisan queue:work redis`, perfil opcional |

O `/up` indica resposta HTTP; não comprova integridade PostgreSQL, Redis, espaço, filas ou backup. Não existem limites CPU/RAM declarados no Compose; dimensionamento depende de medição em host real.

## Build e rede

O Dockerfile compila assets Vite no stage Node, instala dependências PHP via Composer no stage PHP e empacota runtime FrankenPHP/Caddy. Os lockfiles Composer/npm são copiados no contexto e utilizados durante o build. As imagens base Node 22, FrankenPHP/PHP 8.4, Composer 2, PostgreSQL 17 e Redis 7 estão pinadas por digest nos respectivos Dockerfile/Compose, obtidos por inspeção do registry durante a CI da PR #11. Revisar e atualizar digests somente de forma deliberada: [atualização de dependências](ATUALIZACAO_DE_DEPENDENCIAS.md). Restrições adicionais de runtime ainda exigem testes. DB e Redis não devem ser expostos à internet, mesmo que já exista autenticação da interface.

## Acesso remoto — proposta

Rede privada (ex.: Tailscale) e proxy HTTPS antes do serviço web. Preservar DB/Redis internos, URL pública correta, cookies seguros e configuração de trusted proxy. Integração Tailscale/proxy **não existe no Compose** e precisa ser testada antes de uso remoto.

## Regras de persistência

- Não colocar Markdown em filesystem efêmero do contêiner.
- Não remover volumes em atualização ou rollback.
- Redis pode recompor cache; operações de fila podem exigir recuperação de estado.
- `cianita_storage` inclui outros diretórios Laravel além das notas.
- Manter futuramente cópia **externa ao host**; Docker volumes não são backup.

Ver [configuração](CONFIGURACAO_E_SEGREDOS.md), [implantação](IMPLANTACAO_E_AMBIENTES.md), [backup](BACKUP_E_RESTAURACAO.md).

O `.dockerignore` exclui `.artifacts/`, `backups/`, `logs/` e `storage/app/private/` do contexto de build; preservar os volumes persistentes, nunca copiar dados locais para imagem. A regra não saneia imagens já construídas; investigar exposição anterior se houver indícios.

## Tarefa 13 — sandbox candidato
Worker Redis atual não é sandbox (imagem, rede, .env e storage global). Ensaio Docker descartável usa imagem Node pinada, network none, sem mounts, UID não-root, rootfs RO, cap-drop ALL, no-new-privileges e tmpfs exclusivo com limites. Sem conversor, sem Docker socket no app, sem mudança Compose; host alvo e despacho operacional não homologados. Ver [ADR 0008](../DECISOES/0008-previews-isolados.md).

## Tarefa 15 — conversor DOCX de laboratório
Imagem separada tests/probes/docx-sandbox/Dockerfile, build apt somente na preparação, runtime network none, sem mounts/segredos, não-root e tmpfs exclusivo. Sem alteração do Compose/app/worker. Pacotes apt não travados; homologação no NAS e supply chain ainda pendentes. Ver [ADR 0008](../DECISOES/0008-previews-isolados.md).

## Tarefa 16 — sandbox XLSX de laboratório
Imagem separada e contexto de build mínimo com apenas parser/auxiliares e harness, base FrankenPHP pinada; extensões ZIP/DOM/intl/mbstring. Runtime sem rede, mounts globais ou credenciais; UID 1000, rootfs RO, tmpfs exclusivo. Sem alteração de Compose, app ou worker. Ver [ADR 0008](../DECISOES/0008-previews-isolados.md).

## Tarefa 19 — isolamento e readiness
App/worker com cap-drop ALL, no-new-privileges e APP_DEBUG=false; backend interno para app/worker/DB/Redis, frontend para app com binding loopback. Worker sem egress externo; app ainda tem rede frontend. Healthcheck app combina /up com cianita:ready, que testa dependências sem escrita; não é verificação de integridade. Ensaio CI de rede interna exclusiva é limitado a readiness/login/assets. Sem alterar volumes/digests ou scheduler. Ver [ADR 0011](../DECISOES/0011-hardening-operacional.md).

Ensaio local adicional: cookies/headers HTTP reais, negação de Host não-loopback e spoof de protocolo, perda de acesso ao diretório privado efêmero e TLS direto em segundo contêiner Caddy com CA local verificada pelo cliente; sem proxy confiável, abertura de porta ou instalação de CA no host. Não homologa TLS remoto.

A CI inicial (run 46183251144) encontrou EPERM/exit 126 na execução do FrankenPHP com cap-drop ALL. O Dockerfile runtime remove e verifica a capacidade de arquivo herdada, desnecessária em portas 8080/8443, em vez de aumentar os privilégios. Orientação oficial: https://frankenphp.dev/docs/docker/#running-with-no-capabilities. O ensaio confere CapEff/NoNewPrivs e ausência de file capabilities.

## Regra normativa RP-06 — runtime e transporte

- Docker Engine com Compose é o único modo oficialmente suportado para executar/implantar a instância e seus serviços; não exigir PHP, Node, Composer, PostgreSQL ou Redis nativos no host. Build/teste auxiliar no runner CI não configura implantação suportada fora do Docker. Manter volume persistente, redes privadas, health/readiness, imagens travadas, privilégios mínimos, segredos e recuperação. Não impor Kubernetes.
- Acesso de cliente fora do loopback exige HTTPS com certificado confiável, TLS 1.2/1.3 (preferir 1.3), cookies seguros, origem/host e proxies confiáveis restritos; proibir protocolos TLS obsoletos. HTTP em claro somente laboratório loopback ou upstream isolado atrás de TLS. Redirecionamento seguro de HTTP quando aplicável; HSTS após validar domínio/certificados e operação de renovação.
- Suportar HTTP/2 sobre TLS na entrada; HTTP/3 sobre QUIC é objetivo condicionado a suporte do Caddy/proxy, navegador, UDP 443 e rede; manter HTTP/1.1 sobre TLS como fallback. Não expor porta adicional sem avaliação nem exigir HTTP/3 para funcionar. VPN não substitui HTTPS na regra de acesso web.
- Validar em host de referência: instalação/upgrade/restore Compose, saúde, rede, certificados e renovação, trusted proxy, redirecionamento, TLS/ALPN, negociação h2/h3 quando habilitado, fallback, headers/cookies e smoke autenticado. D06 (host, rede, certificados, RPO/RTO) segue pendente; este adendo não altera Compose/Caddy nem homologa HTTPS remoto.
- Referências consultadas 07/12/2026: [Docker Compose em produção](https://docs.docker.com/compose/how-tos/production/), [Caddy HTTPS](https://caddyserver.com/docs/automatic-https), [protocolos](https://caddyserver.com/docs/json/apps/http/servers/protocols/), [TLS](https://caddyserver.com/docs/caddyfile/directives/tls). Ver [RP-06](../REGRAS_DO_PRODUTO.md).

## Plug-and-play e acesso móvel

Configuração mínima segura, provisionamento inicial, verificação funcional, atualização e recuperação são critérios de facilidade. Exclusividade Docker se aplica ao servidor e serviços, não ao Android. VPN externa administrada pelo operador não substitui HTTPS nem autorização. [Cliente Android](../MOBILE/CLIENTE_ANDROID.md). Nenhuma configuração de rede ou publicação automática de porta nesta nota.

## Fronteira de build

`.dockerignore` exclui por padrão e admite apenas fontes e entradas de build explícitas; Dockerfile usa `COPY` delimitado, não `COPY .`. Storage, backups, logs, `.env`, chaves e conteúdo público não previsto ficam de fora. Atribuições e licença são preservadas. O probe de contexto real verifica sentinelas descartáveis; não equivale a auditoria de segredos em conteúdo-fonte autorizado. Ver [ADR 0015](../DECISOES/0015-bootstrap-seguro.md).

## Exclusividade de recuperação

O entrypoint `cianita-storage-guard` do runtime compartilha flock em `/app/storage/.cianita-writers.lock` durante a vida de HTTP, worker e CLI normal. O operador externo usa o helper exclusivo sem publicar porta, sem socket Docker dentro do app; `.cianita-restore-incomplete` bloqueia entrada normal até validação. Não alterar inode, remover lock/marker ou executar entrypoint alternativo para contornar; acesso Docker/root é fronteira confiável. Ver [ADR 0016](../DECISOES/0016-backup-operacional.md) e [backup](BACKUP_E_RESTAURACAO.md). A imagem de backup exige label de commit real da build do checkout limpo.
