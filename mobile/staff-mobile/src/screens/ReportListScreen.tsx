import React, { useEffect, useState, useMemo, useCallback } from 'react';
import {
  View, Text, StyleSheet, FlatList, ActivityIndicator,
  TouchableOpacity, Modal, ScrollView, TextInput, Platform,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { RouteProp } from '@react-navigation/native';
import { RootStackParamList } from '../navigation/AppNavigator';
import api from '../api/client';
import { Ionicons } from '@expo/vector-icons';

/* ─── Colors ─── */
const C = {
  deepGreen:  '#0f4c2a', midGreen:  '#1a7a42', brightGreen: '#22c55e',
  lightGreen: '#dcfce7', paleGreen: '#f0fdf4', charcoal:    '#1c2b22',
  muted:      '#5a7265', border:    '#c6e8d4', white:       '#ffffff',
  bg:         '#f4fbf6', red:       '#ef4444', redLight:    '#fee2e2',
  amber:      '#f59e0b', amberLight:'#fef3c7', blue:        '#3b82f6',
  blueLight:  '#eff6ff', purple:    '#8b5cf6', purpleLight: '#ede9fe',
} as const;

/* ─── Types ─── */
type ReportListScreenProps = {
  navigation: NativeStackNavigationProp<RootStackParamList, 'ReportList'>;
  route: RouteProp<RootStackParamList, 'ReportList'>;
};

type SortKey = 'az' | 'za' | 'newest' | 'oldest' | 'most_borrowed';
type StatusKey = 'all' | 'overdue' | 'borrowed' | 'returned' | 'lost' | 'damaged';

interface Filters {
  search:    string;
  dateFrom:  string;
  dateTo:    string;
  status:    StatusKey;
  category:  string;
  sort:      SortKey;
}

const DEFAULT_FILTERS: Filters = {
  search: '', dateFrom: '', dateTo: '', status: 'all', category: '', sort: 'newest',
};

/* ─── Report endpoints ─── */
const reportEndpoints: Record<string, string> = {
  unreturned:  '/staff/reports/unreturned',
  inventory:   '/staff/reports/inventory',
  mostBorrowed:'/staff/reports/most-borrowed',
  borrowedList:'/staff/reports/borrowed-list',
  overdueList: '/staff/reports/overdue-list',
  lostDamage:  '/staff/reports/lost-damage',
};

/* ─── Filter options per report type ─── */
type FilterKey = 'search' | 'dateRange' | 'status' | 'category' | 'sort';
const reportFilters: Record<string, FilterKey[]> = {
  unreturned:  ['search', 'dateRange', 'status', 'category', 'sort'],
  inventory:   ['search', 'category', 'sort'],
  mostBorrowed:['search', 'category', 'sort'],
  borrowedList:['search', 'dateRange', 'category', 'sort'],
  overdueList: ['search', 'dateRange', 'category', 'sort'],
  lostDamage:  ['search', 'dateRange', 'status', 'category', 'sort'],
};

const STATUS_OPTIONS: { value: StatusKey; label: string; color: string; bg: string }[] = [
  { value: 'all',     label: 'All',     color: C.muted,    bg: C.bg        },
  { value: 'borrowed',label: 'Borrowed',color: C.midGreen, bg: C.lightGreen},
  { value: 'overdue', label: 'Overdue', color: C.red,      bg: C.redLight  },
  { value: 'returned',label: 'Returned',color: C.blue,     bg: C.blueLight },
  { value: 'lost',    label: 'Lost',    color: C.amber,    bg: C.amberLight},
  { value: 'damaged', label: 'Damaged', color: C.purple,   bg: C.purpleLight},
];

const SORT_OPTIONS: { value: SortKey; label: string; icon: any }[] = [
  { value: 'newest',       label: 'Newest First',      icon: 'time-outline'          },
  { value: 'oldest',       label: 'Oldest First',      icon: 'time-outline'          },
  { value: 'az',           label: 'Title A → Z',       icon: 'arrow-up-outline'      },
  { value: 'za',           label: 'Title Z → A',       icon: 'arrow-down-outline'    },
  { value: 'most_borrowed',label: 'Most Borrowed',     icon: 'trending-up-outline'   },
];

const CATEGORIES = [
  'All', 'Science', 'Math', 'History', 'Fiction', 'Programming',
  'Philosophy', 'Psychology', 'Data Science', 'AI/ML', 'Statistics',
];

/* ─── Helpers ─── */
function fmt(dateStr: string) {
  if (!dateStr) return '—';
  return new Date(dateStr).toLocaleDateString('en-PH', { year: 'numeric', month: 'short', day: 'numeric' });
}

function activeFilterCount(f: Filters): number {
  return [
    f.search, f.dateFrom, f.dateTo,
    f.status !== 'all' ? f.status : '',
    f.category && f.category !== 'All' ? f.category : '',
    f.sort !== 'newest' ? f.sort : '',
  ].filter(Boolean).length;
}

/* ─── Filter & Sort logic (client-side) ─── */

function getText(value: any): string {
  if (value == null) return '';
  if (typeof value === 'object') {
    return String(value.name ?? value.title ?? value.category_name ?? '');
  }
  return String(value);
}

function getDateValue(item: any, reportType: string): any {
  switch (reportType) {
    case 'unreturned':
    case 'overdueList':
      return item.due_date;

    case 'borrowedList':
      return item.borrowed_at ?? item.borrow_date ?? item.created_at;

    case 'lostDamage':
      return item.reported_at ?? item.created_at ?? item.updated_at;

    default:
      return item.created_at ?? item.added_at;
  }
}

function getBorrowCount(item: any): number {
  return Number(
    item.borrow_count ??
    item.total_borrowed ??
    item.times_borrowed ??
    item.borrowings_count ??
    0
  );
}

function getStatus(item: any): string {
  return String(item.status ?? item.report_type ?? '').toLowerCase().trim();
}

function isOverdue(item: any): boolean {
  const status = getStatus(item);
  return Boolean(item.overdue) || status === 'overdue';
}

function applyFilters(
  data: any[],
  filters: Filters,
  reportType: string
): any[] {
  let result = Array.isArray(data) ? [...data] : [];

  // SEARCH
  const query = filters.search.trim().toLowerCase();

  if (query) {
    result = result.filter(item => {
      const searchableValues = [
        item.title,
        item.book_title,
        item.author,
        item.borrower_name,
        item.name,
        item.category,
        item.isbn,
        item.call_number,
        item.barcode,
        item.copy_barcode,
        item.status,
        item.report_type,
        item.notes,
      ];

      return searchableValues.some(value =>
        getText(value).toLowerCase().includes(query)
      );
    });
  }

  // DATE RANGE — report-specific date field
  if (filters.dateFrom || filters.dateTo) {
    result = result.filter(item => {
      const rawDate = getDateValue(item, reportType);
      if (!rawDate) return false;

      const date = new Date(rawDate);
      if (Number.isNaN(date.getTime())) return false;

      const dateOnly = new Date(
        date.getFullYear(),
        date.getMonth(),
        date.getDate()
      ).getTime();

      if (filters.dateFrom) {
        const from = new Date(`${filters.dateFrom}T00:00:00`).getTime();
        if (Number.isNaN(from) || dateOnly < from) return false;
      }

      if (filters.dateTo) {
        const to = new Date(`${filters.dateTo}T00:00:00`).getTime();
        if (Number.isNaN(to) || dateOnly > to) return false;
      }

      return true;
    });
  }

  // STATUS
  if (filters.status !== 'all') {
    result = result.filter(item => {
      const status = getStatus(item);

      switch (filters.status) {
        case 'overdue':
          return isOverdue(item);

        case 'borrowed':
          return (
            !isOverdue(item) &&
            ['borrowed', 'borrowed_out', 'active'].includes(status)
          );

        case 'returned':
          return status === 'returned';

        case 'lost':
          return status === 'lost' || status === 'lost_book';

        case 'damaged':
          return status === 'damaged' || status === 'damage';

        default:
          return true;
      }
    });
  }

  // CATEGORY
  if (filters.category && filters.category !== 'All') {
    result = result.filter(item => {
      const category = getText(
        item.category ?? item.category_name
      ).trim().toLowerCase();

      return category === filters.category.trim().toLowerCase();
    });
  }

  // SORT
  result.sort((a, b) => {
    const titleA = getText(a.title ?? a.book_title);
    const titleB = getText(b.title ?? b.book_title);

    switch (filters.sort) {
      case 'az':
        return titleA.localeCompare(titleB);

      case 'za':
        return titleB.localeCompare(titleA);

      case 'most_borrowed':
        return getBorrowCount(b) - getBorrowCount(a);

      case 'oldest': {
        const dateA = new Date(getDateValue(a, reportType) ?? 0).getTime();
        const dateB = new Date(getDateValue(b, reportType) ?? 0).getTime();
        return dateA - dateB;
      }

      case 'newest':
      default: {
        const dateA = new Date(getDateValue(a, reportType) ?? 0).getTime();
        const dateB = new Date(getDateValue(b, reportType) ?? 0).getTime();
        return dateB - dateA;
      }
    }
  });

  return result;
}

/* ═══════════════════════════════════════════════════════════
   FILTER PANEL
═══════════════════════════════════════════════════════════ */
function FilterPanel({
  visible, onClose, filters, onChange, reportType,
}: {
  visible: boolean; onClose: () => void;
  filters: Filters; onChange: (f: Filters) => void; reportType: string;
}) {
  const [local, setLocal] = useState<Filters>(filters);

  // Always fall back to all filters if key not found
  const allowed: FilterKey[] = reportFilters[reportType] ?? ['search', 'dateRange', 'status', 'category', 'sort'];

  const has = (k: FilterKey) => allowed.includes(k);
  const set = <K extends keyof Filters>(k: K, v: Filters[K]) =>
    setLocal(p => ({ ...p, [k]: v }));

  const apply = () => { onChange(local); onClose(); };
  const reset = () => { setLocal(DEFAULT_FILTERS); onChange(DEFAULT_FILTERS); onClose(); };

  useEffect(() => { if (visible) setLocal(filters); }, [visible]);

  return (
    <Modal visible={visible} transparent animationType="slide" onRequestClose={onClose}>
      <View style={{ flex: 1 }}>
        {/* Dim backdrop */}
        <TouchableOpacity
          style={fp.overlay}
          activeOpacity={1}
          onPress={onClose}
        />
        {/* Sheet sits at the bottom */}
        <View style={fp.sheet}>
          <View style={fp.handle} />

          {/* Header */}
          <View style={fp.head}>
            <Text style={fp.headTitle}>Filter & Sort</Text>
            <TouchableOpacity onPress={reset} style={fp.resetBtn}>
              <Ionicons name="refresh-outline" size={13} color={C.red} />
              <Text style={fp.resetTxt}>Reset</Text>
            </TouchableOpacity>
            <TouchableOpacity onPress={onClose} style={fp.closeBtn}>
              <Ionicons name="close" size={18} color={C.muted} />
            </TouchableOpacity>
          </View>

          <ScrollView
            showsVerticalScrollIndicator={false}
            keyboardShouldPersistTaps="handled"
            contentContainerStyle={{ paddingBottom: 16 }}
          >

            {/* ── Search ── */}
            {has('search') && (
              <View style={fp.section}>
                <Text style={fp.sectionLbl}>🔍 Search</Text>
                <View style={fp.inputWrap}>
                  <Ionicons name="search-outline" size={15} color={C.muted} />
                  <TextInput
                    style={fp.input}
                    value={local.search}
                    onChangeText={v => set('search', v)}
                    placeholder="Title, author or borrower name…"
                    placeholderTextColor={C.muted}
                    returnKeyType="done"
                  />
                  {local.search.length > 0 && (
                    <TouchableOpacity onPress={() => set('search', '')}>
                      <Ionicons name="close-circle" size={16} color={C.muted} />
                    </TouchableOpacity>
                  )}
                </View>
              </View>
            )}

            {/* ── Date Range ── */}
            {has('dateRange') && (
              <View style={fp.section}>
                <Text style={fp.sectionLbl}>📅 Date Range</Text>
                <View style={fp.row2}>
                  <View style={{ flex: 1 }}>
                    <Text style={fp.dateLbl}>From</Text>
                    <View style={fp.inputWrap}>
                      <Ionicons name="calendar-outline" size={14} color={C.muted} />
                      <TextInput
                        style={fp.input}
                        value={local.dateFrom}
                        onChangeText={v => set('dateFrom', v)}
                        placeholder="YYYY-MM-DD"
                        placeholderTextColor={C.muted}
                        keyboardType="numbers-and-punctuation"
                      />
                    </View>
                  </View>
                  <View style={{ flex: 1 }}>
                    <Text style={fp.dateLbl}>To</Text>
                    <View style={fp.inputWrap}>
                      <Ionicons name="calendar-outline" size={14} color={C.muted} />
                      <TextInput
                        style={fp.input}
                        value={local.dateTo}
                        onChangeText={v => set('dateTo', v)}
                        placeholder="YYYY-MM-DD"
                        placeholderTextColor={C.muted}
                        keyboardType="numbers-and-punctuation"
                      />
                    </View>
                  </View>
                </View>
                {(local.dateFrom || local.dateTo) && (
                  <TouchableOpacity
                    onPress={() => setLocal(p => ({ ...p, dateFrom: '', dateTo: '' }))}
                    style={fp.clearDate}
                  >
                    <Ionicons name="close-circle-outline" size={13} color={C.red} />
                    <Text style={fp.clearDateTxt}>Clear dates</Text>
                  </TouchableOpacity>
                )}
              </View>
            )}

            {/* ── Status ── */}
            {has('status') && (
              <View style={fp.section}>
                <Text style={fp.sectionLbl}>🔖 Status</Text>
                <View style={fp.chipRow}>
                  {STATUS_OPTIONS.map(opt => {
                    const active = local.status === opt.value;
                    return (
                      <TouchableOpacity
                        key={opt.value}
                        style={[fp.chip, active && { backgroundColor: opt.bg, borderColor: opt.color }]}
                        onPress={() => set('status', opt.value)}
                        activeOpacity={0.75}
                      >
                        {active && <Ionicons name="checkmark-circle" size={12} color={opt.color} />}
                        <Text style={[fp.chipTxt, active && { color: opt.color, fontWeight: '700' }]}>
                          {opt.label}
                        </Text>
                      </TouchableOpacity>
                    );
                  })}
                </View>
              </View>
            )}

            {/* ── Category ── */}
            {has('category') && (
              <View style={fp.section}>
                <Text style={fp.sectionLbl}>📂 Category</Text>
                <View style={fp.chipRow}>
                  {CATEGORIES.map(cat => {
                    const active = cat === 'All' ? !local.category : local.category === cat;
                    return (
                      <TouchableOpacity
                        key={cat}
                        style={[fp.chip, active && fp.chipActive]}
                        onPress={() => set('category', cat === 'All' ? '' : cat)}
                        activeOpacity={0.75}
                      >
                        <Text style={[fp.chipTxt, active && { color: C.midGreen, fontWeight: '700' }]}>
                          {cat}
                        </Text>
                      </TouchableOpacity>
                    );
                  })}
                </View>
              </View>
            )}

            {/* ── Sort ── */}
            {has('sort') && (
              <View style={fp.section}>
                <Text style={fp.sectionLbl}>↕ Sort By</Text>
                <View style={fp.sortList}>
                  {SORT_OPTIONS.map(opt => {
                    const active = local.sort === opt.value;
                    return (
                      <TouchableOpacity
                        key={opt.value}
                        style={[fp.sortRow, active && fp.sortRowActive]}
                        onPress={() => set('sort', opt.value)}
                        activeOpacity={0.75}
                      >
                        <View style={[fp.sortIcon, active && { backgroundColor: C.lightGreen }]}>
                          <Ionicons name={opt.icon} size={14} color={active ? C.midGreen : C.muted} />
                        </View>
                        <Text style={[fp.sortTxt, active && { color: C.deepGreen, fontWeight: '700' }]}>
                          {opt.label}
                        </Text>
                        {active && (
                          <View style={fp.sortCheck}>
                            <Ionicons name="checkmark-circle" size={18} color={C.midGreen} />
                          </View>
                        )}
                      </TouchableOpacity>
                    );
                  })}
                </View>
              </View>
            )}

          </ScrollView>

          {/* Apply */}
          <View style={fp.footer}>
            <TouchableOpacity style={fp.applyBtn} onPress={apply} activeOpacity={0.85}>
              <Ionicons name="checkmark-circle-outline" size={18} color={C.white} />
              <Text style={fp.applyTxt}>Apply Filters</Text>
            </TouchableOpacity>
          </View>
        </View>
      </View>
    </Modal>
  );
}

/* ═══════════════════════════════════════════════════════════
   CARD RENDERERS
═══════════════════════════════════════════════════════════ */
function StatusBadge({ overdue, status }: { overdue?: boolean; status?: string }) {
  const isOverdue = overdue || status === 'overdue';
  const isReturned = status === 'returned';
  const isLost = status === 'lost';
  const isDamaged = status === 'damaged';

  const color = isOverdue ? C.red : isReturned ? C.blue : isLost ? C.amber : isDamaged ? C.purple : C.midGreen;
  const bg    = isOverdue ? C.redLight : isReturned ? C.blueLight : isLost ? C.amberLight : isDamaged ? C.purpleLight : C.lightGreen;
  const label = isOverdue ? 'Overdue' : isReturned ? 'Returned' : isLost ? 'Lost' : isDamaged ? 'Damaged' : 'Borrowed';

  return (
    <View style={[cs.badge, { backgroundColor: bg }]}>
      <View style={[cs.badgeDot, { backgroundColor: color }]} />
      <Text style={[cs.badgeTxt, { color }]}>{label}</Text>
    </View>
  );
}

function MetaRow({ icon, label }: { icon: any; label: string }) {
  return (
    <View style={cs.metaRow}>
      <Ionicons name={icon} size={12} color={C.muted} />
      <Text style={cs.metaTxt}>{label}</Text>
    </View>
  );
}

function ReportCard({ item, reportType, index }: { item: any; reportType: string; index: number }) {
  const common = (
    <View style={cs.indexWrap}>
      <Text style={cs.indexTxt}>{index + 1}</Text>
    </View>
  );

  if (reportType === 'unreturned') return (
    <View style={cs.card}>
      <View style={cs.cardTop}>
        {common}
        <View style={{ flex: 1 }}>
          <Text style={cs.title} numberOfLines={2}>{item.title}</Text>
          {item.category && <Text style={cs.category}>{item.category}</Text>}
        </View>
        <StatusBadge overdue={item.overdue} status={item.status} />
      </View>
      <View style={cs.divider} />
      <View style={cs.metaGrid}>
        <MetaRow icon="person-outline"    label={item.borrower_name} />
        <MetaRow icon="calendar-outline"  label={`Due: ${fmt(item.due_date)}`} />
      </View>
    </View>
  );

  if (reportType === 'inventory') return (
    <View style={cs.card}>
      <View style={cs.cardTop}>
        {common}
        <View style={{ flex: 1 }}>
          <Text style={cs.title} numberOfLines={2}>{item.title}</Text>
          {item.category && <Text style={cs.category}>{item.category}</Text>}
        </View>
        <View style={cs.countWrap}>
          <Text style={cs.countNum}>{item.available_copies}</Text>
          <Text style={cs.countLbl}>avail</Text>
        </View>
      </View>
      <View style={cs.divider} />
      <View style={cs.progressWrap}>
        <View style={cs.progressBg}>
          <View style={[cs.progressFill, {
            width: `${item.total_copies > 0 ? (item.available_copies / item.total_copies) * 100 : 0}%` as any,
            backgroundColor: item.available_copies === 0 ? C.red : item.available_copies < item.total_copies / 2 ? C.amber : C.midGreen,
          }]} />
        </View>
        <Text style={cs.progressTxt}>{item.available_copies}/{item.total_copies} copies available</Text>
      </View>
    </View>
  );

  if (reportType === 'mostBorrowed') return (
    <View style={cs.card}>
      <View style={cs.cardTop}>
        <View style={[cs.indexWrap, { backgroundColor: index < 3 ? C.amber : C.border }]}>
          <Text style={[cs.indexTxt, { color: index < 3 ? C.white : C.muted }]}>
            {index < 3 ? ['🥇','🥈','🥉'][index] : index + 1}
          </Text>
        </View>
        <View style={{ flex: 1 }}>
          <Text style={cs.title} numberOfLines={2}>{item.title}</Text>
          {item.category && <Text style={cs.category}>{item.category}</Text>}
        </View>
        <View style={cs.countWrap}>
          <Text style={[cs.countNum, { color: C.midGreen }]}>{item.borrow_count}</Text>
          <Text style={cs.countLbl}>borrows</Text>
        </View>
      </View>
    </View>
  );

  if (reportType === 'borrowedList') return (
    <View style={cs.card}>
      <View style={cs.cardTop}>
        {common}
        <View style={{ flex: 1 }}>
          <Text style={cs.title} numberOfLines={2}>{item.title}</Text>
          {item.category && <Text style={cs.category}>{item.category}</Text>}
        </View>
      </View>
      <View style={cs.divider} />
      <View style={cs.metaGrid}>
        <MetaRow icon="person-outline"    label={item.borrower_name} />
        <MetaRow icon="calendar-outline"  label={`Borrowed: ${fmt(item.borrowed_at)}`} />
        {item.due_date && <MetaRow icon="time-outline" label={`Due: ${fmt(item.due_date)}`} />}
      </View>
    </View>
  );

  if (reportType === 'overdueList') return (
    <View style={[cs.card, { borderLeftWidth: 3, borderLeftColor: C.red }]}>
      <View style={cs.cardTop}>
        {common}
        <View style={{ flex: 1 }}>
          <Text style={cs.title} numberOfLines={2}>{item.title}</Text>
          {item.category && <Text style={cs.category}>{item.category}</Text>}
        </View>
        <StatusBadge overdue />
      </View>
      <View style={cs.divider} />
      <View style={cs.metaGrid}>
        <MetaRow icon="person-outline"   label={item.borrower_name} />
        <MetaRow icon="alarm-outline"    label={`Due: ${fmt(item.due_date)}`} />
      </View>
    </View>
  );

  if (reportType === 'lostDamage') {
    const isDamaged = item.report_type === 'damaged' || item.status === 'damaged';
    return (
      <View style={[cs.card, { borderLeftWidth: 3, borderLeftColor: isDamaged ? C.amber : C.red }]}>
        <View style={cs.cardTop}>
          {common}
          <View style={{ flex: 1 }}>
            <Text style={cs.title} numberOfLines={2}>{item.title}</Text>
            {item.category && <Text style={cs.category}>{item.category}</Text>}
          </View>
          <StatusBadge status={item.report_type || item.status} />
        </View>
        <View style={cs.divider} />
        <View style={cs.metaGrid}>
          {item.borrower_name && <MetaRow icon="person-outline"   label={item.borrower_name} />}
          {item.reported_at   && <MetaRow icon="calendar-outline" label={`Reported: ${fmt(item.reported_at)}`} />}
          {item.notes         && <MetaRow icon="document-text-outline" label={item.notes} />}
        </View>
      </View>
    );
  }

  return null;
}

/* ═══════════════════════════════════════════════════════════
   MAIN SCREEN
═══════════════════════════════════════════════════════════ */
export default function ReportListScreen({ navigation, route }: ReportListScreenProps) {
  const { reportType, title } = route.params;
  const [rawData,    setRawData]    = useState<any[]>([]);
  const [loading,    setLoading]    = useState(true);
  const [error,      setError]      = useState<string | null>(null);
  const [filters,    setFilters]    = useState<Filters>(DEFAULT_FILTERS);
  const [showFilter, setShowFilter] = useState(false);

  const fetchReport = useCallback(async () => {
    setLoading(true); setError(null);
    try {
      const endpoint = reportEndpoints[reportType];
      if (!endpoint) throw new Error('Invalid report type');
      const res = await api.get(endpoint);
      const rows = Array.isArray(res.data)
        ? res.data
        : Array.isArray(res.data?.data)
          ? res.data.data
          : [];

      setRawData(rows);
    } catch (err: any) {
      setError(err.message || 'Failed to load report');
    } finally {
      setLoading(false);
    }
  }, [reportType]);

  useEffect(() => { fetchReport(); }, [fetchReport]);

  const filteredData = useMemo(
    () => applyFilters(rawData, filters, reportType),
    [rawData, filters, reportType]
  );

  const filterCount = activeFilterCount(filters);

  /* ── Active filter chips (summary bar) ── */
  const activeChips: { label: string; onRemove: () => void }[] = [];
  if (filters.search)                       activeChips.push({ label: `"${filters.search}"`,        onRemove: () => setFilters(p => ({ ...p, search: '' })) });
  if (filters.dateFrom || filters.dateTo)   activeChips.push({ label: `${filters.dateFrom || '…'} → ${filters.dateTo || '…'}`, onRemove: () => setFilters(p => ({ ...p, dateFrom: '', dateTo: '' })) });
  if (filters.status !== 'all')             activeChips.push({ label: STATUS_OPTIONS.find(s => s.value === filters.status)?.label ?? filters.status, onRemove: () => setFilters(p => ({ ...p, status: 'all' })) });
  if (filters.category && filters.category !== 'All') activeChips.push({ label: filters.category, onRemove: () => setFilters(p => ({ ...p, category: '' })) });
  if (filters.sort !== 'newest')            activeChips.push({ label: SORT_OPTIONS.find(s => s.value === filters.sort)?.label ?? filters.sort, onRemove: () => setFilters(p => ({ ...p, sort: 'newest' })) });

  if (loading) return (
    <SafeAreaView style={s.centered}>
      <ActivityIndicator size="large" color={C.midGreen} />
      <Text style={s.loadingText}>Loading report…</Text>
    </SafeAreaView>
  );

  if (error) return (
    <SafeAreaView style={s.centered}>
      <View style={s.errorIcon}>
        <Ionicons name="alert-circle-outline" size={36} color={C.red} />
      </View>
      <Text style={s.errorText}>{error}</Text>
      <TouchableOpacity style={s.retryBtn} onPress={fetchReport}>
        <Ionicons name="refresh-outline" size={15} color={C.white} />
        <Text style={s.retryTxt}>Try Again</Text>
      </TouchableOpacity>
    </SafeAreaView>
  );

  return (
    <View style={s.root}>
      {/* ── Header ── */}
      <SafeAreaView style={s.headerSafe} edges={['top']}>
        <View style={s.header}>
          <TouchableOpacity onPress={() => navigation.goBack()} style={s.backBtn}>
            <Ionicons name="arrow-back" size={22} color={C.white} />
          </TouchableOpacity>
          <View style={{ flex: 1 }}>
            <Text style={s.headerTitle} numberOfLines={1}>{title}</Text>
            <Text style={s.headerSub}>
              {filteredData.length} of {rawData.length} records
            </Text>
          </View>
          <TouchableOpacity
            style={[s.filterBtn, filterCount > 0 && s.filterBtnActive]}
            onPress={() => setShowFilter(true)}
          >
            <Ionicons name="options-outline" size={18} color={C.white} />
            {filterCount > 0 && (
              <View style={s.filterBadge}>
                <Text style={s.filterBadgeTxt}>{filterCount}</Text>
              </View>
            )}
          </TouchableOpacity>
          <TouchableOpacity style={s.refreshBtn} onPress={fetchReport}>
            <Ionicons name="refresh-outline" size={18} color={C.white} />
          </TouchableOpacity>
        </View>
      </SafeAreaView>

      {/* ── Active filter chips bar ── */}
      {activeChips.length > 0 && (
        <ScrollView
          horizontal showsHorizontalScrollIndicator={false}
          style={s.chipsBar}
          contentContainerStyle={s.chipsContent}
        >
          {activeChips.map((chip, i) => (
            <View key={i} style={s.chip}>
              <Text style={s.chipTxt} numberOfLines={1}>{chip.label}</Text>
              <TouchableOpacity onPress={chip.onRemove}>
                <Ionicons name="close" size={11} color={C.midGreen} />
              </TouchableOpacity>
            </View>
          ))}
          <TouchableOpacity
            style={s.chipClearAll}
            onPress={() => setFilters(DEFAULT_FILTERS)}
          >
            <Text style={s.chipClearAllTxt}>Clear all</Text>
          </TouchableOpacity>
        </ScrollView>
      )}

      {/* ── List ── */}
      {filteredData.length === 0 ? (
        <View style={s.empty}>
          <View style={s.emptyIcon}>
            <Ionicons name="search-outline" size={28} color={C.muted} />
          </View>
          <Text style={s.emptyTitle}>No records found</Text>
          <Text style={s.emptySub}>
            {filterCount > 0
              ? 'Try adjusting your filters'
              : 'No data available for this report'}
          </Text>
          {filterCount > 0 && (
            <TouchableOpacity style={s.retryBtn} onPress={() => setFilters(DEFAULT_FILTERS)}>
              <Ionicons name="refresh-outline" size={14} color={C.white} />
              <Text style={s.retryTxt}>Clear Filters</Text>
            </TouchableOpacity>
          )}
        </View>
      ) : (
        <FlatList
          data={filteredData}
          keyExtractor={(_, i) => i.toString()}
          renderItem={({ item, index }) => (
            <ReportCard item={item} reportType={reportType} index={index} />
          )}
          contentContainerStyle={s.list}
          showsVerticalScrollIndicator={false}
        />
      )}

      {/* ── Filter Panel ── */}
      <FilterPanel
        visible={showFilter}
        onClose={() => setShowFilter(false)}
        filters={filters}
        onChange={setFilters}
        reportType={reportType}
      />
    </View>
  );
}

/* ─── Screen styles ─── */
const s = StyleSheet.create({
  root:        { flex: 1, backgroundColor: C.bg },
  headerSafe:  { backgroundColor: C.deepGreen },
  header:      { flexDirection: 'row', alignItems: 'center', gap: 10, paddingHorizontal: 14, paddingVertical: 12 },
  backBtn:     { width: 36, height: 36, borderRadius: 18, backgroundColor: 'rgba(255,255,255,0.12)', alignItems: 'center', justifyContent: 'center' },
  headerTitle: { fontSize: 16, fontWeight: '800', color: C.white },
  headerSub:   { fontSize: 11, color: 'rgba(255,255,255,0.55)', marginTop: 1 },
  filterBtn:   { width: 36, height: 36, borderRadius: 18, backgroundColor: 'rgba(255,255,255,0.12)', alignItems: 'center', justifyContent: 'center', position: 'relative' },
  filterBtnActive: { backgroundColor: 'rgba(255,255,255,0.25)' },
  filterBadge: { position: 'absolute', top: 3, right: 3, width: 14, height: 14, borderRadius: 7, backgroundColor: C.red, alignItems: 'center', justifyContent: 'center', borderWidth: 1, borderColor: C.deepGreen },
  filterBadgeTxt: { fontSize: 8, color: C.white, fontWeight: '800' },
  refreshBtn:  { width: 36, height: 36, borderRadius: 18, backgroundColor: 'rgba(255,255,255,0.12)', alignItems: 'center', justifyContent: 'center' },

  chipsBar:    { backgroundColor: C.white, borderBottomWidth: 1, borderBottomColor: C.border, maxHeight: 46 },
  chipsContent:{ flexDirection: 'row', alignItems: 'center', paddingHorizontal: 12, paddingVertical: 8, gap: 6 },
  chip:        { flexDirection: 'row', alignItems: 'center', gap: 5, backgroundColor: C.lightGreen, borderRadius: 20, paddingHorizontal: 10, paddingVertical: 5, borderWidth: 1, borderColor: C.border, maxWidth: 160 },
  chipTxt:     { fontSize: 11, color: C.deepGreen, fontWeight: '600', flexShrink: 1 },
  chipClearAll:{ paddingHorizontal: 10, paddingVertical: 5 },
  chipClearAllTxt:{ fontSize: 11, color: C.red, fontWeight: '700' },

  list:        { padding: 14, paddingBottom: 30 },
  centered:    { flex: 1, justifyContent: 'center', alignItems: 'center', backgroundColor: C.bg, padding: 20 },
  loadingText: { marginTop: 10, fontSize: 13, color: C.muted },
  errorIcon:   { width: 64, height: 64, borderRadius: 18, backgroundColor: C.redLight, alignItems: 'center', justifyContent: 'center', marginBottom: 12 },
  errorText:   { fontSize: 14, color: C.red, textAlign: 'center', marginBottom: 16 },
  retryBtn:    { flexDirection: 'row', alignItems: 'center', gap: 6, backgroundColor: C.midGreen, paddingHorizontal: 20, paddingVertical: 10, borderRadius: 10, marginTop: 8 },
  retryTxt:    { color: C.white, fontWeight: '700', fontSize: 13 },
  empty:       { flex: 1, justifyContent: 'center', alignItems: 'center', padding: 32 },
  emptyIcon:   { width: 64, height: 64, borderRadius: 18, backgroundColor: C.bg, borderWidth: 1, borderColor: C.border, alignItems: 'center', justifyContent: 'center', marginBottom: 12 },
  emptyTitle:  { fontSize: 15, fontWeight: '700', color: C.charcoal, marginBottom: 4 },
  emptySub:    { fontSize: 13, color: C.muted, textAlign: 'center' },
});

/* ─── Card styles ─── */
const cs = StyleSheet.create({
  card:        { backgroundColor: C.white, borderRadius: 14, padding: 14, marginBottom: 10, shadowColor: C.deepGreen, shadowOpacity: 0.05, shadowRadius: 5, shadowOffset: { width: 0, height: 2 }, elevation: 2, borderWidth: 1, borderColor: C.border },
  cardTop:     { flexDirection: 'row', alignItems: 'flex-start', gap: 10 },
  divider:     { height: 1, backgroundColor: C.border, marginVertical: 10 },
  metaGrid:    { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  metaRow:     { flexDirection: 'row', alignItems: 'center', gap: 5 },
  metaTxt:     { fontSize: 12, color: C.muted, flexShrink: 1 },
  title:       { fontSize: 13, fontWeight: '700', color: C.charcoal, flex: 1 },
  category:    { fontSize: 10, color: C.midGreen, fontWeight: '600', marginTop: 3 },
  indexWrap:   { width: 26, height: 26, borderRadius: 8, backgroundColor: C.border, alignItems: 'center', justifyContent: 'center', flexShrink: 0, marginTop: 1 },
  indexTxt:    { fontSize: 11, fontWeight: '700', color: C.muted },
  badge:       { flexDirection: 'row', alignItems: 'center', gap: 4, paddingHorizontal: 8, paddingVertical: 4, borderRadius: 8 },
  badgeDot:    { width: 5, height: 5, borderRadius: 2.5 },
  badgeTxt:    { fontSize: 10, fontWeight: '800' },
  countWrap:   { alignItems: 'center', minWidth: 36 },
  countNum:    { fontSize: 20, fontWeight: '800', color: C.charcoal, lineHeight: 24 },
  countLbl:    { fontSize: 9, color: C.muted, fontWeight: '600' },
  progressWrap:{ gap: 4 },
  progressBg:  { height: 6, backgroundColor: C.border, borderRadius: 3, overflow: 'hidden' },
  progressFill:{ height: 6, borderRadius: 3 },
  progressTxt: { fontSize: 11, color: C.muted },
});

/* ─── Filter panel styles ─── */
const fp = StyleSheet.create({
  // overlay fills screen above the sheet
  overlay:     {
    position: 'absolute', top: 0, left: 0, right: 0, bottom: 0,
    backgroundColor: 'rgba(0,0,0,0.38)',
  },
  // sheet anchored to bottom
  sheet: {
    position: 'absolute', left: 0, right: 0, bottom: 0,
    backgroundColor: C.white,
    borderTopLeftRadius: 24, borderTopRightRadius: 24,
    maxHeight: '90%',
    paddingBottom: Platform.OS === 'ios' ? 28 : 12,
    // shadow
    shadowColor: '#000', shadowOpacity: 0.2, shadowRadius: 20,
    shadowOffset: { width: 0, height: -4 }, elevation: 16,
  },
  handle:      { width: 38, height: 4, borderRadius: 2, backgroundColor: C.border, alignSelf: 'center', marginTop: 10, marginBottom: 2 },
  head:        { flexDirection: 'row', alignItems: 'center', paddingHorizontal: 18, paddingVertical: 14, borderBottomWidth: 1, borderBottomColor: C.border, gap: 8 },
  headTitle:   { fontSize: 15, fontWeight: '800', color: C.deepGreen, flex: 1 },
  resetBtn:    { flexDirection: 'row', alignItems: 'center', gap: 4, paddingHorizontal: 10, paddingVertical: 6, borderRadius: 8, backgroundColor: C.redLight, borderWidth: 1, borderColor: '#fca5a5' },
  resetTxt:    { fontSize: 11, color: C.red, fontWeight: '700' },
  closeBtn:    { width: 30, height: 30, borderRadius: 15, backgroundColor: C.bg, alignItems: 'center', justifyContent: 'center' },

  section:     { paddingHorizontal: 18, paddingTop: 18, paddingBottom: 6 },
  sectionLbl:  { fontSize: 11, fontWeight: '800', color: C.charcoal, marginBottom: 12, letterSpacing: 0.2 },

  inputWrap:   { flexDirection: 'row', alignItems: 'center', gap: 8, borderWidth: 1.5, borderColor: C.border, borderRadius: 12, paddingHorizontal: 14, paddingVertical: 11, backgroundColor: C.paleGreen },
  input:       { flex: 1, fontSize: 14, color: C.charcoal },

  row2:        { flexDirection: 'row', gap: 10 },
  dateLbl:     { fontSize: 11, color: C.muted, fontWeight: '600', marginBottom: 6 },
  clearDate:   { flexDirection: 'row', alignItems: 'center', gap: 4, marginTop: 8 },
  clearDateTxt:{ fontSize: 12, color: C.red, fontWeight: '600' },

  chipRow:     { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  chip:        { flexDirection: 'row', alignItems: 'center', gap: 4, paddingHorizontal: 14, paddingVertical: 8, borderRadius: 20, borderWidth: 1.5, borderColor: C.border, backgroundColor: C.bg },
  chipActive:  { backgroundColor: C.lightGreen, borderColor: C.midGreen },
  chipTxt:     { fontSize: 12, color: C.muted, fontWeight: '600' },

  sortList:    { borderWidth: 1, borderColor: C.border, borderRadius: 14, overflow: 'hidden' },
  sortRow:     { flexDirection: 'row', alignItems: 'center', gap: 12, paddingVertical: 13, paddingHorizontal: 14, borderBottomWidth: 1, borderBottomColor: C.border, backgroundColor: C.white },
  sortRowActive:{ backgroundColor: C.paleGreen },
  sortIcon:    { width: 32, height: 32, borderRadius: 9, backgroundColor: C.bg, alignItems: 'center', justifyContent: 'center' },
  sortTxt:     { fontSize: 13, color: C.muted, flex: 1 },
  sortCheck:   { marginLeft: 'auto' as any },

  footer:      { paddingHorizontal: 18, paddingTop: 14, borderTopWidth: 1, borderTopColor: C.border },
  applyBtn:    { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8, backgroundColor: C.deepGreen, paddingVertical: 15, borderRadius: 14 },
  applyTxt:    { fontSize: 14, fontWeight: '800', color: C.white },
});