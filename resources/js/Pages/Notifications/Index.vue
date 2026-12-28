<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useLocale } from '../../composables/useLocale';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppSelect from '../../Components/UI/AppSelect.vue';
import AppTextarea from '../../Components/UI/AppTextarea.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import AppAlert from '../../Components/UI/AppAlert.vue';
import AppPagination from '../../Components/UI/AppPagination.vue';

const props = defineProps({
    roles: Array,
    users: Array,
    broadcasts: Object,
    mail: Object,
});

const { locale } = useLocale();

const form = useForm({
    target_type: 'all',
    target_role_id: props.roles?.[0]?.id || '',
    target_user_id: props.users?.[0]?.id || '',
    channel: 'both',
    type: 'info',
    title: '',
    body: '',
    action_url: '',
});

const submit = () => {
    form.post('/notifications-management/send', {
        preserveScroll: true,
        onSuccess: () => form.reset('title', 'body', 'action_url'),
    });
};

const channelLabel = (ch) => {
    if (locale.value === 'ar') {
        return ch === 'both' ? 'الموقع + البريد' : ch === 'email' ? 'البريد فقط' : 'الموقع فقط';
    }
    return ch === 'both' ? 'Site + Email' : ch === 'email' ? 'Email Only' : 'Site Only';
};

const targetLabel = (b) => {
    if (b.target_type === 'all') return locale.value === 'ar' ? 'جميع المستخدمين' : 'All Users';
    if (b.target_type === 'role') {
        return locale.value === 'ar'
            ? `دور: ${b.target_role?.name_ar || '-'}`
            : `Role: ${b.target_role?.name_en || '-'}`;
    }
    return `${b.target_user?.name || '-'} (${b.target_user?.email || ''})`;
};
</script>

<template>
    <Head :title="locale === 'ar' ? 'الإشعارات' : 'Notifications'" />

    <AppLayout
        :title="locale === 'ar' ? 'الإشعارات' : 'Notifications'"
        :intro="locale === 'ar' ? 'أرسل تنبيهًا للمعلمين في الموقع أو على بريدهم.' : 'Send teachers an alert on the site or by email.'"
    >
        <AppAlert v-if="mail.waiting" variant="info">
            {{ locale === 'ar' ? `رسائل بريد في الطريق: ${mail.waiting}. تُرسل تلقائيًا، ولا حاجة لإبقاء الصفحة مفتوحة.` : `Emails on their way: ${mail.waiting}. They are sent automatically and you can leave this page.` }}
        </AppAlert>
        <AppAlert v-if="mail.failed" variant="danger">
            {{ locale === 'ar' ? `رسائل بريد لم تصل خلال آخر 7 أيام رغم تكرار المحاولة: ${mail.failed}. تأكد من بيانات خادم البريد وحد الإرسال اليومي.` : `Emails that could not be delivered in the last 7 days after several attempts: ${mail.failed}. Check the mail server settings and its daily limit.` }}
        </AppAlert>

        <!-- Manual Notification Composer -->
        <AppCard
            :title="locale === 'ar' ? 'إرسال إشعار يدوي' : 'Send Manual Notification'"
            :subtitle="locale === 'ar' ? 'أرسل إشعاراً عبر الموقع أو البريد الإلكتروني لجميع المستخدمين أو لدور محدد أو لمستخدم بعينه' : 'Send a site or email notification to all users, a specific role, or an individual user'"
        >
            <form @submit.prevent="submit" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <AppSelect
                        v-model="form.target_type"
                        :label="locale === 'ar' ? 'الجمهور المستهدف' : 'Target Audience'"
                        :options="[
                            { value: 'all', label: locale === 'ar' ? 'جميع المستخدمين' : 'All Users' },
                            { value: 'role', label: locale === 'ar' ? 'حسب الدور (Role)' : 'By Role' },
                            { value: 'user', label: locale === 'ar' ? 'مستخدم محدد' : 'Specific User' },
                        ]"
                    />

                    <AppSelect
                        v-if="form.target_type === 'role'"
                        v-model="form.target_role_id"
                        :label="locale === 'ar' ? 'اختر الدور' : 'Select Role'"
                        :options="roles.map((r) => ({ value: r.id, label: locale === 'ar' ? r.name_ar : r.name_en }))"
                        :error="form.errors.target_role_id"
                    />

                    <AppSelect
                        v-if="form.target_type === 'user'"
                        v-model="form.target_user_id"
                        add="user"
                        :label="locale === 'ar' ? 'اختر المستخدم' : 'Select User'"
                        :options="users.map((u) => ({ value: u.id, label: `${u.name} (${u.email})` }))"
                        :error="form.errors.target_user_id"
                    />

                    <AppSelect
                        v-model="form.channel"
                        :label="locale === 'ar' ? 'قناة الإرسال' : 'Delivery Channel'"
                        :options="[
                            { value: 'both', label: locale === 'ar' ? 'الموقع + البريد الإلكتروني' : 'Site + Email' },
                            { value: 'site', label: locale === 'ar' ? 'إشعارات الموقع فقط' : 'Website Only' },
                            { value: 'email', label: locale === 'ar' ? 'البريد الإلكتروني فقط' : 'Email Only' },
                        ]"
                    />

                    <AppSelect
                        v-model="form.type"
                        :label="locale === 'ar' ? 'نوع الإشعار' : 'Notification Type'"
                        :options="[
                            { value: 'info', label: locale === 'ar' ? 'معلومة (Info)' : 'Info' },
                            { value: 'success', label: locale === 'ar' ? 'نجاح (Success)' : 'Success' },
                            { value: 'warning', label: locale === 'ar' ? 'تنبيه (Warning)' : 'Warning' },
                            { value: 'danger', label: locale === 'ar' ? 'عاجل (Important)' : 'Important' },
                        ]"
                    />

                    <AppInput
                        v-model="form.action_url"
                        :label="locale === 'ar' ? 'رابط توجيه (اختياري)' : 'Action URL (optional)'"
                        :hint="locale === 'ar' ? 'صفحة من الموقع مثل /library أو /store، أو رابط كامل' : 'A page such as /library or /store, or a full address'"
                        :error="form.errors.action_url"
                        placeholder="/library"
                        dir="ltr"
                    />
                </div>

                <AppInput
                    v-model="form.title"
                    :label="locale === 'ar' ? 'عنوان الإشعار' : 'Notification Title'"
                    :placeholder="locale === 'ar' ? 'مثال: تحديث جديد على المنصة' : 'e.g. Platform Update Notice'"
                    :error="form.errors.title"
                    required
                />

                <AppTextarea
                    v-model="form.body"
                    :rows="4"
                    :label="locale === 'ar' ? 'نص الإشعار' : 'Notification Message'"
                    :placeholder="locale === 'ar' ? 'مثال: أضفنا أوراق عمل بايثون للصف الثالث المتوسط' : 'e.g. We added Python worksheets'"
                    :error="form.errors.body"
                    required
                />

                <AppButton type="submit" variant="primary" :disabled="form.processing">
                    {{ locale === 'ar' ? 'إرسال الإشعار الآن' : 'Send Notification Now' }}
                </AppButton>
            </form>
        </AppCard>

        <!-- Broadcast History -->
        <AppCard
            data-tour="list"
            :title="locale === 'ar' ? 'سجل الإشعارات المرسلة يدوياً' : 'Sent Notifications History'"
            :padding="false"
        >
            <!-- Mobile Cards -->
            <div class="md:hidden divide-y divide-border-subtle">
                <div v-for="b in broadcasts.data" :key="`m-${b.id}`" class="p-4 space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <p class="font-semibold text-sm text-ink break-words">{{ b.title }}</p>
                        <AppBadge :variant="b.channel === 'both' ? 'accent' : 'primary'" class="shrink-0">
                            {{ channelLabel(b.channel) }}
                        </AppBadge>
                    </div>
                    <p class="text-xs text-ink-secondary line-clamp-2">{{ b.body }}</p>
                    <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-ink-muted pt-1 border-t border-border-subtle">
                        <span>{{ targetLabel(b) }} ({{ b.recipients_count }})</span>
                        <span>{{ new Date(b.created_at).toLocaleDateString() }}</span>
                    </div>
                </div>
                <p v-if="!broadcasts.data?.length" class="p-6 text-center text-sm text-ink-secondary">
                    {{ locale === 'ar' ? 'لا توجد إشعارات مرسلة بعد.' : 'No broadcasts sent yet.' }}
                </p>
            </div>

            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead class="bg-surface-subtle border-b border-border text-ink-secondary">
                        <tr>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'العنوان' : 'Title' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'المستهدفون' : 'Target' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'القناة' : 'Channel' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'المستلمون' : 'Recipients' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'المرسل' : 'Sent By' }}</th>
                            <th class="px-4 py-2.5 text-start font-medium">{{ locale === 'ar' ? 'الوقت' : 'Date' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        <tr v-for="b in broadcasts.data" :key="b.id" class="hover:bg-canvas transition">
                            <td class="px-4 py-3">
                                <p class="font-medium text-ink">{{ b.title }}</p>
                                <p class="text-xs text-ink-muted line-clamp-1">{{ b.body }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs text-ink-secondary">{{ targetLabel(b) }}</td>
                            <td class="px-4 py-3">
                                <AppBadge :variant="b.channel === 'both' ? 'accent' : 'primary'">
                                    {{ channelLabel(b.channel) }}
                                </AppBadge>
                            </td>
                            <td class="px-4 py-3 font-medium text-ink">{{ b.recipients_count }}</td>
                            <td class="px-4 py-3 text-xs text-ink-secondary">{{ b.sender?.name || '-' }}</td>
                            <td class="px-4 py-3 text-xs text-ink-muted">{{ new Date(b.created_at).toLocaleString() }}</td>
                        </tr>
                        <tr v-if="!broadcasts.data.length">
                            <td colspan="6" class="px-4 py-6 text-center text-ink-muted">
                                {{ locale === 'ar' ? 'لم يتم إرسال أي إشعارات يدوية بعد.' : 'No manual notifications sent yet.' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <AppPagination :paginator="broadcasts" />
        </AppCard>
    </AppLayout>
</template>
