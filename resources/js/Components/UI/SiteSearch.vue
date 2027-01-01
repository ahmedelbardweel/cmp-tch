<script setup>
import { computed, nextTick, onUnmounted, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Search, X } from 'lucide-vue-next';
import { useNames } from '../../composables/useNames';
import AppIcon from './AppIcon.vue';
import http from '../../utils/http';

// The one search of the site, in the middle of the top bar. What it finds depends on the account:
// the server answers a teacher and an admin differently, and `pages` are the links of their own menu.
const props = defineProps({
    pages: { type: Array, default: () => [] },
    teacher: Boolean,
});

const { t } = useNames();
const open = ref(false);
const words = ref('');
const groups = ref([]);
const state = ref('idle'); // idle | loading | done | failed
const active = ref(0);
const inputRef = ref(null);
const triggerRef = ref(null);
const listRef = ref(null);

const typed = computed(() => words.value.trim());
const label = computed(() => (props.teacher ? t('ابحث عن ملف أو مادة', 'Search files and subjects') : t('ابحث في كل الموقع', 'Search the whole site')));
const placeholder = computed(() => (props.teacher ? t('اسم ملف أو مادة، مثال: بايثون', 'A file or subject, e.g. Python') : t('ملف أو معلم أو فاتورة، مثال: أحمد', 'A file, teacher or invoice, e.g. Ahmed')));
const page = usePage();
const kinds = computed(() => (props.teacher
    ? [['library', t('المواد', 'Subjects')], ['file', t('الملفات', 'Files')], ['course', t('الرخصة المهنية', 'Professional licence')], ...(page.props.storeOpen ? [['store', t('المتجر', 'Store')]] : [])]
    : [['library', t('المواد', 'Subjects')], ['file', t('الملفات', 'Files')], ['users', t('المستخدمون', 'Users')], ['wallet', t('الفواتير', 'Invoices')], ...(page.props.storeOpen ? [['store', t('طلبات المتجر', 'Store orders')]] : []), ['message', t('الرسائل', 'Messages')]]));

// The same spelling forgiveness as the server
const plain = (text) => String(text || '').toLowerCase().replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي');
const pageMatches = computed(() => (typed.value.length < 2 ? [] : props.pages.filter((p) => plain(p.label).includes(plain(typed.value))).slice(0, 5)));

const shown = computed(() => [
    ...(pageMatches.value.length ? [{ key: 'pages', label: t('صفحات الموقع', 'Pages'), icon: 'dashboard', items: pageMatches.value.map((p) => ({ title: p.label, note: p.section, href: p.href })) }] : []),
    ...groups.value,
]);
// Every row in order, for the arrow keys
const rows = computed(() => shown.value.flatMap((g) => [...g.items.map((i) => i.href), ...(g.more ? [g.more] : [])]));
const firstOf = computed(() => {
    let n = 0;
    return shown.value.map((g) => { const at = n; n += g.items.length + (g.more ? 1 : 0); return at; });
});

let timer;
let request;
const stop = () => { clearTimeout(timer); request?.abort(); };
const ask = async () => {
    request = new AbortController();
    const mine = request;
    try {
        const { data } = await http.get('/search', { params: { q: typed.value }, signal: mine.signal });
        groups.value = data.groups;
        state.value = 'done';
    } catch {
        if (mine.signal.aborted) return;
        groups.value = [];
        state.value = 'failed';
    }
};
watch(typed, (value) => {
    stop();
    active.value = 0;
    if (value.length < 2) {
        groups.value = [];
        state.value = 'idle';
        return;
    }
    state.value = 'loading';
    timer = setTimeout(ask, 250);
});
const retry = () => { state.value = 'loading'; ask(); };

const show = () => {
    open.value = true;
    document.body.style.overflow = 'hidden';
    nextTick(() => { inputRef.value?.focus(); inputRef.value?.select(); });
};
const hide = (refocus = false) => {
    open.value = false;
    document.body.style.overflow = '';
    if (refocus) nextTick(() => triggerRef.value?.focus());
};
const move = (step) => {
    if (!rows.value.length) return;
    active.value = (active.value + step + rows.value.length) % rows.value.length;
    nextTick(() => listRef.value?.querySelector('[data-active="true"]')?.scrollIntoView({ block: 'nearest' }));
};
const go = () => {
    const href = rows.value[active.value];
    if (!href || state.value === 'loading') return;
    hide();
    router.visit(href);
};
// Tab stays inside the box
const keepInside = (e) => {
    const all = [...e.currentTarget.querySelectorAll('input, button, a[href]')];
    const edge = e.shiftKey ? all[0] : all[all.length - 1];
    if (document.activeElement === edge) {
        e.preventDefault();
        (e.shiftKey ? all[all.length - 1] : all[0]).focus();
    }
};

onUnmounted(() => { stop(); if (open.value) document.body.style.overflow = ''; });
</script>

<template>
    <button
        ref="triggerRef"
        type="button"
        data-tour="search"
        aria-haspopup="dialog"
        :aria-label="label"
        class="max-md:ms-auto h-9 w-9 md:h-[44px] md:w-full md:max-w-md md:px-4 inline-flex items-center max-md:justify-center gap-3 rounded-full border border-border bg-surface text-ink-muted hover:text-ink hover:border-border-strong transition-colors cursor-pointer shrink-0 md:shrink focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
        @click="show"
    >
        <Search class="w-4 h-4 shrink-0" :stroke-width="1.75" aria-hidden="true" />
        <span class="max-md:hidden text-[16px] truncate">{{ label }}</span>
    </button>

    <Teleport to="body"><Transition name="leave">
        <div v-if="open" class="fade-in fixed inset-0 z-50 flex justify-center items-start md:pt-3 md:px-4" role="dialog" aria-modal="true" :aria-label="label" @keydown.esc="hide(true)" @keydown.tab="keepInside">
            <div class="fixed inset-0 bg-black/55" aria-hidden="true" @click="hide(true)" />

            <div class="sheet window-in relative w-full md:max-w-2xl max-md:h-[100dvh] md:max-h-[80vh] flex flex-col bg-surface md:border md:border-border md:rounded-card overflow-hidden">
                <div class="h-16 md:h-14 px-3 flex items-center gap-2 border-b border-border shrink-0">
                    <div class="relative flex-1 min-w-0">
                    <Search class="absolute start-4 top-1/2 -translate-y-1/2 w-4 h-4 text-ink-muted pointer-events-none" :stroke-width="1.75" aria-hidden="true" />
                    <input
                        ref="inputRef"
                        v-model="words"
                        type="text"
                        inputmode="search"
                        enterkeyhint="search"
                        autocomplete="off"
                        maxlength="80"
                        :aria-label="label"
                        :placeholder="placeholder"
                        class="field w-full ps-10"
                        @keydown.down.prevent="move(1)"
                        @keydown.up.prevent="move(-1)"
                        @keydown.enter.prevent="go"
                    />
                    </div>
                    <button type="button" class="h-10 w-10 inline-flex items-center justify-center rounded-full border border-border bg-surface text-ink-secondary hover:text-ink hover:bg-surface-subtle cursor-pointer shrink-0" :aria-label="t('إغلاق البحث', 'Close search')" @click="hide(true)">
                        <X class="w-4 h-4" :stroke-width="1.75" />
                    </button>
                </div>

                <div ref="listRef" class="flex-1 overflow-y-auto overscroll-contain" aria-live="polite" :aria-busy="state === 'loading'">
                    <!-- Before typing: what can be found -->
                    <div v-if="typed.length < 2" class="p-4 space-y-3">
                        <p class="text-sm text-ink-secondary">{{ t('اكتب حرفين أو أكثر، ويظهر لك ما يطابقها من:', 'Type two letters or more to find:') }}</p>
                        <ul class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                            <li v-for="[icon, name] in kinds" :key="icon" class="min-h-11 px-3 flex items-center gap-2 rounded-ctl border border-border-subtle bg-canvas text-sm text-ink">
                                <AppIcon :name="icon" class="text-accent" />{{ name }}
                            </li>
                        </ul>
                    </div>

                    <template v-else>
                        <section v-for="(group, g) in shown" :key="group.key" class="border-b border-border-subtle last:border-b-0 py-2">
                            <h2 class="px-4 py-1.5 text-xs font-semibold text-ink-muted">{{ group.label }}</h2>
                            <Link
                                v-for="(item, i) in group.items"
                                :key="`${item.href}-${i}`"
                                :href="item.href"
                                :data-active="active === firstOf[g] + i"
                                :class="['mx-2 px-2 py-2 min-h-12 flex items-center gap-3 rounded-ctl transition-colors', active === firstOf[g] + i ? 'bg-primary-soft' : '']"
                                @mousemove="active = firstOf[g] + i"
                                @click="hide()"
                            >
                                <span class="w-8 h-8 inline-flex items-center justify-center rounded-mini border border-border bg-surface-subtle text-ink-secondary shrink-0"><AppIcon :name="group.icon" /></span>
                                <span class="min-w-0">
                                    <bdi class="block text-sm font-medium text-ink truncate">{{ item.title }}</bdi>
                                    <bdi v-if="item.note" class="block text-xs text-ink-secondary truncate">{{ item.note }}</bdi>
                                </span>
                            </Link>
                            <Link
                                v-if="group.more"
                                :href="group.more"
                                :data-active="active === firstOf[g] + group.items.length"
                                :class="['mx-2 px-2 min-h-10 flex items-center rounded-ctl text-sm font-medium text-accent', active === firstOf[g] + group.items.length ? 'bg-primary-soft' : '']"
                                @mousemove="active = firstOf[g] + group.items.length"
                                @click="hide()"
                            >{{ t(`عرض كل النتائج في: ${group.label}`, `All results in ${group.label}`) }}</Link>
                        </section>

                        <div v-if="state === 'loading' && !groups.length" class="p-4 space-y-3">
                            <div v-for="n in 3" :key="n" class="h-10 rounded-ctl bg-surface-subtle animate-pulse" />
                        </div>
                        <p v-else-if="state === 'failed'" class="px-4 py-6 text-center text-sm text-ink-secondary">
                            {{ t('تعذر البحث الآن.', 'The search did not work.') }}
                            <button type="button" class="min-h-10 px-1 font-medium text-accent hover:underline cursor-pointer" @click="retry">{{ t('إعادة المحاولة', 'Try again') }}</button>
                        </p>
                        <div v-else-if="!shown.length" class="px-4 py-8 text-center space-y-1">
                            <p class="text-sm font-medium text-ink">{{ t(`لا توجد نتائج لـ «${typed}»`, `Nothing found for "${typed}"`) }}</p>
                            <p class="text-xs text-ink-secondary">{{ t('جرّب كلمة واحدة أو أقصر.', 'Try one word, or a shorter one.') }}</p>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </Transition></Teleport>
</template>
