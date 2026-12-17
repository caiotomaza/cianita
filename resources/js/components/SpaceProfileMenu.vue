<script setup lang="ts">
import { nextTick, onMounted, onUnmounted, ref } from 'vue';
import AppIcon from './AppIcon.vue';

defineProps<{
    name: string;
    initials: string;
    avatarUrl: string | null;
    csrfToken: string;
    settingsDisabled: boolean;
    logoutDisabled: boolean;
    importActive: boolean;
}>();
const emit = defineEmits<{
    'avatar-error': [];
    settings: [];
    help: [];
    logout: [event: Event];
}>();

const open = ref(false);
const root = ref<HTMLElement | null>(null);
const trigger = ref<HTMLButtonElement | null>(null);
const panel = ref<HTMLElement | null>(null);

function close(restoreFocus = false): void {
    if (!open.value) return;
    open.value = false;
    if (restoreFocus) trigger.value?.focus({ preventScroll: true });
}

async function toggle(): Promise<void> {
    if (open.value) { close(true); return; }
    open.value = true;
    await nextTick();
    if (open.value) panel.value?.querySelector<HTMLButtonElement>('button:not(:disabled)')?.focus({ preventScroll: true });
}

function closeOnEscape(event: KeyboardEvent): void {
    if (!open.value) return;
    event.preventDefault();
    event.stopPropagation();
    close(true);
}

function focusOutside(event: FocusEvent): void {
    if (event.relatedTarget instanceof Node && !root.value?.contains(event.relatedTarget)) close();
}

function pointerOutside(event: Event): void {
    if (event.target instanceof Node && !root.value?.contains(event.target)) close();
}

function activate(action: 'settings' | 'help'): void {
    close(true);
    if (action === 'settings') emit('settings');
    else emit('help');
}

// O formulário mantém POST, CSRF e todas as guardas de saída do App.vue.
function logout(event: Event): void {
    emit('logout', event);
    if (!event.defaultPrevented) close(true);
}

onMounted(() => {
    document.addEventListener('pointerdown', pointerOutside, true);
    document.addEventListener('click', pointerOutside, true);
});
onUnmounted(() => {
    document.removeEventListener('pointerdown', pointerOutside, true);
    document.removeEventListener('click', pointerOutside, true);
});
</script>

<template>
    <div ref="root" class="space-profile" @focusout="focusOutside" @keydown.esc="closeOnEscape">
        <button ref="trigger" type="button" class="space-profile-trigger" :aria-label="'Menu da conta de ' + name"
            :aria-expanded="open" aria-controls="space-profile-actions" :title="name" @click="toggle">
            <span class="space-avatar" aria-hidden="true">{{ initials }}<img v-if="avatarUrl" :src="avatarUrl" alt="" @error="emit('avatar-error')"/></span>
            <span class="space-profile-name">{{ name }}</span>
            <AppIcon name="dots"/>
        </button>
        <div v-show="open" ref="panel" id="space-profile-actions" class="space-profile-actions" role="group" aria-label="Ações da conta">
            <button type="button" :disabled="settingsDisabled" @click="activate('settings')"><AppIcon name="settings"/> Configurações</button>
            <button type="button" @click="activate('help')"><AppIcon name="help"/> Ajuda e feedback</button>
            <form action="/logout" method="post" @submit="logout">
                <input type="hidden" name="_token" :value="csrfToken"/>
                <button type="submit" :disabled="logoutDisabled" :title="importActive ? 'Aguarde a fila de importação' : undefined"><AppIcon name="logout"/> Sair</button>
            </form>
        </div>
    </div>
</template>
