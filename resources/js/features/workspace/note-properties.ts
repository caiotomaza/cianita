export type NoteFrontmatter = { properties: Record<string, unknown> | null; raw: string | null };
type PropertyRow = { key: string; icon: 'list' | 'tag' | 'calendar' | 'text'; text: string; values: string[] | null; date: string | null };

/** Apenas apresentação; sem alterar valores ou interpretar expressões YAML. */
export function propertyRows(properties: Record<string, unknown>): PropertyRow[] {
    return Object.entries(properties).map(([key, value]) => {
        const values = Array.isArray(value) ? value.map(item => String(item)) : null;
        const text = values ? '' : String(value ?? '');
        const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(text);
        // Não usar timezone local nem converter datas inválidas (31/02 etc.).
        let date: string | null = null;
        if (match) {
            const parsed = new Date(text + 'T00:00:00Z');
            if (!Number.isNaN(parsed.valueOf()) && parsed.toISOString().slice(0, 10) === text) date = text;
        }
        return { key, icon: key === 'tags' ? 'tag' : values ? 'list' : date ? 'calendar' : 'text',
            text: date ? `${match![3]}/${match![2]}/${match![1]}` : text, values, date };
    });
}
