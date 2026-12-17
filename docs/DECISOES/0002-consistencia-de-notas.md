# ADR 0002 — Consistência PostgreSQL e Markdown

**Status:** decisão adotada para prova experimental alpha; **não homologada** para dados importantes. [Issue #3](https://github.com/caiotomaza/cianita/issues/3).

## Problema e alternativas

PostgreSQL e filesystem não compartilham transação. A implementação anterior sobrescrevia o arquivo antes de confirmar metadados; uma compensação em catch não cobria crash.

| Alternativa | Avaliação |
| --- | --- |
| Journal PostgreSQL e objetos Markdown imutáveis com SHA-256 | **Escolhida para prova experimental:** preserva versões e permite reconciliação conservadora; aumenta storage e complexidade |
| Corpo PostgreSQL, exportando Markdown | Atomicidade mais simples, porém muda a arquitetura de Markdown privado |
| Sobrescrever arquivo e compensar | Rejeitada: não cobre SIGKILL ou commit incerto |
| Snapshots sem journal | Insuficiente para detectar e reparar uma operação recente |

## Protocolo adotado para notas novas

1. **PREPARED:** transação PostgreSQL grava uma revisão contendo cofre, nota, operação, versão-base, versão-alvo, título e SHA-256. Nota nova inicia com versão 0 e sem referência publicada. Edição bloqueia linha, verifica hash da revisão atual e exige versão recebida e ausência de operação preparada.
2. **WRITE:** escrever temporário privado e publicar um objeto novo, identificado por UUID de revisão, sob vaults/{cofre}/notes/{nota}/revisions/. Nenhum objeto anterior é sobrescrito. Validar os bytes e SHA-256 após publicação.
3. **COMMITTED:** segunda transação verifica estado preparado, escopo, versão-base e hash; atualiza simultaneamente título, versão, referência atual e estado da revisão.
4. **CRASH:** operação pode permanecer preparada, com arquivo presente ou ausente. A versão antiga continua apontada; não há exclusão nem compensação destrutiva. Pode existir commit com resposta HTTP perdida.
5. **RECOVERY:** comando **php artisan notes:reconcile** faz somente inspeção; com **--apply**, só confirma revisão preparada com objeto íntegro e versão-base atual. Reexecução não muda versão confirmada. Arquivo ausente, hash divergente, versão posterior ou nota arquivada geram investigação; não reparar por adivinhação.
6. **ARCHIVE/RESTORE:** alteram somente metadados em transação, com lock, versão e validação do objeto. Incrementam versão lógica, não removem Markdown. Autorização no backend e vínculo por cofre são obrigatórios.

Invariantes: revisões anteriores são imutáveis; o apontador de leitura só pode referenciar revisão confirmada do mesmo cofre/nota; erros retornam 409/503 sem descarte automático do corpo local; reconciliador não exclui órfãos, não sobrescreve versão nova e nunca presume que uma requisição recebeu confirmação.

## Restrições e trade-offs

O journal não substitui backup. Hash detecta corrupção, mas não reconstrói arquivo ausente. O driver filesystem do Laravel não prova fsync de conteúdo/diretório em queda de energia. Uma operação interrompida antes da gravação durável pode deixar corpo recuperável apenas no rascunho do navegador. Storage aumenta enquanto não houver política segura de retenção e garbage collection. Nada nesta ADR promete compatibilidade com Obsidian.

## Migração e recuperação de notas anteriores

**Sem migração automática de dados.** Migration adiciona esquema; o Markdown legado permanece legível no caminho anterior, mas gravações são bloqueadas com 503 até migração supervisionada. Protocolo planejado:

1. Congelar gravações; capturar **backup PostgreSQL + volume no mesmo ponto lógico** e verificar restauração em ambiente isolado.
2. Inventariar notas ativas/arquivadas e hashes, sem incluir corpo em logs.
3. Sob lock e pré-verificações, **copiar** cada arquivo para novo objeto imutável, validar hash/leitura e só então publicar referência transacional. Nunca mover nem excluir original.
4. Testar contagem, hash, versionamento, permissão, falha de processo, restauração e reversão em conjunto sintético.
5. Recuperar falha por roll-forward investigado ou restauração do snapshot pareado; **git revert** e rollback de schema isolado não recuperam conteúdo.

**A ferramenta de migração legada ainda não existe.** Não usar migrations destrutivas ou scripts improvisados sobre dados existentes.

## Proposta de classificação e baseline legada (tarefa 02)

**PoC reversível, sem migrador operacional.** A issue #4 ainda não comprova restore; a baseline #14 foi integrada; a PoC #16 não comprova restore e a auditoria deve passar no SHA exato. O componente puro `LegacyMigrationPlanner` recebe metadados de uma nota, todas as revisões fornecidas pelo chamador, escopo esperado e hashes observados/esperados. Não lê DB/FS, não autoriza operador, não executa lock nem cria ponteiro. Nenhum comando dry-run ou apply exposto. RF-05, RNF-03/07/10, CX-RF-20 e CX-RNF-11 (provisórios), T04/T07 permanecem sem aceite integral. D05/D06 não aprovadas.

Classificar como candidata somente nota no cofre esperado, UUID válido, versão lógica positiva com margem para incremento no PostgreSQL (máximo integer 2147483647), estado de arquivamento explícito, revision_id nulo, sem revisões registradas e com hash do legado igual ao hash esperado do snapshot. Versão zero, journal preparado, história sem ponteiro, referência cruzada/inexistente ou hash ausente/divergente exigem investigação. Uma referência atual confirmada no mesmo escopo com hash observado válido recebe `already_versioned`, não prova migração anterior nem integridade de todas as revisões. Repetir a mesma entrada produz a mesma classificação. O relatório não inclui títulos, corpos, caminhos ou hashes, apenas status, UUID válido no escopo e, para candidatos, versão e estado de arquivamento; UUID também é metadado privado.

**Hipótese de mapeamento — não aprovada:** materializar uma baseline de conteúdo com versão igual à versão lógica atual, preservar `notes.version`, título, timestamps e `deleted_at`, sem inventar histórico de versões ou autoria (não existe autor da nota/revisão no esquema atual). A versão de conteúdo anterior do legado é desconhecida, inclusive quando houve arquivamentos/restaurações. Não reutilizar `finalize()` como se fosse uma edição: ele exige incremento de versão, rejeita notas arquivadas e reconhece apenas create/update. A semântica de operation/base_version e uma eventual evolução do reconciliador precisam de decisão e ensaios antes da aplicação.

**Gates do futuro migrador:** exigir snapshot pareado autenticado e restore comprovado, exclusividade de todos os escritores, inventário íntegro de DB e arquivos, leitura binária sem normalização, validação de caminhos/links e proteção contra TOCTOU. Verificar escopo e estado sob lock, criar objeto exclusivo sem overwrite, comparar bytes/hashes, provar durabilidade, publicar somente em transação que revalida invariantes e preserva metadados. Não copiar se o legado estiver ausente ou divergente; não apagar originais ou objetos desconhecidos. Tratar commit incerto por inspeção conservadora e roll-forward verificado ou restaurar par DB/volume isolado. Sem restauração comprovada, não executar migração real. A PoC não verifica a procedência dos hashes nem a completude dos metadados recebidos.

Ver [modelo de dados](../ARQUITETURA/MODELO_DE_DADOS.md), [backup](../INFRAESTRUTURA/BACKUP_E_RESTAURACAO.md) e [testes](../DESENVOLVIMENTO/TESTES_E_QUALIDADE.md).

## Auditoria e PoC de durabilidade — tarefa 03

**Proposta experimental, sem mudança do protocolo ativo.** Pré-requisitos #4 (restore) e migração legada ainda não cumpridos; a baseline #14 foi integrada e as PoCs #16/#17 não satisfazem os requisitos operacionais; a auditoria deve passar no SHA exato. RF-05/06, RNF-03, CX-RF-20, CX-RNF-07 e T03/T04 permanecem sem homologação integral. CIANITA-ERS-001 rev. 0.1, pp. 15–17: CX-RNF-07 trata cotas/capacidade, não é prova de durabilidade.

- FKs de note_revisions.note_id e vault_id e notes.revision_id são independentes. O serviço verifica vínculos em leitura/finalização, mas o banco não impõe cofre/nota/revisão compostos. Índice (note_id,status) não impõe unicidade de PREPARED. Propor, após inventário e restore, constraints compostas (incluindo chave única de referência) e índice único parcial para PREPARED, sem reparar/descartar dados automaticamente. Validar schema e migração no PostgreSQL real.
- Reconciliador consulta PREPARED e referências atuais; não examina todo o histórico, legado, órfãos ou todas as combinações de vínculos. A classe pura `JournalInspection` classifica metadados e hashes fornecidos, sem I/O, autorização ou lock. Para update exige referência anterior no mesmo escopo, committed e hash observado válido; valida base, alvo, estado arquivado e UUID físico. Ausência/falha de leitura é ambígua; nunca autoriza descarte. Revisão histórica verificada significa somente hash correspondente nos dados fornecidos, não consistência global. Não alterar o serviço nem o comando atual nesta PoC.
- Candidata de publicação Linux: abrir temporário exclusivo no mesmo diretório, verificar escrita completa, fflush/fsync do arquivo, publicar sem overwrite (hardlink exclusivo como alternativa a rename que substitui destino), fsync do diretório, verificar bytes/hash, retirar apenas temporário identificado e sincronizar novamente. Se diretórios foram criados, sincronizar seus pais; verificar permissões, links, concorrência e durabilidade do filesystem/montagem/controlador. Teste experimental em diretório temporário já existente no runner; não é implementação no Flysystem nem prova de queda de energia. Falha em qualquer passo impede confirmar journal; preservar objetos para investigação.
- PREPARED sem objeto: proposta de resolução explícita, auditada e autorizada após exclusividade de escritores, snapshot comprovado, verificação de temporários e commit incerto, e confirmação de que não existe corpo recuperável. Registrar estado terminal distinto (nome, transições, trilha e política ainda a aprovar), preservar revisão e último ponteiro; não liberar concorrência por timeout. Não executar transição nesta tarefa.
- Idempotência de criação: propor chave de operação única por ator/cofre com vínculo ao hash do payload e resultado persistido na mesma transação, validação de autorização em reenvio e erro se chave reutilizada com payload diferente. Definir duração/limites antes de implementar. Em timeout/commit incerto não presumir falha nem recriar; recuperar resultado por identidade da operação. HTTP 409/503 e rascunho continuam como no código existente. A API atual não oferece deduplicação de criação.

Sem backup e migração anteriores, sem mudança de constraints, locks, schema ou escrita. A issue #3 permanece P0. Ver [armazenamento](../ARQUITETURA/ARMAZENAMENTO_E_INTEGRIDADE.md) e [testes](../DESENVOLVIMENTO/TESTES_E_QUALIDADE.md).

## Gates pendentes

Os testes instrumentados injetam exceções; um harness adicional executado somente em CI isolada envia SIGKILL real a processo PHP durante criação/edição, antes/depois do commit, e verifica reconciliação. O resultado desse ensaio depende da CI do commit exato. **SIGKILL não prova durabilidade em falha de fsync, disco cheio, corrupção física ou restauração em host limpo.** Exigir PostgreSQL 17 em CI, SIGKILL independente com resultado comprovado, migração legada ensaiada e evidência de hash para concluir a issue. [#2](https://github.com/caiotomaza/cianita/issues/2) foi fechada pela PR #11; a [CI pós-merge da PR #13](https://github.com/caiotomaza/cianita/actions/runs/43769686204) confirmou o ensaio SIGKILL no runner. Permanecem #3 (migração legada/durabilidade) e [#4](https://github.com/caiotomaza/cianita/issues/4) (backup/restore inicial antes da migração legada). Sem esses gates, apenas laboratório com dados sintéticos.

## Extensão candidata a documentos (tarefa 12)

Ver [ADR 0007](0007-originais-privados.md), proposta sem alteração da decisão experimental de notas. Originais privados, quarentena e publicação por journal exigem revalidação de ACL/reserva e política de segurança, além de hash/tamanho e commit; não reutilizar automaticamente finalize/reconcile de notas. #3/#4/#6 permanecem bloqueadores.

## Evolução operacional — tarefa 03

[ADR 0017](0017-journal-duravel-autorizado.md) substitui o caminho ativo de gravação/reconciliação experimental; fsync, publicação exclusiva, ator, epoch, constraints e abortos supervisionados. As seções anteriores permanecem histórico. Não confundir SIGKILL com prova de queda elétrica, não migrar legado nesta tarefa.

## Tarefa 04 — pré-verificação operacional (parcial)

O dry-run `scripts/backup.py plan-legacy` reutiliza o guard e o contrato autenticado do ADR 0016/0017. Compara integralmente o estado lógico e inventário do snapshot da própria origem, valida classificação por cofre/nota, separa tombstones versão zero, revisões existentes e candidatos ativos/arquivados. Relatório agregado com HMAC de domínio próprio, não é token de autorização. Não grava objetos, não publica ponteiro nem inventa edição/autoria; falha fechada em divergência. A origem permanece parada, sem reinício automático. Alternativa rejeitada: registrar baseline como operação update fictícia para satisfazer a constraint de incremento. A constraint vigente não representa migração sem incremento; implementar operação explícita em migration aditiva, validação do contrato de backup/reconciliação e prova de restore do snapshot específico antes de disponibilizar aplicação. Nenhum gate P0 ou issue encerrado.

## Evolução da tarefa 04 — baseline legada operacional

DDL aditivo introduz operação `baseline` exclusivamente COMMITTED, base_version = version >= 1, autoria/epoch/request_id nulos: observação do conteúdo legado, não edição histórica. Transação única de lote em PostgreSQL, locks de tabelas NOWAIT contra concorrência SQL, revalidação de escopo, epoch, metadata e bytes. A cópia imutável determinística antecede o commit; checkpoint HMAC fora do storage privado e marcador persistente impedem abrir runtime até validação. Após commit incerto, digest normalizado exclui exclusivamente as baselines esperadas e zera seus ponteiros para comparar o ponto original; validação de cada revisão e objeto é obrigatória. Não limpar temporários/órfãos ambíguos; preservar e investigar, restore pareado em ambiente novo se necessário. Nenhum incremento, alteração de updated_at/deleted_at, remoção de original ou atribuição de autoria. A reconciliação verifica baseline única, posição inicial, hash de original e revisão. A implementação exige comprovante de restore de boot distinto, firmado pelo operador com HMAC do backup; não é atestado externo ou defesa contra root/chave comprometida. Core-v3, contrato interno v4; fingerprints medidos em [CI 48855128907](https://github.com/caiotomaza/cianita/actions/runs/48855128907), diferença de casts equivalentes após pg_restore. A execução do ensaio DDL foi real, o job integral falhou antes de registro do novo schema; não usar como aprovação. Aceite da migração depende da CI final. Substitui o estado parcial do dry-run acima, sem alterar histórico.
