# Entrega local R38 — Configurações e ajuda

16/12/2026 · Experimental · Sem homologação para produção

Base de trabalho fornecida pelo mantenedor, cianita.zip com marcador r37 e alterações locais, SHA-256 30186e22fe75e66b83360cdf344617df98e2243654593269bd856cfafd311301. Não houve comparação com um checksum externo da entrada. A r26 permanece histórica. O pacote não inclui credenciais, dependências instaladas, dados da instância, histórico Git ou scripts pessoais de diagnóstico de login.

## Critérios e execução

| Requisito | O que verificar | Evidência |
| --- | --- | --- |
| RP-01, RF-01–04 | Cadastro inicial, login por e-mail ou usuário, alteração limitada e permissões da instância | SettingsRevisionTest, LoginExperienceTest, AccountIdentityTest |
| RF-03/04/07 | Administração de grupos, sucessão, último administrador, movimentação e reversão em caso de erro | GroupOperationsTest e SettingsRevisionTest |
| RNF-01/02 | Troca obrigatória, novo conjunto privado, consumo individual, revogação, falha do aviso | SettingsRevisionTest, teste concorrente em PostgreSQL e ensaio de navegador |
| UX | Conta, Aparência, Contas, Grupos, E-mail, ajuda condicional e feedback | tests/browser/settings-r38.py, Chromium em 1300 × 850 e 390 × 844 |
| Operação | Banco, Redis e diretório privado | cianita:local-account e cianita:ready em laboratório isolado |

A [ADR 0020](../DECISOES/0020-contas-grupos-recuperacao.md) registra decisões, riscos e diferenças entre titular, administrador adicional e administrador da instância. A interface mantém os controles de foto e saída em Conta. A preferência Sistema acompanha o dispositivo e os modos manuais persistem por conta no navegador. As seções antigas e o atalho de largura de leitura saíram de Configurações. Os padrões internos de editor foram preservados.

## Resultados e limitações

O build Vue/TypeScript/Vite e os 152 testes Node passaram. Em banco PostgreSQL 17 novo, 643 testes PHP passaram. No SQLite, 637 passaram e seis testes específicos do PostgreSQL foram pulados. Os testes de interface usam navegador separado para titular e administrador, com dados sintéticos. A barra de seleção tem altura estável para impedir que o segundo clique atinja outra conta. E-mail verificado por transporte em memória e simulação de erro. Não houve envio real, publicação de feedback, acesso ao GitHub ou implantação.

Regressões preexistentes corrigidas durante a integração incluem a conta perdida no login, sessão do cadastro inicial, prazo absoluto de 30 dias, argumentos do cadastro legado, importação de Request no arquivo de notas, chave de caminho na prévia e colisões de limitação entre rotas. A fila de importação preserva até três trabalhos simultâneos na aplicação, aguarda os ativos e para de distribuir itens após falha. Ajustados testes de camada CSS, contagem de páginas, entrada explícita na raiz e texto da validação. O modelo de ambiente voltou a ser UTF-8.

O diagnóstico de backup falha por contrato de recuperação ausente para as migrations atuais. Não cadastrar hash sem restauração comprovada. Sem teste Docker Desktop, FrankenPHP, Redis 7, Gmail real, auditoria completa de dependências ou validação integral de acessibilidade. O ambiente de ensaio usou PHP 8.4.27, PostgreSQL 17.12, Redis 8.0.2 e Chromium headless. O teste de navegador desta entrega é independente do roteiro histórico interface.mjs, cujos seletores antigos requerem revisão.

## Reproduzir sem dados pessoais

Use uma cópia de desenvolvimento descartável com dependências instaladas. Para comparar backends use bancos de teste novos e execute uma suíte por vez, pois as fixtures compartilham a área de armazenamento de testes. Nunca execute RefreshDatabase contra uma instalação. No PostgreSQL, forneça as variáveis DB_* de um banco vazio exclusivo de testes.

```sh
npm ci --engine-strict
npm run build
npm test
php vendor/bin/phpunit --filter=SettingsRevisionTest
python3 -B scripts/check_repository_structure.py
python3 -B scripts/backup_schema.py
```

Para o navegador, use uma instância de laboratório vazia já migrada, antes do cadastro, com Playwright e Chromium instalados. O roteiro cria dados sintéticos, não usa o ambiente Windows já provisionado e bloqueia navegação externa.

```sh
CIANITA_SMOKE_LAB=1 CIANITA_TEST_PORT=8080 python3 tests/browser/settings-r38.py
```

Para Windows consulte [as instruções locais](../../LEIA-ME-LOCAL.md). Instale em pasta nova. Para voltar à versão anterior, pare o laboratório e reabra a instalação preservada, com seus volumes e chave originais. Não aplique reversão destrutiva nem substitua o banco da anterior. O pacote é uma cópia do código e não contém os cofres.
