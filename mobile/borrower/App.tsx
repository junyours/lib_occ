import React from 'react';
import AppNavigator from './src/navigation/AppNavigator';
import { GlobalAlert } from './src/components/GlobalAlert';

export default function App() {
  return (
    <>
      <AppNavigator />
      <GlobalAlert />
    </>
  );
}