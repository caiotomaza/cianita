<script setup lang="ts">
import { ref, onMounted } from 'vue';
import AppButton from './AppButton.vue';
import { settings, failure } from '../features/preferences/settings';
type Config = { sender: string | null; enabled: boolean; configured: boolean };
const config = ref<Config | null>(null);
const appPassword = ref(''),
    password = ref(''),
    busy = ref(false),
    error = ref(''),
    notice = ref('');
async function run(action: 'read' | 'save' | 'test') {
    if (busy.value) return;
    busy.value = true;
    error.value = notice.value = '';
    try {
        if (action === 'test') {
            const result = await settings<{ mail: string }>('settings/mail/test', 'POST');
            if (result.mail === 'sent') notice.value = 'O Gmail aceitou o envio para o e-mail da sua conta.';
            else
                error.value =
                    'Envio indisponível. Confira a senha de app, a configuração salva e a conexão com o Gmail.';
        } else if (action === 'save' && config.value) {
            const { sender, enabled } = config.value;
            config.value = await settings<Config>('settings/mail', 'PUT', {
                sender,
                enabled,
                app_password: appPassword.value,
                current_password: password.value,
            });

            notice.value = 'Configuração salva.';
        } else config.value = await settings<Config>('settings/mail');
    } catch (e) {
        error.value = failure(e);
    } finally {
        busy.value = false;
        password.value = appPassword.value = '';
    }
}
onMounted(() => run('read'));
</script>
<template>
    <div class="identity-panel">
        <form class="identity-form mail-config" v-if="config" @submit.prevent="run('save')">
            <h4>Envio pelo Gmail</h4>
            <label class="check-line"
                ><input v-model="config.enabled" type="checkbox" /> Enviar avisos de troca de senha</label
            >
            <label
                >Conta Google<input
                    v-model.trim="config.sender"
                    type="email"
                    autocomplete="off"
                    :required="config.enabled"
                    maxlength="255"
                    placeholder="nome@gmail.com"
            /></label>
            <label
                >Senha de app do Google<input
                    v-model="appPassword"
                    type="password"
                    autocomplete="new-password"
                    maxlength="32"
                    :placeholder="config.configured ? 'Senha salva · deixe em branco para manter' : '16 caracteres'"
            /></label>
            <p class="helper">
                Use uma
                <a
                    href="https://support.google.com/accounts/answer/185833?hl=pt-BR"
                    target="_blank"
                    rel="noopener noreferrer"
                    >senha de app</a
                >
                com a verificação em duas etapas. Nunca digite a senha da sua conta Google. O envio usa smtp.gmail.com
                com TLS na porta 465.
            </p>
            <label
                >Confirme sua senha da Cianita<input
                    type="password"
                    autocomplete="current-password"
                    v-model="password"
                    required
            /></label>
            <div class="identity-actions">
                <AppButton :disabled="busy || !config.enabled || !config.configured" @click="run('test')"
                    >Testar envio salvo</AppButton
                >
                <AppButton :disabled="busy" variant="primary" type="submit">Salvar</AppButton>
            </div>
        </form>
        <p v-if="busy" role="status">Aguarde…</p>
        <p v-if="notice" role="status">{{ notice }}</p>
        <p v-if="error" class="error" role="alert">{{ error }}</p>
    </div>
</template>
