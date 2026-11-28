# Changelog — Cianita

Registro de mudanças não lançadas. Conciliar com PRs #14, #16 e #17 antes da integração, preservando histórico.

## [Não lançado]

### Adicionado

- PoC isolada de classificação de journal e caminhos UUID, com testes unitários e ensaio Linux de fsync, publicação sem sobrescrita e erro de escrita via /dev/full. Refs [#3](https://github.com/caiotomaza/cianita/issues/3). Não altera o protocolo ativo, não habilita resolução de pendências e não comprova durabilidade física de produção.

### Alterado

- Registra propostas de integridade de escopo, resolução auditada e idempotência de criação na ADR 0002; CI executa as provas separadamente sem afrouxar gates.
