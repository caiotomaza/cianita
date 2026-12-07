# Acessibilidade

Objetivo obrigatório WCAG 2.2 AA, não certificação. As referências e edições estão no [estudo](../PESQUISA/ESTUDO_DESIGN_SYSTEMS.md). O design normativo [principal](PADROES_DE_INTERFACE.md) define o gate transversal.

| Verificação | Critério operacional |
| --- | --- |
| Contraste | Texto normal >= 4,5:1; grande >= 3:1; componentes/indicadores relevantes >= 3:1; sem arredondar antes de comparar |
| Foco | Ordem DOM, skip link, foco visível 3px, acionamento nativo Enter/Espaço, não encobrir foco |
| Semântica | Labels associados, aria-current, disclosure aria-expanded/controls, mensagens textuais e role=status |
| Reflow | Sem overflow de página em 320 CSS px; testar ampliação de texto e zoom real |
| Toque | 44px de altura/ações de ícone essenciais quando aplicável, mínimo WCAG 2.5.8 de 24x24 CSS px ou exceções justificadas |
| Preferências | prefers-reduced-motion, color-scheme, forced-colors com foco e seleção não dependentes apenas de cor |
| Erros | Mensagem PT-BR, campo inválido associado, sem stack trace/detalhe privado; nenhuma barreira arbitrária a colar senha |

A fórmula de luminância e contrastes de tokens são verificáveis em teste de código e no navegador; os elementos visíveis são amostrados por estilo computado. Divisores decorativos são excluídos da exigência de contraste não textual quando não comunicam estado/limite necessário. Disabled possui aparência explícita e atributo real; não utilizar opacidade global para simular desabilitado. Não interpretar amostra de contraste como auditoria integral.

Pendente para 19/24: navegação completa com leitor de tela (NVDA/Firefox ou equivalente, TalkBack em mobile conforme ambiente), foco não encoberto em todas as jornadas, zoom real 200%/400%, toque em hardware quando permitido, erros/403/409 e diálogos complexos, administração, árvore, busca, leitores e portabilidade. Registrar tecnologia, versão, navegador, viewport, evidências e falhas. Nenhum teste no host pessoal pré-alpha.

A troca de tema e estados de controle deve atualizar fundo e primeiro plano simultaneamente: não interpolar apenas o fundo. A CI inicial da 00A detectou contraste transitório de 2,54:1 entre texto escuro e fundo primário claro. A correção elimina essa transição, preserva os limites e é submetida ao mesmo teste sem aguardar artificialmente a animação.

O acionamento de botões deve usar a semântica nativa: em laboratório CDP, enviar eventos de caractere apropriados a Enter/Espaço e verificar o resultado e o foco; não substituir por chamada programática de click como prova de teclado. Toque emulado CDP é evidência de interação em navegador, não homologação de hardware.
