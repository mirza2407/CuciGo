# CuciGo

CuciGo mengelola pesanan laundry, status pengerjaan, pembayaran saat pengambilan, dan laporan usaha. Pelanggan melacak pesanan lewat satu tautan QR tanpa membuat akun. Administrator menangani operasional dan pemilik mengelola tarif, akun admin, serta laporan.

## Kebutuhan di Windows

- Laragon dengan **MySQL 8.x** dan phpMyAdmin.
- **PHP 8.4** dengan `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `gd`, `hash`, `iconv`, `json`, `libxml`, `mbstring`, `openssl`, `pcre`, `pdo`, `pdo_mysql`, `phar`, `session`, `simplexml`, `tokenizer`, `xml`, `xmlreader`, `xmlwriter`, dan `zip`. Pilih versi PHP melalui menu Laragon, lalu periksa `php --ini` dan `php -m` dari terminal Laragon.
- Composer 2. Instal menggunakan [Composer untuk Windows](https://getcomposer.org/download/) dan arahkan penginstal ke `php.exe` Laragon bila diminta.
- Node.js 22.12+ atau Node.js 24 LTS beserta npm. [Unduhan Node.js](https://nodejs.org/en/download)
- Git jika mengambil kode dari repositori. [Unduhan Git](https://git-scm.com/download/win)

Buka terminal Laragon atau PowerShell baru dan periksa `php -v`, `composer --version`, `node --version`, serta `npm --version`. Gunakan terminal Laragon bila PowerShell mengambil versi PHP yang berbeda.

## Instalasi di Laragon

1. Letakkan folder `cucigo` di `C:\laragon\www\cucigo`, sesuaikan jika Laragon menggunakan direktori lain. Jalankan layanan MySQL. Jalankan server web Laragon bila diperlukan untuk membuka phpMyAdmin. Aplikasi pada panduan ini dijalankan oleh `php artisan serve`.
2. Buka phpMyAdmin dari Laragon. Buat basis data kosong `cucigo` dengan set karakter `utf8mb4`. Catat host, port, nama pengguna, dan kata sandi untuk MySQL lokal.
3. Jalankan perintah ini dari folder aplikasi di PowerShell.

   ```powershell
   cd C:\laragon\www\cucigo
   composer install
   npm ci
   Copy-Item .env.example .env
   php artisan key:generate
   ```

4. Sesuaikan pengaturan berikut di `.env`. Contoh kata sandi kosong berlaku hanya untuk instalasi MySQL lokal yang memang dikonfigurasi demikian.

   ```dotenv
   APP_URL=http://localhost:8000
   APP_LOCALE=id
   APP_TIMEZONE=Asia/Jakarta
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=cucigo
   DB_USERNAME=root
   DB_PASSWORD=
   QUEUE_CONNECTION=database
   WHATSAPP_ENABLED=false
   ```

   CuciGo menyimpan waktu transaksi dalam UTC dan memakai `APP_TIMEZONE=Asia/Jakarta` untuk jam operasional, tampilan, dan batas tanggal laporan.

5. Buat tabel, isi tiga tarif layanan, dan buat akun pemilik pertama. Masukkan nama, email, serta kata sandi saat diminta. Atur tarif sebenarnya di **Tarif Layanan** setelah masuk.

   ```powershell
   php artisan migrate
   php artisan db:seed
   php artisan cucigo:create-owner
   npm run build
   ```

6. Jalankan aplikasi dan buka [http://localhost:8000](http://localhost:8000). Masuk sebagai pemilik melalui email dan kata sandi, lalu buka **Kelola Admin → Tambah Admin**. Isi kata sandi cadangan minimal 12 karakter beserta konfirmasinya agar admin bisa masuk sebelum OAuth dikonfigurasi.

   ```powershell
   php artisan serve --host=localhost --port=8000
   ```

7. Untuk pengembangan tampilan, jalankan `npm run dev` dari terminal kedua. Hentikan proses tersebut setelah selesai. `npm run build` menghasilkan aset yang bisa dipakai tanpa proses Vite aktif.
8. Jalankan perintah berikut dari dua terminal terpisah ketika menguji antrean dan pengingat. Biarkan kedua proses berjalan selama pengujian. Tekan `Ctrl+C` pada tiap terminal untuk menghentikannya. Pertahankan `WHATSAPP_ENABLED=false` untuk pengembangan sehari-hari.

   ```powershell
   php artisan queue:work --tries=1 --timeout=60
   ```

   ```powershell
   php artisan schedule:work
   ```

## Data demonstrasi

Gunakan basis data lokal dengan `APP_ENV=local`, pertahankan `WHATSAPP_ENABLED=false`, dan siapkan satu admin aktif melalui **Kelola Admin**. Jalankan seeder eksplisit untuk mencoba daftar, progres, pembayaran, dan laporan dengan data contoh.

```powershell
php artisan db:seed --class=DemoSeeder
```

## Pengujian

Buat basis data MySQL khusus bernama `cucigo_testing` di phpMyAdmin. Siapkan pengguna MySQL pengujian dengan akses hanya ke basis data tersebut. Salin `.env` menjadi `.env.testing`, lalu gunakan konfigurasi berikut dan isi kredensial pengguna MySQL pengujian.

```powershell
Copy-Item .env .env.testing
```

```dotenv
APP_ENV=testing
DB_CONNECTION=mysql
DB_DATABASE=cucigo_testing
DB_USERNAME=cucigo_test
DB_PASSWORD=
WHATSAPP_ENABLED=false
```

Jalankan pemeriksaan ini dari folder `cucigo`. Jangan isi `DB_DATABASE` pengujian dengan basis data operasional karena pengujian membuat ulang tabel uji.

```powershell
php artisan config:clear
composer validate
php artisan route:list
php artisan test
npm run build
```

## Panduan lanjutan

- Menyiapkan login Google melalui proyek dan klien OAuth. [Google OAuth](docs/GOOGLE_OAUTH_SETUP.md)
- Menguji tautan tunggal dari nota, label, dan kamera. [QR Code](docs/QR_CODE_SETUP.md)
- Mengaktifkan gateway WhatsApp dan memeriksa antrean. [WhatsApp Fonnte](docs/WHATSAPP_SETUP.md)
- Menyiapkan server, HTTPS, basis data, antrean, dan scheduler. [Deployment](docs/DEPLOYMENT.md)
- Membaca bukti verifikasi dan batasan pengujian. [Hasil pengujian](TEST_RESULTS.md)
