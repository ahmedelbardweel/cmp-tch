/** The id of a YouTube video, from any of the ways its address is written */
export const youtubeId = (url) => String(url || '').match(/(?:youtu\.be\/|youtube(?:-nocookie)?\.com\/(?:watch\?(?:[^#]*&)?v=|shorts\/|live\/|embed\/))([\w-]{11})/)?.[1] || '';
