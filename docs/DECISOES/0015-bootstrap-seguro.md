# ADR 0015 — Bootstrap seguro e compatibilidade efetiva

**Estado:** decisão implementada na tarefa 01, validação condicionada à CI do commit correspondente. Sem alteração de schema ou implantação.

## Contexto

O setup do template instalava dependências, gerava chave e executava migrations. O lock Symfony 8.2 exige PHP 8.4.1; Node 22.12+ é mínimo da linha 22 para Vite/plugins. Contexto amplo de build expunha risco de incorporar arquivos privados locais.

## Decisão

- Auxiliar `scripts/bootstrap.py init/check` no host POSIX, Python 3 sem dependência adicional: gerar segredos somente quando não existe `.env` nem vestígio de instalação no projeto Compose padrão. Publicação exclusiva via hard link de temporário 0600 com fsync; configuração existente intocada. Validar configuração efetiva e topologia; não exibir valores. Não aceitar overrides de projeto. `composer setup` só verifica; retirar script Composer `dev` e hooks de criação com migrations/SQLite/chave. Runtime Compose.
- `cianita:bootstrap` consulta catálogo PostgreSQL, Redis e storage; `--initial` exige vazio. Nenhuma migration automática. Migração nova explícita, condicionada a preflight. Upgrade depende de backup/restore, revisão e autorização operacional. Não comprova chave histórica correta, nem exclusão mútua entre comandos.
- PHP `^8.4.1` em manifesto/lock, runtime PHP 8.4 verificado; Composer sem plataforma fictícia. Node 22 >=22.12 e npm com engine-strict. Lock recalculado por Composer, versões preservadas após reparo #47.
- Contexto Docker com allowlist e cópias explícitas; ignore Git para segredos e arquivos privados. Preservar `tests/Integration` e `tests/probes`; testes de processo, negativos, contexto real e preservação sintética em CI.

## Consequências

Instalações antigas com configuração ausente/inválida ou permissões inadequadas falham sem alteração: recuperar configuração original. Python auxiliar depende de POSIX/hard link/fsync; outros ambientes não homologados. O preflight observa estado em um instante, não garante atomicidade nem recuperação. Volumes renomeados ou projetos personalizados exigem avaliação manual; não procurar ou alterar recursos de terceiros. Backup e restore, crash físico, upgrade real, proteção de branches e release continuam condicionados aos gates existentes.

## Rastreabilidade

RNF-03/04/05/10/11; CX-RNF-02/03/04/06/11; T04/T09; RP-05/06; #3/#9. [Implantação](../INFRAESTRUTURA/IMPLANTACAO_E_AMBIENTES.md), [segredos](../INFRAESTRUTURA/CONFIGURACAO_E_SEGREDOS.md), [dependências](../INFRAESTRUTURA/ATUALIZACAO_DE_DEPENDENCIAS.md), [testes](../DESENVOLVIMENTO/TESTES_E_QUALIDADE.md).
