<script setup lang="ts">
import AppIcon from './AppIcon.vue';
import { computed, ref } from 'vue';
import type { DocumentPreview } from '../features/workspace/document-preview';
const props = defineProps<{ title: string; size: number; url: string; preview?: DocumentPreview | null; removable?: boolean }>();
const emit = defineEmits<{ remove: [] }>();
const sectionIndex = ref(0);
const sections = computed(() => props.preview?.sections ?? []);
const section = computed(() => sections.value[sectionIndex.value]);
const sizeLabel = computed(() => new Intl.NumberFormat('pt-BR').format(props.size) + ' bytes');
</script>
<template>
    <article class="original-reader">
        <header class="original-header">
            <div><h1>{{ title }}</h1><p class="helper">Somente leitura · {{ sizeLabel }}</p></div>
            <div class="original-actions">
                <a class="original-action" :href="url" download><AppIcon name="download"/> Baixar original</a>
                <button v-if="removable" type="button" class="original-action" @click="emit('remove')"><AppIcon name="trash"/> Excluir</button>
            </div>
        </header>
        <img v-if="preview?.kind==='image'" class="original-image" :src="url+'?inline=1'" :alt="title">
        <div v-else-if="preview?.kind==='pdf'" class="original-fallback">
            <AppIcon name="read"/><p>Este PDF será aberto no leitor nativo do navegador, sem editar o original.</p>
            <a class="original-action" :href="url+'?inline=1'" target="_blank" rel="noopener noreferrer">Abrir PDF <AppIcon name="external"/></a>
        </div>
        <template v-else-if="section">
            <p v-if="preview?.office" class="helper">Prévia de conteúdo, sem execução de fórmulas ou macros. Layout, imagens, formatação e ordem de abas podem diferir do original.</p>
            <p v-if="preview?.truncated" class="helper" role="status">Prévia parcial. O arquivo completo está preservado.</p>
            <label v-if="sections.length>1">Seção <select v-model.number="sectionIndex"><option v-for="(item,i) in sections" :key="i" :value="i">{{ item.name }}</option></select></label>
            <div v-if="preview?.kind==='grid'" class="original-grid"><table><tbody><tr v-for="(row,i) in section.rows" :key="i"><td v-for="(cell,j) in row" :key="j">{{ cell }}</td></tr></tbody></table></div>
            <div v-else class="original-text"><p v-for="(row,i) in section.rows" :key="i">{{ row.join(' ') }}</p></div>
            <p v-if="!section.rows.length" class="helper">Nenhum texto extraível nesta seção.</p>
        </template>
        <div v-else class="original-fallback"><AppIcon name="note"/><p>Visualização não disponível para este formato ou arquivo. O original pode ser baixado.</p></div>
    </article>
</template>
