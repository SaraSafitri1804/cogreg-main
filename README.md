# E-Desa Cogreg: Sistem Informasi Pelayanan Desa Berbasis Online

E-Desa Cogreg adalah platform digital pelayanan mandiri administrasi kependudukan untuk Desa Cogreg, Kecamatan Parung, Kabupaten Bogor. Sistem ini dirancang untuk mempermudah masyarakat dalam mengajukan surat pelayanan secara mandiri, memfasilitasi petugas desa dalam melakukan verifikasi dokumen, serta membantu Kepala Desa dalam memantau kinerja pelayanan melalui grafik interaktif dan melakukan penerbitan surat menggunakan Tanda Tangan Elektronik (TTE).

---

## 💻 Teknologi yang Digunakan

- **Backend**: PHP Native (Object-Oriented via PDO)
- **Database**: MySQL / MariaDB (relasi Foreign Key & Database View)
- **Frontend**: HTML5, Vanilla CSS3 (Custom Design System), JavaScript (ES6+)
- **UI Framework & Library**:
  - Bootstrap 5 (Responsive Layout)
  - FontAwesome 6 (Vector Icons)
  - Chart.js (Visualisasi Statistik Dinamis)
  - jsPDF & jsPDF AutoTable (Generasi Dokumen Laporan PDF Resmi)

---

## ✨ Fitur Utama Sistem

### 1. Portal Masyarakat (Masyarakat)
- **Registrasi & Login**: Keamanan berbasis enkripsi password (`password_hash`).
- **Permohonan Surat Mandiri**: Form pengajuan dengan box berkas interaktif (Drag-and-Drop, Gambar Preview Instan, & Tombol Hapus).
- **Tracking Berkas**: Pelacakan status pengajuan secara real-time disertai notifikasi jika ada dokumen yang perlu direvisi.

### 2. Portal Petugas Desa (Petugas)
- **Verifikasi Berkas**: Validasi dokumen persyaratan yang diunggah warga.
- **Manajemen Status**: Pembaruan status berkas (`antrean`, `verifikasi`, `revisi`, `diproses`, `selesai`, `ditolak`).
- **Penerbitan Surat**: Pengunggahan draf surat jadi untuk ditandatangani oleh Kepala Desa.

### 3. Portal Kepala Desa (Kades)
- **Dashboard Monitoring**: Visualisasi rekap pelayanan interaktif dengan opsi pengubah tipe chart (Bar, Horizontal List, Polar Area, Doughnut, Pie).
- **Export Laporan Tabular PDF**: Konversi laporan statistik per periode menjadi berkas PDF formal dengan Kop Surat Resmi Desa Cogreg.
- **Kelola Akun Petugas**: Pengelolaan data petugas aktif secara inline tanpa reload halaman (Tambah, Edit Nama/Email/Password Opsional, Hapus).
- **Verifikasi TTE**: Pembubuhan Tanda Tangan Elektronik digital menggunakan PIN keamanan simulasi.

---

## 🗃️ Skema Database (MySQL)

Sistem ini didukung oleh database `edesa_cogreg` yang terdiri dari tabel-tabel terelasi dan satu *database view*:
1. **`users`**: Menyimpan kredensial dan biodata pengguna (Masyarakat, Petugas, Kades).
2. **`jenis_layanan`**: Menyimpan jenis layanan surat dinas beserta deskripsi dan syaratnya.
3. **`pengajuan`**: Menyimpan data permohonan surat warga.
4. **`dokumen`**: Menyimpan berkas syarat unggahan warga (relasi *Composition* dengan `pengajuan`).
5. **`notifikasi`**: Alur log pesan pemberitahuan status untuk warga.
6. **`pengaturan_tte`**: Menyimpan konfigurasi PIN TTE dan path visual tanda tangan Kepala Desa.
7. **`laporan` (VIEW)**: Rekapitulasi agregasi data statistik per hari yang disinkronisasi dinamis dari tabel pengajuan.

---

## 📁 Struktur Proyek

Berikut adalah struktur folder dan berkas utama dalam proyek E-Desa Cogreg:

```text
cogreg/
├── assets/                  # Aset statis front-end
│   ├── css/                 # Custom stylesheet (style.css)
│   ├── images/              # Gambar ilustrasi halaman depan & logo
│   ├── js/                  # Berkas JavaScript utama (scripts.js)
│   ├── templates/           # Berkas template (.gitkeep)
│   └── uploads/             # Direktori penyimpanan unggahan berkas dinamis
│       ├── pdf_hasil/       # PDF surat jadi yang diterbitkan
│       ├── syarat/          # Berkas syarat warga (KTP, KK, Surat Pengantar)
│       └── tte/             # Tanda tangan digital Kepala Desa
├── config/                  # Konfigurasi database & seeding
│   ├── database.php         # Koneksi PDO MySQL
│   └── seed.php             # Script PHP untuk populating dummy data (opsional)
├── controllers/             # Backend logic pengendali request (MVC-like)
│   ├── auth-controller.php  # Autentikasi (register, login, logout, profile)
│   ├── pengajuan-controller.php # Pengiriman pengajuan surat baru
│   ├── tte-controller.php   # Manajemen tanda tangan elektronik & kelola petugas (Kades)
│   └── verifikasi-controller.php # Proses verifikasi berkas (Petugas)
├── helpers/                 # Kelas & fungsi pembantu
│   ├── auth.php             # Pengecekan session & pembatasan akses role
│   └── functions.php        # Formatter tanggal Indonesia & label status
├── includes/                # Komponen modular halaman
│   ├── sidebar-kades.php    # Sidebar portal Kepala Desa
│   ├── sidebar-masyarakat.php # Sidebar portal Warga
│   └── sidebar-petugas.php  # Sidebar portal Staf/Petugas
├── layouts/                 # Master templates layout halaman
│   ├── back.php             # Layout halaman dashboard internal
│   └── front.php            # Layout landing page utama
├── dashboard-kades.php      # Halaman utama Portal Kepala Desa
├── dashboard-masyarakat.php # Halaman utama Portal Warga
├── dashboard-petugas.php    # Halaman utama Portal Staf/Petugas
├── database.sql             # Schema DB DDL & Seed Initial Data
├── index.php                # Landing page utama (Informasi Layanan Desa)
├── login.php                # Form Login Multirole
├── logout.php               # Penghapus Session
├── register.php             # Form Pendaftaran Akun Warga
└── README.md                # Dokumentasi Proyek
```


## ⚙️ Petunjuk Instalasi

### 1. Prasyarat Sistem
- Web Server (Laragon, XAMPP, atau sejenisnya)
- PHP versi 7.4 ke atas
- Database MySQL versi 5.7 atau MariaDB 10.x ke atas

### 2. Pemasangan Database
1. Buka database manager (phpMyAdmin / HeidiSQL / DBeaver).
2. Buat database baru bernama `edesa_cogreg`.
3. Impor berkas database SQL yang terletak pada proyek:
   ```bash
   database.sql
   ```

### 3. Konfigurasi Koneksi Database
Sesuaikan kredensial database (host, dbname, username, password) pada berkas:
```
config/database.php
```

### 4. Menjalankan Aplikasi di Browser
Buka browser pilihan Anda dan akses alamat lokal proyek tersebut:
- Jika menggunakan **Laragon** (dengan virtual host aktif): `http://cogreg.test`
- Jika menggunakan **XAMPP / Laragon standar**: `http://localhost/cogreg`

---

## 🔑 Kredensial Default Uji Coba

Gunakan akun default berikut untuk simulasi pengujian sistem:

| Role | Email | Password | PIN TTE (Khusus Kades) |
| :--- | :--- | :--- | :--- |
| **Kepala Desa** | `kades@cogreg-desa.go.id` | `kades123` | `123456` |
| **Petugas Desa** | `herman.s@cogreg-desa.go.id` | `petugas123` | - |
| **Masyarakat** | `warga.test@gmail.com` | `warga123` | - |
