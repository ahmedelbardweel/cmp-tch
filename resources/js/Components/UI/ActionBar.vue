<script setup>
// The actions of one thing (edit, hide, move, delete), side by side in one frame and looking alike.
// The look is in app.css, so buttons and links inside need no classes. A main button keeps its colour,
// anything marked "is-danger" is red, "is-icon" is square, and an action on its own has no frame.
defineProps({
    // Fills the width of a card
    wide: Boolean,
});
</script>

<template>
    <div role="group" :class="['action-bar', wide ? 'action-bar-wide' : '']"><slot /></div>
</template>
