# Contorno do seletor Lista/Grade — r32

**Estado:** decisão de refinamento visual implementada; validação de CSS isolada, não homologação integral. Requisito local DS-CTRL-32.

O mantenedor identificou irregularidade aparente nas curvas e na espessura das bordas do seletor Lista/Grade em Meu espaço. O print é evidência de percepção visual, não medição do raster nem comprovação do DPR/zoom. O código r31 usava contorno arredondado com `overflow:hidden` no pai, fundos quadrados nos botões e divisor decorativo em outra folha CSS. Esse arranjo introduz recorte de fundo junto às curvas e contraste desigual entre contorno e divisor. O SVG não é bitmap: não trocar a biblioteca, aumentar glifos ou engrossar traços para corrigir o contorno.

## Contrato

- Seletor segmentado com borda nativa sólida de 1 CSS px em `--border`, inclusive divisor único, sem sobreposição ou recorte do fundo por contorno arredondado do pai. Raio externo `--radius-6`; quinas internas retas. Cada segmento pinta seu próprio fundo e contorno; somente o primeiro desenha a fronteira compartilhada.
- Preservar identidade, largura nominal de 90 CSS px, altura compacta de 34 CSS px, ícones SVG existentes de 18 CSS px com traço 2 no viewBox 24 e estados de lista/grade. Alvo de 44 CSS px de altura em viewport estreito ou ponteiro coarse. Sem alterações no ícone Atualizar, outras barras, persistência ou lógica de navegação.
- Fundo ativo mantém a mistura do acento com painel, ajustada de 25% para 20% para obter contraste da borda de pelo menos 3:1 nas superfícies ensaiadas. Preservar `aria-pressed`, nomes e ação; grupo acessível e foco interno perceptível. Em alto contraste usar cores de sistema para distinguir seleção.
- Consolidar regras do seletor em `resources/css/personal-space.css`; não criar sobrescritas concorrentes para o mesmo contorno. Nos controles segmentados futuros, aplicar a mesma regra de uniformidade de borda, sem redesenhar componentes existentes fora do escopo.

## Aceite

DS-CTRL-32-T01: borda uniforme 1px, sem fresta/divisor duplo, raio externo 6px, interno 0; ambos estados e temas. T02: preservar dimensões SVG, alvos, foco, ausência de overflow, DPR 1/1,25/1,5/2, toque e viewport estreito. T03: contraste de borda >=3:1 na superfície e no segmento selecionado e distinção no forced-colors. T04: alternância e persistência na aplicação compilada sem regressão. T01–T03 ensaiados no CSS/SVG real com DOM sintético; T04 depende de build Vue/HTTP e teste manual no Windows. Ver [entrega](../DESENVOLVIMENTO/ENTREGA_LOCAL_R32.md).
