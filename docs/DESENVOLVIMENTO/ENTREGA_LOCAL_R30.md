# Entrega local r30 — correção de compilação do editor

**Estado:** experimental, não homologada. **ID:** `2026-12-15_11-47-50__fix__build-r30`. Fuso America/Fortaleza. Baseline r29 SHA-256 `c7a175654372dd492ad7ffac4c39751663853a29bc458d554b11a719ad5861a9`; corresponde ao checksum recebido e ao ZIP usado no laboratório. CRC e caminhos verificados antes da extração isolada.

## Análise

O log Windows enviado pelo mantenedor confirma Docker Compose v5.8.1 e falha em `npm run build` na etapa frontend do Dockerfile, após `npm ci`. Diagnóstico reproduzido no log do mantenedor (não executado por este agente no Windows): `resources/js/App.vue(1855,210): error TS2367: This comparison appears to be unintentional because the types '"read" | "split"' and '"source"' have no overlap.` Build exit 2; Compose exit 1. A inicialização não chegou à etapa de iniciar PostgreSQL/Redis. O iniciador já preparou a configuração privada da r29; preservá-la. Não é falha do Docker Desktop nem dos lockfiles identificada nesse log.

Causa: o componente `RenderedNote` está dentro de `<section v-if="previewMode !== 'source'">`; o compilador Vue/TypeScript já restringe o tipo para `read | split`. A comparação repetida introduzida na r29 é inalcançável neste ramo. A expressão de autorização precisa permanecer. A correção é delimitada a remover a comparação redundante, sem alterar o contrato editorial, permissões ou estado.

## Implementação

- `resources/js/App.vue`: `:editable="canEdit && !readingOnly && !conflict"` dentro da guarda externa existente. Leitura e Dividido preservados, Origem continua sem o painel. Busy, bloqueio individual, conflito e mapeamento permanecem. Não remover `vue-tsc` ou reduzir strictness.
- `tests/frontend/rendered-edit.test.mjs`: ajustar a asserção estrutural anterior para exigir a guarda externa e o binding interno no mesmo trecho. Preservar as demais asserções. `tests/frontend/editor-mode-parity.test.mjs`: regressão explícita contra repetição da comparação no painel interpretado. São verificações de fonte, não teste de navegador ou compilador.
- Documentação de continuidade e manifesto sincronizados. Fontes permanentes externas vigentes comparadas byte a byte com suas cópias canônicas, preservadas. Sem alteração de PHP, migrations, Dockerfile, Compose, lockfiles, licença ou expurgo. Não houve GitHub, Codex, deploy nem acesso ao PC. ERS original e textos integrais de normas comerciais não disponíveis para auditoria; não houve revisão semântica integral nesta correção pontual.

## Validação

Ambiente isolado Linux, Node v22.16.0, Python 3.13.5. Docker/Composer indisponíveis.

| Comando | Exit | Resultado |
|---|---:|---|
| `npm test` após primeira alteração | 1 | 135 aprovados, 1 falha: teste estrutural ainda exigia a expressão redundante. |
| `npm test` após ajuste do teste | 0 | 136/136 aprovados. |
| `python -B scripts/check_repository_structure.py` | 0 | Estrutura local aprovada. |
| `python -B -m unittest discover -s tests/probes -p test_repository_structure.py` | 0 | 7/7 aprovados. |
| `timeout 25s npm ci --engine-strict --no-audit --no-fund --fetch-retries=0 --fetch-timeout=12000` | 124 | Interrompido pelo timeout; dependências incompletas. |
| `npm run build` | 127 | vue-tsc indisponível; Vite não executado. A correção da causa identificada ainda não foi comprovada por compilação. |
| `python -B scripts/backup_schema.py` | 1 | Bloqueador anterior confirmado: 14 migrations, contrato ausente. |
| PHP/Laravel, PostgreSQL/Redis, Docker, HTTP, E2E, restore | — | Não executados nesta sessão; código backend preservado. |

## Próximo gate e recuperação

Reexecutar iniciador em pasta nova com ZIP r30 e SHA-256 verificado. O Dockerfile mantém build completo obrigatório; se falhar, registrar a saída e não promover. Não reutilizar a configuração da r29 em outra versão, nem remover volumes ou regenerar chaves existentes. Validar editor interpretado em Leitura/Dividido, bloqueios e conflito com dados sintéticos. Reversão de código: preservar r29 em sua pasta, não substituir arquivos de uma instância existente. A28-01 e demais bloqueadores da auditoria continuam abertos; a r30 resolve apenas a causa estática identificada, com validação integrada pendente.
