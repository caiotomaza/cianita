# Auditoria integrada da Cianita — r28 documental sobre r26

**Estado:** parcial, não homologada. **ID:** `2026-12-15_11-24-31__auditoria__r26` (UTC−03:00). **Baseline:** `Cianita-Local-r26(4).zip`, SHA-256 `605ed094d26585cd526a604d18de6f8688c00d09b6b1e549d62b9e7631d11df8`. A cópia `Cianita-Local-r26.zip` das fontes tem o mesmo hash. Os 687 membros do ZIP passaram CRC e inspeção de caminhos/links; a origem r25 é declarada no manifesto, mas o ZIP r25 não está disponível para revalidar a cadeia. Preservar a r26 original. A fonte de regras menciona r27 documental, sem ZIP recebido; adotou-se r28 para evitar reutilizar esse nome. Não há alteração de código operacional. Nenhum acesso remoto, deploy ou dado real.

## 1. Escopo e método

Análise: inventário de todos os membros, conteúdo Markdown acessível em varredura textual, inspeção dirigida de pontos de entrada, código e testes críticos; confronto das fontes recebidas com contratos do ZIP. Plano: priorizar incompatibilidades de recuperação e segurança, registrar diferenças de produto e corrigir orientação documental sem executar alterações funcionais. Implementação: somente documentação e metadados/evidências. Teste e validação: resultados abaixo; revisão manual linha a linha de todo o código e de todos os Markdown, auditoria normativa cláusula a cláusula e homologação integral **não concluídas**. A varredura integral de arquivos não equivale a avaliação semântica de cada linha. Inventário anexo permite continuidade por arquivo. Nenhuma aprovação presumida por ausência de achado.

- 687 arquivos no ZIP, 124 Markdown fora de `.artifacts/`, dos quais 117 em `docs/`; 351 arquivos selecionados para inventário técnico (inclui testes/configs). Um único `AGENTS.md`, na raiz; sem `docs/AGENTS.md` na baseline.
- Fontes v0.2 e v0.3 de design idênticas byte a byte às cópias no ZIP. v0.2 é pesquisa histórica; v0.3 é consolidada e não homologada. Regras permanentes e padrão de segurança estavam ausentes do ZIP e foram integrados sem editar os originais. Relatório externo de segurança r26 é de outra execução, não o relatório de design r26 existente. Não misturar evidências ou reatribuir resultados.
- Skills: Software Engineering (auditoria, engenharia, qualidade, padrões e fontes) e Escrita Natural PT-BR. O fluxo GitHub da skill não se aplica; prevalece regra de desenvolvimento local. Referências oficiais conferidas pontualmente: [WCAG 2.2](https://www.w3.org/TR/WCAG22/), [OWASP ASVS 5.0.0](https://owasp.org/projects/asvs), [ISO/IEC/IEEE 12207:2026](https://www.iso.org/standard/90219.html), [ISO/IEC/IEEE 29148:2018](https://www.iso.org/standard/72089.html). Sem acesso integral a normas comerciais ou revisão de todas as referências externas.

## 2. Achados priorizados

P0: bloqueador de integridade/segurança; P1: essencial ao escopo/gates; P2: manutenção e consistência. Confirmado = código/execução delimitados; risco = hipótese que precisa de teste ou decisão. Todos os itens funcionais permanecem abertos.

| ID | Prioridade | Evidência da r26 | Diagnóstico e encaminhamento |
|---|---|---|---|
| A28-01 | P0 | `scripts/backup_schema.py:10–85`, `scripts/backup.py:722`; 14 migrations; `select_schema` falhou e 12 erros em testes de backup | Incompatibilidade do contrato de recuperação confirmada. Registrar DDL origem/restaurado em PG17 real, expandir contrato com lixeira, originais, proteção e estado completo; testar recuperação independente, corrupção, rollback. Nunca remover o guard nem fabricar hash. |
| A28-02 | P0 para segredos | `DurableMarkdown.php:46–80,158–173`; `NoteProtectionController.php`; ADR 0019; `backup.py`, `backup_format.py` | Conteúdo privado não é conteúdo cifrado; proteção por senha é flag e autenticação da conta, desbloqueio global. HMAC não cifra backup. Primeiro recuperar, depois ADR e migração criptográfica testada. Não guardar credenciais reais. |
| A28-03 | P0 produção | `compose.yaml` db usa DB_USERNAME como POSTGRES_USER; Redis sem ACL explícita; `LocalHttpPolicy.php`, Caddyfile | Rede backend interna, portas DB/Redis não publicadas e host loopback são positivos. Papel bootstrap/runtime não segregado, Redis sem autenticação explícita, HTTPS remoto não homologado. Verificar rolsuper/ACL/headers em laboratório, não abrir LAN/VPN antes do gate. |
| A28-04 | P0/P1 | `TrashRetention.php:27,58–67`, `FolderService.php:117`, `NoteWriteService.php:238`, `config/trash.php`, `routes/console.php` | Expurgo desligado por padrão, mas restauração é recusada após 30 dias mesmo sem expurgo físico. Risco de indisponibilidade lógica; testar notas/pastas/cofres e decidir política de restauração supervisionada. O método purge sem ator depende do guard do chamador; revisar defesa em profundidade. Não mudar retenção por presunção. |
| A28-05 | P1 | `App.vue:1472,1507–1527,1824,1918–1925` | Busca por seleção e extração aparecem só no menu rendered; painel interpretado dividido recebe editable falso. Não há paridade RPD-04/RPD-T01; preservar source range, ACL e rascunho; menu compartilhado nos quatro modos. |
| A28-06 | P1 | `docs/DESIGN/LEITURA_CONTEXTUAL_R25.md`, `App.vue:1542–1565` | Mapeamento complexo, colagem rica, equações/rodapé/comentários e extração em duas notas não integralmente demonstrados. Criação confirmada antes de remover seleção é positiva; testar criação parcial, revogação, CRLF/Unicode/IME e concorrência. Não prometer atomicidade. |
| A28-07 | P1 | `LocalVaultImportController.php:25–105`, `ImportCapacity.php`, `FolderNames.php:11–17`, `MarkdownExportController.php` | ZIP multipart com staging e orçamento é avanço, mas 4096 nós, profundidade 64, caminhos/segmentos limitados e requisições com orçamento residual; exportação agrega bytes e ZIP em RAM. Distinguir limites técnicos necessários e cotas arbitrárias; testar streaming, retomada, roundtrip, capacidade e falha parcial. Não abolir defesa contra exaustão. |
| A28-08 | P0/P1 | `routes/web.php`, `AccessResolver`, `NoteWriteService`, `KnowledgeController.php`, `RenderedNote.vue:229` | Há auth, ACL, locks, verificação de versão, hashes, CSP e HTML de prévia produzido pelo backend. `v-html` exige verificação do sanitizador e todos os modos; não implica vulnerabilidade comprovada. Download/preview/histórico/grafo/exportação e revogação tardia precisam matriz negativa e teste real. |
| A28-09 | P1 | `phpunit.xml`, `tests/Integration`, `package.json`; build 127 | PHPUnit padrão usa SQLite/array/sync, não inclui Integration; testes Node não compilam Vue. Runtime PostgreSQL/Redis, HTTP, recovery, browser real e auditoria dependências não comprovados. |
| A28-10 | P1 | `scripts/check_repository_structure.py:49` chama git ls-files; `.vscode` ausente | Gate não funciona em ZIP sem Git. Funções puras de namespace/case foram aplicadas ao inventário original com 0 divergências de namespace e 0 colisões. Implementar inventário local e tarefas VS Code sem exigir Git ou remotos; sem mudar scripts nesta auditoria. |
| A28-11 | P2 | `resources/js/App.vue` 1984 linhas, `KnowledgeController.php` 291, `SpaceController.php` 210, `LocalVaultImportController.php` 175; 4 FormRequests | Concentração de estado/fluxos e controllers com processamento relevante aumenta risco de regressão. Não é violação automática de SOLID pelo tamanho; extrair por domínio após testes de caracterização, preservar contratos e evitar refatoração massiva. |
| A28-12 | P1 | `resources/css/tokens.css`, `workspace.css`, `AppIcon.vue`, guias v0.3/r26 | Design consolidado e regra CSS de seta presentes; WCAG AA/ABNT, zoom, toque real, leitor de tela, teclado e reflow ainda não validados nesta execução. Não reinstalar fontes ou mudar paleta por causa da v0.2. |
| A28-13 | P1 | `AuthenticatedSessionController`, `RequireActiveAccount`, `routes/web.php`, `config/mail.php` | Login/sessão e epoch presentes; sem verificação/reset operacional por e-mail, MFA não ativa. SMS proibido; e-mail futuro não é MFA forte. Não introduzir TOTP/passkeys sem decisão. |
| A28-14 | P1 | `docs/README.md`, `HANDBOOK.md`, `CONTRIBUTING.md`, fluxo/DoD/ADR 0018, roadmap, matriz histórica | Orientação remota e status antigo coexistiam com modo ZIP. Corrigidos pontos de entrada, rotulados históricos, integradas as duas fontes ausentes. Não reclassificar execução antiga como atual. Ainda falta revisão editorial semântica de cada nota histórica e rastreabilidade por requisito. |
| A28-15 | P1 | `MANIFESTO_LOCAL.json` r26: design/11:02; relatório externo r26: segurança/11:13 | Duas descrições de r26 diferentes. ZIP efetivamente adotado é o de design; relatório posterior recebido preservado como fonte de outra execução; não afirmar que foi o pacote adotado. |

## 3. Matriz sintética de requisitos e referências

| Área | Estado observado / evidência | Aceite ainda necessário |
|---|---|---|
| Arquitetura e licença | Monólito Laravel, Vue/TS/Vite, PG17, Redis7, FrankenPHP e AGPL-3.0-only presentes em manifests/Compose/LICENSE. | Build, operação e auditoria de licenças/SBOM. |
| RPD-02/03; Drive | Meu espaço, navegação, lista/grade, menus, pastas, lixeira, preferências por conta; sem verificação funcional ponta a ponta. | RPD-T09–T13, fluxo por teclado/toque, ACL de cada operação. |
| RPD-04; Obsidian | Origem, Contínuo, Leitura, Dividido presentes; edição por intervalos, recolhimento, blocos e proteção. Paridade incompleta (A28-05/06). | RPD-T01–T08, T14 com runtime real. |
| Standard Notes | Flags de bloqueio existentes, sem E2E; referência complementar. | ACL, proteção de derivados, reautenticação e projeto criptográfico. |
| RPD-06/07 | Importação/exportação mista, lixeira e retenção implementadas experimentalmente; limites residuais, recuperação bloqueada. | Roundtrip e falha de importação, expurgo seguro somente após restore. |
| RPD-08/WCAG | Tokens/contratos presentes; ensaios históricos sintéticos. | Testes WCAG 2.2 A+AA e ABNT aplicável, manual/assistiva e processos completos. |
| RPD-09–14 / ISO 12207, 29148, 25010, 29119 / NIST SSDF / ASVS | Requisitos, ADRs, matriz, evidências, testes e processo existem; governança local parcial. | Matriz requisito→caso→resultado para ZIP atual, revisão de controles ASVS e normas pertinentes; sem certificação. |
| Android/Kotlin/MASVS | Planejado, não operacional; sem cliente nativo nesta baseline. | Fora do escopo da auditoria de execução web. |

Versões observadas nos lockfiles: `{"laravel/framework": "v13.46.0", "league/commonmark": "2.10.11", "laravel/pint": "v1.32.3", "phpunit/phpunit": "12.5.44", "vue": "3.5.45", "typescript": "5.9.3", "vite": "7.3.8", "vue-tsc": "3.3.14"}`. Não houve consulta ou teste de CVEs das dependências nem confirmação de runtime de imagens. A existência de biblioteca não prova uso seguro.

## 4. Testes executados nesta sessão

| Comando | Saída | Resultado |
|---|---:|---|
| `npm test` | 0 | 129 testes Node aprovados, 0 falhas; sem HTTP real. |
| `find app bootstrap config database lang routes resources/views tests scripts -name '*.php' -print0` com `php -l` | 0 | 229 arquivos PHP analisados sintaticamente; sem falha. Inclui Blade como arquivo PHP, não compilação Blade. |
| `python -B -m unittest discover -s tests/probes -p 'test_*.py'` | sumário FAILED; processo externo interrompido sem arquivo de exit | 28 testes, 1 falha por Composer ausente, 12 erros de schema do backup, 15 sem falha/erro informado. Não alegar exit capturado. |
| diagnóstico `migration_digest` e `select_schema` | 1 | Digest `248ff593fb9247500e5a11686df55dd2b254fb6d34f9148f23dc598b73935f98` não suportado. |
| `python -B scripts/check_repository_structure.py` | 1 | Falhou: `.git` ausente; git ls-files retorna 128. Verificação alternativa de namespace/case com inventário ZIP: 0 divergências, 0 colisões. |
| `npm run build` | 127 | Falhou: `vue-tsc` ausente; não chegou a Vite. |
| PHPUnit/Pint/Composer audit, npm audit, Docker, PostgreSQL, Redis, HTTP real, browser/E2E, backup/restore, NAS, acessibilidade assistiva | — | Não executados; Docker/Composer/vendor/node_modules ausentes; nenhuma instalação remota de dependência ou infraestrutura real. |
| GitHub/Codex, deploy, alteração de volumes, migração destrutiva | — | Não aplicável, proibidos. |

Ambiente isolado: Linux x86_64, PHP CLI 8.4.24, Node v22.16.0, Python 3.13.5. Não confundir ambiente do host com imagem alvo. Logs saneados por serem testes sintéticos; evidências estruturadas junto ao ZIP.

## 5. Plano de correção e gates

1. P0 recuperação: reproduzir PG17 com migrations atuais; inventariar schema/roles, conteúdo/revisões/originais/lixeira/proteção, atualizar contrato e testes de backup; restaurar em instância limpa independente, comparar bytes, ACL, estado, falhas e rollback. Gate: recuperação válida sem bypass, sem purga.
2. P0 segurança: avaliar papéis runtime/migration/backup, ACL Redis, TLS remoto, sessões/CSRF/ACL por rota e derivados; threat model e projeto de cifragem com ADR autorizado, só após recuperação. Gate: testes negativos e concorrência reais; não guardar segredos na alpha.
3. P1 execução local: corrigir gate estrutural sem Git, tarefas VS Code, instalação por locks, PHP/Pint, Vue typecheck/build, PostgreSQL/Redis e E2E; registrar cada resultado no hash correto. Gate: falhas críticas resolvidas, sem mascarar teste.
4. P1 editor e arquivos: paridade dos quatro modos, mapeamento de seleção, interpretação, import/export e lixeira (decisão de recuperação após prazo). Testes RPD-T01–T15 conforme impacto. Preservar interações aprovadas e dados.
5. P1/P2 documentação e qualidade: matriz atualizada por requisito/rota/teste, rotular ADRs/candidatos operacionais, consolidar orientação sem apagar histórico, revisar Markdown e âncoras, completar estudos separados de Drive/Standard Notes, verificar normas e acessibilidade em ambiente adequado.

## 6. Encerramento

Não há conclusão de conformidade integral. Os bloqueadores são reais; a análise foi dirigida e não substitui revisão completa linha a linha ou pentest. A entrega documental melhora a continuidade e não corrige operacionalmente os achados. Manter r26 original, não usar alpha como única cópia de dados importantes. Reversão da documentação: retornar ao ZIP r26 intacto, sem tocar volumes, APP_KEY ou banco.
