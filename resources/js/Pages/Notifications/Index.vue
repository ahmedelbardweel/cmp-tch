<script setup>
import { computed, ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppLayout from '../../Layouts/AppLayout.vue';
import EmptyState from '../../Components/UI/EmptyState.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppInput from '../../Components/UI/AppInput.vue';
import AppSelect from '../../Components/UI/AppSelect.vue';
import AppTextarea from '../../Components/UI/AppTextarea.vue';
import FormCard from '../../Components/Form/FormCard.vue';
import FormSection from '../../Components/Form/FormSection.vue';
import FormField from '../../Components/Form/FormField.vue';
import FormChoice from '../../Components/Form/FormChoice.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppAlert from '../../Components/UI/AppAlert.vue';
import AppPagination from '../../Components/UI/AppPagination.vue';
import { askConfirm } from '../../utils/confirm';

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
const site = usePage();
const pages = computed(() => [
    ['', t('لا تفتح صفحة', 'No page')],
    ['/library', t('مقرراتي', 'My subjects')],
    ['/courses', t('الرخصة المهنية', 'Professional licence')],
    ['/subscriptions', t('الباقات والاشتراك', 'Plans')],
    ...(site.props.storeOpen ? [['/store', t('المتجر', 'Store')]] : []),
    ['other', t('رابط آخر', 'Another address')],
]);
const chosenPage = ref('');
const choosePage = (value) => {
    chosenPage.value = value;
    form.action_url = value === 'other' ? '' : value;
};

const submit = async () => {
    if (reach.value > 1 && !await askConfirm(t(`إرسال الإشعار إلى ${reach.value} مستخدم؟ لا يمكن سحبه بعد الإرسال.`, `This will reach ${reach.value} users and cannot be taken back. Send it?`), 'send')) return;
    form.post('/notifications-management/send', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('title', 'body', 'action_url');
            chosenPage.value = '';
        },
    });
};

// Texts sent often, to change a word or two
const ready = computed(() => [
    { name: t('ملفات جديدة', 'New files'), title: t('ملفات جديدة في موادك', 'New files in your subjects'), body: t('أضفنا ملفات جديدة. افتح «مقرراتي» لتراها.', 'We added new files. Open My subjects to see them.'), page: '/library', type: 'info' },
    { name: t('عرض على الباقات', 'An offer'), title: t('خصم على الاشتراك', 'A discount on plans'), body: t('استخدم الكود ... عند الاشتراك قبل نهاية الأسبوع.', 'Use the code ... before the end of the week.'), page: '/subscriptions', type: 'success' },
    { name: t('توقف مؤقت', 'Maintenance'), title: t('توقف مؤقت للموقع', 'The site will be down for a while'), body: t('سيتوقف الموقع قليلًا يوم ... الساعة ... للصيانة.', 'The site will be down on ... at ... for maintenance.'), page: '', type: 'warning' },
]);
const useReady = async (row) => {
    if ((form.title || form.body) && !ready.value.some((r) => r.title === form.title && r.body === form.body)
        && !await askConfirm(t('استبدال ما كتبته بالنص الجاهز؟', 'Replace what you wrote with the ready text?'), 'refresh')) return;
    form.title = row.title;
    form.body = row.body;
    form.type = row.type;
    choosePage(row.page);
};

// The sent ones, day by day
const dateOf = (b, options) => new Date(b.created_at).toLocaleString(locale.value === 'ar' ? 'ar-SA-u-ca-gregory-nu-latn' : 'en-GB', options);
const timeOf = (b) => dateOf(b, { hour: 'numeric', minute: '2-digit' });
const days = computed(() => props.broadcasts.data.reduce((list, b) => {
    const name = dateOf(b, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    if (list.at(-1)?.name === name) list.at(-1).items.push(b);
    else list.push({ name, items: [b] });
    return list;
}, []));

// Fills the form with a sent one. Nothing goes out until it is sent from there.
const sendLike = (b) => {
    Object.assign(form, { title: b.title, body: b.body, type: b.type, channel: b.channel, target_type: b.target_type });
    form.target_role_id = b.target_role_id || props.roles?.[0]?.id || '';
    form.target_user_id = b.target_user_id || '';
    personSearch.value = '';
    choosePage('');
    tab.value = 'new';
    window.scrollTo({ top: 0, behavior: 'smooth' });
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
    >
        <template #toolbar>
            <div role="tablist" class="flex rounded-card border border-border overflow-hidden max-sm:w-full">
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

        <div v-if="tab === 'new'" class="grid gap-4 items-start xl:grid-cols-[minmax(0,1fr)_17rem]">
        <FormCard @submit="submit">
            <FormSection :title="t('1. الرسالة', '1. Message')">
                <FormField class="wide" :label="t('ابدأ من نص جاهز', 'Start from a ready text')">
                    <div class="flex flex-wrap gap-2">
                        <button v-for="row in ready" :key="row.name" type="button" class="min-h-[40px] px-4 rounded-full border border-border bg-surface text-sm text-ink-secondary hover:border-primary hover:text-ink transition-colors cursor-pointer" @click="useReady(row)">{{ row.name }}</button>
                    </div>
                </FormField>
                <AppInput v-model="form.title" class="wide" :label="t('العنوان', 'Title')" :placeholder="t('مثال: ملفات جديدة على المنصة', 'e.g. New files on the site')" :error="form.errors.title" required />
                <AppTextarea v-model="form.body" class="wide" :rows="4" :label="t('النص', 'Text')" :placeholder="t('مثال: أضفنا أوراق عمل بايثون للصف الثالث المتوسط', 'e.g. We added Python worksheets')" :error="form.errors.body" required />
                <AppSelect :model-value="chosenPage" :class="chosenPage === 'other' ? '' : 'wide'" :label="t('عند الضغط عليه يفتح', 'Pressing it opens')" :options="pages.map(([value, label]) => ({ value, label }))" :error="chosenPage === 'other' ? '' : form.errors.action_url" @update:model-value="choosePage" />
                <AppInput v-if="chosenPage === 'other'" v-model="form.action_url" dir="ltr" :label="t('الرابط', 'Address')" placeholder="https://" :error="form.errors.action_url" required />
            </FormSection>

            <FormSection :title="t('2. لمن؟', '2. To')">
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

            <FormSection :title="t('3. كيف يصل؟', '3. How')">
                <FormField class="wide" :label="t('يصل عبر', 'Sent by')" :error="form.errors.channel">
                    <FormChoice v-model="form.channel" :label="t('يصل عبر', 'Sent by')" :options="[['both', t('الموقع والبريد', 'Site & email')], ['site', t('الموقع فقط', 'Site only')], ['email', t('البريد فقط', 'Email only')]]" />
                </FormField>
                <FormField v-if="form.channel !== 'email'" class="wide" :label="t('لون الإشعار', 'Look')" :error="form.errors.type">
                    <FormChoice v-model="form.type" :label="t('لون الإشعار', 'Look')" :options="[['info', t('عادي', 'Normal')], ['success', t('خبر سار', 'Good news')], ['warning', t('تنبيه', 'Warning')], ['danger', t('عاجل', 'Urgent')]]" />
                </FormField>
            </FormSection>

            <template #buttons>
                <AppButton action="send" :loading="form.processing" type="submit" class="min-h-[44px] px-6 max-sm:w-full" :disabled="form.processing || !reach">{{ form.processing ? t('جارٍ الإرسال...', 'Sending...') : t('إرسال الإشعار', 'Send alert') }}</AppButton>
                <p class="text-sm text-ink-secondary">{{ reach ? t(`عدد من سيصلهم: ${reach}`, `People it reaches: ${reach}`) : form.target_type === 'user' ? t('اختر الشخص أولًا.', 'Choose a person first.') : t('لا يوجد أحد في هذه الفئة.', 'No one is in this group.') }}</p>
            </template>
        </FormCard>

        <!-- How it will look, beside the form while it is written -->
        <aside class="xl:sticky xl:top-20 rounded-card border border-border bg-surface p-4 space-y-3" data-tour="preview" :aria-label="t('كما سيظهر للمعلم', 'As the teacher sees it')">
            <h2 class="text-sm font-bold text-ink">{{ t('كما سيظهر للمعلم', 'As the teacher sees it') }}</h2>
            <div :class="['rounded-ctl border border-border border-s-4 bg-canvas p-3.5 space-y-1 transition-colors', form.channel === 'email' ? 'border-s-primary' : tones[form.type]]">
                <p :class="['text-sm font-bold break-words', form.title ? 'text-ink' : 'text-ink-muted']">{{ form.title || t('عنوان الإشعار', 'The title') }}</p>
                <p :class="['text-sm leading-relaxed whitespace-pre-line break-words', form.body ? 'text-ink-secondary' : 'text-ink-muted']">{{ form.body || t('نص الرسالة يظهر هنا.', 'The text shows here.') }}</p>
            </div>
            <dl class="text-xs space-y-1.5 text-ink-secondary">
                <div class="flex justify-between gap-3"><dt>{{ t('يصل إلى', 'Reaches') }}</dt><dd class="font-bold text-ink tabular-nums">{{ reach }}</dd></div>
                <div class="flex justify-between gap-3"><dt>{{ t('عبر', 'By') }}</dt><dd class="font-medium text-ink">{{ channelLabel(form.channel) }}</dd></div>
                <div class="flex justify-between gap-3"><dt>{{ t('يفتح', 'Opens') }}</dt><dd class="font-medium text-ink text-end">{{ pages.find(([value]) => value === chosenPage)?.[1] }}</dd></div>
            </dl>
        </aside>
        </div>

        <!-- Broadcast History -->
        <AppCard
            v-else
            data-tour="list"
            :title="t('الإشعارات المرسلة', 'Sent alerts')"
            :padding="false"
        >
            <EmptyState v-if="!broadcasts.data.length" icon="bell" :text="t('لا توجد إشعارات بعد', 'Nothing sent yet')" />
            <section v-for="day in days" :key="day.name">
                <h3 class="px-4 sm:px-5 py-2 bg-surface-subtle border-b border-border-subtle text-xs font-medium text-ink-secondary">{{ day.name }}</h3>
                <ul class="divide-y divide-border-subtle border-b border-border-subtle">
                    <li v-for="b in day.items" :key="b.id" class="px-4 sm:px-5 py-4 flex flex-wrap items-start gap-3">
                        <div :class="['min-w-0 flex-1 basis-64 border-s-4 ps-3 space-y-1', tones[b.type] || tones.info]">
                            <p class="text-sm font-bold text-ink break-words">{{ b.title }}</p>
                            <p class="text-sm text-ink-secondary leading-relaxed line-clamp-2 break-words">{{ b.body }}</p>
                            <p class="text-xs text-ink-muted flex flex-wrap gap-x-3 gap-y-1">
                                <span>{{ timeOf(b) }}</span>
                                <span>{{ t('إلى:', 'To:') }} {{ targetLabel(b) }} <span class="tabular-nums">({{ b.recipients_count }})</span></span>
                                <span>{{ channelLabel(b.channel) }}</span>
                                <span v-if="b.sender">{{ t('أرسله:', 'By:') }} {{ b.sender.name }}</span>
                            </p>
                        </div>
                        <AppButton action="copy" size="sm" class="max-sm:w-full" @click="sendLike(b)">{{ t('إرسال مثله', 'Send again') }}</AppButton>
                    </li>
                </ul>
            </section>
            <AppPagination :paginator="broadcasts" />
        </AppCard>
    </AppLayout>
</template>
