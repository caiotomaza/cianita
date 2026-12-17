<script setup lang="ts">
import SpaceOrder from './components/SpaceOrder.vue';
import { cancellable } from './features/vaults/transfers';
import TransferList from './components/TransferList.vue';

/* Gerar linhas numeradas com destaque de sintaxe básica para Markdown no modo Bruto */
function generateNumberedLines(source: string): { number: number; text: string; html: string }[] {
  const lines = source.split(/\r\n|\r|\n/);
  return lines.map((text, index) => {
    let html = text
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;');
    // Destacar cabeçalhos Markdown
    html = html.replace(/^(#{1,6})\s(.*)$/, '<span class="syntax-heading">$1</span> $2');
    // Destacar listas
    html = html.replace(/^(\s*)([*-+])\s(.*)$/, '$1<span class="syntax-list">$2</span> $3');
    // Destacar links
    html = html.replace(/\[([^\]]+)\]\(([^)]+)\)/g, '<span class="syntax-link">[$1]</span>($2)');
    // Destacar código inline
    html = html.replace(/`([^`]+)`/g, '<span class="syntax-code">`$1`</span>');
    // Destacar blocos de código
    html = html.replace(/^```(\w*)/g, '<span class="syntax-code">```$1</span>');
    // Destacar blockquote
    html = html.replace(/^>\s(.*)$/, '<span class="syntax-blockquote">&gt; $1</span>');
    return { number: index + 1, text, html };
  });
}

import SpaceProfileMenu from './components/SpaceProfileMenu.vue';
import { uploadImport } from './features/vaults/import-transport';
import { appendImportRows, collectDirectoryEntries, createImportPanelTimers, droppedJobs, folderJobs, importPlanWait, runImportQueue, zipJob, type ImportDirectoryHandle, type ImportJob, type ImportRow } from './features/vaults/import-queue';
import { createNoticeTimer } from './features/vaults/transient-notice';
import { mergeTrash, trashKey, type TrashEntry } from './features/vaults/trash-list';
import DocumentReader from './components/DocumentReader.vue';
import LogicalPathBar from './components/LogicalPathBar.vue';
import { fullLogicalFilePath, logicalFilePath, resolveLogicalFilePath } from './features/workspace/logical-path';
import NoteProperties from './components/NoteProperties.vue';
import RenderedNote from './components/RenderedNote.vue';
import { replaceSpan, textareaSelection, type RenderedBlock } from './features/workspace/rendered-edit';
import type { NoteFrontmatter } from './features/workspace/note-properties';
import type { DocumentPreview } from './features/workspace/document-preview';
import { readSpacePreferences, writeSpacePreferences, filterSpaceVaults, toggleStar, recordVisit, type SpaceSection, type SpacePreferences } from './features/vaults/space-preferences';
import { canUseContinuous, describeLines, lineOffset, linePosition, moveLine, replaceLine, touchesLiteralSource } from './features/workspace/continuous-editor';
import { editMarkdown, type EditAction } from './features/workspace/markdown-edit';
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import NoteGraph from './components/NoteGraph.vue';
import { shouldAutosave, committedDraft, AUTOSAVE_INTERVAL } from './features/workspace/autosave';
import type { GraphData } from './features/workspace/note-graph';
import { managementUrl, managementFragment } from './features/workspace/management-dialog';
import AppButton from './components/AppButton.vue';
import AppIcon from './components/AppIcon.vue';
import RawEditor from './components/RawEditor.vue';
import AccountSecurity from './components/AccountSecurity.vue';
import AdminDirectory from './components/AdminDirectory.vue';
import HelpPanel from './components/HelpPanel.vue';
import MailSettings from './components/MailSettings.vue';
import {meta} from './features/preferences/settings';
import { useTheme } from './composables/useTheme';
import { accountMatches, openTabId, visibleTabs, uiError, workspaceStatus } from './features/workspace/workspace-ui';

import { authorizedSession, compatiblePosition, forgetWorkspaceSession, readWorkspaceSession, writeWorkspaceSession, type WorkspacePosition } from './features/workspace/workspace-session';
import { libraryRows, libraryBreadcrumb, retainExpandedFolders, type LibraryFolder } from './features/workspace/library-tree';
import { browserTabTitle, deniedEditor, isAccessLoss, isVisibleVault, mayEdit, refreshedSelection, type Vault } from './features/vaults/vault-access';

class ApiFailure extends Error {
    constructor(public readonly status: number, message: string) {
        super(message);
    }
}
type NoteSummary = { edit_locked?: boolean; password_locked?: boolean; folder_id?: number | null; can_edit?: boolean; can_archive?: boolean; original_sha256?: string | null; original_size?: number | null; id: string; vault_id: number; title: string; version: number; updated_at: string };
type Note = NoteSummary & { body: string; document?: DocumentPreview | null };
type Envelope<T> = { data: T };

interface RawEditorHandle {
  focus(): void;
  setSelectionRange(start: number, end: number): void;
  dom: HTMLElement | null;
  value: string;
  selectionStart: number;
  selectionEnd: number;
  readOnly: boolean;
  focused: boolean;
}

let csrfToken = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
const instanceAdmin = document.querySelector<HTMLMetaElement>('meta[name="cianita-admin"]')?.content === '1';
const accountId = document.querySelector<HTMLMetaElement>('meta[name="cianita-account"]')?.content ?? '';
const { preference, persistenceAvailable, setPreference } = useTheme(accountId);
const revisionLabel = document.querySelector<HTMLMetaElement>('meta[name="cianita-revision"]')?.content || 'Versão não identificada';
const accountName = document.querySelector<HTMLMetaElement>('meta[name="cianita-name"]')?.content || 'Minha conta';
const accountInitials = accountName.trim().split(/\s+/u).slice(0, 2).map(word => word[0]?.toUpperCase()).join('') || 'C';
const hasAvatar=ref(document.querySelector<HTMLMetaElement>('meta[name="cianita-avatar"]')?.content==='1');
const avatarRevision=ref(0);
const avatarMessage=ref('');
const avatarBusy=ref(false);
const avatarUrl=computed(()=>'/profile/avatar?v='+avatarRevision.value);
async function uploadAvatar(event:Event):Promise<void> {
    const field=event.target as HTMLInputElement;
    const file=field.files?.[0]; field.value='';
    if(!file||avatarBusy.value||loginRequired.value)return;
    avatarMessage.value=''; avatarBusy.value=true;
    try {
        if(!['image/png','image/jpeg','image/webp'].includes(file.type)||file.size>8*1024*1024)throw new Error('Formato inválido.');
        const image=await createImageBitmap(file);
        try {
            if(image.width*image.height>32000000)throw new Error('Imagem muito grande.');
            const canvas=document.createElement('canvas'); canvas.width=256; canvas.height=256;
            const context=canvas.getContext('2d'); if(!context)throw new Error('Canvas indisponível.');
            const size=Math.min(image.width,image.height);
            context.drawImage(image,(image.width-size)/2,(image.height-size)/2,size,size,0,0,256,256);
            const data=canvas.toDataURL('image/png').split(',')[1];
            const result=await api<Envelope<{has_avatar:boolean}>>('/api/profile/avatar','POST',{image:data});
            hasAvatar.value=result.data.has_avatar; avatarRevision.value++; avatarMessage.value='Foto de perfil atualizada.';
        } finally {image.close();}
    } catch(reason) {
        if(reason instanceof ApiFailure&&reason.status===401)reportFailure(reason);
        else avatarMessage.value='Não foi possível confirmar a foto. Use PNG, JPEG ou WebP de até 8 MiB.';
    } finally {avatarBusy.value=false;}
}
async function removeAvatar():Promise<void> {
    if(avatarBusy.value||!hasAvatar.value||loginRequired.value)return;
    avatarBusy.value=true; avatarMessage.value='';
    try {const result=await api<Envelope<{has_avatar:boolean}>>('/api/profile/avatar','DELETE');hasAvatar.value=result.data.has_avatar;avatarRevision.value++;avatarMessage.value='Foto removida.';}
    catch(reason){if(reason instanceof ApiFailure&&reason.status===401)reportFailure(reason);else avatarMessage.value='Não foi possível confirmar a remoção.';}
    finally{avatarBusy.value=false;}
}

const spacePreferences = ref<SpacePreferences>(readSpacePreferences(accountId));
const spaceSection = ref<SpaceSection>('personal');
const spaceSearch = ref('');
const spaceOrder = ref<'name' | 'recent'>('name');
const selectedVaultId = ref<number | null>(null);
const spaceNavigationOpen = ref(false);
const settingsDialog = ref<HTMLDialogElement | null>(null);
const settingsPage = ref('Conta');
const settingsActive = ref(false);
const helpActive = ref(false);
const security = ref<InstanceType<typeof AccountSecurity>>();
const locked = ref(meta('required')==='1');
const formToken = ref(csrfToken);
const securityMessage = ref('');
function sessionEnded() {
    if (!loginRequired.value) reportFailure(new ApiFailure(401,uiError(401)));
}
function passwordChanged(token:string) {
    csrfToken = formToken.value = token;
    securityMessage.value = 'Senha alterada. As outras sessões foram encerradas.';
    if (locked.value && !currentVaultId.value) void loadVaults();
}

const settingsSearch = ref('');
const helpDialog = ref<HTMLDialogElement | null>(null);
const defaultMode = ref<'read' | 'source'>('read');
const spellcheck = ref(true);
const settingsPages = [
    { name: 'Conta', icon: 'user' }, { name: 'Aparência', icon: 'settings' },
    ...instanceAdmin ? [{name:'Contas',icon:'users'}, {name:'Grupos',icon:'folder'}, {name:'E-mail',icon:'mail'}] as const : [],
] as const;
const visibleSettingsPages = computed(() => settingsPages.filter(page => page.name.toLocaleLowerCase('pt-BR').includes(settingsSearch.value.trim().toLocaleLowerCase('pt-BR'))));
const homeSections = [{id:'personal',label:'Meu espaço',icon:'home'}, {id:'shared',label:'Compartilhados comigo',icon:'users'}, {id:'recent',label:'Recentes',icon:'history'}, {id:'starred',label:'Com estrela',icon:'star'}, {id:'trash',label:'Lixeira',icon:'trash'}, {id:'storage',label:'Armazenamento',icon:'database'}] as const;
function saveSpacePreferences(): void { writeSpacePreferences(accountId, spacePreferences.value); }
function changeSpaceSection(section: SpaceSection): void {
    transfersOpen.value = false;
    closeContextMenu(); dismissHomeNotice(); spaceSection.value = section; selectedVaultId.value = null;
    spaceSearch.value = ''; spaceNavigationOpen.value = false;
    if (section === 'trash') void loadTrash();
    if (section === 'storage') void loadUsage();
}
function closeCreateMenu(event:Event):void { (event.currentTarget as HTMLElement).closest('details')?.removeAttribute('open'); }
function setSpaceLayout(layout: 'list'|'grid'): void { spacePreferences.value = {...spacePreferences.value,layout}; saveSpacePreferences(); }
function starVault(id: number): void {
    if (busy.value || !vaults.value.some(v => v.id === id && isVisibleVault(v))) return;
    spacePreferences.value = toggleStar(spacePreferences.value, id); saveSpacePreferences(); closeContextMenu();
}
function markVisit(id: number): void { spacePreferences.value = recordVisit(spacePreferences.value,id,Date.now()); saveSpacePreferences(); }
function openSettings(page = 'Conta'): void { if(managementBusy.value || busy.value || loginRequired.value)return; closeContextMenu(); settingsSearch.value = ''; settingsActive.value=true; if (!settingsDialog.value?.open) settingsDialog.value?.showModal(); chooseSettingsPage(page); }
function openHelp(): void { closeContextMenu(); helpActive.value=true; if (!helpDialog.value?.open) helpDialog.value?.showModal(); }

const requestLifetime = new AbortController();
const managementDialog = ref<HTMLDialogElement | null>(null);
const managementBody = ref<HTMLElement | null>(null);
const activeManagementBody = () => managementBody.value;
const managementIsOpen = () => managementDialog.value?.open;
const managementTitle = ref('Gerenciamento');
const managementBusy = ref(false);
const managementError = ref('');
let managementScope = '';
let managementChanged = false;
let managementRequest: AbortController | null = null;
async function managementLoad(path: string, body?: FormData): Promise<void> {
    const url = managementUrl(path, window.location.href, managementScope, body !== undefined);
    if (!url || managementBusy.value) return;
    managementBusy.value = true; managementError.value = '';
    const request = new AbortController(); managementRequest = request;
    try {
        const response = await fetch(url.href, { method: body ? 'POST' : 'GET', body, credentials:'same-origin', cache:'no-store', signal:request.signal, headers:{Accept:'text/html','X-CSRF-TOKEN':csrfToken} });
        if (!managementIsOpen() || request.signal.aborted) return;
        if (response.status===401 || response.status===419 || (response.ok && !accountMatches(accountId,response.headers.get('X-Cianita-Account')))) {
            managementDialog.value?.close(); settingsDialog.value?.close(); reportFailure(new ApiFailure(401,uiError(401))); return;
        }
        if (!response.ok || !managementUrl(response.url,window.location.href,managementScope)) throw new Error('Operação não disponível.');
        const fragment = managementFragment(await response.text(),response.url,managementScope);
        if (!managementIsOpen() || request.signal.aborted) return;
        activeManagementBody()?.replaceChildren(fragment);
        activeManagementBody()?.focus();
    } catch {
        if (!request.signal.aborted) { activeManagementBody()?.replaceChildren(); managementError.value = body ? 'Não foi possível confirmar a operação. Feche e reabra para consultar o estado; não reenvie automaticamente.' : 'Não foi possível carregar este painel.'; }
    } finally { if (managementRequest===request) { managementBusy.value=false; managementRequest=null; } }
}
function openManagement(path:string,scope:string,title:string):void {
    if (busy.value || loginRequired.value || managementBusy.value || !managementUrl(path,window.location.href,scope)) return;
    if (scope === 'accounts') { openSettings('Contas'); return; }
    closeContextMenu(); settingsDialog.value?.close();  managementScope=scope; managementTitle.value=title; managementChanged=false;
    managementBody.value?.replaceChildren(); managementDialog.value?.showModal(); void managementLoad(path);
}
function managementClick(event:MouseEvent):void {
    const a=(event.target as Element).closest('a'); if(!a) return; event.preventDefault(); if(!managementBusy.value) void managementLoad(a.href);
}
function managementSubmit(event:SubmitEvent):void {
    event.preventDefault(); if(managementBusy.value || !(event.target instanceof HTMLFormElement)) return;
    const form=event.target; const body=new FormData(form,event.submitter ?? undefined); managementChanged=true;
    void managementLoad(form.action,body);
}
function resetManagement():void {
    managementRequest?.abort(); managementRequest=null; managementBusy.value=false;
    activeManagementBody()?.replaceChildren(); managementError.value='';
    
    if(managementChanged && isHome.value && !loginRequired.value) void loadVaults(); managementChanged=false;
}
function closeManagement():void { resetManagement(); }
function closeSettings():void { settingsActive.value=false; }
function chooseSettingsPage(page:string):void {
    if (!managementBusy.value && settingsPages.some(item=>item.name===page)) settingsPage.value=page;
}
const graphOpen=ref(false);
const graphTabOpen=ref(false);
const graphData=ref<GraphData|null>(null);
async function openGraph():Promise<void> {
    if(busy.value || currentVaultId.value===null) return;
    graphTabOpen.value=true; graphOpen.value=true; graphData.value=null; busy.value=true; error.value='';
    try { const result=(await api<Envelope<GraphData>>('/api/vaults/'+currentVaultId.value+'/graph')).data; graphData.value=result; await nextTick(); document.getElementById('mind-map-heading')?.focus(); }
    catch(reason) { reportFailure(reason); } finally {busy.value=false;}
}
function hideGraph():void {graphOpen.value=false;graphData.value=null;}
function closeGraph():void {hideGraph();graphTabOpen.value=false;}
async function openGraphNote(id:string):Promise<void> {if(busy.value)return; await selectNote(id);}

const vaults = ref<Vault[]>([]);
const notes = ref<NoteSummary[]>([]);
const createFolders = ref<{ id: number; path: string }[]>([]);
const folders = ref<LibraryFolder[]>([]);
const expandedFolders = ref<number[]>([]);
const libraryScroll = ref<HTMLElement | null>(null);
const documentScroll = ref<HTMLElement | null>(null);
let workspaceSaveTimer: number | undefined;
const searchField = ref<HTMLInputElement | null>(null);
const createFolder = ref<number | null>(null);
const tabIds = ref<string[]>([]);
const noteFilter = ref('');
const filterOpen = ref(false);
const filterField = ref<HTMLInputElement | null>(null);
function toggleFilter(): void {
    filterOpen.value = !filterOpen.value;
    if (filterOpen.value) void nextTick().then(() => filterField.value?.focus());
    else noteFilter.value = '';
}
// O painel lateral continua efêmero; expansões e posição são preferências por cofre.
const narrowLayout = () => window.matchMedia('(max-width: 56rem)').matches;
const libraryOpen = ref(!narrowLayout());
const libraryView = ref<'files' | 'search'>('files');
type LayoutSize = 'compact' | 'normal' | 'wide';
const panelSize = ref<LayoutSize>('normal');
const readingSize = ref<LayoutSize>('normal');
function toggleLibrary(): void { if (graphOpen.value) { if(!busy.value){hideGraph();libraryOpen.value=true;} return; } libraryOpen.value = !libraryOpen.value; }
function showLibrary(view: 'files' | 'search'): void {
    if (busy.value) return;
    hideGraph(); libraryView.value = view;
    libraryOpen.value = true;
    if (view === 'search') void nextTick().then(() => searchField.value?.focus());
}
function toggleFolder(id: number): void {
    expandedFolders.value = expandedFolders.value.includes(id)
        ? expandedFolders.value.filter(value => value !== id) : [...expandedFolders.value, id];
}
function toggleAllFolders(): void {
    if (busy.value || noteFilter.value.trim()) return;
    expandedFolders.value = expandedFolders.value.length ? [] : folders.value.map(folder => folder.id);
}
const editorTitle = ref<HTMLInputElement | null>(null);
const currentVaultId = ref<number | null>(null);
const currentNote = ref<Note | null>(null);
const draftTitle = ref('');
const draftBody = ref('');
const busy = ref(false);
const savingNote = ref(false);
const autosavePaused = ref(false);
let autosaveTimer: number | undefined;
const suspendedDraft = ref(false);
const loginRequired = ref(false);
const message = ref('Pronto');
const error = ref('');
const previewMode = ref<'source' | 'read' | 'split'>('source');
type Preview = { html: string; blocks?: RenderedBlock[]; frontmatter?: NoteFrontmatter | null; metadata: { tags: string[]; outline: { ordinal: number; level: number; text: string }[]; properties: Record<string, unknown>; links: { kind: string; destination: string }[] } | null; version: number };
const preview = ref<Preview | null>(null);
const openingNote = ref(false);
const previewLoading = ref(false);
const previewFailed = ref(false);
const blockEditing = ref(false);
const readingFrontmatter = computed<NoteFrontmatter | null>(() => {
    const value = preview.value;
    if (!value) return null;
    if (value.frontmatter !== undefined) return value.frontmatter;
    const properties = value.metadata?.properties;
    return properties && Object.keys(properties).length ? { properties, raw: null } : null;
});
const readingHtml = computed(() => preview.value?.html ?? '');
async function followWiki(event:MouseEvent):Promise<void>{
    const file = (event.target as Element).closest<HTMLElement>('[data-file-link]');
    if (file) {
        const id = file.dataset.fileLink;
        if (id && !busy.value && !dirty.value && notes.value.some(note => note.id === id && note.original_sha256 && note.vault_id === currentVaultId.value)) await selectNote(id);
        return;
    }
    const target=(event.target as Element).closest<HTMLElement>('[data-wikilink]');
    if(!target || busy.value || dirty.value || !currentNote.value)return;
    const destination=target.dataset.wikilink; if(!destination)return;
    // A resolução deve vir do backend e corresponder à versão exibida.
    await loadReferences();
    const link=references.value?.links.find(item=>item.destination===destination&&item.state==='resolved'&&item.id);
    if (link?.id) {
        const fragment = destination.includes('#') ? destination.slice(destination.indexOf('#') + 1) : '';
        const vault = currentVaultId.value;
        await selectNote(link.id, 'read');
        if (fragment && currentVaultId.value === vault && currentNote.value?.id === link.id && !dirty.value && !busy.value) {
            if (previewMode.value === 'source' || !preview.value) await showPreview('read');
            await nextTick();
            if (currentVaultId.value !== vault || currentNote.value?.id !== link.id || !preview.value) return;
            const headings = [...document.querySelectorAll<HTMLElement>('.markdown-rendered h1,.markdown-rendered h2,.markdown-rendered h3,.markdown-rendered h4,.markdown-rendered h5,.markdown-rendered h6')]
                .filter(heading => (heading.textContent ?? '').replace(/\s+/gu, ' ').trim() === fragment);
            if (headings.length === 1) {
                const heading = headings[0];
                if (!heading.getClientRects().length) { heading.closest('.rendered-note')?.dispatchEvent(new Event('cianita:expand-sections')); await nextTick(); }
                heading.scrollIntoView({ block: 'start' });
            }
            else message.value = 'Título não localizado na prévia atual.';
        }
    }
    else message.value='Destino não resolvido neste cofre. A referência pode estar ausente, ambígua ou indisponível.';
}

type NoteReferences = { available: boolean; version: number; links: { destination: string; state: string; id: string | null }[]; backlinks: { id: string; title: string }[] };
const references = ref<NoteReferences | null>(null);
const searchTerm = ref('');
const searchResults = ref<{ id: string; vault_id: number; title: string; version: number }[] | null>(null);
const searchPartial = ref(false);
const conflict = ref(false);
const remoteNote = ref<Note | null>(null);
watch(draftBody, () => { if (!blockEditing.value) preview.value = null; previewFailed.value = false; references.value = null; }, { flush: 'sync' });
watch(currentNote, () => { closeContextMenu(); blockEditing.value = false; preview.value = null; previewFailed.value = false; references.value = null; }, { flush: 'sync' });
watch(previewMode, () => { if (blockEditing.value) { blockEditing.value = false; preview.value = null; } }, { flush: 'sync' });
// Abrir o grafo desmonta o trecho ativo, mas nunca perde o rascunho nem deixa a prévia antiga editável.
watch(graphOpen, open => { if (open && blockEditing.value) { blockEditing.value = false; preview.value = null; } }, { flush: 'sync' });
watch(searchTerm, () => { searchResults.value = null; searchPartial.value = false; }, { flush: 'sync' });


const spaceVaults = computed(() => filterSpaceVaults(spaceVisibleVaults.value, spaceSection.value, spacePreferences.value, spaceSearch.value, spaceOrder.value));
const selectedVault = computed(() => spaceVaults.value.find(v => v.id === selectedVaultId.value) ?? null);
const transfersOpen = ref(false);
const sectionTitle = computed(() => transfersOpen.value ? 'Importação e exportação' : homeSections.find(section => section.id === spaceSection.value)?.label ?? 'Meu espaço');
const menuVault = computed(() => menu.value?.kind === 'vault' ? vaults.value.find(v => v.id === menu.value?.vaultId) ?? null : null);
const trash = ref<TrashEntry[]>([]);
const trashCursor = ref<string | null>(null);
const trashLoaded = ref(false);
const canEmptyTrash = ref(false);
const trashSelection = ref<string | null>(null);
const selectedTrash = computed(() => trash.value.find(item => trashKey(item) === trashSelection.value));
const trashTrigger = ref<HTMLElement | null>(null);
function trashMenu(event: MouseEvent | KeyboardEvent, item: TrashEntry): void {
    if (busy.value) return;
    closeContextMenu();
    trashSelection.value = trashKey(item);
    trashTrigger.value = event.currentTarget as HTMLElement;
    const box = trashTrigger.value.getBoundingClientRect();
    void positionMenu(event instanceof MouseEvent && event.type === 'contextmenu' ? event.clientX : box.left,
        event instanceof MouseEvent && event.type === 'contextmenu' ? event.clientY : box.bottom, 'trash');
}
async function deleteSpaceVault(vault:Vault):Promise<void> {
    closeContextMenu();
    if (busy.value || loginRequired.value || vault.access_origin !== 'owned' || !spaceVisibleVaults.value.some(v => v.id === vault.id)) return;
    if (!await confirmSpaceDelete(vault.name) || busy.value || loginRequired.value || !isHome.value || !spaceVisibleVaults.value.some(v => v.id === vault.id && v.access_origin === 'owned')) return;
    busy.value=true;
    try {
        await api('/api/vaults/'+vault.id,'DELETE');
        vaults.value=vaults.value.filter(v=>v.id!==vault.id); selectedVaultId.value=null;
        dismissHomeNotice(); undoVaultId.value=vault.id; message.value='Cofre enviado à lixeira';
    } catch(reason) {reportFailure(reason);} finally {busy.value=false;}
}
async function deleteTreeFolder(id:number):Promise<void> {
    closeContextMenu();
    const vault=currentVault.value;
    if(!vault || vault.access_origin!=='owned' || busy.value || !canDiscard() || !window.confirm('Excluir esta pasta e seu conteúdo? Você poderá restaurá-los pela lixeira durante 30 dias.'))return;
    busy.value=true;
    try {
        const tree=(await api<Envelope<{vault_id:number;tree_version:number;can_manage:boolean;folders:(LibraryFolder & {version:number})[]}>>('/api/vaults/'+vault.id+'/folders')).data;
        const folder=tree.folders.find(f=>f.id===id&&!f.archived);
        if(!tree.can_manage || tree.vault_id!==vault.id || !folder)throw new ApiFailure(409,'A pasta foi alterada. Atualize o cofre.');
        await api('/api/vaults/'+vault.id+'/folders/'+id+'/actions/archive','POST',{tree_version:tree.tree_version,version:folder.version});
        await openVault(vault.id, [...expandedFolders.value]); libraryOpen.value=true; message.value='Pasta enviada à lixeira';
    } catch(reason) {reportFailure(reason);} finally {busy.value=false;}
}

type VaultUsage = {id:number;name:string;markdown_bytes:number;measurement_complete:boolean;measured_objects:number;total_objects:number;unavailable_objects:number};
type SpaceUsage = {original_bytes?:number;by_vault?:VaultUsage[];breakdown_partial?:boolean;vaults:number;notes:number;revisions:number;markdown_bytes:number;measurement_complete:boolean;measured_objects:number;total_objects:number;unavailable_objects:number};
const usage = ref<SpaceUsage | null>(null);
const usageLoaded = ref(false);
const usageRows = computed(() => [...(usage.value?.by_vault ?? [])].sort((a,b)=>b.markdown_bytes-a.markdown_bytes||a.name.localeCompare(b.name,'pt-BR')));


async function loadTrash(more = false): Promise<void> {
    if (busy.value || !isHome.value || loginRequired.value || (more && !trashCursor.value)) return;
    closeContextMenu();
    trashSelection.value = null;
    busy.value = true;
    if (!more) { trash.value = []; trashCursor.value = null; trashLoaded.value = false; canEmptyTrash.value = false; }
    try {
        const result = await api<{items:TrashEntry[];next_cursor:string|null;can_empty:boolean}>(
            '/api/space/trash' + (more ? '?cursor=' + encodeURIComponent(trashCursor.value!) : ''));
        trash.value = mergeTrash(more ? trash.value : [], result.items);
        trashCursor.value = result.next_cursor;
        canEmptyTrash.value = result.can_empty;
        trashLoaded.value = true;
    } catch(reason) { reportFailure(reason); } finally { busy.value = false; }
}
async function restoreTrash(item: TrashEntry): Promise<void> {
    closeContextMenu();
    if (busy.value || !item.can_restore || !trash.value.some(row => trashKey(row) === trashKey(item))) return;
    if (!window.confirm('Restaurar este item no local original?')) return;
    busy.value = true;
    error.value = '';
    let restored = false;
    try {
        const base = '/api/vaults/'+item.vault_id;
        if (item.kind === 'vault') {
            await api(base+'/restore','POST');
        } else if (item.kind === 'folder') {
            const tree = (await api<Envelope<{vault_id:number;tree_version:number;can_manage:boolean;folders:LibraryFolder[]}>>(base+'/folders')).data;
            if(tree.vault_id!==item.vault_id || !tree.can_manage || !tree.folders.some(f=>f.id===item.id&&f.archived)) throw new ApiFailure(409,'A pasta foi alterada. Atualize a lixeira.');
            await api(base+'/folders/'+item.id+'/actions/restore','POST',{tree_version:tree.tree_version,version:item.version});
        } else {
            await api(base+'/notes/'+item.id+'/restore','POST',{version:item.version});
        }
        restored = true;
        trash.value = trash.value.filter(row => trashKey(row) !== trashKey(item));
        if (item.kind === 'vault') vaults.value = (await api<Envelope<Vault[]>>('/api/vaults')).data.filter(isVisibleVault);
        importNotice.value = 'Item restaurado no local original.';
    } catch(reason) { reportFailure(reason); } finally { busy.value = false; }
    if (restored) await loadTrash();
}
async function emptyTrash(): Promise<void> {
    closeContextMenu();
    if (busy.value || !canEmptyTrash.value) return;
    if (!window.confirm('Excluir definitivamente todos os itens dos seus cofres na lixeira, inclusive os ainda não listados? Não será possível restaurá-los pela Cianita.')) return;
    busy.value = true;
    error.value = '';
    try {
        const result = await api<{removed:number;deferred:number}>('/api/space/trash/empty','POST',{confirm:true});
        importNotice.value = result.deferred ? 'Limpeza parcial. Há itens ou objetos com pendências; consulte a administração.' : 'Lixeira dos seus cofres esvaziada.';
    } catch(reason) { reportFailure(reason); } finally { busy.value = false; }
    await loadTrash();
}
async function loadUsage(): Promise<void> {
    if (busy.value || !isHome.value || loginRequired.value) return;
    busy.value=true; usage.value=null; usageLoaded.value=false;
    try { usage.value=(await api<Envelope<SpaceUsage>>('/api/space/usage')).data; usageLoaded.value=true; }
    catch(reason) { reportFailure(reason); } finally { busy.value=false; }
}
function selectSpaceVault(id:number):void { if (!busy.value) { selectedVaultId.value=id; closeContextMenu(); } }
function vaultMenu(event:MouseEvent,id:number):void { if (busy.value) return; selectedVaultId.value=id; closeContextMenu(); const box=(event.currentTarget as HTMLElement).getBoundingClientRect(); void positionMenu(event.type==='contextmenu'?event.clientX:box.left,event.type==='contextmenu'?event.clientY:box.bottom,'vault',undefined,undefined,id); }
function formatBytes(bytes:number):string { if(!Number.isFinite(bytes)||bytes<0) return '—'; const gb = bytes >= 1_000_000_000; const amount = bytes / (gb ? 1_000_000_000 : 1_000_000); const digits = amount > 0 && amount < 1 ? Math.min(6, 1 - Math.floor(Math.log10(amount))) : 2; return amount.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: digits }) + (gb ? ' GB' : ' MB'); }
function formatDate(value?: string | null):string { if(!value) return '—'; const date=new Date(value); return Number.isNaN(date.valueOf())?'—':date.toLocaleDateString('pt-BR',{day:'2-digit',month:'short',year:'numeric'}); }
async function renameSpaceVault(vault:Vault):Promise<void> {
    closeContextMenu(); if(busy.value || vault.access_origin!=='owned') return;
    const name=await askCreationName('rename',vault.name); if(!name || name===vault.name || busy.value || loginRequired.value || !isHome.value || !vaults.value.some(v=>v.id===vault.id && v.access_origin==='owned')) return;
    busy.value=true; error.value='';
    try { const current=await api<Envelope<{vault_id:number;tree_version:number|null;can_manage:boolean}>>('/api/vaults/'+vault.id+'/folders');
        if(current.data.vault_id!==vault.id || !current.data.can_manage || current.data.tree_version===null) throw new ApiFailure(403,uiError(403));
        await api('/api/vaults/'+vault.id+'/folders/rename-vault','POST',{name,tree_version:current.data.tree_version});
        vaults.value=(await api<Envelope<Vault[]>>('/api/vaults')).data.filter(isVisibleVault); message.value='Cofre renomeado';
    } catch(reason) {reportFailure(reason);} finally {busy.value=false;}
}

const currentVault = computed(() => vaults.value.find((v) => v.id === currentVaultId.value && isVisibleVault(v)) ?? null);
watch(() => browserTabTitle(currentVault.value, loginRequired.value), title => {
    document.title = title;
}, { immediate: true, flush: 'sync' });
const canCreateRoot = computed(() => mayEdit(currentVault.value));
const canCreate = computed(() => currentVault.value !== null && (createFolder.value === null ? canCreateRoot.value : createFolders.value.some(folder => folder.id === createFolder.value)));
const canEdit = computed(() => currentNote.value ? !currentNote.value.edit_locked && !currentNote.value.password_locked && (currentNote.value.can_edit ?? canCreateRoot.value) : canCreateRoot.value);
const protectionDialog = ref<HTMLDialogElement | null>(null);
const protectionPassword = ref<HTMLInputElement | null>(null);
const protectionTarget = ref<{vault: number; id: string; version: number; enabled: boolean} | null>(null);
const canManageProtection = computed(() => currentVault.value?.access_origin === 'owned' && !!currentNote.value && !currentNote.value.original_sha256);
const readingOnly = computed(() => !!(currentNote.value?.edit_locked || currentNote.value?.password_locked));
function requestPasswordProtection(): void {
    const note = currentNote.value;
    if (!note || !canManageProtection.value || busy.value || dirty.value || conflict.value || suspendedDraft.value) return;
    protectionTarget.value = {vault: note.vault_id, id: note.id, version: note.version, enabled: !note.password_locked};
    protectionDialog.value?.showModal();
}
function clearProtectionDialog(): void {
    if (protectionPassword.value) protectionPassword.value.value = '';
    protectionTarget.value = null;
}
async function submitPasswordProtection(): Promise<void> {
    const target = protectionTarget.value;
    const password = protectionPassword.value?.value;
    const note = currentNote.value;
    if (!target || !password || !note || busy.value || note.id !== target.id || note.version !== target.version || currentVaultId.value !== target.vault) return;
    if (protectionPassword.value) protectionPassword.value.value = '';
    protectionDialog.value?.close();
    await changeNoteProtection('password', target.enabled, password);
}
async function changeNoteProtection(kind: 'edit' | 'password', enabled: boolean, password?: string): Promise<void> {
    const note = currentNote.value;
    if (!note || !canManageProtection.value || busy.value || dirty.value || conflict.value || suspendedDraft.value) return;
    const {id, vault_id: vault, version} = note;
    busy.value = true;
    error.value = '';
    // Nenhum corpo antigo permanece montado se o servidor confirmar ou a resposta se perder.
    clearNote(); references.value = null; searchResults.value = null; closeGraph();
    let failure: unknown = null;
    try {
        const result = await api<Envelope<{id:string;vault_id:number;version:number;edit_locked:boolean;password_locked:boolean}>>('/api/vaults/'+vault+'/notes/'+id+'/protection', 'POST', {kind, enabled, version, ...(kind === 'password' ? {password} : {})});
        if (result.data.id !== id || result.data.vault_id !== vault || result.data.version < version || result.data[kind === 'edit' ? 'edit_locked' : 'password_locked'] !== enabled) throw new ApiFailure(409, uiError(409));
    } catch (reason) { failure = reason; }
    finally { password = undefined; }
    try {
        if (failure instanceof ApiFailure && isAccessLoss(failure.status)) throw failure;
        // Consulta autoritativa, também se a alteração não foi confirmada.
        await openNote(id, 'read');
        if (failure) error.value = failure instanceof ApiFailure && failure.status === 422 && kind === 'password' ? 'Senha incorreta ou solicitação inválida.' : 'Alteração não confirmada. Confira o estado atual da nota.';
        else message.value = kind === 'edit' ? (enabled ? 'Edição bloqueada' : 'Edição liberada') : (enabled ? 'Nota protegida por senha' : 'Proteção por senha removida');
    } catch (reason) { reportFailure(reason); }
    finally { busy.value = false; }
}
const tabs = computed(() => visibleTabs(currentVault.value?.id ?? null, notes.value, tabIds.value));
const breadcrumb = computed(() => libraryBreadcrumb(currentVault.value, currentNote.value, folders.value));
const activeLogicalPath = computed(() => currentVault.value && currentNote.value ? fullLogicalFilePath(currentVault.value, currentNote.value, folders.value) : null);
const rows = computed(() => libraryRows(currentVaultId.value, folders.value, notes.value, expandedFolders.value, noteFilter.value));
const isHome = computed(() => currentVaultId.value === null);
const wordCount = computed(() => draftBody.value.trim() ? draftBody.value.trim().split(/\s+/u).length : 0);
const dirty = computed(() => currentNote.value !== null &&
    (draftTitle.value !== currentNote.value.title || draftBody.value !== currentNote.value.body));

const status = computed(() => savingNote.value ? {label:'Salvando…',tone:''} : workspaceStatus(busy.value, error.value, dirty.value, suspendedDraft.value, message.value));

let pendingCreate: { vault: number; folder: number | null; title: string; key: string } | null = null;
let pendingImport: { vault: number; folder: number | null; title: string; body: string; key: string } | null = null;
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
            ...(payload !== undefined && !(payload instanceof FormData) ? { 'Content-Type': 'application/json' } : {}),
        },
        body: payload instanceof FormData ? payload : payload === undefined ? undefined : JSON.stringify(payload),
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
    activeLine.value=null; lineUndo=[]; lineRedo=[];
    autosavePaused.value=false;
    closeContextMenu();
    history.value = []; historySelection.value = null; historyMore.value = false;
    if (historyDialog.value?.open) historyDialog.value.close();
    preview.value = null;
    previewFailed.value = false;
    previewMode.value = 'source';
    conflict.value = false;
    remoteNote.value = null;
    currentNote.value = null;
    draftTitle.value = '';
    draftBody.value = '';
    suspendedDraft.value = false;
}

function clearContext(): void {
    closeGraph();
    currentVaultId.value = null;
    trash.value=[]; trashCursor.value=null; trashLoaded.value=false; canEmptyTrash.value=false; trashSelection.value=null; usage.value=null; usageLoaded.value=false; selectedVaultId.value=null;
    notes.value = [];
    createFolders.value = [];
    folders.value = [];
    expandedFolders.value = [];
    createFolder.value = null;
    tabIds.value = [];
    noteFilter.value = '';
    filterOpen.value = false;
    searchTerm.value = '';
    searchResults.value = null;
    searchPartial.value = false;
    clearNote();
}

function reportFailure(reason: unknown): void {
    importNotice.value = '';
    closeGraph();
    closeContextMenu();
    history.value = []; historySelection.value = null; historyMore.value = false;
    if (historyDialog.value?.open) historyDialog.value.close();
    if (protectionDialog.value?.open) protectionDialog.value.close();
    clearProtectionDialog();
    if (requestLifetime.signal.aborted) return;
    if (reason instanceof ApiFailure && (isAccessLoss(reason.status) || reason.status === 423)) {
        if (importActive.value) { importAccessLost = true; importStopping.value = true; dismissImportAlert(); }
        else if (reason.status === 401) { closeImportPanel(); dismissImportAlert(); }
        deleteDialog.value?.close('cancel');
        managementDialog.value?.close();
        settingsDialog.value?.close(); helpDialog.value?.close();
        activeLine.value=null;lineUndo=[];lineRedo=[];
        pendingCreate = null;
        pendingImport = null;
        pendingSave = null;
        if (currentVaultId.value !== null) forgetWorkspaceSession(workspaceStorage(), accountId, currentVaultId.value);
        const state = deniedEditor(dirty.value || suspendedDraft.value, draftTitle.value, draftBody.value);
        // Nunca mostrar ou enviar conteúdo após uma negação observada.
        currentVaultId.value = null;
        preview.value = null;
        references.value = null;
        previewMode.value = 'source';
        conflict.value = false;
        remoteNote.value = null;
        searchTerm.value = '';
        searchResults.value = null;
        searchPartial.value = false;
        currentNote.value = state.note;
        notes.value = [];
        createFolders.value = [];
        folders.value = [];
        expandedFolders.value = [];
        createFolder.value = null;
        tabIds.value = [];
        noteFilter.value = '';
        filterOpen.value = false;
        vaults.value = []; trash.value=[]; trashCursor.value=null; trashLoaded.value=false; canEmptyTrash.value=false; trashSelection.value=null; usage.value=null; usageLoaded.value=false; selectedVaultId.value=null;
        suspendedDraft.value = state.suspended;
        draftTitle.value = state.title;
        draftBody.value = state.body;
        const hadDraft = state.suspended;
        loginRequired.value = reason.status === 401;
        if (loginRequired.value && !hadDraft) window.location.assign('/login');
        error.value = hadDraft
            ? 'Acesso indisponível. Rascunho oculto em memória, sem recuperação disponível. Atualizar exige confirmar o descarte.'
            : reason.status === 423 ? 'Nota bloqueada. Reabra o cofre para consultar seu estado.' : 'Acesso indisponível. Atualize os cofres ou entre novamente.';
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
    persistWorkspace();
    busy.value = true;
    error.value = '';
    try {
        const previous = currentVaultId.value;
        const previousExpanded = [...expandedFolders.value];
        const result = await api<Envelope<Vault[]>>('/api/vaults');
        const selected = previous === null ? null : refreshedSelection(result.data, previous);
        vaults.value = result.data.filter(isVisibleVault);
        loginRequired.value = false;
        if (previous !== null && selected === null) forgetWorkspaceSession(workspaceStorage(), accountId, previous);
        clearContext();
        if (selected !== null) await openVault(selected, previousExpanded);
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
async function openVault(id: number, expanded?: number[]): Promise<void> {
    const stored = readWorkspaceSession(workspaceStorage(), accountId, id);
    clearContext();
    // Carregar ambas as projeções antes de publicar o cofre; sem árvore provisória plana.
    const [result, tree] = await Promise.all([
        api<Envelope<NoteSummary[]>>('/api/vaults/' + id + '/notes'),
        api<Envelope<{ vault_id: number; folders: LibraryFolder[] }>>('/api/vaults/' + id + '/folders'),
    ]).catch(reason => {
        if (reason instanceof ApiFailure && isAccessLoss(reason.status)) forgetWorkspaceSession(workspaceStorage(), accountId, id);
        throw reason;
    });
    if (tree.data.vault_id !== id || loginRequired.value || requestLifetime.signal.aborted) throw new ApiFailure(403, uiError(403));
    const visibleNotes = result.data.filter(note => note.vault_id === id);
    const visibleFolders = tree.data.folders.filter(folder => !folder.archived);
    const restored = authorizedSession(expanded === undefined ? stored : {...stored, expanded}, id, visibleFolders, visibleNotes);
    notes.value = visibleNotes;
    folders.value = visibleFolders;
    expandedFolders.value = restored.expanded;
    tabIds.value = restored.tabs;
    graphTabOpen.value = restored.graphTab;
    createFolders.value = visibleFolders.filter(folder => folder.can_create === true).map(({ id, path }) => ({ id, path }));
    currentVaultId.value = id;
    createFolder.value = canCreateRoot.value ? null : createFolders.value[0]?.id ?? null;
    libraryView.value = 'files';
    libraryOpen.value = true;
    // Só abrir conteúdo através do GET/preview normais, depois da projeção autorizada.
    if (restored.active) {
        const saved = restored.position;
        continuousEnabled.value = saved?.continuous ?? continuousEnabled.value;
        await openNote(restored.active, saved?.mode ?? defaultMode.value);
        await nextTick();
        const note = currentNote.value;
        if (note && !note.password_locked && note.id === restored.active) {
            const position = compatiblePosition(saved, note.version, previewMode.value, useContinuous.value);
            if (position && (previewMode.value === 'source' || preview.value || note.original_sha256)) restoreWorkspacePosition(position);
        }
    }
    await nextTick();
    if (libraryScroll.value) libraryScroll.value.scrollTop = restored.libraryTop;
}

async function selectVault(id: number): Promise<void> {
    if (importActive.value) { showImportAlert('Aguarde a fila de importação antes de abrir um cofre.', false); return; }
    if (busy.value || !vaults.value.some((vault) => vault.id === id && isVisibleVault(vault)) || !canDiscard()) return;
    busy.value = true;
    error.value = '';
    try {
        await openVault(id);
        markVisit(id);
        libraryView.value = 'files';
        libraryOpen.value = true;
    } catch (reason) {
        reportFailure(reason);
    } finally {
        busy.value = false;
    }
}

async function openNote(id: string, mode: 'source' | 'read' | 'split' = defaultMode.value): Promise<void> {
    closeContextMenu();
    clearHistory();
    activeLine.value=null;lineUndo=[];lineRedo=[];
    const vault = currentVaultId.value;
    if (vault === null) return;
    openingNote.value = true;
    try {
        const result = await api<Envelope<Note>>('/api/vaults/' + vault + '/notes/' + id);
        if (result.data.vault_id !== vault || currentVaultId.value !== vault || result.data.id !== id) throw new ApiFailure(403, uiError(403));
        hideGraph();
        tabIds.value = openTabId(tabIds.value, id);
        conflict.value = false;
        autosavePaused.value=false;
        remoteNote.value = null;
        // Selecionar o modo ANTES de publicar a fonte. Não usar origem como fallback.
        previewMode.value = result.data.edit_locked || result.data.password_locked ? 'read' : mode;
        preview.value = null;
        previewFailed.value = false;
        currentNote.value = result.data;
        const {body: _body, document: _document, ...summary} = result.data;
        notes.value = notes.value.map(item => item.id === id ? summary : item);
        references.value = null;
        draftTitle.value = result.data.title;
        draftBody.value = result.data.body;
        message.value = result.data.password_locked ? 'Nota protegida' : result.data.original_sha256 || result.data.edit_locked ? 'Somente leitura' : 'Nota carregada';
        if (!result.data.original_sha256 && !result.data.password_locked && previewMode.value !== 'source') {
            try { await loadPreview(previewMode.value, false); }
            catch (reason) {
                if (!(reason instanceof ApiFailure && [413, 422, 429].includes(reason.status))) throw reason;
                message.value = 'Nota carregada · prévia indisponível';
            }
        }
    } finally { openingNote.value = false; }
}

async function selectNote(id: string, mode: 'source' | 'read' = defaultMode.value): Promise<void> {
    if (busy.value) return;
    if (currentNote.value?.id === id && graphOpen.value) { hideGraph(); return; }
    if (currentNote.value?.id === id || busy.value || currentVault.value === null || !notes.value.some((note) => note.id === id && note.vault_id === currentVaultId.value) || !canDiscard()) return;
    busy.value = true;
    error.value = '';
    try {
        await openNote(id, mode);
        hideGraph();
        await nextTick();
        if (narrowLayout()) libraryOpen.value = false;
        await nextTick();
        if (previewMode.value === 'source') editorTitle.value?.focus();
        else document.getElementById('editor-pane')?.focus();
    } catch (reason) {
        reportFailure(reason);
    } finally {
        busy.value = false;
    }
}

// Atualizar somente as projeções autorizadas do cofre; nunca transmitir o texto digitado.
async function navigateLogicalPath(path: string): Promise<'opened' | 'invalid' | 'cancelled'> {
    const vault = currentVault.value;
    if (!vault || busy.value || loginRequired.value) return 'cancelled';
    busy.value = true;
    try {
        const base = '/api/vaults/' + vault.id;
        const [listing, tree] = await Promise.all([
            api<Envelope<NoteSummary[]>>(base + '/notes'),
            api<Envelope<{ vault_id: number; vault_name: string; folders: LibraryFolder[] }>>(base + '/folders'),
        ]);
        if (currentVaultId.value !== vault.id || tree.data.vault_id !== vault.id) throw new ApiFailure(403, uiError(403));
        const visible = listing.data.filter(note => note.vault_id === vault.id);
        const visibleFolders = tree.data.folders.filter(folder => !folder.archived);
        // Se a projeção nova comprovar perda do acesso atual, a proteção de rascunho prevalece sobre o aviso de caminho.
        const active = currentNote.value;
        const freshActive = visible.find(note => note.id === active?.id);
        if (active && !freshActive) throw new ApiFailure(403, uiError(403));
        if (active && freshActive?.password_locked && !active.password_locked) throw new ApiFailure(423, uiError(423));
        const id = resolveLogicalFilePath(path, {id: vault.id, name: tree.data.vault_name}, visible, visibleFolders);
        if (id === null) return 'invalid';
        if (currentNote.value?.id === id) return 'opened';
        notes.value = visible;
        folders.value = visibleFolders;
        expandedFolders.value = retainExpandedFolders(visibleFolders, expandedFolders.value);
        createFolders.value = visibleFolders.filter(folder => folder.can_create).map(({id, path}) => ({id, path}));
        if (createFolder.value !== null && !createFolders.value.some(folder => folder.id === createFolder.value)) createFolder.value = canCreateRoot.value ? null : createFolders.value[0]?.id ?? null;
        // A abertura normal revalida ACL e versão no servidor e protege o rascunho.
        busy.value = false;
        await selectNote(id);
        return currentNote.value?.id === id ? 'opened' : 'cancelled';
    } catch (reason) { reportFailure(reason); return 'cancelled'; }
    finally { busy.value = false; }
}

// Movimento dentro do cofre, com prévia e confirmação no contrato existente.
type MoveTree = { vault_id:number; tree_version:number; can_manage:boolean; folders:(LibraryFolder & {version:number})[]; notes:{id:string;title:string;folder_id:number|null;version:number}[] };
const moveDialog = ref<HTMLDialogElement|null>(null);
const moveTarget = ref<{vaultId:number;kind:'folder'|'file';id:number|string;title:string;version:number;treeVersion:number;parent:number|null}|null>(null);
const moveChoices = ref<{id:number;path:string}[]>([]);
const moveDestination = ref<number|null>(null);
async function openMove(kind:'folder'|'file', id:number|string):Promise<void> {
    closeContextMenu();
    const vault = currentVault.value;
    if (!vault || vault.access_origin!=='owned' || busy.value) return;
    if (dirty.value || suspendedDraft.value) { error.value='Salve as alterações antes de mover um item.'; return; }
    busy.value=true; error.value='';
    try {
        const tree=(await api<Envelope<MoveTree>>('/api/vaults/'+vault.id+'/folders')).data;
        if (tree.vault_id!==vault.id || !tree.can_manage) throw new ApiFailure(403,uiError(403));
        const folder = kind==='folder' ? tree.folders.find(f=>f.id===id&&!f.archived) : undefined;
        const note = kind==='file' ? tree.notes.find(n=>n.id===id) : undefined;
        if (!folder && !note) throw new ApiFailure(409,'Item alterado. Atualize o cofre.');
        const parent=folder ? folder.parent_id : note!.folder_id;
        moveTarget.value={vaultId:vault.id,kind,id,title:folder?.name??note!.title,version:folder?.version??note!.version,treeVersion:tree.tree_version,parent};
        moveDestination.value=parent;
        moveChoices.value=tree.folders.filter(f=>!f.archived && (!folder || (f.id!==folder.id&&!f.path.startsWith(folder.path+'/')))).map(f=>({id:f.id,path:f.path}));
        moveDialog.value?.showModal();
    } catch(reason) {reportFailure(reason);} finally {busy.value=false;}
}
async function confirmMove():Promise<void> {
    const target=moveTarget.value;
    if (!target || busy.value || currentVaultId.value!==target.vaultId || dirty.value || suspendedDraft.value || moveDestination.value===target.parent) return;
    const base='/api/vaults/'+target.vaultId;
    const path=target.kind==='folder'?base+'/folders/'+target.id+'/actions/move':base+'/folders/notes/'+target.id+'/move';
    const data={parent_id:moveDestination.value,tree_version:target.treeVersion,version:target.version};
    busy.value=true;error.value='';
    try {
        const preview=(await api<Envelope<{preview:{from:string;to:string;warning:string}}>>(path,'POST',data)).data.preview;
        if (!window.confirm('Mover de '+preview.from+' para '+preview.to+'? '+preview.warning)) return;
        await api(path,'POST',{...data,confirm:true});
        moveDialog.value?.close();
        const tree=(await api<Envelope<MoveTree>>(base+'/folders')).data;
        const list=(await api<Envelope<NoteSummary[]>>(base+'/notes')).data;
        if (tree.vault_id!==target.vaultId) throw new ApiFailure(403,uiError(403));
        folders.value=tree.folders.filter(f=>!f.archived);
        expandedFolders.value=retainExpandedFolders(folders.value, expandedFolders.value);
        createFolders.value=folders.value.filter(f=>f.can_create).map(({id,path})=>({id,path}));
        notes.value=list.filter(n=>n.vault_id===target.vaultId);
        searchResults.value=null; searchPartial.value=false; closeGraph();
        if(target.kind==='file' && currentNote.value?.id===target.id) await openNote(String(target.id));
        message.value='Item movido';
    } catch(reason) { moveDialog.value?.close(); reportFailure(reason); } finally {busy.value=false;}
}

// Native modal: browser manages modal focus containment and Escape. No persisted draft.
const nameDialog = ref<HTMLDialogElement | null>(null);
const creationKind = ref<'vault' | 'note' | 'rename' | 'extract'>('vault');
const creationText = ref('');
const creationDestination = ref<number | null>(null);
const creationLimit = computed(() => ['note','extract'].includes(creationKind.value) ? 180 : 120);
let finishCreation: ((value: string | null) => void) | null = null;

async function askCreationName(kind: 'vault' | 'note' | 'rename' | 'extract', initial = ''): Promise<string | null> {
    if (finishCreation || requestLifetime.signal.aborted) return null;
    const dialog = nameDialog.value;
    if (!dialog) return null;
    creationKind.value = kind;
    creationText.value = initial;
    creationDestination.value = createFolder.value;
    await nextTick();
    if (requestLifetime.signal.aborted || finishCreation || dialog.open) return null;
    return new Promise(resolve => {
        finishCreation = resolve;
        dialog.returnValue = '';
        try { dialog.showModal(); }
        catch { finishCreation = null; resolve(null); }
    });
}

function submitCreationName(): void {
    const value = creationText.value.trim();
    if (value && value.length <= creationLimit.value) nameDialog.value?.close('create');
}

function closeCreationName(): void {
    const value = nameDialog.value?.returnValue === 'create' ? creationText.value.trim() : null;
    const resolve = finishCreation;
    finishCreation = null;
    creationText.value = '';
    resolve?.(value);
}

async function createVault(): Promise<void> {
    if (busy.value || requestLifetime.signal.aborted || !canDiscard()) return;
    const name = await askCreationName('vault');
    if (!name || busy.value || loginRequired.value || requestLifetime.signal.aborted) return;
    busy.value = true;
    error.value = '';
    try {
        const result = await api<Envelope<Vault>>('/api/vaults', 'POST', { name });
        if (!isVisibleVault(result.data)) throw new Error('Resposta de acesso inválida.');
        vaults.value.push(result.data);
        if (importVisibleIds.value) importVisibleIds.value = new Set([...importVisibleIds.value, result.data.id]);
        vaults.value.sort((a, b) => a.name.localeCompare(b.name));
        if (isHome.value) { spaceSection.value='personal'; spaceSearch.value=''; selectedVaultId.value=result.data.id; }
        else { await openVault(result.data.id); markVisit(result.data.id); libraryOpen.value=true; }
        message.value = 'Cofre criado';
    } catch (reason) {
        reportFailure(reason);
    } finally {
        busy.value = false;
    }
}

async function importMarkdown(event: Event): Promise<void> {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    input.value = '';
    if (!file || busy.value || currentVaultId.value === null || !canCreate.value || !canDiscard()) return;
    if (!/\.md$/i.test(file.name)) { error.value = 'Selecione um Markdown UTF-8 ou importe a pasta completa para incluir outros formatos.'; return; }
    const title = file.name.replace(/\.md$/i, '').trim();
    if (!title || title.length > 180) { error.value = 'Nome de arquivo incompatível com o título.'; return; }
    const vault = currentVaultId.value;
    const folder = createFolder.value;
    if (!window.confirm('Importar como uma nova nota neste destino? Nenhuma nota existente será sobrescrita.')) return;
    busy.value = true;
    error.value = '';
    try {
        let body: string;
        try { body = new TextDecoder('utf-8', { fatal: true, ignoreBOM: true }).decode(await file.arrayBuffer()); }
        catch { error.value = 'O arquivo não contém texto UTF-8 válido.'; return; }
        if (body.includes('\0')) { error.value = 'O arquivo contém bytes não suportados.'; return; }
        if (pendingImport && (pendingImport.vault !== vault || pendingImport.folder !== folder || pendingImport.title !== title || pendingImport.body !== body)
            && !window.confirm('Uma importação anterior não foi confirmada. Verifique o cofre antes de importar outro arquivo. Continuar?')) return;
        if (!pendingImport || pendingImport.vault !== vault || pendingImport.folder !== folder || pendingImport.title !== title || pendingImport.body !== body) {
            pendingImport = { vault, folder, title, body, key: crypto.randomUUID() };
        }
        const result = await api<Envelope<NoteSummary>>('/api/vaults/' + vault + '/notes', 'POST', { title, body, folder_id: folder }, pendingImport.key);
        pendingImport = null;
        if (!notes.value.some(n => n.id === result.data.id)) notes.value.push(result.data);
        notes.value.sort((a, b) => a.title.localeCompare(b.title));
        await openNote(result.data.id);
        searchResults.value = null;
        message.value = 'Markdown importado como nova nota';
    } catch (reason) { reportFailure(reason); }
    finally { busy.value = false; }
}

async function createNote(): Promise<void> {
    if (busy.value || currentVaultId.value === null || !canCreate.value || !canDiscard()) return;
    const vault = currentVaultId.value;
    const title = await askCreationName('note', pendingCreate?.vault === vault && pendingCreate.folder === createFolder.value ? pendingCreate.title : '');
    const folder = creationDestination.value;
    if (!title || busy.value || requestLifetime.signal.aborted || currentVaultId.value !== vault
        || !(folder === null ? canCreateRoot.value : createFolders.value.some(item => item.id === folder))) return;
    createFolder.value = folder;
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
        await openNote(result.data.id, 'source');
        message.value = 'Nota criada';
    } catch (reason) {
        reportFailure(reason);
    } finally {
        busy.value = false;
    }
}

async function saveNote(): Promise<void> {
    if (busy.value || conflict.value || !dirty.value || !currentNote.value || currentVaultId.value === null || !canEdit.value) return;
    const rawTitle = draftTitle.value;
    const title = draftTitle.value.trim();
    if (!title) { error.value = 'O título não pode ficar vazio.'; return; }
    const candidate = { vault: currentVaultId.value, note: currentNote.value.id, version: currentNote.value.version, title, body: draftBody.value };
    if (!pendingSave || pendingSave.vault !== candidate.vault || pendingSave.note !== candidate.note
        || pendingSave.version !== candidate.version || pendingSave.title !== title || pendingSave.body !== candidate.body) {
        pendingSave = { ...candidate, key: crypto.randomUUID() };
    }
    busy.value = true; savingNote.value=true;
    error.value = '';
    try {
        const result = await api<Envelope<NoteSummary>>(
            '/api/vaults/' + candidate.vault + '/notes/' + candidate.note,
            'PUT',
            { title, body: candidate.body, version: candidate.version },
            pendingSave.key,
        );
        if (result.data.id !== candidate.note || result.data.vault_id !== candidate.vault) throw new ApiFailure(403,uiError(403));
        if (result.data.version <= candidate.version) throw new ApiFailure(409,uiError(409));
        pendingSave = null;
        const confirmed = committedDraft({title:rawTitle,body:candidate.body},{title:draftTitle.value,body:draftBody.value},result.data.title);
        currentNote.value = { ...result.data, body: candidate.body };
        draftTitle.value = confirmed.title;
        draftBody.value = confirmed.body;
        autosavePaused.value=false;
        notes.value = notes.value.map((note) => note.id === result.data.id ? result.data : note);
        notes.value.sort((a, b) => a.title.localeCompare(b.title));
        message.value = 'Alterações salvas';
        searchResults.value = null;
        if (previewMode.value !== 'source' && !graphOpen.value) {
            try { await loadPreview(previewMode.value, dirty.value); }
            catch (reason) { if (reason instanceof ApiFailure && reason.status === 422) message.value='Alterações salvas · prévia indisponível'; else reportFailure(reason); }
        }
    } catch (reason) {
        autosavePaused.value=true;
        if (!(reason instanceof ApiFailure) || reason.status === 409 || reason.status >= 500) conflict.value = true;
        reportFailure(reason);
    } finally {
        savingNote.value=false;
        busy.value = false;
    }
}

function autosaveTick():void {
    if(!locked.value && !blockEditing.value && shouldAutosave({dirty:dirty.value,editable:canEdit.value,busy:busy.value,conflict:conflict.value,paused:autosavePaused.value,available:currentNote.value!==null && currentVaultId.value!==null && !loginRequired.value && !suspendedDraft.value && !requestLifetime.signal.aborted,modal:!!(nameDialog.value?.open || historyDialog.value?.open || settingsDialog.value?.open || helpDialog.value?.open || managementDialog.value?.open || protectionDialog.value?.open),title:draftTitle.value})) void saveNote();
}

async function closeReferences(): Promise<void> {
    references.value = null;
    await nextTick();
    document.getElementById('reference-toggle')?.focus();
}

async function loadReferences(): Promise<void> {
    if (busy.value || currentVaultId.value === null || !currentNote.value || currentNote.value.password_locked) return;
    busy.value = true;
    references.value = null;
    error.value = '';
    try {
        const result = await api<Envelope<NoteReferences>>('/api/vaults/' + currentVaultId.value + '/notes/' + currentNote.value.id + '/references');
        if (result.data.version !== currentNote.value.version) {
            conflict.value = canEdit.value;
            throw new ApiFailure(409, uiError(409));
        }
        references.value = result.data;
    } catch (reason) { reportFailure(reason); }
    finally { busy.value = false; }
}

async function loadPreview(mode: 'read' | 'split', useDraft: boolean, keepCurrent = false): Promise<void> {
    const note = currentNote.value;
    const vault = currentVaultId.value;
    if (!note || vault === null || note.original_sha256 || note.password_locked || (note.edit_locked && mode === 'split')) return;
    const body = draftBody.value;
    const url = '/api/vaults/' + vault + '/notes/' + note.id + '/preview';
    const payload = useDraft && canEdit.value ? { body } : {};
    previewMode.value = mode;
    if (!keepCurrent) preview.value = null;
    previewFailed.value = false;
    previewLoading.value = true;
    try {
        const result = await api<Envelope<Preview>>(url, 'POST', payload);
        // Não publicar resposta de outro contexto ou de um rascunho já alterado.
        if (currentVaultId.value !== vault || currentNote.value?.id !== note.id || currentNote.value.version !== note.version || draftBody.value !== body || previewMode.value !== mode) {
            if (keepCurrent && currentVaultId.value === vault && currentNote.value?.id === note.id) preview.value = null;
            return;
        }
        if (result.data.version !== note.version) {
            conflict.value = canEdit.value;
            throw new ApiFailure(409, uiError(409));
        }
        preview.value = result.data;
    } catch (reason) {
        preview.value = null;
        previewFailed.value = true;
        throw reason;
    } finally { previewLoading.value = false; }
}

async function showPreview(mode: 'read' | 'split'): Promise<void> {
    if (busy.value || !currentNote.value || currentVaultId.value === null || currentNote.value.password_locked || (currentNote.value.edit_locked && mode === 'split')) return;
    busy.value = true;
    blockEditing.value = false;
    preview.value = null;
    error.value = '';
    try {
        await loadPreview(mode, true);
        message.value = 'Prévia carregada';
    } catch (reason) { reportFailure(reason); }
    finally { busy.value = false; }
}

async function refreshEditedPreview(): Promise<void> {
    const mode = previewMode.value;
    if (busy.value || !currentNote.value || mode === 'source' || !canEdit.value || conflict.value) return;
    busy.value = true;
    error.value = '';
    try { await loadPreview(mode, true, true); message.value = 'Prévia carregada'; }
    catch (reason) { reportFailure(reason); }
    finally { busy.value = false; }
}

async function searchContent(): Promise<void> {
    if (busy.value || currentVaultId.value === null || searchTerm.value.trim().length < 2) return;
    busy.value = true;
    error.value = '';
    searchResults.value = null;
    try {
        const result = await api<{ data: { id: string; vault_id: number; title: string; version: number }[]; partial: boolean }>(
            '/api/vaults/' + currentVaultId.value + '/search', 'POST', { query: searchTerm.value.trim() });
        searchResults.value = result.data.filter(note => note.vault_id === currentVaultId.value);
        searchPartial.value = result.partial;
        message.value = 'Pesquisa concluída';
    } catch (reason) { reportFailure(reason); }
    finally { busy.value = false; }
}

async function openSearchResult(id: string): Promise<void> {
    if (busy.value || currentVaultId.value === null || !searchResults.value?.some(n => n.id === id) || !canDiscard()) return;
    busy.value = true;
    error.value = '';
    try {
        await openNote(id);
        if (narrowLayout()) libraryOpen.value = false;
        if (currentNote.value) {
            const { body: _body, ...summary } = currentNote.value;
            notes.value = [...notes.value.filter(n => n.id !== id), summary].sort((a, b) => a.title.localeCompare(b.title));
        }
    } catch (reason) { reportFailure(reason); }
    finally { busy.value = false; }
}

async function compareVersion(): Promise<void> {
    if (busy.value || !currentNote.value || currentVaultId.value === null) return;
    busy.value = true;
    remoteNote.value = null;
    preview.value = null;
    error.value = '';
    try {
        const result = await api<Envelope<Note>>('/api/vaults/' + currentVaultId.value + '/notes/' + currentNote.value.id);
        if (result.data.id !== currentNote.value.id || result.data.vault_id !== currentVaultId.value || result.data.can_edit !== true) {
            throw new ApiFailure(403, uiError(403));
        }
        // 409 pode ser uma gravação PREPARED, não uma versão concorrente.
        if (result.data.version <= currentNote.value.version) {
            error.value = 'Nenhuma versão posterior confirmada. Preserve o rascunho e verifique o journal; não repita a gravação cegamente.';
            return;
        }
        remoteNote.value = result.data;
    } catch (reason) { reportFailure(reason); }
    finally { busy.value = false; }
}

function resolveConflict(keepLocal: boolean): void {
    if (busy.value || !remoteNote.value || !currentNote.value || !conflict.value) return;
    if (!window.confirm(keepLocal ? 'Usar a versão do servidor como nova base, mantendo seu rascunho? Revise antes de salvar.' : 'Substituir o rascunho pela versão do servidor?')) return;
    const remote = remoteNote.value;
    currentNote.value = remote;
    if (!keepLocal) { draftTitle.value = remote.title; draftBody.value = remote.body; }
    pendingSave = null;
    conflict.value = false;
    activeLine.value=null; lineUndo=[]; lineRedo=[];
    autosavePaused.value=keepLocal;
    remoteNote.value = null;
    preview.value = null;
    previewMode.value = 'source';
    const { body: _body, ...summary } = remote;
    notes.value = notes.value.map(n => n.id === remote.id ? summary : n);
    message.value = keepLocal ? 'Rascunho preservado. Revise e salve explicitamente.' : 'Versão do servidor carregada';
    error.value = '';
}

async function archiveNote(): Promise<void> {
    if (busy.value || !currentNote.value || currentVaultId.value === null || !(currentNote.value.can_archive ?? canEdit.value)) return;
    if (!canDiscard()) return;
    if (!window.confirm('Excluir este item? Você poderá restaurá-la pela lixeira durante 30 dias.')) return;
    busy.value = true;
    error.value = '';
    try {
        await api('/api/vaults/' + currentVaultId.value + '/notes/' + currentNote.value.id, 'DELETE', {
            version: currentNote.value.version,
        });
        notes.value = notes.value.filter((note) => note.id !== currentNote.value?.id);
        tabIds.value = tabIds.value.filter((id) => id !== currentNote.value?.id);
        clearNote();
        searchResults.value = null;
        message.value = 'Nota enviada à lixeira';
    } catch (reason) {
        reportFailure(reason);
    } finally {
        busy.value = false;
    }
}

async function closeTab(id: string): Promise<void> {
    if (busy.value || !tabs.value.some((tab) => tab.id === id)) return;
    const active = currentNote.value?.id === id;
    const wasGraph=graphOpen.value;
    if (active) {
        if (!canDiscard()) return;
        clearNote();
    }
    tabIds.value = tabIds.value.filter((tab) => tab !== id);
    const next = tabs.value.at(-1);
    if (active && next && !wasGraph) await selectNote(next.id);
}

// Fecha somente abas de arquivos; o cofre e a aba independente do mapa são preservados.
async function closeAllNoteTabs(): Promise<void> {
    if (busy.value || savingNote.value || openingNote.value || previewLoading.value || isHome.value || !tabs.value.length) return;
    if (!canDiscard()) { closeContextMenu(true); return; }
    tabIds.value = [];
    clearNote();
    references.value = null;
    error.value = '';
    message.value = 'Abas de notas fechadas';
    await nextTick();
    document.getElementById('editor-pane')?.focus({preventScroll:true});
}

function pageRestored(event: PageTransitionEvent): void {
    // BFCache pode restaurar uma página de uma sessão anterior.
    if (!event.persisted) return;
    if (dirty.value || suspendedDraft.value) {
        reportFailure(new ApiFailure(401, uiError(401)));
        requestLifetime.abort();
        managementRequest?.abort();
    } else {
        clearContext();
        vaults.value = [];
        window.location.reload();
    }
}

function leavePage(event: BeforeUnloadEvent): void {
    persistWorkspace();
    if (dirty.value || suspendedDraft.value || (importActive.value && !importAccessLost)) {
        event.preventDefault();
        event.returnValue = '';
    }
}

function submitLogout(event: Event): void {
    if (importActive.value) { event.preventDefault(); return; }
    if (busy.value || !canDiscard()) {
        event.preventDefault();
        return;
    }
    persistWorkspace();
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

// Meu espaço continua a tela inicial; a retomada ocorre só ao escolher um cofre.
function goHome(): void {
    if (busy.value || !canDiscard()) return;
    persistWorkspace();
    clearContext();
    libraryOpen.value = true;
    spaceSection.value='personal'; spaceSearch.value='';
    message.value = 'Cofres disponíveis';
    error.value = '';
    void loadVaults();
}
const folderUpload = ref<HTMLInputElement | null>(null);
const zipUpload = ref<HTMLInputElement | null>(null);
const importNotice = ref('');
const undoVaultId = ref<number | null>(null);
const deleteDialog = ref<HTMLDialogElement | null>(null);
const deleteDialogName = ref('');
let finishDelete: ((confirmed:boolean)=>void) | null = null;
function confirmSpaceDelete(name: string): Promise<boolean> {
    if (!deleteDialog.value || deleteDialog.value.open || finishDelete) return Promise.resolve(false);
    deleteDialogName.value = name; deleteDialog.value.returnValue = '';
    return new Promise(resolve => { finishDelete = resolve; deleteDialog.value?.showModal(); });
}
function closeDeleteDialog(): void {
    const accepted = deleteDialog.value?.returnValue === 'delete';
    const resolve = finishDelete; finishDelete = null; deleteDialogName.value = '';
    resolve?.(accepted);
}
const noticeTimer = createNoticeTimer((fn, ms) => window.setTimeout(fn, ms), id => window.clearTimeout(id));
const criticalHomeError = computed(() => loginRequired.value || suspendedDraft.value);
function recoverToastFocus(): void { if (document.activeElement?.closest('.space-toast')) document.getElementById('editor-pane')?.focus({preventScroll:true}); }
function dismissHomeNotice(): void { recoverToastFocus(); importNotice.value = ''; undoVaultId.value = null; if (!criticalHomeError.value) error.value = ''; message.value = 'Pronto'; noticeTimer.clear(); }
const homeNotice = computed(() => importNotice.value || error.value || (!['Pronto','Acessos atualizados','Cofres disponíveis','Importação concluída','Importação incompleta'].includes(message.value) ? message.value : ''));
watch([homeNotice, isHome], ([text, home]) => {
    noticeTimer.clear();
    if (!home) { importNotice.value = ''; undoVaultId.value = null; return; }
    if (text && !criticalHomeError.value) noticeTimer.restart(dismissHomeNotice);
}, {flush:'sync'});
const undoAvailable = computed(() => undoVaultId.value !== null && !error.value && !importNotice.value && message.value === 'Cofre enviado à lixeira');
async function undoVaultDelete(): Promise<void> {
    const id = undoVaultId.value;
    if (id === null || !undoAvailable.value || busy.value || loginRequired.value) return;
    dismissHomeNotice(); busy.value = true;
    try {
        await api('/api/vaults/'+id+'/restore','POST');
        vaults.value = (await api<Envelope<Vault[]>>('/api/vaults')).data.filter(isVisibleVault);
        message.value = 'Cofre restaurado no local original.';
    } catch (reason) { reportFailure(reason); }
    finally { busy.value = false; }
}

// Fila independente da operação interativa. Não persiste nomes/arquivos no navegador.
const importActive = ref(false);
const importPicking = ref(false);
const importStopping = ref(false);
const importMinimized = ref(false);
const importRows = ref<ImportRow[]>([]);
const importVisibleIds = ref<Set<number> | null>(null);
const spaceVisibleVaults = computed(() => vaults.value.filter(vault => !importVisibleIds.value || importVisibleIds.value.has(vault.id)));
const importAlert = ref('');
const importAlertError = ref(false);
const importAlertTimer = createNoticeTimer((fn, ms) => window.setTimeout(fn, ms), id => window.clearTimeout(id), 5000);
function showImportAlert(text: string, isError = true): void { importAlertError.value = isError; importAlert.value = text; importAlertTimer.restart(dismissImportAlert); }
function dismissImportAlert(): void { recoverToastFocus(); importAlertTimer.clear(); importAlert.value = ''; }
const importPanelTimers = createImportPanelTimers((fn, ms) => window.setTimeout(fn, ms), id => window.clearTimeout(id));
let importAccessLost = false;
const importPlanStarts: number[] = [];
const importDrag = ref(false);
let dragDepth = 0;
function resetImportDrag(): void { dragDepth = 0; importDrag.value = false; }
const canStartImport = computed(() => isHome.value && !loginRequired.value && !busy.value && !importActive.value && !importPicking.value && !suspendedDraft.value);
const shouldStopImport = () => importStopping.value || importAccessLost || loginRequired.value || requestLifetime.signal.aborted;
const sleepImport = (ms: number) => new Promise<void>(resolve => window.setTimeout(resolve, ms));
function closeImportPanel(): void { if (!importActive.value) { if (document.activeElement?.closest('.import-panel')) document.getElementById('editor-pane')?.focus({preventScroll:true}); importPanelTimers.clear(); importRows.value = []; importMinimized.value = false; } }
function toggleImportPanel(): void { importMinimized.value = !importMinimized.value; }

const transferRows = ref<ImportRow[]>([]);
const controllers = new Map<string, AbortController>();
const initialWrites = new Map<string, Promise<void>>();

async function openTransfers() {
    transfersOpen.value = true;
    selectedVaultId.value = null;
    spaceNavigationOpen.value = false;
    try {
        const {data} = await api<Envelope<ImportRow[]>>('/api/transfers');
        const local = transferRows.value.filter(row => !row.archived);
        transferRows.value = [...local, ...data.filter(row => !local.some(item => item.operation === row.operation))
            .map(row => ({...row, archived:true, transfer:null}))];
    } catch { showImportAlert('Não foi possível consultar o histórico.'); }
}

async function persistTransfer(row: ImportRow) {
    const { operation, direction, name, status, size, processed, confirmed, total } = row;
    try {
        await api('/api/transfers','POST',{operation,direction,name,status,size,processed,confirmed,total});
    } catch { if (!loginRequired.value) showImportAlert('Histórico não confirmado pelo servidor.'); }
}

function track(row: ImportRow, direction: 'Upload'|'Download', size?: number) {
    const operation = crypto.randomUUID();
    Object.assign(row, {operation, direction, size});
    controllers.set(operation, new AbortController());
    transferRows.value.unshift(row);
    initialWrites.set(operation, persistTransfer(row));
    if (direction === 'Download' || size !== undefined) void monitorTransfer(row);
}

async function monitorTransfer(row: ImportRow) {
    while (controllers.has(row.operation!) && !requestLifetime.signal.aborted) {
        await sleepImport(1200);
        if (!transfersOpen.value || row.status !== 'running' || row.transfer !== null) continue;
        try {
            const {data} = await api<Envelope<{processed:number;total:number}|null>>('/api/transfers/progress?operation='+row.operation);
            if (data && row.status === 'running' && row.transfer === null && row.detail !== 'Baixando') {
                row.processed = data.processed;
                row.total = data.total;
            }
        } catch { return; }
    }
}

function finishTransfer(row: ImportRow) {
    const id = row.operation!;
    if (controllers.get(id)?.signal.aborted && row.status !== 'done') row.status = 'cancelled';
    controllers.delete(id);
    void initialWrites.get(id)?.then(() => persistTransfer(row));
    initialWrites.delete(id);
}

const transferTrigger = ref<HTMLElement>();
const menuTransfer = computed(() => transferRows.value.find(row => row.operation === menu.value?.noteId));
function transferMenu(event: MouseEvent | KeyboardEvent, row: ImportRow) {
    transferTrigger.value = event.currentTarget as HTMLElement;
    const box = transferTrigger.value.getBoundingClientRect();
    const pointer = event instanceof MouseEvent && event.type === 'contextmenu';
    void positionMenu(pointer ? event.clientX : box.left, pointer ? event.clientY : box.bottom, 'transfer', row.operation);
}
async function copyTransferName(row: ImportRow) {
    closeContextMenu(true);
    try { await navigator.clipboard.writeText(row.name); showImportAlert('Nome copiado.', false); }
    catch { showImportAlert('Não foi possível copiar o nome.'); }
}
function cancelTransfer(row: ImportRow) {
    closeContextMenu(true);
    if (!cancellable(row)) return;
    void api('/api/transfers/cancel','POST',{operation:row.operation}).catch(() => showImportAlert('Cancelamento no servidor não confirmado.'));
    controllers.get(row.operation!)?.abort();
    row.status = 'cancelled';
    row.transfer = null;
}

async function downloadVault(vault: Vault) {
    closeContextMenu();
    const row = ref<ImportRow>({name:vault.name+'.zip', status:'running', detail:'Compactando', processed:0, confirmed:0, total:null, transfer:null}).value;
    track(row,'Download');
    showImportAlert('Exportação iniciada',false);
    const signal = AbortSignal.any([requestLifetime.signal,controllers.get(row.operation!)!.signal]);
    try {
        const response = await fetch('/vaults/'+vault.id+'/export-markdown?operation='+row.operation,{signal,cache:'no-store',headers:{Accept:'application/zip'}});
        if (!response.ok || !response.body || !accountMatches(accountId,response.headers.get('X-Cianita-Account')) ||
            !response.headers.get('Content-Type')?.startsWith('application/zip')) throw new Error();
        row.total = row.processed = Number(response.headers.get('X-Cianita-Files'));
        row.detail = 'Baixando';
        const length = Number(response.headers.get('Content-Length'));
        const reader = response.body.getReader();
        const chunks: ArrayBuffer[] = [];
        let bytes = 0;
        while (true) {
            const part = await reader.read();
            if (part.done) break;
            bytes += part.value.byteLength;
            chunks.push(part.value.slice().buffer);
            if (length) row.transfer = Math.floor(100*bytes/length);
        }
        signal.throwIfAborted();
        if (!bytes || (length && length !== bytes)) throw new Error();
        row.size = bytes;
        const link = document.createElement('a');
        link.href = URL.createObjectURL(new Blob(chunks,{type:'application/zip'}));
        link.download = row.name;
        link.click();
        window.setTimeout(() => URL.revokeObjectURL(link.href),60000);
        row.status = 'done';
        row.confirmed = row.processed;
    } catch { row.status = signal.aborted ? 'cancelled' : 'failed'; }
    finally { finishTransfer(row); }
}


// A transferência usa o mesmo contrato de sessão/CSRF das demais APIs.
function importMultipart<T>(url: string, form: FormData, row: ImportRow, operationKey?: string): Promise<T> {
    form.set("operation", row.operation!);
    return uploadImport<T>(url, form, row, {accountId, csrfToken, signal:AbortSignal.any([requestLifetime.signal,controllers.get(row.operation!)!.signal]), failure:status=>new ApiFailure(status, uiError(status))}, operationKey);
}

type ImportResult = {id:number;name:string;complete:boolean;notes:number;total:number;ignored:number;failure?:{stage:string;status:number}|null;folders?:Record<string,number|null>};
function setImportFailure(row: ImportRow, detail: string): void { row.status = controllers.get(row.operation!)?.signal.aborted ? 'cancelled' : 'failed'; row.detail = detail; row.transfer = null; }
async function reserveImportPlan(row: ImportRow): Promise<boolean> {
    // Preservar throttle:3,1. Não repetir POST quando resposta é incerta.
    while (!shouldStopImport() && row.status !== "cancelled") {
        const wait = importPlanWait(importPlanStarts, performance.now());
        if (!wait) { importPlanStarts.push(performance.now()); return true; }
        row.detail = 'Aguardando limite seguro de solicitações…';
        await sleepImport(Math.min(wait, 500));
    }
    row.status = 'cancelled'; row.detail = 'Não iniciada'; return false;
}
async function executeImport(job: ImportJob, row: ImportRow): Promise<boolean> {
    if (job.kind === 'invalid' || !job.name || job.name.length > 120) { setImportFailure(row, 'Selecione uma pasta ou um ZIP válido.'); return true; }
    try {
        if (job.kind === 'folder') {
            let accepted: Awaited<ReturnType<typeof job.collect>>;
            try { accepted = (await job.collect()).filter(entry => entry.path && !entry.path.split('/').includes('.obsidian')); }
            catch { setImportFailure(row, 'Não foi possível ler toda a pasta; nada foi enviado.'); return true; }
            if (!accepted.length) { setImportFailure(row, 'Pasta vazia ou sem entradas importáveis.'); return true; }
            const files = accepted.filter((entry): entry is typeof entry & {file: File} => entry.kind === 'file' && entry.file instanceof File);
            row.size = files.reduce((sum,entry) => sum + entry.file.size,0);
            if (files.length !== accepted.filter(entry => entry.kind === 'file').length) { setImportFailure(row, 'Entrada de arquivo indisponível; nada foi enviado.'); return true; }
            if (!await reserveImportPlan(row)) return false;
            row.detail = 'Validando estrutura…';
            const plan = (await api<Envelope<ImportResult>>('/api/vaults/import','POST',{kind:'folder-plan',operation:row.operation,name:job.name,entries:accepted.map(({path,kind}) => ({path,kind}))})).data;
            if (!plan.complete || !plan.folders || !Number.isSafeInteger(plan.id) || plan.id <= 0 || plan.total !== files.length) { setImportFailure(row, `Estrutura incompleta${plan.failure?' (HTTP '+plan.failure.status+')':''}. Confira o cofre criado; não repita automaticamente.`); return false; }
            const destinations = plan.folders;
            row.total = files.length;
            row.detail = 'Enviando…';
            const failedPaths: string[] = [];
            for (const entry of files) {
                if (controllers.get(row.operation!)?.signal.aborted || shouldStopImport()) { setImportFailure(row, `Interrompida: ${row.confirmed}/${files.length} arquivos confirmados. Preserve o original.`); return false; }
                const parent = entry.path.includes('/') ? entry.path.slice(0, entry.path.lastIndexOf('/')) : '';
                if (!Object.prototype.hasOwnProperty.call(destinations,parent) || (destinations[parent] !== null && (!Number.isSafeInteger(destinations[parent]) || Number(destinations[parent]) <= 0))) throw new ApiFailure(409,'Destino não confirmado.');
                const form = new FormData(); form.append('filename', entry.file.name);
                if (destinations[parent] !== null) form.append('folder_id',String(destinations[parent]));
                form.append('file', entry.file, entry.file.name);
                try {
                    const confirmation = await importMultipart<Envelope<{id:string}>>('/api/vaults/'+plan.id+'/import-entry', form, row, crypto.randomUUID());
                    if (typeof confirmation.data?.id !== 'string' || !confirmation.data.id) throw new Error('Gravação não confirmada.');
                    row.confirmed++;
                } catch (reason) { if (!(reason instanceof ApiFailure) || ![413,422].includes(reason.status)) throw reason; if (failedPaths.length < 5) failedPaths.push(entry.path); }
                row.processed++;
            }
            if (row.confirmed !== files.length) { setImportFailure(row, `${row.confirmed}/${files.length} confirmados; ${files.length-row.confirmed} recusados: ${failedPaths.join(', ')}${files.length-row.confirmed>failedPaths.length?'…':''}. Preserve o original.`); return true; }
            row.status = 'done'; row.detail = `${row.confirmed} arquivo(s) confirmados.${job.incompleteTree?' Pastas vazias podem não estar presentes.':''}`;
        } else {
            if (!await reserveImportPlan(row)) return false;
            row.detail = 'Enviando…';
            const form = new FormData(); form.append('kind','zip'); form.append('name',job.name); form.append('archive', job.file, job.file.name);
            const result = (await importMultipart<Envelope<ImportResult>>('/api/vaults/import',form,row)).data;
            if (!Number.isSafeInteger(result.id) || result.id <= 0 || !Number.isSafeInteger(result.notes) || !Number.isSafeInteger(result.total) || result.notes < 0 || result.notes > result.total || (result.complete && result.notes !== result.total)) throw new Error('Resposta de importação inválida.');
            row.confirmed = result.notes; row.processed = result.notes; row.total = result.total;
            if (!result.complete) { setImportFailure(row, `${result.notes}/${result.total} arquivos confirmados${result.failure?' (HTTP '+result.failure.status+')':''}. Confira o cofre; não repita automaticamente.`); return false; }
            row.status = 'done'; row.detail = `${result.notes} arquivo(s) confirmados.${result.ignored?' '+result.ignored+' itens de configuração ignorados.':''}`;
        }
        return true;
    } catch (reason) {
        if (reason instanceof ApiFailure && reason.status === 401) reportFailure(reason);
        const code = reason instanceof ApiFailure ? ` (HTTP ${reason.status})` : '';
        setImportFailure(row, `Importação não confirmada${code}. ${row.confirmed} arquivo(s) confirmados. Confira Meu espaço antes de repetir.`);
        return false;
    } finally {
        finishTransfer(row);
    }
}
async function startImportBatch(jobs: ImportJob[]): Promise<void> {
    if (!jobs.length || !canStartImport.value) return;
    importPanelTimers.clear(); dismissImportAlert(); resetImportDrag();
    importVisibleIds.value = new Set(vaults.value.map(v => v.id));
    const batchRows = appendImportRows(importRows.value, jobs); importMinimized.value = false; importStopping.value = false; importAccessLost = false; importActive.value = true;
    showImportAlert('Importação iniciada', false);
    batchRows.forEach((row, i) => {
        const job = jobs[i];
        track(row, 'Upload', job.kind === 'zip' ? job.file.size : undefined);
    });
    try {
        try { await runImportQueue(jobs, batchRows, shouldStopImport, executeImport, 3); }
        catch { for (const row of batchRows) { if (row.status === 'running') setImportFailure(row,'Estado não confirmado. Confira o cofre antes de repetir.'); else if (row.status === 'queued') { row.status = 'cancelled'; row.detail = 'Não iniciada'; } } }
        // Não sobrescrever uma listagem de outra operação em andamento. Leitura curta ao final.
        while ((busy.value || managementBusy.value) && !importAccessLost && !requestLifetime.signal.aborted) await sleepImport(100);
        if (!importAccessLost && !loginRequired.value && !requestLifetime.signal.aborted) {
            busy.value = true;
            try { vaults.value = (await api<Envelope<Vault[]>>('/api/vaults')).data.filter(isVisibleVault); }
            catch (reason) { if (reason instanceof ApiFailure && isAccessLoss(reason.status)) reportFailure(reason); else showImportAlert('Não foi possível atualizar os cofres. Use Atualizar antes de repetir.'); }
            finally { busy.value = false; }
        }
    } finally {
        importVisibleIds.value = null; importActive.value = false;
        if (importAccessLost || loginRequired.value || requestLifetime.signal.aborted) { controllers.clear(); transferRows.value = []; closeImportPanel(); return; }
        for (const row of batchRows) if (controllers.has(row.operation!)) finishTransfer(row);
        importRows.value = [];
    }
}
async function chooseFolderImport(): Promise<void> {
    if (!canStartImport.value) return;
    const picker = window as Window & { showDirectoryPicker?: (options:{mode:'read'}) => Promise<ImportDirectoryHandle> };
    if (typeof picker.showDirectoryPicker !== 'function') { folderUpload.value?.click(); return; }
    importPicking.value = true;
    let handle: ImportDirectoryHandle | undefined;
    try { handle = await picker.showDirectoryPicker({mode:'read'}); }
    catch (reason) { if (!(reason instanceof DOMException && reason.name === 'AbortError')) showImportAlert('Não foi possível selecionar a pasta. Você também pode arrastá-la ou importar um ZIP.'); }
    finally { importPicking.value = false; }
    if (handle) { const directory = handle; await startImportBatch([{name:directory.name,kind:'folder',collect:() => collectDirectoryEntries(directory)}]); }
}
async function importVault(event: Event, kind: 'folder' | 'zip'): Promise<void> {
    const input = event.target as HTMLInputElement; const files = Array.from(input.files ?? []); input.value = '';
    if (!files.length) return;
    await startImportBatch(kind === 'folder' ? folderJobs(files) : files.map(zipJob));
}
function isFileDrag(event: DragEvent): boolean { return !!event.dataTransfer && Array.from(event.dataTransfer.types).includes('Files'); }
function isImportTarget(event: DragEvent): boolean { return event.target instanceof Element && !event.target.closest('form,input,textarea,[contenteditable]') && !document.querySelector('dialog[open],[role="dialog"]') && canStartImport.value; }
function dragImportEnter(event: DragEvent): void {
    if (!isFileDrag(event)) return; event.preventDefault();
    dragDepth++; importDrag.value = isImportTarget(event);
}
function dragImportOver(event: DragEvent): void {
    if (!isFileDrag(event)) return; event.preventDefault();
    importDrag.value = isImportTarget(event);
    if (event.dataTransfer) event.dataTransfer.dropEffect = importDrag.value ? 'copy' : 'none';
}
function dragImportLeave(event: DragEvent): void { if (isFileDrag(event)) { dragDepth = Math.max(0, dragDepth-1); if (!dragDepth) resetImportDrag(); } }
function dropImport(event: DragEvent): void {
    if (!isFileDrag(event)) return; event.preventDefault(); resetImportDrag();
    if (!event.dataTransfer || !isImportTarget(event)) return;
    try { const jobs = droppedJobs(event.dataTransfer); if (jobs.length) void startImportBatch(jobs); else showImportAlert('O navegador não forneceu arquivos. Use Novo para importar.'); }
    catch { showImportAlert('Não foi possível ler os itens arrastados. Use Novo para importar.'); }
}

// Histórico real de objetos COMMITTED. O acesso histórico é restrito ao proprietário.
type HistoryEntry = { id: string; title: string; version: number; base_version: number; operation: string; actor_id: number | null; created_at: string; updated_at: string };
type HistoryVersion = { id: string; title: string; version: number; body: string; current_version: number };
const historyDialog = ref<HTMLDialogElement | null>(null);
const history = ref<HistoryEntry[]>([]);
const historySelection = ref<HistoryVersion | null>(null);
const historyMore = ref(false);
const historyVersion = ref(0);
async function loadHistory(more = false): Promise<void> {
    if (busy.value || !currentNote.value || currentNote.value.password_locked || currentVault.value?.access_origin !== 'owned') return;
    busy.value = true;
    error.value = '';
    try {
        const base = '/api/vaults/' + currentVaultId.value + '/notes/' + currentNote.value.id + '/history';
        const before = more && history.value.length ? '?before=' + history.value.at(-1)!.version : '';
        const result = await api<Envelope<{current_version: number; revisions: HistoryEntry[]; more: boolean}>>(base + before);
        if (result.data.current_version !== currentNote.value.version) throw new ApiFailure(409, 'A nota mudou. Reabra a nota antes de consultar seu histórico.');
        history.value = more ? [...history.value, ...result.data.revisions] : result.data.revisions;
        historyMore.value = result.data.more;
        historyVersion.value = result.data.current_version;
        if (!more) historySelection.value = null;
        await nextTick();
        if (!historyDialog.value?.open) historyDialog.value?.showModal();
    } catch (reason) { reportFailure(reason); }
    finally { busy.value = false; }
}
async function viewHistory(id: string): Promise<void> {
    if (busy.value || !currentNote.value || currentVault.value?.access_origin !== 'owned' || !history.value.some(h => h.id === id)) return;
    busy.value = true;
    historySelection.value = null;
    try {
        const result = await api<Envelope<HistoryVersion>>('/api/vaults/' + currentVaultId.value + '/notes/' + currentNote.value.id + '/history/' + id);
        if (result.data.current_version !== currentNote.value.version || result.data.id !== id) throw new ApiFailure(409, 'A nota mudou. Reabra a nota.');
        if (historyDialog.value?.open) historySelection.value = result.data;
    } catch (reason) { reportFailure(reason); }
    finally { busy.value = false; }
}
function useHistoryDraft(): void {
    if (busy.value || !canEdit.value || conflict.value || !historySelection.value || !currentNote.value || historySelection.value.current_version !== currentNote.value.version || !canDiscard()) return;
    activeLine.value=null; lineUndo=[]; lineRedo=[];
    autosavePaused.value=true; // revisão histórica requer confirmação por Salvar
    draftTitle.value = historySelection.value.title;
    draftBody.value = historySelection.value.body;
    previewMode.value = 'source';
    if (historyDialog.value?.open) historyDialog.value.close();
    message.value = 'Versão anterior carregada como rascunho. Salve para criar uma nova versão.';
}
function clearHistory(): void { history.value = []; historySelection.value = null; historyMore.value = false; }

// Menu de texto independente das ações da árvore. A seleção fica somente em memória.
const editorField = ref<RawEditorHandle | null>(null);
// O textarea DOM usa LF. A fonte preserva CRLF, CR e quebras mistas fora da edição.
const editorText = computed({
    get: () => draftBody.value.replace(/\r\n|\r/g, '\n'),
    set: (value: string) => {
        if (!canEdit.value || blockEditing.value || conflict.value || (busy.value && !savingNote.value)) return;
        const source = draftBody.value;
        draftBody.value = replaceSpan(source, {start:0,end:source.length}, value);
    },
});
let splitRefreshTimer: number | undefined;
function refreshSplitOnBlur(): void {
    window.clearTimeout(splitRefreshTimer);
    const note = currentNote.value, vault = currentVaultId.value, body = draftBody.value;
    if (previewMode.value !== 'split' || preview.value || blockEditing.value || menu.value) return;
    // Allow the click that caused blur (navigation, save, menu) to complete first.
    splitRefreshTimer = window.setTimeout(() => {
        if (currentNote.value === note && currentVaultId.value === vault && draftBody.value === body && previewMode.value === 'split'
            && !preview.value && !blockEditing.value && !menu.value && !(editorField.value?.focused ?? false) && !graphOpen.value) void refreshEditedPreview();
    }, 150);
}
const continuousEnabled=ref(true);
const activeLine=ref<number|null>(null);
const continuousRoot=ref<HTMLElement|null>(null);
const useContinuous=computed(()=>continuousEnabled.value&&previewMode.value==='source'&&canEdit.value&&canUseContinuous(draftBody.value));
const liveLines=computed(()=>useContinuous.value?describeLines(draftBody.value):[]);
let lineUndo:{body:string;offset:number}[]=[];
let lineRedo:{body:string;offset:number}[]=[];
watch(()=>currentNote.value?.id,()=>{activeLine.value=null;lineUndo=[];lineRedo=[];});
function liveField():HTMLTextAreaElement|null {return continuousRoot.value?.querySelector('textarea')??null;}
function rememberLive(offset:number):void {
    if(!useContinuous.value)return;
    lineUndo.push({body:draftBody.value,offset}); if(lineUndo.length>24)lineUndo.shift(); lineRedo=[];
}
function focusEditor(start:number,end=start):void {
    if(useContinuous.value){
        const a=linePosition(draftBody.value,start), b=linePosition(draftBody.value,end);
        if(a.line===b.line){activeLine.value=a.line;void nextTick().then(()=>{const f=liveField();f?.focus();f?.setSelectionRange(a.column,b.column);});return;}
        continuousEnabled.value=false; activeLine.value=null;
    }
    void nextTick().then(()=>{editorField.value?.focus();editorField.value?.setSelectionRange(draftBody.value.slice(0,start).replace(/\r\n|\r/g,'\n').length,draftBody.value.slice(0,end).replace(/\r\n|\r/g,'\n').length);});
}
function activateLine(index:number,atEnd=false):void {
    if(!canEdit.value||(busy.value&&!savingNote.value))return;
    const line=liveLines.value[index]; if(!line)return;
    focusEditor(lineOffset(draftBody.value,index)+(atEnd?line.raw.length:0));
}
function openLineMenu(event:MouseEvent|KeyboardEvent,index:number):void {
    activateLine(index);
    void nextTick().then(()=>openEditorMenu(event));
}
function editLive(event:Event,index:number):void {
    const field=event.target as HTMLTextAreaElement;
    if((event as InputEvent).isComposing)return;
    if(!canEdit.value||(busy.value&&!savingNote.value))return;
    const result=replaceLine(draftBody.value,index,field.value);
    if(result.text===draftBody.value)return;
    rememberLive(result.offset+Math.min(field.selectionStart,liveLines.value[index]?.raw.length??0));
    const position=result.offset+field.selectionStart;
    draftBody.value=result.text;
    const next=linePosition(result.text,position);
    if(!useContinuous.value||next.line!==index)focusEditor(position);
}
function moveLive(index:number,direction:-1|1):void {
    if(!useContinuous.value||!canEdit.value||(busy.value&&!savingNote.value))return;
    const moved=moveLine(draftBody.value,index,direction);if(moved.text===draftBody.value)return;
    rememberLive(lineOffset(draftBody.value,index));draftBody.value=moved.text;
    focusEditor(lineOffset(moved.text,moved.line));
}
function liveKey(event:KeyboardEvent,index:number):void {
    if(event.isComposing||!canEdit.value||(busy.value&&!savingNote.value))return;
    const field=event.target as HTMLTextAreaElement, start=field.selectionStart,end=field.selectionEnd;
    const offset=lineOffset(draftBody.value,index);
    if((event.ctrlKey||event.metaKey)&&event.key.toLowerCase()==='a'){event.preventDefault();continuousEnabled.value=false;focusEditor(0,draftBody.value.length);return;}
    if((event.ctrlKey||event.metaKey)&&['z','y'].includes(event.key.toLowerCase())){
        event.preventDefault(); const redo=event.shiftKey||event.key.toLowerCase()==='y';const source=redo?lineRedo:lineUndo,target=redo?lineUndo:lineRedo;const state=source.pop();if(state){target.push({body:draftBody.value,offset:offset+start});draftBody.value=state.body;focusEditor(state.offset);}return;
    }
    if(event.altKey&&['ArrowUp','ArrowDown'].includes(event.key)){event.preventDefault();moveLive(index,event.key==='ArrowUp'?-1:1);return;}
    if(start!==end)return;
    if((event.key==='ArrowUp'||event.key==='ArrowLeft')&&start===0&&index>0){event.preventDefault();activateLine(index-1,true);return;}
    if((event.key==='ArrowDown'||event.key==='ArrowRight')&&end===field.value.length&&index<liveLines.value.length-1){event.preventDefault();activateLine(index+1);return;}
    if(event.key==='Backspace'&&start===0&&index>0){event.preventDefault();rememberLive(offset);draftBody.value=draftBody.value.slice(0,offset-1)+draftBody.value.slice(offset);focusEditor(offset-1);return;}
    if(event.key==='Delete'&&end===field.value.length&&index<liveLines.value.length-1){event.preventDefault();rememberLive(offset+end);draftBody.value=draftBody.value.slice(0,offset+end)+draftBody.value.slice(offset+end+1);focusEditor(offset+end);}
}
function switchSource():void {if(readingOnly.value)return;continuousEnabled.value=false;activeLine.value=null;lineUndo=[];lineRedo=[];previewMode.value='source';}
function switchContinuous():void {if(readingOnly.value)return;continuousEnabled.value=true;activeLine.value=null;lineUndo=[];lineRedo=[];previewMode.value='source';}

const contextMenu = ref<HTMLElement | null>(null);
const tabsMenuTrigger = ref<HTMLElement | null>(null);
const viewportWidth = ref(window.innerWidth);
const viewportHeight = ref(window.innerHeight);
const menu = ref<{x:number; y:number; kind:'edit'|'rendered'|'read'|'folder'|'file'|'vault'|'note-actions'|'trash'|'tabs'|'transfer'; noteId?:string; folderId?:number; vaultId?:number} | null>(null);
const submenu = ref<'format'|'paragraph'|'insert'|null>(null);
const selection = ref({ start: 0, end: 0, note: '', vault: null as number | null, version: 0, body: '', read: '' });
const renderedMapped = computed(() => selection.value.start >= 0 && selection.value.end >= selection.value.start && selection.value.end <= selection.value.body.length);
const literalMenu = ref(false);
const clipboardAvailable = computed(() => menu.value?.kind !== 'rendered' || renderedMapped.value);
const formatAvailable = computed(() => clipboardAvailable.value && !literalMenu.value);
const menuText = computed(() => selection.value.read || selection.value.body.slice(Math.max(0,selection.value.start),Math.max(0,selection.value.end)));
const canExtractSelection = computed(() => (menu.value?.kind === 'rendered' || menu.value?.kind === 'edit') && formatAvailable.value && selection.value.end > selection.value.start && currentVault.value?.access_origin === 'owned' && (currentNote.value?.folder_id == null ? canCreateRoot.value : createFolders.value.some(f => f.id === currentNote.value?.folder_id)));
const formatting: { label: string; action: EditAction }[] = [
    {label:'Negrito',action:'bold'}, {label:'Itálico',action:'italic'}, {label:'Riscado',action:'strike'}, {label:'Realce',action:'highlight'}, {label:'Código',action:'code'}, {label:'Equação',action:'equation'}, {label:'Comentário',action:'comment'}, {label:'Limpar formatação',action:'clear'},
];
const paragraphs: { label:string; action:EditAction }[] = [
    {label:'Lista de marcadores',action:'bullet'}, {label:'Lista numerada',action:'numbered'}, {label:'Lista de tarefas',action:'task'},
    ...([1,2,3,4,5,6] as const).map(n=>({label:'Título '+n,action:('h'+n) as EditAction})),
    {label:'Texto',action:'paragraph'}, {label:'Citação',action:'quote'},
];
const insertions: { label:string; action:EditAction }[] = [
    {label:'Nota de rodapé',action:'footnote'}, {label:'Tabela',action:'table'}, {label:'Destaque',action:'callout'}, {label:'Régua horizontal',action:'rule'}, {label:'Bloco de código',action:'codeblock'}, {label:'Equação em bloco',action:'mathblock'},
];
function formatIcon(action: EditAction): 'bold'|'italic'|'strike'|'highlight'|'source'|'equation'|'comment'|'eraser'|'list'|'numbered'|'task'|'format'|'paragraph'|'quote'|'table'|'rule'|'info' {
    switch(action) {
        case 'bold': case 'italic': case 'strike': case 'highlight': case 'comment': case 'paragraph': return action;
        case 'code': case 'codeblock': return 'source';
        case 'equation': case 'mathblock': return 'equation';
        case 'clear': return 'eraser';
        case 'bullet': return 'list'; case 'numbered': return 'numbered'; case 'task': return 'task';
        case 'quote': case 'callout': return 'quote'; case 'table': return 'table'; case 'rule': return 'rule'; case 'footnote': return 'info';
        default: return 'format';
    }
}
const menuGroups: {id:'format'|'paragraph'|'insert'; label:string; icon:'format'|'paragraph'|'insert'; items:{label:string;action:EditAction}[]}[] = [
    {id:'format',label:'Formatar',icon:'format',items:formatting}, {id:'paragraph',label:'Parágrafo',icon:'paragraph',items:paragraphs}, {id:'insert',label:'Inserir',icon:'insert',items:insertions},
];
function closeContextMenu(focus = false): void { const was = menu.value?.kind; menu.value = null; submenu.value = null; selection.value = {start:0,end:0,note:'',vault:null,version:0,body:'',read:''}; if (focus && was === 'transfer') transferTrigger.value?.focus(); if (focus && was === 'tabs') tabsMenuTrigger.value?.focus(); if (focus && was === 'trash') trashTrigger.value?.focus(); if (focus && was === 'edit') (useContinuous.value?liveField():editorField.value)?.focus(); if (focus && was === 'rendered') document.querySelector<HTMLElement>('.rendered-note .rendered-block-input')?.focus({preventScroll:true}); }
async function positionMenu(x:number,y:number,kind:'edit'|'rendered'|'read'|'folder'|'file'|'vault'|'note-actions'|'trash'|'tabs'|'transfer', noteId?:string, folderId?:number, vaultId?:number): Promise<void> {
    menu.value = {x,y,kind,noteId,folderId,vaultId}; submenu.value = null;
    await nextTick();
    if (!contextMenu.value || !menu.value) return;
    const box = contextMenu.value.getBoundingClientRect();
    menu.value = {...menu.value,x:Math.max(4,Math.min(x,window.innerWidth-box.width-4)),y:Math.max(4,Math.min(y,window.innerHeight-box.height-4))};
    contextMenu.value.querySelector<HTMLElement>('button:not(:disabled),a')?.focus({preventScroll:true});
}
function openEditorMenu(event: MouseEvent | KeyboardEvent): void {
    if (busy.value || !currentNote.value) return;
    const field = useContinuous.value?liveField():editorField.value;
    if(!field)return;
    const offset=useContinuous.value&&activeLine.value!==null?lineOffset(draftBody.value,activeLine.value):0;
    const isRaw = !useContinuous.value;
    const box = isRaw ? (field as RawEditorHandle).dom?.getBoundingClientRect() ?? {left:0,top:0} : (field as HTMLTextAreaElement).getBoundingClientRect();
    const body = draftBody.value;
    const span = useContinuous.value ? {start:offset+field.selectionStart,end:offset+field.selectionEnd} : textareaSelection(body,{start:0,end:body.length},field.selectionStart,field.selectionEnd);
    if (!span) return;
    literalMenu.value = touchesLiteralSource(body,span.start,span.end);
    selection.value = {...span,note:currentNote.value.id,vault:currentVaultId.value,version:currentNote.value.version,body,read:''};
    void positionMenu(event instanceof MouseEvent ? event.clientX : box.left+16,event instanceof MouseEvent ? event.clientY : box.top+16,canEdit.value && !field.readOnly ? 'edit':'read');
}
function openReadingMenu(event: MouseEvent | KeyboardEvent, span: {start:number;end:number}|null, visible: string, literalOnly = false): void {
    if (!currentNote.value || busy.value) return;
    const box = (event.target instanceof Element ? event.target : document.getElementById('editor-pane'))?.getBoundingClientRect();
    literalMenu.value = literalOnly;
    selection.value = {start:span?.start ?? -1,end:span?.end ?? -1,note:currentNote.value.id,vault:currentVaultId.value,version:currentNote.value.version,body:draftBody.value,read:visible};
    void positionMenu(event instanceof MouseEvent ? event.clientX : (box?.left ?? 0)+16,event instanceof MouseEvent ? event.clientY : (box?.top ?? 0)+16,
        canEdit.value && previewMode.value !== 'source' && !readingOnly.value && !conflict.value ? 'rendered':'read');
}
function commitRenderedMenu(text: string): void {
    // Preserve the displayed preview until the authoritative draft response arrives.
    blockEditing.value = true;
    draftBody.value = text;
    blockEditing.value = false;
    void refreshEditedPreview();
}
function validMenuEdit(snapshot: typeof selection.value): boolean {
    return canEdit.value && !busy.value && !conflict.value && !loginRequired.value && currentVaultId.value === snapshot.vault && currentNote.value?.id === snapshot.note && currentNote.value.version === snapshot.version && draftBody.value === snapshot.body
        && snapshot.start >= 0 && snapshot.end >= snapshot.start && snapshot.end <= snapshot.body.length;
}
async function searchMenuSelection(): Promise<void> {
    const text = menuText.value.trim(), snapshot = {...selection.value};
    closeContextMenu();
    if (text.length < 2 || text.length > 120 || busy.value || loginRequired.value || currentVaultId.value !== snapshot.vault || currentNote.value?.id !== snapshot.note || currentNote.value.version !== snapshot.version) return;
    showLibrary('search'); searchTerm.value = text;
    await searchContent();
}
async function extractMenuSelection(): Promise<void> {
    if (!canExtractSelection.value) return;
    const snapshot = {...selection.value}, vault = currentVaultId.value, folder = currentNote.value?.folder_id ?? null;
    const fromRendered = menu.value?.kind === 'rendered';
    closeContextMenu();
    if (!validMenuEdit(snapshot) || vault === null || pendingImport || pendingCreate) { error.value='Verifique operações anteriores antes de extrair uma seleção.'; return; }
    const body = snapshot.body.slice(snapshot.start,snapshot.end);
    const title = await askCreationName('extract');
    if (!title || !validMenuEdit(snapshot) || currentVaultId.value !== vault || currentVault.value?.access_origin !== 'owned') return;
    if (!/^[\p{L}\p{N} _-]+$/u.test(title) || notes.value.some(n=>n.title.normalize('NFC').toLocaleLowerCase('pt-BR')===title.normalize('NFC').toLocaleLowerCase('pt-BR'))) {
        error.value='Escolha um título único, sem caracteres especiais, para a nova nota.'; return;
    }
    busy.value = true; error.value = '';
    try {
        pendingImport = {vault,folder,title,body,key:crypto.randomUUID()};
        const result = await api<Envelope<NoteSummary>>('/api/vaults/'+vault+'/notes','POST',{title,body,folder_id:folder},pendingImport.key);
        pendingImport = null;
        if (result.data.vault_id !== vault || result.data.title !== title || (result.data.folder_id ?? null) !== folder) throw new ApiFailure(409,'Criação não confirmada. A seleção original foi preservada.');
        const confirmed = (await api<Envelope<Note>>('/api/vaults/'+vault+'/notes/'+result.data.id)).data;
        if (confirmed.id !== result.data.id || confirmed.vault_id !== vault || confirmed.body !== body || confirmed.title !== title || (confirmed.folder_id ?? null) !== folder) throw new ApiFailure(409,'O conteúdo da nova nota não foi confirmado. A seleção original foi preservada.');
        // Never remove text until the new note is confirmed. No cross-folder sharing.
        if (currentVaultId.value !== vault || currentNote.value?.id !== snapshot.note || currentNote.value.version !== snapshot.version || draftBody.value !== snapshot.body || !canEdit.value || conflict.value || loginRequired.value) {
            message.value = 'Nova nota criada; a seleção original não foi substituída.';
            return;
        }
        if (!notes.value.some(n=>n.id===result.data.id)) notes.value.push(result.data);
        notes.value.sort((a,b)=>a.title.localeCompare(b.title));
        if (!fromRendered) rememberLive(snapshot.start);
        blockEditing.value = fromRendered;
        draftBody.value = snapshot.body.slice(0,snapshot.start)+'[['+title+']]'+snapshot.body.slice(snapshot.end);
        blockEditing.value = false;
        message.value = 'Seleção extraída; salve a nota original.';
    } catch (reason) { reportFailure(reason); }
    finally { busy.value = false; }
    if (currentVaultId.value === vault && currentNote.value?.id === snapshot.note && canEdit.value && draftBody.value !== snapshot.body) {
        if (previewMode.value !== 'source') await refreshEditedPreview();
        if (!fromRendered && currentVaultId.value === vault && currentNote.value?.id === snapshot.note && canEdit.value && !conflict.value) focusEditor(snapshot.start+title.length+4);
    }
}
function openTreeMenu(event: MouseEvent, kind:'folder'|'file', id:number|string): void {
    if (busy.value) return;
    closeContextMenu();
    void positionMenu(event.clientX,event.clientY,kind,kind === 'file' ? String(id):undefined,kind === 'folder' ? Number(id):undefined);
}
function applyFormat(action: EditAction): void {
    const kind = menu.value?.kind;
    if ((kind !== 'edit' && kind !== 'rendered') || !formatAvailable.value || !validMenuEdit(selection.value)) { closeContextMenu(); return; }
    const result = editMarkdown(draftBody.value,selection.value.start,selection.value.end,action);
    if (kind === 'rendered') {
        closeContextMenu();
        commitRenderedMenu(result.text); return;
    }
    closeContextMenu();
    rememberLive(result.start);
    draftBody.value = result.text;
    focusEditor(result.start,result.end);
}
async function clipboardAction(action:'cut'|'copy'|'paste'|'all'): Promise<void> {
    const snapshot = {...selection.value}; const kind = menu.value?.kind;
    const validEdit = (kind === 'edit' || kind === 'rendered') && validMenuEdit(snapshot);
    const text = kind === 'read' || kind === 'rendered' ? snapshot.read || (snapshot.start>=0 ? snapshot.body.slice(snapshot.start,snapshot.end) : '') : snapshot.body.slice(snapshot.start,snapshot.end);
    closeContextMenu();
    if (currentVaultId.value !== snapshot.vault || currentNote.value?.id !== snapshot.note || currentNote.value.version !== snapshot.version || loginRequired.value) return;
    if (action === 'all') {
        if (kind === 'rendered' || kind === 'read') {
            const root = document.querySelector<HTMLElement>('.rendered-note');
            const field = root?.querySelector<HTMLTextAreaElement>('.rendered-block-input');
            if (field) { field.focus({preventScroll:true}); field.select(); }
            else if (root) { const range=document.createRange(); range.selectNodeContents(root); const selected=window.getSelection(); selected?.removeAllRanges(); selected?.addRange(range); }
        } else if (validEdit) focusEditor(0,draftBody.value.length);
        return;
    }
    try {
        if (action === 'copy' || action === 'cut' && validEdit) { if (text) await navigator.clipboard.writeText(text); }
        const pasted = action === 'paste' && validEdit ? await navigator.clipboard.readText() : '';
        if ((action === 'cut' || action === 'paste') && validEdit && validMenuEdit(snapshot)) {
            const replacement = replaceSpan(snapshot.body,{start:snapshot.start,end:snapshot.end},pasted.replace(/\r\n|\r/g,'\n'));
            if (kind === 'rendered') { commitRenderedMenu(replacement); return; }
            rememberLive(snapshot.start); draftBody.value = replacement;
            focusEditor(replacement.length-(snapshot.body.length-snapshot.end));
        }
    } catch { error.value = 'Acesso à área de transferência indisponível. Use os atalhos nativos do teclado.'; }
}
function menuKey(event: KeyboardEvent): void {
    if (event.key === 'Escape') { event.preventDefault(); closeContextMenu(true); return; }
    if (event.key === 'ArrowRight' && contextMenu.value) {
        const button = document.activeElement as HTMLElement | null; const group = button?.closest('.context-group');
        if (group) { event.preventDefault(); button?.click(); void nextTick().then(()=>group.querySelector<HTMLElement>('.context-submenu button')?.focus()); }
        return;
    }
    if (event.key === 'ArrowLeft' && submenu.value) { event.preventDefault(); const group = (document.activeElement as HTMLElement)?.closest('.context-group'); submenu.value=null; group?.querySelector<HTMLElement>('button')?.focus(); return; }
    if (['ArrowDown','ArrowUp','Home','End'].includes(event.key) && contextMenu.value) {
        const items = Array.from(contextMenu.value.querySelectorAll<HTMLElement>('button:not(:disabled),a'));
        if (!items.length) return;
        event.preventDefault(); const i = items.indexOf(document.activeElement as HTMLElement);
        items[event.key === 'Home' ? 0 : event.key === 'End' ? items.length-1 : (i+(event.key === 'ArrowDown'?1:items.length-1)+items.length)%items.length]?.focus();
    }
}
function closeOutside(event: MouseEvent): void { if (menu.value && !contextMenu.value?.contains(event.target as Node)) closeContextMenu(); }
function closeOnResize(): void { viewportWidth.value = window.innerWidth; viewportHeight.value = window.innerHeight; closeContextMenu(); }
function newInFolder(id: number): void { closeContextMenu(); if (!createFolders.value.some(f=>f.id===id)) return; createFolder.value=id; void createNote(); }
function openTreeNote(id: string): void { closeContextMenu(); void selectNote(id); }
function openTabsMenu(event: MouseEvent): void {
    if (busy.value || !tabs.value.length || isHome.value) return;
    if (event.type === 'click' && menu.value?.kind === 'tabs') { closeContextMenu(true); return; }
    const box = tabsMenuTrigger.value?.getBoundingClientRect();
    if (!box) return;
    closeContextMenu();
    void positionMenu(event.type === 'contextmenu' ? event.clientX : box.right - 220,
        event.type === 'contextmenu' ? event.clientY : box.bottom, 'tabs');
}
function noteActions(event:MouseEvent):void { if(busy.value || !currentNote.value) return; closeContextMenu(); const box=(event.currentTarget as HTMLElement).getBoundingClientRect(); void positionMenu(box.right-220,box.bottom,'note-actions',currentNote.value.id); }
async function treeHistory(id:string):Promise<void> { closeContextMenu(); if(currentNote.value?.id!==id) await selectNote(id); if(currentNote.value?.id===id) await loadHistory(); }
async function focusNoteTitle(id:string):Promise<void> { closeContextMenu(); if(currentNote.value?.id!==id) await selectNote(id); if(currentNote.value?.id===id && canEdit.value) { previewMode.value='source'; await nextTick(); editorTitle.value?.focus(); editorTitle.value?.select(); } }
async function copyLogicalPath(id:string):Promise<void> { closeContextMenu(); const note=notes.value.find(n=>n.id===id); if(!note || !currentVault.value) return; const path=logicalFilePath(currentVault.value,note,folders.value); if(path===null){error.value='Caminho lógico indisponível.';return;} try { await navigator.clipboard.writeText(path); message.value='Caminho lógico copiado'; } catch { error.value='Área de transferência indisponível.'; } }
async function archiveTreeNote(id:string):Promise<void> { closeContextMenu(); if(currentNote.value?.id!==id) await selectNote(id); if(currentNote.value?.id===id) await archiveNote(); }


function workspaceKey(event: KeyboardEvent): void {
    if (locked.value || document.querySelector(".identity-box[open]")) return;
    if (event.isComposing) return;
    if (menu.value && event.key === 'Escape') { closeContextMenu(true); return; }
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's' && currentNote.value && !nameDialog.value?.open && !historyDialog.value?.open && !settingsDialog.value?.open && !helpDialog.value?.open && !managementDialog.value?.open && !protectionDialog.value?.open && !graphOpen.value) {
        event.preventDefault();
        if (dirty.value) void saveNote();
    }
}

function workspaceStorage(): Storage | null {
    try { return window.localStorage; } catch { return null; }
}
function persistWorkspace(): void {
    window.clearTimeout(workspaceSaveTimer);
    if (busy.value || openingNote.value || loginRequired.value || suspendedDraft.value || currentVaultId.value === null || requestLifetime.signal.aborted) return;
    const note = currentNote.value;
    const viewport = documentScroll.value;
    const source = useContinuous.value ? documentScroll.value : editorField.value?.dom;
    const editorHandle = useContinuous.value ? null : editorField.value;
    let position: WorkspacePosition | null = null;
    if (note && !note.password_locked && !dirty.value && !conflict.value && viewport && !graphOpen.value && (previewMode.value === 'source' || preview.value || note.original_sha256)) {
        const top = viewport.getBoundingClientRect().top;
        // Âncora estrutural sem texto privado; deslocamento absoluto como fallback.
        const block = Array.from(viewport.querySelectorAll<HTMLElement>(useContinuous.value ? '[data-workspace-line]' : '[data-rendered-block]')).find(element => element.getClientRects().length > 0 && element.getBoundingClientRect().bottom > top);
        const blockIndex = block?.dataset.renderedBlock ?? block?.dataset.workspaceLine;
        position = {version:note.version, mode:previewMode.value, continuous:useContinuous.value,
            top:viewport.scrollTop, block:blockIndex !== undefined && /^\d+$/.test(blockIndex) ? Number(blockIndex) : null,
            offset:block ? block.getBoundingClientRect().top - top : 0,
            editorTop:source?.scrollTop ?? 0, selectionStart:editorHandle?.selectionStart ?? 0, selectionEnd:editorHandle?.selectionEnd ?? 0};
    }
    const previous = readWorkspaceSession(workspaceStorage(), accountId, currentVaultId.value);
    // No grafo, preservar a última posição da nota; não inventar posição a partir de um DOM ausente.
    if (!position && note && !note.password_locked && !dirty.value && (graphOpen.value || previewFailed.value) && previous.active === note.id && previous.position?.version === note.version) position = previous.position;
    writeWorkspaceSession(workspaceStorage(), accountId, currentVaultId.value, {
        expanded:retainExpandedFolders(folders.value,expandedFolders.value), tabs:tabs.value.map(tab=>tab.id),
        active:note?.id ?? null, libraryTop:libraryScroll.value?.scrollTop ?? previous.libraryTop, graphTab:graphTabOpen.value, position,
    });
}
function scheduleWorkspaceSave(): void {
    window.clearTimeout(workspaceSaveTimer);
    workspaceSaveTimer = window.setTimeout(persistWorkspace, 200);
}
function restoreWorkspacePosition(position: WorkspacePosition): void {
    const viewport = documentScroll.value;
    if (!viewport) return;
    const block = position.block === null ? null : viewport.querySelector<HTMLElement>(position.continuous ? `[data-workspace-line="${position.block}"]` : `[data-rendered-block="${position.block}"]`);
    viewport.scrollTop = block && block.getClientRects().length ? viewport.scrollTop + block.getBoundingClientRect().top - viewport.getBoundingClientRect().top - position.offset : position.top;
    const field = position.continuous ? liveField() : editorField.value;
    if (field && position.mode !== 'read') {
        field.setSelectionRange(Math.min(position.selectionStart,field.value.length),Math.min(position.selectionEnd,field.value.length));
        if (position.continuous) field.focus();
        else (field as RawEditorHandle).dom?.scrollTo?.(0, position.editorTop);
    }
}
watch([busy, currentVaultId, expandedFolders, tabIds, currentNote, previewMode, continuousEnabled, graphTabOpen, graphOpen], () => persistWorkspace(), {flush:'post'});

onMounted(() => {
    window.addEventListener('cianita-session-ended', sessionEnded);
    window.addEventListener('pagehide', persistWorkspace);
    window.addEventListener('keydown', workspaceKey);
    window.addEventListener('click', closeOutside);
    window.addEventListener('resize', closeOnResize);
    window.addEventListener('beforeunload', leavePage);
    window.addEventListener('pageshow', pageRestored);
    autosaveTimer=window.setInterval(autosaveTick,AUTOSAVE_INTERVAL);
    if (!locked.value) void loadVaults();
});
onUnmounted(() => {
    document.title = browserTabTitle(null, false);
    window.clearTimeout(workspaceSaveTimer);
    window.removeEventListener('cianita-session-ended', sessionEnded);
    window.removeEventListener('pagehide', persistWorkspace);
    noticeTimer.clear(); importAlertTimer.clear(); importPanelTimers.clear(); importStopping.value = true;
    if(autosaveTimer!==undefined)window.clearInterval(autosaveTimer);
    window.clearTimeout(splitRefreshTimer);
    requestLifetime.abort();
    managementRequest?.abort();
    finishCreation?.(null);
    finishCreation = null; finishDelete?.(false); finishDelete = null;
    window.removeEventListener('keydown', workspaceKey);
    window.removeEventListener('click', closeOutside);
    window.removeEventListener('resize', closeOnResize);
    window.removeEventListener('beforeunload', leavePage);
    window.removeEventListener('pageshow', pageRestored);
});
</script>

<template>
    <AccountSecurity v-if="!loginRequired" ref="security" @changed="passwordChanged" @locked="locked=$event"/>
    <div :inert="locked" :class="['workspace', 'workspace-r3', 'workspace--panels-' + panelSize, { 'workspace--library-hidden': !libraryOpen || graphOpen, 'workspace-home': isHome, 'workspace--graph':graphOpen }]">
        <a class="skip-link" href="#editor-pane">Ir para o conteúdo</a>
        <header v-if="!isHome" class="library-chrome" aria-label="Navegação principal">
            <AppButton class="icon-button library-home" aria-label="Página inicial" title="Página inicial — cofres" :disabled="busy" @click="goHome"><AppIcon name="home" /></AppButton>
            <div v-if="libraryOpen || graphOpen" class="library-chrome-tools">
                <AppButton class="icon-button" aria-label="Explorador" title="Explorador" :aria-pressed="!graphOpen && libraryView === 'files'" @click="showLibrary('files')"><AppIcon name="folder" /></AppButton>
                <AppButton class="icon-button" aria-label="Pesquisar" title="Pesquisar" :aria-pressed="!graphOpen && libraryView === 'search'" @click="showLibrary('search')"><AppIcon name="search" /></AppButton>
                <AppButton class="icon-button" aria-label="Mapa mental" title="Abrir mapa mental do cofre" :disabled="busy" @click="openGraph()"><AppIcon name="graph"/></AppButton>
            </div>
            <AppButton class="icon-button library-toggle" aria-label="Alternar biblioteca" title="Alternar biblioteca" aria-controls="vault-panel" :aria-expanded="libraryOpen && !graphOpen" :disabled="busy" @click="toggleLibrary"><AppIcon name="panel" /></AppButton>
        </header>
        <aside v-if="!isHome" id="vault-panel" v-show="libraryOpen && !graphOpen" class="library-sidebar" aria-label="Biblioteca">
            <div v-show="libraryView === 'files'" id="notes-panel" class="library-files">
                <div class="library-actions" aria-label="Ações da biblioteca">
                    <AppButton class="icon-button" aria-label="Nova nota" title="Nova nota" :disabled="busy || !canCreate" @click="createNote"><AppIcon name="edit" /></AppButton>
                    <a v-if="currentVault" class="icon-button button-subtle" :href="'/vaults/' + currentVault.id + '/folders'" aria-label="Organizar pastas" title="Criar ou organizar pastas" @click="(event) => { if (busy || !canDiscard()) event.preventDefault(); }"><AppIcon name="folderPlus" /></a>
                    <AppButton class="icon-button" :aria-label="expandedFolders.length ? 'Recolher todas as pastas' : 'Expandir todas as pastas'" :title="expandedFolders.length ? 'Recolher todas as pastas' : 'Expandir todas as pastas'" :disabled="!folders.length || busy || !!noteFilter.trim()" @click="toggleAllFolders"><AppIcon :name="expandedFolders.length ? 'collapse' : 'expand'" /></AppButton>
                    <AppButton class="icon-button" aria-label="Atualizar acessos" title="Atualizar acessos" :disabled="busy" @click="loadVaults"><AppIcon name="refresh" /></AppButton>
                    <label v-if="canCreate" class="icon-button library-import" title="Importar nota Markdown" aria-label="Importar nota Markdown"><AppIcon name="upload" /><input type="file" accept=".md,text/markdown" :disabled="busy" @change="importMarkdown"></label>
                    <AppButton class="icon-button" aria-label="Filtrar arquivos" title="Filtrar arquivos" aria-controls="library-filter" :aria-expanded="filterOpen" :disabled="!currentVault || busy" @click="toggleFilter"><AppIcon name="filter" /></AppButton>
                </div>
                <label id="library-filter" v-show="currentVault && filterOpen" class="library-filter"><AppIcon name="search" /><input ref="filterField" v-model="noteFilter" aria-label="Filtrar títulos" type="search" :disabled="busy" autocomplete="off" placeholder="Filtrar arquivos"></label>
                <div ref="libraryScroll" class="library-scroll" @scroll.passive="scheduleWorkspaceSave">
                    <p v-if="!currentVault && !busy" class="library-hint">Selecione ou crie um cofre para começar.</p>
                    <p v-else-if="!rows.length && !busy" class="library-hint">{{ noteFilter ? 'Nenhum título encontrado.' : 'Cofre vazio.' }}</p>
                    <nav aria-label="Notas" class="file-tree">
                        <template v-for="row in rows" :key="row.key">
                            <button v-if="row.kind === 'folder'" type="button" class="tree-row folder-row" :style="{ '--depth': Math.min(row.depth, 8) }" :aria-expanded="row.expanded" :title="row.folder.name" :disabled="busy || !!noteFilter.trim()" @contextmenu.prevent="openTreeMenu($event, 'folder', row.folder.id)" @click="toggleFolder(row.folder.id)"><AppIcon name="chevron" :class="{ 'tree-chevron-open': row.expanded }" /><span>{{ row.folder.name }}</span></button>
                            <button v-else type="button" :data-note-id="row.note.id" :style="{ '--depth': Math.min(row.depth, 8) }" :class="['tree-row', 'file-row', { active: currentNote?.id === row.note.id }]" :aria-current="currentNote?.id === row.note.id ? 'page' : undefined" :title="row.note.title" :disabled="busy" @contextmenu.prevent="openTreeMenu($event, 'file', row.note.id)" @click="selectNote(row.note.id)"><AppIcon name="note"/><span>{{ row.note.title }}</span></button>
                        </template>
                    </nav>
                </div>
            </div>
            <section v-show="libraryView === 'search'" class="library-search" aria-label="Pesquisa de conteúdo">
                <h2>Pesquisa</h2>
                <p v-if="!currentVault" class="library-hint">Selecione um cofre.</p>
                <form v-else class="content-search" @submit.prevent="searchContent">
                    <label class="filter-label">Buscar no cofre <input ref="searchField" v-model="searchTerm" type="search" minlength="2" maxlength="120" :disabled="busy" autocomplete="off" placeholder="Texto ou título"></label>
                    <AppButton type="submit" :disabled="busy || searchTerm.trim().length < 2">Pesquisar</AppButton>
                    <section v-if="searchResults !== null" aria-label="Resultados da pesquisa" class="search-results">
                        <p role="status" class="helper">{{ searchResults.length }} resultado(s){{ searchPartial ? ' · pesquisa parcial por limite' : '' }}</p>
                        <button v-for="result in searchResults" :key="result.id" type="button" class="tree-row file-row" :disabled="busy" @click="openSearchResult(result.id)"><AppIcon name="note" /><span>{{ result.title }}</span></button>
                    </section>
                </form>
            </section>
            <div class="library-footer">
                <AppButton v-if="loginRequired" :disabled="busy" @click="loginAgain">Entrar novamente</AppButton>
                <p v-if="suspendedDraft" class="helper">Rascunho oculto em memória, sem recuperação disponível.</p>
                <div class="vault-footer-row">
                    <button type="button" class="vault-home-link" :disabled="busy" @click="goHome" title="Voltar aos cofres"><AppIcon name="vault" /><span>{{ currentVault?.name }}</span><AppIcon name="chevron" /></button>
                    <AppButton class="icon-button" aria-label="Ajuda" title="Ajuda" @click="openHelp"><AppIcon name="help" /></AppButton>
                    <AppButton class="icon-button" aria-label="Configurações" title="Configurações" @click="openSettings()"><AppIcon name="settings" /></AppButton>
                </div>
            </div>
        </aside>

        <main v-if="!isHome" id="editor-pane" class="editor-pane" tabindex="-1" :aria-busy="busy">
            <nav class="note-tabs" aria-label="Notas abertas" @contextmenu.prevent="openTabsMenu">
                <div class="note-tab-list">
                <div v-for="tab in tabs" :key="tab.id" class="note-tab" :class="{ 'note-tab--active': !graphOpen && currentNote?.id === tab.id }">
                    <button type="button" :aria-current="!graphOpen && currentNote?.id === tab.id ? 'page' : undefined"
                        :disabled="busy" @click="selectNote(tab.id)"><span>{{ tab.title }}</span></button>
                    <button type="button" :aria-label="'Fechar nota ' + tab.title" :disabled="busy" @click="closeTab(tab.id)"><AppIcon name="close" /></button>
                </div>
                <div v-if="graphTabOpen" class="note-tab graph-tab" :class="{'note-tab--active':graphOpen}"><button type="button" :aria-current="graphOpen?'page':undefined" :disabled="busy" @click="openGraph()"><AppIcon name="graph"/> Mapa mental</button><button type="button" aria-label="Fechar aba Mapa mental" :disabled="busy" @click="closeGraph"><AppIcon name="close"/></button></div>
                <span v-if="!tabs.length && !graphTabOpen" class="blank-tab">{{ currentVault?.name }}</span>
                <AppButton class="icon-button tab-add" aria-label="Nova aba de nota" title="Nova nota" :disabled="busy || !canCreate" @click="createNote"><AppIcon name="plus" /></AppButton>
                </div>
                <button ref="tabsMenuTrigger" type="button" class="icon-button tab-menu-trigger" aria-label="Opções das abas" title="Opções das abas" :aria-expanded="menu?.kind === 'tabs'" :disabled="busy || !tabs.length" @click.stop="openTabsMenu"><AppIcon name="dots"/></button>
            </nav>
            <div v-if="openingNote" class="empty-state" role="status" aria-live="polite">Carregando nota…</div>
            <NoteGraph v-else-if="graphOpen" :data="graphData" :busy="busy && !savingNote" @open="openGraphNote" @refresh="openGraph" @close="closeGraph"/>
            <div v-else-if="currentNote?.original_sha256" class="editor original-editor">
                <div class="editor-top"><LogicalPathBar v-if="currentVault" :key="currentNote.id" :parts="breadcrumb" :path="activeLogicalPath" :navigate="navigateLogicalPath" :disabled="busy || loginRequired"/></div>
                <div ref="documentScroll" class="document-scroll original-scroll" @scroll.passive="scheduleWorkspaceSave">
                <DocumentReader :key="currentNote.id" :title="currentNote.title" :size="currentNote.original_size ?? 0" :preview="currentNote.document" :url="'/vaults/'+currentVaultId+'/notes/'+currentNote.id+'/download'" :removable="currentNote.can_archive && !busy" @remove="archiveNote"/>
                </div>
            </div>
            <div v-else-if="currentNote" :class="['editor', 'editor--' + readingSize, { 'editor--split': previewMode === 'split', 'editor--context': references !== null }]">
                <div class="editor-top">
                    <LogicalPathBar v-if="currentVault" :key="currentNote.id" :parts="breadcrumb" :path="activeLogicalPath" :navigate="navigateLogicalPath" :disabled="busy || loginRequired"/>
                    <nav class="editor-modes" aria-label="Modo de edição">
                        <AppButton class="icon-button" aria-label="Bruto" title="Bruto" :aria-pressed="previewMode === 'source'" :disabled="busy || readingOnly" @click="switchSource"><AppIcon name="source"/></AppButton>
                        <AppButton class="icon-button" aria-label="Leitura" title="Leitura" :aria-pressed="previewMode === 'read'" :disabled="busy || currentNote.password_locked" @click="showPreview('read')"><AppIcon name="read" /></AppButton>
                    </nav>
                    <div class="actions">
                        <AppButton v-if="canManageProtection" class="icon-button" :aria-label="currentNote.edit_locked ? 'Liberar edição' : 'Impedir edição'" :title="currentNote.edit_locked ? 'Liberar edição' : 'Impedir edição'" :aria-pressed="!!currentNote.edit_locked" :disabled="busy || dirty || conflict || currentNote.password_locked" @click="changeNoteProtection('edit', !currentNote.edit_locked)"><AppIcon name="editLock"/></AppButton>
                        <AppButton v-if="canManageProtection" class="icon-button" :aria-label="currentNote.password_locked ? 'Desbloquear com senha' : 'Proteger por senha'" :title="currentNote.password_locked ? 'Desbloquear com senha' : 'Proteger por senha'" :aria-pressed="!!currentNote.password_locked" :disabled="busy || dirty || conflict" @click="requestPasswordProtection"><AppIcon name="lock"/></AppButton>
                        <AppButton v-if="currentVault?.access_origin === 'owned'" class="icon-button" aria-label="Histórico de versões" title="Histórico de versões" :disabled="busy || currentNote.password_locked" @click="loadHistory()"><AppIcon name="history" /></AppButton>
                        <AppButton class="icon-button" id="reference-toggle" aria-label="Referências" title="Referências" :disabled="busy || currentNote.password_locked" :aria-expanded="references !== null" :aria-controls="references ? 'note-context' : undefined" @click="references ? closeReferences() : loadReferences()"><AppIcon name="link" /></AppButton>
                        <AppButton variant="primary" class="save-note" aria-label="Salvar" title="Salvar (Ctrl+S)" :disabled="busy || conflict || !dirty || !canEdit" @click="saveNote"><AppIcon name="save"/></AppButton>
                        <AppButton class="icon-button" aria-label="Mais ações da nota" title="Mais ações da nota" :disabled="busy || readingOnly" @click.stop="noteActions"><AppIcon name="dots" /></AppButton>
                    </div>
                </div>
                <div v-if="currentNote.password_locked" class="empty-state note-locked-state" role="status">
                    <AppIcon name="lock"/>
                    <h1>Nota protegida</h1>
                    <p v-if="canManageProtection">Confirme a senha da sua conta para desbloquear esta nota.</p>
                    <p v-else>O proprietário protegeu esta nota. O conteúdo está indisponível.</p>
                    <AppButton v-if="canManageProtection" :disabled="busy" @click="requestPasswordProtection">Desbloquear com senha</AppButton>
                </div>
                <div v-else ref="documentScroll" class="document-scroll" @scroll.passive="scheduleWorkspaceSave">
                  <div class="document-title-wrap">
                    <input ref="editorTitle" v-model="draftTitle" class="note-title" aria-label="Título da nota" placeholder="Sem título" :readonly="(busy && !savingNote) || !canEdit" maxlength="180">
                    <p v-if="currentVault?.access_origin !== 'owned' && canEdit" class="helper access-warning">Salve com frequência: se o acesso for perdido, o rascunho será ocultado e não haverá recuperação automática.</p>
                  </div>
                <section v-if="conflict" class="management-card conflict-card" aria-label="Conflito de edição">
                    <h2>Conflito de versão</h2>
                    <p>Seu texto permanece nesta página. Consulte a versão atual antes de decidir.</p>
                    <AppButton :disabled="busy" @click="compareVersion">Consultar versão do servidor</AppButton>
                    <div v-if="remoteNote">
                        <h3>Servidor · versão {{ remoteNote.version }}</h3><p>{{ remoteNote.title }}</p>
                        <pre class="remote-content">{{ remoteNote.body }}</pre>
                        <AppButton :disabled="busy" @click="resolveConflict(true)">Manter meu rascunho</AppButton>
                        <AppButton :disabled="busy" @click="resolveConflict(false)">Usar versão do servidor</AppButton>
                    </div>
                </section>
                <div :class="['document-region', { 'document-region--context': references !== null }]">
                    <div :class="['editor-content', { 'editor-content--split': previewMode === 'split' }]">
                        <div v-if="useContinuous" ref="continuousRoot" class="continuous-editor" aria-label="Documento Markdown contínuo">
                            <div v-for="(line,index) in liveLines" :key="index" :data-workspace-line="index" class="continuous-row" :class="'continuous-row--'+line.kind">
                                <div class="line-move-tools" v-if="canEdit"><button type="button" :disabled="index===0||(busy&&!savingNote)" :aria-label="'Mover linha '+(index+1)+' para cima'" title="Mover linha para cima (Alt+↑)" @click="moveLive(index,-1)"><AppIcon name="up"/></button><button type="button" :disabled="index===liveLines.length-1||(busy&&!savingNote)" :aria-label="'Mover linha '+(index+1)+' para baixo'" title="Mover linha para baixo (Alt+↓)" @click="moveLive(index,1)"><AppIcon name="down"/></button></div>
                                <textarea v-if="activeLine===index" rows="1" class="continuous-line-input" :value="line.raw" aria-label="Conteúdo Markdown" :readonly="(busy&&!savingNote)||!canEdit" :spellcheck="spellcheck" @input="editLive($event,index)" @compositionend="editLive($event,index)" @keydown="liveKey($event,index)" @contextmenu.prevent="openEditorMenu" @keydown.shift.f10.prevent="openEditorMenu" />
                                <button v-else type="button" class="continuous-line-text" :aria-label="'Editar linha '+(index+1)+': '+(line.raw||'em branco')" :disabled="busy&&!savingNote" @click="activateLine(index)" @contextmenu.prevent="openLineMenu($event,index)" @keydown.shift.f10.prevent="openLineMenu($event,index)">{{ line.label || '\u00a0' }}</button>
                            </div>
                            <button type="button" class="continuous-end" aria-label="Continuar escrevendo" @click="activateLine(liveLines.length-1,true)"></button>
                        </div>
                        <!-- Modo Bruto com números de linha e destaque de sintaxe (CodeMirror 6) -->
                        <RawEditor v-else-if="previewMode !== 'read'" ref="editorField" :key="currentNote?.id" :value="editorText" @update="editorText = $event" :readonly="(busy && !savingNote) || !canEdit || blockEditing || conflict" placeholder="Comece a escrever em Markdown..." />
                        <section v-if="previewMode !== 'source'" class="markdown-reading" aria-label="Prévia Markdown">
                            <div v-if="previewLoading && !preview" class="preview-stale" role="status">Preparando leitura…</div>
                            <div v-else-if="!preview" class="preview-stale"><p class="helper" role="status">{{ previewFailed ? 'Não foi possível preparar a leitura. O Markdown original permanece preservado.' : 'Prévia desatualizada.' }}</p><AppButton :disabled="busy" @click="showPreview(previewMode === 'split' ? 'split' : 'read')">{{ previewFailed ? 'Tentar novamente' : 'Atualizar prévia' }}</AppButton></div>
                            <!-- HTML reconstruído pelo allowlist; somente URLs de imagens privadas geradas no servidor. -->
                            <template v-else>
                                <NoteProperties v-if="readingFrontmatter" :frontmatter="readingFrontmatter"/>
                                <RenderedNote :key="currentNote?.id" :menu-open="menu?.kind === 'rendered' || menu?.kind === 'read'" :html="readingHtml" :blocks="preview.blocks" :source="draftBody" :editable="canEdit && !readingOnly && !conflict" :busy="busy" :spellcheck="spellcheck" @change="value=>{if(canEdit&&!busy&&blockEditing)draftBody=value}" @editing="value=>blockEditing=value" @finish="refreshEditedPreview" @follow="followWiki" @menu="openReadingMenu"/>
                                <details v-if="preview?.metadata && (preview.metadata.tags.length || preview.metadata.outline.length || preview.metadata.links.length)" class="metadata-card">
                                    <summary>Estrutura e referências detectadas</summary>
                                    <p v-if="preview.metadata.tags.length">{{ preview.metadata.tags.map(tag => '#' + tag).join(' · ') }}</p>
                                    <ul><li v-for="heading in preview.metadata.outline" :key="heading.ordinal">{{ heading.text }}</li></ul>
                                    <ul><li v-for="(link, index) in preview.metadata.links" :key="index">{{ link.destination }}</li></ul>
                                </details>
                            </template>
                        </section>
                    </div>
                    <aside v-if="references" id="note-context" class="note-context" aria-label="Referências da nota salva">
                        <div class="context-heading"><h2>Referências</h2><AppButton aria-label="Fechar referências" @click="closeReferences"><AppIcon name="close" /></AppButton></div><p class="helper">Nota salva · versão {{ references.version }}</p>
                        <p v-if="!references.available" class="helper">Resolução indisponível: escopo parcial ou fonte não suportada. Nenhum destino foi inferido.</p>
                        <template v-else>
                            <h3>Links de saída</h3>
                            <p v-if="!references.links.length" class="helper">Nenhum link detectado.</p>
                            <ul><li v-for="(link, index) in references.links" :key="index">
                                <button v-if="link.id" type="button" class="button-subtle" :disabled="busy" @click="selectNote(link.id)">{{ link.destination }}</button>
                                <span v-else>{{ link.destination }} · {{ link.state === 'ambiguous' ? 'Ambíguo' : 'Não resolvido' }}</span>
                            </li></ul>
                            <h3>Backlinks</h3><p v-if="!references.backlinks.length" class="helper">Nenhuma referência de entrada detectada.</p>
                            <ul><li v-for="link in references.backlinks" :key="link.id"><button type="button" class="button-subtle" :disabled="busy" @click="selectNote(link.id)">{{ link.title }}</button></li></ul>
                        </template>
                    </aside>
                </div>
                </div>
            </div>
            <div v-else class="empty-state">
                
                <h1>Seu espaço de conhecimento</h1>
                <p>{{ currentVault ? 'Selecione uma nota da biblioteca ou crie uma nova para começar.' : 'Abra um cofre da biblioteca ou crie seu primeiro espaço para organizar ideias.' }}</p>
                <div class="empty-actions"><AppButton v-if="!currentVault" :disabled="busy || loginRequired" @click="createVault"><AppIcon name="plus" /> Criar cofre</AppButton><AppButton v-else-if="canCreate" :disabled="busy" @click="createNote"><AppIcon name="plus" /> Nova nota</AppButton><AppButton v-if="!libraryOpen && !currentVault" @click="showLibrary('files')">Abrir biblioteca</AppButton><AppButton v-if="currentVault && !libraryOpen" @click="showLibrary('files')">Ver notas</AppButton></div>
                <p class="small">Edição em Markdown, com dados armazenados na sua infraestrutura.</p>
            </div>
            <footer class="status-bar">
                <span role="status" aria-live="polite" :class="status.tone">{{ status.label }}</span>
                <span v-if="graphOpen">{{ currentVault?.name }} · Mapa mental</span><span v-else-if="currentNote?.password_locked">Nota protegida</span><span v-else-if="currentNote?.original_sha256">Arquivo original · Somente leitura</span><span class="document-stats" v-else-if="currentNote">{{ wordCount }} palavras · {{ draftBody.length }} caracteres · Versão {{ currentNote.version }}<span v-if="!canEdit"> · Somente leitura</span></span><span v-else>{{ currentVault?.name ?? 'Nenhum cofre selecionado' }}</span>
            </footer>
        </main>
        <main v-if="isHome" id="editor-pane" class="space-shell" :aria-busy="busy" tabindex="-1" @dragenter="dragImportEnter" @dragover="dragImportOver" @dragleave="dragImportLeave" @drop="dropImport">
            <header class="space-header">
                <button class="space-mobile-nav icon-button" type="button" aria-label="Navegação do espaço" aria-controls="space-sidebar" :aria-expanded="spaceNavigationOpen" @click="spaceNavigationOpen=!spaceNavigationOpen"><AppIcon name="panel" /></button>
                <a class="space-brand" href="/" @click.prevent="changeSpaceSection('personal')"><img :src="'/brand/cianita.svg'" alt="" width="30" height="30"><span>Cianita</span></a>
                <label class="space-search"><AppIcon name="search"/><input v-model="spaceSearch" type="search" placeholder="Pesquisar no espaço" aria-label="Pesquisar cofres" autocomplete="off" :disabled="spaceSection==='trash'||spaceSection==='storage'"/><button v-if="spaceSearch" class="icon-button" type="button" aria-label="Limpar pesquisa" @click="spaceSearch='' "><AppIcon name="close"/></button></label>
            </header>
            <aside id="space-sidebar" :class="['space-sidebar',{'space-sidebar--open':spaceNavigationOpen}]" aria-label="Navegação do espaço">
                <div class="space-sidebar-nav">
                    <details class="space-create"><summary><AppIcon name="plus"/> Novo</summary><div class="space-create-options"><button :disabled="busy||loginRequired" @click="createVault(); closeCreateMenu($event)"><AppIcon name="folderPlus"/> Criar pasta</button><button :disabled="!canStartImport" @click="chooseFolderImport(); closeCreateMenu($event)"><AppIcon name="folder"/> Importar pasta</button><button :disabled="!canStartImport" @click="zipUpload?.click(); closeCreateMenu($event)"><AppIcon name="upload"/> Importar ZIP</button></div></details>
                    <input ref="folderUpload" type="file" webkitdirectory multiple hidden @change="importVault($event,'folder')"><input ref="zipUpload" type="file" multiple accept=".zip,application/zip" hidden @change="importVault($event,'zip')">
                    <nav class="space-nav" aria-label="Seções do espaço"><button v-for="section in homeSections" :key="section.id" type="button" :class="{active:!transfersOpen && spaceSection===section.id}" :aria-current="!transfersOpen && spaceSection===section.id?'page':undefined" :disabled="busy" @click="changeSpaceSection(section.id)"><AppIcon :name="section.icon"/><span>{{ section.label }}</span></button><button type="button" @click="openManagement('/groups','groups','Grupos e convites')"><AppIcon name="users"/><span>Grupos e convites</span></button>
                    <button type="button" :class="{active:transfersOpen}" :aria-current="transfersOpen?'page':undefined" @click="openTransfers"><AppIcon name="transfers"/><span>Importação e exportação</span></button></nav>
                </div>
                <SpaceProfileMenu :name="accountName" :initials="accountInitials" :avatar-url="hasAvatar ? avatarUrl : null"
                    :csrf-token="formToken" :settings-disabled="managementBusy || busy || loginRequired"
                    :logout-disabled="busy || importActive" :import-active="importActive"
                    @avatar-error="hasAvatar=false" @settings="openSettings()" @help="openHelp()" @logout="submitLogout"/>
            </aside>
            <section class="space-main" :aria-label="sectionTitle" @click.self="selectedVaultId=null">
                <div class="space-heading"><h1>{{ sectionTitle }}</h1><div v-if="!transfersOpen" class="space-view-tools"><AppButton class="icon-button" aria-label="Atualizar" title="Atualizar" :disabled="busy" @click="spaceSection==='trash'?loadTrash():spaceSection==='storage'?loadUsage():loadVaults()"><AppIcon name="refresh"/></AppButton><div v-if="spaceSection!=='trash'&&spaceSection!=='storage'" class="space-toggle" role="group" aria-label="Visualização"><button type="button" :aria-pressed="spacePreferences.layout==='list'" aria-label="Lista" title="Lista" @click="setSpaceLayout('list')"><AppIcon name="list"/></button><button type="button" :aria-pressed="spacePreferences.layout==='grid'" aria-label="Grade" title="Grade" @click="setSpaceLayout('grid')"><AppIcon name="grid"/></button></div></div></div>
                <div v-if="criticalHomeError && homeNotice" class="home-notice" role="alert">{{ homeNotice }}</div>
                <div v-if="importAlert || (homeNotice && !criticalHomeError)" class="space-toast" :class="{'space-toast--error':importAlert?importAlertError:!!error}" @keydown.esc.stop="importAlert?dismissImportAlert():dismissHomeNotice()">
                    <span :role="(importAlert?importAlertError:!!error)?'alert':'status'">{{ importAlert || homeNotice }}</span>
                    <AppButton v-if="!importAlert && undoAvailable" :disabled="busy" @click="undoVaultDelete">Desfazer</AppButton>
                    <AppButton class="icon-button" aria-label="Fechar aviso" title="Fechar aviso" @click="importAlert?dismissImportAlert():dismissHomeNotice()"><AppIcon name="close"/></AppButton>
                </div>
                <p v-if="suspendedDraft" class="helper">Rascunho oculto em memória, sem recuperação disponível.</p><AppButton v-if="loginRequired" :disabled="busy" @click="loginAgain">Entrar novamente</AppButton>
                <TransferList v-if="transfersOpen && !loginRequired" :rows="transferRows" @cancel="cancelTransfer" @menu="transferMenu" @copy="copyTransferName"/>
                <template v-else-if="spaceSection==='trash'">
                    <div class="space-retention trash-retention"><AppIcon name="info"/><span>Os itens podem ser restaurados durante 30 dias. {{ canEmptyTrash ? 'Após esse prazo, serão excluídos definitivamente pela manutenção.' : 'A exclusão definitiva está bloqueada até validar backup e restauração. Após 30 dias, os itens não aparecem nesta lista; a recuperação supervisionada ainda não está disponível.' }}</span><AppButton variant="subtle" :disabled="busy||!canEmptyTrash" :title="canEmptyTrash?'Excluir definitivamente itens dos seus cofres':'Limpeza definitiva bloqueada no servidor'" @click="emptyTrash">Esvaziar lixeira</AppButton></div>
                    <div v-if="!trash.length" class="space-empty"><AppIcon name="trash"/><h2>{{ busy?'Carregando…':trashLoaded?'Nenhum item na lixeira':'Não foi possível consultar a lixeira' }}</h2></div>
                    <div v-else class="space-data-scroll"><table class="space-data-table trash-table"><thead><tr><th>Nome</th><th>Proprietário</th><th>Enviado à lixeira</th><th>Tamanho</th><th>Local original</th><th>Ações</th></tr></thead><tbody>
                        <tr v-for="item in trash" :key="trashKey(item)" :class="{'trash-selected':trashSelection===trashKey(item)}" tabindex="0" @click="trashSelection=trashKey(item)" @contextmenu.prevent="trashMenu($event,item)" @keydown.shift.f10.prevent="trashMenu($event,item)" @keydown.enter.self.prevent="trashMenu($event,item)">
                            <td><AppIcon :name="item.kind==='file'?'note':'folder'"/> {{ item.title }}</td><td>{{ item.owned?'Eu':'Outra conta' }}</td><td>{{ formatDate(item.deleted_at) }}</td><td>{{ item.original_size!=null?formatBytes(item.original_size):'—' }}</td><td>{{ item.original_location }}</td><td><AppButton class="icon-button" aria-label="Mais ações do item" title="Mais ações" :disabled="busy" @click.stop="trashMenu($event,item)"><AppIcon name="dots"/></AppButton></td>
                        </tr>
                    </tbody></table></div>
                    <AppButton v-if="trashCursor" :disabled="busy" @click="loadTrash(true)">Carregar mais itens</AppButton>
                </template>
                <template v-else-if="spaceSection==='storage'">
                    <div v-if="usage" class="storage-summary"><p>Armazenamento Markdown medido</p><h2>{{ usage.measurement_complete ? '' : '≥ ' }}{{ formatBytes(usage.markdown_bytes) }} <small>· sem cota configurada</small></h2><p class="helper">{{ usage.vaults }} cofres próprios · {{ usage.notes }} notas · {{ usage.revisions }} revisões confirmadas</p><p v-if="!usage.measurement_complete" class="space-retention">Medição parcial: {{ usage.measured_objects }}/{{ usage.total_objects }} objetos disponíveis.</p><p class="helper">Inclui histórico e notas arquivadas. Não mede a ocupação física do volume.</p></div>
                    <p v-else class="helper">{{ busy?'Consultando…':usageLoaded?'Sem dados disponíveis.':'Não foi possível consultar.' }}</p>
                    <p v-if="usage" class="helper">Originais registrados: {{ formatBytes(usage.original_bytes ?? 0) }} (metadados, não medição física).</p><div v-if="usage" class="space-data-scroll"><table class="space-data-table storage-table"><thead><tr><th>Nome do cofre</th><th>Objetos medidos</th><th>Armazenamento usado <AppIcon name="down"/></th><th>Estado</th></tr></thead><tbody><tr v-for="row in usageRows" :key="row.id"><td><AppIcon name="folder"/> <button class="storage-vault-link" @click="selectVault(row.id)">{{ row.name }}</button></td><td>{{ row.measured_objects }}/{{ row.total_objects }}</td><td>{{ row.measurement_complete?'':'≥ ' }}{{ formatBytes(row.markdown_bytes) }}</td><td>{{ row.measurement_complete?'Completa':'Parcial' }}</td></tr></tbody></table><p v-if="!usageRows.length" class="helper">Nenhum cofre próprio listado.</p><p v-if="usage.breakdown_partial" class="helper">Lista limitada a 100 cofres; o total da conta possui limite próprio de medição.</p></div>
                    <p class="space-storage-note">Não inclui banco, Redis, anexos, temporários, órfãos ou objetos abortados. Cotas por usuário ainda não são aplicadas.</p>
                    <AppButton v-if="instanceAdmin" @click="openSettings('Contas')">Gerenciar contas</AppButton>
                </template>
                <template v-else>
                    <div v-if="selectedVault" class="space-selection" aria-label="Ações do item selecionado"><AppButton class="icon-button" aria-label="Limpar seleção" @click="selectedVaultId=null"><AppIcon name="close"/></AppButton><span>1 item selecionado</span><AppButton class="icon-button" aria-label="Abrir cofre" title="Abrir cofre" :disabled="busy" @click="selectVault(selectedVault.id)"><AppIcon name="folder"/></AppButton><a v-if="selectedVault.can_share||selectedVault.access_origin==='owned'" class="icon-button" :href="'/vaults/'+selectedVault.id+'/sharing'" @click.prevent="openManagement('/vaults/'+selectedVault.id+'/sharing',String(selectedVault.id),'Compartilhar '+ selectedVault.name)" aria-label="Compartilhar" title="Compartilhar"><AppIcon name="share"/></a><a v-if="selectedVault.can_export||selectedVault.access_origin==='owned'" class="icon-button" :href="'/vaults/'+selectedVault.id+'/export-markdown'" download @click.prevent.stop="downloadVault(selectedVault)" aria-label="Baixar" title="Baixar"><AppIcon name="download"/></a><AppButton v-if="selectedVault.access_origin==='owned'" class="icon-button" aria-label="Renomear" title="Renomear" :disabled="busy" @click="renameSpaceVault(selectedVault)"><AppIcon name="edit"/></AppButton><AppButton class="icon-button" :aria-label="spacePreferences.starred.includes(selectedVault.id)?'Remover estrela':'Adicionar estrela'" title="Favorito" :aria-pressed="spacePreferences.starred.includes(selectedVault.id)" @click="starVault(selectedVault.id)"><AppIcon name="star"/></AppButton><AppButton v-if="selectedVault.access_origin==='owned'" class="icon-button" aria-label="Excluir" title="Excluir" :disabled="busy" @click="deleteSpaceVault(selectedVault)"><AppIcon name="trash"/></AppButton><AppButton class="icon-button" aria-label="Mais opções" title="Mais opções" @click.stop="vaultMenu($event,selectedVault.id)"><AppIcon name="dots"/></AppButton></div>
                    <div v-else class="space-filters"><SpaceOrder v-model="spaceOrder" label="Ordenar cofres"><option value="name">Nome</option><option value="recent">Última abertura</option></SpaceOrder><span v-if="spaceSection==='recent'||spaceSection==='starred'" class="helper">Preferências deste navegador</span></div>
                    <div v-if="!spaceVaults.length" class="space-empty"><AppIcon :name="spaceSection==='starred'?'star':spaceSection==='recent'?'history':'folder'"/><h2>{{ busy?'Carregando…':spaceSearch?'Nenhum resultado':spaceSection==='shared'?'Nenhum cofre compartilhado':spaceSection==='starred'?'Nenhum cofre com estrela':spaceSection==='recent'?'Nenhum cofre aberto recentemente':'Seu espaço está vazio' }}</h2><p v-if="spaceSection==='personal'&&!spaceSearch&&!busy">Crie um cofre ou importe uma pasta ou ZIP Markdown.</p><AppButton v-if="spaceSection==='personal'&&!spaceSearch&&!busy&&!loginRequired" variant="primary" @click="createVault">Criar cofre</AppButton></div>
                    <div v-else :class="['space-items','space-items--'+spacePreferences.layout]" :aria-label="'Cofres — '+sectionTitle">
                        <div v-if="spacePreferences.layout==='list'" class="space-table-header"><span>Nome</span><span>Proprietário</span><span>Criado em</span><span>Acesso</span><span>Ações</span></div>
                        <article v-for="vault in spaceVaults" :key="vault.id" :class="['space-item',{'space-item--selected':selectedVaultId===vault.id}]" @contextmenu.prevent="vaultMenu($event,vault.id)" @click="selectSpaceVault(vault.id)" @dblclick="selectVault(vault.id)">
                            <button type="button" class="space-item-name" :aria-label="'Selecionar '+vault.name" :aria-pressed="selectedVaultId===vault.id" :disabled="busy" @click.stop="selectSpaceVault(vault.id)" @dblclick.stop="selectVault(vault.id)" @keydown.enter.prevent="selectVault(vault.id)"><AppIcon name="folder"/><span>{{ vault.name }}</span><AppIcon v-if="spacePreferences.starred.includes(vault.id)" name="star" class="space-star"/></button>
                            <span class="space-owner">{{ vault.access_origin==='owned'?'Eu':'Outra conta' }}</span><span class="space-date">{{ formatDate(vault.created_at) }}</span><span class="space-role">{{ vault.access_origin==='owned'?'Proprietário':vault.access_origin==='subtree'?'Pasta compartilhada':vault.access_role==='editor'?'Editor':'Leitor' }}</span>
                            <div class="space-item-actions" @click.stop @dblclick.stop><AppButton class="icon-button space-quick" aria-label="Abrir" title="Abrir" :disabled="busy" @click="selectVault(vault.id)"><AppIcon name="external"/></AppButton><a v-if="vault.can_share||vault.access_origin==='owned'" class="icon-button space-quick" :href="'/vaults/'+vault.id+'/sharing'" @click.prevent="openManagement('/vaults/'+vault.id+'/sharing',String(vault.id),'Compartilhar '+ vault.name)" title="Compartilhar" aria-label="Compartilhar"><AppIcon name="share"/></a><a v-if="vault.can_export||vault.access_origin==='owned'" class="icon-button space-quick" :href="'/vaults/'+vault.id+'/export-markdown'" download @click.prevent.stop="downloadVault(vault)" title="Baixar" aria-label="Baixar"><AppIcon name="download"/></a><AppButton v-if="vault.access_origin==='owned'" class="icon-button space-quick" title="Renomear" aria-label="Renomear" :disabled="busy" @click="renameSpaceVault(vault)"><AppIcon name="edit"/></AppButton><AppButton class="icon-button space-quick" :aria-label="spacePreferences.starred.includes(vault.id)?'Remover estrela':'Adicionar estrela'" :aria-pressed="spacePreferences.starred.includes(vault.id)" title="Favorito" @click="starVault(vault.id)"><AppIcon name="star"/></AppButton><AppButton v-if="vault.access_origin==='owned'" class="icon-button space-quick" title="Excluir" aria-label="Excluir" :disabled="busy" @click="deleteSpaceVault(vault)"><AppIcon name="trash"/></AppButton><AppButton class="icon-button" :aria-label="'Mais opções de '+vault.name" title="Mais opções" @click.stop="vaultMenu($event,vault.id)"><AppIcon name="dots"/></AppButton></div>
                        </article>
                    </div>
                </template>
            </section>
            <div v-if="importDrag" class="import-drop-target" aria-hidden="true"><div><AppIcon name="upload"/><strong>Solte pastas ou ZIPs para importar</strong><span>Meu espaço · novos cofres privados</span></div></div>

        </main>
        <div v-if="menu" ref="contextMenu" class="context-menu" :style="{left:menu.x+'px',top:menu.y+'px'}" aria-label="Ações contextuais" @keydown="menuKey" @contextmenu.prevent>
            <template v-if="menu.kind === 'edit' || menu.kind === 'rendered'">
                <button :disabled="!formatAvailable" @click="applyFormat('link')"><AppIcon name="link" /> Adicionar link</button><button :disabled="!formatAvailable" @click="applyFormat('external')"><AppIcon name="external" /> Adicionar link externo</button><hr>
                <button :disabled="menuText.trim().length < 2 || menuText.trim().length > 120" @click="searchMenuSelection"><AppIcon name="search"/> Buscar por “{{ menuText.trim().slice(0,22) }}{{ menuText.trim().length > 22 ? '…' : '' }}”</button><button :disabled="!canExtractSelection" @click="extractMenuSelection"><AppIcon name="graph"/> Extrair seleção atual…</button><hr>
                <div v-for="group in menuGroups" :key="group.id" class="context-group">
                    <button :disabled="!formatAvailable" :aria-expanded="submenu === group.id" @click="submenu = group.id" @mouseenter="formatAvailable && (submenu = group.id)"><AppIcon :name="group.icon" /> {{ group.label }} <AppIcon name="chevron" class="context-chevron" /></button>
                    <div v-if="submenu === group.id" class="context-submenu" :class="{'context-submenu--left': menu.x > viewportWidth - 440, 'context-submenu--up': menu.y > viewportHeight - 450}"><button v-for="item in group.items" :key="item.action" @click="applyFormat(item.action)"><AppIcon :name="formatIcon(item.action)"/>{{ item.label }}</button></div>
                </div><hr>
                <button @click="clipboardAction('cut')" :disabled="!clipboardAvailable || selection.start === selection.end"><AppIcon name="cut" /> Cortar</button><button @click="clipboardAction('copy')" :disabled="!menuText"><AppIcon name="copy" /> Copiar</button><button :disabled="!clipboardAvailable" @click="clipboardAction('paste')"><AppIcon name="clipboard" /> Colar</button><button :disabled="!clipboardAvailable" @click="clipboardAction('paste')"><AppIcon name="clipboard" /> Colar como texto simples</button><button @click="clipboardAction('all')"><AppIcon name="select" /> Selecionar tudo</button>
            </template>
            <template v-else-if="menu.kind === 'read'"><button :disabled="!menuText" @click="clipboardAction('copy')"><AppIcon name="copy" /> Copiar</button><button @click="clipboardAction('all')"><AppIcon name="select"/> Selecionar tudo</button></template>
            <template v-else-if="menu.kind==='tabs'"><button type="button" :disabled="busy || !tabs.length" @click="closeAllNoteTabs"><AppIcon name="close"/> Fechar todas as abas</button></template>
            <template v-else-if="menu.kind==='transfer' && menuTransfer">
                <button @click="copyTransferName(menuTransfer)"><AppIcon name="copy"/> Copiar nome</button>
                <button v-if="cancellable(menuTransfer)" @click="cancelTransfer(menuTransfer)"><AppIcon name="close"/> Cancelar</button>
            </template>
            <template v-else-if="menu.kind==='trash'"><button v-if="selectedTrash?.can_restore" @click="selectedTrash && restoreTrash(selectedTrash)"><AppIcon name="history"/> Restaurar</button><button v-else disabled>Restauração não autorizada</button></template>
            <template v-else-if="menu.kind==='vault' && menuVault"><button @click="selectVault(menuVault.id)"><AppIcon name="folder"/> Abrir cofre</button><hr><a v-if="menuVault.can_share||menuVault.access_origin==='owned'" :href="'/vaults/'+menuVault.id+'/sharing'" @click.prevent="openManagement('/vaults/'+menuVault.id+'/sharing',String(menuVault.id),'Compartilhar '+ menuVault.name)"><AppIcon name="share"/> Compartilhar</a><a v-if="menuVault.can_export||menuVault.access_origin==='owned'" :href="'/vaults/'+menuVault.id+'/export-markdown'" download @click.prevent.stop="downloadVault(menuVault)"><AppIcon name="download"/> Baixar ZIP do cofre</a><button v-if="menuVault.access_origin==='owned'" @click="renameSpaceVault(menuVault)"><AppIcon name="edit"/> Renomear</button><button @click="starVault(menuVault.id)"><AppIcon name="star"/> {{ spacePreferences.starred.includes(menuVault.id)?'Remover estrela':'Adicionar estrela' }}</button><hr><a :href="'/vaults/'+menuVault.id+'/folders'"><AppIcon name="folder"/> Organizar pastas</a><button v-if="menuVault.access_origin==='owned'" class="menu-danger" @click="deleteSpaceVault(menuVault)"><AppIcon name="trash"/> Excluir</button><a v-if="menuVault.access_origin==='owned'" :href="'/vaults/'+menuVault.id+'/transfer'"><AppIcon name="users"/> Transferir titularidade</a></template>
            <template v-else-if="menu.kind === 'folder'"><button v-if="createFolders.some(f=>f.id === menu?.folderId)" @click="newInFolder(menu.folderId ?? 0)"><AppIcon name="edit" /> Nova nota nesta pasta</button><a v-if="currentVault?.access_origin === 'owned' || folders.some(f=>f.id===menu?.folderId && f.can_share)" :href="'/vaults/' + currentVaultId + '/sharing?folder_id=' + menu.folderId" @click.prevent="openManagement('/vaults/'+currentVaultId+'/sharing?folder_id='+menu.folderId,String(currentVaultId),'Compartilhar pasta')"><AppIcon name="share" /> Compartilhar pasta</a><a :href="'/vaults/' + currentVaultId + '/folders'" @click="event=>{if(busy||!canDiscard())event.preventDefault();closeContextMenu()}"><AppIcon name="folder" /> Gerenciar pastas</a><button v-if="currentVault?.access_origin==='owned'" @click="openMove('folder',menu.folderId ?? 0)"><AppIcon name="folder"/> Mover para…</button><button v-if="currentVault?.access_origin==='owned'" class="menu-danger" @click="deleteTreeFolder(menu.folderId ?? 0)"><AppIcon name="trash"/> Excluir</button></template>
            <template v-else-if="menu.kind==='note-actions'"><button @click="closeContextMenu(); loadReferences()"><AppIcon name="link"/> Links e referências</button><button @click="closeContextMenu(); showPreview('read')"><AppIcon name="read"/> Visualização de leitura</button><button @click="closeContextMenu(); switchSource()"><AppIcon name="source"/> Modo de origem</button><button @click="closeContextMenu(); showPreview('split')"><AppIcon name="split"/> Dividir leitura e origem</button><hr><button v-if="canEdit" @click="focusNoteTitle(menu.noteId ?? '')"><AppIcon name="edit"/> Renomear</button><a :href="'/vaults/'+currentVaultId+'/folders'" @click="event=>{if(busy||!canDiscard())event.preventDefault();closeContextMenu()}"><AppIcon name="folder"/> Organização de arquivos</a><button v-if="currentVault?.access_origin==='owned'" @click="openMove('file',menu.noteId ?? '')"><AppIcon name="folder"/> Mover para…</button><a :href="'/vaults/'+currentVaultId+'/notes/'+menu.noteId+'/download'" download @click="closeContextMenu()"><AppIcon name="download"/> Baixar arquivo</a><hr><button @click="copyLogicalPath(menu.noteId ?? '')"><AppIcon name="copy"/> Copiar caminho lógico</button><button v-if="currentVault?.access_origin==='owned' && !notes.some(n=>n.id===menu?.noteId && n.original_sha256)" @click="treeHistory(menu.noteId ?? '')"><AppIcon name="history"/> Abrir histórico de versão</button><button @click="openSettings('Aparência')"><AppIcon name="panel"/> Aparência</button><hr><button v-if="canEdit" class="menu-danger" @click="archiveTreeNote(menu.noteId ?? '')"><AppIcon name="trash"/> Excluir nota</button></template>
            <template v-else><button @click="openTreeNote(menu.noteId ?? '')"><AppIcon name="note"/> Abrir em uma aba</button><hr><a :href="'/vaults/'+currentVaultId+'/notes/'+menu.noteId+'/download'" download @click="closeContextMenu()"><AppIcon name="download"/> Baixar arquivo</a><a :href="'/vaults/'+currentVaultId+'/folders'" @click="event=>{if(busy||!canDiscard())event.preventDefault();closeContextMenu()}"><AppIcon name="folder"/> Organização de arquivos</a><button v-if="currentVault?.access_origin==='owned'" @click="openMove('file',menu.noteId ?? '')"><AppIcon name="folder"/> Mover para…</button><button @click="copyLogicalPath(menu.noteId ?? '')"><AppIcon name="copy"/> Copiar caminho lógico</button><button v-if="currentVault?.access_origin==='owned' && !notes.some(n=>n.id===menu?.noteId && n.original_sha256)" @click="treeHistory(menu.noteId ?? '')"><AppIcon name="history"/> Abrir histórico de versão</button><hr><button v-if="notes.some(n=>n.id===menu?.noteId && n.can_edit)" @click="focusNoteTitle(menu.noteId ?? '')"><AppIcon name="edit"/> Renomear</button><button v-if="notes.some(n=>n.id===menu?.noteId && (n.can_archive ?? n.can_edit))" class="menu-danger" @click="archiveTreeNote(menu.noteId ?? '')"><AppIcon name="trash"/> Excluir</button></template>
        </div>
        <dialog ref="protectionDialog" class="management-dialog note-protection-dialog" aria-labelledby="protection-title" @close="clearProtectionDialog">
            <form @submit.prevent="submitPasswordProtection">
                <header><h2 id="protection-title">{{ protectionTarget?.enabled ? 'Proteger por senha' : 'Desbloquear nota' }}</h2><AppButton type="button" class="icon-button" aria-label="Fechar" @click="protectionDialog?.close()"><AppIcon name="close"/></AppButton></header>
                <div class="management-body">
                    <p>{{ protectionTarget?.enabled ? 'O conteúdo ficará bloqueado para todos até que o proprietário remova a proteção.' : 'A proteção será removida para todos que já têm permissão de acesso.' }}</p>
                    <label for="note-protection-password">Senha da conta</label>
                    <input id="note-protection-password" ref="protectionPassword" type="password" autocomplete="current-password" required maxlength="1024" autofocus>
                </div>
                <footer><AppButton type="button" @click="protectionDialog?.close()">Cancelar</AppButton><AppButton type="submit" variant="primary">Confirmar</AppButton></footer>
            </form>
        </dialog>
        <dialog ref="managementDialog" :class="['management-dialog', {'groups-dialog':managementTitle==='Grupos e convites'}]" aria-labelledby="management-title" @close="closeManagement" @cancel="event=>{if(managementBusy)event.preventDefault()}"><header><h2 id="management-title">{{ managementTitle }}</h2><AppButton class="icon-button" aria-label="Fechar gerenciamento" :disabled="managementBusy" @click="managementDialog?.close()"><AppIcon name="close"/></AppButton></header><div v-if="managementBusy" class="management-loading" role="status">Carregando…</div><p v-if="managementError" class="error" role="alert">{{ managementError }}</p><div ref="managementBody" class="management-body account-admin" tabindex="-1" :inert="managementBusy" @click="managementClick" @submit="managementSubmit"></div><footer><AppButton variant="primary" :disabled="managementBusy" @click="managementDialog?.close()">Concluído</AppButton></footer></dialog>
        <dialog ref="settingsDialog" :class="['preferences-dialog', {'preferences-fullscreen':isHome}]" aria-labelledby="preferences-title" @close="closeSettings" @cancel="event=>{if(managementBusy)event.preventDefault()}"><header><h2 id="preferences-title"><button v-if="isHome" class="icon-button" aria-label="Voltar ao meu espaço" :disabled="managementBusy" @click="settingsDialog?.close()"><AppIcon name="back"/></button> Configurações</h2><AppButton class="icon-button" aria-label="Fechar configurações" :disabled="managementBusy" @click="settingsDialog?.close()"><AppIcon name="close"/></AppButton></header><div class="preferences-layout"><nav aria-label="Categorias de configurações"><label class="settings-search"><AppIcon name="search"/><input v-model="settingsSearch" type="search" placeholder="Localizar configurações" aria-label="Localizar configurações"/></label><button v-for="page in visibleSettingsPages" :key="page.name" :class="{active:settingsPage===page.name}" :aria-current="settingsPage===page.name?'page':undefined" :disabled="managementBusy" @click="chooseSettingsPage(page.name)"><AppIcon :name="page.icon"/>{{ page.name }}</button></nav><section class="preferences-content"><h3>{{ settingsPage }}</h3>
            <template v-if="settingsPage==='Conta'">
                <div class="preference-about"><span class="space-avatar">{{ accountInitials }}<img v-if="hasAvatar" :src="avatarUrl" alt="" @error="hasAvatar=false" /></span><strong>{{ accountName }}</strong></div><section class="profile-photo-controls" aria-label="Foto de perfil"><label for="profile-photo">Foto de perfil</label><input id="profile-photo" type="file" accept="image/png,image/jpeg,image/webp" :disabled="avatarBusy" @change="uploadAvatar"/><AppButton v-if="hasAvatar" :disabled="avatarBusy" @click="removeAvatar">Remover foto</AppButton><span v-if="avatarBusy" role="status">Processando…</span><span v-else-if="avatarMessage" role="status">{{ avatarMessage }}</span></section>
                <p class="helper">{{meta('username') ? '@'+meta('username')+' · ' : ''}}{{meta('email')}} · {{instanceAdmin?'Administrador':'Comum'}}</p>
                <div class="preference-row"><div><strong>Senha</strong><p>Ao trocar a senha, você encerra as outras sessões.</p></div>
                    <AppButton @click="security?.open('password')">Alterar senha</AppButton></div>
                <p v-if="securityMessage" role="status">{{securityMessage}}</p>
                <div class="preference-row"><div><strong>Códigos de recuperação</strong><p>{{security?.remaining ?? '…'}} de 6 disponíveis. Um novo conjunto substitui os códigos anteriores.</p></div>
                    <AppButton @click="security?.open('codes')">Gerar novos códigos</AppButton></div>
                <form action="/logout" method="post" @submit="submitLogout"><input type="hidden" name="_token" :value="formToken"><AppButton type="submit" :disabled="busy||importActive" :title="importActive?'Aguarde a fila de importação':undefined"><AppIcon name="logout"/> Sair da conta</AppButton></form>
            </template>
            <template v-else-if="settingsPage==='Aparência'">
                <fieldset class="theme-choices">
                    <legend>Tema de cores</legend>
                    <label v-for="option in [{key:'system',text:'Sistema'},{key:'light',text:'Claro'},{key:'dark',text:'Escuro'}]" :key="option.key">
                        <span aria-hidden="true" :class="['theme-sample',option.key]"></span>
                        <input type="radio" name="appearance-theme" :checked="preference===option.key" @change="setPreference(option.key)"/> {{option.text}}
                    </label>
                </fieldset>
                <p class="helper">Sistema acompanha automaticamente as mudanças do dispositivo. A escolha fica salva para esta conta neste navegador.</p>
                <p v-if="!persistenceAvailable" role="status">Armazenamento indisponível. A escolha só vale nesta página.</p>
            </template>
            <MailSettings v-else-if="settingsActive && instanceAdmin && settingsPage==='E-mail'"/>
            <AdminDirectory v-else-if="settingsActive && instanceAdmin" :key="settingsPage" :page="settingsPage" @refresh="security?.check()"/>
        </section></div></dialog>
        <dialog ref="helpDialog" class="help-dialog help-center" aria-labelledby="help-title" @close="helpActive=false">
            <HelpPanel v-if="helpActive" :revision="revisionLabel" @close="helpDialog?.close()"/>
        </dialog>
        <dialog ref="historyDialog" class="history-dialog" aria-labelledby="history-heading" @close="clearHistory">
            <header><div><h2 id="history-heading">Histórico de versões</h2><p>Versão atual: {{ historyVersion }} · revisões de conteúdo confirmadas</p></div><AppButton aria-label="Fechar histórico" @click="historyDialog?.close()"><AppIcon name="close" /></AppButton></header>
            <div class="history-layout"><div class="history-list"><p v-if="!history.length" class="helper">Nenhuma revisão de conteúdo disponível.</p><button v-for="entry in history" :key="entry.id" type="button" :class="{'active':historySelection?.id === entry.id}" :disabled="busy" @click="viewHistory(entry.id)"><strong>Versão {{ entry.version }}</strong><span>{{ entry.title }}</span><small>{{ entry.operation === 'create' ? 'Criação' : entry.operation === 'update' ? 'Edição' : 'Revisão' }} · Base v{{ entry.base_version }}</small><small>{{ entry.actor_id == null ? 'Autor não registrado' : entry.actor_id === Number(accountId) ? 'Você' : 'Conta #' + entry.actor_id }}</small><small>Registro: {{ new Date(entry.updated_at).toLocaleString('pt-BR') }}</small></button><AppButton v-if="historyMore" :disabled="busy" @click="loadHistory(true)">Carregar anteriores</AppButton></div><section class="history-preview"><template v-if="historySelection"><h3>{{ historySelection.title }} · v{{ historySelection.version }}</h3><pre>{{ historySelection.body }}</pre><AppButton variant="primary" :disabled="busy || !canEdit || conflict" @click="useHistoryDraft">Usar como rascunho</AppButton><p class="helper">Salvar cria uma nova versão. Nenhuma versão anterior será apagada.</p><details v-if="currentNote && historySelection.version !== currentNote.version"><summary>Comparar com a versão atual salva</summary><h3>Versão atual · v{{ currentNote.version }}</h3><pre>{{ currentNote.body }}</pre></details></template><p v-else class="helper">Selecione uma versão para consultar o Markdown preservado.</p></section></div>
        </dialog>
        <dialog ref="deleteDialog" class="creation-dialog" aria-labelledby="delete-heading" @close="closeDeleteDialog">
            <header class="creation-dialog-header"><h2 id="delete-heading">Excluir cofre?</h2><AppButton class="icon-button" aria-label="Fechar" @click="deleteDialog?.close('cancel')"><AppIcon name="close"/></AppButton></header>
            <p><strong>{{ deleteDialogName }}</strong> e seu conteúdo serão enviados à lixeira. Você poderá restaurá-los durante 30 dias.</p>
            <div class="actions"><AppButton autofocus @click="deleteDialog?.close('cancel')">Cancelar</AppButton><AppButton variant="primary" @click="deleteDialog?.close('delete')">Excluir</AppButton></div>
        </dialog>
        <dialog ref="moveDialog" class="creation-dialog" aria-labelledby="move-heading" @close="moveTarget=null;moveChoices=[]" @cancel="event=>{if(busy)event.preventDefault()}">
            <header class="creation-dialog-header"><h2 id="move-heading">Mover para</h2><AppButton class="icon-button" aria-label="Fechar" :disabled="busy" @click="moveDialog?.close()"><AppIcon name="close"/></AppButton></header><p>{{ moveTarget?.title }}</p>
            <form class="login-form" @submit.prevent="confirmMove">
                <label for="move-destination">Pasta de destino neste cofre</label>
                <select id="move-destination" v-model="moveDestination" :disabled="busy"><option :value="null">Raiz do cofre</option><option v-for="folder in moveChoices" :key="folder.id" :value="folder.id">{{ folder.path }}</option></select>
                <div class="actions"><AppButton :disabled="busy" @click="moveDialog?.close()">Cancelar</AppButton><AppButton type="submit" variant="primary" :disabled="busy||!moveTarget||moveTarget.parent===moveDestination">Mover</AppButton></div>
            </form>
        </dialog>
        <dialog ref="nameDialog" class="creation-dialog" aria-labelledby="creation-heading" @close="closeCreationName">
            <header class="creation-dialog-header"><h2 id="creation-heading">{{ creationKind === 'rename' ? 'Renomear cofre' : creationKind === 'vault' ? 'Criar cofre' : 'Nova nota' }}</h2><AppButton class="icon-button" aria-label="Fechar" @click="nameDialog?.close('cancel')"><AppIcon name="close"/></AppButton></header>
            <p>{{ creationKind === 'rename' ? 'Altere o nome sem mover o conteúdo.' : creationKind === 'vault' ? 'Crie um cofre privado.' : creationKind === 'extract' ? 'A seleção será gravada em uma nova nota na mesma pasta. O original só será substituído por um link após a criação confirmada.' : 'Escolha o título e a pasta da nova nota.' }}</p>
            <form class="login-form" @submit.prevent="submitCreationName">
                <label for="creation-name">{{ ['note','extract'].includes(creationKind) ? 'Título da nota' : 'Nome do cofre' }}</label>
                <input id="creation-name" v-model="creationText" required :maxlength="creationLimit" autocomplete="off" autofocus>
                <label v-if="creationKind === 'note'" for="creation-destination">Destino</label>
                <select v-if="creationKind === 'note'" id="creation-destination" v-model="creationDestination"><option v-if="canCreateRoot" :value="null">Raiz</option><option v-for="folder in createFolders" :key="folder.id" :value="folder.id">{{ folder.path }}</option></select>
                <div class="actions">
                    <AppButton @click="nameDialog?.close('cancel')">Cancelar</AppButton>
                    <AppButton type="submit" variant="primary" :disabled="!creationText.trim()">{{ creationKind==='rename'?'Salvar':'Criar' }}</AppButton>
                </div>
            </form>
        </dialog>
    </div>
</template>
