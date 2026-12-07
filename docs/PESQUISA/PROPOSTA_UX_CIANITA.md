# Proposta de UX e design de interação — Cianita

**Estado: PROPOSTA, não normativa e não implementada.** Subordinada às [regras RP-01–07](../REGRAS_DO_PRODUTO.md) e ao [padrão normativo de interface](../DESIGN/PADROES_DE_INTERFACE.md) do #42; em divergência, estes prevalecem. 07/12/2026. Base: [visão](../VISAO_DO_PRODUTO.md), [requisitos](../ESCOPO_E_REQUISITOS.md), [baseline candidata](../BASELINE_ERS_001.md), [matriz de homologação](../MATRIZ_HOMOLOGACAO_ERS.md). Pesquisa externa: [estudo comparativo](ESTUDO_OBSIDIAN.md). As escolhas abaixo são hipóteses de produto, não aprovação de D01–D08, novo compromisso de MVP ou mudança de prioridade. Validar em ambientes controlados e seguir [DoD](../DESENVOLVIMENTO/DEFINICAO_DE_PRONTO.md). Não usar dados importantes nem publicar release com gates bloqueados.

## 1. Objetivos e princípios

- Reduzir passos para abrir, produzir, relacionar e recuperar conteúdo.
- Manter sempre explícitos o contexto (conta, espaço, cofre, pasta) e as capacidades efetivas.
- Privilegiar leitura, hierarquia visual, foco e feedback de operação; densidade progressiva.
- Tratar dados e revisões como patrimônio do usuário; exportabilidade, erros não destrutivos e integridade antes de conveniências.
- Projeto visual próprio, PT-BR, temas claro/escuro/sistema; sem marca, ícones, screenshots, estilo proprietário ou runtime de extensões de outro aplicativo.
- Operar no navegador em LAN/VPN/HTTPS de acordo com os requisitos. Self-hosted não significa offline no cliente nem compartilhamento público.

## 2. Base atual e personas

Em 0d9aaf2, `resources/js/App.vue` usa editor textual e operações de cofres/notas; `VaultNavigation.vue`, `NoteNavigation.vue`, `ThemeSelector.vue`, `use-theme.ts`, `workspace-ui.ts` e `vault-access.ts` oferecem navegação, temas e acesso direto inicial. `resources/js/experimental/` abriga candidatos não ativos. `routes/web.php` expõe sessão e operações de cofre/nota, não administração, ACL por pasta, acervo ou busca operacional. Não transformar componentes de laboratório em funcionalidades anunciadas.

| Persona | Trabalho central | Proteção obrigatória |
| --- | --- | --- |
| Operador | Inicializar, atualizar, proteger, recuperar instância | Sem acesso automático a conteúdo por privilégio de instância |
| Proprietário/gestor autorizado | Organizar cofre e conceder/revogar acesso permitido | Proteção da titularidade, escopo e auditoria |
| Editor | Criar, editar, relacionar e organizar | Versionamento, rascunho, conflito, autorização antes da publicação |
| Leitor | Encontrar e consultar recursos permitidos | Sem edição ou concessão implícita; exportação só se autorizada |
| Automação futura | Operações restritas e auditáveis | Fora da experiência interativa inicial; tokens/escopos aprovados |

## 3. Arquitetura de informação e navegação

Proposta de taxonomia independente, condicionada a D01/D02:

- **Início:** contexto de conta, cofres acessíveis e ações recentes permitidas. Não inventar recomendações ou mostrar títulos revogados.
- **Conhecimento:** espaços/cofres autorizados, árvore lógica, notas e acervo. Enquanto espaço/grupo não existir, exibir somente cofres diretos do modelo atual.
- **Pesquisa:** seleção de escopo, resultados, filtros declarados e acesso ao item. Sem índice ativo, não expor interface que prometa busca de conteúdo.
- **Compartilhamento:** visão de acessos efetivos e gestão apenas por capacidades concedidas; distinguir receber acesso de administrar um cofre.
- **Configurações pessoais:** aparência, idioma, preferências de leitura, sessão e segurança quando implementados.
- **Administração da instância:** contexto distinto do workspace, usuários, operação, auditoria e saúde; nunca conceder leitura global por default.

Breadcrumb lógico: espaço / cofre / pasta / item. Links internos da aplicação usam identificadores estáveis, sem segredos no URL; nomes de pasta/título apenas após resposta autorizada. Não usar caminho físico de storage como URL ou chave de UX. Histórico de navegação guarda identificadores mínimos, revalidados ao restaurar.

## 4. Wireframes conceituais próprios

Sem copiar interface visual de produto externo. Regiões representam responsabilidades; dimensões abaixo são hipóteses responsivas a testar, não fidelidade de pixels.

### Desktop: workspace principal

```text
+--------------------------------------------------------------------------+
| CIANITA    Contexto: Equipe / Procedimentos   [Encontrar...]    [Conta]    |
+----------------------+----------------------------------+----------------+
| Biblioteca           | Procedimentos / Rede / DNS      | Contexto       |
| [Novo] [Importar]*   | [Nota A] [DNS] [Documento]*       | Estrutura      |
| v Cofre              |----------------------------------| Propriedades*  |
|   > Infraestrutura   | DNS interno        [Ler | Editar]| Referências*   |
|   > Referências      |                                  | Histórico*     |
|   > Acervo*          | Área de escrita ou leitura       |                |
|                      |                                  |                |
| Compartilhados       |                                  |                |
| Arquivados*          | Salvo no servidor / versão 12    |                |
+----------------------+----------------------------------+----------------+
| Conexão / modo de acesso / estado de operação; sem métricas sensíveis     |
+--------------------------------------------------------------------------+
```

Asterisco: capacidade proposta, não existente no baseline ou dependente de requisito. Painel contextual recolhível; ações principais no cabeçalho/objeto, não depender de ícone isolado. Área central prioriza largura de leitura e escrita ajustável; navegação responsiva sem bloquear conteúdo.

### Viewport estreito

```text
+------------------------------------+
| [Biblioteca]   Procedimentos [Conta]|
| DNS interno          [Contexto]     |
| [Ler] [Editar]                      |
|------------------------------------|
|                                    |
| Conteúdo em uma coluna             |
|                                    |
|                                    |
|------------------------------------|
| Estado: rascunho / salvo  [Salvar]  |
+------------------------------------+
```

Biblioteca e contexto abrem como painéis temporários com foco restaurado ao fechar; teclado virtual não encobre salvar/erro; não exigir gesto. Priorizar um recurso ativo, sem perder rascunho ao trocar região. Layout adaptativo por conteúdo; validar 320/390/768/1024/1440 CSS px como amostras propostas e zoom 200%/reflow, não metas de hardware. Leitores podem requerer área interna rolável com alternativa de navegação acessível.

## 5. Design system candidato

Não é especificação visual final. Reutilizar CSS e temas atuais quando coerentes; consolidar tokens sem introduzir dependências visuais desnecessárias.

| Token semântico | Claro (candidato) | Escuro (candidato) | Função |
| --- | --- | --- | --- |
| surface | #F7F9FB | #131A22 | Fundo workspace |
| panel | #FFFFFF | #1B2530 | Áreas de navegação/contexto |
| text | #19232D | #EAF0F5 | Texto primário |
| muted | #475569 | #A8B8C8 | Texto secundário |
| accent | #075985 | #7DD3FC | Ação, links e foco contextual |
| on-accent | #FFFFFF | #10202B | Texto em controle preenchido |
| border | #CBD5E1 | #45576A | Separação; reforçar bordas de controles quando exigido |
| danger | #B42318 | #FDA29B | Erro e ações críticas |
| success | #166534 | #86EFAC | Operação confirmada |

Cores são ponto de partida original, não contrastes verificados. Testar pares reais, hover, focus, disabled, seleção, borda e ícone; não comunicar estados só por cor. Usar fontes do sistema (sem downloads necessários), corpo candidato 16px/1,6, metadados 14px quando legíveis, títulos hierárquicos e código monoespaçado do sistema. Escala de espaços 4/8/12/16/24/32px; raios modestos, densidade confortável e compacta opcional após testes. Respeitar zoom, preferências de fonte, `prefers-reduced-motion`, `prefers-color-scheme` e alto contraste quando suportado. Nenhuma marca de terceiro; logotipo próprio é tarefa separada se necessário.

### Componentes e contratos

| Componente candidato | Comportamento verificável |
| --- | --- |
| AppShell e seletor de contexto | Conta/cofre ativos inequívocos; limpar contexto e invalidar respostas antigas ao trocar conta |
| Biblioteca/Tree | Expandir, navegar por teclado, selecionar, operar via menu e formulário; carregamento sob demanda e ACL no backend |
| Tabs | Identidade por recurso/cofre; close com retorno de foco e proteção de rascunho; reabrir só com reautorização |
| EditorSurface | Fonte Markdown, preview sanitizado, seleção/cursor preservados; respeitar modo somente leitura |
| ContextPanel | Outline e propriedades/links permitidos, estado vazio distinto de indisponível sem revelar existência |
| Dialog/Drawer | Nome acessível, foco inicial/retorno, cancelamento, mensagem de risco e confirmação proporcional |
| Notice/Status | Comunicar operação real com texto e região anunciável; erro persistente até resolução |
| SearchResults | Escopo, paginação, termos, resultados e filtros autorizados; sem cache cruzado |
| DocumentViewer | Estado de processamento, tipo, controles acessíveis e download autorizado; nunca abrir HTML ativo arbitrário |
| AccessManager | Permissão efetiva, concessão com prévia, revogação e trilha; backend é autoridade |

Não criar componentes genéricos sem uso. Formulários devem substituir prompts do navegador quando isso permitir validação, acessibilidade e feedback melhores.

## 6. Jornadas e contratos de erro

| Jornada | Caminho feliz | Alternativa e proteção | Requisito/ensaio |
| --- | --- | --- | --- |
| Entrada e abertura | Login → cofres permitidos → selecionar → abrir item | Sessão expirada: retornar login; resposta privada antiga descartada; sem nomes proibidos | RF-01/03/04, T01/T02 |
| Criar nota | Escolher destino → título → edição → salvar | Colisão e campo inválido sem perder texto; se 403, bloquear e não revelar dados de outro usuário | RF-05/09, T01/T03 |
| Editar e ler | Obter versão → editar → preview → salvar → confirmar nova versão | 409: preservar rascunho autorizado e apresentar comparação; 503: estado incerto, reconsultar antes de repetir | RF-05/08, T03/T04 |
| Renomear/mover | Selecionar origem/destino → mostrar impacto permitido → confirmar | Colisão, mudança de audiência, versão antiga ou revogação: rejeitar sem mudança parcial; nunca revelar lista de links restritos | RF-09, T01/T02/T06 |
| Arquivar/restaurar | Confirmar escopo → arquivar → listar arquivados → restaurar | Não apagar arquivo; checar versão e acesso; explicar quando restauração falha | RF-06, T03/T04 |
| Relacionar | Sugerir destino autorizado → inserir link → abrir/inspecionar relações | Homônimo: pedir escolha; proibido/inexistente: retorno neutro conforme contrato | RF-09, T01/T02 |
| Conceder/revogar | Gestor permitido → selecionar membro/grupo → prévia → aplicar | Revogação invalida novas operações e cache; definir corte de operações em andamento e teste de concorrência; não prometer revogar bytes já entregues | RF-04/07, T01/T02 |
| Anexar | Selecionar arquivo → verificar limites → quarentena → estado seguro → publicar | Tipo inválido, quota, falha, scanner/conversor indisponível: não disponibilizar original nem derivado não aprovados | RF-10, T05 |
| Ler documento | Abrir autorizado → carregar derivado ou original permitido → navegar | Reautorizar cada request/Range; revogação impede novas entregas; erro sem caminhos/stack; fallback download somente se permitido | RF-10, T02/T05/T08 |
| Buscar | Escolher escopo → digitar → receber resultados autorizados → abrir | Respostas antigas e revogadas descartadas; sem sugestões, snippets ou contagens de objetos proibidos | RF-12 (P2 vigente), T01/T02 |
| Importar/exportar | Inventário → prévia/limites → confirmar → validar manifesto/resultado | Conflito explícito, falha de lote, revogação e arquivo hostil; nenhuma alteração parcial não registrada | RF-11, T05/T06 |
| Recuperação operacional | Operador segue runbook → verifica backup → restore isolado → smoke | Nunca restaurar sobre única cópia; interface não promete recuperação sem evidência | RF-13/16, T07/T09 |

### Máquina de estados do editor

```mermaid
stateDiagram-v2
    [*] --> Carregando
    Carregando --> Pronto: leitura autorizada
    Carregando --> Indisponivel: erro neutro
    Pronto --> Rascunho: edicao permitida
    Rascunho --> Salvando: enviar versao base
    Salvando --> Pronto: confirmacao e versao nova
    Salvando --> Conflito: HTTP 409
    Salvando --> Incerto: rede ou HTTP 503
    Conflito --> Rascunho: reautorizacao e resolucao explicita
    Incerto --> Rascunho: reconsulta e confirmacao de estado
    Pronto --> Indisponivel: perda de acesso
    Rascunho --> Indisponivel: perda de acesso
    Salvando --> Indisponivel: perda de acesso
    Conflito --> Indisponivel: perda de acesso
    Incerto --> Indisponivel: perda de acesso
```

Em perda de acesso, ocultar conteúdo e invalidar estado privado; a política de retenção/recuperação de rascunhos precisa ser aprovada, sem reexibir informação revogada. Não colocar notas em localStorage, telemetria, histórico de URL ou cache de service worker por conveniência. Persistência de rascunho exige ameaça, autorização, expiração e testes de limpeza; não prometer offline. Não marcar “salvo” antes de confirmação da versão. Para commit incerto, nunca repetir gravação cegamente.

### Matriz de estados transversais

| Estado | Mensagem/ação proposta |
| --- | --- |
| Carregando | Indicador não bloqueante onde seguro; cancelar ou voltar; anunciar mudanças relevantes |
| Vazio | Explicar o que existe naquele contexto e oferecer ação permitida |
| Somente leitura | Indicador textual; ações de mutação não executáveis; backend rejeita tentativa |
| Sessão inválida (401) | Ocultar estado privado, pedir autenticação, revalidar contexto |
| Acesso perdido (403/404 conforme contrato) | Resposta neutra; nenhuma confirmação de existência de recurso proibido |
| Conflito (409) | Preservar trabalho autorizado, reconsultar e resolver explicitamente |
| Validação (422) | Associar mensagem ao campo e preservar entrada não sensível conforme contexto |
| Limite (429/quota) | Explicar ação possível sem informações de terceiros; não fazer retry agressivo |
| Falha/indisponível (5xx) | Indicar operação não confirmada, recuperação orientada, sem dados privados |
| Sucesso | Mostrar resultado confirmado e versão/estado quando aplicável |

## 7. Acessibilidade e ergonomia

Cumprir o objetivo obrigatório de [WCAG 2.2](https://www.w3.org/TR/WCAG22/) nível AA nas jornadas centrais conforme padrão normativo; não declarar conformidade sem evidência. Verificar 4,5:1 para texto comum, 3:1 para texto grande e componentes relevantes conforme critérios e exceções. Teclado completo, foco visível e não encoberto, sem armadilha de teclado, rótulos programáticos, ordem de leitura, landmarks, mensagens associadas aos campos e anúncios de estado. Alvos de ponteiro de pelo menos 24x24 CSS px quando aplicável a 2.5.8 (preferir 44x44 para toque). Alternativa a arrastar/soltar; sem dependência exclusiva de hover, cor, gesto ou ícone. Modais não ocultam foco; Escape cancela operações não concluídas conforme contexto. Não capturar atalhos do navegador/assistivos globalmente; testar IME, teclado brasileiro, copiar/colar, undo/redo e seleção. Tabelas XLSX têm cabeçalhos, paginação e limites; leitores PDF/DOCX precisam de alternativa de navegação/texto conforme conteúdo e requisitos, sem prometer que todo documento externo será acessível.

## 8. Arquitetura de frontend proposta

Manter Vue 3/TypeScript/Vite e monólito Laravel. Evoluir gradualmente `App.vue` por responsabilidades, com composables, componentes e serviços HTTP tipados quando justificado. Contratos de recursos e erros explícitos; cancelamento e epoch de conta/cofre nas respostas; nenhuma store cliente como autorização. O estado persistido do workspace contém apenas preferências aprovadas, e todo ID revalidado. Separar texto original, projeção de preview, metadados, versão e estado de salvamento. Reutilizar candidatos somente após testes no fluxo ativo; não adicionar nova PoC como substituto da entrega. Não ativar conversor, parser de arquivo hostil ou plugin no processo web sem isolamento avaliado.

### Contratos de segurança na interface

- Conteúdo Markdown não confiável: sanitizar, validar protocolos, impedir execução e acessos externos indevidos; CSP complementar.
- Todas as listagens, sugestões, relações, arquivos e ações passam por políticas no servidor. Não consultar objeto global antes de autorizar escopo.
- Não armazenar segredos, conteúdo, nomes privados ou metadados sensíveis em logs/telemetria. Proibir cache HTTP privado conforme RNF-12.
- Jobs e downloads revalidam autorização no momento relevante; não confundir botão desabilitado com controle de acesso.
- Tratar concorrência, revogação, conexão instável, integridade e recuperação como fluxos visíveis e verificáveis.
- Preservar identidade, privacidade e dados: sem dependência de SaaS, sem fetch de fontes/ativos externos em runtime por padrão.

## 9. Entrega incremental e testes

A sequência é uma sugestão subordinada ao [planejamento](../PLANEJAMENTO.md), às [issues](https://github.com/caiotomaza/cianita/issues) e às decisões existentes; não reordenar P0 para acelerar UI.

| Etapa | Condição | Evidência de aceite |
| --- | --- | --- |
| UX-01 — shell e estado | Base existente, sem ampliar permissões | Navegação, temas e viewport; sessão expirada, abas, resposta fora de ordem |
| UX-02 — editor e recuperação | Integridade/backup e política de rascunho | Unit de estados/serialização; PostgreSQL + E2E dois editores, 409/503 e reconexão |
| UX-03 — árvore e acesso | D01/D02 e persistência/autorização | Feature/PG de ACL, movimento e revogação; E2E teclado e casos negados |
| UX-04 — relações e busca | Caminho lógico/índices autorizados; D08 para promoção | Parser/roundtrip, homônimos, resultado/contagem/autocomplete sem vazamento |
| UX-05 — acervo e leitores | D03/D04/D05, scanner/quarentena/ACL operacionais | T05 hostil, Range, revogação, estados de fila, leitores e teclado |
| UX-06 — portabilidade e acabamento | #5, integração e recuperação | T06 roundtrip, T07 restore, T08 acessibilidade e T09 operação em laboratório |

Testes unitários para funções e estados; testes Feature para contratos HTTP/policies; PostgreSQL real para concorrência; Playwright ou infraestrutura de navegador existente para jornadas; ferramentas de acessibilidade automatizadas mais inspeção manual em ambiente controlado. Não exigir ferramenta nova sem benefício. Usar corpus sintético incluindo Unicode, títulos longos, homônimos, notas extensas, conexão interrompida e documentos adversariais. Medir tempo e número de passos para abrir/editar/encontrar, erros de interação, recuperação de rascunho e reflow; definir metas somente após baseline e amostra representativa. Medir desempenho sem registrar notas. Nenhuma medição foi executada neste estudo.

## 10. Critérios de revisão antes de incorporar proposta

Cada adoção deve ter requisito/issue real e prioridade, revisão de arquitetura e segurança, hipótese de UX, teste negativo, compatibilidade de dados, changelog e documentação atualizados. Usar branch curta de develop; CI no SHA exato e merge conforme AGENTS.md. Não remover gates nem mudar D01–D08 com base na pesquisa. Um wireframe não é evidência de código nem aprovação da Alpha. Não implantar, publicar versão ou testar dados reais por esta entrega.

Acompanhamento: [editor e interoperabilidade](../ARQUITETURA/EDITOR_E_INTEROPERABILIDADE.md), [matriz de acesso](../SEGURANCA/MATRIZ_DE_ACESSO.md), [roadmap](../ROADMAP.md), [riscos](../REGISTRO_DE_RISCOS.md) e [homologação](../DESENVOLVIMENTO/HOMOLOGACAO_ALPHA.md).
