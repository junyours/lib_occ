import React, { useState, useEffect } from 'react';
import { Alert, Modal, View, Text, TouchableOpacity, StyleSheet, Dimensions } from 'react-native';

const { width } = Dimensions.get('window');

let globalShowAlert: any = null;

const originalAlert = Alert.alert;
Alert.alert = (title: string, message?: string, buttons?: any[], options?: any) => {
    if (globalShowAlert) {
        globalShowAlert(title, message, buttons);
    } else {
        originalAlert(title, message, buttons, options);
    }
};

export const GlobalAlert = () => {
    const [visible, setVisible] = useState(false);
    const [config, setConfig] = useState<any>({});

    useEffect(() => {
        globalShowAlert = (title: string, message?: string, buttons?: any[]) => {
            setConfig({ title, message, buttons });
            setVisible(true);
        };
        return () => { globalShowAlert = null; };
    }, []);

    if (!visible) return null;

    const handlePress = (onPress?: () => void) => {
        setVisible(false);
        if (onPress) onPress();
    };

    const currentButtons = config.buttons && config.buttons.length > 0
        ? config.buttons
        : [{ text: 'OK', onPress: () => { } }];

    return (
        <Modal transparent animationType="fade" visible={visible} onRequestClose={() => setVisible(false)}>
            <View style={styles.overlay}>
                <View style={styles.dialog}>
                    <Text style={styles.title}>{config.title}</Text>
                    {config.message ? <Text style={styles.message}>{config.message}</Text> : null}

                    <View style={styles.buttonContainer}>
                        {currentButtons.map((btn: any, i: number) => (
                            <TouchableOpacity
                                key={i}
                                onPress={() => handlePress(btn.onPress)}
                                style={[
                                    styles.button,
                                    btn.style === 'cancel' || btn.style === 'destructive' ? styles.cancelButton : styles.confirmButton
                                ]}
                            >
                                <Text style={[
                                    styles.buttonText,
                                    btn.style === 'cancel' || btn.style === 'destructive' ? styles.cancelText : styles.confirmText
                                ]}>
                                    {btn.text}
                                </Text>
                            </TouchableOpacity>
                        ))}
                    </View>
                </View>
            </View>
        </Modal>
    );
};

const styles = StyleSheet.create({
    overlay: { flex: 1, backgroundColor: 'rgba(0,0,0,0.4)', justifyContent: 'center', alignItems: 'center' },
    dialog: { width: Math.min(width - 40, 360), backgroundColor: '#fff', borderRadius: 16, padding: 24, paddingBottom: 16, shadowColor: '#000', shadowOffset: { width: 0, height: 2 }, shadowOpacity: 0.1, shadowRadius: 8, elevation: 5 },
    title: { fontSize: 18, fontWeight: 'bold', color: '#111827', marginBottom: 8, textAlign: 'center' },
    message: { fontSize: 14, color: '#4b5563', textAlign: 'center', marginBottom: 24, lineHeight: 20 },
    buttonContainer: { flexDirection: 'row', justifyContent: 'center', gap: 10, flexWrap: 'wrap' },
    button: { paddingVertical: 10, paddingHorizontal: 20, borderRadius: 8, minWidth: 90, alignItems: 'center' },
    confirmButton: { backgroundColor: '#10b981' },
    cancelButton: { backgroundColor: '#f3f4f6' },
    buttonText: { fontSize: 14, fontWeight: '600' },
    confirmText: { color: '#fff' },
    cancelText: { color: '#4b5563' }
});
