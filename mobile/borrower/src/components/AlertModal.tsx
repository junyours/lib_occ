import React, { useState, useCallback } from 'react';
import {
    Modal,
    View,
    Text,
    TouchableOpacity,
    StyleSheet,
    Dimensions,
} from 'react-native';

const { width } = Dimensions.get('window');

export type AlertButton = {
    text: string;
    onPress?: () => void;
    style?: 'default' | 'cancel' | 'destructive';
};

type AlertConfig = {
    title: string;
    message?: string;
    buttons?: AlertButton[];
};

// ─── Hook ────────────────────────────────────────────────────────────────────
export function useAlert() {
    const [config, setConfig] = useState<AlertConfig | null>(null);

    const showAlert = useCallback(
        (title: string, message?: string, buttons?: AlertButton[]) => {
            setConfig({ title, message, buttons });
        },
        []
    );

    const hideAlert = useCallback(() => setConfig(null), []);

    return { alertConfig: config, showAlert, hideAlert };
}

// ─── Component ───────────────────────────────────────────────────────────────
type Props = {
    config: AlertConfig | null;
    onClose: () => void;
};

export const AlertModal = ({ config, onClose }: Props) => {
    if (!config) return null;

    const buttons =
        config.buttons && config.buttons.length > 0
            ? config.buttons
            : [{ text: 'OK', onPress: undefined }];

    const handlePress = (btn: AlertButton) => {
        onClose();
        if (btn.onPress) btn.onPress();
    };

    const isDestructive = (btn: AlertButton) =>
        btn.style === 'destructive';
    const isCancel = (btn: AlertButton) =>
        btn.style === 'cancel';

    return (
        <Modal
            transparent
            animationType="fade"
            visible={!!config}
            onRequestClose={onClose}
        >
            <View style={styles.overlay}>
                <View style={styles.dialog}>
                    <Text style={styles.title}>{config.title}</Text>
                    {config.message ? (
                        <Text style={styles.message}>{config.message}</Text>
                    ) : null}

                    <View style={[styles.buttonRow, buttons.length > 2 && styles.buttonCol]}>
                        {buttons.map((btn, i) => (
                            <TouchableOpacity
                                key={i}
                                style={[
                                    styles.button,
                                    isDestructive(btn) && styles.destructiveButton,
                                    isCancel(btn) && styles.cancelButton,
                                    !isDestructive(btn) && !isCancel(btn) && styles.confirmButton,
                                ]}
                                onPress={() => handlePress(btn)}
                                activeOpacity={0.8}
                            >
                                <Text
                                    style={[
                                        styles.buttonText,
                                        isDestructive(btn) && styles.destructiveText,
                                        isCancel(btn) && styles.cancelText,
                                        !isDestructive(btn) && !isCancel(btn) && styles.confirmText,
                                    ]}
                                >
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
    overlay: {
        flex: 1,
        backgroundColor: 'rgba(0,0,0,0.45)',
        justifyContent: 'center',
        alignItems: 'center',
    },
    dialog: {
        width: Math.min(width - 48, 340),
        backgroundColor: '#fff',
        borderRadius: 18,
        paddingHorizontal: 24,
        paddingTop: 28,
        paddingBottom: 20,
        shadowColor: '#000',
        shadowOffset: { width: 0, height: 4 },
        shadowOpacity: 0.15,
        shadowRadius: 12,
        elevation: 8,
    },
    title: {
        fontSize: 18,
        fontWeight: '700',
        color: '#111827',
        textAlign: 'center',
        marginBottom: 10,
    },
    message: {
        fontSize: 14,
        color: '#4b5563',
        textAlign: 'center',
        lineHeight: 21,
        marginBottom: 24,
    },
    buttonRow: {
        flexDirection: 'row',
        justifyContent: 'center',
        gap: 10,
        flexWrap: 'wrap',
        marginTop: 4,
    },
    buttonCol: {
        flexDirection: 'column',
        gap: 8,
    },
    button: {
        flex: 1,
        minWidth: 80,
        paddingVertical: 11,
        paddingHorizontal: 16,
        borderRadius: 10,
        alignItems: 'center',
    },
    confirmButton: { backgroundColor: '#1a7a42' },
    cancelButton: { backgroundColor: '#f3f4f6' },
    destructiveButton: { backgroundColor: '#fee2e2' },
    buttonText: { fontSize: 14, fontWeight: '600' },
    confirmText: { color: '#fff' },
    cancelText: { color: '#374151' },
    destructiveText: { color: '#dc2626' },
});
