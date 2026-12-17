# Entrega local r36 — Login e identidade

**Estado:** experimental, não homologada. ID `2026-12-16_09-40-43__feat__login-r36`. 2026-12-16T09:40:43.832675-03:00 (America/Fortaleza). Baseline r35 `32fbe966fea31eaeefeb1605c6ea00a161ac709ceea205ab7eb9432111bbbd4e`, conferida contra o SHA-256 externo e ZIP íntegro. R35 era a versão em uso relatada pelo mantenedor. Sem acesso ao computador, GitHub, deploy, alteração de banco/volumes ou consulta aos links oficiais.

## Análise, decisão e implementação

O login r35 não oferecia Relembrar, o guard rejeitava recaller, a área interna exibia avisos genéricos e não havia rodapé de links. A solicitação permite mudar a política de sessão. Preservado o login por senha, a rejeição do recaller nativo Laravel, o epoch, a regeneração, CSRF, throttling e o serviço de revogação. A opção marcada cria uma sessão persistente no servidor por até 30 dias desde a autenticação, sem acesso a senha/localStorage e sem renovar o prazo absoluto. Sessões comuns usam cookie temporário e inatividade de 120 min (configurável). A retenção técnica passa a 30 dias, inclusive para registros comuns até GC; autorização é verificada por prazos e epoch. Sessões legadas sem metadados exigem novo login. O driver exclusivo cookie não pode usar Relembrar. Prazo e forma de persistência foram decisões técnicas desta revisão; navegador com restauração de sessão pode manter cookie temporário. Não se afirma proteção contra dispositivo comprometido, concorrência/replay ou restauração não testada.

O cartão mantém o design vigente, adiciona checkbox nativo marcado inicialmente e ajuda breve. A escolha desmarcada sobrevive a erro de validação. Dois links externos no rodapé da janela (site e repositório confirmados nas fontes/chat), SVGs próprios com dimensões e traço estabelecidos, novas abas, rel seguro e sem tráfego automático. O rodapé interno informa revisão lida do marcador instalado na imagem e módulo efetivo (R36 · Desenvolvimento no iniciador local). Não altera APP_DEBUG, autenticação, ACL de cofres ou infraestrutura fora do escopo. A página auxiliar proposta antes da confirmação da URL foi descartada e não integra o ZIP. O teste Node de título inicialmente falhou por essa página, foi preservado e passou na versão final.

Referências consultadas: fontes locais do projeto, RPD v1.3, design v0.3, SEC-02, controladores/middlewares/configuração, [Laravel 13 Authentication](https://laravel.com/docs/13.x/authentication), [HTTP Session](https://laravel.com/docs/13.x/session) e documentação do HttpFoundation. Nenhum acesso ao repositório remoto. A RPD v1.4 e [contrato](../DESIGN/LOGIN_R36.md) registram a decisão explícita. Nenhuma migration, lockfile ou licença foi alterada.

## Testes e validação

| Comando/ensaio | Código | Resultado |
| --- | --- | --- |
| npm test | 0 | aprovado — 175 testes Node, 175 aprovados, 0 falhos (3 novos). Não executa Laravel. |
| python3 -B scripts/check_repository_structure.py | 0 | aprovado — 619 caminhos verificados antes de adicionar evidências e manifesto. |
| python3 -B -m unittest discover -s tests/probes -p test_repository_structure.py | 0 | aprovado — 7 testes aprovados. |
| node --check tests/browser/interface.mjs; ast.parse dos scripts Python de interface | 0 | aprovado — Sintaxe dos scripts de teste. |
| npm run build | 127 | falhou — vue-tsc ausente; Vite não executado. |
| python3 tests/browser/login-r36.py <diretório-temporário> | 1 | falhou — Playwright iniciou a tentativa, mas /usr/lib/chromium/chromium não existe; processo do navegador saiu 127. Sem dados visuais reais. |
| PHP lint/PHPUnit (Unit/LoginSessionTest, Feature/LoginExperienceTest, AccountIdentityTest); PostgreSQL, Redis, Docker, E2E HTTP e restore | — | não executado — Executáveis PHP, Composer, Docker e dependências de runtime indisponíveis. Testes escritos, sem aprovação inferida. |


## Pendências, riscos e reversão

O código PHP não foi executado nem lintado neste ambiente. O build e a inspeção visual real não estão validados. Reexecutar em instalação nova com dados sintéticos, verificar cursor, foco, contraste, responsividade, cliques, R36 · Desenvolvimento, escolha de Relembrar e reabertura do mesmo perfil/origem após fechar navegador, expiração, reset, logout, desativação e revogação concorrente. O teste integrado verifica metadados de cookies via CDP e bloqueia requisições externas. O backup integral e todos os demais gates r28 permanecem conforme situação da r35. Não promover para produção nem usar como cópia única. Para reverter, preservar a r35 e seus volumes/credenciais; não remover volumes nem utilizar upgrade in-place. O ZIP é de código e documentação, não backup de dados.
