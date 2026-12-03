# Flutter Developer Assistance Guide: Vendor Order Review, Accept/Reject, Filters & WhatsApp Location Sharing

This document covers the new **Vendor Order Management** APIs and notification payload updates in **BuilDeck** for the **Vendor Flutter App**:
1. **Vendor Orders List with Search, Date & Status Filters** (`GET /api/vendor/orders`)
2. **Order Review Details** (`GET /api/vendor/orders/{orderId}`)
3. **Accept / Reject Order** (`POST /api/vendor/orders/{orderId}/accept`, `POST /api/vendor/orders/{orderId}/reject`)
4. **Customer Location & WhatsApp Share Payload**
5. **Updated `OrderReceivedVendorNotification` Payload**
6. **Flutter Integration Snippets (`url_launcher` + Debounced Filters)**

All `/api/vendor/orders...` endpoints require:
- Header: `Authorization: Bearer <vendor_sanctum_token>`
- Header: `Accept: application/json`
- Authenticated user must have an **approved** `VendorProfile` (otherwise `403`).

---

## 1. List Vendor Orders (with Filters & Summary Counts)

**Endpoint:** `GET /api/vendor/orders`

### Query Parameters (All Optional)
| Parameter | Type | Description |
| :--- | :--- | :--- |
| `search` | `string` | Searches `order_number`, `delivery_mobile`, `delivery_address`, customer `name` / `email` / `mobile`, and vendor's product `name` / `sku`. |
| `vendor_status` | `string` | Filter by review status: `pending_review`, `accepted`, or `rejected`. |
| `payment_status` | `string` | Filter by payment status: `paid`, `pending`, `failed`, or `cancelled`. |
| `from_date` | `string` | Filter orders created on or after date (`YYYY-MM-DD`). |
| `to_date` | `string` | Filter orders created on or before date (`YYYY-MM-DD`). |
| `per_page` | `int` | Items per page (`1`–`100`, default `15`). |
| `page` | `int` | Page number for pagination. |

### Sample Request
```http
GET /api/vendor/orders?vendor_status=pending_review&from_date=2026-12-01&to_date=2026-12-03&search=ORD-
Authorization: Bearer <token>
Accept: application/json
```

### Sample Response (`200 OK`)
```json
{
  "auth_status": true,
  "res": "success",
  "msg": "Vendor orders fetched successfully.",
  "token_type": "Bearer",
  "data": {
    "summary": {
      "total_orders": 12,
      "pending_review": 4,
      "accepted": 7,
      "rejected": 1
    },
    "orders": [
      {
        "id": 15,
        "order_number": "ORD-20261203-0015",
        "order_status": "confirmed",
        "payment_status": "paid",
        "paid_at": "2026-12-03T11:20:00+00:00",
        "created_at": "2026-12-03T11:18:45+00:00",
        "vendor_status": "pending_review",
        "vendor_reviewed_at": null,
        "vendor_rejection_reason": null,
        "vendor_subtotal": 1600,
        "vendor_delivery_charge": 150,
        "vendor_total": 1750,
        "customer": {
          "id": 22,
          "name": "Rahul Verma",
          "mobile": "9876543210",
          "alternate_mobile": "9876500000",
          "email": "rahul@example.com"
        },
        "delivery_location": {
          "address": "Plot 42, Gomti Nagar, Lucknow",
          "lat": 26.8467,
          "long": 80.9462,
          "google_maps_url": "https://www.google.com/maps?q=26.8467,80.9462"
        },
        "whatsapp_share": {
          "message": "Order: ORD-20261203-0015\nCustomer: Rahul Verma\nMobile: 9876543210\nAlt Mobile: 9876500000\nAddress: Plot 42, Gomti Nagar, Lucknow\nLocation: https://www.google.com/maps?q=26.8467,80.9462\nAmount: ₹1,750.00",
          "share_url": "https://wa.me/?text=Order%3A%20ORD-20261203-0015...",
          "customer_chat_url": "https://wa.me/9876543210?text=Order%3A%20ORD-20261203-0015...",
          "google_maps_url": "https://www.google.com/maps?q=26.8467,80.9462"
        },
        "items_count": 1,
        "items": [
          {
            "id": 31,
            "product_id": 10,
            "product_name": "UltraTech OPC 53",
            "product_sku": "UT-OPC-53",
            "cover_image_url": "https://example.com/storage/products/covers/cement.jpg",
            "uom_id": 2,
            "uom_name": "Bag",
            "uom_symbol": "bag",
            "variant_label": "50 Kg Bag",
            "purchase_type": "package",
            "quantity": 4,
            "unit_price": 400,
            "total_price": 1600,
            "vendor_delivery_charge": 150,
            "vendor_status": "pending_review"
          }
        ]
      }
    ],
    "pagination": {
      "current_page": 1,
      "last_page": 1,
      "per_page": 15,
      "total": 1
    }
  }
}
```

---

## 2. Review Single Order Details

**Endpoint:** `GET /api/vendor/orders/{orderId}`

Returns the same structured order object inside `data` (only for items belonging to the authenticated vendor).

---

## 3. Accept Order

**Endpoint:** `POST /api/vendor/orders/{orderId}/accept`

### Business Rules
- Order must contain at least one item belonging to the authenticated vendor (`404` otherwise).
- `order_status` must not be `cancelled` (`422`).
- `payment_status` must be `paid` (`422` if unpaid).
- Current `vendor_status` must be `pending_review` (`422` if already `accepted` or `rejected`).

### Response (`200 OK`)
Returns `"msg": "Order accepted successfully."` and the updated order object inside `data` (with `vendor_status: "accepted"`, `vendor_reviewed_at`, `delivery_location`, and `whatsapp_share`).

---

## 4. Reject Order

**Endpoint:** `POST /api/vendor/orders/{orderId}/reject`

### Request Body (Optional)
```json
{
  "reason": "Stock not available for immediate dispatch"
}
```

### Rules
- `reason` is optional (`nullable`, `string`, max `255` chars).
- Cannot reject an already `accepted` or `rejected` order (`422`).

### Response (`200 OK`)
Returns `"msg": "Order rejected successfully."` and the updated order object inside `data` with `vendor_status: "rejected"`, `vendor_reviewed_at`, and `vendor_rejection_reason`.

---

## 5. Vendor Notification Payload Update (`OrderReceivedVendorNotification`)

In `GET /api/vendor/notifications`, new order notifications (`type: "vendor_new_order"`) now include:
- `customer_name`
- `delivery_lat`
- `delivery_long`
- `google_maps_url`
- `whatsapp_share` (`message`, `share_url`)

alongside `order_id`, `order_number`, `vendor_total`, `items`, `delivery_address`, `delivery_mobile`, and `delivery_alternate_mobile`.

---

## 6. Flutter Integration Snippets

### A. Open WhatsApp Share / Google Maps (`url_launcher`)
```dart
import 'package:url_launcher/url_launcher.dart';

Future<void> launchExternalUrl(String? rawUrl) async {
  if (rawUrl == null || rawUrl.isEmpty) return;
  final uri = Uri.parse(rawUrl);
  if (!await launchUrl(uri, mode: LaunchMode.externalApplication)) {
    throw Exception('Could not launch $rawUrl');
  }
}
```

Usage on order card / review screen:
- **Share Customer Location on WhatsApp (to driver/team):**
  `launchExternalUrl(order['whatsapp_share']['share_url'])`
- **Message Customer on WhatsApp:**
  `launchExternalUrl(order['whatsapp_share']['customer_chat_url'])`
- **Open Customer Location in Google Maps:**
  `launchExternalUrl(order['delivery_location']['google_maps_url'])`

### B. Debounced Search + Date + Status Filter
```dart
Timer? _debounce;

void onSearchChanged(String value) {
  _debounce?.cancel();
  _debounce = Timer(const Duration(milliseconds: 350), () {
    fetchVendorOrders(
      search: value.trim(),
      vendorStatus: selectedStatus, // null | 'pending_review' | 'accepted' | 'rejected'
      fromDate: selectedFromDate,   // 'YYYY-MM-DD'
      toDate: selectedToDate,       // 'YYYY-MM-DD'
    );
  });
}
```
