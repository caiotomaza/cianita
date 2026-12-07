# Estudo de design systems — síntese original

**Natureza: pesquisa não normativa.** 07/12/2026. Fonte interna: pesquisa do mantenedor desing.md (dezembro de 2026), [proposta UX](PROPOSTA_UX_CIANITA.md) e [estudo Obsidian](ESTUDO_OBSIDIAN.md). Nenhuma captura, trecho de código, ícone, fonte ou tema de terceiros foi incorporado. As escolhas próprias aceitas estão na [ADR 0014](../DECISOES/0014-fundacao-design-system.md) e [índice normativo](../DESIGN/README.md).

## Referências de design e limites

| Referência oficial consultada | Aprendizado aplicável | Limite |
| --- | --- | --- |
| [Carbon — espaçamento](https://www.carbondesignsystem.com/building-blocks/foundations/spacing/overview) | Escala consistente de espaços e densidade de interface técnica | Não importar código, marca ou paleta; [repositório Apache-2.0](https://github.com/carbon-design-system/carbon/blob/main/LICENSE) |
| [Fluent 2 — tokens](https://fluent2.microsoft.design/design-tokens) | Separar valores e papéis semânticos, adaptar tema | [Fluent UI MIT](https://github.com/microsoft/fluentui/blob/master/LICENSE) não licencia automaticamente marcas/ativos do site |
| [Atlassian — tokens](https://atlassian.design/foundations/tokens) | Fonte de verdade para decisões reutilizáveis | [Termos/licença do design](https://atlassian.design/license); não incorporar kits ou componentes |
| [Material 3 — Android Developers](https://developer.android.com/develop/ui/compose/designsystems/material3) | Papéis de cor, tipografia, formas e evolução Android | Não importar layout Material no web; página m3.material.io requer JS, usada documentação oficial Android; dependência Android e licenças a verificar no gate móvel |
| [Obsidian Help](https://help.obsidian.md/) | Organização do workspace e fluxos de trabalho | Interoperabilidade de dados, não reprodução visual nem dependência de plugins |

O custo de importar framework visual, fontes e ícones não se justifica para os controles atuais. A opção por fontes do sistema não redistribui arquivos de fonte. Se houver incorporação futura, verificar licença exata de cada ativo, avisos e compatibilidade AGPL; pesquisa não é autorização de cópia.

## Normas e práticas

- [WCAG 2.2](https://www.w3.org/TR/WCAG22/) (edição 05/10/2023 e atualização W3C vigente), também ISO/IEC 40500:2025 na edição 2023 conforme [W3C](https://www.w3.org/WAI/news/2025-10-21/wcag22-iso/): objetivo AA e critérios de contraste/reflow/foco/alvos. [WAI-ARIA APG](https://www.w3.org/WAI/ARIA/apg/patterns/) é guia de padrões de interação, não certificação.
- [ISO 9241-110:2020](https://www.iso.org/standard/75258.html): princípios de interação; [ISO 9241-210:2019](https://www.iso.org/standard/77520.html): processo centrado no usuário. Catálogo ISO consultado, não texto integral.
- ABNT NBR 17225:2025, requisitos de acessibilidade web ([ABNT — lançamento](https://abnt.org.br/lancamento-da-abnt-nbr-17225/), [IFRS](https://cta.ifrs.edu.br/abnt-nbr-17225-2025-acessibilidade-em-conteudo-e-aplicacoes-web-requisitos/)); ABNT NBR 17060:2022 para aplicações e acesso por dispositivos móveis ([NIC.br, participante do grupo de trabalho](https://www.nic.br/noticia/releases/norma-da-abnt-sobre-acessibilidade-para-dispositivos-moveis-torna-a-navegacao-mais-inclusiva/), [Câmara](https://www2.camara.leg.br/a-camara/estruturaadm/gestao-na-camara-dos-deputados/responsabilidade-social-e-ambiental/acessibilidade/normas-da-abnt-1)).
- [ISO 24495-1:2023](https://www.iso.org/standard/78907.html), ABNT NBR ISO 24495-1:2024 ([ABNT Coleção](https://www.abntcolecao.com.br/mpf/grid.aspx), [Câmara](https://www2.camara.leg.br/a-camara/estruturaadm/gestao-na-camara-dos-deputados/responsabilidade-social-e-ambiental/acessibilidade/normas-da-abnt-1)): linguagem simples, útil para instruções e mensagens. Escopo/edições consultados em catálogo e instituições oficiais; avaliação formal de cláusulas não realizada.
- [Core Web Vitals](https://web.dev/articles/vitals): referência de experiência, não evidência de desempenho da Cianita.

A pesquisa propôs paleta azul, fontes Inter/JetBrains, escalas e dimensões. Adotou-se apenas a parte justificada pelos controles atuais: paleta própria com papéis testáveis, UI 14/20, editor fonte 16/26, espaçamento de 4px com 2px de exceção, largura ajustável, estados textuais, temas locais e movimento reduzido. O estudo não comprova contraste do CSS implementado, legibilidade prolongada, conformidade ABNT/ISO ou usabilidade. Esses resultados exigem testes próprios e avaliação posterior.
