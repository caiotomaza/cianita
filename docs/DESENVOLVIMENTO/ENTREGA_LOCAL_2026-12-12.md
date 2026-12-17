# Entrega local — 12/12/2026

**Estado: IMPLEMENTAÇÃO PARCIAL, NÃO HOMOLOGADA.** Pacote `cianita-local-2026-12-12-r1`, baseado no arquivo `cianita.zip` fornecido pelo mantenedor. Escopo de trabalho exclusivamente nos arquivos locais; nenhuma operação remota ou GitHub. Esta nota não declara que as alterações foram integradas em develop nem que existe release publicada. As regras e o histórico do projeto continuam preservados para uma integração futura autorizada.

## Diagnóstico e decisões

O ZIP traz a implementação de contas, espaços, grupos, pastas, ACL granular, journal e contratos de recuperação até o core-v8, além de candidatos experimentais e 11 migrations. A fonte incluía `.env` e `.git`; esses itens não foram redistribuídos. O projeto mantém Laravel/Vue/PostgreSQL/Redis/Compose, arquivos originais Markdown e licença AGPL-3.0-only. Nenhuma alteração de schema, dependências travadas ou migrations existentes foi feita nesta entrega. Não houve migração de dados do usuário. O comando Windows é específico de uma nova instância de laboratório e não substitui bootstrap/backup POSIX suportados para o projeto padrão.

A execução do plano v4 exige mais do que reorganização ou alteração de status. Priorizou-se uma jornada de uso local com os serviços existentes, sem criar um segundo motor de autorização ou substituir o journal. A falta do runtime e das dependências impediu comprovar alterações que envolvem persistência, conversores e restauração; por isso, nenhuma nova tabela de acervo ou fila foi improvisada. Os limites numéricos desta entrega são defensivos e provisórios; não são cotas homologadas, RPO/RTO ou capacidade real do host.

## Implementações locais

| Área | Arquivos e comportamento | Limites |
| --- | --- | --- |
| Inicialização Windows | `INICIAR.cmd`, `INICIAR.ps1`, `compose.local.yaml`, `LocalAccountCommand` | Instância exclusiva; Docker Desktop local via npipe; gera segredos e conta sem prompt; recusa configurações e schema divergentes. Não executado em Windows. |
| Compartilhamentos (09) | `SharingController`, página `vaults/sharing`, `GrantService` e `AccessResolver` existentes; concessão por e-mail/grupo conhecido e escopo, revogação e histórico | Logs estruturados de IDs; tabela existente guarda emissor/data/revogação. Não é auditoria persistente integral do ator da revogação. Limite de 200 concessões recentes; audiência de movimentos complexos continua negada. |
| Editor (10) | `KnowledgeController`, modos fonte/leitura/dividido, preview reconstruído por allowlist, conflito e comparação com versão autorizada; `NoteArchiveController` | Rascunho somente em memória; sem CodeMirror avançado, sem recuperação após fechar a aba; preview até 64 KiB, sem imagens externas, HTML ativo ou links clicáveis arbitrários. |
| Referências (11) | Metadados, tags, propriedades, outline candidato e referências/backlinks resolvidos sobre snapshot integral autorizado | Até 64 notas ativas e fonte analisável; escopo parcial ou conjunto inválido retorna indisponível, sem inferência de destinos. Sem reescrita automática no rename, índice persistido ou atualização de links. |
| Pesquisa (17) | POST autorizado, títulos e conteúdo via leitura verificada do journal | Sem FTS/indexador PostgreSQL; até 200 notas, 8 MiB lidos e 50 resultados; parcial explicitamente indicado. Não lê acervo. |
| Portabilidade (18) | Download individual `.md`, importação individual UTF-8 como nota nova via journal, exportação de cofre ativo Markdown em ZIP com caminhos e manifesto verificado | Não é backup. Até 256 itens/4 MiB no export; colisão aborta. Sem importação ZIP, usuário inteiro, subárvore, documentos ou roundtrip homologado. |
| Workspace (19) | Navegação de compartilhamentos/arquivo, pesquisa integrada, leitor, comparação e cartões usando design tokens | Vue completo e interface ainda precisam de build/E2E e acessibilidade verificada. |

### Segurança e integridade

Todas as novas leituras e mutações passam pelo escopo autenticado, `AccessResolver` e o lock de autorização. A prévia usa `MarkdownPreviewCandidate` para reconstruir HTML permitido, sem atributos, destinos executáveis ou rede. Notas são escritas exclusivamente pela API/journal existente. Referências e pesquisa filtram no SQL antes de ler bytes. A exportação valida caminhos, colisões, hashes e manifesto, usa arquivo temporário exclusivo privado e responde sob autorização; revogação impede novos pedidos, não bytes já entregues. Novas rotas permanecem sob sessão ativa, CSRF, no-store, CSP e limite de requisições. O teste de integração adicional cobre concessão/revogação, acesso de terceiros, preview, busca, download, restauração, referências e exportação. São testes escritos, **não executados** nesta sessão.

## Rastreabilidade do roteiro v4

| Tarefa | Situação nesta cópia | Trabalho restante |
| --- | --- | --- |
| R00 | Não executada integralmente | Reproduzir timeout CDP e validar navegador no runtime; sem acesso ao Actions nesta entrega. |
| 09 | Implementação local parcial | Auditoria persistente completa, audiência de movimentos, UX/paginação e regressões PG. |
| 10 | Implementação local parcial | Editor avançado, persistência autorizada de rascunhos, comparação/reconciliação integral e E2E. |
| 11 | Implementação local parcial | Projeções persistentes/reconstruíveis, rename/move e roundtrip. |
| 12 | Pendente | Schema, objetos originais, quarentena, validação de arquivos, limites e backup. |
| 13 | Pendente | Jobs, sandbox operacional isolado, revogação e publicação de derivados. |
| 14–16 | Pendente | PDF.js, DOCX e XLSX conectados ao acervo autorizado, corpus hostil. |
| 17 | Implementação local parcial | FTS PostgreSQL reconstruível e testes de contagens/autocomplete/limites. |
| 18 | Implementação local parcial | Importação/exportação usuário/cofre/pasta, ZIP hostil, manifesto e roundtrip completo. |
| 19 | Implementação local parcial | Workspace completo integrado ao acervo, acessibilidade e testes reais de interface. |
| 20 | Pendente | MFA, recuperação, hardening e auditoria integral. |
| 21 | Implementação local parcial | HTTPS/proxy, worker/scheduler, observabilidade e instalação/upgrade homologados. |
| 22 | Pendente | Backup integral e restauração independente com todo schema, upgrades e perfil local. |
| 23 | Pendente | Auditorias de dependências, SBOM, build/CI reproduzíveis e prova de origem. |
| 23A | Não aplicável a este ZIP | Governança remota não foi alterada; exigência de homologação permanece para release. |
| 24 | BLOQUEADA | T01–T09 integrados, P0/P1 e RP-01–06, Docker/PG/browser/restore. |
| 25 | BLOQUEADA | Preparação candidata após gates; este pacote não é candidata homologada. |
| 26 | Fora do escopo local | Nenhuma tag ou publicação; exigiria aceite e autorização. |

## Verificação nesta sessão

PHP 8.4.24 CLI, Node 22.16.0, Python 3 e TypeScript instalados no executor. Docker, Composer, PostgreSQL e PowerShell indisponíveis; extensões PHP DOM/mbstring/intl/zip/PDO PG ausentes e vendor/node_modules não fornecidos. A tentativa de acessar o registry npm falhou por resolução DNS; `npm ci --offline` falhou por pacote vue-tsc não presente em cache. Assim, não foi possível executar PHPUnit, Pint, vue-tsc/build Vite, teste do iniciador Windows, teste funcional do app ou backup/restore real.

- PHP lint: 185 arquivos de código/teste PHP, nenhuma falha sintática antes da última revisão; a validação final repete o lint.
- `npm test`: 53 testes existentes de funções TypeScript/JavaScript passaram. Não exercitam toda a UI nova.
- Testes Python: estrutura 5/5; backup/formato 13/13; bootstrap 9 aprovados e um pulado por Composer ausente (executados com `CI=false`, sem afirmar CI aprovada). A descoberta conjunta inicial expirou e foi dividida; os resultados individuais são a evidência válida.
- Parser TypeScript real: 15 arquivos/blocos TS sem erro sintático; checagem adicional do script App.vue com declarações mínimas de Vue, não equivalente ao compilador Vue nem à validação do template.
- Estrutura: verificação de colisão de capitalização e namespace PSR-4 com as funções puras do verificador existente; sem checkout Git.

Não houve execução real de Docker, servidor web, migrations, login, ACL em PostgreSQL, testes de restore ou homologação visual. A execução do iniciador pelo usuário deverá ser tratada como ensaio local de dados fictícios. A matriz de homologação histórica não foi promovida artificialmente. **A entrega não completa todas as tarefas do plano e não é uma release pronta para produção.**
