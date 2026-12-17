<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('folders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vault_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('name', 240);
            $table->string('name_key', 64);
            $table->unsignedInteger('version')->default(1);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->unique(['vault_id', 'id']);
            $table->foreign(['vault_id', 'parent_id'])->references(['vault_id', 'id'])->on('folders')->restrictOnDelete();
            $table->unique(['vault_id', 'parent_id', 'name_key']);
        });
        DB::statement('CREATE UNIQUE INDEX folder_root_name_unique ON folders (vault_id, name_key) WHERE parent_id IS NULL');
        Schema::table('notes', function (Blueprint $table): void {
            $table->unsignedBigInteger('folder_id')->nullable();
            $table->index(['vault_id', 'folder_id']);
            $table->foreign(['vault_id', 'folder_id'])->references(['vault_id', 'id'])->on('folders')->restrictOnDelete();
        });
        Schema::table('vaults', function (Blueprint $table): void {
            $table->unsignedBigInteger('tree_version')->default(0);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared(<<<'SQL'
                ALTER TABLE folders ADD CONSTRAINT folder_version_positive CHECK (version > 0);
                ALTER TABLE folders ADD CONSTRAINT folder_name_key_format CHECK (name_key ~ '^[0-9a-f]{64}$');
                ALTER TABLE folders ADD CONSTRAINT folder_not_own_parent CHECK (parent_id IS NULL OR parent_id <> id);
                ALTER TABLE vaults ADD CONSTRAINT tree_version_nonnegative CHECK (tree_version >= 0);
                CREATE FUNCTION cianita_tree_lock() RETURNS trigger LANGUAGE plpgsql AS $$
                BEGIN
                    IF TG_OP = 'UPDATE' AND OLD.vault_id <> NEW.vault_id THEN
                        RAISE EXCEPTION 'Escopo da árvore imutável' USING ERRCODE = '23514';
                    END IF;
                    PERFORM id FROM vaults WHERE id = NEW.vault_id FOR UPDATE;
                    RETURN NEW;
                END;
                $$;
                CREATE TRIGGER tree_folder_lock BEFORE INSERT OR UPDATE ON folders
                    FOR EACH ROW EXECUTE FUNCTION cianita_tree_lock();
                CREATE TRIGGER tree_note_lock BEFORE INSERT OR UPDATE OF folder_id, vault_id, deleted_at ON notes
                    FOR EACH ROW EXECUTE FUNCTION cianita_tree_lock();
                CREATE FUNCTION cianita_tree_validate() RETURNS trigger LANGUAGE plpgsql AS $$
                BEGIN
                    IF EXISTS (
                        WITH RECURSIVE ancestry(origin, ancestor) AS (
                            SELECT id, parent_id FROM folders WHERE vault_id = NEW.vault_id AND parent_id IS NOT NULL
                            UNION
                            SELECT a.origin, f.parent_id FROM ancestry a JOIN folders f
                                ON f.vault_id = NEW.vault_id AND f.id = a.ancestor WHERE f.parent_id IS NOT NULL
                        )
                        SELECT 1 FROM ancestry WHERE origin = ancestor
                    ) OR EXISTS (
                        SELECT 1 FROM folders f JOIN folders p ON p.vault_id = f.vault_id AND p.id = f.parent_id
                        WHERE f.vault_id = NEW.vault_id AND f.archived_at IS NULL AND p.archived_at IS NOT NULL
                    ) OR EXISTS (
                        SELECT 1 FROM notes n JOIN folders f ON f.vault_id = n.vault_id AND f.id = n.folder_id
                        WHERE n.vault_id = NEW.vault_id AND n.deleted_at IS NULL AND f.archived_at IS NOT NULL
                    ) THEN
                        RAISE EXCEPTION 'Árvore lógica inconsistente' USING ERRCODE = '23514';
                    END IF;
                    RETURN NULL;
                END;
                $$;
                CREATE CONSTRAINT TRIGGER tree_folder_validate AFTER INSERT OR UPDATE ON folders
                    DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION cianita_tree_validate();
                CREATE CONSTRAINT TRIGGER tree_note_validate AFTER INSERT OR UPDATE OF folder_id, vault_id, deleted_at ON notes
                    DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION cianita_tree_validate();
                SQL);
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Reversão da árvore exige restore pareado; preservar vínculos e conteúdo.');
    }
};
