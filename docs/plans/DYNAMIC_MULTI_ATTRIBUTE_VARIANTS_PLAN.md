# Dynamic Multi-Attribute Product Variants & Onboarding Plan

## 1. Objective
Enable Buildeck to dynamically support **0, 1, 2, 3, or more variant attributes** per product (inspired by HomeRun's variant selector UX), without hardcoding category-specific logic:
- **0 Attributes (Simple Product — e.g., Cement 50kg):** Direct `Add` button on product card (no variant modal needed).
- **1 Attribute (e.g., Asian Paints — `Pack Size`: `1L`, `4L`, `10L`, `20L`):** No top pills; directly renders each option as a purchasable row with image, price, and `Add` button.
- **2 Attributes (e.g., Roff Tile Grout — `Size` → `Color`):** First attribute (`Size`) renders as top filter pills; last attribute (`Color`) renders as purchasable `Add` rows.
- **3+ Attributes (e.g., Polycab Wire — `Coil Size` → `Wire Thickness` → `Colour`):** First `N - 1` attributes render as cascading filter pills; last attribute (`N`-th) renders as purchasable `Add` rows.

---

## 2. Core Universal Rule
For any product with `N` ordered attributes defined in `products.variant_attributes_schema`:
1. **`N == 0` (Empty / `null`):** Product has a single default SKU. Customer UI shows direct `Add`.
2. **`N >= 1`:**
   - **Attributes `0` to `N - 2` (`filter_attributes`):** Rendered as cascading **Filter Pills**. Selecting a pill filters the available values of subsequent attributes.
   - **Attribute `N - 1` (`option_attribute`):** Always rendered as **Purchasable Option Rows** (`[Variant Image] + [Value Label] + [MRP / Selling Price] + [Add]`).

---

## 3. Current State vs. Target Gap
| Layer | Current Implementation | Required Enhancement |
|---|---|---|
| `products` | Stores `base_uom_id`, `specifications`, `cover_image` | Add `variant_attributes_schema` (`json`, nullable) to define ordered attribute names |
| `product_uom_prices` | Supports multiple rows via flat `variant_label` (`string`) | Add `variant_attributes` (`json`), `variant_image` (`string`), `variant_sku` (`string`), `sort_order` (`int`) |
| `vendor_product_uoms` | Links `product_uom_price_id`, `selling_price`, `mrp`, `is_active` | Add optional `stock` (`decimal(12,2)`, nullable) for per-variant stock tracking; expose structured attributes |
| Admin Onboarding | Manual UOM rows in `Admin\Catalog\ProductController` | Add Attribute Matrix Generator in UI + store structured attributes & per-variant images |
| Vendor APIs | `catalog()`, `myInventory()`, `addToInventory()` return flat `variant_label` | Return `variant_attributes_schema`, `variant_attributes`, `variant_image_url`; support per-variant stock/price |
| Customer APIs | `CustomerCartController::pricingModal()` returns flat `options[]` | Return structured `has_variants`, `filter_attributes`, `option_attribute`, `variants[]` (keep `options[]` for backward compatibility) |

---

## 4. Phase-by-Phase Implementation Plan

### Phase 1: Database Migrations & Models

#### 1.1 New Migration: `add_dynamic_variant_attributes_to_products_and_uoms`
- **`products` table:**
  - `variant_attributes_schema` (`json`, nullable, after `specifications`)
    - Example: `["Coil Size", "Wire Thickness", "Colour"]` or `["Size", "Color"]` or `["Pack Size"]` or `null`
- **`product_uom_prices` table:**
  - `variant_attributes` (`json`, nullable, after `variant_label`)
    - Example: `{"Coil Size": "90 Meters", "Wire Thickness": "1 Sqmm", "Colour": "Red"}`
  - `variant_image` (`string`, nullable, after `variant_attributes`)
  - `variant_sku` (`string`, nullable, after `variant_image`)
  - `sort_order` (`unsignedInteger`, default `0`, after `variant_sku`)
- **`vendor_product_uoms` table:**
  - `stock` (`decimal(12, 2)`, nullable, after `mrp`) — optional per-variant stock; `null` falls back to product-level availability (`is_active` + `vendor_products.is_available`).

#### 1.2 Model Updates
- **`app/Models/Product.php`:**
  - Add `'variant_attributes_schema'` to `$fillable` and `casts()` (`'variant_attributes_schema' => 'array'`).
- **`app/Models/ProductUomPrice.php`:**
  - Add `'variant_attributes'`, `'variant_image'`, `'variant_sku'`, `'sort_order'` to `$fillable`.
  - Cast `'variant_attributes' => 'array'`, `'sort_order' => 'integer'`.
  - Add `variant_image_url` accessor (falls back to `$this->product?->cover_image_url` if `variant_image` is null).
- **`app/Models/VendorProductUom.php`:**
  - Add `'stock'` to `$fillable` and `casts()` (`'stock' => 'decimal:2'`).
  - Add `productUomPrice(): BelongsTo` relation (`ProductUomPrice::class`).

---

### Phase 2: Admin Master Catalog Onboarding

#### 2.1 Backend (`app/Http/Controllers/Admin/Catalog/ProductController.php`)
- Update `store()` and `update()` validation:
  - `'variant_attributes_schema' => ['nullable', 'array']`
  - `'variant_attributes_schema.*' => ['required', 'string', 'max:80']`
  - `'pricing_matrix.*.variant_attributes' => ['nullable', 'array']`
  - `'pricing_matrix.*.variant_image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']` (also support reusing an already-uploaded path/shared color image)
  - `'pricing_matrix.*.variant_sku' => ['nullable', 'string', 'max:100']`
  - `'pricing_matrix.*.sort_order' => ['nullable', 'integer', 'min:0']`
- Auto-generate `variant_label` if omitted when `variant_attributes` is present:
  - Example: `implode(' • ', array_values($variantAttributes))` → `"90 Meters • 1 Sqmm • Red"` (preserves backward compatibility across Cart, Orders, and Admin tables).

#### 2.2 Admin UI (Inertia — `Admin/Catalog/Products`)
- Add a toggle/mode in Product Create/Edit: **Simple Product** vs **Variant Product**.
- **Variant Matrix Generator:**
  1. Admin adds attribute names & comma-separated values (e.g., `Coil Size`: `90 Meters, 180 Meters`; `Wire Thickness`: `1 Sqmm, 1.5 Sqmm`; `Colour`: `Red, Black, Blue`).
  2. Click **"Generate Combinations"** → Cartesian product generates rows in the pricing matrix.
  3. Provide **Bulk Actions**:
     - Bulk assign UOM, MOQ, Step Qty, MRP, Selling Price by attribute filter (e.g., set price for all `90 Meters + 1 Sqmm`).
     - Shared image upload per last-attribute value (e.g., upload `Red` image once and apply to all `Red` combinations).

---

### Phase 3: Vendor Inventory & Pricing (Admin Panel + Mobile App APIs)

#### 3.1 Admin Panel — Vendor Stock Assignment (`app/Http/Controllers/Admin/Catalog/VendorStockController.php` + `Admin/Catalog/VendorStocks/index`)
- **`index()`:** Include `'variant_attributes_schema'` on `masterProducts` and `'variant_attributes'`, `'variant_image_url'` on `uomPrices`.
- **`store()` & `update()`:** Accept `pricing_matrix.*.stock` (`nullable|numeric|min:0`) and persist it on `VendorProductUom`.
- **Admin Vendor Stock UI (`Admin/Catalog/VendorStocks/index`):**
  - When Admin selects a vendor + master product to assign stock:
    - If `variant_attributes_schema` is empty (`N = 0`): show simple `selling_price`, `mrp`, `stock` fields.
    - If `N >= 1`: render all master combinations in a **grouped/filterable matrix table** (e.g., filter by `Coil Size` / `Wire Thickness`) where Admin can toggle `is_active`, set vendor-specific `selling_price`, `mrp`, `stock`, or apply bulk pricing for a vendor in one click.

#### 3.2 Mobile App — Vendor APIs (`app/Http/Controllers/Api/Vendor/VendorProductManagementController.php`)
- **Requests (`AddToInventoryRequest.php`, `UpdateVendorProductRequest.php`):**
  - Allow `pricing_matrix.*.stock` (`nullable|numeric|min:0`).
- **`catalog()`:**
  - Include `'variant_attributes_schema' => $product->variant_attributes_schema ?? []` at product level.
  - Include `'variant_attributes'`, `'variant_image_url'`, `'variant_sku'` in each item of `variants[]`.
- **`myInventory()`:**
  - Include `'variant_attributes_schema'` on product and `'variant_attributes'`, `'variant_image_url'`, `'stock'` on each `uom_prices[]` item.
- **`addToInventory()` & `updateStockAndAmount()`:**
  - Persist `stock` on `VendorProductUom` if provided.
  - Allow vendor to toggle `is_active` per variant from the mobile app so they only sell combinations they actually stock (e.g., vendor stocks `Red` & `Black`, disables `Blue`).

---

### Phase 4: Customer Catalog & Dynamic Pricing Modal APIs

#### 4.1 Catalog Listing (`app/Http/Controllers/Api/CustomerProductCatalogController.php`)
- For each product card, compute from active vendor variants (or master variants):
  - `has_variants`: `bool` (`count($schema) > 0 || $activeVariantsCount > 1`)
  - `options_count`: `int` (e.g., `50` → UI displays `"50 Options"`)
  - `display_price`: lowest active `selling_price` (e.g., `2104`)
  - `display_mrp`: corresponding `mrp` (e.g., `3723`)
  - `discount_percent`: calculated integer % (e.g., `43` → UI displays `"Save 43%"`)

#### 4.2 Pricing Modal (`app/Http/Controllers/Api/CustomerCartController.php::pricingModal`)
- Keep `options[]` intact for backward compatibility.
- Add structured `variant_selector` object in response:

```json
{
  "has_variants": true,
  "filter_attributes": [
    {
      "name": "Coil Size",
      "values": ["90 Meters", "180 Meters"]
    },
    {
      "name": "Wire Thickness",
      "values": ["1 Sqmm", "1.5 Sqmm", "2.5 Sqmm", "4 Sqmm"]
    }
  ],
  "option_attribute": "Colour",
  "variants": [
    {
      "vendor_product_uom_id": 101,
      "product_uom_price_id": 45,
      "variant_label": "90 Meters • 1 Sqmm • Red",
      "variant_attributes": {
        "Coil Size": "90 Meters",
        "Wire Thickness": "1 Sqmm",
        "Colour": "Red"
      },
      "option_value": "Red",
      "variant_image_url": "https://.../red-wire.jpg",
      "uom_id": 3,
      "uom_name": "Coil",
      "selling_price": 2104.00,
      "mrp": 3723.00,
      "discount_percent": 43,
      "min_qty": 1,
      "step_qty": 1,
      "stock": 25,
      "is_available": true
    }
  ]
}
```

#### 4.3 Cart & Order Consistency (`addToCart` & `checkout`)
- `cart_items` already stores `product_uom_price_id`, `vendor_product_uom_id`, and `variant_label`.
- When adding a variant to cart, validate against `vendor_product_uoms.is_active` (and `vendor_product_uoms.stock` if non-null).
- On checkout, decrement `vendor_product_uoms.stock` (if tracked) alongside `vendor_products.stock` / ledger entry.

---

## 5. Phase 5: Database Seeder (`database/seeders/DynamicVariantProductsSeeder.php`)
Create a dedicated idempotent seeder (and register/call it from `DatabaseSeeder` or run directly via `php artisan db:seed --class=DynamicVariantProductsSeeder`) that seeds:
1. **3-Attribute Product:** `Polycab Green Wire HR FR-LSH LF`
   - `variant_attributes_schema`: `["Coil Size", "Wire Thickness", "Colour"]`
   - Combinations: `90 Meters, 180 Meters` × `1 Sqmm, 1.5 Sqmm, 2.5 Sqmm, 4 Sqmm` × `Red, Black, Blue` with realistic MRP, selling prices, and colour-wise variant images.
2. **2-Attribute Product:** `Roff T34 Starlike Epoxy Tile Grout`
   - `variant_attributes_schema`: `["Size", "Color"]`
   - Combinations: `1 Kg, 5 kg` × `Snow white, Ivory, Coffee Brown, Steel Grey`.
3. **1-Attribute Product:** `Asian Paints Apex Ultima Protek`
   - `variant_attributes_schema`: `["Pack Size"]`
   - Options: `1L`, `4L`, `10L`, `20L`.
4. **0-Attribute Product (Simple):** `UltraTech Cement 50Kg`
   - `variant_attributes_schema`: `null` (1 default UOM row).
5. **Sample Vendor Stock Assignment:**
   - Assigns these products to an existing approved vendor in `vendor_products` & `vendor_product_uoms` (with vendor-specific prices and partial availability/stock) so Admin Panel, Vendor Mobile App APIs, and Customer `pricing-modal` API can be tested immediately.

---

## 6. Edge Cases & Safeguards
1. **Partial Vendor Availability:** If a vendor disables all `Blue` variants or disables `180 Meters`, `filter_attributes` should only include values that have at least one active variant from that vendor (prevents empty dead-end selections).
2. **Image Fallback:** If `product_uom_prices.variant_image` is `null`, always fall back to `products.cover_image_url`.
3. **Legacy Products:** Existing products with `variant_attributes_schema = null` and flat `variant_label` continue working seamlessly via the existing `options[]` fallback.

---

## 7. Deals Of The Week & Rich Product Card Metadata (HomeRun Reference)

Examining HomeRun's **Deals Of The Week** section (`5 products at our lowest ever price`), each product card displays the following data points that need backend support:

| UI Element | Examples from Screenshot | Backend Field / Source |
|---|---|---|
| Section Membership | `Deals Of The Week` (`5` items) | `products.is_deal_of_week` (`boolean`) + `products.deal_sort_order` (`int`) — or reuse/extend `is_featured` |
| Discount Badge | `Save 9%`, `Save 37%`, `Save 15%`, `Save 20%` (hidden if no MRP) | Auto-computed: `round((mrp - selling_price) / mrp * 100)` when `mrp > selling_price` |
| Image Carousel Dots | Multiple product photos | Existing `products.cover_image_url` + `products.gallery_image_urls` |
| Price & Tax Label | `₹410` `₹450` `(Incl GST)` | `selling_price`, `mrp`, `products.tax_label` (`string`, default `'Incl GST'`) |
| Yellow "Best price" Pill | `₹380 Best price >>`, `₹235 Best price >>` | `bulk_discount_price` & `bulk_min_qty` on `product_uom_prices` & `vendor_product_uoms` |
| Highlight / Trust / Promo Chips | `Fresh Stock`, `No Lumps`, `IS: 1489`, `3.6 Lakh+ sold`, `100% Genuine`, `FLAT 2% OFF on 50K+`, `12 yr warranty`, `Extra 2% off on ₹10K+ cart`, `UV protection`, `Table Mount • Swivel`, `Interior dry` | `products.highlight_tags` (`json`, nullable): array of `{ "label": "...", "type": "neutral \| verified \| promo \| social_proof" }` |
| Delivery ETA | `60 Mins` | `vendor_profiles.delivery_eta_text` (`string`, default `'60 Mins'`) |

### Backend Changes for Deals Of The Week
1. **Migration Additions:**
   - `products`: add `is_deal_of_week` (`boolean`, default `false`), `deal_sort_order` (`unsignedInteger`, default `0`), `tax_label` (`string(40)`, default `'Incl GST'`), `highlight_tags` (`json`, nullable).
   - `product_uom_prices`: add `bulk_min_qty` (`decimal(10,2)`, nullable) alongside existing `bulk_discount_price`.
   - `vendor_product_uoms`: add `bulk_discount_price` (`decimal(12,2)`, nullable) and `bulk_min_qty` (`decimal(10,2)`, nullable).
   - `vendor_profiles`: add `delivery_eta_text` (`string(40)`, nullable, default `'60 Mins'`).
2. **Customer `home` API (`GET /api/customer/home`):**
   - Return `deals_of_the_week` block alongside `featured_products`:
     ```json
     "deals_of_the_week": {
       "title": "Deals Of The Week",
       "subtitle": "5 products at our lowest ever price",
       "items": [ ... ]
     }
     ```
   - Also support `?deals_of_week=1` filter on `GET /api/customer/catalog`.
3. **Seeder Additions (`DynamicVariantProductsSeeder`):**
   - Seed all 5 Deals Of The Week items (`Ultratech PPC Cement 50 Kg Bag`, `Finolex Silver FR Wire`, `MYK Laticrete 303 Grey Tile Adhesive 20Kg Bag`, `Asian Paints Apex Ultima Protek Base White`, `Jaquar Florentine Prime Kitchen Sink Cock Chrome`) with `is_deal_of_week = true`, `highlight_tags`, `bulk_discount_price`, and vendor stock/pricing.

