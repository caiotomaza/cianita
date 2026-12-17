<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('cianita:trash-purge', function (\App\Services\Notes\TrashRetention $trash) {
    if (! config('trash.auto_purge')) {
        $this->error('Limpeza física desabilitada; valide backup e restauração antes de habilitar.');
        return 1;
    }
    $result = $trash->purge();
    $this->info('Itens removidos: '.$result['removed'].'; operações adiadas: '.$result['deferred']);
    return $result['deferred'] > 0 ? 1 : 0;
})->purpose('Expira a lixeira e remove objetos conhecidos após commit');

// A execução destrutiva fica bloqueada até homologação de integração/restore.
if (config('trash.auto_purge')) {
    \Illuminate\Support\Facades\Schedule::command('cianita:trash-purge')->hourly()->withoutOverlapping();
}
