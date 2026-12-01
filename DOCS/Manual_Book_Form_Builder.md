# BUKU PANDUAN PENGGUNA RESMI (USER MANUAL BOOK)
## DYNAMIC FORM BUILDER & REVISION MANAGER — CHECKSHEET MANAGEMENT SYSTEM (CMS)

![Sampul Buku Panduan Dynamic Form Builder & Revision Manager](FormBuilder/00_cover_manual_book.png)

---

### INFORMASI KONTROL DOKUMEN (*DOCUMENT CONTROL*)

| Atribut Dokumen | Keterangan Resmi |
| :--- | :--- |
| **Judul Dokumen** | Buku Panduan Pengguna (*User Manual Book*) — Dynamic Form Builder & Revision Manager |
| **Kode Dokumen** | `DOC-CMS-FMB-001` |
| **Nama Sistem** | Checksheet Management System (CMS) |
| **Perusahaan** | PT. Foxconn Technologies Indonesia |
| **Versi Dokumen** | Versi 2.0 (Edisi Lengkap — Kapasitas Parameter *Unlimited*, Sub-Matriks, Preset Varian, & Revisi ISO) |
| **Tanggal Efektif** | 30 November 2026 |
| **Pengguna Sasaran** | Administrator Sistem, Tim Quality Control (QC), Process Engineer (PE), & Tim IT / MIS |
| **Klasifikasi Akses** | Dokumen Panduan Resmi Internal Perusahaan |
| **Status Pengujian** | Terverifikasi Otomatis (`47/47 Blackbox QA Test Cases — 100% PASS`) |

#### Riwayat Perubahan Dokumen (*Revision History*)

| Versi | Tanggal | Ringkasan Pembaruan | Disusun Oleh |
| :---: | :---: | :--- | :--- |  
| **1.0** | 25 November 2026 | Rilis perdana modul Form Builder dinamis untuk kategori *Startup*, *Production*, dan *Foregoing*. | Tim Pengembang CMS / MIS |
| **2.0** | 30 November 2026 | Dokumentasi menyeluruh mencakup arsitektur slot parameter **Unlimited (`par001..∞`)**, Desainer Blok Sub-Matriks 1 & 2 tingkat, Estafet Shift `A \| B \| C`, *Smart Upload* (CSV/Excel/PDF), Preset Standar Varian (*Chip/Model*), *Live Preview* 2 Tab, pemulihan Revisi Arsip, dan pintasan Dokumentasi Sistem khusus Admin. | Tim Pengembang CMS / MIS |

---

## KATA PENGANTAR

Buku panduan (*Manual Book*) ini disusun sebagai acuan resmi bagi **Administrator**, **Quality Control (QC)**, **Process Engineer**, serta **Tim IT** di lingkungan **PT. Foxconn Technologies Indonesia** dalam merancang, mengubah, menguji, dan mengelola siklus revisi lembar pemeriksaan digital (*Digital Checksheet*) pada aplikasi **Checksheet Management System (CMS)**.

Dengan hadirnya modul **Dynamic Form Builder & Revision Manager**, pembuatan form checksheet baru maupun perubahan parameter akibat pembaruan dokumen ISO tidak lagi memerlukan penulisan kode program (*hardcode*) oleh programmer. Seluruh pengaturan tata letak tabel, rumus perhitungan otomatis, batas toleransi angka per model/chip, hingga penguncian revisi historis dapat dilakukan secara mandiri melalui antarmuka visual yang terstandarisasi dan diaudit penuh di dalam sistem.

---

## DAFTAR ISI

1. [Bab 1 — Deskripsi Umum & Arsitektur Dynamic Form Builder](#bab-1--deskripsi-umum--arsitektur-dynamic-form-builder)
   - [1.1 Tujuan & Manfaat Utama](#11-tujuan--manfaat-utama)
   - [1.2 Empat Mesin Tata Letak Visual (Visual Layout Engines)](#12-empat-mesin-tata-letak-visual-visual-layout-engines)
   - [1.3 Arsitektur Penyimpanan Kapasitas Unlimited (Hybrid Native + JSON)](#13-arsitektur-penyimpanan-kapasitas-unlimited-hybrid-native--json)
   - [1.4 Aturan Proteksi Slot Sistem pada Kategori Production](#14-aturan-proteksi-slot-sistem-pada-kategori-production)
2. [Bab 2 — Hak Akses, Keamanan Sesi, & Cara Membuka Form Builder](#bab-2--hak-akses-keamanan-sesi--cara-membuka-form-builder)
   - [2.1 Matriks Hak Akses Pengguna](#21-matriks-hak-akses-pengguna)
   - [2.2 Panduan Gambar & Penunjuk Akses Login serta Navigasi](#22-panduan-gambar--penunjuk-akses-login-serta-navigasi)
   - [2.3 Langkah-Langkah Membuka Halaman Form Builder](#23-langkah-langkah-membuka-halaman-form-builder)
   - [2.4 Mekanisme Proteksi Sesi Login Otomatis (Session Guard)](#24-mekanisme-proteksi-sesi-login-otomatis-session-guard)
3. [Bab 3 — Memilih Dokumen Checksheet & Mengenal Bilah Kontrol Utama](#bab-3--memilih-dokumen-checksheet--mengenal-bilah-kontrol-utama)
   - [3.1 Memilih Dokumen dengan Filter Berjenjang 3 Tingkat](#31-memilih-dokumen-dengan-filter-berjenjang-3-tingkat)
   - [3.2 Mengenal Bilah Kontrol Utama (Revision Header & 14 Tombol Fitur)](#32-mengenal-bilah-kontrol-utama-revision-header--14-tombol-fitur)
   - [3.3 Kamus Lengkap 14 Kontrol & Tombol Fitur Utama](#33-kamus-lengkap-14-kontrol--tombol-fitur-utama)
   - [3.4 Mengubah Arah Tabel Checksheet Startup (Menurun vs Mendatar)](#34-mengubah-arah-tabel-checksheet-startup-menurun-vs-mendatar)
4. [Bab 4 — Mengenal 3 Kanvas Visual Builder & Aksi Cepat pada Tabel](#bab-4--mengenal-3-kanvas-visual-builder--aksi-cepat-pada-tabel)
   - [4.1 Kanvas Engine 1: Startup Menurun, Estafet A-B-C, & Blok Sub-Matriks](#41-kanvas-engine-1-startup-menurun-estafet-a-b-c--blok-sub-matriks)
   - [4.2 Kanvas Engine 2: Production Mendatar & Multi-Tabel](#42-kanvas-engine-2-production-mendatar--multi-tabel)
   - [4.3 Kanvas Engine 3: Matriks Grid 2D Posisi Sampel (Foregoing / Precision)](#43-kanvas-engine-3-matriks-grid-2d-posisi-sampel-foregoing--precision)
   - [4.4 Arti Lencana Indikator (Badges) & Tombol Aksi Cepat pada Kanvas](#44-arti-lencana-indikator-badges--tombol-aksi-cepat-pada-kanvas)
5. [Bab 5 — Mengelola Parameter Berjenjang (Rekursif) & Aturan Validasi Cerdas](#bab-5--mengelola-parameter-berjenjang-rekursif--aturan-validasi-cerdas)
   - [5.1 Modal Struktur Parameter Rekursif & Pengaturan Tipe Angka](#51-modal-struktur-parameter-rekursif--pengaturan-tipe-angka)
   - [5.2 Langkah-Langkah Menambah, Mengedit, & Memindahkan Induk Parameter](#52-langkah-langkah-menambah-mengedit--memindahkan-induk-parameter)
   - [5.3 Mengatur Jadwal Shift & Mode Estafet Harian (Shift A | B | C)](#53-mengatur-jadwal-shift--mode-estafet-harian-shift-a--b--c)
   - [5.4 Referensi Lengkap 9 Bentuk Isian Operator (Tipe Input)](#54-referensi-lengkap-9-bentuk-isian-operator-tipe-input)
   - [5.5 Pengaturan Lanjutan Tipe Angka (Min/Max, Rumus NG/Yield, Dual Range, & Multi-Satuan)](#55-pengaturan-lanjutan-tipe-angka-minmax-rumus-ngyield-dual-range--multi-satuan)
   - [5.6 Aturan Kelompok Induk (Gray-Out & Standar Dinamis) serta Auto-Judgment](#56-aturan-kelompok-induk-gray-out--standar-dinamis-serta-auto-judgment)
6. [Bab 6 — Merancang Blok Sub-Matriks Menyamping (Multi-Kolom 1 & 2 Tingkat)](#bab-6--merancang-blok-sub-matriks-menyamping-multi-kolom-1--2-tingkat)
   - [6.1 Fungsi & Kasus Penggunaan Blok Sub-Matriks](#61-fungsi--kasus-penggunaan-blok-sub-matriks)
   - [6.2 Panduan Antarmuka Desainer Blok Sub-Matriks](#62-panduan-antarmuka-desainer-blok-sub-matriks)
   - [6.3 Daftar 6 Template Cepat 1-Klik](#63-daftar-6-template-cepat-1-klik)
   - [6.4 Langkah-Langkah Membuat Blok Sub-Matriks Menyamping](#64-langkah-langkah-membuat-blok-sub-matriks-menyamping)
   - [6.5 Paginasi Cerdas Otomatis pada History & Export Excel](#65-paginasi-cerdas-otomatis-pada-history--export-excel)
7. [Bab 7 — Smart Upload Dokumen Pabrik (CSV / Excel / PDF) & Backup CSV](#bab-7--smart-upload-dokumen-pabrik-csv--excel--pdf--backup-csv)
   - [7.1 Kemampuan Mesin Pembaca Dokumen Otomatis](#71-kemampuan-mesin-pembaca-dokumen-otomatis)
   - [7.2 Panduan Antarmuka Modal Smart Upload & Preview Editable](#72-panduan-antarmuka-modal-smart-upload--preview-editable)
   - [7.3 Langkah-Langkah Import dengan Preview Editable (Direkomendasikan)](#73-langkah-langkah-import-dengan-preview-editable-direkomendasikan)
   - [7.4 Langkah-Langkah Upload Langsung & Unduh Backup CSV](#74-langkah-langkah-upload-langsung--unduh-backup-csv)
8. [Bab 8 — Pengaturan Standar Dinamis: Preset Varian vs Standar per Model](#bab-8--pengaturan-standar-dinamis-preset-varian-vs-standar-per-model)
   - [8.1 Perbedaan Preset Varian (Chip/Resep) vs Standar Model](#81-perbedaan-preset-varian-chipresep-vs-standar-model)
   - [8.2 Mengatur Preset Standar Varian (Model / Tipe Chip / Resep)](#82-mengatur-preset-standar-varian-model--tipe-chip--resep)
   - [8.3 Mengelola Daftar Model & Standar Toleransi per Model](#83-mengelola-daftar-model--standar-toleransi-per-model)
9. [Bab 9 — Catatan SOP, Multi-Tabel, Baris Matriks 2D, Clone Proses, & Resync](#bab-9--catatan-sop-multi-tabel-baris-matriks-2d-clone-proses--resync)
   - [9.1 Panduan Tiga Modal Pendukung Perancangan](#91-panduan-tiga-modal-pendukung-perancangan)
   - [9.2 Mengatur Catatan SOP & Mode Layout Tampilan](#92-mengatur-catatan-sop--mode-layout-tampilan)
   - [9.3 Menambah & Menghapus Bagian / Tabel Baru (+ Tambah Tabel Baru)](#93-menambah--menghapus-bagian--tabel-baru--tambah-tabel-baru)
   - [9.4 Mengelola Baris Posisi Sampel pada Tabel Matriks Grid 2D](#94-mengelola-baris-posisi-sampel-pada-tabel-matriks-grid-2d)
   - [9.5 Menyalin Struktur dari Proses Lain (Clone Form)](#95-menyalin-struktur-dari-proses-lain-clone-form)
   - [9.6 Menarik Ulang Struktur dari File HTML Asli (Resync)](#96-menarik-ulang-struktur-dari-file-html-asli-resync)
10. [Bab 10 — Simulasi Pengujian Tanpa Risiko dengan Live Preview 2 Tab](#bab-10--simulasi-pengujian-tanpa-risiko-dengan-live-preview-2-tab)
    - [10.1 Panduan Antarmuka Modal Live Preview 2 Tab](#101-panduan-antarmuka-modal-live-preview-2-tab)
    - [10.2 Langkah-Langkah Simulasi Pengujian Form Input & Tabel History](#102-langkah-langkah-simulasi-pengujian-form-input--tabel-history)
11. [Bab 11 — Siklus Revisi Dokumen ISO, Mode Arsip (Restore), & Export Hard Code PHP](#bab-11--siklus-revisi-dokumen-iso-mode-arsip-restore--export-hard-code-php)
    - [11.1 Panduan Antarmuka Revisi Arsip & Export Hard Code PHP](#111-panduan-antarmuka-revisi-arsip--export-hard-code-php)
    - [11.2 Prosedur Menaikkan Revisi Dokumen Baru (NAIKKAN REVISI)](#112-prosedur-menaikkan-revisi-dokumen-baru-naikkan-revisi)
    - [11.3 Meninjau Revisi Arsip & Memulihkan Struktur Terdahulu (Restore)](#113-meninjau-revisi-arsip--memulihkan-struktur-terdahulu-restore)
    - [11.4 Menyalin atau Mengunduh Hard Code PHP (100% Read-Only)](#114-menyalin-atau-mengunduh-hard-code-php-100-read-only)
12. [Bab 12 — Praktik Terbaik (Best Practices) & Pemecahan Masalah (FAQ)](#bab-12--praktik-terbaik-best-practices--pemecahan-masalah-faq)
    - [12.1 Daftar Periksa Pra-Rilis sebelum Form Digunakan Operator](#121-daftar-periksa-pra-rilis-sebelum-form-digunakan-operator)
    - [12.2 Tabel Penyelesaian Masalah Umum (Troubleshooting)](#122-tabel-penyelesaian-masalah-umum-troubleshooting)

---

## BAB 1 — DESKRIPSI UMUM & ARSITEKTUR DYNAMIC FORM BUILDER

### 1.1 Tujuan & Manfaat Utama

**Dynamic Form Builder & Revision Manager** adalah pusat kendali perancangan struktur checksheet digital di dalam **Checksheet Management System (CMS)**. Setiap perubahan yang disimpan pada modul ini akan langsung disinkronisasikan secara otomatis ke seluruh alur kerja sistem tanpa perlu mengubah kode sumber aplikasi, meliputi:

1. **Halaman Input Operator (`/input`)** — menampilkan form isian sesuai hierarki parameter, tipe input, aturan wajib isi, kuncian giliran Shift `A | B | C`, validasi warna merah otomatis saat di luar standar (*Out-of-Spec / NG*), hingga perhitungan otomatis *NG*, *Yield (%)*, dan *Auto-Judgment*.
2. **Halaman Riwayat Pemeriksaan (`/history`)** — membentuk header tabel bertingkat (*rowspan/colspan*), merangkai nilai angka beserta satuan dinamis, dan menandai sel merah sesuai revisi yang berlaku pada tanggal pemeriksaan tersebut.
3. **Pusat Persetujuan (`/approve` & `/approval/weekly`)** — menampilkan detail lembar pemeriksaan harian maupun matriks mingguan sesuai struktur revisi dokumen saat transaksi dibuat.
4. **Mesin Ekspor Laporan (`Export Excel` & `Export PDF`)** — mencetak dokumen Excel multi-halaman dan PDF berstandar audit pabrik secara presisi mengikuti tata letak form.

### 1.2 Empat Mesin Tata Letak Visual (*Visual Layout Engines*)

Form Builder mendukung seluruh variasi tata letak dokumen checksheet pabrik melalui empat mesin visual terintegrasi:

| Mesin Visual | Kategori Dokumen | Karakteristik Tata Letak | Contoh Dokumen Pabrik |
| :--- | :--- | :--- | :--- |
| **Engine 1: Startup Menurun (*Vertical Tree + Estafet + Sub-Matrix*)** | `startup` | Daftar item pemeriksaan tersusun menurun ke bawah (`No`, `Start up Check Item`, `Standard`, `Hasil`). Mendukung hierarki berjenjang, pecahan **Estafet 3 Kolom Shift (`A \| B \| C`)**, serta sisipan **Blok Sub-Matriks Menyamping** 1–2 tingkat di tengah form. | `SL-WB-002`, `SL-FT-010`, `FF-WB-009`, `SL-BI-001` |
| **Engine 1B: Startup Mendatar (*Horizontal Startup*)** | `startup_horizontal` | Item parameter Startup tersusun menyamping sebagai kolom tabel mendatar seperti log harian cepat. Dapat dialihkan 1-klik melalui dropdown **Arah Startup**. | Checksheet Startup ringkas berorientasi kolom |
| **Engine 2: Production Mendatar & Multi-Tabel** | `production` | Header parameter berjenjang ke samping (*colspan/rowspan* otomatis) dan mendukung pemecahan menjadi **banyak tabel terpisah (`Tabel 1`, `Tabel 2`, dst.)** dalam satu halaman form. | `SL56-P-LDSM`, `FL18-P-WB`, Checksheet Produksi per Lot/Jam |
| **Engine 3: Matriks Grid 2D Posisi Sampel** | `foregoing` & `production` presisi | Pengukuran berulang pada baris posisi tetap (seperti `X, Y, Z, θ`, `Front 1..Back 2`, atau `Sample 1..5`) yang disilangkan dengan kolom titik ukur (`Point 1..Point 7`) menggunakan kode sufiks otomatis (`par001a`, `par001b`, dst.). | `FF-DB-010`, `SL56-F-*`,Tabel ke-2 `Die Bonding Position` |

### 1.3 Arsitektur Penyimpanan Kapasitas *Unlimited* (*Hybrid Native + JSON*)

Untuk mengakomodasi checksheet pabrik yang memiliki puluhan hingga ratusan sel pengukuran (misalnya blok matriks *Wire Bonding* 8 kolom × banyak baris atau *Standard Sample Holder* 1–8), Form Builder menggunakan arsitektur penyimpanan hibrida tanpa batas (**Unlimited Parameter Slots**):

| Rentang Kode Slot DB | Lokasi Penyimpanan Fisik di Database | Keunggulan Teknis |
| :--- | :--- | :--- |
| **`par001` s/d `par050`** *(Production)*<br>**`par001` s/d `par100`** *(Startup)*<br>**`par001a..j` s/d `par030a..j`** *(Foregoing)* | Kolom fisik asli (*Native Columns*) pada tabel `production`, `startup`, dan `foregoing`. | Kompatibel penuh 100% dengan seluruh data historis lama dan laporan SQL standar. |
| **`par051+` / `par101+` s/d `par999+` (`∞`)** | Kolom JSON terstruktur **`extra_params`** (`LONGTEXT`) pada baris transaksi yang sama. | Menampung ratusan hingga ribuan parameter tambahan secara transparan tanpa perlu menjalankan `ALTER TABLE` di database MySQL setiap kali membuat form besar. |

> **Catatan Transparansi Sistem:** Mesin pembantu terpusat (`ExtraParamsHelper`) secara otomatis menggabungkan (*hydrate*) isi `extra_params` ke dalam array data pembacaan maupun penyimpanan di Controller `Startup`, `Production`, `Foregoing`, `History`, `Approval`, `Export Excel`, dan `Export PDF`. Bagi Admin dan Operator, `par105` atau `par240` bekerja identik sepenuhnya seperti `par001`.

### 1.4 Aturan Proteksi Slot Sistem pada Kategori Production

Khusus pada dokumen kategori **Production**, sistem secara otomatis melindungi **5 kolom khusus milik header/sistem transaksi** agar tidak pernah dipakai atau ditimpa oleh parameter buatan baru di Form Builder:

| Kode Kolom Terproteksi | Peruntukan Sistem Bawaan Production | Perilaku Alokasi Otomatis Form Builder |
| :---: | :--- | :--- |
| `par001` | Identitas Mesin / Slot Sistem Awal | Dilewati otomatis saat alokasi parameter baru (dimulai dari `par002`). |
| `par008` | Kuantitas Masuk Bawaan (*Default Qty In*) | Dilewati otomatis jika belum terpakai. |
| `par009` | Kuantitas Keluar Bawaan (*Default Qty Out*) | Dilewati otomatis jika belum terpakai. |
| `par044` | Slot Ringkasan NG / Evaluasi Sistem | Dilewati otomatis (langsung melompat ke `par046+`). |
| `par045` | Slot Catatan / *Remark* Sistem | Dilewati otomatis (langsung melompat ke `par046+`). |

---

## BAB 2 — HAK AKSES, KEAMANAN SESI, & CARA MEMBUKA FORM BUILDER

### 2.1 Matriks Hak Akses Pengguna

Demi menjaga integritas standar pemeriksaan di lantai produksi, akses ke **Form Builder** dan **Dokumentasi Sistem** dibatasi secara ketat berdasarkan hak akses akun (`session('isadmin')`):

| Peran Pengguna (*User Role*) | Menu `Input`, `History`, `Form Sosialisasi`, `Operations` | Menu `Approval` | Menu `Dokumentasi` & `Form Builder` |
| :--- | :---: | :---: | :---: |
| **Operator Produksi** | Diizinkan | Ditolak | **Ditolak (Disembunyikan & Terkunci)** |
| **Leader / Supervisor Non-Admin** | Diizinkan | Diizinkan | **Ditolak (Disembunyikan & Terkunci)** |
| **Admin / QC / Process Engineer / IT (`isadmin = 1`)** | Diizinkan | Diizinkan | **Diizinkan Penuh** |

Apabila pengguna yang bukan Admin mencoba mengakses alamat `/form-builder` secara langsung melalui bilah alamat peramban (*browser URL*), filter keamanan server akan menolak permintaan tersebut dan mengalihkan pengguna ke halaman `/forbidden`.

### 2.2 Panduan Gambar & Penunjuk Akses Login serta Navigasi

![Akses Login Admin dan Navigasi Menu Form Builder](FormBuilder/01_akses_login_dan_navbar.png)

**Penjelasan Penunjuk Nomor pada Gambar 01:**
1. **Kolom Input `EMPLOYEE ID` & `PASSWORD`**: Tempat memasukkan identitas akun yang memiliki hak akses Administrator / QC.
2. **Tombol `Masuk ke Sistem`**: Memvalidasi kredensial login dan mengaktifkan sesi kerja sesuai peran pengguna.
3. **Menu `Dokumentasi` pada Bilah Navigasi Atas**: Tautan khusus Admin yang terletak tepat di sebelah kiri menu `Form Builder` untuk membuka portal Dokumentasi Sistem secara keseluruhan di tab baru.
4. **Menu Utama `Form Builder`**: Tautan khusus Admin berwarna kuning keemasan untuk masuk ke halaman kerja **Form Builder & Revision Manager**.
5. **Tombol Pintasan `Dokumentasi Sistem`**: Pintasan cepat di sudut kanan atas header Form Builder untuk membuka referensi arsitektur dan alur sistem kapan saja saat merancang form.

### 2.3 Langkah-Langkah Membuka Halaman Form Builder

1. Buka aplikasi **Checksheet Management System (CMS)** melalui peramban web (*Microsoft Edge* atau *Google Chrome* direkomendasikan) dan arahkan ke halaman `/login`.
2. Ketikkan **Employee ID** dan **Password** akun Admin/QC pada kotak isian **(Penunjuk 1)**, kemudian klik tombol **`Masuk ke Sistem`** **(Penunjuk 2)**.
3. Setelah berhasil masuk ke halaman utama, perhatikan bilah navigasi bagian atas (*Navbar*).
4. Klik menu **`Form Builder`** **(Penunjuk 4)** yang berada di sebelah kanan menu **`Dokumentasi`** **(Penunjuk 3)**.
5. Halaman kerja **Form Builder & Revision Manager** siap digunakan.

### 2.4 Mekanisme Proteksi Sesi Login Otomatis (*Session Guard*)

Apabila halaman Form Builder dibiarkan tidak aktif dalam waktu lama hingga sesi login kedaluwarsa, sistem dilengkapi pengaman global **HTTP 401 AJAX Session Guard**:
- Saat Anda menekan tombol simpan atau muat data dalam kondisi sesi habis, sistem **tidak akan gagal diam-diam** atau merusak struktur parameter.
- Sistem akan menampilkan pemberitahuan resmi bahwa sesi login telah berakhir dan langsung mengarahkan layar kembali ke halaman `/login`.

---

## BAB 3 — MEMILIH DOKUMEN CHECKSHEET & MENGENAL BILAH KONTROL UTAMA

### 3.1 Memilih Dokumen dengan Filter Berjenjang 3 Tingkat

Untuk memudahkan pencarian di antara ratusan dokumen checksheet pabrik, Form Builder menggunakan **Filter Berjenjang 3 Tingkat (*3-Level Cascading Filter*)** yang seragam dengan halaman *Input* dan *History*.

![Filter Berjenjang 3 Tingkat Pemilihan Dokumen](FormBuilder/02_filter_pencarian_3_tingkat.png)

**Penjelasan Penunjuk Nomor & Langkah Pemilihan Dokumen (Gambar 02):**
1. **Dropdown `1. Device` (Penunjuk 1)**: Pilih lini produk atau kode *Device* terlebih dahulu (contoh: `SL56`, `FL18`, `SL20`, dll.). Sebelum *Device* dipilih, dropdown ke-2 dan ke-3 dikunci otomatis.
2. **Dropdown `2. Process` (Penunjuk 2)**: Sistem secara otomatis memuat dan mengelompokkan nama proses manufaktur yang terdaftar di bawah *Device* terpilih (contoh: `Wire Bonding`, `Die Bonding`, `Final Test`). Pilih nama proses yang ingin dikelola.
3. **Dropdown `3. Doc. Type` (Penunjuk 3)**: Pilih nomor dokumen checksheet beserta kategori tipenya (`Production`, `Startup`, atau `Foregoing`), misalnya `SL-WB-002 (Startup)`.
4. **Tombol `Load Form` (Penunjuk 4)**: Klik tombol **`Load Form`**. Sistem akan memuat revisi aktif terbaru beserta seluruh struktur parameternya ke dalam kanvas Visual Builder.
   - *Catatan Otomatisasi Awal:* Apabila suatu proses baru pertama kali dibuka di Form Builder dan belum memiliki data di tabel `form_revisions`, sistem secara cerdas membaca file HTML bawaan proses tersebut (jika ada) atau membuatkan wadah Revisi Awal (`Revisi 0` / `01`) secara otomatis.

---

### 3.2 Mengenal Bilah Kontrol Utama (*Revision Header & 14 Tombol Fitur*)

Begitu tombol **`Load Form`** diklik, sistem akan menampilkan panel **Status Dokumen & Bilah Kontrol Utama** tepat di atas kanvas tabel.

![Bilah Kontrol Utama Form Builder dan 14 Tombol Fitur](FormBuilder/03_toolbar_utama_dan_revisi.png)

**Penjelasan Penunjuk Nomor pada Gambar 03:**
1. **Lencana Status Revisi & Pemilih Riwayat Versi**: Menampilkan nomor revisi yang sedang dibuka (merah = Revisi Aktif Terbaru, abu-abu = Revisi Arsip) serta dropdown untuk berpindah melihat versi revisi terdahulu kapan saja.
2. **Pengubah Arah Tabel Startup (`Arah Startup`)**: Khusus dokumen kategori *Startup*, digunakan untuk mengalihkan bentuk tabel antara **Menurun (Vertikal)** dan **Mendatar (Horizontal)**. *(Pada dokumen Production dan Foregoing, posisi ini otomatis berganti menjadi **Bar Pengaturan Model** — lihat Bab 8.3).*
3. **Kelompok Simulasi & Duplikasi (`Live Preview` & `Clone dari Proses Lain`)**: Menguji hasil rancangan form secara interaktif dalam 2 tab simulasi, atau menyalin struktur parameter utuh dari proses lain yang serupa.
4. **Kelompok Standar Varian & Instruksi Kerja (`Preset Varian (Chip / Model)` & `Catatan SOP & Layout`)**: Mengatur standar batas Min/Max berbeda per pilihan Tipe Chip/Model/Resep serta menulis keterangan simbol SOP di kaki checksheet.
5. **Kelompok Kode & Cadangan (`Export / Salin Hard Code` & `Download CSV`)**: Menghasilkan kode PHP siap pakai secara *read-only* dan mengunduh struktur parameter saat ini ke dalam file `.csv`.
6. **Kelompok Impor Cerdas & Sinkronisasi Ulang (`Upload CSV / Excel / PDF` & `Tarik Ulang dari File Asli`)**: Membangun form otomatis dari file dokumen pabrik (`.csv`, `.xlsx`, `.xls`, `.pdf`) atau menarik ulang struktur dari file template HTML bawaan.
7. **Kelompok Konstruksi Struktur & Siklus Revisi (`+ Tambah Tabel Baru`, `Tambah Parameter Utama (Induk)`, & `NAIKKAN REVISI`)**: Menambahkan bagian tabel baru, menambahkan parameter tingkat teratas, atau menerbitkan nomor revisi dokumen ISO baru.

---

### 3.3 Kamus Lengkap 14 Kontrol & Tombol Fitur Utama

Tabel berikut merangkum fungsi spesifik setiap kontrol pada bilah utama agar pengguna dapat memilih alat yang tepat dengan cepat:

| No | Nama Kontrol / Tombol | Ketersediaan | Fungsi Utama | Referensi Bab |
| :-: | :--- | :--- | :--- | :---: |
| 1 | **Dropdown Versi Revisi** | Semua Kategori | Berpindah antara **Revisi Aktif Terbaru** dan **Revisi Arsip** terdahulu. | Bab 11 |
| 2 | **Arah Startup (`Menurun` / `Mendatar`)** | Khusus `Startup` | Mengubah orientasi tabel checksheet Startup secara instan. | Bab 3.4 |
| 3 | **Bar `Model`, `Standar Model`, & `Kelola Model`** | `Production` & `Foregoing` | Mengelola daftar *Model Name* dan mengatur batas toleransi Min/Max maupun status Aktif/OFF per model. | Bab 8.3 |
| 4 | **`Live Preview`** | Semua Kategori | Membuka simulasi interaktif **Form Input Operator** (Tab 1) dan **Tabel History** (Tab 2) tanpa menyimpan ke database produksi. | Bab 10 |
| 5 | **`Clone dari Proses Lain`** | Semua Kategori (Revisi Aktif) | Menyalin seluruh pohon parameter dan catatan SOP dari proses lain ke revisi aktif saat ini dengan pemetaan ulang slot otomatis. | Bab 9.5 |
| 6 | **`Preset Varian (Chip / Model)`** | Semua Kategori | Mengaktifkan dropdown pilihan varian (misal *Normal Chip* vs *Shrink Chip*) yang otomatis mengubah batas Min/Max parameter angka. | Bab 8.2 |
| 7 | **`Catatan SOP & Layout`** | Semua Kategori | Menulis keterangan SOP di bawah tabel dan mengatur mode tampilan (*Standard* vs *Matriks 2D Grid*). | Bab 9.2 |
| 8 | **`Export / Salin Hard Code`** | Semua Kategori | Melihat, menyalin (*copy*), atau mengunduh kode `.php` Input & History secara aman (*100% Read-Only*). | Bab 11.4 |
| 9 | **`Download CSV`** | Semua Kategori | Mengunduh struktur parameter revisi saat ini ke format CSV sebagai cadangan (*backup*) atau template edit massal. | Bab 7.4 |
| 10 | **`Upload CSV / Excel / PDF`** | Semua Kategori (Revisi Aktif) | Mengunggah file CSV, Excel (`.xlsx`/`.xls`), atau PDF digital dengan fitur **Preview Editable** sebelum disimpan. | Bab 7.3 |
| 11 | **`Tarik Ulang dari File Asli`** | Semua Kategori (Revisi Aktif) | Mengatur ulang (*reset*) struktur revisi aktif kembali mengikuti file template HTML bawaan pabrik (jika tersedia). | Bab 9.6 |
| 12 | **`+ Tambah Tabel Baru`** | Semua Kategori (Revisi Aktif) | Membuat bagian tabel tambahan (`Tabel 2`, `Tabel 3`, dst.) dengan pilihan bentuk Mendatar, Matriks Grid 2D, atau Menurun. | Bab 9.3 |
| 13 | **`Tambah Parameter Utama (Induk)`** | Semua Kategori (Revisi Aktif) | Membuka modal pembuat parameter berjenjang untuk menambahkan parameter utama baru pada tabel pertama. | Bab 5.2 |
| 14 | **`NAIKKAN REVISI`** | Semua Kategori (Revisi Aktif) | Mengunci transaksi lama pada revisi lama, menaikkan nomor revisi master proses, dan membuat ruang revisi baru yang bersih. | Bab 11.2 |

---

### 3.4 Mengubah Arah Tabel Checksheet Startup (`Menurun` vs `Mendatar`)

Pada dokumen bertipe **Startup**, Anda dapat menentukan orientasi tabel hanya dengan 1 langkah:
1. Muat dokumen Startup melalui tombol **`Load Form`**.
2. Pada kontrol **`Arah Startup`** di sisi kiri toolbar **(Gambar 03 — Penunjuk 2)**, pilih salah satu opsi:
   - **`Menurun (Vertikal)`**: Bentuk standar lembar Startup pabrik di mana item pemeriksaan berbaris dari atas ke bawah (mendukung Estafet Shift `A | B | C` dan Blok Sub-Matriks).
   - **`Mendatar (Horizontal)`**: Item pemeriksaan disusun menyamping menjadi kolom-kolom tabel seperti lembar pencatatan cepat.
3. Konfirmasikan perubahan saat kotak dialog muncul. Kanvas Visual Builder dan halaman Input Operator akan langsung menyesuaikan arah tabel.

---

## BAB 4 — MENGENAL 3 KANVAS VISUAL BUILDER & AKSI CEPAT PADA TABEL

Kanvas **Visual Builder** dirancang bersifat **WYSIWYG (*What You See Is What You Get*)**: bentuk pengelompokan header, pemisahan kolom shift, dan susunan matriks yang Anda lihat di kanvas mencerminkan bentuk tabel nyata yang akan dihadapi operator di lapangan.

### 4.1 Kanvas Engine 1: Startup Menurun, Estafet A-B-C, & Blok Sub-Matriks

![Kanvas Engine 1 Startup Menurun Estafet dan Sub-Matriks](FormBuilder/04_kanvas_visual_startup_menurun_submatriks.png)

**Penjelasan Penunjuk Nomor pada Gambar 04:**
1. **Indikator Kapasitas Slot DB (`Unlimited ∞`) & Kategori Form**: Menampilkan jumlah slot `parXXX` yang sedang terpakai pada revisi ini, status kapasitas tak terbatas (`Unlimited (∞)`), serta kategori mesin perender aktif (`STARTUP (MENURUN)`).
2. **Banner Status Preset Varian Aktif**: Muncul otomatis apabila form memiliki pengaturan **Preset Varian** (misalnya `Pilih Tipe Chip: Normal Chip (STD) | Shrink Chip (Mini)`), dilengkapi tombol pintas **`Edit Preset Varian`** di sisi kanan. Jika fitur Preset dimatikan sementara namun datanya tersimpan, banner ini berwarna abu-abu sebagai pengingat bahwa data varian tetap aman.
3. **Sel Item Pemeriksaan, Lencana Aturan, & Tombol Aksi Cepat**: Menampilkan judul parameter, indikator aturan (`* Wajib`, `3 Kolom Shift (A | B | C)`), serta deretan tombol aksi cepat (`↑`, `↓`, `+`, `Edit`, `Hapus`).
4. **Baris Pemisah Otomatis Estafet 3 Kolom Shift (`A | B | C`)**: Disisipkan secara otomatis oleh sistem tepat di atas parameter yang menggunakan jadwal **Pecah 3 Kolom Shift (`A | B | C`)** agar operator mengetahui pembagian kolom giliran Shift Pagi (`A`), Sore (`B`), dan Malam (`C`).
5. **Pratinjau Grid Blok Sub-Matriks 2-Tingkat**: Menampilkan struktur matriks menyamping secara utuh di dalam tabel Startup, lengkap dengan header grup tingkat 1 (`LD`, `MS 1`, `MS 2`, `PD`), sub-kolom tingkat 2 (`Head A`, `Head B`), baris sub-item (`SEARCH HEIGHT`, `POWER`, `FORCE`), kode slot `[par003]`..`[par026]`, serta batas `Min | Max` masing-masing sel.

---

### 4.2 Kanvas Engine 2: Production Mendatar & Multi-Tabel

![Kanvas Engine 2 Production Mendatar dan Multi-Tabel](FormBuilder/05_kanvas_visual_production_multitabel.png)

**Penjelasan Penunjuk Nomor pada Gambar 05:**
1. **Bar Pengaturan Model (`Model`, `Standar Model`, & `Kelola Model`)**: Memungkinkan pemilihan model produk (contoh: daftar 46 model pada `SL56-P-LDSM`) untuk melihat pratinjau batas toleransi per model langsung di atas header tabel, mengubah standar toleransi, atau menambah/menghapus daftar model.
2. **Bilah Kontrol Multi-Tabel (`Tabel 1`, `Tabel 2`, dst.)**: Setiap bagian tabel memiliki judul tersendiri, tombol **`+ Tambah Parameter di Tabel N`** untuk menambah kolom baru khusus pada tabel tersebut, dan tombol **`Hapus Tabel N`** (untuk `Tabel 2` ke atas) guna menghapus satu bagian tabel sekaligus.
3. **Header Kolom Parameter Berjenjang (*Multi-Level Colspan/Rowspan*)**: Sistem menghitung penggabungan sel induk (`Quantity` → `IN` & `OUT`, atau `Die Bonding Position*` → `LD Chip & SM` → `Point 1..Point 3`) secara otomatis, dilengkapi tombol geser urutan kiri/kanan (`←` / `→`) langsung pada setiap header.
4. **Baris Pratinjau Slot DB & Aturan Kolom**: Menampilkan kode kolom penyimpanan (`[par013]`, `[par014]`), bentuk komponen input, batas toleransi `Min | Max`, opsi satuan, hingga rumus otomatis `NG` / `Yield (%)`.

---

### 4.3 Kanvas Engine 3: Matriks Grid 2D Posisi Sampel (*Foregoing / Precision*)

![Kanvas Engine 3 Matriks Grid 2D Posisi Sampel Foregoing](FormBuilder/06_kanvas_visual_foregoing_matriks2d.png)

**Penjelasan Penunjuk Nomor pada Gambar 06:**
1. **Header Kolom Posisi Sampel (`Sample` / `Pos`) & Tombol Ubah Judul**: Menampilkan judul kolom paling kiri tempat nama posisi sampel berada. Klik ikon pensil kuning di sebelahnya untuk mengganti teks header (misalnya dari `Sample` menjadi `Pos` atau `Titik Ukur`).
2. **Tombol `+ Tambah Baris`**: Menambahkan baris posisi pengukuran baru ke bawah matriks (contoh: menambah `Sample 6` atau sumbu `θ`), di mana sistem otomatis membuatkan sel input untuk seluruh kolom parameter yang ada di tabel tersebut.
3. **Sel Baris Posisi Sampel (`X`, `Y`, `Z`, `θ`)**: Setiap baris sampel memiliki tombol panah geser atas/bawah (`↑` / `↓`), tombol pensil kuning (**Edit Nama Baris**), dan tombol merah (**Hapus Baris**).
4. **Header Kolom Parameter Ukur (`Point 1 (μm)`, dst.)**: Mengatur tipe input atau toleransi pada satu header kolom akan **otomatis menyinkronkan pengaturan ke seluruh sel baris sampel di bawah kolom tersebut** (`[par001a]`, `[par001b]`, `[par001c]`, `[par001d]`).

---

### 4.4 Arti Lencana Indikator (*Badges*) & Tombol Aksi Cepat pada Kanvas

| Lencana / Tombol pada Kanvas | Arti & Perilaku pada Halaman Operasional |
| :--- | :--- |
| **`[ par002 ]` / `[ par125 ]`** | Kode slot penyimpanan parameter di database (slot fisik maupun slot *unlimited* `extra_params`). |
| **`* Wajib`** *(Merah)* | Kolom wajib diisi oleh operator sebelum tombol *Submit* diizinkan menyimpan form. |
| **`Read-Only`** *(Abu-abu)* | Kolom dikunci dari ketikan manual karena nilainya dihitung otomatis oleh rumus sistem. |
| **`3 Kolom Shift (A \| B \| C)`** *(Biru)* | Parameter dipecah menjadi 3 kolom giliran harian (`parXXX`, `parXXX_b`, `parXXX_c`) dengan sistem estafet satu lembar per hari. |
| **`Shift A Saja (1x/Hari)`** *(Kuning)* | Parameter hanya wajib diisi pada awal hari kerja (Shift A); pada Shift B & C otomatis dikunci dengan keterangan *Diisi Shift A*. |
| **`Sub-Matriks M Baris × N Kolom`** *(Ungu)* | Parameter berupa blok tabel matriks menyamping multi-kolom di dalam baris Startup. |
| **`Isi Salah Satu (Gray-Out)`** *(Kuning Gelap)* | Jika operator mengisi salah satu sub-parameter di bawah kelompok induk ini, sub-parameter saudara lainnya otomatis dikunci (*gray-out*). |
| **`Dropdown Std: ...`** *(Biru Muda)* | Kelompok induk memiliki dropdown penentu batas minimum dinamis di atas tabel form. |
| **`Auto NG (In-Out)` / `Auto Yield (%)`** *(Hijau)* | Nilai kolom dihitung seketika (*real-time*) saat operator mengetik angka pada kolom acuan *In* dan *Out*. |
| **`Auto OK/NG`** *(Biru Tua)* | Dropdown kelulusan otomatis berubah menjadi `✔` (OK) atau `✖` (NG) mengikuti status merah/tidaknya parameter target evaluasi. |
| **Tombol Panah `↑` `↓` atau `←` `→`** | Menggeser urutan baris (pada form menurun) atau urutan kolom (pada form mendatar) cukup dengan 1 klik. |
| **Tombol Hijau `+`** | Menambahkan **Sub-Parameter (Anak)** langsung di bawah kelompok/header parameter tersebut. |
| **Tombol Kuning `Edit` (Pensil)** | Membuka **Modal Struktur & Aturan Parameter** untuk mengedit pohon parameter beserta seluruh validasinya. |
| **Tombol Merah `Hapus` (Tempat Sampah)** | Menghapus parameter tersebut (apabila yang dihapus adalah kelompok induk, seluruh sub-parameter di bawahnya ikut terhapus setelah konfirmasi). |

---

## BAB 5 — MENGELOLA PARAMETER BERJENJANG (REKURSIF) & ATURAN VALIDASI CERDAS

Keunggulan inti Form Builder adalah kemampuannya menyusun **pohon parameter rekursif tanpa batas kedalaman** (`Tingkat 1` → `Tingkat 2` → `Tingkat 3` → `Tingkat 4` → dst.) di dalam satu jendela dialog terpadu. Setiap kartu tingkatan diberi garis warna berbeda di sisi kiri (Biru = Tingkat 1, Hijau = Tingkat 2, Oranye = Tingkat 3, Ungu = Tingkat 4, Merah = Tingkat 5) agar struktur bersarang sangat mudah dibaca.

### 5.1 Modal Struktur Parameter Rekursif & Pengaturan Tipe Angka

![Modal Struktur Parameter Rekursif dan Pengaturan Tipe Angka](FormBuilder/07_modal_parameter_rekursif_dan_aturan_angka.png)

**Penjelasan Penunjuk Nomor pada Gambar 07:**
1. **Kotak `Posisi Induk Parameter Ini` (Muncul Saat Mode Edit)**: Memungkinkan Anda memindahkan seluruh blok parameter yang sedang diedit menjadi parameter utama paling atas, atau memindahkannya masuk ke bawah kelompok induk lain tanpa perlu menghapus dan membuat ulang.
2. **Identitas Parameter, Mode Kolom & Jadwal Shift, serta Urutan**: Tempat mengisi nama parameter/header, memilih aturan jadwal shift (**1 Kolom Penuh — Setiap Shift**, **Khusus Shift A**, atau **Pecah 3 Kolom Shift A | B | C**), serta angka urutan tampil.
3. **Tombol `+ Tambah Sub-Parameter (Tingkat N+1)`**: Mengubah parameter saat ini menjadi **Header Kelompok Induk** dan menambahkan kartu sub-parameter baru tepat di bawahnya. Anda dapat menekan tombol ini berulang kali untuk membuat cabang sebanyak yang dibutuhkan.
4. **Pengaturan Daun Input (*Leaf Settings*)**: Muncul otomatis pada parameter ujung (*leaf*) yang tidak memiliki sub-parameter di bawahnya. Berisi pilihan **Bentuk Isian Operator (9 tipe)**, **Isi Teks Statis / Keterangan Standar**, **Kode Kolom DB** (otomatis `Auto (parXXX)` — tidak perlu diketik manual), serta centang **Wajib Diisi (`*`)** dan **Read-Only**.
5. **Panel Pengaturan Khusus Tipe Angka (`Angka`)**: Muncul otomatis ketika Bentuk Isian Operator dipilih **`Angka (Ukuran / Qty / Tekanan)`**, mencakup pengaturan **Batas Minimum (Min)**, **Batas Maksimum (Max)**, **Hitung Otomatis (NG / Yield %)** beserta kode kolom acuan *In/Out*, **Presisi Desimal (Step)**, **Rentang Ganda (*Dual Range*)**, dan **Dropdown Multi-Satuan**.

---

### 5.2 Langkah-Langkah Menambah, Mengedit, & Memindahkan Induk Parameter

#### A. Menambahkan Parameter Baru (Tunggal maupun Berjenjang)
1. Klik tombol hijau **`Tambah Parameter Utama (Induk)`** pada bilah kontrol utama (atau klik **`+ Tambah Parameter di Tabel N`** jika form memiliki banyak tabel).
2. Ketik judul parameter pada kotak **`Nama Kolom / Parameter (Tingkat 1)`** (contoh: `@ Checking of Air Pressure`).
3. Pilih aturan jadwal shift pada **`Mode Kolom & Jadwal Shift`** (khusus dokumen *Startup*).
4. **Jika parameter langsung diisi oleh operator (tidak punya sub-bagian):**
   - Pilih **Bentuk Isian Operator** (misalnya `Angka` atau `Dropdown OK / NG`).
   - Ketik teks spesifikasi SOP pada **`Isi Teks Statis / Keterangan Standar`** (contoh: `0.35 ~ 0.45 MPa`). Teks ini akan tampil di kolom *Standard* (pada Startup) atau sebagai petunjuk standar di bawah kotak input.
   - Biarkan **`Kode Kolom DB`** kosong (`Auto (parXXX)`) agar sistem mengalokasikan slot kosong berikutnya secara aman.
   - Centang **`Wajib Diisi (*)`** apabila parameter tidak boleh dikosongkan operator.
5. **Jika parameter memiliki sub-bagian berjenjang (misal: `Bonding Parameter` → `LD` → `Power` → `Pad` & `Lead`):**
   - Klik tombol **`+ Tambah Sub-Parameter (Tingkat 2)`** **(Gambar 07 — Penunjuk 3)**.
   - Kartu Tingkat 1 otomatis beralih menjadi *Header Kelompok Induk*, dan kartu hijau **Tingkat 2** muncul di bawahnya.
   - Anda dapat terus menekan **`+ Tambah Sub-Parameter (Tingkat 3)`** di dalam kartu Tingkat 2 untuk membuat kedalaman berikutnya hingga level ujung (*leaf*) tempat operator mengisi nilai.
6. Klik tombol biru **`Simpan Seluruh Struktur`** di pojok kanan bawah modal.

#### B. Memindahkan Parameter ke Kelompok Induk Lain
1. Klik ikon kuning **`Edit`** (pensil) pada parameter yang ingin dipindahkan.
2. Pada bagian paling atas modal, buka dropdown **`Posisi Induk Parameter Ini`** **(Gambar 07 — Penunjuk 1)**.
3. Pilih **`-- Jadikan Parameter Utama (Paling Atas / Kiri) --`** untuk mengangkatnya menjadi kolom/baris mandiri, atau pilih nama kelompok induk tujuan.
4. Klik **`Simpan Seluruh Struktur`**.

---

### 5.3 Mengatur Jadwal Shift & Mode Estafet Harian (`Shift A | B | C`)

Pada dokumen kategori **Startup**, tersedia tiga pilihan jadwal pemeriksaan pada dropdown **`Mode Kolom & Jadwal Shift`** (dan aturan yang dipilih pada induk akan otomatis diwariskan ke seluruh sub-parameter di bawahnya):

1. **`1 Kolom Penuh — Setiap Shift (Default)`**: Ditampilkan sebagai 1 kolom input penuh. Setiap kali form dibuka pada shift baru, operator mengisi pemeriksaan untuk shift tersebut.
2. **`1 Kolom Penuh — Khusus Shift A (1x Sehari)`**: Hanya aktif dan dapat diisi ketika giliran **Shift A** (awal hari operasional). Ketika form dibuka pada Shift B atau Shift C, kolom ini otomatis dikunci dengan penanda *Diisi Shift A* sehingga operator Shift B/C tidak perlu mengisinya ulang.
3. **`Pecah 3 Kolom Shift (A | B | C) — Estafet Harian`**:
   - Membagi area input parameter menjadi **3 kolom berdampingan (`A`, `B`, dan `C`)** yang disimpan ke slot `parXXX`, `parXXX_b`, dan `parXXX_c` dalam **satu baris rekaman harian yang sama** per mesin dan tanggal kerja (*Workdate*).
   - **Cara Kerja Estafet di Halaman Input Operator:**
     - Pada awal hari kerja, **Kolom Shift A** terbuka sebagai *Giliran Aktif*, sedangkan Kolom B dan C terkunci (*Menunggu Shift*).
     - Begitu operator Shift A menyimpan form, pada pembukaan berikutnya di hari kerja yang sama sistem otomatis memuat kembali nilai Shift A secara *read-only* dan membuka **Kolom Shift B** sebagai *Giliran Aktif* (dilanjutkan ke **Kolom Shift C** setelah Shift B tersimpan).
     - Apabila mesin tidak beroperasi pada Shift A (*Mesin Off*), tersedia tombol **`Mesin Off di Shift A? Lewati ke Kolom B`** agar operator Shift B tetap dapat memulai pengisian di Kolom B dengan tertib.

---

### 5.4 Referensi Lengkap 9 Bentuk Isian Operator (*Tipe Input*)

| No | Pilihan Bentuk Isian Operator | Kode Sistem | Tampilan & Perilaku di Halaman Input Operator |
| :-: | :--- | :---: | :--- |
| 1 | **Angka (Ukuran / Qty / Tekanan)** | `number` | Kotak input numerik dengan validasi otomatis terhadap Batas Min/Max, *Dual Range*, *Model Standard*, *Preset Varian*, rumus otomatis NG/Yield, serta opsi Multi-Satuan. Angka di luar batas langsung berwarna **merah tebal**. |
| 2 | **Teks Bebas (Lot No / Catatan)** | `text` | Kotak teks satu baris untuk mengetikkan Nomor Lot, ID Material, kode *Capillary*, atau keterangan singkat. |
| 3 | **Dropdown OK / NG (`✔` / `✖`)** | `dropdown_ok_ng` | Pilihan cepat simbol lulus **`✔`** (OK) atau tidak lulus **`✖`** (NG). Pilihan `✖` otomatis ditandai warna merah dan memicu status NG pada *Auto-Judgment*. |
| 4 | **Dropdown Pilihan Sendiri (Custom)** | `dropdown_custom` | Menampilkan daftar pilihan kustom yang Anda ketikkan dipisahkan tanda koma (contoh: `-, V, A, CP, WP` atau `Normal, Repair, Cleaning`). |
| 5 | **Judgment Otomatis (`✔ OK / ✖ NG`)** | `auto_judgment` | Kolom evaluasi kelulusan otomatis (*Read-Only*). Otomatis bernilai **`✔`** jika seluruh parameter target terisi sesuai standar, atau **`✖`** merah seketika jika ada satu saja parameter target yang bernilai NG/merah. |
| 6 | **Centang Ceklis OK (`✔`)** | `checkbox_ok` | Kotak centang (*checkbox*) sederhana untuk konfirmasi langkah pembersihan/pengecekan visual telah dilaksanakan. |
| 7 | **Tanggal (Date Picker)** | `date` | Pemilih tanggal kalender standar (`YYYY-MM-DD`), ideal untuk pencatatan tanggal penggantian komponen berkala. |
| 8 | **Waktu / Jam (Time Picker)** | `time` | Pemilih jam digital (`HH:MM`), ideal untuk mencatat jam mulai/selesai proses inspeksi. |
| 9 | **Paragraf Panjang (Remark / Problem)** | `textarea` | Kotak teks multi-baris yang lega untuk menuliskan kronologi kendala mesin atau tindakan perbaikan (*corrective action*). |

---

### 5.5 Pengaturan Lanjutan Tipe Angka (`Min/Max`, Rumus `NG/Yield`, `Dual Range`, & `Multi-Satuan`)

Ketika Anda memilih bentuk isian **`Angka (Ukuran / Qty / Tekanan)`**, Anda dapat mengombinasikan fitur validasi lanjutan berikut **(Gambar 07 — Penunjuk 5)**:

1. **Batas Minimum (`Min`) & Batas Maksimum (`Max`) — Mendukung Angka Desimal & Negatif**:
   - Isi salah satu atau keduanya (contoh: `Min = 0.35`, `Max = 0.45`, atau angka negatif seperti `Min = -15`, `Max = 15`, maupun batas maksimum saja seperti `Max = -0.085` kPa untuk tekanan vakum).
   - Kosongkan kotak `Min` jika parameter hanya memiliki batas atas (`≤ Max`), atau kosongkan `Max` jika hanya memiliki batas bawah (`≥ Min`).
2. **Hitung Otomatis (`NG` / `Yield %`)**:
   - Pilih **`Hitung NG Otomatis (In dikurangi Out)`** untuk menghitung selisih kuantitas gagal secara otomatis:
     $$\text{NG} = \text{Qty In} - \text{Qty Out}$$
   - Pilih **`Hitung Yield % Otomatis (Out dibagi In × 100)`** untuk menghitung persentase kelulusan secara otomatis:
     $$\text{Yield (\%)} = \left(\frac{\text{Qty Out}}{\text{Qty In}}\right) \times 100$$
   - Ketikkan kode slot parameter sumber pada kotak **`Kolom Acuan "In"`** (misal `par013`) dan **`Kolom Acuan "Out"`** (misal `par014`). Kolom rumus otomatis berubah menjadi *Read-Only* agar tidak bisa dimanipulasi manual.
3. **Presisi Desimal (`Step`)**:
   - Pilih `Bebas (any)` untuk mengizinkan berapa pun angka di belakang koma, `Bilangan Bulat (1)` khusus kuantitas utuh (*pcs/point*), atau `0.1` / `0.01` / `0.001` sesuai ketelitian alat ukur.
4. **Rentang Ganda (*Dual Range / Toleransi Pecah*)**:
   - Digunakan apabila suatu parameter memiliki **dua rentang kelulusan terpisah** (misalnya lulus jika berada di antara `40~60` **ATAU** di antara `25~45`).
   - Cukup ketikkan 4 angka dipisahkan koma dengan format `Min1,Max1,Min2,Max2` (contoh: `40,60,25,45`).
5. **Dropdown Multi-Satuan Angka (Tampil Menyatu di History)**:
   - Klik tombol hijau **`+ Tambah Satuan`** apabila alat ukur di lapangan memiliki lebih dari satu satuan (misalnya sebagian mesin berlabel `MPa` dengan standar `0.35 ~ 0.45` dan mesin lain berlabel `kPa` dengan standar `350 ~ 450`).
   - Masukkan nama satuan beserta batas `Min` dan `Max` khusus satuan tersebut. Saat operator mengganti satuan di sebelah kotak angka, batas validasi merah otomatis menyesuaikan satuan terpilih, dan pada tabel *History* nilainya digabung rapi (contoh: `0.40 MPa` atau `400 kPa`).

---

### 5.6 Aturan Kelompok Induk (*Gray-Out* & Standar Dinamis) serta *Auto-Judgment*

![Aturan Kelompok Induk Gray-Out Standar Dinamis dan Auto-Judgment](FormBuilder/08_modal_aturan_induk_dan_auto_judgment.png)

**Penjelasan Penunjuk Nomor pada Gambar 08:**
1. **Dua Saklar Aturan Khusus Kelompok Induk**: Muncul otomatis pada setiap kartu parameter yang memiliki minimal satu sub-parameter di bawahnya.
2. **Panel Konfigurasi `Dropdown Penentu Standar Minimum`**: Mengatur daftar pilihan jenis chip/material yang langsung mengubah teks dan batas minimum sub-parameter ketika dipilih oleh operator.
3. **Sub-Parameter Bertipe `Judgment Otomatis (✔ OK / ✖ NG)`**: Menentukan kelulusan blok maupun keseluruhan checksheet secara otomatis tanpa pilih manual.
4. **Checklist Pemilihan Parameter Target Evaluasi**: Memilih secara spesifik parameter mana saja yang diawasi oleh kolom *Judgment Otomatis* tersebut, lengkap dengan tombol **`Centang Semua`** dan **`Reset Pilihan`**.

#### Langkah-Langkah Mengatur Aturan Kelompok Induk & *Auto-Judgment*:
1. **Mengaktifkan Mode Isi Salah Satu (*Exclusive Gray-Out*):**
   - Buka parameter induk yang memiliki beberapa pilihan jalur input (contoh: parameter suhu yang memiliki sub-kolom `Setting A` dan `Setting B` di mana operator hanya boleh mengisi salah satu).
   - Centang kotak **`Hanya boleh diisi salah satu sub-parameter di bawahnya (Yang lain otomatis Gray Out)`** **(Penunjuk 1)**.
   - Di halaman Input Operator, begitu operator mengetik nilai pada salah satu sub-parameter, sub-parameter lainnya di kelompok tersebut otomatis terkunci (*disabled / gray-out*), dan akan terbuka kembali jika isian dihapus.
2. **Mengaktifkan Dropdown Penentu Standar Minimum Dinamis:**
   - Centang kotak **`Gunakan Dropdown Penentu Standar Minimum`** **(Penunjuk 1)**.
   - Isi **Judul Dropdown di Atas Tabel** (contoh: `Jenis SM-Chip`), **Teks Awalan** (`Min:`), dan **Satuan Akhiran** (`N`) **(Penunjuk 2)**.
   - Klik **`+ Tambah Pilihan Standar`** untuk mengatur pasangan label pilihan, nilai kiriman, dan batas angka minimumnya (contoh: `350 um` → batas minimum `2.8` N; `450 um` → `3.6` N; `850 um` → `8.7` N).
3. **Mengatur Parameter Judgment Otomatis (`✔ OK / ✖ NG`):**
   - Tambahkan parameter baru (misalnya `Judgment Start Up *` di bagian akhir form atau `Judgment Kelompok *` di dalam suatu blok), lalu pilih Bentuk Isian Operator **`Judgment Otomatis (✔ OK / ✖ NG)`** **(Penunjuk 3)**.
   - Pada dropdown **`Cakupan Target Parameter Yang Dievaluasi`**, pilih:
     - **`Evaluasi Semua Parameter di Form Ini (*)`** — jika kolom ini merupakan kesimpulan akhir seluruh lembar checksheet.
     - **`Pilih Parameter Tertentu Saja (Checklist)...`** — jika Anda hanya ingin mengevaluasi beberapa parameter tertentu **(Penunjuk 4)**, misalnya pada checksheet yang memiliki 2 kolom Judgment terpisah per blok mesin.
4. Klik **`Simpan Seluruh Struktur`**.

---

## BAB 6 — MERANCANG BLOK SUB-MATRIKS MENYAMPING (MULTI-KOLOM 1 & 2 TINGKAT)

### 6.1 Fungsi & Kasus Penggunaan Blok Sub-Matriks

Banyak checksheet *Startup* di lantai produksi memiliki bentuk hibrida: sebagian besar barisnya hanya berisi 1 kolom nilai, namun di tengah-tengah dokumen terdapat **satu blok parameter kompleks yang memecah kolom menjadi 2 hingga 8+ kolom ke samping sekaligus memiliki beberapa baris sub-item ke bawah**. Contoh nyatanya meliputi:
- **Wire Bonding (`SL-WB-002`)**: Item `@ Checking of bonding parameter` memiliki 4 grup induk (`LD`, `MS 1`, `MS 2`, `PD`) × masing-masing 2 sub-kolom (`Head A`, `Head B`) = **8 kolom menyamping**, dikalikan baris `SEARCH HEIGHT`, `POWER`, `TIME`, `FORCE`, dst.
- **Final Test (`SL-FT-010`)**: Item `* Standard Sample Measurement` memiliki **8 baris Holder (`1` s/d `8`)** × **2 kolom menyamping (`In side` & `Out side`)**.
- **Burn-In & Periodical Check**: Daftar nomor sampel `1..8` dengan pasangan kolom **`Box ID` + `J (OK/NG)`**, atau daftar perawatan berkala dengan pasangan kolom **`Date` + `Judgment (J)`**.

Fitur **Blok Sub-Matriks Menyamping** menyelesaikan seluruh pola di atas secara visual dan mengalokasikan slot `parXXX` *Unlimited* secara otomatis untuk setiap sel matriks (`Baris × Kolom`).

---

### 6.2 Panduan Antarmuka Desainer Blok Sub-Matriks

![Desainer Blok Sub-Matriks Menyamping Multi-Kolom](FormBuilder/09_modal_desainer_sub_matriks.png)

**Penjelasan Penunjuk Nomor pada Gambar 09:**
1. **Saklar `Jadikan Blok Sub-Matriks Menyamping`**: Mengaktifkan panel perancang matriks menyamping pada parameter Startup Tingkat 1 yang sedang dibuka.
2. **Deretan 6 Tombol `Template Cepat (1-Klik)`**: Mengisi susunan kolom dan baris standar pabrik secara instan hanya dengan satu klik tanpa perlu mengetik kolom satu per satu dari nol.
3. **Bagian `1. Daftar Kolom Menyamping (1 atau 2 Tingkat)`**: Tabel pendefinisi kolom matriks. Jika kolom **`Grup Induk (Opsional)`** diisi (misal `LD` pada dua baris berturut-turut dengan sub-kolom `Head A` dan `Head B`), sistem otomatis menggabungkan (*colspan*) header `LD` menjadi **Header Matriks 2 Tingkat**. Jika dikosongkan, sistem merender **Header Matriks 1 Tingkat**.
4. **Bagian `2. Daftar Baris Sub-Item`**: Daftar baris pengukuran ke bawah (contoh: `SEARCH HEIGHT`, `POWER`, `FORCE` atau nomor sampel `1` s/d `8`), dilengkapi kolom keterangan standar/satuan per baris dan tombol **`Min/Max (N Sel)`**.
5. **Panel Rincian Sel per Baris & Tombol `Samakan Min/Max`**: Menampilkan kode `parXXX` yang dialokasikan untuk tiap pertemuan baris-kolom beserta kotak isian `Min`, `Max`, dan `Rentang Ganda` per sel. Tombol **`Samakan Min/Max`** menyalin nilai `Min/Max` dari kolom pertama ke seluruh kolom lain pada baris tersebut dalam 1 klik.

---

### 6.3 Daftar 6 Template Cepat 1-Klik

| Nama Tombol Template Cepat | Struktur Header Kolom | Baris Bawaan | Cocok untuk Dokumen |
| :--- | :--- | :--- | :--- |
| **`8 Kolom (SL-WB-002: LD/MS1/MS2/PD Head A-B)`** | **2 Tingkat**: `LD`, `MS 1`, `MS 2`, `PD` × masing-masing `Head A`, `Head B` (Tipe Angka) | `SEARCH HEIGHT`, `POWER`, `TIME`, `FORCE` | Wire Bonding 2-Head (`SL-WB-002`) |
| **`6 Kolom (LD/MS/PD 1st-2nd)`** | **2 Tingkat**: `LD`, `MS`, `PD` × masing-masing `1st`, `2nd` (Tipe Angka) | `POWER`, `TIME`, `PRESS` | Wire Bonding ikatan ke-1 & ke-2 |
| **`3 Kolom (LD/MS/PD)`** | **1 Tingkat**: `LD`, `MS`, `PD` (Tipe Angka) | `POWER`, `TIME`, `PRESS` | Wire Bonding 3 titik standar |
| **`2 Kolom (In/Out side)`** | **1 Tingkat**: `In side`, `Out side` (Tipe Teks / dapat diubah ke Angka) | Baris `1` s/d `8` (Judul: `Holder`) | Final Test Sample Holder (`SL-FT-010`) |
| **`2 Kolom (Box ID + J)`** | **1 Tingkat**: `Box ID` (Teks) + `J` (Dropdown OK/NG) | Baris `1` s/d `8` (Judul: `No`) | Burn-In / Oven Checksheet |
| **`2 Kolom (Date + J)`** | **1 Tingkat**: `Date` (Tanggal) + `Judgment (J)` (Dropdown Custom `-, V, A, CP, WP`) | 2 baris item perawatan berkala | Pemeriksaan Periodik Bulanan/Mingguan |

---

### 6.4 Langkah-Langkah Membuat Blok Sub-Matriks Menyamping

1. Muat dokumen bertipe **Startup** (`Menurun`), lalu klik tombol hijau **`Tambah Parameter Utama (Induk)`** (atau klik **`Edit`** pada item Startup yang sudah ada).
2. Ketik nama item pemeriksaan pada **`Nama Kolom / Parameter (Tingkat 1)`** (contoh: `@ Checking of bonding parameter` atau `* Standard Sample Measurement`).
3. Aktifkan saklar **`Jadikan Blok Sub-Matriks Menyamping`** **(Gambar 09 — Penunjuk 1)**.
4. Klik salah satu tombol **`Template Cepat (1-Klik)`** **(Penunjuk 2)** yang paling mendekati bentuk dokumen Anda, atau rancang secara kustom:
   - Pada **`1. Daftar Kolom Menyamping`** **(Penunjuk 3)**, klik **`+ Tambah Kolom`** untuk menambah kolom ke samping. Isi *Grup Induk* hanya bila dokumen memiliki header grup 2 tingkat, isi *Label Sub-Kolom*, pilih *Tipe Input* (`Angka`, `OK / NG`, `Teks`, `Dropdown Custom`, `Tanggal`, atau `Waktu`), dan centang *Wajib* bila diperlukan.
   - Pada **`2. Daftar Baris Sub-Item`** **(Penunjuk 4)**, klik **`+ Tambah Baris`** untuk menambahkan baris pengukuran sebanyak yang dibutuhkan (tidak terbatas — seluruh sel otomatis diberi slot `parXXX` *Unlimited*).
5. Untuk mengatur batas toleransi angka pada suatu baris, klik tombol **`Min/Max (N Sel)`** di sebelah kanan baris tersebut **(Penunjuk 4)**:
   - Panel rincian sel akan terbuka **(Penunjuk 5)**.
   - Jika seluruh kolom di baris tersebut memiliki standar yang sama, cukup isi `Min` dan `Max` pada baris paling atas lalu klik **`Samakan Min/Max`**.
   - *(Tips: Jika batas Min/Max berubah-ubah mengikuti Tipe Chip atau Model, Anda boleh mengosongkan Min/Max di sini dan mengaturnya secara terpusat melalui fitur **Preset Varian** pada Bab 8.2).*
6. Klik tombol **`Simpan Seluruh Struktur`**.

### 6.5 Paginasi Cerdas Otomatis pada History & Export Excel

Apabila sebuah form Startup memiliki blok Sub-Matriks yang lebar (misalnya 8 kolom per rekaman), menampilkan 7 hari penuh dalam satu lembar kertas akan membuat kolom terlalu sempit saat dicetak. Oleh karena itu, mesin **Export Excel** dan tampilan **History** dilengkapi rumus pembagi halaman otomatis:
$$\text{Rekaman Maksimum per Halaman} = \max\left(1,\ \left\lfloor \frac{32}{\text{Jumlah Kolom per Rekaman}} \right\rfloor\right)$$
Sebagai contoh, untuk blok Sub-Matriks 8 kolom (`floor(32 / 8) = 4`), sistem otomatis membagi cetakan Excel menjadi **4 rekaman per lembar halaman** lengkap dengan pengulangan kop dokumen resmi di setiap halaman berikutnya sehingga hasil cetak selalu rapi dan terbaca jelas.

---

## BAB 7 — SMART UPLOAD DOKUMEN PABRIK (CSV / EXCEL / PDF) & BACKUP CSV

### 7.1 Kemampuan Mesin Pembaca Dokumen Otomatis

Bagi tim QC atau Engineer yang sudah memiliki file checksheet asli dari departemen Document Control, fitur **`Upload CSV / Excel / PDF`** (*Smart Document Importer*) mampu membaca dan mengekstrak struktur parameter secara otomatis dari tiga jenis format sekaligus:
1. **File Template / Backup CSV Form Builder (`.csv`)** — memulihkan struktur pohon parameter, aturan shift, rumus, dan batas toleransi 100% presisi.
2. **File Microsoft Excel Pabrik Mentah (`.xlsx` & `.xls`)** — secara cerdas melewati baris kop dokumen (*Document No, Effective Date, Title*), mendeteksi penggabungan sel (*merged cells*) hingga 4 tingkat hierarki maupun pola Sub-Matriks, membaca simbol `@` (angka) dan `*` (OK/NG), mengekstrak rentang toleransi seperti `0.35 ~ 0.45 MPa` menjadi `Min = 0.35` & `Max = 0.45`, mendeteksi aturan Shift A, menarik **Catatan SOP** di kaki dokumen, hingga membaca **Tabel Referensi Varian Chip/Model** jika tersedia di lembar Excel.
3. **File PDF Teks Digital (`.pdf`)** — mengekstrak tabel parameter dari dokumen PDF standar yang dihasilkan dari Excel/Word (bukan hasil foto pemindaian kamera/*image scan*).

---

### 7.2 Panduan Antarmuka Modal Smart Upload & Preview Editable

![Modal Smart Upload Dokumen CSV Excel PDF dan Preview Editable](FormBuilder/10_modal_smart_upload_preview.png)

**Penjelasan Penunjuk Nomor pada Gambar 10:**
1. **Kotak Pemilih File & Tautan `Download Template CSV`**: Tempat memilih file `.csv`, `.xlsx`, `.xls`, atau `.pdf` dari komputer Anda, disertai tautan cepat mengunduh contoh template CSV standar.
2. **Pilihan `Metode Penerapan ke Form`**:
   - **`Regenerate Total (Rekomendasi)`**: Mengganti seluruh parameter lama pada revisi aktif saat ini dengan hasil pembacaan file baru secara bersih.
   - **`Tambah ke Bawah (Append)`**: Mempertahankan parameter yang sudah ada di kanvas dan menambahkan parameter hasil pembacaan file ke urutan paling bawah.
3. **Tombol `Analisis & Tampilkan Preview Editable Sebelum Simpan (Rekomendasi)`**: Membaca isi file di server dan menampilkan tabel pratinjau hasil deteksi tanpa langsung mengubah database.
4. **Tabel `Hasil Deteksi Struktur` (*Editable Preview*)**: Menampilkan daftar parameter dan sub-item yang berhasil dikenali lengkap dengan lencana jenis dokumen & jumlah baris. Anda dapat langsung **mengubah nama parameter, mengganti tipe input, mengoreksi angka Min/Max, memilih jadwal shift (`1 Kolom`, `Shift A`, atau `3 Kolom A|B|C`), atau menghapus baris yang tidak diperlukan (tombol `×`)** sebelum disimpan.
5. **Tombol Eksekusi (`Konfirmasi & Simpan Hasil Preview` / `Upload & Regenerate Langsung`)**: Menerapkan struktur ke dalam revisi aktif dan memperbarui kanvas Visual Builder seketika.

---

### 7.3 Langkah-Langkah Import dengan Preview Editable (Direkomendasikan)

1. Muat dokumen checksheet tujuan pada revisi aktif, lalu klik tombol biru **`Upload CSV / Excel / PDF`** pada bilah kontrol utama.
2. Klik **`Choose File`** **(Gambar 10 — Penunjuk 1)** dan pilih file `.csv`, `.xlsx`, `.xls`, atau `.pdf` dokumen checksheet Anda.
3. Pilih metode penerapan **(Penunjuk 2)**: pilih **`Regenerate Total`** untuk membangun ulang form secara utuh, atau **`Tambah ke Bawah (Append)`** untuk menyambung parameter tambahan.
4. Klik tombol **`Analisis & Tampilkan Preview Editable Sebelum Simpan`** **(Penunjuk 3)**.
5. Periksa hasil pembacaan pada tabel **`Hasil Deteksi Struktur`** **(Penunjuk 4)**:
   - Pastikan baris kelompok induk bertipe `-- Induk / Grup --` dan baris isian ujung (*leaf*) memiliki tipe input (`Angka`, `OK / NG`, `Teks`, dll.) serta batas `Min`/`Max` yang sesuai.
   - Klik tombol merah **`×`** di kolom *Aksi* apabila ada baris catatan kaki atau teks tambahan dari Excel yang tidak ingin dijadikan baris input.
6. Setelah seluruh baris sesuai, klik tombol hijau **`Konfirmasi & Simpan Hasil Preview`** **(Penunjuk 5)**.

### 7.4 Langkah-Langkah Upload Langsung & Unduh Backup CSV

- **Upload Cepat 1-Klik:** Apabila Anda mengunggah file CSV hasil ekspor Form Builder yang sudah pasti rapi, Anda dapat langsung memilih file lalu menekan tombol biru **`Upload & Regenerate Langsung`** tanpa melalui tahap preview.
- **Mengunduh Cadangan / Template CSV (`Download CSV`):** Klik tombol hijau bergaris **`Download CSV`** pada bilah kontrol utama kapan saja untuk menyimpan seluruh struktur parameter revisi yang sedang dibuka menjadi file `.csv` ke komputer Anda. File ini sangat berguna sebagai cadangan (*backup*) sebelum melakukan perubahan besar atau untuk diedit secara massal di Excel.

---

## BAB 8 — PENGATURAN STANDAR DINAMIS: PRESET VARIAN VS STANDAR PER MODEL

Di lantai produksi semikonduktor, satu dokumen checksheet sering kali dipakai untuk memeriksa beberapa jenis produk yang memiliki batas spesifikasi angka berbeda-beda. Form Builder menyediakan **dua mekanisme standar dinamis** yang saling melengkapi sesuai kategori dokumennya:

### 8.1 Perbedaan Preset Varian (Chip/Resep) vs Standar Model

| Aspek Perbandingan | Fitur `Preset Varian (Chip / Model)` | Fitur `Standar Model` & `Kelola Model` |
| :--- | :--- | :--- |
| **Ketersediaan Kategori** | **Semua Kategori** (`Startup`, `Production`, `Foregoing`) — sangat ideal untuk **Startup** yang tidak memiliki kolom header *Model Name* bawaan. | Khusus **`Production`** dan **`Foregoing`** yang memiliki kolom identitas *Model Name* pada header transaksi. |
| **Tampilan di Input Operator** | Menampilkan dropdown bertuliskan label kustom (misal: `Pilih Tipe Chip`, `Pilih Varian`, atau `Pilih Resep`) tepat di atas tabel parameter. | Terhubung langsung dengan dropdown **`Model Name`** utama pada bagian informasi header lot/mesin. |
| **Lokasi Simpan di Database** | Tersimpan aman pada kolom khusus **`preset_variant`** (tidak mencampur atau menggeser kolom `par001..parXXX`). | Tersimpan pada kolom `model` di tabel transaksi dan tabel master `model_list`. |
| **Kemampuan Khusus** | Mengubah batas `Min`/`Max` maupun menonaktifkan parameter angka per varian, dilengkapi **saklar Non-Destruktif** (aman dimatikan tanpa menghapus aturan). | Mengubah batas `Min`/`Max`, menonaktifkan posisi ukur tertentu (`OFF / Tidak Diukur`), serta menyalin standar antar model (**Copy Standards**). |

---

### 8.2 Mengatur Preset Standar Varian (Model / Tipe Chip / Resep)

![Pengaturan Preset Standar Varian Tipe Chip Model Resep](FormBuilder/11_modal_preset_varian_standar.png)

**Penjelasan Penunjuk Nomor pada Gambar 11:**
1. **Saklar `Aktifkan Dropdown Varian` (*Non-Destructive Toggle*)**: Mengaktifkan atau menyembunyikan dropdown varian di halaman Input Operator. **Keamanan Data:** Apabila saklar ini dimatikan (*off*), dropdown akan disembunyikan dari operator namun **seluruh daftar varian beserta angka Min/Max yang sudah diketik tetap tersimpan aman di database** (tidak hilang) sehingga dapat diaktifkan kembali kapan saja dengan 1 klik.
2. **Template Cepat Judul & Kotak `Judul Label Dropdown di Atas Tabel Form`**: Memilih judul cepat (`Pilih Tipe Chip`, `Pilih Model`, `Pilih Varian`) atau mengetikkan judul bebas sesuai istilah di SOP lapangan.
3. **Panel Kiri `1. Daftar Pilihan Varian`**: Tempat menambahkan nama-nama varian baru (contoh: `Normal Chip (STD)`, `Shrink Chip (Mini)`), berpindah memilih varian yang sedang diedit (ditandai warna biru aktif), atau menghapus varian.
4. **Panel Kanan `2. Atur Batas Min / Max untuk Varian`**: Menampilkan seluruh parameter bertipe **Angka** lengkap dengan jalur hierarkinya (`Induk ➔ Sub-Item [parXXX]`) dan nilai *Default*-nya. Anda dapat mematikan centang **`Aktif`** jika parameter tersebut tidak diukur pada varian terpilih, atau mengisi angka **`Batas Min`** dan **`Batas Max`** khusus varian tersebut (kosongkan jika mengikuti batas *Default* parameter).
5. **Tombol `Simpan Pengaturan Preset Varian`**: Menyimpan seluruh skema varian ke dalam revisi aktif.

#### Langkah-Langkah Mengatur Preset Varian:
1. Klik tombol **`Preset Varian (Chip / Model)`** pada bilah kontrol utama (atau klik tombol **`Edit Preset Varian`** pada banner biru di atas kanvas).
2. Nyalakan saklar **`Aktifkan Dropdown Varian`** **(Gambar 11 — Penunjuk 1)**.
3. Pilih template judul atau ketik label dropdown pada **`Judul Label Dropdown di Atas Tabel Form`** **(Penunjuk 2)**, misalnya `Pilih Tipe Chip`.
4. Pada kolom kiri **`1. Daftar Pilihan Varian`** **(Penunjuk 3)**, ketik nama varian pertama (misal: `Normal Chip (STD)`) lalu klik **`+ Tambah`**. Ulangi untuk varian berikutnya (misal: `Shrink Chip (Mini)`).
5. Klik nama varian pertama di daftar kiri hingga berwarna biru, lalu isi **`Batas Min`** dan **`Batas Max`** untuk parameter yang berubah pada tabel sebelah kanan **(Penunjuk 4)**.
6. Klik nama varian kedua di daftar kiri, lalu isi batas `Min` dan `Max` khusus varian kedua tersebut (sistem otomatis menyimpan sementara perpindahan antar varian di layar).
7. Klik tombol kuning **`Simpan Pengaturan Preset Varian`** **(Penunjuk 5)**.

---

### 8.3 Mengelola Daftar Model & Standar Toleransi per Model

![Pengatur Standar Toleransi per Model dan Kelola Daftar Model](FormBuilder/12_modal_standar_model_dan_kelola_model.png)

**Penjelasan Penunjuk Nomor pada Gambar 12:**
1. **Dropdown `Copy Standar dari Model Lain`**: Menyalin seluruh susunan batas `Min/Max` dan status aktif dari model yang sudah pernah diatur sebelumnya dalam 1 klik, sehingga Anda hanya perlu mengubah satu atau dua titik yang berbeda pada model baru.
2. **Tabel `Status Ukur` & `Batas Minimum / Maksimum` per Model**: Mengatur batas toleransi tiap titik ukur/posisi sampel khusus untuk model yang sedang dipilih. Jika centang **`Aktif`** dimatikan (`OFF`), maka saat operator memilih model tersebut di halaman Input, baris/kolom titik ukur itu otomatis terkunci (*Tidak Diukur*) dan tidak diminta wajib isi.
3. **Modal `Kelola Daftar Model`**: Jendela manajemen master model per proses untuk menambah nama model baru (otomatis diubah menjadi huruf kapital/*Auto-Uppercase*), mengedit ejaan nama model, melihat status lencana **`Sudah Diatur`** / **`Belum Diatur`**, serta menghapus model.

#### Langkah-Langkah Menambah Model & Mengatur Standar Toleransinya:
1. Muat dokumen bertipe **Production** atau **Foregoing**. Perhatikan bar **`Model`** di sisi kiri atas bilah kontrol **(Gambar 05 — Penunjuk 1)**.
2. **Menambahkan Model Baru (Jika Belum Terdaftar):**
   - Klik tombol **`Kelola Model`** untuk membuka modal manajemen model **(Gambar 12 — Penunjuk 3)**.
   - Ketik kode model pada kotak isian (contoh: `SF356-STD`) lalu klik **`+ Tambah`**. Tutup modal setelah semua model selesai didaftarkan.
3. **Mengatur Batas Min/Max Model:**
   - Pilih nama model pada dropdown **`-- Pilih Model --`** di sebelah kiri tombol.
   - Klik tombol biru **`Standar Model`**.
   - *(Opsional)* Jika ingin menyalin angka dari model serupa, pilih model acuan pada dropdown **`-- Copy Standar dari Model Lain --`** **(Gambar 12 — Penunjuk 1)**.
   - Atur centang **`Aktif`** serta nilai **`Batas Minimum (Min)`** dan **`Batas Maksimum (Max)`** pada setiap baris item/posisi **(Penunjuk 2)**.
   - Klik **`Simpan Standar Model Ini`**. Lencana kuning berisi ringkasan toleransi model terpilih akan langsung tampil di kanvas Visual Builder saat model tersebut dipilih pada dropdown.

---

## BAB 9 — CATATAN SOP, MULTI-TABEL, BARIS MATRIKS 2D, CLONE PROSES, & RESYNC

### 9.1 Panduan Tiga Modal Pendukung Perancangan

![Modal Catatan SOP Clone Proses dan Tambah Tabel Baru](FormBuilder/14_modal_sop_tambah_tabel_dan_clone.png)

**Penjelasan Penunjuk Nomor pada Gambar 14:**
1. **Modal `Pengaturan Catatan SOP & Mode Layout`**: Mengatur mode tampilan umum form (`Standard` vs `Matriks 2D Grid`) dan menulis catatan instruksi kerja SOP yang akan ditampilkan di bagian bawah lembar *Input Operator* maupun *History*.
2. **Modal `Clone Struktur dari Proses Lain`**: Menyalin struktur parameter dan catatan SOP dari dokumen proses lain menggunakan pemilih berjenjang 3 tingkat (`Device` → `Process` → `Doc. Type`).
3. **Modal `Tambah Bagian / Tabel Baru`**: Menambahkan tabel baru yang berdiri terpisah di bawah tabel sebelumnya pada dokumen yang sama, lengkap dengan 3 pilihan bentuk tata letak dan template baris sampel siap pakai.

---

### 9.2 Mengatur Catatan SOP & Mode Layout Tampilan

1. Klik tombol **`Catatan SOP & Layout`** pada bilah kontrol utama.
2. Pada **`Mode Layout Tampilan`** **(Gambar 14 — Penunjuk 1)**:
   - Biarkan **`Standard (Tampilan Normal Tunggal)`** untuk sebagian besar form *Startup* dan *Production* biasa.
   - Pilih **`Matriks 2D Grid`** apabila keseluruhan tabel utama form merupakan grid matriks posisi sampel berulang.
3. Ketikkan penjelasan simbol atau kriteria pemeriksaan pada kotak **`Catatan SOP / Kriteria Inspeksi`** (contoh: arti simbol `@`, `*`, `#`, atau tabel catatan referensi).
4. Klik **`Simpan Catatan & Mode`**.

---

### 9.3 Menambah & Menghapus Bagian / Tabel Baru (`+ Tambah Tabel Baru`)

Satu lembar checksheet terkadang terdiri atas dua atau lebih tabel yang memiliki struktur kolom sangat berbeda (contoh pada `SL56-P-LDSM`: **Tabel 1** mencatat kuantitas `IN / OUT` secara mendatar, sedangkan **Tabel 2** di bawahnya mencatat matriks `Die Bonding Position` untuk `Front 1, Front 2, Back 1, Back 2`).

#### Langkah-Langkah Membuat Tabel Baru:
1. Klik tombol **`+ Tambah Tabel Baru`** pada bilah kontrol utama.
2. Pada modal yang terbuka **(Gambar 14 — Penunjuk 3)**, ketikkan judul bagian pada **`Nama / Judul Tabel Baru`** (contoh: `Die Bonding Position` atau `Visual Inspection`).
3. Pilih bentuk tabel pada **`Pilih Bentuk / Tipe Layout Tabel`**:
   - **`1. Tabel Kolom Mendatar (seperti Production / Log Harian)`**: Membuat tabel baru dengan kolom menyamping standar. Isi nama parameter pertama dan tipe input awalnya.
   - **`2. Tabel Matriks Grid 2D (seperti Foregoing / Production Precision)`**: Membuat tabel matriks posisi sampel. Pilih **Template Baris Sampel** (`Front 1, Front 2, Back 1, Back 2`, `X, Y, Z, θ`, `Sample 1..5`, atau ketik sendiri dipisahkan koma) dan ketik nama kolom parameter pertama (misal `Point 1 (μm)`).
   - **`3. Tabel Daftar Item Menurun (seperti Startup)`**: Membuat bagian daftar periksa menurun vertikal.
4. Klik tombol hijau **`+ Buat Tabel Baru`**. Bagian tabel baru (`Tabel 2`, `Tabel 3`, dst.) langsung muncul di bagian bawah kanvas Visual Builder.
5. Untuk menghapus tabel tambahan yang tidak diperlukan lagi, klik tombol merah **`Hapus Tabel N`** di pojok kanan atas judul tabel tersebut **(Gambar 05 — Penunjuk 2)**.

---

### 9.4 Mengelola Baris Posisi Sampel pada Tabel Matriks Grid 2D

Khusus pada tabel berbentuk **Matriks Grid 2D** **(Gambar 06)**:
1. **Menambah Baris Sampel Baru**: Klik tombol hijau **`+ Tambah Baris`** di bawah label `Sample` **(Gambar 06 — Penunjuk 2)**, ketik nama posisi sampel baru (misal `Sample 6` atau `Back 3`), lalu simpan. Sistem otomatis membuatkan sel untuk seluruh kolom yang ada di tabel matriks tersebut.
2. **Mengubah Urutan Baris Sampel**: Klik panah **`↑`** atau **`↓`** pada sel abu-abu baris sampel **(Gambar 06 — Penunjuk 3)**. Sistem otomatis menyusun ulang kode sufiks (`a, b, c, d...`) secara rapi.
3. **Mengganti Nama Baris atau Judul Kolom Sampel**: Klik ikon pensil kuning pada baris sampel untuk mengganti namanya, atau klik ikon pensil kuning di sebelah judul `Sample` **(Gambar 06 — Penunjuk 1)** untuk mengubah judul kolom paling kiri.
4. **Menghapus Baris Sampel**: Klik ikon tempat sampah merah pada baris sampel yang ingin dihapus.

---

### 9.5 Menyalin Struktur dari Proses Lain (*Clone Form*)

Apabila pabrik membuka lini mesin atau *Device* baru yang memiliki checksheet serupa dengan lini yang sudah berjalan (misalnya menyalin struktur *Wire Bonding* dari `SL56` ke `SL78`):
1. Muat terlebih dahulu **dokumen tujuan** di Form Builder (misalnya `SL78` — pastikan berada pada revisi yang ingin diisi).
2. Klik tombol **`Clone dari Proses Lain`** pada bilah kontrol utama.
3. Pada modal **Clone Struktur dari Proses Lain** **(Gambar 14 — Penunjuk 2)**, pilih **`1. Device`**, **`2. Process`**, dan **`3. Doc. Type`** milik **dokumen sumber** yang ingin disalin.
4. Klik **`Salin Struktur Sekarang`** dan konfirmasikan dialog peringatan.
5. **Keamanan Auto-Remap Slot:** Sistem secara cerdas menyalin seluruh pohon hierarki parameter, aturan validasi, *Sub-Matriks*, dan *Catatan SOP* dari revisi terbaru proses sumber, sekaligus memetakan ulang kode slot `parXXX` apabila menyalin lintas kategori dokumen (misalnya menghindari 5 slot terproteksi jika tujuan adalah *Production*).

---

### 9.6 Menarik Ulang Struktur dari File HTML Asli (*Resync*)

Tombol **`Tarik Ulang dari File Asli`** disediakan khusus untuk proses-proses lama (*legacy*) yang memiliki file template fisik di dalam folder sistem. Apabila selama pengeditan Anda ingin mengembalikan susunan revisi aktif kembali persis mengikuti file template HTML bawaan awalnya, klik **`Tarik Ulang dari File Asli`** lalu setujui konfirmasi. *(Perhatian: Tindakan ini akan mengganti susunan parameter pada revisi aktif saat ini, sehingga tidak disarankan ditekan pada form baru yang murni dibuat dari Form Builder atau Smart Upload).*

---

## BAB 10 — SIMULASI PENGUJIAN TANPA RISIKO DENGAN LIVE PREVIEW 2 TAB

Sebelum sebuah form atau revisi baru digunakan oleh operator di lantai produksi, Anda wajib memastikan tampilan input, rumus otomatis, batas warna merah, dan susunan kolom tabel *History* sudah 100% akurat. Fitur **`Live Preview`** menyediakan ruang uji coba aman (*sandbox*) tanpa pernah menulis data sampah ke dalam tabel transaksi produksi.

### 10.1 Panduan Antarmuka Modal Live Preview 2 Tab

![Modal Live Preview Interaktif 2 Tab Input dan History](FormBuilder/13_modal_live_preview_2_tab.png)

**Penjelasan Penunjuk Nomor pada Gambar 13:**
1. **Navigasi 2 Tab Simulasi**:
   - **`1. Simulasi Form Input Operator`**: Menampilkan form kerja nyata lengkap dengan *script* validasi persis seperti di halaman `/input`.
   - **`2. Simulasi Tabel History (Data Contoh)`**: Menampilkan pratinjau tabel riwayat multi-kolom lengkap dengan data simulasi otomatis (termasuk contoh nilai merah *Out-of-Spec* dan label varian *Chip/Model*) untuk memverifikasi keselarasan baris dan kolom pada halaman *History*, *Export Excel*, dan *Export PDF*.
2. **Area Uji Ketik Interaktif (Tab 1)**: Anda dapat memilih dropdown *Preset Varian*, mengetikkan angka di bawah batas Min atau di atas batas Max untuk melihat perubahan warna **merah NG** secara langsung, menguji kuncian *Isi Salah Satu (Gray-Out)*, menguji rumus otomatis *NG / Yield (%)*, serta melihat perubahan **`Judgment Otomatis (✔ / ✖)`** secara *real-time*.
3. **Kontrol Simulasi Giliran Shift (`Shift A / B / C`) & Saklar `Simulasi Mode Mesin Stand By`**: Khusus form *Startup*, memungkinkan Anda menguji tampilan kuncian kolom estafet ketika form dibuka oleh operator Shift A, Shift B, maupun Shift C, serta menguji pelonggaran kolom wajib saat mesin dalam kondisi *Stand By*.
4. **Pratinjau Keselarasan Tabel History (Tab 2)**: Memastikan header bertingkat (*colspan/rowspan*), penggabungan kolom Estafet `A | B | C` di bawah tanggal pemeriksaan, baris informasi *Tipe Chip*, dan blok *Sub-Matriks* sejajar sempurna tanpa ada kolom yang bergeser.

### 10.2 Langkah-Langkah Simulasi Pengujian Form Input & Tabel History

1. Klik tombol biru muda **`Live Preview`** pada bilah kontrol utama.
2. Pada **Tab 1 (`1. Simulasi Form Input Operator`)**:
   - Jika form menggunakan *Preset Varian*, pilih salah satu varian pada dropdown di atas tabel **(Gambar 13 — Penunjuk 2)** dan perhatikan teks petunjuk `Std: Min ~ Max` otomatis berubah.
   - Coba ketikkan angka **di dalam standar** (teks normal) lalu ubah menjadi angka **di luar standar** (teks langsung berubah **merah tebal** dan kolom *Judgment Otomatis* berubah menjadi **`✖`**).
   - *(Khusus Startup)* Ubah dropdown **`Simulasi Shift`** **(Penunjuk 3)** dari `Shift A` ke `Shift B` dan `Shift C` untuk memastikan kuncian kolom shift bekerja sesuai ekspektasi SOP.
3. Klik **Tab 2 (`2. Simulasi Tabel History (Data Contoh)`)** **(Penunjuk 1)** dan periksa tampilan tabel riwayat **(Penunjuk 4)**.
4. Setelah seluruh pengujian sesuai, tutup jendela *Live Preview* dengan menekan tombol **`×`** atau **`Tutup`**.

---

## BAB 11 — SIKLUS REVISI DOKUMEN ISO, MODE ARSIP (RESTORE), & EXPORT HARD CODE PHP

Sesuai standar pengendalian dokumen mutu **ISO**, apabila terjadi perubahan item pemeriksaan, penambahan parameter, atau pergeseran struktur kolom pada dokumen checksheet yang sudah berjalan di produksi, **riwayat pemeriksaan masa lalu tidak boleh berubah atau bergeser mengikuti struktur baru**. Modul **Revision Manager** menangani pemisahan versi ini secara otomatis.

### 11.1 Panduan Antarmuka Revisi Arsip & Export Hard Code PHP

![Mode Lihat Revisi Arsip Restore dan Export Hard Code PHP](FormBuilder/15_siklus_revisi_arsip_dan_hardcode.png)

**Penjelasan Penunjuk Nomor pada Gambar 15:**
1. **Lencana Abu-Abu `Revisi X (Arsip)` & Dropdown Pemilih Versi**: Menandakan pengguna sedang meninjau versi revisi terdahulu (bukan revisi aktif yang dipakai operator saat ini).
2. **Banner Kuning Peringatan `Mode Lihat Revisi Arsip`**: Memberi peringatan visual jelas mengenai versi arsip yang sedang dibuka serta menginformasikan nomor revisi aktif terbaru saat ini.
3. **Tombol `Salin Struktur Ini ke Revisi Aktif` (*Restore*) & `Kembali ke Revisi Aktif`**: Memulihkan susunan parameter dari revisi arsip pilihan ke dalam revisi aktif terbaru apabila diperlukan pembatalan rancangan (*rollback*), atau kembali cepat ke revisi terbaru.
4. **Tab Navigasi Modal `Export / Salin Hard Code PHP` (`1. Hard Code Form Input` & `2. Hard Code Tabel History`)**: Menghasilkan skrip tampilan PHP mandiri untuk halaman Input maupun History secara *Read-Only* (aman, tidak menimpa file apa pun di dalam server).
5. **Tombol `Salin Kode Input` & `Download File Input (.php)`**: Menyalin kode PHP ke papan klip (*clipboard*) dalam 1 klik atau mengunduhnya sebagai file `.php` ke komputer.

---

### 11.2 Prosedur Menaikkan Revisi Dokumen Baru (`NAIKKAN REVISI`)

Lakukan prosedur ini setiap kali departemen Document Control / Engineering menerbitkan nomor revisi baru pada dokumen checksheet yang sudah memiliki data transaksi produksi:

1. Muat dokumen proses yang bersangkutan di Form Builder (pastikan sedang berada pada **Revisi Aktif Terbaru**).
2. Klik tombol kuning tebal **`NAIKKAN REVISI`** di pojok kanan bilah kontrol utama **(Gambar 03 — Penunjuk 7)**, lalu setujui dialog konfirmasi.
3. **Empat Tindakan Otomatis yang Dijalankan Sistem di Balik Layar:**
   - **Pembekuan Transaksi Lama (*Data Stamping*):** Seluruh data transaksi lama pada proses tersebut yang kolom revisinya masih kosong langsung diberi stempel nomor revisi lama agar selamanya dirender menggunakan struktur revisi lama saat dibuka di *History*, *Approval*, *Excel*, maupun *PDF*.
   - **Sinkronisasi Master Proses:** Nomor revisi pada tabel master `proses` (termasuk akhiran nomor revisi pada `docno` bila berformat `XX-YY-001-01`) otomatis dinaikkan +1.
   - **Pembuatan Revisi Baru & Penyalinan Struktur:** Sistem membuat baris revisi baru di `form_revisions` dan menyalin seluruh pohon parameter, *Sub-Matriks*, *Catatan SOP*, serta *Preset Varian* dari revisi sebelumnya sebagai modal dasar edit Anda.
   - **Pencatatan Audit Trail:** Aktivitas penaikan revisi beserta nama dan ID pengguna tercatat otomatis di modul **`Log Activity`**.
4. Lakukan penambahan, penghapusan, atau perubahan parameter pada **Revisi Baru** tersebut, uji melalui **`Live Preview`**, dan revisi baru langsung aktif melayani operator di halaman `/input`.

---

### 11.3 Meninjau Revisi Arsip & Memulihkan Struktur Terdahulu (*Restore*)

1. Untuk melihat struktur revisi masa lalu, klik dropdown versi revisi di sebelah kanan lencana **Status Dokumen** **(Gambar 15 — Penunjuk 1)**, lalu pilih versi bertanda **`(Arsip)`**.
2. Kanvas akan menampilkan struktur parameter versi arsip tersebut lengkap dengan banner peringatan kuning **(Penunjuk 2)**.
3. Apabila Anda ingin mengembalikan (*restore*) struktur pada revisi aktif terbaru agar kembali sama persis dengan struktur revisi arsip yang sedang dilihat:
   - Klik tombol kuning **`Salin Struktur Ini ke Revisi Aktif`** **(Penunjuk 3)** dan setujui konfirmasi.
   - Sistem akan menyalin struktur dari arsip tersebut ke dalam revisi aktif terbaru tanpa menghapus riwayat revisi mana pun.
4. Untuk keluar dari mode lihat arsip tanpa mengubah apa pun, klik tombol **`Kembali ke Revisi Aktif`**.

---

### 11.4 Menyalin atau Mengunduh Hard Code PHP (*100% Read-Only*)

Meskipun seluruh form di CMS sudah dirender secara dinamis dari database tanpa memerlukan file fisik, tim IT/Programmer terkadang membutuhkan referensi kode tampilan statis `.php`:
1. Klik tombol hitam **`Export / Salin Hard Code`** pada bilah kontrol utama.
2. Pilih tab **`1. Hard Code Form Input`** atau **`2. Hard Code Tabel History`** **(Gambar 15 — Penunjuk 4)**.
3. Klik **`Salin Kode`** untuk menyalin ke *clipboard* atau klik **`Download File (.php)`** **(Penunjuk 5)** untuk mengunduh file PHP ke komputer Anda. Fitur ini dijamin **100% Read-Only** dan tidak pernah mengubah atau menimpa file proyek di server.

---

## BAB 12 — PRAKTIK TERBAIK (*BEST PRACTICES*) & PEMECAHAN MASALAH (*FAQ*)

### 12.1 Daftar Periksa Pra-Rilis sebelum Form Digunakan Operator

Sebelum menginformasikan kepada tim produksi bahwa checksheet baru atau revisi baru telah siap digunakan, pastikan 6 poin pemeriksaan berikut telah terpenuhi:

- [ ] **1. Cek Penomoran Revisi ISO:** Jika form sebelumnya sudah dipakai produksi di lapangan, pastikan Anda sudah menekan **`NAIKKAN REVISI`** terlebih dahulu sebelum merombak struktur kolom agar riwayat transaksi bulan/minggu lalu tidak bergeser.
- [ ] **2. Biarkan Kode Kolom DB Otomatis (`Auto`):** Hindari mengetik kode `parXXX` secara manual kecuali untuk keperluan khusus integrasi, agar sistem selalu mengalokasikan slot unik bebas bentrok dan otomatis melewati slot terproteksi pada kategori *Production*.
- [ ] **3. Periksa Jadwal Shift pada Dokumen Startup:** Pastikan parameter yang diperiksa bergantian antar Shift Pagi, Sore, dan Malam sudah disetel ke **`Pecah 3 Kolom Shift (A | B | C) — Estafet Harian`**, sedangkan parameter yang cukup dicek sekali di pagi hari disetel ke **`Khusus Shift A`**.
- [ ] **4. Pastikan Cakupan `Judgment Otomatis` Tepat:** Tambahkan satu parameter bertipe **`Judgment Otomatis (✔ OK / ✖ NG)`** di akhir form agar operator maupun *Approver* memiliki kesimpulan kelulusan otomatis yang bebas dari kesalahan pilih manual (*human error*).
- [ ] **5. Uji Coba Wajib di `Live Preview` (Tab 1 & Tab 2):** Ketikkan nilai uji di atas/bawah standar pada Tab 1 untuk memastikan warna merah menyala, lalu buka Tab 2 untuk memastikan susunan header pada *History* dan *Excel* tampak rapi.
- [ ] **6. Unduh Cadangan CSV (`Download CSV`):** Unduh satu salinan `.csv` setelah perancangan selesai sebagai arsip dokumentasi cadangan tim QC/PE.

---

### 12.2 Tabel Penyelesaian Masalah Umum (*Troubleshooting*)

| No | Gejala / Pertanyaan di Lapangan | Penyebab Umum | Solusi Penyelesaian Cepat |
| :-: | :--- | :--- | :--- |
| 1 | **Menu `Form Builder` dan `Dokumentasi` tidak muncul di bilah navigasi atas.** | Pengguna login menggunakan akun Operator atau Leader non-Admin (`isadmin = 0`). | Masuk menggunakan akun berlevel **Admin / QC / Engineer** yang memiliki otorisasi `isadmin = 1`. |
| 2 | **Dropdown `2. Process` atau `3. Doc. Type` tidak bisa diklik (*disabled*).** | Pilihan pada tingkat sebelumnya (`1. Device`) belum dipilih, atau proses baru belum didaftarkan di Master Process. | Pilih `1. Device` terlebih dahulu. Jika nama proses belum muncul di daftar, daftarkan proses baru tersebut terlebih dahulu melalui menu **`Process`** di bilah navigasi atas. |
| 3 | **Operator sudah mengisi Shift A, tetapi saat form dibuka lagi di Shift B mengapa isian Shift A tampak kosong?** | Parameter pada Form Builder masih menggunakan pengaturan bawaan **`1 Kolom Penuh — Setiap Shift`**, bukan mode Estafet 3 Kolom. | Buka parameter tersebut di Form Builder, ubah **`Mode Kolom & Jadwal Shift`** menjadi **`Pecah 3 Kolom Shift (A \| B \| C) — Estafet Harian`**, lalu simpan. Dengan mode estafet, isian Shift A otomatis tampil terkunci di sebelah kiri saat operator Shift B membuka form di hari kerja yang sama. |
| 4 | **Jumlah kolom pengukuran pada form saya sangat banyak (lebih dari 100 sel input), apakah database akan penuh atau error?** | Kekhawatiran batas kolom tabel lama (`par001..par050` / `par100`). | **Tidak akan penuh atau error.** Sistem telah menggunakan arsitektur **Unlimited Hybrid (`par001..∞`)** yang otomatis menyimpan kelebihan parameter di atas batas kolom fisik ke dalam penyimpanan JSON `extra_params` tanpa batas jumlah kolom. |
| 5 | **Saya mematikan saklar `Aktifkan Dropdown Varian` pada modal Preset Varian, apakah daftar Chip dan angka Min/Max yang sudah diketik akan hilang?** | Kekhawatiran kehilangan konfigurasi saat fitur dinonaktifkan sementara. | **Tidak hilang.** Saklar Preset Varian bersifat *Non-Destruktif*. Seluruh daftar varian dan angka Min/Max tetap tersimpan utuh di database dan dapat diaktifkan kembali kapan saja dengan menyalakan saklarnya. |
| 6 | **Saat menekan tombol `Standar Model`, muncul pesan peringatan meminta memilih Model terlebih dahulu.** | Dropdown `-- Pilih Model --` di sebelah kiri tombol masih kosong atau proses belum memiliki daftar model. | Klik tombol **`Kelola Model`** terlebih dahulu untuk menambahkan minimal 1 *Model Name*, pilih model tersebut pada dropdown `-- Pilih Model --`, kemudian klik **`Standar Model`**. |
| 7 | **File PDF yang diunggah pada `Smart Upload` tidak menghasilkan baris parameter.** | File PDF berasal dari hasil foto/pemindaian gambar (*scanned image PDF*) yang tidak memiliki lapisan teks digital. | Gunakan file **Excel asli (`.xlsx` / `.xls`)**, file **CSV**, atau PDF yang diekspor langsung (*Save As PDF*) dari aplikasi pengolah angka/kata. |
| 8 | **Saya tidak sengaja salah menghapus banyak parameter pada revisi saat ini, bagaimana cara mengembalikannya?** | Kesalahan hapus saat menyunting revisi baru. | Jika sebelumnya Anda baru menaikkan revisi, buka dropdown versi revisi, pilih **Revisi Arsip** sebelumnya, lalu klik tombol kuning **`Salin Struktur Ini ke Revisi Aktif`** (*Restore*) **(Gambar 15 — Penunjuk 3)**, atau unggah kembali file cadangan melalui **`Upload CSV / Excel / PDF`**. |

---

*© 2026 PT. Foxconn Technologies Indonesia — Checksheet Management System (CMS). Dokumen Resmi Panduan Operasional Dynamic Form Builder & Revision Manager.*
