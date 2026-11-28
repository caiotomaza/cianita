// Prova de conceito isolada. Não é autorização nem armazenamento durável.
export type DraftScope = Readonly<{ account: string; vault: number; note: string }>;
export type DraftText = Readonly<{ title: string; body: string }>;
export type DraftSnapshot = DraftText & Readonly<{ scope: DraftScope; version: number }>;
type Phase = 'clean' | 'dirty' | 'saving' | 'conflict' | 'uncertain' | 'comparing' | 'compared';
type Ticket = Readonly<{ kind: 'save' | 'compare'; scope: DraftScope; version: number; text: DraftText }>;

function sameScope(a: DraftScope, b: DraftScope): boolean {
    return a.account === b.account && a.vault === b.vault && a.note === b.note;
}
function validSnapshot(s: DraftSnapshot): boolean {
    return !!s && !!s.scope && typeof s.scope.account === 'string' && typeof s.scope.note === 'string' &&
        /^[1-9][0-9]*$/.test(s.scope.account) && Number.isSafeInteger(s.scope.vault) &&
        s.scope.vault > 0 && /^[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}$/.test(s.scope.note) &&
        Number.isSafeInteger(s.version) && s.version > 0 &&
        typeof s.title === 'string' && typeof s.body === 'string';
}
function textOf(s: DraftText): DraftText {
    return Object.freeze({ title: s.title, body: s.body });
}
function snapshotOf(s: DraftSnapshot): DraftSnapshot {
    return Object.freeze({ ...textOf(s), version: s.version, scope: Object.freeze({ ...s.scope }) });
}
function sameText(a: DraftText, b: DraftText): boolean {
    return a.title === b.title && a.body === b.body;
}

export class DraftCandidate {
    #base: DraftSnapshot | null = null;
    #draft: DraftText | null = null;
    #remote: DraftSnapshot | null = null;
    #ticket: Ticket | null = null;
    #editable = false;
    #phase: Phase = 'clean';

    get phase(): Phase { return this.#phase; }
    get local(): DraftText | null { return this.#draft; }
    get remote(): DraftSnapshot | null { return this.#remote; }

    open(snapshot: DraftSnapshot, editable: boolean): boolean {
        if (this.#phase !== 'clean' || this.#ticket || !validSnapshot(snapshot)) return false;
        this.#base = snapshotOf(snapshot);
        this.#draft = textOf(snapshot);
        this.#remote = null;
        this.#editable = editable;
        return true;
    }

    edit(text: DraftText): boolean {
        if (!text || typeof text.title !== 'string' || typeof text.body !== 'string' ||
            !this.#editable || !this.#base || this.#ticket ||
            (this.#phase !== 'clean' && this.#phase !== 'dirty')) return false;
        this.#draft = textOf(text);
        this.#phase = sameText(text, this.#base) ? 'clean' : 'dirty';
        return true;
    }

    beginSave(): Ticket | null {
        if (this.#phase !== 'dirty') return null;
        return this.#begin('save');
    }

    beginCompare(): Ticket | null {
        if (this.#phase !== 'conflict' && this.#phase !== 'uncertain') return null;
        return this.#begin('compare');
    }

    #begin(kind: Ticket['kind']): Ticket | null {
        if (!this.#editable || !this.#base || !this.#draft || this.#ticket) return null;
        this.#ticket = Object.freeze({ kind, scope: this.#base.scope, version: this.#base.version, text: this.#draft });
        this.#phase = kind === 'save' ? 'saving' : 'comparing';
        return this.#ticket;
    }

    // Exige leitura autorizada do corpo, não apenas metadados PUT.
    complete(ticket: Ticket, snapshot: DraftSnapshot): boolean {
        if (!this.#ticket || ticket !== this.#ticket || !this.#base) return false;
        this.#ticket = null;
        if (snapshot?.scope && !sameScope(ticket.scope, snapshot.scope)) {
            this.revoke();
            return false;
        }
        if (!validSnapshot(snapshot)) {
            // Resposta inválida não comprova revogação nem falha do commit.
            this.#phase = 'uncertain';
            return false;
        }
        if (ticket.kind === 'save') {
            if (snapshot.version !== ticket.version + 1 || !sameText(snapshot, ticket.text)) {
                this.#phase = 'uncertain';
                return false;
            }
            this.#base = snapshotOf(snapshot);
            this.#draft = textOf(snapshot);
            this.#phase = 'clean';
            return true;
        }
        if (snapshot.version <= ticket.version) {
            // 409 pode ser journal pendente, não apenas versão concorrente.
            this.#phase = 'uncertain';
            return false;
        }
        this.#remote = snapshotOf(snapshot);
        this.#phase = 'compared';
        return true;
    }

    fail(ticket: Ticket, status: number): boolean {
        if (!this.#ticket || ticket !== this.#ticket) return false;
        this.#ticket = null;
        if ([401, 403, 404, 419].includes(status)) {
            this.revoke();
        } else if (ticket.kind === 'save' && status === 422) {
            // O contrato atual valida campos antes de escrever; permitir correção.
            this.#phase = 'dirty';
        } else {
            this.#phase = status === 409 ? 'conflict' : 'uncertain';
        }
        return true;
    }

    // Decisão manual explícita, nenhuma combinação ou repetição automática.
    rebase(chosen: DraftText): boolean {
        if (!chosen || typeof chosen.title !== 'string' || typeof chosen.body !== 'string' ||
            !this.#editable || this.#phase !== 'compared' || !this.#remote) return false;
        this.#base = this.#remote;
        this.#remote = null;
        this.#draft = textOf(chosen);
        this.#phase = sameText(this.#draft, this.#base) ? 'clean' : 'dirty';
        return true;
    }

    close(discard = false): boolean {
        if (this.#ticket || (this.#phase !== 'clean' && !discard)) return false;
        this.revoke();
        return true;
    }

    // Logout, perda de acesso observada ou downgrade: não recuperar nem reenviar.
    revoke(): void {
        this.#ticket = null;
        this.#base = null;
        this.#draft = null;
        this.#remote = null;
        this.#editable = false;
        this.#phase = 'clean';
    }
}
