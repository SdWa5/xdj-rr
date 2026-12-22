/**
 * Client of the results API (src/Controller/CheckApiController.php).
 *
 * Writes for the same control run one after another, so the last mark always wins on the server, while writes
 * for different controls run in parallel. A write that has been sent outlives the page (keepalive).
 */

export class StoreError extends Error {
    constructor(message, status) {
        super(message);
        this.name = 'StoreError';
        this.status = status;
    }
}

async function failure(response) {
    let message = `HTTP ${response.status}`;
    try {
        const body = await response.json();
        message = body.detail || body.title || message;
    } catch {
        // Not JSON, keep the status line
    }
    return new StoreError(message, response.status);
}

export function createStore(apiUrl, fetchImpl = globalThis.fetch.bind(globalThis)) {
    const chains = new Map();

    async function put(id, entry) {
        const response = await fetchImpl(`${apiUrl}/${encodeURIComponent(id)}`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({ status: entry.status, symptoms: entry.symptoms, note: entry.note }),
            keepalive: true,
        });
        if (response.status === 204) {
            return null;
        }
        if (!response.ok) {
            throw await failure(response);
        }
        return response.json();
    }

    return {
        /** @returns {Promise<Object<string, object>>} stored results by control id */
        async load() {
            const response = await fetchImpl(apiUrl, { headers: { Accept: 'application/json' } });
            if (!response.ok) {
                throw await failure(response);
            }
            const body = await response.json();
            return body.checks || {};
        },

        /** Queues the entry behind earlier writes of the same control. Resolves with the stored row or null. */
        save(id, entry) {
            const previous = chains.get(id) || Promise.resolve();
            const next = previous.catch(() => {}).then(() => put(id, entry));
            chains.set(id, next);
            return next;
        },
    };
}
