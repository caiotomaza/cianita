# Configuração, parâmetros e segredos

**Estado:** o exemplo `.env.example` configura a alpha; valores aqui são **nomes de parâmetros**, não credenciais de uso real. Nunca salvar `.env` no Git nem copiar segredos em issues ou logs de CI.

## Variáveis usadas atualmente

| Parâmetro | Exemplo no repositório | Notas |
| --- | --- | --- |
| `APP_NAME` | Cianita | Nome do aplicativo |
| `APP_ENV` | production | Valor do exemplo **não significa prontidão para produção** |
| `APP_KEY` | vazio | Obrigatório para sessão/criptografia; segredo persistente |
| `APP_DEBUG` | false | Nunca ativar em acesso não confiável |
| `APP_URL` | http://localhost:8080 | Ajustar à origem efetiva e HTTPS quando aplicável |
| `APP_LOCALE` | pt_BR | Locale desejado |
| `LOG_CHANNEL` / `LOG_LEVEL` | stderr / info | Evitar payloads privados |
| `CIANITA_PORT` | 8080 | Porta publicada em loopback no Compose |
| `DB_CONNECTION` / `DB_HOST` | pgsql / db | Metadados PostgreSQL |
| `DB_PORT` / `DB_DATABASE` | 5432 / cianita | Rede interna |
| `DB_USERNAME` / `DB_PASSWORD` | cianita / vazio | Senha forte do operador |
| `SESSION_DRIVER` / `SESSION_LIFETIME` | database / 120 | Duração em minutos |
| `SESSION_ENCRYPT` | true | Depende de `APP_KEY` estável |
| `CACHE_STORE` / `QUEUE_CONNECTION` | redis / redis | Redis não é fonte das notas |
| `REDIS_CLIENT` / `REDIS_HOST` / `REDIS_PORT` | phpredis / redis / 6379 | Conexão Compose |
| `FILESYSTEM_DISK` | local | Armazenamento privado configurado |

Outros parâmetros do Laravel podem existir, mas **não presumir configuração implementada** sem revisar código e testar.

## Geração inicial

`python3 scripts/bootstrap.py init` gera configuração apenas em instalação nova e sem vestígios de dados existentes; arquivo publicado sem sobrescrita com permissão 0600. Não imprime segredos. `python3 scripts/bootstrap.py check` valida a configuração efetiva do Compose e não modifica o arquivo. Chave ausente, inválida, configuração divergente ou permissões inadequadas bloqueiam; recuperar a configuração histórica em vez de gerar nova chave. A validação de formato não comprova identidade da chave original. Não usar `key:generate --show` ou copiar o template sobre instalação existente. Ver [implantação](IMPLANTACAO_E_AMBIENTES.md) e [ADR 0015](../DECISOES/0015-bootstrap-seguro.md).

## Política de segredos proposta

- Ambientes isolados usam `APP_KEY`, senhas e tokens próprios.
- Guardar arquivos/env secrets com permissões restritivas, acesso mínimo e cópia protegida.
- Preferir gerenciador de segredos quando houver infraestrutura apropriada; não impor SaaS ao uso local.
- Tokens n8n futuros terão TTL, escopo, revogação, rotação e auditoria sem valor bruto.
- CI usa credenciais efêmeras e não acessa dados reais; não expor secrets a PRs não confiáveis.
- No restore, recuperar chaves corretas por canal seguro; perder `APP_KEY` pode tornar conteúdo criptografado inacessível.

## Configuração por ambiente

Não copiar `APP_ENV=production` e presumir segurança. Definir URL, TLS, cookies, trusted proxies, armazenamento, limites, logs, RPO/RTO, backup e monitoramento no checklist de deploy. Validar `docker compose config` sem divulgar valores.

Ver [deploy](IMPLANTACAO_E_AMBIENTES.md), [segurança](../SEGURANCA/DADOS_E_PRIVACIDADE.md), [incidentes](OPERACAO_E_INCIDENTES.md).

## Tarefa 19 — configuração local
APP_DEBUG=false imposto pelo Compose app/worker; sessão criptografada por default, host-only, HttpOnly e SameSite=Lax fixos (SESSION_DOMAIN/SESSION_HTTP_ONLY/SESSION_SAME_SITE deixam de alterar a política). Secure em HTTPS real; HTTP apenas no laboratório loopback. Sessões antigas podem exigir novo login; não mudar APP_KEY. Proxy, origem não-loopback, HSTS e recuperação MFA permanecem bloqueados por D06/D05. Ver [ADR 0011](../DECISOES/0011-hardening-operacional.md).

## Chaves de recuperação — tarefa 02

A chave HMAC de backup (32 bytes aleatórios, arquivo regular 0600, fora do checkout e do diretório de snapshot) é independente da APP_KEY. O envelope v3 vincula a APP_KEY por HMAC de domínio separado; não inclui o segredo. Recuperar `.env`, APP_KEY, senhas e chave de backup por canal separado protegido; não alterar APP_KEY para reparar restauração. HMAC não é criptografia de dados; armazenamento externo protegido e política de custódia/rotação exigem operador. Ver [backup](BACKUP_E_RESTAURACAO.md).
