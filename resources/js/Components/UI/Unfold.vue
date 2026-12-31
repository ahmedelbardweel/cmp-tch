<script setup>
// What opens under a title grows to its height, and folds back when closed.
// Put one element inside, with v-if or v-show.
const calm = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const move = (el, done, opening) => {
    if (calm() || !el.animate) return done();
    const { paddingTop, paddingBottom } = getComputedStyle(el);
    const shut = { height: '0px', paddingTop: '0px', paddingBottom: '0px', opacity: 0, overflow: 'hidden' };
    const full = { height: `${el.offsetHeight}px`, paddingTop, paddingBottom, opacity: 1, overflow: 'hidden' };
    const run = el.animate(opening ? [shut, full] : [full, shut], { duration: opening ? 200 : 140, easing: 'cubic-bezier(0.2, 0.7, 0.2, 1)' });
    run.onfinish = done;
    run.oncancel = done;
};
</script>

<template>
    <Transition :css="false" @enter="(el, done) => move(el, done, true)" @leave="(el, done) => move(el, done, false)"><slot /></Transition>
</template>
