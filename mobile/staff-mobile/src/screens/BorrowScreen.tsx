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
import { LinearGradient } from 'expo-linear-gradient';
import { Ionicons } from '@expo/vector-icons';
import { CameraView, useCameraPermissions } from 'expo-camera';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { RootStackParamList } from '../navigation/AppNavigator';
import api from '../api/client';

const C = {
  deepGreen: '#0f4c2a',
  midGreen: '#1a7a42',
  brightGreen: '#22c55e',
  lightGreen: '#dcfce7',
  paleGreen: '#f0fdf4',
  bg: '#f4fbf6',
  white: '#fff',
  muted: '#5a7265',
  charcoal: '#1c2b22',
  red: '#ef4444',
  border: '#c6e8d4',
};

type BorrowScreenProps = {
  navigation: NativeStackNavigationProp<RootStackParamList, 'BorrowScreen'>;
};

export default function BorrowScreen({ navigation }: BorrowScreenProps) {
  const [showScanner, setShowScanner] = useState(false);
  const [permission, requestPermission] = useCameraPermissions();
  const [scanned, setScanned] = useState(false);
  const [barcode, setBarcode] = useState('');
  const [loading, setLoading] = useState(false);
  const [borrowerName, setBorrowerName] = useState<string | null>(null);
  const [bookTitle, setBookTitle] = useState<string | null>(null);

  const requestCameraPermission = async () => {
    const result = await requestPermission();
    if (result.granted) {
      setScanned(false);
      setShowScanner(true);
    } else {
      Alert.alert('Permission Denied', 'Camera permission is required to scan barcodes');
    }
  };

  const handleBarCodeScanned = ({ data }: { data: string }) => {
    if (scanned) return;
    setScanned(true);
    setBarcode(data);
    setShowScanner(false);
    processIssue(data);
  };

  const processIssue = async (code: string) => {
    setLoading(true);
    try {
      const response = await api.post('/staff/issue-borrow-out', {
        barcode: code.trim(),
      });
      setBorrowerName(response.data.borrower);
      setBookTitle(response.data.book_title);
      Alert.alert(
        'Success',
        `Book issued successfully to ${response.data.borrower}`,
        [
          {
            text: 'OK',
            onPress: () => {
              setBarcode('');
              setBorrowerName(null);
              setBookTitle(null);
              navigation.goBack();
            },
          },
        ]
      );
    } catch (e: any) {
      const errorMsg = e.response?.data?.message || 'Issuance failed';
      Alert.alert('Error', errorMsg);
    } finally {
      setLoading(false);
      setScanned(false);
    }
  };

  const handleManualSubmit = () => {
    if (!barcode.trim()) {
      Alert.alert('Error', 'Please enter or scan a barcode');
      return;
    }
    processIssue(barcode);
  };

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
          <TouchableOpacity style={styles.grantButton} onPress={requestCameraPermission}>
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
          barcodeScannerSettings={{ barcodeTypes: ['qr', 'ean13', 'code128', 'upc_a', 'upc_e'] }}
        />
        <View style={styles.scannerOverlay}>
          <View style={styles.scanBox} />
          <Text style={styles.scanText}>Align barcode inside the box</Text>
        </View>
        <TouchableOpacity style={styles.closeButton} onPress={() => { setShowScanner(false); setScanned(false); }}>
          <Ionicons name="close" size={28} color="#fff" />
        </TouchableOpacity>
      </View>
    );
  }

  return (
    <SafeAreaView style={styles.safe}>
      <StatusBar barStyle="light-content" backgroundColor={C.deepGreen} />
      <LinearGradient colors={[C.deepGreen, C.midGreen]} style={styles.headerGradient}>
        <TouchableOpacity style={styles.backButton} onPress={() => navigation.goBack()}>
          <Ionicons name="arrow-back" size={24} color="#fff" />
        </TouchableOpacity>
        <Text style={styles.headerTitle}>Scan To Borrow</Text>
        <View style={{ width: 40 }} />
      </LinearGradient>

      <View style={styles.container}>
        <View style={styles.card}>
          <Text style={styles.cardTitle}>Scan Book To Borrow</Text>
          <Text style={styles.cardSubtitle}>
            Scan the book barcode. The system will automatically find the borrower and Borrow the book.
          </Text>

          <View style={styles.barcodeRow}>
            <TextInput
              style={[styles.input, { flex: 1 }]}
              placeholder="Enter or scan barcode"
              placeholderTextColor={C.muted}
              value={barcode}
              onChangeText={setBarcode}
              autoCapitalize="none"
            />
            <TouchableOpacity style={styles.scanBtn} onPress={requestCameraPermission}>
              <Ionicons name="camera-outline" size={24} color="#fff" />
            </TouchableOpacity>
          </View>

          {borrowerName && (
            <View style={styles.detailBox}>
              <Text style={styles.detailLabel}>Borrower</Text>
              <Text style={styles.detailValue}>{borrowerName}</Text>
            </View>
          )}
          {bookTitle && (
            <View style={styles.detailBox}>
              <Text style={styles.detailLabel}>Book</Text>
              <Text style={styles.detailValue}>{bookTitle}</Text>
            </View>
          )}

          <TouchableOpacity
            style={[styles.submitButton, loading && styles.disabledButton]}
            onPress={handleManualSubmit}
            disabled={loading}
          >
            {loading ? (
              <ActivityIndicator color="#fff" />
            ) : (
              <Text style={styles.submitButtonText}>Borrow Book</Text>
            )}
          </TouchableOpacity>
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
  cardTitle: {
    fontSize: 18,
    fontWeight: '700',
    color: C.charcoal,
    marginBottom: 6,
  },
  cardSubtitle: {
    fontSize: 14,
    color: C.muted,
    marginBottom: 20,
  },
  barcodeRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
  },
  input: {
    borderWidth: 1,
    borderColor: '#e2e8f0',
    borderRadius: 16,
    padding: 14,
    fontSize: 16,
    backgroundColor: '#fff',
    marginBottom: 0,
  },
  scanBtn: {
    backgroundColor: C.midGreen,
    padding: 14,
    borderRadius: 16,
    alignItems: 'center',
    justifyContent: 'center',
  },
  detailBox: {
    backgroundColor: C.paleGreen,
    borderRadius: 12,
    padding: 12,
    marginTop: 16,
    borderWidth: 1,
    borderColor: C.border,
  },
  detailLabel: {
    fontSize: 11,
    fontWeight: '700',
    color: C.muted,
    textTransform: 'uppercase',
    letterSpacing: 0.5,
  },
  detailValue: {
    fontSize: 16,
    fontWeight: '600',
    color: C.charcoal,
    marginTop: 4,
  },
  submitButton: {
    backgroundColor: C.midGreen,
    paddingVertical: 14,
    borderRadius: 40,
    alignItems: 'center',
    marginTop: 24,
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