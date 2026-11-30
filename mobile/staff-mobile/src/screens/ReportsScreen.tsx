
import React, { useState, useEffect } from 'react';
import {
  View,
  Text,
  TouchableOpacity,
  StyleSheet,
  ScrollView,
  ActivityIndicator,
  SafeAreaView,
  StatusBar,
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

  const StatCard = ({
    label,
    value,
    subtext,
  }: {
    label: string;
    value: number | string;
    subtext: string;
  }) => (
    <View style={styles.statCard}>
      <Text style={styles.statValue}>{value}</Text>
      <Text style={styles.statLabel}>{label}</Text>
      <Text style={styles.statSubtext}>{subtext}</Text>
    </View>
  );

  if (loading) {
    return (
      <SafeAreaView style={styles.loadingContainer}>
        <StatusBar barStyle="dark-content" backgroundColor="#f8fafc" />
        <ActivityIndicator size="large" color="#1a7a42" />
        <Text style={styles.loadingText}>Loading library stats...</Text>
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView style={styles.safeArea}>
      <StatusBar barStyle="dark-content" backgroundColor="#f8fafc" />

      <ScrollView
        style={styles.container}
        contentContainerStyle={styles.contentContainer}
        showsVerticalScrollIndicator={false}
      >
        {/* Page Header */}
        <View style={styles.header}>
          <Text style={styles.title}>Library Reports</Text>
          <Text style={styles.subtitle}>
            Overview of library activities and statistics
          </Text>
        </View>

        {/* Statistics */}
        <Text style={styles.sectionTitle}>Library Overview</Text>

        <View style={styles.statsGrid}>
          <StatCard label="Total Books" value={stats?.total_books ?? 0} subtext="In the collection" />
          <StatCard label="Total Borrowers" value={stats?.total_borrowers ?? 0} subtext="Registered members" />
          <StatCard label="Active Transaction" value={stats?.active_circulation ?? 0} subtext="Currently borrowed" />
          <StatCard label="Overdue" value={stats?.overdue ?? 0} subtext="Need attention" />
          <StatCard label="Categories" value={stats?.categories_count ?? 0} subtext="Book categories" />
          <StatCard label="Damage Reports" value={stats?.damage_reports ?? 0} subtext="Pending review" />
          <StatCard label="Lost Reports" value={stats?.lost_reports ?? 0} subtext="Under investigation" />
          <StatCard label="Return Rate" value={`${stats?.return_rate ?? 0}%`} subtext="Books returned on time" />
        </View>

        {/* Detailed Reports */}
        <View style={styles.sectionHeader}>
          <View>
            <Text style={styles.sectionTitle}>Detailed Reports</Text>
            <Text style={styles.sectionSubtitle}>
              Select a report to view more details
            </Text>
          </View>
        </View>

        {reports.map((report) => (
          <TouchableOpacity
            key={report.key}
            style={styles.reportItem}
            activeOpacity={0.75}
            onPress={() =>
              navigation.navigate('ReportList', {
                reportType: report.key,
                title: report.title,
              })
            }
          >
            <View style={styles.reportLeft}>
              <Text style={styles.reportText}>{report.label}</Text>
            </View>
            <Text style={styles.chevron}>›</Text>
          </TouchableOpacity>
        ))}
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safeArea: {
    flex: 1,
    backgroundColor: '#f8fafc',
  },
  container: {
    flex: 1,
  },
  contentContainer: {
    paddingHorizontal: 18,
    paddingTop: 20,
    paddingBottom: 35,
  },
  header: {
    marginBottom: 26,
    paddingTop: 8,
  },
  title: {
    fontSize: 28,
    fontWeight: '800',
    color: '#1c2b22',
    textAlign: 'left',
  },
  subtitle: {
    fontSize: 13,
    color: '#64748b',
    marginTop: 6,
  },
  sectionHeader: {
    marginTop: 8,
    marginBottom: 14,
  },
  sectionTitle: {
    fontSize: 19,
    fontWeight: '800',
    color: '#1c2b22',
    marginBottom: 5,
  },
  sectionSubtitle: {
    fontSize: 12,
    color: '#64748b',
  },
  statsGrid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    justifyContent: 'space-between',
    marginBottom: 25,
  },
  statCard: {
    width: '48.5%',
    backgroundColor: '#fff',
    borderRadius: 15,
    padding: 15,
    marginBottom: 12,
    minHeight: 120,
    justifyContent: 'center',
    shadowColor: '#000',
    shadowOpacity: 0.04,
    shadowRadius: 5,
    elevation: 2,
    borderWidth: 1,
    borderColor: '#e2e8f0',
  },
  statValue: {
    fontSize: 27,
    fontWeight: '800',
    color: '#1a7a42',
  },
  statLabel: {
    fontSize: 13,
    fontWeight: '700',
    color: '#1c2b22',
    marginTop: 5,
  },
  statSubtext: {
    fontSize: 10,
    color: '#64748b',
    marginTop: 3,
  },
  reportItem: {
    backgroundColor: '#fff',
    paddingVertical: 17,
    paddingHorizontal: 16,
    borderRadius: 13,
    marginBottom: 11,
    minHeight: 58,
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    borderWidth: 1,
    borderColor: '#e2e8f0',
    shadowColor: '#000',
    shadowOpacity: 0.03,
    shadowRadius: 4,
    elevation: 1,
  },
  reportLeft: {
    flex: 1,
    paddingRight: 10,
  },
  reportText: {
    fontSize: 14,
    color: '#1c2b22',
    fontWeight: '600',
  },
  chevron: {
    fontSize: 25,
    color: '#94a3b8',
    fontWeight: '500',
  },
  loadingContainer: {
    flex: 1,
    backgroundColor: '#f8fafc',
    justifyContent: 'center',
    alignItems: 'center',
  },
  loadingText: {
    marginTop: 10,
    color: '#64748b',
    fontSize: 13,
  },
});
