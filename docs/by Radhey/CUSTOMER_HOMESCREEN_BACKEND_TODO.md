# Customer Homescreen — Missing Backend Data & API Requirements

This document lists the backend data and API additions required to fully implement the new **Customer Homescreen** design.

---

## 1. Summary: What Already Exists vs. What Is Missing

| Homescreen Section | Current Backend Support | Missing / Needed |
| :--- | :--- | :--- |
| **Top Bar (Notifications, Cart Badge, User Initials)** | Supported (`GET /customer/notifications`, `GET /customer/cart`, `CustomerUser.name`) | None |
| **Delivery Location (`Delivering to ...`)** | Supported (`GET /customer/addresses`, `customer_location`) | None |
| **Search Bar (`Search Products...`)** | Supported (`GET /customer/catalog?search=...`) | None |
| **Hero Banner (`Build Stronger With Builddeck`)** | **Not supported** | Banners API / `banners` payload |
| **Our Categories** | Supported (`GET /customer/categories`) | None |
| **Mid-Page Promo Banner (`Quality Materials...`)** | **Not supported** | Banners API (`placement: "mid_banner"`) |
| **Featured Products** | Partially supported (`GET /customer/catalog`) | `is_featured` filter/flag, `badge_text` / `is_best_seller` |
| **Need Help? (`Contact Us ->`)** | **Not supported** | Support contact config (`phone`, `whatsapp`, `email`) |

---

## 2. Updates to Existing Endpoints

### A. `GET /customer/catalog` (and `login` `items` array)
Currently, each item in `items` returns:
- `id`, `name`, `brand_name`, `cover_image_url`, `base_uom`, `base_uom_symbol`, `available_vendors_count`, `starting_price`

**Missing fields on each product item:**
1. **`is_featured`** (`boolean`, default `false`): Marks whether the product should appear in the **Featured Products** section on the homescreen.
2. **`badge_text`** (`string | null`, e.g. `"Best Seller"`, `"Trending"`, `"New"`): Used to render the pill badge on the top-right of product cards (like `"Best Seller"` in the design).
3. **`cover_image_url`** (`string | null`): Field exists, but most products currently return `null` (causing the fallback Builddeck logo to appear). Please ensure product images are populated.

**Missing query parameter on `GET /customer/catalog`:**
- `featured=1` (or `is_featured=true`) so the homescreen can fetch only featured products, while `"View All ->"` opens the full catalog.

---

## 3. New Endpoints / Data Needed

### A. Promotional Banners (`GET /customer/banners` or included in `GET /customer/home`)
Needed for both the **Top Hero Banner** and the **Mid-Page Promotional Banner**.

**Suggested JSON Structure:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "placement": "hero",
      "title": "Build Stronger With Builddeck",
      "subtitle": "Premium Construction Materials at Best Price",
      "cta_text": "Shop Now",
      "image_url": "https://cdn.buildeck.in/banners/hero-1.png",
      "action_type": "category",
      "action_target": "1",
      "display_order": 1,
      "is_active": true
    },
    {
      "id": 2,
      "placement": "mid_banner",
      "title": "Quality Materials For a Stronger Tomorrow",
      "subtitle": null,
      "cta_text": null,
      "image_url": "https://cdn.buildeck.in/banners/mid-1.png",
      "highlights": [
        "Trusted Quality",
        "Fast Delivery",
        "Expert Support"
      ],
      "action_type": "none",
      "action_target": null,
      "display_order": 1,
      "is_active": true
    }
  ]
}
```
- `placement`: `"hero"` | `"mid_banner"`
- `action_type`: `"category"` | `"product"` | `"url"` | `"none"`
- `action_target`: Category ID, Product ID, or external URL depending on `action_type`.

---

### B. Support / Contact Configuration (`GET /customer/config` or included in `GET /customer/home`)
Needed for the **"Need Help? / Contact Us ->"** card at the bottom of the homescreen.

**Suggested JSON Structure:**
```json
{
  "success": true,
  "data": {
    "support": {
      "title": "Need Help?",
      "subtitle": "Our support team is here to help you",
      "phone": "+91XXXXXXXXXX",
      "whatsapp": "+91XXXXXXXXXX",
      "email": "support@buildeck.in"
    }
  }
}
```
