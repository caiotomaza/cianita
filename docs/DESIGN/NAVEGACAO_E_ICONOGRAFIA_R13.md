# Navegação e iconografia — r13

Decisão do mantenedor de 13/12/2026, a partir dos testes da r12: todos os ícones funcionais devem ter o mesmo tamanho e estilo vetorial, pastas devem iniciar recolhidas e quantidade de notas não deve tornar o mapa indisponível. Este contrato substitui a escala por contexto e o limite agregado documentados na r12; mantém as demais decisões editoriais e de Meu espaço.

## Interface

- Todos os ícones funcionais próprios: SVG local, `viewBox="0 0 24 24"`, caixa única de 18 × 18 CSS px na base padrão (`--icon-size: 1.125rem`), traço 2, `currentColor`, proporção `xMidYMid meet`, sem distorção ou preenchimento por contexto. `AppIcon` para Vue; SVG fixo equivalente no Blade e callouts gerados pelo servidor. Geometria de ajuda, engrenagem, atualização, lista/grade, busca, pasta, grafo e recolhimento revisada. Marca SVG, imagens/avatares, gráficos e texto de usuário não são ícones de ação; manter originais e controles nativos do navegador. Não copiar ativos de terceiros ou transformar emojis de conteúdo Markdown em imagens.
- O tamanho foi escolhido como compromisso entre a densidade compacta e a legibilidade: alvo clicável continua independente, com dimensões de controle vigentes, nomes acessíveis e foco. O objetivo WCAG 2.2 AA permanece (incluindo 2.5.8); normas não determinam 18 px. [Padrão de interface](PADROES_DE_INTERFACE.md).
- Ao abrir um cofre, `expandedFolders=[]`: pastas na raiz aparecem fechadas, notas da raiz visíveis. Clicar abre somente a pasta; expandir/recolher geral é ação explícita. Filtro exibe caminho dos resultados sem alterar estado. Atualizar acesso ou mover item no mesmo cofre preserva somente IDs de pastas ativas ainda autorizadas; novas pastas fechadas. Sair/trocar cofre limpa estado. Não persistir estrutura no navegador.

## Mapa mental

- Endpoint existente consulta notas Markdown ativas do cofre integral, sob a mesma ACL serializada e verificação de revisões. Originais binários não são nós Markdown. Removidos tetos agregados de 64 notas e 512 arestas; lotes de 256 registros são mecanismo de leitura, não cota total. Não relaxar limites de análise individual, caminhos, segurança ou disponibilidade física.
- Análise completa permite wikilinks por caminho/basename/alias e backlinks conforme contrato preexistente. Análise incompleta não torna a nota inexistente: mostra nó e aviso `partial`, sem inventar relações, nomes ou aliases. Uma fonte não analisada pode conter alias concorrente: resolução por nome simples fica indisponível, referências por caminhos explícitos podem continuar quando o índice de caminhos é válido. Se caminho inválido impedir índice confiável, somente nós são retornados. Referências individuais continuam conservadoras. Escopo parcial por ACL não entrega mapa; não revelar títulos/contagens privadas. Falha de integridade da fonte não deve ser mascarada.
- Cliente usa forças para até 64 nós e algoritmo de adjacência/espiral para maiores, sem par de forças global quadrático. Ajusta enquadramento e zoom ao tamanho real; títulos inicialmente ocultos acima de 64 apenas para legibilidade, com opção de ativar. Preserva zoom, pan, filtro, nós isolados, interação por clique/teclado e arraste.

## Limitações e aceite

O grafo ainda é snapshot síncrono em memória, sob lock, com JSON e SVG proporcionais ao corpus. Não é garantia de capacidade infinita; falta medir integração, concorrência e recursos no host. O parser continua com limites por fonte, incluindo 64 KiB e 128 links por nota, e a árvore lógica tem limites defensivos próprios. Não alterar originais, journal, backup, migrações ou expurgo. A validação de frontend usa dados sintéticos e não substitui build completo ou endpoint real. [Entrega r13](../DESENVOLVIMENTO/ENTREGA_LOCAL_R13.md) · [contrato HTTP](../ARQUITETURA/CONTRATOS_HTTP_E_EVENTOS.md).

A posição dos controles superiores do cofre segue o [contrato r19](MEU_ESPACO_E_WORKSPACE.md#barra-de-navegação-do-cofre-r19); dimensões SVG r13 preservadas.
