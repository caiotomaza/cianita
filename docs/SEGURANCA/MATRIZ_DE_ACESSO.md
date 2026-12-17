# Matriz de permissões por cofre

Esta matriz **distingue o que funciona** do modelo de permissões desejado. O sistema ainda não tem interface para gerir membros.

## Permissões na alpha (verificadas)

| Operação | Proprietário (`owner_id`) | Editor (`editor`) | Leitor (`viewer`) | Não membro |
| --- | --- | --- | --- | --- |
| Listar o cofre na própria listagem | Sim | Sim | Sim | Não |
| Ler/listar notas do cofre | Sim | Sim | Sim | Não |
| Criar/editar/arquivar notas | Sim | Sim | Não | Não |
| Criar **novo cofre próprio** | Sim | Sim | Sim | Sim |
| Excluir cofre (policy) | Autorizado na policy | Não | Não | Não |
| Excluir cofre (rota/UI) | **Não implementado** | — | — | — |
| Convidar/alterar/remover membros | **Não implementado** | — | — | — |
| Exportar/importar/anexos/tokens | **Não implementado** | — | — | — |

A linha “criar novo cofre próprio” indica que **qualquer usuário autenticado** pode criar cofre de sua propriedade, sem depender de seu papel em cofres de terceiros. Uma policy permitir a ação não implica que exista rota para executá-la.

Um vínculo com papel não reconhecido (inclusive `admin` ou `owner` no pivot) não concede visibilidade nem leitura/escrita; somente `viewer` e `editor` são válidos para membros. A titularidade continua definida por `owner_id`, não pelo pivot. Nenhuma concessão existente é reescrita; investigar registros inválidos sem promoção automática. Ver [ADR candidata 0004](../DECISOES/0004-identidade-e-espacos.md).

## Modelo proposto

| Operação | Proprietário | Admin de cofre | Editor | Leitor | Automação |
| --- | --- | --- | --- | --- | --- |
| Ler notas e anexos | Sim | Sim | Sim | Sim | Com scope read |
| Criar/alterar notas | Sim | Sim | Sim | Não | Com scope write |
| Importar | Sim | Sim, se delegado | A definir | Não | Não por padrão |
| Exportar dados do cofre | Sim | Delegável | A definir | A definir | Não por padrão |
| Gerenciar membros | Sim | Sim, limitado | Não | Não | Não |
| Transferir propriedade | Sim, com confirmação | Não | Não | Não | Não |
| Remover cofre | Sim, com proteção/backup | Não | Não | Não | Não |
| Criar/revogar tokens próprios | Sim | Sim, se autorizado | Restrito | Restrito | Não |

**“A definir” não é autorização implícita**; até decisão formal, negar. O admin da **instância** não deve herdar automaticamente leitura de todos os cofres privados.

## Testes essenciais

- Usuário A tenta ler ID de nota de cofre B por rota do cofre A.
- Usuário não membro tenta listar, ler, editar e arquivar.
- Leitor tenta operações de escrita/convite.
- Editor tenta alterar papel ou transferir propriedade.
- Revogação ocorre entre autenticação inicial e download/job.
- Token futuro com escopo read tenta write ou outro cofre.
- URL exportada e cache não contornam autorização.

Critério de pronto: comportamento no servidor + testes automatizados; não confiar no controle visual do frontend. Ver [auth](../ARQUITETURA/AUTENTICACAO_E_AUTORIZACAO.md) e [#6](https://github.com/caiotomaza/cianita/issues/6).

## Separação candidata de papéis de grupo

Na [ADR 0004](../DECISOES/0004-identidade-e-espacos.md), owner/manager/member referem-se à gestão do grupo, não à leitura de notas. O papel de grupo sozinho não é concessão de conteúdo. O modelo em memória exige vínculo efetivo ativo para visibilidade do grupo e proprietário ativo para alteração de outro membro; delegação a gestores ainda depende de decisão. Nenhum grupo/convite é operacional. A regressão HTTP verifica que owner/manager/member no pivot de cofre não concedem leitura ou edição.

## Tarefa 07 — evidência histórica de autorização e D02 candidata

Na alpha, a autorização do cofre precede a resolução da nota em leitura, edição, arquivamento e restauração. Sem capacidade na ação: 403 sem consultar a nota. Com capacidade: UUID inválido, nota ausente ou de outro cofre recebem 404; nota arquivada só é localizada para restauração. Ver [ADR 0006](../DECISOES/0006-acl-cofres-pastas.md). A matriz alvo P/A/E/L/I da ERS (p. 8) permanece proposta; a PoC não substitui VaultPolicy nem concede acesso de administrador/grupo/pasta.

## Tarefa 08 — apresentação dos vínculos existentes

A listagem autorizada descreve somente o próprio acesso efetivo: proprietário (owned/owner), editor ou leitor por vínculo direto (direct/editor ou direct/viewer). Nenhuma relação de membros, herança, identidade de destinatário ou gestão de grants é retornada. A interface separa Meus cofres de Compartilhados comigo e permite atualizar os acessos; não é autoridade de autorização. A direção D02 foi decidida pela [ADR 0013](../DECISOES/0013-baseline-e-politica-alpha.md); emissão/revogação/transferência e ACL persistida permanecem pendentes. Ver [guia](../GUIA_DO_USUARIO.md).

## Referências e propriedades (tarefa 11, proposta)

Ainda não há endpoints, índice persistido ou UI. Candidato: leitor/editor/proprietário podem consultar somente propriedades de nota autorizada ativa e referências cujo destino/origem tenham leitura no mesmo cofre e escopo; não membro e administrador sem grant não recebem resultados. Backlinks exigem leitura de origem e alvo, não inferir permissão de um link; contagens/paginação após filtro. Renomear/mover exige capacidade de escrita no alvo e destino e política de audiência, e atualizar referências exige escrita e versão esperada em cada origem; leitura não concede edição. PoC recebe flags e snapshot já autorizados e não implementa Policy, ACL, locks nem comprova revogação concorrente. Ver [ADR 0006](../DECISOES/0006-acl-cofres-pastas.md) e [editor](../ARQUITETURA/EDITOR_E_INTEROPERABILIDADE.md).

## Tarefa 12 — acervo (proposta)

Leitura/listagem/download e Range de documento ativo e committed somente com leitura atual do objeto/pasta/cofre (proprietário, editor ou leitor autorizado). Upload/rename/move/archive/restore requerem escrita e versão esperada; destino e audiência revalidados. Sem grant, sem acesso; administrador de instância não herda conteúdo. Quarentena, PREPARED, blocked e revisão com hash/política divergente não são servidos/conversíveis nem listados como originais publicados. Operações administrativas de inspeção/recuperação e auditoria ainda a definir, sem leitura implícita do conteúdo. OriginalPublicationCandidate recebe flags de laboratório, não Policy; sem ACL operacional nem endpoints. Ver [ADR 0007](../DECISOES/0007-originais-privados.md).

## Tarefa 17 — busca candidata
Laboratório cruza titularidade e papéis diretos viewer/editor atuais com escopo e versão/revisão/hash de nota ativa antes de retornar resultados, total e sugestões. Papel de grupo/gestão no pivot não concede leitura, não há ACL de grupo/pasta real. Busca ainda não é operação disponível; [ADR 0009](../DECISOES/0009-busca-autorizada.md).

## Tarefa 18 — portabilidade em lote (proposta)
Proprietário ativo ou admin delegado com capacidade específica e escopo verificado; editor/leitor/admin de instância sem concessão negados, embora a proposta permita download individual autorizado. Subárvore ainda não aceita na ADR 0006. PoC de projeção e ticket não altera VaultPolicy; revogação e expiração modeladas, sem operação ativa. Ver [ADR 0010](../DECISOES/0010-portabilidade-cofres.md).

## Tarefa 19 — auditoria candidata
Leitura da trilha exige operador de instância ativo, capacidade explícita, reautenticação e geração atual. Propriedade de cofre, editor/leitor e admin de instância sem capacidade não concedem acesso; papel candidato não existe em produção e não concede acesso a conteúdo. Ver [ADR 0011](../DECISOES/0011-hardening-operacional.md).

## Tarefa 23 — grafo, outline e favoritos (proposta)
Leitura de nós/arestas e outline exige read atual por nota; favorito próprio admite proprietário/editor/leitor autorizados, nunca outro usuário ou cofre. Sem permissão pela preferência, sem divulgação de destino privado, grau global ou título de nota invisível. Revogação torna preferência invisível sem apagar registro interno. Grupo/pasta apenas AclCandidate de laboratório; ACL direta em PG real, não nova Policy/HTTP. [ADR 0005](../DECISOES/0005-caminhos-logicos.md).

## Matriz-alvo decidida (D02)

[ADR 0013](../DECISOES/0013-baseline-e-politica-alpha.md) formaliza concessões aditivas e ausência de deny por pasta; a matriz-alvo P/A/E/L/I da [ADR 0006](../DECISOES/0006-acl-cofres-pastas.md) orienta implementação, sem promover capacidades da matriz ativa. Reautorização transacional, delegação limitada e testes negativos são gates 08–09; administrador de instância não recebe conteúdo por seu papel.

## Conta, administração global e transferência (tarefa 05)

| Operação | Usuário ativo comum | Administrador ativo | Titular ativo | Conta inativa |
|---|---|---|---|---|
| Administração de contas | Negado | Permitido, exceto autoelevação e desativação própria/titular | Só se também administrador | Negado |
| Listar/ler/editar cofre | Apenas concessão efetiva | Apenas concessão efetiva | Próprio cofre | Negado |
| Transferir titularidade | Negado se não titular | Negado se não titular | Com senha atual, editor ativo já vinculado | Negado |
| Conceder papel global/recuperar senha | Sem rota pública | Sem rota web de elevação/reset | Sem privilégio adicional | Sem login |

Papel global é concedido exclusivamente pelo operador local confiável. Desativação preserva autoria, espaço e vínculos, invalida geração de credencial, sessões e publicação pendente; reativação não restaura sessões. A interface não autoriza por si. Ver ADR 0004. Estado implementado; aceite integral ainda pendente.

## Grupos (06)

| Operação | Não membro/admin sem vínculo | Membro | Gestor | Proprietário |
|---|---|---|---|---|
| Listar/ver grupo ativo | Negado (404 detalhe) | Sim | Sim | Sim |
| Renomear | Negado | Negado | Sim | Sim |
| Convidar/revogar/alterar papel/remover/associar cofre | Negado | Negado | Negado | Sim, cofre também próprio |
| Transferir/arquivar/restaurar | Negado | Negado | Negado | Sim, transferência com senha e membro ativo |
| Sair | Negado | Sim | Sim | Negado enquanto titular |
| Ler conteúdo coletivo | Apenas grant direto | Apenas grant direto | Apenas grant direto | Apenas grant direto |

Conta inativa: nenhum acesso. Convite respondível apenas por destinatário ativo e no grupo correto; antes do aceite não autoriza detalhe. Arquivado: só titular vê/restaura, sem alterar grants de cofre. Revogação de grupo não revoga grants diretos independentes; tarefa 08 futura. Auditoria transacional. Validação integral pendente.

## Árvore (07)

Titular: listar ativos/arquivados, criar/renomear/mover/arquivar/restaurar pastas, mover notas e renomear cofre, com versão/locks e confirmação de impacto. Editor/leitor direto: lista árvore ativa do cofre e notas atualmente autorizadas; não organiza pastas. Não membro/admin sem vínculo/grupo sem concessão direta: negado. Destinos cruzados e pais arquivados negados; nenhuma ACL de pasta antes de 08. Arquivamento de cofre inteiro/movimento de espaço que mude audiência não habilitado. Todos os filhos ativos herdam somente a ACL uniforme atual, sem vazamento entre cofres.

## ACL granular (08)

Titular: conteúdo e organização, transfer, import/export/share. Admin por grant: edição no escopo, import/export/share somente explicitamente concedidos; export em lote só cofre inteiro, delegação por origem única não derivada. Editor: leitura/criação/edição/arquivamento/restauração no escopo, sem emissão/revogação. Leitor: leitura no escopo. Admin de instância sem grant: nenhum conteúdo. Herança aditiva a descendentes, sem deny. Grupo ativo com membro ativo e grant explícito; associação não concede. Sem revelar ancestrais, irmãos ou notas não autorizadas. Movimento de nota exige audiência igual; move/archive/restore de pasta com ACL granular ativa bloqueados até prova integral. UI de gestão, auditoria de compartilhamentos e gate #6 continuam 09.


## Histórico e importação local r4

A leitura de revisões históricas de conteúdo é restrita ao titular atual do cofre: acesso atual compartilhado não autoriza consultar versões anteriores, e administrador da instância não tem privilégio implícito. A restauração usa a escrita normal com versão atual. Importação por pasta/ZIP exige conta ativa e cria cofre próprio novo; não concede acesso a outros cofres, não executa plugins, não extrai caminhos e não sobrescreve arquivos físicos. Testes negativos de backend adicionados, ainda pendentes de runtime.
