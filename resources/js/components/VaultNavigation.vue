<script setup lang="ts">
import AppButton from './AppButton.vue';
import AppIcon from './AppIcon.vue';
import type { Vault } from '../features/vaults/vault-access';
defineProps<{ groups: { owned: Vault[]; shared: Vault[] }; selected: number | null; busy: boolean }>();
defineEmits<{ select: [id: number]; create: []; refresh: [] }>();
</script>

<template>
    <aside class="vault-sidebar" aria-label="Cofres">
        <div class="section-heading"><span>Biblioteca</span><AppButton aria-label="Criar cofre" :disabled="busy" @click="$emit('create')"><AppIcon name="plus" /></AppButton></div>
        <p class="nav-caption">PESSOAL</p>
        <nav aria-label="Meus cofres" class="items">
            <button v-for="vault in groups.owned" :key="vault.id" :disabled="busy" :aria-current="selected === vault.id ? 'page' : undefined"
                :class="['item', { active: selected === vault.id }]" @click="$emit('select', vault.id)"><AppIcon name="vault" /><span class="item-label">{{ vault.name }}</span></button>
            <p v-if="!groups.owned.length && !busy" class="helper">Nenhum cofre próprio.</p>
        </nav>
        <p class="nav-caption">COMPARTILHADOS</p>
        <nav aria-label="Compartilhados comigo" class="items">
            <button v-for="vault in groups.shared" :key="vault.id" :disabled="busy" :aria-current="selected === vault.id ? 'page' : undefined"
                :class="['item', { active: selected === vault.id }]" @click="$emit('select', vault.id)">
                <AppIcon name="share" /><span class="item-label"><strong>{{ vault.name }}</strong><span class="item-meta">{{ vault.access_origin === 'subtree' ? 'Acesso por pasta' : (vault.access_role === 'editor' ? 'Editor' : 'Leitor') + ' · ' + (vault.access_origin === 'grant' ? 'Concessão' : 'Direto') }}</span></span>
            </button>
            <p v-if="!groups.shared.length && !busy" class="helper">Nenhum cofre compartilhado.</p>
        </nav>
        <AppButton class="refresh-access" :disabled="busy" @click="$emit('refresh')"><AppIcon name="refresh" /> Atualizar acessos</AppButton>
        <slot />
    </aside>
</template>
