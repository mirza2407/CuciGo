# Deployment CuciGo

## Pilihan hosting

| Pilihan | Kebutuhan dan konsekuensi |
| --- | --- |
| Shared hosting yang mendukung Laravel | Periksa versi dan ekstensi PHP pada web serta CLI, tersedia SSH atau Composer, document root bisa diarahkan ke `public`, dan penyedia mengizinkan worker persisten serta cron per menit. Paket dengan batas proses ketat dapat menghambat antrean WhatsApp. |
| Hosting Laravel terkelola | Cocok bila penyedia menangani sertifikat, deployment, dan proses worker. Periksa dukungan MySQL, kuota worker, scheduler, penyimpanan persisten, dan kebijakan koneksi keluar ke Google serta Fonnte. |
| VPS Ubuntu dengan Nginx, PHP-FPM, dan MySQL | Memberi kontrol atas domain, paket, backup, dan Supervisor. Pemilik server bertanggung jawab atas patch sistem, sertifikat, akses SSH, serta pemulihan basis data. |

Gunakan versi PHP dan ekstensi yang tercantum di panduan instalasi. Pastikan versi PHP CLI dan PHP-FPM sesuai, server memiliki akses HTTPS keluar ke Google dan Fonnte bila fitur diaktifkan, dan MySQL serta penyimpanan kebutuhan aplikasi bertahan setelah restart. [Panduan instalasi](../README.md)

## Konfigurasi produksi

1. Siapkan domain publik stabil dan sertifikat HTTPS sebelum membuat order pelanggan. Atur `APP_URL` ke domain tersebut agar QR yang dicetak tetap dapat dipakai.
2. Buat basis data MySQL `utf8mb4` dan akun MySQL khusus aplikasi dengan akses terbatas pada basis data CuciGo. Gunakan kredensial migrasi dari akun deployment bila izin DDL dipisah dari izin aplikasi. Batasi akses jaringan MySQL ke host yang memerlukannya.
3. Atur document root Nginx, Apache, atau panel hosting ke `/var/www/cucigo/public` atau padanan pada server. Arahkan rute ke `public/index.php`. File `.env`, `vendor`, dan log berada di luar document root. [Contoh konfigurasi Nginx Laravel](https://laravel.com/docs/deployment#nginx)
4. Buat `.env` dari `.env.example` dan isi melalui penyimpanan rahasia yang disediakan hosting. Atur izin baca `.env` untuk pengguna deployment dan proses PHP yang berkepentingan. Contoh berikut menunjukkan pengaturan awal. Pertahankan WhatsApp nonaktif sampai perangkat dan antrean diverifikasi.

   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://laundry.example.com
   APP_LOCALE=id
   APP_TIMEZONE=Asia/Jakarta
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=cucigo
   DB_USERNAME=cucigo_app
   DB_PASSWORD=
   SESSION_DRIVER=database
   SESSION_SECURE_COOKIE=true
   SESSION_SAME_SITE=lax
   CACHE_STORE=database
   QUEUE_CONNECTION=database
   TRUSTED_PROXIES=
   LOG_CHANNEL=daily
   LOG_LEVEL=info
   GOOGLE_CLIENT_ID=
   GOOGLE_CLIENT_SECRET=
   GOOGLE_REDIRECT_URI=https://laundry.example.com/auth/google/callback
   WHATSAPP_ENABLED=false
   WHATSAPP_DRIVER=fonnte
   FONNTE_API_URL=https://api.fonnte.com/send
   FONNTE_TOKEN=
   ```

5. Jalankan `php artisan key:generate` melalui terminal server pada instalasi pertama setelah Composer selesai. Simpan kunci yang sama secara aman untuk deployment berikutnya dan antar replika. Jika TLS berakhir di proxy atau load balancer, konfigurasikan forwarding HTTPS dan isi `TRUSTED_PROXIES` dengan alamat proxy yang dipercaya. Verifikasi respons login menggunakan cookie `Secure` dan host sesuai domain resmi.
6. Beri akses tulis kepada pengguna worker dan proses web untuk `storage/` serta `bootstrap/cache/`. Simpan data MySQL dan log di penyimpanan persisten. Gunakan kepemilikan dan grup yang sesuai pada server.

## Build dan rilis

Jalankan dari direktori aplikasi. Direktori `public/build` hasil build bisa dibuat di CI dan dibawa bersama rilis jika server produksi hanya menyediakan PHP. Lindungi rilis dari file Vite hot yang dibuat untuk pengembangan.

```sh
composer install --no-dev --prefer-dist --optimize-autoloader
composer check-platform-reqs --no-dev
npm ci
npm run build
php artisan migrate --force
php artisan db:seed --force
php artisan optimize
php artisan queue:restart
```

Pada pemasangan pertama, jalankan `php artisan cucigo:create-owner` sebelum mengumumkan akses aplikasi. Jalankan seeder produksi pada pemasangan pertama untuk mengisi tarif awal. Untuk pembaruan, buat cadangan MySQL sebelum `migrate --force`, periksa migrasi yang akan dijalankan, dan gunakan `db:seed --force` jika rilis memang memerlukan data awal baru. Setelah mengubah konfigurasi, jalankan `php artisan optimize` dan `php artisan queue:restart` agar worker memakai konfigurasi terbaru.

## Worker antrean

Pada VPS, kelola Laravel worker dengan Supervisor atau layanan setara. Contoh `/etc/supervisor/conf.d/cucigo-worker.conf` mengasumsikan pengguna sistem `cucigo` dan PHP CLI di `/usr/bin/php`.

```ini
[program:cucigo-worker]
directory=/var/www/cucigo
command=/usr/bin/php artisan queue:work database --sleep=3 --tries=1 --timeout=60
user=cucigo
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
stopwaitsecs=90
redirect_stderr=true
stdout_logfile=/var/www/cucigo/storage/logs/queue-worker.log
stdout_logfile_maxbytes=10MB
stdout_logfile_backups=3
```

Aktifkan program dengan `supervisorctl reread` dan `supervisorctl update`, lalu periksa `supervisorctl status cucigo-worker`. Pastikan `retry_after` antrean database lebih panjang dari 60 detik. Pada hosting terkelola, masukkan perintah yang sama ke pengelola worker. Cek `php artisan queue:failed` dan halaman **Notifikasi WhatsApp** saat terjadi gangguan.

## Scheduler

Tambahkan cron berikut untuk pengguna aplikasi. Laravel memilih jadwal tugas dan menjalankan peninjauan pengingat setiap 30 menit. Pada hosting terkelola, gunakan scheduler bawaan dengan perintah setara.

```cron
* * * * * cd /var/www/cucigo && /usr/bin/php artisan schedule:run >> /var/log/cucigo-scheduler.log 2>&1
```

Gunakan berkas log yang bisa ditulis pengguna cron dan atur rotasi log. Periksa `php artisan schedule:list` serta penggunaan jam dan koneksi basis data pada host worker. Untuk lebih dari satu node, jalankan scheduler pada satu node atau gunakan mekanisme penguncian scheduler dengan cache bersama.

## Verifikasi sebelum membuka akses

- Pastikan login email, peran, transaksi order, nota, dan label bekerja dari domain HTTPS. Gunakan data uji, lalu periksa pelacakan dari ponsel yang berada di luar jaringan server.
- Register callback produksi di Google Cloud Console, lalu uji email yang terdaftar dan penolakan email lain. [Google OAuth](GOOGLE_OAUTH_SETUP.md)
- Aktifkan Fonnte setelah ada token perangkat, domain publik untuk tautan pelacakan, worker, dan peserta uji yang menyetujui. [WhatsApp Fonnte](WHATSAPP_SETUP.md)
- Jadwalkan cadangan MySQL, simpan salinannya secara terenkripsi di luar host, dan uji pemulihan ke basis data terpisah. Simpan konfigurasi rahasia secara terpisah dari cadangan kode. Pantau kesalahan aplikasi, antrean, dan pekerjaan scheduler.
