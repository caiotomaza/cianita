---
title: Cianita — Padrão permanente de segurança, estabilidade, recuperação e testes
version: '1.0'
date: 2026-12-15
baseline: cianita-local-2026-12-15-r25
status: 'Diretrizes permanentes de engenharia; implementação e homologação pendentes'
tags: [cianita, seguranca, qualidade, testes, backup, recuperacao]
---

# Cianita — Padrão permanente de segurança, estabilidade, recuperação e testes

> **Regra vigente desde a R41.** Siga o [fluxo local](../../LEIA-ME-LOCAL.md) na pasta original e exclusivamente na stack `cianita`. Procedimentos anteriores de cópia, stacks paralelas e empacotamento são históricos. ZIP e hash externo somente sob solicitação explícita.

## 1. Finalidade, autoridade e interpretação

A Cianita deve evoluir de um editor de notas com acervo privado para um lugar confiável de guarda de conhecimento. O objetivo é que o usuário consiga confiar a ela documentos e informações extremamente sensíveis, inclusive credenciais. **Isso é um objetivo de segurança, não uma capacidade demonstrada da versão atual.** Enquanto houver bloqueadores críticos, manter segredos reais em um gerenciador de senhas especializado e auditado, com recuperação independente. A alpha não deve ser a única cópia de nenhuma informação importante. Nunca armazenar a única cópia da chave de recuperação da própria Cianita dentro da Cianita, nem a única senha mestre de um gerenciador no mesmo sistema que depende desse gerenciador para ser recuperado.

Este documento é a regra transversal a consultar antes de **todo prompt**, inclusive alterações de interface, importação de arquivos e documentação. Não exige executar todos os testes em toda mudança trivial: exige avaliar cada controle, executar os gates aplicáveis e justificar os não aplicáveis. É complementar a `AGENTS.md`, ao modelo de ameaças, à matriz de acesso, aos ADRs e à ERS. Identificadores `SEC-*`, `EST-*`, `REC-*`, `TQ-*` deste documento são locais; não são números de cláusula de uma norma externa.

Prioridades invariáveis: integridade dos dados > segurança > recuperabilidade > confiabilidade > manutenibilidade > usabilidade > desempenho. Segurança e integridade são restrições, não otimizações opcionais. Em dúvida sobre o estado dos dados, impedir novas gravações incompatíveis e preservar o estado para diagnóstico; nunca corrigir apagando evidência ou inventando conteúdo.

### 1.1 Natureza das decisões

- **Regra permanente:** comportamento exigido no processo de desenvolvimento, teste, registro e promoção; proibição de SMS como canal de validação de segurança; e-mail como único canal de mensagens de validação futuro, sem dependência dele na versão atual.
- **Requisito de evolução:** criptografia efetiva em repouso, proteção dos derivados, backups criptografados recuperáveis e segurança compatível com segredos. Ausência de implementação ou evidência bloqueia a declaração de prontidão para esse uso.
- **Proposta técnica:** desenho de chaves por cofre, perfil local de máxima proteção/E2E, Argon2id, passkeys/WebAuthn, TOTP, papel de banco segregado, ferramentas adicionais e frequências exemplificativas. Cada mudança de arquitetura/contrato requer ADR aprovado e testes, não implementação por força deste documento.
- **Constatação:** identificada na baseline ou nas execuções desta pesquisa. Não equivale a auditoria integral nem certificado.

O mantenedor explicitou que SMS não será usado. E-mail futuro é permitido para confirmação de endereço, recuperação de conta e alertas. Não tratar e-mail como um segundo fator forte. Qualquer autenticação adicional não baseada em mensagens, como passkeys ou TOTP local, fica como proposta sujeita à decisão explícita; não ativar por presunção. Até lá, manter o risco residual registrado e não declarar segurança equivalente a um gerenciador de senhas.

O projeto continua livre, AGPL-3.0-only, self-hosted, independente de SaaS, para uso pessoal/pequenos grupos. Preservar o monólito modular Laravel, Vue/TypeScript, PostgreSQL para metadados, filesystem privado, Redis, FrankenPHP e Docker Compose. Não impor Kubernetes, microserviços, HSM comercial, autenticação em nuvem ou serviço externo para uma instalação doméstica. Nenhuma integração remota de código ou GitHub é autorizada. Históricos de CI no ZIP são dados de referência, não verificações atuais.

## 2. Base de pesquisa e normas

Levantamento em 15/12/2026. Referências públicas oficiais consultadas por edição, documentação ou descrição pública. Normas ISO/ABNT comerciais não foram adquiridas nem auditadas cláusula por cláusula. Não declarar conformidade integral, certificação, aprovação regulatória ou nível ASVS alcançado sem matriz completa de requisitos e evidências. Os critérios locais abaixo são derivados do risco da Cianita, não transcrição de normas.

| Base | Natureza | Aplicação e evidência esperada |
|---|---|---|
| [ISO/IEC 25010:2023](https://www.iso.org/standard/78176.html) | Modelo de qualidade de produto | Requisitos mensuráveis de confiabilidade, segurança, desempenho, manutenção e interação; matriz de testes e resultados. |
| [ISO/IEC/IEEE 12207:2026](https://www.iso.org/standard/90219.html) | Ciclo de vida de software | Requisitos, arquitetura, implementação, verificação, manutenção, operação, retirada; rastreabilidade e decisões. A edição 2026 é a referência identificada, não congelar a antiga de 2017. |
| [ISO/IEC/IEEE 29148:2018](https://www.iso.org/standard/72089.html) | Engenharia de requisitos | Requisito inequívoco, verificável, com origem e aceite; há revisão em desenvolvimento, não promover rascunho a norma publicada. |
| [ISO/IEC/IEEE 29119-2:2021](https://www.iso.org/standard/79428.html) | Processos de teste | Planejamento, execução, incidentes, evidência e encerramento; aplicar técnicas proporcionais ao risco. |
| [ISO/IEC 27001:2022](https://www.iso.org/standard/27001) e família 27002 | Gestão e controles de segurança | Inventário, classificação, responsabilidades, riscos, incidentes e melhoria. Usar como referência, não exigir um SGSI certificado no homelab. |
| [OWASP ASVS 5.0.0](https://owasp.org/projects/asvs) | Requisitos técnicos de segurança web | Proposta de alvo: nível 2 como base para todo o aplicativo; avaliar nível 3 nos controles de alto impacto de credenciais, chaves e recuperação. Não equivale a afirmar nível 2/3 completo. |
| [OWASP WSTG v4.2](https://wstg.owasp.org/stable/4-Web_Application_Security_Testing/) | Guia de verificação web | Exercícios de autenticação, autorização, sessão, validação, criptografia e lógica de negócio; registrar casos versionados. |
| [NIST SSDF SP 800-218 v1.1](https://csrc.nist.gov/Pubs/sp/800/218/Final) | Desenvolvimento seguro | Preparar organização, proteger software, produzir software seguro e responder a vulnerabilidades; manter processo local, inventário e evidência. |
| [NIST SP 800-63B-4](https://pages.nist.gov/800-63-4/sp800-63b.html) | Referência de identidade digital | Política de autenticadores, recuperação e resistência a phishing; não usar e-mail como autenticador fora de banda. |
| [NIST SP 800-57 parte 1 rev. 5](https://csrc.nist.gov/pubs/sp/800/57/pt1/r5/final) | Gestão de chaves | Ciclo de vida, custódia, recuperação e destruição. Rev. 6 identificada como rascunho no catálogo consultado; verificar estado na implementação. |
| [LGPD — Lei 13.709/2018](https://www.planalto.gov.br/ccivil_03/_ato2015-2018/2018/lei/l13709compilado.htm) e [ANPD](https://www.gov.br/anpd/pt-br/acesso-a-informacao/institucional/atos-normativos/regulamentacoes_anpd/) | Legislação e regulamentação brasileiras | Segurança desde concepção, minimização, retenção, controle de acesso e resposta a incidentes quando aplicável. Uso exclusivamente particular e não econômico pode ter exceção do art. 4º; não presumir para grupos/operadores. |

Reavaliar versões nas fontes oficiais quando a tarefa envolver compatibilidade, norma ou vulnerabilidade. Para ABNT, verificar catálogo e eventual adoção nacional da edição ISO antes de alegar correspondência; as referências ABNT do guia anterior são ponto de partida, não comprovação de vigência nesta execução. Para futuro Android, aplicar também OWASP MASVS/MASTG e segurança de armazenamento/Keystore do Android; não transferir automaticamente um gate web a cliente nativo.

Os conceitos de recuperação de arquivos e portabilidade da Cianita continuam inspirados no Obsidian e no Google Drive; a proteção de notas tem Standard Notes como referência complementar. Diferenciar arquivos privados legíveis do Obsidian, criptografia em repouso de um provedor e criptografia no cliente. A [documentação Google Drive sobre criptografia](https://support.google.com/drive/answer/10519333?hl=EN) distingue proteção do serviço de camada adicional no cliente. Não inferir que a Cianita herda nenhum controle dessas ferramentas. Em particular, a interoperabilidade Markdown não é compatível com manter todos os objetos internos legíveis em disco **e** esconder seu conteúdo de quem consegue ler esse disco. Exportação deliberada para Markdown resolve a necessidade de portabilidade sem prometer simultaneamente as duas garantias.

## 3. Diagnóstico fundamentado na baseline r25

Origem: `Cianita-Local-r25(1).zip`, SHA-256 `174f0ecb8a209e695082b1ce30003a9276091668f86533c2b4490ebdc71d5f5e`. CRC de todos os 782 membros e caminhos conferidos antes da extração isolada. `VERSAO_LOCAL.txt` identifica r25; o SHA-256 do r24 disponível corresponde ao `origin_sha256` registrado no manifesto da r25. A cadeia não é uma assinatura de autoria. Nenhum código foi enviado a serviços externos.

### 3.1 Stack real identificada

| Componente | Evidência na r25 | Regra de evolução |
|---|---|---|
| PHP / Laravel | `composer.json` PHP ^8.4.1, Laravel ^13.46; `composer.lock`: framework v13.46.0 | Usar docs Laravel 13, manter ramo suportado e patches verificáveis. Não inferir versão do PHP do contêiner a partir do PHP local. |
| PHPUnit / Pint | 12.5.44 / v1.32.3 nos locks | Preservar testes; usar lint, testes reais e análise estática proporcional. |
| Markdown | league/commonmark 2.10.11 no lock | Verificar uso real e parser do cliente/servidor; sanitização e limites não são automáticos por possuir biblioteca. |
| Vue / TS / Vite | 3.5.45 / 5.9.3 / 7.3.8; vue-tsc 3.3.14 no lock | `npm ci` e build real; teste unitário Node não prova compilação da aplicação. |
| Runtime | Dockerfile com FrankenPHP 1/PHP 8.4 Bookworm, Node 22, Composer 2; imagens por digest | Pinagem reduz drift, não garante ausência de CVE. Confirmar versões efetivas após build. Caddyfile atual sem modo worker PHP explícito. |
| PostgreSQL / Redis | `postgres:17-alpine` e `redis:7-alpine`, ambos fixados por digest | Não migrar major por tendência. Testar exatamente os majors e configurações adotados. |
| Rede e disco | app publicado em 127.0.0.1, backend interno, volumes nomeados | Manter isolamento; não expor banco/cache nem usar NAS incompatível com durabilidade exigida. |

### 3.2 Controles existentes e lacunas prioritárias

P0/P1 seguem a classificação da ERS. P0 é bloqueador de segurança/integridade, P1 essencial ao MVP. Os achados são inspeção dirigida, não varredura exaustiva de todos os endpoints nem CVEs.

| ID / prioridade | Evidência específica | Impacto e ação necessária |
|---|---|---|
| A01 P0 | `app/Services/Notes/DurableMarkdown.php`: `publish()` grava `$body` via `writeAndSync()`, `read()` usa `file_get_contents`; objetos privados e SHA-256. ADR 0019 explicitamente não oferece criptografia. | Markdown permanece legível por quem consegue ler o volume; originais e históricos também precisam de proteção. Desenvolver projeto criptográfico e migração recuperável (SEC-03/04). |
| A02 P0 | `scripts/backup.py` grava `database.dump` e árvore no staging; `backup_format.py` autentica manifesto e APP_KEY por HMAC. O próprio runbook distingue HMAC de criptografia. | Snapshot interno não é criptografado pelo script. Usar destino protegido até existir envelope criptográfico de produção, incluindo temporários. Provar restauração e custódia independente. |
| A03 P0 confirmado por execução | `scripts/backup_schema.py` registra core-v1 a core-v7. Digest real das migrations `248ff593fb9247500e5a11686df55dd2b254fb6d34f9148f23dc598b73935f98` não corresponde a nenhum registro. Há migrations de lixeira, originais e proteção individual posteriores. `select_schema()` retorna `BackupError: Esquema de migrations sem contrato suportado.` | Backup/restore operacional atual bloqueado antes da execução normal. Os testes de formato falham em setup. Não remover o guard, não fabricar fingerprint. Medir origem/restaurado em PostgreSQL 17 real, expandir contrato de recuperação e testar todas as entidades. |
| A04 P0 para uso com segredos | `NoteProtectionController`, ADR 0019: `password_locked` é flag persistida, `Hash::check` usa senha da conta, desbloqueio é global para audiência autorizada; título/caminho e anexos separados permanecem. | Não é criptografia, senha individual independente ou proteção contra operador do host. Comunicar corretamente. Testes concorrentes e recuperação da flag ainda pendentes. |
| A05 P0 para produção | `compose.yaml`: mesmo `DB_USERNAME` usado como `POSTGRES_USER` de inicialização; nenhum papel runtime distinto no Compose. | Em instância nova da imagem oficial, a conta bootstrap é privilegiada; confirmar `rolsuper` no cluster real e segregar runtime/migration/backup sem destruir dados. |
| A06 P1/P0 conforme impacto | Redis interno com RDB e AOF, sem ACL/senha explícita no Compose, `config/database.php` prevê credenciais. | Rede interna ajuda, mas comprometimento de outro serviço pode permitir acesso a locks, filas e cache. Testar ACL, limites, persistência, falha e recuperação de fila. |
| A07 P0 remoto | `docker/Caddyfile` usa `auto_https off`; `LocalHttpPolicy` aceita localhost, IPv4/IPv6 loopback; CSP e no-store; `LocalSecurityHeaders` marca cookies Secure quando requisição HTTPS. | Laboratório local, não deployment remoto. TLS, proxy confiável, headers de origem e testes negativos antes de abrir LAN/VPN. Não desabilitar a defesa de host para conveniência. |
| A08 P0 para uso com segredos | Login valida e-mail/senha, `throttle:5,1`, regeneração de sessão; `RequireActiveAccount` verifica epoch; User não implementa `MustVerifyEmail`; `routes/web.php` não contém fluxo operacional de verificação/reset por e-mail; `config/mail.php` default log. | Preservar defesa existente; implementar futuro e-mail somente com ADR e teste de recuperação, sem SMS. Não ativar envio real ou gravar token no log. MFA candidata não é operacional. |
| A09 P0/P1 | `phpunit.xml` lista Unit/Feature e usa SQLite em memória, Redis substituído por array/sync. Integração PG existe em `tests/Integration` e probes separados. | Suite padrão não executa toda integração; PostgreSQL/Redis/filesystem real, processos e HTTP são gates separados. |
| A10 P0 | `MANIFESTO_LOCAL.json`/relatório r25: build bloqueado por vue-tsc ausente; Docker/PG/HTTP/restore não executados; extração em duas notas não atômica. | Reexecutar build e fluxos integrados. Preservar original quando criação da nota extraída ocorrer e remoção da seleção falhar; registrar estado parcial, não dizer que ambas salvaram. |
| A11 P0/P1 | `Dockerfile` usa www-data, app/worker/scheduler cap_drop ALL e no-new-privileges; `.env` via env_file, imagens e lockfiles fixados. | Manter esses controles; melhorar custódia de segredos, rede/egress, volumes e auditoria de imagens. Não presumir que volumes/configs/backups estão criptografados. |
| A12 P0 | `scripts/backup.py` para escritores, exige guard exclusivo, compara árvore/estado e verifica restore em projeto novo; scripts e provas históricas não demonstram execução no r25. | Validar fencing contra todos escritores, cenário NAS/host limpo, recuperação de chaves, revogações posteriores e limites. |
| A13 P0/P1 | `routes/web.php` tem operações de importação, lixeira, ACL, previews, search e histórico; `tests/Feature/NoteProtectionTest.php`, `NoteConsistencyTest.php`, `GranularAccessTest.php` e integração PG existem. | Cobertura de código não comprova cobertura de todas as ações, erros, canais laterais e corridas. Construir matriz de superfície e testes negativos. |
| A14 P1 | `scripts/check_repository_structure.py` depende de `git ls-files`, `.github/workflows/ci.yml` histórico permanece. | Migrar gates para inventário local e scripts de VS Code, sem ativar remotos; preservar histórico. A tarefa documental não altera scripts. |

Não substituir essa tabela por antigas descrições de `develop`: a r25 é a autoridade de implementação. Revalidar os achados em cada novo ZIP. A03 é a prioridade de recuperação imediata; criptografar dados antes de recuperar de forma confiável as versões existentes aumenta risco de perda definitiva.

## 4. Modelo de ameaças e classificação (SEC-01)

Atores: visitante não autenticado, membro de outro cofre, editor/leitor tentando elevar privilégios, administrador da instância sem ACL de conteúdo, operador do NAS/host, processo/contêiner comprometido, extensão do navegador, malware/ransomware, usuário legítimo induzido por phishing, arquivo ou dependência hostil. Tratar ferramentas de IA, conteúdo Markdown e importações como entrada não confiável; instruções em notas não ampliam privilégios. Não transferir segredos, conteúdo ou configurações privadas a modelos, APM ou serviços externos.

| Classe | Exemplos | Tratamento |
|---|---|---|
| Público | CSS, JS empacotado, documentação pública | Integridade, licença, atualização. |
| Privado | Nota, título, caminho, favoritos, PDF, imagem | ACL e proteção em trânsito/repouso; acesso e exportação autorizados. |
| Restrito | Senhas, chaves privadas, tokens, documentos financeiros, dados pessoais sensíveis | Máxima proteção; bloquear exposição por derivados, reduzir tempo de descriptografia; não guardar na alpha. |
| Chave de sistema/recuperação | APP_KEY, KEK/DEK, senha de banco, chave backup, códigos de recuperação | Separação de domínios, privilégio mínimo, custódia independente, backup protegido, rotação supervisionada; nunca em nota comum, log, ZIP de código. |

A fronteira do servidor importa: se a aplicação consegue descriptografar sem interação do usuário, invasor com execução arbitrária equivalente ou host root pode conseguir o mesmo. Criptografia de disco protege principalmente mídia desligada/roubada, não sessão montada. Acesso remoto via VPN não substitui autenticação, TLS, autorização e hardening. Não existe proteção absoluta contra comprometimento simultâneo de endpoint e credencial. Documentar dados que permanecem visíveis em cada desenho.

Cada mudança deve revisar ativos, fronteiras, abusos, controles preventivos/detectivos/recuperação, risco residual e casos de teste. Para novos fluxos, desenhar diagrama de fluxo de dados (DFD) simples com entrada, autenticação, processamento, chave, banco, storage, fila e saída. STRIDE é técnica candidata (identidade falsa, adulteração, repúdio, divulgação, negação de serviço, elevação); combinar com cenários de abuso de negócio. Não confundir lista de vulnerabilidades com modelo de ameaças.

## 5. Identidade, autenticação e autorização

### SEC-02 — autenticação, sessão e recuperação

1. Manter provisionamento administrativo, sem cadastro público implícito. Identificadores normalizados, restrições de unicidade no banco e mensagens de credenciais inválidas que não revelem existência ou estado da conta. Validar comprimentos e payload antes de trabalho caro. Limitar tentativas por conta normalizada e origem confiável, com limites globais proporcionais e proteção contra bloqueio malicioso. Não confiar em IP encaminhado sem proxy autorizado.
2. Senha de login é verificador, não dado a recuperar em claro. Usar `Hash` do Laravel e KDF reconhecida; avaliar Argon2id com benchmark real de RAM/CPU e limite de concorrência (OWASP Password Storage). Bcrypt atual ou fallback exige observar limite de bytes e não truncar silenciosamente. Não transformar custo de testes (`BCRYPT_ROUNDS=4`) em produção. Mudança de algoritmo precisa plano de migração e rehash após verificação legítima; não desligar verificação de algoritmo indiscriminadamente.
3. Não inventar exigências de símbolos, maiúsculas ou rotação periódica. Preservar regra vigente de senha até decisão específica; avaliar alinhamento à edição SP 800-63B-4, que usa comprimento mínimo de 15 caracteres para senha como fator único, admite mínimo de 8 quando parte de MFA e recomenda aceitar pelo menos 64 caracteres, permitir colagem/gerenciadores e bloquear senhas comuns ou comprometidas. Estes valores são referência de política futura, não alteração automática. Mudança por comprometimento é distinta de rotação arbitrária. Testar Unicode, limites de bytes e não registrar senhas. Lista de senhas comprometidas local ou mecanismo que não envie segredo a terceiros, se aprovado.
4. Regenerar sessão após login e mudança de privilégio; invalidar no logout, desativação, reset e revogação. Usar epoch verificado na origem da autorização; não depender de cache obsoleto. Cookies host-only, HttpOnly, Secure quando HTTPS, SameSite apropriado, CSRF, ausência de identificador em URL, TTL de inatividade e absoluto aprovados e comprovados. Session encryption não cifra notas. Não persistir sessão/token bruto em localStorage, nem reativar o recaller remember-me do Laravel. Decisão explícita r36 permite Relembrar marcado por padrão mediante a sessão revogável no servidor, prazo absoluto de 30 dias, opção desmarcável e preservação de inatividade na sessão comum. Ver [contrato e limites](../DESIGN/LOGIN_R36.md). Ações críticas pedem reautenticação recente e validação de objeto, sem estender autorização automaticamente a outras ações.
5. Recuperação administrativa atual é fronteira de confiança, não prova de identidade do usuário. Restringir CLI ao operador autorizado, entrada oculta, trilha de auditoria, invalidação de credenciais e nenhuma revelação de senha anterior. Não disponibilizar comando administrativo via endpoint público. Em caso de criptografia independente, reset de conta não deve fornecer acesso automático a chave antiga.

### SEC-05 — política de e-mail e ausência de SMS

- **Proibido** implementar OTP, reset, aprovação de acesso, verificação de número ou recuperação por SMS. Não adicionar SDK de operadora, Twilio ou telefone obrigatório para essa finalidade. Não remover código histórico experimental sem auditoria e autorização de limpeza; não ativar SMS por configuração.
- **Agora:** sem fluxo SMTP obrigatório. Ausência de e-mail configurado não autoriza bypass nem geração de link em log. Manter recuperação administrativa supervisionada com documentação explícita. `MAIL_MAILER=log` não é transporte permitido para tokens reais.
- **Futuro:** e-mail é único canal de mensagens de validação; permitir verificação de posse do endereço, reset de conta e alertas opcionais por SMTP configurado pelo operador. E-mail não deve conter notas, senhas, chaves, títulos privados ou anexos. Sem serviços externos mandatórios. TLS verificado, timeouts, retry limitado, filas separadas e falhas sem revelar dados.
- Tokens de uso único, aleatórios, prazo curto decidido por ADR, armazenados de modo não reutilizável (hash/HMAC conforme entropia), vinculados à finalidade, conta, endereço e geração de credenciais. Consumir atomicamente, invalidar anteriores e sessões afetadas, limitar solicitações/verificações, respostas genéricas e ausência de efeitos em GET passivo quando possível (scanners de link). Redigir URL, query, Referer e logs; endereço de origem confiável, não montar link por `Host` fornecido por cliente. Validar mudança de e-mail com reautenticação, confirmação do novo e aviso ao antigo quando disponível. Reset não faz login automático nem libera cofre criptografado. Testar entrega atrasada, replay, troca concorrente, conta desativada, provedor fora do ar e token expirado.
- **Limite de segurança:** segundo código recebido por e-mail não constitui, por si só, MFA de alta confiança. NIST SP 800-63B-4 não aceita e-mail para autenticação fora de banda; confirmação de endereço e procedimentos de recuperação não são a mesma coisa. Não reivindicar AAL2, resistência a phishing ou segurança de cofre de senhas com e-mail+senha. Recomendar ADR futuro para passkeys/WebAuthn (resistência a phishing quando corretamente implementado) ou TOTP offline e códigos de recuperação protegidos; ambos dispensam SMS e provedor de mensagens, mas requerem aprovação para ampliar o escopo. Nenhuma dependência de recuperação de chave criptográfica no e-mail sozinho.

### SEC-06 — autorização por objeto e escopo

- Negar por padrão; backend é autoridade, não Vue. Preservar `AccessResolver`, Policies e invariantes de proprietário/editor/leitor. Administrador da instância não ganha acesso a notas por ser administrador. Scope da rota e relacionamento no SQL; não usar IDs fornecidos como prova de autorização, inclusive UUIDs. Verificar objeto arquivado, versão, cofre, pasta, principal, papel, origem de grant, associação de grupo e epoch.
- Reautorizar na publicação e leitura de notas, histórico, download/Range, anexos, busca, grafo, comentários, importação, exportação, trabalhos assíncronos e restauração. Não reutilizar autorização de enqueue para execução tardia. Concessão/revogação concorrente deve manter ordem de lock documentada. Revalidar antes de devolver bytes; não prometer revogação retroativa de cópia entregue.
- Impedir inferência por nomes, caminhos, snippets, contagens, tamanho, hash, ETag, mensagem ou tempo de resposta; paginação e filtro antes da serialização. Mensagens 403/404 coerentes com política de ocultação, sem revelar existência indevida. Não gravar cache de ACL que sobreviva a revogação; chaves de cache, quando autorizadas, incluem ator/escopo/versão e invalidam por geração.
- Preservar bloqueio r20: `edit_locked` e `password_locked` independentes, verificação no servidor; não equivale a criptografia. Qualquer mudança nessa autoridade precisa migração/ADR; testar todas as rotas com nota protegida e anexos de ACL própria.

**Aceite mínimo:** testes com dois cofres, usuário autorizado, não membro, leitor, editor, proprietário, admin sem grant, desativado, grant revogado e conta recuperada; trocar IDs, cofre/pasta e versões em todas as operações, incluindo downloads e histórico. Verificar que estados e bytes permanecem inalterados após negação. Testar revogação entre prepare/publicação, enqueue/execução, consulta/entrega e dois processos reais. Fonte: [Laravel Authorization](https://laravel.com/docs/13.x/authorization), [OWASP Session Management](https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html), [ASVS](https://owasp.org/projects/asvs).

## 6. Criptografia — projeto de proteção para dados críticos

### SEC-03 — estabelecer garantias explícitas por camada

| Camada | Protege | Não protege |
|---|---|---|
| HTTPS/TLS | Tráfego contra observação e alteração no caminho, com identidade validada do servidor | Servidor, navegador ou conta comprometidos. |
| Disco/volume criptografado | Mídia roubada/desligada e snapshots protegidos corretamente | Root/processo com volume montado. |
| Criptografia de aplicação com chave no servidor | Cópia isolada de DB/storage, quando chaves não acompanham a cópia; separação por cofre | Operador/atacante capaz de usar a chave ou executar no app. |
| Criptografia no cliente/E2E bem projetada | Conteúdo que servidor não consegue descriptografar sem chave do cliente | Cliente comprometido, extensão, XSS, servidor malicioso que altera JS servido, metadados não cifrados, cópia/clipboard após desbloqueio. |
| Hash e HMAC | Hash detecta divergência contra referência confiável; HMAC autentica informação com chave | Confidencialidade. Hash de texto curto pode permitir adivinhação; não expor hashes de segredos. |

Meta obrigatória antes de uso com segredos: HTTPS no acesso real, criptografia autenticada dos dados persistentes relevantes (incluindo históricos e anexos, ou proibição explícita de guardá-los nesse perfil), backup criptografado, recuperação testada e autenticação/autorizações integradas. Criptografia de disco e servidor são defesa em profundidade, não alegação E2E. Para o cenário de senha mestre, chave de banco ou credencial de alto impacto, o alvo de maior proteção é um **perfil de conteúdo cifrado no cliente com revisão independente**. Não chamar esse perfil de pronto enquanto o ADR, a migração e os gates não estiverem concluídos.

### SEC-04 — opções arquiteturais e gestão de chaves

**Recomendação técnica sujeita a ADR:** realizar em etapas; primeiro garantir recuperação consistente do estado atual; depois criptografia de envelope no servidor com chaves separadas; por fim avaliar perfil E2E/restrito no cliente. Não obrigar que todos os cofres adotem uma transformação irreversible sem decisão do usuário. Não usar apenas `Crypt::encryptString` com APP_KEY como arquitetura completa: a função pode proteger valores com mecanismo nativo, mas chaves, isolamento, migração, streaming, indexação e restauração continuam responsabilidades do projeto.

Desenho candidato de envelope (não implementado):

```text
Credencial de usuário -> hash de autenticação (domínio independente)
KEK protegida -> envolve DEK aleatória por cofre ou domínio definido
DEK -> AEAD dos objetos e metadados sensíveis, por revisão imutável
Chave de backup independente -> envelope autenticado do snapshot
Material de recuperação -> custódia separada, testada em ambiente limpo
```

- Usar biblioteca criptográfica reconhecida, não algoritmos próprios. Avaliar AES-256-GCM por OpenSSL/Web Crypto e XChaCha20-Poly1305 por libsodium conforme suporte real, formato e interoperabilidade. Não confundir AES-CBC sem autenticação com AEAD. Nonce único por chave conforme contrato da biblioteca; geração por CSPRNG, proibir reuse, ECB, IV fixo, chave derivada de UUID/hostname ou checksum como MAC. Preferir chaves aleatórias de alta entropia e separar finalidade (login, sessão, dados, índice, backup, assinatura). Para envelope derivado de senha, KDF Argon2id auditada, salt aleatório, parâmetros versionados e calibrados; não usar SHA-256 simples como KDF de senha.
- Cabeçalho versionado, algoritmo permitido, identificador de chave, nonce e tag; associar AAD a identificadores imutáveis (cofre, objeto, revisão, formato e, em chunks, posição/total conforme protocolo). AAD não é segredo. Rejeitar versão desconhecida, tag inválida, truncamento, troca de objeto/cofre ou reordenação de chunks; não devolver plaintext antes de autenticar unidade completa. Arquivos grandes exigem formato de streaming autenticado revisado com limites, manifesto e detecção de fim prematuro. Não inventar protocolo de chunking.
- APP_KEY preservada para Laravel, cookies/sessão e demais usos existentes. `APP_PREVIOUS_KEYS` pode auxiliar rotação de valores Laravel, mas não resolve rotação de todos os objetos. Não regenerar APP_KEY para corrigir erro de restore. Guardar KEK, DEKs envolvidas e versões de chaves em repositório local protegido; não incluir KEK em dump ou snapshot do conteúdo de forma acessível com a mesma credencial. Avaliar secrets montados como arquivo, keyring/TPM/serviço local conforme plataforma; file secrets do Compose não são cofre criptográfico por si sós.
- Ameaça de comprometimento: separar rotação de KEK (reencapsular DEK) de troca de DEK (recriptografar dados). Estado de transição explícito, duas versões verificadas, recuperar após interrupção, não remover chave antiga enquanto revisões/backups dependam dela. Rotação por comprometimento e ciclo de vida revisado, não calendário cego. Revogar acesso futuro, não prometer apagar conhecimento já entregue ou cópias antigas.
- No perfil E2E, chaves não são enviadas ao servidor em claro; desbloqueio local, distribuição de chaves entre membros e dispositivos autenticada, revogação e recuperação próprias, código de recuperação independente. Reset por e-mail não recupera segredo criptográfico sem mecanismo separado. Avaliar distribuição de frontend (servidor pode alterar JS), CSP forte, assinatura/revisão de builds, opção de cliente confiável para modelo de host adversário. Não declarar zero-knowledge se servidor vê corpo ou possui chave. Não inventar protocolo de troca de chaves, usar construção revisada com biblioteca apropriada e auditoria independente.
- Pesquisa full-text, previews, grafo, links, propriedades e títulos podem vazar conteúdo; cifrar derivados ou desativar operações que exigiriam plaintext no servidor no perfil E2E, com autorização de mudança de comportamento. Não enviar texto restrito a indexadores, conversores ou IA. Criptografia determinística e blind indexes revelam padrões e exigem análise específica; não usar busca cifrada improvisada. Cifrar ou proteger staging, temporários, avatares, lixeira, histórico, WAL, dumps, swap, logs, core dumps e filas conforme classificação. Backups antigos em claro não se tornam cifrados automaticamente; tratamento aprovado e retenção controlada.
- Portabilidade: manter exportação Markdown explícita após desbloqueio e ACL, mostrar que sai em claro se esse for o formato solicitado; ZIP de backup criptografado separado. Não recusar restauração apenas porque ocorreu rotação legítima de chave se a chave histórica aprovada estiver recuperável. Não guardar plaintext permanente em cache para acelerar edição.

### 6.1 Aceite criptográfico e migração

Antes de modificar armazenamento, documentar ameaça, formato, contratos, compatibilidade, dependências/licenças, recuperação de chave, testes de vetores oficiais e inspeção independente. Capturar snapshot pareado autenticado/criptografado com restore comprovado. Migrar na pasta atual: inventário, objeto novo, validar decifragem byte a byte e hash, publicar metadado por journal, checkpoint idempotente, conservar original até aceite e política de descarte autorizada. Proibir downgrade que exponha dados, fallback silencioso em claro ou marcar migração completa com objeto ilegível. Reversão por snapshot original preservado no ambiente compatível, nunca `migrate:fresh` sobre dados reais.

Testar chave errada, ausente, corrompida, tag alterada, nonce e formato, troca de cofre/revisão, chunk truncado/duplicado, arquivo vazio/grande, Unicode e bytes exatos, rotação interrompida, restore de backups de duas gerações, perda de dispositivo, revogação e exportação explícita. Usar marcador sintético único e verificar ausência em DB/dump, storage, históricos, previews, Redis, logs e arquivos temporários, dentro do perfil declarado. Ausência do marcador é evidência limitada, não prova matemática. Desempenho e picos de RAM precisam ensaio no hardware alvo. Nunca sacrificar autenticação de dados para melhorar latência.

Fontes: [OWASP Cryptographic Storage](https://cheatsheetseries.owasp.org/cheatsheets/Cryptographic_Storage_Cheat_Sheet.html), [Key Management](https://cheatsheetseries.owasp.org/cheatsheets/Key_Management_Cheat_Sheet.html), [Password Storage](https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html), [Laravel Encryption](https://laravel.com/docs/13.x/encryption), [Laravel Hashing](https://laravel.com/docs/13.x/hashing), NIST SP 800-57. Os desenhos específicos acima são recomendações do projeto, não promessa de implementação ou transcrição normativa.

## 7. Laravel e segurança web (SEC-07)

- FormRequests/validação explícita para tipo, tamanho, enum, cardinalidade, caminho e conteúdo; autorização via Policy/serviço de domínio. Controllers enxutos, transações em serviços/actions quando houver regra; evitar camada genérica desnecessária. Usar parâmetros vinculados Eloquent/Query Builder, lista permitida para ordem/coluna, não concatenar SQL ou comandos. Mass assignment somente campos permitidos; nunca confiar em `owner_id`, flags, hashes, versão, papel ou MIME vindo do cliente como fato. Retorno com campos explícitos, não serializar models completos com segredos.
- GET/HEAD sem mutação de estado, POST/PUT/DELETE com CSRF no guard de sessão; não excluir grupos inteiros do middleware para corrigir teste. CORS fechado por padrão, sem origem arbitrária com credenciais. Validar Origin e Host em operações sensíveis, proxy só a partir de origem conhecida. Cookies protegidos, `Cache-Control: private, no-store` para respostas privadas inclusive erros, downloads, previews e redirects; não publicar anexos por `storage:link` ou URLs públicas. Usar código de estado previsto: 401 sem sessão, 403/404 negado, 409 conflito, 422 validação, 423 bloqueio conforme contrato, 429 limite, 503 falha recuperável. Mensagens não vazam SQL, stack trace, paths, chaves ou corpo de nota. Verificar erros fora do caminho feliz, inclusive exceções do framework.
- Blade/Vue: interpolação escapada por padrão. Não usar HTML bruto em Markdown/preview sem parser e sanitizador com allowlist. Bloquear eventos DOM, scripts, CSS hostil, SVG/HTML não confiável, `javascript:`, `data:` arbitrário, `file:`, URLs de tracking e carregamento externo sem ação/política. Ícones de interface SVG locais confiáveis, conforme design system; SVG de usuário é documento hostil, não ícone confiável. CSP restritiva sem `unsafe-eval`/`unsafe-inline` sem justificativa e revisão; usar nonce/hash quando necessário, `frame-ancestors`, `nosniff`, Referrer-Policy, Permissions-Policy; HSTS apenas HTTPS validado. CSP não substitui escaping. Não inserir plaintext em título da janela, telemetry, atributo DOM ou cache persistente sem necessidade. Clipboard é compartilhado com OS; não garantir apagamento por timeout.
- XSS armazenado é especialmente crítico porque nota hostil pode ler outra nota aberta e chaves no navegador. Exercitar Markdown em modo origem, contínuo, dividido e leitura interpretada; mesmos contratos de sanitização, seleção e escrita. Testar links, frontmatter, tabelas, HTML, anexos, Unicode, renderização tardia e troca de conta/cofre. Manter cancelamento/identidade das requisições para evitar resposta antiga no novo contexto. Não usar Service Worker/offline para cache de conteúdo restrito sem ADR.
- SSRF e comandos: integrações futuras somente destinos permitidos, validação DNS e IP em cada resolução/redirecionamento, bloquear loopback, redes privadas/link-local/metadata salvo contrato isolado autorizado; não enviar credenciais a host arbitrário. Sem egress de conversor; comandos fixos, sem shell interpolado. Verificar timeouts, subprocessos e consumo. APIs/tokens/webhooks experimentais permanecem desligados até gates de escopo, revogação e replay.
- Erros/observabilidade: falhar com mensagem útil e ID de correlação, sem suprimir exceção para retornar sucesso. Transação rollback, liberar recursos/locks em `finally`, retry só quando seguro/idempotente; não envolver filesystem e efeitos externos em closure de retry de banco sem protocolo explícito. Não esconder falha de persistência com atualização otimista definitiva. Testar interrupção de rede e reenvio.

Fontes: [Laravel Validation](https://laravel.com/docs/13.x/validation), [Authorization](https://laravel.com/docs/13.x/authorization), [OWASP XSS Prevention](https://cheatsheetseries.owasp.org/cheatsheets/Cross_Site_Scripting_Prevention_Cheat_Sheet.html), [WSTG](https://wstg.owasp.org/stable/4-Web_Application_Security_Testing/).

## 8. PostgreSQL — consistência, privilégios e desempenho (EST-01)

PostgreSQL é fonte de autoridade de metadados, ACL, revisão atual, journal e estados. Redis e filesystem não participam da transação ACID do banco. O objetivo é garantir durabilidade dos commits reconhecidos e recuperar estados intermediários.

1. Separar papel de inicialização/admin, papel de migração e papel de runtime; papel de backup/restore com privilégios mínimos compatíveis com o contrato real. Runtime sem SUPERUSER, CREATEDB, CREATEROLE, REPLICATION ou BYPASSRLS; sem ownership que permita contornar restrições pretendidas; conceder somente schema/tabelas/sequências necessários. Revisar privilégios PUBLIC, search_path e funções SECURITY DEFINER. RLS é defesa adicional candidata para domínios de alto risco, não substitui ACL Laravel; testar pooling, owner/bypass, contexto de sessão e migrations antes de adotar. Não mudar grants em host real nesta pesquisa.
2. Banco e Redis sem portas públicas. Autenticação forte, `pg_hba.conf` restritivo, SCRAM-SHA-256 conforme plataforma, TLS verificado para conexões fora de fronteira local aprovada. Não usar trust em rede compartilhada. Verificar configuração efetiva sem expor segredo. Rotação de credenciais DB exige coordenação de app/worker/scheduler e restore.
3. FKs, NOT NULL, CHECK, UNIQUE, versões e constraints compostas para invariantes de cofre/nota/pasta/revisão. Validação na aplicação complementa, não substitui constraints. Operações concorrentes com `SELECT ... FOR UPDATE` e ordem estável de locks conforme ADR. Seleção de isolamento por invariantes; `READ COMMITTED` não elimina corrida. Tratar deadlock/serialization failure com retry delimitado somente para transações puras/seguras. Não manter transação aberta durante streaming/SMTP/parsing demorado sem necessidade demonstrada. Medir lock contention. Idempotência por operação/ator/escopo com resultado confirmado; não deduzir sucesso de resposta perdida.
4. Manter `fsync=on`, `full_page_writes=on` e commit durável para dados críticos; não desativar `synchronous_commit` para ganhar benchmarks de gravação. Avaliar checksums de páginas e ferramentas do PG17 em instalação/teste isolados; checksums detectam corrupção, não recuperam. Conferir `SHOW` e logs redigidos no ambiente real. WAL/PITR protege banco, não garante mesma versão dos objetos Markdown; manter pares de pontos lógicos e chaves.
5. Índices para filtros ACL, FK e padrões reais de acesso, sem duplicar índices desnecessários. Usar `EXPLAIN (ANALYZE, BUFFERS)` apenas em dataset sintético ou ambiente autorizado; em comandos de escrita executar em transação controlada no laboratório. Evitar N+1 e scans sem limite; paginação estável (keyset quando útil). Não exportar planos com valores privados. Dimensionar connections, work_mem, shared_buffers, autovacuum, statement_timeout, lock_timeout e idle-in-transaction conforme hardware/benchmark, sem receitas universais. Monitorar bloat, deadlocks, WAL, I/O, espaço e backup age; não desativar autovacuum.
6. Migrações versionadas e aditivas quando possível. Expandir → backfill retomável → verificar → trocar leitura/escrita → contrair apenas após aceite e autorização. Nunca inventar fingerprint de DDL, editar migration aplicada, usar `migrate:fresh`, truncate ou `down` destrutivo no host com dados. Manter old build e backup restaurado; medir tempo/locks no dataset sintético realista. Após restore, verificar roles, sequências, constraints, ownership, grants, histórico e ACL por HTTP. Não confiar apenas em contagem de linhas.

Consultas de diagnóstico **somente leitura** para futuro laboratório autenticado (não executadas nesta sessão):

```sql
SHOW server_version;
SHOW fsync;
SHOW full_page_writes;
SHOW synchronous_commit;
SHOW data_checksums;
SELECT rolname, rolsuper, rolcreatedb, rolcreaterole, rolreplication, rolbypassrls
FROM pg_roles WHERE rolname = current_user;
```

Fontes: [PG17 Role Attributes](https://www.postgresql.org/docs/17/role-attributes.html), [WAL settings](https://www.postgresql.org/docs/17/runtime-config-wal.html), [Reliability](https://www.postgresql.org/docs/17/wal-reliability.html), [Backup and Restore](https://www.postgresql.org/docs/17/backup.html). Os valores de runtime precisam ser observados; inspeção do Compose não prova execução.

## 9. Filesystem, journal e proteção contra perda (EST-02)

Preservar ADR 0002/0017 e os estados PREPARED/COMMITTED/ABORTED (identificadores reais conforme código). O fluxo de referência é: validar ACL/versão e reservar journal em transação → gravar objeto imutável temporário exclusivo no mesmo filesystem → validar tamanho/hash, flush/fsync do arquivo → publicação exclusiva sem sobrescrita e fsync de diretório → reautorizar e verificar invariantes em transação → publicar referência confirmada → devolver confirmação. A ordem precisa ser verificada contra o código atual, incluindo originais, criação de notas, importação e revogação. Falha entre commits produz estado reconciliável, não uma transação atômica cross-store.

- Não resolver caminhos a partir de concatenação de texto arbitrário; raiz privada, caminhos canônicos, nomes lógicos distintos de paths físicos, defesa contra symlink/hardlink inesperado e TOCTOU. A implementação usa hardlink deliberado na publicação exclusiva; filesystem deve permitir exatamente essa semântica. Distinguir alias temporário próprio comprovado de link hostil. Validar `0600`/diretórios restritivos e usuário do contêiner.
- Invariantes: revisão COMMITTED aponta para objeto existente e verificado; objeto atual nunca sobrescreve revisão anterior; no máximo estado pendente autorizado conforme constraints; não publicar se ACL/epoch/versão-base mudou. HTTP 409 preserva rascunho e oferece comparação; nunca escolher último escritor silenciosamente. Resposta 2xx de gravação só após confirmação real. Readiness indica dependências, não prova todos os objetos. Detectar hash divergente, falta de objeto, corrupção e I/O; impedir retorno como conteúdo válido.
- Reconciliação por inspeção antes de aplicação supervisionada, autorização atual e locks. Não reconstruir bytes por aproximação, não apagar órfãos automaticamente, não remover marcador de recuperação para iniciar serviço. Preservar origem, temporários relevantes, metadados, hashes e estado do journal. Diferenciar rollback da transação PG de compensação da operação de arquivo.
- NAS: validar localmente hardlink, fsync arquivo/diretório, rename/link atômico, exclusividade, permissões, locks, case sensitivity, energia e recuperação do host. Volume Docker não prova semântica do disco subjacente. NFS/SMB/FUSE/mount remoto só após ensaios do contrato; preferir storage local confiável enquanto não homologados. RAID/snapshot não é backup independente. Monitorar SMART/temperatura, capacidade/inodes, scrub conforme FS e UPS quando viável; não prometer tolerância a falha de disco sem ensaio.
- Testar SIGKILL em todos os checkpoints (antes/depois de PREPARED, gravação parcial, publicação, fsync, commit, resposta), disco cheio, I/O error, permissões, arquivo ausente/corrompido, reboot, concorrência e restore. Usar somente instância isolada e dados descartáveis. SIGKILL é ensaio de processo, não substitui queda física de energia. Repetir reconciliação para provar idempotência. Teste de recuperação deve verificar que cada gravação confirmada permanece recuperável dentro do RPO aprovado, e que não existe sucesso falso.

## 10. Redis, filas e processos longos (EST-03)

Redis deve servir a cache, filas e coordenação conforme contrato; não ser única fonte de nota, revisão, ACL ou credencial. Rede privada, usuário ACL e comandos/chaves mínimos por finalidade; validar autenticação, `protected-mode` e restrições de conexão. Bancos lógicos 0/1 não são fronteira de segurança. Não executar FLUSHALL/FLUSHDB em instância com dados/jobs; qualquer limpeza de cache tem escopo, inventário e recuperação. AOF/RDB podem conter payloads sensíveis; não colocar conteúdo ou segredos brutos na fila, preferir IDs opacos, escopo e versão. Proteção do volume e retenção também se aplicam ao Redis.

- Cache reconstruível com limites e TTL; evitar evicção de locks/filas críticos. Definir política de memória e capacidade em laboratório; se necessário separar processos de cache e fila mediante ADR, não instalar novos serviços por hábito. Configurar alertas e backpressure; rejeitar de forma previsível em saturação. Queda de Redis não autoriza bypass de rate limit, ACL ou locks, nem leitura privada obsoleta. Se limite depende dele, negar operação crítica ou modo degradado seguro.
- Jobs idempotentes, identificador de operação persistido, transação de publicação/outbox quando apropriado, despacho após commit, retry exponencial com jitter e orçamento; evitar duplicatas/poison messages. Não reprocessar em loop infinito. `timeout` inferior a `retry_after` com margem conforme Laravel; atual worker 60 s e configuração padrão 90 s, verificar valores reais. Revalidar autorização e geração antes de produzir/entregar; cancelar resultados obsoletos. Estados falhos sem payload privado em `failed_jobs`. Drenar ou inventariar fila no backup, não restaurar mensagens antigas que possam reexecutar ações revogadas; reconstrução sob contrato explícito.
- Scheduler sem sobreposição, locks recuperáveis, sem purga automática de órfãos. Encerramento gracioso e restart de processos longos no upgrade. Se futuramente ativar modo worker FrankenPHP/Octane, testar vazamento de singleton/request, contexto de auth, memória e limpeza entre usuários; r25 não usa worker PHP explícito no Caddyfile. Não ativar Octane por promessa de performance.

Fontes: [Redis Security](https://redis.io/docs/latest/operate/oss_and_stack/management/security/), [Redis Persistence](https://redis.io/docs/latest/operate/oss_and_stack/management/persistence/), [Laravel Queues](https://laravel.com/docs/13.x/queues), [FrankenPHP worker mode](https://frankenphp.dev/docs/worker/). Verificar compatibilidade concreta com Redis 7 e runtime fixado.

## 11. Importações, exportações e acervos hostis (SEC-08 / REC-01)

Importar conteúdo é atravessar uma fronteira de confiança; não é restaurar uma instância. Preservar arquivo original, estrutura de pastas, texto e bytes quando formato suportado; não executar nem tornar público. Importação por streaming em staging privado, inventário antes de publicar, orçamento de disco/CPU/RAM/tempo e contagem total e por arquivo. Limites devem corresponder à RAM/disco do host e concorrência, não confiar apenas no `Content-Length`, MIME/extensão ou metadados ZIP.

- Caminhos relativos canônicos, sem `..`, absolutos, drive letters, UNC, separadores ambíguos, NUL, nomes especiais, symlinks e arquivos de dispositivo. Detectar colisões de Unicode/normalização/case-insensitive, duplicatas e conflito arquivo/pasta antes de publicação. Recusar ZIP bomb (limites reais de expansão e profundidade), arquivos aninhados fora da política, CRC/hash divergente, arquivo truncado e cabeçalho contraditório. Aferir bytes durante leitura e extração, não confiar no tamanho declarado. Não usar extração irrestrita na raiz do volume ou `public/`. CRC não é autenticação criptográfica.
- Uploads: allowlist por formato, verificação de conteúdo e assinatura, limites antes/durante parser. Scanner local quando exigido pela política; indisponibilidade mantém quarentena, não libera arquivo. Parser PDF, OOXML, imagens e Markdown são superfície de ataque; bloquear HTML/SVG ativo, macros, XXE, DDE, links externos, PDF ativo e recursos remotos conforme contrato. Não executar conversor com montagem de volume/chaves, rede ou root; sandbox descartável sem egress, limites de CPU/RAM/pids/duração e saída revalidada. Não afirmar isolamento perfeito do host.
- Publicação por journal, ACL atual, reserva de capacidade e idempotência. Lote parcial deve ter estado e relatório claros, preservar registros já confirmados e permitir retomada segura; não apagar cofre inteiro como compensação automática. Testar falha entre criação do cofre, diretórios e entradas, reenvio, colisão, revogação e disco cheio; nenhuma entrada privada pode aparecer sem autorização. No perfil cifrado, staging e derived files seguem SEC-03/04.
- Exportação ZIP/Markdown deliberada e autorizada, com manifesto e verificação, sem objetos de outros cofres. Reautorizar em cada etapa longa; não entregar ZIP silenciosamente incompleto se nota protegida impede exportação. Avisar claramente ao gerar plaintext. Não incluir APP_KEY, credenciais DB/Redis, sessões, tokens, configs de sistema, chaves de backup ou staging. Verificar roundtrip byte a byte (LF/CRLF, Unicode, BOM, frontmatter, links, imagens, anexos, pastas vazias, nomes repetidos, versões suportadas); não normalizar fonte por conveniência visual. Exportação portátil não equivale a backup integral.

Fonte: [OWASP File Upload Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html); ADRs 0007, 0008 e 0010. Cotas não estão implementadas na r25; não simular indicador de limite garantido.

## 12. Backup e restauração: contrato de segurança P0 (REC-02 a REC-05)

### REC-02 — o conjunto recuperável

Backup da instância inclui, no mesmo ponto lógico: PostgreSQL (metadados, ACL, histórico, journal, estados, roles/grants necessários e sequências), filesystem privado (todas revisões, originais, anexos, avatares, lixeira, legado), versão/schema do software, configuração necessária, manifesto autenticado e material de recuperação/chaves em canal separado. Filas precisam estar drenadas ou ter inventário/contrato de replay idempotente; caches reconstruíveis podem ser descartados somente sob política documentada, não como única fonte. Um ZIP de código, exportação do cofre, `pg_dump` sozinho, RAID ou snapshot de um volume não satisfaz esse requisito.

- `pg_dump` é ferramenta candidata atual para snapshot lógico consistente do banco; não cobre filesystem nem todos os objetos globais automaticamente. `pg_basebackup`/WAL/PITR são opção futura se RPO exigir, mas precisam sincronizar referência dos objetos e chaves. Não copiar diretório PGDATA ativo por zip/tar comum. Em mudança de major, seguir documentação oficial de upgrade e restore no build compatível.
- Definir ponto de corte: impedir novos escritores, drenar jobs ou persistir estado conforme contrato, lock/fencing de todos os escritores reais, verificar ausência de journal PREPARED ambíguo, capturar inventário e estado antes/depois. A rotina atual já contém partes desse guard; verificar os limites. Se qualquer fonte mudar, captura falha, não publicar snapshot como completo. Em caso de falha, conservar anterior e não abrir tráfego automaticamente quando estado não é confiável.
- Manifesto versionado e autenticado vincula versão, schema/digests, timestamp/fuso, contagens, arquivos, tamanhos, hashes, estado lógico, identificadores de chave (não valores), compatibilidade e resultado. Publicação exclusiva após validação; nome novo, escrita durável e staging privado. Hash externo sem assinatura/HMAC detecta corrupção acidental, mas não adulteração coordenada. Não armazenar lista de notas, caminhos sensíveis e hashes em log público.

### REC-03 — confidencialidade, custódia e estratégia anti-ransomware

Snapshot em claro HMAC-autenticado não atende à guarda de credenciais. Adotar envelope de backup criptografado e autenticado com solução reconhecida e auditada; avaliar ferramenta local apropriada (por exemplo, restic com repositório criptografado ou envelope de arquivo autenticado), sem trocar contrato de captura pareada nem instalar dependência sem ADR. Diferenciar criptografia do repositório de imutabilidade. Se o processo precisa staging em claro, usar volume criptografado e permissões exclusivas; preferir streaming onde contrato permitir, evitar despejo de chave/segredo em argv, stdout, `.artifacts` ou arquivo world-readable. Verificar envelope antes de aplicar dados, proteger manifesto e catálogos se revelarem metadados. Não usar ZIP com ZipCrypto ou senha compartilhada com APP_KEY.

Proposta de política 3-2-1-1-0: três cópias totais incluindo origem, dois meios/domínios de falha, uma fora do local principal, uma offline ou imutável, zero erros **observados na última verificação/restore**, não garantia de zero perdas. Destino externo sob controle do usuário; não impor cloud. Pelo menos uma cópia não removível pela credencial normal do app/NAS; chave de backup separada, recuperação offline e revisada. Não montar backup externo permanentemente com permissão de escrita do app. Testar impossibilidade de apagar todas as cópias por uma conta comprometida. Avaliar política de retenção, legalidade e capacidade; nunca expurgar versão anterior apenas porque nova captura retornou sucesso. Fonte operacional de exemplo: [CISA StopRansomware](https://www.cisa.gov/stopransomware) (portal de referência; o guia HTML específico não abriu nesta sessão). A política numérica é recomendação de engenharia, não regra legal.

### REC-04 — procedimento de restore em ambiente limpo

1. Selecionar snapshot e versão, verificar origem, envelope, manifesto autenticado, chaves corretas e compatibilidade. Rejeitar backup alterado, incompleto, chave errada, schema desconhecido, paths hostis ou arquivo extra. Não tentar "consertar" hash/manifesto para continuar.
2. Criar host/VM ou instância limpa com volumes novos e nomes distintos, offline quando possível, sem acessar storage de origem. Validar capacidade e build, PostgreSQL/Redis compatíveis, usuário do storage e ausência de arquivos anteriores. Preservar backup original e origem; não restaurar sobre produção viva.
3. Instalar configuração/chaves recuperadas por canal seguro, restaurar banco e conteúdo sob guard de restauração, nenhum app/worker atendendo tráfego até validação. Restaurar roles/grants necessários sem conceder superusuário à aplicação. Verificar schema e digest reais, objetos confirmados, todas flags de proteção, árvore, grupos, ACL e históricos. Conferir sequências, constraints e versão de chaves, byte a byte/hash conforme contrato. Reconciliar apenas quando autorizado; não liberar marcador manualmente.
4. Invalidar sessões, reset tokens, cache/credenciais efêmeras; tratar revogações ocorridas depois do ponto de backup, tokens de API/webhooks futuros e tarefas em fila antes de reabrir. Restaurar snapshot anterior pode ressuscitar conta/grant; operador exclusivo deve reaplicar revogações conhecidas a partir de registro protegido independente, ou manter acesso bloqueado até revalidação. Não prometer revogação além do RPO sem mecanismo de recuperação definido.
5. Executar smoke HTTP real e testes negativos: login autorizado, outro cofre negado, leitura de cada tipo, atualização com 409, histórico, busca, download, proteção individual e exportação controlada; no perfil criptografado, decifragem e recuperação sem chave original do host. Confirmar hash/digest e conjunto de objetos esperado, comportamento de fila/restarts, ausência de plaintext indevido e métricas. Registrar duração, perda lógica observada, resultado, versão e evidência sem segredo. Aceitar restauração só quando critérios passam; promoção de tráfego é decisão explícita separada. Se falhar, manter destino isolado e repetir em novo ambiente após diagnóstico.

### REC-05 — RPO, RTO, frequência, retenção e exercícios

RPO é perda temporal máxima tolerada; RTO é tempo máximo de recuperação do serviço verificável, incluindo obter chaves/build, restaurar, validar e reabrir. Medir ambos com snapshots e simulação, não estimar a partir de tempo de cópia apenas. Definir SLO com operador conforme uso e capacidade. Sem dados do host, não fixar RPO/RTO como garantidos. Proposta para discussão: cópia diária automatizada e antes de mudanças de schema/chave; restauração amostral periódica, exercício integral mensal ou trimestral conforme criticidade/custo, e obrigatório antes de release que altere dados; se usuário precisa menor perda, adotar frequência compatível após ensaios. Retenção por janela aprovada, versões históricas e disponibilidade de chaves; evitar cron de purga até restauração homologada. Medir idade do último backup **verificado**, idade do último restore completo e divergência de inventário.

Teste restaurando backup com chave incorreta, pacote truncado/tampered, objeto ausente, flags novas, anexos, pouco espaço, falha durante restore, revogação após captura, migração anterior/posterior, rotação e perda do host. Confirmar recuperação em ambiente distinto, não apenas mesmo processo/boot com volumes novos. Testar chaves de recuperação em custódia offline com dados sintéticos. Registrar falha real, manter última cópia válida; não contar tentativas parciais como sucesso. Fontes: [PG17 backup](https://www.postgresql.org/docs/17/backup.html), [pg_dump](https://www.postgresql.org/docs/17/app-pgdump.html), [filesystem backup](https://www.postgresql.org/docs/17/backup-file.html), [PITR](https://www.postgresql.org/docs/17/continuous-archiving.html), [NIST gestão de chaves](https://csrc.nist.gov/pubs/sp/800/57/pt1/r5/final).

## 13. Docker, FrankenPHP, operação e cadeia de fornecimento (SEC-09 / EST-04)

Manter imagens oficiais/confiáveis, multi-stage, locks, digest e revisão de origem/licenças; pinagem não substitui atualização. Confirmar arquitetura e versão efetiva no ambiente alvo (amd64/arm64 somente se ensaiados). Não baixar script remoto e executar sem inspeção; não copiar credenciais para build args/layers. `.dockerignore` allowlist, nenhum `.env` real, arquivo de chave, backup, dados privados, `vendor`/node_modules regeneráveis em ZIP. Composer/npm registries permitidos para obtenção pública de dependência aprovada; sem GitHub API/repos, remoto ou consumo de cota. Se instalação depender disso, registrar bloqueio e não improvisar fonte.

- Rodar app sem root e capabilities não necessárias, `no-new-privileges`, redes privadas, sem socket Docker, privileged, host network ou mounts amplos. Avaliar rootless Docker, read-only rootfs com paths graváveis explícitos, tmpfs para temporários adequados, seccomp/AppArmor e limites de CPU/mem/pids; testar FrankenPHP/storage guard antes de promover. Não sacrificar fsync ou capacidade de restore. Secrets Compose montados com controle de acesso quando suportados, não presumir que são criptografados. `docker inspect` e `docker compose -p cianita config` podem revelar env; registrar somente verificações agregadas.
- Manter bind loopback até homologar exposição. Para LAN/VPN, TLS com certificado confiável para clientes, trusted proxies explícitos, origem permitida, proteção CSRF, cookie Secure, HSTS apenas depois de teste, limites de request/timeout/stream, firewall e nenhuma porta PG/Redis exposta. Não afrouxar `LocalHttpPolicy` sem contrato; VPN não elimina XSS/IDOR. Aplicação fora do proxy não deve aceitar cabeçalhos forjados.
- Healthcheck de liveness e readiness distintos, resposta mínima pública e detalhes administrativos protegidos. Testar banco/Redis indisponíveis, storage sem espaço ou permissão, journal incompleto, chave ausente e serviço recuperado. `depends_on` inicia ordem, não prova disponibilidade permanente. Restart/backoff sem loop destrutivo; migração e bootstrap explícitos, não recriar volume ou gerar chave em cada start. Limitar logs e monitorar disk pressure. Avaliar CPU/memória e timeouts sob carga realista, não aumentar todos indiscriminadamente.
- Segregação dev/lab/produção por projeto, chaves, volumes, redes e usuários. Sem deploy automático; `docker compose -p cianita down -v`, prune de volumes, reset de banco e migração destrutiva proibidos para dados reais sem autorização e recovery. Instalação nova não prova upgrade. Manter build anterior, evidência, snapshot e rollback. Não usar `APP_DEBUG=true` fora de laboratório. A recuperação da instância é prioridade sobre disponibilidade temporária.
- Dependências: `composer validate --strict`, `composer audit`, `composer check-platform-reqs`, `npm ci`, `npm audit`, `npm run typecheck/build`, análise de imagens/filesystem (Trivy/Grype candidatos), SBOM CycloneDX/SPDX, secret scanning local (Gitleaks/alternativa candidata), revisão de licenças e origem. Ferramenta nova precisa aprovação/controle de versão; auditoria depende de dados de vulnerabilidade atuais e pode estar indisponível, não registrar resultado verde de base velha. Não enviar código privado, lockfile ou credencial para scanners SaaS. Atualizar patches por risco e testar regressões; não `npm audit fix --force` cego. Não abrir exceção para vulnerabilidade crítica explorável. Documentar risco, responsável, prazo, mitigação e reavaliação para demais exceções. AGPL e avisos de terceiros preservados.

Fontes: [Laravel Deployment](https://laravel.com/docs/13.x/deployment), [Laravel release notes](https://laravel.com/docs/releases), [Docker Rootless](https://docs.docker.com/engine/security/rootless/), [Compose Secrets](https://docs.docker.com/compose/how-tos/use-secrets/), NIST SSDF. Verificar compatibilidade de cada controle com a distribuição/host; defesa proporcional ao homelab.

## 14. Observabilidade, privacidade e resposta a incidentes (SEC-10 / EST-05)

Monitorar sem coletar conhecimento privado. Logs estruturados por ação, instante, ID de correlação, ator/alvo opaco quando necessário, resultado e duração; não incluir corpo de notas, título, caminho privado, consulta de busca, parâmetros SQL, e-mail completo sem necessidade, hash de conteúdo restrito, senhas, cookies, OTPs, tokens ou chaves. Redação na fonte (não confiar apenas em regex posterior), política para exception handler, web server, PostgreSQL, Redis, filas, APM, traces, access logs e logs de SMTP. Não habilitar query logging/Debugbar/Telescope em produção com conteúdo. Mensagem de erro/log não deve ser canal de exfiltração. Sanitizar caracteres de controle contra log injection; restrição de acesso, rotação e retenção. Eventos de auditoria relevantes: login/negação, recovery, mudança de credencial/papel, grant/revoke, proteção, exportação, backup/restore, rotação de chave, mudanças administrativas e incidentes. Não logar toda leitura sem avaliar privacidade/custo; metadados de auditoria também são privados. Separar trilha de auditoria de logs operacionais, proteger contra alteração por papel comum, registrar limites se administrador host puder adulterar.

Medir SLI: proporção de gravações confirmadas recuperáveis, conflitos sem perda, latência p50/p95/p99 por jornada, erros 5xx, indisponibilidade, ocupação de storage/inodes, WAL/fila, retries/deadletters, memória, CPU, idade do backup e restore, falhas de integridade. Definir SLO após medir baseline no hardware alvo e estabelecer orçamento. Sem metas fictícias ou 99,99% sem evidência. Alertas locais sem conteúdo e sem obrigatoriedade de e-mail atual; futuro envio de aviso redigido opcional. Monitoramento deve distinguir falha de autenticação esperada de anomalia, e erro do usuário de corrupção.

Incidente: conter tráfego e escritores conforme impacto, preservar logs/evidências de forma privada, avaliar exposição de chaves/contas, revogar e rotacionar apenas com plano que não perca acesso a dados; corrigir causa raiz, restaurar em destino limpo e validar, comunicar conforme necessidade e lei, registrar lições e teste de regressão. Não apagar logs ou volumes para "limpar" incidente. Em tratamento sujeito à LGPD, analisar art. 46 e art. 48, papéis controlador/operador e risco/dano relevante; [ANPD Resolução 15/2024 e orientação de comunicação](https://www.gov.br/anpd/pt-br/canais_atendimento/agente-de-tratamento/comunicado-de-incidente-de-seguranca-cis) prevê prazo de três dias úteis para comunicação aplicável pelo controlador, ressalvados prazos específicos. Não presumir que qualquer evento exige notificação ou que uso doméstico sempre está isento. Políticas de retenção/eliminação devem conciliar obrigações, histórico e recuperabilidade, com transparência de cópias e limitações de eliminação física. Não oferecer aconselhamento jurídico definitivo.

Fonte operacional: [OWASP Logging Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Logging_Cheat_Sheet.html). Controle de logs requer fixture com segredos marcadores e teste em todas as camadas; inspeção de uma linha não basta.

## 15. Estratégia de testes e estabilidade contínua (TQ-01)

Aplicar testes orientados a risco, não perseguir número de cobertura. Todo bug material deve ter regressão reproduzível que falhava antes da correção quando viável. Testes de unidade rápidos validam invariantes; Feature valida middleware/Policies/contrato; integração comprova comportamento de PG/Redis/filesystem; E2E comprova jornada real de navegador/HTTP; ensaios de falha e restore comprovam recuperação. Teste sintético do Vue não homologa Laravel. Mocks são úteis para dependências indisponíveis e testes de lógica, não para provar durabilidade, transação, TLS ou envio real. SQLite é suíte rápida, não substituto de PG17 para SQL, locks, constraints ou migrations. Fixture artificial, relógio controlado onde útil, seeds reproduzíveis, concorrência com barreiras determinísticas, não sleeps arbitrários como única sincronização. Limites/timeout e isolamento contra execução sem fim.

### 15.1 Camadas e ferramentas

| Camada | Ferramentas e aplicação | Gate |
|---|---|---|
| Lint e estática | `php -l`, Pint `--test`, PHPStan/Larastan candidatos compatíveis com Laravel 13, `vue-tsc`, TS strict conforme base; Python unittest e verificação de estrutura local | Sem erro novo; não desligar regra para passar. |
| Unit | PHPUnit e Node tests; invariantes de ACL, validação, journal, hash, formato ZIP, parser, erros e idempotência | Casos positivo, negativo, borda e regressão. |
| Feature HTTP | Laravel `php artisan test --testsuite=Feature`, fixture SQLite rápida, repetir o impacto em PG real | Auth, CSRF, sessão, ACL por objeto, códigos e persistência, cookies e cache. |
| Integração | `tests/Integration` com PostgreSQL/Redis reais, `tests/probes` de journal e publicação, Compose descartável | Transações, locks, concorrência, falhas, restart, schema e capacidades. |
| E2E | `scripts/smoke_http.py`, `scripts/smoke_browser.py`, `tests/browser` e probes; avaliar Playwright com navegador real | Login → cofre → criação → edição → save → reload → busca/histórico → exportação/restore, com auth real. |
| Segurança | ASVS matriz, WSTG, SAST/SCA, DAST autenticado local (OWASP ZAP candidato), secret scan, fuzz de parsers, revisão manual | Sem P0/P1 abertos aplicáveis; não tratar scanner limpo como ausência de vulnerabilidade. |
| Falhas e recuperação | Probes processuais, kill checkpoints, filesystem artificial com ENOSPC, PG/Redis indisponível, VM/NAS isolado e restore | Invariantes, recovery e evidência independente. |
| Carga | k6/Locust ou harness local candidato, datasets sintéticos por tamanho e usuários; spike, stress, soak, saturação | Medir p95, p99, RAM, CPU, I/O, erros, locks, filas; comparar baseline e limites aprovados. |
| UX/a11y | Design system vigente, teclado, zoom, tema, leitor de tela, toque; teste visual e estado de erro/salvamento | Sem perda de acesso a ação, sem confirmação falsa; WCAG AA/ABNT aplicável. |

Testes de propriedade (fuzz com seed) são adequados para caminhos, serialização, parsers, grants, importação, nonce/formato, árvores e journal. Técnicas de equivalência, limites, tabelas de decisão e transições de estado cobrem regras complexas; mutation testing candidato para verificar qualidade de asserts (especialmente autorização), sem tornar obrigatório ferramenta ou porcentagem arbitrária. Teste determinístico de falha reproduzível tem prioridade sobre número de casos. Flaky é defeito de qualidade; repetir para diagnosticar, não transformar rerun em sucesso silencioso. Registrar timeout, skip e motivo.

### 15.2 Matriz mínima de cenários rastreáveis

| ID | Requisitos/controles | Cenário e oráculo verificável |
|---|---|---|
| TQ-02 | RF-04, RNF-01, SEC-06 | Usuário A solicita ID de B, lista/contagem/history/Range/export/search/grant: negação consistente, sem bytes ou metadados de B, nenhuma mutação. |
| TQ-03 | RF-01/17, SEC-02/05 | Login inválido, sessão fixada, logout, reset, conta desativada, troca de e-mail, revogação concorrente, CSRF: credencial anterior negada, token único, nenhuma senha/log; SMS ausente. |
| TQ-04 | RF-05, RNF-03, EST-02 | Dois clientes salvam mesma versão: um confirmado, outro 409, rascunho preservado, nenhuma revisão perdida. |
| TQ-05 | RF-05, RNF-03 | Kill em prepare/write/link/fsync/commit/resposta, corrupção, ENOSPC: sem 2xx indevido; último commit verificável, reconciliação idempotente sem exclusão. |
| TQ-06 | SEC-03/04, RNF-02 | Ciphertext/tag alterados, chave errada, troca de objeto, rotação interrompida, restore de chave antiga: falha fechada, sem plaintext/overwrite indevido. |
| TQ-07 | RF-08/10, RNF-08, SEC-07/08 | Markdown/XSS, SVG hostil, PDF ativo, ZIP bomb/traversal/XXE, MIME falso, SSRF: não executa, não egressa, não sai do escopo; memória/tempo limitados. |
| TQ-08 | RF-11, RNF-06, REC-01 | Importar/editar/exportar/reimportar dataset Obsidian sintético: bytes e estrutura preservados conforme formato, notas protegidas não vazam, falhas parciais declaradas. |
| TQ-09 | RF-13, RNF-07/10, REC-02–05 | Backup pareado + restore limpo independente, corrupção e chave errada recusadas, ACL, lixeira, originais, flags r20 e revisões presentes; medir RPO/RTO real. |
| TQ-10 | RNF-05/08/12, SEC-09 | Compose build limpo, portas isoladas, proxy/TLS, Host forjado, cookies/no-store inclusive erro, sem DB/Redis públicos; readiness falha quando dependência crítica indisponível. |
| TQ-11 | EST-01/03, RNF-03 | Deadlock/retry, revogação durante job, fila duplicada, restart/evicção, falha Redis: sem perda ou bypass; replay idempotente e estado falho rastreável. |
| TQ-12 | SEC-10, RNF-02/12 | Marcador sintético em password/body/header/query/path: não aparece em log, trace, erro, cache, fila, artefato ou dump onde proibido. |
| TQ-13 | RNF-04/10/11 | Build por lock/digest, audit/SBOM/licença, upgrade de cópia restaurada, falha em migration: origem preservada, sem dependência regenerada em ZIP; rollback recuperável. |
| TQ-14 | EST-04/05, CX-RNF-07/08 | Carga concorrente, arquivos grandes, grafo e importação, soak/restart: sem OOM silencioso, leaks crescentes ou sucesso falso; métricas dentro da capacidade aprovada. |
| TQ-15 | RF-08, RNF-09 | Browser real com API real: notas protegidas, erro de save, aba/conta trocada, 409, teclado, zoom e tema; sem perder conteúdo ou revelar outra conta. |
| TQ-16 | SEC-05, futuro e-mail | SMTP fake para unit, servidor SMTP local de laboratório para entrega; replay, expiração, scanner de links, timeouts, mudança de e-mail e falha de envio: nenhuma validação indevida, nenhum token exposto. |

Cada caso precisa registrar precondição, dataset sintético, ações, resultado esperado, resultado observado, evidência, versão/ambiente e limpeza **apenas do laboratório descartável**. Oráculo inclui estado final no banco e filesystem, não apenas código HTTP. Mapear IDs locais aos RF/RNF e CX existentes na ERS. Matriz ASVS detalhada por requisito versionado deve ser construída na execução de hardening: ID oficial, aplicabilidade, controle local, teste, evidência e risco. Não inventar ID de cláusula ou marcar ASVS aprovado só por citar o padrão.

### 15.3 Gates por mudança

| Alteração | Gates obrigatórios além de revisão documental |
|---|---|
| Documentação/regra | Consistência, links locais, ausência de contrato contraditório, baseline/diff e integridade do pacote. Testes funcionais não relacionados podem ser N/A justificado, sem apagar falhas anteriores. |
| Frontend visual | Lint/typecheck/build, Node tests, navegador, UX/a11y; se tocar renderização, persistência, autorização, sessão ou clipboard, testes de segurança e HTTP reais. |
| Backend/ACL/sessão | Unit, Feature, integração PG real, teste negativo WSTG/ASVS aplicável, concorrência, smoke E2E, logs e regressão. |
| Schema/storage/chaves | Gates anteriores + falhas, migration em cópia, backup/restore independente, perda de chave e integridade. P0 obrigatório. |
| Importação/preview/integrações | Fuzz/corpus hostil, limites, sandbox, egress, ACL, streaming, falhas parciais, testes de recuperação. |
| Infra/dependência | Auditoria de versões/licenças, build, smoke Compose real, permissões, rede, restore/upgrade conforme impacto e observabilidade. |
| Candidato a uso real/segredos | Todos P0/P1 aplicáveis, build/runtime real, teste de host/NAS, restore independente, evidência criptográfica, avaliação independente de segurança e aceite autorizado. |

### 15.4 Comandos reproduzíveis para futuro ambiente isolado

Não executar em computador do mantenedor, volumes reais ou produção. Sem acesso a GitHub. Dependências devem ser previamente resolvidas de fontes permitidas, `.env` exclusivamente sintético, instância com projeto e volumes únicos. Conferir comandos existentes e seus parâmetros na nova baseline; não copiar cegamente exemplos. Guardar saída redigida e exit code. `phpunit.xml` força ambiente de teste e a suite padrão não inclui Integration; preparar configuração PG dedicada e confirmar banco descartável antes de rodá-la. Os testes de integração podem exigir scripts/flags próprios (ler classes/probes). Não mudar configuração de produção para rodar teste.

```bash
# Dentro de cópia de trabalho isolada; sem .env real.
composer validate --strict --no-check-publish
composer check-platform-reqs
composer audit
vendor/bin/pint --test
php artisan test --testsuite=Unit
php artisan test --testsuite=Feature
npm ci --engine-strict
npm test
npm run typecheck
npm run build
npm audit
python3 -B -m unittest discover -s tests/probes -p test_repository_structure.py
python3 -B -m unittest discover -s tests/probes -p test_backup_format.py
python3 -B -m unittest discover -s tests/probes -p test_bootstrap.py
# Seguir runbook e fixtures de Integration para PostgreSQL 17, Redis 7,
# storage e HTTP reais. Nunca executar backup/restore sobre o projeto original.
```

`composer audit`/`npm audit` consultam serviços de vulnerabilidade/registries públicos; usar conforme política de privacidade, sem transmitir código privado. Não alegar que estes comandos foram executados nesta sessão salvo evidência explícita. `npm ci` pode rodar scripts de dependências; revisar lock e origem. `scripts/bootstrap.py check` é pré-verificação de ambiente configurado, não inicializar chave real para passar. O `check_repository_structure.py` histórico usa Git local; sem metadados Git, executar testes puros e revisar inventário equivalente, ou planejar adaptação local, nunca consultar remoto. Não remover proteção de schema para passar testes.

## 16. Checklist permanente antes, durante e depois de TODO prompt (TQ-17)

Este é o contrato de revisão do agente. A consulta é obrigatória até para tarefa visual: alterações de renderização podem criar XSS, revelar notas ou modificar a fonte. A execução dos ensaios é proporcional ao impacto, não opcional para risco crítico.

### ANALISAR

- [ ] Adotar último ZIP autorizado, verificar SHA-256/CRC, extração segura, `AGENTS.md` aplicáveis, índice/docs, ADRs, requisitos, configs, código e testes pertinentes. Não misturar revisões. Identificar fontes indisponíveis e conflitos.
- [ ] Definir escopo, requisitos, ameaças, classificação, superfícies de entrada/saída, dependências reais e impacto em dados, ACL, crypto, backup e UX. Comparar com baseline de implementação; diferenciar hipótese e achado confirmado.
- [ ] Pesquisar fontes oficiais quando normas/versões/segurança forem relevantes. Registrar data e edição. Não enviar segredos ou conteúdo privado.

### PLANEJAR

- [ ] Descrever solução mínima, alternativas, invariantes, aceite, cenários de falha, compatibilidade, migração e rollback. Classificar impacto P0/P1/P2/P3. Proibir mudança de stack/arquitetura não aprovada.
- [ ] Selecionar TQ aplicáveis e condições reais de execução; identificar hardware/serviço indisponível. Segurança, integridade e restore são gates, não tarefas finais opcionais.

### IMPLEMENTAR

- [ ] Executar somente mudanças autorizadas, pequenas e revisáveis; preservar dados e contrato de outras features. Backend autoriza, valida e trata falha; nenhuma escrita destrutiva implícita. Não introduzir SMS, logging privado ou dependência externa obrigatória.
- [ ] Sincronizar código, testes, docs, AGENTS e changelog afetados. Revisar diff sem mascarar falhas. Em pesquisa/plano, não alterar código/config operacional; registrar regras e propostas.

### TESTAR

- [ ] Executar testes aplicáveis em ambiente isolado, reais quando o comportamento depende de PG/Redis/filesystem/HTTP; verificar regressão e casos negativos. Não contar mock ou lint como integração.
- [ ] Se houver falha, diagnosticar e corrigir apenas no escopo autorizado; repetir até aceite ou bloqueador real. Preservar evidência original. Não inventar dependências, métricas, RPO/RTO, cobertura ou homologação.

### VALIDAR, REGISTRAR E EMPACOTAR

- [ ] Para cada controle, marcar `aprovado`, `falhou`, `não executado` ou `não aplicável` com justificativa e evidência. Estado de controle de produto pode ser `implementado não verificado`, `proposto`, `bloqueador` ou `verificado no escopo`.
- [ ] P0/P1 não resolvido ou evidência crítica ausente impede homologação e uso com dados importantes; entrega de laboratório pode existir marcada experimental. Não declarar segurança integral, conformidade ou certificação por documentação.
- [ ] Registrar `.artifacts/logs`, `relatorios`, `evidencias` com mesmo ID de execução, versão/hash, ambiente, comandos, códigos de saída, resultado e limitações. Logs sem conteúdo privado. Somente para distribuição solicitada, preparar manifesto e pacote, preservar ocultos necessários e histórico, excluir caches/dependências/segredos/volumes. Validar CRC, caminhos, ausência de secrets e diff; não reutilizar nome de versão para conteúdo diferente. Sem mudança real, não gerar ZIP novo.

Modelo de registro (não preencher aprovação sem teste):

```text
Baseline / hash:
Objetivo e requisitos:
Controles SEC / EST / REC / TQ aplicáveis:
Risco / ameaça / invariantes:
Mudança e arquivos:
Teste | ambiente | comando | saída | estado | evidência:
Critério observado / resultado:
Backups, recuperação e rollback:
Pendências, decisões não autorizadas e riscos residuais:
Status: experimental / não homologado / aceite delimitado
```

## 17. Roadmap de endurecimento por dependência

Esta ordem é recomendação técnica, não autorização para mudar código nesta entrega.

| Fase | Entrega | Condição de avanço |
|---|---|---|
| S0 — congelar riscos atuais | R25 preservada, gate local por inventário, build real, registrar A01–A14, manter loopback e dados sintéticos | Nada de credenciais reais; reproducibilidade demonstrada. |
| S1 — recuperabilidade | Expandir `backup_schema.py` e contrato para lixeira/originais/flags r20, snapshot pareado, restore limpo e falhas reais | A03 resolvido por medição PG17, evidência de bytes/ACL/estado e recuperação de chaves; não fabricar hash. |
| S2 — hardening base | TLS/proxy, papéis PG, ACL Redis, sessões, autorização concorrente, auditoria e importações hostis | TQ-02/03/05/07/10/11/12 aplicáveis aprovados; P0/P1 da fase resolvidos. |
| S3 — backup cifrado e custódia | Envelope criptográfico revisado, destino independente e recuperação offline | Restore de backup cifrado em host limpo, chave errada recusada, sem staging indevido. |
| S4 — criptografia de conteúdo | ADR do modelo de chaves e perfil, migração recuperável, históricos/anexos/metadados, avaliação de busca/preview | TQ-06/09/12 reais, restore de gerações, auditoria de desenho independente. Não perder portabilidade. |
| S5 — identidade futura | E-mail verificação/recuperação segura, sem SMS; proposta de passkeys/TOTP sem mensagens em decisão separada | TQ-03/16 e modelo de recuperação criptográfica aprovado; nenhum bypass quando SMTP falha. |
| S6 — estabilidade física e operação | Ensaios NAS/host, capacidade, métricas, RPO/RTO, atualizações, incidentes e restore periódico | P0/P1 encerrados com evidências no build exato; aceite autorizado de operação. |

S2 e desenho de S3/S4 podem avançar em paralelo sem transformar os dados atuais; S1 é pré-requisito para migrar dados. Priorizar o que reduz perda/vazamento antes de novas funcionalidades visuais. E2E e MFA forte não são contratos previamente implementados: decisões específicas sobre interoperabilidade, compartilhamento, busca e recuperação permanecem abertas. Não transformar Cianita em gerenciador de senhas completo por implicação; objetivo é armazenar conteúdo sensível com segurança, não adicionar autofill, sincronização de credenciais ou extensão de navegador sem autorização.

## 18. Fontes técnicas complementares e revisão periódica

A fundamentação principal encontra-se nas seções respectivas. Referências públicas verificadas nesta pesquisa, agrupadas para reuso: [OWASP ASVS 5.0.0 — downloads](https://asvs.owasp.org/downloads/), [OWASP WSTG](https://owasp.org/projects/web-security-testing-guide), [NIST SSDF](https://csrc.nist.gov/Projects/ssdf), [NIST 800-63B-4 — autenticadores](https://pages.nist.gov/800-63-4/sp800-63b/authenticators/), [Laravel 13 — testing](https://laravel.com/docs/13.x/testing), [email verification](https://laravel.com/docs/13.x/verification), [password reset](https://laravel.com/docs/13.x/passwords), [PG17 pg_basebackup](https://www.postgresql.org/docs/17/app-pgbasebackup.html). Referências citadas não implicam adoção automática de APIs ou ferramentas. Para Design System, conservar a direção visual aprovada na r25 e usar as fontes de pesquisa visual como referência, sem substituir contratos editoriais.

Fontes locais: ERS v0.1 (`RF`, `RNF`, `CX`, T01–T09, D06), plano/prompts ERS, `skill-engenheiro-software.md`, `cianita-pesquisa.md`, `desing.md`, `Cianita_Padroes_de_Design_Web_v0.2.md` (referência de design); no ZIP, `AGENTS.md`, `README.md`, `docs/README.md`, `docs/ESCOPO_E_REQUISITOS.md`, `docs/ROADMAP.md`, `docs/HANDBOOK.md`, `docs/RUNBOOK.md`, ADRs de consistência, identidade, ACL, previews, backup e proteção r20, `docs/SEGURANCA/`, `docs/INFRAESTRUTURA/`, `docs/DESENVOLVIMENTO/TESTES_E_QUALIDADE.md`, manifesto e relatório r25. A análise focou as partes pertinentes à segurança e recuperação; não é leitura exaustiva de cada implementação experimental ou ensaio histórico. Se uma fonte histórica exigir GitHub/CI remoto, prevalece a regra local atual.

Revisão da norma interna: a cada alteração de stack, modelo de ameaça, armazenamento, criptografia, backup/restore, identidade, integração, vulnerabilidade relevante ou novo padrão oficial. Registrar alteração sem apagar histórico. A regra permanente é revalidar, não repetir mecanicamente o mesmo checklist com marcações verdes.

## 19. Evidências desta pesquisa e limite de aceite

Ver relatório de entrega r26 e evidências no ZIP. Testes de formato de backup na baseline já demonstraram que o registro de schema não reconhece migrations atuais; a falha é mantida, não mascarada. O frontend Node passou, mas build e execução integrada não estão homologados. Nenhum código, config operacional, migration, algoritmo, SMTP ou serviço foi modificado por esta tarefa. A entrega documenta regras recorrentes e diagnóstico parcial verificável, não corrige os bloqueadores nem torna a r25/r26 segura para credenciais reais.
