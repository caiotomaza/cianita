# Documentação oficial — Cianita

> **Regra vigente desde a R41.** Siga o [fluxo local](../LEIA-ME-LOCAL.md) na pasta original e exclusivamente na stack `cianita`. Procedimentos anteriores de cópia, stacks paralelas e empacotamento são históricos. ZIP e hash externo somente sob solicitação explícita.

[R41 · Atualização, isolamento dos testes e recuperação](R41.md)

**R38** — [identidade e grupos](DECISOES/0020-contas-grupos-recuperacao.md), [configurações e ajuda](GUIA_DO_USUARIO.md), [entrega e testes](DESENVOLVIMENTO/ENTREGA_LOCAL_R38.md).

**r37:** [perfil e pesquisa](DESIGN/PERFIL_E_PESQUISA_R37.md), [entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R37.md) e [regras permanentes v1.5](REGRAS_PERMANENTES_DE_DESENVOLVIMENTO.md).

**r36:** [login e sessão](DESIGN/LOGIN_R36.md), [entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R36.md) e [regras permanentes v1.4](REGRAS_PERMANENTES_DE_DESENVOLVIMENTO.md).

**r35:** [retomada do workspace e histórico](DESIGN/RETOMADA_WORKSPACE_R35.md), [entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R35.md) e [regras permanentes v1.3](REGRAS_PERMANENTES_DE_DESENVOLVIMENTO.md).

**r34:** [refinamento de progresso e histórico](DESIGN/IMPORTACAO_E_FEEDBACK_R33.md#refinamento-r34), [entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R34.md) e [regras permanentes v1.2](REGRAS_PERMANENTES_DE_DESENVOLVIMENTO.md).

**r33:** [importações, avisos e diálogos](DESIGN/IMPORTACAO_E_FEEDBACK_R33.md), [entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R33.md) e [regras permanentes v1.1](REGRAS_PERMANENTES_DE_DESENVOLVIMENTO.md).

**Checkpoint atual r32:** [contorno Lista/Grade](DESIGN/CONTORNO_LISTA_GRADE_R32.md) e [entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R32.md). Sem homologação.

**Checkpoint anterior r31:** [barra de endereço](DESIGN/BARRA_DE_ENDERECO_R31.md) e [entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R31.md). Sem homologação.

**Checkpoint anterior r30:** [correção de build e resultados](DESENVOLVIMENTO/ENTREGA_LOCAL_R30.md). Sem homologação.

**Checkpoint anterior r29 (15/12/2026):** [entrega e matriz dos achados](DESENVOLVIMENTO/ENTREGA_LOCAL_R29.md). Experimental, não homologada; fontes canônicas preservadas.

> **Estado do projeto: alpha (15/11/2026).** Esta documentação descreve simultaneamente o que **existe no código**, as **decisões adotadas** e o que **ainda precisa ser construído**. Não equivale a uma certificação de prontidão para produção.

## Como ler

| Rótulo | Interpretação |
| --- | --- |
| **Implementado** | Identificado no código da árvore local; pode ainda ter limitações |
| **Decidido** | Escolha arquitetural/documental, sem afirmar implementação |
| **Planejado** | Requisito aprovado para execução futura, não disponível |
| **Proposto** | Hipótese técnica ou política sujeita a ADR/revisão |
| **Verificado** | Evidência delimitada por SHA, ambiente, teste e resultado; não equivale a homologação |
| **Bloqueador** | Impede classificar a aplicação como segura para dados importantes ou promover release |

**Modo vigente: desenvolvimento local na pasta atual com a stack `cianita`, sem GitHub/Codex.** Menções a branches/PRs/CI são histórico, não autorização. Conferir versão, manifesto, código e testes locais; nenhuma versão está homologada para produção.

## Pontos de entrada

- [Auditoria integrada r28](DESENVOLVIMENTO/AUDITORIA_INTEGRADA_R28.md) — estado da r26 e plano de correção priorizado.
- [Regras permanentes de desenvolvimento](REGRAS_PERMANENTES_DE_DESENVOLVIMENTO.md) — CIANITA-RPD-001; leitura obrigatória.
- [Segurança, estabilidade, recuperação e testes](SEGURANCA/PADRAO_PERMANENTE_SEGURANCA_ESTABILIDADE_TESTES.md) — padrão permanente, requisitos e propostas distinguidos.
- [Relatório de segurança recebido, r26](DESENVOLVIMENTO/RELATORIO_SEGURANCA_R26_RECEBIDO.md) — evidência histórica de outra execução, não manifesto deste ZIP.

- [Entrega local r26](DESENVOLVIMENTO/ENTREGA_LOCAL_R26.md) — checkpoint vigente, recolhimento discreto e conciliação de design.
- [Padrões de design web v0.3](DESIGN/PADROES_DESIGN_WEB_V03.md) — referência consolidada; propostas novas não adotadas.
- [Entrega local r25](DESENVOLVIMENTO/ENTREGA_LOCAL_R25.md) — revisão anterior, menu de Leitura, recolhimento e geometria de código.
- [Contrato normativo r25](DESIGN/LEITURA_CONTEXTUAL_R25.md) — interação de edição interpretada e limites.

- [Entrega local r13](DESENVOLVIMENTO/ENTREGA_LOCAL_R13.md) — revisão histórica, ícones, árvore e mapa mental.
- [Navegação e iconografia r13](DESIGN/NAVEGACAO_E_ICONOGRAFIA_R13.md) — contrato vigente.
- [Entrega local r12](DESENVOLVIMENTO/ENTREGA_LOCAL_R12.md) — leitura Markdown e iconografia anterior.
- [Leitura Markdown r12](DESIGN/LEITURA_MARKDOWN_R12.md) — contrato editorial e dimensões.
- [Entrega local r11](DESENVOLVIMENTO/ENTREGA_LOCAL_R11.md) — revisão anterior, lixeira e avisos, movimentação, evidências e bloqueadores.
- [Interações r11](DESIGN/INTERACOES_R11.md) — contrato de avisos, lixeira e alinhamento.
- [Entrega local r10](DESENVOLVIMENTO/ENTREGA_LOCAL_R10.md) — histórico, arquivos mistos, leitor e bloqueadores.
- [Entrega local r9](DESENVOLVIMENTO/ENTREGA_LOCAL_R9.md) — histórico, evidências e bloqueadores.
- [Interações r9](DESIGN/INTERACOES_R9.md) — importação, exclusão e lixeira.
- [Entrega local r8](DESENVOLVIMENTO/ENTREGA_LOCAL_R8.md) — histórico da revisão anterior.
- [Interações r8](DESIGN/INTERACOES_R8.md) — grupos, perfis e documento contínuo.
- [Entrega local r7](DESENVOLVIMENTO/ENTREGA_LOCAL_R7.md) — histórico da revisão anterior.
- [Interações r7](DESIGN/INTERACOES_R7.md) — geometria, Contas, grupos, autosave e mapa mental.

- [Entrega local r6](DESENVOLVIMENTO/ENTREGA_LOCAL_R6.md) — revisão anterior, histórico de validações.
- [Interações r6](DESIGN/INTERACOES_R6.md) — diálogos, grafo, configurações, lixeira e armazenamento.
- [Entrega local r5](DESENVOLVIMENTO/ENTREGA_LOCAL_R5.md) — histórico.
- [Meu espaço e workspace](DESIGN/MEU_ESPACO_E_WORKSPACE.md) — contrato de interface atual, prevalece sobre a home r4.

- [Revisão local r4](DESENVOLVIMENTO/ENTREGA_LOCAL_R4.md) — catálogo de cofres, menus, histórico e importação Markdown.
- [Seleção de cofres e menus](DESIGN/SELECAO_DE_COFRES_E_MENUS.md) — contrato visual e funcional da revisão local.

- [Revisão visual local r3](DESENVOLVIMENTO/ENTREGA_VISUAL_LOCAL_R3.md) — implementação, validação delimitada e pendências.

- [Entrega local 12/12/2026](DESENVOLVIMENTO/ENTREGA_LOCAL_2026-12-12.md) — escopo e evidências desta cópia local, sem publicação.
- [Iniciar no Windows](../LEIA-ME-LOCAL.md) — projeto Compose descartável, credenciais automáticas e diagnóstico.

- [ADR 0018 — integração temporária em develop](DECISOES/0018-integracao-temporaria-alpha.md) — dispensa espera da CI remota no desenvolvimento; mantém gate final estrito.

- [Estrutura do repositório e nomenclatura](DESENVOLVIMENTO/ESTRUTURA_DO_REPOSITORIO.md) — mapa técnico, mudanças de caminho, convenções e verificação.

- [Contexto e continuidade entre agentes](DESENVOLVIMENTO/CONTEXTO_E_CONTINUIDADE.md) — checkpoint verificável, decisões, bloqueadores e passagem de trabalho.
- [Roteiro Alpha v2](DESENVOLVIMENTO/ROTEIRO_ALPHA.md) — sequência operacional 00–35 e 00A, dependências, gates e prompt reutilizável.

- [Handbook de engenharia](HANDBOOK.md) — mapa técnico do código, normas, decisões e processo de contribuição.
- [Runbook operacional](RUNBOOK.md) — pré-verificações, operação de laboratório, incidentes e critérios de recuperação.
- [Baseline candidata CIANITA-ERS-001 e matriz de rastreabilidade](BASELINE_ERS_001.md) — proposta, decisões em aberto e evidências.
- [Matriz de homologação integrada](MATRIZ_HOMOLOGACAO_ERS.md) e [relatório do gate alpha](DESENVOLVIMENTO/HOMOLOGACAO_ALPHA.md) — BLOQUEADA, tarefa 21.
- [Changelog](../CHANGELOG.md) — mudanças não lançadas.
- [Plano de desenvolvimento e implantação](PLANEJAMENTO.md) — execução por dependências, aceite e aplicação futura em NAS/homelab.

O índice abaixo continua sendo a navegação canônica. Não criar uma segunda árvore de documentação nem mover diretórios Laravel por estética.

## Navegação por área

### Produto e planejamento

1. [Visão do produto](VISAO_DO_PRODUTO.md) — missão, público, diferenciais, limites e métricas.
2. [Escopo e requisitos](ESCOPO_E_REQUISITOS.md) — requisitos funcionais/não funcionais com IDs e prioridades.
3. [Roadmap](ROADMAP.md) — entregas ordenadas por dependências e gates de qualidade.
4. [Planejamento de execução](PLANEJAMENTO.md) — decomposição, critérios de priorização, issues e marcos.
5. [Registro de riscos](REGISTRO_DE_RISCOS.md) — ameaças ao projeto, mitigações e responsáveis por papel.
6. [Glossário](GLOSSARIO.md) — terminologia usada nos documentos.
7. [Guia do usuário — cofres e compartilhamentos atuais](GUIA_DO_USUARIO.md).

### Pesquisa e experiência de uso (referência não normativa)
- [Estudo de design systems](PESQUISA/ESTUDO_DESIGN_SYSTEMS.md) — síntese original, fontes e limites de licenças.

- [Estudo comparativo do Obsidian](PESQUISA/ESTUDO_OBSIDIAN.md) — comportamento documentado, interface, jornadas, limitações, referências públicas e distinção de arquitetura.
- [Proposta de UX da Cianita](PESQUISA/PROPOSTA_UX_CIANITA.md) — arquitetura de informação, wireframes próprios, design system candidato, fluxos, estados, acessibilidade e plano de validação.

A pesquisa não é especificação de requisitos, aprovação de D01–D08, obrigação de paridade, nem evidência de implementação. Consulte [visão do produto](VISAO_DO_PRODUTO.md) e [requisitos](ESCOPO_E_REQUISITOS.md) antes de qualquer adoção.

### Arquitetura e dados

- [Visão de arquitetura](ARCHITECTURE.md) — componentes, fluxos e limites técnicos.
- [Modelo de dados](ARQUITETURA/MODELO_DE_DADOS.md) — esquema atual e evolução pretendida.
- [Autenticação e autorização](ARQUITETURA/AUTENTICACAO_E_AUTORIZACAO.md).
- [Persistência, concorrência e integridade](ARQUITETURA/ARMAZENAMENTO_E_INTEGRIDADE.md).
- [Contratos HTTP e eventos](ARQUITETURA/CONTRATOS_HTTP_E_EVENTOS.md).
- [Editor e interoperabilidade Markdown](ARQUITETURA/EDITOR_E_INTEROPERABILIDADE.md).
- [Integrações e n8n](ARQUITETURA/INTEGRACOES_E_AUTOMACOES.md).

### Infraestrutura e operações

- [Topologia Docker e rede](INFRAESTRUTURA/TOPOLOGIA_DOCKER.md).
- [Atualização deliberada de dependências](INFRAESTRUTURA/ATUALIZACAO_DE_DEPENDENCIAS.md).
- [Configuração e segredos](INFRAESTRUTURA/CONFIGURACAO_E_SEGREDOS.md).
- [Implantação e ambientes](INFRAESTRUTURA/IMPLANTACAO_E_AMBIENTES.md).
- [Backup, exportação e restauração](INFRAESTRUTURA/BACKUP_E_RESTAURACAO.md).
- [Observabilidade](INFRAESTRUTURA/OBSERVABILIDADE.md).
- [Operação, incidentes e atualização](INFRAESTRUTURA/OPERACAO_E_INCIDENTES.md).

### Engenharia e segurança

- [Git, CI/CD e releases](DESENVOLVIMENTO/FLUXO_GIT_CI_CD.md).
- [Estrutura de código e padrões](DESENVOLVIMENTO/PADROES_DE_CODIGO.md).
- [Estratégia de testes](DESENVOLVIMENTO/TESTES_E_QUALIDADE.md).
- [Definição de pronto e checklist de release](DESENVOLVIMENTO/DEFINICAO_DE_PRONTO.md).
- [Modelo de ameaças](SEGURANCA/MODELO_DE_AMEACAS.md).
- [Matriz de acesso](SEGURANCA/MATRIZ_DE_ACESSO.md).
- [Proteção de dados e retenção](SEGURANCA/DADOS_E_PRIVACIDADE.md).

### Decisões e atribuições

- [ADR 0016 — backup operacional offline](DECISOES/0016-backup-operacional.md): protocolo do núcleo, manifesto autenticado, bloqueio de escritores e restauração em projeto novo.

- [ADR 0015 — bootstrap seguro](DECISOES/0015-bootstrap-seguro.md): configuração inicial sem sobrescrita, preflight e plataforma efetiva.
- [ADR 0014 — Fundação visual](DECISOES/0014-fundacao-design-system.md) — decisões próprias da tarefa 00A.

- [ADR 0001 — monólito modular](DECISOES/0001-monolito-modular.md) — aceita.
- [ADR 0002 — consistência DB/filesystem](DECISOES/0002-consistencia-de-notas.md) — decisão experimental em validação, não homologada.
- [ADR 0003 — API e integração](DECISOES/0003-api-e-eventos.md) — proposta.
- [ADR 0004 — identidade, espaço pessoal e titularidade](DECISOES/0004-identidade-e-espacos.md) — D01 decidido na ADR 0013; identidade operacional em validação (05).
- [ADR 0005 — caminhos lógicos e árvore](DECISOES/0005-caminhos-logicos.md) — proposta, não aprovada.
- [ADR 0006 — ACL de cofre e pasta](DECISOES/0006-acl-cofres-pastas.md) — proposta D02, não aprovada.
- [Atribuições e licenças de terceiros](THIRD_PARTY.md).

- [ADR 0007 — acervo e originais privados](DECISOES/0007-originais-privados.md) — proposta, sem ativação.

- [ADR 0008 — conversão e previews isolados](DECISOES/0008-previews-isolados.md) — proposta.
- [ADR 0009 — busca textual autorizada](DECISOES/0009-busca-autorizada.md) — proposta.
- [ADR 0010 — portabilidade de cofres](DECISOES/0010-portabilidade-cofres.md) — proposta, sem ativação.
- [ADR 0011 — hardening local e operação](DECISOES/0011-hardening-operacional.md) — controles locais e propostas pendentes.
- [ADR 0012 — captura pareada e restauração isolada](DECISOES/0012-backup-pareado-laboratorio.md) — proposta experimental, tarefa 20; issue #4 permanece aberta.

## Fonte da verdade e manutenção

- **Comportamento em execução:** código, testes e configuração na revisão correspondente.
- **Decisões:** ADRs com status; uma ADR proposta não é compromisso implementado.
- **Próximos trabalhos:** [issues do repositório](https://github.com/caiotomaza/cianita/issues) e [roadmap](ROADMAP.md).
- **Políticas de contribuição e segurança:** [CONTRIBUTING](../CONTRIBUTING.md), [AGENTS](../AGENTS.md), [SECURITY](../SECURITY.md).
- O documento técnico deve ser atualizado **no mesmo PR** de uma mudança de comportamento, esquema, segurança ou infraestrutura.
- Documentos usam português brasileiro, caminhos relativos e exemplos fictícios, sem dados privados.

**Bloqueios atuais conhecidos:** journal/reconciliação experimentais e SIGKILL verificado na CI da PR #13, mas migração legada, disco cheio e durabilidade física pendentes ([#3](https://github.com/caiotomaza/cianita/issues/3)); backup/restore do núcleo ensaiado em CI, operação e host distinto pendentes ([#4](https://github.com/caiotomaza/cianita/issues/4)); proteção de branches ainda não configurada. Não usar a Cianita alpha como cópia única de notas importantes.

## Regras obrigatórias — pontos de entrada

| Domínio | Documento canônico |
| --- | --- |
| Produto e critérios obrigatórios | [Regras de produto RP-01–06](REGRAS_DO_PRODUTO.md) |
| Desenvolvimento e arquitetura de código | [Padrões de desenvolvimento](DESENVOLVIMENTO/PADROES_DE_CODIGO.md) |
| Design responsivo, UX e acessibilidade | [Padrões de interface web](DESIGN/PADROES_DE_INTERFACE.md) e [Design System](DESIGN/README.md) |
| DevOps, CI/CD e entrega | [Fluxo Git/CI/CD](DESENVOLVIMENTO/FLUXO_GIT_CI_CD.md) e [DoD](DESENVOLVIMENTO/DEFINICAO_DE_PRONTO.md) |
| Docker, rede e protocolos | [Topologia e regras Docker](INFRAESTRUTURA/TOPOLOGIA_DOCKER.md) |

Regras são normativas para evolução, não comprovação de implementação. O índice e a matriz histórica continuam válidos.

## Cliente móvel — evolução planejada

- [Android nativo Kotlin](MOBILE/CLIENTE_ANDROID.md) — APK assinado, instância própria, LAN/VPN e limites de segurança. Não implementado.

## Conciliação vigente

[ADR 0013](DECISOES/0013-baseline-e-politica-alpha.md) — decisões delimitadas, escopo e gates distintos. [Matriz](MATRIZ_HOMOLOGACAO_ERS.md) permanece bloqueada.

- [ADR 0017 — Journal durável e autorização](DECISOES/0017-journal-duravel-autorizado.md): evolução operacional do protocolo, sem prova física.

- [Migração supervisionada de legado](INFRAESTRUTURA/BACKUP_E_RESTAURACAO.md#aplicação-supervisionada-de-legado-tarefa-04): operação de laboratório com comprovante, checkpoint e recuperação; verificar PR #51 e CI antes de declarar aceite.

### Atualização da tarefa 06 — 11/12/2026

Grupos (06): [ADR 0004](DECISOES/0004-identidade-e-espacos.md), [modelo](ARQUITETURA/MODELO_DE_DADOS.md), [autorização](ARQUITETURA/AUTENTICACAO_E_AUTORIZACAO.md), [guia](GUIA_DO_USUARIO.md) e [backup](INFRAESTRUTURA/BACKUP_E_RESTAURACAO.md). Implementação candidata na PR #53; 05 integrada; validação final de 06 pendente.

### Tarefa 07 — árvore lógica

[ADR 0005](DECISOES/0005-caminhos-logicos.md), [modelo](ARQUITETURA/MODELO_DE_DADOS.md), [contrato HTTP](ARQUITETURA/CONTRATOS_HTTP_E_EVENTOS.md), [guia](GUIA_DO_USUARIO.md), [backup](INFRAESTRUTURA/BACKUP_E_RESTAURACAO.md). PR #53 integrada, 07 em PR #54; evidências finais pendentes.

### ACL granular — tarefa 08

[ADR 0006](DECISOES/0006-acl-cofres-pastas.md), [matriz](SEGURANCA/MATRIZ_DE_ACESSO.md), [contratos](ARQUITETURA/CONTRATOS_HTTP_E_EVENTOS.md), [backup](INFRAESTRUTURA/BACKUP_E_RESTAURACAO.md). PR #57 em validação; gestão de compartilhamentos na 09.

### Revisão local r15

[Contrato de leitura e referências](DESIGN/LEITURA_E_REFERENCIAS_R15.md) · [Entrega local r15](DESENVOLVIMENTO/ENTREGA_LOCAL_R15.md) · [Estrutura r14](DESIGN/IMPORTACAO_E_PROPRIEDADES_R14.md).

### Revisão local r16

[Contrato de abertura de notas](DESIGN/ABERTURA_DE_NOTAS_R16.md) · [Entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R16.md).

### Revisão local r17

[Entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R17.md) · [Contrato de workspace](DESIGN/MEU_ESPACO_E_WORKSPACE.md#título-da-aba-do-navegador-r17).

### Revisão local r18

[Entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R18.md) · [Alinhamento](DESIGN/MEU_ESPACO_E_WORKSPACE.md#alinhamento-do-cabeçalho-r18).

### Revisão local r19

[Entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R19.md) · [Barra de navegação do cofre](DESIGN/MEU_ESPACO_E_WORKSPACE.md#barra-de-navegação-do-cofre-r19).

### Revisão local r20

[Entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R20.md) · [ADR 0019](DECISOES/0019-protecao-individual-notas.md) · [Contrato de interface](DESIGN/MEU_ESPACO_E_WORKSPACE.md#proteção-da-nota-r20).

### Revisão local r21

[Entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R21.md) · [Menu coletivo de abas](DESIGN/MEU_ESPACO_E_WORKSPACE.md#menu-coletivo-de-abas-r21).

### Revisão local r22

[Entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R22.md) · [Contrato de edição, navegação e importação](DESIGN/EDICAO_E_IMPORTACAO_R22.md).

### Revisão local r23

[Entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R23.md) · [Contrato de leitura inline](DESIGN/LEITURA_INLINE_R23.md).

### Revisão local r24

[Entrega](DESENVOLVIMENTO/ENTREGA_LOCAL_R24.md) · [Contrato editorial](DESIGN/LEITURA_EDITORIAL_R24.md).
