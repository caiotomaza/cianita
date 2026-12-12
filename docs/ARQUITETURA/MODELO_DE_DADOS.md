# Modelo de dados e evolução do domínio

**Status:** esquema anterior mantido como referência + migração aditiva experimental de revisões; propostas futuras claramente separadas. Fonte verificável: `database/migrations/2026_11_15_000001_create_vaults_and_notes_tables.php` e migrations padrão de usuários, jobs e cache.

## Modelo anterior (notas legadas)

```mermaid
erDiagram
 USERS ||--o{ VAULTS : possui
 USERS ||--o{ VAULT_USER : integra
 VAULTS ||--o{ VAULT_USER : contem
 VAULTS ||--o{ NOTES : abriga
 USERS {
  bigint id PK
  string name
  string email
  string password
  timestamp email_verified_at
 }
 VAULTS {
  bigint id PK
  bigint owner_id FK
  string name
  timestamp created_at
  timestamp updated_at
 }
 VAULT_USER {
  bigint vault_id PK,FK
  bigint user_id PK,FK
  string role
  timestamp created_at
  timestamp updated_at
 }
 NOTES {
  uuid id PK
  bigint vault_id FK
  string title
  unsignedInteger version
  timestamp deleted_at
  timestamp created_at
  timestamp updated_at
 }
```

| Tabela | Semântica e restrições verificadas |
| --- | --- |
| `users` | Id, nome, email único, hash de senha e dados de sessão padrão do Laravel |
| `vaults` | Id numérico, `owner_id` com FK para usuário, nome até 120 caracteres |
| `vault_user` | Chave composta (`vault_id`, `user_id`), `role` texto com padrão `viewer`, sem enum/check no banco |
| `notes` | UUID, `vault_id`, título até 180, versão inteira iniciando em 1, `deleted_at` para soft delete |

**Importante:** o dono não precisa de linha duplicada no pivot `vault_user`. A regra de dono é o campo `owner_id`. O esquema não impõe validação de nomes únicos por cofre, caminhos lógicos ou limites de armazenamento. O relacionamento de exclusão em cascata entre usuários/cofres/notas deve ser revisado antes de permitir exclusão administrativa real: pode haver perda indireta.

## Regra da nota

O banco contém metadados e versão; o corpo da nota atual está no disco privado, em `vaults/{vault_id}/notes/{note_uuid}.md` relativo ao disk `local`. Esse caminho **não** preserva a estrutura original de um cofre Obsidian. Nome/título alterados não alteram o arquivo físico.

Invariantes exigidos em todas as versões:

1. `note.vault_id` deve existir, e uma nota só pertence a um cofre.
2. O usuário autenticado deve ter acesso ao cofre e ao tipo de operação.
3. A versão da nota precisa corresponder à revisão esperada em operações concorrentes.
4. A integridade entre metadados e arquivo deve poder ser reconciliada após falha.
5. Uma nota arquivada não deve ser retornada por operações normais, mas seu conteúdo precisa ser recuperável conforme política.

## Evolução proposta — além da migração experimental de revisões

| Entidade futura | Campos/ideias candidatos | Dependências |
| --- | --- | --- |
| `vault_paths` ou `notes.path` | Caminho lógico único por cofre, árvore de pastas, normalização | ADR de caminhos e importação |
| `attachments` | Id, cofre, caminho privado, MIME detectado, tamanho, hash, criador | Autorização, cotas e AV opcional |
| Histórico adicional de revisão e autoria | Auditoria de autor, retenção e GC ainda não implementadas | Migração experimental, operação e backup |
| `audit_events` | Ator, ação, escopo, recurso, resultado, correlação | Redaction e privacidade |
| `api_tokens` | Token hasheado, escopos por cofre, expiração, revogação | Modelo de autorização e auditoria |
| `webhook_subscriptions/deliveries` | Endpoint validado, eventos permitidos, tentativas e idempotência | SSRF, fila, observabilidade |
| `backup_manifests` | Versão do formato, hashes, snapshot lógico, local seguro | RPO/RTO e restore testado |

Não criar tabelas apenas porque aparecem nesta lista; aprovar formato, cardinalidades, índices, políticas de retenção e migrações em issue/ADR antes de codificar. Ver [armazenamento](ARMAZENAMENTO_E_INTEGRIDADE.md), [permissões](../SEGURANCA/MATRIZ_DE_ACESSO.md) e [requisitos](../ESCOPO_E_REQUISITOS.md).


## Extensão implementada para revisão experimental

A migration 2026_11_15_000002_create_note_revisions.php adiciona **notes.revision_id** (FK nullable para note_revisions) e **note_revisions**: id UUID PK; note_id UUID FK; vault_id FK; operation; base_version; version; title; sha256 de 64 caracteres; status; timestamps. Índice por nota e estado. O UUID do objeto privado é derivado exclusivamente da revisão, não de input de caminho de usuário.

A revisão preparada é confirmada junto com o apontador atual numa transação. Status apenas **prepared** ou **committed** no protocolo inicial. Arquivamento e restore incrementam **notes.version** sem criar novo corpo; por isso a versão lógica pode exceder a versão de conteúdo da revisão referenciada.

Notas antigas apresentam revision_id nulo e version >= 1; continuam legíveis sem checksum histórico, mas não editáveis até migração supervisionada. Notas recém-preparadas têm version 0 e não aparecem na listagem. Não executar migração automática de conteúdo. Ver [ADR 0002](../DECISOES/0002-consistencia-de-notas.md).

### Baseline de conteúdo legado — proposta

A PoC `LegacyMigrationPlanner` classifica apenas metadados fornecidos em memória. Propõe uma baseline na versão lógica existente, sem incremento nem fabricação de autoria ou histórico; o esquema não registra autor de nota/revisão. O mapeamento de operation/base_version ainda não foi decidido. Não há novo esquema ou mudança de persistência nesta tarefa. Consulte a [ADR 0002](../DECISOES/0002-consistencia-de-notas.md); migração segue bloqueada pelo restore da issue #4.

### Conta e espaço pessoal — proposta D01

Ver [ADR candidata 0004](../DECISOES/0004-identidade-e-espacos.md). Nenhuma migration ou associação de cofres nesta entrega; `owner_id` e os vínculos atuais continuam autoritativos. A cascata de exclusão de conta não é um fluxo administrativo aceitável. A futura migração aditiva requer backup restaurado e verificação dos vínculos antes/depois.

### Grupos e espaço coletivo — proposta D01 (tarefa 05)

Modelo candidato: groups, spaces (um por grupo), group_members (unicidade por grupo/usuário), invitations (escopo grupo/destinatário, estado, expiração e identidade opaca). Não existem essas tabelas no schema atual. A PoC não altera owner_id, vínculos, autoria ou caminho físico; toda migração depende de backup restaurado, D01/titularidade e constraints/locks validados. Ver [ADR 0004](../DECISOES/0004-identidade-e-espacos.md).

### Árvore lógica — proposta (tarefa 06)

Ver [ADR 0005](../DECISOES/0005-caminhos-logicos.md). Candidata: folders com ID, vault_id, parent_id nulo para raiz lógica, nome e chave de colisão; notes.folder_id opcional. FKs compostas de cofre/pasta e unicidade por raiz/irmãos exigem ensaio PostgreSQL; evitar NULL distinto na unicidade da raiz. Não alterar esquema atual. Títulos não são nomes de arquivo; namespace de notas/anexos e colisões de exportação permanecem abertos.

### ACL aditiva — proposta D02

Concessões candidatas vinculam principal usuário/grupo, cofre, pasta opcional, papel e capacidades delegadas explícitas. FKs compostas de escopo, unicidade, estado ativo e geração de autorização precisam de decisão e ensaios reais. Não existem tabelas ACL; nenhuma migração de vault_user foi efetuada. Ver [ADR 0006](../DECISOES/0006-acl-cofres-pastas.md).

## Tarefa 11 — índice derivado candidato (não persistido)

PoC de análise e grafo em memória; não há tabela de tags, links ou propriedades. Proposta futura: snapshot derivado por (vault_id, note_id, versão lógica, revision_id, SHA-256, versão do parser), propriedades/tags/aliases e destinos brutos por ordinal, sem armazenar corpo inteiro nem tratar resultado resolvido como ACL. FKs compostas por cofre, unicidade por versão e validação de estados; publicação idempotente somente após leitura/hash da revisão confirmada e revalidação do ponteiro/versão, nunca de PREPARED ou legado não verificado. Arquivar, restaurar, alterar caminho/alias ou ACL invalida visão; mesmo corpo pode ter nova versão lógica. Resolver contra metadados atuais autorizados, não confiar em IDs resolvidos históricos. Rebuild em geração isolada, troca atômica após conferência de versões, reindexação incremental e falha neutra/indisponível quando incompleto; sem excluir originais. Política de descarte de derivados D05, limites D04, schema, locks, job e backup/restore ainda não aprovados. Ver [editor](EDITOR_E_INTEROPERABILIDADE.md) e [armazenamento](ARMAZENAMENTO_E_INTEGRIDADE.md).

## Tarefa 12 — modelo candidato de acervo

[ADR 0007](../DECISOES/0007-originais-privados.md) proposta, sem migration. documents: UUID, vault_id, folder_id nullable, nome original e chave lógica candidata, version, estado, deleted_at, current_original_id; document_originals: UUID, document_id/vault_id, size, sha256, MIME observado/validado, estado, política/versão de scanner e identidade opaca de armazenamento; journal: operação, versão base, ator, geração ACL, reserva, hash/tamanho, timestamps. FKs compostas por cofre e vínculo ao objeto, sem cascade destrutiva; restrições de unicidade/namespace ainda dependem de ADR 0005. Reserva de quota serializada por cofre e capacidade global; contabilização/retention D04/D05 a aprovar. Anexo é referência autorizada, não cópia implícita. Markdown editável segue Note; derivados de preview separados e não autoritativos. Sem tabela operacional, migração ou mudança do esquema atual.

## Tarefa 17 — índice de busca candidato
[ADR 0009](../DECISOES/0009-busca-autorizada.md): tabela temporária de laboratório com UUID nota, cofre, versão lógica, revisão, hash, título, título normalizado, trecho e tsvector ponderado; GIN e Btree. Nenhum schema persistente, ACL duplicada ou autoridade de acesso no índice. Rebuild por savepoint, versão/hash atuais cruzados nas consultas. Caminho, ACL por pasta/grupo, geração persistente, acervo e publicação concorrente pendentes.

## Tarefa 18 — portabilidade
Sem schema novo. Candidato de lote futuro: operação, ator, cofre, pasta, geração ACL/árvore, manifesto/hash, versões esperadas, quota/reserva e journal; estado não visível até commit verificado. Exportação: snapshot de versões, artefato privado, hash, expiração e geração ACL; não persistir ACL de terceiros no ZIP. Ver [ADR 0010](../DECISOES/0010-portabilidade-cofres.md).

## Tarefa 19 — identidade e auditoria propostas
Sem schema novo. Futuro segundo fator: segredo protegido, contador consumido, geração de credencial, códigos HMAC de uso único e expiração, com atomicidade e revogação de sessões; trilha de auditoria separada por ator/alvo opacos, ação/instante/resultado, retenção D05. Nenhuma conta ou sessão atual recebe MFA. Ver [ADR 0011](../DECISOES/0011-hardening-operacional.md).

## Tarefa 20 — inventário de recuperação
Sem alteração de schema. O candidato v2 exige as cinco migrations atuais, usuários/cofres/vínculos diretos/notas/revisões; histórico committed, escopo, ponteiro e hash conferidos. Arquivos opacos preservados sem atribuir ACL ou estado de original. Grupos, grants, originais, índices, auditoria e MFA ainda não persistidos; evolução de inventário depende dos modelos aceitos. Ver [ADR 0012](../DECISOES/0012-backup-pareado-laboratorio.md).

## Tarefa 22 — índice documental candidato
A extensão da [ADR 0009](../DECISOES/0009-busca-autorizada.md) usa fontes e índice PostgreSQL **temporários de teste**, chave por original/derivado/versão/política/renderer/extrator, estado ready/no_text e hash textual, snippet e tsvector. Não persistir ACL no derivado; cruzar fonte atual e vínculo no início, publicação e consulta. Sem tabela de documentos, migrations ou alteração do modelo ativo; rebuild não é backup de originais.

## Tarefa 23 — navegação candidata
Grafo e outline são derivados reconstruíveis da nota ativa/versão/hash e snapshot autorizado; favoritos seriam preferências primárias privadas por (user_id, vault_id, note_id), não ACL. Nesta PoC somente memória/fixtures, sem schema, alteração de dados ou política de descarte. [ADR 0005](../DECISOES/0005-caminhos-logicos.md).

## Conciliação de direção (tarefa 00)

[ADR 0013](../DECISOES/0013-baseline-e-politica-alpha.md) decide D01/D02 quanto a espaços únicos, preservação de IDs/titularidade e ACL aditiva. As propostas de tabelas, migrações, chaves, constraints e algoritmos acima ainda não representam schema implantado; validação e migração segura continuam nas tarefas 05–09. D04/D05 mantêm parâmetros e retenção pendentes.

## Journal operacional — tarefa 03

Migration incremental `2026_12_11_000001_harden_note_journal`: vault.authorization_epoch (incrementada por mutação de grant/titularidade no PostgreSQL), note_revisions.actor_id (FK restritiva, NULL para legado desconhecido), authorization_epoch, request_id opcional UUID único no escopo vault/actor, abort_reason enumerado. Índice parcial de PREPARED por nota e versão committed única, FKs compostas entre nota/revisão/cofre, checks de sequência, estado e hash. ABORTED terminal preserva metadados e bytes sem publicar; criação abortada versão 0 invisível. `notes.revision_id` continua ponteiro do conteúdo confirmado; versão lógica inclui archive/restore. Sem backfill de autoria. Ver [ADR 0017](../DECISOES/0017-journal-duravel-autorizado.md).

### Baseline de legado

A operação de journal `baseline` é COMMITTED e preserva versão lógica, título, UUID, cofre, timestamps e estado arquivado; base_version = version >= 1, autor/epoch/request_id nulos para não inventar autoria. O objeto legado permanece no caminho anterior e deve corresponder ao hash da baseline. O ponteiro muda em transação de lote; objetos novos são imutáveis e o marcador de migração protege commit incerto. Ver [ADR 0002](../DECISOES/0002-consistencia-de-notas.md) e [backup](../INFRAESTRUTURA/BACKUP_E_RESTAURACAO.md).

## Identidade e espaço pessoal (schema core-v4)

A migração `2026_12_11_000003_add_account_identity` acrescenta `users.is_active`, `is_instance_admin`, `credential_epoch` (não negativo), índice único de e-mail normalizado, e `personal_spaces(user_id)` como PK/FK restritiva. O backfill cria uma linha por conta existente; trigger garante criação junto ao usuário. Cofres pessoais são derivados de `vaults.owner_id`, cuja FK PostgreSQL passa a RESTRICT. Não muda IDs, autoria, concessões ou arquivos; transferência explícita muda apenas titular e geração. Contas antigas permanecem ativas sem elevação automática. Migração invalida sessões/tokens antigos. Colisão de e-mail normalizado bloqueia o DDL; não corrige identidades por inferência. Rollback operacional requer backup pareado anterior, restaurado em projeto independente com build compatível; não executar down destrutivo. Não há modelo de espaço coletivo nesta tarefa.

## Grupos e espaço coletivo — core-v5 (06)

`knowledge_groups`: id, nome, timestamps, arquivamento; `collective_spaces(group_id)`: PK/FK 1:1; `group_memberships(group_id,user_id)`: PK composta, papel owner/manager/member, estado e timestamps; `group_invitations`: UUID, grupo, destinatário, emissor, validade, estado, resolução; `group_events`: auditoria opaca, FKs restritivas inclusive convite/grupo composto. Índices parciais garantem no máximo um owner e convite pendente por destinatário/grupo. Constraint triggers PG diferidos exigem espaço e exatamente um titular ativo e nenhum vínculo ativo de conta inativa. `vaults.collective_space_id` é FK anulável: não substitui owner_id nem concessões diretas; cofres anteriores ficam sem associação. Sem exclusão física ou cascade destrutivo; rollback por restore pareado no build anterior. Fingerprints core-v5 medidos, validação integral do head pendente.

## Árvore lógica — core-v6 (07)

`folders(id,vault_id,parent_id,name,name_key,version,archived_at,timestamps)`: FK composta (vault_id,parent_id), chave única por irmão, índice parcial de raiz, sem cascata; `notes.folder_id` anulável, FK composta por cofre; `vaults.tree_version` inicia 0. Constraints PG diferidas recusam ciclos e pasta/nota ativa em pai arquivado; triggers serializam na linha do cofre, serviço valida snapshot integral com NFC/case fold. Migração aditiva: notas anteriores têm folder_id NULL; UUID e arquivos não mudam. Versão lógica de nota aumenta ao mover, referência de revisão não muda. Arquivadas reservam nome e não desaparecem do backup.

## ACL granular (08)

`acl_grants`: id, vault_id, folder_id anulável (raiz = cofre inteiro), user_id ou group_id exclusivos, issuer_id, delegated_from_id, papel, flags allow_import/export/share, revoked_at e timestamps. FK composta para pasta e origem no mesmo cofre. Grant derivado não redelega. Vínculo histórico `vault_user` preservado sem copiar, fonte de grant direto legado. Revogação terminal; nenhuma remoção física no serviço. `authorization_epoch` avança por mutações de ACL, grupo e revogação de sessão relevante; journal conserva versão/hash e preparado antigo não publica.
