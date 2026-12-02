# Step 5: Admin Checkout Rule Master, Checkout Payment Details & Delivery Validation

## 1. Objective & Context

Mobile application me cart me product add hone ke baad checkout par transparent **Payment Details** dikhane aur delivery ke liye customer ki **GPS location, address, aur contact numbers** ko enforce karne ke liye ye architecture implement kiya gaya hai:

1. **Admin-Controlled Platform Fee & Waive-Off Switch:**
   - Admin panel me ek naya main menu **Master** aur uske andar submenu **Checkout Rule** banaya gaya hai.
   - Admin yahan se `platform_fee`, `is_platform_fee_waived` (switch), aur `waive_off_label` (default `"Waived Off"`) control kar sakta hai.
   - Default configuration me platform fee waived off rehti hai (`is_platform_fee_waived = true`), jisse mobile app me platform fee dikhne ke saath-saath `"Waived Off"` (₹0.00 payable) show hota hai.
2. **Checkout Payment Details Breakdown:**
   - `GET /api/customer/cart`, `GET /api/customer/checkout/summary`, aur `POST /api/customer/checkout` sabhi standardized `payment_details` return karte hain.
3. **Delivery Location & Contact Enforcement:**
   - Checkout proceed karne se pehle backend ensure karta hai ki customer ka **delivery address**, **GPS coordinates (`lat`, `long`)**, aur **mandatory `mobile` number** set ho.
   - **`alternate_mobile`** optional field hai jo customer profile aur checkout dono jagah support hota hai.
4. **Vendor Basic Delivery Charge (Vendor Mobile App -> Checkout Calculation):**
   - Har vendor apne mobile app se apna **basic delivery charge** (`basic_delivery_charge`) set aur update kar sakega.
   - Order checkout par cart me maujood **unique vendors** ke hisaab se har vendor ka `basic_delivery_charge` ek baar calculate hoga (multi-vendor cart hone par har vendor ka alag delivery charge add hoga, jo existing `multi_vendor_warning` ke saath align karta hai).
5. **Cashfree Payment Gateway Redirect (Sandbox / Production via `.env`):**
   - Checkout confirm karne par backend ek `Order` + `PaymentTransaction` create karega aur **Cashfree PG API** (`sandbox` testing environment `.env` keys ke through) se `payment_session_id` / hosted redirect URL generate karega.
   - Mobile app user ko Cashfree hosted payment page par redirect karega; payment complete hone ke baad return callback + webhook server-side payment status verify karke order confirm aur cart clear karega.
6. **Post-Payment FCM Push & In-App Notification Bell (Customer & Vendor):**
   - Payment successfully complete (`paid`) hote hi **Customer** ko order confirmation aur har **Vendor** ko naye order ki details ke saath **FCM Push Notification** (`FcmChannel`) aur **In-App Notification Bell** (`database` channel) dono par notify kiya jayega.

---

## 2. End-to-End Flow

```text
Admin Panel (Master -> Checkout Rule)
  └─ POST /admin/master/checkout-rules
       ├─ platform_fee (e.g. 20.00)
       ├─ is_platform_fee_waived (true / false)
       └─ waive_off_label ("Waived Off")
                 │
                 ▼
Mobile App (Vendor)
  └─ POST /api/vendor/profile (or /api/vendor/delivery-charge)
       └─ basic_delivery_charge (e.g. 150.00) -> saved on vendor_profiles

Mobile App (Customer)
  1. Add items to cart: POST /api/customer/cart/add
  2. View cart / checkout summary:
       GET /api/customer/cart
       GET /api/customer/checkout/summary
         ├─ payment_details: items_subtotal, delivery_charge_total,
         │                   vendor_delivery_charges[], platform_fee,
         │                   is_platform_fee_waived, platform_fee_waived_amount,
         │                   payable_platform_fee, platform_fee_label, grand_total
         └─ delivery_details: address, lat, long, mobile, alternate_mobile,
                              is_delivery_ready, missing_fields
  3. Proceed to Checkout: POST /api/customer/checkout
       ├─ Validates cart is non-empty
       ├─ Checks address, lat, long, mobile (returns 422 + missing_fields if incomplete)
       ├─ Accepts optional alternate_mobile
       ├─ Calculates per-vendor basic_delivery_charge + platform fee
       ├─ Saves delivery updates to user & creates Order (pending) + PaymentTransaction
       └─ Calls Cashfree PG API -> returns redirect_url & payment_session_id
  4. Payment Redirect & Verification:
       ├─ Mobile app opens Cashfree hosted checkout URL (redirect / WebView)
       ├─ Cashfree redirects to GET /api/customer/payments/cashfree/callback
       ├─ Cashfree sends async POST /api/webhooks/cashfree
       └─ Server verifies status via Cashfree GET /orders/{order_id}
            └─ If PAID (idempotent transition pending -> paid):
                 ├─ Marks Order & PaymentTransaction paid, clears cart_items
                 ├─ Dispatches OrderPlacedCustomerNotification (FCM + DB bell)
                 └─ Dispatches OrderReceivedVendorNotification to each vendor (FCM + DB bell)

Mobile App (In-App Notification Bell - Customer & Vendor)
  ├─ GET  /api/customer/notifications & /api/vendor/notifications (list + unread_count)
  ├─ POST .../notifications/{id}/read
  └─ POST .../notifications/read-all
```

---

## 3. Database & Models

### 3.1 `checkout_rules` Table
- **Migration:** `database/migrations/2026_12_02_114751_create_checkout_rules_table.php`
- **Columns:**
  - `id`
  - `platform_fee` (`decimal(10, 2)`, default `0.00`)
  - `is_platform_fee_waived` (`boolean`, default `true`)
  - `waive_off_label` (`string(100)`, nullable, default `'Waived Off'`)
  - `updated_by` (`foreignId` -> `users.id`, nullable, `nullOnDelete`)
  - `timestamps`
- **Model:** `app/Models/CheckoutRule.php`
  - `CheckoutRule::current()`: Active rule fetch karta hai ya default row create karta hai (`platform_fee: 0.00`, `is_platform_fee_waived: true`, `waive_off_label: 'Waived Off'`).
  - `calculatePaymentDetails(float $itemsSubtotal, float $deliveryChargeTotal = 0.00)`: Returns:
    - `items_subtotal`
    - `delivery_charge_total` (sum of distinct vendors' `basic_delivery_charge` in cart)
    - `platform_fee`
    - `is_platform_fee_waived`
    - `platform_fee_waived_amount`
    - `payable_platform_fee` (`0.00` when waived, else `platform_fee`)
    - `platform_fee_label` (`waive_off_label` when waived, else `null`)
    - `grand_total` (`items_subtotal + delivery_charge_total + payable_platform_fee`)

### 3.2 `users.alternate_mobile`
- **Migration:** `database/migrations/2026_12_02_114754_add_alternate_mobile_to_users_table.php`
- **Column:** `alternate_mobile` (`string(20)`, nullable, after `mobile`).
- **Model:** `app/Models/User.php` (`alternate_mobile` added to `#[Fillable([...])]`).

### 3.3 `vendor_profiles.basic_delivery_charge` *(Planned)*
- **Migration:** `add_basic_delivery_charge_to_vendor_profiles_table`
- **Column:** `basic_delivery_charge` (`decimal(10, 2)`, default `0.00`, after `supply_radius`).
- **Model:** `app/Models/VendorProfile.php` (`basic_delivery_charge` added to `$fillable` and `casts()`).

### 3.4 `orders`, `order_items`, and `payment_transactions` *(Planned)*
- **`orders` (`App\Models\Order`):** `id`, `order_number` (unique), `user_id`, `items_subtotal`, `delivery_charge_total`, `platform_fee`, `is_platform_fee_waived`, `payable_platform_fee`, `grand_total`, `delivery_address`, `delivery_lat`, `delivery_long`, `delivery_mobile`, `delivery_alternate_mobile`, `payment_status` (`pending`, `paid`, `failed`, `cancelled`), `order_status` (`pending_payment`, `confirmed`, `cancelled`), `timestamps`.
- **`order_items` (`App\Models\OrderItem`):** `id`, `order_id`, `vendor_id`, `product_id`, `uom_id`, `purchase_type`, `quantity`, `unit_price`, `total_price`, `vendor_delivery_charge`, `timestamps`.
- **`payment_transactions` (`App\Models\PaymentTransaction`):** `id`, `order_id`, `user_id`, `gateway` (`cashfree`), `cf_order_id`, `payment_session_id`, `redirect_url`, `amount`, `currency` (`INR`), `status` (`initiated`, `pending`, `success`, `failed`), `raw_request` (`json`), `raw_response` (`json`), `paid_at`, `timestamps`.

### 3.5 `notifications` Table *(Planned)*
- **Migration:** Standard Laravel `notifications` table (`php artisan make:notifications-table`).
- **Purpose:** Customer aur Vendor dono ke in-app notification bell ke liye unread/read notifications store karna (`notifiable_type`, `notifiable_id`, `type`, `data`, `read_at`).

---

## 4. Admin Panel Implementation

- **Controller:** `app/Http/Controllers/Admin/Master/CheckoutRuleController.php`
  - `index()`: Renders `Admin/Master/CheckoutRule/index` with current rule metadata (`updated_at`, `updated_by_name`).
  - `update(Request $request)`: Validates `platform_fee` (`required|numeric|min:0|max:999999.99`), `is_platform_fee_waived` (`required|boolean`), `waive_off_label` (`nullable|string|max:100`) and persists `updated_by`.
- **Web Routes (`routes/web.php`):**
  - `GET /admin/master/checkout-rules` (`admin.master.checkout-rules`)
  - `POST /admin/master/checkout-rules` (`admin.master.checkout-rules.update`)
- **Sidebar (`resources/js/Components/Admin/Sidebar.jsx`):**
  - Added main menu **Master** (`activePattern: 'admin.master.*'`) with child **Checkout Rule**.
- **Inertia Page (`resources/js/Pages/Admin/Master/CheckoutRule/index.jsx`):**
  - Platform Fee numeric input, Waive Off toggle switch, Waive Off Label input, and a live sample payment preview card.

---

## 5. Mobile API Contracts (`auth:sanctum`)

### 5.1 Vendor Delivery Charge API (`app/Http/Controllers/Api/VendorAuthController.php`) *(Planned)*
- `GET /api/vendor/profile` & `POST /api/vendor/login`: `vendor_profile.basic_delivery_charge` expose hoga.
- `POST /api/vendor/profile` (and/or `POST /api/vendor/delivery-charge`): Vendor apne mobile app se `basic_delivery_charge` (`nullable|numeric|min:0|max:99999.99`) set/update kar sakega.

### 5.2 Customer Profile (`app/Http/Controllers/Api/CustomerAuthController.php`)
- `GET /api/customer/profile` & `POST /api/customer/login`: `alternate_mobile` exposed in user payload.
- `POST /api/customer/profile`: Supports updating `mobile` (unique check ignoring current user), `alternate_mobile` (nullable), `address`, `lat`, and `long`.

### 5.3 Cart & Checkout (`app/Http/Controllers/Api/CustomerCartController.php`)
- `GET /api/customer/cart`
- `GET /api/customer/checkout/summary`
- `POST /api/customer/checkout`
  - **Optional Request Body Overrides:** `address`, `lat` (`-90` to `90`), `long` (`-180` to `180`), `mobile`, `alternate_mobile`.
  - **Delivery Charge Calculation *(Planned)*:**
    - Cart items ko `vendor_id` ke hisaab se group karke har unique vendor ka `basic_delivery_charge` once-per-vendor add hoga.
    - `payment_details` me `delivery_charge_total` aur `vendor_delivery_charges` (`[{ vendor_id, vendor_name, basic_delivery_charge }]`) include honge, aur `grand_total = items_subtotal + delivery_charge_total + payable_platform_fee`.
  - **Validation:**
    - Cart empty -> `422` (`Your cart is empty. Please add products before checkout.`).
    - Any of `address`, `lat`, `long`, `mobile` missing -> `422` with `data.missing_fields` and `data.delivery_details`.
    - `alternate_mobile` is optional.
  - **Success (`200`):** Updates provided delivery fields on the user record, creates `Order` + `OrderItem`s + `PaymentTransaction`, initiates Cashfree PG order, and returns `items`, `total_items_count`, `payment_details`, `delivery_details`, `multi_vendor_warning`, `order`, and `cashfree` (`cf_order_id`, `payment_session_id`, `redirect_url`).

---

## 6. Cashfree Payment Gateway Redirect Configuration *(Planned)*

### 6.1 Environment & Services Config (`.env`, `.env.example`, `config/services.php`)
```env
CASHFREE_ENV=sandbox
CASHFREE_APP_ID=your_testing_app_id
CASHFREE_SECRET_KEY=your_testing_secret_key
CASHFREE_API_VERSION=2023-08-01
CASHFREE_WEBHOOK_SECRET=
```
- **`config/services.php` (`cashfree`):**
  - `env`: `env('CASHFREE_ENV', 'sandbox')`
  - `app_id`: `env('CASHFREE_APP_ID')`
  - `secret_key`: `env('CASHFREE_SECRET_KEY')`
  - `api_version`: `env('CASHFREE_API_VERSION', '2023-08-01')`
  - `base_url`: `env('CASHFREE_ENV', 'sandbox') === 'production' ? 'https://api.cashfree.com/pg' : 'https://sandbox.cashfree.com/pg'`

### 6.2 Cashfree Service (`app/Services/CashfreeService.php`)
- Uses `Http::withHeaders(['x-client-id' => ..., 'x-client-secret' => ..., 'x-api-version' => ...])`.
- `createOrder(Order $order, User $customer, string $returnUrl, ?string $notifyUrl = null): array`: Calls `POST {base_url}/orders` with `order_id` (`$order->order_number`), `order_amount` (`$order->grand_total`), `order_currency` (`INR`), `customer_details`, and `order_meta` (`return_url`, `notify_url`).
- `getOrderStatus(string $orderNumber): array`: Calls `GET {base_url}/orders/{order_id}` for authoritative server-side verification.
- `verifyWebhookSignature(string $timestamp, string $rawBody, string $signature): bool`: Verifies Cashfree HMAC-SHA256 webhook signature.

### 6.3 Redirect Callback, Webhook & Status Endpoints (`routes/api.php`)
- `GET /api/customer/payments/cashfree/callback`: Cashfree redirect return URL; verifies status via `CashfreeService::getOrderStatus()`, updates `PaymentTransaction` & `Order` (`paid`/`failed`), clears `cart_items` on success, and redirects to mobile deep-link (`buildeck://payment-result?order_number=...&status=...`) or renders payment status response.
- `POST /api/webhooks/cashfree`: Idempotent server-to-server webhook handler with signature verification.
- `GET /api/customer/orders/{orderNumber}/payment-status` (`auth:sanctum`): Allows Flutter app to confirm final payment & order status after redirect.

---

## 7. Post-Payment Notifications (FCM + In-App Notification Bell) *(Planned)*

### 7.1 Dual-Channel Laravel Notifications (`database` + `FcmChannel`)
Existing `App\Notifications\Channels\FcmChannel` aur `User::routeNotificationForFcm()` ko reuse karke dono notifications `['database', FcmChannel::class]` channels par dispatch hongi:
- **`App\Notifications\OrderPlacedCustomerNotification`:**
  - **Recipient:** Customer (`$order->user`).
  - **FCM & Bell Payload:** Order number, `grand_total`, `items_count`, `payment_status = paid`, aur deep-link `type = order_placed`.
- **`App\Notifications\OrderReceivedVendorNotification`:**
  - **Recipient:** Order me shaamil har distinct vendor ka user (`$vendorProfile->user`).
  - **FCM & Bell Payload:** `order_number`, vendor-specific items summary (`items_count`, `vendor_subtotal`, `delivery_charge`), customer name, delivery address, aur contact number (`type = vendor_new_order`).

### 7.2 Idempotency Guard
- Payment confirmation (`markOrderAsPaid`) `DB::transaction()` + `lockForUpdate()` me execute hogi.
- Notifications sirf tabhi dispatch hongi jab `$order->payment_status` pehle `'paid'` na ho, taaki Cashfree redirect callback aur webhook dono hit hone par customer ya vendor ko duplicate notification na mile.

### 7.3 In-App Notification Bell APIs (`auth:sanctum`)
Customer (`/api/customer/notifications`) aur Vendor (`/api/vendor/notifications`) dono ke liye `NotificationController`:
- `GET /api/customer/notifications` & `GET /api/vendor/notifications`: Paginated notifications list + `unread_count`.
- `POST /api/customer/notifications/{id}/read` & `POST /api/vendor/notifications/{id}/read`: Single notification ko read mark karna.
- `POST /api/customer/notifications/read-all` & `POST /api/vendor/notifications/read-all`: Sabhi unread notifications ko read mark karna.

---

## 8. Verification & Deployment Steps

1. **Automated Tests:**
   - `tests/Feature/CheckoutRuleAndCartCheckoutTest.php`: Admin checkout rule, cart/checkout `payment_details`, and delivery validation.
   - `tests/Feature/CashfreeCheckoutRedirectTest.php` *(Planned)*: `Http::fake()` tests for Cashfree sandbox order creation (`redirect_url`), callback verification, cart clearing on `PAID`, webhook signature validation, idempotent `OrderPlacedCustomerNotification` / `OrderReceivedVendorNotification` dispatch (FCM + `notifications` table), aur Customer/Vendor notification bell endpoints.
2. **Frontend Build:** `npm run build`
3. **Database Migration (target environment):**
   ```bash
   php artisan migrate
   ```
