<script setup lang="ts">
import { ref } from 'vue';
import AppIcon from './AppIcon.vue';
import AppButton from './AppButton.vue';
import { meta } from '../features/preferences/settings';
defineProps<{ revision: string }>();
defineEmits<{ close: [] }>();
const feedback = ref(false);
const admin: [string, string][] = JSON.parse(meta('help-admin') || '[]');
const questions = [
    [
        'Como criar uma pasta?',
        'Em Meu espaço, abra Novo → Criar pasta, digite o nome e confirme. Dentro do cofre, use a organização de arquivos para criar subpastas.',
    ],
    ['Como abrir um cofre?', 'Em Meu espaço, selecione o cofre e pressione Enter ou clique duas vezes no nome.'],
    [
        'Como salvar e consultar uma versão anterior?',
        'Use Ctrl+S para salvar. No menu da nota, abra o histórico de versão para consultar as revisões disponíveis.',
    ],
    [
        'Como acompanhar o tema do dispositivo?',
        'Em Configurações → Aparência, escolha Sistema. A Cianita acompanha as mudanças entre claro e escuro.',
    ],
    [
        'Como recuperar minha senha?',
        'Na tela de login, escolha Esqueci minha senha. Informe o e-mail e um código ainda não utilizado. Se perdeu todos, procure o responsável pela instância.',
    ],
    [
        'Onde encontro meus grupos?',
        'Em Meu espaço, abra Grupos e convites. Lá você encontra seus grupos e convites pendentes.',
    ],
];
</script>
<template>
    <header>
        <h2 id="help-title">Ajuda e feedback</h2>
        <AppButton class="icon-button" aria-label="Fechar ajuda" @click="$emit('close')"
            ><AppIcon name="close"
        /></AppButton>
    </header>
    <nav class="identity-tools" aria-label="Ajuda e feedback">
        <AppButton :aria-pressed="!feedback" @click="feedback = false">Ajuda</AppButton>
        <AppButton :aria-pressed="feedback" @click="feedback = true">Feedback</AppButton>
    </nav>
    <div v-if="feedback" class="feedback-links">
        <p>Conte o que aconteceu e como podemos melhorar. Remova dados pessoais, senhas e conteúdo dos cofres.</p>
        <a :href="'mailto:' + meta('feedback') + '?subject=Feedback%20Cianita'"
            >Enviar e-mail para {{ meta('feedback') }}</a
        >
        <a :href="meta('repo') + '/issues'" rel="noopener noreferrer" target="_blank"
            >Comentar em uma issue no GitHub ↗</a
        >
        <small>Os comentários no repositório podem ser públicos.</small>
    </div>
    <div v-else class="faq-body">
        <h3>Perguntas frequentes</h3>
        <details v-for="[q, a] in questions" :key="q">
            <summary>{{ q }}</summary>
            <p>{{ a }}</p>
        </details>
        <template v-if="admin.length">
            <h3>Ajuda para administradores</h3>
            <details v-for="[q, a] in admin" :key="q">
                <summary>{{ q }}</summary>
                <p>{{ a }}</p>
            </details>
        </template>
    </div>
    <footer class="identity-tools">
        <span>Cianita · {{ revision }} · AGPL-3.0-only</span>
        <div class="project-links">
            <a
                :href="meta('site')"
                target="_blank"
                rel="noopener noreferrer"
                aria-label="Site da Cianita (nova aba)"
                title="Site da Cianita"
            >
                <svg
                    class="app-icon"
                    viewBox="0 0 24 24"
                    width="18"
                    height="18"
                    preserveAspectRatio="xMidYMid meet"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                    focusable="false"
                >
                    <circle cx="12" cy="12" r="9" />
                    <path d="M3 12h18 M12 3c3 3 4.5 6 4.5 9s-1.5 6-4.5 9c-3-3-4.5-6-4.5-9S9 6 12 3z" />
                </svg>
            </a>
            <a
                :href="meta('repo')"
                target="_blank"
                rel="noopener noreferrer"
                aria-label="Repositório da Cianita no GitHub (nova aba)"
                title="GitHub"
            >
                <svg
                    class="app-icon"
                    viewBox="0 0 24 24"
                    width="18"
                    height="18"
                    preserveAspectRatio="xMidYMid meet"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                    focusable="false"
                >
                    <path
                        d="M8 20c0-2 0-3 1-4-4-1-6-3-6-6 0-2 .8-3.6 2-4.7-.2-1.4 0-2.5.5-3.3C7 2 8.6 3 9.5 4a10 10 0 0 1 5 0C15.4 3 17 2 18.5 2c.5.8.7 1.9.5 3.3A6 6 0 0 1 21 10c0 3-2 5-6 6 1 1 1 2 1 4v2 M8 20C5 20 5 17 3 17 M8 20v2"
                    />
                </svg>
            </a>
        </div>
    </footer>
</template>
