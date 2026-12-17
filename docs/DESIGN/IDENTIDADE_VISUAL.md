# Identidade visual — revisão local r3

**Estado:** implementada no código-fonte local; aprovação estética e homologação integral pendentes. O redesenho aplica a pesquisa `desing.md` fornecida pelo mantenedor, a [pesquisa versionada](../PESQUISA/ESTUDO_DESIGN_SYSTEMS.md) e o [Design System](README.md). A revisão não altera o escopo funcional, permissões, dados, formato Markdown ou licença.

## Marca e cores

O [símbolo SVG](../../public/brand/cianita.svg) reutiliza a proposta geométrica azul já apresentada no projeto, com quatro faces e as cores #3191BD, #9FDEF2, #53B8DD e #17618C. A fonte recebida não contém um arquivo final aprovado de logotipo; portanto, esta é uma aplicação da proposta conhecida, não uma identidade homologada. A marca combina o símbolo e o nome Cianita; aparece no login, barra do workspace, telas de gestão, estado vazio e favicon. O Docker inclui explicitamente o SVG em sua allowlist. Nenhum asset externo é necessário.

A revisão r3 neutraliza os fundos para aproximar a composição editorial da referência apresentada pelo mantenedor; preserva o acento da fundação 00A: azul de destaque #3857A8 no claro e #A5B9FF no escuro, superfícies neutras, estados semânticos e contrastes especificados. As cores do símbolo são exclusivamente da marca, não uma substituição dos papéis de interface.

## Aplicação

- [Entrada CSS](../../resources/css/app.css) importa tokens, fundação, refinamento do workspace e estilos de autenticação/gestão. Usa escala de 4px, raios discretos, controles nativos e fonte local do sistema. Não há gradientes decorativos nem cards como estrutura principal.
- [AppIcon](../../resources/js/components/AppIcon.vue) contém desenhos SVG lineares locais; ícones acompanham rótulos ou nomes acessíveis. Seleção tem fundo, marca lateral ou borda superior, não só cor.
- Login e gerenciamento têm cabeçalho próprio, formulários e espaçamento coerentes. Biblioteca única com pastas e notas, pesquisa alternável, ferramentas recolhíveis, abas e status discretos; largura ajustável, rolagem independente no desktop, reflow no mobile. Modo dividido utiliza o espaço disponível. Referências carregadas da API aparecem em painel contextual recolhível; dados indisponíveis não são inventados. Diálogos nativos para criar cofre/nota, com foco inicial, Escape e retorno de foco; confirmações de descarte e ações críticas permanecem nativas.
- Transições de pressão e entrada breves, apenas decorativas, sem interpolar cores do tema. Movimento reduzido desativa os efeitos. Não se introduzem fontes remotas, biblioteca de ícones, telemetria ou novas dependências.

## Evidências

Consultar [relatório r3](../DESENVOLVIMENTO/ENTREGA_VISUAL_LOCAL_R3.md) e [testes visuais](TESTES_VISUAIS.md). As capturas r3 executam os componentes e lógica Vue reais adaptados a um harness local com API simulada. Não são capturas do Laravel/Docker em execução. Não declarar homologação WCAG, build Vite ou funcionamento Docker apenas com esse ensaio.
