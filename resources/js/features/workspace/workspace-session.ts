import { retainExpandedFolders, type LibraryFolder } from './library-tree.ts';
import { visibleTabs, type NoteEntry } from './workspace-ui.ts';

// Preferência de navegação, não rascunho, autorização ou auditoria.
export type WorkspaceMode = 'source' | 'read' | 'split';
export type WorkspacePosition = {
    version: number; mode: WorkspaceMode; continuous: boolean;
    top: number; block: number | null; offset: number;
    editorTop: number; selectionStart: number; selectionEnd: number;
};
export type WorkspaceSession = {
    expanded: number[]; tabs: string[]; active: string | null;
    libraryTop: number; graphTab: boolean; position: WorkspacePosition | null;
};
type StorageAccess = Pick<Storage, 'getItem' | 'setItem' | 'removeItem'>;
const positive = (value: unknown): value is number => typeof value === 'number' && Number.isSafeInteger(value) && value > 0;
const index = (value: unknown): number => typeof value === 'number' && Number.isSafeInteger(value) && value >= 0 ? value : 0;
const scroll = (value: unknown): number => typeof value === 'number' && Number.isFinite(value) && value >= 0 ? value : 0;
const finite = (value: unknown): number => typeof value === 'number' && Number.isFinite(value) ? value : 0;
const noteId = (value: unknown): value is string => typeof value === 'string' && /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i.test(value);
export function sessionKey(account: string, vault: number): string | null {
    return /^[1-9][0-9]*$/.test(account) && positive(vault) ? `cianita.workspace.v1.${account}.${vault}` : null;
}
export function normalizeSession(value: unknown): WorkspaceSession {
    const data = value && typeof value === 'object' ? value as Partial<WorkspaceSession> : {};
    const tabs = Array.isArray(data.tabs) ? [...new Set(data.tabs.filter(noteId))] : [];
    const active = noteId(data.active) && tabs.includes(data.active) ? data.active : null;
    const p = data.position;
    const position = active && p && positive(p.version) && ['source','read','split'].includes(p.mode) ? {
        version: p.version, mode: p.mode, continuous: p.continuous === true,
        top: scroll(p.top), block: typeof p.block === 'number' && Number.isSafeInteger(p.block) && p.block >= 0 ? p.block : null,
        offset: finite(p.offset), editorTop: scroll(p.editorTop), selectionStart: index(p.selectionStart), selectionEnd: index(p.selectionEnd),
    } : null;
    return {expanded: Array.isArray(data.expanded) ? [...new Set(data.expanded.filter(positive))] : [], tabs, active,
        libraryTop: scroll(data.libraryTop), graphTab: data.graphTab === true, position};
}
export function readWorkspaceSession(storage: StorageAccess | null, account: string, vault: number): WorkspaceSession {
    try { const key = sessionKey(account, vault); return normalizeSession(key && storage ? JSON.parse(storage.getItem(key) ?? 'null') : null); }
    catch { return normalizeSession(null); }
}
export function writeWorkspaceSession(storage: StorageAccess | null, account: string, vault: number, value: WorkspaceSession): void {
    try { const key = sessionKey(account, vault); if (key && storage) storage.setItem(key, JSON.stringify(normalizeSession(value))); }
    catch { /* Preferência opcional: não impedir navegação quando a quota ou o acesso ao storage falha. */ }
}
export function forgetWorkspaceSession(storage: StorageAccess | null, account: string, vault: number): void {
    try { const key = sessionKey(account, vault); if (key && storage) storage.removeItem(key); } catch { /* Sem acesso ao storage. */ }
}
export function authorizedSession(value: WorkspaceSession, vault: number, folders: LibraryFolder[], notes: NoteEntry[]): WorkspaceSession {
    const tabs = visibleTabs(vault, notes, value.tabs).map(note => note.id);
    const active = value.active && tabs.includes(value.active) ? value.active : null;
    return {...value, tabs, active, expanded: retainExpandedFolders(folders, value.expanded), position: active ? value.position : null};
}
export function compatiblePosition(position: WorkspacePosition | null, version: number, mode: WorkspaceMode, continuous: boolean): WorkspacePosition | null {
    return position && position.version === version && position.mode === mode && (mode !== 'source' || position.continuous === continuous) ? position : null;
}
