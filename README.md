# Sistem OES (Organization Engagement System)

Aplikasi web manajemen keaktifan dan kontribusi fungsionaris organisasi mahasiswa berbasis **PHP 8 (PDO)**, **PostgreSQL**, dan **Tailwind CSS v4**. Sistem ini digunakan untuk mengelola program kerja, kepanitiaan per divisi, presensi kegiatan berbasis selfie kamera, papan Kanban jobdesk, validasi berjenjang (Koordinator & Admin), hingga papan peringkat (*Leaderboard*) poin secara transparan.

---

## Link Akses Aplikasi

Aplikasi sudah di-hosting dan dapat langsung dibuka melalui browser desktop maupun smartphone tanpa instalasi apa pun:

- **URL Aplikasi:** [https://oes-portal.my.id](https://oes-portal.my.id)
- **Status Layanan (Health Check):** [https://oes-portal.my.id/health.php](https://oes-portal.my.id/health.php)

---

## Akun Uji

Gunakan salah satu akun berikut untuk menguji seluruh peran pada aplikasi [https://oes-portal.my.id](https://oes-portal.my.id):

| Peran | Nama | NIM | Password | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| **Super Admin** | Administrator | `000000001` | `Oneaim123!` | Akses penuh sistem, manajemen admin & anggota |
| **Admin** | Farel Maulana Firdaus | `254107060069` | `254107060069` | Kelola proker, anggota, kegiatan, jobdesk, & validasi koordinator |
| **Koordinator** | Ghulam Ahmad Billah | `254107060110` | `254107060110` | Koordinator Divisi Acara (kelola kegiatan, penugasan, & validasi anggota) |
| **Anggota** | Dityan Satria Arrahman | `254107060037` | `254107060037` | Anggota Divisi Acara (presensi selfie & Kanban jobdesk) |

> **Catatan:** Secara default, password akun baru yang dibuat dari menu *Kelola Anggota* sama dengan **NIM** (pengguna dapat mengubahnya kapan saja melalui menu **Profil → Ganti Password**).

---

## Langkah-Langkah Menjalankan & Menggunakan Web

### 1. Membuka & Login ke Aplikasi
1. Buka browser (Chrome, Edge, Safari, atau Firefox) pada laptop/HP.
2. Kunjungi tautan **[https://oes-portal.my.id](https://oes-portal.my.id)**.
3. Masukkan **NIM** dan **Password** akun uji pada halaman login, lalu klik **Masuk**.
4. Setelah berhasil login, pengguna akan langsung diarahkan ke halaman **Dashboard**.

### 2. Alur Penggunaan Berdasarkan Peran

#### A. Super Admin / Admin
1. **Dashboard:** Memantau ringkasan eksekutif organisasi (proker aktif, anggota aktif, presensi disetujui, total poin) dan ringkasan *Leaderboard*.
2. **Kelola Anggota:** Menambah akun fungsionaris baru, mencari anggota secara *real-time*, mengubah peran/status akun, mereset password ke NIM, dan melakukan koreksi poin manual.
3. **Program Kerja:** Membuat/mengedit/mengarsipkan program kerja, mengelola divisi, menyusun panitia (Koordinator & Anggota), mengatur jadwal kegiatan beserta bobot poin, serta membuat daftar jobdesk per divisi.
4. **Validasi Presensi & Validasi Jobdesk:** Memeriksa bukti selfie kehadiran Koordinator dan meninjau progres/bukti pengerjaan jobdesk untuk disetujui atau diminta revisi.
5. **Leaderboard:** Melihat podium Top 3 dan seluruh peringkat poin anggota secara transparan.

#### B. Koordinator Divisi
1. **Program Kerja (Detail Proker):** Mengatur detail pelaksanaan kegiatan divisinya dan menugaskan jobdesk kepada anggota divisinya.
2. **Presensi Saya & Kanban Jobdesk Saya:** Melakukan presensi selfie kehadiran dan melaporkan progres tugas pribadi di papan Kanban.
3. **Validasi Presensi & Validasi Jobdesk:** Memvalidasi bukti selfie kehadiran anggota divisinya serta memeriksa dan menyetujui/merevisi hasil jobdesk anggota.

#### C. Anggota
1. **Dashboard & Leaderboard:** Memantau total poin pribadi, jumlah kegiatan dihadiri, status antrean validasi, peringkat di *Leaderboard*, dan grafik akumulasi poin mingguan.
2. **Presensi Saya:** Memilih sesi kegiatan yang sedang berlangsung sesuai jadwal, mengizinkan akses kamera browser, mengambil foto selfie langsung, lalu mengirim presensi untuk divalidasi.
3. **Kanban Jobdesk Saya:** Memindahkan status tugas (`To Do` → `In Progress` → `Review` → `Done`), mengunggah catatan progres beserta foto/tautan hasil kerja, dan memantau catatan revisi jika ada.

### 3. Mengganti Password & Keluar
- Klik ikon **Avatar / Profil** di pojok kanan atas untuk memilih **Ganti Password** (minimal 8 karakter kombinasi huruf dan angka) atau **Keluar** (*Logout*).

---

## Struktur Repositori & Keamanan

```text
PBL-OES/
├── config/      # Konfigurasi koneksi PostgreSQL berbasis environment variable (tanpa kredensial)
├── database/    # Skema DDL, View, Materialized View, Stored Procedure, & Seed SQL (01–09)
├── includes/    # Autentikasi, proteksi CSRF, helper, storage adapter, dan komponen layout
├── models/      # Model OOP akses database PostgreSQL (PDO Prepared Statement)
├── public/      # Halaman fitur aplikasi, aset CSS/JS, dan endpoint health.php
├── Dockerfile   # Konfigurasi container production (PHP 8.3 + Apache)
├── .gitignore   # Mengecualikan file rahasia (.env, config/database.php) dan file upload
└── README.md    # Panduan penggunaan web dan akun uji
```

> **Catatan Keamanan:** Repositori ini hanya menyimpan kode sumber tanpa rahasia — seluruh kata sandi database, kunci API, dan berkas `.env` tidak disertakan dan dikecualikan melalui `.gitignore`.
