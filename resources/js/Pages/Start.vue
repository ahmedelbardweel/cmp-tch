<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { useNames } from '../composables/useNames';
import AppAlert from '../Components/UI/AppAlert.vue';
import AppBadge from '../Components/UI/AppBadge.vue';
import AppButton from '../Components/UI/AppButton.vue';
import AppIcon from '../Components/UI/AppIcon.vue';
import AvatarPicker from '../Components/UI/AvatarPicker.vue';
import FilesBadge from '../Components/Content/FilesBadge.vue';
import SubjectChooser from '../Components/Content/SubjectChooser.vue';
import AskGender from '../Components/Content/AskGender.vue';
import SetupFrame from '../Components/Setup/SetupFrame.vue';

const props = defineProps({
    stages: Array,
    available: Array,
    subjects: Array,
});

const page = usePage();
const { t, you, nameOf, subjectName } = useNames();
const user = computed(() => page.props.auth.user);
const firstName = computed(() => user.value.name.trim().split(/\s+/)[0]);

// Someone who added a photo while signing up is not asked again. Decided once, so the steps do not change while they are open.
const askPhoto = user.value.can_add_avatar && !user.value.avatar_url;
const steps = computed(() => [
    { key: 'subjects', name: t('موادي', 'My subjects'), title: you(`أهلًا بك ${firstName.value}، ماذا تدرّس؟`, `أهلًا بكِ ${firstName.value}، ماذا تدرّسين؟`, `Hello ${firstName.value}, what do you teach?`), text: you('اضغط على كل مادة تدرّسها، فتظهر لك ملفاتها أول ما تفتح الموقع. وتستطيع تغييرها متى شئت.', 'اضغطي على كل مادة تدرّسينها، فتظهر لكِ ملفاتها أول ما تفتحين الموقع. وتستطيعين تغييرها متى شئتِ.', 'Press every subject you teach. Its files will be the first thing you see. You can change this any time.') },
    ...(askPhoto ? [{ key: 'photo', name: t('صورتي', 'My photo'), title: t('صورتك الشخصية', 'Your photo'), text: t('اختيارية. تظهر لك في أعلى الموقع.', 'Optional. You will see it at the top of the site.') }] : []),
    { key: 'ready', name: t('جاهز', 'Ready'), title: t('موادك جاهزة', 'Your subjects are ready'), text: t('هذه أول ما يظهر لك عند الدخول.', 'This is what you will see first when you sign in.') },
]);

// Kept so the steps continue where they stopped
const KEY = `cmptch_start_${user.value.id}`;
const saved = () => {
    try {
        return localStorage.getItem(KEY);
    } catch {
        return null;
    }
};
const startAt = () => {
    if (!props.subjects.length) return 0;
    const n = steps.value.findIndex((row) => row.key === saved());
    return n < 0 ? 1 : n;
};
const at = ref(startAt());
const step = computed(() => steps.value[at.value]);
const titleRef = ref(null);
watch(at, async () => {
    try {
        localStorage.setItem(KEY, step.value.key);
    } catch {
        // Storage unavailable
    }
    await nextTick();
    window.scrollTo(0, 0);
    titleRef.value?.focus({ preventScroll: true });
});

const chooser = ref(null);
const photoForm = useForm({ avatar_file: null });
const savePhoto = (file) => {
    photoForm.avatar_file = file;
    photoForm.post('/profile/avatar', { preserveScroll: true, onFinish: () => photoForm.reset() });
};

const leaving = ref(false);
const finish = (to) => router.post('/start/finish', { to }, {
    onStart: () => { leaving.value = true; },
    onFinish: () => { leaving.value = false; },
});
const hasFiles = computed(() => props.subjects.some((row) => row.files_count));
const next = () => {
    if (step.value.key === 'subjects') chooser.value.save();
    else if (step.value.key === 'photo') at.value += 1;
    else finish(hasFiles.value ? 'files' : 'home');
};
const waiting = computed(() => leaving.value || photoForm.processing || Boolean(chooser.value?.saving));
const nextLabel = computed(() => {
    if (step.value.key === 'subjects') return chooser.value?.saving ? t('جارٍ الحفظ...', 'Saving...') : t('حفظ ومتابعة', 'Save and continue');
    if (step.value.key === 'photo') return user.value.avatar_url ? t('التالي', 'Next') : t('لاحقًا', 'Later');
    return hasFiles.value ? you('ابدأ التحميل', 'ابدئي التحميل', 'Start downloading') : t('الدخول إلى الموقع', 'Go to the site');
});
</script>

<template>
    <Head :title="step.title" />

    <SetupFrame :steps="steps" :at="at" :busy="leaving" :skippable="step.key !== 'ready'" @go="at = $event" @skip="finish('home')">
        <div class="space-y-4 sm:space-y-5">
            <div>
                <h1 ref="titleRef" tabindex="-1" class="text-xl sm:text-2xl font-bold text-primary-dark focus:outline-none">{{ step.title }}</h1>
                <p class="mt-1 text-sm text-ink-secondary leading-relaxed">{{ step.text }}</p>
            </div>
            <AskGender />
            <AppAlert v-if="page.props.flash?.error" variant="danger">{{ page.props.flash.error }}</AppAlert>

            <SubjectChooser v-if="step.key === 'subjects'" ref="chooser" simple :stages="stages" :available="available" :chosen="subjects" @close="at += 1" />

            <div v-else-if="step.key === 'photo'" class="rounded-[5px] border border-border bg-surface p-4 sm:p-5">
                <AvatarPicker
                    :src="user.avatar_url"
                    :name="user.name"
                    :busy="photoForm.processing"
                    :error="photoForm.errors.avatar_file"
                    :hint="you('تُحفظ فور اختيارها، وتغيّرها لاحقًا من «حسابي».', 'تُحفظ فور اختيارها، وتغيّرينها لاحقًا من «حسابي».', 'Saved as soon as you choose it. Change it later from your account.')"
                    @choose="savePhoto"
                    @remove="router.delete('/profile/avatar', { preserveScroll: true })"
                />
            </div>

            <template v-else>
                <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 sm:gap-3">
                    <li v-for="row in subjects" :key="row.id" class="rounded-[5px] border border-border bg-surface p-3.5 flex items-center gap-3">
                        <span class="shrink-0 w-10 h-10 rounded-[5px] bg-primary-soft text-primary-dark inline-flex items-center justify-center"><AppIcon name="library" size="w-5 h-5" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-bold text-ink">{{ nameOf(row.grade) }}</span>
                            <span class="block text-xs text-ink-secondary leading-relaxed">{{ subjectName(row) }}</span>
                        </span>
                        <FilesBadge v-if="row.files_count" :count="row.files_count" />
                        <AppBadge v-else class="whitespace-nowrap">{{ t('بلا ملفات بعد', 'No files yet') }}</AppBadge>
                    </li>
                </ul>
                <div v-if="page.props.freeAccount && hasFiles" class="rounded-[5px] border border-border bg-surface p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <p class="text-sm text-ink leading-relaxed">{{ you('الملفات المكتوب عليها «مجاني» تحمّلها الآن، والاشتراك يفتح لك باقي الملفات.', 'الملفات المكتوب عليها «مجاني» تحمّلينها الآن، والاشتراك يفتح لكِ باقي الملفات.', 'Files marked "Free" can be downloaded now. A subscription opens the rest.') }}</p>
                    <AppButton variant="secondary" class="min-h-[44px] shrink-0" :disabled="leaving" @click="finish('plans')">{{ you('شاهد الباقات', 'شاهدي الباقات', 'See the plans') }}</AppButton>
                </div>
            </template>
        </div>

        <template #footer>
            <AppButton v-if="at" variant="secondary" class="min-h-[44px]" :disabled="waiting" @click="at -= 1">{{ t('السابق', 'Back') }}</AppButton>
            <p v-else class="text-sm text-ink-secondary" aria-live="polite">{{ chooser?.pickedText }}</p>
            <AppButton variant="primary" :class="['min-h-[44px] sm:flex-none sm:min-w-44', at ? 'flex-1' : '']" :disabled="waiting || (step.key === 'subjects' && !chooser?.count)" @click="next">{{ nextLabel }}</AppButton>
        </template>
    </SetupFrame>
</template>
