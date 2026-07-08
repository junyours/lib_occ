import React, { useState, useEffect, useRef } from 'react';
import {
  View,
  Text,
  TouchableOpacity,
  ActivityIndicator,
  Alert,
  StyleSheet,
  SafeAreaView,
  TextInput,
  Modal,
} from 'react-native';
import { WebView } from 'react-native-webview';
import { CameraView, useCameraPermissions } from 'expo-camera';
import { Ionicons } from '@expo/vector-icons';
import { RouteProp, useRoute, useNavigation } from '@react-navigation/native';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { RootStackParamList } from '../navigation/AppNavigator';
import api from '../api/client';

const C = {
  deepGreen: '#0f4c2a',
  midGreen: '#1a7a42',
  brightGreen: '#22c55e',
  lightGreen: '#dcfce7',
  paleGreen: '#f0fdf4',
  charcoal: '#1c2b22',
  muted: '#5a7265',
  border: '#c6e8d4',
  white: '#ffffff',
  bg: '#f4fbf6',
  red: '#ef4444',
  amber: '#f59e0b',
};

type LocateBookScreenProps = {
  route: RouteProp<RootStackParamList, 'LocateBook'>;
  navigation: NativeStackNavigationProp<RootStackParamList, 'LocateBook'>;
};

export default function LocateBookScreen({ route, navigation }: LocateBookScreenProps) {
  const { borrowingId, bookId, location } = route.params;
  const [loading, setLoading] = useState(true);
  const [floorLayoutId, setFloorLayoutId] = useState<number | null>(null);
  const [routeData, setRouteData] = useState<string | null>(null);
  const [confirming, setConfirming] = useState(false);
  const [selectedCopyId, setSelectedCopyId] = useState<number | null>(null);
  const [scannedBarcode, setScannedBarcode] = useState<string>('');
  const [showScanner, setShowScanner] = useState(false);
  const [permission, requestPermission] = useCameraPermissions();
  const [scanned, setScanned] = useState(false);
  const webViewRef = useRef<WebView>(null);

  useEffect(() => {
    fetchBookDetails();
  }, [bookId]);

  const fetchBookDetails = async () => {
    try {
      const res = await api.get(`/borrower/books/${bookId}`);
      const book = res.data;
      setFloorLayoutId(book.floor_layout_id || null);
      setRouteData(book.route_data ? JSON.stringify(book.route_data) : null);
    } catch (error) {
      console.error('Failed to fetch book details:', error);
    } finally {
      setLoading(false);
    }
  };

  const handleWebViewLoad = () => {
    if (webViewRef.current && floorLayoutId) {
      const message = {
        type: 'LOAD_MAP',
        floorLayoutId: floorLayoutId,
        routeDataJson: routeData || '[]',
      };
      webViewRef.current.postMessage(JSON.stringify(message));
    }
  };

  const requestCameraPermission = async () => {
    const result = await requestPermission();
    if (result.granted) {
      setScanned(false);
      setShowScanner(true);
    } else {
      Alert.alert('Permission Denied', 'Camera permission is required to scan barcodes');
    }
  };

  const handleBarCodeScanned = async ({ data }: { data: string }) => {
    if (scanned) return;
    setScanned(true);
    setShowScanner(false);

    try {
      const res = await api.get(`/borrower/copy-by-barcode/${data.trim()}`);
      const copy = res.data;
      if (copy) {
        setSelectedCopyId(copy.id);
        setScannedBarcode(data.trim());
        Alert.alert('Success', `Copy found: ${data.trim()}`);
      } else {
        Alert.alert('Error', 'No copy found for this barcode.');
        setScanned(false);
      }
    } catch (e) {
      Alert.alert('Error', 'Could not find copy with that barcode.');
      setScanned(false);
    }
  };

  // ✅ UPDATED: Improved error handling for location confirmation
  const handleLocated = async () => {
    if (!selectedCopyId) {
      Alert.alert('Error', 'Please scan the barcode of the book copy you found.');
      return;
    }

    if (!borrowingId) {
      Alert.alert('Error', 'Missing borrowing reference. Please restart the process.');
      return;
    }

    setConfirming(true);
    try {
      await api.post(`/borrower/confirm-location/${borrowingId}`, {
        copy_id: selectedCopyId,
      });
      Alert.alert(
        'Success',
        'Location confirmed. Please proceed to the second floor staff to finalize the borrowing.'
      );
      navigation.replace('Main');
    } catch (e: any) {
      // Show the backend error message if available, otherwise fallback
      const message =
        e.response?.data?.message ||
        'Could not confirm location. Please try again.';
      Alert.alert('Error', message);
    } finally {
      setConfirming(false);
    }
  };

  if (loading) {
    return (
      <SafeAreaView style={styles.center}>
        <ActivityIndicator size="large" color={C.midGreen} />
        <Text style={{ marginTop: 12, color: C.muted }}>Loading map...</Text>
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView style={styles.container}>
      <View style={styles.header}>
        <TouchableOpacity onPress={() => navigation.goBack()} style={styles.backBtn}>
          <Ionicons name="arrow-back" size={24} color="#fff" />
        </TouchableOpacity>
        <Text style={styles.headerTitle}>Locate Book</Text>
        <View style={{ width: 40 }} />
      </View>

      {floorLayoutId ? (
        <View style={styles.mapWrapper}>
          <WebView
            ref={webViewRef}
            source={require('../assets/html/floorMapViewer.html')}
            onLoad={handleWebViewLoad}
            style={styles.webview}
            javaScriptEnabled={true}
            domStorageEnabled={true}
            originWhitelist={['*']}
          />
        </View>
      ) : (
        <View style={styles.center}>
          <Ionicons name="map-outline" size={48} color={C.muted} />
          <Text style={{ color: C.muted, marginTop: 12, textAlign: 'center' }}>
            No floor map available for this book.
          </Text>
        </View>
      )}

      <View style={styles.footer}>
        <Text style={styles.locationHint}>
          {location ? `📍 Location: ${location}` : 'Locate the book using the map above.'}
        </Text>

        <View style={styles.scanRow}>
          <TextInput
            style={styles.barcodeInput}
            placeholder="Scan or enter copy barcode"
            value={scannedBarcode}
            onChangeText={setScannedBarcode}
            editable={false}
          />
          <TouchableOpacity style={styles.scanBtn} onPress={requestCameraPermission}>
            <Ionicons name="camera-outline" size={24} color="#fff" />
          </TouchableOpacity>
        </View>

        {selectedCopyId && (
          <Text style={styles.copyIdText}>Copy ID: {selectedCopyId}</Text>
        )}

        <TouchableOpacity
          style={[styles.btn, confirming && styles.btnDisabled]}
          onPress={handleLocated}
          disabled={confirming || !selectedCopyId}
        >
          {confirming ? (
            <ActivityIndicator color="#fff" />
          ) : (
            <Text style={styles.btnText}>I found the book</Text>
          )}
        </TouchableOpacity>
      </View>

      {showScanner && (
        <Modal visible={showScanner} animationType="slide" transparent={false}>
          <View style={{ flex: 1 }}>
            <CameraView
              style={{ flex: 1 }}
              onBarcodeScanned={scanned ? undefined : handleBarCodeScanned}
              barcodeScannerSettings={{
                barcodeTypes: ['qr', 'ean13', 'code128', 'upc_a', 'upc_e'],
              }}
            />
            <View style={styles.scannerOverlay}>
              <View style={styles.scanBox} />
              <Text style={styles.scanText}>Align barcode inside the box</Text>
            </View>
            <TouchableOpacity
              style={styles.closeButton}
              onPress={() => { setShowScanner(false); setScanned(false); }}
            >
              <Ionicons name="close" size={28} color="#fff" />
            </TouchableOpacity>
          </View>
        </Modal>
      )}
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: C.bg },
  header: {
    backgroundColor: C.deepGreen,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 16,
    paddingVertical: 12,
  },
  backBtn: { padding: 4 },
  headerTitle: { fontSize: 18, fontWeight: 'bold', color: '#fff' },
  mapWrapper: { flex: 1 },
  webview: { flex: 1 },
  footer: {
    padding: 16,
    backgroundColor: C.white,
    borderTopWidth: 1,
    borderTopColor: C.border,
  },
  locationHint: {
    fontSize: 14,
    color: C.muted,
    textAlign: 'center',
    marginBottom: 12,
  },
  scanRow: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: 12,
  },
  barcodeInput: {
    flex: 1,
    borderWidth: 1,
    borderColor: C.border,
    borderRadius: 10,
    padding: 12,
    fontSize: 16,
    marginRight: 10,
    backgroundColor: C.white,
  },
  scanBtn: {
    backgroundColor: C.midGreen,
    padding: 12,
    borderRadius: 10,
  },
  copyIdText: {
    textAlign: 'center',
    color: C.midGreen,
    marginBottom: 8,
    fontWeight: '600',
  },
  btn: {
    backgroundColor: C.midGreen,
    paddingVertical: 14,
    borderRadius: 40,
    alignItems: 'center',
  },
  btnDisabled: { opacity: 0.6 },
  btnText: { color: '#fff', fontSize: 16, fontWeight: '600' },
  center: { flex: 1, justifyContent: 'center', alignItems: 'center', padding: 24 },
  scannerOverlay: {
    position: 'absolute',
    top: 0,
    left: 0,
    right: 0,
    bottom: 0,
    justifyContent: 'center',
    alignItems: 'center',
    pointerEvents: 'none',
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