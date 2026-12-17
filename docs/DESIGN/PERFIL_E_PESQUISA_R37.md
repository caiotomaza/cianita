# DS-SPACE-37 — Perfil e pesquisa do Meu espaço

**Decisão aprovada:** 16/12/2026, conversa R37. **Estado:** implementação experimental sobre R36, sem homologação integral. Prevalece sobre o alinhamento r18 e o cabeçalho histórico do Meu espaço. As capturas do DeepSeek são referência pontual de interação para o acionador de conta, não de identidade visual, código ou ativos. Obsidian, Google Drive e Standard Notes mantêm sua precedência funcional.

## Contrato

- Cabeçalho desktop: preservar a marca Cianita na coluna lateral; pesquisa de nomes no centro da coluna principal. A largura equivale a **50% da caixa externa de `.space-main`**, depois de descontada a barra lateral e a margem direita do painel. O centro da pesquisa coincide com o centro desse painel em todas as seções e ao redimensionar; não alinhar a sua borda esquerda ao painel nem ao conteúdo interno. Até 48rem, largura integral do painel e acionador de navegação lateral.
- Remover ajuda, engrenagem e avatar do cabeçalho do Meu espaço. Não remover os controles equivalentes do workspace editorial.
- Remover contador de cofres próprios e atalho duplicado de armazenamento do rodapé; seção Armazenamento e medição existentes permanecem.
- Rodapé da barra lateral: uma linha totalmente acionável, foto autorizada ou iniciais, nome da conta autenticada (truncamento visual com nome acessível integral) e SVG de três pontos. Navegação rola independentemente, mantendo o perfil no rodapé. Em mobile, perfil acessível ao abrir a barra lateral.
- Menu acima do acionador, separado por 4 px, com três ações nesta ordem: **Configurações**, **Ajuda e feedback**, **Sair**. Sem baixar aplicativo móvel. Clique/toque/teclado alternam abertura; hover apenas realça. Tab percorre ações, Escape fecha e retorna foco, clique ou mudança de foco para fora fecha. Ao abrir, foco na primeira ação habilitada. Não usar semântica ARIA de menu com atalhos de seta não implementados.
- Configurações e ajuda reutilizam os diálogos existentes; Configurações inicia em Geral, Contas permanece acessível pelas categorias. Ajuda e feedback é o rótulo da entrada já aprovada: abre a ajuda que existe, sem inventar envio de feedback ou serviço externo. Sair usa POST autenticado, token CSRF, guardas existentes de importação/ocupação e proteção de rascunho de `submitLogout`.
- Design próprio: temas/claro/escuro/sistema, tokens de cores, superfícies, raios, fonte de sistema e ícones SVG locais de 18 px e traço 2; alvo mínimo de 44 px para acionador e ações de perfil. Não copiar marcas, fontes, paletas ou código de terceiros. Sobre e Ajuda exibem a revisão real do marcador da aplicação em vez de r25/r33 fixos.
- Sem alterações em backend operacional, rotas, storage, pesquisas, ACL, sessões, dependências, editor Markdown, banco ou infraestrutura.

## Rastreabilidade e aceite

`SpaceProfileMenu.vue`, `App.vue`, `personal-space.css` e a meta de apresentação do marcador em `app.blade.php`. Testes de contrato e handlers extraídos, geometria em Chromium e ensaio da aplicação real em laboratório. O centro e a proporção devem ser medidos em ambos os temas nos limites de 48rem e 65rem, com largura pequena, janela curta e nome extenso. Conferir foco, clique externo, fallback da foto e bloqueio de logout durante importação. O menu não pode impedir acesso a armazenamento ou às demais ações existentes. Consulte o [relatório da entrega](../DESENVOLVIMENTO/ENTREGA_LOCAL_R37.md) para resultados reais e pendências.
