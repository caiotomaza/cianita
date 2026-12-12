# Autenticação, identidade e autorização

## Estado implementado

- Autenticação web com sessão do Laravel; login `GET/POST /login` e logout `POST /logout`.
- Tentativas de login limitadas por `throttle:5,1`; sessão regenerada após autenticação e invalidada no logout.
- Cadastro público inexistente; contas criadas via `php artisan cianita:user:create <email>`, com senha digitada de forma oculta.
- Rotas `/api/*` **internas ao navegador**, protegidas por `auth` do grupo `web` e token CSRF; respostas da API têm cabeçalhos `Cache-Control: private, no-store`.
- `VaultPolicy`: proprietário (`vaults.owner_id`) pode ler/escrever; `editor` pode ler/escrever; `viewer` pode ler; demais são negados inclusive na listagem (correção candidata na tarefa 04). O papel é uma lista explícita, não a mera existência de vínculo.
- Controller autoriza a ação no cofre antes de resolver o UUID da nota e consulta pela relação do cofre, com UUID canônico validado; restauração inclui arquivadas somente no cofre. Não resolver nota globalmente nem expor existência a quem não possui capacidade.

**Não existe atualmente:** 2FA, login externo/OIDC, reset de senha por interface, convite de usuários, painel de administração, token Sanctum para API, papéis de administrador por cofre, gestão de sessões e auditoria.

## Modelo recomendado (planejado)

Separar três conceitos:

1. **Conta:** identidade humana ou de serviço; login da interface não deve usar tokens de automação.
2. **Administração da instância:** capacidade operacional delegada, sem autorização implícita para ler todos os cofres privados.
3. **Papel por cofre:** proprietário, administrador de cofre (futuro), editor, leitor, automação com escopos.

Papéis não devem ser aceitos de forma arbitrária a partir do cliente. Definir privilégio mínimo, negar por padrão, negar a própria escalada de papel, preservar um proprietário e registrar mudanças de associação. Se o administrador da instância precisar de acesso de emergência a conteúdo, definir mecanismo excepcional com justificação e auditoria antes de implementá-lo.

## Identidade e espaço pessoal — proposta D01

A [ADR candidata 0004](../DECISOES/0004-identidade-e-espacos.md) propõe separação de conta, administração da instância e titularidade, espaço pessoal único e recuperação local supervisionada. Não existe status de conta, papel de instância, espaço pessoal, troca de senha, reset web ou revogação de sessões por desativação. A Tarefa 04 permanece bloqueada pelas tarefas 00–03 e aceitação da titularidade; a correção de papéis inválidos e os testes de sessão são independentes da modelagem futura. Sem uso com dados reais.

## Verificações obrigatórias

- Autenticação e expiração de sessão.
- Busca de cofre no contexto do usuário; uma referência válida a outro cofre não dá direito a acesso.
- Confirmação de que a nota, anexo, revisão ou job pertence ao cofre solicitado.
- Permissão específica à ação (`view`, `update`, `manage-members` etc.).
- Revalidação em workers, importações/exportações e callbacks, não só no request inicial.
- Revogação imediata (invalidar tokens/caches relevantes, cancelar jobs sensíveis quando necessário).

A visibilidade de botões no Vue é apenas UX; não substitui autorização no backend.

## 2FA, cookies e HTTPS — planejamento

Tornar 2FA opcional por conta e exigível por política da instância; armazenar secrets de recuperação criptografados. Definir configuração de cookies `Secure`, `HttpOnly`, `SameSite` e `SESSION_DOMAIN` conforme domínio e proxy; validar `TrustProxies` antes de TLS termination. Rate limit por identidade/IP e políticas anti-enumeração devem ser testados. **Não considerar 2FA/HTTPS de acesso remoto presentes na alpha.**

## Automação

Tokens de serviço futuros devem ter hash em repouso, escopo explícito por cofre/operação, TTL, rotação, revogação e auditoria sem registrar o valor bruto. Não aceitar um token global com acesso irrestrito como padrão. Detalhes em [contratos](CONTRATOS_HTTP_E_EVENTOS.md), [n8n](INTEGRACOES_E_AUTOMACOES.md) e [matriz](../SEGURANCA/MATRIZ_DE_ACESSO.md).

## Grupos e convites — proposta experimental

A PoC da [ADR 0004](../DECISOES/0004-identidade-e-espacos.md) avalia regras isoladas de grupos; não é uma Policy, nem está ligada às rotas, jobs ou autenticação. Convite aceito não equivale a vínculo efetivo; papéis owner/manager/member de grupo não concedem autorização de cofre. Estado de conta e ACL por grupo ainda não implementados. Negar escopos não suportados.

## ACL candidata D02

A [ADR 0006](../DECISOES/0006-acl-cofres-pastas.md) registra matriz e resolver experimental puro. Não é Policy e não está ligado a rotas, jobs ou cache. A revogação concorrente na publicação do journal continua pendente; não habilitar compartilhamento de subárvore ou automações com base na PoC.

## Apresentação de compartilhamentos atuais

A listagem de cofre retorna a origem e o papel do próprio usuário (somente propriedade ou vínculo direto). O Vue separa as duas categorias, atualiza via consulta ao servidor e fecha contexto privado quando uma requisição recebe 401/403/404. Sem push de revogação, revalidação contínua ou garantia de limpar bytes já entregues. Rascunho sujo fica oculto em memória, sem recuperação implementada, até descarte confirmado; 409/503 e falha de rede não acionam esse fechamento. Ver [guia](../GUIA_DO_USUARIO.md). Não implementar grant, convite, transferência ou autocomplete até D02 e recuperação do journal.

## Tarefa 19 — proteção local implementada, 2FA candidata
Middleware global com hosts loopback, CSP same-origin, proteção de framing/no-store e cookies de sessão host-only, HttpOnly/SameSite=Lax, Secure em HTTPS reconhecido. Sem CORS externo. Não expor por proxy, TLS/proxy real e D06 pendentes. SecondFactorCandidate valida vetores TOTP, replay por contador, recuperação por digest e geração/expiração em snapshot; não há 2FA ou recuperação ativa. Ver [ADR 0011](../DECISOES/0011-hardening-operacional.md).

## Identidade operacional — tarefa 05

A seção de propostas anterior descreve o estado histórico. A implementação em `Services/Identity/AccountService`, `RequireActiveAccount`, `UserPolicy` e `VaultPolicy` separa usuário ativo, administrador da instância e titular/editor/leitor do cofre. O login normaliza e-mail e exige conta ativa; sessão persistida carrega `credential_epoch` e é rejeitada quando a geração muda. Desativação e recuperação revogam sessões, tokens de reset antigos e publicação pendente; reativação não restaura sessões antigas. O journal revalida o ator sob lock na preparação/publicação e o arquivamento exige geração atual. Não há cadastro público, MFA ou tokens de recuperação nesta etapa; o operador confiável usa o procedimento CLI da ADR 0004. A transferência exige titular atual, senha e editor ativo já vinculado. Ver matriz de acesso e Runbook. Homologação ainda não concluída.

## Grupos — fronteira de autorização (06)

`GroupService` utiliza `GroupGovernance` com snapshot relido sob lock de identidade compartilhado com AccountService. `KnowledgeGroupPolicy` exige vínculo ativo e conta atual; não membros recebem 404, inclusive admin da instância; caixa de entrada revela apenas convite individual válido ao destinatário. Owner administra, manager apenas renomeia, member sai. Transferência a membro ativo exige senha, demove titular anterior e revoga convites. Conta desativada perde vínculos não titulares e convites; titular não pode ser desativado sem sucessão. Sem cache de ACL de grupo; associação preserva owner_id e vault_user. Novas requisições revalidam estado, sem cancelar resposta já autorizada em voo. Concessões grupo/pasta e revalidação em jobs são tarefa 08. Ver ADR 0004.

## Árvore (07)

FolderService obtém lock de cofre e conta, compara geração e usa VaultPolicy: view para consulta, transfer (titular) para mutações. Sem concessão por grupo/pasta. Snapshot completo somente no cofre autorizado; leitor/editor vê ativos, titular também arquivados. Parent e nota sempre filtrados pelo cofre; versão global e versão individual impedem ações obsoletas. Nota move verifica journal, hash e versão sob lock; não publica conteúdo. ACL granular posterior deve usar a mesma fronteira transacional e rever operações de audiência.

## ACL granular (08, candidata)

AccessResolver lê identidade, owner, vínculo direto, grupos ativos, grants ativos, ancestralidade e origem delegante, produz capacidades aditivas. Queries de notas filtram folder_id autorizado antes de materializar metadados. Entrada parcial usa nome genérico, owner_id null e caminhos relativos visíveis; IDs de roteamento não são permissões. NoteWriteService revalida sob lock de identidade/cofre/conta/nota antes de preparar/publicar. Grupo associado não concede conteúdo. Revogação perde efeito em novas operações após commit, não retira bytes entregues. Acesso a recursos futuros exige a mesma fronteira de escopo. GrantService emite/revoga e valida origem única; UI de gestão/auditoria é 09.
