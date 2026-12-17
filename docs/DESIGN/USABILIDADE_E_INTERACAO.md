# Usabilidade e interação

A interface traduz estado real do domínio, não concede permissões. Preservar contexto e texto autorizado em memória conforme regras do editor, com ação explícita antes de descartar. Rótulos PT-BR descrevem ação e consequência; usar termos cofre/nota e não traduzir conteúdo importado. Não sequestrar atalhos do navegador.

| Estado | Comportamento atual e limite |
| --- | --- |
| Vazio | Mensagem de cofre/nota ausente, sem revelar objetos proibidos |
| Ocupado | Carregando… e controles realmente disabled/readonly; evitar indicar salvamento em operação diferente |
| Rascunho | Alterações não salvas prevalece sobre mensagem de sucesso anterior |
| Salvo | Somente após resposta de sucesso da API e atualização da versão; não significa backup ou restore comprovado |
| Leitura | Rótulo Somente leitura e campos readonly; backend continua autorizando |
| 401/419/403/404 | Tratamento existente oculta contexto quando observado, não revelar existência; se rascunho suspenso, informar recuperação indisponível |
| 409 | Mensagem preserva rascunho em memória; comparação e recuperação avançadas permanecem pendentes |
| Desconexão/erro | Não foi possível concluir e orientação de tentativa; nenhum sucesso offline fictício |
| Arquivamento/saída | Confirmação existente quando há descarte/ação destrutiva |

[workspace-ui.ts](../../resources/js/features/workspace/workspace-ui.ts) concentra resolução de status e painéis. Precedência ocupado > erro > rascunho oculto > rascunho alterado > mensagem confirmada. As mensagens HTTP existentes e o código de autorização não mudam. Conflito e revogação exigem ensaios integrados em tarefas de domínio; não usar visibilidade do painel como controle de segurança. O logout não persiste conteúdo no navegador. Futuros diálogos e menus seguem [componentes](COMPONENTES.md).

## Interações locais r5

Consultar [contrato vigente](MEU_ESPACO_E_WORKSPACE.md): seleção de cofre não implica abertura, duplo clique/Enter/Abrir, hover e foco, menu próprio, favoritos/recentes por conta no navegador, lixeira de notas versionada. Configuração e ajuda em modal. Não exibir capacidade/cota fictícia ou aplicar ações de editor em menu de arquivo.
