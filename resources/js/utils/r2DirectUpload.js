export const r2ErrorMessage = (locale) =>
    locale === 'ar'
        ? 'تعذر الرفع المباشر إلى Cloudflare R2. تأكد من إضافة سياسة CORS في إعدادات الباكت ثم أعد المحاولة.'
        : 'Direct upload to Cloudflare R2 failed. Please verify the bucket CORS policy and try again.';

/**
 * Direct Browser-to-Cloudflare-R2 Pre-Signed PUT upload.
 * Bypasses Vercel's 4.5MB serverless payload limit and provides real XHR upload progress.
 */
export async function uploadDirectToR2(file, folder, onProgress) {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const presignRes = await fetch('/r2/presign-upload', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': token,
        },
        body: JSON.stringify({
            folder,
            filename: file.name,
            size: file.size,
        }),
    });

    if (!presignRes.ok) {
        return { usedR2: false };
    }

    const data = await presignRes.json();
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
