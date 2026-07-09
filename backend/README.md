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

---

## Testing API dengan Postman

Collection Postman sudah disediakan di folder `postman/` — berisi seluruh endpoint (Auth, Gacha, Admin) lengkap dengan contoh request body.

**Cara import:**
1. Buka Postman → klik **Import** (kiri atas)
2. Pilih file `backend/postman/gacha-system.postman_collection.json`
3. Semua request akan otomatis tersusun dalam folder sesuai kategori (Auth, Gacha, Admin)

**Setup sebelum testing:**
1. Jalankan request **Login** atau **Register** terlebih dahulu untuk mendapatkan token.
2. Copy token dari response, lalu set di header `Authorization: Bearer {token}` pada request lain yang membutuhkan autentikasi.
3. Untuk endpoint Admin, login menggunakan akun admin (`admin@gacha.com` / `password123`).

---

## Dokumentasi API

Base URL: `http://localhost:8000/api`

Semua endpoint **kecuali** `/register` dan `/login` wajib menyertakan header:
```
Authorization: Bearer {token}
Content-Type: application/json
```

Token didapat dari response `/login` atau `/register`.

---

### 1. Auth

| Method | Endpoint | Deskripsi | Auth | Role |
|---|---|---|---|---|
| POST | `/register` | Registrasi user baru (otomatis dapat 500 koin) | - | - |
| POST | `/login` | Login, mendapatkan token | - | - |
| POST | `/logout` | Logout, menghapus token aktif | ✅ | user/admin |
| GET | `/user/profile` | Data profil user + riwayat gacha | ✅ | user/admin |

<br>

**POST `/register`**

Request:
```json
{
  "name": "John Doe",
  "email": "john@mail.com",
  "password": "password123"
}
```

Response `201 Created`:
```json
{
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "john@mail.com",
    "coins": 500,
    "role": "user"
  },
  "token": "1|abcdef123456..."
}
```

Response `422` (validasi gagal, misal email sudah terdaftar):
```json
{ "errors": { "email": ["The email has already been taken."] } }
```

<br>

**POST `/login`**

Request:
```json
{
  "email": "john@mail.com",
  "password": "password123"
}
```

Response `200 OK`:
```json
{
  "user": { "id": 1, "name": "John Doe", "coins": 500, "role": "user" },
  "token": "2|xyz789..."
}
```

Response `401` (kredensial salah):
```json
{ "message": "Invalid credentials" }
```

<br>

**POST `/logout`** — tanpa body

Response `200 OK`:
```json
{ "message": "Logged out" }
```

<br>

**GET `/user/profile`** — tanpa body

Response `200 OK`:
```json
{
  "id": 1,
  "name": "John Doe",
  "email": "john@mail.com",
  "coins": 480,
  "role": "user",
  "gacha_logs": [
    {
      "id": 12,
      "user_id": 1,
      "gacha_event_id": 1,
      "gacha_item_id": 3,
      "created_at": "2026-07-09T07:00:00.000000Z",
      "item": { "id": 3, "name": "Common Potion", "rarity": "common" },
      "event": { "id": 1, "name": "Summer Gacha Event" }
    }
  ]
}
```

---

### 2. Gacha (User)

| Method | Endpoint | Deskripsi | Auth |
|---|---|---|---|
| GET | `/events` | List event **aktif** beserta item & drop rate | ✅ |
| POST | `/gacha/{eventId}` | Tarik gacha (biaya 10 koin, hasil weighted random) | ✅ |
| GET | `/user/history` | Riwayat gacha milik user login (paginated, 10/halaman) | ✅ |

<br>

**GET `/events`** — tanpa body

Response `200 OK`:
```json
[
  {
    "id": 1,
    "name": "Summer Gacha Event",
    "is_active": true,
    "items": [
      { "id": 1, "name": "Legendary Sword", "rarity": "legendary", "drop_rate": "1.00" },
      { "id": 2, "name": "Rare Shield", "rarity": "rare", "drop_rate": "19.00" },
      { "id": 3, "name": "Common Potion", "rarity": "common", "drop_rate": "80.00" }
    ]
  }
]
```

<br>

**POST `/gacha/{eventId}`** — tanpa body, `{eventId}` diisi id event, contoh `/gacha/1`

Response `200 OK`:
```json
{
  "message": "Gacha pull success",
  "data": {
    "item": { "id": 3, "name": "Common Potion", "rarity": "common" },
    "remaining_coins": 490,
    "log_id": 12
  }
}
```

Response `422` — koin tidak cukup:
```json
{ "message": "Koin tidak cukup untuk melakukan gacha." }
```

Response `422` — event tidak ditemukan/nonaktif:
```json
{ "message": "Event tidak ditemukan atau tidak aktif." }
```

<br>

**GET `/user/history`** — tanpa body, opsional query `?page=2`

Response `200 OK`:
```json
{
  "current_page": 1,
  "data": [
    {
      "id": 12,
      "user_id": 1,
      "gacha_event_id": 1,
      "gacha_item_id": 3,
      "created_at": "2026-07-09T07:00:00.000000Z",
      "item": { "id": 3, "name": "Common Potion", "rarity": "common" },
      "event": { "id": 1, "name": "Summer Gacha Event" }
    }
  ],
  "last_page": 1,
  "per_page": 10,
  "total": 1
}
```

---

### 3. Admin — Event & Item

Semua endpoint di bawah wajib role `admin`. Response `403` kalau diakses user biasa:
```json
{ "message": "Forbidden" }
```

| Method | Endpoint | Deskripsi |
|---|---|---|
| GET | `/admin/events` | List semua event (aktif & nonaktif) beserta item |
| POST | `/admin/events` | Buat event baru sekaligus item-itemnya (total drop rate wajib 100%) |
| GET | `/admin/events/{event}` | Detail satu event beserta item |
| PUT | `/admin/events/{event}` | Update data event (nama, status aktif, tanggal) |
| DELETE | `/admin/events/{event}` | Hapus event (item & log terkait ikut terhapus/cascade) |
| POST | `/admin/events/{event}/items` | Tambah 1 item baru ke event (total drop rate tidak boleh > 100%) |
| PUT | `/admin/items/{item}` | Update item (nama/rarity/drop rate — bisa sebagian atau semua field) |
| DELETE | `/admin/items/{item}` | Hapus 1 item dari event |
| GET | `/admin/logs` | Riwayat gacha **seluruh user** (paginated, 20/halaman) |

<br>

**GET `/admin/events`** — tanpa body

Response `200 OK`:
```json
[
  {
    "id": 1,
    "name": "Summer Gacha Event",
    "is_active": true,
    "items": [
      { "id": 1, "name": "Legendary Sword", "rarity": "legendary", "drop_rate": "1.00" }
    ]
  }
]
```

<br>

**POST `/admin/events`**

Request:
```json
{
  "name": "Winter Event",
  "is_active": true,
  "items": [
    { "name": "Legendary Bow", "rarity": "legendary", "drop_rate": 5 },
    { "name": "Rare Armor", "rarity": "rare", "drop_rate": 25 },
    { "name": "Common Herb", "rarity": "common", "drop_rate": 70 }
  ]
}
```

Response `201 Created`:
```json
{
  "id": 4,
  "name": "Winter Event",
  "is_active": true,
  "items": [
    { "id": 10, "name": "Legendary Bow", "rarity": "legendary", "drop_rate": "5.00" },
    { "id": 11, "name": "Rare Armor", "rarity": "rare", "drop_rate": "25.00" },
    { "id": 12, "name": "Common Herb", "rarity": "common", "drop_rate": "70.00" }
  ]
}
```

Response `422` — total drop rate item ≠ 100%:
```json
{ "message": "Total drop rate harus 100%" }
```

> ⚠️ **Catatan:** endpoint ini selalu **membuat event baru**. Mengirim ulang body yang sama akan menghasilkan event duplikat dengan id berbeda, bukan update.

<br>

**GET `/admin/events/{event}`** — contoh `/admin/events/4`, tanpa body

Response `200 OK`: sama seperti struktur di atas (1 event + items-nya).

<br>

**PUT `/admin/events/{event}`** — update level event (bukan item)

Request (kirim field yang mau diubah saja):
```json
{
  "is_active": false
}
```

Response `200 OK`:
```json
{
  "id": 4,
  "name": "Winter Event",
  "is_active": false,
  "items": [ ... ]
}
```

<br>

**DELETE `/admin/events/{event}`** — contoh `/admin/events/4`, tanpa body

Response `200 OK`:
```json
{ "message": "Event deleted" }
```

<br>

**POST `/admin/events/{event}/items`** — tambah 1 item baru ke event yang sudah ada

Request:
```json
{
  "name": "Mythic Ring",
  "rarity": "legendary",
  "drop_rate": 2
}
```

Response `201 Created`:
```json
{
  "id": 13,
  "gacha_event_id": 4,
  "name": "Mythic Ring",
  "rarity": "legendary",
  "drop_rate": "2.00"
}
```

Response `422` — total drop rate event akan melebihi 100% kalau item ini ditambahkan:
```json
{ "message": "Total drop rate akan melebihi 100%" }
```

> Kalau event sudah berjumlah 100%, kurangi dulu `drop_rate` salah satu item existing lewat `PUT /admin/items/{item}` sebelum menambah item baru.

<br>

**PUT `/admin/items/{item}`** — update item individual (nama, rarity, dan/atau drop rate)

Semua field bersifat opsional — kirim salah satu, sebagian, atau semuanya sekaligus.

Request (update drop rate saja):
```json
{ "drop_rate": 68 }
```

Request (update nama saja):
```json
{ "name": "Elite Longbow" }
```

Request (update semua field):
```json
{
  "name": "Elite Longbow",
  "rarity": "rare",
  "drop_rate": 15
}
```

Response `200 OK`:
```json
{
  "id": 12,
  "gacha_event_id": 4,
  "name": "Common Herb",
  "rarity": "common",
  "drop_rate": "68.00"
}
```

Response `422` — perubahan drop rate akan membuat total event melebihi 100% (dihitung otomatis berdasarkan total item lain di event yang sama):
```json
{ "message": "Total drop rate akan menjadi 105%, melebihi 100%. Maksimal drop rate untuk item ini: 63%" }
```

<br>

**DELETE `/admin/items/{item}`** — contoh `/admin/items/12`, tanpa body

Response `200 OK`:
```json
{ "message": "Item deleted" }
```

<br>

**GET `/admin/logs`** — riwayat gacha semua user, opsional query `?page=2`

Response `200 OK`:
```json
{
  "current_page": 1,
  "data": [
    {
      "id": 12,
      "user_id": 1,
      "gacha_event_id": 1,
      "gacha_item_id": 3,
      "created_at": "2026-07-09T07:00:00.000000Z",
      "user": { "id": 1, "name": "John Doe", "email": "john@mail.com" },
      "item": { "id": 3, "name": "Common Potion", "rarity": "common" },
      "event": { "id": 1, "name": "Summer Gacha Event" }
    }
  ],
  "last_page": 3,
  "per_page": 20,
  "total": 45
}
```

---

## Struktur Kode Penting

```
app/
├── Http/Controllers/
│   ├── AuthController.php      → register, login, logout, profile
│   ├── GachaController.php     → weighted random pull, history
│   └── AdminController.php     → CRUD event, CRUD item, semua log
├── Http/Middleware/
│   └── AdminMiddleware.php     → proteksi route khusus role admin
└── Models/
    ├── User.php
    ├── GachaEvent.php
    ├── GachaItem.php
    └── GachaLog.php
```

## Logic Utama

- **Weighted random sampling** — `GachaController::weightedRandomPick()`. Angka random 0–100 dibandingkan dengan cumulative drop rate tiap item secara berurutan sampai ditemukan item yang cocok.
- **Atomic & race-condition safe** — `GachaController::pull()`. Pengurangan koin dan pencatatan log dibungkus `DB::transaction()`, dengan `lockForUpdate()` pada row user (dan event) untuk mencegah dua request gacha diproses bersamaan pada data yang sama.
- **Validasi total drop rate 100%** — diterapkan di 3 tempat: saat membuat event (`store`), menambah item (`addItem`), dan mengedit item (`updateItem`) — masing-masing menghitung ulang total drop rate item lain di event yang sama sebelum mengizinkan perubahan.