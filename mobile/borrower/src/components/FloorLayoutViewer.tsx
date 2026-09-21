import React from 'react';
import { View, StyleSheet, Dimensions } from 'react-native';
import Svg, {
    Rect,
    Text as SvgText,
    G,
    Circle,
    Image as SvgImage,
} from 'react-native-svg';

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

// ── Props ──────────────────────────────────────────────────────────────────
interface Props {
    /** Full floor layout object (with shelves → sections → rows, objects, etc.) */
    floorData: any;
    /** Zoom multiplier applied to the SVG canvas */
    zoom: number;
    /**
     * Optional set of shelf IDs to highlight.
     * When provided, non-matching shelves are visually dimmed.
     */
    highlightedShelfIds?: Set<number | string>;
    /** When true a shelf must match the highlight set to appear bright (filter mode).
     *  When false (default) all shelves are equal brightness. */
    filterActive?: boolean;
}

export default function FloorLayoutViewer({
    floorData,
    zoom,
    highlightedShelfIds,
    filterActive = false,
}: Props) {
    const svgW = EDITOR_W * zoom;
    const svgH = EDITOR_H * zoom;

    return (
        <View style={styles.wrapper}>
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

                    // Highlight state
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
                            {/* Outer shelf rectangle */}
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

                            {/* Section strips */}
                            {shelf.sections?.map((sec: any, idx: number) => {
                                const secY = HEADER_H + idx * stripH;
                                const secH = Math.max(1, stripH - 1);
                                const secW = Math.max(0, W - 4);
                                const secFill = isHighlighted ? '#22c55e' : (sec.color || '#3b82f6');
                                const secOpacity = isHighlighted ? 1 : 0.6;

                                return (
                                    <G key={`sec-${sec.id}`}>
                                        <Rect
                                            x={2}
                                            y={secY}
                                            width={secW}
                                            height={secH}
                                            fill={secFill}
                                            opacity={secOpacity}
                                            rx={2}
                                            ry={2}
                                        />
                                    </G>
                                );
                            })}

                            {/* Shelf code label */}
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
        </View>
    );
}

const styles = StyleSheet.create({
    wrapper: { flex: 1 },
});
