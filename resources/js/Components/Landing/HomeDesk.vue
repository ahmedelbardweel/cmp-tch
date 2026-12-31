<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import wideLight from '../../../images/desk-parts-wide-light.webp';
import wideDark from '../../../images/desk-parts-wide-dark.webp';
import tallLight from '../../../images/desk-parts-tall-light.webp';
import tallDark from '../../../images/desk-parts-tall-dark.webp';

// Everything on the desk lies on one picture sheet, each with its own shadow. An upright screen has a desk of its own.
const DESKS = {
    wide: {
        desk: [1920, 1080],
        sheet: [2000, 2394],
        // x and y on the desk, width, height, x and y on the sheet
        pieces: [
            [-201, -53, 792, 805, 0, 0], // papers
            [1348, -44, 771, 632, 614, 811], // tablet
            [1244, 614, 1065, 625, 0, 1501], // keyboard
            [-167, 632, 608, 684, 0, 811], // notebook
            [269, 690, 360, 511, 1553, 0], // pencil
            [305, -309, 749, 748, 798, 0], // coffee
            [1196, -100, 330, 326, 1071, 1501], // sticky note
            [1108, 874, 323, 375, 1391, 811], // mouse
            [624, 900, 305, 309, 1407, 1501], // code key
            [483, 913, 251, 262, 1720, 811], // usb stick
            [1338, 424, 268, 259, 1718, 1501], // hash key
            [390, 61, 259, 256, 0, 2132], // ctrl key
        ],
    },
    tall: {
        desk: [1080, 1920],
        sheet: [1500, 2291],
        // x and y on the desk, width, height, x and y on the sheet
        pieces: [
            [-111, -180, 751, 785, 0, 0], // papers
            [508, -145, 705, 585, 0, 1454], // tablet
            [481, 277, 273, 278, 1198, 1454], // code key
            [252, 1530, 1069, 657, 0, 791], // keyboard
            [-106, 1552, 540, 635, 757, 0], // notebook
            [112, 1480, 481, 287, 711, 1454], // pencil
            [847, 1419, 279, 325, 1075, 791], // mouse
            [912, 323, 211, 240, 0, 2045], // usb stick
        ],
    },
};
const SHEETS = { wide: { light: wideLight, dark: wideDark }, tall: { light: tallLight, dark: tallDark } };

// Each piece starts past the nearest edge of the desk, straight out from the middle
const place = ([x, y, w, h, sheetX, sheetY], index, { desk: [W, H], sheet: [sheetW, sheetH] }) => {
    const across = x + w / 2 - W / 2;
    const down = y + h / 2 - H / 2;
    const times = 1.08 * Math.min(
        (across > 0 ? W - x : x + w) / Math.abs(across),
        (down > 0 ? H - y : y + h) / Math.abs(down),
    );
    return {
        left: `${(x / W) * 100}%`,
        top: `${(y / H) * 100}%`,
        width: `${(w / W) * 100}%`,
        aspectRatio: `${w} / ${h}`,
        backgroundSize: `${(sheetW / w) * 100}% auto`,
        backgroundPosition: `${(sheetX / (sheetW - w)) * 100}% ${(sheetY / (sheetH - h)) * 100}%`,
        '--from-x': `${((across * times) / w) * 100}%`,
        '--from-y': `${((down * times) / h) * 100}%`,
        '--turn': `${across * down > 0 ? 16 : -16}deg`,
        animationDelay: `${index * 50}ms`,
    };
};
const desks = Object.entries(DESKS).map(([shape, desk]) => ({
    shape,
    sheets: { '--sheet-light': `url("${SHEETS[shape].light}")`, '--sheet-dark': `url("${SHEETS[shape].dark}")` },
    pieces: desk.pieces.map((piece, index) => place(piece, index, desk)),
}));

// The pieces set off together, once their picture has arrived
const ready = ref(false);
let gone = false;
const load = async (source) => {
    const image = new Image();
    image.src = source;
    await image.decode().catch(() => {});
};
onMounted(async () => {
    const sheets = SHEETS[window.matchMedia('(orientation: portrait)').matches ? 'tall' : 'wide'];
    const dark = document.documentElement.classList.contains('dark');
    await load(dark ? sheets.dark : sheets.light);
    if (gone) return;
    ready.value = true;
    // The other look is fetched afterwards, so the desk is there at once when it is chosen
    setTimeout(() => { if (!gone) load(dark ? sheets.light : sheets.dark); }, 2500);
});
onUnmounted(() => { gone = true; });
</script>

<template>
    <div :class="['desk', ready ? 'desk-ready' : '']" aria-hidden="true">
        <div v-for="desk in desks" :key="desk.shape" :class="['desk-top', `desk-${desk.shape}`]" :style="desk.sheets">
            <span v-for="(piece, index) in desk.pieces" :key="index" class="desk-piece" :style="piece" />
        </div>
    </div>
</template>
