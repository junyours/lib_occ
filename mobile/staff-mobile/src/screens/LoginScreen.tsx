import React, { useState, useEffect } from 'react';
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
import { Ionicons } from '@expo/vector-icons';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { RootStackParamList } from '../navigation/AppNavigator';
import api from '../api/client';
import * as SecureStore from 'expo-secure-store';
import Logo from '../../assets/icon.png'

type LoginScreenProps = {
  navigation: NativeStackNavigationProp<RootStackParamList, 'Login'>;
};

export default function LoginScreen({ navigation }: LoginScreenProps) {
  // Main steps
  const [step, setStep] = useState<'welcome' | 'codeEntry' | 'emailLogin' | 'createPassword'>('welcome');
  const [code, setCode] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [loading, setLoading] = useState(false);
  const [logoUrl, setLogoUrl] = useState<string | null>(null);
  const [showPassword, setShowPassword] = useState(false);
  const [showConfirmPassword, setShowConfirmPassword] = useState(false);
  const [showLoginPassword, setShowLoginPassword] = useState(false);

  // Forgot password state
  const [forgotVisible, setForgotVisible] = useState(false);
  const [resetStep, setResetStep] = useState<'request' | 'verify'>('request');
  const [resetReference, setResetReference] = useState('');
  const [resetOtp, setResetOtp] = useState('');
  const [resetPassword, setResetPassword] = useState('');
  const [resetConfirm, setResetConfirm] = useState('');


  // ================= FETCH APP SETTINGS =================
  const fetchAppSettings = async () => {
    try {
      const res = await api.get('/app-settings');
      setLogoUrl(res.data.logo_url || null);
    } catch (error) {
      console.log('Failed to fetch app logo:', error);
      setLogoUrl(null);
    }
  };

  useEffect(() => {
    fetchAppSettings();
  }, []);
  // ========== First-Time Setup Flow (uses reference code) ==========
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
      else {
        Alert.alert('Info', 'Password already set. Please login with your email and password.');
        setStep('emailLogin');
      }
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

  // ========== Email Login Flow (NEW) ==========
  const handleLogin = async () => {
    const trimmedEmail = email.trim().toLowerCase();
    const trimmedPassword = password.trim();

    if (!trimmedEmail) {
      Alert.alert('Error', 'Please enter your email address');
      return;
    }
    if (!/\S+@\S+\.\S+/.test(trimmedEmail)) {
      Alert.alert('Error', 'Please enter a valid email address');
      return;
    }
    if (!trimmedPassword) {
      Alert.alert('Error', 'Please enter your password');
      return;
    }

    setLoading(true);
    try {
      const response = await api.post('/staff/login', {
        email: trimmedEmail,
        password: trimmedPassword,
      });
      const { token, staff } = response.data;
      await SecureStore.setItemAsync('staff_token', token);
      await SecureStore.setItemAsync('staff_data', JSON.stringify(staff));
      navigation.replace('MainTabs');
    } catch (error: any) {
      Alert.alert('Login Failed', error.response?.data?.message || 'Invalid email or password');
    } finally {
      setLoading(false);
    }
  };

  // ========== Forgot Password Flow (still uses reference code) ==========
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

  // ========== Render current screen ==========
  const renderCurrentScreen = () => {
    switch (step) {
      case 'welcome':
        return (
          <LinearGradient colors={['#085d42', '#0d805a']} style={styles.welcomeContainer}>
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
            <Text style={styles.welcome}>Welcome, Staff</Text>
            <Text style={styles.subtitle}>Your gateway to a world of knowledge</Text>

            {/* Single primary action: Login */}
            <TouchableOpacity style={styles.tapButton} onPress={() => setStep('emailLogin')}>
              <LinearGradient colors={['#7c3aed', '#2563eb']} style={styles.tapButtonInner}>
                <Text style={styles.tapButtonText}>Login</Text>
              </LinearGradient>
            </TouchableOpacity>

            {/* Secondary option for first-time users to set up their password */}
            <TouchableOpacity
              style={styles.createAccountLink}
              onPress={() => setStep('codeEntry')}
              hitSlop={{ top: 8, bottom: 8, left: 8, right: 8 }}
            >
              <Text style={styles.createAccountText}>
                First time here? <Text style={styles.createAccountTextBold}>Create your account</Text>
              </Text>
            </TouchableOpacity>
          </LinearGradient>
        );

      case 'codeEntry':
        return (
          <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : 'height'} style={styles.flex}>
            <LinearGradient colors={['#085d42', '#0d805a']} style={styles.gradientBackground}>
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
                <Text style={styles.brand}>Provincial Library</Text>
                <Text style={styles.welcome}>First-Time Setup</Text>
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

      case 'createPassword': {
        const cleanPwd = password.replace(/[\u200B-\u200D\uFEFF\u200E\u200F]/g, '').trim();
        const cleanConfirm = confirmPassword.replace(/[\u200B-\u200D\uFEFF\u200E\u200F]/g, '').trim();
        const match = cleanPwd && cleanConfirm && cleanPwd === cleanConfirm;
        return (
          <KeyboardAvoidingView behavior="padding" style={styles.flex}>
            <LinearGradient colors={['#085d42', '#0d805a']} style={styles.gradientBackground}>
              <View style={styles.innerContainer}>
                <Text style={styles.brand}>Set Your Password</Text>
                <View style={styles.card}>
                  <View style={styles.inputWrapper}>
                    <TextInput
                      style={styles.inputWithIcon}
                      placeholder="New Password"
                      placeholderTextColor="#94a3b8"
                      secureTextEntry={!showPassword}
                      autoCapitalize="none"
                      value={password}
                      onChangeText={setPassword}
                    />
                    <TouchableOpacity
                      style={styles.eyeButton}
                      onPress={() => setShowPassword((prev) => !prev)}
                      hitSlop={{ top: 8, bottom: 8, left: 8, right: 8 }}
                    >
                      <Ionicons name={showPassword ? 'eye-off' : 'eye'} size={20} color="#64748b" />
                    </TouchableOpacity>
                  </View>
                  <View style={styles.inputWrapper}>
                    <TextInput
                      style={styles.inputWithIcon}
                      placeholder="Confirm Password"
                      placeholderTextColor="#94a3b8"
                      secureTextEntry={!showConfirmPassword}
                      autoCapitalize="none"
                      value={confirmPassword}
                      onChangeText={setConfirmPassword}
                    />
                    <TouchableOpacity
                      style={styles.eyeButton}
                      onPress={() => setShowConfirmPassword((prev) => !prev)}
                      hitSlop={{ top: 8, bottom: 8, left: 8, right: 8 }}
                    >
                      <Ionicons name={showConfirmPassword ? 'eye-off' : 'eye'} size={20} color="#64748b" />
                    </TouchableOpacity>
                  </View>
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
      }

      case 'emailLogin':
        return (
          <KeyboardAvoidingView behavior="padding" style={styles.flex}>
            <LinearGradient colors={['#085d42', '#0d805a']} style={styles.gradientBackground}>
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
                <Text style={styles.brand}>Provincial Library</Text>
                <Text style={styles.welcome}>Staff Login</Text>
                <View style={styles.card}>
                  <Text style={styles.cardSubtitle}>Login with your email</Text>
                  <TextInput
                    style={styles.input}
                    placeholder="Email address"
                    placeholderTextColor="#94a3b8"
                    value={email}
                    onChangeText={setEmail}
                    keyboardType="email-address"
                    autoCapitalize="none"
                    autoCorrect={false}
                  />
                  <View style={styles.inputWrapper}>
                    <TextInput
                      style={styles.inputWithIcon}
                      placeholder="Password"
                      placeholderTextColor="#94a3b8"
                      secureTextEntry={!showLoginPassword}
                      autoCapitalize="none"
                      value={password}
                      onChangeText={setPassword}
                    />
                    <TouchableOpacity
                      style={styles.eyeButton}
                      onPress={() => setShowLoginPassword((prev) => !prev)}
                      hitSlop={{ top: 8, bottom: 8, left: 8, right: 8 }}
                    >
                      <Ionicons name={showLoginPassword ? 'eye-off' : 'eye'} size={20} color="#64748b" />
                    </TouchableOpacity>
                  </View>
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

      default:
        return null;
    }
  };

  // ========== Main return ==========
  return (
    <>
      {renderCurrentScreen()}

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
  input: { borderWidth: 1, borderColor: '#e2e8f0', borderRadius: 16, padding: 16, fontSize: 16, backgroundColor: '#f8fafc', color: '#0f172a', marginBottom: 20 },
  inputWrapper: { position: 'relative', justifyContent: 'center', marginBottom: 20 },
  inputWithIcon: { borderWidth: 1, borderColor: '#e2e8f0', borderRadius: 16, padding: 16, paddingRight: 48, fontSize: 16, backgroundColor: '#f8fafc',color: '#0f172a' },
  eyeButton: { position: 'absolute', right: 14, paddingVertical: 6, paddingHorizontal: 6, justifyContent: 'center', alignItems: 'center' },
  loginButton: { borderRadius: 40, overflow: 'hidden' },
  loginButtonInner: { paddingVertical: 16, alignItems: 'center' },
  loginButtonText: { color: '#fff', fontSize: 16, fontWeight: '600' },
  tapButton: { borderRadius: 40, overflow: 'hidden', width: 220 },
  tapButtonInner: { paddingVertical: 14, paddingHorizontal: 40, alignItems: 'center' },
  tapButtonText: { color: '#fff', fontSize: 16, fontWeight: '600' },
  backButtonText: { color: '#64748b', fontSize: 14, marginTop: 20, textAlign: 'center' },
  forgotText: { color: '#1e3a8a', fontSize: 14, marginTop: 12, textAlign: 'center', fontWeight: '500' },
  matchText: { textAlign: 'center', marginBottom: 12, fontSize: 12 },
  matchSuccess: { color: '#10b981' },
  matchError: { color: '#ef4444' },
  createAccountLink: { marginTop: 24, paddingVertical: 8, paddingHorizontal: 12 },
  createAccountText: { color: '#e0e7ff', fontSize: 14, textAlign: 'center' },
  createAccountTextBold: { color: '#fff', fontWeight: '700', textDecorationLine: 'underline' },
  modalOverlay: { flex: 1, backgroundColor: 'rgba(0,0,0,0.5)', justifyContent: 'center', alignItems: 'center' },
  modalCard: { width: '85%', backgroundColor: '#fff', borderRadius: 24, padding: 24, elevation: 10 },
  modalTitle: { fontSize: 20, fontWeight: 'bold', textAlign: 'center', marginBottom: 20, color: '#1e3a8a' },
  cancelText: { color: '#64748b', fontSize: 14, textAlign: 'center', marginTop: 16 },
});