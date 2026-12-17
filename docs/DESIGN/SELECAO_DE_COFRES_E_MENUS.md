> Contrato histórico. Importação e lixeira refinadas na [r9](INTERACOES_R9.md).

**r35:** [histórico de edição e retomada](RETOMADA_WORKSPACE_R35.md) acrescenta autoria, operação, versão-base e data de atualização do registro. Comparação com versão salva, sem ampliar ACL.

# Seleção de cofres e menus contextuais — r4

> A home r4 foi substituída pelo gerenciador descrito no [contrato r5](MEU_ESPACO_E_WORKSPACE.md). Os limites de importação, histórico e formatação abaixo permanecem aplicáveis; r5 especifica os menus de gestão atuais.

**Direção definida pelo mantenedor em 12/12/2026; implementação local, validação integrada pendente.** As cinco capturas de referência orientam a composição e a hierarquia dos menus. A Cianita usa sua marca e tokens próprios; não incorpora imagens, ativos ou código do produto de referência. Consulte [padrões](PADROES_DE_INTERFACE.md), [identidade](IDENTIDADE_VISUAL.md) e [relatório](../DESENVOLVIMENTO/ENTREGA_LOCAL_R4.md).

## Página inicial

- Abrir ou recarregar `/` após login mostra o catálogo autorizado de cofres; nenhum cofre/nota é aberto automaticamente. Login continua sendo exigido. A biblioteca lista cofres próprios e compartilhados, sem caminhos físicos do servidor ou ancestrais privados.
- Nome abre o cofre; menu de três pontos oferece ações contextuais: compartilhar, baixar ZIP Markdown do cofre integralmente autorizado, organização, arquivo e transferência conforme permissões. Contas, grupos, saída ficam no catálogo. Uma única marca na área central, sem duplicação no workspace.
- Criar cofre, selecionar pasta e importar ZIP são jornadas independentes. O diálogo de seleção de diretório é do navegador; importação é cópia para o servidor, não vínculo/sincronização. Nome automático da pasta ou do ZIP, com extração de raiz explícita única quando não há manifesto de exportação. O novo cofre privado é criado somente após validação da entrada. A seleção de diretório não expõe pastas vazias. ZIP preserva diretórios explícitos compatíveis.

## Workspace

A composição r3 permanece, com explorador único, abas, breadcrumb e documento centralizado. Ícone de casa e nome do cofre retornam ao catálogo, confirmando descarte de rascunhos. A engrenagem contém tema, largura e saída. Ações do cofre no catálogo; criação de nota e importação individual continuam na biblioteca. Não reabrir documento de sessão anterior por localStorage ou URL.

## Menus de interação

| Contexto | Ações |
| --- | --- |
| Editor de nota editável | Link interno/externo; Formatar (negrito, itálico, riscado, realce, código, equação, comentário, limpar marcação); Parágrafo (listas, tarefas, títulos 1–6, texto, citação); Inserir (rodapé, tabela, destaque, régua, código, equação); clipboard e seleção |
| Nota em leitura | Copiar seleção; entrar em edição quando permitido. Nenhuma mutação do HTML de preview |
| Pasta | Nova nota quando autorizada, compartilhamento preselecionado quando autorizado, gestão de pastas |
| Nota na árvore | Abrir, baixar Markdown autorizado e organização. Nunca mostrar formatação de texto |

Ações do editor manipulam somente o texto-fonte, preservam posição de seleção e deixam rascunho para salvar explicitamente. Ações de colar usam texto simples devido ao modelo Markdown. Ctrl+S e salvamento por versão permanecem. Shift+F10 abre o menu de edição; setas navegam, Escape fecha; clipboard requer permissão do navegador, com fallback pelos atalhos. Submenus não executam ação por hover. Fórmulas, realces, comentários e outros recursos são inseridos como sintaxe; renderização pode não estar disponível no parser existente. Não incluir “Nova base” ou ações inoperantes. Menus e catálogo se adaptam ao espaço e usam tokens semânticos locais. WCAG integral e toque/assistivas ainda não homologados.

## Histórico

Rodapé mostra versão confirmada. Ícone de relógio abre revisões de conteúdo COMMITTED, paginadas e verificadas por SHA-256 na leitura. Propriedade atual do cofre é a fronteira inicial: leitores/editores compartilhados não recebem versões históricas porque acesso atual não prova audiência histórica. Selecionar versão recupera conteúdo como rascunho; o PUT versionado existente grava uma nova revisão, preservando as anteriores. Arquivo, movimento e outras mutações de metadados podem elevar o contador sem novo objeto Markdown; lacunas não significam versões perdidas. Não apresentar histórico de metadados como implementado.

## Limites de portabilidade

256 itens, 4 MiB de conteúdo e ZIP de até 4 MiB, 1 MB por Markdown. Caminhos UTF-8 portáveis, validação de nomes e colisões, tipos/CRC/tamanho/razão/criptografia do ZIP, manifesto se presente, sem `extractTo`. Configurações `.obsidian` são ignoradas, não executadas; anexos e extensões incompatíveis recusam lote antes de criar cofre. Não substituir cofre existente. A escrita usa journal por nota; importação pode ser parcial após uma falha operacional. Exibir contagem confirmada e preservar dados para recuperação, sem retry ou exclusão automática. Exportação atual preserva Markdown ativo e diretórios; não é backup integral.
