<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notes', function (Blueprint $table): void {
            $table->boolean('backup_lab_failure')->default(false);
        });

        throw new RuntimeException('Falha sintetica de migration.');
    }

    public function down(): void
    {
        // Fixture de falha transacional; nunca aplicada a um banco real.
    }
};
