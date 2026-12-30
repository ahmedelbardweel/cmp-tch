/**
 * The few requests that do not open a page (search, bell, sign-up code). Small on purpose:
 * this is loaded on the first visit, where every kilobyte delays the page on a phone.
 * A refused request throws an error with `response.status` and `response.data`.
 */
const send = async (method, url, { params, body, signal } = {}) => {
    const token = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/)?.[1];
    const response = await fetch(params ? `${url}?${new URLSearchParams(params)}` : url, {
        method,
        signal,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...(body ? { 'Content-Type': 'application/json' } : {}),
            ...(token && method !== 'GET' ? { 'X-XSRF-TOKEN': decodeURIComponent(token) } : {}),
        },
        body: body ? JSON.stringify(body) : undefined,
    });
    const data = await response.json().catch(() => null);

    if (!response.ok) {
        throw Object.assign(new Error(`${method} ${url}: ${response.status}`), { response: { status: response.status, data } });
    }

    return { data };
};

export default {
    get: (url, options) => send('GET', url, options),
    post: (url, body = {}) => send('POST', url, { body }),
};
