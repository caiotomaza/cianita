export const AUTOSAVE_INTERVAL = 5000;

type AutosaveState = {
    dirty: boolean; editable: boolean; busy: boolean; conflict: boolean;
    paused: boolean; available: boolean; modal: boolean; title: string;
};
type Draft = { title: string; body: string };

// Periodic checks never retry a failed mutation or bypass authorization/conflict state.
export function shouldAutosave(state: AutosaveState): boolean {
    return state.dirty && state.editable && state.available && !state.busy
        && !state.conflict && !state.paused && !state.modal && state.title.trim().length > 0;
}

// The response acknowledges the sent snapshot, not text typed while the request ran.
export function committedDraft(sent: Draft, latest: Draft, serverTitle: string): Draft {
    return { title: latest.title === sent.title ? serverTitle : latest.title, body: latest.body };
}
