# Entrega local r4 — seleção de cofres, menus e histórico

- Data: 12/12/2026, UTC−03:00. Base: `Cianita-Local-r3.zip`.
- Execução: `2026-12-12_20-23-23__validacao__pacote-local-r4`. Sem acesso ao GitHub, sem commits remotos, sem release.
- Referência funcional: cinco capturas fornecidas pelo mantenedor. As imagens e ativos de terceiros não integram o pacote. Identidade, componentes e tokens da Cianita preservados.
- Estado: alterações de código realizadas; validação de frontend delimitada; homologação integral BLOQUEADA.

## Entrega e decisões

Consultar [especificação visual e de interação](../DESIGN/SELECAO_DE_COFRES_E_MENUS.md), [guia do usuário](../GUIA_DO_USUARIO.md), [contratos HTTP](../ARQUITETURA/CONTRATOS_HTTP_E_EVENTOS.md) e [matriz de acesso](../SEGURANCA/MATRIZ_DE_ACESSO.md).

- Após login ou recarregamento, catálogo dos cofres autorizados em vez da nota anterior. Retorno explícito à página inicial, proteção de rascunho e ações por cofre. Apenas uma marca; menu inferior de configurações simplificado.
- Menus contextuais distintos no editor e na árvore. As ações editáveis modificam a fonte Markdown, não o HTML, e usam os mecanismos existentes de salvamento e conflito. Não executar ações de escrita em modo leitor.
- Importação de diretório e ZIP Markdown com estrutura lógica e nome automático; validação prévia do lote, novo cofre privado e journal existente. Limites conservadores: 256 itens, 4 MiB e 1 MB por nota. Sem sobrescrever outro cofre. Em falha operacional, preservar importação parcial e informar contagem de notas confirmadas. A seleção de diretório do navegador não representa sincronização de arquivos ou pastas vazias. Anexos e formatos incompatíveis recusados; configurações `.obsidian` descartadas. Exportação atual não é backup integral nem exportação granular de pastas.
- Histórico consultável pelo proprietário atual, com verificação de integridade SHA-256. Restaurar conteúdo como rascunho e salvar nova revisão; preservar versões anteriores e 409. Não conceder acesso a conteúdo histórico a leitores/editores somente com base no acesso atual. Transferência de titularidade transfere a fronteira de autorização do proprietário. Versionamento de conteúdo não implica histórico de cada operação de metadados.
- Sem criar migrations, alterar dependências, regenerar credenciais ou alterar o iniciador. A revisão tem identificação própria; instalar em outra pasta e manter volumes anteriores. Notas exportadas em Markdown não carregam necessariamente revisões históricas.

## Evidências e limites

| Verificação | Resultado |
| --- | --- |
| `npm test` | 64 aprovados, 0 falhas |
| `php -l` em app/routes/bootstrap/config/database/scripts/tests | 190 arquivos sem erros de sintaxe |
| `node --check tests/browser/interface.mjs` | Aprovado (sintaxe; não executa o ensaio integrado) |
| Chromium 144.0.7559.96 | 34 verificações aprovadas, sem erros JS observados; temas claro/escuro e 6 viewports |
| PHP Feature/Unit novos | Adicionados, não executados |
| Docker, PostgreSQL, Redis, Composer install e Vite build | Não executados |

O ensaio Chromium utiliza os componentes Vue e CSS reais da revisão, runtime local Vue 3.5.13 e transformação de script setup em setup convencional, com HTTP simulado. Não é uma execução da aplicação Laravel nem do bundle Vite produzido pelos lockfiles. Os casos cobrem navegação, formatos de texto, retorno ao catálogo, history/restore como rascunho, upload de pasta e ZIP (payload), conflito e negação de acesso simulada. As capturas e resultados JSON são evidências sintéticas. A importação real, o isolamento de históricos, a leitura de hashes, os testes PHP adicionados e a persistência no PostgreSQL precisam ser validados em ambiente controlado. Sem Docker, Composer/vendor e extensões PHP completas neste executor. Nenhum teste na máquina do mantenedor.

Os logs e capturas estão em `.artifacts/` no pacote local, sob o ID acima. Não copiar estes artefatos para Git. Não há afirmação de compatibilidade integral com Obsidian, renderização matemática, Mermaid, Bases, anexos, backup completo ou WCAG integral. Ações de formatação avançada inserem sintaxe Markdown; não prometem renderização. Permanecem os gates de segurança, recuperação, escopo operacional e release registrados na [homologação](HOMOLOGACAO_ALPHA.md) e [matriz](../MATRIZ_HOMOLOGACAO_ERS.md).

## Próximo gate

Instalação isolada em Docker e execução de Feature/Unit e E2E no ambiente real de teste, com dados descartáveis, particularmente autorização de histórico, validação de arquivos hostis, roundtrip e importação parcial recuperável. Não usar a revisão como única cópia de dados importantes. Reversão: retornar ao pacote anterior e à sua própria instância isolada, sem apagar volumes.
