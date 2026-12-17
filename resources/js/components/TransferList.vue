<script setup lang="ts">
import { computed, ref } from 'vue';
import AppIcon from './AppIcon.vue';
import AppButton from './AppButton.vue';
import SpaceOrder from './SpaceOrder.vue';
import type { ImportRow } from '../features/vaults/import-queue';
import { cancellable, compareTransfers, formatTransferSize, percent, transferType, type TransferOrder } from '../features/vaults/transfers';

const props = defineProps<{ rows: ImportRow[] }>();
const emit = defineEmits<{
    cancel: [ImportRow];
    menu: [MouseEvent | KeyboardEvent, ImportRow];
    copy: [ImportRow];
}>();
const order = ref<TransferOrder>('name');
const ascending = ref(true);
const selection = ref<string>();
const selected = computed(() => props.rows.find(row => row.operation === selection.value));
const sorted = computed(() => [...props.rows].sort((a, b) =>
    (ascending.value ? 1 : -1) * compareTransfers(a, b, order.value)));

function showMenu(event: MouseEvent | KeyboardEvent, row: ImportRow) {
    selection.value = row.operation;
    emit('menu', event, row);
}

function move(event: KeyboardEvent, delta: number) {
    const item = event.currentTarget as HTMLElement;
    const next = delta > 0 ? item.nextElementSibling : item.previousElementSibling;
    if (next instanceof HTMLElement && next.matches('article')) next.focus();
}

function phase(row: ImportRow) {
    if (row.status === 'done') return 'Concluído';
    if (row.status === 'cancelled') return 'Cancelado';
    if (row.status === 'failed') return 'Falha';
    if (row.archived) return 'Sem confirmação';
    if (row.status === 'queued') return 'Na fila';
    if (row.direction === 'Download') return row.detail === 'Baixando' ? 'Exportando' : 'Compactando';
    if (row.transfer != null) return 'Enviando';
    if (row.detail?.startsWith('Validando e gravando')) return 'Extraindo';
    return row.total !== null ? 'Gravando' : 'Preparando';
}

function progressText(row: ImportRow) {
    const value = percent(row);
    const count = row.total == null && !row.processed ? '' : ` - ${row.processed}/${row.total ?? '—'} arquivos`;
    return phase(row) + (value == null ? '' : ` ${value}%`) + count;
}

function progressLabel(row: ImportRow) {
    return progressText(row);
}
</script>

<template>
    <div v-if="selected" class="space-selection" aria-label="Ações da transferência">
        <AppButton class="icon-button" aria-label="Limpar seleção" @click="selection = undefined"><AppIcon name="close"/></AppButton>
        <span>1 item selecionado</span>
        <AppButton class="icon-button" title="Copiar nome" aria-label="Copiar nome" @click="emit('copy', selected)"><AppIcon name="copy"/></AppButton>
        <AppButton v-if="cancellable(selected)" @click="emit('cancel', selected)">Cancelar</AppButton>
    </div>
    <div v-else class="space-filters">
        <SpaceOrder v-model="order" label="Ordenar transferências">
            <option value="name">Nome</option><option value="type">Tipo</option>
            <option value="size">Tamanho</option><option value="progress">Progresso</option>
        </SpaceOrder>
        <AppButton class="icon-button" :aria-label="ascending ? 'Ordenar em ordem decrescente' : 'Ordenar em ordem crescente'"
            @click="ascending = !ascending">{{ ascending ? '↑' : '↓' }}</AppButton>
    </div>
    <div class="space-items space-items--list transfers" @keydown.esc="selection = undefined">
        <div class="space-table-header"><span>Nome</span><span>Tipo</span><span>Tamanho</span><span>Progresso</span><span>Ações</span></div>
        <article v-for="row in sorted" :key="row.operation" class="space-item" tabindex="0"
            :class="{ 'space-item--selected': selected === row }"
            @click="selection = row.operation" @keydown.space.self.prevent="selection = row.operation"
            @keydown.enter.self.prevent="selection = row.operation"
            @keydown.down.prevent="move($event, 1)" @keydown.up.prevent="move($event, -1)"
            @contextmenu.prevent="showMenu($event, row)" @keydown.shift.f10.prevent="showMenu($event, row)">
            <button class="space-item-name" type="button" :title="row.name" :aria-pressed="selected === row">
                <AppIcon :name="row.direction === 'Download' ? 'download' : 'upload'"/><span>{{ row.name }}</span>
            </button>
            <span class="transfer-meta">{{ transferType(row) }}</span>
            <span class="transfer-meta">{{ formatTransferSize(row.size) }}</span>
            <div class="transfer-progress">
                <span class="transfer-progress-text" :title="progressText(row)">{{ progressText(row) }}</span>
                <progress v-if="percent(row) != null || cancellable(row)" :value="percent(row)" max="100" :aria-label="progressText(row)"/>
            </div>
            <div class="space-item-actions">
                <AppButton v-if="cancellable(row)" class="icon-button space-quick" :aria-label="'Cancelar '+row.name" title="Cancelar" @click.stop="emit('cancel',row)"><AppIcon name="close"/></AppButton>
                <AppButton class="icon-button" :aria-label="'Mais ações de '+row.name" title="Mais ações" @click.stop="showMenu($event,row)"><AppIcon name="dots"/></AppButton>
            </div>
        </article>
    </div>
    <p v-if="!rows.length" class="helper">Nenhuma transferência registrada.</p>
</template>

<style scoped>
.transfers { overflow-x: auto; }
.transfers.space-items--list :is(.space-table-header, .space-item) {
    grid-template-columns: minmax(10rem, 1fr) minmax(6rem, .25fr) minmax(6rem, .22fr) minmax(9rem, .24fr) minmax(8rem, .37fr);
    gap: 12px;
    align-items: center;
    padding: 0 14px;
    min-width: 44rem;
}
.transfers .space-table-header span { display: block; }
.transfers .space-table-header span:last-child { text-align: right; }
.transfer-meta, .transfer-progress { color: var(--muted); font-size: .8125rem; white-space: nowrap; }
.transfer-progress { display: grid; gap: 2px; line-height: 1.25; }
.transfer-progress-text { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
progress { display: block; width: 100%; height: 5px; margin: 0; accent-color: var(--accent); }
.transfers .space-item { min-height: 48px; }
</style>
