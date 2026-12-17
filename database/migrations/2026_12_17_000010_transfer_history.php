<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('instance_mail', function (Blueprint $table): void {
            $table->string('feedback')->nullable()->change();
        });
        Schema::create('transfer_history', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('operation');
            $table->text('payload');
            $table->unique(['user_id', 'operation']);
            $table->index(['user_id', 'id']);
        });
    }
};
