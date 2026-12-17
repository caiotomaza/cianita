<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->timestampTz('last_login_at')->nullable();
            $table->boolean('password_required')->default(false);
            $table->boolean('codes_requested')->default(true);
            $table->text('recovery_digests')->nullable();
            $table->timestampTz('removed_at')->nullable();
        });
        Schema::table('group_memberships', function (Blueprint $table): void {
            $table->boolean('co_admin')->default(false);
        });
        Schema::create('instance_mail', function (Blueprint $table): void {
            $table->integer('id')->primary();
            $table->string('sender')->nullable();
            $table->text('secret')->nullable();
            $table->string('feedback');
            $table->boolean('enabled');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Restaurar o conjunto pareado para preservar as credenciais e os vínculos.');
    }
};
