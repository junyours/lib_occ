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
  ScrollView,
} from 'react-native';
import { LinearGradient } from 'expo-linear-gradient';
import { Ionicons } from '@expo/vector-icons';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { RootStackParamList } from '../navigation/AppNavigator';
import api from '../api/client';
import * as SecureStore from 'expo-secure-store';

type LoginScreenProps = {
  navigation: NativeStackNavigationProp<RootStackParamList, 'Login'>;
};

/* ─── Design tokens (sky blue / navy / white — OCC Library look) ─── */
const C = {
  navy:     '#0f2f66',
  blue:     '#2563eb',
  blueDark: '#1d4ed8',
  sky:      '#38bdf8',
  pale:     '#eaf1ff',
  soft:     '#f5f9ff',
  line:     '#d7e3f8',
  muted:    '#64748b',
  ink:      '#0f172a',
  bg:       '#fbfdff',
  white:    '#ffffff',
  ok:       '#16a34a',
  err:      '#ef4444',
};

// System serif for now. To use DM Serif Display, load it with
// @expo-google-fonts/dm-serif-display and set FONT_SERIF = 'DMSerifDisplay_400Regular'.
const FONT_SERIF = Platform.select({ ios: 'Georgia', android: 'serif', default: 'serif' });

// Branding text — change these lines to rebrand the screen
const BRAND_TITLE = {
  first: 'Opol',
  second: 'Community',
  third: 'College',
};
const BRAND_PILL = 'Staff Portal';

// Logo sizes
const LOGO_WELCOME = 120;
const LOGO_FORM = 92;

/* ═══════════════ Reusable pieces (outside the screen so inputs keep focus) ═══════════════ */

function DotGrid({ style, rows = 5, cols = 6 }: { style?: any; rows?: number; cols?: number }) {
  return (
    <View style={[{ position: 'absolute' }, style]} pointerEvents="none">
      {Array.from({ length: rows }).map((_, r) => (
        <View key={r} style={{ flexDirection: 'row' }}>
          {Array.from({ length: cols }).map((__, c) => (
            <View key={c} style={styles.dot} />
          ))}
        </View>
      ))}
    </View>
  );
}

function Backdrop({ children }: { children: React.ReactNode }) {
  return (
    <LinearGradient
      colors={[C.bg, '#eaf1ff']}
      start={{ x: 0, y: 0 }}
      end={{ x: 1, y: 1 }}
      style={styles.flex}
    >
      <View style={styles.shapeTop} pointerEvents="none" />
      <View style={styles.shapeBottom} pointerEvents="none" />
      <DotGrid style={{ top: 90, right: 14 }} />
      <DotGrid style={{ bottom: 170, left: 8 }} rows={4} cols={5} />
      {children}
    </LinearGradient>
  );
}

function BrandMark({ logoUrl, size = 120 }: { logoUrl: string | null; size?: number }) {
  return (
    <View style={[styles.logoCard, { width: size, height: size, borderRadius: size * 0.28 }]}>
      <Image
        source={logoUrl ? { uri: logoUrl } : require('../../assets/icon.png')}
        style={{ width: size * 0.74, height: size * 0.74 }}
        resizeMode="contain"
      />
    </View>
  );
}

function BrandTitle({ size = 30 }: { size?: number }) {
  return (
    <View style={styles.brandTitleContainer}>
      <Text style={[styles.brandTitle, { fontSize: size, lineHeight: size * 1.15 }]}>
        {BRAND_TITLE.first}
      </Text>

      <Text style={[styles.brandTitle, { fontSize: size, lineHeight: size * 1.15 }]}>
        {BRAND_TITLE.second}
      </Text>

      <Text style={[styles.brandTitle, { fontSize: size, lineHeight: size * 1.15 }]}>
        {BRAND_TITLE.third}
      </Text>
    </View>
  );
}

function Pill({ text }: { text: string }) {
  return (
    <View style={styles.pill}>
      <View style={styles.pillDot} />
      <Text style={styles.pillTxt}>{text}</Text>
    </View>
  );
}

function Heading({ lines, size = 28 }: { lines: { t: string; accent?: boolean }[]; size?: number }) {
  return (
    <View style={{ alignItems: 'center' }}>
      {lines.map((l) => (
        <Text
          key={l.t}
          style={[
            styles.h1,
            { fontSize: size, lineHeight: size * 1.15 },
            l.accent && { color: C.blue, fontStyle: 'italic' },
          ]}
        >
          {l.t}
        </Text>
      ))}
    </View>
  );
}

function AccentRule() {
  return (
    <View style={styles.rule}>
      <View style={styles.ruleLine} />
      <View style={styles.ruleDot} />
      <View style={styles.ruleLine} />
    </View>
  );
}

function PrimaryButton({ label, onPress, loading, icon = 'arrow-forward' }: any) {
  return (
    <TouchableOpacity
      style={[styles.primaryBtn, loading && { opacity: 0.8 }]}
      onPress={onPress}
      disabled={loading}
      activeOpacity={0.85}
    >
      {loading ? (
        <ActivityIndicator color="#fff" />
      ) : (
        <>
          <Text style={styles.primaryTxt}>{label}</Text>
          {!!icon && <Ionicons name={icon} size={17} color="#fff" />}
        </>
      )}
    </TouchableOpacity>
  );
}

function SecondaryButton({ label, onPress, icon }: any) {
  return (
    <TouchableOpacity style={styles.secondaryBtn} onPress={onPress} activeOpacity={0.85}>
      {!!icon && <Ionicons name={icon} size={17} color={C.navy} />}
      <Text style={styles.secondaryTxt}>{label}</Text>
    </TouchableOpacity>
  );
}

function Field({ icon, secure, shown, onToggle, ...rest }: any) {
  const [focused, setFocused] = useState(false);
  return (
    <View style={[styles.field, focused && styles.fieldFocus]}>
      <Ionicons name={icon} size={18} color={focused ? C.blue : C.muted} />
      <TextInput
        {...rest}
        style={styles.fieldInput}
        placeholderTextColor="#94a3b8"
        secureTextEntry={secure && !shown}
        onFocus={() => setFocused(true)}
        onBlur={() => setFocused(false)}
      />
      {secure && (
        <TouchableOpacity onPress={onToggle} hitSlop={{ top: 8, bottom: 8, left: 8, right: 8 }}>
          <Ionicons name={shown ? 'eye-off' : 'eye'} size={19} color={C.muted} />
        </TouchableOpacity>
      )}
    </View>
  );
}

/**
 * Shared layout for the form screens.
 * Order: centered logo → "Provincial Library" → step pill → card (with step heading inside).
 */
function FormShell({
  logoUrl, pill, lines, children,
}: { logoUrl: string | null; pill: string; lines: { t: string; accent?: boolean }[]; children: React.ReactNode }) {
  const insets = useSafeAreaInsets();
  return (
    <Backdrop>
      <KeyboardAvoidingView style={styles.flex} behavior={Platform.OS === 'ios' ? 'padding' : 'height'}>
        <ScrollView
          contentContainerStyle={[
            styles.formScroll,
            { paddingTop: insets.top + 36, paddingBottom: insets.bottom + 28 },
          ]}
          keyboardShouldPersistTaps="handled"
          showsVerticalScrollIndicator={false}
        >
          <BrandMark logoUrl={logoUrl} size={LOGO_FORM} />
          <View style={{ height: 20 }} />
          <BrandTitle size={27} />
          <View style={{ height: 14 }} />
          <Pill text={pill} />

          <View style={styles.card}>
            <Heading lines={lines} size={26} />
            <View style={{ height: 12 }} />
            <AccentRule />
            <View style={{ height: 20 }} />
            {children}
          </View>
        </ScrollView>
      </KeyboardAvoidingView>
    </Backdrop>
  );
}

/* ═══════════════ Screen ═══════════════ */

export default function LoginScreen({ navigation }: LoginScreenProps) {
  const insets = useSafeAreaInsets();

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

  // ========== Email Login Flow ==========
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
  const closeForgot = () => {
    setForgotVisible(false);
    setResetStep('request');
    setResetReference('');
    setResetOtp('');
    setResetPassword('');
    setResetConfirm('');
  };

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
      closeForgot();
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
          <Backdrop>
            <View
              style={[
                styles.welcomeWrap,
                { paddingTop: insets.top + 24, paddingBottom: insets.bottom + 22 },
              ]}
            >
              {/* Centered hero block — sits slightly below the top edge */}
              <View style={styles.welcomeCenter}>
                {/* 1. Centered logo */}
                <BrandMark logoUrl={logoUrl} size={LOGO_WELCOME} />
                <View style={{ height: 28 }} />

                {/* 2. Provincial Library */}
                <BrandTitle size={30} />
                <View style={{ height: 14 }} />

                {/* 3. Staff Portal */}
                <Pill text={BRAND_PILL} />
                <View style={{ height: 18 }} />
                <AccentRule />

                {/* 4. Tagline */}
                <Text style={styles.lead}>Your gateway to a world of knowledge</Text>

                {/* 5 & 6. Buttons */}
                <View style={styles.btnCol}>
                  <PrimaryButton label="Login" onPress={() => setStep('emailLogin')} />
                  <SecondaryButton
                    label="First time here? Create your account"
                    icon="person-add-outline"
                    onPress={() => setStep('codeEntry')}
                  />
                </View>
              </View>

              {/* Feature strip */}
              <View style={styles.statsRow}>
                {[
                  { t: 'Borrow', s: 'Check out books' },
                  { t: 'Return', s: 'Check in books' },
                  { t: 'Locate', s: 'Find on shelf' },
                ].map((f, i) => (
                  <View key={f.t} style={[styles.statItem, i > 0 && styles.statDivider]}>
                    <Text style={styles.statTitle}>{f.t}</Text>
                    <Text style={styles.statSub}>{f.s}</Text>
                  </View>
                ))}
              </View>
            </View>
          </Backdrop>
        );

      case 'codeEntry':
        return (
          <FormShell
            logoUrl={logoUrl}
            pill="First-Time Setup"
            lines={[{ t: 'Enter your' }, { t: 'reference code', accent: true }]}
          >
            <Text style={styles.cardSubtitle}>Use the code given to you by the library admin.</Text>
            <Field
              icon="key-outline"
              placeholder="e.g., STAFF-ABC123"
              value={code}
              onChangeText={setCode}
              autoCapitalize="characters"
              autoCorrect={false}
            />
            <PrimaryButton label="Next" onPress={handleCodeSubmit} loading={loading} />
            <TouchableOpacity onPress={() => setStep('welcome')}>
              <Text style={styles.backText}>← Back</Text>
            </TouchableOpacity>
          </FormShell>
        );

      case 'createPassword': {
        const cleanPwd = password.replace(/[\u200B-\u200D\uFEFF\u200E\u200F]/g, '').trim();
        const cleanConfirm = confirmPassword.replace(/[\u200B-\u200D\uFEFF\u200E\u200F]/g, '').trim();
        const match = cleanPwd && cleanConfirm && cleanPwd === cleanConfirm;
        return (
          <FormShell
            logoUrl={logoUrl}
            pill="Almost there"
            lines={[{ t: 'Set your' }, { t: 'password', accent: true }]}
          >
            <Field
              icon="lock-closed-outline"
              placeholder="New Password"
              secure
              shown={showPassword}
              onToggle={() => setShowPassword((prev) => !prev)}
              autoCapitalize="none"
              value={password}
              onChangeText={setPassword}
            />
            <Field
              icon="lock-closed-outline"
              placeholder="Confirm Password"
              secure
              shown={showConfirmPassword}
              onToggle={() => setShowConfirmPassword((prev) => !prev)}
              autoCapitalize="none"
              value={confirmPassword}
              onChangeText={setConfirmPassword}
            />
            {password !== '' && confirmPassword !== '' && (
              <Text style={[styles.matchText, match ? styles.matchSuccess : styles.matchError]}>
                {match ? '✓ Passwords match' : '✗ Passwords do not match'}
              </Text>
            )}
            <PrimaryButton label="Create & Login" onPress={handleCreatePassword} loading={loading} />
            <TouchableOpacity onPress={() => setStep('welcome')}>
              <Text style={styles.backText}>Cancel</Text>
            </TouchableOpacity>
          </FormShell>
        );
      }

      case 'emailLogin':
        return (
          <FormShell
            logoUrl={logoUrl}
            pill="Staff Portal"
            lines={[{ t: 'Welcome' }, { t: 'back', accent: true }]}
          >
            <Text style={styles.cardSubtitle}>Login with your email</Text>
            <Field
              icon="mail-outline"
              placeholder="Email address"
              value={email}
              onChangeText={setEmail}
              keyboardType="email-address"
              autoCapitalize="none"
              autoCorrect={false}
            />
            <Field
              icon="lock-closed-outline"
              placeholder="Password"
              secure
              shown={showLoginPassword}
              onToggle={() => setShowLoginPassword((prev) => !prev)}
              autoCapitalize="none"
              value={password}
              onChangeText={setPassword}
            />
            <PrimaryButton label="Login" onPress={handleLogin} loading={loading} />
            <TouchableOpacity onPress={() => setForgotVisible(true)}>
              <Text style={styles.forgotText}>Forgot Password?</Text>
            </TouchableOpacity>
            <TouchableOpacity onPress={() => setStep('welcome')}>
              <Text style={styles.backText}>← Back</Text>
            </TouchableOpacity>
          </FormShell>
        );

      default:
        return null;
    }
  };

  // ========== Main return ==========
  return (
    <>
      {renderCurrentScreen()}

      <Modal visible={forgotVisible} animationType="slide" transparent onRequestClose={closeForgot}>
        <View style={styles.modalOverlay}>
          <View style={styles.modalCard}>
            <Text style={styles.modalTitle}>
              Reset <Text style={{ color: C.blue, fontStyle: 'italic' }}>Password</Text>
            </Text>
            <Text style={styles.modalSub}>
              {resetStep === 'request'
                ? 'Enter your reference code and we’ll send an OTP to your email.'
                : 'Enter the OTP we sent and choose a new password.'}
            </Text>

            {resetStep === 'request' ? (
              <>
                <Field
                  icon="key-outline"
                  placeholder="Reference Code"
                  value={resetReference}
                  onChangeText={setResetReference}
                  autoCapitalize="characters"
                  autoCorrect={false}
                />
                <PrimaryButton label="Send OTP" onPress={handleForgotRequest} loading={loading} />
              </>
            ) : (
              <>
                <Field
                  icon="keypad-outline"
                  placeholder="OTP Code"
                  value={resetOtp}
                  onChangeText={setResetOtp}
                  keyboardType="number-pad"
                  autoCapitalize="none"
                />
                <Field
                  icon="lock-closed-outline"
                  placeholder="New Password"
                  secure
                  autoCapitalize="none"
                  value={resetPassword}
                  onChangeText={setResetPassword}
                />
                <Field
                  icon="lock-closed-outline"
                  placeholder="Confirm New Password"
                  secure
                  autoCapitalize="none"
                  value={resetConfirm}
                  onChangeText={setResetConfirm}
                />
                <PrimaryButton label="Reset Password" onPress={handleResetPassword} loading={loading} />
              </>
            )}

            <TouchableOpacity onPress={closeForgot}>
              <Text style={styles.cancelText}>Cancel</Text>
            </TouchableOpacity>
          </View>
        </View>
      </Modal>
    </>
  );
}

/* ═══════════════ Styles ═══════════════ */
const styles = StyleSheet.create({
  flex: { flex: 1 },

  // Background decoration
  shapeTop: {
    position: 'absolute', width: 380, height: 380, borderRadius: 190,
    backgroundColor: '#dbe8fd', opacity: 0.75, top: -150, right: -130,
  },
  shapeBottom: {
    position: 'absolute', width: 320, height: 320, borderRadius: 160,
    backgroundColor: '#e3edff', opacity: 0.9, bottom: -140, left: -110,
  },
  dot: { width: 3, height: 3, borderRadius: 2, backgroundColor: '#bcd0f5', margin: 6 },

  // Brand
  logoCard: {
    backgroundColor: C.white,
    alignItems: 'center', justifyContent: 'center',
    alignSelf: 'center',
    borderWidth: 1, borderColor: C.line,
    shadowColor: C.blue, shadowOpacity: 0.14, shadowRadius: 18,
    shadowOffset: { width: 0, height: 8 }, elevation: 6,
  },
  brandTitleContainer: {
  alignItems: 'center',
  justifyContent: 'center',
  alignSelf: 'center',
  },

  brandTitle: {
    fontFamily: FONT_SERIF,
    color: C.navy,
    fontWeight: '700',
    textAlign: 'center',
  },
  pill: {
    alignSelf: 'center',
    flexDirection: 'row', alignItems: 'center', gap: 8,
    backgroundColor: C.pale, borderRadius: 99,
    borderWidth: 1, borderColor: C.line,
    paddingHorizontal: 16, paddingVertical: 7,
  },
  pillDot: { width: 7, height: 7, borderRadius: 4, backgroundColor: C.sky },
  pillTxt: { fontSize: 11, fontWeight: '800', letterSpacing: 1.1, color: C.blue, textTransform: 'uppercase' },

  h1: { fontFamily: FONT_SERIF, color: C.navy, fontWeight: '700', textAlign: 'center' },
  rule: { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 6 },
  ruleLine: { width: 28, height: 3, borderRadius: 2, backgroundColor: C.blue },
  ruleDot: { width: 7, height: 7, borderRadius: 4, backgroundColor: C.navy },
  lead: {
    fontSize: 15, color: C.muted, lineHeight: 23,
    marginTop: 16, maxWidth: 300, textAlign: 'center',
  },

  // Welcome
  welcomeWrap: { flex: 1, paddingHorizontal: 26 },
  welcomeCenter: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    paddingTop: 24, // nudges the block lower so it never hugs the top edge
  },
  btnCol: { marginTop: 32, gap: 12, alignSelf: 'stretch' },

  statsRow: {
    flexDirection: 'row',
    borderTopWidth: 1, borderTopColor: C.line,
    paddingTop: 16,
  },
  statItem: { flex: 1, paddingHorizontal: 12, alignItems: 'center' },
  statDivider: { borderLeftWidth: 1, borderLeftColor: C.line },
  statTitle: { fontFamily: FONT_SERIF, fontSize: 20, fontWeight: '700', color: C.navy },
  statSub: { fontSize: 11, color: C.muted, marginTop: 2, textAlign: 'center' },

  // Forms
  formScroll: { flexGrow: 1, justifyContent: 'center', alignItems: 'center', paddingHorizontal: 24 },
  card: {
    alignSelf: 'stretch',
    marginTop: 26,
    backgroundColor: C.white,
    borderRadius: 24,
    padding: 22,
    borderWidth: 1, borderColor: C.line,
    shadowColor: C.blue, shadowOpacity: 0.1, shadowRadius: 18,
    shadowOffset: { width: 0, height: 8 }, elevation: 6,
  },
  cardSubtitle: { fontSize: 14, color: C.muted, marginBottom: 18, lineHeight: 20, textAlign: 'center' },

  field: {
    flexDirection: 'row', alignItems: 'center', gap: 10,
    backgroundColor: C.soft,
    borderWidth: 1.5, borderColor: C.line,
    borderRadius: 14, paddingHorizontal: 14, height: 54,
    marginBottom: 14,
  },
  fieldFocus: { borderColor: C.blue, backgroundColor: C.white },
  fieldInput: { flex: 1, fontSize: 15, color: C.ink, paddingVertical: 0 },

  primaryBtn: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8,
    backgroundColor: C.blue, borderRadius: 14, height: 54,
    shadowColor: C.blue, shadowOpacity: 0.3, shadowRadius: 12,
    shadowOffset: { width: 0, height: 6 }, elevation: 5,
  },
  primaryTxt: { color: '#fff', fontSize: 16, fontWeight: '700' },
  secondaryBtn: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8,
    backgroundColor: C.white, borderRadius: 14, height: 54,
    borderWidth: 1.5, borderColor: C.line,
  },
  secondaryTxt: { color: C.navy, fontSize: 15, fontWeight: '700' },

  backText: { color: C.muted, fontSize: 14, marginTop: 18, textAlign: 'center', fontWeight: '500' },
  forgotText: { color: C.blue, fontSize: 14, marginTop: 16, textAlign: 'center', fontWeight: '700' },
  matchText: { textAlign: 'center', marginBottom: 14, fontSize: 12.5, fontWeight: '600' },
  matchSuccess: { color: C.ok },
  matchError: { color: C.err },

  // Forgot-password modal
  modalOverlay: { flex: 1, backgroundColor: 'rgba(15,47,102,0.45)', justifyContent: 'center', alignItems: 'center' },
  modalCard: {
    width: '88%', backgroundColor: C.white, borderRadius: 24, padding: 24,
    borderWidth: 1, borderColor: C.line, elevation: 10,
  },
  modalTitle: { fontFamily: FONT_SERIF, fontSize: 26, fontWeight: '700', color: C.navy, marginBottom: 6 },
  modalSub: { fontSize: 13, color: C.muted, lineHeight: 19, marginBottom: 18 },
  cancelText: { color: C.muted, fontSize: 14, textAlign: 'center', marginTop: 16, fontWeight: '500' },
});