# Entrega local r25 — 15/12/2026

Baseline `Cianita-Local-r24.zip`, SHA-256 `532f68d0f4725d65452aad48e2ce41fe3f1da6f3321ac87b0d22fe74d1cd5570`, adotada pelo mantenedor e preservada. Execução `2026-12-15_10-50-46__validacao__r25`, fuso UTC−03:00. Linux isolado; sem GitHub/Codex, deploy ou acesso ao host. Estado experimental, não homologado.

## Análise e alterações

Os dois ZIPs privados fornecidos foram inspecionados localmente, sem extração para o projeto: 6 arquivos (2 Markdown) e 286 arquivos (51 Markdown), CRC íntegro. O documento longo tem cinco blocos de prompts sob títulos Markdown comuns; recolhimento é comportamento de visualização, não tipo de dropdown no arquivo. Nenhum conteúdo privado foi incorporado ao projeto ou evidências.

O menu reduzido do modo Leitura não aproveitava as ações existentes no modo Origem. `App.vue`, `RenderedNote.vue` e `rendered-edit.ts` passam a compartilhar transformações com seleção mapeada, guardas de rascunho/ACL e extração por criação seguida de confirmação. `workspace.css` preserva geometria inicial do código e posiciona o controle de colapso. Sem migrations, lockfiles, licença ou backend novos. [Contrato normativo](../DESIGN/LEITURA_CONTEXTUAL_R25.md).

## Validação

| Comando | Saída | Resultado |
|---|---:|---|
| `npm test` | 0 | 129 aprovados, 0 falhas |
| `python tests/probes/inline_reading_r23.py <Vue global local>` | 0 | 12 cenários, 228 verificações |
| `python tests/probes/editorial_layout_r24.py` | 0 | 10 cenários, 228 verificações |
| `python -u tests/probes/reading_menu_r25.py <Vue global local>` | 0 | 8 cenários, 172 verificações |
| `tsc --noEmit --target ES2022 --module esnext --moduleResolution bundler --allowImportingTsExtensions --strict resources/js/features/workspace/rendered-edit.ts` | 0 | módulo puro aprovado |
| `npm run build` | 127 | bloqueado: vue-tsc ausente |

A tentativa inicial do ensaio r25 foi interrompida: a fixture não disponibilizava `crypto.randomUUID`; erro EPIPE após timeout. A fixture foi corrigida com stub determinístico e timeout delimitado; execução final aprovada. Os ensaios usam Vue global local, Chromium, CSS real, conteúdo sintético e transporte simulado. Teste de falha de confirmação da extração preservou a seleção original. Não representa prova da jornada HTTP bem-sucedida.

## Limites e decisões

- Build Vue/Vite bloqueado por vue-tsc ausente (127); Docker, PostgreSQL, HTTP e recuperação não executados.
- Ensaios Vue/Chromium com transporte e clipboard sintéticos; não homologam integração ou equivalência visual integral.
- Seleções ambíguas, atravessando elementos e tabelas complexas não permitem todas as ações; Origem permanece disponível. Realce simples, sem Nova base ou colagem HTML rica.
- Extração em duas notas não atômica; criação pode ser confirmada sem substituir o original. Autorização HTTP integrada e recuperação não verificadas.

Não alterar política de backup/expurgo. Reversão de laboratório: instância independente r24 preservada, sem apagar volumes.
