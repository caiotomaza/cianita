// Estado experimental em memória. Não carrega PDF, não autoriza e não cria URLs.
export type PdfScope = Readonly<{
    account: string; vault: number; document: string; version: number;
    originalHash: string; representationHash: string; generation: number;
    representation: 'original' | 'derived';
}>;
export type PdfContext = Readonly<{
    scope: PdfScope; bytes: number; authorized: boolean; committed: boolean;
    active: boolean; policyApproved: boolean; sandboxVerified: boolean;
}>;
export type PdfLimits = Readonly<{
    maxBytes: number; maxPages: number; minZoom: number; maxZoom: number;
    maxPixels: number; maxRangeBytes: number; maxTextChars: number;
}>;
type Ticket = Readonly<{ scope: PdfScope; bytes: number }>;
type Phase = 'closed' | 'loading' | 'ready' | 'failed' | 'unsupported' | 'revoked';
type PdfError = 'access' | 'encrypted' | 'invalid' | 'limit' | 'unsupported' | 'unavailable';

const uuid = /^[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}$/;
const sha = /^[0-9a-f]{64}$/;
const positive = (n: number): boolean => Number.isSafeInteger(n) && n > 0;

function validContext(c: PdfContext): boolean {
    return !!c && !!c.scope && c.authorized === true && c.committed === true &&
        c.active === true && c.policyApproved === true && c.sandboxVerified === true &&
        typeof c.scope.account === 'string' && /^[1-9][0-9]*$/.test(c.scope.account) &&
        positive(c.scope.vault) && typeof c.scope.document === 'string' && uuid.test(c.scope.document) &&
        positive(c.scope.version) && positive(c.scope.generation) && positive(c.bytes) &&
        typeof c.scope.originalHash === 'string' && sha.test(c.scope.originalHash) &&
        typeof c.scope.representationHash === 'string' && sha.test(c.scope.representationHash) &&
        ((c.scope.representation === 'original' && c.scope.originalHash === c.scope.representationHash) ||
            c.scope.representation === 'derived');
}
function sameScope(a: PdfScope, b: PdfScope): boolean {
    return a.account === b.account && a.vault === b.vault && a.document === b.document &&
        a.version === b.version && a.originalHash === b.originalHash &&
        a.representationHash === b.representationHash && a.representation === b.representation &&
        a.generation === b.generation;
}
function validLimits(l: PdfLimits): boolean {
    return !!l && [l.maxBytes, l.maxPages, l.minZoom, l.maxZoom, l.maxPixels, l.maxRangeBytes,
        l.maxTextChars].every(positive) && l.minZoom <= 100 && l.maxZoom >= 100 &&
        l.maxRangeBytes <= l.maxBytes;
}

// Não interpretar mensagens de exceção/URLs do documento.
export function pdfFailure(code: unknown): Readonly<{ kind: PdfError; message: string }> {
    switch (code) {
        case 401: case 403: case 404: case 'revoked':
            return { kind: 'access', message: 'Acesso ao documento indisponível.' };
        case 'PasswordException':
            return { kind: 'encrypted', message: 'PDF criptografado não suportado.' };
        case 'InvalidPDFException':
            return { kind: 'invalid', message: 'PDF inválido ou corrompido.' };
        case 'limit':
            return { kind: 'limit', message: 'PDF excede os limites de leitura.' };
        case 'unsupported':
            return { kind: 'unsupported', message: 'PDF não suportado pela política de leitura.' };
        default:
            return { kind: 'unavailable', message: 'Não foi possível abrir o PDF. Tente novamente.' };
    }
}

// A política candidata não executa nenhuma ação ou URL incorporada, inclusive GoTo.
// Navegação explícita por número de página é uma operação separada.
export function embeddedPdfAction(_action: unknown): null { return null; }

export class PdfViewerCandidate {
    #ticket: Ticket | null = null;
    #limits: PdfLimits | null = null;
    #phase: Phase = 'closed';
    #pages = 0;
    #page = 0;
    #zoom = 100;
    #textAvailable = false;
    #error: string | null = null;

    get phase(): Phase { return this.#phase; }

    open(context: PdfContext, limits: PdfLimits): Ticket | null {
        this.close();
        if (!validContext(context) || !validLimits(limits)) {
            this.#phase = 'revoked';
            return null;
        }
        if (context.bytes > limits.maxBytes) {
            this.#phase = 'unsupported';
            this.#error = pdfFailure('limit').message;
            return null;
        }
        this.#ticket = Object.freeze({ scope: Object.freeze({ ...context.scope }), bytes: context.bytes });
        this.#limits = Object.freeze({ ...limits });
        this.#phase = 'loading';
        return this.#ticket;
    }

    #current(ticket: Ticket, context: PdfContext): boolean {
        if (!this.#ticket || this.#ticket !== ticket) return false;
        if (!validContext(context) || !sameScope(ticket.scope, context.scope) || ticket.bytes !== context.bytes) {
            this.close();
            this.#phase = 'revoked';
            return false;
        }
        return true;
    }

    complete(ticket: Ticket, context: PdfContext, pages: number, textAvailable: boolean): boolean {
        if (!this.#current(ticket, context) || this.#phase !== 'loading' || !this.#limits) return false;
        if (!positive(pages) || pages > this.#limits.maxPages || typeof textAvailable !== 'boolean') {
            this.fail(ticket, 'limit');
            return false;
        }
        this.#pages = pages;
        this.#page = 1;
        this.#textAvailable = textAvailable;
        this.#phase = 'ready';
        return true;
    }

    fail(ticket: Ticket, code: unknown): boolean {
        if (this.#ticket !== ticket) return false;
        const error = pdfFailure(code);
        this.close();
        this.#phase = error.kind === 'access' ? 'revoked' :
            ['encrypted', 'limit', 'unsupported'].includes(error.kind) ? 'unsupported' : 'failed';
        this.#error = error.message;
        return true;
    }

    view(ticket: Ticket, context: PdfContext) {
        if (!this.#current(ticket, context) || this.#phase !== 'ready') return null;
        return { page: this.#page, pages: this.#pages, zoom: this.#zoom, textAvailable: this.#textAvailable };
    }

    navigate(ticket: Ticket, context: PdfContext, page: number): boolean {
        if (!this.#current(ticket, context) || this.#phase !== 'ready' || !positive(page) || page > this.#pages) return false;
        this.#page = page;
        return true;
    }

    zoom(ticket: Ticket, context: PdfContext, percent: number, width: number, height: number): boolean {
        if (!this.#current(ticket, context) || this.#phase !== 'ready' || !this.#limits ||
            !positive(percent) || percent < this.#limits.minZoom || percent > this.#limits.maxZoom ||
            !Number.isFinite(width) || !Number.isFinite(height) || width <= 0 || height <= 0) return false;
        const w = Math.ceil(width * (percent / 100));
        const h = Math.ceil(height * (percent / 100));
        if (!positive(w) || !positive(h) || w > Math.floor(this.#limits.maxPixels / h)) return false;
        this.#zoom = percent;
        return true;
    }

    // Pedido candidato de Range; servidor deve autorizar de novo antes de enviar bytes.
    range(ticket: Ticket, context: PdfContext, start: number, end: number): string | null {
        if (!this.#current(ticket, context) || !this.#limits ||
            !['loading', 'ready'].includes(this.#phase) || !Number.isSafeInteger(start) || start < 0 ||
            !Number.isSafeInteger(end) || end < start || end >= ticket.bytes ||
            end - start + 1 > this.#limits.maxRangeBytes) return null;
        return 'bytes=' + start + '-' + end;
    }

    // Busca literal apenas em texto já extraído da página atual, sem OCR ou HTML.
    find(ticket: Ticket, context: PdfContext, page: number, text: string, query: string): number | null {
        if (!this.#current(ticket, context) || this.#phase !== 'ready' || !this.#limits ||
            !this.#textAvailable || page !== this.#page || typeof text !== 'string' ||
            typeof query !== 'string' || !query.trim() || query.length > 256 ||
            text.length > this.#limits.maxTextChars) return null;
        return text.indexOf(query);
    }

    close(): void {
        this.#ticket = null;
        this.#limits = null;
        this.#phase = 'closed';
        this.#pages = 0;
        this.#page = 0;
        this.#zoom = 100;
        this.#textAvailable = false;
        this.#error = null;
    }

    get error(): string | null { return this.#error; }
}
