# Laravel Products & Categories REST API

A production-ready, SQLite-backed Laravel REST API for managing products and categories with versioned caching, custom exception handling, audit logging, `X-APP-KEY` authentication middleware, asynchronous creation notifications, and a lightweight Tailwind CSS + Blade dashboard.

---

## Architecture & Key Features

- **Database & SQLite Portability**: Configured for `sqlite` (`database/database.sqlite`) with foreign-key constraints enabled, composite indexes, and `SoftDeletes` on `products`.
- **Clean Layered Architecture**:
  - **Controllers**: Thin HTTP coordinators ([`ProductController`](app/Http/Controllers/Api/ProductController.php), [`CategoryController`](app/Http/Controllers/Api/CategoryController.php))
  - **Service Layer**: Business logic, transactions, and queries ([`ProductService`](app/Services/ProductService.php), [`ProductCacheService`](app/Services/ProductCacheService.php))
  - **Form Requests**: Dedicated validation rules and custom error messages (`StoreProductRequest`, `UpdateProductRequest`, `ListProductsRequest`, `AssignProductCategoriesRequest`, `StoreCategoryRequest`)
  - **API Resources & Wrapper**: Consistent JSON envelope (`success`, `message`, `data`, `meta`, `errors`) via [`ApiResponse`](app/Support/ApiResponse.php), [`ProductResource`](app/Http/Resources/ProductResource.php), and [`CategoryResource`](app/Http/Resources/CategoryResource.php)
  - **Eloquent Scopes & Enums**: [`ProductStatus`](app/Enums/ProductStatus.php) backed enum (`0 = Inactive`, `1 = Active`) and reusable scopes (`scopeActive`, `scopeInactive`, `scopeWithStatus`, `scopeSearch`, `scopeNewest`)
- **Versioned 5-Minute Caching**: Caches paginated product list responses for 300 seconds using versioned keys (`products:list:v{version}:{hash}`), compatible with both `database` and `file` cache drivers. Automatically invalidated via [`ProductObserver`](app/Observers/ProductObserver.php) on create, update, soft delete, restore, and force delete, as well as on category sync/deletion.
- **Custom 404 Exception Handling & Audit Logging**:
  - Throws [`ProductNotFoundException`](app/Exceptions/ProductNotFoundException.php) for missing or invalid product IDs, rendering a standardized JSON 404 response.
  - Logs soft deletions via `Log::info` with `product_id` and `deleted_at`.
- **Security Middleware**: Protects all `/api/*` routes with [`EnsureValidAppKey`](app/Http/Middleware/EnsureValidAppKey.php) using constant-time `hash_equals` comparison against `X-APP-KEY`.
- **Asynchronous Event & Queued Mail Notification**: Dispatches [`ProductCreated`](app/Events/ProductCreated.php) (`ShouldDispatchAfterCommit`) upon creation; [`SendProductCreatedNotification`](app/Listeners/SendProductCreatedNotification.php) sends a queued [`ProductCreatedNotification`](app/Notifications/ProductCreatedNotification.php) email.
- **Visual Tailwind + Blade Dashboard**: Lightweight management UI at `/products-dashboard` consuming the REST API endpoints directly.

---

## Local Setup Instructions

### 1. Install Dependencies
```bash
composer install
npm install
```

### 2. Environment & SQLite Database Setup
```bash
cp .env.example .env
touch database/database.sqlite
php artisan key:generate
```

Verify `.env` contains:
```env
DB_CONNECTION=sqlite
CACHE_STORE=database
QUEUE_CONNECTION=database
MAIL_MAILER=log
API_APP_KEY=123456
PRODUCT_NOTIFICATION_EMAIL=admin@example.com
```

### 3. Run Migrations & Seeders
```bash
php artisan migrate --seed
```
This creates `products`, `categories`, `product_categories`, and Laravel's system tables, then seeds 6 default categories and sample products.

### 4. Build Frontend Assets & Start Servers
```bash
npm run build
php artisan serve
```

In a separate terminal, run the queue worker to process queued `ProductCreatedNotification` jobs:
```bash
php artisan queue:work
```

Open the visual Blade + Tailwind dashboard in your browser:
- `http://127.0.0.1:8000/` (or `http://127.0.0.1:8000/products-dashboard`)

---

## Authentication

All `/api/*` endpoints require the `X-APP-KEY` header:
```http
Accept: application/json
Content-Type: application/json
X-APP-KEY: 123456
```

Requests without a valid `X-APP-KEY` receive HTTP `401`:
```json
{
  "success": false,
  "message": "Unauthorized. Invalid or missing X-APP-KEY header.",
  "data": null,
  "errors": {
    "x_app_key": [
      "A valid X-APP-KEY header is required."
    ]
  }
}
```

---

## API Endpoints Reference

| Method | Endpoint | Description |
| --- | --- | --- |
| `GET` | `/api/products` | List paginated products (newest first, eager-loaded categories, cached 5 mins). Supports `search`, `status` (`0`/`1`/`active`/`inactive`), `category_id`, `per_page`, `page`. |
| `POST` | `/api/products` | Create a new product (optional `category_ids`), invalidate cache, dispatch `ProductCreated` notification. |
| `GET` | `/api/products/{id}` | Retrieve a single product with its categories (returns custom 404 JSON if missing). |
| `PUT` / `PATCH` | `/api/products/{id}` | Update product details (and optional `category_ids`) and invalidate cache. |
| `DELETE` | `/api/products/{id}` | Soft delete a product, invalidate cache, and log deletion (`product_id`, `deleted_at`). |
| `POST` | `/api/products/{id}/categories` | Sync categories (`category_ids` array) assigned to a product and invalidate cache. |
| `GET` | `/api/categories` | List all categories alphabetically. |
| `POST` | `/api/categories` | Create a new category. |
| `DELETE` | `/api/categories/{category}` | Delete a category and invalidate cached product lists. |

### Example cURL Commands

```bash
# List active products matching "Headphones"
curl -X GET "http://127.0.0.1:8000/api/products?search=Headphones&status=1" \
  -H "Accept: application/json" \
  -H "X-APP-KEY: 123456"

# Create a product
curl -X POST "http://127.0.0.1:8000/api/products" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "X-APP-KEY: 123456" \
  -d '{
    "name": "USB-C Condenser Mic",
    "price": 129.99,
    "description": "Studio cardioid microphone.",
    "status": 1,
    "category_ids": [1, 2]
  }'

# Assign categories to product #1
curl -X POST "http://127.0.0.1:8000/api/products/1/categories" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "X-APP-KEY: 123456" \
  -d '{"category_ids": [1, 3]}'

# Soft delete product #1
curl -X DELETE "http://127.0.0.1:8000/api/products/1" \
  -H "Accept: application/json" \
  -H "X-APP-KEY: 123456"
```

---

## Postman Collection

Import [`docs/postman_collection.json`](docs/postman_collection.json) directly into Postman. Configure the collection variables if needed:
- `base_url`: `http://127.0.0.1:8000`
- `app_key`: `123456`
- `product_id`: `1`
- `category_id`: `1`

---

## Testing & Code Quality

Run the automated Pest test suite, Pint code style check, and PHPStan Level 7 static analysis:

```bash
# Run all Pest tests
php artisan test --compact

# Run API tests only
php artisan test tests/Feature/Api

# Check PSR-12 / Laravel Pint formatting
php vendor/bin/pint --test

# Run PHPStan static analysis (Level 7)
php -d memory_limit=512M vendor/bin/phpstan analyse --memory-limit=512M
```
