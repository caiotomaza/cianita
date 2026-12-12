# ADR 0006 — Autorização aditiva de cofre e pasta (D02)

**Status: PROPOSTA, não aprovada.** Tarefa 07, F2a/P0; ERS rev. 0.1 pp. 7–8, 18, 20. RF-04/07, RNF-01/12, CX-RF-10–14, CX-RNF-01/13 (provisórios), T01/T02, [#6](https://github.com/caiotomaza/cianita/issues/6). [ADR 0004](0004-identidade-e-espacos.md) e [ADR 0005](0005-caminhos-logicos.md) propostas, grupos/pastas não operacionais; #3/#4 bloqueiam migração e homologação.

**Atualização de direção (07/12/2026):** [ADR 0013](0013-baseline-e-politica-alpha.md). D02: direção aditiva sem deny por pasta decidida, com delegação limitada, origem identificável e reautorização transacional. RP-04 exige portabilidade também em subárvore/usuário, sempre autorizada; não ampliar privilégio de forma implícita. Resolver candidato não é Policy operacional. Os estados de proposta e evidências abaixo são históricos quanto à deliberação; não equivalem a implementação ou homologação.

## Modelo candidato

Concessão aditiva a usuário identificado ou grupo com vínculo ativo; cofre inteiro ou pasta com herança a descendentes. Ausência de concessão nega. Sem deny por pasta no MVP: uma pasta não oculta conteúdo de quem já tem acesso ao cofre. Proprietário vem de owner_id, nunca de grant; administrador de instância sem concessão não recebe conteúdo. A administração da instância é um domínio separado. Sem acesso anônimo.

| Capacidade no escopo | P | A | E | L | I sem grant |
| --- | --- | --- | --- | --- | --- |
| Listar/ler/pesquisar/baixar | Sim | Sim | Sim | Sim | Não |
| Criar/editar/arquivar/restaurar | Sim | Sim | Sim | Não | Não |
| Importar / exportar cofre em lote | Sim | Explícita | Não | Não | Não |
| Conceder/revogar | Sim | Explícita e limitada | Não | Não | Não |
| Transferir/excluir cofre | Sim | Não | Não | Não | Não |

PoC AclCandidate: resolve capacidades de conteúdo fornecidas por snapshot (cadeia raiz→alvo com escopo, ator ativo, IDs de grupos ativos, grants). Null entrada inválida; lista vazia sem capacidades. Escopos de grant fora da cadeia não dão acesso; grant de outro cofre invalida snapshot. Admin candidato tem base de edição; import/export/share exigem delegação explícita; export em lote só para cofre inteiro, transfer/delete-vault somente proprietário no cofre. Escopo null representa cofre inteiro na avaliação, não tipo de recurso nem autorização de nota raiz. União não cria poder administrativo ausente; capacidade share **não autoriza** emitir grants. Emissão futura deve validar um único grant delegante que cubra escopo e todas as capacidades concedidas (sem combinar grants para escalada); proibir autoconcessão e delegação de poderes superiores, definir expiração, revogação em cadeia, admins de grupo e auditoria antes de ativar. Comparação candidata de audiência recebe mapas user_id→capacidades e exige igualdade canônica e mesmo cofre; não calcula ACL efetiva do banco, não confirma origem/completude/frescor nem autoriza movimentos. Não usar classe como Policy.

## Correção independente do modelo atual

Gate da ação antes de resolver nota; UUID canônico validado, consulta pela relação de cofre, inclusão de arquivadas apenas em restore. 403 sem capacidade independentemente de UUID; 404 neutro para UUID inválido ou ausente no cofre autorizado. Não muda papéis, conteúdo ou schema. Não promete ocultação do cofre, proteção contra análise temporal ou revalidação concorrente.

## Operação futura e bloqueadores

- FKs compostas por escopo; snapshot íntegro e restore comprovado antes de migração; mapear owner_id e pivot viewer/editor sem ampliação, negar papéis inválidos, inventariar e comparar audiência antes/depois. Nenhuma migração executada.
- Resolver no servidor, filtrar consultas antes de contagens, breadcrumbs, busca e download; entrada compartilhada virtual sem nomes/IDs de ancestrais privados. Revalidar estado de conta, grupo, recurso e concessão em todo ponto de entrada; cache não é autoridade.
- Serializar alterações de ACL, árvore e publicação do journal com ordem de locks definida; persistir ator, ação e geração de autorização no prepared. Antes de publicar, revalidar sob lock; após revogação, operação preparada não deve ser confirmada automaticamente pelo reconciliador. Preservar objeto, versão anterior e evidência opaca; decisão de recuperação auditada sem exclusão. Hoje o journal não possui ator e finalize/reconcile não revalidam a concessão. Não alterar protocolo por suposição: definir estado terminal/recuperação com ADR 0002 e #3/#4. Jobs futuros revalidam início, publicação e download; não é possível retirar bytes já entregues.
- Movimentos continuam bloqueados. Exigir autorização na origem/destino, prévia de audiência e confirmação explícita quando mudança for admitida, sem transportar ACL implicitamente. Não habilitar movimento entre cofres sem protocolo de UUID/storage e recuperação separado.
- Testes reais exigidos: constraints, migração sem expansão, concorrência de revogação na publicação, job/download, corrida de move, matriz completa em endpoints, árvore e não divulgação de metadados. A PoC e os testes de núcleo não comprovam esses gates. Sem uso com dados reais ou próxima feature dependente de ACL.

Ver [matriz](../SEGURANCA/MATRIZ_DE_ACESSO.md), [ameaças](../SEGURANCA/MODELO_DE_AMEACAS.md), [contratos](../ARQUITETURA/CONTRATOS_HTTP_E_EVENTOS.md) e [ADR 0002](0002-consistencia-de-notas.md).

## Tarefa 08 — interface delimitada

Sem aprovação D02/delegação/revogação e sem entidades operacionais, limitar interface a mostrar o próprio acesso ao cofre atual (owner/editor/viewer), com origem owned/direct. Nenhum endpoint de emissão, revogação, convite, transferência, autocomplete ou grant herdado. Futuro contrato deve emitir ações específicas autorizadas no servidor, editar somente concessão direta no escopo de origem e apresentar entrada virtual sem nomes/IDs privados; não derivar delegação de can_edit. Revogação em outra sessão requer política de revalidação e recuperação de rascunho; não há push nem auditoria operacional. Ver [guia](../GUIA_DO_USUARIO.md).

## Evolução do núcleo — tarefa 03

[ADR 0017](0017-journal-duravel-autorizado.md) serializa publicação e grants diretos na linha vault PostgreSQL, persiste ator/epoch, revalida autorização e impede roll-forward de pendência após revoke/regrant. Qualquer mudança de grant invalida pendências antigas do vault (conservador). Ainda não implementa ACL por pasta/grupo ou gestão de contas; extensões devem compartilhar a ordem e geração de autorização, negar conta desativada e cobrir jobs/exports futuros.

## Retomada operacional 08 — primeira etapa (PARCIAL)

AccessResolver concentra a regra efetiva de cofre, com consulta de titular atual, conta ativa e geração de credencial, vínculo direto viewer/editor válido e cálculo de capacidades a partir de dados persistidos. AclCandidate permanece função pura, não Policy independente. A listagem usa filtro SQL e nova consulta de acesso; Policies e JournalAuthorization usam o resolver; leitura de notas mantém lock do cofre e conta até serialização. Arquivamento relocaliza a nota no cofre autorizado. Não concede capacidades adicionais ao administrador de instância, grupos ou papel admin do pivot. Nenhuma mudança de schema ou formato de backup nesta etapa. Próximo incremento obrigatório: grants persistidos de usuário/grupo/pasta com origem e emissor, migração direta sem ampliação, filtro SQL da subárvore, locks/epochs com revogação de grupos, revalidação do journal no escopo real, audiência de movimento e backup/restore. Negar ativação desses grants até integração completa, sem liberar 09/10.

## Implementação candidata — incremento 2

Grants explícitos persistidos em acl_grants, com FK composta de cofre/pasta, um principal (usuário ou grupo), emissor, papel, flags e revogação terminal. Origem legada preservada pelo adaptador do pivot vault_user, sem duplicação de direitos nem atribuir emissor histórico desconhecido. Uma camada de delegação vinculada a um único grant admin/share não derivado; import/export explícitos não podem ser somados de outros grants; sem redelegação, autoconcessão ou export em lote de pasta. Revogação de origem, desativação e saída de grupo retiram acesso derivado. GroupService/AccountService e journal compartilham advisory lock de identidade, depois cofre/conta/objeto; triggers PG alteram epoch inclusive no revoke/regrant. AclCandidate calcula capacidades no backend; listagem de notas filtra folder_id antes de materialização, entrada parcial virtual sem nome/owner privado; IDs de cofre são identificadores de roteamento, não breadcrumbs. Snapshot de leitura sob lock; bytes já entregues não podem ser revogados. NoteWriteService reautoriza escopo real antes de preparar e publicar; preparados antigos ficam para reconciliação supervisionada. Movimento de nota só se audiência de conteúdo igual para todas as contas ativas; pasta com qualquer grant granular ativo ainda bloqueia move/archive/restore (não comprova audiência de subárvore inteira). Alternativas rejeitadas: copiar pivot para grants sem fonte única, cache de ACL, redelegação recursiva, compartilhar grupo por associação implícita. Limite de custo: resolução integral de árvore e serialização global, medir antes de expandir. Nenhuma UI de concessões até 09. Contrato de backup v8 e testes exigidos antes de integração.

### Incremento 09 — consulta de origens (candidata, sem aceite)

SharingInventory usa AccessResolver::lock no escopo exato sob a ordem de locks vigente; reutiliza GrantService::validDelegation. Titular vê origens explícitas não revogadas e legado da raiz que incidam no escopo; delegado vê somente suas emissões derivadas válidas ainda administráveis. Sem consulta de destinatários, expansão de grupos, nomes de ancestrais privados, escrita HTTP ou alteração de schema. Limite defensivo de 200 registros, sem truncamento silencioso. Origem elegível não equivale a audiência efetiva. A limitação de visibilidade de emissões de terceiros pelo delegado é conservadora até definir contrato de administração e auditoria. Mutações, trilha persistente, backup/upgrade correspondente e comparação integral de audiência continuam bloqueadores de conclusão da 09.
