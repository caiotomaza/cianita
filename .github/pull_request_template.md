## Objetivo

Descreva a necessidade, RP aplicáveis, RF/RNF (CX somente como proposta), issue relacionada e critérios de aceite.

## Mudanças implementadas

-

## Validações

- [ ] Testes de autorização e isolamento entre cofres
- [ ] Testes unitários reais da regra alterada ou N/A justificado
- [ ] Testes PHP
- [ ] TypeScript/build frontend
- [ ] `docker compose config` e smoke test (se infraestrutura mudou)
- [ ] Migrações, rollback e impacto nos dados revisados
- [ ] CHANGELOG.md atualizado em [Não lançado]; incompatibilidades/migrações descritas
- [ ] Documentação e roadmap revisados; notas afetadas atualizadas, links e IDs conferidos
- [ ] Nenhum segredo, arquivo de cofre real ou `.env` incluído

Informe ambiente, SHA exato, comandos, exit codes, contagens quando disponíveis, links CI e status APROVADO/FALHOU/NÃO EXECUTADO/N/A com motivo. Não expor dados privados. Confirmar base/head, diff e estado observado dos checks. Na exceção temporária de develop, CI pendente não exige espera; confirmar merge e ausência de trabalho exclusivo antes de limpar a branch, registrar CI pré/pós-merge e verificar resultados em próxima execução. Gate estrito de release permanece.

## Continuidade e evidências

- Base/head SHA, branch e PR; requisitos/ADRs afetados; estado operacional vs. PoC; próximo passo e bloqueadores.
- ID comum de evidências ou run/job real; testes não executados e motivo. Somente ambientes controlados e dados sintéticos antes da primeira alpha.
- [ ] Checkpoint de continuidade e roteiro/matriz revisados conforme mudança real de estado
- [ ] Nenhuma tentativa de contornar falha de CI/auditoria ou promover release sem autorização

## Riscos e limitações

Liste riscos conhecidos e funcionalidades ainda não desenvolvidas.

## Destino

- [ ] PR de feature/fix para `develop`
- [ ] PR de release validada de `develop` para `main`
