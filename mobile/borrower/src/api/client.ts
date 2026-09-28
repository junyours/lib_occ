import axios from 'axios';
import AsyncStorage from '@react-native-async-storage/async-storage';

// Laravel API base URL (inlined at build time from EXPO_PUBLIC_API_URL)
export const API_URL = process.env.EXPO_PUBLIC_API_URL;

if (!API_URL) {
  throw new Error('EXPO_PUBLIC_API_URL is not defined. Check your .env file.');
}

const api = axios.create({
  baseURL: API_URL,
  headers: {
    'Content-Type': 'application/json',
  },
});

api.interceptors.request.use(
  async (config) => {
    try {
      const token = await AsyncStorage.getItem('borrower_token');

      if (__DEV__) {
        console.log('Interceptor - Token found:', token ? 'YES' : 'NO');
      }

      if (token && config.headers) {
        config.headers.Authorization = `Bearer ${token}`;
      }
    } catch (error) {
      console.log('Token retrieval error:', error);
    }

    return config;
  },
  (error) => Promise.reject(error)
);

export default api;