# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- TODO: the pinned GitHub Actions still target Node 20 (proposal).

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
