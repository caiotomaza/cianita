# Entrega local r5 — Meu espaço e workspace

**Data:** 12/12/2026 (America/Fortaleza). **Fonte:** Cianita-Local-r4.zip, SHA-256 `05b4416f4c730a80153f8ef1dc8d8c13e6046846dbb22959bbaa0caf5c9aaff1`. **Alvo:** `cianita-local-2026-12-12-r5`, cópia isolada. Nenhuma ação GitHub/Codex, commit, CI remota, deploy ou release. Ver [contrato de interface](../DESIGN/MEU_ESPACO_E_WORKSPACE.md), [AGENTS](../../AGENTS.md), [instalação](../../LEIA-ME-LOCAL.md).

## Implementado nesta cópia

- Substituição da home r4 por gerenciador de cofres com barra de pesquisa, seções, criação/importação, lista/grade, seleção, hover/foco, menus e acesso explícito ao workspace r3. Abertura não restaura nota automaticamente.
- Renomear com `tree_version`; compartilhar/exportar por rotas existentes; grupos e administração respeitam acesso. Favoritos/recentes/layout por conta no navegador. Menus de cofre, pasta, nota e editor distintos. Configurações pesquisáveis, ajuda e conta em diálogos. Perfil com iniciais. Sem marcas/ativos externos.
- `GET /api/space/trash` filtra notas arquivadas por ACL, limite de 100 cofres, 50 notas por cofre e 100 no resultado, marca parcial; restauração usa POST versionado existente. Lixeiras individuais continuam disponíveis. Não é exclusão de cofres/pastas.
- `GET /api/space/usage` contabiliza titularidade e mede bytes lógicos do Markdown confirmado/legado via metadados de objetos regulares privados. Limite 1000 objetos por consulta; resultado parcial explícito. Não contabiliza espaço físico ou aplica cotas. Não modifica notas ou histórico.
- Corrigido teste de integração de camadas CSS para exigir personal-space.css, acrescentados quatro testes unitários de preferências e dois testes Feature de isolamento/contagem/restauração. Sem alterar schema, migrations, lockfiles, Compose, Dockerfile, journal de escrita, contratos de backup ou licença. Backend novo demanda ensaio real.

## Validações e evidências

| Ensaio | Resultado | Limite |
| --- | --- | --- |
| `npm test` (Node 22.16.0) | 68/68 aprovados | Testes JavaScript/TypeScript sem dependências do runtime Laravel |
| Chromium 144.0.7559.96 | 58 verificações aprovadas, nenhum erro de página observado | Vue local 3.5.13, transformação auxiliar de script setup e compilador runtime; HTTP simulado; não versão Vue travada/Vite |
| PHP 8.4.24, `php -l` | 192 arquivos sem erro sintático | Não prova execução Laravel ou PostgreSQL |
| TypeScript estrito | sem diagnósticos no script App.vue extraído e módulos TS, com stubs Vue | Não equivale a vue-tsc do projeto/templates |
| Medição de objeto privado | 8 verificações aprovadas | PHP CLI com método real DurableMarkdown::size e adaptador mínimo de Storage; não Laravel/DB |
| Feature PersonalSpaceTest | 2 testes adicionados, não executados | Dependências Laravel/Composer e PostgreSQL indisponíveis |
| Build Docker, migração, login e E2E integrado | NÃO EXECUTADOS | Daemon Docker, Composer, vendor e node_modules de projeto indisponíveis; não inventar sucesso |
| Cotas, restore e homologação | BLOQUEADOS | Implementação parcial e ausência de integração real |

A primeira suíte r5 apresentou uma falha na lista esperada de camadas CSS; corrigida para exigir a nova camada. O primeiro ensaio temporário de TypeScript extraiu App.vue para App.ts, colidindo com app.ts apenas no diretório auxiliar; renomeado para App-check.ts e repetido, sem diagnósticos. Não houve alteração por esses motivos nos contratos do backend. Logs, capturas e JSON saneados em `.artifacts/`; fixtures do navegador não são dados reais e não fazem parte do runtime. Nenhuma configuração pessoal foi empacotada. O verificador de estrutura foi aplicado diretamente aos arquivos da cópia (sem Git), sem colisões de caixa ou namespaces divergentes; os oito links históricos de relatórios copiados para .artifacts foram corrigidos sem alterar seus resultados.

## Limites e retomada

A revisão não é a Alpha homologada. Cota real por usuário, avatar, favoritos sincronizados, operações de cofres/pastas em massa, lixeira de cofres, acervo documental, leitores PDF/DOCX/XLSX, MFA, importação/exportação integral, restore integrado e atualização entre builds seguem pendentes. A tela de armazenamento mede bytes lógicos, não capacidade física. A importação Markdown continua limitada a 256 itens, 4 MiB por lote e 1 MB por nota; falha de escrita pode resultar em cofre parcial. Histórico de conteúdo é do titular. Não prometer equivalência total com aplicativos externos.

Próxima validação em instância nova de laboratório: executar INICIAR.cmd, conferir build Vite/Compose, migrations, login, criação de dois usuários, ACL/revogação, criação/rename, import/export e lixeira, versões, contagem de bytes, teste de acesso parcial e recuperação. Executar `PersonalSpaceTest` e regressão completa com PostgreSQL real, e tratar divergências. Implementar cota transacional antes de declarar recurso concluído. Não atualizar por cima de instalação anterior, não apagar volumes. O iniciador cria projeto e segredos novos; preserve os dados da instalação anterior. Relatório de continuação obrigatório no pacote local. Nenhum teste de produção, publicação ou remoto autorizado.
