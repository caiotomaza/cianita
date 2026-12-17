# Entrega local r20 — proteção individual de notas

Baseline r19 SHA-256 `08007087de6f18badb8446d7ab10256bf6c64cf23465058d3a61dcdb898d93c4`, verificada e preservada. Execução `2026-12-14_09-50-41__validacao__r20` em 2026-12-14T09:50:41.860899-03:00, Linux isolado, Node v22.16.0, PHP 8.4.24. Nenhum acesso remoto, GitHub, Codex ou deploy. Experimental, não homologada.

## Implementação

[ADR 0019](../DECISOES/0019-protecao-individual-notas.md) e [contrato visual](../DESIGN/MEU_ESPACO_E_WORKSPACE.md#proteção-da-nota-r20). Migration aditiva, model casts, controlador de proteção, rota limitada, guards no journal e nas rotas de conteúdo/derivados. Readiness exige novas colunas. Controles SVG e diálogo nativo, estado sem corpo para nota protegida, reler estado após sucesso ou falha. Preservados lockfiles, licença, dados, ACL anterior e arquitetura. Escolha: desbloqueio persistente global por titular, não sessão temporária; proteção Markdown somente, não criptografia nem impedimento de exclusão. Títulos e anexos separados mantêm ACL. RF-04/05/08, RNF-01/02/03/08/10/12; não promover estados de homologação.

## Evidências

- `npm test`: 109 aprovados, 0 falhas, código 0. Primeira tentativa: 5 falhas de fixture sem os novos refs; fixture atualizada, novos cenários de proteção; execução final aprovada. Testes do SFC com transporte controlado, não aplicação real.
- `php -l` nos diretórios app/bootstrap/config/database/routes/lang/tests: 214 arquivos, código 0.
- `typescript.transpileModule` scripts App.vue/AppIcon.vue: sintaxe aprovada; não é typecheck Vue ou build.
- `npm run build`: falhou antes da compilação, código 127, vue-tsc ausente; build não executado.
- `php artisan test --filter=NoteProtectionTest`: código 255, vendor/autoload.php ausente; testes HTTP não executados.
- `python scripts/check_repository_structure.py`: código 1, requer git ls-files e ZIP não tem repositório; estrutura comparada diretamente com baseline.
- Docker, PostgreSQL/Redis, migrations, concorrência integrada, E2E, auditoria e backup/restore: não executados, runtime/dependências indisponíveis. Não registrar schema fictício nem habilitar descarte físico.

## Operação e reversão

Instância nova isolada; não reaproveitar volumes ou APP_KEY nem executar migrations em instância com dados importantes. Manter ZIP r19 e seus volumes preservados. Proteção não revoga cópias previamente entregues; não protege host/backup/arquivos separados. Testar fluxos com dados sintéticos, validar restauração antes de promover.
