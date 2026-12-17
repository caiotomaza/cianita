<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vaults', function (Blueprint $table): void {
            $table->softDeletes();
            $table->timestamp('purged_at')->nullable();
            $table->index('deleted_at');
        });
        Schema::table('folders', function (Blueprint $table): void {
            $table->uuid('trash_batch')->nullable()->index();
        });
        Schema::table('notes', function (Blueprint $table): void {
            $table->uuid('trash_batch')->nullable()->index();
        });
        // A política anterior não tinha expiração; conceder novo prazo aos itens já expirados.
        $cutoff = now()->subDays(30);
        DB::table('notes')->whereNotNull('deleted_at')->where('deleted_at', '<=', $cutoff)->update(['deleted_at' => now()]);
        DB::table('folders')->whereNotNull('archived_at')->where('archived_at', '<=', $cutoff)->update(['archived_at' => now()]);
        Schema::create('trash_file_cleanup', function (Blueprint $table): void {
            $table->string('path', 255)->primary();
            $table->char('sha256', 64)->nullable();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Reversão exige restauração pareada; não descarte estado da lixeira.');
    }
};
