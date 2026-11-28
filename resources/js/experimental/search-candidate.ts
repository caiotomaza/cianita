// Estado candidato, sem rede, cache persistente ou autoridade de acesso.
export type SearchHit = Readonly<{ id: string; vault_id: number; version: number; title: string; snippet: string }>;
export type SearchResult = Readonly<{ total: number; hits: readonly SearchHit[] }>;
export type SearchTicket = Readonly<{ sequence: number; account: number; generation: number; vaults: readonly number[] }>;

export function createSearchCandidate() {
    let sequence = 0;
    let active: SearchTicket | null = null;
    let result: SearchResult | null = null;
    let suggestions: readonly string[] = [];

    function clear() {
        sequence++;
        active = null;
        result = null;
        suggestions = [];
    }

    function begin(account: number, generation: number, vaults: readonly number[]): SearchTicket | null {
        clear();
        if (!Number.isSafeInteger(account) || account < 1 || !Number.isSafeInteger(generation) || generation < 1 ||
            vaults.length < 1 || vaults.length > 16 || vaults.some(v => !Number.isSafeInteger(v) || v < 1)) return null;
        active = Object.freeze({ sequence, account, generation, vaults: Object.freeze([...new Set(vaults)]) });
        return active;
    }

    function matches(ticket: SearchTicket): boolean {
        return active === ticket;
    }

    function accept(ticket: SearchTicket, incoming: SearchResult): boolean {
        if (!matches(ticket)) return false;
        if (!Number.isSafeInteger(incoming.total) || incoming.total < 0 || incoming.hits.length > 20 ||
            incoming.hits.length > incoming.total || incoming.hits.some(hit =>
                !ticket.vaults.includes(hit.vault_id) || !Number.isSafeInteger(hit.version) || hit.version < 1 ||
                typeof hit.title !== 'string' || typeof hit.snippet !== 'string' ||
                !/^[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}$/.test(hit.id))) {
            clear();
            return false;
        }
        // Nunca interpretar título/trecho como HTML. O servidor deve filtrar antes de enviar.
        result = Object.freeze({ total: incoming.total, hits: Object.freeze(incoming.hits.map(hit => Object.freeze({
            id: hit.id, vault_id: hit.vault_id, version: hit.version, title: hit.title, snippet: hit.snippet,
        }))) });
        return true;
    }

    function acceptSuggestions(ticket: SearchTicket, values: readonly string[]): boolean {
        if (!matches(ticket)) return false;
        if (values.length > 10 || values.some(value => typeof value !== 'string')) {
            clear();
            return false;
        }
        suggestions = Object.freeze([...values]);
        return true;
    }

    return {
        begin, accept, acceptSuggestions,
        revoke: clear,
        snapshot: () => ({ result, suggestions }),
    };
}
