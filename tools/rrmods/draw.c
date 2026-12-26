/* SPDX-License-Identifier: GPL-3.0-or-later
 *
 * Lets RRMODS draw its menu, its start screen, waveforms and Color FX outside of an XDJ-RR, and prints them as JSON.
 *
 * menu.c, layered_wave.c and cfx_dsp.h are code of RRMODS and come unchanged from its repository, so this file is under
 * the licence of RRMODS. It only answers what the unit would answer right after loading, with the RRMODS.txt of the
 * release. draw.sh compiles and runs it.
 *
 * Every picture is a set of SVG paths, one per colour. Every waveform is three outlines from the outer band to the
 * core, on a height of 105 rows around row 52.
 */
#include <math.h>

#include "mods/menu/menu.c"
#include "mods/colorfx/cfx_dsp.h"
#include "ui/layered_wave.c"

/* ------------------------------------ the unit ------------------------------------ */
#define MODS 16                          /* on in the RRMODS.txt of the release */

long rrm_now_ms(void) { return 0; }
void rrm_log(const char *format, ...) { (void)format; }
int rrm_core_ready(void) { return 1; }
int rrm_cfg_on(const char *key, int otherwise) { (void)key; return otherwise; }
int rrp_fb1_show(const rrp_view *view) { (void)view; return 0; }
int rrm_module_count(void) { return MODS; }
int rrm_module_loaded(int i) { return i < MODS; }
const char *rrm_module_state(int i, int *state) { *state = i < MODS; return ""; }
int rrm_rrfx_info(int *type, int *on) { *type = 5; *on = 1; return 0; }
const char *rrm_rrfx_name(int type) { (void)type; return "Echo"; }
int rrm_cfx_info(int *bank, int *banks, int *on) { *bank = 0; *banks = 1; *on = 1; return 0; }
int rrm_wave_info(int *on) { *on = 1; return 0; }
int rrm_beatx_info(int *x) { *x = 0; return 0; }
const char *rrm_beatx_name(int x) { (void)x; return "OFF"; }
int rrm_keys_info(int *k) { *k = 0; return 0; }
const char *rrm_keys_name(int k) { (void)k; return "AS EXPORTED"; }
int rrm_slip_info(int st[2][3]) { (void)st; return -1; }
int rrm_deck_info(rrm_deckset *out) { memset(out, 0, sizeof *out); return 0; }
int rrm_screen_playhead_info(int *left) { *left = 1; return 0; }
int rrm_mixer_info(int *eq, int *fx) { *eq = 0; *fx = 0; return 0; }
int rrm_browse_running(void) { return 1; }

/* ------------------------------------- pixels ------------------------------------- */
static void print_color(uint16_t c)
{
    printf("\"#%02x%02x%02x\"", (c >> 11) * 255 / 31, (c >> 5 & 63) * 255 / 63, (c & 31) * 255 / 31);
}

/* A picture as rectangles, one path per colour. The most frequent colour is the ground. */
static void print_picture(const char *name, const uint16_t *pixels, int width, int height)
{
    static uint8_t done[1 << 18];
    static int count[1 << 16];
    memset(done, 0, sizeof done);
    memset(count, 0, sizeof count);
    int ground = 0;
    for (int i = 0; i < width * height; i++)
        if (++count[pixels[i]] > count[ground]) ground = pixels[i];

    printf("  \"%s\": {\n    \"width\": %d,\n    \"height\": %d,\n    \"ground\": ", name, width, height);
    print_color((uint16_t)ground);
    printf(",\n    \"paths\": {");
    count[ground] = 0;
    for (int first = 1, i = 0; i < width * height; i++) {
        uint16_t c = pixels[i];
        if (!count[c]) continue;
        count[c] = 0;
        printf("%s\n      ", first ? "" : ",");
        print_color(c);
        printf(": \"");
        first = 0;
        for (int at = i; at < width * height; at++) {
            if (pixels[at] != c || done[at]) continue;
            int x = at % width, y = at / width, w = 1, h = 1;
            while (x + w < width && pixels[at + w] == c && !done[at + w]) w++;
            for (int fits = 1; y + h < height; h++) {
                for (int k = 0; k < w && fits; k++) fits = pixels[at + h * width + k] == c && !done[at + h * width + k];
                if (!fits) break;
            }
            for (int k = 0; k < h; k++) memset(done + at + k * width, 1, (size_t)w);
            printf("M%d %dh%dv%dh-%dz", x, y, w, h, w);
        }
        printf("\"");
    }
    printf("\n    }\n  }");
}

/* -------------------------------- a made-up beat ---------------------------------- */
#define RATE 44100
#define BPM 128
#define BEAT (RATE * 60 / BPM)
#define BEATS 16
#define ENTRIES 150                      /* per second, as in the analysis of rekordbox */
#define SIZE (RATE / ENTRIES)

static float beat[2 * BEAT * BEATS], wet[2 * BEAT * BEATS];
static double bands[BEAT * BEATS / SIZE][3], loudest;

/* Four on the floor, bass and hats between, claps on two and four, chords off the beat. */
static void make_beat(void)
{
    static const double CHORD[6] = {220, 261.6, 329.6, 440.6, 523.9, 660};
    const double sixteenth = BEAT / 4.0;
    double kick = 0, bass = 0, chord[6] = {0};
    float hat = 0, clap_low = 0, clap_high = 0;
    unsigned seed = 1;
    for (int i = 0; i < BEAT * BEATS; i++) {
        int step = (int)(i / sixteenth) % 16;
        double t = fmod(i, sixteenth) / RATE, since_beat = (double)(i % BEAT) / RATE, out;
        seed = seed * 1103515245u + 12345u;
        float noise = (float)(seed >> 16 & 0x7fff) / 16384.0f - 1.0f;

        kick = i % BEAT ? kick + 2 * M_PI * (48 + 190 * exp(-since_beat * 38)) / RATE : 0;
        out = 0.95 * sin(kick) * exp(-since_beat * 9);

        bass += 55.0 / RATE;
        if (step % 4 == 2) out += 0.42 * (2 * (bass - floor(bass)) - 1) * exp(-t * 7);

        double saws = 0;
        for (int k = 0; k < 6; k++) {
            chord[k] += CHORD[k] / RATE;
            saws += 2 * (chord[k] - floor(chord[k])) - 1;
        }
        int stab = step == 3 || step == 6 || step == 11 || step == 14;
        out += saws * (stab ? 0.143 * exp(-t * 14) : 0.0154);

        hat += 0.55f * (noise - hat);
        out += (noise - hat) * (step % 4 == 2 ? 0.34 * exp(-t * 22) : 0.1 * exp(-t * 90));

        clap_low += 0.09f * (noise - clap_low);
        clap_high += 0.35f * (noise - clap_high);
        if (step % 8 == 4) out += 0.75 * (clap_high - clap_low) * exp(-t * 26);

        beat[2 * i] = beat[2 * i + 1] = (float)(0.8 * out);
    }
}

/* The loudness of every entry below 200 Hz, between and above 2 kHz. */
static void analyse(const float *sound)
{
    enum { LOW, MID_FROM, MID_TO, HIGH, FILTERS };
    cfx_bq filter[FILTERS][2];
    memset(filter, 0, sizeof filter);
    for (int k = 0; k < 2; k++) {
        cfx_bq_set(&filter[LOW][k], 0, 200, 0.7071f, RATE);
        cfx_bq_set(&filter[MID_FROM][k], 1, 200, 0.7071f, RATE);
        cfx_bq_set(&filter[MID_TO][k], 0, 2000, 0.7071f, RATE);
        cfx_bq_set(&filter[HIGH][k], 1, 2000, 0.7071f, RATE);
    }
    for (int e = 0; e < BEAT * BEATS / SIZE; e++) {
        double sum[3] = {0};
        for (int i = e * SIZE; i < (e + 1) * SIZE; i++) {
            float x = 0.5f * (sound[2 * i] + sound[2 * i + 1]), part[FILTERS];
            for (int f = 0; f < FILTERS; f++) {
                part[f] = f == MID_TO ? part[MID_FROM] : x;
                for (int k = 0; k < 2; k++) part[f] = cfx_bq_l(&filter[f][k], part[f]);
            }
            sum[0] += part[LOW] * part[LOW];
            sum[1] += part[MID_TO] * part[MID_TO];
            sum[2] += part[HIGH] * part[HIGH];
        }
        for (int b = 0; b < 3; b++) bands[e][b] = sqrt(sum[b] / SIZE);
    }
}

/* ------------------------------------- waves -------------------------------------- */
#define EXTENT 52                        /* rows above and below the middle of a waveform of the player */

static void print_outline(const unsigned *height, int columns)
{
    int y = EXTENT + 1;
    printf("\"M0 %d", y);
    for (int side = -1; side <= 1; side += 2)
        for (int i = 0, run; i < columns; i += run) {
            int at = side < 0 ? i : columns - 1 - i;
            for (run = 1; i + run < columns && height[at - side * run] == height[at]; run++) {}
            int to = !height[at] ? EXTENT + 1 : side < 0 ? EXTENT - (int)height[at] : EXTENT + 1 + (int)height[at];
            if (to != y) printf("v%d", to - y);
            printf("h%d", -side * run);
            y = to;
        }
    printf("z\"");
}

/* The entries from .. to on as many columns, with the heights that the waveforms of RRMODS have. */
static void print_wave(int from, int to, int columns)
{
    static uint8_t bytes[sizeof bands / sizeof **bands];
    static unsigned height[3][sizeof bands / sizeof *bands];
    for (int e = from; e < to; e++)
        for (int b = 0; b < 3; b++) bytes[3 * (e - from) + b] = (uint8_t)fmin(255, 255 * bands[e][b] / loudest);

    struct xz_layered_data data = {0};
    data.bands = bytes;
    data.count = (uint32_t)(to - from);
    data.normalization = 255;
    for (int c = 0; c < columns; c++) {
        struct xz_layered_col col = {0};
        xz_layered_heights(&data, (uint32_t)(c * (to - from) / columns), (uint32_t)((c + 1) * (to - from) / columns), EXTENT, &col);
        for (int b = 0; b < 3; b++) height[b][c] = col.h[b];
    }
    printf("[");
    for (int b = 0; b < 3; b++) {
        if (b) printf(", ");
        print_outline(height[b], columns);
    }
    printf("]");
}

/* ------------------------------------ effects ------------------------------------- */
static float memory[2 * 65536];
#define MEMORY , memory, (int)(sizeof memory / sizeof *memory)

#define EFFECT(name, needs_memory, set_bpm) \
    static void name(float knob) \
    { \
        static cfx_##name x; \
        memset(&x, 0, sizeof x); \
        memset(memory, 0, sizeof memory); \
        cfx_##name##_init(&x, RATE, knob needs_memory); \
        set_bpm; \
        for (int at = 0, n; at < BEAT * BEATS; at += n) { \
            n = BEAT * BEATS - at < 256 ? BEAT * BEATS - at : 256; \
            cfx_##name##_process(&x, beat + 2 * at, wet + 2 * at, n); \
        } \
    }

EFFECT(fecho, MEMORY, cfx_fecho_bpm(&x, BPM))
EFFECT(pitch, MEMORY, )
EFFECT(noise, , )
EFFECT(gcomp, , cfx_gcomp_bpm(&x, BPM))
EFFECT(space, MEMORY, )
EFFECT(crush, , )
EFFECT(sweep, , cfx_sweep_bpm(&x, BPM))
EFFECT(jet, MEMORY, )
EFFECT(trem, , cfx_trem_bpm(&x, BPM))
EFFECT(zip, MEMORY, cfx_zip_bpm(&x, BPM))
EFFECT(csweep, , )
EFFECT(vowel, , )

static const struct { const char *name; void (*run)(float knob); } EFFECTS[] = {
    {"Filter Echo", fecho}, {"Pitch+", pitch}, {"Noise+", noise}, {"Gate/Comp", gcomp},
    {"Space", space}, {"Crush", crush}, {"Sweep", sweep}, {"Jet", jet},
    {"Tremolo", trem}, {"Zip", zip}, {"Classic Sweep", csweep}, {"Vowel", vowel},
};

#define TURN 0.8f                        /* how far COLOR is turned, 1 = up to the stop */

int main(void)
{
    const int entries = BEAT * BEATS / SIZE, per_beat = entries / BEATS;

    printf("{\n  \"version\": \"%s\",\n", RRM_VERSION);
    snap_take(&g_s);
    draw();
    print_picture("menu", g_px, MW, MH);
    printf(",\n");

    sp_tick(1000);
    sp_tick(1000 + SP_WAIT);
    g_sp_t0 = -SP_MS * 7 / 10;
    sp_draw();
    print_picture("start", g_sppx, SP_W, SP_H);

    make_beat();
    analyse(beat);
    for (int e = 4 * per_beat; e < entries; e++) loudest = fmax(loudest, bands[e][0] + bands[e][1] + bands[e][2]);

    /* 268 columns before the playhead, as in the stock view, and 392 behind it, as with the playhead on the left. */
    printf(",\n  \"track\": ");
    print_wave(4 * per_beat, 4 * per_beat + 268 + 392, 268 + 392);
    printf(",\n  \"beat\": ");
    print_wave(8 * per_beat, 10 * per_beat, 72);

    printf(",\n  \"effects\": {");
    for (size_t f = 0; f < sizeof EFFECTS / sizeof *EFFECTS; f++) {
        printf("%s\n    \"%s\": [", f ? "," : "", EFFECTS[f].name);
        for (int side = -1; side <= 1; side += 2) {
            EFFECTS[f].run(0.5f + 0.5f * TURN * (float)side);
            analyse(wet);
            if (side > 0) printf(", ");
            print_wave(8 * per_beat, 10 * per_beat, 72);
        }
        printf("]");
    }
    printf("\n  }\n}\n");
    return 0;
}
