/**
 * Pure state rules for one control's result: { status: "untested" | "ok" | "fault", symptoms: [], note: "" }.
 * Every function returns a new entry and leaves its input unchanged.
 */

export const NOTE_MAX = 500;

export function emptyEntry() {
    return { status: 'untested', symptoms: [], note: '' };
}

/**
 * Turns untrusted data, such as an API response, into a valid entry. Symptoms the control does not offer are
 * dropped, because the API refuses every write that still holds one, such as after a symptom was renamed.
 */
export function cleanEntry(raw, offeredSymptoms) {
    const entry = emptyEntry();
    if (!raw || typeof raw !== 'object') {
        return entry;
    }
    if (raw.status === 'ok' || raw.status === 'fault') {
        entry.status = raw.status;
    }
    if (Array.isArray(raw.symptoms)) {
        entry.symptoms = raw.symptoms.filter((symptom) => offeredSymptoms.includes(symptom));
    }
    if (typeof raw.note === 'string') {
        entry.note = raw.note.slice(0, NOTE_MAX);
    }
    return entry;
}

/** Pressing the active status again resets to untested. Symptoms only survive on a fault, the note always does. */
export function withStatus(entry, status) {
    const next = { ...entry, symptoms: [...entry.symptoms] };
    next.status = entry.status === status ? 'untested' : status;
    if (next.status !== 'fault') {
        next.symptoms = [];
    }
    return next;
}

export function withSymptom(entry, label) {
    const symptoms = entry.symptoms.includes(label)
        ? entry.symptoms.filter((symptom) => symptom !== label)
        : [...entry.symptoms, label];
    return { ...entry, symptoms };
}

/** Returns null when the trimmed note is unchanged, so no save is needed. */
export function withNote(entry, value) {
    const note = value.trim().slice(0, NOTE_MAX);
    return note === entry.note ? null : { ...entry, note };
}

/** A fault takes a note, and a note that outlived its fault has to stay readable and removable. */
export function showsNote(entry) {
    return entry.status === 'fault' || entry.note !== '';
}

/** Symptoms followed by the note, for summaries. */
export function detailParts(entry) {
    return entry.note ? [...entry.symptoms, entry.note] : [...entry.symptoms];
}

/** Counts checked controls and lists faults in the order of the device file. */
export function summarize(order, state) {
    let checked = 0;
    const faults = [];
    for (const id of order) {
        const entry = state[id];
        if (!entry || entry.status === 'untested') {
            continue;
        }
        checked += 1;
        if (entry.status === 'fault') {
            faults.push(id);
        }
    }
    return { checked, faults };
}
