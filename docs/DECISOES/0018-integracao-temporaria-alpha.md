# ADR 0018 — Integração temporária sem espera da CI remota

**Nota de vigência:** procedimento remoto histórico, inaplicável ao modo atual por ZIP. Não autoriza acesso ao GitHub, PRs, merges ou CI. Preservado para rastreabilidade, sem revogar as regras de promoção local.

**Estado: DECIDIDA, temporária**, por solicitação do mantenedor em 11/12/2026 (America/Fortaleza). RP-05, #9. Aplicável a PRs ordinárias de desenvolvimento em develop até o retorno formal à política estrita, obrigatoriamente antes da tarefa 24. Complementa a [ADR 0013](0013-baseline-e-politica-alpha.md) sem alterar seus gates de publicação.

## Motivação e decisão

A espera síncrona por todos os jobs longos do GitHub Actions em cada chat torna a integração excessivamente demorada. Separar **integração** de **validação/homologação**. O agente não precisa aguardar conclusão dos jobs pré/pós-merge nem fazer polling repetitivo. Após revisar diff, base/head, riscos, testes disponíveis e permissões reais, pode integrar PR ordinária em develop com CI pendente, em execução ou ainda não publicada, desde que o GitHub permita e não haja falha relevante conhecida não tratada, conflito, revisão bloqueante ou dependência funcional ausente. Uma correção pode atacar falha da base sem alegar aprovação inexistente. Confirmar merge e SHA destino, registrar checks observados e link; limpar somente branch exclusiva integrada, se permitido, sem espera de CI pós-merge. Não avançar trabalho que dependa de schema, autorização, integridade ou recuperação ainda não implementados/verificáveis.

## O que permanece

Testes reais, workflows e auditorias ativos; nenhuma alteração em branch protections, regras, credenciais ou permissões por esta ADR. Não burlar check requerido pelo GitHub, esconder falhas, aprovar formalmente o próprio PR ou declarar verde sem evidência. Apenas ambiente controlado antes da alpha. Se CI falhar depois do merge, corrigir regressão em branch própria e repetir ensaios; reconsultar base e CI no início da próxima execução. CI pendente é estado de validação, não aceite. Não usar dados reais. Preservar AGPL-3.0-only.

## Consequências e reversão

Aceita-se temporariamente maior risco de regressão em develop, não em release. Alternativa de desativar workflows rejeitada, pois destruiria evidência e cobertura. Alternativa de manter espera em cada chat adiada. Sem automatizar merge privilegiado ou alterar configuração real. **Antes da tarefa 24:** PR de governança restaura regra de merge somente com CI integral aprovada no SHA exato, confirmação pós-merge e tratamento da #9 conforme autorização/permissões; revisar AGENTS, CONTRIBUTING, DoD, fluxo, roteiro e template. Se não for possível concluir a governança exigida, bloquear publicação e registrar. Todas as evidências de P0/P1 aplicáveis, RP-01–06, T01–T09 e restore independente permanecem exigidas para alpha; sem exceção em main, candidata, tags, publicação ou produção. Host físico somente pós-alpha e autorizado. Não criar release apenas porque develop integrou.

Referências: [AGENTS](../../AGENTS.md), [fluxo](../DESENVOLVIMENTO/FLUXO_GIT_CI_CD.md), [DoD](../DESENVOLVIMENTO/DEFINICAO_DE_PRONTO.md), [roteiro](../DESENVOLVIMENTO/ROTEIRO_ALPHA.md), [riscos](../REGISTRO_DE_RISCOS.md).
