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
  StatusBar,
} from 'react-native';
import { RouteProp, useRoute, useNavigation } from '@react-navigation/native';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { SafeAreaView } from 'react-native-safe-area-context';
import { RootStackParamList } from '../navigation/AppNavigator';
import api from '../api/client';
import { Ionicons } from '@expo/vector-icons';
import BorrowOutModal from './BorrowOutModal';

const BASE_URL = 'http://192.168.1.81:8000';

// ── Same palette as the rest of the app (HomeScreen etc.) ─────────
const C = {
  deepGreen:   '#0f4c2a',
  midGreen:    '#1a7a42',
  brightGreen: '#22c55e',
  lightGreen:  '#dcfce7',
  paleGreen:   '#f0fdf4',
  charcoal:    '#1c2b22',
  muted:       '#5a7265',
  border:      '#c6e8d4',
  white:       '#ffffff',
  bg:          '#f6fdf8',
  red:         '#ef4444',
  amber:       '#f59e0b',
};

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
  const [saved, setSaved] = useState(false);
  // True while an admin hasn't verified this borrower's account yet.
  // Pending accounts can view this screen fully, but can't borrow.
  const [isPending, setIsPending] = useState(false);
  // True if an admin rejected this borrower's verification. Rejected
  // accounts are locked out of borrowing exactly the same way pending
  // ones are, until the borrower resubmits and gets verified.
  const [isRejected, setIsRejected] = useState(false);

  // Either pending or rejected accounts are barred from borrowing — this
  // is the single flag the UI below actually branches on.
  const isBorrowingRestricted = isPending || isRejected;

  // ── Modal state ──────────────────────────────────────────────
  const [showBorrowModal, setShowBorrowModal] = useState(false);
  const [selectedBookId, setSelectedBookId] = useState<number | null>(null);

  useEffect(() => {
    fetchBook();
    fetchVerificationStatus();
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

  const fetchVerificationStatus = async () => {
    try {
      const res = await api.get('/borrower/profile');
      setIsPending(res.data.verification_status === 'pending');
      setIsRejected(res.data.verification_status === 'rejected');
    } catch (err) {
      console.log(err);
    }
  };

  // Blocks borrowing actions for accounts that aren't verified yet — either
  // still pending review or rejected and awaiting resubmission. This is a
  // defense-in-depth check — the buttons themselves are also disabled while
  // restricted, but this covers any other call path.
  const blockIfRestricted = () => {
    if (isRejected) {
      Alert.alert(
        'Verification Rejected',
        "Your account's verification was rejected. Borrowing actions are disabled until you resubmit your information and an admin verifies your account. You can do this from your Profile."
      );
      return true;
    }
    if (isPending) {
      Alert.alert(
        'Verification Pending',
        "Your account is pending verification by an admin. You can browse the library, but borrowing actions are disabled until your account is verified."
      );
      return true;
    }
    return false;
  };

  // ── Borrow-in (unchanged – direct borrow-in with location prompt) ──
  const handleBorrowIn = () => {
    if (blockIfRestricted()) return;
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
              const response = await api.post('/borrower/request-borrow-in', { book_id: bookId });
              const borrowing = response.data.borrowing;
              await fetchBook();

              Alert.alert(
                'Success',
                'Request submitted. Please locate the book and proceed to staff for confirmation.',
                [
                  { text: 'OK', style: 'cancel' },
                  {
                    text: 'Locate Book',
                    onPress: () => {
                      navigation.navigate('LocateBook', {
                        borrowingId: borrowing.id,
                        bookId: bookId,
                        location: book.location || 'Main Floor',
                        type: 'borrowed_in',
                      });
                    },
                  },
                ]
              );
            } catch (error: any) {
              Alert.alert('Error', error.response?.data?.message || 'Failed to submit request.');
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
    if (blockIfRestricted()) return;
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
    return (
      <SafeAreaView style={styles.loaderSafe} edges={['top']}>
        <ActivityIndicator size="large" color={C.midGreen} style={styles.loader} />
      </SafeAreaView>
    );
  }

  if (!book) return null;

  const avail = book.available_copies > 0;

  return (
    <>
      <StatusBar barStyle="light-content" />
      <View style={styles.container}>
        <ScrollView showsVerticalScrollIndicator={false} bounces={false}>
          {/* ── Cover with floating back / bookmark buttons ── */}
          <View style={styles.coverWrap}>
            <Image
              source={{
                uri: book.cover_image
                  ? `${BASE_URL}/storage/${book.cover_image}`
                  : `https://placehold.co/400x520/dcfce7/0f4c2a?text=${encodeURIComponent(book.title?.[0] || 'B')}`,
              }}
              style={styles.cover}
            />
            <View style={styles.coverShade} />

            <SafeAreaView edges={['top']} style={styles.coverTopBar}>
              <TouchableOpacity style={styles.circleBtn} onPress={() => navigation.goBack()}>
                <Ionicons name="arrow-back" size={20} color={C.white} />
              </TouchableOpacity>
              <TouchableOpacity style={styles.circleBtn} onPress={() => setSaved(s => !s)}>
                <Ionicons
                  name={saved ? 'bookmark' : 'bookmark-outline'}
                  size={20}
                  color={C.white}
                />
              </TouchableOpacity>
            </SafeAreaView>
          </View>

          {/* ── Details card, overlapping the cover slightly ── */}
          <View style={styles.detailsCard}>
            {book.category?.name && (
              <Text style={styles.catTag}>{book.category.name}</Text>
            )}

            <Text style={styles.title}>{book.title}</Text>
            <Text style={styles.author}>by {book.author}</Text>

            {/* Meta pills — quick glance only (year + availability at a glance) */}
            <View style={styles.metaRow}>
              {book.year ? (
                <View style={styles.metaPill}>
                  <Ionicons name="calendar-outline" size={12} color={C.muted} />
                  <Text style={styles.metaTxt}>{book.year}</Text>
                </View>
              ) : null}
              <View style={[styles.metaPill, avail ? styles.metaPillOn : styles.metaPillOff]}>
                <Ionicons
                  name={avail ? 'checkmark-circle' : 'close-circle'}
                  size={12}
                  color={avail ? C.midGreen : C.red}
                />
                <Text style={[styles.metaTxt, { color: avail ? C.midGreen : C.red, fontWeight: '700' }]}>
                  {avail ? 'Available' : 'Unavailable'}
                </Text>
              </View>
              {isPending && (
                <View style={[styles.metaPill, styles.metaPillPending]}>
                  <Ionicons name="time-outline" size={12} color={C.amber} />
                  <Text style={[styles.metaTxt, { color: '#92400e', fontWeight: '700' }]}>
                    Pending verification
                  </Text>
                </View>
              )}
              {isRejected && (
                <View style={[styles.metaPill, styles.metaPillRejected]}>
                  <Ionicons name="close-circle-outline" size={12} color={C.red} />
                  <Text style={[styles.metaTxt, { color: C.red, fontWeight: '700' }]}>
                    Verification rejected
                  </Text>
                </View>
              )}
            </View>

            {/* ── Book Information — full library catalog record ── */}
            <View style={styles.infoCard}>
              <View style={styles.infoCardHead}>
                <View style={styles.infoCardHeadIcon}>
                  <Ionicons name="library-outline" size={15} color={C.deepGreen} />
                </View>
                <Text style={styles.infoCardHeadTitle}>Book Information</Text>
              </View>

              <View style={styles.infoRow}>
                <Text style={styles.infoLabel}>Author</Text>
                <Text style={styles.infoVal}>{book.author}</Text>
              </View>
              <View style={styles.infoRow}>
                <Text style={styles.infoLabel}>ISBN</Text>
                <Text style={[styles.infoVal, styles.infoValMono]}>{book.isbn}</Text>
              </View>
              {book.call_number ? (
                <View style={styles.infoRow}>
                  <Text style={styles.infoLabel}>Call Number</Text>
                  <Text style={styles.infoVal}>{book.call_number}</Text>
                </View>
              ) : null}
              <View style={styles.infoRow}>
                <Text style={styles.infoLabel}>Category</Text>
                <Text style={styles.infoVal}>{book.category?.name || 'Uncategorized'}</Text>
              </View>
              <View style={styles.infoRow}>
                <Text style={styles.infoLabel}>Location</Text>
                <Text style={styles.infoVal}>{book.location || 'Not specified'}</Text>
              </View>
              <View style={styles.infoRow}>
                <Text style={styles.infoLabel}>Year Published</Text>
                <Text style={styles.infoVal}>{book.year || 'N/A'}</Text>
              </View>
              {/* ✅ Total Copies removed */}
              <View style={[styles.infoRow, styles.infoRowLast]}>
                <Text style={styles.infoLabel}>Available Copies</Text>
                <View style={[styles.availBadge, avail ? styles.availBadgeOn : styles.availBadgeOff]}>
                  <Ionicons
                    name={avail ? 'checkmark-circle' : 'close-circle'}
                    size={13}
                    color={avail ? C.midGreen : C.red}
                  />
                  <Text style={[styles.availTxt, { color: avail ? C.midGreen : C.red }]}>
                    {book.available_copies} / {book.total_copies}
                  </Text>
                </View>
              </View>
            </View>

            {/* Description */}
            {book.description && (
              <View style={styles.descBlock}>
                <Text style={styles.descTitle}>Description</Text>
                <Text style={styles.descText}>{book.description}</Text>
              </View>
            )}

            {isRejected ? (
              <View style={[styles.pendingBanner, styles.rejectedBanner]}>
                <Ionicons name="close-circle-outline" size={16} color={C.red} />
                <Text style={[styles.pendingBannerTxt, styles.rejectedBannerTxt]}>
                  Your account's verification was rejected. Borrowing is disabled until you resubmit your information and an admin verifies your account. Go to Profile to resubmit.
                </Text>
              </View>
            ) : isPending ? (
              <View style={styles.pendingBanner}>
                <Ionicons name="time-outline" size={16} color={C.amber} />
                <Text style={styles.pendingBannerTxt}>
                  Your account is pending verification. Borrowing is disabled until an admin verifies your account.
                </Text>
              </View>
            ) : null}

            {/* Action buttons */}
            <View style={styles.actionRow}>
              <TouchableOpacity
                style={[
                  styles.actionBtn,
                  styles.borrowInBtn,
                  (!avail || borrowingIn || isBorrowingRestricted) && styles.disabledBtn,
                ]}
                onPress={handleBorrowIn}
                disabled={!avail || borrowingIn || isBorrowingRestricted}
              >
                {borrowingIn
                  ? <ActivityIndicator size={14} color="#fff" />
                  : <>
                      <Ionicons name={isBorrowingRestricted ? 'lock-closed-outline' : 'library-outline'} size={15} color="#fff" />
                      <Text style={styles.actionBtnTxt}>Borrowed-In</Text>
                    </>
                }
              </TouchableOpacity>

              <TouchableOpacity
                style={[
                  styles.actionBtn,
                  styles.borrowOutBtn,
                  (!avail || borrowingOut || isBorrowingRestricted) && styles.disabledBtn,
                ]}
                onPress={handleBorrowOut}
                disabled={!avail || borrowingOut || isBorrowingRestricted}
              >
                {borrowingOut
                  ? <ActivityIndicator size={14} color="#fff" />
                  : <>
                      <Ionicons name={isBorrowingRestricted ? 'lock-closed-outline' : 'home-outline'} size={15} color="#fff" />
                      <Text style={styles.actionBtnTxt}>Borrowed-Out</Text>
                    </>
                }
              </TouchableOpacity>
            </View>
          </View>
        </ScrollView>
      </View>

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
  container: { flex: 1, backgroundColor: C.bg },
  loaderSafe: { flex: 1, backgroundColor: C.bg },
  loader: { flex: 1, justifyContent: 'center', alignItems: 'center' },

  // Cover
  coverWrap: { width: '100%', height: 340, backgroundColor: C.deepGreen },
  cover: { width: '100%', height: '100%', resizeMode: 'cover' },
  coverShade: {
    position: 'absolute', left: 0, right: 0, bottom: 0, height: 90,
    backgroundColor: 'rgba(15,76,42,0.35)',
  },
  coverTopBar: {
    position: 'absolute', top: 0, left: 0, right: 0,
    flexDirection: 'row', justifyContent: 'space-between',
    paddingHorizontal: 16, paddingTop: 8,
  },
  circleBtn: {
    width: 38, height: 38, borderRadius: 19,
    backgroundColor: 'rgba(15,76,42,0.55)',
    alignItems: 'center', justifyContent: 'center',
    borderWidth: 1, borderColor: 'rgba(255,255,255,0.25)',
  },

  // Details card
  detailsCard: {
    backgroundColor: C.white,
    borderTopLeftRadius: 26,
    borderTopRightRadius: 26,
    marginTop: -22,
    padding: 22,
    minHeight: 260,
  },
  catTag: {
    fontSize: 11, fontWeight: '700', color: C.midGreen,
    textTransform: 'uppercase', letterSpacing: 0.6, marginBottom: 6,
  },
  title: { fontSize: 22, fontWeight: '800', color: C.charcoal, lineHeight: 28, marginBottom: 4 },
  author: { fontSize: 14, color: C.muted, fontWeight: '500', marginBottom: 14 },

  metaRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginBottom: 18 },
  metaPill: {
    flexDirection: 'row', alignItems: 'center', gap: 5,
    backgroundColor: C.paleGreen, borderRadius: 99,
    paddingHorizontal: 10, paddingVertical: 6,
    borderWidth: 1, borderColor: C.border,
    maxWidth: '100%',
  },
  metaPillOn:  { backgroundColor: C.lightGreen, borderColor: C.border },
  metaPillOff: { backgroundColor: '#fee2e2', borderColor: '#fecaca' },
  metaPillPending: { backgroundColor: '#fffbeb', borderColor: '#fde68a' },
  metaPillRejected: { backgroundColor: '#fee2e2', borderColor: '#fecaca' },
  metaTxt: { fontSize: 11, color: C.muted, fontWeight: '600' },

  // Book Information card — structured library-catalog record
  infoCard: {
    backgroundColor: C.paleGreen,
    borderRadius: 16,
    borderWidth: 1,
    borderColor: C.border,
    marginBottom: 22,
    overflow: 'hidden',
  },
  infoCardHead: {
    flexDirection: 'row', alignItems: 'center', gap: 8,
    backgroundColor: C.lightGreen,
    paddingHorizontal: 16, paddingVertical: 12,
    borderBottomWidth: 1, borderBottomColor: C.border,
  },
  infoCardHeadIcon: {
    width: 26, height: 26, borderRadius: 8,
    backgroundColor: C.white, alignItems: 'center', justifyContent: 'center',
    borderWidth: 1, borderColor: C.border,
  },
  infoCardHeadTitle: { fontSize: 13.5, fontWeight: '800', color: C.deepGreen },
  infoRow: {
    flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center',
    paddingHorizontal: 16, paddingVertical: 11,
    borderBottomWidth: 1, borderBottomColor: 'rgba(198,232,212,0.6)',
    gap: 10,
  },
  infoRowLast: { borderBottomWidth: 0 },
  infoLabel: {
    fontSize: 11, fontWeight: '700', color: C.muted,
    textTransform: 'uppercase', letterSpacing: 0.4,
    flexShrink: 0,
  },
  infoVal: {
    fontSize: 13.5, fontWeight: '600', color: C.charcoal,
    flexShrink: 1, textAlign: 'right',
  },
  infoValMono: { fontFamily: 'monospace' },

  availBadge: {
    flexDirection: 'row', alignItems: 'center', gap: 6,
    alignSelf: 'flex-start', borderRadius: 99,
    paddingHorizontal: 12, paddingVertical: 7,
    borderWidth: 1,
  },
  availBadgeOn:  { backgroundColor: C.lightGreen, borderColor: C.border },
  availBadgeOff: { backgroundColor: '#fee2e2', borderColor: '#fecaca' },
  availTxt: { fontSize: 12.5, fontWeight: '700' },

  descBlock: { marginBottom: 22 },
  descTitle: { fontSize: 14, fontWeight: '700', color: C.charcoal, marginBottom: 6 },
  descText: { fontSize: 13.5, color: C.muted, lineHeight: 21 },

  pendingBanner: {
    flexDirection: 'row', alignItems: 'flex-start', gap: 8,
    backgroundColor: '#fffbeb', borderRadius: 12,
    borderWidth: 1, borderColor: '#fde68a',
    padding: 12, marginBottom: 14,
  },
  pendingBannerTxt: { flex: 1, fontSize: 12.5, color: '#92400e', lineHeight: 18, fontWeight: '500' },
  rejectedBanner: { backgroundColor: '#fef2f2', borderColor: '#fecaca' },
  rejectedBannerTxt: { color: C.red },

  actionRow: { flexDirection: 'row', gap: 10 },
  actionBtn: {
    flex: 1, height: 46, borderRadius: 12,
    flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 6,
  },
  borrowInBtn:  { backgroundColor: C.deepGreen },
  borrowOutBtn: { backgroundColor: C.amber },
  disabledBtn:  { backgroundColor: '#b9c4bd' },
  actionBtnTxt: { color: '#fff', fontSize: 14, fontWeight: '700' },
});