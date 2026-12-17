# Proteção de dados, logs e retenção

**r36:** persistência de sessão por opção Relembrar, prazo absoluto de 30 dias, sem lembrar senha e sem recaller. Cookie de sessão existente e revogação por epoch. Retenção técnica pode ser maior que a autorização efetiva de sessões comuns. [Contrato e riscos](../DESIGN/LOGIN_R36.md).

## Classificação de dados

| Classe | Exemplos | Tratamento |
| --- | --- | --- |
| Público | Documentação do projeto, exemplos fictícios | Pode ser versionado |
| Dados de conta | Nome, e-mail, timestamps | Minimização, autorização e retenção explícita |
| Privado | Corpos Markdown, anexos, títulos de notas, histórico | Isolamento por cofre; não colocar em logs |
| Segredo | `APP_KEY`, `DB_PASSWORD`, tokens, chaves de assinatura | Nunca no repositório, rotação e guarda separada |
| Operacional | Métricas, health, IDs e contadores | Redaction e acesso administrativo restrito |

## Políticas propostas

- **Minimização:** coletar apenas metadados necessários; não fazer rastreamento/telemetria externa por padrão.
- **Acesso:** títulos e caminhos também podem ser sensíveis; APIs, logs e exportações respeitam permissões.
- **Auditoria:** registrar ação, ator, cofre, momento, resultado e correlation ID; evitar corpo do conteúdo, tokens, cabeçalhos sensíveis e payloads íntegros.
- **Retenção:** soft delete não é eliminação definitiva. Estabelecer períodos de retenção configuráveis para versões, lixeira, backups, logs e eventos; não existem prazos definidos na alpha.
- **Exportação:** separar pacote de cofre (Markdown/anexos) de backup completo (metadados, banco, config e segredos protegidos).
- **Backups:** criptografia, controle de acesso e cópia fora do host quando implementados; exclusão do dado original não elimina automaticamente backups retidos.
- **Privacidade e legislação:** operador define responsabilidades, base legal e prazo de retenção conforme sua jurisdição; a Cianita não fornece garantia automática de conformidade jurídica.

## Estado verificado

- `.env` está ignorado pelo Git; segredos precisam ser preenchidos pelo operador.
- Corpo da nota usa storage privado e API autenticada.
- Middleware `no-store` cobre respostas de `/api/*` na camada HTTP.
- Logs operacionais saem para `stderr` por padrão no exemplo.
- **Não há** painel de retenção, expurgo de dados, exportação de conta, criptografia de backup, auditoria detalhada ou relatório de conformidade.

## Incidentes

Se houver suspeita de exposição: limitar acesso, preservar logs **sem copiar notas/segredos**, revogar sessões/tokens afetados, avaliar integridade de volumes e restaurar somente depois de identificar causa e última cópia íntegra. Procedimento operacional detalhado: [incidentes](../INFRAESTRUTURA/OPERACAO_E_INCIDENTES.md).

## Compartilhamento e bytes já entregues

A interface de cofres atuais não grava rascunhos em localStorage nem cria cache persistente. Ao receber 401/403/404 fecha o contexto privado e mantém rascunho sujo oculto em memória, sem recuperação disponível; descarte exige confirmação na atualização/saída pela interface. Fechar/recarregar a aba ou perder processo pode perder rascunho. Isso não é apagamento seguro de memória, revogação retroativa de downloads, screenshots ou cópias. Nenhuma gestão de concessões ou trilha de auditoria foi habilitada nesta etapa. Futuramente auditar emissão/alteração/revogação/transferência com ator e alvo opacos, instante, resultado e correlação, na mesma transação; acesso/retenção D05 pendentes.

## Preferência de apresentação

A chave local cianita.theme.v1.<id-da-conta> guarda exclusivamente claro/escuro/sistema, sem nome, e-mail, token ou conteúdo. É preferência por conta na mesma origem/navegador, não sincronizada; outras pessoas com acesso local ao perfil podem inspecionar metadados de preferência. Limpar storage remove a escolha. Abas e rascunhos permanecem efêmeros; sem cache persistente de conteúdo. A página autenticada recebe no-store, sem prometer apagamento retroativo de dados entregues.

## Tarefa 19 — redação e auditoria candidata
Allowlist de evento/ator/alvo opaco/instante/resultado, ignora payload e cabeçalhos, restringe leitura candidata a operador explicitamente autorizado, reautenticado e ativo; sem tabela, rota ou papel real. D05 ainda não define retenção e acesso. Não presumir que logs gerais de framework, DB e proxy foram integralmente saneados. Ver [ADR 0011](../DECISOES/0011-hardening-operacional.md).
