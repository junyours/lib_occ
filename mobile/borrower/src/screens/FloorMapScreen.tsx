import React, { useState, useEffect, useCallback, useRef } from 'react';
import {
    View,
    Text,
    TouchableOpacity,
    ActivityIndicator,
    StyleSheet,
    ScrollView,
    FlatList,
    ListRenderItem,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import api from '../api/client';
import FloorLayoutViewer, {
    FIT_SCALE,
    COVER_SCALE,
} from '../components/FloorLayoutViewer';

/* ── Colour palette ─────────────────────────────────────────── */
const C = {
    deepGreen: '#0f4c2a',
    midGreen: '#1a7a42',
    lightGreen: '#dcfce7',
    muted: '#5a7265',
    border: '#c6e8d4',
    white: '#ffffff',
    bg: '#f4fbf6',
    hlGreen: '#16a34a',
    hlGreenLight: '#dcfce7',
};

/* ── Types ──────────────────────────────────────────────────── */
interface FloorSummary {
    id: number;
    name: string;
}

interface Category {
    id: number;
    name: string;
}

/* ── Component ──────────────────────────────────────────────── */
export default function FloorMapScreen() {
    const [categories, setCategories] = useState<Category[]>([]);
    const [matchingFloors, setMatchingFloors] = useState<FloorSummary[]>([]);
    const [floorData, setFloorData] = useState<any>(null);

    const [selectedCategoryIds, setSelectedCategoryIds] = useState<Set<number>>(new Set());
    const [activeFloorId, setActiveFloorId] = useState<number | null>(null);
    const [highlightedShelfIds, setHighlightedShelfIds] = useState<Set<number>>(new Set());

    const [loadingCategories, setLoadingCategories] = useState(true);
    const [loadingFloors, setLoadingFloors] = useState(false);
    const [loadingLayout, setLoadingLayout] = useState(false);
    const [zoom, setZoom] = useState(COVER_SCALE);

    const floorBadgeRef = useRef<FlatList>(null);
    const hasFilter = selectedCategoryIds.size > 0;

    /* ── Initial categories ─────────────────────────────────── */
    useEffect(() => {
        (async () => {
            try {
                const catsRes = await api.get('/borrower/categories');
                setCategories(catsRes.data);
            } catch (e) {
                console.error('FloorMapScreen categories fetch error:', e);
            } finally {
                setLoadingCategories(false);
            }
        })();
    }, []);

    /* ── Fetch floors that match selected categories ────────── */
    useEffect(() => {
        if (!hasFilter) {
            setMatchingFloors([]);
            setActiveFloorId(null);
            setFloorData(null);
            setHighlightedShelfIds(new Set());
            return;
        }

        let cancelled = false;

        const fetchMatchingFloors = async () => {
            setLoadingFloors(true);
            try {
                const res = await api.get('/borrower/floor-layouts', {
                    params: { category_ids: Array.from(selectedCategoryIds) },
                });
                if (cancelled) return;

                const floors: FloorSummary[] = res.data || [];
                setMatchingFloors(floors);

                // Keep current floor if it still matches; otherwise pick the first.
                // Do NOT clear floorData here — if the floor id stays the same,
                // the layout effect won't re-run and the map would stay empty.
                setActiveFloorId(prev => {
                    if (floors.length === 0) return null;
                    if (prev != null && floors.some(f => f.id === prev)) return prev;
                    return floors[0].id;
                });
            } catch (e) {
                console.error('FloorMapScreen matching floors fetch error:', e);
                if (!cancelled) {
                    setMatchingFloors([]);
                    setActiveFloorId(null);
                    setFloorData(null);
                }
            } finally {
                if (!cancelled) setLoadingFloors(false);
            }
        };

        fetchMatchingFloors();
        return () => {
            cancelled = true;
        };
    }, [selectedCategoryIds, hasFilter]);

    /* ── Load layout when active floor changes ──────────────── */
    useEffect(() => {
        if (activeFloorId == null) {
            setFloorData(null);
            return;
        }

        let cancelled = false;

        const fetchLayout = async () => {
            setLoadingLayout(true);
            setZoom(COVER_SCALE);
            try {
                const res = await api.get(`/borrower/floor-layouts/${activeFloorId}`);
                if (!cancelled) setFloorData(res.data);
            } catch (e) {
                console.error('FloorMapScreen layout fetch error:', e);
                if (!cancelled) setFloorData(null);
            } finally {
                if (!cancelled) setLoadingLayout(false);
            }
        };

        fetchLayout();
        return () => {
            cancelled = true;
        };
    }, [activeFloorId]);

    /* ── Highlight shelves matching selected categories ─────── */
    useEffect(() => {
        if (!floorData || !hasFilter) {
            setHighlightedShelfIds(new Set());
            return;
        }

        const matched = new Set<number>(
            (floorData.shelves || [])
                .filter((s: any) => {
                    const ids: number[] = s.category_ids || [];
                    return ids.some(id => selectedCategoryIds.has(id));
                })
                .map((s: any) => s.id as number)
        );
        setHighlightedShelfIds(matched);
    }, [selectedCategoryIds, floorData, hasFilter]);

    /* ── Zoom helpers ───────────────────────────────────────── */
    const zoomIn = () => setZoom(z => Math.min(z + 0.3, 3));
    const zoomOut = () => setZoom(z => Math.max(z - 0.3, FIT_SCALE * 0.5));
    const zoomReset = () => setZoom(COVER_SCALE);

    /* ── Category chip toggle ───────────────────────────────── */
    const toggleCategory = useCallback((id: number | null) => {
        if (id === null) {
            setSelectedCategoryIds(new Set());
            return;
        }
        setSelectedCategoryIds(prev => {
            const next = new Set(prev);
            if (next.has(id)) next.delete(id);
            else next.add(id);
            return next;
        });
    }, []);

    const renderCategoryChip: ListRenderItem<Category> = useCallback(
        ({ item }) => {
            const active = selectedCategoryIds.has(item.id);
            return (
                <TouchableOpacity
                    style={[styles.catChip, active && styles.catChipActive]}
                    onPress={() => toggleCategory(item.id)}
                    activeOpacity={0.75}
                >
                    <Text style={[styles.catChipText, active && styles.catChipTextActive]}>
                        {item.name}
                    </Text>
                </TouchableOpacity>
            );
        },
        [selectedCategoryIds, toggleCategory]
    );

    const renderFloorBadge: ListRenderItem<FloorSummary> = useCallback(
        ({ item }) => {
            const active = item.id === activeFloorId;
            return (
                <TouchableOpacity
                    style={[styles.floorBadge, active && styles.floorBadgeActive]}
                    onPress={() => setActiveFloorId(item.id)}
                    activeOpacity={0.8}
                >
                    <Ionicons
                        name={active ? 'map' : 'map-outline'}
                        size={14}
                        color={active ? C.white : C.deepGreen}
                    />
                    <Text style={[styles.floorBadgeText, active && styles.floorBadgeTextActive]}>
                        {item.name}
                    </Text>
                </TouchableOpacity>
            );
        },
        [activeFloorId]
    );

    const selectedCategoryNames = categories
        .filter(c => selectedCategoryIds.has(c.id))
        .map(c => c.name)
        .join(', ');

    /* ── Render ─────────────────────────────────────────────── */
    if (loadingCategories) {
        return (
            <SafeAreaView style={styles.center}>
                <ActivityIndicator size="large" color={C.midGreen} />
                <Text style={styles.loadingText}>Loading categories…</Text>
            </SafeAreaView>
        );
    }

    return (
        <SafeAreaView style={styles.container} edges={['top']}>
            {/* ── Header ── */}
            <View style={styles.header}>
                <Ionicons name="map" size={20} color="#fff" />
                <Text style={styles.headerTitle}>Floor Map</Text>
            </View>

            {/* ── Category Filter ── */}
            <View style={styles.sectionBlock}>
                <Text style={styles.sectionLabel}>Filter by Category</Text>
                <FlatList
                    data={categories}
                    keyExtractor={item => String(item.id)}
                    renderItem={renderCategoryChip}
                    horizontal
                    showsHorizontalScrollIndicator={false}
                    contentContainerStyle={styles.chipRow}
                />
            </View>

            {/* ── Matching floor badges (only when filtering) ── */}
            {hasFilter && (
                <View style={styles.floorBadgeBlock}>
                    <View style={styles.filterSummary}>
                        <Ionicons name="funnel" size={13} color={C.hlGreen} />
                        <Text style={styles.filterSummaryText} numberOfLines={1}>
                            {selectedCategoryNames}
                            {loadingFloors
                                ? '…'
                                : matchingFloors.length === 0
                                    ? ' — no floors found'
                                    : ` — ${matchingFloors.length} floor${matchingFloors.length !== 1 ? 's' : ''}`}
                        </Text>
                        <TouchableOpacity
                            style={styles.clearBtn}
                            onPress={() => toggleCategory(null)}
                            activeOpacity={0.7}
                        >
                            <Ionicons name="close-circle" size={15} color={C.hlGreen} />
                            <Text style={styles.clearBtnText}>Clear</Text>
                        </TouchableOpacity>
                    </View>

                    {!loadingFloors && matchingFloors.length > 0 && (
                        <FlatList
                            ref={floorBadgeRef}
                            data={matchingFloors}
                            keyExtractor={item => String(item.id)}
                            renderItem={renderFloorBadge}
                            horizontal
                            showsHorizontalScrollIndicator={false}
                            contentContainerStyle={styles.floorBadgeRow}
                        />
                    )}
                </View>
            )}

            {/* ── Map Canvas ── */}
            <View style={{ flex: 1 }}>
                {!hasFilter ? (
                    <View style={styles.center}>
                        <View style={styles.emptyIconWrap}>
                            <Ionicons name="options-outline" size={36} color={C.midGreen} />
                        </View>
                        <Text style={styles.emptyTitle}>Choose a category</Text>
                        <Text style={styles.emptyText}>
                            Select one or more categories above to find floors that have matching shelves.
                        </Text>
                    </View>
                ) : loadingFloors || loadingLayout ? (
                    <View style={styles.center}>
                        <ActivityIndicator size="large" color={C.midGreen} />
                        <Text style={styles.loadingText}>
                            {loadingFloors ? 'Finding floors…' : 'Loading map…'}
                        </Text>
                    </View>
                ) : floorData ? (
                    <>
                        <ScrollView horizontal style={styles.mapWrapper}>
                            <ScrollView>
                                <FloorLayoutViewer
                                    floorData={floorData}
                                    zoom={zoom}
                                    highlightedShelfIds={highlightedShelfIds}
                                    filterActive={true}
                                />
                            </ScrollView>
                        </ScrollView>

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

                        <View style={styles.legend}>
                            <View style={styles.legendItem}>
                                <View style={[styles.legendDot, { backgroundColor: '#1e3a5f' }]} />
                                <Text style={styles.legendText}>Shelf</Text>
                            </View>
                            <View style={styles.legendItem}>
                                <View style={[styles.legendDot, { backgroundColor: C.hlGreen }]} />
                                <Text style={styles.legendText}>Matches category</Text>
                            </View>
                            {highlightedShelfIds.size > 0 && (
                                <Text style={styles.legendCount}>
                                    {highlightedShelfIds.size} match{highlightedShelfIds.size !== 1 ? 'es' : ''}
                                </Text>
                            )}
                        </View>
                    </>
                ) : (
                    <View style={styles.center}>
                        <Ionicons name="map-outline" size={48} color={C.muted} />
                        <Text style={styles.emptyTitle}>No floors found</Text>
                        <Text style={styles.emptyText}>
                            None of the floor layouts have shelves for the selected categories.
                        </Text>
                    </View>
                )}
            </View>
        </SafeAreaView>
    );
}

/* ── Styles ─────────────────────────────────────────────────── */
const styles = StyleSheet.create({
    container: { flex: 1, backgroundColor: C.bg },

    center: { flex: 1, justifyContent: 'center', alignItems: 'center', padding: 28 },
    loadingText: { marginTop: 12, color: C.muted },
    emptyIconWrap: {
        width: 72,
        height: 72,
        borderRadius: 36,
        backgroundColor: C.lightGreen,
        alignItems: 'center',
        justifyContent: 'center',
        marginBottom: 14,
    },
    emptyTitle: {
        fontSize: 17,
        fontWeight: '800',
        color: C.deepGreen,
        marginBottom: 6,
        textAlign: 'center',
    },
    emptyText: { color: C.muted, textAlign: 'center', lineHeight: 20, fontSize: 13 },

    header: {
        backgroundColor: C.deepGreen,
        flexDirection: 'row',
        alignItems: 'center',
        gap: 8,
        paddingHorizontal: 16,
        paddingVertical: 12,
    },
    headerTitle: { fontSize: 18, fontWeight: 'bold', color: '#fff' },

    sectionBlock: {
        backgroundColor: C.white,
        paddingVertical: 10,
        borderBottomWidth: 1,
        borderBottomColor: C.border,
    },
    sectionLabel: {
        fontSize: 11,
        fontWeight: '600',
        color: C.muted,
        textTransform: 'uppercase',
        letterSpacing: 0.6,
        paddingHorizontal: 16,
        marginBottom: 7,
    },

    chipRow: { paddingHorizontal: 16, gap: 8 },
    catChip: {
        paddingVertical: 6,
        paddingHorizontal: 14,
        borderRadius: 99,
        backgroundColor: '#f1f5f9',
        borderWidth: 1.5,
        borderColor: '#e2e8f0',
    },
    catChipActive: {
        backgroundColor: C.hlGreenLight,
        borderColor: C.hlGreen,
    },
    catChipText: { fontSize: 13, fontWeight: '500', color: '#64748b' },
    catChipTextActive: { color: C.deepGreen, fontWeight: '700' },

    floorBadgeBlock: {
        backgroundColor: '#f0fdf4',
        borderBottomWidth: 1,
        borderBottomColor: '#bbf7d0',
        paddingBottom: 10,
    },
    filterSummary: {
        flexDirection: 'row',
        alignItems: 'center',
        gap: 6,
        paddingHorizontal: 14,
        paddingTop: 8,
        paddingBottom: 8,
    },
    filterSummaryText: { fontSize: 12, color: C.deepGreen, flex: 1, fontWeight: '600' },
    clearBtn: {
        flexDirection: 'row',
        alignItems: 'center',
        gap: 4,
        backgroundColor: '#dcfce7',
        paddingHorizontal: 8,
        paddingVertical: 4,
        borderRadius: 12,
        marginLeft: 8,
    },
    clearBtnText: { fontSize: 11, fontWeight: '600', color: C.hlGreen },

    floorBadgeRow: { paddingHorizontal: 14, gap: 8 },
    floorBadge: {
        flexDirection: 'row',
        alignItems: 'center',
        gap: 6,
        paddingVertical: 8,
        paddingHorizontal: 14,
        borderRadius: 14,
        backgroundColor: C.white,
        borderWidth: 1.5,
        borderColor: C.border,
    },
    floorBadgeActive: {
        backgroundColor: C.deepGreen,
        borderColor: C.deepGreen,
    },
    floorBadgeText: { fontSize: 13, fontWeight: '700', color: C.deepGreen },
    floorBadgeTextActive: { color: C.white },

    mapWrapper: { flex: 1, backgroundColor: '#f1f5f9' },

    zoomControls: {
        position: 'absolute',
        right: 12,
        bottom: 52,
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

    legend: {
        flexDirection: 'row',
        alignItems: 'center',
        gap: 16,
        paddingHorizontal: 14,
        paddingVertical: 8,
        backgroundColor: 'rgba(255,255,255,0.9)',
        borderTopWidth: 1,
        borderTopColor: C.border,
    },
    legendItem: { flexDirection: 'row', alignItems: 'center', gap: 6 },
    legendDot: { width: 12, height: 12, borderRadius: 3 },
    legendText: { fontSize: 12, color: C.muted, fontWeight: '500' },
    legendCount: {
        marginLeft: 'auto',
        fontSize: 11,
        fontWeight: '700',
        color: C.hlGreen,
    },
});
