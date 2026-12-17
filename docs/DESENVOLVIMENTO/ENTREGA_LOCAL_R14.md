# Entrega local r14 — importação de pastas vazias e alinhamento de propriedades

Baseline `Cianita-Local-r13.zip`, SHA-256 `fc0ed77583423b73af28447affb3f4e1d7fec7f5fc90739c82088d29b6712115` (calculado sobre o artefato adotado na revisão anterior), mantida como origem desta iteração. Execução local em ambiente Linux isolado, sem deploy, sem GitHub, sem acesso à máquina do mantenedor. **Experimental, não homologada.**

## Objetivo da revisão

Corrigir duas divergências percebidas na comparação com o Obsidian:

1. preservar pastas vazias durante a importação de uma pasta local, para que a árvore do Cianita exiba a mesma estrutura do cofre original, incluindo casos como `Anotações` vazia;
2. explicitar o mapeamento visual das propriedades textuais (`tipo`, `classificacao`) para o ícone textual esperado, mantendo `fontes` como lista e datas/tags com ícones próprios.

## Alterações aplicadas

- `resources/js/App.vue`
  - adiciona seleção de pasta via `showDirectoryPicker()` quando o navegador suporta a API, com fallback para `webkitdirectory`;
  - percorre diretórios recursivamente, preserva subpastas vazias e ignora `.obsidian` sem apagar a estrutura útil;
  - separa o plano de importação (`folder-plan`) dos uploads multipart por arquivo, mantendo o fluxo de originais mistos.
- `app/Http/Controllers/LocalVaultImportController.php`
  - amplia a validação de `entries` para aceitar `kind=file|directory`;
  - passa diretórios vazios para o planejador, em vez de tratar toda entrada como arquivo.
- `resources/js/features/workspace/note-properties.ts`
  - documenta e fixa o mapeamento de ícones textuais para propriedades comuns (`tipo`, `classificacao`, `classificação`, `fontes`).
- Testes
  - `tests/Feature/LocalVaultHomeTest.php`: novo cenário cobrindo diretório vazio preservado no `folder-plan`;
  - `tests/frontend/document-reader.test.mjs`: regressão do importador por multipart e uso de `folder-plan`;
  - `tests/frontend/note-properties.test.mjs`: regressão dos ícones de propriedades.

## Validação executada

| Verificação | Resultado |
|---|---|
| `npm test` | 92 aprovados, 0 falhas |
| `php -l app/Http/Controllers/LocalVaultImportController.php` | código 0 |
| `php -l tests/Feature/LocalVaultHomeTest.php` | código 0 |
| `php artisan test --filter=LocalVaultHomeTest` | **não executado**: `vendor/autoload.php` ausente no artefato local |
| `npm run build` / `vue-tsc --noEmit` | **não executado**: `vue-tsc` não está instalado no artefato local |

## Riscos e observações

- Em navegadores sem `showDirectoryPicker()`, o fallback por `webkitdirectory` continua funcional, mas depende das limitações do navegador para capturar diretórios vazios. Em navegadores Chromium atuais, a nova rota cobre esse caso.
- Esta revisão não altera schema, migrations, ACL, storage lógico nem formato dos originais.
- Como o pacote local não inclui `vendor/` nem a toolchain completa de build, a validação integrada Laravel/Vite permanece pendente.

[Contrato r14](../DESIGN/IMPORTACAO_E_PROPRIEDADES_R14.md) · [Entrega anterior r13](ENTREGA_LOCAL_R13.md)
