# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.3.0] - 2026-12-26

### Added

- `docs/mods.md` shows where RRMODS adds functions on the unit, its waveforms, the 12 Color FX, slip reverse, the brake
  times, the MODS menu and the start screen.
- `app:docs:pictures` draws these pictures from `templates/docs/`, one for dark and one for light pages.
- `tools/rrmods/` lets the code of RRMODS draw its menu, start screen, waveforms and effects. `draw.c` is under
  GPL-3.0-or-later.
- TODO: a picture of the unit's own screen (proposal).

### Changed

- `docs/mods.md` starts with what RRMODS adds and how to load it, and links the update guide of AlphaTheta. Its table
  numbers the functions as the picture does.

## [0.2.0] - 2026-12-22

### Added

- A note that outlives its fault keeps its field in the list, where it can be read and cleared.
- `composer.json` requires `ext-pdo_sqlite`.
- Git ignores the editor folders `.idea` and `.vscode`.
- TODO: the pinned GitHub Actions still target Node 20, and some controls sit elsewhere on the map than on the unit
  (proposals).

### Changed

- `PUT /api/devices/{slug}/checks/{controlId}` requires `status` and answers 422 without it. A missing or misspelt key
  used to reset the control.
- XDJ-RR: the map says that it is schematic and draws the two BEAT FX selectors as slide switches, and the AUX switch
  names its OFF position.
- The secret scan covers `.env.dev` and skips only the dev secret that Symfony commits there.

### Removed

- TODO: the section about going public.

### Fixed

- A note typed less than a second before the page was closed, reloaded or left was lost in some browsers.
- A fault could not be saved any more after one of its symptoms was renamed in the device file.
- After the stored results failed to load, a press on a control claimed that they were still loading.
- An optional text left empty in a device file showed up as `null`.
- `app:checks:report` dropped console markup such as `<info>` from notes, in the table and in the JSON.
- Two tests failed with a further device file that sorts before `xdj-rr.yaml`.
- `README.md` and `docs/` described some API errors, the check of a device file, the label styles and the functions of
  RRMODS wrong.

## [0.1.0] - 2026-12-22

### Added

- Checklist page with every control of a device, grouped by the test mode that checks it. A control is marked as ok, or
  as a fault with symptoms and a note, and every mark is saved on the spot.
- Panel map, drawn as SVG from the device file, that shows the marks and takes new ones.
- Device files in `devices/*.yaml`, checked for structure and references when they load. `docs/devices.md` describes the
  format, and `devices/xdj-rr.yaml` covers the Pioneer XDJ-RR with 118 controls.
- JSON API under `/api/devices/{slug}/checks` that reads and stores the results, which are kept in SQLite.
- Command `app:checks:report` that lists the marked controls with the faults first, as a table or as JSON.
- `docs/mods.md` about the firmware of the XDJ-RR and the RRMODS mod loaded on it.
- PHPUnit and Node tests, PHPStan at level 8 and the Symfony coding standard, run by `composer ci` and by GitHub
  Actions, which also scans for secrets with gitleaks.
