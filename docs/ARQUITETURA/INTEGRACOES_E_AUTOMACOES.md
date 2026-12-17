# Integrações e automações — n8n

**Estado:** planejamento com PoC isolada (tarefa 24). Não existe API com tokens de serviço nem webhooks na base alpha. Redis e worker no Docker são infraestrutura disponível, **não integração pronta**.

## Cenários de uso

1. n8n importa informações de fonte autorizada, normaliza o texto e cria uma nota num cofre específico.
2. Evento `note.updated` comunica revisão de metadados a um workflow que indexa documentação autorizada.
3. Workflow solicita exportação de notas previamente autorizadas ou adiciona tags.
4. Operador recebe notificação de falha de backup ou de saúde da instância, sem conteúdo privado.

## Arquitetura proposta

```mermaid
sequenceDiagram
 participant N as n8n
 participant API as Cianita API v1 (futura)
 participant DB as DB + Cofre
 participant O as Outbox / Worker (futuro)
 N->>API: POST /api/v1/vaults/{id}/notes + token restrito
 API->>API: Validar token, scope, cofre e idempotência
 API->>DB: Aplicar alteração recuperável
 API-->>N: 201 + ID e versão
 DB-->>O: Evento persistido
 O->>N: Webhook assinado: note.created
 N-->>O: HTTP 2xx
```

### Contratos e segurança

- Token com escopos `vault:<id>:read` / `vault:<id>:write` **conceituais**; decidir formato e semântica na ADR.
- Segredos gerados uma vez, armazenados como hashes ou cifrados quando precisarem ser recuperados pelo emissor; nunca registrados em logs.
- Webhook HMAC sobre payload bruto, ID de evento, timestamp, política antirreplay e rotação de segredo.
- Validar URL de destino contra SSRF (DNS rebinding, IP privado/link-local, redirects) e permitir configuração de destinos explícitos; default restritivo.
- Usar outbox durável para eventos correlacionados a mutações persistidas; retries com backoff, dead-letter e acompanhamento.
- Consumers precisam reconhecer eventos duplicados e fora de ordem; não prometer entrega exactly-once.
- Controle de acesso não depende de estar dentro do mesmo Docker network ou VPN.

### Política de falhas

Uma falha de n8n não pode bloquear nem reverter gravação de nota já confirmada. Entrega assíncrona com rastreamento de estado, limite de retries e observabilidade. Implementar circuito para endpoints externos lentos. Nunca fazer operações de backup/restauração apenas com workflows sem mecanismo de consistência na Cianita.

## Entregáveis mínimos

- API `/api/v1` versionada e documentação OpenAPI.
- Criação, escopos, expiração, revogação e auditoria de tokens.
- Gestão de assinaturas e segredos por cofre.
- Eventos `note.created`, `note.updated`, `note.archived` com payload mínimo.
- Exemplo funcional de workflow n8n testado sem dados reais.
- Testes adversariais de escopo, replay, assinatura inválida, timeout e falhas de fila.

Rastreabilidade: [#7](https://github.com/caiotomaza/cianita/issues/7), [ADR 0003](../DECISOES/0003-api-e-eventos.md), [ameaças](../SEGURANCA/MODELO_DE_AMEACAS.md).

## Workflow sintético — exemplo conceitual, não executável na alpha

1. Webhook n8n local recebe fixture de evento com IDs fictícios e versão; acesso de rede não equivale a autorização. Preservar corpo bruto, verificar HMAC e timestamp no receptor antes de interpretar JSON; reservar chave de deduplicação em armazenamento durável junto ao efeito. Não confiar em dados do evento para escolher URL ou cofre.
2. Se evento novo, HTTP Request com credencial Bearer restrita de leitura (armazenamento de credenciais n8n, nunca no workflow exportado) consulta GET /api/v1/vaults/123/notes/00000000-0000-4000-8000-000000000002, somente após API autorizada. Não executar agora.
3. Transformar dados sintéticos localmente. Para fluxo separado de escrita, exigir escopo create/write, versão esperada e chave de idempotência; não reenviar conflito/commit incerto automaticamente. 401/403/404 interrompem; 429 e falhas transitórias exigem política limitada. Desabilitar armazenamento de execuções com conteúdo/segredos e limitar acesso administrativo.
4. Revogação, expiração ou perda de ACL interrompem novas consultas e entregas; não desfazem cópias anteriores. Sem n8n obrigatório, sem implantação, importação de workflow ou transmissão real. Ver [ADR 0003](../DECISOES/0003-api-e-eventos.md).
