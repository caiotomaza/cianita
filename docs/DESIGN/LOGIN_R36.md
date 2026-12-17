# Login — Relembrar e identidade do projeto (r36)

**Requisito CX-LOGIN-36** (RF-01, RNF-01/02/09, SEC-02, DS-07/09/12). Solicitação do mantenedor em 16/12/2026, com referências visuais da Cianita e do painel de login Qwen. A referência orienta a posição dos links, sem reproduzir a interface ou os ativos de terceiros.

## Decisões e aceites

- Logo, cartão, campos e botão Entrar da Cianita mantidos. Checkbox nativo acessível **Relembrar**, abaixo da senha, marcado em toda nova apresentação do login. O formulário envia 1 ou 0 e preserva a opção após erro de validação. Valor omitido em requisição fora da interface significa falso.
- Rodapé fora do cartão, centralizado horizontalmente na parte inferior da janela. Em telas curtas, acompanha a rolagem natural, sem cobrir campos. Exatamente dois links, com nomes acessíveis, tooltip, alvos de 44 CSS px, SVGs locais de 18 × 18, viewBox 24 × 24, traço 2 e currentColor; foco e hover com tokens semânticos e fundo azul suave nos temas claro e escuro. Ícone de web e representação gráfica própria para o GitHub.
- Site confirmado pelo mantenedor: https://caiotomaza.github.io/projetos/cianita/. Repositório registrado na documentação: https://github.com/caiotomaza/cianita. Abrir somente sob ação do usuário, em nova aba, com noopener/noreferrer. Sem scripts, fontes, ícones externos, telemetria ou consulta aos destinos durante o build.
- Retirar os avisos “Contas são criadas pelo administrador da instância.” e “Instância local” do cartão. Exibir revisão derivada de VERSAO_LOCAL.txt empacotado no runtime e perfil efetivo. O laboratório com CIANITA_LOCAL_LAB=1 apresenta “R36 · Desenvolvimento”, mesmo com APP_ENV=production por segurança do runtime. Produção, testes e homologação respeitam APP_ENV; valores desconhecidos não são apresentados como conhecidos. Não alterar debug, rede ou autorização.

## Contrato de sessão

O usuário aprovou a opção marcada por padrão. Para atender ao retorno após fechar o navegador, a r36 opta por uma sessão de servidor persistente, com prazo absoluto de 30 dias desde a autenticação por senha. A duração é decisão técnica desta revisão e pode ser reavaliada. Nenhum recaller/remember_token é emitido ou aceito. A aplicação não guarda senha, token bruto ou conteúdo em localStorage.

A escolha e os timestamps ficam na sessão existente. O cookie de sessão mantém HttpOnly, host-only, SameSite=Lax e Secure sob HTTPS. O cookie da opção marcada recebe a data fixa; navegação não renova o prazo. Desmarcar gera cookie de sessão do navegador e mantém o limite de inatividade SESSION_LIFETIME (120 min no pacote), além do teto absoluto de 30 dias. Navegadores com restauração de sessão podem reter cookies temporários; logout é o método de encerramento explícito. Sem política de prazo registrada, a sessão anterior precisa autenticar novamente. Não permitir Relembrar quando o driver é cookie (sem sessão no servidor).

A retenção técnica Laravel é 30 dias para suportar sessões persistentes; portanto registros físicos de sessões comuns/visitantes podem permanecer até o garbage collection mesmo após perder autorização por inatividade. No laboratório, SESSION_DRIVER=database e SESSION_ENCRYPT=true permanecem. Sessões de navegador com maior duração aumentam a janela de risco se o dispositivo ou cookie for comprometido. Mostrar ajuda para desmarcar em dispositivo compartilhado. A opção não altera ACL, epoch, autenticação de ações críticas ou o bloqueio de credenciais de recuperação e logout.

**Precedência SEC-02.4:** decisão explícita r36 permite persistência da sessão revogável no servidor. Preservada a proibição do recaller nativo do Laravel. [Laravel Authentication 13.x](https://laravel.com/docs/13.x/authentication) e [HTTP Session](https://laravel.com/docs/13.x/session) consultadas. Nenhuma migração, novo token, nova dependência, APP_KEY ou alteração de dados.

## Testes e limites

- Unit: política absoluta, inatividade, estado inválido.
- Feature: login inicial e erro de validação, links/ambiente, cookie marcado e desmarcado, expiração, token nativo não emitido, logout, reset, sessão antiga e rejeição do driver cookie.
- E2E sintético local: ambos os temas, viewports de 320 px a desktop e paisagem, teclado, estados/hover, form nativo, SVGs, endereço real e cookie via CDP; não navegar aos destinos externos.
- Homologação requer HTTP real em PostgreSQL, verificação da data do cookie após fechar/reabrir o navegador com mesmo perfil e origem, logout, desativação e recuperação, replay após logout, concorrência de revogação, expiração/inatividade e restauração de backup. A existência de testes no código não comprova sua execução.

Consultar [entrega r36](../DESENVOLVIMENTO/ENTREGA_LOCAL_R36.md). Instalação experimental isolada e dados sintéticos; não promover enquanto houver gates P0/P1 pendentes.
