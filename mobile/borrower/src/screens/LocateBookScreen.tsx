import React, { useState, useEffect, useRef } from 'react';
import {
  View,
  Text,
  TouchableOpacity,
  ActivityIndicator,
  Alert,
  StyleSheet,
  SafeAreaView,
} from 'react-native';
import { WebView } from 'react-native-webview';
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
  const [activeShelfId, setActiveShelfId] = useState<number | null>(null);
  const [activeSectionId, setActiveSectionId] = useState<number | null>(null);
  const webViewRef = useRef<WebView>(null);

  useEffect(() => {
    fetchBookDetails();
  }, [bookId]);

  const fetchBookDetails = async () => {
    try {
      const res = await api.get(`/borrower/books/${bookId}`);
      const book = res.data;

      const layoutId = book.section?.shelf?.floor_layout_id || book.floor_layout_id;
      setFloorLayoutId(layoutId || null);
      setActiveShelfId(book.section?.shelf?.id || null);
      setActiveSectionId(book.section?.id || null);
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
        activeShelfId: activeShelfId,
        activeSectionId: activeSectionId,
        routeDataJson: routeData || '[]',
      };
      webViewRef.current.postMessage(JSON.stringify(message));
    }
  };

  const handleFound = () => {
    Alert.alert(
      'Great!',
      'Please proceed to the Second Floor Staff Desk to confirm and complete your book borrowing.'
    );
    navigation.goBack();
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
        <TouchableOpacity style={styles.btn} onPress={handleFound}>
          <Text style={styles.btnText}>I found the book</Text>
        </TouchableOpacity>
        <Text style={styles.instructionText}>
          After tapping, bring the book to the second floor staff to finalize borrowing.
        </Text>
      </View>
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
  btn: {
    backgroundColor: C.midGreen,
    paddingVertical: 14,
    borderRadius: 40,
    alignItems: 'center',
  },
  btnText: { color: '#fff', fontSize: 16, fontWeight: '600' },
  instructionText: {
    fontSize: 12,
    color: C.muted,
    textAlign: 'center',
    marginTop: 10,
  },
  center: { flex: 1, justifyContent: 'center', alignItems: 'center', padding: 24 },
});