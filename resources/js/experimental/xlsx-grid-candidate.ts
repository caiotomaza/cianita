// Grade experimental, não importada pelo app. O servidor futuro deve autorizar cada página.
export type Cell = Readonly<{ row: number; col: number; kind: string; value: string | null; cached: boolean }>;
export type Sheet = Readonly<{ name: string; rows: number; cols: number }>;
export type Page = Readonly<{ tab: number; row: number; col: number; height: number; width: number; cells: readonly Cell[] }>;
export type GridSource = Readonly<{
    tabs: () => readonly Sheet[] | null;
    page: (tab: number, row: number, col: number, height: number, width: number) => Page | null;
}>;

export function storedCell(cell?: Cell): string {
    if (!cell || cell.kind === 'blank') return '';
    if (cell.kind === 'missing_cache') return 'Resultado não armazenado';
    if (cell.kind === 'boolean') return cell.value === '1' ? 'VERDADEIRO' : 'FALSO';
    if (cell.kind === 'date_serial_1900' || cell.kind === 'date_serial_1904') {
        return (cell.value ?? '') + ' (serial ' + cell.kind.slice(-4) + ')';
    }
    return cell.value ?? '';
}

export function columnLabel(col: number): string {
    if (!Number.isInteger(col) || col < 1 || col > 128) return '';
    let label = '';
    while (col > 0) {
        col--;
        label = String.fromCharCode(65 + col % 26) + label;
        col = Math.floor(col / 26);
    }
    return label;
}

const ROWS = 25;
const COLS = 10;

/** Fonte síncrona de laboratório, sem rede, storage ou permissão própria. */
export function mountXlsxGrid(root: HTMLElement, source: GridSource) {
    let tab = 0;
    let row = 1;
    let col = 1;
    let zoom = 100;
    let closed = false;

    function clear() {
        closed = true;
        root.replaceChildren();
        const status = document.createElement('p');
        status.setAttribute('role', 'status');
        status.textContent = 'Acesso à planilha indisponível.';
        root.append(status);
    }

    function render(focus?: string) {
        if (closed) return;
        const tabs = source.tabs();
        const sheet = tabs?.[tab];
        if (!sheet || !tabs) { clear(); return; }
        const page = source.page(tab, row, col, ROWS, COLS);
        if (!page || page.tab !== tab || page.row !== row || page.col !== col ||
            !Number.isInteger(page.height) || !Number.isInteger(page.width) ||
            page.height < 0 || page.height > ROWS || page.width < 0 || page.width > COLS) {
            clear(); return;
        }
        const controls = document.createElement('div');
        const label = document.createElement('label');
        label.textContent = 'Aba visível ';
        const select = document.createElement('select');
        select.dataset.control = 'tab';
        tabs.forEach((item, index) => {
            const option = document.createElement('option');
            option.value = String(index);
            option.textContent = item.name;
            select.append(option);
        });
        select.value = String(tab);
        select.addEventListener('change', () => { tab = Number(select.value); row = 1; col = 1; render('tab'); });
        label.append(select);
        controls.append(label);
        function button(id: string, title: string, disabled: boolean, action: () => void) {
            const el = document.createElement('button');
            el.type = 'button';
            el.textContent = title;
            el.dataset.control = id;
            el.disabled = disabled;
            el.addEventListener('click', () => { action(); render(id); });
            controls.append(el);
        }
        button('prev-row', 'Linhas anteriores', row === 1, () => { row -= ROWS; });
        button('next-row', 'Próximas linhas', row + ROWS > sheet.rows, () => { row += ROWS; });
        button('prev-col', 'Colunas anteriores', col === 1, () => { col -= COLS; });
        button('next-col', 'Próximas colunas', col + COLS > sheet.cols, () => { col += COLS; });
        button('zoom-out', 'Reduzir zoom', zoom <= 75, () => { zoom -= 25; });
        button('zoom-in', 'Aumentar zoom', zoom >= 175, () => { zoom += 25; });
        const status = document.createElement('p');
        status.setAttribute('role', 'status');
        status.textContent = 'Zoom ' + zoom + '%; linhas ' + row + '–' + Math.max(row, row + page.height - 1) + '; colunas ' + columnLabel(col);
        const region = document.createElement('div');
        region.tabIndex = 0;
        region.setAttribute('role', 'region');
        region.setAttribute('aria-label', 'Grade somente leitura, rolagem horizontal');
        region.style.overflow = 'auto';
        region.style.maxWidth = '100%';
        region.style.maxHeight = '60vh';
        region.style.fontSize = zoom + '%';
        const table = document.createElement('table');
        const caption = document.createElement('caption');
        caption.textContent = sheet.name + ' — valores armazenados, sem recálculo';
        table.append(caption);
        const head = table.createTHead().insertRow();
        const corner = document.createElement('th');
        corner.textContent = 'Linha';
        corner.scope = 'col';
        head.append(corner);
        for (let c = col; c < col + page.width; c++) {
            const th = document.createElement('th');
            th.scope = 'col';
            th.textContent = columnLabel(c);
            head.append(th);
        }
        const values = new Map(page.cells.map(cell => [cell.row + ':' + cell.col, cell]));
        const body = table.createTBody();
        for (let r = row; r < row + page.height; r++) {
            const tr = body.insertRow();
            const th = document.createElement('th');
            th.scope = 'row';
            th.textContent = String(r);
            tr.append(th);
            for (let c = col; c < col + page.width; c++) {
                const td = tr.insertCell();
                const cell = values.get(r + ':' + c);
                td.textContent = storedCell(cell);
                if (cell?.cached) td.title = 'Resultado armazenado, não recalculado';
            }
        }
        region.append(table);
        root.replaceChildren(controls, status, region);
        if (focus) {
            const target = Array.from(controls.querySelectorAll<HTMLElement>('[data-control]')).find(el => el.dataset.control === focus);
            if (target && !(target instanceof HTMLButtonElement && target.disabled)) target.focus();
            else region.focus();
        }
    }
    render();
    return { refresh: () => render(), close: clear };
}
