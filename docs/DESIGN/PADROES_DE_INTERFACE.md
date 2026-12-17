# Padrões de design e interface web — Cianita

**r37:** [perfil e pesquisa](PERFIL_E_PESQUISA_R37.md). Avatar privado/iniciais e nome no rodapé lateral; menu com três ações; busca no eixo central do painel, 50% no desktop e 100% no mobile. Sem mudança de identidade.

**r36:** [login](LOGIN_R36.md). Checkbox nativo com alvo independente e ajuda concisa, ícones SVG centralizados no rodapé inferior, hover/foco por tokens, sem fontes ou ícones remotos. Revisão e ambiente reais no cartão.

**r35:** [retomada de workspace e histórico](RETOMADA_WORKSPACE_R35.md). Sem árvore provisória; expansões/abas e posição autorizadas por cofre. Rótulo dinâmico Expandir/Recolher todas, SVG existente.

**Complemento r34:** [fila de importações](IMPORTACAO_E_FEEDBACK_R33.md#refinamento-r34). Percentual acumulado por pasta, sem caminho corrente nem reflow a cada arquivo; histórico até fechar, temporizadores reiniciados por novo lote.

**Complemento normativo r33:** [importações, avisos e diálogos](IMPORTACAO_E_FEEDBACK_R33.md). Aviso claro superior central, fila não modal, diálogos retangulares com cantos suaves, SVG uniforme, fontes distribuídas livres; prevalece sobre exemplos anteriores.

**Complemento r32:** [contorno Lista/Grade](CONTORNO_LISTA_GRADE_R32.md): borda de controle uniforme, divisor único, raio externo 6 px e ícones inalterados; alvos e foco preservados. Não altera tokens globais.
**Complemento r31:** [barra de endereço](BARRA_DE_ENDERECO_R31.md), caminho editável e aviso transitório de 5 s para destino inválido; não altera o padrão de Meu espaço.

**Natureza:** padrão normativo de desenvolvimento (RP-02/RP-03), 07/12/2026. Não representa interface implementada nem certificação WCAG. As referências externas fundamentam escolhas próprias; nenhuma reprodução literal de marca, CSS, ícones, código, screenshots ou identidade visual proprietária. A semelhança desejada é de organização do workspace, fluidez, densidade, navegação e comportamento, sem confusão de origem.

## 1. Direção visual e arquitetura de informação

O produto é um workspace, não um painel administrativo genérico ou landing page. Priorizar texto, navegação e baixa distração. Superfícies sóbrias, contraste suficiente, divisórias discretas, poucos níveis visuais, uma cor de destaque própria, tipografia legível e ícones consistentes de licença compatível. Evitar gradientes decorativos, cards gigantes, sombras excessivas, animações invasivas e espaço desperdiçado. Administração separada da leitura/escrita.

| Região | Regra de composição |
| --- | --- |
| Barra de ações | Navegação e comandos frequentes, ícones com rótulo acessível, configurações e conta |
| Exploração lateral | Seletor de cofre/espaço autorizado, árvore de pastas e arquivos, pesquisa e ações contextuais; item ativo destacado |
| Área de trabalho | Abas de itens abertos, breadcrumb lógico, editor Markdown como foco; modos fonte/preview/divisão conforme suporte |
| Painel contextual | Propriedades, outline, backlinks e ações permitidas quando implementadas; recolhível |
| Estado | Indicar cofre/arquivo, alterações locais, salvando, salvo, conflito, erro, desconexão e modo de leitura |

No desktop, permitir recolher/redimensionar painéis sem esconder ações essenciais. No mobile, usar gavetas e uma área principal; menus e controles acessíveis sem depender de hover ou gestos. Não impor painéis em miniatura. Organização inspirada em funções descritas na documentação pública de abas, sidebars, explorador e ribbon do Obsidian [S1–S4], não em pixels ou código do produto. Não prometer paridade nem ativar controles que não tenham backend real.

## 2. Design system

A [fundação 00A](README.md) e [ADR 0014](../DECISOES/0014-fundacao-design-system.md) consolidam tokens, componentes e critérios próprios. As regras abaixo continuam normativas; valores e contratos específicos estão nas notas vinculadas, não na pesquisa. Implementação da fundação não equivale a auditoria integral ou ativação das jornadas futuras.

- Usar CSS custom properties semânticas e componentes Vue reutilizáveis. Separar tokens de superfície primária/secundária, texto primário/secundário, borda, acento, foco, perigo, sucesso e aviso. Evitar cores fixas nos componentes; garantir contrastes em todos os temas. A paleta final e fontes são decisões de design próprias, sujeitas a teste; não importar temas Obsidian.
- Temas claro, escuro e sistema, sem piscar na inicialização quando tecnicamente possível. Preferência por conta, sem dados de conteúdo em storage local. Respeitar preferências de contraste e movimento reduzido. Fonte de UI local ou do sistema; monospace no código e fonte legível no editor. Sem CDN, fontes remotas ou telemetria obrigatória.
- Escala de espaçamento consistente (base sugerida de 4 px, múltiplos de 4), raios e bordas reutilizáveis, hierarquia de títulos e tamanhos relativos. Layout compacto no desktop e alvos confortáveis para toque. Valores de tokens são ponto de partida, não métrica de uso comprovada.
- Componentes devem prever estados padrão, hover, foco, ativo, desabilitado, loading, vazio, sucesso, erro e falta de permissão. Usar HTML semântico antes de ARIA; não transmitir estado só pela cor. Mensagens PT-BR acionáveis, sem stack trace, sem revelar recursos privados.
- Preferir um conjunto pequeno de componentes com contrato tipado (botões, inputs, menus, diálogos, abas, árvore, editor, notificações). Não instalar biblioteca de design por moda; justificar custo, licença, a11y e manutenção. Não usar HTML arbitrário de conteúdo nem componentes que executem scripts importados.

## 3. Responsividade e acessibilidade

Usar Grid/Flexbox, unidades relativas, dimensões fluidas e media/container queries quando apropriadas [S5]. Breakpoints guiados pelo conteúdo; matriz inicial de verificação 320, 375, 768, 1024 e 1440 CSS px, orientação retrato/paisagem e zoom 200%/400%. Ajustar em testes, não tratar largura como detecção de dispositivo. Evitar scroll horizontal da página; tabelas, código e documentos bidimensionais podem ter rolagem interna apropriada.

Objetivo obrigatório: WCAG 2.2 AA nas jornadas centrais [S6], incluindo contraste de texto normal 4,5:1, grande 3:1, contraste não textual relevante 3:1; reflow em 320 CSS px salvo exceções normativas; foco visível e não encoberto, navegação por teclado, nomes acessíveis, ordem de foco, diálogo com retorno de foco, alternativas a arrastar, alvos de pelo menos 24×24 CSS px ou exceções do critério 2.5.8; preferir 44×44 para ações táteis quando viável. Testar com leitor de tela e teclado; ferramenta automatizada isolada não comprova conformidade. Avisos críticos anunciados de forma não invasiva. Não capturar atalhos reservados do navegador; oferecer alternativa por menu.

## 4. Fluxos e segurança de UX

- Navegação: identificar conta/cofre/pasta atual, árvore apenas com objetos autorizados, abas revalidadas ao trocar escopo e após revogação. Breadcrumbs, contagens e sugestões não podem revelar ancestrais ou itens privados.
- Editor: feedback distinguindo rascunho, salvamento e persistência confirmada; preservar alterações ao receber HTTP 409, oferecer comparação e recuperação segura, nunca sobrescrever automaticamente. Não anunciar salvo antes do servidor confirmar. Não armazenar conteúdo privado em cache persistente de navegador; qualquer estratégia de recuperação persistente exige ADR de segurança/privacidade.
- Importação/exportação: mostrar destino, escopo, permissões, prévia de conflitos, progresso real, cancelamento se suportado e relatório verificável. Não expor arquivo gerado sem reautorização.
- Gestão de acesso: mostrar papel efetivo e concessões herdadas, impacto de revogação/movimento, confirmação de ação destrutiva, prevenção de escalada no backend. Não confundir esconder botão com autorização.
- Markdown/visualizadores: renderização sanitizada, links seguros, nada de HTML ativo, scripts ou imagens remotas automáticas. Erros de arquivo e preview preservam original. Títulos e conteúdo escapados. Não substituir autorização por cache, nem antecipar recursos de ADR pendente.

## 5. Desempenho percebido e real

Usar divisão de bundles por funcionalidade, carregamento preguiçoso de leitores pesados, listas grandes virtualizadas após medição, debounce/cancelamento de consultas antigas, paginação no servidor e respostas de tamanho controlado. Não guardar dados privados em service worker/CDN/cache compartilhado. Assets estáticos versionados podem ser cacheados; conteúdo autorizado segue no-store. Preferir feedback imediato a skeletons longos ou animações artificiais. Não comprometer journal, locks, validação ou revogação para reduzir latência.

Referências externas de boa experiência Core Web Vitals [S7]: LCP até 2,5 s, INP até 200 ms e CLS até 0,1 no percentil 75, separados mobile/desktop. São metas de referência UX, não resultados do Cianita nem SLO de servidor já contratado. Em laboratório self-hosted, medir jornadas autenticadas (login, árvore, abrir/salvar, busca, import/export), com dados sintéticos, cache frio/quente, rede, dispositivo, corpus, SHA e configuração registrados. Medir p50/p95 da API e recursos; INP de campo exige interações reais ou amostra controlada e não equivale a TBT/Lighthouse. Definir orçamento por jornada e host de referência antes de release; nenhuma coleta de conteúdo ou chamada externa obrigatória.

## 6. Gate de design em PRs

| Área | Evidência mínima para mudança afetada |
| --- | --- |
| Layout/tema | Capturas próprias com dados sintéticos em mobile/desktop, temas e zoom, comparação visual e ausência de overflow indevido |
| Interação | Testes de teclado, foco, leitor de tela conforme jornada, toque, estados de erro/vazio/loading |
| Segurança | Testes negativos de UI + backend, XSS, cache, revogação, concorrência e rascunho conforme impacto |
| Performance | Antes/depois com mesmo ambiente/corpus, bundle e métricas de jornada; explicar regressões |
| Manutenção | Componentes/tokens reutilizados, TypeScript, testes unitários reais e E2E, docs/changelog atualizados |

Testes não executados devem ser marcados explicitamente. Design responsivo não substitui isolamento nem integridade. Ver [regras do produto](../REGRAS_DO_PRODUTO.md), [padrões de código](../DESENVOLVIMENTO/PADROES_DE_CODIGO.md), [DoD](../DESENVOLVIMENTO/DEFINICAO_DE_PRONTO.md), [editor](../ARQUITETURA/EDITOR_E_INTEROPERABILIDADE.md) e [matriz de acesso](../SEGURANCA/MATRIZ_DE_ACESSO.md).

## 7. Referências externas consultadas em 07/12/2026

- S1: [Obsidian Help — Tabs](https://help.obsidian.md/tabs).
- S2: [Obsidian Help — Sidebar](https://help.obsidian.md/sidebar).
- S3: [Obsidian Help — File explorer](https://help.obsidian.md/plugins/file-explorer).
- S4: [Obsidian Help — Ribbon](https://help.obsidian.md/ribbon).
- S5: [MDN — Responsive web design](https://developer.mozilla.org/en-US/docs/Learn_web_development/Core/CSS_layout/Responsive_Design).
- S6: [W3C — WCAG 2.2](https://www.w3.org/TR/WCAG22/).
- S7: [web.dev — Core Web Vitals](https://web.dev/articles/vitals) e [fundamentação dos limiares](https://web.dev/articles/defining-core-web-vitals-thresholds).
- S8: [Obsidian Developer Documentation — Theme guidelines](https://docs.obsidian.md/Themes/App%20themes/Theme%20guidelines) (CSS variables e organização de temas como referência conceitual, sem reutilizar implementação).

## Complemento internacional e móvel

WCAG 2.2 (edição outubro de 2023) foi publicada como ISO/IEC 40500:2025 ([W3C](https://www.w3.org/WAI/news/2025-10-21/wcag22-iso/)); objetivo AA, não certificação. Cliente Android futuro mantém identidade e estados do workspace adaptados ao toque e TalkBack, não WebView nem cópia de layout desktop. [MOB-01–05](../MOBILE/CLIENTE_ANDROID.md).


## Direção de interação local r4

O [contrato de seleção de cofres e menus](SELECAO_DE_COFRES_E_MENUS.md) detalha a navegação inicial, ações contextuais separadas e histórico. A página inicial deve ser o catálogo, não uma nota reaberta. Reutilizar tokens, autorização e journal existentes. Implementação local não altera gates de release.

## Diretriz de produto local r5

O [contrato Meu espaço e workspace](MEU_ESPACO_E_WORKSPACE.md) estabelece duas experiências. A entrada autenticada gerencia cofres com seleção, lista/grade, ações rápidas e pesquisa por nome; o workspace mantém a composição r3. Não fundir interfaces nem reintroduzir a home r4. Os requisitos de acessibilidade, temas e identidade permanecem; sem paridade declarada com terceiros.

## Refinamento r12

Aplicar [Leitura Markdown e iconografia r12](LEITURA_MARKDOWN_R12.md), incluindo dimensões semânticas, propriedades, callouts e tabela com reflow. Revalidar CSS real em temas e densidades; não declarar conformidade integral por ensaio sintético.

## Refinamento r13 — vigente

A exigência do mantenedor é uma única escala de iconografia funcional para todos os contextos: 18 CSS px na base padrão, sem glyphs de fonte como ícones. Não confundir a caixa visual de SVG com alvo clicável. A árvore começa recolhida; o grafo não recusa um cofre pela quantidade de notas. [Contrato r13](NAVEGACAO_E_ICONOGRAFIA_R13.md). Os objetivos de WCAG 2.2 AA e referências brasileiras permanecem; sem certificação.

## Consolidação r26 — vigente

Ler [CIANITA-DS-002 v0.3](PADROES_DESIGN_WEB_V03.md). Referências por domínio: Obsidian principal/integral em notas e workspace; Google Drive integral em gestão de arquivos, pastas e cofres; Standard Notes complementar em notas, sem prevalecer sobre Obsidian. Material/Carbon/Fluent são fundamentos auxiliares. Não copiar marca, ativos ou código. Preservar tokens atuais, contratos r11–r25 e decisões recentes. Propostas de biblioteca, fontes, densidade, cores e layout não autorizam refatoração. O contrato [r25/r26](LEITURA_CONTEXTUAL_R25.md) exige a seta de título discreta em hover/foco, visível no toque/híbrido, sem reflow. A pesquisa [v0.2 original](../PESQUISA/CIANITA_PADROES_DESIGN_WEB_V02_ORIGINAL.md) permanece histórica, não normativa.
