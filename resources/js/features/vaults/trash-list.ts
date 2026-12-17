export type TrashEntry = {
    kind: 'vault' | 'folder' | 'file';
    id: number | string;
    vault_id: number;
    title: string;
    original_location: string;
    deleted_at: string;
    can_restore: boolean;
    owned: boolean;
    version?: number;
    original_size?: number | null;
};
export function trashKey(item: TrashEntry): string { return `${item.kind}:${item.vault_id}:${item.id}`; }
export function mergeTrash(previous: TrashEntry[], next: TrashEntry[]): TrashEntry[] {
    const result = new Map(previous.map(item => [trashKey(item), item]));
    for (const item of next) result.set(trashKey(item), item);
    return [...result.values()];
}
