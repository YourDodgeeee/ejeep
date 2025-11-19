# Expo Push Notifications Setup Guide

This guide will help you set up and use Expo Push Notifications in your eJeep application.

## Package Installed

✅ `ctwillie/expo-server-sdk-php` v2.1

## Overview

Expo Push Notifications is a service for sending push notifications to iOS and Android apps built with Expo/React Native. No additional configuration is needed - it works out of the box!

## Database Setup

The following columns have been added to your database:
- `users.expo_push_token` - Stores user's Expo push token
- `users.device_type` - Stores device type (ios/android)
- `users.token_updated_at` - Timestamp when token was last updated
- `jeeps.fcm_token` - Stores jeep device's Expo push token (if needed)

## API Endpoints

All endpoints are protected by the `auth.token` middleware and require authentication.

### 1. Register Push Token

Register or update a user's Expo push token.

```http
POST /api/fcm/register-token
Authorization: Bearer {access_token}
Content-Type: application/json

{
    "fcm_token": "ExponentPushToken[xxxxxxxxxxxxxxxxxxxxxx]"
}
```

**Response:**
```json
{
    "message": "Push token registered successfully"
}
```

### 2. Send Test Notification

Send a test notification to the authenticated user.

```http
POST /api/fcm/test-notification
Authorization: Bearer {access_token}
```

**Response:**
```json
{
    "message": "Test notification sent successfully"
}
```

### 3. Send Notification to Specific Users

Send notifications to one or more users.

```http
POST /api/fcm/send-notification
Authorization: Bearer {access_token}
Content-Type: application/json

{
    "user_ids": [1, 2, 3],
    "title": "New Jeep Update",
    "body": "Jeep J001 is now available",
    "data": {
        "type": "jeep_update",
        "jeep_id": "123"
    }
}
```

**Response:**
```json
{
    "message": "Notification sent",
    "success_count": 3,
    "failure_count": 0
}
```

### 4. Broadcast Announcement

Send notification to all users with registered tokens.

```http
POST /api/fcm/broadcast-announcement
Authorization: Bearer {access_token}
Content-Type: application/json

{
    "title": "System Maintenance",
    "body": "The system will be under maintenance from 2-4 AM",
    "data": {
        "type": "announcement",
        "priority": "high"
    }
}
```

**Response:**
```json
{
    "message": "Announcement broadcasted successfully",
    "success_count": 150,
    "failure_count": 2
}
```

## Using in Your Code

### Basic Usage

```php
use App\Services\ExpoNotificationService;

// In your controller
public function __construct(ExpoNotificationService $expoService)
{
    $this->expoService = $expoService;
}

// Send to single token
$success = $this->expoService->sendToToken(
    $user->fcm_token,
    'Notification Title',
    'Notification message body',
    ['custom_data' => 'value']
);
```

### Send to Multiple Users

```php
$tokens = User::whereNotNull('fcm_token')
    ->pluck('fcm_token')
    ->toArray();

$result = $this->expoService->sendToMultipleTokens(
    $tokens,
    'Notification Title',
    'Notification Body',
    ['data' => 'value']
);

// Returns: ['success' => 10, 'failure' => 2]
```

### Send with Options

```php
$options = [
    'sound' => 'default',  // or null for silent
    'badge' => 1,          // iOS badge count
    'priority' => 'high',  // 'default', 'normal', or 'high'
    'ttl' => 3600,         // Time to live in seconds
    'channelId' => 'default', // Android notification channel
];

$this->expoService->sendToToken(
    $token,
    'Title',
    'Body',
    ['custom' => 'data'],
    $options
);
```

### Custom Payload

```php
$payload = [
    'title' => 'Custom Title',
    'body' => 'Custom Body',
    'data' => ['key' => 'value'],
    'sound' => 'default',
    'badge' => 5,
];

$this->expoService->sendCustom($token, $payload);
```

### Validate Token

```php
if ($this->expoService->validateToken($token)) {
    // Token format is valid
}

// Or use the static method
if ($this->expoService->isValidExpoPushToken($token)) {
    // Token is valid Expo push token
}
```

## Real-World Examples

### 1. Notify When New Announcement is Created

```php
// In AnnouncementController@store
use App\Services\ExpoNotificationService;

public function store(Request $request, ExpoNotificationService $expoService)
{
    $announcement = Announcement::create($validated);
    
    // Get all user tokens
    $tokens = User::whereNotNull('fcm_token')
        ->pluck('fcm_token')
        ->toArray();
    
    if (!empty($tokens)) {
        $expoService->sendToMultipleTokens(
            $tokens,
            '📢 ' . $announcement->title,
            $announcement->description,
            [
                'announcement_id' => $announcement->id,
                'type' => 'announcement',
                'screen' => 'AnnouncementDetail'
            ]
        );
    }
    
    return response()->json($announcement, 201);
}
```

### 2. Notify User When Activity is Recorded

```php
// In ActivityController@store
use App\Services\ExpoNotificationService;

public function store(Request $request, ExpoNotificationService $expoService)
{
    $activity = Activity::create($validated);
    $user = User::where('student_number', $activity->student_number)->first();
    
    if ($user && $user->fcm_token) {
        $expoService->sendToToken(
            $user->fcm_token,
            '✅ Activity Recorded',
            "You've been logged in Jeep {$activity->jeep_number} at " . $activity->time_in,
            [
                'activity_id' => $activity->id,
                'type' => 'activity',
                'screen' => 'ActivityDetail'
            ],
            ['sound' => 'default', 'badge' => 1]
        );
    }
    
    return response()->json($activity, 201);
}
```

### 3. Notify When Jeep Status Changes

```php
// In JeepController@jeepStatus
use App\Services\ExpoNotificationService;

public function jeepStatus(Request $request, ExpoNotificationService $expoService)
{
    $jeep = Jeep::where('jeep_number', $validated['jeep_number'])->first();
    $oldStatus = $jeep->trip_status;
    $jeep->update(['trip_status' => $validated['status']]);
    
    // Notify users who might be interested
    $tokens = User::whereNotNull('fcm_token')
        ->pluck('fcm_token')
        ->toArray();
    
    if (!empty($tokens)) {
        $expoService->sendToMultipleTokens(
            $tokens,
            "🚌 Jeep {$jeep->jeep_number} Status Update",
            "Status changed to: {$validated['status']}",
            [
                'jeep_id' => $jeep->id,
                'jeep_number' => $jeep->jeep_number,
                'status' => $validated['status'],
                'old_status' => $oldStatus,
                'type' => 'jeep_status',
                'screen' => 'JeepTracking'
            ]
        );
    }
    
    return response()->json(['message' => 'Status updated']);
}
```

## React Native / Expo App Integration

### 1. Install Expo Notifications

```bash
npx expo install expo-notifications expo-device expo-constants
```

### 2. Request Permission and Get Token

```javascript
import * as Notifications from 'expo-notifications';
import * as Device from 'expo-device';
import Constants from 'expo-constants';

// Configure notification behavior
Notifications.setNotificationHandler({
  handleNotification: async () => ({
    shouldShowAlert: true,
    shouldPlaySound: true,
    shouldSetBadge: true,
  }),
});

async function registerForPushNotificationsAsync() {
  let token;

  if (Device.isDevice) {
    const { status: existingStatus } = await Notifications.getPermissionsAsync();
    let finalStatus = existingStatus;
    
    if (existingStatus !== 'granted') {
      const { status } = await Notifications.requestPermissionsAsync();
      finalStatus = status;
    }
    
    if (finalStatus !== 'granted') {
      alert('Failed to get push token for push notification!');
      return;
    }
    
    token = (await Notifications.getExpoPushTokenAsync({
      projectId: Constants.expoConfig?.extra?.eas?.projectId,
    })).data;
    
    console.log('Push Token:', token);
    
    // Register token with your backend
    await registerTokenWithBackend(token);
  } else {
    alert('Must use physical device for Push Notifications');
  }

  return token;
}

async function registerTokenWithBackend(token) {
  try {
    const response = await fetch('https://your-api.com/api/fcm/register-token', {
      method: 'POST',
      headers: {
        'Authorization': `Bearer ${accessToken}`,
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({ fcm_token: token }),
    });
    
    const data = await response.json();
    console.log('Token registered:', data);
  } catch (error) {
    console.error('Failed to register token:', error);
  }
}
```

### 3. Listen for Notifications

```javascript
import { useEffect, useRef } from 'react';
import { useNavigation } from '@react-navigation/native';

export default function App() {
  const navigation = useNavigation();
  const notificationListener = useRef();
  const responseListener = useRef();

  useEffect(() => {
    // Register for push notifications
    registerForPushNotificationsAsync();

    // Listener for notifications received while app is foregrounded
    notificationListener.current = Notifications.addNotificationReceivedListener(notification => {
      console.log('Notification received:', notification);
    });

    // Listener for when user taps on notification
    responseListener.current = Notifications.addNotificationResponseReceivedListener(response => {
      const data = response.notification.request.content.data;
      
      // Navigate based on notification type
      if (data.type === 'announcement' && data.screen) {
        navigation.navigate(data.screen, { 
          announcementId: data.announcement_id 
        });
      } else if (data.type === 'activity' && data.screen) {
        navigation.navigate(data.screen, { 
          activityId: data.activity_id 
        });
      } else if (data.type === 'jeep_status' && data.screen) {
        navigation.navigate(data.screen, { 
          jeepId: data.jeep_id 
        });
      }
    });

    return () => {
      Notifications.removeNotificationSubscription(notificationListener.current);
      Notifications.removeNotificationSubscription(responseListener.current);
    };
  }, []);

  // ... rest of your app
}
```

### 4. Configure app.json

```json
{
  "expo": {
    "name": "eJeep",
    "slug": "ejeep",
    "notification": {
      "icon": "./assets/notification-icon.png",
      "color": "#ffffff",
      "androidMode": "default",
      "androidCollapsedTitle": "eJeep"
    },
    "extra": {
      "eas": {
        "projectId": "your-project-id"
      }
    }
  }
}
```

## Testing

### Using Expo's Push Notification Tool

1. Get your Expo push token from the app
2. Go to: https://expo.dev/notifications
3. Enter your token and test message
4. Send notification

### Using Your API

```bash
# Register token
curl -X POST https://your-api.com/api/fcm/register-token \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"fcm_token": "ExponentPushToken[xxxxxxxxxxxxxxxxxxxxxx]"}'

# Send test notification
curl -X POST https://your-api.com/api/fcm/test-notification \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN"
```

## Troubleshooting

### Token Format Issues

Expo push tokens should follow this format:
- `ExponentPushToken[xxxxxxxxxxxxxxxxxxxxxx]` (old format)
- `ExpoPushToken[xxxxxxxxxxxxxxxxxxxxxx]` (new format)

### Notifications Not Received

1. **Check token registration**: Ensure the token is properly saved in the database
2. **Verify device permissions**: User must grant notification permissions
3. **Check logs**: Look at Laravel logs for error messages
4. **Test with Expo tool**: Use https://expo.dev/notifications to verify token works

### Common Errors

- **DeviceNotRegistered**: Token is invalid or app was uninstalled
- **MessageTooBig**: Notification payload exceeds 4KB limit
- **MessageRateExceeded**: Sending too many notifications too quickly

## Best Practices

1. **Validate tokens before storing**: Use `isValidExpoPushToken()` method
2. **Handle errors gracefully**: Log failures but don't stop execution
3. **Clean up old tokens**: Remove tokens from users who uninstalled the app
4. **Rate limiting**: Don't spam users with notifications
5. **Meaningful data**: Include screen/route info in notification data
6. **Test thoroughly**: Test on both iOS and Android devices

## Additional Resources

- [Expo Push Notifications Documentation](https://docs.expo.dev/push-notifications/overview/)
- [Expo Server SDK PHP](https://github.com/ctwillie/expo-server-sdk-php)
- [React Native Notifications Guide](https://reactnative.dev/docs/pushnotificationios)

