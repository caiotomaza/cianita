# Runbook de operação, diagnóstico e incidentes

**Âmbito:** operação local da alpha e plano para produção futura. Comandos de diagnóstico não substituem backup nem autorizam exclusões de dados.

## Rotina de laboratório

```bash
docker compose ps
docker compose logs --tail=100 app
docker compose logs --tail=100 db redis
docker compose exec app php artisan about
```

Executar com `.env` válido e acesso autorizado. Antes de compartilhar logs, remover nomes privados, headers, chaves, tokens, endereços internos e qualquer corpo de nota.

## Triagem

| Sintoma | Primeiro diagnóstico | Evitar |
| --- | --- | --- |
| Login indisponível | `compose ps`, `app`, porta, `/login` | Expor DB/Redis ou ativar debug público |
| Erro 500 | Logs saneados, key, storage e banco | Apagar volumes, recriar `APP_KEY` |
| Migração falhou | Versão DB, migrations, cópia recuperável | `migrate:fresh` em dados reais |
| Nota retorna 503 | Arquivo privado, volume, DB/FS | Inventar conteúdo substituto |
| Edição retorna 409 | Revisão alterada em outra sessão | Forçar sobrescrita stale |
| Falta de espaço | Volumes, logs, filas, disco | Prune indiscriminado |
| Webhook futuro falhou | Retentativa, idempotência, assinatura | Reexecutar sem limite |

## Incidente — procedimento proposto

1. Classificar impacto em disponibilidade, confidencialidade e integridade.
2. Conter rede/escrita se houver risco de corrupção ou vazamento; preservar evidências.
3. Diagnosticar serviço, banco, volume, alterações recentes e última cópia validada.
4. Recuperar somente por procedimento ensaiado e autorizado, com par DB/storage consistente.
5. Validar login, cofres, permissões negativas, integridade e métricas.
6. Registrar causa-raiz, impacto, mitigação e ação preventiva na issue correspondente.

## Atualizações e rollback

Na alpha, atualizações apenas com dados de teste. Para produção: imagem imutável, migrations revisadas e compatíveis, janela controlada, backup restaurável, smoke tests e monitoramento. **Rollback de código não reverte necessariamente banco/Markdown.**

`docker compose down` preserva volumes por padrão, mas interrompe serviços. **Nunca executar** `docker compose down -v` ou `docker volume prune` na manutenção rotineira — pode destruir os dados.

Para upgrades de pacotes e imagens, seguir [atualização de dependências](ATUALIZACAO_DE_DEPENDENCIAS.md) em branch curta, com auditoria e rollback de código controlado.

Ver [backup](BACKUP_E_RESTAURACAO.md) e [topologia](TOPOLOGIA_DOCKER.md).

## Tarefa 13 — falhas de preview (proposta)
Desabilitar conversão se isolamento, quota, autorização ou scanner não comprovados; não executar conversor no worker atual. Confirmar parada do contêiner inteiro antes de retry/limpeza; preservar originais e investigar tentativa opaca. Ensaio somente em runner descartável: python3 tests/integration/preview_sandbox_probe.py. Ver [ADR 0008](../DECISOES/0008-previews-isolados.md).

## Tarefa 15 — ensaio DOCX
Executar python3 tests/integration/docx_probe.py somente em runner descartável CI com PHP intl/zip/dom e Docker/Chrome. Não passar arquivos reais, não habilitar conversor no worker global. Timeout termina contêiner antes de retry; saída ausente ou inválida nunca publica. Sem stderr privado no log; preservar original. Ver [ADR 0008](../DECISOES/0008-previews-isolados.md).

## Tarefa 16 — laboratório XLSX
Executar python3 tests/integration/xlsx_probe.py somente em CI descartável com PHP ZIP, Docker, Node 22 e dependências npm travadas. Não enviar dados reais. Sandbox recebe stdin, sem rede/mounts, com limites e timeout; preservar hash do original e não registrar conteúdo. Sem serviço de produção ou leitor ativo. Ver [ADR 0008](../DECISOES/0008-previews-isolados.md).

## Tarefa 20 — recuperação experimental
Somente CI descartável, `CI=true GITHUB_ACTIONS=true CIANITA_BACKUP_LAB=1 python3 tests/integration/backup_probe.py` (requer imagem local construída e .env sintético protegido pelo workflow). Cria três projetos Compose separados e preserva volumes no down; não executar no NAS. Em incidente, parar escritores, preservar DB/FS e segredos, não reparar por exclusão nem usar git revert como restore; investigar divergências e recuperar em ambiente novo. A [ADR 0012](../DECISOES/0012-backup-pareado-laboratorio.md) delimita captura e falha de migration; política D05/D06 pendente.

## Tarefa 22 — índice documental (somente CI)
Os ensaios de PDF/DOCX/XLSX, PostgreSQL temporário e reserva Redis descartável são separados, sem dados reais. Em futura operação, falha de scanner/parser, excesso de capacidade, origem divergente ou ACL revogada deve impedir publicação; preservar original, não reconstruir de fonte rejeitada, sem exclusão automática. Sem worker, agendamento, cotas ou política aprovada. [ADR 0009](../DECISOES/0009-busca-autorizada.md).
