# Flutter Developer Assistance Guide: Category Image API Update

This guide covers the new `image` and `image_url` fields added to Category objects in the Customer Catalog APIs.

---

## 1. What Changed in Existing Endpoints

Both category endpoints now include `image` and `image_url` on every category object:

1. `GET /api/customer/categories`
2. `GET /api/customer/categories/{categoryId}/sub-categories` (inside `data.category`)

### Field Definitions
| Field | Type | Description |
| :--- | :--- | :--- |
| `image` | `string?` | Relative storage path (e.g. `"categories/abc123.png"`), or `null` if no image is uploaded. |
| `image_url` | `string?` | Full public URL (e.g. `"https://buildeck.in/storage/categories/abc123.png"`), or `null` if no image is uploaded. **Use this field for rendering images in Flutter.** |

---

## 2. Sample API Responses (`200 OK`)

### A. `GET /api/customer/categories`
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
        "icon": null,
        "image": "categories/9xK2mP...png",
        "image_url": "https://buildeck.in/storage/categories/9xK2mP...png",
        "display_order": 1,
        "sub_categories_count": 3
      },
      {
        "id": 2,
        "name": "Steel & TMT Bars",
        "code": "STL",
        "slug": "steel-tmt-bars",
        "icon": null,
        "image": null,
        "image_url": null,
        "display_order": 2,
        "sub_categories_count": 2
      }
    ]
  }
}
```

### B. `GET /api/customer/categories/{categoryId}/sub-categories`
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
      "icon": null,
      "image": "categories/9xK2mP...png",
      "image_url": "https://buildeck.in/storage/categories/9xK2mP...png"
    },
    "total_sub_categories": 1,
    "sub_categories": []
  }
}
```

---

## 3. Flutter Model Update (`CategoryModel`)

Add `image` and `imageUrl` (nullable) to your Dart model:

```dart
class CategoryModel {
  final int id;
  final String name;
  final String code;
  final String slug;
  final String? icon;
  final String? image;
  final String? imageUrl;
  final int displayOrder;
  final int subCategoriesCount;

  CategoryModel({
    required this.id,
    required this.name,
    required this.code,
    required this.slug,
    this.icon,
    this.image,
    this.imageUrl,
    this.displayOrder = 0,
    this.subCategoriesCount = 0,
  });

  factory CategoryModel.fromJson(Map<String, dynamic> json) {
    return CategoryModel(
      id: json['id'] as int,
      name: json['name'] as String? ?? '',
      code: json['code'] as String? ?? '',
      slug: json['slug'] as String? ?? '',
      icon: json['icon'] as String?,
      image: json['image'] as String?,
      imageUrl: json['image_url'] as String?,
      displayOrder: (json['display_order'] as num?)?.toInt() ?? 0,
      subCategoriesCount: (json['sub_categories_count'] as num?)?.toInt() ?? 0,
    );
  }
}
```

---

## 4. Flutter UI Rendering Notes

- Always check `category.imageUrl != null && category.imageUrl!.isNotEmpty` before loading the network image.
- Provide an `errorBuilder` fallback icon so the UI remains clean if a file is unreachable or not yet uploaded.

```dart
Widget buildCategoryAvatar(CategoryModel category) {
  final url = category.imageUrl;
  if (url == null || url.isEmpty) {
    return const Icon(Icons.category_outlined, size: 32);
  }

  return ClipRRect(
    borderRadius: BorderRadius.circular(8),
    child: Image.network(
      url,
      width: 48,
      height: 48,
      fit: BoxFit.cover,
      errorBuilder: (_, __, ___) => const Icon(Icons.category_outlined, size: 32),
    ),
  );
}
```

> **Server Note:** Ensure `php artisan storage:link` is linked on the server so `/storage/categories/...` URLs are publicly served.
