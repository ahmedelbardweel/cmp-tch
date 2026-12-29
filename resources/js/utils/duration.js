/** 101 → 1:41, 7162 → 1:59:22 */
export const clock = (seconds) => {
    const total = Math.max(0, Math.round(Number(seconds) || 0));
    const pad = (n) => String(n).padStart(2, '0');
    const h = Math.floor(total / 3600);
    const m = Math.floor((total % 3600) / 60);
    return h ? `${h}:${pad(m)}:${pad(total % 60)}` : `${m}:${pad(total % 60)}`;
};

/** Length of a lesson. Older lessons only know their minutes. */
export const lessonSeconds = (lesson) => lesson.duration_seconds ?? (lesson.duration_minutes || 0) * 60;

export const sumSeconds = (lessons, of) => lessons.reduce((sum, lesson) => sum + of(lesson), 0);
