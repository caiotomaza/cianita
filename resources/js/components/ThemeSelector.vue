<script setup lang="ts">
import type { ThemePreference } from '../features/preferences/theme-preference';
defineProps<{ preference: ThemePreference; persistent: boolean }>();
defineEmits<{ change: [value: string] }>();
</script>

<template>
    <label class="theme-control">Tema
        <select :value="preference" @change="$emit('change', ($event.target as HTMLSelectElement).value)">
            <option value="system">Seguir sistema</option>
            <option value="light">Claro</option>
            <option value="dark">Escuro</option>
        </select>
    </label>
    <p v-if="!persistent" class="helper">Preferência disponível apenas nesta página.</p>
</template>
