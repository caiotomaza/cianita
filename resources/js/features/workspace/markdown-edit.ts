/** Pure transformations: the editor retains Markdown source, not generated HTML. */
export type EditResult = { text: string; start: number; end: number };
export type EditAction = 'bold'|'italic'|'strike'|'highlight'|'code'|'equation'|'comment'|'clear'|'link'|'external'|'bullet'|'numbered'|'task'|'h1'|'h2'|'h3'|'h4'|'h5'|'h6'|'paragraph'|'quote'|'footnote'|'table'|'callout'|'rule'|'codeblock'|'mathblock';
export function editMarkdown(text: string, start: number, end: number, action: EditAction): EditResult {
    const a = Math.max(0, Math.min(text.length, start));
    const b = Math.max(a, Math.min(text.length, end));
    const selected = text.slice(a, b);
    const ending = selected.match(/\r\n|\r|\n/)?.[0] ?? text.match(/\r\n|\r|\n/)?.[0] ?? '\n';
    const replace = (value: string, left = 0, right = value.length): EditResult => ({ text: text.slice(0, a) + value + text.slice(b), start: a + left, end: a + right });
    const wrappers: Partial<Record<EditAction, [string,string]>> = { bold:['**','**'], italic:['_','_'], strike:['~~','~~'], highlight:['==','=='], code:['`','`'], equation:['$','$'], comment:['%%','%%'], link:['[[',']]'] };
    const pair = wrappers[action];
    if (pair) {
        const [left,right] = pair;
        if (selected.startsWith(left) && selected.endsWith(right) && selected.length >= left.length + right.length) return replace(selected.slice(left.length, -right.length));
        if (a >= left.length && text.slice(a-left.length,a) === left && text.slice(b,b+right.length) === right) {
            const first = a-left.length;
            return {text:text.slice(0,first)+selected+text.slice(b+right.length),start:first,end:first+selected.length};
        }
        const value = selected || 'texto';
        return replace(left + value + right, left.length, left.length + value.length);
    }
    if (action === 'external') { const value = selected || 'texto'; const prefix = '[' + value + ']('; return replace(prefix + 'https://exemplo.com)', prefix.length, prefix.length + 'https://exemplo.com'.length); }
    if (action === 'clear') return replace(selected.replace(/(\*\*|~~|==|%%|`|_)(.+?)\1/g, '$2'));
    const headings = /^h([1-6])$/.exec(action);
    if (headings || ['bullet','numbered','task','paragraph','quote'].includes(action)) {
        // Delimiters belong to the source. Do not normalize CRLF or mixed endings.
        let first = 0, last = text.length;
        for (const match of text.matchAll(/\r\n|\r|\n/g)) {
            const at = match.index!, after = at + match[0].length;
            if (after <= a) { first = after; continue; }
            if (after >= b) { last = at; break; }
        }
        const lines = text.slice(first, last).split(/(\r\n|\r|\n)/);
        const output = lines.map((line,i) => {
            if (i % 2 === 1) return line;
            const indent = /^[ \t]*/.exec(line)?.[0] ?? '';
            const raw = line.slice(indent.length).replace(/^(?:#{1,6}\s+|>\s*|[-+*]\s+(?:\[[ xX]\]\s+)?|\d+\.\s+)/,'');
            const prefix = headings ? '#'.repeat(Number(headings[1])) + ' ' : action === 'bullet' ? '- ' : action === 'numbered' ? `${i/2+1}. ` : action === 'task' ? '- [ ] ' : action === 'quote' ? '> ' : '';
            return indent + prefix + raw;
        }).join('');
        return { text: text.slice(0,first)+output+text.slice(last),start:first,end:first+output.length };
    }
    let footnote = 'nota';
    for (let i = 2; text.includes('[^' + footnote + ']'); i++) footnote = 'nota-' + i;
    const fence = '`'.repeat(Array.from(selected.matchAll(/`+/g)).reduce((length, match) => Math.max(length, match[0].length + 1), 3));
    const blocks: Partial<Record<EditAction,string>> = {
        footnote: '[^' + footnote + ']' + ending + ending + '[^' + footnote + ']: ' + (selected || 'Texto da nota de rodapé').replace(/\r\n|\r|\n/g, '$&    '),
        table: '| Coluna 1 | Coluna 2 |' + ending + '| --- | --- |' + ending + '| ' + (selected.replace(/\|/g,'\\|').replace(/\r\n|\r|\n/g,' ') || 'Valor') + ' | Valor |',
        callout: '> [!NOTE]' + ending + '> ' + (selected || 'Destaque').replace(/\r\n|\r|\n/g,'$&> '),
        rule:'---', codeblock:fence+ending+selected+ending+fence, mathblock:'$$'+ending+selected+ending+'$$',
    };
    const block = blocks[action];
    return block === undefined ? {text,start:a,end:b} : replace((a === 0 || /[\r\n]/.test(text[a-1]) ? '' : ending)+block+(b === text.length || /[\r\n]/.test(text[b]) ? '' : ending));
}
