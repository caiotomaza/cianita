<script setup lang="ts" generic="T extends string">
defineProps<{ label: string }>();
const order = defineModel<T>({ required: true });
</script>

<template>
    <label>Ordenar por
        <select v-model="order" :aria-label="label"><slot /></select>
    </label>
</template>
