import { compressVideo } from './compressVideo';
import { r2ErrorMessage, uploadDirectToR2 } from './r2DirectUpload';

const mb = (bytes) => `${(bytes / (1024 * 1024)).toFixed(1)} MB`;

/** Sends the file through the site itself, where no outside storage is connected */
const sendThroughSite = async (file) => {
    const body = new FormData();
    body.append('video', file);
    const answer = await fetch('/landing-management/video', {
        method: 'POST',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '' },
        body,
    });
    if (!answer.ok) throw new Error('upload');
    return (await answer.json()).url;
};

/**
 * Compresses a video the way lessons are compressed, then uploads it.
 * Gives its public address and what compressing saved. Throws an Error whose message can be shown.
 */
export async function sendHomeVideo(file, { signal, locale, onStep }) {
    const ready = await compressVideo(file, { signal, onProgress: (progress) => onStep({ compressing: true, progress }) });
    if (!/\.(mp4|webm)$/i.test(ready.name)) {
        throw new Error(locale === 'ar' ? 'تعذر تحويل هذا الفيديو. احفظه بصيغة MP4 ثم ارفعه.' : 'This video could not be converted. Save it as MP4, then upload it.');
    }

    onStep({ compressing: false, progress: { percentage: 0 } });
    let url;
    try {
        const sent = await uploadDirectToR2(ready, 'public-media', (progress) => {
            if (!signal.aborted) onStep({ compressing: false, progress });
        });
        url = sent.usedR2 ? sent.key.replace(/^public-media/, '/media') : await sendThroughSite(ready);
    } catch (error) {
        throw new Error(r2ErrorMessage(locale, error));
    }
    signal.throwIfAborted();

    return { url, summary: ready === file ? '' : locale === 'ar' ? `من ${mb(file.size)} إلى ${mb(ready.size)}` : `${mb(file.size)} → ${mb(ready.size)}` };
}
