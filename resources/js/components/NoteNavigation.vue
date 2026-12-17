<script setup lang="ts">
import { computed } from 'vue';
import AppButton from './AppButton.vue';
import AppIcon from './AppIcon.vue';
import { filterNoteTitles, type NoteEntry } from '../features/workspace/workspace-ui';
const props = defineProps<{ notes: NoteEntry[]; vaultId: number | null; selected: string | null; busy: boolean; canEdit: boolean }>();
const filter = defineModel<string>('filter', { required: true });
defineEmits<{ select: [id: string]; create: [] }>();
const matching = computed(() => filterNoteTitles(props.vaultId, props.notes, filter.value));
</script>

<template>
    <aside class="notes-sidebar" aria-label="Notas do cofre">
        <div class="section-heading"><span>Notas</span><AppButton aria-label="Nova nota" :disabled="busy || !canEdit" @click="$emit('create')"><AppIcon name="plus" /></AppButton></div>
        <label v-if="vaultId !== null" class="filter-label">Filtrar títulos
            <input v-model="filter" type="search" :disabled="busy" autocomplete="off" placeholder="Título da nota">
        </label>
        <p v-if="busy" class="helper">Aguarde a operação atual.</p>
        <p v-else-if="vaultId === null" class="helper">Selecione um cofre para começar.</p>
        <p v-else-if="!matching.length" class="helper">{{ filter ? 'Nenhum título encontrado.' : 'Este cofre ainda não tem notas.' }}</p>
        <nav v-if="matching.length" aria-label="Notas" class="items">
            <button v-for="note in matching" :key="note.id" :disabled="busy" :aria-current="selected === note.id ? 'page' : undefined"
                :class="['item', { active: selected === note.id }]" @click="$emit('select', note.id)"><AppIcon name="note" /><span class="item-label">{{ note.title }}</span></button>
        </nav>
        <div v-if="vaultId !== null" class="note-tools"><slot /></div>
    </aside>
</template>
