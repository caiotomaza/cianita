<script setup lang="ts">
import AppButton from './AppButton.vue';
import type { Vault } from '../features/vaults/vault-access';
defineProps<{ groups: { owned: Vault[]; shared: Vault[] }; selected: number | null; busy: boolean }>();
defineEmits<{ select: [id: number]; create: []; refresh: [] }>();
</script>

<template>
    <aside class="vault-sidebar" aria-label="Cofres">
        <div class="section-heading"><span>Meus cofres · espaço pessoal</span><AppButton aria-label="Criar cofre" :disabled="busy" @click="$emit('create')">+</AppButton></div>
        <nav aria-label="Meus cofres" class="items">
            <button v-for="vault in groups.owned" :key="vault.id" :disabled="busy" :aria-current="selected === vault.id ? 'page' : undefined"
                :class="['item', { active: selected === vault.id }]" @click="$emit('select', vault.id)">{{ vault.name }}</button>
            <p v-if="!groups.owned.length && !busy" class="helper">Nenhum cofre próprio.</p>
        </nav>
        <div class="section-heading"><span>Compartilhados comigo</span></div>
        <nav aria-label="Compartilhados comigo" class="items">
            <button v-for="vault in groups.shared" :key="vault.id" :disabled="busy" :aria-current="selected === vault.id ? 'page' : undefined"
                :class="['item', { active: selected === vault.id }]" @click="$emit('select', vault.id)">
                {{ vault.name }} · {{ vault.access_origin === 'subtree' ? 'Acesso por pasta' : (vault.access_role === 'editor' ? 'Editor' : 'Leitor') + ' · ' + (vault.access_origin === 'grant' ? 'Concessão' : 'Direto') }}
            </button>
            <p v-if="!groups.shared.length && !busy" class="helper">Nenhum cofre compartilhado.</p>
        </nav>
        <AppButton :disabled="busy" @click="$emit('refresh')">Atualizar acessos</AppButton>
        <slot />
    </aside>
</template>
