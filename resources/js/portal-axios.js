import axios from 'axios';

axios.interceptors.request.use(async (config) => {
    const method = (config.method ?? 'get').toLowerCase();
    const target = new URL(axios.getUri(config), window.location.href);

    if (['get', 'head', 'options'].includes(method) || target.origin !== window.location.origin) {
        return config;
    }

    config.withXSRFToken = false;
    if (config.headers.has('X-CSRF-TOKEN')) return config;

    const { data } = await axios.get('/session/csrf-token', {
        headers: { Accept: 'application/json' },
        timeout: config.timeout || 10000,
        signal: config.signal,
    });

    if (typeof data?.token !== 'string' || !data.token) {
        throw new Error('Missing CSRF token');
    }

    config.headers.set('X-CSRF-TOKEN', data.token);
    return config;
});

export default axios;
