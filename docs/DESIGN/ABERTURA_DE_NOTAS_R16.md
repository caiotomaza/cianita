# Abertura de notas — r16

Leitura é o modo padrão. Ao abrir uma nota existente, inclusive por aba, busca, grafo ou referência, o workspace exibe estado de carregamento em vez de montar o editor da nota anterior ou a origem da próxima. O modo escolhido precede a publicação da fonte no estado Vue. Após a resposta autorizada da prévia, propriedades e corpo interpretado aparecem juntos. Imagens continuam sob demanda conforme r15.

Falha de rede, rejeição da prévia ou versão divergente não selecionam Origem automaticamente. O estado de erro permite nova tentativa; o tratamento de perda de acesso e conflito existente prevalece. Respostas que não correspondem ao cofre, nota, versão e rascunho atuais não são exibidas. Não alterar o conteúdo original nem esconder erros com HTML de outro documento.

Origem, edição contínua, dividido, modo inicial configurado explicitamente e criação de nota continuam disponíveis. Documentos binários mantêm leitor separado. A prévia ainda possui orçamento de 64 KiB; não aumentar esse orçamento nem substituir o parser nesta correção.

Aceite: nenhum editor de origem montado no carregamento em Leitura; erro permanece em Leitura; revisão sintética de estados e template aprovada; DOM e integração reais pendentes.

[Entrega r16](../DESENVOLVIMENTO/ENTREGA_LOCAL_R16.md) · [Referências r15](LEITURA_E_REFERENCIAS_R15.md).

**Atualização r22:** o teto de 64 KiB do endpoint foi substituído por orçamento de memória e complexidade; análise auxiliar de metadados mantém seus próprios limites. O modo Leitura aceita edição interpretada quando autorizada. A regra de não mostrar origem na abertura/falha permanece. [Contrato](EDICAO_E_IMPORTACAO_R22.md).

**Atualização r23:** apenas a atualização do mesmo trecho após edição mantém a prévia anterior temporariamente, com controles de edição bloqueados até a resposta; falha limpa a prévia. A abertura de outra nota conserva o estado de carregamento r16.
