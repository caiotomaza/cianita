# Definição de pronto (DoD) e gates de release

**Aplicação local:** substituir referências operacionais a PR/CI por revisão do diff e execução local vinculada ao SHA-256 do ZIP. Seções de integração remota são históricas e a ADR 0018 não se aplica à entrega local. P0/P1 ou evidência crítica ausente impedem homologação. [Regras permanentes](../REGRAS_PERMANENTES_DE_DESENVOLVIMENTO.md).

O checklist distingue feature compilada, MVP demonstrável e produção segura. Um PR com CI verde não é automaticamente release.

## DoD de issue/feature

- [ ] Issue com motivação, RF/RNF, escopo, riscos e critérios observáveis.
- [ ] Implementação revisável sem duplicação ou abstração desnecessária.
- [ ] Auth, autorização e validação revisadas no backend.
- [ ] Testes unitários reais da regra modificada, positivos, negativos, borda e regressão; Feature/integração/E2E, concorrência e falha conforme impacto; N/A justificado em docs/config sem regra testável.
- [ ] CI PHP/TypeScript/infra relevante aprovada no commit exato para declarar aceite verificado; durante a [exceção temporária](../DECISOES/0018-integracao-temporaria-alpha.md), PR ordinária em develop pode ser integrada com CI pendente e DoD de validação ainda aberto. Não confundir merge com aceite.
- [ ] Migrations, rollback e impactos sobre storage descritos.
- [ ] Interface cobre erros, acessibilidade, estados e responsividade.
- [ ] `docs/` e ADRs relevantes atualizados no mesmo PR.
- [ ] Sem segredos, dados privados ou logs sensíveis no diff.
- [ ] PR para branch correta, revisão e merge conforme política.

## Gate de MVP demonstrável

- [ ] Login seguro e isolamento efetivo por cofre.
- [ ] Gestão de membros com revogação/sem escalada de privilégios.
- [ ] Editor, organização, anexos e exportação/importação interoperável.
- [ ] Lixeira/restauração de notas na interface e conflitos sem perda silenciosa.
- [ ] Testes E2E, acessibilidade, compatibilidade e documentação dos limites.
- [ ] Bloqueios P0 fechados **ou** comunicação explícita de protótipo experimental, sem uso como único repositório real.

## Ambiente pré-alpha e política de publicação

Por orientação do mantenedor, até a primeira pré-release os ensaios são exclusivamente em CI, Docker e VMs descartáveis, com dados sintéticos. Restore independente em segundo ambiente controlado continua obrigatório para o escopo. Testes em NAS/máquina física de destino só após publicação e autorização; não declarar seus resultados antecipadamente. O alvo 1.0.0-alpha.1 é pré-release de laboratório, não produção. A [ADR 0013](../DECISOES/0013-baseline-e-politica-alpha.md) formaliza exceção de tag em develop somente com autorização separada na tarefa 26; não autoriza publicação agora nem rebaixa gates críticos. O gate abaixo permanece integralmente aplicável à versão estável.

## Gate de release estável de produção

- [ ] Dependências travadas, auditadas e imagens identificadas por digest.
- [ ] Consistência PostgreSQL/Markdown após crash comprovada.
- [ ] Backup **e restauração em host limpo** testados e documentados.
- [ ] RPO/RTO definidos e medidos no exercício de recuperação.
- [ ] HTTPS, cookies, proxy, secrets e autenticação revisados no ambiente final.
- [ ] Testes de isolamento, segurança, regressão e carga adequados.
- [ ] Métricas, alertas, runbooks e responsáveis operacionais definidos.
- [ ] Migrações e plano de rollback aprovados, sem volume removal.
- [ ] Regras de proteção reais de `main`/`develop` ativadas.
- [ ] CI aprovada na referência da release, revisão humana, tag e notas de versão.
- [ ] Operador aprova janela de implantação e contingência.

**Regra:** sem prova dos gates críticos, a aplicação continua experimental, mesmo com CI verde.

## Gate documental

- [ ] [Changelog](../../CHANGELOG.md) em [Não lançado] atualizado com mudança real e referência conhecida; incompatibilidades/migrações registradas.
- [ ] Links relativos sem quebras, com [índice central](../README.md) atualizado.
- [ ] Termos e RF/RNF consistentes; [CX/D01–D08](../BASELINE_ERS_001.md) com estado explícito conforme conciliação vigente; evidências e testes vinculados.
- [ ] Toda afirmação de entrega corresponde a código, testes ou evidência de CI.
- [ ] Issues, riscos, documentação e instruções operacionais rastreáveis.

Ver [qualidade](TESTES_E_QUALIDADE.md), [roadmap](../ROADMAP.md) e [riscos](../REGISTRO_DE_RISCOS.md).

**Tarefa 20:** o ensaio CI de backup/restore em projetos Compose novos é evidência limitada do núcleo; não marcar o gate de host limpo físico, RPO/RTO ou upgrade real como concluído. D05/D06, #3/#4/#6 continuam bloqueadores. Ver [ADR 0012](../DECISOES/0012-backup-pareado-laboratorio.md).

## Gate integrado da tarefa 21
A [matriz de 97 IDs](../MATRIZ_HOMOLOGACAO_ERS.md) e o [relatório](HOMOLOGACAO_ALPHA.md) registram BLOQUEADA. Verificador documental aprovado não é gate de produto aprovado. Exigir todos P0/P1 aplicáveis, RP-01–06, decisões técnicas necessárias, upgrade/restore independente e T01–T09 completos em laboratório antes de declarar candidata alpha executável. Host físico alvo, capacidade e RPO/RTO reais são gates pós-publicação e estáveis, permanecem NÃO EXECUTADOS. Nenhuma versão publicada.

## Gate adicional de regras de produto (RP-01–06)

- [ ] PR cita [RP aplicáveis](../REGRAS_DO_PRODUTO.md), RF/RNF/CX e critérios afetados; explicita lacunas e decisões técnicas pendentes.
- [ ] Alteração de UI cumpre [guia de design](../DESIGN/PADROES_DE_INTERFACE.md), com evidências proporcionais de responsividade, a11y, estados, segurança e desempenho.
- [ ] Mudança de portabilidade verifica escopo usuário/cofre/pasta conforme impacto, reautorização, roundtrip, original e falhas; exportação não é backup.
- [ ] Mudança operacional preserva Docker como único runtime suportado, redes privadas, HTTPS e verificação dos protocolos no ponto de entrada.
- [ ] Release de produto inicial exige RP completos, aceitos e rastreados na matriz de homologação além dos gates anteriores; PoC ou CI verde não satisfaz o contrato. P0/P1 aplicáveis permanecem bloqueadores.

## Gate móvel RP-07

Antes de liberar APK: ADR/API/auth aprovados, gates web críticos atendidos, MOB-01–05 demonstrados em Android suportado, build/lint/testes CI, assinatura, upgrade, LAN/VPN/HTTPS, isolamento, revogação, conflito e recuperação. [Cliente Android](../MOBILE/CLIENTE_ANDROID.md). Gate próprio, não substitui web.

## Gate da alpha controlada — tarefa 24

- [ ] Política temporária encerrada, exigência estrita de CI pré/pós-merge restabelecida e eventuais regressões pendentes corrigidas. Todos os jobs atuais no SHA de homologação aprovados; sem dispensar a governança de release.

- [ ] Todos P0/P1 aplicáveis da matriz, RP-01–06 e T01–T09 comprovados em ambiente descartável, sem diferimento por conveniência.
- [ ] Restore em segundo runner/VM ou independência comprovada, upgrade entre builds, integridade, concorrência, falhas, isolamento e segurança demonstrados; não substituir por dois projetos no mesmo runner.
- [ ] Limites laboratoriais e resultados medidos, documentação/CI no SHA, riscos registrados; não afirmar metas físicas.
- [ ] Candidata 25 e publicação 26 em autorização separada, main intacta; gate continua BLOQUEADO. Critérios físicos ficam na etapa 27 e gate estável; nenhum teste em host pessoal pré-alpha.
