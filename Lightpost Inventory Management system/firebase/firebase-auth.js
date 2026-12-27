import { api } from './client.js';

const listeners = new Set();

export const auth = {
    currentUser: null,
    onAuthStateChanged(callback) {
        listeners.add(callback);
        ready.then(() => { if (listeners.has(callback)) callback(auth.currentUser); });
        return () => listeners.delete(callback);
    }
};

// Restore the logged-in user from the PHP session when a page opens.
const ready = api('me')
    .catch((err) => { console.error(err); return null; })
    .then((user) => { auth.currentUser = user; });

async function setUser(user) {
    await ready;
    auth.currentUser = user;
    return { user };
}

export const onAuthStateChanged = (_auth, callback) => auth.onAuthStateChanged(callback);

export const signInWithEmailAndPassword = async (_auth, email, password) => setUser(await api('login', { email, password }));

export const createUserWithEmailAndPassword = async (_auth, email, password) => setUser(await api('signup', { email, password }));

export const fetchSignInMethodsForEmail = (_auth, email) => api('email_methods', { email });

export async function signOut() {
    await api('logout');
    await setUser(null);
}

export const EmailAuthProvider = { credential: (email, password) => ({ email, password }) };

export const reauthenticateWithCredential = (_user, credential) => api('reauth', { password: credential.password });

export const updatePassword = (_user, password) => api('change_password', { password });

// There is no mail server, so the new email applies as soon as the password is confirmed.
export async function verifyBeforeUpdateEmail(user, email) {
    const result = await api('change_email', { email });
    user.email = result.email;
}

// The pages remove users/{uid} first, which already deletes the account.
export const deleteUser = () => signOut();

export async function sendPasswordResetEmail() {
    throw new Error('Reset emails are not available. Please ask the system administrator to reset your password.');
}
