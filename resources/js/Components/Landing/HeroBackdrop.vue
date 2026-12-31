<script setup>
// Behind the top of the landing page: the board of a computer in the colours of the logo.
// Drawn here, so there is no picture to download. The lines keep to the edges, away from the words.
const ABOVE = [
    { d: 'M-20 90 H170 L240 160 H420', end: [420, 160], light: 7 },
    { d: 'M-20 150 H120 L200 230 H300', end: [300, 230] },
    { d: 'M330 -20 V40 L380 90 H560 L590 120', end: [590, 120] },
    { d: 'M640 -20 V50 L700 110 H860', end: [860, 110], light: 9 },
    { d: 'M900 -20 V20 L950 70 H1130 L1180 120', end: [1180, 120] },
    { d: 'M1460 60 H1330 L1270 120 V190', end: [1270, 190], light: 8 },
    { d: 'M1460 170 H1390 L1350 210 V330', end: [1350, 330] },
];
const BELOW = [
    { d: 'M-20 610 H50 L100 660 V770 L150 820 H290', end: [290, 820], light: 10 },
    { d: 'M-20 730 H20 L60 770 V920', end: [60, 850] },
    { d: 'M400 920 V870 L450 820 H610', end: [610, 820] },
    { d: 'M560 920 V890 L590 860 H790 L830 820', end: [830, 820], light: 8 },
    { d: 'M900 920 V880 L950 830 H1090 L1130 790', end: [1130, 790] },
    { d: 'M1460 840 H1300 L1240 780 V720', end: [1240, 720], light: 9 },
    { d: 'M1460 690 H1400 L1350 640 V560', end: [1350, 560] },
];
// Each half holds on to its own edge, so a wide screen cuts neither of them off
const HALVES = [
    { traces: ABOVE, fit: 'xMidYMin slice' },
    { traces: BELOW, fit: 'xMidYMax slice' },
];
</script>

<template>
    <div class="backdrop absolute inset-0 pointer-events-none" aria-hidden="true">
        <i class="glow glow-orange" />
        <i class="glow glow-slate" />
        <i class="grid-lines" />
        <!-- On a phone the words take the whole width, so the lines would run under them -->
        <svg v-for="half in HALVES" :key="half.fit" class="absolute inset-0 w-full h-full max-lg:hidden" viewBox="0 0 1440 900" :preserveAspectRatio="half.fit" fill="none" stroke-linejoin="round" stroke-linecap="round">
            <g v-for="(trace, n) in half.traces" :key="n">
                <path :d="trace.d" class="trace" />
                <path v-if="trace.light" :d="trace.d" class="light" pathLength="100" :style="{ animationDuration: `${trace.light}s`, animationDelay: `${n * -1.7}s` }" />
                <circle :cx="trace.end[0]" :cy="trace.end[1]" r="8" :class="trace.light ? 'node-lit' : 'node'" />
                <circle :cx="trace.end[0]" :cy="trace.end[1]" r="3" :class="trace.light ? 'fill-logo' : 'dot'" />
            </g>
        </svg>
    </div>
</template>

<style scoped>
.backdrop {
    --line: color-mix(in srgb, var(--color-ink) 15%, transparent);
    background: var(--color-canvas);
    /* Melts into the section under it */
    mask-image: linear-gradient(to bottom, #000 92%, transparent);
}

.glow {
    position: absolute;
    width: 70vmax;
    aspect-ratio: 1;
    border-radius: 50%;
}

.glow-orange {
    inset-block-start: -38vmax;
    inset-inline-end: -14vmax;
    background: radial-gradient(closest-side, color-mix(in srgb, var(--color-logo) 34%, transparent), transparent);
}

.glow-slate {
    inset-block-end: -36vmax;
    inset-inline-start: -16vmax;
    background: radial-gradient(closest-side, color-mix(in srgb, #5d7272 34%, transparent), transparent);
}

.grid-lines {
    position: absolute;
    inset: 0;
    background-image: linear-gradient(var(--line) 1px, transparent 1px), linear-gradient(90deg, var(--line) 1px, transparent 1px);
    background-size: 56px 56px;
    background-position: center;
    opacity: 0.4;
    mask-image: radial-gradient(75% 75% at 50% 45%, #000, transparent);
}

.trace {
    stroke: var(--line);
    stroke-width: 1.5;
}

.node {
    fill: var(--color-canvas);
    stroke: var(--line);
    stroke-width: 1.5;
}

.node-lit {
    fill: var(--color-canvas);
    stroke: color-mix(in srgb, var(--color-logo) 65%, transparent);
    stroke-width: 1.5;
}

.dot {
    fill: color-mix(in srgb, var(--color-ink) 30%, transparent);
}

.light {
    stroke: var(--color-logo);
    stroke-width: 2;
    stroke-dasharray: 12 200;
    stroke-dashoffset: 12;
    opacity: 0;
}

@media (prefers-reduced-motion: no-preference) {
    /* A light runs along the line to its end, then the line rests */
    .light {
        opacity: 1;
        animation: run linear infinite;
    }

    .glow {
        animation: drift 16s ease-in-out infinite alternate;
    }

    .glow-slate {
        animation-delay: -8s;
    }
}

@keyframes run {
    from {
        stroke-dashoffset: 12;
    }
    55%,
    to {
        stroke-dashoffset: -100;
    }
}

@keyframes drift {
    from {
        translate: -3vmax -1vmax;
    }
    to {
        translate: 4vmax 3vmax;
    }
}
</style>
