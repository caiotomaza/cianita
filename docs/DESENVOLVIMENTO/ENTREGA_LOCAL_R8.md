# Entrega local r8 — 13/12/2026

ID: `2026-12-13_10-27-55__validacao__pacote-local-r8`. Fuso America/Fortaleza. Base: Cianita Local r7 (ZIP fornecido). Sem GitHub/Codex, sem acesso à máquina do mantenedor. Implementação parcial verificada em ambiente isolado, não release Alpha homologada.

## Resultado

- Cards e diálogo de membros sobre GroupService/Policies existentes, convites, papel e inspeção administrativa de metadados separada e auditada.
- Fotos privadas de perfil; fallback de iniciais. Validador PNG, publicação atômica no volume e rota de leitura autorizada.
- Editor contínuo por linhas e movimentação, origem integral e autosave/versão r7. Nenhuma segunda representação de persistência.
- Contrato de recuperação de grupos atualizado para `admin-inspect`. Sem novas migrations, alterações de lockfiles ou Dockerfile. Preservados AGPL, marca e configurações.
- Documentação, AGENTS, changelog e riscos atualizados. [Contrato r8](../DESIGN/INTERACOES_R8.md).

## Evidências reais

| Verificação | Resultado |
| --- | --- |
| `npm test` (Node, testes JS/TS puros) | 78/78 |
| Chromium com Vue runtime e respostas/HTML sintéticos | 31/31, sem erros JS registrados |
| `php tests/probes/profile_avatar_probe.php` | 13/13 |
| PNG gerado por canvas no Chromium e validado pelo PHP | 2.375 bytes aceitos |
| `php -l` nos PHP de app/bootstrap/config/database/routes/tests | 194/194 |
| `tsc --strict --noEmit --target ES2022 --module esnext resources/js/features/workspace/continuous-editor.ts` | exit 0 |
| Novos testes Feature de inspeção e fotos | Escritos, não executados |
| `npm run build`, PHPUnit completo, Docker, PostgreSQL, backup/restore | Não executados; ferramentas/dependências indisponíveis |

Foi corrigida uma regressão de CSS após inspeção visual (regra genérica de flex nos links dos cards); novo ensaio verifica a grade e largura do título. Controles de papel ajustados e retestados. Dados sintéticos, não são capturas de instância real do usuário. Logs, resultados e imagens estão em `.artifacts/` sob o mesmo ID. O ensaio visual monta componentes Vue reais com transpilação de laboratório, não usa Vite/Blade real. Contratos PHP novos não foram homologados.

## Limites e próximos gates

Editor contínuo não é renderização rica integral; seleção multilinha por origem integral. Admin pode ver metadados de todos os grupos, mas não notas ou alterar grupos sem papel próprio. Sem avatar próprio de grupo. Fotos ainda não contabilizadas na métrica Markdown/cota. Backup pareado deve ser validado com fotos. Não usar dados importantes, não atualizar volumes antigos sem backup testado. Extrair ZIP em pasta independente, seguir [instalação local](../../LEIA-ME-LOCAL.md). Não afirmar funcionamento integral sem build, execução e testes reais. Próxima ação: build e jornadas em Docker isolado; teste de revogação/ACL, fotos e restauração. Nenhuma release publicada.
