# Grupos, perfis e documento contínuo — r8

**Estado:** implementado no pacote local experimental. Ver [entrega e evidências](../DESENVOLVIMENTO/ENTREGA_LOCAL_R8.md). Complementa [r7](INTERACOES_R7.md), [Meu espaço e workspace](MEU_ESPACO_E_WORKSPACE.md) e [Design System](README.md). Referências visuais do mantenedor orientam composição, não fornecem ativos ou marcas para copiar.

## Diretório de grupos

Diálogo de largura ampla, criação recolhível, convites pendentes separados e grade responsiva de cartões. Nome, papel, proprietário, até cinco avatares de membros ativos e total real. Clique abre detalhes no mesmo diálogo, sem empilhar janelas. Pessoas com acesso, nome e papel, convite de conta existente, seleção de papel seguida de Aplicar, opções explícitas de remoção e transferência confirmada. Ações condicionadas às Policies/serviço, nunca apenas ao Vue. Papéis de grupo: proprietário (`owner`), gestor (`manager`), membro (`member`); não equivalem aos papéis dos cofres. Todos os usuários ativos podem criar e aceitar convite destinado a si. Convite pendente não é membership.

## Inspeção administrativa

A seção Todos os grupos da instância aparece apenas a administradores ativos. Rota separada `/groups/{id}/inspect` (JSON `/api/admin/groups/{id}`) retorna nome/estado e membros/papéis. Sem mutações, conteúdo de cofres, associação automática ou lista de convites privados. `admin-inspect` é gravado em `group_events`; consulta de diretório e de foto por administrador não membro registram IDs opacos em logs. A inspeção não aparece como participação ou no histórico comum do proprietário. Essa discrição de interface não significa operação sem auditoria: informar aos usuários que existe supervisão administrativa de metadados. Não estender a notas ou conteúdo. Leitura de cofre exige autorização efetiva separada.

## Foto de perfil

Configurações → Contas: arquivo PNG, JPEG ou WebP até 8 MiB no cliente, recorte quadrado centralizado e redução a 256 × 256 por canvas. PNG RGB/RGBA de 8 bits validado no servidor (512 KiB, CRC, dados comprimidos limitados, dimensões, filtros); chunks auxiliares descartados. Armazenamento privado `avatars/{id}.png` no volume de storage, publicação por rename e arquivo temporário com fsync, sem nomes do usuário no caminho. A mesma trava de governança serializa mutação e desativação da conta no PostgreSQL. Leitura própria ou de membro ativo de grupo visível ao solicitante/administrador; no-store, sem links públicos. Iniciais na ausência de foto. Foto de grupo própria não faz parte desta revisão.

## Folha contínua

O documento usa uma única string Markdown e linhas lógicas, não um novo formato de persistência. Títulos, marcadores e citações recebem tratamento visual leve; código cercado e frontmatter conservam aparência literal. Clique em linha para editar sua fonte, Enter/colagem para dividir, Alt+↑/↓ ou controles laterais para mover linha, Backspace/Delete para unir nas bordas, histórico local de operações. Sem caixas ou realce da área ativa. Origem integral preserva edição completa, seleção múltipla e alternativa para CRLF, acima de 200.000 caracteres ou 1.000 linhas; leitura e modo dividido existentes preservados. Não equivale a Live Preview completo: não renderiza inline Markdown rico, tabelas interativas, Mermaid ou equações dentro do editor contínuo. Nenhum dado é convertido em blocos persistentes. Mover linhas estruturais pode alterar a semântica Markdown, revisar antes de salvar. Autosave de cinco segundos somente quando alterado, gravações serializadas, histórico e HTTP 409 da r7 preservados.

## Aceite

Cards legíveis em grade, modal de membros sem duplicar navegação, controles de papel autorizados, upload PNG validado, ausência de acesso cruzado, nenhuma caixa por linha, colagem/movimento/desfazer e origem integral preservando fonte; autosave sem revisão redundante, preservação de digitação durante gravação e conflito. Ensaios de navegador com API e HTML sintéticos não substituem Laravel/Blade/PostgreSQL real. Não declarar homologação de produção ou conformidade de acessibilidade integral.
