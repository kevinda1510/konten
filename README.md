# KONTEN

Aplikasi Laravel 13 untuk mengelola konten promosi, sinkronisasi metrik media sosial, analytics, dan laporan.

## Persyaratan

- Git
- Docker Desktop dengan Docker Compose v2
- VS Code (opsional, disarankan)

PHP, Composer, Node.js, dan MySQL dijalankan di container; tidak perlu dipasang manual di Windows.

## Versi runtime Docker

- PHP CLI 8.4
- Composer 2
- Node.js 22 LTS dan npm dari image `node:22-alpine`
- MySQL 8.0

`composer.json` dan `composer.lock` saat ini mengizinkan PHP `^8.3`; image Docker menggunakan PHP 8.4 agar runtime tim seragam dan memenuhi target PHP 8.4+.

## Menjalankan project

1. Clone repository dan buka folder project:

   ```powershell
   git clone <URL-REPOSITORY>
   Set-Location KONTEN
   ```

2. Salin template environment hanya bila `.env` belum ada. Perintah ini tidak menimpa `.env` developer:

   ```powershell
   if (-not (Test-Path .env)) { Copy-Item .env.example .env }
   ```

3. Bangun image dan jalankan aplikasi:

   ```powershell
   docker compose up -d --build
   ```

   Compose menyediakan database MySQL `konten_tracker`. Container app akan mengisi dependency Composer, membuat `APP_KEY` hanya jika masih kosong, lalu menjalankan `php artisan migrate --force`. Migration normal digunakan; data tidak dihapus.

4. Tunggu sampai service siap:

   ```powershell
   docker compose ps
   ```

5. Buka aplikasi:

   - Laravel: <http://localhost:8000>
   - Vite/HMR: <http://localhost:5174>

Vite berjalan di port 5173 di dalam container. Port host 5173 sedang digunakan pada mesin pengembangan ini, jadi Docker mempublikasikannya sebagai 5174. MySQL hanya tersedia di jaringan internal Docker (host `mysql`, port 3306) dan tidak mengambil port MySQL Windows.

## Environment

`.env.example` berisi nilai database lokal Docker. Compose juga mengirim konfigurasi koneksi internal kepada service Laravel. Setiap developer memiliki file `.env` lokal sendiri; jangan commit `.env` atau memasukkan API secret ke Dockerfile.

Kredensial MySQL dalam Compose (`konten_user` / `konten_password`, root `root`) ditujukan untuk development lokal, bukan production.

Jika `.env` belum memiliki `APP_KEY`, entrypoint Docker membuat key sekali. Jangan menjalankan `key:generate` lagi setelah aplikasi menyimpan token OAuth terenkripsi; mengganti key membuat data terenkripsi lama tidak bisa dibaca.

## Perintah umum

```powershell
# Membuat key secara manual hanya jika APP_KEY masih kosong
docker compose exec app php artisan key:generate

# Menjalankan migration secara normal
docker compose exec app php artisan migrate

# Seeder utama (mengisi mapping metrik dan admin awal jika database belum memiliki user)
docker compose exec app php artisan db:seed

# Data demo khusus development
docker compose exec app php artisan db:seed --class=DemoDataSeeder

# Test
docker compose exec app php artisan test

# Artisan lainnya
docker compose exec app php artisan route:list

# Composer
docker compose exec app composer require nama-package

# NPM
docker compose exec node npm install nama-package

# Build asset produksi
docker compose exec node npm run build

# Log semua service
docker compose logs -f --tail=100

# Log satu service
docker compose logs -f app

# Menghentikan container (named volume database tetap tersimpan)
docker compose down
```

Service `queue` menjalankan worker Laravel dan service `scheduler` menjalankan scheduler. Keduanya start setelah app sehat. Untuk sinkronisasi media sosial, konfigurasi API dan akun OAuth yang sah tetap harus disiapkan di `.env`.

## Database dan data

Data MySQL tersimpan di named volume `mysql_data` dan bertahan setelah `docker compose down` atau container dibuat ulang. Cache Laravel Docker disimpan terpisah di `bootstrap_cache`, agar tidak berbagi cache konfigurasi dengan Laragon. Setiap clone di komputer developer memiliki volume lokalnya sendiri.

Jangan gunakan `docker compose down -v` jika ingin mempertahankan database. Jangan jalankan `migrate:fresh` atau `db:wipe` pada data yang ingin disimpan.

## Mengambil update terbaru dari GitHub

Simpan perubahan lokal terlebih dahulu, lalu:

```powershell
git pull
docker compose up -d --build
```

Compose membangun ulang app ketika Dockerfile atau dependency berubah. Volume database dan file `.env` lokal tidak ditimpa.

## Troubleshooting Windows

- **Docker daemon tidak aktif:** buka Docker Desktop, tunggu status “Running”, lalu ulangi `docker compose up -d --build`.
- **Port 8000 bentrok:** hentikan aplikasi lain yang memakai port tersebut atau ubah port host di bagian `ports` service `app` (angka kiri); gunakan port yang sama pada `APP_URL` di Compose.
- **Vite/HMR tidak tersambung:** pastikan port 5174 tersedia dan service `node` berstatus running. Periksa `docker compose logs -f node`.
- **Database belum siap:** tunggu healthcheck MySQL menjadi `healthy`, lalu lihat `docker compose logs -f mysql app`.
- **Perubahan dependency tidak terbaca:** bangun ulang dengan `docker compose up -d --build`; dependency PHP dan npm dipasang dari lockfile masing-masing.
- **Environment berubah:** konfigurasi Compose di-cache saat container app mulai. Restart service terkait dengan `docker compose restart app queue scheduler`; file `.env` yang sudah ada tidak diganti otomatis.
- **Aplikasi menggunakan key lama:** jangan membuat key baru jika ada token OAuth atau data terenkripsi yang perlu dipertahankan.
