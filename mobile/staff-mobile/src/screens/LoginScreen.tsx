import React, { useState } from 'react';
import {
  View,
  Text,
  TextInput,
  TouchableOpacity,
  Alert,
  StyleSheet,
  KeyboardAvoidingView,
  Platform,
  ActivityIndicator,
  Image,
  Modal,
} from 'react-native';
import { LinearGradient } from 'expo-linear-gradient';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { RootStackParamList } from '../navigation/AppNavigator';
import api from '../api/client';
import * as SecureStore from 'expo-secure-store';

type LoginScreenProps = {
  navigation: NativeStackNavigationProp<RootStackParamList, 'Login'>;
};

const BASE_URL = 'http://10.234.136.48:8000';

export default function LoginScreen({ navigation }: LoginScreenProps) {
  // Main steps
  const [step, setStep] = useState<'welcome' | 'codeEntry' | 'login' | 'createPassword'>('welcome');
  const [code, setCode] = useState('');
  const [password, setPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [loading, setLoading] = useState(false);

  // Forgot password state
  const [forgotVisible, setForgotVisible] = useState(false);
  const [resetStep, setResetStep] = useState<'request' | 'verify'>('request');
  const [resetReference, setResetReference] = useState('');
  const [resetOtp, setResetOtp] = useState('');
  const [resetPassword, setResetPassword] = useState('');
  const [resetConfirm, setResetConfirm] = useState('');

  // ========== Normal Login Flow ==========
  const handleCodeSubmit = async () => {
    if (!code.trim()) {
      Alert.alert('Error', 'Please enter your reference code');
      return;
    }
    setLoading(true);
    try {
      const response = await api.post('/staff/check-code', { reference_code: code });
      const { needsPasswordSetup } = response.data;
      if (needsPasswordSetup) setStep('createPassword');
      else setStep('login');
    } catch (error: any) {
      Alert.alert('Error', error.response?.data?.message || 'Invalid code');
    } finally {
      setLoading(false);
    }
  };

  const handleCreatePassword = async () => {
    const cleanPassword = password.replace(/[\u200B-\u200D\uFEFF\u200E\u200F]/g, '').trim();
    const cleanConfirm = confirmPassword.replace(/[\u200B-\u200D\uFEFF\u200E\u200F]/g, '').trim();

    if (!cleanPassword || !cleanConfirm) {
      Alert.alert('Error', 'Please fill both password fields');
      return;
    }
    if (cleanPassword !== cleanConfirm) {
      Alert.alert('Error', 'Passwords do not match');
      return;
    }
    if (cleanPassword.length < 6) {
      Alert.alert('Error', 'Password must be at least 6 characters');
      return;
    }
    setLoading(true);
    try {
      const response = await api.post('/staff/setup-password', {
        reference_code: code,
        password: cleanPassword,
        password_confirmation: cleanConfirm,
      });
      const { token, staff } = response.data;
      await SecureStore.setItemAsync('staff_token', token);
      await SecureStore.setItemAsync('staff_data', JSON.stringify(staff));
      navigation.replace('MainTabs');
    } catch (error: any) {
      Alert.alert('Error', error.response?.data?.message || 'Failed to set password');
    } finally {
      setLoading(false);
    }
  };

  const handleLogin = async () => {
    const trimmedPassword = password.trim();
    if (!trimmedPassword) {
      Alert.alert('Error', 'Please enter your password');
      return;
    }
    setLoading(true);
    try {
      const response = await api.post('/staff/login', {
        reference_code: code,
        password: trimmedPassword,
      });
      const { token, staff } = response.data;
      await SecureStore.setItemAsync('staff_token', token);
      await SecureStore.setItemAsync('staff_data', JSON.stringify(staff));
      navigation.replace('MainTabs');
    } catch (error: any) {
      Alert.alert('Login Failed', error.response?.data?.message || 'Invalid code or password');
    } finally {
      setLoading(false);
    }
  };

  // ========== Forgot Password Flow ==========
  const handleForgotRequest = async () => {
    if (!resetReference.trim()) {
      Alert.alert('Error', 'Please enter your reference code');
      return;
    }
    setLoading(true);
    try {
      await api.post('/staff/forgot-password', { reference_code: resetReference });
      setResetStep('verify');
      Alert.alert('Success', 'A reset OTP has been sent to your registered email.');
    } catch (error: any) {
      Alert.alert('Error', error.response?.data?.message || 'Failed to send reset OTP');
    } finally {
      setLoading(false);
    }
  };

  const handleResetPassword = async () => {
    const newPassword = resetPassword.trim();
    const newConfirm = resetConfirm.trim();
    if (!newPassword || !newConfirm) {
      Alert.alert('Error', 'Please fill both password fields');
      return;
    }
    if (newPassword !== newConfirm) {
      Alert.alert('Error', 'Passwords do not match');
      return;
    }
    if (newPassword.length < 6) {
      Alert.alert('Error', 'Password must be at least 6 characters');
      return;
    }
    if (!resetOtp.trim()) {
      Alert.alert('Error', 'Please enter the OTP');
      return;
    }
    setLoading(true);
    try {
      await api.post('/staff/reset-password', {
        reference_code: resetReference,
        otp: resetOtp,
        password: newPassword,
        password_confirmation: newConfirm,
      });
      Alert.alert('Success', 'Password reset successfully. Please login.');
      setForgotVisible(false);
      setResetStep('request');
      setResetReference('');
      setResetOtp('');
      setResetPassword('');
      setResetConfirm('');
    } catch (error: any) {
      Alert.alert('Error', error.response?.data?.message || 'Failed to reset password');
    } finally {
      setLoading(false);
    }
  };

  // ========== Render current screen (no modal inside) ==========
  const renderCurrentScreen = () => {
    switch (step) {
      case 'welcome':
        return (
          <LinearGradient colors={['#085d42', '#0d805a']} style={styles.welcomeContainer}>
            <View style={styles.circleTop} />
            <View style={styles.circleBottom} />
            <Image source={{ uri: `${BASE_URL}/storage/images/lib.png` }} style={styles.welcomeLogo} resizeMode="contain" />
            <Text style={styles.brand}>Provincial Library</Text>
            <Text style={styles.welcome}>Welcome, Staff</Text>
            <Text style={styles.subtitle}>Your gateway to a world of knowledge</Text>
            <TouchableOpacity style={styles.tapButton} onPress={() => setStep('codeEntry')}>
              <LinearGradient colors={['#7c3aed', '#2563eb']} style={styles.tapButtonInner}>
                <Text style={styles.tapButtonText}>Tap to Login</Text>
              </LinearGradient>
            </TouchableOpacity>
          </LinearGradient>
        );

      case 'codeEntry':
        return (
          <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : 'height'} style={styles.flex}>
            <LinearGradient colors={['#085d42', '#0d805a']} style={styles.gradientBackground}>
              <View style={styles.innerContainer}>
                <Image source={{ uri: `${BASE_URL}/storage/images/lib.png` }} style={styles.loginLogo} resizeMode="contain" />
                <Text style={styles.brand}>Provincial Library</Text>
                <Text style={styles.welcome}>Staff Login</Text>
                <View style={styles.card}>
                  <Text style={styles.cardSubtitle}>Enter your reference code</Text>
                  <TextInput
                    style={styles.input}
                    placeholder="e.g., STAFF-ABC123"
                    placeholderTextColor="#94a3b8"
                    value={code}
                    onChangeText={setCode}
                    autoCapitalize="characters"
                    autoCorrect={false}
                  />
                  <TouchableOpacity style={styles.loginButton} onPress={handleCodeSubmit} disabled={loading}>
                    <LinearGradient colors={['#085d42', '#0d805a']} style={styles.loginButtonInner}>
                      {loading ? <ActivityIndicator color="#fff" /> : <Text style={styles.loginButtonText}>Next</Text>}
                    </LinearGradient>
                  </TouchableOpacity>
                  <TouchableOpacity onPress={() => setStep('welcome')}>
                    <Text style={styles.backButtonText}>← Back</Text>
                  </TouchableOpacity>
                </View>
              </View>
            </LinearGradient>
          </KeyboardAvoidingView>
        );

      case 'createPassword':
        const cleanPwd = password.replace(/[\u200B-\u200D\uFEFF\u200E\u200F]/g, '').trim();
        const cleanConfirm = confirmPassword.replace(/[\u200B-\u200D\uFEFF\u200E\u200F]/g, '').trim();
        const match = cleanPwd && cleanConfirm && cleanPwd === cleanConfirm;
        return (
          <KeyboardAvoidingView behavior="padding" style={styles.flex}>
            <LinearGradient colors={['#085d42', '#0d805a']} style={styles.gradientBackground}>
              <View style={styles.innerContainer}>
                <Text style={styles.brand}>Set Your Password</Text>
                <View style={styles.card}>
                  <TextInput
                    style={styles.input}
                    placeholder="New Password"
                    placeholderTextColor="#94a3b8"
                    secureTextEntry
                    autoCapitalize="none"
                    value={password}
                    onChangeText={setPassword}
                  />
                  <TextInput
                    style={styles.input}
                    placeholder="Confirm Password"
                    placeholderTextColor="#94a3b8"
                    secureTextEntry
                    autoCapitalize="none"
                    value={confirmPassword}
                    onChangeText={setConfirmPassword}
                  />
                  {password !== '' && confirmPassword !== '' && (
                    <Text style={[styles.matchText, match ? styles.matchSuccess : styles.matchError]}>
                      {match ? '✓ Passwords match' : '✗ Passwords do not match'}
                    </Text>
                  )}
                  <TouchableOpacity style={styles.loginButton} onPress={handleCreatePassword} disabled={loading}>
                    <LinearGradient colors={['#085d42', '#0d805a']} style={styles.loginButtonInner}>
                      {loading ? <ActivityIndicator color="#fff" /> : <Text style={styles.loginButtonText}>Create & Login</Text>}
                    </LinearGradient>
                  </TouchableOpacity>
                  <TouchableOpacity onPress={() => setStep('welcome')}>
                    <Text style={styles.backButtonText}>Cancel</Text>
                  </TouchableOpacity>
                </View>
              </View>
            </LinearGradient>
          </KeyboardAvoidingView>
        );

      default: // login step
        return (
          <KeyboardAvoidingView behavior="padding" style={styles.flex}>
            <LinearGradient colors={['#085d42', '#0d805a']} style={styles.gradientBackground}>
              <View style={styles.innerContainer}>
                <Image source={{ uri: `${BASE_URL}/storage/images/lib.png` }} style={styles.loginLogo} resizeMode="contain" />
                <Text style={styles.brand}>Provincial Library</Text>
                <Text style={styles.welcome}>Staff Login</Text>
                <View style={styles.card}>
                  <Text style={styles.cardSubtitle}>Enter your password</Text>
                  <TextInput
                    style={styles.input}
                    placeholder="Password"
                    placeholderTextColor="#94a3b8"
                    secureTextEntry
                    autoCapitalize="none"
                    value={password}
                    onChangeText={setPassword}
                  />
                  <TouchableOpacity style={styles.loginButton} onPress={handleLogin} disabled={loading}>
                    <LinearGradient colors={['#085d42', '#0d805a']} style={styles.loginButtonInner}>
                      {loading ? <ActivityIndicator color="#fff" /> : <Text style={styles.loginButtonText}>Login</Text>}
                    </LinearGradient>
                  </TouchableOpacity>
                  <TouchableOpacity onPress={() => setForgotVisible(true)}>
                    <Text style={styles.forgotText}>Forgot Password?</Text>
                  </TouchableOpacity>
                  <TouchableOpacity onPress={() => setStep('welcome')}>
                    <Text style={styles.backButtonText}>← Back</Text>
                  </TouchableOpacity>
                </View>
              </View>
            </LinearGradient>
          </KeyboardAvoidingView>
        );
    }
  };

  // ========== Main return: screen + modal (modal outside conditional) ==========
  return (
    <>
      {renderCurrentScreen()}

      {/* Modal placed directly – no inline component wrapper */}
      <Modal
        visible={forgotVisible}
        animationType="slide"
        transparent={true}
        onRequestClose={() => {
          setForgotVisible(false);
          setResetStep('request');
          setResetReference('');
          setResetOtp('');
          setResetPassword('');
          setResetConfirm('');
        }}
      >
        <View style={styles.modalOverlay}>
          <View style={styles.modalCard}>
            <Text style={styles.modalTitle}>Reset Password</Text>

            {resetStep === 'request' ? (
              <>
                <TextInput
                  style={styles.input}
                  placeholder="Reference Code"
                  placeholderTextColor="#94a3b8"
                  value={resetReference}
                  onChangeText={setResetReference}
                  autoCapitalize="characters"
                  autoCorrect={false}
                />

                <TouchableOpacity
                  style={styles.loginButton}
                  onPress={handleForgotRequest}
                  disabled={loading}
                >
                  <LinearGradient
                    colors={['#085d42', '#0d805a']}
                    style={styles.loginButtonInner}
                  >
                    {loading ? (
                      <ActivityIndicator color="#fff" />
                    ) : (
                      <Text style={styles.loginButtonText}>Send OTP</Text>
                    )}
                  </LinearGradient>
                </TouchableOpacity>
              </>
            ) : (
              <>
                <TextInput
                  style={styles.input}
                  placeholder="OTP Code"
                  placeholderTextColor="#94a3b8"
                  value={resetOtp}
                  onChangeText={setResetOtp}
                  keyboardType="number-pad"
                  autoCapitalize="none"
                />

                <TextInput
                  style={styles.input}
                  placeholder="New Password"
                  placeholderTextColor="#94a3b8"
                  secureTextEntry
                  autoCapitalize="none"
                  value={resetPassword}
                  onChangeText={setResetPassword}
                />

                <TextInput
                  style={styles.input}
                  placeholder="Confirm New Password"
                  placeholderTextColor="#94a3b8"
                  secureTextEntry
                  autoCapitalize="none"
                  value={resetConfirm}
                  onChangeText={setResetConfirm}
                />

                <TouchableOpacity
                  style={styles.loginButton}
                  onPress={handleResetPassword}
                  disabled={loading}
                >
                  <LinearGradient
                    colors={['#085d42', '#0d805a']}
                    style={styles.loginButtonInner}
                  >
                    {loading ? (
                      <ActivityIndicator color="#fff" />
                    ) : (
                      <Text style={styles.loginButtonText}>Reset Password</Text>
                    )}
                  </LinearGradient>
                </TouchableOpacity>
              </>
            )}

            <TouchableOpacity
              onPress={() => {
                setForgotVisible(false);
                setResetStep('request');
                setResetReference('');
                setResetOtp('');
                setResetPassword('');
                setResetConfirm('');
              }}
            >
              <Text style={styles.cancelText}>Cancel</Text>
            </TouchableOpacity>
          </View>
        </View>
      </Modal>
    </>
  );
}

const styles = StyleSheet.create({
  flex: { flex: 1 },
  gradientBackground: { flex: 1 },
  welcomeContainer: { flex: 1, justifyContent: 'center', alignItems: 'center', paddingHorizontal: 32 },
  welcomeLogo: { width: 150, height: 150, marginBottom: 20, borderRadius: 75, backgroundColor: '#fff' },
  loginLogo: { width: 90, height: 90, marginBottom: 16, borderRadius: 50, backgroundColor: '#fff' },
  circleTop: { position: 'absolute', width: 250, height: 250, backgroundColor: '#0e9434', borderRadius: 200, top: -80, right: -80, opacity: 0.3 },
  circleBottom: { position: 'absolute', width: 300, height: 300, backgroundColor: '#0d9533', borderRadius: 200, bottom: -100, left: -100, opacity: 0.3 },
  brand: { fontSize: 26, fontWeight: 'bold', color: '#fff', marginBottom: 6, textAlign: 'center' },
  welcome: { fontSize: 18, color: '#e0e7ff', marginBottom: 8, textAlign: 'center' },
  subtitle: { fontSize: 14, color: '#c7d2fe', marginBottom: 40, textAlign: 'center' },
  innerContainer: { flex: 1, justifyContent: 'center', alignItems: 'center', paddingHorizontal: 24 },
  card: { width: '100%', backgroundColor: 'rgba(255,255,255,0.95)', borderRadius: 28, padding: 28, marginTop: 16, elevation: 10 },
  cardSubtitle: { fontSize: 15, color: '#64748b', textAlign: 'center', marginBottom: 24 },
  input: { borderWidth: 1, borderColor: '#e2e8f0', borderRadius: 16, padding: 16, fontSize: 16, backgroundColor: '#f8fafc', marginBottom: 20 },
  loginButton: { borderRadius: 40, overflow: 'hidden' },
  loginButtonInner: { paddingVertical: 16, alignItems: 'center' },
  loginButtonText: { color: '#fff', fontSize: 16, fontWeight: '600' },
  tapButton: { borderRadius: 40, overflow: 'hidden' },
  tapButtonInner: { paddingVertical: 14, paddingHorizontal: 40, alignItems: 'center' },
  tapButtonText: { color: '#fff', fontSize: 16, fontWeight: '600' },
  backButtonText: { color: '#64748b', fontSize: 14, marginTop: 20, textAlign: 'center' },
  forgotText: { color: '#1e3a8a', fontSize: 14, marginTop: 12, textAlign: 'center', fontWeight: '500' },
  matchText: { textAlign: 'center', marginBottom: 12, fontSize: 12 },
  matchSuccess: { color: '#10b981' },
  matchError: { color: '#ef4444' },
  modalOverlay: { flex: 1, backgroundColor: 'rgba(0,0,0,0.5)', justifyContent: 'center', alignItems: 'center' },
  modalCard: { width: '85%', backgroundColor: '#fff', borderRadius: 24, padding: 24, elevation: 10 },
  modalTitle: { fontSize: 20, fontWeight: 'bold', textAlign: 'center', marginBottom: 20, color: '#1e3a8a' },
  cancelText: { color: '#64748b', fontSize: 14, textAlign: 'center', marginTop: 16 },
});