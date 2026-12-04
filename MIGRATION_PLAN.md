# Rencana migrasi CuciGo

1. Inventaris fitur dan risiko pada referensi. Siapkan aplikasi Laravel dan versi dependensi yang kompatibel. Jalankan lingkungan PHP dan MySQL lokal yang terisolasi.
2. Buat migrasi MySQL, model Eloquent, relasi, indeks, kendala unik, dan seeder terpisah. Arsip berisi kode dan seeder sehingga tidak ada data transaksi yang harus ditransfer.
3. Buat sistem komponen Blade dan tata letak responsif dengan Tailwind, Alpine, Lucide, dan Plus Jakarta Sans.
4. Pasang autentikasi sesi Laravel, Socialite Google, pemeriksaan akun aktif, kebijakan peran, dan inisialisasi pemilik melalui terminal.
5. Implementasikan pengelolaan pelanggan, wizard order, harga, status, estimasi, catatan, pembayaran penuh, dan pengambilan yang dikonfirmasi.
6. Gunakan satu token pelacakan per order untuk QR, cetak, pemindaian admin, dan pelacakan publik.
7. Jalankan WhatsApp melalui antrian basis data, pencatatan status dan respons, retry terkontrol, dan pengingat terjadwal.
8. Implementasikan dasbor pemilik, pengelolaan tarif dan akun, serta laporan dan ekspor XLSX/PDF.
9. Verifikasi pada MySQL terpisah dan browser, siapkan dokumentasi Laragon serta panduan integrasi dan deployment.
