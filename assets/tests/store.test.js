import assert from 'node:assert/strict';
import { test } from 'node:test';
import { createStore, StoreError } from '../checklist/store.js';

const API = '/api/devices/xdj-rr/checks';

function jsonResponse(status, body) {
    return {
        status,
        ok: status >= 200 && status < 300,
        json: async () => {
            if (body === undefined) {
                throw new SyntaxError('no body');
            }
            return body;
        },
    };
}

/** A fetch double that records calls and answers each one when the test releases it. */
function controlledFetch() {
    const calls = [];
    const fetchImpl = (url, options = {}) => new Promise((resolve) => {
        calls.push({ url, options, resolve });
    });
    return { calls, fetchImpl };
}

const tick = () => new Promise((resolve) => setImmediate(resolve));

test('load returns the checks object', async () => {
    const store = createStore(API, async (url) => {
        assert.equal(url, API);
        return jsonResponse(200, { device: 'xdj-rr', checks: { 'd1-pad1': { status: 'fault' } } });
    });
    assert.deepEqual(await store.load(), { 'd1-pad1': { status: 'fault' } });
});

test('save sends a PUT with only the entry fields, to an encoded url', async () => {
    let seen;
    const store = createStore(API, async (url, options) => {
        seen = { url, options };
        return jsonResponse(200, { status: 'ok' });
    });
    const stored = await store.save('a b', { status: 'ok', symptoms: [], note: '', extra: 1 });
    assert.deepEqual(stored, { status: 'ok' });
    assert.equal(seen.url, `${API}/a%20b`);
    assert.equal(seen.options.method, 'PUT');
    assert.deepEqual(JSON.parse(seen.options.body), { status: 'ok', symptoms: [], note: '' });
    assert.equal(seen.options.keepalive, true, 'a write must outlive the page');
});

test('a 204 resolves with null', async () => {
    const store = createStore(API, async () => jsonResponse(204));
    assert.equal(await store.save('d1-pad1', { status: 'untested', symptoms: [], note: '' }), null);
});

test('writes for one control run in order, writes for different controls in parallel', async () => {
    const { calls, fetchImpl } = controlledFetch();
    const store = createStore(API, fetchImpl);
    const first = store.save('d1-pad1', { status: 'fault', symptoms: [], note: '' });
    const second = store.save('d1-pad1', { status: 'ok', symptoms: [], note: '' });
    const other = store.save('ch1-hi', { status: 'ok', symptoms: [], note: '' });
    await tick();
    assert.deepEqual(calls.map((call) => call.url), [`${API}/d1-pad1`, `${API}/ch1-hi`]);

    calls[0].resolve(jsonResponse(200, { status: 'fault' }));
    assert.deepEqual(await first, { status: 'fault' });
    await tick();
    assert.equal(calls.length, 3);
    assert.equal(JSON.parse(calls[2].options.body).status, 'ok');

    calls[1].resolve(jsonResponse(200, { status: 'ok' }));
    calls[2].resolve(jsonResponse(200, { status: 'ok' }));
    assert.deepEqual(await Promise.all([second, other]), [{ status: 'ok' }, { status: 'ok' }]);
});

test('a failed write does not block the next one for the same control', async () => {
    const answers = [jsonResponse(500), jsonResponse(200, { status: 'ok' })];
    const store = createStore(API, async () => answers.shift());
    const failed = store.save('d1-pad1', { status: 'fault', symptoms: [], note: '' });
    const next = store.save('d1-pad1', { status: 'ok', symptoms: [], note: '' });
    await assert.rejects(failed, (error) => error instanceof StoreError && error.message === 'HTTP 500');
    assert.deepEqual(await next, { status: 'ok' });
});

test('an error carries the problem detail and the status', async () => {
    const store = createStore(API, async () => jsonResponse(422, { title: 'Validation Failed', detail: 'Symptoms can only be set for a fault.' }));
    await assert.rejects(store.save('ch1-hi', { status: 'ok', symptoms: ['Jumps'], note: '' }), (error) => {
        assert.equal(error.status, 422);
        assert.equal(error.message, 'Symptoms can only be set for a fault.');
        return true;
    });
    const loadStore = createStore(API, async () => jsonResponse(404, { title: 'Not Found' }));
    await assert.rejects(loadStore.load(), /Not Found/);
});
