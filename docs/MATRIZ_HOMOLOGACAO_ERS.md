# Matriz de homologação integrada — tarefa 21

**Referência auditada:** `c41a6e2f91c474581c884982887b13442016f35d` (develop), 28/11/2026 UTC. **Resultado: BLOQUEADA.** Candidata `1.0.0-alpha.1` é meta, não versão publicada ou aprovada. Fontes: [requisitos canônicos](ESCOPO_E_REQUISITOS.md), [baseline ERS 0.1](BASELINE_ERS_001.md), [relatório de homologação](DESENVOLVIMENTO/HOMOLOGACAO_ALPHA.md). Todos os CX e D01–D08 continuam propostos; as prioridades da ERS não substituem as canônicas. VERIFICADO-LAB significa comportamento delimitado por ensaio, não aprovação formal, nem validação NAS. PARCIAL inclui código ativo incompleto; POC indica regra/ensaio sem fluxo operacional completo; PENDENTE sem implementação suficiente; DIFERIDO apenas P2/P3; PROPOSTA para decisões. Nenhum resultado de laboratório autoriza release.

| ID | Prioridade | Estado | Evidência delimitada | Lacuna / condição |
| --- | --- | --- | --- | --- |
| RF-01 | P1 | VERIFICADO-LAB | #19/#35; login, CSRF, throttle, logout e replay HTTP | Validação de ambiente alvo |
| RF-02 | P1 | VERIFICADO-LAB | CLI provisiona conta, sem autorregistro; smoke #12/#36 | Administração web não faz parte do RF vigente |
| RF-03 | P1 | VERIFICADO-LAB | VaultController, VaultAndNoteTest e smoke | Sem espaços de grupo |
| RF-04 | P0 | PARCIAL | #23/#24; Policies e papéis diretos, revogação HTTP | ACL granular, gestão e concorrência #6 |
| RF-05 | P0 | PARCIAL | #13/#18; journal, 409, SIGKILL e arquivos imutáveis | Migração legada, fsync e commit incerto #3 |
| RF-06 | P1 | PARCIAL | #13; archive/restore backend | Restauração na interface |
| RF-07 | P1 | PARCIAL | #21/#24; convites PoC e listagem de acesso direto | Gestão, revogação e auditoria #6 |
| RF-08 | P1 | PARCIAL | #25/#26; texto simples/abas e PoC preview | Preview ativo, atalhos e auditoria acessibilidade |
| RF-09 | P1 | POC | #22/#27; árvore, metadados e referências candidatas | Persistência e operações reais |
| RF-10 | P1 | POC | #28–32; triagem, Range, sandbox e leitores isolados | Upload/download e cotas operacionais |
| RF-11 | P1 | POC | #34; ZIP real/manifesto e roundtrip externo sintético | Importação/exportação na instância #5 |
| RF-12 | P2 | DIFERIDO | #33; FTS PostgreSQL temporária autorizada | Busca operacional; promoção P1 D08 não aprovada |
| RF-13 | P0 | PARCIAL | #36; dump/FS e restore em volumes novos | Host limpo independente, retenção, RPO/RTO #4 |
| RF-14 | P2 | DIFERIDO | ADR 0003, sem API externa | Tokens e escopos #7 |
| RF-15 | P2 | DIFERIDO | ADR 0003, sem webhooks | HMAC, idempotência e n8n #7 |
| RF-16 | P1 | PARCIAL | #35; readiness e sinais candidatos | Auditoria, filas, alertas e backup periódico |
| RF-17 | P1 | POC | #35; TOTP/recuperação em memória | Fluxo HTTP, persistência, revogação |
| RF-18 | P3 | DIFERIDO | #25; temas básicos, tarefa 23 grafo candidato | Grafo operacional/offline; D08 não aprovada |
| RNF-01 | P0 | PARCIAL | #19/#23/#33/#36; testes negativos de cofre | Jobs, ACL de pastas, downloads e busca ativa #6 |
| RNF-02 | P0 | PARCIAL | #35; projeção candidata sem payload | Redação de todas as camadas e auditoria |
| RNF-03 | P0 | PARCIAL | #13/#18; 409, SIGKILL e publicação Linux isolada | Crash físico, disco cheio e legado #3 |
| RNF-04 | P0 | PARCIAL | #11/#20; locks, digests e auditorias; pin PG nesta tarefa | Build não provado bit a bit, SBOM/scan imagens |
| RNF-05 | P1 | VERIFICADO-LAB | #35/#36; Compose, portas privadas e smoke | NAS/arm64 e ambiente externo não executados |
| RNF-06 | P1 | POC | #34; roundtrip ZIP independente | Exportação real fora da aplicação #5 |
| RNF-07 | P0 | PARCIAL | #36; restore pareado no mesmo runner | Host distinto, RPO/RTO e backup externo #4 |
| RNF-08 | P0 | PARCIAL | #35; CSP, CSRF, cookies, TLS direto e origem | Proxy HTTPS remoto, MFA e demais superfícies |
| RNF-09 | P1 | PARCIAL | #25; navegador, teclado, 320/390px, contraste amostral | Auditoria ampla de acessibilidade e leitores |
| RNF-10 | P0 | PARCIAL | #36; rollback migration sintética real | Upgrade entre builds e recuperação host #3/#4 |
| RNF-11 | P1 | PARCIAL | LICENSE, composer e THIRD_PARTY preservados | Inventário transitivo e SBOM final |
| RNF-12 | P0 | VERIFICADO-LAB | #35; no-store e testes HTTP no núcleo | Revalidar novos endpoints antes da ativação |
| CX-RF-01 | P1 | PENDENTE | CLI/cofres atuais #19; sem entidade espaço | D01; espaço pessoal único |
| CX-RF-02 | P1 | POC | #21; governança de grupo pura | D01; transação grupo/espaço |
| CX-RF-03 | P1 | POC | #22; LogicalTree e ciclos/colisões | Árvore persistente e mutações |
| CX-RF-04 | P1 | PARCIAL | #19; CreateUserCommand e sessão | D01; gestão/desativação e recuperação |
| CX-RF-05 | P0 | VERIFICADO-LAB | #19/#35; smoke HTTP, fixação, CSRF, throttle e logout | Escopo ainda proposto; host alvo |
| CX-RF-06 | P1 | POC | #35; SecondFactorCandidate | Recuperação senha/MFA operacional e concorrência |
| CX-RF-07 | P1 | POC | #21; convites e ciclo de vida em memória | D01; convite real, grupo privado |
| CX-RF-08 | P0 | POC | #21; último titular e transferência candidata | D01; persistência e auditoria |
| CX-RF-09 | P0 | POC | #21/#23; snapshots de conta inativa | Desativação persistente e preservação autoria |
| CX-RF-10 | P0 | PARCIAL | #23/#24; cofre privado e papéis diretos | D02; ACL por pasta/grupo |
| CX-RF-11 | P0 | PARCIAL | #23; AclCandidate e Policy atual | Delegação real e trilha |
| CX-RF-12 | P0 | POC | #23; herança, escopo, negar padrão | D02; persistência, concorrência |
| CX-RF-13 | P0 | PARCIAL | #19/#23/#33/#36; revogação direta e FTS temporária | Jobs, tokens, previews, exportação e cache |
| CX-RF-14 | P0 | POC | #22/#23/#27; árvore/audiência/prévia | Movimento transacional real |
| CX-RF-15 | P1 | PARCIAL | #24; interface do próprio acesso | Gestão dos grants, auditoria |
| CX-RF-16 | P1 | PARCIAL | #25; interface existente em PT-BR | Administração/leitores/erros futuros |
| CX-RF-17 | P1 | VERIFICADO-LAB | #25; três temas, contraste selecionado e preferência por conta | D08; auditoria completa |
| CX-RF-18 | P1 | PARCIAL | #25; abas, filtro de títulos, mobile e teclado | Árvore/breadcrumb/busca autorizada |
| CX-RF-19 | P1 | PARCIAL | #13/#26; fonte exata e preview candidato | Preview ativo e restauração UI |
| CX-RF-20 | P0 | PARCIAL | #13/#26; versão 409 e estado de conflito candidato | Recuperação durável de rascunho e legado |
| CX-RF-21 | P1 | POC | #26/#27; Markdown GFM e frontmatter limitado | Integração editor e corpus |
| CX-RF-22 | P1 | POC | #27; aliases, backlinks e grafo candidato | Resolução persistente autorizada |
| CX-RF-23 | P1 | POC | #27; tags/propriedades/invalidação | Índice real e prévia de mudanças |
| CX-RF-24 | P2 | DIFERIDO | #27 e tarefa 23; grafo, outline e favoritos candidatos com interface de laboratório | P2, D08 e ACL granular não aprovadas; persistência e UI ativa pendentes |
| CX-RF-25 | P1 | POC | #28; OriginalPublicationCandidate e Range | Acervo persistente, download/hash |
| CX-RF-26 | P1 | POC | #30–32; leitores PDF/DOCX/XLSX em laboratório | Integração autorizada e acessibilidade |
| CX-RF-27 | P1 | POC | #29; PreviewJobCandidate e staging | Worker/idempotência e estado real |
| CX-RF-28 | P0 | POC | #28/#31/#32; MIME/OOXML/limites candidatos | Scanner, upload, cotas e ZIP hostil completo |
| CX-RF-29 | P0 | POC | #28/#29; quarentena candidata | Política/scanner e falha real |
| CX-RF-30 | P0 | POC | #29/#31/#32; sandboxes descartáveis | Conversor operacional, timeout/recursos |
| CX-RF-31 | P0 | POC | #28–32; checagens de escopo/versão/hash | ACL/Range/revogação real |
| CX-RF-32 | P1 | POC | #30–32; rejeições e estados candidatos | Erros HTTP/UI PT-BR e política |
| CX-RF-33 | P1 | POC | #33; FTS temporária e revogação em PG | Busca real e modelo integral; D08 |
| CX-RF-34 | P2 | DIFERIDO | #33 e tarefa 22; projeção de texto e FTS temporária em ensaios separados | P2; acervo, fila, ACL granular e extração documental operacional |
| CX-RF-35 | P1 | POC | #34; ZIP real, limites e colisões | Importação/pasta e preview real #5 |
| CX-RF-36 | P1 | POC | #34; roundtrip ZIP externo | Roundtrip em instância e originais #5 |
| CX-RF-37 | P0 | POC | #34; ticket e revogação candidatos | Download HTTP e concorrência #5 |
| CX-RNF-01 | P0 | PARCIAL | #23/#33/#36; isolamento e ACL direta | Grupo/pasta, busca, jobs e originais ativos |
| CX-RNF-02 | P0 | PARCIAL | #35; TLS direto, cookies, CSP e no-store | Proxy real e acesso remoto bloqueado |
| CX-RNF-03 | P0 | PARCIAL | #35; eventos allowlist candidatos | Logs integrados/retention e revisão de todas as camadas |
| CX-RNF-04 | P0 | PARCIAL | #11/#20/#35; locks e digests | SBOM, varredura e licenças completas |
| CX-RNF-05 | P1 | PARCIAL | #25; foco, teclado, mobile e contraste amostral | Auditoria WCAG, leitores e zoom |
| CX-RNF-06 | P1 | PARCIAL | #35; login/assets em rede interna isolada | Jornadas integrais offline e leitores |
| CX-RNF-07 | P1 | PARCIAL | #18/#28; /dev/full isolado e capacidade candidata | Saturação real de volume/cotas |
| CX-RNF-08 | P1 | PARCIAL | #36; tempos de fixture; amostra de recursos nesta tarefa | Carga representativa e metas do operador |
| CX-RNF-09 | P0 | PARCIAL | #36; captura pareada e manifesto v2 | Destino off-host e criptografia |
| CX-RNF-10 | P0 | PARCIAL | #36; restore de núcleo em projetos novos | Host independente e acervo ampliado |
| CX-RNF-11 | P0 | PARCIAL | #36; migration sintética e rollback PG | Upgrade real entre builds |
| CX-RNF-12 | P1 | PARCIAL | #35; readiness e classificação de sinais | Métricas contínuas, alertas, backup e filas |
| CX-RNF-13 | P1 | POC | #35; evento e acesso restrito candidatos | Auditoria persistente e retenção |
| T01 | — | PARCIAL | VaultAndNoteTest, NoteConsistencyTest, ACL/FTS candidatos #23/#33 | Pasta/grupo, busca e arquivos ativos |
| T02 | — | PARCIAL | Revogação direta HTTP, FTS temporária, ticket candidato #19/#33/#34/#36 | Revogação concorrente preview/export/job |
| T03 | — | PARCIAL | 409 no HTTP e draft-candidate.test.mjs #26 | Rascunho recuperável na interface integrada |
| T04 | — | PARCIAL | SIGKILL PG, /dev/full isolado e hashes #13/#18 | Disco cheio real, queda física, legado |
| T05 | — | PARCIAL | Triagem, ZIP/OOXML, sandbox e leitores sintéticos #28–34 | Upload real, scanner, corpus hostil integral |
| T06 | — | PARCIAL | ZIP PHP/Python roundtrip #34 | Instância limpa com pastas/links/originais |
| T07 | — | PARCIAL | Restore pareado PG/FS/ACL e rollback #36 | Host físico distinto, acervo, RPO/RTO |
| T08 | — | PARCIAL | Navegador real e PDF/DOCX/XLSX separados #25/#30–32 | Leitores integrados, acessibilidade ampla |
| T09 | — | PARCIAL | Locks, Compose, readiness, TLS direto e rede isolada #35/#36 | Runtime integral offline, proxy, host alvo e auditoria |
| D01 | — | PROPOSTA | ADR 0004, PoC grupos #21 | Aprovar modelo e migração |
| D02 | — | PROPOSTA | ADRs 0005/0006; PoC ACL #23 | Aprovar herança, delegação e revogação |
| D03 | — | PROPOSTA | ADR 0008; leitores isolados #30–32 | Aprovar fidelidade, licenças, sandbox |
| D04 | — | PROPOSTA | ADR 0007/0008; limites candidatos | Medir e aprovar capacidade no host |
| D05 | — | PROPOSTA | ADRs 0011/0012; sem expurgo automático | Aprovar retenção, descarte e auditoria |
| D06 | — | PROPOSTA | ADRs 0011/0012; TLS/restore no runner | Operador define RPO/RTO, NAS e backup externo |
| D07 | — | PROPOSTA | AGPL-3.0-only preservada, sem relicença | Nenhuma mudança aprovada; preservar licença atual |
| D08 | — | PROPOSTA | RF-12 P2 e RF-18 P3 preservados; PoCs/temas | Aprovar mudança de prioridade e escopo |

Revisão obrigatória a cada mudança de escopo ou estado. Alterar evidências com SHA/run e aprovação quando aplicável; não apagar IDs ou reduzir prioridade para obter verde. As referências #NN são PRs/ issues identificadas no relatório; o verificador testa a integridade da matriz, não valida a execução do produto nem aprova decisões.
