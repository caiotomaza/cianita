# Testes visuais e evidências

## Ensaios da fundação

- npm test: [design-tokens.test.mjs](../../tests/frontend/design-tokens.test.mjs) verifica paletas, fallback CSS, fórmula sRGB e papéis de texto/controle/foco, além de [workspace-ui.test.mjs](../../tests/frontend/workspace-ui.test.mjs) para tema, painéis, precedência de estados e regressões existentes.
- npm run typecheck e npm run build: Vue/TS e bundle real.
- python3 scripts/smoke_browser.py: Chrome/CDP em CI com duas contas descartáveis, login, temas, contraste de tokens e elementos visíveis, foco e ativação nativa Enter/Espaço por teclado, acionamento por toque emulado via CDP, abertura/recolhimento, largura ajustável, filtro, abas, salvar nota sintética e isolamento de preferência. Viewports 320/375/768/1024/1440, orientação geométrica retrato/paisagem, reflow 640/320 e fonte 200%, alvo tátil por dimensão, reduced-motion e recursos HTTP locais.
- CI integral: preservar PHP, PostgreSQL, Docker/Redis e probes de documentos; mudanças de UI não dispensam validação de regressões do núcleo.

O navegador gera PNGs próprios de login vazio e workspace com dados sintéticos em temas e larguras selecionadas; arquivos e manifesto de SHA-256/medidas ficam em .artifacts/evidencias/design-system no runner, fora do Git. Consultar o job Docker do run para hashes e resultados; não capturar credenciais, notas reais, cookies, tokens, URLs de recursos privados ou HTML. A CI pode disponibilizar apenas esse conjunto sintético como artefato de retenção curta. Comparação automatizada de layout/contraste é regressão estrutural, não pixel-diff nem revisão visual humana completa.

Os resultados só valem quando o run no commit exato estiver aprovado. Se qualquer teste falhar, registrar o erro e bloquear merge. Amostra não é certificação WCAG, não substitui leitor de tela ou teste de zoom real do navegador. O toque emulado verifica a ativação no navegador; dimensões de alvo e emulação não substituem uso em hardware físico. Auditoria integrada 19/24 e medidas comparáveis de carga permanecem obrigatórias. Consultar [qualidade](../DESENVOLVIMENTO/TESTES_E_QUALIDADE.md) e [matriz](../MATRIZ_HOMOLOGACAO_ERS.md).

Regressão observada na [primeira CI da PR #46](https://github.com/caiotomaza/cianita/actions/runs/47835018221): contraste transitório no login escuro, 2,54:1. Corrigida a interpolação isolada do fundo; repetir CI integral no SHA corrigido. Não considerar evidências posteriores ao ponto de falha executadas naquela tentativa.

Na [segunda CI da PR #46](https://github.com/caiotomaza/cianita/actions/runs/47835659359), tentativa 1 interrompida na inicialização do Chrome; tentativa 2 confirmou os contrastes do login e workspace nos dois temas, mas falhou na ativação por Enter. Uma reprodução mínima em Chromium 144 descartável demonstrou que keyDown/keyUp sem texto não dispara keypress/click; a sequência CDP com texto de Enter/Espaço produz clique nativo confiável (isTrusted). O ensaio foi corrigido sem trocar o componente por evento sintético ou relaxar a asserção; acrescentado toque emulado e limite de inicialização de 30 s. Revalidar integralmente no novo SHA.

Revisão automatizada da PR #46 identificou sufixo literal de barra invertida no manifesto. A escrita usa quebra de linha real e o ensaio relê JSON, compara o objeto e recalcula tamanho/SHA-256 de cada PNG antes de permitir upload. O artefato da CI 47837306908 não deve ser usado como manifesto válido; sua correção exige novo run.

## Revisão local r2

O ensaio opcional `python tests/browser/visual-fixture.py` usa Chromium e Playwright Python no executor descartável, sem backend. São fixtures sintéticas com CSS/ícones reais e login derivado da view; não é E2E Vue/Laravel. Evidências em `.artifacts/evidencias/`. Ver [relatório r2](../DESENVOLVIMENTO/ENTREGA_VISUAL_LOCAL_R2.md). Os testes integrados já existentes não foram dispensados.

## Revisão local r3

[Relatório](../DESENVOLVIMENTO/ENTREGA_VISUAL_LOCAL_R3.md): Chromium com Vue 3.5.13 instalado no executor, scripts SFC adaptados para setup convencional e templates reais compilados pelo runtime, API sintética em memória. Testes de comportamento frontend e capturas não substituem `vue-tsc`, build Vite, HTTP Laravel ou autorização em PostgreSQL. O ensaio E2E `tests/browser/interface.mjs` foi adaptado às novas regiões; não foi executado nesta revisão.

## Revisão local r5

58 verificações reais de interações e viewport no Chromium com Vue local e API simulada, incluindo home, workspace, menus, temas, configurações, lixeira e leitura. Não é Vite build ou runtime completo. Evidências e limitações em [entrega r5](../DESENVOLVIMENTO/ENTREGA_LOCAL_R5.md).

## Revisão local r12

`tests/probes/reading_layout_r12.py <vue.global.js local> <diretório de evidências>`: CSS real, templates NoteProperties/AppIcon, projeção TS e HTML de prévia sintético em Vue disponível no executor. 24 cenários (6 larguras, 2 temas, 2 DPR) e 144 verificações aprovadas. Não é build Vite, teste integrado de PHP ou certificação WCAG. `tests/frontend/design-tokens.test.mjs` inclui pares de contraste dos callouts. [Entrega](../DESENVOLVIMENTO/ENTREGA_LOCAL_R12.md).

## r13

`python tests/probes/icons_graph_r13.py <vue.global.js local> <diretório>` exercita CSS e templates reais de AppIcon e NoteGraph com Vue local e dados sintéticos: 16 combinações de tema/largura/DPR com 86 instâncias de SVG por combinação, caixas de 18 × 18, viewBox, traço e geometria de paths; 2 ensaios de grafo com 282 nós, zoom, teclado, enquadramento e aviso parcial. 82 verificações aprovadas na execução final. Não é build Vite ou E2E integrado, nem certificação WCAG.
