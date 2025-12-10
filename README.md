# Populytics E-Commerce Platform

Version that support both Laravel and Nuxt api endpoints

A full-stack e-commerce application built with Laravel (backend) and Nuxt.js (frontend).

## Tech Stack

### Backend

- Laravel 11
- SQLite Database
- Sanctum Authentication
- RESTful API

### Frontend

- Nuxt 3 (SPA mode)
- Vue 3 Composition API
- Tailwind CSS
- Token-based authentication

## Project Structure

```
.
├── backend/          # Laravel API backend
└── frontend/         # Nuxt.js SPA frontend
```

## Setup Instructions

### Backend (Laravel)

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan serve
```

### Reset database and seed (beta version)

If you need to reset the database (drops all tables) and re-run seeders, follow these steps. This is destructive — back up your SQLite file first if you need to keep current data.

1. Reset the database and run the default seeders (calls `DatabaseSeeder`)

```bash
cd backend
php artisan migrate:fresh

# run all seeders registered in DatabaseSeeder
php artisan db:seed
```

Notes:

- If you expect to re-run seeders multiple times, make them idempotent (use `updateOrCreate` or `firstOrCreate`) to avoid unique constraint errors.

### Frontend (Nuxt)

```bash
cd frontend
npm install
npm run dev
```

## Admin Access

- Email: marco@tech-paw.com
- Password: 18081980marcomaffei
- Admin panel: http://localhost:3000/admin

## API Endpoints

Below are the main API endpoints using the new plural/singular routing convention: collections use plural routes and individual resources use singular routes.

Public product routes:

- `GET /api/products` — List products (page 1)
- `GET /api/products/{page}` — Paginated products (page number)
- `GET /api/product/{id}` — Get a single product by numeric id

Authentication / user:

- `POST /api/auth/register` — User registration
- `POST /api/auth/login` — User login
- `POST /api/auth/logout` — User logout (protected)
- `GET /api/user/{id}` — Get user details (protected)

Orders:

- `POST /api/orders` — Create order
- `GET /api/orders` — List authenticated user's orders (protected)
- `GET /api/orders/{id}` — Get a single order by numeric id (protected)

Admin (protected — require admin privileges):

- `GET /api/admin/users` — List users (page 1)
- `GET /api/admin/users/{page}` — Paginated users
- `GET /api/admin/user/{id}` — View a single user

- `GET /api/admin/products` — List products (admin view)
- `GET /api/admin/products/{page}` — Paginated admin product list
- `GET /api/admin/product/{id}` — View a single product (admin)
- `POST /api/admin/product` — Create a product (admin)
- `PUT /api/admin/product/{id}` — Update a product (admin)
- `DELETE /api/admin/product/{id}` — Delete a product (admin)

- `GET /api/admin/orders` — List orders (page 1)
- `GET /api/admin/orders/{page}` — Paginated admin orders
- `GET /api/admin/order/{orderId}` — View an order by `order_id` (supports string IDs like `ORD-...`)
- `PUT /api/admin/order/{orderId}` — Update an order (admin)
- `DELETE /api/admin/order/{orderId}` — Delete an order (admin)

Notes:

- Use plural routes for collections (e.g. `/api/products`, `/api/admin/users/{page}`) and singular routes for individual resources (e.g. `/api/product/{id}`, `/api/admin/user/{id}`).
- Admin routes are protected and require authentication + admin role (Sanctum + isAdmin).
- If a seeder or endpoint expects a string `order_id` (e.g. `ORD-...`), the admin order endpoints accept that identifier instead of numeric DB id.
- Endpoints listed above reflect the current routing convention used by the app; some write/update/delete admin endpoints may require CSRF/Sanctum token or API guards depending on your environment.

## License

MIT License
