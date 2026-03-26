# Recruiter Assessment Platform

Monorepo with Laravel API backend and Vue 3 frontend.

## Apps

- `assessment-api/` — Laravel 12 API (`/api/v1`)
- `assessment-ui/` — Vue 3 + Vite SPA

## Backend Setup (`assessment-api`)

1. Configure `.env` (MySQL + Redis already prefilled).
2. Install dependencies:
   - `composer install`
3. Run migrations + seeder:
   - `php artisan migrate`
   - `php artisan db:seed`
4. Run API:
   - `php artisan serve`

## Frontend Setup (`assessment-ui`)

1. Install dependencies:
   - `npm install`
2. Start dev server:
   - `npm run dev`

## Included Scope

- Phase 0 scaffold complete (Laravel + Vue + folder structure).
- Phase 1 auth foundation complete:
  - OTP send/verify
  - magic-link create/consume
  - Sanctum auth endpoints
  - role middleware and route protection
- Phase 2–5 baseline endpoints and views scaffolded for iterative completion.

## Key API Prefix

All API endpoints are under:

- `/api/v1/*`
