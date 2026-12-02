# Arsitektur Target Inventaris FOUCreative

## 1. Ringkasan dan Status

Arsitektur target membatasi form onboarding klien sampai empat form:

1. Profil perusahaan dan brand.
2. Legalitas.
3. Kontak dan akun media sosial.
4. Akun akses dan password.

Setelah **semua Form 1–4 lengkap dan lolos validasi server**, Laravel meminta Google Apps Script membuat folder khusus klien pada Google Drive. Klien kemudian mengirim seluruh materi dan dokumen lanjutan—termasuk product knowledge, katalog, aset, kampanye, portofolio, dan dokumen pendukung—langsung ke folder tersebut.

Form 1–4 disimpan di database Laravel. Password akun yang memang harus dimasukkan dienkripsi di Laravel dan tidak dikirim ke Apps Script atau Drive. Dokumen lanjutan diunggah langsung ke Drive, bukan melalui Laravel.

**Status implementasi:** kode Laravel sekarang membatasi onboarding ke Form 1–4, menyimpan status provisioning, dan mengirim request HMAC bertanda tangan ke Apps Script dengan opsi retry. Source Apps Script tersedia di `google-apps-script/Code.gs`. Integrasi produksi baru aktif setelah migration dijalankan serta Apps Script dan konfigurasi environment dideploy.

## 2. Prinsip Arsitektur

- **Laravel tetap menjadi aplikasi utama** untuk autentikasi admin, token onboarding, validasi Form 1–4, database, dan UI.
- **Apps Script hanya melakukan provisioning folder Drive** dan memberi izin. Apps Script tidak menerima password akun, product knowledge, atau dokumen.
- **Drive menyimpan materi setelah Form 1–4**. Portal menampilkan link folder, klien mengunggah file langsung ke Google Drive.
- **Izin Drive terbatas** ke email Google tertentu; jangan gunakan akses editor publik melalui link.
- **Provisioning idempotent**: penyimpanan ulang atau retry tidak membuat folder ganda.
- **Data tetap tersimpan saat integrasi gagal**: kegagalan Apps Script tidak membatalkan penyimpanan form.

## 3. Diagram Sistem

```mermaid
flowchart LR
    Admin[Browser admin] -->|Session login| Laravel[Laravel web application]
    Client[Browser klien] -->|Token onboarding| Laravel

    Laravel -->|Simpan Form 1-4| DB[(Database aplikasi)]
    Laravel -->|ID klien + nama folder + email Google| AppsScript[Google Apps Script]
    AppsScript -->|Buat folder + izin editor terbatas| Drive[(Google Drive FOUCreative)]

    Laravel -->|Tampilkan link setelah folder siap| Client
    Client -->|Upload materi/dokumen setelah Form 4| Drive
    Admin -->|Review materi/dokumen| Drive
```

### Tanggung jawab komponen

| Komponen | Tanggung jawab |
|---|---|
| Browser klien | Mengisi empat form; membuka link Drive dan mengunggah materi setelah folder siap. |
| Browser admin | Membuat/mengelola klien, melihat isi Form 1–4, status provisioning, dan link Drive. |
| Laravel routes/controllers | Memverifikasi token, memvalidasi form, menyimpan data, menentukan kelengkapan, meminta provisioning, serta menampilkan status/link. |
| Database Laravel | Menyimpan identitas, legalitas, kontak, akun sosial, kredensial terenkripsi, status form, dan metadata folder. |
| Integration service Laravel (target baru) | Mengirim request backend-ke-backend, mengautentikasi request, menangani timeout/retry, dan menyimpan respons Apps Script. |
| Google Apps Script (target baru) | Berjalan di bawah akun Google FOUCreative, membuat atau menemukan folder klien, memberi akses editor ke email Google klien, dan mengembalikan metadata folder. |
| Google Drive | Menyimpan dokumen/materi lanjutan yang diunggah klien langsung ke folder. |

## 4. Alur Data Target

```mermaid
sequenceDiagram
    participant C as Browser klien
    participant L as Laravel
    participant DB as Database
    participant A as Google Apps Script
    participant G as Google Drive

    C->>L: Simpan/update Form 1–4
    L->>L: Verifikasi token dan validasi semua form
    L->>DB: Simpan data; password dienkripsi
    DB-->>L: Data tersimpan
    L->>L: Periksa kelengkapan Form 1–4
    L->>DB: Periksa status/ID folder (idempotensi)
    L->>A: Request provisioning terautentikasi
    A->>G: Buat atau temukan folder klien
    A->>G: Beri izin editor ke email Google klien
    G-->>A: folder_id, folder_url, status izin
    A-->>L: Hasil provisioning
    L->>DB: Simpan metadata folder dan status
    L-->>C: Tampilkan link setelah status ready
    C->>G: Upload dokumen lanjutan langsung
```

### Urutan bisnis

1. Admin membuat klien dan Laravel menyediakan tautan onboarding berbasis token.
2. Klien mengisi Form 1–4: profil/brand, legalitas, kontak/akun sosial, dan akun akses/password.
3. Laravel memvalidasi serta menyimpan data. Password disimpan terenkripsi.
4. Laravel memeriksa kelengkapan di server. Folder tidak dibuat hanya karena satu form dibuka atau autosave sebagian.
5. Setelah Form 1–4 lengkap, Laravel mengirim request provisioning ke Apps Script.
6. Apps Script membuat satu folder di bawah parent Drive FOUCreative dan memberi akses terbatas ke email Google klien.
7. Laravel menyimpan metadata folder dan menampilkan link setelah folder serta izin siap.
8. Klien mengunggah materi/dokumen lanjutan langsung ke Drive.

## 5. Batas Form dan Penyimpanan

### Form 1–4 disimpan di Laravel

- **Form 1**: nama perusahaan/brand, tahun berdiri, sejarah, positioning, target pasar.
- **Form 2**: NIB, NPWP, alamat, data KBLI, dan informasi legalitas terkait.
- **Form 3**: nomor telepon/WhatsApp, email, website, akun media sosial, dan email Google untuk izin folder Drive.
- **Form 4**: username/email dan password untuk empat akses yang sudah digunakan aplikasi (email sistem, Facebook/Fanpage, Instagram, dan panel website).

Kelengkapan provisioning saat ini diverifikasi server-side: Form 1 memerlukan nama perusahaan; Form 2 memerlukan NIB, NPWP, dan alamat kantor; Form 3 memerlukan WhatsApp Business, email sistem, dan email Google Drive; Form 4 memerlukan username dan password untuk keempat akses tersebut. Field tambahan pada setiap form tetap dapat disimpan tanpa menjadi syarat provisioning.

### Materi setelah Form 4 disimpan di Drive

Product knowledge, FAQ/katalog, daftar harga, logo/brand guideline, foto, dokumen legal pendukung, kampanye, portofolio, penghargaan, dan file lain dikirim langsung oleh klien ke folder Drive.

Laravel hanya menyimpan ID/URL folder dan status provisioning. Dokumen Drive tidak otomatis disalin ke Laravel atau muncul sebagai daftar file di portal. Menampilkan daftar file membutuhkan integrasi Drive API/sinkronisasi terpisah.

## 6. Model Data Target

Migration target ditambahkan secara kompatibel; jangan mengubah migration yang sudah diterapkan pada lingkungan bersama.

### `clients`

Pertahankan data form 1–3, token onboarding, dan status klien. Tambahkan metadata:

- `drive_folder_id`
- `drive_folder_url`
- `drive_access_email`
- `drive_provisioning_status` (`incomplete`, `pending`, `ready`, `failed`)
- `drive_provisioned_at`
- `drive_last_error_code` (kode aman, tanpa secret)

### `client_credentials`

Digunakan untuk akun/password Form 4. Model memakai encrypted cast pada `secret_value`; halaman admin hanya mengambil secret melalui endpoint terautentikasi dengan respons `no-store`.

### `client_social_accounts` (target bila akun perlu dikelola per baris)

Satu record per akun sosial: `client_id`, platform, nama, handle, URL, status akun, kebutuhan pengelolaan, dan catatan. Jangan menaruh password sosial di tabel ini; password berada di jalur kredensial terbatas.

### Data legacy

Data untuk modul setelah Form 4 yang sudah tersimpan tetap dipertahankan sampai kebijakan migrasi dan retensinya disetujui. Perubahan alur baru tidak berarti data lama boleh dihapus.

## 7. Kontrak Integrasi Apps Script

### Request dari Laravel

Laravel hanya mengirim metadata minimum:

- ID klien internal yang stabil untuk idempotensi.
- Nama folder yang dinormalisasi dan memiliki penanda unik.
- Email Google klien untuk pemberian izin.
- Versi request dan bukti autentikasi integrasi.

**Jangan kirim** password akun, seluruh data Form 1–4, token onboarding publik, product knowledge, atau dokumen klien.

### Respons

- Status operasi.
- `folder_id` dan `folder_url`.
- Status pemberian izin kepada email klien.
- Kode kegagalan aman.

### Retry dan idempotensi

- `client_id` menjadi kunci idempotensi.
- Jika folder sudah tercatat, simpan ulang form tidak membuat folder baru.
- Jika request timeout, retry menggunakan kunci yang sama dan mencari folder yang sudah ada.
- Jika folder dibuat tetapi pemberian izin gagal, retry memperbaiki izin pada folder itu.
- Kesalahan Apps Script tidak boleh menghapus atau membatalkan data Form 1–4.

## 8. Keamanan dan Privasi

### Akun dan password

- Password dienkripsi saat disimpan di Laravel dan memerlukan `APP_KEY` yang terjaga.
- Password tidak dikembalikan dalam HTML/JSON setelah penyimpanan; tampilkan placeholder tersamarkan.
- Akses password dibatasi pada admin berwenang dan hanya saat dibutuhkan.
- Password tidak boleh masuk ke log, PDF, Apps Script payload, URL, atau repository.
- Utamakan undangan akses resmi/partner daripada meminta password personal.

### Google Drive dan Apps Script

- Laravel memanggil Apps Script dari backend; browser tidak mengetahui secret integrasi.
- Secret integrasi disimpan di konfigurasi server dan Script Properties Apps Script.
- Apps Script berjalan di bawah akun Google yang dikelola FOUCreative dan memakai parent folder terkonfigurasi.
- Folder hanya dibagikan ke email Google klien yang ditentukan; jangan memakai “anyone with the link can edit”.
- Jika kebijakan Google Workspace menolak sharing eksternal, tampilkan `failed` dan sediakan penanganan admin.
- Tetapkan prosedur pencabutan izin klien serta retensi/penghapusan dokumen Drive.

### Kegagalan dan status UI

| Status | Arti | Perilaku |
|---|---|---|
| `incomplete` | Ada field wajib Form 1–4 yang belum lengkap | Minta klien melengkapi form; belum membuat folder. |
| `pending` | Provisioning sedang diproses atau menunggu retry | Tampilkan status proses; jangan tampilkan link belum terverifikasi. |
| `ready` | Folder dibuat dan izin berhasil diberikan | Tampilkan tombol buka folder Drive. |
| `failed` | Folder/izin gagal dibuat | Data tetap tersimpan; tampilkan pesan aman, retry, dan status untuk admin. |

## 9. Status Implementasi

| Area | Status kode | Catatan |
|---|---|---|
| Onboarding | Portal klien menampilkan Form 1–4 dan autosave | Selesai |
| Password | `secret_value` terenkripsi; reveal admin memakai endpoint terautentikasi/no-store | Selesai |
| Materi dan dokumen | Upload klien melalui portal dihapus; dokumen selanjutnya dikirim langsung ke Drive | Selesai |
| Folder Drive | Laravel memanggil Apps Script dengan HMAC dan mendukung retry | Perlu deploy/configure Apps Script |
| Link Drive | Status, ID, URL, dan email izin disimpan; portal/admin menampilkan link saat siap | Selesai setelah migration dan provisioning berhasil |

Migration Drive harus dijalankan pada database aplikasi. Tinjau retensi dan penghapusan data/file dari modul lama secara terpisah; perubahan form tidak menghapus data historis secara otomatis.

## 10. Teknologi dan Lokasi Kode

| Bagian | Teknologi/lokasi |
|---|---|
| Aplikasi utama | PHP 8.2+, Laravel 12, Blade |
| Styling/build UI | Tailwind CSS 4 dan Vite 7 |
| Database default | SQLite; konfigurasi Laravel menyediakan driver database lain |
| ORM | Eloquent |
| Apps Script/Drive | Source `google-apps-script/Code.gs`; deployment dan Script Properties perlu dikonfigurasi |
| Routing | `routes/web.php` |
| Verifikasi token | `app/Http/Middleware/VerifyOnboardingToken.php` |
| Controller onboarding saat ini | `app/Http/Controllers/ClientOnboardingController.php` |
| Model kredensial saat ini | `app/Models/ClientCredential.php` |
| Upload file saat ini | Laravel Storage disk `public` |

## 11. Kriteria Arsitektur Target

Arsitektur memenuhi revisi jika:

1. Form klien berakhir setelah Profil, Legalitas, Kontak/Akun Sosial, dan Akun/Password.
2. Laravel menyimpan Form 1–4 dan password terenkripsi.
3. Folder baru dibuat hanya setelah seluruh Form 1–4 dinyatakan lengkap oleh backend.
4. Retry tidak membuat folder duplikat atau kehilangan data.
5. Klien hanya menerima link setelah folder dan izin Drive siap.
6. Dokumen setelah Form 4 diunggah langsung ke Drive dan tidak disimpan ulang di Laravel.
7. Admin dapat melihat data, status provisioning, dan link folder.
8. Password tidak di-embed pada HTML awal atau log/export; akses admin hanya melalui endpoint terautentikasi `no-store`. Secret Apps Script tidak terekspos ke browser, log, export, atau Drive.
