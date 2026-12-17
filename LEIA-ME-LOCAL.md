# Executar a Cianita no Windows

Abra a pasta atual no VS Code com Docker Desktop em modo Linux. Execute `INICIAR.cmd` ou a tarefa **Cianita: atualizar e iniciar no Windows**. Para automação, use `powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\INICIAR.ps1 -SemNavegador`.

O iniciador valida o contexto local, o vínculo dos volumes e a configuração. Só cria credenciais na instalação nova. Reutiliza o `.env`, reconstrói a imagem com os assets, verifica o banco, aplica migrations pendentes e aguarda app, worker, PostgreSQL e Redis. Acesse [a aplicação](http://127.0.0.1:8080/login). Sem usuários, o cadastro inicial abre automaticamente.

Se houver configuração antiga de outro projeto, volumes incompletos, chave ausente ou porta ocupada, investigue a origem. Não regenere chaves nem mude de stack. Confira `docker compose -p cianita --profile workers ps` e os registros em `.artifacts/`.

## Validação

Execute `python -B scripts/validate_local.py --full` ou a tarefa de teste padrão. É necessário ter as dependências PHP de desenvolvimento em `vendor/` conforme composer.lock. Os serviços temporários checks e probes da stack rodam sem rede, sem o .env e sem os volumes operacionais. O PHPUnit usa SQLite em memória. A validação completa também executa LegacyMigrationServiceTest em PostgreSQL temporário na rede interna verification da mesma stack. Os serviços pg-check e php-check não têm acesso aos volumes nem à rede do banco da aplicação. A tarefa retorna falha se algum controle falhar ou ficar indisponível.

Os ensaios antigos de recuperação em múltiplos projetos são incompatíveis com esta política. Não aponte a restauração para a instância ativa.

## Fluxo permanente de desenvolvimento local

Desde a R41, esta regra prevalece sobre instruções conflitantes de qualquer revisão, ferramenta ou agente. Trabalhe diretamente na pasta atual. Preserve alterações locais, versão, manifesto, changelog, testes e evidências. Não crie cópias do projeto, pastas de revisão, diretórios de entrega ou ambientes paralelos.

Use exclusivamente a stack Docker Compose `cianita` para desenvolver, executar, testar e homologar localmente. Fixe `docker compose -p cianita` nos comandos. Inspecione configuração, containers e volumes antes de atualizar. Informe recursos de outras stacks e deixe-os intactos. Preserve imagens, caches, dados, chaves e volumes externos. Nunca faça prune global. Só recrie volumes se indispensável e comprovadamente descartáveis da própria stack.

Execute ANALISAR → PLANEJAR → IMPLEMENTAR → TESTAR → VALIDAR. Isole dados sintéticos, bancos, namespaces Redis e arquivos temporários na mesma stack. Nunca rode testes destrutivos sobre dados reais. Corrija falhas na origem. Reconstrua imagens e assets, aplique migrations necessárias, invalide caches obsoletos e confira PostgreSQL, Redis, app, workers, healthchecks, readiness e correspondência com o código local. Deixe a aplicação acessível e registre resultados e limitações.

ZIP de entrega, SHA-256 externo e distribuição exigem pedido explícito do mantenedor. Importação, exportação e testes com ZIPs sintéticos continuam permitidos.
