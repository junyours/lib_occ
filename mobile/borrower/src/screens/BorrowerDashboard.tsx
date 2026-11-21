import React, { useEffect, useState } from 'react';
import { View, Text, StyleSheet, TouchableOpacity, ScrollView, ActivityIndicator, Image } from 'react-native';
import { LinearGradient } from 'expo-linear-gradient';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import * as SecureStore from 'expo-secure-store';
import { RootStackParamList } from '../navigation/types';
import { Borrower } from '../types';
import Logo from '../../assets/icon.png'

// export const BASE_URL = process.env.EXPO_PUBLIC_API_URL;

// if (!BASE_URL) {
//   throw new Error('EXPO_PUBLIC_API_URL is not defined. Check your .env file.');
// } kana silaa duha 

export const BASE_URL = 'http://192.168.1.81:8000/api';
export const ASSET_URL = 'http://192.168.1.81:8000';   // ✅ BAG-O — walay /api

type DashboardProps = {
  navigation: NativeStackNavigationProp<RootStackParamList, 'Main'>;
};

export default function BorrowerDashboard({ navigation }: DashboardProps) {
  const [borrower, setBorrower] = useState<Borrower | null>(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    loadBorrower();
  }, []);

  const loadBorrower = async () => {
    const data = await SecureStore.getItemAsync('borrower_data');
    if (data) setBorrower(JSON.parse(data));
    setLoading(false);
  };

  const handleLogout = async () => {
    await SecureStore.deleteItemAsync('borrower_token');
    await SecureStore.deleteItemAsync('borrower_data');
    navigation.replace('Login');
  };

  if (loading) {
    return (
      <LinearGradient colors={['#1e3a8a', '#6d28d9']} style={styles.center}>
        <ActivityIndicator size="large" color="#fff" />
      </LinearGradient>
    );
  }

  if (!borrower) {
    return (
      <LinearGradient colors={['#1e3a8a', '#6d28d9']} style={styles.center}>
        <Text style={styles.errorText}>No user data found. Please log in again.</Text>
        <TouchableOpacity onPress={handleLogout}>
          <Text style={styles.loginLink}>Go to Login</Text>
        </TouchableOpacity>
      </LinearGradient>
    );
  }

  return (
    <LinearGradient colors={['#1e3a8a', '#6d28d9']} style={styles.container}>
      <ScrollView contentContainerStyle={styles.scrollContent}>
        <Image source={Logo} style={styles.logo} />
        {/* <Image source={{ uri: `${BASE_URL}/storage/images/lib.png` }} style={styles.logo} resizeMode="contain" /> */}
        <Text style={styles.welcome}>Welcome, {borrower.name}!</Text>
        <Text style={styles.roleText}>Borrower</Text>

        <View style={styles.card}>
          <Text style={styles.label}>Email</Text>
          <Text style={styles.value}>{borrower.email}</Text>
        </View>

        <TouchableOpacity style={styles.logoutButton} onPress={handleLogout}>
          <LinearGradient colors={['#dc2626', '#ef4444']} style={styles.logoutGradient}>
            <Text style={styles.logoutText}>Logout</Text>
          </LinearGradient>
        </TouchableOpacity>
      </ScrollView>
    </LinearGradient>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1 },
  scrollContent: { flexGrow: 1, alignItems: 'center', justifyContent: 'center', padding: 20 },
  center: { flex: 1, justifyContent: 'center', alignItems: 'center' },
  logo: { width: 100, height: 100, borderRadius: 50, backgroundColor: '#fff', marginBottom: 20, padding: 10 },
  welcome: { fontSize: 28, fontWeight: 'bold', color: '#fff', marginBottom: 8, textAlign: 'center' },
  roleText: { fontSize: 16, color: '#c7d2fe', marginBottom: 30, textAlign: 'center' },
  card: { backgroundColor: 'rgba(255,255,255,0.95)', borderRadius: 20, padding: 20, width: '100%', marginBottom: 20 },
  label: { fontSize: 14, fontWeight: 'bold', color: '#64748b', marginBottom: 4 },
  value: { fontSize: 16, color: '#0f172a' },
  logoutButton: { borderRadius: 40, overflow: 'hidden', width: '100%' },
  logoutGradient: { paddingVertical: 14, alignItems: 'center' },
  logoutText: { color: '#fff', fontSize: 16, fontWeight: 'bold' },
  errorText: { color: '#fff', marginBottom: 16 },
  loginLink: { color: '#facc15', fontSize: 16 },
});