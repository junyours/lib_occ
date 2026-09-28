import React, { useEffect, useState } from 'react';
import {
  View,
  Text,
  TouchableOpacity,
  StyleSheet,
  Alert,
  ActivityIndicator,
  StatusBar,
  Modal,
  Platform,
  ScrollView,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { RouteProp } from '@react-navigation/native';
import { LinearGradient } from 'expo-linear-gradient';
import { Ionicons } from '@expo/vector-icons';
import { RootStackParamList } from '../navigation/AppNavigator';
import api from '../api/client';
import FloorLayoutViewer from '../components/FloorLayoutViewer';

const C = {
  deepGreen: '#0f4c2a',
  midGreen: '#1a7a42',
  brightGreen: '#22c55e',
  bg: '#f4fbf6',
  white: '#fff',
  muted: '#5a7265',
  charcoal: '#1c2b22',
  red: '#ef4444',
  blue: '#2563eb',
  border: '#c6e8d4',
};

type Props = {
  navigation: NativeStackNavigationProp<RootStackParamList, 'ReturnLocateScreen'>;
  route: RouteProp<RootStackParamList, 'ReturnLocateScreen'>;
};

export default function ReturnLocateScreen({ navigation, route }: Props) {
  const { barcode, hideConfirm } = route.params;
  const [loading, setLoading] = useState(true);
  const [floorData, setFloorData] = useState<any>(null);
  const [targetShelfId, setTargetShelfId] = useState<number | null>(null);
  const [targetSectionId, setTargetSectionId] = useState<number | null>(null);
  const [targetRowId, setTargetRowId] = useState<number | null>(null);
  const [locationDetails, setLocationDetails] = useState<{
    floorName?: string | null;
    shelfCode?: string | null;
    shelfName?: string | null;
    sectionCode?: string | null;
    rowCode?: string | null;
    barcode?: string | null;
    title?: string | null;
    borrowerName?: string | null;   // ✅ NEW
  } | null>(null);
  const [showActions, setShowActions] = useState(false);
  const [returnLoading, setReturnLoading] = useState(false);
  const [damageLoading, setDamageLoading] = useState(false);

  useEffect(() => {
    let cancelled = false;
    (async () => {
      setLoading(true);
      try {
        const response = await api.get(`/staff/books/locate/${barcode}`);
        if (cancelled) return;
        const data = response.data;
        setFloorData(data.floor_layout);
        setTargetShelfId(data.shelf_id ?? null);
        setTargetSectionId(data.section_id ?? null);
        setTargetRowId(data.row_id ?? null);
        setLocationDetails({
          floorName: data.floor_name ?? data.floor_layout?.name,
          shelfCode: data.shelf_code,
          shelfName: data.shelf_name,
          sectionCode: data.section_code,
          rowCode: data.row_code,
          barcode,
          title: data.book_title ?? data.title ?? null,
          borrowerName: data.borrower_name ?? null,   // ✅ NEW
        });
      } catch (error: any) {
        if (cancelled) return;
        Alert.alert(
          'Error',
          error.response?.data?.message || 'Failed to locate book',
          [{ text: 'OK', onPress: () => navigation.goBack() }]
        );
      } finally {
        if (!cancelled) setLoading(false);
      }
    })();
    return () => {
      cancelled = true;
    };
  }, [barcode, navigation]);

  const processReturn = async (isDamaged: boolean) => {
    const setLoadingState = isDamaged ? setDamageLoading : setReturnLoading;
    setLoadingState(true);
    try {
      const endpoint = isDamaged ? '/staff/return-with-damage' : '/staff/return';
      const response = await api.post(endpoint, { barcode });
      setShowActions(false);
      Alert.alert('Success', response.data.message, [
        { text: 'OK', onPress: () => navigation.navigate('MainTabs') },
      ]);
    } catch (error: any) {
      Alert.alert('Error', error.response?.data?.message || 'Something went wrong');
    } finally {
      setLoadingState(false);
    }
  };

  // ✅ NEW: Only trigger the return action sheet if hideConfirm is not set.
  // When opened from Manual Borrowing, this is view-only.
  const handleBookLocated = () => {
    if (hideConfirm) return;
    setShowActions(true);
  };

  return (
    <SafeAreaView style={styles.safe}>
      <StatusBar barStyle="light-content" backgroundColor={C.deepGreen} />
      <LinearGradient colors={[C.deepGreen, C.midGreen]} style={styles.headerGradient}>
        <TouchableOpacity style={styles.backButton} onPress={() => navigation.goBack()}>
          <Ionicons name="arrow-back" size={24} color="#fff" />
        </TouchableOpacity>
        <Text style={styles.headerTitle}>Book Location</Text>
        <View style={{ width: 40 }} />
      </LinearGradient>

      {loading ? (
        <View style={styles.center}>
          <ActivityIndicator size="large" color={C.deepGreen} />
          <Text style={styles.loadingText}>Locating book…</Text>
        </View>
      ) : floorData ? (
        <View style={styles.mapContainer}>
          <FloorLayoutViewer
            floorData={floorData}
            enableZoom
            highlightedShelfIds={targetShelfId ? new Set([targetShelfId]) : undefined}
            highlightedSectionId={targetSectionId}
            highlightedRowId={targetRowId}
            filterActive={true}
            locationDetails={locationDetails}
            onBookLocated={handleBookLocated}
            hideLocatedButton={hideConfirm}
          />
        </View>
      ) : (
        <View style={styles.center}>
          <Text style={styles.loadingText}>No location found</Text>
        </View>
      )}

      {/* ✅ Only render the action sheet modal if hideConfirm is NOT set */}
      {!hideConfirm && (
        <Modal
          visible={showActions}
          transparent
          animationType="slide"
          onRequestClose={() => setShowActions(false)}
        >
          <View style={{ flex: 1 }}>
            <TouchableOpacity
              style={styles.overlay}
              activeOpacity={1}
              onPress={() => setShowActions(false)}
            />
            <View style={styles.sheet}>
              <View style={styles.handle} />
              <View style={styles.sheetHead}>
                <Text style={styles.sheetTitle}>Complete Return</Text>
                <TouchableOpacity
                  onPress={() => setShowActions(false)}
                  style={styles.sheetClose}
                >
                  <Ionicons name="close" size={18} color={C.muted} />
                </TouchableOpacity>
              </View>

              <ScrollView
                showsVerticalScrollIndicator={false}
                contentContainerStyle={styles.sheetBody}
              >
                <Text style={styles.sheetSubtitle}>
                  Confirm the book was found, then choose how to process the return.
                </Text>

                <TouchableOpacity
                  style={[styles.returnBtn, returnLoading && styles.disabled]}
                  onPress={() => processReturn(false)}
                  disabled={returnLoading || damageLoading}
                >
                  {returnLoading ? (
                    <ActivityIndicator color="#fff" />
                  ) : (
                    <>
                      <Ionicons name="checkmark-circle-outline" size={20} color="#fff" />
                      <Text style={styles.returnBtnText}>Return Book</Text>
                    </>
                  )}
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.damageBtn}
                  onPress={() => {
                    setShowActions(false);
                    navigation.navigate('DamageScreen', { barcode, title: locationDetails?.title ?? undefined,borrowerName: locationDetails?.borrowerName ?? undefined, });///// ✅ NEW: pass title
                  }}
                >
                  <Ionicons name="warning-outline" size={20} color="#fff" />
                  <Text style={styles.damageBtnText}>Report Damage & Return</Text>
                </TouchableOpacity>
              </ScrollView>
            </View>
          </View>
        </Modal>
      )}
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
  center: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
    gap: 12,
  },
  loadingText: {
    color: C.muted,
    fontSize: 15,
  },
  mapContainer: {
    flex: 1,
    margin: 16,
    backgroundColor: C.white,
    borderRadius: 24,
    overflow: 'hidden',
    borderWidth: 1,
    borderColor: '#e2e8f0',
  },
  overlay: {
    position: 'absolute',
    top: 0,
    left: 0,
    right: 0,
    bottom: 0,
    backgroundColor: 'rgba(0,0,0,0.38)',
  },
  sheet: {
    position: 'absolute',
    left: 0,
    right: 0,
    bottom: 0,
    backgroundColor: C.white,
    borderTopLeftRadius: 24,
    borderTopRightRadius: 24,
    maxHeight: '55%',
    paddingBottom: Platform.OS === 'ios' ? 28 : 16,
    shadowColor: '#000',
    shadowOpacity: 0.2,
    shadowRadius: 20,
    shadowOffset: { width: 0, height: -4 },
    elevation: 16,
  },
  handle: {
    width: 38,
    height: 4,
    borderRadius: 2,
    backgroundColor: C.border,
    alignSelf: 'center',
    marginTop: 10,
    marginBottom: 2,
  },
  sheetHead: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingHorizontal: 18,
    paddingVertical: 14,
    borderBottomWidth: 1,
    borderBottomColor: C.border,
    gap: 8,
  },
  sheetTitle: {
    fontSize: 15,
    fontWeight: '800',
    color: C.deepGreen,
    flex: 1,
  },
  sheetClose: {
    width: 30,
    height: 30,
    borderRadius: 15,
    backgroundColor: C.bg,
    alignItems: 'center',
    justifyContent: 'center',
  },
  sheetBody: {
    padding: 18,
    gap: 12,
  },
  sheetSubtitle: {
    fontSize: 14,
    color: C.muted,
    marginBottom: 4,
    lineHeight: 20,
  },
  returnBtn: {
    backgroundColor: C.blue,
    paddingVertical: 14,
    borderRadius: 40,
    alignItems: 'center',
    flexDirection: 'row',
    justifyContent: 'center',
    gap: 8,
  },
  returnBtnText: {
    color: '#fff',
    fontSize: 16,
    fontWeight: '600',
  },
  damageBtn: {
    backgroundColor: C.red,
    paddingVertical: 14,
    borderRadius: 40,
    alignItems: 'center',
    flexDirection: 'row',
    justifyContent: 'center',
    gap: 8,
  },
  damageBtnText: {
    color: '#fff',
    fontSize: 14,
    fontWeight: '600',
  },
  disabled: {
    opacity: 0.7,
  },
});