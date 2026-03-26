# Recruiter Assessment Platform — Copilot Instructions

## Project Overview
Full-stack recruiter/assessment platform with:
- **Backend**: Laravel 11 (`assessment-api/`) — REST API under `/api/v1/`
- **Frontend**: Vue 3 + Vite (`assessment-ui/`) — SPA

## Backend Stack
- Laravel 11 + Sanctum (auth tokens)
- Spatie/laravel-permission (roles: Admin, Recruiter, Author)
- Maatwebsite/Excel (CSV import/export)
- barryvdh/laravel-dompdf (PDF export)
- MySQL (primary DB) + Redis (OTP cache, queues)

## Frontend Stack
- Vue 3 (Composition API) + Vite
- Vue Router (role-based guards)
- Pinia (state: authStore, questionStore, testStore, assessmentStore)
- Axios (API client with interceptors)
- Tailwind CSS

## Folder Layout
```
recuriter/
├── assessment-api/          # Laravel 11 API
│   ├── app/Http/Controllers/Api/
│   ├── app/Models/
│   ├── app/Policies/
│   ├── app/Jobs/
│   ├── app/Services/
│   ├── database/migrations/
│   └── routes/api.php
└── assessment-ui/           # Vue 3 SPA
    └── src/
        ├── views/auth/
        ├── views/questions/
        ├── views/tests/
        ├── views/assessment/
        ├── views/reports/
        ├── views/admin/
        ├── stores/
        ├── composables/
        └── router/
```

## Coding Conventions
- All API routes prefixed `/api/v1/`
- Controllers named `*Controller`, one per resource
- Vue components use `<script setup>` syntax
- Pinia stores in `src/stores/*.js`
- Composables prefixed `use*` in `src/composables/`
