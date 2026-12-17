# Padrões de código e organização do monólito

**Fluxo atual:** ANALISAR → PLANEJAR → IMPLEMENTAR → TESTAR → VALIDAR; trabalho local sem remotos, conforme [regras permanentes](../REGRAS_PERMANENTES_DE_DESENVOLVIMENTO.md). Referências de PR/CI abaixo são históricas. FormRequests já existem; extrações de serviços/componentes são incrementais e dependem de testes de caracterização.

## Princípios

Usar arquitetura Laravel convencional e **módulos por responsabilidade**, sem criar MVC artificial ou microsserviços prematuros. A alpha já possui controllers, Eloquent models, policies e Vue numa aplicação única. Refatorar incrementalmente conforme apareçam operações de domínio reais.

## Distribuição de responsabilidades

| Local | Responsabilidade |
| --- | --- |
| `routes/web.php` | URLs, grupos de autenticação e CSRF |
| `app/Http/Controllers` | Request/response e delegação de regras |
| `app/Http/Requests` | Validação/autorizações de entrada de caso de uso |
| `app/Policies` | Permissões por cofre e por ação |
| `app/Models` | Persistência, relações e invariantes simples |
| `app/Services` e `app/Actions` (quando necessário) | Operações transacionais e integrações |
| `app/Jobs` / `app/Events` (futuro) | Processamento assíncrono e eventos idempotentes |
| `database/migrations` | Alterações explícitas, seguras e revisáveis do esquema |
| `resources/js` | Componentes Vue, estado e acessibilidade |
| `tests` | Comportamento, autorização e falhas |
| `docker` / `compose.yaml` | Runtime e ambiente reprodutíveis |

Regra de persistência/compensação complexa não deve permanecer indefinidamente nos controllers. Services não devem depender da camada HTTP, e uma API externa estável não deve expor serializações Eloquent sem contrato controlado.

## Estilo e ferramentas

- PHP com tipos, validação no servidor, policies e tratamento explícito de falhas; formatar com Laravel Pint/PSR-12.
- TypeScript tipado, `vue-tsc`, componentes pequenos e tratamento de concorrência/erros no editor.
- Nomes internos seguem convenções Laravel; documentação, commits e texto ao usuário em português.
- Toda operação de nota recebe ou valida contexto do cofre; nunca assumir autorização a partir do ID.
- Caminhos físicos não são construídos com títulos ou arquivos enviados diretamente pelo usuário.
- Migrações devem preservar dados existentes e ter avaliação de upgrade/rollback.
- Evitar traces, tokens e conteúdo Markdown em logs e mensagens de erro.

## Dependências

Antes de adicionar pacote, registrar necessidade, alternativas nativas, licenças, suporte, manutenção e impacto de segurança. Não instalar monitoramento/serviços só para “preparar o futuro”. Os lockfiles Composer/npm estão versionados ([#2](https://github.com/caiotomaza/cianita/issues/2)); preservar instalação travada e auditorias.

## Critérios em cada PR

Relacionar RF/RNF, atualizar testes e `docs/`, revisar dados e migrações, documentar rollback e risco de conteúdo privado. Decisões transversais exigem ADR aceita antes de mudança irreversível. Referências: [CONTRIBUTING](../../CONTRIBUTING.md), [AGENTS](../../AGENTS.md), [arquitetura](../ARCHITECTURE.md).

## Frontend

Componentes de apresentação Vue recebem somente metadados autorizados; App.vue orquestra requisições e mantém rascunho ativo. Regras puras em workspace-ui.ts e theme-preference.ts com npm test; useTheme.ts aplica tokens CSS e preferência local. Serializar ações de conteúdo, rejeitar resposta de conta diferente, abortar requisições ao desmontar e limpar abas em troca de cofre/revogação. Abas não são cache de corpos. Não usar v-html para títulos/Markdown nem persistir dados privados em storage do navegador. Usar rótulos, foco visível, controles nativos e textos PT-BR sem alterar conteúdo. Navegador Chrome do runner via CDP, sem pacote novo nem CDN de runtime.

## Regras obrigatórias de engenharia (RP-05)

- Aplicar ANALISAR → PLANEJAR → APLICAR → VALIDAR → REGISTRAR. Inspecionar AGENTS, branch/SHA, contratos, migrations, testes e documentação; delimitar critérios, riscos, alternativa mínima e recuperação antes de mudar.
- SOLID, KISS, DRY, YAGNI, coesão e baixo acoplamento como critérios de revisão; preservar monólito modular e Laravel/Vue/TypeScript/PostgreSQL/Redis. Não introduzir microsserviços, frameworks paralelos ou abstração sem necessidade demonstrada. Usar FormRequests, Policies, Services/Actions e constraints conforme caso; regras de negócio não dependem de HTTP. Padrões Laravel, PSR-4, PSR-12/Pint; TypeScript estrito conforme configuração real. Revisar dependências e licenças.
- Segurança por projeto: negar por padrão, autorização por objeto/escopo no backend, input validado, queries parametrizadas, XSS/CSRF/SSRF/path traversal protegidos, logs minimizados, segredos fora do Git/build. Usar OWASP ASVS e NIST SSDF como referenciais de verificação, não certificação.
- Persistência: invariantes transacionais, versionamento otimista, journal/reconciliação, testes de falha e backup pareado; nunca apagar volume/órfão como correção. Alterações de schema preservam dados e têm estratégia de recuperação.
- DevOps: ambientes reprodutíveis, Docker Compose como runtime suportado, locks/digests, configuração explícita e separada de segredos, health/readiness, artefatos por SHA, observabilidade sem conteúdo, upgrade/restore documentados. CI é integração contínua; entrega contínua não autoriza deploy automático. Preservar gates e [fluxo Git/CI/CD](FLUXO_GIT_CI_CD.md).
- Mudança pequena, branch curta de develop, Conventional Commits e PR PT-BR, testes proporcionais (Unit/Feature/integração PostgreSQL/E2E/Compose conforme risco), análise de dependências e diff; PR só integra com checks exigidos no SHA correto. Não relaxar CI para passar.
- Rastrear RP/RF/RNF/CX pertinentes, ADRs, contratos, runbook, riscos e testes. Atualizar changelog e documentação impactada no mesmo commit; evidências reais em .artifacts/ ou CI protegida com ID, fuso, SHA, ambiente e resultado. Não criar alterações artificiais. [DoD](DEFINICAO_DE_PRONTO.md) é gate.
- Frontend segue [padrões de interface](../DESIGN/PADROES_DE_INTERFACE.md); não criar componentes paralelos por estética nem prometer funções não ativas. [Regras do produto](../REGRAS_DO_PRODUTO.md) estabelecem os objetivos de entrega. Referências: [PHP-FIG](https://www.php-fig.org/psr/), [OWASP ASVS](https://asvs.owasp.org/), [NIST SSDF](https://csrc.nist.gov/pubs/sp/800/218/final).

## Convenções de nomes e limites de módulos

A [estrutura do repositório](ESTRUTURA_DO_REPOSITORIO.md) é a referência de organização atual. PHP usa namespace PSR-4 e arquivo PascalCase da classe; métodos e variáveis camelCase, migrations e colunas snake_case. Vue usa componentes PascalCase, composables useX em camelCase, módulos TypeScript puros kebab-case; nomes e contratos internos em inglês técnico, interface e documentação PT-BR. Python e scripts de laboratório usam snake_case, diretórios de ferramentas em minúsculas; suites PHP preservam Unit, Feature e Integration. Não usar nomes distintos apenas por capitalização. Não criar pastas vazias nem renomear rotas, variáveis de ambiente, volumes, tabelas ou migrations para fins estéticos. Candidatos em Support/Experimental continuam não operacionais; promover apenas por implementação e testes reais.
