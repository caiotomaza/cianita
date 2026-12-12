# Guia do usuário — cofres e compartilhamentos atuais

**Alpha — somente laboratório e dados sintéticos.** Ver [roadmap](ROADMAP.md) e [matriz de acesso](SEGURANCA/MATRIZ_DE_ACESSO.md). Não usar como única cópia de notas importantes.

## Navegação

- Meus cofres: cofres de sua propriedade. Crie um cofre pelo botão + e uma nota no cofre.
- Compartilhados comigo: cofres completos aos quais o servidor já reconhece vínculo direto. Editor pode editar; leitor somente lê. A interface não lista outros membros ou destinatários. Ainda não permite criar compartilhamento, convite, pasta ou link público.
- Atualizar acessos: consulta novamente o servidor, fecha a nota atual e recarrega a lista do cofre selecionado se continuar visível. Se não estiver mais disponível, não seleciona outro automaticamente. Se houver alterações não salvas, pede confirmação antes de atualizar.
- Ao receber 401/403/404, o contexto privado é fechado e a lista esvaziada; use Atualizar acessos ou entre novamente. Salve frequentemente. Rascunho sujo permanece oculto em memória, sem recuperação disponível; atualizar ou sair pela interface exige confirmação de descarte. Fechar/recarregar a aba ou perder o processo pode perdê-lo; o navegador pode exibir aviso de saída, sem garantia. Em sessão expirada com rascunho, Entrar novamente exige confirmação de descarte. Conflito 409, 503 e falha de rede não causam fechamento automático; preservar o rascunho.
- Não há atualização instantânea entre abas/sessões. Uma aba sem requisições pode mostrar dados que já recebeu. Downloads, cópias e capturas entregues não são recuperáveis pela revogação. O servidor continua responsável por cada autorização.

## Limitações

A gestão de membros, concessões herdadas, transferência, grupos, pastas, auditoria e revogação concorrente ainda não estão disponíveis. Não editar banco manualmente como fluxo de compartilhamento; A direção D02 foi decidida na [ADR 0013](DECISOES/0013-baseline-e-politica-alpha.md); [implementação granular](DECISOES/0006-acl-cofres-pastas.md) permanece pendente. A [issue #6](https://github.com/caiotomaza/cianita/issues/6) continua aberta.

## Temas e navegação de notas

Selecione Seguir sistema, Claro ou Escuro. A escolha é recuperada após novo login **na mesma origem e navegador**, separada por conta; limpar armazenamento local apaga a preferência. Se o navegador bloquear storage, funciona apenas nesta página. O login sem conta usa o esquema do sistema. Filtrar títulos atua somente sobre notas já listadas no cofre atual; não pesquisa conteúdo nem outros cofres. Abra notas em abas, retorne por seus títulos e feche com ×. Ao trocar de nota, o conteúdo é buscado novamente, com confirmação se o rascunho estiver sujo. Troca de cofre, atualização e perda de acesso limpam abas. Não há persistência das abas nem recuperação automática de rascunho. Use Tab para navegar e o link Ir para o conteúdo. A interface ainda não possui espaços, grupos, pastas ou busca global operacionais.

## Editor Markdown — estado atual

A prova de conceito da tarefa 10 não está habilitada na aplicação. O editor ativo ainda é texto simples; após 409/503 mantenha a aba e o rascunho enquanto o acesso estiver válido, não recarregue para tentar resolver. Não há comparação, recuperação após fechamento, lixeira visual, preview rico ou suporte operacional a imagens. Não use dados importantes em laboratório. Ver [editor e interoperabilidade](ARQUITETURA/EDITOR_E_INTEROPERABILIDADE.md).

## Acervo PDF — indisponível na aplicação
O leitor PDF da tarefa 14 permanece experimental e não está disponível na interface. Não enviar documentos reais nem tentar acessar storage diretamente. A proposta prevê navegação, zoom e texto quando disponível; PDF escaneado pode não conter texto, OCR fora do MVP. Ver [roadmap](ROADMAP.md).

## DOCX — indisponível na aplicação
O leitor de DOCX permanece experimental; futura leitura paginada por PDF derivado, sem edição, com fontes locais e layout aproximado. Não usar arquivos reais no laboratório nem prometer fidelidade absoluta. Arquivos incompatíveis não são convertidos; download depende de autorização/política ainda pendentes.

## XLSX — indisponível na aplicação
Leitor experimental de valores armazenados em abas visíveis, sem recálculo ou edição. Fórmula sem cache recebe indicação; datas seriais são rotuladas, não convertidas. Arquivos comuns com estilos ou recursos fora do subconjunto podem ser incompatíveis. Não usar arquivos reais no laboratório. Download do original depende de autorização/política pendentes.

## Busca textual — indisponível
A busca experimental não está disponível no aplicativo. A proposta limita resultados, trechos, contagem e sugestões aos objetos atualmente autorizados. Caminhos, grupos/pastas, documentos e indexação de acervo não estão implementados; sem prazo de homologação.

## Preferências de interface

No workspace, os controles de tema permitem seguir o sistema ou escolher claro/escuro. A preferência é isolada por conta neste navegador. A barra de navegação permite recolher os painéis; em largura estreita, a abertura de um recolhe o outro. Em desktop, ajuste a largura dos painéis por opções predefinidas; o editor permite ajustar a largura de leitura. A indicação de alterações não salvas não significa gravação: aguarde a confirmação do servidor. A fundação visual não altera permissões nem acrescenta jornadas ainda indisponíveis. Consulte o [Design System](DESIGN/README.md).

## Contas e espaço pessoal — tarefa 05

Na implementação candidata, a navegação mantém Meus cofres (espaço pessoal) e Compartilhados comigo (vínculos diretos). O administrador da instância acessa Administração da instância, fora do workspace: cria, lista, edita, desativa e reativa contas, sem acesso automático a notas privadas. Não há cadastro público. Desativação não apaga conteúdo; o titular deve transferir seus cofres primeiro. No próprio cofre, o titular pode abrir Transferir titularidade, confirmar a senha e indicar um editor ativo já vinculado; o acesso do antigo titular passa a depender das concessões existentes. A recuperação de senha é solicitada ao operador autorizado; após recuperação ou mudança de estado, sessões anteriores não retornam. A etapa ainda requer homologação; grupos, MFA e convites não são disponibilizados aqui.

## Grupos e convites — tarefa 06

Na implementação candidata, use **Grupos e convites** no workspace. Criar grupo cria espaço coletivo e titularidade juntos. Proprietário convida conta existente pelo e-mail; destinatário aceita/recusa na própria sessão, sem link público. Convites duram sete dias e não reabrem. Proprietário administra papéis, convites, arquivo e sucessão; gestor renomeia; membro pode sair. Transferência exige senha atual e membro ativo; titular anterior vira membro. Antes de desativar titular, transferir. Proprietário pode associar cofre próprio ainda não associado; mantém titularidade e grants diretos. Não há concessão por grupo/pasta nesta etapa. Arquivar não apaga dados. PR #53 em validação, não usar dados importantes.

## Pastas e organização — tarefa 07

No workspace, selecione cofre e abra Pastas e organização. A tela lista caminhos lógicos, notas ativas e suas pastas; o titular pode renomear cofre, criar pastas, revisar rename/move, confirmar, arquivar e restaurar. Para mover nota, escolha destino, revise e confirme. Raiz é destino válido. Nenhum arquivo ou link é reescrito; conflitos de versão exigem recarregar. Arquive/mova filhos ativos antes de arquivar a pasta; restaure pai antes de filho/nota. Nomes arquivados permanecem reservados. Editor/leitor direto pode consultar árvore ativa, mas não alterá-la; sem ACL granular ou movimento entre cofres. Não usar dados importantes nesta candidata.

## Compartilhamento por subárvore (08, candidata)

Pastas compartilhadas aparece como entrada genérica, sem identificar o cofre privado nem ancestrais. Nota informa leitura/edição efetiva; destino de criação lista somente raiz/pastas com capacidade. Atualizar acessos recarrega o escopo; negação encerra contexto e oculta rascunho conforme política atual. Concessões não são gerenciáveis pela UI até 09. Não mover conteúdo para alterar audiência: operação recusada; links não reescritos. Bytes já entregues não podem ser recolhidos.

## Consulta de compartilhamentos — incremento da tarefa 09

Na branch candidata, abra Pastas e organização e Consulte compartilhamentos do cofre ou da pasta quando houver capacidade share. O titular consulta origens diretas/herdadas do escopo, inclusive vínculo legado; o administrador delegado consulta somente concessões emitidas por ele e ainda administráveis. Sem expansão de membros de grupo, diretório de usuários ou audiência completa. A consulta não habilita emissão, alteração ou revogação via HTTP; a auditoria persistente e a validação de recuperação permanecem pendentes. Não usar como fluxo completo de gestão.
