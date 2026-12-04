# Pengaturan WhatsApp Fonnte

## Hubungkan perangkat

1. Daftar atau masuk ke dasbor Fonnte. Buka **Device**, tambahkan perangkat pengirim, lalu pilih **Connect**.
2. Buka WhatsApp pada ponsel pengirim, pilih **Perangkat tertaut**, lalu pindai QR yang tampil pada dasbor. Pastikan perangkat berstatus terhubung. [Panduan koneksi Fonnte](https://docs.fonnte.com/how-to-connect/)
3. Salin **token perangkat** dari daftar Device ke berkas `.env` pada server CuciGo. Simpan token di server dan di penyimpanan rahasia hosting. Kunci ini memberi akses untuk mengirim pesan melalui perangkat terkait. [Panduan token Fonnte](https://docs.fonnte.com/token-api-key/)

## Konfigurasi aplikasi

Gunakan basis data khusus uji integrasi dan nomor milik penguji yang menyetujui pesan. Pertahankan `WHATSAPP_ENABLED=false` pada pengembangan biasa dan ketika memakai data demo. Pelanggan demo juga diblokir saat pengiriman diproses.

```dotenv
APP_URL=https://laundry.example.com
QUEUE_CONNECTION=database
WHATSAPP_ENABLED=false
WHATSAPP_DRIVER=fonnte
FONNTE_API_URL=https://api.fonnte.com/send
FONNTE_TOKEN=
FONNTE_ATTACH_QR=true
PICKUP_REMINDER_ENABLED=true
PICKUP_REMINDER_AFTER_HOURS=48
```

Setelah token siap dan uji pengiriman telah diizinkan, setel `WHATSAPP_ENABLED=true`. Gunakan domain HTTPS CuciGo yang stabil dan dapat dibuka oleh penerima. Variabel `FONNTE_ATTACH_QR` mengatur unggahan PNG pada nota WhatsApp. Fonnte mendokumentasikan unggahan langsung untuk paket Super, Advanced, dan Ultra. Atur ke `false` untuk mengirim nota teks beserta tautan bila paket tidak mendukungnya. [Parameter pengiriman Fonnte](https://docs.fonnte.com/api-send-message/)

Segarkan konfigurasi dan worker setelah mengubah `.env`.

```sh
php artisan config:clear
php artisan queue:restart
```

## Jalankan antrean dan penjadwal

Jalankan perintah berikut dari direktori aplikasi. Pakai terminal terpisah saat uji lokal.

```sh
php artisan queue:work --timeout=35
```

```sh
php artisan schedule:work
```

Penjadwal berjalan setiap 30 menit. Pengingat dihitung dari saat order menjadi **Siap Diambil**. Untuk memeriksa jadwal dan menjalankan pemeriksaan pengingat secara manual, gunakan perintah berikut. Pada instalasi dengan pengiriman aktif, pemeriksaan dapat mengantrekan pesan nyata.

```sh
php artisan schedule:list
php artisan whatsapp:dispatch
```

Pada produksi, jalankan worker dengan pengelola proses. Untuk scheduler, jalankan `php artisan schedule:run` setiap menit melalui cron. Pastikan nilai `retry_after` koneksi antrean lebih besar dari timeout worker.

## Uji teks dan media

1. Buat pelanggan uji dengan nomor WhatsApp milik penguji di lingkungan integrasi. Buat order dengan pengiriman yang telah diizinkan.
2. Buka **Notifikasi WhatsApp**. Cocokkan kode order dengan riwayat pengiriman Fonnte. Pada ponsel penerima, periksa teks, rincian order, dan tautan pelacakan.
3. Untuk uji gambar, aktifkan `FONNTE_ATTACH_QR=true` dan gunakan paket yang mendukung unggahan. Buat order baru. Pindai gambar yang diterima dan cocokkan hasilnya dengan tautan di dalam pesan dan QR pada nota cetak.
4. Lanjutkan order hingga **Siap Diambil** dan periksa pesan penjemputan. Untuk uji pengingat, gunakan konfigurasi durasi lebih pendek pada basis data integrasi dan biarkan order uji tetap belum diambil hingga jadwal berjalan.
5. Setelah pengujian, kembalikan konfigurasi durasi dan nonaktifkan pengiriman untuk lingkungan uji yang tidak dipakai.

## Baca status dan tangani kendala

- **Diterima gateway** berarti Fonnte mengonfirmasi bahwa pesan masuk antrean. Periksa **Message History** pada Fonnte dan ponsel penerima untuk konfirmasi akhir. CuciGo belum menerima konfirmasi pengiriman otomatis dari perangkat penerima. [Status pesan Fonnte](https://docs.fonnte.com/message-status/)
- **Hasil belum diketahui** berarti koneksi terputus, proses berhenti, atau format respons tidak dapat diverifikasi. Cocokkan nomor, waktu, dan kode order pada riwayat Fonnte untuk mencegah pesan ganda. CuciGo tidak mengirim ulang status ini.
- **Gagal** berarti gateway secara eksplisit menolak permintaan. Periksa perangkat, token, kuota, dan nomor. Setelah penyebabnya diperbaiki, gunakan **Kirim ulang** bila tersedia.
- Jika unggahan ditolak secara eksplisit, CuciGo mencoba mengirim teks dengan tautan dan mencatat kendala gambar. Periksa paket media serta lampiran di WhatsApp penerima.
- **Menunggu** dalam waktu lama dapat disebabkan worker berhenti. Periksa worker, koneksi MySQL, dan daftar jadwal. **Dilewati** dapat muncul untuk nomor demo, kontak terhapus, atau pengambilan yang sudah selesai.

Uji otomatis memalsukan permintaan HTTP dan tidak mengirim pesan. Sampai uji dengan perangkat dan token yang sah berhasil, status koneksi produksi perlu diverifikasi.
