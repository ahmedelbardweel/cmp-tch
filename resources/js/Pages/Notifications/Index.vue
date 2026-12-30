<script setup>
import { computed, ref } from 'vue';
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
import AppButton from '../../Components/UI/AppButton.vue';
import AppAlert from '../../Components/UI/AppAlert.vue';
import AppPagination from '../../Components/UI/AppPagination.vue';

const props = defineProps({
    roles: Array,
    users: Array,
    // How many people a message to everyone reaches
    everyone: { type: Number, default: 0 },
    broadcasts: Object,
    mail: Object,
});

const { locale, t, nameOf } = useNames();
// Coming back from the second page of the list, the list is open
const tab = ref(props.broadcasts?.current_page > 1 ? 'sent' : 'new');

const form = useForm({
    target_type: 'all',
    target_role_id: props.roles?.[0]?.id || '',
    target_user_id: '',
    channel: 'both',
    type: 'info',
    title: '',
    body: '',
    action_url: '',
});

// ---- Who gets it
const personSearch = ref('');
const people = computed(() => {
    const words = personSearch.value.trim().toLowerCase();
    return props.users.filter((u) => !words || u.id === form.target_user_id || `${u.name} ${u.email}`.toLowerCase().includes(words));
});
const person = computed(() => props.users.find((u) => u.id === Number(form.target_user_id)));
const role = computed(() => props.roles.find((r) => r.id === Number(form.target_role_id)));
const reach = computed(() => ({ all: props.everyone, role: role.value?.people ?? 0, user: person.value ? 1 : 0 })[form.target_type]);

// ---- The page it opens: chosen by name, or any address
const pages = computed(() => [
    ['', t('لا تفتح صفحة', 'No page')],
    ['/library', t('موادي', 'My subjects')],
    ['/courses', t('الرخصة المهنية', 'Professional licence')],
    ['/subscriptions', t('الباقات والاشتراك', 'Plans')],
    ['/store', t('المتجر', 'Store')],
    ['other', t('رابط آخر', 'Another address')],
]);
const chosenPage = ref('');
const choosePage = (value) => {
    chosenPage.value = value;
    form.action_url = value === 'other' ? '' : value;
};

const submit = () => {
    if (reach.value > 1 && !confirm(t(`سيصل هذا الإشعار إلى ${reach.value} مستخدم، ولا يمكن سحبه بعد الإرسال. هل ترسله؟`, `This will reach ${reach.value} users and cannot be taken back. Send it?`))) return;
    form.post('/notifications-management/send', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('title', 'body', 'action_url');
            chosenPage.value = '';
        },
    });
};

const tones = { info: 'border-s-primary', success: 'border-s-success', warning: 'border-s-accent', danger: 'border-s-danger' };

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
            ? `${b.target_role?.name_ar || '-'}`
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
        <template #toolbar>
            <div role="tablist" class="flex rounded-[5px] border border-border overflow-hidden max-sm:w-full">
                <button
                    v-for="[key, label] in [['new', t('إشعار جديد', 'New alert')], ['sent', t(`المرسلة (${broadcasts.total})`, `Sent (${broadcasts.total})`)]]"
                    :key="key"
                    type="button"
                    role="tab"
                    :aria-selected="tab === key"
                    :class="['min-h-[44px] px-5 max-sm:flex-1 text-sm font-medium transition-colors cursor-pointer', tab === key ? 'bg-primary text-white' : 'bg-surface text-ink-secondary hover:text-ink']"
                    @click="tab = key"
                >{{ label }}</button>
            </div>
        </template>

        <AppAlert v-if="mail.waiting" variant="info">
            {{ locale === 'ar' ? `رسائل بريد في الطريق: ${mail.waiting}. تُرسل تلقائيًا، ولا حاجة لإبقاء الصفحة مفتوحة.` : `Emails on their way: ${mail.waiting}. They are sent automatically and you can leave this page.` }}
        </AppAlert>
        <AppAlert v-if="mail.failed" variant="danger">
            {{ locale === 'ar' ? `رسائل بريد لم تصل خلال آخر 7 أيام رغم تكرار المحاولة: ${mail.failed}. تأكد من بيانات خادم البريد وحد الإرسال اليومي.` : `Emails that could not be delivered in the last 7 days after several attempts: ${mail.failed}. Check the mail server settings and its daily limit.` }}
        </AppAlert>

        <FormCard v-if="tab === 'new'" :title="t('إشعار جديد', 'New alert')" @submit="submit">
            <FormSection :title="t('1. لمن؟', '1. To')">
                <FormField class="wide" :error="form.errors.target_type">
                    <FormChoice v-model="form.target_type" :label="t('لمن؟', 'To')" :options="[['all', t('الجميع', 'Everyone')], ['role', t('فئة', 'A group')], ['user', t('شخص واحد', 'One person')]]" />
                </FormField>
                <AppSelect
                    v-if="form.target_type === 'role'"
                    v-model="form.target_role_id"
                    class="wide"
                    :label="t('الفئة', 'Group')"
                    :options="roles.map((r) => ({ value: r.id, label: `${nameOf(r)} (${r.people})` }))"
                    :error="form.errors.target_role_id"
                    required
                />
                <template v-if="form.target_type === 'user'">
                    <AppInput v-model="personSearch" :label="t('ابحث عنه', 'Search')" :placeholder="t('الاسم أو البريد', 'Name or email')" />
                    <AppSelect
                        v-model="form.target_user_id"
                        add="user"
                        :label="t('الشخص', 'Person')"
                        :options="[{ value: '', label: people.length ? t('اختر الشخص', 'Choose a person') : t('لا أحد بهذا الاسم', 'No one by this name') }, ...people.map((u) => ({ value: u.id, label: `${u.name} (${u.email})` }))]"
                        :error="form.errors.target_user_id"
                        required
                    />
                </template>
            </FormSection>

            <FormSection :title="t('2. الرسالة', '2. Message')">
                <AppInput v-model="form.title" class="wide" :label="t('العنوان', 'Title')" :placeholder="t('مثال: ملفات جديدة على المنصة', 'e.g. New files on the site')" :error="form.errors.title" required />
                <AppTextarea v-model="form.body" class="wide" :rows="4" :label="t('النص', 'Text')" :placeholder="t('مثال: أضفنا أوراق عمل بايثون للصف الثالث المتوسط', 'e.g. We added Python worksheets')" :error="form.errors.body" required />
                <AppSelect :model-value="chosenPage" :class="chosenPage === 'other' ? '' : 'wide'" :label="t('عند الضغط عليه يفتح', 'Pressing it opens')" :options="pages.map(([value, label]) => ({ value, label }))" :error="chosenPage === 'other' ? '' : form.errors.action_url" @update:model-value="choosePage" />
                <AppInput v-if="chosenPage === 'other'" v-model="form.action_url" dir="ltr" :label="t('الرابط', 'Address')" placeholder="https://" :error="form.errors.action_url" required />
            </FormSection>

            <FormSection :title="t('3. كيف يصل؟', '3. How')">
                <FormField class="wide" :label="t('يصل عبر', 'Sent by')" :error="form.errors.channel">
                    <FormChoice v-model="form.channel" :label="t('يصل عبر', 'Sent by')" :options="[['both', t('الموقع والبريد', 'Site & email')], ['site', t('الموقع فقط', 'Site only')], ['email', t('البريد فقط', 'Email only')]]" />
                </FormField>
                <FormField v-if="form.channel !== 'email'" class="wide" :label="t('لون الإشعار', 'Look')" :error="form.errors.type">
                    <FormChoice v-model="form.type" :label="t('لون الإشعار', 'Look')" :options="[['info', t('عادي', 'Normal')], ['success', t('خبر سار', 'Good news')], ['warning', t('تنبيه', 'Warning')], ['danger', t('عاجل', 'Urgent')]]" />
                </FormField>
            </FormSection>

            <FormSection v-if="form.title || form.body" :title="t('كما سيظهر', 'Preview')">
                <div :class="['wide rounded-[5px] border border-border border-s-4 bg-canvas p-4 space-y-1', tones[form.type]]">
                    <p class="text-sm font-bold text-ink break-words">{{ form.title }}</p>
                    <p class="text-sm text-ink-secondary leading-relaxed whitespace-pre-line break-words">{{ form.body }}</p>
                </div>
            </FormSection>

            <template #buttons>
                <AppButton type="submit" class="min-h-[44px] px-6 max-sm:w-full" :disabled="form.processing || !reach">{{ form.processing ? t('جارٍ الإرسال...', 'Sending...') : t('إرسال الإشعار', 'Send alert') }}</AppButton>
                <p class="text-sm text-ink-secondary">{{ reach ? t(`عدد من سيصلهم: ${reach}`, `People it reaches: ${reach}`) : form.target_type === 'user' ? t('اختر الشخص أولًا.', 'Choose a person first.') : t('لا يوجد أحد في هذه الفئة.', 'No one is in this group.') }}</p>
            </template>
        </FormCard>

        <!-- Broadcast History -->
        <AppCard
            v-else
            data-tour="list"
            :title="t('الإشعارات المرسلة', 'Sent alerts')"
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
