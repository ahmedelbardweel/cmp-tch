<script setup>
import { useNames } from '../../composables/useNames';
import AppBadge from '../UI/AppBadge.vue';
import AppButton from '../UI/AppButton.vue';

// Every running subscription with what it includes. Used by the teacher and by the admin.
const props = defineProps({
    subscriptions: { type: Array, default: () => [] },
    stages: { type: Array, default: () => [] },
    available: { type: Array, default: () => [] },
});
defineEmits(['cancel']);

const { t, locale, nameOf, subjectName } = useNames();
const date = (value) => new Date(value).toLocaleDateString(locale.value === 'ar' ? 'ar-SA-u-ca-gregory-nu-latn' : 'en-GB', { day: 'numeric', month: 'long', year: 'numeric' });
const ahead = (sub) => new Date(sub.starts_at) > new Date();
const grades = () => props.stages.flatMap((s) => s.grades || []);

const includes = (sub) => {
    const parts = [];
    if (sub.plan?.covers_content !== false) {
        parts.push(...(sub.chosen_subjects?.length
            ? sub.chosen_subjects.map((r) => {
                const row = props.available.find((a) => a.grade_id === r.grade_id && a.subject_id === r.subject_id && (a.academic_track_id || null) === (r.academic_track_id || null));
                return [nameOf(grades().find((g) => g.id === r.grade_id)), subjectName(row)].filter(Boolean).join(' · ');
            })
            : [t('ملفات المواد', 'Subject files')]));
    }
    if (sub.includes_courses ?? sub.plan?.includes_courses ?? true) parts.push(t('الرخصة المهنية', 'Professional licence'));
    return parts.filter(Boolean);
};
</script>

<template>
    <ul class="space-y-3">
        <li v-for="sub in subscriptions" :key="sub.id" class="flex flex-wrap items-center justify-between gap-3 p-3.5 rounded-[5px] bg-canvas border border-border">
            <div class="space-y-1.5 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-semibold text-ink text-sm">{{ nameOf(sub.plan) }}</span>
                    <AppBadge :variant="ahead(sub) ? 'neutral' : 'success'">{{ ahead(sub) ? t('تجديد مدفوع مسبقًا', 'Paid renewal') : t('نشط', 'Active') }}</AppBadge>
                    <AppBadge v-if="sub.coupon" variant="accent">{{ sub.coupon.code }}</AppBadge>
                </div>
                <p class="text-xs text-ink-secondary">{{ t('يشمل:', 'Includes:') }} {{ includes(sub).join(t('، ', ', ')) }}</p>
                <p class="text-xs text-ink-muted">{{ t('ينتهي في', 'Ends on') }} {{ date(sub.ends_at) }} — {{ sub.final_price }} {{ sub.currency }}</p>
            </div>
            <AppButton variant="secondary" size="sm" @click="$emit('cancel', sub.id)">{{ t('إلغاء الاشتراك', 'Cancel') }}</AppButton>
        </li>
    </ul>
</template>
