import React, { useState, useEffect } from 'react';
import {
  View,
  Text,
  TouchableOpacity,
  ActivityIndicator,
  Alert,
  StyleSheet,
  ScrollView,
  Dimensions,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import Svg, { Rect, Text as SvgText, G, Circle, Image as SvgImage } from 'react-native-svg';
import { Ionicons } from '@expo/vector-icons';
import { RouteProp } from '@react-navigation/native';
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

const SCREEN_WIDTH = Dimensions.get('window').width;
const SCREEN_HEIGHT = Dimensions.get('window').height;

// Editor canvas native coordinate space
const EDITOR_W = 1000;
const EDITOR_H = 650;

// Base fit scale (fits horizontally)
const FIT_SCALE = SCREEN_WIDTH / EDITOR_W;
// Cover scale to prevent whitespace vertically (accounting for header & footer)
const COVER_SCALE = Math.max(SCREEN_WIDTH / EDITOR_W, (SCREEN_HEIGHT - 250) / EDITOR_H);
const INITIAL_SCALE = COVER_SCALE;

type LocateBookScreenProps = {
  route: RouteProp<RootStackParamList, 'LocateBook'>;
  navigation: NativeStackNavigationProp<RootStackParamList, 'LocateBook'>;
};

export default function LocateBookScreen({ route, navigation }: LocateBookScreenProps) {
const {borrowingId, bookId, location, type = 'borrowed_in',} = route.params;
  const [loading, setLoading] = useState(true);
  const [floorData, setFloorData] = useState<any>(null);
  const [activeShelfId, setActiveShelfId] = useState<number | null>(null);
  const [activeSectionId, setActiveSectionId] = useState<number | null>(null);
  const [activeRowId, setActiveRowId] = useState<number | null>(null);
  const [sectionCode, setSectionCode] = useState<string>('');
  const [rowCode, setRowCode] = useState<string>('');
  const [zoom, setZoom] = useState(INITIAL_SCALE);

  const zoomIn = () => setZoom(z => Math.min(z + 0.3, 3));
  const zoomOut = () => setZoom(z => Math.max(z - 0.3, FIT_SCALE * 0.5));
  const zoomReset = () => setZoom(INITIAL_SCALE);

  useEffect(() => {
    fetchBookAndFloorMap();
  }, [bookId]);

  const fetchBookAndFloorMap = async () => {
    try {
      setLoading(true);

      const bookRes = await api.get(`/borrower/books/${bookId}`);
      const book = bookRes.data;

      // ✅ SAFE EXTRACTION (Base sa Book Model nga 'row')
      const activeRow = book?.row || null;
      const activeSec = activeRow?.section || null;
      const activeShelf = activeSec?.shelf || null;

      // ✅ GAMIT ANG 'floor_layout' nga gi-attach sa backend (book.floor_layout)
      const layout = book?.floor_layout || activeShelf?.floorLayout || activeShelf?.floor_layout || null;

      console.log('BOOK RESPONSE:', JSON.stringify(book, null, 2));
      console.log('FLOOR LAYOUT:', JSON.stringify(layout, null, 2));
      console.log('BACKGROUND IMAGE:', layout?.image_url);
      
      setActiveShelfId(activeShelf?.id || null);
      setActiveSectionId(activeSec?.id || null);
      setActiveRowId(activeRow?.id || null);

      // Store section code and row code for header/badge display
      setSectionCode(activeSec?.section_code || activeSec?.label || 'N/A');
      setRowCode(activeRow?.row_code || '');

      if (!layout) {
        Alert.alert('Notice', 'This book is not assigned to a floor layout.');
        setFloorData(null);
      } else {
        setFloorData(layout);
      }
    } catch (error: any) {
      console.error('Failed to load book map:', error);
      Alert.alert('Error', 'Unable to fetch map layout details.');
    } finally {
      setLoading(false);
    }
  };

  const handleFound = async () => {
    try {
      // Borrow-In ra ang motawag sa located API.
      // Borrow-Out magpabilin sa APPROVED status para makita sa staff barcode scan.
      if (type === 'borrowed_in') {
        await api.put(`/borrower/borrowings/${borrowingId}/located`);
      }

      Alert.alert(
        'Book Located',
        'Please proceed to the Second Floor Staff Desk. The staff will scan the book to complete the borrowing process.',
        [
          {
            text: 'OK',
            onPress: () => navigation.goBack(),
          },
        ]
      );
    } catch (error: any) {
      console.error(
        'Failed to confirm location:',
        error.response?.data || error.message
      );

      Alert.alert(
        'Error',
        error.response?.data?.message ||
          'Could not confirm book location. Please try again.'
      );
    }
  };

  // SVG canvas size = editor space scaled by current zoom
  const svgW = EDITOR_W * zoom;
  const svgH = EDITOR_H * zoom;

  if (loading) {
    return (
      <SafeAreaView style={styles.center}>
        <ActivityIndicator size="large" color={C.midGreen} />
        <Text style={{ marginTop: 12, color: C.muted }}>Loading floor map...</Text>
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView style={styles.container}>
      {/* Header */}
      <View style={styles.header}>
        <TouchableOpacity onPress={() => navigation.goBack()} style={styles.backBtn}>
          <Ionicons name="arrow-back" size={24} color="#fff" />
        </TouchableOpacity>
        <Text style={styles.headerTitle}>Locate Book</Text>
        <View style={{ width: 40 }} />
      </View>

      {/* Floor Map Canvas */}
      {floorData ? (
        <View style={{ flex: 1 }}>
          <ScrollView horizontal style={styles.mapWrapper}>
            <ScrollView>
              <Svg
                width={svgW}
                height={svgH}
                viewBox={`0 0 ${EDITOR_W} ${EDITOR_H}`}
                preserveAspectRatio="xMidYMid meet"
              >
                {/* 1. Background Image */}
                {floorData?.image_url ? (
                  <SvgImage
                    href={{ uri: floorData.image_url }}
                    x={0}
                    y={0}
                    width={EDITOR_W}
                    height={EDITOR_H}
                    preserveAspectRatio="xMidYMid slice"
                  />
                ) : null}

                {/* 2. Entrance Marker */}
                {floorData.entrance_x != null && floorData.entrance_y != null && (
                  <G>
                    <Circle
                      cx={floorData.entrance_x}
                      cy={floorData.entrance_y}
                      r={10}
                      fill="#10b981"
                      stroke="#047857"
                      strokeWidth={2}
                    />
                    <SvgText
                      x={floorData.entrance_x + 14}
                      y={floorData.entrance_y + 4}
                      fill="#047857"
                      fontSize={12}
                      fontWeight="bold"
                    >
                      Entrance
                    </SvgText>
                  </G>
                )}

                {/* 3. Furniture Objects */}
                {floorData.objects?.map((obj: any, i: number) => {
                  const w = obj.width || 0;
                  const h = obj.height || w;
                  const rotation = obj.rotation || 0;
                  const clr = obj.color || '#94a3b8';

                  return (
                    <G
                      key={`obj-${i}`}
                      transform={`translate(${obj.x_position}, ${obj.y_position}) rotate(${rotation})`}
                    >
                      {obj.type === 'chair' ? (
                        <Circle cx={0} cy={0} r={w / 2} fill={clr} stroke="#fff" strokeWidth={1.5} />
                      ) : (
                        <Rect width={w} height={h} fill={clr} stroke="#fff" strokeWidth={1} rx={3} ry={3} />
                      )}
                      {obj.label && obj.type !== 'chair' && (
                        <SvgText
                          x={w / 2}
                          y={h / 2 + 3}
                          fill="#fff"
                          fontSize={10}
                          fontWeight="bold"
                          textAnchor="middle"
                        >
                          {obj.label}
                        </SvgText>
                      )}
                    </G>
                  );
                })}

                {/* 4. Shelves & Sections */}
                {floorData.shelves?.map((shelf: any) => {
                  const W = shelf.width;
                  const H = shelf.height;
                  const isActiveShelf = String(shelf.id) === String(activeShelfId);
                  const rotation = shelf.rotation || 0;
                  // Match web Konva editor: 22px header, sections start at y=22
                  const HEADER_H = 22;
                  const stripH = shelf.sections?.length ? (H - HEADER_H) / shelf.sections.length : 0;

                  return (
                    <G
                      key={`shelf-${shelf.id}`}
                      transform={`translate(${shelf.x_position}, ${shelf.y_position}) rotate(${rotation})`}
                    >
                      {/* Outer Shelf Rectangle */}
                      <Rect
                        x={0}
                        y={0}
                        width={W}
                        height={H}
                        fill={isActiveShelf ? '#2563eb' : '#1e3a5f'}
                        stroke={isActiveShelf ? '#22c55e' : '#0f2040'}
                        strokeWidth={isActiveShelf ? 3 : 2}
                        rx={4}
                        ry={4}
                      />

                      {/* Section Strips inside Shelf */}
                      {shelf.sections?.map((sec: any, idx: number) => {
                        const isActiveSection = String(sec.id) === String(activeSectionId);
                        const secY = HEADER_H + idx * stripH;
                        const secH = Math.max(1, stripH - 1);
                        const secW = Math.max(0, W - 4);

                        // Rows are slots along the length of a section (shelf level).
                        const rows = (sec.rows || [])
                          .slice()
                          .sort((a: any, b: any) => (a.sort_order || 0) - (b.sort_order || 0));
                        const hasRows = rows.length > 0;

                        // Amber = "the target is one of this section's rows, look closer".
                        // Green = this section itself is the exact target (no rows to narrow down).
                        const secFill = isActiveSection
                          ? (hasRows ? '#fbbf24' : '#22c55e')
                          : sec.color || '#3b82f6';
                        const secOpacity = isActiveSection ? 1 : (isActiveShelf ? 0.85 : 0.5);
                        const rowW = hasRows ? secW / rows.length : secW;

                        return (
                          <G key={`sec-${sec.id}`}>
                            {/* Section background strip */}
                            <Rect
                              x={2}
                              y={secY}
                              width={secW}
                              height={secH}
                              fill={secFill}
                              stroke={isActiveSection ? '#fff' : undefined}
                              strokeWidth={isActiveSection ? 1.5 : 0}
                              opacity={secOpacity}
                              rx={2}
                              ry={2}
                            />

                            {hasRows ? (
                              rows.map((row: any, j: number) => {
                                const isActiveRow = String(row.id) === String(activeRowId);
                                const rowX = 2 + j * rowW;

                                if (isActiveRow) {
                                  return (
                                    <G key={`row-${row.id}`}>
                                      <Rect
                                        x={rowX}
                                        y={secY}
                                        width={rowW}
                                        height={secH}
                                        fill="#22c55e"
                                        stroke="#fff"
                                        strokeWidth={1.5}
                                        rx={2}
                                        ry={2}
                                      />
                                      <SvgText
                                        x={4}
                                        y={secY + 11}
                                        fill="#000"
                                        fontSize={9}
                                        fontWeight="bold"
                                      >
                                        {`📌 ${sec.section_code || ''}${rowCode ? ` (Row ${rowCode})` : ''}`}
                                      </SvgText>
                                    </G>
                                  );
                                }

                                // Thin divider between row cells (skip before the first cell)
                                return j > 0 ? (
                                  <Rect
                                    key={`divider-${row.id}`}
                                    x={rowX}
                                    y={secY}
                                    width={0.5}
                                    height={secH}
                                    fill="rgba(255,255,255,0.4)"
                                  />
                                ) : null;
                              })
                            ) : (
                              isActiveSection && (
                                <SvgText
                                  x={4}
                                  y={secY + 11}
                                  fill="#000"
                                  fontSize={9}
                                  fontWeight="bold"
                                >
                                  {`📌 ${sec.section_code || ''}`}
                                </SvgText>
                              )
                            )}
                          </G>
                        );
                      })}

                      {/* Shelf Code Label — matches web editor: y=13, fontSize 9/11 */}
                      <SvgText
                        x={W / 2}
                        y={13}
                        fill={isActiveShelf ? '#fef3c7' : '#fff'}
                        fontSize={isActiveShelf ? 11 : 9}
                        fontWeight="bold"
                        textAnchor="middle"
                      >
                        {shelf.code || ''}
                      </SvgText>
                    </G>
                  );
                })}
              </Svg>
            </ScrollView>
          </ScrollView>

          {/* Zoom Controls */}
          <View style={styles.zoomControls}>
            <TouchableOpacity style={styles.zoomBtn} onPress={zoomIn}>
              <Ionicons name="add" size={22} color={C.deepGreen} />
            </TouchableOpacity>
            <TouchableOpacity style={[styles.zoomBtn, { marginTop: 2 }]} onPress={zoomReset}>
              <Ionicons name="scan-outline" size={18} color={C.deepGreen} />
            </TouchableOpacity>
            <TouchableOpacity style={[styles.zoomBtn, { marginTop: 2 }]} onPress={zoomOut}>
              <Ionicons name="remove" size={22} color={C.deepGreen} />
            </TouchableOpacity>
          </View>
        </View>
      ) : (
        <View style={styles.center}>
          <Ionicons name="map-outline" size={48} color={C.muted} />
          <Text style={{ color: C.muted, marginTop: 12, textAlign: 'center' }}>
            No floor map available for this book.
          </Text>
        </View>
      )}

      {/* Target Status Bar */}
      {activeShelfId && (
        <View style={styles.statusBadge}>
          <Text style={styles.statusBadgeText}>
            Target Section: <Text style={{ fontWeight: 'bold', color: '#22c55e' }}>{sectionCode}</Text>
            {rowCode ? (
              <>
                {' '}— Row: <Text style={{ fontWeight: 'bold', color: '#22c55e' }}>{rowCode}</Text>
              </>
            ) : null}
            {' '}(Highlighted in green)
          </Text>
        </View>
      )}

      {/* Footer Controls */}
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
  mapWrapper: { flex: 1, backgroundColor: '#f1f5f9' },
  zoomControls: {
    position: 'absolute',
    right: 12,
    bottom: 12,
    backgroundColor: 'rgba(255,255,255,0.92)',
    borderRadius: 14,
    padding: 6,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.15,
    shadowRadius: 6,
    elevation: 4,
    alignItems: 'center',
    gap: 2,
  },
  zoomBtn: {
    width: 40,
    height: 40,
    borderRadius: 10,
    backgroundColor: C.lightGreen,
    alignItems: 'center',
    justifyContent: 'center',
  },
  statusBadge: {
    backgroundColor: 'rgba(15, 76, 42, 0.95)',
    paddingVertical: 8,
    paddingHorizontal: 12,
    alignItems: 'center',
  },
  statusBadgeText: { color: '#fff', fontSize: 13, fontWeight: '500' },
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