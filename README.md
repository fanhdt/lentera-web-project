# 🔬 Lentera — Sistem Manajemen Laboratorium

Platform manajemen laboratorium berbasis web untuk mengelola booking lab, layanan sewa & jasa untuk kampus, serta pemesanan berbasis pembayaran online.

---

## 🧰 Tech Stack

| Layer      | Teknologi                       |
| ---------- | ------------------------------- |
| Backend    | Laravel 12, PHP 8.3             |
| Frontend   | Vue 3, Inertia.js, Tailwind CSS |
| Database   | MySQL                           |
| Bundler    | Vite                            |
| Pembayaran | Midtrans (Snap)                 |
| Storage    | Laravel Storage (public disk)   |

---

## ✨ Fitur

### 👤 User

- Browse layanan lab (Sewa & Jasa) dengan filter dan pencarian
- Keranjang belanja dengan input jumlah hari (untuk sewa)
- Buat order & pembayaran via Midtrans (QRIS, GoPay, Transfer Bank, Kartu Kredit)
- Riwayat pesanan dengan filter status
- Batalkan order

### 🧑‍💼 Lab Admin

- Kelola layanan (Sewa / Jasa) dengan gambar, harga, stok
- Dukungan link eksternal untuk layanan pihak ketiga
- Toggle aktif/nonaktif layanan
- Kelola booking dan pesanan masuk
- Kelola user lab

### 🛡️ Super Admin

- Kelola seluruh lab
- Kelola semua pengguna

---

## ⚙️ Instalasi

### 1. Clone repository

```bash
git clone https://github.com/username/lentera-web-management.git
cd lentera-web-management
```

### 2. Install dependencies

```bash
composer install
npm install
```

### 3. Setup environment

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env` sesuai kebutuhan:

```dotenv
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db-lentera
DB_USERNAME=root
DB_PASSWORD=

MIDTRANS_SERVER_KEY=your-server-key
MIDTRANS_CLIENT_KEY=your-client-key
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_IS_SANITIZED=true
MIDTRANS_IS_3DS=true
```


### 4. Migrasi database

```bash
php artisan migrate --seed
```

### 5. Storage link

```bash
php artisan storage:link
```

### 6. Jalankan development server

```bash
# Terminal 1 — Laravel
php artisan serve

# Terminal 2 — Vite
npm run dev
```

Akses di: `http://localhost:8000`

---

## 🗄️ Struktur Database Utama

```
labs                  — Data laboratorium
users                 — Pengguna (super_admin, lab_admin, user)
lab_services          — Layanan lab (sewa/jasa)
service_orders        — Order layanan
service_order_items   — Item per order (snapshot harga)
payments              — Data pembayaran Midtrans
bookings              — Booking penggunaan lab
```

---

## 💳 Integrasi Midtrans

Project ini menggunakan **Midtrans Snap** untuk pembayaran.

- Daftar akun di [https://midtrans.com](https://midtrans.com)
- Gunakan **Sandbox** untuk development (`MIDTRANS_IS_PRODUCTION=false`)
- Salin **Server Key** dan **Client Key** dari dashboard Midtrans ke `.env`
- Untuk production, ganti `MIDTRANS_IS_PRODUCTION=true`

---

## 👥 Role & Akses

| Role          | Akses                                              |
| ------------- | -------------------------------------------------- |
| `super_admin` | Kelola semua lab dan pengguna                      |
| `lab_admin`   | Kelola layanan, booking, pesanan milik lab sendiri |
| `user`        | Browse layanan, buat order, lihat riwayat          |

---

## 📁 Struktur Folder Frontend

```
resources/js/
├── Pages/
│   ├── LabAdmin/
│   │   └── Services/        — Index, Create, Edit
│   └── User/
│       ├── Services/         — Browse layanan
│       └── Orders/           — Index, Show, Checkout
├── Composables/
│   ├── useServiceForm.js     — Form logic Create & Edit
│   ├── useCart.js            — State keranjang belanja
│   └── useLabServices.js     — Filter & delete di Lab/Show
└── Components/
    └── Common/               — AppButton, AppInput, AppTable, dll
```

---

## 🚀 Build Production

```bash
npm run build
php artisan optimize
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

---

## 📄 Lisensi

MIT License — bebas digunakan dan dimodifikasi.
