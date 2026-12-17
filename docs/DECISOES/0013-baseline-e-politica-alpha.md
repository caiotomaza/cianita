# ADR 0013 — Conciliação da ERS e política alpha

**Status: DECIDIDA quanto à direção, condições técnicas pendentes.** Deliberação do mantenedor na tarefa 00 em 07/12/2026; CIANITA-ERS-001 rev. 0.1 (pp. 3–20), RP-01–07, baseline `bba5af04b8ac49089982eef0c752d4729c7c4bad`. Prevalece sobre propostas anteriores apenas nos pontos expressos; não aprova toda ERS, PoCs, parâmetros, release ou ADRs integralmente. Preservar as decisões já aceitas das ADRs 0001–0002.

| ID | Estado | Direção | Pendência, responsável e gate |
| --- | --- | --- | --- |
| D01 | DECIDIDA | Acervo é capacidade do cofre; espaço pessoal único por conta e coletivo único por grupo; preservar IDs, titularidade e autoria; administrador de instância não lê por papel | Engenharia: migração/transações, transferência e último titular (05–07), #6 |
| D02 | DECIDIDA | ACL aditiva, negar por padrão, herança por subárvore sem deny; origem identificável, delegação explícita limitada e reautorização transacional | Engenharia: ACL persistida, audiência e revogação concorrente, jobs (08–09), #6 |
| D03 | PARCIAL | PDF.js local; DOCX isolado convertido a PDF (LibreOffice condicionado a licenças/testes); XLSX em grade de valores armazenados; sem edição, macros, avaliação de fórmulas, OCR ou nuvem | Engenharia: corpus, fidelidade limitada, licenças e sandbox (12–16) |
| D04 | PARCIAL | Limites conservadores configuráveis com unidades, fallback seguro, CPU/RAM/disco/tempo/concorrência limitados; negar em saturação | Engenharia mede e justifica valores em laboratório (12–17/21–24); operador valida capacidade física após 26. Nenhum número homologado |
| D05 | PARCIAL | Preservar notas, originais, revisões e autoria; sem expurgo automático primário; staging/derivados/logs separados, descarte supervisionado, inventário e auditoria | Engenharia propõe retenção por classe (02/12/20/22); mantenedor decide; preservar e negar descarte primário até lá |
| D06 | PARCIAL | Somente CI/VM/Compose descartáveis e dados sintéticos pré-alpha; restore independente em segundo ambiente com independência demonstrada; mesmo runner não prova off-host | Engenharia mede recuperação e recursos (02/22/24), justifica metas provisórias antes de aplicar; operador define NAS, energia, capacidade, destino e RPO/RTO reais após 26 |
| D07 | DECIDIDA | AGPL-3.0-only, autoria e avisos inalterados; disponibilização de código correspondente conforme obrigações | Engenharia revisa licenças/atribuições e SBOM (23); sem relicença |
| D08 | DECIDIDA | Grupos, espaços, ACL, Markdown, temas, acervo, leitores e busca básica autorizada P0/P1; texto documental, grafo/outline/favoritos e API/n8n P2 pós-alpha | Engenharia completa jornadas 05–24; não elevar outros P2/P3 |

## Alternativas, consequências e riscos

D01 rejeita acervo paralelo e privilégios implícitos; D02 rejeita deny sobreposto no MVP e ACL só no frontend. Quem lê cofre inteiro lê seus filhos; usar cofre separado ou concessão restrita. Não há DRM/E2EE; root permanece na fronteira de confiança. D03 rejeita Office executável, nuvem e conversor com credenciais: custo de isolamento e fidelidade limitada. D04 rejeita cotas arbitrárias e recursos ilimitados: medir antes de fixar política; falhar fechado. D05 rejeita limpeza automática primária: custo de armazenamento, alertas e revisão humana. D06 rejeita usar host pessoal como laboratório e extrapolar CI para durabilidade física. D07 preserva licença. D08 amplia escopo sem mudar arquitetura.

ADRs relacionadas: [0004](0004-identidade-e-espacos.md), [0005](0005-caminhos-logicos.md), [0006](0006-acl-cofres-pastas.md), [0007](0007-originais-privados.md), [0008](0008-previews-isolados.md), [0009](0009-busca-autorizada.md), [0010](0010-portabilidade-cofres.md), [0011](0011-hardening-operacional.md), [0012](0012-backup-pareado-laboratorio.md). ADR 0002 mantém protocolo experimental e recuperação antes da migração.

## Gates distintos

- Laboratório (24): todos P0/P1 aplicáveis, RP-01–06 e T01–T09 comprovados, integridade, isolamento/revogação, falhas, restore independente, upgrade entre builds, HTTPS/proxy, runtime offline, segurança/licenças. Critérios exclusivamente físicos não se aplicam ao laboratório, continuam NÃO EXECUTADOS e bloqueiam estabilidade; não dispensar ensaios equivalentes controlados.
- 25 prepara candidata; 26, somente com autorização específica e gates aprovados, pode criar tag imutável `v1.0.0-alpha.1` no commit homologado de develop e pre-release identificada de laboratório. Exceção única às tags de main. Se regras reais impedirem, bloquear publicação. Sem promoção ou deploy.
- 27: primeiro ensaio físico após publicação e autorização do operador, dados fictícios, preservar serviços/volumes. 28–30 condicionais pós-alpha. RP-07/MOB-01–05 gate separado. Estabilização e candidata final precedem 34 (PR develop → main, revisão humana e CI) e 35 (v1.0.0 estável em main, autorização separada). Beta/RC público opcional.
- Produção: gates laboratoriais e físicos, RPO/RTO e recuperação medidos, ambiente final, revisão humana, proteção de branches e operador. [DoD](../DESENVOLVIMENTO/DEFINICAO_DE_PRONTO.md).

## Governança verificada

PRs #41–44 merged em develop; [CI 47825031294](https://github.com/caiotomaza/cianita/actions/runs/47825031294) sucesso em oito jobs: php, frontend, docker, postgres-integrity, pdfjs-probe, docx-probe, xlsx-probe, preview-sandbox-probe. #2 fechada; #3–7/#9 abertas. main default; main/develop desprotegidas, rulesets vazios, autoexclusão desativada; quatro heads de #41–44 permanecem. Zero PRs abertas na consulta inicial. #9 permanece aberta: exigir PR e todos os checks vigentes no SHA exato no gate final, impedir force push/exclusão de permanentes, revisão humana na promoção; habilitar autoexclusão nativa por mantenedor autorizado. Conector não oferece mutação administrativa nem exclusão de refs; não criar workflow privilegiado. Conferir head/merge e dependências antes de limpar.

## Adendo de integração — 11/12/2026

A [ADR 0018](0018-integracao-temporaria-alpha.md) suspende temporariamente a espera obrigatória de CI remota para PR ordinária em develop; não altera escopo D01–D08, critérios T01–T09, gates RP, evidências, autorização de publicação, política de tag ou requisitos de estabilidade. Restabelecer CI estrita antes da tarefa 24. A governança histórica acima não representa configuração remota ativada.

**Refinamento local decidido em 13/12/2026:** itens explicitamente enviados à lixeira têm retenção de restauração de 30 dias; esvaziamento manual confirmado e expurgo após o prazo são requisitos. A decisão não autoriza apagar conteúdo ativo, órfãos ou históricos de itens ativos, nem habilitar expurgo antes da validação de recuperação. Consulte [contrato r11](../DESIGN/INTERACOES_R11.md).
