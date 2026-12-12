# FoodFlow

Multi-restaurant food ordering platform built with **Laravel 12**.

Customers discover restaurants, place cash-on-delivery orders, and track status. Restaurant staff manage menus and kitchen flow. Delivery partners complete assignments. Platform admins approve restaurants.

## Requirements

- PHP 8.2+
- Composer
- MySQL 8
- Redis optional (queues/cache can use database)

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
# configure DB_* in .env
php artisan migrate --seed
php artisan serve
php artisan queue:work
```

API base URL: `http://127.0.0.1:8000/api/v1`

## Blade web UI

Session-based pages for demos and portfolio walkthroughs (same domain models/services as the API):

| Path | Role |
|---|---|
| `/` | Login / sign up (guest gate) |
| `/restaurants`, menu, `/cart`, `/checkout`, `/orders` | Customer |
| `/kitchen`, `/kitchen/menu` | Restaurant owner / staff |
| `/delivery/assignments` | Delivery partner |
| `/admin/restaurants/pending`, `/admin/orders` | Platform admin |

Open `http://127.0.0.1:8000/login` and use a demo account below.

## Demo accounts

Password for all: `password`

| Email | Role |
|---|---|
| admin@foodflow.test | Platform admin |
| customer@foodflow.test | Customer |
| owner@foodflow.test | Owner — Spice Route (3 branches) |
| coastal@foodflow.test | Owner — Coastal Bowl (2 branches) |
| green@foodflow.test | Owner — Green Fork (3 branches) |
| staff@foodflow.test | Kitchen staff (Spice Route) |
| rider@foodflow.test | Delivery partner |

## Key flows

1. Customer browses restaurants and branch menus
2. Adds items to cart and checks out with cash on delivery
3. Restaurant accepts → preparing → ready
4. Admin assigns a delivery partner
5. Rider accept → pickup → deliver (COD marked collected on delivery)

## Docs

- Non-technical workflow: `docs/FoodFlow-Workflow-NonTechnical.pdf`
- Technical workflow: `docs/FoodFlow-Workflow-Technical.pdf`
- OpenAPI outline: `openapi.yaml`
- Full product context: `project summary.md`
