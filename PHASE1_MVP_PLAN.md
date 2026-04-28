# Phase 1 MVP Plan — Multi-Outlet Clothing Business Management System

## Step 1: Repository Inspection Result

This repository is currently an **empty codebase** (not a fresh Laravel app yet).
Observed state:
- `.git` metadata exists
- a single `.gitkeep` file exists
- no `composer.json`, `artisan`, `app/`, `routes/`, or `database/` directories are present

So, Phase 1 implementation should begin by creating a new Laravel application scaffold in this repository.

---

## Final Architecture (Phase 1)

### 1) Architecture style
- **Modular monolith** in Laravel (single deployable app, separated by clear domains)
- Server-rendered frontend via **Blade** (no SPA required in Phase 1)
- MySQL relational schema with strict foreign keys where practical
- Role + outlet-scoped authorization via middleware/policies

### 2) Domain modules
- Access Control (Auth, Roles, Outlet scoping)
- Master Data (Outlets, Categories, Brands, Products, Variants)
- Inventory (Stock by outlet, Adjustments, Transfers)
- Sales (Sales, Sale items, Basic customers, Payments record)
- Reporting (Outlet stock/sales, daily/monthly summaries, low stock)
- Settings (basic app settings, business profile, thresholds)

### 3) Layering conventions
- `app/Models/*` for Eloquent entities
- `app/Http/Controllers/Admin/*`, `Outlet/*` for role scope separation
- `app/Policies/*` for granular checks (view/update/delete by role and outlet)
- `app/Services/*` for business flows (transfer, sale posting, stock movement)
- `app/Http/Requests/*` for form validation
- `resources/views/*` with shared layout + reusable partial components

### 4) Extensibility for Phase 2 e-commerce
- Keep product, variant, inventory, and price data normalized and reusable
- Add optional fields in future for online visibility, SEO, catalog flags
- Avoid hard-coding outlet-only assumptions in core product models
- Maintain services around stock and sales that future web orders can reuse

---

## Database Design (Phase 1)

## Core tables

1. `roles`
- `id`, `name` (`super_admin`, `outlet_manager`, `staff`), timestamps

2. `outlets`
- `id`, `name`, `code`, `city`, `state`, `address`, `phone`, `is_active`, timestamps

3. `users`
- Laravel default auth fields +
- `role_id` (FK roles)
- `outlet_id` (nullable FK outlets; nullable for super admin)
- `is_active`, timestamps

4. `categories`
- `id`, `name`, `slug`, `description`, `is_active`, timestamps

5. `brands`
- `id`, `name`, `slug`, `description`, `is_active`, timestamps

6. `products`
- `id`, `category_id`, `brand_id`
- `name`, `sku_prefix` (for product family)
- `description`, `image_path`, `is_active`, timestamps

7. `product_variants`
- `id`, `product_id`
- `sku` (unique)
- `size`, `color`
- `purchase_price`, `selling_price`
- `barcode` (nullable), `is_active`, timestamps

8. `inventory_stocks`
- `id`, `outlet_id`, `product_variant_id`
- `quantity` (integer, default 0)
- unique composite (`outlet_id`, `product_variant_id`)
- timestamps

9. `stock_adjustments`
- `id`, `outlet_id`, `product_variant_id`
- `type` (`increase`/`decrease`)
- `quantity`, `reason`, `remarks`
- `adjusted_by` (FK users)
- timestamps

10. `stock_transfers`
- `id`
- `from_outlet_id`, `to_outlet_id`
- `status` (`requested`,`approved`,`in_transit`,`received`,`rejected`,`cancelled`)
- `requested_by`, `approved_by` (nullable), `received_by` (nullable)
- `requested_at`, `approved_at` (nullable), `received_at` (nullable)
- `notes`, timestamps

11. `stock_transfer_items`
- `id`, `stock_transfer_id`, `product_variant_id`
- `quantity_requested`, `quantity_approved`, `quantity_received`
- timestamps

12. `customers`
- `id`, `name`, `phone`, `email` (nullable), `gender` (nullable), `city` (nullable), timestamps

13. `sales`
- `id`, `invoice_no` (unique)
- `outlet_id`, `customer_id` (nullable)
- `sold_by` (FK users)
- `sale_date`
- `sub_total`, `discount_total`, `tax_total`, `grand_total`
- `payment_status` (`paid`,`partial`,`unpaid`)
- `notes`, timestamps

14. `sale_items`
- `id`, `sale_id`, `product_variant_id`
- `quantity`, `unit_price`, `line_discount`, `line_total`
- timestamps

15. `payments`
- `id`, `sale_id`
- `amount`, `method` (`cash`,`upi`,`card`,`other`)
- `reference_no` (nullable), `paid_at`, `received_by` (FK users)
- timestamps

16. `settings`
- `id`, `key` (unique), `value` (longText/json), timestamps

## Suggested supporting constraints/indexes
- index on `sales(outlet_id, sale_date)`
- index on `inventory_stocks(outlet_id, quantity)`
- index on `product_variants(product_id, size, color)`
- unique on `outlets.code`, `product_variants.sku`, `sales.invoice_no`

---

## Route List (Phase 1)

All routes under auth middleware.

### Auth
- `GET /login`, `POST /login`, `POST /logout`

### Dashboard
- `GET /dashboard` (role-aware summary)

### Super Admin routes
- `Route::resource('outlets', OutletController)`
- `Route::resource('users', UserController)`
- `Route::resource('roles', RoleController)` (optional read-only if fixed)
- `Route::resource('categories', CategoryController)`
- `Route::resource('brands', BrandController)`
- `Route::resource('products', ProductController)`
- `Route::resource('variants', ProductVariantController)`
- `GET /inventory` (all outlets filterable)
- `GET /stock-adjustments`, `POST /stock-adjustments`
- `GET /stock-transfers`, `GET /stock-transfers/create`, `POST /stock-transfers`
- `POST /stock-transfers/{transfer}/approve`
- `POST /stock-transfers/{transfer}/dispatch`
- `POST /stock-transfers/{transfer}/receive`
- `Route::resource('sales', SaleController)->except(['edit','update','destroy'])`
- reports:
  - `GET /reports/outlet-stock`
  - `GET /reports/outlet-sales`
  - `GET /reports/daily-sales`
  - `GET /reports/monthly-sales`
  - `GET /reports/low-stock`
- `GET /settings`, `PUT /settings`

### Outlet Manager routes (scoped to assigned outlet)
- `GET /my-outlet/dashboard`
- `GET /my-outlet/inventory`
- `GET /my-outlet/stock-adjustments`, `POST /my-outlet/stock-adjustments`
- `GET /my-outlet/stock-transfers`, `POST /my-outlet/stock-transfers` (request)
- `POST /my-outlet/stock-transfers/{transfer}/receive`
- `Route::resource('/my-outlet/sales', OutletSaleController)->except(['edit','update','destroy'])`
- `GET /my-outlet/reports/*` subset

### Staff routes
- `GET /staff/dashboard`
- `GET /staff/inventory`
- `GET /staff/sales/create`, `POST /staff/sales`
- read-only limited reports

---

## Development Steps (Safe Incremental)

1. Bootstrap Laravel app + env + auth scaffolding
2. Create migrations for all Phase 1 tables with FK/indexes
3. Create models, relationships, factories
4. Create seeders (Jabalpur + 8 outlets + roles + users + categories + products + variants + stock)
5. Implement role middleware + outlet scope helper + policies
6. Build shared admin layout, nav, and role-aware dashboard widgets
7. CRUD modules (outlets, users, categories, brands, products, variants)
8. Inventory listing + manual stock adjustment flow
9. Stock transfer workflow (request → approve/dispatch → receive)
10. Sales entry flow with customer + sale items + stock deduction
11. Reports pages with filters + export-ready query structure (CSV optional)
12. Permission tests and feature tests for role boundaries
13. Finalize README with setup, seed credentials, and module map

---

## Assumptions

- Single business owner across all outlets (no tenant separation in Phase 1)
- One user belongs to one primary outlet (except super admin)
- Taxes are simple/optional and can be configured later
- No GST invoicing complexity in Phase 1 (placeholder-ready structure)
- Inventory is tracked per variant, not per base product
- Offline-first not required; app runs with central internet/LAN access

---

## Included in Phase 1

- Internal admin system only
- Role-based login and authorization
- Outlet + staff + product + variant management
- Outlet-wise stock with transfers/adjustments
- Basic POS-style sales entry
- Basic customer capture during sale
- Operational reports (stock/sales/low-stock)
- Basic settings and maintainable codebase structure

## Excluded from Phase 1

- Public e-commerce storefront
- Payment gateway integrations
- Delivery/logistics tracking
- Advanced accounting/ERP modules
- Purchase order + supplier lifecycle (can be Phase 1.5/2)
- Complex promotions/coupons/loyalty engines
- Multi-tenant marketplace features

---

## Initial Seeder Targets

- Outlets:
  - Main: Jabalpur
  - 8 samples: Bhopal, Indore, Gwalior, Ujjain, Sagar, Rewa, Satna, Katni
- Roles: Super Admin, Outlet Manager, Staff
- Users:
  - 1 super admin
  - 8 outlet managers (one per sample outlet)
  - 16 staff (2 per sample outlet)
- Master data:
  - 6 categories, 10 brands, 30 products, 120 variants
  - starter inventory per outlet with low-stock cases for reporting
