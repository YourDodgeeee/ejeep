# React Native Expo Implementation Guide

## 🚀 **Quick Start Implementation**

### **1. Project Setup**

```bash
# Create new Expo project
npx create-expo-app JeepRouteTracker --template blank

# Navigate to project
cd JeepRouteTracker

# Install required dependencies
npm install react-native-maps axios @react-navigation/native @react-navigation/stack react-native-screens react-native-safe-area-context react-native-gesture-handler react-native-vector-icons
```

### **2. Configuration Files**

#### **app.json Configuration**
```json
{
  "expo": {
    "name": "Jeep Route Tracker",
    "slug": "jeep-route-tracker",
    "version": "1.0.0",
    "orientation": "portrait",
    "icon": "./assets/icon.png",
    "userInterfaceStyle": "light",
    "splash": {
      "image": "./assets/splash.png",
      "resizeMode": "contain",
      "backgroundColor": "#ffffff"
    },
    "assetBundlePatterns": [
      "**/*"
    ],
    "ios": {
      "supportsTablet": true,
      "config": {
        "googleMapsApiKey": "YOUR_GOOGLE_MAPS_API_KEY"
      }
    },
    "android": {
      "adaptiveIcon": {
        "foregroundImage": "./assets/adaptive-icon.png",
        "backgroundColor": "#FFFFFF"
      },
      "config": {
        "googleMaps": {
          "apiKey": "YOUR_GOOGLE_MAPS_API_KEY"
        }
      }
    },
    "web": {
      "favicon": "./assets/favicon.png"
    }
  }
}
```

#### **Environment Configuration (.env)**
```env
API_BASE_URL=http://your-laravel-backend.com/api
GOOGLE_MAPS_API_KEY=your_google_maps_api_key
```

## 📱 **Core Implementation**

### **1. API Service Layer**

#### **services/DirectionsAPI.js**
```javascript
import axios from 'axios';

const API_BASE_URL = process.env.EXPO_PUBLIC_API_BASE_URL || 'http://localhost:8000/api';

class DirectionsAPI {
  constructor() {
    this.client = axios.create({
      baseURL: API_BASE_URL,
      timeout: 10000,
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
      },
    });

    // Add request interceptor for authentication
    this.client.interceptors.request.use(
      (config) => {
        // Add auth token if available
        const token = AsyncStorage.getItem('auth_token');
        if (token) {
          config.headers.Authorization = `Bearer ${token}`;
        }
        return config;
      },
      (error) => Promise.reject(error)
    );
  }

  // Fetch directions for user's specific route
  async fetchUserRoute() {
    try {
      const response = await this.client.get('/google-maps/directions/user-route');
      return response.data;
    } catch (error) {
      throw new Error(`Failed to fetch user route: ${error.message}`);
    }
  }

  // Fetch directions between any two points
  async fetchDirections(origin, destination, options = {}) {
    try {
      const response = await this.client.post('/google-maps/directions', {
        origin_lat: origin.latitude,
        origin_lng: origin.longitude,
        destination_lat: destination.latitude,
        destination_lng: destination.longitude,
        travel_mode: options.travelMode || 'driving',
        waypoints: options.waypoints,
        avoid: options.avoid,
      });
      return response.data;
    } catch (error) {
      throw new Error(`Failed to fetch directions: ${error.message}`);
    }
  }

  // Get route coordinates for map display
  async getRouteCoordinates(routeId) {
    try {
      const response = await this.client.get(`/google-maps/directions/${routeId}/coordinates`);
      return response.data;
    } catch (error) {
      throw new Error(`Failed to get route coordinates: ${error.message}`);
    }
  }

  // Get step-by-step directions
  async getStepByStepDirections(routeId) {
    try {
      const response = await this.client.get(`/google-maps/directions/${routeId}/steps`);
      return response.data;
    } catch (error) {
      throw new Error(`Failed to get step directions: ${error.message}`);
    }
  }

  // Get all saved routes
  async getAllRoutes() {
    try {
      const response = await this.client.get('/google-maps/directions');
      return response.data;
    } catch (error) {
      throw new Error(`Failed to get routes: ${error.message}`);
    }
  }
}

export default new DirectionsAPI();
```

### **2. Map Component**

#### **components/RouteMap.js**
```javascript
import React, { useEffect, useState } from 'react';
import { View, StyleSheet, Alert } from 'react-native';
import MapView, { Marker, Polyline } from 'react-native-maps';
import DirectionsAPI from '../services/DirectionsAPI';

const RouteMap = ({ routeId, onRouteLoaded, style }) => {
  const [routeData, setRouteData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  useEffect(() => {
    if (routeId) {
      loadRouteData(routeId);
    }
  }, [routeId]);

  const loadRouteData = async (id) => {
    try {
      setLoading(true);
      setError(null);
      
      const response = await DirectionsAPI.getRouteCoordinates(id);
      
      if (response.success) {
        setRouteData(response.data);
        onRouteLoaded && onRouteLoaded(response.data);
      } else {
        setError(response.message);
      }
    } catch (err) {
      setError(err.message);
      Alert.alert('Error', err.message);
    } finally {
      setLoading(false);
    }
  };

  const renderRoute = () => {
    if (!routeData || !routeData.coordinates) return null;

    return (
      <>
        {/* Route Polyline */}
        <Polyline
          coordinates={routeData.coordinates}
          strokeColor="#FF0000"
          strokeWidth={4}
          strokeOpacity={0.8}
        />
        
        {/* Origin Marker */}
        <Marker
          coordinate={routeData.origin}
          title="Origin"
          description={routeData.origin.address}
          pinColor="green"
        />
        
        {/* Destination Marker */}
        <Marker
          coordinate={routeData.destination}
          title="Destination"
          description={routeData.destination.address}
          pinColor="red"
        />
      </>
    );
  };

  const getMapRegion = () => {
    if (!routeData || !routeData.coordinates) {
      return {
        latitude: 16.1,
        longitude: 120.3,
        latitudeDelta: 0.1,
        longitudeDelta: 0.1,
      };
    }

    const coordinates = routeData.coordinates;
    const minLat = Math.min(...coordinates.map(coord => coord.lat));
    const maxLat = Math.max(...coordinates.map(coord => coord.lat));
    const minLng = Math.min(...coordinates.map(coord => coord.lng));
    const maxLng = Math.max(...coordinates.map(coord => coord.lng));

    return {
      latitude: (minLat + maxLat) / 2,
      longitude: (minLng + maxLng) / 2,
      latitudeDelta: (maxLat - minLat) * 1.2,
      longitudeDelta: (maxLng - minLng) * 1.2,
    };
  };

  if (loading) {
    return (
      <View style={[styles.container, style]}>
        <MapView
          style={styles.map}
          region={getMapRegion()}
          showsUserLocation={true}
          showsMyLocationButton={true}
        />
      </View>
    );
  }

  if (error) {
    return (
      <View style={[styles.container, style]}>
        <MapView
          style={styles.map}
          region={getMapRegion()}
          showsUserLocation={true}
          showsMyLocationButton={true}
        />
      </View>
    );
  }

  return (
    <View style={[styles.container, style]}>
      <MapView
        style={styles.map}
        region={getMapRegion()}
        showsUserLocation={true}
        showsMyLocationButton={true}
        showsCompass={true}
        showsScale={true}
      >
        {renderRoute()}
      </MapView>
    </View>
  );
};

const styles = StyleSheet.create({
  container: {
    flex: 1,
  },
  map: {
    flex: 1,
  },
});

export default RouteMap;
```

### **3. Route Information Component**

#### **components/RouteInfo.js**
```javascript
import React from 'react';
import { View, Text, StyleSheet, ScrollView } from 'react-native';
import { Card, Title, Paragraph, Chip } from 'react-native-paper';

const RouteInfo = ({ routeData, style }) => {
  if (!routeData) {
    return (
      <View style={[styles.container, style]}>
        <Text style={styles.noData}>No route data available</Text>
      </View>
    );
  }

  return (
    <ScrollView style={[styles.container, style]}>
      <Card style={styles.card}>
        <Card.Content>
          <Title>Route Information</Title>
          
          <View style={styles.infoRow}>
            <Text style={styles.label}>Origin:</Text>
            <Text style={styles.value}>{routeData.origin.address || 'Unknown'}</Text>
          </View>
          
          <View style={styles.infoRow}>
            <Text style={styles.label}>Destination:</Text>
            <Text style={styles.value}>{routeData.destination.address || 'Unknown'}</Text>
          </View>
          
          <View style={styles.statsContainer}>
            <View style={styles.statItem}>
              <Text style={styles.statValue}>{routeData.total_distance_km} km</Text>
              <Text style={styles.statLabel}>Distance</Text>
            </View>
            
            <View style={styles.statItem}>
              <Text style={styles.statValue}>{routeData.total_duration_minutes} min</Text>
              <Text style={styles.statLabel}>Duration</Text>
            </View>
            
            <View style={styles.statItem}>
              <Text style={styles.statValue}>{routeData.step_count}</Text>
              <Text style={styles.statLabel}>Steps</Text>
            </View>
          </View>
          
          <View style={styles.chipContainer}>
            <Chip icon="car" style={styles.chip}>
              {routeData.travel_mode}
            </Chip>
          </View>
        </Card.Content>
      </Card>
    </ScrollView>
  );
};

const styles = StyleSheet.create({
  container: {
    flex: 1,
  },
  card: {
    margin: 16,
    elevation: 4,
  },
  infoRow: {
    flexDirection: 'row',
    marginBottom: 8,
  },
  label: {
    fontWeight: 'bold',
    width: 100,
    color: '#666',
  },
  value: {
    flex: 1,
    color: '#333',
  },
  statsContainer: {
    flexDirection: 'row',
    justifyContent: 'space-around',
    marginVertical: 16,
  },
  statItem: {
    alignItems: 'center',
  },
  statValue: {
    fontSize: 18,
    fontWeight: 'bold',
    color: '#2c3e50',
  },
  statLabel: {
    fontSize: 12,
    color: '#666',
    marginTop: 4,
  },
  chipContainer: {
    flexDirection: 'row',
    marginTop: 8,
  },
  chip: {
    marginRight: 8,
  },
  noData: {
    textAlign: 'center',
    color: '#666',
    marginTop: 50,
  },
});

export default RouteInfo;
```

### **4. Main Map Screen**

#### **screens/MapScreen.js**
```javascript
import React, { useState, useEffect } from 'react';
import {
  View,
  StyleSheet,
  Alert,
  ActivityIndicator,
  TouchableOpacity,
  Text,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import RouteMap from '../components/RouteMap';
import RouteInfo from '../components/RouteInfo';
import DirectionsAPI from '../services/DirectionsAPI';

const MapScreen = ({ navigation }) => {
  const [routeData, setRouteData] = useState(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState(null);

  useEffect(() => {
    // Load initial route or fetch user route
    fetchUserRoute();
  }, []);

  const fetchUserRoute = async () => {
    try {
      setLoading(true);
      setError(null);
      
      const response = await DirectionsAPI.fetchUserRoute();
      
      if (response.success) {
        setRouteData(response.data);
      } else {
        setError(response.message);
        Alert.alert('Error', response.message);
      }
    } catch (err) {
      setError(err.message);
      Alert.alert('Error', err.message);
    } finally {
      setLoading(false);
    }
  };

  const handleRouteLoaded = (data) => {
    setRouteData(data);
  };

  const refreshRoute = () => {
    fetchUserRoute();
  };

  if (loading) {
    return (
      <SafeAreaView style={styles.container}>
        <View style={styles.loadingContainer}>
          <ActivityIndicator size="large" color="#3498db" />
          <Text style={styles.loadingText}>Loading route...</Text>
        </View>
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView style={styles.container}>
      <View style={styles.mapContainer}>
        <RouteMap
          routeId={routeData?.id}
          onRouteLoaded={handleRouteLoaded}
          style={styles.map}
        />
        
        {/* Floating Action Buttons */}
        <View style={styles.fabContainer}>
          <TouchableOpacity
            style={styles.fab}
            onPress={refreshRoute}
          >
            <Text style={styles.fabText}>🔄</Text>
          </TouchableOpacity>
          
          <TouchableOpacity
            style={styles.fab}
            onPress={() => navigation.navigate('RouteList')}
          >
            <Text style={styles.fabText}>📋</Text>
          </TouchableOpacity>
        </View>
      </View>
      
      {/* Route Information Panel */}
      {routeData && (
        <View style={styles.infoContainer}>
          <RouteInfo routeData={routeData} style={styles.routeInfo} />
        </View>
      )}
    </SafeAreaView>
  );
};

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: '#f5f5f5',
  },
  mapContainer: {
    flex: 1,
    position: 'relative',
  },
  map: {
    flex: 1,
  },
  loadingContainer: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
  },
  loadingText: {
    marginTop: 16,
    fontSize: 16,
    color: '#666',
  },
  fabContainer: {
    position: 'absolute',
    bottom: 20,
    right: 20,
    flexDirection: 'column',
  },
  fab: {
    width: 56,
    height: 56,
    borderRadius: 28,
    backgroundColor: '#3498db',
    justifyContent: 'center',
    alignItems: 'center',
    marginBottom: 10,
    elevation: 4,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.25,
    shadowRadius: 4,
  },
  fabText: {
    fontSize: 24,
  },
  infoContainer: {
    maxHeight: 200,
    backgroundColor: 'white',
  },
  routeInfo: {
    flex: 1,
  },
});

export default MapScreen;
```

### **5. Navigation Setup**

#### **navigation/AppNavigator.js**
```javascript
import React from 'react';
import { NavigationContainer } from '@react-navigation/native';
import { createStackNavigator } from '@react-navigation/stack';
import MapScreen from '../screens/MapScreen';
import RouteListScreen from '../screens/RouteListScreen';
import RouteDetailsScreen from '../screens/RouteDetailsScreen';

const Stack = createStackNavigator();

const AppNavigator = () => {
  return (
    <NavigationContainer>
      <Stack.Navigator
        initialRouteName="Map"
        screenOptions={{
          headerStyle: {
            backgroundColor: '#2c3e50',
          },
          headerTintColor: '#fff',
          headerTitleStyle: {
            fontWeight: 'bold',
          },
        }}
      >
        <Stack.Screen
          name="Map"
          component={MapScreen}
          options={{
            title: 'Jeep Route Tracker',
            headerRight: () => (
              <TouchableOpacity
                onPress={() => navigation.navigate('RouteList')}
                style={{ marginRight: 16 }}
              >
                <Text style={{ color: '#fff', fontSize: 16 }}>Routes</Text>
              </TouchableOpacity>
            ),
          }}
        />
        <Stack.Screen
          name="RouteList"
          component={RouteListScreen}
          options={{ title: 'Saved Routes' }}
        />
        <Stack.Screen
          name="RouteDetails"
          component={RouteDetailsScreen}
          options={{ title: 'Route Details' }}
        />
      </Stack.Navigator>
    </NavigationContainer>
  );
};

export default AppNavigator;
```

### **6. App Entry Point**

#### **App.js**
```javascript
import React from 'react';
import { StatusBar } from 'expo-status-bar';
import { Provider as PaperProvider } from 'react-native-paper';
import AppNavigator from './navigation/AppNavigator';

export default function App() {
  return (
    <PaperProvider>
      <StatusBar style="light" />
      <AppNavigator />
    </PaperProvider>
  );
}
```

## 🎯 **Implementation Priority**

### **Phase 1: Core Functionality (Week 1-2)**
1. ✅ Project setup and dependencies
2. ✅ API service layer
3. ✅ Basic map component
4. ✅ Main map screen
5. ✅ Route information display

### **Phase 2: Enhanced Features (Week 3-4)**
1. 🔄 Route list screen
2. 🔄 Route details screen
3. 🔄 Navigation between screens
4. 🔄 Error handling and loading states
5. 🔄 UI/UX improvements

### **Phase 3: Advanced Features (Week 5-6)**
1. ⏳ Step-by-step navigation
2. ⏳ Real-time location tracking
3. ⏳ Offline route caching
4. ⏳ Performance optimization
5. ⏳ Testing and debugging

## 📋 **Testing Checklist**

### **Functionality Testing**
- [ ] Map loads correctly
- [ ] Route polyline displays
- [ ] Markers show at origin/destination
- [ ] Route information displays
- [ ] API calls work correctly
- [ ] Error handling works
- [ ] Loading states display

### **Device Testing**
- [ ] Test on iOS device
- [ ] Test on Android device
- [ ] Test different screen sizes
- [ ] Test GPS functionality
- [ ] Test network connectivity
- [ ] Test performance with large routes

This implementation provides a solid foundation for your React Native Expo app with Google Maps integration, allowing users to view routes, get directions, and navigate through the mobile interface!
