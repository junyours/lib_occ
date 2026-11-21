import React, { useState, useEffect, useRef } from 'react';
import {
  View, Text, TextInput, TouchableOpacity, ActivityIndicator,
  Modal, ScrollView, Alert, StyleSheet, Dimensions, Platform,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import DateTimePicker, { DateTimePickerEvent } from '@react-native-community/datetimepicker';
import api from '../api/client';

const { width: SCREEN_WIDTH } = Dimensions.get('window');

/* ─── Colors ─── */
const C = {
  deepGreen:  '#0f4c2a',
  midGreen:   '#1a7a42',
  brightGreen:'#22c55e',
  lightGreen: '#dcfce7',
  paleGreen:  '#f0fdf4',
  charcoal:   '#1c2b22',
  muted:      '#5a7265',
  border:     '#c6e8d4',
  white:      '#ffffff',
  red:        '#ef4444',
  redLight:   '#fff5f5',
  amber:      '#f59e0b',
  blue:       '#3b82f6',
  blueLight:  '#eff6ff',
  bg:         '#f4fbf6',
} as const;

/* ─── PSGC Data ─── */
const PSGC = [
  { name: 'Cagayan de Oro City', barangays: ['Bugo','Bulua','Kauswagan','Lapasan','Macabalan','Nazareth','Patag','Puerto','Agusan','Balulang','Carmen','Gusa','Indahag'] },
  { name: 'Opol',                barangays: ['Awang','Bagocboc','Bonbon','Igpit','Poblacion'] },
  { name: 'Gingoog City',        barangays: ['Barangay 1 (Poblacion)','Barangay 2 (Poblacion)','Barangay 3 (Poblacion)','Barangay 4 (Poblacion)','Agay-ayan','Bal-ason'] },
  { name: 'Medina',              barangays: ['Bangbang','Bulwa','Cabug','Gata','Mabini','North Poblacion','San Jose','South Poblacion'] },
  { name: 'El Salvador City',    barangays: ['Himaya','Hinigdaan','Molugan','Poblacion','Sinaloc','Sugbongcogon','Taytay'] },
  { name: 'Tagoloan',            barangays: ['Baluarte','Casinglot','Gracia','Mohon','Napaliran','Poblacion','Rosario','Sta. Ana','Sta. Cruz'] },
  { name: 'Laguindingan',        barangays: ['Aquino','Gimangpang','Kibaghot','Lapad','Libertad','Poblacion','Sambulawan','Simbuco','Tubajon'] },
  { name: 'Claveria',            barangays: ['Anakan','Bol-ogan','Bulahan','Gumaod','Hinaplanan','Lanise','Luna','Madaguing','Minalwang','Poblacion','Puntian','Tamboboan'] },
];

const ID_TYPES = [
  { value: 'philhealth',      label: 'PhilHealth ID' },
  { value: 'sss',             label: 'SSS ID' },
  { value: 'tin',             label: 'TIN ID' },
  { value: 'pagibig',         label: 'Pag-IBIG ID' },
  { value: 'drivers_license', label: "Driver's License" },
  { value: 'philid',          label: 'PhilID (National ID)' },
  { value: 'voter',           label: "Voter's ID" },
  { value: 'school_id',       label: 'School ID' },
];

const GENDER_OPTIONS = ['Male', 'Female', 'Other'];
const CIVIL_STATUS_OPTIONS = ['Single', 'Married', 'Widowed', 'Divorced', 'Separated'];

type LoanType = 'borrowed_out' | 'borrowed_in';
type Book     = { id: number; title: string; author: string; total_copies: number };
type BookCopy = { id: number; barcode: string };

// ✅ UPDATED: Added navigation prop so the modal can navigate to ReturnLocateScreen
type Props = {
  visible: boolean;
  onClose: () => void;
  navigation: any;
};

function formatDueDateDisplay(dateStr: string): string {
  const parts = dateStr.split(' ');
  if (parts.length !== 2) return dateStr;
  const datePart = parts[0];
  const [hoursStr, minutes] = parts[1].split(':');
  const hours = parseInt(hoursStr, 10);
  const ampm = hours >= 12 ? 'PM' : 'AM';
  const hour12 = hours % 12 || 12;
  return `${datePart} ${hour12}:${minutes} ${ampm}`;
}

function computeDueDate(loanType: LoanType): string {
  const now = new Date();
  let due: Date;
  if (loanType === 'borrowed_out') {
    due = new Date(now.getTime() + 5 * 24 * 60 * 60 * 1000);
    due.setHours(16, 0, 0, 0);
  } else {
    let borrow = new Date(now);
    if (borrow.getHours() < 8)        borrow.setHours(8, 0, 0, 0);
    else if (borrow.getHours() >= 17) { borrow.setDate(borrow.getDate() + 1); borrow.setHours(8, 0, 0, 0); }
    const closing = new Date(borrow); closing.setHours(17, 0, 0, 0);
    const remaining = (closing.getTime() - borrow.getTime()) / 60000;
    due = remaining >= 480 ? new Date(borrow.getTime() + 480 * 60000) : closing;
  }
  const p = (n: number) => String(n).padStart(2, '0');
  return `${due.getFullYear()}-${p(due.getMonth()+1)}-${p(due.getDate())} ${p(due.getHours())}:${p(due.getMinutes())}`;
}

/* ─── Date of Birth helpers ─── */
const MONTH_NAMES = [
  'January','February','March','April','May','June',
  'July','August','September','October','November','December',
];

// Display format, e.g. "March 5, 2000"
function formatDob(d: Date): string {
  return `${MONTH_NAMES[d.getMonth()]} ${d.getDate()}, ${d.getFullYear()}`;
}

// API format "YYYY-MM-DD" (uses local date parts, so no timezone shift)
function toApiDate(d: Date): string {
  const p = (n: number) => String(n).padStart(2, '0');
  return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
}

// Current age based on today's date (birthday-aware)
function computeAge(dob: Date): number {
  const today = new Date();
  let years = today.getFullYear() - dob.getFullYear();
  const monthDiff = today.getMonth() - dob.getMonth();
  if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < dob.getDate())) {
    years--;
  }
  return years;
}

const DOB_MIN_DATE = new Date(1900, 0, 1);
const DOB_DEFAULT  = new Date(2000, 0, 1);

/* ─── Sub-components ─── */
function SectionHeader({ icon, title }: { icon: any; title: string }) {
  return (
    <View style={s.sectionHead}>
      <View style={s.sectionIconWrap}>
        <Ionicons name={icon} size={14} color={C.midGreen} />
      </View>
      <Text style={s.sectionTitle}>{title}</Text>
    </View>
  );
}

function Field({ label, required, error, children }: {
  label: string; required?: boolean; error?: string; children: React.ReactNode;
}) {
  return (
    <View style={s.fieldWrap}>
      <Text style={s.fieldLbl}>
        {label}{required && <Text style={{ color: C.red }}> *</Text>}
      </Text>
      {children}
      {!!error && <Text style={s.fieldErr}><Ionicons name="alert-circle-outline" size={11} /> {error}</Text>}
    </View>
  );
}

function TInput({ value, onChangeText, placeholder, keyboardType, maxLength, icon, editable = true, multiline = false, numberOfLines = 1 }: any) {
  return (
    <View style={[s.inputWrap, !editable && { opacity: 0.55 }, multiline && { alignItems: 'flex-start', paddingTop: 10 }]}>
      {icon && <Ionicons name={icon} size={15} color={C.muted} style={multiline ? { marginTop: 2 } : {}} />}
      <TextInput
        style={[s.input, multiline && { textAlignVertical: 'top', minHeight: 60 }]}
        value={value}
        onChangeText={onChangeText}
        placeholder={placeholder}
        placeholderTextColor={C.muted}
        keyboardType={keyboardType}
        maxLength={maxLength}
        editable={editable}
        autoCapitalize="none"
        multiline={multiline}
        numberOfLines={numberOfLines}
      />
    </View>
  );
}

function PickerSheet({ label, value, options, onSelect, placeholder }: {
  label: string; value: string; options: string[];
  onSelect: (v: string) => void; placeholder: string;
}) {
  const [open, setOpen] = useState(false);
  return (
    <>
      <TouchableOpacity
        style={s.pickerBtn}
        onPress={() => options.length > 0 && setOpen(true)}
        activeOpacity={0.75}
      >
        <Text style={[s.pickerTxt, !value && { color: C.muted }]} numberOfLines={1}>
          {value || placeholder}
        </Text>
        <Ionicons name="chevron-down" size={14} color={C.muted} />
      </TouchableOpacity>

      <Modal visible={open} transparent animationType="slide" onRequestClose={() => setOpen(false)}>
        <TouchableOpacity style={s.pickerOverlay} activeOpacity={1} onPress={() => setOpen(false)} />
        <View style={s.pickerSheet}>
          <View style={s.pickerHandle} />
          <View style={s.pickerHead}>
            <Text style={s.pickerHeadTxt}>{label}</Text>
            <TouchableOpacity onPress={() => setOpen(false)}>
              <Ionicons name="close" size={20} color={C.muted} />
            </TouchableOpacity>
          </View>
          <ScrollView style={{ maxHeight: 320 }} showsVerticalScrollIndicator={false}>
            {options.map(opt => (
              <TouchableOpacity
                key={opt}
                style={[s.pickerItem, opt === value && s.pickerItemActive]}
                onPress={() => { onSelect(opt); setOpen(false); }}
              >
                <Text style={[s.pickerItemTxt, opt === value && { color: C.midGreen, fontWeight: '700' }]}>{opt}</Text>
                {opt === value && <Ionicons name="checkmark" size={16} color={C.midGreen} />}
              </TouchableOpacity>
            ))}
          </ScrollView>
          <View style={{ height: 20 }} />
        </View>
      </Modal>
    </>
  );
}

/* ✅ NEW: Date picker field (Android = native dialog, iOS = bottom sheet spinner) */
function DatePickerField({ label, value, onChange, placeholder, displayText, minimumDate, maximumDate }: {
  label: string;
  value: Date | null;
  onChange: (d: Date) => void;
  placeholder: string;
  displayText?: string;   // text shown in the field after a date is picked (e.g. "21 years old")
  minimumDate?: Date;
  maximumDate?: Date;
}) {
  const [open, setOpen] = useState(false);
  const [temp, setTemp] = useState<Date>(value ?? DOB_DEFAULT);

  const openPicker = () => {
    setTemp(value ?? DOB_DEFAULT);
    setOpen(true);
  };

  const handleChange = (event: DateTimePickerEvent, selected?: Date) => {
    if (Platform.OS === 'android') {
      setOpen(false);
      if (event.type === 'set' && selected) onChange(selected);
    } else if (selected) {
      setTemp(selected);
    }
  };

  return (
    <>
      <TouchableOpacity style={s.pickerBtn} onPress={openPicker} activeOpacity={0.75}>
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: 10, flex: 1 }}>
          <Ionicons name="calendar-outline" size={15} color={C.muted} />
          <Text style={[s.pickerTxt, !value && { color: C.muted }]} numberOfLines={1}>
            {value ? (displayText ?? formatDob(value)) : placeholder}
          </Text>
        </View>
        <Ionicons name="chevron-down" size={14} color={C.muted} />
      </TouchableOpacity>

      {/* Android: native dialog */}
      {open && Platform.OS === 'android' && (
        <DateTimePicker
          value={temp}
          mode="date"
          display="default"
          minimumDate={minimumDate}
          maximumDate={maximumDate}
          onChange={handleChange}
        />
      )}

      {/* iOS: bottom sheet with spinner */}
      {Platform.OS === 'ios' && (
        <Modal visible={open} transparent animationType="slide" onRequestClose={() => setOpen(false)}>
          <TouchableOpacity style={s.pickerOverlay} activeOpacity={1} onPress={() => setOpen(false)} />
          <View style={s.pickerSheet}>
            <View style={s.pickerHandle} />
            <View style={s.pickerHead}>
              <TouchableOpacity onPress={() => setOpen(false)}>
                <Text style={s.dateCancelTxt}>Cancel</Text>
              </TouchableOpacity>
              <Text style={s.pickerHeadTxt}>{label}</Text>
              <TouchableOpacity onPress={() => { onChange(temp); setOpen(false); }}>
                <Text style={s.dateDoneTxt}>Done</Text>
              </TouchableOpacity>
            </View>
            <DateTimePicker
              value={temp}
              mode="date"
              display="spinner"
              minimumDate={minimumDate}
              maximumDate={maximumDate}
              onChange={handleChange}
              style={{ height: 190 }}
            />
            <View style={{ height: 20 }} />
          </View>
        </Modal>
      )}
    </>
  );
}

function StepBar({ step, totalSteps, labels }: { step: number; totalSteps: number; labels: string[] }) {
  return (
    <View style={s.stepBar}>
      {labels.map((lbl, i) => {
        const done    = i < step;
        const current = i === step;
        return (
          <View key={i} style={s.stepItem}>
            <View style={[s.stepCircle, done && s.stepDone, current && s.stepCurrent]}>
              {done
                ? <Ionicons name="checkmark" size={10} color={C.white} />
                : <Text style={[s.stepNum, current && { color: C.white }]}>{i + 1}</Text>}
            </View>
            <Text style={[s.stepLbl, (done || current) && { color: C.midGreen }]}>{lbl}</Text>
            {i < totalSteps - 1 && (
              <View style={[s.stepLine, done && s.stepLineDone]} />
            )}
          </View>
        );
      })}
    </View>
  );
}

/* ═══════════════════════════════════════════════════════════
   MAIN COMPONENT
═══════════════════════════════════════════════════════════ */
// ✅ UPDATED: Function now accepts navigation prop
export default function ManualTransactionModal({ visible, onClose, navigation }: Props) {
  const [step, setStep] = useState(0);
  const [loanType, setLoanType] = useState<LoanType>('borrowed_out');

  // Borrower (basic info collected in step 1–3)
  const [firstName,  setFirstName]  = useState('');
  const [lastName,   setLastName]   = useState('');
  const [middleName, setMiddleName] = useState('');
  const [email,      setEmail]      = useState('');
  const [phone,      setPhone]      = useState('');
  const [gender,     setGender]     = useState('');
  const [civilStatus,setCivilStatus]= useState('');

  // ✅ CHANGED: Date of Birth replaces manual Age input
  const [dob, setDob] = useState<Date | null>(null);
  // Age is always derived from DOB (never typed)
  const age: number | null = dob ? computeAge(dob) : null;

  // ID
  const [idType,   setIdType]   = useState('');
  const [idNumber, setIdNumber] = useState('');

  // Address
  const [city,       setCity]       = useState('');
  const [barangay,   setBarangay]   = useState('');
  const [street,     setStreet]     = useState('');
  const [postalCode, setPostalCode] = useState('');
  const [country,    setCountry]    = useState('');
  const [province,   setProvince]   = useState('');

  // ── Patron Form (Step 4, borrowed_out only) ──
  const [status,         setStatus]         = useState('');
  // Voucher
  const [voucherFullName, setVoucherFullName] = useState('');
  const [office,          setOffice]          = useState('');
  const [voucherPhone,    setVoucherPhone]    = useState('');
  const [voucherEmail,    setVoucherEmail]    = useState('');

  // Book & Loan
  const [dueDate, setDueDate] = useState(computeDueDate('borrowed_out'));

  const [allBooks,      setAllBooks]      = useState<Book[]>([]);
  const [booksLoading,  setBooksLoading]  = useState(false);
  const [bookQuery,     setBookQuery]     = useState('');
  const [showDropdown,  setShowDropdown]  = useState(false);
  const [selectedBook,  setSelectedBook]  = useState<Book | null>(null);
  const [bookId,        setBookId]        = useState('');

  const [assignedBarcode, setAssignedBarcode] = useState('');
  const [copyId,          setCopyId]          = useState('');
  const [copies,          setCopies]          = useState<BookCopy[]>([]);
  const [fetchingBarcode, setFetchingBarcode] = useState(false);
  const [noCopies,        setNoCopies]        = useState(false);

  const [errors,  setErrors]  = useState<Record<string, string>>({});
  const [loading, setLoading] = useState(false);

  const carouselRef = useRef<ScrollView>(null);

  const getStepLabels = (): string[] => {
    const base = ['Type', 'Borrower', 'Valid ID', 'Address'];
    if (loanType === 'borrowed_out') {
      return [...base, 'Patron Form', 'Book & Loan'];
    }
    return [...base, 'Book & Loan'];
  };

  const totalSteps = getStepLabels().length;
  const maxStep = totalSteps - 1;

  useEffect(() => {
    if (step > maxStep) {
      setStep(maxStep);
      carouselRef.current?.scrollTo({ x: maxStep * SCREEN_WIDTH, animated: false });
    }
  }, [maxStep]);

  // Auto-prefill Voucher phone from borrower phone (first time)
  useEffect(() => {
    if (!voucherPhone.trim() && phone) {
      setVoucherPhone(phone);
    }
  }, [phone, voucherPhone]);

  // Fetch books
  useEffect(() => {
    if (!visible) return;
    setBooksLoading(true);
    api.get('/admin/books')
      .then(r => {
        const books = r.data.data ?? r.data;
        setAllBooks(Array.isArray(books) ? books : []);
      })
      .catch(err => {
        console.error('Book fetch error:', err);
        Alert.alert('Error', err.response?.data?.message || 'Could not load books.');
      })
      .finally(() => setBooksLoading(false));
  }, [visible]);

  const filteredBooks = bookQuery.trim().length === 0
    ? allBooks
    : allBooks.filter(b =>
        b.title.toLowerCase().includes(bookQuery.toLowerCase()) ||
        b.author.toLowerCase().includes(bookQuery.toLowerCase())
      );

  const handleSelectBook = async (book: Book) => {
    setSelectedBook(book);
    setBookId(String(book.id));
    setBookQuery(book.title);
    setShowDropdown(false);
    setAssignedBarcode('');
    setCopyId('');
    setCopies([]);
    setNoCopies(false);
    setFetchingBarcode(true);

    try {
      const res = await api.get(`/admin/books/${book.id}/copies`);
      const data: BookCopy[] = res.data ?? [];
      setCopies(data);
      if (data.length > 0) {
        setCopyId(String(data[0].id));
        setAssignedBarcode(data[0].barcode);
        setNoCopies(false);
      } else {
        setNoCopies(true);
      }
    } catch (err) {
      Alert.alert('Error', 'Could not fetch available copies.');
    } finally {
      setFetchingBarcode(false);
    }
  };

  const clearBook = () => {
    setSelectedBook(null);
    setBookId('');
    setBookQuery('');
    setAssignedBarcode('');
    setCopyId('');
    setCopies([]);
    setNoCopies(false);
    setShowDropdown(false);
  };

  useEffect(() => { setDueDate(computeDueDate(loanType)); }, [loanType]);

  const cityBarangays = PSGC.find(c => c.name === city)?.barangays ?? [];

  const reset = () => {
    setStep(0);
    setFirstName(''); setLastName(''); setMiddleName('');
    setEmail(''); setPhone('');
    setGender(''); setCivilStatus(''); setDob(null);
    setIdType(''); setIdNumber('');
    setCity(''); setBarangay(''); setStreet(''); setPostalCode('');
    setCountry(''); setProvince('');
    setStatus('');
    setVoucherFullName(''); setOffice(''); setVoucherPhone(''); setVoucherEmail('');
    setLoanType('borrowed_out');
    clearBook();
    setErrors({});
    carouselRef.current?.scrollTo({ x: 0, animated: false });
  };

  const handleClose = () => { reset(); onClose(); };

  // Helper: phone sanitizer
  const sanitizePhone = (text: string) => text.replace(/[^0-9]/g, '').slice(0, 11);

  // ✅ NEW: Locate Book handler — reuses ReturnLocateScreen
  const handleLocateBook = () => {
    if (!assignedBarcode) {
      Alert.alert('No Barcode', 'Please select a book first to locate it.');
      return;
    }
    navigation.navigate('ReturnLocateScreen', { 
      barcode: assignedBarcode,
      hideConfirm: true,   // ← NEW: hides the "Book Located" confirm button
    });
  };

  function validate(): boolean {
    const e: Record<string, string> = {};
    const stepLabels = getStepLabels();
    const currentLabel = stepLabels[step] || '';

    if (step === 0) {
      // no-op
    } else if (currentLabel === 'Borrower') {
      if (!firstName.trim())  e.firstName  = 'First name is required';
      if (!lastName.trim())   e.lastName   = 'Last name is required';
      if (!middleName.trim()) e.middleName = 'Middle name is required';
      if (!email.trim())      e.email      = 'Email is required';
      else if (!/\S+@\S+\.\S+/.test(email)) e.email = 'Invalid email format';
      if (!phone.trim())      e.phone      = 'Phone is required';
      else if (!/^\d{11}$/.test(phone))     e.phone = 'Phone must be exactly 11 digits';
      if (!gender)            e.gender     = 'Please select a gender';
      if (!civilStatus)       e.civilStatus = 'Please select a civil status';

      // ✅ CHANGED: validate Date of Birth instead of typed age
      if (!dob)                         e.dob = 'Age is required — tap to select your birthday';
      else if (dob.getTime() > Date.now()) e.dob = 'Birthday cannot be in the future';
      else if (age === null || age < 1 || age > 120) e.dob = 'Age must be between 1 and 120';
    } else if (currentLabel === 'Valid ID') {
      if (!idType)            e.idType     = 'Please select an ID type';
      if (!idNumber.trim())   e.idNumber   = 'ID number is required';
    } else if (currentLabel === 'Address') {
      if (!city)              e.city       = 'Please select a city';
      if (!barangay)          e.barangay   = 'Please select a barangay';
      if (!street.trim())     e.street     = 'Street is required';
      if (!postalCode.trim()) e.postalCode = 'Postal code is required';
      else if (!/^\d+$/.test(postalCode))   e.postalCode = 'Postal code must be numeric';
      if (!country.trim())    e.country    = 'Country is required';
      if (!province.trim())   e.province   = 'Province is required';
    } else if (currentLabel === 'Patron Form') {
      const derivedFullName = [firstName, middleName, lastName].filter(Boolean).join(' ').trim();
      if (!derivedFullName) e.patronFullName = 'Full Name is required (fill Borrower info first)';
      if (!phone.trim())    e.patronPhone    = 'Phone is required (fill Borrower info first)';
      if (!street.trim() && !barangay.trim() && !city.trim()) e.patronAddress = 'Address is required';
      if (!status.trim())   e.status         = 'Status is required';

      if (!voucherFullName.trim()) e.voucherFullName = 'Voucher Full Name is required';
      if (!office.trim())          e.office          = 'Office / Department / School is required';
      if (!voucherPhone.trim())    e.voucherPhone    = 'Phone Number is required';
      else if (!/^\d{11}$/.test(voucherPhone)) e.voucherPhone = 'Phone Number must be exactly 11 digits';
      if (!voucherEmail.trim())    e.voucherEmail    = 'Email Account is required';
      else if (!/\S+@\S+\.\S+/.test(voucherEmail)) e.voucherEmail = 'Invalid email format';
    } else if (currentLabel === 'Book & Loan') {
      if (!bookId)            e.bookId     = 'Please select a book';
      if (!copyId)            e.copyId     = 'No available copy found for this book';
    }

    setErrors(e);
    return Object.keys(e).length === 0;
  }

  const nextStep = () => {
    if (validate()) {
      const newStep = Math.min(step + 1, maxStep);
      setStep(newStep);
      carouselRef.current?.scrollTo({ x: newStep * SCREEN_WIDTH, animated: true });
    }
  };

  const prevStep = () => {
    setErrors({});
    const newStep = Math.max(step - 1, 0);
    setStep(newStep);
    carouselRef.current?.scrollTo({ x: newStep * SCREEN_WIDTH, animated: true });
  };

  const onCarouselMomentumEnd = (e: any) => {
    const x = e.nativeEvent.contentOffset.x;
    const newStep = Math.round(x / SCREEN_WIDTH);
    if (newStep !== step && newStep >= 0 && newStep <= maxStep) {
      setStep(newStep);
      setErrors({});
    }
  };

  const handleSubmit = async () => {
    if (!validate()) return;
    setLoading(true);

    const combinedAddress = [street, barangay, city, province, country].filter(Boolean).join(', ');
    const derivedFullName = [firstName, middleName, lastName].filter(Boolean).join(' ').trim();

    const payload = {
      first_name: firstName,
      last_name: lastName,
      middle_name: middleName,
      email,
      phone,
      gender,
      civil_status: civilStatus,
      // ✅ CHANGED: age is auto-computed from the picked Date of Birth (DOB itself is not sent)
      age,
      id_type: idType,
      id_number: idNumber,
      city,
      barangay,
      street,
      postal_code: postalCode,
      country,
      province,
      full_name: derivedFullName,
      address:   combinedAddress,
      status,
      voucher_full_name: voucherFullName,
      office,
      voucher_phone: voucherPhone,
      voucher_email: voucherEmail,
      book_id: bookId,
      copy_id: copyId,
      type: loanType,
      due_date: dueDate,
    };

    try {
      if (loanType === 'borrowed_out') {
        await api.post('/admin/borrow-out-request', payload);
        Alert.alert(
          'Request Submitted',
          'This manual transaction has been sent for admin approval. You will be notified once it is reviewed.'
        );
      } else {
        await api.post('/admin/loans', payload);
        Alert.alert('Success', 'Borrowing record created successfully!');
      }
      handleClose();
    } catch (e: any) {
      const msg = e.response?.data?.message || 'Failed to submit. Please try again.';
      Alert.alert('Error', msg);
    } finally {
      setLoading(false);
    }
  };

  const renderStepByIndex = (index: number) => {
    const stepLabels = getStepLabels();
    const currentLabel = stepLabels[index] || '';

    // Step 0: Loan Type
    if (index === 0) {
      return (
        <>
          <SectionHeader icon="swap-horizontal-outline" title="Select Transaction" />
          <View style={s.toggle}>
            <TouchableOpacity
              style={[s.toggleBtn, loanType === 'borrowed_out' && s.toggleBtnActive]}
              onPress={() => setLoanType('borrowed_out')}
              activeOpacity={0.8}
            >
              <Ionicons name="home-outline" size={14} color={loanType === 'borrowed_out' ? C.white : C.muted} />
              <Text style={[s.toggleTxt, loanType === 'borrowed_out' && { color: C.white }]}>Borrowed Out</Text>
              <Text style={[s.toggleSub, loanType === 'borrowed_out' && { color: 'rgba(255,255,255,0.7)' }]}>5 days</Text>
            </TouchableOpacity>
            <TouchableOpacity
              style={[s.toggleBtn, loanType === 'borrowed_in' && s.toggleBtnInActive]}
              onPress={() => setLoanType('borrowed_in')}
              activeOpacity={0.8}
            >
              <Ionicons name="business-outline" size={14} color={loanType === 'borrowed_in' ? C.white : C.muted} />
              <Text style={[s.toggleTxt, loanType === 'borrowed_in' && { color: C.white }]}>Borrowed In</Text>
              <Text style={[s.toggleSub, loanType === 'borrowed_in' && { color: 'rgba(255,255,255,0.7)' }]}>max 8 hrs</Text>
            </TouchableOpacity>
          </View>
          <View style={s.infoBox}>
            <Ionicons name="information-circle-outline" size={15} color={C.blue} />
            <Text style={s.infoTxt}>
              {loanType === 'borrowed_out'
                ? 'Borrowed-Out require admin approval. The Patron’s Form and Voucher will be reviewed before submission.'
                : 'Borrowed-In Transaction are processed immediately without admin approval.'}
            </Text>
          </View>
        </>
      );
    }

    // Step 1: Borrower
    if (currentLabel === 'Borrower') {
      return (
        <>
          <SectionHeader icon="person-outline" title="Borrower Information" />
          <View style={s.row2}>
            <View style={{ flex: 1 }}>
              <Field label="First Name" required error={errors.firstName}>
                <TInput value={firstName} onChangeText={setFirstName} placeholder="Juan" icon="text-outline" />
              </Field>
            </View>
            <View style={{ flex: 1 }}>
              <Field label="Last Name" required error={errors.lastName}>
                <TInput value={lastName} onChangeText={setLastName} placeholder="Dela Cruz" icon="text-outline" />
              </Field>
            </View>
          </View>
          <Field label="Middle Name" required error={errors.middleName}>
            <TInput value={middleName} onChangeText={setMiddleName} placeholder="Santos" icon="text-outline" />
          </Field>
          <Field label="Email Address" required error={errors.email}>
            <TInput value={email} onChangeText={setEmail} placeholder="juan@email.com" icon="mail-outline" keyboardType="email-address" />
          </Field>
          <View style={s.row2}>
            <View style={{ flex: 1 }}>
              <Field label="Civil Status" required error={errors.civilStatus}>
                <PickerSheet
                  label="Select Civil Status"
                  value={civilStatus}
                  options={CIVIL_STATUS_OPTIONS}
                  onSelect={setCivilStatus}
                  placeholder="Select Status"
                />
              </Field>
            </View>
            <View style={{ flex: 1 }}>
              <Field label="Gender" required error={errors.gender}>
                <PickerSheet
                  label="Select Gender"
                  value={gender}
                  options={GENDER_OPTIONS}
                  onSelect={setGender}
                  placeholder="Select Gender"
                />
              </Field>
            </View>
          </View>

          <Field label="Phone" required error={errors.phone}>
            <TInput
              value={phone}
              onChangeText={(t: string) => setPhone(sanitizePhone(t))}
              placeholder="09XXXXXXXXX"
              icon="call-outline"
              keyboardType="numeric"
              maxLength={11}
            />
          </Field>

          {/* ✅ CHANGED: Date of Birth (picker) + Age (auto, read-only) */}
          {/* ✅ Single AGE field: tap → pick birthday → shows "21 years old" */}
          <Field label="Age" required error={errors.dob}>
            <DatePickerField
              label="Select Birthday"
              value={dob}
              onChange={(d) => {
                setDob(d);
                setErrors(prev => { const { dob: _omit, ...rest } = prev; return rest; });
              }}
              placeholder="Tap to select your birthday"
              displayText={
                age !== null && age >= 0
                  ? `${age} year${age === 1 ? '' : 's'} old`
                  : undefined
              }
              minimumDate={DOB_MIN_DATE}
              maximumDate={new Date()}
            />
          </Field>
        </>
      );
    }

    // Step 2: Valid ID
    if (currentLabel === 'Valid ID') {
      return (
        <>
          <SectionHeader icon="card-outline" title="Valid ID" />
          <Field label="ID Type" required error={errors.idType}>
            <PickerSheet
              label="Select ID Type"
              value={ID_TYPES.find(i => i.value === idType)?.label ?? ''}
              options={ID_TYPES.map(i => i.label)}
              onSelect={lbl => setIdType(ID_TYPES.find(i => i.label === lbl)?.value ?? '')}
              placeholder="Select ID Type"
            />
          </Field>
          <Field label="ID Number" required error={errors.idNumber}>
            <TInput value={idNumber} onChangeText={setIdNumber} placeholder="Enter ID number" icon="barcode-outline" />
          </Field>
          <View style={s.infoBox}>
            <Ionicons name="information-circle-outline" size={15} color={C.blue} />
            <Text style={s.infoTxt}>A photo of the ID is recorded during in‑person registration.</Text>
          </View>
        </>
      );
    }

    // Step 3: Address
    if (currentLabel === 'Address') {
      return (
        <>
          <SectionHeader icon="location-outline" title="Address Details" />
          <Field label="City / Municipality" required error={errors.city}>
            <PickerSheet
              label="Select City"
              value={city}
              options={PSGC.map(c => c.name)}
              onSelect={v => { setCity(v); setBarangay(''); }}
              placeholder="Select City"
            />
          </Field>
          <Field label="Barangay" required error={errors.barangay}>
            <PickerSheet
              label="Select Barangay"
              value={barangay}
              options={cityBarangays}
              onSelect={setBarangay}
              placeholder={city ? 'Select Barangay' : 'Select a city first'}
            />
          </Field>
          <Field label="Street / Purok / Sitio" required error={errors.street}>
            <TInput value={street} onChangeText={setStreet} placeholder="e.g. Purok 3, Rizal St." icon="map-outline" />
          </Field>
          <View style={s.row2}>
            <View style={{ flex: 1 }}>
              <Field label="Postal Code" required error={errors.postalCode}>
                <TInput value={postalCode} onChangeText={setPostalCode} placeholder="e.g. 9000" icon="mail-open-outline" keyboardType="numeric" maxLength={6} />
              </Field>
            </View>
            <View style={{ flex: 1 }}>
              <Field label="Country" required error={errors.country}>
                <TInput value={country} onChangeText={setCountry} placeholder="e.g. Philippines" icon="globe-outline" />
              </Field>
            </View>
          </View>
          <Field label="Province" required error={errors.province}>
            <TInput value={province} onChangeText={setProvince} placeholder="e.g. Misamis Oriental" icon="location-outline" />
          </Field>
        </>
      );
    }

    // Step 4: Patron Form
    if (currentLabel === 'Patron Form') {
      const combinedAddress = [street, barangay, city, province, country].filter(Boolean).join(', ');
      const derivedFullName = [firstName, middleName, lastName].filter(Boolean).join(' ').trim();

      return (
        <>
          <SectionHeader icon="clipboard-outline" title="Library Patron's Profile" />

          <Field label="Full Name" required error={errors.patronFullName}>
            <TInput
              value={derivedFullName}
              editable={false}
              placeholder="Full Name (auto-filled from Borrower)"
              icon="person-outline"
            />
          </Field>

          <Field label="Phone / Contact No." required error={errors.patronPhone}>
            <TInput
              value={phone}
              editable={false}
              placeholder="Phone (auto-filled from Borrower)"
              icon="call-outline"
            />
          </Field>

          <Field label="Address" required error={errors.patronAddress}>
            <View style={[s.inputWrap, { alignItems: 'flex-start', paddingTop: 10, minHeight: 60 }]}>
              <Ionicons name="location-outline" size={15} color={C.muted} style={{ marginTop: 2 }} />
              <TextInput
                style={[s.input, { textAlignVertical: 'top', minHeight: 60 }]}
                value={combinedAddress}
                onChangeText={() => {}}
                placeholder="Complete Address"
                placeholderTextColor={C.muted}
                multiline
                numberOfLines={3}
                editable={false}
              />
            </View>
          </Field>

          <Field label="Status (Student / Senior Citizen / Researcher / Other)" required error={errors.status}>
            <TInput
              value={status}
              onChangeText={setStatus}
              placeholder="e.g. Student"
              icon="person-outline"
            />
          </Field>

          <View style={s.sectionDivider}>
            <Text style={s.sectionDividerTxt}>VOUCHER</Text>
          </View>

          <Field label="Full Name" required error={errors.voucherFullName}>
            <TInput
              value={voucherFullName}
              onChangeText={setVoucherFullName}
              placeholder="Enter voucher's full name"
              icon="person-outline"
            />
          </Field>

          <Field label="Office / Department / School" required error={errors.office}>
            <TInput
              value={office}
              onChangeText={setOffice}
              placeholder="e.g. Department of Education"
              icon="business-outline"
            />
          </Field>

          <Field label="Phone Number" required error={errors.voucherPhone}>
            <TInput
              value={voucherPhone}
              onChangeText={(t: string) => setVoucherPhone(sanitizePhone(t))}
              placeholder="09XXXXXXXXX"
              keyboardType="numeric"
              maxLength={11}
              icon="call-outline"
            />
          </Field>

          <Field label="Email Account" required error={errors.voucherEmail}>
            <TInput
              value={voucherEmail}
              onChangeText={setVoucherEmail}
              placeholder="voucher@email.com"
              keyboardType="email-address"
              icon="mail-outline"
            />
          </Field>

          <View style={s.infoBox}>
            <Ionicons name="information-circle-outline" size={15} color={C.blue} />
            <Text style={s.infoTxt}>
              Please verify and complete all Patron and Voucher information. This form will be sent for admin approval.
            </Text>
          </View>
        </>
      );
    }

    // Step 5 (or 4): Book & Loan
    if (currentLabel === 'Book & Loan') {
      return (
        <>
          <SectionHeader icon="book-outline" title="Loan Information" />

          <Field label="Search Book" required error={errors.bookId}>
            <View style={s.inputWrap}>
              {booksLoading
                ? <ActivityIndicator size="small" color={C.midGreen} />
                : <Ionicons name="search-outline" size={15} color={C.muted} />
              }
              <TextInput
                style={s.input}
                value={bookQuery}
                onChangeText={q => {
                  setBookQuery(q);
                  setShowDropdown(true);
                  if (selectedBook && q !== selectedBook.title) {
                    setSelectedBook(null);
                    setBookId('');
                    setAssignedBarcode('');
                    setCopyId('');
                    setCopies([]);
                    setNoCopies(false);
                  }
                }}
                onFocus={() => setShowDropdown(true)}
                placeholder={booksLoading ? 'Loading books…' : 'Type title or author to search…'}
                placeholderTextColor={C.muted}
                editable={!booksLoading}
                autoCapitalize="none"
              />
              {bookQuery.length > 0 && (
                <TouchableOpacity onPress={clearBook} hitSlop={{ top: 8, bottom: 8, left: 8, right: 8 }}>
                  <Ionicons name="close-circle" size={17} color={C.muted} />
                </TouchableOpacity>
              )}
            </View>

            {showDropdown && !selectedBook && !booksLoading && (
              <View style={s.dropdown}>
                {filteredBooks.length === 0 ? (
                  <View style={s.dropdownEmpty}>
                    <Ionicons name="search-outline" size={18} color={C.muted} />
                    <Text style={s.dropdownEmptyTxt}>
                      {bookQuery.trim() ? `No books found for "${bookQuery}"` : 'No books available'}
                    </Text>
                  </View>
                ) : (
                  <ScrollView style={{ maxHeight: 240 }} nestedScrollEnabled showsVerticalScrollIndicator={false}>
                    {filteredBooks.slice(0, 20).map((bk, idx) => (
                      <TouchableOpacity
                        key={bk.id}
                        style={[
                          s.dropdownItem,
                          idx < filteredBooks.slice(0, 20).length - 1 && s.dropdownItemBorder,
                        ]}
                        onPress={() => handleSelectBook(bk)}
                        activeOpacity={0.7}
                      >
                        <View style={s.dropdownItemIcon}>
                          <Ionicons name="book-outline" size={14} color={C.midGreen} />
                        </View>
                        <View style={{ flex: 1 }}>
                          <Text style={s.dropdownItemTitle} numberOfLines={1}>{bk.title}</Text>
                          <Text style={s.dropdownItemSub}>{bk.author} · {bk.total_copies} copies</Text>
                        </View>
                        <Ionicons name="chevron-forward" size={13} color={C.muted} />
                      </TouchableOpacity>
                    ))}
                    {filteredBooks.length > 20 && (
                      <View style={s.dropdownMore}>
                        <Text style={s.dropdownMoreTxt}>+{filteredBooks.length - 20} more — keep typing to narrow</Text>
                      </View>
                    )}
                  </ScrollView>
                )}
              </View>
            )}
          </Field>

          {selectedBook && (
            <View style={s.bookCard}>
              <View style={s.bookCardInner}>
                <View style={s.bookCardIcon}>
                  <Ionicons name="book" size={20} color={C.midGreen} />
                </View>
                <View style={{ flex: 1 }}>
                  <Text style={s.bookCardTitle} numberOfLines={2}>{selectedBook.title}</Text>
                  <Text style={s.bookCardAuthor}>{selectedBook.author}</Text>
                  <Text style={s.bookCardCopies}>{selectedBook.total_copies} total copies</Text>
                </View>
              </View>
              <TouchableOpacity style={s.bookCardRemove} onPress={clearBook}>
                <Ionicons name="close" size={14} color={C.red} />
              </TouchableOpacity>
            </View>
          )}

          <Field label="Assigned Copy Barcode" required error={errors.copyId}>
            {fetchingBarcode ? (
              <View style={[s.barcodeBox, s.barcodeBoxLoading]}>
                <ActivityIndicator size="small" color={C.midGreen} />
                <Text style={s.barcodeLoadingTxt}>Fetching available copy…</Text>
              </View>
            ) : noCopies ? (
              <View style={[s.barcodeBox, s.barcodeBoxError]}>
                <Ionicons name="warning-outline" size={18} color={C.red} />
                <View style={{ flex: 1 }}>
                  <Text style={[s.barcodeVal, { color: C.red }]}>No copies available</Text>
                  <Text style={s.barcodeHint}>All copies of this book are currently borrowed.</Text>
                </View>
              </View>
            ) : assignedBarcode ? (
              <View style={[s.barcodeBox, s.barcodeBoxActive]}>
                <Ionicons name="barcode-outline" size={24} color={C.midGreen} />
                <View style={{ flex: 1 }}>
                  <Text style={s.barcodeVal}>{assignedBarcode}</Text>
                  <Text style={s.barcodeHint}>
                    Copy {copies.findIndex(c => String(c.id) === copyId) + 1} of {copies.length} available · auto-assigned
                  </Text>
                </View>
                <View style={s.barcodeCheck}>
                  <Ionicons name="checkmark-circle" size={20} color={C.brightGreen} />
                </View>
              </View>
            ) : (
              <View style={[s.barcodeBox, s.barcodeBoxEmpty]}>
                <Ionicons name="barcode-outline" size={22} color={C.muted} />
                <Text style={s.barcodeEmptyTxt}>Select a book above to auto‑assign a barcode</Text>
              </View>
            )}

            {copies.length > 1 && assignedBarcode && (
              <View style={{ marginTop: 10 }}>
                <Text style={s.chipsLabel}>Switch to another copy:</Text>
                <ScrollView horizontal showsHorizontalScrollIndicator={false}>
                  <View style={{ flexDirection: 'row', gap: 6, paddingVertical: 2 }}>
                    {copies.map(cp => (
                      <TouchableOpacity
                        key={cp.id}
                        style={[s.chip, String(cp.id) === copyId && s.chipActive]}
                        onPress={() => { setCopyId(String(cp.id)); setAssignedBarcode(cp.barcode); }}
                      >
                        <Ionicons
                          name="barcode-outline"
                          size={11}
                          color={String(cp.id) === copyId ? C.white : C.muted}
                        />
                        <Text style={[s.chipTxt, String(cp.id) === copyId && { color: C.white }]}>
                          {cp.barcode}
                        </Text>
                      </TouchableOpacity>
                    ))}
                  </View>
                </ScrollView>
              </View>
            )}
          </Field>

          {/* ✅ NEW: Locate Book Button */}
          {assignedBarcode ? (
            <TouchableOpacity style={s.locateBtn} onPress={handleLocateBook} activeOpacity={0.82}>
              <View style={s.locateBtnIcon}>
                <Ionicons name="map-outline" size={17} color={C.deepGreen} />
              </View>
              <View style={{ flex: 1 }}>
                <Text style={s.locateBtnTxt}>Locate Book on Shelf</Text>
                <Text style={s.locateBtnSub}>View the exact shelf location on the floor map</Text>
              </View>
              <Ionicons name="chevron-forward" size={15} color={C.midGreen} />
            </TouchableOpacity>
          ) : (
            <View style={[s.locateBtn, { opacity: 0.45 }]}>
              <View style={s.locateBtnIcon}>
                <Ionicons name="map-outline" size={17} color={C.deepGreen} />
              </View>
              <View style={{ flex: 1 }}>
                <Text style={s.locateBtnTxt}>Locate Book on Shelf</Text>
                <Text style={s.locateBtnSub}>Select a book above to enable this</Text>
              </View>
            </View>
          )}

          <Field label="Due Date & Time">
            <View style={[s.inputWrap, { opacity: 0.75 }]}>
              <Ionicons name="time-outline" size={15} color={C.muted} />
              <Text style={[s.input, { color: C.charcoal }]}>
                {formatDueDateDisplay(dueDate)}
              </Text>
              <Text style={s.autoBadge}>auto</Text>
            </View>
            <Text style={s.hint}>Calculated automatically. Adjust at the counter if needed.</Text>
          </Field>
        </>
      );
    }

    return null;
  };

  return (
    <Modal visible={visible} animationType="slide" transparent onRequestClose={handleClose}>
      <View style={s.overlay}>
        <View style={s.sheet}>
          <View style={s.handle} />

          <View style={s.head}>
            <View style={s.headLeft}>
              <View style={s.headIcon}>
                <Ionicons name="add-circle-outline" size={18} color={C.midGreen} />
              </View>
              <View>
                <Text style={s.title}>New Borrowing</Text>
                <Text style={s.subtitle}>Manual Entry · Swipe to navigate</Text>
              </View>
            </View>
            <TouchableOpacity style={s.closeBtn} onPress={handleClose}>
              <Ionicons name="close" size={18} color={C.deepGreen} />
            </TouchableOpacity>
          </View>

          <StepBar step={step} totalSteps={totalSteps} labels={getStepLabels()} />

          <ScrollView
            ref={carouselRef}
            horizontal
            pagingEnabled
            showsHorizontalScrollIndicator={false}
            onMomentumScrollEnd={onCarouselMomentumEnd}
            keyboardShouldPersistTaps="handled"
            scrollEventThrottle={16}
            style={s.carousel}
          >
            {getStepLabels().map((_, i) => (
              <View key={i} style={{ width: SCREEN_WIDTH }}>
                <ScrollView
                  contentContainerStyle={s.body}
                  showsVerticalScrollIndicator={false}
                  keyboardShouldPersistTaps="handled"
                >
                  {renderStepByIndex(i)}
                  <View style={{ height: 24 }} />
                </ScrollView>
              </View>
            ))}
          </ScrollView>

          <View style={s.navBar}>
            {step > 0 && (
              <TouchableOpacity style={s.backBtn} onPress={prevStep}>
                <Ionicons name="arrow-back" size={16} color={C.midGreen} />
                <Text style={s.backTxt}>Back</Text>
              </TouchableOpacity>
            )}
            <View style={{ flex: 1 }} />
            {step < maxStep ? (
              <TouchableOpacity style={s.nextBtn} onPress={nextStep}>
                <Text style={s.nextTxt}>Next</Text>
                <Ionicons name="arrow-forward" size={16} color={C.white} />
              </TouchableOpacity>
            ) : (
              <TouchableOpacity
                style={[s.submitBtn, (loading || !copyId) && { opacity: 0.6 }]}
                onPress={handleSubmit}
                disabled={loading || !copyId}
              >
                {loading
                  ? <ActivityIndicator size="small" color={C.white} />
                  : <>
                      <Ionicons name="checkmark-circle-outline" size={17} color={C.white} />
                      <Text style={s.submitTxt}>
                        {loanType === 'borrowed_out' ? 'Submit for Approval' : 'Submit Borrowing'}
                      </Text>
                    </>
                }
              </TouchableOpacity>
            )}
          </View>
        </View>
      </View>
    </Modal>
  );
}

/* ─── Styles ─── */
const s = StyleSheet.create({
  overlay: { flex: 1, backgroundColor: 'rgba(0,0,0,0.45)', justifyContent: 'flex-end' },
  sheet:   { backgroundColor: C.white, borderTopLeftRadius: 24, borderTopRightRadius: 24, maxHeight: '95%', height: '95%', shadowColor: '#000', shadowOpacity: 0.2, shadowRadius: 20, shadowOffset: { width: 0, height: -4 }, elevation: 12 },
  handle:  { width: 38, height: 4, borderRadius: 2, backgroundColor: C.border, alignSelf: 'center', marginTop: 10, marginBottom: 4 },

  head:    { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', padding: 16, borderBottomWidth: 1, borderBottomColor: C.border },
  headLeft:{ flexDirection: 'row', alignItems: 'center', gap: 10 },
  headIcon:{ width: 38, height: 38, borderRadius: 10, backgroundColor: C.lightGreen, alignItems: 'center', justifyContent: 'center' },
  title:   { fontSize: 16, fontWeight: '800', color: C.deepGreen },
  subtitle:{ fontSize: 11, color: C.muted, marginTop: 1 },
  closeBtn:{ width: 32, height: 32, borderRadius: 9, backgroundColor: C.paleGreen, alignItems: 'center', justifyContent: 'center' },

  stepBar:      { flexDirection: 'row', paddingHorizontal: 16, paddingVertical: 12, borderBottomWidth: 1, borderBottomColor: C.border, backgroundColor: C.bg },
  stepItem:     { flexDirection: 'row', alignItems: 'center', flex: 1 },
  stepCircle:   { width: 22, height: 22, borderRadius: 11, backgroundColor: C.border, alignItems: 'center', justifyContent: 'center' },
  stepCurrent:  { backgroundColor: C.midGreen },
  stepDone:     { backgroundColor: C.brightGreen },
  stepNum:      { fontSize: 10, fontWeight: '700', color: C.muted },
  stepLbl:      { fontSize: 9, fontWeight: '600', color: C.muted, marginLeft: 4, marginRight: 2 },
  stepLine:     { flex: 1, height: 1.5, backgroundColor: C.border, marginHorizontal: 2 },
  stepLineDone: { backgroundColor: C.brightGreen },

  carousel: { flex: 1 },

  body: { padding: 18, paddingBottom: 10 },

  sectionHead:    { flexDirection: 'row', alignItems: 'center', gap: 8, marginBottom: 14, paddingBottom: 10, borderBottomWidth: 1, borderBottomColor: C.border },
  sectionIconWrap:{ width: 28, height: 28, borderRadius: 8, backgroundColor: C.lightGreen, alignItems: 'center', justifyContent: 'center' },
  sectionTitle:   { fontSize: 13, fontWeight: '800', color: C.deepGreen },

  sectionDivider: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'center',
    marginTop: 22, marginBottom: 14,
    paddingTop: 16,
    borderTopWidth: 1, borderTopColor: C.border,
  },
  sectionDividerTxt: {
    fontSize: 14, fontWeight: '800', color: C.deepGreen,
    letterSpacing: 1.2,
  },

  fieldWrap: { marginBottom: 12 },
  fieldLbl:  { fontSize: 11, fontWeight: '700', color: C.muted, textTransform: 'uppercase', letterSpacing: 0.4, marginBottom: 5 },
  fieldErr:  { fontSize: 11, color: C.red, marginTop: 3 },
  hint:      { fontSize: 10, color: C.muted, marginTop: 3 },

  inputWrap: { flexDirection: 'row', alignItems: 'center', gap: 10, borderWidth: 1.5, borderColor: C.border, borderRadius: 10, paddingHorizontal: 12, paddingVertical: 10, backgroundColor: C.paleGreen },
  input:     { flex: 1, fontSize: 13, color: C.charcoal },
  row2:      { flexDirection: 'row', gap: 10 },

  // ✅ NEW: read-only auto Age box + shared "auto" badge
  ageBox:    { backgroundColor: C.lightGreen, paddingVertical: 11 },
  autoBadge: { fontSize: 10, color: C.muted, backgroundColor: C.lightGreen, paddingHorizontal: 6, paddingVertical: 2, borderRadius: 5, overflow: 'hidden' },

  dropdown:          { borderWidth: 1.5, borderColor: C.border, borderRadius: 12, backgroundColor: C.white, marginTop: 4, overflow: 'hidden', shadowColor: '#000', shadowOpacity: 0.08, shadowRadius: 8, shadowOffset: { width: 0, height: 3 }, elevation: 4 },
  dropdownItem:      { flexDirection: 'row', alignItems: 'center', gap: 10, paddingHorizontal: 14, paddingVertical: 12 },
  dropdownItemBorder:{ borderBottomWidth: 1, borderBottomColor: C.border },
  dropdownItemIcon:  { width: 30, height: 30, borderRadius: 8, backgroundColor: C.lightGreen, alignItems: 'center', justifyContent: 'center', flexShrink: 0 },
  dropdownItemTitle: { fontSize: 13, fontWeight: '700', color: C.charcoal },
  dropdownItemSub:   { fontSize: 11, color: C.muted, marginTop: 1 },
  dropdownEmpty:     { flexDirection: 'row', alignItems: 'center', gap: 8, padding: 18, justifyContent: 'center' },
  dropdownEmptyTxt:  { fontSize: 13, color: C.muted },
  dropdownMore:      { paddingHorizontal: 14, paddingVertical: 10, backgroundColor: C.bg, alignItems: 'center' },
  dropdownMoreTxt:   { fontSize: 11, color: C.muted },

  bookCard:       { flexDirection: 'row', alignItems: 'flex-start', backgroundColor: C.lightGreen, borderRadius: 12, borderWidth: 1.5, borderColor: C.border, padding: 12, marginBottom: 4 },
  bookCardInner:  { flexDirection: 'row', gap: 10, flex: 1 },
  bookCardIcon:   { width: 40, height: 40, borderRadius: 10, backgroundColor: C.white, alignItems: 'center', justifyContent: 'center', flexShrink: 0 },
  bookCardTitle:  { fontSize: 13, fontWeight: '800', color: C.deepGreen },
  bookCardAuthor: { fontSize: 11, color: C.muted, marginTop: 2 },
  bookCardCopies: { fontSize: 10, color: C.midGreen, fontWeight: '600', marginTop: 3 },
  bookCardRemove: { width: 28, height: 28, borderRadius: 14, backgroundColor: '#fee2e2', alignItems: 'center', justifyContent: 'center', marginLeft: 6, flexShrink: 0 },

  barcodeBox:        { flexDirection: 'row', alignItems: 'center', gap: 12, borderRadius: 12, borderWidth: 1.5, paddingHorizontal: 14, paddingVertical: 14 },
  barcodeBoxActive:  { backgroundColor: C.paleGreen, borderColor: C.midGreen },
  barcodeBoxEmpty:   { backgroundColor: C.bg, borderColor: C.border, borderStyle: 'dashed' },
  barcodeBoxLoading: { backgroundColor: C.bg, borderColor: C.border },
  barcodeBoxError:   { backgroundColor: C.redLight, borderColor: '#fca5a5' },
  barcodeVal:        { fontSize: 16, fontWeight: '800', color: C.deepGreen, letterSpacing: 0.8 },
  barcodeHint:       { fontSize: 10, color: C.muted, marginTop: 3 },
  barcodeCheck:      { width: 30, height: 30, borderRadius: 15, backgroundColor: C.lightGreen, alignItems: 'center', justifyContent: 'center' },
  barcodeEmptyTxt:   { fontSize: 13, color: C.muted, flex: 1 },
  barcodeLoadingTxt: { fontSize: 13, color: C.muted },

  chipsLabel: { fontSize: 11, color: C.muted, fontWeight: '600', marginBottom: 5 },
  chip:       { flexDirection: 'row', alignItems: 'center', gap: 4, paddingHorizontal: 12, paddingVertical: 6, borderRadius: 8, borderWidth: 1.5, borderColor: C.border, backgroundColor: C.bg },
  chipActive: { backgroundColor: C.midGreen, borderColor: C.midGreen },
  chipTxt:    { fontSize: 12, fontWeight: '700', color: C.muted },

  // ✅ NEW: Locate Book button styles
  locateBtn: {
    flexDirection: 'row', alignItems: 'center', gap: 12,
    backgroundColor: C.lightGreen,
    borderWidth: 1.5, borderColor: C.border,
    borderRadius: 12, padding: 14,
    marginBottom: 14,
  },
  locateBtnIcon: {
    width: 36, height: 36, borderRadius: 10,
    backgroundColor: C.white, borderWidth: 1, borderColor: C.border,
    alignItems: 'center', justifyContent: 'center', flexShrink: 0,
  },
  locateBtnTxt: { fontSize: 13, fontWeight: '800', color: C.deepGreen },
  locateBtnSub: { fontSize: 11, color: C.muted, marginTop: 2 },

  toggle:          { flexDirection: 'row', borderRadius: 12, overflow: 'hidden', borderWidth: 1.5, borderColor: C.border, marginBottom: 14 },
  toggleBtn:       { flex: 1, alignItems: 'center', justifyContent: 'center', paddingVertical: 12, backgroundColor: C.paleGreen, gap: 2 },
  toggleBtnActive: { backgroundColor: C.deepGreen },
  toggleBtnInActive:{ backgroundColor: C.midGreen },
  toggleTxt:       { fontSize: 12, fontWeight: '700', color: C.muted },
  toggleSub:       { fontSize: 9, color: C.muted },

  infoBox: { flexDirection: 'row', alignItems: 'flex-start', gap: 8, backgroundColor: C.blueLight, borderRadius: 10, padding: 12, marginTop: 8, borderWidth: 1, borderColor: '#bfdbfe' },
  infoTxt: { flex: 1, fontSize: 12, color: '#1e40af', lineHeight: 18 },

  pickerBtn:       { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', borderWidth: 1.5, borderColor: C.border, borderRadius: 10, paddingHorizontal: 12, paddingVertical: 11, backgroundColor: C.paleGreen },
  pickerTxt:       { fontSize: 13, color: C.charcoal, flex: 1, marginRight: 6 },
  pickerOverlay:   { flex: 1, backgroundColor: 'rgba(0,0,0,0.3)' },
  pickerSheet:     { backgroundColor: C.white, borderTopLeftRadius: 20, borderTopRightRadius: 20, padding: 16 },
  pickerHandle:    { width: 36, height: 4, borderRadius: 2, backgroundColor: C.border, alignSelf: 'center', marginBottom: 12 },
  pickerHead:      { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 12 },
  pickerHeadTxt:   { fontSize: 14, fontWeight: '800', color: C.deepGreen },
  pickerItem:      { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', paddingVertical: 12, borderBottomWidth: 1, borderBottomColor: C.border },
  pickerItemActive:{ backgroundColor: C.paleGreen, paddingHorizontal: 8, borderRadius: 8 },
  pickerItemTxt:   { fontSize: 13, color: C.charcoal },

  // ✅ NEW: iOS date picker sheet buttons
  dateCancelTxt: { fontSize: 14, fontWeight: '600', color: C.muted },
  dateDoneTxt:   { fontSize: 14, fontWeight: '800', color: C.midGreen },

  navBar:   { flexDirection: 'row', alignItems: 'center', paddingHorizontal: 18, paddingVertical: 14, borderTopWidth: 1, borderTopColor: C.border, backgroundColor: C.white, gap: 10 },
  backBtn:  { flexDirection: 'row', alignItems: 'center', gap: 6, paddingVertical: 12, paddingHorizontal: 16, borderRadius: 12, borderWidth: 1.5, borderColor: C.border, backgroundColor: C.paleGreen },
  backTxt:  { fontSize: 13, fontWeight: '700', color: C.midGreen },
  nextBtn:  { flexDirection: 'row', alignItems: 'center', gap: 6, paddingVertical: 12, paddingHorizontal: 20, borderRadius: 12, backgroundColor: C.midGreen },
  nextTxt:  { fontSize: 13, fontWeight: '700', color: C.white },
  submitBtn:{ flex: 1, flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8, paddingVertical: 13, borderRadius: 12, backgroundColor: C.deepGreen },
  submitTxt:{ fontSize: 13, fontWeight: '800', color: C.white },
}); 