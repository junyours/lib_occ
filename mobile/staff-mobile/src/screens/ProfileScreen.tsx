import React, { useEffect, useState } from 'react';
import {
  View,
  Text,
  StyleSheet,
  TouchableOpacity,
  ActivityIndicator,
  Alert,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';   // ✅ correct
import { LinearGradient } from 'expo-linear-gradient';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import * as SecureStore from 'expo-secure-store';
import { RootStackParamList } from '../navigation/AppNavigator';
import { Ionicons } from '@expo/vector-icons';

type Props = {
  navigation: NativeStackNavigationProp<RootStackParamList, 'Profile'>;
};

const C = {
  deepGreen: '#0f4c2a',
  midGreen: '#1a7a42',
  bg: '#f4fbf6',
  white: '#fff',
  muted: '#5a7265',
  charcoal: '#1c2b22',
  red: '#ef4444',
};

export default function ProfileScreen({ navigation }: Props) {
  const [staff, setStaff] = useState<any>(null);

  useEffect(() => {
    loadStaff();
  }, []);

  const loadStaff = async () => {
    const data = await SecureStore.getItemAsync('staff_data');
    if (data) setStaff(JSON.parse(data));
  };

  const handleLogout = () => {
    Alert.alert('Logout', 'Are you sure you want to logout?', [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Logout',
        style: 'destructive',
        onPress: async () => {
          await SecureStore.deleteItemAsync('staff_token');
          await SecureStore.deleteItemAsync('staff_data');
          navigation.replace('Login');
        },
      },
    ]);
  };

  if (!staff) {
    return (
      <SafeAreaView style={styles.loadingContainer}>
        <ActivityIndicator size="large" color={C.midGreen} />
      </SafeAreaView>
    );
  }

  const initials = staff.name?.split(' ').map((w: string) => w[0]).join('').slice(0, 2).toUpperCase() ?? 'S';

  return (
    <SafeAreaView style={{ flex: 1, backgroundColor: C.bg }}>
      <View style={styles.header}>
        <Text style={styles.headerTitle}>Profile</Text>
      </View>
      <View style={styles.content}>
        <View style={styles.avatarSection}>
          <View style={styles.avatar}>
            <Text style={styles.avatarText}>{initials}</Text>
          </View>
          <Text style={styles.name}>{staff.name}</Text>
          <Text style={styles.email}>{staff.email}</Text>
        </View>

        <View style={styles.card}>
          <View style={styles.infoRow}>
            <Ionicons name="id-card-outline" size={20} color={C.muted} />
            <Text style={styles.infoLabel}>Reference Code</Text>
            <Text style={styles.infoValue}>{staff.reference_code}</Text>
          </View>
          <View style={styles.divider} />
          <View style={styles.infoRow}>
            <Ionicons name="briefcase-outline" size={20} color={C.muted} />
            <Text style={styles.infoLabel}>Role</Text>
            <Text style={styles.infoValue}>{staff.library_role || 'Staff'}</Text>
          </View>
          <View style={styles.divider} />
          <View style={styles.infoRow}>
            <Ionicons name="call-outline" size={20} color={C.muted} />
            <Text style={styles.infoLabel}>Phone</Text>
            <Text style={styles.infoValue}>{staff.phone || '—'}</Text>
          </View>
        </View>

        <TouchableOpacity style={styles.logoutBtn} onPress={handleLogout}>
          <LinearGradient colors={['#dc2626', '#ef4444']} style={styles.logoutGradient}>
            <Ionicons name="log-out-outline" size={20} color="#fff" />
            <Text style={styles.logoutText}>Logout</Text>
          </LinearGradient>
        </TouchableOpacity>
      </View>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  loadingContainer: { flex: 1, justifyContent: 'center', alignItems: 'center', backgroundColor: C.bg },
  header: { paddingHorizontal: 20, paddingTop: 16, paddingBottom: 8, backgroundColor: C.white, borderBottomWidth: 1, borderBottomColor: '#c6e8d4' },
  headerTitle: { fontSize: 24, fontWeight: '800', color: C.deepGreen },
  content: { flex: 1, padding: 20 },
  avatarSection: { alignItems: 'center', marginBottom: 24 },
  avatar: { width: 90, height: 90, borderRadius: 45, backgroundColor: C.deepGreen, alignItems: 'center', justifyContent: 'center', marginBottom: 12, borderWidth: 3, borderColor: C.white, shadowColor: '#000', shadowOpacity: 0.1, shadowRadius: 6, elevation: 3 },
  avatarText: { fontSize: 36, fontWeight: '800', color: C.white },
  name: { fontSize: 22, fontWeight: '800', color: C.charcoal },
  email: { fontSize: 14, color: C.muted, marginTop: 4 },
  card: { backgroundColor: C.white, borderRadius: 20, padding: 18, marginBottom: 24, borderWidth: 1, borderColor: '#c6e8d4' },
  infoRow: { flexDirection: 'row', alignItems: 'center', paddingVertical: 10 },
  infoLabel: { flex: 1, marginLeft: 12, fontSize: 14, fontWeight: '600', color: C.charcoal },
  infoValue: { fontSize: 14, color: C.midGreen, fontWeight: '500', maxWidth: '50%' },
  divider: { height: 1, backgroundColor: '#e2e8f0', marginVertical: 4 },
  logoutBtn: { borderRadius: 40, overflow: 'hidden' },
  logoutGradient: { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8, paddingVertical: 14 },
  logoutText: { color: '#fff', fontSize: 16, fontWeight: '700' },
});