# Revisão visual local r2 — 12/12/2026

**Estado:** alterações reais no frontend, sem homologação de runtime. Base: `Cianita-Local-r1.zip`. Escopo local, sem operações GitHub. Consulte [identidade visual](../DESIGN/IDENTIDADE_VISUAL.md) e [entrega anterior](ENTREGA_LOCAL_2026-12-12.md).

## Aplicado

A pesquisa de design foi confrontada com as decisões normativas em `docs/DESIGN/`. A revisão substitui o losango genérico pelo símbolo SVG da proposta anterior e utiliza exatamente os tokens de 00A, com composição compacta, estados interativos, tipografia e espaçamento documentados. As mudanças atingem o CSS, templates Blade, componentes Vue, navegação, diálogos de criação, painel de referências e assets locais. O SVG é incluído no contexto Docker. A estrutura de dados, backend, migrations, API, Compose e locks permanecem iguais à r1. A interface não ganha recursos fictícios nem acesso adicional. Os limites funcionais descritos no relatório anterior continuam aplicáveis.

## Verificação executada

- `npm test`: 56 aprovados, incluindo três verificações de integração estática da marca e estilos.
- Parser TypeScript: 16 scripts/blocos, nenhum erro sintático. Parser PostCSS: cinco arquivos CSS, nenhum erro sintático. `node --check tests/browser/interface.mjs`: aprovado. Não equivalem à compilação Vue.
- `python tests/browser/visual-fixture.py`: Chromium 144.0.7559.96, 60 combinações de seis telas/estados, cinco larguras (320/375/768/1024/1440), dois temas; sem overflow horizontal de página, imagens carregadas, movimento reduzido e contraste textual amostrado >= 4,5:1. Escape e retorno de foco do diálogo nativo nos dois temas. Capturas com CSS e SVG reais em fixtures sintéticas; não são screenshots da instância autenticada. O ensaio não valida eventos Vue, sessão, persistência, backend ou leitor de tela.
- Evidência: `.artifacts/evidencias/2026-12-12_19-30-00__validacao__design-local-r2.evidencias.json`; capturas e medidas em pasta de mesmo ID. Horário identificado como execução local de laboratório, UTC−03; hashes de código e imagens no manifesto.

## Limites e reversão

Docker/Composer, dependências Vue e runtime de banco indisponíveis neste executor; build Vite, teste do iniciador Windows, E2E da aplicação e homologação de backup/restore não executados. A marca é a proposta geométrica conhecida; o arquivo de logo final aprovado não estava entre as fontes. Não alegar conformidade WCAG completa, desempenho homologado ou conclusão da release. A revisão é exclusiva do visual e de interação local. Instalar em pasta nova com `INICIAR.cmd` para preservar a instância anterior; nenhum volume anterior será apagado pelo pacote. Para reaproveitamento de dados, exigir backup/restore verificado, não copiar .env ou misturar volumes.
