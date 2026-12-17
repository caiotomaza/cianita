# Entrega local r12 — leitura Markdown e iconografia

- Baseline: `Cianita-Local-r11.zip`, SHA-256 `c6a67c8872bff14795e626aeed5518037ff06fc5e597a225b2d2bf419eca7b17`. Adotada pelo mantenedor, que relatou importação funcionando e forneceu capturas de leitura. ZIP original preservado.
- Execução: `2026-12-13_11-45-21__validacao__r12`; fuso UTC−03:00; executor Linux isolado, PHP 8.4.24 CLI, Node 22.16.0, TypeScript global e Chromium local. Sem acesso à máquina do mantenedor, GitHub, Codex, deploy ou dados reais.
- Resultado: **experimental, não homologado**. Sem mudança de schema, migração, dependências, stack, storage, licença ou regras de autorização.

## Diagnóstico e implementação

O conversor GFM recebia o frontmatter integral e interpretava delimitadores como régua/título setext. O analisador recusava listas inline como tags/fontes, logo não devolvia metadados e o frontend não transformava wikilinks detectados. Callouts eram citações. CSS tinha overrides incompatíveis de dimensões e seletor amplo de SVG do grafo. A leitura usava células mais espaçosas e bordas de controle, sem painel de propriedades antes do corpo.

`MarkdownFrontmatter` separa cabeçalho/corpo e projeta listas planas, sem mutar bytes; `MarkdownMetadataCandidate` reutiliza o parser. `MarkdownPreviewCandidate` usa corpo e reconstrução sanitizada de callouts/tabelas. `KnowledgeController` fornece campo adicional `frontmatter` autorizado. `NoteProperties.vue` apresenta valores escapados, listas, tags, datas e fallback. `App.vue` coloca propriedades antes do conteúdo; preserva modos e metadados de estrutura. CSS e SVG centralizam dimensões proporcionais, tipografia e espaçamento. O grafo distingue canvas e controles. Nenhum ativo do Obsidian incorporado. Referência visual: capturas do mantenedor, sem copiar dados na evidência.

## Resultados reais

| Verificação | Estado |
|---|---|
| `npm test` | Aprovado — 86 testes, 0 falhas |
| `php tests/probes/frontmatter_r12.php` | Aprovado — 22 asserções (PHP puro; sem DOM/CommonMark) |
| PHP lint em app/bootstrap/config/database/routes/lang/tests | Aprovado — 207 arquivos |
| `tsc --noEmit --strict --target ES2022 --module NodeNext --moduleResolution NodeNext` dos módulos note-properties/wiki-preview | Aprovado — saída 0 |
| `reading_layout_r12.py` | Aprovado — 24 cenários, 144 asserções (Vue local, CSS/templates e HTML de preview sintético) |
| `check_repository_structure.py` | Comando original falhou por depender de índice Git inexistente; funções de validação executadas sobre a árvore extraída, sem colisões de caixa ou erros de namespace |
| PHPUnit/Feature/Pint, Composer, auditorias, build/typecheck Vue integral, PostgreSQL, Redis, Docker, smoke, E2E integrado | Não executados — Docker/Composer/dependências PHP DOM/CommonMark e node_modules completos indisponíveis no executor |
| Leitor de tela, zoom real, validação de dados do usuário, restore/expurgo | Não executados — requerem ambiente integrado e corpus sintético; não habilitar descarte |

A primeira tentativa do ensaio de layout foi interrompida por timeout do executor; reutilizar a página por DPR reduziu o tempo. Uma repetição combinada com outros checks também foi interrompida; ensaio isolado final passou integralmente. As capturas geradas são de **fixture**, não da aplicação completa. O PHP DOM/CommonMark não foi exercitado; testes de regressão PHPUnit e Feature foram escritos, não executados. Não declarar paridade completa nem certificação WCAG.

## Decisões e limitações

Escolha técnica sem orientação numérica adicional: título/H1 24 px e SVG 12/14/16/18/20/32 conforme contexto, preservando paleta e largura de leitura. Propriedades são painel somente leitura; editar via fonte. YAML geral, callouts dobráveis, embeds, resolução de referências em cofres com mais de 64 notas, preview acima de 64 KiB, leitores Office integrais, importação por streaming e descarte físico continuam pendentes. Propriedades inválidas têm fallback escapado. O popup nativo do navegador na escolha de diretório não faz parte do CSS; confirmação de criação de cofre não alterada. Não usar instância experimental como única cópia. Retomar de r11 em outro diretório/instância se necessário; não sobrescrever volumes ou `.env`.

[Contrato de leitura](../DESIGN/LEITURA_MARKDOWN_R12.md) · [Design System](../DESIGN/README.md) · [Runbook](../RUNBOOK.md).
