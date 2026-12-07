# Relatório de homologação integrada — tarefa 21

**Resultado da avaliação:** BLOQUEADA. Alpha experimental; `1.0.0-alpha.1` é apenas meta não aprovada. Referência de auditoria [develop c41a6e2](https://github.com/caiotomaza/cianita/commit/c41a6e2f91c474581c884982887b13442016f35d), 28/11/2026 UTC. CIANITA-ERS-001 rev. 0.1, 21 páginas, SHA-256 `cfb44f1e436647e4c4cb5924620526ff8c6f2af94e2ddceab8cdaeb4b26bd2f7` conferido no PDF; requisitos canônicos preservados. [Matriz detalhada de 97 IDs](../MATRIZ_HOMOLOGACAO_ERS.md). Sem aprovação de D01–D08, sem alteração de licença, escopo ou prioridade. Main default no SHA `2f8b85127f9dbb9cc809b9021146658f5643f544`; develop não protegida na consulta. Nenhuma publicação, implantação, tag ou promoção autorizada.

## Histórico de execução consultado

Cada linha aponta para merge real e execução pós-merge correspondente; não equivale a entrega integral. A baseline candidata #14 teve falha na auditoria PHP, corrigida por #20 (sem apagar evidência original). O pós-merge #36 falhou na primeira tentativa por inicialização Chrome; rerun no mesmo SHA passou. Não atribuir causa raiz ao runner sem prova.

| Tarefa | PR integrada | CI pós-merge |
| --- | --- | --- |
| 00 | [#14](https://github.com/caiotomaza/cianita/pull/14) | [46160937645](https://github.com/caiotomaza/cianita/actions/runs/46160937645) — FALHOU; auditoria Composer |
| Segurança transversal | [#20](https://github.com/caiotomaza/cianita/pull/20) | [46161448606](https://github.com/caiotomaza/cianita/actions/runs/46161448606) — APROVADO |
| 01 | [#16](https://github.com/caiotomaza/cianita/pull/16) | [46161567179](https://github.com/caiotomaza/cianita/actions/runs/46161567179) — APROVADO |
| 02 | [#17](https://github.com/caiotomaza/cianita/pull/17) | [46161691841](https://github.com/caiotomaza/cianita/actions/runs/46161691841) — APROVADO |
| 03 | [#18](https://github.com/caiotomaza/cianita/pull/18) | [46161727346](https://github.com/caiotomaza/cianita/actions/runs/46161727346) — APROVADO |
| 04 | [#19](https://github.com/caiotomaza/cianita/pull/19) | [46161761440](https://github.com/caiotomaza/cianita/actions/runs/46161761440) — APROVADO |
| 05 | [#21](https://github.com/caiotomaza/cianita/pull/21) | [46162808065](https://github.com/caiotomaza/cianita/actions/runs/46162808065) — APROVADO |
| 06 | [#22](https://github.com/caiotomaza/cianita/pull/22) | [46164046374](https://github.com/caiotomaza/cianita/actions/runs/46164046374) — APROVADO |
| 07 | [#23](https://github.com/caiotomaza/cianita/pull/23) | [46164847546](https://github.com/caiotomaza/cianita/actions/runs/46164847546) — APROVADO |
| 08 | [#24](https://github.com/caiotomaza/cianita/pull/24) | [46166734710](https://github.com/caiotomaza/cianita/actions/runs/46166734710) — APROVADO |
| 09 | [#25](https://github.com/caiotomaza/cianita/pull/25) | [46169266140](https://github.com/caiotomaza/cianita/actions/runs/46169266140) — APROVADO |
| 10 | [#26](https://github.com/caiotomaza/cianita/pull/26) | [46171954291](https://github.com/caiotomaza/cianita/actions/runs/46171954291) — APROVADO |
| 11 | [#27](https://github.com/caiotomaza/cianita/pull/27) | [46173479915](https://github.com/caiotomaza/cianita/actions/runs/46173479915) — APROVADO |
| 12 | [#28](https://github.com/caiotomaza/cianita/pull/28) | [46174840305](https://github.com/caiotomaza/cianita/actions/runs/46174840305) — APROVADO |
| 13 | [#29](https://github.com/caiotomaza/cianita/pull/29) | [46175917106](https://github.com/caiotomaza/cianita/actions/runs/46175917106) — APROVADO |
| 14 | [#30](https://github.com/caiotomaza/cianita/pull/30) | [46176473790](https://github.com/caiotomaza/cianita/actions/runs/46176473790) — APROVADO |
| 15 | [#31](https://github.com/caiotomaza/cianita/pull/31) | [46177591100](https://github.com/caiotomaza/cianita/actions/runs/46177591100) — APROVADO |
| 16 | [#32](https://github.com/caiotomaza/cianita/pull/32) | [46179008788](https://github.com/caiotomaza/cianita/actions/runs/46179008788) — APROVADO |
| 17 | [#33](https://github.com/caiotomaza/cianita/pull/33) | [46180510503](https://github.com/caiotomaza/cianita/actions/runs/46180510503) — APROVADO |
| 18 | [#34](https://github.com/caiotomaza/cianita/pull/34) | [46182105435](https://github.com/caiotomaza/cianita/actions/runs/46182105435) — APROVADO |
| 19 | [#35](https://github.com/caiotomaza/cianita/pull/35) | [46184111258](https://github.com/caiotomaza/cianita/actions/runs/46184111258) — APROVADO |
| 20 | [#36](https://github.com/caiotomaza/cianita/pull/36) | [46185359373](https://github.com/caiotomaza/cianita/actions/runs/46185359373) — APROVADO tentativa 2 |

Baseline atual: CI #36 tentativa 2 com oito jobs aprovados, 515 testes PHP/1543 assertions, 44 testes frontend, integração ZIP 3/94. Captura 4,540 s, restore/smoke 24,949 s, ensaio 58,317 s em corpus sintético; não são objetivos RPO/RTO. Os merges 00–20 existem; os requisitos não foram integralmente implementados. As cinco migrations atuais não persistem espaços, grupos, pastas, grants, originais, previews, índice, MFA ou auditoria. Rotas ativas: login/logout, listar/criar cofre, listar/criar/ler/editar/arquivar/restaurar notas; /up; CLI criação de usuário, reconciliação e readiness. Componentes Experimental e BackupRecoveryCandidate não são endpoints de produção. Sem inventar cobertura operacional a partir de classes isoladas.

## Cobertura e lacunas

- T01/T02: isolamento, papéis, revogação direta e FTS temporária verificados; grupos/pastas e jobs/Range/preview/exportação ausentes. Esta tarefa amplia restore HTTP com UUID cruzado, editor→viewer→revogado na mesma sessão, checagem dos bytes pela leitura do proprietário. Alterações de vínculos são fixtures SQL em laboratório, não API de gestão.
- T03/T04: conflitos HTTP 409, preservação de revisão, SIGKILL e /dev/full isolado; rascunho integrado, migração legada, saturação real do volume, queda elétrica e durabilidade de NAS não demonstrados.
- T05/T06: ensaios sintéticos de Markdown, PDF.js, OOXML/DOCX/XLSX, sandbox, ZIP e roundtrip PHP/Python; não há acervo, scanner, autorização de leitores, importação/exportação operacional ou corpus representativo completo.
- T07: restore do núcleo em volumes novos no mesmo runner, falha de dump/arquivo, rollback de restore e migration sintética; host externo, criptografia, política de backup independente, RPO/RTO e upgrade entre builds reais pendentes.
- T08: navegador com temas, foco/teclado, contraste amostral e viewport móvel; leitores não integrados, auditoria ampla e zoom pendentes.
- T09: Compose, migrations, smoke, readiness, TLS direto com CA local e app sem egress no ensaio de operação; offline integral, proxy confiável de produção, NAS/arm64 e scanner de imagens pendentes. Job PostgreSQL passa a fixar o mesmo digest 17-alpine do Compose; não muda versão principal. Não confundir locks com prova de build bit a bit.

## Medição e evidência

Novo ensaio `tests/probes/homologation_probe.py` roda somente GitHub Actions descartável após smoke/operation_probe. Registra arquitetura/kernel/CPUs/RAM do runner, 20 GET /up sequenciais (mediana/máximo), amostra Docker CPU/RAM, espaço livre do storage, contagens de notas/revisões, tamanho da fila padrão configurada e jobs falhos. Não registra nomes de notas, payloads, hashes privados, credenciais ou chaves. Medição de /up não mede latência autenticada de leitura, fila sob carga ou SLO. Corpus é a fixture sintética dos smokes existentes, não amostra representativa. Sem meta inventada; medições observadas e SHA/run ficam nos logs CI. Host externo e hardware alvo NÃO EXECUTADOS; NAS/arm64 NÃO EXECUTADOS; upgrade de versão histórica NÃO EXECUTADO; TLS por proxy NÃO EXECUTADO; offline de todo o produto NÃO EXECUTADO. Sem autorização de host e sem D06, não extrapolar resultados. Não instalar em dados reais.

## Checklist do gate final

- [x] RF/RNF e CX, T01–T09, D01–D08 inventariados, prioridades preservadas.
- [x] Histórico de merges e CI de referência auditado.
- [ ] P0 integridade física, migração legada, snapshot/restore operacional (#3/#4).
- [ ] P0/P1 ACL e gestão de membros (#6), originais e interoperabilidade (#5).
- [ ] D01–D08 conciliadas formalmente; AGPL-3.0-only preservada.
- [ ] Host limpo independente, NAS/arquitetura suportada, proxy seguro, offline integral, upgrade/restore real, RPO/RTO.
- [ ] Revisão humana de segurança, licenças/SBOM e imagens; proteção de branches #9.
- [ ] Candidata alpha executável aprovada e release separada.

Verificador documental em tests/Support/HomologationMatrix.php com PHPUnit: confere IDs/prioridades nas fontes, rejeita duplicação, omissão, evidência vazia, rebaixamento e promoção indevida. O CI verde desse teste comprova consistência do registro **bloqueado**, não autorização. Para mudar o resultado, revisar matriz, verificador, escopo e gates com decisão formal em PR; não eliminar os testes para obter verde. O relatório registra avaliação da referência auditada; CI da PR e pós-merge são evidências suplementares vinculadas ao SHA na PR.

## Próximos trabalhos (ordem crítica, sem duplicar issues)

1. Resolver #4 no núcleo (backup externo autenticado e restore em host distinto; D05/D06) para permitir migração legada supervisionada; #3 durabilidade e falhas reais.
2. Conciliar D01/D02 e completar #6 em persistência e transações; testes de revogação abrangentes. Só então ativar árvore/acervo e seus leitores com D03/D04/D05.
3. Completar #5, busca e hardening operacional, MFA, auditoria/recuperação; medir hardware e corpus com operador. #7 continua P2; #9 governança aberta.
4. Reexecutar T01–T09 no escopo aceito, registrar aceite humano, RPO/RTO e evidências no host alvo. Não fechar issues com PoCs nem promover main.

Rollback desta tarefa: PR de reversão da matriz/verificador/ensaios e configuração CI, sem alteração de schema, runtime, volumes ou dependências. Git revert não recupera dados do produto. [DoD](DEFINICAO_DE_PRONTO.md), [runbook](../RUNBOOK.md), [backup](../INFRAESTRUTURA/BACKUP_E_RESTAURACAO.md).

## Conciliação posterior — tarefa 00

Relatório acima preserva evidência histórica da tarefa 21, não gate vigente conflitante. [ADR 0013](../DECISOES/0013-baseline-e-politica-alpha.md) e [DoD](DEFINICAO_DE_PRONTO.md) separam laboratório (24, P0/P1 aplicáveis, RP-01–06, T01–T09 e restore independente) de homologação física (27 em diante) e gate estável. D01/D02/D07/D08 direção decidida; D03–D06 parciais. Nenhuma evidência promovida; BLOQUEADA. Host físico, RPO/RTO e energia NÃO EXECUTADOS; ensaios controlados equivalentes obrigatórios.
