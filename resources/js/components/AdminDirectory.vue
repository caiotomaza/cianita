<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { settings, meta, failure } from '../features/preferences/settings';
import AppButton from './AppButton.vue';
import AppIcon from './AppIcon.vue';

type Account = {
    id: number;
    name: string;
    username: string | null;
    email: string;
    is_instance_admin: boolean;
    is_active: boolean;
    last_login_at: string | null;
    has_avatar: boolean;
    storage_limit_bytes: number;
    storage_used_bytes: number;
};
type Group = { id: number; name: string; archived_at: string | null };
type Member = { group_id: number; user_id: number; role: 'owner' | 'manager' | 'member'; co_admin: boolean };
type Directory = { users: Account[]; groups: Group[]; members: Member[] };
type Sort = 'name' | 'username' | 'role' | 'last_login_at' | 'quota' | 'usage';
type Action = 'reset' | 'codes' | 'delete' | 'reactivate' | 'deactivate';
const props = defineProps<{ page: string }>();
const emit = defineEmits<{ refresh: [] }>();
const directory = ref<Directory>({ users: [], groups: [], members: [] });
const editingOpen = ref(false);
const selected = ref<Account | null>(null);
const groupId = ref(0),
    groupName = ref(''),
    candidate = ref(0);
const editing = ref<{ name: string; username: string; email: string; storage_limit_bytes: string }>({
    name: '', username: '', email: '', storage_limit_bytes: '',
});
const dialog = ref<HTMLDialogElement>(),
    search = ref('');
const busy = ref(false),
    error = ref(''),
    notice = ref(''),
    temporary = ref('');
const sort = ref<Sort>('name'),
    direction = ref(1);
const question = ref<Action | null>(null);
const from = ref(0),
    to = ref(0);
const sources = computed(() =>
    directory.value.groups.filter((g) => !g.archived_at && selected.value && membership(g.id, selected.value.id)),
);
const destinations = computed(() =>
    directory.value.groups.filter((g) => !g.archived_at && selected.value && !membership(g.id, selected.value.id)),
);
function move() {
    if (
        !selected.value ||
        !from.value ||
        !to.value ||
        !window.confirm('Mover esta conta? Ela sairá do grupo de origem e entrará como membro no grupo de destino.')
    )
        return;
    void run(async () => {
        await settings('settings/accounts/' + selected.value!.id + '/move', 'POST', {
            from: from.value,
            to: to.value,
        });
        notice.value = 'Participação transferida.';
        await load();
    });
}
const me = Number(meta('account'));
const role = (user: Account) => (user.is_instance_admin ? 'Administrador' : 'Comum');
const last = (user: Account) =>
    user.last_login_at
        ? new Date(user.last_login_at).toLocaleString('pt-BR', { dateStyle: 'short', timeStyle: 'short' })
        : 'Sem registro';
const actions = {
    reset: 'Solicitar troca de senha',
    codes: 'Solicitar novos códigos',
    delete: 'Excluir conta',
    reactivate: 'Reativar conta',
    deactivate: 'Desativar conta',
};
const descriptions = {
    reset: 'A pessoa precisará trocar a senha para continuar. Se o envio estiver ativo, ela receberá um aviso por e-mail.',
    codes: 'Apenas o titular verá os novos códigos. Os anteriores serão invalidados quando os novos forem emitidos.',
    deactivate: 'O acesso será revogado, incluindo vínculos com grupos. A reativação não restaura esses vínculos.',
    reactivate: 'A conta poderá entrar novamente, sem recuperar vínculos encerrados.',
    delete: 'A conta sairá da lista e perderá o acesso. A autoria e os dados serão preservados. Não há restauração por esta tela.',
};
const columns = [
    { key: 'name', label: 'Nome' },
    { key: 'username', label: 'Nome de usuário' },
    { key: 'role', label: 'Cargo' },
    { key: 'last_login_at', label: 'Último acesso' },
    { key: 'quota', label: 'Cota (GB)' },
    { key: 'usage', label: 'Consumo' },
] as const;
const accounts = computed(() =>
    directory.value.users
        .filter((user) =>
            [user.name, user.username, user.email]
                .join(' ')
                .toLocaleLowerCase('pt-BR')
                .includes(search.value.trim().toLocaleLowerCase('pt-BR')),
        )
        .sort((a, b) => {
            const key = sort.value;
            if (key === 'quota') return direction.value * (a.storage_limit_bytes - b.storage_limit_bytes);
            if (key === 'usage') return direction.value * (a.storage_used_bytes - b.storage_used_bytes);
            const aValue = (user: Account) => {
                if (key === 'role') return role(user);
                return String(user[key] || '');
            };
            return direction.value * aValue(a).localeCompare(aValue(b), 'pt-BR', { sensitivity: 'base' });
        }),
);
function formatSize(bytes: number): string {
    if (!Number.isFinite(bytes) || bytes < 0) return '—';
    const gb = bytes >= 1_000_000_000;
    const amount = bytes / (gb ? 1_000_000_000 : 1_000_000);
    const digits = amount > 0 && amount < 1 ? Math.min(6, 1 - Math.floor(Math.log10(amount))) : 2;
    return amount.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: digits })
        + (gb ? ' GB' : ' MB');
}
function order(key: Sort) {
    direction.value = sort.value === key ? -direction.value : 1;
    sort.value = key;
}
const group = computed(() => directory.value.groups.find((g) => g.id === groupId.value));
const membership = (gid: number, uid: number) =>
    directory.value.members.find((m) => m.group_id === gid && m.user_id === uid);
const members = computed(() => directory.value.users.filter((u) => membership(groupId.value, u.id)));
const available = computed(() =>
    directory.value.users.filter((u) => u.is_active && !membership(groupId.value, u.id)),
);
function chooseGroup(id: number) {
    groupId.value = id;
    groupName.value = group.value?.name || '';
    candidate.value = 0;
}
function title(m?: Member) {
    if (!m) return 'Fora do grupo';
    return m.role === 'owner'
        ? 'Administrador titular'
        : m.co_admin
          ? 'Administrador'
          : m.role === 'manager'
            ? 'Gestor'
            : 'Membro';
}
async function load() {
    directory.value = await settings<Directory>('settings/directory');
    selected.value = directory.value.users.find((user) => user.id === selected.value?.id) ?? null;
    from.value = to.value = 0;
    chooseGroup(group.value?.id ?? directory.value.groups[0]?.id ?? 0);
}
async function run(work: () => Promise<void>) {
    if (busy.value) return;
    busy.value = true;
    notice.value = error.value = '';
    try {
        await work();
    } catch (e) {
        error.value = failure(e);
    } finally {
        busy.value = false;
    }
}
function edit(user: Account | null) {
    if (busy.value) return;
    from.value = to.value = 0;
    selected.value = user;
    editing.value = {
        name: user?.name ?? '',
        username: user?.username ?? '',
        email: user?.email ?? '',
        storage_limit_bytes: user && user.storage_limit_bytes > 0
            ? String(user.storage_limit_bytes / 1_000_000_000)
            : '',
    };
    notice.value = error.value = temporary.value = '';
    question.value = null;
    editingOpen.value = true;
    dialog.value?.showModal();
}
function save() {
    void run(async () => {
        const id = selected.value?.id;
        const storageLimitGb = Number(editing.value.storage_limit_bytes);
        const storageLimitBytes = Number.isFinite(storageLimitGb) && storageLimitGb > 0
            ? Math.floor(storageLimitGb * 1_000_000_000)
            : null;
        const result = await settings<{ temporary?: string }>(
            'settings/accounts' + (id ? '/' + id : ''),
            id ? 'PUT' : 'POST',
            { ...editing.value, storage_limit_bytes: storageLimitBytes },
        );
        temporary.value = result.temporary ?? '';
        if (!temporary.value) dialog.value?.close();
        notice.value = id ? 'Conta atualizada.' : 'Conta criada.';
        await load();
    });
}
function action(kind: Action) {
    void run(async () => {
        const id = selected.value!.id;
        const result = await settings<{ mail: string }>('settings/accounts/' + id + '/' + kind, 'POST', {
            confirm: true,
        });
        question.value = null;
        notice.value =
            kind === 'reset'
                ? 'Troca solicitada. ' +
                  (result.mail === 'sent'
                      ? 'Aviso aceito pelo servidor de e-mail.'
                      : result.mail === 'failed'
                        ? 'Falha no envio do aviso.'
                        : 'Envio de e-mail desativado.')
                : kind === 'codes'
                  ? 'Solicitação enviada ao titular.'
                  : 'Conta atualizada.';
        if (kind === 'delete') dialog.value?.close();
        emit('refresh');
        await load();
    });
}
function updateGroup(gid: number, data: object) {
    void run(async () => {
        await settings('settings/groups/' + gid, 'PUT', data);
        notice.value = 'Grupo atualizado.';
        await load();
    });
}
function assign(gid: number, uid: number, value: string) {
    if (!uid || !value) return;
    if (
        value === 'transfer' &&
        !window.confirm('Transferir a titularidade para esta pessoa? O titular atual se tornará membro.')
    )
        return;
    if (value === 'remove' && !window.confirm('Remover esta pessoa do grupo?')) return;
    updateGroup(gid, { user_id: uid, role: value });
}
function createGroup() {
    void run(async () => {
        const result = await settings<{ data: { id: number } }>('groups', 'POST', { name: newGroup.value });
        newGroup.value = '';
        await load();
        chooseGroup(result.data.id);
        notice.value = 'Grupo criado.';
    });
}
const newGroup = ref('');
onMounted(() => run(load));
</script>

<template>
    <div class="identity-panel">
        <div v-if="!editingOpen" aria-live="polite">
            <p v-if="error" class="error" role="alert">
                {{ error }} <AppButton @click="run(load)">Atualizar</AppButton>
            </p>
            <p v-else-if="notice" role="status">{{ notice }}</p>
        </div>
        <template v-if="props.page === 'Contas'">
            <div class="directory-toolbar">
                <div v-if="!selected" class="identity-tools">
                    <input
                        type="search"
                        v-model="search"
                        placeholder="Pesquisar contas"
                        aria-label="Pesquisar contas"
                        @input="selected = null"
                    />
                    <AppButton :disabled="busy" @click="run(load)" aria-label="Atualizar contas"
                        ><AppIcon name="refresh"
                    /></AppButton>
                    <AppButton variant="primary" :disabled="busy" @click="edit(null)"
                        ><AppIcon name="plus" /> Nova conta</AppButton
                    >
                    <label class="space-filters-label">Ordenar por
                        <select v-model="sort" aria-label="Ordenar contas">
                            <option v-for="col in columns" :key="col.key" :value="col.key">{{ col.label }}</option>
                        </select>
                    </label>
                    <AppButton class="icon-button" :aria-label="direction === 1 ? 'Ordenar em ordem decrescente' : 'Ordenar em ordem crescente'" @click="order(sort)">
                        {{ direction === 1 ? '↑' : '↓' }}
                    </AppButton>
                </div>
                <div v-else class="space-selection identity-tools">
                    <AppButton aria-label="Limpar seleção" @click="selected = null"
                        ><AppIcon name="close"
                    /></AppButton>
                    <span class="selection-label">{{ selected.name }}</span>
                    <AppButton @click="edit(selected)"><AppIcon name="edit" /> Editar</AppButton>
                    <AppButton
                        v-if="selected.is_active"
                        @click="
                            edit(selected);
                            question = 'reset';
                        "
                        ><AppIcon name="lock" /> Solicitar troca</AppButton
                    >
                </div>
            </div>
            <div class="directory-scroll" tabindex="0" role="region" aria-label="Contas">
                <table class="account-list">
                    <thead>
                        <tr>
                            <th
                                v-for="col in columns"
                                scope="col"
                                :key="col.key"
                                :aria-sort="
                                    sort === col.key ? (direction === 1 ? 'ascending' : 'descending') : 'none'
                                "
                            >
                                <button @click="order(col.key)">
                                    {{ col.label }} {{ sort === col.key ? (direction === 1 ? '↑' : '↓') : '' }}
                                </button>
                            </th>
                            <th scope="col">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="user in accounts"
                            :key="user.id"
                            class="space-item"
                            :class="{ 'space-item--selected': selected?.id === user.id }"
                            tabindex="0"
                            :aria-selected="selected?.id === user.id"
                            @click="selected = user"
                            @dblclick="edit(user)"
                            @keydown.enter.self.prevent="edit(user)"
                            @keydown.space.self.prevent="selected = user"
                        >
                            <td>
                                <div class="user-cell">
                                    <span class="space-avatar" aria-hidden="true"
                                        >{{ user.name[0]?.toUpperCase()
                                        }}<img
                                            v-if="user.has_avatar"
                                            alt=""
                                            :src="'/api/settings/avatar/' + user.id"
                                            @error="user.has_avatar = false"
                                    /></span>
                                    <strong>{{ user.name }}</strong>
                                </div>
                            </td>
                            <td>{{ user.username || '—' }}</td>
                            <td>
                                <span class="role-chip">{{ role(user) }}</span>
                            </td>
                            <td>{{ last(user) }}</td>
                            <td>{{ user.storage_limit_bytes > 0 ? (user.storage_limit_bytes / 1_000_000_000).toLocaleString('pt-BR', { maximumFractionDigits: 0 }) + ' GB' : 'Ilimitado' }}</td>
                            <td>{{ formatSize(user.storage_used_bytes) }}</td>
                            <td>
                                <div class="space-item-actions">
                                    <AppButton
                                        class="icon-button space-quick"
                                        v-if="user.is_active"
                                        :aria-label="'Solicitar troca de senha de ' + user.name"
                                        title="Solicitar troca de senha"
                                        @click.stop="
                                            edit(user);
                                            question = 'reset';
                                        "
                                        ><AppIcon name="lock"
                                    /></AppButton>
                                    <AppButton
                                        class="icon-button"
                                        :aria-label="'Editar ' + user.name"
                                        title="Editar conta"
                                        @click.stop="edit(user)"
                                        ><AppIcon name="edit"
                                    /></AppButton>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-if="busy" role="status">Atualizando…</p>
            <p v-else-if="!accounts.length">Nenhuma conta encontrada.</p>
        </template>
        <template v-else>
            <form class="identity-tools" @submit.prevent="createGroup">
                <input
                    v-model.trim="newGroup"
                    placeholder="Nome do novo grupo"
                    aria-label="Nome do novo grupo"
                    required
                    maxlength="120"
                />
                <AppButton type="submit" :disabled="busy" variant="primary"
                    ><AppIcon name="plus" /> Criar grupo</AppButton
                >
            </form>
            <div class="group-directory">
                <nav aria-label="Todos os grupos">
                    <AppButton
                        v-for="g in directory.groups"
                        :key="g.id"
                        :aria-pressed="g.id === groupId"
                        @click="
                            chooseGroup(g.id);
                            notice = error = '';
                        "
                    >
                        <AppIcon name="users" /> {{ g.name }} {{ g.archived_at ? '· Arquivado' : '' }}
                    </AppButton>
                    <p v-if="!busy && !directory.groups.length">Ainda não há grupos.</p>
                </nav>
                <section v-if="group">
                    <form
                        v-if="!group.archived_at"
                        class="identity-tools"
                        @submit.prevent="updateGroup(group.id, { name: groupName })"
                    >
                        <input v-model.trim="groupName" required maxlength="120" aria-label="Nome do grupo" />
                        <AppButton :disabled="busy || groupName === group.name" type="submit">Renomear</AppButton>
                    </form>
                    <h4>{{ members.length }} participante(s)</h4>
                    <div v-for="user in members" :key="user.id" class="member-line">
                        <div>
                            {{ user.name }}<small>{{ title(membership(group.id, user.id)) }}</small>
                        </div>
                        <select
                            v-if="!group.archived_at"
                            :disabled="busy"
                            :aria-label="'Ações de ' + user.name"
                            @change="
                                assign(group.id, user.id, ($event.target as HTMLSelectElement).value);
                                ($event.target as HTMLSelectElement).value = '';
                            "
                        >
                            <option value="">Ações</option>
                            <option
                                v-if="
                                    membership(group.id, user.id)?.role !== 'owner' &&
                                    !membership(group.id, user.id)?.co_admin
                                "
                                value="admin"
                            >
                                Tornar administrador
                            </option>
                            <option v-if="membership(group.id, user.id)?.role !== 'member'" value="member">
                                Tornar membro
                            </option>
                            <option v-if="membership(group.id, user.id)?.role !== 'owner'" value="transfer">
                                Transferir titularidade
                            </option>
                            <option value="remove">Remover do grupo</option>
                        </select>
                    </div>
                    <form
                        v-if="!group.archived_at && available.length"
                        class="identity-tools"
                        @submit.prevent="assign(group.id, candidate, 'member')"
                    >
                        <select v-model="candidate" aria-label="Adicionar participante">
                            <option :value="0">Escolha uma conta</option>
                            <option v-for="user in available" :key="user.id" :value="user.id">
                                {{ user.name }} · {{ user.username || user.email }}
                            </option>
                        </select>
                        <AppButton type="submit" :disabled="busy || !candidate">Adicionar</AppButton>
                    </form>
                </section>
            </div>
        </template>

        <dialog
            v-if="page === 'Contas'"
            ref="dialog"
            class="identity-box"
            aria-labelledby="account-title"
            @cancel="busy && $event.preventDefault()"
            @close="
                editingOpen = false;
                temporary = '';
                question = null;
            "
        >
            <header>
                <h2 id="account-title">
                    {{ question ? actions[question] : selected ? 'Editar conta' : 'Nova conta' }}
                </h2>
                <AppButton class="icon-button" aria-label="Fechar conta" :disabled="busy" @click="dialog?.close()"
                    ><AppIcon name="close"
                /></AppButton>
            </header>
            <template v-if="temporary">
                <p>
                    Entregue esta senha inicial ao titular por um canal privado. Ela só aparece agora. A troca é
                    obrigatória no primeiro acesso.
                </p>
                <code class="temporary">{{ temporary }}</code>
            </template>
            <template v-else-if="question && selected">
                <strong>{{ selected.name }} · {{ selected.email }}</strong>
                <p>{{ descriptions[question] }}</p>
                <div class="identity-actions">
                    <AppButton
                        :disabled="busy"
                        @click="
                            question = null;
                            error = '';
                        "
                        >Cancelar</AppButton
                    >
                    <AppButton variant="primary" :disabled="busy" @click="action(question)">Confirmar</AppButton>
                </div>
            </template>
            <template v-else>
                <form class="identity-form" @submit.prevent="save">
                    <label>Nome de exibição<input v-model.trim="editing.name" required maxlength="255" /></label>
                    <label
                        >Nome de usuário<input
                            v-model.trim="editing.username"
                            required
                            maxlength="255"
                            autocomplete="off"
                    /></label>
                    <label>E-mail<input type="email" v-model.trim="editing.email" required maxlength="255" /></label>
                    <label>
                        Cota (GB)<input type="number" v-model.trim="editing.storage_limit_bytes" min="0" step="1"
                            placeholder="0 = ilimitado" maxlength="20" />
                        <span class="helper small">Inteiro positivo em GB. Zero = ilimitado.</span>
                    </label>
                    <div class="identity-actions">
                        <AppButton :disabled="busy" @click="dialog?.close()">Cancelar</AppButton>
                        <AppButton :disabled="busy" type="submit" variant="primary">{{
                            selected ? 'Salvar' : 'Criar conta'
                        }}</AppButton>
                    </div>
                </form>
                <template v-if="selected">
                    <h3>{{ role(selected) }} · {{ selected.is_active ? 'Ativa' : 'Inativa' }}</h3>
                    <div class="identity-tools" v-if="selected.is_active">
                        <AppButton @click="question = 'reset'">Solicitar troca de senha</AppButton>
                        <AppButton @click="question = 'codes'">Solicitar novos códigos</AppButton>
                    </div>
                    <details v-if="selected.is_active">
                        <summary>Participação em grupos</summary>
                        <p v-if="!directory.groups.length">Nenhum grupo cadastrado.</p>
                        <form
                            v-if="sources.length && destinations.length"
                            class="identity-tools"
                            @submit.prevent="move"
                        >
                            <select v-model="from" aria-label="Grupo de origem">
                                <option :value="0">Mover de…</option>
                                <option v-for="g in sources" :value="g.id" :key="g.id">{{ g.name }}</option>
                            </select>
                            <select v-model="to" aria-label="Grupo de destino">
                                <option :value="0">Para…</option>
                                <option v-for="g in destinations" :value="g.id" :key="g.id">{{ g.name }}</option>
                            </select>
                            <AppButton type="submit" :disabled="busy || !from || !to">Mover</AppButton>
                        </form>
                        <div v-for="g in directory.groups" :key="g.id" class="member-line">
                            <div>
                                {{ g.name }}<small>{{ title(membership(g.id, selected.id)) }}</small>
                            </div>
                            <AppButton
                                v-if="!g.archived_at"
                                :disabled="busy"
                                @click="
                                    assign(g.id, selected.id, membership(g.id, selected.id) ? 'remove' : 'member')
                                "
                                >{{ membership(g.id, selected.id) ? 'Remover' : 'Adicionar' }}</AppButton
                            >
                        </div>
                    </details>
                    <div v-if="selected.id !== me" class="identity-tools">
                        <AppButton @click="question = selected.is_active ? 'deactivate' : 'reactivate'">{{
                            selected.is_active ? 'Desativar' : 'Reativar'
                        }}</AppButton>
                        <AppButton class="menu-danger" @click="question = 'delete'">Excluir conta</AppButton>
                    </div>
                </template>
            </template>
            <div v-if="editingOpen">
                <p v-if="error" class="error" role="alert">{{ error }}</p>
                <p v-else-if="notice" role="status">{{ notice }}</p>
            </div>
        </dialog>
    </div>
</template>
