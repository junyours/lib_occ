import React, { useRef, useEffect } from 'react';
import { View, StyleSheet, ActivityIndicator, Text } from 'react-native';
import { WebView } from 'react-native-webview';
import { RouteProp, useRoute } from '@react-navigation/native';
import { RootStackParamList } from '../navigation/AppNavigator';

type BookLocationRouteProp = RouteProp<RootStackParamList, 'BookLocation'>;

export default function BookLocationScreen() {
  const route = useRoute<BookLocationRouteProp>();
  const { book } = route.params;
  const webViewRef = useRef<WebView>(null);

  // Inline HTML that draws the floor map using Konva
  const htmlContent = `
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Floor Map</title>
    <style>
        body { margin: 0; padding: 0; overflow: hidden; background: #f1f5f9; }
        #container { width: 100%; height: 100%; position: relative; }
        .target-label {
            position: absolute;
            bottom: 10px;
            left: 10px;
            background: rgba(0,0,0,0.6);
            color: white;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 12px;
            font-family: monospace;
            pointer-events: none;
            z-index: 10;
        }
    </style>
    <script src="https://unpkg.com/konva@9.3.6/konva.min.js"></script>
</head>
<body>
    <div id="container"></div>
    <div id="targetLabel" class="target-label">📍 Target: --</div>
    <script>
        let stage, layer;
        function loadFloorMap(floorLayoutId, routeDataJson) {
            if (!floorLayoutId) return;
            fetch('http://10.234.136.48:8000/api/floor-layouts/' + floorLayoutId)
                .then(res => res.json())
                .then(data => {
                    const container = document.getElementById('container');
                    const width = window.innerWidth;
                    const height = window.innerHeight;
                    stage = new Konva.Stage({ container: 'container', width: width, height: height });
                    layer = new Konva.Layer();
                    stage.add(layer);
                    if (data.background_image) {
                        Konva.Image.fromURL(data.background_image, (img) => {
                            img.setAttrs({ width: width, height: height });
                            layer.add(img);
                            img.moveToBottom();
                            drawOverlays(data, routeDataJson);
                            layer.draw();
                        });
                    } else {
                        drawOverlays(data, routeDataJson);
                        layer.draw();
                    }
                })
                .catch(console.error);
        }
        function drawOverlays(floorData, routeDataJson) {
            const entranceCircle = new Konva.Circle({
                x: floorData.entrance_x, y: floorData.entrance_y, radius: 10,
                fill: '#10b981', stroke: '#047857', strokeWidth: 2
            });
            const entranceLabel = new Konva.Text({
                x: floorData.entrance_x + 12, y: floorData.entrance_y - 8,
                text: 'Entrance', fontSize: 12, fill: '#047857', fontStyle: 'bold'
            });
            layer.add(entranceCircle);
            layer.add(entranceLabel);
            if (routeDataJson && routeDataJson !== '[]') {
                try {
                    const points = JSON.parse(routeDataJson);
                    if (Array.isArray(points) && points.length >= 4) {
                        const line = new Konva.Line({
                            points: points, stroke: '#ef4444', strokeWidth: 4,
                            lineCap: 'round', lineJoin: 'round', dash: [10, 5]
                        });
                        layer.add(line);
                        const targetX = points[points.length - 2];
                        const targetY = points[points.length - 1];
                        const targetCircle = new Konva.Circle({
                            x: targetX, y: targetY, radius: 12,
                            fill: '#f59e0b', stroke: '#b45309', strokeWidth: 3
                        });
                        layer.add(targetCircle);
                        document.getElementById('targetLabel').innerText = '📍 Target: (' + Math.round(targetX) + ', ' + Math.round(targetY) + ')';
                        for (let i = 2; i < points.length - 2; i += 2) {
                            const waypoint = new Konva.Circle({
                                x: points[i], y: points[i+1], radius: 6,
                                fill: '#3b82f6', stroke: '#1e40af', strokeWidth: 1
                            });
                            layer.add(waypoint);
                        }
                    }
                } catch(e) {}
            }
        }
        window.addEventListener('resize', () => {
            if (stage) {
                stage.width(window.innerWidth);
                stage.height(window.innerHeight);
                layer.draw();
            }
        });
        window.addEventListener('message', (event) => {
            const data = event.data;
            if (data.type === 'LOAD_MAP') {
                loadFloorMap(data.floorLayoutId, data.routeDataJson);
            }
        });
    </script>
</body>
</html>
  `;

  useEffect(() => {
    if (webViewRef.current && book.floor_layout_id && book.route_data) {
      const message = {
        type: 'LOAD_MAP',
        floorLayoutId: book.floor_layout_id,
        routeDataJson: JSON.stringify(book.route_data || []),
      };
      webViewRef.current.postMessage(JSON.stringify(message));
    }
  }, [book]);

  if (!book.floor_layout_id || !book.route_data) {
    return (
      <View style={styles.placeholder}>
        <Text style={styles.errorText}>No floor map information available for this book.</Text>
      </View>
    );
  }

  return (
    <View style={styles.container}>
      <WebView
        ref={webViewRef}
        source={{ html: htmlContent }}
        style={styles.webview}
        javaScriptEnabled={true}
        domStorageEnabled={true}
        startInLoadingState={true}
        renderLoading={() => <ActivityIndicator size="large" color="#1e3a8a" style={styles.loader} />}
      />
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: '#f8fafc' },
  webview: { flex: 1 },
  loader: { flex: 1, justifyContent: 'center', alignItems: 'center' },
  placeholder: { flex: 1, justifyContent: 'center', alignItems: 'center', padding: 20 },
  errorText: { fontSize: 16, color: '#64748b', textAlign: 'center' },
});