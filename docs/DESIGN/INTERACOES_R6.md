# Interações e refinamento de interface — r6

**Decidido em 13/12/2026**, com base nas capturas fornecidas pelo mantenedor do ambiente local e de referências de gerenciamento de arquivos. Complementa [Meu espaço e workspace](MEU_ESPACO_E_WORKSPACE.md), preservando [tokens](DESIGN_TOKENS.md), marca própria, temas e separação entre gerenciador e editor. Não copiar ativos, marcas, serviços ou dependências das referências.

| Área | Contrato | Estado nesta revisão |
|---|---|---|
| Administração e grupos | Modal central, fundo atenuado, cabeçalho, corpo rolável, fechamento por X/Escape e Concluído; formulários de criação/edição recolhíveis | Código implementado, ensaio de frontend com respostas sintéticas |
| Compartilhamentos | Modal do cofre, escopo, pessoa/grupo, papel, concessões e revogação; acesso restrito | Reutiliza formulários e ACL, ensaio sintético |
| Configurações | Engrenagem real; tela ampla em Meu espaço; categorias laterais; Geral com tema claro/escuro/sistema; diálogo no workspace | Código implementado; tema verificado em Chromium |
| Grafo | Ícone ao lado de pesquisa; visualização editorial, zoom, arraste de fundo, filtro por título, ocultar isoladas/títulos, abrir nó por mouse/teclado | Endpoint + componente implementados; laboratório parcial |
| Wikilinks | `[[Título]]` e `[[Título|rótulo]]` da nota salva podem abrir destino resolvido; código literal fica intacto | Resolução do servidor e click em frontend; sem inferir destino |
| Lixeira | Tabela com nome, cofre, data, versão, ações; notas agrupadas, pastas arquivadas do proprietário, filtro por cofre | Lista e restauração por APIs atuais; integração pendente |
| Armazenamento | Total lógico e tabela ordenada por bytes por cofre de titularidade da conta | Medição limitada; sem cota, sem ocupação física, sem barras percentuais inventadas |

## Segurança e dados

Os diálogos consomem rotas Blade existentes via fetch same-origin, com sessão e CSRF, identidade `X-Cianita-Account`, validação de família de rota/cofre e cópia de elementos de formulário permitidos. Não há `iframe`, execução de scripts remotos, relaxamento de CSP nem alteração de autorização. Formulários POST usam `FormData` e preservam `_method` e submitter. Resposta inesperada é descartada e uma operação incerta não é reenviada automaticamente. Rotas diretas continuam disponíveis como fallback. Validar redirects reais, sessão expirada, erro de validação e permissões no próximo laboratório.

Grafo `GET /api/vaults/{vault}/graph`: resolução efêmera via o mesmo snapshot de referências, com autorização serializada, apenas notas ativas confirmadas, até 64 notas e análise compatível. Escopo parcial, fontes não suportadas ou índice ambíguo/incompleto não inventam conexões. Arestas só entre IDs resolvidos no mesmo snapshot; autoarestas e duplicações não são renderizadas. Não há índice global, grafo entre cofres nem conteúdo em cache. A edição continua usando o journal; navegar para outra nota preserva a confirmação de descarte. Wikilinks em rascunho não são ativados; destino sempre revalidado no endpoint de referências e de nota.

`GET /api/space/trash` mantém `data` de notas e acrescenta `archived_folders`, somente de titularidade própria. Limites existentes mantidos (100 cofres, 50 itens de cada tipo por cofre, até 100 por tipo na resposta). Restauração de pastas usa o contrato da árvore (`tree_version` + `version`) e pode ser negada por ACL/audiência ou pai arquivado. Cofres inteiros e exclusão definitiva não foram implementados. Não adotar retenção automática de 30 dias da referência.

`GET /api/space/usage` acrescenta `by_vault` (até 100 cofres) e `breakdown_partial`. O limite total de leitura de metadados físicos permanece 1000 objetos confirmados/legados. Cada cofre recebe bytes, contagens e indicação de completude. Não inclui anexos, temporários, banco, Redis ou objetos abortados; quota transacional permanece requisito não implementado. Não há compra de espaço.

## Aceite e rastreabilidade

Consultar [relatório r6](../DESENVOLVIMENTO/ENTREGA_LOCAL_R6.md). Priorizar regressões de autorização, isolamento, navegação por teclado, erro de formulários, grafo parcial, restauração e medição em PostgreSQL. Não tratar dados sintéticos de demonstração como dados do usuário.

## Revisão posterior

A [r7](INTERACOES_R7.md) substitui geometria de controles, abertura de administração, fluxo do mapa mental e política de salvamento. Este documento é histórico nos pontos alterados.

**Atualização r13:** a rejeição por quantidade de notas foi removida; o grafo mantém o isolamento e informa análise parcial. [Contrato vigente](NAVEGACAO_E_ICONOGRAFIA_R13.md).
