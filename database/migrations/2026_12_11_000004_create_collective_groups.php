<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });
        Schema::create('collective_spaces', function (Blueprint $table): void {
            $table->foreignId('group_id')->primary()->constrained('knowledge_groups')->restrictOnDelete();
        });
        Schema::create('group_memberships', function (Blueprint $table): void {
            $table->foreignId('group_id')->constrained('knowledge_groups')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->enum('role', ['owner', 'manager', 'member']);
            $table->boolean('membership_active')->default(true);
            $table->timestamps();
            $table->primary(['group_id', 'user_id']);
            $table->index(['user_id', 'membership_active']);
        });
        DB::statement("CREATE UNIQUE INDEX group_single_owner ON group_memberships (group_id) WHERE role = 'owner' AND membership_active");
        Schema::create('group_invitations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('group_id')->constrained('knowledge_groups')->restrictOnDelete();
            $table->foreignId('recipient_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('sender_id')->constrained('users')->restrictOnDelete();
            $table->enum('state', ['pending', 'accepted', 'declined', 'expired', 'revoked']);
            $table->timestamp('expires_at');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['recipient_id', 'state']);
            $table->unique(['id', 'group_id']);
        });
        DB::statement("CREATE UNIQUE INDEX group_pending_invitation ON group_invitations (group_id, recipient_id) WHERE state = 'pending'");
        Schema::create('group_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('group_id')->constrained('knowledge_groups')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('target_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->uuid('invitation_id')->nullable();
            $table->foreign(['invitation_id', 'group_id'])->references(['id', 'group_id'])->on('group_invitations')->restrictOnDelete();
            $table->string('action', 40);
            $table->timestamp('created_at');
            $table->index(['group_id', 'id']);
        });
        Schema::table('vaults', function (Blueprint $table): void {
            $table->foreignId('collective_space_id')->nullable()->constrained('collective_spaces', 'group_id')->restrictOnDelete();
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared(<<<'SQL'
                ALTER TABLE group_memberships ADD CONSTRAINT group_owner_active CHECK (role <> 'owner' OR membership_active);
                ALTER TABLE group_invitations ADD CONSTRAINT group_invitation_resolution CHECK (
                    (state = 'pending' AND resolved_at IS NULL) OR
                    (state <> 'pending' AND resolved_at IS NOT NULL)
                );
                ALTER TABLE group_invitations ADD CONSTRAINT group_invitation_distinct_accounts CHECK (sender_id <> recipient_id);
                CREATE FUNCTION cianita_check_group(gid bigint) RETURNS void LANGUAGE plpgsql AS $$
                BEGIN
                    PERFORM 1 FROM knowledge_groups WHERE id = gid FOR UPDATE;
                    IF NOT FOUND THEN
                        RETURN;
                    END IF;
                    PERFORM u.id FROM users u JOIN group_memberships m ON m.user_id = u.id
                        WHERE m.group_id = gid AND m.membership_active ORDER BY u.id FOR SHARE OF u;
                    IF NOT EXISTS (SELECT 1 FROM collective_spaces WHERE group_id = gid)
                       OR (SELECT count(*) FROM group_memberships m JOIN users u ON u.id = m.user_id
                           WHERE m.group_id = gid AND m.role = 'owner' AND m.membership_active AND u.is_active) <> 1
                       OR EXISTS (SELECT 1 FROM group_memberships m JOIN users u ON u.id = m.user_id
                           WHERE m.group_id = gid AND m.membership_active AND NOT u.is_active) THEN
                        RAISE EXCEPTION 'Invariante de espaço ou titularidade de grupo' USING ERRCODE = '23514';
                    END IF;
                END;
                $$;
                CREATE FUNCTION cianita_group_validate() RETURNS trigger LANGUAGE plpgsql AS $$
                DECLARE gid bigint;
                BEGIN
                    IF TG_TABLE_NAME = 'users' THEN
                        FOR gid IN SELECT DISTINCT group_id FROM group_memberships WHERE user_id = NEW.id ORDER BY group_id LOOP
                            PERFORM cianita_check_group(gid);
                        END LOOP;
                    ELSIF TG_TABLE_NAME = 'knowledge_groups' THEN
                        PERFORM cianita_check_group(NEW.id);
                    ELSE
                        IF TG_OP <> 'DELETE' THEN
                            PERFORM cianita_check_group(NEW.group_id);
                        END IF;
                        IF TG_OP <> 'INSERT' THEN
                            PERFORM cianita_check_group(OLD.group_id);
                        END IF;
                    END IF;
                    RETURN NULL;
                END;
                $$;
                CREATE CONSTRAINT TRIGGER group_requires_space_owner AFTER INSERT OR UPDATE ON knowledge_groups
                    DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION cianita_group_validate();
                CREATE CONSTRAINT TRIGGER space_requires_group_owner AFTER INSERT OR UPDATE OR DELETE ON collective_spaces
                    DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION cianita_group_validate();
                CREATE CONSTRAINT TRIGGER membership_requires_active_owner AFTER INSERT OR UPDATE OR DELETE ON group_memberships
                    DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION cianita_group_validate();
                CREATE CONSTRAINT TRIGGER account_requires_group_successor AFTER UPDATE ON users
                    DEFERRABLE INITIALLY DEFERRED FOR EACH ROW WHEN (OLD.is_active IS DISTINCT FROM NEW.is_active)
                    EXECUTE FUNCTION cianita_group_validate();
                SQL);
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Reversão de grupos exige restore pareado; não descartar vínculos ou acervos.');
    }
};
