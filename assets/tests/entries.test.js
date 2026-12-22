import assert from 'node:assert/strict';
import { test } from 'node:test';
import {
    cleanEntry, detailParts, emptyEntry, NOTE_MAX, showsNote, summarize, withNote, withStatus, withSymptom,
} from '../checklist/entries.js';

const OFFERED = ['Jumps', 'Dead spot'];

test('a new entry is blank and untested', () => {
    assert.deepEqual(emptyEntry(), { status: 'untested', symptoms: [], note: '' });
});

test('cleanEntry keeps only valid fields from untrusted data', () => {
    assert.deepEqual(cleanEntry(null, OFFERED), emptyEntry());
    assert.deepEqual(cleanEntry('fault', OFFERED), emptyEntry());
    assert.deepEqual(cleanEntry({ status: 'broken', symptoms: 'Jumps', note: 5 }, OFFERED), emptyEntry());
    assert.deepEqual(
        cleanEntry({ status: 'fault', symptoms: ['Jumps', 3, null], note: 'n', updatedAt: 'x' }, OFFERED),
        { status: 'fault', symptoms: ['Jumps'], note: 'n' },
    );
    assert.equal(cleanEntry({ note: 'x'.repeat(NOTE_MAX + 20) }, OFFERED).note.length, NOTE_MAX);
});

test('cleanEntry drops a symptom the control no longer offers', () => {
    const stored = { status: 'fault', symptoms: ['Old name', 'Dead spot'], note: '' };
    assert.deepEqual(cleanEntry(stored, OFFERED).symptoms, ['Dead spot']);
});

test('pressing the active status again resets to untested', () => {
    const fault = withStatus(emptyEntry(), 'fault');
    assert.equal(fault.status, 'fault');
    assert.equal(withStatus(fault, 'fault').status, 'untested');
    assert.equal(withStatus(fault, 'ok').status, 'ok');
});

test('symptoms survive only on a fault, and the input stays unchanged', () => {
    const fault = withSymptom(withStatus(emptyEntry(), 'fault'), 'Jumps');
    const ok = withStatus(fault, 'ok');
    assert.deepEqual(ok.symptoms, []);
    assert.deepEqual(fault.symptoms, ['Jumps']);
});

test('withSymptom toggles a label and keeps the order', () => {
    let entry = withStatus(emptyEntry(), 'fault');
    entry = withSymptom(entry, 'Jumps');
    entry = withSymptom(entry, 'Dead spot');
    assert.deepEqual(entry.symptoms, ['Jumps', 'Dead spot']);
    assert.deepEqual(withSymptom(entry, 'Jumps').symptoms, ['Dead spot']);
});

test('withNote trims, caps and reports no change as null', () => {
    const entry = { ...emptyEntry(), note: 'at 2A0' };
    assert.equal(withNote(entry, '  at 2A0 '), null);
    assert.equal(withNote(entry, ' at 3FF ').note, 'at 3FF');
    assert.equal(withNote(entry, 'y'.repeat(NOTE_MAX + 1)).note.length, NOTE_MAX);
});

test('the note field shows for a fault and for a note that outlived it', () => {
    const fault = { status: 'fault', symptoms: ['Jumps'], note: 'at 2A0' };
    assert.ok(showsNote({ ...fault, note: '' }));
    assert.ok(showsNote(withStatus(fault, 'ok')));
    assert.ok(showsNote(withStatus(fault, 'fault')));
    assert.ok(!showsNote(emptyEntry()));
    assert.ok(!showsNote({ ...emptyEntry(), status: 'ok' }));
});

test('detailParts lists symptoms then the note', () => {
    assert.deepEqual(detailParts({ status: 'fault', symptoms: ['Jumps'], note: 'at 2A0' }), ['Jumps', 'at 2A0']);
    assert.deepEqual(detailParts({ status: 'fault', symptoms: ['Jumps'], note: '' }), ['Jumps']);
});

test('summarize counts checked controls and keeps faults in device order', () => {
    const state = {
        c: { status: 'fault', symptoms: [], note: '' },
        a: { status: 'fault', symptoms: [], note: '' },
        b: { status: 'ok', symptoms: [], note: '' },
        d: { status: 'untested', symptoms: [], note: 'later' },
        gone: { status: 'fault', symptoms: [], note: '' },
    };
    assert.deepEqual(summarize(['a', 'b', 'c', 'd', 'e'], state), { checked: 3, faults: ['a', 'c'] });
});
