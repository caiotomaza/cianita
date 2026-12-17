import type { ImportRow } from './import-queue';

export type TransferOrder = 'name' | 'type' | 'size' | 'progress';

export function formatTransferSize(bytes?: number): string {
    if (bytes == null || !Number.isFinite(bytes) || bytes < 0) return '—';
    const gb = bytes >= 1_000_000_000;
    const amount = bytes / (gb ? 1_000_000_000 : 1_000_000);
    const digits = amount > 0 && amount < 1 ? Math.min(6, 1 - Math.floor(Math.log10(amount))) : 2;
    return amount.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: digits })
        + (gb ? ' GB' : ' MB');
}

export const transferType = (row: ImportRow) => row.direction === 'Download' ? 'Exportação' : 'Importação';
export const cancellable = (row: ImportRow) => !row.archived && ['running', 'queued'].includes(row.status);

export function percent(row: ImportRow) {
    if (row.status === 'done') return 100;
    if (row.transfer != null) return row.transfer;
    if (row.total) return Math.min(100, Math.floor(100 * row.processed / row.total));
    return undefined;
}

export function compareTransfers(a: ImportRow, b: ImportRow, key: TransferOrder) {
    if (key === 'size') return (a.size ?? -1) - (b.size ?? -1);
    if (key === 'progress') return (percent(a) ?? -1) - (percent(b) ?? -1);
    const value = key === 'type' ? transferType : (row: ImportRow) => row.name;
    return value(a).localeCompare(value(b), 'pt-BR', { numeric: true, sensitivity: 'base' });
}
