<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue';
import VaultNavigation from './components/VaultNavigation.vue';
import NoteNavigation from './components/NoteNavigation.vue';
import ThemeSelector from './components/ThemeSelector.vue';
import AppButton from './components/AppButton.vue';
import { useTheme } from './composables/useTheme';
import { accountMatches, formatUpdatedAt, noteBreadcrumb, openTabId, visibleTabs, uiError, initialPanels, togglePanel, workspaceStatus, type WorkspacePanel } from './features/workspace/workspace-ui';

import { deniedEditor, groupVisibleVaults, isAccessLoss, isVisibleVault, mayEdit, refreshedSelection, type Vault } from './features/vaults/vault-access';

class ApiFailure extends Error {
    constructor(public readonly status: number, message: string) {
        super(message);
    }
}
type NoteSummary = { can_edit?: boolean; id: string; vault_id: number; title: string; version: number; updated_at: string };
type Note = NoteSummary & { body: string };
type Envelope<T> = { data: T };

const csrfToken = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
const instanceAdmin = document.querySelector<HTMLMetaElement>('meta[name="cianita-admin"]')?.content === '1';
const accountId = document.querySelector<HTMLMetaElement>('meta[name="cianita-account"]')?.content ?? '';
const { preference, persistenceAvailable, setPreference } = useTheme(accountId);
const requestLifetime = new AbortController();
const vaults = ref<Vault[]>([]);
const notes = ref<NoteSummary[]>([]);
const createFolders = ref<{ id: number; path: string }[]>([]);
const createFolder = ref<number | null>(null);
const tabIds = ref<string[]>([]);
const noteFilter = ref('');
// A abertura é efêmera, não depende de conteúdo e não é persistida.
const narrowLayout = () => window.matchMedia('(max-width: 56rem)').matches;
const panels = ref(initialPanels(narrowLayout()));
type LayoutSize = 'compact' | 'normal' | 'wide';
const panelSize = ref<LayoutSize>('normal');
const readingSize = ref<LayoutSize>('normal');
function toggleWorkspacePanel(panel: WorkspacePanel): void {
    panels.value = togglePanel(panels.value, panel, narrowLayout());
}
const editorTitle = ref<HTMLInputElement | null>(null);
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
const canCreateRoot = computed(() => mayEdit(currentVault.value));
const canCreate = computed(() => currentVault.value !== null && (createFolder.value === null ? canCreateRoot.value : createFolders.value.some(folder => folder.id === createFolder.value)));
const canEdit = computed(() => currentNote.value?.can_edit ?? canCreateRoot.value);
const tabs = computed(() => visibleTabs(currentVault.value?.id ?? null, notes.value, tabIds.value));
const breadcrumb = computed(() => noteBreadcrumb(currentVault.value, currentNote.value));
const dirty = computed(() => currentNote.value !== null &&
    (draftTitle.value !== currentNote.value.title || draftBody.value !== currentNote.value.body));

const status = computed(() => workspaceStatus(busy.value, error.value, dirty.value, suspendedDraft.value, message.value));

let pendingCreate: { vault: number; folder: number | null; title: string; key: string } | null = null;
let pendingSave: { vault: number; note: string; version: number; title: string; body: string; key: string } | null = null;

async function api<T>(url: string, method = 'GET', payload?: unknown, operationKey?: string): Promise<T> {
    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        cache: 'no-store',
        signal: requestLifetime.signal,
        headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            ...(operationKey ? { 'Idempotency-Key': operationKey } : {}),
            ...(payload !== undefined ? { 'Content-Type': 'application/json' } : {}),
        },
        body: payload === undefined ? undefined : JSON.stringify(payload),
    });
    if (response.status === 419 || (response.ok && !accountMatches(accountId, response.headers.get('X-Cianita-Account')))) {
        throw new ApiFailure(401, uiError(401));
    }
    if (!response.ok) throw new ApiFailure(response.status, uiError(response.status));
    const data = await response.json();
    if (requestLifetime.signal.aborted) throw new Error('Requisição encerrada.');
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
    createFolders.value = [];
    createFolder.value = null;
    tabIds.value = [];
    noteFilter.value = '';
    clearNote();
}

function reportFailure(reason: unknown): void {
    if (requestLifetime.signal.aborted) return;
    if (reason instanceof ApiFailure && isAccessLoss(reason.status)) {
        pendingCreate = null;
        pendingSave = null;
        const state = deniedEditor(dirty.value || suspendedDraft.value, draftTitle.value, draftBody.value);
        // Nunca mostrar ou enviar conteúdo após uma negação observada.
        currentVaultId.value = null;
        currentNote.value = state.note;
        notes.value = [];
        createFolders.value = [];
        createFolder.value = null;
        tabIds.value = [];
        noteFilter.value = '';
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
        error.value = reason instanceof ApiFailure ? reason.message : 'Não foi possível concluir a operação. Verifique a conexão e tente novamente.';
    }
    message.value = 'Operação não concluída';
}

function canDiscard(): boolean {
    return (!dirty.value && !suspendedDraft.value) || window.confirm('Descartar as alterações não salvas?');
}

async function loadVaults(): Promise<void> {
    if (busy.value || requestLifetime.signal.aborted || !canDiscard()) return;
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
    notes.value = result.data.filter((note) => note.vault_id === id);
    const tree = await api<Envelope<{ folders: { id: number; path: string; can_create: boolean }[] }>>('/api/vaults/' + id + '/folders');
    createFolders.value = tree.data.folders.filter(folder => folder.can_create === true).map(({ id, path }) => ({ id, path }));
    createFolder.value = canCreateRoot.value ? null : createFolders.value[0]?.id ?? null;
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
    if (result.data.vault_id !== currentVaultId.value || result.data.id !== id) throw new ApiFailure(403, uiError(403));
    tabIds.value = openTabId(tabIds.value, id);
    currentNote.value = result.data;
    draftTitle.value = result.data.title;
    draftBody.value = result.data.body;
    message.value = 'Nota carregada';
}

async function selectNote(id: string): Promise<void> {
    if (currentNote.value?.id === id || busy.value || currentVault.value === null || !notes.value.some((note) => note.id === id && note.vault_id === currentVaultId.value) || !canDiscard()) return;
    busy.value = true;
    error.value = '';
    try {
        await openNote(id);
        await nextTick();
        editorTitle.value?.focus();
    } catch (reason) {
        reportFailure(reason);
    } finally {
        busy.value = false;
    }
}

async function createVault(): Promise<void> {
    if (busy.value || requestLifetime.signal.aborted || !canDiscard()) return;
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
    if (busy.value || currentVaultId.value === null || !canCreate.value || !canDiscard()) return;
    const vault = currentVaultId.value;
    const folder = createFolder.value;
    const title = window.prompt('Título da nova nota:', pendingCreate?.vault === vault && pendingCreate.folder === folder ? pendingCreate.title : '')?.trim();
    if (!title) return;
    if (pendingCreate && (pendingCreate.vault !== vault || pendingCreate.folder !== folder || pendingCreate.title !== title)
        && !window.confirm('Uma criação anterior não foi confirmada. Verifique o cofre antes de iniciar outra operação. Continuar?')) return;
    if (!pendingCreate || pendingCreate.vault !== vault || pendingCreate.folder !== folder || pendingCreate.title !== title) {
        pendingCreate = { vault, folder, title, key: crypto.randomUUID() };
    }
    busy.value = true;
    error.value = '';
    try {
        const result = await api<Envelope<NoteSummary>>('/api/vaults/' + vault + '/notes', 'POST', {
            title, body: '', folder_id: folder,
        }, pendingCreate.key);
        pendingCreate = null;
        if (!notes.value.some((note) => note.id === result.data.id)) notes.value.push(result.data);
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
    if (!title) { error.value = 'O título não pode ficar vazio.'; return; }
    const candidate = { vault: currentVaultId.value, note: currentNote.value.id, version: currentNote.value.version, title, body: draftBody.value };
    if (!pendingSave || pendingSave.vault !== candidate.vault || pendingSave.note !== candidate.note
        || pendingSave.version !== candidate.version || pendingSave.title !== title || pendingSave.body !== candidate.body) {
        pendingSave = { ...candidate, key: crypto.randomUUID() };
    }
    busy.value = true;
    error.value = '';
    try {
        const result = await api<Envelope<NoteSummary>>(
            '/api/vaults/' + currentVaultId.value + '/notes/' + currentNote.value.id,
            'PUT',
            { title, body: draftBody.value, version: currentNote.value.version },
            pendingSave.key,
        );
        pendingSave = null;
        currentNote.value = { ...result.data, body: draftBody.value };
        draftTitle.value = result.data.title;
        notes.value = notes.value.map((note) => note.id === result.data.id ? result.data : note);
        notes.value.sort((a, b) => a.title.localeCompare(b.title));
        message.value = 'Alterações salvas';
    } catch (reason) {
        reportFailure(reason);
    } finally {
        busy.value = false;
    }
}

async function archiveNote(): Promise<void> {
    if (busy.value || !currentNote.value || currentVaultId.value === null || !canEdit.value) return;
    if (!canDiscard()) return;
    if (!window.confirm('Arquivar esta nota? O arquivo Markdown será preservado.')) return;
    busy.value = true;
    error.value = '';
    try {
        await api('/api/vaults/' + currentVaultId.value + '/notes/' + currentNote.value.id, 'DELETE', {
            version: currentNote.value.version,
        });
        notes.value = notes.value.filter((note) => note.id !== currentNote.value?.id);
        tabIds.value = tabIds.value.filter((id) => id !== currentNote.value?.id);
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

function closeTab(id: string): void {
    if (busy.value || !tabs.value.some((tab) => tab.id === id)) return;
    if (currentNote.value?.id === id) {
        if (!canDiscard()) return;
        clearNote();
    }
    tabIds.value = tabIds.value.filter((tab) => tab !== id);
}

function pageRestored(event: PageTransitionEvent): void {
    // BFCache pode restaurar uma página de uma sessão anterior.
    if (!event.persisted) return;
    if (dirty.value || suspendedDraft.value) {
        reportFailure(new ApiFailure(401, uiError(401)));
        requestLifetime.abort();
    } else {
        clearContext();
        vaults.value = [];
        window.location.reload();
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
    vaults.value = [];
    requestLifetime.abort();
}

function loginAgain(): void {
    if (busy.value || !canDiscard()) return;
    clearContext();
    vaults.value = [];
    requestLifetime.abort();
    window.location.assign('/login');
}

onMounted(() => {
    window.addEventListener('beforeunload', leavePage);
    window.addEventListener('pageshow', pageRestored);
    void loadVaults();
});
onUnmounted(() => {
    requestLifetime.abort();
    window.removeEventListener('beforeunload', leavePage);
    window.removeEventListener('pageshow', pageRestored);
});
</script>

<template>
    <div :class="['workspace', 'workspace--panels-' + panelSize, { 'workspace--vault-hidden': !panels.vault, 'workspace--notes-hidden': !panels.notes }]">
        <a class="skip-link" href="#editor-pane">Ir para o conteúdo</a>
        <header class="workspace-toolbar" aria-label="Painéis do workspace">
            <span class="brand"><span class="brand-symbol" aria-hidden="true">◆</span> Cianita</span>
            <AppButton aria-controls="vault-panel" :aria-expanded="panels.vault" @click="toggleWorkspacePanel('vault')">Cofres</AppButton>
            <AppButton aria-controls="notes-panel" :aria-expanded="panels.notes" @click="toggleWorkspacePanel('notes')">Notas</AppButton>
            <label class="layout-control panel-width-control">Largura dos painéis
                <select v-model="panelSize">
                    <option value="compact">Compacta</option>
                    <option value="normal">Padrão</option>
                    <option value="wide">Ampla</option>
                </select>
            </label>
        </header>
        <VaultNavigation id="vault-panel" v-show="panels.vault" :groups="groups" :selected="currentVaultId" :busy="busy"
            @select="selectVault" @create="createVault" @refresh="loadVaults">
            <ThemeSelector :preference="preference" :persistent="persistenceAvailable" @change="setPreference" />
            <AppButton v-if="loginRequired" :disabled="busy" @click="loginAgain">Entrar novamente</AppButton>
            <p v-if="suspendedDraft" class="helper">Rascunho oculto em memória, sem recuperação disponível. Sair ou recarregar a página pode perdê-lo.</p>
            <div class="sidebar-bottom">
                <span class="sidebar-version">Cianita · base inicial</span>
                <a v-if="currentVault" :href="'/vaults/' + currentVault.id + '/folders'"
                    @click="(event) => { if (busy || !canDiscard()) event.preventDefault(); }">Pastas e organização</a>
                <a href="/groups" @click="(event) => { if (busy || !canDiscard()) event.preventDefault(); }">Grupos e convites</a>
                <a v-if="currentVault?.access_origin === 'owned'" :href="'/vaults/' + currentVault.id + '/transfer'"
                    @click="(event) => { if (busy || !canDiscard()) event.preventDefault(); }">Transferir titularidade</a>
                <a v-if="instanceAdmin" href="/admin/accounts" @click="(event) => { if (busy || !canDiscard()) event.preventDefault(); }">Administração da instância</a>
                <form method="post" action="/logout" @submit="submitLogout">
                    <input type="hidden" name="_token" :value="csrfToken">
                    <button type="submit" class="logout" :disabled="busy">Sair da conta</button>
                </form>
            </div>
        </VaultNavigation>
        <NoteNavigation id="notes-panel" v-show="panels.notes" :notes="notes" :vault-id="currentVault?.id ?? null" :selected="currentNote?.id ?? null"
            :busy="busy" :can-edit="canCreate" v-model:filter="noteFilter" @select="selectNote" @create="createNote">
            <label v-if="createFolders.length" class="filter-label">Destino da nova nota
                <select v-model="createFolder" :disabled="busy">
                    <option v-if="canCreateRoot" :value="null">Raiz</option>
                    <option v-for="folder in createFolders" :key="folder.id" :value="folder.id">{{ folder.path }}</option>
                </select>
            </label>
        </NoteNavigation>

        <main id="editor-pane" class="editor-pane" tabindex="-1" :aria-busy="busy">
            <nav v-if="tabs.length" class="note-tabs" aria-label="Notas abertas">
                <div v-for="tab in tabs" :key="tab.id" class="note-tab">
                    <button type="button" :aria-current="currentNote?.id === tab.id ? 'page' : undefined"
                        :disabled="busy" @click="selectNote(tab.id)">{{ tab.title }}</button>
                    <button type="button" :aria-label="'Fechar nota ' + tab.title" :disabled="busy" @click="closeTab(tab.id)">×</button>
                </div>
            </nav>
            <div v-if="currentNote" :class="['editor', 'editor--' + readingSize]">
                <div class="editor-top">
                    <div class="breadcrumb" aria-label="Localização">{{ breadcrumb.join(" / ") }}</div>
                    <label class="layout-control reading-width-control">Largura de leitura
                        <select v-model="readingSize">
                            <option value="compact">Compacta</option>
                            <option value="normal">Padrão</option>
                            <option value="wide">Ampla</option>
                        </select>
                    </label>
                    <div class="actions">
                        <AppButton :disabled="busy || !canEdit" @click="archiveNote">Arquivar</AppButton>
                        <AppButton variant="primary" :disabled="busy || !dirty || !canEdit" @click="saveNote">
                            {{ busy ? 'Aguarde…' : 'Salvar' }}
                        </AppButton>
                    </div>
                </div>
                <input ref="editorTitle" v-model="draftTitle" class="note-title" aria-label="Título da nota" placeholder="Sem título"
                    :readonly="busy || !canEdit" maxlength="180">
                <div class="editor-subtitle">Markdown · {{ !canEdit ? 'Somente leitura' : dirty ? 'Alterações não salvas' : 'Todas as alterações salvas' }} · {{ formatUpdatedAt(currentNote.updated_at) }}</div>
                <p v-if="currentVault?.access_origin !== 'owned' && canEdit" class="helper">Salve com frequência: se o acesso for perdido, o rascunho será ocultado e não haverá recuperação automática.</p>
                <textarea v-model="draftBody" class="markdown-editor" aria-label="Conteúdo Markdown"
                    :readonly="busy || !canEdit" spellcheck="true" placeholder="Comece a escrever em Markdown..."></textarea>
            </div>
            <div v-else class="empty-state">
                <div class="empty-gem" aria-hidden="true">◆</div>
                <h1>Seu espaço de conhecimento.</h1>
                <p>Selecione uma nota ou crie um cofre para começar a organizar suas ideias.</p>
                <p class="small">Edição em Markdown, com dados armazenados na sua infraestrutura.</p>
            </div>
            <footer class="status-bar">
                <span role="status" aria-live="polite" :class="status.tone">{{ status.label }}</span>
                <span>{{ currentVault?.name ?? 'Nenhum cofre selecionado' }}</span>
            </footer>
        </main>
    </div>
</template>
