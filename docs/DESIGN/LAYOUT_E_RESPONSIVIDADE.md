# Layout e responsividade

## Fundação implementada

Workspace com toolbar, cofre, notas e região principal de editor; CSS Grid/Flexbox e largura fluida. Barra de ações mínimo 44px, status mínimo 24px (crescem com texto, zoom ou quebra). Desktop acima de 56rem: colunas padrão 240/260px em telas maiores e 192/208px até 75rem. Seletor de largura dos painéis permite compacta 192/208px, padrão responsivo e ampla 260/280px; ambos podem ser recolhidos independentemente, sem arrastar. Não fixar altura que corte conteúdo; foco não deve ficar encoberto.

Abaixo ou igual a 56rem: uma coluna, editor fluido; login estreito começa com os dois painéis recolhidos; ao abrir um, recolhe o outro. Painéis são regiões em fluxo (não sobreposição modal), com disclosure nativo e retorno pelo acionador. Ao redimensionar janela, não mover foco automaticamente; a ação seguinte respeita viewport atual. Preferências de abertura/largura são apenas em memória, não persistidas. Leitura 60/72/88ch aproximados, limitada pelo espaço disponível.

Não confundir viewport com dispositivo físico. Testar 320/375/768/1024/1440 CSS px, retrato/paisagem, fonte aumentada, teclado, 200%/400% de zoom real e toque. Alvos de 44px em telas estreitas ou pointer coarse. Rolagem horizontal de página não é aceitável; futuros documentos/tabulações bidimensionais podem usar scroll interno identificado.

## Evolução planejada

Em 05–19, introduzir explorador lógico por pastas e contexto conforme autorização; 260px navegação e 280px contexto são referências, não obrigação de adicionar painel vazio. Gaveta sobreposta, redimensionamento independente/fino e eventual drag só com alternativa de teclado, gerenciamento de foco, fechamento sem perder rascunho e teste real de toque. Não construir árvore, outline, propriedades ou leitores sem backend. O modelo de regiões em fluxo desta fundação é a alternativa mínima até haver necessidade de gaveta modal.
