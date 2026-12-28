<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Check, CheckCheck, Mail, MessageSquare, Phone, Search, Trash2 } from 'lucide-vue-next';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import AppButton from '../../Components/UI/AppButton.vue';

const props = defineProps({
    messages: Object,
    counts: Object,
    filters: Object,
});

const { locale } = useLocale();
const search = ref(props.filters?.search || '');
const currentStatus = ref(props.filters?.status || 'all');

const applyFilters = (status = currentStatus.value) => {
    currentStatus.value = status;
    router.get(
        '/contact-messages',
        { status, search: search.value || undefined },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

const setStatus = (msg, status) => {
    router.patch(`/contact-messages/${msg.id}/status`, { status }, { preserveScroll: true });
};

const removeMessage = (msg) => {
    const confirmText =
        locale.value === 'ar'
            ? `هل أنت متأكد من حذف رسالة «${msg.name}»؟`
            : `Are you sure you want to delete the message from "${msg.name}"?`;
    if (window.confirm(confirmText)) {
        router.delete(`/contact-messages/${msg.id}`, { preserveScroll: true });
    }
};

const statusBadgeVariant = (status) => {
    if (status === 'new') return 'warning';
    if (status === 'replied') return 'success';
    return 'neutral';
};

const statusLabel = (status) => {
    if (locale.value === 'ar') {
        if (status === 'new') return 'جديد';
        if (status === 'replied') return 'تم الرد';
        return 'مقروء';
    }
    if (status === 'new') return 'New';
    if (status === 'replied') return 'Replied';
    return 'Read';
};

const formatDate = (value) => {
    if (!value) return '';
    try {
        return new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-SA' : 'en-US', {
            dateStyle: 'medium',
            timeStyle: 'short',
        }).format(new Date(value));
    } catch {
        return value;
    }
};

const whatsappLink = (phone) => {
    const digits = String(phone || '').replace(/\D+/g, '');
    return digits ? `https://wa.me/${digits}` : '';
};

const tabs = [
    { key: 'all', ar: 'الكل', en: 'All' },
    { key: 'new', ar: 'جديد', en: 'New' },
    { key: 'read', ar: 'مقروء', en: 'Read' },
    { key: 'replied', ar: 'تم الرد', en: 'Replied' },
];
</script>

<template>
    <Head :title="locale === 'ar' ? 'رسائل التواصل' : 'Contact Messages'" />

    <AppLayout
        :title="locale === 'ar' ? 'رسائل التواصل' : 'Contact Messages'"
        :intro="locale === 'ar' ? 'ما أرسله الزوار من صفحة «تواصل معنا».' : 'What visitors sent from the contact page.'"
    >
        <template #actions>
            <Link href="/landing-management">
                <AppButton variant="secondary" size="sm" class="min-h-[42px] sm:min-h-0">
                    {{ locale === 'ar' ? 'إعدادات قسم التواصل' : 'Contact Section Settings' }}
                </AppButton>
            </Link>
        </template>
        <template #toolbar>
                <div class="w-full flex flex-wrap items-center gap-2">
                    <button
                        v-for="tab in tabs"
                        :key="tab.key"
                        type="button"
                        @click="applyFilters(tab.key)"
                        :class="[
                            'min-h-[40px] px-3.5 rounded-[5px] text-sm font-medium border transition inline-flex items-center gap-2 cursor-pointer',
                            currentStatus === tab.key
                                ? 'bg-primary text-white border-primary'
                                : 'bg-canvas text-ink-secondary border-border hover:bg-surface-subtle hover:text-ink',
                        ]"
                    >
                        <span>{{ locale === 'ar' ? tab.ar : tab.en }}</span>
                        <span
                            :class="[
                                'px-1.5 py-0.5 rounded-[4px] text-xs tabular-nums',
                                currentStatus === tab.key ? 'bg-white/20 text-white' : 'bg-surface border border-border-subtle text-ink-muted',
                            ]"
                        >
                            {{ counts?.[tab.key] ?? 0 }}
                        </span>
                    </button>
                </div>

                <form class="w-full flex flex-col sm:flex-row gap-2" @submit.prevent="applyFilters(currentStatus)">
                    <div class="relative flex-1">
                        <Search class="w-4 h-4 text-ink-muted absolute top-1/2 -translate-y-1/2 start-3 pointer-events-none" :stroke-width="1.75" />
                        <input
                            v-model="search"
                            type="search"
                            :placeholder="locale === 'ar' ? 'الاسم أو الجوال، مثال: أحمد' : 'Name or phone, e.g. Ahmed'"
                            class="w-full min-h-[44px] rounded-[5px] border border-border bg-canvas ps-9 pe-3 text-[16px] text-ink focus:outline-none focus:border-primary"
                        />
                    </div>
                    <AppButton type="submit" variant="primary" class="min-h-[44px] sm:w-auto w-full">
                        {{ locale === 'ar' ? 'بحث' : 'Search' }}
                    </AppButton>
                </form>
        </template>

        <div class="space-y-5">

            <!-- Messages List -->
            <div v-if="messages?.data?.length" class="space-y-3">
                <article
                    v-for="msg in messages.data"
                    :key="msg.id"
                    :class="[
                        'bg-surface border rounded-[5px] p-4 sm:p-5 space-y-3.5',
                        msg.status === 'new' ? 'border-accent/50' : 'border-border',
                    ]"
                >
                    <div class="flex flex-wrap items-start justify-between gap-2.5 pb-3 border-b border-border-subtle">
                        <div class="w-full space-y-1 min-w-0">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="text-base font-bold text-primary-dark break-words">{{ msg.subject }}</h3>
                                <AppBadge class="shrink-0" :variant="statusBadgeVariant(msg.status)">
                                    {{ statusLabel(msg.status) }}
                                </AppBadge>
                            </div>
                            <p class="text-xs sm:text-sm text-ink-secondary">
                                <span class="font-semibold text-ink">{{ msg.name }}</span>
                                <span class="mx-1.5 text-ink-muted">•</span>
                                <span class="text-ink-muted">{{ formatDate(msg.created_at) }}</span>
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <a
                                :href="`mailto:${msg.email}`"
                                class="min-h-[36px] px-2.5 rounded-[5px] border border-border bg-canvas hover:bg-surface-subtle text-ink-secondary hover:text-ink inline-flex items-center gap-1.5 transition"
                                dir="ltr"
                            >
                                <Mail class="w-3.5 h-3.5 text-accent shrink-0" :stroke-width="1.75" />
                                <span class="font-mono break-all">{{ msg.email }}</span>
                            </a>
                            <a
                                v-if="msg.phone"
                                :href="`tel:${msg.phone}`"
                                class="min-h-[36px] px-2.5 rounded-[5px] border border-border bg-canvas hover:bg-surface-subtle text-ink-secondary hover:text-ink inline-flex items-center gap-1.5 transition"
                                dir="ltr"
                            >
                                <Phone class="w-3.5 h-3.5 text-accent shrink-0" :stroke-width="1.75" />
                                <span class="font-mono">{{ msg.phone }}</span>
                            </a>
                            <a
                                v-if="msg.phone && whatsappLink(msg.phone)"
                                :href="whatsappLink(msg.phone)"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="min-h-[36px] px-2.5 rounded-[5px] bg-[#16A34A] hover:bg-[#15803D] text-white inline-flex items-center gap-1.5 font-medium transition"
                            >
                                <span>{{ locale === 'ar' ? 'واتساب' : 'WhatsApp' }}</span>
                            </a>
                        </div>
                    </div>

                    <p class="text-sm text-ink leading-relaxed whitespace-pre-line break-words">
                        {{ msg.message }}
                    </p>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-border-subtle">
                        <div class="flex flex-wrap items-center gap-2">
                            <AppButton
                                v-if="msg.status !== 'read'"
                                type="button"
                                size="sm"
                                variant="secondary"
                                class="min-h-[40px]"
                                @click="setStatus(msg, 'read')"
                            >
                                <Check class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                                <span>{{ locale === 'ar' ? 'تحديد كمقروء' : 'Mark Read' }}</span>
                            </AppButton>
                            <AppButton
                                v-if="msg.status !== 'replied'"
                                type="button"
                                size="sm"
                                variant="soft"
                                class="min-h-[40px]"
                                @click="setStatus(msg, 'replied')"
                            >
                                <CheckCheck class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                                <span>{{ locale === 'ar' ? 'تم الرد' : 'Mark Replied' }}</span>
                            </AppButton>
                        </div>

                        <AppButton
                            type="button"
                            size="sm"
                            variant="danger"
                            class="min-h-[40px]"
                            @click="removeMessage(msg)"
                        >
                            <Trash2 class="w-3.5 h-3.5 shrink-0" :stroke-width="1.75" />
                            <span>{{ locale === 'ar' ? 'حذف' : 'Delete' }}</span>
                        </AppButton>
                    </div>
                </article>
            </div>

            <!-- Empty State -->
            <div v-else class="bg-surface border border-border rounded-[5px] p-10 text-center space-y-2">
                <MessageSquare class="w-8 h-8 text-ink-muted mx-auto" :stroke-width="1.5" />
                <p class="text-sm font-medium text-ink">
                    {{ locale === 'ar' ? 'لا توجد رسائل تواصل حالياً.' : 'No contact messages found.' }}
                </p>
                <p class="text-xs text-ink-muted">
                    {{ locale === 'ar' ? 'عندما يرسل الزوار رسالة من قسم «تواصل معنا» ستظهر هنا فوراً.' : 'Messages submitted via the Contact Us section will appear here.' }}
                </p>
            </div>

            <!-- Pagination -->
            <div v-if="messages?.links?.length > 3" class="flex flex-wrap items-center justify-center gap-1.5 pt-2">
                <template v-for="(link, idx) in messages.links" :key="idx">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        :class="[
                            'min-h-[38px] px-3 rounded-[5px] border text-xs inline-flex items-center justify-center transition',
                            link.active
                                ? 'bg-primary text-white border-primary font-semibold'
                                : 'bg-surface border-border text-ink-secondary hover:bg-surface-subtle',
                        ]"
                        v-html="link.label"
                    />
                    <span
                        v-else
                        class="min-h-[38px] px-3 rounded-[5px] border border-border-subtle text-xs text-ink-muted inline-flex items-center justify-center"
                        v-html="link.label"
                    />
                </template>
            </div>
        </div>
    </AppLayout>
</template>
