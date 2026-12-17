// Somente laboratório sintético: imita páginas de uma fonte autorizada em memória.
import { mountXlsxGrid } from '/grid.js';
const response = await fetch('/data.json', { credentials: 'omit', cache: 'no-store' });
if (!response.ok) throw new Error('Fixture indisponível');
const parsed = await response.json();
let allowed = true;
const source = {
    tabs: () => allowed ? parsed.sheets.map(({ name, rows, cols }) => ({ name, rows, cols })) : null,
    page: (tab, row, col, height, width) => {
        const sheet = allowed ? parsed.sheets[tab] : null;
        if (!sheet) return null;
        const endRow = Math.min(sheet.rows, row + height - 1);
        const endCol = Math.min(sheet.cols, col + width - 1);
        return {
            tab, row, col, height: Math.max(0, endRow - row + 1), width: Math.max(0, endCol - col + 1),
            cells: sheet.cells.filter(c => c.row >= row && c.row <= endRow && c.col >= col && c.col <= endCol),
        };
    },
};
const viewer = mountXlsxGrid(document.querySelector('main'), source);
window.revoke = () => { allowed = false; viewer.refresh(); };
