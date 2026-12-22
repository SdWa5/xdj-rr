# Firmware and mods

What is loaded on the association's XDJ-RR, recorded here because it changes what some of the
controls in the [service test mode](../devices/xdj-rr.yaml) do in normal play.

## Firmware

The unit runs stock AlphaTheta firmware **1.08** (current release, 13 May 2025). RRMODS below needs
exactly 1.08.

Update: put `XDJRR.UPD` from the official `XDJ-RR_v108.zip` on the root of a FAT32 stick. Enter
update mode with the unit **off** and **no USB cable** connected, hold **USB1 STOP** and
**RELOOP/EXIT** while switching on, then insert the stick into **USB1** (never USB2). This is a
different button combo from the service test mode (DECK 1 MEMORY + DECK 1 TEMPO RANGE on power-on).

## RRMODS

[RRMODS](https://github.com/DJJohanLi/RRMODS) v1.1.0 (GPLv3, not affiliated with AlphaTheta) is a
**RAM-only** mod. It loads from a FAT32 stick with `autoexec.bin` and `RRMODS.txt` at the root,
inserted after the unit has fully booted. Nothing is written to the unit, so a **power-cycle
returns it to stock**. It switches on features the hardware already has and adds a few new ones:

- **All 8 Beat FX** (stock reaches 3): hold **BEAT ◀ + ▶** ~1.2 s to select.
- **12 extra Color FX in 4 banks**: hold a Color FX button ~1 s to switch bank.
- **PARAMETER** on the AUX knob (AUX gain off), **FX EQ** on the mic EQ knobs (mic off),
  **DJM-600 +12 dB** channel EQ.
- **Slip, reverse, vinyl brake** on SHIFT (see below).
- Beat jump pages 3–4, 3-band waveforms, FLAC playback, key notation, screenshots.
- **Stems** (vocals / harmonics / drums), pre-baked onto the USB stick: hold **BEAT LOOP** ~0.5 s,
  then the four pads switch the stems.
- **MODS menu**: **SHIFT + MENU**.

Recommended: set UTILITY → Power Management to OFF, so auto-standby (a fresh boot) does not drop the
mods.

## Relation to the checklist

The service test mode, and this app's checklist, runs on stock firmware behaviour. With RRMODS
loaded in normal play, some controls do more than their stock job, so a control that passes the
test can still behave differently live:

| Control | Stock | With RRMODS (held / SHIFT) |
|---|---|---|
| SHIFT + MEMORY | store memory cue | slip on/off |
| SHIFT + DELETE | delete memory cue | reverse / censor |
| SHIFT + AUX knob | aux gain | vinyl brake / spin-up time |
| BEAT ◀ + ▶ (hold) | step beat value | Beat FX select (all 8) |
| Color FX button (hold) | — | switch Color FX bank |
| BEAT LOOP (hold) | beat loop | stems mode on the pads |

A faulty control in the checklist keeps its documented workaround; RRMODS adds capability but is not
a repair.

The checklist names AUX TRIM, MIC LEVEL and the two MIC EQ knobs as donor candidates. RRMODS gives all
of them but MIC LEVEL a job, so only MIC LEVEL is a donor without a loss there.
