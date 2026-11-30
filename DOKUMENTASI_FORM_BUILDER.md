# Dokumentasi Arsitektur & Flowchart Interaktif — Dynamic Form Builder

> **Sistem**: Checksheet Management System (CMS) — PT. Foxconn Technologies Indonesia  
> **Modul**: Dynamic Form Builder, Revision Manager, & Hardcode Compiler  
> **Status Pengujian**: Terverifikasi Otomatis (`php spark test:blackbox` — **43 / 43 PASS 100%**)

Dokumen ini dirancang **responsif** (diagram vektor otomatis menyesuaikan ukuran layar) dan **interaktif** (klik setiap blok **Accordion `▶`** di bawah untuk membuka/menutup detail teknis, tabel kapasitas database, maupun spesifikasi API, serta klik tautan file untuk langsung melompat ke kode sumber).

---

## Daftar Isi Cepat
1. [Arsitektur Ekosistem Form Builder (End-to-End)](#1-arsitektur-ekosistem-form-builder-end-to-end)
2. [Flowchart Utama Alur Kerja Admin & Visual Builder](#2-flowchart-utama-alur-kerja-admin--visual-builder)
3. [ERD (Entity-Relationship Diagram) & Struktur Rekursif](#3-erd-entity-relationship-diagram--struktur-rekursif)
4. [State Diagram: Siklus Hidup Revisi Dokumen ISO](#4-state-diagram-siklus-hidup-revisi-dokumen-iso)
5. [Sequence Diagram: Validasi & Penyimpanan Pohon Parameter](#5-sequence-diagram-validasi--penyimpanan-pohon-parameter)
6. [Flowchart Evaluasi Auto-Judgment & Mode Mesin Stand By](#6-flowchart-evaluasi-auto-judgment--mode-mesin-stand-by)
7. [Referensi Interaktif (Klik untuk Buka/Tutup Detail)](#7-referensi-interaktif-klik-untuk-bukatutup-detail)

---

## 1. Arsitektur Ekosistem Form Builder (End-to-End)

Diagram berikut menggambarkan bagaimana satu konfigurasi di **Form Builder** secara otomatis menggerakkan **Halaman Input Operator**, **Tabel History**, **Export Excel/PDF**, **Modal Detail Transaksi**, hingga **Generator Hard Code PHP**.

```mermaid
flowchart LR
    subgraph AdminUI["1. Antarmuka Admin / QC"]
        FBView["form_builder.php (Toolbar, Modal Tree, Preview, Clone)"]
        FBVisual["form_builder_visual.php (Visual Tabel + Geser Panah 1-Klik)"]
    end

    subgraph CoreEngine["2. Mesin Inti Backend (CodeIgniter 4)"]
        FBCtrl["FormBuilder.php (Controller & HTML Parser V6)"]
        HCGen["HardcodeGenerator.php (Read-Only PHP Compiler)"]
    end

    subgraph Storage["3. Penyimpanan Database"]
        TblRev[("form_revisions (Versi, Kategori, Layout, SOP)")]
        TblPar[("form_parameters (Pohon Rekursif parent_id)")]
        TblMdl[("model_list (Standar Min/Max per Model)")]
    end

    subgraph RuntimeOutput["4. Output Operasional Real-Time"]
        OpInput["form_input_dynamic.php (Input Operator + Validasi JS)"]
        OpHist["history_table_dynamic.php (Web History, Modal Detail, Excel, PDF)"]
        StaticExport["Download / Copy File .php (Tanpa Mengubah Folder Project)"]
    end

    FBView <-->|"AJAX JSON (401 Guard)"| FBCtrl
    FBCtrl -->|"Render Grid"| FBVisual
    FBVisual -->|"Klik Edit / Panah"| FBView

    FBCtrl <-->|"CRUD Revisi"| TblRev
    FBCtrl <-->|"CRUD Parameter Tree"| TblPar
    FBView <-->|"Standar Model"| TblMdl

    FBCtrl -->|"Compile Kode"| HCGen
    HCGen -->|"Read-Only Output"| StaticExport

    TblRev --> OpInput
    TblPar --> OpInput
    TblMdl --> OpInput

    TblRev --> OpHist
    TblPar --> OpHist
```

<details>
<summary><b>▶ Klik untuk melihat Daftar File Utama Penyusun Modul</b></summary>

| Peran Komponen | Lokasi File | Tanggung Jawab Utama |
| :--- | :--- | :--- |
| **Controller Utama** | [app/Controllers/FormBuilder.php](app/Controllers/FormBuilder.php) | Mengelola seluruh endpoint CRUD pohon parameter, auto-schema `is_required`, validasi slot `parXXX`, parser HTML V6, Live Preview, Clone, dan Revisi. |
| **Halaman Utama & Modal** | [app/Views/form_builder.php](app/Views/form_builder.php) | Menyediakan filter 3 tingkat, Revision Switcher, Modal Builder Rekursif, Standar Model, Import CSV, Live Preview 2 Tab, Clone 3 Tingkat, dan Export Hardcode. |
| **Mesin Tabel Visual** | [app/Views/form_builder_visual.php](app/Views/form_builder_visual.php) | Merender pratinjau tabel Visual Builder (Vertikal Startup, Horizontal, & Matriks Grid 2D) beserta tombol panah geser cepat (`←`/`→` & `↑`/`↓`) dan badge kapasitas slot DB. |
| **Renderer Input Operator** | [app/Views/form_input_dynamic.php](app/Views/form_input_dynamic.php) | Merender form input aktif untuk operator lengkap dengan validasi Min/Max merah, Dual Range, rumus NG/Yield, kuncian *Isi Salah Satu*, *Auto-Judgment*, dan *Mesin Stand By*. |
| **Renderer History & Export** | [app/Views/history_table_dynamic.php](app/Views/history_table_dynamic.php) | Merender tabel riwayat 1:1 untuk halaman `/history`, Modal Production/Startup/Foregoing, Export `.xlsx`, dan Export `.pdf`. |
| **Compiler Hard Code** | [app/Libraries/HardcodeGenerator.php](app/Libraries/HardcodeGenerator.php) | Mengompilasi struktur database menjadi kode sumber `.php` mandiri (Input & History) untuk disalin/diunduh secara *read-only*. |
| **Model & Migrasi** | [app/Models/FormRevisionModel.php](app/Models/FormRevisionModel.php), [app/Models/FormParameterModel.php](app/Models/FormParameterModel.php) | Definisi skema tabel `form_revisions` dan `form_parameters` (termasuk kolom `is_required`). |

</details>

---

## 2. Flowchart Utama Alur Kerja Admin & Visual Builder

Diagram alir dari pemilihan dokumen hingga seluruh operasi penyuntingan dan penerbitan revisi:

```mermaid
flowchart TD
    Start(["Admin Membuka /form-builder"]) --> Filter["Pilih Filter 3 Tingkat: 1. Device -> 2. Process -> 3. Doc. Type"]
    Filter --> LoadBtn["Klik Load Form (POST /form-builder/load)"]
    LoadBtn --> CheckRev{"Sudah Ada Revisi di form_revisions?"}

    CheckRev -- "Belum Ada" --> CreateRev["Buat Revisi Awal Otomatis Sesuai Master Proses"]
    CheckRev -- "Sudah Ada" --> PickRev["Muat Revisi Aktif Terbaru (atau Revisi Arsip Terpilih)"]
    CreateRev --> CheckParams{"Parameter Sudah Terisi & Berstruktur Pohon?"}
    PickRev --> CheckParams

    CheckParams -- "Kosong / Flat Lama / Klik Resync" --> ParseHTML["Mesin Parser HTML V6: Ekstrak Header, Input, Min/Max, & SOP dari File Layout Asli"]
    CheckParams -- "Sudah Valid" --> BuildTree["Susun Pohon Rekursif (buildTree) & Hitung Pemakaian Slot DB"]
    ParseHTML --> BuildTree

    BuildTree --> RenderEngine{"Pilih Engine Visual Sesuai kategori_form"}
    RenderEngine -- "startup" --> EngVert["Engine 1: Tabel Vertikal Menurun (Tombol Panah Naik/Turun)"]
    RenderEngine -- "startup_horizontal / production" --> EngHoriz["Engine 2: Tabel Mendatar Bertingkat (Tombol Panah Kiri/Kanan)"]
    RenderEngine -- "foregoing / Matriks 2D" --> EngMatrix["Engine 3: Tabel Matriks Grid 2D Baris Sampel (X, Y, Z / Front, Back)"]

    EngVert --> AdminAction{"Aksi Penyuntingan Admin"}
    EngHoriz --> AdminAction
    EngMatrix --> AdminAction

    AdminAction -- "Tambah / Edit Parameter" --> ModalTree["Modal Rekursif: Atur Sub-Kolom, Tipe Input, Min/Max, Satuan, Required, Target Judgment"]
    ModalTree --> SaveTree["Validasi Anti-Duplikat & Slot Sistem -> Simpan ke DB"]

    AdminAction -- "Klik Panah Geser" --> MoveParam["Tukar Urutan Antar-Saudara (POST /form-builder/param-move)"]
    AdminAction -- "Live Preview" --> ModalPreview["Simulasi Langsung Tab Input (Uji Ketik & Stand By) & Tab History"]
    AdminAction -- "Clone Proses" --> ModalClone["Filter 3 Tingkat Proses Sumber -> Salin Pohon + Auto-Remap Slot"]
    AdminAction -- "CSV / Hardcode" --> ExportTools["Download/Upload CSV atau Salin/Download Hard Code PHP"]
    AdminAction -- "Ganti Dropdown Revisi" --> ViewArchive["Lihat Revisi Arsip -> Opsi Salin Struktur ke Revisi Aktif"]
    AdminAction -- "Klik NAIKKAN REVISI" --> UpRev["Kunci Transaksi Lama -> Naikkan Master Proses -> Duplikasi Pohon, SOP, & Layout"]

    SaveTree --> BuildTree
    MoveParam --> BuildTree
    ModalClone --> BuildTree
    ViewArchive --> BuildTree
    UpRev --> BuildTree
```

---

## 3. ERD (Entity-Relationship Diagram) & Struktur Rekursif

Tabel `form_parameters` menggunakan relasi rekursif mandiri (`parent_id -> id`) sehingga mendukung kedalaman sub-header tanpa batas (Tingkat 1 ➔ Tingkat 2 ➔ Tingkat 3 ➔ dst.), ditambah `posisi_grid` untuk sel matriks 2D.

```mermaid
erDiagram
    PROSES ||--o{ FORM_REVISIONS : "memiliki banyak versi"
    PROSES ||--o{ MODEL_LIST : "memiliki daftar model"
    FORM_REVISIONS ||--o{ FORM_PARAMETERS : "memuat daftar parameter"
    FORM_PARAMETERS ||--o{ FORM_PARAMETERS : "parent_id (sub-parameter rekursif)"
    PROSES ||--o{ TRANSAKSI_CHECKSHEET : "menyimpan data par001..par046"

    PROSES {
        int id PK
        string device
        string process_code UK
        string name
        string type "production | startup | foregoing"
        string docno
        string revisi
    }

    FORM_REVISIONS {
        int id PK
        string process_code FK
        string revisi "0, 1, 2, dst."
        string kategori_form "production | startup | startup_horizontal | foregoing"
        string layout_mode "standard | matrix_grid"
        text catatan_sop "Kriteria pemeriksaan bawah tabel"
        datetime created_at
    }

    FORM_PARAMETERS {
        int id PK
        int revision_id FK
        int parent_id FK "NULL jika Induk Utama"
        int table_index " Pemisah multi-tabel (1, 2, dst.)"
        string nama_parameter
        string kolom_db "par001..par046 atau par015a..d"
        string tipe_input "number | dropdown_ok_ng | auto_judgment | dll"
        float batas_min
        float batas_max
        string step_value "any | 1 | 0.1 | 0.01"
        text rentang_ganda "Min1,Max1,Min2,Max2"
        text satuan_opsi "JSON unit + min + max"
        text opsi_dropdown "Pilihan custom"
        string target_evaluasi "* atau daftar parXXX"
        text rumus_otomatis "JSON ng / yield"
        text standar_dinamis "JSON dropdown penentu standar"
        string standar_nilai "Label spesifikasi standar"
        string posisi_grid "Baris matriks (Front 1 / X / Y)"
        tinyint is_readonly "0 atau 1"
        tinyint is_required "0 atau 1 (Wajib Diisi)"
        tinyint is_exclusive "0 atau 1 (Isi Salah Satu)"
        int urutan
    }

    MODEL_LIST {
        int id PK
        string process_code FK
        string model_name
        text standards_json "Override Min/Max/Active per Model"
    }

    TRANSAKSI_CHECKSHEET {
        int number "Nomor grup dokumen"
        string process FK
        string revisi "Kunci pengikat versi form"
        string par001_sd_par046 "Nilai aktual pemeriksaan"
    }
```

---

## 4. State Diagram: Siklus Hidup Revisi Dokumen ISO

Menjamin ketertelusuran audit ISO: perubahan pada revisi baru **tidak pernah merusak tampilan maupun kolom data riwayat lama**.

```mermaid
stateDiagram-v2
    [*] --> BelumTerdaftar
    BelumTerdaftar --> RevisiAktif : Klik Load Form (Auto-Parse HTML Asli)

    state RevisiAktif {
        [*] --> SiapDiedit
        SiapDiedit --> ValidasiSimpan : Tambah / Edit / Geser Panah / Clone / Upload CSV
        ValidasiSimpan --> SiapDiedit : Lolos Proteksi Slot DB
        SiapDiedit --> SimulasiPreview : Buka Live Preview (Input & History)
        SimulasiPreview --> SiapDiedit : Tutup Preview
    }

    RevisiAktif --> ProsesNaikRevisi : Klik NAIKKAN REVISI
    ProsesNaikRevisi --> RevisiArsip : Data transaksi lama dikunci stempel revisinya
    ProsesNaikRevisi --> RevisiAktif : Salin Parameter + Catatan SOP + Mode Layout ke Revisi (N+1)

    state RevisiArsip {
        [*] --> ModeBacaArsip
        ModeBacaArsip --> BandingkanStruktur : Pilih dari Dropdown Riwayat Revisi
        BandingkanStruktur --> SalinKeAktif : Klik Salin Struktur Ini ke Revisi Aktif
    }

    SalinKeAktif --> RevisiAktif : Struktur dipulihkan ke Revisi Aktif (Arsip tetap utuh)
```

---

## 5. Sequence Diagram: Validasi & Penyimpanan Pohon Parameter

Urutan eksekusi saat Admin menekan **Simpan Seluruh Struktur** di dalam Modal Parameter:

```mermaid
sequenceDiagram
    autonumber
    actor Admin
    participant UI as form_builder.php
    participant Ctrl as FormBuilder.php
    participant DB as MySQL (form_parameters)
    participant Log as LogActivityModel

    Admin->>UI: Susun parameter / sub-parameter & klik Simpan
    UI->>UI: serializeNodeCard() membentuk JSON pohon rekursif
    UI->>Ctrl: POST /form-builder/save-tree (revision_id, root_parent_id, tree_json)

    alt Sesi Admin telah habis
        Ctrl-->>UI: HTTP 401 JSON {status: "unauthorized", redirect: "/login"}
        UI->>Admin: Alert sesi berakhir & redirect ke halaman Login
    else Sesi Admin valid
        Ctrl->>DB: Ambil parameter eksisting pada revision_id
        Ctrl->>Ctrl: validateTreeKolomDb() (Cek format parXXX, blokir kolom sistem, blokir duplikat)

        alt Ditemukan konflik / kolom terproteksi / kapasitas penuh
            Ctrl-->>UI: HTTP 200 JSON {status: "error", message: "Detail konflik kolom"}
            UI->>Admin: Tampilkan peringatan tanpa menutup modal
        else Validasi lolos 100%
            Ctrl->>Ctrl: saveNodeRecursive() & generateNextParCode() (Cari slot kosong terendah)
            Ctrl->>DB: Insert / Update node induk & seluruh anak rekursif
            opt Jika tabel Matriks Grid 2D (Foregoing / LDSM)
                Ctrl->>DB: syncForegoingColumnCells() sinkronkan sel baris a, b, c, d
            end
            Ctrl->>DB: Hapus sub-node lama yang dibuang di modal
            Ctrl->>Log: Catat audit trail (TAMBAH / EDIT PARAMETER)
            Ctrl-->>UI: HTTP 200 JSON {status: "success"}
            UI->>Ctrl: POST /form-builder/load (Muat ulang Visual Builder & Slot Badge)
            Ctrl-->>UI: HTML Visual Builder terbaru
        end
    end
```

---

## 6. Flowchart Evaluasi Auto-Judgment & Mode Mesin Stand By

Menjelaskan keselarasan logika antara **Input Operator** ([form_input_dynamic.php](app/Views/form_input_dynamic.php)) dan **Tabel History** ([history_table_dynamic.php](app/Views/history_table_dynamic.php)):

```mermaid
flowchart TD
    Trigger(["Perubahan Nilai Input / Render Baris History"]) --> CheckStandby{"Mode Mesin Stand By Aktif (atau Semua Sel '-')?"}

    CheckStandby -- "Ya (Stand By)" --> FillDash["Semua Parameter = '-', Lepas Atribut Required, Kolom Note # = 'Mesin Stand By'"]
    FillDash --> JudgDash["Status Judgment = '-' (Bukan Silang Merah NG)"]

    CheckStandby -- "Tidak (Operasi Normal)" --> FilterTarget{"Cek Cakupan target_evaluasi"}
    FilterTarget -- "Default (*)" --> EvalAll["Pantau Seluruh Parameter Input (Kecuali Note # Opsional)"]
    FilterTarget -- "Custom (par002,par005,...)" --> EvalCustom["Pantau Hanya Parameter yang Dicentang di Checklist"]

    EvalAll --> ScanCells["Periksa Setiap Nilai terhadap Aturan Standar"]
    EvalCustom --> ScanCells

    ScanCells --> CheckNG{"Ada Nilai 'NG'/'X'/'✖' ATAU Angka Merah di Luar Batas (Min/Max, Satuan Opsi, Dual Range)?"}
    CheckNG -- "Ya (Minimal 1 Item Merah/NG)" --> ResultNG["Judgment Wajib = '✖' (NG - Merah)"]
    CheckNG -- "Tidak Ada yang NG" --> CheckComplete{"Semua Parameter Target Sudah Terisi?"}

    CheckComplete -- "Sudah Lengkap" --> ResultOK["Judgment Otomatis = '✔' (OK - Hijau)"]
    CheckComplete -- "Masih Ada yang Kosong (Saat Input)" --> ResultWait["Kotak Judgment Kosong (Menunggu Operator Selesai Mengisi)"]
```

---

## 7. Referensi Interaktif (Klik untuk Buka/Tutup Detail)

<details>
<summary><b>▶ 7.1. Tabel Kapasitas Slot Database (<code>parXXX</code>) & Kolom Sistem Terproteksi</b></summary>

Setiap kategori form menyimpan transaksi ke tabel fisik yang memiliki batas kolom `parXXX` serta beberapa kolom yang dikhususkan untuk sistem. `FormBuilder::generateNextParCode()` dan `validateTreeKolomDb()` secara otomatis menjaga aturan berikut:

| Kategori Form | Tabel Transaksi | Rentang Kolom Fisik | Kolom Sistem Terproteksi (Dilewati Otomatis) | Total Slot Parameter Tersedia |
| :--- | :--- | :---: | :--- | :---: |
| **Production** | `production` | `par001` – `par045` | `par001` (No. Blok Sampel), `par008` (Time IN), `par009` (Time OUT), `par044` (Status Approval), `par045` (Start/Complete) | **40 Slot** (`par002`–`par007`, `par010`–`par043`) |
| **Foregoing** | `foregoing` | `par000` – `par044` | `par000` (No. Blok Baris Matriks) | **44 Slot** (`par001`–`par044`) |
| **Startup (Menurun)** | `startup` | `par000` – `par046` | `par000` (No. Blok) — *Catatan: Baris `Judgment Start Up *` & `Note #` otomatis dipetakan ke footer bawah di History* | **46 Slot** (`par001`–`par046`) |
| **Startup (Mendatar)** | `startup` | `par000` – `par046` | `par000` (No. Blok) | **46 Slot** (`par001`–`par046`) |

> **Catatan Matriks 2D**: Pada tabel matriks bersuffix (seperti `par015a`, `par015b`, `par015c`, `par015d` untuk 4 baris `Front 1..Back 2`), keempat baris tersebut disimpan sebagai 4 baris transaksi berurutan di kolom dasar `par015`, sehingga hanya memakan **1 slot** kolom database!

</details>

<details>
<summary><b>▶ 7.2. Daftar 9 Tipe Input & Fitur Validasi Cerdas</b></summary>

| Kode `tipe_input` | Nama di UI Form Builder | Fitur & Perilaku Validasi Otomatis |
| :--- | :--- | :--- |
| `number` | **Angka (Ukuran / Qty / Tekanan)** | Mendukung `batas_min` & `batas_max` (termasuk negatif seperti `-80`), `step_value` presisi desimal, **Rentang Ganda** (`Min1,Max1,Min2,Max2`), **Dropdown Multi-Satuan** (`satuan_opsi` dengan batas min/max per satuan), serta **Rumus Otomatis** (`ng` = `In - Out`, `yield` = `(Out / In) * 100`). |
| `dropdown_ok_ng` | **Pilihan OK / NG (Dropdown)** | Menyesuaikan simbol standar kategori secara otomatis: `✔ / ✖` untuk Startup Menurun, `V / X` untuk Startup Mendatar, dan `OK / NG` untuk Production & Foregoing. |
| `dropdown_custom` | **Pilihan Dropdown Khusus** | Menampilkan pilihan kustom yang dipisahkan tanda koma dari `opsi_dropdown` (contoh: `V = GOOD, A = Adjust, CP = Change Part`). |
| `auto_judgment` | **Judgment Otomatis (`✔ OK / ✖ NG`)** | Otomatis `readonly`, mengevaluasi seluruh parameter (`*`) atau daftar parameter terpilih pada **Checklist Target Evaluasi**. Di History, otomatis berubah menjadi `✗` jika ada sel merah. |
| `time` | **Waktu (Jam:Menit)** | Time picker HTML5 (`HH:MM`). |
| `date` | **Tanggal (Date Picker)** | Date picker HTML5 (`YYYY-MM-DD`). |
| `text` | **Teks Bebas (1 Baris)** | Input teks singkat; otomatis dikenali sebagai kolom catatan Stand By jika namanya mengandung kata `Note` atau `Catatan`. |
| `textarea` | **Catatan Panjang (Kotak Besar)** | Kotak teks multi-baris untuk keterangan pemeriksaan. |
| `header_only` | **Hanya Teks Statis / Label** | Merender teks spesifikasi statis dari `standar_nilai` tanpa kotak input (contoh: kolom standar pada Burn-In). |

**Aturan Tambahan Lintas-Parameter:**
- **Wajib Diisi (`is_required = 1`)**: Menambahkan tanda `*` merah dan atribut validasi `required` (otomatis dilepas sementara ketika operator menyalakan saklar **Mesin Stand By**).
- **Isi Salah Satu (`is_exclusive = 1` pada Induk)**: Jika salah satu sub-parameter di bawah induk tersebut diisi, sub-parameter saudaranya otomatis terkunci (*Gray Out*).
- **Dropdown Penentu Standar (`standar_dinamis` pada Induk)**: Menampilkan dropdown di atas tabel (misal memilih ketebalan *SM-Chip*) yang langsung mengubah batas `Min` pada kolom-kolom di bawahnya secara *real-time*.

</details>

<details>
<summary><b>▶ 7.3. Katalog Lengkap Endpoint Routing Form Builder</b></summary>

Seluruh rute terdaftar di [app/Config/Routes.php](app/Config/Routes.php) dan dilindungi pengecekan hak akses Admin (`401 JSON` untuk AJAX, selain `render-input` yang diakses halaman operator):

| HTTP Method | URL Endpoint | Method Controller | Kegunaan |
| :---: | :--- | :--- | :--- |
| `GET` | `/form-builder` | `FormBuilder::index` | Menampilkan halaman utama Form Builder & Revision Manager. |
| `GET` | `/form-builder/get-processes` | `FormBuilder::getProcesses` | Mengambil daftar proses per device & memisahkan Startup Menurun vs Mendatar. |
| `POST` | `/form-builder/load` | `FormBuilder::loadForm` | Memuat HTML Visual Builder, daftar riwayat revisi, pohon parameter, & statistik slot DB. |
| `POST` | `/form-builder/save-tree` | `FormBuilder::saveTreeParameter` | Menyimpan pohon parameter berjenjang beserta validasi anti-duplikat & proteksi slot. |
| `POST` | `/form-builder/param-move` | `FormBuilder::moveParameter` | Menggeser urutan parameter/sub-parameter 1 klik (`prev` / `next`). |
| `POST` | `/form-builder/delete` | `FormBuilder::deleteParameter` | Menghapus parameter beserta seluruh turunan sub-parameternya. |
| `POST` | `/form-builder/add-table` | `FormBuilder::addTable` | Menambahkan bagian tabel baru (Mendatar, Matriks Grid 2D, atau Menurun). |
| `POST` | `/form-builder/delete-table` | `FormBuilder::deleteTable` | Menghapus satu bagian tabel berdasarkan `table_index`. |
| `POST` | `/form-builder/row-save` | `FormBuilder::saveMatrixRow` | Menambah/mengubah nama baris sampel matriks (`X, Y, Z, θ`) atau judul kolom label. |
| `POST` | `/form-builder/row-delete` | `FormBuilder::deleteMatrixRow` | Menghapus baris sampel matriks dan merapikan ulang suffix `a, b, c, d`. |
| `POST` | `/form-builder/row-move` | `FormBuilder::moveMatrixRow` | Menggeser urutan baris sampel matriks ke atas/bawah. |
| `POST` | `/form-builder/save-sop-note` | `FormBuilder::saveSopNote` | Menyimpan `catatan_sop` dan `layout_mode` (`standard` / `matrix_grid`). |
| `GET` | `/form-builder/preview` | `FormBuilder::previewForm` | Menghasilkan HTML simulasi **Form Input Operator** & **Tabel History** (Live Preview). |
| `POST` | `/form-builder/clone-from` | `FormBuilder::cloneFromProcess` | Menyalin struktur parameter & SOP dari proses lain (dengan auto-remap slot aman). |
| `POST` | `/form-builder/up-revisi` | `FormBuilder::upRevisi` | Mengunci transaksi lama, menaikkan revisi master proses, & menyalin pohon + SOP ke revisi baru. |
| `POST` | `/form-builder/restore-revisi` | `FormBuilder::restoreRevision` | Menyalin struktur dari revisi arsip terdahulu kembali ke revisi aktif terbaru. |
| `GET` | `/form-builder/export-csv` | `FormBuilder::exportCsv` | Mengunduh struktur parameter revisi saat ini ke format `.csv` (UTF-8 BOM). |
| `POST` | `/form-builder/import-csv` | `FormBuilder::importCsv` | Meregenerasi atau menambahkan parameter secara massal dari file `.csv`. |
| `GET` | `/form-builder/export-hardcode` | `FormBuilder::exportHardcode` | Menghasilkan atau mengunduh kode `.php` statis (Input & History) secara *read-only*. |
| `GET/POST` | `/form-builder/render-input` | `FormBuilder::renderOperatorForm` | Endpoint publik internal untuk merender form dinamis di halaman `/input` operator. |

</details>

<details>
<summary><b>▶ 7.4. Panduan Praktis Admin / QC & Pengujian Otomatis</b></summary>

### Alur Praktis Membuat atau Merevisi Form Checksheet:
1. Buka menu **Form Builder**, lalu pilih **1. Device** ➔ **2. Process** ➔ **3. Doc. Type**, dan klik **Load Form**.
2. Jika ingin membuat revisi baru tanpa mengubah data historis yang sudah berjalan, klik tombol kuning **`NAIKKAN REVISI`** terlebih dahulu.
3. Gunakan tombol **`+`** / **Edit** pada header kolom untuk mengatur parameter, batas `Min`/`Max`, satuan, atau centang **`Wajib Diisi (*)`**. Gunakan tombol panah **`←` `→`** (atau **`↑` `↓`**) pada tabel untuk menggeser posisi kolom secara instan.
4. Klik tombol biru muda **`Live Preview`** untuk mencoba langsung mengetik angka di **Tab 1 (Simulasi Input)** — termasuk menguji saklar **Mesin Stand By** pada form Startup — dan mengecek keselarasan kolom di **Tab 2 (Simulasi History)**.
5. Jika form baru mirip dengan proses lain, gunakan **`Clone dari Proses Lain`** untuk menyalin seluruh struktur dalam beberapa detik.

### Menjalankan Pengujian Blackbox Otomatis (Smoke Test & Thinker):
Jalankan perintah berikut di terminal project untuk menguji seluruh 43 skenario sistem (termasuk 10 skenario khusus Form Builder):
```powershell
php spark test:blackbox
```
Hasil pengujian otomatis tersimpan rapi dalam bentuk tabel Markdown di `writable/logs/blackbox_test_report.md`.

</details>
