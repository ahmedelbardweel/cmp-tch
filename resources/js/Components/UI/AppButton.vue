<script setup>
import { computed } from 'vue';
import { LoaderCircle } from 'lucide-vue-next';
import { ACTIONS } from '../../utils/actions';

const props = defineProps({
    // What the button does: add, save, edit, delete... It gives the colour and the icon (utils/actions.js)
    action: {
        type: String,
        default: '',
    },
    // Only to differ from the colour of the action
    variant: {
        type: String,
        default: '', // primary, accent, success, secondary, soft, ghost, danger
    },
    size: {
        type: String,
        default: 'md', // sm, md, lg
    },
    type: {
        type: String,
        default: 'button',
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    // Turns the icon into a spinner while the action runs
    loading: {
        type: Boolean,
        default: false,
    },
});

const kind = computed(() => ACTIONS[props.action]);
const look = computed(() => props.variant || kind.value?.variant || 'primary');
// A second "add" beside a main one stays white, and its icon keeps the colour of adding
const iconColour = computed(() => (look.value === 'secondary' && kind.value?.variant === 'accent' ? 'text-accent' : ''));

const classes = computed(() => {
    const base =
        'inline-flex items-center justify-center gap-2 font-medium rounded-[5px] transition duration-150 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30 disabled:opacity-50 disabled:pointer-events-none cursor-pointer';

    const variants = {
        primary: 'bg-primary text-white border border-primary hover:bg-primary-hover',
        accent: 'bg-accent text-on-accent border border-accent hover:bg-accent-hover',
        success: 'is-success bg-success-soft text-success border border-success/30 hover:border-success',
        secondary: 'bg-surface text-ink border border-border hover:bg-surface-subtle hover:border-border-strong',
        soft: 'bg-primary-soft text-primary-dark border border-transparent hover:bg-primary-muted',
        ghost: 'bg-transparent text-ink-secondary border border-transparent hover:bg-primary-soft hover:text-primary-dark',
        // Quiet, so the main action beside it is the one that stands out
        danger: 'is-danger bg-danger/10 text-danger border border-danger/30 hover:border-danger',
    };

    const sizes = {
        sm: 'min-h-[36px] sm:min-h-0 px-3 py-1.5 text-xs',
        md: 'min-h-[42px] sm:min-h-0 px-4 py-2 text-sm',
        lg: 'min-h-[44px] px-5 py-2.5 text-base',
    };

    // The arrow of "next" comes after the word
    return [props.action === 'next' && 'flex-row-reverse', base, variants[look.value] || variants.primary, sizes[props.size] || sizes.md];
});
</script>

<template>
    <button :type="type" :disabled="disabled || loading" :aria-busy="loading || undefined" :class="classes">
        <LoaderCircle v-if="loading" class="w-4 h-4 shrink-0 animate-spin" :stroke-width="1.75" aria-hidden="true" />
        <component :is="kind.icon" v-else-if="kind" :class="['w-4 h-4 shrink-0', iconColour]" :stroke-width="1.75" aria-hidden="true" />
        <slot />
    </button>
</template>
