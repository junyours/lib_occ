import axios from 'axios';
import * as SecureStore from 'expo-secure-store';


const BASE_URL = 'http://192.168.1.81:8000/api';
//10.171.214.48
// const API_URL = process.env.EXPO_PUBLIC_API_URL;

// if (!API_URL) {
//   throw new Error('EXPO_PUBLIC_API_URL is not defined. Check your .env file.');
// }

const api = axios.create({
   baseURL: BASE_URL,
  // baseURL: API_URL,
  headers: { 'Content-Type': 'application/json' },
});

api.interceptors.request.use(async (config) => {
  const token = await SecureStore.getItemAsync('staff_token');
  if (token && config.headers) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

export default api;