# Contrato r14 — importação de estrutura e propriedades

**Atualização r33:** [DS-IMPORT-33](IMPORTACAO_E_FEEDBACK_R33.md) elimina confirmações redundantes da aplicação, mantém permissões nativas, aviso não modal de fallback e adiciona fila/arraste. Preservação de estrutura e propriedades continua válida.

## Escopo

Este contrato complementa a revisão local r14 e descreve dois comportamentos esperados do workspace:

1. a importação de uma pasta local deve preservar a hierarquia observável do cofre, inclusive subpastas vazias, desde que o navegador entregue a estrutura ao cliente;
2. as propriedades textuais simples devem manter semântica visual estável, alinhada ao modelo de leitura adotado na comparação com o Obsidian.

## Regras

### 1. Importação de pastas

- `folder-plan` pode receber entradas com `kind: directory` e `kind: file`.
- Diretórios vazios válidos devem gerar pastas persistidas no cofre criado.
- A pasta `.obsidian` e seu conteúdo continuam ignorados.
- Quando `showDirectoryPicker()` estiver disponível, o cliente deve preferi-lo para capturar a estrutura completa.
- O upload do conteúdo continua um arquivo por requisição multipart, sem reempacotamento do cofre no cliente.

### 2. Propriedades

- `tipo`, `classificacao` e `classificação` usam o ícone textual (`paragraph`).
- `revisado_em` e chaves equivalentes de data usam `calendar`.
- `tags` usam `tag`.
- `fontes` e listas explícitas usam `list`.
- Valores são exibidos de forma literal; nenhum HTML é interpretado.

## Critérios mínimos de aceite

- Importar uma pasta contendo `Anotações/` vazia e `Padrões/Bradesco/...` deve criar ambas as ramificações no cofre.
- O explorador deve listar `Anotações` mesmo sem notas internas.
- Na área de propriedades, `tipo` e `classificacao` devem usar o mesmo grupo visual de propriedades textuais simples.

**Atualização r15:** ícone textual agora é `text` (linhas horizontais), não `paragraph`; tipagem da API de diretórios corrigida e fallback exige aviso de estrutura incompleta. [Contrato r15](LEITURA_E_REFERENCIAS_R15.md).
