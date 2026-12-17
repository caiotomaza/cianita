# Guia do usuário — cofres e compartilhamentos atuais

## Configurações e ajuda na R38

Abra o menu do perfil no rodapé. Em **Conta**, altere a foto, troque a senha ou gere novos códigos. Guarde os seis códigos quando aparecerem. Use **Copiar tudo** ou **Baixar .txt** e proteja o arquivo. Se esquecer a senha, use um código e seu e-mail em **Esqueci minha senha**. A nova senha precisa ser diferente da anterior.

Em **Aparência**, Sistema acompanha o dispositivo. Claro e Escuro são escolhas manuais. A configuração vale para a conta neste navegador.

Administradores da instância também veem **Contas**, **Grupos** e **E-mail**. Ordene as contas pelos títulos das colunas, selecione uma linha para ver ações ou use Enter, dois cliques ou o lápis. Ao solicitar novos códigos ou a troca de senha, confirme o nome e o endereço de destino. A pessoa recebe a solicitação na própria sessão. A seção de grupos permite adicionar, retirar e mover participantes e transferir a administração. A função de administrador do grupo não dá acesso às telas administrativas globais.

Em **E-mail**, use uma senha de app do Google. Salve, envie o teste e confira a caixa de entrada. O aviso de troca de senha é opcional. A recuperação por código funciona mesmo sem Gmail. Em **Ajuda e feedback**, use as perguntas frequentes ou escolha o cliente de e-mail e a lista de issues do projeto. Nunca publique códigos ou dados de um cofre.

## Histórico de uso

**Meu espaço r37:** clique no nome/foto no rodapé da barra lateral para abrir Configurações, Ajuda e feedback ou Sair. A foto usa as preferências da conta; sem foto, aparecem as iniciais. Em janela estreita, abra primeiro a navegação pelo botão do cabeçalho. O armazenamento permanece na seção lateral Armazenamento. [Contrato](DESIGN/PERFIL_E_PESQUISA_R37.md).

**Login r36:** Relembrar fica marcado ao abrir o login e mantém a sessão por até 30 dias no mesmo navegador e origem. Em dispositivo compartilhado, desmarque e encerre pelo comando Sair. Os dois ícones inferiores abrem o site e o repositório oficiais; o cartão informa revisão e ambiente. [Contrato](DESIGN/LOGIN_R36.md).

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

## Busca textual — estado histórico anterior à cópia local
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

## Recursos da cópia local r1 — validação de runtime pendente

- Em um cofre com capacidade de compartilhamento, abra **Compartilhamentos**. Informe e-mail de conta existente ou grupo conhecido, escopo e papel; a origem permanece registrada. Revogar uma concessão não anula outras fontes independentes de acesso.
- **Markdown**, **Leitura** e **Dividido** mostram fonte e prévia sanitizada. A prévia usa orçamento de recursos e complexidade; na r23, clique em um trecho interpretado ou célula simples para editar no fluxo, sem caixa de formulário; sair do trecho atualiza a prévia. Origem, contínuo e dividido continuam disponíveis. O título e o conteúdo continuam editáveis conforme permissão. Ao receber conflito, consulte a versão atual e escolha manter seu texto ou usar a versão do servidor; revise antes de salvar. Rascunho não persiste fora da página.
- **Notas arquivadas** permite listar e restaurar notas autorizadas, sem excluir bytes. **Referências** resolve links e backlinks da versão salva em conjuntos integrais pequenos, ou informa indisponibilidade.
- **Pesquisar conteúdo** procura título e texto no cofre selecionado, com limites explicitados. **Importar nota .md** cria uma nova nota UTF-8 na pasta escolhida; **Baixar .md salvo** preserva o Markdown da versão persistida. **Exportar cofre Markdown (.zip)** gera pastas e notas ativas com manifesto, se você tiver capacidade de exportação do cofre inteiro. Colisões e nomes incompatíveis impedem exportação.
- As funcionalidades não substituem backup. PDF/DOCX/XLSX e importação ZIP completa seguem pendentes. Ver [relatório](DESENVOLVIMENTO/ENTREGA_LOCAL_2026-12-12.md).

## Interface da revisão local r2

A barra superior abre/recolhe Biblioteca e Notas. A biblioteca contém cofres pessoais, compartilhados e ações de organização; as notas têm filtro local e ferramentas de importação e busca recolhíveis. Use + para criar cofre/nota em diálogo próprio. Na nota, escolha Markdown, Leitura ou Dividido; Referências abre um painel com os resultados disponíveis da nota salva. A largura dos painéis e leitura pode ser ajustada; o tema fica nas preferências. O pacote usa a marca azul e paleta documentada, sem fontes externas. Ver [Design System](DESIGN/README.md).


## Interface atual do pacote local r4

Depois do login você encontra os cofres na tela inicial. Clique no nome para abrir; três pontos para compartilhar, baixar ZIP ou organizar. Criar ou importar pasta/ZIP cria um cofre privado novo. Retorne pelo ícone de casa ou nome do cofre. Na nota, alterne para Editar Markdown e use botão direito para formatar; menu da árvore é separado. A versão aparece no rodapé; o titular consulta o histórico pelo ícone de relógio. Carregar uma versão antiga como rascunho e salvar cria uma revisão nova, não apaga as anteriores. O [contrato r4](DESIGN/SELECAO_DE_COFRES_E_MENUS.md) detalha capacidades, limites, formatos e estados. As seções anteriores são históricas; não use o pacote como única cópia de dados.

## Interface vigente do pacote local r5

Após o login, Meu espaço é a home. Clique uma vez para selecionar, duas vezes/Enter/Abrir para trabalhar. Novo cria/importa cofre; menu lateral filtra próprios, compartilhados, recentes e com estrela; os botões de lista/grade mudam a visualização. Hover/foco/seleção mostra ações rápidas. Lixeira lista notas arquivadas autorizadas; restaurar conserva versões. Armazenamento mede bytes lógicos de Markdown próprio, pode ser parcial; não há cota efetiva. Configurações pesquisáveis e ajuda são diálogos. Conta mostra iniciais. O workspace conserva a interface r3 e recursos de histórico/importação r4; consulte o [contrato atual](DESIGN/MEU_ESPACO_E_WORKSPACE.md).

## Revisão local r7

As notas editáveis com alterações são verificadas para salvamento a cada 5 segundos; Salvar/Ctrl+S continuam disponíveis. Conflitos interrompem a automação. Recuperação do histórico exige confirmação manual. O mapa mental abre uma aba de cofre de largura integral e aceita arraste de nós. Administradores encontram gestão de usuários em Configurações → Contas. Veja [interações r7](DESIGN/INTERACOES_R7.md).

## Lixeira e avisos — r11

Abra Lixeira no menu lateral; a lista única exibe itens autorizados e local original. Clique com o botão direito, no botão de três pontos ou use Shift+F10 para Restaurar. Uma pasta/cofre excluído é apresentado como unidade, seus descendentes retornam junto quando pertencem à mesma exclusão. Arquivos excluídos separadamente continuam excluídos. Na árvore do cofre, Mover para… permite escolher pasta de destino dentro do mesmo cofre, com prévia. Não há arrastar e soltar nesta revisão. Avisos podem ser fechados com X e expiram em 15 s; o progresso em andamento fica separado. Esvaziar lixeira é uma operação irreversível e permanece desabilitada no laboratório até homologação de backup/restore.

## Leitura Markdown (r12)

Abra uma nota e selecione Leitura. Propriedades delimitadas aparecem antes do texto; datas válidas usam DD/MM/AAAA e listas são apresentadas em etiquetas. Edite propriedades no modo Origem, que conserva o Markdown. Callouts conhecidos, tabelas compactas e links internos detectados têm apresentação própria. A resolução de links continua sujeita às restrições do cofre; formato não suportado permanece acessível na fonte. [Contrato](DESIGN/LEITURA_MARKDOWN_R12.md).

## Revisão r13

Ao entrar em um cofre, as pastas aparecem recolhidas. Clique na seta para abrir uma pasta; o botão da barra alterna expansão/recolhimento geral. A atualização no mesmo cofre preserva a abertura explícita das pastas ainda acessíveis. O filtro mostra temporariamente os caminhos dos resultados. O mapa mental abre em aba própria; não bloqueia por total de notas. Use zoom, filtro e enquadramento; em mapas grandes os títulos começam ocultos e podem ser ativados. Se aparecer aviso de análise parcial, o grafo omitiu conexões cuja interpretação não pôde confirmar. Somente Markdown ativo com acesso integral ao cofre participa. [Contrato r13](DESIGN/NAVEGACAO_E_ICONOGRAFIA_R13.md).

### Referências na r15 (experimental)

Em leitura, `![[Imagens/Figura.png]]` exibe imagem local autorizada; `[[Manual.pdf]]` abre o arquivo somente leitura; `[[Nota#Título]]` navega ao título quando único e confirmado. Para arquivos ausentes, confira a pasta original/importação, sem apagar o cofre anterior. Use dados de teste. [Contrato](DESIGN/LEITURA_E_REFERENCIAS_R15.md).

### Abertura de notas r16

Leitura é o modo inicial padrão. Ao abrir uma nota, aguarde a indicação Carregando nota…; o texto bruto não é apresentado durante a interpretação. Se a prévia falhar, a nota permanece em Leitura com opção de tentar novamente. Origem e Dividido permanecem escolhas explícitas; a preferência de modo inicial da sessão continua disponível. A r22 remove o antigo teto fixo de 64 KiB da prévia; ainda há orçamento de recursos e limites de análise auxiliar. [Contrato](DESIGN/ABERTURA_DE_NOTAS_R16.md).

### Título do navegador r17

Em Meu espaço e nas demais páginas gerais, a aba mostra `Cianita`. Ao abrir um cofre, mostra somente o nome dele. Trocar de nota não muda o título; voltar ao Meu espaço restaura `Cianita`.

### Proteção de uma nota (r20 experimental)

Na barra de ações de uma nota própria, use o lápis cortado para impedir edição ou liberá-la. O cadeado protege o conteúdo com a senha atual da conta: confirme a ativação e, para remover, confirme novamente a senha. A remoção vale para todos que já têm acesso ao cofre/nota. Salve primeiro o rascunho. O título permanece visível, os arquivos anexados separadamente não são protegidos por essa ação e o arquivo Markdown não é criptografado. Exportação integral exige desbloquear as notas. Não usar dados importantes.

### Fechar todas as abas (r21 experimental)

Dentro do cofre, clique nos três pontos à direita da barra de abas ou clique com o botão direito na barra. Selecione Fechar todas as abas. As notas continuam armazenadas no cofre. O mapa mental permanece aberto caso já estivesse aberto. Se houver alterações não salvas, cancele para voltar ao editor e salvar ou confirme o descarte explicitamente.

## Edição interpretada e ZIP — r22

Clique no texto interpretado para editar seu trecho, ou numa célula de tabela simples para editar a célula. Na r23, saia do campo ou use Ctrl+Enter para atualizar a interpretação. O restante permanece interpretado; trechos complexos sem mapeamento seguro usam Origem. O botão SVG no canto de cada bloco de código copia apenas seu conteúdo; em leitura bloqueada, copiar é permitido mas editar não. Na barra do cofre, os cinco controles formam um único grupo alinhado à esquerda com a linha de ações inferior. ZIP é enviado sem base64, com validação e publicação por arquivo; em falha, consulte etapa/status e confira se houve criação parcial. Não importar novamente às cegas. [Contrato](DESIGN/EDICAO_E_IMPORTACAO_R22.md).

### Refinamento editorial r24

Blocos de código e prompts quebram linhas visualmente; Copiar preserva as quebras originais, e a rolagem vertical é a da nota. Em Configurações → Interface → Documento, use Compacta, Padrão (mais larga na r24) ou Ampla. O indicador azul de edição aparece na margem esquerda sem deslocar o texto.

## Leitura contextual (r25)

Clique com o botão direito sobre texto ou seleção no modo Leitura para acessar formatação, títulos, listas, inserções, links, busca e clipboard. Em seleções sem mapeamento seguro use Origem. Setas ao lado de títulos recolhem/expandem seções sem modificar o arquivo. A edição de código conserva a caixa inicial, e copiar preserva o conteúdo literal. Extração cria outra nota e substitui o trecho somente após confirmar a criação; salve a nota original. Notas protegidas não permitem escrita. [Contrato e limites](DESIGN/LEITURA_CONTEXTUAL_R25.md).

### Recolher e expandir títulos (r26)

No desktop com mouse, passe sobre o título ou a margem à esquerda para revelar a seta. Clique para recolher ou expandir. Com teclado, Tab revela o controle focado; Enter/Espaço alternam a seção. Em toque o controle permanece visível. A nota não é modificada pelo recolhimento.
