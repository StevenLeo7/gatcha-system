# Gacha System — Backend

REST API menggunakan Laravel 11 + Laravel Sanctum.

## Prasyarat
- PHP >= 8.1
- Composer
- MySQL

## Instalasi

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Edit `.env`:
```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=gacha_system
DB_USERNAME=root
DB_PASSWORD=
```

Buat database, migrate, dan seed data awal (admin user + sample event):
```bash
mysql -u root -p -e "CREATE DATABASE gacha_system;"
php artisan migrate
php artisan db:seed
```

Jalankan server:
```bash
php artisan serve
```
Berjalan di `http://localhost:8000`

**Akun default hasil seeder:**
- Admin: `admin@gacha.com` / `password123`

## CORS

Pastikan `config/cors.php` mengizinkan origin frontend:
```php
'allowed_origins' => ['http://localhost:5173'],
```

## Dokumentasi API

Base URL: `http://localhost:8000/api`

Semua endpoint (kecuali register/login) wajib header:
```
Authorization: Bearer {token}
```

### Auth

| Method | Endpoint | Deskripsi | Auth |
|---|---|---|---|
| POST | `/register` | Registrasi user baru (dapat 500 koin otomatis) | - |
| POST | `/login` | Login, dapat token | - |
| POST | `/logout` | Logout, hapus token aktif | ✅ |
| GET | `/user/profile` | Data profil + riwayat gacha | ✅ |

**POST /register**
```json
// Request
{ "name": "John Doe", "email": "john@mail.com", "password": "password123" }

// Response 201
{ "user": { "id": 1, "name": "John Doe", "coins": 500, "role": "user" }, "token": "..." }
```

**POST /login**
```json
// Request
{ "email": "john@mail.com", "password": "password123" }

// Response 200
{ "user": {...}, "token": "..." }
```

### Gacha

| Method | Endpoint | Deskripsi | Auth |
|---|---|---|---|
| GET | `/events` | List event aktif beserta item & drop rate | ✅ |
| POST | `/gacha/{eventId}` | Tarik gacha (biaya 10 koin) | ✅ |
| GET | `/user/history` | Riwayat gacha user (paginated) | ✅ |

**POST /gacha/{eventId}**
```json
// Response 200
{
  "message": "Gacha pull success",
  "data": {
    "item": { "id": 3, "name": "Common Potion", "rarity": "common" },
    "remaining_coins": 490,
    "log_id": 12
  }
}

// Response 422 (koin tidak cukup)
{ "message": "Koin tidak cukup untuk melakukan gacha." }
```

### Admin (role: admin)

| Method | Endpoint | Deskripsi |
|---|---|---|
| GET | `/admin/events` | List semua event + item |
| POST | `/admin/events` | Buat event baru + item (total drop rate wajib 100%) |
| PUT | `/admin/events/{id}` | Update event |
| DELETE | `/admin/events/{id}` | Hapus event |
| POST | `/admin/events/{id}/items` | Tambah item ke event |
| GET | `/admin/logs` | Riwayat gacha semua user (paginated) |

**POST /admin/events**
```json
// Request
{
  "name": "Summer Event",
  "is_active": true,
  "items": [
    { "name": "Legendary Sword", "rarity": "legendary", "drop_rate": 1 },
    { "name": "Rare Shield", "rarity": "rare", "drop_rate": 19 },
    { "name": "Common Potion", "rarity": "common", "drop_rate": 80 }
  ]
}
```

## Struktur Kode Penting

```
app/
├── Http/Controllers/
│   ├── AuthController.php      → register, login, logout, profile
│   ├── GachaController.php     → weighted random pull, history
│   └── AdminController.php     → CRUD event/item, semua log
├── Http/Middleware/
│   └── AdminMiddleware.php     → proteksi role admin
└── Models/
    ├── User.php
    ├── GachaEvent.php
    ├── GachaItem.php
    └── GachaLog.php
```

## Logic Utama

- **Weighted random:** lihat `GachaController::weightedRandomPick()` — cumulative drop rate dibandingkan dengan angka random 0-100.
- **Atomic & race-condition safe:** lihat `GachaController::pull()` — menggunakan `DB::transaction()` + `lockForUpdate()` pada row user dan event.