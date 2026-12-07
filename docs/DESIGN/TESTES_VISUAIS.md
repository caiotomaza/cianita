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
