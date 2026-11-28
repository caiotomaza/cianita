# Changelog — Cianita

Registro de mudanças não lançadas; conciliar com #14/#16/#17/#18 antes da integração, preservando histórico.

## [Não lançado]

### Corrigido

- Nega leitura, listagem e edição por vínculos com papel desconhecido, mantendo titularidade por owner_id e papéis viewer/editor. Refs [#6](https://github.com/caiotomaza/cianita/issues/6). Registros inválidos existentes deixam de conceder leitura; não são removidos nem promovidos.

### Adicionado

- Testes unitários e HTTP/PostgreSQL de papéis e revogação; smoke HTTP real de sessão pré-login, logout/CSRF, replay, resposta neutra e throttle. ADR 0004 proposta de identidade/espaço pessoal; sem administração web, recuperação de senha ou mudança de schema.
