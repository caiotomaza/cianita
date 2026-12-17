# Entrega local r31 — barra de endereço de arquivos

**Estado:** experimental, não homologada. Baseline r30 SHA-256 `edad9dab1f142bd27444a8833d4087dbd87c7b1fe228b34369eef40fc0835ce3` conferido com checksum externo; extração isolada e CRC verificados. Fuso America/Fortaleza; ID `2026-12-15_12-01-20__feat__barra-endereco-r31`.

## Análise, plano e implementação

Solicitação do mantenedor: transformar o breadcrumb do editor em barra de endereço semelhante ao Explorador do Windows, com copiar/colar, Enter apenas para arquivo existente (não pasta), e aviso discreto de 5 s se inválido. [Contrato CX-NAV-31](../DESIGN/BARRA_DE_ENDERECO_R31.md). A r30 apenas exibia segmentos em spans; a ação Copiar caminho lógico montava caminho relativo separadamente. A abertura normal de nota já valida cofre, ID, ACL e rascunho. Reutilizar esse fluxo; não introduzir endpoint de caminho arbitrário, navegação física, troca de cofre ou escrita. Decisões de implementação: caminho relativo e completo, separadores Windows e web, título Markdown sem extensão somente se inequívoco, comparação exata, rejeição de colisão. Aplicar também ao leitor de originais. Aviso transitório próprio não substitui falhas críticas. Fonte de produto permanece Obsidian/Drive/Standard Notes; referência Windows limitada a esta interação explicitamente solicitada.

- `resources/js/features/workspace/logical-path.ts`: contrato de caminho lógico, resolução sem aproximação e compatibilidade com copiar.
- `resources/js/components/LogicalPathBar.vue`: alternância visual, entrada nativa, confirmação, Escape, IME e aviso acessível de 5 s; sem armazenamento persistente do endereço.
- `resources/js/App.vue`: reconsulta projeções autorizadas, resolve ID e reutiliza `selectNote`; detecta perda de acesso ou proteção atual observada. Sem transmitir caminho digitado ao backend. Barra também no leitor de originais.
- `resources/js/features/vaults/transient-notice.ts`: duração opcional, padrão anterior de 15 s preservado. CSS por tokens e ícone existente. `tests/frontend/logical-path.test.mjs`: nove testes novos; inclui transporte controlado e regressão de timer.
- Regras, índice, changelog, requisitos, contratos e checkpoint sincronizados. Quatro fontes independentes de design e regras comparadas por SHA-256 com cópias canônicas; iguais antes da alteração e preservadas. Não houve GitHub, Codex, alterações de PHP, migrations, Compose, lockfiles, licença, volumes ou deploy. Não há auditoria semântica integral neste incremento; ERS original e textos normativos comerciais não verificados integralmente.

## Testes e validação

Ambiente Linux isolado, Node v22.16.0; sem Docker, Composer ou dependências Vue instaladas. Dados exclusivamente sintéticos; nenhum título do print utilizado como fixture.

| Comando | Exit | Estado |
|---|---:|---|
| `npm test` | 0 | 145/145 aprovados (inclui nove novos) |
| `tsc --noEmit --strict --target ES2022 --module ESNext --moduleResolution Bundler --allowImportingTsExtensions resources/js/features/workspace/logical-path.ts resources/js/features/vaults/transient-notice.ts` | 0 | aprovado, somente módulos TypeScript puros |
| `python -B scripts/check_repository_structure.py` | 0 | aprovado |
| `python -B -m unittest discover -s tests/probes -p test_repository_structure.py` | 0 | 7/7 aprovados |
| `npm ci --offline --engine-strict --no-audit --no-fund` | 1 | falhou: ENOTCACHED, pacote vue-tsc ausente no cache |
| `npm run build` | 127 | falhou: vue-tsc indisponível; não chegou ao Vite |
| `python -B scripts/backup_schema.py` | 1 | bloqueador anterior confirmado; 14 migrations, contrato ausente |
| Docker/HTTP real, Laravel/PHPUnit, Redis/PG17, browser E2E, WCAG manual, restore | — | não executados; indisponíveis nesta sessão |

Testes de transporte controlado não são API real nem compilação Vue. A abertura real continua dependente de build integral e ACL no servidor. O caminho é avaliado sobre projeções recém-consultadas, não de forma transacional com abertura: corrida de renomeação/movimentação entre consultas pode alterar o destino lógico; precisa de teste e decisão de contrato de resolução atômica se necessário. Nenhum P0 encerrado. Reversão: preservar pacote e ambiente r30; testar r31 em pasta nova, nunca substituir volumes/APP_KEY. Não usar informações importantes.
