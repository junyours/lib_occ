// Single source of truth for server URLs.
// Expo only inlines the literal expression `process.env.EXPO_PUBLIC_*`,
// so don't destructure or index process.env dynamically.
const envUrl = process.env.EXPO_PUBLIC_API_URL;

if (!envUrl) {
  throw new Error('EXPO_PUBLIC_API_URL is not defined. Check your .env file.');
}

// https://lawngreen-chicken-893713.hostingersite.com/api
export const API_URL = envUrl.replace(/\/+$/, '');

// https://lawngreen-chicken-893713.hostingersite.com  (no /api, used for /storage images)
export const BASE_URL = API_URL.replace(/\/api$/, '');