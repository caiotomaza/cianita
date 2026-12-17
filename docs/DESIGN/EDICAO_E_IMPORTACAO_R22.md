# Contrato r22 — edição interpretada, cópia, navegação e importação

## Editor

- Markdown autorizado: clique em trecho interpretado e altere seu intervalo da fonte, mantendo outros blocos renderizados. Tabelas simples com separadores explícitos permitem edição de célula por mapeamento de linhas/colunas. Trechos sem intervalo seguro oferecem edição explícita da fonte. Não reconstruir Markdown a partir de HTML, não alterar dados adjacentes, preservar quebras de linha e Unicode.
- O rascunho é atualizado a cada entrada, conclui e solicita nova prévia; autosave volta após concluir o trecho. Origem, contínuo (com seus limites existentes) e dividido permanecem editáveis segundo ACL. Arquivos Office e originais não passam a ser editáveis. Bloqueios r20 prevalecem e são verificados no backend.
- Renderizador CommonMark/allowlist preservados; fonte de uma nota grande usa orçamento de memória/complexidade em vez do teto fixo de 64 KiB. Análise auxiliar, grafo e referências ainda têm limites próprios. Falha não mostra origem automaticamente.
- Cada `pre > code` sanitizado recebe controle SVG 18 px no canto superior direito, inclusive aninhado, com nome acessível e feedback. Copia `textContent`, sem executar o código. Clipboard depende do navegador/contexto seguro.

## Navegação

Os cinco controles ficam em grupo flex com gap comum, ordem casa/arquivos/pesquisa/mapa/alternar biblioteca, centro geométrico do cabeçalho local, não da página. No recolhido, os controles disponíveis continuam centralizados. Substitui extremidades r19; mantém SVG e alvos de toque.

## Importação

O frontend envia ZIP em multipart. A inspeção valida nomes/caminhos, tipo, expansão, quantidade, CRC, tamanho, hash e manifesto quando presente. Staging privado por índice, nunca por caminho externo. Originais são publicados pelos serviços existentes. Orçamento deriva de disco e memória; há limites de requisição PHP/proxy, complexidade e caminhos, e não há retomada por blocos. O contrato JSON legado permanece. Status de erro e etapa de publicação são explícitos; dados parciais não são descartados automaticamente. Rate limit de importação separado de navegação. Sem migração.

## Aceite

Em laboratório: cofre com diretório vazio, anexos e nota grande, ZIP maior que o antigo orçamento, integridade e ACL; editar trecho/célula e salvar/reabrir/exportar com fonte preservada; rejeitar edição bloqueada, conflito e HTML hostil; copiar comandos sem executar; verificar barra em largura/tema/toque. [Entrega](../DESENVOLVIMENTO/ENTREGA_LOCAL_R22.md).

**Atualização r23:** a seção de interface deste contrato foi refinada por [Leitura inline r23](LEITURA_INLINE_R23.md). Importação e mapeamento de fonte permanecem; não usar centralização ou botão de conclusão como critérios atuais.
