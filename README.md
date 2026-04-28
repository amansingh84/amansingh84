# Multi-Outlet Clothing Management - Phase 1 MVP Demo

This is a **client-demo-ready Phase 1 internal management system** for a single clothing business with one owner and multiple outlets.

## What is included (Phase 1)
- Login/logout authentication with inactive-user blocking.
- Role-based access (`super_admin`, `outlet_manager`, `staff`).
- User management (super admin only): create users, assign role/outlet, activate/deactivate.
- Outlet-scoped inventory views.
- Sales entry with outlet scoping + stock locking behavior.
- Printable invoice page.
- Stock transfer workflow with items: `requested -> approved -> received/cancelled`.
- Basic reports with date filters and outlet filtering (for super admin):
  - Daily sales
  - Monthly sales
  - Outlet stock
  - Low stock
  - Product-wise sales
- Dashboard KPIs for super admin and outlet users.

## Excluded in Phase 1
- Public e-commerce storefront
- Payment gateway integrations
- Delivery tracking
- WhatsApp/SMS integration
- Advanced GST/accounting ERP features
- Mobile app

## Setup
```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Open: `http://127.0.0.1:8000`

## Demo credentials (all password: `password`)
- Super Admin: `owner@example.com`
- Outlet Managers: `manager2@example.com` ... `manager9@example.com`
- Staff: `staffA2@example.com` ... `staffB9@example.com`

## Notes
- Seeder creates 9 outlets (Jabalpur main + 8 MP outlets), 20 products, 100 variants, outlet inventory, low-stock rows, and sample sales.
- Designed intentionally simple and stable for MVP demos.
