import React, { useState, useEffect } from 'react';
import {
  View,
  Text,
  TextInput,
  TouchableOpacity,
  StyleSheet,
  Alert,
  ScrollView,
  ActivityIndicator,
  Image,
  SafeAreaView,
  StatusBar,
  Modal,
} from 'react-native';
import AsyncStorage from '@react-native-async-storage/async-storage';
import * as ImagePicker from 'expo-image-picker';
import { Ionicons } from '@expo/vector-icons';
import api from '../api/client';

const BASE_URL = 'http://10.234.136.48:8000';

const C = {
  deepGreen:   '#0f4c2a',
  midGreen:    '#1a7a42',
  brightGreen: '#22c55e',
  lightGreen:  '#dcfce7',
  paleGreen:   '#f0fdf4',
  cream:       '#fffdf7',
  charcoal:    '#1c2b22',
  muted:       '#5a7265',
  border:      '#c6e8d4',
  white:       '#ffffff',
  bg:          '#f4fbf6',
  red:         '#ef4444',
  amber:       '#f59e0b',
};

export default function ProfileScreen({ navigation }: any) {
  const [profile, setProfile]               = useState<any>(null);
  const [loading, setLoading]               = useState(true);
  const [updating, setUpdating]             = useState(false);
  const [currentPassword, setCurrentPassword] = useState('');
  const [newPassword, setNewPassword]       = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [selectedImage, setSelectedImage]   = useState<any>(null);
  const [showDetails, setShowDetails]       = useState(false);
  const [editMode, setEditMode]             = useState(false);

  // password visibility
  const [showCurrent, setShowCurrent] = useState(false);
  const [showNew, setShowNew]         = useState(false);
  const [showConfirm, setShowConfirm] = useState(false);

  useEffect(() => { fetchProfile(); }, []);

  const fetchProfile = async () => {
    setLoading(true);
    try {
      const res = await api.get('/borrower/profile');
      setProfile(res.data);
    } catch (error: any) {
      if (error.response?.status === 401) {
        await AsyncStorage.removeItem('borrower_token');
        await AsyncStorage.removeItem('borrower_data');
        navigation.replace('Login');
      } else {
        Alert.alert('Error', 'Failed to load profile');
      }
    } finally {
      setLoading(false);
    }
  };

  const pickProfileImage = async () => {
    const perm = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!perm.granted) { Alert.alert('Permission required', 'Please allow gallery access'); return; }
    const result = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: ImagePicker.MediaTypeOptions.Images,
      quality: 0.8, allowsEditing: true, aspect: [1, 1],
    });
    if (!result.canceled && result.assets[0]) setSelectedImage(result.assets[0]);
  };

  const convertImageToBase64 = async (uri: string): Promise<string> => {
    const response = await fetch(uri);
    const blob = await response.blob();
    return new Promise((resolve, reject) => {
      const reader = new FileReader();
      reader.onloadend = () => resolve(reader.result as string);
      reader.onerror = reject;
      reader.readAsDataURL(blob);
    });
  };

  const handleUpdateProfile = async () => {
    if (!profile) return;
    setUpdating(true);
    try {
      await api.put('/borrower/profile', {
        first_name: profile.first_name,
        last_name:  profile.last_name,
        phone:      profile.phone,
      });
      if (selectedImage) {
        const base64 = await convertImageToBase64(selectedImage.uri);
        await api.post('/borrower/profile-image', { profile_image: base64 });
      }
      Alert.alert('Success', 'Profile updated successfully');
      setSelectedImage(null);
      setEditMode(false);
      fetchProfile();
    } catch (error: any) {
      Alert.alert('Error', error.response?.data?.message || 'Failed to update profile');
    } finally {
      setUpdating(false);
    }
  };

  const handleChangePassword = async () => {
    if (!currentPassword || !newPassword || !confirmPassword) {
      Alert.alert('Error', 'Please fill all password fields'); return;
    }
    if (newPassword !== confirmPassword) {
      Alert.alert('Error', 'New passwords do not match'); return;
    }
    setUpdating(true);
    try {
      await api.put('/borrower/change-password', {
        current_password:          currentPassword,
        new_password:              newPassword,
        new_password_confirmation: confirmPassword,
      });
      Alert.alert('Success', 'Password changed successfully');
      setCurrentPassword(''); setNewPassword(''); setConfirmPassword('');
    } catch (error: any) {
      Alert.alert('Error', error.response?.data?.message || 'Failed to change password');
    } finally {
      setUpdating(false);
    }
  };

  const handleLogout = () => {
    Alert.alert('Log Out', 'Are you sure you want to log out?', [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Log Out', style: 'destructive', onPress: async () => {
          await AsyncStorage.removeItem('borrower_token');
          await AsyncStorage.removeItem('borrower_data');
          navigation.replace('Login');
        },
      },
    ]);
  };

  if (loading) {
    return (
      <View style={s.centered}>
        <ActivityIndicator size="large" color={C.midGreen} />
        <Text style={{ color: C.muted, marginTop: 12, fontSize: 13 }}>Loading profile…</Text>
      </View>
    );
  }

  if (!profile) {
    return (
      <View style={s.centered}>
        <Ionicons name="alert-circle-outline" size={48} color={C.red} />
        <Text style={s.errorText}>Failed to load profile</Text>
        <TouchableOpacity style={s.retryBtn} onPress={fetchProfile}>
          <Text style={s.retryTxt}>Retry</Text>
        </TouchableOpacity>
      </View>
    );
  }

  const fullName = `${profile.first_name || ''} ${profile.last_name || ''}`.trim();
  const profileImageUrl = profile.profile_image_url
    ? `${BASE_URL}/storage/${profile.profile_image_url}`
    : `https://ui-avatars.com/api/?background=1a7a42&color=fff&size=200&name=${encodeURIComponent(fullName)}`;
  const displayImage = selectedImage ? { uri: selectedImage.uri } : { uri: profileImageUrl };

  // ── Detail info rows helper
  const InfoRow = ({ icon, label, value }: { icon: any; label: string; value: string }) => (
    <View style={s.infoRow}>
      <View style={s.infoIconWrap}>
        <Ionicons name={icon} size={16} color={C.midGreen} />
      </View>
      <View style={{ flex: 1 }}>
        <Text style={s.infoLabel}>{label}</Text>
        <Text style={s.infoVal}>{value || '—'}</Text>
      </View>
    </View>
  );

  // ── Details Modal ─────────────────────────────────────────────
  const DetailsModal = () => (
    <Modal
      visible={showDetails}
      animationType="slide"
      transparent={false}
      onRequestClose={() => setShowDetails(false)}
    >
      <SafeAreaView style={{ flex: 1, backgroundColor: C.bg }}>
        <StatusBar barStyle="dark-content" backgroundColor={C.bg} />

        {/* Header */}
        <View style={s.modalHeader}>
          <Text style={s.modalTitle}>Borrower Details</Text>
          <View style={{ flexDirection: 'row', gap: 8 }}>
            <TouchableOpacity
              style={[s.headerBtn, { backgroundColor: C.lightGreen }]}
              onPress={() => { setShowDetails(false); setEditMode(true); }}
            >
              <Ionicons name="pencil-outline" size={16} color={C.midGreen} />
              <Text style={[s.headerBtnTxt, { color: C.midGreen }]}>Edit</Text>
            </TouchableOpacity>
            <TouchableOpacity style={s.closeCircle} onPress={() => setShowDetails(false)}>
              <Ionicons name="close" size={20} color={C.deepGreen} />
            </TouchableOpacity>
          </View>
        </View>

        <ScrollView contentContainerStyle={{ padding: 20 }} showsVerticalScrollIndicator={false}>

          {/* Avatar banner */}
          <View style={s.detailBanner}>
            <Image source={displayImage} style={s.detailAvatar} />
            <Text style={s.detailName}>{fullName}</Text>
            <View style={s.statusPill}>
              <View style={s.statusDot} />
              <Text style={s.statusTxt}>Active Borrower</Text>
            </View>
          </View>

          {/* Info card */}
          <View style={s.detailCard}>
            <Text style={s.detailCardTitle}>Personal Information</Text>
            <InfoRow icon="person-outline"       label="First Name"  value={profile.first_name} />
            <InfoRow icon="person-outline"       label="Last Name"   value={profile.last_name} />
            <InfoRow icon="mail-outline"         label="Email"       value={profile.email} />
            <InfoRow icon="call-outline"         label="Phone"       value={profile.phone} />
            <InfoRow icon="calendar-outline"     label="Member Since" value={profile.created_at ? new Date(profile.created_at).toLocaleDateString('en-US', { year:'numeric', month:'long', day:'numeric' }) : '—'} />
            {profile.address && <InfoRow icon="location-outline" label="Address" value={profile.address} />}
            {profile.id_type  && <InfoRow icon="card-outline"    label="ID Type"  value={profile.id_type}  />}
            {profile.id_number && <InfoRow icon="document-outline" label="ID Number" value={profile.id_number} />}
          </View>

          {/* Borrow summary */}
          {(profile.active_loans !== undefined || profile.total_borrowed !== undefined) && (
            <View style={s.detailCard}>
              <Text style={s.detailCardTitle}>Borrowing Summary</Text>
              <View style={s.summaryRow}>
                <View style={s.summaryItem}>
                  <Text style={s.summaryNum}>{profile.active_loans ?? 0}</Text>
                  <Text style={s.summaryLbl}>Active Loans</Text>
                </View>
                <View style={s.summaryDivider} />
                <View style={s.summaryItem}>
                  <Text style={s.summaryNum}>{profile.total_borrowed ?? 0}</Text>
                  <Text style={s.summaryLbl}>Total Borrowed</Text>
                </View>
                <View style={s.summaryDivider} />
                <View style={s.summaryItem}>
                  <Text style={[s.summaryNum, { color: C.red }]}>{profile.overdue_loans ?? 0}</Text>
                  <Text style={s.summaryLbl}>Overdue</Text>
                </View>
              </View>
            </View>
          )}

        </ScrollView>
      </SafeAreaView>
    </Modal>
  );

  // ── PasswordInput helper
  const PasswordInput = ({
    label, value, onChange, show, onToggle, placeholder,
  }: any) => (
    <View style={{ marginBottom: 14 }}>
      <Text style={s.fieldLabel}>{label}</Text>
      <View style={s.pwWrap}>
        <TextInput
          style={s.pwInput}
          secureTextEntry={!show}
          value={value}
          onChangeText={onChange}
          placeholder={placeholder}
          placeholderTextColor={C.muted}
        />
        <TouchableOpacity onPress={onToggle} style={s.pwEye}>
          <Ionicons name={show ? 'eye-off-outline' : 'eye-outline'} size={20} color={C.muted} />
        </TouchableOpacity>
      </View>
    </View>
  );

  // ── Main screen ───────────────────────────────────────────────
  return (
    <SafeAreaView style={{ flex: 1, backgroundColor: C.bg }}>
      <StatusBar barStyle="light-content" backgroundColor={C.deepGreen} />

      {/* Top header bar */}
      <View style={s.topBar}>
        <View>
          <Text style={s.topBarTitle}>My Profile</Text>
          <Text style={s.topBarSub}>Manage your account</Text>
        </View>
        <TouchableOpacity style={s.detailsBtn} onPress={() => setShowDetails(true)}>
          <Ionicons name="information-circle-outline" size={18} color={C.white} />
          <Text style={s.detailsBtnTxt}>View Details</Text>
        </TouchableOpacity>
      </View>

      <ScrollView contentContainerStyle={{ padding: 16, paddingBottom: 40 }} showsVerticalScrollIndicator={false}>

        {/* Profile card */}
        <View style={s.profileCard}>
          {/* Avatar */}
          <View style={s.avatarWrap}>
            <Image source={displayImage} style={s.avatar} />
            <TouchableOpacity style={s.cameraBadge} onPress={pickProfileImage} disabled={updating}>
              <Ionicons name="camera" size={14} color={C.white} />
            </TouchableOpacity>
          </View>
          <Text style={s.profileName}>{fullName}</Text>
          <Text style={s.profileEmail}>{profile.email}</Text>

          {/* Edit toggle */}
          <TouchableOpacity
            style={[s.editToggleBtn, editMode && { backgroundColor: C.paleGreen, borderColor: C.midGreen }]}
            onPress={() => setEditMode(!editMode)}
          >
            <Ionicons name={editMode ? 'close-outline' : 'pencil-outline'} size={15} color={editMode ? C.midGreen : C.deepGreen} />
            <Text style={[s.editToggleTxt, editMode && { color: C.midGreen }]}>
              {editMode ? 'Cancel Edit' : 'Edit Profile'}
            </Text>
          </TouchableOpacity>
        </View>

        {/* Editable fields */}
        <View style={s.sectionCard}>
          <View style={s.sectionHead}>
            <Ionicons name="person-circle-outline" size={18} color={C.midGreen} />
            <Text style={s.sectionTitle}>Personal Information</Text>
          </View>

          <View style={s.fieldRow}>
            <View style={{ flex: 1, marginRight: 8 }}>
              <Text style={s.fieldLabel}>First Name</Text>
              <TextInput
                style={[s.fieldInput, !editMode && s.fieldReadonly]}
                value={profile.first_name}
                onChangeText={text => setProfile({ ...profile, first_name: text })}
                editable={editMode}
                placeholderTextColor={C.muted}
              />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={s.fieldLabel}>Last Name</Text>
              <TextInput
                style={[s.fieldInput, !editMode && s.fieldReadonly]}
                value={profile.last_name}
                onChangeText={text => setProfile({ ...profile, last_name: text })}
                editable={editMode}
                placeholderTextColor={C.muted}
              />
            </View>
          </View>

          <Text style={s.fieldLabel}>Email Address</Text>
          <View style={s.readonlyField}>
            <Ionicons name="mail-outline" size={15} color={C.muted} />
            <Text style={s.readonlyTxt}>{profile.email}</Text>
            <View style={s.lockedBadge}><Ionicons name="lock-closed" size={10} color={C.muted} /></View>
          </View>

          <Text style={s.fieldLabel}>Phone Number</Text>
          <TextInput
            style={[s.fieldInput, !editMode && s.fieldReadonly]}
            value={profile.phone}
            onChangeText={text => setProfile({ ...profile, phone: text })}
            editable={editMode}
            keyboardType="phone-pad"
            placeholderTextColor={C.muted}
          />

          {editMode && (
            <TouchableOpacity
              style={s.saveBtn}
              onPress={handleUpdateProfile}
              disabled={updating}
            >
              {updating
                ? <ActivityIndicator size="small" color={C.white} />
                : <><Ionicons name="checkmark-circle-outline" size={18} color={C.white} /><Text style={s.saveBtnTxt}>Save Changes</Text></>}
            </TouchableOpacity>
          )}
        </View>

        {/* Change password */}
        <View style={s.sectionCard}>
          <View style={s.sectionHead}>
            <Ionicons name="lock-closed-outline" size={18} color={C.midGreen} />
            <Text style={s.sectionTitle}>Change Password</Text>
          </View>

          <PasswordInput
            label="Current Password"
            value={currentPassword}
            onChange={setCurrentPassword}
            show={showCurrent}
            onToggle={() => setShowCurrent(!showCurrent)}
            placeholder="Enter current password"
          />
          <PasswordInput
            label="New Password"
            value={newPassword}
            onChange={setNewPassword}
            show={showNew}
            onToggle={() => setShowNew(!showNew)}
            placeholder="Enter new password"
          />
          <PasswordInput
            label="Confirm New Password"
            value={confirmPassword}
            onChange={setConfirmPassword}
            show={showConfirm}
            onToggle={() => setShowConfirm(!showConfirm)}
            placeholder="Confirm new password"
          />

          <TouchableOpacity
            style={s.changePwBtn}
            onPress={handleChangePassword}
            disabled={updating}
          >
            {updating
              ? <ActivityIndicator size="small" color={C.white} />
              : <><Ionicons name="key-outline" size={16} color={C.white} /><Text style={s.changePwTxt}>Update Password</Text></>}
          </TouchableOpacity>
        </View>

        {/* Logout */}
        <TouchableOpacity style={s.logoutBtn} onPress={handleLogout}>
          <Ionicons name="log-out-outline" size={18} color={C.red} />
          <Text style={s.logoutTxt}>Log Out</Text>
        </TouchableOpacity>

      </ScrollView>

      <DetailsModal />
    </SafeAreaView>
  );
}

const s = StyleSheet.create({
  centered: { flex: 1, justifyContent: 'center', alignItems: 'center', backgroundColor: C.bg },
  errorText: { fontSize: 16, color: C.red, marginTop: 12, fontWeight: '600' },
  retryBtn: { marginTop: 14, backgroundColor: C.lightGreen, borderRadius: 10, paddingHorizontal: 24, paddingVertical: 10 },
  retryTxt: { color: C.midGreen, fontWeight: '700', fontSize: 14 },

  // Top bar
  topBar: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between',
    backgroundColor: C.deepGreen, paddingHorizontal: 20, paddingVertical: 16,
  },
  topBarTitle: { fontSize: 20, fontWeight: '800', color: C.white },
  topBarSub:   { fontSize: 12, color: 'rgba(255,255,255,0.6)', marginTop: 1 },
  detailsBtn: {
    flexDirection: 'row', alignItems: 'center', gap: 6,
    backgroundColor: 'rgba(255,255,255,0.15)',
    borderRadius: 10, paddingHorizontal: 14, paddingVertical: 8,
    borderWidth: 1, borderColor: 'rgba(255,255,255,0.2)',
  },
  detailsBtnTxt: { color: C.white, fontSize: 13, fontWeight: '700' },

  // Profile card
  profileCard: {
    backgroundColor: C.white, borderRadius: 22,
    alignItems: 'center', padding: 24, marginBottom: 16,
    borderWidth: 1, borderColor: C.border,
    shadowColor: C.deepGreen, shadowOpacity: 0.07, shadowRadius: 10,
    shadowOffset: { width: 0, height: 3 }, elevation: 4,
  },
  avatarWrap: { position: 'relative', marginBottom: 12 },
  avatar: {
    width: 100, height: 100, borderRadius: 50,
    borderWidth: 3, borderColor: C.border,
  },
  cameraBadge: {
    position: 'absolute', bottom: 2, right: 2,
    width: 28, height: 28, borderRadius: 14,
    backgroundColor: C.midGreen, alignItems: 'center', justifyContent: 'center',
    borderWidth: 2, borderColor: C.white,
  },
  profileName:  { fontSize: 20, fontWeight: '800', color: C.charcoal },
  profileEmail: { fontSize: 13, color: C.muted, marginTop: 3, marginBottom: 14 },
  editToggleBtn: {
    flexDirection: 'row', alignItems: 'center', gap: 6,
    borderWidth: 1.5, borderColor: C.border, borderRadius: 10,
    paddingHorizontal: 18, paddingVertical: 8,
    backgroundColor: C.paleGreen,
  },
  editToggleTxt: { fontSize: 13, fontWeight: '700', color: C.deepGreen },

  // Section card
  sectionCard: {
    backgroundColor: C.white, borderRadius: 18,
    padding: 18, marginBottom: 14,
    borderWidth: 1, borderColor: C.border,
    shadowColor: C.deepGreen, shadowOpacity: 0.05, shadowRadius: 8,
    shadowOffset: { width: 0, height: 2 }, elevation: 3,
  },
  sectionHead: { flexDirection: 'row', alignItems: 'center', gap: 8, marginBottom: 16 },
  sectionTitle: { fontSize: 15, fontWeight: '800', color: C.charcoal },

  fieldRow: { flexDirection: 'row', marginBottom: 0 },
  fieldLabel: { fontSize: 11, fontWeight: '700', color: C.muted, marginBottom: 5, marginTop: 10, textTransform: 'uppercase', letterSpacing: 0.5 },
  fieldInput: {
    borderWidth: 1.5, borderColor: C.border, borderRadius: 10,
    paddingHorizontal: 14, paddingVertical: 11,
    fontSize: 14, color: C.charcoal, backgroundColor: C.paleGreen,
    marginBottom: 2,
  },
  fieldReadonly: { backgroundColor: '#f8faf9', color: C.muted, borderColor: '#e8f0eb' },

  readonlyField: {
    flexDirection: 'row', alignItems: 'center', gap: 8,
    backgroundColor: '#f8faf9', borderWidth: 1.5, borderColor: '#e8f0eb',
    borderRadius: 10, paddingHorizontal: 14, paddingVertical: 11, marginBottom: 2,
  },
  readonlyTxt: { flex: 1, fontSize: 14, color: C.muted },
  lockedBadge: {
    backgroundColor: C.lightGreen, borderRadius: 6,
    paddingHorizontal: 6, paddingVertical: 3,
  },

  saveBtn: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8,
    backgroundColor: C.deepGreen, borderRadius: 12,
    paddingVertical: 13, marginTop: 16,
  },
  saveBtnTxt: { color: C.white, fontSize: 14, fontWeight: '700' },

  // Password input
  pwWrap: { position: 'relative' },
  pwInput: {
    borderWidth: 1.5, borderColor: C.border, borderRadius: 10,
    paddingHorizontal: 14, paddingRight: 46, paddingVertical: 11,
    fontSize: 14, color: C.charcoal, backgroundColor: C.paleGreen,
  },
  pwEye: {
    position: 'absolute', right: 12, top: 0, bottom: 0,
    justifyContent: 'center', alignItems: 'center',
  },
  changePwBtn: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8,
    backgroundColor: C.midGreen, borderRadius: 12,
    paddingVertical: 13, marginTop: 6,
  },
  changePwTxt: { color: C.white, fontSize: 14, fontWeight: '700' },

  // Logout
  logoutBtn: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8,
    borderWidth: 1.5, borderColor: '#fecaca', borderRadius: 14,
    paddingVertical: 14, backgroundColor: '#fff5f5', marginTop: 4,
  },
  logoutTxt: { color: C.red, fontSize: 14, fontWeight: '800' },

  // Modal header
  modalHeader: {
    flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center',
    paddingHorizontal: 20, paddingVertical: 14,
    borderBottomWidth: 1, borderBottomColor: C.border,
    backgroundColor: C.white,
  },
  modalTitle: { fontSize: 19, fontWeight: '800', color: C.deepGreen },
  headerBtn: {
    flexDirection: 'row', alignItems: 'center', gap: 5,
    paddingHorizontal: 12, paddingVertical: 7, borderRadius: 9,
  },
  headerBtnTxt: { fontSize: 13, fontWeight: '700' },
  closeCircle: {
    width: 34, height: 34, borderRadius: 10,
    backgroundColor: C.paleGreen, alignItems: 'center', justifyContent: 'center',
  },

  // Details modal content
  detailBanner: {
    alignItems: 'center', paddingVertical: 24,
    backgroundColor: C.white, borderRadius: 20,
    marginBottom: 14, borderWidth: 1, borderColor: C.border,
  },
  detailAvatar: { width: 90, height: 90, borderRadius: 45, borderWidth: 3, borderColor: C.border, marginBottom: 12 },
  detailName:   { fontSize: 20, fontWeight: '800', color: C.charcoal },
  statusPill: {
    flexDirection: 'row', alignItems: 'center', gap: 5,
    backgroundColor: C.lightGreen, borderRadius: 99,
    paddingHorizontal: 12, paddingVertical: 5, marginTop: 6,
  },
  statusDot: { width: 6, height: 6, borderRadius: 3, backgroundColor: C.brightGreen },
  statusTxt:  { fontSize: 11, color: C.midGreen, fontWeight: '700' },

  detailCard: {
    backgroundColor: C.white, borderRadius: 18,
    padding: 16, marginBottom: 14,
    borderWidth: 1, borderColor: C.border,
  },
  detailCardTitle: { fontSize: 13, fontWeight: '800', color: C.muted, textTransform: 'uppercase', letterSpacing: 0.5, marginBottom: 12 },

  infoRow: {
    flexDirection: 'row', alignItems: 'flex-start', gap: 12,
    paddingVertical: 10, borderBottomWidth: 1, borderBottomColor: C.paleGreen,
  },
  infoIconWrap: {
    width: 30, height: 30, borderRadius: 8,
    backgroundColor: C.lightGreen, alignItems: 'center', justifyContent: 'center',
    flexShrink: 0, marginTop: 2,
  },
  infoLabel: { fontSize: 10, fontWeight: '700', color: C.muted, textTransform: 'uppercase', letterSpacing: 0.4, marginBottom: 2 },
  infoVal:   { fontSize: 14, fontWeight: '600', color: C.charcoal },

  summaryRow: {
    flexDirection: 'row', alignItems: 'center',
    backgroundColor: C.paleGreen, borderRadius: 14,
    paddingVertical: 16,
  },
  summaryItem: { flex: 1, alignItems: 'center' },
  summaryNum:  { fontSize: 22, fontWeight: '800', color: C.deepGreen },
  summaryLbl:  { fontSize: 10, color: C.muted, fontWeight: '600', marginTop: 3, textAlign: 'center' },
  summaryDivider: { width: 1, height: 36, backgroundColor: C.border },
});