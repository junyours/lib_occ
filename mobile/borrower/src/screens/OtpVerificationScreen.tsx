import React, { useState, useEffect } from 'react';
import {
  View,
  Text,
  TextInput,
  TouchableOpacity,
  StyleSheet,
  ActivityIndicator,
  Image,
} from 'react-native';
import { LinearGradient } from 'expo-linear-gradient';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { RouteProp } from '@react-navigation/native';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { RootStackParamList } from '../navigation/types';
import api from '../api/client';
import { BASE_URL } from '../api/config';
import { AlertModal, useAlert } from '../components/AlertModal';

type OtpVerificationProps = {
  navigation: NativeStackNavigationProp<RootStackParamList, 'OtpVerification'>;
  route: RouteProp<RootStackParamList, 'OtpVerification'>;
};

export default function OtpVerificationScreen({ navigation, route }: OtpVerificationProps) {
  const { email } = route.params;
  const [otp, setOtp] = useState('');
  const [loading, setLoading] = useState(false);
  const [logoUrl, setLogoUrl] = useState<string | null>(null);

  useEffect(() => {
    fetchAppSettings();
  }, []);

  const fetchAppSettings = async () => {
    try {
      const res = await api.get('/app-settings');
      setLogoUrl(res.data.logo_url || null);
    } catch (error) {
      console.log('fetchAppSettings error:', error);
      setLogoUrl(null);
    }
  };
  const { alertConfig, showAlert, hideAlert } = useAlert();

  const handleVerifyOTP = async () => {
    if (!otp.trim()) {
      showAlert('Error', 'Please enter OTP');
      return;
    }

    setLoading(true);
    try {
      const response = await api.post('/borrower/verify-otp', {
        email,
        otp,
      });

      const { token, borrower } = response.data;

      // 💾 STORE USING ASYNC STORAGE
      // borrower.verification_status is the source of truth other screens
      // (HomeScreen, BookDetailScreen) read to decide whether borrowing
      // actions should be enabled or shown as view-only/pending.
      await AsyncStorage.setItem('borrower_token', token);
      await AsyncStorage.setItem('borrower_data', JSON.stringify(borrower));

      const isPending = borrower?.verification_status === 'pending';

      // Everyone gets into the app regardless of status — pending accounts
      // just get view-only access until an admin verifies them. Let the
      // person know that up front instead of silently limiting them later.
      if (isPending) {
        showAlert(
          'Account Pending Verification',
          "You're in! Your account is still pending verification by an admin, so for now you can browse the library, but Borrow In / Borrow Out will stay disabled until your account is verified.",
          [{ text: 'Got it', onPress: () => navigation.replace('Main') }]
        );
      } else {
        navigation.replace('Main');
      }
    } catch (error: any) {
      showAlert(
        'Error',
        error.response?.data?.message || 'Invalid or expired OTP'
      );
    } finally {
      setLoading(false);
    }
  };

  const handleResendOTP = async () => {
    setLoading(true);
    try {
      await api.post('/borrower/send-otp', { email });
      showAlert('Success', 'OTP resent successfully');
    } catch (error: any) {
      showAlert('Error', 'Failed to resend OTP');
    } finally {
      setLoading(false);
    }
  };

  return (
    <>
      <LinearGradient colors={['#085d42', '#0d805a']} style={styles.container}>
        <View style={styles.innerContainer}>

          <Image
            source={logoUrl ? { uri: logoUrl } : require('../../assets/icon.png')}
            style={styles.logo}
            resizeMode="contain"
          />

          <Text style={styles.title}>Verify OTP</Text>
          <Text style={styles.subtitle}>Enter the code sent to</Text>
          <Text style={styles.email}>{email}</Text>

          <View style={styles.card}>

            <TextInput
              style={styles.input}
              placeholder="Enter 6-digit OTP"
              keyboardType="number-pad"
              value={otp}
              onChangeText={setOtp}
              maxLength={6}
              textAlign="center"
            />

            <TouchableOpacity
              style={styles.button}
              onPress={handleVerifyOTP}
              disabled={loading}
            >
              <LinearGradient colors={['#7c3aed', '#2563eb']} style={styles.buttonInner}>
                {loading ? (
                  <ActivityIndicator color="#fff" />
                ) : (
                  <Text style={styles.buttonText}>Verify</Text>
                )}
              </LinearGradient>
            </TouchableOpacity>

            <TouchableOpacity onPress={handleResendOTP}>
              <Text style={styles.resend}>Resend OTP</Text>
            </TouchableOpacity>

          </View>

        </View>
      </LinearGradient>
      <AlertModal config={alertConfig} onClose={hideAlert} />
    </>
  );
}

/* ================= STYLES ================= */

const styles = StyleSheet.create({
  container: { flex: 1 },

  innerContainer: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
    padding: 24,
  },

  logo: {
    width: 90,
    height: 90,
    backgroundColor: '#fff',
    borderRadius: 50,
    marginBottom: 20,
  },

  title: {
    fontSize: 26,
    fontWeight: 'bold',
    color: '#fff',
  },

  subtitle: {
    color: '#c7d2fe',
    marginTop: 5,
  },

  email: {
    color: '#fff',
    fontWeight: 'bold',
    marginBottom: 20,
  },

  card: {
    width: '100%',
    backgroundColor: '#fff',
    borderRadius: 20,
    padding: 20,
  },

  input: {
    borderWidth: 1,
    borderColor: '#ddd',
    borderRadius: 12,
    padding: 14,
    marginBottom: 15,
  },

  button: {
    borderRadius: 40,
    overflow: 'hidden',
  },

  buttonInner: {
    padding: 14,
    alignItems: 'center',
  },

  buttonText: {
    color: '#fff',
    fontWeight: 'bold',
  },

  resend: {
    marginTop: 15,
    textAlign: 'center',
    color: '#64748b',
  },
});