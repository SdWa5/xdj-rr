# Device files

Every `devices/<slug>.yaml` describes one device. The file name is the slug in URLs and in the report command, so
it is 1 to 64 characters of `a-z`, `0-9` and `-`. [`devices/xdj-rr.yaml`](../devices/xdj-rr.yaml) is the complete
example.

A file is checked in two steps when it loads. `src/Device/DeviceConfiguration.php` checks structure and types and
stops at the first error. `src/Device/DeviceValidator.php` then checks the references between sections and lists
every problem at once. A broken file stops the page with that message, and `ddev composer test` fails on it. An
optional text that is left empty counts as not set.

## Top level

| Key | Required | Meaning |
|---|---|---|
| `name` | yes | Device name on the start page |
| `title` | yes | Page heading and report title |
| `summary` | no | One line under the name on the start page |
| `intro.title`, `intro.steps` | yes | How to start the test mode, as numbered steps |
| `intro.note` | no | A boxed note under the steps |
| `footer` | no | Text at the end of the page |
| `kinds` | yes | Symptom sets, see below |
| `modes` | yes | The checklist, see below |
| `map` | yes | The panel drawing, see below |

## Kinds

A kind is the symptom set of a type of control, keyed by its name.

```yaml
kinds:
    pad:
        symptoms: ["No reaction", "Triggers twice", "Needs a hard press", "LED dead"]
        hint: "<b>Fix:</b> clean or replace the pad's switch."
        placeholder: "When it happens, e.g. only every third press"
        donor: false
```

`symptoms` are the choices offered for a fault, and the API accepts no others. `hint` is shown with the control,
and `placeholder` fills the empty note field. `donor: true` marks rarely used controls whose parts can replace a
worn one.

## Modes

Modes follow the device's test modes, and each holds groups of controls.

```yaml
modes:
    - key: m5
      badge: "MODE 5"
      title: "Pads and buttons"
      how: "Press each pad once and watch the value."
      scale: {marks: ["000", "~200 middle", "3FF"], label: "Value range of a pot"}
      groups:
          - name: "Deck 1 pads"
            items:
                - {id: d1-pad1, name: "Pad 1", kind: pad, extra: "<b>Workaround:</b> keep hot cues off slot A."}
```

| Key | Required | Meaning |
|---|---|---|
| `key` | yes | Unique within the file |
| `badge`, `title` | yes | Heading of the mode, and `badge` names the mode in the report |
| `how` | no | One line on what to do in this mode |
| `scale` | no | A value scale drawn under the heading, with `marks` and an accessible `label` |
| `groups[].name` | yes | Group heading, shown in the report as well |
| `items[].id` | yes | Control id, unique within the file, 1 to 64 characters of `a-z`, `0-9` and `-` |
| `items[].name` | yes | Control name |
| `items[].kind` | yes | One of the keys under `kinds` |
| `items[].extra` | no | Appended to the kind's hint for this control only |

A control id is the key of its stored results. Renaming an id orphans its results, which the API and the report
then skip.

A symptom is stored by its text. After a rename the page leaves the old text out, and the next change to such a
fault removes it from the stored result. Until then the API and the report still return it.

## Map

The map is a CSS grid of panels, and each panel is an SVG drawing of shapes.

```yaml
map:
    description: "Tap a control to mark it."
    heat_legend: "Probably used most: pad 1 holds hot cue A, the first slot"
    columns: "1fr 1.1fr 1fr"
    areas: ["d1 sc d2", "d1 mx d2"]
    off_panel:
        - {id: jog-ucom, label: "JOG uCom check (mode 1)"}
    panels:
        - key: deck1
          title: "Deck 1"
          area: d1
          width: 300
          height: 470
          shapes:
              - {type: ring, id: d1-jog-rotate, cx: 150, cy: 205, r: 80, width: 16, label: "JOG"}
```

`columns` and `areas` become `grid-template-columns` and `grid-template-areas` on wide screens. Every row of
`areas` needs the same number of cells, and every panel's `area` must appear in it. On narrow screens the panels
stand in one row that scrolls sideways. `width` and `height` set the panel's SVG viewBox. `off_panel` lists controls
that have no place on the panel, such as internal checks, and shows them as buttons under the map.

Every control from `modes` has to appear either as a shape with its id or in `off_panel`.

### Shapes

| Type | Fields | Drawing |
|---|---|---|
| `button` | `id x y w h label`, optional `inside` | Rectangle, label below or with `inside: true` inside |
| `pad` | `id x y w h label`, optional `heat` | Performance pad, `heat: true` adds the heat halo |
| `round` | `id cx cy r`, optional `label` | Round button |
| `knob` | `id cx cy r label` | Pot with a pointer |
| `rotary` | `id cx cy label` | Rotary encoder with five ticks |
| `slide` | `id cx cy label` | Small slide switch |
| `vfader` | `id cx y h label` | Vertical fader |
| `hfader` | `id cx cy w label` | Horizontal fader, such as a crossfader |
| `ring` | `id cx cy r width`, optional `label` | Ring, such as a jog wheel edge |
| `label` | `x y text`, optional `style` | Text, not interactive |
| `decor` | `x y w h`, optional `style` | Rectangle, not interactive |

`label` and `decor` must not have an id. A `label` takes the `style` `plain`, which is the default, `in` for text on
a control or `hdr` for a heading. A `decor` takes `decor`, which is the default, or the paler `front`. The styles are
classes in `assets/styles/app.css`. Coordinates are in viewBox units. The drawing code is
`assets/checklist/shapes.js`.

## Trusted HTML

`intro.steps`, `intro.note`, `kinds.*.hint` and `items[].extra` are rendered as HTML, so they may hold `<b>` and
similar markup. Device files are part of the repository and reviewed like code, which is why they count as trusted.
All other text is escaped.
