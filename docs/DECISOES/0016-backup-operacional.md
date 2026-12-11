# ADR 0016 — Backup operacional offline e restauração isolada

**Estado:** implementação de laboratório, aceite condicionado à CI do SHA. Tarefa 02, RF-13, RNF-03/07/10, CX-RNF-09–11, T04/T07/T09, RP-05/06, issue #4. Evolui [ADR 0012](0012-backup-pareado-laboratorio.md), sem mudar schema, licença ou política alpha [0013](0013-baseline-e-politica-alpha.md).

## Decisão e alternativas

Não combinar pg_dump e tar concorrentes, nem confiar apenas em maintenance HTTP. Snapshot nativo de NAS é dependência física não disponível; replicação não substitui backup. Adotar captura offline coordenada por auxiliar Python Linux do operador Docker confiável, sem Docker socket no aplicativo. Stop/drain app/worker, rejeitar encerramento forçado e filas, verificar configuração efetiva, mounts, serviços, conexões e rede privada. Entrypoint flock compartilhado mantido durante HTTP, worker e comandos normais, helper exclusivo sem porta durante captura/restore; processos que usam o mesmo volume são mutuamente exclusivos em relação ao helper. Não há fencing contra root/Docker deliberado ou SQL/FS direto fora do protocolo; scheduler externo suspenso pelo operador. Não excluir/recriar arquivo de lock. Testar o lock real, não simular.

## Formato e segurança

Envelope v3 com HMAC-SHA256 (domínio próprio, JSON canônico), identidade do snapshot, timestamp UTC, commit, schema registrado, inventário interno v1/v2, diretórios vazios e vínculo HMAC de APP_KEY. Chave HMAC independente de 32 bytes, em canal separado; prova de continuidade não revela APP_KEY e não comprova chave histórica anterior à captura. HMAC não é criptografia nem assinatura assimétrica; origem confiável é quem controla chave. Inventário de arquivos regulares, links/specials recusados; preservar bytes desconhecidos e todo histórico, bloquear journal PREPARED ou referência/hash inconsistente, não reparar. Staging privado, fsync e renameat2 RENAME_NOREPLACE; não substituir mesmo diretório vazio. Falha não publica stage; crash pode deixar parcial e guard, preservar para diagnóstico. Cópia externa em mídia protegida pelo operador, sem política numérica inventada ou limpeza automática.

Registro `core-v1`: PostgreSQL 17, digest de arquivos de migrations e schema normalizado gerados em CI 48833890867. Contrato de núcleo v2 interno continua conhecido; tabela/schema desconhecido ou migration nova bloqueiam até handler explícito e testes. Mesmo commit/build exigido, não prometer upgrade. Fingerprint de todos os dados e sequências antes/depois de captura, dump consistente, recaptura de storage e estado após restore. O estado core ainda usa JSON agregado em memória; capacidade real precisa medição, não prometer streaming ilimitado.

## Restauração e verificação

Snapshot autenticado e copiado em staging protegido antes de criação de destino; projeto distinto novo, volumes vazios, lock exclusivo com marcador persistente no storage antes da primeira escrita. PG restore transacional, cópia da árvore, comparação de inventário/estado, validação de referências/ACL, reconciliação somente leitura, readiness, invalidação de sessões/caches/tokens de reset. Remover marcador só após validação; nunca iniciar app automaticamente. Falha após commit deixa projeto inelegível, marcador bloqueia runtime normal e reexecução sobre recursos existentes é recusada. Não remover marcador para remediar; preservar original e stage para investigação, novo projeto distinto. Revogações posteriores ao ponto exigem revisão de segurança antes de tráfego.

## CI e limites

Conservar oito jobs históricos e acrescentar captura/restauração em dois runners, com dados sintéticos, certificado RSA efêmero gerado no destino, CMS AES-256-GCM, artefatos imutáveis do mesmo run obtidos por API autenticada, digest ZIP e prova boot/runner distintos. Nunca publicar dump em claro, credenciais reais ou chave privada; contexto sintético separado do snapshot. Limite de arquivo/falha dump/symlink/journal/schema, assinatura/APP_KEY/checksum, lock, falha parcial/reexecução e HTTP ACL/login testados conforme resultados reais. Medir segundos e divergência no ponto, não RPO/RTO físico. [GitHub artefatos](https://docs.github.com/en/rest/actions/artifacts), [OpenSSL CMS](https://docs.openssl.org/3.0/man1/openssl-cms/). Não concluir #4 integral, não autorizar release, migração legada real ou host físico. Procedimento em [backup](../INFRAESTRUTURA/BACKUP_E_RESTAURACAO.md), [Runbook](../RUNBOOK.md) e [testes](../DESENVOLVIMENTO/TESTES_E_QUALIDADE.md).

## Novo esquema do journal — tarefa 03

Registro core-v2 e contrato interno v3, conforme [ADR 0017](0017-journal-duravel-autorizado.md); envelope externo v3 preservado. Inventário inclui ator/epoch/chave de idempotência e motivo de aborto no estado lógico, tombstone de criação abortada e bytes opacos. PREPARED permanece inelegível. Mesmo commit/esquema exigido; não declarar compatibilidade de upgrade entre builds.
