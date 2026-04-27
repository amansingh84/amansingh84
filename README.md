# Multi-Outlet Clothing Business Management (Phase 1 MVP)

Laravel-based internal management system for one business owner operating a **main outlet in Jabalpur** and **8 outlets across Madhya Pradesh**.

## Phase 1 Scope (Included)
- Authentication-ready role architecture (`super_admin`, `outlet_manager`, `staff`).
- Outlet management.
- User-role-outlet mapping foundations.
- Category, brand, product and size/color variant management.
- Outlet-wise inventory tracking.
- Basic stock transfer workflow (`requested -> approved -> received`).
- Basic sales entry with optional customer details.
- Basic reports: daily/monthly sales, outlet stock, low-stock.
- Seeded demo data for outlets, users, products and inventory.

## Explicitly Excluded (Phase 2+)
- Public e-commerce storefront.
- Payment gateway integrations.
- GST/accounting/advanced invoicing.
- Delivery tracking and courier integrations.
- Advanced procurement and supplier management.

## Tech Stack
- Laravel (PHP 8.2+)
- Blade + HTML/CSS/JS
- MySQL

## Setup
1. Install dependencies:
   ```bash
   composer install
   ```
2. Configure env:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
3. Update database credentials in `.env`.
4. Run database migrations and seeders:
   ```bash
   php artisan migrate --seed
   ```
5. Serve locally:
   ```bash
   php artisan serve
   ```

## Demo Users (password: `password`)
- Super Admin: `owner@example.com`
- Outlet Manager: `manager.indore@example.com`
- Staff/Cashier: `staff.indore@example.com`

## Notes
- This repository snapshot contains the Phase 1 MVP structure, migrations, seeders, routes, controllers, and Blade views.
- Keep workflows intentionally simple for launch safety and faster user adoption.
