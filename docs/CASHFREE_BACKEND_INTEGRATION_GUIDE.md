# Cashfree PG Flutter SDK Integration: Backend Requirements & Specifications

This document details the backend requirements and API specifications needed to support **Cashfree PG Flutter SDK** (`flutter_cashfree_pg_sdk: 2.7.0+55`) integration in **BuilDeck**.

With the Cashfree Flutter SDK, payments are executed natively inside the app via `CFPaymentGatewayService` using `payment_session_id`, eliminating external browser URL redirects.

---

## 1. Cashfree Server-to-Server Order Creation (`POST /pg/orders`)

When the customer initiates checkout, the backend server must make an authenticated request to Cashfree's `/pg/orders` API endpoint to obtain a `payment_session_id`.

- **Sandbox URL:** `https://sandbox.cashfree.com/pg/orders`
- **Production URL:** `https://api.cashfree.com/pg/orders`

### Required Request Headers:
```http
Content-Type: application/json
x-api-version: 2023-08-01   # Configurable via CASHFREE_API_VERSION in .env (e.g. 2023-08-01 or 2025-01-01)
x-client-id: <YOUR_CASHFREE_APP_ID>
x-client-secret: <YOUR_CASHFREE_SECRET_KEY>
```

### Request Payload:
```json
{
  "order_id": "ORD-AB12CD34EF",
  "order_amount": 950.00,
  "order_currency": "INR",
  "customer_details": {
    "customer_id": "cust_15",
    "customer_name": "Sharma Construction",
    "customer_email": "sharma@example.com",
    "customer_phone": "9777777777"
  },
  "order_meta": {
    "return_url": "https://buildeck.in/api/customer/payments/cashfree/callback?order_id={order_id}",
    "notify_url": "https://buildeck.in/api/webhooks/cashfree"
  }
}
```

---

## 2. Customer Checkout API Response Specification (`POST /api/customer/checkout`)

Upon creating the order with Cashfree, the backend `POST /api/customer/checkout` endpoint must return the `payment_session_id` and environment flag in the JSON response payload.

### Expected Success Response (`200 OK`):
```json
{
  "auth_status": true,
  "res": "success",
  "msg": "Checkout initiated successfully.",
  "token_type": "Bearer",
  "data": {
    "order": {
      "id": 15,
      "order_number": "ORD-AB12CD34EF",
      "payment_status": "pending",
      "order_status": "pending_payment",
      "grand_total": 950.00
    },
    "cashfree": {
      "cf_order_id": "99887766",
      "payment_session_id": "session_3a9f1b2c...",
      "environment": "SANDBOX",
      "redirect_url": "https://sandbox.cashfree.com/pg/view/sessions/checkout/session_3a9f1b2c..."
    },
    "payment_details": { ... },
    "delivery_details": { ... }
  }
}
```

> **Key Fields Needed by Flutter SDK:**
> - `data.cashfree.payment_session_id`: **Mandatory.** Used by `CFSessionBuilder` to launch the native Cashfree SDK payment UI.
> - `data.cashfree.environment`: **Mandatory.** `"SANDBOX"` or `"PRODUCTION"`.
> - `data.order.order_number`: **Mandatory.** Unique order reference.

---

## 3. Order Payment Status Verification API (`GET /api/customer/orders/{orderNumber}/payment-status`)

When payment completion is triggered in Flutter, the client app calls this endpoint to confirm payment status directly from your database and Cashfree servers.

### Backend Workflow for Status Check:
1. Retrieve order using `{orderNumber}`.
2. If status is `pending` or `pending_payment`, query Cashfree's `GET /pg/orders/{order_id}` endpoint using your Cashfree API keys.
3. If Cashfree returns `order_status: "PAID"`:
   - Update database order `payment_status` to `"paid"`.
   - Update `order_status` to `"confirmed"`.
   - Clear customer active cart.
   - Dispatch queued `OrderPaid` event → `SendOrderPaidNotifications` listener (FCM push notification + in-app bell notification to Customer & Vendor).
4. Return updated status response to Flutter client.

### Expected Verification Response (`200 OK`):
```json
{
  "auth_status": true,
  "res": "success",
  "msg": "Order payment status fetched successfully.",
  "token_type": "Bearer",
  "data": {
    "order_id": 15,
    "order_number": "ORD-AB12CD34EF",
    "payment_status": "paid",
    "order_status": "confirmed",
    "grand_total": 950.00,
    "paid_at": "2026-12-03T11:20:00+00:00",
    "redirect_url": "https://sandbox.cashfree.com/pg/view/sessions/checkout/session_3a9f1b2c..."
  }
}
```

---

## 4. Cashfree Webhook & Callback Handlers

- **Webhook (`POST /api/customer/payments/cashfree/callback` and `POST /api/webhooks/cashfree`):**
  - Configure Cashfree Merchant Dashboard webhook (`PAYMENT_SUCCESS_WEBHOOK`) to `https://buildeck.in/api/customer/payments/cashfree/callback` (both paths are active).
  - Verifies `x-webhook-signature` and `x-webhook-timestamp` via HMAC-SHA256, idempotently marks the order `paid` / `confirmed`, clears the cart, and dispatches `OrderPaid`.
- **Browser / WebView Return URL (`GET /api/customer/payments/cashfree/callback?order_id={order_number}`):**
  - Verifies payment status server-side and redirects to `buildeck://payment-result?order_number=...&status=...` (pass `?format=json` or `Accept: application/json` for JSON).

---

## 5. Backend Status & Confirmation for Flutter Developer

1. **`payment_session_id` returning in Checkout API:**
   - **Confirmed (`✅ Live`):** `POST /api/customer/checkout` returns `data.cashfree.payment_session_id`, `data.cashfree.cf_order_id`, and `data.cashfree.redirect_url` for every generated order.

2. **Environment Flag:**
   - **Confirmed (`✅ Live`):** `data.cashfree.environment` returns `"SANDBOX"` or `"PRODUCTION"` automatically based on `CASHFREE_ENV`.

3. **Cashfree API Version Header:**
   - **Confirmed (`✅ Configured`):** Controlled via `CASHFREE_API_VERSION` in `.env` (default `2023-08-01`; supports `2025-01-01`).

4. **Webhooks Setup:**
   - **Confirmed (`✅ Backend Ready`):** Both `POST /api/customer/payments/cashfree/callback` and `POST /api/webhooks/cashfree` are implemented and verified. Ensure `PAYMENT_SUCCESS_WEBHOOK` is enabled on the Cashfree Merchant Dashboard pointing to `https://buildeck.in/api/customer/payments/cashfree/callback`.

5. **Merchant Credentials Check:**
   - **Confirmed (`✅ Configured`):** `CASHFREE_ENV`, `CASHFREE_APP_ID`, `CASHFREE_SECRET_KEY`, and `CASHFREE_API_VERSION` are set in `.env`.
