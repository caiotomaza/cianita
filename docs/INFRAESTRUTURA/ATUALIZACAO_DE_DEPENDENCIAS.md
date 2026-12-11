# Atualização controlada de dependências PHP, JavaScript e imagens

**Escopo:** manutenção da Cianita self-hosted em branch temporária, com base em `develop`. Não atualizar diretamente `main` ou `develop`. Este procedimento não é plano de migração de dados, backup ou autorização de implantação.

## Baseline e instalação

- `composer.json` define restrições PHP (PHP 8.3+) e pacotes; `composer.lock` registra as versões Composer resolvidas. Execute `composer install --no-interaction --prefer-dist`, não `composer update`, em CI, builds e implantação.
- `package.json` define dependências Vue/TypeScript/Vite; `package-lock.json` é usado por `npm ci` em CI e no Dockerfile. Divergências entre manifesto e lockfile devem **falhar**, não gerar versões novas durante o build.
- Use PHP 8.4 e Node 22 no ambiente de CI definido em `.github/workflows/ci.yml`. O runtime PHP é FrankenPHP/PHP 8.4; PostgreSQL 17 e Redis 7 servem de base ao laboratório.
- Travas de pacotes não congelam automaticamente imagens Docker, versões do npm/Composer ou serviços externos. O Dockerfile e Compose usam tags identificáveis **com digests fixados** após inspeção real no GitHub Actions. Para cada atualização, conferir `docker buildx imagetools inspect <imagem>`, registrar o digest e substituir conscientemente `imagem@sha256:...`; não inventar hashes. A atualização de digest exige teste de build e compatibilidade de volume, sobretudo PostgreSQL.

## Atualização deliberada em branch

1. Conferir o HEAD de `develop`, `AGENTS.md`, o estado da issue/PR, os lockfiles e as restrições de PHP/Node. Abrir branch curta a partir de `develop`, sem interferir em alterações concorrentes.
2. Definir pacotes e motivação (bug, CVE, compatibilidade, suporte). Analisar release notes, mudanças de API, licenças de terceiros e impacto em scripts `post-install`. Não atualizar em massa nem executar `npm audit fix --force` automaticamente.
3. Para PHP, executar `composer update vendor/pacote --with-all-dependencies --no-interaction --prefer-dist` em ambiente com Composer e extensões corretas; para atualização abrangente **aprovada**, usar `composer update` deliberadamente. Para JS, atualizar restrições com `npm install pacote@versao` ou resolver apenas versões permitidas com `npm update --package-lock-only --ignore-scripts`. Commitar **manifestos e lockfiles** juntos quando ambos mudarem. Nunca editar lockfile manualmente.
4. Em ambiente de teste isolado, validar: `composer validate --strict --no-check-publish`, `composer install`, `composer audit --locked`, `vendor/bin/pint --test`, `php artisan test`, `npm ci`, `npm audit --audit-level=high`, `npm run typecheck` e `npm run build`. Investigar vulnerabilidades por pacote, gravidade, superfície real e versão corrigida; exceções exigem justificativa, responsável e prazo na issue, sem mascarar falha.
5. Executar `docker compose config --quiet` e build em contexto **sem dados reais**; testar PostgreSQL real, migrations e HTTP `/up` e `/login` no GitHub Actions. SQLite em memória é apenas suíte rápida. Revisar o diff para impedir `.env`, segredos, `vendor/`, `node_modules/`, caches e notas privadas versionados.
6. Abrir PR para `develop`, anexar SHA, auditorias, riscos, impacto em licenças (ver [terceiros](../THIRD_PARTY.md)), logs saneados e comprovantes dos checks. Mesclar apenas com CI positiva e política de branches cumprida. Nunca promover `main` como efeito desta atualização.

## Falhas, reversão e recuperação

- Em erro de resolução ou auditoria, parar; investigar versão transitiva e incompatibilidades antes de propor exceção. Não forçar instalação ignorando requisitos de plataforma, não suprimir vulnerabilidades sem justificativa.
- Antes do merge, reverta na branch **o conjunto coerente** de manifestos, lockfiles, Dockerfile e CI, sem regravar a história compartilhada. Após merge, uma nova PR pode restaurar a versão previamente testada, com revisão dos impactos.
- Reverter dependências ou imagem **não** restaura metadados/Markdown nem desfaz migrations. Se um upgrade tiver alterado schema ou volumes, aplicar plano de recuperação validado; nunca excluir volumes nem regenerar `APP_KEY` com dados existentes.
- Revisar novamente avisos e licenças de terceiros; preservar AGPL-3.0-only da Cianita e cumprir obrigações de disponibilização de fonte aplicáveis à utilização pela rede.

Ver [fluxo Git](../DESENVOLVIMENTO/FLUXO_GIT_CI_CD.md), [qualidade](../DESENVOLVIMENTO/TESTES_E_QUALIDADE.md), [topologia](TOPOLOGIA_DOCKER.md) e [recovery](BACKUP_E_RESTAURACAO.md).

## Registro de manutenção — 28/11/2026

Issue [#15](https://github.com/caiotomaza/cianita/issues/15): CVE-2026-133743, CVE-2026-133751, CVE-2026-133755, CVE-2026-133746 e CVE-2026-133754; [Symfony 8.1.12](https://symfony.com/blog/symfony-8-1-12-released). Resolver com Composer em PHP 8.4, mantendo a série 8.1 e os demais pacotes travados: `composer update symfony/http-foundation:8.1.12 symfony/http-kernel:8.1.12 symfony/mailer:8.1.12 symfony/routing:8.1.12 --with-dependencies --minimal-changes --no-install --no-scripts --no-plugins --no-interaction`. A primeira resolução trouxe HTTP Foundation 8.2 e polyfill adicional; segunda resolução limitada à série 8.1 eliminou essa ampliação. Quatro pacotes MIT atualizados, sem alteração de manifesto ou de licenças. Evidências de geração: [execução inicial](https://github.com/caiotomaza/cianita/actions/runs/46161151370) e [resolução limitada](https://github.com/caiotomaza/cianita/actions/runs/46161197906). Workflow temporário removido do diff final. A CI normal instala e audita o lock e valida regressões; não implica homologação ou restore.

## Atualização corretiva de 07/12/2026

A auditoria do PR [#41](https://github.com/caiotomaza/cianita/pull/41) reportou 14 avisos de segurança em Laravel 13.42.0 (1 alta, 12 médias, 1 baixa). O [runner descartável](https://github.com/caiotomaza/cianita/actions/runs/47820296930) executou `composer update laravel/framework --with-dependencies --no-interaction --prefer-dist --no-progress --no-scripts`, `composer validate --strict --no-check-publish` e `composer audit --locked`. Resultado da resolução: Laravel 13.45.0, dependências transitivas atualizadas e zero avisos na consulta; SHA-256 do lockfile produzido `c5be5c09fe85c8b3020909a658ced8912fb1088497e537a6189902905c83d1d0`. Não equivale a prova de ausência de vulnerabilidades ou regressões. O workflow temporário não integra o diff final. A CI regular no PR #43 deve comprovar instalação, regressão, PostgreSQL e Docker antes de merge. Sem mudança de schema, release ou host físico. Não reverter para versões vulneráveis em caso de regressão; corrigir a incompatibilidade ou manter bloqueio.

## Correção de segurança — 11/12/2026

A auditoria da tarefa 01 em [CI 48826891208](https://github.com/caiotomaza/cianita/actions/runs/48826891208) detectou seis avisos médios publicados em 09/12/2026, afetando Laravel 13.45.0: GHSA-4829-mfp9-g3rr, GHSA-mgcq-m6gm-6rf9, GHSA-95r9-r7qm-3h5q, GHSA-584h-q53v-xhgf, GHSA-ghf7-h74p-xxrm e GHSA-fm9p-5jp3-v552. Não inferir explorabilidade da Cianita. [Release oficial 13.46.0](https://github.com/laravel/framework/releases/tag/v13.46.0). Em branch isolada, mínimo ^13.46 e comando `composer update laravel/framework:13.46.0 --with-dependencies --minimal-changes --no-install --no-scripts --no-plugins --no-interaction --prefer-dist --no-progress`; [CI de resolução 48827193668](https://github.com/caiotomaza/cianita/actions/runs/48827193668) aprovou validate/audit e mudou somente Laravel. SHA-256 produzido: `3c723ea51071288b058ca81152243f27747d7e5c564e0adb5ced55903b98cfa4`. Lock transferido pelo patch exato do runner, não editado por inferência. Workflow temporário retirado do diff final; CI integral obrigatória. Não reverter para a versão vulnerável. Tarefa 01 retoma após integração validada.
