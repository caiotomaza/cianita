# Design tokens

Fonte executável: [resources/css/tokens.css](../../resources/css/tokens.css). [app.css](../../resources/css/app.css) permanece entrada Vite e consome os papéis; não declarar cores por componente. Cores abaixo são a fundação implementada na 00A, sujeitas a testes de regressão. Não usar a borda decorativa para identificar limites essenciais de controle.

| Papel CSS | Claro | Escuro |
| --- | --- | --- |
| --bg / --input | #FFFFFF | #181B22 |
| --panel | #F5F6F8 | #20242D |
| --panel-alt | #EEF0F4 | #242933 |
| --active | #E8EDF5 | #2A344A |
| --text / --active-text | #20242D | #E7EAF0 |
| --muted | #515B6B | #AAB3C3 |
| --accent / --primary / --focus | #3857A8 | #A5B9FF |
| --primary-hover | #294587 | #B9C8FF |
| --primary-text | #FFFFFF | #181B22 |
| --success | #176B46 | #75D4A5 |
| --warning | #805400 | #F4C56D |
| --error | #B42332 | #FF9A9F |
| --border (controle) | #667085 | #8993A4 |
| --divider (decorativa) | #DDE1E7 | #363D49 |

Espaçamento em rem (base 16px): 2/4/8/12/16/20/24/32/40/48/64/80px; raios 0 (sem raio), 2/4/6/8/12px. Tipografia em rem e line-height sem unidade, ver [fundamentos](FUNDAMENTOS_VISUAIS.md). Altura mínima de controles 36px, 44px para pointer coarse ou viewport estreito; foco sólido 3px com afastamento 2px. Duração rápida/normal/lenta 100/150/250ms; reduced-motion torna todas zero. Somente transição curta de cor onde aplicada; nenhuma transição essencial à compreensão.

Tema sem atributo acompanha CSS prefers-color-scheme (fallback escuro); login anônimo não consulta preferências de outras contas. O composable aplica preferência válida durante setup antes de renderizar Vue e responde à mudança do sistema. Pode haver mudança entre o primeiro paint do CSS e o carregamento do módulo; não prometer ausência total de flash. Storage local mantém apenas cianita.theme.v1.ID e enum system/light/dark, separado por conta; não é sincronização entre dispositivos. Erros de storage usam preferência efêmera. Não persistir conteúdo, painéis, navegação, rascunhos ou tokens de autenticação. O logout limpa contexto privado do workspace; a preferência isolada permanece por intenção.

Verificação: [testes de tokens](../../tests/frontend/design-tokens.test.mjs), [testes de estados](../../tests/frontend/workspace-ui.test.mjs), [browser](../../tests/browser/interface.mjs). Comparar valores reais e elementos renderizados, não números do estudo.
