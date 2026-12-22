/**
 * Turns a map shape from the device file into SVG element descriptors: { tag, attrs, text? }.
 *
 * Interactive shapes (with an id) get a "sel" outline shown when selected, a "face" that takes the state color,
 * and a label. Decoration (label, decor) has no id and no interaction. The field list per type is in
 * docs/devices.md#shapes and is enforced by src/Device/DeviceValidator.php.
 */

const LABEL_CLASS = 'lbl';

function label(x, y, text, inside) {
    return { tag: 'text', attrs: { class: inside ? `${LABEL_CLASS} in` : LABEL_CLASS, x, y }, text };
}

function rect(className, x, y, width, height, rx) {
    return { tag: 'rect', attrs: { class: className, x, y, width, height, rx } };
}

function circle(className, cx, cy, r, extra = {}) {
    return { tag: 'circle', attrs: { class: className, cx, cy, r, ...extra } };
}

function line(className, x1, y1, x2, y2) {
    return { tag: 'line', attrs: { class: className, x1, y1, x2, y2 } };
}

const BUILDERS = {
    button(s) {
        const parts = [rect('sel', s.x - 3, s.y - 3, s.w + 6, s.h + 6, 5), rect('face', s.x, s.y, s.w, s.h, 3)];
        parts.push(s.inside ? label(s.x + s.w / 2, s.y + s.h / 2, s.label, true) : label(s.x + s.w / 2, s.y + s.h + 9, s.label, false));
        return parts;
    },
    pad(s) {
        const parts = [rect('sel', s.x - 3, s.y - 3, s.w + 6, s.h + 6, 7)];
        if (s.heat) {
            parts.push(rect('heat', s.x - 5, s.y - 5, s.w + 10, s.h + 10, 8));
        }
        parts.push(rect('face', s.x, s.y, s.w, s.h, 5), label(s.x + s.w / 2, s.y + s.h / 2, s.label, true));
        return parts;
    },
    round(s) {
        const parts = [circle('sel', s.cx, s.cy, s.r + 4), circle('face', s.cx, s.cy, s.r)];
        if (s.label) {
            parts.push(label(s.cx, s.cy, s.label, true));
        }
        return parts;
    },
    knob(s) {
        return [
            circle('sel', s.cx, s.cy, s.r + 4),
            circle('face', s.cx, s.cy, s.r),
            line('pointer', s.cx, s.cy, s.cx, s.cy - s.r + 3),
            label(s.cx, s.cy + s.r + 10, s.label, false),
        ];
    },
    rotary(s) {
        const r = 12;
        const ticks = [];
        for (let step = -2; step <= 2; step++) {
            const angle = ((step * 35 - 90) * Math.PI) / 180;
            ticks.push(line('tick',
                s.cx + Math.cos(angle) * (r + 3), s.cy + Math.sin(angle) * (r + 3),
                s.cx + Math.cos(angle) * (r + 6), s.cy + Math.sin(angle) * (r + 6)));
        }
        return [...ticks, ...BUILDERS.knob({ ...s, r })];
    },
    slide(s) {
        return [
            rect('sel', s.cx - 16, s.cy - 9, 32, 18, 5),
            rect('face', s.cx - 13, s.cy - 6, 26, 12, 3),
            rect('dot', s.cx - 4, s.cy - 4, 8, 8, 1.5),
            label(s.cx, s.cy + 16, s.label, false),
        ];
    },
    vfader(s) {
        return [
            rect('sel', s.cx - 15, s.y - 5, 30, s.h + 10, 4),
            rect('slot', s.cx - 3, s.y, 6, s.h, 3),
            rect('face', s.cx - 11, s.y + s.h / 2 - 7, 22, 14, 2),
            label(s.cx, s.y + s.h + 12, s.label, false),
        ];
    },
    hfader(s) {
        return [
            rect('sel', s.cx - s.w / 2 - 5, s.cy - 15, s.w + 10, 30, 4),
            rect('slot', s.cx - s.w / 2, s.cy - 3, s.w, 6, 3),
            rect('face', s.cx - 7, s.cy - 11, 14, 22, 2),
            label(s.cx, s.cy + 21, s.label, false),
        ];
    },
    ring(s) {
        const parts = [
            circle('sel', s.cx, s.cy, s.r + s.width / 2 + 4),
            circle('ring', s.cx, s.cy, s.r, { 'stroke-width': s.width }),
        ];
        if (s.label) {
            parts.push(label(s.cx, s.cy - s.r, s.label, true));
        }
        return parts;
    },
    label(s) {
        const style = s.style && s.style !== 'plain' ? ` ${s.style}` : '';
        return [{ tag: 'text', attrs: { class: LABEL_CLASS + style, x: s.x, y: s.y }, text: s.text }];
    },
    decor(s) {
        return [rect(s.style || 'decor', s.x, s.y, s.w, s.h, 2)];
    },
};

/**
 * @returns {{ interactive: boolean, id: string|null, parts: Array<{tag: string, attrs: object, text?: string}> }}
 */
export function describeShape(shape) {
    const build = BUILDERS[shape.type];
    if (!build) {
        throw new Error(`Unknown map shape type "${shape.type}"`);
    }
    const interactive = typeof shape.id === 'string' && shape.id !== '';
    return { interactive, id: interactive ? shape.id : null, parts: build(shape) };
}
