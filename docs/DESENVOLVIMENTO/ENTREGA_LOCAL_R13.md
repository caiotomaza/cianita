# Entrega local r13 — iconografia, árvore e mapa mental

Baseline `Cianita-Local-r12.zip`, SHA-256 `8d7d69cc75a884db4e3521255eb4e848362066a60120b15943228d40c80bd3fd`, adotada pelo mantenedor em teste. ZIP original preservado. Execução `2026-12-13_12-02-44__validacao__r13`, fuso UTC−03:00; ambiente Linux isolado. Nenhum GitHub, Codex, acesso à máquina do mantenedor ou deploy. **Experimental, não homologada.**

## Alterações

- Ícones: tamanho único em `tokens.css`, `refinement.css`, remoção de overrides em `workspace.css`, `personal-space.css` e menus. `AppIcon.vue`, SVG do Blade e callouts com traço uniforme; revisão de paths problemáticos. Sem dependência externa.
- Árvore: `library-tree.ts` muda de IDs recolhidos para IDs explicitamente expandidos; `App.vue` inicializa fechado, preserva estado após refresh no mesmo cofre e limpa na troca. Testes de filtro/ACL continuam.
- Grafo: `KnowledgeController.php`, `ReferenceGraphCandidate.php`, `note-graph.ts` e `NoteGraph.vue`: remove tetos agregados, lê registros por lotes, mantém escopo integral e validação dos dados, distingue análise parcial, troca algoritmo para grafos maiores e enquadra toda a topologia. Sem schema/lockfiles/arquitetura/licença novos. Testes Feature novos não executados.

## Validação real

| Verificação | Resultado |
|---|---|
| `npm test` | 92 aprovados, 0 falhas; 65/282/1000/10000 nós no layout puro |
| PHP lint app/bootstrap/config/database/routes/lang/tests | 207 arquivos, código 0 |
| TypeScript puro (note-graph/library-tree) | Código 0 com configuração de importações TS |
| `php tests/probes/frontmatter_r12.php` | 22 verificações aprovadas |
| `icons_graph_r13.py` | 82 verificações aprovadas; 16 combinações de tema/largura/DPR com 86 instâncias de SVG; dois ensaios de componente com 282 nós e 281 arestas sintéticas |
| Composer, PHPUnit/Feature/Pint, PHP CommonMark/intl/mbstring, Vite e Vue typecheck integral, Docker/PG/Redis, E2E integrado, auditoria de dependências, backup/restore | Não executados: executáveis/dependências/runtime ausentes. Não homologado |

A primeira tentativa de typecheck puro falhou por não incluir `--allowImportingTsExtensions`; correção do comando (não do gate) aprovada. Ensaios visuais iniciais foram interrompidos por timeout; execução final passou após transpilar módulo sem declaração export vazia, usar espera de elemento anexado e timeouts delimitados. Capturas são de fixtures com CSS/templates reais em Vue local, não da aplicação distribuída.

## Decisões e riscos

Dimensão escolhida de 18 CSS px e traço 2; caixa visual não altera alvo de interação. Abertura explícita efêmera preservada em refresh do mesmo cofre; mapas grandes iniciam com títulos ocultos, opção disponível. Limiar de 64 para escolha do algoritmo, não limite de conteúdo. O mapa não é capacidade infinita: limites por fonte/caminho permanecem; índice derivado, carga sob lock, virtualização e benchmarks integrados pendentes. Análise parcial pode suprimir relações por nomes simples para não escolher destinos ambíguos. Escopo parcial por ACL continua indisponível. Recuperação e expurgo anteriores não homologados; não habilitar descarte físico. Não usar dados importantes. Reversão em ambiente isolado: retornar ao ZIP r12 preservado e sua própria instância, sem apagar volumes ou regenerar APP_KEY.

[Contrato r13](../DESIGN/NAVEGACAO_E_ICONOGRAFIA_R13.md) · [Runbook](../RUNBOOK.md) · [Riscos](../REGISTRO_DE_RISCOS.md).
