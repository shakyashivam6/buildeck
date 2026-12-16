# BuilDeck — Customer Address Management API Specification (Flipkart-Style Flow)

> **Target:** Laravel Backend Developers  
> **Auth:** Laravel Sanctum (`Authorization: Bearer <SANCTUM_TOKEN>`)  
> **Methods:** `GET` and `POST` only  
> **Reference Flow:** Flipkart-style address management (Map/GPS `lat` + `long` -> auto-filled `address`, `pincode`, `state`, `city` + optional `landmark`, single active "Delivering to" address, and saved addresses list).  
> **Headers:**
> ```http
> Accept: application/json
> Content-Type: application/json
> Authorization: Bearer <SANCTUM_TOKEN>
> ```

---

## 📌 Standard API Response Envelope

All endpoints must follow the existing BuilDeck response structure:

```json
{
  "auth_status": true,
  "res": "success",
  "msg": "Human-readable status message.",
  "token_type": "Bearer",
  "data": { ... }
}
```

- `auth_status`: `true` for authenticated requests, `false` when unauthenticated (`401`).
- `res`: `"success"` or `"error"`.
- `msg`: Human-readable message for UI feedback.
- `data`: Object, array, or `null`.

---

## 🗄️ Database Schema (`customer_addresses`)

| Column | Type | Nullable | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | No | Primary key |
| `customer_id` | `bigint unsigned` | No | FK -> `customers.id` (cascade delete) |
| `address` | `text` | No | Auto-filled / entered street & house address |
| `landmark` | `varchar(255)` | Yes | Optional nearby landmark |
| `pincode` | `varchar(10)` | No | 6-digit postal / PIN code |
| `state` | `varchar(100)` | No | State name |
| `city` | `varchar(100)` | No | City name |
| `lat` | `decimal(10,7)` | No | Latitude |
| `long` | `decimal(10,7)` | No | Longitude |
| `is_selected` | `boolean` | No | Default `false`. Only **one** address per customer is `true` (active "Delivering to" address) |
| `created_at` | `timestamp` | Yes | |
| `updated_at` | `timestamp` | Yes | |

---

## 1. List Added & Selected Addresses (Flipkart "Saved Addresses" Sheet/Screen)

Returns the customer's currently selected delivery address (`selected_address`) and the full list of saved `addresses` (ordered with `is_selected DESC, id DESC` so the active address appears first, just like Flipkart).

- **Method:** `GET`
- **URL:** `/api/customer/addresses`
- **Auth:** Required (`auth:sanctum`)

### ✅ Success Response (`200 OK`)

```json
{
  "auth_status": true,
  "res": "success",
  "msg": "Addresses fetched successfully.",
  "token_type": "Bearer",
  "data": {
    "selected_address_id": 12,
    "selected_address": {
      "id": 12,
      "customer_id": 45,
      "address": "Plot 42, Sector 18",
      "landmark": "Opposite City Mall",
      "pincode": "110075",
      "state": "Delhi",
      "city": "New Delhi",
      "lat": "28.5921000",
      "long": "77.0460000",
      "is_selected": true,
      "created_at": "2026-12-16T05:10:00.000000Z",
      "updated_at": "2026-12-16T05:15:00.000000Z"
    },
    "addresses": [
      {
        "id": 12,
        "customer_id": 45,
        "address": "Plot 42, Sector 18",
        "landmark": "Opposite City Mall",
        "pincode": "110075",
        "state": "Delhi",
        "city": "New Delhi",
        "lat": "28.5921000",
        "long": "77.0460000",
        "is_selected": true,
        "created_at": "2026-12-16T05:10:00.000000Z",
        "updated_at": "2026-12-16T05:15:00.000000Z"
      },
      {
        "id": 9,
        "customer_id": 45,
        "address": "B-204, Green Park",
        "landmark": "Near Metro Gate 2",
        "pincode": "110016",
        "state": "Delhi",
        "city": "New Delhi",
        "lat": "28.5584000",
        "long": "77.2029000",
        "is_selected": false,
        "created_at": "2026-12-10T10:00:00.000000Z",
        "updated_at": "2026-12-10T10:00:00.000000Z"
      }
    ]
  }
}
```

> **Empty State:** If the customer has no saved addresses yet, return `selected_address_id: null`, `selected_address: null`, and `addresses: []` with `200 OK`.

---

## 2. Add a New Address (Flipkart "Add Delivery Address" Flow)

Creates a new address using `lat`, `long`, `address`, `pincode`, `state`, `city`, and optional `landmark`. By default (like Flipkart), a newly added address is immediately set as the active delivery address (`is_selected: true`).

- **Method:** `POST`
- **URL:** `/api/customer/addresses`
- **Auth:** Required (`auth:sanctum`)

### 📤 Request Body

```json
{
  "address": "Plot 42, Sector 18",
  "landmark": "Opposite City Mall",
  "pincode": "110075",
  "state": "Delhi",
  "city": "New Delhi",
  "lat": 28.5921,
  "long": 77.0460,
  "is_selected": true
}
```

### 📋 Validation Rules

| Field | Rules |
| :--- | :--- |
| `address` | `required\|string\|max:500` |
| `landmark` | `nullable\|string\|max:255` |
| `pincode` | `required\|string\|max:10` |
| `state` | `required\|string\|max:100` |
| `city` | `required\|string\|max:100` |
| `lat` | `required\|numeric\|between:-90,90` |
| `long` | `required\|numeric\|between:-180,180` |
| `is_selected` | `nullable\|boolean` (defaults to `true` if omitted or if first address) |

### ✅ Success Response (`201 Created`)

```json
{
  "auth_status": true,
  "res": "success",
  "msg": "Address added successfully.",
  "token_type": "Bearer",
  "data": {
    "id": 12,
    "customer_id": 45,
    "address": "Plot 42, Sector 18",
    "landmark": "Opposite City Mall",
    "pincode": "110075",
    "state": "Delhi",
    "city": "New Delhi",
    "lat": "28.5921000",
    "long": "77.0460000",
    "is_selected": true,
    "created_at": "2026-12-16T05:10:00.000000Z",
    "updated_at": "2026-12-16T05:10:00.000000Z"
  }
}
```

---

## 3. Select an Address (Flipkart "Deliver Here" / Radio Selection)

Marks an existing saved address as the active delivery address (`is_selected = true`) and unselects all other addresses for that customer.

- **Method:** `POST`
- **URL:** `/api/customer/addresses/{id}/select`
- **Auth:** Required (`auth:sanctum`)

### 📤 Request Body
No body required.

### ✅ Success Response (`200 OK`)

```json
{
  "auth_status": true,
  "res": "success",
  "msg": "Address selected successfully.",
  "token_type": "Bearer",
  "data": {
    "selected_address_id": 9,
    "selected_address": {
      "id": 9,
      "customer_id": 45,
      "address": "B-204, Green Park",
      "landmark": "Near Metro Gate 2",
      "pincode": "110016",
      "state": "Delhi",
      "city": "New Delhi",
      "lat": "28.5584000",
      "long": "77.2029000",
      "is_selected": true,
      "created_at": "2026-12-10T10:00:00.000000Z",
      "updated_at": "2026-12-16T05:20:00.000000Z"
    }
  }
}
```

---

## ⚠️ Error Responses

### `401 Unauthorized` (Missing/Invalid Token)
```json
{
  "auth_status": false,
  "res": "error",
  "msg": "Unauthenticated.",
  "token_type": "Bearer",
  "data": null
}
```

### `404 Not Found` (Address doesn't exist or belongs to another customer)
```json
{
  "auth_status": true,
  "res": "error",
  "msg": "Address not found.",
  "token_type": "Bearer",
  "data": null
}
```

### `422 Unprocessable Entity` (Validation Error)
```json
{
  "auth_status": true,
  "res": "error",
  "msg": "The pincode field is required.",
  "token_type": "Bearer",
  "data": {
    "errors": {
      "pincode": ["The pincode field is required."]
    }
  }
}
```

---

## ⚙️ Backend Business Rules (Flipkart Behavior)

1. **Ownership:** Every `GET` and `POST` operation must scope by `customer_id = auth()->id()`.
2. **Single Active Address:** Use a DB transaction when setting `is_selected = true`:
   - Set `is_selected = false` for all other addresses of `auth()->id()`.
   - Set `is_selected = true` on the target address.
3. **Auto-Select on Add:** Like Flipkart, when a customer adds a new address (or their very first address), default `is_selected = true` so it becomes the active delivery address immediately.
4. **Ordering:** Always return the `addresses` list with `is_selected DESC, id DESC` so the active address is at the top.
