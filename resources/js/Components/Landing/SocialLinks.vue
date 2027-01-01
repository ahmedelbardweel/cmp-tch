<script setup>
import { computed } from 'vue';

const props = defineProps({ landing: { type: Object, default: () => ({}) } });

const whatsappDigits = computed(() => {
    const raw = props.landing?.contact_whatsapp || props.landing?.contact_phone || '';
    // wa.me wants 9665…, however the number was written in the settings
    return String(raw).replace(/\D+/g, '').replace(/^00/, '').replace(/^0?5(?=\d{8}$)/, '9665');
});

const socialLinks = computed(() => {
    const items = [
        { key: 'whatsapp', label: 'WhatsApp', url: props.landing?.social_whatsapp || (whatsappDigits.value ? `https://wa.me/${whatsappDigits.value}` : '') },
        { key: 'twitter', label: 'X / Twitter', url: props.landing?.social_twitter || '' },
        { key: 'instagram', label: 'Instagram', url: props.landing?.social_instagram || '' },
        { key: 'youtube', label: 'YouTube', url: props.landing?.social_youtube || '' },
        { key: 'telegram', label: 'Telegram', url: props.landing?.social_telegram || '' },
        { key: 'tiktok', label: 'TikTok', url: props.landing?.social_tiktok || '' },
    ];
    return items.filter((item) => Boolean(item.url && item.url.trim()));
});
</script>

<template>
    <div v-if="socialLinks.length" class="flex flex-wrap items-center gap-2">
        <a
            v-for="soc in socialLinks"
            :key="soc.key"
            :href="soc.url"
            target="_blank"
            rel="noopener noreferrer"
            :aria-label="soc.label"
            :title="soc.label"
            class="w-10 h-10 rounded-full border border-white/15 bg-white/5 text-white/80 hover:bg-[#A65E18] hover:border-[#E39A4E]/50 hover:text-white inline-flex items-center justify-center transition"
        >
            <!-- WhatsApp -->
            <svg v-if="soc.key === 'whatsapp'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-[18px] h-[18px]">
                <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z" />
            </svg>
            <!-- Twitter / X -->
            <svg v-else-if="soc.key === 'twitter'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-[17px] h-[17px]">
                <path d="M22.46 6c-.77.35-1.6.58-2.46.69a4.3 4.3 0 0 0 1.88-2.38 8.59 8.59 0 0 1-2.72 1.04 4.28 4.28 0 0 0-7.29 3.9A12.14 12.14 0 0 1 3.15 4.9a4.28 4.28 0 0 0 1.32 5.71 4.24 4.24 0 0 1-1.94-.54v.05a4.28 4.28 0 0 0 3.43 4.2 4.3 4.3 0 0 1-1.93.07 4.28 4.28 0 0 0 4 2.97A8.58 8.58 0 0 1 2 19.54a12.1 12.1 0 0 0 6.56 1.92c7.88 0 12.2-6.53 12.2-12.2 0-.19 0-.37-.01-.56A8.72 8.72 0 0 0 22.46 6z" />
            </svg>
            <!-- Instagram -->
            <svg v-else-if="soc.key === 'instagram'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-[18px] h-[18px]">
                <rect width="20" height="20" x="2" y="2" rx="5" ry="5" />
                <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z" />
                <line x1="17.5" x2="17.51" y1="6.5" y2="6.5" />
            </svg>
            <!-- YouTube -->
            <svg v-else-if="soc.key === 'youtube'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-[19px] h-[19px]">
                <path d="M2.5 17a24.12 24.12 0 0 1 0-10 2 2 0 0 1 1.4-1.4 49.56 49.56 0 0 1 16.2 0A2 2 0 0 1 21.5 7a24.12 24.12 0 0 1 0 10 2 2 0 0 1-1.4 1.4 49.55 49.55 0 0 1-16.2 0A2 2 0 0 1 2.5 17" />
                <path d="m10 15 5-3-5-3z" />
            </svg>
            <!-- Telegram -->
            <svg v-else-if="soc.key === 'telegram'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-[18px] h-[18px]">
                <path d="m22 2-7 20-4-9-9-4Z" />
                <path d="M22 2 11 13" />
            </svg>
            <!-- TikTok -->
            <svg v-else-if="soc.key === 'tiktok'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-[18px] h-[18px]">
                <path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5" />
            </svg>
        </a>
    </div>
</template>
