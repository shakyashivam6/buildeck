# Flutter Developer Assistance Guide: Categories & Sub-Category Items APIs

Both endpoints use **`GET`** and are publicly accessible (no auth token required). If `Authorization: Bearer <sanctum_token>` is sent and `lat`/`long` are omitted, the backend automatically falls back to the logged-in customer's saved `lat`/`long`.

---

## 1. Get All Active Categories

`GET /api/customer/categories`

Returns all active master categories ordered by `display_order` (and `id`).

### Query Parameters
None.

### Sample Response (`200 OK`)
```json
{
  "auth_status": true,
  "res": "success",
  "msg": "Categories fetched successfully.",
  "token_type": "Bearer",
  "data": {
    "total_categories": 2,
    "categories": [
      {
        "id": 1,
        "name": "Cement & Civil Works",
        "code": "CEM",
        "slug": "cement-civil-works",
        "icon": "cement.png",
        "image": "categories/example1.jpg",
        "image_url": "https://buildeck.in/storage/categories/example1.jpg",
        "display_order": 1,
        "sub_categories_count": 3
      },
      {
        "id": 2,
        "name": "Steel & TMT Bars",
        "code": "STL",
        "slug": "steel-tmt-bars",
        "icon": "steel.png",
        "image": null,
        "image_url": null,
        "display_order": 2,
        "sub_categories_count": 2
      }
    ]
  }
}
```

### Field Notes
- `icon`: Nullable string (`string|null`).
- `image`: Nullable relative storage path (`string|null`), e.g. `"categories/abc123.jpg"`.
- `image_url`: Nullable full public URL (`string|null`), e.g. `"https://buildeck.in/storage/categories/abc123.jpg"`. Use `image_url` in Flutter `Image.network` / `CachedNetworkImage`.
- `sub_categories_count`: Count of active sub-categories under this category.

---

## 2. Get Category's Sub-Categories with Items List

`GET /api/customer/categories/{categoryId}/sub-categories`

Returns an active category's details, all of its active sub-categories (ordered by `display_order`), and all active items inside each sub-category.

### Path Parameter
| Parameter | Type | Description |
| :--- | :--- | :--- |
| `categoryId` | `int` | ID of the category from `/api/customer/categories`. |

### Supported Query Parameters (All Optional)
| Parameter | Type | Example | Description |
| :--- | :--- | :--- | :--- |
| `lat` | `double` | `26.8767634` | Customer latitude for nearby vendor pricing & count. |
| `long` | `double` | `80.9943512` | Customer longitude for nearby vendor pricing & count. |
| `latlong` | `string` | `26.8767634,80.9943512` | Combined coordinates alternative to `lat` & `long`. |
| `search` | `string` | `UltraTech` | Filters items by product `name` or `brand.name`. |

### Sample Response (`200 OK`)
```json
{
  "auth_status": true,
  "res": "success",
  "msg": "Category sub-categories and items fetched successfully.",
  "token_type": "Bearer",
  "data": {
    "category": {
      "id": 1,
      "name": "Cement & Civil Works",
      "code": "CEM",
      "slug": "cement-civil-works",
      "icon": "cement.png",
      "image": "categories/example1.jpg",
      "image_url": "https://buildeck.in/storage/categories/example1.jpg"
    },
    "total_sub_categories": 1,
    "sub_categories": [
      {
        "id": 1,
        "name": "Cement",
        "code": "CEM_SUB",
        "slug": "cement",
        "display_order": 1,
        "total_items": 1,
        "items": [
          {
            "id": 1,
            "name": "UltraTech Super PPC Cement (50 Kg Bag)",
            "slug": "ultratech-super-ppc-cement-50-kg-bag",
            "sku": "ULT-PPC-50KG",
            "brand_name": "UltraTech",
            "cover_image_url": "https://buildeck.in/storage/products/covers/example.jpg",
            "base_uom": "Bag",
            "base_uom_symbol": "bag",
            "available_vendors_count": 2,
            "starting_price": 380
          }
        ]
      }
    ],
    "customer_location": {
      "lat": 26.8767634,
      "long": 80.9943512
    }
  }
}
```

### Error Response (`404 Not Found`)
Returned if `categoryId` does not exist or is inactive:
```json
{
  "auth_status": true,
  "res": "error",
  "msg": "Category not found or currently inactive.",
  "token_type": "Bearer",
  "data": []
}
```

---

## 3. Flutter Integration Notes

- **Item Tap Navigation:** Tap on any item in `sub_categories[i].items` and pass its `id` to `GET /api/customer/products/{productId}?lat=...&long=...` to load full product details and `nearby_vendors`.
- **Unstocked / Out-of-Area Items:** All active items under each active sub-category are returned. If no nearby approved vendor currently stocks an item, `available_vendors_count` will be `0` and `starting_price` will be `null` — handle `starting_price == null` in the UI (e.g., show `"Check vendors"` or `"Unavailable nearby"`).
- **Empty `customer_location`:** If neither `lat`/`long` nor `latlong` is passed (and no authenticated user has saved coordinates), `customer_location` will be `null` and vendor counts/prices are computed across all approved vendors.
- **Large Vendor Supply Radius:** Nearby vendor matching dynamically respects each approved vendor's configured `supply_radius` (including values above 100 km, e.g. `30000` km), so both `available_vendors_count` / `starting_price` and `GET /api/customer/products/{productId}` include all eligible vendors within radius.
- **Backend Relationship Loading:** `GET /api/customer/categories/{categoryId}/sub-categories` loads `Category -> subCategories -> products -> (brand, baseUom, vendorProducts)` via Eloquent `with()` eager loading.
