# sdwa5-xdj-rr

A small Symfony app for the service test mode of DJ gear. It shows a map of the device's panel and a checklist of
every control, grouped by the test mode that checks it. Each control is marked as ok or faulty, with symptoms and a
note. The results are stored right away and can be read back as a report, so worn controls can be matched to
donors, workarounds or spare parts.

The first and only device so far is the association's Pioneer XDJ-RR.

## Status

The app runs locally under ddev and has no production deployment. The checklist and the map were ported from
a one-page prototype. Device files live in [`devices/`](devices), so a further device needs a YAML file and no code.

## The unit

The association's XDJ-RR runs stock firmware 1.08 with [RRMODS](https://github.com/DJJohanLi/RRMODS)
loaded from a USB stick (RAM-only, reverts on a power-cycle). It unlocks extra effects, slip and
stems and reassigns some SHIFT controls. See [docs/mods.md](docs/mods.md). The service test mode in
this app runs on stock behaviour.

## Requirements

- [ddev](https://ddev.com) with Docker. The project config pins PHP 8.4 and Node 24, and it needs no database
  container, because results are stored in SQLite under `var/`.

PHP and Composer run inside the container, so the host needs neither.

## Installation

```sh
ddev start
ddev composer install
ddev exec bin/console doctrine:migrations:migrate --no-interaction
```

The app then answers at <https://sdwa5-xdj-rr.ddev.site>. `ddev describe` lists the direct port as well, for a
browser that cannot reach the ddev router.

## Usage

### Checklist

1. Start the device's test mode as the intro of the device page describes. On the XDJ-RR that is holding DECK 1
   MEMORY and DECK 1 TEMPO RANGE while switching on.
2. Open the device on the start page and work through the modes. Tap a control on the map or in the list, then
   mark it **OK** or **Fault**. A fault takes symptoms and a note.
3. Every mark is saved on the spot, and a note once typing pauses or the page is left. Pressing the active status
   again resets the control to untested. A note stays with its control until it is cleared.

### Report

```sh
ddev exec bin/console app:checks:report xdj-rr
ddev exec bin/console app:checks:report xdj-rr --format=json
```

The table lists faults first, then the other marked controls in the order of the device file. The JSON form carries
the same rows for scripts and agents. An unknown device or format ends with exit code 2.

### JSON API

The checklist page loads and saves its results here. Errors come back as JSON with `title`, `status` and `detail`.
Only a path or method that matches neither route answers in HTML, unless the request sends
`Accept: application/json`.

| Method and path | Effect |
|---|---|
| `GET /api/devices/{slug}/checks` | Every stored result by control id. Controls without one are absent. |
| `PUT /api/devices/{slug}/checks/{controlId}` | Stores one result and returns it. A blank result deletes the row and returns 204. |

A result looks like this.

```json
{"status": "fault", "symptoms": ["Triggers twice"], "note": "every third press", "updatedAt": "2026-11-15T10:00:00+00:00"}
```

A `PUT` replaces the whole result. `status` is required and is `untested`, `ok` or `fault`. `symptoms` and `note`
are optional, and leaving one out clears it. Symptoms are allowed on a fault only, and each must be one the
control's kind offers in the device file. The note holds at most 500 characters. A body that breaks one of these
rules answers 422, and an unknown device or control answers 404.

### Adding a device

Copy [`devices/xdj-rr.yaml`](devices/xdj-rr.yaml) to `devices/<slug>.yaml` and describe the new device. The format,
the shape types of the map and the checks a file has to pass are in [docs/devices.md](docs/devices.md).
`ddev composer lint` checks the YAML syntax, and `ddev composer test` loads every shipped device file.

### Pictures of the docs

The pictures of [docs/mods.md](docs/mods.md) are drawings. This command turns every template in `templates/docs/` into
one SVG for dark and one for light pages in `docs/pictures/`.

```sh
ddev exec bin/console app:docs:pictures
```

What RRMODS shows and does itself is in `tools/rrmods/drawn.json`. It comes from the code of RRMODS 1.1.0, commit
`88678d5`, which [`tools/rrmods/draw.sh`](tools/rrmods/draw.sh) compiles with gcc and runs in a container. After a new
release, run it on the host and draw the pictures again. The sources are on `main`, the tag has only the zip files.

```sh
git clone https://github.com/DJJohanLi/RRMODS.git /tmp/rrmods
tools/rrmods/draw.sh /tmp/rrmods > tools/rrmods/drawn.json
```

## Development

| Command | Checks |
|---|---|
| `ddev composer cs` | Symfony coding standard (`cs-fix` applies it) |
| `ddev composer lint` | YAML syntax of `config/`, `devices/` and the CI workflow |
| `ddev composer stan` | PHPStan level 8 on `src/` and `tests/` |
| `ddev composer test` | PHPUnit, with a fresh SQLite test database built by the migrations |
| `ddev composer test-js` | Node tests of the browser modules in `assets/checklist/` |
| `ddev composer ci` | All of the above, in that order |

[`.github/workflows/ci.yml`](.github/workflows/ci.yml) runs the same checks on every push, plus a gitleaks scan of
the working tree and the full history.

## Authors

Musikverein Schmeiß die Wand an 5 (SdWa5). Org-level documentation lives in the association's
[`docs`](https://github.com/SdWa5/docs) repository.

## License

[MIT](LICENSE), except [`tools/rrmods/draw.c`](tools/rrmods/draw.c), which is built with code of RRMODS and stands
under its licence, the [GPL-3.0 or later](tools/rrmods/LICENSE).

sdwa5-xdj-rr is not affiliated with or endorsed by AlphaTheta or Pioneer DJ. The product names only say which device it
works with.
