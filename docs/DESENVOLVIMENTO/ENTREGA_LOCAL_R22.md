# Entrega local r22 — editor, importação, cópia e navegação

Baseline `Cianita-Local-r21.zip`, SHA-256 `e9ac8ae0853a9442455be102016c54f3f504b316dfa23d6e86c84844d6bb3712` conferido. Execução `2026-12-14_10-23-45__validacao__r22`, UTC−03:00. Ambiente Linux isolado, Node 22.16.0, PHP 8.4.24. Sem GitHub, Codex, deploy ou acesso à máquina do mantenedor. **Experimental, não homologada.**

## Implementação

- Editor interpretado por intervalo de fonte validado, células simples de tabela e blocos de código editáveis; edição contínua, origem e dividido preservados. Não converter HTML em Markdown. Autosave suspenso durante edição de trecho; journal, versão, ACL e proteções r20 preservados. Sem mudança de schema ou locks.
- Cópia de código por botão SVG no canto superior direito, sem executar comandos. Cinco ícones adjacentes centralizados no cabeçalho local.
- Prévia substitui teto de 64 KiB por orçamento derivado de capacidade/complexidade. Erro não apresenta fonte automaticamente. Análise auxiliar mantém limites próprios.
- ZIP multipart com staging privado, validação de estrutura, tamanho, CRC, SHA-256, expansão e caminhos, publicação pelo journal. Erros informam etapa/status sem conteúdo privado. Rate limit de importação separado. Fluxo JSON anterior preservado.

## Análise de arquivos fornecidos

Inventário do ZIP privado anterior: 70.706.834 bytes compactados; 75.925.036 bytes descompactados; 307 entradas incluindo diretórios/configuração; maior Markdown 17.688 bytes. Isso não comprova importação HTTP nem causa exata da falha. O ZIP de dispositivos não estava disponível nesta conversa; busca de arquivo sem resultado. Nenhum conteúdo privado copiado para pacote ou testes. Ensaios com dados sintéticos.

## Validação

| Comando | Código | Resultado |
|---|---:|---|
| `npm test` | 0 | aprovado: 123 testes, 0 falhas; sete novos |
| `find app bootstrap config database routes lang tests -name *.php ... php -l` | 0 | aprovado: 216 arquivos |
| `tsc --strict --noEmit ... rendered-edit.ts` | 0 | aprovado: módulo isolado |
| `TypeScript transpileModule App.vue e RenderedNote.vue (script setup)` | 0 | aprovado: sintaxe, não typecheck de SFC |
| `php -d memory_limit=32M tests/probes/staged_zip_r22.php` | 0 | aprovado: 11 verificações; stream sintético de 70 MiB; pico do alocador PHP 2097152 bytes; não é importação ZIP integral |
| `python3 tests/probes/library_toolbar_r22.py` | 0 | aprovado: 140 cenários, 1480 asserções; HTML derivado/CSS real |
| `python3 tests/probes/code_copy_r22.py` | 0 | aprovado: 6 cenários, 54 asserções; funções reais, HTML sintético, clipboard simulado |
| `npm ci --offline` | 1 | falho: ENOTCACHED, cache insuficiente |
| `npm run build` | 127 | falho: vue-tsc ausente; build não iniciado |
| `php artisan test --filter=...` | 255 | falho: vendor/autoload.php ausente; PHPUnit não iniciado |
| `python3 scripts/check_repository_structure.py` | 1 | falho: requer git ls-files; ZIP não é repositório Git; verificação direta do pacote em separado |
| `Docker, PostgreSQL, Redis, E2E real, auditoria e backup/restore` | — | não executado: runtime/dependências indisponíveis; sem homologação |

## Limitações e decisões

- Sem comprovação integrada do parser CommonMark, Vue/Vite, HTTP/ACL, PostgreSQL ou backup/restore; dependências e Docker indisponíveis.
- Importação ZIP multipart ainda sujeita ao limite de requisição PHP/proxy (128M padrão do POST), espaço temporário, orçamento por arquivo Markdown e validação de caminhos/expansão; sem retomada por blocos.
- Causa exata da falha anterior de importação não comprovada. vault-dispositivos.zip não recebido; nota problemática não reproduzida.
- Edição interpretada por trechos/células simples; não é WYSIWYG completo. Modo contínuo mantém restrições existentes; análise auxiliar de Markdown mantém limites próprios.
- Schema e proteção r20 permanecem não homologados. Sem descarte físico habilitado.

Ação futura: homologar em instância descartável, confirmar importação completa e edição/recuperação ponta a ponta. Não promover nem substituir volumes anteriores.

[Contrato r22](../DESIGN/EDICAO_E_IMPORTACAO_R22.md) · [Evidências](../../.artifacts/evidencias/2026-12-14_10-23-45__validacao__r22.evidencias.json).
