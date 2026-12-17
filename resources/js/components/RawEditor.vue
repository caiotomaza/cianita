<script setup lang="ts">
import {
  EditorView,
  lineNumbers,
  highlightActiveLine,
  highlightSpecialChars,
  keymap,
} from '@codemirror/view';
import { Compartment, Transaction, EditorState } from '@codemirror/state';
import { markdown } from '@codemirror/lang-markdown';
import { history, historyKeymap, indentWithTab, defaultKeymap } from '@codemirror/commands';
import { searchKeymap } from '@codemirror/search';
import { tags } from '@lezer/highlight';
import { syntaxHighlighting, HighlightStyle, indentOnInput } from '@codemirror/language';
import { onMounted, ref, watch, onUnmounted } from 'vue';

const props = defineProps<{
  value: string;
  readonly?: boolean;
  placeholder?: string;
}>();

const emit = defineEmits<{
  update: [string];
  focus: [];
  blur: [];
}>();

const editorRef = ref<HTMLDivElement | null>(null);
let view: EditorView | null = null;

const focused = ref(false);

const access = new Compartment();
const permissions = () => [EditorState.readOnly.of(!!props.readonly), EditorView.editable.of(!props.readonly)];
onMounted(createEditor);
watch(() => props.readonly, () => view?.dispatch({ effects: access.reconfigure(permissions()) }));

function createEditor(): void {
  const el = editorRef.value;
  if (!el || view !== null) return;

  const state = EditorState.create({
    doc: props.value || '',
    extensions: [
      EditorView.cspNonce.of(document.querySelector<HTMLMetaElement>('meta[name="editor-style-nonce"]')?.content ?? ''),
      access.of(permissions()), history(), syntaxHighlighting(HighlightStyle.define([
          {tag: tags.heading, fontWeight: 'bold', color: 'var(--raw-accent)'},
          {tag: [tags.processingInstruction, tags.link, tags.url, tags.list], color: 'var(--raw-accent)'},
          {tag: tags.strong, fontWeight: 'bold'},
          {tag: tags.emphasis, fontStyle: 'italic'},
          {tag: [tags.monospace, tags.quote], color: 'var(--raw-code)'},
      ])),
      lineNumbers(),
      highlightActiveLine(),
      highlightSpecialChars(),
      indentOnInput(),
      keymap.of([
        indentWithTab, ...historyKeymap, ...defaultKeymap,
        ...searchKeymap,
        {
          key: 'Mod-s',
          preventDefault: true,
          run: () => {
            emit('update', view!.state.doc.toString());
            return true;
          },
        },
      ]),
      markdown(),
      EditorView.updateListener.of((update) => {
        if (update.docChanged && !update.transactions.some(t => t.annotation(Transaction.remote))) {
          emit('update', update.state.doc.toString());
        }
        if (update.focusChanged) {
          focused.value = update.view.hasFocus;
          if (focused.value) emit('focus');
          else emit('blur');
        }
      }),
    ],
  });

  view = new EditorView({
    state,
    parent: el,
  });
}

function setValue(value: string): void {
  if (!view) return;
  const current = view.state.doc.toString();
  if (current !== value) {
    view.dispatch({
      annotations: [Transaction.remote.of(true), Transaction.addToHistory.of(false)],
      changes: { from: 0, to: current.length, insert: value },
    });
  }
}

function focusEditor(): void {
  if (view) view.focus();
}

function setSelectionRange(start: number, end: number): void {
  if (!view) return;
  view.dispatch({
    selection: { anchor: start, head: end },
  });
  view.focus();
}

watch(
  () => props.value,
  (value) => {
    setValue(value || '');
  },
);

onUnmounted(() => {
  if (view) {
    view.destroy();
    view = null;
  }
});

defineExpose({
  focus: focusEditor,
  setSelectionRange,
  get dom(): HTMLElement | null {
    return view?.scrollDOM ?? null;
  },
  get value(): string {
    return view ? view.state.doc.toString() : '';
  },
  get selectionStart(): number {
    return view ? view.state.selection.main.from : 0;
  },
  get selectionEnd(): number {
    return view ? view.state.selection.main.to : 0;
  },
  get readOnly(): boolean {
    return !!props.readonly;
  },
  get focused(): boolean {
    return focused.value;
  },
});
</script>

<template>
  <div ref="editorRef" class="raw-editor">
    <slot name="toolbar" />
  </div>
</template>

<style scoped>
[data-theme="dark"] .raw-editor { --raw-accent:#a7c8ff; --raw-code:#a6e4bc; }
.raw-editor { --raw-accent:#254d9c; --raw-code:#246241; width:100%; height:100%; min-width:0; min-height:0; overflow:hidden; color:var(--text); }
.raw-editor :deep(.cm-editor) { height:100%; font-size:14px; }
.raw-editor :deep(.cm-scroller) { overflow:auto; font:14px/1.6 Consolas,monospace; }
.raw-editor :deep(.cm-content) { padding:14px 0; caret-color:var(--text); }
.raw-editor :deep(.cm-gutters) { background:var(--active); color:var(--text); border:0; }
.raw-editor :deep(.cm-cursor) { border-left-color:var(--text); }
.raw-editor :deep(.cm-activeLine) { background:var(--active); }
</style>
