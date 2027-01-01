<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { RotateCcw, RotateCw } from 'lucide-vue-next';
import { useLocale } from '../../composables/useLocale';

const props = defineProps({
    src: {
        type: String,
        required: true,
    },
    // Used when src stops working, e.g. an expired signed address
    fallbackSrc: {
        type: String,
        default: null,
    },
    title: {
        type: String,
        default: '',
    },
    // Takes the size of the box around it, instead of its own shape
    fill: {
        type: Boolean,
        default: false,
    },
    // Starts by itself, when a press is what brought the player
    autoplay: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['ended', 'size']);
const { locale } = useLocale();

const containerRef = ref(null);
const videoRef = ref(null);

const isPlaying = ref(false);
const isMuted = ref(false);
const isFullscreen = ref(false);
const fillsScreen = ref(false); // Stretched over the page, where the browser has no full screen
const volumeOpen = ref(false); // The sound panel on a phone
const canSetVolume = ref(true); // iPhone and iPad leave the volume to their side buttons
const showControls = ref(true);
const currentTime = ref(0);
const duration = ref(0);
const bufferedPercent = ref(0);
const volume = ref(1);
const playbackRate = ref(1);
const isBuffering = ref(false);
const hasError = ref(false);
const isSeeking = ref(false);
const activeSrc = ref(props.src);
let resumeAt = 0;
let triedFallback = false;

const speeds = [1, 1.25, 1.5, 2, 0.75];
let hideTimer = null;

const progressPercent = computed(() => {
    if (!duration.value || duration.value <= 0) return 0;
    return Math.min(100, Math.max(0, (currentTime.value / duration.value) * 100));
});

const formatTime = (sec) => {
    if (!Number.isFinite(sec) || sec < 0) return '0:00';
    const total = Math.floor(sec);
    const hrs = Math.floor(total / 3600);
    const mins = Math.floor((total % 3600) / 60);
    const secs = total % 60;
    const pad = (n) => String(n).padStart(2, '0');
    return hrs > 0 ? `${hrs}:${pad(mins)}:${pad(secs)}` : `${mins}:${pad(secs)}`;
};

const scheduleHide = () => {
    clearTimeout(hideTimer);
    showControls.value = true;
    if (isPlaying.value) {
        hideTimer = setTimeout(() => {
            showControls.value = false;
            volumeOpen.value = false;
        }, volumeOpen.value ? 5000 : 2500);
    }
};

const togglePlay = () => {
    const v = videoRef.value;
    if (!v) return;
    if (v.paused || v.ended) {
        isBuffering.value = v.readyState < 3;
        v.play().catch(() => {});
    } else {
        v.pause();
    }
};

// On a touch screen the first tap brings the buttons back; it does not stop the video
let tapShowsControls = false;
const onPointerDown = (e) => {
    tapShowsControls = e.pointerType === 'touch' && !showControls.value;
};
const onVideoClick = () => {
    if (tapShowsControls) {
        scheduleHide();
        return;
    }
    togglePlay();
};

const skip = (seconds) => {
    const v = videoRef.value;
    if (!v) return;
    v.currentTime = Math.min(duration.value || 0, Math.max(0, v.currentTime + seconds));
    scheduleHide();
};

// Dragging only moves the handle; the video jumps once on release instead of requesting every position passed
const onSeekInput = (e) => {
    if (!duration.value) return;
    isSeeking.value = true;
    currentTime.value = (Number(e.target.value) / 100) * duration.value;
    scheduleHide();
};

const onSeekCommit = (e) => {
    const v = videoRef.value;
    isSeeking.value = false;
    if (!v || !duration.value) return;
    v.currentTime = (Number(e.target.value) / 100) * duration.value;
    currentTime.value = v.currentTime;
    scheduleHide();
};

const toggleMute = () => {
    const v = videoRef.value;
    if (!v) return;
    v.muted = !v.muted;
    isMuted.value = v.muted;
};

const onVolumeChange = (e) => {
    const v = videoRef.value;
    if (!v) return;
    const val = Number(e.target.value);
    volume.value = val;
    v.volume = val;
    v.muted = val === 0;
    isMuted.value = v.muted;
    scheduleHide();
};

const toggleVolume = () => {
    volumeOpen.value = !volumeOpen.value;
    scheduleHide();
};

const cycleSpeed = () => {
    const v = videoRef.value;
    if (!v) return;
    const nextIdx = (speeds.indexOf(playbackRate.value) + 1) % speeds.length;
    playbackRate.value = speeds[nextIdx];
    v.playbackRate = playbackRate.value;
    scheduleHide();
};

const fullscreenElement = () => document.fullscreenElement || document.webkitFullscreenElement;

const fillScreen = (on) => {
    fillsScreen.value = on;
    isFullscreen.value = on;
    document.documentElement.style.overflow = on ? 'hidden' : '';
};

const toggleFullscreen = async () => {
    const el = containerRef.value;
    const v = videoRef.value;
    if (!el || !v) return;
    if (fillsScreen.value) return fillScreen(false);
    if (fullscreenElement()) return (document.exitFullscreen || document.webkitExitFullscreen).call(document);

    const request = el.requestFullscreen || el.webkitRequestFullscreen;
    try {
        if (request) {
            await request.call(el);
            // A phone turns to suit the video. Browsers that cannot do it stay as they are.
            screen.orientation?.lock?.(v.videoWidth > v.videoHeight ? 'landscape' : 'portrait').catch(() => {});
        } else {
            // iPhone: only the video itself can fill the screen, in the phone's own player
            v.webkitEnterFullscreen();
        }
    } catch {
        fillScreen(true);
    }
};

const syncDuration = (v) => {
    if (!v) return;
    if (Number.isFinite(v.duration) && v.duration > 0) {
        duration.value = Math.max(v.duration, v.currentTime || 0);
    } else if (v.currentTime > duration.value) {
        duration.value = v.currentTime;
    }
};

const onTimeUpdate = () => {
    const v = videoRef.value;
    if (!v) return;
    if (!isSeeking.value) currentTime.value = v.currentTime;
    syncDuration(v);
    updateBuffered();
};

const updateBuffered = () => {
    const v = videoRef.value;
    if (!v || !duration.value) return;
    for (let i = 0; i < v.buffered.length; i++) {
        if (v.buffered.start(i) <= v.currentTime + 0.5 && v.buffered.end(i) >= v.currentTime) {
            bufferedPercent.value = Math.min(100, (v.buffered.end(i) / duration.value) * 100);
        }
    }
};

const onWaiting = () => {
    isBuffering.value = !videoRef.value?.paused;
};

const onReady = () => {
    isBuffering.value = false;
};

const reload = async (src) => {
    const v = videoRef.value;
    resumeAt = v?.currentTime || currentTime.value;
    hasError.value = false;
    isBuffering.value = true;
    activeSrc.value = src;
    await nextTick();
    v?.load();
    v?.play().catch(() => {
        isBuffering.value = false;
    });
};

const onError = () => {
    if (props.fallbackSrc && !triedFallback && activeSrc.value !== props.fallbackSrc) {
        triedFallback = true;
        reload(props.fallbackSrc);
        return;
    }
    hasError.value = true;
    isBuffering.value = false;
    isPlaying.value = false;
    showControls.value = true;
};

const retry = () => reload(props.fallbackSrc || props.src);

const onDurationChange = () => {
    syncDuration(videoRef.value);
};

const onLoadedMetadata = () => {
    const v = videoRef.value;
    if (!v) return;
    syncDuration(v);
    emit('size', { width: v.videoWidth, height: v.videoHeight });
    v.playbackRate = playbackRate.value;
    if (resumeAt > 0) {
        v.currentTime = resumeAt;
        resumeAt = 0;
    }
};

const onPlay = () => {
    isPlaying.value = true;
    scheduleHide();
};

const onPause = () => {
    isPlaying.value = false;
    isBuffering.value = false;
    clearTimeout(hideTimer);
    showControls.value = true;
};

const onEnded = () => {
    isPlaying.value = false;
    showControls.value = true;
    emit('ended');
};

const onFullscreenChange = () => {
    isFullscreen.value = Boolean(fullscreenElement());
};

const onKeydown = (e) => {
    if (e.key === 'Escape' && fillsScreen.value) fillScreen(false);
};

watch(
    () => props.src,
    () => {
        isPlaying.value = false;
        currentTime.value = 0;
        duration.value = 0;
        bufferedPercent.value = 0;
        showControls.value = true;
        isBuffering.value = false;
        hasError.value = false;
        activeSrc.value = props.src;
        resumeAt = 0;
        triedFallback = false;
    },
);

onMounted(() => {
    if (props.autoplay) togglePlay();
    document.addEventListener('fullscreenchange', onFullscreenChange);
    document.addEventListener('webkitfullscreenchange', onFullscreenChange);
    document.addEventListener('keydown', onKeydown);
    // iOS accepts the value and then puts it back, so look a moment later
    const probe = document.createElement('video');
    probe.volume = 0.5;
    setTimeout(() => { canSetVolume.value = probe.volume === 0.5; }, 50);
});

onBeforeUnmount(() => {
    clearTimeout(hideTimer);
    document.removeEventListener('fullscreenchange', onFullscreenChange);
    document.removeEventListener('webkitfullscreenchange', onFullscreenChange);
    document.removeEventListener('keydown', onKeydown);
    if (fillsScreen.value) fillScreen(false);
});
</script>

<template>
    <div
        ref="containerRef"
        dir="ltr"
        @mousemove="scheduleHide"
        @mouseleave="isPlaying && (showControls = false)"
        @contextmenu.prevent
        @pointerdown.capture="onPointerDown"
        :class="['bg-[#141919] select-none overflow-hidden group', fillsScreen ? 'fixed inset-0 z-[70]' : fill ? 'relative w-full h-full' : 'relative w-full aspect-[4/3] sm:aspect-video']"
    >
        <video
            ref="videoRef"
            :src="activeSrc"
            playsinline
            preload="auto"
            controlsList="nodownload"
            @click="onVideoClick"
            @dblclick="toggleFullscreen"
            @timeupdate="onTimeUpdate"
            @durationchange="onDurationChange"
            @loadedmetadata="onLoadedMetadata"
            @play="onPlay"
            @pause="onPause"
            @ended="onEnded"
            @progress="updateBuffered"
            @waiting="onWaiting"
            @playing="onReady"
            @canplay="onReady"
            @error="onError"
            class="w-full h-full object-contain cursor-pointer"
        />

        <!-- Loading more video -->
        <div v-if="isBuffering" class="pointer-events-none absolute inset-0 sm:pb-10 flex items-center justify-center" role="status" :aria-label="locale === 'ar' ? 'جارٍ التحميل' : 'Loading'">
            <span class="w-12 h-12 rounded-full border-4 border-white/25 border-t-[#C87828] animate-spin" />
        </div>

        <div v-if="hasError" class="absolute inset-0 z-10 flex flex-col items-center justify-center gap-3 bg-[#141919]/90 px-6 text-center text-sm text-white" role="alert" :dir="locale === 'ar' ? 'rtl' : 'ltr'">
            <p>{{ locale === 'ar' ? 'تعذر تشغيل الفيديو. قد يكون الملف غير متاح أو الاتصال ضعيفًا.' : 'The video could not be played. The file may be unavailable or your connection is weak.' }}</p>
            <button type="button" class="min-h-[40px] px-4 rounded-full bg-[#C87828] hover:bg-[#A6611E] font-medium cursor-pointer" @click="retry">
                {{ locale === 'ar' ? 'إعادة المحاولة' : 'Try again' }}
            </button>
        </div>

        <!-- Center Branded Play Overlay (when paused) -->
        <button
            v-if="!isPlaying && !isBuffering && !hasError && !volumeOpen"
            type="button"
            @click="togglePlay"
            aria-label="Play video"
            class="max-sm:hidden absolute inset-0 pb-10 flex items-center justify-center bg-[#141919]/30 transition cursor-pointer"
        >
            <span class="w-14 h-14 rounded-full bg-[#C87828] hover:bg-[#A6611E] text-white border border-white/20 flex items-center justify-center transition transform hover:scale-105">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-7 h-7 block">
                    <path d="M7.5 5.25v13.5L18.75 12 7.5 5.25Z" />
                </svg>
            </span>
        </button>

        <!-- On a phone the main buttons stand in the middle, and leave the picture clear -->
        <div
            v-if="!isBuffering && !hasError"
            :class="['sm:hidden pointer-events-none absolute inset-0 flex items-center justify-center gap-7 text-white transition-opacity duration-200', showControls || !isPlaying ? 'bg-[#141919]/30 opacity-100 [&>*]:pointer-events-auto' : 'opacity-0']"
        >
            <button type="button" class="relative w-11 h-11 rounded-full inline-flex items-center justify-center active:bg-white/15 cursor-pointer" :aria-label="locale === 'ar' ? 'رجوع 10 ثوانٍ' : 'Back 10 seconds'" @click="skip(-10)">
                <RotateCcw class="w-8 h-8" :stroke-width="1.5" aria-hidden="true" />
                <span class="absolute inset-0 pt-0.5 flex items-center justify-center text-[10px] font-bold" aria-hidden="true">10</span>
            </button>
            <button type="button" class="w-12 h-12 rounded-full bg-[#C87828] active:bg-[#A6611E] inline-flex items-center justify-center cursor-pointer" :aria-label="isPlaying ? (locale === 'ar' ? 'إيقاف مؤقت' : 'Pause') : (locale === 'ar' ? 'تشغيل' : 'Play')" @click="togglePlay">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-6 h-6 block" aria-hidden="true"><path :d="isPlaying ? 'M6.5 5h3.5v14H6.5V5Zm7.5 0h3.5v14H14V5Z' : 'M7.5 5.25v13.5L18.75 12 7.5 5.25Z'" /></svg>
            </button>
            <button type="button" class="relative w-11 h-11 rounded-full inline-flex items-center justify-center active:bg-white/15 cursor-pointer" :aria-label="locale === 'ar' ? 'تقديم 10 ثوانٍ' : 'Forward 10 seconds'" @click="skip(10)">
                <RotateCw class="w-8 h-8" :stroke-width="1.5" aria-hidden="true" />
                <span class="absolute inset-0 pt-0.5 flex items-center justify-center text-[10px] font-bold" aria-hidden="true">10</span>
            </button>
        </div>

        <!-- Custom Branded Controls Bar -->
        <div
            :class="[
                'pointer-events-none absolute inset-x-0 bottom-0 ps-3 pe-1.5 sm:px-4 pt-6 sm:pt-8 pb-0.5 sm:pb-3 bg-gradient-to-t from-[#141919]/95 via-[#1B2222]/85 to-transparent transition-opacity duration-200 space-y-1.5 sm:space-y-2.5',
                showControls || !isPlaying ? 'opacity-100 [&>*]:pointer-events-auto' : 'opacity-0',
            ]"
        >
            <!-- Sound panel on a phone -->
            <div v-if="volumeOpen" class="sm:hidden flex items-center gap-3 h-11 px-2 rounded-ctl bg-[#141919] border border-white/15 text-white">
                <button type="button" class="h-10 px-2 shrink-0 text-xs font-medium underline underline-offset-4 cursor-pointer" @click="toggleMute(); scheduleHide()">
                    {{ isMuted ? (locale === 'ar' ? 'تشغيل الصوت' : 'Unmute') : (locale === 'ar' ? 'كتم' : 'Mute') }}
                </button>
                <input
                    v-if="canSetVolume"
                    type="range"
                    min="0"
                    max="1"
                    step="0.05"
                    :value="isMuted ? 0 : volume"
                    @input="onVolumeChange"
                    :aria-label="locale === 'ar' ? 'مستوى الصوت' : 'Volume'"
                    class="flex-1 min-w-0 h-10 accent-[#C87828] cursor-pointer"
                />
                <p v-else class="flex-1 text-xs text-white/85" :dir="locale === 'ar' ? 'rtl' : 'ltr'">{{ locale === 'ar' ? 'ارفع الصوت أو اخفضه من أزرار الجوال الجانبية.' : 'Use the side buttons of your phone to change the volume.' }}</p>
            </div>

            <!-- One row on a phone, two on a computer -->
            <div class="max-sm:flex max-sm:items-center max-sm:gap-1.5 sm:space-y-2.5">
            <!-- Seek / Progress Bar -->
            <div class="flex-1 min-w-0 flex items-center gap-3">
            <span class="sm:hidden text-xs tabular-nums text-white/85">{{ formatTime(currentTime) }}</span>
            <div class="relative flex-1 flex items-center h-6 sm:h-3 group/seek">
                <div class="w-full h-1.5 rounded-full bg-white/20 overflow-hidden relative">
                    <div
                        class="absolute inset-y-0 left-0 bg-[#485858]"
                        :style="{ width: `${bufferedPercent}%` }"
                    />
                    <div
                        class="absolute inset-y-0 left-0 bg-[#C87828]"
                        :style="{ width: `${progressPercent}%` }"
                    />
                </div>
                <input
                    type="range"
                    min="0"
                    max="100"
                    step="0.1"
                    :value="progressPercent"
                    @input="onSeekInput"
                    @change="onSeekCommit"
                    aria-label="Seek"
                    class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                />
                <div
                    class="pointer-events-none absolute top-1/2 -translate-y-1/2 -translate-x-1/2 w-3.5 h-3.5 rounded-ctl bg-[#E39A4E] border-2 border-white transition-transform group-hover/seek:scale-110"
                    :style="{ left: `${progressPercent}%` }"
                />
            </div>
            <span class="sm:hidden text-xs tabular-nums text-white/85">{{ formatTime(duration) }}</span>
            </div>

            <!-- Controls Row -->
            <div class="shrink-0 flex items-center justify-between gap-3 text-white">
                <!-- Left Controls: Play, Skip, Time -->
                <div class="max-sm:hidden flex items-center gap-2">
                    <button
                        type="button"
                        @click="togglePlay"
                        class="w-10 h-10 sm:w-8 sm:h-8 shrink-0 rounded-full bg-[#485858]/80 hover:bg-[#C87828] text-white inline-flex items-center justify-center transition cursor-pointer"
                        :aria-label="isPlaying ? 'Pause' : 'Play'"
                    >
                        <svg v-if="isPlaying" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-4 h-4 block">
                            <path d="M6.5 5h3.5v14H6.5V5Zm7.5 0h3.5v14H14V5Z" />
                        </svg>
                        <svg v-else xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-4 h-4 block">
                            <path d="M7.5 5.25v13.5L18.75 12 7.5 5.25Z" />
                        </svg>
                    </button>

                    <button
                        type="button"
                        @click="skip(-10)"
                        class="h-10 min-w-10 sm:h-8 px-2 rounded-full bg-white/10 hover:bg-[#485858] text-xs font-medium transition cursor-pointer"
                        title="-10s"
                    >
                        -10s
                    </button>
                    <button
                        type="button"
                        @click="skip(10)"
                        class="h-10 min-w-10 sm:h-8 px-2 rounded-full bg-white/10 hover:bg-[#485858] text-xs font-medium transition cursor-pointer"
                        title="+10s"
                    >
                        +10s
                    </button>

                    <span class="max-sm:hidden text-xs font-mono tabular-nums text-white/85 px-1">
                        {{ formatTime(currentTime) }} / {{ formatTime(duration) }}
                    </span>
                </div>

                <!-- Right Controls: Speed, Volume, Fullscreen -->
                <div class="flex items-center sm:gap-2">
                    <button
                        type="button"
                        @click="cycleSpeed"
                        class="h-10 min-w-9 sm:min-w-10 sm:h-8 px-1 sm:px-2.5 rounded-full sm:bg-white/10 hover:bg-[#C87828] text-xs font-semibold tabular-nums transition cursor-pointer"
                        title="Playback speed"
                    >
                        {{ playbackRate }}x
                    </button>

                    <button
                        type="button"
                        @click="toggleVolume"
                        class="sm:hidden w-9 h-10 shrink-0 rounded-mini inline-flex items-center justify-center cursor-pointer"
                        :aria-expanded="volumeOpen"
                        :aria-label="locale === 'ar' ? 'الصوت' : 'Sound'"
                    >
                        <svg v-if="isMuted || volume === 0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4 text-[#E39A4E]">
                            <path d="M11 5 6 9H2v6h4l5 4V5Z" />
                            <path d="m22 9-6 6m0-6 6 6" />
                        </svg>
                        <svg v-else xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4">
                            <path d="M11 5 6 9H2v6h4l5 4V5Z" />
                            <path d="M15.54 8.46a5 5 0 0 1 0 7.07" />
                            <path d="M19.07 4.93a10 10 0 0 1 0 14.14" />
                        </svg>
                    </button>

                    <div class="hidden sm:flex items-center gap-1.5">
                        <button
                            type="button"
                            @click="toggleMute"
                            class="w-10 h-10 sm:w-8 sm:h-8 shrink-0 rounded-full bg-white/10 hover:bg-[#485858] inline-flex items-center justify-center transition cursor-pointer"
                            :aria-label="isMuted ? 'Unmute' : 'Mute'"
                        >
                            <svg v-if="isMuted || volume === 0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4 text-[#E39A4E]">
                                <path d="M11 5 6 9H2v6h4l5 4V5Z" />
                                <path d="m22 9-6 6m0-6 6 6" />
                            </svg>
                            <svg v-else xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4">
                                <path d="M11 5 6 9H2v6h4l5 4V5Z" />
                                <path d="M15.54 8.46a5 5 0 0 1 0 7.07" />
                                <path d="M19.07 4.93a10 10 0 0 1 0 14.14" />
                            </svg>
                        </button>
                        <input
                            v-if="canSetVolume"
                            type="range"
                            min="0"
                            max="1"
                            step="0.05"
                            :value="isMuted ? 0 : volume"
                            @input="onVolumeChange"
                            aria-label="Volume"
                            class="w-16 accent-[#C87828] cursor-pointer"
                        />
                    </div>

                    <button
                        type="button"
                        @click="toggleFullscreen"
                        class="w-9 h-10 sm:w-8 sm:h-8 shrink-0 rounded-full sm:bg-white/10 hover:bg-[#485858] inline-flex items-center justify-center transition cursor-pointer"
                        aria-label="Fullscreen"
                    >
                        <svg v-if="!isFullscreen" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4">
                            <path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3" />
                        </svg>
                        <svg v-else xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4">
                            <path d="M8 3v3a2 2 0 0 1-2 2H3m18 0h-3a2 2 0 0 1-2-2V3m0 18v-3a2 2 0 0 1 2-2h3M3 16h3a2 2 0 0 1 2 2v3" />
                        </svg>
                    </button>
                </div>
            </div>
            </div>
        </div>
    </div>
</template>
