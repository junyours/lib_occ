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
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { RootStackParamList } from '../navigation/types';
import api from '../api/client';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { Ionicons } from '@expo/vector-icons';
import { AlertModal, useAlert } from '../components/AlertModal';
// import Logo from '../../assets/icon.png'

type LoginScreenProps = {
  navigation: NativeStackNavigationProp<RootStackParamList, 'Login'>;
};

/* ─── Design tokens (sky blue / navy / white — same as Staff LoginScreen) ─── */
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
const BRAND_TITLE = { first: 'Opol Community College', accent: 'Library' };
const BRAND_PILL = 'Borrower Portal';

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

function BrandTitle({ size = 36 }: { size?: number }) {
  return (
    <View style={{ alignItems: 'center', paddingHorizontal: 20 }}>
      <Text
        style={[
          styles.brandTitle,
          {
            fontSize: size * 0.65,
            lineHeight: size * 0.85,
            textAlign: 'center',
          },
        ]}
      >
        {BRAND_TITLE.first}
      </Text>

      <Text
        style={[
          styles.brandTitle,
          {
            fontSize: size,
            lineHeight: size * 1.1,
            color: C.blue,
            fontStyle: 'italic',
            textAlign: 'center',
          },
        ]}
      >
        {BRAND_TITLE.accent}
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

/* ═══════════════ Screen ═══════════════ */

export default function LoginScreen({ navigation }: LoginScreenProps) {
  const insets = useSafeAreaInsets();

  const [step, setStep] = useState<'welcome' | 'login'>('welcome');
  const [logoUrl, setLogoUrl] = useState<string | null>(null);
  const [email, setEmail] = useState<string>('');
  const [password, setPassword] = useState<string>('');
  const [showPassword, setShowPassword] = useState(false);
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
  // UI-only: show/hide toggles for the reset password fields
  const [showNewPassword, setShowNewPassword] = useState(false);
  const [showConfirmNewPassword, setShowConfirmNewPassword] = useState(false);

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

  const closeForgot = () => {
    setShowForgotPassword(false);
    setResetCodeSent(false);
    setResetEmail('');
    setResetOtp('');
    setNewPassword('');
    setConfirmNewPassword('');
    setShowNewPassword(false);
    setShowConfirmNewPassword(false);
  };

  // ================= WELCOME SCREEN =================
  const renderWelcome = () => (
    <Backdrop>
      <View
        style={[
          styles.welcomeWrap,
          { paddingTop: insets.top + 24, paddingBottom: insets.bottom + 22 },
        ]}
      >
        <View style={styles.welcomeCenter}>
          <BrandMark logoUrl={logoUrl} size={LOGO_WELCOME} />
          <View style={{ height: 28 }} />

          <BrandTitle size={42} />
          <View style={{ height: 14 }} />

          <Pill text={BRAND_PILL} />
          <View style={{ height: 18 }} />
          <AccentRule />

          <Text style={styles.lead}>Welcome! Your gateway to a world of knowledge</Text>

          <View style={styles.btnCol}>
            <PrimaryButton label="Click to Log In" onPress={() => setStep('login')} />
          </View>
        </View>
      </View>
    </Backdrop>
  );

  // ================= LOGIN SCREEN =================
  const renderLogin = () => (
    <Backdrop>
      <KeyboardAvoidingView
        style={styles.flex}
        behavior={Platform.OS === 'ios' ? 'padding' : 'height'}
      >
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
          <BrandTitle size={32} />
          <View style={{ height: 14 }} />
          <Pill text="Borrower Login" />

          <View style={styles.card}>
            <Heading lines={[{ t: 'Welcome' }, { t: 'back', accent: true }]} size={26} />
            <View style={{ height: 12 }} />
            <AccentRule />
            <View style={{ height: 20 }} />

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
              shown={showPassword}
              onToggle={() => setShowPassword(!showPassword)}
              autoCapitalize="none"
              value={password}
              onChangeText={setPassword}
            />

            {/* Forgot Password Link */}
            <TouchableOpacity
              onPress={() => setShowForgotPassword(true)}
              style={styles.forgotPasswordContainer}
            >
              <Text style={styles.forgotPasswordText}>Forgot Password?</Text>
            </TouchableOpacity>

            <PrimaryButton label="Log In" onPress={handleLogin} loading={loading} />

            {/* REGISTER */}
            <TouchableOpacity onPress={() => setShowTerms(true)}>
              <Text style={styles.register}>
                Don’t have an account?{' '}
                <Text style={{ color: C.blue, fontWeight: '800' }}>Register here</Text>
              </Text>
            </TouchableOpacity>

            <TouchableOpacity onPress={() => setStep('welcome')}>
              <Text style={styles.back}>← Back</Text>
            </TouchableOpacity>
          </View>
        </ScrollView>
      </KeyboardAvoidingView>
    </Backdrop>
  );

  return (
    <>
      {step === 'welcome' ? renderWelcome() : renderLogin()}

      {/* ================= FORGOT PASSWORD MODAL ================= */}
      <Modal visible={showForgotPassword} transparent animationType="slide" onRequestClose={closeForgot}>
        <View style={styles.modalOverlay}>
          <View style={styles.modalBox}>
            <Text style={styles.modalTitle}>
              {!resetCodeSent ? (
                <>Reset <Text style={{ color: C.blue, fontStyle: 'italic' }}>Password</Text></>
              ) : (
                <>Enter <Text style={{ color: C.blue, fontStyle: 'italic' }}>OTP</Text></>
              )}
            </Text>

            {!resetCodeSent ? (
              <>
                <Field
                  icon="mail-outline"
                  placeholder="Email address"
                  value={resetEmail}
                  onChangeText={setResetEmail}
                  keyboardType="email-address"
                  autoCapitalize="none"
                  autoCorrect={false}
                />
                <PrimaryButton label="Send OTP" onPress={handleSendResetOtp} loading={resetLoading} />
              </>
            ) : (
              <>
                <Field
                  icon="keypad-outline"
                  placeholder="Enter OTP"
                  value={resetOtp}
                  onChangeText={setResetOtp}
                  keyboardType="number-pad"
                  maxLength={6}
                />
                <Field
                  icon="lock-closed-outline"
                  placeholder="New Password"
                  secure
                  shown={showNewPassword}
                  onToggle={() => setShowNewPassword((p) => !p)}
                  autoCapitalize="none"
                  value={newPassword}
                  onChangeText={setNewPassword}
                />
                <Field
                  icon="lock-closed-outline"
                  placeholder="Confirm New Password"
                  secure
                  shown={showConfirmNewPassword}
                  onToggle={() => setShowConfirmNewPassword((p) => !p)}
                  autoCapitalize="none"
                  value={confirmNewPassword}
                  onChangeText={setConfirmNewPassword}
                />
                <PrimaryButton label="Reset Password" onPress={handleResetPassword} loading={resetLoading} />
              </>
            )}

            <TouchableOpacity style={styles.modalClose} onPress={closeForgot}>
              <Text style={styles.modalCloseText}>Cancel</Text>
            </TouchableOpacity>
          </View>
        </View>
      </Modal>

      {/* ================= TERMS MODAL (PREVIEW) ================= */}
      <Modal visible={showTerms} transparent animationType="slide" onRequestClose={() => setShowTerms(false)}>
        <View style={styles.modalOverlay}>
          <View style={styles.modalBox}>
            <Text style={styles.modalTitle}>
              Terms and <Text style={{ color: C.blue, fontStyle: 'italic' }}>Conditions</Text>
            </Text>

            <View style={styles.termsPreviewWrap}>
              <ScrollView
                style={styles.termsPreviewScroll}
                nestedScrollEnabled
                showsVerticalScrollIndicator={true}
              >
                <Text style={styles.modalText}>
                  By creating an account, you agree to provide accurate information and follow library rules.{'\n\n'}

                  All borrowers must present a valid ID during registration.{'\n\n'}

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
              <Ionicons name="document-text-outline" size={16} color={C.blue} />
              <Text style={styles.seeMoreText}>See More</Text>
              <Ionicons name="chevron-down" size={14} color={C.blue} />
            </TouchableOpacity>

            <TouchableOpacity
              style={styles.agreeButton}
              activeOpacity={0.85}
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
          <LinearGradient
            colors={[C.navy, C.blue]}
            start={{ x: 0, y: 0 }}
            end={{ x: 1, y: 1 }}
            style={[styles.fullTermsHeader, { paddingTop: insets.top + 12 }]}
          >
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

          <View style={[styles.fullTermsFooter, { paddingBottom: insets.bottom + 16 }]}>
            <TouchableOpacity
              style={styles.agreeButtonFull}
              activeOpacity={0.85}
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
    paddingTop: 24,
  },
  btnCol: { marginTop: 32, gap: 12, alignSelf: 'stretch' },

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

  forgotPasswordContainer: { alignItems: 'flex-end', marginBottom: 18, marginTop: -2 },
  forgotPasswordText: { color: C.blue, fontSize: 13, fontWeight: '700' },
  register: { marginTop: 18, textAlign: 'center', color: C.muted, fontSize: 14 },
  back: { marginTop: 14, textAlign: 'center', color: C.muted, fontSize: 14, fontWeight: '500' },

  // Modals (forgot password / terms preview)
  modalOverlay: { flex: 1, backgroundColor: 'rgba(15,47,102,0.45)', justifyContent: 'center', alignItems: 'center' },
  modalBox: {
    width: '88%', backgroundColor: C.white, borderRadius: 24, padding: 24,
    borderWidth: 1, borderColor: C.line, elevation: 10,
  },
  modalTitle: { fontFamily: FONT_SERIF, fontSize: 26, fontWeight: '700', color: C.navy, marginBottom: 16, textAlign: 'center' },
  modalClose: { marginTop: 16, alignItems: 'center' },
  modalCloseText: { color: C.muted, fontSize: 14, fontWeight: '500' },
  modalText: { color: '#334155', lineHeight: 21, fontSize: 14 },

  agreeButton: {
    marginTop: 14, backgroundColor: C.blue, height: 52, borderRadius: 14,
    alignItems: 'center', justifyContent: 'center',
    shadowColor: C.blue, shadowOpacity: 0.3, shadowRadius: 12,
    shadowOffset: { width: 0, height: 6 }, elevation: 5,
  },
  agreeText: { color: '#fff', textAlign: 'center', fontWeight: '700', fontSize: 15 },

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
    height: 46,
    borderRadius: 14,
    backgroundColor: C.pale,
    borderWidth: 1.5,
    borderColor: C.line,
  },
  seeMoreText: {
    color: C.blue,
    fontSize: 14,
    fontWeight: '700',
  },

  // Full terms (full-screen)
  fullTermsContainer: {
    flex: 1,
    backgroundColor: C.bg,
  },
  fullTermsHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 16,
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
    fontFamily: FONT_SERIF,
    fontSize: 19,
    fontWeight: '700',
    color: '#fff',
  },
  fullTermsBody: {
    padding: 22,
    paddingBottom: 30,
  },
  fullTermsSectionTitle: {
    fontFamily: FONT_SERIF,
    fontSize: 16,
    fontWeight: '700',
    color: C.navy,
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
    borderTopWidth: 1,
    borderTopColor: C.line,
    backgroundColor: C.white,
  },
  agreeButtonFull: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    backgroundColor: C.blue,
    height: 54,
    borderRadius: 14,
    shadowColor: C.blue, shadowOpacity: 0.3, shadowRadius: 12,
    shadowOffset: { width: 0, height: 6 }, elevation: 5,
  },
});