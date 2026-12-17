# Entrega local r26 — 15/12/2026

Baseline `Cianita-Local-r25.zip`, SHA-256 `174f0ecb8a209e695082b1ce30003a9276091668f86533c2b4490ebdc71d5f5e`, conferida e preservada. Execução `2026-12-15_11-02-39__validacao__r26`, fuso UTC−03:00. Estado experimental, não homologado. Sem GitHub/Codex, deploy ou acesso ao host.

## Analisar e planejar

A seta em `.md-heading-fold` da r25 tinha visibilidade constante. O botão é filho de `.md-source-block`, ocupa 24 × 24 px no gutter e tem controle semântico de expansão. Alterar somente sua opacidade em condições de mouse preciso/hover, preservando área de hover, foco e toque. A pesquisa de design v0.2 propõe escala de ícones, fontes, paleta, largura, nomes de tokens e composição divergentes da r25. Conciliar sem substituir padrões aprovados ou instalar dependências.

## Implementação e decisões

- `resources/css/workspace.css`: ocioso em mouse preciso sem coarse, seta invisível; hover no título/alvo ou foco visível revela. Sem mudar componente Vue, hierarquia, fonte ou dimensões. Toque/híbrido com ponteiro coarse é exceção deliberada para preservar operabilidade. Não requer animação.
- `docs/PESQUISA/CIANITA_PADROES_DESIGN_WEB_V02_ORIGINAL.md`: cópia byte a byte da fonte recebida. `docs/DESIGN/PADROES_DESIGN_WEB_V03.md`: revisão integral conciliada, mantém referências, critérios e separação entre padrões adotados e candidatos; preserva CSS/tokens reais. Complementa fontes com documentação pública Standard Notes e Drive. Recálculo de contraste da paleta real; não auditoria de componentes.
- Contratos, AGENTS, índice, requisitos, guia, testes, riscos e changelog atualizados. Sem alterar outros aspectos de UI, schema, backend, lockfiles, licença, backup ou expurgo. Menções remotas de registros antigos não autorizam acesso.

## Validação

| Comando | Saída | Resultado |
|---|---:|---|
| `npm test` | 0 | 129 aprovados, 0 falhas |
| `python -u tests/probes/heading_fold_r26.py` | 0 | 16 cenários; 160 verificações de CSS/DOM sintético |
| `python -u tests/probes/reading_menu_r25.py <Vue global local>` | 0 | 8 cenários; 172 verificações do componente/menu/colapso/código; transporte sintético |
| `npm run build` | 127 | bloqueado: vue-tsc ausente |

Os probes usam Chromium, CSS real, conteúdo sintético, temas claro/escuro e 320/768/1440/1920 px; não equivalem a build ou E2E integral. A prova de toque é emulada; não há homologação de dispositivo híbrido real, zoom ou leitor de tela. Normas e fontes R01–R41 são herdadas da pesquisa, sem auditoria integral. Somente a visibilidade do controle mudou em código operacional. A edição interpretada e recuperação mantêm lacunas r25; Docker, PostgreSQL, HTTP, auditoria de dependências e restore não executados. Não usar como única cópia de dados importantes.

## Reversão

Usar a instância de laboratório r25 preservada. Não apagar volumes nem regenerar APP_KEY. [Guia consolidado](../DESIGN/PADROES_DESIGN_WEB_V03.md) · [Contrato](../DESIGN/LEITURA_CONTEXTUAL_R25.md).

Verificação documental: 43 referências numeradas, links relativos existentes, cercas balanceadas, fonte original preservada byte a byte. Nenhum arquivo operacional fora de `workspace.css` alterado.
