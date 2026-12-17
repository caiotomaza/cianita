<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            // Cota de armazenamento em bytes (64 bits). Zero = ilimitado.
            $table->unsignedBigInteger('storage_limit_bytes')->default(0)->after('recovery_digests');
            // Consumo atual em bytes (64 bits), mantido pelo serviço de cotas.
            $table->unsignedBigInteger('storage_used_bytes')->default(0)->after('storage_limit_bytes');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['storage_limit_bytes', 'storage_used_bytes']);
        });
    }
};
