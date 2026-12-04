# Hasil verifikasi CuciGo 4.0

Dijalankan 4 Desember 2026 di Codex Cloud (Debian 13) dengan MySQL 8.4.13 lokal. Pengujian Laravel berjalan pada basis data khusus `cucigo_testing` dan kredensial MySQL terbatas. Nomor pelanggan, transaksi, dan akun browser merupakan data uji.

## Versi yang diverifikasi

| Komponen | Versi |
| --- | --- |
| PHP, Composer, MySQL | PHP 8.4.27, Composer 2.11.3, MySQL 8.4.13 |
| Laravel, Socialite, PHPUnit | Laravel 13.45.0, Socialite 5.33.0, PHPUnit 12.5.45 |
| QR, Excel, PDF | Endroid QR Code 6.1.3, OpenSpout 4.33.0, Dompdf 3.1.6 |
| Frontend | Node.js 24.22.3, npm 11.19.1, Vite 7.3.8, Tailwind CSS 4.3.5, Alpine.js 3.17.6 |
| Komponen browser | Chart.js 4.6.2, HTML5-QRCode 2.3.8, Lucide 0.562.0, Plus Jakarta Sans 5.3.0 |
| Browser | Chromium 156.0.8078.79 melalui Playwright |

## Perintah

| Pemeriksaan | Hasil |
| --- | --- |
| `composer validate --strict`, `composer check-platform-reqs` | Valid, persyaratan platform terpenuhi. |
| `php artisan migrate --force`, `php artisan db:seed --force` | Berhasil pada MySQL kosong di lingkungan Cloud. Seeder produksi mengisi tiga tarif layanan. |
| `php artisan route:list --except-vendor` | 43 rute aplikasi terdaftar. |
| `php artisan schedule:list` | Menampilkan `whatsapp:dispatch` setiap 30 menit. |
| `php artisan test --no-ansi` | **51 lulus, 612 asersi**. |
| `composer install --no-interaction`, `npm ci`, `npm run build` | Berhasil pada salinan bersih dari arsip sumber. |
| `vendor/bin/pint --test --no-ansi` | Lulus. |
| `composer audit --locked`, `npm audit --audit-level=high` | Tidak ada advisori yang dilaporkan saat pemeriksaan. |
| Arsip referensi dibandingkan dengan hasil ekstraksi | Seluruh 70 berkas Next.js cocok byte demi byte. |

Pengujian mencakup login email, regenerasi sesi, akun nonaktif, peran, inisialisasi pemilik, state OAuth, dan penolakan identitas Google. Suite transaksi memeriksa ketiga alur layanan, normalisasi serta duplikasi kontak, harga snapshot, status, riwayat, estimasi, catatan, pembayaran penuh, penyelesaian manual, dan anonimisasi. Suite QR memeriksa satu URL kanonis, privasi, pemisahan peran, dan pemindaian baca-saja.

Pengujian antrean database memakai worker Laravel dan simulasi HTTP. Skenario meliputi rollback, klaim tunggal, lampiran QR, fallback tautan, respons ambigu, timeout, percobaan ulang, pengingat dan penghentian notifikasi setelah pengambilan. Uji konkurensi terpisah dengan 16 panggilan order dan hingga delapan proses PHP menghasilkan sembilan order dan sembilan token unik. Delapan panggilan dengan satu UUID mengacu pada satu order.

Pengujian laporan memverifikasi order yang dibuat dan dibayar pada periode Jakarta yang berbeda. Ekspor XLSX mencakup 503 baris, tipe sel numerik, dan perlindungan terhadap injeksi formula. Verifikasi PDF tiga halaman menggunakan `pdfinfo` dan `pdftotext` untuk memeriksa A4, header berulang, nomor halaman, transaksi terakhir, dan total.

## Browser

Pemeriksaan responsif lulus 126 dari 126, meliputi 20 tampilan pada lebar 360, 390, 768, 1024, 1440, dan 1920 piksel, serta navigasi laci admin dan pemilik pada tiga lebar terkecil. Pemeriksaan menilai respons halaman, lebar konten, kesalahan JavaScript, aset, bahasa dokumen, nama aksesibel dasar, dan pemulihan fokus setelah menutup laci.

Chromium juga memeriksa tautan pelacakan untuk tamu, admin dan pemilik, kerahasiaan data publik, kode tidak valid, dan pencarian manual tanpa mutasi. Ketiga grafik Chart.js tampil. Unduhan laporan XLSX/PDF serta cetak nota dan label 60 × 40 mm dan A4 diperiksa melalui browser.

Alur order di layar 390 piksel memeriksa pencarian pelanggan, registrasi pelanggan baru, validasi presisi berat sebelum konfirmasi, total harga, dan penyimpanan. Order Setrika Saja dilanjutkan sampai Siap Diambil, dibayar penuh, lalu diselesaikan setelah konfirmasi pengambilan. Order muncul di riwayat dan keluar dari daftar aktif.

Pemindai membaca QR yang dihasilkan aplikasi dari video 640 × 480 yang disimulasikan Chromium. Aplikasi mengirim satu permintaan resolver, menghentikan video track sebelum berpindah halaman, dan membuka order dengan keadaan yang sama. Kamera fisik belum diuji.

## Yang memerlukan lingkungan akhir

- Konfigurasi Google dan Fonnte menggunakan akun dan kredensial asli belum dijalankan. Tes Fonnte memakai simulasi dan tidak mengirim pesan WhatsApp. Status penerimaan gateway berbeda dari penerimaan di ponsel.
- Petunjuk Windows dan Laragon tersedia di README. Pengujian berjalan di Debian, sehingga instalasi Windows belum diuji langsung.
- Server produksi, domain HTTPS, pekerja antrean persisten, scheduler, dan cadangan basis data disiapkan saat deployment sesuai panduan.
