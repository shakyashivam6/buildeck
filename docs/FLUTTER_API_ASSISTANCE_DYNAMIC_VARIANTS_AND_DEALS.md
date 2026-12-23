# Flutter API Assistance — Dynamic Multi-Attribute Variants & Deals Of The Week

This guide covers all backend API updates for:
1. **Customer App:** `Deals Of The Week` homescreen section, rich product card badges/chips, and the **Dynamic Multi-Attribute Variant Selector** (`0, 1, 2, 3+` levels).
2. **Vendor App:** Master catalog browsing, adding/updating inventory with structured variant attributes and per-variant `stock` / `bulk_discount_price`.

---

## Part 1: Customer App Integration

### 1.1 Homescreen — `Deals Of The Week` & Rich Product Cards
**Endpoint:** `GET /api/customer/home?lat={lat}&long={long}`  
**Catalog Filter:** `GET /api/customer/catalog?lat={lat}&long={long}&deals_of_week=1`

#### Response Structure (`data.deals_of_the_week`)
```json
{
  "title": "Deals Of The Week",
  "subtitle": "5 products at our lowest ever price",
  "items": [
    {
      "id": 10,
      "name": "Ultratech PPC Cement, 50 Kg Bag",
      "brand_name": "UltraTech",
      "cover_image_url": "https://.../cover.jpg",
      "gallery_image_urls": ["https://.../1.jpg", "https://.../2.jpg"],
      "base_uom": "",
      "base_uom_symbol": "",
      "available_vendors_count": 1,
      "starting_price": 410.0,
      "mrp": 450.0,
      "discount_percent": 9,
      "bulk_discount_price": 380.0,
      "bulk_min_qty": 20.0,
      "tax_label": "Incl GST",
      "highlight_tags": [
        { "label": "Fresh Stock", "type": "neutral" },
        { "label": "No Lumps", "type": "neutral" },
        { "label": "IS: 1489", "type": "neutral" },
        { "label": "3.6 Lakh+ sold", "type": "social_proof" }
      ],
      "delivery_eta_text": "60 Mins",
      "has_variants": false,
      "options_count": 1,
      "is_featured": true,
      "is_deal_of_week": true,
      "deal_sort_order": 1,
      "badge_text": null
    }
  ]
}
```

#### Product Card UI Mapping Rules
| UI Element | Condition / Source |
|---|---|
| **Top-left Discount Badge** (`Save 9%`) | Show only when `discount_percent > 0` (`"Save ${item.discountPercent}%"`) |
| **Image Carousel Dots** | Show dots if `gallery_image_urls.length > 1` |
| **Price & MRP** (`₹410 ₹450 (Incl GST)`) | Show `starting_price`, strikethrough `mrp` if `mrp != null && mrp > starting_price`, and `tax_label` |
| **Yellow Best Price Pill** (`₹380 Best price >>`) | Show when `bulk_discount_price != null && bulk_discount_price > 0` |
| **Highlight / Trust / Offer Chips** | Loop `highlight_tags`: `verified` → green check style, `promo` → green/bolt offer style, `neutral` / `social_proof` → grey pill |
| **Delivery ETA** (`60 Mins`) | `delivery_eta_text` |
| **CTA Button** | If `has_variants == false` → direct **`Add`** button; if `has_variants == true` → **`${options_count} Options`** (opens Variant Selector Bottom Sheet) |

---

### 1.2 Dynamic Multi-Attribute Variant Selector Modal
**Endpoint:** `GET /api/customer/products/{productId}/pricing-modal?vendor_id={vendorId}`

#### Response Structure (`data.variant_selector`)
```json
{
  "product_id": 11,
  "product_name": "Polycab Green Wire HR FR-LSH LF",
  "brand": "Polycab",
  "cover_image_url": "https://.../cover.jpg",
  "tax_label": "Incl GST",
  "vendor": {
    "id": 1,
    "vendor_name": "Sharma Building Materials",
    "delivery_eta_text": "60 Mins",
    "is_available": true
  },
  "variant_selector": {
    "has_variants": true,
    "filter_attributes": [
      { "name": "Coil Size", "values": ["90 Meters", "180 Meters"] },
      { "name": "Wire Thickness", "values": ["1 Sqmm", "1.5 Sqmm", "2.5 Sqmm", "4 Sqmm"] }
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
        "variant_image_url": "https://.../red.jpg",
        "uom_id": 19,
        "uom_name": "Coil (90m)",
        "unit_symbol": "coil",
        "selling_price": 2104.0,
        "mrp": 3723.0,
        "discount_percent": 43,
        "bulk_discount_price": null,
        "bulk_min_qty": null,
        "min_qty": 1.0,
        "step_qty": 1.0,
        "stock": 25.0,
        "is_default": true,
        "is_available": true
      }
    ]
  },
  "options": [ ... ]
}
```
> **Note:** Legacy `options[]` is still returned for backward compatibility.

#### Universal Flutter Rendering Logic (Handles 0, 1, 2, 3+ Attributes Dynamically)
1. **Top Filter Pills (`variant_selector.filter_attributes`):**
   - Render each entry in `filter_attributes` as a horizontal pill group (`ChoiceChip` / pill).
   - Default-select the first value of each filter attribute on modal open (or from the variant where `is_default == true`).
   - **Paint (`1` attribute):** `filter_attributes` is `[]`, so **0 pill groups** are shown.
   - **Tile Grout (`2` attributes):** `filter_attributes` has `["Size"]` (`1` pill group).
   - **Wire (`3` attributes):** `filter_attributes` has `["Coil Size", "Wire Thickness"]` (`2` pill groups).
2. **Purchasable Option Rows (`variant_selector.option_attribute`):**
   - Filter `variant_selector.variants` where every selected `(attrName -> selectedValue)` matches `variant.variant_attributes[attrName]`.
   - Render each matching variant as a row:
     - Left: `variant.variant_image_url` (48x48 thumbnail)
     - Middle: `variant.option_value` + strikethrough `variant.mrp` + `variant.selling_price`
     - Right: **`Add`** button (disabled if `variant.is_available == false`).
3. **Add To Cart (`POST /api/customer/cart/add`):**
   - Send:
     ```json
     {
       "vendor_id": 1,
       "product_id": 11,
       "vendor_product_uom_id": 101,
       "product_uom_price_id": 45,
       "uom_id": 19,
       "purchase_type": "package",
       "quantity": 1
     }
     ```
   - Backend validates per-variant `stock` (returns `422` if requested `quantity > variant.stock`).

---

### 1.3 Product Details & Mobile Accordions
**Endpoint:** `GET /api/customer/products/{productId}?lat={lat}&long={long}`

#### Response Structure (`data.product`)
```json
{
  "id": 11,
  "name": "Finolex Silver FR Wire",
  "slug": "finolex-silver-fr-wire",
  "sku": "FIN-FR-WIRE",
  "description": "Finolex Silver FR Wire is a premier flame-retardant electrical wire...",
  "specifications": {
    "Brand": "Finolex",
    "Voltage Grade": "Up to 1100 V"
  },
  "faqs": [
    {
      "question": "What does FR stand for?",
      "answer": "FR stands for Flame Retardant..."
    }
  ],
  "returns_policy": "100% genuine ISI-certified stock...",
  "highlight_tags": [
    { "label": "100% Genuine", "type": "verified" },
    { "label": "FLAT 2% OFF on 50K+", "type": "promo" }
  ],
  "tax_label": "Incl GST",
  "variant_attributes_schema": ["Coil Size", "Wire Thickness", "Colour"],
  "accordions": [
    {
      "key": "product_highlights",
      "title": "Product Highlights",
      "type": "key_value",
      "content": {
        "Brand": "Finolex",
        "Voltage Grade": "Up to 1100 V"
      }
    },
    {
      "key": "product_description",
      "title": "Product Description",
      "type": "text",
      "content": "Finolex Silver FR Wire is a premier..."
    },
    {
      "key": "faqs",
      "title": "FAQs",
      "type": "faq_list",
      "content": [
        {
          "question": "What does FR stand for?",
          "answer": "FR stands for Flame Retardant..."
        }
      ]
    },
    {
      "key": "returns_exchange_policy",
      "title": "Returns & Exchange Policy",
      "type": "text",
      "content": "100% genuine ISI-certified stock..."
    }
  ]
}
```

#### Flutter Accordion Rendering Guide (`ExpansionTile`)
Loop over `data.product.accordions` and render based on `type`:
- **`type == "key_value"` (`Product Highlights`):** Skip if `content` map is empty; otherwise render a 2-column key-value table (`content.entries`).
- **`type == "text"` (`Product Description`, `Returns & Exchange Policy`):** Skip if `content` string is empty; otherwise render `Text(content)` with padding.
- **`type == "faq_list"` (`FAQs`):** Skip if `content` list is empty; otherwise render each `{question, answer}` pair inside the accordion.

---

## Part 2: Vendor App Integration

### 2.1 Browse Master Catalog
**Endpoint:** `GET /api/vendor/products/catalog`

Each product now includes:
- `variant_attributes_schema`: `["Coil Size", "Wire Thickness", "Colour"]` (or `[]`)
- Each item inside `variants[]` includes:
  - `variant_attributes`: `{"Coil Size": "90 Meters", "Wire Thickness": "1 Sqmm", "Colour": "Red"}`
  - `variant_image_url`: `string|null`
  - `variant_sku`: `string|null`
  - `bulk_discount_price`: `number|null`
  - `bulk_min_qty`: `number|null`

### 2.2 View Vendor Inventory
**Endpoint:** `GET /api/vendor/products/my-inventory`

Each product includes `variant_attributes_schema`, and each `uom_prices[]` item includes:
- `variant_attributes`
- `variant_image_url`
- `stock` (`number|null`)
- `bulk_discount_price` (`number|null`)
- `bulk_min_qty` (`number|null`)

### 2.3 Add / Update Inventory & Per-Variant Stock/Price
**Add Endpoint:** `POST /api/vendor/products/add-to-inventory`  
**Update Endpoint:** `POST /api/vendor/products/{vendorProductId}/update`

Vendor can pass `pricing_matrix[]` with only the variants they stock (`is_active: true`) along with per-variant `selling_price`, `mrp`, `stock`, `bulk_discount_price`, and `bulk_min_qty`:
```json
{
  "product_id": 11,
  "is_available": true,
  "pricing_matrix": [
    {
      "product_uom_price_id": 45,
      "uom_id": 19,
      "variant_label": "90 Meters • 1 Sqmm • Red",
      "conversion_factor": 1,
      "selling_price": 2104,
      "mrp": 3723,
      "stock": 25,
      "bulk_discount_price": null,
      "bulk_min_qty": null,
      "is_default_selling_unit": true,
      "is_active": true
    }
  ]
}
```
