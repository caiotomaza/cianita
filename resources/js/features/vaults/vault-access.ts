export type Vault = {
    id: number;
    name: string;
    created_at?: string | null;
    owner_id: number | null;
    can_edit: boolean;
    can_share?: boolean;
    can_export?: boolean;
    access_origin: 'owned' | 'direct' | 'grant' | 'subtree';
    access_role: 'owner' | 'editor' | 'viewer';
};

// Descreve dados já autorizados pelo servidor; nunca concede acesso.
export function isVisibleVault(vault: Vault): boolean {
    return Number.isSafeInteger(vault.id) && vault.id > 0
        && ((vault.access_origin === 'owned' && vault.access_role === 'owner' && vault.can_edit === true)
            || ((vault.access_origin === 'direct' || vault.access_origin === 'grant' || vault.access_origin === 'subtree')
                && ((vault.access_role === 'editor' && vault.can_edit === true)
                    || (vault.access_role === 'viewer' && vault.can_edit === false))));
}

// O título do navegador usa apenas o cofre atualmente aberto e autorizado.
export function browserTabTitle(vault: Vault | null, loginRequired: boolean): string {
    return !loginRequired && vault !== null && isVisibleVault(vault) && typeof vault.name === 'string' && vault.name.trim()
        ? vault.name : 'Cianita';
}

export function groupVisibleVaults(vaults: Vault[]): { owned: Vault[]; shared: Vault[] } {
    const visible = vaults.filter(isVisibleVault);
    return {
        owned: visible.filter((vault) => vault.access_origin === 'owned'),
        shared: visible.filter((vault) => vault.access_origin !== 'owned'),
    };
}

export function mayEdit(vault: Vault | null): boolean {
    return vault !== null && isVisibleVault(vault) && vault.can_edit === true;
}

export function refreshedSelection(vaults: Vault[], previous: number | null): number | null {
    const visible = vaults.filter(isVisibleVault);
    if (previous === null) return visible[0]?.id ?? null;
    return visible.some((vault) => vault.id === previous) ? previous : null;
}

export function isAccessLoss(status: number): boolean {
    return status === 401 || status === 403 || status === 404;
}

// O estado bloqueado não referencia a nota nem habilita ações de edição.
// Manter rascunho sujo apenas oculto em memória; não há fluxo de recuperação.
export function deniedEditor(dirty: boolean, title: string, body: string): {
    note: null; suspended: boolean; title: string; body: string;
} {
    return { note: null, suspended: dirty, title: dirty ? title : '', body: dirty ? body : '' };
}
