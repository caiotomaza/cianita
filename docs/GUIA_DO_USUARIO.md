# Guia do usuário — cofres e compartilhamentos atuais

**Alpha — somente laboratório e dados sintéticos.** Ver [roadmap](ROADMAP.md) e [matriz de acesso](SEGURANCA/MATRIZ_DE_ACESSO.md). Não usar como única cópia de notas importantes.

## Navegação

- Meus cofres: cofres de sua propriedade. Crie um cofre pelo botão + e uma nota no cofre.
- Compartilhados comigo: cofres completos aos quais o servidor já reconhece vínculo direto. Editor pode editar; leitor somente lê. A interface não lista outros membros ou destinatários. Ainda não permite criar compartilhamento, convite, pasta ou link público.
- Atualizar acessos: consulta novamente o servidor, fecha a nota atual e recarrega a lista do cofre selecionado se continuar visível. Se não estiver mais disponível, não seleciona outro automaticamente. Se houver alterações não salvas, pede confirmação antes de atualizar.
- Ao receber 401/403/404, o contexto privado é fechado e a lista esvaziada; use Atualizar acessos ou entre novamente. Salve frequentemente. Rascunho sujo permanece oculto em memória, sem recuperação disponível; atualizar ou sair pela interface exige confirmação de descarte. Fechar/recarregar a aba ou perder o processo pode perdê-lo; o navegador pode exibir aviso de saída, sem garantia. Em sessão expirada com rascunho, Entrar novamente exige confirmação de descarte. Conflito 409, 503 e falha de rede não causam fechamento automático; preservar o rascunho.
- Não há atualização instantânea entre abas/sessões. Uma aba sem requisições pode mostrar dados que já recebeu. Downloads, cópias e capturas entregues não são recuperáveis pela revogação. O servidor continua responsável por cada autorização.

## Limitações

A gestão de membros, concessões herdadas, transferência, grupos, pastas, auditoria e revogação concorrente ainda não estão disponíveis. Não editar banco manualmente como fluxo de compartilhamento; D02 permanece [proposta](DECISOES/0006-acl-cofres-pastas.md). A [issue #6](https://github.com/caiotomaza/cianita/issues/6) continua aberta.
