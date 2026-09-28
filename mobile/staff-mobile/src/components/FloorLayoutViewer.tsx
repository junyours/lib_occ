import React, { useEffect, useState } from 'react';
import {
    View,
    Text,
    TouchableOpacity,
    StyleSheet,
    Dimensions,
    ScrollView,
} from 'react-native';
import Svg, {
    Rect,
    Text as SvgText,
    G,
    Circle,
    Image as SvgImage,
} from 'react-native-svg';
import { Ionicons } from '@expo/vector-icons';

// ── Canvas constants (match web Konva editor) ──────────────────────────────
export const EDITOR_W = 1000;
export const EDITOR_H = 650;
const HEADER_H = 22; // shelf header row height (px in editor space)

const SCREEN_WIDTH = Dimensions.get('window').width;
export const FIT_SCALE = SCREEN_WIDTH / EDITOR_W;
export const COVER_SCALE = Math.max(
    SCREEN_WIDTH / EDITOR_W,
    (Dimensions.get('window').height - 260) / EDITOR_H
);

const MIN_ZOOM = FIT_SCALE * 0.6;
const MAX_ZOOM = 3;
const ZOOM_STEP = 0.25;

export type LocationDetails = {
    floorName?: string | null;
    shelfCode?: string | null;
    shelfName?: string | null;
    sectionCode?: string | null;
    rowCode?: string | null;
    barcode?: string | null;
};

/** Prefer shelf code; peel redundant "Shelf B – …" prefixes into a clean description. */
function resolveShelfLabel(code?: string | null, name?: string | null) {
    const shelf = (code || '').trim() || null;
    let description: string | null = null;

    if (name?.trim()) {
        let desc = name.trim();
        if (shelf) {
            desc = desc.replace(new RegExp(shelf.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'ig'), '').trim();
        }
        // "Shelf B – Science…" / "Shelf B - Science…"
        desc = desc.replace(/^shelf\s*[a-z0-9_-]*\s*/i, '').trim();
        desc = desc.replace(/^[–—\-–:]\s*/, '').trim();
        if (desc && desc.toLowerCase() !== (shelf || '').toLowerCase()) {
            description = desc;
        }
    }

    return { shelf: shelf || name?.trim() || null, description };
}

// ── Props ──────────────────────────────────────────────────────────────────
interface Props {
    /** Full floor layout object (with shelves → sections → rows, objects, etc.) */
    floorData: any;
    /** Zoom multiplier applied to the SVG canvas (ignored when enableZoom manages zoom) */
    zoom?: number;
    /**
     * Optional set of shelf IDs to highlight.
     * When provided, non-matching shelves are visually dimmed.
     */
    highlightedShelfIds?: Set<number | string>;
    /** Highlight a specific section within the target shelf */
    highlightedSectionId?: number | string | null;
    /** Highlight a specific row within the target section */
    highlightedRowId?: number | string | null;
    /** When true a shelf must match the highlight set to appear bright (filter mode).
     *  When false (default) all shelves are equal brightness. */
    filterActive?: boolean;
    /** When set, shows a "Book Located" button at the bottom of the viewer */
    onBookLocated?: () => void;
    /** Shows floor / shelf / section / row details above the map */
    locationDetails?: LocationDetails | null;
    /** Enables pinch-style zoom buttons and scrollable map */
    enableZoom?: boolean;
    /** ✅ NEW: When true, hides the "Book Located" button at the bottom (used by Manual Borrowing) */
    hideLocatedButton?: boolean;
}

export default function FloorLayoutViewer({
    floorData,
    zoom: zoomProp = FIT_SCALE,
    highlightedShelfIds,
    highlightedSectionId = null,
    highlightedRowId = null,
    filterActive = false,
    onBookLocated,
    locationDetails = null,
    enableZoom = false,
    hideLocatedButton = false,   // ✅ NEW
}: Props) {
    const [zoom, setZoom] = useState(zoomProp);

    useEffect(() => {
        setZoom(enableZoom ? FIT_SCALE : zoomProp);
    }, [floorData?.id, enableZoom, zoomProp]);

    const activeZoom = enableZoom ? zoom : zoomProp;
    const svgW = EDITOR_W * activeZoom;
    const svgH = EDITOR_H * activeZoom;

    const zoomIn = () => setZoom(z => Math.min(z + ZOOM_STEP, MAX_ZOOM));
    const zoomOut = () => setZoom(z => Math.max(z - ZOOM_STEP, MIN_ZOOM));
    const zoomReset = () => setZoom(FIT_SCALE);

    const shelfLabel = locationDetails
        ? resolveShelfLabel(locationDetails.shelfCode, locationDetails.shelfName)
        : { shelf: null, description: null };

    const pathParts = locationDetails
        ? [
            shelfLabel.shelf,
            locationDetails.sectionCode?.trim(),
            locationDetails.rowCode?.trim(),
        ].filter(Boolean) as string[]
        : [];

    const mapSvg = (
        <Svg
            width={svgW}
            height={svgH}
            viewBox={`0 0 ${EDITOR_W} ${EDITOR_H}`}
            preserveAspectRatio="xMidYMid meet"
        >
            {/* 1. Background image */}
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

            {/* 2. Entrance marker */}
            {floorData?.entrance_x != null && floorData?.entrance_y != null && (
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

            {/* 3. Furniture / decoration objects */}
            {floorData?.objects?.map((obj: any, i: number) => {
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

            {/* 4. Shelves */}
            {floorData?.shelves?.map((shelf: any) => {
                const W = shelf.width;
                const H = shelf.height;
                const rotation = shelf.rotation || 0;
                const stripH = shelf.sections?.length
                    ? (H - HEADER_H) / shelf.sections.length
                    : 0;

                const isHighlighted =
                    highlightedShelfIds != null &&
                    highlightedShelfIds.has(shelf.id);
                const isDimmed = filterActive && highlightedShelfIds != null && !isHighlighted;

                const shelfFill = isHighlighted ? '#166534' : '#1e3a5f';
                const shelfStroke = isHighlighted ? '#22c55e' : '#0f2040';
                const shelfStrokeWidth = isHighlighted ? 3 : 2;
                const shelfOpacity = isDimmed ? 0.35 : 1;

                return (
                    <G
                        key={`shelf-${shelf.id}`}
                        transform={`translate(${shelf.x_position}, ${shelf.y_position}) rotate(${rotation})`}
                        opacity={shelfOpacity}
                    >
                        <Rect
                            x={0}
                            y={0}
                            width={W}
                            height={H}
                            fill={shelfFill}
                            stroke={shelfStroke}
                            strokeWidth={shelfStrokeWidth}
                            rx={4}
                            ry={4}
                        />

                        {shelf.sections?.map((sec: any, idx: number) => {
                            const secY = HEADER_H + idx * stripH;
                            const secH = Math.max(1, stripH - 1);
                            const secW = Math.max(0, W - 4);
                            const isActiveSection =
                                isHighlighted &&
                                highlightedSectionId != null &&
                                String(sec.id) === String(highlightedSectionId);
                            const rows = sec.rows || [];
                            const hasRows = rows.length > 0;

                            const secFill = isActiveSection
                                ? (hasRows ? '#fbbf24' : '#22c55e')
                                : (sec.color || '#3b82f6');
                            const secOpacity = isActiveSection ? 1 : isHighlighted ? 0.85 : 0.6;

                            return (
                                <G key={`sec-${sec.id}`}>
                                    <Rect
                                        x={2}
                                        y={secY}
                                        width={secW}
                                        height={secH}
                                        fill={secFill}
                                        opacity={secOpacity}
                                        stroke={isActiveSection ? '#fff' : 'transparent'}
                                        strokeWidth={isActiveSection ? 1.5 : 0}
                                        rx={2}
                                        ry={2}
                                    />

                                    {hasRows
                                        ? rows.map((row: any, j: number) => {
                                            const rowW = secW / rows.length;
                                            const rowX = 2 + j * rowW;
                                            const isActiveRow =
                                                isActiveSection &&
                                                highlightedRowId != null &&
                                                String(row.id) === String(highlightedRowId);

                                            return (
                                                <G key={`row-${row.id}`}>
                                                    {isActiveRow ? (
                                                        <>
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
                                                                x={rowX + 3}
                                                                y={secY + Math.min(12, secH - 2)}
                                                                fill="#052e16"
                                                                fontSize={Math.min(9, Math.max(7, secH - 4))}
                                                                fontWeight="bold"
                                                            >
                                                                {`${sec.section_code || sec.code || ''}${row.row_code ? ` · ${row.row_code}` : ''}`}
                                                            </SvgText>
                                                        </>
                                                    ) : j > 0 ? (
                                                        <Rect
                                                            x={rowX}
                                                            y={secY + 1}
                                                            width={1}
                                                            height={Math.max(1, secH - 2)}
                                                            fill="rgba(255,255,255,0.4)"
                                                        />
                                                    ) : null}
                                                </G>
                                            );
                                        })
                                        : isActiveSection ? (
                                            <SvgText
                                                x={5}
                                                y={secY + Math.min(12, secH - 2)}
                                                fill="#052e16"
                                                fontSize={Math.min(9, Math.max(7, secH - 4))}
                                                fontWeight="bold"
                                            >
                                                {sec.section_code || sec.code || ''}
                                            </SvgText>
                                        ) : null}
                                </G>
                            );
                        })}

                        <SvgText
                            x={W / 2}
                            y={13}
                            fill={isHighlighted ? '#dcfce7' : '#fff'}
                            fontSize={isHighlighted ? 11 : 9}
                            fontWeight="bold"
                            textAnchor="middle"
                        >
                            {shelf.code || ''}
                        </SvgText>
                    </G>
                );
            })}
        </Svg>
    );

    return (
        <View style={styles.wrapper}>
            {locationDetails && pathParts.length > 0 ? (
                <View style={styles.detailsCard}>
                    <View style={styles.detailsHeader}>
                        <View style={styles.pinBadge}>
                            <Ionicons name="navigate" size={14} color="#fff" />
                        </View>
                        <View style={{ flex: 1 }}>
                            <Text style={styles.detailsEyebrow}>Book location</Text>
                            <Text style={styles.floorTitle} numberOfLines={1}>
                                {locationDetails.floorName || 'Floor map'}
                            </Text>
                        </View>
                        {locationDetails.barcode ? (
                            <View style={styles.barcodeChip}>
                                <Ionicons name="barcode-outline" size={13} color="#0f4c2a" />
                                <Text style={styles.barcodeChipText} numberOfLines={1}>
                                    {locationDetails.barcode}
                                </Text>
                            </View>
                        ) : null}
                    </View>

                    <View style={styles.pathRow}>
                        {pathParts.map((part, i) => (
                            <React.Fragment key={`${part}-${i}`}>
                                {i > 0 ? (
                                    <Ionicons name="chevron-forward" size={12} color="#94a3b8" style={styles.pathSep} />
                                ) : null}
                                <View style={[styles.pathChip, i === pathParts.length - 1 && styles.pathChipActive]}>
                                    <Text
                                        style={[styles.pathChipText, i === pathParts.length - 1 && styles.pathChipTextActive]}
                                        numberOfLines={1}
                                    >
                                        {part}
                                    </Text>
                                </View>
                            </React.Fragment>
                        ))}
                    </View>

                    {(shelfLabel.description || locationDetails.sectionCode || locationDetails.rowCode) ? (
                        <View style={styles.metaGrid}>
                            {shelfLabel.description ? (
                                <View style={styles.metaItem}>
                                    <Text style={styles.metaLabel}>Shelf</Text>
                                    <Text style={styles.metaValue} numberOfLines={2}>{shelfLabel.description}</Text>
                                </View>
                            ) : null}
                            {locationDetails.sectionCode ? (
                                <View style={styles.metaItem}>
                                    <Text style={styles.metaLabel}>Section</Text>
                                    <Text style={styles.metaValue}>{locationDetails.sectionCode}</Text>
                                </View>
                            ) : null}
                            {locationDetails.rowCode ? (
                                <View style={styles.metaItem}>
                                    <Text style={styles.metaLabel}>Row</Text>
                                    <Text style={styles.metaValue}>{locationDetails.rowCode}</Text>
                                </View>
                            ) : null}
                        </View>
                    ) : null}
                </View>
            ) : null}

            <View style={styles.mapShell}>
                {enableZoom ? (
                    <ScrollView horizontal style={styles.mapScroll} contentContainerStyle={styles.mapScrollContent}>
                        <ScrollView contentContainerStyle={styles.mapScrollContent}>
                            {mapSvg}
                        </ScrollView>
                    </ScrollView>
                ) : (
                    <View style={styles.mapArea}>{mapSvg}</View>
                )}

                {enableZoom ? (
                    <View style={styles.zoomControls}>
                        <TouchableOpacity style={styles.zoomBtn} onPress={zoomIn} activeOpacity={0.8}>
                            <Ionicons name="add" size={20} color="#0f4c2a" />
                        </TouchableOpacity>
                        <View style={styles.zoomDivider} />
                        <TouchableOpacity style={styles.zoomBtn} onPress={zoomReset} activeOpacity={0.8}>
                            <Ionicons name="scan-outline" size={16} color="#0f4c2a" />
                        </TouchableOpacity>
                        <View style={styles.zoomDivider} />
                        <TouchableOpacity style={styles.zoomBtn} onPress={zoomOut} activeOpacity={0.8}>
                            <Ionicons name="remove" size={20} color="#0f4c2a" />
                        </TouchableOpacity>
                    </View>
                ) : null}

                <View style={styles.legend}>
                    <View style={styles.legendItem}>
                        <View style={[styles.legendDot, { backgroundColor: '#166534' }]} />
                        <Text style={styles.legendText}>Shelf</Text>
                    </View>
                    <View style={styles.legendItem}>
                        <View style={[styles.legendDot, { backgroundColor: '#fbbf24' }]} />
                        <Text style={styles.legendText}>Section</Text>
                    </View>
                    <View style={styles.legendItem}>
                        <View style={[styles.legendDot, { backgroundColor: '#22c55e' }]} />
                        <Text style={styles.legendText}>Row</Text>
                    </View>
                </View>
            </View>

            {/* ✅ UPDATED: Only render the "Book Located" button when onBookLocated exists AND hideLocatedButton is false */}
            {onBookLocated && !hideLocatedButton ? (
                <View style={styles.footer}>
                    <TouchableOpacity style={styles.locatedButton} onPress={onBookLocated} activeOpacity={0.85}>
                        <Ionicons name="checkmark-circle" size={20} color="#fff" />
                        <Text style={styles.locatedButtonText}>Book Located</Text>
                    </TouchableOpacity>
                </View>
            ) : null}
        </View>
    );
}

const styles = StyleSheet.create({
    wrapper: { flex: 1 },
    detailsCard: {
        paddingHorizontal: 14,
        paddingTop: 12,
        paddingBottom: 12,
        borderBottomWidth: 1,
        borderBottomColor: '#e2e8f0',
        backgroundColor: '#fff',
        gap: 10,
    },
    detailsHeader: {
        flexDirection: 'row',
        alignItems: 'center',
        gap: 10,
    },
    pinBadge: {
        width: 32,
        height: 32,
        borderRadius: 16,
        backgroundColor: '#0f4c2a',
        alignItems: 'center',
        justifyContent: 'center',
    },
    detailsEyebrow: {
        fontSize: 10,
        fontWeight: '700',
        color: '#5a7265',
        textTransform: 'uppercase',
        letterSpacing: 0.6,
    },
    floorTitle: {
        fontSize: 16,
        fontWeight: '800',
        color: '#0f4c2a',
        marginTop: 1,
    },
    barcodeChip: {
        maxWidth: 120,
        flexDirection: 'row',
        alignItems: 'center',
        gap: 4,
        backgroundColor: '#f0fdf4',
        borderWidth: 1,
        borderColor: '#bbf7d0',
        paddingHorizontal: 8,
        paddingVertical: 6,
        borderRadius: 999,
    },
    barcodeChipText: {
        fontSize: 11,
        fontWeight: '700',
        color: '#0f4c2a',
        maxWidth: 90,
    },
    pathRow: {
        flexDirection: 'row',
        alignItems: 'center',
        flexWrap: 'wrap',
        gap: 4,
    },
    pathSep: { marginHorizontal: 1 },
    pathChip: {
        backgroundColor: '#f1f5f9',
        borderRadius: 8,
        paddingHorizontal: 8,
        paddingVertical: 4,
        maxWidth: '48%',
    },
    pathChipActive: {
        backgroundColor: '#dcfce7',
        borderWidth: 1,
        borderColor: '#86efac',
    },
    pathChipText: {
        fontSize: 12,
        fontWeight: '600',
        color: '#475569',
    },
    pathChipTextActive: {
        color: '#166534',
        fontWeight: '800',
    },
    metaGrid: {
        flexDirection: 'row',
        flexWrap: 'wrap',
        gap: 8,
    },
    metaItem: {
        flexGrow: 1,
        flexBasis: '30%',
        backgroundColor: '#f8fafc',
        borderRadius: 10,
        paddingHorizontal: 10,
        paddingVertical: 8,
        borderWidth: 1,
        borderColor: '#e2e8f0',
    },
    metaLabel: {
        fontSize: 10,
        fontWeight: '700',
        color: '#94a3b8',
        textTransform: 'uppercase',
        letterSpacing: 0.4,
        marginBottom: 2,
    },
    metaValue: {
        fontSize: 13,
        fontWeight: '700',
        color: '#1c2b22',
    },
    mapShell: {
        flex: 1,
        backgroundColor: '#eef2f7',
        position: 'relative',
    },
    mapArea: { flex: 1, alignItems: 'center', justifyContent: 'center' },
    mapScroll: { flex: 1 },
    mapScrollContent: { padding: 10 },
    zoomControls: {
        position: 'absolute',
        right: 12,
        bottom: 52,
        backgroundColor: 'rgba(255,255,255,0.96)',
        borderRadius: 16,
        paddingVertical: 4,
        paddingHorizontal: 4,
        shadowColor: '#000',
        shadowOffset: { width: 0, height: 2 },
        shadowOpacity: 0.12,
        shadowRadius: 8,
        elevation: 5,
        alignItems: 'center',
        borderWidth: 1,
        borderColor: '#e2e8f0',
    },
    zoomBtn: {
        width: 38,
        height: 38,
        borderRadius: 12,
        alignItems: 'center',
        justifyContent: 'center',
    },
    zoomDivider: {
        width: 22,
        height: 1,
        backgroundColor: '#e2e8f0',
    },
    legend: {
        position: 'absolute',
        left: 12,
        bottom: 12,
        flexDirection: 'row',
        alignItems: 'center',
        gap: 10,
        backgroundColor: 'rgba(255,255,255,0.95)',
        borderRadius: 12,
        paddingHorizontal: 10,
        paddingVertical: 8,
        borderWidth: 1,
        borderColor: '#e2e8f0',
    },
    legendItem: {
        flexDirection: 'row',
        alignItems: 'center',
        gap: 5,
    },
    legendDot: {
        width: 8,
        height: 8,
        borderRadius: 4,
    },
    legendText: {
        fontSize: 11,
        fontWeight: '600',
        color: '#64748b',
    },
    footer: {
        paddingHorizontal: 16,
        paddingTop: 12,
        paddingBottom: 16,
        borderTopWidth: 1,
        borderTopColor: '#e2e8f0',
        backgroundColor: '#fff',
    },
    locatedButton: {
        backgroundColor: '#0f4c2a',
        flexDirection: 'row',
        alignItems: 'center',
        justifyContent: 'center',
        gap: 8,
        paddingVertical: 14,
        borderRadius: 40,
        shadowColor: '#0f4c2a',
        shadowOpacity: 0.25,
        shadowRadius: 8,
        shadowOffset: { width: 0, height: 3 },
        elevation: 3,
    },
    locatedButtonText: {
        color: '#fff',
        fontSize: 16,
        fontWeight: '700',
    },
});