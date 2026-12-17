import type { LibraryFolder, LibraryNote } from './library-tree.ts';

type PathNote = LibraryNote & { original_sha256?: string | null };
type PathVault = { id: number; name: string };

// Caminho lógico, nunca caminho físico, URL ou parâmetro de API.
function validPath(path: string): boolean {
    return !/^[A-Za-z][A-Za-z0-9+.-]*:/u.test(path) && path.split('/').every(part => part.length > 0 && part !== '.' && part !== '..' && !/[\\\x00-\x1f\x7f]/u.test(part));
}

export function logicalFilePath(vault: PathVault, note: PathNote, folders: LibraryFolder[]): string | null {
    if (note.vault_id !== vault.id || !validPath(note.title) || note.title.includes('/')) return null;
    const folder = folders.find(item => item.id === note.folder_id && !item.archived);
    if (note.folder_id != null && !folder) return null;
    const path = (folder ? folder.path + '/' : '') + note.title + (note.original_sha256 ? '' : '.md');
    return validPath(path) ? path : null;
}

export function fullLogicalFilePath(vault: PathVault, note: PathNote, folders: LibraryFolder[]): string | null {
    const path = logicalFilePath(vault, note, folders);
    if (path === null) return null;
    return validPath(vault.name) && !vault.name.includes('/') ? vault.name + '/' + path : path;
}

export function resolveLogicalFilePath(input: string, vault: PathVault, notes: PathNote[], folders: LibraryFolder[]): string | null {
    const path = input.replace(/\\/gu, '/');
    if (!validPath(path)) return null;
    const prefix = validPath(vault.name) && !vault.name.includes('/') ? vault.name + '/' : null;
    const candidates = new Set([path]);
    if (prefix && path.startsWith(prefix)) candidates.add(path.slice(prefix.length));
    // Não abrir nota por aproximação nem resolver uma pasta como nota sem extensão.
    if (path === vault.name || folders.some(folder => !folder.archived && candidates.has(folder.path))) return null;
    const matches = new Set<string>();
    for (const note of notes) {
        const relative = logicalFilePath(vault, note, folders);
        if (relative === null) continue;
        if (candidates.has(relative) || (!note.original_sha256 && candidates.has(relative.slice(0, -3)))) matches.add(note.id);
    }
    return matches.size === 1 ? [...matches][0] : null;
}
