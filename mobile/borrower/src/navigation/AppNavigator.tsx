import React from 'react';
import { NavigationContainer } from '@react-navigation/native';
import { createStackNavigator } from '@react-navigation/stack';
import { createBottomTabNavigator } from '@react-navigation/bottom-tabs';
import { Ionicons } from '@expo/vector-icons';

// Screens
import LoginScreen from '../screens/LoginScreen';
import RegisterScreen from '../screens/RegisterScreen';
import OtpVerificationScreen from '../screens/OtpVerificationScreen';
import HomeScreen from '../screens/HomeScreen';
import BorrowingsScreen from '../screens/BorrowingsScreen';
import ProfileScreen from '../screens/ProfileScreen';
import BookDetailScreen from '../screens/BookDetailScreen';
import BookLocationScreen from '../screens/BookLocationScreen';
import LocateBookScreen from '../screens/LocateBookScreen';
import FloorMapScreen from '../screens/FloorMapScreen';
import FinesScreen from '../screens/FinesScreen';   // ✅ NEW

/* ================= TYPES ================= */
export type RootStackParamList = {
  Login: undefined;
  Register: undefined;
  OtpVerification: { email: string };
  Main: undefined;
  BookDetail: { bookId: number };
  BookLocation: { book: any };
  LoanDetail: { loanId: number };
  LocateBook: {
  borrowingId: number;
  bookId: number;
  location?: string;
  type?: 'borrowed_in' | 'borrowed_out';
  };
  Fines: undefined;   // ✅ NEW
};

export type TabParamList = {
  Home: undefined;
  Borrowings: undefined;
  FloorMap: undefined;
  Profile: { openResubmit?: boolean };
};

/* ================= NAVIGATORS ================= */
const Stack = createStackNavigator<RootStackParamList>();
const Tab = createBottomTabNavigator<TabParamList>();

/* ================= TABS ================= */
function MainTabs() {
  return (
    <Tab.Navigator
      screenOptions={({ route }) => ({
        tabBarIcon: ({ focused, color, size }) => {
          let iconName: keyof typeof Ionicons.glyphMap = 'home';
          if (route.name === 'Home') {
            iconName = focused ? 'home' : 'home-outline';
          } else if (route.name === 'Borrowings') {
            iconName = focused ? 'book' : 'book-outline';
          } else if (route.name === 'FloorMap') {
            iconName = focused ? 'map' : 'map-outline';
          } else if (route.name === 'Profile') {
            iconName = focused ? 'person' : 'person-outline';
          }
          return <Ionicons name={iconName} size={size} color={color} />;
        },
        tabBarActiveTintColor: '#1e3a8a',
        tabBarInactiveTintColor: '#64748b',
        headerShown: false,
      })}
    >
      <Tab.Screen name="Home" component={HomeScreen} />
      <Tab.Screen name="Borrowings" component={BorrowingsScreen} />
      <Tab.Screen name="FloorMap" component={FloorMapScreen} options={{ title: 'Floor Map' }} />
      <Tab.Screen name="Profile" component={ProfileScreen} />
    </Tab.Navigator>
  );
}

/* ================= MAIN NAV ================= */
export default function AppNavigator() {
  return (
    <NavigationContainer>
      <Stack.Navigator screenOptions={{ headerShown: false }}>
        {/* AUTH */}
        <Stack.Screen name="Login" component={LoginScreen} />
        <Stack.Screen name="Register" component={RegisterScreen} />
        <Stack.Screen name="OtpVerification" component={OtpVerificationScreen} />

        {/* MAIN APP */}
        <Stack.Screen name="Main" component={MainTabs} />

        {/* DETAILS */}
        <Stack.Screen name="BookDetail" component={BookDetailScreen} />
        <Stack.Screen name="BookLocation" component={BookLocationScreen} />
        <Stack.Screen name="LoanDetail" component={BorrowingsScreen} />
        <Stack.Screen name="LocateBook" component={LocateBookScreen} />

        {/* ✅ NEW: Fines Screen */}
        <Stack.Screen name="Fines" component={FinesScreen} />
      </Stack.Navigator>
    </NavigationContainer>
  );
}