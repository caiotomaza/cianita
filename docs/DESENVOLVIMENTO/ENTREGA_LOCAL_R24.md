# Entrega local r24 — refinamento editorial

Baseline adotada `Cianita-Local-r23.zip`, SHA-256 `865a427962879a5bcb72942aae668980bb58c9489034da4995a97adf2a1375ae` conferido com arquivo auxiliar; original preservado. Execução `2026-12-15_10-30-03__validacao__r24`, UTC−03:00, ambiente Linux isolado, Node 22.16.0, Chromium 144.0.7559.96, Vue global local. **Experimental, não homologada.** Sem acesso remoto/GitHub/Codex, sem acesso ao host do mantenedor.

## Alterações

- `resources/css/tokens.css`: largura padrão 81ch em vez de 72ch, preservando 60/88ch; tokens do afastamento e espessura do indicador.
- `resources/css/workspace.css`: quebra visual dos blocos de código, sem altura máxima ou scroll interno; preserva botão Copiar e valores originais. Indicador de edição no gutter sem reflow. Mantém rolagens r23, sem alteração do editor, fonte ou parser.
- `resources/js/App.vue`: atualiza rótulo de versão na Ajuda/Sobre. Sem mudanças de backend, banco, importação, licença, dependências ou lockfiles.
- Novo probe `tests/probes/editorial_layout_r24.py` com conteúdo exclusivamente sintético e regressão de largura, foco, texto/cópia, código longo e viewport; repetição do probe inline r23.

## Verificações reais

| Comando | Código | Resultado |
|---|---:|---|
| `npm test` | 0 | aprovado: 126 testes, 0 falhas |
| `python tests/probes/editorial_layout_r24.py` | 0 | aprovado: 10 cenários, 228 verificações; 320/768/1024/1650/1920 CSS px em dois temas; CSS/decorador/cópia reais; markup/clipboard sintéticos |
| `python tests/probes/inline_reading_r23.py /opt/pyvenv/lib/python3.13/site-packages/trame_client/module/vue3-www/vue.global.js` | 0 | aprovado: 12 cenários, 228 verificações; componente Vue real e transporte sintético |
| `npm run build` | 127 | falho: vue-tsc não encontrado; build não iniciou |
| `Docker, E2E HTTP, Laravel/PostgreSQL, auditoria, backup/restore` | — | não executado: runtime/dependências indisponíveis; sem homologação |

Em 1650/1920 CSS px, a largura medida da fixture aumentou de 658,94 para 741,31 CSS px (+12,5%); a 320 CSS px manteve 273 px. Os valores absolutos dependem da fonte e da escala; não representam a máquina do mantenedor. Indicador de foco com gap de 8 px, espessura 2 px, sem alteração do retângulo do campo. O conteúdo de código copiado foi igual ao original sintético, incluindo tabulação, espaços e quebras.

## Decisões e limitações

- Build Vue/Vite bloqueado: vue-tsc ausente (código 127). Docker, E2E HTTP e PostgreSQL não executados no ambiente isolado.
- Ensaios de geometria com CSS real e markup sintético, decorador/cópia reais com clipboard simulado; regressão inline com Vue global local e transporte simulado. Não são prova de paridade visual pixel a pixel no Windows.
- Blocos longos agora aumentam a altura do documento; custo de layout de notas extremas e zoom/tecnologia assistiva reais não medidos. Tabelas podem manter rolagem horizontal própria.
- Bloqueadores anteriores de backup/restore, segurança integrada e expurgo mantidos; não homologada.

Largura de 81ch escolhida para aproximar a proporção observada nas capturas, não norma técnica. Remoção da altura máxima do bloco para manter apenas a rolagem do documento. Reversão: manter a instância r23 e seu ZIP intactos; testar r24 separadamente, sem apagar volumes, regenerar APP_KEY ou promover automaticamente.

[Contrato](../DESIGN/LEITURA_EDITORIAL_R24.md).
