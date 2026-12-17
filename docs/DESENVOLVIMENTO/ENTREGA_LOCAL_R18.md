# Entrega local r18 — alinhamento da pesquisa

Baseline `Cianita-Local-r17.zip`, SHA-256 `71d2dd8d355a6bbd4534469a2de77f512ad7460d7247154e24588203889576f4`, conferido; ZIP original preservado. Execução `2026-12-14_09-34-34__validacao__r18`, 2026-12-14T09:34:34.045531-03:00. Laboratório Linux isolado, sem GitHub, Codex ou acesso ao host. Experimental, não homologada.

## Implementação

Em `resources/css/personal-space.css`, a busca passa do eixo do conteúdo interno para a borda externa do painel. Tokens locais compartilhados para largura lateral, margem do painel, inset interno e gap do cabeçalho; removida a duplicação de regras r11. Desktop: pesquisa flexível sem teto de 48rem, controles à direita alinhados ao painel. Mobile: largura da busca igual ao painel. `App.vue` só muda identificadores de versão em ajuda/Sobre. Sem alterações de lógica funcional, segurança, schema, lockfiles, licença ou dados.

## Validação

- `npm test`: 104 aprovados, 0 falhas.
- `python tests/probes/space_layout_r11.py`: 140 asserções em 20 combinações de 320–1920 CSS px, temas claro/escuro, incluindo fronteiras dos breakpoints. DOM sintético, CSS real, não E2E Vue.
- Build completo Vue/Vite, Laravel/PostgreSQL/Redis, Docker, auditoria e backup/restore não executados neste ambiente; gates anteriores mantidos.

Decisão de layout: manter ajuda/configurações/perfil na mesma linha do desktop; a pesquisa termina antes deles, e o conjunto termina na borda direita do painel. Em mobile, a pesquisa ocupa toda a largura. Não alterar inset do conteúdo. Reversão: pacote r17 e instância independente preservados.
