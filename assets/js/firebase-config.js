/**
 * Firebase Client Configuration
 * ─────────────────────────────
 * Replace ALL placeholder values with your actual Firebase project config.
 * Find these in: Firebase Console → Project Settings → Your Apps → Web App
 *
 * This file is PUBLIC — never put secret keys here.
 * All sensitive keys (Key Secret, DB password) live in .env on the server.
 */

const FIREBASE_CONFIG = {
  apiKey:            "YOUR_API_KEY",
  authDomain:        "YOUR_PROJECT_ID.firebaseapp.com",
  projectId:         "YOUR_PROJECT_ID",
  storageBucket:     "YOUR_PROJECT_ID.appspot.com",
  messagingSenderId: "YOUR_MESSAGING_SENDER_ID",
  appId:             "YOUR_APP_ID"
};

// Initialise Firebase
firebase.initializeApp(FIREBASE_CONFIG);
const auth = firebase.auth();

/**
 * getIdToken()
 * Returns a fresh Firebase ID token for the current user.
 * Automatically refreshes if expired (Firebase handles this).
 */
async function getIdToken() {
  const user = auth.currentUser;
  if (!user) throw new Error("Not logged in");
  return await user.getIdToken(/* forceRefresh */ false);
}

/**
 * authFetch(url, options)
 * Wrapper around fetch() that automatically attaches the
 * Authorization: Bearer <token> header to every API call.
 */
async function authFetch(url, options = {}) {
  const token = await getIdToken();
  return fetch(url, {
    ...options,
    headers: {
      "Content-Type": "application/json",
      "Authorization": `Bearer ${token}`,
      ...(options.headers || {})
    }
  });
}
