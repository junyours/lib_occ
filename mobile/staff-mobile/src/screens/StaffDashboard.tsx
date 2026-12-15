import React, { useState, useEffect } from 'react';
import {
  View, Text, StyleSheet, TouchableOpacity, ActivityIndicator,
  ScrollView, StatusBar, Image, Modal, TextInput,
  RefreshControl, Platform,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { LinearGradient } from 'expo-linear-gradient';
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

/* ─── Design tokens (sky blue / navy / white — same as LoginScreen) ─── */
const C = {
  navy:       '#0f2f66',
  blue:       '#2563eb',
  blueDark:   '#1d4ed8',
  sky:        '#38bdf8',
  pale:       '#eaf1ff',
  soft:       '#f5f9ff',
  line:       '#d7e3f8',
  muted:      '#64748b',
  slateLight: '#94a3b8',
  ink:        '#0f172a',
  bg:         '#fbfdff',
  white:      '#ffffff',
  ok:         '#16a34a',
  okLight:    '#dcfce7',
  red:        '#ef4444',
  redLight:   '#fff5f5',
  redSoft:    '#fee2e2',
  amber:      '#f59e0b',
  amberLight: '#fffbeb',
} as const;

// System serif — same as LoginScreen
const FONT_SERIF = Platform.select({ ios: 'Georgia', android: 'serif', default: 'serif' });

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

/* ═══════════════ Reusable pieces ═══════════════ */

function Backdrop({ children }: { children: React.ReactNode }) {
  return (
    <LinearGradient
      colors={[C.bg, '#eaf1ff']}
      start={{ x: 0, y: 0 }}
      end={{ x: 1, y: 1 }}
      style={s.fill}
    >
      <View style={s.shapeTop} pointerEvents="none" />
      <View style={s.shapeBottom} pointerEvents="none" />
      {children}
    </LinearGradient>
  );
}

function StatCard({ label, value, icon, iconColor, iconBg, loading, accent }: any) {
  return (
    <View style={[s.statCard, { borderTopColor: accent, borderTopWidth: 3 }]}>
      <View style={s.statTop}>
        <View style={[s.statIconWrap, { backgroundColor: iconBg }]}>
          <Ionicons name={icon} size={18} color={iconColor} />
        </View>
        {loading
          ? <ActivityIndicator size="small" color={C.blue} />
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
    return:                 C.ok,
    damage:                 C.amber,
    info:                   C.blue,
    manual_borrow_approved: C.ok,
    manual_borrow_rejected: C.red,
  };
  const notifBg: Record<NotificationType, string> = {
    overdue:                C.redLight,
    return:                 C.okLight,
    damage:                 C.amberLight,
    info:                   C.pale,
    manual_borrow_approved: C.okLight,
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
              <View style={s.modalAvatarWrap}>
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
              <Ionicons name="checkmark-done-outline" size={13} color={C.blue} />
              <Text style={s.markAllTxt}>Mark all as read</Text>
            </TouchableOpacity>
          )}

          {/* ── Scrollable list — flex:1 so it fills remaining space ── */}
          <ScrollView
            style={{ flex: 1 }}
            contentContainerStyle={{ flexGrow: 1 }}
            showsVerticalScrollIndicator={false}
            refreshControl={
              <RefreshControl refreshing={loading} onRefresh={onRefresh} tintColor={C.blue} />
            }
          >
            {loading && notifications.length === 0 ? (
              <View style={s.notifLoadingWrap}>
                <ActivityIndicator size="large" color={C.blue} />
                <Text style={s.notifLoadingTxt}>Loading notifications…</Text>
              </View>
            ) : notifications.length === 0 ? (
              <View style={s.emptyWrap}>
                <View style={s.emptyIconWrap}>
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
                  <View style={[s.notifIconWrap, { backgroundColor: notifBg[n.type] ?? C.soft }]}>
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
        <Ionicons name={icon} size={14} color={C.blue} />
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
                <View style={s.staffDot} />
                <Text style={s.staffBadgeTxt}>Library Staff · Active</Text>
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

                <TouchableOpacity style={s.profileAction} onPress={onChangePassword}>
                  <Ionicons name="key-outline" size={16} color={C.blue} />
                  <Text style={[s.profileActionTxt, { color: C.ink, flex: 1 }]}>Change Password</Text>
                  <Ionicons name="chevron-forward" size={14} color={C.muted} />
                </TouchableOpacity>

                <View style={s.profileDivider} />
                <TouchableOpacity style={s.profileAction}>
                  <Ionicons name="settings-outline" size={16} color={C.blue} />
                  <Text style={[s.profileActionTxt, { color: C.ink, flex: 1 }]}>Preferences</Text>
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

// ── CHANGE PASSWORD MODAL ──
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
              <View style={{ backgroundColor: C.okLight, padding: 20, borderRadius: 14, alignItems: 'center' }}>
                <Ionicons name="checkmark-circle" size={40} color={C.ok} />
                <Text style={{ color: C.ok, fontSize: 15, fontWeight: '700', marginTop: 10, textAlign: 'center' }}>
                  Password Changed Successfully!
                </Text>
              </View>
            ) : (
              <>
                {(error || localError) ? (
                  <View style={{ backgroundColor: C.redLight, padding: 12, borderRadius: 10, marginBottom: 16, borderWidth: 1, borderColor: '#fecaca' }}>
                    <Text style={{ color: C.red, fontSize: 12, fontWeight: '600', textAlign: 'center' }}>
                      {localError || error}
                    </Text>
                  </View>
                ) : null}

                {/* CURRENT PASSWORD */}
                <Text style={s.profileSectionLbl}>Current Password</Text>
                <View style={[s.searchBar, { marginBottom: 16, paddingVertical: 0 }]}>
                  <TextInput
                    style={{ flex: 1, paddingVertical: 12, fontSize: 14, color: C.ink }}
                    placeholder="Enter current password"
                    placeholderTextColor={C.slateLight}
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
                    style={{ flex: 1, paddingVertical: 12, fontSize: 14, color: C.ink }}
                    placeholder="Enter new password"
                    placeholderTextColor={C.slateLight}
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
                    style={{ flex: 1, paddingVertical: 12, fontSize: 14, color: C.ink }}
                    placeholder="Confirm new password"
                    placeholderTextColor={C.slateLight}
                    secureTextEntry={!showConfirm}
                    value={confirm}
                    onChangeText={setConfirm}
                  />
                  <TouchableOpacity onPress={() => setShowConfirm(!showConfirm)} style={{ padding: 8 }}>
                    <Ionicons name={showConfirm ? 'eye-off-outline' : 'eye-outline'} size={20} color={C.muted} />
                  </TouchableOpacity>
                </View>

                <TouchableOpacity
                  style={s.primaryBtn}
                  onPress={handleSubmit}
                  disabled={loading}
                  activeOpacity={0.85}
                >
                  {loading ? <ActivityIndicator color="#fff" /> : <Text style={s.primaryTxt}>Update Password</Text>}
                </TouchableOpacity>
              </>
            )}
          </ScrollView>
        </View>
      </View>
    </Modal>
  );
}

/* ═══════════════ Screen ═══════════════ */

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
      <Backdrop>
        <View style={[s.fill, s.center]}>
          <ActivityIndicator size="large" color={C.blue} />
          <Text style={s.loadingTxt}>Loading dashboard…</Text>
        </View>
      </Backdrop>
    );
  }

  const preview = activeBooks.slice(0, 5);
  const hasMore = activeBooks.length > 5;
  const today   = new Date().toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' });
  const initial = staff.name?.charAt(0)?.toUpperCase() ?? 'S';

  return (
    <Backdrop>
      <StatusBar barStyle="dark-content" backgroundColor={C.bg} />

      <SafeAreaView style={s.headerSafe} edges={['top']}>
        <View style={s.headerTop}>
          <View style={s.brandRow}>
            <View style={s.logoCard}>
              <Image
                source={
                  logoUrl
                    ? { uri: logoUrl }
                    : require('../../assets/icon.png')
                }
                style={s.logo}
                resizeMode="contain"
              />
            </View>
            <View>
              <Text style={s.libName}>Opol Community College</Text>
              <Text style={s.libSub}>Library</Text>
            </View>
          </View>

          <View style={s.headerActions}>
            <TouchableOpacity style={s.headerIconBtn} onPress={() => setShowNotifs(true)}>
              <Ionicons name="notifications-outline" size={21} color={C.navy} />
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
          <Text style={s.greetName} numberOfLines={1}>
            <Text style={{ color: C.blue, fontStyle: 'italic' }}>{staff.name}</Text>!
          </Text>
          <View style={s.greetFooter}>
            <View style={s.staffBadge}>
              <View style={s.staffDot} />
              <Text style={s.staffBadgeTxt}>Library Staff</Text>
            </View>
            <View style={s.dateChip}>
              <Ionicons name="calendar-outline" size={11} color={C.muted} />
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
            colors={[C.blue]}
            tintColor={C.blue}
          />
        }
      >
        <View style={s.searchBar}>
          <Ionicons name="search-outline" size={17} color={C.muted} style={{ marginRight: 8 }} />
          <TextInput
            style={s.searchInput}
            placeholder="Search books, members, or transactions"
            placeholderTextColor={C.slateLight}
            value={searchText}
            onChangeText={setSearchText}
          />
          <TouchableOpacity>
            <Ionicons name="options-outline" size={18} color={C.muted} />
          </TouchableOpacity>
        </View>

        <View style={s.welcomeBanner}>
          <View style={{ flex: 1 }}>
            <Text style={s.welcomeTitle}>
              Welcome <Text style={{ color: C.blue, fontStyle: 'italic' }}>back!</Text>
            </Text>
            <Text style={s.welcomeSub}>Let's make today productive.</Text>
          </View>
          <Ionicons name="library-outline" size={44} color={C.blue} style={{ opacity: 0.3 }} />
        </View>

        <Text style={s.sectionLabel}>Overview</Text>
        <View style={s.statsGrid}>
          <StatCard label="Borrowed"       value={stats.borrowed}       icon="book-outline"             iconColor={C.blue}  iconBg={C.pale}       accent={C.blue}  loading={loadingStats} />
          <StatCard label="Returned Today" value={stats.returned_today} icon="checkmark-circle-outline" iconColor={C.ok}    iconBg={C.okLight}    accent={C.ok}    loading={loadingStats} />
          <StatCard label="Overdue"        value={stats.overdue}        icon="alarm-outline"            iconColor={C.red}   iconBg={C.redLight}   accent={C.red}   loading={loadingStats} />
          <StatCard label="Damage Reports" value={stats.damage}         icon="warning-outline"          iconColor={C.amber} iconBg={C.amberLight} accent={C.amber} loading={loadingStats} />
        </View>

        <View style={s.sectionRow}>
          <Text style={[s.sectionLabel, { marginBottom: 0 }]}>Recent Activities</Text>
          {hasMore && (
            <TouchableOpacity onPress={() => navigation.navigate('ActiveBorrowings' as any)}>
              <Text style={s.seeAll}>View all</Text>
            </TouchableOpacity>
          )}
        </View>

        <View style={s.borrowCard}>
          {loadingBooks ? (
            <View style={s.borrowLoading}>
              <ActivityIndicator size="small" color={C.blue} />
              <Text style={s.borrowLoadingTxt}>Loading…</Text>
            </View>
          ) : preview.length === 0 ? (
            <View style={s.emptyWrap}>
              <View style={s.emptyIconWrap}>
                <Ionicons name="checkmark-done-outline" size={26} color={C.blue} />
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
                  <View style={[s.stripe, { backgroundColor: overdue ? C.red : C.blue }]} />
                  <View style={[s.bookAvatar, { backgroundColor: overdue ? C.redSoft : C.pale }]}>
                    <Text style={[s.bookAvatarTxt, { color: overdue ? C.red : C.blue }]}>
                      {item.borrower_name?.charAt(0)?.toUpperCase() ?? 'B'}
                    </Text>
                  </View>
                  <View style={s.bookContent}>
                    <View style={s.bookTopRow}>
                      <View style={{ flex: 1 }}>
                        <Text style={s.bookBorrower} numberOfLines={1}>{item.borrower_name}</Text>
                        <Text style={s.bookTitle} numberOfLines={1}>{item.title}</Text>
                      </View>
                      <View style={[s.pill, overdue ? s.pillRed : s.pillBlue]}>
                        <Text style={[s.pillTxt, { color: overdue ? C.red : C.blue }]}>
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
      <ChangePasswordModal
        visible={showChangePassword}
        onClose={() => setShowChangePassword(false)}
        onSubmit={handlePasswordSubmit}
        loading={passwordLoading}
        error={passwordError}
        success={passwordSuccess}
      />
    </Backdrop>
  );
}

/* ═══════════════ Styles ═══════════════ */
const s = StyleSheet.create({
  fill:         { flex: 1, backgroundColor: C.bg },
  center:       { justifyContent: 'center', alignItems: 'center' },
  loadingTxt:   { marginTop: 12, fontSize: 14, color: C.muted },

  // Background decoration (same as LoginScreen)
  shapeTop: {
    position: 'absolute', width: 380, height: 380, borderRadius: 190,
    backgroundColor: '#dbe8fd', opacity: 0.75, top: -150, right: -130,
  },
  shapeBottom: {
    position: 'absolute', width: 320, height: 320, borderRadius: 160,
    backgroundColor: '#e3edff', opacity: 0.9, bottom: -140, left: -110,
  },

  // Header
  headerSafe:   { backgroundColor: 'transparent' },
  headerTop:    { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', paddingHorizontal: 18, paddingTop: 12, paddingBottom: 8 },
  brandRow:     { flexDirection: 'row', alignItems: 'center', gap: 12 },
  logoCard: {
    width: 48, height: 48, borderRadius: 14,
    backgroundColor: C.white, alignItems: 'center', justifyContent: 'center',
    borderWidth: 1, borderColor: C.line,
    shadowColor: C.blue, shadowOpacity: 0.12, shadowRadius: 10,
    shadowOffset: { width: 0, height: 4 }, elevation: 4,
  },
  logo:         { width: 34, height: 34 },
  libName:      { fontFamily: FONT_SERIF, fontSize: 15, fontWeight: '700', color: C.navy, lineHeight: 19 },
  libSub:       { fontSize: 11, color: C.muted, fontWeight: '500', marginTop: 1 },

  headerActions:  { flexDirection: 'row', alignItems: 'center', gap: 10 },
  headerIconBtn:  { width: 40, height: 40, borderRadius: 20, backgroundColor: C.white, borderWidth: 1, borderColor: C.line, alignItems: 'center', justifyContent: 'center', position: 'relative' },
  notifBadge:     { position: 'absolute', top: 3, right: 3, minWidth: 16, height: 16, borderRadius: 8, backgroundColor: C.red, alignItems: 'center', justifyContent: 'center', paddingHorizontal: 3, borderWidth: 1.5, borderColor: C.white },
  notifBadgeTxt:  { fontSize: 8, color: '#fff', fontWeight: '800' },
  avatarBtn:      { width: 40, height: 40, borderRadius: 20, backgroundColor: C.blue, borderWidth: 2, borderColor: C.white, alignItems: 'center', justifyContent: 'center', shadowColor: C.blue, shadowOpacity: 0.3, shadowRadius: 8, shadowOffset: { width: 0, height: 3 }, elevation: 4 },
  avatarInitial:  { fontSize: 15, fontWeight: '800', color: '#fff' },

  greetBlock:   { paddingHorizontal: 18, paddingTop: 10, paddingBottom: 14 },
  greetFooter:  { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', marginTop: 10 },
  greetSub:     { fontSize: 14, color: C.muted, fontWeight: '500' },
  greetName:    { fontFamily: FONT_SERIF, fontSize: 28, lineHeight: 34, color: C.navy, fontWeight: '700', marginTop: 2 },
  staffBadge:   { flexDirection: 'row', alignItems: 'center', gap: 6, backgroundColor: C.pale, borderRadius: 99, borderWidth: 1, borderColor: C.line, paddingHorizontal: 11, paddingVertical: 5 },
  staffDot:     { width: 6, height: 6, borderRadius: 3, backgroundColor: C.sky },
  staffBadgeTxt:{ fontSize: 11, color: C.blue, fontWeight: '700' },
  dateChip:     { flexDirection: 'row', alignItems: 'center', gap: 4 },
  dateTxt:      { fontSize: 11, color: C.muted, fontWeight: '500' },

  // Body
  body:         { flex: 1, backgroundColor: 'transparent' },
  bodyContent:  { padding: 16, paddingTop: 8 },

  searchBar:    { flexDirection: 'row', alignItems: 'center', backgroundColor: C.white, borderRadius: 14, paddingHorizontal: 14, height: 52, marginBottom: 16, borderWidth: 1.5, borderColor: C.line },
  searchInput:  { flex: 1, fontSize: 14, color: C.ink, paddingVertical: 0 },

  sectionLabel: { fontFamily: FONT_SERIF, fontSize: 19, fontWeight: '700', color: C.navy, marginBottom: 12 },
  sectionRow:   { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 12, marginTop: 6 },
  seeAll:       { fontSize: 13, color: C.blue, fontWeight: '700' },

  welcomeBanner:{ flexDirection: 'row', alignItems: 'center', backgroundColor: C.pale, borderRadius: 20, padding: 18, marginBottom: 20, borderWidth: 1, borderColor: C.line },
  welcomeTitle: { fontFamily: FONT_SERIF, fontSize: 19, fontWeight: '700', color: C.navy },
  welcomeSub:   { fontSize: 13, color: C.muted, marginTop: 3 },

  statsGrid:    { flexDirection: 'row', flexWrap: 'wrap', gap: 12, marginBottom: 20 },
  statCard:     { width: '47.5%', backgroundColor: C.white, borderRadius: 18, padding: 14, borderWidth: 1, borderColor: C.line, shadowColor: C.blue, shadowOpacity: 0.08, shadowRadius: 10, shadowOffset: { width: 0, height: 4 }, elevation: 3 },
  statTop:      { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 8 },
  statIconWrap: { width: 38, height: 38, borderRadius: 12, alignItems: 'center', justifyContent: 'center' },
  statNum:      { fontFamily: FONT_SERIF, fontSize: 28, fontWeight: '700', lineHeight: 32 },
  statLbl:      { fontSize: 12, color: C.muted, fontWeight: '600' },
  sparkline:    { flexDirection: 'row', alignItems: 'flex-end', gap: 2, marginTop: 8, height: 18 },
  sparkBar:     { flex: 1, borderRadius: 2 },

  borrowCard:       { backgroundColor: C.white, borderRadius: 20, borderWidth: 1, borderColor: C.line, overflow: 'hidden', shadowColor: C.blue, shadowOpacity: 0.08, shadowRadius: 12, shadowOffset: { width: 0, height: 4 }, elevation: 3 },
  borrowLoading:    { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8, paddingVertical: 30 },
  borrowLoadingTxt: { fontSize: 13, color: C.muted },
  emptyWrap:        { alignItems: 'center', paddingVertical: 32 },
  emptyIconWrap:    { width: 58, height: 58, borderRadius: 18, backgroundColor: C.pale, alignItems: 'center', justifyContent: 'center', marginBottom: 10 },
  emptyTitle:       { fontFamily: FONT_SERIF, fontSize: 16, fontWeight: '700', color: C.navy },
  emptySub:         { fontSize: 12, color: C.muted, marginTop: 3 },
  bookRow:          { flexDirection: 'row', alignItems: 'stretch' },
  bookRowDivider:   { borderBottomWidth: 1, borderBottomColor: C.pale },
  stripe:           { width: 4, flexShrink: 0 },
  bookAvatar:       { width: 38, height: 38, borderRadius: 19, alignItems: 'center', justifyContent: 'center', alignSelf: 'center', marginHorizontal: 10 },
  bookAvatarTxt:    { fontSize: 14, fontWeight: '800' },
  bookContent:      { flex: 1, paddingVertical: 12, paddingRight: 4 },
  bookTopRow:       { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'flex-start', marginBottom: 4 },
  bookBorrower:     { fontSize: 13, fontWeight: '700', color: C.ink },
  bookTitle:        { fontSize: 12, color: C.muted, marginTop: 1 },
  pill:             { borderRadius: 99, paddingHorizontal: 10, paddingVertical: 3, flexShrink: 0 },
  pillBlue:         { backgroundColor: C.pale },
  pillRed:          { backgroundColor: C.redSoft },
  pillTxt:          { fontSize: 10, fontWeight: '800' },
  bookMeta:         { flexDirection: 'row', gap: 10, flexWrap: 'wrap', marginTop: 2 },
  metaChip:         { flexDirection: 'row', alignItems: 'center', gap: 4 },
  metaTxt:          { fontSize: 11, color: C.muted, maxWidth: 130 },

  // ── Shared button ──
  primaryBtn: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8,
    backgroundColor: C.blue, borderRadius: 14, height: 52,
    shadowColor: C.blue, shadowOpacity: 0.3, shadowRadius: 12,
    shadowOffset: { width: 0, height: 6 }, elevation: 5,
  },
  primaryTxt: { color: '#fff', fontSize: 15, fontWeight: '700' },

  // ── Shared modal base ──
  modalOverlay:  { flex: 1, backgroundColor: 'rgba(15,47,102,0.45)', justifyContent: 'flex-end' },
  modalBox:      { backgroundColor: C.white, borderTopLeftRadius: 24, borderTopRightRadius: 24, overflow: 'hidden' },
  modalHead:     { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', padding: 18, borderBottomWidth: 1, borderBottomColor: C.line },
  modalHeadLeft: { flexDirection: 'row', alignItems: 'center', gap: 12 },
  modalAvatarWrap:{ width: 44, height: 44, borderRadius: 22, backgroundColor: C.pale, alignItems: 'center', justifyContent: 'center' },
  modalAvatarTxt: { fontFamily: FONT_SERIF, fontSize: 18, fontWeight: '700', color: C.navy },
  modalName:     { fontFamily: FONT_SERIF, fontSize: 17, fontWeight: '700', color: C.navy, maxWidth: 200 },
  modalRole:     { fontSize: 11, color: C.muted, marginTop: 1 },
  modalCloseBtn: { width: 32, height: 32, borderRadius: 16, backgroundColor: C.soft, borderWidth: 1, borderColor: C.line, alignItems: 'center', justifyContent: 'center' },

  // ── Notification sheet — fixed height with flex column ──
  notifSheet: {
    backgroundColor: C.white,
    borderTopLeftRadius: 24,
    borderTopRightRadius: 24,
    height: '75%',
    overflow: 'hidden',
    display: 'flex',
    flexDirection: 'column',
  },

  markAllBtn:    { flexDirection: 'row', alignItems: 'center', gap: 5, paddingHorizontal: 18, paddingVertical: 10, borderBottomWidth: 1, borderBottomColor: C.line },
  markAllTxt:    { fontSize: 12, color: C.blue, fontWeight: '700' },

  notifLoadingWrap: { flex: 1, alignItems: 'center', justifyContent: 'center', paddingVertical: 40 },
  notifLoadingTxt:  { fontSize: 13, color: C.muted, marginTop: 10 },

  notifRow:      { flexDirection: 'row', gap: 12, paddingHorizontal: 16, paddingVertical: 14, borderBottomWidth: 1, borderBottomColor: C.pale },
  notifRowUnread:{ backgroundColor: C.soft },
  notifIconWrap: { width: 40, height: 40, borderRadius: 12, alignItems: 'center', justifyContent: 'center', flexShrink: 0, marginTop: 2 },
  notifTopRow:   { flexDirection: 'row', alignItems: 'center', gap: 6, marginBottom: 4 },
  notifTitle:    { fontSize: 13, fontWeight: '700', color: C.ink, flex: 1 },
  unreadDot:     { width: 8, height: 8, borderRadius: 4, backgroundColor: C.blue, flexShrink: 0 },
  notifMsg:      { fontSize: 12, color: C.muted, lineHeight: 18 },
  notifTime:     { fontSize: 10, color: C.slateLight, marginTop: 5 },

  // ── Profile ──
  profileAvatarSection: { alignItems: 'center', paddingVertical: 24, borderBottomWidth: 1, borderBottomColor: C.line },
  profileAvatarLg:      { width: 76, height: 76, borderRadius: 38, backgroundColor: C.pale, borderWidth: 3, borderColor: C.blue, alignItems: 'center', justifyContent: 'center', marginBottom: 10 },
  profileAvatarLgTxt:   { fontFamily: FONT_SERIF, fontSize: 30, fontWeight: '700', color: C.navy },
  profileAvatarName:    { fontFamily: FONT_SERIF, fontSize: 20, fontWeight: '700', color: C.navy, marginBottom: 8 },
  profileSection:       { paddingHorizontal: 20, paddingTop: 16 },
  profileSectionLbl:    { fontSize: 11, fontWeight: '800', color: C.muted, textTransform: 'uppercase', letterSpacing: 0.8, marginBottom: 8 },
  profileCard:          { backgroundColor: C.soft, borderRadius: 16, borderWidth: 1, borderColor: C.line, overflow: 'hidden' },
  profileRow:           { flexDirection: 'row', alignItems: 'center', gap: 12, padding: 14 },
  profileRowIcon:       { width: 32, height: 32, borderRadius: 10, backgroundColor: C.pale, alignItems: 'center', justifyContent: 'center' },
  profileRowLbl:        { fontSize: 10, color: C.muted, fontWeight: '600' },
  profileRowVal:        { fontSize: 13, color: C.ink, fontWeight: '600', marginTop: 1 },
  profileDivider:       { height: 1, backgroundColor: C.line, marginLeft: 58 },
  profileAction:        { flexDirection: 'row', alignItems: 'center', gap: 12, padding: 14 },
  profileActionTxt:     { fontSize: 13, fontWeight: '600' },
  logoutBtn:            { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8, height: 52, borderRadius: 14, backgroundColor: C.redLight, borderWidth: 1.5, borderColor: '#fecaca', marginTop: 8 },
  logoutTxt:            { fontSize: 14, fontWeight: '800', color: C.red },
});