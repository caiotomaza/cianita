# Entrega local r37 — Perfil e pesquisa do Meu espaço

**Estado:** experimental, não homologada. ID `2026-12-16_10-02-59__feat__perfil-pesquisa-r37`; 2026-12-16T10:02:59.917117-03:00 (America/Fortaleza). Baseline adotada `Cianita-Local-r36(1).zip`, SHA-256 `9798ca14b1686015fc78cab131d6dcf69ed4753dd0e001f353937280da9bee17`, idêntico ao arquivo externo `Cianita-Local-r36.zip.sha256` salvo anteriormente. CRC e caminhos do ZIP verificados antes da extração segura; baseline original preservada. Nenhum deploy, operação GitHub, alteração de instância física, dados, rotas, migrations, dependências, infra ou licença.

## Análise e implementação

A R36 tinha pesquisa alinhada à borda de `.space-main` e três controles de conta no cabeçalho, além de contador de cofres e atalho de armazenamento duplicado no rodapé. O mantenedor aprovou explicitamente a substituição dessa organização pela R37. As fontes locais incluem guia v0.2 e v0.3 (hashes idênticos às cópias originais no ZIP R36), regras permanentes e segurança; os documentos R26 do Projeto são históricos frente à baseline R36. Foram consultados os contratos relevantes, design system, regras do repositório, código, testes e padrões de segurança/recuperação. Sem pesquisa ou auditoria normativa externa nesta tarefa.

- `SpaceProfileMenu.vue`: avatar privado autorizado ou iniciais, nome, SVG de três pontos; botão integral de perfil com estado expandido, clique/toque, foco, Escape, fechamento externo e listeners removidos na desmontagem. Menu acima com Configurações, Ajuda e feedback, Sair. Ajuda abre o diálogo já existente: não há novo sistema de envio de feedback. Logout mantém formulário POST, CSRF, guardas de importação/ocupação/rascunho e handler original.
- `App.vue`: remove controles da conta no cabeçalho e o contador/atalho do rodapé; preserva a seção Armazenamento, a filtragem e o editor do cofre. `app.blade.php` fornece a revisão pelo mesmo helper de apresentação do login r36, evitando rótulos obsoletos em Sobre/Ajuda. Não altera lógica de backend.
- `personal-space.css`: grade do cabeçalho alinhada ao eixo do painel (50% da largura externa desktop; 100% até 48rem), perfil abaixo da navegação rolável, painel de ações acima, tokens semânticos e SVG existentes. Em viewport estreito a barra lateral ocupa a mesma região de grid da área principal e sobrepõe temporariamente a fila de importação, para manter o menu acessível. Preservadas as ações de importação; validar esse caso real em laboratório.
- `AGENTS.md`, documentação canônica, RPD v1.5, contrato [DS-SPACE-37](../DESIGN/PERFIL_E_PESQUISA_R37.md), changelog, README, versão e manifesto: precedência sobre r18 registrada, histórico preservado. A R37 usa apenas identidade visual da Cianita, sem copiar ativos da referência.

## Validação efetiva

| Comando/ensaio | Código | Resultado |
| --- | --- | --- |
| `npm test` | 0 | **182/182 aprovados**, 7 novos. Exercitam handlers extraídos em DOM controlado e contrato de markup/CSS, não o runtime Vue/Laravel. Uma asserção nova de escape de namespace PHP falhou na primeira tentativa; a expressão de teste foi corrigida para verificar o literal real, sem mudar o contrato. |
| `python3 -B scripts/check_repository_structure.py` | 0 | Estrutura aprovada no gate local. |
| `python3 -B -m unittest discover -s tests/probes -p test_repository_structure.py` | 0 | 7 testes aprovados. |
| `node:module.stripTypeScriptTypes` e compilador Vue auxiliar 3.5.13 | 0 | Sintaxe dos scripts TS modificados e compilação auxiliar dos templates de perfil/cabeçalho/navegação aprovadas; não substitui vue-tsc, Vite ou versão bloqueada. |
| `ast.parse` dos três scripts Python afetados | 0 | Sintaxe aprovada. |
| `npm ci --offline --ignore-scripts --engine-strict` | 1 | Dependência vue-tsc não está no cache; nenhuma instalação externa realizada. |
| `npm run build` | 127 | Falhou: vue-tsc indisponível, Vite não executado. |
| `python3 -B tests/probes/space_layout_r11.py` | 1 | Chromium não inicia: binário /usr/lib/chromium/chromium ausente. Sem verificação geométrica visual ou captura real. |
| `python3 -B scripts/backup_schema.py` | 1 | Falha herdada, 14 migrations, SHA-256 248ff593fb9247500e5a11686df55dd2b254fb6d34f9148f23dc598b73935f98; mesmo resultado reproduzido na R36. |
| `python3 -B -m unittest discover -s tests/probes -p 'test_*.py'` | 1 | 31 testes; 1 erro de contrato de recuperação e 1 skip, reproduzidos também na R36. |
| `python3 -B scripts/validate_local.py --full` | 1 | Gate bloqueado por recuperação herdada, build sem dependências e ferramentas PHP/Composer indisponíveis. |
| PHP lint, Pint, PHPUnit, Docker/PostgreSQL/Redis/HTTP e E2E visual real | — | Não executados por falta de runtime/dependências. Teste `tests/browser/space-profile-r37.py` preparado para laboratório. |

## Limites e reversão

Não se alega homologação, inspeção visual real, validade de build completo ou funcionamento integrado da conta/logout. Reexecutar build e E2E do perfil com dois temas, diferentes tamanhos, nome longo/foto/sem foto, importação ativa, foco e teclado no ambiente isolado do mantenedor. Manter backup/restore e gates P0/P1 bloqueados. Não corrigir schema/recuperação fora do escopo visual nem enfraquecer seus testes. Preservar R36 e volumes; usar cópia descartável separada para teste e não apagar volumes. Este é ZIP de código e documentação, não backup da instância.
