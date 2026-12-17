<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Os vínculos diretos históricos continuam na tabela original: não
        // copiar nem criar uma segunda concessão que sobreviva à revogação.
        Schema::create('acl_grants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vault_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('folder_id')->nullable();
            $table->foreign(['vault_id', 'folder_id'])->references(['vault_id', 'id'])->on('folders')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('group_id')->nullable()->constrained('knowledge_groups')->restrictOnDelete();
            $table->foreignId('issuer_id')->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('delegated_from_id')->nullable();
            $table->unique(['vault_id', 'id']);
            $table->foreign(['vault_id', 'delegated_from_id'])->references(['vault_id', 'id'])->on('acl_grants')->restrictOnDelete();
            $table->enum('role', ['viewer', 'editor', 'admin']);
            $table->boolean('allow_import')->default(false);
            $table->boolean('allow_export')->default(false);
            $table->boolean('allow_share')->default(false);
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->index(['vault_id', 'folder_id', 'revoked_at']);
            $table->index(['user_id', 'revoked_at']);
            $table->index(['group_id', 'revoked_at']);
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared(<<<'SQL'
                ALTER TABLE acl_grants ADD CONSTRAINT acl_principal CHECK ((user_id IS NULL) <> (group_id IS NULL));
                ALTER TABLE acl_grants ADD CONSTRAINT acl_delegated CHECK (
                    (role = 'admin' OR NOT (allow_import OR allow_export OR allow_share))
                    AND (folder_id IS NULL OR NOT allow_export)
                    AND (user_id IS NULL OR user_id <> issuer_id)
                    AND (delegated_from_id IS NULL OR (delegated_from_id <> id AND NOT allow_share))
                );
                CREATE FUNCTION cianita_acl_serial() RETURNS trigger LANGUAGE plpgsql AS $$
                BEGIN
                    PERFORM pg_advisory_xact_lock(2147439121);
                    RETURN NULL;
                END;
                $$;
                CREATE TRIGGER acl_grant_serial BEFORE INSERT OR UPDATE OR DELETE ON acl_grants
                    FOR EACH STATEMENT EXECUTE FUNCTION cianita_acl_serial();
                CREATE TRIGGER acl_group_membership_serial BEFORE INSERT OR UPDATE OR DELETE ON group_memberships
                    FOR EACH STATEMENT EXECUTE FUNCTION cianita_acl_serial();
                CREATE TRIGGER acl_group_serial BEFORE UPDATE ON knowledge_groups
                    FOR EACH STATEMENT EXECUTE FUNCTION cianita_acl_serial();
                CREATE FUNCTION cianita_acl_epoch() RETURNS trigger LANGUAGE plpgsql AS $$
                BEGIN
                    IF TG_TABLE_NAME = 'acl_grants' THEN
                        IF TG_OP = 'DELETE' THEN
                            UPDATE vaults SET authorization_epoch = authorization_epoch + 1 WHERE id = OLD.vault_id;
                        ELSE
                            IF TG_OP = 'UPDATE' AND OLD.vault_id <> NEW.vault_id THEN
                                RAISE EXCEPTION 'Escopo de concessão imutável' USING ERRCODE = '23514';
                            END IF;
                            UPDATE vaults SET authorization_epoch = authorization_epoch + 1 WHERE id = NEW.vault_id;
                        END IF;
                    ELSIF TG_TABLE_NAME = 'group_memberships' THEN
                        IF TG_OP <> 'INSERT' THEN
                            IF TG_OP = 'DELETE' OR (OLD.membership_active AND NOT NEW.membership_active) OR OLD.user_id <> NEW.user_id OR OLD.group_id <> NEW.group_id THEN
                                UPDATE acl_grants SET revoked_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                                WHERE revoked_at IS NULL AND issuer_id = OLD.user_id AND delegated_from_id IN (
                                    SELECT id FROM acl_grants WHERE group_id = OLD.group_id
                                );
                            END IF;
                        END IF;
                        UPDATE vaults SET authorization_epoch = authorization_epoch + 1 WHERE id IN (
                            SELECT vault_id FROM acl_grants WHERE group_id IN (
                                CASE WHEN TG_OP <> 'INSERT' THEN OLD.group_id ELSE NULL END,
                                CASE WHEN TG_OP <> 'DELETE' THEN NEW.group_id ELSE NULL END
                            ) AND revoked_at IS NULL
                        );
                    ELSE
                        IF OLD.archived_at IS DISTINCT FROM NEW.archived_at THEN
                            IF NEW.archived_at IS NOT NULL THEN
                                UPDATE acl_grants SET revoked_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                                WHERE revoked_at IS NULL AND (group_id = NEW.id OR delegated_from_id IN (
                                    SELECT id FROM acl_grants WHERE group_id = NEW.id
                                ));
                            END IF;
                            UPDATE vaults SET authorization_epoch = authorization_epoch + 1 WHERE id IN (
                                SELECT vault_id FROM acl_grants WHERE group_id = NEW.id AND revoked_at IS NULL
                            );
                        END IF;
                    END IF;
                    RETURN NULL;
                END;
                $$;
                CREATE TRIGGER acl_grant_epoch AFTER INSERT OR UPDATE OR DELETE ON acl_grants
                    FOR EACH ROW EXECUTE FUNCTION cianita_acl_epoch();
                CREATE TRIGGER acl_group_membership_epoch AFTER INSERT OR UPDATE OR DELETE ON group_memberships
                    FOR EACH ROW EXECUTE FUNCTION cianita_acl_epoch();
                CREATE TRIGGER acl_group_epoch AFTER UPDATE ON knowledge_groups
                    FOR EACH ROW EXECUTE FUNCTION cianita_acl_epoch();
                SQL);
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Reversão da ACL exige snapshot pareado; não descartar concessões.');
    }
};
