/**
 * DOM layer of the checklist page (templates/device/show.html.twig).
 *
 * Draws one row per control and the panel map from the device JSON in #device-data, loads the stored results
 * from the API, and saves every mark right away. Map and list show the same state; marking either updates both.
 */

import {
    cleanEntry, detailParts, emptyEntry, NOTE_MAX, showsNote, summarize, withNote, withStatus, withSymptom,
} from './entries.js';
import { describeShape } from './shapes.js';
import { createStore } from './store.js';

const SVG_NS = 'http://www.w3.org/2000/svg';
const STATE_TEXT = { untested: 'not checked yet', ok: 'OK', fault: 'fault' };
const NOTE_DELAY_MS = 900;

function el(tag, attrs, text) {
    const node = document.createElement(tag);
    for (const [key, value] of Object.entries(attrs || {})) {
        node.setAttribute(key, String(value));
    }
    if (text !== undefined) {
        node.textContent = text;
    }
    return node;
}

function svgEl(tag, attrs, text) {
    const node = document.createElementNS(SVG_NS, tag);
    for (const [key, value] of Object.entries(attrs || {})) {
        node.setAttribute(key, String(value));
    }
    if (text !== undefined) {
        node.textContent = text;
    }
    return node;
}

function prefersReducedMotion() {
    return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

export function initChecklist(root) {
    const device = JSON.parse(document.getElementById('device-data').textContent);
    const store = createStore(root.dataset.apiUrl);
    const kinds = device.kinds;

    /* ---------- Catalogue ---------- */

    const items = {};
    const order = [];
    for (const mode of device.modes) {
        for (const group of mode.groups) {
            for (const item of group.items) {
                items[item.id] = { ...item, group: group.name, mode: mode.badge };
                order.push(item.id);
            }
        }
    }

    /* ---------- State ---------- */

    let state = {};
    // Shown instead of taking a mark while the stored results are missing, and empty once they are loaded
    let refusal = 'The saved results are still loading, so this mark was not taken. Try again in a moment.';
    let pendingWrites = 0;
    const failedWrites = new Map();
    const rows = {};
    const noteTimers = new Map();
    const mapShapes = {};
    let selectedId = null;

    const entryOf = (id) => state[id] || emptyEntry();
    const hintOf = (control) => kinds[control.kind].hint + (control.extra ? ` ${control.extra}` : '');

    function setSaveText(text, warn) {
        const node = document.getElementById('saveState');
        node.textContent = text;
        node.classList.toggle('warn', Boolean(warn));
    }

    /* ---------- List ---------- */

    function buildRow(control) {
        const kind = kinds[control.kind];
        const row = el('div', { class: 'row', id: `row-${control.id}`, 'data-state': 'untested' });

        const main = el('div', { class: 'row-main' });
        main.appendChild(el('span', { class: 'row-name' }, control.name));
        const seg = el('div', { class: 'seg', role: 'group', 'aria-label': `Result for ${control.name}` });
        const okButton = el('button', { type: 'button', class: 'b-ok', 'aria-pressed': 'false' }, 'OK');
        const badButton = el('button', { type: 'button', class: 'b-bad', 'aria-pressed': 'false' }, 'Fault');
        seg.append(okButton, badButton);
        main.appendChild(seg);
        row.appendChild(main);

        const detail = el('div', { class: 'detail' });
        detail.hidden = true;
        const chips = el('div', { class: 'chips', role: 'group', 'aria-label': 'What you saw' });
        const chipButtons = {};
        for (const symptom of kind.symptoms) {
            const chip = el('button', { type: 'button', 'aria-pressed': 'false' }, symptom);
            chip.addEventListener('click', () => toggleSymptom(control.id, symptom));
            chips.appendChild(chip);
            chipButtons[symptom] = chip;
        }
        detail.appendChild(chips);

        const note = el('input', {
            class: 'note',
            id: `note-${control.id}`,
            type: 'text',
            maxlength: NOTE_MAX,
            autocomplete: 'off',
            'aria-label': `Note for ${control.name}`,
            placeholder: kind.placeholder,
        });
        note.addEventListener('input', () => onNoteInput(control.id));
        note.addEventListener('change', () => flushNote(control.id));
        note.addEventListener('blur', () => renderRow(control.id));
        detail.appendChild(note);

        const hint = el('p', { class: 'hint' });
        hint.innerHTML = hintOf(control);
        detail.appendChild(hint);
        row.appendChild(detail);

        okButton.addEventListener('click', () => setStatus(control.id, 'ok'));
        badButton.addEventListener('click', () => setStatus(control.id, 'fault'));

        rows[control.id] = { row, ok: okButton, bad: badButton, detail, chips: chipButtons, note, faultOnly: [chips, hint] };
        return row;
    }

    function buildList() {
        const modesHost = document.getElementById('modes');
        const jump = document.getElementById('jump');

        for (const mode of device.modes) {
            const section = el('section', { class: 'mode', id: mode.key, 'aria-labelledby': `${mode.key}-title` });
            const head = el('div', { class: 'mode-head' });
            head.appendChild(el('span', { class: 'mode-badge' }, mode.badge));
            head.appendChild(el('h2', { id: `${mode.key}-title` }, mode.title));
            section.appendChild(head);
            if (mode.how) {
                section.appendChild(el('p', { class: 'mode-how' }, mode.how));
            }

            if (mode.scale) {
                const scale = el('div', { class: 'scale', 'aria-label': mode.scale.label });
                mode.scale.marks.forEach((mark, index) => {
                    if (index > 0) {
                        scale.appendChild(el('i'));
                    }
                    scale.appendChild(el('span', null, mark));
                });
                section.appendChild(scale);
            }

            for (const group of mode.groups) {
                const box = el('div', { class: 'group' });
                box.appendChild(el('h3', null, group.name));
                for (const item of group.items) {
                    box.appendChild(buildRow(items[item.id]));
                }
                section.appendChild(box);
            }

            modesHost.appendChild(section);
            jump.appendChild(el('a', { href: `#${mode.key}` }, mode.badge));
        }

        document.getElementById('total').textContent = String(order.length);
    }

    function renderRow(id) {
        const ref = rows[id];
        const entry = entryOf(id);
        ref.row.setAttribute('data-state', entry.status);
        ref.ok.setAttribute('aria-pressed', String(entry.status === 'ok'));
        ref.bad.setAttribute('aria-pressed', String(entry.status === 'fault'));
        // An emptied note keeps its field until the field is left, so it does not vanish while typing
        ref.detail.hidden = !showsNote(entry) && document.activeElement !== ref.note;
        for (const node of ref.faultOnly) {
            node.hidden = entry.status !== 'fault';
        }
        for (const [symptom, chip] of Object.entries(ref.chips)) {
            chip.setAttribute('aria-pressed', String(entry.symptoms.includes(symptom)));
        }
        if (document.activeElement !== ref.note && ref.note.value !== entry.note) {
            ref.note.value = entry.note;
        }
        updateMapControl(id);
    }

    function renderSummary() {
        const { checked, faults } = summarize(order, state);
        document.getElementById('checked').textContent = String(checked);
        document.getElementById('faultCount').textContent = String(faults.length);
        document.getElementById('progressFill').style.width = `${((checked / order.length) * 100).toFixed(1)}%`;

        const list = document.getElementById('faultList');
        list.textContent = '';
        document.getElementById('sumEmpty').hidden = faults.length > 0;
        for (const id of faults) {
            const control = items[id];
            const parts = detailParts(entryOf(id));
            const link = el('a', { href: `#row-${id}` });
            link.appendChild(el('span', { class: 'fl-name' }, `${control.group} · ${control.name}`));
            link.appendChild(el('span', { class: 'fl-detail' }, parts.length ? parts.join(' · ') : 'No details yet'));
            const li = el('li');
            li.appendChild(link);
            list.appendChild(li);
        }
        renderCard();
    }

    function renderAll() {
        order.forEach(renderRow);
        renderSummary();
    }

    /* ---------- Edits and saving ---------- */

    function apply(id, next) {
        if (refusal) {
            setSaveText(refusal, true);
            renderRow(id);
            return;
        }
        state[id] = next;
        renderRow(id);
        renderSummary();
        persist(id);
    }

    function setStatus(id, status) {
        apply(id, withStatus(entryOf(id), status));
    }

    function toggleSymptom(id, symptom) {
        apply(id, withSymptom(entryOf(id), symptom));
    }

    function onNoteInput(id) {
        clearTimeout(noteTimers.get(id));
        noteTimers.set(id, setTimeout(() => flushNote(id), NOTE_DELAY_MS));
    }

    function flushNote(id) {
        clearTimeout(noteTimers.get(id));
        noteTimers.delete(id);
        const next = withNote(entryOf(id), rows[id].note.value);
        if (next !== null) {
            apply(id, next);
        }
    }

    /** On a navigation Chromium sends the focused field no change event, so notes still waiting go out here. */
    function flushPendingNotes() {
        for (const id of noteTimers.keys()) {
            flushNote(id);
        }
    }

    function showSaveState() {
        if (pendingWrites > 0) {
            setSaveText('Saving…');
        } else if (failedWrites.size > 0) {
            const lastError = [...failedWrites.values()].pop();
            setSaveText(`${failedWrites.size} mark(s) not saved (${lastError}). Mark them again in a moment.`, true);
        } else {
            setSaveText('All marks saved.');
        }
    }

    function persist(id) {
        pendingWrites += 1;
        showSaveState();
        store.save(id, entryOf(id)).then(() => {
            failedWrites.delete(id);
        }, (error) => {
            failedWrites.delete(id);
            failedWrites.set(id, error.message);
        }).finally(() => {
            pendingWrites -= 1;
            showSaveState();
        });
    }

    function load() {
        store.load().then((checks) => {
            const next = {};
            for (const [id, raw] of Object.entries(checks)) {
                if (items[id]) {
                    next[id] = cleanEntry(raw, kinds[items[id].kind].symptoms);
                }
            }
            state = next;
            refusal = '';
            renderAll();
            setSaveText('Marks save to this app right away.');
        }, (error) => {
            refusal = `Couldn't load the saved results (${error.message}). Reload the page to try again.`;
            setSaveText(refusal, true);
        });
    }

    /* ---------- Panel map ---------- */

    function registerShape(id, node) {
        (mapShapes[id] ||= []).push(node);
    }

    function controlGroup(parent, id) {
        const control = items[id];
        const group = svgEl('g', {
            class: 'ctl',
            'data-id': id,
            'data-state': 'untested',
            'data-donor': String(Boolean(kinds[control.kind].donor)),
            tabindex: '0',
            role: 'button',
            'aria-label': control.name,
        });
        group.addEventListener('click', () => selectControl(id));
        group.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                selectControl(id);
            }
        });
        parent.appendChild(group);
        registerShape(id, group);
        return group;
    }

    function buildMap() {
        const scroller = document.getElementById('mapScroller');
        const nav = document.getElementById('mapNav');

        for (const panel of device.map.panels) {
            const figure = el('figure', { class: 'panel', id: `panel-${panel.key}`, style: `--area: ${panel.area}` });
            figure.appendChild(el('figcaption', null, panel.title));
            const svg = svgEl('svg', { viewBox: `0 0 ${panel.width} ${panel.height}`, role: 'group', 'aria-label': `${panel.title} controls` });
            svg.appendChild(svgEl('rect', { class: 'surface', x: 0, y: 0, width: panel.width, height: panel.height, rx: 10 }));

            for (const shape of panel.shapes) {
                const described = describeShape(shape);
                const parent = described.interactive ? controlGroup(svg, described.id) : svg;
                for (const part of described.parts) {
                    parent.appendChild(svgEl(part.tag, part.attrs, part.text));
                }
            }

            figure.appendChild(svg);
            scroller.appendChild(figure);

            const navButton = el('button', { type: 'button' }, panel.title);
            navButton.addEventListener('click', () => {
                scroller.scrollTo({ left: figure.offsetLeft, behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
            });
            nav.appendChild(navButton);
        }

        const offPanel = document.getElementById('offPanel');
        for (const entry of device.map.off_panel) {
            const button = el('button', { type: 'button', class: 'offpanel', 'data-id': entry.id, 'data-state': 'untested' }, entry.label);
            button.addEventListener('click', () => selectControl(entry.id));
            offPanel.appendChild(button);
            registerShape(entry.id, button);
        }

        document.getElementById('mcOk').addEventListener('click', () => {
            if (selectedId) {
                setStatus(selectedId, 'ok');
            }
        });
        document.getElementById('mcBad').addEventListener('click', () => {
            if (selectedId) {
                setStatus(selectedId, 'fault');
            }
        });
    }

    function updateMapControl(id) {
        const status = entryOf(id).status;
        for (const node of mapShapes[id] || []) {
            node.setAttribute('data-state', status);
            if (node.tagName.toLowerCase() === 'g') {
                node.setAttribute('aria-label', `${items[id].name}, ${STATE_TEXT[status]}`);
            }
        }
    }

    function selectControl(id) {
        selectedId = id;
        for (const [key, nodes] of Object.entries(mapShapes)) {
            for (const node of nodes) {
                node.setAttribute('data-selected', String(key === id));
            }
        }
        renderCard();
    }

    function renderCard() {
        const empty = document.getElementById('mcEmpty');
        const body = document.getElementById('mcBody');
        if (!selectedId) {
            empty.hidden = false;
            body.hidden = true;
            return;
        }
        const control = items[selectedId];
        const entry = entryOf(selectedId);
        empty.hidden = true;
        body.hidden = false;
        document.getElementById('mcMode').textContent = control.mode;
        document.getElementById('mcName').textContent = control.name;
        document.getElementById('mcGroup').textContent = `${control.group} · ${STATE_TEXT[entry.status]}`;
        document.getElementById('mcOk').setAttribute('aria-pressed', String(entry.status === 'ok'));
        document.getElementById('mcBad').setAttribute('aria-pressed', String(entry.status === 'fault'));
        document.getElementById('mcLink').setAttribute('href', `#row-${selectedId}`);

        const detail = document.getElementById('mcDetail');
        const parts = detailParts(entry);
        detail.textContent = parts.length ? `Seen: ${parts.join(' · ')}` : '';
        detail.hidden = parts.length === 0;

        document.getElementById('mcHint').innerHTML = hintOf(control);
    }

    buildList();
    buildMap();
    renderAll();
    load();
    // Unlike pagehide this also fires when the page goes to the background, where a phone may end it
    document.addEventListener('visibilitychange', flushPendingNotes);
}
