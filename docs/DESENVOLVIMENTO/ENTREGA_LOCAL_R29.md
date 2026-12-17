# Entrega local r29 — implementação parcial da auditoria r28

**Estado:** experimental, não homologada; não é conclusão integral da auditoria. **ID:** `2026-12-15_11-40-55__implementacao__r29`, America/Fortaleza (UTC−03:00). **Origem de trabalho:** `Cianita-Local-r28.zip`, SHA-256 `c79e3bf1bd5a3d8e92fd6bdb5a70f338cf2e3ab3b543451af55fa21a87916786`. A r28 deriva da r26; cópia original preservada. Não usar em produção ou como única cópia de dados importantes. Não houve GitHub, Codex, Git remoto, deploy, acesso ao PC do mantenedor ou uso de dados reais.

## 1. Análise e plano executado

Fontes: AGENTS, regras permanentes RPD-001, padrão de segurança, CIANITA-DS-002 v0.3 (v0.2 histórica), auditoria r28, documentação/ADRs, configurações, scripts, testes e código pertinente. As cópias das três fontes vigentes externas foram comparadas byte a byte e permanecem intactas. A ERS original não está disponível; há baseline documental no ZIP. Não houve revisão cláusula por cláusula de normas comerciais nem reavaliação integral das fontes públicas. O plano adotado foi preservar dados e bloqueios, corrigir os gates independentes de runtime, melhorar paridade editorial com mudanças delimitadas, testar e registrar lacunas. Não se presume que toda a auditoria esteja resolvida.

## 2. Implementação e riscos

- `scripts/check_repository_structure.py`: inventário local sem Git, verifica colisões de capitalização (inclusive prefixos), namespaces, links inesperados e erros de leitura; ignora diretórios regeneráveis/privados. `.vscode/tasks.json` e `scripts/validate_local.py`: tarefas de diagnóstico e validação local sem instalar dependências, sem deploy, com retorno não zero em falha ou evidência ausente. Em cópia descartável, `python -B scripts/validate_local.py --full`; Windows via VS Code/Python, probes POSIX via Linux/WSL isolado. Dependências por lockfiles, previamente instaladas; o comando não substitui gate integrado. Recusa configuração de instância e conteúdo privado; não rodar em instalação com dados reais.
- `scripts/backup_schema.py`: diagnóstico somente leitura da compatibilidade da árvore de migrations. Não registra fingerprint novo nem enfraquece a recusa. `tests/probes/test_backup_format.py`: testes puros exercitam o contrato histórico core-v7 em fixture de migrations cujo digest registrado é real; teste separado obriga compatibilidade do schema atual e permanece em erro. Assim a recuperação não é dada como aprovada por resultado de teste histórico. `scripts/backup.py` ainda depende de Git em sua proveniência; adequação exige contrato de backup local verificável e restore, não hash inventado.
- `app/Services/Notes/TrashRetention.php`: defesa em profundidade na entrada do expurgo, inclusive quando chamado sem ator; recusa se configuração de purge desligada. Teste Feature alterado para exigir recusa e preservação; teste de expurgo habilita flag exclusivamente no laboratório sintético. PHPUnit não executado. Política de 30 dias e recusa de restauração após prazo não alteradas; interface informa limitação. Não habilitar expurgo; alteração de flag não é prova de recuperação.
- `resources/js/App.vue`, `RenderedNote.vue`, `markdown-edit.ts`, `continuous-editor.ts`: compartilhamento das ações de busca/extração nos menus editáveis, habilitação de edição interpretada também no painel dividido quando elegível; revalidação de cofre, nota, versão, corpo e estado para ações de escrita; proteção durante conflito e edição do outro painel. Extração confirma nova nota antes de remover a seleção; resultado parcial explícito, não há transação atômica entre duas notas. Tratamento de intervalos UTF-16, CRLF/CR/LF em alterações delimitadas e detecção de regiões literais (frontmatter e cercas) para evitar formatação indevida. Atualização interpretada ao sair do campo/ação prevista, não promessa de sincronização contínua a cada tecla. Composição IME considerada; comportamento real exige browser. Mantidos tokens, stack, licença, lockfiles, migrations e interfaces HTTP.

## 3. Matriz de continuidade dos achados

| Achado | Situação r29 | Aceite faltante |
|---|---|---|
| A28-01 P0 | Diagnóstico e separação de testes de formato/gate; schema atual ainda incompatível. | DDL e tabelas reais PG17, extensão do contrato de recuperação, proveniência local, restore independente, ACL/bytes/falhas. |
| A28-02 P0 | Sem cifragem nova. | ADR de chaves/derivados, proteção criptográfica e migração reversível depois do restore. |
| A28-03 P0 | Sem alterar rede/credenciais/Compose. | Papéis PG, ACL Redis, TLS remoto e testes negativos reais. |
| A28-04 P0/P1 | Guard no serviço reforçado, teste escrito; aviso UI. | PHPUnit, política supervisionada pós-prazo, recuperação e retenção verificadas. |
| A28-05 P1 | Melhoria de menu e edição no Dividido, testes Node dirigidos. | Build e E2E dos quatro modos; equivalência de todas as ações e seleção. |
| A28-06 P1 | Tratamento de quebras de linha, revalidação de extração e IME; parcial. | Seleções complexas/aninhadas, clipboard rico, extensões, falha de gravação, concorrência, composição em browser. |
| A28-07 P1 | Sem alteração operacional. | Streaming/exportação/retomada/roundtrip; reconciliar PortableVaultCandidate (profundidade 16/caminho 1024) e FolderNames (64/4096) e validação de entrada, sem retirar defesas de capacidade. |
| A28-08 P0/P1 | Guard frontend adicional; backend ACL mantido. | Matriz de cada rota e derivado, revogação, XSS, ACL e concorrência reais. |
| A28-09 P1 | Gate local criado; testes parciais. | Dependências, Pint, PHPUnit, build, PostgreSQL/Redis/FS, E2E, SCA, restore. |
| A28-10 P1 | Gate estrutural sem Git aprovado; tarefas VS Code adicionadas. | Ensaio em Windows/VS Code e demais scripts, inclusive proveniência do backup. |
| A28-11 P2 | Funções auxiliares e testes dirigidos; sem reestruturação ampla. | Refatorar por domínio depois de caracterização integrada. |
| A28-12 P1 | Design preservado; sem nova homologação. | WCAG A+AA, ABNT aplicável, zoom, toque, leitor de tela, teclado. |
| A28-13 P1 | Login/sessão preservados, SMS não introduzido. | E-mail futuro e decisões de identidade; não implementar MFA por presunção. |
| A28-14 P1 | Entradas canônicas, testes, riscos e continuidade atualizados. | Revisão semântica completa, requisitos/rotas/casos/resultados rastreáveis. |
| A28-15 P1 | Proveniência r28 e históricos preservados. | Não confundir o relatório externo r26 com o ZIP de design r26; r27 não recebido. |

Nenhum P0 encerrado. A28-10 tem aceite específico local do gate estrutural, não conclusão de todo o CI/CD ou backup. RPD-T01/T02/T03/T14 receberam verificações dirigidas sem aceite integrado; demais casos continuam sujeitos a execução conforme impacto.

## 4. Testes e validação

Ambiente isolado Linux x86_64; PHP CLI 8.4.24, Node 22.16.0, Python 3.13.5; sem Docker, Composer, vendor, PostgreSQL/Redis e dependências npm completas. Não equivale ao runtime alvo.

| Comando | Exit | Resultado |
|---|---:|---|
| `python -B scripts/check_repository_structure.py` | 0 | Aprovado: 586 caminhos locais na execução anterior ao registro final. |
| `python -B -m unittest discover -s tests/probes -p test_repository_structure.py` | 0 | 7/7 aprovados. |
| `python -B scripts/backup_schema.py` | 1 | Falhou: 14 migrations, digest `248ff593fb9247500e5a11686df55dd2b254fb6d34f9148f23dc598b73935f98` não registrado. |
| `python -B -m unittest discover -s tests/probes -p test_backup_format.py` | 1 | 14 testes, 13 sem falha/erro, 1 erro no gate do schema atual. Não homologado. |
| `php -l` na árvore PHP via `php_lint()` | 0 | 229/229 arquivos, apenas sintaxe. |
| `npm test` | 0 | 135/135 testes Node, 6 novos desde r28; não comprova execução Vue. |
| `tsc --strict --noEmit --target ES2022 --module ESNext --moduleResolution Bundler --lib ES2022,DOM` nos três módulos de edição | 0 | Aprovado no escopo TypeScript puro, não SFC. |
| `npm ci --offline --ignore-scripts --no-audit --no-fund` | 1 | Cache incompleto (vue-tsc). |
| `npm ci --ignore-scripts --no-audit --no-fund --fetch-retries=0 --fetch-timeout=8000` | — | Interrompido pelo limite do ambiente; não há exit observado. |
| `npm run build` | 127 | Falhou: vue-tsc ausente; Vite não executado. |
| Execução anterior do gate local `--full` | — | Interrompida durante probes Python; saída parcial com erros/falha, sem sumário final. Não se afirma contagem global nem aprovação. |
| PHPUnit/Pint/Composer audit/npm audit, Docker, PG17/Redis, HTTP, E2E, restore, acessibilidade | — | Não executados. |
| Remotos, deploy, alteração de volumes, migrações destrutivas | — | Não aplicáveis/proibidos. |

## 5. Decisões e próximos gates

A implementação foi limitada a mudanças reversíveis sem schema/stack e sem pressupor alteração de política de retenção. Preservado o guard de backup e expurgo; nenhum novo formato criptográfico ou método MFA decidido. Não se altera a política de senha nem se expõe serviço. A r29 não pode substituir uma instalação com dados reais. Reversão de desenvolvimento: retornar à cópia r28 original em diretório separado; não mexer em volumes, banco ou APP_KEY. Prioridade imediata é recuperação real em PostgreSQL 17 com filesystem e dados sintéticos; só então ampliar segurança e homologação. O gate local não instala dependências nem resolve os bloqueadores. O ZIP completo mantém históricos e fontes; manifesto e hash externo identificam esta entrega.
