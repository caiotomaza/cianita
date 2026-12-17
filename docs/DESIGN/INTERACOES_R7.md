# Refinamento de interações — r7

**Decisão do mantenedor, 13/12/2026.** Preservar a composição geral r6 aprovada. Este contrato complementa e prevalece sobre [r6](INTERACOES_R6.md) e [Meu espaço e workspace](MEU_ESPACO_E_WORKSPACE.md) nos pontos a seguir. Identidade própria, sem ativos de terceiros.

## Geometria e consistência visual

Controles retangulares com cantos arredondados: raio de 4–8 px para botões, menus, busca, navegação selecionada e seleção segmentada; até 12 px para superfícies maiores e botão Novo. Não usar formato cápsula em controles retangulares. Avatares, indicadores pontuais, círculos do mapa e radio buttons podem continuar circulares por função. Preservar os tokens de cor, contraste, escala de espaçamento e estados interativos existentes. A área de edição ativa não deve desenhar contorno nem sombra de foco ao redor de todo o documento; o cursor de texto indica a edição. Demais controles mantêm foco visível, inclusive campos somente leitura.

## Contas e grupos

Administração da instância passa a integrar Configurações → Contas, sem entrada redundante na navegação principal nem segundo diálogo. O perfil pessoal e a saída continuam nessa seção. Apenas administradores recebem os formulários de gestão; a autorização é sempre verificada no servidor. Reutilizar os endpoints existentes e o fragmento HTML permitido, com CSRF, validação, identidade da sessão e ausência de scripts. Não transformar a administração em autorização de leitura de cofres.

Grupos e convites permanecem em diálogo próprio, com criação recolhível, convites separados, lista compacta de grupos (identificador visual, título, papel e ação de abertura) e detalhes do grupo. Preservar governança, restrições e operações existentes. Compartilhamento, lixeira e armazenamento conservam os fluxos da r6, com a geometria revisada. Cotas efetivas ainda pendentes.

## Salvamento automático

O cliente verifica a cada 5000 ms se há rascunho alterado, título válido, nota editável, contexto autorizado, ausência de operação em andamento, conflito, pausa ou diálogo. O botão Salvar e Ctrl+S permanecem. Uma única gravação por vez, usando o PUT existente, versão-base e chave de idempotência; a resposta confirma exclusivamente o snapshot enviado. Alterações digitadas durante a requisição permanecem no rascunho e serão enviadas no próximo ciclo elegível. Sem mudança, sem requisição e sem nova revisão. Timers podem ser limitados pelo navegador em abas de fundo; não é garantia de gravação a cada 5 segundos. Não enviar em encerramento de página nem prometer recuperação de rascunho após fechamento.

Em HTTP 409, resultado incerto ou falha, não repetir automaticamente; preservar rascunho quando permitido, respeitar revogação e exigir resolução/manual. Recuperar revisão histórica ou decidir manter rascunho após comparação também exige Salvar manualmente antes de retomar autosave. Histórico, imutabilidade, limites de conteúdo, integridade e autorização do backend continuam inalterados. Cada gravação confirmada gera revisão; não introduzir descarte automático para reduzir consumo.

## Mapa mental

O grafo de referências recebe o rótulo de produto **Mapa mental**. Seu escopo é o cofre inteiro, não a nota ativa. Abrir pelo ícone próximo à pesquisa cria/ativa uma aba única com o título Mapa mental, recolhe o explorador e usa a largura total da região editorial; as abas de notas continuam abertas. Não destacar simultaneamente os modos pesquisa/explorador enquanto o mapa estiver ativo. O ícone de abertura não é botão de seleção persistente. Selecionar uma nota retorna ao editor sem fechar a aba do mapa; fechar a aba retorna à nota que permanecia aberta, se houver.

Dados vêm do endpoint autorizado da r6. Layout de forças calculado de forma limitada, zoom, pan, filtro, títulos, nós isolados e arraste individual de nós com atualização das arestas; distinguir clique de arraste. Não é uma simulação física contínua, nem persistência de coordenadas. A ativação consulta novamente o servidor, não reutiliza topologia potencialmente revogada. Limite atual de 64 notas e recusa de escopo parcial mantidos. O nome técnico grafo continua válido nos contratos/API internos.

## Validação

Ver [entrega r7](../DESENVOLVIMENTO/ENTREGA_LOCAL_R7.md), [regra de autosave](../../resources/js/features/workspace/autosave.ts) e [testes](../../tests/frontend/autosave.test.mjs). Testar regressões de teclado, autorização, conflitos, falhas e troca de aba no runtime real antes de homologar. Não confundir o ensaio Vue com API sintética com o build Vite ou o backend real.

**Atualização r13:** o layout de forças permanece para grafos pequenos; acima de 64 notas muda o algoritmo, não a disponibilidade. [Contrato vigente](NAVEGACAO_E_ICONOGRAFIA_R13.md).
