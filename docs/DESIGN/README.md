# Design System — Cianita

**Escopo:** fundação própria da tarefa 00A (RP-02/RP-03/RP-05), para login e workspace existentes; não homologa o MVP. A implementação e as especificações devem evoluir no mesmo PR. O [padrão normativo de interface](PADROES_DE_INTERFACE.md) prevalece sobre a pesquisa e descreve os gates. A [ADR 0014](../DECISOES/0014-fundacao-design-system.md) registra a decisão e suas consequências.

| Nota | Fonte de verdade |
| --- | --- |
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
