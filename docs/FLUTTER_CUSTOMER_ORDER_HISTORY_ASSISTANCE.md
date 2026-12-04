# Flutter Developer Assistance Guide: Customer Order History & Details APIs

Both endpoints use **`GET`** only and require `Authorization: Bearer <sanctum_token>` (`auth:sanctum`).

---

## 1. Customer Order History (With Filters & Pagination)

`GET /api/customer/orders`

### Supported Query Parameters (All Optional)
| Parameter | Type | Example / Values | Description |
| :--- | :--- | :--- | :--- |
| `search` | `string` | `ORD-`, `Cement`, `Gupta`, `Gomti` | Searches `order_number`, `delivery_address`, `delivery_mobile`, product `name`/`sku`, or `vendor_name`. |
| `order_status` | `string` | `pending_payment`, `confirmed`, `cancelled` | Filter by order status. |
| `payment_status` | `string` | `pending`, `paid`, `failed`, `cancelled` | Filter by payment status. |
| `vendor_status` | `string` | `pending_review`, `accepted`, `rejected` | Filter orders containing items with this vendor review status. |
| `from_date` | `YYYY-MM-DD` | `2026-12-01` | Orders created on or after this date. |
| `to_date` | `YYYY-MM-DD` | `2026-12-04` | Orders created on or before this date. |
| `per_page` | `int` | `15` (1–100) | Page size for pagination. |
| `page` | `int` | `1` | Page number. |

### Sample Response (`200 OK`)
```json
{
  "auth_status": true,
  "res": "success",
  "msg": "Customer orders fetched successfully.",
  "token_type": "Bearer",
  "data": {
    "summary": {
      "total_orders": 2,
      "paid_orders": 1,
      "pending_payment": 1,
      "confirmed": 1,
      "cancelled": 0
    },
    "orders": [
      {
        "id": 10,
        "order_number": "ORD-9C3VSF0NAV",
        "payment_status": "paid",
        "order_status": "confirmed",
        "items_count": 1,
        "payment_details": {
          "items_subtotal": 800,
          "delivery_charge_total": 100,
          "platform_fee": 25,
          "is_platform_fee_waived": true,
          "payable_platform_fee": 0,
          "grand_total": 900
        },
        "delivery_details": {
          "address": "Gomti Nagar, Lucknow",
          "lat": 26.8467,
          "long": 80.9462,
          "mobile": "9777777777",
          "alternate_mobile": null
        },
        "latest_payment": {
          "gateway": "cashfree",
          "cf_order_id": "99887766",
          "status": "success",
          "redirect_url": "https://sandbox.cashfree.com/pg/view/sessions/checkout/...",
          "paid_at": "2026-12-03T06:23:38+00:00"
        },
        "items": [
          {
            "id": 12,
            "vendor_id": 1,
            "vendor_name": "Gupta Traders",
            "product_id": 1,
            "product_name": "UltraTech OPC 53",
            "product_sku": "UT-53",
            "cover_image_url": null,
            "uom_id": 1,
            "uom_name": "Bag",
            "uom_symbol": "bag",
            "variant_label": null,
            "purchase_type": "package",
            "quantity": 2,
            "unit_price": 400,
            "total_price": 800,
            "vendor_delivery_charge": 100,
            "vendor_status": "accepted",
            "vendor_reviewed_at": "2026-12-03T06:30:00+00:00",
            "vendor_rejection_reason": null
          }
        ],
        "paid_at": "2026-12-03T06:23:38+00:00",
        "created_at": "2026-12-03T06:20:00+00:00"
      }
    ],
    "pagination": {
      "current_page": 1,
      "last_page": 1,
      "per_page": 15,
      "total": 2
    }
  }
}
```

---

## 2. Single Order Details

`GET /api/customer/orders/{orderNumber}`

*(Accepts either `order_number` like `ORD-9C3VSF0NAV` or numeric `id`.)*

Returns the same order object as above, **plus** a `vendors` array grouping items by vendor:

```json
"vendors": [
  {
    "vendor_id": 1,
    "vendor_name": "Gupta Traders",
    "vendor_mobile": "9888888888",
    "vendor_status": "accepted",
    "vendor_rejection_reason": null,
    "vendor_subtotal": 800,
    "vendor_delivery_charge": 100,
    "vendor_total": 900,
    "items_count": 1
  }
]
```
