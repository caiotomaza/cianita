// Fixture sintética local. Nenhum acesso, alteração do editor ou persistência real.
import { mountNavigationCandidate } from '/grid.js';
const id = i => '00000000-0000-4000-8000-' + String(i).padStart(12, '0');
const nodes = Array.from({ length: 64 }, (_, i) => ({
    id: id(i + 1), version: 1, title: i === 0 ? 'Origem <img src=x onerror=alert(1)>' : i === 1 ? 'Destino' : 'Nota ' + (i + 1),
}));
const edges = [{ from: id(1), to: id(2) }];
let selected = id(1);
let favorites = [];
let allowed = true;
let ticket;
const view = () => ({
    vault_id: 7, selected, nodes, edges, favorites,
    outline: [{ ordinal: 0, level: 1, text: selected === id(1) ? 'Título inicial' : 'Título destino' }],
});
const ui = mountNavigationCandidate(document.querySelector('main'), {
    select: note => {
        if (!allowed || !nodes.some(n => n.id === note)) return;
        selected = note;
        refresh();
    },
    favorite: (note, enabled) => {
        if (!allowed || !nodes.some(n => n.id === note)) return;
        favorites = enabled ? [...new Set([...favorites, note])] : favorites.filter(n => n !== note);
        refresh();
    },
});
function refresh() {
    ticket = ui.begin(1, 7, 1);
    ui.accept(ticket, view());
}
refresh();
window.revoke = () => { allowed = false; ui.revoke(); };
window.delayed = () => ui.accept(ticket, view());
