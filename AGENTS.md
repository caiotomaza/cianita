# Diretrizes do projeto Cianita

Estas regras orientam contribuições humanas e agentes de desenvolvimento.

## Fluxo de branches

- `main`: código promovido para produção; **não enviar commits diretos**.
- `develop`: linha de integração das funcionalidades ainda não lançadas.
- `feat/<resumo>`, `fix/<resumo>`, `refactor/<resumo>`, `docs/<resumo>`, `chore/<resumo>`, `test/<resumo>` e `ci/<resumo>`: branches curtas criadas de `develop`.
- Abrir pull request para `develop` com testes e revisão. Promover `develop` para `main` somente por PR de release, após critérios de qualidade e operações de rollback definidas.
- Não reescrever histórico compartilhado, não forçar push e não mesclar código com CI falhando.
- **Após merge confirmado em `develop`:** verificar integração e checks no SHA correto, então excluir a branch curta local/remota. Preferir a opção nativa do GitHub **Automatically delete head branches**; sua configuração e a limpeza das branches antigas estão pendentes na [issue #9](https://github.com/caiotomaza/cianita/issues/9). Não excluir a branch em caso de PR apenas fechada ou merge pendente.
- Commits no padrão Conventional Commits, **descrições em português**: `feat: adiciona criação de cofres`, `fix: valida acesso por cofre`.

## Identidade e pesquisa de produto

- Apresentar a Cianita como plataforma independente de gestão de conhecimento e acervos Markdown self-hosted. Não descrevê-la como clone, versão web ou derivação de produto de terceiros. Preservar referências técnicas de interoperabilidade, fontes de pesquisa, atribuições, licenças e histórico.
- Usar [pesquisa comparativa](docs/PESQUISA/ESTUDO_OBSIDIAN.md) e [proposta de UX](docs/PESQUISA/PROPOSTA_UX_CIANITA.md) como referências não normativas. Não copiar código, ativos, marcas ou identidade visual de terceiros; não presumir paridade de funções ou aprovação de requisitos/ADRs. Toda adoção deve seguir requisitos, permissões, recuperação e testes do projeto.

## Arquitetura e regras

- Monólito modular Laravel com apresentação Vue/TypeScript. Não criar microsserviços antes de haver necessidade real.
- Organizar regras de domínio fora dos controllers quando crescerem: serviços/actions, FormRequests, policies e testes. Evitar abstrações desnecessárias.
- PostgreSQL armazena metadados; Markdown vive em armazenamento privado e é o formato portável. Nunca servir diretamente `storage/app/private`.
- **Toda operação** por cofre deve verificar vínculo e autorização no backend, inclusive importação, exportação, pesquisa, anexos, jobs e webhooks.
- Não inventar migração automática entre cofres Obsidian e Cianita: escrever testes de ida-e-volta antes de afirmar compatibilidade.
- Garantir proteção contra path traversal, symlinks indevidos, SSRF, uploads perigosos e XSS ao manipular Markdown e anexos.
- Encriptação, chaves, tokens, senhas e dados de notas não podem aparecer em logs, commits ou issues.
- Evitar comandos destrutivos em volumes (`docker compose down -v`, `docker volume prune`, operações sem backup).
- SQLite é usado na suíte rápida de Feature; testes unitários de regras não devem depender do banco sem necessidade. Validar também PostgreSQL real na CI e implantação antes de release.

## Entrega

- Atualizar [CHANGELOG.md](CHANGELOG.md), seção [Não lançado], em toda entrega real; registrar incompatibilidades, migrações e referências conhecidas. Rever `docs/` no mesmo commit lógico, sem alterações artificiais.
- Preservar RF/RNF canônicos; novos CX e D01–D08 da [baseline candidata](docs/BASELINE_ERS_001.md) não são aprovação de escopo.
- Testes unitários reais para regra alterada, mais Feature/integração/E2E conforme risco; documentação/configuração sem regra testável: justificar unitário N/A e validar links, IDs e configuração. Registrar SHA, ambiente, fuso, comando e resultado; não inventar aprovação.
- Documentar limitações com clareza; não declarar componentes ou funcionalidades prontas se forem apenas planejadas.
- Executar testes de PHP, build/TypeScript, CI e verificação do contêiner.
- Mudanças em armazenamento e migrations precisam de avaliação de backup, reversibilidade, impacto de migração e testes de falhas.
- Não publicar o software como produção antes de implementar e testar um backup/restauração consistentes.
- Consultar `CONTRIBUTING.md`, `SECURITY.md`, `docs/ARCHITECTURE.md` e `docs/ROADMAP.md`.
