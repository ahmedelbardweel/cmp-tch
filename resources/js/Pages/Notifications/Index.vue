<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppSelect from '../../Components/UI/AppSelect.vue';
import AppTextarea from '../../Components/UI/AppTextarea.vue';
import FormCard from '../../Components/Form/FormCard.vue';
import FormSection from '../../Components/Form/FormSection.vue';
import FormField from '../../Components/Form/FormField.vue';
import FormChoice from '../../Components/Form/FormChoice.vue';
import AppBadge from '../../Components/UI/AppBadge.vue';
import AppAlert from '../../Components/UI/AppAlert.vue';
import AppPagination from '../../Components/UI/AppPagination.vue';

const props = defineProps({
    roles: Array,
    users: Array,
    broadcasts: Object,
    mail: Object,
});

const { locale, t } = useNames();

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
        <FormCard :title="t('إشعار جديد', 'New alert')" :submit="t('إرسال الإشعار', 'Send alert')" :busy="form.processing" :busy-text="t('جارٍ الإرسال...', 'Sending...')" @submit="submit">
            <FormSection :title="t('لمن؟', 'To')">
                <FormField class="wide" :error="form.errors.target_type">
                    <FormChoice v-model="form.target_type" :label="t('لمن؟', 'To')" :options="[['all', t('الجميع', 'Everyone')], ['role', t('دور', 'A role')], ['user', t('شخص واحد', 'One person')]]" />
                </FormField>
                <AppSelect
                    v-if="form.target_type === 'role'"
                    v-model="form.target_role_id"
                    class="wide"
                    :label="t('الدور', 'Role')"
                    :options="roles.map((r) => ({ value: r.id, label: locale === 'ar' ? r.name_ar : r.name_en }))"
                    :error="form.errors.target_role_id"
                    required
                />
                <AppSelect
                    v-if="form.target_type === 'user'"
                    v-model="form.target_user_id"
                    class="wide"
                    add="user"
                    :label="t('الشخص', 'Person')"
                    :options="users.map((u) => ({ value: u.id, label: `${u.name} (${u.email})` }))"
                    :error="form.errors.target_user_id"
                    required
                />
            </FormSection>

            <FormSection :title="t('الرسالة', 'Message')">
                <AppInput v-model="form.title" class="wide" :label="t('العنوان', 'Title')" :placeholder="t('مثال: ملفات جديدة على المنصة', 'e.g. New files on the site')" :error="form.errors.title" required />
                <AppTextarea v-model="form.body" class="wide" :rows="4" :label="t('النص', 'Text')" :placeholder="t('مثال: أضفنا أوراق عمل بايثون للصف الثالث المتوسط', 'e.g. We added Python worksheets')" :error="form.errors.body" required />
                <AppInput v-model="form.action_url" class="wide" dir="ltr" :label="t('صفحة تفتح عند الضغط', 'Page it opens')" :hint="t('مثل /library أو رابط كامل.', 'Such as /library, or a full address.')" :error="form.errors.action_url" placeholder="/library" />
            </FormSection>

            <FormSection :title="t('الإرسال', 'Delivery')">
                <AppSelect
                    v-model="form.channel"
                    :label="t('يصل عبر', 'Sent by')"
                    :options="[
                        { value: 'both', label: t('الموقع والبريد', 'Site and email') },
                        { value: 'site', label: t('الموقع فقط', 'Site only') },
                        { value: 'email', label: t('البريد فقط', 'Email only') },
                    ]"
                    :error="form.errors.channel"
                />
                <AppSelect
                    v-model="form.type"
                    :label="t('النوع', 'Type')"
                    :options="[
                        { value: 'info', label: t('معلومة', 'Information') },
                        { value: 'success', label: t('خبر سار', 'Good news') },
                        { value: 'warning', label: t('تنبيه', 'Warning') },
                        { value: 'danger', label: t('عاجل', 'Urgent') },
                    ]"
                    :error="form.errors.type"
                />
            </FormSection>
        </FormCard>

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
