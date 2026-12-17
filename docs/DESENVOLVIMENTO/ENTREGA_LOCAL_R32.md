# Entrega local r32 — contorno Lista/Grade

**Estado:** experimental, não homologada. Baseline `Cianita-Local-r31.zip`, SHA-256 `8c46b28c932cc24b418b890d38a6e86926f585dc75c0eaf4403a3612af6ccdff`, conferido contra checksum externo; extração isolada e CRC aprovados. ID `2026-12-15_12-07-12__fix__contorno-lista-grade-r32`, fuso America/Fortaleza.

## Análise e execução

Pedido: corrigir irregularidade visual das bordas arredondadas do seletor Lista/Grade. [Contrato DS-CTRL-32](../DESIGN/CONTORNO_LISTA_GRADE_R32.md). A r31 foi adotada como origem de desenvolvimento por ser a última entrega disponível; não implica adoção operacional. Identificada composição de fundo quadrado recortado pelo pai com `overflow:hidden`, e divisor decorativo de outra regra. Não é falha demonstrada do SVG. O print não revela zoom/DPR ou raster original do monitor. Corrigidas as bordas individuais, divisor único e raios externos, mantendo SVG, sem biblioteca ou alteração global. Ajuste de fundo ativo de 25% para 20% de acento para contraste da borda. Alvo de toque 44px, foco interno e semântica de grupo; lógica de preferência e Atualizar preservadas. Nenhuma mudança em backend, dependências, licença, banco, Docker, volumes ou armazenamento.

As quatro fontes independentes (design v0.2/v0.3, regras permanentes e segurança) foram comparadas com as cópias canônicas da r31: igualdade byte a byte. Preservadas. Consulta dirigida aos contratos, regras, docs, fontes e testes aplicáveis; não reauditoria semântica integral ou verificação das edições comerciais das normas. Nenhum acesso remoto de código, GitHub, Codex ou deploy.

## Verificações reais

Linux isolado, Node v22.16.0, Python 3.13.5, Chromium 144.0.7559.96. Dados sintéticos.

| Comando | Exit | Resultado |
|---|---:|---|
| `npm test` | 0 | 145/145 aprovados |
| `python -B scripts/check_repository_structure.py` | 0 | aprovado |
| `python -B -m unittest discover -s tests/probes -p test_repository_structure.py` | 0 | 7/7 aprovados |
| `python -B tests/probes/space_toggle_r32.py /tmp/cianita-r32-screens /usr/bin/chromium` | 0 | 96 combinações de tema/DPR/viewport/estado; 48 sequências de foco; 1 ensaio forced-colors; menor contraste da borda 3,195:1. CSS/SVG reais com DOM sintético. |
| `python -B tests/probes/space_layout_r11.py` | 0 | 20 combinações, 140 asserções geométricas |
| `npm run build` | 127 | falhou: vue-tsc não instalado; não chegou a Vite |
| Vue integrado/Windows/HTTP, PHP, PostgreSQL, Redis, backup/restore e acessibilidade integral | — | não executados; dependências e ambiente integrado indisponíveis; alteração de interface não encerra gates anteriores |

Durante o desenvolvimento, a primeira asserção de igualdade de cores detectou que `border-inline-start:0` redefinia também a cor calculada do lado sem borda; substituído por `border-inline-start-width:0`, sem mudar a asserção. Contraste da mistura anterior de 25% no escuro calculado em aproximadamente 2,84:1; ajuste de 20% confirmado por ensaio. Capturas sintéticas guardadas em evidências, sem conteúdo do mantenedor. O navegador renderizou CSS real e SVG extraído de AppIcon.vue, não o componente Vue compilado. Não declarar paridade visual no Windows ou conformidade WCAG integral. Teste T04 pendente. Não usar dados importantes. Reversão: retornar ao ZIP r31 em ambiente isolado, sem substituir volumes ou APP_KEY.
