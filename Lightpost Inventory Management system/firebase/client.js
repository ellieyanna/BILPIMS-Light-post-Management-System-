// Sends a request to api.php and turns failures into Firebase-style errors (err.code / err.message).
const API_URL = new URL('api.php', import.meta.url);

export async function api(action, body = {}) {
    const isForm   = body instanceof FormData;
    const headers  = { 'X-Requested-With': 'lightpost' };
    if (!isForm) headers['Content-Type'] = 'application/json';

    const response = await fetch(`${API_URL}?action=${action}`, {
        method: 'POST',
        credentials: 'same-origin',
        headers,
        body: isForm ? body : JSON.stringify(body)
    });

    const result = await response.json().catch(() => ({
        ok: false, code: 'server-error', message: 'The server did not respond correctly. Is MySQL running in XAMPP?'
    }));
    if (!result.ok) throw Object.assign(new Error(result.message), { code: result.code });
    return result.data;
}
