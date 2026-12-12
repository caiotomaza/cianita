# Contratos HTTP e eventos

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
