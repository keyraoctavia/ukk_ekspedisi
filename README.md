# Priangan Kilat Express (PKE)

UKK RPL 2026/2027, Soal 2 Varian B (Ekspedisi), SMKN 1 Katapang x PT Niaga Expert Teknologi.

## 1. Ringkasan

Sistem pencatatan dan pelacakan paket buat ekspedisi Pak Dedi, yang tadinya masih pakai buku. Penggunanya: **Admin** (input paket, ubah status, tugaskan kurir, setoran COD, kelola pelanggan dan kurir), **Manajer** (atur tarif, baca laporan), **Kurir** (APK: lapor terkirim atau gagal, lihat COD belum disetor), dan **pelanggan umum** (cek resi tanpa login). Masalah utamanya: ongkir beda-beda tiap admin, resi pernah kembar, posisi paket susah dilacak, dan setoran COD ga tercatat. Alurnya: paket diinput (ongkir, resi, dan zona dari Pusat Wilayah terhitung otomatis), lalu status jalan Diterima, Transit, Dikirim (saat ditugaskan ke kurir), Terkirim. Gagal kirim maksimal 2 kali, setelah itu Retur. Setiap perubahan status tercatat (waktu, pelaku, catatan).

## 2. Teknologi

- **Server + web desktop:** PHP 8.3, Laravel 13, Blade, Tailwind CSS 4, Alpine.js, Chart.js (lewat Vite). Satu proyek buat web dan REST API, validasi dan hak akses sudah bawaan.
- **Database:** MySQL 8 (minimal 8.0.16, karena pakai CHECK constraint, foreign key, dan locking).
- **Login:** web pakai session, APK pakai token Sanctum.
- **APK Kurir:** Ionic 9 + Angular 22 + Capacitor 8 (minSdk 24, jalan di Android 8.0 ke atas). Antarmukanya dibundel di APK dan datanya diambil lewat REST API `/api/v1`, bukan WebView. Server pakai HTTP biasa buat tes lokal.
- **Reset password lewat email (O5):** Laravel Mail lewat SMTP ke **Mailpit**, server email tiruan lokal (bukan layanan email sungguhan).
- **Test:** PHPUnit. Dikerjakan di Windows + Laragon.

## 3. Cara menjalankan server (Windows + Laragon)

Butuh **Laragon Full** (sudah ada PHP 8.3+, MySQL 8, Node.js 20+, Composer, Git). Buka Laragon, klik **Start All**, lalu jalankan semua perintah di **Terminal Laragon**:

```bat
cd C:\laragon\www
git clone <URL-REPO> pke
cd pke
composer install
npm install
npm run build
copy .env.example .env
php artisan key:generate
mysql -u root -e "CREATE DATABASE ukk_ekspedisi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
notepad .env
```

Di `.env` isi `DB_DATABASE=ukk_ekspedisi`, `DB_USERNAME=root`, `DB_PASSWORD=` (kosong), serta `PUSAT_WILAYAH_URL` dan `PUSAT_WILAYAH_API_KEY` dari panitia. Lanjut (urutannya penting):

```bat
php artisan migrate
php artisan db:seed
php artisan import:data-awal
php artisan db:seed --class=KurirAkunSeeder
php artisan db:seed --class=DemoSeeder
php artisan serve --host=0.0.0.0 --port=8000
```

**Mailpit (buat fitur lupa password, O5).** Download `mailpit-windows-amd64.zip` dari github.com/axllent/mailpit/releases, ekstrak (misalnya ke `C:\mailpit`), lalu jalankan `mailpit.exe` dan biarkan terbuka. Kotak masuk email tiruan ada di `http://localhost:8025` (SMTP di port 1025). Di `.env` isi:

```env
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_FROM_ADDRESS="no-reply@pke.local"
```

Lalu `php artisan config:clear`. Fitur lain ga butuh Mailpit.

Web: `http://localhost:8000` (cek resi di `/cek-resi`). Biar HP bisa nyambung, izinkan `php.exe` di firewall (**Private networks**) pas Windows nanya. Kalau ga muncul, jalankan di PowerShell (Administrator): `New-NetFirewallRule -DisplayName "PKE 8000" -Direction Inbound -LocalPort 8000 -Protocol TCP -Action Allow`. IP laptop dilihat lewat `ipconfig` (IPv4 Address Wi-Fi).

Catatan: `import:data-awal` aman diulang (ga dobel). Tes fallback Pusat Wilayah: ubah URL atau API key di `.env` jadi salah, lalu `php artisan config:clear`. Jalanin test: bikin database `ukk_ekspedisi_test`, lalu `php artisan test`.

## 4. Cara pasang APK

1. Kirim `apk\kurir-pke.apk` ke HP (Android 8.0+), lalu pasang (izinkan sumber tidak dikenal kalau diminta).
2. HP dan laptop harus satu Wi-Fi, server jalan dengan `--host=0.0.0.0`.
3. Di layar login isi **Alamat server** `http://IP-LAPTOP:8000` (misalnya `http://192.168.1.10:8000`), jangan `localhost`. Emulator pakai `http://10.0.2.2:8000`. Alamat bisa diubah lagi di layar Profil.

**Build ulang APK** (butuh Android Studio, kode di folder `mobile`):

```powershell
cd mobile
npm install
npm run build
npx cap sync android
```

Lalu buka `mobile\android` di Android Studio dan pilih **Build > Build APK(s)**. Salin hasilnya dari folder utama proyek: `Copy-Item mobile\android\app\build\outputs\apk\debug\app-debug.apk apk\kurir-pke.apk -Force`.

## 5. Akun uji

| Peran | Username / Kode | Password |
|---|---|---|
| Admin | `admin.rina` | `Admin12345` |
| Manajer | `manajer.dedi` | `Manajer12345` |
| Kurir (APK) | `KUR-01` sampai `KUR-08` | `Kurir#2026` (sementara, wajib ganti saat login pertama) |

Kurir demo: **KUR-02** (sudah bawa 20 paket Dikirim).

## 6. Letak berkas

- Migrasi: `database/migrations/`. CSV klien: `database/data-awal/`.
- Impor data awal: `app/Services/ImporDataAwalService.php` (perintah `php artisan import:data-awal`).
- Seeder: `database/seeders/`. **Seeder demo:** `DemoSeeder.php`, jalankan `php artisan db:seed --class=DemoSeeder`. Dia nyiapin KUR-02 dengan tepat 20 paket Dikirim (4 dari CSV + 16 paket demo), ga menghapus data impor, dan aman diulang.
- Logika bisnis: `app/Services/`. REST API kurir: `routes/api.php`.
- O5 (lupa password lewat email): `app/Services/ResetPasswordService.php`, `app/Http/Controllers/Api/LupaPasswordController.php`, `app/Mail/KodeResetPassword.php`, migrasi `database/migrations/*_tambah_email_dan_reset_password_ke_users.php`, layar APK `mobile/src/app/pages/lupa-password/`.
- Kode APK: `mobile/`. File APK: `apk/kurir-pke.apk`. ERD dan UML: `docs/erd/`, `docs/uml/`.

## 7. Keputusan saya

- **Telepon:** boleh `08...`, `62...`, `+62...` (spasi, `-`, dan kurung dibuang), disamakan jadi `08xxxxxxxxxx` (10 sampai 13 digit). Ditolak dengan pesan jelas kalau ada huruf, kurang dari 10 digit, atau formatnya aneh. Berlaku di pelanggan, penerima, kurir, dan impor.
- **Harga:** ongkir, tarif per kg, dan biaya COD disimpan di tabel `paket` saat diinput, jadi perubahan tarif ga mengubah paket lama dan laporan. Perubahan tarif dicatat di `tarif_riwayat`.
- **Pembulatan:** berat ke atas per kg (minimal 1 kg), Express dikali 1,5 dibulatkan ke atas, biaya COD 2% dibulatkan ke atas (minimal Rp2.000).
- **Zona manual:** kalau Pusat Wilayah mati, API key ditolak, atau kota ga dikenal, Admin pilih zona sendiri dan paket ditandai "zona manual".
- **Cek resi:** telepon tampil 7 digit awal lalu bintang (`0812789****`), disamarkan di server. Catatan riwayat penugasan sengaja ga memuat nama kurir.
- **Kurir:** kode otomatis `KUR-NN`. Selama password sementara belum diganti, API kurir menolak endpoint lain. Kurir nonaktif ga bisa ditugaskan, tokennya dicabut, dan datanya tetap ada.
- **Reset password lewat email (O5):** kurir minta kode lewat **Lupa password** di layar login APK, server mengirim kode 6 angka ke email akun (masuk di Mailpit). Kode berlaku 15 menit, sekali pakai, hangus kalau salah 5 kali, dan yang disimpan cuma hash-nya. Respons permintaan kode selalu sama supaya kode kurir ga bisa ditebak. Email boleh kosong (diisi Admin di form kurir atau kurir sendiri di Profil APK), dan akun tanpa email tetap bisa login dan direset Admin.
- **Laporan:** periode bawaan tanggal 1 bulan ini sampai hari ini. Rekap COD ga dibatasi periode.
- **Data CSV berantakan:** telepon disamakan, nama dirapikan (Title Case), resi ganda diambil baris pertama (ada 3), paket tanpa berat disimpan dan ditandai `perlu_verifikasi`, tanggal masuk dari `tanggal_terima`, zona dari Pusat Wilayah (cadangan: tabel kota, ditandai zona manual), COD historis Terkirim dianggap sudah disetor, paket Retur diberi gagal 2.
- **Verifikasi paket tanpa berat:** Admin klik **Verifikasi**, isi berat. Sistem menghitung ulang zona (Pusat Wilayah, lalu zona pilihan Admin, lalu zona tersimpan), berat tagih, dan ongkir, lalu menghapus tanda. Zona sama memakai tarif saat paket dicatat, zona berubah memakai tarif zona saat ini. Ga dicatat di riwayat status karena riwayat tampil di cek resi publik.
- **Tambahan di luar soal (aturan ga berubah):** tanda "Pernah gagal N kali kirim" di Admin dan APK, tombol "+ Pelanggan baru" di form paket, filter kurir menurut zona di penugasan, pagination biru-putih.

## 8. Lembar self-check

| No | Butir | Klaim | Cara uji singkat |
|---|---|---|---|
| 1 | Input paket, resi otomatis, unik, reset harian, telepon divalidasi | Ya | Tambah dua paket: `PKE-YYMMDD-0001` lalu `0002`. Telepon `0812abc` ditolak |
| 2 | Ongkir otomatis, Express +50%, ongkir lama tetap (inti) | Ya | 0,4 kg Zona 1 = Rp8.000; 1,2 kg = Rp16.000; Express 1 kg = Rp12.000. Ubah tarif sebagai Manajer, paket lama tetap |
| 3 | Status berjenjang, loncat ditolak, final (inti) | Ya | Coba langsung Retur atau tugaskan paket Diterima: ditolak |
| 4 | Riwayat status | Ya | Detail paket menampilkan waktu, pelaku, catatan |
| 5 | Gagal kirim maksimal 2 kali | Ya | Gagal dua kali di APK: kirim ulang ditolak, hanya Retur |
| 6 | Penugasan, batas 20, kurir nonaktif | Ya | Tugaskan ke KUR-02 (sudah 20): ditolak. Kurir nonaktif ditolak |
| 7 | Cek resi publik, telepon disamarkan | Ya | `/cek-resi` tanpa login, cek source: nomor sudah bintang |
| 8 | COD 2%, setoran, rekap per kurir | Ya | COD Rp50.000 = biaya Rp2.000. Setor sekali berhasil, dua kali ditolak. Rekap di Laporan |
| 9 | Laporan, hak akses | Ya | Admin buka `/laporan` atau ubah tarif: 403. Manajer ubah pelanggan/kurir: 403 |
| 10 | Impor CSV | Ya | `import:data-awal`: 3 resi ganda jadi satu, 5 paket "perlu verifikasi", telepon rapi |
| 11 | Pusat Wilayah + fallback | Ya | URL/API key salah: form minta zona manual |
| 12 | Akun kurir lengkap (APK) | Ya | Admin buat akun, kurir wajib ganti password, Admin reset, logout |
| 13 | Kurir ubah status (APK) | Ya | Terkirim/Gagal Kirim (catatan wajib), paket kurir lain 403 |
| 14 | COD kurir (APK) | Ya | Tab COD: paket COD Terkirim dan total belum disetor |

**Opsional:** O1 berat volumetrik (Ya), O2 asuransi 0,5% (Ya, ikut pendapatan per zona), O3 performa kurir (Ya), O4 penanda tertahan di Transit (Ya), O5 reset password lewat email dengan Mailpit (Ya). Uji: isi email kurir (form kurir di web atau Profil di APK), tekan **Lupa password** di login APK, kode 6 angka masuk di `http://localhost:8025`, isi kode dan password baru, lalu login.

## 9. Belum beres / keterbatasan

- Email reset password cuma terkirim kalau Mailpit jalan. Kalau ga jalan, permintaan tetap dijawab sama (sengaja) tapi emailnya ga masuk. Reset lewat Admin tetap bisa.
- Server dan APK pakai HTTP biasa (tanpa HTTPS), buat tes lokal.

## 10. Referensi dan bantuan

- Dokumentasi resmi Laravel, Sanctum, Tailwind, Alpine.js, Chart.js, Ionic, Angular, dan Capacitor.
- AI (Claude dan ChatGPT) dipakai buat: jelasin konsep,buat dokumentasi, bantu debugging, saranin kode dari semua bagian. Yang saya ubah atau periksa dari hasilnya: ubah beberapa logika dan periksa dari setiap saran atau konsep biar ngerti, kemudian tambah beberapa alur akses cepat di fitur input paket(button tambah pelanggan), filter pengiriman zona kurir dan tambah tandai paket gagal 1-2x kirim ketika pengiriman ulang paket.
