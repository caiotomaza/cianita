import { accountMatches } from '../workspace/workspace-ui.ts';

type UploadProgress = { transfer: number | null; detail: string };
type UploadContext = { accountId: string; csrfToken: string; signal: AbortSignal; failure: (status: number) => Error; createRequest?: () => XMLHttpRequest };

/** Mede transferência multipart sem confundir o fim do envio com publicação confirmada. */
export function uploadImport<T>(url: string, form: FormData, row: UploadProgress, context: UploadContext, operationKey?: string): Promise<T> {
    return new Promise((resolve, reject) => {
        if (!/^\/api\/vaults\/(?:import|[1-9][0-9]*\/import-entry)$/.test(url)) { reject(new Error('Destino de importação inválido.')); return; }
        if (context.signal.aborted) { reject(new Error('Requisição encerrada.')); return; }
        const xhr = context.createRequest?.() ?? new XMLHttpRequest();
        const abort = () => xhr.abort();
        const cleanup = () => context.signal.removeEventListener('abort', abort);
        row.transfer = null;
        // Registrar antes de open para compatibilidade de eventos de upload entre navegadores.
        xhr.upload.onprogress = event => {
            if (event.lengthComputable && event.total > 0) row.transfer = Math.min(100, Math.floor(100 * event.loaded / event.total));
        };
        xhr.upload.onload = () => { row.transfer = null; row.detail = 'Validando e gravando no servidor…'; };
        xhr.onload = () => {
            cleanup(); row.transfer = null;
            if (xhr.status === 419 || (xhr.status >= 200 && xhr.status < 300 && !accountMatches(context.accountId, xhr.getResponseHeader('X-Cianita-Account')))) { reject(context.failure(401)); return; }
            if (xhr.status < 200 || xhr.status >= 300) { reject(context.failure(xhr.status)); return; }
            if (context.signal.aborted || !xhr.response) { reject(new Error('Resposta não confirmada.')); return; }
            resolve(xhr.response as T);
        };
        xhr.onerror = xhr.onabort = xhr.ontimeout = () => { cleanup(); row.transfer = null; reject(new Error('Transferência não confirmada.')); };
        xhr.open('POST', url); xhr.responseType = 'json';
        xhr.setRequestHeader('Accept', 'application/json'); xhr.setRequestHeader('X-CSRF-TOKEN', context.csrfToken);
        if (operationKey) xhr.setRequestHeader('Idempotency-Key', operationKey);
        context.signal.addEventListener('abort', abort, {once:true});
        try { xhr.send(form); } catch (reason) { cleanup(); reject(reason); }
    });
}
