# Gacha System — Frontend

Single Page Application menggunakan Vue 3 + Vite.

## Prasyarat
- Node.js & npm
- Backend sudah berjalan di `http://localhost:8000` (lihat [backend/README.md](../backend/README.md))

## Instalasi

```bash
cd frontend
npm install
npm run dev
```

Berjalan di `http://localhost:5173`

## Konfigurasi API

Base URL API diatur di `src/services/api.js`:
```js
const api = axios.create({
  baseURL: 'http://localhost:8000/api',
})
```

Ubah sesuai kebutuhan jika backend berjalan di URL/port berbeda.

## Struktur Project

```
src/
├── views/
│   ├── LoginView.vue       → halaman login
│   ├── RegisterView.vue    → halaman registrasi
│   ├── GachaView.vue       → halaman utama tarik gacha
│   ├── ProfileView.vue     → profil + riwayat gacha (paginated)
│   └── AdminView.vue       → dashboard admin (CRUD event, semua riwayat user)
├── stores/
│   └── auth.js             → Pinia store: session, login, register, logout
├── services/
│   └── api.js               → axios instance + interceptor token
└── router/
    └── index.js             → routing + route guard (auth & admin)
```

## Alur Autentikasi

- Token disimpan di `localStorage`, dikirim otomatis via axios interceptor.
- Route guard (`router/index.js`) mengecek:
  - `requiresAuth` → redirect ke `/login` jika belum login
  - `requiresAdmin` → redirect ke `/` jika bukan role admin

## Akun Default (dari seeder backend)
- Admin: `admin@gacha.com` / `password123`