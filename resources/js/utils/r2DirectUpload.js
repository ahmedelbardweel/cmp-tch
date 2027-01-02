/** What to show when an upload fails: the server's own words when it gave any */
export const r2ErrorMessage = (locale, error) =>
    error?.shown || (locale === 'ar' ? 'تعذر رفع الملف. تأكد من الاتصال بالإنترنت ثم أعد المحاولة.' : 'The file could not be uploaded. Check your connection and try again.');

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
const wait = (ms) => new Promise((resolve) => { setTimeout(resolve, ms); });

const PART = 4 * 1024 * 1024;
const SMALLEST_PART = 256 * 1024;

const sendPart = (url, key, from, part, onSent) => new Promise((resolve) => {
    const xhr = new XMLHttpRequest();
    xhr.open('POST', url, true);
    xhr.setRequestHeader('Content-Type', 'application/octet-stream');
    xhr.setRequestHeader('Accept', 'application/json');
    xhr.setRequestHeader('X-CSRF-TOKEN', csrf());
    xhr.setRequestHeader('X-Upload-Key', key);
    xhr.setRequestHeader('X-Upload-From', String(from));
    xhr.upload.onprogress = (event) => onSent(event.loaded);
    const answer = () => {
        let data = {};
        try { data = JSON.parse(xhr.responseText); } catch { /* an error page of the web server */ }
        resolve({ status: xhr.status, data });
    };
    xhr.onload = answer;
    xhr.onerror = answer;
    xhr.send(part);
});

/** Sends a file to the site's own server part by part. A part that fails is sent again alone, and smaller when it was too large. */
async function sendInParts(file, { part_url: url, key }, onProgress) {
    let at = 0;
    let size = PART;
    let failures = 0;
    const tell = (loaded) => onProgress?.({ percentage: Math.min(100, Math.round((loaded / file.size) * 100)), loaded, total: file.size });

    for (;;) {
        const { status, data } = await sendPart(url, key, at, file.slice(at, at + size), (sent) => tell(Math.min(file.size, at + sent)));
        if (status === 200 && data.done) return tell(file.size);
        if ((status === 200 || status === 409) && Number.isInteger(data.at) && data.at !== at) {
            at = data.at;
            failures = 0;
            continue;
        }
        if ([401, 403, 404, 419].includes(status)) throw new Error(`Upload stopped with HTTP ${status}`);
        // A part may be too large for the server. Some say so (413), some cut the connection, some answer as if nothing was sent.
        if (size > SMALLEST_PART && (status === 413 || failures > 0)) {
            size = Math.max(SMALLEST_PART, size / 2);
        } else {
            failures += 1;
        }
        if (failures > 6) throw new Error(`Upload stopped with HTTP ${status}`);
        if (status !== 413) await wait(Math.min(8000, 400 * 2 ** failures));
    }
}

/**
 * Sends a file before its form: to the site's own server in parts, or straight to Cloudflare R2 where uploads are kept there.
 * The name "usedR2" means the file has arrived and the form only needs its key.
 */
export async function uploadDirectToR2(file, folder, onProgress) {
    const presignRes = await fetch('/r2/presign-upload', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrf(),
        },
        body: JSON.stringify({
            folder,
            filename: file.name,
            size: file.size,
        }),
    });

    if (presignRes.status === 422) {
        const error = new Error('refused');
        error.shown = (await presignRes.json()).message;
        throw error;
    }
    if (!presignRes.ok) {
        return { usedR2: false };
    }

    const data = await presignRes.json();
    if (data?.enabled && data.part_url) {
        await sendInParts(file, data, onProgress);
        return { usedR2: true, key: data.key, filename: data.filename || file.name };
    }
    if (!data?.enabled || !data?.upload_url) {
        return { usedR2: false };
    }

    await new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        xhr.open('PUT', data.upload_url, true);

        xhr.upload.onprogress = (event) => {
            if (event.lengthComputable && typeof onProgress === 'function') {
                const percentage = Math.min(100, Math.round((event.loaded / event.total) * 100));
                onProgress({
                    percentage,
                    loaded: event.loaded,
                    total: event.total,
                });
            }
        };

        xhr.onload = () => {
            if (xhr.status >= 200 && xhr.status < 300) {
                resolve();
            } else {
                reject(new Error(`R2 upload failed with HTTP ${xhr.status}`));
            }
        };

        xhr.onerror = () => {
            reject(new Error('R2_CORS_OR_NETWORK'));
        };

        xhr.send(file);
    });

    return {
        usedR2: true,
        key: data.key,
        filename: data.filename || file.name,
    };
}
