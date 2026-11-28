# Código e dependências de terceiros

A base Laravel da Cianita foi preparada a partir do esqueleto oficial [laravel/laravel](https://github.com/laravel/laravel) (branch 13.x, consultada em 2026-11-15), disponível sob licença MIT, e depois modificada e ampliada para este projeto.

As bibliotecas PHP e JavaScript utilizadas são distribuídas conforme as respectivas licenças dos pacotes. Consulte os arquivos de licença incluídos nas dependências instaladas e seus repositórios originais. `composer.lock` e `package-lock.json` registram as versões resolvidas, mas **não substituem** os avisos/licenças dos terceiros; preservá-los no pacote distribuído e conferir alterações antes de atualizar.

Esta atribuição não substitui a licença AGPL-3.0 já existente na raiz da Cianita. Nenhuma marca ou identidade visual do projeto Obsidian é incorporada.

## PDF.js — ensaio não distribuído
PDF.js v6.5.438, Mozilla Foundation e contribuidores, Apache-2.0 ([licença upstream](https://github.com/mozilla/pdf.js/blob/v6.5.438/LICENSE), [release](https://github.com/mozilla/pdf.js/releases/tag/v6.5.438)). Distribuição oficial fixada por SHA-256 na PoC da CI, não incorporada ao app nem versionada. Preservar avisos/licenças do pacote e dependências quando houver adoção; sem mudança de AGPL-3.0-only. Ver [ADR 0008](DECISOES/0008-previews-isolados.md).

## LibreOffice e fontes — laboratório não distribuído
LibreOffice Writer, The Document Foundation e contribuidores, [licenças upstream](https://www.libreoffice.org/licenses/) (MPL-2.0, contribuições MPL/LGPLv3+ e componentes de terceiros com termos próprios). Pacotes Debian autenticados no build de CI; fontes Liberation e Poppler usados no ensaio, avisos dos pacotes preservados na imagem descartável. Sem distribuição no runtime Cianita, sem alteração AGPL-3.0-only; antes da adoção conferir versões, licenças transitivas e SBOM. Ver [ADR 0008](DECISOES/0008-previews-isolados.md).
