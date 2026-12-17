export type NoteEntry = { id: string; vault_id: number; title: string };

export function accountMatches(expected: string, received: string | null): boolean {
    return /^[1-9][0-9]*$/.test(expected) && expected === received;
}

export function filterNoteTitles(vaultId: number | null, notes: NoteEntry[], query: string): NoteEntry[] {
    if (vaultId === null) return [];
    const key = query.trim().normalize('NFC').toLocaleLowerCase('pt-BR');
    return notes.filter((note) => note.vault_id === vaultId
        && note.title.normalize('NFC').toLocaleLowerCase('pt-BR').includes(key));
}

export function openTabId(ids: string[], id: string): string[] {
    return ids.includes(id) ? ids.slice() : [...ids, id];
}

export function visibleTabs(vaultId: number | null, notes: NoteEntry[], ids: string[]): NoteEntry[] {
    const byId = new Map(filterNoteTitles(vaultId, notes, '').map((note) => [note.id, note]));
    return [...new Set(ids)].flatMap((id) => {
        const note = byId.get(id);
        return note ? [note] : [];
    });
}

export function noteBreadcrumb(vault: { id: number; name: string } | null, note: NoteEntry | null): string[] {
    return vault && note && vault.id === note.vault_id ? [vault.name, 'Notas', note.title] : [];
}

export function formatUpdatedAt(value: string): string {
    const date = new Date(value);
    if (!Number.isFinite(date.getTime())) return 'Data indisponível';
    return new Intl.DateTimeFormat('pt-BR', { dateStyle: 'short', timeStyle: 'short' }).format(date);
}

export function uiError(status: number): string {
    switch (status) {
        case 401: case 419: return 'Sessão indisponível. Entre novamente.';
        case 403: case 404: return 'Acesso indisponível.';
        case 409: return 'Conflito de versão. Seu rascunho foi preservado.';
        case 410: return 'Prazo de restauração encerrado.';
        case 413: return 'Capacidade de importação insuficiente no servidor.';
        case 422: return 'Verifique os campos informados e os limites de tamanho.';
        case 423: return 'Nota bloqueada. Desbloqueie ou atualize a nota.';
        case 429: return 'Muitas tentativas. Tente novamente mais tarde.';
        case 503: return 'Serviço temporariamente indisponível. Tente novamente.';
        default: return 'Não foi possível concluir a operação.';
    }
}

export type WorkspacePanel = 'vault' | 'notes';
export type WorkspacePanels = Record<WorkspacePanel, boolean>;

export function initialPanels(narrow: boolean): WorkspacePanels {
    return { vault: !narrow, notes: !narrow };
}

export function togglePanel(current: WorkspacePanels, panel: WorkspacePanel, narrow: boolean): WorkspacePanels {
    const next = { ...current, [panel]: !current[panel] };
    // Em viewport estreito, abrir um painel recolhe o outro; nunca persiste contexto.
    if (narrow && next[panel]) next[panel === 'vault' ? 'notes' : 'vault'] = false;
    return next;
}

export function workspaceStatus(busy: boolean, error: string, dirty: boolean, suspended: boolean, message: string): { label: string; tone: '' | 'status-error' | 'status-warning' | 'status-success' } {
    if (busy) return { label: 'Carregando…', tone: '' };
    if (error) return { label: error, tone: 'status-error' };
    if (suspended) return { label: 'Rascunho oculto; recuperação indisponível.', tone: 'status-warning' };
    if (dirty) return { label: 'Alterações não salvas', tone: 'status-warning' };
    return { label: message, tone: message === 'Alterações salvas' ? 'status-success' : '' };
}
