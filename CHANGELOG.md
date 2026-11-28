# Changelog — Cianita

Registro de mudanças não lançadas, sem homologação ou release. Conciliar com as PRs #14 e #16 antes da integração, preservando o histórico.

## [Não lançado]

### Adicionado

- Prova de conceito pura de classificação de notas legadas e mapeamento candidato de versão, com validação de escopo, estado, referência e hashes fornecidos; testes unitários e proposta na ADR 0002. Refs [#3](https://github.com/caiotomaza/cianita/issues/3). Não habilita migração, altera esquema ou escreve dados.

### Alterado

- CI executa os testes unitários da classificação experimental separadamente da integração PostgreSQL, preservando todos os gates existentes.
