# Estudo comparativo — Obsidian: gestão de conhecimento, fluxos e interface

**Natureza:** pesquisa documental externa, não normativa. **Data da consulta:** 07/12/2026. **Baseline Cianita:** [develop 0d9aaf2](https://github.com/caiotomaza/cianita/commit/0d9aaf247c1768771466603b42be729bbc912907).

## 1. Objetivo, método e limites

Compreender soluções de interação de uma ferramenta madura de conhecimento pessoal e extrair perguntas de projeto úteis para uma aplicação web independente de cofres Markdown e acervos documentais. A comparação não implica derivação, parceria, dependência de software, equivalência de segurança ou obrigação de reproduzir recursos.

Método: leitura de páginas públicas oficiais de ajuda, notas de versão, política de privacidade e termos, seguida de síntese analítica própria. Não houve instalação, execução, engenharia reversa, acesso a código interno, medição de usabilidade com participantes, nem reprodução de screenshots, CSS, ícones ou textos de interface. Não inferir implementação interna de comportamentos observados em documentação. A documentação online pode mudar. A nota de versão de 02/12/2026 descreve alterações em **early access** 1.16.0, inclusive nomenclatura de modos e painéis; não generalizar esses itens como estáveis [S19]. As descrições abaixo se referem ao comportamento documentado, não a uma versão instalada e verificada.

O uso de material público nesta pesquisa é descritivo, com referências e síntese original. Termos oficiais [S20] contêm restrições de uso do software e serviços, inclusive engenharia reversa e desenvolvimento de concorrentes; não instalar/usar a aplicação para esse fim, não extrair ativos, não reutilizar software/documentação protegidos. Esta análise não é parecer jurídico. Se houver necessidade de utilização adicional de materiais ou software, avaliar licença e permissões previamente. A Cianita conserva AGPL-3.0-only.

## 2. Modelo mental e arquitetura da informação

| Aspecto documentado | Interpretação de UX (análise) | Limite da transferência à web |
| --- | --- | --- |
| Cofre é diretório local, com Markdown legível e subdiretórios [S01] | Controle dos dados e organização familiar ao sistema de arquivos | Um cofre Cianita é também fronteira de autorização; caminho lógico não equivale a UUID físico |
| Arquivos e pastas podem ser criados, renomeados e movidos [S02] | Organização hierárquica, descoberta por contexto | Movimentação exige autorização de origem/destino e análise de referências |
| Links internos por Markdown ou wikilink; atualização de referências pode acompanhar renomeação [S05] | Navegação associativa complementa hierarquia | Sugestões, resolução e reescrita só sobre objetos acessíveis; colisão/ambiguidade explicitadas |
| Propriedades de nota em frontmatter [S06] e aliases [S07] | Organização também por dimensões semânticas, sem exigir uma árvore única | Preservar bytes/chaves desconhecidas; índice reconstruível, sem fazer de propriedade uma concessão ACL |
| Cache de metadados e configurações por cofre [S01] | Conteúdo durável separado da projeção de interface | Servidor controla índices; preferência por conta/cofre não é autorização; cache nunca pode ampliar acesso |

A coexistência de estrutura hierárquica, links e metadados reduz dependência de uma classificação perfeita no momento da criação. Para o produto web, a consistência desses três eixos é mais relevante que sua semelhança visual.

## 3. Anatomia do workspace

A ajuda documenta áreas laterais recolhíveis, grupos de abas, área de conteúdo e comandos acessíveis por múltiplos pontos, além de adaptações móveis [S03, S04, S16]. A interpretação abaixo decompõe responsabilidades, sem reproduzir o layout visual proprietário.

| Região | Trabalho que resolve | Custo/riscos |
| --- | --- | --- |
| Navegação primária | Escolher contexto e encontrar itens | Excesso de ícones e níveis; contexto ativo pouco claro |
| Área de conteúdo | Ler, escrever ou consultar um recurso | Competição entre controles, editor e leitura |
| Abas/grupos | Alternar contexto sem reconstruir a tarefa | Proliferação de abas, rascunhos e estado antigo |
| Painel contextual | Consultar propriedades, estrutura e relações do item | Sobrecarga e exposição involuntária de metadados |
| Comandos e atalhos | Acesso rápido a ações recorrentes | Descoberta difícil e conflito com navegador/tecnologia assistiva |
| Estado e preferências | Indicar modo de trabalho e acomodar hábitos | Feedback ambíguo ou preferências incompatíveis com acesso atual |

Hipótese: um layout persistente e previsível reduz navegação repetitiva, desde que a densidade seja progressiva. O usuário iniciante precisa de ações visíveis; o avançado pode utilizar atalhos. Um painel só tem valor quando resolve tarefa concreta.

Na experiência móvel documentada, a navegação e ferramentas se adaptam ao espaço e teclado virtual [S16]. Uma aplicação web deve priorizar foco, retorno de contexto, viewport estreito e alternativas a gestos/drag-and-drop; não simular aplicativo nativo por aparência.

## 4. Editor, leitura e formatação

A referência diferencia a edição da leitura, com apresentação da sintaxe Markdown e edição com formatação parcialmente visual [S04]. Propriedades, links e referências complementam a escrita, enquanto ferramentas de comandos podem reduzir passos [S06, S11].

Análise de jornadas:
- **Capturar:** iniciar nota com título/caminho suficiente, escrever sem configurar tudo, persistir e continuar. Baixa fricção; risco de destino incorreto.
- **Elaborar:** alternar texto-fonte e leitura para conferir significado, títulos, listas, código e links. A apresentação nunca deve ser uma conversão destrutiva do original.
- **Relacionar:** inserir referência a outra nota, resolver título/alias e navegar; tratamento explícito de homônimos, referências pendentes e destinos proibidos.
- **Revisar:** verificar conteúdo, metadados e estrutura, comparar alterações e restaurar se necessário. Em servidor, histórico e controle otimista são imprescindíveis; a aparência de autosave não prova persistência.
- **Reorganizar:** alterar nome/localização, verificar impacto nos vínculos, confirmar e retomar a leitura. No modelo multiusuário, mudanças de audiência precisam de consentimento e validação próprios.

Adoção recomendada: primeiro fonte Markdown + preview sanitizado + conflito HTTP 409 com recuperação; depois avaliar edição híbrida por critérios de roundtrip, cursor, IME, acessibilidade e desempenho. Não prometer WYSIWYG perfeito ou compatibilidade irrestrita de sintaxe.

## 5. Descoberta e navegação

| Capacidade documentada | Valor de interação | Avaliação para a Cianita |
| --- | --- | --- |
| Explorador e operações de pasta [S02] | Reconhecer contexto e arrumar material | Alta aderência RF-09; depende de árvore persistente e ACL |
| Localizador rápido por nome [S10] | Acesso direto sem percorrer árvore | Candidato após busca autorizada; sugestões não revelam conteúdo restrito |
| Pesquisa com termos e operadores [S08] | Refinar conjunto grande | Busca simples antes de linguagem de consultas; não copiar sintaxe completa |
| Backlinks/menções e referências de saída [S09, S12] | Recuperar contexto de relações | Priorizar relações explícitas; menções não vinculadas são evolução |
| Outline, bookmarks e grafo [S13, S14] | Navegar texto longo, guardar atalhos e explorar conexões | Outline derivado do documento; favoritos por conta; grafo opcional e limitado |
| Paleta de comandos e atalhos [S11, S15] | Ação direta para usuários frequentes | Registro próprio de comandos com estado habilitado e escopo; não substituir botões |

As projeções de pesquisa, contagens, autocompletar e grafo são superfícies de segurança: uma lista aparentemente inofensiva pode revelar título, existência ou relação de objeto privado. Nunca carregar grafo ou índice global no cliente para depois filtrar.

## 6. Documentos, anexos e extensões

O catálogo oficial inclui Markdown, formatos visuais estruturados, mídia e PDF [S17]. DOCX/XLSX não constam na lista de formatos nativos consultada; isso não exclui extensões de terceiros. Anexos podem ser copiados para um local configurado e referenciados na nota [S18]. A Cianita tem requisito candidato de acervo documental com leitores PDF, DOCX e XLSX, sem edição Office. Esse é um problema próprio de upload, quarentena, sandbox, filas, autorização e recuperação, não paridade com a ferramenta estudada.

A referência oferece recursos nativos agrupados como plugins, inclusive templates, notas diárias, Canvas e Bases [S13]. A categorização mostra valor de modularidade de interação, não justifica introduzir um runtime de plugins. Canvas/Bases, sincronização, publicação, IA e marketplace não são aceitos automaticamente no escopo. Dados importados são dados inertes: ignorar/excluir de forma explícita configurações executáveis, plugins e scripts conforme matriz de portabilidade, sem destruir a origem.

## 7. Preferências, privacidade e recuperação

A configuração documentada cobre aparência, editor e atalhos [S15, S21]. Para a Cianita, preferências devem ser declarativas, com temas próprios, contraste e escopo por conta. Não importar CSS arbitrário ou temas de terceiros como execução ativa.

A política pública informa que o aplicativo local mantém dados no dispositivo e distingue serviços opcionais de Sync/Publish [S22]. Essa afirmação não se transfere para arquitetura servidor/navegador: a Cianita deve proteger sessão, tráfego, banco, volume, logs e backups. O servidor autorizado processa conteúdo; não afirmar E2EE quando não implementado. A referência distingue recuperação de snapshots e backup em local diferente [S23, S24]. Da mesma forma, revisões de uma nota não equivalem a snapshot íntegro da instância.

## 8. Síntese por decisão

| Padrão de interação | Orientação proposta | Condição |
| --- | --- | --- |
| Arquivos legíveis, hierarquia, referências | Aproveitar princípios gerais e implementar contratos próprios | RF-05/09/11; #3/#5 |
| Editor em modos separados, propriedades | Priorizar fluxo confiável de escrita, leitura e conflito | #3/#4/#6; T03/T08 |
| Navegação, busca e abas | Adotar progressivamente com estado isolado por conta/cofre | RF-03/04/08/12; T01/T02/T08 |
| Preferências, tema e atalhos | Evoluir design system próprio e ações acessíveis | RNF-09; D08 não aprovada |
| Leitores e anexos | Criar jornada própria com processamento seguro | RF-10; D03/D04/D05; T05 |
| Plugins, visualizações avançadas e sync | Diferir; não presumir necessidade nem equivalência | RF-18 e D08; ADR posterior se demandado |

Risco mais importante: copiar a complexidade da interface antes de resolver dados e autorização. Valor principal: reduzir atrito para encontrar, escrever e relacionar conhecimento, mantendo previsível o que foi salvo, o que está autorizado e o que pode ser recuperado. Proposta própria: [UX da Cianita](PROPOSTA_UX_CIANITA.md).

## 9. Fontes consultadas

Consultadas em 07/12/2026; títulos são identificadores de referência, não reprodução de conteúdo. Priorizar links oficiais e revalidar quando necessário.

- S01 — [Armazenamento de dados](https://obsidian.md/help/data-storage).
- S02 — [Explorador de arquivos](https://obsidian.md/help/Plugins/File%2Bexplorer).
- S03 — [Workspace](https://obsidian.md/help/workspace).
- S04 — [Modos de edição e leitura](https://obsidian.md/help/edit-and-read).
- S05 — [Links internos](https://obsidian.md/help/links).
- S06 — [Propriedades](https://obsidian.md/help/properties).
- S07 — [Aliases](https://obsidian.md/help/aliases).
- S08 — [Pesquisa](https://obsidian.md/help/plugins/search).
- S09 — [Backlinks](https://obsidian.md/help/plugins/backlinks).
- S10 — [Localizador rápido](https://obsidian.md/help/plugins/quick-switcher).
- S11 — [Paleta de comandos](https://obsidian.md/help/plugins/command-palette).
- S12 — [Referências de saída](https://obsidian.md/help/Plugins/Outgoing%2Blinks).
- S13 — [Catálogo de plugins nativos](https://obsidian.md/help/plugins).
- S14 — [Grafo](https://obsidian.md/help/Plugins/Graph%2Bview).
- S15 — [Atalhos](https://obsidian.md/help/hotkeys).
- S16 — [Aplicativo móvel](https://obsidian.md/help/mobile).
- S17 — [Formatos aceitos](https://obsidian.md/help/file-formats).
- S18 — [Anexos](https://obsidian.md/help/attachments).
- S19 — [Changelog 1.16.0 Desktop, early access, 02/12/2026](https://obsidian.md/changelog/2026-12-02-desktop-v1.16.0/).
- S20 — [Termos de serviço, revisão de 20/02/2025](https://obsidian.md/terms).
- S21 — [Configurações](https://obsidian.md/help/settings).
- S22 — [Política de privacidade](https://obsidian.md/privacy).
- S23 — [Recuperação de arquivos](https://obsidian.md/help/plugins/file-recovery).
- S24 — [Backup](https://obsidian.md/help/backup).
- S25 — [Painéis laterais](https://obsidian.md/help/sidebar).
- S26 — [Aparência](https://obsidian.md/help/User%2Binterface/Appearance).
- S27 — [Arrastar e soltar](https://obsidian.md/help/drag-and-drop).
- S28 — [Layouts persistentes](https://obsidian.md/help/Plugins/Workspaces).
