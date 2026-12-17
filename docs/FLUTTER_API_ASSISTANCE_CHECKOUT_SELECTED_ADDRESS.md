# Flutter Developer Assistance Guide: Selected Address Checkout & Delivery

Checkout now automatically locks onto the customer's **currently selected saved address** (`customer_addresses` where `is_selected = true`) and creates the order for delivery to that exact address.

---

## 1. End-to-End Address & Checkout Flow

1. **Fetch / Add / Select Address:**
   - `GET /api/customer/addresses` — returns `selected_address_id`, `selected_address`, and `addresses`.
   - `POST /api/customer/addresses` — adds a new address (auto-selected by default).
   - `POST /api/customer/addresses/{id}/select` — switches the active selected address.
2. **Load Checkout Summary:**
   - `GET /api/customer/checkout/summary` — `data.delivery_details` automatically reflects the currently selected address.
3. **Place Order (`POST /api/customer/checkout`):**
   - If the customer has a selected address (`selected_address_id != null`), **no `address`, `lat`, or `long` needs to be sent** in the checkout request body.
   - Even if `address`, `lat`, or `long` are sent in the request body, the backend **keeps the selected address** and creates the order with `customer_address_id`, `delivery_address`, `delivery_lat`, and `delivery_long` from that selected address.
   - You may still pass optional `mobile` or `alternate_mobile` if needed.

---

## 2. Updated `GET /api/customer/checkout/summary` Response

### Sample `data.delivery_details`
```json
{
  "selected_address_id": 12,
  "selected_address": {
    "id": 12,
    "customer_id": 5,
    "address": "B-42, Gomti Nagar",
    "landmark": "Opp. Metro Station",
    "pincode": "226010",
    "state": "Uttar Pradesh",
    "city": "Lucknow",
    "lat": "26.8612345",
    "long": "80.9912345",
    "is_selected": true,
    "created_at": "2026-12-17T05:30:00.000000Z",
    "updated_at": "2026-12-17T05:30:00.000000Z"
  },
  "address": "B-42, Gomti Nagar, Opp. Metro Station, Lucknow, Uttar Pradesh - 226010",
  "lat": 26.8612345,
  "long": 80.9912345,
  "mobile": "9777777777",
  "alternate_mobile": null,
  "is_delivery_ready": true,
  "missing_fields": []
}
```

### Field Notes
- `selected_address_id`: `int?` — ID of the active `CustomerAddress` (`null` if no address is selected/saved yet).
- `selected_address`: `Map<String, dynamic>?` — Full selected address object (`null` if none).
- `address`: `string?` — Formatted delivery address (`address, landmark, city, state - pincode`) when a saved address is selected.
- `is_delivery_ready`: `bool` — `true` when `address`, `lat`, `long`, and `mobile` are all present.

---

## 3. Updated `POST /api/customer/checkout` Response

### Request Body (when address is already selected)
```json
{
  "alternate_mobile": "9666666666"
}
```
*(Can also be an empty `{}` body if `mobile` is already on the customer profile.)*

### Sample `200 OK` Response (relevant fields)
```json
{
  "auth_status": true,
  "res": "success",
  "msg": "Checkout initiated. Redirect to Cashfree to complete payment.",
  "token_type": "Bearer",
  "data": {
    "delivery_details": {
      "selected_address_id": 12,
      "selected_address": {
        "id": 12,
        "customer_id": 5,
        "address": "B-42, Gomti Nagar",
        "landmark": "Opp. Metro Station",
        "pincode": "226010",
        "state": "Uttar Pradesh",
        "city": "Lucknow",
        "lat": "26.8612345",
        "long": "80.9912345",
        "is_selected": true
      },
      "address": "B-42, Gomti Nagar, Opp. Metro Station, Lucknow, Uttar Pradesh - 226010",
      "lat": 26.8612345,
      "long": 80.9912345,
      "mobile": "9777777777",
      "alternate_mobile": "9666666666",
      "is_delivery_ready": true,
      "missing_fields": []
    },
    "order": {
      "id": 45,
      "order_number": "ORD-ABC123XYZ0",
      "customer_address_id": 12,
      "delivery_address": "B-42, Gomti Nagar, Opp. Metro Station, Lucknow, Uttar Pradesh - 226010",
      "delivery_lat": 26.8612345,
      "delivery_long": 80.9912345,
      "payment_status": "pending",
      "order_status": "pending_payment",
      "grand_total": 1050
    },
    "cashfree": {
      "cf_order_id": "123456",
      "payment_session_id": "session_...",
      "environment": "sandbox",
      "redirect_url": "https://..."
    }
  }
}
```

### `422 Unprocessable Entity` (if no address is selected and user has no fallback address)
```json
{
  "auth_status": true,
  "res": "error",
  "msg": "Please set your delivery address, GPS location (lat/long), and mobile number before checkout.",
  "token_type": "Bearer",
  "data": {
    "missing_fields": ["address", "lat", "long"],
    "delivery_details": {
      "selected_address_id": null,
      "selected_address": null,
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

---

## 4. Flutter Dart Models

```dart
class DeliveryDetailsModel {
  final int? selectedAddressId;
  final Map<String, dynamic>? selectedAddress;
  final String? address;
  final double? lat;
  final double? long;
  final String? mobile;
  final String? alternateMobile;
  final bool isDeliveryReady;
  final List<String> missingFields;

  DeliveryDetailsModel({
    this.selectedAddressId,
    this.selectedAddress,
    this.address,
    this.lat,
    this.long,
    this.mobile,
    this.alternateMobile,
    required this.isDeliveryReady,
    required this.missingFields,
  });

  factory DeliveryDetailsModel.fromJson(Map<String, dynamic> json) {
    return DeliveryDetailsModel(
      selectedAddressId: (json['selected_address_id'] as num?)?.toInt(),
      selectedAddress: json['selected_address'] as Map<String, dynamic>?,
      address: json['address'] as String?,
      lat: (json['lat'] as num?)?.toDouble(),
      long: (json['long'] as num?)?.toDouble(),
      mobile: json['mobile'] as String?,
      alternateMobile: json['alternate_mobile'] as String?,
      isDeliveryReady: json['is_delivery_ready'] == true,
      missingFields: (json['missing_fields'] as List<dynamic>? ?? [])
          .map((e) => e.toString())
          .toList(),
    );
  }
}
```

---

## 5. Flutter UI Integration Checklist

- **Checkout Screen Header:** Show `deliveryDetails.address` (and `deliveryDetails.mobile`) from `GET /api/customer/checkout/summary`.
- **Change Address Button:** Navigate to the Saved Addresses screen (`GET /api/customer/addresses`), let the user add (`POST /api/customer/addresses`) or select (`POST /api/customer/addresses/{id}/select`) an address, then re-fetch `GET /api/customer/checkout/summary` when returning to Checkout.
- **Guard Before Pay Button:** If `!deliveryDetails.isDeliveryReady` or `deliveryDetails.selectedAddressId == null`, prompt the user to select/add a delivery address before calling `POST /api/customer/checkout`.
