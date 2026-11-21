import React, { useState } from 'react';
import {
  View,
  Text,
  TextInput,
  TouchableOpacity,
  StyleSheet,
  Alert,
  ActivityIndicator,
  StatusBar,
  ScrollView,
  Image,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { RouteProp } from '@react-navigation/native';
import { LinearGradient } from 'expo-linear-gradient';
import { Ionicons } from '@expo/vector-icons';
import * as ImagePicker from 'expo-image-picker';
import { RootStackParamList } from '../navigation/AppNavigator';
import api from '../api/client';

const C = {
  deepGreen: '#0f4c2a',
  midGreen: '#1a7a42',
  bg: '#f4fbf6',
  white: '#fff',
  muted: '#5a7265',
  charcoal: '#1c2b22',
  red: '#ef4444',
  border: '#c6e8d4',
  blue: '#2563eb',
};

type Props = {
  navigation: NativeStackNavigationProp<RootStackParamList, 'DamageScreen'>;
  route: RouteProp<RootStackParamList, 'DamageScreen'>;
};

export default function DamageScreen({ navigation, route }: Props) {
  const [barcode, setBarcode] = useState(route.params?.barcode ?? '');
  const bookTitle = route.params?.title ?? null;

  const [borrowerName, setBorrowerName] = useState(route.params?.borrowerName ?? '');
  const [useCustomName, setUseCustomName] = useState(false);
  const [guarantorName, setGuarantorName] = useState('');

  const [description, setDescription] = useState('');
  
  // ✅ GIKAN SA USA KA STRING, GINAHIMO NATO NGA ARRAY (List of images)
  const [images, setImages] = useState<string[]>([]);
  
  const [loading, setLoading] = useState(false);

  // Pick MULTIPLE images from gallery
  const pickFromGallery = async () => {
    const { status } = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (status !== 'granted') {
      Alert.alert('Permission Required', 'Please allow gallery access to attach photos.');
      return;
    }

    const result = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: ImagePicker.MediaTypeOptions.Images,
      allowsMultipleSelection: true, // ✅ ALLOW MULTIPLE
      selectionLimit: 5, // ✅ MAXIMUM 5 PICTURES (pwede nimo usbon)
      quality: 0.7,
    });

    if (!result.canceled && result.assets?.length > 0) {
      // Kuhaon tanan nga URI ug idugang sa daan nga listahan
      const newUris = result.assets.map(asset => asset.uri);
      setImages(prev => [...prev, ...newUris]);
    }
  };

  // Capture image from camera
  const captureFromCamera = async () => {
    const { status } = await ImagePicker.requestCameraPermissionsAsync();
    if (status !== 'granted') {
      Alert.alert('Permission Required', 'Please allow camera access to take a photo.');
      return;
    }

    const result = await ImagePicker.launchCameraAsync({
      allowsEditing: true,
      aspect: [4, 3],
      quality: 0.7,
    });

    if (!result.canceled && result.assets?.length > 0) {
      // Idugang ang bag-ong picture sa listahan
      setImages(prev => [...prev, result.assets[0].uri]);
    }
  };

  // Show action sheet (Camera / Gallery)
  const showImageOptions = () => {
    Alert.alert(
      'Attach Damage Photo',
      'Choose source',
      [
        { text: 'Take Photo', onPress: captureFromCamera },
        { text: 'Choose from Gallery', onPress: pickFromGallery },
        { text: 'Cancel', style: 'cancel' },
      ],
      { cancelable: true }
    );
  };

  // Function para tangtangon ang specific nga picture
  const removeImage = (indexToRemove: number) => {
    setImages(prev => prev.filter((_, index) => index !== indexToRemove));
  };

  const handleSubmit = async () => {
    if (!barcode.trim()) {
      Alert.alert('Missing Barcode', 'Please enter or scan the book barcode.');
      return;
    }
    if (!description.trim()) {
      Alert.alert('Missing Description', 'Please describe the damage before submitting.');
      return;
    }
    if (useCustomName && !borrowerName.trim()) {
      Alert.alert('Missing Name', 'Please enter the borrower name or cancel "Other".');
      return;
    }

    setLoading(true);
    try {
      const formData = new FormData();
      formData.append('barcode', barcode.trim());
      formData.append('damage_description', description.trim());
      formData.append('borrower_name', useCustomName ? borrowerName.trim() : (borrowerName.trim() || ''));
      formData.append('guarantor_name', guarantorName.trim());

      // ✅ LOOP PARA SA TANAN NGA PICTURES
      images.forEach((uri, index) => {
        const filename = uri.split('/').pop() || `damage_${index}.jpg`;
        const ext = filename.split('.').pop()?.toLowerCase() || 'jpg';
        const mimeType = ext === 'png' ? 'image/png' : 'image/jpeg';

        // Gi-append nato nga array (e.g., damage_images[0], damage_images[1])
        formData.append(`damage_images[${index}]`, {
          uri: uri,
          name: filename,
          type: mimeType,
        } as any);
      });

      const response = await api.post('/staff/return-with-damage', formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
      });

      Alert.alert(
        'Damage Reported',
        response.data?.message || 'The book has been marked as damaged and the return has been processed.',
        [
          {
            text: 'OK',
            onPress: () => navigation.navigate('MainTabs'),
          },
        ]
      );
    } catch (error: any) {
      const msg = error.response?.data?.message || 'Failed to submit damage report. Please try again.';
      Alert.alert('Error', msg);
    } finally {
      setLoading(false);
    }
  };

  return (
    <SafeAreaView style={styles.safe}>
      <StatusBar barStyle="light-content" backgroundColor={C.deepGreen} />

      {/* Header */}
      <LinearGradient colors={[C.deepGreen, C.midGreen]} style={styles.header}>
        <TouchableOpacity style={styles.backButton} onPress={() => navigation.goBack()}>
          <Ionicons name="arrow-back" size={24} color="#fff" />
        </TouchableOpacity>
        <Text style={styles.headerTitle}>Report Damage</Text>
        <View style={{ width: 40 }} />
      </LinearGradient>

      <ScrollView
        contentContainerStyle={styles.scrollBody}
        keyboardShouldPersistTaps="handled"
        showsVerticalScrollIndicator={false}
      >
        {/* Warning Card */}
        <View style={styles.warningCard}>
          <View style={styles.warningIcon}>
            <Ionicons name="warning" size={22} color={C.red} />
          </View>
          <View style={{ flex: 1 }}>
            <Text style={styles.warningTitle}>Reporting Damaged Book</Text>
            <Text style={styles.warningText}>
              This will mark the book as damaged and process the return. It will no longer be borrowable.
            </Text>
          </View>
        </View>

        {/* Book Title Card */}
        {bookTitle ? (
          <View style={styles.bookCard}>
            <View style={styles.bookIcon}>
              <Ionicons name="book" size={20} color={C.midGreen} />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.cardLabel}>BOOK</Text>
              <Text style={styles.bookTitle} numberOfLines={3}>{bookTitle}</Text>
            </View>
          </View>
        ) : null}

        {/* Borrower Card with "Other" toggle */}
        <View style={[styles.bookCard, styles.borrowerCard]}>
          <View style={styles.bookIcon}>
            <Ionicons name="person" size={20} color={C.midGreen} />
          </View>
          <View style={{ flex: 1 }}>
            <Text style={styles.cardLabel}>BORROWER</Text>
            {useCustomName ? (
              <TextInput
                style={styles.borrowerInput}
                value={borrowerName}
                onChangeText={setBorrowerName}
                placeholder="Enter borrower name"
                placeholderTextColor={C.muted}
                autoFocus
                autoCapitalize="words"
                editable={!loading}
              />
            ) : (
              <Text style={styles.bookTitle} numberOfLines={2}>
                {borrowerName || '—'}
              </Text>
            )}
          </View>
          <TouchableOpacity
            style={styles.otherBtn}
            onPress={() => {
              const next = !useCustomName;
              setUseCustomName(next);
              if (next && !borrowerName) {
                // keep empty so user can type
              } else if (!next && !borrowerName) {
                setBorrowerName(route.params?.borrowerName ?? '');
              }
            }}
            activeOpacity={0.75}
          >
            <Ionicons
              name={useCustomName ? 'close-circle-outline' : 'create-outline'}
              size={16}
              color={C.midGreen}
            />
            <Text style={styles.otherBtnText}>
              {useCustomName ? 'Cancel' : 'Other'}
            </Text>
          </TouchableOpacity>
        </View>

        {/* Guarantor Field */}
        <Text style={styles.label}>
          Guarantor Name{' '}
          <Text style={{ color: C.muted, fontWeight: '500' }}></Text>
        </Text>
        <View style={styles.inputWrap}>
          <Ionicons name="shield-checkmark-outline" size={18} color={C.muted} />
          <TextInput
            style={styles.input}
            placeholder="Enter guarantor's full name"
            placeholderTextColor={C.muted}
            value={guarantorName}
            onChangeText={setGuarantorName}
            autoCapitalize="words"
            editable={!loading}
          />
        </View>

        {/* Barcode Field */}
        <Text style={styles.label}>Book Barcode <Text style={{ color: C.red }}>*</Text></Text>
        <View style={styles.inputWrap}>
          <Ionicons name="barcode-outline" size={18} color={C.muted} />
          <TextInput
            style={styles.input}
            placeholder="Enter book barcode"
            placeholderTextColor={C.muted}
            value={barcode}
            onChangeText={setBarcode}
            autoCapitalize="none"
            editable={!loading}
          />
        </View>

        {/* Description Field */}
        <Text style={styles.label}>Damage Description <Text style={{ color: C.red }}>*</Text></Text>
        <View style={[styles.inputWrap, styles.textAreaWrap]}>
          <TextInput
            style={[styles.input, styles.textArea]}
            placeholder="Describe the damage (e.g., torn pages, water damage, missing cover...)"
            placeholderTextColor={C.muted}
            value={description}
            onChangeText={setDescription}
            multiline
            numberOfLines={5}
            textAlignVertical="top"
            editable={!loading}
          />
        </View>

        {/* Damage Photo Section */}
        <Text style={styles.label}>Damage Photos <Text style={{ color: C.muted, fontWeight: '500' }}></Text></Text>

        {/* ✅ GALLERY PREVIEW (Multiple Images) */}
        {images.length > 0 && (
          <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ marginBottom: 16 }}>
            {images.map((uri, index) => (
              <View key={index} style={styles.imagePreviewWrap}>
                <Image source={{ uri }} style={styles.imagePreview} resizeMode="cover" />
                <TouchableOpacity
                  style={styles.removeImageBtn}
                  onPress={() => removeImage(index)}
                  activeOpacity={0.8}
                >
                  <Ionicons name="close" size={16} color="#fff" />
                </TouchableOpacity>
              </View>
            ))}
          </ScrollView>
        )}

        {/* Image Action Buttons */}
        <View style={styles.imageActionRow}>
          <TouchableOpacity
            style={styles.imageActionBtn}
            onPress={captureFromCamera}
            activeOpacity={0.85}
            disabled={loading || images.length >= 5} // Limitahan kung 5 na
          >
            <View style={styles.imageActionIcon}>
              <Ionicons name="camera" size={22} color={C.midGreen} />
            </View>
            <Text style={styles.imageActionLabel}>Take Photo</Text>
            <Text style={styles.imageActionSub}>Use camera</Text>
          </TouchableOpacity>

          <TouchableOpacity
            style={styles.imageActionBtn}
            onPress={pickFromGallery}
            activeOpacity={0.85}
            disabled={loading || images.length >= 5}
          >
            <View style={styles.imageActionIcon}>
              <Ionicons name="images" size={22} color={C.blue} />
            </View>
            <Text style={styles.imageActionLabel}>Gallery</Text>
            <Text style={styles.imageActionSub}>Choose existing</Text>
          </TouchableOpacity>
        </View>

        {/* Submit Button */}
        <TouchableOpacity
          style={[styles.submitBtn, loading && { opacity: 0.7 }]}
          onPress={handleSubmit}
          disabled={loading}
          activeOpacity={0.85}
        >
          {loading ? (
            <ActivityIndicator color="#fff" />
          ) : (
            <>
              <Ionicons name="checkmark-circle-outline" size={20} color="#fff" />
              <Text style={styles.submitText}>Submit Damage Report</Text>
            </>
          )}
        </TouchableOpacity>

        {/* Cancel Button */}
        <TouchableOpacity
          style={styles.cancelBtn}
          onPress={() => navigation.goBack()}
          disabled={loading}
        >
          <Text style={styles.cancelText}>Cancel</Text>
        </TouchableOpacity>
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: C.bg },
  header: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 16,
    paddingTop: 12,
    paddingBottom: 16,
  },
  backButton: {
    width: 40,
    height: 40,
    borderRadius: 20,
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: 'rgba(255,255,255,0.2)',
  },
  headerTitle: {
    fontSize: 20,
    fontWeight: 'bold',
    color: '#fff',
  },
  scrollBody: {
    padding: 20,
    paddingBottom: 40,
  },
  warningCard: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    gap: 12,
    backgroundColor: '#fef2f2',
    borderWidth: 1,
    borderColor: '#fecaca',
    borderRadius: 14,
    padding: 14,
    marginBottom: 18,
  },
  warningIcon: {
    width: 38,
    height: 38,
    borderRadius: 19,
    backgroundColor: '#fee2e2',
    alignItems: 'center',
    justifyContent: 'center',
  },
  warningTitle: {
    fontSize: 14,
    fontWeight: '800',
    color: '#991b1b',
    marginBottom: 3,
  },
  warningText: {
    fontSize: 12,
    color: '#7f1d1d',
    lineHeight: 17,
  },
  bookCard: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    backgroundColor: '#f0fdf4',
    borderWidth: 1.5,
    borderColor: '#c6e8d4',
    borderRadius: 14,
    padding: 14,
    marginBottom: 18,
  },
  bookIcon: {
    width: 42,
    height: 42,
    borderRadius: 12,
    backgroundColor: '#dcfce7',
    alignItems: 'center',
    justifyContent: 'center',
    flexShrink: 0,
  },
  cardLabel: {
    fontSize: 10,
    fontWeight: '800',
    color: C.muted,
    textTransform: 'uppercase',
    letterSpacing: 0.6,
    marginBottom: 3,
  },
  bookTitle: {
    fontSize: 14,
    fontWeight: '700',
    color: C.deepGreen,
    lineHeight: 19,
  },
  borrowerCard: {
    backgroundColor: '#eff6ff',
    borderColor: '#bfdbfe',
    marginBottom: 22,
  },
  borrowerInput: {
    fontSize: 14,
    fontWeight: '700',
    color: C.deepGreen,
    borderBottomWidth: 1,
    borderBottomColor: '#93c5fd',
    paddingVertical: 2,
    minHeight: 24,
  },
  otherBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: 8,
    backgroundColor: '#dbeafe',
    borderWidth: 1,
    borderColor: '#93c5fd',
    flexShrink: 0,
  },
  otherBtnText: {
    fontSize: 11,
    fontWeight: '700',
    color: C.midGreen,
  },
  label: {
    fontSize: 11,
    fontWeight: '700',
    color: C.muted,
    textTransform: 'uppercase',
    letterSpacing: 0.4,
    marginBottom: 6,
    marginTop: 4,
  },
  inputWrap: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    borderWidth: 1.5,
    borderColor: C.border,
    borderRadius: 12,
    paddingHorizontal: 14,
    paddingVertical: 12,
    backgroundColor: C.white,
    marginBottom: 16,
  },
  textAreaWrap: {
    alignItems: 'flex-start',
    paddingTop: 12,
  },
  input: {
    flex: 1,
    fontSize: 14,
    color: C.charcoal,
  },
  textArea: {
    minHeight: 110,
  },

  // Image section styles
  imageActionRow: {
    flexDirection: 'row',
    gap: 12,
    marginBottom: 20,
  },
  imageActionBtn: {
    flex: 1,
    backgroundColor: C.white,
    borderWidth: 1.5,
    borderColor: C.border,
    borderRadius: 14,
    paddingVertical: 18,
    paddingHorizontal: 14,
    alignItems: 'center',
    justifyContent: 'center',
    borderStyle: 'dashed',
  },
  imageActionIcon: {
    width: 46,
    height: 46,
    borderRadius: 23,
    backgroundColor: '#f0fdf4',
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 8,
  },
  imageActionLabel: {
    fontSize: 13,
    fontWeight: '800',
    color: C.deepGreen,
    marginBottom: 2,
  },
  imageActionSub: {
    fontSize: 11,
    color: C.muted,
  },
  
  // ✅ GIBAG-O ANG STYLE PARA SA PREVIEW (Horizontal Scroll)
  imagePreviewWrap: {
    position: 'relative',
    width: 120,     // Ipadako gamay para klaro
    height: 120,
    borderRadius: 12,
    overflow: 'hidden',
    marginRight: 12, // Distansya sa tupad
    borderWidth: 1.5,
    borderColor: C.border,
    backgroundColor: '#000',
  },
  imagePreview: {
    width: '100%',
    height: '100%',
  },
  removeImageBtn: {
    position: 'absolute',
    top: 6,
    right: 6,
    width: 24,
    height: 24,
    borderRadius: 12,
    backgroundColor: 'rgba(0,0,0,0.7)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  retakeBtn: {
    position: 'absolute',
    bottom: 10,
    right: 10,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: 'rgba(15,76,42,0.85)',
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: 20,
  },
  retakeBtnText: {
    color: C.white,
    fontSize: 12,
    fontWeight: '700',
  },

  submitBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    backgroundColor: C.red,
    paddingVertical: 15,
    borderRadius: 40,
    marginTop: 8,
    shadowColor: C.red,
    shadowOpacity: 0.3,
    shadowRadius: 8,
    shadowOffset: { width: 0, height: 3 },
    elevation: 3,
  },
  submitText: {
    color: '#fff',
    fontSize: 15,
    fontWeight: '800',
  },
  cancelBtn: {
    alignItems: 'center',
    paddingVertical: 14,
    marginTop: 6,
  },
  cancelText: {
    color: C.muted,
    fontSize: 14,
    fontWeight: '600',
  },
});