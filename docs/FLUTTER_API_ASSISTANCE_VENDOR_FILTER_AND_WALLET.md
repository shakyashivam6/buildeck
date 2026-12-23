# Flutter API Assistance — Vendor Inventory Floating Filter & Customer Wallet

This guide covers two new additions for the Flutter apps:
1. **Vendor App:** Floating Filter Button in **Inventory & Stock** (`category_id` & `sub_category_id` filtering).
2. **Customer App:** **Wallet Option** in Profile / Drawer (foundation API ready; top-up & checkout deduction will be enabled in a future phase).

---

## Part 1: Vendor App — Inventory & Stock Floating Filter Button

### 1.1 Fetch Category & Sub-Category Filter Options
**Endpoint:** `GET /api/vendor/products/filter-options?scope=inventory`  
*(Use `scope=catalog` when filtering Master Catalog, or `scope=inventory` when filtering My Inventory & Stock.)*

**Headers:** `Authorization: Bearer <vendor_token>`

#### Response
```json
{
  "auth_status": true,
  "res": "success",
  "msg": "Filter options fetched successfully.",
  "data": {
    "scope": "inventory",
    "categories": [
      {
        "id": 2,
        "name": "Electricals",
        "inventory_count": 2,
        "sub_categories": [
          {
            "id": 4,
            "name": "Electrical Wires",
            "inventory_count": 2
          }
        ]
      }
    ]
  }
}
```

### 1.2 Filter Vendor Inventory & Stock
**Endpoint:** `GET /api/vendor/products/my-inventory`

#### Supported Query Parameters
| Parameter | Type | Description |
|---|---|---|
| `category_id` | `int` | Filter inventory items by Category ID |
| `sub_category_id` | `int` | Filter inventory items by Sub-Category ID |
| `stock_status` | `string` | `in_stock` or `out_of_stock` |
| `is_available` | `bool` | `1` or `0` |
| `search` | `string` | Search by Product Name or SKU |
| `per_page` | `int` | Default `15` (max `100`) |

Each item in `data.data[]` now also returns `category_id`, `category`, `sub_category_id`, and `sub_category`.

#### Flutter UI Recommendation
- Add a **`FloatingActionButton.extended`** (icon: `Icons.filter_list`, label: `"Filter"` + active count badge if a filter is applied) on the **Inventory & Stock** screen.
- On tap, open a `showModalBottomSheet` displaying:
  1. **Category** chips/list (with `inventory_count` badge).
  2. **Sub-Category** chips/list (filtered by the selected Category).
  3. **Apply** & **Clear All** buttons → re-fetch `GET /api/vendor/products/my-inventory?category_id=...&sub_category_id=...`.

### 1.3 Remove Product from Vendor Inventory
**Endpoint:** `POST /api/vendor/products/{vendorProductId}/remove` *(or `DELETE /api/vendor/products/{vendorProductId}`)*  
**Headers:** `Authorization: Bearer <vendor_token>`

#### Response
```json
{
  "auth_status": true,
  "res": "success",
  "msg": "Product removed from your inventory successfully.",
  "data": {
    "vendor_product_id": 12,
    "product_id": 11
  }
}
```

---

## Part 2: Customer App — Wallet Option (Placeholder-Ready)

### 2.1 Wallet Details & Transaction History
**Endpoint:** `GET /api/customer/wallet`  
**Headers:** `Authorization: Bearer <customer_token>`

#### Response
```json
{
  "auth_status": true,
  "res": "success",
  "msg": "Wallet details fetched successfully.",
  "data": {
    "wallet_balance": 0,
    "currency": "INR",
    "is_wallet_enabled": false,
    "status_message": "Wallet feature coming soon. Your balance will appear here once enabled.",
    "transactions": {
      "current_page": 1,
      "data": [],
      "total": 0
    }
  }
}
```

### 2.2 Wallet Status in Profile & Config
- **`GET /api/customer/profile`:** `data.user.wallet` returns:
  ```json
  {
    "balance": 0,
    "currency": "INR",
    "is_enabled": false
  }
  ```
- **`GET /api/customer/config`:** `data.wallet` returns:
  ```json
  {
    "is_enabled": false,
    "currency": "INR"
  }
  ```

#### Flutter UI Recommendation
- Add a **"My Wallet"** menu tile in the Customer Profile / Drawer showing `₹0.00` (from `user.wallet.balance`).
- On the Wallet screen:
  - Display the balance card (`₹${wallet_balance}`) and `transactions` list.
  - When `is_wallet_enabled == false`, show a clean banner/badge with `status_message` (`"Wallet feature coming soon..."`) and keep the "Add Money / Pay via Wallet" action disabled until backend activation.
