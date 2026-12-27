// The original Firebase project was removed by its author. The files in this folder
// provide the same functions but keep the accounts in the local MySQL database.
//
// To go back to a real Firebase project: put its config here (initializeApp, getAuth,
// getDatabase, getStorage) and point the page imports back to
// https://www.gstatic.com/firebasejs/10.12.4/
export { auth } from './firebase-auth.js';
export const db      = {};
export const storage = {};
