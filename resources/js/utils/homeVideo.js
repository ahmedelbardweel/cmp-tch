/** The id of a YouTube video, from any of the ways its address is written */
export const youtubeId = (url) => String(url || '').match(/(?:youtu\.be\/|youtube(?:-nocookie)?\.com\/(?:watch\?(?:[^#]*&)?v=|shorts\/|live\/|embed\/))([\w-]{11})/)?.[1] || '';

/** The address of a video uploaded to the site, or nothing when it is a link */
export const uploadedVideo = (url) => (String(url || '').startsWith('/media/') ? url : '');
