<script setup lang="ts">
withDefaults(defineProps<{ variant?: 'subtle' | 'primary'; type?: 'button' | 'submit'; disabled?: boolean }>(), {
    variant: 'subtle',
    type: 'button',
    disabled: false,
});
</script>

<template>
    <button :type="type" :class="'button-' + variant" :disabled="disabled"><slot /></button>
</template>
