<?php

use App\Http\Controllers\AccountAdminController;
use App\Http\Controllers\AccountSecurityController;
use App\Http\Controllers\SettingsController;
use App\Models\User;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\FirstSetupController;
use App\Http\Controllers\FolderController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\ProfileAvatarController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\NoteArchiveController;
use App\Http\Controllers\NoteHistoryController;
use App\Http\Controllers\LocalVaultImportController;
use App\Http\Controllers\KnowledgeController;
use App\Http\Controllers\MarkdownExportController;
use App\Http\Controllers\SharingController;
use App\Http\Controllers\SpaceController;
use App\Http\Controllers\VaultController;
use App\Http\Controllers\VaultTransferController;
use App\Http\Middleware\PreventPrivateResponseCaching;
use App\Http\Middleware\RequireActiveAccount;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::view('/recuperar', 'auth.recover');
    Route::post('/recuperar', [AccountSecurityController::class, 'recover'])->middleware('throttle:5,1,recover:');
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:5,1');
    Route::get('/inicializacao', [FirstSetupController::class, 'create'])->name('inicializacao');
    Route::post('/inicializacao', [FirstSetupController::class, 'store'])->middleware('throttle:5,1,setup:')->name('inicializacao.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')->name('logout');

Route::middleware(['auth', RequireActiveAccount::class])->group(function (): void {
    Route::view('/', 'app')->middleware(PreventPrivateResponseCaching::class)->name('app');
    Route::get('/profile/avatar', [ProfileAvatarController::class, 'show'])->middleware(PreventPrivateResponseCaching::class);
    Route::get('/groups/{group}/members/{account}/avatar', [ProfileAvatarController::class, 'member'])->whereNumber('group')->whereNumber('account')->middleware(PreventPrivateResponseCaching::class);


    Route::get('/vaults/{vault}/transfer', [VaultTransferController::class, 'create'])
        ->middleware(PreventPrivateResponseCaching::class)->name('vaults.transfer');
    Route::post('/vaults/{vault}/transfer', [VaultTransferController::class, 'store'])
        ->middleware([PreventPrivateResponseCaching::class, 'throttle:5,1'])->name('vaults.transfer.store');

    Route::prefix('vaults/{vault}/folders')->middleware([PreventPrivateResponseCaching::class, 'throttle:60,1'])->group(function (): void {
        Route::get('/', [FolderController::class, 'index'])->name('folders.index');
        Route::post('/', [FolderController::class, 'store'])->name('folders.store');
        Route::post('/rename-vault', [FolderController::class, 'renameVault'])->name('folders.rename-vault');
        Route::post('/{folder}/actions/{action}', [FolderController::class, 'action'])
            ->whereNumber('folder')->whereIn('action', ['rename', 'move', 'archive', 'restore'])->name('folders.action');
        Route::post('/notes/{note}/move', [FolderController::class, 'moveNote'])->defaults('action', 'move-note')->name('folders.note');
    });

    // Tráfego de anexos separado das operações do workspace; não remove rate limiting.
    Route::get('/vaults/{vault}/notes/{note}/image', [KnowledgeController::class, 'image'])
        ->middleware([PreventPrivateResponseCaching::class, 'throttle:240,1,cianita-image:'])->name('notes.image');

    Route::prefix('vaults/{vault}')->middleware([PreventPrivateResponseCaching::class, 'throttle:60,1'])->group(function (): void {
        Route::get('/sharing', [SharingController::class, 'index'])->name('sharing.index');
        Route::post('/sharing', [SharingController::class, 'store'])->name('sharing.store');
        Route::post('/sharing/{grant}/revoke', [SharingController::class, 'revoke'])->whereNumber('grant')->name('sharing.revoke');
        Route::post('/sharing/legacy/{member}/revoke', [SharingController::class, 'revokeLegacy'])->whereNumber('member')->name('sharing.legacy.revoke');
        Route::get('/export-markdown', MarkdownExportController::class)->middleware('throttle:5,1,export:')->name('notes.export');
        Route::get('/archive', [NoteArchiveController::class, 'index'])->name('archive.index');
        Route::post('/archive/{note}/restore', [NoteArchiveController::class, 'restore'])->name('archive.restore');
        Route::get('/notes/{note}/download', [KnowledgeController::class, 'download'])->name('notes.download');
    });

    Route::prefix('groups')->middleware([PreventPrivateResponseCaching::class, 'throttle:60,1'])->group(function (): void {
        Route::get('/', [GroupController::class, 'index'])->name('groups.index');
        Route::post('/', [GroupController::class, 'store'])->name('groups.store');
        Route::get('/{group}', [GroupController::class, 'show'])->whereNumber('group')->name('groups.show');
        Route::get('/{group}/inspect', [GroupController::class, 'inspect'])->whereNumber('group')->name('groups.inspect');
        Route::post('/{group}/actions/{action}', [GroupController::class, 'action'])
            ->whereNumber('group')->whereIn('action', ['rename', 'archive', 'restore', 'invite', 'respond', 'revoke-invite', 'remove', 'leave', 'change-role', 'transfer', 'associate'])->name('groups.action');
    });

    Route::prefix('admin')->middleware([PreventPrivateResponseCaching::class, 'throttle:30,1'])->group(function (): void {
        Route::get('/accounts', [AccountAdminController::class, 'index'])->name('admin.accounts');
        Route::post('/accounts', [AccountAdminController::class, 'store'])->name('admin.accounts.store');
        Route::put('/accounts/{account}', [AccountAdminController::class, 'update'])->whereNumber('account')->name('admin.accounts.update');
        Route::post('/accounts/{account}/deactivate', [AccountAdminController::class, 'deactivate'])->whereNumber('account')->name('admin.accounts.deactivate');
        Route::post('/accounts/{account}/reactivate', [AccountAdminController::class, 'reactivate'])->whereNumber('account')->name('admin.accounts.reactivate');
    });

    Route::prefix('api')->middleware(PreventPrivateResponseCaching::class)->group(function (): void {
        Route::get('/account/state', [AccountSecurityController::class, 'state'])->middleware('throttle:60,1,state:');
        Route::post('/account/password', [AccountSecurityController::class, 'password'])->middleware('throttle:5,1,change:');
        Route::post('/account/codes', [AccountSecurityController::class, 'codes'])->middleware('throttle:5,1,codes:');
        Route::prefix('settings')->middleware(['can:administer,'.User::class, 'throttle:60,1,settings:'])->group(function (): void {
            Route::get('/directory', [SettingsController::class, 'directory']);
            Route::post('/accounts', [SettingsController::class, 'save']);
            Route::put('/accounts/{account}', [SettingsController::class, 'save'])->whereNumber('account');
            Route::post('/accounts/{account}/{action}', [SettingsController::class, 'action'])
                ->whereNumber('account')->whereIn('action', ['codes', 'reset', 'delete', 'deactivate', 'reactivate'])->middleware('throttle:10,1,requests:');
            Route::post('/accounts/{account}/move', [SettingsController::class, 'move'])->whereNumber('account');
            Route::put('/groups/{group}', [SettingsController::class, 'group'])->whereNumber('group');
            Route::get('/mail', [SettingsController::class, 'mail']);
            Route::put('/mail', [SettingsController::class, 'mail'])->middleware('throttle:5,1,mail:');
            Route::post('/mail/test', [SettingsController::class, 'test'])->middleware('throttle:3,1,mail-test:');
        });
        Route::get('/settings/avatar/{account}', [ProfileAvatarController::class, 'admin'])->whereNumber('account')
            ->middleware(['can:administer,'.User::class, 'throttle:240,1,avatars:']);
        Route::post('/profile/avatar', [ProfileAvatarController::class, 'store'])->middleware('throttle:10,1');
        Route::delete('/profile/avatar', [ProfileAvatarController::class, 'destroy'])->middleware('throttle:10,1');
        Route::get('/admin/groups/{group}', [GroupController::class, 'inspect'])->whereNumber('group')->middleware('throttle:30,1');
        Route::prefix('groups')->middleware('throttle:60,1')->group(function (): void {
            Route::get('/', [GroupController::class, 'index']);
            Route::post('/', [GroupController::class, 'store']);
            Route::get('/{group}', [GroupController::class, 'show'])->whereNumber('group');
            Route::post('/{group}/actions/{action}', [GroupController::class, 'action'])
                ->whereNumber('group')->whereIn('action', ['rename', 'archive', 'restore', 'invite', 'respond', 'revoke-invite', 'remove', 'leave', 'change-role', 'transfer', 'associate']);
        });
        Route::prefix('vaults/{vault}/folders')->middleware('throttle:60,1')->group(function (): void {
            Route::get('/', [FolderController::class, 'index']);
            Route::post('/', [FolderController::class, 'store']);
            Route::post('/rename-vault', [FolderController::class, 'renameVault']);
            Route::post('/{folder}/actions/{action}', [FolderController::class, 'action'])
                ->whereNumber('folder')->whereIn('action', ['rename', 'move', 'archive', 'restore']);
            Route::post('/notes/{note}/move', [FolderController::class, 'moveNote'])->defaults('action', 'move-note');
        });
        Route::get('/space/trash', [SpaceController::class, 'trash'])->middleware('throttle:60,1');
        Route::post('/space/trash/empty', [SpaceController::class, 'emptyTrash'])->middleware('throttle:3,1,trash-empty:');
        Route::get('/space/usage', [SpaceController::class, 'usage'])->middleware('throttle:10,1');
        Route::get('/vaults', [VaultController::class, 'index']);
        Route::post('/vaults', [VaultController::class, 'store']);
        Route::delete('/vaults/{vault}', [VaultController::class, 'destroy'])->whereNumber('vault');
        Route::post('/vaults/{vault}/restore', [VaultController::class, 'restore'])->whereNumber('vault');
        Route::get('/transfers/progress', [\App\Http\Controllers\TransferHistoryController::class, 'progress'])->middleware('throttle:300,1,progress:');
        Route::post('/transfers/cancel', [\App\Http\Controllers\TransferHistoryController::class, 'cancel'])->middleware('throttle:120,1,cancel:');
        Route::get('/transfers', [\App\Http\Controllers\TransferHistoryController::class, 'index']);
        Route::post('/transfers', [\App\Http\Controllers\TransferHistoryController::class, 'store'])->middleware('throttle:120,1,transfers:');
        Route::post('/vaults/import', LocalVaultImportController::class)->middleware('throttle:3,1,cianita-import-plan:');
        Route::post('/vaults/{vault}/import-entry', [LocalVaultImportController::class, 'entry']);
        Route::post('/vaults/{vault}/notes/{note}/protection', \App\Http\Controllers\NoteProtectionController::class)->middleware('throttle:5,1,cianita-note-protection:');
        Route::get('/vaults/{vault}/notes/{note}/history/{revision?}', NoteHistoryController::class)->middleware('throttle:30,1');
        Route::post('/vaults/{vault}/search', [KnowledgeController::class, 'search'])->middleware('throttle:20,1');
        Route::get('/vaults/{vault}/graph', [KnowledgeController::class, 'graph'])->middleware('throttle:10,1');
        Route::get('/vaults/{vault}/notes/{note}/references', [KnowledgeController::class, 'references'])->middleware('throttle:10,1');
        Route::post('/vaults/{vault}/notes/{note}/preview', [KnowledgeController::class, 'preview'])->middleware('throttle:120,1,cianita-preview:');
        Route::get('/vaults/{vault}/notes', [NoteController::class, 'index']);
        Route::post('/vaults/{vault}/notes', [NoteController::class, 'store']);
        Route::get('/vaults/{vault}/notes/{note}', [NoteController::class, 'show']);
        Route::put('/vaults/{vault}/notes/{note}', [NoteController::class, 'update']);
        Route::delete('/vaults/{vault}/notes/{note}', [NoteController::class, 'destroy']);
        Route::post('/vaults/{vault}/notes/{note}/restore', [NoteController::class, 'restore']);
    });
});
