# Flutter Developer Assistance Guide: Checkout Rule, Delivery Validation, Vendor Delivery Charge, Cashfree Redirect & Notifications

This document summarizes all backend API additions and updates for **BuilDeck** (**Customer App** & **Vendor App**) covering:
1. **Admin-Controlled Checkout Rule (Platform Fee + Waive-Off)**
2. **Customer Delivery Location (GPS, Address) & Contact Validation (`mobile` mandatory, `alternate_mobile` optional)**
3. **Vendor Basic Delivery Charge**
4. **Cashfree Payment Gateway Redirect & Verification**
5. **FCM Push Notifications & In-App Notification Bell**

---

## 1. Customer App API Changes (`/api/customer/...`)

All authenticated endpoints require `Authorization: Bearer <token>` (`auth:sanctum`).

### A. Customer Profile & Login (`alternate_mobile` Support)
- `POST /api/customer/login` and `GET /api/customer/profile` now include `alternate_mobile` inside `data.user`.
- `POST /api/customer/profile` accepts:
  - `mobile` (optional on update, unique)
  - `alternate_mobile` (optional, nullable string, max 20)
  - `address`, `lat`, `long`, `state_id`, `city_id`, `zip`, `name`, `email`, `profile_pic`

### B. Cart & Checkout Summary (`payment_details` + `delivery_details`)
- `GET /api/customer/cart`
- `GET /api/customer/checkout/summary` (returns `422` if cart is empty)

Both endpoints return `payment_details` and `delivery_details` inside `data`:

```json
{
  "auth_status": true,
  "res": "success",
  "msg": "Checkout summary fetched successfully.",
  "token_type": "Bearer",
  "data": {
    "items": [
      {
        "id": 1,
        "product_id": 10,
        "product_name": "UltraTech OPC 53",
        "vendor_id": 3,
        "vendor_name": "Sharma Cement Mart",
        "quantity": 2,
        "unit_price": 400,
        "total_price": 800
      }
    ],
    "total_items_count": 1,
    "payment_details": {
      "items_subtotal": 800,
      "delivery_charge_total": 150,
      "vendor_delivery_charges": [
        {
          "vendor_id": 3,
          "vendor_name": "Sharma Cement Mart",
          "basic_delivery_charge": 150
        }
      ],
      "platform_fee": 25,
      "is_platform_fee_waived": true,
      "platform_fee_waived_amount": 25,
      "payable_platform_fee": 0,
      "platform_fee_label": "Waived Off",
      "grand_total": 950
    },
    "delivery_details": {
      "address": "Plot 42, Gomti Nagar",
      "lat": 26.8467,
      "long": 80.9462,
      "mobile": "9777777777",
      "alternate_mobile": null,
      "is_delivery_ready": true,
      "missing_fields": []
    },
    "multi_vendor_warning": null
  }
}
```

**UI Display Notes for `payment_details`:**
- When `is_platform_fee_waived == true`: show `platform_fee` struck through (e.g. `₹25.00`) alongside `₹0.00` and the `platform_fee_label` badge (e.g. `"Waived Off"`).
- `delivery_charge_total` is the sum of `basic_delivery_charge` across **unique vendors** in the cart (shown per vendor in `vendor_delivery_charges`).
- `grand_total` = `items_subtotal + delivery_charge_total + payable_platform_fee`.
- Check `delivery_details.is_delivery_ready`: if `false`, prompt the customer to fill the fields listed in `delivery_details.missing_fields` (`address`, `lat`, `long`, `mobile`). `alternate_mobile` is optional.

---

### C. Checkout & Cashfree Payment Redirect
`POST /api/customer/checkout`

**Optional Request Body (overrides/saves on user profile if provided):**
```json
{
  "address": "Plot 42, Gomti Nagar, Lucknow",
  "lat": 26.8467,
  "long": 80.9462,
  "mobile": "9777777777",
  "alternate_mobile": "9666666666"
}
```

**Validation Error (`422`) if delivery details are incomplete:**
```json
{
  "auth_status": true,
  "res": "error",
  "msg": "Please set your delivery address, GPS location (lat/long), and mobile number before checkout.",
  "token_type": "Bearer",
  "data": {
    "missing_fields": ["address", "lat", "long"],
    "delivery_details": {
      "address": null,
      "lat": null,
      "long": null,
      "mobile": "9777777777",
      "alternate_mobile": null,
      "is_delivery_ready": false,
      "missing_fields": ["address", "lat", "long"]
    }
  }
}
```

**Success Response (`200`) with Cashfree Redirect Details:**
```json
{
  "auth_status": true,
  "res": "success",
  "msg": "Checkout initiated. Redirect to Cashfree to complete payment.",
  "token_type": "Bearer",
  "data": {
    "items": [...],
    "total_items_count": 1,
    "payment_details": {...},
    "delivery_details": {...},
    "multi_vendor_warning": null,
    "order": {
      "id": 15,
      "order_number": "ORD-AB12CD34EF",
      "payment_status": "pending",
      "order_status": "pending_payment",
      "grand_total": 950
    },
    "cashfree": {
      "cf_order_id": "99887766",
      "payment_session_id": "session_abc123",
      "redirect_url": "https://sandbox.cashfree.com/pg/view/sessions/checkout/session_abc123"
    }
  }
}
```

**Flutter Cashfree Redirect Flow:**
1. Open `data.cashfree.redirect_url` in a WebView / external browser (or use `data.cashfree.payment_session_id` with Cashfree Flutter SDK).
2. On completion, Cashfree redirects to `GET /api/customer/payments/cashfree/callback?order_id={order_number}`, which verifies payment server-side, clears the cart, dispatches queued notifications, and redirects to deep-link:
   ```
   buildeck://payment-result?order_number=ORD-AB12CD34EF&status=paid
   ```
3. You can also poll/confirm status directly from Flutter via:
   `GET /api/customer/orders/{orderNumber}/payment-status`

---

## 2. Vendor App API Changes (`/api/vendor/...`)

### A. Set / View Basic Delivery Charge
- `POST /api/vendor/login` and `GET /api/vendor/profile` include `vendor_profile.basic_delivery_charge` and `vendor_profile.supply_radius`.
- `POST /api/vendor/profile` accepts:
  - `basic_delivery_charge` (`nullable|numeric|min:0|max:99999.99`)
  - Example:
    ```json
    {
      "basic_delivery_charge": 150.00
    }
    ```

---

## 3. FCM Push Notifications & In-App Notification Bell (Both Apps)

### A. Register / Remove FCM Device Token (`auth:sanctum`)
Call this right after login or when FCM token refreshes:
- **Customer:**
  - `POST /api/customer/fcm-token` with `{ "fcm_token": "<device_token>" }`
  - `POST /api/customer/fcm-token/remove` (on logout)
- **Vendor:**
  - `POST /api/vendor/fcm-token` with `{ "fcm_token": "<device_token>" }`
  - `POST /api/vendor/fcm-token/remove` (on logout)

### B. Post-Payment Notification Payloads
When payment becomes `paid`, the backend queued event listener (`OrderPaid` -> `SendOrderPaidNotifications`) sends both **FCM push** and **In-App Bell** notifications:

- **Customer Notification (`type: "order_placed"`):**
  - `title`: `"Order Confirmed"`
  - `body`: `"Your order ORD-... of ₹950.00 has been placed successfully."`
  - `data`: `order_id`, `order_number`, `grand_total`, `items_count`, `payment_status`
- **Vendor Notification (`type: "vendor_new_order"`):**
  - `title`: `"New Order Received"`
  - `body`: `"New order ORD-... from <Customer Name> (1 item(s), ₹950.00)."`
  - `data`: `order_id`, `order_number`, `vendor_id`, `vendor_subtotal`, `vendor_delivery_charge`, `vendor_total`, `items_count`, `items[]`, `delivery_address`, `delivery_mobile`, `delivery_alternate_mobile`

### C. In-App Notification Bell Endpoints (`auth:sanctum`)
- **Customer:**
  - `GET /api/customer/notifications?per_page=20`
  - `POST /api/customer/notifications/{id}/read`
  - `POST /api/customer/notifications/read-all`
- **Vendor:**
  - `GET /api/vendor/notifications?per_page=20`
  - `POST /api/vendor/notifications/{id}/read`
  - `POST /api/vendor/notifications/read-all`

**Sample `GET .../notifications` Response:**
```json
{
  "auth_status": true,
  "res": "success",
  "msg": "Notifications fetched successfully.",
  "token_type": "Bearer",
  "data": {
    "unread_count": 1,
    "notifications": {
      "current_page": 1,
      "data": [
        {
          "id": "9f2a1b40-...",
          "type": "order_placed",
          "title": "Order Confirmed",
          "body": "Your order ORD-AB12CD34EF of ₹950.00 has been placed successfully.",
          "data": { "...": "..." },
          "is_read": false,
          "read_at": null,
          "created_at": "2026-12-02T12:00:00+00:00"
        }
      ]
    }
  }
}
```
