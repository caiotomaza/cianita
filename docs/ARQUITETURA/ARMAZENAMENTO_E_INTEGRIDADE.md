# Armazenamento, integridade e concorrência

**Status:** nova persistência experimental em revisão; não homologada para dados importantes.

## Duas formas de armazenar notas

- **Revisão nova:** vaults/{cofre}/notes/{nota}/revisions/{revisao}.md no disk local privado. Cada revisão é um objeto imutável separado, publicado a partir de temporário.
- **Legado:** vaults/{cofre}/notes/{nota}.md preservado para leitura. Edição bloqueada até backup e migração supervisionada.

PostgreSQL guarda em **notes** a versão lógica e o identificador da revisão confirmada. **note_revisions** registra o estado preparado/confirmado, versão-base, versão-alvo, título e hash SHA-256. Criar começa com versão 0 e revisão não publicada; a listagem ignora notas nessa situação.

## Sequência e reconciliação

Após o primeiro commit do journal (prepared), o backend grava um objeto novo, verifica SHA-256 e, numa segunda transação sob lock, publica a referência e marca a revisão committed. Nenhuma escrita posterior modifica a versão anterior. Antes de atualizar, lê e verifica o objeto atual.

Em falha, um objeto pode estar ausente ou existir sem referência atual. Nova escrita sobre nota pendente retorna 409; leitura de revisão ausente/divergente retorna 503. **notes:reconcile** apenas inspeciona; **notes:reconcile --apply** promove operação preparada somente se hash, cofre, versão-base e estado coincidem. Sem limpeza automática ou overwrite.

DELETE exige a versão recebida, arquiva só metadados e incrementa versão; POST de restore usa lock, exige versão válida e autorização do cofre. Não há exclusão física de notas pelo fluxo HTTP.

## Publicação candidata sem sobrescrita

A PoC de laboratório da [ADR 0002](../DECISOES/0002-consistencia-de-notas.md) testa fsync de arquivo/diretório e hardlink no filesystem temporário do runner, com colisão de destino e erro de escrita via /dev/full (ENOSPC sintético). Não habilita hardlink em storage real, não altera NoteWriteService e não prova comportamento de NAS, energia, rede ou cache de controlador. A classificação em memória `JournalInspection` não examina o disco nem substitui autorização e revalidação sob lock.

## Limites de garantia

Não há atomicidade entre banco e filesystem, nem garantia comprovada de fsync/queda de energia. Reconciliação nunca inventa bytes perdidos: integridade inválida exige investigação e backup pareado. Revisões legadas ainda não podem ser migradas pela aplicação. Não prometer recuperação de dados sem execução de testes PostgreSQL e crash real.

Veja [ADR 0002](../DECISOES/0002-consistencia-de-notas.md), [modelo de dados](MODELO_DE_DADOS.md) e [runbook](../RUNBOOK.md).

## Caminhos lógicos (proposta)

A [ADR 0005](../DECISOES/0005-caminhos-logicos.md) separa nome e caminho lógico de UUID de nota/revisão. A PoC valida somente metadados fornecidos em memória, não lê nem move Markdown, não altera journal e não comprova integridade de disco. Associação futura à raiz exige snapshot pareado restaurado, inventário e verificação de hashes e referências; não renomear, excluir ou sobrescrever arquivos físicos.

## Tarefa 10 — rascunho experimental em memória

A PoC de estado do editor não lê nem grava Markdown no filesystem, não altera journal/reconciliação e não resolve commit incerto. Versão igual após 409/503 não libera reenvio automático; comparação manual exige leitura autorizada de versão posterior. Encerramento/revogação observada descarta referências da PoC; sem recuperação após crash do navegador ou persistência independente. A política D05 e os gates #3/#4 continuam pendentes. Ver [editor](EDITOR_E_INTEROPERABILIDADE.md).

A correção HTTP da tarefa 10 exclui `body` de TrimStrings para preservar a fonte antes do cálculo SHA-256. Não modifica o protocolo do journal, arquivos ou revisões antigas. A regressão Feature verifica conteúdo/hash de revisões e leitura. Ver [editor](EDITOR_E_INTEROPERABILIDADE.md).

## Tarefa 12 — extensão candidata para originais

[ADR 0007](../DECISOES/0007-originais-privados.md) estende conceitualmente a ADR 0002: reserva, quarentena privada, validação estrutural/scan vinculados ao hash, PREPARED, publicação imutável e COMMITTED sob revalidação de ACL/versão/reserva; temporários, originais e derivados em namespaces privados separados. Nome lógico nunca caminho físico; sem deduplicação entre cofres. Hash divergente, disco cheio, commit incerto ou revogação bloqueiam exposição; preservar evidência e original, sem limpeza automática. PoC OriginalPublicationCandidate apenas simula transições; sem I/O, FS/PG/locks ou recuperação de documentos. Protocolo de notas inalterado. Gates #3/#4/#6 continuam pendentes.
