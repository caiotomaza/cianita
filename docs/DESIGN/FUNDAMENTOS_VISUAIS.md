# Fundamentos visuais

**DECIDIDO:** interface de trabalho sóbria e compacta, conteúdo primeiro, marca própria e contraste funcional. A cor de acento azul é escolha original da Cianita, não uma identidade de terceiro. Evitar gradiente decorativo, sombras fortes, animações gratuitas e cards como estrutura do workspace. Login pode ter um único formulário central; não é landing page.

| Uso | Regra inicial (CSS px na fonte padrão de 16 px) |
| --- | --- |
| UI | 14/20, sistema local |
| Editor fonte Markdown | 16/26, monoespaçada local |
| H1–H6 | 32/40; 24/32; 20/28; 18/24; 16/24; 14/20 |
| Metadados | 13px, mesma família UI, sem reduzir a legibilidade |
| Leitura | 72ch aproximados, ajustes 60/72/88ch |

A UI usa system-ui/sans-serif; código e textarea usam ui-monospace com fallbacks locais. O editor atual é texto Markdown, não preview tipográfico; futura leitura renderizada deve utilizar família UI e hierarquia sem alterar os bytes. A escolha de fontes do sistema evita arquivos redistribuídos, CDN, requisições adicionais e revisão de licenças sem benefício medido. Inter Variable e JetBrains Mono continuam alternativas condicionadas a necessidade, licença e avaliação de leitura em PT-BR. Não copiar fontes, marcas ou ícones de terceiros.

Priorizar rótulos textuais claros. Ícones funcionais futuros devem ter desenho linear consistente, tamanhos 16/20/24px e licença verificada; o símbolo geométrico existente é decorativo, com aria-hidden. Não criar pacote de ícones até haver uso real.

Implementação: [tokens](DESIGN_TOKENS.md), [componentes](COMPONENTES.md). A legibilidade prolongada precisa de avaliação com usuários e tecnologia assistiva; os valores são padrões iniciais, não prova de redução de fadiga.
