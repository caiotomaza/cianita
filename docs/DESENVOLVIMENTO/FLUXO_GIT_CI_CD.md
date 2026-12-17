# Fluxo Git, CI/CD e releases

**Vigência:** somente fluxo local na pasta atual com a stack `cianita` e VS Code. As políticas de branches, PRs, GitHub Actions e ADR 0018 abaixo são histórico inativo. Não consultar remotos nem usar Codex. Gate local: baseline/hash → análise → plano → implementação → testes → validação → evidências → conferência. Ver [regras permanentes](../REGRAS_PERMANENTES_DE_DESENVOLVIMENTO.md) e [auditoria](AUDITORIA_INTEGRADA_R28.md). A verificação de estrutura independe do Git.

## Estratégia de branches adotada

```mermaid
flowchart TD
 F["feat/*, fix/*, docs/*, ci/*"] -->|PR revisado| D["develop: integração"]
 D -->|PR de release após gates| M["main: linha estável"]
 M -->|tag versionada e aprovação| P["Deploy controlado (futuro)"]
```

- `main`: linha estável **após uma release aprovada**; ainda não há versão de produção homologada.
- `develop`: integração da alpha e trabalho em andamento.
- `feat/*`, `fix/*`, `refactor/*`, `docs/*`, `chore/*`, `ci/*` e `test/*`: branches curtas criadas de `develop`.
- `hotfix/*` (futuro): originada da tag de release quando houver incidente crítico; retorno da correção também à `develop`.

PRs funcionais devem ter escopo revisável, commits semânticos em português e testes/documentação correspondentes. Preferir squash merge para alterações comuns. Releases para `main` exigem checklist independente do merge da feature. Rebase/force push de branches compartilhadas não é política padrão.

### Exemplos de commits

```text
feat(cofres): adiciona convite de membros
fix(notas): impede acesso cruzado entre cofres
test(auth): cobre expiração de sessão
docs: documenta processo de restauração
ci: valida migrações com PostgreSQL
feat(api)!: altera esquema de eventos

BREAKING CHANGE: clientes devem migrar para o novo contrato.
```

## Encerramento de branches após integração

- Confirmar `merged=true`, base `develop`, head e integração na branch destino antes de remover referência exclusiva. Registrar CI observada; não aguardar conclusão durante a exceção temporária. Respeitar checks efetivamente exigidos pelo GitHub e não excluir trabalho alheio.
- Preferir a opção nativa **Settings → General → Pull Requests → Automatically delete head branches**, sem um workflow extra com token de escrita. Na consulta de 15/11/2026, `delete_branch_on_merge=false` e a ativação administrativa seguia pendente: [#9](https://github.com/caiotomaza/cianita/issues/9).
- **Verificado em 15/11/2026:** PRs #1, #8 e #10 estão com `merged=true`, base `develop`, e as refs remotas de origem já não aparecem na listagem de branches. Não tentar excluí-las novamente. A configuração automática permanece pendente.
- Para releases/hotfix, sincronizar a correção em `develop` antes da exclusão. Nunca remover `main` ou `develop`.

## Continuidade e integração segura

Revalidar base/head, PR, diff e estado dos checks no SHA atual. Conforme [ADR 0018](../DECISOES/0018-integracao-temporaria-alpha.md), enquanto vigente, merge ordinário em develop na mesma execução se permitido sem esperar CI pendente; confirmar integração, registrar CI pós-merge sem polling e remover branch exclusiva se elegível. Falha relevante conhecida exige correção, não mascaramento; PR corretiva pode resolver falha da base. Reativar gate estrito antes de 24. Não simular merge/exclusão, nem desabilitar auditorias preexistentes. Em squash, verificar o head do PR integrado e o commit de merge. A política de pré-release de laboratório em develop está delimitada na [ADR 0013](../DECISOES/0013-baseline-e-politica-alpha.md); não promover main ou publicar sem autorização separada. Ver [roteiro](ROTEIRO_ALPHA.md) e [checkpoint](CONTEXTO_E_CONTINUIDADE.md) para estado atual, inclusive bloqueio de segurança de 07/12/2026.

## CI implementada

Workflow: `.github/workflows/ci.yml`. Gatilhos: push em `main` e `develop`, e PR direcionado a essas branches.

| Job | Validação real |
| --- | --- |
| `php` | PHP 8.4, `composer.lock`, instalação limpa, Composer audit, lint, Pint e PHPUnit em SQLite em memória |
| `frontend` | Node 22, `package-lock.json`, `npm ci`, npm audit, TypeScript (`vue-tsc`) e build Vite |
| `docker` | Config Compose, inspeção de imagens, build com lockfiles, PostgreSQL/Redis, migrations, HTTP `/up` + `/login` e smoke autenticado com CLI/CRUD/CSRF/negações/409/restart (script `scripts/smoke_http.py`; confirmar status no SHA) |
| `postgres-integrity` | PostgreSQL 17, Feature de notas/cofres, SIGKILL real e concorrência em ambiente descartável; aprovado na [CI pós-merge #13](https://github.com/caiotomaza/cianita/actions/runs/43769686204) |

Limitações: o serviço PG do job postgres-integrity ainda usa tag sem digest; alinhar em mudança controlada. Lockfiles fixam pacotes e imagens de base referenciam digests verificados, mas isso não prova build bit a bit idêntico (ferramentas externas, extensões e repositorios podem variar). Sem pipeline de publish/deploy, testes de backup, restore, segurança aprofundada, E2E ou host de homologação. Não declarar CD existente. A CI executou smoke tests com dados efêmeros; isso não cobre operação real.

## Governança no GitHub — pendente ativar

Os documentos estabelecem a política, mas **a proteção efetiva das branches ainda não está habilitada**. Configurar nas regras do repositório:

1. Exigir PR para `main` e `develop` e bloquear force push/exclusão.
2. Antes da homologação final, restaurar gate estrito e configurar checks reais de todos os jobs vigentes no commit atual, sem merge pendente/falhando; enquanto durar a exceção de develop, seguir ADR 0018 sem alterar regras remotas por inferência. Revisão compatível com mantenedor único requer decisão explícita, sem bypass automático.
3. Definir revisão antes de merge e política explícita de bypass para mantenedores.
4. Usar menor privilégio para GitHub Actions; secrets de produção indisponíveis para PRs.
5. Habilitar prevenção de vazamento de secrets e revisão de dependências quando disponível.

## CD e versionamento futuros

1. Build determinístico com lockfiles e imagens pinadas.
2. Testes e auditoria de dependências; artefato com tag/digest imutável.
3. Deploy em homologação com restore testado e aprovação.
4. PR de release `develop → main`; tag SemVer (`vMAJOR.MINOR.PATCH`) e changelog.
5. Deploy manual ou automação com aprovação explícita, backup prévio válido e smoke tests.
6. Monitorar regressões; reverter imagem **somente se** schema/arquivos forem compatíveis, caso contrário restauração coordenada.

O esquema acima é **desenho**, sem deploy configurado no presente. Referências: [qualidade](TESTES_E_QUALIDADE.md), [DoD](DEFINICAO_DE_PRONTO.md), [deploy](../INFRAESTRUTURA/IMPLANTACAO_E_AMBIENTES.md), [CONTRIBUTING](../../CONTRIBUTING.md).

Em 28/11/2026, #11–13 integradas e suas heads ainda presentes; main/develop sem proteção, rulesets vazios, exclusão automática desativada. A integração não fornece ações administrativas ou exclusão de refs; manter [#9](https://github.com/caiotomaza/cianita/issues/9) aberta. Confirmar merge e ausência de PR dependente antes de limpar via interface autorizada. Changelog e docs são gates de revisão; não são proteção remota.

## Verificação estrutural e atualização do inventário

O job PHP também verifica nomenclatura de caminhos e namespaces e testa o verificador em Python. Os oito jobs atuais são php, frontend, docker, postgres-integrity, preview-sandbox-probe, pdfjs-probe, docx-probe e xlsx-probe. Ensaios em tests/probes e scripts/smoke_http.py / scripts/smoke_browser.py; a CI continua executando PHPUnit em tests/Integration quando explícito, testes de navegador, portabilidade, sandbox e backup/restauração em projetos descartáveis. Não é homologação de produto. A [CI histórica do develop 8be6fd8](https://github.com/caiotomaza/cianita/actions/runs/47822325442) foi aprovada; revalidar cada SHA.

## Atualização 07/12/2026

Exceção: somente 26 autorizada pode taguear `v1.0.0-alpha.1` no SHA homologado de develop e publicar pré-release de laboratório. Estável em main após 34, publicação 35; sem deploy automático. #9 aberta: oito checks da [CI 47825031294](https://github.com/caiotomaza/cianita/actions/runs/47825031294) devem ser considerados obrigatórios (`php`, `frontend`, `docker`, `postgres-integrity`, `pdfjs-probe`, `docx-probe`, `xlsx-probe`, `preview-sandbox-probe`), PR obrigatório, impedir force push/exclusão, revisão humana na promoção. main/develop desprotegidas, rulesets vazios, autoexclusão desativada; heads #41–44 ainda existem. Ativar em Settings → Rules/Branches e Settings → General → Pull Requests por mantenedor autorizado; conferir aplicação e limpar somente refs integradas sem dependência. Conector não expõe mutações administrativas/exclusão de refs.
