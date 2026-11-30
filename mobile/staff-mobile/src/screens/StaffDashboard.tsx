import React, { useState, useEffect } from 'react';
import {
  View, Text, StyleSheet, TouchableOpacity, ActivityIndicator,
  ScrollView, StatusBar, Image, Modal, TextInput,
  RefreshControl,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import * as SecureStore from 'expo-secure-store';
import { RootStackParamList } from '../navigation/AppNavigator';
import { Staff } from '../types';
import api from '../api/client';
import { Ionicons } from '@expo/vector-icons';
// import Logo from '../../assets/icon.png'

type ActiveBook = {
  id: number; title: string; barcode: string;
  status: 'borrowed' | 'overdue'; borrower_name: string;
};
type DashboardStats = {
  borrowed: number; returned_today: number; overdue: number; damage: number;
};

type NotificationType =
  | 'overdue'
  | 'return'
  | 'damage'
  | 'info'
  | 'manual_borrow_approved'
  | 'manual_borrow_rejected';

type Notification = {
  id: number;
  type: NotificationType;
  title: string;
  message: string;
  created_at: string;
  read: boolean;
  data?: any;
};

type Props = { navigation: NativeStackNavigationProp<RootStackParamList> };

const C = {
  deepGreen:   '#0f4c2a',
  midGreen:    '#1a7a42',
  brightGreen: '#22c55e',
  lightGreen:  '#dcfce7',
  paleGreen:   '#f0fdf4',
  charcoal:    '#1c2b22',
  muted:       '#5a7265',
  slateLight:  '#94a3b8',
  border:      '#c6e8d4',
  white:       '#ffffff',
  bg:          '#f4fbf6',
  red:         '#ef4444',
  redLight:    '#fff5f5',
  amber:       '#f59e0b',
  amberLight:  '#fffbeb',
  blue:        '#3b82f6',
  blueLight:   '#eff6ff',
  purple:      '#8b5cf6',
  purpleLight: '#ede9fe',
} as const;

function greeting() {
  const h = new Date().getHours();
  if (h < 12) return 'Good morning';
  if (h < 17) return 'Good afternoon';
  return 'Good evening';
}

function timeAgo(date: string) {
  const diff = Date.now() - new Date(date).getTime();
  const mins = Math.floor(diff / 60000);
  if (mins < 1) return 'Just now';
  if (mins < 60) return `${mins}m ago`;
  const hrs = Math.floor(mins / 60);
  if (hrs < 24) return `${hrs}h ago`;
  const days = Math.floor(hrs / 24);
  if (days < 7) return `${days}d ago`;
  return new Date(date).toLocaleDateString();
}

function StatCard({ label, value, icon, iconColor, iconBg, loading, accent }: any) {
  return (
    <View style={[s.statCard, { borderTopColor: accent, borderTopWidth: 3 }]}>
      <View style={s.statTop}>
        <View style={[s.statIconWrap, { backgroundColor: iconBg }]}>
          <Ionicons name={icon} size={18} color={iconColor} />
        </View>
        {loading
          ? <ActivityIndicator size="small" color={C.midGreen} />
          : <Text style={[s.statNum, { color: accent }]}>{value}</Text>}
      </View>
      <Text style={s.statLbl}>{label}</Text>
      <View style={s.sparkline}>
        {[3,6,4,8,5,9,7].map((h, i) => (
          <View key={i} style={[s.sparkBar, { height: h * 2, backgroundColor: accent, opacity: 0.15 + i * 0.1 }]} />
        ))}
      </View>
    </View>
  );
}

function NotificationModal({
  visible,
  notifications,
  loading,
  onClose,
  onMarkAllRead,
  onMarkRead,
  onRefresh,
}: {
  visible: boolean;
  notifications: Notification[];
  loading: boolean;
  onClose: () => void;
  onMarkAllRead: () => void;
  onMarkRead: (id: number) => void;
  onRefresh: () => void;
}) {
  const unread = notifications.filter(n => !n.read).length;

  const notifIcon: Record<NotificationType, any> = {
    overdue:                'alarm-outline',
    return:                 'checkmark-circle-outline',
    damage:                 'warning-outline',
    info:                   'information-circle-outline',
    manual_borrow_approved: 'checkmark-circle-outline',
    manual_borrow_rejected: 'close-circle-outline',
  };
  const notifColor: Record<NotificationType, string> = {
    overdue:                C.red,
    return:                 C.midGreen,
    damage:                 C.amber,
    info:                   C.blue,
    manual_borrow_approved: C.midGreen,
    manual_borrow_rejected: C.red,
  };
  const notifBg: Record<NotificationType, string> = {
    overdue:                C.redLight,
    return:                 C.lightGreen,
    damage:                 C.amberLight,
    info:                   C.blueLight,
    manual_borrow_approved: C.lightGreen,
    manual_borrow_rejected: C.redLight,
  };

  return (
    <Modal visible={visible} animationType="slide" transparent onRequestClose={onClose}>
      <View style={s.modalOverlay}>
        {/* Sheet container — fixed height, flex column */}
        <View style={s.notifSheet}>

          {/* ── Header ── */}
          <View style={s.modalHead}>
            <View style={s.modalHeadLeft}>
              <View style={[s.modalAvatarWrap, { backgroundColor: C.blueLight }]}>
                <Ionicons name="notifications" size={22} color={C.blue} />
              </View>
              <View>
                <Text style={s.modalName}>Notifications</Text>
                <Text style={s.modalRole}>{unread} unread</Text>
              </View>
            </View>
            <TouchableOpacity onPress={onClose} style={s.modalCloseBtn}>      
              <Ionicons name="close" size={20} color={C.muted} />
            </TouchableOpacity>
          </View>

          {/* ── Mark all read ── */}
          {unread > 0 && (
            <TouchableOpacity onPress={onMarkAllRead} style={s.markAllBtn}>
              <Ionicons name="checkmark-done-outline" size={13} color={C.midGreen} />
              <Text style={s.markAllTxt}>Mark all as read</Text>
            </TouchableOpacity>
          )}

          {/* ── Scrollable list — flex:1 so it fills remaining space ── */}
          <ScrollView
            style={{ flex: 1 }}
            contentContainerStyle={{ flexGrow: 1 }}
            showsVerticalScrollIndicator={false}
            refreshControl={
              <RefreshControl refreshing={loading} onRefresh={onRefresh} tintColor={C.midGreen} />
            }
          >
            {loading && notifications.length === 0 ? (
              <View style={s.notifLoadingWrap}>
                <ActivityIndicator size="large" color={C.midGreen} />
                <Text style={s.notifLoadingTxt}>Loading notifications…</Text>
              </View>
            ) : notifications.length === 0 ? (
              <View style={s.emptyWrap}>
                <View style={[s.emptyIconWrap, { backgroundColor: C.blueLight }]}>
                  <Ionicons name="notifications-off-outline" size={26} color={C.blue} />
                </View>
                <Text style={s.emptyTitle}>No notifications</Text>
                <Text style={s.emptySub}>You're all caught up!</Text>
              </View>
            ) : (
              notifications.map((n) => (
                <TouchableOpacity
                  key={n.id}
                  onPress={() => onMarkRead(n.id)}
                  activeOpacity={0.75}
                  style={[s.notifRow, !n.read && s.notifRowUnread]}
                >
                  {/* Coloured icon */}
                  <View style={[s.notifIconWrap, { backgroundColor: notifBg[n.type] ?? C.bg }]}>
                    <Ionicons
                      name={notifIcon[n.type] ?? 'information-circle-outline'}
                      size={18}
                      color={notifColor[n.type] ?? C.muted}
                    />
                  </View>

                  {/* Text block */}
                  <View style={{ flex: 1 }}>
                    <View style={s.notifTopRow}>
                      <Text style={s.notifTitle} numberOfLines={1}>{n.title}</Text>
                      {!n.read && <View style={s.unreadDot} />}
                    </View>
                    {/* Full message — no numberOfLines limit */}
                    <Text style={s.notifMsg}>{n.message}</Text>
                    <Text style={s.notifTime}>{timeAgo(n.created_at)}</Text>
                  </View>
                </TouchableOpacity>
              ))
            )}
            <View style={{ height: 32 }} />
          </ScrollView>
        </View>
      </View>
    </Modal>
  );
}

function ProfileModal({
  visible, staff, onClose, onLogout, onChangePassword,
}: {
  visible: boolean; staff: Staff | null; onClose: () => void; onLogout: () => void; onChangePassword: () => void;
}) {
  if (!staff) return null;
  const initial = staff.name?.charAt(0)?.toUpperCase() ?? 'S';

  const InfoRow = ({ icon, label, value }: any) => (
    <View style={s.profileRow}>
      <View style={s.profileRowIcon}>
        <Ionicons name={icon} size={14} color={C.midGreen} />
      </View>
      <View style={{ flex: 1 }}>
        <Text style={s.profileRowLbl}>{label}</Text>
        <Text style={s.profileRowVal}>{value || '—'}</Text>
      </View>
    </View>
  );

  return (
    <Modal visible={visible} animationType="slide" transparent onRequestClose={onClose}>
      <View style={s.modalOverlay}>
        <View style={[s.modalBox, { maxHeight: '85%' }]}>
          <View style={s.modalHead}>
            <View style={s.modalHeadLeft}>
              <View style={s.modalAvatarWrap}>
                <Text style={s.modalAvatarTxt}>{initial}</Text>
              </View>
              <View>
                <Text style={s.modalName} numberOfLines={1}>{staff.name}</Text>
                <Text style={s.modalRole}>Library Staff</Text>
              </View>
            </View>
            <TouchableOpacity onPress={onClose} style={s.modalCloseBtn}>
              <Ionicons name="close" size={20} color={C.muted} />
            </TouchableOpacity>
          </View>

          <ScrollView showsVerticalScrollIndicator={false}>
            <View style={s.profileAvatarSection}>
              <View style={s.profileAvatarLg}>
                <Text style={s.profileAvatarLgTxt}>{initial}</Text>
              </View>
              <Text style={s.profileAvatarName}>{staff.name}</Text>
              <View style={s.staffBadge}>
                <View style={s.staffDotGreen} />
                <Text style={s.staffBadgeTxtDark}>Library Staff · Active</Text>
              </View>
            </View>

            <View style={s.profileSection}>
              <Text style={s.profileSectionLbl}>Account Information</Text>
              <View style={s.profileCard}>
                <InfoRow icon="person-outline"           label="Full Name" value={staff.name} />
                <View style={s.profileDivider} />
                <InfoRow icon="mail-outline"             label="Email"     value={(staff as any).email} />
                <View style={s.profileDivider} />
                <InfoRow icon="card-outline" label="Staff ID" value={(staff as any).id_number || (staff as any).id} />
                <View style={s.profileDivider} />
                {/* <InfoRow icon="business-outline"         label="Branch"    value={(staff as any).branch || 'Main Library'} />
                <View style={s.profileDivider} /> */}
                <InfoRow icon="shield-checkmark-outline" label="Role"      value="Library Staff" />
              </View>
            </View>

            <View style={s.profileSection}>
              <Text style={s.profileSectionLbl}>Account Actions</Text>
              <View style={s.profileCard}>
                
                {/* ✅ UPDATED BUTTON HERE */}
                <TouchableOpacity style={s.profileAction} onPress={onChangePassword}>
                  <Ionicons name="key-outline" size={16} color={C.midGreen} />
                  <Text style={[s.profileActionTxt, { color: C.charcoal, flex: 1 }]}>Change Password</Text>
                  <Ionicons name="chevron-forward" size={14} color={C.muted} />
                </TouchableOpacity>
                
                <View style={s.profileDivider} />
                <TouchableOpacity style={s.profileAction}>
                  <Ionicons name="settings-outline" size={16} color={C.midGreen} />
                  <Text style={[s.profileActionTxt, { color: C.charcoal, flex: 1 }]}>Preferences</Text>
                  <Ionicons name="chevron-forward" size={14} color={C.muted} />
                </TouchableOpacity>
              </View>
            </View>

            <View style={{ paddingHorizontal: 20, paddingBottom: 8 }}>
              <TouchableOpacity style={s.logoutBtn} onPress={onLogout}>
                <Ionicons name="log-out-outline" size={18} color={C.red} />
                <Text style={s.logoutTxt}>Sign Out</Text>
              </TouchableOpacity>
            </View>
            <View style={{ height: 20 }} />
          </ScrollView>
        </View>
      </View>
    </Modal>
  );
}

// ── NEW: CHANGE PASSWORD MODAL ──
function ChangePasswordModal({
  visible, onClose, onSubmit, loading, error, success
}: {
  visible: boolean; onClose: () => void; onSubmit: (current: string, newPass: string) => void;
  loading: boolean; error: string; success: boolean;
}) {
  const [current, setCurrent] = useState('');
  const [newPass, setNewPass] = useState('');
  const [confirm, setConfirm] = useState('');
  const [localError, setLocalError] = useState('');

  // States for Show/Hide Password
  const [showCurrent, setShowCurrent] = useState(false);
  const [showNew, setShowNew] = useState(false);
  const [showConfirm, setShowConfirm] = useState(false);

  const handleSubmit = () => {
    setLocalError('');
    if (!current || !newPass || !confirm) return setLocalError('Please fill in all fields.');
    if (newPass !== confirm) return setLocalError('New passwords do not match.');
    if (newPass.length < 6) return setLocalError('Password must be at least 6 characters.');
    
    onSubmit(current, newPass);
  };

  const clearAndClose = () => {
    setCurrent('');
    setNewPass('');
    setConfirm('');
    setLocalError('');
    // Reset show/hide states on close
    setShowCurrent(false);
    setShowNew(false);
    setShowConfirm(false);
    onClose();
  };

  return (
    <Modal visible={visible} animationType="fade" transparent onRequestClose={clearAndClose}>
      <View style={[s.modalOverlay, { justifyContent: 'center' }]}>
        <View style={[s.modalBox, { width: '90%', alignSelf: 'center', borderRadius: 24, maxHeight: '85%' }]}>
          
          <View style={s.modalHead}>
            <View style={s.modalHeadLeft}>
              <View style={[s.modalAvatarWrap, { backgroundColor: C.amberLight }]}>
                <Ionicons name="key" size={22} color={C.amber} />
              </View>
              <View>
                <Text style={s.modalName}>Change Password</Text>
                <Text style={s.modalRole}>Update your login credentials</Text>
              </View>
            </View>
            <TouchableOpacity onPress={clearAndClose} style={s.modalCloseBtn}>
              <Ionicons name="close" size={20} color={C.muted} />
            </TouchableOpacity>
          </View>

          <ScrollView contentContainerStyle={{ padding: 20 }}>
            {success ? (
              <View style={{ backgroundColor: C.lightGreen, padding: 20, borderRadius: 12, alignItems: 'center' }}>
                <Ionicons name="checkmark-circle" size={40} color={C.midGreen} />
                <Text style={{ color: C.midGreen, fontSize: 15, fontWeight: '700', marginTop: 10, textAlign: 'center' }}>
                  Password Changed Successfully!
                </Text>
              </View>
            ) : (
              <>
                {(error || localError) ? (
                  <View style={{ backgroundColor: C.redLight, padding: 12, borderRadius: 8, marginBottom: 16 }}>
                    <Text style={{ color: C.red, fontSize: 12, fontWeight: '600', textAlign: 'center' }}>
                      {localError || error}
                    </Text>
                  </View>
                ) : null}

                {/* CURRENT PASSWORD */}
                <Text style={s.profileSectionLbl}>Current Password</Text>
                <View style={[s.searchBar, { marginBottom: 16, paddingVertical: 0 }]}>
                  <TextInput
                    style={{ flex: 1, paddingVertical: 12, fontSize: 13, color: C.charcoal }}
                    placeholder="Enter current password"
                    placeholderTextColor={C.muted}
                    secureTextEntry={!showCurrent}
                    value={current}
                    onChangeText={setCurrent}
                  />
                  <TouchableOpacity onPress={() => setShowCurrent(!showCurrent)} style={{ padding: 8 }}>
                    <Ionicons name={showCurrent ? 'eye-off-outline' : 'eye-outline'} size={20} color={C.muted} />
                  </TouchableOpacity>
                </View>

                {/* NEW PASSWORD */}
                <Text style={s.profileSectionLbl}>New Password</Text>
                <View style={[s.searchBar, { marginBottom: 16, paddingVertical: 0 }]}>
                  <TextInput
                    style={{ flex: 1, paddingVertical: 12, fontSize: 13, color: C.charcoal }}
                    placeholder="Enter new password"
                    placeholderTextColor={C.muted}
                    secureTextEntry={!showNew}
                    value={newPass}
                    onChangeText={setNewPass}
                  />
                  <TouchableOpacity onPress={() => setShowNew(!showNew)} style={{ padding: 8 }}>
                    <Ionicons name={showNew ? 'eye-off-outline' : 'eye-outline'} size={20} color={C.muted} />
                  </TouchableOpacity>
                </View>

                {/* CONFIRM NEW PASSWORD */}
                <Text style={s.profileSectionLbl}>Confirm New Password</Text>
                <View style={[s.searchBar, { marginBottom: 24, paddingVertical: 0 }]}>
                  <TextInput
                    style={{ flex: 1, paddingVertical: 12, fontSize: 13, color: C.charcoal }}
                    placeholder="Confirm new password"
                    placeholderTextColor={C.muted}
                    secureTextEntry={!showConfirm}
                    value={confirm}
                    onChangeText={setConfirm}
                  />
                  <TouchableOpacity onPress={() => setShowConfirm(!showConfirm)} style={{ padding: 8 }}>
                    <Ionicons name={showConfirm ? 'eye-off-outline' : 'eye-outline'} size={20} color={C.muted} />
                  </TouchableOpacity>
                </View>

                <TouchableOpacity 
                  style={{ backgroundColor: C.midGreen, paddingVertical: 14, borderRadius: 12, alignItems: 'center' }} 
                  onPress={handleSubmit}
                  disabled={loading}
                >
                  {loading ? <ActivityIndicator color="#fff" /> : <Text style={{ color: '#fff', fontWeight: '800', fontSize: 14 }}>Update Password</Text>}
                </TouchableOpacity>
              </>
            )}
          </ScrollView>
        </View>
      </View>
    </Modal>
  );
}

export default function StaffDashboard({ navigation }: Props) {
  const [staff,         setStaff]         = useState<Staff | null>(null);
  const [logoUrl, setLogoUrl] = useState<string | null>(null);
  const [activeBooks,   setActiveBooks]   = useState<ActiveBook[]>([]);
  const [loadingBooks,  setLoadingBooks]  = useState(false);
  const [stats,         setStats]         = useState<DashboardStats>({ borrowed: 0, returned_today: 0, overdue: 0, damage: 0 });
  const [loadingStats,  setLoadingStats]  = useState(false);
  const [showProfile,   setShowProfile]   = useState(false);
  const [showNotifs,    setShowNotifs]    = useState(false);
  const [searchText,    setSearchText]    = useState('');

  const [notifications, setNotifications] = useState<Notification[]>([]);
  const [loadingNotifs, setLoadingNotifs] = useState(false);

    // Password State
  const [showChangePassword, setShowChangePassword] = useState(false);
  const [passwordLoading, setPasswordLoading] = useState(false);
  const [passwordError, setPasswordError] = useState('');
  const [passwordSuccess, setPasswordSuccess] = useState(false);

  const unreadCount = notifications.filter(n => !n.read).length;

  const fetchNotifications = async (showLoading = true) => {
    if (showLoading) setLoadingNotifs(true);
    try {
      const res = await api.get('/staff/notifications');
      let data = res.data.data || res.data || [];
      data = data.map((item: any) => ({
        ...item,
        read: item.is_read === 1 || item.is_read === true,
      }));
      setNotifications(data);
    } catch (e) {
      console.error('Failed to fetch notifications:', e);
    } finally {
      if (showLoading) setLoadingNotifs(false);
    }
  };

  const markNotificationRead = async (id: number) => {
    try {
      await api.put(`/staff/notifications/${id}/read`);
      setNotifications(prev =>
        prev.map(n => n.id === id ? { ...n, read: true } : n)
      );
    } catch (e) {
      console.error('Failed to mark as read:', e);
    }
  };

  const markAllRead = async () => {
    try {
      await api.put('/staff/notifications/read-all');
      setNotifications(prev => prev.map(n => ({ ...n, read: true })));
    } catch (e) {
      console.error('Failed to mark all as read:', e);
    }
  };

  const loadStaff = async () => {
    const d = await SecureStore.getItemAsync('staff_data');
    if (d) setStaff(JSON.parse(d));
  };

  // ================= FETCH APP SETTINGS =================
  const fetchAppSettings = async () => {
    try {
      const res = await api.get('/app-settings');
      setLogoUrl(res.data.logo_url || null);
    } catch (error) {
      console.log('Failed to fetch app logo:', error);
      setLogoUrl(null);
    }
  };

  const fetchBooks = async () => {
    setLoadingBooks(true);
    try { const r = await api.get('/staff/active-borrowings'); setActiveBooks(r.data ?? []); }
    catch (e) { console.error(e); }
    finally { setLoadingBooks(false); }
  };

  const fetchStats = async () => {
    setLoadingStats(true);
    try { const r = await api.get('/staff/dashboard-stats'); setStats(r.data); }
    catch (e) { console.error(e); }
    finally { setLoadingStats(false); }
  };

  const refreshAll = () => {
    fetchBooks();
    fetchStats();
    fetchNotifications(false);
    fetchAppSettings();
  };

  useEffect(() => {
    const unsubscribe = navigation.addListener('focus', refreshAll);
    return unsubscribe;
  }, [navigation]);

  useEffect(() => {
    loadStaff();
    refreshAll();
    fetchNotifications(true);
    fetchAppSettings();
  }, []);

const handleLogout = async () => {
  await SecureStore.deleteItemAsync('staff_data');
  await SecureStore.deleteItemAsync('staff_token');
  navigation.reset({ index: 0, routes: [{ name: 'Login' as any }] });
};

  const handlePasswordSubmit = async (currentPassword: string, newPassword: string) => {
    setPasswordError('');
    setPasswordSuccess(false);
    setPasswordLoading(true);

    try {
      // ⚠️ CHANGE THIS URL to match your backend route!
      await api.put('/staff/change-password', {
        current_password: currentPassword,
        new_password: newPassword,
        new_password_confirmation: newPassword,
      });

      setPasswordSuccess(true);
      
      setTimeout(() => {
        setShowChangePassword(false);
        setPasswordSuccess(false);
      }, 2000);

    } catch (error: any) {
      const message = error.response?.data?.message || error.response?.data?.errors?.current_password?.[0] || 'Failed to change password.';
      setPasswordError(message);
    } finally {
      setPasswordLoading(false);
    }
  };

  if (!staff) {
    return (
      <View style={[s.fill, s.center]}>
        <ActivityIndicator size="large" color={C.midGreen} />
        <Text style={s.loadingTxt}>Loading dashboard…</Text>
      </View>
    );
  }

  const preview = activeBooks.slice(0, 5);
  const hasMore = activeBooks.length > 5;
  const today   = new Date().toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' });
  const initial = staff.name?.charAt(0)?.toUpperCase() ?? 'S';

  return (
    <View style={s.fill}>
      <StatusBar barStyle="light-content" backgroundColor={C.deepGreen} />

      <SafeAreaView style={s.headerSafe} edges={['top']}>
        <View style={s.headerTop}>
          <View style={s.brandRow}>
            <Image
              source={
                logoUrl
                  ? { uri: logoUrl }
                  : require('../../assets/icon.png')
              }
              style={s.logo}
              resizeMode="contain"
            />
            {/* <Image source={{ uri: `${BASE_URL}/storage/images/icon.png` }} style={s.logo} /> */}
            <View>
              <Text style={s.libName}>Misamis Oriental</Text>
              <Text style={s.libSub}>Provincial Library</Text>
            </View>
          </View>

          <View style={s.headerActions}>
            <TouchableOpacity style={s.headerIconBtn} onPress={() => setShowNotifs(true)}>
              <Ionicons name="notifications-outline" size={22} color="#fff" />
              {unreadCount > 0 && (
                <View style={s.notifBadge}>
                  <Text style={s.notifBadgeTxt}>{unreadCount > 9 ? '9+' : unreadCount}</Text>
                </View>
              )}
            </TouchableOpacity>
            <TouchableOpacity style={s.avatarBtn} onPress={() => setShowProfile(true)}>
              <Text style={s.avatarInitial}>{initial}</Text>
            </TouchableOpacity>
          </View>
        </View>

        <View style={s.greetBlock}>
          <Text style={s.greetSub}>{greeting()},</Text>
          <Text style={s.greetName} numberOfLines={1}>{staff.name}!</Text>
          <View style={s.greetFooter}>
            <View style={s.staffBadge}>
              <View style={s.staffDot} />
              <Text style={s.staffBadgeTxt}>Library Staff</Text>
            </View>
            <View style={s.dateChip}>
              <Ionicons name="calendar-outline" size={10} color="rgba(255,255,255,0.5)" />
              <Text style={s.dateTxt}>{today}</Text>
            </View>
          </View>
        </View>
      </SafeAreaView>

      <ScrollView
        style={s.body}
        contentContainerStyle={s.bodyContent}
        showsVerticalScrollIndicator={false}
        refreshControl={
          <RefreshControl
            refreshing={loadingBooks || loadingStats}
            onRefresh={refreshAll}
            colors={[C.midGreen]}
            tintColor={C.midGreen}
          />
        }
      >
        <View style={s.searchBar}>
          <Ionicons name="search-outline" size={16} color={C.muted} style={{ marginRight: 8 }} />
          <TextInput
            style={s.searchInput}
            placeholder="Search books, members, or transactions"
            placeholderTextColor={C.muted}
            value={searchText}
            onChangeText={setSearchText}
          />
          <TouchableOpacity>
            <Ionicons name="options-outline" size={18} color={C.muted} />
          </TouchableOpacity>
        </View>

        <View style={s.welcomeBanner}>
          <View style={{ flex: 1 }}>
            <Text style={s.welcomeTitle}>Welcome back!</Text>
            <Text style={s.welcomeSub}>Let's make today productive.</Text>
          </View>
          <Ionicons name="desktop-outline" size={44} color={C.midGreen} style={{ opacity: 0.25 }} />
        </View>

        <Text style={s.sectionLabel}>Overview</Text>
        <View style={s.statsGrid}>
          <StatCard label="Borrowed"       value={stats.borrowed}       icon="book-outline"             iconColor={C.midGreen} iconBg={C.lightGreen} accent={C.midGreen} loading={loadingStats} />
          <StatCard label="Returned Today" value={stats.returned_today} icon="checkmark-circle-outline" iconColor={C.blue}     iconBg={C.blueLight}  accent={C.blue}    loading={loadingStats} />
          <StatCard label="Overdue"        value={stats.overdue}        icon="alarm-outline"            iconColor={C.red}      iconBg={C.redLight}   accent={C.red}     loading={loadingStats} />
          <StatCard label="Damage Reports" value={stats.damage}         icon="warning-outline"          iconColor={C.amber}    iconBg={C.amberLight} accent={C.amber}   loading={loadingStats} />
        </View>

        <View style={s.sectionRow}>
          <Text style={s.sectionLabel}>Recent Activities</Text>
          {hasMore && (
            <TouchableOpacity onPress={() => navigation.navigate('ActiveBorrowings' as any)}>
              <Text style={s.seeAll}>View all</Text>
            </TouchableOpacity>
          )}
        </View>

        <View style={s.borrowCard}>
          {loadingBooks ? (
            <View style={s.borrowLoading}>
              <ActivityIndicator size="small" color={C.midGreen} />
              <Text style={s.borrowLoadingTxt}>Loading…</Text>
            </View>
          ) : preview.length === 0 ? (
            <View style={s.emptyWrap}>
              <View style={s.emptyIconWrap}>
                <Ionicons name="checkmark-done-outline" size={26} color={C.midGreen} />
              </View>
              <Text style={s.emptyTitle}>All clear!</Text>
              <Text style={s.emptySub}>No active borrowings right now</Text>
            </View>
          ) : (
            preview.map((item, idx) => {
              const overdue = item.status === 'overdue';
              return (
                <TouchableOpacity
                  key={item.id}
                  style={[s.bookRow, idx < preview.length - 1 && s.bookRowDivider]}
                  activeOpacity={0.7}
                >
                  <View style={[s.stripe, { backgroundColor: overdue ? C.red : C.midGreen }]} />
                  <View style={[s.bookAvatar, { backgroundColor: overdue ? '#fee2e2' : C.lightGreen }]}>
                    <Text style={[s.bookAvatarTxt, { color: overdue ? C.red : C.midGreen }]}>
                      {item.borrower_name?.charAt(0)?.toUpperCase() ?? 'B'}
                    </Text>
                  </View>
                  <View style={s.bookContent}>
                    <View style={s.bookTopRow}>
                      <View style={{ flex: 1 }}>
                        <Text style={s.bookBorrower} numberOfLines={1}>{item.borrower_name}</Text>
                        <Text style={s.bookTitle} numberOfLines={1}>{item.title}</Text>
                      </View>
                      <View style={[s.pill, overdue ? s.pillRed : s.pillGreen]}>
                        <Text style={[s.pillTxt, { color: overdue ? C.red : C.midGreen }]}>
                          {overdue ? 'Overdue' : 'Active'}
                        </Text>
                      </View>
                    </View>
                    <View style={s.bookMeta}>
                      <View style={s.metaChip}>
                        <Ionicons name="barcode-outline" size={11} color={C.muted} />
                        <Text style={s.metaTxt}>{item.barcode}</Text>
                      </View>
                    </View>
                  </View>
                  <Ionicons name="chevron-forward" size={14} color={C.muted} style={{ alignSelf: 'center', marginRight: 12 }} />
                </TouchableOpacity>
              );
            })
          )}
        </View>

        <View style={{ height: 30 }} />
      </ScrollView>

      <NotificationModal
        visible={showNotifs}
        notifications={notifications}
        loading={loadingNotifs}
        onClose={() => setShowNotifs(false)}
        onMarkAllRead={markAllRead}
        onMarkRead={markNotificationRead}
        onRefresh={() => fetchNotifications(true)}
      />
      <ProfileModal
        visible={showProfile}
        staff={staff}
        onClose={() => setShowProfile(false)}
        onLogout={handleLogout}
        onChangePassword={() => {
          setShowProfile(false);
          setShowChangePassword(true);
        }}        
      />
      {/* 👇 IDUGANG KINI NGA BAG-O NGA MODAL 👇 */}
      <ChangePasswordModal
        visible={showChangePassword}
        onClose={() => setShowChangePassword(false)}
        onSubmit={handlePasswordSubmit}
        loading={passwordLoading}
        error={passwordError}
        success={passwordSuccess}
      />
    </View>
  );
}

const s = StyleSheet.create({
  fill:         { flex: 1, backgroundColor: C.deepGreen },
  center:       { justifyContent: 'center', alignItems: 'center' },
  loadingTxt:   { marginTop: 12, fontSize: 14, color: C.muted },

  headerSafe:   { backgroundColor: C.deepGreen },
  headerTop:    { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', paddingHorizontal: 18, paddingTop: 12, paddingBottom: 8 },
  brandRow:     { flexDirection: 'row', alignItems: 'center', gap: 10 },
  logo:         { width: 40, height: 40, borderRadius: 20, backgroundColor: 'rgba(255,255,255,0.15)', borderWidth: 1.5, borderColor: 'rgba(255,255,255,0.25)' },
  libName:      { fontSize: 13, fontWeight: '800', color: '#fff', lineHeight: 17 },
  libSub:       { fontSize: 10, color: 'rgba(255,255,255,0.5)', fontWeight: '500' },

  headerActions:  { flexDirection: 'row', alignItems: 'center', gap: 10 },
  headerIconBtn:  { width: 38, height: 38, borderRadius: 19, backgroundColor: 'rgba(255,255,255,0.12)', alignItems: 'center', justifyContent: 'center', position: 'relative' },
  notifBadge:     { position: 'absolute', top: 4, right: 4, minWidth: 16, height: 16, borderRadius: 8, backgroundColor: C.red, alignItems: 'center', justifyContent: 'center', paddingHorizontal: 3, borderWidth: 1.5, borderColor: C.deepGreen },
  notifBadgeTxt:  { fontSize: 8, color: '#fff', fontWeight: '800' },
  avatarBtn:      { width: 38, height: 38, borderRadius: 19, backgroundColor: 'rgba(255,255,255,0.18)', borderWidth: 1.5, borderColor: 'rgba(255,255,255,0.3)', alignItems: 'center', justifyContent: 'center' },
  avatarInitial:  { fontSize: 15, fontWeight: '800', color: '#fff' },

  greetBlock:   { paddingHorizontal: 18, paddingTop: 6, paddingBottom: 16 },
  greetFooter:  { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', marginTop: 7 },
  greetSub:     { fontSize: 13, color: 'rgba(255,255,255,0.60)', fontWeight: '500' },
  greetName:    { fontSize: 20, color: '#fff', fontWeight: '800', marginTop: 1 },
  staffBadge:   { flexDirection: 'row', alignItems: 'center', gap: 5, backgroundColor: 'rgba(255,255,255,0.12)', borderRadius: 99, paddingHorizontal: 10, paddingVertical: 4 },
  staffDot:     { width: 5, height: 5, borderRadius: 2.5, backgroundColor: '#22c55e' },
  staffBadgeTxt:{ fontSize: 10, color: 'rgba(255,255,255,0.85)', fontWeight: '600' },
  dateChip:     { flexDirection: 'row', alignItems: 'center', gap: 4 },
  dateTxt:      { fontSize: 10, color: 'rgba(255,255,255,0.42)', fontWeight: '500' },

  body:         { flex: 1, backgroundColor: C.bg, borderTopLeftRadius: 26, borderTopRightRadius: 26 },
  bodyContent:  { padding: 14, paddingTop: 16 },

  searchBar:    { flexDirection: 'row', alignItems: 'center', backgroundColor: C.white, borderRadius: 12, paddingHorizontal: 14, paddingVertical: 10, marginBottom: 14, borderWidth: 1, borderColor: C.border, shadowColor: C.deepGreen, shadowOpacity: 0.05, shadowRadius: 4, shadowOffset: { width: 0, height: 1 }, elevation: 2 },
  searchInput:  { flex: 1, fontSize: 13, color: C.charcoal },

  sectionLabel: { fontSize: 11, fontWeight: '800', color: C.muted, textTransform: 'uppercase', letterSpacing: 0.7, marginBottom: 10 },
  sectionRow:   { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 10, marginTop: 6 },
  seeAll:       { fontSize: 12, color: C.midGreen, fontWeight: '700' },

  welcomeBanner:{ flexDirection: 'row', alignItems: 'center', backgroundColor: C.lightGreen, borderRadius: 14, padding: 16, marginBottom: 16, borderWidth: 1, borderColor: C.border },
  welcomeTitle: { fontSize: 15, fontWeight: '800', color: C.deepGreen },
  welcomeSub:   { fontSize: 12, color: C.muted, marginTop: 2 },

  statsGrid:    { flexDirection: 'row', flexWrap: 'wrap', gap: 10, marginBottom: 16 },
  statCard:     { width: '47.5%', backgroundColor: C.white, borderRadius: 16, padding: 14, borderWidth: 1, borderColor: C.border, shadowColor: C.deepGreen, shadowOpacity: 0.05, shadowRadius: 6, shadowOffset: { width: 0, height: 2 }, elevation: 3 },
  statTop:      { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 8 },
  statIconWrap: { width: 36, height: 36, borderRadius: 10, alignItems: 'center', justifyContent: 'center' },
  statNum:      { fontSize: 26, fontWeight: '800', lineHeight: 30 },
  statLbl:      { fontSize: 11, color: C.muted, fontWeight: '600' },
  sparkline:    { flexDirection: 'row', alignItems: 'flex-end', gap: 2, marginTop: 8, height: 18 },
  sparkBar:     { flex: 1, borderRadius: 2 },

  borrowCard:       { backgroundColor: C.white, borderRadius: 16, borderWidth: 1, borderColor: C.border, overflow: 'hidden', shadowColor: C.deepGreen, shadowOpacity: 0.05, shadowRadius: 6, shadowOffset: { width: 0, height: 2 }, elevation: 3 },
  borrowLoading:    { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8, paddingVertical: 30 },
  borrowLoadingTxt: { fontSize: 13, color: C.muted },
  emptyWrap:        { alignItems: 'center', paddingVertical: 32 },
  emptyIconWrap:    { width: 58, height: 58, borderRadius: 18, backgroundColor: C.lightGreen, alignItems: 'center', justifyContent: 'center', marginBottom: 10 },
  emptyTitle:       { fontSize: 14, fontWeight: '700', color: C.charcoal },
  emptySub:         { fontSize: 12, color: C.muted, marginTop: 3 },
  bookRow:          { flexDirection: 'row', alignItems: 'stretch' },
  bookRowDivider:   { borderBottomWidth: 1, borderBottomColor: C.paleGreen },
  stripe:           { width: 4, flexShrink: 0 },
  bookAvatar:       { width: 36, height: 36, borderRadius: 18, alignItems: 'center', justifyContent: 'center', alignSelf: 'center', marginHorizontal: 10 },
  bookAvatarTxt:    { fontSize: 14, fontWeight: '800' },
  bookContent:      { flex: 1, paddingVertical: 12, paddingRight: 4 },
  bookTopRow:       { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'flex-start', marginBottom: 4 },
  bookBorrower:     { fontSize: 12, fontWeight: '700', color: C.charcoal },
  bookTitle:        { fontSize: 11, color: C.muted, marginTop: 1 },
  pill:             { borderRadius: 7, paddingHorizontal: 8, paddingVertical: 3, flexShrink: 0 },
  pillGreen:        { backgroundColor: C.lightGreen },
  pillRed:          { backgroundColor: '#fee2e2' },
  pillTxt:          { fontSize: 10, fontWeight: '800' },
  bookMeta:         { flexDirection: 'row', gap: 10, flexWrap: 'wrap', marginTop: 2 },
  metaChip:         { flexDirection: 'row', alignItems: 'center', gap: 4 },
  metaTxt:          { fontSize: 11, color: C.muted, maxWidth: 130 },

  // ── Shared modal base ──
  modalOverlay:  { flex: 1, backgroundColor: 'rgba(0,0,0,0.45)', justifyContent: 'flex-end' },
  modalBox:      { backgroundColor: C.white, borderTopLeftRadius: 24, borderTopRightRadius: 24, overflow: 'hidden' },
  modalHead:     { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', padding: 18, borderBottomWidth: 1, borderBottomColor: C.border },
  modalHeadLeft: { flexDirection: 'row', alignItems: 'center', gap: 12 },
  modalAvatarWrap:{ width: 44, height: 44, borderRadius: 22, backgroundColor: C.lightGreen, alignItems: 'center', justifyContent: 'center' },
  modalAvatarTxt: { fontSize: 18, fontWeight: '800', color: C.deepGreen },
  modalName:     { fontSize: 15, fontWeight: '800', color: C.charcoal, maxWidth: 200 },
  modalRole:     { fontSize: 11, color: C.muted, marginTop: 1 },
  modalCloseBtn: { width: 32, height: 32, borderRadius: 16, backgroundColor: C.bg, alignItems: 'center', justifyContent: 'center' },

  // ── Notification sheet — fixed height with flex column ──
  notifSheet: {
    backgroundColor: C.white,
    borderTopLeftRadius: 24,
    borderTopRightRadius: 24,
    height: '75%',           //  screen so scroll works
    overflow: 'hidden',
    display: 'flex',
    flexDirection: 'column',
  },

  markAllBtn:    { flexDirection: 'row', alignItems: 'center', gap: 5, paddingHorizontal: 18, paddingVertical: 10, borderBottomWidth: 1, borderBottomColor: C.border },
  markAllTxt:    { fontSize: 12, color: C.midGreen, fontWeight: '700' },

  notifLoadingWrap: { flex: 1, alignItems: 'center', justifyContent: 'center', paddingVertical: 40 },
  notifLoadingTxt:  { fontSize: 13, color: C.muted, marginTop: 10 },

  notifRow:      { flexDirection: 'row', gap: 12, paddingHorizontal: 16, paddingVertical: 14, borderBottomWidth: 1, borderBottomColor: C.paleGreen },
  notifRowUnread:{ backgroundColor: C.paleGreen },
  notifIconWrap: { width: 40, height: 40, borderRadius: 12, alignItems: 'center', justifyContent: 'center', flexShrink: 0, marginTop: 2 },
  notifTopRow:   { flexDirection: 'row', alignItems: 'center', gap: 6, marginBottom: 4 },
  notifTitle:    { fontSize: 13, fontWeight: '700', color: C.charcoal, flex: 1 },
  unreadDot:     { width: 8, height: 8, borderRadius: 4, backgroundColor: C.midGreen, flexShrink: 0 },
  notifMsg:      { fontSize: 12, color: C.muted, lineHeight: 18 },   // no numberOfLines — full message visible
  notifTime:     { fontSize: 10, color: C.slateLight, marginTop: 5 },

  profileAvatarSection: { alignItems: 'center', paddingVertical: 24, borderBottomWidth: 1, borderBottomColor: C.border },
  profileAvatarLg:      { width: 72, height: 72, borderRadius: 36, backgroundColor: C.lightGreen, borderWidth: 3, borderColor: C.midGreen, alignItems: 'center', justifyContent: 'center', marginBottom: 10 },
  profileAvatarLgTxt:   { fontSize: 30, fontWeight: '800', color: C.deepGreen },
  profileAvatarName:    { fontSize: 16, fontWeight: '800', color: C.charcoal, marginBottom: 6 },
  staffDotGreen:        { width: 6, height: 6, borderRadius: 3, backgroundColor: C.brightGreen },
  staffBadgeTxtDark:    { fontSize: 11, color: C.midGreen, fontWeight: '600' },
  profileSection:       { paddingHorizontal: 20, paddingTop: 16 },
  profileSectionLbl:    { fontSize: 10, fontWeight: '800', color: C.muted, textTransform: 'uppercase', letterSpacing: 0.8, marginBottom: 8 },
  profileCard:          { backgroundColor: C.bg, borderRadius: 14, borderWidth: 1, borderColor: C.border, overflow: 'hidden' },
  profileRow:           { flexDirection: 'row', alignItems: 'center', gap: 12, padding: 14 },
  profileRowIcon:       { width: 30, height: 30, borderRadius: 8, backgroundColor: C.lightGreen, alignItems: 'center', justifyContent: 'center' },
  profileRowLbl:        { fontSize: 10, color: C.muted, fontWeight: '600' },
  profileRowVal:        { fontSize: 13, color: C.charcoal, fontWeight: '600', marginTop: 1 },
  profileDivider:       { height: 1, backgroundColor: C.border, marginLeft: 56 },
  profileAction:        { flexDirection: 'row', alignItems: 'center', gap: 12, padding: 14 },
  profileActionTxt:     { fontSize: 13, fontWeight: '600' },
  logoutBtn:            { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8, padding: 14, borderRadius: 14, backgroundColor: C.redLight, borderWidth: 1, borderColor: '#fecaca', marginTop: 8 },
  logoutTxt:            { fontSize: 14, fontWeight: '800', color: C.red },
});
