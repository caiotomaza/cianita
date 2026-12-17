# Contratos HTTP e eventos

**r35 — histórico:** listagem autorizada de revisões COMMITTED acrescenta `actor_id` (nullable), `base_version` e `updated_at`; mantém paginação, escopo, bloqueio e demais campos. [Contrato](../DESIGN/RETOMADA_WORKSPACE_R35.md).

Este documento separa os **endpoints implementados atualmente** do **desenho ainda proposto** de uma API pública versionada. Os endpoints atuais pertencem a `routes/web.php` e autenticam por **sessão e CSRF**; não fornecem tokens para n8n.

## Rotas existentes

| Método | Caminho | Ação |
| --- | --- | --- |
| GET | `/login` | Formulário HTML |
| POST | `/login` | Autenticação por e-mail/senha |
| POST | `/logout` | Desconectar e invalidar sessão |
| GET | `/` | Aplicação Vue autenticada |
| GET | `/api/vaults` | Lista cofres visíveis |
| POST | `/api/vaults` | Cria cofre com `name` obrigatório, máx. 120 |
| GET | `/api/vaults/{vault}/notes` | Lista notas ativas |
| POST | `/api/vaults/{vault}/notes` | Cria nota (`title` obrigatório, `body` opcional) |
| GET | `/api/vaults/{vault}/notes/{note}` | Retorna nota e `body` |
| PUT | `/api/vaults/{vault}/notes/{note}` | Atualiza `title`, `body` e `version` obrigatório |
| DELETE | `/api/vaults/{vault}/notes/{note}` | Arquiva nota; exige `version` inteiro no JSON | 
| POST | `/api/vaults/{vault}/notes/{note}/restore` | Restaura nota arquivada; exige `version` no JSON |
| GET | `/up` | Healthcheck básico do Laravel |

### Resposta típica de leitura (exemplo ilustrativo)

```json
{
  "data": {
    "id": "9e81d3a1-8c68-43bc-bd62-f5af1069be1b",
    "vault_id": 1,
    "title": "Exemplo",
    "version": 2,
    "body": "# Exemplo"
  }
}
```

Campos extras, como timestamps, podem aparecer por serialização Eloquent. Não tratar a resposta atual como contrato público sem estabilizar esquema. A listagem retorna metadados; o corpo é carregado na leitura específica.

### Semântica de erro atual

- `401`: requisição JSON sem sessão válida.
- `403`: usuário autenticado sem autorização de cofre.
- `404`: após autorização da ação no cofre, UUID de nota inválido, nota não encontrada no cofre (inclusive em outro cofre) ou arquivada fora de restauração. Sem autorização da ação, `403` antecede a resolução da nota.
- `409`: versão desatualizada, gravação pendente ou estado de arquivamento divergente. O cliente preserva o rascunho.
- `422`: validação da entrada falhou.
- `503`: arquivo Markdown esperado ausente/corrompido ou nota legada sem migração para escrita.

Não inferir paginação, ETags, PATCH, versionamento semântico ou idempotência onde ainda não foram implementados. Respostas privadas de `/api/*` usam cabeçalhos `no-store`.

## Proposta — API externa futura (não implementada)

- Base separada: `/api/v1/...`, fora do grupo de sessão web e com autenticação por token de serviço.
- Autorização por cofre **em todas** as rotas; token sozinho não transforma o usuário em proprietário.
- Paginação e filtro com limites, rate limit, idempotência para escrita automatizada, respostas de erro estáveis.
- Esquema documentado em OpenAPI quando houver implementação.
- API deve permitir geração/revogação de tokens sem expor valor após criação.

### Envelope proposto de evento

```json
{
  "event_id": "uuid-ilustrativo",
  "event_type": "note.updated",
  "schema_version": 1,
  "occurred_at": "2026-01-01T00:00:00Z",
  "vault_id": 123,
  "resource_id": "uuid-ilustrativo",
  "revision": 3
}
```

Este JSON é **conceitual**; não há publicador hoje. Incluir corpo de nota somente por opt-in e autorização explícita, preferindo evento mínimo e consulta posterior via token. Webhooks devem ter HMAC, timestamp/nonce, tentativa numerada, idempotência e expiração. Assinatura deve cobrir corpo bruto e parâmetros relevantes; validar tolerância a relógio.

## Política de evolução

Somente publicar contrato público depois de ADR aceita, testes de segurança e exemplos em execução. Mudanças incompatíveis exigem nova versão, janela de transição e documentação de migração. Ver [ADR 0003](../DECISOES/0003-api-e-eventos.md) e [integrações](INTEGRACOES_E_AUTOMACOES.md).

## Árvore lógica — contrato candidato (não publicado)

A [ADR 0005](../DECISOES/0005-caminhos-logicos.md) propõe rotas internas por cofre, ID opaco da pasta, listagem paginada de filhos e operações de criação/renomeação/arquivamento/restauração com controle de versão. Não existem rotas de pastas nem contrato de resposta efetivo. Não retornar IDs/nomes fora da autorização; verificar origem/destino e audiência sob lock. Movimento não está habilitado; códigos candidatos 404/403 conforme política de ocultação, 409 para colisão/versão, 422 para nome inválido. Não usar nome lógico como caminho físico ou URL de arquivo.

## Metadados de acesso na listagem atual (tarefa 08)

GET /api/vaults preserva id, name, owner_id e can_edit e acrescenta access_origin (owned/direct) e access_role (owner/editor/viewer). POST /api/vaults retorna os mesmos metadados de acesso do novo proprietário, além dos campos existentes. A lista é filtrada por visibilidade e reavalia o vínculo direto ao descrever acesso; papel inválido/ausente não produz item. Não retorna membros, destinatários ou ancestrais. Não é snapshot transacional de ACL nem autorização de operação futura. Nenhuma rota de gestão/consulta de grants foi criada.

## Contexto da conta na interface (tarefa 09)

Página autenticada contém meta cianita-account com ID da própria conta e Cache-Control private/no-store. Respostas privadas bem-sucedidas incluem X-Cianita-Account; Vue descarta resposta de conta ausente/divergente e fecha contexto como sessão indisponível. Não é credencial, não substitui CSRF, Gate, sessão ou revalidação de autorização; não é notificação de logout/revogação em outra aba. Não armazenar conteúdo/identificadores de notas em localStorage.

## Tarefa 10 — contrato candidato de comparação (não implementado)

HTTP 409 também pode significar journal pendente ou estado de arquivamento, não implica que uma versão nova esteja disponível. Após falha de rede/503, o commit pode ser incerto; não reenviar automaticamente. PoC exige reconsulta autorizada do mesmo objeto/conta/cofre e versão maior para comparação; versão igual ou inferior não permite rebase. Escolha explícita de texto e novo PUT com versão lida; o servidor continua responsável por Gate, estado e versão. Confirmação candidata requer leitura do corpo e versão seguinte coerentes, não apenas metadados da resposta PUT. Resposta atrasada não confirma operação posterior. Erro de protocolo sem evidência de divergência mantém rascunho incerto; 422 de validação do contrato atual permite correção e nova tentativa explícita. O adaptador deve validar sessão/conta em toda resposta antes de acionar a máquina. Não há endpoint novo, alteração de erro, listagem de arquivados ou contrato público novo. Ver [editor](EDITOR_E_INTEROPERABILIDADE.md).

### Preservação de fonte no HTTP existente

O campo JSON `body` é reservado ao Markdown de notas e excluído do `TrimStrings` global do Laravel: espaços, tabulações, CRLF/LF, Unicode e quebras finais são significativos. Títulos e demais campos mantêm a normalização atual; corpo vazio convertido em null continua representado como string vazia pelo controller. A correção não reescreve revisões antigas nem recupera bytes já perdidos. A textarea/clipboard ainda pode normalizar quebras no navegador; roundtrip completo pelo editor não foi comprovado.

## Tarefa 11 — contratos candidatos de referência (não publicados)

Sem rotas novas. Futuro servidor deve autorizar a origem antes de resolver referência; filtrar destino e todas as origens de backlinks pela autorização atual antes de contagens, paginação ou nomes. missing engloba ausente/invisível, ambiguous não retorna candidatos, blocked não tenta rede/filesystem; unavailable em snapshot incompleto. Não expor caminhos privados, aliases, propriedades, contagens ou metadados via autocomplete/erros. Reconsulta após mudança de versão/caminho/ACL; IDs derivados não autorizam leitura. Prévia de rename/move exige permissão no alvo e destino, versão e geração de ACL/árvore; não é autorização de execução; mutações futuras revalidam sob lock, exigem confirmação e versões de cada nota afetada, não fazem reescrita em massa silenciosa. A PoC preserva referências, não implementa HTTP, escrita ou atualização de link. Ver [editor](EDITOR_E_INTEROPERABILIDADE.md).

## Tarefa 12 — contrato candidato de acervo (não publicado)

Upload/listagem/download/rename/move/archive/restore futuros exigem sessão e Gate por ação antes de resolver recurso, vínculo com cofre e pasta, versão esperada e revalidação na publicação; sem endpoints novos. Quarentena e PREPARED não servidos/conversíveis. Resposta de download attachment, no-store, nosniff, MIME observado/validado ou octet-stream, nome seguro e tamanho conferido; toda solicitação Range autoriza novamente, inclusive 416/HEAD antes de revelar tamanho. PrivateRangeCandidate só planeja intervalo único em bytes (200/206 ou null, sem I/O); política de Range múltiplo, If-Range e erros a aprovar. Erros PT-BR neutros, sem conteúdo/caminhos/stack trace; 409 para versão, 413 para limite, 422 para formato inválido e 503 para dependência indisponível são propostas, não contratos publicados. Ver [ADR 0007](../DECISOES/0007-originais-privados.md).

## Tarefa 13 — estado candidato de preview
pending/processing/available/failed/unsupported; chave de derivado vinculada ao cofre, documento, versão/hash, renderer/política. Revalidar acesso em cada entrada, início, publicação e leitura; chave não é credencial, mensagens PT-BR neutras. Nenhum endpoint, job ou evento publicado. Ver [ADR 0008](../DECISOES/0008-previews-isolados.md).

## Tarefa 14 — leitor PDF (contrato candidato)
Sem endpoint novo. Representação aprovada (original ou derivada) vinculada a escopo, versão, hash e geração de ACL; revalidar Range/download no servidor, sem URL pública/cache compartilhado. Estado frontend não autoriza. PDF criptografado/inválido/limites/indisponibilidade com mensagens fixas PT-BR, nunca stack trace. Revogação invalida contexto; bytes entregues não são recuperáveis. Ver [ADR 0008](../DECISOES/0008-previews-isolados.md).

## Tarefa 16 — grade XLSX (contrato candidato)
Nenhum endpoint novo. Projeção vinculada por chave de documento/cofre/versão/hash/renderizador/política e hash do derivado, apenas estado disponível e autorização atual em cada consulta de abas/página. Índices densos de abas visíveis, páginas limitadas, células {row,col,kind,value,cached}, valor literal ou nulo; ausência de cache distinta de vazio. Não retornar IDs, nomes, contagens, SST ou células exclusivas das ocultas; texto renderizado sem HTML. Revogação invalida próxima leitura, não recupera bytes já enviados. Fonte em memória do laboratório não é Gate. Ver [ADR 0008](../DECISOES/0008-previews-isolados.md).

## Tarefa 17 — busca textual (contrato candidato)
Nenhuma rota publicada. Proposta de POST por sessão/CSRF/no-store para evitar termos em URL; escopo explícito de cofres como filtro, nunca concessão; consulta literal limitada, página de hits com id/cofre/versão/título/trecho de texto simples e total do mesmo conjunto autorizado. Autocomplete de título por prefixo, sem ranking global ou caminho físico. Nunca devolver dados de ancestrais/pastas/documentos sem autorização. Revalidar por requisição, ignorar respostas obsoletas no cliente, não prometer retirada de dados já entregues. Ver [ADR 0009](../DECISOES/0009-busca-autorizada.md).

## Tarefa 18 — contrato candidato de portabilidade
Nenhuma rota publicada. Futuras prévias/importações exigem sessão/CSRF, capacidade import e confirmação ligada ao hash/versão/escopo; exportação exige export explícito, snapshot e reautorização em criação/publicação/retirada, expiração e no-store. Erros neutros, sem caminhos privados. Ver [ADR 0010](../DECISOES/0010-portabilidade-cofres.md).

## Tarefa 19 — hardening HTTP local
Host não-loopback recebe 403 neutro antes de rotas; sem novo endpoint. No-store e CSP de mesma origem em respostas Laravel; sem CORS. A readiness é CLI, não expõe dependências em HTTP. MFA e trilha de auditoria não publicadas. Ver [ADR 0011](../DECISOES/0011-hardening-operacional.md).

## Tarefa 24 — contrato candidato de automação (não publicado)

Nenhuma rota nova; `/api/v1/vaults/{vault}/notes` continua proposta. Bearer com segredo de 256 bits, escopos read/create/write, expiração exclusiva, ACL atual por ação e objeto; pasta exata na PoC. Paginação limitada antes de serializar, rate limit por token/ator e IP (política pendente). Proposta de erros 401 credencial inválida, 403 ação negada, 404 objeto fora do escopo, 409 conflito/idempotência divergente, 429 limite, 503 indisponível, no-store; não são contrato ativo. Sem token em URL ou resposta após emissão inicial. 

Cabeçalhos candidatos: X-Cianita-Subscription, X-Cianita-Event, X-Cianita-Timestamp (segundos UTC), X-Cianita-Signature (hex HMAC-SHA256). Mensagem exata: v1 + LF + subscription UUID + LF + event UUID + LF + timestamp decimal + LF + bytes brutos do JSON. Corpo limitado a 4096 bytes no ensaio, sem título/texto/caminho. Verificar assinatura e janela antes da reserva única durável por subscription/event; corpo divergente é conflito, repetição idêntica não reaplica efeito. Sem endpoint/receptor ativo. [ADR 0003](../DECISOES/0003-api-e-eventos.md).

## Organização lógica (07)

GET /api/vaults/{vault}/folders retorna vault_id, vault_name, tree_version, can_manage, folders (id,parent_id,vault_id,name,version,archived,path) e notas ativas com folder_id. POST no mesmo endpoint cria com folder_name,parent_id (null raiz),tree_version. POST /{folder}/actions/{rename|move|archive|restore} exige tree_version e version; rename recebe folder_name, move recebe parent_id, ambos retornam preview sem confirm=true. POST /notes/{note}/move exige as mesmas versões e parent_id; preview antes de confirmação. POST /rename-vault com name e tree_version. Sessão/CSRF, titular nas mutações, ACL direta nas leituras; 403 sem acesso, 404 para objeto/destino fora do escopo, 409 conflito/colisão/ciclo/arquivamento, 422 nome inválido. Nenhum endpoint de exclusão física ou movimento entre cofres. Links não são reescritos.

## ACL granular (08)

GET /api/vaults retorna owned/direct/grant/subtree; subárvore recebe nome genérico e owner_id null. can_edit do cofre indica escrita na raiz, não em todas as pastas; can_edit por nota informa escrita efetiva. GET /api/vaults/{vault}/folders retorna somente pastas/paths autorizados, parent_id null quando ancestral não visível, can_create por pasta. POST /notes aceita folder_id opcional, null raiz; idempotência inclui destino. Sem capacidade da ação em qualquer escopo: 403; alvo invisível/estrangeiro/ausente: 404; alvo legível sem escrita: 403. Mutações de nota reautorizadas no journal e versões 409 mantidas. Nenhuma rota de concessão pública até tarefa 09.

## Rotas adicionais da cópia local r1 (sem homologação)

As rotas abaixo estão no código entregue, sob autenticação/sessão ativa e no-store. Não representam contrato estável. A autorização é reavaliada pelo AccessResolver sob transação.

| Método e rota | Ação |
| --- | --- |
| GET/POST `/vaults/{vault}/sharing` | Listar concessões gerenciáveis / conceder a conta ou grupo, via GrantService |
| POST `/vaults/{vault}/sharing/{grant}/revoke` | Revogar concessão e derivações |
| POST `/vaults/{vault}/sharing/legacy/{member}/revoke` | Titular remove vínculo histórico |
| GET `/vaults/{vault}/archive` | Listar notas arquivadas autorizadas, paginadas |
| POST `/vaults/{vault}/archive/{note}/restore` | Restaurar com versão esperada |
| POST `/api/vaults/{vault}/notes/{note}/preview` | HTML reconstruído; metadados candidatos; corpo de rascunho apenas quando possui escrita |
| GET `/api/vaults/{vault}/notes/{note}/references` | Referências/backlinks da versão salva, snapshot integral limitado |
| POST `/api/vaults/{vault}/search` | Consulta textual autorizada, `{query}`, resposta `{data, partial}` |
| GET `/vaults/{vault}/notes/{note}/download` | Markdown salvo autorizado |
| GET `/vaults/{vault}/export-markdown` | ZIP síncrono de notas ativas e diretórios, somente capacidade export da raiz |

Importação individual usa POST de criação de nota existente e identificador de operação. Sem novo schema; eventos de ACL nesta interface registram somente IDs no log. Limites e testes pendentes em [entrega local](../DESENVOLVIMENTO/ENTREGA_LOCAL_2026-12-12.md).


## Extensões locais r4 — não homologadas

`POST /api/vaults/import`: sessão ativa, CSRF, 3/min; JSON `{kind: folder, name, entries: [{path, encoded}]}` ou `{kind: zip, name, encoded}`, bytes em base64. Validação integral e criação de novo cofre privado; 201 com `id`, `name`, `complete`, `notes`, `total`, `ignored`; lote pode falhar parcialmente após criação. Não repetir sem conferir lista e journal. 422 para entrada incompatível, 413 para corpo acima de 6 MiB. `GET /api/vaults/{vault}/notes/{note}/history[/{revision}]`: proprietário atual, autorização serializada, 30/min; lista COMMITTED paginada por `before` (50), detalhe com corpo verificado por hash, versão corrente; restauração por PUT existente com versão corrente e chave de idempotência. Nada é retornado a colaboradores ou administradores de instância por papel global. `GET /vaults/{vault}/sharing?folder_id=...` pré-seleciona apenas pasta com capacidade de share. Ver [contrato visual](../DESIGN/SELECAO_DE_COFRES_E_MENUS.md). Sem schema novo.

## Contratos locais r5

`GET /api/space/trash` devolve `{data:[{id,vault_id,vault_name,title,version,deleted_at,can_restore}],partial}` por sessão ativa e ACL de leitura, limitado a 100 cofres, 50 notas por cofre, 100 resultados. Restauração usa POST existente com versão e Policy/resolver. `GET /api/space/usage` devolve `{data:{vaults,notes,revisions,markdown_bytes,measurement_complete,measured_objects,total_objects,unavailable_objects}}`; titularidade própria, no-store, sem nomes de arquivos; até 1000 objetos regulares Markdown confirmados/legados, não valida hash ou cota. Ambas as rotas usam middleware autenticado, conta ativa e throttle. Renomear usa POST folders/rename-vault com tree_version. Ver [contrato de UX](../DESIGN/MEU_ESPACO_E_WORKSPACE.md). Feature tests adicionados, não executados neste ambiente.

## Revisão local r12 — prévia editorial

`POST /api/vaults/{vault}/notes/{note}/preview` acrescenta `data.frontmatter` (`null` ou `{properties: mapa|null, raw:string|null}`). `html` passa a representar somente o corpo quando há frontmatter delimitado; cliente antigo continua recebendo `metadata`, `version`, `html`. Fallback não suportado retorna `raw` para apresentação escapada. ACL de leitura/escrita do rascunho, limite de 64 KiB, verificação de versão e resolução de links permanecem. Nenhum acesso a originais de outro escopo.

## Revisão local r13 — mapa mental

`GET /api/vaults/{vault}/graph`: mantém `data.available`, `nodes[{id,title}]`, `edges[{source,target}]` e acrescenta `data.partial` quando disponível. A resposta não trunca por quantidade de notas/arestas; nós são notas Markdown ativas do cofre integral autorizado; originais binários e arquivados não participam. Se fonte não analisável, não presumir aliases nem vínculos; `partial=true` e somente conexões verificáveis. Se caminhos inválidos impedirem índice confiável, nós são retornados sem arestas, com `partial=true`. ACL parcial retorna a mesma resposta indisponível (sem títulos/contagens); acesso negado permanece 403. Erro de leitura/hash não se transforma em dado completo. `references` mantém formato e requer análise integral; teto de quantidade removido. Throttling, no-store, sessão, autorização serializada e controles por fonte preservados. Não alterou schema. [Contrato de interface](../DESIGN/NAVEGACAO_E_ICONOGRAFIA_R13.md).

## Revisão local r15

`POST /api/vaults/{vault}/notes/{note}/preview`: allowlist de HTML reconstruído, inclui `img` com URL interna por UUID ou botões wiki sem href. `GET /vaults/{vault}/notes/{note}/image`: sessão ativa, leitura e download no escopo do item, original ativo, hash/tamanho/MIME/dimensões, no-store e nosniff; apenas PNG/JPEG/WebP, 415 para formato não compatível, 404/403 para alvo indisponível, 503 para divergência de original. Limitação de trânsito separada. Referências de títulos usam outline único e versão da origem; escopo parcial não é ampliado. [Contrato](../DESIGN/LEITURA_E_REFERENCIAS_R15.md).
