# Revisão visual local r3 — 12/12/2026

**Natureza:** revisão do pacote local r2, não release homologada. O mantenedor rejeitou a composição anterior e forneceu captura do workspace de referência. A entrega aproxima organização, densidade, abas, superfícies e foco no documento, sem copiar ativos ou código de terceiros. Mantém o símbolo geométrico próprio já aplicado e os acentos azuis do Design System; fundos passam a neutros. O logotipo definitivo não foi fornecido.

## Alterações

- Explorador único, pastas expansíveis e notas com indentação real a partir das respostas autorizadas, filtro sob demanda, pesquisa no mesmo painel, seletor de cofre e configurações no rodapé.
- Faixa de abas integrada, barra de localização e ações compactas, documento centralizado e modos fonte/leitura/dividido. Abas fecham retornando à anterior. Nota compatível abre em leitura; nova nota em edição, com escolha explícita de destino. Ctrl+S usa o salvamento versionado existente. Contagem de palavras e caracteres; não usa conteúdo de rascunho oculto após revogação.
- Login e páginas de gerenciamento recebem os novos tokens de superfícies e densidade; símbolo e favicon preservados. Sem alteração de API, Laravel, schema, journal, dependências, lockfiles, licença, volumes, iniciador ou rotas.
- [Implementação](../../resources/js/App.vue), [árvore](../../resources/js/features/workspace/library-tree.ts), [estilos](../../resources/css/workspace.css), [testes de árvore](../../tests/frontend/library-tree.test.mjs).

## Evidências e limites

60 testes Node aprovados (incluindo contrastes e árvore). 26 verificações com Vue em Chromium 144, incluindo 12 combinações de temas/viewports, leitura, árvore, filtro, pesquisa, abas, criação em pasta, salvamento e resposta simulada 409/403. O harness usa o Vue 3.5.13 disponível no ambiente, transforma `script setup` em `setup` convencional e compila os templates reais pelo compilador runtime; as respostas HTTP são simuladas em memória, e a marca é incorporada como data URI apenas no ensaio. Não é Vite/laravel em execução. Não foi executado `vue-tsc` completo, Composer, migrations, E2E integrado ou Docker/PowerShell. As capturas mostram componentes reais com dados fictícios, não o backend em execução. A resposta de preview do ensaio é sintética; não comprova o parser ou controle de acesso no servidor. O script E2E integrado foi atualizado para os novos controles, mas continua pendente de execução.

As evidências (capturas e JSON) estão em `.artifacts/evidencias/2026-12-12_19-47-47__validacao__visual-r3/`. Não declarar conformidade WCAG integral. Mermaid continua sem renderização ativa; PDF/DOCX/XLSX, acervo, MFA e gates de produção permanecem pendentes conforme r1/r2. Não utilizar como única cópia de dados relevantes.

## Execução e reversão

Extraia o ZIP em pasta nova e execute `INICIAR.cmd` com Docker Desktop. O iniciador cria projeto, porta e credenciais próprios. Não sobrepor instalações ou modificar o registro da instalação anterior. Nenhum volume será automaticamente migrado ou apagado. A versão anterior continua preservada. A revisão é exclusivamente local.
