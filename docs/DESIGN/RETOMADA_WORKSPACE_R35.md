# Retomada do workspace e histórico de edições — r35

**ID:** CX-WS-35 · decisão do mantenedor de 15/12/2026 · implementação experimental; não homologada.

## Abertura e árvore

Relato: ao abrir cofre grande, a árvore pisca, mostra arquivos/pastas indevidamente e volta ao estado recolhido. Na r34, `openVault` publicava o ID do cofre e a listagem de notas antes de receber pastas. `libraryRows` promove para a raiz itens cujo pai não consta na projeção, comportamento necessário para ACL parcial, mas que nesse intervalo produzia uma árvore provisória plana. A causa de código é confirmada; a aparência exata no dispositivo não foi reproduzida. Na r35, notas e pastas são carregadas antes de publicar cofre/árvore, expansões e abas são filtradas pelas projeções autorizadas atuais. Primeiro acesso sem preferência: pastas recolhidas, nenhuma nota aberta; não expandir automaticamente toda a árvore. A ação SVG existente alterna entre Expandir todas as pastas e Recolher todas as pastas, com nome/tooltip dinâmicos; desabilitada durante filtro temporário. Não alterar geometria ou tokens.

## Continuidade

Ao escolher novamente o cofre no Meu espaço, restaurar expansões manuais, ordem e conjunto de abas de arquivos, nota ativa, aba de mapa mental (se aberta), posição do explorador e posição da nota salva. O mapa não é carregado automaticamente; aba ativa do mapa e seções Markdown recolhidas não são persistidas nesta revisão. Em nota Markdown, retomar apresentação anterior (Origem, Contínuo quando elegível, Leitura ou Dividido), posição por bloco/linha e deslocamento dentro do viewport, com fallback de scroll; no textarea bruto, seleção e scroll. Não reabrir editor inline ou forçar foco, não salvar conteúdo, não recriar rascunho ou revelar nota protegida. Aplicar posição apenas à mesma versão confirmada e apresentação compatível; se outra sessão alterou a nota, usar posição inicial segura. Imagens carregadas depois e reflow podem afetar precisão; teste integrado pendente.

Escolha incremental: `localStorage`, chave versionada por origem do navegador, conta e cofre; guarda somente identificadores, estado e posições numéricas. Não armazena títulos, caminhos, texto, senha, token, conteúdo de histórico, ACL ou rascunhos. A preferência local é não confiável, só orienta navegação. Antes de reabrir, exigir projeção autorizada e GET/preview normais. Itens arquivados, revogados ou ausentes não são abertos; perda de acesso observada apaga a preferência do cofre em questão. Sem acesso ao storage, sessão efêmera. Fechar todas as abas deve persistir conjunto vazio; não reabrir outra nota por substituição arbitrária. Nenhum dado de edição é recuperado por esse mecanismo. Autosave versionado de 5 s, guardas de descarte, conflitos e journal inalterados.

Limites: mesma origem (incluindo porta), navegador/perfil, conta e instância lógica; reinstalação isolada com novo cofre/IDs ou limpeza de dados do navegador não recupera a sessão anterior. Metadados de uso ficam no dispositivo; não constituem um log de segurança. Última gravação local prevalece entre abas da mesma conta; não há coordenação multi-dispositivo. Sincronização persistente no servidor e restauração exata de todos os subestados são evolução planejada, sujeitas a projeto de privacidade, concorrência e recuperação; não adicionar migrations enquanto o gate de backup permanece bloqueado sem avaliação específica.

## Histórico real de edição

Preservar [ADR 0017](../DECISOES/0017-journal-duravel-autorizado.md): revisions COMMITTED, autoria do journal, objetos imutáveis e histórico paginado restrito ao proprietário. O endpoint atual passa a devolver também `actor_id`, `base_version` e `updated_at`, sem novo esquema. Interface mostra criação/edição, versão-base, autoria (Você, Conta #ID ou Autor não registrado), horário registrado na revisão e versão. `updated_at` é o timestamp de atualização do registro, não uma medição exata do instante de commit. Autoria desconhecida permanece desconhecida. Permitir consultar Markdown histórico e comparar com Markdown da versão atual salva (não com rascunho); usar versão anterior como rascunho continua exigindo salvamento explícito. Não editar/apagar revisões anteriores. Não expor e-mail, senha, epoch ou chaves; preservar ACL, proteção por senha e exclusão de originais imutáveis do histórico. Não inferir alterações de metadados a partir de lacunas de versão.

### Evolução de auditoria (planejada, não implementada)

RF-16: especificar eventos de criação/edição confirmada, falha/conflito, renomeação, movimentação, lixeira/restauração, concessão/revogação, autenticação e proteção individual; minimizar dados (ator, alvo autorizado, ação, resultado, data/hora e correlação, sem conteúdo, caminhos privados desnecessários ou segredos). Definir retenção, visibilidade por papel, integridade/tamper evidence, acesso auditado, paginação, filtros, exportação autorizada e restauração pareada. Não transformar logs de navegação do navegador em auditoria confiável. Comparação por diferenças linha a linha, sincronização entre dispositivos e trilha integral de eventos permanecem pendências. Antes de ampliar o schema, recuperar contrato de backup/restore, ADR e testes de PostgreSQL e revogação. Não declarar auditoria integral pela existência do histórico de revisões.

## Aceites

- Com respostas de notas e pastas em qualquer ordem, não montar árvore parcial; em cofre novo, pastas recolhidas.
- Retomar somente itens autorizados, inclusive após reabrir navegador; múltiplos cofres/contas, abas fechadas, revogação, pasta excluída, nota protegida, versão divergente e storage indisponível.
- Validar rolagem/âncora, modos, fechamento e ausência de flash em aplicação real com cofre sintético grande; testar Windows e temas, sem notas privadas.
- Testar autoria de edição por outro usuário, proprietário, negação ao editor e bloqueio por senha; preservar versões, ausência de dados sensíveis e paginação.
