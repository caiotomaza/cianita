<?php

$versionFile = base_path('VERSAO_LOCAL.txt');

return [
    'version' => is_file($versionFile) ? trim((string) file_get_contents($versionFile)) : '',
    'local_lab' => (bool) env('CIANITA_LOCAL_LAB', false),
    'feedback' => 'caiotomazas@proton.me',
    'storage_limit_gb' => (int) env('CIANITA_STORAGE_LIMIT_GB', 0),
    'website_url' => 'https://caiotomaza.github.io/projetos/cianita/',
    'repository_url' => 'https://github.com/caiotomaza/cianita',
];
