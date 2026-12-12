# Changelog — Cianita

Registro de mudanças integradas em português brasileiro. A seção [Não lançado] não representa release nem homologação. Novas entregas devem atualizar esta seção no mesmo conjunto lógico de código, testes e documentação. Quando houver incompatibilidade ou migração, descrever seu impacto e recuperação; não atribuir versão ou data de release sem promoção autorizada.

## [Não lançado]

### Adicionado
- Incremento da tarefa 09: consulta restrita de origens de compartilhamento por cofre/pasta, com tela e testes; mutações HTTP e auditoria persistente ainda pendentes.
- Sincroniza rastreabilidade RF/RNF/CX, roadmap, matriz de homologação e evidências da ACL granular.
- Documenta modelo ACL, contratos, matriz de acesso, guia, ameaças e recuperação core-v7.
- Destino de criação por pasta autorizada no workspace, entrada virtual e regressão E2E de subárvore e revogação; upgrade preserva vínculo direto sem duplicar grants. HTTP distingue alvo legível sem escrita de alvo invisível.
- Registra core-v7/contrato 8 com fingerprints de DDL medidos; teste de revogação em duas conexões PostgreSQL e verificação de concessão restaurada por HTTP.
- Testes de isolamento de subárvore, grupo, delegação sem união de poderes e revoke/regrant entre preparo/publicação. Movimento de nota compara capacidades efetivas de conteúdo na origem e destino.
- Delegação limitada a uma única origem explícita, revogação em cadeia e contrato de recuperação v8 com grants, principais, emissores e vínculos de escopo; registro de schema pendente da medição real.
- Tarefa 08: concessões persistentes de usuário/grupo/cofre/pasta, capacidades aditivas, filtragem de notas e caminhos compartilhados, revogação serializada e reautorização do journal; bloqueia movimentos de audiência ainda não comprovada.
- Primeira etapa da tarefa 08: centraliza a autorização persistida de titular e vínculos diretos em AccessResolver, revalida titularidade/geração em Policies, listagem e journal, serializa leituras de notas com a revogação e cobre papéis inválidos/estado obsoleto. Sem ativar ACL de grupo/pasta antes do contrato completo.
- Ensaio de upgrade core-v5 → core-v6 com notas legadas ativa/arquivada, comparação integral dos metadados anteriores e SHA-256 de Markdown sintético.
- Sincroniza requisitos, roteiro, modelo de autorização, guia e continuidade da tarefa 07; registra 06 integrada.
- Registra core-v6/contrato 7 com DDL medido em PostgreSQL 17; documenta árvore, API, segurança, backup, operação, riscos e limites.
- Renomeação versionada de cofre pelo titular; regressão standalone do contrato de árvore e seleção explícita do cofre no E2E.
- Testes de normalização, colisão, ciclo, autorização cruzada, versionamento, hash Markdown, arquivamento e concorrência PostgreSQL, além de jornada em navegador.
- Contrato de backup v7 para pastas e vínculos de notas, validação de nomes/ciclos/arquivamento e fixture de árvore restaurada; fingerprint novo pendente de medição.
- API e telas de organização por cofre, prévia de rename/move com confirmação e versão, pastas acessíveis somente pela ACL direta atual e mutações restritas ao titular.
- Tarefa 07: árvore lógica persistente com FKs por cofre, raiz implícita, NFC/case fold, versões, proteção contra ciclos e arquivamento sem cascata; movimentação de notas apenas em metadados e aviso de links, sem tocar Markdown.
- Corrige carregamento do contrato de grupos no bridge PHP independente do ensaio de backup; regressão em subprocesso sem autoload do Composer.
- Corrige seletor E2E de grupo para funcionar com URLs absolutas geradas por route() do Laravel, mantendo o aceite e a leitura autorizada no navegador.
- Rastreabilidade de requisitos, roadmap e matriz de grupos (06); registra integração de identidade (05) e limites de ACL.
- Documentação técnica de grupos, modelo, fronteira de autorização, operação, UX, riscos e evidências de teste.
- Registro core-v5/contrato 6 com fingerprints medidos no PostgreSQL 17 (CI 48872809225) e seleção de convite de teste por destinatário/estado.
- Testes de convites terminais, isolamento, revogação, sucessão concorrente em duas conexões PostgreSQL, constraints, contrato de recuperação e jornada de grupo em navegador.
- Contrato de recuperação de grupos e espaços coletivos (v6), ensaio de ACL direta após restore, proteção da transição expirada e FKs de auditoria por escopo; registro de fingerprint dependente de medição PostgreSQL.
- Tarefa 06 — grupos, convites individuais, espaço coletivo, gestão de papéis, sucessão e auditoria persistida; associação explícita de cofres sem concessão implícita de acesso (validação pendente).
- Ensaios de recuperação interrompem o intercâmbio quando o produtor do artefato termina sem sucesso na mesma tentativa de CI; mantém verificação de digest, independência e timeout para indisponibilidade da API.
- Correção de validação da tarefa 05: teardown de fixtures PostgreSQL respeita a FK restritiva de espaço pessoal; diagnóstico de captura/restore distingue inicialização, migração, lock e bootstrap; consultas de manifesto Docker têm três tentativas limitadas, sem dispensar falha final.
- Tarefa 05 — identidade: contas ativas/inativas, administrador explícito via CLI, espaço pessoal único, gestão web isolada, recuperação local e revogação de sessões/journal; transferência de titularidade restrita e backup core-v4/contrato 5 (validação integral pendente).
- Tarefa 04 — migração supervisionada de notas legadas: CLI offline `plan-legacy` e `apply-legacy` com snapshot HMAC, comprovante de restore independente, plan-id e checkpoint autenticado publicados sem substituição, guard exclusivo e marcador persistente. DDL aditivo e operação `baseline` sem incrementar versão ou inventar autoria, objetos determinísticos duráveis, transação de lote PostgreSQL, revalidação de escopo/epoch/metadados/hashes e retomada; preserva título, UUID, cofre, timestamps, arquivamento e originais. Reconciliação verifica baseline e original; core-v3/contrato v4 com fingerprints medidos na CI 48855128907. Testes de classificação, rollback, concorrência, revogação, ENOSPC e fluxo backup/restore/migração/edição/restore em três runners descartáveis; aceite condicionado aos 11 jobs do SHA da PR #51. #3/#4 permanecem para gates remanescentes, sem homologação física, release ou deploy.

- Tarefa 03 — journal operacional: gravação exclusiva com fsync e hash, autoria e epoch de autorização, revalidação serializada com grants PostgreSQL, constraints de escopo/versão, idempotência por UUID, reconciliação de legado/histórico, redação de falhas SQL e aborto supervisionado não destrutivo. Migration incremental, contrato interno de recuperação v3 e registro core-v2 com fingerprints medidos de schema migrado/restaurado; restore independente e fault injection exigidos no SHA, harness SIGKILL com exit code e marcador de conclusão. Refs #3/#4/#6; sem migrar legado, alterar licença ou homologar durabilidade física (ADR 0017).

- Tarefa 02: rotina manual de laboratório `scripts/backup.py capture/verify/restore`, exclusividade de processos Compose por flock, manifesto v3 autenticado com inventário de arquivos/diretórios e vínculo à APP_KEY, registro explícito do esquema PostgreSQL, staging protegido e separado da área Docker, dupla leitura da árvore, publicação sem substituição e marcador persistente de restore incompleto. Reutiliza o contrato de núcleo v2; não altera schema ou licença. CI acrescenta ensaios operacionais em runners distintos com transferência CMS AES-GCM somente de fixtures sintéticas. Evidências dependem da CI do SHA correspondente; #4 permanece aberto para os gates restantes (ADR 0016).

- Fundação do Design System próprio: tokens semânticos, controles compartilhados, painéis recolhíveis e ajustes de largura, temas do núcleo, status de edição e testes de contraste/responsividade, ativação por teclado e toque emulado com capturas sintéticas; sem ativar funções futuras ou afirmar homologação (00A).

- Tarefa 00 operacional: concilia D01–D08, RF-12 P1 para busca básica, temas P1 por CX-RF-17/RP-03, 97 IDs e gates RP/MOB; separa alpha controlada de homologação física/estável e formaliza exceção de tag develop sem publicação. Preserva AGPL-3.0-only, bloqueios e #9 (ADR 0013).

- Tarefa 24 (F3/F4/P2): PoC desativada de escopos e validade de tokens, interseção com ACL atual, assinatura HMAC, classificação de duplicatas, destino HTTPS restrito e backoff. Sem rotas, credenciais reais, migrations, envio ou integração n8n. Refs [#7](https://github.com/caiotomaza/cianita/issues/7).

- Tarefa 23 (F4/P2, CX-RF-24): PoC reversível de grafo por relações visíveis, outline Markdown por AST e favoritos por conta/cofre, com limites, invalidação por revogação observada e interface de laboratório por teclado. Sem dependências, schema, rotas, persistência ou ativação; RF-18 P3 e gate alpha preservados. Refs [#3](https://github.com/caiotomaza/cianita/issues/3), [#4](https://github.com/caiotomaza/cianita/issues/4) e [#6](https://github.com/caiotomaza/cianita/issues/6).

- Tarefa 22 (F4/P2, CX-RF-34): PoC reversível de projeção textual PDF/DOCX/XLSX, FTS PostgreSQL temporária com autorização atual, rebuild por escopo e ensaio Redis de reservas concorrentes; sem OCR, caches de fórmulas, busca/worker ativos, migrations ou alteração de dependências. Gate alpha continua bloqueado; escopo e limites dependem de aprovação. Refs [#3](https://github.com/caiotomaza/cianita/issues/3), [#4](https://github.com/caiotomaza/cianita/issues/4) e [#6](https://github.com/caiotomaza/cianita/issues/6).

- Tarefa 21 — matriz de homologação de 97 IDs e verificador documental PHPUnit, relatório de evidências/bloqueadores, amostra observacional de recursos/latência e regressão HTTP de papéis após restore. Gate `1.0.0-alpha.1` permanece bloqueado; sem tag, release, deploy ou mudança de escopo. Alinha a imagem PostgreSQL do job de integridade ao digest já usado no Compose, sem atualização de versão principal. Refs [#3](https://github.com/caiotomaza/cianita/issues/3), [#4](https://github.com/caiotomaza/cianita/issues/4), [#5](https://github.com/caiotomaza/cianita/issues/5), [#6](https://github.com/caiotomaza/cianita/issues/6) e [#9](https://github.com/caiotomaza/cianita/issues/9).

- Backup e recuperação (tarefa 20, refs [#4](https://github.com/caiotomaza/cianita/issues/4)): contrato candidato de inventário v2 e ensaio CI de captura offline PostgreSQL/Markdown, restore em volumes novos, validação de ACL e histórico, falhas de dump/arquivo/restore e migration Laravel transacional. Sem novo esquema, dependência, rotina de produção ou política de expurgo; D05/D06 e homologação permanecem pendentes.

- Baseline candidata CIANITA-ERS-001 rev. 0.1 com rastreabilidade dos requisitos existentes e novos, critérios e decisões pendentes (refs. [#9](https://github.com/caiotomaza/cianita/issues/9)).
- Histórico verificável de fundação: lockfiles Composer/npm, instalações por lock, auditorias e imagens base pinadas ([#11](https://github.com/caiotomaza/cianita/pull/11), merge `a9736e3c7e7c8ca7b20aaa275d07be096c1150e9)).
- Smoke autenticado de laboratório com dados sintéticos ([#12](https://github.com/caiotomaza/cianita/pull/12), merge `08f79b9794b71284470f50725c5664927524add5`).
- Journal experimental, revisões Markdown imutáveis, reconciliação conservadora, restauração pelo backend e ensaio SIGKILL ([#13](https://github.com/caiotomaza/cianita/pull/13), merge `2f639da9611b92c0ec5e5d303b64cc27963a0c90`).

- Prova de conceito isolada do manifesto de inventário de backup: validação de campos, caminhos, tamanho, SHA-256 e completude declarada, com testes unitários. Refs [#4](https://github.com/caiotomaza/cianita/issues/4). Não captura dados nem restaura instâncias; formato candidato, sem compatibilidade de restore publicada.

- Prova de conceito pura de classificação de notas legadas e mapeamento candidato de versão, com validação de escopo, estado, referência e hashes fornecidos; testes unitários e proposta na ADR 0002. Refs [#3](https://github.com/caiotomaza/cianita/issues/3). Não habilita migração, altera esquema ou escreve dados.

- PoC isolada de classificação de journal e caminhos UUID, com testes unitários e ensaio Linux de fsync, publicação sem sobrescrita e erro de escrita via /dev/full. Refs [#3](https://github.com/caiotomaza/cianita/issues/3). Não altera o protocolo ativo, não habilita resolução de pendências e não comprova durabilidade física de produção.

- Testes unitários e HTTP/PostgreSQL de papéis e revogação; smoke HTTP real de sessão pré-login, logout/CSRF, replay, resposta neutra e throttle. ADR 0004 proposta de identidade/espaço pessoal; sem administração web, recuperação de senha ou mudança de schema.

- PoC de regras de grupos e convites (D01 não aprovada): transições temporais e por destinatário, proteção do último proprietário ativo, transferência candidata e separação de papéis de cofre. Testes unitários e ampliação da regressão HTTP de papéis inválidos. Refs [#6](https://github.com/caiotomaza/cianita/issues/6). Sem schema, endpoints, UI, concessões ou migração.

- PoC de caminhos lógicos e validação de árvore (RF-09): Unicode NFC, colisões por case fold, raiz/irmãos, ciclos, vínculos e comparação conservadora de audiência, com testes unitários. Sem migration, rota, UI, alteração de título ou movimento de bytes. Política candidata na ADR 0005.

- Listagem de cofres próprios e compartilhados comigo, com papel direto efetivo e atualização manual de acessos. Interface serializa operações e fecha contexto após 401/403/404; rascunho sujo oculto até descarte confirmado, sem recuperação automática. Sem convites, gestão de ACL ou links públicos. Testes Node nativos, sem novas dependências. Refs [#6](https://github.com/caiotomaza/cianita/issues/6).

- Interface de laboratório modular em Vue, temas claro/escuro/sistema com preferência local por conta, abas de notas do cofre atual, filtro de títulos já autorizados, mensagens e datas PT-BR, foco visível e layout móvel. Revalidação da conta nas respostas privadas e proteção de página autenticada contra cache; sem novas permissões, schema ou dependências. D08 continua proposta, RF-18 permanece P3.

- PoC isolada de preview Markdown GFM e rascunho versionado em memória: parser já travado no Composer, projeção de tags sem atributos, links/imagens inertes, comparação explícita de conflito, retenção em erro de protocolo, correção após 422, descarte e rejeição de respostas atrasadas. Testes Unit PHP/Node; sem ativação de UI/API, armazenamento persistente, dependências novas ou migração. Tarefa 10 parcial, refs [#3](https://github.com/caiotomaza/cianita/issues/3) e [#6](https://github.com/caiotomaza/cianita/issues/6).

- PoCs isoladas de análise Markdown, frontmatter limitado, tags hierárquicas, aliases, resolução por caminho sem fragmentos e backlinks filtrados por snapshot visível, invalidação por versão/hash e prévia de renomeação sem reescrita. Nenhuma tabela, endpoint, alteração de permissões ou movimento operacional. Tarefa 11 parcial; refs [#5](https://github.com/caiotomaza/cianita/issues/5) e [#6](https://github.com/caiotomaza/cianita/issues/6).

- PoCs isoladas de triagem de originais privados (extensão, MIME observado, assinatura, dimensões, SHA-256), capacidade, inventário OOXML, quarentena/publicação por evidências e Range único. ADR 0007 proposta; sem upload, scanner, índice de documentos, rotas, migrações ou visualizadores. Tarefa 12 parcial; refs [#3](https://github.com/caiotomaza/cianita/issues/3), [#4](https://github.com/caiotomaza/cianita/issues/4) e [#6](https://github.com/caiotomaza/cianita/issues/6).

- PoC de estados, idempotência, autorização candidata, retry e staging de previews; ensaio Docker descartável sem conversor e ADR 0008 proposta. Sem jobs/rotas/serviço ativo, sem alterar originais. Tarefa 13 parcial (refs #3/#4/#6).

- PoC isolada de estado de leitura PDF (escopo, navegação, zoom, Range, texto e erros) e ensaio de PDF.js v6.5.438 com distribuição pinada por SHA-256 em CI. Sem leitor ativo, sem novos endpoints/dependências do app; D03/D04 e T05/T08 pendentes (tarefa 14, refs #3/#4/#6).

- PoC DOCX: leitura limitada de ZIP/XML real, comando fixo de conversão, hash/limites de derivado e ensaio LibreOffice headless isolado com corpus sintético; leitor PDF reutilizado no laboratório. Sem ativação, novos endpoints, migrações ou dependências de runtime (tarefa 15, refs #3/#4/#6).

- PoC XLSX de leitura somente leitura: parser ZIP/XML de valores armazenados, projeção de abas visíveis, paginação com escopo/hash e grade de laboratório; novo gate de sandbox e navegador. Sem ativação, cálculo de fórmulas, migração ou dependência de runtime (tarefa 16, refs #3/#4/#6).

- PoC de busca autorizada com FTS PostgreSQL em índice temporário reconstruível, projeção de revisões verificadas, ranking/contagens/autocomplete restritos à ACL direta atual e estado frontend candidato contra respostas obsoletas (tarefa 17, refs #3/#4/#6). Sem ativação, migration ou dependência nova.

- PoC de portabilidade: manifesto versionado, prévia abort/skip, ZIP real sem extração, caminhos/colisões Unicode, filtro de escopo e ticket com expiração; ensaio externo Python e reempacotamento (tarefa 18, refs [#5](https://github.com/caiotomaza/cianita/issues/5)). Sem importação/exportação operacional, schema, dependências ou migração.

### Alterado

- Política temporária pré-alpha: PRs ordinárias em develop podem ser integradas sem aguardar a conclusão da CI remota; manter workflows, testes, registros de estado e correção de falhas relevantes. Restabelecer gate estrito antes da homologação 24; main e releases não flexibilizadas. ADR 0018 e documentos de engenharia sincronizados.

- Reorganiza serviços PHP por responsabilidade e candidatos experimentais por domínio, módulos de frontend por funcionalidade/composable, probes de integração em tests/probes e smoke tests com nomes técnicos; elimina colisão de capitalização em Windows e adiciona verificação estrutural automatizada. Mantém rotas, migrations, dados, configuração de runtime e cobertura funcional; não ativa PoCs.

- Regras obrigatórias de produto RP-01–06, guia normativo de design responsivo e padrões de desenvolvimento/DevOps vinculados ao contrato, com critérios de gestão, portabilidade, Docker e HTTPS. Objetivos aceitos sem ativar funcionalidades, aprovar em bloco ADRs ou homologar release.

- Visão de bloco de notas avançado, instalação plug-and-play segura e cliente Android nativo Kotlin/APK planejado (RP-07/MOB-01–05), via LAN/VPN/HTTPS, sem nuvem obrigatória; licença AGPL-3.0-only preservada. Sem implementação móvel.

- Consolida AGENTS.md como protocolo autossuficiente para agentes e colaboradores; registra checkpoint, roteiro operacional v2, regras de ambiente controlado pré-alpha, evidências, continuidade e templates de contribuição. Preserva requisitos, licença e gates de produção; política específica de publicação ainda depende da tarefa 00. Sem mudança de runtime.

- Documentação de produto: posicionamento independente da Cianita, pesquisa pública comparativa de experiências de gestão de conhecimento e proposta própria de UX com fluxos, componentes, limites de autorização e critérios de teste. Referências técnicas de interoperabilidade e atribuições preservadas; nenhuma funcionalidade, prioridade, ADR ou licença alterada.

- Governança de entregas: changelog obrigatório, rastreabilidade, revisão documental e evidências por SHA; sincronização do estado alpha, riscos e implantação com as PRs integradas.

- CI executa testes unitários do manifesto experimental, sem substituir auditoria ou integração. Refs [#16](https://github.com/caiotomaza/cianita/pull/16).

- CI executa testes unitários da classificação de legado separadamente. Refs [#17](https://github.com/caiotomaza/cianita/pull/17).

- Registra propostas de integridade de escopo, resolução auditada e idempotência de criação na ADR 0002; CI mantém provas separadas. Refs [#18](https://github.com/caiotomaza/cianita/pull/18).

### Corrigido
- Usa caminho único para criação e cálculo de SHA-256 das duas notas legadas sintéticas no ensaio de upgrade core-v5 → core-v6; mantém verificação integral após migration.
- Tarefa 01: bootstrap seguro sem sobrescrita de `.env`, geração de chave apenas em instalação nova, preflight PostgreSQL/Redis/storage e migrations explícitas; `composer setup` somente leitura, retirada do scaffolding Composer de servidor nativo e hooks destrutivos. Alinha PHP ^8.4.1 ao lock gerado pelo Composer e verifica Node/plataforma efetiva. Contexto Docker por allowlist, proteção de arquivos privados e testes de processo, contexto real e preservação de dados sintéticos. Sem alteração de schema, licença, deploy ou homologação física (ADR 0015).

- Preserva espaços, tabulações, CRLF/LF, Unicode e quebras finais do corpo Markdown nas rotas HTTP existentes, excluindo `body` de TrimStrings. Mantém normalização de títulos e revisões anteriores; regressão Feature de criação, edição, corpo vazio e hashes. Sem migração ou reconstrução de bytes já perdidos. Ref [#26](https://github.com/caiotomaza/cianita/pull/26).

- Nega leitura, listagem e edição por vínculos com papel desconhecido, mantendo titularidade por owner_id e papéis viewer/editor. Refs [#6](https://github.com/caiotomaza/cianita/issues/6). Registros inválidos existentes deixam de conceder leitura; não são removidos nem promovidos.

### Segurança
- Atualiza Laravel de 13.45.0 para 13.46.0, com mínimo declarado ^13.46, para corrigir seis avisos médios reportados em 09/12/2026. Resolução isolada pelo Composer e auditoria sem avisos na [CI 48827193668](https://github.com/caiotomaza/cianita/actions/runs/48827193668); nenhuma mudança nas demais dependências. Validação integral requerida antes de merge.

- Atualiza Laravel de 13.42.0 para 13.45.0 e dependências transitivas resolvidas pelo Composer, corrigindo os 14 avisos reportados em 07/12/2026. Lockfile gerado no laboratório de CI, sem ignorar advisories; ver [execução de resolução](https://github.com/caiotomaza/cianita/actions/runs/47820296930). Compatibilidade e regressão exigem a CI normal no SHA final.

- Hardening da alpha local (tarefa 19): bloqueio de hosts não-loopback, CSP/no-store e demais headers, CORS externo desabilitado, cookies de sessão host-only/HttpOnly/SameSite=Lax e Secure em HTTPS reconhecido; readiness CLI, rede backend interna, cap-drop e no-new-privileges no app/worker; remove a capacidade de arquivo herdada do FrankenPHP para executar sem privilégios em porta alta. PoCs isoladas de TOTP/recuperação, revogação, sinais e auditoria; sem 2FA ativa, acesso remoto, schema ou migração. Refs RF-16/17, RNF-02/08/12; ADR 0011.

- Autoriza a ação no cofre antes de resolver UUID de nota e consulta exclusivamente pela relação do cofre, inclusive restauração; UUID inválido e nota ausente/fora do cofre retornam 404 para ator autorizado, sem consulta global. Ator sem capacidade recebe 403 independentemente do UUID. Testes negativos e preservação de hash. Refs [#6](https://github.com/caiotomaza/cianita/issues/6).

- PoC de capacidades aditivas por cofre/subárvore (D02), sem ACL operacional: matriz candidata P/A/E/L/I, grupo, herança, audiência e delegação explícita. ADR 0006 ainda proposta; sem migrations, concessões, movimentos ou alteração do journal.

- Atualização direcionada de Symfony HTTP Foundation, HTTP Kernel, Mailer e Routing para 8.1.12; corrige os cinco avisos da [#15](https://github.com/caiotomaza/cianita/issues/15), sem alterar composer.json, licença ou schema. Lock gerado pelo Composer e sujeito à CI integral.

- Exclusão de artefatos, backups, logs locais e conteúdo privado do contexto de build Docker. Revisar imagens construídas anteriormente caso tenham recebido dados locais; a exclusão não remove imagens anteriores.

### Compatibilidade e migrações

- Tarefa 19: hosts não-loopback e HMR externo não são admitidos; SESSION_DOMAIN/SESSION_HTTP_ONLY/SESSION_SAME_SITE não alteram mais a política fixa de sessão. Criptografia de sessão padrão quando SESSION_ENCRYPT não definido; sessões anteriores podem exigir novo login. Backend Docker interno impede egress de worker/DB/Redis; não mudar volumes ou APP_KEY.

- A migration aditiva da PR #13 mantém notas legadas legíveis, mas bloqueia sua edição até migração supervisionada. Não apagar originais nem reverter schema com revisões existentes. Backup e restauração comprovados são pré-requisitos; [#3](https://github.com/caiotomaza/cianita/issues/3) e [#4](https://github.com/caiotomaza/cianita/issues/4) permanecem abertas.
- A baseline documental não muda comportamento funcional, schema, prioridades canônicas ou licença.
