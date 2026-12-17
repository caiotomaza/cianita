# ADR 0020 — Configurações, identidade e recuperação

Decisão funcional de 16/12/2026. Implementação experimental r38. Complementa a [ADR 0004](0004-identidade-e-espacos.md) e as regras de identidade e grupos do produto. Prevalece sobre a antiga organização de Configurações.

## Quem pode fazer o quê

| Área | Comum | Administrador da instância |
| --- | --- | --- |
| Conta, Aparência, Ajuda e Feedback | Própria conta | Própria conta |
| Contas, Grupos, E-mail e ajuda administrativa | Sem acesso | Autorização no servidor |
| Senha e códigos de terceiros | Sem acesso | Pode solicitar ação ao titular |
| Conteúdo privado | Conforme ACL | Conforme ACL |

Os dois cargos globais usam o atributo existente de administração. A edição de perfil por terceiros aceita nome, nome de usuário e e-mail. Não muda o cargo global. Só o operador concede administração pelo console. Alterar e-mail não permite definir senha. O endereço novo recebe avisos, sem links de recuperação. Verificação de posse e aviso ao endereço anterior continuam pendentes.

A inicialização web vazia cria explicitamente o primeiro administrador sob trava de identidade. Limite o acesso à máquina durante essa etapa. O iniciador Windows mantém seu provisionamento próprio. Em Contas, o cadastro administrativo produz uma credencial inicial aleatória, exibida uma vez a quem cria a conta. Ela permite apenas o fluxo de troca até o titular definir a senha. Entregue-a por canal privado. O administrador pode usá-la antes do titular, risco residual que exige provisionamento confiável. O formulário administrativo legado continua aceitando senha inicial no cadastro. Não há consulta à senha de contas existentes.

## Credenciais

A troca administrativa exige confirmação, marca a conta e bloqueia as rotas autenticadas de conteúdo. Ficam disponíveis o shell, a consulta de estado, a troca e a saída. Cancelar encerra a sessão. A troca exige senha atual e nova senha confirmada, diferente da anterior, com 12 caracteres ou mais e até 72 bytes. A geração de credenciais invalida outras sessões. O titular que perdeu a senha usa o formulário público com e-mail e um código. A recuperação não autentica automaticamente.

O primeiro acesso também contempla contas antigas sem códigos. A emissão ocorre na sessão do titular após login recente de até 120 segundos ou confirmação de senha. O servidor guarda seis HMACs vinculados ao ID da conta e à chave da aplicação. A API não devolve códigos armazenados. Rotação invalida a série anterior. Até a emissão pelo titular, os códigos anteriores continuam válidos. Um código consumido e a alteração da senha são gravados na mesma transação. A recuperação com o último código solicita nova série no próximo acesso. A política de seis caracteres em 32 símbolos dá 30 bits por código. Mitigação local de cinco tentativas por IP por minuto e cinco por e-mail a cada 15 minutos, com limpeza após sucesso. Não equivale a MFA.

A interface consulta o estado a cada 15 segundos na página visível e ao retomar a aba. A consulta não prolonga o limite de inatividade. Não há notificação push. Os códigos são exibidos uma vez e podem ser copiados ou baixados em texto simples. Nunca anexar esse arquivo a diagnósticos.

## Grupos e exclusão

Mantém-se um administrador titular para satisfazer a restrição transacional do PostgreSQL. Administradores adicionais são gestores com delegação explícita. Gestores anteriores conservam o papel limitado. Os adicionais podem renomear, convidar, revogar convites, remover participantes comuns e associar cofres próprios. Sucessão e arquivamento ordinários continuam com o titular. A administração global pode alterar vínculos e transferir a titularidade pela tela Grupos. Ao rebaixar o titular, o primeiro administrador adicional por ID assume. Sem sucessor, a operação falha. Mover entre grupos é atômico, com entrada como membro, sem propagar privilégios. Acesso por grupos segue as concessões existentes. Associar uma conta a um grupo com acesso a conteúdo pode ampliar a audiência.

Excluir é uma exclusão lógica que preserva histórico, identificadores e dados. O nome de usuário e e-mail continuam reservados. A exclusão remove a conta da lista e impede reativação pela interface. A desativação é reversível. Transfira antes a titularidade de cofres e grupos. Não há eliminação automática de originais.

## E-mail e feedback

O transporte opcional usa smtp.gmail.com, TLS implícito na porta 465 e senha de app cifrada pelo Laravel. Alterar a conta remetente exige outra senha de app. Limpar o remetente e salvar com o envio desativado remove a credencial. O teste usa o e-mail do administrador autenticado. A falha no envio do aviso não desfaz o bloqueio. O feedback abre o cliente de e-mail ou a lista de issues. O usuário decide o que enviar. Sem integração de publicação.

Referências para operação — [senhas de app do Google](https://support.google.com/accounts/answer/185833?hl=pt-BR), [SMTP do Google](https://support.google.com/a/answer/176600?hl=pt-BR) e [recuperação de senha da OWASP](https://cheatsheetseries.owasp.org/cheatsheets/Forgot_Password_Cheat_Sheet.html).
