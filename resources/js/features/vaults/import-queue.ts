export type FolderImportEntry = { path: string; kind: 'file' | 'directory'; file?: File };
export type ImportJob = { name: string; kind: 'folder'; collect: () => Promise<FolderImportEntry[]>; incompleteTree?: boolean }
    | { name: string; kind: 'zip'; file: File }
    | { name: string; kind: 'invalid' };
export type ImportStatus = 'queued' | 'running' | 'done' | 'failed' | 'cancelled';
export type ImportRow = { operation?: string; direction?: "Upload" | "Download"; size?: number; archived?: boolean; name: string; status: ImportStatus; detail: string; processed: number; confirmed: number; total: number | null; transfer: number | null };
export function makeImportRows(jobs: readonly ImportJob[]): ImportRow[] {
    return jobs.map(job => ({name: job.kind === 'zip' ? job.file.name : job.name, status: 'queued', detail: 'Na fila', processed: 0, confirmed: 0, total: null, transfer: null}));
}
// Mantém o histórico do painel e devolve somente as linhas reativas do novo lote.
export function appendImportRows(rows: ImportRow[], jobs: readonly ImportJob[]): ImportRow[] {
    const start = rows.length;
    for (const row of makeImportRows(jobs)) rows.push(row);
    return rows.slice(start);
}

// Pastas: progresso global por entradas processadas, nunca pelo arquivo corrente.
// ZIP: bytes da requisição quando mensuráveis; validação continua indeterminada.
export function importRowProgress(row: ImportRow): { text: string; value: number | undefined; max: number; label: string } {
    const hasTotal = row.total !== null && row.total > 0;
    if (row.status === 'running' && row.total !== null && row.total > 0) {
        const value = Math.min(99, Math.floor(100 * row.processed / row.total));
        return {text: `Enviando ${value}%`, value, max: 100, label: 'Arquivos processados de ' + row.name};
    }
    if (row.status === 'running' && row.transfer !== null) {
        return {text: `Enviando ${row.transfer}%`, value: row.transfer, max: 100, label: 'Transferência de ' + row.name};
    }
    return {text: row.detail, value: hasTotal ? row.processed : undefined, max: row.total || 100, label: (hasTotal ? 'Arquivos processados de ' : 'Processando ') + row.name};
}

export async function runImportQueue(jobs: readonly ImportJob[], rows: ImportRow[], stopped: () => boolean,
    execute: (job: ImportJob, row: ImportRow) => Promise<boolean>, concurrency = 1): Promise<void> {
    // Contrato sequencial por padrão. O importador de lotes opta por até três trabalhos.
    const workers = Number.isInteger(concurrency) ? Math.min(3, Math.max(1, concurrency)) : 1;
    let index = 0;
    let halted = false;
    async function consume(): Promise<void> {
        while (!halted && !stopped() && index < jobs.length) {
            const i = index++;
            const row = rows[i];
            if (row.status === 'cancelled') continue;
            row.status = 'running';
            row.detail = 'Preparando…';
            try {
                if (!await execute(jobs[i], row)) halted = true;
            } catch (error) {
                halted = true;
                throw error;
            }
        }
    }
    const results = await Promise.allSettled(Array.from({length: Math.min(workers,jobs.length)}, consume));
    for (const row of rows.slice(index)) {
        row.status = 'cancelled';
        row.detail = 'Não iniciada';
    }
    const failure = results.find(result => result.status === 'rejected');
    if (failure?.status === 'rejected') throw failure.reason;
}
export function importPlanWait(starts: number[], now: number): number {
    while (starts.length && starts[0] <= now - 61_000) starts.shift();
    return starts.length >= 3 ? Math.max(0, starts[0] + 61_000 - now) : 0;
}
export function createImportPanelTimers(schedule: (fn: () => void, ms: number) => number, cancel: (id: number) => void) {
    let timer: number | undefined;
    let generation = 0;
    function clear() { generation++; if (timer !== undefined) cancel(timer); timer = undefined; }
    function complete(minimize: () => void, hide: () => void) {
        clear(); const current = generation;
        timer = schedule(() => { if (current !== generation) return; minimize();
            timer = schedule(() => { if (current === generation) { timer = undefined; hide(); } }, 15_000);
        }, 5_000);
    }
    return { clear, complete };
}
export function zipJob(file: File): ImportJob {
    const name = file.name.replace(/\.zip$/i, '');
    return /\.zip$/i.test(file.name) && name && name.length <= 120 ? {name, kind:'zip', file} : {name:file.name, kind:'invalid'};
}
export function inferFolderEntries(root: string, files: readonly File[]): FolderImportEntry[] {
    const directories = new Set<string>(); const entries: FolderImportEntry[] = [];
    for (const file of files) {
        if (!file.webkitRelativePath.startsWith(root + '/')) continue;
        const path = file.webkitRelativePath.slice(root.length + 1);
        if (!path || path.split('/').includes('.obsidian')) continue;
        const parts = path.split('/'); parts.pop();
        let parent = '';
        for (const part of parts) { parent = parent ? `${parent}/${part}` : part; directories.add(parent); }
        entries.push({path, kind:'file', file});
    }
    return [...Array.from(directories, path => ({path, kind:'directory'} as FolderImportEntry)), ...entries];
}
export function folderJobs(files: readonly File[]): ImportJob[] {
    const roots = new Set(files.map(file => file.webkitRelativePath.split('/')[0]).filter(Boolean));
    return [...roots].map(name => ({name, kind:'folder', incompleteTree:true, collect:async () => inferFolderEntries(name, files)}));
}
export type ImportDirectoryHandle = { name: string; kind: 'directory'; values(): AsyncIterable<ImportDirectoryHandle | { name: string; kind: 'file'; getFile(): Promise<File> }> };
export async function collectDirectoryEntries(handle: ImportDirectoryHandle, prefix = ''): Promise<FolderImportEntry[]> {
    const entries: FolderImportEntry[] = [];
    for await (const child of handle.values()) {
        if (child.name === '.obsidian') continue;
        const path = prefix ? `${prefix}/${child.name}` : child.name;
        if (child.kind === 'directory') {
            entries.push({path, kind:'directory'});
            entries.push(...await collectDirectoryEntries(child, path));
        } else entries.push({path, kind:'file', file:await child.getFile()});
    }
    return entries;
}
// A API de entradas deve ser capturada durante o evento drop, antes de qualquer await.
export async function collectDroppedDirectory(directory: FileSystemDirectoryEntry, prefix = ''): Promise<FolderImportEntry[]> {
    const entries: FolderImportEntry[] = [];
    const reader = directory.createReader();
    while (true) {
        const batch = await new Promise<FileSystemEntry[]>((resolve, reject) => reader.readEntries(resolve, reject));
        if (!batch.length) return entries;
        for (const child of batch) {
            if (child.name === '.obsidian') continue;
            const path = prefix ? `${prefix}/${child.name}` : child.name;
            if (child.isDirectory) {
                entries.push({path, kind:'directory'});
                entries.push(...await collectDroppedDirectory(child as FileSystemDirectoryEntry, path));
            } else if (child.isFile) {
                const file = await new Promise<File>((resolve, reject) => (child as FileSystemFileEntry).file(resolve, reject));
                entries.push({path, kind:'file', file});
            } else throw new Error('Entrada não suportada.');
        }
    }
}
export function droppedJobs(data: DataTransfer): ImportJob[] {
    const items = Array.from(data.items ?? []).filter(item => item.kind === 'file');
    if (!items.length) return Array.from(data.files, zipJob);
    return items.map(item => {
        const entry = item.webkitGetAsEntry?.();
        if (entry?.isDirectory) return {name:entry.name, kind:'folder', collect:() => collectDroppedDirectory(entry as FileSystemDirectoryEntry)};
        const file = item.getAsFile();
        return file ? zipJob(file) : {name:entry?.name ?? 'Item não reconhecido', kind:'invalid'};
    });
}
