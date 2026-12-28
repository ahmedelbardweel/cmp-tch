<script setup>
import { computed, onMounted, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import { KINDS } from '../../utils/quickAdd';

// First option of a list: adds to the list without leaving the page. See utils/quickAdd.js
const props = defineProps({
    kind: { type: String, required: true },
    // Sent with the name, such as the stage of a new grade
    extra: { type: Object, default: () => ({}) },
    // A second question when the page does not know the answer: { field, label, options: [{ id, label }] }
    choices: { type: Object, default: null },
    // Existing names to pick from instead of typing
    names: { type: Array, default: () => [] },
});
const emit = defineEmits(['added']);

const page = usePage();
const { locale } = useNames();
const allowed = computed(() => (page.props.auth?.user?.permissions || []).includes(KINDS[props.kind].can));
const option = ref(null);
onMounted(() => {
    if (option.value) option.value.quickAdd = () => ({ ...props, added: (id) => emit('added', id) });
});
</script>

<template>
    <option v-if="allowed" ref="option" value="__add" class="font-semibold text-accent">+ {{ KINDS[kind][locale === 'ar' ? 'ar' : 'en'][0] }}</option>
</template>
