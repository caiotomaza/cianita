# Entrega local r17 — título da aba do navegador

Baseline `Cianita-Local-r16.zip`, SHA-256 `407c385abbaefd1fac83992e81b295b109206a19aff026ebcfaea7cc8cbe88a5`, verificado contra arquivo de hash. Última entrega disponível; instalação no host não comprovada. Original preservado. Execução `2026-12-14_09-28-25__validacao__r17` (2026-12-14T09:28:25.768158-03:00); Linux isolado. Sem GitHub/Codex ou deploy.

## Implementação

Título padrão `Cianita` em todos os templates Blade com título. `browserTabTitle` em `vault-access.ts` deriva o nome de cofre autorizado ou marca; `App.vue` observa o cofre ativo e a sessão, atualiza `document.title` como texto com flush síncrono e restaura a marca ao desmontar. Nenhuma nota, subpasta ou seleção simples altera o título. Configurações/ajuda exibem revisão r17 em vez do r15 obsoleto. Sem mudanças em autorização, schema, dependências, storage ou licença.

## Validação

- `npm test` (Node v22.16.0): 104 aprovados, zero falhas; quatro novos testes (função e asserções de integração estática).
- TypeScript 5.8.3: módulo `vault-access.ts`, código 0; não substitui vue-tsc integral.
- `php -l`: 11 arquivos Blade, código 0; não equivale a compilação Blade.
- Build Vue/Vite, navegador integrado, Laravel/PostgreSQL/Redis, auditoria e backup/restore: não executados; dependências/runtime ausentes. Experimental, não homologada.

Decisão: interpretar pasta aberta como cofre do workspace; subpastas não são workspaces independentes. Páginas gerais e gestão usam somente a marca, o que diminui distinção entre abas; não afirmar conformidade WCAG. Nomes de cofres podem aparecer no histórico da aba por decisão do usuário; sem persistência adicional pela aplicação. Reversão: usar pacote/instância r16 preservados, sem apagar volumes.
