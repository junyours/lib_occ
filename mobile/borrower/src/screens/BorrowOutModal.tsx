import React, { useState, useEffect } from 'react';
import {
  Modal,
  View,
  Text,
  TextInput,
  TouchableOpacity,
  ActivityIndicator,
  ScrollView,
  Alert,
  StyleSheet,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import api from '../api/client';

type Props = {
  visible: boolean;
  bookId: number;
  onClose: () => void;
  onSuccess: () => void;
};

type FormData = {
  first_name: string;
  last_name: string;
  middle_name: string;
  email: string;
  phone: string;
  address: string;
  contact_no: string;
  capitol_employee: string;
  office: string;
  status: string;
};

type FieldProps = {
  label: string;
  value: string;
  setter: (text: string) => void;
  multiline?: boolean;
};

const C = {
  deepGreen: '#0f4c2a',
  midGreen: '#1a7a42',
  bg: '#f4fbf6',
  white: '#fff',
  muted: '#5a7265',
  charcoal: '#1c2b22',
  border: '#c6e8d4',
};

const Field: React.FC<FieldProps> = ({ label, value, setter, multiline = false }) => (
  <View style={{ marginBottom: 12 }}>
    <Text style={styles.label}>{label}</Text>
    <TextInput
      style={[styles.input, multiline && { minHeight: 60, textAlignVertical: 'top' }]}
      value={value}
      onChangeText={setter}
      multiline={multiline}
      numberOfLines={multiline ? 3 : 1}
    />
  </View>
);

export default function BorrowOutModal({ visible, bookId, onClose, onSuccess }: Props) {
  const [loading, setLoading] = useState(true);
  const [submitting, setSubmitting] = useState(false);
  const [form, setForm] = useState<FormData>({
    first_name: '',
    last_name: '',
    middle_name: '',
    email: '',
    phone: '',
    address: '',
    contact_no: '',
    capitol_employee: '',
    office: '',
    status: '',
  });

  useEffect(() => {
    if (visible) fetchProfile();
  }, [visible]);

  const fetchProfile = async () => {
    setLoading(true);
    try {
      const res = await api.get('/borrower/profile');
      const p = res.data;
      setForm({
        first_name: p.first_name || '',
        last_name: p.last_name || '',
        middle_name: p.middle_name || '',
        email: p.email || '',
        phone: p.phone || '',
        address: p.address || '',
        contact_no: p.phone || '',
        capitol_employee: p.capitol_employee || '',
        office: p.office || '',
        status: p.status || '',
      });
    } catch (e) {
      Alert.alert('Error', 'Could not load profile');
    } finally {
      setLoading(false);
    }
  };

  const handleSubmit = async () => {
    if (!form.first_name.trim() || !form.last_name.trim()) {
      Alert.alert('Error', 'Please fill required fields (Name)');
      return;
    }
    setSubmitting(true);
    try {
      await api.post('/borrower/request-borrow-out', {
        book_id: bookId,
        borrower_data: form,
      });
      Alert.alert('Success', 'Request submitted. Awaiting admin approval.');
      onSuccess();
      onClose();
    } catch (e: any) {
      // Extract error message safely
      let errorMessage = 'Submission failed. Please try again.';
      if (e.response?.data?.message) {
        errorMessage = e.response.data.message;
      } else if (e.response?.data?.errors) {
        const errors = e.response.data.errors;
        const firstKey = Object.keys(errors)[0];
        if (firstKey && errors[firstKey] && errors[firstKey][0]) {
          errorMessage = errors[firstKey][0];
        }
      } else if (e.message) {
        errorMessage = e.message;
      }
      Alert.alert('Error', errorMessage);
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <Modal visible={visible} animationType="slide" transparent>
      <View style={styles.overlay}>
        <View style={styles.card}>
          <View style={styles.header}>
            <Text style={styles.title}>LIBRARY PATRON'S PROFILE</Text>
            <TouchableOpacity onPress={onClose} style={styles.closeBtn}>
              <Ionicons name="close" size={24} color={C.deepGreen} />
            </TouchableOpacity>
          </View>

          {loading ? (
            <ActivityIndicator size="large" color={C.midGreen} style={{ marginVertical: 30 }} />
          ) : (
            <ScrollView showsVerticalScrollIndicator={false}>
              <Field label="First Name *" value={form.first_name} setter={t => setForm({...form, first_name: t})} />
              <Field label="Last Name *" value={form.last_name} setter={t => setForm({...form, last_name: t})} />
              <Field label="Middle Name" value={form.middle_name} setter={t => setForm({...form, middle_name: t})} />
              <Field label="Email" value={form.email} setter={t => setForm({...form, email: t})} />
              <Field label="Phone / Contact No." value={form.phone} setter={t => setForm({...form, phone: t})} />
              <Field label="Address" value={form.address} setter={t => setForm({...form, address: t})} multiline />
              <Field label="Capitol Employee/ Guarantor" value={form.capitol_employee} setter={t => setForm({...form, capitol_employee: t})} />
              <Field label="Office / Department / School" value={form.office} setter={t => setForm({...form, office: t})} />
              <Field label="Status (Student / Senior Citizen / Researcher / Other)" value={form.status} setter={t => setForm({...form, status: t})} />

              <TouchableOpacity
                style={[styles.submitBtn, submitting && styles.disabled]}
                onPress={handleSubmit}
                disabled={submitting}
              >
                {submitting ? <ActivityIndicator color="#fff" /> : <Text style={styles.submitText}>Submit Request</Text>}
              </TouchableOpacity>
            </ScrollView>
          )}
        </View>
      </View>
    </Modal>
  );
}

const styles = StyleSheet.create({
  overlay: { flex: 1, backgroundColor: 'rgba(0,0,0,0.5)', justifyContent: 'center', alignItems: 'center', padding: 20 },
  card: { backgroundColor: C.white, borderRadius: 24, width: '100%', maxHeight: '90%', padding: 20 },
  header: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 16 },
  title: { fontSize: 18, fontWeight: '700', color: C.deepGreen, flex: 1 },
  closeBtn: { padding: 4 },
  label: { fontSize: 14, fontWeight: '600', color: C.charcoal, marginBottom: 4 },
  input: { borderWidth: 1, borderColor: C.border, borderRadius: 12, padding: 12, fontSize: 16, backgroundColor: '#fff' },
  submitBtn: { backgroundColor: C.midGreen, paddingVertical: 14, borderRadius: 40, alignItems: 'center', marginTop: 20 },
  disabled: { opacity: 0.6 },
  submitText: { color: '#fff', fontSize: 16, fontWeight: '600' },
});