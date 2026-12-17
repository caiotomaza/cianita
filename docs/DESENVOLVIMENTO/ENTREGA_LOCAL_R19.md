# Entrega local r19 — barra de navegação do cofre

Baseline `Cianita-Local-r18.zip`, SHA-256 `25798279b8e9823c543077d161922d95e39ae9b2c5fbd07996ff4d293c03957a`, conferido e preservado; pacote cumulativo, versão em execução no host não confirmada. Execução `2026-12-14_09-44-14__validacao__r19`, 2026-12-14T09:44:14.427168-03:00. Linux isolado; Linux-6.18.64-x86_64-with-glibc2.41; v22.16.0; Chromium 144.0.7559.96 built on Debian GNU/Linux 13 (trixie). Sem GitHub/Codex, deploy ou acesso ao computador do mantenedor. Experimental, não homologada.

## Alteração e critérios

`resources/js/App.vue`: ordem DOM casa, arquivos, pesquisa, mapa, alternância; mesmos handlers, rótulos e estados. `resources/css/workspace.css`: grid simétrico local com grupo central; largura efetiva é máximo entre preferência e mínimo dos controles, sem alterar alvos/ícones. `resources/css/interaction-r6.css`: mesmo mínimo no grafo, mantém reserva da faixa de abas. No recolhimento, duas ações permanecem disponíveis e cabem; largura mínima passa a 73 CSS px em desktop e 101 CSS px em toque. A escolha de aumentar essa largura em vez de reduzir alvos evita corte e mantém interação. Nenhuma alteração nas notas, ACL, armazenamento, banco, dependências, licença ou dados. Requisitos relacionados: RF-08, RF-18 e RNF-09, sem alterar seu estado de homologação. Contrato: [Meu espaço e workspace](../DESIGN/MEU_ESPACO_E_WORKSPACE.md#barra-de-navegação-do-cofre-r19).

## Verificações

- `npm test`: 104 aprovados, zero falhas, código 0.
- `python tests/probes/library_toolbar_r19.py`: 140 cenários, 1424 asserções aprovadas, código 0; 320–1920 CSS px, claro/escuro, mouse/toque, estados aberto (3 larguras), recolhido e grafo. Markup derivado do SFC e CSS real, sem montagem Vue ou execução dos handlers. Verifica ordem, geometria e presença dos handlers, não a jornada integrada.
- `python tests/probes/space_layout_r11.py`: 140 asserções em 20 cenários, código 0; preserva o ajuste r18.
- Não executados: build completo Vue/Vite, Docker, Laravel/PostgreSQL/Redis, E2E, auditorias e recuperação. Dependências e runtime indisponíveis. Nenhuma alteração de servidor a validar especificamente nesta tarefa; gates de integração/recuperação anteriores permanecem.

Reversão: preservar r18 e volumes; testar r19 em instância independente. Não apagar dados nem fazer upgrade implícito.
