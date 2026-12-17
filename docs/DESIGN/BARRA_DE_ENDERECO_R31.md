# Barra de endereço de arquivos — r31

**Decisão do mantenedor (15/12/2026).** O breadcrumb da nota torna-se uma barra de endereço editável, inspirada na interação da barra de endereço do Explorador de Arquivos do Windows. Trata-se de navegação lógica dentro da Cianita, não acesso ao filesystem do host. Complementa o [workspace vigente](MEU_ESPACO_E_WORKSPACE.md) e o [design consolidado](PADROES_DESIGN_WEB_V03.md), sem substituir as três referências de produto nem copiar ativos.

## Contrato CX-NAV-31

- Em repouso, exibir os segmentos atuais (cofre / pastas / arquivo) no mesmo eixo. Clique, toque ou acionamento pelo teclado transforma a região em campo de texto com o caminho completo selecionado. Copiar, colar e editar com controles nativos; Enter confirma e Escape cancela antes da submissão. Perda de foco cancela a edição do endereço. Não confundir mudança de endereço com renomear, mover ou escrever arquivo.
- Navegar apenas para um arquivo inequívoco no cofre aberto, incluindo Markdown e documentos originais. Aceitar caminho relativo (compatível com Copiar caminho lógico) ou prefixado pelo nome atual do cofre; separadores `/` e `\\`. Markdown: extensão `.md` canônica; título sem extensão aceito apenas se resolver um único arquivo e não uma pasta. Original mantém extensão do nome armazenado. Comparação exata, sem busca por aproximação; não inferir ancestral oculto nem permitir caminhos de disco, URLs, segmentos `.`/`..` ou colisões. Não trocar de cofre automaticamente. Nomes históricos que não podem ser representados inequivocamente continuam acessíveis pela árvore.
- Enter consulta as projeções de notas e pastas autorizadas atuais, sem transmitir o texto digitado ao servidor. O ID inequívoco passa pelo fluxo de abertura já existente, que revalida ACL e bloqueios. Reutilizar aba aberta, respeitar rascunho e confirmação de descarte vigente. Não abrir pasta, escolher primeiro arquivo dela, criar destino ou tentar outro cofre. Um caminho válido para a nota já aberta não descarta alterações.
- Destino inválido/ambíguo/indisponível na projeção: manter o arquivo, abas e rascunho, permitir correção e exibir aviso não modal “Arquivo não encontrado ou indisponível.” sob a barra durante **5 segundos**, com X SVG e anúncio acessível. Novo aviso substitui o anterior; alteração do campo, Escape, navegação ou fechamento o dispensam. Não alterar prazo de 15 s de Meu espaço. Falhas reais de conexão, autorização, sessão ou bloqueio atual observado mantêm o tratamento de segurança existente; não ocultar problemas críticos em toast transitório.
- Preservar dimensões, temas e tokens; campo nativo com foco, alvos de toque existentes e sem alteração de modos ou conteúdo. O leitor de originais também recebe a barra, sem controles de edição Markdown.

## Aceites

| ID | Cenário | Esperado |
|---|---|---|
| NAV31-T01 | Caminho relativo/completo, raiz, Unicode, espaços, `/` e `\\`, Markdown e PDF | Resolver apenas ID exato e autorizado; abrir no fluxo existente |
| NAV31-T02 | Pasta, inexistente, outro cofre, duplicidade, prefixo ambíguo, traversal, URL | Não abrir destino; aviso 5 s, sem mutação do arquivo atual |
| NAV31-T03 | Rascunho, cancelar confirmação, nota atual, aba aberta, nota protegida | Manter contrato de descarte e ACL; sem sobrescrita ou exposição |
| NAV31-T04 | Renomeação/exclusão anterior à consulta, revogação ou proteção observada | Usar projeção atual; preservar tratamento crítico de segurança |
| NAV31-T05 | Teclado, toque, Escape, colagem, IME, dois avisos consecutivos, temas e 320 CSS px | Acesso nativo, foco e duração corretos, sem alteração de geometria indevida |

**Estado:** implementado experimentalmente; testes de função e transporte controlado aprovados, build SFC e navegador real pendentes. As duas consultas e a leitura do arquivo não compõem transação única: renomeação/movimentação simultânea entre elas pode alterar o caminho; ACL continua revalidada pelo servidor. A resolução transacional não foi adicionada nesta revisão. Não alegar homologação de acessibilidade, recuperação ou concorrência. Ver [entrega r31](../DESENVOLVIMENTO/ENTREGA_LOCAL_R31.md).
