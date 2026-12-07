# Backup, exportação e restauração

**Bloqueador:** [#4 — backup consistente e restore testado](https://github.com/caiotomaza/cianita/issues/4). **Não há rotina automatizada nem procedimento de desastre verificado** na alpha. Este documento é uma **especificação operacional proposta**, não função já disponível.

## Distinguir operações

| Operação | Conteúdo/objetivo | Não garante |
| --- | --- | --- |
| **Exportação de cofre** | ZIP/Markdown/anexos para portabilidade de cofre autorizado | Recuperação de usuários, papéis, tokens, configurações |
| **Backup da instância** | Snapshot consistente de banco, storage e configuração/segredos protegidos | Compatibilidade automática com Obsidian |
| **Restauração** | Recriar serviço e reconciliar banco/arquivos a partir de ponto válido | Alterações feitas depois do backup |
| **Versionamento de nota** | Revisões imutáveis experimentais (#13); UI/histórico completo futuros | Substituir backup externo |

## Escopo e consistência

1. PostgreSQL: usuários, cofres, membros, notas, versões e índices/auditoria futuros.
2. `cianita_storage`: notas, anexos futuros e persistência essencial.
3. Configurações e **APP_KEY/segredos** em canal **separado e protegido**.
4. Manifesto versionado: ponto lógico, esquema, versão de app, origem, itens e hashes SHA-256.

PostgreSQL e filesystem são distintos. Executar `pg_dump` e `tar` em instantes diferentes, **sem protocolo**, pode gerar cópia inconsistente. A solução deverá estabelecer janela de manutenção com gravações bloqueadas, snapshot coordenado ou objetos de versão imutável + watermark recuperável; decisão vinculada à [ADR 0002](../DECISOES/0002-consistencia-de-notas.md).

## PoC de manifesto (tarefa 01)

**Experimental, sem comando de backup ou restore.** A baseline documental da tarefa 00 foi integrada (#14); a atualização de segurança #15 é validada separadamente. O bloqueador operacional de backup/restore permanece. A classe pura `app/Services/Backup/BackupManifest.php` é uma prova reversível em memória, sem acesso ao PostgreSQL, filesystem, Redis, CLI ou dados reais. Não altera RF-13, RNF-07/RNF-10 nem aprova CX-RNF-09–11 ou D05/D06 (CIANITA-ERS-001 rev. 0.1, pp. 17–18 e 20).

Contrato de inventário **candidato**, não formato de backup publicado: `format_version=1`, `state=complete` (declaração de completude da lista, não prova de snapshot), `source_commit` SHA Git de 40 dígitos hexadecimais minúsculos, `postgres_major=17`, `entries` com `path`, `size` (bytes inteiros não negativos), `sha256` (64 hex minúsculos). Exige `database.dump` não vazio; permite inventário privado vazio. Arquivos sob `private/` podem incluir legados, revisões, temporários e objetos desconhecidos; não filtrar por extensão. Ordenação determinística; rejeita duplicatas, colisões arquivo/diretório, campos extras, caminho absoluto/relativo inseguro, barra invertida, controles e UTF-8 inválido. Comparar inventário declarado com observado de forma exata (caminhos, tamanho, hash). Erros não reproduzem nomes privados. O manifesto é sensível e não deve ir para logs. Um nome rejeitado deve bloquear a futura captura, nunca ser descartado silenciosamente.

Limites: somente metadados fornecidos pelo chamador; não calcula hash lendo bytes nem valida formato do dump, JSON bruto (inclusive chaves duplicadas), symlinks/hardlinks, imutabilidade, procedência, autenticidade, tamanho global ou estrutura do DB. Não aceitar manifesto como autorização de restore. O chamador futuro deve construir o inventário independentemente a partir de bytes capturados, usando staging privado, validação de caminhos/links sem TOCTOU, limites acordados, autenticação do manifesto por canal confiável e comparação antes de publicar. A PoC pressupõe Linux case-sensitive; regras de portabilidade e normalização ainda não aprovadas. Não existe promessa de compatibilidade de versões entre commits.

### Protocolo restante a projetar e testar (não implementado)

- Preferir captura offline supervisionada para o núcleo: impedir novos escritores HTTP, CLI (incluindo criação de usuário e reconciliador), worker, scheduler e acesso direto DB/FS durante janela exclusiva; drenar operações e verificar que não existem processos externos escrevendo. Só modo maintenance HTTP não serve. Escolha de lock/lease e fencing precisa de ADR e prova; não usar expiração silenciosa que permita escritores concorrentes.
- Inspecionar journal em modo somente leitura. O reconciliador atual verifica revisões preparadas e referências atuais, não todo legado/histórico. Não promover pendências ou limpar órfãos automaticamente; inventariar e preservar toda a árvore privada e metadados; verificar referências históricas e legadas. Captura consistente é condição distinta de hash correto.
- Capturar dump PostgreSQL e storage em staging exclusivo, validar inventário e dump, publicar atomicamente apenas após comprovar completude e durabilidade; manter configuração/APP_KEY/segredos em canal separado protegido. Falhas não apagam arquivos ou volumes originais. Captura incompleta permanece inelegível para restore.
- Restore somente em projeto Compose/volumes novos e vazios, sem tráfego e sem escritores, origem autenticada, limites e compatibilidade verificados; testar dump inválido, falha de espaço, interrupção, ACL/login e hashes antes de abrir serviço. Sem execução sobre instância ativa.
- RPO/RTO, retenção, destino externo, criptografia e limites ainda dependem do operador. O teste futuro deve medir ponto recuperado e tempo observado; nenhum objetivo é inferido nesta PoC.

Ver `tests/Unit/BackupManifestTest.php` e [estratégia de testes](../DESENVOLVIMENTO/TESTES_E_QUALIDADE.md). A issue #4 permanece aberta; a PoC não satisfaz o gate de backup anterior à migração legada da [ADR 0002](../DECISOES/0002-consistencia-de-notas.md).

## Fluxo futuro de backup

```mermaid
flowchart TD
 A[Iniciar tarefa autorizada] --> B[Verificar espaço e integridade]
 B --> C[Estabelecer ponto lógico consistente]
 C --> D[Capturar PostgreSQL e storage]
 D --> E[Manifesto + SHA-256]
 E --> F[Criptografar e copiar para destino externo]
 F --> G[Teste de restauração em ambiente separado]
 G --> H[Registrar resultado e alertar]
```

Segredos não pertencem a um ZIP exportável de cofre. Proteger chave de backup separadamente do artefato criptografado e ter cópia off-host.

## Fluxo futuro de restauração

1. Isolar o ambiente novo, sem sobrescrever o volume ativo.
2. Validar procedência, checksums, manifesto e compatibilidade.
3. Recuperar segredos por canal protegido.
4. Restaurar DB e storage **do mesmo snapshot lógico**.
5. Validar referências, hashes e permissões; não apagar órfãos automaticamente.
6. Testar login, isolamento, leitura, escrita e anexos (quando existirem).
7. Documentar ponto recuperado, tempos, divergências e aprovação operacional.

**Nunca ensaiar recuperação sobre a única cópia real existente.**

## RPO/RTO e retenção

Definir objetivos pelo operador **antes da release** e medir em ensaio de desastre. RPO é diferença entre falha e último ponto íntegro; RTO é tempo até recuperação do serviço. Não anunciar valores sem teste. Retenção, criptografia, limpeza segura, cópia externa e alertas serão configuráveis no desenho final.

Logs devem trazer horários, estado, bytes e hashes, nunca conteúdo de notas ou segredos. Ver [observabilidade](OBSERVABILIDADE.md), [operação](OPERACAO_E_INCIDENTES.md) e [requisitos](../ESCOPO_E_REQUISITOS.md).

**Ordem proposta de engenharia:** backup/restauração inicial do núcleo existente (inclusive Markdown legado, revisões e journal) antes de qualquer migração supervisionada; depois concluir durabilidade e estender inventário ao acervo futuro conforme [ERS candidata](../BASELINE_ERS_001.md). Nenhum restore foi comprovado nesta baseline.

## Tarefa 12 — inclusão futura do acervo no snapshot

[ADR 0007](../DECISOES/0007-originais-privados.md): inventariar originais imutáveis, quarentena, journal, estados de publicação, reservas e políticas de validação no mesmo ponto lógico de DB/volume; preservar temporários relevantes para recuperação supervisionada. Hash/tamanho e vínculo cofre/documento verificados em restore isolado; nunca tornar objeto PREPARED/blocked/quarantined visível por restauração. Derivados separados, não substituem originais; retenção D05 pendente. Nenhum objeto ou schema novo nesta PoC; manifesto atual e backup/restore operacional continuam pendentes (#4).

## Tarefa 17 — busca derivada
Índice experimental em pg_temp, sem backup próprio. Índice persistente futuro deve ser reconstruído a partir de fonte pareada restaurada, revisões verificadas e ACL vigente, não restaurado como autoridade ou servido durante reconstrução incompleta. Tratar derivados como dados privados; não registrar termos nem expor dumps. Ver [ADR 0009](../DECISOES/0009-busca-autorizada.md).

## Tarefa 18 — exportação não é backup
Manifesto portátil candidato contém apenas caminhos lógicos, bytes e metadados do corpus; não contém DB, histórico completo, ACL, chaves ou configuração. Roundtrip ZIP externo de fixture não é restore da instância e não fecha #4. Ver [ADR 0010](../DECISOES/0010-portabilidade-cofres.md).

## Tarefa 20 — ensaio do núcleo atual
[ADR 0012](../DECISOES/0012-backup-pareado-laboratorio.md): candidato v2 e ensaio CI de captura offline, restauração PG/FS/Redis novo, hashes do estado lógico, históricos/legados/opacos e ACL direta, corrupção e restore parcial, migration Laravel falha. Sem comando de produção, acervo/ACL futuro, criptografia, retenção ativa, cópia off-host, upgrade de build histórico ou host físico distinto. Tempos de laboratório não são RPO/RTO. Issue #4 continua aberta.

## Política de recuperação vigente (tarefa 00)

[ADR 0013](../DECISOES/0013-baseline-e-politica-alpha.md) exige backup pareado e restore independente em segundo ambiente descartável antes da alpha, com prova de independência; dois projetos no mesmo runner não bastam. Preservar notas, originais, revisões e autoria; sem expurgo automático primário. Engenharia mede recuperação e propõe limites/retenção, operador define RPO/RTO reais e valida destino físico após publicação. Sem rotina operacional homologada ou autorização de migração destrutiva.
