<script setup lang="ts">
import { computed } from 'vue';
import AppButton from './AppButton.vue';
import AppIcon from './AppIcon.vue';
import { importRowProgress, type ImportRow } from '../features/vaults/import-queue';
const props = defineProps<{ rows: ImportRow[]; active: boolean; minimized: boolean; stopping: boolean }>();
const emit = defineEmits<{ toggle: []; close: []; cancel: [] }>();
const displayRows = computed(() => props.rows.map(row => ({ row, progress: importRowProgress(row) })));
const done = computed(() => props.rows.filter(row => row.status === 'done').length);
const pending = computed(() => props.rows.filter(row => row.status === 'queued' || row.status === 'running').length);
const title = computed(() => props.active ? (pending.value ? `Importando ${pending.value} de ${props.rows.length} itens` : 'Atualizando Meu espaço…') : done.value === props.rows.length ? (done.value === 1 ? '1 importação concluída' : `${done.value} importações concluídas`) : `${done.value} de ${props.rows.length} importações concluídas`);
</script>
<template>
    <aside class="import-panel" aria-label="Fila de importações">
        <header>
            <strong role="status">{{ title }}</strong>
            <AppButton class="icon-button" :aria-label="minimized?'Expandir importações':'Minimizar importações'" :aria-expanded="!minimized" aria-controls="import-details" @click="emit('toggle')"><AppIcon :name="minimized?'up':'down'"/></AppButton>
            <AppButton v-if="!active" class="icon-button" aria-label="Fechar importações" @click="emit('close')"><AppIcon name="close"/></AppButton>
        </header>
        <div v-show="!minimized" id="import-details">
            <div class="import-panel-summary" v-if="active"><span>{{ stopping?'Parando após a solicitação atual…':'Continue usando Meu espaço.' }}</span><AppButton :disabled="stopping||!pending" @click="emit('cancel')">Parar fila</AppButton></div>
            <ul class="import-panel-list">
                <li v-for="({row,progress},index) in displayRows" :key="index">
                    <AppIcon :name="row.status==='done'?'check':row.status==='failed'?'info':row.status==='cancelled'?'close':row.status==='running'?'upload':'folder'" :class="['import-state',row.status]"/>
                    <div class="import-row-body"><strong>{{ row.name }}</strong><span>{{ progress.text }}</span>
                        <progress v-if="row.status==='running' || (row.total!==null && row.total>0 && row.status!=='queued')" :value="progress.value" :max="progress.max" :aria-label="progress.label"/>
                    </div>
                </li>
            </ul>
        </div>
    </aside>
</template>
