# Interações r11 — notificações, lixeira única e alinhamento

**Superação parcial r33:** posição de aviso e fluxo de confirmação de cofre atualizados por [DS-IMPORT-33](IMPORTACAO_E_FEEDBACK_R33.md). Aviso superior central de 15 s, Desfazer real, fila independente. A descrição inferior é histórica quanto à posição; lixeira e demais contratos preservados.

**Complemento r31:** [barra de endereço](BARRA_DE_ENDERECO_R31.md) tem aviso localizado de 5 s apenas para destino inválido; prazo de 15 s da home permanece.

**Decisão do mantenedor em 13/12/2026.** Complementa r10; preserva a identidade, o editor e a importação mista. Referências fornecidas: capturas da lixeira da Cianita e do Google Drive. São referências de interação, não ativos a copiar.

- Avisos transitórios na home têm prazo de 15 s e botão SVG X com nome acessível, no canto inferior direito. Um aviso novo invalida o temporizador anterior; navegação encerra avisos. Progresso em andamento não é aviso de resultado e permanece até a operação terminar. Erros de sessão, rascunhos suspensos e estados de formulários mantêm tratamento próprio.
- A lixeira tem uma lista plana por data de exclusão, sem grupos por cofre ou links a lixeiras individuais. Cofre, pasta e arquivo usam identificação e ícone próprios. Cada registro inclui local original autorizado, data, titularidade relativa e tamanho de original quando disponível; tamanho de Markdown não medido aparece como travessão. Paginação por cursor sem teto fixo de itens exibíveis, 100 registros por página. Mudanças concorrentes podem exigir Atualizar.
- Um clique seleciona, clique direito/três pontos/Shift+F10 abre menu Restaurar. A restauração preserva ID do pai e versões; se o pai estiver excluído, restaure a unidade ancestral antes. Uma exclusão de pasta/cofre apresenta a unidade raiz, não duplica seus descendentes. Arquivos excluídos independentemente mantêm o estado próprio. Não sobrescrever nem revelar caminhos não autorizados. Caminho exibido acompanha renomeações do pai, não é histórico imutável de texto.
- Esvaziar lixeira exige confirmação e afeta somente itens de cofres próprios. O botão existe, mas fica desabilitado enquanto o gate de recuperação estiver fechado. O backend também bloqueia a rota. O descarte usa fila pós-commit de objetos conhecidos; referências e journal pendente adiam a operação. Nenhuma promessa de eliminação de backups existentes.
- Mover para… na árvore de notas/pastas usa seleção de destino dentro do mesmo cofre, prévia e confirmação via contrato existente, com verificação de audiência e versão. Não permite mover entre cofres, nem introduz arrastar/soltar. Rascunho deve ser salvo antes de mover.
- Início da busca e conteúdo usa a mesma largura de navegação e inset por tokens. Mobile usa margem 8 px, inset 12 px e border de 1 px. Cabeçalho e lista preservam SVG e geometria existente. Ensaio Chromium em DOM sintético, não homologação visual da aplicação.

[Entrega r11](../DESENVOLVIMENTO/ENTREGA_LOCAL_R11.md) · [Design System](README.md).

**Atualização r18:** a referência histórica de alinhamento com o conteúdo interno foi substituída pela borda externa do painel, conforme [contrato histórico](MEU_ESPACO_E_WORKSPACE.md#alinhamento-do-cabeçalho-r18). A [r37](PERFIL_E_PESQUISA_R37.md) substitui essa geometria; as demais regras permanecem.
