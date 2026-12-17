# Entrega local r26 — 15/12/2026

ID `2026-12-15_11-13-44__auditoria__seguranca-r26`, UTC−03:00. Baseline adotada `Cianita-Local-r25(1).zip`, SHA-256 `174f0ecb8a209e695082b1ce30003a9276091668f86533c2b4490ebdc71d5f5e`; r24 conferido contra manifesto histórico. Extração isolada e CRC verificados. Sem GitHub, Codex, deployment ou acesso ao computador do mantenedor.

## Análise e entrega

Documento canônico: [Padrão permanente de segurança, estabilidade, recuperação e testes](../SEGURANCA/PADRAO_PERMANENTE_SEGURANCA_ESTABILIDADE_TESTES.md). Pesquisa dirigida a Laravel 13/PHP 8.4, PostgreSQL 17, Redis 7, Docker/FrankenPHP, criptografia, identidade, autorização, estabilidade, privacidade e recuperação. Baseline inspecionada; normas públicas consultadas, sem texto integral das normas comerciais. Identificados achados A01–A14, com bloqueador de schema do backup confirmado. A decisão do usuário exclui SMS; e-mail é futuro. Arquitetura de chaves, perfil E2E, passkeys/TOTP e demais escolhas técnicas constam como propostas, não mudanças aprovadas ou implementadas.

## Validação real

| Comando | Saída | Resultado |
|---|---:|---|
| `npm test` | 0 | aprovado: 129 testes Node; 129 aprovados, 0 falhos; sem HTTP real. |
| `python -B -m unittest discover -s tests/probes -p test_repository_structure.py` | 0 | aprovado: 5 testes puros; não executa git ls-files na árvore extraída. |
| `python -B -m unittest discover -s tests/probes -p test_backup_format.py` | 1 | falhou: 13 testes; 12 erros em setUp por select_schema recusado; 1 sem erro. |
| `import backup_schema; migration_digest(Path("database/migrations")); select_schema(digest)` | 0 | falhou: Exceção BackupError capturada pelo diagnóstico; digest 248ff593fb9247500e5a11686df55dd2b254fb6d34f9148f23dc598b73935f98 não registrado. |
| `python -B -m unittest discover -s tests/probes -p 'test_*.py'` | — | falhou: Execução interrompida pelo limite de 20 s, saída parcial com erros/falha; sem sumário final, nenhuma contagem global afirmada. |
| `npm run build` | 127 | falhou: vue-tsc não instalado; build não chegou ao Vite. |
| `python -B scripts/bootstrap.py check` | 1 | falhou: .env ausente no ZIP de código. Não gerar configuração só para declarar teste aprovado. |
| `PHPUnit/Feature/Integration, Composer audit, Docker/PG17/Redis, HTTP/TLS, backup/restore, NAS, scanner de imagem e revisão criptográfica independente` | — | não executado: Composer, Docker e vendor ausentes; sem runtime isolado configurado. Não foi tarefa de implementação. Nenhuma aprovação inferida. |
| `git/GitHub, Codex, deploy, alteração de volumes` | — | não aplicável: Modo local e pesquisa documental; não autorizado. |

## Limites, riscos e próximos gates

Sem modificação de app, resources, configs, migrations, lockfiles, scripts operacionais ou licença. Não confundir os testes Node/estrutura com execução de Laravel ou homologação. A falha de backup é real na baseline; não corrigida porque a tarefa é pesquisa/regras, e o reparo exige PostgreSQL real e restore independente. Não desabilitar o guard. O build segue bloqueado e o ambiente não tem configuração/runtime de produção. A r26 permanece experimental e não deve guardar credenciais reais. Próxima prioridade sugerida: S1 do padrão, schema e recuperação pareada antes de migração criptográfica. Nenhum P0/P1 encerrado.

## Pacote e reversão

ZIP completo cumulativo r26 com documentação e evidências; preservar r25 original. Reversão documental: voltar à cópia r25 sem alterar instância ou volumes. Manifesto e SHA-256 externo acompanham entrega. Histórico de CI preservado como registro, nunca acionado. Não houve auditoria integral de CVEs, pentest ou restauração efetiva.
