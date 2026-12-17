# Cliente Android nativo — Cianita

**Estado: PLANEJADO**, objetivo definido pelo mantenedor em 07/12/2026. Arquitetura detalhada proposta; nenhum APK ou API móvel implementado. Entrega posterior ao núcleo web, sem adiar os gates de integridade e recuperação.

O aplicativo nativo Kotlin, instalável como APK assinado, deve acessar a instância própria por LAN ou VPN gerenciada pelo operador, via HTTPS. Não é WebView, servidor móvel, VPN própria nem SaaS.

| ID | Requisito | Aceite |
| --- | --- | --- |
| MOB-01 | Interface nativa Kotlin, PT-BR, temas, navegação adaptativa e identidade coerente com web | Instalação em Android suportado, toque, teclado e TalkBack |
| MOB-02 | Configurar endereço HTTPS da instância e autenticar com a conta existente | LAN/VPN autorizadas, certificado inválido rejeitado, falha de conexão informada |
| MOB-03 | Consultar, criar, editar e organizar notas e conteúdo autorizado | API versionada, mesma ACL do servidor, HTTP 409, recuperação de rascunho e revogação testadas |
| MOB-04 | APK assinado, verificável e atualizável | CI de build/lint/teste, checksums, assinatura e upgrade; proteção da chave |
| MOB-05 | Proteger conteúdo e credenciais, sem nuvem/telemetria obrigatória | Testes de TLS, logs, armazenamento, logout e troca de instância |

## Arquitetura e segurança

O monólito Laravel continua fonte de verdade, com PostgreSQL e Markdown privados. Android usa API autenticada e versionada, nunca acessa diretamente banco, Redis ou volumes. VPN é externa (por exemplo WireGuard), administrada pelo operador; não substitui TLS, autenticação ou autorização. Acesso depende da disponibilidade do servidor e rede. Não expor portas automaticamente. Jetpack Compose, camadas UI/data, ViewModel, coroutines/Flow e Gradle são candidatos recomendados, sujeitos a ADR. Kotlin é requisito; minSdk, estrutura de repositório, autenticação móvel, ciclo de tokens, política de cache/rascunho e distribuição são decisões pendentes. Usar Android Keystore para chaves de proteção de credenciais e armazenamento mínimo; não persistir notas sem ADR de privacidade. Não desabilitar validação TLS. Offline, push e sincronização em segundo plano não são compromissos iniciais; sem dependência obrigatória de Google Play ou Firebase. Licença do cliente deve ser definida de forma compatível, mantendo AGPL-3.0-only do servidor.

## Sequência

Concluir integridade, backup/restore, contas/ACL e HTTPS no núcleo; aprovar ADR de API/autenticação móvel (não depende de n8n); implementar PoC nativa sintética; testar concorrência, perda de rede, isolamento, revogação, acessibilidade, instalação e upgrade; distribuir APK assinado apenas após gate próprio. Não exigir APK para homologar MVP web.

Referências internas: [regras](../REGRAS_DO_PRODUTO.md), [requisitos](../ESCOPO_E_REQUISITOS.md), [roadmap](../ROADMAP.md), [design](../DESIGN/PADROES_DE_INTERFACE.md), [contratos HTTP](../ARQUITETURA/CONTRATOS_HTTP_E_EVENTOS.md), [ADR 0003](../DECISOES/0003-api-e-eventos.md), [matriz de acesso](../SEGURANCA/MATRIZ_DE_ACESSO.md).

Fontes oficiais consultadas em 07/12/2026: [Kotlin-first](https://developer.android.com/kotlin/first), [arquitetura Android](https://developer.android.com/topic/architecture/recommendations), [segurança de rede](https://developer.android.com/privacy-and-security/security-config), [criptografia e Keystore](https://developer.android.com/privacy-and-security/cryptography), [assinatura APK](https://developer.android.com/studio/publish/app-signing).
