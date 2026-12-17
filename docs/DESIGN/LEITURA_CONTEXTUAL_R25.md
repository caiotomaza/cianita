# Leitura contextual r25 — contrato normativo

**r30:** comparação redundante corrigida no painel interpretado, sem mudar o contrato de edição. [Build e lacunas](../DESENVOLVIMENTO/ENTREGA_LOCAL_R30.md).

**Implementação parcial r29:** menu compartilhado e painel interpretado Dividido passam a oferecer ações elegíveis, com revalidação do contexto e preservação de fonte; atualizações na saída do campo. Não implica equivalência total nem validação em browser. [Evidências e lacunas](../DESENVOLVIMENTO/ENTREGA_LOCAL_R29.md). O contrato normativo abaixo permanece.

O modo Leitura é um editor interpretado quando a ACL e os bloqueios da nota permitem escrita. A referência de comportamento é o Live Preview do Obsidian, não sua marca ou código. Os modos Origem, Contínuo e Dividido permanecem disponíveis. A r25 complementa r23/r24; não retomar menus reduzidos como padrão para notas editáveis.

- Botão direito/Shift+F10: menu contextual de edição com links, busca, extração, Formatar, Parágrafo, Inserir e área de transferência. Não substituir por “Copiar seleção” ou “Editar Markdown”. Em leitura realmente protegida, somente operações sem escrita; manter ACL, conflito de versão e bloqueio por senha. Seleções ambíguas não devem modificar fonte por aproximação. Menu compartilhado com o editor de origem para as transformações existentes; manter o modo Leitura.
- Títulos Markdown H1–H6 com seções descendentes recebem controle SVG de recolhimento, abrangendo até o próximo título de nível igual ou superior. Estado efêmero por nota; não inserir HTML, metadados ou caracteres no arquivo para registrar o recolhimento. Links internos devem poder revelar destino oculto.
- Bloco de código: manter largura, fonte, espaçamento, quebra visual, caixa e altura inicial ao entrar em edição sem alterar texto. Alteração de conteúdo pode ajustar a altura. Cópia literal no canto superior direito; nenhum lápis ou botão Concluir sobre o corpo. Indicador de foco afastado conforme r24.
- Seleções devem mapear intervalos reais do Markdown (inclusive UTF-16 e convenção de quebra de linha). Não converter HTML renderizado integralmente em Markdown. Ao extrair trecho, criar nota privada no mesmo cofre/pasta autorizada, confirmar por leitura do original criado, só então substituir o trecho por link no rascunho. Preservar o trecho se falhar. Operação não é transação distribuída entre duas notas; uma nota nova pode existir mesmo que a substituição não seja confirmada. Não ampliar audiência.
- Regra de regressão: toda mudança futura deve preservar o menu de Leitura, o recolhimento, a geometria de código, a proteção de edição e a cópia literal. Testar com conteúdo longo, títulos aninhados, seleção, menu, clipboard e erro de autorização/criação. Não declarar paridade integral sem testes de aceite reais.

## Estado e limites

Implementação experimental r25: transformação de trechos com mapeamento inequívoco, formatação simples, títulos/listas, links, inserções Markdown e clipboard textual. Seleções cruzando nós/elementos renderizados, células complexas ou marcações ambíguas podem exigir Origem; formatação estrutural desabilitada no conteúdo literal de código/células. Colar e Colar como texto simples usam texto puro; não há importação HTML rica. Realce simples, não paleta de cores. Equações, notas de rodapé e comentários são inserções de sintaxe, não garantia de renderização completa. “Nova base” do Obsidian não implementada; é um mecanismo de banco de dados/views distinto do Markdown e exige decisão de produto. Extração restrita ao proprietário com pasta autorizada; confirmação remota simulada nos ensaios, não integração Laravel. Sem alteração de schema ou backend. Sem promessa de equivalência integral com Obsidian.

[Entrega r25](../DESENVOLVIMENTO/ENTREGA_LOCAL_R25.md) · [Leitura r24](LEITURA_EDITORIAL_R24.md) · [Leitura r23](LEITURA_INLINE_R23.md).

## Refinamento r26

[D] A seta de recolher/expandir em títulos fica invisível em repouso somente quando há hover e ponteiro preciso sem ponteiro coarse. Revela ao passar pelo título ou pelo alvo da seta no gutter, e em foco visível de teclado. Em telas touch/híbridas com ponteiro coarse, o controle permanece visível. Manter botão nativo, aria-expanded, SVG de 18 px, alvo existente de pelo menos 24 × 24, área de interação e geometria sem deslocar texto. Não ocultar via display/visibility nem alterar fonte da nota. Estado de expansão não altera a regra de visibilidade. Contrato de menus e demais modos preservado. [Padrões v0.3](PADROES_DESIGN_WEB_V03.md) · [Entrega r26](../DESENVOLVIMENTO/ENTREGA_LOCAL_R26.md).
