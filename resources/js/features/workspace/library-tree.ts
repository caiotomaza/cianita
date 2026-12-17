import { filterNoteTitles, type NoteEntry } from './workspace-ui.ts';

export type LibraryFolder = { id: number; parent_id: number | null; name: string; path: string; archived: boolean; can_create: boolean; can_share?: boolean };
export type LibraryNote = NoteEntry & { folder_id?: number | null };
export type LibraryRow =
    | { kind: 'folder'; key: string; depth: number; folder: LibraryFolder; expanded: boolean }
    | { kind: 'note'; key: string; depth: number; note: LibraryNote };

// Recebe exclusivamente projeções autorizadas. Nunca reconstruir ancestrais ocultos.
export function libraryRows(vaultId: number | null, folders: LibraryFolder[], notes: LibraryNote[], expandedIds: number[], query: string): LibraryRow[] {
    if (vaultId === null) return [];
    const visible = new Map(folders.filter(f => !f.archived && Number.isSafeInteger(f.id) && f.id > 0).map(f => [f.id, f]));
    const matching = filterNoteTitles(vaultId, notes, query) as LibraryNote[];
    const filter = query.trim() !== '';
    const relevant = new Set<number>();
    if (filter) {
        for (const note of matching) {
            let id = note.folder_id ?? null;
            while (id !== null && visible.has(id) && !relevant.has(id)) {
                relevant.add(id);
                id = visible.get(id)!.parent_id;
            }
        }
    }
    const children = new Map<number | null, LibraryFolder[]>();
    const files = new Map<number | null, LibraryNote[]>();
    const parentOf = (id: number | null | undefined) => id != null && visible.has(id) ? id : null;
    for (const folder of visible.values()) {
        if (filter && !relevant.has(folder.id)) continue;
        const parent = parentOf(folder.parent_id);
        if (parent === folder.id) continue;
        const list = children.get(parent) ?? [];
        list.push(folder);
        children.set(parent, list);
    }
    for (const note of matching) {
        const parent = parentOf(note.folder_id);
        const list = files.get(parent) ?? [];
        list.push(note);
        files.set(parent, list);
    }
    const rows: LibraryRow[] = [];
    const visited = new Set<number>();
    const opened = new Set(expandedIds);
    function walk(parent: number | null, depth: number): void {
        // Limite defensivo de apresentação; a árvore persistida é validada pelo servidor.
        if (depth > 128) return;
        for (const folder of (children.get(parent) ?? []).sort((a, b) => a.name.localeCompare(b.name, 'pt-BR'))) {
            if (visited.has(folder.id)) continue;
            visited.add(folder.id);
            const expanded = filter || opened.has(folder.id);
            rows.push({ kind: 'folder', key: 'folder-' + folder.id, depth, folder, expanded });
            if (expanded) walk(folder.id, depth + 1);
        }
        for (const note of (files.get(parent) ?? []).sort((a, b) => a.title.localeCompare(b.title, 'pt-BR'))) {
            rows.push({ kind: 'note', key: 'note-' + note.id, depth, note });
        }
    }
    walk(null, 0);
    return rows;
}

export function libraryBreadcrumb(vault: { id: number; name: string } | null, note: LibraryNote | null, folders: LibraryFolder[]): string[] {
    if (!vault || !note || note.vault_id !== vault.id) return [];
    const folder = folders.find(f => f.id === note.folder_id && !f.archived);
    // path já foi recortado pelo servidor para a audiência efetiva.
    return [vault.name, ...(folder ? folder.path.split('/') : []), note.title];
}

// Abertura explícita, restrita às pastas ativas do cofre atual.
export function retainExpandedFolders(folders: LibraryFolder[], expanded: number[]): number[] {
    const allowed = new Set(folders.filter(f => !f.archived).map(f => f.id));
    return [...new Set(expanded)].filter(id => allowed.has(id));
}
