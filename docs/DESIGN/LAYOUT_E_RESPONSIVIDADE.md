# Layout e responsividade

**r37 (Meu espaço):** [contrato](PERFIL_E_PESQUISA_R37.md). A largura externa do painel determina o centro da pesquisa, não a janela inteira; perfil permanece abaixo da navegação com rolagem independente. Mobile usa o painel lateral acionado pelo cabeçalho.

## Fundação histórica (00A, antes da r3)

Workspace com toolbar, cofre, notas e região principal de editor; CSS Grid/Flexbox e largura fluida. Barra de ações mínimo 44px, status mínimo 24px (crescem com texto, zoom ou quebra). Desktop acima de 56rem: colunas padrão 240/260px em telas maiores e 192/208px até 75rem. Seletor de largura dos painéis permite compacta 192/208px, padrão responsivo e ampla 260/280px; ambos podem ser recolhidos independentemente, sem arrastar. Não fixar altura que corte conteúdo; foco não deve ficar encoberto.

Abaixo ou igual a 56rem: uma coluna, editor fluido; login estreito começa com os dois painéis recolhidos; ao abrir um, recolhe o outro. Painéis são regiões em fluxo (não sobreposição modal), com disclosure nativo e retorno pelo acionador. Ao redimensionar janela, não mover foco automaticamente; a ação seguinte respeita viewport atual. Preferências de abertura/largura são apenas em memória, não persistidas. Leitura 60/72/88ch aproximados, limitada pelo espaço disponível.

Não confundir viewport com dispositivo físico. Testar 320/375/768/1024/1440 CSS px, retrato/paisagem, fonte aumentada, teclado, 200%/400% de zoom real e toque. Alvos de 44px em telas estreitas ou pointer coarse. Rolagem horizontal de página não é aceitável; futuros documentos/tabulações bidimensionais podem usar scroll interno identificado.

## Evolução planejada

Em 05–19, introduzir explorador lógico por pastas e contexto conforme autorização; 260px navegação e 280px contexto são referências, não obrigação de adicionar painel vazio. Gaveta sobreposta, redimensionamento independente/fino e eventual drag só com alternativa de teclado, gerenciamento de foco, fechamento sem perder rascunho e teste real de toque. Não construir árvore, outline, propriedades ou leitores sem backend. O modelo de regiões em fluxo desta fundação é a alternativa mínima até haver necessidade de gaveta modal.

## Revisão visual local r2

O workspace mantém os tamanhos e preferências da fundação. A nova composição usa barra superior, biblioteca, notas, abas, editor com modos de leitura e painel de referências condicionado à resposta autorizada. A rolagem das regiões é independente no desktop quando há altura suficiente; em telas estreitas os painéis permanecem em fluxo e a divisão empilha conteúdo. Ver [identidade visual](IDENTIDADE_VISUAL.md) e [relatório r2](../DESENVOLVIMENTO/ENTREGA_VISUAL_LOCAL_R2.md).

## Revisão vigente r3 — pacote local

A captura fornecida pelo mantenedor orienta a densidade e as relações espaciais. Desktop: explorador único de 260px padrão (192px compacta, 320px ampla, adaptação intermediária), faixa de abas de 36px, barra discreta de localização/ações, documento centralizado em 72ch (60/88 opcionais), rodapé de estado. Sem segundo painel de notas permanente, filtros visíveis por padrão ou cards decorativos no editor. O seletor de cofre e as configurações ficam no rodapé da biblioteca. A árvore usa somente pastas e notas já autorizadas e não infere ancestrais privados. Em mobile a biblioteca pode ser recolhida, a pesquisa substitui a árvore e os alvos crescem a 44px. A leitura é padrão ao abrir nota compatível com a prévia; criação abre fonte. Controle de versão, estados de erro e confirmação de descarte preservados. Sem renderer Mermaid ativo.

Implementação: [App.vue](../../resources/js/App.vue), [library-tree.ts](../../resources/js/features/workspace/library-tree.ts), [workspace.css](../../resources/css/workspace.css). [Relatório r3](../DESENVOLVIMENTO/ENTREGA_VISUAL_LOCAL_R3.md).

## Layout vigente da revisão local r5

A raiz autenticada usa o [Meu espaço](MEU_ESPACO_E_WORKSPACE.md) com cabeçalho, menu lateral e região de lista/grade. Ao abrir um cofre, mantém o layout editorial r3. Em telas estreitas, navegação recolhível e menu de ações sempre acessível. O ensaio de navegador cobre 320–1666 px em dois temas; não é homologação WCAG.

## Refinamento r24

Largura padrão 81ch (60/88 opcionais); coluna central e fluida. Blocos de código sem scroll interno, documento/árvore mantêm rolagens independentes. [Contrato](LEITURA_EDITORIAL_R24.md).
