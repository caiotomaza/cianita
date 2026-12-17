# Como contribuir com a Cianita

Leia [o fluxo local](LEIA-ME-LOCAL.md) e [AGENTS.md](AGENTS.md). As seções de Git e PR são históricas.

A Cianita é um projeto self-hosted em estágio **alpha**. Leia o [roadmap](docs/ROADMAP.md) e as [diretrizes para agentes](AGENTS.md).

## Estratégia de branches

```text
main                          versão estável / produção
└── develop                   integração contínua das mudanças
    ├── feat/editor-markdown  funcionalidade
    ├── fix/isolamento-cofre  correção
    └── docs/implantacao     documentação
```

Toda alteração nasce da `develop`, recebe commits semânticos em português e retorna por PR à `develop`. Releases são PRs de `develop` para `main` depois da aprovação da CI, revisão de segurança, migrações e estratégia de rollback. Um PR aberto para `main` não representa automaticamente uma release autorizada.

Após **merge confirmado**, excluir a branch temporária. Preferir a função nativa do GitHub **Automatically delete head branches** em Settings → General → Pull Requests; aplicar e verificar também a proteção de `main`/`develop` conforme [issue #9](https://github.com/caiotomaza/cianita/issues/9). Branches de release/hotfix exigem reconciliação antes da limpeza.

Formato de commits: `tipo(escopo opcional): descrição no imperativo em português`. Tipos aceitos: `feat`, `fix`, `refactor`, `test`, `docs`, `chore`, `ci`, `build`, `perf` e `revert`. Mudanças incompatíveis devem marcar `!` e explicar `BREAKING CHANGE:` no corpo.

## Continuidade e ambiente de teste

Antes de iniciar, consulte [AGENTS](AGENTS.md), [checkpoint](docs/DESENVOLVIMENTO/CONTEXTO_E_CONTINUIDADE.md) e [roteiro Alpha](docs/DESENVOLVIMENTO/ROTEIRO_ALPHA.md); valide develop/PRs/CI atuais. Até a primeira alpha, testes exclusivamente em ambientes controlados com dados sintéticos; máquina real de destino somente após publicação e autorização. Durante a [política temporária](docs/DECISOES/0018-integracao-temporaria-alpha.md), não aguardar conclusão da CI remota para merge ordinário em develop; registrar estado, preservar verificações e corrigir falhas relevantes conhecidas. Não avançar dependência funcional ausente; não usar CI pendente como único bloqueio. Gates de release permanecem integrais. Registrar passagem de trabalho e evidências, sem depender de conversa externa.

## Qualidade mínima

Cumprir [regras RP](docs/REGRAS_DO_PRODUTO.md), [design web](docs/DESIGN/PADROES_DE_INTERFACE.md) e gate móvel próprio quando aplicável; runtime suportado exclusivamente Docker Compose e HTTPS fora do loopback.

1. Abrir uma issue ou documentar a motivação no PR, incluindo RF/RNF, riscos e critérios de aceite; CX da [baseline candidata](docs/BASELINE_ERS_001.md) não substituem IDs vigentes.
2. Escrever testes de autorização negativa: usuário não membro, membro leitor e nota de outro cofre.
3. Não capturar ou exibir dados privados em logs e mensagens de erro.
4. Executar `php artisan test` e `npm run build`; quando modificar containers, validar `docker compose config` e smoke test HTTP.
5. Garantir revisão de migrações, uso de volumes e controle de acesso. Não usar rollback destrutivo.
6. Documentar recursos não implementados como pendentes. Atualizar [CHANGELOG.md](CHANGELOG.md) em [Não lançado] e notas afetadas de `docs/` no mesmo commit lógico; validar links/IDs e justificar N/A para testes unitários quando não houver código/regra alterada. Registrar evidências reais e revisão do diff.

## Organização

`app/Http` contém a borda HTTP; `app/Models`, as entidades de persistência; `app/Policies`, as autorizações; operações com armazenamento/compensação devem ser encapsuladas em serviços específicos conforme cresçam. O frontend reside em `resources/js`, e a infraestrutura em `docker/` e `compose.yaml`.

Dados reais de notas não devem constar de fixtures do repositório público.

## Configuração de CI e proteção

Administradores devem tratar proteção de `main` e `develop` conforme #9. Durante a exceção temporária de develop, não modificar configurações por inferência; restaurar exigência estrita antes do gate final, respeitando permissões e regras efetivas. **A existência deste documento não ativa essas proteções no GitHub.**

## Estado da entrega

Lockfiles versionados e auditados desde a PR #11; journal experimental e ensaio de crash desde #13. Backup/restauração, migração legada, durabilidade física e n8n permanecem pendentes. Não classificar como produção; n8n é evolução posterior, não gate obrigatório do núcleo.

## Exceção de pré-release

[ADR 0013](docs/DECISOES/0013-baseline-e-politica-alpha.md) permite apenas tag `v1.0.0-alpha.1` em develop homologada na tarefa 26 com autorização separada; não é promoção, deploy ou tag estável. Release estável em main após revisão humana e gates completos.