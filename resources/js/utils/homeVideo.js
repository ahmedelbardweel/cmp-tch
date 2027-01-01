/** The id of a YouTube video, from any of the ways its address is written */
export const youtubeId = (url) => String(url || '').match(/(?:youtu\.be\/|youtube(?:-nocookie)?\.com\/(?:watch\?(?:[^#]*&)?v=|shorts\/|live\/|embed\/))([\w-]{11})/)?.[1] || '';

/** The address of a video uploaded to the site, or nothing when it is a link */
export const uploadedVideo = (url) => (String(url || '').startsWith('/media/') ? url : '');

/**
 * Whether this is a phone. Asked of the device and not of the window, so a narrow window on a computer is still a computer
 * and a phone held sideways is still a phone. A tablet shows the computer layout, so it counts as a computer.
 */
export const isPhone = () =>
    /iPhone|iPod|Android.+Mobile/i.test(navigator.userAgent)
    || (window.matchMedia('(pointer: coarse)').matches && Math.min(window.screen.width, window.screen.height) < 600);

/** The videos this visitor sees: those for every device and those for theirs. When none is for theirs, all of them. */
export const videosForDevice = (videos) => {
    const all = (videos || [])
        .map((video) => ({ ...video, id: youtubeId(video.url), file: uploadedVideo(video.url), tall: /\/shorts\//.test(video.url) }))
        .filter((video) => video.id || video.file);
    const hidden = isPhone() ? 'computer' : 'phone';
    const mine = all.filter((video) => video.device !== hidden);
    return mine.length ? mine : all;
};
