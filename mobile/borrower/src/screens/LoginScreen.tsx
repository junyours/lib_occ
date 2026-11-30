import React, { useState, useEffect } from 'react';
import {
  View,
  Text,
  TextInput,
  TouchableOpacity,
  StyleSheet,
  ActivityIndicator,
  Image,
  KeyboardAvoidingView,
  Platform,
  Modal,
  ScrollView,
} from 'react-native';
import { LinearGradient } from 'expo-linear-gradient';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { RootStackParamList } from '../navigation/types';
import api from '../api/client';
import { BASE_URL } from '../api/config';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { Ionicons } from '@expo/vector-icons';
import { AlertModal, useAlert } from '../components/AlertModal';
// import Logo from '../../assets/icon.png'

type LoginScreenProps = {
  navigation: NativeStackNavigationProp<RootStackParamList, 'Login'>;
};

export default function LoginScreen({ navigation }: LoginScreenProps) {
  const [step, setStep] = useState<'welcome' | 'login'>('welcome');
  const [logoUrl, setLogoUrl] = useState<string | null>(null);
  const [email, setEmail] = useState<string>('');
  const [password, setPassword] = useState<string>('');       // ✅ GIBALIK
  const [showPassword, setShowPassword] = useState(false);    // ✅ NEW
  const [loading, setLoading] = useState<boolean>(false);
  const [showTerms, setShowTerms] = useState(false);
  const [showFullTerms, setShowFullTerms] = useState(false);
  const { alertConfig, showAlert, hideAlert } = useAlert();

  // Forgot Password States
  const [showForgotPassword, setShowForgotPassword] = useState(false);
  const [resetEmail, setResetEmail] = useState<string>('');
  const [resetLoading, setResetLoading] = useState<boolean>(false);
  const [resetCodeSent, setResetCodeSent] = useState(false);
  const [resetOtp, setResetOtp] = useState<string>('');
  const [newPassword, setNewPassword] = useState<string>('');
  const [confirmNewPassword, setConfirmNewPassword] = useState<string>('');

  // ================= FETCH APP SETTINGS =================
  const fetchAppSettings = async () => {
    try {
      const res = await api.get('/app-settings');

      // If backend returns logo_url
      setLogoUrl(res.data.logo_url || null);
    } catch (error) {
      console.log('Failed to fetch app logo:', error);
      setLogoUrl(null);
    }
  };
  // ================= LOAD APP SETTINGS =================
  useEffect(() => {
    fetchAppSettings();
  }, []);

  // ================= LOGIN =================
  const handleLogin = async () => {
    if (!email.trim() || !password.trim()) {
      showAlert('Error', 'Please fill all fields');
      return;
    }

    setLoading(true);
    try {
      const response = await api.post('/borrower/login', {
        email,
        password,
      });

      const { token, borrower } = response.data;

      if (!token) {
        showAlert('Error', 'No token received from server');
        return;
      }

      await AsyncStorage.setItem('borrower_token', token);
      await AsyncStorage.setItem('borrower_data', JSON.stringify(borrower));

      navigation.replace('Main');

    } catch (error: any) {
      showAlert(
        'Login Failed',
        error.response?.data?.message || 'Invalid credentials'
      );
    } finally {
      setLoading(false);
    }
  };

  // ================= FORGOT PASSWORD - SEND OTP =================
  const handleSendResetOtp = async () => {
    if (!resetEmail.trim()) {
      showAlert('Error', 'Please enter your email');
      return;
    }

    setResetLoading(true);
    try {
      await api.post('/borrower/forgot-password', { email: resetEmail });
      setResetCodeSent(true);
      showAlert('Success', 'OTP sent to your email');
    } catch (error: any) {
      showAlert(
        'Error',
        error.response?.data?.message || 'Failed to send OTP'
      );
    } finally {
      setResetLoading(false);
    }
  };

  // ================= FORGOT PASSWORD - VERIFY OTP & RESET =================
  const handleResetPassword = async () => {
    if (!resetOtp.trim() || !newPassword.trim() || !confirmNewPassword.trim()) {
      showAlert('Error', 'Please fill all fields');
      return;
    }

    if (newPassword !== confirmNewPassword) {
      showAlert('Error', 'Passwords do not match');
      return;
    }

    if (newPassword.length < 8) {
      showAlert('Error', 'Password must be at least 8 characters');
      return;
    }

    setResetLoading(true);
    try {
      await api.post('/borrower/reset-password', {
        email: resetEmail,
        otp: resetOtp,
        password: newPassword,
        password_confirmation: confirmNewPassword,
      });

      showAlert('Success', 'Password reset successfully. Please login.');
      setShowForgotPassword(false);
      setResetCodeSent(false);
      setResetEmail('');
      setResetOtp('');
      setNewPassword('');
      setConfirmNewPassword('');
    } catch (error: any) {
      showAlert(
        'Error',
        error.response?.data?.message || 'Failed to reset password'
      );
    } finally {
      setResetLoading(false);
    }
  };

  // ================= WELCOME SCREEN =================
  if (step === 'welcome') {
    return (
      <LinearGradient colors={['#094834', '#0c825a']} style={styles.welcomeContainer}>
        <View style={styles.circleTop} />
        <View style={styles.circleBottom} />

        <Image
          source={
            logoUrl
              ? { uri: logoUrl }
              : require('../../assets/icon.png')
          }
          style={styles.welcomeLogo}
          resizeMode="contain"
        />

        <Text style={styles.brand}>Provincial Library</Text>
        <Text style={styles.welcome}>Welcome</Text>

        <TouchableOpacity onPress={() => setStep('login')} style={styles.tapButton}>
          <LinearGradient colors={['#7c3aed', '#2563eb']} style={styles.tapButtonInner}>
            <Text style={styles.tapButtonText}>Click to Log In</Text>
          </LinearGradient>
        </TouchableOpacity>
      </LinearGradient>
    );
  }

  // ================= LOGIN SCREEN =================
  return (
    <KeyboardAvoidingView
      style={{ flex: 1 }}
      behavior={Platform.OS === 'ios' ? 'padding' : 'height'}
    >
      <LinearGradient colors={['#085d42', '#0d805a']} style={styles.container}>
        <View style={styles.circleTop} />
        <View style={styles.circleBottom} />

        <View style={styles.innerContainer}>
          <Image
            source={
              logoUrl
                ? { uri: logoUrl }
                : require('../../assets/icon.png')
            }
            style={styles.loginLogo}
            resizeMode="contain"
          />

          <Text style={styles.brand}>Borrower Login</Text>

          <View style={styles.card}>
            <TextInput
              style={styles.input}
              placeholder="Email address"
              placeholderTextColor="#94a3b8"
              value={email}
              onChangeText={setEmail}
              keyboardType="email-address"
            />

            {/* ✅ UPDATED: Password with show/hide toggle */}
            <View style={styles.passwordContainer}>
              <TextInput
                style={styles.passwordInput}
                placeholder="Password"
                placeholderTextColor="#94a3b8"
                value={password}
                onChangeText={setPassword}
                secureTextEntry={!showPassword}
              />
              <TouchableOpacity
                onPress={() => setShowPassword(!showPassword)}
                style={styles.eyeIcon}
                activeOpacity={0.7}
              >
                <Ionicons
                  name={showPassword ? 'eye-off-outline' : 'eye-outline'}
                  size={20}
                  color="#64748b"
                />
              </TouchableOpacity>
            </View>

            {/* Forgot Password Link */}
            <TouchableOpacity
              onPress={() => setShowForgotPassword(true)}
              style={styles.forgotPasswordContainer}
            >
              <Text style={styles.forgotPasswordText}>Forgot Password?</Text>
            </TouchableOpacity>

            <TouchableOpacity
              style={styles.button}
              onPress={handleLogin}
              disabled={loading}
            >
              <LinearGradient colors={['#7c3aed', '#2563eb']} style={styles.buttonInner}>
                {loading ? (
                  <ActivityIndicator color="#fff" />
                ) : (
                  <Text style={styles.buttonText}>Log In</Text>
                )}
              </LinearGradient>
            </TouchableOpacity>

            {/* REGISTER */}
            <TouchableOpacity onPress={() => setShowTerms(true)}>
              <Text style={styles.register}>
                Don’t have an account?{" "}
                <Text style={{ color: '#4f46e5', fontWeight: 'bold' }}>
                  Register here
                </Text>
              </Text>
            </TouchableOpacity>

            <TouchableOpacity onPress={() => setStep('welcome')}>
              <Text style={styles.back}>← Back</Text>
            </TouchableOpacity>
          </View>
        </View>
      </LinearGradient>

      {/* ================= FORGOT PASSWORD MODAL ================= */}
      <Modal visible={showForgotPassword} transparent animationType="slide">
        <View style={styles.modalOverlay}>
          <View style={styles.modalBox}>
            <Text style={styles.modalTitle}>
              {!resetCodeSent ? 'Reset Password' : 'Enter OTP'}
            </Text>

            {!resetCodeSent ? (
              <>
                <TextInput
                  style={styles.modalInput}
                  placeholder="Email address"
                  placeholderTextColor="#94a3b8"
                  value={resetEmail}
                  onChangeText={setResetEmail}
                  keyboardType="email-address"
                  autoCapitalize="none"
                />
                <TouchableOpacity
                  style={styles.modalButton}
                  onPress={handleSendResetOtp}
                  disabled={resetLoading}
                >
                  {resetLoading ? (
                    <ActivityIndicator color="#fff" />
                  ) : (
                    <Text style={styles.modalButtonText}>Send OTP</Text>
                  )}
                </TouchableOpacity>
              </>
            ) : (
              <>
                <TextInput
                  style={styles.modalInput}
                  placeholder="Enter OTP"
                  placeholderTextColor="#94a3b8"
                  value={resetOtp}
                  onChangeText={setResetOtp}
                  keyboardType="number-pad"
                  maxLength={6}
                />
                <TextInput
                  style={styles.modalInput}
                  placeholder="New Password"
                  placeholderTextColor="#94a3b8"
                  value={newPassword}
                  onChangeText={setNewPassword}
                  secureTextEntry
                />
                <TextInput
                  style={styles.modalInput}
                  placeholder="Confirm New Password"
                  placeholderTextColor="#94a3b8"
                  value={confirmNewPassword}
                  onChangeText={setConfirmNewPassword}
                  secureTextEntry
                />
                <TouchableOpacity
                  style={styles.modalButton}
                  onPress={handleResetPassword}
                  disabled={resetLoading}
                >
                  {resetLoading ? (
                    <ActivityIndicator color="#fff" />
                  ) : (
                    <Text style={styles.modalButtonText}>Reset Password</Text>
                  )}
                </TouchableOpacity>
              </>
            )}

            <TouchableOpacity
              style={styles.modalClose}
              onPress={() => {
                setShowForgotPassword(false);
                setResetCodeSent(false);
                setResetEmail('');
                setResetOtp('');
                setNewPassword('');
                setConfirmNewPassword('');
              }}
            >
              <Text style={styles.modalCloseText}>Cancel</Text>
            </TouchableOpacity>
          </View>
        </View>
      </Modal>

      {/* ================= TERMS MODAL (PREVIEW) ================= */}
      <Modal visible={showTerms} transparent animationType="slide">
        <View style={styles.modalOverlay}>
          <View style={styles.modalBox}>
            <Text style={styles.modalTitle}>Terms and Conditions</Text>

            <View style={styles.termsPreviewWrap}>
              <ScrollView
                style={styles.termsPreviewScroll}
                nestedScrollEnabled
                showsVerticalScrollIndicator={true}
              >
                <Text style={styles.modalText}>
                  By creating an account, you agree to provide accurate information and follow library rules.{"\n\n"}

                  All borrowers must present a valid ID during registration.{"\n\n"}

                  The library reserves the right to verify your details before approving your account.
                </Text>
              </ScrollView>

              <LinearGradient
                colors={['rgba(255,255,255,0)', 'rgba(255,255,255,0.95)', '#fff']}
                style={styles.termsFade}
                pointerEvents="none"
              />
            </View>

            <TouchableOpacity
              style={styles.seeMoreBtn}
              onPress={() => setShowFullTerms(true)}
              activeOpacity={0.75}
            >
              <Ionicons name="document-text-outline" size={16} color="#4f46e5" />
              <Text style={styles.seeMoreText}>See More</Text>
              <Ionicons name="chevron-down" size={14} color="#4f46e5" />
            </TouchableOpacity>

            <TouchableOpacity
              style={styles.agreeButton}
              onPress={() => {
                setShowTerms(false);
                navigation.navigate('Register');
              }}
            >
              <Text style={styles.agreeText}>I Agree</Text>
            </TouchableOpacity>

            <TouchableOpacity
              style={styles.modalClose}
              onPress={() => setShowTerms(false)}
            >
              <Text style={styles.modalCloseText}>Cancel</Text>
            </TouchableOpacity>
          </View>
        </View>
      </Modal>

      {/* ================= FULL TERMS MODAL (FULL-SCREEN) ================= */}
      <Modal visible={showFullTerms} animationType="slide" onRequestClose={() => setShowFullTerms(false)}>
        <View style={styles.fullTermsContainer}>
          <LinearGradient colors={['#0f4c2a', '#1a7a42']} style={styles.fullTermsHeader}>
            <TouchableOpacity onPress={() => setShowFullTerms(false)} style={styles.fullTermsBack}>
              <Ionicons name="arrow-back" size={22} color="#fff" />
            </TouchableOpacity>
            <Text style={styles.fullTermsTitle}>Terms and Conditions</Text>
            <View style={{ width: 40 }} />
          </LinearGradient>

          <ScrollView
            contentContainerStyle={styles.fullTermsBody}
            showsVerticalScrollIndicator={true}
          >
            <Text style={styles.fullTermsSectionTitle}>📋 Account Registration</Text>
            <Text style={styles.fullTermsText}>
              By creating an account, you agree to provide accurate information and follow library rules.
            </Text>

            <Text style={styles.fullTermsSectionTitle}>🪪 Valid ID Requirement</Text>
            <Text style={styles.fullTermsText}>
              All borrowers must present a valid ID during registration.
            </Text>

            <Text style={styles.fullTermsSectionTitle}>✅ Verification</Text>
            <Text style={styles.fullTermsText}>
              The library reserves the right to verify your details before approving your account.
            </Text>

            <Text style={styles.fullTermsSectionTitle}>📚 Borrowing Period</Text>
            <Text style={styles.fullTermsText}>
              Borrowed-out books must be returned within 3 days. After the 3-day return period, borrowers are given an additional 2-day final warning period. This means the total allowed return period is 5 days.
            </Text>

            <Text style={styles.fullTermsSectionTitle}>💰 Overdue Fines</Text>
            <Text style={styles.fullTermsText}>
              Starting on the 6th day after the allowed return period, a fine of ₱5 per day will be charged for the overdue book.
            </Text>

            <Text style={styles.fullTermsSectionTitle}>⚠️ Lost Books</Text>
            <Text style={styles.fullTermsText}>
              If the book remains unreturned for 2 weeks from the start of the fine period, the book will be considered Lost.
            </Text>

            <Text style={styles.fullTermsSectionTitle}>🚫 Account Restrictions</Text>
            <Text style={styles.fullTermsText}>
              Borrowers with unpaid fines or a Lost book will still be able to access their account, but they will not be allowed to submit Borrow-In or Borrow-Out requests until all outstanding balances have been fully paid.
            </Text>

            <Text style={styles.fullTermsSectionTitle}>🔓 Restoration of Access</Text>
            <Text style={styles.fullTermsText}>
              Once all outstanding balances have been fully paid, Borrow-In and Borrow-Out access will be restored.
            </Text>

            <View style={{ height: 40 }} />
          </ScrollView>

          <View style={styles.fullTermsFooter}>
            <TouchableOpacity
              style={styles.agreeButtonFull}
              onPress={() => {
                setShowFullTerms(false);
                setShowTerms(false);
                navigation.navigate('Register');
              }}
            >
              <Ionicons name="checkmark-circle" size={20} color="#fff" />
              <Text style={styles.agreeText}>I Agree & Continue</Text>
            </TouchableOpacity>
          </View>
        </View>
      </Modal>

      <AlertModal config={alertConfig} onClose={hideAlert} />
    </KeyboardAvoidingView>
  );
}

/* ================= STYLES ================= */
const styles = StyleSheet.create({
  container: { flex: 1 },
  welcomeContainer: { flex: 1, justifyContent: 'center', alignItems: 'center' },
  innerContainer: { flex: 1, justifyContent: 'center', paddingHorizontal: 24, alignItems: 'center' },
  welcomeLogo: { width: 150, height: 150, borderRadius: 80, backgroundColor: '#fff', padding: 18, marginBottom: 20 },
  loginLogo: { width: 90, height: 90, borderRadius: 50, backgroundColor: '#fff', marginBottom: 15 },
  brand: { fontSize: 26, fontWeight: 'bold', color: '#fff', marginBottom: 10 },
  welcome: { fontSize: 20, color: '#e0e7ff', marginBottom: 20 },
  card: { width: '100%', backgroundColor: '#fff', borderRadius: 24, padding: 24 },
  input: { borderWidth: 1, borderColor: '#e2e8f0', borderRadius: 14, padding: 14, marginBottom: 15 },

  // ✅ NEW: Password input with eye toggle
  passwordContainer: {
    flexDirection: 'row',
    alignItems: 'center',
    borderWidth: 1,
    borderColor: '#e2e8f0',
    borderRadius: 14,
    marginBottom: 15,
    backgroundColor: '#fff',
  },
  passwordInput: {
    flex: 1,
    padding: 14,
    fontSize: 15,
    color: '#0f172a',
  },
  eyeIcon: {
    paddingHorizontal: 14,
    paddingVertical: 10,
  },

  button: { borderRadius: 40, overflow: 'hidden' },
  buttonInner: { padding: 14, alignItems: 'center' },
  buttonText: { color: '#fff', fontWeight: 'bold' },
  register: { marginTop: 15, textAlign: 'center', color: '#64748b' },
  back: { marginTop: 10, textAlign: 'center', color: '#64748b' },
  tapButton: { borderRadius: 40, overflow: 'hidden' },
  tapButtonInner: { paddingVertical: 14, paddingHorizontal: 40 },
  tapButtonText: { color: '#fff', fontWeight: 'bold' },
  circleTop: { position: 'absolute', width: 250, height: 250, backgroundColor: '#0e9434', borderRadius: 200, top: -80, right: -80, opacity: 0.3 },
  circleBottom: { position: 'absolute', width: 300, height: 300, backgroundColor: '#0d9533', borderRadius: 200, bottom: -100, left: -100, opacity: 0.3 },

  modalOverlay: { flex: 1, backgroundColor: 'rgba(0,0,0,0.5)', justifyContent: 'center', padding: 20 },
  modalBox: { backgroundColor: '#fff', borderRadius: 12, padding: 20, width: '100%' },
  modalTitle: { fontSize: 18, fontWeight: 'bold', marginBottom: 16, textAlign: 'center' },
  modalInput: { borderWidth: 1, borderColor: '#e2e8f0', borderRadius: 12, padding: 12, marginBottom: 12, fontSize: 16 },
  modalButton: { backgroundColor: '#1e3a8a', padding: 14, borderRadius: 12, alignItems: 'center', marginTop: 8 },
  modalButtonText: { color: '#fff', fontWeight: 'bold', fontSize: 16 },
  modalClose: { marginTop: 12, alignItems: 'center' },
  modalCloseText: { color: '#64748b', fontSize: 14 },
  forgotPasswordContainer: { alignItems: 'flex-end', marginBottom: 15 },
  forgotPasswordText: { color: '#4f46e5', fontSize: 13, fontWeight: '500' },
  modalText: { color: '#334155', lineHeight: 20 },
  agreeButton: { marginTop: 16, backgroundColor: '#16a34a', padding: 12, borderRadius: 8 },
  agreeText: { color: '#fff', textAlign: 'center', fontWeight: 'bold' },

  termsPreviewWrap: {
    position: 'relative',
    maxHeight: 220,
    overflow: 'hidden',
  },
  termsPreviewScroll: {
    maxHeight: 220,
  },
  termsFade: {
    position: 'absolute',
    left: 0,
    right: 0,
    bottom: 0,
    height: 50,
  },
  seeMoreBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    marginTop: 10,
    paddingVertical: 10,
    borderRadius: 10,
    backgroundColor: '#eef2ff',
    borderWidth: 1,
    borderColor: '#c7d2fe',
  },
  seeMoreText: {
    color: '#4f46e5',
    fontSize: 14,
    fontWeight: '700',
  },

  fullTermsContainer: {
    flex: 1,
    backgroundColor: '#fff',
  },
  fullTermsHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 16,
    paddingTop: Platform.OS === 'ios' ? 52 : 16,
    paddingBottom: 16,
  },
  fullTermsBack: {
    width: 40,
    height: 40,
    borderRadius: 20,
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: 'rgba(255,255,255,0.2)',
  },
  fullTermsTitle: {
    fontSize: 18,
    fontWeight: 'bold',
    color: '#fff',
  },
  fullTermsBody: {
    padding: 22,
    paddingBottom: 30,
  },
  fullTermsSectionTitle: {
    fontSize: 14,
    fontWeight: '800',
    color: '#0f4c2a',
    marginTop: 20,
    marginBottom: 6,
  },
  fullTermsText: {
    fontSize: 14,
    color: '#334155',
    lineHeight: 22,
  },
  fullTermsFooter: {
    padding: 16,
    paddingBottom: Platform.OS === 'ios' ? 32 : 16,
    borderTopWidth: 1,
    borderTopColor: '#e2e8f0',
    backgroundColor: '#fff',
  },
  agreeButtonFull: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    backgroundColor: '#16a34a',
    padding: 14,
    borderRadius: 12,
  },
});