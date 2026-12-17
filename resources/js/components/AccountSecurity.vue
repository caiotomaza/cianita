<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue';
import { settings, meta, csrf, failure } from '../features/preferences/settings';
import AppButton from './AppButton.vue';
import AppIcon from './AppIcon.vue';

const emit = defineEmits<{ changed: [string]; locked: [boolean] }>();
type State = { required: boolean; pending: boolean; fresh: boolean; remaining: number };
const required = ref(meta('required') === '1');
const remaining = ref<number | null>(null);
const dialog = ref<HTMLDialogElement>();
const mode = ref<'password' | 'codes' | 'display'>('codes');
const codes = ref<string[]>([]);
const current = ref(''),
    password = ref(''),
    confirm = ref('');
const busy = ref(false),
    message = ref(''),
    error = ref('');
let timer = 0,
    checking = false,
    deferred = false,
    disposed = false;
function clear() {
    current.value = password.value = confirm.value = message.value = error.value = '';
    codes.value = [];
}
function open(next: 'password' | 'codes') {
    clear();
    mode.value = next;
    if (!dialog.value?.open) dialog.value?.showModal();
}
function close() {
    if (busy.value) return;
    if (required.value) {
        const form = document.createElement('form');
        form.action = '/logout';
        form.method = 'post';
        const token = document.createElement('input');
        token.type = 'hidden';
        token.name = '_token';
        token.value = csrf().content;
        form.append(token);
        document.body.append(form);
        form.submit();
        return;
    }
    deferred = mode.value === 'codes';
    dialog.value?.close();
    clear();
}
async function issue(fresh = false) {
    busy.value = true;
    error.value = '';
    try {
        const data = await settings<{ codes: string[] }>(
            'account/codes',
            'POST',
            fresh ? {} : { current_password: current.value },
        );
        if (disposed) return;
        clear();
        codes.value = data.codes;
        remaining.value = codes.value.length;
        mode.value = 'display';
        if (!dialog.value?.open) dialog.value?.showModal();
    } catch (e) {
        if (!dialog.value?.open) open('codes');
        error.value = failure(e);
    } finally {
        busy.value = false;
    }
}
async function submit() {
    if (busy.value) return;
    if (mode.value === 'codes') return issue();
    if (password.value !== confirm.value) {
        error.value = 'As senhas não coincidem.';
        return;
    }
    busy.value = true;
    try {
        const data = await settings<{ csrf: string }>('account/password', 'POST', {
            current_password: current.value,
            password: password.value,
            password_confirmation: confirm.value,
        });
        csrf().content = data.csrf;
        required.value = false;
        clear();
        dialog.value?.close();
        emit('changed', data.csrf);
        emit('locked', false);
    } catch (e) {
        error.value = failure(e);
    } finally {
        busy.value = false;
    }
    if (!required.value && !dialog.value?.open) void check();
}
async function check() {
    if (document.hidden || checking || busy.value || disposed) return;
    checking = true;
    try {
        const state = await settings<State>('account/state');
        if (disposed || busy.value) return;
        remaining.value = state.remaining;
        if (state.required && (!required.value || !dialog.value?.open)) {
            required.value = true;
            emit('locked', true);
            open('password');
        } else if (!state.required && state.pending && !deferred && !dialog.value?.open) {
            if (state.fresh) await issue(true);
            else open('codes');
        } else if (!state.pending) deferred = false;
    } catch {
        /* A próxima consulta tenta novamente. As rotas continuam protegidas. */
    } finally {
        checking = false;
    }
}
async function copy() {
    try {
        await navigator.clipboard.writeText(codes.value.join('\n'));
        message.value = 'Códigos copiados.';
    } catch {
        error.value = 'Selecione os códigos e copie manualmente.';
    }
}
function download() {
    const link = document.createElement('a');
    link.href = URL.createObjectURL(new Blob([codes.value.join('\r\n') + '\r\n'], { type: 'text/plain' }));
    link.download = 'cianita-codigos.txt';
    link.click();
    setTimeout(() => URL.revokeObjectURL(link.href), 1000);
}
onMounted(() => {
    if (required.value) open('password');
    void check();
    timer = window.setInterval(check, 15000);
    document.addEventListener('visibilitychange', check);
});
onUnmounted(() => {
    disposed = true;
    window.clearInterval(timer);
    document.removeEventListener('visibilitychange', check);
    clear();
});
defineExpose({ open, remaining, check });
</script>

<template>
    <dialog ref="dialog" class="identity-box" aria-labelledby="security-title" @cancel.prevent="close">
        <header>
            <h2 id="security-title">{{ mode === 'password' ? 'Alterar senha' : 'Códigos de recuperação' }}</h2>
            <AppButton class="icon-button" aria-label="Fechar" :disabled="busy" @click="close"
                ><AppIcon name="close"
            /></AppButton>
        </header>
        <template v-if="mode === 'display'">
            <p>
                Guarde os seis códigos em local seguro. Cada um funciona uma vez. Ao fechar, você não poderá
                consultá-los novamente.
            </p>
            <div class="recovery-list">
                <code v-for="code in codes" :key="code">{{ code }}</code>
            </div>
            <div class="identity-actions">
                <AppButton @click="download"><AppIcon name="download" /> Baixar .txt</AppButton
                ><AppButton variant="primary" @click="copy"><AppIcon name="copy" /> Copiar tudo</AppButton>
            </div>
        </template>
        <form v-else class="identity-form" @submit.prevent="submit">
            <p v-if="required">
                A administração solicitou uma troca de senha. Para continuar, escolha uma nova senha. Cancelar encerra
                a sessão.
            </p>
            <p v-else-if="mode === 'codes'">
                Confirme sua identidade para gerar seis códigos. Os códigos anteriores deixarão de funcionar.
            </p>
            <label
                >Senha atual<input v-model="current" type="password" autocomplete="current-password" required
            /></label>
            <template v-if="mode === 'password'">
                <label
                    >Nova senha (mínimo de 12 caracteres)<input
                        v-model="password"
                        type="password"
                        autocomplete="new-password"
                        required
                        minlength="12"
                        maxlength="72"
                /></label>
                <label
                    >Confirme a nova senha<input
                        v-model="confirm"
                        type="password"
                        autocomplete="new-password"
                        required
                        minlength="12"
                        maxlength="72"
                /></label>
            </template>
            <div class="identity-actions">
                <AppButton :disabled="busy" @click="close">Cancelar</AppButton>
                <AppButton variant="primary" type="submit" :disabled="busy">{{
                    mode === 'password' ? 'Salvar' : 'Gerar códigos'
                }}</AppButton>
            </div>
        </form>
        <p v-if="error" role="alert" class="error">{{ error }}</p>
        <p v-if="message" role="status">{{ message }}</p>
    </dialog>
</template>
