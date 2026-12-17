<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notes', function (Blueprint $table): void {
            $table->boolean('edit_locked')->default(false);
            $table->boolean('password_locked')->default(false);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Restaure um backup pareado; não descarte proteções de notas.');
    }
};
