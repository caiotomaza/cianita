<?php

use App\Http\Controllers\AccountAdminController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\FolderController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\SharingController;
use App\Http\Controllers\VaultController;
use App\Http\Controllers\VaultTransferController;
use App\Http\Middleware\PreventPrivateResponseCaching;
use App\Http\Middleware\RequireActiveAccount;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:5,1');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')->name('logout');

Route::middleware(['auth', RequireActiveAccount::class])->group(function (): void {
    Route::view('/', 'app')->middleware(PreventPrivateResponseCaching::class)->name('app');

    Route::get('/vaults/{vault}/sharing/{folder?}', [SharingController::class, 'index'])
        ->whereNumber('folder')->middleware([PreventPrivateResponseCaching::class, 'throttle:30,1'])->name('vaults.sharing');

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

    Route::prefix('groups')->middleware([PreventPrivateResponseCaching::class, 'throttle:60,1'])->group(function (): void {
        Route::get('/', [GroupController::class, 'index'])->name('groups.index');
        Route::post('/', [GroupController::class, 'store'])->name('groups.store');
        Route::get('/{group}', [GroupController::class, 'show'])->whereNumber('group')->name('groups.show');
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
        Route::get('/vaults/{vault}/sharing/{folder?}', [SharingController::class, 'index'])->whereNumber('folder')->middleware('throttle:30,1');
        Route::get('/vaults', [VaultController::class, 'index']);
        Route::post('/vaults', [VaultController::class, 'store']);
        Route::get('/vaults/{vault}/notes', [NoteController::class, 'index']);
        Route::post('/vaults/{vault}/notes', [NoteController::class, 'store']);
        Route::get('/vaults/{vault}/notes/{note}', [NoteController::class, 'show']);
        Route::put('/vaults/{vault}/notes/{note}', [NoteController::class, 'update']);
        Route::delete('/vaults/{vault}/notes/{note}', [NoteController::class, 'destroy']);
        Route::post('/vaults/{vault}/notes/{note}/restore', [NoteController::class, 'restore']);
    });
});
