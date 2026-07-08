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
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { CameraView, useCameraPermissions } from 'expo-camera';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { LinearGradient } from 'expo-linear-gradient';
import { RootStackParamList } from '../navigation/AppNavigator';
import api from '../api/client';
import { Ionicons } from '@expo/vector-icons';

const C = {
  deepGreen: '#0f4c2a',
  midGreen: '#1a7a42',
  brightGreen: '#22c55e',
  lightGreen: '#dcfce7',
  bg: '#f4fbf6',
  white: '#fff',
  muted: '#5a7265',
  charcoal: '#1c2b22',
  red: '#ef4444',
  blue: '#2563eb',
};

type ReturnScreenProps = {
  navigation: NativeStackNavigationProp<RootStackParamList, 'ReturnScreen'>;
};

export default function ReturnScreen({ navigation }: ReturnScreenProps) {
  const [showScanner, setShowScanner] = useState(false);
  const [permission, requestPermission] = useCameraPermissions();
  const [scanned, setScanned] = useState(false);
  const [barcode, setBarcode] = useState('');
  const [loading, setLoading] = useState(false);
  const [damageLoading, setDamageLoading] = useState(false);

  const openScanner = async () => {
    const result = await requestPermission();
    if (result.granted) {
      setScanned(false);
      setShowScanner(true);
    } else {
      Alert.alert('Permission Denied', 'Camera permission is required to scan barcodes');
    }
  };

  const processReturn = async (code: string, isDamaged: boolean = false) => {
    const setLoadingState = isDamaged ? setDamageLoading : setLoading;
    setLoadingState(true);
    try {
      const endpoint = isDamaged ? '/staff/return-with-damage' : '/staff/return';
      const response = await api.post(endpoint, { barcode: code });
      Alert.alert('Success', response.data.message);
      setBarcode('');
      navigation.goBack();
    } catch (error: any) {
      Alert.alert('Error', error.response?.data?.message || 'Something went wrong');
    } finally {
      setLoadingState(false);
      setShowScanner(false);
      setScanned(false);
    }
  };

  const handleBarCodeScanned = ({ data }: { data: string }) => {
    if (scanned) return;
    setScanned(true);
    setBarcode(data);
    setTimeout(() => {
      Alert.alert(
        'Book Scanned',
        `Barcode: ${data}\n\nWhat would you like to do?`,
        [
          { text: 'Cancel', style: 'cancel' },
          { text: 'Return Normally', onPress: () => processReturn(data, false) },
          { text: 'Report Damage & Return', onPress: () => processReturn(data, true), style: 'destructive' },
        ],
        { cancelable: true }
      );
    }, 150);
  };

  const handleManualSubmit = (isDamaged: boolean = false) => {
    if (!barcode.trim()) {
      Alert.alert('Error', 'Please enter a barcode');
      return;
    }
    processReturn(barcode, isDamaged);
  };

  // Scanner view
  if (showScanner) {
    if (!permission) {
      return (
        <SafeAreaView style={styles.center}>
          <Text>Requesting camera permission...</Text>
        </SafeAreaView>
      );
    }
    if (!permission.granted) {
      return (
        <SafeAreaView style={styles.center}>
          <Text>No access to camera</Text>
          <TouchableOpacity style={styles.grantButton} onPress={openScanner}>
            <Text style={styles.grantButtonText}>Grant Permission</Text>
          </TouchableOpacity>
          <TouchableOpacity style={[styles.grantButton, { marginTop: 10, backgroundColor: C.muted }]} onPress={() => setShowScanner(false)}>
            <Text style={styles.grantButtonText}>Go Back</Text>
          </TouchableOpacity>
        </SafeAreaView>
      );
    }
    return (
      <View style={StyleSheet.absoluteFillObject}>
        <CameraView
          style={StyleSheet.absoluteFillObject}
          onBarcodeScanned={scanned ? undefined : handleBarCodeScanned}
          barcodeScannerSettings={{ barcodeTypes: ['qr', 'ean13', 'code128'] }}
        />
        <View style={styles.scannerOverlay}>
          <View style={styles.scanBox} />
          <Text style={styles.scanText}>Align barcode inside the box</Text>
        </View>
        <TouchableOpacity style={styles.closeButton} onPress={() => { setShowScanner(false); setScanned(false); setBarcode(''); }}>
          <Ionicons name="close" size={28} color="#fff" />
        </TouchableOpacity>
      </View>
    );
  }

  // Main UI
  return (
    <SafeAreaView style={styles.safe}>
      <StatusBar barStyle="light-content" backgroundColor={C.deepGreen} />
      <LinearGradient colors={[C.deepGreen, C.midGreen]} style={styles.headerGradient}>
        <TouchableOpacity style={styles.backButton} onPress={() => navigation.goBack()}>
          <Ionicons name="arrow-back" size={24} color="#fff" />
        </TouchableOpacity>
        <Text style={styles.headerTitle}>Return Book</Text>
        <View style={{ width: 40 }} />
      </LinearGradient>

      <View style={styles.container}>
        <View style={styles.card}>
          <TouchableOpacity style={styles.scanButton} onPress={openScanner}>
            <Ionicons name="camera-outline" size={24} color="#fff" />
            <Text style={styles.scanButtonText}>Scan Barcode</Text>
          </TouchableOpacity>

          <View style={styles.divider}>
            <View style={styles.dividerLine} />
            <Text style={styles.dividerText}>OR</Text>
            <View style={styles.dividerLine} />
          </View>

          <TextInput
            style={styles.input}
            placeholder="Enter book barcode"
            placeholderTextColor={C.muted}
            value={barcode}
            onChangeText={setBarcode}
            autoCapitalize="none"
          />

          <View style={styles.buttonRow}>
            <TouchableOpacity
              style={[styles.submitButton, loading && styles.disabledButton]}
              onPress={() => handleManualSubmit(false)}
              disabled={loading || damageLoading}
            >
              {loading ? (
                <ActivityIndicator color="#fff" />
              ) : (
                <Text style={styles.submitButtonText}>Return Book</Text>
              )}
            </TouchableOpacity>

            <TouchableOpacity
              style={[styles.damageButton, damageLoading && styles.disabledButton]}
              onPress={() => handleManualSubmit(true)}
              disabled={loading || damageLoading}
            >
              {damageLoading ? (
                <ActivityIndicator color="#fff" />
              ) : (
                <>
                  <Ionicons name="warning-outline" size={18} color="#fff" />
                  <Text style={styles.damageButtonText}>Report Damage & Return</Text>
                </>
              )}
            </TouchableOpacity>
          </View>
        </View>
      </View>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: C.bg },
  headerGradient: {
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
  container: {
    flex: 1,
    padding: 20,
    justifyContent: 'center',
  },
  card: {
    backgroundColor: C.white,
    borderRadius: 24,
    padding: 24,
    shadowColor: '#000',
    shadowOpacity: 0.05,
    shadowRadius: 10,
    elevation: 4,
  },
  scanButton: {
    backgroundColor: C.deepGreen,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 10,
    paddingVertical: 14,
    borderRadius: 40,
    marginBottom: 20,
  },
  scanButtonText: {
    color: '#fff',
    fontSize: 16,
    fontWeight: '600',
  },
  divider: {
    flexDirection: 'row',
    alignItems: 'center',
    marginVertical: 20,
  },
  dividerLine: {
    flex: 1,
    height: 1,
    backgroundColor: '#e2e8f0',
  },
  dividerText: {
    marginHorizontal: 12,
    color: C.muted,
    fontSize: 14,
  },
  input: {
    borderWidth: 1,
    borderColor: '#e2e8f0',
    borderRadius: 16,
    padding: 14,
    fontSize: 16,
    backgroundColor: '#fff',
    marginBottom: 24,
  },
  buttonRow: {
    flexDirection: 'row',
    gap: 12,
  },
  submitButton: {
    flex: 1,
    backgroundColor: C.blue,
    paddingVertical: 14,
    borderRadius: 40,
    alignItems: 'center',
  },
  damageButton: {
    flex: 1,
    backgroundColor: C.red,
    paddingVertical: 14,
    borderRadius: 40,
    alignItems: 'center',
    flexDirection: 'row',
    justifyContent: 'center',
    gap: 8,
  },
  damageButtonText: {
    color: '#fff',
    fontSize: 14,
    fontWeight: '600',
  },
  disabledButton: {
    opacity: 0.7,
  },
  submitButtonText: {
    color: '#fff',
    fontSize: 16,
    fontWeight: '600',
  },
  center: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
    backgroundColor: C.bg,
  },
  grantButton: {
    backgroundColor: C.deepGreen,
    paddingHorizontal: 20,
    paddingVertical: 10,
    borderRadius: 8,
    marginTop: 20,
  },
  grantButtonText: {
    color: '#fff',
    fontWeight: '600',
  },
  scannerOverlay: {
    position: 'absolute',
    top: 0,
    left: 0,
    right: 0,
    bottom: 0,
    justifyContent: 'center',
    alignItems: 'center',
  },
  scanBox: {
    width: 260,
    height: 260,
    borderWidth: 2,
    borderColor: C.brightGreen,
    backgroundColor: 'transparent',
    borderRadius: 16,
  },
  scanText: {
    color: '#fff',
    marginTop: 20,
    fontSize: 16,
    backgroundColor: 'rgba(0,0,0,0.6)',
    paddingHorizontal: 16,
    paddingVertical: 8,
    borderRadius: 20,
  },
  closeButton: {
    position: 'absolute',
    top: 50,
    right: 20,
    backgroundColor: 'rgba(0,0,0,0.6)',
    borderRadius: 30,
    padding: 10,
  },
});