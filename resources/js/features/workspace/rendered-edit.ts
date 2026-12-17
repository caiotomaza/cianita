/** Source slices are UTF-16 offsets in the original draft, never offsets in rendered HTML. */
export type SourceLines = { start: number; end: number };
export type RenderedBlock = { html: string; range: SourceLines | null };
export type SourceSpan = { start: number; end: number };

export function sourceSpan(source: string, range: SourceLines): SourceSpan | null {
    if (!Number.isSafeInteger(range.start) || !Number.isSafeInteger(range.end) || range.start < 1 || range.end < range.start) return null;
    const starts = [0];
    const ends: number[] = [];
    for (const match of source.matchAll(/\r\n|\r|\n/g)) {
        ends.push(match.index!);
        starts.push(match.index! + match[0].length);
    }
    ends.push(source.length);
    if (range.end > starts.length) return null;
    const start = starts[range.start - 1];
    return { start: start === 0 && source.startsWith('\uFEFF') ? 1 : start, end: ends[range.end - 1] };
}

/** Textarea normalizes CRLF. Preserve the local line ending convention, including untouched mixed lines. */
export function replaceSpan(source: string, span: SourceSpan, replacement: string): string {
    if (!Number.isSafeInteger(span.start) || !Number.isSafeInteger(span.end) || span.start < 0 || span.end < span.start || span.end > source.length) throw new RangeError('Intervalo inválido');
    const old = source.slice(span.start, span.end);
    const normalized = old.replace(/\r\n|\r/g, '\n');
    if (replacement === normalized) return source;
    const ending = old.match(/\r\n|\r|\n/)?.[0] ?? source.match(/\r\n|\r|\n/)?.[0] ?? '\n';
    // Reuse unchanged prefix/suffix (including mixed newline bytes) around the changed region.
    let left = 0, right = 0;
    while (left < normalized.length && left < replacement.length && normalized[left] === replacement[left]) left++;
    while (right < normalized.length - left && right < replacement.length - left && normalized[normalized.length - right - 1] === replacement[replacement.length - right - 1]) right++;
    const offsets = [0];
    for (let i = 0; i < old.length; i++) { if (old[i] === '\r' && old[i + 1] === '\n') i++; offsets.push(i + 1); }
    const changed = replacement.slice(left, replacement.length - right).replace(/\n/g, ending);
    return source.slice(0, span.start) + old.slice(0, offsets[left]) + changed + old.slice(offsets[normalized.length - right]) + source.slice(span.end);
}

/** Map a simple GFM table cell; fail closed for ambiguous tables, never infer from displayed text. */
export function tableCellSpan(source: string, range: SourceLines, row: number, column: number, columns: number): SourceSpan | null {
    if (![row, column, columns].every(Number.isSafeInteger) || row < 0 || column < 0 || column >= columns) return null;
    const separator = sourceSpan(source, { start: range.start + 1, end: range.start + 1 });
    if (!separator || !/^\s*\|(?:\s*:?-+:?\s*\|)+\s*$/.test(source.slice(separator.start, separator.end))) return null;
    const line = range.start + row + (row === 0 ? 0 : 1); // separator is not a rendered row
    if (line > range.end) return null;
    const span = sourceSpan(source, { start: line, end: line });
    if (!span) return null;
    const raw = source.slice(span.start, span.end);
    // Restrict to explicit leading/trailing pipes. Escaped pipes are data, not delimiters.
    const delimiters: number[] = [];
    for (let i = 0; i < raw.length; i++) {
        if (raw[i] !== '|') continue;
        let slashes = 0; for (let j = i - 1; j >= 0 && raw[j] === '\\'; j--) slashes++;
        if (slashes % 2 === 0) delimiters.push(i);
    }
    if (delimiters.length !== columns + 1 || raw.slice(0, delimiters[0]).trim() || raw.slice(delimiters.at(-1)! + 1).trim()) return null;
    let start = delimiters[column] + 1, end = delimiters[column + 1];
    while (start < end && /[ \t]/.test(raw[start])) start++;
    while (end > start && /[ \t]/.test(raw[end - 1])) end--;
    return { start: span.start + start, end: span.start + end };
}

/** GFM cell edits cannot introduce a new row or column. Preserve already escaped pipes. */
export function escapeCell(value: string): string {
    let output = '', slashes = 0;
    for (const ch of value.replace(/\r\n|\r|\n/g, ' ')) {
        if (ch === '|') { if (slashes % 2 === 0) output += '\\'; }
        output += ch;
        slashes = ch === '\\' ? slashes + 1 : 0;
    }
    return output;
}

/** A top-level fenced block with explicit closing fence; edit its body, not delimiters. */
export function fencedCodeSpan(source: string, span: SourceSpan): SourceSpan | null {
    const raw = source.slice(span.start, span.end);
    const first = /^(\x60{3,}|~{3,})[^\r\n]*(\r\n|\r|\n)/.exec(raw);
    if (!first) return null;
    const closing = new RegExp('(?:\\r\\n|\\r|\\n)' + first[1][0] + '{' + first[1].length + ',}[ \t]*$').exec(raw);
    if (!closing || closing.index < first[0].length) return null;
    return {start: span.start + first[0].length, end: span.start + closing.index};
}

/** Only an unambiguous literal text node may become a source selection. */
export function literalSelection(source: string, span: SourceSpan, nodeText: string, start: number, end: number): SourceSpan | null {
    if (!nodeText || !Number.isInteger(start) || !Number.isInteger(end) || start < 0 || end < start || end > nodeText.length) return null;
    const raw = source.slice(span.start, span.end);
    // Entity/escape/link syntax may produce the same visible glyph from a different source span.
    if (/[&\\<\[]/.test(raw) && raw !== nodeText) return null;
    const at = raw.indexOf(nodeText);
    if (at < 0 || raw.indexOf(nodeText, at + 1) >= 0) return null;
    return {start: span.start + at + start, end: span.start + at + end};
}

/** DOM textarea offsets are LF-normalized, even when the stored note uses CRLF. */
export function textareaSelection(source: string, span: SourceSpan, start: number, end: number): SourceSpan | null {
    const offsets = [span.start];
    for (let i = span.start; i < span.end; i++) {
        if (source[i] === '\r' && source[i+1] === '\n') i++;
        offsets.push(i+1);
    }
    if (!Number.isInteger(start) || !Number.isInteger(end) || start < 0 || end < start || end >= offsets.length) return null;
    return {start: offsets[start], end: offsets[end]};
}

/** Top-level sanitized heading blocks only; code fences and nested headings are not sections. */
export function headingSections(blocks: readonly RenderedBlock[], collapsed: ReadonlySet<string>): {key:string|null; hidden:boolean; level:number}[] {
    const stack: {level:number; hidden:boolean}[] = [];
    const counts = new Map<string,number>();
    return blocks.map(block => {
        const level = Number(/^\s*<h([1-6])(?:\s[^>]*)?>/i.exec(block.html)?.[1] ?? 0);
        if (!level) return {key:null,hidden:stack.some(x=>x.hidden),level};
        while (stack.length && stack[stack.length-1].level >= level) stack.pop();
        const hidden = stack.some(x=>x.hidden);
        const count = (counts.get(block.html) ?? 0) + 1;
        counts.set(block.html,count);
        const key = `${count}:${block.html}`;
        stack.push({level,hidden:collapsed.has(key)});
        return {key,hidden,level};
    });
}
