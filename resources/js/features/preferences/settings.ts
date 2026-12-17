export const meta = (name: string) =>
    document.querySelector<HTMLMetaElement>('meta[name="cianita-' + name + '"]')?.content ?? '';
export const csrf = () => document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')!;
export async function settings<T>(path: string, method = 'GET', body?: object): Promise<T> {
    const response = await fetch('/api/' + path, {
        method,
        credentials: 'same-origin',
        cache: 'no-store',
        redirect: 'error',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf().content, 'Content-Type': 'application/json' },
        body: body ? JSON.stringify(body) : undefined,
    });
    if (
        [401, 419].includes(response.status) ||
        (response.ok && response.headers.get('X-Cianita-Account') !== meta('account'))
    ) {
        window.dispatchEvent(new Event('cianita-session-ended'));
        throw new Error('Sessão encerrada. Entre novamente.');
    }
    const data = await response.json().catch(() => null);
    if (!response.ok || !data) {
        if (response.status === 429) throw new Error('Muitas tentativas. Aguarde antes de tentar de novo.');
        if (response.status === 403) throw new Error('Operação não autorizada. Confira sua sessão.');
        throw new Error(
            ([409, 422, 423].includes(response.status) && data?.message) ||
                'Não foi possível confirmar a operação. Atualize os dados antes de tentar de novo.',
        );
    }
    return data;
}
export const failure = (reason: unknown) =>
    reason instanceof Error && !(reason instanceof TypeError)
        ? reason.message
        : 'Falha de conexão. Confira o resultado antes de repetir a operação.';
