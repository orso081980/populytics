# Populytics E-Commerce Platform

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

## Features

- User registration and authentication
- Product catalog with stock management
- Shopping cart and order processing
- Admin dashboard with CRUD operations
- Stock management (auto-decrement on orders, restore on cancellation)
- Responsive design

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

- `GET /api/products` - List all products
- `POST /api/auth/register` - User registration
- `POST /api/auth/login` - User login
- `POST /api/orders` - Create order
- Admin routes under `/api/admin/*` (protected)

## Seed Sample Products

- **Note**: Added later just to feed the db.
- **Seed command**:

```bash
cd backend
php artisan db:seed --class=ProductSeeder
```

## License

MIT License
