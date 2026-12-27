import { api } from './client.js';

export const ref   = (_db, path = '') => ({ path });
export const child = (parent, path) => ({ path: parent.path ? `${parent.path}/${path}` : path });

export async function get(reference) {
    const value = await api('db_get', { path: reference.path });
    return { exists: () => value !== null, val: () => value };
}

export const update = (reference, values) => api('db_update', { path: reference.path, values });
export const remove = (reference) => api('db_remove', { path: reference.path });

// Writing a single field (users/{uid}/{field}) is the same as updating that field.
export function set(reference, value) {
    if (value !== null && typeof value === 'object') return update(reference, value);
    const parts = reference.path.split('/');
    const field = parts.pop();
    return update({ path: parts.join('/') }, { [field]: value });
}

export function onValue(reference, callback, onError = console.error) {
    get(reference).then(callback, onError);
    return () => {};
}
