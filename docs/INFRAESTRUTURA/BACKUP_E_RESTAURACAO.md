> **R9 local: P0.** Novo esquema de lixeira não homologado no registro de fingerprints. Não usar dados importantes ou habilitar purge antes do novo contrato e restore validado. Ver [entrega r9](../DESENVOLVIMENTO/ENTREGA_LOCAL_R9.md).

# Backup, exportação e restauração

> **Regra vigente desde a R41.** Siga o [fluxo local](../../LEIA-ME-LOCAL.md) na pasta original e exclusivamente na stack `cianita`. Procedimentos anteriores de cópia, stacks paralelas e empacotamento são históricos. ZIP e hash externo somente sob solicitação explícita.

**Bloqueador confirmado na r26 e reproduzido na r29:** o digest `248ff593fb9247500e5a11686df55dd2b254fb6d34f9148f23dc598b73935f98` das migrations não é reconhecido pelo registro `scripts/backup_schema.py` (core-v1 a core-v7). O guard recusa o schema. Não executar backup/restore como procedimento válido para a r29, não remover guard, não ativar expurgo. Rotinas abaixo são contratos/ensaios históricos até compatibilidade e restauração independente comprovadas. Ver [auditoria](../DESENVOLVIMENTO/AUDITORIA_INTEGRADA_R28.md) e [diagnóstico r29](../DESENVOLVIMENTO/ENTREGA_LOCAL_R29.md). `python -B scripts/backup_schema.py` é somente leitura; fixture core-v7 não é recuperação atual.

**Bloqueador:** [#4 — backup consistente e restore testado](https://github.com/caiotomaza/cianita/issues/4). A tarefa 02 introduz rotina manual de laboratório para o núcleo, com aceite condicionado à CI e sem homologação de produção. As seções históricas de PoC abaixo não representam o novo comando. O procedimento vigente está na seção final.

## Distinguir operações

| Operação | Conteúdo/objetivo | Não garante |
| --- | --- | --- |
| **Exportação de cofre** | ZIP/Markdown/anexos para portabilidade de cofre autorizado | Recuperação de usuários, papéis, tokens, configurações |
| **Backup da instância** | Snapshot consistente de banco, storage e configuração/segredos protegidos | Compatibilidade automática com Obsidian |
| **Restauração** | Recriar serviço e reconciliar banco/arquivos a partir de ponto válido | Alterações feitas depois do backup |
| **Versionamento de nota** | Revisões imutáveis experimentais (#13); UI/histórico completo futuros | Substituir backup externo |

## Escopo e consistência

1. PostgreSQL: usuários, cofres, membros, notas, versões e índices/auditoria futuros.
2. `cianita_storage`: notas, anexos futuros e persistência essencial.
3. Configurações e **APP_KEY/segredos** em canal **separado e protegido**.
4. Manifesto versionado: ponto lógico, esquema, versão de app, origem, itens e hashes SHA-256.

PostgreSQL e filesystem são distintos. Executar `pg_dump` e `tar` em instantes diferentes, **sem protocolo**, pode gerar cópia inconsistente. A solução deverá estabelecer janela de manutenção com gravações bloqueadas, snapshot coordenado ou objetos de versão imutável + watermark recuperável; decisão vinculada à [ADR 0002](../DECISOES/0002-consistencia-de-notas.md).

## PoC de manifesto (tarefa 01)

**Experimental, sem comando de backup ou restore.** A baseline documental da tarefa 00 foi integrada (#14); a atualização de segurança #15 é validada separadamente. O bloqueador operacional de backup/restore permanece. A classe pura `app/Services/Backup/BackupManifest.php` é uma prova reversível em memória, sem acesso ao PostgreSQL, filesystem, Redis, CLI ou dados reais. Não altera RF-13, RNF-07/RNF-10 nem aprova CX-RNF-09–11 ou D05/D06 (CIANITA-ERS-001 rev. 0.1, pp. 17–18 e 20).

Contrato de inventário **candidato**, não formato de backup publicado: `format_version=1`, `state=complete` (declaração de completude da lista, não prova de snapshot), `source_commit` SHA Git de 40 dígitos hexadecimais minúsculos, `postgres_major=17`, `entries` com `path`, `size` (bytes inteiros não negativos), `sha256` (64 hex minúsculos). Exige `database.dump` não vazio; permite inventário privado vazio. Arquivos sob `private/` podem incluir legados, revisões, temporários e objetos desconhecidos; não filtrar por extensão. Ordenação determinística; rejeita duplicatas, colisões arquivo/diretório, campos extras, caminho absoluto/relativo inseguro, barra invertida, controles e UTF-8 inválido. Comparar inventário declarado com observado de forma exata (caminhos, tamanho, hash). Erros não reproduzem nomes privados. O manifesto é sensível e não deve ir para logs. Um nome rejeitado deve bloquear a futura captura, nunca ser descartado silenciosamente.

Limites: somente metadados fornecidos pelo chamador; não calcula hash lendo bytes nem valida formato do dump, JSON bruto (inclusive chaves duplicadas), symlinks/hardlinks, imutabilidade, procedência, autenticidade, tamanho global ou estrutura do DB. Não aceitar manifesto como autorização de restore. O chamador futuro deve construir o inventário independentemente a partir de bytes capturados, usando staging privado, validação de caminhos/links sem TOCTOU, limites acordados, autenticação do manifesto por canal confiável e comparação antes de publicar. A PoC pressupõe Linux case-sensitive; regras de portabilidade e normalização ainda não aprovadas. Não existe promessa de compatibilidade de versões entre commits.

### Protocolo restante a projetar e testar (não implementado)

- Preferir captura offline supervisionada para o núcleo: impedir novos escritores HTTP, CLI (incluindo criação de usuário e reconciliador), worker, scheduler e acesso direto DB/FS durante janela exclusiva; drenar operações e verificar que não existem processos externos escrevendo. Só modo maintenance HTTP não serve. Escolha de lock/lease e fencing precisa de ADR e prova; não usar expiração silenciosa que permita escritores concorrentes.
- Inspecionar journal em modo somente leitura. O reconciliador atual verifica revisões preparadas e referências atuais, não todo legado/histórico. Não promover pendências ou limpar órfãos automaticamente; inventariar e preservar toda a árvore privada e metadados; verificar referências históricas e legadas. Captura consistente é condição distinta de hash correto.
- Capturar dump PostgreSQL e storage em staging exclusivo, validar inventário e dump, publicar atomicamente apenas após comprovar completude e durabilidade; manter configuração/APP_KEY/segredos em canal separado protegido. Falhas não apagam arquivos ou volumes originais. Captura incompleta permanece inelegível para restore.
- Restore somente em projeto Compose/volumes novos e vazios, sem tráfego e sem escritores, origem autenticada, limites e compatibilidade verificados; testar dump inválido, falha de espaço, interrupção, ACL/login e hashes antes de abrir serviço. Sem execução sobre instância ativa.
- RPO/RTO, retenção, destino externo, criptografia e limites ainda dependem do operador. O teste futuro deve medir ponto recuperado e tempo observado; nenhum objetivo é inferido nesta PoC.

Ver `tests/Unit/BackupManifestTest.php` e [estratégia de testes](../DESENVOLVIMENTO/TESTES_E_QUALIDADE.md). A issue #4 permanece aberta; a PoC não satisfaz o gate de backup anterior à migração legada da [ADR 0002](../DECISOES/0002-consistencia-de-notas.md).

## Fluxo futuro de backup

```mermaid
flowchart TD
 A[Iniciar tarefa autorizada] --> B[Verificar espaço e integridade]
 B --> C[Estabelecer ponto lógico consistente]
 C --> D[Capturar PostgreSQL e storage]
 D --> E[Manifesto + SHA-256]
 E --> F[Criptografar e copiar para destino externo]
 F --> G[Teste de restauração em ambiente separado]
 G --> H[Registrar resultado e alertar]
```

Segredos não pertencem a um ZIP exportável de cofre. Proteger chave de backup separadamente do artefato criptografado e ter cópia off-host.

## Fluxo futuro de restauração

1. Isolar o ambiente novo, sem sobrescrever o volume ativo.
2. Validar procedência, checksums, manifesto e compatibilidade.
3. Recuperar segredos por canal protegido.
4. Restaurar DB e storage **do mesmo snapshot lógico**.
5. Validar referências, hashes e permissões; não apagar órfãos automaticamente.
6. Testar login, isolamento, leitura, escrita e anexos (quando existirem).
7. Documentar ponto recuperado, tempos, divergências e aprovação operacional.

**Nunca ensaiar recuperação sobre a única cópia real existente.**

## RPO/RTO e retenção

Definir objetivos pelo operador **antes da release** e medir em ensaio de desastre. RPO é diferença entre falha e último ponto íntegro; RTO é tempo até recuperação do serviço. Não anunciar valores sem teste. Retenção, criptografia, limpeza segura, cópia externa e alertas serão configuráveis no desenho final.

Logs devem trazer horários, estado, bytes e hashes, nunca conteúdo de notas ou segredos. Ver [observabilidade](OBSERVABILIDADE.md), [operação](OPERACAO_E_INCIDENTES.md) e [requisitos](../ESCOPO_E_REQUISITOS.md).

**Ordem proposta de engenharia:** backup/restauração inicial do núcleo existente (inclusive Markdown legado, revisões e journal) antes de qualquer migração supervisionada; depois concluir durabilidade e estender inventário ao acervo futuro conforme [ERS candidata](../BASELINE_ERS_001.md). Nenhum restore foi comprovado nesta baseline.

## Tarefa 12 — inclusão futura do acervo no snapshot

[ADR 0007](../DECISOES/0007-originais-privados.md): inventariar originais imutáveis, quarentena, journal, estados de publicação, reservas e políticas de validação no mesmo ponto lógico de DB/volume; preservar temporários relevantes para recuperação supervisionada. Hash/tamanho e vínculo cofre/documento verificados em restore isolado; nunca tornar objeto PREPARED/blocked/quarantined visível por restauração. Derivados separados, não substituem originais; retenção D05 pendente. Nenhum objeto ou schema novo nesta PoC; manifesto atual e backup/restore operacional continuam pendentes (#4).

## Tarefa 17 — busca derivada
Índice experimental em pg_temp, sem backup próprio. Índice persistente futuro deve ser reconstruído a partir de fonte pareada restaurada, revisões verificadas e ACL vigente, não restaurado como autoridade ou servido durante reconstrução incompleta. Tratar derivados como dados privados; não registrar termos nem expor dumps. Ver [ADR 0009](../DECISOES/0009-busca-autorizada.md).

## Tarefa 18 — exportação não é backup
Manifesto portátil candidato contém apenas caminhos lógicos, bytes e metadados do corpus; não contém DB, histórico completo, ACL, chaves ou configuração. Roundtrip ZIP externo de fixture não é restore da instância e não fecha #4. Ver [ADR 0010](../DECISOES/0010-portabilidade-cofres.md).

## Tarefa 20 — ensaio do núcleo atual
[ADR 0012](../DECISOES/0012-backup-pareado-laboratorio.md): candidato v2 e ensaio CI de captura offline, restauração PG/FS/Redis novo, hashes do estado lógico, históricos/legados/opacos e ACL direta, corrupção e restore parcial, migration Laravel falha. Sem comando de produção, acervo/ACL futuro, criptografia, retenção ativa, cópia off-host, upgrade de build histórico ou host físico distinto. Tempos de laboratório não são RPO/RTO. Issue #4 continua aberta.

## Política de recuperação vigente (tarefa 00)

[ADR 0013](../DECISOES/0013-baseline-e-politica-alpha.md) exige backup pareado e restore independente em segundo ambiente descartável antes da alpha, com prova de independência; dois projetos no mesmo runner não bastam. Preservar notas, originais, revisões e autoria; sem expurgo automático primário. Engenharia mede recuperação e propõe limites/retenção, operador define RPO/RTO reais e valida destino físico após publicação. Sem rotina operacional homologada ou autorização de migração destrutiva.

## Procedimento operacional do núcleo — tarefa 02

**Somente CI/VM Linux descartável, dados sintéticos, operador exclusivo e Docker Compose local confiável.** Não executar em máquina pessoal/NAS/VPS persistente pré-alpha. Este procedimento não substitui a homologação de upgrade, RPO/RTO físico, acervo futuro ou o gate alpha. O contrato foi especificado no [ADR 0016](../DECISOES/0016-backup-operacional.md).

### Preparação e segregação de segredos

Confirmar checkout limpo e SHA exato, projeto padrão ou nome `cianita-*`, sem override de Compose, volumes locais nomeados, PostgreSQL 17 pinado, daemon Docker local Unix e `.env` regular com permissão 0600. O runtime de origem deve ter sido criado com a imagem deste SHA, guard ativo e mesma configuração efetiva; não reconstruir ou recriar instância com dados reais para satisfazer esse pré-requisito. Em laboratório novo:

```bash
docker compose -p cianita build --build-arg CIANITA_SOURCE_SHA="$(git rev-parse HEAD)" app
```

O operador prepara um diretório de destino privado (0700) fora do storage/volume e do checkout, exceto `.artifacts/backups/` protegido; e um diretório **separado** de segredos (0700) fora do checkout. Criar **uma única vez**, por instalação/política de chaves, uma chave HMAC de 32 bytes aleatórios, em arquivo regular 0600 sem links. Exemplo em um laboratório com diretórios já preparados:

```bash
umask 077
(set -C; openssl rand 32 > /caminho/segredos/backup.key)
```

Não substituir chave existente. Guardar cópia recuperável de `.env`/APP_KEY e chave de backup em canal separado protegido, com acesso mínimo e recuperação testada; não incluí-las no snapshot nem em logs. A chave HMAC autentica o manifesto, **não criptografa** o snapshot. Escolher destino em volume/mídia protegida por criptografia e armazenamento externo conforme política do operador; não enviar snapshot em claro a terceiros. O teste CI usa CMS AES-256-GCM com certificado efêmero no segundo runner e pacote de configuração sintético separado. Não reutilizar credenciais de teste em uso real.

### Captura, verificação e restauração

Com a origem de laboratório em execução, drenar filas, suspender schedulers/automação externos e garantir operador exclusivo. O script para app/worker e verifica ausência de outros escritores e mounts, conexões PostgreSQL, rede e fila; o guard mantém lock exclusivo no volume. A origem permanece parada ao término ou falha; não reiniciar automaticamente. PostgreSQL/Redis permanecem disponíveis para captura. O procedimento não protege contra Docker/root deliberadamente fora da fronteira, alterações diretas de DB/FS ou imagem adulterada.

```bash
python3 scripts/backup.py capture --exclusive-lab --project cianita \
  --snapshot /caminho/backups/snapshot-001 --key-file /caminho/segredos/backup.key
python3 scripts/backup.py verify --exclusive-lab --project cianita \
  --snapshot /caminho/backups/snapshot-001 --key-file /caminho/segredos/backup.key
```

O caminho final deve ser inexistente; stage exclusivo `.partial-*` no mesmo filesystem protegido, inventário de bytes e diretórios vazios, dupla leitura da árvore, schema e estado lógico, SHA-256, contrato v2, HMAC do envelope v3 e publicação Linux sem substituição. Journal PREPARED, arquivo/histórico ausente, schema divergente, symlink/hardlink e falha de I/O bloqueiam publicação. Objetos opacos regulares são preservados, não interpretados como acervo aprovado. Timeout de comandos é limite operacional conservador do laboratório, não quota de produto.

**Restauração local bloqueada na R41.** O procedimento anterior exigia outro projeto vazio. O operador recusa projetos alternativos e mantém a proibição de restaurar sobre a origem. A homologação depende de um destino isolado compatível com a stack única. Preserve os snapshots e o contrato de autenticação.

O restore verifica assinatura, chave histórica vinculada, inventário e schema antes de abrir destino; inicia somente DB/Redis, adquire lock e grava marcador de incompleto. Aplica dump em transação, copia árvore privada, recaptura hashes e valida estado lógico e contrato, verifica reconciliação/readiness, invalida sessões, caches e tokens de reset no destino. Só após sucesso remove marcador; não inicia app/worker. Uma falha pós-início mantém destino isolado pelo marcador e recursos existentes; reexecução sobre ele é recusada. **Não retirar o marcador, não tentar completar manualmente ou remover volume como correção.** Preservar evidências e suspender a restauração. O backup de origem não é alterado. Em sucesso, testar ACL, login, hashes e escrita antes de tráfego; revisar revogações ocorridas depois do snapshot. O comando não prova identidade de chave anterior à captura, somente continuidade da chave efetivamente capturada. 

### Retenção, falhas e evidências

Proposta de retenção conservadora: cópia completa autenticada mais recente e mínimo/intervalo explicitamente aprovados pelo operador; preservar todos os originais, não selecionar incompletos para restore, não expurgar cópias sem teste de recuperação e autorização. Não há expurgo/agendamento automático. Copiar a mídia protegida independente, verificar assinatura e inventário no destino com a chave separada; comparar e testar restauração. Não inventar período ou capacidade. Limpar somente stage criado pela execução ao sair normalmente/falhar; interrupção abrupta pode deixar `.partial-*` e guard ativo. Inspecionar Docker e stage sob controle exclusivo, nunca promover incompleto; remover apenas staging comprovadamente próprio, após autorização e sem tocar originais. Logs JSON redigidos contêm ID, UTC, commit, fase/resultado e duração. Redirecionar para artefatos privados e registrar exit code; CI usa runs/jobs. Manifesto, dumps, nomes, notas, APP_KEY e chave HMAC não são evidências públicas.

O registro de schema `core-v1` vincula migrações reais e hash normalizado de pg_dump --schema-only medidos em [CI 48833890867](https://github.com/caiotomaza/cianita/actions/runs/48833890867). Não aceitar evolução automaticamente: novo handler/inventário/compatibilidade, medição limpa e teste de expansão são obrigatórios. O v2 histórico continua contrato interno; envelope v3 é restrito ao mesmo build/commit. Upgrade entre builds é outra tarefa.

Referências: [PostgreSQL pg_dump](https://www.postgresql.org/docs/17/app-pgdump.html), [pg_restore](https://www.postgresql.org/docs/17/app-pgrestore.html), [OpenSSL CMS](https://docs.openssl.org/3.0/man1/openssl-cms/), [artefatos Actions](https://docs.github.com/en/rest/actions/artifacts).

## Evolução do schema — tarefa 03

[ADR 0017](../DECISOES/0017-journal-duravel-autorizado.md): core-v2 (migration 2026_12_11_000001), fingerprint real [CI 48842988671](https://github.com/caiotomaza/cianita/actions/runs/48842988671), contrato interno v3. Envelope v3 autenticado permanece. Origem e destino devem usar mesmo checkout; journal PREPARED bloqueia, abortado preserva metadados e qualquer arquivo como opaco, inclusive tombstone invisível de criação interrompida. Histórico confirmado e legado continuam obrigatórios. Revalidar backup/restore independente após mudança de schema; não abrir tráfego com pendências. Restore de backup de build anterior exige ambiente com o build original, sem upgrade automático.

### Schema de journal restaurado (tarefa 03)

Core-v2 admite os dois fingerprints exatos medidos no PostgreSQL 17 pinado, antes e após pg_restore ([CI 48845522459](https://github.com/caiotomaza/cianita/actions/runs/48845522459)). A diferença revisada é somente a forma textual dos casts na CHECK `journal_transition_check`; todo o restante do DDL normalizado é idêntico. O registro local continua sendo autoridade, e terceiro fingerprint é recusado. Ver [ADR 0017](../DECISOES/0017-journal-duravel-autorizado.md). A equivalência isolada não substitui verificação de dados, ACL, conteúdo ou restore independente.

## Pré-verificação de legado — tarefa 04 (parcial)

Em laboratório descartável, com o mesmo checkout, configuração, imagem e snapshot autenticado da origem, operador exclusivo e diretório de staging privado separado:

```bash
python3 scripts/backup.py plan-legacy --exclusive-lab --project cianita \
  --snapshot /caminho/backups/snapshot-001 --key-file /caminho/segredos/backup.key \
  --work-dir /caminho/staging
```

O comando autentica a cópia antes de parar escritores; sob guard exclusivo compara inventário, estado lógico completo e contrato, repete a leitura e autenticação antes de retornar. Não executa dump ou altera conteúdo/metadata; utiliza staging próprio e deixa origem parada. Reexecução do mesmo ponto gera relatório agregado determinístico; alterações posteriores, corrupção ou candidato ambíguo bloqueiam. HMAC do relatório não comprova restauração, não autoriza aplicação e não deve ser confundido com manifesto. Não existe opção de aplicação nesta entrega parcial. A futura migração requer receipt vinculado ao snapshot efetivamente restaurado em ambiente independente, nova operação de journal, compatibilidade e testes. Preservar o snapshot, originais e build; não executar em host real. Ver [ADR 0002](../DECISOES/0002-consistencia-de-notas.md).

## Aplicação supervisionada de legado (tarefa 04)

Somente laboratório descartável. Capturar snapshot com a imagem/checkout exatos core-v3; manifesto inclui identidade de boot autenticada. O ensaio histórico restaurava em outro projeto, adicionando `--receipt /caminho/segredos/restore-receipt.json` ao comando restore. O comprovante HMAC vincula snapshot, commit, projetos, boots e digest do destino após invalidação de sessões. Não aceitar backup antigo sem identidade de boot para aplicação; recapturar em laboratório. HMAC não é atestado de hardware, operador e chave são fronteira de confiança.

Na origem preservada exatamente no ponto capturado ou no destino restaurado antes de iniciar app/worker, executar `plan-legacy` com `--receipt` e `--work-dir` privados. Aplicar explicitamente:

```bash
python3 scripts/backup.py apply-legacy --exclusive-lab --project cianita \
  --snapshot /caminho/backups/snapshot-001 --key-file /caminho/segredos/backup.key \
  --work-dir /caminho/staging --receipt /caminho/segredos/restore-receipt.json \
  --plan-id IDENTIFICADOR_EXATO_DO_DRY_RUN
```

Usar o nome real da origem ou do projeto de restore que consta no comprovante. Preferir migração de cópia restaurada, mantendo a origem disponível para recuperação supervisionada; nenhuma abertura de tráfego no destino antes de validar dados e ACL. O checkpoint autenticado no staging é sensível: contém identificadores técnicos e hashes, nunca publicar em logs/Git. Preservar separado de originais e backups. A origem/destino permanece parada. Reexecução com mesmos argumentos verifica ponto e objetos determinísticos; alteração posterior bloqueia. Falha após criação do marcador impede runtime e captura comum; não restaurar sobre a mesma instância. Não remover marcador manualmente, não apagar arquivos parciais, não regenerar chave. Reexecutar somente com checkpoint e ponto comprovados; se divergência/temporários ambíguos, preservar tudo e restaurar snapshot autenticado em ambiente novo. Após aceite, capturar novo backup e testar restore independente. Originais legados permanecem obrigatórios no contrato v4, mesmo após edições. Core-v3 não aceita schema desconhecido; restore de build antigo continua no build original. Substitui o limite histórico de dry-run parcial da seção anterior; gate pré-alpha e restrição de laboratório permanecem.

Antes de aplicar o DDL core-v3 a uma cópia de build anterior, preservar backup pareado autenticado e restaurável no build original; testar upgrade somente com dados sintéticos isolados na stack cianita. Não confundir a validação de migração de notas no core-v3 com homologação geral de upgrade entre builds. Comprovante de restore exige boot distinto antes de criar o destino; checkpoint/receipt publicados sem substituição e autenticados, preservar temporários de interrupção abrupta para investigação.

## Identidade — core-v4 / contrato 5

A captura/restauração no novo schema inclui `personal_spaces` no digest de todas as tabelas e verifica exatamente um espaço por conta, estados booleanos, geração não negativa e titular ativo para cada cofre. A relação de autoria e as concessões históricas não são apagadas por desativação. Os fingerprints de origem e restauração PostgreSQL 17 foram medidos no run 48864911200, job postgres-integrity 150265457555; o registro é explícito em `scripts/backup_schema.py`, sem aceitar DDL arbitrário. A medição não comprova restore independente completo do aplicativo. O backup mantém o contrato dos objetos Markdown/journal; fixtures incluem conta desativada e administrador sem concessão. Restore invalida sessões/tokens; use o build correspondente ao contrato, sem presumir restore cruzado entre versões. Antes de migrar, capture e comprove restauração do ponto anterior. Não executar em host real nesta fase.

## Grupos — core-v5 / contrato 6

Cinco novas tabelas e coluna de associação integram o digest de todas as linhas/sequências. Contrato verifica grupos, espaço único, titular ativo, vínculos, estados de convite, emissor/recipient pendente, associação e auditoria por escopo. Não deduz acesso a cofre pelo grupo. DDL original/restaurado medidos no job 150293533383 (CI 48872809225). Fixtures criam grupo, convite aceito e associação via HTTP; após restore o membro sem grant direto deve continuar negado e viewer direto não enumera grupo. Ensaios finais no SHA atual pendentes. Antes do upgrade, backup/restauração core-v4 no build anterior; migrar somente dados sintéticos isolados, sem down destrutivo.

## Árvore — core-v6 / contrato 7

`folders`, folder_id e tree_version entram no digest lógico e contrato de backup; validação verifica escopo, nomes/chaves, colisão, ciclos, versões, arquivamento e vínculos de notas, inclusive arquivadas. DDL e pg_restore medidos na CI 48895751479, job 150373694167. Fixture cria pastas, move nota antes de arquivar, restaura e verifica árvore/ACL. Schema anterior preservado no registro. Upgrade somente de dados sintéticos isolados com restore core-v5 comprovado, sem mover Markdown; validar hash antes/depois e preservar legado. Rollback por snapshot pareado no build anterior. Restore completo do SHA final ainda pendente.

## ACL granular — core-v7 / contrato 8

Fingerprint de migrations e DDL original/restaurado medidos em CI 48902644017, registrados em backup_schema.py; contrato inclui todos os grants, origem delegante, flags e estado de revogação, além do digest de todas as tabelas/sequências. Valida referências, principais, escopo, papéis e origem única. Restore verifica ACL granular por HTTP; não restaurar sobre instância ativa. Compatibilidade aditiva mantém pivot e não inventa origem histórica. Reversão exclusivamente por snapshot pareado core-v6 em ambiente limpo no build anterior.

## Extensão local r8

Fotos de perfil são arquivos PNG privados sob `storage/app/private/avatars/`, na árvore de storage existente. Devem ser incluídas na captura pareada do volume e verificadas no restore limpo, junto aos eventos `admin-inspect` do PostgreSQL. O contrato de recuperação de grupos aceita essa ação. Nenhuma migration nova. Restore com avatares ainda não ensaiado; não supor garantia operacional. A remoção de foto não implica expurgo de backups anteriores.

### r20 — proteção individual de notas

Dois novos campos booleanos em `notes` precisam ser preservados e verificados na recuperação. Registro `scripts/backup_schema.py` não contempla esta migration (nem o esquema experimental anterior). Não inventar fingerprint nem contornar a rejeição; testar backup/restore pareados, flags, ACL e acesso protegido restaurado antes de suportar upgrade/expurgo. Exportação de cofre recusa notas protegidas, não substitui backup.
