# Documentação oficial — Cianita

> **Estado do projeto: alpha (15/11/2026).** Esta documentação descreve simultaneamente o que **existe no código**, as **decisões adotadas** e o que **ainda precisa ser construído**. Não equivale a uma certificação de prontidão para produção.

## Como ler

| Rótulo | Interpretação |
| --- | --- |
| **Implementado** | Identificado no código da branch `develop`; pode ainda ter limitações |
| **Decidido** | Escolha arquitetural/documental, sem afirmar implementação |
| **Planejado** | Requisito aprovado para execução futura, não disponível |
| **Proposto** | Hipótese técnica ou política sujeita a ADR/revisão |
| **Verificado** | Evidência delimitada por SHA, ambiente, teste e resultado; não equivale a homologação |
| **Bloqueador** | Impede classificar a aplicação como segura para dados importantes ou promover release |

A branch `main` permanece reservada à produção, mas **não representa uma versão publicada e aprovada** neste estágio. O desenvolvimento ocorre na `develop` e em branches curtas com pull requests.

## Pontos de entrada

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
