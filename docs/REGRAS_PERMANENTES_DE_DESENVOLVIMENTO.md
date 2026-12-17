---
title: Cianita — Regras permanentes de desenvolvimento
id: CIANITA-RPD-001
version: '1.7'
updated: 2026-12-17
status: diretrizes obrigatórias; implementação sujeita a evidências
lang: pt-BR
---

# Cianita — Regras permanentes de desenvolvimento

> **Regra vigente desde a R41.** Siga o [fluxo local](../LEIA-ME-LOCAL.md) na pasta original e exclusivamente na stack `cianita`. Procedimentos anteriores de cópia, stacks paralelas e empacotamento são históricos. ZIP e hash externo somente sob solicitação explícita.

**Identificador:** CIANITA-RPD-001 · **Revisão:** 1.7 · **Data:** 17/12/2026 · **Origem:** decisões explícitas do mantenedor, contratos acumulados até a r26 e consolidação documental r27 e decisões de interação r33/r34/r35/r36/r37/r38.

## 1. Aplicação e precedência (RPD-01)

Este documento é de leitura obrigatória antes de qualquer tarefa no projeto, inclusive em um novo chat, com outro agente de IA, no VS Code ou em um ambiente de execução isolado. É autocontido para uso como fonte do Projeto do ChatGPT. No pacote de código, sua cópia canônica fica em `docs/REGRAS_PERMANENTES_DE_DESENVOLVIMENTO.md`, vinculada ao `AGENTS.md` da raiz. As regras especializadas de `docs/` continuam válidas.

- DEVE e NÃO DEVE são obrigações de produto/processo; PODE indica possibilidade condicionada ao contexto. Uma obrigação não é prova de implementação. Distinguir decisão aprovada, proposta, plano, código existente, teste efetivamente executado e homologação.
- Respeitar legislação aplicável, integridade e segurança, instruções vigentes e decisões explícitas mais recentes do mantenedor. Este contrato consolida essas decisões; pesquisa, regras históricas, preferências do agente e exemplos não podem revertê-las. Em conflito, registrar a origem, consequência e resolução; não executar instrução antiga incompatível. O usuário é a autoridade para mudanças de escopo, stack ou regras do produto.
- A baseline técnica é a árvore local atual, com versão e hash verificados. A r26 é a origem da consolidação r27; a r27 é documental, não uma alegação de que todas as obrigações abaixo já estejam implementadas. Uma versão entregue, mas não adotada, não substitui automaticamente a baseline operacional.
- Não eliminar funcionalidade, degradar interação aprovada, introduzir restrição arbitrária ou redesenhar área não solicitada durante outra correção. Tratar regressão como defeito, não como novo padrão. Consultar decisões anteriores e preservar contratos fora do escopo. Se houver impedimento de segurança, documentar e oferecer alternativa segura.

## 2. Identidade, escopo e referências de produto (RPD-02)

A Cianita é uma plataforma web livre, independente e auto-hospedada para notas Markdown, cofres e acervos privados, de uso pessoal ou de pequenos grupos em NAS/homelab. Não é SaaS, serviço multiempresa, suíte Office, nem extensão dependente de outra aplicação. Manter identidade própria, AGPL-3.0-only, autoria, avisos de terceiros e obrigações de disponibilização do código.

| Domínio | Referência obrigatória |
|---|---|
| Edição, visualização e organização de notas, Markdown, propriedades, referências, grafo, abas e workspace | Obsidian — referência principal e integral; buscar fidelidade de função e interação no escopo aprovado |
| Meu espaço, navegação, gestão de arquivos, pastas e cofres, busca do acervo, seleção, movimentação, compartilhamento e lixeira | Google Drive — referência integral |
| Proteção e recursos complementares de notas | Standard Notes — complemento; Obsidian prevalece no editor |
| Ergonomia, acessibilidade, fundamentação visual | Normas e guias aplicáveis; Material, Carbon, Fluent e heurísticas como apoio, não substitutos das três referências |

Não copiar código proprietário, marcas, ativos protegidos ou incorporar dependência obrigatória desses serviços. Fidelidade significa reproduzir as capacidades, a lógica e o fluxo de uso, com identidade própria e implementação independente. Adaptar atalhos desktop à web sem sequestrar comandos essenciais do navegador. Não adotar novos frameworks visuais, SaaS, microserviços, Kubernetes, plugins, IA ou mudanças de arquitetura apenas por conveniência.

## 3. Experiência de uso: intuitiva e plug and play (RPD-03)

O objetivo é que uma pessoa de qualquer faixa etária, experiência digital ou capacidade funcional consiga importar, localizar, abrir, editar, organizar, recuperar e exportar seus arquivos sem treinamento técnico obrigatório. Validar com perfis reais quando possível, sem alegar resultados inexistentes. Não tornar a interface infantilizada nem exigir conhecimento de Markdown, Docker ou caminhos internos para operações cotidianas.

- Preferir comportamentos conhecidos das referências, rótulos claros em PT-BR, feedback proporcional, poucos passos necessários, controles em posições previsíveis e valores padrão úteis. Não exigir confirmações repetitivas para tarefas triviais, configurações técnicas antes de usar ou intervenção manual para operações que podem ser automatizadas com segurança.
- Conservar escolhas aprovadas e rascunhos; não surpreender com mudança de modo, navegação, foco, rolagem ou seleção. Exibir ações indisponíveis de modo compreensível quando útil, sem simular capacidades. Explicar falhas com etapa, consequência, dados preservados e forma de recuperação. Não expor informações privadas ou stack traces.
- Nenhuma ação essencial deve depender apenas de hover, botão direito, arrastar, duplo clique ou atalho. Oferecer equivalentes de teclado e toque; não mudar a interface desktop para acomodar toque sem necessidade. Acessibilidade é parte do aceite, não etapa cosmética posterior.
- A inicialização de laboratório deve preferir um comando reproduzível para Windows PowerShell 5.1/Docker Desktop ou Linux Bash/Docker Compose, com detecção de pré-requisitos, versão/hash, geração inicial segura de credenciais, build, saúde, migrations e validação real. Preservar APP_KEY, dados e credenciais existentes. Atualização, instância nova e remoção de imagem antiga são operações distintas; nunca apagar volumes ou recursos de outros projetos. Não desabilitar firewall, SELinux ou proteções do host para contornar erros. Não expor credenciais em evidências.

### Configurações, recuperação e ajuda (r38)

Cumprir a [ADR 0020](DECISOES/0020-contas-grupos-recuperacao.md). A interface separa a própria conta da administração global. Permissões são conferidas no servidor. Só o titular define a nova senha e recebe os seis códigos. Exigir sucessor ativo ao retirar a administração de um grupo. Não conceder acesso a conteúdo pelo cargo da instância.

### Login e continuidade da sessão (r36)

- Exibir Relembrar marcado em novo login, com checkbox nativo visível, indicação de persistência e escolha preservada após erro. Desmarcar mantém o cookie de sessão temporário e prazo de inatividade configurado. Persistência por até 30 dias contados da autenticação, sem renovar o prazo absoluto, por meio da sessão revogável no servidor. Nunca armazenar senha/credencial em localStorage nem aceitar recaller. Preservar CSRF, epoch, logout, recuperação e ACL. Sessões legadas sem metadados de prazo precisam novo login.
- Dois links no rodapé inferior centralizado, SVGs com os tokens vigentes, foco e realce ao passar o mouse. Site oficial https://caiotomaza.github.io/projetos/cianita/ e repositório https://github.com/caiotomaza/cianita; destinos se abrem em nova aba apenas por ação do usuário. Não acessar repositório ou páginas remotamente em tarefas de desenvolvimento. Exibir revisão real e ambiente efetivo no cartão; o laboratório aparece como Desenvolvimento sem alterar APP_DEBUG. [Contrato](DESIGN/LOGIN_R36.md).

## 4. Editor Markdown: contrato obrigatório em todos os modos (RPD-04)

### 4.1. Os modos são apresentações da mesma nota, não documentos diferentes

| Modo da interface | Regra de apresentação e edição |
|---|---|
| Origem | Markdown bruto integral, editável; transformações inserem/removem sintaxe na fonte real |
| Contínuo | Edição no fluxo do Markdown, com representação parcial; mesmas ações de edição e manipulação |
| Leitura | Editor interpretado e editável, com interação de nível Live Preview do Obsidian; nunca impor modo bruto para uma operação que pode ser feita com segurança no interpretado |
| Dividido | Origem e interpretação da mesma fonte; edição sincronizada sem sobrescrever rascunho; o painel interpretado também deve oferecer as ações compatíveis, conforme o mapeamento seguro |

Todos os modos de nota Markdown autorizada DEVEM disponibilizar edição e o mesmo repertório funcional de manipulação. Leitura é o nome de uma apresentação, não uma permissão de somente leitura. A paridade de ações entre modos é um requisito permanente mesmo quando ainda faltar implementação em algum painel. As únicas restrições justificadas são autorização, bloqueios explícitos, conflito, processamento literal e situações em que não existe mapeamento seguro da fonte. Não confundir notas Markdown com leitores de arquivos binários.

A fonte de verdade é o Markdown original. Transformações incidem sobre a seleção/intervalo real, não sobre uma serialização de todo o HTML. Preservar Unicode, acentos, emoji do usuário, tabulações, espaços, frontmatter, links, anexos, estrutura e convenção de quebra de linha, inclusive CRLF quando existente. Respeitar cursor, seleção UTF-16, composição IME, histórico de desfazer/refazer e texto digitado durante salvamento. Nenhuma renderização, alteração de modo, quebra visual ou recolhimento modifica a fonte. Mudanças intencionais afetam apenas a região necessária e os marcadores correspondentes.

### 4.2. Menu contextual de edição: um contrato compartilhado

Ao clicar com o botão direito dentro de uma nota editável, sobre seleção, linha ou posição do cursor, deve aparecer o menu de edição completo da Cianita, com submenus e ícones SVG consistentes, inspirado no menu do Obsidian. Disponibilizar também por teclado (por exemplo Shift+F10 quando aplicável) e alternativa de toque. Não trocar esse menu por apenas “Copiar seleção”, “Editar Markdown” ou menu nativo reduzido. Não obrigar o usuário a mudar de modo para formatar texto. Manter a seleção durante a abertura do menu e validar a nota, versão, ACL e rascunho antes da ação. Menu de nota, árvore, abas e gerenciador são contextos distintos.

| Grupo | Ações exigidas no escopo Markdown |
|---|---|
| Links | Adicionar link interno, adicionar link externo |
| Seleção | Buscar pelo texto selecionado, extrair seleção atual para nova nota autorizada |
| Formatar | Negrito, itálico, riscado, realce, código inline, equação inline, comentário, limpar formatação |
| Parágrafo | Lista de marcadores, lista numerada, lista de tarefas, títulos H1–H6, texto normal, citação |
| Inserir | Nota de rodapé, tabela, destaque/callout, régua horizontal, bloco de código, equação em bloco |
| Área de transferência | Cortar, copiar, colar, colar como texto simples, selecionar tudo |

Manter submenus, navegação por teclado, fechamento com Escape, foco recuperado e posicionamento dentro do viewport. Seleção válida e ação aplicável devem produzir resultado real; não esconder falta de implementação. Se a seleção atravessa múltiplos nós, tratar o intervalo completo sem corromper a nota. Enquanto o mapeamento não for inequívoco, impedir a mutação específica, preservar o texto e oferecer alternativa explícita sem mudança automática de modo. Em código literal não aplicar negrito/título como se fosse corpo Markdown; editar conteúdo literal e permitir cópia. Reais restrições de clipboard do navegador devem ser tratadas com feedback e alternativas, não permissões amplas inseguras.

### 4.3. Transformações e interpretação coerentes

As ações devem usar o mesmo contrato semântico nos modos, com aplicação à fonte e atualização da interpretação. Exemplos ilustrativos, não substituem os testes do parser:

| Ação | Entrada selecionada/linha | Fonte resultante | Apresentação esperada |
|---|---|---|---|
| Negrito | `texto` | `**texto**` | texto em negrito |
| Itálico | `texto` | `_texto_` | texto em itálico |
| Riscado | `texto` | `~~texto~~` | texto riscado |
| Realce | `texto` | `==texto==` | texto realçado |
| Título 2 | linha `Seção` | `## Seção` | título H2 |
| Lista de tarefas | linha `Verificar` | `- [ ] Verificar` | item de tarefa |
| Citação | linha `Referência` | `> Referência` | citação |
| Link interno | `Nota` | `[[Nota]]` | link navegável autorizado |

Inserir delimitadores no início e no fim do intervalo quando a sintaxe exigir; títulos, listas e citações atuam no início das linhas e respeitam indentação e contexto. Aplicar e remover marcações sem duplicação indevida, sem modificar texto vizinho ou corromper marcações aninhadas. Tratar seleção vazia, múltiplas linhas, caracteres especiais, cercas de código e escaping adequado. Equações, comentários e notas de rodapé devem ter semântica compatível, não apenas inserir caracteres sem interpretação; a cobertura atual precisa ser demonstrada. Não introduzir variantes proprietárias para funcionalidades representáveis em Markdown/Obsidian. “Nova base”, cores adicionais de realce e colagem rica exigem tratamento específico e avaliação de escopo; não declarar implementadas pela mera presença de um menu.

### 4.4. Edição interpretada sem regressão visual

- Abrir notas existentes diretamente interpretadas, com carregamento discreto enquanto necessário. Não mostrar o texto bruto nem a nota anterior transitoriamente, inclusive com resposta lenta, erro ou troca rápida de aba. Origem é escolha explícita.
- Clicar/selecionar trecho no corpo, título, tabela simples ou código deve permitir editar no próprio fluxo quando autorizado. Sem lápis flutuante sobre parágrafos, caixas de formulário, bordas, botão “Concluir trecho” ou scroll interno no trecho. Não trocar o documento inteiro por textarea bruta. O trecho ativo pode revelar a sintaxe necessária como no Live Preview; demais trechos continuam interpretados. Concluir por saída de foco/ação de teclado prevista, respeitando IME e seleção.
- Indicador ativo de 2 px afastado 8 px do texto; altura acompanha o trecho, sem deslocar caracteres. Ao iniciar edição sem alterar conteúdo, manter largura, tipografia, espaçamento, proporções e posição de leitura. Alteração real pode aumentar a altura naturalmente.
- Blocos de código e prompts: fonte monoespaçada do sistema, quebra de linha apenas visual, sem rolagem horizontal ou vertical interna no fluxo editorial. Altura acompanha o conteúdo. Ícone Copiar no canto superior direito de cada bloco, inclusive em callouts; não adicionar ícone de edição/cópia sobre parágrafo comum. Copiar exatamente o conteúdo literal do bloco, sem cercas, quebras visuais adicionais ou execução automática. Editar código mantém estilo e geometria inicial; nunca interpretar comandos como ações.
- Títulos H1–H6 recolhem seções até o próximo título de nível igual/superior; hierarquia preservada, sem markup extra ou alteração de bytes. Seta SVG oculta em repouso com mouse preciso; visível sobre título, alvo da seta ou foco de teclado. Em toque/híbrido coarse permanece visível. Reservar o alvo sem deslocar texto; links para destino recolhido devem conseguir revelá-lo. Recolhimento não exclui texto, não interfere na cópia nem na edição.

### 4.5. Compatibilidade do conteúdo

Interpretar Markdown e extensões adotadas do Obsidian: propriedades YAML tipadas, tags, datas, listas, tabelas, tarefas, callouts, links, wikilinks com aliases/âncoras, imagens e anexos incorporados (`![[...]]`), referências relativas, seções e código. Exibir propriedades com ícones semânticos (texto: linhas horizontais; data: calendário; tags: etiqueta; lista: lista). Não transformar YAML em título, callout em citação bruta ou referência de imagem em texto literal quando destino autorizado existe. Preservar originais e resolver nomes/caminhos dentro do cofre; ambiguidades, ausência ou falta de acesso não autorizam adivinhar destinos. Embeds complexos, metadados e renderização integral de extensões devem ter aceites e testes específicos. Nunca executar HTML ativo, scripts, macros ou plugins do vault.

### 4.6. Gravação, extração e proteção individual

- Histórico de edições: revisões COMMITTED com autoria real, operação, versão-base e data registrada, consulta e comparação com versão atual salva; não ampliar audiência histórica. Trilha de auditoria avançada de ações é requisito de evolução, não substituída por preferências do navegador. [CX-WS-35](DESIGN/RETOMADA_WORKSPACE_R35.md).
- Autosave conforme contrato vigente (5 s, somente alteração elegível), salvamento manual, versões otimistas, journal e reconciliação. Não declarar “Salvo” antes da confirmação da versão efetivamente enviada. Falhas e HTTP 409 preservam o rascunho e oferecem resolução explícita. Trocar modo ou fechar abas não descarta alterações silenciosamente.
- Extrair seleção cria nota no mesmo cofre/pasta autorizados e confirma o conteúdo criado antes de substituir seleção por link. Falha de criação preserva a fonte; falha de substituição pode deixar a nova nota existente, informar sem apagar automaticamente. Não ampliar audiência nem fingir atomicidade entre duas notas.
- Impedir edição: estado independente, persistente e verificado no backend, disponível ao proprietário segundo contrato vigente. Quando ativo, nenhuma ação de escrita dos modos/menus deve contornar o bloqueio; leitura continua permitida se autorizada.
- Proteção por senha: usar a senha da conta do proprietário conforme ADR 0019, sem segunda senha armazenada. Bloquear acesso ao conteúdo e vias indiretas (preview, histórico, download, busca, referências, grafo, exportação) conforme autorização. O desbloqueio vigente remove a proteção globalmente; não afirmar liberação temporária por sessão ou criptografia do arquivo. Anexos independentes e metadados seguem seus próprios contratos. Não inventar capacidades nem reduzir ACL para tornar uma ação conveniente.

## 5. Gestão de arquivos e navegação (RPD-05)

- Fluxo Login → Meu espaço → workspace do cofre → Meu espaço. Meu espaço apresenta apenas cofres autorizados, lista/grade, seleção distinta da abertura, navegação pessoal, compartilhados, recentes, com estrela, lixeira e armazenamento. Gestão inspirada no Google Drive, não em uma tela inicial de notas ou cartões decorativos. Barra de pesquisa centralizada no eixo da largura externa do painel de gerenciamento, com 50% dessa largura no desktop e 100% até 48rem. O cabeçalho mantém marca, pesquisa e acionador da navegação estreita; perfil no rodapé lateral com avatar privado ou iniciais, nome e três pontos. Menu acima do perfil com Configurações, Ajuda e feedback (diálogo existente) e Sair (POST/CSRF e guardas existentes). Clique, teclado e toque; Escape e clique externo fecham. Remover contador de cofres e atalho redundante de armazenamento, sem remover a seção Armazenamento. [Contrato r37](DESIGN/PERFIL_E_PESQUISA_R37.md). Preferências por conta conforme contratos existentes.
- Título da aba do navegador: `Cianita` no Meu espaço e seções gerais; nome do cofre ativo no workspace, sem nome da nota e sem “Cofres e notas”. Voltar restaura `Cianita`.
- Explorador do cofre: hierarquia fiel, inclusive diretórios vazios; primeiro acesso começa recolhido. Não publicar árvore provisória antes de receber notas e pastas autorizadas. Ao retornar ao cofre, restaurar expansões manuais, abas de arquivos, nota ativa e posição de trabalho compatível com revisão salva. Separar por conta/cofre, revalidar ACL e não persistir conteúdo/rascunho. Preferência local nesta revisão, sem promessa de sincronização. [CX-WS-35](DESIGN/RETOMADA_WORKSPACE_R35.md). Não eliminar pastas vazias por conveniência. Não confundir pasta com cofre; autorização e caminho lógico são respeitados.
- Barra superior do explorador: voltar ao Meu espaço, arquivos, pesquisa, mapa mental e ocultar/exibir barra, lado a lado e alinhados à esquerda com a segunda linha de ferramentas (r23 prevalece sobre centralizações anteriores); 8 px de margem inicial e 2 px entre controles no contrato atual. Preservar acesso em painel recolhido e toque.
- Abas internas para notas/documentos; menu de três pontos no lado direito da barra e clique direito com “Fechar todas as abas”. Manter cofre e mapa mental; não fechar dados nem excluir arquivos. Confirmar descarte quando necessário; cancelar mantém abas e rascunho. Histórico e caminhos devem ser autorizados.
- Mapa mental por cofre: sem tetos artificiais de 64 notas ou 512 arestas; processar conforme capacidade, com layout adaptativo, leitura em lotes e relações reais. Não revelar topologia privada nem produzir grafo enganoso quando escopo não permite; informar lacunas. Não prometer capacidade infinita ou desempenho não medido.
- Notificações transitórias de Meu espaço: topo centralizado na janela, fundo claro da paleta vigente, até 15 s, X manual; o aviso comum é descartado ao trocar de seção. Aviso de falha de importação permanece pelo seu temporizador e detalhes consultáveis na fila. Nova mensagem reinicia temporizador. Após exclusão confirmada de cofre, oferecer Desfazer com restauração real autorizada. Ver [DS-IMPORT-33](DESIGN/IMPORTACAO_E_FEEDBACK_R33.md). Separar progresso de avisos. Erro crítico, conflito, falha de recuperação ou sessão expirada que exija ação permanece disponível até resolução; acessibilidade e integridade prevalecem sobre desaparecimento automático.

## 6. Importação, exportação e leitores (RPD-06)

Importar pasta ou ZIP de vault deve ser simples, sem cotas arbitrárias de quantidade, tamanho total ou formatos úteis. A capacidade real do servidor (disco, RAM, CPU, rede e configuração segura) determina o processamento. Não reintroduzir tetos de produto como 256 itens/4 MiB por pasta, 1 MiB por nota ou 64 KiB por prévia. Isso não significa desativar validação, rate limit, orçamento de requisição, limites do filesystem ou defesa contra exaustão de recursos. Abrir seletor diretamente sem perguntas redundantes da aplicação; preservar permissões nativas do navegador. Aceitar múltiplos ZIPs e pastas/ZIPs por arraste, indicar destino, fila não modal com progresso mensurado, minimizar 5 s após sucesso e fechar 15 s depois; falhas em aviso de 15 s e detalhe na fila. Durante envio de pasta, exibir somente `Enviando N%` acumulado por arquivos processados, sem caminho/nome corrente nem variação de geometria por arquivo. Manter histórico de lotes sucessivos enquanto o painel existir; reiniciar temporizadores ao iniciar novo lote, não reexecutar linhas anteriores, preservar falhas até fechamento manual e não persistir histórico no navegador. ZIP usa bytes mensurados e validação indeterminada. [Refinamento r34](DESIGN/IMPORTACAO_E_FEEDBACK_R33.md#refinamento-r34). Transporte não bloqueia ações independentes; restringir somente abertura de cofres durante o lote nesta revisão, saída de conta e operações conflitantes. Cancelamento nunca apaga itens confirmados. [DS-IMPORT-33](DESIGN/IMPORTACAO_E_FEEDBACK_R33.md). Evoluir para streaming, lotes, transferências retomáveis e cancelamento quando necessário; limites técnicos residuais devem ser justificados, configuráveis quando apropriado e identificados como pendência, não como promessa de importação infinita.

- Preservar árvore completa, pastas vazias, nomes, bytes originais e referências internas. Preferir enumeração real de diretórios quando disponível; se o navegador não fornece pastas vazias, explicar e oferecer alternativa ZIP que preserve a estrutura. Não importar/executar configurações `.obsidian` como funcionalidades ativas. Informar itens ignorados conforme contrato. Sem sobrescrita silenciosa.
- Aceitar conteúdo misto: Markdown editável; PDF, Word, Excel, PowerPoint, imagens, texto e demais arquivos úteis armazenados como originais privados. Documentos Office e outros não Markdown ficam somente leitura, com visualização fiel como objetivo para formatos previstos. Não oferecer edição Office, executar macros/fórmulas ou afirmar fidelidade quando só houver prévia parcial. Quando não há visualização segura, manter download autorizado do original. SVG de usuário não é ícone confiável da UI e não deve ser executado.
- Validar nomes, caminhos, colisões, tamanho, CRC/SHA-256, formatos e espaço disponível. Staging privado, multipart/streaming, proteção contra traversal, ZIP bombs, symlinks e upload hostil. Não carregar todo o vault em RAM sem necessidade. Informar progresso real, resultado parcial e itens recusados; não repetir automaticamente importação incerta nem apagar cofre parcial sem decisão autorizada.
- Exportação preserva estrutura, bytes e anexos autorizados, com manifesto e integridade verificável. Testar roundtrip e autorização em cada fase. Exportação de cofre e ZIP do código não são backup integral da instância.

## 7. Exclusão e lixeira (RPD-07)

Ação sobre cofre, pasta ou arquivo chama-se **Excluir**, com ícone SVG de cesta de lixo; envia à lixeira, não apaga de imediato. Uma lixeira unificada, seguindo Google Drive/Windows, sem seletor ou listas individuais por cofre, com nome, proprietário autorizado, data de envio, tamanho quando disponível, local original e menu contextual Restaurar. Restaurar para o local original, preservar conteúdo, permissões e hierarquia; colisão ou pai indisponível exige tratamento explícito, sem sobrescrita. Movimentar por “Mover para…” e arrastar/soltar quando implementado, com alternativa acessível e revalidação de escopo/permissões.

Retenção de 30 dias, expurgo definitivo após prazo e ação **Esvaziar lixeira** com confirmação explícita são requisitos de produto. Não confundir com arquivamento nem afirmar que exclusão torna cópias/backup externos irrecuperáveis. Na baseline, expurgo físico permanece bloqueado até backup/restore do esquema e autorização de manutenção comprovados; interface deve comunicar o bloqueio e não simular sucesso. Não remover órfãos automaticamente, excluir volumes ou habilitar limpeza destrutiva para aparentar paridade. Aplicar ACL a listagem, restauração, movimentação e expurgo; não restaurar itens excluídos separadamente por engano.

## 8. Design System, responsividade e acessibilidade (RPD-08)

Aplicar o guia CIANITA-DS-002 v0.3, `docs/DESIGN/PADROES_DE_INTERFACE.md` e tokens reais. Não substituir os valores vigentes por propostas antigas sem decisão autorizada e teste. Os números são decisões do produto, não exigências universais de normas.

| Elemento | Contrato vigente |
|---|---|
| Ícones funcionais de todas as telas | SVG local, 18 × 18 CSS px nominais, viewBox 0 0 24 24, proporção 1:1, traço 2, terminações arredondadas, currentColor, sem distorções ou icon font |
| Área clicável | Independente do tamanho do SVG; respeitar WCAG, foco e alvos confortáveis; 44 px como objetivo de toque, salvo exceção justificada |
| Espaçamentos | Grid base 4 px; ajuste óptico 2 px quando justificado, tokens compartilhados |
| Formas | Controles retangulares 4–8 px, diálogos 12 px, sem cápsulas indiscriminadas |
| Tipografia | system-ui; ui-monospace e fallbacks locais para código; texto editorial 16 px, respeitando zoom/preferências |
| Coluna de leitura | 60ch compacta, 81ch padrão, 88ch ampla; centralizada, fluida; título, propriedades e corpo no mesmo eixo |
| Temas | Claro, escuro e sistema; paleta e tokens atuais, estados de foco/contraste |
| Rolagem | Workspace limitado ao viewport; scroll independente do explorador e da nota, cabeçalhos e status fixos; sem região vazia ou scroll geral indevido |

Ícones da aplicação não são emojis tipográficos nem imagens raster de baixa qualidade. Originais do usuário, fotografias, anexos, avatar, marca e emojis em notas não são obrigados a seguir o tamanho de ícone funcional nem ser convertidos para SVG. Não deformar gráficos, tabelas ou documentos para impor quebra textual. Acessibilidade: meta WCAG 2.2 A+AA e ABNT NBR 17225 aplicável, com semântica, contraste, teclado, foco, zoom, reflow, toque, leitores de tela e redução de movimento. Testar temas e estados. Não confundir dimensões do design com prescrição normativa, nem alegar certificação. Não adicionar telemetria ou assets remotos obrigatórios. Famílias tipográficas distribuídas devem ser públicas, gratuitas e sob licença livre compatível, hospedadas localmente, sem substituir fontes do sistema por conveniência. Medir desempenho e legibilidade antes de adotar fonte nova. Diálogos retangulares com cantos suaves, títulos, X SVG e ações claras; avisos claros e fila conforme DS-IMPORT-33. Conservar legibilidade, consistência e uso eficiente da tela de 320 CSS px a monitores grandes, testando também zoom e densidade de pixels; matriz por risco, não promessa de todos os dispositivos históricos.

## 9. Engenharia, arquitetura e execução local (RPD-09)

Ordem de prioridade obrigatória: **integridade dos dados > segurança > recuperabilidade > confiabilidade > manutenibilidade > usabilidade > desempenho**. Buscar a solução mais simples que cumpra os aceites; avaliar causa raiz, riscos, consequências, alternativas e regressões antes de alterar. Aplicar KISS, SOLID, DRY, YAGNI, coesão, baixo acoplamento, tratamento explícito de falhas, contratos tipados e revisão do diff. Não fazer crítica artificial, não concordar automaticamente e não implementar um atalho inseguro para agradar.

- Preservar o monólito modular Laravel, Vue 3/TypeScript/Vite, PostgreSQL para metadados, armazenamento privado de conteúdo, Redis, Docker Compose e FrankenPHP; consultar versões reais no Dockerfile, Compose, manifests e lockfiles. Android nativo Kotlin é direção planejada, não funcionalidade entregue. Alterar stack, arquitetura ou escopo somente mediante autorização justificada e ADR. Evitar duplicação de fontes de verdade e abstrações prematuras.
- Backend: FormRequests quando adequados, Policies por recurso/escopo, controllers enxutos, services/actions coesos, transações PostgreSQL para estado relacional, erros explícitos. Frontend: componentes reutilizáveis, TypeScript, tokens semânticos, HTML nativo e comportamento compartilhado; não duplicar menus/regras por modo a ponto de gerar divergência. Dependências novas exigem justificativa, licença, análise de manutenção/segurança e lockfiles; não atualizar por mera novidade.
- Desenvolvimento local via VS Code e ZIPs versionados. Proibido consultar ou usar GitHub, conector, API, gh, Actions, Codex, repositório remoto ou integração que consuma a cota do mantenedor, inclusive leitura. Só ele pode revogar essa regra. Git local é opcional, sem remoto. Referências a branches/PRs em fontes antigas são histórico, não instrução operacional. Pesquisa pública oficial permitida sem transmitir código privado ou segredos.
- Ambiente de execução isolado autorizado. Não presumir acesso ao computador do usuário nem implantar automaticamente. Segregar desenvolvimento, homologação e produção. Manter imagens confiáveis, builds por lockfiles, healthchecks, redes privadas, volumes persistentes e scripts reproduzíveis. Entrega contínua não autoriza deploy. Alterações destrutivas, migrações destrutivas e deploy exigem autorização e recuperação comprovável.
- Documentação e comunicação técnica em PT-BR natural; preservar identificadores, rotas, contratos HTTP, nomes de arquivos e comandos. Descrições semânticas (`feat`, `fix`, `docs`, `test`, `ci`, etc.). Consultar normas de engenharia e segurança aplicáveis nas versões pertinentes: ABNT, ISO/IEC/IEEE 12207, 29148, 25010, 29119, OWASP ASVS/MASVS, NIST SSDF, LGPD, WCAG, PHP-FIG/PSR e documentação oficial Laravel/Vue/Kotlin/Android. Distinguir norma, legislação, boa prática e decisão; não alegar certificação ou auditoria integral sem prova.

## 10. Integridade, segurança e recuperação (RPD-10)

- Negar por padrão e aplicar menor privilégio por objeto/escopo. Administração da instância não equivale a autorização de conteúdo. Isolar usuários/cofres, sessões, CSRF, rate limit, revogação e auditoria. Revalidar acesso em leitura, gravação, busca, cache, jobs, previews, grafo, anexos, histórico, exportação e restauração. Não confiar em esconder botões como autorização. Não expor banco, Redis, APP_KEY, caminhos físicos ou dados privados. HTTPS fora do loopback conforme contrato de infraestrutura. Não relaxar CSP para contornar defeitos de UI.
- Prevenir IDOR, XSS, injeções, SSRF, path traversal, ZIP bombs e uploads hostis. Não executar scripts, macros, fórmulas ou conteúdo ativo de documentos; assets confiáveis locais, Markdown sanitizado, esquemas de URL permitidos, armazenamento privado. Não carregar conteúdo remoto arbitrário nem enviar dados de vaults privados para pesquisa externa. Minimizar logs e dados de teste; exemplos e fixtures distribuídos exclusivamente sintéticos. Não usar notas pessoais/corporativas em screenshots, relatórios públicos ou ZIP do software.
- Preservar journal, objetos imutáveis, hashes, revisões, concorrência otimista e reconciliação conforme ADRs. PostgreSQL e filesystem não compartilham transação atômica; tratar interrupções e estados incertos, sem perda silenciosa, gravações duplicadas ou eliminação automática de órfãos. Proteger rascunhos, tratar HTTP 409 e nunca mascarar falha de publicação. Não desativar bloqueios para tornar uma operação aparentemente funcional.
- Backup integral inclui banco, conteúdo e configurações no mesmo ponto lógico, manifesto e verificação de integridade; provar restauração em ambiente limpo com PostgreSQL e arquivos reais. Exportar cofre ou ZIP de código não substitui backup. Preservar originais, volumes, APP_KEY e credenciais; não apagar dados nem regenerar chaves de instalação existente. Não ativar expurgo físico com recuperação não homologada. Medir RPO/RTO antes de declarar metas atingidas.

## 11. Fluxo obrigatório por tarefa (RPD-11)

Executar **ANALISAR → PLANEJAR → IMPLEMENTAR → TESTAR → VALIDAR**, iterando até cumprir aceites verificáveis ou encontrar bloqueador real. Depois registrar e conferir na pasta original. Uma solicitação de análise/plano deve ser documentada sem mudar código/configuração operacional. Não transformar toda conversa em implementação não autorizada. Em pedido de execução, não parar no planejamento se for possível implementar.

1. **Analisar:** antes de cada prompt revisar fontes do projeto, requisitos, normas/skills, pesquisas das três referências, regras, padrões e atualizações. Verificar versão, manifesto e alterações locais na própria pasta. Ler `AGENTS.md` da raiz e dos diretórios aplicáveis, `docs/AGENTS.md` se houver, `README.md`, índice de `docs/`, requisitos, ADRs, roadmap, handbook, runbook, changelog, configs, dependências, código e testes pertinentes. Conferir conflitos; se fonte/ZIP estiver ausente, informar, não fingir leitura. Não misturar arquivos de revisões diferentes.
2. **Planejar:** determinar causa raiz, escopo, critérios de aceite, regressões a preservar, alternativas, impactos de autorização e dados, testes negativos, rollback e recuperação. Pesquisar a fundo em fontes oficiais quando a dúvida exigir. Não pedir confirmação ordinária para execução autorizada; só parar para autorização realmente necessária ou risco não mitigável.
3. **Implementar:** mudança mínima e revisável, preservando comportamento fora do escopo; não retirar ações existentes para simplificar implementação. Alterações novas devem atualizar os testes e contratos pertinentes na mesma entrega. Se o pedido for exclusivamente documental, modificar documentação e metadados de entrega, não código operacional.
4. **Testar:** executar verificações reais conforme impacto; se falhar, diagnosticar e corrigir causa, repetir. Não enfraquecer testes, esconder falhas, inventar dados ou ajustar tolerâncias para forçar aprovação.
5. **Validar:** comparar aceites e baseline, revisar diff, confirmar segurança, integridade, experiência e recuperação. Distinguir teste unitário, componente, fixture sintética, E2E real, build e homologação. Se bloqueado, entregar o possível com justificativa, impacto, comandos reproduzíveis e status não homologado. Não prometer trabalho futuro assíncrono.

## 12. Testes, gates e critérios antirregressão (RPD-12)

CI/CD local com scripts reproduzíveis e tarefas VS Code quando pertinentes. Testar lockfiles, lint, análise estática, auditoria de dependências e segredos, unitários, feature, integração, regressão, segurança, E2E, build, Compose, migrations e smoke test conforme impacto. Usar PostgreSQL, Redis e filesystem reais nos testes de persistência/concorrência/recuperação; SQLite não substitui esses testes. Containers saudáveis ou HTTP 200 isolado não comprovam autorização, gravação ou restauração. P0/P1 em aberto ou evidência crítica ausente impedem homologação. Alpha não é a única cópia de informação importante.

### 12.1. Matriz de aceite permanente de UI e editor

| ID | Cenário obrigatório quando afetado | Resultado esperado |
|---|---|---|
| RPD-T01 | Origem, Contínuo, Leitura e Dividido: mesma seleção e ação de formatação | Mesmo efeito semântico na fonte, menu completo e permanência no modo; texto vizinho e seleção preservados |
| RPD-T02 | Seleção Unicode, multilinha, marcações aninhadas, CRLF, IME, desfazer/refazer | Nenhuma alteração indevida de bytes ou perda de conteúdo; resultado interpretado correto |
| RPD-T03 | Seleção ambígua, código literal, nota com edição bloqueada, senha, leitor, revogação | Nenhuma escrita indevida; feedback e alternativa segura sem forçar mudança de modo |
| RPD-T04 | Abrir nota, erro, rede lenta, alternar abas rapidamente | Nenhum flash de fonte ou conteúdo anterior; carregamento e resultado coerentes |
| RPD-T05 | Editar parágrafo, título, célula e código sem alterar texto | Geometria, tipografia e cursor estáveis; sem lápis, botão Concluir ou caixas de formulário; indicador 2 px a 8 px |
| RPD-T06 | Código longo com tabs, Unicode e linha sem espaços; copiar durante leitura/edição | Quebra apenas visual, sem scroll interno; clipboard literal, sem execução |
| RPD-T07 | Títulos aninhados H1–H6; hover, foco, toque, navegação por âncora | Ocultar/exibir seção correta, controle discreto, sem reflow ou mudança de fonte |
| RPD-T08 | YAML, callout, wiki, anexos/imagens, referência ambígua/privada | Renderização compatível e autorização efetiva; sem destino adivinhado, sem XSS |
| RPD-T09 | Importação ZIP/pasta com vazio, anexos variados, nota grande, falha de capacidade | Preservação estrutural e byte a byte, falhas discriminadas, nenhuma sobrescrita; roundtrip verificável |
| RPD-T10 | Excluir, restaurar, mover, esvaziar, expiração | Lixeira única, local original preservado, sem expurgo indevido; recuperação comprovada antes do gate |
| RPD-T11 | Navegação, título da aba, busca, fechar todas, notificações | Fluxo aprovado, aviso no topo por 15 s, desfazer de cofre confirmado, rascunho protegido; fila com minimização 5 s e fechamento 15 s depois, sem bloquear ações independentes |
| RPD-T12 | Telas estreitas/amplas, zoom, DPR, claro/escuro/sistema, teclado e toque | Eixos e rolagens corretos; SVG uniforme; foco, contraste, acessibilidade e nenhuma região externa vazia |
| RPD-T13 | Mapa com mais de 64 notas e relações, volume maior, ACL parcial | Sem teto artificial ou vazamento; topologia real, recursos e falhas medidos |
| RPD-T14 | Salvar concorrente, falha de rede/arquivo, reinício, restauração | Rascunho preservado, versão confirmada, recuperação comprovável e nenhum falso sucesso |
| RPD-T15 | Instalação nova, reinício, troca de versão de laboratório, rollback | Execução reproduzível, projeto correto, volumes/credenciais preservados, validação efetiva |

Executar os casos aplicáveis com dados sintéticos, registrar o ambiente e distinguir contagem de testes de contagem de asserções. Reaproveitar testes dos modos anteriores; adicionar regressão para toda correção relevante. Um teste de transformação Markdown isolado não comprova menu funcional nos quatro modos; um screenshot não comprova edição nem acessibilidade; uma geometria em HTML sintético não comprova o build completo. Testes manuais com participantes e assistivas devem ser honestamente identificados como executados ou pendentes. Cobertura de todo o escopo continua obrigação, não promessa de paridade já concluída.

## 13. Documentação, continuidade e entrega (RPD-13)

`docs/` é fonte canônica cumulativa e permanente, estruturada como vault Obsidian. Não deixar decisões apenas nos chats. Registrar tudo relevante: existente, solicitado, discutido, decidido, planejado, implementado, alterado, corrigido, descartado ou pendente; requisitos, justificativas, riscos, limitações, testes e aceites. Novas regras aprovadas entram neste documento, em `AGENTS.md` e nos contratos específicos afetados, com índices/links e histórico preservados. Manter as instruções na árvore local, sem cópias externas.

- Sincronizar código, testes, CHANGELOG.md, AGENTS.md e docs afetados; não alterar arquivos sem motivo. Registrar execuções em `.artifacts/{logs,relatorios,evidencias,backups}` conforme necessidade, ID comum `YYYY-MM-DD_HH-MM-SS__acao__alvo` para `.log`, `.relatorio.md`, `.evidencias.json`, fuso America/Fortaleza, versão, hash baseline, ambiente, comandos, códigos de saída e resultado. Não incluir dados privados nem backups reais no pacote distribuído. Estados de teste: aprovado, falhou, não executado ou não aplicável (justificar).
- Entregar na pasta original e registrar a validação. Distribuir somente sob solicitação explícita.
- Entregar arquivos, resumo objetivo, requisitos, decisões, testes/resultados reais, riscos e bloqueadores. Parcial/experimental não significa homologado. Não anunciar execução, métricas, recuperação ou sucesso que não foi observado. Não delegar o que pode ser executado no ambiente autorizado; quando impedido, entregar alternativas/comandos seguros.

## 14. Rastreabilidade, estado e próximos gates (RPD-14)

Fontes internas a consultar na pasta atual (caminhos relativos à raiz):

| Assunto | Fonte canônica |
|---|---|
| Precedência e processo | `AGENTS.md`, `docs/HANDBOOK.md`, `docs/DESENVOLVIMENTO/CONTEXTO_E_CONTINUIDADE.md` |
| Requisitos, escopo, riscos | `docs/ESCOPO_E_REQUISITOS.md`, `docs/REGRAS_DO_PRODUTO.md`, `docs/ROADMAP.md`, `docs/REGISTRO_DE_RISCOS.md` |
| Design e fundamentos | `docs/DESIGN/PADROES_DESIGN_WEB_V03.md`, `docs/DESIGN/PADROES_DE_INTERFACE.md`, `docs/DESIGN/README.md`, `resources/css/tokens.css` |
| Editor e referência Obsidian | `docs/DESIGN/LEITURA_MARKDOWN_R12.md`, `LEITURA_E_REFERENCIAS_R15.md`, `ABERTURA_DE_NOTAS_R16.md`, `EDICAO_E_IMPORTACAO_R22.md`, `LEITURA_INLINE_R23.md`, `LEITURA_EDITORIAL_R24.md`, `LEITURA_CONTEXTUAL_R25.md` (inclui r26), todos em `docs/DESIGN/` |
| Cofres, arquivos, navegação, lixeira | `docs/DESIGN/MEU_ESPACO_E_WORKSPACE.md`, `INTERACOES_R11.md`, `NAVEGACAO_E_ICONOGRAFIA_R13.md`, `IMPORTACAO_E_PROPRIEDADES_R14.md` em `docs/DESIGN/`; entregas r17–r23 |
| Proteção, journal e backup | `docs/DECISOES/0019-protecao-individual-notas.md`, ADRs de consistência, `docs/SEGURANCA/`, `docs/INFRAESTRUTURA/BACKUP_E_RESTAURACAO.md`, `docs/RUNBOOK.md` |
| Testes e entrega | `docs/DESENVOLVIMENTO/TESTES_E_QUALIDADE.md`, `DEFINICAO_DE_PRONTO.md` no mesmo diretório, `.artifacts/`, `MANIFESTO_LOCAL.json`, `CHANGELOG.md` |

**Registro r33:** [DS-IMPORT-33](DESIGN/IMPORTACAO_E_FEEDBACK_R33.md) atualiza exclusivamente regras de importação, avisos, diálogos e fontes distribuídas. Não afirma homologação. O registro r27 abaixo é histórico.

**Registro r27:** documentação consolidada sobre a r26, sem mudança operacional. A obrigação de menu e transformação em todos os modos é reforçada pelo mantenedor; não inferir que todos os painéis e tipos de seleção já cumpram o contrato. A r26 mantém edição por intervalos com limitações de mapeamento, formatação de seleções complexas, equivalência do painel dividido, colagem rica, cores de realce, equações/rodapés/comentários e extração integrada a validar. “Nova base” continua fora da implementação aprovada até decisão específica. Importação retomável, limites técnicos residuais, leitura Office fiel, acessibilidade completa e E2E integrado seguem pendentes. Expurgo permanece bloqueado pela recuperação não homologada. Este documento não aprova novos recursos fora do escopo, não habilita manutenção destrutiva, não modifica a licença e não declara conformidade plena com Obsidian ou normas.

**Regra de encerramento:** antes de entregar qualquer revisão, verificar se ela resolve o pedido sem perder capacidades já aprovadas, sem comprometer os dados e sem criar trabalho desnecessário ao usuário. Se uma solução não estiver à altura dos critérios, corrigir ou declarar precisamente a limitação. O objetivo é evolução cumulativa confiável, não versões numericamente maiores com regressões.
