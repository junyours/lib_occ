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
import FloorLayoutViewer from '../components/FloorLayoutViewer';

const C = {
    deepGreen: '#0f4c2a',
    midGreen: '#1a7a42',
    brightGreen: '#22c55e',
    bg: '#f4fbf6',
    white: '#fff',
    muted: '#5a7265',
    blue: '#2563eb',
};

type Props = {
    navigation: NativeStackNavigationProp<RootStackParamList>;
};

export default function LocateBookScreen({ navigation }: Props) {
    const [showScanner, setShowScanner] = useState(false);
    const [permission, requestPermission] = useCameraPermissions();
    const [scanned, setScanned] = useState(false);
    const [barcode, setBarcode] = useState('');
    const [loading, setLoading] = useState(false);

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
    } | null>(null);

    const openScanner = async () => {
        const result = await requestPermission();
        if (result.granted) {
            setScanned(false);
            setShowScanner(true);
        } else {
            Alert.alert('Permission Denied', 'Camera permission is required to scan barcodes');
        }
    };

    const locateBook = async (code: string) => {
        if (!code.trim()) {
            Alert.alert('Error', 'Please enter a barcode');
            return;
        }
        setLoading(true);
        setFloorData(null);
        setTargetShelfId(null);
        setTargetSectionId(null);
        setTargetRowId(null);
        setLocationDetails(null);
        try {
            const response = await api.get(`/staff/books/locate/${code}`);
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
                barcode: code.trim(),
            });
        } catch (error: any) {
            Alert.alert('Error', error.response?.data?.message || 'Failed to locate book');
        } finally {
            setLoading(false);
            setShowScanner(false);
            setScanned(false);
        }
    };

    const handleBarCodeScanned = ({ data }: { data: string }) => {
        if (scanned) return;
        setScanned(true);
        setBarcode(data);
        locateBook(data);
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
                <Text style={styles.headerTitle}>Locate Book</Text>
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

                    <View style={{ flexDirection: 'row', gap: 10, marginBottom: 16 }}>
                        <TextInput
                            style={[styles.input, { flex: 1, marginBottom: 0 }]}
                            placeholder="Enter book barcode"
                            placeholderTextColor={C.muted}
                            value={barcode}
                            onChangeText={setBarcode}
                            autoCapitalize="none"
                            onSubmitEditing={() => locateBook(barcode)}
                        />
                        <TouchableOpacity
                            style={[styles.submitButton, loading && styles.disabledButton, { flex: 0, paddingHorizontal: 20 }]}
                            onPress={() => locateBook(barcode)}
                            disabled={loading}
                        >
                            {loading ? (
                                <ActivityIndicator color="#fff" />
                            ) : (
                                <Ionicons name="search" size={20} color="#fff" />
                            )}
                        </TouchableOpacity>
                    </View>
                </View>

                {floorData ? (
                    <View style={styles.mapContainer}>
                        <FloorLayoutViewer
                            floorData={floorData}
                            enableZoom
                            highlightedShelfIds={targetShelfId ? new Set([targetShelfId]) : undefined}
                            highlightedSectionId={targetSectionId}
                            highlightedRowId={targetRowId}
                            filterActive={true}
                            locationDetails={locationDetails}
                        />
                    </View>
                ) : (
                    <View style={[styles.card, styles.emptyBox]}>
                        <Ionicons name="map-outline" size={32} color={C.muted} style={{ opacity: 0.5, marginBottom: 8 }} />
                        <Text style={{ color: C.muted, opacity: 0.8 }}>Scan a barcode to see book location</Text>
                    </View>
                )}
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
        padding: 16,
    },
    card: {
        backgroundColor: C.white,
        borderRadius: 24,
        padding: 20,
        shadowColor: '#000',
        shadowOpacity: 0.05,
        shadowRadius: 10,
        elevation: 4,
        marginBottom: 16,
    },
    scanButton: {
        backgroundColor: C.deepGreen,
        flexDirection: 'row',
        alignItems: 'center',
        justifyContent: 'center',
        gap: 10,
        paddingVertical: 14,
        borderRadius: 40,
    },
    scanButtonText: {
        color: '#fff',
        fontSize: 16,
        fontWeight: '600',
    },
    divider: {
        flexDirection: 'row',
        alignItems: 'center',
        marginVertical: 16,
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
        marginBottom: 16,
    },
    submitButton: {
        backgroundColor: C.blue,
        paddingVertical: 14,
        borderRadius: 16,
        alignItems: 'center',
        justifyContent: 'center',
    },
    disabledButton: {
        opacity: 0.7,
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
    mapContainer: {
        flex: 1,
        backgroundColor: '#fff',
        borderRadius: 24,
        overflow: 'hidden',
        borderWidth: 1,
        borderColor: '#e2e8f0',
    },
    emptyBox: {
        flex: 1,
        alignItems: 'center',
        justifyContent: 'center',
        backgroundColor: 'transparent',
        borderColor: '#e2e8f0',
        borderWidth: 1,
        elevation: 0,
    }
});
