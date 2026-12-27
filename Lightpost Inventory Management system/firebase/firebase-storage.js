import { api } from './client.js';

export const ref = (_storage, path) => ({ path, url: null });

export function uploadBytesResumable(reference, file) {
    const form = new FormData();
    form.append('photo', file);
    const upload = api('upload_photo', form).then(({ url }) => { reference.url = url; });
    return {
        snapshot: { ref: reference },
        on(_event, _progress, onError, onComplete) { upload.then(onComplete, onError); }
    };
}

export const getDownloadURL = async (reference) => reference.url;
