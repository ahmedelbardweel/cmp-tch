<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Compass, ListOrdered } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import AppBadge from './AppBadge.vue';
import AppIcon from './AppIcon.vue';
import Unfold from './Unfold.vue';
import UserAvatar from './UserAvatar.vue';
import { restartTour } from '../../utils/tours';

// The person's photo in the header; it opens a box with their details and the way out
const props = defineProps({
    name: { type: String, default: '' },
    role: { type: String, default: '' },
    teacher: { type: Boolean, default: false },
    // A teacher's account pages; they are not in the side menu
    links: { type: Array, default: () => [] },
    // The settings of the site, for those who manage it
    settings: { type: Array, default: () => [] },
    canReorder: { type: Boolean, default: false },
    // Tells whether an address is the open page
    active: { type: Function, default: () => false },
    leaving: { type: Boolean, default: false },
});
const emit = defineEmits(['logout', 'reorder']);

const page = usePage();
const { t } = useNames();
const user = computed(() => page.props.auth.user);
const open = ref(false);
const boxRef = ref(null);
const buttonRef = ref(null);
// Folded until it is asked for, or one of its pages is open
const unfolded = ref(false);
watch(open, (now) => { if (now) unfolded.value = props.settings.some((item) => props.active(item.href)); });

watch(() => page.url, () => { open.value = false; });

const onDocumentClick = (e) => {
    if (open.value && !boxRef.value?.contains(e.target)) open.value = false;
};
const onKeyDown = (e) => {
    if (e.key === 'Escape' && open.value) {
        open.value = false;
        buttonRef.value?.focus();
    }
};
onMounted(() => {
    document.addEventListener('click', onDocumentClick);
    document.addEventListener('keydown', onKeyDown);
});
onUnmounted(() => {
    document.removeEventListener('click', onDocumentClick);
    document.removeEventListener('keydown', onKeyDown);
});

const row = 'w-full min-h-[44px] px-3.5 flex items-center gap-3 text-sm text-ink hover:bg-surface-subtle transition-colors text-start cursor-pointer';
</script>

<template>
    <div ref="boxRef" class="relative">
        <button
            ref="buttonRef"
            type="button"
            :aria-expanded="open"
            aria-haspopup="dialog"
            :aria-label="t('حسابي', 'My account')"
            :class="['flex rounded-full border-2 transition-colors cursor-pointer', open ? 'border-accent' : 'border-border hover:border-border-strong']"
            @click="open = !open"
        >
            <UserAvatar :src="user.avatar_url" :name="name" size="w-8 h-8 text-sm" />
        </button>

        <Transition name="leave">
        <div
            v-if="open"
            role="dialog"
            :aria-label="t('حسابي', 'My account')"
            class="sheet pop-in fixed sm:absolute inset-x-3 sm:inset-x-auto sm:end-0 top-[4.25rem] sm:top-auto sm:mt-2 sm:w-72 bg-surface border border-border rounded-card z-50 max-h-[calc(100dvh-5.5rem)] overflow-y-auto overscroll-contain"
        >
            <div class="p-4 flex items-center gap-3 border-b border-border-subtle">
                <UserAvatar :src="user.avatar_url" :name="name" size="w-14 h-14 text-xl" />
                <div class="min-w-0 space-y-1">
                    <p class="text-sm font-semibold text-ink truncate">{{ name }}</p>
                    <AppBadge v-if="role && role !== name" variant="primary">{{ role }}</AppBadge>
                </div>
            </div>

            <dl class="px-3.5 py-3 space-y-2 border-b border-border-subtle text-xs">
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-ink-secondary shrink-0">{{ t('البريد', 'Email') }}</dt>
                    <dd class="text-ink truncate" dir="ltr">{{ user.email }}</dd>
                </div>
                <div v-if="user.phone" class="flex items-center justify-between gap-3">
                    <dt class="text-ink-secondary shrink-0">{{ t('الجوال', 'Mobile') }}</dt>
                    <dd class="text-ink" dir="ltr">{{ user.phone }}</dd>
                </div>
                <div v-if="teacher" class="flex items-center justify-between gap-3">
                    <dt class="text-ink-secondary shrink-0">{{ t('الاشتراك', 'Subscription') }}</dt>
                    <dd class="text-ink">{{ page.props.freeAccount ? t('حساب مجاني', 'Free account') : t('مشترك', 'Subscribed') }}</dd>
                </div>
            </dl>

            <Link v-for="link in links" :key="link.href" :href="link.href" :class="row" @click="open = false">
                <AppIcon :name="link.icon" size="w-4 h-4" class="text-ink-secondary" />
                <span>{{ link.label }}</span>
            </Link>
            <Link v-if="!links.length" href="/profile" :class="row" @click="open = false">
                <AppIcon name="account" size="w-4 h-4" class="text-ink-secondary" />
                <span>{{ user.can_add_avatar ? t('تعديل حسابي وصورتي', 'Edit my account & photo') : t('تعديل حسابي', 'Edit my account') }}</span>
            </Link>
            <template v-if="settings.length">
                <button type="button" :aria-expanded="unfolded" :class="[row, 'border-t border-border-subtle']" @click="unfolded = !unfolded">
                    <AppIcon name="settings" size="w-4 h-4" class="text-ink-secondary" />
                    <span class="flex-1">{{ t('إعدادات الموقع', 'Site settings') }}</span>
                    <AppIcon name="chevronDown" size="w-4 h-4" :class="['text-ink-secondary transition-transform duration-200', unfolded ? 'rotate-180' : '']" />
                </button>
                <Unfold>
                    <div v-show="unfolded" class="pb-2 ps-7 pe-2">
                        <Link
                            v-for="item in settings"
                            :key="item.href"
                            :href="item.href"
                            :aria-current="active(item.href) ? 'page' : undefined"
                            :class="['min-h-10 px-3.5 flex items-center rounded-full text-sm transition-colors', active(item.href) ? 'bg-primary-soft text-primary-dark font-semibold' : 'text-ink-secondary hover:bg-surface-subtle hover:text-ink']"
                            @click="open = false"
                        >{{ item.label }}</Link>
                    </div>
                </Unfold>
            </template>
            <button v-if="canReorder" type="button" :class="[row, 'border-t border-border-subtle']" @click="open = false; emit('reorder')">
                <ListOrdered class="w-4 h-4 text-ink-secondary" :stroke-width="1.75" aria-hidden="true" />
                <span>{{ t('تغيير ترتيب القائمة', 'Reorder menu') }}</span>
            </button>
            <button v-if="page.props.tours" type="button" :class="[row, canReorder ? '' : 'border-t border-border-subtle']" @click="open = false; restartTour()">
                <Compass class="w-4 h-4 text-ink-secondary" :stroke-width="1.75" aria-hidden="true" />
                <span>{{ t('جولة تعريفية', 'Take the tour') }}</span>
            </button>
            <button type="button" :disabled="leaving" :class="[row, 'border-t border-border-subtle disabled:opacity-50']" @click="emit('logout')">
                <AppIcon name="logout" size="w-4 h-4" class="text-ink-secondary" />
                <span>{{ t('تسجيل الخروج', 'Log out') }}</span>
            </button>
        </div>
        </Transition>
    </div>
</template>
