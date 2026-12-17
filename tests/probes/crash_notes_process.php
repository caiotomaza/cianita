<?php

/**
 * Ensaio isolado de SIGKILL com PostgreSQL real e Markdown no disco privado.
 *
 * Não é teste PHPUnit. Só executa em CI com banco de testes local e chave
 * explícita; não pode limpar ou alterar volumes de instâncias do operador.
 */
use App\Models\Note;
use App\Models\NoteRevision;
use App\Models\User;
use App\Models\Vault;
use App\Services\Notes\NoteWriteService;
use App\Services\Notes\StorageQuotaService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpException;

require dirname(__DIR__, 2).'/vendor/autoload.php';

$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$db = (string) config('database.connections.pgsql.database');
if (
    getenv('CI') !== 'true'
    || getenv('CIANITA_CRASH_TEST') !== '1'
    || ! app()->environment('testing')
    || config('database.default') !== 'pgsql'
    || ! str_ends_with($db, '_test')
    || config('database.connections.pgsql.host') !== '127.0.0.1'
    || ! extension_loaded('pcntl')
    || ! extension_loaded('posix')
) {
    fwrite(STDERR, "BLOQUEADO: ensaio SIGKILL exige CI, PostgreSQL local isolado e pcntl/posix.\n");
    exit(2);
}

function requireState(bool $valid, string $context): void
{
    if (! $valid) {
        throw new RuntimeException('Invariante falhou em '.$context);
    }
}

function fixture(string $suffix): array
{
    $user = User::factory()->create();
    $vault = Vault::query()->create(['name' => 'SIGKILL '.$suffix, 'owner_id' => $user->getKey()]);

    return [$vault, new NoteWriteService(new StorageQuotaService())];
}

function killedAt(string $point, Closure $operation): void
{
    // Conexões herdadas pelo fork podem corromper o protocolo PostgreSQL.
    DB::disconnect('pgsql');
    $pid = pcntl_fork();
    requireState($pid !== -1, 'fork');

    if ($pid === 0) {
        DB::purge('pgsql');
        try {
            $writer = new NoteWriteService(new StorageQuotaService(), static function (string $event) use ($point): void {
                if ($event === $point) {
                    posix_kill(getmypid(), SIGKILL);
                    exit(31);
                }
            });
            $operation($writer);
            exit(32);
        } catch (Throwable $error) {
            fwrite(STDERR, "Filho encerrou sem atingir ponto de corte.\n");
            exit(33);
        }
    }

    requireState(pcntl_waitpid($pid, $status) === $pid, 'waitpid');
    DB::purge('pgsql');
    requireState(pcntl_wifsignaled($status) && pcntl_wtermsig($status) === SIGKILL, $point);
}

function testNewNoteCut(): void
{
    [$vault, $writer] = fixture('create');
    killedAt('after_file_write', static function (NoteWriteService $writer) use ($vault): void {
        $writer->write($vault, null, 'Criada no ensaio', 'Corpo sintético de criação', null, User::findOrFail($vault->owner_id));
    });

    $note = Note::query()->where('vault_id', $vault->getKey())->firstOrFail();
    requireState($note->version === 0 && $note->revision_id === null, 'criacao preparada');
    $pending = NoteRevision::query()->where('note_id', $note->getKey())->where('status', 'prepared')->firstOrFail();
    requireState(Storage::disk('local')->exists($pending->storagePath()), 'novo objeto presente');
    $writer->finalize($pending);
    $writer->finalize($pending); // Idempotência após confirmação.
    requireState(Note::findOrFail($note->getKey())->version === 1, 'criacao confirmada');
    requireState($writer->read(Note::findOrFail($note->getKey())) === 'Corpo sintético de criação', 'leitura nova');
}

function testUpdateCut(string $point): void
{
    [$vault, $writer] = fixture($point);
    $note = $writer->write($vault, null, 'Original', 'Corpo sintético original', null, User::findOrFail($vault->owner_id));
    $oldPath = $note->revision->storagePath();
    $id = $note->getKey();

    killedAt($point, static function (NoteWriteService $writer) use ($vault, $id): void {
        $writer->write(
            $vault, Note::findOrFail($id),
            'Atualizada', 'Corpo sintético atualizado', 1, User::findOrFail($vault->owner_id),
        );
    });

    $current = Note::findOrFail($id);
    requireState(Storage::disk('local')->get($oldPath) === 'Corpo sintético original', 'versao anterior preservada');

    if ($point === 'after_commit') {
        requireState($current->version === 2, 'commit duravel apos morte do processo');
        requireState(
            $writer->read($current) === 'Corpo sintético atualizado',
            'resposta perdida sem perda de commit',
        );

        return;
    }

    requireState($current->version === 1, 'referencia ainda antiga');
    $pending = NoteRevision::query()->where('note_id', $id)->where('status', 'prepared')->firstOrFail();

    if ($point === 'before_file_write') {
        requireState(! Storage::disk('local')->exists($pending->storagePath()), 'objeto ausente');

        try {
            $writer->finalize($pending);
            throw new RuntimeException('Reconciliação confirmou objeto ausente.');
        } catch (HttpException $error) {
            requireState($error->getStatusCode() === 503, 'falha explicita por objeto ausente');
        }
        requireState(Note::findOrFail($id)->version === 1, 'arquivo ausente nao promove');

        return;
    }

    requireState(Storage::disk('local')->exists($pending->storagePath()), 'objeto de revisao preservado');
    $writer->finalize($pending);
    $writer->finalize($pending);
    requireState(Note::findOrFail($id)->version === 2, 'reconciliacao idempotente');
    requireState(
        $writer->read(Note::findOrFail($id)) === 'Corpo sintético atualizado',
        'leitura reconciliada',
    );
}

function testConcurrentEditors(): void
{
    [$vault, $writer] = fixture('two-editors');
    $note = $writer->write($vault, null, 'Original', 'Versão inicial concorrente', null, User::findOrFail($vault->owner_id));
    $id = $note->getKey();

    DB::disconnect('pgsql');
    $children = [];
    $signals = [];

    foreach (['A', 'B'] as $editor) {
        $pipes = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0);
        requireState(is_array($pipes), 'synchronization pipes');

        $pid = pcntl_fork();
        requireState($pid !== -1, 'concurrent fork');

        if ($pid === 0) {
            fclose($pipes[0]);
            fread($pipes[1], 1);
            fclose($pipes[1]);
            DB::purge('pgsql');

            try {
                (new NoteWriteService(new StorageQuotaService()))->write(
                    $vault, Note::findOrFail($id),
                    'Editor '.$editor, 'Corpo sintético do editor '.$editor, 1, User::findOrFail($vault->owner_id),
                );
                exit(0);
            } catch (HttpException $error) {
                exit($error->getStatusCode() === 409 ? 9 : 41);
            } catch (Throwable $error) {
                exit(42);
            }
        }

        fclose($pipes[1]);
        $children[] = $pid;
        $signals[] = $pipes[0];
    }

    foreach ($signals as $signal) {
        fwrite($signal, 'x');
        fclose($signal);
    }

    $codes = [];
    foreach ($children as $pid) {
        requireState(pcntl_waitpid($pid, $status) === $pid, 'concurrent waitpid');
        requireState(pcntl_wifexited($status), 'concurrent child exit');
        $codes[] = pcntl_wexitstatus($status);
    }

    DB::purge('pgsql');
    sort($codes);
    requireState($codes === [0, 9], 'exatamente uma edicao e um conflito 409');
    $current = Note::findOrFail($id);
    requireState($current->version === 2, 'versao publica apos disputa');
    requireState(
        NoteRevision::query()->where('note_id', $id)->where('status', 'committed')->count() === 2,
        'duas revisoes confirmadas: original e vencedora',
    );
    requireState(
        ! NoteRevision::query()->where('note_id', $id)->where('status', 'prepared')->exists(),
        'nenhuma operacao preparada apos disputa',
    );
    requireState(
        in_array($writer->read($current), [
            'Corpo sintético do editor A', 'Corpo sintético do editor B',
        ], true),
        'conteudo vencedor integro',
    );
}

function testRevocationBetweenPrepareAndPublication(): void
{
    [$vault, $writer] = fixture('revocation');
    $owner = User::findOrFail($vault->owner_id);
    $actor = User::factory()->create();
    $vault->members()->attach($actor->id, ['role' => 'editor']);
    $note = $writer->write($vault, null, 'Original', 'Anterior', null, $owner);
    // Outra conexão/processo confirma revoke/regrant após PREPARED.
    DB::disconnect('pgsql');
    $pid = pcntl_fork();
    requireState($pid !== -1, 'revocation fork');
    if ($pid === 0) {
        DB::purge('pgsql');
        try {
            (new NoteWriteService(new StorageQuotaService(), static function (string $event): void {
                if ($event === 'after_prepare') {
                    posix_kill(getmypid(), SIGKILL);
                }
            }))->write($vault, Note::findOrFail($note->id), 'Tentativa', 'Nao publicar', 1, $actor);
            exit(43);
        } catch (Throwable $error) {
            exit(44);
        }
    }
    requireState(pcntl_waitpid($pid, $status) === $pid && pcntl_wifsignaled($status), 'prepared interrompido');
    DB::purge('pgsql');
    $pending = NoteRevision::query()->where('note_id', $note->id)->where('status', 'prepared')->firstOrFail();
    $vault->members()->detach($actor->id);
    $vault->members()->attach($actor->id, ['role' => 'editor']);
    try {
        $writer->finalize($pending);
        throw new RuntimeException('Grant novo reativou operacao antiga.');
    } catch (HttpException $error) {
        requireState($error->getStatusCode() === 409, 'epoch invalida prepared');
    }
    $writer->abortPrepared($pending, 'actor_revoked');
    $writer->abortPrepared($pending, 'actor_revoked');
    requireState($writer->read(Note::findOrFail($note->id)) === 'Anterior', 'conteudo anterior preservado');
    $writer->write($vault, Note::findOrFail($note->id), 'Novo', 'Autorizado', 1, $actor);
    requireState(Note::findOrFail($note->id)->version === 2, 'aborto desbloqueia nova edicao');
}

function testRevocationLockDuringPublication(): void
{
    [$vault, $writer] = fixture('lock-revocation');
    $owner = User::findOrFail($vault->owner_id);
    $actor = User::factory()->create();
    $vault->members()->attach($actor->id, ['role' => 'editor']);
    $note = $writer->write($vault, null, 'Original', 'Anterior', null, $owner);
    config(['database.connections.journal_second' => config('database.connections.pgsql')]);
    $second = DB::connection('journal_second');
    $second->statement("SET lock_timeout = '300ms'");
    $blocked = false;
    $contended = new NoteWriteService(new StorageQuotaService(), static function (string $point) use ($second, $vault, $actor, &$blocked): void {
        if ($point !== 'after_file_write') {
            return;
        }
        try {
            $second->table('vault_user')->where('vault_id', $vault->id)->where('user_id', $actor->id)->delete();
        } catch (QueryException $error) {
            requireState($error->getCode() === '55P03', 'revogacao concorrente bloqueada');
            $blocked = true;
        }
    });
    $contended->write($vault, $note, 'Publicada', 'Antes da revogacao', 1, $actor);
    requireState($blocked, 'lock de vault protege publicacao');
    requireState($second->table('vault_user')->where('vault_id', $vault->id)->where('user_id', $actor->id)->delete() === 1, 'revogacao confirma depois da publicacao');
    try {
        $writer->write($vault, Note::findOrFail($note->id), 'Negada', 'Nao publicar', 2, $actor);
        throw new RuntimeException('Ator revogado escreveu.');
    } catch (HttpException $error) {
        requireState($error->getStatusCode() === 403, 'escrita revogada negada');
    }
    requireState($writer->read(Note::findOrFail($note->id)) === 'Antes da revogacao', 'publicacao linearizavel');
    DB::purge('journal_second');
}

function testJournalDatabaseConstraints(): void
{
    [$vault, $writer] = fixture('constraints');
    [$other] = fixture('other-constraints');
    $note = $writer->write($vault, null, 'Nota', 'Original', null, User::findOrFail($vault->owner_id));
    $foreign = $writer->write($other, null, 'Outra', 'Outra', null, User::findOrFail($other->owner_id));
    foreach ([
        [static fn () => DB::table('notes')->where('id', $foreign->id)->update(['revision_id' => $note->revision_id]), '23503'],
        [static fn () => DB::table('note_revisions')->where('id', $note->revision_id)->update(['vault_id' => $other->id]), '23503'],
        [static fn () => DB::table('note_revisions')->where('id', $note->revision_id)->update(['status' => 'unknown']), '23514'],
        [static fn () => DB::table('note_revisions')->where('id', $note->revision_id)->update(['version' => 999]), '23514'],
    ] as [$operation, $expected]) {
        try {
            $operation();
            throw new RuntimeException('Constraint PostgreSQL nao bloqueou alteracao.');
        } catch (QueryException $error) {
            requireState($error->getCode() === $expected, 'constraint SQLSTATE');
        }
    }
    $row = (array) DB::table('note_revisions')->where('id', $note->revision_id)->first();
    $row['id'] = '00000000-0000-4000-8000-000000000071';
    try {
        DB::table('note_revisions')->insert($row);
        throw new RuntimeException('Versao duplicada aceita.');
    } catch (QueryException $error) {
        requireState($error->getCode() === '23505', 'unicidade committed');
    }
    $row['id'] = '00000000-0000-4000-8000-000000000072';
    $row['status'] = 'prepared';
    $row['operation'] = 'update';
    $row['base_version'] = 1;
    $row['version'] = 2;
    DB::table('note_revisions')->insert($row);
    $row['id'] = '00000000-0000-4000-8000-000000000073';
    try {
        DB::table('note_revisions')->insert($row);
        throw new RuntimeException('PREPARED duplicado aceito.');
    } catch (QueryException $error) {
        requireState($error->getCode() === '23505', 'unicidade prepared');
    }
    $writer->abortPrepared(NoteRevision::findOrFail('00000000-0000-4000-8000-000000000072'), 'missing_content');
    requireState($writer->read(Note::findOrFail($note->id)) === 'Original', 'constraints preservam versao anterior');
}

try {
    testNewNoteCut();
    testUpdateCut('after_file_write');
    testUpdateCut('before_commit');
    testUpdateCut('after_commit');
    testUpdateCut('before_file_write');
    testConcurrentEditors();
    testRevocationBetweenPrepareAndPublication();
    testRevocationLockDuringPublication();
    testJournalDatabaseConstraints();

    fwrite(STDOUT, "APROVADO: SIGKILL real em criacao, escrita, pre-commit, pos-commit, objeto ausente, dois editores reais, revoke/regrant, constraints PG e reconciliacao repetida.\n");
    exit(0);
} catch (Throwable $error) {
    // O handler global Laravel pode imprimir a exceção sem exit code não-zero.
    // Não deixar uma invariante violada parecer aprovada, nem imprimir SQL.
    fwrite(STDERR, "FALHA: invariante do ensaio de journal nao confirmada.\n");
    exit(1);
}
