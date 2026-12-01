# Flutter Developer Assistance Guide: Simplified Inventory & Multi-Variant Pricing Update

This document summarizes the backend API and business-logic changes for **Buildeck** (Vendor App & Customer App) following the removal of quantity-based stock management and `Base UOM`, and the introduction of **Multi-Variant Pack Selection**.

---

## 1. High-Level Summary of Changes

1. **No Quantity-Based Stock Management:**
   - Vendors **no longer enter or track stock quantities** (no opening stock, no stock inward, no stock ledger, no `"Insufficient stock!"` error in cart).
   - Product availability is now controlled strictly by a simple boolean toggle: **`is_available`** (`true` = Available / In Stock, `false` = Out of Stock / Hidden).
2. **No `Base UOM` Dependency:**
   - `base_uom` on master products is now **nullable** (`null`). Do **not** assume `base_uom` is non-null in Dart models.
3. **Multi-Variant Support (Same UOM, Different Packs / Units):**
   - Admin defines multiple selling variants per product using `variant_label` (e.g., Sugar: `"1 Kg Pack"`, `"2 Kg Pack"`, `"5 Kg Pack"`, `"Loose"`; TMT Sariya: `"Per Kg"`, `"12m Length"`).
   - Vendors pick **which variants they sell** and set their own **`selling_price`**, **`mrp`**, and **`is_active`** per variant.
   - Customers see only the vendor's active variants and can add multiple variants of the same product (e.g., `1 Kg Pack` and `5 Kg Pack`) as separate items in their cart.

---

## 2. Vendor App API Changes (`/api/vendor/...`)

### A. Browse Master Catalog
`GET /api/vendor/products/catalog`

**What changed:**
- `base_uom` fields inside each product may be `null`.
- Each product now includes a **`variants`** array listing all Admin-configured pack/unit options so the Vendor UI can show checkboxes/toggles for selecting variants.

**Sample Product Item in Response:**
```json
{
  "id": 12,
  "name": "Refined Sugar",
  "sku": "SUG-001",
  "category": "Groceries",
  "sub_category": "Sugar",
  "brand": "Madhur",
  "base_uom": {
    "id": null,
    "name": null,
    "code": null,
    "symbol": null
  },
  "admin_default_price": {
    "selling_price": 45.0,
    "mrp": 50.0,
    "uom": "Kilogram",
    "variant_label": "1 Kg Pack"
  },
  "variants": [
    {
      "product_uom_price_id": 101,
      "uom_id": 2,
      "uom_name": "Kilogram",
      "uom_symbol": "Kg",
      "variant_label": "1 Kg Pack",
      "conversion_factor": 1.0,
      "selling_price": 45.0,
      "mrp": 50.0,
      "allow_loose_sale": false,
      "min_order_qty": 1.0,
      "step_qty": 1.0,
      "pack_contain_qty": 1.0,
      "is_default_selling_unit": true
    },
    {
      "product_uom_price_id": 102,
      "uom_id": 2,
      "uom_name": "Kilogram",
      "uom_symbol": "Kg",
      "variant_label": "5 Kg Pack",
      "conversion_factor": 5.0,
      "selling_price": 215.0,
      "mrp": 245.0,
      "allow_loose_sale": false,
      "min_order_qty": 1.0,
      "step_qty": 1.0,
      "pack_contain_qty": 5.0,
      "is_default_selling_unit": false
    }
  ],
  "is_already_added": false
}
```

---

### B. Add Product to Vendor Catalog
`POST /api/vendor/products/add-to-inventory`

**What changed:**
- **`stock` is NO LONGER REQUIRED** (omit it or leave it out of the form).
- **`is_available`** (boolean, optional, defaults to `true`).
- Send **`pricing_matrix`** (array of selected variants) with `product_uom_price_id`, `uom_id`, `variant_label`, `selling_price`, `mrp`, and `is_active`.
- `amount` is only required if `pricing_matrix` is not sent.

**Request Payload Example (Selected Variants):**
```json
{
  "product_id": 12,
  "is_available": true,
  "pricing_matrix": [
    {
      "product_uom_price_id": 101,
      "uom_id": 2,
      "variant_label": "1 Kg Pack",
      "conversion_factor": 1,
      "selling_price": 44.00,
      "mrp": 50.00,
      "allow_loose_sale": false,
      "min_order_qty": 1,
      "step_qty": 1,
      "is_default_selling_unit": true,
      "is_active": true
    },
    {
      "product_uom_price_id": 102,
      "uom_id": 2,
      "variant_label": "5 Kg Pack",
      "conversion_factor": 5,
      "selling_price": 210.00,
      "mrp": 245.00,
      "allow_loose_sale": false,
      "min_order_qty": 1,
      "step_qty": 1,
      "is_default_selling_unit": false,
      "is_active": true
    }
  ]
}
```

**Response (`201 Created`):**
```json
{
  "auth_status": true,
  "res": "success",
  "msg": "Product successfully added to your catalog.",
  "token_type": "Bearer",
  "data": {
    "vendor_product_id": 55,
    "product_id": 12,
    "product_name": "Refined Sugar",
    "amount": 44.0,
    "mrp": 50.0,
    "is_available": true,
    "variants_count": 2
  }
}
```
> **Note:** `data.stock` and `data.base_uom` are no longer returned in this response.

---

### C. View Vendor's Added Products
`GET /api/vendor/products/my-inventory`

**What changed:**
- `stock_status` query filter (`in_stock` / `out_of_stock`) now filters by `is_available` (`true` / `false`).
- Each item in `uom_prices` now includes:
  - `product_uom_price_id` (`int?`)
  - `variant_label` (`String?`)
  - `is_active` (`bool`)
- **UI Note:** Do not display numeric `stock` in the vendor inventory list; show **Available / Out of Stock** badge (`is_available`) and the variant prices (`selling_price` & `mrp`).

---

### D. Update Vendor Product Variants, Prices & Availability
`PUT /api/vendor/products/{id}/update`

**What changed:**
- **`stock` is no longer used.**
- Accepts `is_available` (`bool`), `amount` (required only if `pricing_matrix` is omitted), `mrp`, and `pricing_matrix` (same structure as `add-to-inventory`).

**Response (`200 OK`):**
```json
{
  "auth_status": true,
  "res": "success",
  "msg": "Product variants and prices updated successfully.",
  "token_type": "Bearer",
  "data": {
    "vendor_product_id": 55,
    "product_id": 12,
    "amount": 44.0,
    "mrp": 50.0,
    "is_available": true
  }
}
```

---

### E. Availability Toggle & Deprecated Endpoints
- **Keep using:** `PATCH /api/vendor/products/{id}/toggle-status` to quickly switch `is_available` between `true` and `false`.
- **Deprecated (Remove from Flutter Vendor UI):**
  - `POST /api/vendor/products/{id}/add-stock` (Quick stock inward)
  - `GET /api/vendor/products/{id}/stock-ledger` (Stock passbook/ledger)

### F. Update Vendor Profile & Shop Banner
`POST /api/vendor/profile` (`multipart/form-data`, Auth: Vendor Bearer Token)

Vendors can upload or update their **Shop Banner** from their Profile Settings:
- `shop_banner` (file: `jpg, jpeg, png, webp`, max 5MB)
- `remove_banner` (boolean `1` / `0`, optional — set `1` to remove existing banner)
- Optional profile fields: `vendor_name`, `owner_name`, `address`, `pincode`, `supply_radius`

**Response (`200 OK`):**
Returns `data.vendor_profile` including `shop_banner_url` (`String?`). Also returned on `GET /api/vendor/profile` and `POST /api/vendor/login`.

---

## 3. Customer App API Changes (`/api/customer/...`)

### A. Product Details & Nearby Vendors
`GET /api/customer/products/{productId}?lat=...&long=...`

**What changed in `data.nearby_vendors[]`:**
- **`available_stock` has been removed.**
- `is_in_stock` (`bool`) now reflects `vendor_product.is_available`.
- Each vendor object now includes **`mrp`** and a **`variants`** array of active variants offered by that vendor:
```json
{
  "vendor_id": 5,
  "vendor_name": "Gupta Building Materials",
  "owner_name": "Ramesh Gupta",
  "address": "Gomti Nagar, Lucknow",
  "distance_km": 2.4,
  "is_in_stock": true,
  "starting_price": 44.0,
  "mrp": 50.0,
  "allows_loose_sale": false,
  "variants": [
    {
      "vendor_product_uom_id": 201,
      "product_uom_price_id": 101,
      "uom_id": 2,
      "uom_name": "Kilogram",
      "uom_symbol": "Kg",
      "variant_label": "1 Kg Pack",
      "selling_price": 44.0,
      "mrp": 50.0,
      "allow_loose_sale": false,
      "min_order_qty": 1.0,
      "step_qty": 1.0,
      "pack_contain_qty": 1.0,
      "is_default": true
    }
  ],
  "rating": 4.5
}
```

---

### B. Product Pricing / Variant Selection Modal
`GET /api/customer/products/{productId}/pricing-modal?vendor_id={vendorId}`

**What changed:**
- `data.base_uom` and `data.vendor.available_stock` have been **removed**; `data.vendor.is_available` (`bool`) is returned instead.
- Each item in `data.options[]` now includes:
  - `vendor_product_uom_id` (`int?`) — **Pass this when adding to cart!**
  - `product_uom_price_id` (`int?`)
  - `variant_label` (`String?`) — Display this as the primary variant title if non-null, falling back to `label`.
  - `max_available_qty` is now **`null`** (meaning no quantity cap while `is_available == true`). Make sure your Flutter model parses `max_available_qty` as `double?` (nullable) and does **not** treat `null` as `0`.

**Sample Option:**
```json
{
  "type": "package",
  "vendor_product_uom_id": 201,
  "product_uom_price_id": 101,
  "variant_label": "1 Kg Pack",
  "label": "1 Kg Pack",
  "uom_id": 2,
  "uom_name": "Kilogram",
  "unit_symbol": "Kg",
  "conversion_factor": 1.0,
  "selling_price": 44.0,
  "mrp": 50.0,
  "min_qty": 1.0,
  "step_qty": 1.0,
  "is_default": true,
  "max_available_qty": null
}
```

---

### C. Add to Cart
`POST /api/customer/cart/add`

**What changed:**
- **No stock quantity validation** (never returns `"Insufficient stock!"`; only checks `is_available == true`).
- Pass **`vendor_product_uom_id`** (and optionally `product_uom_price_id`) along with `uom_id` so the backend distinguishes between variants sharing the same `uom_id` (e.g., `1 Kg Pack` vs `5 Kg Pack`).

**Request Payload:**
```json
{
  "vendor_id": 5,
  "product_id": 12,
  "vendor_product_uom_id": 201,
  "product_uom_price_id": 101,
  "uom_id": 2,
  "purchase_type": "package",
  "quantity": 2
}
```

**Response (`201 Created`):**
Includes `vendor_product_uom_id`, `variant_label`, and `multi_vendor_warning` (`null` if all cart items are from 1 vendor, or a warning object if multiple vendors exist in the cart):

```json
"multi_vendor_warning": {
  "has_multiple_vendors": true,
  "vendor_count": 2,
  "message": "Your cart has products from 2 different vendors, which will cost 2 separate delivery charges. You can order from Gupta Building Materials's shop to save on extra delivery charges.",
  "previous_vendor": {
    "vendor_id": 5,
    "vendor_name": "Gupta Building Materials",
    "shop_api_url": "/api/customer/vendors/5/shop",
    "app_route": "/vendor-shop/5"
  }
}
```
> **Flutter Tip:** If `data['multi_vendor_warning'] != null`, show a warning dialog/snackbar/banner with `message` and an action button **"Visit {previous_vendor.vendor_name} Shop"** that navigates to the **Vendor Shop** screen for `previous_vendor.vendor_id` (fetching `previous_vendor.shop_api_url`).

---

### D. Get Cart
`GET /api/customer/cart`

**What changed:**
- Each cart item in `data.items[]` now includes:
  - `vendor_product_uom_id` (`int?`)
  - `product_uom_price_id` (`int?`)
  - `variant_label` (`String?`)
- `data.multi_vendor_warning` is also returned here if the cart has products from 2 or more vendors, so you can show a persistent warning banner on the Cart screen with a direct link to `previous_vendor.vendor_id`.
- Use `variant_label ?? uom_name` when displaying the selected pack/unit in the cart UI.

---

### E. Vendor Shop (Bottom Navigation Tab)
Add a **"Vendor Shop"** tab in the Customer App's bottom navigation bar:
1. **Step 1 — Select Vendor (`GET /api/customer/vendors?lat=...&long=...&search=...`):**
   Lists nearby approved vendors with `id`, `vendor_name`, `owner_name`, `address`, `distance_km`, `available_products_count`, and `rating`.

**Sample Response:**
```json
{
  "auth_status": true,
  "res": "success",
  "msg": "Vendor shops fetched successfully.",
  "data": {
    "total_vendors": 1,
    "vendors": [
      {
        "id": 5,
        "vendor_name": "Gupta Building Materials",
        "owner_name": "Ramesh Gupta",
        "address": "Gomti Nagar, Lucknow",
        "shop_banner_url": "https://.../storage/vendors/banners/banner.jpg",
        "distance_km": 2.4,
        "available_products_count": 14,
        "rating": 4.5
      }
    ]
  }
}
```

2. **Step 2 — Vendor Shop Page (`GET /api/customer/vendors/{vendorId}/shop?lat=...&long=...&search=...&category_id=...`):**
   Once the customer selects a vendor, open the **Vendor Shop** page showing the vendor's header info and all their available products (`is_available = true`) with active `variants`, `selling_price`, and `mrp`.

**Sample Response:**
```json
{
  "auth_status": true,
  "res": "success",
  "msg": "Vendor shop products loaded successfully.",
  "data": {
    "vendor": {
      "id": 5,
      "vendor_name": "Gupta Building Materials",
      "owner_name": "Ramesh Gupta",
      "address": "Gomti Nagar, Lucknow",
      "mobile": "9876543210",
      "shop_banner_url": "https://.../storage/vendors/banners/banner.jpg",
      "distance_km": 2.4,
      "rating": 4.5
    },
    "total_products": 1,
    "products": [
      {
        "vendor_product_id": 55,
        "product_id": 12,
        "name": "Refined Sugar",
        "brand_name": "Madhur",
        "category": "Groceries",
        "sub_category": "Sugar",
        "cover_image_url": "https://...",
        "starting_price": 44.0,
        "mrp": 50.0,
        "is_in_stock": true,
        "allows_loose_sale": false,
        "variants": [
          {
            "vendor_product_uom_id": 201,
            "product_uom_price_id": 101,
            "uom_id": 2,
            "uom_name": "Kilogram",
            "uom_symbol": "Kg",
            "variant_label": "1 Kg Pack",
            "selling_price": 44.0,
            "mrp": 50.0,
            "allow_loose_sale": false,
            "min_order_qty": 1.0,
            "step_qty": 1.0,
            "pack_contain_qty": 1.0,
            "is_default": true
          }
        ]
      }
    ]
  }
}
```

---

## 4. Flutter Developer Checklist

- [ ] **Vendor App:** Remove Stock Quantity input, Stock Inward screen/button, and Stock Ledger screen.
- [ ] **Vendor App:** On "Add Product to Catalog" & "Edit Product", render checkboxes for `product.variants` so the vendor can pick which variants to sell and enter `selling_price` + `mrp` for each.
- [ ] **Vendor App:** Add/keep the `is_available` switch (`PATCH /api/vendor/products/{id}/toggle-status`).
- [ ] **Customer App:** Make `base_uom`, `available_stock`, and `max_available_qty` nullable/removed in Dart models (`fromJson`).
- [ ] **Customer App:** Update `AddToCart` request to include `vendor_product_uom_id` and `product_uom_price_id`.
- [ ] **Customer App:** Display `variant_label ?? label` in variant selectors and cart line items.
