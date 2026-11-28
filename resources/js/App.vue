<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';

import { deniedEditor, groupVisibleVaults, isAccessLoss, isVisibleVault, mayEdit, refreshedSelection, type Vault } from './vault-access';

class ApiFailure extends Error {
    constructor(public readonly status: number, message: string) {
        super(message);
    }
}
type NoteSummary = { id: string; vault_id: number; title: string; version: number; updated_at: string };
type Note = NoteSummary & { body: string };
type Envelope<T> = { data: T };

const csrfToken = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
const vaults = ref<Vault[]>([]);
const notes = ref<NoteSummary[]>([]);
const currentVaultId = ref<number | null>(null);
const currentNote = ref<Note | null>(null);
const draftTitle = ref('');
const draftBody = ref('');
const busy = ref(false);
const suspendedDraft = ref(false);
const loginRequired = ref(false);
const message = ref('Pronto');
const error = ref('');

const groups = computed(() => groupVisibleVaults(vaults.value));
const currentVault = computed(() => vaults.value.find((v) => v.id === currentVaultId.value && isVisibleVault(v)) ?? null);
const canEdit = computed(() => mayEdit(currentVault.value));
const dirty = computed(() => currentNote.value !== null &&
    (draftTitle.value !== currentNote.value.title || draftBody.value !== currentNote.value.body));

async function api<T>(url: string, method = 'GET', payload?: unknown): Promise<T> {
    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            ...(payload !== undefined ? { 'Content-Type': 'application/json' } : {}),
        },
        body: payload === undefined ? undefined : JSON.stringify(payload),
    });
    if (isAccessLoss(response.status)) {
        throw new ApiFailure(response.status, 'Acesso indisponível.');
    }
    const data = await response.json().catch(() => ({ message: 'Resposta invalida do servidor.' })) as {
        message?: string; errors?: Record<string, string[]>;
    };
    if (!response.ok) {
        const firstFieldError = Object.values(data.errors ?? {})[0]?.[0];
        throw new Error(firstFieldError ?? data.message ?? 'Falha na requisicao.');
    }
    return data as T;
}

function clearNote(): void {
    currentNote.value = null;
    draftTitle.value = '';
    draftBody.value = '';
    suspendedDraft.value = false;
}

function clearContext(): void {
    currentVaultId.value = null;
    notes.value = [];
    clearNote();
}

function reportFailure(reason: unknown): void {
    if (reason instanceof ApiFailure && isAccessLoss(reason.status)) {
        const state = deniedEditor(dirty.value || suspendedDraft.value, draftTitle.value, draftBody.value);
        // Nunca mostrar ou enviar conteúdo após uma negação observada.
        currentVaultId.value = null;
        currentNote.value = state.note;
        notes.value = [];
        vaults.value = [];
        suspendedDraft.value = state.suspended;
        draftTitle.value = state.title;
        draftBody.value = state.body;
        const hadDraft = state.suspended;
        loginRequired.value = reason.status === 401;
        if (loginRequired.value && !hadDraft) window.location.assign('/login');
        error.value = hadDraft
            ? 'Acesso indisponível. Rascunho oculto em memória, sem recuperação disponível. Atualizar exige confirmar o descarte.'
            : 'Acesso indisponível. Atualize os cofres ou entre novamente.';
    } else {
        error.value = reason instanceof Error ? reason.message : 'Erro inesperado.';
    }
    message.value = 'Operação não concluída';
}

function canDiscard(): boolean {
    return (!dirty.value && !suspendedDraft.value) || window.confirm('Descartar as alterações não salvas?');
}

async function loadVaults(): Promise<void> {
    if (busy.value || !canDiscard()) return;
    busy.value = true;
    error.value = '';
    try {
        const previous = currentVaultId.value;
        const result = await api<Envelope<Vault[]>>('/api/vaults');
        const selected = refreshedSelection(result.data, previous);
        vaults.value = result.data.filter(isVisibleVault);
        loginRequired.value = false;
        clearContext();
        if (selected !== null) await openVault(selected);
        message.value = previous !== null && selected === null
            ? 'Cofre não está mais disponível.'
            : 'Acessos atualizados';
    } catch (reason) {
        reportFailure(reason);
    } finally {
        busy.value = false;
    }
}

// Helpers internos chamados somente dentro de uma operação da interface.
async function openVault(id: number): Promise<void> {
    clearContext();
    currentVaultId.value = id;
    const result = await api<Envelope<NoteSummary[]>>('/api/vaults/' + id + '/notes');
    notes.value = result.data;
}

async function selectVault(id: number): Promise<void> {
    if (busy.value || !vaults.value.some((vault) => vault.id === id && isVisibleVault(vault)) || !canDiscard()) return;
    busy.value = true;
    error.value = '';
    try {
        await openVault(id);
    } catch (reason) {
        reportFailure(reason);
    } finally {
        busy.value = false;
    }
}

async function openNote(id: string): Promise<void> {
    if (currentVaultId.value === null) return;
    const result = await api<Envelope<Note>>('/api/vaults/' + currentVaultId.value + '/notes/' + id);
    currentNote.value = result.data;
    draftTitle.value = result.data.title;
    draftBody.value = result.data.body;
    message.value = 'Nota carregada';
}

async function selectNote(id: string): Promise<void> {
    if (busy.value || currentVault.value === null || !canDiscard()) return;
    busy.value = true;
    error.value = '';
    try {
        await openNote(id);
    } catch (reason) {
        reportFailure(reason);
    } finally {
        busy.value = false;
    }
}

async function createVault(): Promise<void> {
    if (busy.value || !canDiscard()) return;
    const name = window.prompt('Nome do novo cofre:')?.trim();
    if (!name) return;
    busy.value = true;
    error.value = '';
    try {
        const result = await api<Envelope<Vault>>('/api/vaults', 'POST', { name });
        if (!isVisibleVault(result.data)) throw new Error('Resposta de acesso inválida.');
        vaults.value.push(result.data);
        vaults.value.sort((a, b) => a.name.localeCompare(b.name));
        await openVault(result.data.id);
        message.value = 'Cofre criado';
    } catch (reason) {
        reportFailure(reason);
    } finally {
        busy.value = false;
    }
}

async function createNote(): Promise<void> {
    if (busy.value || currentVaultId.value === null || !canEdit.value || !canDiscard()) return;
    const title = window.prompt('Titulo da nova nota:')?.trim();
    if (!title) return;
    busy.value = true;
    error.value = '';
    try {
        const result = await api<Envelope<NoteSummary>>('/api/vaults/' + currentVaultId.value + '/notes', 'POST', {
            title, body: '',
        });
        notes.value.push(result.data);
        notes.value.sort((a, b) => a.title.localeCompare(b.title));
        await openNote(result.data.id);
        message.value = 'Nota criada';
    } catch (reason) {
        reportFailure(reason);
    } finally {
        busy.value = false;
    }
}

async function saveNote(): Promise<void> {
    if (busy.value || !currentNote.value || currentVaultId.value === null || !canEdit.value) return;
    const title = draftTitle.value.trim();
    if (!title) { error.value = 'O titulo nao pode ficar vazio.'; return; }
    busy.value = true;
    error.value = '';
    try {
        const result = await api<Envelope<NoteSummary>>(
            '/api/vaults/' + currentVaultId.value + '/notes/' + currentNote.value.id,
            'PUT',
            { title, body: draftBody.value, version: currentNote.value.version },
        );
        currentNote.value = { ...result.data, body: draftBody.value };
        draftTitle.value = result.data.title;
        notes.value = notes.value.map((note) => note.id === result.data.id ? result.data : note);
        notes.value.sort((a, b) => a.title.localeCompare(b.title));
        message.value = 'Alteracoes salvas';
    } catch (reason) {
        reportFailure(reason);
    } finally {
        busy.value = false;
    }
}

async function archiveNote(): Promise<void> {
    if (busy.value || !currentNote.value || currentVaultId.value === null || !canEdit.value) return;
    if (!canDiscard()) return;
    if (!window.confirm('Arquivar esta nota? O arquivo Markdown sera preservado.')) return;
    busy.value = true;
    error.value = '';
    try {
        await api('/api/vaults/' + currentVaultId.value + '/notes/' + currentNote.value.id, 'DELETE', {
            version: currentNote.value.version,
        });
        notes.value = notes.value.filter((note) => note.id !== currentNote.value?.id);
        currentNote.value = null;
        draftTitle.value = '';
        draftBody.value = '';
        message.value = 'Nota arquivada';
    } catch (reason) {
        reportFailure(reason);
    } finally {
        busy.value = false;
    }
}

function leavePage(event: BeforeUnloadEvent): void {
    if (dirty.value || suspendedDraft.value) {
        event.preventDefault();
        event.returnValue = '';
    }
}

function submitLogout(event: Event): void {
    if (busy.value || !canDiscard()) {
        event.preventDefault();
        return;
    }
    clearContext();
}

function loginAgain(): void {
    if (busy.value || !canDiscard()) return;
    clearContext();
    window.location.assign('/login');
}

onMounted(() => {
    window.addEventListener('beforeunload', leavePage);
    void loadVaults();
});
onUnmounted(() => window.removeEventListener('beforeunload', leavePage));
</script>

<template>
    <div class="workspace">
        <aside class="vault-sidebar">
            <header class="brand">
                <span class="brand-symbol" aria-hidden="true">◆</span>
                <span>Cianita</span>
            </header>
            <div class="section-heading"><span>MEUS COFRES</span><button title="Criar cofre" :disabled="busy" @click="createVault">+</button></div>
            <nav aria-label="Meus cofres" class="items">
                <button v-for="vault in groups.owned" :key="vault.id" :disabled="busy"
                    :class="['item', { active: currentVaultId === vault.id }]" @click="selectVault(vault.id)">
                    <span aria-hidden="true">◇</span> {{ vault.name }}
                </button>
            </nav>
            <div class="section-heading"><span>COMPARTILHADOS COMIGO</span></div>
            <nav aria-label="Compartilhados comigo" class="items">
                <button v-for="vault in groups.shared" :key="vault.id" :disabled="busy"
                    :class="['item', { active: currentVaultId === vault.id }]" @click="selectVault(vault.id)">
                    {{ vault.name }} · {{ vault.access_role === 'editor' ? 'Editor' : 'Leitor' }} · Direto
                </button>
                <p v-if="groups.shared.length === 0" class="helper">Nenhum cofre compartilhado.</p>
            </nav>
            <button class="button-subtle" :disabled="busy" @click="loadVaults">Atualizar acessos</button>
            <button v-if="loginRequired" class="button-subtle" :disabled="busy" @click="loginAgain">Entrar novamente</button>
            <p v-if="suspendedDraft" class="helper">Rascunho oculto em memória, sem recuperação disponível. Sair ou recarregar a página pode perdê-lo.</p>
            <div class="sidebar-bottom">
                <span class="sidebar-version">Cianita · base inicial</span>
                <form method="post" action="/logout" @submit="submitLogout">
                    <input type="hidden" name="_token" :value="csrfToken">
                    <button type="submit" class="logout" :disabled="busy">Sair da conta</button>
                </form>
            </div>
        </aside>

        <aside class="notes-sidebar">
            <div class="section-heading"><span>NOTAS</span>
                <button title="Nova nota" :disabled="busy || !canEdit" @click="createNote">+</button>
            </div>
            <p v-if="!currentVault" class="helper">Crie um cofre para comecar.</p>
            <p v-else-if="notes.length === 0" class="helper">Este cofre ainda nao tem notas.</p>
            <nav v-else aria-label="Notas" class="items">
                <button v-for="note in notes" :key="note.id"
                    :disabled="busy" :class="['item', { active: currentNote?.id === note.id }]" @click="selectNote(note.id)">
                    <span aria-hidden="true">▤</span> {{ note.title }}
                </button>
            </nav>
        </aside>

        <main class="editor-pane">
            <div v-if="currentNote" class="editor">
                <div class="editor-top">
                    <div class="breadcrumb">{{ currentVault?.name }} / Notas</div>
                    <div class="actions">
                        <button class="button-subtle" :disabled="busy || !canEdit" @click="archiveNote">Arquivar</button>
                        <button class="button-primary" :disabled="busy || !dirty || !canEdit" @click="saveNote">
                            {{ busy ? 'Salvando...' : 'Salvar' }}
                        </button>
                    </div>
                </div>
                <input v-model="draftTitle" class="note-title" aria-label="Titulo da nota" placeholder="Sem titulo"
                    :readonly="busy || !canEdit" maxlength="180">
                <div class="editor-subtitle">Markdown · {{ dirty ? 'Alterações não salvas' : 'Todas as alterações salvas' }}</div>
                <p v-if="currentVault?.access_origin === 'direct' && canEdit" class="helper">Salve com frequência: se o acesso for perdido, o rascunho será ocultado e não haverá recuperação automática.</p>
                <textarea v-model="draftBody" class="markdown-editor" aria-label="Conteudo Markdown"
                    :readonly="busy || !canEdit" spellcheck="true" placeholder="Comece a escrever em Markdown..."></textarea>
            </div>
            <div v-else class="empty-state">
                <div class="empty-gem" aria-hidden="true">◆</div>
                <h1>Seu espaco de conhecimento.</h1>
                <p>Selecione uma nota ou crie um cofre para comecar a organizar suas ideias.</p>
                <p class="small">Edicao em Markdown, com dados armazenados na sua infraestrutura.</p>
            </div>
            <footer class="status-bar">
                <span :class="{ 'status-error': !!error }">{{ error || message }}</span>
                <span>{{ currentVault?.name ?? 'Nenhum cofre selecionado' }}</span>
            </footer>
        </main>
    </div>
</template>
