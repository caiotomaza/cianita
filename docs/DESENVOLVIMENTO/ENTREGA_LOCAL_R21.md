# Entrega local r21 — fechar todas as abas de notas

Baseline cumulativa `Cianita-Local-r20.zip`, SHA-256 `4e54c12a3e86ffbfe2c5f57801b3fcb62cbbff9a6d8586d0fcd4668ed918ea0b`, original preservado; versão efetiva no host não confirmada. Execução `2026-12-14_09-54-22__validacao__r21`, UTC−03:00, ambiente Linux isolado. Sem GitHub, Codex ou deploy. **Experimental, não homologada.**

## Implementação e decisão

- `resources/js/App.vue`: ação coletiva única reutiliza `canDiscard` e `clearNote`; desabilitada durante gravação, abertura, prévia ou ausência de abas; preserva cofre/árvore/grafo; menu contextual próprio, foco e ação explícita por botão ou clique direito. Não envia requisição de mutação ou exclusão. Sem atalho novo para evitar conflitos do navegador.
- `resources/css/workspace.css`, `resources/css/interaction-r6.css`: separação da lista rolável e menu fixo à direita; preserva SVG de 18 px e alvos.
- `tests/frontend/close-all-tabs.test.mjs`, `tests/probes/tab_menu_r21.py`: regressões de estado e geometria. RF-08/RNF-09; sem mudança de prioridade.

## Validação

| Comando | Resultado |
| --- | --- |
| `npm test` | 116/116 aprovados, incluindo 7 novos |
| `python tests/probes/tab_menu_r21.py` | 120 cenários, 780 verificações aprovadas: 320–1920 px, temas claro/escuro, toque, 1/50 abas, normal/recolhido/grafo |
| `typescript.transpileModule` (script App.vue) | código 0; sintaxe, não typecheck Vue |
| `npm run build` | bloqueado, código 127: vue-tsc ausente; build e typecheck não executados |
| Laravel/PG/Redis/Docker, auditoria, backup/restore e E2E Vue/HTTP | não executados: ambiente sem runtime/dependências integrais; sem homologação |

## Limitações e reversão

Testes de funções com estado controlado e geometria HTML sintética, não execução da aplicação completa. A confirmação segue o comportamento existente de descarte de rascunho; não salva automaticamente nem implementa recuperação. Mapa mental é aba independente e permanece aberto. Sem migração adicional, sem alteração de backend, dependências ou licença. A migration r20 e o gate de backup/restore seguem pendentes; usar laboratório independente, sem substituir volumes. Reversão por ZIP r20 e sua instância preservada. Não habilitar expurgo físico.
