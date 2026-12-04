# Menyiapkan dan menguji QR Code

## Satu tautan untuk tiap order

Saat order disimpan, CuciGo membuat 32 byte acak secara kriptografis, mengodekannya menjadi 64 karakter heksadesimal, dan menyimpannya dengan batasan unik di MySQL. Kode order adalah pengenal yang dapat dibacakan petugas. Token digunakan pada tautan pelacakan.

```text
https://laundry.example.com/track/{tracking_token}
```

CuciGo membentuk tautan menggunakan `APP_URL`. Endroid QR Code membuat gambar secara lokal dengan ruang putih di tepinya agar dapat dipindai setelah dicetak. Nota, label, dan notifikasi WhatsApp menggunakan tautan yang sama. Cetak ulang menggunakan token yang sudah disimpan. Label dirancang untuk ukuran 60 × 40 mm dan dapat dicetak dengan pilihan **Ukuran A4**.

Tetapkan `APP_URL` ke domain HTTPS stabil sebelum membuat order nyata atau membagikan QR permanen. `localhost` selalu menunjuk perangkat yang sedang digunakan. Nama domain Laragon seperti `cucigo.test` biasanya hanya dikenali oleh komputer pengembang. Alamat jaringan internal umumnya hanya dapat diakses dari jaringan yang sama. Gunakan domain uji HTTPS yang diizinkan untuk pemindaian lintas perangkat.

## Apa yang dibuka oleh tautan

| Sesi di browser yang membuka tautan | Hasil |
| --- | --- |
| Pelanggan atau tamu | Halaman pelacakan dengan kode order, nama tersamar, layanan, status, dan estimasi serta linimasa. |
| Administrator aktif | Detail order operasional dengan tindakan sesuai status order. |
| Pemilik aktif | Detail order dalam tampilan baca saja. |
| Token yang tidak dikenali | Pesan order tidak ditemukan. |

Sesi yang sudah masuk menentukan hak untuk halaman internal. Saat memakai kamera bawaan ponsel, administrator perlu sudah masuk di browser yang dipakai kamera untuk membuka hasil pindai. Tautan yang diteruskan ke pelanggan tetap menampilkan halaman pelacakan pada browser tanpa sesi.

## Pemindaian dengan laptop

1. Masuk sebagai admin dan buka **Scan QR** di dashboard.
2. Pilih **Aktifkan kamera**, izinkan akses kamera, lalu pilih perangkat bila tersedia beberapa kamera.
3. Arahkan QR dari nota atau label ke tengah bingkai. Pastikan ruang putih di tepi QR terlihat, kode dalam fokus, dan cahaya cukup.
4. Setelah detail order muncul, cocokkan kode order dengan nota. Untuk berhenti sebelum pemindaian selesai, gunakan **Tutup kamera**.
5. Bila kamera tidak bisa digunakan, isi **Kode order** dan pilih **Cari order**.

Browser memerlukan konteks aman untuk akses kamera, biasanya HTTPS atau loopback lokal yang dipercaya browser. Untuk kamera dari jaringan atau perangkat lain, gunakan HTTPS. [Persyaratan akses kamera browser](https://developer.mozilla.org/en-US/docs/Web/API/MediaDevices/getUserMedia#security)

## Pemindaian dengan ponsel

- Pelanggan dapat mengarahkan kamera bawaan ponsel ke QR tercetak lalu membuka tautan yang muncul.
- Administrator dapat membuka **Scan QR** dari CuciGo melalui HTTPS, mengizinkan kamera, dan memilih kamera belakang. Alternatifnya, gunakan kamera bawaan dengan browser yang memiliki sesi admin aktif.
- Pemilik dapat membuka QR yang sama melalui kamera bawaan atau tautan selama browser memiliki sesi pemilik aktif.

## Uji satu order untuk tiga peran

1. Buat satu order uji, lalu buka nota dan dua pilihan cetak label. Pindai masing-masing dan periksa bahwa seluruhnya mengarah ke URL yang sama.
2. Buka URL tersebut pada browser tanpa sesi. Periksa kode order, nama tersamar, status, linimasa, dan estimasi.
3. Buka URL itu pada sesi admin, lalu pada sesi pemilik terpisah. Cocokkan kode order dan verifikasi hak tindakan sesuai peran.
4. Pada sesi admin, pindai ulang melalui **Scan QR**, cek pencarian kode manual, dan bandingkan status serta pembayaran dengan kondisi sebelum pemindaian. Pemindaian hanya melakukan pembacaan.
5. Jalankan cetak percobaan pada ukuran yang dituju. Pilih skala 100% jika driver mencetak label 60 × 40 mm, lalu pindai dari hasil cetaknya.
