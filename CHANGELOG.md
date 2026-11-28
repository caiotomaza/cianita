# Changelog — Cianita

Registro de mudanças não lançadas. Não representa release nem homologação. Conciliar com o changelog da PR #14 antes da integração; não descartar histórico.

## [Não lançado]

### Adicionado

- Prova de conceito isolada do manifesto de inventário de backup: validação de campos, caminhos, tamanho, SHA-256 e completude declarada, com testes unitários. Refs [#4](https://github.com/caiotomaza/cianita/issues/4). Não captura dados nem restaura instâncias; formato candidato, sem compatibilidade de restore publicada.

### Alterado

- Registra a execução unitária da PoC separadamente dos testes PostgreSQL; preserva todos os gates existentes, inclusive auditoria Composer.
