# Desempenho frontend

A fundação importa CSS local via Vite, usa fontes do sistema e componentes Vue existentes; nenhum CDN, pacote UI, ícone remoto ou coleta de telemetria. Assets estáticos versionados; dados de sessão permanecem no-store conforme backend. Não introduzir service worker, cache privado persistente, pré-busca de escopo não autorizado ou estado de sucesso antes de gravação.

O ensaio [interface.mjs](../../tests/browser/interface.mjs) mede, em uma execução sintética, tempo observado de login, abertura e salvamento de nota (do início da ação até condição observável de UI), volume de assets versionados decodedBodySize/transferSize e quantidade de recursos na navegação. Cronometragem inclui polling/runner; não é p95, não mede o tempo de servidor isoladamente nem reproduz NAS. Build Vite registra tamanho dos bundles no job frontend; consultar saída do mesmo SHA.

Metas de referência externas: LCP <= 2,5s, INP <= 200ms, CLS <= 0,1 no p75 de campo (web.dev/vitals). Não inferir resultado de campo a partir de headless, transferSize ou TBT. Antes da alpha comparar builds no mesmo runner/corpus, cache frio/quente, rede e viewport, registrar CPU/RAM, p50/p95 e erros com amostra adequada. Antes da estável definir host/corpus/objetivo do operador e repetir em host autorizado. Sem cotas ou SLO inventados.

Revisar tamanho incremental de JS/CSS, dividir leitores pesados somente quando implementados, cancelar respostas obsoletas e paginar/virtualizar após evidência. Nenhuma otimização pode reduzir isolamento, confirmação de gravação, journal ou recuperação.
