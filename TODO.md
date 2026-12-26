# TODO

## Proposals

- **Test runs with history (proposal).** Results are one row per control, so a second test run after a repair
  overwrites the first. A `run` table with a date and a label would keep each run and let the report compare
  them; a reset command (`app:checks:reset <device>`) is the smaller step if history is not needed.
- **Hosting on the SdWa5 VPS (proposal).** ddev serves the app only to the computer that runs it, so a phone next to
  the device cannot mark controls. A Docker Compose service in sdwa5-vps, behind a login, would make it
  reachable anywhere; SQLite on a volume is enough. The app then also gets a Content-Security-Policy header, which
  needs a nonce for the inline scripts of `importmap()` and another way to set the two inline `style` attributes.
- **Retire the prototype (proposal).** The one-page prototype the app was ported from still holds its own `checks`
  store. Once the app is accepted, its results are moved over if any exist and the prototype is deleted.
- **A browser test of the checklist page (proposal).** `assets/checklist/page.js` wires the list, the map and the
  card to the store and has no automated test; the node tests cover its pure modules only. A Panther or Playwright
  test that marks a control, types a note, leaves the page and comes back would close that gap.
- **Place the map's controls as on the unit (proposal).** The map is schematic. The drawing on p. 10 of the operating
  instructions has BROWSE, TAG LIST, INFO and MENU above the display, rekordbox, MIDI, USB1 and USB2 left of it, LOAD 1
  beside LOAD 2, TRACK SEARCH and SEARCH left of the jog wheel, and the headphone CUE buttons under the headphone
  knobs. `templates/docs/unit.svg.twig` has every control at its true place. Moving these shapes in `devices/xdj-rr.yaml`
  would make a control easier to find.
- **Repeating a failed save takes two presses (proposal).** After a failed save the page keeps the mark and asks to mark
  the control again, but pressing the active status resets it to untested and drops its symptoms. Only the next press
  saves the mark, without them. Sending the failed marks again with the next save would close that gap.
- **Update the pinned GitHub Actions (proposal).** The first CI run on 2026-12-22 passed with the warning that GitHub has
  deprecated Node 20. `actions/checkout` v4, `actions/setup-node` v4 and the `actions/cache` inside
  `ramsey/composer-install` v3 still target it. The newest releases, v7.0.1, v7.2.0 and 4.0.0, run on Node 24.
- **A picture of the unit's own screen (proposal).** All pictures of [docs/mods.md](docs/mods.md) are drawn. RRMODS
  saves the screen with SHIFT + TAG LIST, so the PLAY screen with two loaded tracks can come from the unit itself.
