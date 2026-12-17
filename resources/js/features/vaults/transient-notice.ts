export const NOTICE_DURATION_MS = 15_000;

/** Um aviso novo invalida o temporizador anterior, inclusive callbacks já enfileirados. */
export function createNoticeTimer(schedule: (callback: () => void, delay: number) => number, cancel: (id: number) => void, duration = NOTICE_DURATION_MS) {
    let timer: number | undefined;
    let generation = 0;
    function clear(): void {
        generation++;
        if (timer !== undefined) cancel(timer);
        timer = undefined;
    }
    function restart(dismiss: () => void): void {
        clear();
        const current = generation;
        timer = schedule(() => {
            if (current !== generation) return;
            timer = undefined;
            dismiss();
        }, duration);
    }
    return { clear, restart };
}
