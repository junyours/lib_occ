import React, { useState, useEffect, useCallback, useRef } from 'react';
import {
  View,
  Text,
  TextInput,
  TouchableOpacity,
  StyleSheet,
  Alert,
  ActivityIndicator,
  Image,
  KeyboardAvoidingView,
  Platform,
  ScrollView,
  Modal,
  FlatList,
  Pressable,
} from 'react-native';
import { LinearGradient } from 'expo-linear-gradient';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { RootStackParamList } from '../navigation/types';
import { Picker } from '@react-native-picker/picker';
import * as ImagePicker from 'expo-image-picker';
import { Ionicons } from '@expo/vector-icons';
import api from '../api/client';
import { BASE_URL } from '../api/config';
// import Logo from '../../assets/icon.png';

type Country = { iso2: string; name: string };
type State   = { name: string };
type City    = { name: string };

type RegisterScreenProps = {
  navigation: NativeStackNavigationProp<RootStackParamList, 'Register'>;
};

const PH_ISO2   = 'PH';
const PSGC_BASE = 'https://psgc.gitlab.io/api';

const isoToFlag = (iso2: string): string => { 
  if (!iso2 || iso2.length !== 2) return '🌐';
  return iso2
    .toUpperCase()
    .split('')
    .map(c => String.fromCodePoint(0x1F1E6 - 65 + c.charCodeAt(0)))
    .join('');
};

// ─── PickerModal ──────────────────────────────────────────────────────────────
type PickerModalProps = {
  visible:  boolean;
  title:    string;
  items:    { label: string; value: string }[];
  onSelect: (value: string) => void;
  onClose:  () => void;
};

function PickerModal({ visible, title, items, onSelect, onClose }: PickerModalProps) {
  const [search, setSearch] = useState('');

  useEffect(() => {
    if (!visible) setSearch('');
  }, [visible]);

  const filtered = search.trim()
    ? items.filter(i => i.label.toLowerCase().includes(search.toLowerCase()))
    : items;

  const handlePick = useCallback((value: string) => {
    onSelect(value);
    onClose();
  }, [onSelect, onClose]);

  return (
    <Modal
      visible={visible}
      animationType="slide"
      onRequestClose={onClose}
      statusBarTranslucent
    >
      <View style={{ flex: 1, backgroundColor: '#fff' }}>
        <View style={mStyle.header}>
          <Text style={mStyle.title}>{title}</Text>
          <TouchableOpacity onPress={onClose} hitSlop={{ top: 10, bottom: 10, left: 10, right: 10 }}>
            <Text style={mStyle.close}>✕</Text>
          </TouchableOpacity>
        </View>
        <View style={mStyle.searchBox}>
          <TextInput
            style={mStyle.search}
            placeholder="Search…"
            value={search}
            onChangeText={setSearch}
            clearButtonMode="while-editing"
            autoCorrect={false}
          />
        </View>
        <FlatList
          data={filtered}
          keyExtractor={(item, idx) => `${item.value}__${idx}`}
          keyboardShouldPersistTaps="always"
          initialNumToRender={20}
          maxToRenderPerBatch={30}
          windowSize={10}
          renderItem={({ item }) => (
            <Pressable
              style={({ pressed }) => [mStyle.item, pressed && { backgroundColor: '#eff6ff' }]}
              onPress={() => handlePick(item.value)}
            >
              <Text style={mStyle.itemText}>{item.label}</Text>
            </Pressable>
          )}
          ListEmptyComponent={<Text style={mStyle.empty}>No results found</Text>}
        />
      </View>
    </Modal>
  );
}

const mStyle = StyleSheet.create({
  header:    { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', padding: 16, borderBottomWidth: 1, borderColor: '#e2e8f0' },
  title:     { fontSize: 16, fontWeight: 'bold', color: '#1e293b' },
  close:     { fontSize: 20, color: '#64748b', paddingHorizontal: 8 },
  searchBox: { padding: 12, borderBottomWidth: 1, borderColor: '#e2e8f0' },
  search:    { borderWidth: 1, borderColor: '#e2e8f0', borderRadius: 10, padding: 10, fontSize: 14, backgroundColor: '#f8fafc' },
  item:      { paddingVertical: 14, paddingHorizontal: 20, borderBottomWidth: 1, borderColor: '#f1f5f9' },
  itemText:  { fontSize: 15, color: '#1e293b' },
  empty:     { textAlign: 'center', color: '#94a3b8', marginTop: 32, fontSize: 14 },
});

// ─── SelectButton ─────────────────────────────────────────────────────────────
function SelectButton({ label, placeholder, onPress, disabled = false }:
  { label: string; placeholder: string; onPress: () => void; disabled?: boolean }) {
  return (
    <TouchableOpacity
      style={[
        styles.input,
        { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
        disabled && { backgroundColor: '#f8fafc', opacity: 0.6 },
      ]}
      onPress={onPress}
      disabled={disabled}
      activeOpacity={0.7}
    >
      <Text style={{ color: label ? '#0f172a' : '#94a3b8', flex: 1 }}>
        {label || placeholder}
      </Text>
      <Text style={{ color: '#94a3b8', fontSize: 12 }}>▼</Text>
    </TouchableOpacity>
  );
}

// ─── LoadingRow ───────────────────────────────────────────────────────────────
function LoadingRow({ label }: { label: string }) {
  return (
    <View style={[styles.input, { flexDirection: 'row', alignItems: 'center', gap: 10 }]}>
      <ActivityIndicator size="small" color="#1e3a8a" />
      <Text style={{ color: '#94a3b8' }}>{label}</Text>
    </View>
  );
}

// ─── Main Screen ──────────────────────────────────────────────────────────────
export default function RegisterScreen({ navigation }: RegisterScreenProps) {
  const [firstName, setFirstName]               = useState('');
  const [lastName, setLastName]                 = useState('');
  const [middleName, setMiddleName]             = useState('');
  const [email, setEmail]                       = useState('');
  const [phone, setPhone]                       = useState('');
  const [idType, setIdType]                     = useState('');
  const [idNumber, setIdNumber]                 = useState('');
  const [gender, setGender]                     = useState('');
  const [civilStatus, setCivilStatus]           = useState('');
  const [idImage, setIdImage]                   = useState<ImagePicker.ImagePickerAsset | null>(null);
  const [password, setPassword]                 = useState('');
  const [confirmPassword, setConfirmPassword]   = useState('');
  const [loading, setLoading]                   = useState(false);
  ///logo global
  const [logoUrl, setLogoUrl] = useState<string | null>(null);

  // ── Password visibility toggles ──
  const [showPassword, setShowPassword]         = useState(false);
  const [showConfirmPassword, setShowConfirmPassword] = useState(false);

  const [countries, setCountries]               = useState<Country[]>([]);
  const countriesRef                            = useRef<Country[]>([]);
  const [selectedCountry, setSelectedCountry]   = useState('');
  const [selectedCountryName, setSelectedCountryName] = useState('');
  const [loadingCountries, setLoadingCountries] = useState(true);

  const [states, setStates]                     = useState<State[]>([]);
  const [cities, setCities]                     = useState<City[]>([]);
  const [selectedState, setSelectedState]       = useState('');
  const [selectedCity, setSelectedCity]         = useState('');
  const [loadingStates, setLoadingStates]       = useState(false);
  const [loadingCities, setLoadingCities]       = useState(false);
  const [district, setDistrict]                 = useState('');

  const [phProvinces, setPhProvinces]           = useState<{ code: string; name: string }[]>([]);
  const [phCities, setPhCities]                 = useState<{ code: string; name: string }[]>([]);
  const [phBarangays, setPhBarangays]           = useState<{ code: string; name: string }[]>([]);
  const [selectedPhProvince, setSelectedPhProvince]             = useState('');
  const [selectedPhProvinceName, setSelectedPhProvinceName]     = useState('');
  const [selectedPhCity, setSelectedPhCity]                     = useState('');
  const [selectedPhCityName, setSelectedPhCityName]             = useState('');
  const [selectedPhBarangay, setSelectedPhBarangay]             = useState('');
  const [loadingPhProvinces, setLoadingPhProvinces]             = useState(false);
  const [loadingPhCities, setLoadingPhCities]                   = useState(false);
  const [loadingPhBarangays, setLoadingPhBarangays]             = useState(false);

  const [street, setStreet]         = useState('');
  const [postalCode, setPostalCode] = useState('');

  const [showCountryModal,    setShowCountryModal]    = useState(false);
  const [showStateModal,      setShowStateModal]      = useState(false);
  const [showCityModal,       setShowCityModal]       = useState(false);
  const [showPhProvinceModal, setShowPhProvinceModal] = useState(false);
  const [showPhCityModal,     setShowPhCityModal]     = useState(false);
  const [showPhBarangayModal, setShowPhBarangayModal] = useState(false);

  const isPhilippines = selectedCountry === PH_ISO2;

  useEffect(() => { fetchCountries(); }, []);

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

  const fetchCountries = async () => {
    setLoadingCountries(true);
    try {
      const res  = await fetch('https://countriesnow.space/api/v0.1/countries/iso');
      const data = await res.json();
      if (!data.error && Array.isArray(data.data)) {
        const sorted: Country[] = [...data.data]
          .map((c: any) => ({ name: c.name, iso2: c.Iso2 }))
          .sort((a, b) => a.name.localeCompare(b.name));
        setCountries(sorted);
        countriesRef.current = sorted;
      } else {
        Alert.alert('Error', 'Failed to load countries.');
      }
    } catch {
      Alert.alert('Error', 'Network error loading countries.');
    } finally {
      setLoadingCountries(false);
    }
  };

  const fetchStates = async (iso2: string) => {
    setLoadingStates(true);
    setStates([]); setCities([]);
    setSelectedState(''); setSelectedCity('');
    try {
      const res  = await fetch('https://countriesnow.space/api/v0.1/countries/states', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ iso2 }),
      });
      const data = await res.json();
      if (!data.error && Array.isArray(data.data?.states) && data.data.states.length > 0) {
        setStates([...data.data.states].sort((a: State, b: State) => a.name.localeCompare(b.name)));
      }
    } catch {
      Alert.alert('Error', 'Failed to load states/provinces.');
    } finally {
      setLoadingStates(false);
    }
  };

  const fetchCities = async (iso2: string, stateName: string) => {
    setLoadingCities(true);
    setCities([]); setSelectedCity('');
    try {
      const res  = await fetch('https://countriesnow.space/api/v0.1/countries/state/cities', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ iso2, state: stateName }),
      });
      const data = await res.json();
      if (!data.error && Array.isArray(data.data) && data.data.length > 0) {
        setCities([...data.data].sort().map((c: string) => ({ name: c })));
      }
    } catch {
      Alert.alert('Error', 'Failed to load cities.');
    } finally {
      setLoadingCities(false);
    }
  };

  const fetchPhProvinces = async () => {
    setLoadingPhProvinces(true);
    setPhProvinces([]); setPhCities([]); setPhBarangays([]);
    setSelectedPhProvince(''); setSelectedPhProvinceName('');
    setSelectedPhCity(''); setSelectedPhCityName('');
    setSelectedPhBarangay('');
    try {
      const res  = await fetch(`${PSGC_BASE}/provinces/`);
      const data = await res.json();
      if (Array.isArray(data)) {
        const provinces = [...data]
          .map((p: any) => ({ code: String(p.code), name: p.name }))
          .sort((a, b) => a.name.localeCompare(b.name));
        phProvincesRef.current = provinces;
        setPhProvinces(provinces);
      }
    } catch {
      Alert.alert('Error', 'Failed to load PH provinces.');
    } finally {
      setLoadingPhProvinces(false);
    }
  };

  const fetchPhCities = async (provinceCode: string) => {
    setLoadingPhCities(true);
    setPhCities([]); setPhBarangays([]);
    setSelectedPhCity(''); setSelectedPhCityName('');
    setSelectedPhBarangay('');
    try {
      const res  = await fetch(`${PSGC_BASE}/provinces/${provinceCode}/cities-municipalities/`);
      const data = await res.json();
      if (Array.isArray(data)) {
        const cities = [...data]
          .map((c: any) => ({ code: String(c.code), name: c.name }))
          .sort((a, b) => a.name.localeCompare(b.name));
        phCitiesRef.current = cities;
        setPhCities(cities);
      }
    } catch {
      Alert.alert('Error', 'Failed to load cities/municipalities.');
    } finally {
      setLoadingPhCities(false);
    }
  };

  const fetchPhBarangays = async (cityCode: string) => {
    setLoadingPhBarangays(true);
    setPhBarangays([]); setSelectedPhBarangay('');
    try {
      const res  = await fetch(`${PSGC_BASE}/cities-municipalities/${cityCode}/barangays/`);
      const data = await res.json();
      if (Array.isArray(data)) {
        setPhBarangays(
          [...data].map((b: any) => ({ code: String(b.code), name: b.name }))
                   .sort((a, b) => a.name.localeCompare(b.name))
        );
      }
    } catch {
      Alert.alert('Error', 'Failed to load barangays.');
    } finally {
      setLoadingPhBarangays(false);
    }
  };

  const selectedCountryRef = useRef('');
  useEffect(() => { selectedCountryRef.current = selectedCountry; }, [selectedCountry]);

  const phProvincesRef = useRef<{ code: string; name: string }[]>([]);
  const phCitiesRef    = useRef<{ code: string; name: string }[]>([]);

  const handleCountrySelect = useCallback((iso2: string) => {
    const country = countriesRef.current.find(c => c.iso2 === iso2);
    if (!country) return;
    setSelectedCountry(iso2);
    setSelectedCountryName(country.name);
    setSelectedState(''); setSelectedCity('');
    setStates([]); setCities([]);
    setSelectedPhProvince(''); setSelectedPhProvinceName('');
    setSelectedPhCity(''); setSelectedPhCityName('');
    setSelectedPhBarangay('');
    setPhProvinces([]); setPhCities([]); setPhBarangays([]);
    setDistrict('');
    if (iso2 === PH_ISO2) {
      fetchPhProvinces();
    } else {
      fetchStates(iso2);
    }
  }, []);

  const handleStateSelect = useCallback((name: string) => {
    setSelectedState(name);
    setSelectedCity('');
    setCities([]);
    if (name && selectedCountryRef.current) {
      fetchCities(selectedCountryRef.current, name);
    }
  }, []);

  const handlePhProvinceSelect = useCallback((code: string) => {
    const prov = phProvincesRef.current.find(p => p.code === code);
    setSelectedPhProvince(code);
    setSelectedPhProvinceName(prov?.name ?? code);
    fetchPhCities(code);
  }, []);

  const handlePhCitySelect = useCallback((code: string) => {
    const city = phCitiesRef.current.find(c => c.code === code);
    setSelectedPhCity(code);
    setSelectedPhCityName(city?.name ?? code);
    fetchPhBarangays(code);
  }, []);

  const handlePhBarangaySelect = useCallback((name: string) => {
    setSelectedPhBarangay(name);
  }, []);

  const handleGlobalCitySelect = useCallback((name: string) => {
    setSelectedCity(name);
  }, []);

  const openCamera = async () => {
    const { status } = await ImagePicker.requestCameraPermissionsAsync();
    if (status !== 'granted') { Alert.alert('Permission required', 'Please allow camera access.'); return; }
    const result = await ImagePicker.launchCameraAsync({ mediaTypes: ['images'], allowsEditing: true, quality: 0.8 });
    if (!result.canceled && result.assets.length > 0) setIdImage(result.assets[0]);
  };

  const pickFromGallery = async () => {
    const { status } = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (status !== 'granted') { Alert.alert('Permission required', 'Please allow photo library access.'); return; }
    const result = await ImagePicker.launchImageLibraryAsync({ mediaTypes: ['images'], allowsEditing: true, quality: 0.8 });
    if (!result.canceled && result.assets.length > 0) setIdImage(result.assets[0]);
  };

  const pickIdImage = () => {
    Alert.alert('Add Valid ID Photo', 'Choose how you want to add your valid ID.', [
      { text: '📷 Capture Photo',        onPress: openCamera },
      { text: '🖼️ Upload from Gallery', onPress: pickFromGallery },
      { text: 'Cancel', style: 'cancel' },
    ]);
  };

  const handleRegister = async () => {
    const rawPhone = phone.replace(/-/g, '');
    if (!firstName || !lastName || !email || !password) { Alert.alert('Error', 'Please fill in all required fields.'); return; }
    if (rawPhone.length !== 11 || !/^09\d{9}$/.test(rawPhone)) { Alert.alert('Error', 'Enter a valid PH number (e.g. 09123456789).'); return; }
    if (password !== confirmPassword) { Alert.alert('Error', 'Passwords do not match.'); return; }
    if (!gender) { Alert.alert('Error', 'Please select your gender.'); return; }
    if (!civilStatus) { Alert.alert('Error', 'Please select your civil status.'); return; }
    if (!idType || !idNumber) { Alert.alert('Error', 'Please fill in your valid ID info.'); return; }
    if (!idImage) { Alert.alert('Error', 'Please upload a photo of your valid ID.'); return; }
    if (!selectedCountry) { Alert.alert('Error', 'Please select a country.'); return; }
    if (isPhilippines) {
      if (!selectedPhProvince || !selectedPhCity || !selectedPhBarangay) { Alert.alert('Error', 'Please complete your PH address.'); return; }
    } else {
      if (!selectedState || !selectedCity) { Alert.alert('Error', 'Please complete your address.'); return; }
    }

    setLoading(true);
    try {
      const formData = new FormData();
      formData.append('first_name',            firstName);
      formData.append('last_name',             lastName);
      formData.append('middle_name',           middleName);
      formData.append('email',                 email);
      formData.append('phone',                 rawPhone);
      formData.append('gender',                gender);
      formData.append('civil_status',          civilStatus);
      formData.append('id_type',               idType);
      formData.append('id_number',             idNumber);
      formData.append('country',               selectedCountryName);
      formData.append('province',              isPhilippines ? selectedPhProvinceName : selectedState);
      formData.append('city',                  isPhilippines ? selectedPhCityName    : selectedCity);
      formData.append('barangay',              isPhilippines ? selectedPhBarangay    : district);
      formData.append('street',                street);
      formData.append('postal_code',           postalCode);
      formData.append('password',              password);
      formData.append('password_confirmation', confirmPassword);
      const uri      = idImage.uri;
      const ext      = uri.split('.').pop() ?? 'jpg';
      const mimeType = idImage.mimeType ?? `image/${ext}`;
      formData.append('id_image', { uri, name: `id_image.${ext}`, type: mimeType } as any);

      await api.post('/borrower/register', formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
      });

      Alert.alert('Success', 'OTP sent to your email.');
      navigation.navigate('OtpVerification', { email });
    } catch (error: any) {
      const errData = error.response?.data;
      const message = errData?.errors
        ? Object.values(errData.errors).flat().join('\n')
        : errData?.message ?? 'Something went wrong. Please try again.';
      Alert.alert('Registration Failed', message);
    } finally {
      setLoading(false);
    }
  };

  const countryItems    = countries.map(c => ({ label: `${isoToFlag(c.iso2)}  ${c.name}`, value: c.iso2 }));
  const stateItems      = states.map(s => ({ label: s.name, value: s.name }));
  const cityItems       = cities.map(c => ({ label: c.name, value: c.name }));
  const phProvinceItems = phProvinces.map(p => ({ label: p.name, value: p.code }));
  const phCityItems     = phCities.map(c => ({ label: c.name, value: c.code }));
  const phBarangayItems = phBarangays.map(b => ({ label: b.name, value: b.name }));

  return (
    <>
      <LinearGradient
        colors={['#085d42', '#0d805a']}
        style={StyleSheet.absoluteFill}
      />

      <KeyboardAvoidingView
        style={{ flex: 1 }}
        behavior={Platform.OS === 'ios' ? 'padding' : 'height'}
        keyboardVerticalOffset={Platform.OS === 'ios' ? 0 : 24}
      >
        <ScrollView
          contentContainerStyle={styles.innerContainer}
          keyboardShouldPersistTaps="handled"
          showsVerticalScrollIndicator={false}
          contentInsetAdjustmentBehavior="automatic"
        >
          <View style={styles.circleTop} pointerEvents="none" />
          <View style={styles.circleBottom} pointerEvents="none" />

          <Image
            source={
              logoUrl
                ? { uri: logoUrl }
                : require('../../assets/icon.png')
            }
            style={styles.logo}
            resizeMode="contain"
          />
          <Text style={styles.brand}>Create Account</Text>

          <View style={styles.card}>

            {/* ── Name ── */}
            <Text style={styles.sectionTitle}>Name</Text>
            <View style={styles.row}>
              <TextInput 
                style={[styles.input, styles.half]} 
                placeholder="Last Name"  
                placeholderTextColor="#94a3b8"    // ✅ NEW
                value={lastName}   
                onChangeText={setLastName}   
                autoCapitalize="words" 
              />
              <TextInput 
                style={[styles.input, styles.half]} 
                placeholder="First Name" 
                placeholderTextColor="#94a3b8"    // ✅ NEW
                value={firstName}  
                onChangeText={setFirstName}  
                autoCapitalize="words" 
              />
            </View>
            <TextInput 
              style={styles.input} 
              placeholder="Middle Name (optional)" 
              placeholderTextColor="#94a3b8"      // ✅ NEW
              value={middleName} 
              onChangeText={setMiddleName} 
              autoCapitalize="words" 
            />

            {/* ── Phone ── */}
            <Text style={styles.sectionTitle}>Phone Number</Text>
            <TextInput
              style={styles.input}
              placeholder="0912-000-0000"
              placeholderTextColor="#94a3b8"
              value={phone}
              keyboardType="number-pad"
              onChangeText={(text) => {
                const d = text.replace(/[^0-9]/g, '').slice(0, 11);
                let f = d;
                if (d.length > 7)      f = `${d.slice(0,4)}-${d.slice(4,7)}-${d.slice(7)}`;
                else if (d.length > 4) f = `${d.slice(0,4)}-${d.slice(4)}`;
                setPhone(f);
              }}
            />

            {/* ── Gender ── */}
            <Text style={styles.sectionTitle}>Gender</Text>
            <View style={styles.pickerWrap}>
              <Picker 
                selectedValue={gender} 
                onValueChange={setGender}
                style={{ color: '#0f172a' }}
                dropdownIconColor="#0f172a"
              >
                <Picker.Item label="Select Gender"         value="" enabled={false} />
                <Picker.Item label="Male"                  value="male" />
                <Picker.Item label="Female"                value="female" />
                <Picker.Item label="Prefer not to say"     value="prefer_not_to_say" />
              </Picker>
            </View>

            {/* ── Civil Status ── */}
            <Text style={styles.sectionTitle}>Civil Status</Text>
            <View style={styles.pickerWrap}>
              <Picker 
                selectedValue={civilStatus} 
                onValueChange={setCivilStatus}
                style={{ color: '#0f172a' }}        // ✅ NEW: Dark text
                dropdownIconColor="#0f172a"          // ✅ NEW: Dark arrow
              >
                <Picker.Item label="Select Civil Status"   value="" enabled={false} />
                <Picker.Item label="Single"                value="single" />
                <Picker.Item label="Married"               value="married" />
                <Picker.Item label="Widowed"               value="widowed" />
                <Picker.Item label="Separated"             value="separated" />
                <Picker.Item label="Annulled"              value="annulled" />
              </Picker>
            </View>

            {/* ── Valid ID ── */}
            <Text style={styles.sectionTitle}>Valid ID</Text>
            <View style={styles.pickerWrap}>
              <Picker 
                selectedValue={idType} 
                onValueChange={setIdType}
                style={{ color: '#0f172a' }}        // ✅ NEW: Dark text
                dropdownIconColor="#0f172a"          // ✅ NEW: Dark arrow
              >
                <Picker.Item label="Select Valid ID"           value="" enabled={false} />
                <Picker.Item label="PhilHealth ID"             value="philhealth" />
                <Picker.Item label="SSS ID"                    value="sss" />
                <Picker.Item label="TIN ID"                    value="tin" />
                <Picker.Item label="Pag-IBIG ID"               value="pagibig" />
                <Picker.Item label="Driver's License"          value="drivers_license" />
                <Picker.Item label="PhilID (National ID)"      value="philid" />
                <Picker.Item label="Voter's ID"                value="voter" />
                <Picker.Item label="School ID"                 value="school_id" />
              </Picker>
            </View>
            <TextInput 
              style={styles.input} 
              placeholder="ID Number" 
              placeholderTextColor="#94a3b8"    // ✅ NEW
              value={idNumber} 
              onChangeText={setIdNumber} 
            />

            {/* ── ID Image ── */}
            <Text style={styles.sectionTitle}>Upload Valid ID Image</Text>
            <TouchableOpacity style={styles.input} onPress={pickIdImage}>
              <Text style={{ color: idImage ? '#16a34a' : '#94a3b8' }}>
                {idImage ? '✅ ID Image Selected' : 'Tap to upload ID photo'}
              </Text>
            </TouchableOpacity>
            {idImage && <Image source={{ uri: idImage.uri }} style={styles.idPreview} resizeMode="cover" />}

            {/* ── Address ── */}
            <Text style={styles.addressTitle}>ADDRESS DETAILS</Text>

            {loadingCountries
              ? <LoadingRow label="Loading countries…" />
              : <SelectButton
                  label={selectedCountryName ?? ''}
                  placeholder="Select Country"
                  onPress={() => setShowCountryModal(true)}
                />
            }

            {isPhilippines && (
              <>
                {loadingPhProvinces
                  ? <LoadingRow label="Loading provinces…" />
                  : <SelectButton
                      label={selectedPhProvinceName ?? ''}
                      placeholder="Select Province"
                      onPress={() => setShowPhProvinceModal(true)}
                      disabled={phProvinces.length === 0}
                    />
                }
                {loadingPhCities
                  ? <LoadingRow label="Loading cities / municipalities…" />
                  : <SelectButton
                      label={selectedPhCityName ?? ''}
                      placeholder={selectedPhProvince ? 'Select City / Municipality' : 'Select province first'}
                      onPress={() => setShowPhCityModal(true)}
                      disabled={!selectedPhProvince || phCities.length === 0}
                    />
                }
                {loadingPhBarangays
                  ? <LoadingRow label="Loading barangays…" />
                  : <SelectButton
                      label={selectedPhBarangay ?? ''}
                      placeholder={selectedPhCity ? 'Select Barangay' : 'Select city first'}
                      onPress={() => setShowPhBarangayModal(true)}
                      disabled={!selectedPhCity || phBarangays.length === 0}
                    />
                }
              </>
            )}

            {selectedCountry !== '' && !isPhilippines && (
              <>
                {loadingStates
                  ? <LoadingRow label="Loading states / provinces…" />
                  : states.length > 0
                    ? <SelectButton
                        label={selectedState ?? ''}
                        placeholder="Select State / Province"
                        onPress={() => setShowStateModal(true)}
                        disabled={states.length === 0}
                      />
                    : <TextInput style={styles.input} placeholder="State / Province (optional)" value={selectedState} onChangeText={setSelectedState} />
                }
                {loadingCities
                  ? <LoadingRow label="Loading cities…" />
                  : cities.length > 0
                    ? <SelectButton
                        label={selectedCity ?? ''}
                        placeholder="Select City"
                        onPress={() => setShowCityModal(true)}
                        disabled={cities.length === 0}
                      />
                    : <TextInput style={styles.input} placeholder="City / Town" value={selectedCity} onChangeText={setSelectedCity} />
                }
                <TextInput style={styles.input} placeholder="District / Suburb / Neighborhood (optional)" value={district} onChangeText={setDistrict} />
              </>
            )}

            {selectedCountry !== '' && (
              <>
                <TextInput style={styles.input} placeholder="Street Address" placeholderTextColor="#94a3b8" value={street} onChangeText={setStreet} />
                <TextInput
                  style={styles.input}
                  placeholder="Postal Code"
                  placeholderTextColor="#94a3b8"
                  value={postalCode}
                  onChangeText={(t) => setPostalCode(t.replace(/[^0-9]/g, ''))}
                  keyboardType="numeric"
                  maxLength={10}
                />
              </>
            )}

            {/* ── Credentials ── */}
            <Text style={styles.sectionTitle}>Account Credentials</Text>

            <TextInput
              style={styles.input}
              placeholder="Email"
              placeholderTextColor="#94a3b8" 
              value={email}
              onChangeText={setEmail}
              autoCapitalize="none"
              keyboardType="email-address"
              returnKeyType="next"
            />

            {/* Password with eye toggle */}
            <View style={styles.passwordContainer}>
              <TextInput
                style={styles.passwordInput}
                placeholder="Password"
                value={password}
                onChangeText={setPassword}
                secureTextEntry={!showPassword}
                returnKeyType="next"
                placeholderTextColor="#94a3b8"
              />
              <TouchableOpacity
                onPress={() => setShowPassword(!showPassword)}
                style={styles.eyeIcon}
              >
                <Ionicons
                  name={showPassword ? 'eye-off-outline' : 'eye-outline'}
                  size={20}
                  color="#64748b"
                />
              </TouchableOpacity>
            </View>

            {/* Confirm Password with eye toggle */}
            <View style={styles.passwordContainer}>
              <TextInput
                style={styles.passwordInput}
                placeholder="Confirm Password"
                value={confirmPassword}
                onChangeText={setConfirmPassword}
                secureTextEntry={!showConfirmPassword}
                returnKeyType="done"
                placeholderTextColor="#94a3b8"
              />
              <TouchableOpacity
                onPress={() => setShowConfirmPassword(!showConfirmPassword)}
                style={styles.eyeIcon}
              >
                <Ionicons
                  name={showConfirmPassword ? 'eye-off-outline' : 'eye-outline'}
                  size={20}
                  color="#64748b"
                />
              </TouchableOpacity>
            </View>

            <TouchableOpacity style={styles.button} onPress={handleRegister} disabled={loading}>
              <LinearGradient colors={['#f59e0b', '#ea580c']} style={styles.buttonInner}>
                {loading
                  ? <ActivityIndicator color="#fff" />
                  : <Text style={styles.buttonText}>Create Account</Text>
                }
              </LinearGradient>
            </TouchableOpacity>

            <TouchableOpacity onPress={() => navigation.navigate('Login')} style={{ marginTop: 16, alignItems: 'center' }}>
              <Text style={{ color: '#64748b', fontSize: 13 }}>
                Already have an account?{' '}
                <Text style={{ color: '#1e3a8a', fontWeight: 'bold' }}>Sign In</Text>
              </Text>
            </TouchableOpacity>

          </View>
          <View style={{ height: 40 }} />
        </ScrollView>
      </KeyboardAvoidingView>

      <PickerModal visible={showCountryModal}    title="Select Country"             items={countryItems}    onSelect={handleCountrySelect}    onClose={() => setShowCountryModal(false)} />
      <PickerModal visible={showStateModal}      title="Select State / Province"    items={stateItems}      onSelect={handleStateSelect}      onClose={() => setShowStateModal(false)} />
      <PickerModal visible={showCityModal}       title="Select City"                items={cityItems}       onSelect={handleGlobalCitySelect} onClose={() => setShowCityModal(false)} />
      <PickerModal visible={showPhProvinceModal} title="Select Province"            items={phProvinceItems} onSelect={handlePhProvinceSelect} onClose={() => setShowPhProvinceModal(false)} />
      <PickerModal visible={showPhCityModal}     title="Select City / Municipality" items={phCityItems}     onSelect={handlePhCitySelect}     onClose={() => setShowPhCityModal(false)} />
      <PickerModal visible={showPhBarangayModal} title="Select Barangay"            items={phBarangayItems} onSelect={handlePhBarangaySelect} onClose={() => setShowPhBarangayModal(false)} />
    </>
  );
}

const styles = StyleSheet.create({
  innerContainer: { padding: 24, alignItems: 'center', paddingBottom: 40 },
  card:           { width: '100%', backgroundColor: '#fff', borderRadius: 24, padding: 20 },
  input: {
    borderWidth: 1, borderColor: '#e2e8f0', borderRadius: 14,
    padding: 14, marginBottom: 12, color: '#0f172a',backgroundColor: '#f8fafc', justifyContent: 'center',
  },
  row:        { flexDirection: 'row', gap: 10 },
  half:       { flex: 1 },
  pickerWrap: {
    borderWidth: 1, borderColor: '#e2e8f0', borderRadius: 14,
    marginBottom: 12, overflow: 'hidden', minHeight: 50, justifyContent: 'center',backgroundColor: '#f8fafc',
  },
  button:      { borderRadius: 40, overflow: 'hidden', marginTop: 10 },
  buttonInner: { padding: 16, alignItems: 'center' },
  buttonText:  { color: '#fff', fontWeight: 'bold', fontSize: 15 },
  logo:        { width: 90, height: 90, borderRadius: 45, marginBottom: 15 },
  brand:       { fontSize: 26, fontWeight: 'bold', color: '#fff', marginBottom: 15 },
  sectionTitle: { fontWeight: 'bold', marginTop: 10, marginBottom: 8, color: '#334155' },
  addressTitle: { fontSize: 14, fontWeight: 'bold', color: '#1e3a8a', marginTop: 15, marginBottom: 10, letterSpacing: 0.5 },
  idPreview:    { width: '100%', height: 160, borderRadius: 12, marginBottom: 12, borderWidth: 1, borderColor: '#e2e8f0' },
  circleTop:    { position: 'absolute', width: 250, height: 250, backgroundColor: '#0e9434', borderRadius: 125, top: -80,   right: -80,  opacity: 0.3 },
  circleBottom: { position: 'absolute', width: 300, height: 300, backgroundColor: '#0d9533', borderRadius: 150, bottom: -100, left: -100, opacity: 0.3 },

  // ── Password input styles ──
  passwordContainer: {
    flexDirection: 'row',
    alignItems: 'center',
    borderWidth: 1,
    borderColor: '#e2e8f0',
    borderRadius: 14,
    marginBottom: 12,
    backgroundColor: '#f8fafc',
  },
  passwordInput: {
    flex: 1,
    padding: 14,
    color: '#0f172a',
    fontSize: 14,
  },
  eyeIcon: {
    paddingHorizontal: 14,
    paddingVertical: 10,
  },
});