# XDJ-RR modding

[RRMODS](https://github.com/DJJohanLi/RRMODS) by Johan Li switches on features that are built into the Pioneer XDJ-RR
but out of reach, and adds new ones. It runs from a USB stick in the memory of the unit and installs nothing. Switching
the unit off and on brings back the stock firmware. RRMODS is free software (GPL-3.0 or later) and not affiliated with
AlphaTheta. Our XDJ-RR runs version 1.1.0 of it.

![XDJ-RR from above, with the nine places where RRMODS adds functions](pictures/unit.svg)

## What you get

| No. | What | Where |
|---|---|---|
| 1 | All 8 Beat FX instead of 3 | Hold BEAT ◀ + ▶ for 1.2 s, tap to choose, hold again |
| 1 | Free time for the Beat FX, to the millisecond | SHIFT + LEVEL/DEPTH |
| 1 | Beat FX on the microphone or AUX | SHIFT + Beat FX channel switch |
| 2 | 12 more Color FX in 4 banks | Hold a Color FX button for 1 s |
| 3 | A PARAMETER knob for the Color FX | AUX knob, while the AUX switch is OFF |
| 3 | Vinyl brake and spin-up | SHIFT + AUX knob |
| 4 | An EQ for the effects alone | MIC EQ knobs, while the MIC switch is OFF |
| 5 | Slip | SHIFT + MEMORY |
| 5 | Reverse, or slip reverse while slip is on | SHIFT + DELETE |
| 6 | Stems, made on a computer before | Hold BEAT LOOP for 0.5 s, then the pads |
| 6 | Beat jumps of 16 to 128 beats | BEAT JUMP again on page 2 |
| 7 | Waveforms in 3 bands, more of the track ahead, FLAC files | On from the start |
| 8 | Screenshots | SHIFT + TAG LIST |
| 9 | MODS menu, also for backspin, reverse roll, channel EQ up to +12 dB and key notation | SHIFT + MENU |

The [manual of RRMODS](https://github.com/DJJohanLi/RRMODS#the-features-in-detail) explains each of them, and
`RRMODS.txt` on the stick switches them on and off. The pictures here are drawn, and the effects, the menu and the start
screen come from the code of RRMODS itself.

### Waveforms

Bass, mids and highs come from the analysis on your stick. A track that an older rekordbox exported keeps the stock
waveform until you export it again.

![The same moment of a track twice, with the playhead in the middle and on the left, where more of the track ahead is on the screen](pictures/waveform.svg)

### Color FX

Two beats of a made-up track through each effect. The bank stays until you hold another button, and DUB ECHO brings the
stock effects back.

![Waveforms of the 12 Color FX in banks 2 to 4, with COLOR turned left and turned right](pictures/color-fx.svg)

### Slip and brake

With slip on, the playhead is yellow and the track runs on in the background. Scratch or reverse, let go, and it goes on
as if nothing had happened. A slip reverse ends by itself after 8 beats.

![Slip reverse as the place in the track over time, and the time to a stop for three positions of the AUX knob](pictures/slip.svg)

### MODS menu

Turn the rotary selector to move, push it to choose, and BACK goes one step back. A change here lasts until the unit
goes off, and `RRMODS.txt` keeps what you want every time.

![MODS menu with the settings it has after loading](pictures/menu.svg)

## What you need

- An XDJ-RR on firmware [1.08](#firmware-108). On any other version RRMODS changes nothing.
- A USB stick formatted as FAT32. Your music can be on the same stick.
- The zip file of the [newest release](https://github.com/DJJohanLi/RRMODS/releases/latest)

## Load it

1. Unzip the file and copy `autoexec.bin` and `RRMODS.txt` to the stick, outside of any folder. This is needed once.
2. Switch the XDJ-RR on and wait until it has fully booted.
3. Insert the stick. After a few seconds the screen shows for 3 seconds how many mods are loaded.

![Start screen of RRMODS 1.1.0 with 16 mods loaded](pictures/start.svg)

RRMODS stays until the unit goes off, also without the stick. Set Power Management in UTILITY to OFF, because waking up
from standby is a fresh start without the mods.

Try it at home before a set. RRMODS comes without any warranty, and its manual lists the
[known issues](https://github.com/DJJohanLi/RRMODS#good-to-know).

## Firmware 1.08

AlphaTheta released it on 13 May 2025. The file is on the
[firmware page](https://support.alphatheta.com/en-US/articles/4405088896665) of the XDJ-RR, and the
[update guide](https://support.alphatheta.com/en-US/articles/4413945933209) leads through the update.

The update starts with **USB1 STOP** and **RELOOP/EXIT** held while switching on. The service test mode of the unit
starts with other buttons, DECK 1 MEMORY and DECK 1 TEMPO RANGE.

## Service checklist

The checklist of the [DJ gear service app](../README.md) tests the stock functions. With RRMODS loaded, the controls in
the table above do more, so a control that passes the test can still behave differently live. RRMODS adds functions and
repairs none. A faulty control keeps the workaround that the checklist names.

The checklist names AUX TRIM, MIC LEVEL and the two MIC EQ knobs as donor candidates. RRMODS gives all of them but MIC
LEVEL a job, so only MIC LEVEL is a donor without a loss there.
