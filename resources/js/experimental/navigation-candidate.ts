// PoC local de navegação; não importa no app, não tem rede, storage ou autoridade ACL.
export type NavTicket = Readonly<{ account: number; vault: number; generation: number }>;
export type NavNode = Readonly<{ id: string; version: number; title: string }>;
export type NavEdge = Readonly<{ from: string; to: string }>;
export type NavHeading = Readonly<{ ordinal: number; level: number; text: string }>;
export type NavView = Readonly<{
    vault_id: number; selected: string | null; nodes: readonly NavNode[]; edges: readonly NavEdge[];
    outline: readonly NavHeading[]; favorites: readonly string[];
}>;

const uuid = /^[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}$/;
const positive = (n: number) => Number.isSafeInteger(n) && n > 0;
const label = (s: string, empty = false) => typeof s === 'string' && (empty || s.trim() !== '') &&
    new TextEncoder().encode(s).length <= 256 && !/[\p{C}\p{Zl}\p{Zp}]/u.test(s);

export function createNavigationCandidate() {
    let active: NavTicket | null = null;
    let result: NavView | null = null;

    function revoke() {
        active = null;
        result = null;
    }

    function begin(account: number, vault: number, generation: number): NavTicket | null {
        revoke();
        if (![account, vault, generation].every(positive)) return null;
        active = Object.freeze({ account, vault, generation });
        return active;
    }

    function accept(ticket: NavTicket, view: NavView): boolean {
        if (!active || active !== ticket) return false;
        // Somente projeção filtrada do servidor; não usar validação cliente como autorização.
        const reject = () => { revoke(); return false; };
        if (!view || view.vault_id !== ticket.vault || !Array.isArray(view.nodes) || view.nodes.length > 64 ||
            !Array.isArray(view.edges) || view.edges.length > 512 || !Array.isArray(view.outline) ||
            view.outline.length > 128 || !Array.isArray(view.favorites) || view.favorites.length > 64) return reject();
        const ids = new Set<string>();
        for (const node of view.nodes) {
            if (!node || typeof node.id !== 'string' || !uuid.test(node.id) || ids.has(node.id) ||
                !positive(node.version) || !label(node.title)) return reject();
            ids.add(node.id);
        }
        if (view.selected !== null && !ids.has(view.selected)) return reject();
        if (view.selected === null && view.outline.length !== 0) return reject();
        const edges = new Set<string>();
        for (const edge of view.edges) {
            if (!edge || !ids.has(edge.from) || !ids.has(edge.to) || edges.has(edge.from + ':' + edge.to)) return reject();
            edges.add(edge.from + ':' + edge.to);
        }
        if (view.outline.some((h, i) => !h || h.ordinal !== i || !positive(h.level) || h.level > 6 ||
            !label(h.text, true))) return reject();
        if (view.favorites.some(id => !ids.has(id)) || new Set(view.favorites).size !== view.favorites.length) return reject();

        result = Object.freeze({
            vault_id: view.vault_id, selected: view.selected,
            nodes: Object.freeze(view.nodes.map(n => Object.freeze({ id: n.id, version: n.version, title: n.title }))),
            edges: Object.freeze(view.edges.map(e => Object.freeze({ from: e.from, to: e.to }))),
            outline: Object.freeze(view.outline.map(h => Object.freeze({ ordinal: h.ordinal, level: h.level, text: h.text }))),
            favorites: Object.freeze([...view.favorites]),
        });
        return true;
    }

    return { begin, accept, revoke, snapshot: () => result };
}

/** Grafo como lista de adjacência navegável; não altera editor nem inventa âncoras. */
export function mountNavigationCandidate(root: HTMLElement, actions: {
    select: (id: string) => void; favorite: (id: string, enabled: boolean) => void;
}) {
    const state = createNavigationCandidate();
    const status = document.createElement('p');
    status.setAttribute('role', 'status');
    status.tabIndex = -1;
    const content = document.createElement('div');
    root.replaceChildren(status, content);

    function render() {
        const hadFocus = content.contains(document.activeElement);
        content.replaceChildren();
        const view = state.snapshot();
        status.textContent = view ? 'Navegação disponível.' : 'Navegação indisponível.';
        if (view) {
            const labels = new Map(view.nodes.map(n => [n.id, n.title]));
            const section = (title: string) => {
                const block = document.createElement('section');
                const h = document.createElement('h2');
                h.textContent = title;
                const list = document.createElement('ul');
                block.append(h, list);
                content.append(block);
                return list;
            };
            function noteButton(id: string) {
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = labels.get(id) ?? '';
                button.dataset.note = id;
                if (view?.selected === id) button.setAttribute('aria-current', 'true');
                button.addEventListener('click', () => {
                    if (state.snapshot() === view) actions.select(id);
                });
                return button;
            }
            const graph = section('Relações visíveis');
            for (const node of view.nodes) {
                const li = document.createElement('li');
                li.append(noteButton(node.id));
                const links = view.edges.filter(e => e.from === node.id);
                if (links.length) {
                    const list = document.createElement('ul');
                    list.setAttribute('aria-label', 'Destinos');
                    for (const edge of links) {
                        const target = document.createElement('li');
                        target.append(noteButton(edge.to));
                        list.append(target);
                    }
                    li.append(list);
                }
                graph.append(li);
            }
            const outline = section('Títulos da nota');
            for (const heading of view.outline) {
                const li = document.createElement('li');
                li.textContent = 'Nível ' + heading.level + ': ' + (heading.text || 'Sem texto');
                outline.append(li);
            }
            const favorites = section('Favoritos');
            for (const id of view.favorites) {
                const li = document.createElement('li');
                li.append(noteButton(id));
                favorites.append(li);
            }
            if (view.selected !== null) {
                const id = view.selected;
                const enabled = view.favorites.includes(id);
                const toggle = document.createElement('button');
                toggle.type = 'button';
                toggle.dataset.control = 'favorite';
                toggle.textContent = enabled ? 'Remover favorito' : 'Adicionar favorito';
                toggle.setAttribute('aria-pressed', String(enabled));
                toggle.addEventListener('click', () => {
                    if (state.snapshot() === view) actions.favorite(id, !enabled);
                });
                content.append(toggle);
            }
        }
        // Não restaurar foco em controles revogados. Status genérico recebe foco.
        if (hadFocus) status.focus();
    }

    render();
    return {
        begin(account: number, vault: number, generation: number) {
            const ticket = state.begin(account, vault, generation);
            render();
            return ticket;
        },
        accept(ticket: NavTicket, view: NavView) {
            const before = state.snapshot();
            const accepted = state.accept(ticket, view);
            if (state.snapshot() !== before) render();
            return accepted;
        },
        revoke() { state.revoke(); render(); },
    };
}
