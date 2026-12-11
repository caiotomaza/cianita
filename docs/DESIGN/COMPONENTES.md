# Componentes e contratos de interação

Usar HTML semântico, Vue tipado e estilos de [tokens](DESIGN_TOKENS.md). Não criar catálogo vazio. Componente só existe quando há uso real; evitar wrapper que retire atributos nativos, nome acessível ou teclado.

| Controle | Implementado no núcleo | Regra |
| --- | --- | --- |
| [AppButton](../../resources/js/components/AppButton.vue) | Botão nativo, variantes subtle/primary, tipo button/submit, disabled | Atributos e eventos seguem elemento raiz; rótulo visível ou aria-label; não é autorização |
| Campo/seleção | Inputs, textarea e select nativos; CSS comum ao login/workspace | Label visível, estado inválido do login associado à mensagem, foco e disabled/readonly reais |
| [VaultNavigation](../../resources/js/components/VaultNavigation.vue) / [NoteNavigation](../../resources/js/components/NoteNavigation.vue) | Listas autorizadas, seleção, filtro de título local, criação/refresh | Item atual com aria-current, peso e marca visual; nenhuma árvore fictícia |
| [ThemeSelector](../../resources/js/components/ThemeSelector.vue) | Claro/escuro/sistema e aviso de persistência | Preferência não concede acesso |
| Abas atuais | Nav de notas abertas, botão de fechar individual | Navegação de documentos, não widget ARIA tablist sem padrão completo de setas/seleção |
| Painéis | Botão de disclosure com aria-controls e aria-expanded; ajuste por select | Recolher por teclado sem destruir rascunho ou selecionar outra nota |
| Status | Rodapé role=status, texto e tom por estado real | Não anunciar sucesso antes da confirmação; ver [interação](USABILIDADE_E_INTERACAO.md) |

Diálogos de criação/confirmação atuais ainda usam prompt/confirm nativos. Diálogo Vue futuro deve gerenciar nome, foco inicial, Escape, contenção quando modal, retorno de foco e confirmação de ação destrutiva. Menus, árvore de pastas com teclado, abas semânticas complexas e notificações específicas são contratos planejados quando houver jornada real; não usar role=menu/tree/tablist como decoração nem duplicar a biblioteca. Preferir padrões HTML/APG, testando leitores de tela e foco em 19/24. Não montar HTML importado como código executável.

## Grupos e convites (06)

Tela separada do workspace com confirmação de rascunho na saída, formulários/labels, feedback, navegação por teclado, papéis, sucessão explícita e associação. Grupo não implica acesso ao conteúdo: mensagem permanente e somente cofres diretamente autorizados. Jornada real de navegador em validação.

## Organização por pasta (07)

Entrada de workspace protege rascunho; tela separada com caminhos lógicos, notas, formulário rotulado, feedback e prévia de mudança. Titular confirma rename/move e administra arquivo/restauro; leitor/editor direto consulta. Nenhuma promessa de árvore expansível completa ou resolução automática de links. Jornada browser em validação.
