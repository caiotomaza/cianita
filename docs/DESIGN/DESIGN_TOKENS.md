# Design tokens

**r33:** `--toast-surface`, `--toast-text`, `--toast-action`, `--toast-border`, `--toast-error` e `--toast-hover` reutilizam valores da paleta clara, inclusive no escuro, para avisos superiores. Não alteram tokens de editor/controles. [Contrato](IMPORTACAO_E_FEEDBACK_R33.md).

**Complemento r32:** [contorno Lista/Grade](CONTORNO_LISTA_GRADE_R32.md): borda de controle uniforme, divisor único, raio externo 6 px e ícones inalterados; alvos e foco preservados. Não altera tokens globais.
Fonte executável: [resources/css/tokens.css](../../resources/css/tokens.css). [app.css](../../resources/css/app.css) permanece entrada Vite e consome os papéis; não declarar cores por componente. Cores abaixo são a fundação 00A revisada localmente na r3 para superfícies neutras; sujeitas a testes de regressão. Não usar a borda decorativa para identificar limites essenciais de controle.

| Papel CSS | Claro | Escuro |
| --- | --- | --- |
| --bg / --input | #FFFFFF | #1C1C1C |
| --panel | #F5F5F5 | #252525 |
| --panel-alt | #EEEEEE | #292929 |
| --active | #E6E7EA | #353535 |
| --text / --active-text | #20242D | #E7E7E7 |
| --muted | #515B66 | #B2B5BC |
| --accent / --primary / --focus | #3857A8 | #A5B9FF |
| --primary-hover | #294587 | #B9C8FF |
| --primary-text | #FFFFFF | #1C1C1C |
| --success | #176B46 | #75D4A5 |
| --warning | #805400 | #F4C56D |
| --error | #B42332 | #FF9A9F |
| --border (controle) | #667085 | #8993A4 |
| --divider (decorativa) | #DEDEDE | #383838 |

Espaçamento em rem (base 16px): 2/4/8/12/16/20/24/32/40/48/64/80px; raios 0 (sem raio), 2/4/6/8/12px. Tipografia em rem e line-height sem unidade, ver [fundamentos](FUNDAMENTOS_VISUAIS.md). Altura mínima de controles 36px, 44px para pointer coarse ou viewport estreito; foco sólido 3px com afastamento 2px. Duração rápida/normal/lenta 100/150/250ms; reduced-motion torna todas zero. Somente transição curta de cor onde aplicada; nenhuma transição essencial à compreensão.

Tema sem atributo acompanha CSS prefers-color-scheme (fallback escuro); login anônimo não consulta preferências de outras contas. O composable aplica preferência válida durante setup antes de renderizar Vue e responde à mudança do sistema. Pode haver mudança entre o primeiro paint do CSS e o carregamento do módulo; não prometer ausência total de flash. Storage local mantém apenas cianita.theme.v1.ID e enum system/light/dark, separado por conta; não é sincronização entre dispositivos. Erros de storage usam preferência efêmera. Não persistir conteúdo, painéis, navegação, rascunhos ou tokens de autenticação. O logout limpa contexto privado do workspace; a preferência isolada permanece por intenção.

Verificação: [testes de tokens](../../tests/frontend/design-tokens.test.mjs), [testes de estados](../../tests/frontend/workspace-ui.test.mjs), [browser](../../tests/browser/interface.mjs). Comparar valores reais e elementos renderizados, não números do estudo.

Na r3, alvos de ícone desktop 30px, linhas da árvore no mínimo 24px, chrome 36px; toque e viewport estreito usam 44px. A marca azul e os papéis de acento/sucesso/aviso/erro foram preservados. Ver [workspace.css](../../resources/css/workspace.css).

## Refinamento r12

`--icon-xs/sm/md/lg/xl/empty` define caixa quadrada de 12/14/16/18/20/32 CSS px; `--icon-dimension` seleciona um token por contexto, não redefine largura e altura independentemente. O traço base SVG é 1,75 no viewBox de 24. A escala de títulos editorial está em `--editor-title-size`, `--editor-title-line`, `--editor-h2-size` e `--editor-h3-size`, com exceção de H1 editorial de 24/32. [Contrato de leitura](LEITURA_MARKDOWN_R12.md).

## Refinamento r13 — vigente

Substitui os seis tokens de tamanho de ícone da r12 por `--icon-size: 1.125rem` (18 CSS px na base de 16 px). Caixa quadrada, SVG local, viewBox 24 × 24, traço 2, `currentColor` e `preserveAspectRatio` proporcional. Não sobrescrever por seção, seleção ou estado vazio; controle e alvo de toque mantêm dimensões próprias. Marca, avatares, conteúdo documental e SVG de representação do grafo têm contratos distintos. [Contrato r13](NAVEGACAO_E_ICONOGRAFIA_R13.md).

## Refinamento r24

`--read-width: 81ch` (60/88ch opcionais); `--editor-focus-gap: var(--space-8)` e `--editor-focus-line: 2px`. A barra de foco ocupa o gutter sem deslocar o texto. [Contrato](LEITURA_EDITORIAL_R24.md).
