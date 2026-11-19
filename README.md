# Priangan Kilat Express (PKE)

Sistem pencatatan dan pelacakan paket buat ekspedisi Pak Dedi. UKK RPL 2026/2027, Soal 2 Varian B (Ekspedisi), SMKN 1 Katapang x PT Niaga Expert Teknologi.

## 1. Ini aplikasi apa?

Pak Dedi punya ekspedisi kecil dengan satu hub di Bandung Raya, dan semuanya masih dicatat di buku. Akibatnya ongkir bisa beda-beda tergantung adminnya, nomor resi pernah kembar, posisi paket baru ketahuan setelah telepon kurir, dan uang COD ga ada yang nyatat siapa yang sudah setor.

Aplikasi ini menggantikan buku itu. Yang pakai ada empat:

- **Admin** (petugas loket): input paket, ubah status, tugaskan kurir, catat setoran COD, kelola data pelanggan dan kurir.
- **Manajer** (Pak Dedi): atur tarif dan baca laporan.
- **Kurir**: pakai APK di HP buat lapor paket terkirim atau gagal, dan lihat COD yang belum disetor.
- **Pelanggan umum**: cukup buka halaman cek resi, ga perlu login.

Alurnya: Admin input paket, ongkir dan nomor resi keluar otomatis, zona diambil dari layanan Pusat Wilayah. Status paket jalan berurutan: Diterima, Transit, Dikirim (pas ditugaskan ke kurir), lalu Terkirim. Kalau kurir gagal ketemu penerima, paket boleh dikirim ulang, tapi maksimal gagal 2 kali. Habis itu harus Retur. Semua perubahan status tercatat (kapan, siapa, catatannya apa).

## 2. Teknologi yang dipakai

| Bagian | Pakai apa | Kenapa |
|---|---|---|
| Server + web desktop | PHP 8.3, Laravel 13, Blade | Satu proyek buat web dan REST API, validasi dan hak akses sudah bawaan |
| Tampilan | Tailwind CSS 4, Alpine.js, Chart.js, Lucide (lewat Vite) | Ringan, ga perlu framework frontend terpisah |
| Database | MySQL 8 (minimal 8.0.16, karena pakai CHECK constraint) | Relasional, ada foreign key dan locking buat nomor resi dan batas muatan kurir |
| Login | Web: session. APK: token Sanctum | Admin/Manajer pakai session, kurir pakai token lewat API |
| APK Kurir | Ionic 9 + Angular 22 + Capacitor 8 (minSdk 24, jadi jalan di Android 8.0 ke atas) | Aplikasi sendiri yang ngambil data dari server lewat REST API |
| Test | PHPUnit | Aturan bisnis dites otomatis |

Soal APK: antarmukanya dibundel di dalam APK dan semua data diambil lewat REST API server (`/api/v1`), bukan WebView yang membuka halaman web. Server pakai HTTP biasa buat tes lokal, makanya APK mengizinkan cleartext traffic.
Web dibuat buat layar desktop, sesuai ketentuan soal.

## 3. Cara menjalankan server

Langkah ini dibuat buat **[ISI: Windows (XAMPP/Laragon) atau Linux]**. Butuh PHP 8.3+, Composer, Node.js 20+, dan MySQL 8.

```bash
# 1. Ambil kode dan pasang dependensi
git clone <URL-REPO> pke && cd pke
composer install
npm install && npm run build      # folder public/build ga ikut repo, jadi harus build

# 2. Konfigurasi
cp .env.example .env              # Windows: copy .env.example .env
php artisan key:generate
```

Buka `.env`, isi bagian ini:

```env
DB_DATABASE=ukk_ekspedisi         # bikin dulu database kosong dengan nama ini
DB_USERNAME=root
DB_PASSWORD=

PUSAT_WILAYAH_URL=<alamat layanan dari panitia>
PUSAT_WILAYAH_API_KEY=<API key dari panitia>
PUSAT_WILAYAH_TIMEOUT=5
```

```bash
# 3. Database (urutannya penting!)
php artisan migrate                              # bikin tabel
php artisan db:seed                              # akun Admin & Manajer + tarif zona
php artisan import:data-awal                     # impor 3 CSV dari klien
php artisan db:seed --class=KurirAkunSeeder      # password sementara buat kurir hasil impor
php artisan db:seed --class=DemoSeeder           # data demo: KUR-02 bawa 20 paket Dikirim

# 4. Jalankan server (0.0.0.0 biar bisa diakses dari HP)
php artisan serve --host=0.0.0.0 --port=8000
```

Web bisa dibuka di `http://localhost:8000`, dan cek resi publik di `/cek-resi`.

Beberapa catatan:
- `import:data-awal` aman dijalankan ulang, datanya ga dobel. Impor juga bisa lewat menu **Impor Data** di web (login sebagai Admin).
- Mau tes fallback Pusat Wilayah? Ubah `PUSAT_WILAYAH_URL` atau `PUSAT_WILAYAH_API_KEY` jadi salah, lalu `php artisan config:clear`. Input paket tetap jalan, tinggal pilih zona manual.
- Mau jalanin test? Bikin database `ukk_ekspedisi_test`, lalu `php artisan test`.

## 4. Cara pasang APK

1. Salin file APK dari folder `/apk` (`pke-kurir.apk`) ke HP Android 8.0 ke atas, lalu pasang. Izinkan "pasang dari sumber tidak dikenal" kalau diminta.
2. Pastikan HP dan komputer server ada di **Wi-Fi yang sama**, dan server jalan dengan `--host=0.0.0.0`. Kalau perlu, buka port 8000 di firewall.
3. Cek IP komputer server (`ipconfig` di Windows, `ip a` di Linux), misalnya `192.168.1.10`.
4. Buka aplikasinya. Di layar login, isi **Alamat server** dengan `http://192.168.1.10:8000`. Jangan `localhost`, karena di HP itu artinya HP-nya sendiri. Kalau pakai emulator, pakai `http://10.0.2.2:8000`. Alamat ini tersimpan dan bisa diubah lagi di layar Profil.

Kalau mau build ulang APK (kode APK ada di `apk/mobile`):

```bash
cd apk/mobile
npm install
npm run build
npx cap sync android
# buka folder apk/mobile/android di Android Studio: Build > Build APK(s)
# atau: cd android && ./gradlew assembleDebug
# hasilnya (android/app/build/outputs/apk/debug/app-debug.apk) disalin ke apk/pke-kurir.apk
```

## 5. Akun buat tes

| Peran | Username / Kode | Password | Catatan |
|---|---|---|---|
| Admin | `admin.rina` | `Admin12345` | Login di web |
| Manajer | `manajer.dedi` | `Manajer12345` | Login di web |
| Kurir (APK) | `KUR-01` sampai `KUR-08` | `Kurir#2026` (sementara) | Wajib ganti password pas login pertama. **`KUR-02` itu kurir demo, sudah bawa 20 paket Dikirim** |
| Publik | - | - | `/cek-resi`, tanpa login |

Password ini cuma buat tes. Kalau Admin reset akun kurir, passwordnya jadi sementara lagi.

## 6. Letak berkas

| Isi | Lokasi |
|---|---|
| Migrasi | `database/migrations/` |
| CSV data awal dari klien | `database/data-awal/` |
| Kode impor data awal | `app/Services/ImporDataAwalService.php`, perintah di `app/Console/Commands/ImporDataAwal.php` |
| Seeder akun staf + tarif | `database/seeders/StafSeeder.php`, `TarifZonaSeeder.php` |
| Seeder password sementara kurir | `database/seeders/KurirAkunSeeder.php` |
| **Seeder data demo** | `database/seeders/DemoSeeder.php`, jalankan: `php artisan db:seed --class=DemoSeeder` |
| Logika bisnis | `app/Services/` |
| REST API kurir | `routes/api.php`, `app/Http/Controllers/Api/` |
| Kode APK | `apk/mobile/` |
| File APK siap pasang | `/apk` |
| ERD dan UML (state diagram status paket) | `docs/erd/`, `docs/uml/` |

Seeder demo cuma nyiapin satu keadaan: kurir **KUR-02** bawa tepat 20 paket berstatus Dikirim (4 dari data CSV + 16 paket demo, penerimanya bernama "Penerima Demo NN"). Dia ga menghapus data impor, ga bikin paket Terkirim atau Gagal, dan aman dijalankan berulang (jumlahnya tetap 20).

## 7. Keputusan yang saya ambil

### Hal yang diserahkan klien ke saya

| Soal apa | Keputusan saya |
|---|---|
| **Format telepon** | Boleh `08...`, `62...`, `+62...`, boleh ada spasi, `-`, atau kurung. Semuanya disamakan jadi `08xxxxxxxxxx` (10 sampai 13 digit). Ditolak dengan pesan jelas kalau ada huruf, kurang dari 10 digit, kepanjangan, atau formatnya aneh. Berlaku buat pelanggan, penerima, dan kurir, baik input manual maupun impor |
| **Cara nyimpen harga** | Pas paket diinput, saya simpan tarif per kg, ongkir, biaya COD, dan berat tagih langsung di tabel `paket`. Jadi kalau Manajer ubah tarif, struk lama dan laporan pendapatan tetap pakai angka waktu itu. Setiap perubahan tarif juga dicatat di tabel `tarif_riwayat` (zona, tarif lama, tarif baru, siapa, kapan) |
| **Pembulatan** | Berat dibulatkan ke atas per kg, minimal 1 kg. Express = ongkir x 1,5 dibulatkan ke atas. Biaya COD 2% dibulatkan ke atas, minimal Rp2.000 |
| **Zona manual** | Kalau Pusat Wilayah mati, API key ditolak, atau kotanya ga dikenal (`"zona": null`), form minta Admin pilih zona 1/2/3, dan paketnya ditandai "zona manual" |
| **Nomor telepon di cek resi** | 7 digit awal tampil, sisanya bintang (contoh `0812789****`). Disamarkan di server, jadi browser ga pernah nerima nomor lengkap |
| **Kode dan akun kurir** | Kode otomatis `KUR-NN`. Admin bikin akun dengan password sementara (minimal 8 karakter). Selama password belum diganti, API kurir nolak semua endpoint kecuali ganti password |
| **Kurir nonaktif** | ga bisa dinonaktifkan kalau masih bawa paket Dikirim. Begitu nonaktif, semua token APK-nya dicabut. Data, riwayat, dan rekap COD-nya tetap ada |
| **Catatan riwayat penugasan** | Sengaja ga nyebut nama atau kode kurir, karena catatan riwayat tampil di cek resi publik |
| **Periode laporan** | Bawaannya tanggal 1 bulan ini sampai hari ini, bisa diubah lewat filter. Rekap COD ga dibatasi periode |
| **Hak akses** | Dijaga di server: middleware peran di rute web, dan peran kurir + Policy di REST API. Jadi buka halaman lewat alamat langsung pun tetap kena 403 kalau ga berhak |

### Cara saya ngatasin data CSV yang berantakan

| Masalahnya | Penanganannya |
|---|---|
| Format telepon beda-beda | Disamakan jadi `08...`. Semua nomor di ketiga CSV berhasil diimpor |
| Nama huruf besar/kecil acak | Dirapikan jadi Title Case (`RINA SANTOSO` jadi `Rina Santoso`), spasi dobel dibuang |
| Nomor resi muncul dua kali | Baris pertama dipakai, sisanya dilewati (ada 3 resi ganda di data klien). Impor ulang juga ga bikin dobel |
| Paket ga ada beratnya | Tetap disimpan, ditandai `perlu_verifikasi`, berat dan ongkir dikosongkan (ga ngarang angka). Admin bisa melengkapi berat lewat tombol **Lengkapi berat** di detail paket; ongkir dihitung dengan tarif saat paket dicatat |
| Tanggal masuk | Diambil dari kolom `tanggal_terima` |
| Zona paket lama | Ditanya ke Pusat Wilayah. Kalau ga ada jawaban, dipakai tabel cadangan kota di kode, dan paketnya ditandai "zona manual" |
| Paket Diterima/Transit yang ada kode kurirnya | Kode kurirnya diabaikan (paket di status itu memang belum boleh punya kurir) |
| Paket Retur | `jumlah_gagal_kirim` diisi 2, karena Retur cuma sah setelah gagal dua kali |
| COD paket lama yang Terkirim | Dianggap sudah disetor, sesuai aturan klien |
| Riwayat paket lama | Dibuat satu entri "Impor data awal" tanpa pelaku |

## 8. Lembar self-check

"Ya" artinya sudah saya coba sendiri lewat langkah uji di kolom kanan. Login Admin: `admin.rina`, Manajer: `manajer.dedi`.

| No | Butir | Klaim | Cara ngujinya |
|---|---|---|---|
| 1 | Input paket, resi otomatis, unik, reset harian; telepon divalidasi | Ya | Admin > Paket > Tambah, simpan: resi `PKE-YYMMDD-0001`, paket berikutnya `0002`. Isi telepon `0812abc` atau `0812345`: ditolak dengan pesan |
| 2 | Ongkir otomatis (bulat ke atas, min 1 kg), Express +50%; ongkir lama ga berubah kalau tarif diubah (butir inti) | Ya | Paket 0,4 kg Zona 1 Reguler = Rp8.000; 1,2 kg = Rp16.000; Express 1 kg = Rp12.000. Login Manajer, ubah tarif Zona 1, lalu cek struk/detail paket lama dan laporan: angkanya tetap |
| 3 | Status berjenjang, loncat ditolak, Terkirim dan Retur final (butir inti) | Ya | Paket Diterima cuma punya tombol "Transit". Coba langsung Retur atau tugaskan paket Diterima: ditolak. Paket Terkirim/Retur ga bisa diubah lagi |
| 4 | Riwayat tiap perubahan status (waktu, pelaku, catatan) | Ya | Buka detail paket, semua perubahan muncul lengkap |
| 5 | Gagal kirim maksimal 2 kali; setelah gagal kedua, kirim ulang ditolak, hanya Retur oleh Admin | Ya | Di APK, Gagal Kirim (catatan wajib). Admin tugaskan ulang, Gagal Kirim lagi. Tugaskan ulang ditolak, tinggal tombol Retur. Retur sebelum gagal 2 kali juga ditolak |
| 6 | Penugasan jadi Dikirim, maksimal 20 paket Dikirim per kurir; kurir nonaktif ga bisa ditugaskan | Ya | Admin > Penugasan, pilih paket Transit dan kurir. Tugaskan ke KUR-02 (sudah 20): ditolak. Kurir nonaktif ditolak |
| 7 | Cek resi publik tanpa login, telepon disamarkan di server | Ya | Buka `/cek-resi` tanpa login. Telepon tampil `0812789****`; cek source/respons, ga ada nomor lengkap, alamat, COD, pengirim, atau nama petugas |
| 8 | Biaya COD 2% (min Rp2.000) dibayar pengirim; setoran dicatat Admin (COD Terkirim saja, ga bisa dua kali); rekap COD per kurir | Ya | Paket COD Rp50.000: biaya COD Rp2.000, masuk total bayar di loket. Setelah Terkirim, Admin > COD > Setor: berhasil. Setor lagi: ditolak. Rekap per kurir ada di Laporan (Manajer) |
| 9 | Laporan pengiriman dan pendapatan per zona per periode; hak akses tarif, laporan, data pelanggan/kurir | Ya | Manajer > Laporan, ganti periode. Login Admin lalu buka `/laporan` atau ubah tarif lewat URL langsung: 403. Manajer buka form tambah/ubah pelanggan atau kurir: 403 |
| 10 | Impor CSV: resi ganda jadi satu, tanpa berat "perlu verifikasi", telepon dirapikan | Ya | `php artisan import:data-awal`: 63 baris paket dibaca, 60 disimpan, 3 resi ganda, 5 perlu verifikasi. Cek daftar paket dan pelanggan |
| 11 | Integrasi Pusat Wilayah (API key), fallback zona manual | Ya | Kota dikenal: zona terisi sendiri. Kota ga dikenal, atau URL/API key di `.env` dibuat salah: form minta zona manual dan paket ditandai "zona manual" |
| 12 | Akun kurir lengkap (APK) | Ya | Admin bikin akun kurir dengan password sementara. Login di APK: diminta ganti password (min 8 karakter). Ganti password dan logout dari Profil. Admin reset: login berikutnya wajib ganti lagi |
| 13 | Kurir (APK) lihat paket Dikirim miliknya, ubah ke Terkirim/Gagal Kirim dengan catatan; paket kurir lain ga bisa dibuka/diubah | Ya | Login `KUR-02`: daftar paket Dikirim. Tandai Terkirim. Gagal Kirim tanpa catatan ditolak. Buka paket kurir lain lewat API: 403 |
| 14 | Kurir (APK) lihat paket COD Terkirim miliknya dan total COD belum disetor | Ya | Tab COD di APK nunjukin paket COD Terkirim dan total belum disetor, yang turun setelah Admin catat setoran |

### Fitur opsional

| No | Fitur | Dikerjakan | Keterangan |
|---|---|---|---|
| O1 | Berat volumetrik (P x L x T / 6000) | Ya | Isi panjang, lebar, tinggi di form paket; berat tagih pakai yang lebih besar antara aktual dan volumetrik |
| O2 | Asuransi 0,5% dari nilai barang | Ya | Centang asuransi + isi nilai barang di form paket. Biaya masuk total bayar loket, tampil di struk/detail, dan ikut dihitung sebagai pendapatan per zona di laporan dan dashboard Manajer |
| O3 | Laporan performa kurir | Ya | Manajer > Laporan > Performa Kurir (persen Terkirim dan Gagal per kurir, per periode) |
| O4 | Penanda paket tertahan lebih dari 3 hari di Transit | Ya | Ada penanda di daftar paket, filter "tertahan", dan kartu di dashboard Admin |
| O5 | Reset password lewat email (Mailpit) | Tidak | Belum dikerjakan |

## 9. Yang belum beres / keterbatasan

- **O5** (reset password lewat email) ga dikerjakan. Reset password kurir cuma lewat Admin.
- Melengkapi berat paket lama (lewat tombol **Lengkapi berat**) ga dicatat di riwayat status, karena itu bukan perubahan status dan riwayat tampil di cek resi publik. Efeknya, ongkir paket itu terisi dan ikut masuk laporan pendapatan.
- Server dan APK memakai HTTP biasa (tanpa HTTPS), buat keperluan tes lokal.

## 10. Referensi dan bantuan

- Dokumentasi resmi Laravel, Sanctum, Tailwind, Alpine.js, Chart.js, Ionic, Angular, dan Capacitor.
- AI (Claude dan ChatGPT) dipakai buat: jelasin konsep, bantu debugging, saranin kode dari semua bagian. Yang saya ubah atau periksa dari hasilnya: ubah beberapa logika dan periksa dari setiap saran atau konsep biar ngerti

