/** Long lessons stay smooth on ordinary connections at 720p and about 1.8 Mbit/s. */
const MAX_SHORT_SIDE = 720;
const MAX_FRAME_RATE = 30;
const TARGET_BITRATE = 1_800_000;
const LIGHT_ENOUGH_BITRATE = 2_500_000;
const WEB_CODECS = ['avc', 'vp8', 'vp9', 'av1'];

const even = (n) => Math.max(2, Math.round(n / 2) * 2);

/**
 * Shrinks a video in the browser before upload.
 * Returns the original file whenever compressing is unsupported, unnecessary or would lose the sound.
 * Rejects only when `signal` is aborted.
 */
export async function compressVideo(file, { onProgress, signal } = {}) {
    if (typeof VideoEncoder === 'undefined') return file;

    let input;
    try {
        const media = await import('mediabunny');
        input = new media.Input({ formats: media.ALL_FORMATS, source: new media.BlobSource(file) });

        const video = await input.getPrimaryVideoTrack();
        if (!video) return file;

        const [width, height, codec, seconds, stats] = await Promise.all([
            video.getDisplayWidth(),
            video.getDisplayHeight(),
            video.getCodec(),
            input.computeDuration(),
            video.computePacketStats(100),
        ]);
        const scale = Math.min(1, MAX_SHORT_SIDE / Math.min(width, height));
        const sourceBitrate = (file.size * 8) / seconds;
        const playsEverywhere = WEB_CODECS.includes(codec) && /\.(mp4|webm)$/i.test(file.name);
        if (scale === 1 && sourceBitrate <= LIGHT_ENOUGH_BITRATE && playsEverywhere) return file;

        const output = new media.Output({
            format: new media.Mp4OutputFormat({ fastStart: 'in-memory' }),
            target: new media.BufferTarget(),
        });
        const conversion = await media.Conversion.init({
            input,
            output,
            tracks: 'primary',
            showWarnings: false,
            video: {
                width: even(width * scale),
                height: even(height * scale),
                fit: 'contain',
                codec: 'avc',
                quality: new media.Quality({ bitrate: Math.round(Math.min(TARGET_BITRATE, sourceBitrate)) }),
                keyFrameInterval: 2,
                forceTranscode: true,
                ...(stats.averagePacketRate > MAX_FRAME_RATE + 1 ? { frameRate: MAX_FRAME_RATE } : {}),
            },
            audio: { codec: 'aac' },
        });
        if (!conversion.isValid || conversion.discardedTracks.length > 0) return file;

        conversion.onProgress = (progress) => onProgress?.({ percentage: Math.min(100, Math.round(progress * 100)) });
        const cancel = () => conversion.cancel();
        signal?.addEventListener('abort', cancel, { once: true });
        try {
            signal?.throwIfAborted();
            await conversion.execute();
        } finally {
            signal?.removeEventListener('abort', cancel);
        }

        const { buffer } = output.target;
        if (!buffer || buffer.byteLength >= file.size) return file;

        return new File([buffer], file.name.replace(/\.[^.]+$/, '') + '.mp4', { type: 'video/mp4' });
    } catch (error) {
        signal?.throwIfAborted();
        console.warn('Video compression skipped', error);
        return file;
    } finally {
        input?.dispose();
    }
}
