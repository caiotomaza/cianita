# Entrega local r15 — referências a imagens, documentos e títulos

Baseline de integração: `Cianita-Local-r14.zip`, SHA-256 `ca325fc151e7c8266f2eecbc2c298c25caa63c3821aa7106c6492bb37f06117f`. r13 confirmada em uso; r14 é a última entrega cumulativa, adotada como base de edição para não perder a correção de pastas. A adoção no host da r14 não foi confirmada. Original preservado. Sem GitHub, Codex, deploy, novas dependências ou migrations. **Experimental, não homologada.**

## Diagnóstico baseado no corpus privado

Inspeção direta do ZIP fornecido pelo mantenedor, sem extrair arquivos privados para o pacote de código, sem transmitir conteúdo e sem registrar nomes/corpos privados. 307 entradas: 21 diretórios (1 vazio), 286 arquivos, dos quais 4 configurações ignoradas; 282 arquivos de conteúdo, incluindo 51 Markdown, 117 PNG, 108 JPG, 3 PDF e 3 DOCX. 471 ocorrências de embeds raster apontam para 225 caminhos existentes; 29 links para PDF/DOCX têm destinos existentes; 379 wikilinks de títulos apontam para títulos textuais únicos existentes; 270 links de notas sem fragmento. 246 callouts detectados lexicalmente, 51 frontmatters planos aceitos pelo parser puro. Nenhuma destas contagens é uma execução integrada da aplicação ou garantia de que todos os links estejam navegáveis. A referência maior por nota contém 87 embeds. ZIP de ~68 MiB comprimido ultrapassa o orçamento padrão de importação ZIP em memória (512 MiB PHP / 8, post 128 MiB / 2, menos uso atual); preferir seleção de pasta/multipart. Não aumentar limites cegamente nem prometer streaming implementado.

## Mudanças

- Parser de referências wiki para a prévia CommonMark, renderer intermediário com marcador escapado, allowlist final gera apenas botões e URLs internos por UUID; não reinterpreta texto do DOM no cliente. Imagens comuns e embeds wiki renderizam raster privado; documento suportado abre leitor existente. Links para títulos exigem outline único e verificado pelo grafo; cliente revalida cofre/nota e rola até título único, sem interpolar seletores. Sem alterações de fonte.
- Índice efêmero de originais ativos/read/download em cofre integral, por caminho ou nome único; não lê corpos binários para resolver. Endpoint autenticado de imagem revalida ACL, versão publicada, hash/tamanho e MIME/dimensões via serviços existentes. `Cache-Control: no-store`, `nosniff`, CSP mantida, sem URL externa ou filesystem público. Rate limiting separado de 240 requisições/minuto para mídia; limite de trânsito defensivo, não cota de armazenamento. Sem desativar validações de integridade. Código do renderizador usa API documentada de extensões CommonMark: https://commonmark.thephpleague.com/2.x/customization/environment/.
- CSS de proporção natural da imagem; SVG `text` nas propriedades. Atualiza os identificadores visíveis de Ajuda/Sobre, que ainda exibiam r7. Corrige tipos do seletor opcional de diretórios r14 e aviso de possível ausência de pastas vazias no fallback. Não reescreve cofre existente.

## Verificações

- `npm test`: 93 aprovados, 0 falhas. PHP lint: 211 arquivos, código 0. Probe `php tests/probes/attachment_reference_r15.php`: 19 casos aprovados (caminho, ambiguidade, URI/traversal, relativo e formato). `frontmatter_r12.php`: 22 aprovados.
- Verificação PHP pura sobre inventário real com UUIDs sintéticos: 471/471 embeds, 29/29 documentos, 51/51 frontmatters. 225/225 imagens com Pillow verificadas quanto ao formato, dimensões, estrutura (verify()) e decodificação (load()). O conteúdo real não está em fixtures, logs ou entrega. Correspondência lexical dos títulos não prova o parser/endpoint.
- `tsc` isolado para tipos do seletor e propriedades: código 0. `python tests/probes/embedded_image_r15.py`: 32 verificações em Chromium, CSS real e HTML/imagens sintéticos, temas claro/escuro, 320–1920 px; não é teste integrado de Vue/Laravel.
- PHPUnit (incluindo novos testes de parser, títulos e ACL/rota), Vite/vue-tsc integral, Composer/auditoria, Docker/PG/Redis, E2E autenticado e backup/restore: não executados; runtime e dependências ausentes. Não afirmar homologação. Verificar pacote em laboratório limpo, sem reutilizar dados importantes.

## Riscos e próximas verificações

Resolver por nome sem aliases de anexos, só formatos raster passivos. Escopo parcial permanece indisponível para a resolução de referências; acesso direto à imagem sempre revalidado por objeto. Snapshot de grafo ainda exige análise íntegra para nomes simples, limites individuais de 64 KiB/128 links e profundidade/path; título repetido/ausente não é resolvido. Rate limit de mídia, lock de ACL e verificação de hash por requisição podem afetar leitura de páginas grandes; medir no Docker real. Falhas de carregamento após revogação apresentam imagem indisponível, sem expor conteúdo novo. Leitor Office não reproduz layout integral, ZIP streaming, embeds de outros formatos, editor visual completo e backup/expurgo continuam pendentes. Reversão: preservar ZIP/volumes anteriores; laboratório independente.

[Contrato r15](../DESIGN/LEITURA_E_REFERENCIAS_R15.md) · [Entrega r14](ENTREGA_LOCAL_R14.md).

Execução `2026-12-14_09-22-30__validacao__r15`, fuso America/Fortaleza (UTC−03:00). O verificador histórico de estrutura depende de Git (`git ls-files`) e falhou por ausência de checkout; as mesmas funções foram aplicadas diretamente aos caminhos do ZIP, sem Git.
