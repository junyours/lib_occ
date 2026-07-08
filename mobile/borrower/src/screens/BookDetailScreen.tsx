import React, { useState, useEffect } from 'react';
import {
  View,
  Text,
  Image,
  StyleSheet,
  ScrollView,
  TouchableOpacity,
  Alert,
  ActivityIndicator,
} from 'react-native';
import { RouteProp, useRoute, useNavigation } from '@react-navigation/native';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { RootStackParamList } from '../navigation/AppNavigator';
import api from '../api/client';
import { Ionicons } from '@expo/vector-icons';
import BorrowOutModal from './BorrowOutModal'; // ✅ import modal

const BASE_URL = 'http://10.234.136.48:8000';

type BookDetailRouteProp = RouteProp<RootStackParamList, 'BookDetail'>;
type NavigationProp = NativeStackNavigationProp<RootStackParamList>;

export default function BookDetailScreen() {
  const route = useRoute<BookDetailRouteProp>();
  const navigation = useNavigation<NavigationProp>();
  const { bookId } = route.params;
  const [book, setBook] = useState<any>(null);
  const [loading, setLoading] = useState(true);
  const [borrowingIn, setBorrowingIn] = useState(false);
  const [borrowingOut, setBorrowingOut] = useState(false);

  // ── Modal state ──────────────────────────────────────────────
  const [showBorrowModal, setShowBorrowModal] = useState(false);
  const [selectedBookId, setSelectedBookId] = useState<number | null>(null);

  useEffect(() => {
    fetchBook();
  }, []);

  const fetchBook = async () => {
    try {
      const response = await api.get(`/borrower/books/${bookId}`);
      setBook(response.data);
    } catch (error) {
      Alert.alert('Error', 'Failed to load book details');
    } finally {
      setLoading(false);
    }
  };

  // ── Borrow-in (unchanged – direct borrow-in with location prompt) ──
  const handleBorrowIn = () => {
    Alert.alert(
      'Confirm Borrow‑in',
      'Do you want to borrow this book for in‑library use only?',
      [
        { text: 'Cancel', style: 'cancel' },
        {
          text: 'Proceed',
          onPress: async () => {
            setBorrowingIn(true);
            try {
              await api.post('/borrower/borrow-in', { book_id: bookId });
              await fetchBook();
              Alert.alert(
                'Success',
                'Book borrowed (in‑library use). Do you want to see its location on the floor map?',
                [
                  { text: 'No', style: 'cancel' },
                  {
                    text: 'Yes',
                    onPress: () => navigation.navigate('BookLocation', { book }),
                  },
                ]
              );
            } catch (error: any) {
              Alert.alert('Error', error.response?.data?.message || 'Failed to borrow-in.');
            } finally {
              setBorrowingIn(false);
            }
          },
        },
      ]
    );
  };

  // ── Borrow-out with confirmation alert + modal ──────────────
  const handleBorrowOut = () => {
    Alert.alert(
      'Borrow Out',
      'Do you want to borrow this book and take home?',
      [
        { text: 'Cancel', style: 'cancel' },
        {
          text: 'Proceed',
          onPress: () => {
            setSelectedBookId(bookId);
            setShowBorrowModal(true);
          },
        },
      ]
    );
  };

  if (loading) {
    return <ActivityIndicator size="large" color="#1e3a8a" style={styles.loader} />;
  }

  if (!book) return null;

  return (
    <>
      <ScrollView style={styles.container}>
        <Image
          source={{
            uri: book.cover_image
              ? `${BASE_URL}/storage/${book.cover_image}`
              : 'https://placehold.co/300x400/png?text=No+Cover',
          }}
          style={styles.cover}
        />
        <View style={styles.details}>
          <Text style={styles.title}>{book.title}</Text>
          <Text style={styles.author}>by {book.author}</Text>

          <View style={styles.infoRow}>
            <Ionicons name="book-outline" size={16} color="#64748b" />
            <Text style={styles.infoText}>ISBN: {book.isbn}</Text>
          </View>
          <View style={styles.infoRow}>
            <Ionicons name="calendar-outline" size={16} color="#64748b" />
            <Text style={styles.infoText}>Year: {book.year || 'N/A'}</Text>
          </View>
          <View style={styles.infoRow}>
            <Ionicons name="pricetag-outline" size={16} color="#64748b" />
            <Text style={styles.infoText}>Category: {book.category?.name || 'Uncategorized'}</Text>
          </View>
          <View style={styles.infoRow}>
            <Ionicons name="location-outline" size={16} color="#64748b" />
            <Text style={styles.infoText}>Location: {book.location || 'Not specified'}</Text>
          </View>

          <View style={styles.availabilityContainer}>
            <Text style={styles.availabilityLabel}>Available Copies:</Text>
            <Text style={styles.availabilityValue}>
              {book.available_copies} / {book.total_copies}
            </Text>
          </View>

          {book.description && (
            <View style={styles.descriptionContainer}>
              <Text style={styles.descriptionTitle}>Description</Text>
              <Text style={styles.descriptionText}>{book.description}</Text>
            </View>
          )}

          <View style={styles.actionContainer}>
            {/* Borrowed‑in (library use) */}
            <TouchableOpacity
              style={[
                styles.actionButton,
                styles.borrowInButton,
                (book.available_copies < 1 || borrowingIn) && styles.disabledButton,
              ]}
              onPress={handleBorrowIn}
              disabled={book.available_copies < 1 || borrowingIn}
            >
              <Text style={styles.actionButtonText}>
                {borrowingIn ? 'Processing...' : 'Borrowed‑in'}
              </Text>
            </TouchableOpacity>

            {/* Borrowed‑out (take home) */}
            <TouchableOpacity
              style={[
                styles.actionButton,
                styles.borrowOutButton,
                (book.available_copies < 1 || borrowingOut) && styles.disabledButton,
              ]}
              onPress={handleBorrowOut}
              disabled={book.available_copies < 1 || borrowingOut}
            >
              <Text style={styles.actionButtonText}>
                {borrowingOut ? 'Processing...' : 'Borrowed‑out'}
              </Text>
            </TouchableOpacity>
          </View>
        </View>
      </ScrollView>

      {/* Borrow-out modal */}
      <BorrowOutModal
        visible={showBorrowModal}
        bookId={selectedBookId!}
        onClose={() => {
          setShowBorrowModal(false);
          setSelectedBookId(null);
        }}
        onSuccess={() => {
          setShowBorrowModal(false);
          setSelectedBookId(null);
          fetchBook(); // refresh availability
          Alert.alert('Success', 'Your request has been submitted. Awaiting admin approval.');
        }}
      />
    </>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: '#f8fafc' },
  loader: { flex: 1, justifyContent: 'center', alignItems: 'center' },
  cover: { width: '100%', height: 350, resizeMode: 'cover' },
  details: { padding: 20 },
  title: { fontSize: 24, fontWeight: 'bold', marginBottom: 8 },
  author: { fontSize: 18, color: '#64748b', marginBottom: 16 },
  infoRow: { flexDirection: 'row', alignItems: 'center', marginBottom: 8 },
  infoText: { fontSize: 14, color: '#64748b', marginLeft: 8 },
  availabilityContainer: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    backgroundColor: '#e2e8f0',
    padding: 12,
    borderRadius: 8,
    marginTop: 12,
    marginBottom: 16,
  },
  availabilityLabel: { fontSize: 14, fontWeight: 'bold', color: '#334155' },
  availabilityValue: { fontSize: 14, fontWeight: 'bold', color: '#1e3a8a' },
  descriptionContainer: { marginTop: 12, marginBottom: 20 },
  descriptionTitle: { fontSize: 16, fontWeight: 'bold', marginBottom: 8 },
  descriptionText: { fontSize: 14, color: '#475569', lineHeight: 20 },
  actionContainer: { flexDirection: 'row', gap: 12, marginTop: 8 },
  actionButton: { flex: 1, paddingVertical: 14, borderRadius: 12, alignItems: 'center' },
  borrowInButton: { backgroundColor: '#10b981' },
  borrowOutButton: { backgroundColor: '#f59e0b' },
  disabledButton: { backgroundColor: '#94a3b8', opacity: 0.7 },
  actionButtonText: { color: '#fff', fontSize: 16, fontWeight: 'bold' },
});