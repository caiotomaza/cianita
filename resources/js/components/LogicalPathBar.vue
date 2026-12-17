<script setup lang="ts">
import { nextTick, onUnmounted, ref, watch } from 'vue';
import AppIcon from './AppIcon.vue';
import { createNoticeTimer } from '../features/vaults/transient-notice';

const props = defineProps<{
    parts: string[];
    path: string | null;
    navigate: (path: string) => Promise<'opened' | 'invalid' | 'cancelled'>;
    disabled: boolean;
}>();
const pending = ref(false);
let mounted = true;
const editing = ref(false);
const value = ref('');
const notice = ref('');
const trigger = ref<HTMLButtonElement | null>(null);
const field = ref<HTMLInputElement | null>(null);
const timer = createNoticeTimer((fn, ms) => window.setTimeout(fn, ms), id => window.clearTimeout(id), 5_000);

function dismiss(): void { notice.value = ''; timer.clear(); }
function reset(): void { editing.value = false; value.value = ''; dismiss(); }
watch(() => props.path, reset);
onUnmounted(() => { mounted = false; timer.clear(); });

async function edit(): Promise<void> {
    if (props.disabled || props.path === null) return;
    dismiss();
    value.value = props.path;
    editing.value = true;
    await nextTick();
    field.value?.focus();
    field.value?.select();
}
function cancel(restoreFocus = false): void {
    editing.value = false;
    value.value = '';
    if (restoreFocus) { dismiss(); void nextTick().then(() => trigger.value?.focus()); }
}
async function submit(event: KeyboardEvent): Promise<void> {
    if (event.isComposing || event.keyCode === 229) return;
    if (event.key === 'Escape') { event.preventDefault(); event.stopPropagation(); if (!pending.value) cancel(true); return; }
    if (event.key !== 'Enter') return;
    event.preventDefault();
    if (props.disabled || pending.value) return;
    pending.value = true;
    dismiss();
    try {
        const result = await props.navigate(value.value);
        if (!mounted) return;
        if (result === 'invalid') {
            notice.value = 'Arquivo não encontrado ou indisponível.';
            timer.restart(dismiss);
            return;
        }
        if (result === 'opened') cancel(true);
    } finally { pending.value = false; }
}
</script>

<template>
    <div class="breadcrumb logical-path-bar">
        <input v-if="editing" ref="field" v-model="value" class="logical-path-input" type="text"
            aria-label="Caminho do arquivo" :aria-invalid="notice ? 'true' : undefined"
            autocomplete="off" spellcheck="false" autocapitalize="off" enterkeyhint="go"
            :readonly="disabled || pending" :aria-busy="pending" @keydown="submit" @blur="cancel()" @input="dismiss">
        <button v-else ref="trigger" type="button" class="logical-path-trigger" :disabled="disabled || path === null"
            aria-label="Editar ou copiar caminho do arquivo" :title="path ?? parts.join(' / ')" @click="edit">
            <template v-for="(part, index) in parts" :key="index">
                <span v-if="index" class="breadcrumb-separator" aria-hidden="true">/</span><span>{{ part }}</span>
            </template>
        </button>
        <div v-if="notice" class="logical-path-notice">
            <span role="alert">{{ notice }}</span>
            <button type="button" class="icon-button" aria-label="Fechar aviso" @click="dismiss"><AppIcon name="close"/></button>
        </div>
    </div>
</template>
