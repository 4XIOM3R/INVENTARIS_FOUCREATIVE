# Spesifikasi Revisi Input Klien

## Status Dokumen

Dokumen ini menggantikan rancangan input klien sebelumnya. Alur empat form dan integrasi provisioning sudah tersedia di kode; Apps Script tetap memerlukan deployment dan konfigurasi Google Drive sebelum dipakai di production.

## 1. Tujuan dan Batas Form

Klien mengisi portal Laravel hanya sampai **Form 1–4**, dengan urutan:

1. Profil perusahaan dan brand.
2. Legalitas.
3. Kontak dan akun media sosial.
4. Akun akses dan password.

Setelah keempat form selesai dan lolos validasi server, sistem membuat folder Google Drive khusus untuk klien. Semua materi dan dokumen lanjutan—termasuk product knowledge, FAQ/katalog, aset, kampanye, portofolio, dan dokumen pendukung—dikirim klien langsung ke folder tersebut.

Form 1–4 disimpan di Laravel. Dokumen lanjutan diunggah langsung ke Google Drive, bukan melalui upload Laravel. Password akun yang memang harus dimasukkan tetap disimpan terenkripsi di Laravel dan **tidak dikirim ke Apps Script atau Drive**.

## 2. Aktor

### Klien

- Membuka portal onboarding dengan token unik.
- Melengkapi Form 1–4.
- Menyimpan perubahan dan melihat status kelengkapan.
- Setelah folder siap, membuka link Google Drive dan mengunggah materi/dokumen lainnya.

### Admin

- Membuat identitas klien dan tautan onboarding.
- Melihat data Form 1–4, status kelengkapan, status folder, dan link Drive.
- Mengakses folder Drive untuk meninjau dokumen.
- Mengelola kredensial secara terbatas dan aman.

### Google Apps Script

- Berjalan di bawah akun Google yang dikelola FOUCreative.
- Membuat satu folder Drive per klien setelah Form 1–4 lengkap.
- Memberi akses editor hanya ke email Google klien yang ditentukan.
- Mengembalikan metadata folder ke Laravel.

## 3. Rincian Form Klien

### Form 1 — Profil perusahaan dan brand

Field mengikuti kebutuhan aplikasi saat ini:

- Nama perusahaan/badan usaha.
- Nama brand.
- Tahun berdiri.
- Sejarah singkat.
- Positioning atau keunggulan.
- Target pasar.

### Form 2 — Legalitas

- NIB dan tanggal terbit/pembaruan bila tersedia.
- NPWP.
- Alamat kantor dan alamat workshop.
- Status usaha/investasi bila tersedia.
- Daftar KBLI: kode, judul, status izin, dan lokasi.

Dokumen legal fisik/scan dikirim kemudian melalui folder Google Drive, bukan diunggah pada form ini.

### Form 3 — Kontak dan akun media sosial

#### Kontak utama

- Nomor telepon.
- Nomor WhatsApp Business dan status aktifnya.
- Email sistem dan email yang terdaftar di NIB.
- Email perusahaan tambahan bila diperlukan.
- Website bila tersedia.
- **Email Google untuk akses Drive**. Email ini menjadi akun spesifik yang diberi izin editor pada folder; boleh sama dengan email sistem jika memang akun Google yang digunakan klien.

#### Akun sosial

Per platform, simpan nama akun/halaman, username atau handle, URL, status akun, dan kebutuhan pengelolaan. Platform mengikuti daftar yang disepakati, misalnya Instagram, Facebook Page/Meta, LinkedIn, atau platform lain.

### Form 4 — Akun dan password

Klien hanya memasukkan dua nilai untuk setiap akses:

- Username atau email login.
- Password.

Portal tidak meminta PIC, kode OTP, atau dokumen tambahan di Form 4. Jangan meminta password akun personal jika akses dapat diberikan melalui undangan role/partner resmi. Password yang dikumpulkan disimpan terenkripsi dan hanya diambil admin melalui endpoint terautentikasi tanpa cache.

## 4. Data yang Dipindahkan ke Google Drive

Setelah Form 1–4 lengkap, klien mengirim seluruh materi berikut langsung ke folder Drive:

- Product knowledge, katalog, daftar produk/jasa, spesifikasi, harga, variasi, dan FAQ.
- Logo, brand guideline, foto produk/tim/lokasi, serta aset promosi.
- Dokumen pendukung/legalitas yang perlu diserahkan.
- Materi kampanye, portofolio, penghargaan, dan referensi.
- File lain yang diperlukan untuk pekerjaan klien.

Portal cukup menampilkan tombol buka folder dan instruksi upload. Portal tidak mengunggah atau menyalin dokumen ke Laravel.

**Batas fungsi:** file yang ditambahkan ke Drive tidak otomatis tampil sebagai daftar file di portal. Jika daftar file, kategori, atau status review file perlu ditampilkan di Laravel, perlu integrasi Drive API/sinkronisasi tambahan.

## 5. Alur Pembuatan Folder

1. Klien menyimpan Form 1–4 pada portal.
2. Laravel memvalidasi setiap form dan menandai status kelengkapan server-side.
3. Setelah semua field wajib Form 1–4 lengkap, Laravel memanggil Apps Script dari backend.
4. Apps Script membuat folder di dalam parent folder Drive FOUCreative.
5. Apps Script memberi izin editor kepada email Google klien secara eksplisit.
6. Apps Script mengembalikan `folder_id`, `folder_url`, dan status izin.
7. Laravel menyimpan metadata folder dan menampilkan link setelah provisioning berhasil.
8. Klien membuka Drive dan mengunggah dokumen lanjutan.

Folder hanya dibuat satu kali per klien. Penyimpanan ulang Form 1–4 atau retry tidak boleh membuat folder duplikat. Jika izin gagal, folder tetap direferensikan dan proses dapat mencoba memperbaiki izin pada folder yang sama.

## 6. Kriteria Kelengkapan dan Status

Kelengkapan ditentukan di backend; jangan mengandalkan nilai progress dari browser. Folder belum dibuat hanya karena klien membuka atau menyimpan satu form.

Status yang disarankan:

| Status | Arti |
|---|---|
| `incomplete` | Masih ada field wajib di Form 1–4 |
| `pending` | Form 1–4 lengkap; provisioning folder sedang diproses atau menunggu retry |
| `ready` | Folder ada dan izin email Google klien berhasil |
| `failed` | Provisioning atau pemberian izin gagal; data form tetap tersimpan |

Daftar field wajib dan platform kredensial wajib harus konsisten antara UI, validasi server, dan progress indicator. Minimum pengiriman yang sudah dipakai aplikasi—brand, NIB, NPWP, alamat kantor, nomor WhatsApp Business, dan email sistem—perlu dipertahankan atau diubah secara eksplisit sebelum implementasi.

## 7. Data dan Penyimpanan Target

### Laravel database

Form 1–4 tetap tersimpan di Laravel:

- Profil, legalitas, kontak dan identitas akun sosial.
- Username dan password platform yang diperlukan.
- Status kelengkapan dan metadata Drive.

Data terstruktur berulang seperti KBLI, akun sosial, dan kredensial tetap terikat ke `client_id`.

### Metadata folder Drive

Simpan pada record klien atau tabel integrasi yang berelasi:

- `drive_folder_id`
- `drive_folder_url`
- `drive_access_email`
- `drive_provisioning_status`
- `drive_provisioned_at`
- kode error terakhir yang aman (tanpa secret atau stack trace)

### Google Drive

File klien tinggal di Drive. Laravel menyimpan link/ID folder saja, bukan salinan file. Penghapusan klien di Laravel tidak boleh menghapus folder Drive tanpa kebijakan retensi dan konfirmasi terpisah.

## 8. Keamanan

- Route onboarding tetap memakai verifikasi token klien dan HTTPS.
- Password akun dienkripsi saat tersimpan di Laravel. `APP_KEY` harus dijaga dan tersedia untuk membaca kembali nilai terenkripsi.
- Password tidak di-embed pada HTML awal atau log/PDF. Admin hanya dapat mengambilnya lewat endpoint terautentikasi dengan respons `no-store`.
- Secret/password tidak dimasukkan ke payload Apps Script atau URL.
- Batasi akses password hanya kepada admin yang memerlukannya. Utamakan undangan akses resmi platform daripada berbagi password.
- Apps Script hanya menerima ID klien, nama folder yang aman, dan email Google penerima izin—bukan product knowledge, password, atau token onboarding.
- Secret integrasi hanya berada pada konfigurasi server Laravel dan Script Properties Apps Script.
- Jangan mengatur Drive menjadi “siapa saja dengan link dapat mengedit”; berikan akses klien ke email Google yang ditentukan dan batasi parent folder ke staf berwenang.
- Tentukan prosedur pencabutan izin Drive dan retensi/penghapusan dokumen.

## 9. Status Implementasi

Portal klien sekarang membatasi input ke empat form, menonaktifkan upload dokumen klien melalui Laravel, dan memanggil Apps Script setelah data wajib lengkap. Password tersimpan menggunakan encrypted cast dan tidak disertakan pada HTML awal admin. Migration database harus dijalankan serta Apps Script perlu dideploy dan diberi Script Properties sebelum provisioning folder berjalan.

Perubahan target meliputi:

1. Menjadikan Form 1–4 sebagai batas input klien.
2. Menghentikan upload materi/dokumen lanjutan melalui form Laravel.
3. Membuat folder Drive hanya setelah Form 1–4 lengkap.
4. Menambahkan integrasi server-to-server Laravel–Apps Script beserta idempotensi/retry.
5. Menampilkan status dan link folder pada portal/admin.
6. Menentukan migrasi/retensi data dari modul lama sebelum menghapus field atau tabel.

## 10. Kriteria Penerimaan

1. Form klien berakhir setelah Profil, Legalitas, Kontak/Akun Sosial, dan Akun/Password.
2. Folder Drive baru dibuat setelah semua Form 1–4 lolos validasi backend.
3. Folder tidak terduplikasi akibat autosave, submit ulang, atau retry.
4. Klien hanya melihat link Drive setelah folder dan izin akses siap.
5. Semua dokumen lanjutan diunggah langsung ke folder Drive, tidak melalui Laravel Storage.
6. Password yang dikumpulkan terenkripsi, tersamarkan, dan tidak keluar ke Apps Script/Drive.
7. Jika Apps Script gagal, data Form 1–4 tetap tersimpan dan UI menampilkan status gagal yang dapat dicoba ulang.
8. Link folder dibagikan hanya kepada email Google klien yang ditentukan.
9. Admin dapat melihat status provisioning dan membuka folder Drive.
