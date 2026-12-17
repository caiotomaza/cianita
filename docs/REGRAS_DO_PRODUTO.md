# Regras obrigatórias de produto — Cianita

**Estado:** DECIDIDO quanto aos objetivos e restrições abaixo, por solicitação do mantenedor em 07/12/2026. **Implementação e homologação:** pendentes onde não comprovadas. Este documento define o contrato de evolução, não um anúncio de recursos disponíveis. IDs RP são políticas transversais; os RF/RNF canônicos e os CX da ERS continuam rastreáveis.

## Escopo e precedência

A Cianita é uma plataforma web independente e self-hosted para conhecimento Markdown e acervo privado de usuários e pequenos grupos. Não é SaaS multiempresa nem depende do Obsidian. Integridade > segurança > recuperabilidade > confiabilidade > manutenibilidade > usabilidade > desempenho. Regras abaixo obrigam novos desenvolvimentos e a conclusão do produto inicial; nenhuma exceção libera dados importantes com P0/P1 aplicáveis pendentes.

Cofre (vault) é unidade de organização e autorização; pasta é subárvore lógica dentro do cofre, não sinônimo de cofre nem caminho físico. Espaços, titularidade, herança e delegação precisam de ADRs específicas. A decisão de objetivos não aprovou automaticamente D01–D08 nem todo CX; a conciliação posterior consta na ADR 0013.

## Contrato de produto

| ID | Regra obrigatória | Prioridade de aceite | Rastreabilidade |
| --- | --- | --- | --- |
| RP-01 | Gestão completa de identidade, usuários, grupos, cofres, pastas e compartilhamento granular; autorização efetiva no servidor | P1 funcional; P0 isolamento/revogação | RF-01–04, RF-07, RF-09, RF-17, RNF-01; CX-RF-01–15, T01/T02; #6 |
| RP-02 | Aplicação web responsiva, rápida e ágil, com navegação e edição sem bloqueios desnecessários | P1 | RF-08, RNF-09; CX-RNF-05/08, T03/T08 |
| RP-03 | Experiência de workspace próxima aos padrões de interação e densidade visual do Obsidian, com identidade própria, temas claro/escuro/sistema, árvore, abas e editor | P1 | RF-08/09/18, RNF-09; CX-RF-16–23, T08 |
| RP-04 | Importação/exportação completas e portáveis nos escopos usuário, cofre e pasta, com originais e integridade preservados | P1 funcional; P0 autorização/integridade | RF-10/11/13, RNF-01/03/06/07; CX-RF-25/28/35–37, T01/T05/T06/T07; #5 |
| RP-05 | Engenharia com CI/CD, DevOps, arquitetura sustentável, manutenção simples e documentação canônica | P1; P0 gates de segurança/reprodução | RNF-02/04/10/11, T09; #9 |
| RP-06 | Runtime suportado exclusivamente em Docker/Compose, HTTPS obrigatório fora do loopback e suporte a protocolos web modernos com fallback seguro | P1 Docker; P0 transporte/segurança | RNF-05/08/12, CX-RNF-02/06, T09 |

As prioridades RP são gates do contrato de produto inicial, sem reescrever retroativamente a matriz histórica de homologação ou alterar em bloco prioridades dos CX. RP-03 torna temas básicos e UX responsiva obrigatórios, não grafo avançado, offline, plugins ou todos os leitores. RP-01 aprova gestão/granularidade como resultado, não um algoritmo ACL específico. D01/D02/D07/D08 foram posteriormente delimitadas na [ADR 0013](DECISOES/0013-baseline-e-politica-alpha.md); detalhes D03–D06 e implementação/aceite permanecem pendentes. Licença AGPL-3.0-only preservada.

## RP-01 — gestão e fronteiras

- Administração web: provisionar, listar, editar, desativar, reativar contas, gerenciar sessões, troca/recuperação de senha e 2FA conforme risco de acesso; CLI de recuperação sem cadastro público por padrão. Desativação preserva autoria e conteúdo; exclusão física exige retenção, inventário e recuperação.
- Grupos: criação, edição, arquivamento, convite/aceite, membros, papéis, saída, revogação e transferência de responsabilidade; impedir grupos/cofres sem responsável ativo mediante fluxo explícito de sucessão. Nunca transformar papel administrativo da instância em acesso implícito a dados.
- Cofres/pastas: criar, listar, renomear, mover, arquivar/restaurar, conceder/revogar permissões a usuários e grupos; mostrar acesso efetivo e origem. A granularidade de pasta deve permitir compartilhar subárvore sem expor irmãos/ancestrais privados. Delegação, herança, colisões e audiência de movimento exigem contrato transacional e testes. Não assumir deny explícito ou modelo aditivo até ADR 0006 aprovada.
- Aceite: jornadas administrativas e de compartilhamento em navegador, testes de último proprietário, escalada, IDOR, escopos cruzados, sessão revogada, jobs/índice/download/exportação após revogação. Logs de auditoria com IDs opacos, sem conteúdo; nenhuma concessão automática por preferência de UI. Limite: root do host pode acessar dados; não prometer E2EE nem DRM.

## RP-02/RP-03 — experiência e desempenho

Aplicar [padrões de interface](DESIGN/PADROES_DE_INTERFACE.md) e [Design System](DESIGN/README.md). Abrir, navegar, pesquisar, editar e salvar com feedback imediato de estado e confirmação real de persistência; paginação/virtualização quando medida, processamento pesado em fila autorizada e UI responsiva. Sem confundir velocidade percebida com sucesso de gravação. Definir host, corpus e rede de referência antes de homologar metas de latência; medir p50/p95, erros, CPU/RAM e concorrência com dados sintéticos. Referências Web Vitals e método no guia de design; sem alegar metas alcançadas ou telemetria externa obrigatória.

## RP-04 — portabilidade completa

| Escopo | Importar | Exportar |
| --- | --- | --- |
| Usuário | Lote de arquivos/pastas/cofres para destinos permitidos, com prévia | Todos os arquivos próprios e demais conteúdos explicitamente autorizados para exportação em lote, organizados por cofre |
| Cofre | Cofre Markdown/Obsidian, ZIP ou árvore de arquivos, para cofre autorizado | Árvore completa autorizada, com notas, originais/anexos, caminhos e manifesto |
| Pasta | Arquivos/pastas ou ZIP para subárvore autorizada | Subárvore autorizada, incluindo conteúdo aninhado e referências possíveis |

- Exportação não concede direitos adicionais: acesso de leitura/download individual não significa permissão de exportação em lote. Em escopo parcialmente autorizado, indicar claramente cobertura parcial sem revelar objetos proibidos. Validar criação, execução, publicação e download; revogação impede novos downloads. Não recolher cópias já entregues.
- Preservar bytes originais, UTF-8, estrutura, nomes lógicos, frontmatter, referências e anexos nos formatos suportados; manifesto versionado com hashes SHA-256, tamanhos e caminhos. Referências fora do escopo devem ser tratadas sem revelar conteúdo. Não executar plugins, scripts, macros nem restaurar ACL de terceiros sem autorização.
- Prévia e inventário de importação, detecção de colisões, escolha explícita de conflito, validação de arquivos/cotas, rejeição de ZIP bomb, path traversal e symlinks; staging privado e confirmação recuperável, sem sobrescrita silenciosa. Falhas parciais relatadas, nunca tratadas como sucesso integral.
- Aceite: roundtrip em instância limpa e leitura externa; comparar inventário, bytes, hashes, caminhos Unicode, anexos e referências. Testar escopos de usuário/cofre/pasta, arquivos hostis, concorrência e revogação durante processamento. Exportação não é backup, não inclui credenciais/sessões/segredos ou necessariamente versões históricas; histórico e restore integral seguem [política de backup](INFRAESTRUTURA/BACKUP_E_RESTAURACAO.md) e D05. Tipos aceitos, cotas e compatibilidade de formatos devem ser explicitados; não prometer suporte a qualquer formato arbitrário.

## RP-05/RP-06 — engenharia e implantação

Aplicar [padrões de desenvolvimento](DESENVOLVIMENTO/PADROES_DE_CODIGO.md), [Git e CI/CD](DESENVOLVIMENTO/FLUXO_GIT_CI_CD.md), [DoD](DESENVOLVIMENTO/DEFINICAO_DE_PRONTO.md) e [Docker](INFRAESTRUTURA/TOPOLOGIA_DOCKER.md). Aplicação e dependências de serviço empacotadas; nenhum PHP/Node/PostgreSQL/Redis nativo obrigatório no host. Ferramentas isoladas de lint/build/teste em CI podem rodar fora do contêiner como verificações auxiliares, sem constituir modo suportado de execução da instância. HTTPS com TLS 1.2/1.3, preferir 1.3; HTTP/2 como objetivo obrigatório de suporte no ponto de entrada, HTTP/3 quando infraestrutura e cliente permitirem, HTTP/1.1 como fallback HTTPS. HTTP sem TLS somente loopback de laboratório ou upstream isolado atrás de terminação TLS. Sem expor DB, Redis ou armazenamento. Aceite com instalação limpa, upgrade, restore, rede, certificados confiáveis, proxy, negociação de protocolo e smoke autenticado. Não homologado apenas por declarar a regra.

## Governança

Toda issue/PR nova deve citar RP aplicáveis e RF/RNF/CX relacionados, evidência, riscos, status e DoD. Requisitos ausentes impedem declarar o produto inicial completo; não impedem pequenas PRs seguras claramente parciais. Nenhuma release estável antes dos gates. Ver [requisitos](ESCOPO_E_REQUISITOS.md), [baseline](BASELINE_ERS_001.md), [roadmap](ROADMAP.md), [matriz de homologação](MATRIZ_HOMOLOGACAO_ERS.md) e [riscos](REGISTRO_DE_RISCOS.md).

## RP-07 — cliente Android (evolução planejada)

Aplicativo nativo Kotlin, APK assinado, acesso à instância própria por LAN/VPN e HTTPS. Sem VPN própria ou nuvem obrigatória. P2 na sequência de desenvolvimento (planejamento, não retirada do objetivo de longo prazo); isolamento, TLS e integridade P0 quando existir. [MOB-01–05](MOBILE/CLIENTE_ANDROID.md). Gate próprio posterior ao núcleo, não requisito de homologação do MVP web.

## Complementos de RP-01/03/04/06

- Administração global: gerir usuários, grupos, configuração, saúde, operação e políticas da instância; não implica leitura automática de cofres privados. Titularidade, editor/leitor e delegação permanecem separados, recuperação excepcional auditada.
- UX: experiência próxima de fluxos, navegação, design e estilo do Obsidian, identidade própria sem copiar código/ativos/marca. WCAG 2.2 AA como objetivo, também publicada como ISO/IEC 40500:2025 (edição de outubro de 2023), conforme [W3C](https://www.w3.org/WAI/news/2025-10-21/wcag22-iso/); sem alegação de conformidade.
- Importar/exportar pasta ou coleção autorizada completa do usuário é requisito central, não apenas cofre inteiro. Preservar originais, escopo e roundtrip; exportação não é backup.
- Plug-and-play: Compose, configuração mínima segura, provisionamento do primeiro administrador, readiness, HTTPS/LAN/VPN, instalação limpa, jornada autenticada, upgrade e restore verificáveis. Não significa configuração zero ou abertura automática de portas. Exclusividade Docker aplica-se ao servidor, não ao APK.
- RP-01–06 continuam gates do produto web inicial; RP-07 gate móvel separado. Preservar AGPL-3.0-only, sem aprovar ADRs ou implementação por esta revisão.

## Conciliação posterior — tarefa 00

[ADR 0013](DECISOES/0013-baseline-e-politica-alpha.md) formaliza direção D01–D08 sem homologar implementações. Além de RP-01–06, leitores PDF/DOCX/XLSX e busca básica autorizada são P1 da alpha, temas básicos P1; não elevar offline, plugins, texto documental, grafo ou automações. RP-07/MOB gate próprio.
