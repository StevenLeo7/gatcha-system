# Gacha System

Aplikasi simulasi sistem Gacha Event — Technical Assessment FullStack Developer.

## Tech Stack
- **Backend:** Laravel 11 (PHP 8.2), Laravel Sanctum
- **Frontend:** Vue 3 + Vite, Pinia, Vue Router, Axios
- **Database:** MySQL

## Struktur Project

```
gatcha-system/
├── backend/     → Laravel REST API (lihat backend/README.md)
├── frontend/    → Vue 3 SPA (lihat frontend/README.md)
└── README.md
```

## Quick Start

1. Setup backend terlebih dahulu → [backend/README.md](./backend/README.md)
2. Setup frontend → [frontend/README.md](./frontend/README.md)
3. Jalankan keduanya bersamaan:
   - Backend: `http://localhost:8000`
   - Frontend: `http://localhost:5173`

## Akun Default (Seeder)
- Admin: `admin@gacha.com` / `password123`

## Desain Database (ERD)

```
users
├── id (PK)
├── name
├── email
├── password
├── coins (default: 500)
├── role (enum: user, admin)
└── timestamps

gacha_events
├── id (PK)
├── name
├── is_active
├── start_date
├── end_date
└── timestamps

gacha_items
├── id (PK)
├── gacha_event_id (FK → gacha_events.id)
├── name
├── rarity (enum: legendary, rare, common)
├── drop_rate (decimal)
└── timestamps

gacha_logs
├── id (PK)
├── user_id (FK → users.id)
├── gacha_event_id (FK → gacha_events.id)
├── gacha_item_id (FK → gacha_items.id)
└── timestamps
```

**Relasi:**
- `users` 1—N `gacha_logs`
- `gacha_events` 1—N `gacha_items`
- `gacha_events` 1—N `gacha_logs`
- `gacha_items` 1—N `gacha_logs`

## Keamanan & Konsistensi Data

- **Weighted random sampling:** Algoritma cumulative drop rate — random number 0-100 dibandingkan dengan akumulasi drop rate tiap item secara berurutan.
- **Atomic transaction:** Pengurangan koin dan pencatatan log dibungkus `DB::transaction()` dengan `lockForUpdate()` pada row user, mencegah race condition saat user melakukan klik gacha secara cepat/beruntun.
- **Validasi backend:** Semua input (drop rate total = 100%, kecukupan koin, event aktif) divalidasi di server, tidak mengandalkan validasi frontend.

Detail teknis lebih lanjut ada di README masing-masing folder.