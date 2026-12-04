# Menyiapkan login Google

CuciGo memakai Google OAuth 2.0 Authorization Code Flow melalui Laravel Socialite. Pemilik dan administrator dapat memakai login email dan kata sandi selama OAuth belum diaktifkan.

## 1. Buat proyek dan layar persetujuan

1. Masuk ke Google Cloud Console dengan akun yang akan mengelola proyek. Buat proyek baru atau pilih proyek yang memang dikhususkan untuk CuciGo. [Google Cloud Console](https://console.cloud.google.com/)
2. Buka **Google Auth Platform**. Di **Branding**, isi nama aplikasi, email dukungan, serta informasi kontak pengembang. Untuk produksi, lengkapi informasi domain, beranda, dan kebijakan privasi jika diminta.
3. Di **Audience**, pilih **Internal** bila penggunaan dibatasi pada organisasi Google Workspace yang memiliki proyek. Untuk akun di luar organisasi, pilih **External** dan tambahkan email penguji selama statusnya **Testing**. Tinjau persyaratan publikasi Google sebelum mengubah status.
4. Di **Data Access**, gunakan scope identitas dasar `openid`, `email`, dan `profile`. [Panduan layar persetujuan OAuth](https://developers.google.com/workspace/guides/configure-oauth-consent)

## 2. Buat klien OAuth dan daftarkan callback

1. Di **Clients**, pilih **Create Client** dengan tipe **Web application**.
2. Masukkan callback pada **Authorized redirect URIs**. Tambahkan URI persis seperti yang akan dikirim CuciGo. Perbedaan host, skema, port, atau garis miring dianggap URI yang berbeda.

   | Lingkungan | Contoh callback |
   | --- | --- |
   | Lokal dengan PHP Artisan | `http://localhost:8000/auth/google/callback` |
   | Produksi | `https://laundry.example.com/auth/google/callback` |

3. Untuk pengujian lokal, buka aplikasi melalui host `localhost` yang sama dengan URL konfigurasi. Jika Google tidak menerima domain lokal seperti `cucigo.test`, gunakan callback `localhost`. Gunakan HTTPS dan domain milik usaha untuk produksi.
4. Simpan Client ID dan Client Secret di pengelola rahasia atau `.env` pada server. Gunakan klien OAuth terpisah untuk pengembangan dan produksi bila tersedia. [Panduan OAuth untuk aplikasi web berbasis server](https://developers.google.com/identity/protocols/oauth2/web-server)

## 3. Konfigurasikan Laravel dan akun

Isi nilai dari klien Google di `.env` atau pengelola rahasia hosting. Contoh ini untuk pengujian lokal. Jangan menyalin kredensial ke berkas sumber atau Git.

```dotenv
APP_URL=http://localhost:8000
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=http://localhost:8000/auth/google/callback
```

Jalankan `php artisan config:clear` di lokal setelah perubahan. Di produksi gunakan `php artisan config:cache` setelah seluruh nilai lingkungan siap.

1. Buat pemilik pertama melalui `php artisan cucigo:create-owner` dan masukkan email Google yang hendak dipakai.
2. Masuk sebagai pemilik lalu tambahkan admin di **Kelola Admin** menggunakan email Google admin tersebut. Pastikan akun berstatus aktif. Pemilik dapat mengelola kata sandi cadangan dari halaman tersebut untuk akun administrator.
3. CuciGo memvalidasi `state` yang tersimpan dalam sesi dan mengambil identitas dari Google melalui koneksi server. Email harus terverifikasi, terdaftar di MySQL, dan berada pada akun aktif. Pada login Google pertama yang berhasil, ID Google ditautkan ke akun yang sudah terdaftar. Login berikutnya harus memakai ID yang sama. Pengguna diarahkan berdasarkan peran yang disimpan di MySQL. Akun baru dibuat melalui prosedur internal.

## 4. Uji dengan akun yang berwenang

1. Buka halaman masuk pada host yang sesuai callback, lalu pilih **Masuk dengan Google**. Gunakan akun admin terdaftar dan aktif. Setelah izin Google disetujui, pastikan dashboard admin terbuka.
2. Keluar dari aplikasi, ulangi dengan akun pemilik, lalu pastikan dashboard pemilik terbuka.
3. Di lingkungan uji, ulangi dengan akun Google yang ada dalam daftar penguji Google namun tidak terdaftar di CuciGo. Pastikan aplikasi menolak login. Ulangi dengan admin yang sudah dinonaktifkan. Pastikan akun yang masih memiliki sesi juga kehilangan akses setelah dinonaktifkan.
4. Ulangi login setelah logout untuk memastikan tautan yang sudah dibuat tetap berfungsi bagi akun yang sama.

| Gejala | Pemeriksaan |
| --- | --- |
| `redirect_uri_mismatch` | Cocokkan URI secara persis, termasuk `localhost`, port, HTTPS produksi, dan path `/auth/google/callback`. Bersihkan cache konfigurasi. |
| `access_denied` atau aplikasi dalam pengujian | Periksa **Audience**, daftar pengguna penguji, dan batas organisasi Google Workspace. Mulai ulang setelah pengguna memberikan persetujuan. |
| Sesi login tidak valid | Mulai dari halaman masuk, gunakan host yang sama sepanjang proses, dan pastikan cookie sesi berfungsi di browser. Periksa HTTPS serta pengaturan proxy dan cookie di produksi. |
| Akun ditolak oleh CuciGo | Pastikan email Google terverifikasi, email persis sama dengan email akun CuciGo, akun aktif, dan identitas yang dipakai sesuai tautan sebelumnya. |
| Login Google belum tersedia | Periksa Client ID, Client Secret, URI callback, dan cache konfigurasi. Gunakan email dan kata sandi untuk tetap masuk. |

Verifikasi dengan akun Google sungguhan dilakukan setelah pemilik memasang kredensial OAuth. [Referensi kesalahan Google OAuth](https://developers.google.com/identity/openid-connect/openid-connect#authenticationuriparameters)
