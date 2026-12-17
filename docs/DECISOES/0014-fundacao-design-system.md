# ADR 0014 — Fundação visual própria e progressiva

- Estado: **DECIDIDA** quanto à arquitetura visual e tokens iniciais; implementação na tarefa 00A sujeita à CI e revisão do PR. Não altera requisitos/prioridades, não homologa alpha.
- Data: 07/12/2026.
- Contexto: RP-02/RP-03/RP-05, RF-08/18, RNF-09, CX-RF-16–19, CX-RNF-05/06/08, T08/T09. A base tinha navegação Vue, temas por conta e CSS monolítico com paleta e tamanhos dispersos. Pesquisa externa é insumo, não norma.
- Decisão: manter Vue/Vite, CSS semântico em tokens.css importado por app.css, controles HTML nativos e pequeno AppButton, fontes do sistema, paleta própria clara/escura, região principal e painéis recolhíveis com seletores de largura. Login acompanha sistema; preferência de conta apenas no workspace; estado de layout efêmero. Estado visual não altera autorização. Documentar contratos no [Design System](../DESIGN/README.md).
- Alternativas: framework UI completo (custo/lock-in/licenças e duplicação), fontes web empacotadas (peso e atribuições sem benefício medido), cópia de tema terceiro (identidade/licença), gaveta modal/drag completo na fundação (maior complexidade de foco, sem árvore/contexto operacional). Rejeitadas nesta etapa; poderão ser reavaliadas se necessidade e testes justificarem.
- Consequências: visual próprio e escala compartilhada, menor dependência; componentes futuros devem consumir os tokens e demonstrar critérios de acessibilidade. Painéis mobile em fluxo, não gaveta modal; medidas de largura são presets, não drag fino. Fonte do sistema pode variar entre plataformas; sem garantia de ausência de flash antes de JS. Riscos: contraste real, zoom, foco, texto longo, leitores e desempenho precisam de teste.
- Validação: testes de CSS/estados, browser sintético, CI integral; [testes](../DESIGN/TESTES_VISUAIS.md). Auditoria de leitor de tela, zoom real, jornadas 05–19 e carga integrada em 19/24. Não promover matriz para VERIFICADO-LAB sem evidência.
- Reversão: reverter PR por commit em develop via nova branch e CI; sem alteração de banco, storage, backend de autorização, configuração ou licença. Nenhum dado deve ser migrado.

## Refinamento local r12 — 13/12/2026

O mantenedor definiu proximidade com a leitura editorial de referência. Decisão de implementação: preservar paleta/arquitetura, escolher a escala editorial compacta e tokens de dimensão quadrada de [Leitura r12](../DESIGN/LEITURA_MARKDOWN_R12.md); corrigir interpretação do frontmatter e callouts no renderizador em vez de mascará-la no CSS. Não incorporar tema ou ativos de terceiros. Sem schema, dependências ou deploy. Gates de acessibilidade e recuperação permanecem.

## Refinamento local r13 — 13/12/2026

Decisão do mantenedor: mesmo tamanho e estilo SVG em toda a UI. Escolha de implementação: 18 CSS px, viewBox 24 × 24, traço 2. Substitui dimensões por contexto sem alterar alvo de interação, marca, conteúdo ou paleta. A árvore inicia recolhida. [Contrato r13](../DESIGN/NAVEGACAO_E_ICONOGRAFIA_R13.md).
