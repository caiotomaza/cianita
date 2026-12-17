<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, onUpdated, ref, watch } from 'vue';
import AppIcon from './AppIcon.vue';
import { escapeCell, fencedCodeSpan, replaceSpan, sourceSpan, tableCellSpan, literalSelection, textareaSelection, headingSections, type RenderedBlock, type SourceSpan } from '../features/workspace/rendered-edit';

const props = defineProps<{ html: string; blocks?: RenderedBlock[]; source: string; editable: boolean; busy: boolean; spellcheck: boolean; menuOpen?: boolean }>();
const emit = defineEmits<{ change: [value: string]; editing: [active: boolean]; finish: []; follow: [event: MouseEvent]; menu: [event: MouseEvent | KeyboardEvent, span: SourceSpan | null, selected: string, literalOnly?: boolean] }>();
const active = ref<{ index: number; original: string; span: SourceSpan; text: string; cell: boolean; tag: string; code: boolean; codeHeight: number } | null>(null);
const root = ref<HTMLElement | null>(null);
const copyStatus = ref('');
const copyPrototype = ref<HTMLButtonElement | null>(null);
const cellTarget = ref<HTMLTableCellElement | null>(null);
let cellOriginal: HTMLElement | null = null;
const finishing = ref(false);
const collapsed = ref(new Set<string>());
const sections = computed(() => headingSections(props.blocks ?? [{html: props.html, range: null}], collapsed.value));
function toggleSection(index: number): void {
    const key = sections.value[index]?.key;
    if (!key || props.busy || active.value) return;
    const next = new Set(collapsed.value);
    if (next.has(key)) next.delete(key); else next.add(key);
    collapsed.value = next;
}
watch(() => props.menuOpen, open => { if (!open && active.value) finishOnBlur(); });

// Add an app-owned button to each sanitized pre, including nested callouts/lists.
// No user-provided HTML is interpreted as a control.
function decorateCode(): void {
    if (!root.value || !copyPrototype.value) return;
    for (const code of root.value.querySelectorAll<HTMLElement>('.md-source-content pre > code')) {
        const pre = code.parentElement!;
        if (pre.parentElement?.classList.contains('md-code-block')) continue;
        const wrapper = document.createElement('div');
        wrapper.className = 'md-code-block';
        pre.before(wrapper);
        wrapper.append(pre);
        const button = copyPrototype.value.cloneNode(true) as HTMLButtonElement;
        button.removeAttribute('hidden');
        button.addEventListener('click', event => {
            event.stopPropagation();
            void copy(code.textContent ?? '', button);
        });
        wrapper.append(button);
    }
}
onMounted(decorateCode);
onMounted(() => root.value?.addEventListener('cianita:expand-sections', expandSections));
function expandSections(): void { collapsed.value = new Set<string>(); }
onUpdated(decorateCode);
function reset(): void {
    if (cellOriginal) { cellOriginal.replaceWith(...Array.from(cellOriginal.childNodes)); cellOriginal = null; }
    cellTarget.value?.classList.remove('md-cell-editing');
    finishing.value = false;
    cellTarget.value = null;
    active.value = null;
}
watch(() => [props.html, props.blocks], reset, { flush: 'sync' });
watch(() => props.editable, value => { if (!value && active.value) { reset(); emit('editing', false); } });
watch(() => props.busy, value => { if (!value && active.value && !finishing.value && !root.value?.querySelector('.rendered-block-input:focus')) finishOnBlur(); });

async function start(index: number, event?: MouseEvent): Promise<void> {
    if (!props.editable || props.busy || active.value) return;
    const block = props.blocks?.[index];
    const target = event?.target instanceof Element ? event.target : null;
    if (target?.closest('[data-wikilink],[data-file-link],a,button') && event) return;
    if (event && window.getSelection()?.toString()) return;
    let span = block?.range ? sourceSpan(props.source, block.range) : null;
    let cell = false;
    let code = false;
    let codeHeight = 0;
    let tag = 'div';
    const content = root.value?.querySelector<HTMLElement>(`[data-rendered-block="${index}"]`);
    const element = content?.firstElementChild;
    if (element && /^(P|H[1-6])$/.test(element.tagName)) tag = element.tagName.toLowerCase();
    const td = target?.closest<HTMLTableCellElement>('td,th');
    if (!td && element?.querySelector('table')) return;
    if (td && block?.range) {
        const tr = td.parentElement as HTMLTableRowElement;
        const table = td.closest('table');
        if (table && tr) {
            const precise = tableCellSpan(props.source, block.range, tr.rowIndex, td.cellIndex, tr.cells.length);
            if (!precise) return;
            span = precise; cell = true; cellTarget.value = td; td.classList.add('md-cell-editing');
            cellOriginal = document.createElement('span');
            cellOriginal.hidden = true;
            cellOriginal.append(...Array.from(td.childNodes));
            td.append(cellOriginal);
        }
    }
    // Edit code content alone when the complete fenced block is verified.
    if (!cell && span && element?.classList.contains('md-code-block')) {
        const precise = fencedCodeSpan(props.source, span);
        if (precise) { span = precise; code = true; tag = 'div'; codeHeight = element.querySelector('pre')?.getBoundingClientRect().height ?? 0; }
    }
    // Only an empty document gets a whole-document input; ambiguous ranges use Origem.
    if (index === -1 && !props.source.trim()) span = { start: 0, end: props.source.length };
    if (!span) return;
    const text = props.source.slice(span.start, span.end).replace(/\r\n|\r/g, '\n');
    // Exact plain-text DOM offsets only; never infer offsets through formatted HTML.
    let caret = text.length;
    const selection = window.getSelection();
    if (event && selection?.isCollapsed && selection.anchorNode && content?.contains(selection.anchorNode) && selection.anchorNode.nodeType === Node.TEXT_NODE) {
        const exact = literalSelection(props.source, span, selection.anchorNode.textContent ?? '', selection.anchorOffset, selection.anchorOffset);
        if (exact) caret = props.source.slice(span.start,exact.start).replace(/\r\n|\r/g,'\n').length;
    }
    active.value = { index, original: props.source, span, text, cell, tag, code, codeHeight };
    emit('editing', true);
    await nextTick();
    const field = root.value?.querySelector<HTMLTextAreaElement>('.rendered-block-input');
    if (field) { resize(field); field.focus({preventScroll:true}); field.setSelectionRange(caret, caret); }
}
function resize(field: HTMLTextAreaElement): void {
    if (CSS.supports('field-sizing', 'content')) return;
    field.style.height = 'auto';
    field.style.height = `${field.scrollHeight}px`;
}
function update(event: Event): void {
    const edit = active.value;
    if ((event as InputEvent).isComposing) return;
    if (!edit || !props.editable || props.busy || finishing.value) return;
    const field = event.target as HTMLTextAreaElement;
    let value = field.value;
    if (edit.cell) {
        // Keep a cell on its own row and escape unescaped delimiters.
        value = escapeCell(value);
        if (field.value !== value) {
            const caret = field.selectionStart;
            const prefix = escapeCell(field.value.slice(0, caret));
            field.value = value;
            field.setSelectionRange(prefix.length, prefix.length);
        }
    }
    edit.text = value;
    resize(field);
    emit('change', replaceSpan(edit.original, edit.span, value));
}
function finish(): void {
    if (!active.value || props.busy || props.menuOpen || finishing.value) return;
    const changed = props.source !== active.value.original;
    if (!changed) { reset(); emit('editing', false); return; }
    // Keep the active text in place until a fresh authorized preview replaces it.
    finishing.value = true;
    emit('editing', false);
    emit('finish');
}
let blurTimer: number | undefined;
function finishOnBlur(): void {
    window.clearTimeout(blurTimer);
    blurTimer = window.setTimeout(() => {
        if (!root.value?.querySelector('.rendered-block-input:focus') && active.value && !props.busy && !props.menuOpen) finish();
    }, 120);
}
onBeforeUnmount(() => { root.value?.removeEventListener('cianita:expand-sections', expandSections); window.clearTimeout(blurTimer); reset(); });
function contextMenu(event: MouseEvent | KeyboardEvent): void {
    event.preventDefault();
    if (props.busy || finishing.value) return;
    const target = event.target instanceof Element ? event.target : null;
    const selected = window.getSelection();
    if (target instanceof HTMLTextAreaElement && active.value && root.value?.contains(target)) {
        const edit = active.value;
        const span = {start: edit.span.start, end: props.source.length - (edit.original.length - edit.span.end)};
        emit('menu', event, props.editable && !target.readOnly && !edit.cell ? textareaSelection(props.source, span, target.selectionStart, target.selectionEnd) : null, target.value.slice(target.selectionStart,target.selectionEnd), edit.code || edit.cell);
        return;
    }
    const selectionInside = selected?.anchorNode && selected.focusNode && root.value?.contains(selected.anchorNode) && root.value?.contains(selected.focusNode);
    const visible = selectionInside ? selected!.toString() : '';
    const content = target?.closest<HTMLElement>('[data-rendered-block]');
    const index = Number(content?.dataset.renderedBlock ?? -2);
    const block = props.blocks?.[index];
    let span: SourceSpan | null = null;
    // An edit in another block makes later server line ranges stale until refresh.
    if (props.editable && block?.range && content && (!active.value || active.value.original === props.source)) {
        const range = sourceSpan(props.source, block.range);
        if (range) {
            let node: Node | null = null, start = 0, end = 0;
            if (visible && selected?.rangeCount) {
                const domRange = selected.getRangeAt(0);
                if (domRange.startContainer === domRange.endContainer && content.contains(domRange.startContainer)) {
                    node = domRange.startContainer; start = domRange.startOffset; end = domRange.endOffset;
                }
            } else if (event instanceof MouseEvent) {
                const caret = document.caretRangeFromPoint?.(event.clientX,event.clientY);
                if (caret && content.contains(caret.startContainer)) { node = caret.startContainer; start = end = caret.startOffset; }
            }
            if (node?.nodeType === Node.TEXT_NODE && !node.parentElement?.closest('a,[data-wikilink],[data-file-link],button,pre,table')) {
                span = literalSelection(props.source, range, node.textContent ?? '', start, end);
            }
            // Keyboard or whitespace context can select the start of a verified block.
            if (!visible && !node && !target?.closest('a,button,pre,table')) span = {start:range.start,end:range.start};
        }
    }
    emit('menu',event,span,visible);
}
async function copy(value: string, button: HTMLButtonElement): Promise<void> {
    try { await navigator.clipboard.writeText(value); copyStatus.value = 'Código copiado.'; button.title = 'Código copiado'; button.setAttribute('data-copied','true'); button.setAttribute('aria-label','Código copiado'); window.setTimeout(()=>{button.title='Copiar código'; button.setAttribute('aria-label','Copiar código'); button.removeAttribute('data-copied');}, 1500); }
    catch { copyStatus.value = 'Não foi possível copiar. Selecione o código manualmente.'; button.title = copyStatus.value; button.setAttribute('aria-label',copyStatus.value); }
}
function copyActive(event: MouseEvent): void {
    if (active.value?.code && event.currentTarget instanceof HTMLButtonElement) void copy(active.value.text + '\n', event.currentTarget);
}
function clickBlock(index: number, event: MouseEvent): void {
    const target = event.target instanceof Element ? event.target : null;
    if (target?.closest('[data-wikilink],[data-file-link],a')) { emit('follow', event); return; }
    if (active.value) {
        const unchanged = props.source === active.value.original;
        finish();
        if (!unchanged || active.value) return;
    }
    void start(index, event);
}
</script>

<template>
    <div ref="root" class="markdown-rendered rendered-note" @contextmenu="contextMenu" @keydown.shift.f10.prevent="contextMenu">
        <span class="code-copy-template" hidden><button ref="copyPrototype" type="button" class="icon-button md-copy-code" aria-label="Copiar código" title="Copiar código"><AppIcon name="copy"/></button></span>
        <div v-if="active && active.index === -1" class="rendered-block-edit">
            <textarea class="rendered-block-input" rows="1" aria-label="Editar Markdown da nota" :value="active.text" :readonly="busy || finishing || !editable" :spellcheck="spellcheck" @input="update" @compositionend="update" @blur="finishOnBlur" @keydown.ctrl.enter.prevent="finish" @keydown.meta.enter.prevent="finish"/>
        </div>
        <template v-else>
            <div v-for="(block, index) in (blocks ?? [{html, range:null}])" :key="index" class="md-source-block" v-show="!sections[index]?.hidden" :class="{'md-source-editable':editable && !!block.range}">
                <button v-if="sections[index]?.key && !(active && active.index === index)" type="button" class="md-heading-fold icon-button" :aria-expanded="!collapsed.has(sections[index].key ?? '')" :aria-label="collapsed.has(sections[index].key ?? '') ? 'Expandir seção' : 'Recolher seção'" :disabled="busy || !!active" @click="toggleSection(index)"><AppIcon name="chevron" :class="{'md-fold-open':!collapsed.has(sections[index].key ?? '')}"/></button>
                <div v-if="active && active.index === index && !active.cell && active.code" class="md-code-block">
                    <pre class="md-code-edit" :style="{minHeight: active.text === active.original.slice(active.span.start,active.span.end).replace(/\r\n|\r/g, '\n') ? active.codeHeight+'px' : undefined}"><textarea class="rendered-block-input" rows="1" aria-label="Editar código" :value="active.text" :readonly="busy || finishing || !editable" :spellcheck="false" @input="update" @compositionend="update" @blur="finishOnBlur" @keydown.ctrl.enter.prevent="finish" @keydown.meta.enter.prevent="finish"/></pre>
                    <button type="button" class="icon-button md-copy-code" aria-label="Copiar código" title="Copiar código" @mousedown.prevent @click="copyActive"><AppIcon name="copy"/></button>
                </div>
                <component v-else-if="active && active.index === index && !active.cell" :is="active.tag" class="rendered-block-edit">
                    <textarea class="rendered-block-input" aria-label="Editar trecho Markdown" rows="1" :value="active.text" :readonly="busy || finishing || !editable" :spellcheck="spellcheck" @input="update" @compositionend="update" @blur="finishOnBlur" @keydown.ctrl.enter.prevent="finish" @keydown.meta.enter.prevent="finish"/>
                </component>
                <template v-else>
                    <div class="md-source-content" :data-rendered-block="index" :tabindex="editable && block.range ? 0 : undefined" :aria-label="editable && block.range ? 'Trecho editável; Enter para editar' : undefined" @keydown.enter.self.prevent="start(index)" @click="clickBlock(index, $event)" v-html="block.html"/>
                    <template v-if="active && active.index === index && active.cell && cellTarget">
                        <Teleport :to="cellTarget"><textarea class="rendered-block-input md-cell-input" aria-label="Editar célula da tabela" rows="1" :value="active.text" :readonly="busy || finishing || !editable" :spellcheck="spellcheck" @input="update" @compositionend="update" @blur="finishOnBlur" @keydown.ctrl.enter.prevent="finish" @keydown.meta.enter.prevent="finish" @keydown.enter.prevent="finish" @click.stop/></Teleport>
                    </template>
                </template>
            </div>
            <button v-if="editable && !active && !source.trim()" type="button" class="rendered-empty" :disabled="busy" @click="start(-1)">Comece a escrever…</button>
        </template>
        <span class="sr-only rendered-copy-status" role="status">{{ copyStatus }}</span>
    </div>
</template>
