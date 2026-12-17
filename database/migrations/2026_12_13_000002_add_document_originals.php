<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notes', function (Blueprint $table): void {
            $table->char('original_sha256', 64)->nullable();
            $table->unsignedBigInteger('original_size')->nullable();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Restaure um backup pareado; não descarte os metadados de originais.');
    }
};
