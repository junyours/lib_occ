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
  // Patron's Profile
  full_name: string;
  phone: string;
  address: string;
  status: string;
  // Voucher
  voucher_full_name: string;
  office: string;
  voucher_phone: string;
  voucher_email: string;
};

type FieldProps = {
  label: string;
  value: string;
  setter: (text: string) => void;
  multiline?: boolean;
  keyboardType?: 'default' | 'phone-pad' | 'email-address' | 'numeric';
  maxLength?: number;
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

const Field: React.FC<FieldProps> = ({
  label,
  value,
  setter,
  multiline = false,
  keyboardType = 'default',
  maxLength,
}) => (
  <View style={{ marginBottom: 12 }}>
    <Text style={styles.label}>{label}</Text>
    <TextInput
      style={[styles.input, multiline && { minHeight: 60, textAlignVertical: 'top' }]}
      value={value}
      onChangeText={setter}
      multiline={multiline}
      numberOfLines={multiline ? 3 : 1}
      keyboardType={keyboardType}
      maxLength={maxLength}
      placeholderTextColor={C.muted}
    />
  </View>
);

export default function BorrowOutModal({ visible, bookId, onClose, onSuccess }: Props) {
  const [loading, setLoading] = useState(true);
  const [submitting, setSubmitting] = useState(false);
  const [form, setForm] = useState<FormData>({
    full_name: '',
    phone: '',
    address: '',
    status: '',
    voucher_full_name: '',
    office: '',
    voucher_phone: '',
    voucher_email: '',
  });

  useEffect(() => {
    if (visible) fetchProfile();
  }, [visible]);

  const fetchProfile = async () => {
    setLoading(true);
    try {
      const res = await api.get('/borrower/profile');
      const p = res.data;

      const fullName = [p.first_name, p.middle_name, p.last_name]
        .filter(Boolean)
        .join(' ');

      const combinedAddress = [p.street, p.barangay, p.city, p.province]
        .filter(Boolean)
        .join(', ');

      setForm({
        full_name: fullName || '',
        phone: p.phone || '',
        address: combinedAddress || '',
        status: p.status || '',
        voucher_full_name: '',
        office: '',
        voucher_phone: '',
        voucher_email: '',
      });
    } catch (e) {
      Alert.alert('Error', 'Could not load profile');
    } finally {
      setLoading(false);
    }
  };

  // ✅ Helper: strip non-digits and cap at 11 characters
  const handleVoucherPhoneChange = (text: string) => {
    const cleaned = text.replace(/[^0-9]/g, '').slice(0, 11);
    setForm(prev => ({ ...prev, voucher_phone: cleaned }));
  };

  const validate = (): boolean => {
    if (!form.full_name.trim())     { Alert.alert('Error', 'Full Name is required'); return false; }
    if (!form.phone.trim())         { Alert.alert('Error', 'Phone / Contact No. is required'); return false; }
    if (!form.address.trim())       { Alert.alert('Error', 'Address is required'); return false; }
    if (!form.status.trim())        { Alert.alert('Error', 'Status is required'); return false; }
    if (!form.voucher_full_name.trim()) { Alert.alert('Error', 'Voucher Full Name is required'); return false; }
    if (!form.office.trim())        { Alert.alert('Error', 'Office / Department / School is required'); return false; }

    // ✅ Voucher phone must be exactly 11 digits
    if (!form.voucher_phone.trim()) {
      Alert.alert('Error', 'Voucher Phone Number is required');
      return false;
    }
    if (!/^\d{11}$/.test(form.voucher_phone)) {
      Alert.alert('Error', 'Voucher Phone Number must be exactly 11 digits');
      return false;
    }

    if (!form.voucher_email.trim()) {
      Alert.alert('Error', 'Voucher Email Account is required');
      return false;
    }
    if (!/\S+@\S+\.\S+/.test(form.voucher_email)) {
      Alert.alert('Error', 'Please enter a valid Voucher Email Account');
      return false;
    }

    return true;
  };

  const handleSubmit = async () => {
    if (!validate()) return;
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

              {/* ── Patron's Profile ── */}
              <Field
                label="Full Name *"
                value={form.full_name}
                setter={t => setForm({ ...form, full_name: t })}
              />
              <Field
                label="Phone / Contact No. *"
                value={form.phone}
                setter={t => setForm({ ...form, phone: t })}
                keyboardType="phone-pad"
              />
              <Field
                label="Address *"
                value={form.address}
                setter={t => setForm({ ...form, address: t })}
                multiline
              />
              <Field
                label="Status/Student/Researcher *"
                value={form.status}
                setter={t => setForm({ ...form, status: t })}
              />

              {/* ── Voucher ── */}
              <Text style={styles.sectionTitle}>GUARANTOR</Text>

              <Field
                label="Full Name *"
                value={form.voucher_full_name}
                setter={t => setForm({ ...form, voucher_full_name: t })}
              />
              <Field
                label="Office / Department / School *"
                value={form.office}
                setter={t => setForm({ ...form, office: t })}
              />

              {/* ✅ Voucher Phone — 11 digits, numeric only */}
              <Field
                label="Phone Number *"
                value={form.voucher_phone}
                setter={handleVoucherPhoneChange}
                keyboardType="numeric"
                maxLength={11}
              />

              <Field
                label="Email Account *"
                value={form.voucher_email}
                setter={t => setForm({ ...form, voucher_email: t })}
                keyboardType="email-address"
              />

              <TouchableOpacity
                style={[styles.submitBtn, submitting && styles.disabled]}
                onPress={handleSubmit}
                disabled={submitting}
              >
                {submitting ? (
                  <ActivityIndicator color="#fff" />
                ) : (
                  <Text style={styles.submitText}>Submit Request</Text>
                )}
              </TouchableOpacity>
            </ScrollView>
          )}
        </View>
      </View>
    </Modal>
  );
}

const styles = StyleSheet.create({
  overlay: {
    flex: 1,
    backgroundColor: 'rgba(0,0,0,0.5)',
    justifyContent: 'center',
    alignItems: 'center',
    padding: 20,
  },
  card: {
    backgroundColor: C.white,
    borderRadius: 24,
    width: '100%',
    maxHeight: '90%',
    padding: 20,
  },
  header: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 16,
  },
  title: {
    fontSize: 18,
    fontWeight: '700',
    color: C.deepGreen,
    flex: 1,
  },
  closeBtn: { padding: 4 },
  sectionTitle: {
    fontSize: 16,
    fontWeight: '800',
    color: C.deepGreen,
    marginTop: 22,
    marginBottom: 12,
    letterSpacing: 0.5,
    borderTopWidth: 1,
    borderTopColor: C.border,
    paddingTop: 16,
  },
  label: {
    fontSize: 14,
    fontWeight: '600',
    color: C.charcoal,
    marginBottom: 4,
  },
  input: {
    borderWidth: 1,
    borderColor: C.border,
    borderRadius: 12,
    padding: 12,
    fontSize: 16,
    backgroundColor: '#fff',
    color: C.charcoal,
  },
  submitBtn: {
    backgroundColor: C.midGreen,
    paddingVertical: 14,
    borderRadius: 40,
    alignItems: 'center',
    marginTop: 20,
  },
  disabled: { opacity: 0.6 },
  submitText: {
    color: '#fff',
    fontSize: 16,
    fontWeight: '600',
  },
});