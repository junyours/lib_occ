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
  FlatList,
  Pressable,
} from 'react-native';
import AsyncStorage from '@react-native-async-storage/async-storage';
import * as ImagePicker from 'expo-image-picker';
import { Ionicons } from '@expo/vector-icons';
import { useRoute, RouteProp } from '@react-navigation/native';
import type { TabParamList } from '../navigation/AppNavigator';
import api from '../api/client';

const BASE_URL = 'http://192.168.1.81:8000';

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

// ── ID Types (same as RegisterScreen) ──────────────────────────
const ID_TYPES = [
  { value: 'philhealth',      label: 'PhilHealth ID' },
  { value: 'sss',             label: 'SSS ID' },
  { value: 'tin',             label: 'TIN ID' },
  { value: 'pagibig',         label: 'Pag-IBIG ID' },
  { value: 'drivers_license', label: "Driver's License" },
  { value: 'philid',          label: 'PhilID (National ID)' },
  { value: 'voter',           label: "Voter's ID" },
  { value: 'school_id',       label: 'School ID' },
];

type ProfileRouteProp = RouteProp<TabParamList, 'Profile'>;

/* ════════════════════════════════════════════════════════════════
   MODULE-LEVEL COMPONENTS
   These used to be defined *inside* ProfileScreen's function body.
   That meant every render created a brand-new function reference for
   each of them, so React treated them as a different component type
   on every keystroke (since typing updates state → re-render →
   ProfileScreen body runs again → new function objects) and remounted
   them — tearing down and rebuilding the TextInput (and the keyboard
   with it) after every single character. Defining them once, here,
   at module scope keeps their identity stable across renders, so
   React just updates props instead of unmounting/remounting.
════════════════════════════════════════════════════════════════ */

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

const PasswordInput = ({ label, value, onChange, show, onToggle, placeholder }: any) => (
  <View style={{ marginBottom: 14 }}>
    <Text style={s.fieldLabel}>{label}</Text>
    <View style={s.pwWrap}>
      <TextInput style={s.pwInput} secureTextEntry={!show} value={value} onChangeText={onChange} placeholder={placeholder} placeholderTextColor={C.muted} />
      <TouchableOpacity onPress={onToggle} style={s.pwEye}>
        <Ionicons name={show ? 'eye-off-outline' : 'eye-outline'} size={20} color={C.muted} />
      </TouchableOpacity>
    </View>
  </View>
);

type IdTypePickerModalProps = {
  visible: boolean;
  onClose: () => void;
  selectedIdType: string;
  onSelect: (value: string) => void;
};

const IdTypePickerModal = ({ visible, onClose, selectedIdType, onSelect }: IdTypePickerModalProps) => {
  const searchableItems = ID_TYPES.map(t => ({ label: t.label, value: t.value }));
  const [search, setSearch] = useState('');
  const filtered = search.trim()
    ? searchableItems.filter(i => i.label.toLowerCase().includes(search.toLowerCase()))
    : searchableItems;

  return (
    <Modal visible={visible} animationType="slide" transparent={false} onRequestClose={onClose}>
      <SafeAreaView style={{ flex: 1, backgroundColor: C.white }}>
        <View style={s.modalHeader}>
          <Text style={s.modalTitle}>Select ID Type</Text>
          <TouchableOpacity onPress={onClose} style={s.closeCircle}>
            <Ionicons name="close" size={20} color={C.deepGreen} />
          </TouchableOpacity>
        </View>
        <View style={{ paddingHorizontal: 16, paddingBottom: 10 }}>
          <TextInput
            style={s.searchInput}
            placeholder="Search ID types…"
            value={search}
            onChangeText={setSearch}
            clearButtonMode="while-editing"
          />
        </View>
        <FlatList
          data={filtered}
          keyExtractor={(item) => item.value}
          renderItem={({ item }) => (
            <TouchableOpacity
              style={[s.pickerItem, item.value === selectedIdType && s.pickerItemActive]}
              onPress={() => {
                onSelect(item.value);
                onClose();
              }}
            >
              <Text style={[s.pickerItemTxt, item.value === selectedIdType && { color: C.midGreen, fontWeight: '700' }]}>
                {item.label}
              </Text>
              {item.value === selectedIdType && <Ionicons name="checkmark" size={16} color={C.midGreen} />}
            </TouchableOpacity>
          )}
          ListEmptyComponent={<Text style={s.emptyTxt}>No results found</Text>}
        />
      </SafeAreaView>
    </Modal>
  );
};

type ResubmitFormProps = {
  isRejected: boolean;
  rejectionField: string | null;
  showResubmit: boolean;
  profile: any;
  newIdImage: any;
  onPickIdImage: () => void;
  selectedIdType: string;
  onOpenIdTypeModal: () => void;
  newFieldValue: string;
  onChangeFieldValue: (text: string) => void;
  onResubmit: () => void;
  resubmitLoading: boolean;
};

// Lives inside the View Details modal only — a rejected borrower's one
// path to fixing their account is: View Details → see field + reason →
// update that field → resubmit. There is no general-purpose edit here.
const ResubmitForm = ({
  isRejected,
  rejectionField,
  showResubmit,
  profile,
  newIdImage,
  onPickIdImage,
  selectedIdType,
  onOpenIdTypeModal,
  newFieldValue,
  onChangeFieldValue,
  onResubmit,
  resubmitLoading,
}: ResubmitFormProps) => {
  if (!(isRejected && rejectionField && showResubmit)) return null;
  return (
    <View style={s.resubmitSection}>
      <View style={s.resubmitHeader}>
        <Ionicons name="refresh-circle" size={20} color={C.amber} />
        <Text style={s.resubmitTitle}>Update Rejected Information</Text>
      </View>

      {rejectionField === 'id_image' ? (
        <View style={s.idImageSection}>
          <TouchableOpacity style={s.idImagePicker} onPress={onPickIdImage}>
            {newIdImage ? (
              <Image source={{ uri: newIdImage.uri }} style={s.idImagePreview} />
            ) : (
              <>
                <Ionicons name="camera-outline" size={28} color={C.muted} />
                <Text style={s.idImagePlaceholder}>Tap to select new ID image</Text>
              </>
            )}
          </TouchableOpacity>
          {profile.id_image_path && <Text style={s.idImageCurrent}>Current: {profile.id_image_path.split('/').pop()}</Text>}
        </View>
      ) : rejectionField === 'id_type' ? (
        <View style={s.fieldInputWrap}>
          <Text style={s.fieldLabel}>New ID Type</Text>
          <TouchableOpacity
            style={[s.fieldInput, { justifyContent: 'space-between', alignItems: 'center', flexDirection: 'row' }]}
            onPress={onOpenIdTypeModal}
          >
            <Text style={{ color: selectedIdType ? C.charcoal : C.muted }}>
              {selectedIdType ? ID_TYPES.find(t => t.value === selectedIdType)?.label || selectedIdType : 'Select ID Type'}
            </Text>
            <Ionicons name="chevron-down" size={18} color={C.muted} />
          </TouchableOpacity>
        </View>
      ) : (
        <View style={s.fieldInputWrap}>
          <Text style={s.fieldLabel}>New {rejectionField.replace('_', ' ')}</Text>
          <TextInput
            style={s.fieldInput}
            value={newFieldValue}
            onChangeText={onChangeFieldValue}
            placeholder={`Enter new ${rejectionField}`}
            placeholderTextColor={C.muted}
          />
        </View>
      )}

      <TouchableOpacity style={[s.resubmitBtn, resubmitLoading && { opacity: 0.6 }]} onPress={onResubmit} disabled={resubmitLoading}>
        {resubmitLoading
          ? <ActivityIndicator size="small" color={C.white} />
          : <><Ionicons name="send-outline" size={16} color={C.white} /><Text style={s.resubmitBtnTxt}>Resubmit for Review</Text></>
        }
      </TouchableOpacity>
    </View>
  );
};

type DetailsModalProps = {
  visible: boolean;
  onClose: () => void;
  isRejected: boolean;
  onStartEdit: () => void;
  profile: any;
  displayImage: any;
  fullName: string;
  rejectionReason: string | null;
  rejectionField: string | null;
  resubmitFormProps: Omit<ResubmitFormProps, 'isRejected' | 'rejectionField' | 'profile'>;
  showIdImageViewer: boolean;
  onOpenIdImageViewer: () => void;
  onCloseIdImageViewer: () => void;
  showIdTypeModal: boolean;
  onCloseIdTypeModal: () => void;
  selectedIdType: string;
  onSelectIdType: (value: string) => void;
};

const DetailsModal = ({
  visible,
  onClose,
  isRejected,
  onStartEdit,
  profile,
  displayImage,
  fullName,
  rejectionReason,
  rejectionField,
  resubmitFormProps,
  showIdImageViewer,
  onOpenIdImageViewer,
  onCloseIdImageViewer,
  showIdTypeModal,
  onCloseIdTypeModal,
  selectedIdType,
  onSelectIdType,
}: DetailsModalProps) => (
  <Modal visible={visible} animationType="slide" transparent={false} onRequestClose={onClose}>
    <SafeAreaView style={{ flex: 1, backgroundColor: C.bg }}>
      <StatusBar barStyle="dark-content" backgroundColor={C.bg} />
      <View style={s.modalHeader}>
        <Text style={s.modalTitle}>Borrower Details</Text>
        <View style={{ flexDirection: 'row', gap: 8 }}>
          {/* Rejected accounts can't jump into general editing — the
              only edit path while rejected is the resubmit form below,
              scoped to the single rejected field. */}
          {!isRejected && (
            <TouchableOpacity style={[s.headerBtn, { backgroundColor: C.lightGreen }]} onPress={onStartEdit}>
              <Ionicons name="pencil-outline" size={16} color={C.midGreen} />
              <Text style={[s.headerBtnTxt, { color: C.midGreen }]}>Edit</Text>
            </TouchableOpacity>
          )}
          <TouchableOpacity style={s.closeCircle} onPress={onClose}>
            <Ionicons name="close" size={20} color={C.deepGreen} />
          </TouchableOpacity>
        </View>
      </View>

      <ScrollView contentContainerStyle={{ padding: 20 }} showsVerticalScrollIndicator={false}>
        <View style={s.detailBanner}>
          <Image source={displayImage} style={s.detailAvatar} />
          <Text style={s.detailName}>{fullName}</Text>
          <View style={s.statusPill}>
            <View style={s.statusDot} />
            <Text style={s.statusTxt}>Active Borrower</Text>
          </View>
        </View>

        {isRejected && rejectionReason && (
          <View style={[s.rejectionBanner, { marginBottom: 14 }]}>
            <Ionicons name="alert-circle" size={18} color={C.red} />
            <View style={{ flex: 1 }}>
              <Text style={[s.rejectionTitle, { color: C.red }]}>Verification Rejected</Text>
              <Text style={[s.rejectionText, { color: C.red }]}>
                <Text style={{ fontWeight: '700' }}>Field:</Text> {rejectionField || 'N/A'}
              </Text>
              <Text style={[s.rejectionText, { color: C.red }]}>
                <Text style={{ fontWeight: '700' }}>Reason:</Text> {rejectionReason}
              </Text>
            </View>
          </View>
        )}

        {/* The one and only editing surface for a rejected borrower */}
        <ResubmitForm
          isRejected={isRejected}
          rejectionField={rejectionField}
          profile={profile}
          {...resubmitFormProps}
        />

        <View style={s.detailCard}>
          <Text style={s.detailCardTitle}>Personal Information</Text>
          <InfoRow icon="person-outline" label="First Name" value={profile.first_name} />
          <InfoRow icon="person-outline" label="Last Name" value={profile.last_name} />
          <InfoRow icon="person-outline" label="Middle Name" value={profile.middle_name} />
          <InfoRow icon="mail-outline" label="Email" value={profile.email} />
          <InfoRow icon="call-outline" label="Phone" value={profile.phone} />
          <InfoRow icon="male-female-outline" label="Gender" value={profile.gender} />
          <InfoRow icon="people-outline" label="Civil Status" value={profile.civil_status} />
          <InfoRow icon="calendar-outline" label="Member Since" value={profile.created_at ? new Date(profile.created_at).toLocaleDateString('en-US', { year:'numeric', month:'long', day:'numeric' }) : '—'} />
        </View>

        <View style={s.detailCard}>
        <Text style={s.detailCardTitle}>Identification</Text>
        <InfoRow icon="card-outline" label="ID Type" value={profile.id_type} />
        <InfoRow icon="document-outline" label="ID Number" value={profile.id_number} />

        <View style={{ marginTop: 8 }}>
          <Text style={s.infoLabel}>ID Image</Text>
          {profile.id_image_path ? (
            <TouchableOpacity activeOpacity={0.85} onPress={onOpenIdImageViewer}>
              <Image
                source={{ uri: `${BASE_URL}/storage/${profile.id_image_path}` }}
                style={s.idDetailImage}
                resizeMode="cover"
                onError={(e) => {
                  console.log('ID image failed to load:', e.nativeEvent);
                  // You can set a state here to show a fallback
                }}
              />
              <View style={s.idDetailImageOverlay}>
                <Ionicons name="expand-outline" size={12} color="#fff" />
                <Text style={s.idDetailImageOverlayTxt}>Tap to view full size</Text>
              </View>
            </TouchableOpacity>
          ) : (
            <View style={s.idDetailImagePlaceholder}>
              <Ionicons name="image-outline" size={24} color={C.muted} />
              <Text style={s.idDetailImagePlaceholderTxt}>No ID image uploaded</Text>
            </View>
          )}
        </View>
      </View>

        <View style={s.detailCard}>
          <Text style={s.detailCardTitle}>Address</Text>
          <InfoRow icon="globe-outline" label="Country" value={profile.country} />
          <InfoRow icon="location-outline" label="Province" value={profile.province} />
          <InfoRow icon="location-outline" label="City" value={profile.city} />
          <InfoRow icon="location-outline" label="Barangay" value={profile.barangay} />
          <InfoRow icon="map-outline" label="Street" value={profile.street} />
          <InfoRow icon="mail-open-outline" label="Postal Code" value={profile.postal_code} />
        </View>

        {(profile.active_loans !== undefined || profile.total_borrowed !== undefined) && (
          <View style={s.detailCard}>
            <Text style={s.detailCardTitle}>Borrowing Summary</Text>
            <View style={s.summaryRow}>
              <View style={s.summaryItem}><Text style={s.summaryNum}>{profile.active_loans ?? 0}</Text><Text style={s.summaryLbl}>Active Loans</Text></View>
              <View style={s.summaryDivider} />
              <View style={s.summaryItem}><Text style={s.summaryNum}>{profile.total_borrowed ?? 0}</Text><Text style={s.summaryLbl}>Total Borrowed</Text></View>
              <View style={s.summaryDivider} />
              <View style={s.summaryItem}><Text style={[s.summaryNum, { color: C.red }]}>{profile.overdue_loans ?? 0}</Text><Text style={s.summaryLbl}>Overdue</Text></View>
            </View>
          </View>
        )}
      </ScrollView>
    </SafeAreaView>

    {rejectionField === 'id_type' && (
      <IdTypePickerModal
        visible={showIdTypeModal}
        onClose={onCloseIdTypeModal}
        selectedIdType={selectedIdType}
        onSelect={onSelectIdType}
      />
    )}

    {profile.id_image_path && (
      <Modal
        visible={showIdImageViewer}
        animationType="fade"
        transparent
        onRequestClose={onCloseIdImageViewer}
      >
        <Pressable style={s.imageViewerBackdrop} onPress={onCloseIdImageViewer}>
          <TouchableOpacity style={s.imageViewerClose} onPress={onCloseIdImageViewer}>
            <Ionicons name="close" size={26} color="#fff" />
          </TouchableOpacity>
          <Image
            source={{ uri: `${BASE_URL}/storage/${profile.id_image_path}` }}
            style={s.imageViewerImg}
            resizeMode="contain"
          />
        </Pressable>
      </Modal>
    )}
  </Modal>
);

/* ════════════════════════════════════════════════════════════════
   MAIN SCREEN
════════════════════════════════════════════════════════════════ */

export default function ProfileScreen({ navigation }: any) {
  const route = useRoute<ProfileRouteProp>();
  const openResubmit = route.params?.openResubmit ?? false;

  const [profile, setProfile]               = useState<any>(null);
  const [loading, setLoading]               = useState(true);
  const [updating, setUpdating]             = useState(false);
  const [currentPassword, setCurrentPassword] = useState('');
  const [newPassword, setNewPassword]       = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [selectedImage, setSelectedImage]   = useState<any>(null);
  const [showDetails, setShowDetails]       = useState(false);
  // editMode only ever affects the "Personal Information" section
  // (first name, last name, phone) — nothing else on this screen is
  // gated by it. See the Personal Information sectionCard below.
  const [editMode, setEditMode]             = useState(false);

  // ── Rejection & Resubmit states ──
  const [rejectionField, setRejectionField] = useState<string | null>(null);
  const [rejectionReason, setRejectionReason] = useState<string | null>(null);
  const [resubmitLoading, setResubmitLoading] = useState(false);
  const [newIdImage, setNewIdImage]         = useState<any>(null);
  const [newFieldValue, setNewFieldValue]   = useState('');
  const [showResubmit, setShowResubmit]     = useState(false);

  // ── ID Type picker ──
  const [selectedIdType, setSelectedIdType] = useState('');
  const [showIdTypeModal, setShowIdTypeModal] = useState(false);

  // Full-screen viewer for the borrower's submitted ID image, opened from
  // the Identification card in View Details.
  const [showIdImageViewer, setShowIdImageViewer] = useState(false);

  // password visibility
  const [showCurrent, setShowCurrent] = useState(false);
  const [showNew, setShowNew]         = useState(false);
  const [showConfirm, setShowConfirm] = useState(false);

  // When this screen is opened with { openResubmit: true } (e.g. from the
  // Home screen banner or a rejection notification), jump straight into
  // View Details — that's now the only place a rejected borrower can see
  // the rejected field/reason and resubmit, so there's nothing useful to
  // show on the base screen in that case.
  useEffect(() => {
    if (openResubmit && showResubmit) {
      setShowDetails(true);
    }
  }, [openResubmit, showResubmit]);

  useEffect(() => { fetchProfile(); }, []);

  const fetchProfile = async () => {
    setLoading(true);
    try {
      const res = await api.get('/borrower/profile');
      setProfile(res.data);
      setRejectionField(res.data.rejection_field || null);
      setRejectionReason(res.data.rejection_reason || null);
      // Pre-fill ID type if that's the rejected field
      if (res.data.id_type) setSelectedIdType(res.data.id_type);
      setShowResubmit(res.data.verification_status === 'rejected');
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

  // ── Resubmit handlers ──
  const pickIdImage = async () => {
    const perm = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!perm.granted) { Alert.alert('Permission required', 'Please allow gallery access'); return; }
    const result = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: ImagePicker.MediaTypeOptions.Images,
      quality: 0.8, allowsEditing: true, aspect: [3, 2],
    });
    if (!result.canceled && result.assets[0]) setNewIdImage(result.assets[0]);
  };

  const handleResubmit = async () => {
    if (!profile || !rejectionField) {
      Alert.alert('Error', 'No rejected field to resubmit.');
      return;
    }

    if (rejectionField === 'id_image') {
      if (!newIdImage) {
        Alert.alert('Error', 'Please select a new valid ID image.');
        return;
      }
    } else if (rejectionField === 'id_type') {
      if (!selectedIdType) {
        Alert.alert('Error', 'Please select an ID type.');
        return;
      }
    } else {
      if (!newFieldValue.trim()) {
        Alert.alert('Error', 'Please provide the updated value.');
        return;
      }
    }

    setResubmitLoading(true);
    try {
      const formData = new FormData();
      if (rejectionField === 'id_image') {
        const uri = newIdImage.uri;
        const ext = uri.split('.').pop() ?? 'jpg';
        const mimeType = newIdImage.mimeType ?? `image/${ext}`;
        formData.append('id_image', { uri, name: `id_image.${ext}`, type: mimeType } as any);
      } else {
        const valueToSend = rejectionField === 'id_type' ? selectedIdType : newFieldValue.trim();
        formData.append('value', valueToSend);
      }

      await api.post('/borrower/resubmit-verification', formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
      });

      Alert.alert('Success', 'Verification resubmitted. Please wait for admin review.');
      setNewIdImage(null);
      setNewFieldValue('');
      setShowResubmit(false);
      setShowDetails(false);
      fetchProfile();
    } catch (error: any) {
      const msg = error.response?.data?.message || 'Resubmission failed. Please try again.';
      Alert.alert('Error', msg);
    } finally {
      setResubmitLoading(false);
    }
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

  const isRejected = profile.verification_status === 'rejected';

  // ── Main render ───────────────────────────────────────────────
  return (
    <SafeAreaView style={{ flex: 1, backgroundColor: C.bg }}>
      <StatusBar barStyle="light-content" backgroundColor={C.deepGreen} />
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
          <View style={s.avatarWrap}>
            <Image source={displayImage} style={s.avatar} />
            <TouchableOpacity style={s.cameraBadge} onPress={pickProfileImage} disabled={updating || isRejected}>
              <Ionicons name="camera" size={14} color={C.white} />
            </TouchableOpacity>
          </View>
          <Text style={s.profileName}>{fullName}</Text>
          <Text style={s.profileEmail}>{profile.email}</Text>

          {isRejected ? (
            // Rejected borrowers can't edit directly from here — route them
            // to View Details, the only place that shows the rejected
            // field/reason and lets them resubmit.
            <TouchableOpacity style={s.viewDetailsPromptBtn} onPress={() => setShowDetails(true)}>
              <Ionicons name="alert-circle-outline" size={14} color={C.red} />
              <Text style={s.viewDetailsPromptTxt}>Verification rejected — open View Details to fix and resubmit</Text>
            </TouchableOpacity>
          ) : (
            <TouchableOpacity style={[s.editToggleBtn, editMode && { backgroundColor: C.paleGreen, borderColor: C.midGreen }]} onPress={() => setEditMode(!editMode)}>
              <Ionicons name={editMode ? 'close-outline' : 'pencil-outline'} size={15} color={editMode ? C.midGreen : C.deepGreen} />
              <Text style={[s.editToggleTxt, editMode && { color: C.midGreen }]}>{editMode ? 'Cancel Edit' : 'Edit Profile'}</Text>
            </TouchableOpacity>
          )}
        </View>

        {/* Personal Information — the only section editMode ever unlocks */}
        <View style={s.sectionCard}>
          <View style={s.sectionHead}>
            <Ionicons name="person-circle-outline" size={18} color={C.midGreen} />
            <Text style={s.sectionTitle}>Personal Information</Text>
          </View>
          <View style={s.fieldRow}>
            <View style={{ flex: 1, marginRight: 8 }}>
              <Text style={s.fieldLabel}>First Name</Text>
              <TextInput style={[s.fieldInput, !editMode && s.fieldReadonly]} value={profile.first_name} onChangeText={text => setProfile({ ...profile, first_name: text })} editable={editMode} placeholderTextColor={C.muted} />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={s.fieldLabel}>Last Name</Text>
              <TextInput style={[s.fieldInput, !editMode && s.fieldReadonly]} value={profile.last_name} onChangeText={text => setProfile({ ...profile, last_name: text })} editable={editMode} placeholderTextColor={C.muted} />
            </View>
          </View>
          <Text style={s.fieldLabel}>Email Address</Text>
          <View style={s.readonlyField}>
            <Ionicons name="mail-outline" size={15} color={C.muted} />
            <Text style={s.readonlyTxt}>{profile.email}</Text>
            <View style={s.lockedBadge}><Ionicons name="lock-closed" size={10} color={C.muted} /></View>
          </View>
          <Text style={s.fieldLabel}>Phone Number</Text>
          <TextInput style={[s.fieldInput, !editMode && s.fieldReadonly]} value={profile.phone} onChangeText={text => setProfile({ ...profile, phone: text })} editable={editMode} keyboardType="phone-pad" placeholderTextColor={C.muted} />
          {editMode && (
            <TouchableOpacity style={s.saveBtn} onPress={handleUpdateProfile} disabled={updating}>
              {updating ? <ActivityIndicator size="small" color={C.white} /> : <><Ionicons name="checkmark-circle-outline" size={18} color={C.white} /><Text style={s.saveBtnTxt}>Save Changes</Text></>}
            </TouchableOpacity>
          )}
        </View>

        {/* Change password (unchanged, independent of editMode) */}
        <View style={s.sectionCard}>
          <View style={s.sectionHead}>
            <Ionicons name="lock-closed-outline" size={18} color={C.midGreen} />
            <Text style={s.sectionTitle}>Change Password</Text>
          </View>
          <PasswordInput label="Current Password" value={currentPassword} onChange={setCurrentPassword} show={showCurrent} onToggle={() => setShowCurrent(!showCurrent)} placeholder="Enter current password" />
          <PasswordInput label="New Password" value={newPassword} onChange={setNewPassword} show={showNew} onToggle={() => setShowNew(!showNew)} placeholder="Enter new password" />
          <PasswordInput label="Confirm New Password" value={confirmPassword} onChange={setConfirmPassword} show={showConfirm} onToggle={() => setShowConfirm(!showConfirm)} placeholder="Confirm new password" />
          <TouchableOpacity style={s.changePwBtn} onPress={handleChangePassword} disabled={updating}>
            {updating ? <ActivityIndicator size="small" color={C.white} /> : <><Ionicons name="key-outline" size={16} color={C.white} /><Text style={s.changePwTxt}>Update Password</Text></>}
          </TouchableOpacity>
        </View>

        <TouchableOpacity style={s.logoutBtn} onPress={handleLogout}>
          <Ionicons name="log-out-outline" size={18} color={C.red} />
          <Text style={s.logoutTxt}>Log Out</Text>
        </TouchableOpacity>
      </ScrollView>

      <DetailsModal
        visible={showDetails}
        onClose={() => setShowDetails(false)}
        isRejected={isRejected}
        onStartEdit={() => { setShowDetails(false); setEditMode(true); }}
        profile={profile}
        displayImage={displayImage}
        fullName={fullName}
        rejectionReason={rejectionReason}
        rejectionField={rejectionField}
        resubmitFormProps={{
          showResubmit,
          newIdImage,
          onPickIdImage: pickIdImage,
          selectedIdType,
          onOpenIdTypeModal: () => setShowIdTypeModal(true),
          newFieldValue,
          onChangeFieldValue: setNewFieldValue,
          onResubmit: handleResubmit,
          resubmitLoading,
        }}
        showIdImageViewer={showIdImageViewer}
        onOpenIdImageViewer={() => setShowIdImageViewer(true)}
        onCloseIdImageViewer={() => setShowIdImageViewer(false)}
        showIdTypeModal={showIdTypeModal}
        onCloseIdTypeModal={() => setShowIdTypeModal(false)}
        selectedIdType={selectedIdType}
        onSelectIdType={setSelectedIdType}
      />
    </SafeAreaView>
  );
}

// ── Styles ────────────────────────────────────────────────────────
const s = StyleSheet.create({
  centered: { flex: 1, justifyContent: 'center', alignItems: 'center', backgroundColor: C.bg },
  errorText: { fontSize: 16, color: C.red, marginTop: 12, fontWeight: '600' },
  retryBtn: { marginTop: 14, backgroundColor: C.lightGreen, borderRadius: 10, paddingHorizontal: 24, paddingVertical: 10 },
  retryTxt: { color: C.midGreen, fontWeight: '700', fontSize: 14 },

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
  // Shown instead of the Edit button when the account is rejected —
  // routes the borrower to View Details rather than letting them edit here.
  viewDetailsPromptBtn: {
    flexDirection: 'row', alignItems: 'center', gap: 6,
    borderWidth: 1.5, borderColor: '#fecaca', borderRadius: 10,
    paddingHorizontal: 14, paddingVertical: 9,
    backgroundColor: '#fef2f2', maxWidth: '100%',
  },
  viewDetailsPromptTxt: { fontSize: 12, fontWeight: '700', color: C.red, flexShrink: 1 },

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

  logoutBtn: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8,
    borderWidth: 1.5, borderColor: '#fecaca', borderRadius: 14,
    paddingVertical: 14, backgroundColor: '#fff5f5', marginTop: 4,
  },
  logoutTxt: { color: C.red, fontSize: 14, fontWeight: '800' },

  modalHeader: {
    flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center',
    paddingHorizontal: 20, paddingVertical: 14,
    borderBottomWidth: 1, borderBottomColor: C.border,
    backgroundColor: C.white,
  },
  modalTitle: { fontSize: 19, fontWeight: '800', color: C.deepGreen },
  closeCircle: {
    width: 34, height: 34, borderRadius: 10,
    backgroundColor: C.paleGreen, alignItems: 'center', justifyContent: 'center',
  },
  headerBtn: {
  flexDirection: 'row',
  alignItems: 'center',
  gap: 5,
  paddingHorizontal: 12,
  paddingVertical: 7,
  borderRadius: 9,
  },
  headerBtnTxt: {
    fontSize: 13,
    fontWeight: '700',
  },
  searchInput: {
    borderWidth: 1.5, borderColor: C.border, borderRadius: 10,
    padding: 10, fontSize: 14, backgroundColor: C.paleGreen,
  },
  pickerItem: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between',
    paddingHorizontal: 20, paddingVertical: 14,
    borderBottomWidth: 1, borderBottomColor: C.border,
  },
  pickerItemActive: { backgroundColor: C.paleGreen, borderRadius: 8 },
  pickerItemTxt: { fontSize: 15, color: C.charcoal },
  emptyTxt: { textAlign: 'center', color: C.muted, marginTop: 20 },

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

  rejectionBanner: {
    flexDirection: 'row', alignItems: 'flex-start', gap: 10,
    backgroundColor: '#fef2f2',
    borderWidth: 1,
    borderColor: '#fecaca',
    borderRadius: 12,
    padding: 14,
    marginBottom: 16,
  },
  rejectionTitle: { fontSize: 13, fontWeight: '800', marginBottom: 2 },
  rejectionText: { fontSize: 12, lineHeight: 18 },

  resubmitSection: {
    backgroundColor: C.white,
    borderRadius: 18,
    padding: 16,
    marginBottom: 16,
    borderWidth: 1,
    borderColor: C.border,
    shadowColor: C.deepGreen,
    shadowOpacity: 0.05,
    shadowRadius: 8,
    shadowOffset: { width: 0, height: 2 },
    elevation: 3,
  },
  resubmitHeader: {
    flexDirection: 'row', alignItems: 'center', gap: 8, marginBottom: 10,
  },
  resubmitTitle: { fontSize: 15, fontWeight: '800', color: C.charcoal },
  resubmitField: { fontSize: 13, color: C.muted, marginBottom: 4 },
  resubmitReason: { fontSize: 13, color: C.muted, marginBottom: 12 },
  idImageSection: { alignItems: 'center', marginBottom: 12 },
  idImagePicker: {
    width: '100%', height: 140,
    borderRadius: 12, borderWidth: 1.5, borderColor: C.border, borderStyle: 'dashed',
    backgroundColor: C.paleGreen,
    alignItems: 'center', justifyContent: 'center',
    overflow: 'hidden',
  },
  idImagePreview: { width: '100%', height: '100%', resizeMode: 'cover' },
  idImagePlaceholder: { marginTop: 6, fontSize: 13, color: C.muted },
  idImageCurrent: { fontSize: 11, color: C.muted, marginTop: 4 },
  fieldInputWrap: { marginBottom: 12 },
  resubmitBtn: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8,
    backgroundColor: C.midGreen, borderRadius: 12,
    paddingVertical: 13,
  },
  resubmitBtnTxt: { color: C.white, fontSize: 14, fontWeight: '700' },

  // ID image shown in the Identification card
  idDetailImagePlaceholder: {
  width: '100%',
  height: 160,
  borderRadius: 12,
  backgroundColor: C.paleGreen,
  borderWidth: 1,
  borderColor: C.border,
  alignItems: 'center',
  justifyContent: 'center',
  },
  idDetailImagePlaceholderTxt: {
    marginTop: 6,
    fontSize: 13,
    color: C.muted,
  },

  idDetailImage: {
    width: '100%', height: 160,
    borderRadius: 12, backgroundColor: C.paleGreen,
    borderWidth: 1, borderColor: C.border,
  },
  idDetailImageOverlay: {
    position: 'absolute', bottom: 8, right: 8,
    flexDirection: 'row', alignItems: 'center', gap: 4,
    backgroundColor: 'rgba(15,76,42,0.75)', borderRadius: 99,
    paddingHorizontal: 9, paddingVertical: 5,
  },
  idDetailImageOverlayTxt: { color: '#fff', fontSize: 10, fontWeight: '700' },

  // Full-screen ID image viewer
  imageViewerBackdrop: {
    flex: 1, backgroundColor: 'rgba(0,0,0,0.92)',
    alignItems: 'center', justifyContent: 'center',
  },
  imageViewerClose: {
    position: 'absolute', top: 50, right: 20, zIndex: 1,
    width: 40, height: 40, borderRadius: 20,
    backgroundColor: 'rgba(255,255,255,0.15)',
    alignItems: 'center', justifyContent: 'center',
  },
  imageViewerImg: { width: '100%', height: '80%' },
});