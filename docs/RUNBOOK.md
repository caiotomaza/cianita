# Runbook operacional — Cianita

> **Regra vigente desde a R41.** Siga o [fluxo local](../LEIA-ME-LOCAL.md) na pasta original e exclusivamente na stack `cianita`. Procedimentos anteriores de cópia, stacks paralelas e empacotamento são históricos. ZIP e hash externo somente sob solicitação explícita.

**R38** — Use um laboratório novo. O iniciador gera credenciais em ACESSO_LOCAL.txt. Preserve a instalação anterior. A migration de segurança é aditiva e exige a chave original para decifrar SMTP. [Teste e retorno](DESENVOLVIMENTO/ENTREGA_LOCAL_R38.md).

**Laboratório r36:** entrar com Relembrar marcado, fechar e reabrir navegador com o mesmo perfil/origem, confirmar acesso; sair e exigir senha. Repetir desmarcado, testar inatividade, senha recuperada/desativação e prazo absoluto com relógio controlado em fixture. Verificar R36 · Desenvolvimento, temas e links sem visitar destinos durante o ensaio automatizado. [Contrato](DESIGN/LOGIN_R36.md).

**Laboratório r35:** na mesma origem/conta, importe cofre sintético, expanda algumas pastas, abra várias abas, role a nota e aguarde autosave confirmado; volte ao Meu espaço, reabra e repita após recarregar navegador. Verifique revogação, versão divergente, fechamento coletivo e histórico de autoria. Não usar dados privados. [Entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R35.md).

**Laboratório r34:** importar pasta sintética com muitos arquivos pequenos e caminhos longos; verificar `Enviando N%` monotônico, tamanho estável, segundo lote antes de minimizar e antes de fechar, histórico e reinício de 5 s + 15 s. Falha exige aviso de 15 s e painel persistente; não repetir POST incerto. [Entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R34.md).

**Laboratório r33:** conferir build real e fila de pastas/ZIPs sintéticos, inclusive 4 itens (aguardar limite de plano), ações de outros cofres, exclusão/Desfazer, falha de capacidade, parar e recuperação de sessão. Não repetir importação incerta antes de consultar Meu espaço; não remover cofre parcial automaticamente. [Contrato](DESIGN/IMPORTACAO_E_FEEDBACK_R33.md).

**r31:** iniciar o ZIP em pasta nova com `INICIAR.ps1`; testar com arquivos sintéticos os caminhos válidos, inválidos, pastas, rascunho e ACL conforme [contrato](DESIGN/BARRA_DE_ENDERECO_R31.md). Build e recuperação continuam bloqueados para homologação.

**Incidente r29 / correção r30:** build falhou com TS2367 no Windows; [diagnóstico e procedimento](DESENVOLVIMENTO/ENTREGA_LOCAL_R30.md). Usar ZIP novo em pasta nova. Não substituir estado da instância anterior.

**Diagnóstico r29:** `python -B scripts/backup_schema.py` retorna falha enquanto o contrato atual não existir. Não usar como procedimento de recuperação. O expurgo também verifica a configuração dentro do serviço. [Entrega r29](DESENVOLVIMENTO/ENTREGA_LOCAL_R29.md).

**Gate atual:** backup/restore da r29 bloqueado por schema não suportado, confirmado por execução local. Não confiar em procedimentos históricos como recuperação funcional desta revisão. Não ativar expurgo, migração destrutiva ou produção. [Auditoria](DESENVOLVIMENTO/AUDITORIA_INTEGRADA_R28.md).

> **Estado: alpha — uso de laboratório.** Este documento é o ponto de entrada operacional e remete aos procedimentos especializados. Backup/restore manual do núcleo em validação de laboratório; não há deploy de produção, RPO/RTO físicos ou upgrade entre builds comprovados.

## Ambientes e fontes

- [Implantação de laboratório e ambientes](INFRAESTRUTURA/IMPLANTACAO_E_AMBIENTES.md): sequência atual de inicialização.
- [Topologia Docker e redes](INFRAESTRUTURA/TOPOLOGIA_DOCKER.md): contêineres, portas e volumes.
- [Configuração e segredos](INFRAESTRUTURA/CONFIGURACAO_E_SEGREDOS.md): `.env`, `APP_KEY`, permissões e acesso.
- [Operação e incidentes](INFRAESTRUTURA/OPERACAO_E_INCIDENTES.md): diagnóstico, evidência e interrupção segura.
- [Backup e restauração](INFRAESTRUTURA/BACKUP_E_RESTAURACAO.md): procedimento manual do núcleo em laboratório, não homologado em produção.
- [Observabilidade](INFRAESTRUTURA/OBSERVABILIDADE.md): estado atual e controles planejados.
- [Gates de release](DESENVOLVIMENTO/DEFINICAO_DE_PRONTO.md): critérios para promover versões.

## Pré-verificações para laboratório

1. Confirmar versão e SHA-256 da árvore local e que se trata de **dados de teste**, não da única cópia de notas importantes.
2. Em ambiente novo e descartável, usar `python3 scripts/bootstrap.py init`; para configuração existente, `python3 scripts/bootstrap.py check`. Nunca substituir `.env` ou registrar chaves/credenciais.
3. Verificar recursos, armazenamento e portas disponíveis sem modificar volumes existentes.
4. Validar a configuração e consultar saúde dos serviços; contêiner ativo não equivale a aplicação funcional.

```bash
python3 scripts/bootstrap.py check
docker compose -p cianita config --quiet
docker compose -p cianita ps
docker compose -p cianita logs --tail=100 app
```

Para uma instância nova, seguir **exatamente** o [procedimento de laboratório](INFRAESTRUTURA/IMPLANTACAO_E_AMBIENTES.md), incluindo criação controlada de chave e migrações. Depois testar `/up`, `/login`, autenticação e operações em cofre fictício. Não considerar o endpoint `/up` um teste completo do PostgreSQL e do storage.

## Verificações não destrutivas e smoke de laboratório

Após inicialização, em um terminal no host com Compose e variáveis de ambiente configuradas:

```bash
docker compose -p cianita ps
docker compose -p cianita exec -T db sh -c 'pg_isready -U "$POSTGRES_USER" -d "$POSTGRES_DB"'
docker compose -p cianita exec -T redis redis-cli ping
curl --fail --silent --show-error http://127.0.0.1:8080/up
curl --fail --silent --show-error --output /dev/null http://127.0.0.1:8080/login
```

Ajustar a porta dos comandos HTTP se `CIANITA_PORT` for diferente. Banco e Redis **não devem** ter bindings de portas no host. Inspecionar os bindings reais (valor `null` para a porta interna indica ausência de publicação):

```bash
docker inspect --format '{{json .NetworkSettings.Ports}}' "$(docker compose -p cianita ps -q db)"
docker inspect --format '{{json .NetworkSettings.Ports}}' "$(docker compose -p cianita ps -q redis)"
```

O script `scripts/smoke_http.py` foi ligado ao job Docker da CI: usa usuários/notas fictícios, verifica CSRF, isolamento, CRUD, versão 409 e persistência após restart de serviços. Só é apropriado para **volumes novos e descartáveis**: `CIANITA_SMOKE_LAB=1 python3 scripts/smoke_http.py`. Não executar em instância com dados importantes, porque o script altera dados e reinicia serviços. A execução da CI é evidência limitada àquele runner e SHA; um host real/NAS continua **não testado**.

## Interrupção segura e coleta de evidências

Em caso de erro de escrita, divergência entre banco e Markdown, falta de volume ou suspeita de violação de permissão:

1. Interromper **novas gravações** e preservar banco, storage e evidências. Não executar tarefas de limpeza ou migração exploratória.
2. Identificar commit, fuso, ambiente, operação, horário e sintomas; coletar somente metadados não sensíveis dos logs.
3. Inspecionar contêineres e recursos sem sobrescrever os volumes originais.
4. Tratar divergência de consistência como **bloqueador** até análise. A [ADR 0002](DECISOES/0002-consistencia-de-notas.md) documenta protocolo experimental, **não homologado**.
5. Restaurar apenas por procedimento validado e usando cópia íntegra e isolada. **Não testar restore sobre o único conjunto de dados existente.**

Não executar `docker compose -p cianita down -v`, `docker volume prune`, exclusão de órfãos ou regeneração de `APP_KEY` para tentar reparar a instância.

## Evidências por execução relevante

Usar o mesmo identificador `YYYY-MM-DD_HH-MM-SS__acao__alvo` em `.artifacts/logs/`, `.artifacts/relatorios/` e `.artifacts/evidencias/` quando houver execução local controlada; manter essas pastas fora do Git. Relatar fuso, ambiente, SHA, comando, exit code, resultado e limites. Nunca guardar conteúdo Markdown privado, senhas ou tokens.

## Homologação e implantação futura

A [#2 — build reprodutível](https://github.com/caiotomaza/cianita/issues/2) foi fechada na PR #11; manter locks e auditorias. Só planejar o uso com dados importantes após fechar [#3 — consistência](https://github.com/caiotomaza/cianita/issues/3) e [#4 — backup/restauração](https://github.com/caiotomaza/cianita/issues/4), executar restauração em host limpo e cumprir os [gates de release](DESENVOLVIMENTO/DEFINICAO_DE_PRONTO.md).

A arquitetura-alvo é NAS/homelab com Docker Compose, volumes protegidos, acesso por LAN/VPN autenticada ou proxy HTTPS bem configurado, banco/Redis não publicados, cópia externa e monitoramento. Essas características não comprovam implantação. Consulte o [plano por marcos](PLANEJAMENTO.md).

## Diagnóstico experimental de revisões (sem dados privados em saída)

Em laboratório, com banco/volume íntegros e acesso exclusivo do operador, executar **php artisan notes:reconcile** para inspecionar operações preparadas e referências atuais sem modificar banco ou arquivos. Retorno não zero indica pendências. Coletar somente IDs de operação/nota, contagens, SHA de commit da aplicação, horário/fuso, exit code e status, **nunca corpos Markdown**.

O modo **php artisan notes:reconcile --apply** confirma somente operações preparadas com arquivo e hash válidos e versão-base inalterada. Executar após cópia consistente protegida e verificação de ausência de outros escritores; inspecionar a saída e repetir no mesmo conjunto **somente se o estado anterior for conhecido**. Ausência de arquivo, hash divergente, base desatualizada ou operação desconhecida exigem investigação manual — **nunca remover objetos órfãos automaticamente**.

O comando não recria objetos perdidos, não recupera rascunhos nunca persistidos e não migra notas legadas. Para notas anteriores ao protocolo, a escrita retorna 503 até execução de processo de migração com backup/restauração previamente comprovados, conforme [ADR 0002](DECISOES/0002-consistencia-de-notas.md). Não executar reversão de migration de revisões com dados existentes; a restauração deve ser do par banco/volume em ambiente isolado.


## Ensaio de interrupção em ambiente descartável

A CI acrescenta uma execução separada de **tests/probes/crash_notes_process.php**, com SIGKILL real em processo filho, PostgreSQL 17 de teste e arquivo privado sintético. O harness recusa execução fora de CI, sem chave de teste explícita, ou fora de banco PostgreSQL local com nome terminando em _test. Não executá-lo no NAS/host de dados reais. Ele não faz rollback ou limpeza de volumes; o runner CI é descartável.

O ensaio foi aprovado no [SHA integrado da PR #13](https://github.com/caiotomaza/cianita/actions/runs/43769686204); mesmo com status verde, esse teste não cobre queda de energia, cache do controlador, fsync, backup/restore completo nem sincronismo físico do PostgreSQL com o storage. Tais itens permanecem bloqueadores de produção.

## Contas e recuperação (restrição atual)

O CLI `cianita:user:create` apenas provisiona contas locais; não promove administrador, não cria espaço pessoal e não redefine senha de conta existente. Não excluir usuário, manipular hash ou transferir propriedade manualmente para recuperar acesso. A [ADR candidata 0004](DECISOES/0004-identidade-e-espacos.md) descreve proposta pendente de política e ensaio. O smoke de laboratório acrescenta logout/CSRF/replay e limitação de tentativas com credenciais sintéticas; nunca usar o smoke em instância com dados importantes.

## Leitor XLSX — laboratório não operacional
O ensaio `python3 tests/probes/xlsx_probe.py` é exclusivo de runner descartável com dados sintéticos; consulte [operação](INFRAESTRUTURA/OPERACAO_E_INCIDENTES.md) e [ADR 0008](DECISOES/0008-previews-isolados.md). Não disponibilizar leitor ou converter documentos reais antes dos gates P0 e decisões pendentes.

## Busca textual — laboratório não operacional
No job PostgreSQL descartável, CI=true e CIANITA_SEARCH_LAB=1, executar `vendor/bin/phpunit tests/Integration/SearchPostgresCandidateTest.php` seguido de `vendor/bin/phpunit tests/Integration/SearchCommittedRevocationTest.php`; somente banco/fixtures de teste. Tabela temporária em transação, sem migration; não executar com dados reais, não registrar termos/trechos/planos reais. Ver [ADR 0009](DECISOES/0009-busca-autorizada.md).

## Portabilidade — laboratório não operacional
Somente em runner CI descartável: CI=true CIANITA_PORTABILITY_LAB=1 python3 tests/probes/portability_probe.py. Usa fixtures sintéticas e diretório temporário exclusivo; não aponta para cofres reais, não restaura instâncias. Ver [ADR 0010](DECISOES/0010-portabilidade-cofres.md).

## Tarefa 19 — readiness local
Executar `docker compose -p cianita exec -T app php artisan cianita:ready`; exit 0 significa dependências verificadas, 1 indisponibilidade; não comprova integridade ou backup. Investigar PG, Redis e storage sem apagar volumes. operation_probe.sh somente CI descartável (CI=true CIANITA_OPERATION_LAB=1), interrompe serviços e cria contêiner efêmero; nunca rodar em dados reais. Acesso remoto permanece bloqueado. Ver [ADR 0011](DECISOES/0011-hardening-operacional.md).

## Tarefa 20 — recuperação em laboratório
O ensaio de backup/restore do núcleo roda exclusivamente em CI descartável, com projetos/volumes novos, sem tocar instância real. Seguir [backup/restauração](INFRAESTRUTURA/BACKUP_E_RESTAURACAO.md) e [ADR 0012](DECISOES/0012-backup-pareado-laboratorio.md). Restore valida dump/árvore/ACL antes de tráfego e invalida sessões no destino sintético; não publicar cópia parcial, não restaurar sobre volume original. Em falha de migração preservar DB/FS, identificar se houve commit, recuperar par validado em ambiente distinto; git revert isolado é insuficiente. Disco cheio, perda de acesso, revogações posteriores ao snapshot e procedimentos de incidente dependem de política e teste no host alvo.

## Tarefa 21 — homologação bloqueada
Ver [relatório](DESENVOLVIMENTO/HOMOLOGACAO_ALPHA.md) e [matriz](MATRIZ_HOMOLOGACAO_ERS.md). Usar somente o [laboratório descartável](INFRAESTRUTURA/IMPLANTACAO_E_AMBIENTES.md); não instalar sobre dados importantes. O ensaio observacional `tests/probes/homologation_probe.py` exige CI/GITHUB_ACTIONS=true e CIANITA_HOMOLOGATION_LAB=1, app/db/redis saudáveis após smokes, porta local 8080 e dados sintéticos. Não mede metas de produção. Host externo não executado; backup_probe continua exclusivo de CI. Não abrir proxy remoto ou promover main.

## Tarefa 22 — busca documental de laboratório
CI=true, CIANITA_SEARCH_LAB=1 e banco descartável cianita_test: `vendor/bin/phpunit tests/Integration/DocumentIndexLabTest.php` após migrations de CI. Os probes PDF.js/DOCX/XLSX verificam corpus e projeção; `CIANITA_DOCUMENT_LAB=1 python3 tests/probes/document_queue_probe.py` exclusivamente CI/GITHUB_ACTIONS=true, Redis descartável sem rede. Não executar sobre instância real nem registrar texto/termos. Sem comando operacional de indexação. [ADR 0009](DECISOES/0009-busca-autorizada.md).

## Tarefa 24 — automação não operacional

Não cadastrar tokens ou destinos reais nem abrir egress/proxy. Unit: `vendor/bin/phpunit --testsuite Unit --filter '(ApiTokenCandidateTest|WebhookCandidateTest)'`; somente fixtures. Em incidente futuro, suspender worker/envios e revogar token/assinatura, preservar metadados saneados de auditoria, verificar ACL, rotação e cópias no n8n; não apagar outbox nem restaurar tokens revogados por snapshot. Procedimento operacional depende de implementação e ensaio. [ADR 0003](DECISOES/0003-api-e-eventos.md).

## Limite de operação pré-alpha

[ADR 0013](DECISOES/0013-baseline-e-politica-alpha.md) separa ensaio descartável de homologação física. Até publicação autorizada da alpha, nenhum teste ou instalação no host pessoal/NAS; restore independente controlado obrigatório. Nenhuma rotina de produção homologada; RPO/RTO reais não definidos.

## Bootstrap e atualização — tarefa 01

Com DB/Redis disponíveis, `docker compose -p cianita run --rm --no-deps app php artisan cianita:bootstrap` inspeciona o estado sem migrar. `--initial` exige estado novo; retorno não zero bloqueia sequência. Instância existente: preservar dados e configuração, revisar migrations e exigir plano de recuperação com backup/restore validado antes de autorizar upgrade. Falta de `.env`/chave ou divergência DB/storage: interromper e recuperar a configuração e o par de dados originais, sem regenerar chaves ou apagar volumes. Ver [procedimento](INFRAESTRUTURA/IMPLANTACAO_E_AMBIENTES.md) e [ADR 0015](DECISOES/0015-bootstrap-seguro.md).

## Backup operacional — tarefa 02

Seguir [procedimento](INFRAESTRUTURA/BACKUP_E_RESTAURACAO.md) e [ADR 0016](DECISOES/0016-backup-operacional.md). Em falha: preservar origem parada, snapshots completos e volumes; investigar fase/exit code, lock e marcador de destino. Nunca retirar `.cianita-restore-incomplete` para tentar reparar, nem apagar volume/órfão ou regenerar APP_KEY. Um destino parcial é inelegível; suspenda o ensaio até existir isolamento seguro dentro da stack. Registro JSON redigido do CLI, run/job e SHA são evidências; sem anexar manifestos, dumps ou segredos em logs. Nenhuma abertura automática de HTTP depois de restore; operador valida revogações posteriores, configuração e smoke em laboratório antes de iniciar tráfego. Não testar em host real pré-alpha.

## Journal operacional — procedimento atualizado (tarefa 03)

Somente laboratório antes da alpha. Após backup/restore comprovado, interromper escritores e revisar migration incremental; não usar rollback destrutivo. `docker compose -p cianita run --rm --no-deps app php artisan notes:reconcile` inventaria ponteiros, revisões atuais/históricas, legado e estados; saída agregada, código 1 se divergência ou PREPARED. Executar inspeção offline para visão consistente. `--apply` tenta publicar somente PREPARED com ator conhecido, autorização/epoch/base válidos e objeto íntegro/durável; não inventa autor. Nunca usar para contornar revogação. Se pendência não recuperável, operador exclusivo identifica UUID no banco privado, investiga bytes, confirma decisão e executa `notes:reconcile --abort=<uuid> --reason=missing_content` (ou `actor_revoked`, `unknown_actor`, `divergent_content`, `operator_discard`). O motivo enumerado e estado terminal ficam persistidos; não há exclusão de conteúdo, revisão ou tombstone. Não abortar escrita ativa por conveniência. Revisão atual válida permanece legível; novo retry após aborto deve usar nova chave de idempotência. Sem saída de UUID/título/corpo em logs públicos. Guardar evidências privadas e investigar links ambíguos/órfãos; backup rejeita links não resolvidos. Ver [ADR 0017](DECISOES/0017-journal-duravel-autorizado.md).

## Inventário offline de legado (tarefa 04 parcial)

Usar exclusivamente o comando `plan-legacy` descrito no [procedimento de backup](INFRAESTRUTURA/BACKUP_E_RESTAURACAO.md). Origem fica parada; saída contém contagens e identificador opaco, sem título, corpo, caminhos ou UUID de notas. Não autoriza migração, não remove dados; em divergência preservar evidência e verificar o ponto pareado, sem regenerar chave ou reiniciar escritores automaticamente.

## Aplicação e recuperação supervisionadas de legado

Seguir [procedimento de backup](INFRAESTRUTURA/BACKUP_E_RESTAURACAO.md#aplicação-supervisionada-de-legado-tarefa-04). `apply-legacy` exige plan-id e comprovante do snapshot restaurado em boot distinto. Marcador persistente de migração incompleta bloqueia runtime; nunca retirá-lo para contornar falha. Retomar com o mesmo checkpoint autenticado ou restaurar em novo ambiente. Não reiniciar automaticamente; preservar originais e verificar CI/aceite antes de tráfego.

## Provisionamento e recuperação de identidade (laboratório)

Após backup anterior validado, migration e readiness, o operador local autorizado cria a conta via `docker compose -p cianita exec app php artisan cianita:user:create usuario@example.invalid` e concede administração explicitamente via `docker compose -p cianita exec app php artisan cianita:user:manage admin usuario@example.invalid`, confirmando no console. A conta comum não recebe papel global automaticamente. Para recuperação, confirmar a identidade e autorização fora da aplicação, usar console protegido e executar `docker compose -p cianita exec app php artisan cianita:user:manage recover usuario@example.invalid`; a senha é solicitada e confirmada sem argumento de linha de comando, e sessões antigas são invalidadas. Não registrar senha nem transmitir por logs, URL ou e-mail aberto. Não há token público. Não reativar automaticamente conta desativada. Titularidade deve ser transferida pelo titular autenticado para editor ativo antes da desativação; se não houver destinatário elegível, a operação é recusada. Não manipular tabelas diretamente para contornar o bloqueio. Rollback: preservar arquivos, chave e dados; restaurar backup anterior no build compatível e projeto novo. Sem deploy/host real autorizado.

## Grupos e sucessão (06)

Em laboratório, validar backup core-v4 no build anterior, aplicar migration e readiness; cofres existentes ficam sem associação. Usuário cria grupo e convida conta existente; só destinatário responde. Expiração materializada em resposta/revogação/reenvio, sem token público. Não manipular tabelas para forçar aceite. Antes de desativar titular de grupo/cofre, transferir explicitamente para destinatário elegível; se não houver, recusar e usar recuperação local de credencial quando pertinente. Arquivar preserva autoria/conteúdo. Restore core-v5 no build compatível, destino novo, conferir vínculos e acesso direto. Rollback por restore anterior. Sem host real pré-alpha.

## Organização lógica (07)

Preservar snapshot core-v5 autenticado no build anterior, aplicar migration com dados sintéticos isolados na stack cianita e verificar raiz/vínculos/bytes e hashes. Use API/tela para organização; não editar parent_id manualmente, renomear arquivo ou forçar remoção. Se 409 recarregue árvore e nota, preserve rascunho. Restaure pasta antes da nota; reconcilie/migre legado antes de mover. Backup core-v6 e restore em ambiente novo compatível. Falha de upgrade: preservar origem e recuperar snapshot anterior em ambiente distinto. Sem host real.

## ACL granular (08)

Antes de atualizar, preservar restore core-v6 comprovado. Não alterar grants por SQL em operação ordinária; gerenciamento de compartilhamentos na 09. Revogação pode deixar revisões PREPARED; preservar objeto e versão anterior e usar reconciliação supervisionada, sem publicar sob epoch antigo. Rollback por snapshot pareado no build anterior; sem down destrutivo.

### Lixeira r11

Não habilitar `CIANITA_TRASH_AUTO_PURGE` enquanto o backup/restore do esquema r10 não for homologado. Esse gate também protege a ação manual Esvaziar lixeira. Retenção lógica é de 30 dias; objetos físicos não são limpos automaticamente no laboratório. Após falha, manter volumes, reconciliar journal e consultar fila de limpeza; não remover objetos órfãos manualmente. A restauração de item é distinta de restore de backup da instância.

## Verificação local r12

Instância nova, dados sintéticos. Testar importação, abrir nota em Leitura, comparar propriedades/callouts/tabelas com Origem, verificar download byte a byte e ACL. Testar claro/escuro, zoom, teclado e links; se falhar, preservar arquivo original e volumes, não regenerar chave nem apagar dados. Sem nova migration. [Entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R12.md).

## Verificação local r13

Usar dados sintéticos isolados na stack cianita. Após readiness e login, importar pasta sintética com mais de 64 notas Markdown e abrir mapa mental; conferir nó/aresta conhecida, aviso parcial para fonte fora do subconjunto, clique, zoom, árvore recolhida e negativa de acesso. Usar `npm test` e `php artisan test --filter=LocalKnowledgeFlowsTest` no ambiente de teste com dependências travadas; PostgreSQL, Redis e filesystem reais exigidos para homologação. Não executar restore/expurgo de dados importantes. Se consumo excessivo ou 503, reduzir concorrência e investigar sem afrouxar ACL/hash/limites por fonte. [Entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R13.md).

### Revisão local r15

Em laboratório, conferir o novo endpoint de imagens, MIME, hash, ACL, revogação e cache; testar notas com muitas imagens e medir latência/rate limiting. Se o ZIP do vault exceder o orçamento, usar importação por pasta/multipart. Preservar volumes e desabilitação de expurgo. [Entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R15.md).
