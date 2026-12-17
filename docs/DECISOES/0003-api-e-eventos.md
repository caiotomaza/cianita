# ADR 0003 — Separação entre API web, API pública e eventos

**Status:** proposta — PoC isolada (tarefa 24), **não aceita e sem ativação operacional**

## Contexto

O prefixo `/api` atual é parte do grupo web Laravel: requer login de sessão e CSRF; atende ao frontend Vue. O projeto pretende integrar n8n e scripts externos sem conceder acesso irrestrito.

## Alternativas

1. Expor as rotas existentes com sessão e cookies aos robôs — inseguro para automação e difícil de revogar.
2. Criar API versionada independente com tokens de escopo por cofre, usando services/policies comuns à interface — proposta preferida.
3. Integrar diretamente com o banco/volumes — rejeitada; contorna autorização e invariantes de persistência.

## Proposta de contrato

- API dedicada `/api/v1`; esquema OpenAPI e controle de compatibilidade.
- Tokens com escopos sobre cofre+ação, expiração, revogação e rate limit.
- Eventos mínimos, IDs estáveis, entrega por outbox/worker e retries observáveis.
- Webhooks com HMAC, antirreplay, proteção SSRF e idempotência do consumidor.
- Sem presumir *exactly once* ou que webhook entregue equivale a transação de negócio.

## Gate da decisão

Antes da implementação: especificar modelo de autorização, formato da assinatura, rotação, esquema JSON, seleção de eventos, política de reentrega e testes de falhas/replay. Validar isolamento em ambiente com dois cofres e tokens diferentes. Acompanhar [#7](https://github.com/caiotomaza/cianita/issues/7).

Ver [contratos HTTP](../ARQUITETURA/CONTRATOS_HTTP_E_EVENTOS.md) e [integrações](../ARQUITETURA/INTEGRACOES_E_AUTOMACOES.md).

## Ensaio candidato — tarefa 24

RF-14/15 P2 preservados. #23/#24/#35/#36/#37 integradas, mas ACL granular, identidade, auditoria, recuperação e homologação não concluídas. Não publicar rotas, emissão de tokens ou outbox. D01/D02/D05/D06 e decisão específica continuam pendentes. `ApiTokenCandidate` e `WebhookCandidate` são funções de laboratório, não guard, Policy, middleware, transporte ou armazenamento.

Proposta: segredo aleatório de 32 bytes codificado em 64 hex minúsculos (CSPRNG no emissor futuro), SHA-256 para lookup e comparação constante; sem segredo bruto persistido. Escopos read/create/write explícitos, uma conta e um cofre; pasta exata na PoC, sem herança inferida; cofre completo não dispensa ACL do objeto. Emissão/rotação, TTL máximo, revogação persistente e transação com autorização atual são pendentes. Nenhum escopo administrativo. 

Destino HTTPS exato, DNS convencional e caminho limitado, sem usuário, query, portas alternativas ou fragmento; todos os IPs resolvidos devem ser globais na PoC. Isso NÃO autoriza conexão: futuro transporte deve fixar IP validado mantendo hostname/SNI/TLS, bloquear redirects/proxy, revalidar por tentativa e restringir egress por rede. n8n privado requer decisão explícita e isolamento de endpoint dedicado, nunca liberar toda LAN. Sem DNS ou I/O no candidato.

HMAC SHA-256 em bytes brutos com versão, assinatura de destino, ID evento e timestamp; chave de 32 bytes, rotação e proteção de segredo pendentes. Janela de relógio e limites definitivos a aprovar; PoC rejeita futuro. Retentativas têm timestamp novo e ID estável. Deduplicação por assinatura/evento e hash do corpo exige reserva atômica durável e commit do efeito; classificação pura não é antirreplay persistente. Retry exponencial limitado apenas em falha transitória e com autorização atual. Não prometer exactly-once nem recuperar bytes já enviados. Outbox deve nascer após commit lógico recuperável, com fencing/reautorização no envio e política de revogação após restore.
