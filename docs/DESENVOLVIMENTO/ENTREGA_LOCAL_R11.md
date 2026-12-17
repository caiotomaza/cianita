# Entrega local r11 — lixeira, avisos e alinhamento

**Estado:** código alterado, revisão experimental não homologada. Origem: Cianita-Local-r10.zip, SHA-256 `f701a6d721daf733facd8c9c9a253e7b44f43d2f7b387ebf12c43e297a42f1fe`. Não usado GitHub, Codex, Git remoto ou máquina do mantenedor. Sem mudança de stack, lockfile ou schema.

## Implementação e decisões

- `resources/js/App.vue`, `features/vaults/transient-notice.ts`: ciclo de aviso de 15 segundos, X, descarte na navegação; progresso ativo independente. Estados críticos mantêm tratamento próprio.
- `SpaceController`, `routes/web.php`, `features/vaults/trash-list.ts`, App.vue: listagem plana ordenada por data, cursor de 100 por página, caminhos autorizados, menu de contexto e restauração com endpoints existentes. Mantidos campos antigos por página e rotas Blade como fallback técnico, sem links individuais na home.
- `TrashRetention`: modo manual de expurgo limitado à titularidade revalidada; confirmação e gate de configuração; preserva fila pós-commit, bloqueia/adia referências e pendências. Gate permanece desligado. Nenhum dado real apagado.
- App.vue: Mover para… dentro do cofre com prévia e confirmação; não há drag-and-drop nem movimento intercofres. Não movimentar com rascunho pendente. Mantém a organização anterior como fallback.
- `personal-space.css`: geometria por tokens; alinhamento do campo de pesquisa ao começo do conteúdo; X e seleção de itens de lixeira. Não altera layout editorial.

## Validação

- `npm test`: 83 testes aprovados, incluindo 3 novos testes de unidade para temporizador e projeção paginada.
- PHP lint: 202 arquivos sem erro; alterações posteriores no teste Feature também verificadas individualmente.
- `tsc --strict --noEmit --target ES2022` nos dois módulos TS novos: aprovado. Transpilação sintática do script setup de App.vue pelo TypeScript global: aprovada, sem análise de template nem build Vue.
- `python tests/probes/space_layout_r11.py`: Chromium, DOM sintético e CSS real; 16 combinações de tema/viewport, 64 asserções de alinhamento/overflow/posição do X aprovadas. Não é E2E.
- `npm ci --offline --no-audit --no-fund`: falhou, dependência vue-tsc ausente do cache. Build e typecheck Vue completo não executados. Composer/Docker indisponíveis; PHPUnit, PostgreSQL, Redis, migrations, smoke, integração de expurgo e backup/restore não executados. Testes Feature novos cobrem restauração/movimentação, titularidade, confirmação e cursor; aguardam execução.

## Limitações e operação

A mensagem antiga da captura corresponde à lógica pré-r10; não prova qual build o usuário está executando. A r11 usa como baseline r10 e não altera o importador. Permanecem limitações técnicas da r10 (ZIP, requisições, caminhos, leitores Office incompletos). A lixeira mostra unidades raiz e não replica filhos da mesma exclusão. A paginação não mantém snapshot entre requisições; atualizar após mutações. Não promete tamanho de Markdown não medido, nem eliminação de backup. O gate de limpeza física/manual continua bloqueado: não habilitar por conveniência. Mantenha os volumes anteriores, extraia o ZIP em outro diretório, execute `INICIAR.ps1`, use dados descartáveis. Critérios de aceite: importar e encerrar aviso; verificar expiração; excluir cofre/pasta/arquivo; abrir menu de contexto; restaurar no pai original; mover no cofre; confirmar isolamento e bloqueio de limpeza. Nenhum P0/P1 encerrado.

[Contrato de interação](../DESIGN/INTERACOES_R11.md).
