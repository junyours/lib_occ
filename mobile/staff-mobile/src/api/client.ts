import axios from 'axios';
import * as SecureStore from 'expo-secure-store';

const API_URL = 'http://10.234.136.48:8000/api';

const api = axios.create({ 
  baseURL: API_URL,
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