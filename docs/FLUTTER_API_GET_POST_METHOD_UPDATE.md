# Flutter Developer Assistance Guide: API Routes Standardized to `GET` & `POST` Only

All mobile API routes in `routes/api.php` now strictly use **`GET`** and **`POST`** HTTP methods only (`PUT`, `PATCH`, and `DELETE` have been removed).

---

## 1. Updated Routes (Breaking Method / URL Changes)

Update the following 5 API calls in your Flutter `CustomerApi` and `VendorApi` clients:

| App | Action | Old Method & Endpoint | New Method & Endpoint |
| :--- | :--- | :--- | :--- |
| **Vendor App** | Remove FCM Token (Logout) | `DELETE /api/vendor/fcm-token` | `POST /api/vendor/fcm-token/remove` |
| **Vendor App** | Update Product Price / Availability / Variants | `PUT /api/vendor/products/{id}/update` | `POST /api/vendor/products/{id}/update` |
| **Vendor App** | Toggle Product Availability | `PATCH /api/vendor/products/{id}/toggle-status` | `POST /api/vendor/products/{id}/toggle-status` |
| **Customer App** | Remove FCM Token (Logout) | `DELETE /api/customer/fcm-token` | `POST /api/customer/fcm-token/remove` |
| **Customer App** | Remove Item from Cart | `DELETE /api/customer/cart/{id}` | `POST /api/customer/cart/{id}/remove` |

---

## 2. Complete Reference of All `GET` & `POST` Mobile APIs

### Public / Shared Endpoints
- `GET /api/locations/states`
- `GET /api/locations/cities/{stateId}`
- `GET /api/customer/payments/cashfree/callback`
- `POST /api/customer/payments/cashfree/callback` (Cashfree Webhook)
- `POST /api/webhooks/cashfree` (Cashfree Webhook)

### Vendor App (`/api/vendor/...`)
- `POST /api/vendor/register`
- `POST /api/vendor/login`
- **Authenticated (`auth:sanctum`):**
  - `GET /api/vendor/profile`
  - `POST /api/vendor/profile`
  - `POST /api/vendor/fcm-token`
  - `POST /api/vendor/fcm-token/remove`
  - `GET /api/vendor/notifications`
  - `POST /api/vendor/notifications/read-all`
  - `POST /api/vendor/notifications/{id}/read`
  - `POST /api/vendor/logout`
  - `GET /api/vendor/products/catalog`
  - `GET /api/vendor/products/my-inventory`
  - `POST /api/vendor/products/add-to-inventory`
  - `POST /api/vendor/products/{id}/update`
  - `POST /api/vendor/products/{id}/add-stock`
  - `POST /api/vendor/products/{id}/toggle-status`
  - `GET /api/vendor/products/{id}/stock-ledger`
  - `GET /api/vendor/orders`
  - `GET /api/vendor/orders/{orderId}`
  - `POST /api/vendor/orders/{orderId}/accept`
  - `POST /api/vendor/orders/{orderId}/reject`

### Customer App (`/api/customer/...`)
- `POST /api/customer/register`
- `POST /api/customer/login`
- `GET /api/customer/catalog`
- `GET /api/customer/products/{productId}`
- `GET /api/customer/vendors`
- `GET /api/customer/vendors/{vendorId}/shop`
- `GET /api/customer/products/{productId}/pricing-modal`
- **Authenticated (`auth:sanctum`):**
  - `GET /api/customer/profile`
  - `POST /api/customer/profile`
  - `POST /api/customer/fcm-token`
  - `POST /api/customer/fcm-token/remove`
  - `POST /api/customer/logout`
  - `GET /api/customer/cart`
  - `POST /api/customer/cart/add`
  - `POST /api/customer/cart/{id}/remove`
  - `GET /api/customer/checkout/summary`
  - `POST /api/customer/checkout`
  - `GET /api/customer/orders/{orderNumber}/payment-status`
  - `GET /api/customer/notifications`
  - `POST /api/customer/notifications/read-all`
  - `POST /api/customer/notifications/{id}/read`
