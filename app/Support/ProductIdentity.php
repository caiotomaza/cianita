<?php

namespace App\Support;

final class ProductIdentity
{
    public static function presentation(): array
    {
        $version = (string) config('cianita.version');
        $revision = preg_match('/^cianita-local-\d{4}-\d{2}-\d{2}-r(\d+)$/D', $version, $match)
            ? 'R'.$match[1]
            : 'Versão não identificada';
        $environment = config('cianita.local_lab') ? 'Desenvolvimento' : match (config('app.env')) {
            'local', 'development', 'dev' => 'Desenvolvimento',
            'testing' => 'Testes',
            'staging', 'homologation' => 'Homologação',
            'production' => 'Produção',
            default => 'Ambiente não identificado',
        };

        return [
            'revisionLabel' => $revision,
            'environmentLabel' => $environment,
            'websiteUrl' => config('cianita.website_url'),
            'websiteLabel' => 'Site da Cianita',
            'repositoryUrl' => config('cianita.repository_url'),
        ];
    }
}
