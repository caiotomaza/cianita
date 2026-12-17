# Entrega local r35 — Retomada do workspace e histórico de edições

**Estado:** experimental, não homologada. Baseline de trabalho r34 (última entregue, sem confirmação de execução), SHA-256 `e6c003c1e8b880a6d07746555271155dad1256474f143e6a80cabdeaa60e5071` conferido contra arquivo externo. CRC e caminhos conferidos antes da extração isolada. ID `2026-12-15_13-41-36__feat__retomada-workspace-r35`, 2026-12-15T13:41:36.715520-03:00, America/Fortaleza. Sem acesso ao computador do mantenedor, GitHub, Codex, deployment ou alteração de volumes.

## Analisar → planejar → implementar

Relato de flash ao abrir cofre grande, necessidade de expandir/recolher todas as pastas, continuar trabalho da sessão anterior e registrar edições para auditoria. Leitura dirigida de AGENTS, contratos de workspace/abertura/menus, RPD v1.2, segurança, design, requisitos, handbook, roadmap, runbook, ADR de journal, configuração, código e testes pertinentes. Cópias canônicas de RPD v1.2, segurança e design v0.2/v0.3 conferidas byte a byte com anexos. Não é reauditoria integral.

Causa de código: a r34 definia `currentVaultId` e publicava notas antes de receber pastas. Como `libraryRows` coloca itens cujo pai não consta na projeção na raiz, o estado parcial podia produzir uma listagem transitória. A r35 carrega ambas as respostas antes de publicar árvore e IDs de abas, filtra preferências por projeções autorizadas e abre somente a nota ativa via API normal. Rótulo dinâmico no controle SVG de expandir/recolher. Primeiro acesso permanece recolhido. O flash relatado não foi reproduzido em execução integrada.

`workspace-session.ts` guarda preferência por origem, conta e cofre no navegador: IDs de pastas, abas ordenadas, nota ativa, posição de rolagem, modo, índice de bloco/linha, deslocamento, seleção de textarea e presença da aba de grafo. Sem títulos, caminhos, corpo, senha, token, rascunho ou ACL. Restaura posição somente em versão/apresentação compatíveis, sem iniciar edição inline. Revalidação de ACL e proteção de senha mantidas. Não restaura foco exato de trecho, aba de grafo ativa, estados de títulos recolhidos, ou sincroniza dispositivos. Reflow e imagens tardias podem mudar posição. Última escrita local prevalece entre abas; se origem/porta/instância muda ou storage é limpo, não há continuidade garantida. No caso de rascunho não salvo, mantém proteção de descarte existente, não afirma recuperação. Autosave de 5 s e journal preservados.

Histórico de conteúdo já existente usa revisões COMMITTED. `NoteHistoryController` acrescenta metadados de autoria, operação, versão-base e data de atualização do registro (não timestamp exato do commit); interface exibe esses campos e permite consultar Markdown atual salvo ao lado lógico da versão histórica. Autor desconhecido não é inferido. Sem novos eventos, migrations ou ampliação de ACL. Trilha de auditoria integral de operações, diff linha a linha, retenção, exportação, proteção contra adulteração e sincronização de sessão permanecem planejados. Não criar esquema novo para aparentar completude enquanto backup do esquema atual não é homologado. [Contrato](../DESIGN/RETOMADA_WORKSPACE_R35.md) e RF-16.

## Testar → validar

Ambiente Linux x86_64, Node v22.16.0, TypeScript global 5.8.3, PHP CLI 8.4.24. Dados sintéticos.

| Comando | Saída | Resultado |
|---|---:|---|
| `npm test` | 0 | 172 testes aprovados (9 novos), nenhum falho. Funções reais com transporte controlado; não E2E. |
| `tsc --noEmit --strict --target es2022 --lib ES2022,DOM,DOM.Iterable --module esnext --moduleResolution bundler --allowImportingTsExtensions resources/js/features/workspace/workspace-session.ts` | 0 | Módulo isolado aprovado. |
| `tsc --noEmit --strict --target es2022 --lib ES2022,DOM,DOM.Iterable --module esnext --moduleResolution bundler --allowImportingTsExtensions --skipLibCheck vue-stub.d.ts js/App.script.ts` | 0 | Setup extraído com stub Vue; diagnóstico limitado, não verifica template/SFC. |
| `php -l app/Http/Controllers/NoteHistoryController.php` e `php -l tests/Feature/NoteProtectionTest.php` | 0 | Sintaxe aprovada em ambos. |
| `python -B scripts/check_repository_structure.py` | 0 | Aprovado. |
| `python -B -m unittest discover -s tests/probes -p test_repository_structure.py` | 0 | 7 testes aprovados. |
| `npm ci --offline --ignore-scripts --no-audit --no-fund` | 1 | Falha ENOTCACHED, vue-tsc 3.3.14. |
| `npm run build` | 127 | Falha: vue-tsc não disponível; Vite não iniciou. |
| PHPUnit, PostgreSQL, Redis, Docker, E2E visual, backup/restore | — | Não executados, runtime/dependências ausentes. Novo Feature de autoria/negação não executado. |

## Aceites, riscos e reversão

Testes controlados mostram que nenhuma árvore é publicada após somente uma das duas respostas, projeções removem IDs indisponíveis, primeira abertura fica recolhida e Dividido espera a prévia. Não comprovam ausência de flicker em navegador real nem posicionamento exato. A sessão local é uma escolha incremental, não uma trilha confiável de auditoria. Validar no laboratório com cofre sintético grande, mesmas origem e conta, várias abas, scroll, retorno ao Meu espaço, reload, revogação, nota protegida, versão alterada e histórico de edição por outro ator. Build integral, gates P0 e auditoria completa seguem bloqueados. Reverter por pacote r34 preservado em ambiente isolado, sem apagar volumes. Nenhuma migration, lockfile, licença ou infraestrutura foi alterada. RPD v1.3 distribuída igual à cópia canônica.
