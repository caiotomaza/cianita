# Modelo de ameaças — visão inicial

**Escopo:** navegador ↔ Laravel ↔ PostgreSQL/Redis/filesystem, e interfaces externas futuras (n8n, importação, webhooks, proxy). Modelo de desenho; **não substitui pentest ou auditoria concluída**.

## Ativos e fronteiras de confiança

- **Alto valor:** conteúdo Markdown, anexos, segredos, hash de senhas, tokens e backups.
- **Superfícies:** login, sessão, rotas de cofre, uploads futuros, ZIP, renderizador Markdown, webhooks, CLI, volumes e rede Docker.
- **Fronteiras:** internet/rede privada → proxy; navegador → Laravel; Laravel → volumes/banco; worker → chamadas externas; administrador → contêiner/host.

```mermaid
flowchart LR
 B[Navegador não confiável] -->|sessão + CSRF| L[Laravel: autenticar e autorizar]
 L --> D[(PostgreSQL)]
 L --> F[(Arquivos privados)]
 L --> R[(Redis)]
 N[n8n externo futuro] -.->|token / HMAC| L
 L -.->|webhook validado| N
```

## Ameaças prioritárias

| Categoria | Exemplo | Controle existente | Controle ainda necessário |
| --- | --- | --- | --- |
| Identidade/impersonação | Roubo de sessão, brute force | Throttle, regeneração de sessão, auth | HTTPS validado, 2FA, detecção e revogação |
| Autorização/IDOR | Abrir nota de outro cofre | VaultPolicy, checagem de vínculo | Cobertura de todos os recursos futuros |
| Integridade | Crash DB/filesystem, concorrência | Versionamento otimista, temporário | Journal e recovery testado |
| XSS | Markdown com HTML/script | Não há preview rico atual | Sanitizador, CSP, testes de URLs |
| Upload/importação | ZIP traversal, symlink, bomba de descompressão | Recursos ausentes | Validação e quotas antes da entrega |
| SSRF | Webhook aponta para rede interna | Webhook ausente | Allowlist, DNS/redirects, egress |
| Divulgação | Logs/telemetria e backup com notas | Resposta API no-store | Redaction, criptografia e restore seguro |
| Negação de serviço | Arquivos grandes, consultas excessivas | Tamanho de `body` limitado | Quotas, paginação, rate limits, limites de jobs |
| Supply chain | Dependências mutáveis e imagens sem pin | CI funciona | Lockfiles, SBOM, scans, fixação de versões |
| Elevação de privilégio | Editor vira proprietário | Policy limitada | Fluxos de papel auditáveis e testes negativos |

## Regras de engenharia segura

- Tratar títulos, conteúdo, caminhos, ZIP, URLs e JSON de integrações como entradas hostis.
- Validar permissões no servidor e revalidar workers/arquivos temporários.
- Nunca renderizar Markdown não confiável diretamente como HTML bruto.
- Evitar conteúdo e segredos em logs, eventos e respostas de erro.
- Não publicar DB/Redis; em acesso externo, exigir proxy HTTPS configurado e testado.
- Separar backup exportável de cofre de backup de desastre contendo chaves e metadados.
- Testar recuperação e verificação de integridade antes de usar dados insubstituíveis.

## Gatilhos de revisão

Alterações em autenticação, papéis, notas, anexos, importação, backup, integração e rede exigem atualizar o modelo de ameaças e critérios de teste no mesmo PR. Documento vinculado à [matriz](MATRIZ_DE_ACESSO.md), [dados](DADOS_E_PRIVACIDADE.md) e [registro de riscos](../REGISTRO_DE_RISCOS.md).

## Ameaças de grupos e convites (proposta)

| Ameaça | Controle candidato ainda não operacional |
| --- | --- |
| IDOR de convite / outro destinatário | Vincular grupo e destinatário autenticado; releitura sob lock |
| Replay / expiração concorrente | Transição condicional de pending e vínculo único na mesma transação |
| Último proprietário / corrida de transferência | Serializar mutações do grupo, verificar estado final e conta ativa |
| Escalada por gestor / acesso implícito | Papéis de gestão separados de ACL, negar escopo não suportado |
| Revogação / job antigo | Revalidar conta, vínculo e concessão antes de operar/publicar |
| Auditoria com dados privados | Alvos opacos, sem tokens ou conteúdo; D05 pendente |

A [ADR 0004](../DECISOES/0004-identidade-e-espacos.md) registra regras candidatas; testes em memória não comprovam exclusividade, atomicidade, autorização HTTP ou auditoria de grupos. A regressão de cofre cobre somente ausência de concessão por papéis de grupo no pivot existente.

## Árvore lógica e nomes (proposta)

Colisões de Unicode/case, segmentos especiais, ciclos, ancestrais de outro cofre e mudança de audiência são riscos de integridade e autorização. A [ADR 0005](../DECISOES/0005-caminhos-logicos.md) registra validação candidata e necessidade de constraints, locks, revalidação de autorização, versão e prévia de links. Igualdade de mapas fornecidos não autoriza movimento; nomes lógicos nunca alimentam diretamente APIs de filesystem. Nenhum novo endpoint ou acesso foi habilitado.

## Enumeração de notas e ACL candidata

A resolução global de UUID antes da autorização distinguia nota existente no cofre privado de nota ausente (403/404). Agora Gate precede a busca limitada ao cofre, com UUID validado antes da consulta; regressões HTTP verificam inexistência/escopo/estado e hashes. Isso não oculta a existência do cofre (403/404 ainda dependem do cofre), nem prova resistência temporal. A [ADR 0006](../DECISOES/0006-acl-cofres-pastas.md) propõe revalidação serializada de ACL na publicação e quarentena de operações revogadas; o journal ainda não registra ator, e reconciliação pode publicar prepared sem revalidar usuário. Bloqueador P0 mantido; sem novas rotas ACL.

## Interface e acesso obsoleto

A apresentação usa apenas metadados do próprio vínculo retornados pelo servidor. Operações da interface são serializadas para não misturar respostas de cofres/notas; 401/403/404 encerram contexto privado observado, sem promessa de revogação instantânea em abas inativas. Rascunho sujo fica oculto em memória, sem recuperação implementada; recarregar acessos exige confirmação de descarte. Não criar autocomplete de usuários, grant ou link público enquanto D02 não for aprovada; prevenir enumeração e revalidar no backend a cada mutação. Risco de perda do rascunho ao fechar a página permanece.

## Tarefa 10 — controles candidatos de preview e rascunho

A PoC não é exposta a tráfego: Markdown intermediário jamais entregue; projeção de tags fixas sem atributos ativos, nenhum href/src, mídia externa ou HTML cru executável; caminhos candidatos não equivalem a autorização. A proteção ainda requer ensaio de navegador contra XSS/mXSS, CSP efetiva, ausência de tráfego externo, limites/DoS e validação de links/imagens pelo servidor após ACL. Não ativar por pressuposição. Rascunho em memória por contexto não é backup; perda de acesso observada elimina referências internas, não garante revogação instantânea ou apagamento físico. Não armazenar conteúdo em storage persistente, logs ou telemetria. Ver [editor](../ARQUITETURA/EDITOR_E_INTEROPERABILIDADE.md).

## Tarefa 11 — referências e índice como superfície de divulgação

Metadados derivados são privados como Markdown. Nunca retornar candidatos invisíveis, backlinks privados, contagens globais, aliases, propriedades ou existência por erros/cache/timing. Análise de laboratório não resolve URLs, não interpreta YAML geral nem executa HTML/objetos; fonte inválida/fora do subconjunto fica sem índice, não se converte. Snapshot somente de notas autorizadas atuais; índice ausente/versão/hash divergente bloqueia visão, e registros invisíveis não participam de resultado. Não confundir teste puro com autorização concorrente; futura consulta deve aplicar Policy e filtro no banco, revalidar publicação/entrega, mitigar canais laterais e proteger derivados/filas/backups. Colisão privada em rename deve bloquear sem identificar candidato; prévia de laboratório não conhece namespace completo e não autoriza execução. Ver [matriz](MATRIZ_DE_ACESSO.md) e [editor](../ARQUITETURA/EDITOR_E_INTEROPERABILIDADE.md).

## Tarefa 12 — acervo e quarentena

Original hostil é não confiável mesmo com extensão/MIME/assinatura válidos. Rejeitar traversal, symlink/TOCTOU, nomes enganosos, ZIP bombs, macros, objetos ativos, XML externo, PDF ativo/criptografado, imagens truncadas e saturação; limitar entrada antes/durante streaming, inspeção e expansão efetivas. PoCs de bytes/inventário não provam segurança estrutural; manifesto não pode vir do cliente. Scanner local exigido nunca faz fallback por indisponibilidade; resultado preso a hash e política. Nunca revelar ID, nome, tamanho, hash, Range, progresso ou erro de original privado antes de autorização; cache privado e sem URLs públicas. Revalidar revogação na publicação e em cada download; não logar conteúdo. Sem upload/quarentena físicos, rotas, scanner ou visualizadores. Ver [ADR 0007](../DECISOES/0007-originais-privados.md).

## Tarefa 13 — conversão isolada
Job Redis separado não impede egress/SSRF, acesso a segredos, storage global ou outros jobs. Sandbox candidato com processo/contêiner descartável, staging por tentativa, sem credenciais, mounts ou rede, limites e término efetivo; host/kernel ainda fronteira de confiança. Verificar saída hostil, revogação, chave e hash antes de publicar. Sem conversor ativo. Ver [ADR 0008](../DECISOES/0008-previews-isolados.md).

## Tarefa 14 — leitor PDF candidato
Não confiar em PDF ativo, parser ou URLs; negar ações, scripting, anexos, formulários e referências externas, CSP restritiva, worker local e Gate em cada Range/preview. Ensaio com PDF.js pinado e Chrome sintético não garante isolamento do navegador real, zero vulnerabilidades ou revogação HTTP. Sem exposição de viewer enquanto ADRs 0007/0008 e D03/D04 pendentes. Ver [ADR 0008](../DECISOES/0008-previews-isolados.md).

## Tarefa 15 — OOXML e conversor
Rejeitar partes desconhecidas, DTD/XXE, campos/DDE, links externos, macros, arquivos especiais e excesso de expansão antes de conversão; não confiar somente em extensão, MIME ou configurações do LibreOffice. Sandbox de laboratório sem rede e mounts, com perfil exclusivo e limites. Validação de saída, ACL, scanner, TOCTOU, isolamento host e corpus amplo não homologados. Ver [ADR 0008](../DECISOES/0008-previews-isolados.md).

## Tarefa 16 — XLSX
Negar partes e relações desconhecidas, DTD/XXE, macros, DDE, links, fórmulas externas, expansão e células acima do limite; sem motor de cálculo, HTML, URL ou exportação Office. Visibilidade de aba não equivale a ACL; cache visível pode conter informação previamente calculada e original autorizado contém ocultas. Revalidar acesso e versão/hash por página, nunca confiar em projeção do cliente. Sandbox e grade de laboratório sem ativação; ver [ADR 0008](../DECISOES/0008-previews-isolados.md).

## Tarefa 17 — busca e projeções
Índice e snippets têm classificação privada; nunca usar índice como ACL, não registrar termos/trechos/parâmetros, não expor caminhos/breadcrumbs de ancestrais privados ou contagens globais. Bound parameters, FTS sem operadores de cliente, limites, comparação de versão/hash e revisão ativa, revogação direta consultada no SQL, texto simples. Riscos residuais: corrida em voo, timing, saturação, corrupção pós-indexação, logs de banco e autorização de grupo/pasta; sem ativação. Ver [ADR 0009](../DECISOES/0009-busca-autorizada.md).

## Tarefa 18 — ZIP de portabilidade
Recusar traversal, nomes conflitantes, dotfiles, symlinks, tipos especiais, expansão/contagem excessivas, manifesto divergente e formatos fora da triagem. ZIP de laboratório lido sem extrair; conteúdo não executado. Riscos residuais: headers adversariais, TOCTOU, scanner, cotas/timeout reais, publicação parcial, ACL/expiração concorrentes, referência literal a conteúdo privado. Não ativar antes de controles operacionais. Ver [ADR 0010](../DECISOES/0010-portabilidade-cofres.md).

## Tarefa 19 — defesa local
Reduz superfície de host/origem, cache, framing, recursos externos e privilégios app/worker; Host não é isolamento de rede. Não confiar em X-Forwarded-* arbitrário; acesso remoto permanece desabilitado. MFA candidata não mitiga phishing em tempo real, replay concorrente ou perda de chave; exige recuperação e revogação reais. Readiness sem detalhes e sem prova de consistência; logging de todas as camadas e retenção pendentes. Ver [ADR 0011](../DECISOES/0011-hardening-operacional.md).

## Tarefa 22 — extração e índice de documentos
Texto extraído é conteúdo privado; não registrar texto, termos, trechos ou nomes. Fonte rejeitada/quarentenada, saída inválida ou versão divergente não publica; ACL direta consultada na publicação e consulta PostgreSQL de laboratório. Revogação após commit não depende de remoção assíncrona da linha. Abas ocultas e caches de fórmula excluídos no corpus; PDF ativo não aprovado na fixture, sem detector geral. Riscos: resultado forjado, scanner indisponível, corrida em voo, vazamento por timing/SQL/APM, saturação e ACL granular ainda não operacionais. [ADR 0009](../DECISOES/0009-busca-autorizada.md).

## Tarefa 23 — grafo e preferências
Filtrar antes de resolver e serializar; sem grau, contagem, nomes ou arestas do universo privado, sem aliases/caminhos brutos. Preferências de outro ator/cofre negadas; revogação observada limpa cliente, resposta tardia recusada. Risco residual de corrida em voo, timing, origem incompleta e retenção de preferências; D01/D02/D05/D08 pendentes. [ADR 0005](../DECISOES/0005-caminhos-logicos.md).

## Tarefa 24 — automação (PoC)

Token roubado, escopo lateral, revogação após enqueue, replay, duplicação, DNS rebinding e redirecionamento são ameaças. Candidato restringe ação/cofre/pasta, interseção de ACL fornecida, expiração e hash, HMAC/janela, classificação de duplicatas e destinos HTTPS exatos com IP global. Sem transporte, não comprova bloqueio de egress, reserva atômica ou consistência de revogação concorrente. Não registrar headers, corpo, URL privada, segredo ou hash de token; auditoria futura apenas ator/alvo opaco, ação, resultado e instante. [ADR 0003](../DECISOES/0003-api-e-eventos.md).

## ACL persistida (08)

Ameaças: IDOR, união indevida de poderes delegados, reativação de grant derivado após saída, ancestral privado, revoke/regrant durante PREPARED e mudança de audiência. Controles: escopo por FK, snapshot atual, filtro SQL, origem única, revogação terminal, lock de identidade/cofre e epoch. Resposta autorizada em voo e cópias já entregues não são revogáveis; sem cache de capacidades. Serialização ampla e resolução de árvore integral são riscos de latência; sem medida de produção. Gestão/auditoria completas ainda dependem de 09.

## Revisão local r8 — grupos e avatares

A inspeção administrativa expõe apenas metadados de grupo e membros, não notas ou ACL implícita; é auditada em `group_events` (detalhe) e logs de IDs (diretório/foto). Não inserir o administrador como membro. Informar a supervisão de metadados na política de privacidade. Avatares têm limite e validação PNG, armazenamento privado e resposta autenticada no-store. Revogação de acesso deve impedir novas requisições; cópias já recebidas não são recuperáveis. Testes Feature de isolamento acrescentados, não executados sem runtime. Ver [r8](../DESIGN/INTERACOES_R8.md).

### Refinamento local r13

Grafo sem teto agregado não significa remover validações defensivas. Snapshot integral autorizado continua serializado; escopo parcial não expõe títulos/contagens e análise incompleta não escolhe aliases incertos. O consumo sob lock e payload proporcional requer teste de saturação e concorrência; manter throttling e no-store. [Risco r13](../REGISTRO_DE_RISCOS.md#r13--mapa-mental).

## Revisão local r15 — anexos na leitura

Não copiar `src` de Markdown; apenas construir URL interna a partir de UUID autorizado. Rota de imagem reautoriza leitura/download, valida bytes/hash/MIME/dimensões e nega SVG/HTML/URI externa. CSP e no-store preservados. Trânsito separado e loading lazy. Acesso revogado não pode autorizar nova entrega; bytes já recebidos pelo usuário não são recuperáveis. Validar ACL/revogação e arquivos corrompidos em integração real. [Entrega](../DESENVOLVIMENTO/ENTREGA_LOCAL_R15.md).

### r20 — bloqueio por senha

Controle no servidor por nota Markdown e senha atual do titular. Não confundir com proteção contra operador do host, cópia já entregue ou leitura de anexos independentes. Não registrar senha nem conteúdo. Negar escrita no preparo/publicação do journal, bloquear leitura/histórico/download/preview e excluir conteúdo protegido de busca/grafo; recusar exportação integral. Revalidar concorrência, ACL e restauração em laboratório. [ADR 0019](../DECISOES/0019-protecao-individual-notas.md).
