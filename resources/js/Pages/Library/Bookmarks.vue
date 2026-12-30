<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { useNames } from '../../composables/useNames';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/UI/AppCard.vue';
import AppButton from '../../Components/UI/AppButton.vue';
import AppPagination from '../../Components/UI/AppPagination.vue';
import TeacherFile from '../../Components/Content/TeacherFile.vue';

defineProps({
    items: Object,
    hasActiveSubscription: Boolean,
});

const { t, you } = useNames();
</script>

<template>
    <Head :title="t('المفضلة', 'Favorites')" />

    <AppLayout :title="t('المفضلة', 'Favorites')" :intro="you('الملفات التي حفظتها لترجع إليها بسرعة. اضغط النجمة لإزالة ملف.', 'الملفات التي حفظتِها لترجعي إليها بسرعة. اضغطي النجمة لإزالة ملف.', 'Files you saved to find again quickly. Tap the star to remove one.')">
        <div v-if="items.data?.length" class="grid grid-cols-2 xl:grid-cols-3 gap-3">
            <TeacherFile v-for="item in items.data" :key="item.id" :file="item" favorite :has-plan="hasActiveSubscription" show-place />
        </div>
        <AppCard v-else>
            <div class="py-6 text-center space-y-3">
                <p class="text-sm text-ink">{{ you('لم تحفظ أي ملف بعد. اضغط النجمة بجانب أي ملف ليظهر هنا.', 'لم تحفظي أي ملف بعد. اضغطي النجمة بجانب أي ملف ليظهر هنا.', 'Nothing saved yet. Tap the star beside any file and it will appear here.') }}</p>
                <Link href="/library" class="inline-block"><AppButton>{{ t('فتح موادي', 'Open my subjects') }}</AppButton></Link>
            </div>
        </AppCard>

        <AppPagination :paginator="items" />
    </AppLayout>
</template>
