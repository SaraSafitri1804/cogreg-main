# REVISI LAPORAN TUGAS UML - E-DESA COGREG


---

## 1. Usulan Use Case Diagram

Use Case Diagram berikut menggambarkan interaksi antara tiga aktor utama (Masyarakat, Petugas Desa, dan Kepala Desa) dengan fungsi-fungsi yang tersedia pada sistem E-Desa.

```mermaid
graph LR
    %% Aktor
    Masyarakat((Masyarakat))
    PetugasDesa((Petugas Desa))
    KepalaDesa((Kepala Desa))

    subgraph E-Desa ["Sistem Informasi Pelayanan Desa (E-Desa)"]
        %% Use Case Warga
        UC_Register(["Registrasi Akun"])
        UC_Login(["LOGIN"])
        UC_PilihLayanan(["Pilih Jenis Layanan"])
        UC_IsiForm(["Isi Formulir Pengajuan"])
        UC_UploadSyarat(["Upload Dokumen Syarat<br/>(dengan Preview & Hapus Foto)"])
        UC_LihatAntrean(["Lihat No. Antrean"])
        UC_Tracking(["Tracking status pengajuan"])
        UC_TerimaNotif(["Terima Notifikasi"])

        %% Use Case Petugas
        UC_VerifDoc(["Verifikasi Dokumen"])
        UC_ProsesPengajuan(["Proses Pengajuan"])
        UC_TerbitkanDoc(["Terbitkan Dokumen"])

        %% Use Case Kades
        UC_LihatDashboard(["Lihat Dashboard & Laporan<br/>(Chart Interaktif)"])
        UC_ExportLaporan(["Export Laporan"])
        UC_KelolaPetugas(["Kelola Akun Petugas<br/>(dengan Aksi Edit Inline)"])
    end

    %% Relasi Masyarakat
    Masyarakat --> UC_Register
    Masyarakat --> UC_Login
    Masyarakat --> UC_PilihLayanan
    Masyarakat --> UC_IsiForm
    Masyarakat --> UC_UploadSyarat
    Masyarakat --> UC_LihatAntrean
    Masyarakat --> UC_Tracking
    UC_Tracking -.->|<<include>>| UC_TerimaNotif

    %% Relasi Petugas Desa
    PetugasDesa --> UC_Login
    PetugasDesa --> UC_VerifDoc
    PetugasDesa --> UC_ProsesPengajuan
    PetugasDesa --> UC_TerbitkanDoc

    %% Relasi Kepala Desa
    KepalaDesa --> UC_Login
    KepalaDesa --> UC_LihatDashboard
    KepalaDesa --> UC_KelolaPetugas
    UC_ExportLaporan -.->|<<extend>>| UC_LihatDashboard
```

### Penjelasan Use Case per Aktor:

| Aktor | Use Case | Deskripsi |
| :--- | :--- | :--- |
| **Masyarakat** | Login | Masuk ke sistem menggunakan akun yang terdaftar |
| **Masyarakat** | Registrasi Akun | Melakukan pendaftaran akun sebelum menggunakan sistem |
| **Masyarakat** | Pengajuan Surat Online | Mengajukan permohonan layanan surat secara online |
| **Masyarakat** | Upload Dokumen Syarat | Mengunggah dokumen persyaratan dengan fitur **Preview Gambar** saat diupload dan **Tombol Hapus Foto** untuk membatalkan unggahan |
| **Masyarakat** | Tracking Status Pengajuan | Memantau perkembangan proses pengajuan surat secara real-time |
| **Masyarakat** | Terima Notifikasi | Menerima pemberitahuan status pengajuan dari sistem |
| **Petugas Desa** | Login | Masuk ke Dashboard Petugas Desa |
| **Petugas Desa** | Verifikasi Dokumen | Memeriksa kelengkapan dan keabsahan Dokumen Masyarakat |
| **Petugas Desa** | Proses Pengajuan | Memproses permohonan dokumen yang telah diverifikasi |
| **Petugas Desa** | Terbitkan Dokumen | Menerbitkan dokumen resmi yang telah selesai diproses |
| **Kepala Desa** | Login | Masuk ke Sistem untuk mengakses laporan pelayanan |
| **Kepala Desa** | Lihat Dashboard & Laporan | Memantau rekap dan statistik pelayanan desa secara interaktif (bisa mengganti visualisasi tipe chart Bar/List/Polar/Pie/Doughnut) |
| **Kepala Desa** | Export Laporan | Mengekspor rekapitulasi data laporan dalam bentuk PDF formal (berbasis tabel AutoTable terstruktur, bukan tangkapan layar) |
| **Kepala Desa** | Kelola Akun Petugas | Mengelola data login petugas aktif dengan tambahan fitur **Tombol Edit** untuk merubah nama, email, dan password opsional secara dinamis tanpa reload halaman |

---

## 2. Usulan Activity Diagram

Activity Diagram menggambarkan alur aktivitas atau proses bisnis yang terjadi di dalam sistem E-Desa. Berikut adalah empat activity diagram utama:

### 2.1. Activity diagram login
Diagram berikut menggambarkan alur aktivitas pengguna saat melakukan proses login ke dalam sistem E-Desa, mulai dari membuka aplikasi hingga berhasil masuk ke dashboard.

```mermaid
graph TD
    subgraph Aktor ["Aktor (Masyarakat/Petugas Desa/Kepala Desa)"]
        Start1([Start]) --> OpenApp[Membuka halaman Login]
        OpenApp --> InputCreds[Memasukkan Username/NIK dan password]
        InputCreds --> ClickLogin[Klik tombol 'Login']
        ViewDashboard[Melihat dashboard sesuai role] --> End1([End])
    end

    subgraph Sistem ["Sistem"]
        ValidateInput[Validasi Input]
        CheckCreds[Memeriksa data user<br/>Username/NIK dan password]
        CheckValid{Data Valid?}
        IdentRole[Mengidentifikasi role user]
        ShowDashboard[Menampilkan dashboard sesuai role]

        ClickLogin --> ValidateInput
        ValidateInput --> CheckCreds
        CheckCreds --> CheckValid
        CheckValid -->|Tidak| InputCreds
        CheckValid -->|Ya| IdentRole
        IdentRole --> ShowDashboard
        ShowDashboard --> ViewDashboard
    end
```

---

### 2.2. Activity diagram Pengajuan Layanan & Penerbitan Dokumen
Diagram berikut menggambarkan alur proses pengajuan layanan hingga penerbitan dokumen pada sistem E-Desa menggunakan swimlane yang memisahkan aktivitas antara Masyarakat, Sistem, dan Petugas Desa.

```mermaid
graph TD
    subgraph Masyarakat ["Masyarakat"]
        Start2([Start]) --> PilihLayanan[Pilih Layanan]
        PilihLayanan --> IsiFormulir[Isi Formulir]
        IsiFormulir --> UploadDokumen[Upload Dokumen]
        
        %% Siklus Preview/Hapus Berkas
        UploadDokumen --> PreviewTampil[Preview Gambar Tampil]
        PreviewTampil --> HapusFoto{Hapus Foto?}
        HapusFoto -->|Ya| ResetUpload[Hapus Foto / Reset]
        ResetUpload --> UploadDokumen
        HapusFoto -->|Tidak| KirimForm[Kirim Permohonan]

        NotifGagal[Notifikasi Gagal] --> PerbaikiData[Perbaiki Data / Formulir]
        PerbaikiData --> UploadDokumen
        
        TampilAntrean[Tampil No. Antrean]
        UploadUlang[Upload Ulang Dokumen] --> UploadDokumen
        TerimaNotifSiap[Terima Notif Dokumen Siap] --> End2([End])
    end

    subgraph Sistem ["Sistem"]
        ValidasiData[Validasi Data]
        CheckDataValid{Data Valid?}
        SimpanPengajuan[Simpan Data Pengajuan]
        GenAntrean[Generate No. Antrean]
        KirimNotifPetugas[Kirim Notif Pengajuan]
        
        UpdateRevisi[Update Status Revisi]
        KirimNotifRevisi[Kirim Notif. Revisi]
        
        GenDokumen[Generate Dokumen]
        SimpanDokumen[Simpan Dokumen]
        UpdateSelesai[Update Status Selesai]
        KirimNotifSiap[Kirim Notif. Dokumen Siap]

        KirimForm --> ValidasiData
        ValidasiData --> CheckDataValid
        CheckDataValid -->|Tidak| NotifGagal
        CheckDataValid -->|Ya| SimpanPengajuan
        SimpanPengajuan --> GenAntrean
        GenAntrean --> KirimNotifPetugas
        KirimNotifPetugas --> TampilAntrean
        
        UpdateRevisi --> KirimNotifRevisi
        KirimNotifRevisi --> UploadUlang
        
        GenDokumen --> SimpanDokumen
        SimpanDokumen --> UpdateSelesai
        UpdateSelesai --> KirimNotifSiap
        KirimNotifSiap --> TerimaNotifSiap
    end

    subgraph PetugasDesa ["Petugas Desa"]
        KirimNotifPetugas --> BukaDaftar[Buka Daftar Pengajuan]
        BukaDaftar --> PilihPengajuan[Pilih Pengajuan]
        PilihPengajuan --> PeriksaDoc[Periksa Dokumen]
        PeriksaDoc --> DocLengkap{Dokumen Lengkap?}
        
        DocLengkap -->|Tidak| UpdateRevisi
        DocLengkap -->|Ya| UpdateSetuju[Update Status Disetujui]
        UpdateSetuju --> TerbitkanDoc[Terbitkan Dokumen]
        TerbitkanDoc --> GenDokumen
    end
```

---

### 2.3. Activity diagram Tracking Status & Terima Notifikasi
Diagram berikut menggambarkan alur aktivitas masyarakat dalam melacak status dan riwayat pengajuan dokumen secara real-time, serta proses penerimaan hingga konfirmasi notifikasi dari sistem.

```mermaid
graph TD
    subgraph Masyarakat ["Masyarakat"]
        Start3([Start]) --> BukaMenu[Buka Menu Tracking]
        BukaMenu --> LihatAntrean[Lihat No. Antrean]
        LihatAntrean --> InputNo[Input No. Pengajuan]
        InputNo --> KirimCari[Kirim]
        LihatStatus[Lihat Status & Riwayat]
        
        TampilkanNotif[Tampilkan Notifikasi] --> KonfirmasiBaca[Konfirmasi Dibaca]
        KonfirmasiBaca --> End3([End])
    end

    subgraph Sistem ["Sistem"]
        ShowMenu[Tampilkan Menu Tracking]
        CariData[Cari Data & Riwayat Pengajuan]
        Found{Pengajuan Ditemukan?}
        ShowStatus[Tampilkan Status & Riwayat]
        
        CheckChange{Ada Perubahan Status?}
        GenNotif[Simpan & Generate Notifikasi]
        KirimNotifOtomatis[Kirim Notifikasi Otomatis]
        UpdateDibaca[Update Status Dibaca]

        BukaMenu --> ShowMenu
        KirimCari --> CariData
        CariData --> Found
        Found -->|Tidak| ShowMenu
        Found -->|Ya| ShowStatus
        ShowStatus --> LihatStatus
        
        LihatStatus --> CheckChange
        CheckChange -->|Ya| GenNotif
        CheckChange -->|Tidak| End3
        GenNotif --> KirimNotifOtomatis
        KirimNotifOtomatis --> TampilkanNotif
        KonfirmasiBaca --> UpdateDibaca
        UpdateDibaca --> End3
    end
```

---

### 2.4. Activity Diagram Monitoring & Kelola Petugas
Diagram berikut menggambarkan alur aktivitas saat Kepala Desa melakukan pemantauan status pengajuan dokumen, ekspor laporan tabular, serta penambahan/pengubahan data petugas.

```mermaid
graph TD
    subgraph KepalaDesa ["Kepala Desa"]
        Start4([Start]) --> LoginKades[Login]
        LoginKades --> DashboardKades[Dashboard]
        DashboardKades --> PilihMenu[Pilih Menu]
        PilihMenu --> MenuPilihan{Pilihan Menu?}
        
        %% Jalur Monitoring Laporan
        MenuPilihan -->|Monitoring Laporan| LihatLap[Lihat Laporan]
        LihatLap --> ExportPDF[Export Laporan PDF/Excel]
        ExportPDF --> KembaliDash[Kembali ke Dashboard]
        
        %% Jalur Kelola Petugas
        MenuPilihan -->|Kelola Petugas| KelolaPetugas[Kelola Petugas]
        KelolaPetugas --> EditPetugas{Aksi Petugas?}
        EditPetugas -->|Tambah/Hapus| TambahHapus[Tambah / Hapus Petugas]
        EditPetugas -->|Edit Petugas| KlikEdit[Klik Edit Petugas]
        KlikEdit --> FormTerisi[Form Terisi Otomatis]
        FormTerisi --> UbahData[Ubah Data & Kosongkan Password jika tetap]
        UbahData --> KirimFormPetugas[Kirim Perubahan]
        
        TambahHapus --> KirimFormPetugas
        KirimFormPetugas --> KembaliDash
        KembaliDash --> End4([End])
    end

    subgraph Sistem ["Sistem"]
        ProsesPDF[Proses Export Laporan PDF]
        ValidasiData[Validasi Data]
        CheckValid{Data Valid?}
        PesanError[Pesan Error]
        SimpanPerubahan[Simpan Perubahan]
        DashUpdate[Dashboard Terupdate]

        ExportPDF --> ProsesPDF
        ProsesPDF --> KembaliDash
        
        KirimFormPetugas --> ValidasiData
        ValidasiData --> CheckValid
        CheckValid -->|Tidak| PesanError
        PesanError --> KelolaPetugas
        CheckValid -->|Ya| SimpanPerubahan
        SimpanPerubahan --> DashUpdate
        DashUpdate --> KembaliDash
    end
```

---



## 4. Usulan Class Diagram

Class Diagram menggambarkan struktur statis sistem dengan menunjukkan kelas-kelas yang ada, atribut dan method masing-masing kelas, serta relasi antar kelas dalam sistem E-Desa, diselaraskan penuh dengan skema database riil (`database.sql`).

```mermaid
classDiagram
    direction TB
    
    class User {
        -int id
        -string nama
        -string nik
        -string email
        -string password
        -string telepon
        -string alamat
        -enum role
        -timestamp created_at
        +login() void
        +logout() void
        +register() void
        +updateProfile() void
        +submitPengajuan() Pengajuan
        +createPetugas() void
        +updatePetugas(id, nama, email, password) void
        +deletePetugas(id) void
    }

    class Pengajuan {
        -int id
        -string no_pengajuan
        -int user_id
        -int jenis_layanan_id
        -string keperluan
        -enum status
        -string catatan_petugas
        -string dokumen_hasil
        -timestamp tanggal_pengajuan
        -timestamp updated_at
        +buatPengajuan() void
        +batalPengajuan() void
        +cekStatus() string
        +getHistory() list
        +updateStatus(status) void
        +updateCatatan(catatan) void
    }

    class JenisLayanan {
        -int id
        -string nama_layanan
        -string deskripsi
        -string syarat_dokumen
        -string template_surat
        -int estimasi_waktu
        -timestamp created_at
        +getDaftarLayanan() list
        +getDetail() JenisLayanan
    }

    class Dokumen {
        -int id
        -int pengajuan_id
        -string nama_dokumen
        -string file_path
        -string tipe_file
        -int ukuran_file
        -timestamp uploaded_at
        +uploadDokumen() void
        +downloadDokumen() file
        +hapusDokumen() void
        +validasiDokumen() boolean
    }

    class Notifikasi {
        -int id
        -int user_id
        -string judul
        -string pesan
        -enum tipe
        -boolean dibaca
        -timestamp created_at
        +kirimNotifikasi() void
        +tandaiDibaca() void
        +getDaftarNotif() list
    }

    class Laporan {
        -string periode
        -int total_pengajuan
        -int selesai
        -int diproses
        -int ditolak
        +generateLaporan() void
        +exportPDF() file
        +getLaporanPeriode() Laporan
    }

    User "1" --> "*" Pengajuan : association
    User "1" --> "*" Notifikasi : association
    JenisLayanan "1" --> "*" Pengajuan : association
    Pengajuan "1" *-- "*" Dokumen : composition (Upload Syarat)
    Pengajuan "*" --> "1" Laporan : association
```

### Keterangan Relasi Class Diagram:
1. **User [1..\*] $\rightarrow$ Pengajuan (Association)**:
   Satu User (Masyarakat) dapat membuat banyak Pengajuan layanan desa. Setiap Pengajuan hanya dimiliki oleh satu User.
2. **JenisLayanan [1..\*] $\rightarrow$ Pengajuan (Association)**:
   Satu Jenis Layanan dapat digunakan pada banyak berkas Pengajuan. Setiap berkas Pengajuan hanya memilih tepat satu Jenis Layanan.
3. **Pengajuan [1..\*] $\rightarrow$ Dokumen (Composition)**:
   Satu Pengajuan memiliki satu atau lebih Dokumen persyaratan (KTP, KK, Surat Pengantar) yang diunggah oleh masyarakat. Dokumen tidak dapat berdiri sendiri tanpa adanya objek Pengajuan induk, sehingga menggunakan relasi kepemilikan kuat (**Composition**).
4. **User [1..\*] $\rightarrow$ Notifikasi (Association)**:
   Satu User dapat menerima banyak Notifikasi terkait perubahan status pengajuan, sedangkan setiap Notifikasi ditujukan secara spesifik kepada satu User.
5. **Pengajuan [\*] $\rightarrow$ Laporan (Association)**:
   Data Pengajuan digunakan sebagai sumber utama penyusunan Laporan pelayanan desa. Satu Laporan merangkum banyak data Pengajuan sesuai parameter periode terpilih.

---

