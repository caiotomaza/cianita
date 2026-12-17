# Entrega local r6 — 13/12/2026

Base: Cianita-Local-r5.zip; versão cianita-local-2026-12-13-r6. Execução somente local, sem GitHub. O mantenedor demonstrou as telas da r5 em Fedora 45 após correção de build SVG e inicialização local. Não extrapolar essa evidência para r6.

## Implementação

- Modal de gerenciamento reutiliza formulários Blade atuais (administração, grupos, compartilhamento) com escopo de rota, sessão/CSRF, contenção de foco e ausência de navegação externa. Configurações amplas e engrenagem real.
- Grafo e wikilinks: snapshot autorizado, relações reais resolvidas, layout limitado de força, zoom, arraste e filtro. Reaproveita resolução de referências e não muda persistência.
- Lixeira: tabela agrupada, filtro, pastas arquivadas do titular e restauração usando versões existentes. Armazenamento: detalhamento por cofre, sem quota fictícia.
- Hotfix SVG de build incorporado e teste de regressão. Nenhuma migration/dependência ou política de CSP alterada.
- Contrato de interface: [INTERACOES_R6](../DESIGN/INTERACOES_R6.md). Regras do agente, continuidade, changelog e instruções atualizados.

## Verificações realmente executadas

ID: 2026-12-13_09-32-31__validacao__pacote-local-r6 (horário Fortaleza, UTC−03:00; data do ambiente). Node v22.16.0; PHP 8.4.24. 71 testes frontend aprovados; 190 arquivos PHP com sintaxe aprovada. 15 verificações Chromium aprovadas com componentes Vue em harness local, APIs e formulários HTML sintéticos. O harness usa compilador Vue disponível localmente, não o pipeline Vite, substitui origem/asset apenas na prova e não executa Laravel. A primeira tentativa de navegação HTTP do harness foi bloqueada pelo ambiente; a montagem em documento isolado foi usada em seguida. Corrigido alvo de clique dos nós durante a prova. Logs, scripts, capturas e resultados estão em .artifacts com o ID acima. Dados inteiramente fictícios.

## Limites e próximos gates

Build Vite/Composer, Pint, PHPUnit, PostgreSQL, Redis e Compose da r6 não executados aqui; dependências completas e Docker indisponíveis. Testes Feature adicionados/estendidos para grafo, acesso cruzado, armazenamento e pastas arquivadas, somente lintados. As capturas dos modais representam HTML sintético, não o resultado Blade real. Verificar POST/redirect/validação, acesso negado, versão e concorrência no servidor real. Limites de grafo e medição permanecem, quota administrativa, lixeira de cofre, anexos, leitores e demais bloqueadores não resolvidos. Não declarar alpha homologada. Instalação nova ou atualização explícita com backup, nunca recriar volumes para corrigir falha.
