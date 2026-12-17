# Entrega local r34 — Progresso e histórico de importações

**Estado:** experimental, não homologada. Baseline adotada r33, SHA-256 `30bbdaa12a28f7cfdb79d7a81458249c5b23f9f5ee220d4a76da81861d31002a` conferido contra arquivo externo. CRC, caminhos e extração isolada verificados. ID `2026-12-15_13-25-52__fix__progresso-importacao-r34`, America/Fortaleza, 2026-12-15T13:25:52.490761-03:00. Sem GitHub, Codex, deploy, alterações no host ou volumes.

## Analisar → planejar → implementar

O mantenedor confirmou funcionamento de arraste/importação na r33 e relatou dois defeitos: o caminho corrente modificava a altura do painel a cada arquivo e uma segunda importação apagava o histórico ainda visível. As capturas recebidas foram usadas como referência, não incluídas no pacote. A leitura dirigida consultou AGENTS, regras permanentes v1.1, padrão de segurança, design v0.2/v0.3, contratos da fila, requisitos, ADR de portabilidade, índices, scripts/configurações, código e testes pertinentes. Cópias canônicas do design v0.2/v0.3, regras v1.1 e segurança eram idênticas aos anexos antes da mudança. Não foi reauditoria integral.

Causa: `executeImport` compunha `row.detail` com índice/caminho; `ImportPanel` alternava progresso por requisição com total de arquivos, e `startImportBatch` atribuía `makeImportRows(jobs)` a toda a lista. A r34 extrai `importRowProgress`, mantém percentual por arquivos processados do total da pasta, sem caminho, e barra contínua. Limita a 99% enquanto a pasta está em execução; conclusão exige confirmação. ZIP apresenta bytes reais do envio, depois validação indeterminada. Diagnósticos terminais permanecem, incluindo caminhos de recusas já existentes (não exibidos durante envio). CSS usa números tabulares; demais dimensões, cores e controles preservados. `appendImportRows` acrescenta linhas e retorna somente o lote novo (referências reativas), sem reprocessar histórico. Novos lotes expandem o painel e invalidam temporizadores; após o último sucesso, 5 s para minimizar e outros 15 s para fechar. Falhas anteriores/atuais ficam até fechar manualmente, sem avisos repetidos por falhas antigas. Encerrar a sessão limpa histórico quando observada perda de autenticação; histórico não persistido. Sem enfileirar novas seleções durante lote ativo, como r33. Nenhuma alteração de API, PHP, migrations, lockfiles, stack, licença ou infraestrutura.

## Testar → validar

Ambiente Linux x86_64, Node v22.16.0, TypeScript Version 5.8.3, Chromium 144.0.7559.96. Dados exclusivamente sintéticos. Logs e evidências em `.artifacts/`.

| Verificação | Saída | Resultado |
|---|---:|---|
| `npm test` | 0 | 163/163 aprovados; 6 novos testes de regressão. |
| `tsc --noEmit --strict --target es2022 --lib ES2022,DOM,DOM.Iterable --module esnext --moduleResolution bundler --allowImportingTsExtensions resources/js/features/vaults/import-{queue,transport}.ts` | 0 | Aprovado, módulos isolados. |
| Scripts setup App/ImportPanel extraídos em cópia temporária com stub Vue r33 e `tsc --noEmit --strict --target es2022 --lib ES2022,DOM,DOM.Iterable --module esnext --moduleResolution bundler --allowImportingTsExtensions --skipLibCheck vue-stub.d.ts js/App.script.ts js/components/ImportPanel.script.ts` | 0 | Aprovado, diagnóstico limitado, não verifica SFC/template. |
| `python -B tests/probes/import_progress_r34.py` | 0 | 36 combinações de tema/viewport/DPR, 282 atualizações por combinação, dimensões estáveis. CSS real e textos gerados pelo módulo TS em DOM sintético, não Vue/HTTP. |
| `python -B scripts/check_repository_structure.py` | 0 | Aprovado, gate local. |
| `python -B -m unittest discover -s tests/probes -p test_repository_structure.py` | 0 | 7/7 aprovados. |
| `npm ci --offline --ignore-scripts --no-audit --no-fund` | 1 | Falhou: ENOTCACHED vue-tsc 3.3.14. |
| `npm run build` | 127 | Falhou: vue-tsc indisponível, Vite não iniciou. |
| Docker, PostgreSQL, Redis, E2E real, homologação e backup/restore | — | Não executados; Docker e dependências ausentes, bloqueadores anteriores mantidos. |

## Aceites, decisões e bloqueadores

Percentual por quantidade de arquivos processados (não bytes totais da pasta) é escolha de implementação para evitar oscilação e contagem fictícia; inclui recusas já processadas, estado final discrimina falhas e confirmações. O ZIP mede bytes multipart; 100% transferido não significa gravado. Fases sem medição real não inventam porcentagem. Histórico é somente da janela do painel na aba: se o usuário iniciar nova importação antes de fechar, itens anteriores continuam visíveis; após fechar, começa novo histórico. Falhas não desaparecem automaticamente. Preservadas regras de parada segura, ACL, erros críticos, limites e temporizadores. Ensaio em Windows ainda necessário para confirmar o build e os casos integrados; não alegar correção visual na aplicação inteira com teste sintético. Retomar r33 preservada em laboratório isolado se houver regressão; sem excluir volumes nem dados. RPD v1.2 distribuída byte a byte igual à canônica. Não alterar escopo restante da auditoria.
