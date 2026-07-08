import React, { useState } from 'react';
import { View, Text, TextInput, TouchableOpacity, StyleSheet, Alert } from 'react-native';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { RootStackParamList } from '../navigation/AppNavigator';

type DamageScreenProps = {
  navigation: NativeStackNavigationProp<RootStackParamList, 'DamageScreen'>;
};

export default function DamageScreen({ navigation }: DamageScreenProps) {
  const [barcode, setBarcode] = useState('');
  const [description, setDescription] = useState('');

  const handleSubmit = () => {
    Alert.alert('Report Sent', 'Damage report has been submitted (placeholder)');
    navigation.goBack();
  };

  return (
    <View style={styles.container}>
      <Text style={styles.title}>Report Damaged Book</Text>
      <TextInput
        style={styles.input}
        placeholder="Book Barcode"
        value={barcode}
        onChangeText={setBarcode}
      />
      <TextInput
        style={[styles.input, styles.textArea]}
        placeholder="Description of damage"
        value={description}
        onChangeText={setDescription}
        multiline
        numberOfLines={4}
      />
      <TouchableOpacity style={styles.submitButton} onPress={handleSubmit}>
        <Text style={styles.submitText}>Submit Report</Text>
      </TouchableOpacity>
      <TouchableOpacity style={styles.backButton} onPress={() => navigation.goBack()}>
        <Text style={styles.backButtonText}>← Back</Text>
      </TouchableOpacity>
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, padding: 20, backgroundColor: '#f8fafc' },
  title: { fontSize: 28, fontWeight: 'bold', marginBottom: 20, textAlign: 'center' },
  input: { borderWidth: 1, borderColor: '#ccc', borderRadius: 8, padding: 12, marginBottom: 15, backgroundColor: '#fff' },
  textArea: { height: 100, textAlignVertical: 'top' },
  submitButton: { backgroundColor: '#dc2626', paddingVertical: 12, borderRadius: 8, alignItems: 'center', marginBottom: 10 },
  submitText: { color: '#fff', fontSize: 16, fontWeight: 'bold' },
  backButton: { backgroundColor: '#0a192f', paddingVertical: 12, borderRadius: 8, alignItems: 'center' },
  backButtonText: { color: '#fff', fontSize: 16 },
});