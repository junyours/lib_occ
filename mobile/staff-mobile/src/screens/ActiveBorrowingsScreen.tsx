import React, { useEffect, useState } from 'react';
import {
  View,
  Text,
  StyleSheet,
  FlatList,
  ActivityIndicator,
  TouchableOpacity,
  Platform,
  StatusBar,
  TextInput,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { RootStackParamList } from '../navigation/AppNavigator';
import api from '../api/client';
import { Ionicons } from '@expo/vector-icons';

type ActiveBook = {
  id: number;
  title: string;
  barcode: string;
  status: 'borrowed' | 'overdue';
  borrower_name: string;
};

type Props = {
  navigation: NativeStackNavigationProp<RootStackParamList, 'ActiveBorrowings'>;
};

// ─── Design tokens (matches StaffDashboard) ───────────────────────────────────
const T = {
  deepGreen:   '#0f4c2a',
  midGreen:    '#1a7a42',
  brightGreen: '#22c55e',
  teal:        '#0ea5e9',
  tealGlow:    'rgba(14,165,233,0.12)',
  bg:          '#f0f4f8',
  card:        '#ffffff',
  cardBorder:  '#e8edf5',
  textPrimary: '#0d1b2a',
  textSub:     '#64748b',
  textMuted:   '#94a3b8',
  green:       '#10b981',
  greenBg:     '#ecfdf5',
  red:         '#ef4444',
  redBg:       '#fff1f2',
};

export default function ActiveBorrowingsScreen({ navigation }: Props) {
  const [books, setBooks]     = useState<ActiveBook[]>([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch]   = useState('');
  const [filter, setFilter]   = useState<'all' | 'borrowed' | 'overdue'>('all');

  useEffect(() => {
    fetchBooks();
    const unsub = navigation.addListener('focus', fetchBooks);
    return unsub;
  }, [navigation]);

  const fetchBooks = async () => {
    setLoading(true);
    try {
      const res = await api.get('/staff/active-borrowings');
      setBooks(res.data ?? []);
    } catch (err) {
      console.error(err);
    } finally {
      setLoading(false);
    }
  };

  const filtered = books.filter(b => {
    const matchFilter = filter === 'all' || b.status === filter;
    const q = search.toLowerCase();
    const matchSearch = !q ||
      b.title.toLowerCase().includes(q) ||
      b.borrower_name.toLowerCase().includes(q) ||
      b.barcode.toLowerCase().includes(q);
    return matchFilter && matchSearch;
  });

  const overdueCount  = books.filter(b => b.status === 'overdue').length;
  const borrowedCount = books.filter(b => b.status === 'borrowed').length;

  const renderItem = ({ item, index }: { item: ActiveBook; index: number }) => {
    const isOverdue = item.status === 'overdue';
    return (
      <View style={[s.card, index === 0 && { marginTop: 2 }]}>
        {/* left stripe */}
        <View style={[s.stripe, { backgroundColor: isOverdue ? T.red : T.green }]} />

        <View style={s.cardBody}>
          {/* title row */}
          <View style={s.cardTitleRow}>
            <Text style={s.cardTitle} numberOfLines={2}>{item.title}</Text>
            <View style={[s.pill, isOverdue ? s.pillRed : s.pillGreen]}>
              <View style={[s.pillDot, { backgroundColor: isOverdue ? T.red : T.green }]} />
              <Text style={[s.pillTxt, { color: isOverdue ? T.red : T.green }]}>
                {isOverdue ? 'Overdue' : 'Borrowed'}
              </Text>
            </View>
          </View>

          {/* meta row */}
          <View style={s.metaRow}>
            <View style={s.metaChip}>
              <Ionicons name="person-outline" size={12} color={T.textMuted} />
              <Text style={s.metaTxt} numberOfLines={1}>{item.borrower_name}</Text>
            </View>
            <View style={s.metaChip}>
              <Ionicons name="barcode-outline" size={12} color={T.textMuted} />
              <Text style={s.metaTxt}>{item.barcode}</Text>
            </View>
          </View>
        </View>
      </View>
    );
  };

  return (
    <View style={s.root}>
      <StatusBar barStyle="light-content" backgroundColor={T.deepGreen} />

      {/* ── Header ── */}
      <SafeAreaView style={s.headerSafe} edges={['top']}>
        <View style={s.headerInner}>
          <TouchableOpacity style={s.backBtn} onPress={() => navigation.goBack()} activeOpacity={0.75}>
            <Ionicons name="arrow-back" size={20} color="#fff" />
          </TouchableOpacity>
          <View style={{ flex: 1 }}>
            <Text style={s.headerTitle}>Active Borrowings</Text>
            <Text style={s.headerSub}>
              {loading ? 'Loading…' : `${books.length} total record${books.length !== 1 ? 's' : ''}`}
            </Text>
          </View>
          <TouchableOpacity style={s.refreshBtn} onPress={fetchBooks} activeOpacity={0.75}>
            <Ionicons name="refresh-outline" size={18} color={T.teal} />
          </TouchableOpacity>
        </View>
      </SafeAreaView>

      {/* ── Body ── */}
      <View style={s.body}>

        {/* summary chips */}
        {!loading && (
          <View style={s.summaryRow}>
            <View style={s.summaryChip}>
              <View style={[s.summaryDot, { backgroundColor: T.green }]} />
              <Text style={s.summaryTxt}>{borrowedCount} Borrowed</Text>
            </View>
            <View style={s.summaryChip}>
              <View style={[s.summaryDot, { backgroundColor: T.red }]} />
              <Text style={s.summaryTxt}>{overdueCount} Overdue</Text>
            </View>
          </View>
        )}

        {/* search bar */}
        <View style={s.searchBar}>
          <Ionicons name="search-outline" size={17} color={T.textMuted} />
          <TextInput
            style={s.searchInput}
            placeholder="Search by title, borrower, barcode…"
            placeholderTextColor={T.textMuted}
            value={search}
            onChangeText={setSearch}
          />
          {search !== '' && (
            <TouchableOpacity onPress={() => setSearch('')}>
              <Ionicons name="close-circle" size={17} color={T.textMuted} />
            </TouchableOpacity>
          )}
        </View>

        {/* filter tabs */}
        <View style={s.tabs}>
          {(['all', 'borrowed', 'overdue'] as const).map(tab => (
            <TouchableOpacity
              key={tab}
              style={[s.tab, filter === tab && s.tabActive]}
              onPress={() => setFilter(tab)}
              activeOpacity={0.75}
            >
              <Text style={[s.tabTxt, filter === tab && s.tabTxtActive]}>
                {tab === 'all' ? 'All' : tab === 'borrowed' ? 'Borrowed' : 'Overdue'}
              </Text>
            </TouchableOpacity>
          ))}
        </View>

        {/* list */}
        {loading ? (
          <View style={s.center}>
            <ActivityIndicator size="large" color={T.teal} />
            <Text style={s.loadingTxt}>Fetching records…</Text>
          </View>
        ) : filtered.length === 0 ? (
          <View style={s.center}>
            <View style={[s.emptyIcon, { backgroundColor: T.tealGlow }]}>
              <Ionicons name="search-outline" size={30} color={T.teal} />
            </View>
            <Text style={s.emptyTitle}>No results found</Text>
            <Text style={s.emptySub}>
              {search ? `No match for "${search}"` : 'No records in this category'}
            </Text>
          </View>
        ) : (
          <FlatList
            data={filtered}
            keyExtractor={item => item.id.toString()}
            renderItem={renderItem}
            contentContainerStyle={s.list}
            showsVerticalScrollIndicator={false}
            ItemSeparatorComponent={() => <View style={{ height: 10 }} />}
          />
        )}
      </View>
    </View>
  );
}

const s = StyleSheet.create({
  root: { flex: 1, backgroundColor: T.deepGreen },

  // header
  headerSafe: { backgroundColor: T.deepGreen },
  headerInner: {
    flexDirection: 'row', alignItems: 'center', gap: 14,
    paddingHorizontal: 18,
    paddingTop: 12, paddingBottom: 18,
  },
  backBtn: {
    width: 38, height: 38, borderRadius: 19,
    backgroundColor: 'rgba(255,255,255,0.1)',
    alignItems: 'center', justifyContent: 'center',
  },
  headerTitle: { fontSize: 18, fontWeight: '800', color: '#fff' },
  headerSub:   { fontSize: 12, color: 'rgba(255,255,255,0.45)', marginTop: 1 },
  refreshBtn: {
    width: 38, height: 38, borderRadius: 19,
    backgroundColor: 'rgba(14,165,233,0.15)',
    alignItems: 'center', justifyContent: 'center',
  },

  // body
  body: {
    flex: 1,
    backgroundColor: T.bg,
    borderTopLeftRadius: 26,
    borderTopRightRadius: 26,
    paddingHorizontal: 18,
    paddingTop: 20,
  },

  // summary
  summaryRow: {
    flexDirection: 'row', gap: 10, marginBottom: 14,
  },
  summaryChip: {
    flexDirection: 'row', alignItems: 'center', gap: 6,
    backgroundColor: T.card, borderRadius: 10,
    paddingHorizontal: 14, paddingVertical: 8,
    borderWidth: 1, borderColor: T.cardBorder,
  },
  summaryDot: { width: 8, height: 8, borderRadius: 4 },
  summaryTxt: { fontSize: 13, fontWeight: '700', color: T.textSub },

  // search
  searchBar: {
    flexDirection: 'row', alignItems: 'center', gap: 10,
    backgroundColor: T.card,
    borderRadius: 14, paddingHorizontal: 14, height: 48,
    borderWidth: 1, borderColor: T.cardBorder,
    marginBottom: 14,
    shadowColor: '#0d1b2a', shadowOpacity: 0.05,
    shadowRadius: 8, shadowOffset: { width: 0, height: 2 }, elevation: 2,
  },
  searchInput: { flex: 1, fontSize: 14, color: T.textPrimary },

  // tabs
  tabs: {
    flexDirection: 'row', gap: 8, marginBottom: 16,
  },
  tab: {
    flex: 1, paddingVertical: 9, borderRadius: 10,
    backgroundColor: T.card,
    alignItems: 'center',
    borderWidth: 1, borderColor: T.cardBorder,
  },
  tabActive: { backgroundColor: T.deepGreen, borderColor: T.deepGreen},
  tabTxt:       { fontSize: 13, fontWeight: '700', color: T.textSub },
  tabTxtActive: { color: '#fff' },

  // list
  list: { paddingBottom: 40 },

  // card
  card: {
    flexDirection: 'row',
    backgroundColor: T.card,
    borderRadius: 16,
    overflow: 'hidden',
    borderWidth: 1, borderColor: T.cardBorder,
    shadowColor: '#0d1b2a', shadowOpacity: 0.05,
    shadowRadius: 8, shadowOffset: { width: 0, height: 2 }, elevation: 2,
  },
  stripe: { width: 4, flexShrink: 0 },
  cardBody: { flex: 1, padding: 14 },
  cardTitleRow: {
    flexDirection: 'row', justifyContent: 'space-between',
    alignItems: 'flex-start', gap: 8, marginBottom: 10,
  },
  cardTitle: { fontSize: 14, fontWeight: '700', color: T.textPrimary, flex: 1, lineHeight: 20 },

  pill: {
    flexDirection: 'row', alignItems: 'center', gap: 4,
    borderRadius: 8, paddingHorizontal: 8, paddingVertical: 4, flexShrink: 0,
  },
  pillGreen: { backgroundColor: T.greenBg },
  pillRed:   { backgroundColor: T.redBg },
  pillDot:   { width: 5, height: 5, borderRadius: 2.5 },
  pillTxt:   { fontSize: 10, fontWeight: '800' },

  metaRow: { flexDirection: 'row', gap: 14, flexWrap: 'wrap' },
  metaChip: { flexDirection: 'row', alignItems: 'center', gap: 4 },
  metaTxt:  { fontSize: 12, color: T.textMuted, maxWidth: 140 },

  // states
  center: { flex: 1, alignItems: 'center', justifyContent: 'center', paddingBottom: 60 },
  loadingTxt: { fontSize: 13, color: T.textMuted, marginTop: 10 },
  emptyIcon: {
    width: 64, height: 64, borderRadius: 18,
    alignItems: 'center', justifyContent: 'center', marginBottom: 14,
  },
  emptyTitle: { fontSize: 16, fontWeight: '700', color: T.textPrimary },
  emptySub:   { fontSize: 13, color: T.textMuted, marginTop: 4, textAlign: 'center' },
});