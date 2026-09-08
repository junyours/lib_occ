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

  // Remove inline htmlContent entirely

  const layoutId = book.section?.shelf?.floor_layout_id || book.floor_layout_id;
  const showMap = layoutId && (book.section || book.route_data);

  const handleWebViewLoad = () => {
    if (webViewRef.current && layoutId) {
      const message = {
        type: 'LOAD_MAP',
        floorLayoutId: layoutId,
        activeShelfId: book.section?.shelf?.id,
        activeSectionId: book.section?.id,
        routeDataJson: JSON.stringify(book.route_data || []),
      };
      webViewRef.current.postMessage(JSON.stringify(message));
    }
  };

  if (!showMap) {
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
        source={require('../assets/html/floorMapViewer.html')}
        onLoad={handleWebViewLoad}
        style={styles.webview}
        javaScriptEnabled={true}
        domStorageEnabled={true}
        originWhitelist={['*']}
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