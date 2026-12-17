<script setup lang="ts">
import { computed } from 'vue';
import AppIcon from './AppIcon.vue';
import { propertyRows, type NoteFrontmatter } from '../features/workspace/note-properties';

const props = defineProps<{ frontmatter: NoteFrontmatter }>();
const rows = computed(() => propertyRows(props.frontmatter.properties ?? {}));
</script>
<template>
    <section class="note-properties" aria-label="Propriedades da nota">
        <h2>Propriedades</h2>
        <template v-if="frontmatter.properties !== null">
            <dl v-if="rows.length" class="note-property-list">
                <div v-for="row in rows" :key="row.key" class="note-property-row">
                    <dt><AppIcon :name="row.icon"/><span>{{ row.key }}</span></dt>
                    <dd v-if="row.values" class="note-property-values">
                        <span v-if="!row.values.length" class="note-property-empty">—</span>
                        <span v-for="(value, index) in row.values" :key="index" :class="['note-property-chip', { 'note-property-chip--tag': row.key === 'tags' }]">{{ value }}</span>
                    </dd>
                    <dd v-else><time v-if="row.date" :datetime="row.date">{{ row.text }}</time><span v-else>{{ row.text }}</span></dd>
                </div>
            </dl>
            <p v-else class="helper">Nenhuma propriedade definida.</p>
        </template>
        <details v-else class="note-property-fallback">
            <summary>Propriedades em formato não suportado</summary>
            <pre>{{ frontmatter.raw }}</pre>
            <p class="helper">O conteúdo original está preservado no modo Origem.</p>
        </details>
    </section>
</template>
