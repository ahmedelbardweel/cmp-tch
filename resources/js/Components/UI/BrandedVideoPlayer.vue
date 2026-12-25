<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    src: {
        type: String,
        required: true,
    },
    title: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['ended']);

const containerRef = ref(null);
const videoRef = ref(null);

const isPlaying = ref(false);
const isMuted = ref(false);
const isFullscreen = ref(false);
const showControls = ref(true);
const currentTime = ref(0);
const duration = ref(0);
const bufferedPercent = ref(0);
const volume = ref(1);
const playbackRate = ref(1);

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
        }, 2500);
    }
};

const togglePlay = () => {
    const v = videoRef.value;
    if (!v) return;
    if (v.paused || v.ended) {
        v.play().catch(() => {});
    } else {
        v.pause();
    }
};

const skip = (seconds) => {
    const v = videoRef.value;
    if (!v) return;
    v.currentTime = Math.min(duration.value || 0, Math.max(0, v.currentTime + seconds));
    scheduleHide();
};

const onSeek = (e) => {
    const v = videoRef.value;
    if (!v || !duration.value) return;
    const val = Number(e.target.value);
    v.currentTime = (val / 100) * duration.value;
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
};

const cycleSpeed = () => {
    const v = videoRef.value;
    if (!v) return;
    const nextIdx = (speeds.indexOf(playbackRate.value) + 1) % speeds.length;
    playbackRate.value = speeds[nextIdx];
    v.playbackRate = playbackRate.value;
    scheduleHide();
};

const toggleFullscreen = () => {
    const el = containerRef.value;
    if (!el) return;
    if (!document.fullscreenElement) {
        el.requestFullscreen?.().catch(() => {});
    } else {
        document.exitFullscreen?.().catch(() => {});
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
    currentTime.value = v.currentTime;
    syncDuration(v);
    if (v.buffered.length > 0 && duration.value > 0) {
        bufferedPercent.value = Math.min(100, (v.buffered.end(v.buffered.length - 1) / duration.value) * 100);
    }
};

const onDurationChange = () => {
    syncDuration(videoRef.value);
};

const onLoadedMetadata = () => {
    const v = videoRef.value;
    if (!v) return;
    syncDuration(v);
    v.playbackRate = playbackRate.value;
};

const onPlay = () => {
    isPlaying.value = true;
    scheduleHide();
};

const onPause = () => {
    isPlaying.value = false;
    clearTimeout(hideTimer);
    showControls.value = true;
};

const onEnded = () => {
    isPlaying.value = false;
    showControls.value = true;
    emit('ended');
};

const onFullscreenChange = () => {
    isFullscreen.value = Boolean(document.fullscreenElement);
};

watch(
    () => props.src,
    () => {
        isPlaying.value = false;
        currentTime.value = 0;
        duration.value = 0;
        bufferedPercent.value = 0;
        showControls.value = true;
    },
);

onMounted(() => {
    document.addEventListener('fullscreenchange', onFullscreenChange);
});

onBeforeUnmount(() => {
    clearTimeout(hideTimer);
    document.removeEventListener('fullscreenchange', onFullscreenChange);
});
</script>

<template>
    <div
        ref="containerRef"
        dir="ltr"
        @mousemove="scheduleHide"
        @mouseleave="isPlaying && (showControls = false)"
        @contextmenu.prevent
        class="relative w-full aspect-video bg-[#141919] select-none overflow-hidden group"
    >
        <video
            ref="videoRef"
            :src="src"
            playsinline
            preload="metadata"
            controlsList="nodownload"
            @click="togglePlay"
            @dblclick="toggleFullscreen"
            @timeupdate="onTimeUpdate"
            @durationchange="onDurationChange"
            @loadedmetadata="onLoadedMetadata"
            @play="onPlay"
            @pause="onPause"
            @ended="onEnded"
            class="w-full h-full object-contain cursor-pointer"
        />

        <!-- Center Branded Play Overlay (when paused) -->
        <button
            v-if="!isPlaying"
            type="button"
            @click="togglePlay"
            aria-label="Play video"
            class="absolute inset-0 pb-10 flex items-center justify-center bg-[#141919]/30 transition cursor-pointer"
        >
            <span class="w-14 h-14 rounded-[5px] bg-[#C87828] hover:bg-[#A6611E] text-white shadow-lg border border-white/20 flex items-center justify-center transition transform hover:scale-105">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-7 h-7 block">
                    <path d="M7.5 5.25v13.5L18.75 12 7.5 5.25Z" />
                </svg>
            </span>
        </button>

        <!-- Custom Branded Controls Bar -->
        <div
            :class="[
                'absolute inset-x-0 bottom-0 px-4 pt-8 pb-3 bg-gradient-to-t from-[#141919]/95 via-[#1B2222]/85 to-transparent transition-opacity duration-200 space-y-2.5',
                showControls || !isPlaying ? 'opacity-100' : 'opacity-0 pointer-events-none',
            ]"
        >
            <!-- Seek / Progress Bar -->
            <div class="relative flex items-center h-3 group/seek">
                <div class="w-full h-1.5 rounded-[5px] bg-white/20 overflow-hidden relative">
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
                    @input="onSeek"
                    aria-label="Seek"
                    class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                />
                <div
                    class="pointer-events-none absolute top-1/2 -translate-y-1/2 -translate-x-1/2 w-3.5 h-3.5 rounded-[5px] bg-[#E39A4E] border-2 border-white shadow transition-transform group-hover/seek:scale-110"
                    :style="{ left: `${progressPercent}%` }"
                />
            </div>

            <!-- Controls Row -->
            <div class="flex items-center justify-between gap-3 text-white">
                <!-- Left Controls: Play, Skip, Time -->
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="togglePlay"
                        class="w-8 h-8 rounded-[5px] bg-[#485858]/80 hover:bg-[#C87828] text-white inline-flex items-center justify-center transition cursor-pointer"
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
                        class="h-8 px-2 rounded-[5px] bg-white/10 hover:bg-[#485858] text-xs font-medium transition cursor-pointer"
                        title="-10s"
                    >
                        -10s
                    </button>
                    <button
                        type="button"
                        @click="skip(10)"
                        class="h-8 px-2 rounded-[5px] bg-white/10 hover:bg-[#485858] text-xs font-medium transition cursor-pointer"
                        title="+10s"
                    >
                        +10s
                    </button>

                    <span class="text-xs font-mono tabular-nums text-white/85 px-1">
                        {{ formatTime(currentTime) }} / {{ formatTime(duration) }}
                    </span>
                </div>

                <!-- Right Controls: Speed, Volume, Fullscreen -->
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="cycleSpeed"
                        class="h-8 px-2.5 rounded-[5px] bg-white/10 hover:bg-[#C87828] text-xs font-semibold tabular-nums transition cursor-pointer"
                        title="Playback speed"
                    >
                        {{ playbackRate }}x
                    </button>

                    <div class="hidden sm:flex items-center gap-1.5">
                        <button
                            type="button"
                            @click="toggleMute"
                            class="w-8 h-8 rounded-[5px] bg-white/10 hover:bg-[#485858] inline-flex items-center justify-center transition cursor-pointer"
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
                        class="w-8 h-8 rounded-[5px] bg-white/10 hover:bg-[#485858] inline-flex items-center justify-center transition cursor-pointer"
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
</template>
