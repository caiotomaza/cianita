---
title: Cianita — Pesquisa e padrões de design para aplicações web
version: '0.3'
status: consolidado para desenvolvimento local; não homologado
updated: 2026-12-15
lang: pt-BR
---

# Cianita — Pesquisa e padrões de design para aplicações web

> **Regra vigente desde a R41.** Siga o [fluxo local](../../LEIA-ME-LOCAL.md) na pasta original e exclusivamente na stack `cianita`. Procedimentos anteriores de cópia, stacks paralelas e empacotamento são históricos. ZIP e hash externo somente sob solicitação explícita.

**Atualização normativa r37:** a regra de cabeçalho/pesquisa e perfil descrita na v0.3 é histórica nesse ponto. Aplica-se o [contrato de perfil e pesquisa r37](PERFIL_E_PESQUISA_R37.md): centralização a 50% do painel, perfil no rodapé e menu de conta. Paleta, tokens, fontes e demais decisões da v0.3 são preservados.

**Identificador:** CIANITA-DS-002 · **Revisão documental:** 0.3 · **Data:** 15/12/2026 · **Estado:** padrão consolidado r26, não homologado; propostas novas explicitamente identificadas.

**Finalidade:** estabelecer uma referência reutilizável de UX, UI, acessibilidade, ergonomia, desempenho, iconografia SVG e engenharia de frontend, suficientemente precisa para orientar pessoas desenvolvedoras e agentes de IA. Os fundamentos podem ser aplicados a outras aplicações web; os valores e fluxos específicos foram adaptados à Cianita.

**Escopo:** aplicações web responsivas, especialmente ferramentas de produtividade, gestão de arquivos, leitura e edição de conteúdo. Nesta revisão, somente a seta de recolhimento altera comportamento operacional; demais padrões são consolidação documental. Público de idades, capacidades, experiência digital, dispositivos e condições de acesso variadas. Não pressupõe que todo usuário seja especialista, jovem, utilize mouse ou tenha visão e coordenação motora típicas.

**Contexto:** a Cianita é um workspace independente, livre e auto-hospedado de cofres Markdown e acervos documentais pessoais ou de pequenos grupos. Preserve Vue 3, TypeScript, Vite e o backend Laravel, a privacidade do conteúdo e AGPL-3.0-only. O design não altera o modelo de autorização, o escopo funcional ou a arquitetura.

**Origem e limites:** revisão da [pesquisa v0.2 original](../PESQUISA/CIANITA_PADROES_DESIGN_WEB_V02_ORIGINAL.md), SHA-256 `1bfa08fbb8d0966bd0b07ed1bc74ddc0f5d4d89dbe65578262016139dfecafa7`, preservada integralmente. Base de software conferida: `Cianita-Local-r25.zip`, SHA-256 `174f0ecb8a209e695082b1ce30003a9276091668f86533c2b4490ebdc71d5f5e`. O r26 consolida regras já aprovadas e corrige a visibilidade do controle de títulos. Não substitui a ERS nem comprova homologação. Referências externas e candidatos da pesquisa continuam identificados como tais; não instalar fontes, bibliotecas ou componentes novos por causa deste documento.

**Leitura obrigatória:** [Design System](README.md), [padrão normativo](PADROES_DE_INTERFACE.md), [tokens](DESIGN_TOKENS.md), [requisitos](../ESCOPO_E_REQUISITOS.md), [AGENTS](../../AGENTS.md) e [entrega r26](../DESENVOLVIMENTO/ENTREGA_LOCAL_R26.md). As notas específicas vigentes e os tokens executáveis são fonte de detalhe; este guia consolida decisões, não cria outra implementação paralela.

## 1. Como interpretar as regras

- **[N] Normativo:** requisito de uma especificação ou norma citada, no nível e no contexto indicados. Deve-se consultar o texto aplicável para interpretar exceções e condições.
- **[L] Legal:** legislação cuja incidência depende do responsável pela instalação, tratamento e disponibilização do serviço. Não equivale a parecer jurídico.
- **[B] Boa prática:** recomendação sustentada por ergonomia, experiência de uso, documentação técnica ou padrão de mercado, sem força legal automática.
- **[P] Padrão de projeto:** obrigatório quando identificado como adotado neste guia ou nos contratos vigentes. Valores expressamente candidatos, exemplos, ferramentas opcionais e hipóteses continuam propostas, não autorização de implementação. **[D] Decisão adotada:** requisito de desenvolvimento, não prova de implementação ou homologação. **[V] Verificado:** evidência delimitada a teste e ambiente. Novas escolhas não aprovadas exigem registro e validação.

A ordem de precedência é legislação aplicável, integridade dos dados > segurança > recuperabilidade > confiabilidade > manutenibilidade > usabilidade > desempenho; decisões explícitas recentes do mantenedor e requisitos aprovados; contratos específicos vigentes e tokens; pesquisa e recomendações. Não reverter comportamento aprovado por causa de exemplo histórico. Uma interface esteticamente agradável não justifica perder dados, esconder erros ou violar autorização. Não aplicar regras visuais mecanicamente a conteúdo de usuário, PDF ou planilha que precisa manter sua estrutura original.

### 1.1. Índice de aplicação

| Seções | Assunto |
|---|---|
| 2–4 | Fontes, referências de mercado, ergonomia e inclusão |
| 5–10 | Tipografia, espaçamento, formas, cores, layout, SVG |
| 11–14 | Movimento, estados, componentes e jornadas |
| 15–17 | Acessibilidade, segurança, engenharia e desempenho |
| 18–20 | Tokens, testes, governança e critérios de aceite |
| 21–22 | Decisões e referências verificáveis |

## 2. Base normativa, legal e metodológica

| Referência | Natureza | Aplicação concreta |
|---|---|---|
| WCAG 2.2, níveis A e AA [R01] | Recomendação W3C | Meta de conformidade integral A+AA para páginas e processos completos; contraste, teclado, foco, reflow, formulários, autenticação. |
| ISO/IEC 40500:2025 [R02] | Norma internacional | Adoção da edição de outubro de 2023 da WCAG 2.2. Não confundir com WCAG 2.0 nem presumir identidade com revisões editoriais posteriores. |
| ABNT NBR 17225:2025 [R03–R04] | Norma brasileira | Requisitos de acessibilidade de conteúdo e aplicações web. Avaliar em matriz própria; WCAG não substitui automaticamente todos os itens brasileiros. |
| Lei nº 13.146/2015, art. 63 [R05] | Legislação brasileira | Acessibilidade de sites mantidos por empresas com sede ou representação comercial no Brasil ou por órgãos governamentais. Não generalizar a incidência a qualquer instalação doméstica. |
| ISO 9241-11:2018 [R06] | Norma de ergonomia | Avaliar a realização de tarefas com efetividade, eficiência e satisfação em contexto de uso. |
| ISO 9241-110:2020 [R07] | Norma de ergonomia | Orientar a interação previsível, compreensível, controlável, adequada à tarefa, tolerante a erros e aprendível. |
| ISO 9241-210:2019 [R08] | Norma de processo | Entender contexto, envolver usuários, definir necessidades, criar soluções e avaliá-las iterativamente. |
| ISO/IEC 25010:2023 [R09] | Modelo de qualidade de produto | Especificar e avaliar capacidade de interação, eficiência, confiabilidade, segurança e demais características relevantes. Não é uma tabela de pixels. |
| ABNT NBR ISO 24495-1:2024 [R10] | Norma brasileira de linguagem simples | Orientar textos que o público encontre, entenda e utilize. |
| WAI-ARIA APG [R11] | Guia de implementação | Padrões de teclado, foco e semântica de widgets. Não é uma norma de conformidade independente nem substitui WCAG. |
| DTCG Format 2025.10 [R12] | Especificação comunitária | Formato de intercâmbio de tokens. Não é Recomendação W3C. Adotar JSON interoperável apenas se necessário. |
| Core Web Vitals [R13] | Referência de desempenho | Medição de carregamento, responsividade e estabilidade visual. |
| OWASP Cheat Sheets [R14–R15] | Práticas de segurança | Conteúdo hostil, XSS, upload e validação de entradas. |

**Método de verificação:** pesquisa documental em fontes públicas oficiais e comparação crítica. Os registros públicos das ISO e referências institucionais da ABNT confirmam identificação/escopo, não a leitura integral de todas as cláusulas. Para auditoria normativa, consultar textos autorizados, edição e emendas vigentes. A meta WCAG AA é política de produto, e não afirmação de certificação. A referência brasileira para apps móveis nativos (NBR 17060) fica fora deste guia web; uma futura aplicação nativa exigirá avaliação específica.

Não há uma norma geral de acessibilidade que prescreva universalmente fontes como Inter, grid de 8 px, raio de 6 px, proporção cromática 60/30/10 ou animações de 150 ms. Esses parâmetros são decisões de design. A finalidade da padronização é permitir consistência e testes, sem transformar preferências estéticas em obrigações legais inexistentes.

## 3. Benchmark de mercado: o que aproveitar e o que evitar

A pesquisa observa comportamentos documentados, não o código interno dos produtos. Não foram medidos pixels, cores ou tempos da interface de produção de Google Drive ou Obsidian nesta sessão.

| Referência | Evidência ou conceito | Aplicação proposta | Não importar automaticamente |
|---|---|---|---|
| Google Drive [R16–R19] | Busca por texto/filtros; lista ou grade; navegação de arquivos por teclado; operações de organização e controle de acesso | Busca destacada, filtros removíveis, modo de lista, ações em lote, breadcrumb, compartilhamento compreensível | Marca Google, hierarquia de papéis idêntica, links públicos, serviços em nuvem, telemetria ou edição Office |
| Obsidian [R20–R23] | Workspace, painéis recolhíveis, grupos de abas, preferências de leitura e ícones Lucide | Árvore lateral, edição e visualização, abas internas, largura de leitura ajustável, painel contextual | Dependência de Electron, plugins Obsidian, código proprietário, gestos obrigatórios ou atalhos que conflitem com o navegador |
| Standard Notes [R42] | Bloqueio contra edição acidental e proteção de acesso | Referência complementar para opções de nota e proteção individual | Criptografia, plano comercial ou permissões de outro produto |
| Material Design 3 [R24] | Layout adaptativo lista-detalhe e painel de apoio | Composição flexível conforme largura, estados claros e ergonomia de toque | Cópia integral da estética mobile ou adoção de bibliotecas Android no frontend web |
| Carbon / IBM [R25–R26] | Hierarquia tipográfica produtiva, escala de espaçamentos | Densidade funcional e consistência dimensional | Transformar o acervo em dashboard corporativo repleto de cartões |
| Fluent 2 / Microsoft [R27] | Vocabulário de formas e raios de borda | Controles discretos, agrupamento e cantos coerentes | Misturar múltiplos kits de UI, gerando dependências e aparências conflitantes |
| Nielsen Norman Group [R28] | Heurísticas de usabilidade | Visibilidade do estado, prevenção de erros, reconhecimento, controle e recuperação | Tratar heurísticas como garantia de sucesso em todos os públicos |

**Direção adotada [D]:** identidade própria. Obsidian é referência principal e integral de notas, edição, visualização, organização do conhecimento e interações do workspace; Google Drive é referência integral da gestão e navegação de arquivos, pastas e cofres; Standard Notes é referência complementar de notas, prevalecendo Obsidian nesse domínio. Buscar máxima fidelidade funcional e de interação dentro do escopo aprovado, sem copiar código, CSS, marcas ou ativos protegidos. Material, Carbon, Fluent e heurísticas são fundamentos auxiliares, não novas referências de produto que possam sobrescrever as três principais.

### 3.1. Prioridade das referências por área

| Área | Referência principal |
|---|---|
| Busca, arquivos e ações de organização | Google Drive |
| Abas, editor, leitura e organização do workspace | Obsidian |
| Funcionalidades de notas e proteção individual, complementar | Standard Notes (Obsidian prevalece) |
| Adaptação entre lista e detalhe | Material Design |
| Escalas, densidade e formas | Carbon e Fluent |
| Acessibilidade e comportamento | WCAG, ABNT e APG |

O Google Drive documenta papéis que não correspondem necessariamente aos da Cianita. A interface deve explicar capacidades reais retornadas pelo servidor, jamais criar um papel ou permissão para imitar a referência. Da mesma forma, atalhos de aplicativos desktop devem ser adaptados à web: `Ctrl+T` e `Ctrl+W`, por exemplo, têm significado próprio no navegador.

## 4. Princípios de ergonomia e inclusão (DS-01)

### 4.1. Hierarquia e percepção

| Conceito | Aplicação | Antipadrão |
|---|---|---|
| Proximidade | Agrupar rótulo, campo e ajuda; separar conjuntos independentes | Mesma distância entre tudo |
| Similaridade | A mesma função usa aparência e nomenclatura semelhantes | Mesmo desenho para ações de efeitos diferentes |
| Região comum | Agrupar informações relacionadas com superfícies ou cabeçalhos | Contornar todos os textos com caixas |
| Figura e fundo | Destacar conteúdo ativo com contraste e espaço | Fundo decorativo que compete com texto |
| Continuidade | Alinhar elementos ao grid e ao fluxo de leitura | Múltiplos alinhamentos arbitrários |
| Reconhecimento | Rótulos claros, caminhos visíveis, histórico quando disponível | Exigir memorização de ícones e atalhos |
| Divulgação progressiva | Mostrar primeiro ações essenciais; avançadas em menu identificado | Esconder até a ação mais comum atrás de menus |

As chamadas leis de Fitts e Hick-Hyman são modelos úteis para orientar alvos e organização de escolhas, não fórmulas universais que definam o tamanho correto de cada botão. Reduzir distância e aumentar área clicável ajuda a interação; reduzir opções irrelevantes ajuda a compreensão. Não cortar funcionalidades essenciais para satisfazer um número arbitrário de itens de menu.

### 4.2. Design para diferentes idades e capacidades

[B/P] Projetar para visão reduzida, daltonismo, dificuldade motora, dislexia, tremores, memória de trabalho limitada, pouca familiaridade digital, usuários avançados e limitações situacionais (luz solar, tela pequena, uso com uma mão, equipamento antigo). Não criar uma interface infantilizada ou segregada por idade. W3C relaciona muitas necessidades de usuários mais velhos às práticas existentes de acessibilidade [R29].

- Oferecer tamanho de leitura ajustável, densidade confortável e tema conforme preferência.
- Nunca exigir precisão milimétrica, arraste, duplo clique, gesto multitoque ou conhecimento de atalho para concluir uma tarefa.
- Manter rótulos junto a ações importantes; evitar abreviações desconhecidas e jargões sem explicação.
- Preservar o lugar do usuário depois de salvar, voltar, filtrar ou fechar um diálogo; evitar mudanças de foco inesperadas.
- Não impor limite de tempo para ler ou responder a uma tarefa comum; sessões de segurança precisam respeitar requisitos de acessibilidade e proteger o trabalho.
- Não substituir rótulos por cores, emojis ou pictogramas ambíguos.
- Testar com pessoas de perfis diferentes, inclusive usuários de tecnologia assistiva. Não presumir que todo idoso prefira fonte específica ou que todo jovem conheça gestos ocultos.

## 5. Tipografia e legibilidade (DS-02)

### 5.1. Comparação de famílias e desempenho

| Família | Uso adequado | Trade-off |
|---|---|---|
| `system-ui` | Interface de menor custo de carregamento | Sem download próprio, mas aparência e métricas diferentes por SO |
| Inter Variable | Interface, menus e texto de notas | Consistência visual entre plataformas; exige arquivo local e validação de peso/cobertura |
| Roboto | Alternativa neutra, familiar em produtos Google | Não presumir que a fonte do Drive seja sempre Roboto; medir métricas e bytes |
| Noto Sans | Alternativa para repertórios Unicode amplos | Distribuições extensas podem demandar subsets e mais recursos |
| IBM Plex Sans | Interface técnica, densidade de informação | Identidade tipográfica distinta; não adicionar junto à Inter sem finalidade |
| Source Sans 3 | Leitura e documentação | Avaliar densidade, cobertura e legibilidade em controles |
| JetBrains Mono | Código, caminhos e comandos | Monoespaçada; ocupa mais largura. Evitar no texto corrido por padrão |
| `ui-monospace` | Código sem transferência adicional | Métricas e aparência variam entre plataformas |

**Decisão adotada [D]:** manter `system-ui, sans-serif` e `ui-monospace, SFMono-Regular, Consolas, monospace` de `tokens.css`. Inter Variable e JetBrains Mono são candidatos futuros, não fontes instaladas ou autorizadas para substituição. A configuração vigente já usa somente fontes do sistema. Não existe uma fonte universalmente mais rápida: `system-ui` elimina a requisição do arquivo web; entre fontes distribuídas, a menor transferência e o menor custo dependem dos glifos, pesos, compressão, cache e navegador. Sem benchmark real, não ranquear em milissegundos.

### 5.2. Regras de entrega de fontes

[B/P] Hospedar na própria instância, com formato WOFF2 e licença preservada [R30–R32]. Uma família principal; fonte monoespaçada sob demanda, se efetivamente utilizada. Preferir variável quando vários pesos forem necessários, mas comparar tamanho com arquivos estáticos de poucos pesos. Evitar CDN, `@import` remoto, fonte de ícones, pesos 100–300 no corpo de texto e excesso de famílias. Validar `á à â ã é ê í ó ô õ ú ü ç Á Ç`, números, símbolos matemáticos usuais, código, caracteres não latinos e emoji como conteúdo legítimo do usuário. Nunca truncar ou remover caracteres de notas para adaptar o subset.

Usar `font-display: swap` como ponto de partida, avaliar `optional` se a troca tardia for prejudicial. Medir FOUT/FOIT e CLS; ajustar métricas de fallback somente após medir (`size-adjust`, `ascent-override`, `descent-override`, `line-gap-override`). Preload de uma fonte crítica apenas se o waterfall justificar, com `as="font"`, `type="font/woff2"` e `crossorigin` compatível. Não pré-carregar todos os pesos e scripts. Usar itálico verdadeiro quando necessário; não declarar um arquivo normal como itálico. Confirmar licença da versão real e manter avisos OFL quando aplicável.

```css
/* Tokens vigentes: não introduzir fontes novas. */
:root {
  --font-ui: system-ui, sans-serif;
  --font-code: ui-monospace, 'SFMono-Regular', Consolas, monospace;
}
```

Os requisitos de WOFF2, preload e licença da seção 5.2 aplicam-se apenas se fontes distribuídas forem aprovadas no futuro. Não importar a família candidata nem arquivos da referência.

### 5.3. Escala tipográfica [D]

Valores nominais em CSS px na base de 16 px; preservar `rem` e altura de linha sem unidade. Valores de referência conferidos no CSS da r25, não medidas universais.

| Papel | Tamanho/altura nominal |
|---|---:|
| Interface | 14/20 |
| Metadados gerais (`--type-small`) | 13 px |
| Texto de nota | 16/26 |
| Código em bloco renderizado | 14/22,4 |
| H1–H6 gerais | 32/40; 24/32; 20/28; 18/24; 16/24; 14/20 |
| Título e H1 editorial | 24/32 |
| H2/H3 editoriais | 20/28 e 18/25,2 |
| H4/H5 editoriais | 16/24 |
| H6 editorial | 14/20 |

Hierarquia semântica independente do tamanho. Escala de pesos conforme os componentes existentes. Modo confortável de 16 px para a interface geral é candidato, não alteração aprovada nesta revisão. Preservar opções de leitura vigentes, zoom e reflow; não impor fonte ao original documental.

### 5.4. Texto corrido e código

- Largura de leitura padrão `81ch` (r24); opções Compacta `60ch` e Ampla `88ch`, limitadas ao espaço disponível. Largura livre é candidata, não alteração desta revisão. `ch` mede aproximadamente a largura do zero, não conta caracteres reais. Referência prática: cerca de 60–80 caracteres por linha, sujeita à fonte e idioma.
- Alinhamento à esquerda em PT-BR; evitar justificação em textos de leitura extensa. Parágrafos com margem final de `1rem`, cabeçalhos com espaço antes maior que depois.
- Respeitar ampliação, espaçamento personalizado, quebra de palavras longas em UI (`overflow-wrap: anywhere` quando adequado) e preservação dos bytes de Markdown.
- Código com fonte mono e botão de copiar acessível no canto superior direito. Quebra visual obrigatória, sem scroll horizontal ou vertical interno; altura acompanha conteúdo. `break-spaces` (fallback `pre-wrap`) e quebra de palavras longas. Cópia literal e edição preservam espaços, tabulações, cercas e quebras lógicas. Numeração e preferências de ligaduras são candidatas. Ver [r24](LEITURA_EDITORIAL_R24.md) e [r25](LEITURA_CONTEXTUAL_R25.md).
- Datas e tamanhos formatados com `Intl.DateTimeFormat` e `Intl.NumberFormat` em `pt-BR`; armazenar valores sem formatação de apresentação. Números em tabelas podem usar `font-variant-numeric: tabular-nums` se suportado.

## 6. Espaçamento e alinhamento (DS-03)

[B/P] A escala de 4 unidades nominais (0,25rem) é adequada ao workspace denso. A base de 8 também é comum, mas a de 4 permite ajustes menores sem criar dezenas de exceções. Carbon utiliza uma escala sistemática [R25]. Adotar os mesmos tokens para `gap`, padding e margens quando semanticamente equivalentes. Não criar novos valores para cada componente.

| Valor nominal | Token vigente | Aplicação |
|---:|---|---|
| 0 | valor zero, sem token novo | Ausência de espaço |
| 2 | `--space-2` | Ajuste óptico/gap compacto aprovado |
| 4 | `--space-4` | Base do grid |
| 8 | `--space-8` | Ícone/rótulo e inset das barras do cofre |
| 12 | `--space-12` | Padding compacto |
| 16 | `--space-16` | Padding padrão |
| 20 | `--space-20` | Bloco de conteúdo |
| 24 | `--space-24` | Separação de seções |
| 32 | `--space-32` | Grupos independentes |
| 40 | `--space-40` | Margem de leitura |
| 48 | `--space-48` | Layout espaçoso |
| 64 | `--space-64` | Separação excepcional |
| 80 | `--space-80` | Área ampla |

[D] Não renomear os tokens existentes para o esquema de índices da v0.2. O sufixo expressa CSS px nominais, os valores são rem.

Preferir padding interno de 12–16 em componentes e 16–24 nas regiões principais. Elementos relacionados ficam mais próximos do que grupos independentes. Borda de 1 CSS px e correções ópticas de SVG não precisam ser múltiplos de quatro. Não reduzir o alvo de toque para encaixá-lo no grid. Usar propriedades lógicas (`padding-inline`, `margin-block`) e `box-sizing: border-box`. Evitar posicionamento absoluto como mecanismo de layout principal.

## 7. Formas, bordas, sombras e elevação (DS-04)

| Token | Raio nominal | Aplicação |
|---|---:|---|
| zero (sem token) | 0 | Painéis estruturais, separadores |
| `--radius-2` | 2 px | Indicador pequeno |
| `--radius-4` | 4 px | Item de árvore, seleção, abas compactas |
| `--radius-6` | 6 px | Campos, botões, tooltip |
| `--radius-8` | 8 px | Menu, popover, cartão funcional, toast |
| `--radius-12` | 12 px | Diálogo e superfície de destaque |
| forma circular específica (sem token global) | quando necessário | Chip ou forma circular quando a função justificar |

Referência de mercado: formas com vocabulário limitado no Fluent 2 [R27]. Os valores acima são escolhas locais, não prescrições normativas. Usar os raios já adotados por componente (4–8 px para controles, 12 px para diálogos quando aplicável). Não impor 6 px a todos os controles nem reintroduzir cartões. Avatares circulares se quadrados. Não criar cartão para cada linha da lista de arquivos.

| Camada | Elevação proposta |
|---|---|
| Workspace e conteúdo | Sem sombra |
| Cartão elevado | `0 1px 2px rgb(0 0 0 / 8%)` |
| Menu e popover | `0 4px 12px rgb(0 0 0 / 12%)` |
| Diálogo | `0 12px 32px rgb(0 0 0 / 18%)` |

Usar superfície, contorno e posição para reforçar a hierarquia; no escuro, sombras não bastam. Não usar glassmorphism, blur generalizado, gradiente decorativo, sombras pesadas ou múltiplas animações como padrão. Definir camadas de z-index por papel (conteúdo, sticky, popover, overlay); considerar o top layer nativo de `dialog`. Não resolver sobreposição elevando números aleatoriamente. Validar que regiões fixas não ocultem foco e conteúdo sob zoom.

## 8. Cores, temas e contraste (DS-05)

### 8.1. Paleta vigente [D]

Fonte executável: [tokens.css](../../resources/css/tokens.css), [Design tokens](DESIGN_TOKENS.md). Neutros da r3 e acento azul próprio. Não substituir pelas cores candidatas da v0.2.

| Papel CSS | Claro | Escuro |
|---|---|---|
| `--bg` | `#FFFFFF` | `#1C1C1C` |
| `--input` | `#FFFFFF` | `#1C1C1C` |
| `--panel` | `#F5F5F5` | `#252525` |
| `--panel-alt` | `#EEEEEE` | `#292929` |
| `--active` | `#E6E7EA` | `#353535` |
| `--text` | `#20242D` | `#E7E7E7` |
| `--active-text` | `#20242D` | `#E7E7E7` |
| `--muted` | `#515B66` | `#B2B5BC` |
| `--accent` | `#3857A8` | `#A5B9FF` |
| `--primary` | `#3857A8` | `#A5B9FF` |
| `--primary-hover` | `#294587` | `#B9C8FF` |
| `--primary-text` | `#FFFFFF` | `#1C1C1C` |
| `--success` | `#176B46` | `#75D4A5` |
| `--warning` | `#805400` | `#F4C56D` |
| `--error` | `#B42332` | `#FF9A9F` |
| `--border` | `#667085` | `#8993A4` |
| `--divider` | `#DEDEDE` | `#383838` |
| `--focus` | `#3857A8` | `#A5B9FF` |

A seleção usa também marcador/contorno/semântica. Não usar cor como única indicação.

### 8.2. Critérios e cálculo

[N] A WCAG 2.2 exige contraste de pelo menos 4,5:1 para texto normal e 3:1 para texto grande (18 pt regular ou 14 pt negrito, aproximadamente 24 ou 18,67 CSS px). Elementos visuais necessários para identificar controles, seus estados e gráficos relevantes geralmente precisam de 3:1 em relação às cores adjacentes (considerar as exceções do critério 1.4.11). Texto desabilitado de controle inativo e decoração possuem exceções; isso não autoriza tornar mensagens importantes ilegíveis. AAA é referência adicional, não obrigação global AA. [R01]

A fórmula WCAG utiliza luminância relativa sRGB: `(Lmais_clara + 0,05) / (Lmais_escura + 0,05)`. Converter canais de 0–255 para 0–1; linearizar cada canal com `c/12.92` quando `c <= 0.04045`, caso contrário `((c+0.055)/1.055)^2.4`; ponderar R=0,2126, G=0,7152, B=0,0722. Não arredondar antes de comparar com o limiar. Para transparências, considerar a cor efetivamente composta.

Valores recalculados sobre os tokens da r25, não a paleta candidata da v0.2. Menor razão em fundo, painel e seleção quando aplicável. Não comprova todos os estados de interface.

| Par | Claro | Escuro | Limiar / avaliação |
|---|---:|---:|---|
| Texto principal | 12.56:1 | 9.92:1 | 4.5:1 — atinge nos dois pares mínimos |
| Texto secundário | 5.59:1 | 5.97:1 | 4.5:1 — atinge nos dois pares mínimos |
| Destaque | 5.48:1 | 6.42:1 | 4.5:1 — atinge nos dois pares mínimos |
| Texto sobre primário | 6.78:1 | 8.91:1 | 4.5:1 — atinge nos dois pares mínimos |
| Sucesso | 5.26:1 | 6.84:1 | 4.5:1 — atinge nos dois pares mínimos |
| Aviso | 5.33:1 | 7.62:1 | 4.5:1 — atinge nos dois pares mínimos |
| Erro | 5.26:1 | 6.06:1 | 4.5:1 — atinge nos dois pares mínimos |
| Borda de controle | 4.02:1 | 3.96:1 | 3:1 — atinge nos dois pares mínimos |
| Foco | 5.48:1 | 6.42:1 | 3:1 — atinge nos dois pares mínimos |
| Borda decorativa | 1.09:1 | 1.05:1 | 3:1 — não usar sozinho para indicação essencial |
| Seleção/fundo | 1.24:1 | 1.39:1 | 3:1 — não usar sozinho para indicação essencial |

A seleção não depende de duas superfícies muito parecidas: combinar fundo, marcador/contorno de contraste suficiente, estado semântico e, quando aplicável, marca de seleção. Borda sutil é decorativa, não pode ser a única indicação necessária de um campo. Usar borda de controle quando a identificação do limite depender dela. Estados hover, active, focus, selected, invalid e disabled precisam de avaliação individual; a tabela numérica não prova acessibilidade dos componentes.

### 8.3. Tema e preferências

[P] Claro, escuro e sistema. Implementar tema do sistema por `prefers-color-scheme`, com substituição explícita do usuário e `color-scheme` adequado a controles nativos. Observar mudanças do SO enquanto a opção sistema estiver ativa. Evitar flash de tema com resolução inicial compatível com CSP, antes da primeira pintura quando possível. Não animar toda a página durante a troca. Persistência por conta conforme contrato aprovado; preferência local não sensível pode ajudar na renderização inicial, mas deve ser reconciliada no login sem misturar contas. Testar `forced-colors: active` [R33], foco, bordas e ícones; evitar `forced-color-adjust: none` indiscriminado. Tema escuro não é automaticamente mais acessível nem reduz fadiga em qualquer ambiente.

## 9. Layout adaptativo e responsividade (DS-06)

### 9.1. Arquitetura da informação [D]

Manter duas experiências distintas: Login → Meu espaço (gestor de cofres) → workspace de um cofre → Meu espaço. Não fundir o gerenciador com o editor. No Meu espaço: cabeçalho com marca e pesquisa centralizada sobre o painel principal (50% da largura, 100% até 48rem); navegação lateral, perfil de conta no rodapé com menu de Configurações, Ajuda e feedback e Sair, lista/grade, conforme r37. No cofre: um explorador lateral, duas barras alinhadas à esquerda, abas, breadcrumb, ações da nota, documento centralizado e status. Não adicionar painel contextual permanente vazio. Em telas estreitas adaptar as regiões sem cortar controles, preservar rascunhos e oferecer navegação por botão e teclado. Ver [contrato de workspace](MEU_ESPACO_E_WORKSPACE.md), [r23](LEITURA_INLINE_R23.md) e [r24](LEITURA_EDITORIAL_R24.md).

### 9.2. Breakpoints iniciais

| Largura de viewport CSS | Composição |
|---|---|
| 320–479 | Um painel, navegação em drawer ou página |
| 480–767 | Um painel com mais espaço de leitura |
| 768–1023 | Lista ou detalhe, segundo painel opcional se couber |
| 1024–1279 | Explorador e conteúdo; contexto sob demanda |
| 1280–1535 | Dois painéis por padrão; terceiro se a largura útil permitir |
| 1536+ | Workspace amplo; largura de texto permanece controlada |

[B] Os intervalos da tabela são candidatos de pesquisa, não breakpoints aprovados. Preservar media queries reais, inclusive 56rem para layout estreito e alvos; não trocar a composição por esta tabela. São pontos de partida, não categorias de aparelho. Determinar quando mudar a composição a partir da largura mínima dos componentes. Um monitor de 1920 px com zoom e janela dividida pode ter pouco espaço CSS. Usar media queries para o shell e container queries para componentes [R34], com fallback funcional em navegadores suportados. Não determinar a UI pelo user-agent ou apenas por `pointer: coarse`; telas híbridas podem usar toque e mouse simultaneamente.

### 9.3. Dimensões do shell [D]

| Região | Padrão vigente |
|---|---|
| Faixa superior do workspace desktop | 36 CSS px nominais |
| Explorador | 260 px padrão; 192/320 px compacto/amplo, sujeito ao mínimo dos controles |
| Editor | Fluido, 60/81/88ch, sem scroll externo |
| Barra de status | 24 px nominal |
| Barra de ferramentas | inset 8 px; gap 2 px; ambas alinhadas à esquerda |

Respeitar CSS e preferências atuais, alvos por toque e reflow. Nota e explorador são as regiões independentes de scroll; abas, tabelas e leitores bidimensionais têm tratamento local. Código não tem scroll interno. Não bloquear zoom, não inferir tamanho CSS do aparelho físico. A pesquisa ocupa 50% da largura externa do painel Meu espaço, centralizada no seu eixo (100% até 48rem), conforme r37. O título da aba é `Cianita` nas telas gerais e nome do cofre aberto no workspace, não nome da nota. Ver [layout](LAYOUT_E_RESPONSIVIDADE.md).

## 10. Iconografia: 100% SVG na interface (DS-07)

### 10.1. Escolha técnica

[P] Todo ícone de ação, navegação, arquivo e estado fornecido pelo produto deve ser SVG. Isso não obriga converter fotografias, PDF, anexos, emoji de notas ou conteúdo original em SVG. Logotipo próprio vetorial quando houver; favicons raster podem existir apenas como fallback técnico, não como biblioteca de ícones da interface.

SVG preserva geometria vetorial ao redimensionar, aceita cor via CSS e dispensa fontes de ícones. Não é automaticamente mais rápido que PNG/WebP em todos os casos: complexidade de paths, filtros, quantidade de elementos DOM e estratégia de carregamento afetam custo. Vetores complexos podem pesar mais do que uma imagem raster pequena; para ícones simples, a escalabilidade e o controle semântico justificam a opção.

| Abordagem | Vantagem | Limitação | Decisão |
|---|---|---|---|
| SVG inline como componente Vue | Cor, tamanho e estado controlados por tokens | Muitos elementos repetidos podem aumentar DOM | Preferencial |
| Sprite SVG local + `use` | Reutilização de formas em listas grandes | IDs, cache, acessibilidade e estilo exigem cuidado | Avaliar se medição justificar |
| SVG local em `img` | Cache e simplicidade para símbolos estáticos | Não herda `currentColor` do elemento pai como inline | Permitido para ícones estáticos confiáveis com `alt` adequado |
| CSS mask com SVG local | Monocromático tematizável | Sem semântica própria; testar alto contraste | Exceção para decoração |
| Fonte de ícones, emoji ou raster para ação | Implementação possível | Fallback imprevisível, semântica e escalabilidade menos controláveis | Não usar |

**Decisão vigente:** `AppIcon.vue` e SVG locais próprios; não instalar outra biblioteca. **Biblioteca candidata:** Lucide, pela linguagem linear e integração Vue, também presente nas referências de documentação do Obsidian [R23, R35–R36]. A licença oficial atual contém ISC e avisos derivados de Feather; preservar todos os avisos aplicáveis do pacote real. Alternativas possíveis: Material Symbols distribuídos em SVG ou ícones próprios; não misturar conjuntos por preferência pessoal. Confirmar cobertura, licença, pacote Vue da versão adotada, árvore de dependências e impacto de build antes de adicionar. A documentação atual de Lucide indica mudança de major; não presumir nome do pacote instalado nem migrar automaticamente.

### 10.2. Contrato visual

| Propriedade | Regra vigente |
|---|---|
| `viewBox` | `0 0 24 24` para o conjunto padrão, preservar a geometria original quando necessário |
| Tamanho | `--icon-size: 1.125rem` (18 × 18 CSS px na base de 16), único para todos os ícones funcionais |
| Traço | 2 unidades no viewBox 24; sem variantes por seção ou estado |
| Cor | `currentColor`; preenchimento `none` em ícones lineares |
| Terminações | `round` no conjunto linear escolhido |
| Proporção | 1:1 na caixa padrão, sem distorção |
| Espaço | 8 px entre ícone e rótulo, conforme token |
| Acessibilidade | Nome no controle; ícone redundante escondido da árvore acessível |

`viewBox` define o sistema de coordenadas, não o alvo clicável [R37]. O tamanho do SVG é independente do botão. O ícone único de 18 px pode estar dentro de um botão de 44 px; não confundir escala do glifo com alvo. Marca, avatar, imagens importadas e grafo não são ícones funcionais. Não forçar `vector-effect: non-scaling-stroke` globalmente: ele altera a relação entre traço e escala; usar apenas quando houver justificativa. Validar cortes, alinhamento óptico, legibilidade em telas de densidade diferente e zoom. Evitar paths com pontos desnecessários, filtros e animação de dezenas de ícones.

### 10.3. Vocabulário semântico

| Intenção | Símbolo sugerido | Rótulo |
|---|---|---|
| Busca | lupa | Buscar |
| Pasta | pasta aberta/fechada | Nome da pasta |
| Nota | folha de texto | Nome da nota |
| PDF / DOCX / XLSX | arquivo com variante adequada | Tipo textual + nome |
| Adicionar | mais | Nova nota / Nova pasta |
| Renomear | lápis | Renomear |
| Mover | pasta/seta | Mover para… |
| Baixar / enviar | seta com direção inequívoca | Baixar / Enviar arquivo |
| Compartilhar | pessoas ou compartilhamento | Gerenciar acesso |
| Excluir (reversível) | lixeira | Excluir |
| Excluir definitivamente | lixeira | Excluir definitivamente |
| Configurar | engrenagem | Configurações |
| Mais opções | reticências | Mais ações de [item] |
| Expandir / recolher | chevron | Expandir / Recolher |
| Sucesso / aviso / erro | marca / triângulo / círculo | Estado textual explícito |

A mesma intenção usa o mesmo ícone e verbo em toda a aplicação. Não usar cadeado para prometer criptografia ponta a ponta. Não confundir Excluir (envia à lixeira), Restaurar e Excluir definitivamente. Não expor “Arquivar” como sinônimo de Excluir no fluxo de gestão. Ações principais recebem texto visível; botões exclusivamente icônicos são aceitáveis para controles familiares, secundários ou em barras compactas, com nome acessível e tooltip de apoio.

### 10.4. Exemplo de implementação acessível

```html
<button type="button" class="icon-button" aria-label="Buscar no cofre">
  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
       width="18" height="18" fill="none" stroke="currentColor"
       stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
       aria-hidden="true" focusable="false">
    <circle cx="10.5" cy="10.5" r="6.5" />
    <path d="m16 16 5 5" />
  </svg>
</button>
<button type="button">
  <!-- Ícone decorativo mais rótulo visível; sem nome duplicado. -->
  <span aria-hidden="true"><!-- SVG confiável --></span>
  Nova nota
</button>
```

```css
.icon-button {
  display: inline-grid;
  place-items: center;
  min-inline-size: var(--control-size);
  min-block-size: var(--control-size);
  color: var(--text-primary);
  background: transparent;
  border: 1px solid transparent;
  border-radius: var(--radius-6);
}
.icon-button svg { inline-size: var(--icon-size); block-size: var(--icon-size); flex: none; }
@media (any-pointer: coarse) {
  .icon-button { min-inline-size: var(--action-height); min-block-size: var(--action-height); }
}
```

Quando houver `aria-label`, fazê-lo conter o texto visível, se existir, para compatibilidade com comando de voz. Estado de alternância com `aria-pressed`, expansão com `aria-expanded` e indicação de controle da região quando pertinente. Ícones informativos isolados precisam de equivalente textual; se SVG for a imagem semântica, usar `<img alt="...">` ou SVG com nome e `role="img"`, testado. Não focar paths individualmente. `title` não é substituto suficiente de rótulo acessível do botão.

### 10.5. Segurança e desempenho de SVG

[P] SVG da aplicação vem apenas de componentes/assets locais revisados. Importar seletivamente, sem `import *` ou registro global de todo catálogo. Se houver um `UiIcon` central, aceitar apenas nomes permitidos por tipo/registro estático, nunca URL ou markup arbitrário. Medir bundle e DOM em listas extensas antes de decidir por sprite. SVG não confiável é documento potencialmente ativo: não inserir via `v-html`, `innerHTML`, `object`, `embed` ou iframe de mesma origem. Não carregar referências externas, scripts, eventos inline ou `foreignObject` em ícones da UI. Otimização de SVG não equivale a sanitização. SVG de usuário ativo não é autorizado para renderização inline; armazenamento privado de originais não implica permissão de execução. o requisito de iconografia não flexibiliza essa restrição. Se futuro suporte a SVG de usuário for aprovado, exigir pipeline separado, isolamento e testes de XSS, limites e referências externas. [R14–R15, R38]

## 11. Movimento, animações e feedback (DS-08)

[P] Movimento tem função informativa: indicar interação, revelar mudança de contexto ou preservar continuidade. A interface não pode esperar o término de uma animação para aceitar uma ação quando isso for desnecessário. Não animar digitação, rolagem, foco ou troca de aba por decoração.

| Interação | Duração inicial | Técnica |
|---|---:|---|
| Hover e pressão | 100 ms | Cor, contorno, fundo |
| Seleção e estado | 100–150 ms | Cor e opacidade |
| Menu / popover | 150 ms | Opacidade e deslocamento pequeno |
| Painel lateral | 150–200 ms | Transição discreta, sem bloquear navegação |
| Diálogo | 200 ms | Opacidade e pequeno deslocamento |
| Mudança estrutural excepcional | 250 ms | Preservar relação espacial |
| Movimento reduzido | 0 ms para movimento não essencial | Mudança imediata e feedback textual |

Valores de 200 ms e técnicas adicionais são candidatos, não mudança autorizada; tokens vigentes rápida/normal/lenta 100/150/250 ms. Valores não são obrigações de WCAG nem tempos de resposta de rede. Use `ease-out` para entrada, `ease-in` para saída, `ease-in-out` quando ambas as fases importam. Preferir `transform` e `opacity` em animações quando possível [R39]; são mais apropriadas para composição em muitos cenários, não garantem execução acelerada. Evitar animar `width`, `height`, `top`, `left`, filtros, sombras grandes e `transition: all`; se animação de layout for essencial, medir custo e limitar escopo. Não promover camadas indiscriminadamente com `will-change`.

```css
.interactive {
  transition: background-color var(--duration-fast) ease-out,
              color var(--duration-fast) ease-out;
}
.overlay-enter-active, .overlay-leave-active {
  transition: opacity var(--duration-normal) ease-out;
}
.overlay-enter-from, .overlay-leave-to { opacity: 0; }
@media (prefers-reduced-motion: reduce) {
  :root {
    --duration-fast: 0ms;
    --duration-normal: 0ms;
    --duration-slow: 0ms;
  }
}
```

Respeitar a preferência também em JavaScript, canvas e componentes de terceiros [R40]. A ausência de movimento não pode remover informação ou deixar componente bloqueado à espera de `transitionend`. Proibir flashes perigosos, parallax e rolagem automática não solicitada. Conteúdo em movimento automático precisa atender aos critérios WCAG aplicáveis de pausa/interrupção; desabilitar animações não essenciais é política local mais rigorosa, e não afirmar que o critério 2.3.3 (AAA) integra AA.

## 12. Estados, mensagens e prevenção de erros (DS-09)

### 12.1. Matriz obrigatória de comportamento

| Estado | Apresentação | Regra de interação |
|---|---|---|
| Padrão | Rótulo e aparência consistente | Ação disponível conforme contrato |
| Hover | Realce discreto, se ponteiro suportar | Não depender de hover para revelar única ação |
| Foco | Contorno perceptível, não recortado | Tabulação previsível; foco diferente de seleção |
| Pressionado | Mudança visual imediata | Não confundir com confirmação do backend |
| Selecionado / expandido | Marcador, fundo e semântica | Estado disponível a leitor de tela |
| Desabilitado | Aparência e semântica coerentes | Explicar motivo quando útil e seguro |
| Carregando | Texto de estado, indicador estável | Evitar submissão duplicada; não bloquear o app inteiro |
| Vazio | Explicação e ação possível | Distinguir vazio real de falha ou filtro sem resultados |
| Erro | Mensagem próxima à causa, ação de recuperação | Preservar valores e foco útil |
| Sucesso | Confirmação proporcional, sem interromper | Anunciar conclusão somente após resultado real |
| Sem autorização | Mensagem genérica, sem metadados privados | Não confiar na UI como autorização |
| Desconectado | Estado da conexão e do trabalho | Não prometer que dados foram gravados |
| Conflito | Explicação persistente e alternativas | Não sobrescrever versão de terceiros |

### 12.2. Processamento, progresso e cancelamento

[B/P] Feedback imediato à interação, seguido de confirmação real da operação. Para pequenas latências, evitar spinner piscando em cada operação; um atraso inicial de 150–250 ms para o indicador visual é candidato, sem atrasar o tratamento da ação. Reserve espaço para texto e esqueleto de carregamento para não deslocar controles. Em operações longas, use fases compreensíveis, cancelamento quando suportado e retorno à tela. Não confundir upload concluído com validação ou preview pronto.

- Progresso determinado: usar `<progress>` ou componente equivalente com valor e total reais. Exibir percentual somente quando mensurável.
- Progresso indeterminado: exibir “Processando documento…” ou fase conhecida. Não inventar porcentagem, ETA ou sucesso.
- Se houver falha ou timeout, explicar o que foi concluído, o que permanece intacto e como retomar; não reiniciar indefinidamente.
- Regiões com `aria-busy` e mensagens de status via `role="status"` ou `aria-live="polite"`; avisos urgentes via `role="alert"` com parcimônia. Evitar anunciar cada percentual ou tecla.
- Operações reversíveis permitem desfazer se existir contrato real. Operações críticas exigem revisão/confirmação proporcional ao risco; não usar confirmação genérica repetitiva para ações triviais.

[D] Avisos transitórios de Meu espaço: até 15 segundos, X SVG no canto inferior direito, expiração ao trocar seção e substituição da mensagem anterior. Progresso e erros críticos (sessão, conflito, rascunho) têm estados próprios e não somem enquanto exigem ação. [r11](INTERACOES_R11.md).

### 12.3. Texto de interface

Português brasileiro, voz ativa e verbos de ação. Usar termos de domínio de modo consistente; “cofre” não vira “drive”, “workspace” ou “pasta” por conveniência. Títulos descrevem contexto; botões descrevem resultado. Evitar mensagens culpabilizadoras, código HTTP isolado, stack trace e termos de infraestrutura sem explicação. Manter códigos técnicos apenas como diagnóstico seguro opcional.

| Evitar | Preferir |
|---|---|
| “Erro 409” | “A nota foi alterada em outra sessão. Compare as versões antes de salvar.” |
| “Operação concluída” | “Nota salva.”, se confirmada pelo servidor |
| “Invalid field” | “Informe um nome para a pasta.” |
| “Tem certeza?” | “Excluir esta nota?” + consequência e ações “Cancelar” / “Excluir” |
| “Sem resultados” para qualquer erro | “Nenhum arquivo corresponde aos filtros.” ou mensagem de falha real |
| “Ingest finalizado” | “Importação concluída: [resultado real].” |

Não expor nome de usuário, título de cofre ou contagens a quem não tem autorização. A tradução de UI não modifica conteúdo e nomes definidos pelo usuário. Erros devem indicar correção sem exigir releitura completa do formulário.

## 13. Biblioteca de componentes e contratos (DS-10)

### 13.1. Dimensões e densidade

[D] `--control-size`: 36 px nominal, 44 px em pointer coarse/viewport estreito. No workspace compacto, alvos de toolbar de 30 px, linhas da árvore de pelo menos 24 px, chrome de 36 px; verificar CSS por contexto. Ícone sempre 18 px. O controle de recolhimento de título mantém alvo existente 24 × 24 px; toque/híbrido fica visível, sem depender de hover. 44 px é política de conforto e 24 px ou exceções do critério WCAG 2.5.8 são o mínimo AA, não dimensões universais de ícone. Ampliar alvos essenciais quando necessário, sem regressão de layout. A escala confortável global e demais medidas da pesquisa v0.2 são candidatas, não alteração geral autorizada.

### 13.2. Contratos por componente

| Componente candidato | Anatomia, semântica e regras | Aceite observável |
|---|---|---|
| `UiButton` | `<button>` nativo; variantes primary, secondary, ghost e danger; `type` explícito | Enter/Espaço, foco, loading, sem duplo envio; link real para navegação |
| `UiIconButton` | SVG decorativo, nome no botão e tooltip opcional | Nome correto no accessibility tree; alvo e foco adequados |
| `UiInput` | Label visível ligado ao campo, ajuda e erro associados | `aria-invalid` quando inválido; `aria-describedby`; valor preservado |
| `UiSelect` | `<select>` nativo quando suficiente | Teclado, foco, seleção e estado restaurados |
| `UiCheckbox` / `UiRadio` | Controles nativos, `fieldset`/`legend` para grupos | Rótulo clicável; estado misto em seleção em lote quando aplicável |
| `UiSwitch` | Alternância imediata de preferência binária | Estado anunciado e rótulo estável; não usar para submeter formulário complexo |
| `UiDialog` | Título, corpo, ações e foco inicial; diálogo modal somente quando necessário | Foco confinado no modal, Escape quando seguro, retorno ao acionador ou destino lógico |
| `UiMenu` | Lista de ações contextuais; menu ARIA somente se comportamento completo | Seta/Enter/Escape e foco correto conforme APG |
| `UiTooltip` | Texto complementar em hover/foco; não interativo | Pode ser dispensado, permanece quando necessário e não é único rótulo |
| `UiTabs` | Abas de conteúdo interno; `tablist`, `tab`, `tabpanel` quando apropriado | Setas dentro do conjunto; foco e seleção previsíveis; fechamento não perde rascunho |
| `UiTree` | Hierarquia de pastas, expansão, seleção separadas | Setas, Home/End, nome e nível acessíveis; nenhum item não autorizado |
| `UiBreadcrumb` | `nav` com nome, lista de links, item atual | `aria-current="page"` quando aplicável; caminho sem revelar ancestrais privados |
| `UiTable` | HTML `table`, cabeçalhos `th`, ordenação acessível | `aria-sort` em coluna ativa; linha compreensível sem cor; ações por teclado |
| `UiNotification` | Estado efêmero ou persistente conforme gravidade | Anúncio sem roubar foco; erro crítico não some por tempo |
| `UiProgress` | Progresso real ou indeterminado com texto | Atualização coerente, estado final e falha explícitos |
| `UiEmptyState` | Título, motivo e próxima ação possível | Mensagem distingue filtro, vazio, falha e falta de acesso |
| `UiSplitter` | Separador redimensionável com limites | Alternativas por teclado/botão; sem arraste obrigatório |

Os nomes são candidatos de engenharia; adaptar aos componentes existentes. Não criar toda uma biblioteca sem demanda real. Para widget composto, implementar integralmente o padrão escolhido e testá-lo com tecnologia assistiva. Uma lista simples de botões ou links não precisa de `role="menu"`; navegação de site não precisa ser uma árvore ARIA quando uma lista expansível nativa resolve. [R11]

### 13.3. Formulários e diálogos

- Priorizar fluxo vertical e labels acima dos campos. Placeholder só ilustra formato, não substitui label. Indicar campos obrigatórios de modo textual; explicar restrições antes da entrada. Usar `autocomplete` e `inputmode` adequados, permitir gerenciadores de senha, colagem e preenchimento automático.
- Validar no backend e apresentar erros de campo, com resumo quando há vários erros. Não limpar formulário em falha. Não renderizar mensagens retornadas como HTML arbitrário.
- Escolher uma ação primária por contexto, não necessariamente uma por tela inteira. Ação destrutiva com texto específico, sem foco inicial perigoso em confirmação irreversível. Usar diálogos para decisão pontual; formulários longos devem preferir página ou painel adequado.
- Não abrir modal dentro de modal sem necessidade. Bloquear interação de fundo e evitar scroll oculto; fechamento, reabertura e retorno de foco precisam ser previsíveis. Tooltip não substitui explicação que necessita links ou botões; usar popover não modal apropriado.

## 14. Jornadas do workspace e acervo (DS-11)

### 14.1. Navegação, listas e busca [D]

Google Drive rege gestão de arquivos, pastas e cofres no Meu espaço: lista/grade, ordenação, seleção, ações contextuais, favoritos, recentes, compartilhamento e lixeira. Um clique seleciona; duplo clique/Enter ou Abrir entra no cofre. O filtro do Meu espaço não deve fingir busca global de conteúdo. Pesquisa no cofre respeita ACL; respostas obsoletas nunca substituem contexto novo. Ações coletivas e drag-and-drop só no escopo e contratos implementados; alternativa por teclado obrigatória. Não copiar papéis de Drive. [r5–r18](MEU_ESPACO_E_WORKSPACE.md).

Obsidian rege explorador de notas: árvore inicialmente recolhida, inclusive pastas vazias enumeradas; atualização conserva expansões explícitas no mesmo cofre. Não eliminar pastas sem notas. Mapa mental sem teto arbitrário de notas/arestas, preservando escopo autorizado e orçamento real. Cinco controles em ordem Meu espaço, Arquivos, Pesquisa, Mapa mental, Ocultar biblioteca, todos à esquerda no mesmo eixo da linha inferior (r23 substitui r19/r22). Fechar todas as abas preserva mapa mental/cofre e exige tratar rascunho. Ver [r13](NAVEGACAO_E_ICONOGRAFIA_R13.md), [r14](IMPORTACAO_E_PROPRIEDADES_R14.md) e [r21](../DESENVOLVIMENTO/ENTREGA_LOCAL_R21.md).

### 14.2. Editor Markdown

[D] O modo Leitura é interpretado e editável quando autorizado (referência Live Preview do Obsidian); não é apenas cópia nem exige voltar à Origem. Origem, Contínuo e Dividido preservados. Não mostrar origem durante carregamento/falha. Edição inline no fluxo da nota, sem lápis sobre texto, caixa, scrollbar própria ou botão Concluir; indicador azul de 2 px a 8 px do texto, sem reflow. Só blocos de código exibem botão Copiar. Código mantém geometria inicial, fonte e quebra visual ao ativar edição; conteúdo original preservado. Propriedades YAML separadas, callouts, tabelas compactas, wikilinks, links para títulos/documentos e imagens locais autorizadas. Não modificar Markdown ao renderizar.

Menu contextual em Leitura: links interno/externo, busca pela seleção, extrair seleção, Formatar (negrito, itálico, riscado, realce, código, equação, comentário, limpar formatação), Parágrafo (listas, tarefas, H1–H6, texto, citação), Inserir (rodapé, tabela, callout, régua, código, equação em bloco), cortar/copiar/colar/colar texto simples/selecionar tudo. Não regredir para “Copiar seleção”/“Editar Markdown”. Ações ambíguas devem ser indisponíveis sem mutação aproximada; usar intervalos de fonte verificados, nunca converter HTML renderizado inteiro. Não prometer Nova base, colagem rica, paleta de realce ou edição visual integral. [r25](LEITURA_CONTEXTUAL_R25.md).

Títulos H1–H6 recolhem seção até o próximo título igual/superior. **r26:** seta SVG de 18 px na margem fica oculta em repouso com mouse preciso; aparece no hover do título ou do alvo da seta, e no foco visível por teclado. Em toque e dispositivos híbridos com ponteiro coarse fica disponível visivelmente. Sem mudança de posição, geometria, arquivo, estado de recolhimento ou semântica `aria-expanded`. Não exigir hover em toque; não remover controle da ordem de foco. Ver [r25/r26](LEITURA_CONTEXTUAL_R25.md).

Proteção de nota (Standard Notes complementar): impedir edição e proteção por senha da conta são independentes; proprietário alterna, backend valida ACL/versão/journal. Leitura de nota protegida por senha permanece bloqueada até remoção autorizada. Não é criptografia, não desbloqueia apenas uma sessão nem protege automaticamente anexos independentes. [ADR 0019](../DECISOES/0019-protecao-individual-notas.md).

| Situação | Estado da nota |
|---|---|
| Última versão confirmada e sem novas mudanças | Salvo |
| Alterações locais posteriores | Alterações não salvas |
| Envio aguardando resposta | Salvando… |
| Versão confirmada, mas edição continuou durante envio | Alterações não salvas; não marcar todo o buffer como salvo |
| Rede caiu ou resultado incerto | Não foi possível confirmar a gravação |
| HTTP 409 | Conflito de versões; preservar rascunho e mostrar ação de comparação/cópia conforme implementação |
| Permissão revogada | Edição indisponível; proteger conteúdo e seguir política de recuperação autorizada |

A confirmação de gravação depende do contrato de integridade backend, não apenas de clique ou temporizador. Se o commit for incerto, reconciliar estado autorizado antes de tentar sobrescrever. Não efetuar retry automático de gravação não idempotente. Rascunhos não devem ser descartados por navegação, fechamento de aba interna ou re-renderização; aplicar política explícita e segura por conta/cofre/nota. Não introduzir armazenamento persistente de conteúdo privado no navegador sem análise de ameaças e decisão autorizada. `beforeunload` pode ser proteção auxiliar quando há alterações, não garantia de recuperação, especialmente no mobile.

### 14.3. Visualização documental

PDF e DOCX: apresentar nome, estado, páginas e zoom controlável; oferecer download original se permitido. DOCX convertido não deve fingir fidelidade integral. PDF escaneado pode não conter texto acessível; informar limitação e não simular OCR. XLSX: somente leitura, seleção de abas autorizadas/visíveis, cabeçalhos de linha/coluna e navegação adequada; rolagem da grade isolada, valores escapados, nenhuma fórmula executada. Não copiar estilos da planilha para elementos de segurança da aplicação. Preservar originais e distinguir falha de preview de perda de arquivo.

### 14.4. Importação, compartilhamento e recuperação

- Importação: pastas/ZIP, originais mistos, hierarquia inclusive diretórios vazios enumeráveis, Markdown editável e demais formatos somente leitura. Não impor cotas arbitrárias de quantidade/tamanho total; usar capacidade do host e proteções defensivas, explicitar limites técnicos e falhas parciais. Não sobrescrever cofre existente; fallback de navegador pode não fornecer diretórios vazios. ZIP multipart/staging, integridade CRC/SHA-256; não declarar suporte ilimitado ou resumível sem prova. [r22](EDICAO_E_IMPORTACAO_R22.md).
- Compartilhamento: mostrar pessoa/grupo, escopo, papel, origem direta ou herdada e ação permitida. Se acesso decorre de outra concessão, explicar apenas o que o usuário autorizado pode conhecer. Não imitar o papel “Comentarista” do Drive se ele não existir na Cianita.
- Movimentação entre escopos: mostrar origem, destino e alteração de audiência antes de confirmar, com base no backend. Revalidar no momento da operação; não confiar na prévia antiga.
- Excluir envia à lixeira única e plana, não a lixeiras por pasta/cofre. Restaurar no pai original sem sobrescrever; retenção de 30 dias [R43], esvaziar e expurgo definitivo somente com titularidade, confirmação quando manual e gate de recuperação aprovado. Limpeza física ainda bloqueada, não afirmar que está ativa. Não confundir exportação de cofre/ZIP de código com backup integral. [r11](INTERACOES_R11.md).

## 15. Acessibilidade verificável (DS-12)

A tabela é uma seleção de critérios prioritários, não uma lista exaustiva da WCAG. Aplicar todos os A/AA pertinentes; rastrear os requisitos brasileiros em matriz separada. [R01–R04, R11]

| Critério WCAG 2.2 | Requisito de teste |
|---|---|
| 1.1.1 — Conteúdo não textual (A) | Alternativa apropriada para imagens e ícones informativos |
| 1.3.1 / 1.3.2 — Relações e sequência (A) | Estrutura, headings, labels e ordem de leitura coerentes |
| 1.3.4 — Orientação (AA) | Não bloquear retrato/paisagem sem necessidade essencial |
| 1.3.5 — Finalidade de entrada (AA) | Identificar programaticamente campos aplicáveis |
| 1.4.1 — Uso de cor (A) | Estados e erros não dependem só de cor |
| 1.4.3 / 1.4.11 — Contraste (AA) | Texto e componentes nos pares e estados pertinentes |
| 1.4.4 — Redimensionamento de texto (AA) | Ampliação a 200% sem perda de informação/função |
| 1.4.10 — Reflow (AA) | Conteúdo a 320 CSS px de largura para rolagem vertical, ou 256 CSS px de altura para rolagem horizontal, conforme critério e exceções; 400% em viewport inicial de 1280 CSS px é um cenário útil |
| 1.4.12 — Espaçamento de texto (AA) | Sem perda quando aplicados line-height 1,5×, espaço após parágrafo 2×, letter-spacing 0,12× e word-spacing 0,16× o tamanho de fonte |
| 1.4.13 — Hover/foco (AA) | Conteúdo adicional dispensável, alcançável por hover e persistente conforme aplicabilidade |
| 2.1.1 / 2.1.2 — Teclado (A) | Todas as funções operáveis sem mouse (salvo exceção essencial), sem armadilha de foco |
| 2.1.4 — Atalhos de caractere (A) | Atalhos de tecla imprimível simples desativáveis, remapeáveis ou ativos só no foco pertinente |
| 2.2.1 / 2.2.2 — Tempo e movimento (A) | Avisar/ajustar tempo e oferecer pausa onde aplicável; respeitar exceções de segurança reais |
| 2.3.1 — Flashes (A) | Não ultrapassar limiares permitidos |
| 2.4.1 / 2.4.2 / 2.4.3 — Navegação (A) | Saltar blocos repetidos, título de página e ordem de foco coerentes |
| 2.4.6 / 2.4.7 / 2.4.11 — Rótulos e foco (AA) | Nome descritivo, foco visível e não totalmente oculto por elementos autorais |
| 2.5.1 / 2.5.2 / 2.5.3 — Entrada (A) | Alternativa a gestos complexos, cancelamento de ponteiro, nome acessível inclui rótulo visível |
| 2.5.7 / 2.5.8 — Arraste e alvo (AA) | Alternativa de ponteiro simples a arraste; alvo mínimo/exceções conforme critério |
| 3.1.1 / 3.1.2 — Idioma (A/AA) | `lang="pt-BR"` e idioma de trechos quando conhecido e aplicável |
| 3.2.1 / 3.2.2 / 3.2.3 / 3.2.4 — Previsibilidade (A/AA) | Foco e entrada não mudam contexto inesperadamente; navegação e identificação consistentes |
| 3.2.6 — Ajuda consistente (A) | Recursos de ajuda repetidos em ordem relativa consistente |
| 3.3.1 / 3.3.2 / 3.3.3 / 3.3.4 — Entradas (A/AA) | Identificar erro, orientar, sugerir correção e prevenir erros nas operações cobertas |
| 3.3.7 — Entrada redundante (A) | Evitar repetir informação no mesmo processo, salvo exceções |
| 3.3.8 — Autenticação acessível (AA) | Não exigir teste cognitivo sem alternativa/mecanismo ou exceção prevista; permitir colagem e gerenciadores |
| 4.1.2 / 4.1.3 — Nome, papel, valor e status (A/AA) | Semântica correta, estados atualizados e mensagens anunciadas sem mover foco desnecessariamente |

[P] Regra interna mais rigorosa: foco não deve ficar oculto nem parcialmente quando for possível evitar; alvos confortáveis de 44 px ou maiores; corpo 16 px no modo confortável; movimento reduzido; rótulos visíveis para ações essenciais. Não afirmar que esses valores extras são critérios AA universais.

### 15.1. Teclado e semântica

Começar com HTML nativo: `main`, `nav`, `header`, `aside`, headings, listas, links, botões, campos e tabelas. Usar ARIA para completar semântica apenas quando necessário. Não substituir elemento nativo por `div role="button"` sem justificativa. Evitar `tabindex` positivo e ordem visual que contradiga a ordem DOM. Link de salto para conteúdo principal, foco explícito em navegação SPA e retorno de foco em fechamento de overlay. `Tab` transita entre componentes, setas operam widgets compostos quando o padrão exigir; não aplicar atalhos globais dentro de campos editáveis sem respeitar o editor, IME e navegador.

```css
:focus-visible {
  outline: var(--focus-width) solid var(--focus);
  outline-offset: var(--focus-offset);
}
@media (forced-colors: active) {
  :focus-visible { outline-color: Highlight; }
  .selected-item { border: 1px solid Highlight; }
}
```

Contorno geral de 3 px e afastamento de 2 px são tokens vigentes; indicador editorial é distinto (2 px e afastamento de 8 px); o teste AA precisa verificar foco visível e não oculto, além dos contrastes pertinentes. Não remover `outline` sem equivalente comprovado. O indicador deve funcionar em controles preenchidos e superfícies diversas; usar contorno duplo ou afastado quando a cor de foco coincidir com a do botão.

## 16. Privacidade, segurança e engenharia de frontend (DS-13)

- A autorização continua no Laravel, por recurso e escopo. Ocultar ação sem permissão é UX, não controle de acesso. Tratar respostas de revogação e limpar dados privados em memória/cache conforme contrato. Administrador de instância não recebe acesso automático a cofres.
- Não usar HTML de usuário sem sanitização apropriada. Interpolação Vue para texto, allowlist de esquemas de URL e pipeline seguro para Markdown; não confiar apenas em CSP. Validar nomes de arquivo, links, conteúdo de preview e URLs no servidor. [R14–R15]
- Não carregar fontes, iconografia, imagens de preview ou scripts externos obrigatórios. Requisições de conteúdo a terceiros podem revelar hábitos, origem ou dados; bloquear por padrão conforme política da Cianita. Testar com internet bloqueada, rede local da instância disponível. Não prometer edição offline/PWA.
- Cache de assets públicos versionados pode ser duradouro; dados autenticados e privados não devem ir para cache compartilhado. Rever cabeçalhos, armazenamento local, Service Worker e revogação. Não persistir tokens de sessão, conteúdo ou segredos indiscriminadamente em `localStorage`.
- Separar componentes de apresentação de regras do domínio. Não duplicar regras de autorização em tokens, CSS ou lógica de botão. Preferir props/eventos tipados e serviços/composables quando houver necessidade real. HTML semântico, TypeScript estrito conforme configuração existente e tratamento explícito de estados concorrentes.
- Dependências novas exigem avaliação de manutenção, licença, lockfile, tamanho, segurança e acessibilidade. Não instalar framework UI, ícones, animação, editor ou visualizador novo para resolver problema que CSS/HTML existente atende.

## 17. Desempenho, recursos e medições (DS-14)

### 17.1. Indicadores e orçamentos

| Indicador | Referência de experiência boa [R13] | Como usar |
|---|---:|---|
| LCP | ≤ 2,5 s | Medir carregamento de conteúdo principal |
| INP | ≤ 200 ms | Medir resposta às interações ao longo da visita |
| CLS | ≤ 0,1 | Medir mudanças inesperadas de layout |

Os limiares referem-se ao percentil 75 de experiências reais, segmentando desktop/mobile conforme orientação do Google. Uma execução Lighthouse não prova percentil de campo; TBT de laboratório não é INP. Em self-hosting não se deve depender de dados públicos CrUX nem adicionar telemetria externa para medir. Usar coleta local sintética e, se autorizada, medição real local minimizada. Não afirmar SLO/RUM sem observações suficientes.

Orçamentos adicionais devem ser definidos após conhecer baseline e equipamento de referência. Como limites **exploratórios**, avaliar bundle inicial JS ≤ 200 KiB comprimidos, CSS ≤ 50 KiB e fontes inicialmente transferidas ≤ 120 KiB; medir via build/Network, reportar compressão utilizada e contabilizar recursos carregados no fluxo, inclusive dependências. Não são métricas medidas, nem bloqueios arbitrários já aprovados. Se ultrapassar, investigar custo e necessidade; não sacrificar editor, acessibilidade ou integridade para cumprir bytes.

### 17.2. Estratégia técnica

| Área | Regra |
|---|---|
| JavaScript | Dividir por rota ou módulo pesado; importar leitores sob demanda; evitar catálogo inteiro de ícones; medir chunks |
| Vue | Props estáveis, renderização de listas eficiente, `key` estável por ID, evitar watchers profundos desnecessários; virtualizar apenas quando medido e com acessibilidade [R41] |
| Editor | Separar processamento de preview da digitação; evitar reconstruir árvore inteira a cada tecla; preservar IME e cursor |
| Busca | Cancelamento e controle de versão de resposta; paginação e filtros autorizados no backend |
| Arquivos | Lazy loading de previews não essenciais; reservar dimensões; limitar trabalho paralelo; originais privados |
| Fontes | WOFF2 local, poucos pesos/famílias, sem fetch externo |
| CSS | Tokens, seletores simples e layout adaptativo; evitar CSS global duplicado |
| Animação | Custo proporcional à informação; limitar efeitos de pintura/composição |
| Rede | Compressão de estáticos, cache por hash e evitar requisições duplicadas; não cachear conteúdo privado de forma insegura |

### 17.3. Plano de medição específico do produto

Medir abertura inicial, navegação em cofre, expansão de pastas, pesquisa, abertura de nota, digitação, alternância de modo, gravação, abertura de PDF, alternância de tema e movimentação/seleção de arquivos. Usar corpus sintético com distribuição registrada: por exemplo, 100, 1.000 e 10.000 itens de árvore, notas de 10 KiB/100 KiB/1 MiB e PDFs sintéticos variados, sempre dentro de limites configurados e sem inferir suporte obrigatório a esses tamanhos. Testar cache frio e quente, desktop e dispositivo menos potente, rede LAN e latência simulada de VPN. Registrar hardware, OS, navegador, versão do build, compressão, dataset, rede, quantidade de execuções, distribuição/mediana/p95 quando justificável, memória e long tasks. Não confundir tempo de renderização com duração da operação de backend. Fixar ambientes para comparar regressões; quando não houver baseline, registrar medição inicial sem declarar ganho percentual.

## 18. Design tokens e organização do código (DS-15)

### 18.1. Modelo de tokens

Três níveis quando úteis: primitivos (`blue-700`, `space-4`), semânticos (`text-primary`, `accent`) e de componente (`button-primary-bg`). Componentes devem consumir semântica, e não a cor literal de uma paleta. Não multiplicar níveis de indireção sem motivo. Se houver design system aprovado, preservar nomenclatura e ajustar de forma compatível. CSS custom properties são suficientes para a arquitetura web existente; o DTCG [R12] é opcional para intercâmbio automatizado entre ferramentas, não requisito de adicionar gerador.

[D] A fonte única executável é [tokens.css](../../resources/css/tokens.css), consumida pela entrada [app.css](../../resources/css/app.css). Não importar ou recriar a paleta/exemplos da v0.2. Excertos de nomes e valores reais:

```css
:root {
  --space-2: .125rem;
  --space-4: .25rem;
  --space-8: .5rem;
  --icon-size: 1.125rem;
  --read-width: 81ch;
  --editor-focus-gap: var(--space-8);
  --editor-focus-line: 2px;
  --control-size: 2.25rem;
  --focus-width: 3px;
  --focus-offset: 2px;
  --duration-fast: 100ms;
  --duration-normal: 150ms;
  --duration-slow: 250ms;
}
```

A tabela da seção 8 espelha a paleta de referência real no r25; não duplicar CSS, nem adicionar aliases desnecessários. Consultar componentes e media queries para dimensões específicas. Se um contrato futuro mudar token, sincronizar esta nota e [DESIGN_TOKENS](DESIGN_TOKENS.md).

### 18.2. Organização sugerida, subordinada ao projeto real

```text
resources/
  css/
    tokens.css
    themes.css
    base.css
    typography.css
  js/
    components/ui/
    components/workspace/
    components/editor/
    components/navigation/
    composables/
    layouts/
    types/
```

Não criar diretórios vazios ou mover código existente sem necessidade. Centralizar tokens no CSS efetivamente consumido; componentes Vue definem comportamento; as páginas compõem os componentes. Catálogo de exemplos local pode ser criado conforme o crescimento dos componentes, sem depender de serviço remoto. Documentar o contrato: nome, propósito, props/events, slots, variantes, estados, semântica, foco, exemplos, restrições, testes e alterações incompatíveis.

## 19. Testes e critérios de homologação (DS-16)

### 19.1. Matriz mínima de ambientes proposta

| Eixo | Cobertura inicial |
|---|---|
| Viewport CSS | 320, 375, 390, 480, 768, 1024, 1280, 1440, 1920 e largura ultrawide relevante |
| Zoom | 100%, 200%, 400% e tamanho de fonte personalizado |
| Entrada | Teclado, mouse, toque, dispositivo híbrido |
| Navegador | Chromium, Firefox e WebKit em automação; Safari/iOS e Android reais para jornadas de toque quando disponíveis |
| Temas | Claro, escuro, sistema, forced colors e preferência de movimento reduzido |
| Assistiva | NVDA/Firefox ou Chromium no Windows, VoiceOver/Safari e TalkBack/Chrome quando aplicável |
| Conteúdo | Nomes longos, Unicode, pastas profundas, sem dados, muitos itens, erros, texto ampliado |
| Rede | LAN, internet externa bloqueada, latência simulada e falhas em operações |
| Autorização | Papéis vigentes, tentativa de acesso cruzado e revogação durante operação |

A matriz não exige produto cartesiano de todas as combinações: selecionar casos por risco, cobrir os extremos e as jornadas críticas. A política de navegadores suportados deve ser aprovada com evidência de compatibilidade; não prometer suporte a todos os browsers históricos. Teste de emulação WebKit não substitui Safari real. Capturas de tela não provam semântica ou usabilidade.

### 19.2. Estratégia de testes

| Tipo | O que comprovar | Ferramenta candidata |
|---|---|---|
| Estático | Tokens, imports, código TS, HTML válido e regras de qualidade | Typecheck, lint e scripts existentes |
| Unitário | Formatação, estado derivado, resolução de tema, proteção contra resposta antiga | Vitest ou suíte adotada |
| Componente | Props, emissão de eventos, estado, nome acessível, teclado | Vue Test Utils / Testing Library conforme stack |
| E2E | Navegação, edição, busca, upload, compartilhamento, revogação | Playwright ou suíte adotada |
| Acessibilidade automática | Violações detectáveis e contraste aplicável | axe-core, Lighthouse em laboratório |
| Acessibilidade manual | Ordem de leitura/foco, teclado, leitor de tela, zoom e gestos | Pessoas e tecnologias assistivas reais |
| Regressão visual | Alterações de layout, tema e estados | Capturas em ambiente reproduzível, revisão das diferenças |
| Segurança | Dados privados, SVG hostil, sanitização e autorização | Testes backend e E2E negativos |
| Performance | CWV, bundle, interações e recursos | DevTools, scripts locais, traces, medições repetidas |

Não criar teste fictício de aprovação nem exigir ferramenta específica sem verificar dependências. Automatização detecta parte dos problemas, e não comprova conformidade. Fixar viewport, fontes e dados sintéticos em snapshots; revisar diferenças intencionais antes de atualizar baseline. Não mascarar regressões ajustando tolerância sem justificativa. Tests de UI de segurança precisam de backend real para demonstrar autorização e persistência; mocks são úteis apenas para estados delimitados.

### 19.3. Roteiros de aceite

| ID | Cenário | Resultado esperado |
|---|---|---|
| DS-T01 | Abrir e navegar com teclado | Foco visível, ordem lógica, acesso a funções essenciais e sem armadilha |
| DS-T02 | Abrir/fechar diálogo e menu | Foco inicial correto, retorno ao acionador, fundo inerte no modal |
| DS-T03 | 320 CSS px, zoom e espaçamento personalizado | Conteúdo e ações não cortados; scroll bidimensional só em região justificada |
| DS-T04 | Temas e contraste | Combinações reais atendem limiares; seleção, foco e erro não dependem só da cor |
| DS-T05 | Ícones SVG uniformes de 18 px na escala base e zoom | Sem distorção, nomes acessíveis corretos, área de toque independente, sem chamadas remotas |
| DS-T06 | Preferência reduzida | Movimento não essencial removido; interação e feedback preservados |
| DS-T07 | Salvar com duas sessões e falha de rede | HTTP 409/resultado incerto tratado; nenhum rascunho descartado ou falso “Salvo” |
| DS-T08 | Busca rápida A → B e revogação | Resultado antigo não sobrescreve B; nenhum metadado fora de escopo |
| DS-T09 | Importar, mover e compartilhar | Consequências explícitas, confirmação proporcional, autorização validada |
| DS-T10 | Leitor e preview indisponível | Original preservado, erro compreensível, download só autorizado |
| DS-T11 | Sem internet externa | Shell, fontes, ícones e recursos implementados operam com a instância alcançável |
| DS-T12 | Listas grandes e digitação | Medição reproduzível; nenhuma regressão material sem justificativa |
| DS-T13 | SVG/Markdown/links hostis | Não executam scripts, não buscam recursos privados indevidos ou externos |
| DS-T14 | Autenticação e campos | Rótulos corretos, colagem e preenchimento permitidos, erros orientativos |
| DS-T15 | Usuários diversos | Testar tarefas, dificuldades e satisfação; registrar evidência real e correções |
| DS-T16 | Menu de Leitura e proteção | Transformações somente em intervalos confirmados, sem fallback automático a Origem; ACL e rascunho preservados |
| DS-T17 | Títulos H1–H6 | Seta oculta em repouso no mouse, revela no título/alvo/foco; toque e híbrido visíveis; seção recolhe/expande sem alteração de fonte ou layout do título |
| DS-T18 | Código longo e edição | Sem scroll interno; geometria inicial estável, copia bytes textuais sem quebras visuais adicionais |
| DS-T19 | Meu espaço e cofre | Busca alinhada ao painel, barras alinhadas à esquerda, título da aba, lixeira plana e árvore inicialmente recolhida |

### 19.4. Protocolo de teste com pessoas

Definir tarefas representativas sem ensinar previamente todos os controles: encontrar um arquivo, criar e salvar nota, localizar erro de busca, voltar, alterar tema, usar teclado e entender compartilhamento. Incluir variedade de idades adultas, níveis de experiência e necessidades de acessibilidade; eventual participação de menores requer procedimento ético e consentimento apropriado. Usar dados sintéticos. Registrar conclusão independente ou assistida, erros críticos, abandonos, tempo de tarefa, comentários e satisfação, com consentimento e minimização de dados. Não extrapolar uma amostra pequena para toda a população. Corrigir problemas observados e repetir testes relevantes. Não há participantes nem resultados medidos nesta pesquisa.

## 20. Governança e checklist de entrega

### 20.1. Fluxo de adoção local

1. Identificar pasta atual, versão, manifesto e documentação vigente. Comparar tokens, componentes, dependências e requisitos com este estudo. Não copiar um CSS novo sobre o existente indiscriminadamente.
2. Resolver conflitos e registrar decisões aprovadas. Integrar o padrão ao vault `docs/`, índice, AGENTS.md, requisitos e ADR quando pertinente; não duplicar notas existentes. Definir responsável e critérios de exceção.
3. Implementar fundamentos e componentes incrementalmente, preservando contratos. Executar testes correspondentes. Validar temas, estados, navegação, segurança e desempenho conforme impacto.
4. Revisar diff e changelog, registrar evidências locais por execução, comandos e códigos de saída. Gerar pacote apenas sob pedido explícito. Não utilizar GitHub, repositórios remotos ou integração externa.
5. Bloquear promoção quando houver falha P0/P1 ou evidência crítica ausente. Acessibilidade não é revisão opcional ao final; integra o aceite de cada componente. Exceções registradas devem identificar risco, justificativa, responsável, condição de revisão e teste compensatório, sem dispensar requisito legal/normativo aplicável.

### 20.2. Definition of Done para alteração de UI

- [ ] Requisito e estado aprovado identificados; nenhuma ampliação indevida do escopo.
- [ ] Design tokens e componentes existentes reutilizados quando adequados.
- [ ] Semântica HTML, nome acessível, teclado, foco e estados verificados.
- [ ] Contraste testado nas superfícies/estados relevantes e nos dois temas.
- [ ] Layout testado em tela estreita, zoom, tamanho de texto e entrada por toque.
- [ ] SVG da UI local e confiável; nenhuma icon font ou raster usado como substituto indevido.
- [ ] Preferência de movimento reduzido respeitada.
- [ ] Erros, loading, vazio, conflito e recuperação cobertos conforme domínio.
- [ ] Autorização backend e proteção contra conteúdo hostil preservadas.
- [ ] Desempenho e dependências avaliados; sem recursos externos obrigatórios.
- [ ] Testes reais executados e resultados registrados; não executados identificados e justificados.
- [ ] Documentação/changelog sincronizados com mudanças reais; artefato e hash registrados quando aplicável.

### 20.3. Rastreabilidade para a ERS candidata

| Regras deste guia | Relação documental provisória |
|---|---|
| DS-01–DS-08 | CX-RF-16–18, CX-RNF-05/06; T08 |
| DS-09–DS-11 | CX-RF-19–23, CX-RF-25–27, CX-RF-32–37; T03/T08 |
| DS-12 | CX-RNF-05 e jornadas de UI |
| DS-13 | CX-RF-10–15, CX-RF-20/21, CX-RF-28–31/37, CX-RNF-01–03/06 |
| DS-14–DS-16 | CX-RNF-04/05/06/08 e T08/T09; demais testes por impacto |

Mapeamento conceitual, não substitui IDs canônicos RF/RNF. Confrontar com a árvore local antes de incorporar à matriz oficial. O plano histórico de prompts continha operações remotas hoje proibidas; não executá-las.

## 21. Consolidação de decisões e limites

| Tema | Decisão vigente / estado |
|---|---|
| Referências | Obsidian principal de notas; Google Drive integral de arquivos/pastas/cofres; Standard Notes complementar de notas. Material/Carbon/Fluent auxiliares, sem prevalência |
| Identidade | Própria, neutros r3, acento azul; temas claro/escuro/sistema |
| Tipografia | system-ui e ui-monospace locais; Inter/JetBrains Mono não adotadas |
| Interface | 14 px UI; 16 px nota; metadados 13 px; escala editorial específica |
| Grid | 4 px nominais; 2 px em ajustes aprovados; tokens reais |
| Formas | 4–8 px controles, 12 px diálogos quando aplicável; sem arredondamento arbitrário |
| Ícones | SVG local, 18 × 18 px, viewBox 24, traço 2; nenhum emoji/raster como ação |
| Alvos | Independentes do ícone; 36/44 px gerais, workspace compacto conforme CSS e mínimo WCAG |
| Leitura | 60/81/88ch; fluxo editável, sem flash bruto; indicador 2 px a 8 px |
| Código | Quebra exclusivamente visual, sem scroll interno, cópia literal, estabilidade ao editar |
| Títulos recolhíveis | H1–H6; seta em hover/foco, sempre acessível por toque/híbrido |
| Navegação | Meu espaço separado; pesquisa centralizada a 50% e perfil lateral conforme r37; duas barras do cofre à esquerda |
| Motion | 100/150/250 ms nos tokens; reduced-motion |
| Acessibilidade | WCAG 2.2 A+AA como meta, ABNT NBR 17225 aplicável; testes manuais e automáticos |
| Privacidade | Assets locais, sem CDN ou telemetria obrigatória; autorização backend |
| Governança | stack única cianita, docs/ canônico, testes e evidências, sem GitHub/Codex |

**Conciliação v0.2 → v0.3:** os valores de fonte, paleta, nomes de tokens, escala de SVG, largura, shell e editor da pesquisa anterior foram substituídos pelos contratos já adotados. As tabelas de comparação, normas, ergonomia, métodos de teste e referências foram mantidas como base documental. Candidatos restantes (fontes distribuídas, densidade confortável global, nova biblioteca, breakpoints adicionais, novos componentes, orçamento de bundle, novos gestos/edição avançada) não autorizam alteração nesta revisão. Não alterar UI já aceita para cumprir candidatos de pesquisa. O novo requisito funcional desta revisão é apenas a visibilidade da seta de recolhimento.

**Validação:** comparação com código e documentos r25, recálculo de contraste sobre tokens reais e testes da correção na r26 conforme [entrega](../DESENVOLVIMENTO/ENTREGA_LOCAL_R26.md). Os números não certificam acessibilidade, usabilidade, conformidade legal ou paridade. As referências R01–R41 foram herdadas da pesquisa v0.2, não reconsultadas integralmente; R42/R43 são complementos consultados nesta revisão. Não houve teste de pessoas, auditoria normativa integral ou homologação de aplicação.

## 22. Referências verificáveis

Referências R01–R41 preservadas da consulta informada na v0.2 em 15/12/2026; complementos R42/R43 consultados nesta revisão. Os links apontam para fontes institucionais, especificações e documentação de produto. As regras locais são síntese de engenharia; não são citações literais nem reprodução integral de normas. Referências de ABNT/ISO consultadas por identificação, escopo e materiais institucionais disponíveis, sem afirmar auditoria de cláusulas. Na pesquisa v0.2, a página principal Material 3 exigia JavaScript no leitor de pesquisa; a orientação adaptativa foi verificada pela documentação oficial Android que deriva de Material, sem copiar APIs Android para web.

- **R01** — W3C. [Web Content Accessibility Guidelines (WCAG) 2.2](https://www.w3.org/TR/WCAG22/) e [How to Meet WCAG](https://www.w3.org/WAI/WCAG22/quickref/). Critérios e técnicas.
- **R02** — ISO/IEC. [40500:2025](https://www.iso.org/standard/91029.html); W3C [WCAG 2 Overview](https://www.w3.org/WAI/standards-guidelines/wcag/). Correspondência da edição ISO com a WCAG 2.2 de 2023.
- **R03** — Ministério dos Direitos Humanos e da Cidadania. [Lançamento da ABNT NBR 17225, março de 2025](https://www.gov.br/mdh/pt-br/assuntos/noticias/2025/marco/com-apoio-do-governo-federal-nova-norma-tecnica-da-abnt-e-instituida-para-impulsionar-acessibilidade-digital-no-brasil). Contexto nacional.
- **R04** — IFRS, Centro Tecnológico de Acessibilidade. [ABNT NBR 17225:2025](https://cta.ifrs.edu.br/abnt-nbr-17225-2025-acessibilidade-em-conteudo-e-aplicacoes-web-requisitos/) e [checklist](https://cta.ifrs.edu.br/checklist-abnt-nbr-17225/). Material de apoio; consultar norma integral para auditoria.
- **R05** — Brasil. [Lei nº 13.146, de 6 de julho de 2015](https://www.planalto.gov.br/ccivil_03/_ato2015-2018/2015/lei/l13146.htm), art. 63.
- **R06** — ISO. [9241-11:2018](https://www.iso.org/standard/63500.html). Usabilidade.
- **R07** — ISO. [9241-110:2020](https://www.iso.org/standard/75258.html). Princípios de interação.
- **R08** — ISO. [9241-210:2019](https://www.iso.org/standard/77520.html). Design centrado no ser humano.
- **R09** — ISO/IEC. [25010:2023](https://www.iso.org/standard/78176.html). Modelo de qualidade.
- **R10** — INPI. [Legislação e referências de linguagem simples](https://www.gov.br/inpi/pt-br/central-de-conteudo/linguagem-simples-no-inpi/legislacao-e-referencias). Identificação da ABNT NBR ISO 24495-1:2024.
- **R11** — W3C WAI. [ARIA Authoring Practices Guide — Patterns](https://www.w3.org/WAI/ARIA/apg/patterns/) e [Keyboard Interface](https://www.w3.org/WAI/ARIA/apg/practices/keyboard-interface/). Comportamentos de componentes.
- **R12** — Design Tokens Community Group. [Design Tokens Format Module 2025.10](https://www.w3.org/community/reports/design-tokens/CG-FINAL-format-20251028/). Intercâmbio de tokens.
- **R13** — Google Chrome, web.dev. [Web Vitals](https://web.dev/articles/vitals). Indicadores e percentis.
- **R14** — OWASP. [File Upload Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html). Uploads e conteúdo hostil.
- **R15** — OWASP. [Cross Site Scripting Prevention Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Cross_Site_Scripting_Prevention_Cheat_Sheet.html). Contextos de saída e sanitização.
- **R16** — Google Drive Help. [Search for files](https://support.google.com/drive/answer/2375114). Busca e filtros.
- **R17** — Google Drive Help. [Use Google Drive with a screen reader](https://support.google.com/drive/answer/12169158) e [Keyboard shortcuts](https://support.google.com/drive/answer/2563044). Lista/grade e navegação.
- **R18** — Google Drive Help. [Organize your files](https://support.google.com/drive/answer/2375091). Organização de conteúdo.
- **R19** — Google Drive Help. [Share and manage access to files and folders](https://support.google.com/drive/answer/7166529). Interação de compartilhamento, não modelo obrigatório de papéis.
- **R20** — Obsidian Help. [Workspace](https://obsidian.md/help/workspace) e [Sidebar](https://obsidian.md/help/sidebar). Organização de painéis.
- **R21** — Obsidian Help. [Tabs](https://obsidian.md/help/tabs). Abas e grupos.
- **R22** — Obsidian Help. [Settings](https://obsidian.md/help/settings). Preferências e largura de leitura.
- **R23** — Obsidian Help. [Style guide](https://obsidian.md/help/style-guide). Iconografia Lucide e representação SVG na documentação.
- **R24** — Google. [Material Design 3](https://m3.material.io/) (página JS; referência geral) e [Canonical layouts](https://developer.android.com/develop/ui/views/layout/canonical-layouts) (conteúdo verificado). Fundamentos adaptativos.
- **R25** — IBM Carbon. [Spacing](https://www.carbondesignsystem.com/building-blocks/foundations/spacing/overview). Escalas dimensionais.
- **R26** — IBM Carbon. [Typography](https://www.carbondesignsystem.com/building-blocks/foundations/typography/overview). Tipografia de produtividade.
- **R27** — Microsoft Fluent 2. [Shapes](https://fluent2.microsoft.design/shapes). Vocabulário de formas.
- **R28** — Jakob Nielsen, Nielsen Norman Group. [10 Usability Heuristics](https://www.nngroup.com/articles/ten-usability-heuristics/). Avaliação heurística.
- **R29** — W3C WAI. [Older Users and Web Accessibility](https://www.w3.org/WAI/older-users/). Inclusão e envelhecimento.
- **R30** — Google Chrome, web.dev. [Optimize web fonts](https://web.dev/learn/performance/optimize-web-fonts) e [Best practices for fonts](https://web.dev/articles/font-best-practices). Entrega de fontes.
- **R31** — Rasmus Andersson. [Inter](https://rsms.me/inter/) e [Download](https://rsms.me/inter/download/). Família e distribuição.
- **R32** — JetBrains. [JetBrains Mono](https://www.jetbrains.com/lp/mono/). Fonte monoespaçada e licença.
- **R33** — MDN. [forced-colors](https://developer.mozilla.org/en-US/docs/Web/CSS/Reference/At-rules/@media/forced-colors). Preferências de contraste.
- **R34** — MDN. [CSS container queries](https://developer.mozilla.org/en-US/docs/Web/CSS/Guides/Containment/Container_queries). Adaptação de componentes.
- **R35** — Lucide. [Vue](https://lucide.dev/guide/vue). Componentes, integração e importação seletiva.
- **R36** — Lucide. [License](https://lucide.dev/license). ISC e avisos associados.
- **R37** — MDN. [SVG viewBox](https://developer.mozilla.org/en-US/docs/Web/SVG/Reference/Attribute/viewBox). Coordenadas e escala.
- **R38** — MDN. [SVG as an image](https://developer.mozilla.org/en-US/docs/Web/SVG/Guides/SVG_as_an_image). Limites e diferenças de contexto de segurança.
- **R39** — Google Chrome, web.dev. [High-performance CSS animations](https://web.dev/articles/animations-guide). Custos de renderização.
- **R40** — MDN. [prefers-reduced-motion](https://developer.mozilla.org/en-US/docs/Web/CSS/Reference/At-rules/@media/prefers-reduced-motion). Preferência de movimento.
- **R41** — Vue.js. [Performance](https://vuejs.org/guide/best-practices/performance.html) e [Accessibility](https://vuejs.org/guide/best-practices/accessibility.html). Engenharia frontend Vue.

- **R42** — Standard Notes. [Lock or protect a note](https://standardnotes.com/help/54/what-does-it-mean-to-lock-or-protect-a-note). Referência complementar de interação, não contrato de segurança da Cianita.
- **R43** — Google Drive Help. [Recover a deleted file](https://support.google.com/drive/answer/1716222). Referência de lixeira/restauração e retenção de 30 dias, sem transferir regras comerciais.

**Referências internas:** `desing.md`, estudo anterior; `Cianita_Especificacao_de_Requisitos_v0.1.pdf`, seções 07–11 e requisitos de segurança; `Cianita_Plano_e_Prompts_ERS_v0.1.md`, matriz histórica de requisitos (fluxo remoto superado pela política local). Preservar os anexos originais; estes nomes identificam as fontes recebidas, não links relativos presumidos no futuro vault.
