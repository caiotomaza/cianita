# R40 — 17/12/2026

## R41 — 17/12/2026

- Desenvolvimento na pasta atual, sem distribuição automática.
- Stack única cianita, atualização do ambiente existente, healthchecks de processos e validação isolada via Compose e VS Code.
- [Guia local](LEIA-ME-LOCAL.md). Os registros de versões anteriores são históricos.

- Menu Novo, editor Bruto e navegação corrigidos.
- Histórico privado de transferências e importação ZIP restrita a STORE.
- Destinatário de feedback independente do Gmail.

# Changelog — Cianita

## Revisão local r39 — 16/12/2026 · laboratório

- feat(inicialização) — Obriga /inicializacao quando não há usuário; primeiro cadastro torna-se administrador da instância; redireciona para /login após cadastro; remove provisionamento automático de conta (CLI cianita:local-account); protege rotas via backend com middleware EnsureInitialized.
- feat(navegação) — Alinha Grupos e convites ao Meu espaço: colunas Nome, Nome de usuário, Cargo, Último acesso, Cota (GB) e Consumo em Contas, com ordenação crescente/decrescente sincronizada com pesquisa e seleção.
- feat(configurações) — Destinatário de feedback fixo (caiotomazas@proton.me), não editável pela administração; remove campo feedback do SettingsController::mail(); InstanceMail retorna config() fixo.
- feat(cotas) — Migration 2026_12_16_000009_add_storage_quota_to_users: storage_limit_bytes e storage_used_bytes (bigint, 64 bits) em users; CIANITA_STORAGE_LIMIT_GB=0 no Compose e config/cianita.php; serviço StorageQuotaService com verificação de capacidade (409 se exceder) e registro de consumo; zero = ilimitado.
- feat(editor-bruto) — Componente RawEditor.vue com CodeMirror 6: números de linha, linha ativa, gutter, destaque de sintaxe Markdown, fonte monoespaçada, indentação, seleção e cursor precisos; substitui textarea simples no modo Fonte.
- feat(windows) — INICIAR.ps1 reformulado (R39): não cria usuário automaticamente, abre /inicializacao, proíbe prune global, valida build antes de prosseguir, adiciona CIANITA_STORAGE_LIMIT_GB=0, endereço de cadastro em ACESSO_LOCAL.txt.
- build — Dependências npm: CodeMirror 6 (@codemirror/view, state, language, commands, search, lang-markdown) e package-lock.json atualizado.

## Revisão local r38 — 16/12/2026 · laboratório

- feat(configurações) — Conta e Aparência para todos, Contas em lista, Grupos, Gmail e ajuda administrativa restritos.
- feat(identidade) — troca obrigatória, códigos de uso único, último acesso, exclusão lógica, administração compartilhada e transferência de participantes.
- feat(ajuda) — perguntas frequentes, e-mail de feedback, issues e links do projeto.
- fix — cadastro inicial, autenticação, sessão, isolamento de limites de requisições, prévia, arquivo, fila de importação e codificação do modelo de ambiente e deste histórico.
- test/docs — [resultados e limitações](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R38.md) e [ADR 0020](docs/DECISOES/0020-contas-grupos-recuperacao.md).

## Revisão local r37 — 16/12/2026 (experimental, não homologada)

- feat(interface): perfil no rodapé do Meu espaço com avatar privado/iniciais, nome e menu de Configurações, Ajuda e feedback e Sair. Remove atalhos redundantes do cabeçalho e do rodapé; mantém armazenamento e guardas de sessão.
- fix(layout): pesquisa centralizada em 50% do painel principal no desktop; ocupa 100% até 48rem. Preserva tokens e navegação do cofre.
- fix(interface): Sobre e Ajuda exibem a revisão fornecida pelo marcador do pacote.
- test/docs: regressões de handlers, layout e menu, RPD v1.5 e [entrega](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R37.md).

## Revisão local r36 — 16/12/2026 (experimental, não homologada)

- feat(auth): checkbox Relembrar marcado inicialmente, persistência por até 30 dias da sessão revogável no servidor, inatividade preservada quando desmarcado, sem recaller.
- feat(login): links SVG do site e repositório em rodapé centralizado, identificação da revisão e ambiente reais.
- test/docs: contrato, testes de sessão e regressões de interface, RPD v1.4, [entrega](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R36.md).

## Revisão local r35 — 15/12/2026 (experimental, não homologada)

- fix(workspace): carregar projeções de pastas e notas antes de publicar árvore; rótulo explícito de expansão/recolhimento.
- feat(workspace): preferência local por conta/cofre para expansões, abas, nota ativa, modo e posição compatível com revisão confirmada.
- feat(histórico): exibir autoria registrada, operação, versão-base, data de atualização e comparação com versão salva; ACL e journal preservados.
- test/docs: regressões de restauração, projeções assíncronas e autorização de histórico; RPD v1.3 e [entrega](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R35.md).

## Revisão local r34 — 15/12/2026 (experimental, não homologada)

- fix(importação): percentual acumulado e estável no envio de pastas, sem caminho do arquivo corrente; preservar progresso real de ZIP e diagnósticos finais.
- fix(interface): manter histórico de lotes no painel até fechamento; novo lote invalida temporizadores anteriores sem reexecutar itens.
- test/docs: regressões de progresso, histórico, temporizadores e geometria no Chromium; RPD v1.2 e [entrega](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R34.md).

## Revisão local r33 — 15/12/2026 (experimental, não homologada)

- feat(importação): seleção direta, fila não modal de pastas/ZIPs, drag and drop, progresso de transferência e confirmação, parada segura; ações independentes continuam disponíveis.
- feat(interface): aviso claro superior central de 15 s, Desfazer de cofre via restauração real, diálogos de criação/renomeação/movimentação/exclusão com identidade própria.
- test/docs: testes de fila/transporte e ensaio visual sintético; RPD v1.1, [contrato](docs/DESIGN/IMPORTACAO_E_FEEDBACK_R33.md), [entrega](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R33.md).

## Revisão local r32 — 15/12/2026 (experimental, não homologada)

- fix(interface): uniformiza bordas externas e divisor do seletor Lista/Grade, elimina recorte sobre curvas e preserva SVG, seleção e geometria compacta; alvo de toque e foco ajustados.
- test/docs: ensaio Chromium com CSS/SVG reais e DOM sintético, temas, DPR fracionário, toque e alto contraste. [Contrato](docs/DESIGN/CONTORNO_LISTA_GRADE_R32.md) e [entrega](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R32.md).

## Revisão local r31 — 15/12/2026 (experimental, não homologada)

- feat(workspace): transforma breadcrumb em barra de endereço editável para abrir arquivo por caminho lógico inequívoco no cofre ativo; inclui leitor de originais e reutiliza abertura autorizada e proteção de rascunho.
- feat(interface): aviso de caminho inválido por 5 s, separado de falhas críticas e avisos de Meu espaço.
- test/docs: resolução, casos negativos, temporizador e navegação com transporte controlado; [contrato](docs/DESIGN/BARRA_DE_ENDERECO_R31.md) e [entrega](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R31.md).

## Revisão local r30 — 15/12/2026 (experimental)

- fix(editor): remove comparação de modo redundante que bloqueava o build Vue (TS2367), preservando guarda externa, autorização e bloqueios.
- test/docs: regressão estrutural, incidente Windows e gates pendentes. [Entrega r30](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R30.md).

## Revisão local r29 — 15/12/2026 (experimental, não homologada)

- fix(editor): compartilha ações de menu, habilita edição interpretada elegível no Dividido e revalida contexto de extração; preserva quebras de linha em alterações delimitadas.
- fix(lixeira): reforça guard de expurgo no serviço; mantém retenção e bloqueio de recuperação não homologada.
- ci/test: inventário local sem Git, tarefas VS Code e gates; diagnóstico do schema de backup, testes históricos separados de gate atual obrigatório (falha mantida).
- docs: registra implementação parcial, testes e bloqueadores por achado; sem alterar stack, migrations, lockfiles ou licença. [Entrega r29](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R29.md).


## Revisão local r28 — 15/12/2026 (documental, não homologada)

- docs(governança): integra CIANITA-RPD-001 e padrão de segurança recebidos; esclarece precedência do fluxo local e rotula referências remotas históricas.
- docs(auditoria): registra divergências do editor, recuperação, segurança, testes e rastreabilidade; atualiza entradas e bloqueadores.
- test: registra verificações efetivamente executadas na r26, inclusive falhas; nenhum código operacional, schema, lockfile ou licença alterado. [Auditoria r28](docs/DESENVOLVIMENTO/AUDITORIA_INTEGRADA_R28.md).

## Revisão local r26 — 15/12/2026 (experimental)

- fix(leitura): seta de recolhimento de títulos discreta em repouso, visível no hover/foco; preserva interação em toque e geometria.
- docs(design): consolida CIANITA-DS-002 v0.3 conforme tokens, contratos e três referências aprovadas; preserva pesquisa v0.2 e propostas não adotadas.
- test: ensaio de visibilidade e regressão do menu r25; sem mudança de backend, schema, dependências ou licença. [Entrega r26](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R26.md).

## Revisão local r25 — 15/12/2026 (experimental)

- fix(leitura): restaura menu contextual de edição no modo interpretado, com mapeamento seguro de seleção, transformações existentes, busca e extração confirmada antes de substituir fonte.
- feat(leitura): recolhimento hierárquico de títulos Markdown, sem alteração do arquivo.
- fix(editor): preserva geometria do bloco de código ao ativar edição; mantém quebra visual e cópia.
- test/docs: regressões de menu, seleção, recolhimento e código; contrato permanente. Sem alteração de schema, backend, dependências ou licença. [Entrega r25](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R25.md).

## Revisão local r24 — 15/12/2026 (experimental)

- fix(leitura): quebra visual em blocos de código e prompts, sem rolagem interna; preserva espaços, tabulações, quebras lógicas e cópia literal.
- fix(layout): largura editorial padrão 81ch (+12,5% com espaço disponível); opções 60/88ch mantidas; foco de edição inline de 2 px com afastamento de 8 px, sem reflow.
- test: regressão de layout, cópia e edição em Chromium; sem schema, backend, licença ou dependências novos. [Entrega r24](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R24.md).

## Revisão local r23 — 14/12/2026 (experimental)

- fix(leitura): edição de trecho integrada ao documento, sem lápis, moldura, rolagem própria ou botão Concluir; altura automática, conclusão por foco/teclado, prévia preservada durante atualização. Células simples e conteúdo de cercas de código com mapeamento seguro.
- fix(layout): viewport contido, documento e biblioteca com rolagens independentes; controles das duas linhas alinhados à esquerda.
- Sem alteração de backend, schema, lockfiles, licença ou importação. [Entrega r23](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R23.md).

## Revisão local r22 — 14/12/2026 (experimental)

- feat(editor): edição de trecho diretamente no modo interpretado, com célula de tabela simples, alteração da fonte por intervalo e cópia de código por bloco SVG; preserva bloqueios r20 e os outros modos.
- fix(preview): substitui teto fixo de 64 KiB no endpoint por orçamento de memória/complexidade; mantém proteção de origem, anexos e resposta obsoleta.
- fix(importação): ZIP multipart com staging em stream, CRC/tamanho/SHA-256, orçamento por disco, manifesto e caminho seguro; preserva contrato JSON legado, importação de pasta e publicação por journal; identifica HTTP/etapa de falha e separa rate limits.
- fix(navegação): agrupa os cinco botões lado a lado no centro da barra local, substituindo a disposição r19.
- Sem migração nova, alterações de lockfiles ou licença. [Entrega r22](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R22.md). Validação integrada e recuperação permanecem bloqueadas.

## Revisão local r21 — 14/12/2026 (experimental)

- feat(workspace): menu de abas fixo com Fechar todas as abas, disponível também por clique direito na barra; preserva mapa mental e cofre.
- fix(navegação): fechamento coletivo respeita confirmação única de rascunho e bloqueio de operações em andamento; sem alterações persistentes.
- test: regressões de estado e geometria da barra. [Entrega r21](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R21.md).

## Revisão local r20 — 14/12/2026 (experimental)

- feat(notas): dois controles SVG de 18 px no editor para impedir edição e proteger conteúdo com a senha da conta do proprietário.
- feat(segurança): validação no backend, concorrência e journal; proteção de leitura, prévia, histórico, download, busca, grafo e exportação. Sem criptografia do arquivo ou proteção contra exclusão.
- feat(schema): migration aditiva de dois estados booleanos, sem novas dependências. Recuperação não homologada; teste somente em instância nova. [Entrega r20](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R20.md).

## Revisão local r19 — 14/12/2026 (experimental)

- fix(layout): inverte casa e alternância da biblioteca; centraliza o trio de ferramentas dentro da barra do cofre, sem alterar os SVG, handlers ou editor.
- fix(responsividade): largura mínima da barra recolhida, compacta e do grafo respeita alvos de toque.
- test: regressão geométrica com CSS real e markup derivado do SFC. [Entrega r19](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R19.md).

## Revisão local r18 — 14/12/2026 (experimental)

- fix(layout): alinha a pesquisa à borda externa da seção de gestão, expande a área disponível até os controles superiores e mantém as margens comuns em telas estreitas.
- test: atualiza o critério geométrico r11 para a nova referência de borda, preservando verificações de avisos e overflow. Sem mudanças no backend ou dependências. [Entrega r18](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R18.md).

## Revisão local r17 — 14/12/2026 (experimental)

- fix(interface): título do navegador `Cianita` nas páginas gerais; nome do cofre aberto no workspace, sem nome da nota ou subpasta. Atualização reativa e reset na perda observada de acesso.
- Sem alterações de schema, dependências ou ACL. [Entrega r17](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R17.md).

## Revisão local r16 — 14/12/2026 (experimental)

- fix(leitura): elimina exibição transitória da origem ao abrir nota, seleciona o modo antes de publicar conteúdo e mantém leitura em falhas; estado acessível de carregamento.
- fix(preview): rejeita resposta de contexto, versão ou rascunho obsoleto; importação individual respeita modo inicial.
- test: sete regressões com transporte controlado e funções reais do App.vue. Sem migrations, dependências ou alteração de parser. [Entrega r16](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R16.md).

## Revisão local r15 — 14/12/2026 (experimental)

- feat(leitura): renderiza embeds de imagens raster e imagens Markdown locais sob ACL e integridade; links wiki para originais abrem leitor somente leitura.
- fix(referências): parser wiki na prévia, resolução de títulos únicos confirmados e navegação em modo leitura, sem interpretar URLs arbitrárias.
- fix(interface): ícone textual SVG de linhas, tipagem do seletor de diretórios r14 e aviso de fallback que não captura pastas vazias.
- Sem alterações de migrations, locks ou licença. Testes integrados/backup ainda pendentes. [Entrega r15](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R15.md).

## Revisão local r14 — 14/12/2026 (experimental)

- fix(importação): preserva diretórios vazios no plano de importação de pasta, preferindo `showDirectoryPicker()` quando disponível e mantendo fallback para `webkitdirectory`.
- fix(workspace): a árvore passa a poder refletir cofres com pastas vazias importadas, incluindo estruturas equivalentes às do Obsidian.
- fix(propriedades): explicita o mapeamento visual de `tipo`/`classificacao` como propriedades textuais e adiciona regressões para importador e ícones.
- Sem migrations, sem mudança de ACL, sem deploy ou homologação integrada; validação Laravel/Vite ainda depende de dependências ausentes no artefato local. [Entrega r14](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R14.md).

## Revisão local r13 — 13/12/2026 (experimental)

- fix(design): unifica SVG funcionais em 18 × 18 CSS px, traço 2 e proporção quadrada; redesenha controles de pesquisa, ajuda, configurações, atualização, lista/grade e navegação; elimina glifos de setas em gestão de grupos.
- fix(navegacao): pastas inicialmente recolhidas; abertura explícita por cofre, filtro temporário e preservação do estado durante atualização autorizada.
- feat(grafo): remove tetos agregados de 64 notas e 512 arestas no candidato; consulta em lotes sem rejeição por quantidade, preserva nós Markdown ativos e distingue análise parcial, com layout escalável e enquadramento.
- Sem migrations, mudanças de dependências, licença ou autorização; integração e recuperação ainda não homologadas. [Entrega r13](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R13.md).

## Revisão local r12 — 13/12/2026 (experimental)

- fix(markdown): separa frontmatter da leitura, aceita listas planas em fluxo, apresenta propriedades/datas/tags sem reserializar a nota; fallback escapado para formato não suportado.
- feat(leitura): callouts semânticos com título/corpo e SVG fixo; tabelas compactas, alinhamento e hierarquia editorial.
- fix(design): consolida caixas SVG quadradas, tamanhos por contexto e traço uniforme; restringe seletor de canvas ao SVG do grafo.
- Sem mudanças de schema, storage, dependências ou autorização. [Entrega r12](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R12.md).

## Revisão local r11 — 13/12/2026 (experimental)

- fix(interface): avisos transitórios de Meu espaço com encerramento manual e expiração de 15 s; progresso de importação independente.
- feat(lixeira): lista única de cofres, pastas e arquivos, paginação por cursor, local original autorizado e menu Restaurar; botão Esvaziar lixeira com confirmação e gate de recuperação.
- feat(workspace): ação Mover para… dentro do mesmo cofre, com prévia e concorrência existentes.
- fix(layout): borda inicial da pesquisa alinhada à área de conteúdo nos breakpoints, com tokens compartilhados.
- Sem alteração de migrations, lockfiles ou stack; homologação integrada pendente. [Entrega r11](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R11.md).

## Revisão local r10 — 13/12/2026 (experimental)

- Aceita pastas mistas, originais privados e Markdown acima do antigo teto de 1 MB, condicionado aos recursos do servidor; upload multipart por arquivo.
- Leitor separado para originais: prévia textual de DOCX/PPTX, células armazenadas de XLSX, imagens raster e abertura de PDF pelo navegador; formatos sem visualização permanecem disponíveis para download.
- Reutiliza identidade e autorização de itens existentes, bloqueia edição de originais no servidor, inclui originais no ZIP de exportação e registra descarte na fila da lixeira (purge ainda desabilitado).
- Aumenta tamanho dos SVG no workspace e troca glifos de formatação e movimentação por SVG; preserva texto Unicode em notas e fotos de perfil.
- Corrige allowlist Docker para a configuração PHP adicionada na r9. Novo esquema exige laboratório independente; backup e build integrados ainda não homologados. [Entrega r10](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R10.md).

## Revisão local r9 — 13/12/2026 (experimental)

- Importação de pasta por nota, sem teto fixo total de 256 itens/4 MiB; capacidade variável para ZIP/exportação.
- Ação Excluir com ícone de cesta; lixeira global de cofres, notas e subárvores, restauração até 30 dias.
- Migração de retenção e fila de limpeza pós-commit; descarte físico automático bloqueado até validação do novo esquema de backup.
- Testes de regressão adicionados, integração e build não executados. [Entrega r9](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R9.md).

## Revisão local r8 — 13/12/2026 (experimental)

- Grupos em cards responsivos, convites separados, diálogo de membros com seletor de papel e inspeção administrativa de metadados auditada, sem participação ou ACL implícita.
- Foto de perfil privada com iniciais como fallback, PNG validado e limitado, substituição por arquivo temporário e remoção explícita; acesso sob sessão e autorização de grupo.
- Editor contínuo por linhas, apresentação de títulos/listas/citações, movimentação, edição e colagem, origem integral preservada, autosave r7 e journal existentes.
- Testes frontend, PHP puro e Chromium com API/HTML sintéticos; contratos Feature adicionados, execução integrada pendente. Sem alteração de migrations, locks ou GitHub. [Entrega r8](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R8.md).

## Revisão local r7 — 13/12/2026 (experimental)

- Padroniza controles retangulares, administração dentro de Configurações → Contas, grupos compactos e foco editorial sem contorno.
- Implementa autosave periódico de 5 segundos somente com alterações, preserva snapshots, versões e rascunhos em conflito.
- Mapa mental em aba própria, de largura integral, com arraste de nós e preservação de abas de notas.
- Mantém schema, locks, ACL e paleta. Ver [entrega r7](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R7.md).

## Revisão local r6 — 13/12/2026 (experimental)

- Integra administração, grupos e compartilhamentos em diálogos nativos, com formulários Blade autorizados e sem relaxar CSP; configurações amplas com engrenagem e tema interno.
- Adiciona grafo por cofre, links de notas salvas navegáveis, zoom e filtros; preserva journal e ACL.
- Redesenha lixeira por cofre, lista pastas arquivadas do titular e restaura com versão; detalha medição de bytes lógicos por cofre. Não aplica quotas nem exclusão automática.
- Incorpora hotfix SVG observado no Fedora e adiciona testes de regressão. Build e integração Laravel/PG da r6 ainda não executados. Ver [entrega r6](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R6.md).


Registro de mudanças integradas em português brasileiro. A seção [Não lançado] não representa release nem homologação. Novas entregas devem atualizar esta seção no mesmo conjunto lógico de código, testes e documentação. Quando houver incompatibilidade ou migração, descrever seu impacto e recuperação; não atribuir versão ou data de release sem promoção autorizada.

## [Não lançado]

### Adicionado

- Pacote local r5: gerenciador Meu espaço separado do editor, lista/grade, seleção e ações rápidas, favoritos e recentes por conta no navegador, lixeira de notas autorizadas, medição lógica de Markdown e configurações/ajuda. Mantém workspace r3 e histórico r4. Cota efetiva pendente. Testes JS/Chromium com API simulada, Feature e runtime aguardam execução. Ver [entrega r5](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R5.md).

- Pacote local r4: página inicial de seleção de cofres após cada abertura, ações de compartilhamento/download por cofre, importação limitada de pastas/ZIP Markdown sem sobrescrita, menu contextual de edição e histórico real de revisões confirmadas para titulares. Preserva journal, contratos de segurança, schema e dependências; testes de integração novos aguardam runtime. Ver [relatório r4](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_R4.md).

- Pacote local r2: aplica identidade visual, SVG local e favicon, ícones lineares, layout de biblioteca/editor, navegação contextual, formulários, diálogos nativos e movimento reduzido. Preserva paleta 00A e runtime de r1; ensaio visual sintético e testes de marca adicionados. Sem homologação integral. Ver [relatório r2](docs/DESENVOLVIMENTO/ENTREGA_VISUAL_LOCAL_R2.md).

- Pacote local r1: iniciador Windows com credenciais automáticas e isolamento Compose; gestão de concessões, preview Markdown, arquivo/restauração, comparação de conflitos, referências, busca limitada e portabilidade Markdown parcial. Sem alteração de schema/locks; runtime e homologação pendentes. Ver [relatório de entrega local](docs/DESENVOLVIMENTO/ENTREGA_LOCAL_2026-12-12.md).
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

- Revisão local r3: workspace editorial compacto, explorador hierárquico único, busca e filtro sob demanda, abas integradas, leitura inicial de notas suportadas, ações de nota compactas, seletor de cofre no rodapé, escolha de pasta ao criar nota, Ctrl+S, superfícies neutras e acento azul original. Ensaio de componentes Vue com API simulada e testes de árvore; sem homologação do build/runtime ou mudança de backend.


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
