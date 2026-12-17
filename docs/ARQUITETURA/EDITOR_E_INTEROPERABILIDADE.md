# Editor, notas e interoperabilidade

## Implementado

O frontend Vue apresenta seletor de cofres, lista de notas e edição de texto Markdown com `textarea` e botão de salvar. Em resposta de conflito 409/erro 503 o rascunho permanece nos campos da aba, mas **não possui persistência independente** após recarregamento, fechamento ou falha do navegador. Há alerta de descarte de alterações, indicação de mudanças não salvas e controle de versão na API. **Não** há CodeMirror, preview Markdown, pastas, backlinks, tags funcionais, anexos ou renderizador sanitizado.

## Experiência-alvo (planejada)

- Editor CodeMirror 6 com realce Markdown, atalhos, navegação por teclado e busca na nota.
- Visualização de Markdown com HTML sanitizado e URLs autorizadas; usar CSP e não executar scripts de notas.
- Organizador de diretórios e painel de propriedades/frontmatter.
- Links `[[Nota]]`, backlinks e tags, com resolução preservando nomes originais.
- Escrita responsiva, indicadores de estado, recuperação de rascunho e conflitos sem perda silenciosa.
- Anexos com caminho privado, prévia para formatos seguros e download autenticado.

## Modelo de arquivo interoperável

Markdown UTF-8 deve sobreviver à importação/exportação sem transformação destrutiva. Em caso de conversão opcional, oferecer preview/diff e manifesto de mudanças. Resolver caminhos relativos e links somente dentro do cofre autorizado. Colisões de nome, caracteres inválidos, diferenças entre Linux/Windows e links para arquivos ausentes devem ser relatados.

O formato interno atual `vaults/{id}/notes/{uuid}.md` **não equivale** à árvore do Obsidian; uma camada de caminho lógico precisa ser projetada. A pasta `.obsidian` contém preferências de outro aplicativo e não deve ser executada ou tratada automaticamente como configuração de sistema da Cianita.

## Matriz de compatibilidade (estado)

| Elemento | Hoje | Meta futura |
| --- | --- | --- |
| Corpo `.md` texto UTF-8 | Sim | Preservar conteúdo |
| Nome e pasta originais | Não | Manter com mapeamento lógico |
| Links relativos e `[[wikilinks]]` | Texto literal | Resolver/atualizar preservando sintaxe |
| YAML frontmatter | Texto literal | Interpretar sem destruir o original |
| Anexos/imagens | Não | Importar, referenciar e exportar |
| Extensões e plugins Obsidian | Não | **Não prometer compatibilidade** |
| Canvas/protocolos proprietários | Não | Avaliar separadamente |

## Segurança de importação/exportação

Antes de importar arquivos compactados: controlar tamanho descompactado e contagem de entradas; rejeitar paths absolutos, `..`, links simbólicos que escapem do cofre, arquivos especiais e nomes conflitantes; verificar hashes/MIME/limites. A importação deve ser transacional ou recuperável, com preview e logs sem conteúdo privado. Exportações privadas exigem autorização atual no momento do download e expiração curta do artefato.

**Critério de aceite:** roundtrip com fixtures de teste (pastas, links, Unicode, imagens, frontmatter, colisões, arquivo malicioso). Registrar incompatibilidades conhecidas em vez de declarar paridade com Obsidian. Ver [#5](https://github.com/caiotomaza/cianita/issues/5).

## Política candidata de nomes e links

Ver [ADR 0005](../DECISOES/0005-caminhos-logicos.md). NFC e case fold são proposta de chaves de colisão entre pastas, não transformação de título, conteúdo ou nome original importado. Colisões, nomes não representáveis e links ambíguos devem gerar relatório/prévia sem descarte ou renomeação automática. A PoC não resolve links, tags/frontmatter nem executa roundtrip; T06 permanece pendente.

## Interface de laboratório (tarefa 09)

Componentes Vue de navegação de cofres, notas e tema; abas de notas do cofre ativo, sem manter corpos de outras notas em cache. Filtro local de títulos já recebidos e autorizados, não é busca global nem consulta de conteúdo. Breadcrumb contém apenas cofre e nota selecionados. Claro/escuro/sistema por tokens CSS e preferência local por ID de conta no navegador; não sincroniza dispositivos. Sem armazenamento persistente de conteúdo. Datas no fuso local do navegador. Mensagens PT-BR nas jornadas atuais e validação dos campos conhecidos; não traduzir títulos ou Markdown. A interface não cria espaços, grupos, árvore persistente ou ACL. Ver [guia](../GUIA_DO_USUARIO.md).

## Tarefa 10 — PoC isolada, não habilitada

Pré-requisitos 03/07–09 apenas parcialmente cumpridos; #3/#4/#6 abertas, D02/D05 não aprovadas. A interface ativa continua com textarea. CodeMirror 6 permanece candidato, sem instalação/avaliação de edição real. A PoC de parser usa league/commonmark 2.10.7 (BSD-3-Clause, dependência transitiva do Laravel já no lock): GFM, HTML cru escapado, URLs inseguras desabilitadas e limites experimentais de 64 KiB, 20 níveis e 200 delimitadores/linha. Referência: https://commonmark.thephpleague.com/2.x/security/. DOMDocument intermediário com NONET; saída reconstruída com tags estruturais fixas, sem copiar atributos; links viram texto, imagens descrição, checklists marcadores textuais. Nenhum destino é autorizado pela sintaxe. Classificação conservadora ASCII de caminho relativo apenas unresolved/blocked; Unicode, aliases, fragmentos, percent-encoding e demais URLs não resolvidos, sem I/O. YAML permanece texto original; não interpretar nem modificar. Não usar a PoC como sanitizador geral, não renderizar saída intermediária ou usar v-html sem validação de navegador/CSP. Os limites são de ensaio, não D04 aprovada. Licenças existentes preservadas; antes de adoção operacional declarar dependência direta deliberadamente, verificar advisories e testar corpus/limites.

DraftCandidate é uma máquina de estados isolada por conta/cofre/nota, sem localStorage, sessionStorage, IndexedDB, clipboard automático, rede ou logs. Mantém texto exato, versão-base e identidade única da requisição, rejeita resposta atrasada e troca de contexto sujo sem descarte explícito; 409/503/rede conservam rascunho. Comparação exige leitura autorizada com versão maior; rebase manual explícito, nunca overwrite automático. Confirmação de gravação exige versão seguinte e corpo correspondente lidos do servidor; contrato PUT atual retorna metadados, não corpo. Resposta malformada sem evidência de divergência de escopo deixa a gravação incerta e mantém rascunho; 422 de validação anterior à escrita permite corrigir campos. O adaptador HTTP futuro deve validar conta/sessão independentemente antes de entregar qualquer resposta à máquina. Perda observada de acesso ou divergência explícita de escopo limpa referências internas; não garante apagamento da memória do navegador nem revogação instantânea. Nenhum TTL/persistência aprovado; a PoC perde estado no encerramento do processo. Não integra a máquina à UI atual. Sem novas ações de lixeira: restore backend existente; listagem e interface dependem de política e ACL. Necessários E2E de dois clientes, 409, 503, logout/revogação, leitores, CSP, acessibilidade, anexos autorizados, roundtrip e PoC CodeMirror/sanitizador no navegador antes de habilitar. Ver [contratos](CONTRATOS_HTTP_E_EVENTOS.md), [ameaças](../SEGURANCA/MODELO_DE_AMEACAS.md) e [testes](../DESENVOLVIMENTO/TESTES_E_QUALIDADE.md).

### Preservação de fonte no HTTP existente

O campo JSON `body` é reservado ao Markdown de notas e excluído do `TrimStrings` global do Laravel: espaços, tabulações, CRLF/LF, Unicode e quebras finais são significativos. Títulos e demais campos mantêm a normalização atual; corpo vazio convertido em null continua representado como string vazia pelo controller. A correção não reescreve revisões antigas nem recupera bytes já perdidos. A textarea/clipboard ainda pode normalizar quebras no navegador; roundtrip completo pelo editor não foi comprovado.

## Tarefa 11 — análise e referências candidatas (não habilitadas)

Pré-requisitos 06/07/10 integrados apenas parcialmente; política de nomes/ambiguidades, D02/D04/D05 e #3/#4/#6 pendentes. MarkdownMetadataCandidate usa AST CommonMark/GFM 2.10.7 já travado, extensão inline isolada para wikilinks e tags, sem renderizar ou acessar URL/arquivo. Código, escapes, imagens, embeds e rótulos de links não geram referências; HTML cru detectado invalida a análise. Subconjunto de wikilinks simples e rótulo opcional, links Markdown, tags Unicode NFC com separadores de hierarquia; sem fragmentos, plugins, resolução de anexos ou promessa de paridade. O parser retorna derivados, não Markdown reserializado; SHA-256 refere-se aos bytes originais. Limites experimentais: 64 KiB de fonte, 20 níveis, 200 delimitadores por linha, 128 links/tags, destino até 1024 bytes; BOM, NUL e UTF-8 inválido não indexados. Não confundir null com nota sem metadados.

Frontmatter: delimitador exato --- no início, terminador ---, chaves ASCII de até 32 caracteres, até 32 propriedades, escalares texto simples ou aspas duplas sem escapes, listas em bloco com dois espaços e hífen, até 64 itens, 256 bytes por valor, 8 KiB e 128 linhas de cabeçalho. Não é YAML geral: sem tags YAML, âncoras, aliases YAML, merge keys, objetos, coerção de tipo, mapas aninhados, comentários, blocos multilinha ou duplicatas (listas planas em fluxo e aspas simples literais passaram a ser aceitas na r12). Valor inválido resulta em análise indisponível, preservando fonte. aliases como propriedade de nota não significa alias YAML. Derivados não são HTML confiável. Referência técnica: https://commonmark.thephpleague.com/2.x/customization/inline-parsing/.

ReferenceGraphCandidate usa somente snapshot previamente autorizado de notas ativas no cofre, com caminho lógico e versão/hash confirmados fornecidos; registros invisíveis não são enumerados. Sem prova de procedência/frescor/completude do snapshot ou do hash; não é Policy nem índice operacional. NFC/case fold via política candidata da ADR 0005, nomes únicos não presumidos. Links Markdown relativos partem da pasta da origem (./ opcional), somente .md, sem .., fragmento, query, URL, percent-encoding ou caminhos absolutos. Wikilink com barra usa caminho da raiz; sem barra compara basename e aliases no conjunto visível, extensão .md opcional. Colisões retornam ambiguous sem IDs; missing não distingue inexistente de invisível; blocked e unavailable são estados explícitos. Destino resolvido retorna só UUID visível. Backlinks recalculam resolução atual e retornam IDs de origens visíveis, sem trechos; uma linha visível desatualizada/ausente invalida toda a visão, evitando escolher candidato pela ausência de índice. Até 64 notas por ensaio; não política de cota.

Prévia candidata de renomeação/move exige target editável, versão esperada, caminho válido e sem colisão visível; retorna caminho anterior/novo e diferenças de resolução por origem e ordinal, incluindo links de saída afetados. Política conservadora preserve: não altera bytes nem emite comandos de escrita; aliases existentes continuam válidos. Ausência de colisão visível não prova namespace global nem autoriza movimento. Nenhum diff de edição de corpo, operação em massa ou alteração de audiência. Antes de habilitar, definir política de caminhos/ambiguidades, snapshots e geração de ACL sob lock, aprovar tratamento de colisões privadas sem revelar existência, testar PostgreSQL, revogação, roundtrip externo e E2E. Ver [modelo](MODELO_DE_DADOS.md), [contratos](CONTRATOS_HTTP_E_EVENTOS.md) e [ADR 0005](../DECISOES/0005-caminhos-logicos.md).

## Tarefa 14 — leitura PDF candidata
Estado TS isolado por escopo/representação/versão/hash, paginação, zoom com limite de pixels, Range limitado e busca literal em texto fornecido, ações incorporadas negadas. Laboratório PDF.js real fixado por digest, canvas sem annotation layer/scripting, fixture normal/escaneada/ativa/inválida/criptografada. Não é UI operacional, não permite seleção de texto, edição ou OCR; D03/D04 pendentes. Ver [ADR 0008](../DECISOES/0008-previews-isolados.md).

## Tarefa 15 — DOCX
Leitura candidata via PDF derivado do LibreOffice local; ensaio de parágrafos, tabela, fonte Liberation Sans e imagem, sem edição/Office no cliente. Subconjunto OOXML estreito, sem campos/macros/links e sem fidelidade absoluta; partes comuns não suportadas serão recusadas. Sem leitor operacional; ver [ADR 0008](../DECISOES/0008-previews-isolados.md).

## Tarefa 16 — XLSX
Grade de laboratório paginada somente leitura de abas visíveis e valores armazenados; fórmulas não avaliadas, cache ausente indicado, valores numéricos lexicais, datas ISO e seriais com época. Não há fidelidade de layout Office, edição/exportação ou integração na UI. Subconjunto e limites em [ADR 0008](../DECISOES/0008-previews-isolados.md).

## Tarefa 17 — busca
PoC de busca por título, tags/propriedades candidatas e texto de revisão Markdown verificada em PostgreSQL; caminhos e acervo pendentes, trecho literal sem renderização HTML. Sem UI ativa; estado candidato limpa resultados/contagens/autocomplete ao observar mudança de autorização. Ver [ADR 0009](../DECISOES/0009-busca-autorizada.md).

## Tarefa 18 — portabilidade candidata
PoC de inventário ZIP real, nomes/colisões NFC e case fold, prévia abort/skip, manifesto v1 e roundtrip de bytes sintéticos com verificação externa Python. Markdown e referências literais, PNG/JPEG/WebP em triagem; diretórios explícitos, sem .obsidian/plugins/scripts. Não há importação de pasta/ZIP operacional, resolução de referências, publicação ou exportação ativa; não é compatibilidade integral. Ver [ADR 0010](../DECISOES/0010-portabilidade-cofres.md).

## Tarefa 22 — texto documental P2
PoC isolada reaproveita texto PDF.js (PDF e PDF derivado DOCX) e projeção XLSX visível sem caches de fórmula, nomes de abas ou OCR. Documento rejeitado não fornece índice; texto simples para snippet. Sem busca operacional, arquivo real ou nova UI. [ADR 0009](../DECISOES/0009-busca-autorizada.md).

## Tarefa 23 — navegação opcional
Grafo candidato em lista de adjacência, outline AST e favoritos por conta/cofre, somente snapshot autorizado. Limites 64 nós/512 arestas/128 títulos, sem nomes/contagens globais, sem dependências novas, sem UI ativa ou âncoras no editor. Estado cliente limpa ao observar revogação. [ADR 0005](../DECISOES/0005-caminhos-logicos.md).

## Revisão local r12

`MarkdownFrontmatter` separa corpo e cabeçalho sem reserialização; a projeção de propriedades é independente do sucesso de indexação de tags/links. O renderizador reconstrói callouts e wrappers de tabela com elementos/atributos fixos da aplicação; entrada HTML continua escapada. O painel Vue usa interpolação escapada, não v-html para propriedades. Origem, journal, ACL e SHA-256 não mudam. Resolução de referências ainda limitada pelo snapshot de 64 notas e pelo subconjunto analisável. [Contrato de leitura](../DESIGN/LEITURA_MARKDOWN_R12.md).

## Revisão local r13 — grafo e árvore

Os limites agregados de 64 notas e 512 arestas foram removidos do `ReferenceGraphCandidate` e da projeção operacional. `KnowledgeController` lê Markdown ativo autorizado em lotes de 256 registros (`lazyById`); não há `limit` total no snapshot. Originais binários não integram o grafo de notas. `references` mantém análise integral: se uma fonte não puder ser interpretada, não infere destinos/backlinks. Para o grafo, análise nula explicitamente permitida preserva o nó; aliases possivelmente ausentes invalidam resolução por nome simples, mantendo apenas referências por caminhos verificáveis. Caminho inconsistente invalida as conexões, não a lista de títulos do cofre integral. Hash/versão/ACL permanecem; não se aceita dado cruzado, desatualizado ou incompleto como resolvido. Acesso por subárvore sem acesso integral permanece indisponível. O layout do cliente escolhe forças até 64 notas e percurso de adjacência/espiral escalável acima desse limiar. Requisição/snapshot, payload e SVG ainda crescem com corpus; processamento por índice/worker e renderização virtualizada continuam evoluções. Limites por fonte e de árvore lógica não foram removidos. [Contrato r13](../DESIGN/NAVEGACAO_E_ICONOGRAFIA_R13.md).

## Revisão local r15 — implementação experimental

Imagens raster privadas em Markdown, wikilinks para documentos e títulos únicos confirmados, sem alterar a fonte. A resolução é metadados autorizados no cofre integral, sem leitura binária na prévia, e a rota de entrega revalida ACL/hash/MIME. Ver [contrato r15](../DESIGN/LEITURA_E_REFERENCIAS_R15.md) e [evidências](../DESENVOLVIMENTO/ENTREGA_LOCAL_R15.md).
