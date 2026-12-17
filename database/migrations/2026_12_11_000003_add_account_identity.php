<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('LOCK TABLE users, vaults IN ACCESS EXCLUSIVE MODE');
        }
        if (DB::table('users')->selectRaw('lower(trim(email)) AS normalized')->groupByRaw('lower(trim(email))')->havingRaw('count(*) > 1')->exists()) {
            throw new RuntimeException('Identidades duplicadas; investigar antes da migração.');
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('is_active')->default(true);
            $table->boolean('is_instance_admin')->default(false);
            $table->unsignedBigInteger('credential_epoch')->default(0);
        });
        DB::statement('CREATE UNIQUE INDEX users_email_normalized_unique ON users (lower(trim(email)))');
        Schema::create('personal_spaces', function (Blueprint $table): void {
            $table->foreignId('user_id')->primary()->constrained('users')->restrictOnDelete();
        });
        DB::statement('INSERT INTO personal_spaces (user_id) SELECT id FROM users');
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared(<<<'SQL'
                CREATE FUNCTION cianita_personal_space() RETURNS trigger LANGUAGE plpgsql AS $$
                BEGIN
                    INSERT INTO personal_spaces (user_id) VALUES (NEW.id);
                    RETURN NEW;
                END;
                $$;
                CREATE TRIGGER identity_personal_space AFTER INSERT ON users
                    FOR EACH ROW EXECUTE FUNCTION cianita_personal_space();
                ALTER TABLE users ADD CONSTRAINT identity_epoch_check CHECK (credential_epoch >= 0);
                ALTER TABLE vaults DROP CONSTRAINT vaults_owner_id_foreign;
                ALTER TABLE vaults ADD CONSTRAINT vaults_owner_id_foreign
                    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE RESTRICT;
                SQL);
        } else {
            DB::unprepared('CREATE TRIGGER identity_personal_space AFTER INSERT ON users BEGIN INSERT INTO personal_spaces (user_id) VALUES (NEW.id); END');
        }
        // Sessões antigas não têm geração de credencial.
        DB::table('sessions')->delete();
        DB::table('password_reset_tokens')->delete();
    }

    public function down(): void
    {
        throw new RuntimeException('Reversão exige restore pareado; não descartar identidade ou autoria.');
    }
};
