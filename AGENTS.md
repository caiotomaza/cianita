# Cianita — AGENTS.md

Plataforma local de cofres Markdown (Laravel 13, PHP 8.4.1, Vue 3, TypeScript, Vite, PostgreSQL 17, Redis 7, FrankenPHP + Caddy).
Versão local: `cianita-local-2026-12-17-r42` (`VERSAO_LOCAL.txt`).
Idioma do repositório: português brasileiro.

## Ambiente local

Use exclusivamente a stack `docker compose -p cianita`. Trabalhe direto nesta pasta; não crie cópias, ambientes paralelos nem pastas de entrega.

No Windows, iniciar e validar: `INICIAR.cmd` ou `powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\INICIAR.ps1 -SemNavegador`.

O iniciador:
- cria `.env` **uma única vez** em instalação nova (nunca regenere `APP_KEY` nem `DB_PASSWORD`);
- reconstrói a imagem com os assets, aplica migrations pendentes (`php artisan migrate --force`);
- sobe `app`, `worker`, `db` e `redis`; `db` e `redis` não têm portas públicas;
- app acessível em `http://127.0.0.1:8080` (loopback apenas nesta alpha).

Compose fixo: `docker compose -p cianita` (use também `-f compose.local.yaml` quando necessário).
Proibido: `down -v`, `docker system/volume/image prune`, `migrate:fresh` sobre instância com dados, truncate de tabelas operacionais.

## Comandos de backend

```bash
composer install --no-interaction --prefer-dist --no-progress
composer validate --strict --no-check-publish
composer check-platform-reqs --lock
vendor/bin/pint --test -v          # --test não modifica arquivos
find app bootstrap config database lang routes tests scripts -name '*.php' -print0 | xargs -0 -n1 php -l
composer test                      # config:clear + php artisan test (PHPUnit, SQLite em memória)
```

Teste unitário focado:
```bash
vendor/bin/phpunit --filter=NomeDoTeste
# ou
php artisan test --filter=NomeDoTeste
```

Comandos Artisan úteis:
```bash
php artisan cianita:bootstrap            # sondar estado do banco
php artisan cianita:bootstrap --initial  # só instalação nova: cadastra primeiro administrador
php artisan migrate --force
php artisan cianita:ready --quiet
php artisan cianita:user:create email@dominio.invalid
php artisan cianita:user:manage admin email@dominio.invalid
```

## Comandos de frontend

```bash
npm ci --engine-strict
npm test           # node --experimental-strip-types --test tests/frontend/*.test.mjs
npm run typecheck  # vue-tsc --noEmit
npm run build      # vue-tsc --noEmit && vite build
npm run dev        # servidor de desenvolvimento de assets
```

## Validação local completa (gate)

```bash
python -B scripts/validate_local.py --full
```

Executa: estrutura do repositório, probes Python, schema de backup, testes frontend, sintaxe PHP; com `--full` acrescenta Composer, Pint, PHPUnit SQLite e `LegacyMigrationServiceTest` contra PostgreSQL temporário (`cianita-pg-check`, rede `verification`, sem `.env` nem volumes da instância). É a tarefa padrão do VS Code "Cianita: validar na stack cianita".

## Regras críticas (fáceis de quebrar sem ajuda)

- `.env` deve ser arquivo regular, modo 0600 no POSIX; sem diretivas `COMPOSE_*`. Não sobrescreva `.env` existente.
- `APP_KEY` de instância existente nunca é regenerada; recupere a original se ausente.
- `CIANITA_STORAGE_LIMIT_GB=0` significa cota ilimitada; inteiro positivo = GB. Excesso de cota retorna HTTP 409 (migration `2026_12_16_000009_add_storage_quota_to_users`).
- Banco sem usuários redireciona para `/inicializacao`; primeiro cadastro cria administrador da instância; não há login automático; cadastro público é bloqueado após a inicialização.
- `CIANITA_LOCAL_LAB=1` identifica ambiente de laboratório (definido em `compose.local.yaml`).
- Testes nunca são destrutivos sobre dados reais. PHPUnit padrão usa SQLite `:memory:`; o PostgreSQL real só aparece no validador `--full`.

## Artefatos e evidências

Logs, relatórios e evidências em `.artifacts/{logs,relatorios,evidencias}` com ID `YYYY-MM-DD_HH-MM-SS__acao__alvo` (fuso `America/Fortaleza`). Não distribua backups privados nem `.env` no ZIP de entrega; ZIP e SHA-256 externos exigem pedido explícito do mantenedor.

## Documentação

`docs/` é a fonte canônica. Consulte antes de alterar contratos: `docs/AGENTS.md`, `docs/HANDBOOK.md`, `docs/RUNBOOK.md`, `docs/DECISOES/` (ADRs) e `docs/DESENVOLVIMENTO/`. Sincronize `AGENTS.md`, `CHANGELOG.md` e `README.md` com mudanças de código.
