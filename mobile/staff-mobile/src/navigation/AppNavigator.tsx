import React, { useState } from 'react';
import { View, TouchableOpacity, StyleSheet } from 'react-native';
import { NavigationContainer } from '@react-navigation/native';
import { createStackNavigator } from '@react-navigation/stack';
import { createBottomTabNavigator } from '@react-navigation/bottom-tabs';
import { Ionicons } from '@expo/vector-icons';

import LoginScreen from '../screens/LoginScreen';
import StaffDashboard from '../screens/StaffDashboard';
import BorrowScreen from '../screens/BorrowScreen';
import ReturnScreen from '../screens/ReturnScreen';
import ReportsScreen from '../screens/ReportsScreen';
import ActiveBorrowingsScreen from '../screens/ActiveBorrowingsScreen';
import ReportListScreen from '../screens/ReportListScreen';
// Import the missing screens (adjust paths as needed)
import DamageScreen from '../screens/DamageScreen';
import ProfileScreen from '../screens/ProfileScreen';
import ManualTransactionModal from '../screens/ManualtransactionScreen';
import LocateBookScreen from '../screens/LocateBookScreen';
import ReturnLocateScreen from '../screens/ReturnLocateScreen';

// Extend the param list with all screens used in navigation
export type RootStackParamList = {
  Login: undefined;
  MainTabs: undefined;
  ActiveBorrowings: undefined;
  ReportList: { reportType: string; title: string };
  // Add missing screens
  BorrowScreen: undefined;
  ReturnScreen: undefined;
  ReturnLocateScreen: { barcode: string; hideConfirm?: boolean };
  ReportsScreen: undefined;
  DamageScreen: { barcode?: string; title?: string; borrowerName?: string };
  Profile: undefined;
  LocateBookScreen: undefined;
  Manual: undefined; // ✅ Added (used as tab name)
};

const Stack = createStackNavigator<RootStackParamList>();
const Tab = createBottomTabNavigator();

const C = {
  deepGreen: '#0f4c2a',
  midGreen: '#1a7a42',
  muted: '#5a7265',
  border: '#c6e8d4',
  white: '#ffffff',
  bg: '#f4fbf6',
};

// Empty screen for the FAB tab
function EmptyScreen() { return <View />; }

// ✅ UPDATED: MainTabs now receives the navigation prop from the Stack Navigator
function MainTabs({ navigation }: any) {
  const [showTransaction, setShowTransaction] = useState(false);

  return (
    <>
      <Tab.Navigator
        screenOptions={({ route }) => ({
          headerShown: false,
          tabBarActiveTintColor: C.midGreen,
          tabBarInactiveTintColor: C.muted,
          tabBarStyle: {
            backgroundColor: C.white,
            borderTopColor: C.border,
            borderTopWidth: 1,
            height: 64,
            paddingBottom: 10,
            paddingTop: 6,
          },
          tabBarLabelStyle: { fontSize: 10, fontWeight: '600' },
          tabBarIcon: ({ focused, color, size }) => {
            const icons: Record<string, [string, string]> = {
              Home: ['home', 'home-outline'],
              Borrow: ['book', 'book-outline'],
              Manual: ['add', 'add'],          // placeholder, overridden below
              Return: ['return-down-back', 'return-down-back-outline'],
              Reports: ['bar-chart', 'bar-chart-outline'],
            };
            const [active, inactive] = icons[route.name] ?? ['ellipse', 'ellipse-outline'];
            return <Ionicons name={(focused ? active : inactive) as any} size={size} color={color} />;
          },
        })}
      >
        <Tab.Screen name="Home" component={StaffDashboard} />
        <Tab.Screen name="Borrow" component={BorrowScreen} />

        {/* ── Center FAB tab ── */}
        <Tab.Screen
          name="Manual"
          component={EmptyScreen}
          listeners={{ tabPress: e => { e.preventDefault(); setShowTransaction(true); } }}
          options={{
            tabBarLabel: () => null,
            tabBarIcon: () => (
              <View style={fab.btn}>
                <Ionicons name="add" size={30} color={C.white} />
              </View>
            ),
          }}
        />

        <Tab.Screen name="Return" component={ReturnScreen} />
        <Tab.Screen name="Reports" component={ReportsScreen} />
      </Tab.Navigator>

      {/* ✅ UPDATED: Pass navigation to the modal so it can navigate to ReturnLocateScreen */}
      <ManualTransactionModal
        visible={showTransaction}
        onClose={() => setShowTransaction(false)}
        navigation={navigation}
      />
    </>
  );
}

const fab = StyleSheet.create({
  btn: {
    width: 54, height: 54, borderRadius: 27,
    backgroundColor: C.deepGreen,
    alignItems: 'center', justifyContent: 'center',
    marginBottom: 24,
    shadowColor: C.deepGreen,
    shadowOpacity: 0.35, shadowRadius: 10,
    shadowOffset: { width: 0, height: 4 },
    elevation: 8,
    borderWidth: 3, borderColor: C.bg,
  },
});

export default function AppNavigator() {
  return (
    <NavigationContainer>
      <Stack.Navigator screenOptions={{ headerShown: false }}>
        <Stack.Screen name="Login" component={LoginScreen} />
        <Stack.Screen name="MainTabs" component={MainTabs} />
        <Stack.Screen name="ActiveBorrowings" component={ActiveBorrowingsScreen} />
        <Stack.Screen name="ReportList" component={ReportListScreen} />
        {/* Add missing screens – they may be used for navigation from tab screens */}
        <Stack.Screen name="BorrowScreen" component={BorrowScreen} />
        <Stack.Screen name="ReturnScreen" component={ReturnScreen} />
        <Stack.Screen name="ReportsScreen" component={ReportsScreen} />
        <Stack.Screen name="DamageScreen" component={DamageScreen} />
        <Stack.Screen name="Profile" component={ProfileScreen} />
        <Stack.Screen name="LocateBookScreen" component={LocateBookScreen} />
        <Stack.Screen name="ReturnLocateScreen" component={ReturnLocateScreen} />
      </Stack.Navigator>
    </NavigationContainer>
  );
}