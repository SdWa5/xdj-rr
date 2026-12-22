import assert from 'node:assert/strict';
import { test } from 'node:test';
import { describeShape } from '../checklist/shapes.js';

const classes = (described) => described.parts.map((part) => part.attrs.class);

test('the jog ring gets a selection outline around its full width', () => {
    const jog = describeShape({ type: 'ring', id: 'd1-jog-rotate', cx: 150, cy: 205, r: 80, width: 16, label: 'JOG' });
    assert.equal(jog.interactive, true);
    assert.equal(jog.id, 'd1-jog-rotate');
    assert.deepEqual(classes(jog), ['sel', 'ring', 'lbl in']);
    assert.equal(jog.parts[0].attrs.r, 92);
    assert.equal(jog.parts[1].attrs['stroke-width'], 16);
});

test('a heat pad gets the heat halo between outline and face', () => {
    const pad = describeShape({ type: 'pad', id: 'd1-pad1', x: 20, y: 352, w: 30, h: 30, label: '1', heat: true });
    assert.deepEqual(classes(pad), ['sel', 'heat', 'face', 'lbl in']);
    assert.deepEqual(classes(describeShape({ type: 'pad', id: 'd1-pad2', x: 20, y: 352, w: 30, h: 30, label: '2' })),
        ['sel', 'face', 'lbl in']);
});

test('a button label sits below the button unless it is inside', () => {
    const below = describeShape({ type: 'button', id: 'd1-shift', x: 16, y: 312, w: 48, h: 16, label: 'SHIFT' });
    const text = below.parts.at(-1);
    assert.equal(text.tag, 'text');
    assert.equal(text.text, 'SHIFT');
    assert.deepEqual([text.attrs.x, text.attrs.y, text.attrs.class], [40, 337, 'lbl']);

    const inside = describeShape({ type: 'button', id: 'back', x: 298, y: 100, w: 50, h: 16, label: 'BACK', inside: true });
    assert.deepEqual([inside.parts.at(-1).attrs.y, inside.parts.at(-1).attrs.class], [108, 'lbl in']);
});

test('a rotary draws five ticks around a knob', () => {
    const rotary = describeShape({ type: 'rotary', id: 'beat-select', cx: 50, cy: 50, label: 'BEAT' });
    assert.equal(classes(rotary).filter((name) => name === 'tick').length, 5);
    assert.deepEqual(classes(rotary).slice(5), ['sel', 'face', 'pointer', 'lbl']);
});

test('decoration is not interactive and keeps its style', () => {
    const decor = describeShape({ type: 'decor', x: 1, y: 2, w: 3, h: 4, style: 'front' });
    assert.equal(decor.interactive, false);
    assert.equal(decor.id, null);
    assert.deepEqual(classes(decor), ['front']);
    assert.deepEqual(classes(describeShape({ type: 'label', x: 1, y: 2, text: 'A', style: 'plain' })), ['lbl']);
    assert.deepEqual(classes(describeShape({ type: 'label', x: 1, y: 2, text: 'A', style: 'hdr' })), ['lbl hdr']);
});

test('every interactive shape type has a face or ring that takes the state color', () => {
    const shapes = [
        { type: 'round', id: 'a', cx: 5, cy: 5, r: 3 },
        { type: 'knob', id: 'a', cx: 5, cy: 5, r: 9, label: 'K' },
        { type: 'slide', id: 'a', cx: 5, cy: 5, label: 'S' },
        { type: 'vfader', id: 'a', cx: 5, y: 5, h: 80, label: 'V' },
        { type: 'hfader', id: 'a', cx: 5, cy: 5, w: 80, label: 'H' },
    ];
    for (const shape of shapes) {
        const names = classes(describeShape(shape));
        assert.equal(names[0], 'sel', shape.type);
        assert.ok(names.includes('face'), shape.type);
    }
});

test('an unknown shape type throws', () => {
    assert.throws(() => describeShape({ type: 'lever', id: 'a' }), /Unknown map shape type "lever"/);
});
