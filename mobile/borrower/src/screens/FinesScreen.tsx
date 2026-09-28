import React, { useState, useEffect } from 'react';
import {
  View, Text, StyleSheet, FlatList, ActivityIndicator,
  StatusBar, TouchableOpacity, RefreshControl,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import api from '../api/client';

const C = {
  deepGreen: '#0f4c2a',
  midGreen: '#1a7a42',
  lightGreen: '#dcfce7',
  paleGreen: '#f0fdf4',
  charcoal: '#1c2b22',
  muted: '#5a7265',
  border: '#c6e8d4',
  white: '#ffffff',
  bg: '#f4fbf6',
  red: '#ef4444',
};

type Fine = {
  id: number;
  book_title: string;
  days_overdue: number;
  amount: number;
  due_date: string;
  status: 'unpaid' | 'paid';
};

export default function FinesScreen({ navigation }: any) {
  const [fines, setFines] = useState<Fine[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  useEffect(() => { fetchFines(); }, []);

  const fetchFines = async () => {
    try {
      const res = await api.get('/borrower/fines');
      setFines(res.data);
    } catch (err) {
      console.error(err);
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  };

  const onRefresh = () => {
    setRefreshing(true);
    fetchFines();
  };

  const totalUnpaid = fines
    .filter(f => f.status === 'unpaid')
    .reduce((sum, f) => sum + Number(f.amount), 0);

  if (loading) {
    return (
      <View style={s.centered}>
        <ActivityIndicator size="large" color={C.midGreen} />
      </View>
    );
  }

  return (
    <SafeAreaView style={{ flex: 1, backgroundColor: C.deepGreen }} edges={['top']}>
      <StatusBar barStyle="light-content" backgroundColor={C.deepGreen} />

      {/* Header */}
      <View style={s.header}>
        <TouchableOpacity onPress={() => navigation.goBack()} style={s.backBtn}>
          <Ionicons name="arrow-back" size={22} color={C.white} />
        </TouchableOpacity>
        <Text style={s.headerTitle}>My Fines</Text>
        <View style={{ width: 40 }} />
      </View>

      <View style={{ flex: 1, backgroundColor: C.bg }}>
        {/* Summary Card */}
        <View style={s.summaryCard}>
          <View style={s.summaryIcon}>
            <Ionicons name="cash" size={28} color={C.white} />
          </View>
          <Text style={s.summaryLabel}>Total Outstanding</Text>
          <Text style={s.summaryAmount}>₱{totalUnpaid.toFixed(2)}</Text>
          <Text style={s.summarySub}>
            {fines.length === 0
              ? 'You have no fines on record.'
              : `${fines.filter(f => f.status === 'unpaid').length} unpaid fine(s)`}
          </Text>
        </View>

        {/* Fines List */}
        <FlatList
          data={fines}
          keyExtractor={item => item.id.toString()}
          contentContainerStyle={{ padding: 14, paddingBottom: 40 }}
          refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} />}
          renderItem={({ item }) => (
            <View style={s.fineCard}>
              <View style={{ flex: 1 }}>
                <Text style={s.fineBook} numberOfLines={2}>{item.book_title}</Text>
                <Text style={s.fineMeta}>
                  {item.days_overdue} day(s) overdue · Due {new Date(item.due_date).toLocaleDateString()}
                </Text>
              </View>
              <View style={{ alignItems: 'flex-end' }}>
                <Text style={[s.fineAmount, item.status === 'unpaid' && { color: C.red }]}>
                  ₱{Number(item.amount).toFixed(2)}
                </Text>
                <View style={[
                  s.statusBadge,
                  item.status === 'paid' ? s.statusPaid : s.statusUnpaid,
                ]}>
                  <Text style={[
                    s.statusTxt,
                    item.status === 'paid' ? { color: C.midGreen } : { color: C.red },
                  ]}>
                    {item.status === 'paid' ? 'Paid' : 'Unpaid'}
                  </Text>
                </View>
              </View>
            </View>
          )}
          ListEmptyComponent={
            <View style={s.empty}>
              <Ionicons name="checkmark-circle-outline" size={52} color={C.border} />
              <Text style={s.emptyTitle}>No fines</Text>
              <Text style={s.emptyTxt}>Keep returning books on time!</Text>
            </View>
          }
        />
      </View>
    </SafeAreaView>
  );
}

const s = StyleSheet.create({
  centered: { flex: 1, justifyContent: 'center', alignItems: 'center', backgroundColor: C.bg },
  header: {
    backgroundColor: C.deepGreen,
    paddingHorizontal: 16, paddingTop: 12, paddingBottom: 16,
    flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between',
  },
  backBtn: {
    width: 40, height: 40, borderRadius: 20,
    alignItems: 'center', justifyContent: 'center',
    backgroundColor: 'rgba(255,255,255,0.15)',
  },
  headerTitle: { fontSize: 20, fontWeight: '800', color: C.white },

  summaryCard: {
    backgroundColor: C.white,
    borderRadius: 20,
    padding: 20,
    margin: 14,
    alignItems: 'center',
    borderWidth: 1.5,
    borderColor: C.border,
    shadowColor: C.deepGreen, shadowOpacity: 0.08,
    shadowRadius: 10, shadowOffset: { width: 0, height: 4 }, elevation: 3,
  },
  summaryIcon: {
    width: 56, height: 56, borderRadius: 28,
    backgroundColor: C.midGreen,
    alignItems: 'center', justifyContent: 'center',
    marginBottom: 10,
  },
  summaryLabel: {
    fontSize: 11, fontWeight: '800', color: C.muted,
    textTransform: 'uppercase', letterSpacing: 0.6,
  },
  summaryAmount: {
    fontSize: 30, fontWeight: '800', color: C.deepGreen,
    marginTop: 4,
  },
  summarySub: {
    fontSize: 12, color: C.muted, marginTop: 4,
  },

  fineCard: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: C.white,
    borderRadius: 14,
    padding: 14,
    marginBottom: 10,
    borderWidth: 1,
    borderColor: C.border,
  },
  fineBook: { fontSize: 14, fontWeight: '700', color: C.charcoal, marginBottom: 4 },
  fineMeta: { fontSize: 11, color: C.muted },
  fineAmount: { fontSize: 15, fontWeight: '800', color: C.deepGreen, marginBottom: 4 },
  statusBadge: {
    borderRadius: 99, paddingHorizontal: 10, paddingVertical: 3,
    borderWidth: 1,
  },
  statusPaid: { backgroundColor: C.lightGreen, borderColor: C.border },
  statusUnpaid: { backgroundColor: '#fee2e2', borderColor: '#fecaca' },
  statusTxt: { fontSize: 10, fontWeight: '800' },

  empty: { alignItems: 'center', paddingTop: 60 },
  emptyTitle: { fontSize: 17, fontWeight: '700', color: C.charcoal, marginTop: 12 },
  emptyTxt: { fontSize: 13, color: C.muted, marginTop: 4 },
});