import React, { useState } from 'react';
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
import AsyncStorage from '@react-native-async-storage/async-storage';
import { AlertModal, useAlert } from '../components/AlertModal';

type LoginScreenProps = {
  navigation: NativeStackNavigationProp<RootStackParamList, 'Login'>;
};

const BASE_URL = 'http://192.168.1.81:8000';

export default function LoginScreen({ navigation }: LoginScreenProps) {
  const [step, setStep] = useState<'welcome' | 'login'>('welcome');
  const [email, setEmail] = useState<string>('');
  const [password, setPassword] = useState<string>('');
  const [loading, setLoading] = useState<boolean>(false);
  const [showTerms, setShowTerms] = useState(false);
  const { alertConfig, showAlert, hideAlert } = useAlert();

  // Forgot Password States
  const [showForgotPassword, setShowForgotPassword] = useState(false);
  const [resetEmail, setResetEmail] = useState<string>('');
  const [resetLoading, setResetLoading] = useState<boolean>(false);
  const [resetCodeSent, setResetCodeSent] = useState(false);
  const [resetOtp, setResetOtp] = useState<string>('');
  const [newPassword, setNewPassword] = useState<string>('');
  const [confirmNewPassword, setConfirmNewPassword] = useState<string>('');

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
          source={{ uri: `${BASE_URL}/storage/images/lib.png` }}
          style={styles.welcomeLogo}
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
            source={{ uri: `${BASE_URL}/storage/images/lib.png` }}
            style={styles.loginLogo}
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

            <TextInput
              style={styles.input}
              placeholder="Password"
              placeholderTextColor="#94a3b8"
              value={password}
              onChangeText={setPassword}
              secureTextEntry
            />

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
              // Step 1: Enter Email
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
              // Step 2: Enter OTP and New Password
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

      {/* ================= TERMS MODAL (updated) ================= */}
      <Modal visible={showTerms} transparent animationType="slide">
        <View style={styles.modalOverlay}>
          <View style={styles.modalBox}>
            <Text style={styles.modalTitle}>Terms and Conditions</Text>

            <ScrollView>
              <Text style={styles.modalText}>
                By creating an account, you agree to provide accurate information and follow library rules.{"\n\n"}
                All borrowers must present a valid ID during registration.{"\n\n"}
                The library reserves the right to verify your details before approving your account.
              </Text>
            </ScrollView>

            <TouchableOpacity
              style={styles.agreeButton}
              onPress={() => {
                setShowTerms(false);
                navigation.navigate('Register');
              }}
            >
              <Text style={styles.agreeText}>I Agree</Text>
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
  agreeButton: { marginTop: 20, backgroundColor: '#16a34a', padding: 12, borderRadius: 8 },
  agreeText: { color: '#fff', textAlign: 'center', fontWeight: 'bold' },
});