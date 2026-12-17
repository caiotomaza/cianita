# ADR 0019 — Proteção individual de notas

Data: 14/12/2026. Decisão funcional solicitada pelo mantenedor; detalhes operacionais escolhidos nesta revisão, implementados experimentalmente e não homologados. RF-04/RF-05/RF-08, RNF-01/02/03/08/10/12.

## Decisão e alternativas

Duas flags persistidas em `notes`, inicialmente falsas. O proprietário do cofre é o único autorizado a alterná-las. `edit_locked` mantém leitura, força modo Leitura e impede PUT e publicação pelo journal. `password_locked` bloqueia também o acesso ao corpo, prévia, referências, histórico e download. A busca e o grafo não analisam a fonte protegida. Exportação integral recusa o cofre com nota protegida, em vez de produzir ZIP silenciosamente incompleto. A remoção explícita da proteção usa a senha atual do proprietário e restaura o acesso previamente autorizado a todos; não há desbloqueio temporário por sessão. A transferência do cofre transfere também a autoridade sobre estes estados ao novo proprietário.

Não criar senha duplicada, criptografia independente ou proteção apenas no frontend: esta última não impede API direta e a criptografia exigiria arquitetura própria de chaves, indexação e recuperação. Usar Hash::check sob lock de identidade/cofre/nota, autenticação existente, CSRF, rate limit e versão otimista. Não ativar com revisão PREPARED. Incrementar versão lógica sem criar revisão de conteúdo fictícia. Logs de sucesso contêm IDs e tipo, nunca senha/conteúdo. O cliente exige rascunho limpo, limpa conteúdo e derivados e relê estado após tentativa.

## Limites e riscos

Não é criptografia em repouso/E2E. Administrador de infraestrutura com acesso a banco e filesystem não é protegido por esse mecanismo. Título e caminho continuam visíveis a quem tem ACL; não se revogam cópias já entregues, capturas, clipboard, histórico de navegação ou outras notas que reproduzam conteúdo. Anexos separados mantêm sua ACL; proteção não é recursiva. A lixeira e movimentação continuam regras próprias; não é proteção contra exclusão. Mudança de senha da conta não perde acesso à nota. Usar HTTPS quando fora do loopback. Esquema aditivo sem downgrade destrutivo; gate de backup desconhecido mantido. Bloqueadores: testes HTTP/PG concorrentes, build/E2E e restauração comprovada.

**Complemento r22:** o modo interpretado normal admite edição por trecho, mas `edit_locked` mantém leitura sem edição, `password_locked` mantém bloqueio de acesso. Nenhuma alteração da autoridade, schema, política de senha ou journal.
