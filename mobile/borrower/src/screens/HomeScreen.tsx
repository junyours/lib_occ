import React, { useState, useEffect, useRef, useCallback, } from 'react';
import {
  View, Text, TextInput, TouchableOpacity, StyleSheet,
  ActivityIndicator, Image, FlatList, StatusBar, Alert,
  Modal, ScrollView, Platform,
} from 'react-native';
import { SafeAreaView, useSafeAreaInsets } from 'react-native-safe-area-context';
import { LinearGradient } from 'expo-linear-gradient';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { RootStackParamList } from '../navigation/AppNavigator';
import api from '../api/client';
import { Ionicons } from '@expo/vector-icons';
import BorrowOutModal from './BorrowOutModal';
// import Logo from '../../assets/icon.png';
import { BASE_URL } from '../api/config';

/* ─── Design tokens (sky blue / navy / white — same as Borrower LoginScreen) ─── */
const C = {
  navy:     '#0f2f66',
  blue:     '#2563eb',
  blueDark: '#1d4ed8',
  sky:      '#38bdf8',
  pale:     '#eaf1ff',
  soft:     '#f5f9ff',
  line:     '#d7e3f8',
  muted:    '#64748b',
  ink:      '#0f172a',
  bg:       '#fbfdff',
  white:    '#ffffff',
  ok:       '#16a34a',
  red:      '#ef4444',
  amber:    '#f59e0b',
};

// System serif — same as LoginScreen
const FONT_SERIF = Platform.select({ ios: 'Georgia', android: 'serif', default: 'serif' });

type Book = {
  id: number;
  title: string;
  author: string;
  description?: string;
  year?: number;
  category?: { id: number; name: string };
  cover_image: string | null;
  available_copies: number;
  location?: string;
};

type Category = { id: number; name: string };

type Notification = {
  id: number;
  title: string;
  message: string;
  is_read: boolean;
  created_at: string;
  data?: any;
  type?: string;
};

type VerificationStatus = 'verified' | 'pending' | 'rejected';

type HomeScreenProps = {
  navigation: NativeStackNavigationProp<RootStackParamList, 'Main'>;
};

export default function HomeScreen({ navigation }: HomeScreenProps) {
  const insets = useSafeAreaInsets();

  const [books, setBooks]                     = useState<Book[]>([]);
  const [categories, setCategories]           = useState<Category[]>([]);
  const [loading, setLoading]                 = useState(true);
  const [search, setSearch]                   = useState('');
  const [selectedCategoryId, setSelectedCategoryId] = useState<number | null>(null);
  const [actionLoading, setActionLoading]     = useState<{ id: number; type: string } | null>(null);
  const [userName, setUserName]               = useState('User');
  const [verificationStatus, setVerificationStatus] = useState<VerificationStatus>('verified');
  const [rejectionReason, setRejectionReason] = useState<string | null>(null);
  const [logoUrl, setLogoUrl] = useState<string | null>(null);

  const [statsLoading, setStatsLoading] = useState(false);
  const [topBorrowers, setTopBorrowers] = useState<{ name: string; count: number }[]>([]);
  const [topBooks, setTopBooks] = useState<any[]>([]);

  const isVerified = verificationStatus === 'verified';
  const isPending  = verificationStatus === 'pending';
  const isRejected = verificationStatus === 'rejected';

  const [showBorrowModal, setShowBorrowModal] = useState(false);
  const [selectedBookId, setSelectedBookId]   = useState<number | null>(null);
  const [notifications, setNotifications]     = useState<Notification[]>([]);
  const [unreadCount, setUnreadCount]         = useState(0);
  const [showNotifications, setShowNotifications] = useState(false);
  const [loadingNotifications, setLoadingNotifications] = useState(false);
  const [selectedNotification, setSelectedNotification] = useState<Notification | null>(null);
  const [showDetailModal, setShowDetailModal] = useState(false);
  const [savedBooks, setSavedBooks]           = useState<Set<number>>(new Set());
  const [visibleCount, setVisibleCount] = useState(20);
  const flatListRef = useRef<FlatList>(null);

  // ── API ──────────────────────────────────────────────────────
  const fetchNotifications = async () => {
    setLoadingNotifications(true);
    try {
      const res = await api.get('/borrower/notifications');
      setNotifications(res.data);
      setUnreadCount(res.data.filter((n: Notification) => !n.is_read).length);
    } catch (err) { console.log('fetchNotifications:', err); }
    finally { setLoadingNotifications(false); }
  };

  const markAsRead = async (id: number) => {
    try {
      await api.put(`/borrower/notifications/${id}/read`);
      setNotifications(prev => prev.map(n => n.id === id ? { ...n, is_read: true } : n));
      setUnreadCount(prev => Math.max(0, prev - 1));
    } catch (err) { console.log(err); }
  };

  const markAllAsRead = async () => {
    try {
      await api.put('/borrower/notifications/read-all');
      setNotifications(prev => prev.map(n => ({ ...n, is_read: true })));
      setUnreadCount(0);
    } catch (err) { console.log(err); }
  };

  const fetchStats = async () => {
    setStatsLoading(true);
    try {
      const res = await api.get('/borrower/stats');
      setTopBorrowers(res.data.top_borrowers || []);
      setTopBooks(res.data.top_books || []);
    } catch (err) {
      console.log('fetchStats error:', err);
      setTopBorrowers([]);
      setTopBooks([]);
    } finally {
      setStatsLoading(false);
    }
  };


  const fetchAppSettings = async () => {
    try {
      const res = await api.get('/app-settings');
      setLogoUrl(res.data.logo_url || null);
    } catch (err) {
      console.log('fetchAppSettings error:', err);
      setLogoUrl(null);
    }
  };

  useEffect(() => {
    const unsub = navigation.addListener('focus', () => {
      fetchNotifications();
      fetchUser();
      fetchStats();
      fetchAppSettings(); //
    });
    return unsub;
  }, [navigation]);

  useEffect(() => {
    checkAuth();
    fetchCategories();
    fetchUser();
    fetchNotifications();
    fetchStats();
    fetchAppSettings(); //
  }, []);

  useEffect(() => { fetchBooks(); }, [selectedCategoryId]);

  useEffect(() => {
    if (search === '') return;
    const timer = setTimeout(() => { fetchBooks(search); }, 400);
    return () => clearTimeout(timer);
  }, [search]);

  const checkAuth = async () => {
    const token = await AsyncStorage.getItem('borrower_token');
    if (!token) navigation.replace('Login');
  };

  const fetchUser = async () => {
    try {
      const res = await api.get('/borrower/profile');
      const full = `${res.data.first_name || ''} ${res.data.last_name || ''}`.trim();
      setUserName(full || 'User');
      const status: VerificationStatus =
        res.data.verification_status === 'pending' || res.data.verification_status === 'rejected'
          ? res.data.verification_status
          : 'verified';
      setVerificationStatus(status);
      setRejectionReason(res.data.rejection_reason || null);
    } catch (err) { console.log(err); }
  };

  const fetchCategories = async () => {
    try {
      const res = await api.get('/borrower/categories');
      setCategories(res.data);
    } catch (err) { console.log(err); }
  };

  const searchRef = useRef('');
  const fetchBooks = useCallback(async (query?: string) => {
    setLoading(true);
    setVisibleCount(20); // ✅ I-RESET SA 20 MATAG FETCH
    try {
      const params: any = {};
      const q = query !== undefined ? query : searchRef.current;
      if (q) params.search = q;
      if (selectedCategoryId) params.category_id = selectedCategoryId;
      const res = await api.get('/borrower/books', { params });
      setBooks(res.data);
    } catch (err) { console.log(err); }
    finally { setLoading(false); }
  }, [selectedCategoryId]);

  useEffect(() => { searchRef.current = search; }, [search]);

  const handleSearch = () => fetchBooks(search);
  const handleSearchChange = (text: string) => { setSearch(text); };
  const handleClearSearch = () => {
    setSearch('');
    searchRef.current = '';
    fetchBooks('');
  };

  const toggleSave = (id: number) => {
    setSavedBooks(prev => {
      const next = new Set(prev);
      next.has(id) ? next.delete(id) : next.add(id);
      return next;
    });
  };

  const goToResubmit = () => {
    (navigation as any).navigate('Profile', { openResubmit: true });
  };

  const blockIfRestricted = () => {
    if (isPending) {
      Alert.alert(
        'Verification Pending',
        "Your account is pending verification by an admin. You can browse the library, but borrowing actions are disabled until your account is verified."
      );
      return true;
    }
    if (isRejected) {
      Alert.alert(
        'Verification Rejected',
        "Your account's verification was rejected. Borrowing actions are disabled until you resubmit your information and an admin verifies your account. You can do this from your Profile."
      );
      return true;
    }
    return false;
  };

  const handleBorrowedIn = (bookId: number) => {
    if (actionLoading) return;
    if (blockIfRestricted()) return;

    Alert.alert(
      'Confirm Borrow‑in',
      'Do you want to borrow this book for in‑library use only?',
      [
        { text: 'Cancel', style: 'cancel' },
        {
          text: 'Proceed',
          onPress: async () => {
            setActionLoading({ id: bookId, type: 'borrow-in' });
            try {
              const response = await api.post('/borrower/request-borrow-in', { book_id: bookId });
              const borrowing = response.data.borrowing;
              const borrowedBook = books.find(b => b.id === bookId);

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
                        location: borrowedBook?.location || 'Main Floor',
                        type: 'borrowed_in',
                      });
                    },
                  },
                ]
              );
              fetchBooks(search);
              fetchNotifications();
            } catch (e: any) {
              Alert.alert('Error', e.response?.data?.message || 'Failed to submit request.');
            } finally {
              setActionLoading(null);
            }
          },
        },
      ]
    );
  };

  const handleBorrowedOut = (bookId: number) => {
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

  // ── Book Card ─────────────────────────────────────────────────
  const BookCard = ({ item }: { item: Book }) => {
    const isLoading      = actionLoading?.id === item.id;
    const isBorrowInLoad = isLoading && actionLoading?.type === 'borrow-in';
    const isBorrowOutLoad= isLoading && actionLoading?.type === 'borrow-out';
    const saved          = savedBooks.has(item.id);
    const avail          = item.available_copies > 0;

    return (
      <TouchableOpacity
        style={s.card}
        activeOpacity={0.93}
        onPress={() => navigation.navigate('BookDetail', { bookId: item.id })}
      >
        <Image
          source={{
            uri: item.cover_image
              ? `${BASE_URL}/storage/${item.cover_image}`
              : `https://placehold.co/100x150/eaf1ff/0f2f66?text=${encodeURIComponent(item.title[0])}`,
          }}
          style={s.cover}
          resizeMode="cover"
        />
        <View style={s.info}>
          {item.category && <Text style={s.catTag}>{item.category.name}</Text>}
          <View style={s.titleRow}>
            <Text style={s.title} numberOfLines={2}>{item.title}</Text>
            <TouchableOpacity onPress={() => toggleSave(item.id)} style={s.bookmarkBtn}>
              <Ionicons name={saved ? 'bookmark' : 'bookmark-outline'} size={18} color={saved ? C.blue : C.muted} />
            </TouchableOpacity>
          </View>
          <Text style={s.author}>by {item.author}</Text>
          <View style={s.metaRow}>
            {item.year && (
              <View style={s.metaPill}>
                <Ionicons name="calendar-outline" size={10} color={C.muted} />
                <Text style={s.metaTxt}>{item.year}</Text>
              </View>
            )}
            {item.category && (
              <View style={s.metaPill}>
                <Ionicons name="layers-outline" size={10} color={C.muted} />
                <Text style={s.metaTxt} numberOfLines={1}>{item.category.name}</Text>
              </View>
            )}
          </View>
          <Text style={s.desc} numberOfLines={2}>
            {item.description || 'No description available.'}
          </Text>
          <View style={s.availRow}>
            <Ionicons name={avail ? 'checkmark-circle' : 'close-circle'} size={13} color={avail ? C.ok : C.red} />
            <Text style={[s.availTxt, { color: avail ? C.ok : C.red }]}>
              {avail ? `${item.available_copies} Available` : 'Unavailable'}
            </Text>
            {!isVerified && (
              <View style={[s.pendingPill, isRejected && s.rejectedPill]}>
                <Ionicons name={isRejected ? 'close-circle-outline' : 'time-outline'} size={10} color={isRejected ? C.red : C.amber} />
                <Text style={[s.pendingPillTxt, isRejected && s.rejectedPillTxt]}>
                  {isRejected ? 'Verification rejected' : 'Pending verification'}
                </Text>
              </View>
            )}
          </View>
          <View style={s.btnRow}>
            <TouchableOpacity
              style={[s.btnIn, (!avail || isBorrowInLoad || !isVerified) && s.btnDis]}
              disabled={!avail || !!isBorrowInLoad || !isVerified}
              onPress={() => handleBorrowedIn(item.id)}
            >
              {isBorrowInLoad ? <ActivityIndicator size={12} color="#fff" /> : (
                <>
                  <Ionicons name={!isVerified ? 'lock-closed-outline' : 'library-outline'} size={13} color="#fff" />
                  <Text style={s.btnTxt}>Borrowed-In</Text>
                </>
              )}
            </TouchableOpacity>
            <TouchableOpacity
              style={[s.btnOut, (!avail || isBorrowOutLoad || !isVerified) && s.btnDis]}
              disabled={!avail || !!isBorrowOutLoad || !isVerified}
              onPress={() => handleBorrowedOut(item.id)}
            >
              {isBorrowOutLoad ? <ActivityIndicator size={12} color="#fff" /> : (
                <>
                  <Ionicons name={!isVerified ? 'lock-closed-outline' : 'home-outline'} size={13} color="#fff" />
                  <Text style={s.btnTxt}>Borrowed-Out</Text>
                </>
              )}
            </TouchableOpacity>
          </View>
        </View>
      </TouchableOpacity>
    );
  };

  // ── Header (rendered inside FlatList so it scrolls naturally) ──
  const Header = () => (
    <View style={[s.header, { paddingTop: insets.top + 12 }]}>
      <View style={s.headerTop}>
        <View style={s.brandRow}>
          <View style={s.logoCard}>
            <Image
              source={logoUrl ? { uri: logoUrl } : require('../../assets/icon.png')}
              style={s.logo}
              resizeMode="contain"
            />
          </View>
          {/* <Image source={{ uri: `${BASE_URL}/storage/images/icon.png` }} style={s.logo} /> */}
          <View>
            <Text style={s.libName}>Opol Community College</Text>
            <Text style={s.libSub}>Library</Text>
          </View>
        </View>
        <TouchableOpacity style={s.bellBtn} onPress={() => setShowNotifications(true)}>
          <Ionicons name="notifications-outline" size={21} color={C.navy} />
          {unreadCount > 0 && (
            <View style={s.bellBadge}>
              <Text style={s.bellBadgeTxt}>{unreadCount > 9 ? '9+' : unreadCount}</Text>
            </View>
          )}
        </TouchableOpacity>
      </View>
      <Text style={s.welcomeTxt}>Welcome back, {userName}! 👋</Text>
      <Text style={s.headerHeadline}>
        Browse <Text style={{ color: C.blue, fontStyle: 'italic' }}>Library Books</Text>
      </Text>
      <Text style={s.headerSub}>Discover your next favourite read</Text>
    </View>
  );

  // ── Main render ───────────────────────────────────────────────
  return (
    <LinearGradient
      colors={[C.bg, '#eaf1ff']}
      start={{ x: 0, y: 0 }}
      end={{ x: 1, y: 1 }}
      style={s.safe}
    >
      <StatusBar barStyle="dark-content" backgroundColor={C.bg} />
      <View style={s.shapeTop} pointerEvents="none" />
      <View style={s.shapeBottom} pointerEvents="none" />

      <FlatList
        ref={flatListRef}   // ✅ IBUTANG DIRI — first prop
        data={books.slice(0, visibleCount)} // ✅ Limitahan ang display
        keyExtractor={item => item.id.toString()}
        renderItem={({ item }) => <BookCard item={item} />}
        showsVerticalScrollIndicator={false}
        contentContainerStyle={s.list}
        keyboardShouldPersistTaps="handled"
        ListHeaderComponent={
          <>
            {/* ✅ Header scrolls with content — only visible at the very top */}
            <Header />

            <View style={s.contentSection}>
              {/* Verification banner */}
              {!isVerified && (
                <View style={[s.pendingBanner, isRejected && s.rejectedBanner]}>
                  <Ionicons name={isRejected ? 'close-circle-outline' : 'time-outline'} size={16} color={isRejected ? C.red : C.amber} />
                  <View style={{ flex: 1 }}>
                    <Text style={[s.pendingBannerTxt, isRejected && s.rejectedBannerTxt]}>
                      {isRejected
                        ? `Your account verification was rejected${rejectionReason ? `: ${rejectionReason}` : '.'} You can browse freely, but borrowing is disabled until you resubmit and get verified.`
                        : 'Your account is pending verification. You can browse freely, but borrowing is disabled until an admin verifies your account.'}
                    </Text>
                    {isRejected && (
                      <TouchableOpacity style={s.resubmitBannerBtn} onPress={goToResubmit}>
                        <Ionicons name="refresh-circle-outline" size={13} color="#fff" />
                        <Text style={s.resubmitBannerBtnTxt}>Resubmit Verification</Text>
                      </TouchableOpacity>
                    )}
                  </View>
                </View>
              )}

              {/* Search bar */}
              <View style={s.searchBar}>
                <Ionicons name="search-outline" size={18} color={C.muted} />
                <TextInput
                  style={s.searchInput}
                  placeholder="Search books by title, author, or keyword..."
                  placeholderTextColor="#94a3b8"
                  value={search}
                  onChangeText={handleSearchChange}
                  onSubmitEditing={handleSearch}
                  returnKeyType="search"
                />
                {search !== '' && (
                  <TouchableOpacity onPress={handleClearSearch}>
                    <Ionicons name="close-circle" size={18} color={C.red} />
                  </TouchableOpacity>
                )}
                <TouchableOpacity style={s.filterBtn} onPress={handleSearch}>
                  <Ionicons name="options-outline" size={18} color={C.blue} />
                </TouchableOpacity>
              </View>

              {/* Category chips */}
              <ScrollView
                horizontal
                showsHorizontalScrollIndicator={false}
                contentContainerStyle={s.chipsRow}
                style={{ marginBottom: 12 }}
              >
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
                    <Text style={[s.chipTxt, selectedCategoryId === cat.id && s.chipTxtActive]} numberOfLines={1}>
                      {cat.name}
                    </Text>
                  </TouchableOpacity>
                ))}
              </ScrollView>

              {/* Stats */}
              {!loading && !statsLoading && (
                <View style={s.statsContainer}>

                  {/* TOP 5 MOST ACTIVE BORROWERS */}
                  <View style={s.topBooksContainer}>
                    <View style={s.topBooksHeader}>
                      <Ionicons name="trophy" size={16} color={C.amber} />
                      <Text style={s.topBooksTitle}>🏆 Top 5 Most Active Borrowers</Text>
                    </View>

                    {topBorrowers.length > 0 ? (
                      <ScrollView horizontal showsHorizontalScrollIndicator={false}>
                        {topBorrowers.map((borrower, index) => (
                          <View key={`${borrower.name}-${index}`} style={s.topBorrowerItem}>
                            <View style={s.topBookRank}>
                              <Text style={s.topBookRankTxt}>#{index + 1}</Text>
                            </View>

                            <View style={s.borrowerAvatar}>
                              <Ionicons name="person" size={22} color={C.blue} />
                            </View>

                            <Text style={s.topBookTitle} numberOfLines={2}>
                              {borrower.name}
                            </Text>

                            <Text style={s.topBookBorrowCount}>
                              {borrower.count} books borrowed
                            </Text>
                          </View>
                        ))}
                      </ScrollView>
                    ) : (
                      <Text style={s.topBookBorrowCount}>No borrower records yet.</Text>
                    )}
                  </View>

                  {/* TOP 5 MOST BORROWED BOOKS */}
                  {topBooks.length > 0 && (
                    <View style={[s.topBooksContainer, { marginTop: 12 }]}>
                      <View style={s.topBooksHeader}>
                        <Ionicons name="trending-up" size={16} color={C.blue} />
                        <Text style={s.topBooksTitle}>📚 Most Borrowed Books</Text>
                      </View>

                      <ScrollView
                        horizontal
                        showsHorizontalScrollIndicator={false}
                        style={s.topBooksScroll}
                      >
                        {topBooks.map((book, index) => (
                          <TouchableOpacity
                            key={book.id}
                            style={s.topBookItem}
                            onPress={() => navigation.navigate('BookDetail', { bookId: book.id })}
                          >
                            <View style={s.topBookRank}>
                              <Text style={s.topBookRankTxt}>#{index + 1}</Text>
                            </View>

                            <Image
                              source={{
                                uri: book.cover_image
                                  ? `${BASE_URL}/storage/${book.cover_image}`
                                  : `https://placehold.co/80x100/eaf1ff/0f2f66?text=${encodeURIComponent(book.title[0])}`,
                              }}
                              style={s.topBookCover}
                              resizeMode="cover"
                            />

                            <Text style={s.topBookTitle} numberOfLines={2}>
                              {book.title}
                            </Text>

                            <Text style={s.topBookBorrowCount}>
                              {book.borrow_count} borrows
                            </Text>
                          </TouchableOpacity>
                        ))}
                      </ScrollView>
                    </View>
                  )}
                </View>
              )}
            </View>
          </>
        }
        ListEmptyComponent={
          !loading ? (
            <View style={s.empty}>
              <Ionicons name="book-outline" size={52} color={C.line} />
              <Text style={s.emptyTitle}>No books found</Text>
              <Text style={s.emptyTxt}>{search ? 'Try a different search term' : 'Try another category'}</Text>
            </View>
          ) : null
        }
        ListFooterComponent={
          loading ? (
            <ActivityIndicator size="large" color={C.blue} style={{ paddingVertical: 40 }} />
          ) : (
            <>
              {/* ✅ SEE MORE BUTTON */}
              {visibleCount < books.length && (
                <TouchableOpacity
                  style={s.seeMoreBtn}
                  onPress={() => setVisibleCount(prev => prev + 20)}
                  activeOpacity={0.8}
                >
                  <Text style={s.seeMoreTxt}>See More</Text>
                  <Ionicons name="chevron-down" size={16} color={C.blue} />
                </TouchableOpacity>
              )}

              {/* ✅ SEE LESS BUTTON */}
              {visibleCount > 20 && (
                <TouchableOpacity
                  style={s.seeLessBtn}
                  onPress={() => {
                    setVisibleCount(20);
                    flatListRef.current?.scrollToOffset({ offset: 0, animated: true });
                  }}
                  activeOpacity={0.8}
                >
                  <Text style={s.seeLessTxt}>See Less</Text>
                  <Ionicons name="chevron-up" size={16} color={C.muted} />
                </TouchableOpacity>
              )}
            </>
          )
        }
      />

      {/* ── Notifications Modal ── */}
      <Modal visible={showNotifications} animationType="slide" transparent={false} onRequestClose={() => setShowNotifications(false)}>
        <SafeAreaView style={s.modalWrap} edges={['top','bottom']}>
          <View style={s.modalHead}>
            <Text style={s.modalHeadTitle}>
              <Text style={{ color: C.navy }}>Notifi</Text>
              <Text style={{ color: C.blue, fontStyle: 'italic' }}>cations</Text>
            </Text>
            <TouchableOpacity onPress={() => setShowNotifications(false)} style={s.closeBtn}>
              <Ionicons name="close" size={22} color={C.navy} />
            </TouchableOpacity>
          </View>

          <View style={s.greetBanner}>
            <View style={s.greetAvatarWrap}>
              <Ionicons name="person-circle-outline" size={30} color={C.blue} />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={s.greetName}>Hello, {userName}!</Text>
              <Text style={s.greetSub}>Your latest updates</Text>
            </View>
            {unreadCount > 0 && (
              <TouchableOpacity style={s.markAllBtn} onPress={markAllAsRead}>
                <Ionicons name="checkmark-done-outline" size={13} color={C.blue} />
                <Text style={s.markAllTxt}>Mark all read</Text>
              </TouchableOpacity>
            )}
          </View>

          {loadingNotifications ? (
            <ActivityIndicator size="large" color={C.blue} style={{ marginTop: 40 }} />
          ) : notifications.length === 0 ? (
            <View style={s.emptyNotif}>
              <Ionicons name="notifications-off-outline" size={48} color={C.line} />
              <Text style={s.emptyNotifTxt}>No notifications yet</Text>
            </View>
          ) : (
            <FlatList
              data={notifications}
              keyExtractor={item => item.id.toString()}
              contentContainerStyle={{ paddingHorizontal: 16, paddingBottom: 30 }}
              renderItem={({ item }) => (
                <View style={[s.notifItem, !item.is_read && s.notifUnread]}>
                  <View style={[s.notifDot, item.is_read && { backgroundColor: 'transparent' }]} />
                  <View style={s.notifIconWrap}>
                    <Ionicons name={item.is_read ? 'mail-open-outline' : 'mail-outline'} size={18} color={item.is_read ? C.muted : C.blue} />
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
                        setShowNotifications(false);
                        setTimeout(() => setShowDetailModal(true), 350);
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

      {/* ── Notification Detail Modal ── */}
      <Modal visible={showDetailModal} animationType="slide" transparent={false} onRequestClose={() => setShowDetailModal(false)}>
        <SafeAreaView style={s.modalWrap} edges={['top','bottom']}>
          <View style={s.modalHead}>
            <Text style={s.modalHeadTitle}>Notification Details</Text>
            <TouchableOpacity onPress={() => setShowDetailModal(false)} style={s.closeBtn}>
              <Ionicons name="close" size={22} color={C.navy} />
            </TouchableOpacity>
          </View>
          {selectedNotification && (() => {
            const payload = selectedNotification.data || {};
            const isApproved = selectedNotification.type === 'borrow_approved';
            return (
              <ScrollView contentContainerStyle={{ padding: 20 }}>
                <View style={s.detailIcon}>
                  <Ionicons name="notifications" size={24} color={C.blue} />
                </View>
                <Text style={s.detailTitle}>{selectedNotification.title}</Text>
                <Text style={s.detailMsg}>{selectedNotification.message}</Text>
                <View style={s.divider} />

                <View style={s.detailRow}>
                  <Text style={s.detailLbl}>📅 Date</Text>
                  <Text style={s.detailVal}>{new Date(selectedNotification.created_at).toLocaleString()}</Text>
                </View>
                {payload.book_title && (
                  <View style={s.detailRow}>
                    <Text style={s.detailLbl}>📖 Book</Text>
                    <Text style={s.detailVal}>{payload.book_title}</Text>
                  </View>
                )}
                {payload.due_date && (
                  <View style={s.detailRow}>
                    <Text style={s.detailLbl}>⏰ Due Date</Text>
                    <Text style={s.detailVal}>{new Date(payload.due_date).toLocaleString()}</Text>
                  </View>
                )}
                {payload.loan_type && (
                  <View style={s.detailRow}>
                    <Text style={s.detailLbl}>🏷️ Loan Type</Text>
                    <Text style={s.detailVal}>{payload.loan_type === 'borrowed_out' ? 'Take Home' : 'In-Library'}</Text>
                  </View>
                )}
                {payload.status && (
                  <View style={s.detailRow}>
                    <Text style={s.detailLbl}>📌 Status</Text>
                    <Text style={s.detailVal}>{payload.status}</Text>
                  </View>
                )}

                {isApproved && payload.borrowing_id && payload.book_id && (
                  <TouchableOpacity
                    style={[s.actionBtn, { backgroundColor: C.amber, marginTop: 12 }]}
                    onPress={() => {
                      setShowDetailModal(false);
                      navigation.navigate('LocateBook', {
                        borrowingId: payload.borrowing_id,
                        bookId: payload.book_id,
                        location: payload.location || 'Main Floor',
                        type: 'borrowed_out',
                      });
                    }}
                  >
                    <Ionicons name="map-outline" size={17} color="#fff" />
                    <Text style={s.actionBtnTxt}>Locate Book on Floor</Text>
                  </TouchableOpacity>
                )}
                {payload.loan_id && (
                  <TouchableOpacity
                    style={[s.actionBtn, { backgroundColor: C.blue, marginTop: 10 }]}
                    onPress={() => {
                      setShowDetailModal(false);
                      (navigation as any).navigate('LoanDetail', { loanId: payload.loan_id });
                    }}
                  >
                    <Ionicons name="document-text-outline" size={17} color="#fff" />
                    <Text style={s.actionBtnTxt}>View Loan Details</Text>
                  </TouchableOpacity>
                )}

                {payload.rejection_field && (
                  <TouchableOpacity
                    style={[s.actionBtn, { backgroundColor: C.amber, marginTop: 12 }]}
                    onPress={() => {
                      setShowDetailModal(false);
                      goToResubmit();
                    }}
                  >
                    <Ionicons name="refresh-circle" size={17} color="#fff" />
                    <Text style={s.actionBtnTxt}>Resubmit Verification</Text>
                  </TouchableOpacity>
                )}
              </ScrollView>
            );
          })()}
        </SafeAreaView>
      </Modal>

      <BorrowOutModal
        visible={showBorrowModal}
        bookId={selectedBookId!}
        onClose={() => { setShowBorrowModal(false); setSelectedBookId(null); }}
        onSuccess={() => {
          setShowBorrowModal(false);
          setSelectedBookId(null);
          fetchBooks(search);
          Alert.alert('Success', 'Your request has been submitted. Awaiting admin approval.');
        }}
      />
    </LinearGradient>
  );
}

// ── Styles ────────────────────────────────────────────────────────
const s = StyleSheet.create({
  safe: { flex: 1, backgroundColor: C.bg },

  // Background decoration (same as LoginScreen)
  shapeTop: {
    position: 'absolute', width: 380, height: 380, borderRadius: 190,
    backgroundColor: '#dbe8fd', opacity: 0.75, top: -150, right: -130,
  },
  shapeBottom: {
    position: 'absolute', width: 320, height: 320, borderRadius: 160,
    backgroundColor: '#e3edff', opacity: 0.9, bottom: -140, left: -110,
  },

  // Header is a normal view inside FlatList — no absolute positioning
  header: {
    paddingHorizontal: 18,
    paddingBottom: 8,
  },
  headerTop: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', marginBottom: 18 },
  brandRow:  { flexDirection: 'row', alignItems: 'center', gap: 12 },
  logoCard: {
    width: 48, height: 48, borderRadius: 14,
    backgroundColor: C.white, alignItems: 'center', justifyContent: 'center',
    borderWidth: 1, borderColor: C.line,
    shadowColor: C.blue, shadowOpacity: 0.12, shadowRadius: 10,
    shadowOffset: { width: 0, height: 4 }, elevation: 4,
  },
  logo: { width: 34, height: 34 },
  libName: { fontFamily: FONT_SERIF, fontSize: 15, fontWeight: '700', color: C.navy, lineHeight: 19 },
  libSub:  { fontSize: 11, color: C.muted, fontWeight: '500', marginTop: 1 },
  bellBtn: {
    width: 40, height: 40, borderRadius: 20,
    backgroundColor: C.white, borderWidth: 1, borderColor: C.line,
    alignItems: 'center', justifyContent: 'center',
    position: 'relative',
  },
  bellBadge: {
    position: 'absolute', top: 3, right: 3,
    minWidth: 16, height: 16, borderRadius: 8,
    backgroundColor: C.red,
    alignItems: 'center', justifyContent: 'center',
    paddingHorizontal: 3,
    borderWidth: 1.5, borderColor: C.white,
  },
  bellBadgeTxt: { fontSize: 8, color: '#fff', fontWeight: '800' },
  welcomeTxt:     { fontSize: 14, color: C.muted, fontWeight: '500', marginBottom: 4 },
  headerHeadline: { fontFamily: FONT_SERIF, fontSize: 28, lineHeight: 34, fontWeight: '700', color: C.navy, marginBottom: 3 },
  headerSub:      { fontSize: 13, color: C.muted },

  contentSection: {
    paddingHorizontal: 16,
    paddingTop: 16,
  },

  list: { paddingBottom: 100 },

  searchBar: {
    flexDirection: 'row', alignItems: 'center',
    backgroundColor: C.white,
    borderRadius: 14, paddingHorizontal: 14, height: 54,
    borderWidth: 1.5, borderColor: C.line,
    marginBottom: 14,
    gap: 8,
  },
  searchInput: { flex: 1, fontSize: 14, color: C.ink, paddingVertical: 0 },
  filterBtn: {
    width: 34, height: 34, borderRadius: 10,
    backgroundColor: C.pale, alignItems: 'center', justifyContent: 'center',
  },

  chipsRow: { paddingRight: 8, gap: 8 },
  chip: {
    paddingHorizontal: 16, paddingVertical: 8,
    borderRadius: 99, backgroundColor: C.white,
    borderWidth: 1.5, borderColor: C.line,
  },
  chipActive:    { backgroundColor: C.blue, borderColor: C.blue },
  chipTxt:       { fontSize: 12, fontWeight: '700', color: C.muted },
  chipTxtActive: { color: '#fff' },

  card: {
    flexDirection: 'row',
    backgroundColor: C.white,
    borderRadius: 20,
    padding: 14,
    marginBottom: 14,
    marginHorizontal: 16,
    borderWidth: 1, borderColor: C.line,
    shadowColor: C.blue, shadowOpacity: 0.08,
    shadowRadius: 12, shadowOffset: { width: 0, height: 4 }, elevation: 3,
  },
  cover: { width: 96, height: 138, borderRadius: 12, backgroundColor: C.pale },
  info: { flex: 1, marginLeft: 12 },

  catTag: {
    fontSize: 10, fontWeight: '700', color: C.blue,
    textTransform: 'uppercase', letterSpacing: 0.5,
    marginBottom: 4,
  },
  titleRow: { flexDirection: 'row', alignItems: 'flex-start', gap: 6, marginBottom: 3 },
  title: { flex: 1, fontFamily: FONT_SERIF, fontSize: 16, fontWeight: '700', color: C.navy, lineHeight: 21 },
  bookmarkBtn: { padding: 2, marginTop: 2 },
  author: { fontSize: 12, color: C.muted, marginBottom: 8, fontWeight: '500' },

  metaRow: { flexDirection: 'row', gap: 6, flexWrap: 'wrap', marginBottom: 8 },
  metaPill: {
    flexDirection: 'row', alignItems: 'center', gap: 4,
    backgroundColor: C.pale, borderRadius: 99,
    paddingHorizontal: 8, paddingVertical: 4,
    borderWidth: 1, borderColor: C.line,
  },
  metaTxt: { fontSize: 10, color: C.muted, fontWeight: '600' },

  desc: { fontSize: 11, color: C.muted, lineHeight: 16, marginBottom: 8 },

  availRow: { flexDirection: 'row', alignItems: 'center', gap: 5, marginBottom: 10, flexWrap: 'wrap' },
  availTxt: { fontSize: 11, fontWeight: '700' },
  pendingPill: {
    flexDirection: 'row', alignItems: 'center', gap: 3,
    backgroundColor: '#fffbeb', borderRadius: 99,
    paddingHorizontal: 7, paddingVertical: 2,
    borderWidth: 1, borderColor: '#fde68a',
    marginLeft: 4,
  },
  pendingPillTxt: { fontSize: 9.5, color: '#92400e', fontWeight: '700' },
  rejectedPill: { backgroundColor: '#fef2f2', borderColor: '#fecaca' },
  rejectedPillTxt: { color: '#991b1b' },

  pendingBanner: {
    flexDirection: 'row', alignItems: 'flex-start', gap: 8,
    backgroundColor: '#fffbeb', borderRadius: 14,
    borderWidth: 1, borderColor: '#fde68a',
    padding: 12, marginBottom: 12,
  },
  pendingBannerTxt: { flex: 1, fontSize: 12, color: '#92400e', lineHeight: 17, fontWeight: '500' },
  rejectedBanner: { backgroundColor: '#fef2f2', borderColor: '#fecaca' },
  rejectedBannerTxt: { color: '#991b1b' },
  resubmitBannerBtn: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 5,
    backgroundColor: C.red, borderRadius: 10,
    paddingHorizontal: 12, paddingVertical: 8,
    marginTop: 9, alignSelf: 'flex-start',
  },
  resubmitBannerBtnTxt: { color: '#fff', fontSize: 12, fontWeight: '700' },

  btnRow: { flexDirection: 'row', gap: 8 },
  btnIn: {
    flex: 1, height: 40, borderRadius: 12,
    backgroundColor: C.blue,
    flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 5,
  },
  btnOut: {
    flex: 1, height: 40, borderRadius: 12,
    backgroundColor: C.navy,
    flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 5,
  },
  btnDis:  { opacity: 0.38 },
  btnTxt:  { color: '#fff', fontSize: 11, fontWeight: '700' },

  seeMoreBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    backgroundColor: C.white,
    marginHorizontal: 16,
    marginTop: 4,
    marginBottom: 16,
    height: 50,
    borderRadius: 14,
    borderWidth: 1.5,
    borderColor: C.line,
  },
  seeMoreTxt: {
    fontSize: 14,
    fontWeight: '700',
    color: C.blue,
  },
  seeLessBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    marginHorizontal: 16,
    marginBottom: 16,
    paddingVertical: 14,
  },
  seeLessTxt: {
    fontSize: 13,
    fontWeight: '600',
    color: C.muted,
  },

  empty:      { alignItems: 'center', paddingVertical: 60, paddingHorizontal: 16 },
  emptyTitle: { fontFamily: FONT_SERIF, fontSize: 18, fontWeight: '700', color: C.navy, marginTop: 14 },
  emptyTxt:   { fontSize: 13, color: C.muted, marginTop: 5 },

  // Modals
  modalWrap: { flex: 1, backgroundColor: C.bg },
  modalHead: {
    flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center',
    paddingHorizontal: 18, paddingVertical: 14,
    borderBottomWidth: 1, borderBottomColor: C.line,
    backgroundColor: C.white,
  },
  modalHeadTitle: { fontFamily: FONT_SERIF, fontSize: 20, fontWeight: '700', color: C.navy },
  closeBtn: {
    width: 34, height: 34, borderRadius: 17,
    backgroundColor: C.soft, borderWidth: 1, borderColor: C.line,
    alignItems: 'center', justifyContent: 'center',
  },

  greetBanner: {
    flexDirection: 'row', alignItems: 'center', gap: 10,
    backgroundColor: C.pale, margin: 14, borderRadius: 18,
    padding: 12, borderWidth: 1, borderColor: C.line,
  },
  greetAvatarWrap: {
    width: 44, height: 44, borderRadius: 22,
    backgroundColor: C.white, borderWidth: 1, borderColor: C.line,
    alignItems: 'center', justifyContent: 'center',
  },
  greetName:   { fontFamily: FONT_SERIF, fontSize: 16, fontWeight: '700', color: C.navy },
  greetSub:    { fontSize: 11, color: C.muted, marginTop: 1 },
  markAllBtn: {
    marginLeft: 'auto', flexDirection: 'row', alignItems: 'center', gap: 4,
    backgroundColor: C.white, borderRadius: 99, borderWidth: 1, borderColor: C.line,
    paddingHorizontal: 10, paddingVertical: 6,
  },
  markAllTxt: { fontSize: 11, fontWeight: '700', color: C.blue },

  emptyNotif:    { alignItems: 'center', marginTop: 80 },
  emptyNotifTxt: { fontSize: 14, color: C.muted, marginTop: 10 },

  notifItem: {
    flexDirection: 'row', alignItems: 'flex-start',
    paddingVertical: 12, paddingHorizontal: 2,
    borderBottomWidth: 1, borderBottomColor: C.pale,
  },
  notifUnread: { backgroundColor: C.soft, borderRadius: 12 },
  notifDot: { width: 7, height: 7, borderRadius: 4, backgroundColor: C.blue, marginTop: 7, marginRight: 6, flexShrink: 0 },
  notifIconWrap: {
    width: 36, height: 36, borderRadius: 11,
    backgroundColor: C.pale, alignItems: 'center', justifyContent: 'center',
    marginRight: 10, flexShrink: 0,
  },
  notifTitle: { fontSize: 13, fontWeight: '700', color: C.ink },
  notifMsg:   { fontSize: 12, color: C.muted, marginTop: 2, lineHeight: 16 },
  notifDate:  { fontSize: 10, color: '#94a3b8', marginTop: 4 },
  viewDetailsBtn: {
    marginTop: 7, alignSelf: 'flex-start',
    backgroundColor: C.pale, borderRadius: 99, borderWidth: 1, borderColor: C.line,
    paddingHorizontal: 12, paddingVertical: 5,
  },
  viewDetailsTxt: { fontSize: 11, fontWeight: '700', color: C.blue },

  detailIcon: {
    width: 52, height: 52, borderRadius: 16,
    backgroundColor: C.pale, alignItems: 'center', justifyContent: 'center',
    marginBottom: 14,
  },
  detailTitle: { fontFamily: FONT_SERIF, fontSize: 22, fontWeight: '700', color: C.navy, marginBottom: 6 },
  detailMsg:   { fontSize: 13, color: C.muted, lineHeight: 20, marginBottom: 16 },
  divider:     { height: 1, backgroundColor: C.line, marginBottom: 14 },
  detailRow: {
    backgroundColor: C.soft, borderRadius: 12,
    padding: 12, marginBottom: 8,
    borderWidth: 1, borderColor: C.line,
  },
  detailLbl: { fontSize: 10, fontWeight: '700', color: C.muted, marginBottom: 3, textTransform: 'uppercase', letterSpacing: 0.4 },
  detailVal: { fontSize: 13, color: C.ink, fontWeight: '600' },
  actionBtn: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8,
    height: 52, borderRadius: 14,
  },
  actionBtnTxt: { color: '#fff', fontSize: 14, fontWeight: '700' },

  // Stats
  statsContainer: { marginTop: 8, marginBottom: 12 },
  topBorrowerCard: {
    backgroundColor: '#fff',
    borderRadius: 18,
    padding: 14,
    marginBottom: 12,
    borderWidth: 1,
    borderColor: C.line,
  },
  topBorrowerHeader: { flexDirection: 'row', alignItems: 'center', gap: 6, marginBottom: 6 },
  topBorrowerTitle: { fontSize: 12, fontWeight: '700', color: C.muted },
  topBorrowerName: { fontSize: 16, fontWeight: '800', color: C.ink },
  topBorrowerCount: { fontSize: 12, color: C.muted, marginTop: 2 },
  topBooksContainer: {
    backgroundColor: '#fff',
    borderRadius: 18,
    padding: 14,
    borderWidth: 1,
    borderColor: C.line,
    shadowColor: C.blue,
    shadowOpacity: 0.08,
    shadowRadius: 10,
    shadowOffset: { width: 0, height: 4 },
    elevation: 2,
  },
  topBooksHeader: { flexDirection: 'row', alignItems: 'center', gap: 6, marginBottom: 10 },
  topBooksTitle: { fontFamily: FONT_SERIF, fontSize: 14, fontWeight: '700', color: C.navy },
  topBooksScroll: { flexDirection: 'row' },
  topBookItem: { width: 80, marginRight: 12, alignItems: 'center' },
  topBookRank: {
    backgroundColor: C.pale,
    borderRadius: 99,
    paddingHorizontal: 8,
    paddingVertical: 2,
    marginBottom: 4,
  },
  topBookRankTxt: { fontSize: 9, fontWeight: '700', color: C.blue },
  topBookCover: { width: 60, height: 80, borderRadius: 8, backgroundColor: C.pale, marginBottom: 4 },
  topBookTitle: { fontSize: 10, fontWeight: '600', color: C.ink, textAlign: 'center', marginBottom: 2 },
  topBookBorrowCount: { fontSize: 9, color: C.muted, textAlign: 'center' },

  topBorrowerRow: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingVertical: 10,
    borderBottomWidth: 1,
    borderBottomColor: C.line,
  },

  topBorrowerRank: {
    width: 35,
    fontSize: 15,
    fontWeight: 'bold',
    color: C.amber,
  },

  topBorrowerItem: {
    width: 65,
    marginRight: 8,
    alignItems: 'center',
  },

  borrowerAvatar: {
    width: 40,
    height: 45,
    borderRadius: 10,
    backgroundColor: C.pale,
    marginBottom: 4,
    alignItems: 'center',
    justifyContent: 'center',
  },
});