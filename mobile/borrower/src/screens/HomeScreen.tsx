import React, { useState, useEffect, useRef, useCallback } from 'react';
import {
  View,
  Text,
  TextInput,
  TouchableOpacity,
  StyleSheet,
  ActivityIndicator,
  Image,
  ScrollView,
  SafeAreaView,
  StatusBar,
  Animated,
  Alert,
  Modal,
  FlatList,
} from 'react-native';

import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { RootStackParamList } from '../navigation/AppNavigator';
import api from '../api/client';
import { Ionicons } from '@expo/vector-icons';
import BorrowOutModal from './BorrowOutModal';

const BASE_URL = 'http://10.234.136.48:8000';

// ── Design tokens ──────────────────────────────────────────────
const C = {
  deepGreen:   '#0f4c2a',
  midGreen:    '#1a7a42',
  brightGreen: '#22c55e',
  lightGreen:  '#dcfce7',
  paleGreen:   '#f0fdf4',
  cream:       '#fffdf7',
  charcoal:    '#1c2b22',
  muted:       '#5a7265',
  border:      '#c6e8d4',
  white:       '#ffffff',
  bg:          '#f4fbf6',
  red:         '#ef4444',
  amber:       '#f59e0b',
};

type Book = {
  id: number;
  title: string;
  author: string;
  description?: string;
  year?: number;
  category?: { id: number; name: string };
  cover_image: string | null;
  available_copies: number;
};

type Category = {
  id: number;
  name: string;
};

type Notification = {
  id: number;
  title: string;
  message: string;
  is_read: boolean;
  created_at: string;
  data?: any;
  type?: string; // include type for checking
};

type HomeScreenProps = {
  navigation: NativeStackNavigationProp<RootStackParamList, 'Main'>;
};

export default function HomeScreen({ navigation }: HomeScreenProps) {
  const [books, setBooks] = useState<Book[]>([]);
  const [categories, setCategories] = useState<Category[]>([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');
  const [selectedCategoryId, setSelectedCategoryId] = useState<number | null>(null);
  const [actionLoading, setActionLoading] = useState<{ id: number; type: string } | null>(null);
  const [userName, setUserName] = useState('User');

  // ── Borrow-out modal state ────────────────────────────────
  const [showBorrowModal, setShowBorrowModal] = useState(false);
  const [selectedBookId, setSelectedBookId] = useState<number | null>(null);

  const [notifications, setNotifications] = useState<Notification[]>([]);
  const [unreadCount, setUnreadCount] = useState(0);
  const [showNotifications, setShowNotifications] = useState(false);
  const [loadingNotifications, setLoadingNotifications] = useState(false);

  const [selectedNotification, setSelectedNotification] = useState<Notification | null>(null);
  const [showDetailModal, setShowDetailModal] = useState(false);

  const scrollY = useRef(new Animated.Value(0)).current;

  const headerHeight = scrollY.interpolate({
    inputRange: [0, 140],
    outputRange: [220, 85],
    extrapolate: 'clamp',
  });
  const headerOpacity = scrollY.interpolate({
    inputRange: [0, 120],
    outputRange: [1, 0],
    extrapolate: 'clamp',
  });
  const headerTranslate = scrollY.interpolate({
    inputRange: [0, 120],
    outputRange: [0, -35],
    extrapolate: 'clamp',
  });

  // ── API ──────────────────────────────────────────────────────
  const fetchNotifications = async () => {
    setLoadingNotifications(true);
    try {
      const res = await api.get('/borrower/notifications');
      setNotifications(res.data);
      setUnreadCount(res.data.filter((n: Notification) => !n.is_read).length);
    } catch (err) {
      console.log('Error fetching notifications:', err);
    } finally {
      setLoadingNotifications(false);
    }
  };

  const markAsRead = async (notificationId: number) => {
    try {
      await api.put(`/borrower/notifications/${notificationId}/read`);
      setNotifications(prev => prev.map(n => n.id === notificationId ? { ...n, is_read: true } : n));
      setUnreadCount(prev => Math.max(0, prev - 1));
    } catch (err) { console.log('Error marking as read:', err); }
  };

  const markAllAsRead = async () => {
    try {
      await api.put('/borrower/notifications/read-all');
      setNotifications(prev => prev.map(n => ({ ...n, is_read: true })));
      setUnreadCount(0);
    } catch (err) { console.log('Error marking all as read:', err); }
  };

  useEffect(() => {
    const unsubscribe = navigation.addListener('focus', () => { fetchNotifications(); });
    return unsubscribe;
  }, [navigation]);

  useEffect(() => {
    checkAuth();
    fetchCategories();
    fetchUser();
    fetchNotifications();
  }, []);

  useEffect(() => { fetchBooks(search); }, [selectedCategoryId, search]);

  const checkAuth = async () => {
    const token = await AsyncStorage.getItem('borrower_token');
    if (!token) navigation.replace('Login');
  };

  const fetchUser = async () => {
    try {
      const res = await api.get('/borrower/profile');
      const fullName = `${res.data.first_name || ''} ${res.data.last_name || ''}`.trim();
      setUserName(fullName || 'User');
    } catch (err) { console.log('Error fetching user profile:', err); }
  };

  const fetchCategories = async () => {
    try {
      const res = await api.get('/borrower/categories');
      setCategories(res.data);
    } catch (err) { console.log(err); }
  };

  const fetchBooks = useCallback(async (query: string = search) => {
    setLoading(true);
    try {
      const params: any = {};
      if (query) params.search = query;
      if (selectedCategoryId) params.category_id = selectedCategoryId;
      const res = await api.get('/borrower/books', { params });
      setBooks(res.data);
    } catch (err) { console.log(err); }
    finally { setLoading(false); }
  }, [search, selectedCategoryId]);

  const handleSearch = () => fetchBooks(search);
  const handleClearSearch = () => setSearch('');

  // ── Borrow-in (unchanged) ──────────────────────────────────
  const handleBorrowedIn = async (bookId: number) => {
    if (actionLoading) return;
    setActionLoading({ id: bookId, type: 'borrow-in' });
    try {
      await api.post('/borrower/borrow-in', { book_id: bookId });
      Alert.alert('Success', 'Book borrowed (In Library Use).');
      fetchBooks(search);
      fetchNotifications();
    } catch (e: any) {
      Alert.alert('Error', e.response?.data?.message || 'Failed to borrow.');
    } finally { setActionLoading(null); }
  };

  // ── Borrow-out with confirmation alert + modal ──────────────
  const handleBorrowedOut = (bookId: number) => {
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

  // ── Book Card ─────────────────────────────────────────────────
  const renderBook = ({ item }: { item: Book }) => {
    const isLoading       = actionLoading?.id === item.id;
    const isBorrowInLoad  = isLoading && actionLoading?.type === 'borrow-in';
    const isBorrowOutLoad = isLoading && actionLoading?.type === 'borrow-out';

    return (
      <TouchableOpacity
        style={s.card}
        activeOpacity={0.92}
        onPress={() => navigation.navigate('BookDetail', { bookId: item.id })}
      >
        <Image
          source={{
            uri: item.cover_image
              ? `${BASE_URL}/storage/${item.cover_image}`
              : 'https://placehold.co/120x170/dcfce7/0f4c2a?text=No+Cover',
          }}
          style={s.cover}
        />
        <View style={s.info}>
          <Text style={s.title} numberOfLines={2}>{item.title}</Text>
          <Text style={s.author}>by {item.author}</Text>

          <View style={s.metaRow}>
            <View style={s.metaBadge}>
              <Ionicons name="calendar-outline" size={11} color={C.muted} />
              <Text style={s.metaText}>{item.year || 'N/A'}</Text>
            </View>
            {item.category && (
              <View style={s.metaBadge}>
                <Ionicons name="book-outline" size={11} color={C.muted} />
                <Text numberOfLines={1} style={s.metaText}>{item.category.name}</Text>
              </View>
            )}
          </View>

          <Text style={s.desc} numberOfLines={2}>
            {item.description || 'No description available'}
          </Text>

          <View style={s.stockRow}>
            <Ionicons
              name={item.available_copies > 0 ? 'checkmark-circle' : 'close-circle'}
              size={14}
              color={item.available_copies > 0 ? C.brightGreen : C.red}
            />
            <Text style={[s.stockText, item.available_copies > 0 ? s.avail : s.unavail]}>
              {item.available_copies > 0 ? `${item.available_copies} Available` : 'Unavailable'}
            </Text>
          </View>

          <View style={s.actions}>
            <TouchableOpacity
              style={[s.btnIn, (!item.available_copies || isBorrowInLoad) && s.btnDisabled]}
              disabled={!item.available_copies || isBorrowInLoad}
              onPress={() => handleBorrowedIn(item.id)}
            >
              {isBorrowInLoad
                ? <ActivityIndicator size={12} color="#fff" />
                : <><Ionicons name="library-outline" size={13} color="#fff" /><Text style={s.btnTxt}>In Library</Text></>}
            </TouchableOpacity>
            <TouchableOpacity
              style={[s.btnOut, (!item.available_copies || isBorrowOutLoad) && s.btnDisabled]}
              disabled={!item.available_copies || isBorrowOutLoad}
              onPress={() => handleBorrowedOut(item.id)}
            >
              {isBorrowOutLoad
                ? <ActivityIndicator size={12} color="#fff" />
                : <><Ionicons name="home-outline" size={13} color="#fff" /><Text style={s.btnTxt}>Take Home</Text></>}
            </TouchableOpacity>
          </View>
        </View>
      </TouchableOpacity>
    );
  };

  // ── Notification Detail Modal (updated with Locate Book button) ──
  const NotificationDetailModal = () => {
    if (!selectedNotification) return null;
    const payload = selectedNotification.data || {};
    const isApproved = selectedNotification.type === 'borrow_approved';

    return (
      <Modal
        visible={showDetailModal}
        animationType="slide"
        transparent={false}
        onRequestClose={() => setShowDetailModal(false)}
      >
        <SafeAreaView style={s.modalWrap}>
          <View style={s.modalHead}>
            <Text style={s.modalHeadTitle}>Notification Details</Text>
            <TouchableOpacity onPress={() => setShowDetailModal(false)} style={s.closeBtn}>
              <Ionicons name="close" size={26} color={C.deepGreen} />
            </TouchableOpacity>
          </View>
          <ScrollView contentContainerStyle={s.detailBody}>
            <View style={s.detailBanner}>
              <Ionicons name="notifications" size={22} color={C.midGreen} />
            </View>
            <Text style={s.detailTitle}>{selectedNotification.title}</Text>
            <Text style={s.detailMsg}>{selectedNotification.message}</Text>
            <View style={s.divider} />

            <View style={s.detailRow}>
              <Text style={s.detailLabel}>📅 Date</Text>
              <Text style={s.detailVal}>{new Date(selectedNotification.created_at).toLocaleString()}</Text>
            </View>
            {payload.book_title && (
              <View style={s.detailRow}>
                <Text style={s.detailLabel}>📖 Book</Text>
                <Text style={s.detailVal}>{payload.book_title}</Text>
              </View>
            )}
            {payload.due_date && (
              <View style={s.detailRow}>
                <Text style={s.detailLabel}>⏰ Due Date</Text>
                <Text style={s.detailVal}>{new Date(payload.due_date).toLocaleString()}</Text>
              </View>
            )}
            {payload.loan_type && (
              <View style={s.detailRow}>
                <Text style={s.detailLabel}>🏷️ Loan Type</Text>
                <Text style={s.detailVal}>{payload.loan_type === 'borrowed_out' ? 'Take Home' : 'In‑Library'}</Text>
              </View>
            )}
            {payload.status && (
              <View style={s.detailRow}>
                <Text style={s.detailLabel}>📌 Status</Text>
                <Text style={s.detailVal}>{payload.status}</Text>
              </View>
            )}

            {/* ✅ If this is a borrow_approved notification, show Locate Book button */}
            {isApproved && payload.borrowing_id && payload.book_id && (
              <TouchableOpacity
                style={[s.viewLoanBtn, { backgroundColor: C.amber, marginTop: 12 }]}
                onPress={() => {
                  setShowDetailModal(false);
                  navigation.navigate('LocateBook', {
                    borrowingId: payload.borrowing_id,
                    bookId: payload.book_id,
                    location: payload.location || 'Main Floor',
                  });
                }}
              >
                <Ionicons name="map-outline" size={18} color="#fff" />
                <Text style={[s.viewLoanTxt, { color: '#fff' }]}>Locate Book on Floor</Text>
              </TouchableOpacity>
            )}

            {/* Existing Loan Detail button */}
            {payload.loan_id && (
              <TouchableOpacity
                style={s.viewLoanBtn}
                onPress={() => {
                  setShowDetailModal(false);
                  (navigation as any).navigate('LoanDetail', { loanId: payload.loan_id });
                }}
              >
                <Ionicons name="document-text-outline" size={16} color="#fff" />
                <Text style={s.viewLoanTxt}>View Full Loan Details</Text>
              </TouchableOpacity>
            )}
          </ScrollView>
        </SafeAreaView>
      </Modal>
    );
  };

  // ── Notifications Modal ───────────────────────────────────────
  const NotificationsModal = () => (
    <Modal
      visible={showNotifications}
      animationType="slide"
      transparent={false}
      onRequestClose={() => setShowNotifications(false)}
    >
      <SafeAreaView style={s.modalWrap}>
        <View style={s.modalHead}>
          <Text style={s.modalHeadTitle}>Notifications</Text>
          <TouchableOpacity onPress={() => setShowNotifications(false)} style={s.closeBtn}>
            <Ionicons name="close" size={26} color={C.deepGreen} />
          </TouchableOpacity>
        </View>

        {/* Greeting */}
        <View style={s.greetBanner}>
          <View style={s.greetIcon}>
            <Ionicons name="person-circle-outline" size={32} color={C.midGreen} />
          </View>
          <View>
            <Text style={s.greetName}>Hello, {userName}!</Text>
            <Text style={s.greetSub}>Here are your latest updates</Text>
          </View>
        </View>

        {unreadCount > 0 && (
          <TouchableOpacity style={s.markAllBtn} onPress={markAllAsRead}>
            <Ionicons name="checkmark-done-outline" size={15} color={C.midGreen} />
            <Text style={s.markAllTxt}>Mark all as read</Text>
          </TouchableOpacity>
        )}

        {loadingNotifications
          ? <ActivityIndicator size="large" color={C.midGreen} style={{ marginTop: 50 }} />
          : notifications.length === 0
            ? (
              <View style={s.emptyNotif}>
                <Ionicons name="notifications-off-outline" size={52} color={C.border} />
                <Text style={s.emptyNotifTxt}>No notifications yet</Text>
              </View>
            )
            : (
              <FlatList
                data={notifications}
                keyExtractor={item => item.id.toString()}
                contentContainerStyle={{ paddingHorizontal: 16, paddingBottom: 24 }}
                renderItem={({ item }) => (
                  <View style={[s.notifItem, !item.is_read && s.notifUnread]}>
                    <View style={[s.notifDot, item.is_read && s.notifDotRead]} />
                    <View style={s.notifIconWrap}>
                      <Ionicons
                        name={item.is_read ? 'mail-open-outline' : 'mail-outline'}
                        size={20}
                        color={item.is_read ? C.muted : C.midGreen}
                      />
                    </View>
                    <View style={{ flex: 1 }}>
                      <Text style={s.notifTitle}>{item.title}</Text>
                      <Text style={s.notifMsg} numberOfLines={2}>{item.message}</Text>
                      <Text style={s.notifDate}>{new Date(item.created_at).toLocaleString()}</Text>
                      <TouchableOpacity
                        style={s.viewDetailsBtn}
                        onPress={() => {
                          markAsRead(item.id);
                          setSelectedNotification(item);
                          setShowDetailModal(true);
                        }}
                      >
                        <Text style={s.viewDetailsTxt}>View Details →</Text>
                      </TouchableOpacity>
                    </View>
                  </View>
                )}
              />
            )}
      </SafeAreaView>
    </Modal>
  );

  // ── Main render ───────────────────────────────────────────────
  return (
    <SafeAreaView style={s.safe}>
      <StatusBar barStyle="light-content" backgroundColor={C.deepGreen} />

      {/* Animated Header */}
      <Animated.View style={[s.header, { height: headerHeight }]}>
        <Animated.View style={{ opacity: headerOpacity, transform: [{ translateY: headerTranslate }] }}>
          <View style={s.libraryRow}>
            <Image
              source={{ uri: `${BASE_URL}/storage/images/lib.png` }}
              style={s.libraryLogo}
            />
            <Text style={s.libraryName}>Misamis Oriental Provincial Library</Text>
          </View>
          <View style={s.welcomeRow}>
            <Text style={s.welcome} numberOfLines={1}>Welcome back, {userName}!</Text>
            <TouchableOpacity style={s.notifBtn} onPress={() => setShowNotifications(true)}>
              <Ionicons name="notifications-outline" size={22} color="#fff" />
              {unreadCount > 0 && (
                <View style={s.badge}>
                  <Text style={s.badgeTxt}>{unreadCount > 9 ? '9+' : unreadCount}</Text>
                </View>
              )}
            </TouchableOpacity>
          </View>
          <Text style={s.headerTitle}>Browse Library Books</Text>
          <Text style={s.headerSub}>Discover your next favourite read</Text>
        </Animated.View>
      </Animated.View>

      {/* Book List */}
      <Animated.FlatList
        data={books}
        keyExtractor={item => item.id.toString()}
        renderItem={renderBook}
        showsVerticalScrollIndicator={false}
        contentContainerStyle={s.list}
        ListHeaderComponent={
          <>
            {/* Search */}
            <View style={s.searchBox}>
              <Ionicons name="search-outline" size={19} color={C.muted} />
              <TextInput
                placeholder="Search books..."
                placeholderTextColor={C.muted}
                value={search}
                onChangeText={setSearch}
                onSubmitEditing={handleSearch}
                style={s.searchInput}
                returnKeyType="search"
              />
              {search !== '' && (
                <TouchableOpacity onPress={handleClearSearch} activeOpacity={0.7}>
                  <Ionicons name="close-circle" size={20} color={C.red} />
                </TouchableOpacity>
              )}
            </View>

            {/* Category chips */}
            <View style={{ marginTop: 14, marginBottom: 8 }}>
              <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ paddingRight: 8 }}>
                <TouchableOpacity
                  style={[s.chip, !selectedCategoryId && s.chipActive]}
                  onPress={() => setSelectedCategoryId(null)}
                >
                  <Text style={[s.chipTxt, !selectedCategoryId && s.chipTxtActive]}>All</Text>
                </TouchableOpacity>
                {categories.map(cat => (
                  <TouchableOpacity
                    key={cat.id}
                    style={[s.chip, selectedCategoryId === cat.id && s.chipActive]}
                    onPress={() => setSelectedCategoryId(cat.id)}
                  >
                    <Text numberOfLines={1} style={[s.chipTxt, selectedCategoryId === cat.id && s.chipTxtActive]}>
                      {cat.name}
                    </Text>
                  </TouchableOpacity>
                ))}
              </ScrollView>
            </View>
          </>
        }
        ListEmptyComponent={
          !loading ? (
            <View style={s.empty}>
              <Ionicons name="book-outline" size={56} color={C.border} />
              <Text style={s.emptyTitle}>No books found</Text>
              <Text style={s.emptyTxt}>{search ? 'Try a different search term' : 'Try another category'}</Text>
            </View>
          ) : null
        }
        ListFooterComponent={loading ? <ActivityIndicator size="large" color={C.midGreen} style={{ paddingVertical: 40 }} /> : null}
        onScroll={Animated.event([{ nativeEvent: { contentOffset: { y: scrollY } } }], { useNativeDriver: false })}
        scrollEventThrottle={16}
      />

      <NotificationsModal />
      <NotificationDetailModal />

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
          fetchBooks(search);
          Alert.alert('Success', 'Your request has been submitted. Awaiting admin approval.');
        }}
      />
    </SafeAreaView>
  );
}

// ── Styles ────────────────────────────────────────────────────────────────────
const s = StyleSheet.create({
  safe: { flex: 1, backgroundColor: C.bg },

  // Header
  header: {
    backgroundColor: C.deepGreen,
    paddingTop: 18,
    paddingHorizontal: 20,
    borderBottomLeftRadius: 32,
    borderBottomRightRadius: 32,
    overflow: 'hidden',
    marginBottom: 4,
  },
  libraryRow: { flexDirection: 'row', alignItems: 'center', marginBottom: 10 },
  libraryLogo: {
    width: 40, height: 40, borderRadius: 10,
    backgroundColor: C.lightGreen,
    borderWidth: 1.5, borderColor: 'rgba(255,255,255,0.25)',
  },
  libraryName: {
    flex: 1, fontSize: 14, fontWeight: '700', color: '#e8f5ee',
    paddingLeft: 12,
  },
  welcomeRow: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 2 },
  welcome: { color: '#fff', fontSize: 17, fontWeight: '600', flex: 1, paddingRight: 12 },
  notifBtn: {
    width: 40, height: 40, justifyContent: 'center', alignItems: 'center',
    backgroundColor: 'rgba(255,255,255,0.12)', borderRadius: 10, position: 'relative',
  },
  badge: {
    position: 'absolute', top: 5, right: 5,
    backgroundColor: C.red, borderRadius: 10,
    minWidth: 18, height: 18,
    justifyContent: 'center', alignItems: 'center',
    paddingHorizontal: 3, borderWidth: 1.5, borderColor: C.deepGreen,
  },
  badgeTxt: { color: '#fff', fontSize: 9, fontWeight: '800' },
  headerTitle: { color: '#e8f5ee', fontSize: 21, fontWeight: '800', textAlign: 'center', marginTop: 4 },
  headerSub:   { color: 'rgba(255,255,255,0.6)', fontSize: 13, textAlign: 'center', marginTop: 3 },

  // List
  list: { paddingHorizontal: 16, paddingBottom: 120 },

  // Search
  searchBox: {
    flexDirection: 'row', alignItems: 'center',
    backgroundColor: C.white,
    height: 52, borderRadius: 16,
    paddingHorizontal: 16, marginTop: 14,
    borderWidth: 1.5, borderColor: C.border,
    shadowColor: C.deepGreen, shadowOpacity: 0.06, shadowRadius: 8,
    shadowOffset: { width: 0, height: 3 }, elevation: 3,
  },
  searchInput: { flex: 1, marginLeft: 10, fontSize: 14, color: C.charcoal },

  // Category chips
  chip: {
    backgroundColor: C.lightGreen,
    paddingHorizontal: 16, paddingVertical: 9,
    borderRadius: 99, marginRight: 8,
    minWidth: 60, alignItems: 'center', justifyContent: 'center',
    borderWidth: 1, borderColor: C.border,
  },
  chipActive: { backgroundColor: C.deepGreen, borderColor: C.deepGreen },
  chipTxt:    { fontSize: 12, fontWeight: '700', color: C.midGreen },
  chipTxtActive: { color: '#fff' },

  // Book card
  card: {
    flexDirection: 'row', backgroundColor: C.white,
    borderRadius: 20, padding: 14, marginBottom: 16,
    borderWidth: 1, borderColor: C.border,
    shadowColor: C.deepGreen, shadowOpacity: 0.07,
    shadowRadius: 10, shadowOffset: { width: 0, height: 3 }, elevation: 4,
  },
  cover: { width: 98, height: 140, borderRadius: 14, backgroundColor: C.lightGreen },
  info:  { flex: 1, marginLeft: 14 },
  title: { fontSize: 16, fontWeight: '800', color: C.charcoal, lineHeight: 22 },
  author:{ marginTop: 3, color: C.muted, fontSize: 12, marginBottom: 8 },
  metaRow:  { flexDirection: 'row', flexWrap: 'wrap', marginBottom: 8 },
  metaBadge:{
    flexDirection: 'row', alignItems: 'center',
    backgroundColor: C.paleGreen,
    borderRadius: 99, paddingHorizontal: 9, paddingVertical: 5,
    marginRight: 6, marginBottom: 6, maxWidth: 120,
    borderWidth: 1, borderColor: C.border,
  },
  metaText:  { marginLeft: 4, fontSize: 10, color: C.muted, fontWeight: '600' },
  desc:      { color: C.muted, fontSize: 11, lineHeight: 16, marginBottom: 8 },
  stockRow:  { flexDirection: 'row', alignItems: 'center', marginBottom: 12 },
  stockText: { marginLeft: 5, fontSize: 11, fontWeight: '700' },
  avail:     { color: C.brightGreen },
  unavail:   { color: C.red },
  actions:   { flexDirection: 'row', gap: 8 },
  btnIn: {
    flex: 1, backgroundColor: C.midGreen, height: 40, borderRadius: 12,
    alignItems: 'center', justifyContent: 'center', flexDirection: 'row', gap: 5,
  },
  btnOut: {
    flex: 1, backgroundColor: C.amber, height: 40, borderRadius: 12,
    alignItems: 'center', justifyContent: 'center', flexDirection: 'row', gap: 5,
  },
  btnDisabled: { opacity: 0.45 },
  btnTxt: { color: '#fff', fontSize: 11, fontWeight: '700' },

  // Empty state
  empty:      { alignItems: 'center', justifyContent: 'center', paddingVertical: 60 },
  emptyTitle: { fontSize: 18, fontWeight: '700', color: C.charcoal, marginTop: 14 },
  emptyTxt:   { color: C.muted, marginTop: 5, fontSize: 13 },

  // Shared modal wrapper
  modalWrap: { flex: 1, backgroundColor: C.white },
  modalHead: {
    flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center',
    paddingHorizontal: 20, paddingTop: 16, paddingBottom: 14,
    borderBottomWidth: 1, borderBottomColor: C.border,
  },
  modalHeadTitle: { fontSize: 20, fontWeight: '800', color: C.deepGreen },
  closeBtn: {
    width: 34, height: 34, borderRadius: 8,
    backgroundColor: C.paleGreen, alignItems: 'center', justifyContent: 'center',
  },

  // Notifications modal
  greetBanner: {
    flexDirection: 'row', alignItems: 'center', gap: 12,
    backgroundColor: C.paleGreen, borderWidth: 1, borderColor: C.border,
    margin: 16, borderRadius: 16, padding: 14,
  },
  greetIcon: {
    width: 46, height: 46, borderRadius: 23,
    backgroundColor: C.lightGreen, alignItems: 'center', justifyContent: 'center',
  },
  greetName: { fontSize: 17, fontWeight: '800', color: C.deepGreen },
  greetSub:  { fontSize: 12, color: C.muted, marginTop: 2 },
  markAllBtn: {
    flexDirection: 'row', alignItems: 'center', gap: 6,
    alignSelf: 'flex-end', marginRight: 20, marginBottom: 10,
    backgroundColor: C.lightGreen, borderRadius: 8, paddingHorizontal: 12, paddingVertical: 7,
  },
  markAllTxt: { color: C.midGreen, fontSize: 12, fontWeight: '700' },
  emptyNotif: { alignItems: 'center', justifyContent: 'center', marginTop: 80 },
  emptyNotifTxt: { marginTop: 12, fontSize: 15, color: C.muted },
  notifItem: {
    flexDirection: 'row', alignItems: 'flex-start',
    paddingVertical: 14, paddingHorizontal: 4,
    borderBottomWidth: 1, borderBottomColor: C.paleGreen,
    position: 'relative',
  },
  notifUnread: { backgroundColor: '#f0fdf4' },
  notifDot: {
    width: 7, height: 7, borderRadius: 4,
    backgroundColor: C.brightGreen, marginTop: 6, marginRight: 6, flexShrink: 0,
  },
  notifDotRead: { backgroundColor: 'transparent' },
  notifIconWrap: {
    width: 36, height: 36, borderRadius: 10,
    backgroundColor: C.paleGreen, alignItems: 'center', justifyContent: 'center',
    marginRight: 12, flexShrink: 0,
  },
  notifTitle: { fontSize: 14, fontWeight: '700', color: C.charcoal },
  notifMsg:   { fontSize: 12, color: C.muted, marginTop: 2, lineHeight: 17 },
  notifDate:  { fontSize: 10, color: C.border, marginTop: 4 },
  viewDetailsBtn: {
    marginTop: 8, alignSelf: 'flex-start',
    backgroundColor: C.lightGreen, borderRadius: 7,
    paddingHorizontal: 10, paddingVertical: 5,
  },
  viewDetailsTxt: { color: C.midGreen, fontSize: 11, fontWeight: '700' },

  // Detail modal
  detailBody:   { padding: 20 },
  detailBanner: {
    width: 52, height: 52, borderRadius: 14,
    backgroundColor: C.lightGreen, alignItems: 'center', justifyContent: 'center',
    marginBottom: 14,
  },
  detailTitle: { fontSize: 19, fontWeight: '800', color: C.charcoal, marginBottom: 6 },
  detailMsg:   { fontSize: 14, color: C.muted, lineHeight: 21, marginBottom: 16 },
  divider:     { height: 1, backgroundColor: C.border, marginBottom: 16 },
  detailRow: {
    backgroundColor: C.paleGreen, borderRadius: 10,
    padding: 12, marginBottom: 10, borderWidth: 1, borderColor: C.border,
  },
  detailLabel: { fontSize: 11, fontWeight: '700', color: C.muted, marginBottom: 3, textTransform: 'uppercase', letterSpacing: 0.5 },
  detailVal:   { fontSize: 14, color: C.charcoal, fontWeight: '600' },
  viewLoanBtn: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8,
    backgroundColor: C.deepGreen, padding: 14, borderRadius: 14, marginTop: 20,
  },
  viewLoanTxt: { color: '#fff', fontSize: 14, fontWeight: '700' },
});