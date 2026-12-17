# Entrega local r16 — abertura de notas sem flash de Markdown

Baseline `Cianita-Local-r15.zip`, SHA-256 `b33006541949ba83b87f6b4090a2af4c5cb187be4994eeef3e17243bb36902b8` (conferido contra arquivo de hash). Última entrega cumulativa disponível; adoção exata no host não comprovada. Original preservado. Execução `2026-12-14_09-25-44__validacao__r16` (2026-12-14T09:25:44.242244-03:00). Ambiente Linux isolado, sem GitHub/Codex, sem dados reais, sem deploy.

## Implementação

A causa era `openNote` selecionar `source` antes de esperar `loadPreview`, além de ignorar a prévia para conteúdo vazio ou acima de 65536 bytes. O novo estado `openingNote` precede o GET e oculta o corpo anterior durante a navegação; o modo de destino é definido antes de atribuir os dados. A prévia sempre é solicitada em leitura, sem fallback automático para origem. `previewLoading` e `previewFailed` distinguem espera e falha. Respostas obsoletas não publicam HTML. Importação individual respeita a preferência inicial; criação explícita de nota continua em edição. Leitor de documentos, ACL, rascunho, autosave, journal e schema preservados.

## Validação

- `npm test` (Node v22.16.0): 100 aprovados, 0 falhas; sete testes novos com transporte simulado e funções reais do SFC. Asserções sobre guardas do template, não execução do DOM.
- Comparação de arquivos com ZIP r15: alterações de código limitadas a App.vue, novo teste e documentação/evidências. Lockfiles e licença preservados.
- Vite/vue-tsc, Docker, Laravel/PostgreSQL/Redis, E2E e recuperação: não executados, runtime/dependências ausentes; nenhuma homologação.

Decisão: manter indicador de carregamento discreto, em vez de mostrar Markdown temporário. Limite de prévia de 64 KiB e latência permanecem; notas fora do orçamento não aparecem interpretadas e não caem em origem automaticamente. Reversão: manter pacote e instância r15; não apagar volumes nem regenerar APP_KEY. Experimental, não homologada.
