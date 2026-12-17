# Meu espaço e workspace — contrato de interação r5

**r37 — precedência:** [perfil e pesquisa](PERFIL_E_PESQUISA_R37.md) substitui a geometria r18 e os atalhos de conta do cabeçalho. Perfil no rodapé, pesquisa com 50% da largura do painel principal no desktop e 100% até 48rem; outros contratos preservados.

**r35 — precedência:** [retomada do workspace](RETOMADA_WORKSPACE_R35.md) substitui reset obrigatório de expansões/abas a cada entrada; primeiro acesso recolhido, sessão local revalidada em acessos seguintes. Demais contratos preservados.

**r33:** [importações e feedback](IMPORTACAO_E_FEEDBACK_R33.md) prevalece sobre fluxos anteriores de importação/avisos. O gerenciador mantém ações independentes durante fila, com abertura de cofre temporariamente restringida.

**Complemento r32:** [contorno Lista/Grade](CONTORNO_LISTA_GRADE_R32.md): borda de controle uniforme, divisor único, raio externo 6 px e ícones inalterados; alvos e foco preservados. Não altera tokens globais.
**Complemento vigente r31:** [barra de endereço de arquivos](BARRA_DE_ENDERECO_R31.md) substitui apenas o comportamento estático do breadcrumb; preserva layout, navegação e proteção de rascunho.

**Decisão de produto (12/12/2026):** as duas jornadas são separadas. A revisão local r5 substitui a tela de seleção r4, não o workspace editorial r3. Referências do mantenedor: capturas de ferramentas de gerenciamento de arquivos (Google Drive) para a entrada autenticada e de edição de Markdown (Obsidian) para o cofre, menus, configurações e ajuda. As referências são padrões de interação; nenhuma marca, ativo, código, serviço comercial ou telemetria de terceiros integra a aplicação. Os controles, tokens e componentes são próprios. Fonte de identidade: [fundação visual](DESIGN_TOKENS.md), [padrões](PADROES_DE_INTERFACE.md). Estado: implementação local parcial, testes de navegador com API simulada; consultar [relatório r5](../DESENVOLVIMENTO/ENTREGA_LOCAL_R5.md).

## 1. Fluxos e fronteiras

```mermaid
flowchart LR
    A[Login] --> B[Meu espaço]
    B --> C[Selecionar cofre]
    C -->|Abrir explicitamente| D[Workspace do cofre]
    D -->|Voltar com confirmação de rascunho| B
    B --> E[Compartilhamento e administração autorizados]
    B --> F[Criar ou importar novo cofre]
    F --> B
```

A raiz autenticada não restaura automaticamente a última nota. O clique simples seleciona; duplo clique, Enter ou ação Abrir entram no cofre. Abrir cofre carrega metadados e árvore autorizados, não força abertura de uma nota. Na árvore, seleção abre a nota na mesma área editorial. Cada retorno ao espaço limpa o contexto de conteúdo e reconsulta acessos; alterações não salvas exigem confirmação. As preferências locais não concedem autorização.

## 2. Meu espaço (gestão de cofres)

| Região | Comportamento acumulado (r5–r37) |
| --- | --- |
| Cabeçalho | Marca Cianita única, filtro de nomes centralizado com 50% da largura do painel (100% até 48rem), botão de navegação estreita |
| Rodapé lateral | Avatar privado ou iniciais, nome e três pontos; menu acima com Configurações, Ajuda e feedback e Sair |
| Navegação | Novo (cofre/pasta/ZIP), Meu espaço, Compartilhados comigo, Recentes, Com estrela, Lixeira, Armazenamento; grupos e administração quando aplicável |
| Conteúdo | Lista compacta com nome, titularidade (Eu/Outra conta), criação quando autorizada e papel; grade alternativa |
| Seleção | Um item por vez, destaque azul derivado do token, barra contextual; tecla Enter abre; limpar seleção não apaga nada |
| Ações rápidas | Abrir, compartilhar, baixar ZIP, renomear, estrela e mais opções conforme capacidade; aparecem em hover, foco ou seleção, menu sempre acessível |
| Ordenação e pesquisa | Nome ou última abertura local; busca desta tela é filtro de nomes, não busca global de conteúdo |
| Mobile | Navegação recolhível, lista reduzida, menu explícito, sem depender exclusivamente de hover |

Criar cofre permanece no catálogo; importar Markdown preserva as restrições da r4. Download usa exportação existente. Renomear usa versão de árvore, não muda UUID ou conteúdo. O menu oferece transferência de titularidade apenas ao proprietário, com reautorização no servidor. Não há exclusão de cofre, drag-and-drop entre cofres, seleção múltipla ou cópia integral com histórico nesta revisão. Na r5 histórica, a lixeira global listava apenas notas e tinha link para lixeira individual. Esse desenho foi substituído pela r11. A operação de restauração usa versão vigente e validação no backend; notas em pastas arquivadas exigem restauração da pasta primeiro.

Favoritos, recentes e lista/grade persistem apenas no navegador, por identificador de conta e origem. Não guardam conteúdo/títulos e não sincronizam dispositivos. Registra visita quando abertura de cofre é concluída. A projeção usa somente cofres atualmente autorizados; IDs obsoletos nunca recriam metadados. Não inventar proprietário de subárvore nem revelar data de criação de cofre cujo acesso é parcial. Perfil usa avatar autorizado desde r8, ou iniciais como fallback; acesso às contas pelo menu r37.

## 3. Workspace (leitura e edição)

A composição r3 é preservada: explorador único compacto, árvore de pastas/notas, abas superiores, área editorial central, controles discretos, largura configurável, modo leitura/origem/dividido e rodapé com versão confirmada. O ícone de casa e seletor no rodapé retornam ao Meu espaço. Não misturar navegação de cofres de nível superior com a hierarquia interna. Temas claro/escuro/sistema e símbolo próprio permanecem. Reaproveitar [menus e histórico r4](SELECAO_DE_COFRES_E_MENUS.md) para formatação, arquivo, referências, conflitos e revisão.

| Contexto | Ações |
| --- | --- |
| Menu do cofre (Meu espaço) | Abrir, compartilhar, baixar, renomear, favorito, organização, lixeira e transferência quando permitido |
| Pasta da árvore | Nova nota quando permitido, compartilhamento de pasta e organização |
| Nota da árvore | Abrir em aba, baixar Markdown, caminho lógico, organização, histórico do titular, renomear e arquivar se editável |
| Mais ações no cabeçalho da nota | Referências, leitura, origem, divisão leitura/origem, organização, download, caminho lógico, histórico, largura e arquivamento conforme capacidade |
| Editor editável | Links, formatação, parágrafo, inserção, clipboard; mantém seleção e rascunho até salvar |
| Leitura ou editor somente leitura | Copiar seleção; editar somente se permitido; sem mutação por menu de formatação |

Divisão atual é origem + leitura da mesma nota, não divisão arbitrária de múltiplos documentos ou abertura de aplicativo desktop. Não apresentar ações falsas de janela nativa, PDF, bases ou mesclagem de arquivos. Os links de gestão usam páginas reais existentes, não simulação do diálogo de serviços externos.

## 4. Configurações e ajuda

Diálogos internos com foco modal e categorias pesquisáveis Sobre, Aparência, Interface, Editor, Arquivos e links e Conta. Tema mantém persistência existente; largura, modo inicial e corretor ortográfico valem para a sessão da página. Conta oferece administração quando autorizada e saída. Ajuda descreve gestos, atalhos e limites reais. Não há loja, plugins, atualizador comercial ou redes sociais. Sem logo duplicado no workspace; marca pode aparecer no diálogo Sobre/Ajuda, login e Meu espaço.

## 5. Armazenamento e cotas

`GET /api/space/usage` calcula contagens e bytes lógicos de objetos Markdown próprios: revisões `committed` (inclusive de notas arquivadas) e notas legadas sem revisão. Usa caminhos derivados do banco e `DurableMarkdown::size`, que recusa links/objetos não regulares e não lê conteúdo. Até 1000 objetos por consulta; retorna total/medidos/indisponíveis, `measurement_complete`, `markdown_bytes`. Se incompleto, exibir limite inferior (≥), nunca zero como total verificado. Exclui órfãos, objetos preparados/abortados, banco, Redis, overhead de filesystem, anexos e cópias de backup; não valida hash nem representa ocupação física real. Compartilhados não entram no consumo do leitor. Titularidade de cofre atribui consumo ao titular atual, não ao editor.

**Cota administrativa em bytes é requisito aceito, ainda pendente.** A interface não apresenta percentual nem limite fictício. Implementar com protocolo de reserva de bytes na mesma transação que cria revisão PREPARED; considerar objetos preservados, pendências e aborto sem remoção, transferências de titularidade, importação/migração, restore e concorrência. Necessita ADR específica, mudança de schema compatível e revisão dos contratos de backup; não impor limite retroativo destrutivo. Não usar lstat isolado como controle de quota. Administrador define cota, mas não recebe leitura de conteúdo. Sem teste real de concorrência PostgreSQL e restore não declarar cota operacional. Veja [relatório](../DESENVOLVIMENTO/ENTREGA_LOCAL_R5.md).

## 6. Aceite e arquivos

Código: [App.vue](../../resources/js/App.vue), [camada CSS](../../resources/css/personal-space.css), [preferências](../../resources/js/features/vaults/space-preferences.ts), [SpaceController](../../app/Http/Controllers/SpaceController.php), [DurableMarkdown](../../app/Services/Notes/DurableMarkdown.php), [testes JS](../../tests/frontend/space-preferences.test.mjs), [Feature](../../tests/Feature/PersonalSpaceTest.php). Validar login e abertura sem nota, seleção, hover/foco, compartilhados/favoritos/recentes, lixeira e revogação, restauração versionada, lista/grade, criação/importação, renomear, configuração e histórico nos temas e viewport 320–1666. Testar autorização real e contagem de bytes com PostgreSQL, não só fixture. As 58 verificações Chromium delimitadas não comprovam build Vite ou backend; novos testes Feature estão adicionados e não executados. Manter gate de produção bloqueado.


## Complemento r6

A composição r5 foi preservada. O [contrato r6](INTERACOES_R6.md) substitui as decisões anteriores sobre abertura de configurações, gestão administrativa, compartilhamento e apresentação de lixeira/armazenamento, além de acrescentar grafo e wikilinks navegáveis.

## Complemento r7 (vigente)

O [contrato r7](INTERACOES_R7.md) substitui o formato de cápsula, a abertura separada de administração e o mapa sobre a nota. Configurações → Contas integra gestão administrativa autorizada; autosave de 5 s e mapa em aba própria.

## Complemento vigente r8

[Interações r8](INTERACOES_R8.md) atualiza grupos, perfis e o editor, mantendo Meu espaço, configurações, lixeira, armazenamento, mapa mental e autosave da r7. Grupos não constituem autorização implícita sobre o conteúdo de um cofre.

## Complemento vigente r11

[Interações r11](INTERACOES_R11.md) prevalece quanto a avisos, lixeira, movimentação e alinhamento. Não há seção de lixeiras individuais na home. A r10 permanece a base de importação mista.

## Título da aba do navegador r17

Por decisão do mantenedor, o título inicial e o das páginas gerais (login, gestão, Meu espaço e seções internas) é exatamente `Cianita`. Somente o workspace de um cofre aberto usa o nome autorizado desse cofre, sem sufixo. Seleção simples, navegação por subpastas, abertura de notas, modos do editor e grafo não alteram o título. Retorno ao espaço, logout e perda observada de acesso restauram `Cianita`. O título é texto no DOM, sem armazenamento adicional. A identificação específica das páginas gerais permanece nos cabeçalhos da interface; a preferência por título único reduz a distinção entre essas abas e não constitui comprovação de WCAG 2.4.2. [Entrega r17](../DESENVOLVIMENTO/ENTREGA_LOCAL_R17.md).

## Alinhamento do cabeçalho r18

**Histórico: substituído pela [r37](PERFIL_E_PESQUISA_R37.md).**

A borda esquerda da pesquisa coincide com a borda externa do painel `.space-main` em todas as seções, inclusive lista/grade. O cabeçalho usa a mesma largura de navegação e margem final do painel. No desktop, a pesquisa ocupa a largura disponível até os controles superiores, cuja extremidade direita coincide com a do painel. Em mobile, a pesquisa usa a largura integral do painel. O inset interno do título e da listagem permanece independente. Esta decisão substitui somente a referência de alinhamento r11. [Entrega r18](../DESENVOLVIMENTO/ENTREGA_LOCAL_R18.md).

## Barra de navegação do cofre r19

Ordem visual e de teclado: Meu espaço (casa), Arquivos (Explorador), Pesquisa, Mapa mental e Alternar biblioteca. A casa fica na extremidade esquerda e a alternância na direita. O trio intermediário é centralizado no espaço entre esses dois controles, dentro do cabeçalho `.library-chrome`, nunca na área editorial ou na largura total da página em desktop. O grid simétrico usa os tokens de espaçamento e mantém SVG de 18 × 18 e alvos existentes (30/44 CSS px). No painel recolhido, somente casa e alternância permanecem visíveis, com largura mínima para ambos; o mapa mental preserva o trio e sua área de conteúdo. Larguras compacta, normal e ampla continuam disponíveis, respeitando o mínimo necessário aos controles. Em mobile, a barra existente ocupa sua linha e mantém a mesma ordem. Ações, nomes acessíveis, foco e proteção de rascunho permanecem. [Entrega r19](../DESENVOLVIMENTO/ENTREGA_LOCAL_R19.md).

### Proteção da nota r20

Na barra superior de ações da nota Markdown própria, lápis cortado (Impedir edição/Liberar edição) e cadeado (Proteger por senha/Desbloquear com senha) antecedem o histórico. SVG local 18 × 18, traço 2, `aria-pressed`, nomes acessíveis, mesmas áreas de interação. Ações indisponíveis com rascunho, conflito ou operação pendente. Edição bloqueada força Leitura; proteção por senha substitui todo o corpo por estado protegido, com ação de desbloqueio para titular. Diálogo nativo solicita senha da conta, informa alcance global e limpa campo ao fechar. [ADR 0019](../DECISOES/0019-protecao-individual-notas.md).

### Menu coletivo de abas r21

Botão de três pontos no extremo direito da barra de abas, fora da região de rolagem horizontal; clique direito na barra abre o mesmo menu. A ação Fechar todas as abas fecha as abas de arquivos do cofre atual e limpa o editor, a prévia, o histórico e as referências da nota, sem reabrir outra nota. Preserva cofre, árvore, pesquisa e aba do mapa mental. Desabilitada sem abas ou durante operações; rascunho não salvo exige a confirmação de descarte existente uma única vez. Cancelar mantém todas as abas e devolve foco ao menu; concluir devolve foco ao editor. Sem requisição ou modificação dos originais. SVG local 18 px e alvos existentes; não acrescentar atalhos conflitantes com navegador.

### Refinamento r22 — navegação e edição interpretada

O grupo inteiro (Meu espaço, Explorador, Pesquisa, Mapa mental, Alternar biblioteca) fica lado a lado e centralizado na barra local, com gap comum. Recolhido: centralizar os controles disponíveis. A seção r19 de extremidades é histórica. Leitura não implica proibição de editar; Markdown autorizado admite edição de trecho/célula, sem converter HTML em fonte. Bloqueios r20 prevalecem. [Contrato r22](EDICAO_E_IMPORTACAO_R22.md).

### Refinamento r23 — rolagem, edição e alinhamento

Substitui a centralização r22: os cinco controles usam o mesmo inset de 8 CSS px da linha de ações inferior, gap de 2 px e alvos existentes. A área do workspace ocupa a altura da janela; a nota e a árvore possuem rolagens independentes, inclusive no layout estreito. Leitura editável sem lápis ou botão de conclusão, com campo sem moldura em fluxo. [Contrato r23](LEITURA_INLINE_R23.md).
