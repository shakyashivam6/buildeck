# Flutter Developer Assistance Guide: FCM Service & In-App Notifications

This guide explains how to integrate **Firebase Cloud Messaging (FCM)** and **In-App Notification Bell** APIs in both the **BuilDeck Customer App** and **BuilDeck Vendor App**.

> **Important:** FCM device registration tokens are generated **only by Firebase SDK inside the Flutter app** (`FirebaseMessaging.instance.getToken()`), never on the backend. Do **not** send hardcoded/dummy strings (e.g. `device_fcm_token_...`); Firebase rejects non-SDK tokens with `400: The registration token is not a valid FCM registration token`.

---

## 1. Flutter Packages (`pubspec.yaml`)

```yaml
dependencies:
  firebase_core: ^3.8.0
  firebase_messaging: ^15.1.5
  flutter_local_notifications: ^18.0.1
```

---

## 2. Platform Setup Checklist

### Android
1. Place your Firebase `google-services.json` (for Firebase project **`buildeck`**) in `android/app/google-services.json`.
2. Ensure Google Services plugin is applied in `android/settings.gradle` / `android/app/build.gradle`.
3. Add notification permission in `android/app/src/main/AndroidManifest.xml` (required for Android 13+):
   ```xml
   <uses-permission android:name="android.permission.POST_NOTIFICATIONS" />
   ```
4. For Android Emulators, use a **Google Play** system image (emulators without Google Play Services cannot generate an FCM token).

### iOS
1. Place `GoogleService-Info.plist` in `ios/Runner/`.
2. Enable **Push Notifications** and **Background Modes → Remote notifications** in Xcode.
3. Upload APNs Auth Key (`.p8`) in Firebase Console → Project Settings → Cloud Messaging.

---

## 3. Ready-to-Use Flutter `FcmService`

```dart
import 'dart:convert';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';

@pragma('vm:entry-point')
Future<void> firebaseMessagingBackgroundHandler(RemoteMessage message) async {
  await Firebase.initializeApp();
  debugPrint('Background FCM received: ${message.messageId}');
}

class FcmService {
  FcmService._();
  static final FcmService instance = FcmService._();

  final FirebaseMessaging _messaging = FirebaseMessaging.instance;
  final FlutterLocalNotificationsPlugin _localNotifications =
      FlutterLocalNotificationsPlugin();

  static const AndroidNotificationChannel _channel = AndroidNotificationChannel(
    'buildeck_orders_channel',
    'Order Notifications',
    description: 'Notifications for order confirmations and vendor updates',
    importance: Importance.high,
  );

  /// Call once in main() after Firebase.initializeApp()
  Future<void> init({
    required Future<void> Function(String token) onTokenAvailable,
    required void Function(Map<String, dynamic> data) onNotificationTap,
  }) async {
    FirebaseMessaging.onBackgroundMessage(firebaseMessagingBackgroundHandler);

    // 1. Request permission (Android 13+ & iOS)
    final settings = await _messaging.requestPermission(
      alert: true,
      badge: true,
      sound: true,
    );
    debugPrint('FCM permission status: ${settings.authorizationStatus}');

    // 2. Setup local notifications for foreground display
    const androidInit = AndroidInitializationSettings('@mipmap/ic_launcher');
    const iosInit = DarwinInitializationSettings();
    await _localNotifications.initialize(
      const InitializationSettings(android: androidInit, iOS: iosInit),
      onDidReceiveNotificationResponse: (details) {
        if (details.payload != null && details.payload!.isNotEmpty) {
          onNotificationTap(jsonDecode(details.payload!) as Map<String, dynamic>);
        }
      },
    );

    await _localNotifications
        .resolvePlatformSpecificImplementation<
            AndroidFlutterLocalNotificationsPlugin>()
        ?.createNotificationChannel(_channel);

    await _messaging.setForegroundNotificationPresentationOptions(
      alert: true,
      badge: true,
      sound: true,
    );

    // 3. Get real FCM device token & sync with backend
    final token = await _messaging.getToken();
    debugPrint('FCM Token: $token');
    if (token != null && token.isNotEmpty) {
      await onTokenAvailable(token);
    }

    // 4. Listen for token refresh
    _messaging.onTokenRefresh.listen((newToken) async {
      debugPrint('FCM Token refreshed: $newToken');
      await onTokenAvailable(newToken);
    });

    // 5. Foreground messages -> show local notification banner
    FirebaseMessaging.onMessage.listen((RemoteMessage message) {
      final notification = message.notification;
      if (notification != null) {
        _localNotifications.show(
          notification.hashCode,
          notification.title,
          notification.body,
          NotificationDetails(
            android: AndroidNotificationDetails(
              _channel.id,
              _channel.name,
              channelDescription: _channel.description,
              importance: Importance.high,
              priority: Priority.high,
            ),
            iOS: const DarwinNotificationDetails(),
          ),
          payload: jsonEncode(message.data),
        );
      }
    });

    // 6. Notification tap when app is in background
    FirebaseMessaging.onMessageOpenedApp.listen((RemoteMessage message) {
      onNotificationTap(message.data);
    });

    // 7. Notification tap when app was terminated
    final initialMessage = await _messaging.getInitialMessage();
    if (initialMessage != null) {
      onNotificationTap(initialMessage.data);
    }
  }

  /// Call right after login / app startup when auth Bearer token is available
  Future<String?> getToken() => _messaging.getToken();
}
```

---

## 4. Backend API Integration (`auth:sanctum`)

All endpoints below require `Authorization: Bearer <sanctum_token>` and `Accept: application/json`.

### A. Register & Remove FCM Token
Call `POST` immediately after **login** (and whenever `onTokenRefresh` fires). Call `POST .../remove` on **logout**.

| App | Register Token | Remove Token (Logout) |
| :--- | :--- | :--- |
| **Customer App** | `POST /api/customer/fcm-token` | `POST /api/customer/fcm-token/remove` |
| **Vendor App** | `POST /api/vendor/fcm-token` | `POST /api/vendor/fcm-token/remove` |

**Request Body (`POST`):**
```json
{
  "fcm_token": "<real_firebase_device_token>"
}
```

**Success Response (`200 OK`):**
```json
{
  "auth_status": true,
  "res": "success",
  "msg": "FCM token updated successfully.",
  "data": {
    "user_id": 3,
    "fcm_token_registered": true
  },
  "token_type": "Bearer"
}
```

---

### B. In-App Notification Bell Endpoints

| Action | Customer App | Vendor App |
| :--- | :--- | :--- |
| List + Unread Count | `GET /api/customer/notifications?per_page=20` | `GET /api/vendor/notifications?per_page=20` |
| Mark Single Read | `POST /api/customer/notifications/{id}/read` | `POST /api/vendor/notifications/{id}/read` |
| Mark All Read | `POST /api/customer/notifications/read-all` | `POST /api/vendor/notifications/read-all` |

---

## 5. FCM Payload Reference (For Tap Navigation)

### Customer Notification (`type: "order_placed"`)
- **Notification:**
  - `title`: `"Order Confirmed"`
  - `body`: `"Your order ORD-AB12CD34EF of ₹950.00 has been placed successfully."`
- **Data Map (`message.data`):**
  ```json
  {
    "type": "order_placed",
    "order_id": "15",
    "order_number": "ORD-AB12CD34EF",
    "grand_total": "950"
  }
  ```

### Vendor Notification (`type: "vendor_new_order"`)
- **Notification:**
  - `title`: `"New Order Received"`
  - `body`: `"New order ORD-AB12CD34EF from Rahul Sharma (1 item(s), ₹950.00)."`
- **Data Map (`message.data`):**
  ```json
  {
    "type": "vendor_new_order",
    "order_id": "15",
    "order_number": "ORD-AB12CD34EF",
    "vendor_id": "1",
    "vendor_total": "950",
    "items_count": "1"
  }
  ```

*(Note: All FCM `data` values arrive as `String` in Flutter as required by FCM HTTP v1.)*

---

## 6. Quick Verification Steps
1. Login in both Customer & Vendor apps on real devices (or Play-enabled emulators) so `POST /api/customer/fcm-token` and `POST /api/vendor/fcm-token` save real tokens.
2. Ensure backend queue worker is running:
   ```bash
   php artisan queue:work
   ```
3. Test delivery directly from backend CLI:
   ```bash
   php artisan fcm:test --user=<user_id>
   ```
