import React, { useState, useEffect } from 'react';
import {
  View,
  Text,
  TouchableOpacity,
  StyleSheet,
  ScrollView,
  ActivityIndicator,
} from 'react-native';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { RootStackParamList } from '../navigation/AppNavigator';
import api from '../api/client';

type Stats = {
  total_books: number;
  total_borrowers: number;
  active_circulation: number;
  overdue: number;
  categories_count: number;
  damage_reports: number;
  lost_reports: number;
  return_rate: number;
};

type ReportsScreenProps = {
  navigation: NativeStackNavigationProp<RootStackParamList, 'ReportsScreen'>;
};

export default function ReportsScreen({ navigation }: ReportsScreenProps) {
  const [stats, setStats] = useState<Stats | null>(null);
  const [loading, setLoading] = useState(true);

  const reports = [
    { key: 'unreturned', title: 'Unreturned Books', label: '📋 Unreturned Books' },
    { key: 'inventory', title: 'Inventory Reports', label: '📊 Inventory Reports' },
    { key: 'mostBorrowed', title: 'Most Borrowed Books', label: '🔥 Most Borrowed Books' },
    { key: 'borrowedList', title: 'List of Borrowed Books', label: '📚 List of Borrowed Books' },
    { key: 'overdueList', title: 'List of Overdue Books', label: '⚠️ List of Overdue Books' },
    { key: 'lostDamage', title: 'Lost and Damage Books', label: '💔 Lost and Damage Books' },
  ];

  useEffect(() => {
    fetchStats();
  }, []);

  const fetchStats = async () => {
    try {
      const res = await api.get('/staff/summary-stats');
      setStats(res.data);
    } catch (error) {
      console.error('Failed to fetch summary stats:', error);
      // Fallback to zeros
      setStats({
        total_books: 0,
        total_borrowers: 0,
        active_circulation: 0,
        overdue: 0,
        categories_count: 0,
        damage_reports: 0,
        lost_reports: 0,
        return_rate: 0,
      });
    } finally {
      setLoading(false);
    }
  };

  const StatCard = ({ label, value, subtext }: { label: string; value: number | string; subtext: string }) => (
    <View style={styles.statCard}>
      <Text style={styles.statValue}>{value}</Text>
      <Text style={styles.statLabel}>{label}</Text>
      <Text style={styles.statSubtext}>{subtext}</Text>
    </View>
  );

  if (loading) {
    return (
      <View style={styles.center}>
        <ActivityIndicator size="large" color="#1a7a42" />
        <Text style={{ marginTop: 10 }}>Loading library stats...</Text>
      </View>
    );
  }

  return (
    <ScrollView style={styles.container} showsVerticalScrollIndicator={false}>
      <Text style={styles.title}>Library Reports</Text>

      {/* 8‑stat grid */}
      <View style={styles.statsGrid}>
        <StatCard label="Total Books" value={stats?.total_books ?? 0} subtext="In the collection" />
        <StatCard label="Total Borrowers" value={stats?.total_borrowers ?? 0} subtext="Registered members" />
        <StatCard label="Active Circulation" value={stats?.active_circulation ?? 0} subtext="Currently borrowed" />
        <StatCard label="Overdue" value={stats?.overdue ?? 0} subtext="Need attention" />
        <StatCard label="Categories" value={stats?.categories_count ?? 0} subtext="Book categories" />
        <StatCard label="Damage Reports" value={stats?.damage_reports ?? 0} subtext="Pending review" />
        <StatCard label="Lost Reports" value={stats?.lost_reports ?? 0} subtext="Under investigation" />
        <StatCard label="Return Rate" value={`${stats?.return_rate ?? 0}%`} subtext="Books returned on time" />
      </View>

      {/* Detailed reports list */}
      <Text style={styles.sectionTitle}>Detailed Reports</Text>
      {reports.map((report) => (
        <TouchableOpacity
          key={report.key}
          style={styles.reportItem}
          onPress={() => navigation.navigate('ReportList', { reportType: report.key, title: report.title })}
        >
          <Text style={styles.reportText}>{report.label}</Text>
          <Text style={styles.chevron}>→</Text>
        </TouchableOpacity>
      ))}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    padding: 20,
    backgroundColor: '#f8fafc',
  },
  title: {
    fontSize: 28,
    fontWeight: 'bold',
    marginBottom: 20,
    textAlign: 'center',
    color: '#1c2b22',
  },
  statsGrid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    justifyContent: 'space-between',
    marginBottom: 24,
  },
  statCard: {
    width: '48%',
    backgroundColor: '#fff',
    borderRadius: 16,
    padding: 16,
    marginBottom: 12,
    shadowColor: '#000',
    shadowOpacity: 0.05,
    shadowRadius: 6,
    elevation: 2,
    borderWidth: 1,
    borderColor: '#e2e8f0',
  },
  statValue: {
    fontSize: 28,
    fontWeight: '800',
    color: '#1a7a42',
  },
  statLabel: {
    fontSize: 14,
    fontWeight: '600',
    color: '#1c2b22',
    marginTop: 4,
  },
  statSubtext: {
    fontSize: 11,
    color: '#5a7265',
    marginTop: 2,
  },
  sectionTitle: {
    fontSize: 20,
    fontWeight: '700',
    color: '#1c2b22',
    marginTop: 8,
    marginBottom: 16,
  },
  reportItem: {
    backgroundColor: '#fff',
    paddingVertical: 16,
    paddingHorizontal: 16,
    borderRadius: 12,
    marginBottom: 12,
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    shadowColor: '#000',
    shadowOpacity: 0.05,
    shadowRadius: 4,
    elevation: 2,
  },
  reportText: {
    fontSize: 16,
    color: '#0f172a',
    fontWeight: '500',
  },
  chevron: {
    fontSize: 18,
    color: '#94a3b8',
  },
  center: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
  },
});