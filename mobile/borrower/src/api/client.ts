import axios from 'axios';
import AsyncStorage from '@react-native-async-storage/async-storage';

//  Laravel API base URL
export const API_URL = 'http://10.38.162.34:8000/api';

const api = axios.create({
  baseURL: API_URL,
  headers: {
    'Content-Type': 'application/json',
  },
});

// ================= INTERCEPTOR (WITH DEBUG LOGS) =================
api.interceptors.request.use(
  async (config) => {
    try {
      const token = await AsyncStorage.getItem('borrower_token');

      //  DEBUG: Check token retrieval
      console.log(' Interceptor - Token found:', token ? 'YES' : 'NO');
      console.log(' Token value:', token);

      if (token && config.headers) {
        config.headers.Authorization = `Bearer ${token}`;
      }
    } catch (error) {
      console.log(' Token retrieval error:', error);
    }

    return config;
  },
  (error) => {
    console.log(' Axios interceptor error:', error);
    return Promise.reject(error);
  }
);

export default api;