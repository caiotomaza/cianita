# Design System — Cianita

> **Regra vigente desde a R41.** Siga o [fluxo local](../../LEIA-ME-LOCAL.md) na pasta original e exclusivamente na stack `cianita`. Procedimentos anteriores de cópia, stacks paralelas e empacotamento são históricos. ZIP e hash externo somente sob solicitação explícita.

**r37:** [perfil e pesquisa do Meu espaço](PERFIL_E_PESQUISA_R37.md) — substitui alinhamento r18; perfil lateral e menu de conta; design system preservado.

**r36:** [login e sessão](LOGIN_R36.md) — escolha marcada, rodapé de links e revisão/ambiente reais.

**r35:** [retomada de workspace e histórico](RETOMADA_WORKSPACE_R35.md) — preserva Design System e acrescenta estado de navegação por cofre.

**Refinamento r34:** [progresso e histórico da fila](IMPORTACAO_E_FEEDBACK_R33.md#refinamento-r34); demais contratos r33 inalterados.

**Contrato r33 vigente:** [importações e feedback](IMPORTACAO_E_FEEDBACK_R33.md). Substitui posição antiga dos avisos e confirmações redundantes de importação, inclusive exemplos históricos da v0.3; demais contratos permanecem.

**Complemento r32:** [contorno Lista/Grade](CONTORNO_LISTA_GRADE_R32.md): borda de controle uniforme, divisor único, raio externo 6 px e ícones inalterados; alvos e foco preservados. Não altera tokens globais.
**r31:** [barra de endereço de arquivos](BARRA_DE_ENDERECO_R31.md) complementa breadcrumb e navegação do workspace; prazo de 5 s específico.

**Escopo:** fundação própria da tarefa 00A (RP-02/RP-03/RP-05), para login e workspace existentes; não homologa o MVP. A implementação e as especificações devem evoluir na pasta original. PRs e referências CI são históricos. O [padrão normativo de interface](PADROES_DE_INTERFACE.md) prevalece sobre a pesquisa e descreve os gates. A [ADR 0014](../DECISOES/0014-fundacao-design-system.md) registra a decisão e suas consequências.

| Nota | Fonte de verdade |
| --- | --- |
| [Padrões web v0.3](PADROES_DESIGN_WEB_V03.md) | Guia consolidado r26, normas, decisões, contratos e critérios de teste; pesquisa original preservada |
| [Navegação e iconografia r13](NAVEGACAO_E_ICONOGRAFIA_R13.md) | Ícones uniformes, abertura de pastas e mapa mental escalável |
| [Leitura Markdown r12](LEITURA_MARKDOWN_R12.md) | Leitura editorial, propriedades, callouts e dimensões SVG |
| [Interações r11](INTERACOES_R11.md) | Avisos temporários, lixeira única, movimentação e alinhamento |
| [Interações r8](INTERACOES_R8.md) | Grupos, inspeção administrativa, perfil e editor contínuo |
| [Meu espaço e workspace r5](MEU_ESPACO_E_WORKSPACE.md) | Contrato vigente de entrada, gestão de cofres, workspace, armazenamento e configurações |
| [Seleção de cofres e menus r4](SELECAO_DE_COFRES_E_MENUS.md) | Página inicial, ações de cofre/árvore, editor, histórico e importação |
| [Identidade visual r3](IDENTIDADE_VISUAL.md) | Marca aplicada, paleta e composição local |
| [Fundamentos visuais](FUNDAMENTOS_VISUAIS.md) | Identidade, hierarquia e tipografia |
| [Design tokens](DESIGN_TOKENS.md) | Papéis semânticos, temas e valores |
| [Componentes](COMPONENTES.md) | Controles ativos e contratos futuros |
| [Layout e responsividade](LAYOUT_E_RESPONSIVIDADE.md) | Painéis, largura, reflow e navegação |
| [Acessibilidade](ACESSIBILIDADE.md) | Critérios, limitações e auditoria |
| [Usabilidade e interação](USABILIDADE_E_INTERACAO.md) | Estados reais e fronteiras de autorização |
| [Desempenho frontend](DESEMPENHO_FRONTEND.md) | Medidas e orçamento por jornada |
| [Testes visuais](TESTES_VISUAIS.md) | Evidências sintéticas e regressão |
| [Estudo de design systems](../PESQUISA/ESTUDO_DESIGN_SYSTEMS.md) | Pesquisa não normativa, fontes e licenças |

Código: [tokens.css](../../resources/css/tokens.css), [app.css](../../resources/css/app.css), [App.vue](../../resources/js/App.vue), [componentes](../../resources/js/components), [preferências](../../resources/js/features/preferences/theme-preference.ts). Não replicar a especificação em módulos paralelos. Para Android, consultar [gate próprio](../MOBILE/CLIENTE_ANDROID.md).

A tarefa 00A não ativa grupos, pastas, busca textual, anexos, leitores, preview, restauração ou ACL granular. As tarefas 05–19 devem usar esta fundação, implementar suas jornadas reais e ampliar evidências; 19/24 exigem auditoria integrada antes da alpha. A situação de teste e integração deve ser consultada no SHA e CI do PR, não inferida desta nota.

## Refinamento vigente

Aplicar [interações r7](INTERACOES_R7.md): geometria retangular, administração integrada, autosave versionado e mapa mental por cofre em aba independente.

A [r13](NAVEGACAO_E_ICONOGRAFIA_R13.md) prevalece sobre escalas de SVG e limites do grafo documentados em revisões anteriores.

- [Leitura e referências r15](LEITURA_E_REFERENCIAS_R15.md): anexos no corpo, links para documentos/títulos e iconografia textual.
- [Importação e propriedades r14](IMPORTACAO_E_PROPRIEDADES_R14.md): estrutura vazia e fallback de navegador, complementado pela r15.

- [Abertura de notas r16](ABERTURA_DE_NOTAS_R16.md): leitura sem flash da origem, estados pendentes e falhas.

- [Edição e importação r22](EDICAO_E_IMPORTACAO_R22.md): edição interpretada por trechos, cópia por bloco e grupo central de cinco controles; complementa r16/r19 e preserva r20.

- [Leitura inline r23](LEITURA_INLINE_R23.md): edição no fluxo, rolagens independentes e alinhamento à esquerda; prevalece sobre a interface r22.

- [Leitura editorial r24](LEITURA_EDITORIAL_R24.md): largura padrão 81ch, código com quebra visual e foco lateral afastado; complementa r23.

- [Leitura contextual r25](LEITURA_CONTEXTUAL_R25.md): contrato normativo de menu interpretado, títulos recolhíveis e geometria de código; complementa r23/r24.

- r26: [guia consolidado v0.3](PADROES_DESIGN_WEB_V03.md) e [contrato de títulos](LEITURA_CONTEXTUAL_R25.md#refinamento-r26); preserva r25, não adota candidatos de pesquisa automaticamente.
