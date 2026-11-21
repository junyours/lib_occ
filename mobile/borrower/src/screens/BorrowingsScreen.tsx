import React, { useState, useEffect, useCallback } from 'react';
import {
  View, Text, FlatList, StyleSheet, ActivityIndicator,
  StatusBar, TouchableOpacity, Modal,
  ScrollView, Image, RefreshControl,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import { useNavigation } from '@react-navigation/native';   // ✅ NEW
import api from '../api/client';  

const BASE_URL = 'http://192.168.1.81:8000';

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
  emerald:     '#10b981',
  blue:        '#3b82f6',
};

type Borrowing = {
  id: number;
  book: {
    title: string;
    author: string;
    cover_image: string | null;
    description?: string;
    year?: number;
    category?: { name: string };
    isbn?: string;
  };
  copy_barcode: string | null;
  borrowed_at: string;
  due_date: string | null;
  returned_at?: string | null;
  updated_at?: string | null;
  type: 'borrowed_in' | 'borrowed_out';
  status: string;
  fine_amount?: number | null;
  notes?: string | null;
  confirmed_by?: string | null;
  returned_by?: string | null;
};

type DueInfo = { text: string; color: string; icon: any; urgency: 'ok' | 'warn' | 'overdue' | 'none' | 'returned' };

function formatDue(item: Borrowing): DueInfo {
  // ✅ PENDING STATUS (bag-ong request, naghulat sa staff scan)
  if (item.status === 'pending') {
    return { text: 'Pending Staff Scan', color: C.amber, icon: 'time-outline', urgency: 'warn' };
  }

  // ✅ REJECTED STATUS (gi-reject sa staff/admin)
  if (item.status === 'rejected') {
    return { text: 'Rejected', color: C.red, icon: 'close-circle', urgency: 'overdue' };
  }

  // RETURNED STATUS
  if (item.status === 'returned') {
    return { text: 'Returned', color: C.emerald, icon: 'checkmark-circle', urgency: 'returned' };
  }

  // NO DUE DATE (library use)
  if (!item.due_date) {
    return { text: 'Library use — no due date', color: C.muted, icon: 'library-outline', urgency: 'none' };
  }

  // OVERDUE COMPUTATION
  const now = new Date();
  const due = new Date(item.due_date);
  const diffMs = due.getTime() - now.getTime();
  const diffHours = diffMs / (1000 * 60 * 60);
  const diffDays = diffHours / 24;

  if (diffMs < 0) {
    const overdueDays = Math.ceil(Math.abs(diffDays));
    return { text: `Overdue by ${overdueDays} day${overdueDays !== 1 ? 's' : ''}`, color: C.red, icon: 'alert-circle', urgency: 'overdue' };
  }
  if (diffHours < 24) {
    const h = Math.ceil(diffHours);
    return { text: `Due in ${h} hour${h !== 1 ? 's' : ''}`, color: C.amber, icon: 'time-outline', urgency: 'warn' };
  }
  const days = Math.ceil(diffDays);
  if (days <= 3) {
    return { text: `Due in ${days} day${days !== 1 ? 's' : ''}`, color: C.amber, icon: 'time-outline', urgency: 'warn' };
  }
  return { text: `Due ${due.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}`, color: C.emerald, icon: 'calendar-outline', urgency: 'ok' };
}

function fmt(dateStr: string | null | undefined, fallback = '—') {
  if (!dateStr) return fallback;
  return new Date(dateStr).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
}
function fmtTime(dateStr: string | null | undefined) {
  if (!dateStr) return '—';
  return new Date(dateStr).toLocaleString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit' });
}

function getReturnDate(item: Borrowing): string {
  if (item.returned_at) {
    return fmtTime(item.returned_at);
  }
  if (item.status === 'returned' && item.updated_at) {
    return fmtTime(item.updated_at);
  }
  return '—';
}

const URGENCY_BG: Record<string, string> = {
  overdue:  '#fff5f5',
  warn:     '#fffbeb',
  ok:       C.paleGreen,
  none:     C.paleGreen,
  returned: '#f0fdf4',
  pending:  '#fffbeb', // ✅ IDUGANG
  rejected: '#fff5f5', // ✅ IDUGANG
};
const URGENCY_BORDER: Record<string, string> = {
  overdue:  '#fecaca',
  warn:     '#fde68a',
  ok:       C.border,
  none:     C.border,
  returned: C.border,
  pending:  '#fde68a', // ✅ IDUGANG
  rejected: '#fecaca', // ✅ IDUGANG
};

function StatusChip({ item }: { item: Borrowing }) {
  const due = formatDue(item);
  const label =
    item.status === 'returned' ? 'Returned' :
    item.status === 'rejected' ? 'Rejected' :
    item.status === 'pending'  ? 'Pending'  :
    due.urgency === 'overdue'  ? 'Overdue'  : 'Active';
  const bg =
    item.status === 'returned' ? C.lightGreen :
    item.status === 'rejected' ? '#fee2e2'    :
    item.status === 'pending'  ? '#fffbeb'    :
    due.urgency === 'overdue'  ? '#fee2e2'    : '#dbeafe';
  const color =
    item.status === 'returned' ? C.midGreen :
    item.status === 'rejected' ? C.red      :
    item.status === 'pending'  ? C.amber    :
    due.urgency === 'overdue'  ? C.red      : C.blue;

  return (
    <View style={[s.statusChipSmall, { backgroundColor: bg }]}>
      <Text style={[s.statusChipSmallTxt, { color }]}>{label}</Text>
    </View>
  );
}

type HistoryDetailModal = { visible: boolean; item: Borrowing | null; onClose: () => void };

function HistoryDetailPopup({ visible, item, onClose }: HistoryDetailModal) {
  if (!item) return null;

  const due = formatDue(item);
  return (
    <Modal visible={visible} animationType="fade" transparent onRequestClose={onClose}>
      <View style={s.popupOverlay}>
        <View style={s.popupCard}>
          <View style={s.popupHeader}>
            <Text style={s.popupTitle}>Transaction Details</Text>
            <TouchableOpacity onPress={onClose} style={s.popupClose}>
              <Ionicons name="close" size={18} color={C.deepGreen} />
            </TouchableOpacity>
          </View>

          {[
            { label: 'Book Title',     value: item.book.title },
            { label: 'Type',           value: item.type === 'borrowed_out' ? 'Borrowed-Out' : 'Borrowed-In' },
            { label: 'Borrowed Date',  value: fmtTime(item.borrowed_at) },
            { label: 'Due Date',       value: item.due_date ? fmtTime(item.due_date) : '—' },
            { label: 'Returned Date',  value: getReturnDate(item) },
            { label: 'Confirmed By',   value: item.confirmed_by ?? '—' },
            { label: 'Return By',      value: item.returned_by ?? '—' },
          ].map(row => (
            <View key={row.label} style={s.popupRow}>
              <Text style={s.popupLabel}>{row.label}</Text>
              <Text style={s.popupValue} numberOfLines={2}>{row.value}</Text>
            </View>
          ))}

          <View style={s.popupRow}>
            <Text style={s.popupLabel}>Status</Text>
            <StatusChip item={item} />
          </View>
        </View>
      </View>
    </Modal>
  );
}

function BorrowingHistoryTable({ allBorrowings, currentId }: { allBorrowings: Borrowing[]; currentId: number }) {
  const [previewItem, setPreviewItem] = useState<Borrowing | null>(null);

  const bookTitle = allBorrowings.find(b => b.id === currentId)?.book.title ?? '';
  const history = allBorrowings
    .filter(b => b.book.title === bookTitle)
    .sort((a, b) => new Date(b.borrowed_at).getTime() - new Date(a.borrowed_at).getTime());

  if (history.length === 0) return null;

  return (
    <View style={s.infoCard}>
      <Text style={s.infoCardTitle}>Borrowing History — Audit Trail</Text>
      <Text style={s.historySubtitle}>All transactions for "{bookTitle}"</Text>

      <View style={s.tableHeader}>
        <Text style={[s.thCell, { flex: 2 }]}>Borrowed Date</Text>
        <Text style={[s.thCell, { flex: 1, textAlign: 'center' }]}>Status</Text>
        <Text style={[s.thCell, { flex: 0.6, textAlign: 'center' }]}>View</Text>
      </View>

      {history.map((item, idx) => {
        const isCurrent = item.id === currentId;
        const due = formatDue(item);
        return (
          <View
            key={item.id}
            style={[
              s.tableRow,
              idx % 2 === 0 ? s.tableRowEven : s.tableRowOdd,
              isCurrent && s.tableRowCurrent,
            ]}
          >
            <View style={{ flex: 2 }}>
              <Text style={s.tdCell}>{fmtTime(item.borrowed_at)}</Text>
              {isCurrent && <Text style={s.currentTag}>← current</Text>}
            </View>
            <View style={{ flex: 1, alignItems: 'center' }}>
              <StatusChip item={item} />
            </View>
            <TouchableOpacity
              style={{ flex: 0.6, alignItems: 'center' }}
              onPress={() => setPreviewItem(item)}
            >
              <Ionicons name="eye-outline" size={20} color={C.midGreen} />
            </TouchableOpacity>
          </View>
        );
      })}

      <HistoryDetailPopup
        visible={!!previewItem}
        item={previewItem}
        onClose={() => setPreviewItem(null)}
      />
    </View>
  );
}

export default function BorrowingsScreen() {
  const [borrowings, setBorrowings]   = useState<Borrowing[]>([]);
  const [loading, setLoading]         = useState(true);
  const [refreshing, setRefreshing]   = useState(false);
  const [selected, setSelected]       = useState<Borrowing | null>(null);
  const [filter, setFilter] = useState<'all' | 'active' | 'returned' | 'overdue' | 'pending' | 'rejected'>('all');

  const navigation = useNavigation<any>();   // ✅ NEW

  useEffect(() => { fetchBorrowings(); }, []);

  const fetchBorrowings = async () => {
    try {
      const res = await api.get('/borrower/borrowings');
      console.log('📦 Raw borrowings data:', JSON.stringify(res.data, null, 2));
      setBorrowings(res.data);
    } catch (err) { console.error(err); }
    finally { setLoading(false); setRefreshing(false); }
  };

  const onRefresh = useCallback(() => {
    setRefreshing(true);
    fetchBorrowings();
  }, []);

  // ✅ NEW: Compute total unpaid fines
  const totalFines = borrowings.reduce((sum, b) => {
    return sum + (Number(b.fine_amount) || 0);
  }, 0);
  const hasFines = totalFines > 0;

const filtered = borrowings.filter(b => {
  if (filter === 'all')      return true;
  if (filter === 'returned') return b.status === 'returned';
  if (filter === 'pending')  return b.status === 'pending';
  if (filter === 'rejected') return b.status === 'rejected';
  if (filter === 'active')   return b.status !== 'returned' && b.status !== 'pending' && b.status !== 'rejected' && !isOverdue(b);
  if (filter === 'overdue')  return isOverdue(b);
  return true;
});

  function isOverdue(b: Borrowing) {
    if (b.status === 'returned' || !b.due_date) return false;
    return new Date(b.due_date).getTime() < Date.now();
  }

const counts = {
  all:      borrowings.length,
  active:   borrowings.filter(b => b.status !== 'returned' && b.status !== 'pending' && b.status !== 'rejected' && !isOverdue(b)).length,
  returned: borrowings.filter(b => b.status === 'returned').length,
  pending:  borrowings.filter(b => b.status === 'pending').length,  // ✅ IDUGANG
  rejected: borrowings.filter(b => b.status === 'rejected').length, // ✅ IDUGANG
  overdue:  borrowings.filter(b => isOverdue(b)).length,
};

  const FilterPill = ({ id, label, count }: { id: typeof filter; label: string; count: number }) => (
    <TouchableOpacity
      style={[s.filterPill, filter === id && s.filterPillActive]}
      onPress={() => setFilter(id)}
    >
      <Text style={[s.filterTxt, filter === id && s.filterTxtActive]}>{label}</Text>
      <View style={[s.filterBadge, filter === id && s.filterBadgeActive]}>
        <Text style={[s.filterBadgeTxt, filter === id && s.filterBadgeTxtActive]}>{count}</Text>
      </View>
    </TouchableOpacity>
  );

  const renderItem = ({ item }: { item: Borrowing }) => {
    const due = formatDue(item);
    return (
      <View style={[s.card, { backgroundColor: URGENCY_BG[due.urgency], borderColor: URGENCY_BORDER[due.urgency] }]}>
        <View style={s.cardLeft}>
          <View style={[s.typeBadge, item.type === 'borrowed_out' ? s.typeBadgeOut : s.typeBadgeIn]}>
            <Ionicons
              name={item.type === 'borrowed_out' ? 'home-outline' : 'library-outline'}
              size={11} color={item.type === 'borrowed_out' ? C.amber : C.midGreen}
            />
            <Text style={[s.typeTxt, item.type === 'borrowed_out' ? { color: C.amber } : { color: C.midGreen }]}>
              {item.type === 'borrowed_out' ? 'Borrowed-Out' : 'Borrowed-In'}
            </Text>
          </View>
          <Text style={s.bookTitle} numberOfLines={2}>{item.book.title}</Text>
          <View style={s.dueRow}>
            <Ionicons name={due.icon} size={13} color={due.color} />
            <Text style={[s.dueTxt, { color: due.color }]}>{due.text}</Text>
          </View>
        </View>
        <TouchableOpacity style={s.detailBtn} onPress={() => setSelected(item)}>
          <Ionicons name="information-circle" size={28} color={C.midGreen} />
        </TouchableOpacity>
      </View>
    );
  };

  const DR = ({ icon, label, value, valueColor }: { icon: any; label: string; value: string; valueColor?: string }) => (
    <View style={s.dr}>
      <View style={s.drIcon}><Ionicons name={icon} size={15} color={C.midGreen} /></View>
      <View style={{ flex: 1 }}>
        <Text style={s.drLabel}>{label}</Text>
        <Text style={[s.drVal, valueColor ? { color: valueColor } : {}]}>{value}</Text>
      </View>
    </View>
  );

  const TimelineStep = ({ icon, label, date, color, done, last }: any) => (
    <View style={{ flexDirection: 'row', gap: 12 }}>
      <View style={{ alignItems: 'center', width: 32 }}>
        <View style={[s.tlDot, { borderColor: color, backgroundColor: done ? color : C.white }]}>
          <Ionicons name={icon} size={14} color={done ? C.white : C.muted} />
        </View>
        {!last && <View style={[s.tlLine, { backgroundColor: done ? color + '40' : C.border }]} />}
      </View>
      <View style={{ flex: 1, paddingBottom: last ? 0 : 20 }}>
        <Text style={[s.tlLabel, { color }]}>{label}</Text>
        <Text style={s.tlDate}>{date}</Text>
      </View>
    </View>
  );

  const DetailModal = () => {
    if (!selected) return null;
    const due = formatDue(selected);
    const coverUri = selected.book.cover_image
      ? `${BASE_URL}/storage/${selected.book.cover_image}`
      : null;

    return (
      <Modal
        visible={!!selected}
        animationType="slide"
        transparent={false}
        onRequestClose={() => setSelected(null)}
      >
        <SafeAreaView style={{ flex: 1, backgroundColor: C.bg }} edges={['top', 'bottom']}>
          <StatusBar barStyle="dark-content" />

          <View style={s.mHead}>
            <Text style={s.mTitle}>Loan Details</Text>
            <TouchableOpacity style={s.closeBtn} onPress={() => setSelected(null)}>
              <Ionicons name="close" size={20} color={C.deepGreen} />
            </TouchableOpacity>
          </View>

          <ScrollView contentContainerStyle={{ padding: 18, paddingBottom: 40 }} showsVerticalScrollIndicator={false}>

            <View style={s.bookBanner}>
              {coverUri
                ? <Image source={{ uri: coverUri }} style={s.coverImg} />
                : (
                  <View style={s.coverPlaceholder}>
                    <Ionicons name="book-outline" size={32} color={C.midGreen} />
                  </View>
                )
              }
              <View style={{ flex: 1 }}>
                <Text style={s.mBookTitle}>{selected.book.title}</Text>
                <Text style={s.mBookAuthor}>by {selected.book.author}</Text>
                {selected.book.category && (
                  <View style={s.catPill}>
                    <Text style={s.catTxt}>{selected.book.category.name}</Text>
                  </View>
                )}
              </View>
            </View>

            <View style={[s.statusBanner, { backgroundColor: URGENCY_BG[due.urgency], borderColor: URGENCY_BORDER[due.urgency] }]}>
              <Ionicons name={due.icon} size={22} color={due.color} />
              <View style={{ flex: 1 }}>
                <Text style={[s.statusBannerTxt, { color: due.color }]}>{due.text}</Text>
                <Text style={s.statusBannerSub}>
                  {selected.status === 'returned' ? 'This loan has been closed' : 'This book is currently with you'}
                </Text>
              </View>
              <View style={[s.statusChip, { backgroundColor: due.color + '20' }]}>
                <Text style={[s.statusChipTxt, { color: due.color }]}>
                  {selected.status === 'returned' ? 'Returned' : 'Active'}
                </Text>
              </View>
            </View>

            <View style={s.infoCard}>
              <Text style={s.infoCardTitle}>Loan Information</Text>
              <DR icon="barcode-outline"    label="Loan ID"       value={`#${selected.id}`} />
              <DR icon="barcode-outline"    label="Copy Barcode"  value={selected.copy_barcode ?? '—'} />
              <DR
                icon="home-outline"
                label="Loan Type"
                value={selected.type === 'borrowed_out' ? 'Take Home' : 'In-Library Use'}
                valueColor={selected.type === 'borrowed_out' ? C.amber : C.midGreen}
              />
              <DR icon="log-in-outline"     label="Borrowed Date" value={fmtTime(selected.borrowed_at)} />
              <DR
                icon="calendar-outline"
                label="Due Date"
                value={selected.due_date ? fmtTime(selected.due_date) : 'No due date (library use)'}
                valueColor={due.urgency === 'overdue' ? C.red : due.urgency === 'warn' ? C.amber : undefined}
              />
              <DR
                icon="log-out-outline"
                label="Return Date"
                value={getReturnDate(selected)}
                valueColor={selected.returned_at || (selected.status === 'returned' && selected.updated_at) ? C.emerald : C.muted}
              />
              {selected.fine_amount != null && selected.fine_amount > 0 && (
                <DR icon="cash-outline" label="Fine Amount" value={`₱${Number(selected.fine_amount).toFixed(2)}`} valueColor={C.red} />
              )}
              {selected.notes && (
                <DR icon="document-text-outline" label="Notes" value={selected.notes} />
              )}
            </View>

            <View style={s.infoCard}>
              <Text style={s.infoCardTitle}>Book Details</Text>
              <DR icon="book-outline"    label="Title"     value={selected.book.title} />
              <DR icon="person-outline"  label="Author"    value={selected.book.author} />
              {selected.book.isbn && (
                <DR icon="barcode-outline" label="ISBN"    value={selected.book.isbn} />
              )}
              {selected.book.year && (
                <DR icon="calendar-outline" label="Published" value={String(selected.book.year)} />
              )}
              {selected.book.category && (
                <DR icon="pricetag-outline" label="Category"  value={selected.book.category.name} />
              )}
              {selected.book.description && (
                <View style={s.descBlock}>
                  <Text style={s.drLabel}>Description</Text>
                  <Text style={s.descTxt}>{selected.book.description}</Text>
                </View>
              )}
            </View>

            <View style={s.infoCard}>
              <Text style={s.infoCardTitle}>Loan Timeline</Text>
              <View style={s.timeline}>
                <TimelineStep
                  icon="log-in-outline"
                  label="Borrowed"
                  date={fmtTime(selected.borrowed_at)}
                  color={C.midGreen}
                  done
                />
                <TimelineStep
                  icon="calendar-outline"
                  label="Due Date"
                  date={selected.due_date ? fmt(selected.due_date) : 'N/A'}
                  color={due.urgency === 'overdue' ? C.red : due.urgency === 'warn' ? C.amber : C.midGreen}
                  done={!!selected.due_date}
                />
                <TimelineStep
                  icon="checkmark-circle-outline"
                  label="Returned"
                  date={getReturnDate(selected)}
                  color={selected.returned_at || (selected.status === 'returned' && selected.updated_at) ? C.emerald : C.muted}
                  done={!!(selected.returned_at || (selected.status === 'returned' && selected.updated_at))}
                  last
                />
              </View>
            </View>

            <BorrowingHistoryTable allBorrowings={borrowings} currentId={selected.id} />

          </ScrollView>
        </SafeAreaView>
      </Modal>
    );
  };

  if (loading) {
    return (
      <View style={s.centered}>
        <ActivityIndicator size="large" color={C.midGreen} />
        <Text style={{ color: C.muted, marginTop: 10, fontSize: 13 }}>Loading your borrowings…</Text>
      </View>
    );
  }

  return (
    <SafeAreaView style={{ flex: 1, backgroundColor: C.deepGreen }} edges={['top']}>
      <StatusBar barStyle="light-content" backgroundColor={C.deepGreen} />

      {/* Header */}
      <View style={s.header}>
        <View style={{ flex: 1 }}>
          <Text style={s.headerTitle}>My Borrowings</Text>
          <Text style={s.headerSub}>{borrowings.length} total record{borrowings.length !== 1 ? 's' : ''}</Text>
        </View>
        <View style={s.headerRight}>
          <TouchableOpacity onPress={onRefresh} style={s.refreshBtn}>
            <Ionicons name="refresh-outline" size={22} color={C.white} />
          </TouchableOpacity>
          {counts.overdue > 0 && (
            <View style={s.overdueChip}>
              <Ionicons name="alert-circle" size={13} color={C.red} />
              <Text style={s.overdueChipTxt}>{counts.overdue} overdue</Text>
            </View>
          )}
        </View>
      </View>

      <View style={{ flex: 1, backgroundColor: C.bg }}>
        <View style={s.filterBar}>
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ paddingHorizontal: 16, gap: 8, paddingVertical: 2 }}>
            <FilterPill id="all"      label="All"      count={counts.all} />
            <FilterPill id="active"   label="Active"   count={counts.active} />
            <FilterPill id="pending"  label="Pending"  count={counts.pending} />
            <FilterPill id="rejected" label="Rejected" count={counts.rejected} />
            <FilterPill id="overdue"  label="Overdue"  count={counts.overdue} />
            <FilterPill id="returned" label="Returned" count={counts.returned} />
          </ScrollView>
        </View>

        {/* ✅ NEW: Fines Box */}
        <TouchableOpacity
          style={[s.finesBox, hasFines && s.finesBoxAlert]}
          onPress={() => navigation.navigate('Fines')}
          activeOpacity={0.8}
        >
          <View style={[s.finesIcon, hasFines && s.finesIconAlert]}>
            <Ionicons
              name={hasFines ? 'cash' : 'cash-outline'}
              size={22}
              color={hasFines ? C.white : C.midGreen}
            />
          </View>
          <View style={{ flex: 1 }}>
            <Text style={s.finesLabel}>My Fines</Text>
            <Text style={[s.finesAmount, hasFines && { color: C.red }]}>
              {hasFines ? `₱${totalFines.toFixed(2)}` : 'No outstanding fines'}
            </Text>
            <Text style={s.finesSub}>
              {hasFines ? 'Tap to view details & pay' : 'All clear! Keep returning on time.'}
            </Text>
          </View>
          <Ionicons name="chevron-forward" size={20} color={hasFines ? C.red : C.muted} />
        </TouchableOpacity>

        <FlatList
          data={filtered}
          keyExtractor={item => item.id.toString()}
          renderItem={renderItem}
          contentContainerStyle={s.list}
          showsVerticalScrollIndicator={false}
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={onRefresh}
              tintColor={C.midGreen}
              colors={[C.midGreen]}
            />
          }
          ListEmptyComponent={
            <View style={s.empty}>
              <Ionicons name="book-outline" size={52} color={C.border} />
              <Text style={s.emptyTitle}>No borrowings found</Text>
              <Text style={s.emptyTxt}>
                {filter === 'all' ? 'You have no borrowing history yet' : `No ${filter} borrowings`}
              </Text>
            </View>
          }
        />
      </View>

      <DetailModal />
    </SafeAreaView>
  );
}

const s = StyleSheet.create({
  centered: { flex: 1, justifyContent: 'center', alignItems: 'center', backgroundColor: C.bg },

  header: {
    backgroundColor: C.deepGreen,
    paddingHorizontal: 20, paddingTop: 12, paddingBottom: 18,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  headerTitle: { fontSize: 22, fontWeight: '800', color: C.white },
  headerSub:   { fontSize: 12, color: 'rgba(255,255,255,0.55)', marginTop: 2 },
  headerRight: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
  },
  refreshBtn: {
    padding: 4,
  },
  overdueChip: {
    flexDirection: 'row', alignItems: 'center', gap: 4,
    backgroundColor: '#fff1f1', borderRadius: 99,
    paddingHorizontal: 10, paddingVertical: 5,
  },
  overdueChipTxt: { color: C.red, fontSize: 11, fontWeight: '700' },

  filterBar: { backgroundColor: C.white, borderBottomWidth: 1, borderBottomColor: C.border, paddingVertical: 10 },
  filterPill: {
    flexDirection: 'row', alignItems: 'center', gap: 6,
    backgroundColor: C.paleGreen, borderRadius: 99,
    paddingHorizontal: 14, paddingVertical: 7,
    borderWidth: 1, borderColor: C.border,
  },
  filterPillActive:     { backgroundColor: C.deepGreen, borderColor: C.deepGreen },
  filterTxt:            { fontSize: 12, fontWeight: '700', color: C.muted },
  filterTxtActive:      { color: C.white },
  filterBadge:          { backgroundColor: C.lightGreen, borderRadius: 99, minWidth: 20, height: 20, alignItems: 'center', justifyContent: 'center', paddingHorizontal: 5 },
  filterBadgeActive:    { backgroundColor: 'rgba(255,255,255,0.2)' },
  filterBadgeTxt:       { fontSize: 10, fontWeight: '800', color: C.midGreen },
  filterBadgeTxtActive: { color: C.white },

  // ✅ NEW: Fines Box Styles
  finesBox: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    backgroundColor: C.white,
    borderRadius: 16,
    padding: 14,
    marginHorizontal: 14,
    marginTop: 12,
    borderWidth: 1.5,
    borderColor: C.border,
    shadowColor: C.deepGreen,
    shadowOpacity: 0.05,
    shadowRadius: 6,
    shadowOffset: { width: 0, height: 2 },
    elevation: 2,
  },
  finesBoxAlert: {
    borderColor: '#fecaca',
    backgroundColor: '#fff5f5',
  },
  finesIcon: {
    width: 44,
    height: 44,
    borderRadius: 12,
    backgroundColor: C.lightGreen,
    alignItems: 'center',
    justifyContent: 'center',
    flexShrink: 0,
  },
  finesIconAlert: {
    backgroundColor: C.red,
  },
  finesLabel: {
    fontSize: 10,
    fontWeight: '800',
    color: C.muted,
    textTransform: 'uppercase',
    letterSpacing: 0.5,
    marginBottom: 2,
  },
  finesAmount: {
    fontSize: 16,
    fontWeight: '800',
    color: C.deepGreen,
    marginBottom: 2,
  },
  finesSub: {
    fontSize: 11,
    color: C.muted,
  },

  list: { padding: 14, paddingBottom: 100 },

  card: {
    flexDirection: 'row', alignItems: 'center',
    borderRadius: 16, padding: 14, marginBottom: 10,
    borderWidth: 1.5,
    shadowColor: C.deepGreen, shadowOpacity: 0.06,
    shadowRadius: 6, shadowOffset: { width: 0, height: 2 }, elevation: 3,
  },
  cardLeft:   { flex: 1, marginRight: 10 },
  typeBadge: {
    flexDirection: 'row', alignItems: 'center', gap: 4,
    borderRadius: 99, paddingHorizontal: 9, paddingVertical: 4,
    alignSelf: 'flex-start', marginBottom: 6, borderWidth: 1,
  },
  typeBadgeOut: { backgroundColor: '#fffbeb', borderColor: '#fde68a' },
  typeBadgeIn:  { backgroundColor: C.lightGreen, borderColor: C.border },
  typeTxt:      { fontSize: 10, fontWeight: '700' },
  bookTitle:    { fontSize: 15, fontWeight: '800', color: C.charcoal, lineHeight: 21, marginBottom: 6 },
  dueRow:       { flexDirection: 'row', alignItems: 'center', gap: 5 },
  dueTxt:       { fontSize: 12, fontWeight: '600' },
  detailBtn:    { padding: 4 },

  empty:      { alignItems: 'center', paddingTop: 70 },
  emptyTitle: { fontSize: 17, fontWeight: '700', color: C.charcoal, marginTop: 14 },
  emptyTxt:   { fontSize: 13, color: C.muted, marginTop: 4 },

  mHead: {
    flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center',
    paddingHorizontal: 18, paddingVertical: 14,
    borderBottomWidth: 1, borderBottomColor: C.border,
    backgroundColor: C.white,
  },
  mTitle:   { fontSize: 19, fontWeight: '800', color: C.deepGreen },
  closeBtn: {
    width: 34, height: 34, borderRadius: 10,
    backgroundColor: C.paleGreen, alignItems: 'center', justifyContent: 'center',
  },

  bookBanner: {
    flexDirection: 'row', gap: 14,
    backgroundColor: C.white, borderRadius: 18,
    padding: 16, marginBottom: 12,
    borderWidth: 1, borderColor: C.border,
    alignItems: 'flex-start',
  },
  coverImg: { width: 68, height: 96, borderRadius: 10, backgroundColor: C.lightGreen },
  coverPlaceholder: {
    width: 68, height: 96, borderRadius: 10,
    backgroundColor: C.lightGreen, alignItems: 'center', justifyContent: 'center',
  },
  mBookTitle:  { fontSize: 16, fontWeight: '800', color: C.charcoal, lineHeight: 22, marginBottom: 4, flex: 1 },
  mBookAuthor: { fontSize: 13, color: C.muted, marginBottom: 8 },
  catPill: {
    alignSelf: 'flex-start',
    backgroundColor: C.lightGreen, borderRadius: 99,
    paddingHorizontal: 10, paddingVertical: 4,
    borderWidth: 1, borderColor: C.border,
  },
  catTxt: { fontSize: 10, fontWeight: '700', color: C.midGreen },

  statusBanner: {
    flexDirection: 'row', alignItems: 'center', gap: 12,
    borderRadius: 14, padding: 14, marginBottom: 12, borderWidth: 1.5,
  },
  statusBannerTxt: { fontSize: 14, fontWeight: '800' },
  statusBannerSub: { fontSize: 11, color: C.muted, marginTop: 1 },
  statusChip:    { borderRadius: 99, paddingHorizontal: 10, paddingVertical: 5 },
  statusChipTxt: { fontSize: 11, fontWeight: '800' },

  infoCard: {
    backgroundColor: C.white, borderRadius: 18,
    padding: 16, marginBottom: 12,
    borderWidth: 1, borderColor: C.border,
  },
  infoCardTitle: {
    fontSize: 11, fontWeight: '800', color: C.muted,
    textTransform: 'uppercase', letterSpacing: 0.6, marginBottom: 6,
  },

  dr: {
    flexDirection: 'row', alignItems: 'flex-start', gap: 10,
    paddingVertical: 9, borderBottomWidth: 1, borderBottomColor: C.paleGreen,
  },
  drIcon: {
    width: 28, height: 28, borderRadius: 7,
    backgroundColor: C.lightGreen, alignItems: 'center', justifyContent: 'center',
    flexShrink: 0, marginTop: 2,
  },
  drLabel: { fontSize: 10, fontWeight: '700', color: C.muted, textTransform: 'uppercase', letterSpacing: 0.4, marginBottom: 2 },
  drVal:   { fontSize: 14, fontWeight: '600', color: C.charcoal },
  descBlock: { paddingTop: 10 },
  descTxt:   { fontSize: 13, color: C.muted, lineHeight: 19, marginTop: 4 },

  timeline: { paddingTop: 4 },
  tlDot: {
    width: 32, height: 32, borderRadius: 16,
    borderWidth: 2, alignItems: 'center', justifyContent: 'center',
  },
  tlLine:  { width: 2, flex: 1, minHeight: 16, marginTop: 2 },
  tlLabel: { fontSize: 13, fontWeight: '700' },
  tlDate:  { fontSize: 12, color: C.muted, marginTop: 2 },

  historySubtitle: {
    fontSize: 12, color: C.muted, marginBottom: 12,
    fontStyle: 'italic',
  },
  tableHeader: {
    flexDirection: 'row',
    backgroundColor: C.deepGreen,
    borderRadius: 10, paddingHorizontal: 10, paddingVertical: 8,
    marginBottom: 2,
  },
  thCell: { fontSize: 9, fontWeight: '800', color: C.white, textTransform: 'uppercase', letterSpacing: 0.4 },
  tableRow: {
    flexDirection: 'row',
    paddingHorizontal: 10, paddingVertical: 10,
    borderRadius: 8, marginBottom: 2,
    alignItems: 'center',
  },
  tableRowEven:    { backgroundColor: C.paleGreen },
  tableRowOdd:     { backgroundColor: C.white },
  tableRowCurrent: { backgroundColor: C.lightGreen, borderWidth: 1.5, borderColor: C.brightGreen },
  tdCell: { fontSize: 11, color: C.charcoal, fontWeight: '500', lineHeight: 15 },
  currentTag: { fontSize: 9, color: C.midGreen, fontWeight: '700', fontStyle: 'italic' },

  typePill: {
    borderRadius: 99, paddingHorizontal: 7, paddingVertical: 3,
    alignSelf: 'flex-start', borderWidth: 1,
  },
  typePillOut: { backgroundColor: '#fffbeb', borderColor: '#fde68a' },
  typePillIn:  { backgroundColor: C.lightGreen, borderColor: C.border },
  typePillTxt: { fontSize: 9, fontWeight: '800' },

  statusChipSmall:    { borderRadius: 99, paddingHorizontal: 7, paddingVertical: 3 },
  statusChipSmallTxt: { fontSize: 9, fontWeight: '800' },

  popupOverlay: {
    flex: 1, backgroundColor: 'rgba(0,0,0,0.45)',
    justifyContent: 'center', alignItems: 'center', padding: 24,
  },
  popupCard: {
    backgroundColor: C.white, borderRadius: 20, width: '100%',
    overflow: 'hidden',
    shadowColor: '#000', shadowOpacity: 0.2, shadowRadius: 20,
    shadowOffset: { width: 0, height: 8 }, elevation: 10,
  },
  popupHeader: {
    flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center',
    backgroundColor: C.deepGreen, paddingHorizontal: 16, paddingVertical: 14,
  },
  popupTitle:  { fontSize: 15, fontWeight: '800', color: C.white },
  popupClose:  {
    width: 28, height: 28, borderRadius: 8,
    backgroundColor: 'rgba(255,255,255,0.15)',
    alignItems: 'center', justifyContent: 'center',
  },
  popupRow: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between',
    paddingHorizontal: 16, paddingVertical: 12,
    borderBottomWidth: 1, borderBottomColor: C.paleGreen,
  },
  popupLabel: { fontSize: 12, fontWeight: '700', color: C.muted, flex: 1 },
  popupValue: { fontSize: 13, fontWeight: '600', color: C.charcoal, flex: 1.4, textAlign: 'right' },

  tableLegend: {
    flexDirection: 'row', gap: 16, marginTop: 10,
    paddingTop: 10, borderTopWidth: 1, borderTopColor: C.border,
  },
  legendItem: { flexDirection: 'row', alignItems: 'center', gap: 6 },
  legendDot:  { width: 10, height: 10, borderRadius: 5 },
  legendTxt:  { fontSize: 11, color: C.muted },
});