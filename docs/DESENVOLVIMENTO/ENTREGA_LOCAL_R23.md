# Entrega local r23 — leitura em fluxo e rolagem

Baseline adotada `Cianita-Local-r22.zip`, SHA-256 `6649dc1426590c813cd5523d9353ed56555013028128728659a31b74986902f2`, original preservado. Execução `2026-12-14_10-41-25__validacao__r23`, UTC−03:00, ambiente Linux isolado, Node 22.16.0, PHP 8.4.24, Chromium e Vue global local. Sem GitHub, Codex ou acesso ao host do mantenedor. **Experimental, não homologada.**

## Alterações

- `RenderedNote.vue`, `rendered-edit.ts`, `App.vue`: elimina lápis e botões de conclusão, edição autoajustável e sem moldura, célula dentro da tabela, código cercado editável com cópia, atualização da prévia sem desmontar a região durante a espera. Mantém intervalos, rascunho, ACL, 409 e os outros modos. Ao abrir grafo com trecho ativo, invalida a prévia antiga sem descartar fonte.
- `workspace.css`, `interaction-r6.css`, `app.blade.php`: contenção do viewport, rolagem local e alinhamento à esquerda de ambas as linhas; alvos e SVG preservados. O status invisível é ancorado localmente. Não foi possível reproduzir o scroll específico da r22 isolada; a correção não atribui definitivamente a causa a esse elemento.
- Sem mudança de banco, backend, importação, lockfiles ou licença. Ajusta também rótulos de versão na Ajuda/Sobre.

## Verificações

| Comando | Código | Resultado |
|---|---:|---|
| `npm test` | 0 | aprovado: 126 testes, 0 falhas |
| `tsc --noEmit --strict --target ES2022 --module ES2022 resources/js/features/workspace/rendered-edit.ts` | 0 | aprovado: módulo isolado |
| `python tests/probes/inline_reading_r23.py <Vue global local>` | 0 | aprovado: 12 cenários, 228 verificações; componente real, transporte sintético |
| `python tests/probes/library_toolbar_r23.py` | 0 | aprovado: 140 cenários, 1480 asserções; CSS real, markup derivado |
| `python tests/probes/code_copy_r22.py` | 0 | aprovado: 6 cenários, 54 verificações; clipboard simulado |
| `python tests/probes/space_layout_r11.py (execução anterior, CSS idêntico)` | 0 | aprovado: 20 cenários, 140 asserções; repetição posterior interrompida por timeout |
| `python tests/probes/tab_menu_r21.py (execução anterior, CSS idêntico)` | 0 | aprovado: 120 cenários, 780 verificações; repetição posterior não atingida |
| `npm run build` | 127 | falho: vue-tsc ausente; build não iniciado |
| `Docker/Laravel/PostgreSQL, E2E HTTP, auditoria, recuperação` | — | não executado: runtime/dependências indisponíveis; sem homologação |

A primeira execução frontend detectou uma asserção desatualizada do estado de carregamento; a regressão passou após ajustar o teste para abertura sem prévia e acrescentar teste de atualização com prévia retida. Os probes antigos de geometria r19/r22 documentam a posição histórica e não são gates atuais.

## Limitações

- O problema exato de rolagem da captura não foi reproduzido na r22 isolada; o ajuste delimita o viewport e a rolagem dos painéis, confirmado com fixture longa.
- Leitura editável continua baseada em intervalos de fonte; marcações podem aparecer no trecho ativo. Tabelas simples e blocos de código cercados de nível superior com intervalo seguro; estruturas complexas podem exigir Origem. Não é Live Preview completo.
- A atualização do trecho depende de resposta do servidor. Não houve validação do build Vite/HTTP nem do CommonMark real nesta revisão.
- Importação, backup/restore, schema r20 e expurgo mantêm os bloqueadores anteriores; não usar dados importantes.

[Contrato](../DESIGN/LEITURA_INLINE_R23.md).
