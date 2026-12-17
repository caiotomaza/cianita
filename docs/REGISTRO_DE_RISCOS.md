# Registro de riscos do projeto

**r37 — menu responsivo e evidência visual:** build e navegador real indisponíveis neste executor; riscos residuais de interação de foco, sobreposição em janela curta e regressão de layout exigem ensaio em laboratório. A incompatibilidade de backup da R36 foi reconfirmada sem alteração de migrations. [Entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R37.md).

**r36 — sessão persistente:** janela de abuso de dispositivo/cookie comprometido aumenta com Relembrar marcado. Mitigar com prazo absoluto, opção desmarcável, orientação de saída em equipamento compartilhado, proteção de cookie e revogação. Homologar replay/revogação concorrente, PostgreSQL e backup limpo antes de produção. Retenção física de sessões invalidadas por inatividade pode alcançar 30 dias até GC. [Contrato](DESIGN/LOGIN_R36.md).

**r35:** preferência local de navegação expõe IDs/posições a quem acessa o perfil do navegador; não guarda conteúdo, revalida ACL e descarta preferência quando observa perda de acesso. Estado pode ser perdido por limpeza de storage/porta nova; não equivale a backup ou log de auditoria. [Contrato](DESIGN/RETOMADA_WORKSPACE_R35.md).

**r33 — risco residual de importação concorrente:** fila em memória depende da aba e do runtime/locks do servidor; não há retomada durável, autorização continua server-side, projeção esconde novos cofres apenas nesta aba. Em outra sessão podem ocorrer 429, revogação, movimentação ou alteração simultânea; não repetir resposta incerta. Testar PostgreSQL/Redis/sessão e carga real. [Contrato](DESIGN/IMPORTACAO_E_FEEDBACK_R33.md).

**r31 — navegação por caminho:** projeções autorizadas são atualizadas antes de abrir por ID. Risco residual de renomeação/movimento entre consultas e abertura (sem transação única) e de comportamento visual/compilação não verificados. Testar corridas, ACL, foco e rascunhos no ambiente integrado; [contrato](DESIGN/BARRA_DE_ENDERECO_R31.md). Nenhum bloqueador anterior encerrado.

**r30:** falha de build TS2367 confirmada em Windows na r29; causa corrigida estaticamente, risco de compilação permanece até build integral. [Evidências](DESENVOLVIMENTO/ENTREGA_LOCAL_R30.md).

**r29:** nenhum P0 encerrado; guard de expurgo reforçado sem alteração de retenção, schema de recuperação ainda incompatível. Build e validação integrada pendentes. [Matriz A28-01–15](DESENVOLVIMENTO/ENTREGA_LOCAL_R29.md).

Classificação qualitativa inicial: **crítico** (perda/vazamento de dados), **alto** (impede operação confiável), **médio** (atraso/retrabalho) e **baixo** (impacto limitado). Não são probabilidades mensuradas. Proprietário indicado por **função**, não por pessoa.

| ID | Risco e situação | Severidade | Mitigação e critério de encerramento | Dono |
| --- | --- | --- | --- | --- |
| R-01 | Perda/divergência entre metadata DB e arquivo Markdown (aberto) | Crítico | [#3](https://github.com/caiotomaza/cianita/issues/3), journal, reconciliação e testes de falhas | Backend |
| R-02 | Ausência de restauração completa comprovada (aberto) | Crítico | [#4](https://github.com/caiotomaza/cianita/issues/4), snapshot consistente, checksum e restore em host limpo | Operação |
| R-03 | Autorização futura incompleta em anexos/exportações/jobs (risco de expansão) | Crítico | Guardas em todas as operações e testes IDOR por cofre | Segurança/backend |
| R-04 | Drift de dependências/imagens e vulnerabilidades (mitigado parcialmente; locks concluídos na #11) | Alto | [#2](https://github.com/caiotomaza/cianita/issues/2), manter locks/auditorias, pinagem da imagem PostgreSQL de CI ainda pendente e inventário de licenças | DevOps |
| R-05 | Exposição pública da alpha, sessões/cookies sem hardening de HTTPS | Alto | Manter loopback e rede privada; testar proxy/HTTPS antes de acesso remoto | Operação |
| R-06 | Importação maliciosa (ZIP bomb/path traversal, HTML, anexo executável) | Crítico | Limites, caminhos canônicos, sandbox e testes adversariais antes da feature | Backend |
| R-07 | Webhooks/tokens n8n permitirem acesso lateral | Crítico | Escopos por cofre, assinatura, antirreplay, auditoria, rate limit | Integrações |
| R-08 | Incompatibilidade com arquivos Obsidian e perda de referências | Alto | Matriz de formatos, roundtrip e indicação explícita de limitações | Produto |
| R-09 | Edição simultânea descartar conteúdo | Alto | Versionamento 409 atual; no futuro definir histórico e política de conflito | Backend/editor |
| R-10 | Prometer produção por ter CI verde | Alto | Gatilhos separados: CI ≠ homologação ≠ restore ≠ release; checklist bloqueante | Maintainer |
| R-11 | Proteções de branches não ativadas (aberto) | Médio | Configurar required checks e PR obrigatório no GitHub | Maintainer |
| R-12 | Uso elevado de armazenamento/anexos sem quota | Médio | Cotas, limites de upload, métricas e alertas | Operação |
| R-13 | Licenciamento e direitos de terceiros em componentes de UI | Médio | Atribuições e revisão de licenças; identidade própria, sem copiar ativos, marcas ou identidade visual de terceiros; pesquisa separada das especificações | Maintainer |

## Rotina

Cada risco deve ter issue/controle verificável, status e evidência de encerramento. Revisar antes de cada release; reabrir se a evidência deixar de valer. Novas funcionalidades de importação, exportação ou n8n exigem reavaliação de R-03, R-06 e R-07. Ver [ameaças](SEGURANCA/MODELO_DE_AMEACAS.md) e [checklist de release](DESENVOLVIMENTO/DEFINICAO_DE_PRONTO.md).

**R-01 — atualização experimental (tarefa 03):** FKs separadas, ausência de unicidade de PREPARED, reconciliação parcial e falta de idempotência de criação continuam abertas. A [ADR 0002](DECISOES/0002-consistencia-de-notas.md) registra PoC pura e ensaio de filesystem, não mitigação operacional comprovada. R-02 (restore) permanece bloqueador.

**Tarefa 18:** R-03/R-06/R-08/R-12 permanecem abertos. PoC de portabilidade reduz incerteza de formato, caminhos e hashes, sem mitigar operacionalmente ACL concorrente, publicação de lote, scanner, expansão sob saturação ou perda de referência. Ver [ADR 0010](DECISOES/0010-portabilidade-cofres.md).

**Tarefa 19:** R-05 mitigado parcialmente em laboratório por hosts/headers locais, redes e menor privilégio; exposição por proxy segue bloqueada. R-01/R-02/R-03 e R-12 não encerrados por readiness ou sinais em memória. R-04: auditorias de dependências não equivalem a scanner de imagens/SBOM. Ver [ADR 0011](DECISOES/0011-hardening-operacional.md).

**Tarefa 20:** R-01/R-02 mitigados parcialmente por ensaio candidato de snapshot e restore do núcleo em volumes separados, condicionado à CI. Riscos de escritores externos, ponto lógico sem fencing real, autenticação do manifesto, disco cheio, falha física, revogação posterior ao snapshot, retenção e host independente persistem. R-10: CI não homologa #4. [ADR 0012](DECISOES/0012-backup-pareado-laboratorio.md).

**Tarefa 21:** R-01/R-02/R-03/R-05/R-06/R-08/R-10/R-11/R-12 seguem sem encerramento por CI verde; matriz e verificador documental reduzem risco de declarar prontidão sem evidência. #3/#4/#5/#6/#9 permanecem abertas; host limpo independente, upgrade histórico, segurança e recuperação não homologados. [Relatório](DESENVOLVIMENTO/HOMOLOGACAO_ALPHA.md).

**Tarefa 22:** R-03/R-06 permanecem abertos; projeção isolada, filtro atual e limites de laboratório reduzem incerteza, não homologam scanner, ACL concorrente, fila real ou parser em produção. Índice e derivados são privados; risco de logs, corrupção, saturação e revogação em voo permanece. [ADR 0009](DECISOES/0009-busca-autorizada.md).

**Tarefa 23:** R-03 e R-08 continuam abertos. A projeção de relações só usa notas visíveis; evitar inferência por grau/contagens globais, preferências de outra conta, cache e resposta tardia. Faltam ACL granular operacional, concorrência, retenção de favoritos e auditoria de acessibilidade. [ADR 0005](DECISOES/0005-caminhos-logicos.md).

**Tarefa 24:** R-07 permanece crítico e aberto. Regras candidatas sem transporte ou persistência; risco de replay concorrente, DNS rebinding, vazamento no n8n, restore de credencial revogada e corrida de autorização não encerrado. [ADR 0003](DECISOES/0003-api-e-eventos.md).

## Conciliação 07/12/2026

R-10/R-11 abertos: [ADR 0013](DECISOES/0013-baseline-e-politica-alpha.md) separa gate de laboratório e físico sem retirar P0/P1; mesmo runner não prova restore independente ou durabilidade NAS. #9 sem proteção/autoexclusão; mantenedor configura e verifica oito checks. D04–D06: engenharia mede limites/recuperação em laboratório, operador define capacidade/energia/RPO/RTO reais e retenção com mantenedor; nenhum expurgo automático ou compromisso numérico sem evidência. Nenhum risco encerrado.

**Tarefa 00A:** R-13 reduzido no escopo de novos tokens e fontes do sistema, sem incorporar ativos/kit de terceiros; não encerrado para futuras dependências/leitores. R-10 permanece aberto. R-14 (médio, frontend): regressão de contraste, foco, zoom, texto longo, layout e mensagens de persistência; mitigação por tokens, teste de estados e navegador, revisão visual e auditoria de jornadas 19/24. Critério de encerramento: evidências integradas, leitor de tela e zoom real, sem perda de ação/conteúdo. Dono: frontend/qualidade. [Gate visual](DESIGN/TESTES_VISUAIS.md).

## Controle adicional — bootstrap

Risco de perda de configuração/chave ou execução inadvertida de migrations sobre instância existente: reduzido pelo fluxo sem sobrescrita, classificação conservadora e migration explícita (ADR 0015). Risco residual: identidade da chave histórica, corrida entre preflight e migration, recursos fora do projeto padrão, upgrade/restore e durabilidade física; requer operador exclusivo e recuperação comprovada. Não encerrar #3/#4/#9 com esse controle. Contexto allowlist reduz inclusão acidental, mas não substitui revisão de conteúdo e de segredos.

## Controle de recuperação — tarefa 02

R-01/R-02: guard de runtime, captura offline, schema/inventário autenticados, marker persistente e destino novo mitigam parcialmente inconsistência e publicação incompleta; verificar CI no SHA. Riscos residuais: root/Docker fora da fronteira, processos externos não cooperantes, perda da chave de backup/APP_KEY, revogações posteriores ao snapshot, quotas e tempo limite, mídia, retenção, upgrade entre builds e falha física. Não fechar #3/#4/#9 ou gate estável. [ADR 0016](DECISOES/0016-backup-operacional.md).

## Evolução do journal — tarefa 03

R-01/R-03: fsync, hardlink exclusivo, constraints compostas, epoch e autorização sob lock, aborto supervisionado e inventário ampliado mitigam perda e publicação revogada no núcleo. Risco residual: filesystem/NAS não comprovado, raiz/operador privilegiado, lock amplo por cofre, operação sem Idempotency-Key, rascunho somente memória, ausência de geração de autorização de grupos/conta futura, alias/objeto opaco ambíguo, migration legada e restore físico. Não fechar #3/#4/#6 por evidência de laboratório. [ADR 0017](DECISOES/0017-journal-duravel-autorizado.md).

Tarefa 04 parcial — R-01/R-02: dry-run compara origem com snapshot autenticado sob exclusividade; não autoriza publicação. Risco de falsa autoria/versão se reutilizar update e de aplicar sem prova de recuperação exige nova operação de journal, receipt de restore e testes de falha. Sem encerramento de risco.

R-01/R-02: marcador persistente, checkpoint HMAC, transação de lote, digest normalizado e objetos determinísticos reduzem risco de perda durante migração. Lote inteiro em memória/locks, espaço físico, comprometimento da chave/root, objetos temporários ambíguos e mudança de ponto impedem aplicação/reexecução automática. Verificar CI; sem homologação física.

## Tarefa 05 — identidade

A separação admin/cofre e revogação por geração mitigam escalada e reuso de sessão. Permanecem riscos de operador local comprometido, canal de entrega de credencial inadequado, serialização administrativa de muitos cofres e titular sem editor elegível; procedimento seguro, recusa padrão e escopo de pequenos grupos reduzem exposição. A ausência de MFA/recuperação pública é explícita; tarefa 20 permanece. Restore, navegação real e regressões PostgreSQL são gates da mudança de schema; indisponibilidade de infraestrutura de CI não comprova segurança. Não fechar #6 nem liberar produção.

## Grupos (06)

Mitigações: titular único, lock compartilhado, constraints diferidas, expiração inclusiva, estado terminal, auditoria, negação padrão e conteúdo independente. Riscos residuais: serialização ampla em grupos numerosos, titular indisponível sem sucessor, expiração materializada por operações (sem job periódico), associação sem ACL pode gerar expectativa incorreta; UI explicita limite. D02/08 e jornadas futuras permanecem. Root/operador é fronteira de confiança; não prometer revogação de resposta em voo. Gate de alpha e físico não concluídos.

## Árvore (07)

Mitiga travessia, colisões Unicode, ciclos e referência cruzada via normalização, chave de colisão, FKs e locks de cofre. Riscos residuais: custo de snapshot e trigger para árvores grandes; limites defensivos documentados, não cotas; diferenças futuras ICU exigem validação de chaves; namespace de notas/anexos na exportação, referências quebradas após rename/move (aviso sem reescrita); ACL uniforme atual não equivale a ACL granular. Negar movimentos entre cofres/alteração de audiência até 08–09. Nenhuma evidência física ou gate alpha concluído.

## ACL granular (08)

Mitiga escalada por união, IDOR, ancestral privado, revoke/regrant e publicação concorrente. Riscos residuais: lock global de identidade e cálculo integral por árvore/usuário, histórico de grants legados sem emissor conhecido, identificador de cofre de roteamento em entrada virtual, resposta entregue não revogável. Movimento de nota exige audiência igual e demais mutações de pasta com grants ativos são negadas; 09 conclui gestão/auditoria. Nenhuma homologação física.

**R-11 — exceção temporária de 11/12/2026:** merge ordinário em develop sem espera de CI remota aumenta risco de regressão integrada e acúmulo de validações pendentes. Mitigação: revisão de diff, testes disponíveis, registro por SHA, consulta em execução seguinte, reparo prioritário de falha relevante, preservação das proteções reais e restabelecimento do gate estrito antes da tarefa 24. #9 continua aberta; não publicar com evidência insuficiente. [ADR 0018](DECISOES/0018-integracao-temporaria-alpha.md).

## Riscos adicionais do pacote local r5

- Medição de Markdown é limitada e não representa alocação física. Cota exige protocolo transacional e backup compatível; não impor bloqueio falso nem purgar histórico.
- Preferências locais podem ficar desatualizadas; revalidar contra lista autorizada e nunca usar para conceder acesso. A limitação histórica da lixeira global e seus links individuais foi substituída pela paginação unificada r11.
- A API nova e o build Vite/Compose ainda não foram executados no runtime completo. Preservar dados, usar somente instância de laboratório e corrigir falhas observadas antes de release. Ver [entrega r5](DESENVOLVIMENTO/ENTREGA_LOCAL_R5.md).

## Revisão local r8

- R8-01: novo fluxo de foto privada exige ensaio integrado de autorização, desativação, carga e recuperação pareada; medição atual de armazenamento continua restrita a Markdown e não inclui fotos.
- R8-02: inspeção administrativa de metadados exige auditoria e transparência de política; não conceder acesso a conteúdo.
- R8-03: edição contínua por linhas tem limites de seleção/semântica; preservar origem integral e validar build Vite e jornadas reais antes de homologar.

Ver [entrega r8](DESENVOLVIMENTO/ENTREGA_LOCAL_R8.md).

### R11 — descarte e listagem

R-01/R-02/R-03/R-10: expurgo manual e agendado continuam bloqueados por padrão. A rota manual revalida titularidade e conta; não permite expurgo de cofres compartilhados por papel administrativo. Pastas com referências/journal pendente adiam limpeza, sem retirada automática de ACL ou objetos desconhecidos. Paginação não é snapshot entre requisições: alterações concorrentes podem demandar Atualizar; caminhos só incluem ancestrais legíveis. Exigem PostgreSQL real, testes de concorrência e restore do esquema r10. Nenhum risco encerrado.

## r12

Risco residual: aparente fidelidade visual não prova compatibilidade Markdown. Cabeçalhos fora do subconjunto têm fallback escapado; callouts não suportam dobra; links de cofres grandes e embeds não estão homologados; prévia tem teto de 64 KiB. Necessário corpus sintético integrado com CommonMark, PHP DOM, ACL e roundtrip; teste real de Vite e tecnologias assistivas. Sem alteração de recuperação/expurgo.

## r13 — mapa mental

Risco P1 em validação: consulta de grafo/referências sem teto agregado pode prolongar lock de autorização e consumir memória/CPU proporcional ao corpus. Mitigação implementada: leitura por lotes, parser com limites por fonte, sem dados de originais binários, layout não quadrático para grafos maiores, estado parcial explícito, throttling e ACL mantidos. Não há benchmark integrado, índice persistido ou virtualização SVG. Gate: medir latência, memória, concorrência/revogação e falhas reais em PostgreSQL; não declarar escala ilimitada nem homologação. [Entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R13.md).

## Revisão local r15

Risco residual: resolução e entrega de imagens por ACL/hash ainda não ensaiadas no Laravel/PostgreSQL; latência de lock e limites por requisição em notas com muitos anexos; grafo depende da análise íntegra e unicidade do título. Preservar bloqueadores de backup, expurgo e release. [Entrega r15](DESENVOLVIMENTO/ENTREGA_LOCAL_R15.md).

## Revisão local r16

A espera da prévia deixa de revelar origem; a latência do servidor e orçamento de 64 KiB permanecem. Erro de prévia não publica HTML obsoleto nem troca automaticamente para origem. Teste integrado com rede lenta e revogação ainda necessário. Nenhum gate de recuperação ou segurança encerrado.

**R-02/R-03/R-09/R-05 — r20:** proteção individual não é criptografia; conteúdo já entregue e anexos independentes não são revogados. A nova migration não tem fingerprint de DDL/restauração homologado. Testar rotas diretas, derivados, publicação concorrente e recuperação real antes de promoção. Não habilitar expurgo nem armazenar dados importantes. [ADR 0019](DECISOES/0019-protecao-individual-notas.md).

## r22 — edição interpretada e ZIP

R-01/R-02/R-03/R-09: coordenadas do AST precisam ser verificadas com CommonMark real, especialmente tabelas, listas, HTML, YAML e finais de linha. Não converter HTML em Markdown; ausência de coordenada segura usa fonte explícita. Renderizar notas grandes custa CPU/memória e pode exceder o orçamento; não afirmar ausência de todo limite. Staging temporário privado usa espaço de disco e pode permanecer após interrupção fatal; não apagar órfãos automaticamente. Upload multipart continua sujeito a tamanho/timeout PHP/proxy, limite de caminhos/quantidade e expansão defensiva. Falha parcial não deve apagar cofre criado. Testar ZIP real, manifesto, concorrência, rollback, ACL e restore antes de promoção. O cofre de dispositivos mencionado não foi anexado; diagnóstico específico pendente. [Entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R22.md).

## r23 — leitura em fluxo

Riscos anteriores de mapeamento AST e recuperação permanecem. A atualização do trecho conserva a fonte local e aguarda prévia autorizada; falha não revela a origem automaticamente. O ensaio sintético não reproduziu o scroll externo específico relatado na r22; a contenção do viewport foi validada com nota longa. Validar navegador integrado, foco/IME, resize, tabelas/callouts complexos, conflitos e bloqueios antes de homologar.

## r24 — código longo e geometria

Remover a altura máxima dos blocos aumenta a altura do documento e o custo potencial de layout de notas extremas. Os probes verificaram texto longo e palavras sem espaços, mas não mediram latência de notas extremas, zoom/tecnologia assistiva reais ou o runtime integrado. Manter gates de recuperação e segurança. [Entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R24.md).

## Risco residual — edição contextual r25

Seleções em HTML complexo podem não ter correspondência única no Markdown; bloquear transformação e usar Origem. Extração em duas notas pode deixar a nova nota criada sem substituir a seleção original se houver falha; preservar texto, não repetir automaticamente. Testes HTTP/ACL, concorrência, build integral e recuperação ainda pendentes. Não homologar. [Contrato](DESIGN/LEITURA_CONTEXTUAL_R25.md).

## r26 — recolhimento e documentação

A descoberta da seta invisível em repouso exige hover ou foco no mouse; o toque/híbrido deve manter o controle visível. Testes com toque emulado não certificam dispositivo híbrido real nem tecnologia assistiva. Preservar alvo de 24 px e foco; avaliar conforto real em telas pequenas. A conciliação de normas/referências é documental, não auditoria ou autorização de novas dependências. Gates anteriores de build/HTTP/recuperação permanecem. [Entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R26.md).

## r28 — riscos da auditoria r26

- P0: schema de recuperação recusado; manter guard e expurgo desligado. P0 para dados restritos: conteúdo e backup sem cifragem própria comprovada; TLS remoto e segregação de papéis pendentes.
- P1: paridade do menu entre modos não atendida (origem/contínuo não têm busca e extração; painel interpretado dividido não permite edição); validação real de acessibilidade e build pendente.
- P1: expiração de 30 dias recusa restauração inclusive com expurgo desligado, risco de indisponibilidade lógica. Revisar política com mantenedor antes de alteração.
- P1: gate de estrutura depende de Git mesmo em ZIP; não criar repositório artificial para aprovar. Revisar scripts e tarefas locais.

Ver [auditoria](DESENVOLVIMENTO/AUDITORIA_INTEGRADA_R28.md). Nenhum risco crítico encerrado.
