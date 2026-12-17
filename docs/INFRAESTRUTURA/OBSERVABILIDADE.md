# Observabilidade e monitoramento

## Instrumentação atual

- Endpoint HTTP `GET /up` fornecido pelo Laravel.
- Healthchecks Compose: app (HTTP `/up` e CLI `cianita:ready`), db (`pg_isready`), redis (`PING`).
- Logs da aplicação em `stderr` pelo `.env.example`, disponíveis em `docker compose logs`.
- CI executa build Docker, migrations efêmeras e smoke test `/login`.

**Não existe:** painel administrativo de métricas, Uptime Kuma configurado, Prometheus, alertas, Laravel Horizon, métricas de integridade ou relatórios de backup. Redis/`queue:work` não são Horizon.

## Camadas propostas

| Camada | Sinais | Reação desejada |
| --- | --- | --- |
| Disponibilidade | Health HTTP, latência e status | Alerta de indisponibilidade |
| Dependências | PostgreSQL, Redis, conexão/fila | Separar falha de app e dependência |
| Integridade | Notas sem arquivo, órfãos, divergências de hash | Quarentena/recovery seguro |
| Capacidade | Disco, volumes, inodes, saturação DB | Cotas e planejamento |
| Jobs | Erros, retries, idade de fila, dead-letter | Reprocessamento idempotente |
| Backups | Última cópia **verificada**, idade e teste restore | Alerta e bloqueio de release |
| Segurança | Login negado, permissão recusada, alteração de membros | Auditoria protegida |

## Correlação, privacidade e auditoria

Padronizar `timestamp UTC`, `request_id`, `actor_id` quando aplicável, `vault_id` minimizado, ação, status e duração. Restringir acesso a metadados e definir retenção. **Nunca** registrar Authorization, cookies, senhas, corpo Markdown ou ZIP privado.

Separar logs técnicos de trilha de auditoria (quem acessou/alterou e quando). A auditoria deverá resistir a alteração indevida e ter autorização própria.

## Ferramentas candidatas

Uptime Kuma, Prometheus/OpenTelemetry e Laravel Horizon **são opções de implementação**, não dependências instaladas. Avaliar consumo, manutenção, retenção e valor antes de incorporar.

## Critério de aceite

Uma falha simulada de DB, fila parada, disco cheio ou backup vencido deve gerar sinal distinto, com instrução de ação conforme [runbook](OPERACAO_E_INCIDENTES.md), sem vazar dados.

## Auditoria de compartilhamentos — pendente

Tarefa 08 não cria nem modifica concessões; não há evento de gestão operacional. Na futura implementação registrar emissão, revogação, alteração e transferência no commit da mutação, com ator/alvo opacos, escopo, instante, resultado e correlation ID, sem e-mails, nomes de notas, tokens ou conteúdo. D02/D05 e revogação do journal ainda bloqueiam a trilha completa. Ver [proteção de dados](../SEGURANCA/DADOS_E_PRIVACIDADE.md).

## Tarefa 13 — previews (proposta)
Contabilizar fila/idade, tentativas, duração, bytes temporários, saturação, timeout, revogação e falhas por enum; sem conteúdo, paths, stderr, hash ou nomes privados em logs. Correlacionar execução por ID opaco. PoC não instrumenta filas reais. Ver [ADR 0008](../DECISOES/0008-previews-isolados.md).

## Tarefa 19 — readiness local e sinais candidatos
cianita:ready (exit 0/1) verifica PG/tabelas, Redis PING e diretório privado/espaço positivo; três categorias sem detalhes privados, sem endpoint HTTP. Healthcheck app combina /up e CLI. Sinais candidatos distinguem desconhecido de saudável e avaliam limites fornecidos para espaço, fila, falhas, reconciliação e idade do backup verificado. Sem coleta, alertas ou auditoria persistente. Ver [ADR 0011](../DECISOES/0011-hardening-operacional.md).

## Tarefa 20 — evidência de recuperação
O ensaio registra somente fases, estado e tempos observados de captura/restore, sem dump, nomes privados, hashes de conteúdo ou chaves em logs. Não mede RPO/RTO nem coleta idade de backup operacional; alertas periódicos e retenção D05/D06 pendentes. Ver [ADR 0012](../DECISOES/0012-backup-pareado-laboratorio.md).

## Tarefa 21 — amostra observacional
A CI mede 20 requisições sequenciais GET /up (mediana e máximo), CPU/RAM por contêiner, espaço livre no storage, contagem de notas/revisões, fila Redis padrão configurada e jobs falhos, com arquitetura/kernel/CPU/RAM do runner. Somente dados sintéticos e agregados; sem nomes privados. Não representa carga, SLO, RPO/RTO ou meta acordada. [Relatório](../DESENVOLVIMENTO/HOMOLOGACAO_ALPHA.md).

## Tarefa 22 — texto documental
Probes registram somente estado genérico e contagens de reservas sintéticas; nenhuma saída de texto/trecho/termo ao log. Métricas de fila, timeout, retenção e capacidade de operação dependem de política e medições no host, sem metas inventadas. [ADR 0009](../DECISOES/0009-busca-autorizada.md).
