# Audit aplikasi referensi

Referensi yang diaudit ialah `../reference-nextjs` dari arsip CuciGo. Inventaris mencakup konfigurasi dan seed, skema Drizzle, middleware, layanan dan server actions, rute admin/pemilik/publik/API, komponen React, dan CSS. Audit ini mencatat perilaku dari pembacaan kode sumber.

| Area | Temuan dan implikasi |
| --- | --- |
| Arsitektur | Referensi berjalan sebagai Next.js, React dan Drizzle dengan PostgreSQL. Skema dan kueri PostgreSQL perlu ditulis ulang melalui migrasi Laravel dan Eloquent untuk MySQL. Referensi tidak menyertakan lockfile atau suite verifikasi. |
| Autentikasi | Cookie bertanda tangan memiliki rahasia cadangan tetap. Middleware menggunakan klaim peran cookie sebelum pemeriksaan basis data. Pembatas percobaan login berada dalam memori proses. Callback Google menerima verifikasi yang hilang dan dapat menautkan identitas tanpa penguncian. |
| Akun | Pembuatan dan pengaturan ulang kata sandi administrator memasukkannya ke query string. Mutasi pengaktifan akun berdasarkan ID perlu dibatasi pada target administrator. Seeder memublikasikan kredensial yang dapat ditebak. |
| Pelanggan dan order | Pencarian alfabetis dapat menghasilkan kondisi nomor telepon yang cocok dengan semua baris. Pemilihan pelanggan terjadi di luar transaksi order. Pembuatan kode membaca nomor terakhir, dan deduplikasi berbasis waktu dapat meniadakan pesanan sah. Daftar membatasi baris sebelum paginasi. |
| Proses dan pembayaran | Transisi generik dapat menandai order selesai setelah Siap Diambil. Pembayaran, perubahan proses, dan penyelesaian membaca keadaan tanpa mengunci baris. Kelengkapan pembayaran perlu dibuktikan dari nominal dan catatan pembayaran. Estimasi masih dapat diubah setelah siap. |
| QR dan pelacakan | Referensi sudah memakai satu tautan per order. Pemindai memeriksa nama host saja, dan penghentian kamera membuka kembali penjagaan pemindaian ganda. QR tidak memiliki quiet zone standar. Halaman pelacakan perlu membatasi data dan mencegah cache publik. Mode A4 pada label belum menggunakan tata letak cetak A4. |
| WhatsApp | Klaim antrian tidak atomik. Respons kosong atau rusak bisa dianggap diterima. Masalah koneksi bisa memicu pengiriman ulang meskipun gateway mungkin telah menerima pesan. Pengingat lama bisa menghalangi order baru. Endpoint scheduler dapat terbuka ketika rahasia kosong. |
| Laporan | Ringkasan mencatat penerimaan menurut waktu pembayaran, tetapi agregasi layanan dan ekspor pembayaran tergantung pada order yang dibuat dalam periode yang sama. Sebagian tabel dan ekspor memotong hasil. Satu layanan laporan perlu mendasari dasbor, tabel, dan ekspor. |
| Tampilan | Palet zaitun, latar alabaster, sistem navigasi, formulir tiga langkah dan pola kartu tetap sesuai. Desain Blade perlu mengikuti identitas ini dan memperbaiki penandaan menu, ukuran target sentuh, dan tabel pada layar sempit. |
