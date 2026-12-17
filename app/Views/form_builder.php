<?= $this->extend('layout/templ-home'); ?>

<?= $this->section('content'); ?>
<main>
    <?= $this->include('layout/navbar'); ?>

    <link rel="stylesheet" href="<?= base_url('assets/css/global.css') ?>">
    <style>
        .tree-node-card {
            border-left: 4px solid #0d6efd;
            background-color: #ffffff;
            transition: all 0.15s ease-in-out;
        }
        .tree-node-card[data-level="2"] { border-left-color: #198754; background-color: #f8fff9; }
        .tree-node-card[data-level="3"] { border-left-color: #fd7e14; background-color: #fffdf9; }
        .tree-node-card[data-level="4"] { border-left-color: #6f42c1; background-color: #fcfaff; }
        .tree-node-card[data-level="5"] { border-left-color: #dc3545; background-color: #fffafa; }
        .node-children-container {
            padding-left: 22px;
            border-left: 2px dashed #cbd5e1;
            margin-left: 10px;
        }
        #modalForm .modal-body,
        #modalHistoryConfig .modal-body {
            max-height: 72vh;
            overflow-y: auto !important;
        }
        /* Netralisir aturan global.css (label span { position: absolute }) agar badge/teks di modal tidak pernah tumpang tindih */
        #modalForm label span,
        #modalPresetConfig label span,
        #modalHistoryConfig label span,
        .eval-checklist-container label span {
            position: static !important;
            padding-left: 0 !important;
            color: inherit;
        }
        #modalHistoryConfig .hc-preset-card {
            display: flex;
            flex-direction: column;
            gap: 4px;
            line-height: 1.35;
        }
        #modalHistoryConfig .hc-preset-card .form-check {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            padding-left: 0;
            margin-bottom: 2px;
        }
        #modalHistoryConfig .hc-preset-card .form-check-input {
            float: none;
            margin: 3px 0 0 0;
            flex-shrink: 0;
        }
        .eval-checklist-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 5px 6px;
            border-bottom: 1px solid #f1f5f9;
        }
        .eval-checklist-item:hover {
            background-color: #f8fafc;
        }
        .eval-checklist-item .form-check-input {
            margin: 0 !important;
            flex-shrink: 0;
        }
        .eval-checklist-item .eval-check-label {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            width: 100%;
            margin: 0;
            cursor: pointer;
            min-width: 0;
        }
        .eval-checklist-item .eval-item-title {
            flex: 1 1 auto;
            min-width: 0;
            word-break: break-word;
            color: #1e293b;
            line-height: 1.35;
        }
        .eval-checklist-item .eval-item-code {
            flex-shrink: 0;
            font-weight: 600;
            background: #eff6ff;
            color: #0d6efd;
            padding: 1px 6px;
            border-radius: 4px;
            font-size: 11px;
            white-space: nowrap;
        }
    </style>

    <div class="container-fluid mt-4">
        <div class="card shadow mb-5">
            <div class="card-header py-3 bg-primary text-white d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h4 class="m-0 font-weight-bold"><i class="fas fa-hammer"></i> Form Builder & Revision Manager</h4>
                <a href="<?= base_url('documentation') ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-light text-primary fw-bold shadow-sm" title="Buka Dokumentasi Resmi Sistem (Panduan Peran, Arsitektur 360°, & Alur Proses)">
                    <i class="fas fa-book-open"></i> Dokumentasi Sistem
                </a>
            </div>

            <div class="card-body">
                <!-- 1. CASCADING DROPDOWN FILTER (Seragam dengan Input & History) -->
                <div class="row mb-4 bg-light p-3 rounded border">
                    <div class="col-md-3">
                        <label class="font-weight-bold">1. Device</label>
                        <select id="deviceSelect" class="form-select" onchange="onFbDeviceChange()">
                            <option value="">-- Pilih Device --</option>
                            <?php foreach ($devices as $d): ?>
                                <?php $devCode = $d['code'] ?? $d['device_code'] ?? ''; ?>
                                <option value="<?= esc($devCode) ?>"><?= esc($d['name'] ?? $devCode) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="font-weight-bold">2. Process</label>
                        <select id="processNameSelect" class="form-select" onchange="onFbProcessNameChange()" disabled>
                            <option value="">-- Pilih Device Dulu --</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="font-weight-bold">3. Doc. Type</label>
                        <select id="processSelect" class="form-select" onchange="onFbProcessChange()" disabled>
                            <option value="">-- Pilih Process Dulu --</option>
                        </select>
                        <input type="hidden" id="docTypeSelect" value="">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="button" id="btnLoadForm" class="btn btn-primary w-100" disabled>
                            <i class="fas fa-search"></i> Load Form
                        </button>
                    </div>
                </div>

                <!-- 2. REVISION HEADER & ACTION -->
                <div id="revisionHeader" class="d-none mb-3 p-3 bg-white border rounded shadow-sm d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <h5 class="m-0 font-weight-bold">
                                Status Dokumen: <span id="lblRevisi" class="badge bg-danger fs-6">Revisi -</span>
                            </h5>
                            <select id="fbRevisionSelect" class="form-select form-select-sm border-secondary fw-semibold" style="width: auto; min-width: 175px;" title="Ganti / Lihat Versi Revisi Terdahulu"></select>
                        </div>
                        <small class="text-muted">Gunakan tombol panah pada tabel untuk menggeser urutan kolom, atau tombol di kanan untuk preview, clone, standar model, &amp; naik revisi.</small>
                    </div>
                    <div class="d-flex gap-2 flex-wrap align-items-center">
                        <!-- PENGUBAH KATEGORI ARAH STARTUP (MENURUN VS MENDATAR) -->
                        <div id="startupLayoutBar" class="d-none d-flex align-items-center gap-1 bg-light p-1 rounded border border-info me-1">
                            <span class="badge bg-info text-dark"><i class="fas fa-arrows-alt"></i> Arah Startup:</span>
                            <select id="fbStartupLayoutSelect" class="form-select form-select-sm" style="min-width: 180px;">
                                <option value="startup">Menurun (Vertikal)</option>
                                <option value="startup_horizontal">Mendatar (Horizontal)</option>
                            </select>
                        </div>

                        <!-- PENGATURAN TEMPLATE & KOLOM SISTEM HISTORY (TERSEDIA UNTUK STARTUP, PRODUCTION, & FOREGOING) -->
                        <button type="button" class="btn btn-primary btn-sm fw-bold text-nowrap" id="btnOpenHistoryConfig" title="Atur Template & Kolom Sistem Kiri/Kanan Output History, Excel, dan PDF sesuai kategori form">
                            <i class="fas fa-columns"></i> Template &amp; Kolom History
                            <span id="badgeHistoryConfigMode" class="badge bg-warning text-dark ms-1">Default</span>
                        </button>

                        <!-- FILTER & PENGATUR STANDAR MODEL UNIVERSAL -->
                        <div id="foregoingModelBar" class="d-none d-flex align-items-center gap-1 bg-light p-1 rounded border border-primary me-1">
                            <span class="badge bg-primary"><i class="fas fa-microchip"></i> Model:</span>
                            <select id="fbModelSelect" class="form-select form-select-sm" style="min-width: 165px;">
                                <option value="">-- Pilih Model --</option>
                            </select>
                            <button type="button" class="btn btn-primary btn-sm" id="btnOpenModelStd" title="Atur Standar Min/Max untuk Model ini">
                                <i class="fas fa-sliders-h"></i> Standar Model
                            </button>
                            <button type="button" class="btn btn-outline-dark btn-sm" id="btnManageModels" title="Tambah / Edit / Hapus Daftar Model">
                                <i class="fas fa-cog"></i> Kelola Model
                            </button>
                        </div>

                        <button type="button" class="btn btn-info text-white btn-sm fw-bold" id="btnOpenLivePreview" title="Simulasi Langsung Tampilan Form Input Operator & Tabel History">
                            <i class="fas fa-eye"></i> Live Preview
                        </button>
                        <button type="button" class="btn btn-outline-primary btn-sm" id="btnOpenCloneForm" title="Salin Struktur Parameter & SOP dari Proses Lain">
                            <i class="fas fa-clone"></i> Clone dari Proses Lain
                        </button>
                        <button type="button" class="btn btn-outline-warning text-dark btn-sm fw-bold" id="btnOpenPresetConfig" title="Atur Pilihan Model / Tipe Chip / Resep yang Mengubah Batas Standar Parameter">
                            <i class="fas fa-layer-group text-primary"></i> Preset Varian (Chip / Model)
                        </button>
                        <button type="button" class="btn btn-outline-info btn-sm" id="btnOpenSopNote" title="Atur Catatan SOP & Mode Layout Form">
                            <i class="fas fa-sticky-note"></i> Catatan SOP & Layout
                        </button>
                        <button type="button" class="btn btn-dark btn-sm" id="btnOpenExportHardcode" title="Lihat, Salin, atau Download Hard Code PHP (Input & History) tanpa mengubah file project">
                            <i class="fas fa-code text-warning"></i> Export / Salin Hard Code
                        </button>
                        <button type="button" class="btn btn-outline-success btn-sm" id="btnExportCsv" title="Download Template CSV atau Export Parameter Saat Ini">
                            <i class="fas fa-file-csv"></i> Download CSV
                        </button>
                        <button type="button" class="btn btn-primary btn-sm fw-bold" id="btnOpenImportCsv" title="Upload CSV, Excel (.xlsx/.xls), atau PDF (.pdf) untuk meregenerate parameter otomatis">
                            <i class="fas fa-file-upload"></i> Upload CSV / Excel / PDF
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="btnResyncHtml" title="Reset mengikuti file form HTML bawaan">
                            <i class="fas fa-sync-alt"></i> Tarik Ulang dari File Asli
                        </button>
                        <button type="button" class="btn btn-outline-success btn-sm" id="btnAddNewTable" title="Tambah Bagian / Tabel Baru (Pilih bentuk Mendatar, Menurun, atau Matriks seperti Foregoing)">
                            <i class="fas fa-table"></i> + Tambah Tabel Baru
                        </button>
                        <button type="button" class="btn btn-success btn-sm" id="btnAddUtama">
                            <i class="fas fa-plus-circle"></i> Tambah Parameter Utama (Induk)
                        </button>
                        <button type="button" class="btn btn-warning btn-sm fw-bold text-dark" id="btnUpRevisi">
                            <i class="fas fa-level-up-alt"></i> NAIKKAN REVISI
                        </button>
                    </div>
                </div>

                <!-- 3. WADAH TABEL VISUAL BUILDER -->
                <div id="visualBuilderContainer" class="mt-3"></div>
            </div>
        </div>
    </div>

    <!-- MODAL 1: BUILDER PARAMETER REKURSIF TANPA BATAS -->
    <div class="modal fade" id="modalForm" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <form id="formParamTree">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title fw-bold" id="modalTitle">Atur Struktur Parameter</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body bg-light">
                        <input type="hidden" id="revisionId" name="revision_id">

                        <div id="infoIndukBox" class="alert alert-info py-2 d-none mb-3">
                            <i class="fas fa-info-circle"></i> Menambahkan sub-parameter di bawah induk: <strong id="lblNamaInduk">-</strong>
                        </div>

                        <div class="card card-body border-success mb-3 d-none" id="boxPindahInduk">
                            <div class="row g-2">
                                <div class="col-md-5" id="colRootTableSelect">
                                    <label for="root_table_index" class="form-label fw-bold text-success mb-1">
                                        <i class="fas fa-table"></i> Lokasi Tabel (Bagian)
                                    </label>
                                    <select class="form-select form-select-sm border-success" id="root_table_index" name="root_table_index"></select>
                                </div>
                                <div class="col-md-7" id="colRootParentSelect">
                                    <label for="root_parent_id" class="form-label fw-bold text-success mb-1">
                                        <i class="fas fa-sitemap"></i> Posisi Induk Parameter Ini
                                    </label>
                                    <select class="form-select form-select-sm border-success" id="root_parent_id" name="root_parent_id"></select>
                                </div>
                            </div>
                            <small class="text-muted mt-1">Ubah <b>Lokasi Tabel</b> untuk memindahkan parameter ini (beserta seluruh anak-anaknya) ke tabel lain atau ke tabel baru, atau ubah <b>Posisi Induk</b> untuk memindahkannya ke bawah grup lain.</small>
                        </div>

                        <div id="treeBuilderRoot"></div>
                    </div>
                    <div class="modal-footer bg-white">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary px-4" id="btnSimpanParam">
                            <i class="fas fa-save"></i> Simpan Seluruh Struktur
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL 2: CRUD BARIS & HEADER SAMPLE / LABEL (POS) FOREGOING -->
    <div class="modal fade" id="modalMatrixRow" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="formMatrixRow">
                    <div class="modal-header bg-dark text-white">
                        <h5 class="modal-title fw-bold" id="modalMatrixRowTitle">Tambah Baris Posisi</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="matrixRowMode" name="mode" value="add">
                        <input type="hidden" id="matrixOldLabel" name="old_label" value="">
                        <input type="hidden" id="matrixHeaderTableIdx" name="table_index" value="">
                        <input type="hidden" id="matrixHeaderRawStd" name="old_raw_std" value="">
                        <input type="hidden" id="matrixHeaderIsMulti" name="is_multi_group" value="0">

                        <div class="mb-3">
                            <label for="matrixRowLabel" class="form-label fw-bold">Nama:</label>
                            <input type="text" class="form-control" id="matrixRowLabel" name="row_label" placeholder="Contoh: Sample, Pos, Axis, atau Y" required>
                        </div>

                        <div class="mb-3 d-none" id="boxMatrixHeaderLevel">
                            <label for="matrixHeaderLevel" class="form-label fw-bold">Posisi Tingkat Header Kolom Ini:</label>
                            <select class="form-select" id="matrixHeaderLevel" name="header_level">
                                <option value="0">Tingkat 1 &mdash; Di Luar Grup Induk (Paling Atas / Sejajar)</option>
                                <option value="1">Tingkat 2 &mdash; Di Bawah Grup Induk Pertama</option>
                                <option value="2">Tingkat 3 &mdash; Di Bawah Sub-Grup Tingkat 2</option>
                            </select>
                            <small class="text-muted d-block mt-1">
                                Pilih <b>Tingkat 2</b> jika kolom <code>Sample</code> ingin masuk ke dalam naungan grup induk (contoh: di bawah <i>Measuring of 2x Bonding...</i>), bukan berdiri di luar sebagai kolom terpisah.
                            </small>
                        </div>

                        <div class="mb-3" id="boxMatrixAfterRow">
                            <label for="matrixAfterRow" class="form-label fw-bold">Letakkan Posisi Baris:</label>
                            <select class="form-select" id="matrixAfterRow" name="after_row"></select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success" id="btnSaveMatrixRow">
                            <i class="fas fa-check"></i> Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL 3: PENGATUR STANDAR PER MODEL (UNIVERSAL + PILIH TARGET PARAMETER) -->
    <div class="modal fade" id="modalModelStd" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <form id="formModelStd">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title fw-bold">
                            <i class="fas fa-sliders-h"></i> Standar Model: <span id="lblModalModelName" class="badge bg-warning text-dark fs-6">-</span>
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="stdModelId">
                        <input type="hidden" id="stdModelName">

                        <!-- BAR STATUS TARGET PARAMETER STANDAR MODEL -->
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2 p-2 rounded border border-primary bg-primary bg-opacity-10">
                            <div class="small">
                                <i class="fas fa-crosshairs text-primary me-1"></i>
                                <b>Target Parameter:</b>
                                <span id="lblModelTargetSummary" class="badge bg-secondary ms-1">Otomatis (Default)</span>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary fw-bold py-0 px-2" id="btnToggleModelTargetPicker">
                                <i class="fas fa-list-check me-1"></i> Pilih Target Parameter
                            </button>
                        </div>

                        <!-- PANEL PEMILIH TARGET PARAMETER (PER REVISI FORM) -->
                        <div id="boxModelTargetPicker" class="card border-primary mb-3 d-none">
                            <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center">
                                <span class="fw-bold text-primary small"><i class="fas fa-sitemap me-1"></i> Atur Parameter yang Mengikuti Standar Model (Berlaku untuk Semua Model di Form Ini)</span>
                                <button type="button" class="btn-close btn-sm" id="btnCloseModelTargetPicker" aria-label="Tutup"></button>
                            </div>
                            <div class="card-body p-2">
                                <div class="d-flex flex-wrap gap-3 mb-2 pb-2 border-bottom">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="modelTargetMode" id="radTargetAuto" value="auto" checked>
                                        <label class="form-check-label small fw-bold" for="radTargetAuto">Otomatis (Default — Matriks 2D / Semua Angka)</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="modelTargetMode" id="radTargetCustom" value="custom">
                                        <label class="form-check-label small fw-bold text-primary" for="radTargetCustom">Pilih Target Parameter Sendiri</label>
                                    </div>
                                </div>

                                <div id="boxCustomTargetList" class="d-none">
                                    <div class="alert alert-info py-1 px-2 small mb-2">
                                        <i class="fas fa-lightbulb me-1"></i> Centang <b>Grup Parameter</b> (misal <i>Die Bond Strength</i>) agar 1 batas Min/Max otomatis berlaku untuk semua sample di dalamnya, atau centang <b>Kolom Spesifik</b> jika tiap sample beda standar.
                                    </div>
                                    <div class="input-group input-group-sm mb-2">
                                        <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                                        <input type="text" id="inpFilterModelTarget" class="form-control" placeholder="Cari nama grup / parameter / kode parXXX...">
                                    </div>
                                    <div id="modelTargetChecklistContainer" class="border rounded p-2 bg-white" style="max-height: 230px; overflow-y: auto;"></div>
                                </div>

                                <div class="d-flex justify-content-end gap-2 mt-2 pt-2 border-top">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="btnCancelModelTargets">Batal</button>
                                    <button type="button" class="btn btn-sm btn-success fw-bold" id="btnSaveModelTargets">
                                        <i class="fas fa-check me-1"></i> Simpan Pilihan Target
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 bg-light p-2 rounded border">
                            <small class="text-muted flex-grow-1">Atur batas <b>Min</b> (&ge;) dan <b>Max</b> (&le;) untuk setiap target parameter pada model ini. Kosongkan salah satu jika hanya satu sisi (misal hanya Min &ge; 1.2). Matikan centang <b>Aktif</b> jika tidak diukur.</small>
                            <div class="d-flex align-items-center gap-1" style="min-width: 240px;">
                                <select id="copyFromModelSelect" class="form-select form-select-sm">
                                    <option value="">-- Copy Standar dari Model Lain --</option>
                                </select>
                            </div>
                        </div>

                        <div id="boxModelStdTypeWarning" class="alert alert-warning py-2 px-3 small d-none mb-2"></div>

                        <table class="table table-bordered align-middle text-center mb-0">
                            <thead class="table-secondary">
                                <tr>
                                    <th width="36%">Item / Parameter Target</th>
                                    <th width="14%">Status Ukur</th>
                                    <th width="25%">Batas Minimum (&ge;)</th>
                                    <th width="25%">Batas Maksimum (&le;)</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyModelStdRows"></tbody>
                        </table>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" id="btnSaveModelStd">
                            <i class="fas fa-save"></i> Simpan Standar Model Ini
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL 4: KELOLA DAFTAR MODEL (TAMBAH / EDIT / HAPUS MODEL) -->
    <div class="modal fade" id="modalManageModels" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold"><i class="fas fa-microchip"></i> Kelola Daftar Model (<span id="lblManageProc">-</span>)</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="formCrudModel" class="row g-2 mb-3 pb-3 border-bottom">
                        <input type="hidden" id="crudModelId" value="">
                        <div class="col-8">
                            <input type="text" class="form-control form-control-sm" id="crudModelName" placeholder="Ketik Nama Model (Cth: GH15130D8C)" onkeyup="this.value = this.value.toUpperCase()" required>
                        </div>
                        <div class="col-4 d-flex gap-1">
                            <button type="submit" class="btn btn-sm btn-success w-100" id="btnSubmitCrudModel">
                                <i class="fas fa-plus"></i> Tambah
                            </button>
                            <button type="button" class="btn btn-sm btn-secondary d-none" id="btnCancelEditModel">Batal</button>
                        </div>
                    </form>

                    <div style="max-height: 300px; overflow-y: auto;">
                        <table class="table table-sm table-bordered align-middle text-center mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Model Name</th>
                                    <th>Standar</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyCrudModels"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- MODAL 5: PENGATURAN CATATAN SOP & MODE LAYOUT -->
    <div class="modal fade" id="modalSopNote" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form id="formSopNote">
                    <div class="modal-header bg-info text-white">
                        <h5 class="modal-title fw-bold">
                            <i class="fas fa-sticky-note"></i> Pengaturan Catatan SOP & Mode Layout
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body bg-light">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Mode Layout Tampilan:</label>
                            <select class="form-select" id="sopLayoutModeSelect" name="layout_mode">
                                <option value="standard">Standard (Tampilan Normal Tunggal)</option>
                                <option value="matrix_grid">Matriks 2D Grid (Multiple Rows seperti Front/Back pada LDSM SL56)</option>
                            </select>
                            <small class="text-muted">Pilih <b>Matriks 2D Grid</b> jika form ini membutuhkan baris bertingkat banyak (seperti Front 1, Front 2, Back 1, Back 2).</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Catatan SOP / Kriteria Inspeksi (Tampil di Bawah Form Input & History):</label>
                            <textarea class="form-control" id="sopCatatanText" name="catatan_sop" rows="6" placeholder="Contoh:&#10;@ : Tulis hasil pemeriksaan sesuai angka alat ukur.&#10;* : Beri tanda V jika OK dan X jika NG.&#10;# : Isi note apabila ada penggantian part."></textarea>
                            <small class="text-muted">Catatan ini akan otomatis muncul pada form input operator dan lembar history pemeriksaan.</small>
                        </div>
                    </div>
                    <div class="modal-footer bg-white">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-info text-white px-4" id="btnSaveSopNote">
                            <i class="fas fa-save"></i> Simpan Catatan & Mode
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- MODAL 5B: PENGATURAN TEMPLATE & KOLOM SISTEM OUTPUT HISTORY (WEB, EXCEL, PDF) — STARTUP, PRODUCTION, FOREGOING -->
    <div class="modal fade" id="modalHistoryConfig" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <form id="formHistoryConfig" class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold d-flex align-items-center flex-wrap gap-2">
                        <span><i class="fas fa-columns me-1"></i> Pengaturan Template &amp; Kolom Sistem History (Web, Excel &amp; PDF)</span>
                        <span id="hcModalCategoryBadge" class="badge bg-warning text-dark">STARTUP</span>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body bg-light" style="max-height: 75vh; overflow-y: auto;">
                        <div class="alert alert-info py-2 px-3 small mb-3" id="hcModalIntroAlert">
                            <i class="fas fa-info-circle me-1"></i>
                            Pengaturan ini hanya mengatur <b>format tampilan History Web, Export Excel, dan Export PDF</b> tanpa mengubah cara operator mengisi form input.
                            Pilih salah satu <b>Preset Template</b> di bawah sesuai kategori form, lalu Anda tetap bebas mencentang/menghapus kolom sistem di Kiri maupun Kanan.
                        </div>

                        <!-- SWITCHER 2 KATEGORI KHUSUS STARTUP: MENURUN VS MENDATAR -->
                        <div id="hcStartupDirSwitcher" class="card border-info mb-3 d-none">
                            <div class="card-body py-2 px-3 bg-white d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <div class="small fw-bold text-dark">
                                    <i class="fas fa-exchange-alt text-info me-1"></i> Kategori Output Startup:
                                </div>
                                <div class="btn-group btn-group-sm" role="group" aria-label="Pilih Kategori Startup">
                                    <button type="button" class="btn btn-outline-primary fw-bold hc-startup-cat-btn" data-startup-cat="startup_vertical">
                                        <i class="fas fa-arrows-alt-v me-1"></i> Startup Menurun (Vertikal)
                                    </button>
                                    <button type="button" class="btn btn-outline-success fw-bold hc-startup-cat-btn" data-startup-cat="startup_horizontal">
                                        <i class="fas fa-arrows-alt-h me-1"></i> Startup Mendatar (Horizontal / Bulanan)
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- 1. PILIH PRESET TEMPLATE (DINAMIS SESUAI KATEGORI: STARTUP MENURUN / STARTUP MENDATAR / PRODUCTION / FOREGOING) -->
                        <div class="fw-bold small mb-2 text-dark">1. Pilih Preset Template Output (<span id="hcPresetCatLabel">Startup</span>):</div>
                        <div class="row g-2 mb-3" id="hcPresetCards"></div>

                        <!-- 2. LIVE PREVIEW SUSUNAN KOLOM / BARIS -->
                        <div class="card border-secondary mb-3">
                            <div class="card-body py-2 px-3 bg-white">
                                <div class="small fw-bold text-muted mb-1"><i class="fas fa-eye text-primary me-1"></i> Preview Susunan Tabel Output:</div>
                                <div id="hcLiveColPreview" class="d-flex flex-wrap align-items-center gap-1"></div>
                            </div>
                        </div>

                        <!-- 3A. KONFIGURASI KHUSUS STARTUP MENURUN (VERTIKAL) -->
                        <div id="hcVerticalOptionsWrap" class="d-none">
                            <div class="row g-3 mb-3">
                                <!-- BARIS INFO ATAS (HEADER TANGGAL) -->
                                <div class="col-md-6">
                                    <div class="card h-100 border-primary">
                                        <div class="card-header py-2 bg-primary bg-opacity-10 fw-bold text-primary small">
                                            <i class="fas fa-arrow-up me-1"></i> 2A. Baris Info Header ATAS (Area Tanggal)
                                        </div>
                                        <div class="card-body py-2 bg-white">
                                            <div class="row g-2 small">
                                                <div class="col-6">
                                                    <div class="form-check"><input class="form-check-input hc-vhdr-row" type="checkbox" value="date" id="hcVH_date" checked disabled><label class="form-check-label fw-semibold" for="hcVH_date">Date (Tanggal — Wajib)</label></div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="form-check"><input class="form-check-input hc-vhdr-row" type="checkbox" value="day" id="hcVH_day"><label class="form-check-label fw-semibold" for="hcVH_day">Day (Nama Hari di Tanggal)</label></div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="form-check"><input class="form-check-input hc-vhdr-row" type="checkbox" value="shift_group" id="hcVH_shift_group"><label class="form-check-label" for="hcVH_shift_group">Shift / Group</label></div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="form-check"><input class="form-check-input hc-vhdr-row" type="checkbox" value="machno" id="hcVH_machno"><label class="form-check-label" for="hcVH_machno">Mch. No. (Di Header Kolom)</label></div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="form-check"><input class="form-check-input hc-vhdr-row" type="checkbox" value="model" id="hcVH_model"><label class="form-check-label" for="hcVH_model">Model</label></div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="form-check"><input class="form-check-input hc-vhdr-row" type="checkbox" value="lotno" id="hcVH_lotno"><label class="form-check-label" for="hcVH_lotno">Lot No.</label></div>
                                                </div>
                                            </div>
                                            <div class="text-muted mt-2" style="font-size:0.75rem;">
                                                <i class="fas fa-lightbulb text-warning"></i> Baris info yang dicentang tampil di bawah baris tanggal pada tiap kolom hasil pemeriksaan.
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- BARIS SISTEM BAWAH (FOOTER TABEL) -->
                                <div class="col-md-6">
                                    <div class="card h-100 border-success">
                                        <div class="card-header py-2 bg-success bg-opacity-10 fw-bold text-success small">
                                            <i class="fas fa-arrow-down me-1"></i> 2B. Baris Sistem BAWAH (Footer Tabel)
                                        </div>
                                        <div class="card-body py-2 bg-white">
                                            <div class="row g-2 small">
                                                <div class="col-6">
                                                    <div class="form-check"><input class="form-check-input hc-vftr-row" type="checkbox" value="operator" id="hcVF_operator"><label class="form-check-label fw-semibold" for="hcVF_operator">Operator (EMP ID)</label></div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="form-check"><input class="form-check-input hc-vftr-row" type="checkbox" value="checked" id="hcVF_checked"><label class="form-check-label fw-semibold" for="hcVF_checked">Checked (Approver / Role)</label></div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="form-check"><input class="form-check-input hc-vftr-row" type="checkbox" value="status" id="hcVF_status"><label class="form-check-label" for="hcVF_status">Status Approval</label></div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="form-check"><input class="form-check-input hc-vftr-row" type="checkbox" value="time" id="hcVF_time"><label class="form-check-label" for="hcVF_time">Time (Jam Input)</label></div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="form-check"><input class="form-check-input hc-vftr-row" type="checkbox" value="note" id="hcVF_note"><label class="form-check-label fw-semibold" for="hcVF_note">Note # (Catatan Bawah)</label></div>
                                                </div>
                                            </div>
                                            <div class="text-muted mt-2" style="font-size:0.75rem;">
                                                <i class="fas fa-check-circle text-success"></i> Standar pabrik: <b>Operator</b>, <b>Checked</b>, dan <b>Note #</b>. Tambahkan <b>Status Approval</b> &amp; <b>Time</b> bila perlu (ala Burn In / Die Bonding).
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 3. PENGATURAN LABEL HEADER STARTUP MENURUN -->
                            <div class="card border-secondary">
                                <div class="card-header py-2 bg-white fw-bold small">
                                    <i class="fas fa-sliders-h text-primary me-1"></i> 3. Pengaturan Label Header Tabel Menurun
                                </div>
                                <div class="card-body bg-white py-2 small">
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label for="hcVertItemHeader" class="form-label fw-bold mb-1">Judul Kolom Item:</label>
                                            <input type="text" class="form-control form-control-sm" id="hcVertItemHeader" value="Start Up Check Item" placeholder="Start Up Check Item">
                                        </div>
                                        <div class="col-md-4">
                                            <label for="hcVertResultHeader" class="form-label fw-bold mb-1">Judul Kolom Hasil (Kanan):</label>
                                            <input type="text" class="form-control form-control-sm" id="hcVertResultHeader" value="Hasil Start Up Check" placeholder="Hasil Start Up Check">
                                        </div>
                                        <div class="col-md-4">
                                            <label for="hcVertDayLang" class="form-label fw-bold mb-1">Bahasa Hari (bila Day aktif):</label>
                                            <select class="form-select form-select-sm" id="hcVertDayLang">
                                                <option value="id">Indonesia (Sen, Sel, Rab...)</option>
                                                <option value="en">English (Mon, Tue, Wed...)</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 3B. KONFIGURASI KOLOM KIRI / KANAN & OPSI DETAIL (MENDATAR: STARTUP MENDATAR / PRODUCTION / FOREGOING) -->
                        <div id="hcCustomOptionsWrap">
                            <div class="row g-3 mb-3">
                                <!-- KOLOM SISTEM KIRI -->
                                <div class="col-md-6">
                                    <div class="card h-100 border-primary">
                                        <div class="card-header py-2 bg-primary bg-opacity-10 fw-bold text-primary small">
                                            <i class="fas fa-arrow-left me-1"></i> 2A. Kolom Sistem Sebelah KIRI (Sebelum Parameter)
                                        </div>
                                        <div class="card-body py-2 bg-white">
                                            <div class="row g-2 small">
                                                <div class="col-6 hc-col-opt" data-cats="startup,production,foregoing">
                                                    <div class="form-check"><input class="form-check-input hc-left-col" type="checkbox" value="no" id="hcL_no"><label class="form-check-label" for="hcL_no">No. (Nomor Urut)</label></div>
                                                </div>
                                                <div class="col-6 hc-col-opt" data-cats="startup,production,foregoing">
                                                    <div class="form-check"><input class="form-check-input hc-left-col" type="checkbox" value="operator" id="hcL_operator"><label class="form-check-label fw-semibold" for="hcL_operator" id="lblHcL_operator">Operator (di Kiri)</label></div>
                                                </div>
                                                <div class="col-6 hc-col-opt" data-cats="startup,production,foregoing">
                                                    <div class="form-check"><input class="form-check-input hc-left-col" type="checkbox" value="shift_group" id="hcL_shift_group"><label class="form-check-label fw-semibold" for="hcL_shift_group">Shift/Group</label></div>
                                                </div>
                                                <div class="col-6 hc-col-opt" data-cats="production">
                                                    <div class="form-check"><input class="form-check-input hc-left-col" type="checkbox" value="operator_finish" id="hcL_operator_finish"><label class="form-check-label fw-semibold text-primary" for="hcL_operator_finish">Operator Finish</label></div>
                                                </div>
                                                <div class="col-6 hc-col-opt" data-cats="production">
                                                    <div class="form-check"><input class="form-check-input hc-left-col" type="checkbox" value="shift_group_finish" id="hcL_shift_group_finish"><label class="form-check-label text-primary" for="hcL_shift_group_finish">Shift/Group Finish</label></div>
                                                </div>
                                                <div class="col-6 hc-col-opt" data-cats="startup,production,foregoing">
                                                    <div class="form-check"><input class="form-check-input hc-left-col" type="checkbox" value="machno" id="hcL_machno"><label class="form-check-label fw-semibold" for="hcL_machno">Mch. No. (Di Tabel)</label></div>
                                                </div>
                                                <div class="col-6 hc-col-opt" data-cats="startup,production,foregoing">
                                                    <div class="form-check"><input class="form-check-input hc-left-col" type="checkbox" value="model" id="hcL_model"><label class="form-check-label fw-semibold" for="hcL_model">Model</label></div>
                                                </div>
                                                <div class="col-6 hc-col-opt" data-cats="startup,production,foregoing">
                                                    <div class="form-check"><input class="form-check-input hc-left-col" type="checkbox" value="lotno" id="hcL_lotno"><label class="form-check-label fw-semibold" for="hcL_lotno">Lot No.</label></div>
                                                </div>
                                                <div class="col-6 hc-col-opt" data-cats="startup,production,foregoing">
                                                    <div class="form-check"><input class="form-check-input hc-left-col" type="checkbox" value="date" id="hcL_date"><label class="form-check-label fw-semibold" for="hcL_date">Date (Tanggal)</label></div>
                                                </div>
                                                <div class="col-6 hc-col-opt" data-cats="startup,production,foregoing">
                                                    <div class="form-check"><input class="form-check-input hc-left-col" type="checkbox" value="day" id="hcL_day"><label class="form-check-label" for="hcL_day">Day (Hari Auto)</label></div>
                                                </div>
                                                <div class="col-6 hc-col-opt" data-cats="startup,production,foregoing">
                                                    <div class="form-check"><input class="form-check-input hc-left-col" type="checkbox" value="shift" id="hcL_shift"><label class="form-check-label" for="hcL_shift">Shift (A / B / C)</label></div>
                                                </div>
                                                <div class="col-6 hc-col-opt" data-cats="production">
                                                    <div class="form-check"><input class="form-check-input hc-left-col" type="checkbox" value="time_in_out" id="hcL_time_in_out"><label class="form-check-label fw-semibold text-primary" for="hcL_time_in_out">Time (IN / OUT)</label></div>
                                                </div>
                                                <div class="col-6 hc-col-opt" data-cats="startup,production,foregoing">
                                                    <div class="form-check"><input class="form-check-input hc-left-col" type="checkbox" value="status" id="hcL_status"><label class="form-check-label" for="hcL_status">Status Approval (di Kiri)</label></div>
                                                </div>
                                            </div>
                                            <div class="text-muted mt-2" id="hcLeftColHint" style="font-size:0.75rem;">
                                                <i class="fas fa-lightbulb text-warning"></i> Pilih kolom identitas transaksi yang ingin tampil di sisi kiri sebelum kolom parameter.
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- KOLOM SISTEM KANAN -->
                                <div class="col-md-6">
                                    <div class="card h-100 border-success">
                                        <div class="card-header py-2 bg-success bg-opacity-10 fw-bold text-success small">
                                            <i class="fas fa-arrow-right me-1"></i> 2B. Kolom Sistem Sebelah KANAN (Sesudah Parameter)
                                        </div>
                                        <div class="card-body py-2 bg-white">
                                            <div class="row g-2 small">
                                                <div class="col-6 hc-col-opt" data-cats="startup,production,foregoing">
                                                    <div class="form-check"><input class="form-check-input hc-right-col" type="checkbox" value="operator" id="hcR_operator"><label class="form-check-label fw-semibold" for="hcR_operator">Operator (EMP ID)</label></div>
                                                </div>
                                                <div class="col-6 hc-col-opt" data-cats="production">
                                                    <div class="form-check"><input class="form-check-input hc-right-col" type="checkbox" value="operator_finish" id="hcR_operator_finish"><label class="form-check-label text-primary" for="hcR_operator_finish">Operator Finish (EMP ID)</label></div>
                                                </div>
                                                <div class="col-6 hc-col-opt" data-cats="startup,production,foregoing">
                                                    <div class="form-check"><input class="form-check-input hc-right-col" type="checkbox" value="checked" id="hcR_checked"><label class="form-check-label fw-semibold" for="hcR_checked">Checked (Approver / &check;)</label></div>
                                                </div>
                                                <div class="col-6 hc-col-opt" data-cats="startup,production,foregoing">
                                                    <div class="form-check"><input class="form-check-input hc-right-col" type="checkbox" value="status" id="hcR_status"><label class="form-check-label" for="hcR_status">Status Approval</label></div>
                                                </div>
                                                <div class="col-6 hc-col-opt" data-cats="startup,production,foregoing">
                                                    <div class="form-check"><input class="form-check-input hc-right-col" type="checkbox" value="time" id="hcR_time"><label class="form-check-label" for="hcR_time">Time (Jam Input)</label></div>
                                                </div>
                                                <div class="col-6 hc-col-opt" data-cats="startup,production,foregoing">
                                                    <div class="form-check"><input class="form-check-input hc-right-col" type="checkbox" value="note" id="hcR_note"><label class="form-check-label" for="hcR_note">Note (Kolom Catatan)</label></div>
                                                </div>
                                            </div>
                                            <div class="text-muted mt-3" id="hcRightColHint" style="font-size:0.75rem;">
                                                <i class="fas fa-check-circle text-success"></i> Centang kolom yang ingin ditampilkan di ujung kanan tabel (misalnya <b>Operator</b>, <b>Checked</b>, atau <b>Note</b>).
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 3. OPSI TAMBAHAN KHUSUS PRODUCTION / FOREGOING -->
                            <div id="hcNonStartupDetailCard" class="card border-secondary d-none">
                                <div class="card-header py-2 bg-white fw-bold small">
                                    <i class="fas fa-sliders-h text-primary me-1"></i> 3. Pengaturan Tambahan &amp; Proteksi Struktur Parameter
                                </div>
                                <div class="card-body bg-white py-2 small">
                                    <div class="alert alert-success py-2 px-3 mb-2 small">
                                        <i class="fas fa-shield-alt me-1"></i>
                                        <b>Struktur Parameter Tetap Utuh 100%:</b> Seluruh header bertingkat, baris <b>Matriks 2D</b> (<code>X, Y, Z, &theta;</code> / <code>Sample 1, Sample 2</code>),
                                        serta pengaturan <b>Lipat / Tumpuk Tabel</b> tetap dipertahankan di tengah tabel — hanya kolom sistem Kiri &amp; Kanan yang menyesuaikan pilihan Anda di atas.
                                    </div>
                                    <div class="row g-2 align-items-center">
                                        <div class="col-md-4">
                                            <label for="hcDayLangNonStartup" class="form-label fw-bold mb-1">Bahasa Kolom Day (jika dicentang):</label>
                                            <select class="form-select form-select-sm" id="hcDayLangNonStartup">
                                                <option value="id">Indonesia (Sen, Sel, Rab...)</option>
                                                <option value="en">English (Mon, Tue, Wed...)</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-check form-switch mt-3">
                                                <input class="form-check-input" type="checkbox" id="hcShowContentsBoxNonStartup">
                                                <label class="form-check-label fw-bold" for="hcShowContentsBoxNonStartup">Cetak Catatan SOP di Bawah Tabel (Excel/PDF)</label>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <label for="hcContentsTitleNonStartup" class="form-label fw-bold mb-1">Judul Kotak Catatan Bawah:</label>
                                            <input type="text" class="form-control form-control-sm" id="hcContentsTitleNonStartup" value="Catatan :" placeholder="Catatan : / Keterangan :">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 3. PENGATURAN KODE HURUF, LEGENDA CONTENTS & TATA LETAK (KHUSUS STARTUP MENDATAR / BULANAN) -->
                            <div id="hcStartupDetailCard" class="card border-secondary">
                                <div class="card-header py-2 bg-white fw-bold small">
                                    <i class="fas fa-sliders-h text-primary me-1"></i> 3. Pengaturan Kode Huruf, Kotak Legenda (<code>Contents :</code>) &amp; Tata Letak (Khusus Mendatar / Bulanan)
                                </div>
                                <div class="card-body bg-white py-3">
                                    <div class="alert alert-light border py-2 px-3 mb-3 small text-muted">
                                        <i class="fas fa-info-circle text-primary me-1"></i>
                                        <b>Kegunaan bagian ini:</b> Jika parameter Startup Mendatar banyak/panjang, aktifkan <b>Kode Huruf (<code>A@</code>, <code>B@</code>, <code>C*</code>)</b> agar header kolom ringkas &amp; muat 1 halaman, lalu nyalakan <b>Kotak Legenda (<code>Contents :</code>)</b> agar kepanjangan tiap huruf + standar nilainya otomatis dicetak di samping atau bawah tabel.
                                    </div>
                                    <div class="row g-3 small">
                                        <div class="col-md-6">
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="hcUseLetterCodes">
                                                <label class="form-check-label fw-bold" for="hcUseLetterCodes">Singkat Header Item Jadi Kode Huruf (<code>A@</code>, <code>B@</code>, <code>C*</code>, <code>D*</code>)</label>
                                            </div>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="hcShowContentsBox">
                                                <label class="form-check-label fw-bold" for="hcShowContentsBox">Tampilkan Kotak Legenda Item &amp; Standar (<code>Contents :</code>)</label>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <label for="hcCheckItemHeader" class="form-label fw-bold mb-1">Judul Grup Check Item:</label>
                                            <input type="text" class="form-control form-control-sm" id="hcCheckItemHeader" value="Start Up Check Item" placeholder="Start Up Check Item">
                                        </div>
                                        <div class="col-md-3">
                                            <label for="hcDayLang" class="form-label fw-bold mb-1">Bahasa Kolom Day:</label>
                                            <select class="form-select form-select-sm" id="hcDayLang">
                                                <option value="id">Indonesia (Sen, Sel, Rab...)</option>
                                                <option value="en">English (Mon, Tue, Wed...)</option>
                                            </select>
                                        </div>

                                        <div class="col-md-4">
                                            <label for="hcContentsTitle" class="form-label fw-bold mb-1">Judul Kotak Legenda:</label>
                                            <input type="text" class="form-control form-control-sm" id="hcContentsTitle" value="Contents :" placeholder="Contents : / Start up check item :">
                                        </div>
                                        <div class="col-md-4">
                                            <label for="hcContentsPosition" class="form-label fw-bold mb-1">Posisi Kotak Legenda:</label>
                                            <select class="form-select form-select-sm" id="hcContentsPosition">
                                                <option value="right">Samping Kanan Tabel (ala FF-D2-006)</option>
                                                <option value="bottom">Di Bawah Tabel (ala FF-CS-002)</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label for="hcTimeLabel" class="form-label fw-bold mb-1">Keterangan Waktu (Kop Surat):</label>
                                            <input type="text" class="form-control form-control-sm" id="hcTimeLabel" placeholder="Contoh: 1 kali / Shift atau 1 kali / Hari">
                                        </div>

                                        <!-- KHUSUS MONTHLY 1X -->
                                        <div class="col-md-6 d-none" id="hcMonthly1xOnly">
                                            <div class="p-2 border rounded bg-light">
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" id="hcTwoMonthsSideBySide" checked>
                                                    <label class="form-check-label fw-bold" for="hcTwoMonthsSideBySide">Tampilkan 2 Bulan Berdampingan di Excel &amp; PDF (<code>1–31 | 1–31</code>)</label>
                                                </div>
                                                <small class="text-muted">Sesuai lembar asli <code>FF-D2-006</code>, <code>SL-D2-006</code>, &amp; <code>SL-MK-002</code> (2 bulan dalam 1 halaman Landscape).</small>
                                            </div>
                                        </div>

                                        <!-- KHUSUS MONTHLY SHIFT -->
                                        <div class="col-md-6 d-none" id="hcMonthlyShiftOnly">
                                            <div class="p-2 border rounded bg-light">
                                                <label for="hcSplitDay" class="form-label fw-bold mb-1">Batas Tanggal Blok Kiri (Split Bulan):</label>
                                                <div class="input-group input-group-sm" style="max-width: 240px;">
                                                    <span class="input-group-text">Tgl 1 s/d</span>
                                                    <input type="number" class="form-control" id="hcSplitDay" min="10" max="25" value="16">
                                                </div>
                                                <small class="text-muted">Default <b>16</b> (<code>1–16 | 17–31</code> ala <code>FF-CS-002</code> &amp; <code>FF-VI-002</code>). Bisa diubah ke <b>19</b> (<code>FF-TC-002</code>), <b>20</b> (<code>FF-LC-002</code>), atau <b>22</b> (<code>FF-MK-004</code>).</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 4. PENGATURAN KOP SURAT CUSTOM & MODE MULTI-MESIN (BERLAKU UNTUK SEMUA KATEGORI) -->
                        <div class="card border-dark mt-3" id="hcKopConfigCard">
                            <div class="card-header py-2 bg-dark text-white d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div class="fw-bold small">
                                    <i class="fas fa-file-invoice me-1"></i> 4. Pengaturan Kop Surat (Header Dokumen Excel/PDF) &amp; Mode Multi-Mesin
                                </div>
                                <span id="hcKopPresetBadge" class="badge bg-info text-dark">Standar FTI</span>
                            </div>
                            <div class="card-body bg-white py-3 small">
                                <div class="alert alert-light border py-2 px-3 mb-3 text-muted" style="font-size: 0.78rem;">
                                    <i class="fas fa-lightbulb text-warning me-1"></i>
                                    Cocok untuk dokumen yang menaruh <b>Product</b>, <b>Process</b>, atau <b>Equipment No</b> di <b>Kop Surat</b> (seperti <code>EG-LS-008 Capillary Change Record Sheet</code>), bukan sebagai kolom tabel.
                                    Pilih salah satu <b>Template Kop</b> lalu ubah label, sumber nilai, atau posisinya secara bebas.
                                </div>

                                <!-- 4A. PILIH TEMPLATE KOP SURAT -->
                                <div class="fw-bold mb-2 text-dark">4A. Pilih Template Kop Surat:</div>
                                <div class="row g-2 mb-3" id="hcKopPresetCards">
                                    <div class="col-md-3">
                                        <div class="card h-100 p-2 border hc-kop-preset-card" data-kop-preset="standard" style="cursor:pointer;">
                                            <div class="form-check mb-1">
                                                <input class="form-check-input hc-kop-preset-radio" type="radio" name="hc_kop_preset" id="hcKopP_standard" value="standard" checked>
                                                <label class="form-check-label fw-bold text-dark" for="hcKopP_standard" style="cursor:pointer;">Standar FTI (Default)</label>
                                            </div>
                                            <small class="text-muted">Kiri: PT + Produk + <code>MACHINE No</code> | Tengah: Judul + <code>(Produk)</code> | Kanan: Doc Info.</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="card h-100 p-2 border hc-kop-preset-card" data-kop-preset="record_sheet" style="cursor:pointer;">
                                            <div class="form-check mb-1">
                                                <input class="form-check-input hc-kop-preset-radio" type="radio" name="hc_kop_preset" id="hcKopP_record_sheet" value="record_sheet">
                                                <label class="form-check-label fw-bold text-primary" for="hcKopP_record_sheet" style="cursor:pointer;">Record Sheet (ala EG-LS)</label>
                                            </div>
                                            <small class="text-muted">Kiri: PT + <code>Product</code> + <code>Process</code> | Tengah: Judul + <code>Equipment No</code> | Kanan: Doc Info.</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="card h-100 p-2 border hc-kop-preset-card" data-kop-preset="compact_center" style="cursor:pointer;">
                                            <div class="form-check mb-1">
                                                <input class="form-check-input hc-kop-preset-radio" type="radio" name="hc_kop_preset" id="hcKopP_compact_center" value="compact_center">
                                                <label class="form-check-label fw-bold text-success" for="hcKopP_compact_center" style="cursor:pointer;">Info Tengah Ringkas</label>
                                            </div>
                                            <small class="text-muted">Kiri: PT + <code>Machine No</code> | Tengah: Judul + <code>Product</code> &amp; <code>Process</code> | Kanan: Doc Info.</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="card h-100 p-2 border hc-kop-preset-card" data-kop-preset="custom" style="cursor:pointer;">
                                            <div class="form-check mb-1">
                                                <input class="form-check-input hc-kop-preset-radio" type="radio" name="hc_kop_preset" id="hcKopP_custom" value="custom">
                                                <label class="form-check-label fw-bold text-warning" for="hcKopP_custom" style="cursor:pointer;">Custom Bebas</label>
                                            </div>
                                            <small class="text-muted">Bebas tambah/hapus baris identitas, ubah nama label &amp; atur lokasi Kiri / Tengah / Kanan.</small>
                                        </div>
                                    </div>
                                </div>

                                <!-- MINI PREVIEW KOP SURAT -->
                                <div class="mb-3">
                                    <div class="fw-bold text-muted mb-1" style="font-size:0.78rem;"><i class="fas fa-eye text-primary me-1"></i> Preview Tata Letak Kop Surat:</div>
                                    <div id="hcKopLivePreview" class="border border-dark rounded overflow-hidden bg-white"></div>
                                </div>

                                <!-- 4B. JUDUL & HEADER PERUSAHAAN -->
                                <div class="row g-2 mb-3">
                                    <div class="col-md-6">
                                        <label for="hcKopCustomTitle" class="form-label fw-bold mb-1">Judul Dokumen Custom (Opsional):</label>
                                        <input type="text" class="form-control form-control-sm" id="hcKopCustomTitle" placeholder="Kosong = otomatis sistem (Cth: CAPILLARY CHANGE RECORD SHEET)">
                                        <div class="form-check mt-1">
                                            <input class="form-check-input" type="checkbox" id="hcKopShowSubtitle" checked>
                                            <label class="form-check-label text-muted" for="hcKopShowSubtitle">Tampilkan subjudul <code>(Nama Produk)</code> di bawah judul dokumen</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="hcKopCompanyLines" class="form-label fw-bold mb-1">Teks Perusahaan / Section Kiri Atas (Opsional):</label>
                                        <textarea class="form-control form-control-sm" id="hcKopCompanyLines" rows="2" placeholder="Kosong = default PT. FOXCONN TECHNOLOGIES INDONESIA / Production Engineering Department / Process Engineering Section"></textarea>
                                    </div>
                                </div>

                                <!-- 4C. FIELD IDENTITAS KOP DINAMIS -->
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <div class="fw-bold text-dark">4B. Daftar Field Identitas di Kop Surat (Bebas Ubah Label &amp; Lokasi):</div>
                                    <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" id="btnAddKopField">
                                        <i class="fas fa-plus"></i> Tambah Field Kop
                                    </button>
                                </div>
                                <div class="text-muted mb-2" style="font-size:0.74rem;">
                                    <i class="fas fa-info-circle text-primary"></i>
                                    <b>Teks Manual (Tetap):</b> isi teks statis di kolom Nilai (misal <code>Wire Bonding</code>) dan hapus kolomnya dari tabel.
                                    <b>Dari Input Operator:</b> pilih parameter form (misal <code>Process [par004]</code>) agar operator tetap mengisi di form input, lalu nilainya <b>otomatis pindah ke Kop Surat</b> &amp; <b>disembunyikan dari kolom tabel History/Excel/PDF</b>.
                                </div>
                                <div class="table-responsive mb-3">
                                    <table class="table table-sm table-bordered align-middle mb-0">
                                        <thead class="table-light text-center" style="font-size:0.76rem;">
                                            <tr>
                                                <th style="width:22%;">Label (Cth: Equipment No, Product)</th>
                                                <th style="width:25%;">Sumber Nilai</th>
                                                <th style="width:24%;">Nilai Tetap / Parameter Form</th>
                                                <th style="width:19%;">Lokasi di Kop</th>
                                                <th style="width:10%;">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody id="hcKopFieldsTbody"></tbody>
                                    </table>
                                </div>

                                <!-- 4D. MODE MULTI-MESIN SAAT FILTER "SEMUA MESIN" -->
                                <div class="p-2 border rounded bg-light">
                                    <div class="row g-2 align-items-center">
                                        <div class="col-md-5">
                                            <label for="hcMultiMachineMode" class="form-label fw-bold mb-0">
                                                <i class="fas fa-layer-group text-primary me-1"></i> Saat Filter History = "Semua Mesin":
                                            </label>
                                        </div>
                                        <div class="col-md-7">
                                            <select class="form-select form-select-sm" id="hcMultiMachineMode">
                                                <option value="auto">Otomatis (Rekomendasi: Split per Sheet/Halaman bila kolom Mch. No. disembunyikan)</option>
                                                <option value="split_sheet">Selalu Split per Mesin saat Export (1 Tab Excel / Halaman PDF per Mesin)</option>
                                                <option value="fallback_col">Gabung 1 Tabel + Auto-Fallback Munculkan Kolom Mch. No.</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="text-muted mt-1" style="font-size:0.74rem;">
                                        <i class="fas fa-info-circle text-info"></i>
                                        Pada tampilan <b>History Web</b>, jika kolom <code>Mch. No.</code> dimatikan dan data berisi lebih dari 1 mesin, kolom <code>Mch. No.</code> otomatis tampil sementara agar tidak membingungkan; saat <b>Export Excel/PDF</b> mengikuti pilihan di atas.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 5. PENGATURAN MULTI-HALAMAN CHECKSHEET (2+ HALAMAN DI 1 SHEET ATAU TAB BERBEDA) -->
                        <div class="card border-primary mt-3" id="hcMultiPageCard">
                            <div class="card-header py-2 bg-primary text-white d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div class="fw-bold small">
                                    <i class="fas fa-copy me-1"></i> 5. Pengaturan Multi-Halaman Checksheet (2+ Halaman di Sheet Sama / Tab Berbeda)
                                </div>
                                <span id="hcMpStatusBadge" class="badge bg-light text-dark">1 Halaman (Normal)</span>
                            </div>
                            <div class="card-body bg-white py-3 small">
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-2 border rounded bg-light mb-3">
                                    <div class="form-check form-switch m-0">
                                        <input class="form-check-input" type="checkbox" id="hcMpEnabled">
                                        <label class="form-check-label fw-bold text-dark" for="hcMpEnabled">
                                            Aktifkan Output Multi-Halaman (Web History berurutan ke bawah + Excel &amp; PDF)
                                        </label>
                                    </div>
                                    <small class="text-muted">Mendukung 2+ tabel dalam 1 form maupun melampirkan proses pasangan (misal Production Hal 1 + Foregoing Hal 2).</small>
                                </div>

                                <div id="hcMpOptionsWrap" class="d-none">
                                    <!-- 5A. MODE EXCEL & NAMA TAB HALAMAN 1 -->
                                    <div class="fw-bold mb-2 text-dark">5A. Mode Output Excel (Export PDF otomatis Page Break per Halaman):</div>
                                    <div class="row g-2 mb-3">
                                        <div class="col-md-6">
                                            <div class="card h-100 p-2 border hc-mp-mode-card" data-mp-mode="same_sheet" style="cursor:pointer;">
                                                <div class="form-check mb-1">
                                                    <input class="form-check-input hc-mp-mode-radio" type="radio" name="hc_mp_excel_mode" id="hcMpMode_same" value="same_sheet" checked>
                                                    <label class="form-check-label fw-bold text-primary" for="hcMpMode_same" style="cursor:pointer;">
                                                        2+ Halaman di Sheet Excel yang Sama (Atas&ndash;Bawah + Page Break)
                                                    </label>
                                                </div>
                                                <small class="text-muted">Ala <code>SM-LM-001</code> (<code>Prod LD1</code>): 1 tab Excel berisi Kop + Tabel Hal 1, lalu Page Break, lalu Kop + Tabel Hal 2 di bawahnya.</small>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="card h-100 p-2 border hc-mp-mode-card" data-mp-mode="separate_sheet" style="cursor:pointer;">
                                                <div class="form-check mb-1">
                                                    <input class="form-check-input hc-mp-mode-radio" type="radio" name="hc_mp_excel_mode" id="hcMpMode_sep" value="separate_sheet">
                                                    <label class="form-check-label fw-bold text-success" for="hcMpMode_sep" style="cursor:pointer;">
                                                        2+ Halaman di Sheet / Tab Excel Berbeda
                                                    </label>
                                                </div>
                                                <small class="text-muted">Ala <code>SM-CS-001</code>: Tab 1 (<code>Hal 1</code>), Tab 2 (<code>Hal 2</code>), masing-masing dengan lebar kolom &amp; Kop Surat independen.</small>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row g-2 align-items-center mb-3">
                                        <div class="col-md-5">
                                            <label for="hcMpPage1SheetName" class="form-label fw-bold mb-0">Nama Sheet / Label Halaman 1 (Opsional):</label>
                                        </div>
                                        <div class="col-md-7">
                                            <input type="text" class="form-control form-control-sm" id="hcMpPage1SheetName" maxlength="31" placeholder="Kosong = otomatis (Cth: Hal 1 atau Prod LD1)">
                                        </div>
                                    </div>

                                    <!-- 5B. SUMBER 1: PISAH TABEL 2, 3, DST. DALAM FORM INI -->
                                    <div class="p-2 border rounded bg-light mb-3">
                                        <div class="form-check form-switch mb-1">
                                            <input class="form-check-input" type="checkbox" id="hcMpSplitTables">
                                            <label class="form-check-label fw-bold text-dark" for="hcMpSplitTables">
                                                5B. Pisahkan Tabel 2, 3, dst. di Form Ini sebagai Halaman Tersendiri
                                            </label>
                                        </div>
                                        <div id="hcMpTablePagesInfo" class="text-muted mb-2" style="font-size:0.75rem;"></div>
                                        <div id="hcMpTablePagesWrap" class="d-none">
                                            <div class="table-responsive">
                                                <table class="table table-sm table-bordered bg-white align-middle mb-0">
                                                    <thead class="table-light text-center" style="font-size:0.75rem;">
                                                        <tr>
                                                            <th style="width:22%;">Tabel Sumber</th>
                                                            <th style="width:18%;">Masuk Halaman</th>
                                                            <th style="width:24%;">Nama Tab / Label</th>
                                                            <th style="width:36%;">Judul Dokumen Kop Khusus (Opsional)</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody id="hcMpTablePagesTbody"></tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- 5C. SUMBER 2: LAMPIRKAN PROSES PASANGAN (PRODUCTION + FOREGOING, DLL.) -->
                                    <div class="p-2 border rounded bg-light mb-3">
                                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
                                            <div class="fw-bold text-dark">
                                                5C. Lampirkan Proses Pasangan sebagai Halaman Berikutnya (Opsional):
                                            </div>
                                            <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" id="btnAddLinkedProcess">
                                                <i class="fas fa-plus"></i> Tambah Proses Pasangan
                                            </button>
                                        </div>
                                        <div class="text-muted mb-2" style="font-size:0.74rem;">
                                            <i class="fas fa-info-circle text-primary"></i>
                                            Cocok untuk checksheet 1 nomor dokumen yang terpisah proses inputnya (seperti <code>SM-LM-001</code>: <code>sl38-p-ldsm</code> + <code>sl38-f-fldsm</code>, atau <code>SM-CS-001</code>: <code>sl38-p-cs</code> + <code>sl38-f-fcs</code>). Filter tanggal, mesin, model, &amp; lot otomatis diselaraskan saat buka History / Export!
                                        </div>
                                        <div class="table-responsive">
                                            <table class="table table-sm table-bordered bg-white align-middle mb-0">
                                                <thead class="table-light text-center" style="font-size:0.75rem;">
                                                    <tr>
                                                        <th style="width:38%;">Proses Pasangan (Device Ini)</th>
                                                        <th style="width:22%;">Nama Tab / Label</th>
                                                        <th style="width:28%;">Judul Kop Override (Opsional)</th>
                                                        <th style="width:12%;">Aksi</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="hcMpLinkedTbody"></tbody>
                                            </table>
                                        </div>
                                    </div>

                                    <!-- RINGKASAN PREVIEW MULTI-HALAMAN -->
                                    <div class="p-2 border border-primary rounded bg-white">
                                        <div class="fw-bold text-primary mb-1" style="font-size:0.76rem;">
                                            <i class="fas fa-eye me-1"></i> Preview Susunan Halaman Output (Web / Excel / PDF):
                                        </div>
                                        <div id="hcMpLiveSummary" class="d-flex flex-wrap gap-1 align-items-center"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-white d-flex justify-content-between">
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="btnResetHistoryConfig">
                            <i class="fas fa-undo"></i> Reset ke Default
                        </button>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary px-4 fw-bold" id="btnSaveHistoryConfig">
                                <i class="fas fa-save"></i> Simpan Template History
                            </button>
                        </div>
                    </div>
            </form>
        </div>
    </div>

    <!-- MODAL 6: SMART IMPORT DOKUMEN (CSV / EXCEL / PDF) + INTERACTIVE PREVIEW WIZARD -->
    <div class="modal fade" id="modalImportCsv" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <form id="formImportCsv" enctype="multipart/form-data">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title fw-bold">
                            <i class="fas fa-file-upload me-1"></i> Smart Upload Dokumen (CSV / Excel / PDF) &amp; Preview Parameter
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body bg-light">
                        <div class="alert alert-info py-2 px-3 small mb-3">
                            <i class="fas fa-magic me-1"></i> <b>Mendukung 3 Format Sekaligus (.csv, .xlsx/.xls, &amp; .pdf):</b> Anda dapat mengupload <b>Template CSV Form Builder</b> maupun <b>Dokumen Checksheet Mentah Pabrik</b> (otomatis melewati kop dokumen, merangkai sel berjenjang seperti <i>LD &rarr; Us-Pwr &rarr; Pad/Lead</i>, membaca aturan <i>Shift A</i>, mengekstrak <i>Catatan SOP</i>, hingga <i>Tabel Referensi Varian Model/Chip</i>).
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-7">
                                <div class="card p-3 border bg-white h-100">
                                    <label class="form-label fw-bold">Pilih File Dokumen (CSV / Excel / PDF) <span class="text-danger">*</span></label>
                                    <input type="file" class="form-control" id="csvFileInput" name="csv_file" accept=".csv,.txt,.xlsx,.xls,.ods,.pdf,text/csv,application/pdf,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
                                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mt-2">
                                        <small class="text-muted">Format didukung: <code>.csv</code>, <code>.xlsx</code>, <code>.xls</code>, <code>.pdf</code> (teks digital).</small>
                                        <a href="javascript:void(0)" id="btnDownloadTemplateInModal" class="small text-decoration-none fw-bold">
                                            <i class="fas fa-download"></i> Download Template CSV
                                        </a>
                                    </div>
                                    <div class="mt-3">
                                        <button type="button" class="btn btn-outline-primary btn-sm fw-bold w-100" id="btnAnalyzeUpload">
                                            <i class="fas fa-search-plus me-1"></i> Analisis &amp; Tampilkan Preview Editable Sebelum Simpan (Rekomendasi)
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-5">
                                <div class="card p-3 border bg-white h-100">
                                    <label class="form-label fw-bold mb-2">Metode Penerapan ke Form:</label>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="radio" name="import_mode" id="modeReplace" value="replace" checked>
                                        <label class="form-check-label fw-bold text-danger" for="modeReplace">
                                            <i class="fas fa-sync-alt"></i> Regenerate Total (Rekomendasi)
                                        </label>
                                        <div class="text-muted small ps-4">Mengganti parameter lama pada revisi ini secara bersih.</div>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="import_mode" id="modeAppend" value="append">
                                        <label class="form-check-label fw-bold text-success" for="modeAppend">
                                            <i class="fas fa-plus"></i> Tambah ke Bawah (Append)
                                        </label>
                                        <div class="text-muted small ps-4">Menambahkan parameter hasil bacaan ke bagian bawah form.</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- WIZARD STAGING PREVIEW (MUNCUL SAAT KLIK ANALISIS & PREVIEW) -->
                        <div id="boxSmartUploadPreview" class="card border-primary shadow-sm mb-3 d-none">
                            <div class="card-header bg-primary bg-opacity-10 d-flex justify-content-between align-items-center flex-wrap gap-2 py-2">
                                <div class="small fw-bold text-dark">
                                    <i class="fas fa-clipboard-check text-primary me-1"></i> Hasil Deteksi Struktur:
                                    <span id="lblPreviewFormatBadge" class="badge bg-primary ms-1">-</span>
                                    <span id="lblPreviewItemCount" class="badge bg-dark ms-1">0 item</span>
                                    <span id="lblPreviewPresetBadge" class="badge bg-warning text-dark ms-1 d-none">Preset Varian Terdeteksi!</span>
                                </div>
                                <small class="text-muted">Anda dapat mengedit nama, tipe, batas Min/Max, jadwal shift, atau menghapus baris sebelum disimpan.</small>
                            </div>
                            <div class="card-body p-2 bg-white">
                                <div class="table-responsive" style="max-height: 320px; overflow-y: auto;">
                                    <table class="table table-sm table-bordered align-middle mb-2 small">
                                        <thead class="table-light text-center sticky-top">
                                            <tr>
                                                <th width="6%">Urut</th>
                                                <th width="7%">Induk</th>
                                                <th>Nama Parameter / Sub-Item</th>
                                                <th width="16%">Tipe Input</th>
                                                <th width="10%">Min</th>
                                                <th width="10%">Max</th>
                                                <th width="15%">Jadwal Shift</th>
                                                <th width="5%">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody id="tbodySmartUploadPreview"></tbody>
                                    </table>
                                </div>
                                <div id="boxPreviewSopWrap" class="mt-2 d-none">
                                    <label class="form-label small fw-bold mb-1"><i class="fas fa-sticky-note text-info"></i> Catatan SOP yang Ikut Terdeteksi (Dapat Diedit):</label>
                                    <textarea id="txtPreviewSop" class="form-control form-control-sm" rows="3"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-white d-flex justify-content-between">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-success fw-bold px-4 d-none" id="btnApplyParsedUpload">
                                <i class="fas fa-check-circle"></i> Konfirmasi &amp; Simpan Hasil Preview
                            </button>
                            <button type="submit" class="btn btn-primary px-4" id="btnSubmitImportCsv">
                                <i class="fas fa-bolt"></i> Upload &amp; Regenerate Langsung
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- MODAL 6: TAMBAH BAGIAN / TABEL BARU -->
    <div class="modal fade" id="modalNewTable" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form id="formNewTable">
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title fw-bold">
                            <i class="fas fa-table"></i> Tambah Bagian / Tabel Baru
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body bg-light">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nama / Judul Tabel Baru: <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="newTableName" placeholder="Contoh: Quantity, Visual Inspection, Dimensi, Die Bonding Position" required>
                            <small class="text-muted">Nama ini akan menjadi judul bagian tabel terpisah di form.</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Pilih Bentuk / Tipe Layout Tabel: <span class="text-danger">*</span></label>
                            <select class="form-select" id="newTableLayoutType" required>
                                <option value="horizontal">1. Tabel Mendatar (Single Row / Horizontal Card) - Cocok untuk Quantity (IN/OUT), Ringkasan Hasil, Parameter Tunggal</option>
                                <option value="matrix">2. Tabel Matriks Grid 2D (seperti Foregoing / Production Precision) - Pengukuran Berulang per Baris Sampel</option>
                                <option value="vertical">3. Tabel Menurun (Vertikal Checklist) - Item Pemeriksaan Startup ke Bawah</option>
                            </select>
                        </div>

                        <!-- OPSI KHUSUS MATRIKS GRID 2D -->
                        <div id="boxMatrixOptions" class="card p-3 border mb-3 bg-white d-none">
                            <h6 class="fw-bold text-primary mb-2"><i class="fas fa-th"></i> Konfigurasi Baris Matriks Grid 2D</h6>
                            <div class="mb-3">
                                <label class="form-label fw-bold">Pilihan Template Baris Sampel:</label>
                                <select class="form-select" id="selMatrixTemplate">
                                    <option value="front_back">Front 1, Front 2, Back 1, Back 2 (Standar Production LDSM / WB)</option>
                                    <option value="xyzt">X, Y, Z, θ (Standar Foregoing Die Bond)</option>
                                    <option value="samples_5">Sample 1, Sample 2, Sample 3, Sample 4, Sample 5</option>
                                    <option value="custom">Kustom Sendiri (Ketik manual)</option>
                                </select>
                            </div>
                            <div class="mb-3" id="boxCustomMatrixRows">
                                <label class="form-label fw-bold">Daftar Baris Sampel (Pisahkan dengan koma):</label>
                                <input type="text" class="form-control" id="inpCustomMatrixRows" value="Front 1, Front 2, Back 1, Back 2">
                            </div>
                            <div class="mb-2">
                                <label class="form-label fw-bold">Nama Kolom Parameter Pertama:</label>
                                <input type="text" class="form-control" id="inpMatrixFirstCol" placeholder="Contoh: Point 1 (θc) atau Result">
                            </div>
                        </div>

                        <!-- OPSI KHUSUS MENDATAR / MENURUN -->
                        <div id="boxSimpleOptions" class="card p-3 border mb-3 bg-white">
                            <h6 class="fw-bold text-dark mb-2"><i class="fas fa-sliders-h"></i> Parameter Awal</h6>
                            <div class="row">
                                <div class="col-md-7 mb-2">
                                    <label class="form-label fw-bold">Nama Parameter / Kolom Pertama:</label>
                                    <input type="text" class="form-control" id="inpSimpleParamName" placeholder="Contoh: IN atau Start up Check Item">
                                </div>
                                <div class="col-md-5 mb-2">
                                    <label class="form-label fw-bold">Tipe Input:</label>
                                    <select class="form-select" id="selSimpleTipeInput">
                                        <option value="number">Angka (Number)</option>
                                        <option value="dropdown_ok_ng">Dropdown OK / NG (V / X)</option>
                                        <option value="text">Teks Bebas</option>
                                        <option value="textarea">Catatan / Keterangan</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- OPSI PENEMPATAN HALAMAN OUTPUT (HISTORY, EXCEL & PDF) -->
                        <div id="boxNewTablePagePlacement" class="card p-3 border border-primary mb-2 bg-white">
                            <h6 class="fw-bold text-primary mb-1">
                                <i class="fas fa-copy me-1"></i> Penempatan Halaman Output (History Web, Excel &amp; PDF)
                            </h6>
                            <p class="small text-muted mb-2">
                                Tentukan apakah tabel baru ini <b>tetap di Halaman 1</b> (digabung sejajar dengan Tabel 1) atau <b>masuk ke Halaman 2 / seterusnya</b>.
                            </p>
                            <div class="mb-2">
                                <label for="newTablePagePlacement" class="form-label fw-bold small mb-1">Pilih Penempatan Halaman:</label>
                                <select class="form-select form-select-sm" id="newTablePagePlacement">
                                    <option value="page_1">Tetap di Halaman 1 (Gabung sejajar dengan Tabel 1)</option>
                                    <option value="new_page_same">Masuk Halaman 2 (dst.) &mdash; 1 Sheet Excel (Atas-Bawah + Page Break, Rekomendasi Print Bolak-Balik)</option>
                                    <option value="new_page_sep">Masuk Halaman 2 (dst.) &mdash; Sheet / Tab Excel Berbeda (PDF tetap 1 file multi-halaman)</option>
                                </select>
                            </div>
                            <div id="boxNewTablePageMeta" class="row g-2 d-none">
                                <div class="col-md-3">
                                    <label for="newTablePageNumber" class="form-label fw-bold small mb-1">Masuk Halaman ke-:</label>
                                    <input type="number" class="form-control form-control-sm" id="newTablePageNumber" min="2" max="20" value="2">
                                </div>
                                <div class="col-md-4">
                                    <label for="newTablePageLabel" class="form-label fw-bold small mb-1">Nama Tab / Label (Opsional):</label>
                                    <input type="text" class="form-control form-control-sm" id="newTablePageLabel" maxlength="31" placeholder="Cth: Hal 2">
                                </div>
                                <div class="col-md-5">
                                    <label for="newTablePageTitle" class="form-label fw-bold small mb-1">Judul Kop Khusus (Opsional):</label>
                                    <input type="text" class="form-control form-control-sm" id="newTablePageTitle" maxlength="200" placeholder="Kosong = ikut judul Kop utama">
                                </div>
                            </div>
                            <div id="newTablePageTip" class="text-muted mt-2" style="font-size:0.74rem;">
                                <i class="fas fa-print text-primary me-1"></i>
                                <b>Tips Print Bolak-Balik (Duplex):</b> Untuk cetak langsung dari Excel (<code>Ctrl+P</code> 1x klik), pilih <b>1 Sheet Excel (Atas-Bawah + Page Break)</b>. Untuk cetak dari <b>Export PDF</b>, kedua mode otomatis menghasilkan halaman 1 &amp; 2 berurutan siap cetak bolak-balik (<i>Flip on Short Edge</i>).
                            </div>
                        </div>

                    </div>
                    <div class="modal-footer bg-white">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success px-4" id="btnSubmitNewTable">
                            <i class="fas fa-plus"></i> Buat Tabel Baru
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL 6B: EDIT TIPE TABEL (KONVERSI MENDATAR <-> MATRIKS 2D <-> MENURUN TANPA BUAT ULANG) -->
    <div class="modal fade" id="modalEditTableType" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form id="formEditTableType" class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold">
                        <i class="fas fa-exchange-alt me-1"></i> Edit Tipe Tabel &mdash; <span id="lblEditTableTitle">Tabel 1</span>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body bg-light" style="max-height: 75vh; overflow-y: auto;">
                    <input type="hidden" id="editTableIndex" value="1">
                    <input type="hidden" id="editTableCurrentType" value="horizontal">
                    <input type="hidden" id="editTableKategori" value="production">

                    <div class="alert alert-light border d-flex justify-content-between align-items-center flex-wrap gap-2 py-2 px-3 mb-3 small">
                        <div>
                            <i class="fas fa-table text-primary me-1"></i>
                            <b>Tabel Target:</b> <span id="lblEditTableName" class="text-dark fw-semibold">-</span>
                        </div>
                        <div>
                            <b>Tipe Saat Ini:</b> <span id="badgeEditTableCurrent" class="badge bg-secondary">-</span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="editTableTargetType" class="form-label fw-bold">Pilih Tipe Layout Tabel Baru:</label>
                        <select class="form-select" id="editTableTargetType" required>
                            <option value="horizontal">1. Tabel Mendatar (Single Row / 1 Baris Input) &mdash; Quantity, Lot No, Ringkasan Hasil</option>
                            <option value="matrix">2. Tabel Matriks Grid 2D (Multi-Baris Sampel) &mdash; Sample 1/2, Front/Back, X/Y/Z/&theta;</option>
                            <option value="vertical" id="optEditTableVertical">3. Tabel Menurun (Vertikal Checklist Startup) &mdash; Item ke Bawah + Standard</option>
                        </select>
                        <small class="text-muted d-block mt-1">Seluruh struktur header, nama parameter, tipe input, dan batas Min/Max akan <b>otomatis dipertahankan</b> saat konversi.</small>
                    </div>

                    <!-- OPSI KHUSUS SAAT TUJUAN = MATRIKS GRID 2D -->
                    <div id="boxEditMatrixOptions" class="card p-3 border mb-3 bg-white d-none">
                        <h6 class="fw-bold text-primary mb-2"><i class="fas fa-th me-1"></i> Konfigurasi Baris Matriks Grid 2D</h6>
                        <div class="row g-2 mb-2">
                            <div class="col-md-4">
                                <label for="selEditMatrixTemplate" class="form-label fw-bold small mb-1">Template Cepat Baris Sampel:</label>
                                <select class="form-select form-select-sm" id="selEditMatrixTemplate">
                                    <option value="">-- Pilih Template Cepat (Opsional) --</option>
                                    <option value="samples_2">Sample 1, Sample 2 (2 Sampel &mdash; Wire Bond)</option>
                                    <option value="front_back">Front 1, Front 2, Back 1, Back 2 (Production LDSM/WB)</option>
                                    <option value="xyzt">X, Y, Z, &theta; (Standar Foregoing Die Bond)</option>
                                    <option value="samples_5">Sample 1, Sample 2, Sample 3, Sample 4, Sample 5</option>
                                    <option value="shifts_abc">Shift A, Shift B, Shift C (3 Shift)</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="inpEditGridHeader" class="form-label fw-bold small mb-1">Judul Kolom Label Baris:</label>
                                <input type="text" class="form-control form-control-sm" id="inpEditGridHeader" value="Sample / Label" placeholder="Contoh: Sample / Label atau Pos">
                            </div>
                            <div class="col-md-4">
                                <label for="selEditGridHeaderLevel" class="form-label fw-bold small mb-1">Tingkat Header Kolom Label:</label>
                                <select class="form-select form-select-sm" id="selEditGridHeaderLevel">
                                    <option value="0">Tingkat 1 (Di Luar Grup Induk)</option>
                                    <option value="1">Tingkat 2 (Di Bawah Induk 1)</option>
                                    <option value="2">Tingkat 3 (Di Bawah Sub-Grup 2)</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label for="inpEditMatrixRows" class="form-label fw-bold small mb-1">Daftar Baris Sampel (pisahkan dengan koma):</label>
                            <input type="text" class="form-control form-control-sm" id="inpEditMatrixRows" value="Sample 1, Sample 2" placeholder="Contoh: Sample 1, Sample 2 atau X, Y, Z, θ">
                            <small class="text-muted">Jika tabel ini sudah bertipe Matriks, baris dengan nama yang tetap sama akan menjaga konfigurasi &amp; kodenya.</small>
                        </div>
                        <div>
                            <label for="selEditColCodeMode" class="form-label fw-bold small mb-1">Pola Kode Kolom DB (<code>kolom_db</code>):</label>
                            <select class="form-select form-select-sm" id="selEditColCodeMode">
                                <option value="suffix">Suffix huruf per baris (par017a, par017b, ...) &mdash; Rekomendasi (Production / Startup)</option>
                                <option value="sequential">Kode par berurutan per sel (par017, par018, ...) &mdash; Mode Legacy Foregoing</option>
                            </select>
                        </div>
                    </div>

                    <!-- OPSI PENEMPATAN TABEL 2, 3, DST. DI HISTORY, EXCEL & PDF (LIPAT ATAU HALAMAN BARU) -->
                    <div id="boxEditStackOptions" class="card p-3 border border-warning mb-3 bg-white d-none">
                        <h6 class="fw-bold text-dark mb-1">
                            <i class="fas fa-copy text-primary me-1"></i> Penempatan Tabel Ini di History Web, Export Excel &amp; Export PDF
                        </h6>
                        <p class="small text-muted mb-2">
                            Atur apakah Tabel ini digabung sejajar ke samping, <b>dipisah menjadi Halaman Baru</b> (di sheet Excel yang sama ala <code>SM-LM-001</code> atau di tab/sheet berbeda ala <code>SM-CS-001</code>), atau <b>dilipat menumpuk</b> di bawah grup Tabel 1 (khusus Mendatar ala Reject Item).
                        </p>
                        <label for="selEditStackParentGroup" class="form-label fw-bold small mb-1">Posisi Tabel Ini pada Output History / Excel / PDF:</label>
                        <select class="form-select form-select-sm" id="selEditStackParentGroup">
                            <option value="">-- Gabung Sejajar ke Samping Biasa --</option>
                        </select>
                        <div id="boxEditTablePageMeta" class="row g-2 mt-2 d-none">
                            <div class="col-md-3">
                                <label for="inpEditTablePageNum" class="form-label fw-bold small mb-1">Halaman ke-:</label>
                                <input type="number" class="form-control form-control-sm" id="inpEditTablePageNum" min="2" max="20" value="2">
                            </div>
                            <div class="col-md-4">
                                <label for="inpEditTablePageLabel" class="form-label fw-bold small mb-1">Nama Tab / Label (Opsional):</label>
                                <input type="text" class="form-control form-control-sm" id="inpEditTablePageLabel" maxlength="31" placeholder="Cth: Hal 2">
                            </div>
                            <div class="col-md-5">
                                <label for="inpEditTablePageTitle" class="form-label fw-bold small mb-1">Judul Kop Khusus (Opsional):</label>
                                <input type="text" class="form-control form-control-sm" id="inpEditTablePageTitle" maxlength="200" placeholder="Kosong = ikut judul Kop utama">
                            </div>
                        </div>
                    </div>

                    <div id="boxEditTableImpactInfo" class="alert alert-info py-2 px-3 small mb-0">
                        <i class="fas fa-info-circle me-1"></i> Pilih tipe tujuan di atas untuk melihat ringkasan konversi.
                    </div>
                </div>
                <div class="modal-footer bg-white">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-bold px-4" id="btnSubmitEditTableType">
                        <i class="fas fa-check-circle me-1"></i> Terapkan Tipe Tabel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 6C: PINDAH PARAMETER ANTAR TABEL (SATUAN MAUPUN MASSAL + ADAPTASI OTOMATIS) -->
    <div class="modal fade" id="modalMoveParamsTable" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form id="formMoveParamsTable" class="modal-content">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold">
                        <i class="fas fa-share-square text-warning me-1"></i> Pindah Parameter Antar Tabel &mdash; <span id="lblMoveSourceTitle">Tabel 1</span>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body bg-light" style="max-height: 75vh; overflow-y: auto;">
                    <input type="hidden" id="moveSourceTableIndex" value="1">

                    <div class="alert alert-light border d-flex justify-content-between align-items-center flex-wrap gap-2 py-2 px-3 mb-3 small">
                        <div>
                            <i class="fas fa-table text-primary me-1"></i>
                            <b>Tabel Asal:</b> <span id="lblMoveSourceName" class="text-dark fw-semibold">-</span>
                        </div>
                        <div>
                            <b>Tipe Asal:</b> <span id="badgeMoveSourceType" class="badge bg-secondary">-</span>
                        </div>
                    </div>

                    <!-- STEP 1: PILIH PARAMETER YANG INGIN DIPINDAHKAN -->
                    <div class="card border mb-3 bg-white">
                        <div class="card-header py-2 bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div class="fw-bold small text-dark">
                                <i class="fas fa-check-square text-primary me-1"></i> 1. Pilih Parameter yang Ingin Dipindahkan
                            </div>
                            <div class="d-flex align-items-center gap-1 flex-wrap">
                                <span id="badgeMoveSelectedCount" class="badge bg-primary">0 dipilih</span>
                                <button type="button" class="btn btn-xs btn-outline-success py-0 px-2" id="btnMoveSelectAll">
                                    <i class="fas fa-check-double"></i> Pilih Semua
                                </button>
                                <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" id="btnMoveClearAll">
                                    <i class="fas fa-times"></i> Batal Pilih
                                </button>
                            </div>
                        </div>
                        <div class="card-body p-2">
                            <div class="input-group input-group-sm mb-2">
                                <span class="input-group-text bg-light"><i class="fas fa-search text-muted"></i></span>
                                <input type="text" class="form-control" id="inpFilterMoveParams" placeholder="Cari nama parameter atau kode kolom (misal: Others, Reject, par020)...">
                            </div>
                            <div id="listMoveParamsChecklist" class="border rounded bg-light p-2" style="max-height: 250px; overflow-y: auto;"></div>
                            <small class="text-muted d-block mt-1">
                                <i class="fas fa-lightbulb text-warning me-1"></i>
                                Mencentang <b>Grup Induk</b> otomatis memindahkan seluruh sub-parameter di bawahnya. Tips: tahan <b>Shift + Klik</b> untuk memilih banyak item berurutan sekaligus.
                            </small>
                        </div>
                    </div>

                    <!-- STEP 2: PILIH TABEL & GRUP INDUK TUJUAN -->
                    <div class="card border mb-3 bg-white p-3">
                        <div class="fw-bold small text-dark mb-2">
                            <i class="fas fa-bullseye text-success me-1"></i> 2. Pilih Lokasi Tujuan
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label for="selMoveTargetTable" class="form-label fw-bold small mb-1">Tabel Tujuan:</label>
                                <select class="form-select form-select-sm" id="selMoveTargetTable" required></select>
                            </div>
                            <div class="col-md-6">
                                <label for="selMoveTargetParent" class="form-label fw-bold small mb-1">Masukkan ke Grup Induk (Opsional):</label>
                                <select class="form-select form-select-sm" id="selMoveTargetParent">
                                    <option value="">-- Jadikan Parameter Utama (Root) di Tabel Tujuan --</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div id="boxMoveParamsImpact" class="alert alert-info py-2 px-3 small mb-0">
                        <i class="fas fa-info-circle me-1"></i> Centang minimal 1 parameter di atas dan pilih tabel tujuan untuk melihat ringkasan pemindahan.
                    </div>
                </div>
                <div class="modal-footer bg-white">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-dark fw-bold px-4" id="btnSubmitMoveParams" disabled>
                        <i class="fas fa-share-square me-1"></i> Pindahkan Parameter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 7: EXPORT / SALIN HARD CODE PHP (INPUT & HISTORY) -->
    <div class="modal fade" id="modalExportHardcode" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold">
                        <i class="fas fa-code text-warning me-2"></i>Export / Salin Hard Code PHP &mdash;
                        <span id="lblHardcodeProc" class="badge bg-warning text-dark">-</span>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body bg-light">
                    <div class="alert alert-secondary py-2 px-3 small mb-3 border-start border-4 border-dark">
                        <i class="fas fa-shield-alt text-dark me-1"></i>
                        <b>Aman (Read-Only):</b> Fitur ini <b>tidak mengubah atau menimpa file apa pun</b> di dalam folder project Anda. Anda dapat menyalin kode atau mendownload file <code>.php</code> secara manual jika dibutuhkan.
                    </div>

                    <ul class="nav nav-tabs" id="hardcodeTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active fw-bold" id="tab-hc-input" data-bs-toggle="tab" data-bs-target="#pane-hc-input" type="button" role="tab">
                                <i class="fas fa-keyboard text-primary me-1"></i> 1. Hard Code Form Input
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-bold" id="tab-hc-history" data-bs-toggle="tab" data-bs-target="#pane-hc-history" type="button" role="tab">
                                <i class="fas fa-table text-success me-1"></i> 2. Hard Code Tabel History
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content bg-white border border-top-0 p-3 rounded-bottom shadow-sm">
                        <!-- TAB 1: INPUT CODE -->
                        <div class="tab-pane fade show active" id="pane-hc-input" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                <div class="small text-muted">
                                    Referensi lokasi file: <code id="lblInputRefPath" class="fw-bold text-dark">-</code>
                                </div>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-outline-primary btn-sm fw-bold" id="btnCopyInputCode">
                                        <i class="fas fa-copy"></i> Salin Kode Input
                                    </button>
                                    <button type="button" class="btn btn-primary btn-sm fw-bold" id="btnDownloadInputCode">
                                        <i class="fas fa-download"></i> Download File Input (.php)
                                    </button>
                                </div>
                            </div>
                            <textarea id="txtHardcodeInput" class="form-control font-monospace bg-dark text-light" rows="17" readonly spellcheck="false" style="font-size: 12px; line-height: 1.45;"></textarea>
                        </div>

                        <!-- TAB 2: HISTORY CODE -->
                        <div class="tab-pane fade" id="pane-hc-history" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                <div class="small text-muted">
                                    Referensi lokasi file: <code id="lblHistoryRefPath" class="fw-bold text-dark">-</code>
                                </div>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-outline-success btn-sm fw-bold" id="btnCopyHistoryCode">
                                        <i class="fas fa-copy"></i> Salin Kode History
                                    </button>
                                    <button type="button" class="btn btn-success btn-sm fw-bold" id="btnDownloadHistoryCode">
                                        <i class="fas fa-download"></i> Download File History (.php)
                                    </button>
                                </div>
                            </div>
                            <textarea id="txtHardcodeHistory" class="form-control font-monospace bg-dark text-light" rows="17" readonly spellcheck="false" style="font-size: 12px; line-height: 1.45;"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-white">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL 8: LIVE PREVIEW INTERAKTIF (SIMULASI INPUT OPERATOR & TABEL HISTORY) -->
    <div class="modal fade" id="modalLivePreview" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title fw-bold">
                        <i class="fas fa-eye me-2"></i>Live Preview Form &mdash;
                        <span id="lblLivePreviewProc" class="badge bg-warning text-dark">-</span>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body bg-light">
                    <ul class="nav nav-tabs" id="livePreviewTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active fw-bold" id="tab-lp-input" data-bs-toggle="tab" data-bs-target="#pane-lp-input" type="button" role="tab">
                                <i class="fas fa-keyboard text-primary me-1"></i> 1. Simulasi Form Input Operator
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-bold" id="tab-lp-history" data-bs-toggle="tab" data-bs-target="#pane-lp-history" type="button" role="tab">
                                <i class="fas fa-table text-success me-1"></i> 2. Simulasi Tabel History (Data Contoh)
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content bg-white border border-top-0 p-3 rounded-bottom shadow-sm">
                        <div class="tab-pane fade show active" id="pane-lp-input" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                <div class="alert alert-info py-1 px-2 small mb-0 flex-grow-1">
                                    <i class="fas fa-bolt me-1"></i> Anda dapat langsung mencoba mengetik angka (menguji warna merah Min/Max, rumus NG/Yield, kuncian <i>Isi Salah Satu</i>, hingga <i>Auto-Judgment</i>) tanpa menyimpan ke database produksi.
                                </div>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <div id="lpModelSimWrapper" class="d-flex align-items-center gap-1 bg-light px-2 py-1 rounded border border-primary shadow-sm d-none">
                                        <label for="lpModelSimSelect" class="small fw-bold text-primary mb-0 text-nowrap"><i class="fas fa-microchip"></i> Simulasi Model:</label>
                                        <select id="lpModelSimSelect" class="form-select form-select-sm fw-bold py-0" style="width: auto; min-width: 155px;">
                                            <option value="">-- Tanpa Model --</option>
                                        </select>
                                    </div>
                                    <div id="lpShiftSimWrapper" class="d-flex align-items-center gap-1 bg-light px-2 py-1 rounded border shadow-sm">
                                        <label for="lpShiftSimSelect" class="small fw-bold text-primary mb-0 text-nowrap"><i class="fas fa-clock"></i> Simulasi Shift:</label>
                                        <select id="lpShiftSimSelect" class="form-select form-select-sm fw-bold py-0" style="width: auto; min-width: 105px;">
                                            <option value="A">Shift A</option>
                                            <option value="B">Shift B</option>
                                            <option value="C">Shift C</option>
                                        </select>
                                    </div>
                                    <div id="lpStandbyWrapper" class="form-check form-switch bg-warning bg-opacity-10 px-3 py-1 rounded border border-warning shadow-sm d-none mb-0">
                                        <input class="form-check-input ms-0 me-2" type="checkbox" id="is-standby">
                                        <label class="form-check-label small fw-bold text-dark" for="is-standby">
                                            Simulasi Mode Mesin Stand By
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <div id="livePreviewInputContainer" class="overflow-auto"></div>
                        </div>
                        <div class="tab-pane fade" id="pane-lp-history" role="tabpanel">
                            <div class="alert alert-success py-1 px-2 small mb-2">
                                <i class="fas fa-check-circle me-1"></i> Pratinjau keselarasan kolom header dan baris data pada halaman History, Export Excel, &amp; PDF.
                            </div>
                            <div id="livePreviewHistoryContainer" class="overflow-auto"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-white">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup Preview</button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL 9: CLONE / SALIN STRUKTUR PARAMETER DARI PROSES LAIN -->
    <div class="modal fade" id="modalCloneForm" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="formCloneProcess">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title fw-bold">
                            <i class="fas fa-clone me-2"></i>Clone Struktur dari Proses Lain
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body bg-light">
                        <div class="alert alert-warning py-2 px-3 small mb-3">
                            <i class="fas fa-exclamation-triangle me-1"></i>
                            <b>Perhatian:</b> Menyalin struktur akan menggantikan seluruh parameter &amp; Catatan SOP pada <b id="lblCloneTargetRev">Revisi Ini</b> dengan salinan dari proses sumber yang Anda pilih.
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">1. Device: <span class="text-danger">*</span></label>
                            <select id="cloneDeviceSelect" class="form-select" required>
                                <option value="">-- Pilih Device --</option>
                                <?php foreach ($devices as $d): ?>
                                    <?php $devCode = $d['code'] ?? $d['device_code'] ?? ''; ?>
                                    <option value="<?= esc($devCode) ?>"><?= esc($d['name'] ?? $devCode) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">2. Process: <span class="text-danger">*</span></label>
                            <select id="cloneProcessNameSelect" class="form-select" required disabled>
                                <option value="">-- Pilih Device Dulu --</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">3. Doc. Type: <span class="text-danger">*</span></label>
                            <select id="cloneProcessSelect" class="form-select" required disabled>
                                <option value="">-- Pilih Process Dulu --</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer bg-white">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary px-4" id="btnSubmitCloneForm" disabled>
                            <i class="fas fa-copy"></i> Salin Struktur Sekarang
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL 10: PENGATURAN PRESET VARIAN STANDAR (MODEL / TIPE CHIP / LAINNYA - OPSI B) -->
    <div class="modal fade" id="modalPresetConfig" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title fw-bold">
                        <i class="fas fa-layer-group me-1"></i> Pengaturan Preset Standar Varian (Model / Tipe Chip / Lainnya)
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body bg-light">
                    <div class="alert alert-warning border-warning py-2 px-3 small mb-3">
                        <i class="fas fa-lightbulb me-1"></i>
                        <b>Solusi Standar Beda per Chip / Model (Seperti Tabel Referensi Wire Bond):</b> Aktifkan fitur ini jika batas Min/Max beberapa parameter berubah mengikuti pilihan <b>Tipe Chip</b>, <b>Model</b>, atau <b>Resep/Kategori Lainnya</b> yang dipilih operator di atas tabel form.
                    </div>

                    <div class="card p-3 border bg-white mb-3">
                        <div class="row g-3 align-items-start">
                            <div class="col-md-3">
                                <div class="form-check form-switch pt-4">
                                    <input class="form-check-input" type="checkbox" id="chkPresetEnabled">
                                    <label class="form-check-label fw-bold text-dark" for="chkPresetEnabled">Aktifkan Dropdown Varian</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold mb-1">Template Cepat Judul (Opsional):</label>
                                <select id="selPresetCategory" class="form-select form-select-sm">
                                    <option value="custom">-- Ketik Judul Sendiri (Bebas) --</option>
                                    <option value="varian">Template: Pilih Varian</option>
                                    <option value="model">Template: Pilih Model</option>
                                    <option value="chip">Template: Pilih Tipe Chip</option>
                                </select>
                                <small class="text-muted d-block mt-1" style="font-size: 11px;">Alat bantu isi cepat ke kotak judul di kanan.</small>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-bold mb-1">Judul Label Dropdown di Atas Tabel Form:</label>
                                <input type="text" id="inpPresetLabel" class="form-control form-control-sm fw-semibold" value="" placeholder="Ketik judul bebas, misal: Pilih Varian / Pilih Model...">
                                <small class="text-muted d-block mt-1" style="font-size: 11px;">Teks judul yang tampil di sebelah kiri dropdown pada halaman Input Operator.</small>
                            </div>
                        </div>
                        <div id="presetToggleStatusNote" class="alert alert-secondary py-1 px-2 small mt-2 mb-0 d-none">
                            <i class="fas fa-shield-alt text-secondary me-1"></i>
                            <b>Status Nonaktif:</b> Dropdown disembunyikan sementara dari halaman Input Operator, tetapi <b>seluruh daftar pilihan varian &amp; batas Min/Max di bawah tetap tersimpan aman</b> (tidak terhapus).
                        </div>
                    </div>

                    <div class="row g-3">
                        <!-- Kolom Kiri: Daftar Varian -->
                        <div class="col-md-4">
                            <div class="card border bg-white h-100">
                                <div class="card-header py-2 bg-light fw-bold small">1. Daftar Pilihan Varian</div>
                                <div class="card-body p-2">
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" id="inpNewVariantName" class="form-control" placeholder="Nama Chip / Model / Varian baru...">
                                        <button type="button" class="btn btn-primary fw-bold" id="btnAddPresetVariant">
                                            <i class="fas fa-plus"></i> Tambah
                                        </button>
                                    </div>
                                    <div id="listPresetVariants" class="list-group small" style="max-height: 320px; overflow-y: auto;"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Kolom Kanan: Tabel Batas Min/Max per Parameter -->
                        <div class="col-md-8">
                            <div class="card border bg-white h-100">
                                <div class="card-header py-2 bg-light d-flex justify-content-between align-items-center small">
                                    <span class="fw-bold">2. Atur Batas Min / Max untuk Varian: <span id="lblActiveVariantName" class="badge bg-primary">-</span></span>
                                    <small class="text-muted">Kosongkan Min &amp; Max jika memakai standar bawaan parameter.</small>
                                </div>
                                <div class="card-body p-2">
                                    <div class="table-responsive" style="max-height: 350px; overflow-y: auto;">
                                        <table class="table table-sm table-bordered align-middle mb-0 small">
                                            <thead class="table-light text-center sticky-top">
                                                <tr>
                                                    <th class="text-start">Jalur Parameter Angka [Kolom DB]</th>
                                                    <th width="14%">Aktif</th>
                                                    <th width="18%">Batas Min</th>
                                                    <th width="18%">Batas Max</th>
                                                </tr>
                                            </thead>
                                            <tbody id="tbodyPresetParamRules"></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-white">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-warning fw-bold text-dark px-4" id="btnSavePresetConfig">
                        <i class="fas fa-save"></i> Simpan Pengaturan Preset Varian
                    </button>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- SCRIPT 1: FUNGSI GLOBAL DROPDOWN FILTER (Seragam dengan Input & History) -->
<script>
var fbProcessRows = [];
var TYPE_ORDER = {production: 1, startup: 2, foregoing: 3};
var TYPE_LABEL = {production: 'Production', startup: 'Startup', foregoing: 'Foregoing'};

function splitName(name) {
    name = (name || '').trim();
    var i = name.indexOf(' Type ');
    if (i === -1) return { base: name, variant: '' };
    return { base: name.substring(0, i).trim(), variant: name.substring(i + 1).trim() };
}

function stripRevision(docno) {
    var p = (docno || '').split('-');
    return p.length >= 4 ? p.slice(0, -1).join('-') : (docno || '');
}

function onFbDeviceChange() {
    var devEl     = document.getElementById('deviceSelect');
    var procName  = document.getElementById('processNameSelect');
    var procEl    = document.getElementById('processSelect');
    var docEl     = document.getElementById('docTypeSelect');
    var btnEl     = document.getElementById('btnLoadForm');

    fbProcessRows = [];
    if (docEl) docEl.value = '';
    if (btnEl) btnEl.disabled = true;

    if (!devEl || devEl.value === '') {
        if (procName) {
            procName.innerHTML = '<option value="">-- Pilih Device Dulu --</option>';
            procName.disabled = true;
        }
        if (procEl) {
            procEl.innerHTML = '<option value="">-- Pilih Process Dulu --</option>';
            procEl.disabled = true;
        }
        return;
    }

    var device = devEl.value;
    if (procName) {
        procName.innerHTML = '<option value="">Loading daftar proses...</option>';
        procName.disabled = true;
    }
    if (procEl) {
        procEl.innerHTML = '<option value="">-- Pilih Process Dulu --</option>';
        procEl.disabled = true;
    }

    fetch("<?= base_url('process/list') ?>?device=" + encodeURIComponent(device), {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(function(res) { return res.json(); })
    .then(function(data) {
        fbProcessRows = data || [];
        populateFbProcessNames();
    })
    .catch(function(err) {
        console.error('Gagal memuat proses:', err);
        if (procName) {
            procName.innerHTML = '<option value="">Gagal memuat proses</option>';
            procName.disabled = true;
        }
    });
}

function populateFbProcessNames() {
    var procName = document.getElementById('processNameSelect');
    if (!procName) return;

    var names = [];
    fbProcessRows.forEach(function(r) {
        var base = splitName(r.process_name || r.name).base;
        if (base && names.indexOf(base) === -1) names.push(base);
    });
    names.sort();

    procName.innerHTML = '';
    if (names.length === 0) {
        procName.innerHTML = '<option value="">-- Data Kosong --</option>';
        procName.disabled = true;
    } else {
        procName.innerHTML = '<option value="">-- Pilih Process --</option>';
        names.forEach(function(n) {
            var opt = document.createElement('option');
            opt.value = n;
            opt.textContent = n;
            procName.appendChild(opt);
        });
        procName.disabled = false;
    }
}

function onFbProcessNameChange() {
    var procName = document.getElementById('processNameSelect');
    var procEl   = document.getElementById('processSelect');
    var docEl    = document.getElementById('docTypeSelect');
    var btnEl    = document.getElementById('btnLoadForm');

    if (docEl) docEl.value = '';
    if (btnEl) btnEl.disabled = true;

    if (!procName || procName.value === '') {
        if (procEl) {
            procEl.innerHTML = '<option value="">-- Pilih Process Dulu --</option>';
            procEl.disabled = true;
        }
        return;
    }

    var chosen = procName.value;
    var rows = fbProcessRows.filter(function(r) {
        return splitName(r.process_name || r.name).base === chosen;
    });

    rows.sort(function(a, b) {
        var ta = TYPE_ORDER[a.type] || 9, tb = TYPE_ORDER[b.type] || 9;
        if (ta !== tb) return ta - tb;
        return String(a.docno).localeCompare(String(b.docno));
    });

    if (!procEl) return;
    procEl.innerHTML = '';

    if (rows.length === 0) {
        procEl.innerHTML = '<option value="">-- Dokumen Tidak Ditemukan --</option>';
        procEl.disabled = true;
    } else {
        procEl.innerHTML = '<option value="">-- Pilih Dokumen / Doc Type --</option>';
        rows.forEach(function(r) {
            var variant = splitName(r.process_name || r.name).variant;
            var label = stripRevision(r.docno) + ' (' + (TYPE_LABEL[r.type] || r.type) + ')' + (variant ? ' - ' + variant : '');
            var opt = document.createElement('option');
            opt.value = r.process_code;
            opt.textContent = label;
            opt.setAttribute('data-type', r.type);
            opt.setAttribute('data-docno', r.docno);
            opt.setAttribute('data-name', r.process_name || r.name);
            procEl.appendChild(opt);
        });
        procEl.disabled = false;
    }
}

function onFbProcessChange() {
    var procEl = document.getElementById('processSelect');
    var docEl  = document.getElementById('docTypeSelect');
    var btnEl  = document.getElementById('btnLoadForm');

    if (procEl && procEl.value !== '') {
        var selectedOpt = procEl.options[procEl.selectedIndex];
        var docType = selectedOpt ? selectedOpt.getAttribute('data-type') : '';
        if (docEl) docEl.value = docType || '';
        if (btnEl) btnEl.disabled = false;
    } else {
        if (docEl) docEl.value = '';
        if (btnEl) btnEl.disabled = true;
    }
}

document.addEventListener('DOMContentLoaded', function() {
    var devEl = document.getElementById('deviceSelect');
    if (devEl && devEl.value !== '') {
        onFbDeviceChange();
    }
});
</script>

<!-- SCRIPT 2: LOGIKA UTAMA FORM BUILDER -->
<script src="<?= base_url('assets/js/jquery.min.js') ?>"></script>
<script>
$(document).ready(function() {
    let currentRevisionId = null;
    let sessionAlertShown = false;
    window.currentParamsList = [];
    window.currentTreeParams = [];
    window.currentModelsList = [];

    // Proteksi Global Sesi Berakhir (HTTP 401 JSON) pada seluruh request AJAX Form Builder
    $(document).ajaxError(function(event, xhr) {
        if (xhr && xhr.status === 401 && !sessionAlertShown) {
            sessionAlertShown = true;
            let msg = 'Sesi login Admin Anda telah berakhir. Halaman akan diarahkan ke halaman Login.';
            let redirectUrl = "<?= base_url('login') ?>";
            try {
                let res = JSON.parse(xhr.responseText);
                if (res && res.message) msg = res.message;
                if (res && res.redirect) redirectUrl = res.redirect;
            } catch (e) {}
            alert(msg);
            window.location.href = redirectUrl;
        }
    });

    $('.modal').on('hide.bs.modal', function () {
        if (document.activeElement) document.activeElement.blur();
    });

    // LOAD TABEL VISUAL BUILDER
    function loadTableData(forceReparse = false, specificRevisionId = null) {
        let processCode = $('#processSelect').val();
        let docType     = $('#docTypeSelect').val();

        if (!processCode) {
            alert("Pilih proses mesinnya dulu, Bang!");
            return;
        }

        let btn = $('#btnLoadForm');
        let originalText = '<i class="fas fa-search"></i> Load Form';
        btn.html('<i class="fas fa-spinner fa-spin"></i> Loading...').prop('disabled', true);

        $.ajax({
            url: "<?= base_url('form-builder/load') ?>",
            type: "POST",
            data: {
                process: processCode,
                doc_type: docType,
                reparse: forceReparse ? 'true' : 'false',
                revision_id: specificRevisionId || ''
            },
            dataType: "json",
            success: function(response) {
                btn.html(originalText).prop('disabled', false);

                if (response.status === 'success') {
                    window.currentParamsList = response.params_list || [];
                    window.currentTreeParams = response.tree_params || [];
                    window.currentRevision   = response.revision || null;
                    window.fbDeviceProcesses = response.device_processes || [];
                    currentRevisionId = response.revision.id;

                    let isLatest = (response.is_latest_revision !== false);
                    window.currentIsLatestRevision = isLatest;
                    $('#lblRevisi')
                        .text('Revisi ' + response.revision.revisi + (isLatest ? '' : ' (Arsip)'))
                        .toggleClass('bg-danger', isLatest)
                        .toggleClass('bg-secondary', !isLatest);
                    $('#btnUpRevisi')
                        .prop('disabled', !isLatest)
                        .toggleClass('d-none', !isLatest)
                        .attr('title', isLatest ? 'Naikkan revisi dokumen (ISO)' : 'Kenaikan revisi hanya tersedia pada Revisi Aktif Terbaru (bukan Mode Arsip)');

                    // Isi dropdown riwayat revisi
                    let revSel = $('#fbRevisionSelect');
                    revSel.empty();
                    let revsList = response.revisions_list || [response.revision];
                    revsList.forEach(function(r, idx) {
                        let tag = (idx === 0) ? ' (Aktif Terbaru)' : ' (Arsip)';
                        let sel = (String(r.id) === String(currentRevisionId)) ? 'selected' : '';
                        revSel.append('<option value="' + r.id + '" ' + sel + '>Revisi ' + r.revisi + tag + '</option>');
                    });

                    $('#revisionHeader').removeClass('d-none');
                    $('#visualBuilderContainer').html(response.html);

                    let kat = response.revision.kategori_form || docType;
                    if (kat === 'startup' || kat === 'startup_horizontal') {
                        $('#startupLayoutBar').removeClass('d-none');
                        $('#fbStartupLayoutSelect').val(kat);
                        $('#docTypeSelect').val(kat);
                    } else {
                        $('#startupLayoutBar').addClass('d-none');
                    }
                    updateHistoryConfigBadge(response.revision.history_config || null, kat);

                    loadModelsForFormBuilder();
                } else {
                    alert(response.message || "Gagal memuat form.");
                }
            },
            error: function(xhr) {
                btn.html(originalText).prop('disabled', false);
                if (xhr && xhr.status === 401) return;
                console.error("Detail Error Server:", xhr.responseText);
                alert("Gagal memuat form! Cek tab Console.");
            }
        });
    }

    $('#btnLoadForm').on('click', function(e) {
        e.preventDefault();
        loadTableData(false);
    });

    $('#btnResyncHtml').on('click', function() {
        if (confirm('Tarik ulang struktur dari file HTML asli? Perubahan manual pada revisi ini akan di-reset mengikuti file asli.')) {
            loadTableData(true);
        }
    });

    $('#fbStartupLayoutSelect').on('change', function() {
        let newKat = $(this).val();
        $('#docTypeSelect').val(newKat);
        $.ajax({
            url: "<?= base_url('form-builder/load') ?>",
            type: "POST",
            data: {
                process: $('#processSelect').val(),
                doc_type: newKat,
                switch_layout: 'true',
                reparse: 'false'
            },
            dataType: "json",
            success: function(response) {
                if (response.status === 'success') {
                    window.currentParamsList = response.params_list || [];
                    window.currentTreeParams = response.tree_params || [];
                    window.fbDeviceProcesses = response.device_processes || window.fbDeviceProcesses || [];
                    $('#visualBuilderContainer').html(response.html);
                }
            }
        });
    });

    function collectSubtreeIds(node, arr) {
        if (!node) return;
        if (node.id) arr.push(parseInt(node.id));
        if (node.children && node.children.length > 0) {
            node.children.forEach(function(ch) { collectSubtreeIds(ch, arr); });
        }
    }

    function formatSingleLineParam(str, maxLen) {
        let s = String(str || '').replace(/\r\n|\r/g, '\n');
        let parts = s.split('\n').map(function(l) { return l.trim(); }).filter(Boolean);
        let joined = parts.join(' / ');
        if (maxLen && joined.length > maxLen) {
            return joined.substring(0, maxLen - 1) + '…';
        }
        return joined;
    }

    function formatNodePreviewLabel(str) {
        let s = String(str || '').replace(/\r\n|\r/g, '\n').trim();
        if (!s) return 'Parameter Baru';
        let lines = s.split('\n');
        let firstNonEmpty = '';
        for (let i = 0; i < lines.length; i++) {
            if (lines[i].trim() !== '') {
                firstNonEmpty = lines[i].trim();
                break;
            }
        }
        if (!firstNonEmpty) firstNonEmpty = 'Parameter Baru';
        if (firstNonEmpty.length > 68) {
            firstNonEmpty = firstNonEmpty.substring(0, 67) + '…';
        }
        if (lines.length >= 2) {
            return firstNonEmpty + ' (+' + (lines.length - 1) + ' baris)';
        }
        return firstNonEmpty;
    }

    function autoResizeParamTextarea(el) {
        if (!el) return;
        let $el = $(el);
        el.style.height = 'auto';
        if (el.scrollHeight > 0) {
            el.style.height = Math.max(31, el.scrollHeight) + 'px';
        }
        if ($el.hasClass('inp-node-name')) {
            let val = String($el.val() || '').replace(/\r\n|\r/g, '\n');
            let lineCount = val.trim() === '' ? 0 : val.split('\n').length;
            let badge = $el.closest('.node-name-field-wrap').find('.badge-line-count').first();
            if (badge.length) {
                if (lineCount >= 2) {
                    badge.text(lineCount + ' baris bertumpuk').removeClass('d-none');
                } else {
                    badge.addClass('d-none').text('');
                }
            }
        }
    }

    function insertTextAtCursor(textareaEl, textToInsert) {
        if (!textareaEl) return;
        let start = textareaEl.selectionStart !== undefined ? textareaEl.selectionStart : textareaEl.value.length;
        let end   = textareaEl.selectionEnd !== undefined ? textareaEl.selectionEnd : textareaEl.value.length;
        let val   = textareaEl.value || '';
        textareaEl.value = val.substring(0, start) + textToInsert + val.substring(end);
        let nextPos = start + textToInsert.length;
        textareaEl.selectionStart = nextPos;
        textareaEl.selectionEnd   = nextPos;
        textareaEl.focus();
        $(textareaEl).trigger('input');
    }

    function getExistingTablesSummary() {
        let map = {};
        let maxIdx = 0;

        function collectGridRows(node, rowSet) {
            if (!node) return;
            if (node.posisi_grid) {
                rowSet.add(String(node.posisi_grid));
            }
            if (node.children && node.children.length > 0 && !node.matrix_config) {
                node.children.forEach(function(ch) { collectGridRows(ch, rowSet); });
            }
        }

        function collectGroups(nodes, prefix, outArr) {
            (nodes || []).forEach(function(n) {
                if (n.posisi_grid || n.matrix_config) return;
                let nonGridKids = (n.children || []).filter(function(c) { return !c.posisi_grid; });
                let gridKids    = (n.children || []).filter(function(c) { return !!c.posisi_grid; });
                let hasColDb    = !!(n.kolom_db && String(n.kolom_db).trim() !== '');
                let singleName  = formatSingleLineParam(n.nama_parameter || 'Parameter', 60);
                let fullPath    = prefix ? (prefix + ' -> ' + singleName) : singleName;
                if (!hasColDb && gridKids.length === 0) {
                    outArr.push({ id: parseInt(n.id, 10), name: singleName, path: fullPath });
                }
                if (nonGridKids.length > 0) {
                    collectGroups(nonGridKids, fullPath, outArr);
                }
            });
        }

        (window.currentTreeParams || []).forEach(function(rootNode) {
            let tIdx = parseInt(rootNode.table_index, 10) || 1;
            if (tIdx > maxIdx) maxIdx = tIdx;
            if (!map[tIdx]) {
                map[tIdx] = {
                    tableIndex: tIdx,
                    name: formatSingleLineParam(rootNode.nama_parameter, 45) || ('Bagian ' + tIdx),
                    roots: [],
                    gridRowsSet: new Set()
                };
            }
            map[tIdx].roots.push(rootNode);
            collectGridRows(rootNode, map[tIdx].gridRowsSet);
        });

        let tables = Object.keys(map).map(function(k) { return parseInt(k, 10); }).sort(function(a, b) { return a - b; }).map(function(tIdx) {
            let entry = map[tIdx];
            let gridRows = Array.from(entry.gridRowsSet);
            let groups = [];
            collectGroups(entry.roots, '', groups);
            return {
                tableIndex: tIdx,
                name: entry.name,
                type: gridRows.length > 0 ? 'matrix' : 'horizontal',
                gridRows: gridRows,
                roots: entry.roots,
                groups: groups
            };
        });

        return {
            tables: tables,
            nextNewTableIndex: (maxIdx > 0 ? maxIdx : 1) + 1
        };
    }

    function populateRootTableDropdown(selectedTableIndex) {
        let sel = $('#root_table_index');
        sel.empty();
        let summary = getExistingTablesSummary();
        let curKat  = (window.currentRevision && window.currentRevision.kategori_form) ? String(window.currentRevision.kategori_form).toLowerCase() : '';
        let isStartupVert = (curKat === 'startup');

        if (isStartupVert) {
            $('#colRootTableSelect').addClass('d-none');
            $('#colRootParentSelect').removeClass('col-md-7').addClass('col-md-12');
            sel.append('<option value="1" selected>Tabel 1</option>');
            return;
        }

        $('#colRootTableSelect').removeClass('d-none');
        $('#colRootParentSelect').removeClass('col-md-12').addClass('col-md-7');

        let selInt = parseInt(selectedTableIndex, 10) || 1;
        let foundCurrent = false;
        summary.tables.forEach(function(t) {
            let typeTag = (t.type === 'matrix') ? ('Matriks ' + t.gridRows.length + ' Baris') : 'Mendatar';
            let opt = $('<option>').val(String(t.tableIndex)).text('Tabel ' + t.tableIndex + ': ' + t.name + ' (' + typeTag + ')');
            if (t.tableIndex === selInt) {
                opt.prop('selected', true);
                foundCurrent = true;
            }
            sel.append(opt);
        });
        if (!foundCurrent) {
            sel.append($('<option>').val(String(selInt)).text('Tabel ' + selInt).prop('selected', true));
        }
        sel.append($('<option>').val('__NEW__').text('+ Buat Tabel Baru (Tabel ' + summary.nextNewTableIndex + ')'));
    }

    let currentEditExcludeIds = [];

    function populateCleanParentDropdown(excludeIds, selectedParentId, filterTableIndex) {
        excludeIds = excludeIds || [];
        selectedParentId = selectedParentId || '';
        let dropdown = $('#root_parent_id');
        dropdown.empty();

        let isNewTbl = (String(filterTableIndex || '') === '__NEW__');
        let filterTblNum = (!isNewTbl && filterTableIndex) ? parseInt(filterTableIndex, 10) : 0;
        let rootLbl = isNewTbl
            ? '-- Jadikan Parameter Utama (Root) di Tabel Baru --'
            : (filterTblNum > 0
                ? '-- Jadikan Parameter Utama (Root) di Tabel ' + filterTblNum + ' --'
                : '-- Jadikan Parameter Utama (Paling Atas / Kiri) --');
        dropdown.append('<option value="">' + rootLbl + '</option>');

        if (isNewTbl) {
            return;
        }

        function walkTree(nodes, prefix, rootTblIdx) {
            prefix = prefix || '';
            nodes.forEach(function(n) {
                if (n.posisi_grid) return;
                if (excludeIds.includes(parseInt(n.id, 10))) return;

                let nTbl = rootTblIdx || parseInt(n.table_index, 10) || 1;
                if (filterTblNum > 0 && nTbl !== filterTblNum) return;

                let singleLabel = formatSingleLineParam(n.nama_parameter || 'Parameter', 60);
                let fullPath = prefix ? (prefix + ' -> ' + singleLabel) : singleLabel;
                let opt = $('<option>').val(String(n.id)).text(fullPath);
                if (String(n.id) === String(selectedParentId)) {
                    opt.prop('selected', true);
                }
                dropdown.append(opt);

                if (n.children && n.children.length > 0 && !n.children[0].posisi_grid) {
                    walkTree(n.children, fullPath, nTbl);
                }
            });
        }
        walkTree(window.currentTreeParams || [], '', 0);
    }

    $('#root_table_index').on('change', function() {
        let chosenTbl = $(this).val() || '1';
        populateCleanParentDropdown(currentEditExcludeIds, '', chosenTbl);
    });

    function createUnitRowHtml(unit, min, max) {
        unit = unit || '';
        let minVal = (min !== null && min !== undefined) ? min : '';
        let maxVal = (max !== null && max !== undefined) ? max : '';
        return '<div class="row g-2 align-items-center mb-2 unit-option-row">' +
            '<div class="col-md-4"><input type="text" class="form-control form-control-sm inp-unit-name" placeholder="Nama Satuan (Cth: MPa / N / gr)" value="' + unit + '"></div>' +
            '<div class="col-md-3"><input type="number" step="any" class="form-control form-control-sm inp-unit-min" placeholder="Batas Min (Opsional)" value="' + minVal + '"></div>' +
            '<div class="col-md-3"><input type="number" step="any" class="form-control form-control-sm inp-unit-max" placeholder="Batas Max (Opsional)" value="' + maxVal + '"></div>' +
            '<div class="col-md-2"><button type="button" class="btn btn-sm btn-outline-danger w-100 btn-remove-unit-row"><i class="fas fa-times"></i> Hapus</button></div>' +
            '</div>';
    }

    function createDynamicStdRowHtml(label, value, min) {
        label = label || '';
        value = value || '';
        let minVal = (min !== null && min !== undefined) ? min : '';
        return '<div class="row g-2 align-items-center mb-2 dyn-std-option-row">' +
            '<div class="col-md-5"><input type="text" class="form-control form-control-sm inp-dyn-label" placeholder="Pilihan Dropdown (Cth: 350 um)" value="' + label + '"></div>' +
            '<div class="col-md-3"><input type="text" class="form-control form-control-sm inp-dyn-val" placeholder="Kode (Cth: 350)" value="' + value + '"></div>' +
            '<div class="col-md-2"><input type="number" step="any" class="form-control form-control-sm inp-dyn-min" placeholder="Min (Cth: 2.8)" value="' + minVal + '"></div>' +
            '<div class="col-md-2"><button type="button" class="btn btn-sm btn-outline-danger w-100 btn-remove-dyn-row"><i class="fas fa-times"></i></button></div>' +
            '</div>';
    }

    function getEvaluatableLeafOptions(excludeId) {
        excludeId = excludeId ? String(excludeId) : '';
        let items = [];
        let seenCols = {};

        function walk(nodes, prefix) {
            (nodes || []).forEach(function(n) {
                if (excludeId && String(n.id) === excludeId) return;
                let curName = formatSingleLineParam(n.nama_parameter || '', 50);
                let fullPath = prefix ? (prefix + ' ➔ ' + curName) : curName;

                let hasGridKids = (Array.isArray(n.children) && n.children.length > 0 && n.children[0].posisi_grid);
                if (hasGridKids) {
                    n.children.forEach(function(gc) {
                        let cDb = (gc.kolom_db || '').trim().toLowerCase();
                        if (cDb && !seenCols[cDb]) {
                            seenCols[cDb] = true;
                            items.push({
                                col: cDb,
                                label: fullPath + ' ➔ ' + (gc.nama_parameter || gc.posisi_grid)
                            });
                        }
                    });
                    return;
                }

                if (Array.isArray(n.children) && n.children.length > 0) {
                    walk(n.children, fullPath);
                    return;
                }

                let tipe = (n.tipe_input || '').toLowerCase();
                let cDb  = (n.kolom_db || '').trim().toLowerCase();
                let nmLw = curName.toLowerCase();
                if (!cDb || tipe === 'header_only' || tipe === 'auto_judgment') return;
                if (nmLw.indexOf('note') !== -1 || nmLw.indexOf('catatan') !== -1) return;

                if (!seenCols[cDb]) {
                    seenCols[cDb] = true;
                    items.push({
                        col: cDb,
                        label: fullPath
                    });
                }
            });
        }

        walk(window.currentTreeParams || [], '');
        return items;
    }

    function syncEvalTargetBox(evalBox) {
        let modeSel = evalBox.find('.sel-node-eval-mode').first();
        let customWrap = evalBox.find('.box-eval-custom-picker').first();
        let hiddenInp = evalBox.find('.inp-node-target-eval').first();
        let countBadge = evalBox.find('.lbl-eval-selected-count').first();

        if (modeSel.val() === '*') {
            customWrap.addClass('d-none');
            hiddenInp.val('*');
        } else {
            customWrap.removeClass('d-none');
            let checkedCols = [];
            customWrap.find('.chk-eval-col-item:checked').each(function() {
                checkedCols.push($(this).val());
            });
            countBadge.text(checkedCols.length + ' parameter dipilih');
            hiddenInp.val(checkedCols.length > 0 ? checkedCols.join(',') : '*');
        }
    }

    function parseJsonSafe(val) {
        if (!val) return null;
        if (typeof val === 'object') return val;
        try { return JSON.parse(val); } catch (e) { return null; }
    }

    function smEscAttr(str) {
        return String(str === null || str === undefined ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    const SM_QUICK_TEMPLATES = {
        sl_wb_002: {
            std_header: 'LD / MS / PD',
            columns: [
                { key: 'c1', group: 'LD',   label: 'Head A', tipe_input: 'number' },
                { key: 'c2', group: 'LD',   label: 'Head B', tipe_input: 'number' },
                { key: 'c3', group: 'MS 1', label: 'Head A', tipe_input: 'number' },
                { key: 'c4', group: 'MS 1', label: 'Head B', tipe_input: 'number' },
                { key: 'c5', group: 'MS 2', label: 'Head A', tipe_input: 'number' },
                { key: 'c6', group: 'MS 2', label: 'Head B', tipe_input: 'number' },
                { key: 'c7', group: 'PD',   label: 'Head A', tipe_input: 'number' },
                { key: 'c8', group: 'PD',   label: 'Head B', tipe_input: 'number' }
            ],
            rows: [
                { nama_parameter: 'SEARCH HEIGHT', standar_nilai: '' },
                { nama_parameter: 'SEARCH SPEED',  standar_nilai: '' },
                { nama_parameter: 'POWER',         standar_nilai: '' },
                { nama_parameter: 'TIME',          standar_nilai: 'ms' },
                { nama_parameter: 'FORCE',         standar_nilai: 'g' }
            ]
        },
        wb_6col: {
            std_header: 'LD / MS / PD',
            columns: [
                { key: 'c1', group: 'LD', label: '1st', tipe_input: 'number' },
                { key: 'c2', group: 'LD', label: '2nd', tipe_input: 'number' },
                { key: 'c3', group: 'MS', label: '1st', tipe_input: 'number' },
                { key: 'c4', group: 'MS', label: '2nd', tipe_input: 'number' },
                { key: 'c5', group: 'PD', label: '1st', tipe_input: 'number' },
                { key: 'c6', group: 'PD', label: '2nd', tipe_input: 'number' }
            ],
            rows: [
                { nama_parameter: 'POWER', standar_nilai: '' },
                { nama_parameter: 'TIME',  standar_nilai: '' },
                { nama_parameter: 'PRESS', standar_nilai: '' }
            ]
        },
        wb_3col: {
            std_header: 'LD / MS / PD',
            columns: [
                { key: 'c1', group: '', label: 'LD', tipe_input: 'number' },
                { key: 'c2', group: '', label: 'MS', tipe_input: 'number' },
                { key: 'c3', group: '', label: 'PD', tipe_input: 'number' }
            ],
            rows: [
                { nama_parameter: 'POWER', standar_nilai: '' },
                { nama_parameter: 'TIME',  standar_nilai: '' },
                { nama_parameter: 'PRESS', standar_nilai: '' }
            ]
        },
        ft_2col: {
            std_header: 'Holder',
            columns: [
                { key: 'c1', group: '', label: 'In side',  tipe_input: 'text' },
                { key: 'c2', group: '', label: 'Out side', tipe_input: 'text' }
            ],
            rows: [1,2,3,4,5,6,7,8].map(function(n) { return { nama_parameter: String(n), standar_nilai: '' }; })
        },
        bi_2col: {
            std_header: 'No',
            columns: [
                { key: 'c1', group: '', label: 'Box ID', tipe_input: 'text' },
                { key: 'c2', group: '', label: 'J',      tipe_input: 'dropdown_ok_ng' }
            ],
            rows: [1,2,3,4,5,6,7,8].map(function(n) { return { nama_parameter: String(n), standar_nilai: '' }; })
        },
        periodical_2col: {
            std_header: 'Item / Periode',
            columns: [
                { key: 'c1', group: '', label: 'Date',         tipe_input: 'date' },
                { key: 'c2', group: '', label: 'Judgment (J)', tipe_input: 'dropdown_custom', opsi_dropdown: '-, V, A, CP, WP' }
            ],
            rows: [
                { nama_parameter: 'Mengganti contact probe pin', standar_nilai: '1 bulan' },
                { nama_parameter: 'Membersihkan air filter',     standar_nilai: '1 bulan' }
            ]
        }
    };

    function createSmColRowHtml(col, idx) {
        col = col || {};
        let cKey  = col.key || ('c' + (idx + 1));
        let cGrp  = col.group || '';
        let cLbl  = col.label || '';
        let cTipe = col.tipe_input || 'number';
        let cOpt  = col.opsi_dropdown || '';
        let cReq  = parseInt(col.is_required || 0) === 1;
        return '<tr class="sm-col-row" data-col-key="' + smEscAttr(cKey) + '">' +
            '<td><input type="text" class="form-control form-control-sm inp-sm-col-group" placeholder="Kosongkan jika 1 tingkat (Cth: LD)" value="' + smEscAttr(cGrp) + '"></td>' +
            '<td><input type="text" class="form-control form-control-sm inp-sm-col-label fw-semibold" placeholder="Cth: Head A / In side / Box ID" value="' + smEscAttr(cLbl) + '"></td>' +
            '<td><select class="form-select form-select-sm sel-sm-col-tipe">' +
                '<option value="number" ' + (cTipe === 'number' ? 'selected' : '') + '>Angka</option>' +
                '<option value="dropdown_ok_ng" ' + (cTipe === 'dropdown_ok_ng' ? 'selected' : '') + '>OK / NG</option>' +
                '<option value="text" ' + (cTipe === 'text' ? 'selected' : '') + '>Teks</option>' +
                '<option value="dropdown_custom" ' + (cTipe === 'dropdown_custom' ? 'selected' : '') + '>Dropdown Custom</option>' +
                '<option value="date" ' + (cTipe === 'date' ? 'selected' : '') + '>Tanggal</option>' +
                '<option value="time" ' + (cTipe === 'time' ? 'selected' : '') + '>Waktu</option>' +
            '</select>' +
            '<input type="text" class="form-control form-control-sm mt-1 inp-sm-col-opsi ' + (cTipe === 'dropdown_custom' ? '' : 'd-none') + '" placeholder="Opsi koma: -, V, A, CP, WP" value="' + smEscAttr(cOpt) + '"></td>' +
            '<td class="text-center"><input type="checkbox" class="form-check-input chk-sm-col-req" ' + (cReq ? 'checked' : '') + ' title="Wajib Diisi"></td>' +
            '<td class="text-center"><button type="button" class="btn btn-xs btn-outline-danger py-0 px-1 btn-sm-del-col" title="Hapus Kolom"><i class="fas fa-times"></i></button></td>' +
            '</tr>';
    }

    function readSmColumnsFromBox(smBox) {
        let cols = [];
        smBox.find('.tbody-sm-cols tr.sm-col-row').each(function(idx) {
            let tr = $(this);
            let k  = tr.attr('data-col-key') || ('c' + (idx + 1));
            cols.push({
                key: k,
                group: (tr.find('.inp-sm-col-group').val() || '').trim(),
                label: (tr.find('.inp-sm-col-label').val() || '').trim() || ('Col ' + (idx + 1)),
                tipe_input: tr.find('.sel-sm-col-tipe').val() || 'number',
                opsi_dropdown: (tr.find('.inp-sm-col-opsi').val() || '').trim(),
                is_required: tr.find('.chk-sm-col-req').is(':checked') ? 1 : 0
            });
        });
        return cols;
    }

    function renderSmRowCellsGridHtml(columns, existingCells) {
        let byKey = {};
        (existingCells || []).forEach(function(c, i) {
            let k = (c.posisi_grid || ('c' + (i + 1))).trim();
            byKey[k] = c;
        });

        let html = '<div class="d-flex justify-content-between align-items-center mb-1">' +
            '<small class="text-muted">Batas Min/Max per kolom (opsional — boleh dikosongkan bila diatur lewat <b>Preset Standar Varian</b>):</small>' +
            '<button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 btn-sm-copy-minmax" title="Salin Min/Max dari kolom pertama ke semua kolom baris ini"><i class="fas fa-copy"></i> Samakan Min/Max</button>' +
            '</div>' +
            '<div class="table-responsive"><table class="table table-sm table-bordered mb-0 bg-white align-middle" style="font-size:11px;">' +
            '<thead class="table-light"><tr><th>Kolom</th><th width="16%">Kolom DB</th><th width="18%">Min</th><th width="18%">Max</th><th width="26%">Rentang Ganda</th></tr></thead><tbody>';

        columns.forEach(function(col, idx) {
            let cell = byKey[col.key] || (existingCells && existingCells[idx] ? existingCells[idx] : {});
            let fullLbl = col.group ? (col.group + ' - ' + col.label) : col.label;
            let cId  = cell.id || '';
            let cDb  = cell.kolom_db || '';
            let cMin = (cell.batas_min !== null && cell.batas_min !== undefined) ? cell.batas_min : '';
            let cMax = (cell.batas_max !== null && cell.batas_max !== undefined) ? cell.batas_max : '';
            let cRg  = cell.rentang_ganda || '';
            let isNum = (col.tipe_input === 'number');

            html += '<tr class="sm-cell-cfg-row" data-col-key="' + smEscAttr(col.key) + '" data-cell-id="' + smEscAttr(cId) + '">' +
                '<td class="fw-semibold">' + smEscAttr(fullLbl) + ' <span class="badge bg-light text-secondary border">' + smEscAttr(col.tipe_input) + '</span></td>' +
                '<td><input type="text" class="form-control form-control-sm font-monospace py-0 inp-sm-cell-db" placeholder="Auto" value="' + smEscAttr(cDb) + '"></td>' +
                '<td><input type="number" step="any" class="form-control form-control-sm py-0 inp-sm-cell-min" placeholder="-" value="' + smEscAttr(cMin) + '" ' + (isNum ? '' : 'disabled') + '></td>' +
                '<td><input type="number" step="any" class="form-control form-control-sm py-0 inp-sm-cell-max" placeholder="-" value="' + smEscAttr(cMax) + '" ' + (isNum ? '' : 'disabled') + '></td>' +
                '<td><input type="text" class="form-control form-control-sm py-0 inp-sm-cell-rg" placeholder="Min1,Max1,Min2,Max2" value="' + smEscAttr(cRg) + '" ' + (isNum ? '' : 'disabled') + '></td>' +
                '</tr>';
        });

        html += '</tbody></table></div>';
        return html;
    }

    function createSmDataRowHtml(rowObj, columns) {
        rowObj = rowObj || {};
        let rId   = rowObj.id || '';
        let rName = rowObj.nama_parameter || '';
        let rStd  = rowObj.standar_nilai || '';
        let cells = Array.isArray(rowObj.children) ? rowObj.children : [];

        let card = $('<div class="border rounded bg-white p-2 mb-2 sm-data-row" data-row-id="' + smEscAttr(rId) + '">' +
            '<div class="row g-2 align-items-start">' +
                '<div class="col-md-5"><textarea rows="1" class="form-control form-control-sm inp-sm-row-name param-multiline-input fw-semibold" style="resize:vertical; overflow:hidden; line-height:1.35;" placeholder="Nama Baris (Enter untuk multi-baris)"></textarea></div>' +
                '<div class="col-md-3"><textarea rows="1" class="form-control form-control-sm inp-sm-row-std param-multiline-input" style="resize:vertical; overflow:hidden; line-height:1.35;" placeholder="Ket. Standar / Unit (Opsional)"></textarea></div>' +
                '<div class="col-md-3"><button type="button" class="btn btn-sm btn-outline-secondary w-100 btn-sm-toggle-cells"><i class="fas fa-sliders-h"></i> Min/Max (' + columns.length + ' Sel)</button></div>' +
                '<div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger btn-sm-del-row" title="Hapus Baris"><i class="fas fa-trash-alt"></i></button></div>' +
            '</div>' +
            '<div class="sm-row-cells-panel mt-2 p-2 bg-light border rounded d-none">' + renderSmRowCellsGridHtml(columns, cells) + '</div>' +
        '</div>');

        card.find('.inp-sm-row-name').val(rName);
        card.find('.inp-sm-row-std').val(rStd);

        return card;
    }

    function syncAllSmRowCells(smBox) {
        let cols = readSmColumnsFromBox(smBox);
        smBox.find('.sm-rows-container .sm-data-row').each(function() {
            let rCard = $(this);
            let existingCells = [];
            rCard.find('.sm-cell-cfg-row').each(function() {
                existingCells.push({
                    id: $(this).attr('data-cell-id') || '',
                    posisi_grid: $(this).attr('data-col-key') || '',
                    kolom_db: ($(this).find('.inp-sm-cell-db').val() || '').trim(),
                    batas_min: $(this).find('.inp-sm-cell-min').val(),
                    batas_max: $(this).find('.inp-sm-cell-max').val(),
                    rentang_ganda: ($(this).find('.inp-sm-cell-rg').val() || '').trim()
                });
            });
            rCard.find('.btn-sm-toggle-cells').html('<i class="fas fa-sliders-h"></i> Min/Max (' + cols.length + ' Sel)');
            rCard.find('.sm-row-cells-panel').html(renderSmRowCellsGridHtml(cols, existingCells));
        });
    }

    const MR_QUICK_PRESETS = {
        num_12: {
            label_mode: 'inline',
            header_label: '',
            rows: ['1.', '2.']
        },
        num_34: {
            label_mode: 'inline',
            header_label: '',
            rows: ['3.', '4.']
        },
        vis_peel: {
            label_mode: 'left_col',
            header_label: 'Check',
            rows: ['Visual Insp', 'Peel Test']
        },
        xyrs_inline: {
            label_mode: 'inline',
            header_label: '',
            rows: ['X.', 'Y.', 'r.', 's.']
        },
        xyzq_left: {
            label_mode: 'left_col',
            header_label: 'Pos',
            rows: ['X', 'Y', 'Z', 'θ']
        },
        sample_12: {
            label_mode: 'left_col',
            header_label: 'Sample',
            rows: ['Sample 1', 'Sample 2']
        }
    };

    function detectTableGridPreset(tableIndex) {
        let targetIdx = parseInt(tableIndex) || 1;
        let tree = window.currentTreeParams || [];
        let found = null;
        function walk(nodes) {
            if (!Array.isArray(nodes) || found) return;
            for (let i = 0; i < nodes.length; i++) {
                let n = nodes[i];
                let tIdx = parseInt(n.table_index || 1);
                if (tIdx !== targetIdx) continue;
                if (Array.isArray(n.children) && n.children.length > 0 && n.children[0].posisi_grid) {
                    let firstStd = String(n.children[0].standar_nilai || '').trim();
                    let isInline = (firstStd === '__INLINE__');
                    let parsedHdr = firstStd;
                    let parsedLvl = 0;
                    if (!isInline && firstStd.indexOf('__LVL__') !== -1) {
                        let pts = firstStd.split('__LVL__');
                        parsedHdr = String(pts[0] || '').trim();
                        parsedLvl = Math.max(0, Math.min(5, parseInt(pts[1], 10) || 0));
                    }
                    let rows = [];
                    n.children.forEach(function(ch) {
                        if (ch.posisi_grid) rows.push(String(ch.posisi_grid));
                    });
                    if (rows.length > 0) {
                        found = {
                            label_mode: isInline ? 'inline' : 'left_col',
                            header_label: isInline ? '' : (parsedHdr || 'Pos'),
                            header_level: isInline ? 0 : parsedLvl,
                            rows: rows
                        };
                        return;
                    }
                } else if (Array.isArray(n.children) && n.children.length > 0) {
                    walk(n.children);
                }
            }
        }
        walk(tree);
        return found;
    }

    function createMrRowHtml(rowObj) {
        rowObj = rowObj || {};
        let rId  = rowObj.id || '';
        let rLbl = rowObj.label || '';
        let rDb  = rowObj.kolom_db || '';
        return '<div class="row g-1 align-items-center mb-1 mr-row-item" data-row-id="' + smEscAttr(rId) + '">' +
            '<div class="col-md-6">' +
                '<input type="text" class="form-control form-control-sm inp-mr-label fw-semibold" placeholder="Label baris, cth: 1. / Visual Insp / X." value="' + smEscAttr(rLbl) + '">' +
            '</div>' +
            '<div class="col-md-4">' +
                '<input type="text" class="form-control form-control-sm font-monospace inp-mr-kolomdb" placeholder="Auto (parXXX)" value="' + smEscAttr(rDb) + '">' +
            '</div>' +
            '<div class="col-md-2 text-end">' +
                '<button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 btn-mr-del-row" title="Hapus Baris"><i class="fas fa-times"></i></button>' +
            '</div>' +
        '</div>';
    }

    function applyMrPresetToBox(mrBox, preset) {
        if (!preset || !Array.isArray(preset.rows)) return;
        let lblMode = (preset.label_mode === 'inline') ? 'inline' : 'left_col';
        mrBox.find('.sel-mr-label-mode').val(lblMode);
        mrBox.find('.wrap-mr-header-label').toggleClass('d-none', lblMode === 'inline');
        if (lblMode !== 'inline') {
            mrBox.find('.inp-mr-header-label').val(preset.header_label || 'Pos');
            mrBox.find('.sel-mr-header-level').val(String(parseInt(preset.header_level, 10) || 0));
        }
        let cont = mrBox.find('.mr-rows-container').empty();
        preset.rows.forEach(function(lbl) {
            cont.append(createMrRowHtml({ id: '', label: lbl, kolom_db: '' }));
        });
    }

    function createNodeCard(nodeData, level, isRootCard) {
        nodeData = nodeData || {};
        level = level || 1;
        isRootCard = !!isRootCard;

        let id            = nodeData.id || '';
        let namaParam     = nodeData.nama_parameter || '';
        let kolomDb       = nodeData.kolom_db || '';
        let urutan        = nodeData.urutan || 1;
        let tipeInput     = nodeData.tipe_input || 'number';
        let standarNilai  = nodeData.standar_nilai || '';
        let batasMin      = (nodeData.batas_min !== null && nodeData.batas_min !== undefined) ? nodeData.batas_min : '';
        let batasMax      = (nodeData.batas_max !== null && nodeData.batas_max !== undefined) ? nodeData.batas_max : '';
        let isReadonly    = parseInt(nodeData.is_readonly || 0) === 1;
        let isRequired    = parseInt(nodeData.is_required || 0) === 1;
        let isExclusive   = parseInt(nodeData.is_exclusive || 0) === 1;
        let satuanOpsi    = parseJsonSafe(nodeData.satuan_opsi) || [];
        let rumusOtomatis = parseJsonSafe(nodeData.rumus_otomatis) || {};
        let stdDinamis    = parseJsonSafe(nodeData.standar_dinamis) || null;
        let children      = Array.isArray(nodeData.children) ? nodeData.children : [];
        let opsiDropdown   = nodeData.opsi_dropdown || '';
        let dropdownCustomVal = (tipeInput === 'dropdown_custom') ? opsiDropdown : '';
        let dateCfgInit = parseDatePickerConfig(tipeInput === 'date' ? opsiDropdown : null);
        let dateUid     = 'dt_' + (id || 'new') + '_' + Math.floor(Math.random() * 100000);
        let dateHasY    = dateCfgInit.date_parts.includes('year');
        let dateHasM    = dateCfgInit.date_parts.includes('month');
        let dateHasD    = dateCfgInit.date_parts.includes('day');
        let dateMFmt    = dateCfgInit.month_format || 'number';
        let stepValue      = nodeData.step_value || 'any';
        let rentangGanda   = nodeData.rentang_ganda || '';
        let targetEvaluasi = nodeData.target_evaluasi || '*';
        let shiftRule      = (nodeData.shift_rule || 'all').toLowerCase();
        let tableIndex     = nodeData.table_index || 1;
        let matrixCfg      = parseJsonSafe(nodeData.matrix_config);
        let isSubMatrix    = !!(matrixCfg && Array.isArray(matrixCfg.columns) && matrixCfg.columns.length > 0);
        let isStartupVert  = !!(window.currentRevision && window.currentRevision.kategori_form === 'startup');
        let showSubMatOpt  = (level === 1 && (isStartupVert || isSubMatrix));
        let showMultiRowOpt = !isStartupVert;

        let mrCellsInit    = Array.isArray(nodeData.multi_row_cells) ? nodeData.multi_row_cells : [];
        let rowMode        = (nodeData.row_mode === 'multi' || nodeData.is_grid_column || mrCellsInit.length > 0) ? 'multi' : 'single';
        let mrLabelMode    = nodeData.multi_row_label_mode || 'left_col';
        let mrHeaderLabel  = (nodeData.multi_row_header_label !== undefined && nodeData.multi_row_header_label !== null) ? nodeData.multi_row_header_label : 'Pos';
        let mrHeaderLevel  = parseInt(nodeData.multi_row_header_level, 10) || 0;
        let tableGridPreset = showMultiRowOpt ? detectTableGridPreset(tableIndex) : null;

        let badgeColors = ['primary', 'success', 'warning text-dark', 'info text-dark', 'danger', 'dark'];
        let badgeColor  = badgeColors[(level - 1) % badgeColors.length];

        let formulaType   = rumusOtomatis.type || '';
        let formulaInCol  = rumusOtomatis.in_col || 'par013';
        let formulaOutCol = rumusOtomatis.out_col || 'par014';

        let hasDynStd     = (stdDinamis && Array.isArray(stdDinamis.options) && stdDinamis.options.length > 0);
        let dynLabelDrop  = hasDynStd ? (stdDinamis.label_dropdown || 'Jenis SM-Chip') : 'Jenis SM-Chip';
        let dynPrefix     = hasDynStd ? (stdDinamis.prefix_text || 'Min: ') : 'Min: ';
        let dynSuffix     = hasDynStd ? (stdDinamis.suffix_text || ' N') : ' N';

        let dbBadgeHtml   = kolomDb ? '<small class="text-primary ms-2">[' + kolomDb + ']</small>' : '';
        let removeBtnHtml = !isRootCard ? '<button type="button" class="btn btn-sm btn-outline-danger btn-remove-subnode" title="Hapus Sub-Parameter Ini"><i class="fas fa-trash-alt"></i> Hapus</button>' : '';
        let isHeaderOnly  = (tipeInput === 'header_only' || (!nodeData.tipe_input && !nodeData.kolom_db && id));

        let cardHtml = `
        <div class="card shadow-sm mb-3 tree-node-card" data-level="${level}" data-id="${id}" data-table-index="${tableIndex}" data-kolom-db="${kolomDb}">
            <div class="card-header py-2 bg-white d-flex justify-content-between align-items-center">
                <div>
                    <span class="badge bg-${badgeColor} me-2">Tingkat ${level}</span>
                    <strong class="node-header-preview">Parameter Baru</strong>
                    ${dbBadgeHtml}
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-success btn-add-subnode">
                        <i class="fas fa-plus"></i> Tambah Sub-Parameter (Tingkat ${level + 1})
                    </button>
                    ${removeBtnHtml}
                </div>
            </div>

            <div class="card-body py-3">
                <div class="row g-2 mb-2 align-items-start">
                    <div class="${level === 1 ? 'col-md-5' : 'col-md-10'} node-name-field-wrap">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-1">
                            <label class="form-label fw-bold small mb-0">Nama Kolom / Parameter (Tingkat ${level}) *</label>
                            <div class="d-flex align-items-center gap-1">
                                <span class="badge bg-info text-dark badge-line-count d-none" style="font-size:10px;"></span>
                                <button type="button" class="btn btn-xs btn-outline-primary py-0 px-1 btn-insert-newline" style="font-size:11px;" title="Tambah baris baru di bawah (sama dengan tombol Enter)">+ Baris</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-1 btn-insert-blankline" style="font-size:11px;" title="Tambah jarak baris kosong (untuk Note / Keterangan bertumpuk)">+ Spasi Baris</button>
                            </div>
                        </div>
                        <textarea rows="1" class="form-control form-control-sm inp-node-name param-multiline-input" style="resize:vertical; overflow:hidden; line-height:1.4;" placeholder="Ketik nama parameter... Tekan Enter untuk membuat teks bertumpuk (multi-baris)" required></textarea>
                    </div>
                    ${level === 1 ? `
                    <div class="col-md-5">
                        <label class="form-label fw-bold small mb-1 text-primary"><i class="fas fa-columns"></i> Mode Kolom &amp; Jadwal Shift (Berlaku ke Sub-Parameter)</label>
                        <select class="form-select form-select-sm sel-node-shift-rule fw-semibold">
                            <option value="all" ${shiftRule === 'all' ? 'selected' : ''}>1 Kolom Penuh — Setiap Shift (Default)</option>
                            <option value="split_abc" ${shiftRule === 'split_abc' ? 'selected' : ''}>Pecah 3 Kolom Shift (A | B | C) — Estafet Harian</option>
                            <option value="shift_a" ${shiftRule === 'shift_a' ? 'selected' : ''}>1 Kolom Penuh — 1x/Hari (Khusus Awal Shift A)</option>
                            <option value="shift_ab" ${shiftRule === 'shift_ab' ? 'selected' : ''}>1 Kolom Penuh — Hanya Shift A &amp; B</option>
                            <option value="shift_bc" ${shiftRule === 'shift_bc' ? 'selected' : ''}>1 Kolom Penuh — Hanya Shift B &amp; C</option>
                        </select>
                    </div>` : `<input type="hidden" class="sel-node-shift-rule" value="${shiftRule}">`}
                    <div class="col-md-2">
                        <label class="form-label fw-bold small mb-1">Urutan</label>
                        <input type="number" class="form-control form-control-sm inp-node-urutan" value="${urutan}">
                    </div>
                </div>

                ${showSubMatOpt ? `
                <div class="p-2 rounded border mb-2" style="background:#f8f5ff; border-color:#c5b3f6 !important;">
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input chk-node-submatrix" type="checkbox" ${isSubMatrix ? 'checked' : ''}>
                        <label class="form-check-label fw-bold small" style="color:#4b2991;">
                            <i class="fas fa-th me-1"></i> Jadikan Blok Sub-Matriks Menyamping (Multi-Kolom — Cth: LD/MS/PD Head A-B, In side/Out side, Box ID + Judge)
                        </label>
                    </div>
                </div>

                <div class="box-submatrix-designer p-3 rounded border mb-2 ${isSubMatrix ? '' : 'd-none'}" style="background:#fbfaff; border-color:#b79ef5 !important;">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2 pb-2 border-bottom">
                        <span class="fw-bold small" style="color:#4b2991;"><i class="fas fa-magic me-1"></i> Template Cepat (1-Klik):</span>
                        <div class="d-flex flex-wrap gap-1">
                            <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 btn-sm-apply-tpl" data-tpl="sl_wb_002">8 Kolom (SL-WB-002: LD/MS1/MS2/PD Head A-B)</button>
                            <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 btn-sm-apply-tpl" data-tpl="wb_6col">6 Kolom (LD/MS/PD 1st-2nd)</button>
                            <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 btn-sm-apply-tpl" data-tpl="wb_3col">3 Kolom (LD/MS/PD)</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2 btn-sm-apply-tpl" data-tpl="ft_2col">2 Kolom (In/Out side)</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2 btn-sm-apply-tpl" data-tpl="bi_2col">2 Kolom (Box ID + J)</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2 btn-sm-apply-tpl" data-tpl="periodical_2col">2 Kolom (Date + J)</button>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small mb-1">Judul Kolom Standard di Baris Header Matriks (Opsional)</label>
                            <input type="text" class="form-control form-control-sm inp-sm-std-header" placeholder="Cth: LD / MS / PD atau Holder" value="${smEscAttr(isSubMatrix ? (matrixCfg.std_header || '') : '')}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small mb-1">Catatan Bawah Blok / Keterangan Referensi (Opsional)</label>
                            <input type="text" class="form-control form-control-sm inp-sm-note" placeholder="Cth: Lihat Note dibawah." value="${smEscAttr(standarNilai)}">
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-bold small mb-0 text-dark"><i class="fas fa-columns text-primary"></i> 1. Daftar Kolom Menyamping (1 atau 2 Tingkat):</label>
                            <button type="button" class="btn btn-xs btn-primary py-0 px-2 btn-sm-add-col"><i class="fas fa-plus"></i> Tambah Kolom</button>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered bg-white align-middle mb-0">
                                <thead class="table-light small">
                                    <tr>
                                        <th width="25%">Grup Induk (Opsional)</th>
                                        <th width="27%">Label Sub-Kolom <span class="text-danger">*</span></th>
                                        <th width="32%">Tipe Input</th>
                                        <th width="8%" class="text-center">Wajib</th>
                                        <th width="8%" class="text-center">Hapus</th>
                                    </tr>
                                </thead>
                                <tbody class="tbody-sm-cols"></tbody>
                            </table>
                        </div>
                    </div>

                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-bold small mb-0 text-dark"><i class="fas fa-list text-success"></i> 2. Daftar Baris Sub-Item (Otomatis Dapat Kode parXXX Unlimited):</label>
                            <button type="button" class="btn btn-xs btn-success py-0 px-2 btn-sm-add-row"><i class="fas fa-plus"></i> Tambah Baris</button>
                        </div>
                        <div class="sm-rows-container"></div>
                    </div>
                </div>` : ''}

                <div class="node-parent-settings p-2 rounded bg-light border mb-2 d-none">
                    <div class="d-flex flex-wrap gap-4 align-items-center">
                        <div class="form-check">
                            <input class="form-check-input chk-node-exclusive" type="checkbox" ${isExclusive ? 'checked' : ''}>
                            <label class="form-check-label fw-semibold small text-dark">
                                Hanya boleh diisi <u>salah satu</u> sub-parameter di bawahnya (Yang lain otomatis Gray Out)
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input chk-node-dynstd" type="checkbox" ${hasDynStd ? 'checked' : ''}>
                            <label class="form-check-label fw-semibold small text-dark">
                                Gunakan Dropdown Penentu Standar Minimum (Seperti Jenis SM-Chip -> Min: - N)
                            </label>
                        </div>
                    </div>

                    <div class="box-dynstd-config mt-2 p-2 bg-white border border-warning rounded ${hasDynStd ? '' : 'd-none'}">
                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold mb-1">Judul Dropdown di Atas Tabel</label>
                                <input type="text" class="form-control form-control-sm inp-dynstd-title" value="${dynLabelDrop}" placeholder="Contoh: Jenis SM-Chip">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold mb-1">Teks Awalan</label>
                                <input type="text" class="form-control form-control-sm inp-dynstd-prefix" value="${dynPrefix}" placeholder="Min: ">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold mb-1">Satuan Akhiran</label>
                                <input type="text" class="form-control form-control-sm inp-dynstd-suffix" value="${dynSuffix}" placeholder=" N">
                            </div>
                        </div>
                        <label class="form-label small fw-bold mb-1">Daftar Pilihan Dropdown & Nilai Batas Minimumnya:</label>
                        <div class="dynstd-rows-container"></div>
                        <button type="button" class="btn btn-xs btn-outline-warning text-dark mt-1 btn-add-dynstd-row">
                            <i class="fas fa-plus"></i> Tambah Pilihan Standar
                        </button>
                    </div>
                </div>

                <div class="node-leaf-settings p-3 rounded bg-light border">
                    ${showMultiRowOpt ? `
                    <div class="p-2 mb-2 rounded border box-rowmode-bar ${isHeaderOnly ? 'd-none' : ''}" style="background:#f5f0ff; border-color:#c9b8f5 !important;">
                        <div class="row g-2 align-items-center">
                            <div class="col-md-5">
                                <label class="form-label fw-bold small mb-1" style="color:#4b2991;">
                                    <i class="fas fa-layer-group me-1"></i> Pola Baris Kolom Ini
                                </label>
                                <select class="form-select form-select-sm sel-node-row-mode fw-semibold">
                                    <option value="single" ${rowMode !== 'multi' ? 'selected' : ''}>1 Baris Biasa (Standar — 1 sel per transaksi)</option>
                                    <option value="multi" ${rowMode === 'multi' ? 'selected' : ''}>Multi-Baris / Matriks (Ala Foregoing: 1./2., X/Y/r/s, Visual Insp/Peel Test)</option>
                                </select>
                            </div>
                            <div class="col-md-7">
                                <div class="small text-muted" style="line-height:1.35;">
                                    Pilih <b>Multi-Baris</b> jika kolom ini bertingkat beberapa baris dalam 1 transaksi (bisa dicampur dengan kolom 1-baris biasa di tabel yang sama — tinggi baris otomatis sejajar!).
                                </div>
                            </div>
                        </div>

                        <div class="box-multirow-config mt-2 pt-2 border-top ${rowMode === 'multi' ? '' : 'd-none'}" style="border-color:#d8ccf7 !important;">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-2">
                                <div class="small fw-bold" style="color:#4b2991;"><i class="fas fa-bolt me-1"></i> Preset Cepat:</div>
                                <div class="d-flex flex-wrap gap-1">
                                    ${tableGridPreset ? `<button type="button" class="btn btn-xs btn-success py-0 px-2 btn-mr-apply-table-preset" title="Samakan persis dengan pola baris kolom Multi-Baris yang sudah ada di tabel ini"><i class="fas fa-copy me-1"></i>Ikuti Tabel Ini (${smEscAttr(tableGridPreset.rows.join(', '))})</button>` : ''}
                                    <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 btn-mr-apply-preset" data-preset="num_12">1., 2. (Inline)</button>
                                    <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 btn-mr-apply-preset" data-preset="num_34">3., 4. (Inline)</button>
                                    <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 btn-mr-apply-preset" data-preset="vis_peel">Visual Insp / Peel Test</button>
                                    <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 btn-mr-apply-preset" data-preset="xyrs_inline">X., Y., r., s. (Inline)</button>
                                    <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2 btn-mr-apply-preset" data-preset="xyzq_left">X, Y, Z, θ (Label Kiri)</button>
                                    <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2 btn-mr-apply-preset" data-preset="sample_12">Sample 1, 2 (Label Kiri)</button>
                                </div>
                            </div>

                            <div class="row g-2 mb-2">
                                <div class="col-md-5">
                                    <label class="form-label fw-bold small mb-1">Posisi Label Baris</label>
                                    <select class="form-select form-select-sm sel-mr-label-mode">
                                        <option value="inline" ${mrLabelMode === 'inline' ? 'selected' : ''}>Di Dalam Sel / Inline (Cth: 1. / 2., X. / Y. / r. / s.) — Tanpa kolom ekstra</option>
                                        <option value="left_col" ${mrLabelMode !== 'inline' ? 'selected' : ''}>Kolom Label Kiri Terpisah (Cth: Sample, Pos, Axis)</option>
                                    </select>
                                </div>
                                <div class="col-md-4 wrap-mr-header-label ${mrLabelMode === 'inline' ? 'd-none' : ''}">
                                    <label class="form-label fw-bold small mb-1">Judul Kolom Label Kiri</label>
                                    <input type="text" class="form-control form-control-sm inp-mr-header-label" placeholder="Cth: Pos, Sample, Check" value="${smEscAttr(mrHeaderLabel)}">
                                </div>
                                <div class="col-md-3 wrap-mr-header-label ${mrLabelMode === 'inline' ? 'd-none' : ''}">
                                    <label class="form-label fw-bold small mb-1">Tingkat Header Label</label>
                                    <select class="form-select form-select-sm sel-mr-header-level">
                                        <option value="0" ${mrHeaderLevel === 0 ? 'selected' : ''}>Tingkat 1 (Luar)</option>
                                        <option value="1" ${mrHeaderLevel === 1 ? 'selected' : ''}>Tingkat 2 (Dalam Induk 1)</option>
                                        <option value="2" ${mrHeaderLevel === 2 ? 'selected' : ''}>Tingkat 3 (Dalam Sub-Grup)</option>
                                    </select>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <div class="small fw-bold text-dark"><i class="fas fa-list-ol text-primary me-1"></i> Daftar Sub-Baris &amp; Kode Kolom DB (Kosongkan kode agar Auto parXXX):</div>
                                <button type="button" class="btn btn-xs btn-primary py-0 px-2 btn-mr-add-row"><i class="fas fa-plus"></i> Tambah Baris</button>
                            </div>
                            <div class="mr-rows-container"></div>
                        </div>
                    </div>` : ''}

                    <div class="row g-2 align-items-center mb-2">
                        <div class="col-md-4">
                            <label class="form-label fw-bold small mb-1">Bentuk Isian Operator</label>
                            <select class="form-select form-select-sm sel-node-tipe">
                                <option value="number" ${tipeInput === 'number' ? 'selected' : ''}>Angka (Ukuran / Qty / Tekanan)</option>
                                <option value="dropdown_ok_ng" ${tipeInput === 'dropdown_ok_ng' ? 'selected' : ''}>Pilihan OK / NG (Dropdown)</option>
                                <option value="dropdown_custom" ${tipeInput === 'dropdown_custom' ? 'selected' : ''}>Pilihan Dropdown Khusus (Custom Options)</option>
                                <option value="auto_judgment" ${tipeInput === 'auto_judgment' ? 'selected' : ''}>Judgment Otomatis (✔ OK / ✖ NG)</option>
                                <option value="time" ${tipeInput === 'time' ? 'selected' : ''}>Waktu (Jam:Menit)</option>
                                <option value="date" ${tipeInput === 'date' ? 'selected' : ''}>Tanggal (Date Picker)</option>
                                <option value="text" ${tipeInput === 'text' ? 'selected' : ''}>Teks Bebas (1 Baris)</option>
                                <option value="textarea" ${tipeInput === 'textarea' ? 'selected' : ''}>Catatan Panjang (Kotak Besar)</option>
                                <option value="header_only" ${isHeaderOnly ? 'selected' : ''}>Hanya Teks Statis / Label (Tanpa Input)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small mb-1">Isi Teks Statis / Keterangan Standar</label>
                            <textarea rows="1" class="form-control form-control-sm inp-node-standar param-multiline-input" style="resize:vertical; overflow:hidden; line-height:1.4;" placeholder="Contoh: 7 ~ 10V / Measure Voltage (Enter untuk multi-baris)"></textarea>
                        </div>
                        <div class="col-md-2 wrap-single-kolomdb">
                            <label class="form-label fw-bold small mb-1" title="Kosongkan agar sistem memilih slot parXXX kosong secara otomatis">Kode Kolom DB</label>
                            <input type="text" class="form-control form-control-sm font-monospace inp-node-kolomdb ${rowMode === 'multi' ? 'd-none' : ''}" placeholder="Auto (parXXX)" value="${kolomDb}">
                            <div class="small text-muted fst-italic mr-kolomdb-hint ${rowMode === 'multi' ? '' : 'd-none'}" style="font-size:11px;">Diatur per baris di atas</div>
                        </div>
                        <div class="col-md-2 pt-2">
                            <div class="form-check mb-1">
                                <input class="form-check-input chk-node-required" type="checkbox" ${(!isReadonly && !isHeaderOnly && isRequired) ? 'checked' : ''} ${(isReadonly || isHeaderOnly) ? 'disabled' : ''}>
                                <label class="form-check-label fw-bold small text-danger">
                                    Wajib Diisi (*)
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input chk-node-readonly" type="checkbox" ${isReadonly ? 'checked' : ''}>
                                <label class="form-check-label fw-bold small text-secondary">
                                    Read-Only
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="box-number-extra mt-2 pt-2 border-top ${tipeInput === 'number' ? '' : 'd-none'}">
                        <div class="row g-2 mb-2">
                            <div class="col-md-3">
                                <label class="form-label small fw-bold mb-1">Batas Minimum (Min)</label>
                                <input type="number" step="any" class="form-control form-control-sm inp-node-min" placeholder="Bebas" value="${batasMin}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold mb-1">Batas Maksimum (Max)</label>
                                <input type="number" step="any" class="form-control form-control-sm inp-node-max" placeholder="Bebas" value="${batasMax}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold mb-1 text-primary"><i class="fas fa-calculator"></i> Hitung Otomatis (NG / Yield %)</label>
                                <select class="form-select form-select-sm sel-node-formula">
                                    <option value="" ${formulaType === '' ? 'selected' : ''}>-- Tidak Ada (Input Angka Manual) --</option>
                                    <option value="ng" ${formulaType === 'ng' ? 'selected' : ''}>Hitung NG Otomatis (In dikurangi Out)</option>
                                    <option value="yield" ${formulaType === 'yield' ? 'selected' : ''}>Hitung Yield % Otomatis ((Out / In) x 100)</option>
                                </select>
                            </div>
                        </div>

                        <div class="row g-2 mb-2">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold mb-1">Presisi Desimal (Step)</label>
                                <select class="form-select form-select-sm inp-node-step">
                                    <option value="any" ${stepValue === 'any' ? 'selected' : ''}>Bebas (any)</option>
                                    <option value="1" ${stepValue === '1' ? 'selected' : ''}>Bilangan Bulat (1)</option>
                                    <option value="0.1" ${stepValue === '0.1' ? 'selected' : ''}>1 Desimal (0.1)</option>
                                    <option value="0.01" ${stepValue === '0.01' ? 'selected' : ''}>2 Desimal (0.01)</option>
                                    <option value="0.001" ${stepValue === '0.001' ? 'selected' : ''}>3 Desimal (0.001)</option>
                                    <option value="0.0001" ${stepValue === '0.0001' ? 'selected' : ''}>4 Desimal (0.0001)</option>
                                    <option value="0.00000001" ${stepValue === '0.00000001' ? 'selected' : ''}>8 Desimal (0.00000001)</option>
                                </select>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-bold mb-1">Rentang Ganda (Dual Range / Toleransi Pecah)</label>
                                <input type="text" class="form-control form-control-sm inp-node-rentang-ganda" placeholder="Contoh: 40,60,25,45 (Min1, Max1, Min2, Max2)" value="${rentangGanda}">
                                <small class="text-muted" style="font-size:10px;">Jika diisi, validasi akan memanggil changeRange2 jika nilai di luar kedua rentang.</small>
                            </div>
                        </div>

                        <div class="row g-2 mb-2 p-2 bg-white border border-primary rounded box-formula-cols ${formulaType !== '' ? '' : 'd-none'}">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold mb-1">Kolom Acuan "In" (Input):</label>
                                <input type="text" class="form-control form-control-sm inp-formula-in" value="${formulaInCol}" placeholder="Contoh: par013">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold mb-1">Kolom Acuan "Out" (Output):</label>
                                <input type="text" class="form-control form-control-sm inp-formula-out" value="${formulaOutCol}" placeholder="Contoh: par014">
                            </div>
                        </div>

                        <div class="mt-2 p-2 bg-white border rounded">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small fw-bold text-dark">
                                    <i class="fas fa-ruler-combined text-success"></i> Dropdown Satuan Angka (Opsional - Tampil Menyatu di History)
                                </span>
                                <button type="button" class="btn btn-xs btn-outline-success py-0 px-2 btn-add-unit-row">
                                    <i class="fas fa-plus"></i> Tambah Satuan
                                </button>
                            </div>
                            <div class="unit-rows-container"></div>
                        </div>
                    </div>

                    <!-- BOX KHUSUS DROPDOWN CUSTOM -->
                    <div class="box-dropdown-custom-extra mt-2 pt-2 border-top ${tipeInput === 'dropdown_custom' ? '' : 'd-none'}">
                        <label class="form-label small fw-bold mb-1">Daftar Pilihan Dropdown (Pisahkan dengan tanda koma):</label>
                        <input type="text" class="form-control form-control-sm inp-node-dropdown-opsi" placeholder="Contoh: ✔ (OK), ✖ (NG), - atau V = GOOD, A = Adjust, CP = Change Part, WP = Waiting Part" value="${smEscAttr(dropdownCustomVal)}">
                        <small class="text-muted">Operator hanya dapat memilih dari opsi-opsi yang Anda daftarkan di sini.</small>
                    </div>

                    <!-- BOX KHUSUS PENGATURAN DATE PICKER (YEAR / MONTH / DATE + FORMAT BULAN) -->
                    <div class="box-date-extra mt-2 pt-2 border-top ${tipeInput === 'date' ? '' : 'd-none'}">
                        <div class="p-2 bg-white border border-info rounded">
                            <div class="row g-2 align-items-center">
                                <div class="col-md-6">
                                    <div class="small fw-bold text-primary mb-1"><i class="fas fa-calendar-alt me-1"></i> Bagian Tanggal yang Ditampilkan (Pilih minimal 1):</div>
                                    <div class="d-flex flex-wrap gap-3">
                                        <div class="form-check mb-0">
                                            <input class="form-check-input chk-date-part chk-date-part-year" type="checkbox" id="${dateUid}_y" value="year" ${dateHasY ? 'checked' : ''}>
                                            <label class="form-check-label small fw-semibold" for="${dateUid}_y">Year (Tahun)</label>
                                        </div>
                                        <div class="form-check mb-0">
                                            <input class="form-check-input chk-date-part chk-date-part-month" type="checkbox" id="${dateUid}_m" value="month" ${dateHasM ? 'checked' : ''}>
                                            <label class="form-check-label small fw-semibold" for="${dateUid}_m">Month (Bulan)</label>
                                        </div>
                                        <div class="form-check mb-0">
                                            <input class="form-check-input chk-date-part chk-date-part-day" type="checkbox" id="${dateUid}_d" value="day" ${dateHasD ? 'checked' : ''}>
                                            <label class="form-check-label small fw-semibold" for="${dateUid}_d">Date (Tgl 01–31)</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 box-date-month-format ${dateHasM ? '' : 'd-none'}">
                                    <label class="form-label small fw-bold mb-1" for="${dateUid}_mfmt">Format Output Bulan (Month):</label>
                                    <select class="form-select form-select-sm sel-date-month-format" id="${dateUid}_mfmt">
                                        <option value="number" ${dateMFmt === 'number' ? 'selected' : ''}>Angka (01, 02, ..., 12)</option>
                                        <option value="short_en" ${dateMFmt === 'short_en' ? 'selected' : ''}>Nama Singkat Inggris (Jan, Feb, ..., Dec)</option>
                                        <option value="long_en" ${dateMFmt === 'long_en' ? 'selected' : ''}>Nama Lengkap Inggris (January, February, ..., December)</option>
                                        <option value="short_id" ${dateMFmt === 'short_id' ? 'selected' : ''}>Nama Singkat Indonesia (Jan, Feb, ..., Des)</option>
                                        <option value="long_id" ${dateMFmt === 'long_id' ? 'selected' : ''}>Nama Lengkap Indonesia (Januari, Februari, ..., Desember)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="small text-muted mt-2 pt-1 border-top d-flex justify-content-between align-items-center flex-wrap gap-1">
                                <span>Contoh output tersimpan ke History / Excel: <code class="fw-bold text-primary lbl-date-preview-sample">-</code></span>
                                <span class="text-secondary" style="font-size:11px;">Tip: Centang <b>Year + Month</b> untuk kolom <i>Year &amp; Month</i>, atau <b>Date</b> saja untuk kolom tanggal 01–31.</span>
                            </div>
                        </div>
                    </div>

                    <!-- BOX KHUSUS AUTO JUDGMENT -->
                    <div class="box-auto-judgment-extra mt-2 pt-2 border-top ${tipeInput === 'auto_judgment' ? '' : 'd-none'}">
                        <div class="alert alert-warning py-1 px-2 mb-2 small">
                            <i class="fas fa-magic"></i> Kolom ini otomatis menentukan kelulusan: Jika ada parameter yang merah/NG maka otomatis <b>✖ (NG)</b>, jika semua parameter terisi sesuai standar maka otomatis <b>✔ (OK)</b>.
                        </div>
                        <label class="form-label small fw-bold mb-1">Cakupan Target Parameter Yang Dievaluasi:</label>
                        <div class="d-flex gap-2 align-items-center mb-2">
                            <select class="form-select form-select-sm sel-node-eval-mode">
                                <option value="*" ${(targetEvaluasi === '*' || !targetEvaluasi) ? 'selected' : ''}>Semua Parameter Input pada Form Ini (Otomatis — Default)</option>
                                <option value="custom" ${(targetEvaluasi && targetEvaluasi !== '*') ? 'selected' : ''}>Pilih Parameter Tertentu Saja (Checklist)...</option>
                            </select>
                            <button type="button" class="btn btn-sm btn-outline-primary text-nowrap btn-eval-set-all" title="Gunakan semua parameter di form ini">
                                <i class="fas fa-globe"></i> Semua Parameter
                            </button>
                        </div>
                        <input type="hidden" class="inp-node-target-eval" value="${targetEvaluasi || '*'}">

                        <div class="box-eval-custom-picker p-2 bg-white border rounded ${(targetEvaluasi && targetEvaluasi !== '*') ? '' : 'd-none'}">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-2 pb-1 border-bottom">
                                <span class="badge bg-primary lbl-eval-selected-count">0 parameter dipilih</span>
                                <div class="d-flex gap-1">
                                    <button type="button" class="btn btn-xs btn-outline-success py-0 px-2 btn-eval-check-all">
                                        <i class="fas fa-check-double"></i> Centang Semua
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2 btn-eval-uncheck-all">
                                        <i class="fas fa-eraser"></i> Reset Pilihan
                                    </button>
                                </div>
                            </div>
                            <div class="eval-checklist-container small" style="max-height: 180px; overflow-y: auto;"></div>
                        </div>
                    </div>
                </div>

                <div class="node-children-container mt-3 d-none"></div>
            </div>
        </div>`;

        let card = $(cardHtml);

        // Isi nilai nama & standar via .val() agar aman untuk karakter kutip dan teks bertumpuk (\n)
        let inpNameEl = card.find('.inp-node-name').first();
        let inpStdEl  = card.find('.inp-node-standar').first();
        inpNameEl.val(namaParam);
        inpStdEl.val(standarNilai);
        card.children('.card-header').find('.node-header-preview').text(formatNodePreviewLabel(namaParam));
        autoResizeParamTextarea(inpNameEl[0]);
        autoResizeParamTextarea(inpStdEl[0]);
        updateDateExtraPreview(card.find('.box-date-extra').first());

        // Isi daftar parameter untuk fitur Target Evaluasi Auto-Judgment
        let evalBox = card.find('.box-auto-judgment-extra').first();
        let evalChecklist = evalBox.find('.eval-checklist-container').first();
        let availTargets = getEvaluatableLeafOptions(id);
        let preSelectedCols = (targetEvaluasi && targetEvaluasi !== '*')
            ? targetEvaluasi.split(',').map(function(s) { return s.trim().toLowerCase(); }).filter(Boolean)
            : [];

        if (availTargets.length === 0) {
            evalChecklist.html('<div class="text-muted fst-italic py-1">Belum ada parameter lain yang tersimpan di revisi ini. Mode "Semua Parameter" akan otomatis mengevaluasi semua parameter nantinya.</div>');
        } else {
            availTargets.forEach(function(item, idx) {
                let chkId = 'chk_eval_' + (id || 'new') + '_' + idx + '_' + Math.floor(Math.random() * 10000);
                let isChecked = preSelectedCols.includes(item.col) ? 'checked' : '';
                evalChecklist.append(
                    '<div class="eval-checklist-item">' +
                    '<input class="form-check-input chk-eval-col-item" type="checkbox" id="' + chkId + '" value="' + item.col + '" ' + isChecked + '>' +
                    '<label class="eval-check-label" for="' + chkId + '">' +
                    '<div class="eval-item-title">' + $('<div>').text(item.label).html() + '</div>' +
                    '<code class="eval-item-code">[' + item.col + ']</code>' +
                    '</label></div>'
                );
            });
        }
        syncEvalTargetBox(evalBox);

        let unitContainer = card.find('.unit-rows-container').first();
        if (Array.isArray(satuanOpsi) && satuanOpsi.length > 0) {
            satuanOpsi.forEach(function(u) {
                unitContainer.append(createUnitRowHtml(u.unit || '', u.min, u.max));
            });
        }

        let dynContainer = card.find('.dynstd-rows-container').first();
        if (hasDynStd) {
            stdDinamis.options.forEach(function(opt) {
                dynContainer.append(createDynamicStdRowHtml(opt.label || '', opt.value || '', opt.min));
            });
        } else {
            dynContainer.append(createDynamicStdRowHtml('350 um', '350', 2.8));
            dynContainer.append(createDynamicStdRowHtml('450 um', '450', 3.6));
            dynContainer.append(createDynamicStdRowHtml('850 um', '850', 8.7));
        }

        let mrRowsCont = card.find('.mr-rows-container').first();
        if (mrRowsCont.length > 0) {
            if (mrCellsInit.length > 0) {
                mrCellsInit.forEach(function(rc) {
                    mrRowsCont.append(createMrRowHtml(rc));
                });
            } else {
                mrRowsCont.append(createMrRowHtml({ label: '1.', kolom_db: '' }));
                mrRowsCont.append(createMrRowHtml({ label: '2.', kolom_db: '' }));
            }
            if (tableGridPreset) {
                card.find('.btn-mr-apply-table-preset').first().data('tablePreset', tableGridPreset);
            }
        }

        let childrenContainer = card.find('.node-children-container').first();
        if (isSubMatrix) {
            let smBox = card.find('.box-submatrix-designer').first();
            let colTbody = smBox.find('.tbody-sm-cols').first();
            matrixCfg.columns.forEach(function(col, idx) {
                colTbody.append(createSmColRowHtml(col, idx));
            });
            let smRowsCont = smBox.find('.sm-rows-container').first();
            let colsNow = readSmColumnsFromBox(smBox);
            if (children.length > 0) {
                children.forEach(function(rObj) {
                    smRowsCont.append(createSmDataRowHtml(rObj, colsNow));
                });
            } else {
                smRowsCont.append(createSmDataRowHtml({ nama_parameter: 'Baris 1' }, colsNow));
            }
        } else {
            if (showSubMatOpt) {
                // Siapkan default 2 kolom & 2 baris bila nanti admin menyalakan toggle Sub-Matriks
                let smBox = card.find('.box-submatrix-designer').first();
                smBox.find('.tbody-sm-cols').append(createSmColRowHtml({ key: 'c1', group: '', label: 'Kolom 1', tipe_input: 'number' }, 0));
                smBox.find('.tbody-sm-cols').append(createSmColRowHtml({ key: 'c2', group: '', label: 'Kolom 2', tipe_input: 'number' }, 1));
                let initCols = readSmColumnsFromBox(smBox);
                smBox.find('.sm-rows-container').append(createSmDataRowHtml({ nama_parameter: 'Baris 1' }, initCols));
            }
            if (children.length > 0) {
                children.forEach(function(ch) {
                    childrenContainer.append(createNodeCard(ch, level + 1, false));
                });
            }
        }

        syncCardMode(card);
        return card;
    }

    function syncCardMode(card) {
        let body              = card.children('.card-body');
        let childrenContainer = body.children('.node-children-container');
        let parentSettings    = body.children('.node-parent-settings');
        let leafSettings      = body.children('.node-leaf-settings');
        let smChk             = body.find('.chk-node-submatrix').first();
        let smBox             = body.children('.box-submatrix-designer');
        let addSubBtn         = card.children('.card-header').find('.btn-add-subnode').first();
        let isSubMat          = smChk.length > 0 && smChk.is(':checked');

        if (isSubMat) {
            smBox.removeClass('d-none');
            childrenContainer.addClass('d-none');
            parentSettings.addClass('d-none');
            leafSettings.addClass('d-none');
            addSubBtn.addClass('d-none');
            let shiftSel = body.find('.sel-node-shift-rule').first();
            if (shiftSel.val() === 'split_abc') {
                shiftSel.val('all');
            }
            return;
        }

        smBox.addClass('d-none');
        addSubBtn.removeClass('d-none');
        let childCount = childrenContainer.children('.tree-node-card').length;

        if (childCount > 0) {
            childrenContainer.removeClass('d-none');
            parentSettings.removeClass('d-none');
            leafSettings.addClass('d-none');
        } else {
            childrenContainer.addClass('d-none');
            parentSettings.addClass('d-none');
            leafSettings.removeClass('d-none');
        }
    }

    // Event handlers untuk Mode Multi-Baris Per-Parameter
    $(document).on('change', '.sel-node-row-mode', function() {
        let leaf = $(this).closest('.node-leaf-settings');
        let isMulti = ($(this).val() === 'multi');
        leaf.find('.box-multirow-config').first().toggleClass('d-none', !isMulti);
        leaf.find('.inp-node-kolomdb').first().toggleClass('d-none', isMulti);
        leaf.find('.mr-kolomdb-hint').first().toggleClass('d-none', !isMulti);
    });

    $(document).on('change', '.sel-mr-label-mode', function() {
        let mrBox = $(this).closest('.box-multirow-config');
        let isInline = ($(this).val() === 'inline');
        mrBox.find('.wrap-mr-header-label').first().toggleClass('d-none', isInline);
    });

    $(document).on('click', '.btn-mr-apply-preset', function() {
        let key = $(this).data('preset');
        let preset = MR_QUICK_PRESETS[key];
        if (!preset) return;
        applyMrPresetToBox($(this).closest('.box-multirow-config'), preset);
    });

    $(document).on('click', '.btn-mr-apply-table-preset', function() {
        let preset = $(this).data('tablePreset');
        if (!preset) return;
        applyMrPresetToBox($(this).closest('.box-multirow-config'), preset);
    });

    $(document).on('click', '.btn-mr-add-row', function() {
        let mrBox = $(this).closest('.box-multirow-config');
        let cont = mrBox.find('.mr-rows-container').first();
        let nextNum = cont.find('.mr-row-item').length + 1;
        cont.append(createMrRowHtml({ id: '', label: nextNum + '.', kolom_db: '' }));
    });

    $(document).on('click', '.btn-mr-del-row', function() {
        let cont = $(this).closest('.mr-rows-container');
        if (cont.find('.mr-row-item').length <= 1) {
            alert('Minimal harus ada 1 baris pada mode Multi-Baris.');
            return;
        }
        $(this).closest('.mr-row-item').remove();
    });

    // Event handlers untuk Sub-Matriks Designer
    $(document).on('change', '.chk-node-submatrix', function() {
        let card = $(this).closest('.tree-node-card');
        syncCardMode(card);
        card.find('.param-multiline-input').each(function() {
            autoResizeParamTextarea(this);
        });
    });

    $(document).on('click', '.btn-sm-apply-tpl', function() {
        let tplKey = $(this).data('tpl');
        let tpl = SM_QUICK_TEMPLATES[tplKey];
        if (!tpl) return;
        let smBox = $(this).closest('.box-submatrix-designer');
        smBox.find('.inp-sm-std-header').val(tpl.std_header || '');
        let tbody = smBox.find('.tbody-sm-cols').empty();
        tpl.columns.forEach(function(col, idx) {
            tbody.append(createSmColRowHtml(col, idx));
        });
        let colsNow = readSmColumnsFromBox(smBox);
        let rCont = smBox.find('.sm-rows-container').empty();
        tpl.rows.forEach(function(rObj) {
            rCont.append(createSmDataRowHtml(rObj, colsNow));
        });
    });

    $(document).on('click', '.btn-sm-add-col', function() {
        let smBox = $(this).closest('.box-submatrix-designer');
        let tbody = smBox.find('.tbody-sm-cols');
        let maxN = 0;
        tbody.find('tr.sm-col-row').each(function() {
            let m = String($(this).attr('data-col-key') || '').match(/^c(\d+)$/);
            if (m && parseInt(m[1]) > maxN) maxN = parseInt(m[1]);
        });
        let nextKey = 'c' + (maxN + 1);
        tbody.append(createSmColRowHtml({ key: nextKey, group: '', label: 'Col ' + (maxN + 1), tipe_input: 'number' }, maxN));
        syncAllSmRowCells(smBox);
    });

    $(document).on('click', '.btn-sm-del-col', function() {
        let smBox = $(this).closest('.box-submatrix-designer');
        if (smBox.find('.tbody-sm-cols tr.sm-col-row').length <= 1) {
            alert('Minimal harus ada 1 kolom menyamping.');
            return;
        }
        $(this).closest('tr.sm-col-row').remove();
        syncAllSmRowCells(smBox);
    });

    $(document).on('change input', '.inp-sm-col-group, .inp-sm-col-label, .sel-sm-col-tipe', function() {
        let tr = $(this).closest('tr.sm-col-row');
        if ($(this).hasClass('sel-sm-col-tipe')) {
            tr.find('.inp-sm-col-opsi').toggleClass('d-none', $(this).val() !== 'dropdown_custom');
        }
        syncAllSmRowCells($(this).closest('.box-submatrix-designer'));
    });

    $(document).on('click', '.btn-sm-add-row', function() {
        let smBox = $(this).closest('.box-submatrix-designer');
        let colsNow = readSmColumnsFromBox(smBox);
        let nextIdx = smBox.find('.sm-rows-container .sm-data-row').length + 1;
        smBox.find('.sm-rows-container').append(createSmDataRowHtml({ nama_parameter: 'Baris ' + nextIdx }, colsNow));
    });

    $(document).on('click', '.btn-sm-del-row', function() {
        let smBox = $(this).closest('.box-submatrix-designer');
        if (smBox.find('.sm-rows-container .sm-data-row').length <= 1) {
            alert('Minimal harus ada 1 baris sub-item.');
            return;
        }
        $(this).closest('.sm-data-row').remove();
    });

    $(document).on('click', '.btn-sm-toggle-cells', function() {
        $(this).closest('.sm-data-row').find('.sm-row-cells-panel').toggleClass('d-none');
    });

    $(document).on('click', '.btn-sm-copy-minmax', function() {
        let panel = $(this).closest('.sm-row-cells-panel');
        let firstNum = panel.find('.sm-cell-cfg-row').filter(function() {
            return !$(this).find('.inp-sm-cell-min').prop('disabled');
        }).first();
        if (firstNum.length === 0) return;
        let minV = firstNum.find('.inp-sm-cell-min').val();
        let maxV = firstNum.find('.inp-sm-cell-max').val();
        let rgV  = firstNum.find('.inp-sm-cell-rg').val();
        panel.find('.sm-cell-cfg-row').each(function() {
            if (!$(this).find('.inp-sm-cell-min').prop('disabled')) {
                $(this).find('.inp-sm-cell-min').val(minV);
                $(this).find('.inp-sm-cell-max').val(maxV);
                $(this).find('.inp-sm-cell-rg').val(rgV);
            }
        });
    });

    $(document).on('input', '.param-multiline-input', function() {
        autoResizeParamTextarea(this);
    });

    $(document).on('input', '.inp-node-name', function() {
        let val = $(this).val();
        $(this).closest('.tree-node-card').children('.card-header').find('.node-header-preview').text(formatNodePreviewLabel(val));
    });

    $(document).on('click', '.btn-insert-newline', function() {
        let ta = $(this).closest('.node-name-field-wrap').find('.inp-node-name').first()[0];
        insertTextAtCursor(ta, '\n');
    });

    $(document).on('click', '.btn-insert-blankline', function() {
        let ta = $(this).closest('.node-name-field-wrap').find('.inp-node-name').first()[0];
        insertTextAtCursor(ta, '\n\n');
    });

    $('#modalForm').on('shown.bs.modal', function() {
        $(this).find('.param-multiline-input').each(function() {
            autoResizeParamTextarea(this);
        });
    });

    function parseDatePickerConfig(raw) {
        let def = { date_parts: ['year', 'month', 'day'], month_format: 'number' };
        if (!raw) return def;
        let obj = (typeof raw === 'string') ? parseJsonSafe(raw) : raw;
        if (!obj || !Array.isArray(obj.date_parts) || obj.date_parts.length === 0) return def;
        let validParts = ['year', 'month', 'day'].filter(function(p) { return obj.date_parts.indexOf(p) !== -1; });
        if (validParts.length === 0) validParts = ['year', 'month', 'day'];
        let validFmts = ['number', 'short_en', 'long_en', 'short_id', 'long_id'];
        let mFmt = validFmts.indexOf(obj.month_format) !== -1 ? obj.month_format : 'number';
        return { date_parts: validParts, month_format: mFmt };
    }

    function formatDatePickerPreviewSample(parts, monthFmt) {
        let now = new Date();
        let y   = String(now.getFullYear());
        let m   = now.getMonth() + 1;
        let d   = String(now.getDate()).padStart(2, '0');
        let maps = {
            short_en: ['', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
            long_en:  ['', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
            short_id: ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
            long_id:  ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember']
        };
        let mStr = (monthFmt !== 'number' && maps[monthFmt]) ? maps[monthFmt][m] : String(m).padStart(2, '0');
        let hasY = parts.indexOf('year') !== -1;
        let hasM = parts.indexOf('month') !== -1;
        let hasD = parts.indexOf('day') !== -1;

        if (hasY && hasM && hasD) return (monthFmt === 'number') ? (y + '-' + mStr + '-' + d) : (d + ' ' + mStr + ' ' + y);
        if (hasY && hasM)         return (monthFmt === 'number') ? (y + '-' + mStr) : (mStr + ' ' + y);
        if (hasM && hasD)         return (monthFmt === 'number') ? (mStr + '-' + d) : (d + ' ' + mStr);
        if (hasY && hasD)         return y + '-' + d;
        if (hasY)                 return y;
        if (hasM)                 return mStr;
        if (hasD)                 return d;
        return '-';
    }

    function updateDateExtraPreview(dateBox) {
        if (!dateBox || dateBox.length === 0) return;
        let parts = [];
        if (dateBox.find('.chk-date-part-year').is(':checked'))  parts.push('year');
        if (dateBox.find('.chk-date-part-month').is(':checked')) parts.push('month');
        if (dateBox.find('.chk-date-part-day').is(':checked'))   parts.push('day');
        let hasM = parts.indexOf('month') !== -1;
        dateBox.find('.box-date-month-format').toggleClass('d-none', !hasM);
        let mFmt = dateBox.find('.sel-date-month-format').val() || 'number';
        dateBox.find('.lbl-date-preview-sample').text(formatDatePickerPreviewSample(parts, mFmt));
    }

    function readDateConfigFromLeaf(leafSettings) {
        let dateBox = leafSettings.children('.box-date-extra').first();
        if (dateBox.length === 0) return null;
        let parts = [];
        if (dateBox.find('.chk-date-part-year').is(':checked'))  parts.push('year');
        if (dateBox.find('.chk-date-part-month').is(':checked')) parts.push('month');
        if (dateBox.find('.chk-date-part-day').is(':checked'))   parts.push('day');
        if (parts.length === 0) parts = ['year', 'month', 'day'];
        let mFmt = dateBox.find('.sel-date-month-format').val() || 'number';
        // Jika konfigurasi default penuh (Year+Month+Date dengan bulan angka), simpan null agar kompatibel 100%
        if (parts.length === 3 && mFmt === 'number') {
            return null;
        }
        return JSON.stringify({ date_parts: parts, month_format: mFmt });
    }

    $(document).on('change', '.chk-date-part', function() {
        let dateBox = $(this).closest('.box-date-extra');
        if (dateBox.find('.chk-date-part:checked').length === 0) {
            $(this).prop('checked', true);
            alert('Minimal 1 bagian tanggal (Year / Month / Date) harus dicentang!');
            return;
        }
        updateDateExtraPreview(dateBox);
    });

    $(document).on('change', '.sel-date-month-format', function() {
        updateDateExtraPreview($(this).closest('.box-date-extra'));
    });

    $(document).on('change', '.sel-node-tipe', function() {
        let card = $(this).closest('.tree-node-card');
        let leaf = card.children('.card-body').children('.node-leaf-settings');
        let val  = $(this).val();

        leaf.children('.box-number-extra').toggleClass('d-none', val !== 'number');
        leaf.children('.box-dropdown-custom-extra').toggleClass('d-none', val !== 'dropdown_custom');
        leaf.children('.box-date-extra').toggleClass('d-none', val !== 'date');
        leaf.children('.box-auto-judgment-extra').toggleClass('d-none', val !== 'auto_judgment');
        leaf.children('.box-rowmode-bar').toggleClass('d-none', val === 'header_only');
        if (val === 'date') {
            updateDateExtraPreview(leaf.children('.box-date-extra').first());
        }

        if (val === 'auto_judgment') {
            leaf.find('.chk-node-readonly').prop('checked', true);
            leaf.find('.chk-node-required').prop('checked', false).prop('disabled', true);
        } else if (val === 'header_only') {
            leaf.find('.chk-node-required').prop('checked', false).prop('disabled', true);
        } else if (!leaf.find('.chk-node-readonly').is(':checked')) {
            leaf.find('.chk-node-required').prop('disabled', false);
        }
    });

    $(document).on('change', '.chk-node-readonly', function() {
        let leaf = $(this).closest('.node-leaf-settings');
        let isRo = $(this).is(':checked');
        let isHdr = (leaf.find('.sel-node-tipe').val() === 'header_only');
        if (isRo || isHdr) {
            leaf.find('.chk-node-required').prop('checked', false).prop('disabled', true);
        } else {
            leaf.find('.chk-node-required').prop('disabled', false);
        }
    });

    $(document).on('change', '.sel-node-formula', function() {
        let card = $(this).closest('.tree-node-card');
        let leafBox = card.children('.card-body').children('.node-leaf-settings');
        let formulaColsBox = leafBox.find('.box-formula-cols').first();
        if ($(this).val() !== '') {
            formulaColsBox.removeClass('d-none');
            leafBox.find('.chk-node-readonly').first().prop('checked', true).trigger('change');
        } else {
            formulaColsBox.addClass('d-none');
        }
    });

    $(document).on('change', '.sel-node-eval-mode', function() {
        let evalBox = $(this).closest('.box-auto-judgment-extra');
        if ($(this).val() === 'custom' && evalBox.find('.chk-eval-col-item:checked').length === 0) {
            evalBox.find('.chk-eval-col-item').prop('checked', true);
        }
        syncEvalTargetBox(evalBox);
    });

    $(document).on('click', '.btn-eval-set-all', function() {
        let evalBox = $(this).closest('.box-auto-judgment-extra');
        evalBox.find('.sel-node-eval-mode').val('*');
        syncEvalTargetBox(evalBox);
    });

    $(document).on('click', '.btn-eval-check-all', function() {
        let evalBox = $(this).closest('.box-auto-judgment-extra');
        evalBox.find('.chk-eval-col-item').prop('checked', true);
        syncEvalTargetBox(evalBox);
    });

    $(document).on('click', '.btn-eval-uncheck-all', function() {
        let evalBox = $(this).closest('.box-auto-judgment-extra');
        evalBox.find('.chk-eval-col-item').prop('checked', false);
        syncEvalTargetBox(evalBox);
    });

    $(document).on('change', '.chk-eval-col-item', function() {
        syncEvalTargetBox($(this).closest('.box-auto-judgment-extra'));
    });

    $(document).on('change', '.chk-node-dynstd', function() {
        let parentBox = $(this).closest('.node-parent-settings');
        if ($(this).is(':checked')) {
            parentBox.find('.box-dynstd-config').first().removeClass('d-none');
        } else {
            parentBox.find('.box-dynstd-config').first().addClass('d-none');
        }
    });

    $(document).on('click', '.btn-add-unit-row', function() {
        $(this).closest('.border').find('.unit-rows-container').first().append(createUnitRowHtml('', '', ''));
    });
    $(document).on('click', '.btn-remove-unit-row', function() {
        $(this).closest('.unit-option-row').remove();
    });

    $(document).on('click', '.btn-add-dynstd-row', function() {
        $(this).siblings('.dynstd-rows-container').append(createDynamicStdRowHtml('', '', ''));
    });
    $(document).on('click', '.btn-remove-dynstd-row, .btn-remove-dyn-row', function() {
        $(this).closest('.dyn-std-option-row').remove();
    });

    $(document).on('click', '.btn-add-subnode', function() {
        let parentCard = $(this).closest('.tree-node-card');
        let parentLevel = parseInt(parentCard.attr('data-level')) || 1;
        let parentTableIndex = parseInt(parentCard.attr('data-table-index')) || 1;
        let childrenContainer = parentCard.children('.card-body').children('.node-children-container');
        let existingSubs = childrenContainer.children('.tree-node-card');
        let nextOrder = existingSubs.length + 1;

        let newCfg = { urutan: nextOrder, tipe_input: 'number', table_index: parentTableIndex };
        // Jika saudara sebelumnya di grup yang sama adalah kolom Multi-Baris, salin pola barisnya (tanpa id & kolom_db) agar hemat klik!
        if (existingSubs.length > 0) {
            let prevCard = existingSubs.last();
            let prevSubCount = prevCard.children('.card-body').children('.node-children-container').children('.tree-node-card').length;
            if (prevSubCount === 0) {
                let prevLeaf = prevCard.children('.card-body').children('.node-leaf-settings');
                let prevMode = prevLeaf.find('.sel-node-row-mode').first().val();
                let prevTipe = prevLeaf.find('.sel-node-tipe').first().val();
                if (prevTipe) newCfg.tipe_input = prevTipe;
                if (prevMode === 'multi') {
                    newCfg.row_mode = 'multi';
                    newCfg.multi_row_label_mode = prevLeaf.find('.sel-mr-label-mode').first().val() || 'left_col';
                    newCfg.multi_row_header_label = (prevLeaf.find('.inp-mr-header-label').first().val() || '').trim();
                    newCfg.multi_row_header_level = parseInt(prevLeaf.find('.sel-mr-header-level').first().val(), 10) || 0;
                    let copiedRows = [];
                    prevLeaf.find('.mr-rows-container .mr-row-item').each(function() {
                        let rLbl = ($(this).find('.inp-mr-label').val() || '').trim();
                        if (rLbl !== '') copiedRows.push({ id: '', label: rLbl, kolom_db: '' });
                    });
                    if (copiedRows.length > 0) newCfg.multi_row_cells = copiedRows;
                }
            }
        }

        let newChildCard = createNodeCard(newCfg, parentLevel + 1, false);
        childrenContainer.append(newChildCard);
        syncCardMode(parentCard);
    });

    $(document).on('click', '.btn-remove-subnode', function() {
        let currentCard = $(this).closest('.tree-node-card');
        let parentCard  = currentCard.parent('.node-children-container').closest('.tree-node-card');
        currentCard.remove();
        if (parentCard.length > 0) {
            syncCardMode(parentCard);
        }
    });

    function serializeNodeCard(card) {
        let id          = card.attr('data-id') || null;
        let kolomDb     = card.attr('data-kolom-db') || null;
        let tableIndex  = parseInt(card.attr('data-table-index')) || 1;
        let body        = card.children('.card-body');
        let namaParam   = body.find('.inp-node-name').first().val().trim();
        let shiftRule   = (body.find('.sel-node-shift-rule').first().val() || 'all').trim();
        let urutan      = parseInt(body.find('.inp-node-urutan').first().val()) || 1;

        // Jika Mode Sub-Matriks Menyamping aktif, serialisasikan matrix_config + baris + sel
        let smChk = body.find('.chk-node-submatrix').first();
        if (smChk.length > 0 && smChk.is(':checked')) {
            let smBox = body.children('.box-submatrix-designer');
            let smCols = readSmColumnsFromBox(smBox);
            let smStdHdr = (smBox.find('.inp-sm-std-header').val() || '').trim();
            let smNote   = (smBox.find('.inp-sm-note').val() || '').trim();
            let smRowsData = [];

            smBox.find('.sm-rows-container .sm-data-row').each(function(rIdx) {
                let rCard = $(this);
                let rId   = rCard.attr('data-row-id') || null;
                let rName = (rCard.find('.inp-sm-row-name').val() || '').trim() || ('Baris ' + (rIdx + 1));
                let rStd  = (rCard.find('.inp-sm-row-std').val() || '').trim();
                let rCells = [];

                rCard.find('.sm-cell-cfg-row').each(function(cIdx) {
                    let cTr  = $(this);
                    let cKey = cTr.attr('data-col-key') || (smCols[cIdx] ? smCols[cIdx].key : ('c' + (cIdx + 1)));
                    let cDef = smCols.find(function(x) { return x.key === cKey; }) || smCols[cIdx] || { tipe_input: 'number', label: 'Col' };
                    rCells.push({
                        id: cTr.attr('data-cell-id') || null,
                        posisi_grid: cKey,
                        nama_parameter: cDef.group ? (cDef.group + ' - ' + cDef.label) : cDef.label,
                        kolom_db: (cTr.find('.inp-sm-cell-db').val() || '').trim() || null,
                        jenis_elemen: 'input',
                        tipe_input: cDef.tipe_input || 'number',
                        opsi_dropdown: cDef.opsi_dropdown || null,
                        is_required: cDef.is_required ? 1 : 0,
                        batas_min: cTr.find('.inp-sm-cell-min').val(),
                        batas_max: cTr.find('.inp-sm-cell-max').val(),
                        rentang_ganda: (cTr.find('.inp-sm-cell-rg').val() || '').trim() || null,
                        urutan: cIdx + 1
                    });
                });

                smRowsData.push({
                    id: rId,
                    nama_parameter: rName,
                    standar_nilai: rStd,
                    jenis_elemen: 'header',
                    urutan: rIdx + 1,
                    children: rCells
                });
            });

            return {
                id: id,
                nama_parameter: namaParam,
                kolom_db: null,
                table_index: tableIndex,
                urutan: urutan,
                jenis_elemen: 'header',
                tipe_input: 'sub_matrix',
                standar_nilai: smNote,
                shift_rule: (shiftRule === 'split_abc') ? 'all' : shiftRule,
                matrix_config: {
                    std_header: smStdHdr,
                    columns: smCols
                },
                children: smRowsData
            };
        }

        let childrenContainer = body.children('.node-children-container');
        let childCards        = childrenContainer.children('.tree-node-card');
        let hasChildren       = childCards.length > 0;

        let parentSettings = body.children('.node-parent-settings');
        let leafSettings   = body.children('.node-leaf-settings');

        let isExclusive = hasChildren && parentSettings.find('.chk-node-exclusive').first().is(':checked') ? 1 : 0;

        let standarDinamis = null;
        if (hasChildren && parentSettings.find('.chk-node-dynstd').first().is(':checked')) {
            let opts = [];
            parentSettings.find('.dynstd-rows-container').first().children('.dyn-std-option-row').each(function() {
                let lbl = $(this).find('.inp-dyn-label').val().trim();
                let val = $(this).find('.inp-dyn-val').val().trim();
                let min = $(this).find('.inp-dyn-min').val();
                if (lbl !== '') {
                    opts.push({
                        label: lbl,
                        value: val || lbl,
                        min: min !== '' ? parseFloat(min) : 0
                    });
                }
            });
            if (opts.length > 0) {
                standarDinamis = {
                    label_dropdown: parentSettings.find('.inp-dynstd-title').first().val().trim() || 'Jenis SM-Chip',
                    db_col: 'std_die_bond',
                    prefix_text: parentSettings.find('.inp-dynstd-prefix').first().val() || 'Min: ',
                    suffix_text: parentSettings.find('.inp-dynstd-suffix').first().val() || ' N',
                    options: opts
                };
            }
        }

        let selTipe       = leafSettings.find('.sel-node-tipe').first().val();
        let jenisElemen   = (hasChildren || selTipe === 'header_only') ? 'header' : 'input';
        let tipeInput     = hasChildren ? null : selTipe;
        let standarNilai  = leafSettings.find('.inp-node-standar').first().val().trim();
        let rowModeSel    = leafSettings.find('.sel-node-row-mode').first();
        let rowMode       = null;
        let mrLabelMode   = null;
        let mrHeaderLabel = null;
        let mrHeaderLevel = 0;
        let mrCells       = null;

        if (!hasChildren && jenisElemen === 'input' && rowModeSel.length > 0) {
            rowMode = rowModeSel.val() === 'multi' ? 'multi' : 'single';
            if (rowMode === 'multi') {
                mrLabelMode   = leafSettings.find('.sel-mr-label-mode').first().val() === 'inline' ? 'inline' : 'left_col';
                mrHeaderLabel = (leafSettings.find('.inp-mr-header-label').first().val() || '').trim();
                mrHeaderLevel = parseInt(leafSettings.find('.sel-mr-header-level').first().val(), 10) || 0;
                mrCells = [];
                leafSettings.find('.mr-rows-container .mr-row-item').each(function(idx) {
                    let rLbl = ($(this).find('.inp-mr-label').val() || '').trim();
                    let rDb  = ($(this).find('.inp-mr-kolomdb').val() || '').trim();
                    let rId  = $(this).attr('data-row-id') || null;
                    if (rLbl !== '') {
                        mrCells.push({
                            id: rId ? parseInt(rId) : null,
                            label: rLbl,
                            kolom_db: rDb !== '' ? rDb : null
                        });
                    }
                });
                if (mrCells.length === 0) {
                    mrCells.push({ id: null, label: '1.', kolom_db: null });
                }
            }
        }

        let manualKolomDb = (leafSettings.find('.inp-node-kolomdb').first().val() || '').trim();
        if (jenisElemen === 'input' && rowMode !== 'multi') {
            kolomDb = manualKolomDb !== '' ? manualKolomDb : null;
        } else {
            kolomDb = null;
        }
        let isReadonly    = leafSettings.find('.chk-node-readonly').first().is(':checked') ? 1 : 0;
        let isRequired    = (!isReadonly && jenisElemen === 'input' && leafSettings.find('.chk-node-required').first().is(':checked')) ? 1 : 0;
        let batasMin      = leafSettings.find('.inp-node-min').first().val();
        let batasMax      = leafSettings.find('.inp-node-max').first().val();

        let satuanOpsi = [];
        if (jenisElemen === 'input' && tipeInput === 'number') {
            leafSettings.find('.unit-rows-container').first().children('.unit-option-row').each(function() {
                let uName = $(this).find('.inp-unit-name').val().trim();
                let uMin  = $(this).find('.inp-unit-min').val();
                let uMax  = $(this).find('.inp-unit-max').val();
                if (uName !== '') {
                    satuanOpsi.push({
                        unit: uName,
                        min: uMin !== '' ? parseFloat(uMin) : null,
                        max: uMax !== '' ? parseFloat(uMax) : null
                    });
                }
            });
        }

        let rumusOtomatis = null;
        let formulaType = leafSettings.find('.sel-node-formula').first().val();
        if (jenisElemen === 'input' && tipeInput === 'number' && formulaType !== '') {
            rumusOtomatis = {
                type: formulaType,
                in_col: leafSettings.find('.inp-formula-in').first().val().trim() || 'par013',
                out_col: leafSettings.find('.inp-formula-out').first().val().trim() || 'par014'
            };
            isReadonly = 1;
        }

        let opsiDropdown   = null;
        if (tipeInput === 'dropdown_custom') {
            opsiDropdown = (leafSettings.find('.inp-node-dropdown-opsi').first().val() || '').trim() || null;
        } else if (tipeInput === 'date') {
            opsiDropdown = readDateConfigFromLeaf(leafSettings);
        }
        let stepValue      = (tipeInput === 'number') ? (leafSettings.find('.inp-node-step').first().val() || 'any').trim() : 'any';
        let rentangGanda   = (tipeInput === 'number') ? (leafSettings.find('.inp-node-rentang-ganda').first().val() || '').trim() : null;
        let targetEvaluasi = (tipeInput === 'auto_judgment') ? (leafSettings.find('.inp-node-target-eval').first().val() || '*').trim() : null;
        if (tipeInput === 'auto_judgment') isReadonly = 1;

        let childrenData = [];
        childCards.each(function() {
            childrenData.push(serializeNodeCard($(this)));
        });

        return {
            id: id,
            nama_parameter: namaParam,
            kolom_db: kolomDb,
            table_index: tableIndex,
            urutan: urutan,
            jenis_elemen: jenisElemen,
            tipe_input: tipeInput,
            standar_nilai: standarNilai,
            batas_min: batasMin,
            batas_max: batasMax,
            is_readonly: isReadonly,
            is_required: isReadonly ? 0 : isRequired,
            shift_rule: shiftRule,
            is_exclusive: isExclusive,
            satuan_opsi: satuanOpsi.length > 0 ? satuanOpsi : null,
            rumus_otomatis: rumusOtomatis,
            standar_dinamis: standarDinamis,
            opsi_dropdown: opsiDropdown,
            step_value: stepValue,
            rentang_ganda: rentangGanda,
            target_evaluasi: targetEvaluasi,
            row_mode: rowMode,
            multi_row_label_mode: mrLabelMode,
            multi_row_header_label: mrHeaderLabel,
            multi_row_header_level: mrHeaderLevel,
            multi_row_cells: mrCells,
            children: childrenData
        };
    }

    let currentInsertAfterId = 0;

    $('#btnAddUtama').click(function() {
        $('#revisionId').val(currentRevisionId);
        currentEditExcludeIds = [];
        currentInsertAfterId  = 0;
        populateRootTableDropdown(1);
        populateCleanParentDropdown([], '', 1);
        $('#boxPindahInduk').addClass('d-none');
        $('#infoIndukBox').addClass('d-none');

        let maxRootOrder = 0;
        (window.currentParamsList || []).forEach(function(p) {
            if ((!p.parent_id || String(p.parent_id) === '0') && !p.posisi_grid && (parseInt(p.table_index, 10) || 1) === 1) {
                let u = parseInt(p.urutan, 10) || 0;
                if (u > maxRootOrder) maxRootOrder = u;
            }
        });
        let nextOrder = maxRootOrder > 0 ? (maxRootOrder + 1) : ((window.currentTreeParams ? window.currentTreeParams.length : 0) + 1);
        $('#treeBuilderRoot').empty().append(createNodeCard({ urutan: nextOrder, tipe_input: 'number' }, 1, true));

        $('#modalTitle').html('<i class="fas fa-plus-circle"></i> Tambah Parameter Baru (Bisa Berjenjang Tanpa Batas)');
        $('#modalForm').modal('show');
    });

    $(document).on('click', '.btn-add-child', function() {
        let parentId   = $(this).data('id');
        let parentName = $(this).data('name') || 'Parameter Terpilih';
        let tableIndex = parseInt($(this).data('table-index')) || 1;

        $('#revisionId').val(currentRevisionId);
        currentEditExcludeIds = [];
        currentInsertAfterId  = 0;
        populateRootTableDropdown(tableIndex);
        populateCleanParentDropdown([], parentId, tableIndex);
        $('#boxPindahInduk').addClass('d-none');

        $('#lblNamaInduk').text(formatSingleLineParam(parentName, 80));
        $('#infoIndukBox').removeClass('d-none');

        let maxChildOrder = 0;
        (window.currentParamsList || []).forEach(function(p) {
            if (String(p.parent_id || '') === String(parentId) && !p.posisi_grid) {
                let u = parseInt(p.urutan, 10) || 0;
                if (u > maxChildOrder) maxChildOrder = u;
            }
        });
        let nextChildOrder = maxChildOrder + 1;
        $('#treeBuilderRoot').empty().append(createNodeCard({ urutan: nextChildOrder, tipe_input: 'number', table_index: tableIndex }, 1, true));

        $('#modalTitle').html('<i class="fas fa-sitemap"></i> Tambah Sub-Parameter');
        $('#modalForm').modal('show');
    });

    $(document).on('click', '.btn-add-paired-box', function() {
        let parentId   = $(this).attr('data-parent-id') || '';
        let afterId    = parseInt($(this).attr('data-after-id'), 10) || 0;
        let sameName   = $(this).attr('data-name') || '';
        let tableIndex = parseInt($(this).attr('data-table-index'), 10) || 1;

        $('#revisionId').val(currentRevisionId);
        currentEditExcludeIds = [];
        currentInsertAfterId  = afterId;
        populateRootTableDropdown(tableIndex);
        populateCleanParentDropdown([], parentId, tableIndex);
        $('#boxPindahInduk').addClass('d-none');

        $('#lblNamaInduk').text('Kotak sejajar di bawah header yang sama: "' + formatSingleLineParam(sameName, 70) + '"');
        $('#infoIndukBox').removeClass('d-none');

        let card = createNodeCard({
            nama_parameter: sameName,
            tipe_input: 'dropdown_custom',
            table_index: tableIndex,
            urutan: 1
        }, 1, true);
        $('#treeBuilderRoot').empty().append(card);

        $('#modalTitle').html('<i class="fas fa-columns"></i> Tambah Kotak Input Sejajar (1 Header, 2+ Kotak)');
        $('#modalForm').modal('show');
    });

    $(document).on('click', '.btn-edit-tree', function() {
        let treeData = $(this).data('tree');
        if (typeof treeData === 'string') {
            treeData = JSON.parse(treeData);
        }

        $('#revisionId').val(currentRevisionId);
        currentInsertAfterId = 0;

        let excludeIds = [];
        collectSubtreeIds(treeData, excludeIds);
        currentEditExcludeIds = excludeIds;

        let curTblIdx = parseInt(treeData.table_index, 10) || 1;
        let curKat    = (window.currentRevision && window.currentRevision.kategori_form) ? String(window.currentRevision.kategori_form).toLowerCase() : '';
        populateRootTableDropdown(curTblIdx);
        populateCleanParentDropdown(excludeIds, treeData.parent_id || '', (curKat === 'startup') ? 0 : curTblIdx);

        $('#boxPindahInduk').removeClass('d-none');
        $('#infoIndukBox').addClass('d-none');

        $('#treeBuilderRoot').empty().append(createNodeCard(treeData, 1, true));

        $('#modalTitle').html('<i class="fas fa-edit"></i> Edit Struktur & Aturan Parameter');
        $('#modalForm').modal('show');
    });

    function validateTreeToleranceClient(node) {
        if (!node || typeof node !== 'object') return null;
        let hasChildren = Array.isArray(node.children) && node.children.length > 0;
        let lbl = (node.nama_parameter || 'Parameter').toString().trim() || 'Parameter';

        let checkSingle = function(item, name) {
            let tipe = String(item.tipe_input || '').toLowerCase().trim();
            if (tipe !== 'number') return null;
            let rawMin = (item.batas_min !== null && item.batas_min !== undefined) ? String(item.batas_min).trim() : '';
            let rawMax = (item.batas_max !== null && item.batas_max !== undefined) ? String(item.batas_max).trim() : '';
            if (rawMin !== '' && rawMax !== '' && !isNaN(Number(rawMin)) && !isNaN(Number(rawMax))) {
                if (parseFloat(rawMin) > parseFloat(rawMax)) {
                    return "Batas Minimum (" + rawMin + ") pada parameter '" + name + "' tidak boleh lebih besar dari Batas Maksimum (" + rawMax + ")!";
                }
            }
            if (item.rentang_ganda) {
                let rgStr = String(item.rentang_ganda).trim();
                if (rgStr !== '') {
                    let nums = rgStr.split(',').map(function(s) { return s.trim(); }).filter(function(s) { return s !== ''; });
                    for (let k = 0; k + 1 < nums.length; k += 2) {
                        if (!isNaN(Number(nums[k])) && !isNaN(Number(nums[k + 1])) && parseFloat(nums[k]) > parseFloat(nums[k + 1])) {
                            return "Rentang Ganda #" + (Math.floor(k / 2) + 1) + " pada parameter '" + name + "' tidak valid: Minimum (" + nums[k] + ") > Maksimum (" + nums[k + 1] + ")!";
                        }
                    }
                }
            }
            if (Array.isArray(item.satuan_opsi)) {
                for (let u of item.satuan_opsi) {
                    if (!u) continue;
                    let uMin = (u.min !== null && u.min !== undefined) ? String(u.min).trim() : '';
                    let uMax = (u.max !== null && u.max !== undefined) ? String(u.max).trim() : '';
                    if (uMin !== '' && uMax !== '' && !isNaN(Number(uMin)) && !isNaN(Number(uMax)) && parseFloat(uMin) > parseFloat(uMax)) {
                        return "Batas Minimum (" + uMin + ") pada satuan '" + (u.unit || 'Satuan') + "' parameter '" + name + "' tidak boleh lebih besar dari Batas Maksimum (" + uMax + ")!";
                    }
                }
            }
            return null;
        };

        if (!hasChildren && (node.jenis_elemen || 'input') === 'input') {
            let err = checkSingle(node, lbl);
            if (err) return err;
            if (Array.isArray(node.multi_row_cells)) {
                for (let mc of node.multi_row_cells) {
                    let mcErr = checkSingle(mc, lbl + ' [' + (mc.label || 'Baris') + ']');
                    if (mcErr) return mcErr;
                }
            }
        }
        if (hasChildren) {
            for (let ch of node.children) {
                let chErr = validateTreeToleranceClient(ch);
                if (chErr) return chErr;
            }
        }
        return null;
    }

    $('#formParamTree').submit(function(e) {
        e.preventDefault();
        let rootCard = $('#treeBuilderRoot').children('.tree-node-card').first();
        if (rootCard.length === 0) return;

        let treePayload = serializeNodeCard(rootCard);
        let tolErr = validateTreeToleranceClient(treePayload);
        if (tolErr) {
            alert(tolErr);
            return;
        }
        let chosenTableVal = $('#boxPindahInduk').hasClass('d-none') ? '' : ($('#root_table_index').val() || '');
        let btn = $('#btnSimpanParam');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: "<?= base_url('form-builder/save-tree') ?>",
            type: "POST",
            data: {
                revision_id: $('#revisionId').val(),
                root_parent_id: $('#root_parent_id').val(),
                root_table_index: chosenTableVal,
                insert_after_id: currentInsertAfterId,
                tree_json: JSON.stringify(treePayload)
            },
            dataType: "json",
            success: function(res) {
                btn.prop('disabled', false).html('<i class="fas fa-save"></i> Simpan Seluruh Struktur');
                if (res.status === 'success') {
                    $('#modalForm').modal('hide');
                    loadTableData(false, currentRevisionId);
                } else {
                    alert(res.message || 'Gagal menyimpan struktur parameter.');
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html('<i class="fas fa-save"></i> Simpan Seluruh Struktur');
                console.error("Save Tree Error:", xhr.responseText);
                alert("Gagal menyimpan! Cek tab Console.");
            }
        });
    });

    $(document).on('click', '.btn-delete', function() {
        if (confirm('Yakin ingin menghapus parameter ini? Jika ini adalah Induk, semua sub-bagian di bawahnya juga akan ikut terhapus!')) {
            let id = $(this).data('id');
            $.ajax({
                url: "<?= base_url('form-builder/delete') ?>",
                type: "POST",
                data: { id: id },
                dataType: "json",
                success: function() {
                    loadTableData(false, currentRevisionId);
                }
            });
        }
    });

    // ==========================================================
    // FITUR BARU: GESER PANAH CEPAT, REVISION SWITCHER, PREVIEW, & CLONE
    // ==========================================================

    // 1. Geser urutan parameter 1-klik (Panah Kiri/Kanan atau Atas/Bawah)
    $(document).on('click', '.btn-move-param', function() {
        let btn = $(this);
        let id  = btn.data('id');
        let dir = btn.data('dir');
        if (!id || !dir) return;

        btn.prop('disabled', true);
        $.ajax({
            url: "<?= base_url('form-builder/param-move') ?>",
            type: "POST",
            data: { id: id, direction: dir },
            dataType: "json",
            success: function(res) {
                if (res.status === 'success') {
                    loadTableData(false, currentRevisionId);
                } else {
                    btn.prop('disabled', false);
                    alert(res.message || 'Gagal menggeser urutan parameter.');
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false);
                if (xhr && xhr.status === 401) return;
                alert('Gagal menggeser parameter!');
            }
        });
    });

    // 2. Dropdown Pengganti Versi Revisi & Tombol Pulihkan Revisi Arsip
    $('#fbRevisionSelect').on('change', function() {
        let targetRevId = $(this).val();
        if (targetRevId) {
            loadTableData(false, targetRevId);
        }
    });

    $(document).on('click', '.btn-back-latest-rev', function() {
        let latestId = $(this).data('latest-id');
        loadTableData(false, latestId || null);
    });

    $(document).on('click', '.btn-restore-revision', function() {
        let srcId  = $(this).data('source-id');
        let revLbl = $(this).data('rev');
        if (!srcId) return;

        if (!confirm('Salin seluruh struktur parameter & Catatan SOP dari Revisi ' + revLbl + ' ke Revisi Aktif terbaru?\n\n(Data riwayat pada Revisi ' + revLbl + ' tetap aman dan tidak berubah.)')) {
            return;
        }

        let btn = $(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Menyalin...');

        $.ajax({
            url: "<?= base_url('form-builder/restore-revisi') ?>",
            type: "POST",
            data: { source_revision_id: srcId },
            dataType: "json",
            success: function(res) {
                btn.prop('disabled', false).html('<i class="fas fa-undo"></i> Salin Struktur Ini ke Revisi Aktif');
                if (res.status === 'success') {
                    alert(res.message);
                    loadTableData(false, res.latest_revision_id || null);
                } else {
                    alert(res.message || 'Gagal memulihkan revisi.');
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html('<i class="fas fa-undo"></i> Salin Struktur Ini ke Revisi Aktif');
                if (xhr && xhr.status === 401) return;
                alert('Gagal memulihkan revisi!');
            }
        });
    });

    // 3. Live Preview Modal (Simulasi Input Operator & Tabel History)
    $('#btnOpenLivePreview').on('click', function() {
        if (!currentRevisionId) {
            alert('Pilih dan muat form terlebih dahulu!');
            return;
        }

        $('#is-standby').prop('checked', false);
        $('#lpShiftSimSelect').val('A');
        let curKat = (window.currentRevision && window.currentRevision.kategori_form) ? window.currentRevision.kategori_form : $('#docTypeSelect').val();
        let isStartupKat = (curKat === 'startup' || curKat === 'startup_horizontal');
        $('#lpStandbyWrapper').toggleClass('d-none', !isStartupKat);

        $('#lblLivePreviewProc').text(($('#processSelect').val() || '-').toUpperCase());
        $('#livePreviewInputContainer').html('<div class="text-center py-5 text-muted"><i class="fas fa-spinner fa-spin fa-2x mb-2"></i><br>Menyiapkan simulasi Form Input Operator...</div>');
        $('#livePreviewHistoryContainer').html('<div class="text-center py-5 text-muted"><i class="fas fa-spinner fa-spin fa-2x mb-2"></i><br>Menyiapkan simulasi Tabel History...</div>');
        $('#modalLivePreview').modal('show');

        $.ajax({
            url: "<?= base_url('form-builder/preview') ?>",
            type: "GET",
            data: { revision_id: currentRevisionId },
            dataType: "json",
            success: function(res) {
                if (res.status === 'success') {
                    let resKat = res.kategori_form || curKat;
                    $('#lpStandbyWrapper').toggleClass('d-none', !(resKat === 'startup' || resKat === 'startup_horizontal'));
                    $('#lblLivePreviewProc').text((res.process_code || '').toUpperCase() + ' - Revisi ' + (res.revisi || '0'));
                    $('#livePreviewInputContainer').html(res.input_html || '');
                    $('#livePreviewHistoryContainer').html(res.history_html || '');

                    // Siapkan dropdown Simulasi Model pada Live Preview (khusus Production / Foregoing)
                    let lpModelWrap = $('#lpModelSimWrapper');
                    let lpModelSel  = $('#lpModelSimSelect');
                    let isModelKat  = (resKat === 'production' || resKat === 'foregoing');
                    if (isModelKat && Array.isArray(window.currentModelsList) && window.currentModelsList.length > 0) {
                        lpModelSel.empty().append('<option value="">-- Tanpa Model (Default) --</option>');
                        window.currentModelsList.forEach(function(m) {
                            let valKey = m.id ? ('id:' + m.id) : ('name:' + m.model_name);
                            let hasStd = m.standards && Object.keys(m.standards).length > 0;
                            lpModelSel.append($('<option>').val(valKey).text(m.model_name + (hasStd ? ' ✓' : '')));
                        });
                        let curSelectedModelVal = $('#fbModelSelect').val() || '';
                        if (curSelectedModelVal && lpModelSel.find('option[value="' + curSelectedModelVal.replace(/"/g, '\\"') + '"]').length > 0) {
                            lpModelSel.val(curSelectedModelVal);
                        }
                        lpModelWrap.removeClass('d-none');
                        applyLivePreviewModelSimulation();
                    } else {
                        lpModelWrap.addClass('d-none');
                    }
                } else {
                    $('#livePreviewInputContainer').html('<div class="alert alert-danger">' + (res.message || 'Gagal memuat preview.') + '</div>');
                }
            },
            error: function(xhr) {
                if (xhr && xhr.status === 401) return;
                $('#livePreviewInputContainer').html('<div class="alert alert-danger">Gagal memuat Live Preview dari server.</div>');
            }
        });
    });

    // 4. Clone / Salin Struktur dari Proses Lain (Filter 3 Tingkat: Device -> Process -> Doc. Type)
    let cloneProcessRows = [];

    $('#btnOpenCloneForm').on('click', function() {
        if (!currentRevisionId) {
            alert('Pilih dan muat form tujuan terlebih dahulu!');
            return;
        }
        let revNum = (window.currentRevision && window.currentRevision.revisi) ? window.currentRevision.revisi : '-';
        let procCd = ($('#processSelect').val() || '').toUpperCase();
        $('#lblCloneTargetRev').text(procCd + ' (Revisi ' + revNum + ')');
        cloneProcessRows = [];
        $('#cloneDeviceSelect').val('');
        $('#cloneProcessNameSelect').html('<option value="">-- Pilih Device Dulu --</option>').prop('disabled', true);
        $('#cloneProcessSelect').html('<option value="">-- Pilih Process Dulu --</option>').prop('disabled', true);
        $('#btnSubmitCloneForm').prop('disabled', true);
        $('#modalCloneForm').modal('show');
    });

    $('#cloneDeviceSelect').on('change', function() {
        let dev = $(this).val();
        let procNameSel = $('#cloneProcessNameSelect');
        let docTypeSel  = $('#cloneProcessSelect');
        cloneProcessRows = [];
        $('#btnSubmitCloneForm').prop('disabled', true);

        docTypeSel.html('<option value="">-- Pilih Process Dulu --</option>').prop('disabled', true);

        if (!dev) {
            procNameSel.html('<option value="">-- Pilih Device Dulu --</option>').prop('disabled', true);
            return;
        }
        procNameSel.html('<option value="">Loading daftar proses...</option>').prop('disabled', true);

        $.getJSON("<?= base_url('process/list') ?>", { device: dev }, function(rows) {
            cloneProcessRows = rows || [];
            let names = [];
            cloneProcessRows.forEach(function(r) {
                let base = splitName(r.process_name || r.name).base;
                if (base && names.indexOf(base) === -1) names.push(base);
            });
            names.sort();

            if (names.length === 0) {
                procNameSel.html('<option value="">-- Data Kosong --</option>').prop('disabled', true);
                return;
            }
            procNameSel.empty().append('<option value="">-- Pilih Process --</option>');
            names.forEach(function(n) {
                procNameSel.append($('<option>', { value: n, text: n }));
            });
            procNameSel.prop('disabled', false);
        });
    });

    $('#cloneProcessNameSelect').on('change', function() {
        let selectedBase = $(this).val();
        let docTypeSel   = $('#cloneProcessSelect');
        $('#btnSubmitCloneForm').prop('disabled', true);

        if (!selectedBase) {
            docTypeSel.html('<option value="">-- Pilih Process Dulu --</option>').prop('disabled', true);
            return;
        }

        let matchedRows = cloneProcessRows.filter(function(r) {
            return splitName(r.process_name || r.name).base === selectedBase;
        });
        matchedRows.sort(function(a, b) {
            return (TYPE_ORDER[a.type] || 99) - (TYPE_ORDER[b.type] || 99);
        });

        if (matchedRows.length === 0) {
            docTypeSel.html('<option value="">-- Tidak Ada Dokumen --</option>').prop('disabled', true);
            return;
        }

        docTypeSel.empty().append('<option value="">-- Pilih Dokumen / Doc Type --</option>');
        matchedRows.forEach(function(r) {
            let variant = splitName(r.process_name || r.name).variant;
            let label = stripRevision(r.docno) + ' (' + (TYPE_LABEL[r.type] || r.type) + ')' + (variant ? ' - ' + variant : '');
            docTypeSel.append($('<option>', {
                value: r.process_code,
                text: label
            }));
        });
        docTypeSel.prop('disabled', false);
    });

    $('#cloneProcessSelect').on('change', function() {
        $('#btnSubmitCloneForm').prop('disabled', !$(this).val());
    });

    $('#formCloneProcess').on('submit', function(e) {
        e.preventDefault();
        let srcProc = $('#cloneProcessSelect').val();
        if (!srcProc) {
            alert('Pilih proses sumber terlebih dahulu!');
            return;
        }
        if (!confirm('PERINGATAN: Seluruh parameter pada revisi aktif saat ini akan diganti dengan struktur dari proses "' + srcProc.toUpperCase() + '".\n\nLanjutkan proses Clone?')) {
            return;
        }

        let btn = $('#btnSubmitCloneForm');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Menyalin Struktur...');

        $.ajax({
            url: "<?= base_url('form-builder/clone-from') ?>",
            type: "POST",
            data: {
                target_revision_id: currentRevisionId,
                source_process: srcProc
            },
            dataType: "json",
            success: function(res) {
                btn.prop('disabled', false).html('<i class="fas fa-copy"></i> Salin Struktur Sekarang');
                if (res.status === 'success') {
                    $('#modalCloneForm').modal('hide');
                    alert(res.message);
                    loadTableData(false, currentRevisionId);
                } else {
                    alert(res.message || 'Gagal menyalin struktur proses.');
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html('<i class="fas fa-copy"></i> Salin Struktur Sekarang');
                if (xhr && xhr.status === 401) return;
                alert('Terjadi kesalahan saat menyalin struktur form.');
            }
        });
    });

    $(document).on('click', '.btn-add-matrix-row', function() {
        let existingRows = $(this).data('rows') || [];
        if (typeof existingRows === 'string') existingRows = JSON.parse(existingRows);

        $('#matrixRowMode').val('add');
        $('#matrixOldLabel').val('');
        $('#matrixRowLabel').val('');

        let afterSelect = $('#matrixAfterRow');
        afterSelect.empty();
        afterSelect.append('<option value="__FIRST__">-- Paling Atas (Baris Pertama) --</option>');
        existingRows.forEach(function(r) {
            afterSelect.append('<option value="' + r + '" selected>Setelah Baris "' + r + '"</option>');
        });

        $('#boxMatrixAfterRow').removeClass('d-none');
        $('#boxMatrixHeaderLevel').addClass('d-none');
        $('#modalMatrixRowTitle').text('Tambah Baris Posisi Baru');
        $('#modalMatrixRow').modal('show');
    });

    $(document).on('click', '.btn-edit-matrix-row', function() {
        let lbl = $(this).data('label');
        $('#matrixRowMode').val('edit');
        $('#matrixOldLabel').val(lbl);
        $('#matrixRowLabel').val(lbl);
        $('#boxMatrixAfterRow').addClass('d-none');
        $('#boxMatrixHeaderLevel').addClass('d-none');

        $('#modalMatrixRowTitle').text('Ubah Nama Baris: ' + lbl);
        $('#modalMatrixRow').modal('show');
    });

    $(document).on('click', '.btn-edit-matrix-header', function() {
        let btn       = $(this);
        let lbl       = btn.attr('data-label') || 'Sample / Label';
        let curLvl    = parseInt(btn.attr('data-level') || '0', 10) || 0;
        let rawStd    = btn.attr('data-raw-std') || '';
        let tIdx      = btn.attr('data-table-index') || '';
        let isMulti   = btn.attr('data-is-multi-group') || '0';
        let choicesRaw = btn.attr('data-level-choices') || '[]';
        let choices   = [];
        try { choices = JSON.parse(choicesRaw); } catch (e) { choices = []; }

        $('#matrixRowMode').val('edit_header');
        $('#matrixOldLabel').val(lbl);
        $('#matrixRowLabel').val(lbl);
        $('#matrixHeaderTableIdx').val(tIdx);
        $('#matrixHeaderRawStd').val(rawStd);
        $('#matrixHeaderIsMulti').val(isMulti);
        $('#boxMatrixAfterRow').addClass('d-none');

        let selLvl = $('#matrixHeaderLevel');
        selLvl.empty();
        if (Array.isArray(choices) && choices.length > 0) {
            choices.forEach(function(ch) {
                selLvl.append($('<option>').val(String(ch.level)).text(ch.text));
            });
        } else {
            selLvl
                .append('<option value="0">Tingkat 1 — Di Luar Grup Induk (Paling Atas / Sejajar)</option>')
                .append('<option value="1">Tingkat 2 — Di Bawah Grup Induk Pertama</option>')
                .append('<option value="2">Tingkat 3 — Di Bawah Sub-Grup Tingkat 2</option>');
        }
        selLvl.val(String(curLvl));
        if (selLvl.val() === null) selLvl.val('0');
        $('#boxMatrixHeaderLevel').removeClass('d-none');

        $('#modalMatrixRowTitle').text('Ubah Nama & Tingkat Header: ' + lbl);
        $('#modalMatrixRow').modal('show');
    });

    $('#formMatrixRow').submit(function(e) {
        e.preventDefault();
        let btn = $('#btnSaveMatrixRow');
        btn.prop('disabled', true).text('Menyimpan...');

        $.ajax({
            url: "<?= base_url('form-builder/row-save') ?>",
            type: "POST",
            data: {
                revision_id: currentRevisionId,
                mode: $('#matrixRowMode').val(),
                old_label: $('#matrixOldLabel').val(),
                row_label: $('#matrixRowLabel').val(),
                after_row: $('#matrixAfterRow').val(),
                header_level: $('#matrixHeaderLevel').val() || 0,
                table_index: $('#matrixHeaderTableIdx').val() || '',
                old_raw_std: $('#matrixHeaderRawStd').val() || '',
                is_multi_group: $('#matrixHeaderIsMulti').val() || '0'
            },
            dataType: "json",
            success: function(res) {
                btn.prop('disabled', false).html('<i class="fas fa-check"></i> Simpan');
                if (res.status === 'success') {
                    $('#modalMatrixRow').modal('hide');
                    loadTableData(false);
                } else {
                    alert(res.message || 'Gagal menyimpan baris.');
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html('<i class="fas fa-check"></i> Simpan');
                console.error(xhr.responseText);
                alert('Gagal menyimpan baris matriks.');
            }
        });
    });

    $(document).on('click', '.btn-delete-matrix-row', function() {
        let lbl = $(this).data('label');
        if (confirm('Yakin ingin menghapus seluruh baris "' + lbl + '" beserta semua kotak input di baris tersebut?')) {
            $.ajax({
                url: "<?= base_url('form-builder/row-delete') ?>",
                type: "POST",
                data: { revision_id: currentRevisionId, row_label: lbl },
                dataType: "json",
                success: function() {
                    loadTableData(false);
                }
            });
        }
    });

    $(document).on('click', '.btn-move-matrix-row', function() {
        let lbl = $(this).data('label');
        let dir = $(this).data('dir');$.ajax({
            url: "<?= base_url('form-builder/row-move') ?>",
            type: "POST",
            data: { revision_id: currentRevisionId, row_label: lbl, direction: dir },
            dataType: "json",
            success: function() {
                loadTableData(false);
            }
        });
    });

    $('#btnUpRevisi').click(function() {
        if (window.currentIsLatestRevision === false) {
            alert('Kenaikan revisi hanya diizinkan dari Revisi Aktif Terbaru (bukan dari Mode Arsip)!');
            return;
        }
        if (confirm('PERINGATAN ISO: Anda yakin ingin menaikkan Revisi? Template revisi saat ini akan dikunci untuk riwayat dokumen lama, dan Anda akan mengedit salinan Revisi terbaru.')) {
            $.ajax({
                url: "<?= base_url('form-builder/up-revisi') ?>",
                type: "POST",
                data: { revision_id: currentRevisionId },
                dataType: "json",
                success: function(res) {
                    alert(res.message);
                    if (res.status === 'success') {
                        loadTableData(false);
                    }
                }
            });
        }
    });

    // ==========================================================
    // PENGATURAN TEMPLATE & KOLOM SISTEM HISTORY (STARTUP MENURUN, STARTUP MENDATAR, PRODUCTION, FOREGOING)
    // ==========================================================
    const HC_VERTICAL_MODES   = ['vertical_standard', 'vertical_full', 'vertical_compact', 'vertical_custom'];
    const HC_HORIZONTAL_MODES = ['monthly_1x', 'monthly_shift', 'horizontal_custom'];
    let hcActiveCategory      = 'startup_vertical';

    function getHcCategoryGroup(rawKat) {
        let k = String(rawKat || '').toLowerCase().trim();
        if (k === 'production') return 'production';
        if (k === 'foregoing') return 'foregoing';
        if (k === 'startup_horizontal') return 'startup_horizontal';
        return 'startup_vertical';
    }

    function isHcStartupForm(rawKat) {
        let k = String(rawKat || '').toLowerCase().trim();
        return (k === 'startup' || k === 'startup_horizontal' || k === 'startup_vertical');
    }

    function getCurrentRawKategori() {
        return String((window.currentRevision && window.currentRevision.kategori_form) ? window.currentRevision.kategori_form : ($('#docTypeSelect').val() || 'startup')).toLowerCase().trim();
    }

    function getCurrentHcCategoryGroup() {
        let rawKat = getCurrentRawKategori();
        if (!isHcStartupForm(rawKat)) {
            return getHcCategoryGroup(rawKat);
        }
        return (hcActiveCategory === 'startup_horizontal') ? 'startup_horizontal' : 'startup_vertical';
    }

    const HC_CATEGORY_META = {
        startup_vertical: {
            label: 'Startup Menurun',
            badgeText: 'KATEGORI: STARTUP MENURUN',
            badgeCls: 'bg-info text-dark',
            isVertical: true,
            leftHint: '',
            rightHint: '',
            cards: [
                {
                    mode: 'default',
                    title: 'Default Menurun (Standar)',
                    titleCls: 'text-dark',
                    desc: 'Standar vertikal 7 hari: Tanggal di atas, parameter turun ke bawah, <b>Operator, Checked, &amp; Note #</b> di bawah.'
                },
                {
                    mode: 'vertical_full',
                    title: 'Menurun Lengkap (+ Status &amp; Jam)',
                    titleCls: 'text-primary',
                    desc: 'Pola <b>Burn In / Die Bonding</b>: Tanggal + Hari di atas; <b>Operator, Checked, Status Approval, Time, &amp; Note #</b> di bawah.'
                },
                {
                    mode: 'vertical_compact',
                    title: 'Menurun Ringkas (Operator &amp; Note)',
                    titleCls: 'text-success',
                    desc: 'Hemat tinggi halaman (tanpa Checked/Status/Time), hanya menampilkan baris <b>Operator</b> &amp; <b>Note #</b> di bawah.'
                },
                {
                    mode: 'vertical_custom',
                    title: 'Custom Baris Menurun',
                    titleCls: 'text-dark',
                    desc: 'Bebas pilih baris info atas (<b>Hari, Shift/Group, Mch. No., Model, Lot No.</b>) &amp; baris footer bawah.'
                }
            ],
            presets: {
                default: {
                    template_mode: 'default',
                    vertical_header_rows: ['date'],
                    vertical_footer_rows: ['operator', 'checked', 'note'],
                    check_item_header: 'Start Up Check Item',
                    vertical_result_header: 'Hasil Start Up Check',
                    day_lang: 'id'
                },
                vertical_standard: {
                    template_mode: 'vertical_standard',
                    vertical_header_rows: ['date'],
                    vertical_footer_rows: ['operator', 'checked', 'note'],
                    check_item_header: 'Start Up Check Item',
                    vertical_result_header: 'Hasil Start Up Check',
                    day_lang: 'id'
                },
                vertical_full: {
                    template_mode: 'vertical_full',
                    vertical_header_rows: ['date', 'day'],
                    vertical_footer_rows: ['operator', 'checked', 'status', 'time', 'note'],
                    check_item_header: 'Start Up Check Item',
                    vertical_result_header: 'Hasil Start Up Check',
                    day_lang: 'id'
                },
                vertical_compact: {
                    template_mode: 'vertical_compact',
                    vertical_header_rows: ['date'],
                    vertical_footer_rows: ['operator', 'note'],
                    check_item_header: 'Start Up Check Item',
                    vertical_result_header: 'Hasil Start Up Check',
                    day_lang: 'id'
                },
                vertical_custom: {
                    template_mode: 'vertical_custom',
                    vertical_header_rows: ['date', 'day'],
                    vertical_footer_rows: ['operator', 'checked', 'note'],
                    check_item_header: 'Start Up Check Item',
                    vertical_result_header: 'Hasil Start Up Check',
                    day_lang: 'id'
                }
            }
        },
        startup_horizontal: {
            label: 'Startup Mendatar',
            badgeText: 'KATEGORI: STARTUP MENDATAR',
            badgeCls: 'bg-success text-white',
            isVertical: false,
            leftHint: '<i class="fas fa-lightbulb text-warning"></i> Pada template bulanan Startup, <b>Mch. No.</b> otomatis tampil di <b>Kop Surat atas</b> (tidak perlu dicentang di tabel).',
            rightHint: '<i class="fas fa-check-circle text-success"></i> Rekomendasi standar pabrik (<code>FF-D2-006</code> &amp; <code>FF-CS-002</code>): centang <b>Operator</b> dan <b>Checked</b> di sebelah kanan.',
            cards: [
                {
                    mode: 'default',
                    title: 'Default Startup Mendatar',
                    titleCls: 'text-dark',
                    desc: 'Standar horizontal 6 kolom sistem (<code>No. | Date | Mch. No. | Shift/Group | Operator | Status</code>) &rarr; Parameter.'
                },
                {
                    mode: 'monthly_1x',
                    title: 'Log Bulanan 1–31 (1x/Hari)',
                    titleCls: 'text-primary',
                    desc: 'Pola <b>FF-D2-006 / SL-D2-006 / SL-MK-002</b>: 2 bulan berdampingan (1–31) + kotak <code>Contents:</code> di kanan.'
                },
                {
                    mode: 'monthly_shift',
                    title: 'Log Bulanan Split &times; Shift A/B/C',
                    titleCls: 'text-success',
                    desc: 'Pola <b>FF-CS-002 / FF-VI-002 / FF-LC-002 / FF-TC-002</b>: Split 1–16 | 17–31 &times; 3 Shift + legenda.'
                },
                {
                    mode: 'horizontal_custom',
                    title: 'Mendatar Custom (Transaksi)',
                    titleCls: 'text-dark',
                    desc: 'Tabel daftar per submit (tanpa kalender 1–31), bebas pilih kolom sistem Kiri &amp; Kanan.'
                }
            ],
            presets: {
                default: {
                    template_mode: 'default',
                    left_cols: ['no', 'date', 'machno', 'shift_group', 'operator', 'status'],
                    right_cols: [],
                    use_letter_codes: false, show_contents_box: false, contents_title: 'Contents :', contents_position: 'bottom',
                    split_day: 16, two_months_side_by_side: false, day_lang: 'id', check_item_header: 'Start Up Check Item', time_label: ''
                },
                monthly_1x: {
                    template_mode: 'monthly_1x',
                    left_cols: ['date', 'day'],
                    right_cols: ['operator', 'checked'],
                    use_letter_codes: true, show_contents_box: true, contents_title: 'Contents :', contents_position: 'right',
                    split_day: 16, two_months_side_by_side: true, day_lang: 'id', check_item_header: 'Start Up Check Item', time_label: '1 kali / Hari'
                },
                monthly_shift: {
                    template_mode: 'monthly_shift',
                    left_cols: ['date', 'day', 'shift'],
                    right_cols: ['operator', 'checked'],
                    use_letter_codes: true, show_contents_box: true, contents_title: 'Start up check item :', contents_position: 'right',
                    split_day: 16, two_months_side_by_side: false, day_lang: 'id', check_item_header: 'Start Up Check Item', time_label: '1 kali / Shift'
                },
                horizontal_custom: {
                    template_mode: 'horizontal_custom',
                    left_cols: ['no', 'date', 'day', 'shift'],
                    right_cols: ['operator', 'checked'],
                    use_letter_codes: false, show_contents_box: false, contents_title: 'Contents :', contents_position: 'bottom',
                    split_day: 16, two_months_side_by_side: false, day_lang: 'id', check_item_header: 'Start Up Check Item', time_label: ''
                }
            }
        },
        production: {
            label: 'Production',
            badgeText: 'KATEGORI: PRODUCTION',
            badgeCls: 'bg-warning text-dark',
            leftHint: '<i class="fas fa-lightbulb text-warning"></i> Centang <b>Operator Finish</b> &amp; <b>Shift/Group Finish</b> untuk proses 2-shift / estafet lot, atau aktifkan <b>Time (IN / OUT)</b> untuk jam mulai-selesai.',
            rightHint: '<i class="fas fa-check-circle text-success"></i> Rekomendasi lembar Production/QC: tambahkan <b>Checked</b> atau <b>Note</b> di sisi kanan agar kolom tanda tangan/approval rapi.',
            cards: [
                {
                    mode: 'default',
                    title: 'Default Production',
                    titleCls: 'text-dark',
                    desc: 'Standar sistem: <code>No. | Operator | Shift/Group | Mch. No. | Model | Lot No. | Date | Time (IN/OUT)</code> &rarr; Parameter.'
                },
                {
                    mode: 'prod_start_finish',
                    title: 'Start &amp; Finish (2 Operator)',
                    titleCls: 'text-primary',
                    desc: 'Menampilkan <b>Operator Start</b>, <b>Operator Finish</b>, <b>Shift/Group Finish</b>, <b>Time IN/OUT</b> + <b>Checked</b> di kanan.'
                },
                {
                    mode: 'prod_compact_qc',
                    title: 'Ringkas / QC Inspection',
                    titleCls: 'text-success',
                    desc: 'Hemat lebar (tanpa Time IN/OUT) cocok untuk form QC lebar seperti <code>WBQC / VI / DB2QC</code>, <b>Operator &amp; Checked</b> di kanan.'
                },
                {
                    mode: 'horizontal_custom',
                    title: 'Custom Kolom Production',
                    titleCls: 'text-dark',
                    desc: 'Bebas pilih &amp; kombinasikan sendiri kolom sistem Kiri &amp; Kanan tanpa mengubah struktur parameter Form Builder.'
                }
            ],
            presets: {
                default: {
                    template_mode: 'default',
                    left_cols: ['no', 'operator', 'shift_group', 'machno', 'model', 'lotno', 'date', 'time_in_out'],
                    right_cols: [],
                    day_lang: 'id', check_item_header: 'Production Control Item'
                },
                prod_start_finish: {
                    template_mode: 'prod_start_finish',
                    left_cols: ['no', 'operator', 'shift_group', 'operator_finish', 'shift_group_finish', 'machno', 'model', 'lotno', 'date', 'time_in_out'],
                    right_cols: ['checked'],
                    day_lang: 'id', check_item_header: 'Production Control Item'
                },
                prod_compact_qc: {
                    template_mode: 'prod_compact_qc',
                    left_cols: ['no', 'date', 'shift_group', 'machno', 'model', 'lotno'],
                    right_cols: ['operator', 'checked'],
                    day_lang: 'id', check_item_header: 'Inspection Item'
                },
                horizontal_custom: {
                    template_mode: 'horizontal_custom',
                    left_cols: ['no', 'operator', 'shift_group', 'machno', 'model', 'lotno', 'date', 'time_in_out'],
                    right_cols: ['checked'],
                    day_lang: 'id', check_item_header: 'Production Control Item'
                }
            }
        },
        foregoing: {
            label: 'Foregoing',
            badgeText: 'KATEGORI: FOREGOING',
            badgeCls: 'bg-success text-white',
            leftHint: '<i class="fas fa-lightbulb text-warning"></i> Seluruh kolom identitas kiri otomatis di-<i>merge</i> vertikal mengikuti jumlah baris Matriks 2D (<code>X, Y, Z, &theta;</code> / <code>Sample</code>).',
            rightHint: '<i class="fas fa-check-circle text-success"></i> Kolom kanan (<b>Operator</b>, <b>Checked</b>, <b>Note</b>) juga otomatis di-<i>merge</i> sejajar per lot pada Web, Excel, &amp; PDF.',
            cards: [
                {
                    mode: 'default',
                    title: 'Default Foregoing',
                    titleCls: 'text-dark',
                    desc: 'Standar sistem: <code>No. | Mch. No. | Model | Lot No. | Operator | Shift/Group | Date</code> &rarr; <code>Pos</code> &amp; Parameter.'
                },
                {
                    mode: 'fg_standard_checked',
                    title: 'Foregoing + Checked Kanan',
                    titleCls: 'text-primary',
                    desc: 'Tanggal &amp; Shift di kiri (<code>No. | Date | Shift/Group | Mch. No. | Model | Lot No.</code>), <b>Operator &amp; Checked</b> di kanan.'
                },
                {
                    mode: 'fg_compact',
                    title: 'Foregoing Ringkas (Per Mesin)',
                    titleCls: 'text-success',
                    desc: 'Hemat lebar tanpa kolom <code>Mch. No.</code> di tabel (cukup di Kop Surat), dilengkapi <b>Operator, Checked, &amp; Note</b> di kanan.'
                },
                {
                    mode: 'horizontal_custom',
                    title: 'Custom Kolom Foregoing',
                    titleCls: 'text-dark',
                    desc: 'Bebas pilih kolom sistem Kiri &amp; Kanan dengan tetap menjaga baris Matriks 2D (<code>Pos</code>) dan header bertingkat.'
                }
            ],
            presets: {
                default: {
                    template_mode: 'default',
                    left_cols: ['no', 'machno', 'model', 'lotno', 'operator', 'shift_group', 'date'],
                    right_cols: [],
                    day_lang: 'id', check_item_header: 'Foregoing Check Item'
                },
                fg_standard_checked: {
                    template_mode: 'fg_standard_checked',
                    left_cols: ['no', 'date', 'shift_group', 'machno', 'model', 'lotno'],
                    right_cols: ['operator', 'checked'],
                    day_lang: 'id', check_item_header: 'Foregoing Check Item'
                },
                fg_compact: {
                    template_mode: 'fg_compact',
                    left_cols: ['no', 'date', 'shift', 'model', 'lotno'],
                    right_cols: ['operator', 'checked', 'note'],
                    day_lang: 'id', check_item_header: 'Foregoing Check Item'
                },
                horizontal_custom: {
                    template_mode: 'horizontal_custom',
                    left_cols: ['no', 'machno', 'model', 'lotno', 'operator', 'shift_group', 'date'],
                    right_cols: ['checked'],
                    day_lang: 'id', check_item_header: 'Foregoing Check Item'
                }
            }
        }
    };

    const HC_COL_LABELS = {
        no: 'No.', date: 'Date', day: 'Day', shift: 'Shift', shift_group: 'Shift/Group',
        operator_finish: 'Operator Finish', shift_group_finish: 'Shift/Group Finish',
        time_in_out: 'Time (IN | OUT)',
        machno: 'Mch. No.', model: 'Model', lotno: 'Lot No.', operator: 'Operator',
        checked: 'Checked', status: 'Status Approval', time: 'Time', note: 'Note'
    };

    function parseHistoryConfigSafe(raw) {
        if (!raw) return null;
        if (typeof raw === 'object') return raw;
        try { return JSON.parse(raw); } catch (e) { return null; }
    }

    const HC_KOP_PRESETS = {
        standard: {
            preset: 'standard',
            custom_title: '',
            show_product_subtitle: true,
            company_lines: '',
            meta_fields: [
                { label: 'MACHINE No', source: 'machno', value: '', position: 'left_bottom' }
            ]
        },
        record_sheet: {
            preset: 'record_sheet',
            custom_title: '',
            show_product_subtitle: false,
            company_lines: '',
            meta_fields: [
                { label: 'Product', source: 'device', value: '', position: 'left_bottom' },
                { label: 'Process', source: 'static', value: '', position: 'left_bottom' },
                { label: 'Equipment No', source: 'machno', value: '', position: 'center_bottom' }
            ]
        },
        compact_center: {
            preset: 'compact_center',
            custom_title: '',
            show_product_subtitle: false,
            company_lines: '',
            meta_fields: [
                { label: 'Machine No', source: 'machno', value: '', position: 'left_bottom' },
                { label: 'Product', source: 'device', value: '', position: 'center_bottom' },
                { label: 'Process', source: 'process_name', value: '', position: 'center_bottom' }
            ]
        },
        custom: {
            preset: 'custom',
            custom_title: '',
            show_product_subtitle: true,
            company_lines: '',
            meta_fields: [
                { label: 'MACHINE No', source: 'machno', value: '', position: 'left_bottom' }
            ]
        }
    };

    function cloneKopPreset(key) {
        let p = HC_KOP_PRESETS[key] || HC_KOP_PRESETS.standard;
        return JSON.parse(JSON.stringify(p));
    }

    function hasCustomKopJs(kop) {
        if (!kop || typeof kop !== 'object') return false;
        if ((kop.preset || 'standard') !== 'standard') return true;
        if ((kop.custom_title || '').trim() !== '') return true;
        if (kop.show_product_subtitle === false) return true;
        if ((kop.company_lines || '').trim() !== '') return true;
        let mf = Array.isArray(kop.meta_fields) ? kop.meta_fields : [];
        if (mf.length !== 1) return true;
        let f0 = mf[0] || {};
        return f0.label !== 'MACHINE No' || f0.source !== 'machno' || (f0.value || '') !== '' || f0.position !== 'left_bottom';
    }

    function kopEscAttr(str) {
        return String(str === null || str === undefined ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function getKopParamOptions() {
        let opts = [];
        let seen = {};
        let walk = function(nodes, path) {
            (nodes || []).forEach(function(n) {
                let nm = String(n.nama_parameter || '').replace(/\s+/g, ' ').trim();
                let nextPath = path ? (path + ' > ' + nm) : nm;
                let kids = Array.isArray(n.children) ? n.children : [];
                if (kids.length > 0) {
                    walk(kids, nextPath);
                } else {
                    let col = String(n.kolom_db || '').trim().toLowerCase();
                    if (col && !seen[col]) {
                        seen[col] = true;
                        opts.push({ col: col, label: (nextPath || col) + ' [' + col + ']' });
                    }
                }
            });
        };
        walk(window.currentTreeParams || [], '');
        return opts;
    }

    function buildKopFieldRowHtml(field) {
        field = field || { label: '', source: 'static', value: '', position: 'left_bottom' };
        let lbl = kopEscAttr(field.label || '');
        let src = field.source || 'static';
        let rawVal = String(field.value || '').trim();
        let val = kopEscAttr(rawVal);
        let pos = field.position || 'left_bottom';
        let isStatic = (src === 'static');
        let isParam  = (src === 'param_col');

        let paramOptsHtml = '<option value="">-- Pilih Parameter Form --</option>';
        let paramOpts = getKopParamOptions();
        let foundSelected = false;
        paramOpts.forEach(function(po) {
            let sel = (isParam && rawVal.toLowerCase() === po.col) ? ' selected' : '';
            if (sel) foundSelected = true;
            paramOptsHtml += '<option value="' + kopEscAttr(po.col) + '"' + sel + '>' + kopEscAttr(po.label) + '</option>';
        });
        if (isParam && rawVal !== '' && !foundSelected) {
            paramOptsHtml += '<option value="' + kopEscAttr(rawVal.toLowerCase()) + '" selected>Kolom [' + kopEscAttr(rawVal.toLowerCase()) + ']</option>';
        }

        return '<tr class="hc-kop-field-row">' +
            '<td><input type="text" class="form-control form-control-sm hc-kop-f-label" value="' + lbl + '" placeholder="Cth: Equipment No"></td>' +
            '<td><select class="form-select form-select-sm hc-kop-f-source">' +
                '<option value="machno"' + (src === 'machno' ? ' selected' : '') + '>Auto: Mesin / Equipment No</option>' +
                '<option value="device"' + (src === 'device' ? ' selected' : '') + '>Auto: Product / Device</option>' +
                '<option value="process_name"' + (src === 'process_name' ? ' selected' : '') + '>Auto: Nama Proses</option>' +
                '<option value="static"' + (src === 'static' ? ' selected' : '') + '>Teks Manual (Tetap)</option>' +
                '<option value="param_col"' + (src === 'param_col' ? ' selected' : '') + '>Dari Input Operator (Parameter Form)</option>' +
            '</select></td>' +
            '<td>' +
                '<input type="text" class="form-control form-control-sm hc-kop-f-value' + (isParam ? ' d-none' : '') + '" value="' + (isParam ? '' : val) + '" ' +
                    (isStatic ? 'placeholder="Ketik tetap (cth: Wire Bonding)"' : 'disabled placeholder="Otomatis dari sistem"') + '>' +
                '<select class="form-select form-select-sm hc-kop-f-param' + (isParam ? '' : ' d-none') + '">' + paramOptsHtml + '</select>' +
            '</td>' +
            '<td><select class="form-select form-select-sm hc-kop-f-pos">' +
                '<option value="left_bottom"' + (pos === 'left_bottom' ? ' selected' : '') + '>Kiri Bawah</option>' +
                '<option value="center_bottom"' + (pos === 'center_bottom' ? ' selected' : '') + '>Tengah Bawah (Rata Tengah)</option>' +
                '<option value="right_info"' + (pos === 'right_info' ? ' selected' : '') + '>Kanan (Info Dok)</option>' +
            '</select></td>' +
            '<td class="text-center text-nowrap">' +
                '<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-1 btn-kop-up" title="Naik"><i class="fas fa-arrow-up"></i></button> ' +
                '<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-1 btn-kop-down" title="Turun"><i class="fas fa-arrow-down"></i></button> ' +
                '<button type="button" class="btn btn-outline-danger btn-sm py-0 px-1 btn-kop-del" title="Hapus"><i class="fas fa-trash"></i></button>' +
            '</td>' +
        '</tr>';
    }

    function renderKopFieldsRows(metaFields) {
        let tbody = $('#hcKopFieldsTbody');
        tbody.empty();
        let list = Array.isArray(metaFields) ? metaFields : [];
        if (list.length === 0) {
            tbody.append('<tr class="hc-kop-empty-row"><td colspan="5" class="text-center text-muted py-2">Belum ada field identitas kop. Klik <b>+ Tambah Field Kop</b> jika ingin menambahkan.</td></tr>');
            return;
        }
        list.forEach(function(f) {
            tbody.append(buildKopFieldRowHtml(f));
        });
    }

    function collectKopConfigFromModal() {
        let preset = $('input.hc-kop-preset-radio:checked').val() || 'standard';
        let customTitle = ($('#hcKopCustomTitle').val() || '').trim();
        let showSub = $('#hcKopShowSubtitle').is(':checked');
        let compLines = ($('#hcKopCompanyLines').val() || '').trim();
        let fields = [];
        $('#hcKopFieldsTbody tr.hc-kop-field-row').each(function() {
            let lbl = ($(this).find('.hc-kop-f-label').val() || '').trim();
            let src = $(this).find('.hc-kop-f-source').val() || 'static';
            let val = (src === 'param_col')
                ? ($(this).find('.hc-kop-f-param').val() || '').trim()
                : ($(this).find('.hc-kop-f-value').val() || '').trim();
            let pos = $(this).find('.hc-kop-f-pos').val() || 'left_bottom';
            if (lbl === '' && val === '' && src === 'static') return;
            fields.push({ label: lbl, source: src, value: val, position: pos });
        });
        return {
            preset: preset,
            custom_title: customTitle,
            show_product_subtitle: showSub,
            company_lines: compLines,
            meta_fields: fields
        };
    }

    function applyKopConfigToModal(kopRaw, multiMachMode) {
        let basePreset = (kopRaw && kopRaw.preset && HC_KOP_PRESETS[kopRaw.preset]) ? kopRaw.preset : 'standard';
        let def = cloneKopPreset(basePreset);
        let kop = Object.assign({}, def, kopRaw || {});
        if (!Array.isArray(kop.meta_fields)) {
            kop.meta_fields = def.meta_fields;
        }

        $('input.hc-kop-preset-radio[value="' + basePreset + '"]').prop('checked', true);
        $('.hc-kop-preset-card').removeClass('border-primary border-2 shadow-sm bg-light');
        $('.hc-kop-preset-card[data-kop-preset="' + basePreset + '"]').addClass('border-primary border-2 shadow-sm bg-light');

        $('#hcKopCustomTitle').val(kop.custom_title || '');
        $('#hcKopShowSubtitle').prop('checked', kop.show_product_subtitle !== false);
        $('#hcKopCompanyLines').val(kop.company_lines || '');
        renderKopFieldsRows(kop.meta_fields);

        $('#hcMultiMachineMode').val(multiMachMode || 'auto');
        renderKopLivePreview();
    }

    function renderKopLivePreview() {
        let kop = collectKopConfigFromModal();
        let sampleDev  = ($('#selectDevice option:selected').text() || 'Frame Laser 1.8').trim();
        let sampleProc = ($('#selectProcess option:selected').text() || 'Nama Proses').replace(/^\([^)]*\)\s*/, '').trim();
        let sampleMach = 'MC-01';
        let isCustom   = hasCustomKopJs(kop);

        let badgeMap = {
            standard: 'Standar FTI',
            record_sheet: 'Record Sheet (EG-LS)',
            compact_center: 'Info Tengah Ringkas',
            custom: 'Custom Bebas'
        };
        let badgeTxt = badgeMap[kop.preset] || 'Custom';
        if (kop.preset === 'standard' && isCustom) badgeTxt = 'Standar (Dimodifikasi)';
        $('#hcKopPresetBadge').text(badgeTxt);

        let hasDevMeta = false;
        let leftBot = [], centerBot = [], rightExtra = [];
        (kop.meta_fields || []).forEach(function(f) {
            if (f.source === 'device' || /product|device/i.test(f.label || '')) hasDevMeta = true;
            let v = '-';
            if (f.source === 'machno') v = sampleMach;
            else if (f.source === 'device') v = sampleDev;
            else if (f.source === 'process_name') v = sampleProc;
            else if (f.source === 'param_col') v = (f.value || '').trim() ? ('[Isian ' + f.value + ']') : '(pilih parameter)';
            else v = (f.value || '').trim() || '(isi teks tetap)';
            let txt = f.label ? (f.label + ' : ' + v) : v;
            if (f.position === 'center_bottom') centerBot.push(txt);
            else if (f.position === 'right_info') rightExtra.push({ label: f.label || 'Info', value: v });
            else leftBot.push(txt);
        });

        let baseComp = (kop.company_lines || '').trim() || "PT. FOXCONN TECHNOLOGIES INDONESIA\nProduction Engineering Department\nProcess Engineering Section";
        if (!isCustom || (kop.preset === 'standard' && !hasDevMeta && !(kop.company_lines || '').trim())) {
            baseComp += "\n" + sampleDev;
        }
        let titleTxt = (kop.custom_title || '').trim() || sampleProc;
        let subTxt   = kop.show_product_subtitle ? ('(' + sampleDev + ')') : '';

        let escHtml = function(s) { return $('<div>').text(String(s || '')).html(); };
        let leftBotHtml   = leftBot.map(function(l) { return '<div>' + escHtml(l) + '</div>'; }).join('');
        let centerBotHtml = centerBot.map(function(l) { return '<div>' + escHtml(l) + '</div>'; }).join('');
        let rightExtHtml  = rightExtra.map(function(r) { return '<div><b>' + escHtml(r.label) + ':</b> ' + escHtml(r.value) + '</div>'; }).join('');

        let html =
            '<div class="row g-0" style="font-size:0.75rem;">' +
                '<div class="col-md-4 border-end border-dark d-flex flex-column justify-content-between">' +
                    '<div class="p-2 fw-bold" style="white-space:pre-line; line-height:1.3;">' + escHtml(baseComp) + '</div>' +
                    (leftBotHtml ? '<div class="p-2 border-top border-dark fw-bold bg-light" style="line-height:1.3;">' + leftBotHtml + '</div>' : '') +
                '</div>' +
                '<div class="col-md-5 border-end border-dark d-flex flex-column justify-content-between text-center">' +
                    '<div class="p-2 d-flex flex-column justify-content-center flex-grow-1">' +
                        '<div class="fw-bold text-uppercase" style="font-size:0.88rem; text-decoration:underline;">' + escHtml(titleTxt) + '</div>' +
                        (subTxt ? '<div class="text-muted fw-semibold">' + escHtml(subTxt) + '</div>' : '') +
                    '</div>' +
                    (centerBotHtml ? '<div class="p-2 border-top border-dark fw-bold bg-light text-center" style="line-height:1.3;">' + centerBotHtml + '</div>' : '') +
                '</div>' +
                '<div class="col-md-3 p-2" style="line-height:1.35;">' +
                    '<div><b>Doc No:</b> XX-XX-001</div>' +
                    '<div><b>Revisi:</b> 00</div>' +
                    '<div><b>Berlaku:</b> 16 Des 2026</div>' +
                    rightExtHtml +
                    '<div class="mt-1 pt-1 border-top text-center text-muted"><b>Checked / Approval</b></div>' +
                '</div>' +
            '</div>';

        $('#hcKopLivePreview').html(html);
    }

    // ==========================================================
    // HELPER KONFIGURASI MULTI-HALAMAN CHECKSHEET (SECTION 5)
    // ==========================================================
    function getDefaultMultiPageConfigJs() {
        return {
            enabled: false,
            excel_mode: 'same_sheet',
            page1_sheet_name: '',
            split_tables_as_pages: false,
            table_pages: {},
            linked_processes: []
        };
    }

    function hasExplicitTablePage2PlusJs(mpCfg) {
        if (!mpCfg || !mpCfg.table_pages || typeof mpCfg.table_pages !== 'object') return false;
        let keys = Object.keys(mpCfg.table_pages);
        for (let i = 0; i < keys.length; i++) {
            let tp = mpCfg.table_pages[keys[i]];
            if (tp && parseInt(tp.page, 10) >= 2) return true;
        }
        return false;
    }

    function hasActiveMultiPageJs(mpCfg) {
        if (!mpCfg || typeof mpCfg !== 'object') return false;
        return !!mpCfg.enabled && (
            !!mpCfg.split_tables_as_pages ||
            hasExplicitTablePage2PlusJs(mpCfg) ||
            (Array.isArray(mpCfg.linked_processes) && mpCfg.linked_processes.length > 0)
        );
    }

    function getNonStackedExtraTablesJs() {
        let tree = Array.isArray(window.currentTreeParams) ? window.currentTreeParams : [];
        let rev  = window.currentRevision || {};
        let hc   = parseHistoryConfigSafe(rev.history_config) || {};
        let stacked = (hc && hc.stacked_tables && typeof hc.stacked_tables === 'object') ? hc.stacked_tables : {};
        let byIdx = {};
        tree.forEach(function(n) {
            let ti = parseInt(n.table_index, 10) || 1;
            if (!byIdx[ti]) byIdx[ti] = [];
            byIdx[ti].push(n);
        });
        let extras = [];
        Object.keys(byIdx).map(function(k) { return parseInt(k, 10); }).sort(function(a, b) { return a - b; }).forEach(function(ti) {
            if (ti < 2) return;
            if (stacked[String(ti)] && stacked[String(ti)].parent_group) return;
            let firstNm = (byIdx[ti][0] && byIdx[ti][0].nama_parameter) ? String(byIdx[ti][0].nama_parameter) : ('Bagian ' + ti);
            extras.push({ table_index: ti, name: firstNm });
        });
        return extras;
    }

    function renderMpTablePagesRows(tablePagesMap) {
        tablePagesMap = (tablePagesMap && typeof tablePagesMap === 'object') ? tablePagesMap : {};
        let extras = getNonStackedExtraTablesJs();
        let splitOn = $('#hcMpSplitTables').is(':checked');
        let infoEl = $('#hcMpTablePagesInfo');
        let wrapEl = $('#hcMpTablePagesWrap');
        let tbody  = $('#hcMpTablePagesTbody');
        tbody.empty();

        if (extras.length === 0) {
            infoEl.html('<i class="fas fa-info-circle text-muted"></i> Form ini saat ini baru memiliki <b>Tabel 1</b> (atau Tabel 2+ sedang dilipat). Jika ingin memisah parameter form ini jadi 2 halaman, klik tombol <b>+ Tambah Tabel Baru</b> di Visual Builder dan langsung pilih halaman tujuannya.');
            wrapEl.addClass('d-none');
            return;
        }

        infoEl.html('<i class="fas fa-check-circle text-success"></i> Terdeteksi <b>' + extras.length + ' tabel tambahan</b> (' + extras.map(function(e) { return 'Tabel ' + e.table_index; }).join(', ') + '). Anda dapat mengatur nomor halaman masing-masing tabel di bawah ini (atau aktifkan saklar di atas untuk otomatis pisah semua).');
        wrapEl.removeClass('d-none');

        extras.forEach(function(ex, idx) {
            let meta = tablePagesMap[String(ex.table_index)] || {};
            let curPage = parseInt(meta.page, 10) || (splitOn ? (idx + 2) : 1);
            if (curPage < 1) curPage = 1;
            let defLbl = 'Hal ' + (curPage >= 2 ? curPage : (idx + 2));

            let pageOpts = '<option value="1"' + (curPage === 1 ? ' selected' : '') + '>Hal 1 (Gabung)</option>';
            for (let p = 2; p <= 10; p++) {
                pageOpts += '<option value="' + p + '"' + (curPage === p ? ' selected' : '') + '>Halaman ' + p + '</option>';
            }

            let tr = '<tr class="hc-mp-tbl-row" data-table-index="' + ex.table_index + '">' +
                '<td class="fw-bold small">Tabel ' + ex.table_index + ': ' + kopEscAttr(ex.name) + '</td>' +
                '<td><select class="form-select form-select-sm hc-mp-tbl-page">' + pageOpts + '</select></td>' +
                '<td><input type="text" class="form-control form-control-sm hc-mp-tbl-label" maxlength="31" value="' + kopEscAttr(meta.label || '') + '" placeholder="' + defLbl + '"' + (curPage === 1 ? ' disabled' : '') + '></td>' +
                '<td><input type="text" class="form-control form-control-sm hc-mp-tbl-title" maxlength="200" value="' + kopEscAttr(meta.custom_title || '') + '" placeholder="Kosong = ikut Kop utama"' + (curPage === 1 ? ' disabled' : '') + '></td>' +
                '</tr>';
            tbody.append(tr);
        });
    }

    function buildMpLinkedRowHtml(lp) {
        lp = lp || {};
        let curCode = String(lp.process_code || '').trim();
        let procs   = Array.isArray(window.fbDeviceProcesses) ? window.fbDeviceProcesses : [];
        let optsHtml = '<option value="">-- Pilih Proses Pasangan --</option>';
        let foundCur = false;
        procs.forEach(function(p) {
            let pc = String(p.process_code || '');
            let isSel = (curCode !== '' && pc.toLowerCase() === curCode.toLowerCase());
            if (isSel) foundCur = true;
            let star  = p.same_docno ? '★ [No. Dok Sama] ' : '';
            let tag   = String(p.doc_type || 'production').toUpperCase();
            let docT  = p.docno ? (' [' + p.docno + ']') : '';
            let text  = star + pc.toUpperCase() + ' (' + tag + ') — ' + (p.name || pc) + docT;
            optsHtml += '<option value="' + kopEscAttr(pc) + '" data-doc-type="' + kopEscAttr(p.doc_type || 'production') + '"' + (isSel ? ' selected' : '') + '>' + kopEscAttr(text) + '</option>';
        });
        if (curCode !== '' && !foundCur) {
            let infType = lp.doc_type || 'foregoing';
            optsHtml += '<option value="' + kopEscAttr(curCode) + '" data-doc-type="' + kopEscAttr(infType) + '" selected>' + kopEscAttr(curCode.toUpperCase() + ' (' + infType.toUpperCase() + ')') + '</option>';
        }

        return '<tr class="hc-mp-linked-row">' +
            '<td><select class="form-select form-select-sm hc-mp-lp-proc">' + optsHtml + '</select></td>' +
            '<td><input type="text" class="form-control form-control-sm hc-mp-lp-label" maxlength="31" value="' + kopEscAttr(lp.label || '') + '" placeholder="Cth: Hal 2"></td>' +
            '<td><input type="text" class="form-control form-control-sm hc-mp-lp-title" maxlength="200" value="' + kopEscAttr(lp.custom_title || '') + '" placeholder="Kosong = ikut Kop proses"></td>' +
            '<td class="text-center text-nowrap">' +
                '<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-1 btn-mp-up" title="Naikkan">&uarr;</button> ' +
                '<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-1 btn-mp-down" title="Turunkan">&darr;</button> ' +
                '<button type="button" class="btn btn-outline-danger btn-sm py-0 px-1 btn-mp-del" title="Hapus"><i class="fas fa-times"></i></button>' +
            '</td>' +
        '</tr>';
    }

    function renderMpLinkedRows(linkedArr) {
        let tbody = $('#hcMpLinkedTbody');
        tbody.empty();
        if (!Array.isArray(linkedArr) || linkedArr.length === 0) {
            tbody.append('<tr class="hc-mp-linked-empty"><td colspan="4" class="text-center text-muted small py-2">Belum ada proses pasangan dilampirkan. Klik <b>+ Tambah Proses Pasangan</b> untuk melampirkan Hal 2 dari proses lain.</td></tr>');
            return;
        }
        linkedArr.forEach(function(lp) {
            tbody.append(buildMpLinkedRowHtml(lp));
        });
    }

    function collectMultiPageConfigFromModal() {
        let enabled    = $('#hcMpEnabled').is(':checked');
        let excelMode  = $('input.hc-mp-mode-radio:checked').val() || 'same_sheet';
        let page1Name  = ($('#hcMpPage1SheetName').val() || '').trim().substring(0, 31);
        let splitTbls  = $('#hcMpSplitTables').is(':checked');
        let tablePages = {};
        $('#hcMpTablePagesTbody tr.hc-mp-tbl-row').each(function() {
            let ti    = String($(this).attr('data-table-index') || '');
            let pNum  = parseInt($(this).find('.hc-mp-tbl-page').val(), 10) || 1;
            let lbl   = ($(this).find('.hc-mp-tbl-label').val() || '').trim().substring(0, 31);
            let title = ($(this).find('.hc-mp-tbl-title').val() || '').trim().substring(0, 200);
            if (ti && (pNum >= 2 || splitTbls || lbl !== '' || title !== '')) {
                tablePages[ti] = {
                    page: pNum,
                    label: (pNum >= 2) ? lbl : '',
                    custom_title: (pNum >= 2) ? title : ''
                };
            }
        });
        let linked = [];
        let seen   = {};
        $('#hcMpLinkedTbody tr.hc-mp-linked-row').each(function() {
            let sel   = $(this).find('.hc-mp-lp-proc');
            let pCode = (sel.val() || '').trim();
            if (!pCode || seen[pCode.toLowerCase()]) return;
            seen[pCode.toLowerCase()] = true;
            let dType = (sel.find('option:selected').attr('data-doc-type') || '').trim();
            if (!dType) {
                let seg = (pCode.toLowerCase().split('-')[1] || 'p');
                dType = (seg === 'f') ? 'foregoing' : ((seg === 's') ? 'startup' : 'production');
            }
            linked.push({
                process_code: pCode,
                doc_type: dType,
                label: ($(this).find('.hc-mp-lp-label').val() || '').trim().substring(0, 31),
                custom_title: ($(this).find('.hc-mp-lp-title').val() || '').trim().substring(0, 200)
            });
        });
        return {
            enabled: enabled,
            excel_mode: (excelMode === 'separate_sheet') ? 'separate_sheet' : 'same_sheet',
            page1_sheet_name: page1Name,
            split_tables_as_pages: splitTbls,
            table_pages: tablePages,
            linked_processes: linked
        };
    }

    function renderMpLiveSummary() {
        let mp = collectMultiPageConfigFromModal();
        let statusBadge = $('#hcMpStatusBadge');
        let wrap = $('#hcMpLiveSummary');
        wrap.empty();

        $('#hcMpOptionsWrap').toggleClass('d-none', !mp.enabled);
        $('.hc-mp-mode-card').removeClass('border-primary border-success border-2 shadow-sm');
        if (mp.excel_mode === 'separate_sheet') {
            $('.hc-mp-mode-card[data-mp-mode="separate_sheet"]').addClass('border-success border-2 shadow-sm');
        } else {
            $('.hc-mp-mode-card[data-mp-mode="same_sheet"]').addClass('border-primary border-2 shadow-sm');
        }

        let pageBuckets = { 1: { label: mp.page1_sheet_name || 'Hal 1', srcs: ['Tabel 1'] } };
        getNonStackedExtraTablesJs().forEach(function(ex, idx) {
            let meta = (mp.table_pages && mp.table_pages[String(ex.table_index)]) || {};
            let pNum = parseInt(meta.page, 10) || (mp.split_tables_as_pages ? (idx + 2) : 1);
            if (pNum < 1) pNum = 1;
            if (!pageBuckets[pNum]) {
                pageBuckets[pNum] = { label: meta.label || ('Hal ' + pNum), srcs: [] };
            } else if (pNum >= 2 && meta.label && pageBuckets[pNum].label === ('Hal ' + pNum)) {
                pageBuckets[pNum].label = meta.label;
            }
            pageBuckets[pNum].srcs.push('Tabel ' + ex.table_index);
        });

        let pages = [];
        Object.keys(pageBuckets).map(function(k) { return parseInt(k, 10); }).sort(function(a, b) { return a - b; }).forEach(function(pNum) {
            pages.push({
                label: pageBuckets[pNum].label,
                src: pageBuckets[pNum].srcs.join(' + ')
            });
        });
        (mp.linked_processes || []).forEach(function(lp) {
            pages.push({
                label: lp.label || ('Hal ' + (pages.length + 1)),
                src: lp.process_code.toUpperCase()
            });
        });

        if (!mp.enabled) {
            statusBadge.attr('class', 'badge bg-light text-dark').text('1 Halaman (Normal)');
            return;
        }

        if (pages.length <= 1) {
            statusBadge.attr('class', 'badge bg-warning text-dark').text('Aktif (Pilih Hal 2)');
            wrap.append('<span class="text-muted small">Aktifkan <b>5B (Pisah Tabel 2+)</b> atau tambahkan minimal 1 <b>Proses Pasangan (5C)</b> untuk membentuk Halaman 2.</span>');
            return;
        }

        let modeLbl = (mp.excel_mode === 'separate_sheet') ? (pages.length + ' Tab Excel') : ('1 Sheet (' + pages.length + ' Hal)');
        statusBadge.attr('class', 'badge bg-warning text-dark').text(modeLbl);

        if (mp.excel_mode === 'separate_sheet') {
            wrap.append('<span class="badge bg-success">Excel: ' + pages.length + ' Tab Terpisah</span>');
            pages.forEach(function(pg, i) {
                wrap.append('<span class="badge bg-light text-dark border">Tab ' + (i + 1) + ': ' + kopEscAttr(pg.label) + ' (' + kopEscAttr(pg.src) + ')</span>');
            });
        } else {
            let shNm = mp.page1_sheet_name || 'Sheet Utama';
            wrap.append('<span class="badge bg-primary">Excel: 1 Sheet "' + kopEscAttr(shNm) + '"</span>');
            pages.forEach(function(pg, i) {
                if (i > 0) wrap.append('<span class="text-muted small">&darr; Page Break &darr;</span>');
                wrap.append('<span class="badge bg-light text-dark border">' + kopEscAttr(pg.label) + ' (' + kopEscAttr(pg.src) + ')</span>');
            });
        }
        wrap.append('<span class="badge bg-danger ms-1">PDF: ' + pages.length + ' Halaman</span>');
    }

    function applyMultiPageConfigToModal(rawMp) {
        let mp = Object.assign({}, getDefaultMultiPageConfigJs(), (rawMp && typeof rawMp === 'object') ? rawMp : {});
        $('#hcMpEnabled').prop('checked', !!mp.enabled);
        let em = (mp.excel_mode === 'separate_sheet') ? 'separate_sheet' : 'same_sheet';
        $('input.hc-mp-mode-radio[value="' + em + '"]').prop('checked', true);
        $('#hcMpPage1SheetName').val(mp.page1_sheet_name || '');
        $('#hcMpSplitTables').prop('checked', !!mp.split_tables_as_pages);
        renderMpTablePagesRows(mp.table_pages || {});
        renderMpLinkedRows(mp.linked_processes || []);
        renderMpLiveSummary();
    }

    function updateHistoryConfigBadge(rawCfg, rawKat) {
        let cfg  = parseHistoryConfigSafe(rawCfg);
        let mode = (cfg && cfg.template_mode) ? cfg.template_mode : 'default';
        let kopCustom = cfg && hasCustomKopJs(cfg.kop_config);
        let mpActive  = cfg && hasActiveMultiPageJs(cfg.multi_page_config);
        let badge = $('#badgeHistoryConfigMode');
        badge.removeClass('bg-secondary bg-warning bg-light bg-success bg-info text-dark text-primary text-white');

        if (mode === 'vertical_standard') {
            badge.text('Menurun Standar').addClass('bg-info text-dark');
        } else if (mode === 'vertical_full') {
            badge.text('Menurun Lengkap').addClass('bg-light text-primary');
        } else if (mode === 'vertical_compact') {
            badge.text('Menurun Ringkas').addClass('bg-success text-white');
        } else if (mode === 'vertical_custom') {
            badge.text('Menurun Custom').addClass('bg-warning text-dark');
        } else if (mode === 'monthly_1x') {
            badge.text('Bulanan 1-31').addClass('bg-light text-primary');
        } else if (mode === 'monthly_shift') {
            badge.text('Split Shift A/B/C').addClass('bg-success text-white');
        } else if (mode === 'prod_start_finish') {
            badge.text('Start & Finish').addClass('bg-light text-primary');
        } else if (mode === 'prod_compact_qc') {
            badge.text('Ringkas / QC').addClass('bg-success text-white');
        } else if (mode === 'fg_standard_checked') {
            badge.text('Checked Kanan').addClass('bg-light text-primary');
        } else if (mode === 'fg_compact') {
            badge.text('Ringkas').addClass('bg-success text-white');
        } else if (mode === 'horizontal_custom') {
            badge.text('Custom Kolom').addClass('bg-warning text-dark');
        } else if (kopCustom) {
            badge.text('Kop Custom').addClass('bg-info text-dark');
        } else if (mpActive) {
            badge.text('Multi-Hal').addClass('bg-info text-dark');
        } else {
            badge.text('Default').addClass('bg-warning text-dark');
        }
        if (mode !== 'default' && kopCustom) {
            badge.text(badge.text() + ' + Kop');
        }
        if (mpActive && badge.text().indexOf('Multi-Hal') === -1) {
            badge.text(badge.text() + ' + Multi-Hal');
        }
    }

    function renderHcCategoryChrome(catGrp) {
        hcActiveCategory = catGrp;
        let meta = HC_CATEGORY_META[catGrp] || HC_CATEGORY_META.startup_vertical;
        let isStartupForm = isHcStartupForm(getCurrentRawKategori());

        $('#hcStartupDirSwitcher').toggleClass('d-none', !isStartupForm);
        if (isStartupForm) {
            $('.hc-startup-cat-btn').each(function() {
                let cKey = $(this).data('startup-cat');
                let isAct = (cKey === catGrp);
                if (cKey === 'startup_vertical') {
                    $(this).toggleClass('btn-primary text-white', isAct).toggleClass('btn-outline-primary', !isAct);
                } else {
                    $(this).toggleClass('btn-success text-white', isAct).toggleClass('btn-outline-success', !isAct);
                }
            });
        }

        $('#hcModalCategoryBadge')
            .attr('class', 'badge ' + meta.badgeCls)
            .text(meta.badgeText);
        $('#hcPresetCatLabel').text(meta.label);
        if (meta.leftHint) $('#hcLeftColHint').html(meta.leftHint);
        if (meta.rightHint) $('#hcRightColHint').html(meta.rightHint);

        // Render 4 kartu preset khusus kategori ini (tanpa <span> di dalam <label> agar bebas overlap CSS)
        let cardsWrap = $('#hcPresetCards');
        cardsWrap.empty();
        meta.cards.forEach(function(c, idx) {
            let radioId = 'hcModeCard_' + catGrp + '_' + idx;
            let cardHtml =
                '<div class="col-md-3">' +
                    '<div class="card h-100 p-2 border hc-preset-card" data-mode="' + c.mode + '" style="cursor:pointer;">' +
                        '<div class="form-check mb-1">' +
                            '<input class="form-check-input hc-mode-radio" type="radio" name="hc_template_mode" id="' + radioId + '" value="' + c.mode + '">' +
                            '<label class="form-check-label fw-bold ' + c.titleCls + '" for="' + radioId + '" style="cursor:pointer;">' + c.title + '</label>' +
                        '</div>' +
                        '<small class="text-muted">' + c.desc + '</small>' +
                    '</div>' +
                '</div>';
            cardsWrap.append(cardHtml);
        });

        // Untuk Startup Menurun, panel Kiri/Kanan disembunyikan dan diganti panel Vertikal
        let optCatKey = (catGrp === 'startup_horizontal') ? 'startup' : catGrp;
        $('.hc-col-opt').each(function() {
            let cats = String($(this).attr('data-cats') || '').split(',');
            let visible = !meta.isVertical && cats.includes(optCatKey);
            $(this).toggleClass('d-none', !visible);
            if (!visible) {
                $(this).find('input[type="checkbox"]').prop('checked', false);
            }
        });

        // Sesuaikan label "Operator" pada Production
        $('#lblHcL_operator').text(catGrp === 'production' ? 'Operator / Operator Start' : 'Operator (di Kiri)');

        // Tampilkan panel opsi detail yang sesuai kategori
        let isStartupHoriz = (catGrp === 'startup_horizontal');
        $('#hcStartupDetailCard').toggleClass('d-none', !isStartupHoriz);
        $('#hcNonStartupDetailCard').toggleClass('d-none', isStartupHoriz || !!meta.isVertical);
    }

    function applyHistoryConfigToModal(cfg, catGrp) {
        catGrp = catGrp || getCurrentHcCategoryGroup();
        let meta    = HC_CATEGORY_META[catGrp] || HC_CATEGORY_META.startup_vertical;
        let presets = meta.presets;
        let rawMode = (cfg && cfg.template_mode) ? cfg.template_mode : 'default';
        // Petakan vertical_standard ke kartu Default Menurun di UI
        let uiMode  = (catGrp === 'startup_vertical' && rawMode === 'vertical_standard') ? 'default' : rawMode;
        let mode    = presets[uiMode] ? uiMode : 'default';
        let merged  = Object.assign({}, presets[rawMode] || presets[mode], cfg || {});

        $('input.hc-mode-radio[value="' + mode + '"]').prop('checked', true);
        $('.hc-preset-card').removeClass('border-primary border-2 shadow-sm bg-white');
        $('.hc-preset-card[data-mode="' + mode + '"]').addClass('border-primary border-2 shadow-sm bg-white');

        let isDefault = (mode === 'default');
        if (meta.isVertical) {
            $('#hcCustomOptionsWrap').addClass('d-none');
            $('#hcVerticalOptionsWrap').toggleClass('d-none', isDefault);

            // Isi checkbox header & footer khusus Startup Menurun
            $('.hc-vhdr-row').prop('checked', false);
            $('#hcVH_date').prop('checked', true).prop('disabled', true);
            (merged.vertical_header_rows || ['date']).forEach(function(k) {
                let el = $('#hcVH_' + k);
                if (el.length) el.prop('checked', true);
            });

            $('.hc-vftr-row').prop('checked', false);
            (merged.vertical_footer_rows || ['operator', 'checked', 'note']).forEach(function(k) {
                let el = $('#hcVF_' + k);
                if (el.length) el.prop('checked', true);
            });

            $('#hcVertItemHeader').val(merged.check_item_header || 'Start Up Check Item');
            $('#hcVertResultHeader').val(merged.vertical_result_header || 'Hasil Start Up Check');
            $('#hcVertDayLang').val(merged.day_lang || 'id');

            if (cfg && (cfg.kop_config !== undefined || cfg.multi_machine_mode !== undefined)) {
                applyKopConfigToModal(cfg.kop_config || null, cfg.multi_machine_mode || 'auto');
            }
            renderHcLivePreview(catGrp);
            return;
        }

        $('#hcVerticalOptionsWrap').addClass('d-none');
        $('#hcCustomOptionsWrap').toggleClass('d-none', isDefault);
        $('#hcMonthly1xOnly').toggleClass('d-none', mode !== 'monthly_1x');
        $('#hcMonthlyShiftOnly').toggleClass('d-none', mode !== 'monthly_shift');

        // Isi checkbox kiri & kanan (hanya yang terlihat untuk kategori aktif)
        $('.hc-left-col').prop('checked', false).prop('disabled', false);
        (merged.left_cols || []).forEach(function(k) {
            let el = $('#hcL_' + k);
            if (el.length && !el.closest('.hc-col-opt').hasClass('d-none')) {
                el.prop('checked', true);
            }
        });
        if (catGrp === 'startup_horizontal' && (mode === 'monthly_1x' || mode === 'monthly_shift')) {
            $('#hcL_date').prop('checked', true).prop('disabled', true);
        }
        if (catGrp === 'startup_horizontal' && mode === 'monthly_shift') {
            $('#hcL_shift').prop('checked', true).prop('disabled', true);
        }

        $('.hc-right-col').prop('checked', false);
        (merged.right_cols || []).forEach(function(k) {
            let el = $('#hcR_' + k);
            if (el.length && !el.closest('.hc-col-opt').hasClass('d-none')) {
                el.prop('checked', true);
            }
        });

        $('#hcUseLetterCodes').prop('checked', !!merged.use_letter_codes);
        $('#hcShowContentsBox').prop('checked', !!merged.show_contents_box);
        $('#hcShowContentsBoxNonStartup').prop('checked', !!merged.show_contents_box);
        $('#hcCheckItemHeader').val(merged.check_item_header || presets[mode].check_item_header || 'Start Up Check Item');
        $('#hcContentsTitle').val(merged.contents_title || 'Contents :');
        $('#hcContentsTitleNonStartup').val(merged.contents_title || 'Catatan :');
        $('#hcContentsPosition').val(merged.contents_position || 'bottom');
        $('#hcDayLang').val(merged.day_lang || 'id');
        $('#hcDayLangNonStartup').val(merged.day_lang || 'id');
        $('#hcTimeLabel').val(merged.time_label || '');
        $('#hcTwoMonthsSideBySide').prop('checked', merged.two_months_side_by_side !== false);
        $('#hcSplitDay').val(merged.split_day || 16);

        if (cfg && (cfg.kop_config !== undefined || cfg.multi_machine_mode !== undefined)) {
            applyKopConfigToModal(cfg.kop_config || null, cfg.multi_machine_mode || 'auto');
        }
        renderHcLivePreview(catGrp);
    }

    function collectHistoryConfigFromModal() {
        let catGrp = getCurrentHcCategoryGroup();
        let rawKat = getCurrentRawKategori();
        let mode   = $('input.hc-mode-radio:checked').val() || 'default';
        let kopCfg = collectKopConfigFromModal();
        let mmMode = $('#hcMultiMachineMode').val() || 'auto';
        let mpCfg  = collectMultiPageConfigFromModal();

        if (catGrp === 'startup_vertical') {
            if (mode === 'default') {
                // Jika form aslinya startup_horizontal tetapi user sengaja memilih tab Menurun Default, simpan vertical_standard agar output benar-benar Menurun
                if (rawKat === 'startup_horizontal') {
                    return Object.assign({}, HC_CATEGORY_META.startup_vertical.presets.vertical_standard, {
                        kop_config: kopCfg,
                        multi_machine_mode: mmMode,
                        multi_page_config: mpCfg
                    });
                }
                return { template_mode: 'default', kop_config: kopCfg, multi_machine_mode: mmMode, multi_page_config: mpCfg };
            }
            let vHdr = ['date'];
            $('.hc-vhdr-row:checked').each(function() {
                let v = $(this).val();
                if (v && !vHdr.includes(v)) vHdr.push(v);
            });
            let vFtr = [];
            $('.hc-vftr-row:checked').each(function() {
                let v = $(this).val();
                if (v && !vFtr.includes(v)) vFtr.push(v);
            });
            return {
                template_mode: mode,
                vertical_header_rows: vHdr,
                vertical_footer_rows: vFtr,
                check_item_header: ($('#hcVertItemHeader').val() || '').trim() || 'Start Up Check Item',
                vertical_result_header: ($('#hcVertResultHeader').val() || '').trim() || 'Hasil Start Up Check',
                day_lang: $('#hcVertDayLang').val() || 'id',
                use_letter_codes: false,
                show_contents_box: false,
                show_empty_calendar_days: false,
                kop_config: kopCfg,
                multi_machine_mode: mmMode,
                multi_page_config: mpCfg
            };
        }

        if (mode === 'default') {
            // Jika form aslinya startup (Menurun) tetapi user sengaja memilih tab Mendatar Default, simpan horizontal_custom 6 kolom standar agar output benar-benar Mendatar
            if (catGrp === 'startup_horizontal' && rawKat === 'startup') {
                return {
                    template_mode: 'horizontal_custom',
                    left_cols: ['no', 'date', 'machno', 'shift_group', 'operator', 'status'],
                    right_cols: [],
                    use_letter_codes: false,
                    show_contents_box: false,
                    check_item_header: 'Start Up Check Item',
                    day_lang: 'id',
                    show_empty_calendar_days: false,
                    kop_config: kopCfg,
                    multi_machine_mode: mmMode,
                    multi_page_config: mpCfg
                };
            }
            return { template_mode: 'default', kop_config: kopCfg, multi_machine_mode: mmMode, multi_page_config: mpCfg };
        }

        let leftCols = [];
        $('.hc-left-col:checked').each(function() {
            if (!$(this).closest('.hc-col-opt').hasClass('d-none')) {
                leftCols.push($(this).val());
            }
        });
        let rightCols = [];
        $('.hc-right-col:checked').each(function() {
            if (!$(this).closest('.hc-col-opt').hasClass('d-none')) {
                rightCols.push($(this).val());
            }
        });

        if (catGrp !== 'startup_horizontal') {
            return {
                template_mode: mode,
                left_cols: leftCols,
                right_cols: rightCols,
                use_letter_codes: false,
                show_contents_box: $('#hcShowContentsBoxNonStartup').is(':checked'),
                contents_title: ($('#hcContentsTitleNonStartup').val() || '').trim() || 'Catatan :',
                contents_position: 'bottom',
                day_lang: $('#hcDayLangNonStartup').val() || 'id',
                show_empty_calendar_days: false,
                kop_config: kopCfg,
                multi_machine_mode: mmMode,
                multi_page_config: mpCfg
            };
        }

        return {
            template_mode: mode,
            left_cols: leftCols,
            right_cols: rightCols,
            use_letter_codes: $('#hcUseLetterCodes').is(':checked'),
            show_contents_box: $('#hcShowContentsBox').is(':checked'),
            check_item_header: ($('#hcCheckItemHeader').val() || '').trim() || 'Start Up Check Item',
            contents_title: ($('#hcContentsTitle').val() || '').trim() || 'Contents :',
            contents_position: $('#hcContentsPosition').val() || 'bottom',
            day_lang: $('#hcDayLang').val() || 'id',
            time_label: ($('#hcTimeLabel').val() || '').trim(),
            two_months_side_by_side: $('#hcTwoMonthsSideBySide').is(':checked'),
            split_day: Math.max(10, Math.min(25, parseInt($('#hcSplitDay').val(), 10) || 16)),
            show_empty_calendar_days: (mode === 'monthly_1x' || mode === 'monthly_shift'),
            shifts: ['A', 'B', 'C'],
            kop_config: kopCfg,
            multi_machine_mode: mmMode,
            multi_page_config: mpCfg
        };
    }

    function renderHcLivePreview(catGrp) {
        catGrp = catGrp || getCurrentHcCategoryGroup();
        let cfg = collectHistoryConfigFromModal();
        let box = $('#hcLiveColPreview');
        box.empty();

        if (catGrp === 'startup_vertical') {
            let vHdrs = (cfg.template_mode === 'default') ? ['date'] : (cfg.vertical_header_rows || ['date']);
            let vFtrs = (cfg.template_mode === 'default') ? ['operator', 'checked', 'note'] : (cfg.vertical_footer_rows || []);
            let itemH = (cfg.template_mode === 'default') ? 'Start Up Check Item' : (cfg.check_item_header || 'Start Up Check Item');
            let resH  = (cfg.template_mode === 'default') ? 'Hasil Start Up Check' : (cfg.vertical_result_header || 'Hasil Start Up Check');

            box.append('<span class="badge bg-secondary">No</span>');
            box.append('<span class="badge bg-secondary">' + $('<div>').text(itemH).html() + ' (Menurun &darr;)</span>');
            box.append('<span class="badge bg-secondary">Standard</span>');

            let hdrLabels = vHdrs.map(function(k) { return HC_COL_LABELS[k] || k; });
            box.append('<span class="badge bg-primary">' + $('<div>').text(resH).html() + ': ' + $('<div>').text(hdrLabels.join(' + ')).html() + ' &rarr;</span>');

            box.append('<span class="text-muted small mx-1">| Baris Bawah:</span>');
            if (vFtrs.length === 0) {
                box.append('<span class="badge bg-light text-muted border">(Tanpa Baris Bawah)</span>');
            } else {
                vFtrs.forEach(function(k) {
                    box.append('<span class="badge bg-success">' + (HC_COL_LABELS[k] || k) + '</span>');
                });
            }
            return;
        }

        if (cfg.template_mode === 'default' || (catGrp === 'startup_horizontal' && $('input.hc-mode-radio:checked').val() === 'default')) {
            if (catGrp === 'production') {
                ['No.', 'Operator', 'Shift/Group', 'Mch. No.', 'Model', 'Lot No.', 'Date', 'Time (IN | OUT)'].forEach(function(l) {
                    box.append('<span class="badge bg-secondary">' + l + '</span>');
                });
                box.append('<span class="badge bg-info text-dark">Struktur Parameter Production &rarr;</span>');
            } else if (catGrp === 'foregoing') {
                ['No.', 'Mch. No.', 'Model', 'Lot No.', 'Operator', 'Shift/Group', 'Date'].forEach(function(l) {
                    box.append('<span class="badge bg-secondary">' + l + '</span>');
                });
                box.append('<span class="badge bg-info text-dark">Pos (X/Y/Z/&theta;) + Parameter Foregoing &rarr;</span>');
            } else {
                ['No.', 'Date', 'Mch. No.', 'Shift/Group', 'Operator', 'Status Approval'].forEach(function(l) {
                    box.append('<span class="badge bg-secondary">' + l + '</span>');
                });
                box.append('<span class="badge bg-info text-dark">Parameter Form Builder &rarr;</span>');
            }
            return;
        }

        let hasOpFinish = (cfg.left_cols || []).includes('operator_finish') || (cfg.right_cols || []).includes('operator_finish');

        (cfg.left_cols || []).forEach(function(k) {
            let lbl = HC_COL_LABELS[k] || k;
            if (k === 'operator' && hasOpFinish) lbl = 'Operator Start';
            if (k === 'date' && (cfg.template_mode === 'monthly_1x' || cfg.template_mode === 'monthly_shift')) lbl = 'Date (1–31)';
            box.append('<span class="badge bg-primary">' + lbl + '</span>');
        });

        let midText;
        if (catGrp === 'production') {
            midText = 'Struktur Parameter Production (Header Bertingkat / Matriks / Lipat Tabel)';
        } else if (catGrp === 'foregoing') {
            midText = 'Pos (X/Y/Z/θ) + Struktur Parameter Foregoing';
        } else {
            midText = cfg.use_letter_codes
                ? (cfg.check_item_header + ': A@, B@, C*, D*...')
                : (cfg.check_item_header + ' (Nama Lengkap Parameter)');
        }
        box.append('<span class="badge bg-info text-dark border border-dark">' + $('<div>').text(midText).html() + '</span>');

        (cfg.right_cols || []).forEach(function(k) {
            box.append('<span class="badge bg-success">' + (HC_COL_LABELS[k] || k) + '</span>');
        });

        if (catGrp === 'startup_horizontal' && cfg.template_mode === 'monthly_1x' && cfg.two_months_side_by_side) {
            box.append('<span class="badge bg-light text-dark border ms-1">+ 2 Bulan Side-by-Side (Excel/PDF)</span>');
        }
        if (catGrp === 'startup_horizontal' && cfg.template_mode === 'monthly_shift') {
            let sp = cfg.split_day || 16;
            box.append('<span class="badge bg-light text-dark border ms-1">Split 1–' + sp + ' | ' + (sp + 1) + '–31 (&times; Shift A/B/C)</span>');
        }
        if (catGrp === 'startup_horizontal' && cfg.show_contents_box) {
            box.append('<span class="badge bg-warning text-dark ms-1">+ Kotak ' + $('<div>').text(cfg.contents_title).html() + ' (' + (cfg.contents_position === 'right' ? 'Kanan' : 'Bawah') + ')</span>');
        }
    }

    $('#btnOpenHistoryConfig').on('click', function() {
        if (!currentRevisionId) {
            alert('Pilih dan muat form terlebih dahulu!');
            return;
        }
        let rawKat   = getCurrentRawKategori();
        let rev      = window.currentRevision || {};
        let existing = parseHistoryConfigSafe(rev.history_config);
        let savedMode = (existing && existing.template_mode) ? String(existing.template_mode) : 'default';

        let initCat = getHcCategoryGroup(rawKat);
        if (isHcStartupForm(rawKat)) {
            if (HC_VERTICAL_MODES.includes(savedMode)) {
                initCat = 'startup_vertical';
            } else if (HC_HORIZONTAL_MODES.includes(savedMode)) {
                initCat = 'startup_horizontal';
            } else {
                initCat = (rawKat === 'startup_horizontal') ? 'startup_horizontal' : 'startup_vertical';
            }
        }

        renderHcCategoryChrome(initCat);
        let initCfg = Object.assign({}, HC_CATEGORY_META[initCat].presets.default, existing || {});
        applyKopConfigToModal(initCfg.kop_config || null, initCfg.multi_machine_mode || 'auto');
        applyMultiPageConfigToModal(initCfg.multi_page_config || null);
        applyHistoryConfigToModal(initCfg, initCat);
        $('#modalHistoryConfig').modal('show');
    });

    // Event handlers untuk Section 5: Multi-Halaman Checksheet
    $('#hcMpEnabled').on('change', function() {
        renderMpLiveSummary();
    });

    $(document).on('click', '.hc-mp-mode-card', function(e) {
        if ($(e.target).is('input, label')) return;
        let radio = $(this).find('input.hc-mp-mode-radio');
        if (radio.length && !radio.is(':checked')) {
            radio.prop('checked', true).trigger('change');
        }
    });

    $(document).on('change', 'input.hc-mp-mode-radio', function() {
        renderMpLiveSummary();
    });

    $('#hcMpSplitTables').on('change', function() {
        let isOn = $(this).is(':checked');
        $('#hcMpTablePagesTbody tr.hc-mp-tbl-row').each(function(idx) {
            let targetP = isOn ? (idx + 2) : 1;
            $(this).find('.hc-mp-tbl-page').val(String(targetP));
            $(this).find('.hc-mp-tbl-label, .hc-mp-tbl-title').prop('disabled', targetP === 1);
        });
        renderMpLiveSummary();
    });

    $(document).on('change', '.hc-mp-tbl-page', function() {
        let tr = $(this).closest('tr');
        let pVal = parseInt($(this).val(), 10) || 1;
        tr.find('.hc-mp-tbl-label, .hc-mp-tbl-title').prop('disabled', pVal === 1);
        if (pVal >= 2) {
            tr.find('.hc-mp-tbl-label').attr('placeholder', 'Hal ' + pVal);
        }
        renderMpLiveSummary();
    });

    $('#btnAddLinkedProcess').on('click', function() {
        $('#hcMpLinkedTbody tr.hc-mp-linked-empty').remove();
        if ($('#hcMpLinkedTbody tr.hc-mp-linked-row').length >= 6) {
            alert('Maksimal 6 proses pasangan yang dapat dilampirkan.');
            return;
        }
        let nextNum = $('#hcMpLinkedTbody tr.hc-mp-linked-row').length + 2;
        $('#hcMpLinkedTbody').append(buildMpLinkedRowHtml({ process_code: '', doc_type: 'foregoing', label: 'Hal ' + nextNum, custom_title: '' }));
        renderMpLiveSummary();
    });

    $(document).on('click', '.btn-mp-del', function() {
        $(this).closest('tr').remove();
        if ($('#hcMpLinkedTbody tr.hc-mp-linked-row').length === 0) {
            renderMpLinkedRows([]);
        }
        renderMpLiveSummary();
    });

    $(document).on('click', '.btn-mp-up', function() {
        let tr = $(this).closest('tr');
        let prev = tr.prev('tr.hc-mp-linked-row');
        if (prev.length) {
            tr.insertBefore(prev);
            renderMpLiveSummary();
        }
    });

    $(document).on('click', '.btn-mp-down', function() {
        let tr = $(this).closest('tr');
        let next = tr.next('tr.hc-mp-linked-row');
        if (next.length) {
            tr.insertAfter(next);
            renderMpLiveSummary();
        }
    });

    $(document).on('change input', '#hcMpPage1SheetName, .hc-mp-tbl-label, .hc-mp-tbl-title, .hc-mp-lp-proc, .hc-mp-lp-label, .hc-mp-lp-title', function() {
        renderMpLiveSummary();
    });

    $(document).on('click', '.hc-kop-preset-card', function(e) {
        if ($(e.target).is('input, label')) return;
        let radio = $(this).find('input.hc-kop-preset-radio');
        if (radio.length && !radio.is(':checked')) {
            radio.prop('checked', true).trigger('change');
        }
    });

    $(document).on('change', 'input.hc-kop-preset-radio', function() {
        let pKey = $(this).val() || 'standard';
        let curMM = $('#hcMultiMachineMode').val() || 'auto';
        if (pKey === 'custom') {
            // Pada Custom Bebas, pertahankan field yang sedang ada agar admin tinggal memodifikasinya
            let cur = collectKopConfigFromModal();
            cur.preset = 'custom';
            applyKopConfigToModal(cur, curMM);
        } else {
            let curTitle = ($('#hcKopCustomTitle').val() || '').trim();
            let presetObj = cloneKopPreset(pKey);
            if (pKey !== 'standard' && curTitle !== '') {
                presetObj.custom_title = curTitle;
            }
            applyKopConfigToModal(presetObj, curMM);
        }
    });

    $('#btnAddKopField').on('click', function() {
        $('#hcKopFieldsTbody tr.hc-kop-empty-row').remove();
        if ($('#hcKopFieldsTbody tr.hc-kop-field-row').length >= 12) {
            alert('Maksimal 12 field identitas di Kop Surat.');
            return;
        }
        $('#hcKopFieldsTbody').append(buildKopFieldRowHtml({ label: '', source: 'static', value: '', position: 'left_bottom' }));
        renderKopLivePreview();
    });

    $(document).on('change', '.hc-kop-f-source', function() {
        let tr       = $(this).closest('tr');
        let src      = $(this).val();
        let isStatic = (src === 'static');
        let isParam  = (src === 'param_col');
        let valInp   = tr.find('.hc-kop-f-value');
        let parSel   = tr.find('.hc-kop-f-param');

        valInp.toggleClass('d-none', isParam);
        parSel.toggleClass('d-none', !isParam);

        if (!isParam) {
            valInp.prop('disabled', !isStatic);
            valInp.attr('placeholder', isStatic ? 'Ketik tetap (cth: Wire Bonding)' : 'Otomatis dari sistem');
            if (!isStatic) valInp.val('');
        }
        renderKopLivePreview();
    });

    $(document).on('click', '.btn-kop-del', function() {
        $(this).closest('tr').remove();
        if ($('#hcKopFieldsTbody tr.hc-kop-field-row').length === 0) {
            renderKopFieldsRows([]);
        }
        renderKopLivePreview();
    });

    $(document).on('click', '.btn-kop-up', function() {
        let tr = $(this).closest('tr');
        let prev = tr.prev('tr.hc-kop-field-row');
        if (prev.length) {
            tr.insertBefore(prev);
            renderKopLivePreview();
        }
    });

    $(document).on('click', '.btn-kop-down', function() {
        let tr = $(this).closest('tr');
        let next = tr.next('tr.hc-kop-field-row');
        if (next.length) {
            tr.insertAfter(next);
            renderKopLivePreview();
        }
    });

    $(document).on('change input', '#hcKopCustomTitle, #hcKopShowSubtitle, #hcKopCompanyLines, .hc-kop-f-label, .hc-kop-f-value, .hc-kop-f-param, .hc-kop-f-pos, #hcMultiMachineMode', function() {
        renderKopLivePreview();
    });

    $(document).on('click', '.hc-startup-cat-btn', function() {
        let targetCat = $(this).data('startup-cat');
        if (!targetCat || targetCat === hcActiveCategory) return;
        renderHcCategoryChrome(targetCat);
        let defaultPreset = (HC_CATEGORY_META[targetCat] && HC_CATEGORY_META[targetCat].presets)
            ? HC_CATEGORY_META[targetCat].presets.default
            : { template_mode: 'default' };
        applyHistoryConfigToModal(defaultPreset, targetCat);
    });

    $(document).on('click', '.hc-preset-card', function(e) {
        if ($(e.target).is('input, label')) return;
        let radio = $(this).find('input.hc-mode-radio');
        if (radio.length && !radio.is(':checked')) {
            radio.prop('checked', true).trigger('change');
        }
    });

    $(document).on('change', 'input.hc-mode-radio', function() {
        let catGrp = getCurrentHcCategoryGroup();
        let mode   = $(this).val() || 'default';
        let presets = (HC_CATEGORY_META[catGrp] || HC_CATEGORY_META.startup_vertical).presets;
        applyHistoryConfigToModal(presets[mode] || presets.default, catGrp);
    });

    $(document).on('change input', '.hc-left-col, .hc-right-col, .hc-vhdr-row, .hc-vftr-row, #hcVertItemHeader, #hcVertResultHeader, #hcVertDayLang, #hcUseLetterCodes, #hcShowContentsBox, #hcShowContentsBoxNonStartup, #hcCheckItemHeader, #hcContentsTitle, #hcContentsTitleNonStartup, #hcContentsPosition, #hcTwoMonthsSideBySide, #hcSplitDay, #hcDayLang, #hcDayLangNonStartup', function() {
        renderHcLivePreview();
    });

    $('#btnResetHistoryConfig').on('click', function() {
        let rawKat = getCurrentRawKategori();
        let resetCat = getHcCategoryGroup(rawKat);
        renderHcCategoryChrome(resetCat);
        applyKopConfigToModal(cloneKopPreset('standard'), 'auto');
        applyMultiPageConfigToModal(getDefaultMultiPageConfigJs());
        applyHistoryConfigToModal(HC_CATEGORY_META[resetCat].presets.default, resetCat);
    });

    $('#formHistoryConfig').on('submit', function(e) {
        e.preventDefault();
        if (!currentRevisionId) {
            alert('Revision ID tidak valid!');
            return;
        }
        let cfg = collectHistoryConfigFromModal();
        let btn = $('#btnSaveHistoryConfig');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: "<?= base_url('form-builder/save-history-config') ?>",
            type: "POST",
            data: {
                revision_id: currentRevisionId,
                history_config: JSON.stringify(cfg)
            },
            dataType: "json",
            success: function(res) {
                btn.prop('disabled', false).html('<i class="fas fa-save"></i> Simpan Template History');
                if (res.status === 'success') {
                    if (window.currentRevision) {
                        window.currentRevision.history_config = res.history_config ? JSON.stringify(res.history_config) : null;
                    }
                    updateHistoryConfigBadge(res.history_config || null, window.currentRevision ? window.currentRevision.kategori_form : null);
                    $('#modalHistoryConfig').modal('hide');
                    loadTableData(false, currentRevisionId);
                    alert(res.message + '\nKlik tombol "Live Preview" untuk langsung melihat hasilnya!');
                } else {
                    alert(res.message || 'Gagal menyimpan pengaturan Template History.');
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html('<i class="fas fa-save"></i> Simpan Template History');
                if (xhr && xhr.status === 401) return;
                console.error('Save History Config Error:', xhr.responseText);
                alert('Gagal menyimpan Template History! Cek tab Console.');
            }
        });
    });

    // PENGATURAN CATATAN SOP & MODE LAYOUT (MATRIKS 2D / STANDARD)
    $('#btnOpenSopNote').click(function() {
        let rev = window.currentRevision || {};
        $('#sopLayoutModeSelect').val(rev.layout_mode || 'standard');
        $('#sopCatatanText').val(rev.catatan_sop || '');
        $('#modalSopNote').modal('show');
    });

    $('#formSopNote').submit(function(e) {
        e.preventDefault();
        let btn = $('#btnSaveSopNote');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: "<?= base_url('form-builder/save-sop-note') ?>",
            type: "POST",
            data: {
                revision_id: currentRevisionId,
                layout_mode: $('#sopLayoutModeSelect').val(),
                catatan_sop: $('#sopCatatanText').val()
            },
            dataType: "json",
            success: function(res) {
                btn.prop('disabled', false).html('<i class="fas fa-save"></i> Simpan Catatan & Mode');
                if (res.status === 'success') {
                    if (window.currentRevision) {
                        window.currentRevision.layout_mode = $('#sopLayoutModeSelect').val();
                        window.currentRevision.catatan_sop = $('#sopCatatanText').val();
                    }
                    $('#modalSopNote').modal('hide');
                    alert(res.message);
                } else {
                    alert(res.message || 'Gagal menyimpan catatan SOP.');
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html('<i class="fas fa-save"></i> Simpan Catatan & Mode');
                console.error("Save SOP Error:", xhr.responseText);
                alert("Gagal menyimpan Catatan SOP! Cek tab Console.");
            }
        });
    });

    // ==========================================================
    // FITUR EXPORT / SALIN HARD CODE PHP (INPUT & HISTORY)
    // ==========================================================

    function copyTextFromTextarea(textareaId, btnEl, defaultHtml) {
        let txtEl = document.getElementById(textareaId);
        if (!txtEl) return;
        let content = txtEl.value || '';

        let showCopied = function() {
            $(btnEl).html('<i class="fas fa-check"></i> Berhasil Disalin!').addClass('btn-warning text-dark');
            setTimeout(function() {
                $(btnEl).html(defaultHtml).removeClass('btn-warning text-dark');
            }, 1800);
        };

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(content).then(showCopied).catch(function() {
                txtEl.focus();
                txtEl.select();
                document.execCommand('copy');
                showCopied();
            });
        } else {
            txtEl.focus();
            txtEl.select();
            document.execCommand('copy');
            showCopied();
        }
    }

    $('#btnOpenExportHardcode').click(function() {
        if (!currentRevisionId) {
            alert("Pilih dan muat form terlebih dahulu!");
            return;
        }

        $('#lblHardcodeProc').text(($('#processSelect').val() || '-').toUpperCase());
        $('#lblInputRefPath').text('Memuat...');
        $('#lblHistoryRefPath').text('Memuat...');
        $('#txtHardcodeInput').val('// Meng-generate hard code PHP Input...');
        $('#txtHardcodeHistory').val('// Meng-generate hard code PHP History...');
        $('#modalExportHardcode').modal('show');

        $.ajax({
            url: "<?= base_url('form-builder/export-hardcode') ?>",
            type: "GET",
            data: { revision_id: currentRevisionId },
            dataType: "json",
            success: function(res) {
                if (res.status === 'success') {
                    $('#lblHardcodeProc').text((res.process_code || '').toUpperCase() + ' - Rev ' + (res.revisi || '00'));
                    $('#lblInputRefPath').text(res.input_ref_path || '-');
                    $('#lblHistoryRefPath').text(res.history_ref_path || '-');
                    $('#txtHardcodeInput').val(res.input_code || '');
                    $('#txtHardcodeHistory').val(res.history_code || '');
                } else {
                    alert(res.message || 'Gagal meng-generate hard code.');
                }
            },
            error: function(xhr) {
                console.error("Export hardcode error:", xhr.responseText);
                alert("Gagal memuat hard code PHP! Cek tab Console.");
            }
        });
    });

    $('#btnCopyInputCode').click(function() {
        copyTextFromTextarea('txtHardcodeInput', this, '<i class="fas fa-copy"></i> Salin Kode Input');
    });

    $('#btnCopyHistoryCode').click(function() {
        copyTextFromTextarea('txtHardcodeHistory', this, '<i class="fas fa-copy"></i> Salin Kode History');
    });

    $('#btnDownloadInputCode').click(function() {
        if (!currentRevisionId) return;
        window.location.href = "<?= base_url('form-builder/export-hardcode') ?>?revision_id=" + currentRevisionId + "&download=input";
    });

    $('#btnDownloadHistoryCode').click(function() {
        if (!currentRevisionId) return;
        window.location.href = "<?= base_url('form-builder/export-hardcode') ?>?revision_id=" + currentRevisionId + "&download=history";
    });

    // ==========================================================
    // FITUR REGENERASI DARI CSV (EXPORT & UPLOAD CSV)
    // ==========================================================

    // 1. Download Template CSV atau Export Parameter Saat Ini
    $('#btnExportCsv, #btnDownloadTemplateInModal').click(function(e) {
        e.preventDefault();
        if (!currentRevisionId) {
            alert("Pilih dan muat form terlebih dahulu!");
            return;
        }
        window.location.href = "<?= base_url('form-builder/export-csv') ?>?revision_id=" + currentRevisionId;
    });

    // 2. Buka Modal Smart Upload (CSV / Excel / PDF)
    let stagedUploadPresetConfig = null;

    $('#btnOpenImportCsv').click(function() {
        if (!currentRevisionId) {
            alert("Pilih dan muat form terlebih dahulu!");
            return;
        }
        $('#formImportCsv')[0].reset();
        stagedUploadPresetConfig = null;
        $('#boxSmartUploadPreview').addClass('d-none');
        $('#btnApplyParsedUpload').addClass('d-none');
        $('#tbodySmartUploadPreview').empty();
        $('#modalImportCsv').modal('show');
    });

    function renderSmartPreviewRows(items) {
        let tbody = $('#tbodySmartUploadPreview');
        tbody.empty();
        (items || []).forEach(function(it, idx) {
            let t = it.tipe_input || '';
            let sRule = it.shift_rule || 'all';
            let minV = (it.batas_min !== null && it.batas_min !== undefined) ? it.batas_min : '';
            let maxV = (it.batas_max !== null && it.batas_max !== undefined) ? it.batas_max : '';
            let rawItemJson = $('<div>').text(JSON.stringify(it)).html();

            tbody.append(
                '<tr class="smart-prev-row" data-raw="' + rawItemJson + '">' +
                '<td><input type="text" class="form-control form-control-sm text-center inp-sp-urutan" value="' + $('<div>').text(it.urutan || (idx + 1)).html() + '"></td>' +
                '<td><input type="text" class="form-control form-control-sm text-center inp-sp-parent" value="' + $('<div>').text(it.parent_urutan || '').html() + '" placeholder="-"></td>' +
                '<td><input type="text" class="form-control form-control-sm inp-sp-name fw-semibold" value="' + $('<div>').text(it.nama_parameter || '').html() + '"></td>' +
                '<td><select class="form-select form-select-sm sel-sp-tipe">' +
                    '<option value="" ' + (t === '' ? 'selected' : '') + '>-- Induk / Grup --</option>' +
                    '<option value="sub_matrix" ' + (t === 'sub_matrix' ? 'selected' : '') + '>Sub-Matriks (Multi-Kolom)</option>' +
                    '<option value="number" ' + (t === 'number' ? 'selected' : '') + '>Angka (number)</option>' +
                    '<option value="dropdown_ok_ng" ' + (t === 'dropdown_ok_ng' ? 'selected' : '') + '>OK / NG</option>' +
                    '<option value="dropdown_custom" ' + (t === 'dropdown_custom' ? 'selected' : '') + '>Dropdown Custom</option>' +
                    '<option value="auto_judgment" ' + (t === 'auto_judgment' ? 'selected' : '') + '>Auto-Judgment</option>' +
                    '<option value="text" ' + (t === 'text' ? 'selected' : '') + '>Teks (1 Baris)</option>' +
                    '<option value="textarea" ' + (t === 'textarea' ? 'selected' : '') + '>Catatan Panjang</option>' +
                    '<option value="time" ' + (t === 'time' ? 'selected' : '') + '>Jam (Time)</option>' +
                    '<option value="date" ' + (t === 'date' ? 'selected' : '') + '>Tanggal (Date)</option>' +
                    '<option value="header_only" ' + (t === 'header_only' ? 'selected' : '') + '>Teks Statis</option>' +
                '</select></td>' +
                '<td><input type="number" step="any" class="form-control form-control-sm text-center inp-sp-min" value="' + minV + '" placeholder="-"></td>' +
                '<td><input type="number" step="any" class="form-control form-control-sm text-center inp-sp-max" value="' + maxV + '" placeholder="-"></td>' +
                '<td><select class="form-select form-select-sm sel-sp-shift">' +
                    '<option value="all" ' + (sRule === 'all' ? 'selected' : '') + '>1 Kolom (Semua Shift)</option>' +
                    '<option value="split_abc" ' + (sRule === 'split_abc' ? 'selected' : '') + '>3 Kolom (A | B | C)</option>' +
                    '<option value="shift_a" ' + (sRule === 'shift_a' ? 'selected' : '') + '>1 Kolom (1x/Hari Shift A)</option>' +
                    '<option value="shift_ab" ' + (sRule === 'shift_ab' ? 'selected' : '') + '>1 Kolom (Shift A & B)</option>' +
                    '<option value="shift_bc" ' + (sRule === 'shift_bc' ? 'selected' : '') + '>1 Kolom (Shift B & C)</option>' +
                '</select></td>' +
                '<td class="text-center"><button type="button" class="btn btn-xs btn-outline-danger py-0 px-1 btn-del-sp-row" title="Hapus Baris"><i class="fas fa-times"></i></button></td>' +
                '</tr>'
            );
        });
        $('#lblPreviewItemCount').text((items || []).length + ' baris');
    }

    $(document).on('click', '.btn-del-sp-row', function() {
        $(this).closest('tr').remove();
        $('#lblPreviewItemCount').text($('#tbodySmartUploadPreview tr.smart-prev-row').length + ' baris');
    });

    // Analisis & Preview Struktur File Upload (.csv / .xlsx / .xls / .pdf)
    $('#btnAnalyzeUpload').on('click', function() {
        let fileInput = document.getElementById('csvFileInput');
        if (!fileInput.files || fileInput.files.length === 0) {
            alert("Pilih file CSV, Excel, atau PDF terlebih dahulu!");
            return;
        }

        let fd = new FormData();
        fd.append('revision_id', currentRevisionId);
        fd.append('upload_file', fileInput.files[0]);

        let btn = $(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Membaca & Menganalisis Dokumen...');

        $.ajax({
            url: "<?= base_url('form-builder/parse-upload') ?>",
            type: "POST",
            data: fd,
            processData: false,
            contentType: false,
            dataType: "json",
            success: function(res) {
                btn.prop('disabled', false).html('<i class="fas fa-search-plus me-1"></i> Analisis & Tampilkan Preview Editable Sebelum Simpan (Rekomendasi)');
                if (res.status === 'success') {
                    stagedUploadPresetConfig = res.preset_config || null;
                    let fmtLbl = (res.format_detected === 'template_form_builder')
                        ? 'Template Form Builder (' + (res.source_type || 'csv').toUpperCase() + ')'
                        : 'Dokumen Checksheet Pabrik (' + (res.source_type || 'file').toUpperCase() + ')';
                    $('#lblPreviewFormatBadge').text(fmtLbl);
                    $('#lblPreviewPresetBadge').toggleClass('d-none', !stagedUploadPresetConfig);

                    renderSmartPreviewRows(res.items || []);

                    if (res.catatan_sop) {
                        $('#txtPreviewSop').val(res.catatan_sop);
                        $('#boxPreviewSopWrap').removeClass('d-none');
                    } else {
                        $('#txtPreviewSop').val('');
                        $('#boxPreviewSopWrap').addClass('d-none');
                    }

                    $('#boxSmartUploadPreview').removeClass('d-none');
                    $('#btnApplyParsedUpload').removeClass('d-none');
                } else {
                    alert(res.message || 'Gagal menganalisis dokumen.');
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html('<i class="fas fa-search-plus me-1"></i> Analisis & Tampilkan Preview Editable Sebelum Simpan (Rekomendasi)');
                if (xhr && xhr.status === 401) return;
                alert("Gagal menganalisis file upload!");
            }
        });
    });

    // Simpan Hasil Preview Editable ke Form Builder
    $('#btnApplyParsedUpload').on('click', function() {
        let collected = [];
        $('#tbodySmartUploadPreview tr.smart-prev-row').each(function() {
            let baseObj = {};
            try { baseObj = JSON.parse($(this).attr('data-raw') || '{}'); } catch (e) {}
            baseObj.urutan         = $(this).find('.inp-sp-urutan').val().trim();
            baseObj.parent_urutan  = $(this).find('.inp-sp-parent').val().trim();
            baseObj.nama_parameter = $(this).find('.inp-sp-name').val().trim();
            baseObj.tipe_input     = $(this).find('.sel-sp-tipe').val();
            let minS = $(this).find('.inp-sp-min').val();
            let maxS = $(this).find('.inp-sp-max').val();
            baseObj.batas_min      = minS !== '' ? parseFloat(minS) : null;
            baseObj.batas_max      = maxS !== '' ? parseFloat(maxS) : null;
            baseObj.shift_rule     = $(this).find('.sel-sp-shift').val() || 'all';
            if (baseObj.nama_parameter !== '') {
                collected.push(baseObj);
            }
        });

        if (collected.length === 0) {
            alert('Daftar parameter pada preview kosong!');
            return;
        }

        let mode = $('input[name="import_mode"]:checked').val() || 'replace';
        let btn  = $(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: "<?= base_url('form-builder/apply-upload') ?>",
            type: "POST",
            data: {
                revision_id: currentRevisionId,
                import_mode: mode,
                items_json: JSON.stringify(collected),
                catatan_sop: $('#txtPreviewSop').val(),
                preset_config: stagedUploadPresetConfig ? JSON.stringify(stagedUploadPresetConfig) : ''
            },
            dataType: "json",
            success: function(res) {
                btn.prop('disabled', false).html('<i class="fas fa-check-circle"></i> Konfirmasi & Simpan Hasil Preview');
                if (res.status === 'success') {
                    $('#modalImportCsv').modal('hide');
                    alert(res.message);
                    loadTableData(false, currentRevisionId);
                } else {
                    alert(res.message || 'Gagal menerapkan hasil preview.');
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html('<i class="fas fa-check-circle"></i> Konfirmasi & Simpan Hasil Preview');
                if (xhr && xhr.status === 401) return;
                alert('Gagal menyimpan hasil preview!');
            }
        });
    });

    // 3. Submit Langsung File CSV / Excel / PDF untuk Regenerate Parameter
    $('#formImportCsv').submit(function(e) {
        e.preventDefault();
        let fileInput = document.getElementById('csvFileInput');
        if (!fileInput.files || fileInput.files.length === 0) {
            alert("Pilih file CSV, Excel, atau PDF terlebih dahulu!");
            return;
        }

        let mode = $('input[name="import_mode"]:checked').val() || 'replace';
        let confirmMsg = (mode === 'replace')
            ? "PERINGATAN: Mode Regenerate Total akan menghapus seluruh parameter lama pada revisi ini dan menggantikannya dengan hasil pembacaan file.\n\nLanjutkan?"
            : "Parameter dari file akan ditambahkan ke bagian bawah form.\n\nLanjutkan?";

        if (!confirm(confirmMsg)) {
            return;
        }

        let formData = new FormData();
        formData.append('revision_id', currentRevisionId);
        formData.append('import_mode', mode);
        formData.append('csv_file', fileInput.files[0]);

        let btn = $('#btnSubmitImportCsv');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Memproses Dokumen...');

        $.ajax({
            url: "<?= base_url('form-builder/import-csv') ?>",
            type: "POST",
            data: formData,
            processData: false,
            contentType: false,
            dataType: "json",
            success: function(res) {
                btn.prop('disabled', false).html('<i class="fas fa-bolt"></i> Upload & Regenerate Langsung');
                if (res.status === 'success') {
                    $('#modalImportCsv').modal('hide');
                    alert(res.message);
                    loadTableData(false, currentRevisionId);
                } else {
                    alert(res.message || 'Gagal memproses file.');
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html('<i class="fas fa-bolt"></i> Upload & Regenerate Langsung');
                if (xhr && xhr.status === 401) return;
                alert("Gagal mengupload dokumen! Cek tab Console untuk detail.");
            }
        });
    });

    // ==========================================================
    // FITUR PRESET STANDAR VARIAN (PILIH MODEL / TIPE CHIP / LAINNYA - OPSI B)
    // ==========================================================
    let presetDraft = { enabled: 0, category_type: 'chip', label_dropdown: 'Pilih Tipe Chip', options: [] };
    let activePresetVarIdx = 0;

    function getNumericLeavesWithBreadcrumbs() {
        let list = window.currentParamsList || [];
        let byId = {};
        list.forEach(function(p) { byId[String(p.id)] = p; });

        let out = [];
        list.forEach(function(p) {
            if (!p.kolom_db || p.tipe_input !== 'number') return;
            let parts = [p.nama_parameter || p.kolom_db];
            let pid = p.parent_id ? String(p.parent_id) : '';
            let guard = 0;
            while (pid && byId[pid] && guard++ < 8) {
                parts.unshift(byId[pid].nama_parameter || '');
                pid = byId[pid].parent_id ? String(byId[pid].parent_id) : '';
            }
            out.push({
                col: String(p.kolom_db).toLowerCase(),
                path: parts.filter(Boolean).join(' ➔ '),
                defMin: p.batas_min,
                defMax: p.batas_max
            });
        });
        return out;
    }

    function syncCurrentPresetRulesFromDom() {
        if (!presetDraft.options[activePresetVarIdx]) return;
        let rules = {};
        $('#tbodyPresetParamRules tr.preset-rule-row').each(function() {
            let col = $(this).attr('data-col');
            let act = $(this).find('.chk-pr-active').is(':checked') ? 1 : 0;
            let minS = $(this).find('.inp-pr-min').val();
            let maxS = $(this).find('.inp-pr-max').val();
            if (act === 0 || minS !== '' || maxS !== '') {
                rules[col] = {
                    active: act,
                    min: (act && minS !== '') ? parseFloat(minS) : null,
                    max: (act && maxS !== '') ? parseFloat(maxS) : null
                };
            }
        });
        presetDraft.options[activePresetVarIdx].rules = rules;
    }

    function renderPresetVariantListAndTable() {
        let listEl = $('#listPresetVariants');
        listEl.empty();

        if (presetDraft.options.length === 0) {
            listEl.html('<div class="text-muted fst-italic p-2">Belum ada varian. Ketik nama Chip / Model di atas lalu klik + Tambah.</div>');
            $('#lblActiveVariantName').text('Belum Ada Varian');
            $('#tbodyPresetParamRules').html('<tr><td colspan="4" class="text-center text-muted py-3">Tambahkan minimal 1 pilihan varian di sebelah kiri terlebih dahulu.</td></tr>');
            return;
        }

        if (activePresetVarIdx >= presetDraft.options.length) {
            activePresetVarIdx = 0;
        }

        presetDraft.options.forEach(function(opt, idx) {
            let isAct = (idx === activePresetVarIdx);
            let ruleCnt = opt.rules ? Object.keys(opt.rules).length : 0;
            listEl.append(
                '<div class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2 ' + (isAct ? 'active' : '') + ' item-preset-var" data-idx="' + idx + '" style="cursor:pointer;">' +
                '<div class="text-truncate me-2"><span class="fw-bold">' + $('<div>').text(opt.name).html() + '</span><br><small class="' + (isAct ? 'text-light' : 'text-muted') + '">' + ruleCnt + ' parameter diatur</small></div>' +
                '<button type="button" class="btn btn-xs ' + (isAct ? 'btn-light text-danger' : 'btn-outline-danger') + ' py-0 px-1 btn-del-preset-var" data-idx="' + idx + '" title="Hapus Varian"><i class="fas fa-trash"></i></button>' +
                '</div>'
            );
        });

        let curVar = presetDraft.options[activePresetVarIdx];
        $('#lblActiveVariantName').text(curVar.name);

        let numLeaves = getNumericLeavesWithBreadcrumbs();
        let tbody = $('#tbodyPresetParamRules');
        tbody.empty();

        if (numLeaves.length === 0) {
            tbody.html('<tr><td colspan="4" class="text-center text-muted py-3">Belum ada parameter bertipe Angka (number) pada form ini.</td></tr>');
            return;
        }

        numLeaves.forEach(function(lf) {
            let r = (curVar.rules && curVar.rules[lf.col]) ? curVar.rules[lf.col] : null;
            let isAct = (!r || r.active === undefined || parseInt(r.active) === 1);
            let minV = (r && r.min !== null && r.min !== undefined) ? r.min : '';
            let maxV = (r && r.max !== null && r.max !== undefined) ? r.max : '';
            let defHint = (lf.defMin !== null || lf.defMax !== null)
                ? 'Default: ' + (lf.defMin !== null ? lf.defMin : '-∞') + ' ~ ' + (lf.defMax !== null ? lf.defMax : '∞')
                : 'Default: Bebas';

            tbody.append(
                '<tr class="preset-rule-row" data-col="' + lf.col + '">' +
                '<td><div class="fw-semibold">' + $('<div>').text(lf.path).html() + ' <code class="text-primary">[' + lf.col + ']</code></div><small class="text-muted">' + defHint + '</small></td>' +
                '<td class="text-center"><input type="checkbox" class="form-check-input chk-pr-active" ' + (isAct ? 'checked' : '') + '></td>' +
                '<td><input type="number" step="any" class="form-control form-control-sm text-center inp-pr-min" value="' + minV + '" placeholder="Default" ' + (isAct ? '' : 'disabled') + '></td>' +
                '<td><input type="number" step="any" class="form-control form-control-sm text-center inp-pr-max" value="' + maxV + '" placeholder="Default" ' + (isAct ? '' : 'disabled') + '></td>' +
                '</tr>'
            );
        });
    }

    function updatePresetToggleStatusNote() {
        let isEn = $('#chkPresetEnabled').is(':checked');
        let hasItems = Array.isArray(presetDraft.options) && presetDraft.options.length > 0;
        $('#presetToggleStatusNote').toggleClass('d-none', isEn || !hasItems);
    }

    $('#btnOpenPresetConfig').on('click', function() {
        if (!currentRevisionId) {
            alert('Pilih dan muat form terlebih dahulu!');
            return;
        }
        let rev = window.currentRevision || {};
        let parsed = parseJsonSafe(rev.preset_config);
        if (parsed && Array.isArray(parsed.options)) {
            presetDraft = {
                enabled: parsed.enabled ? 1 : 0,
                category_type: parsed.category_type || 'custom',
                label_dropdown: (parsed.label_dropdown !== undefined && parsed.label_dropdown !== null) ? String(parsed.label_dropdown) : '',
                options: JSON.parse(JSON.stringify(parsed.options))
            };
        } else {
            presetDraft = { enabled: 0, category_type: 'custom', label_dropdown: '', options: [] };
        }
        activePresetVarIdx = 0;
        $('#chkPresetEnabled').prop('checked', !!presetDraft.enabled);
        $('#selPresetCategory').val(presetDraft.category_type);
        $('#inpPresetLabel').val(presetDraft.label_dropdown);
        $('#inpNewVariantName').val('');
        renderPresetVariantListAndTable();
        updatePresetToggleStatusNote();
        $('#modalPresetConfig').modal('show');
    });

    $('#chkPresetEnabled').on('change', function() {
        presetDraft.enabled = $(this).is(':checked') ? 1 : 0;
        updatePresetToggleStatusNote();
    });

    $('#selPresetCategory').on('change', function() {
        let v = $(this).val();
        let templateLabels = ['Pilih Varian', 'Pilih Model', 'Pilih Tipe Chip'];
        if (v === 'varian') $('#inpPresetLabel').val('Pilih Varian');
        else if (v === 'model') $('#inpPresetLabel').val('Pilih Model');
        else if (v === 'chip') $('#inpPresetLabel').val('Pilih Tipe Chip');
        else {
            let cur = $('#inpPresetLabel').val().trim();
            if (templateLabels.indexOf(cur) !== -1) {
                $('#inpPresetLabel').val('');
            }
            $('#inpPresetLabel').focus();
        }
    });

    $('#btnAddPresetVariant').on('click', function() {
        syncCurrentPresetRulesFromDom();
        let name = $('#inpNewVariantName').val().trim();
        if (!name) {
            alert('Ketik nama Varian / Model / Tipe terlebih dahulu!');
            return;
        }
        presetDraft.options.push({ name: name, rules: {} });
        activePresetVarIdx = presetDraft.options.length - 1;
        $('#inpNewVariantName').val('');
        $('#chkPresetEnabled').prop('checked', true);
        presetDraft.enabled = 1;
        renderPresetVariantListAndTable();
        updatePresetToggleStatusNote();
    });

    $(document).on('click', '.item-preset-var', function(e) {
        if ($(e.target).closest('.btn-del-preset-var').length > 0) return;
        syncCurrentPresetRulesFromDom();
        activePresetVarIdx = parseInt($(this).attr('data-idx'), 10) || 0;
        renderPresetVariantListAndTable();
    });

    $(document).on('click', '.btn-del-preset-var', function(e) {
        e.stopPropagation();
        syncCurrentPresetRulesFromDom();
        let idx = parseInt($(this).attr('data-idx'), 10);
        presetDraft.options.splice(idx, 1);
        if (activePresetVarIdx >= presetDraft.options.length) activePresetVarIdx = Math.max(0, presetDraft.options.length - 1);
        renderPresetVariantListAndTable();
        updatePresetToggleStatusNote();
    });

    $(document).on('change', '.chk-pr-active', function() {
        let tr = $(this).closest('tr');
        let act = $(this).is(':checked');
        tr.find('.inp-pr-min, .inp-pr-max').prop('disabled', !act);
        if (!act) tr.find('.inp-pr-min, .inp-pr-max').val('');
    });

    $('#btnSavePresetConfig').on('click', function() {
        syncCurrentPresetRulesFromDom();
        presetDraft.enabled        = $('#chkPresetEnabled').is(':checked') ? 1 : 0;
        presetDraft.category_type  = $('#selPresetCategory').val() || 'custom';
        presetDraft.label_dropdown = $('#inpPresetLabel').val().trim();

        if (presetDraft.enabled && presetDraft.options.length === 0) {
            alert('Tambahkan minimal 1 pilihan varian jika fitur Preset Varian diaktifkan!');
            return;
        }
        if (presetDraft.enabled && !presetDraft.label_dropdown) {
            alert('Isi terlebih dahulu "Judul Label Dropdown di Atas Tabel Form" (misal: Pilih Varian / Pilih Model)!');
            $('#inpPresetLabel').focus();
            return;
        }

        let btn = $(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Menyimpan...');

        $.post("<?= base_url('form-builder/save-preset-config') ?>", {
            revision_id: currentRevisionId,
            preset_config: JSON.stringify(presetDraft)
        }, function(res) {
            btn.prop('disabled', false).html('<i class="fas fa-save"></i> Simpan Pengaturan Preset Varian');
            if (res.status === 'success') {
                if (window.currentRevision) {
                    window.currentRevision.preset_config = res.preset_config ? JSON.stringify(res.preset_config) : null;
                }
                $('#modalPresetConfig').modal('hide');
                alert(res.message);
                loadTableData(false, currentRevisionId);
            } else {
                alert(res.message || 'Gagal menyimpan Preset Varian.');
            }
        }, 'json');
    });

    // ==========================================================
    // FITUR TAMBAH & HAPUS TABEL BARU DENGAN PILIHAN BENTUK
    // ==========================================================

    $('#btnAddNewTable').click(function() {
        if (!currentRevisionId) {
            alert('Pilih dan muat form terlebih dahulu!');
            return;
        }
        $('#formNewTable')[0].reset();
        $('#newTableLayoutType').val('horizontal').trigger('change');

        // Hitung halaman yang sudah ada pada form ini untuk menyusun dropdown penempatan halaman secara cerdas
        let revCur  = window.currentRevision || {};
        let hcCur   = parseHistoryConfigSafe(revCur.history_config) || {};
        let mpCur   = (hcCur && hcCur.multi_page_config && typeof hcCur.multi_page_config === 'object') ? hcCur.multi_page_config : {};
        let existingPages = {};
        let maxPage = 1;
        getNonStackedExtraTablesJs().forEach(function(ex, idx) {
            let tp = (mpCur.table_pages && mpCur.table_pages[String(ex.table_index)]) || {};
            let pNum = parseInt(tp.page, 10) || ((mpCur.enabled && mpCur.split_tables_as_pages) ? (idx + 2) : 1);
            if (pNum >= 2) {
                existingPages[pNum] = tp.label || ('Hal ' + pNum);
                if (pNum > maxPage) maxPage = pNum;
            }
        });
        let nextPageNum = maxPage + 1;

        let selPlace = $('#newTablePagePlacement');
        selPlace.empty()
            .append('<option value="page_1">Tetap di Halaman 1 (Gabung sejajar dengan Tabel 1)</option>')
            .append('<option value="new_page_same">Masuk Halaman Baru (Hal ' + nextPageNum + ') — 1 Sheet Excel (Atas-Bawah + Page Break, Rekomendasi Print Bolak-Balik)</option>')
            .append('<option value="new_page_sep">Masuk Halaman Baru (Hal ' + nextPageNum + ') — Sheet / Tab Excel Berbeda (PDF tetap 1 file multi-halaman)</option>');

        Object.keys(existingPages).map(function(k) { return parseInt(k, 10); }).sort(function(a, b) { return a - b; }).forEach(function(pNum) {
            selPlace.append($('<option>').val('join_page:' + pNum).text('Gabung ke Halaman ' + pNum + ' (' + existingPages[pNum] + ' — sejajar di Hal ' + pNum + ')'));
        });

        selPlace.val('page_1');
        $('#newTablePageNumber').val(nextPageNum);
        $('#newTablePageLabel').val('').attr('placeholder', 'Cth: Hal ' + nextPageNum);
        $('#newTablePageTitle').val('');
        $('#boxNewTablePageMeta').addClass('d-none');

        $('#modalNewTable').modal('show');
    });

    function updateNewTablePagePlacementUI() {
        let lay = $('#newTableLayoutType').val() || 'horizontal';
        if (lay === 'vertical') {
            $('#boxNewTablePagePlacement').addClass('d-none');
            return;
        }
        $('#boxNewTablePagePlacement').removeClass('d-none');
        let pv = ($('#newTablePagePlacement').val() || 'page_1');
        let isNewPage = (pv === 'new_page_same' || pv === 'new_page_sep');
        $('#boxNewTablePageMeta').toggleClass('d-none', !isNewPage);
    }

    $('#newTablePagePlacement').on('change', updateNewTablePagePlacementUI);

    $('#newTableLayoutType').change(function() {
        let val = $(this).val();
        if (val === 'matrix') {
            $('#boxMatrixOptions').removeClass('d-none');
            $('#boxSimpleOptions').addClass('d-none');
        } else {
            $('#boxMatrixOptions').addClass('d-none');
            $('#boxSimpleOptions').removeClass('d-none');
        }
        updateNewTablePagePlacementUI();
    });

    $('#selMatrixTemplate').change(function() {
        let val = $(this).val();
        if (val === 'front_back') {
            $('#inpCustomMatrixRows').val('Front 1, Front 2, Back 1, Back 2');
        } else if (val === 'xyzt') {
            $('#inpCustomMatrixRows').val('X, Y, Z, θ');
        } else if (val === 'samples_5') {
            $('#inpCustomMatrixRows').val('Sample 1, Sample 2, Sample 3, Sample 4, Sample 5');
        }
    });

    $('#formNewTable').submit(function(e) {
        e.preventDefault();
        let tableName = $('#newTableName').val().trim();
        if (!tableName) {
            alert('Nama tabel wajib diisi!');
            return;
        }

        let layoutType = $('#newTableLayoutType').val();
        let payload = {
            revision_id: currentRevisionId,
            table_name: tableName,
            layout_type: layoutType
        };

        if (layoutType === 'matrix') {
            payload.matrix_rows = $('#inpCustomMatrixRows').val();
            payload.first_col_name = $('#inpMatrixFirstCol').val().trim() || 'Result';
        } else {
            payload.initial_param_name = $('#inpSimpleParamName').val().trim() || 'Parameter 1';
            payload.initial_tipe_input = $('#selSimpleTipeInput').val();
        }

        if (layoutType !== 'vertical') {
            let placeRaw = ($('#newTablePagePlacement').val() || 'page_1');
            if (placeRaw.indexOf('join_page:') === 0) {
                payload.page_placement = 'join_page';
                payload.page_number    = parseInt(placeRaw.split(':')[1], 10) || 2;
                payload.page_label     = '';
                payload.page_title     = '';
            } else {
                payload.page_placement = placeRaw;
                payload.page_number    = parseInt($('#newTablePageNumber').val(), 10) || 2;
                payload.page_label     = ($('#newTablePageLabel').val() || '').trim();
                payload.page_title     = ($('#newTablePageTitle').val() || '').trim();
            }
        }

        let btn = $('#btnSubmitNewTable');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Membuat Tabel...');

        $.ajax({
            url: "<?= base_url('form-builder/add-table') ?>",
            type: "POST",
            data: payload,
            dataType: "json",
            success: function(res) {
                btn.prop('disabled', false).html('<i class="fas fa-plus"></i> Buat Tabel Baru');
                if (res.status === 'success') {
                    $('#modalNewTable').modal('hide');
                    if (window.currentRevision && res.history_config !== undefined) {
                        window.currentRevision.history_config = res.history_config;
                    }
                    alert(res.message);
                    loadTableData(false);
                } else {
                    alert(res.message || 'Gagal membuat tabel baru.');
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html('<i class="fas fa-plus"></i> Buat Tabel Baru');
                console.error("Add table error:", xhr.responseText);
                alert('Gagal membuat tabel baru! Cek Console.');
            }
        });
    });

    $(document).on('click', '.btn-delete-table', function() {
        let tIdx = $(this).data('table-index');
        let tName = $(this).data('table-name') || ('Tabel ' + tIdx);

        if (!confirm('PERINGATAN: Apakah Anda yakin ingin menghapus seluruh ' + tName + ' beserta semua parameternya?\n\nTindakan ini tidak dapat dibatalkan.')) {
            return;
        }

        $.ajax({
            url: "<?= base_url('form-builder/delete-table') ?>",
            type: "POST",
            data: {
                revision_id: currentRevisionId,
                table_index: tIdx
            },
            dataType: "json",
            success: function(res) {
                if (res.status === 'success') {
                    alert(res.message);
                    loadTableData(false);
                } else {
                    alert(res.message || 'Gagal menghapus tabel.');
                }
            },
            error: function(xhr) {
                console.error("Delete table error:", xhr.responseText);
                alert('Gagal menghapus tabel! Cek Console.');
            }
        });
    });

    // ==========================================================
    // FITUR EDIT TIPE TABEL (KONVERSI TANPA BUAT ULANG PARAMETER)
    // ==========================================================

    function updateEditTableTypeUI() {
        let curType    = $('#editTableCurrentType').val() || 'horizontal';
        let targetType = $('#editTableTargetType').val() || 'horizontal';
        let tIdx       = parseInt($('#editTableIndex').val() || '1', 10);
        let rowsText   = ($('#inpEditMatrixRows').val() || '').trim();
        let rowCount   = rowsText ? rowsText.split(',').map(s => s.trim()).filter(Boolean).length : 0;
        let stackGroup = ($('#selEditStackParentGroup').val() || '').trim();

        if (targetType === 'matrix') {
            $('#boxEditMatrixOptions').removeClass('d-none');
        } else {
            $('#boxEditMatrixOptions').addClass('d-none');
        }

        // Opsi Penempatan Tabel 2+ (Halaman Baru / Lipat) relevan untuk Tabel 2, 3, dst. pada mode Mendatar maupun Matriks
        if (tIdx >= 2 && targetType !== 'vertical') {
            $('#boxEditStackOptions').removeClass('d-none');
            // Sembunyikan opsi Lipat jika targetType = matrix (karena lipat hanya untuk tabel mendatar)
            $('#selEditStackParentGroup option.opt-stack-group').prop('disabled', targetType !== 'horizontal').toggleClass('d-none', targetType !== 'horizontal');
            if (targetType !== 'horizontal' && stackGroup !== '' && stackGroup !== '__PAGE_SAME__' && stackGroup !== '__PAGE_SEP__') {
                $('#selEditStackParentGroup').val('');
                stackGroup = '';
            }
            let isPageOpt = (stackGroup === '__PAGE_SAME__' || stackGroup === '__PAGE_SEP__');
            $('#boxEditTablePageMeta').toggleClass('d-none', !isPageOpt);
        } else {
            $('#boxEditStackOptions').addClass('d-none');
            $('#boxEditTablePageMeta').addClass('d-none');
        }

        let infoBox = $('#boxEditTableImpactInfo');
        infoBox.removeClass('alert-info alert-warning alert-success');

        let pageNote = '';
        if (tIdx >= 2 && stackGroup === '__PAGE_SAME__') {
            pageNote = ' Di <b>History Web</b> tampil di bawah Halaman 1, di <b>Excel</b> dicetak di <b>Sheet yang Sama (Atas–Bawah + Page Break)</b>, dan di <b>PDF</b> pindah ke halaman baru!';
        } else if (tIdx >= 2 && stackGroup === '__PAGE_SEP__') {
            pageNote = ' Di <b>History Web</b> tampil di bawah Halaman 1, di <b>Excel</b> dicetak di <b>Sheet / Tab Terpisah</b>, dan di <b>PDF</b> pindah ke halaman baru!';
        }

        if (targetType === 'matrix') {
            if (curType === 'matrix') {
                infoBox.addClass('alert-info').html(
                    '<i class="fas fa-sync-alt me-1"></i> <b>Perbarui Konfigurasi Matriks Tabel ' + tIdx + ':</b> ' +
                    'Baris sampel akan diselaraskan menjadi <b>' + rowCount + ' baris</b> (' + $('<div>').text(rowsText || '-').html() + '). ' +
                    'Sel pada baris yang namanya tetap sama tidak akan hilang.' + pageNote
                );
            } else {
                infoBox.addClass('alert-success').html(
                    '<i class="fas fa-magic me-1"></i> <b>Konversi ke Matriks Grid 2D (Tabel ' + tIdx + '):</b> ' +
                    'Seluruh kolom header, grup bertingkat, tipe input, dan batas Min/Max akan dipertahankan lalu otomatis digandakan menjadi <b>' + rowCount + ' baris sampel</b>.' + pageNote
                );
            }
        } else if (targetType === 'horizontal') {
            let stackNote = (tIdx >= 2 && stackGroup !== '' && stackGroup !== '__PAGE_SAME__' && stackGroup !== '__PAGE_SEP__')
                ? ' Di <b>History Web, Excel, &amp; PDF</b>, tabel ini akan <b>dilipat menumpuk di bawah grup "' + $('<div>').text(stackGroup).html() + '" (Tabel 1)</b> agar lebar halaman tetap ringkas!'
                : pageNote;
            if (curType === 'matrix') {
                infoBox.addClass('alert-warning').html(
                    '<i class="fas fa-compress-arrows-alt me-1"></i> <b>Konversi Matriks 2D &rarr; Mendatar 1 Baris (Tabel ' + tIdx + '):</b> ' +
                    'Seluruh kolom header tetap utuh dan diringkas menjadi <b>1 baris input</b> (mengambil tipe input &amp; batas Min/Max dari baris sampel pertama).' + stackNote
                );
            } else if (curType === 'vertical') {
                infoBox.addClass('alert-success').html(
                    '<i class="fas fa-arrows-alt-h me-1"></i> <b>Ubah Arah Startup Menurun &rarr; Mendatar (1 Baris):</b> ' +
                    'Seluruh parameter akan tetap utuh dan langsung tampil sebagai tabel horizontal mendatar.'
                );
            } else if (tIdx >= 2 && (stackGroup === '__PAGE_SAME__' || stackGroup === '__PAGE_SEP__')) {
                infoBox.addClass('alert-success').html(
                    '<i class="fas fa-copy me-1"></i> <b>Mode Halaman Baru Aktif (Tabel ' + tIdx + '):</b>' + pageNote
                );
            } else if (tIdx >= 2 && stackGroup !== '') {
                infoBox.addClass('alert-success').html(
                    '<i class="fas fa-layer-group me-1"></i> <b>Mode Lipat / Tumpuk Aktif (Tabel ' + tIdx + '):</b>' + stackNote
                );
            } else {
                infoBox.addClass('alert-info').html(
                    '<i class="fas fa-info-circle me-1"></i> Tabel ' + tIdx + ' bertipe <b>Mendatar (1 Baris)</b>' +
                    (tIdx >= 2 ? ' (tampil sejajar biasa di History/Excel). Pilih opsi di atas jika ingin memisahnya jadi <b>Halaman Baru</b> atau melipatnya ke bawah Tabel 1.' : '. Pilih <b>Matriks Grid 2D</b> jika ingin mengubahnya menjadi multi-baris sampel.')
                );
            }
        } else if (targetType === 'vertical') {
            if (curType === 'vertical') {
                infoBox.addClass('alert-info').html(
                    '<i class="fas fa-info-circle me-1"></i> Form Startup ini saat ini sudah bertipe <b>Menurun (Vertikal Checklist)</b>.'
                );
            } else {
                infoBox.addClass('alert-warning').html(
                    '<i class="fas fa-arrows-alt-v me-1"></i> <b>Ubah ke Menurun (Vertikal Checklist Startup):</b> ' +
                    'Seluruh parameter akan disatukan ke tampilan vertikal checklist Startup (jika ada baris matriks reguler akan diringkas jadi 1 baris per item).'
                );
            }
        }
    }

    $(document).on('click', '.btn-edit-table-type', function() {
        if (!currentRevisionId) {
            alert('Pilih dan muat form terlebih dahulu!');
            return;
        }
        let btn        = $(this);
        let tIdx       = parseInt(btn.data('table-index') || '1', 10);
        let tName      = btn.data('table-name') || ('Tabel ' + tIdx);
        let curType    = (btn.data('current-type') || 'horizontal').toString();
        let kategori   = (btn.data('kategori') || '').toString().toLowerCase();
        let gridHdr    = btn.data('grid-header') || (kategori === 'foregoing' ? 'Pos' : 'Sample / Label');
        let gridLvl    = parseInt(btn.attr('data-grid-level') || '0', 10) || 0;
        let colMode    = btn.data('col-mode') || 'suffix';
        let stackGroup = (btn.attr('data-stack-group') || '').trim();
        let pageMode   = (btn.attr('data-page-mode') || '').trim();
        let pageNumVal = parseInt(btn.attr('data-page-num') || '1', 10) || 1;
        let pageLabel  = (btn.attr('data-page-label') || '').trim();
        let pageTitle  = (btn.attr('data-page-title') || '').trim();
        let gridRows   = btn.attr('data-grid-rows') || '[]';
        let t1GroupsRaw = btn.attr('data-table1-groups') || '[]';
        let parsedRows = [];
        let t1Groups   = [];
        try { parsedRows = JSON.parse(gridRows); } catch (e) { parsedRows = []; }
        try { t1Groups   = JSON.parse(t1GroupsRaw); } catch (e) { t1Groups = []; }

        let isStartup = (kategori === 'startup' || kategori === 'startup_horizontal');
        $('#editTableIndex').val(tIdx);
        $('#editTableCurrentType').val(curType);
        $('#editTableKategori').val(kategori);

        $('#lblEditTableTitle').text('Tabel ' + tIdx);
        $('#lblEditTableName').text('Tabel ' + tIdx + ': ' + tName);

        let curBadgeMap = {
            horizontal: { text: 'Mendatar (1 Baris)', cls: 'bg-secondary' },
            matrix:     { text: 'Matriks Grid 2D (' + parsedRows.length + ' Baris)', cls: 'bg-info text-dark' },
            vertical:   { text: 'Menurun (Vertikal Checklist)', cls: 'bg-primary' }
        };
        let bInfo = curBadgeMap[curType] || curBadgeMap.horizontal;
        $('#badgeEditTableCurrent').attr('class', 'badge ' + bInfo.cls).text(bInfo.text);

        // Tampilkan opsi Vertikal hanya untuk form kategori Startup
        if (isStartup) {
            $('#optEditTableVertical').removeClass('d-none').prop('disabled', false);
        } else {
            $('#optEditTableVertical').addClass('d-none').prop('disabled', true);
        }

        // Isi dropdown penempatan Tabel 2+ (Sejajar / Halaman Baru Sheet Sama / Halaman Baru Tab Berbeda / Lipat di bawah Tabel 1)
        let selStack = $('#selEditStackParentGroup');
        selStack.empty()
            .append('<option value="">-- Gabung Sejajar ke Samping Biasa --</option>')
            .append('<option value="__PAGE_SAME__">📄 Halaman Baru — Di Sheet Excel yang Sama (Atas-Bawah + Page Break, ala SM-LM-001)</option>')
            .append('<option value="__PAGE_SEP__">📑 Halaman Baru — Di Sheet / Tab Excel Berbeda (ala SM-CS-001)</option>');
        t1Groups.forEach(function(g) {
            let gName = (g && g.name) ? String(g.name) : '';
            let lCnt  = (g && g.leaf_cnt) ? parseInt(g.leaf_cnt, 10) : 1;
            if (!gName) return;
            let optTxt = '📚 Lipat di bawah grup "' + gName + '" (Tabel 1 — ' + lCnt + ' kolom)';
            selStack.append($('<option class="opt-stack-group">').val(gName).text(optTxt));
        });

        let initPlacement = stackGroup;
        if (initPlacement === '' && pageMode === 'same_sheet') initPlacement = '__PAGE_SAME__';
        else if (initPlacement === '' && pageMode === 'separate_sheet') initPlacement = '__PAGE_SEP__';
        selStack.val(initPlacement);
        $('#inpEditTablePageNum').val(pageNumVal >= 2 ? pageNumVal : 2);
        $('#inpEditTablePageLabel').val(pageLabel);
        $('#inpEditTablePageTitle').val(pageTitle);

        // Pre-fill konfigurasi matriks yang paling masuk akal
        let defaultRows = parsedRows.length > 0
            ? parsedRows.join(', ')
            : (kategori === 'foregoing' ? 'X, Y, Z, θ' : 'Sample 1, Sample 2');
        $('#selEditMatrixTemplate').val('');
        $('#inpEditMatrixRows').val(defaultRows);
        $('#inpEditGridHeader').val(gridHdr);
        $('#selEditGridHeaderLevel').val(String(gridLvl));
        $('#selEditColCodeMode').val(colMode);

        // Pada Tabel 2+, pertahankan tipe saat ini agar user bisa langsung ubah posisi Halaman Baru / Lipat tanpa tak sengaja mengubah tipe
        let suggestedTarget = (tIdx >= 2 && (curType === 'horizontal' || curType === 'matrix'))
            ? curType
            : ((curType === 'matrix') ? 'horizontal' : (curType === 'vertical' ? 'horizontal' : 'matrix'));
        $('#editTableTargetType').val(suggestedTarget);

        updateEditTableTypeUI();
        $('#modalEditTableType').modal('show');
    });

    $('#editTableTargetType').on('change', updateEditTableTypeUI);
    $('#selEditStackParentGroup').on('change', updateEditTableTypeUI);
    $('#inpEditMatrixRows').on('input', updateEditTableTypeUI);

    $('#selEditMatrixTemplate').on('change', function() {
        let val = $(this).val();
        if (val === 'samples_2') {
            $('#inpEditMatrixRows').val('Sample 1, Sample 2');
            $('#inpEditGridHeader').val('Sample / Label');
        } else if (val === 'front_back') {
            $('#inpEditMatrixRows').val('Front 1, Front 2, Back 1, Back 2');
            $('#inpEditGridHeader').val('Sample / Label');
        } else if (val === 'xyzt') {
            $('#inpEditMatrixRows').val('X, Y, Z, θ');
            $('#inpEditGridHeader').val('Pos');
        } else if (val === 'samples_5') {
            $('#inpEditMatrixRows').val('Sample 1, Sample 2, Sample 3, Sample 4, Sample 5');
            $('#inpEditGridHeader').val('Sample / Label');
        } else if (val === 'shifts_abc') {
            $('#inpEditMatrixRows').val('Shift A, Shift B, Shift C');
            $('#inpEditGridHeader').val('Shift');
        }
        updateEditTableTypeUI();
    });

    $('#formEditTableType').on('submit', function(e) {
        e.preventDefault();
        let tIdx       = $('#editTableIndex').val() || 1;
        let curType    = $('#editTableCurrentType').val() || 'horizontal';
        let targetType = $('#editTableTargetType').val();

        if (targetType === 'matrix' && !$('#inpEditMatrixRows').val().trim()) {
            alert('Daftar baris sampel Matriks Grid 2D wajib diisi!');
            return;
        }

        if (curType === 'matrix' && targetType !== 'matrix') {
            if (!confirm('Konfirmasi: Tabel ' + tIdx + ' akan diringkas menjadi 1 baris per kolom (baris sampel ke-2 dst. akan dihapus dari struktur tabel ini, tetapi seluruh kolom header & pengaturan baris pertama tetap dipertahankan).\n\nLanjutkan?')) {
                return;
            }
        }

        let payload = {
            revision_id: currentRevisionId,
            table_index: tIdx,
            target_type: targetType
        };

        if (parseInt(tIdx, 10) >= 2 && targetType !== 'vertical') {
            let placementVal = ($('#selEditStackParentGroup').val() || '').trim();
            if (placementVal === '__PAGE_SAME__') {
                payload.stack_parent_group = '';
                payload.table_page_mode    = 'same_sheet';
                payload.table_page_number  = parseInt($('#inpEditTablePageNum').val(), 10) || 2;
                payload.table_page_label   = ($('#inpEditTablePageLabel').val() || '').trim();
                payload.table_page_title   = ($('#inpEditTablePageTitle').val() || '').trim();
            } else if (placementVal === '__PAGE_SEP__') {
                payload.stack_parent_group = '';
                payload.table_page_mode    = 'separate_sheet';
                payload.table_page_number  = parseInt($('#inpEditTablePageNum').val(), 10) || 2;
                payload.table_page_label   = ($('#inpEditTablePageLabel').val() || '').trim();
                payload.table_page_title   = ($('#inpEditTablePageTitle').val() || '').trim();
            } else {
                payload.stack_parent_group = (targetType === 'horizontal') ? placementVal : '';
                payload.table_page_mode    = 'inline';
            }
        }

        if (targetType === 'matrix') {
            payload.matrix_rows       = $('#inpEditMatrixRows').val().trim();
            payload.grid_header_label = $('#inpEditGridHeader').val().trim() || 'Sample / Label';
            payload.grid_header_level = parseInt($('#selEditGridHeaderLevel').val(), 10) || 0;
            payload.col_code_mode     = $('#selEditColCodeMode').val() || 'suffix';
        }

        let btn = $('#btnSubmitEditTableType');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Mengubah Tipe...');

        $.ajax({
            url: "<?= base_url('form-builder/edit-table-type') ?>",
            type: "POST",
            data: payload,
            dataType: "json",
            success: function(res) {
                btn.prop('disabled', false).html('<i class="fas fa-check-circle me-1"></i> Terapkan Tipe Tabel');
                if (res && res.status === 'success') {
                    $('#modalEditTableType').modal('hide');
                    if (window.currentRevision) {
                        if (res.new_kategori) window.currentRevision.kategori_form = res.new_kategori;
                        if (res.new_layout_mode) window.currentRevision.layout_mode = res.new_layout_mode;
                        if (res.history_config !== undefined) window.currentRevision.history_config = res.history_config;
                    }
                    if (res.new_kategori === 'startup' || res.new_kategori === 'startup_horizontal') {
                        $('#fbStartupLayoutSelect').val(res.new_kategori);
                    }
                    alert(res.message);
                    loadTableData(false);
                } else {
                    alert((res && res.message) ? res.message : 'Gagal mengubah tipe tabel.');
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html('<i class="fas fa-check-circle me-1"></i> Terapkan Tipe Tabel');
                console.error("Edit table type error:", xhr.responseText);
                alert('Gagal mengubah tipe tabel! Cek Console.');
            }
        });
    });

    // ==========================================================
    // FITUR PINDAH PARAMETER ANTAR TABEL (SATUAN / MASSAL)
    // ==========================================================

    let moveModalTablesCache = [];
    let moveModalSourceTbl   = null;
    let moveLastCheckedIdx   = null;

    function getMoveTopSelectedIds() {
        let ids = [];
        $('#listMoveParamsChecklist .chk-move-param:checked:not(:disabled)').each(function() {
            let v = parseInt($(this).val(), 10);
            if (v > 0) ids.push(v);
        });
        return ids;
    }

    function getMoveAllAffectedIds() {
        let set = new Set();
        $('#listMoveParamsChecklist .chk-move-param:checked').each(function() {
            let v = parseInt($(this).val(), 10);
            if (v > 0) set.add(v);
        });
        return set;
    }

    function syncMoveCheckboxCascade() {
        let items = $('#listMoveParamsChecklist .move-param-item');
        // Reset status auto-cascade terlebih dahulu
        items.each(function() {
            let row = $(this);
            let chk = row.find('.chk-move-param');
            if (chk.data('auto-locked')) {
                chk.prop('disabled', false).prop('checked', false).data('auto-locked', false);
                row.removeClass('opacity-75 bg-info bg-opacity-10');
                row.find('.badge-move-auto').addClass('d-none');
            }
        });

        // Kunci keturunan dari setiap induk yang dicentang manual
        let manualCheckedIds = new Set();
        $('#listMoveParamsChecklist .chk-move-param:checked').each(function() {
            manualCheckedIds.add(String($(this).val()));
        });

        items.each(function() {
            let row = $(this);
            let ancestors = String(row.attr('data-ancestors') || '').split(',').filter(Boolean);
            let hasCheckedAnc = ancestors.some(function(aId) { return manualCheckedIds.has(aId); });
            if (hasCheckedAnc) {
                let chk = row.find('.chk-move-param');
                chk.prop('checked', true).prop('disabled', true).data('auto-locked', true);
                row.addClass('opacity-75 bg-info bg-opacity-10');
                row.find('.badge-move-auto').removeClass('d-none');
            }
        });

        let topIds = getMoveTopSelectedIds();
        let allSet = getMoveAllAffectedIds();
        let countLabel = topIds.length + ' dipilih' + (allSet.size > topIds.length ? (' (' + allSet.size + ' total item)') : '');
        $('#badgeMoveSelectedCount').text(countLabel);
        $('#btnSubmitMoveParams').prop('disabled', topIds.length === 0);

        populateMoveTargetParents();
        updateMoveParamsImpactInfo();
    }

    function populateMoveTargetParents() {
        let targetVal = $('#selMoveTargetTable').val() || '';
        let selParent = $('#selMoveTargetParent');
        let prevVal   = selParent.val() || '';
        selParent.empty();

        if (targetVal === '__NEW__') {
            selParent.append('<option value="">-- Jadikan Parameter Utama (Root) di Tabel Baru --</option>');
            selParent.prop('disabled', true);
            return;
        }

        selParent.prop('disabled', false);
        let tNum = parseInt(targetVal, 10) || 1;
        selParent.append('<option value="">-- Jadikan Parameter Utama (Root) di Tabel ' + tNum + ' --</option>');

        let affectedSet = getMoveAllAffectedIds();
        let tblObj = moveModalTablesCache.find(function(t) { return t.tableIndex === tNum; });
        if (tblObj && tblObj.groups && tblObj.groups.length > 0) {
            tblObj.groups.forEach(function(g) {
                if (affectedSet.has(g.id)) return;
                selParent.append($('<option>').val(String(g.id)).text('Di bawah grup: ' + g.path));
            });
        }

        if (prevVal && selParent.find('option[value="' + prevVal + '"]').length > 0) {
            selParent.val(prevVal);
        }
    }

    function updateMoveParamsImpactInfo() {
        let infoBox    = $('#boxMoveParamsImpact');
        let topIds     = getMoveTopSelectedIds();
        let allSet     = getMoveAllAffectedIds();
        let targetVal  = $('#selMoveTargetTable').val() || '';
        let targetPar  = $('#selMoveTargetParent').val() || '';
        let srcTbl     = moveModalSourceTbl;

        infoBox.removeClass('alert-info alert-warning alert-success alert-secondary');

        if (topIds.length === 0) {
            infoBox.addClass('alert-info').html(
                '<i class="fas fa-info-circle me-1"></i> Centang minimal <b>1 parameter</b> di atas dan pilih tabel tujuan untuk melihat ringkasan pemindahan.'
            );
            return;
        }

        let isNew     = (targetVal === '__NEW__');
        let targetObj = !isNew ? moveModalTablesCache.find(function(t) { return String(t.tableIndex) === String(targetVal); }) : null;
        let srcType   = srcTbl ? srcTbl.type : 'horizontal';
        let dstType   = targetObj ? targetObj.type : srcType;
        let dstLabel  = isNew
            ? ('<b>Tabel Baru (' + ($('#selMoveTargetTable option:selected').text() || 'Tabel Baru') + ')</b>')
            : ('<b>Tabel ' + targetVal + (targetObj ? (': ' + $('<div>').text(targetObj.name).html()) : '') + '</b>');
        let parNote   = targetPar
            ? (' di dalam grup <b>' + $('<div>').text($('#selMoveTargetParent option:selected').text().replace(/^Di bawah grup:\s*/, '')).html() + '</b>')
            : ' sebagai parameter utama (Root)';

        let extraNotes = [];
        let alertCls   = 'alert-success';

        if (!isNew && targetObj && srcType !== dstType) {
            if (dstType === 'matrix') {
                extraNotes.push('Karena Tabel ' + targetVal + ' bertipe <b>Matriks 2D (' + targetObj.gridRows.length + ' baris)</b>, parameter yang dipindahkan akan otomatis disesuaikan menjadi baris matriks (' + $('<div>').text(targetObj.gridRows.join(', ')).html() + ').');
                alertCls = 'alert-warning';
            } else {
                extraNotes.push('Karena Tabel ' + targetVal + ' bertipe <b>Mendatar (1 Baris)</b>, parameter Matriks yang dipindahkan akan otomatis diringkas menjadi 1 baris per kolom.');
                alertCls = 'alert-warning';
            }
        } else if (isNew) {
            extraNotes.push('Tipe, kode kolom DB (<code>parXXX</code>), batas Min/Max, dan struktur sub-parameter akan dipertahankan utuh 100% di tabel baru.');
        } else {
            extraNotes.push('Seluruh kode kolom DB (<code>parXXX</code>), rumus, dan batas Min/Max tetap dipertahankan utuh.');
        }

        // Cek apakah seluruh root di tabel asal terpilih semua
        if (srcTbl && srcTbl.roots && srcTbl.roots.length > 0) {
            let allSrcRootsMoved = srcTbl.roots.every(function(r) { return allSet.has(parseInt(r.id, 10)); });
            if (allSrcRootsMoved && String(targetVal) !== String(srcTbl.tableIndex)) {
                extraNotes.push('<b>Catatan:</b> Seluruh parameter di Tabel ' + srcTbl.tableIndex + ' ikut dipindahkan sehingga Tabel ' + srcTbl.tableIndex + ' akan kosong secara otomatis.');
            }
        }

        let countText = '<b>' + topIds.length + ' blok parameter</b>' + (allSet.size > topIds.length ? (' (total <b>' + allSet.size + ' item</b> termasuk sub-parameter)') : '');
        infoBox.addClass(alertCls).html(
            '<i class="fas fa-share-square me-1"></i> Memindahkan ' + countText + ' ke ' + dstLabel + parNote + '. ' + extraNotes.join(' ')
        );
    }

    $(document).on('click', '.btn-move-params-table', function() {
        if (!currentRevisionId) {
            alert('Pilih dan muat form terlebih dahulu!');
            return;
        }
        let curKat = (window.currentRevision && window.currentRevision.kategori_form) ? String(window.currentRevision.kategori_form).toLowerCase() : '';
        if (curKat === 'startup') {
            alert('Form Startup Menurun (Vertikal) hanya mendukung 1 tabel. Ubah dulu tipe tabel ke Mendatar jika ingin membagi parameter ke beberapa tabel.');
            return;
        }

        let btn     = $(this);
        let srcIdx  = parseInt(btn.data('table-index') || '1', 10);
        let summary = getExistingTablesSummary();
        moveModalTablesCache = summary.tables;
        moveModalSourceTbl   = summary.tables.find(function(t) { return t.tableIndex === srcIdx; }) || null;
        moveLastCheckedIdx   = null;

        if (!moveModalSourceTbl || !moveModalSourceTbl.roots || moveModalSourceTbl.roots.length === 0) {
            alert('Tidak ada parameter pada Tabel ' + srcIdx + ' untuk dipindahkan.');
            return;
        }

        $('#moveSourceTableIndex').val(srcIdx);
        $('#lblMoveSourceTitle').text('Tabel ' + srcIdx);
        $('#lblMoveSourceName').text('Tabel ' + srcIdx + ': ' + moveModalSourceTbl.name);
        if (moveModalSourceTbl.type === 'matrix') {
            $('#badgeMoveSourceType').attr('class', 'badge bg-info text-dark').text('Matriks 2D (' + moveModalSourceTbl.gridRows.length + ' Baris)');
        } else {
            $('#badgeMoveSourceType').attr('class', 'badge bg-secondary').text('Mendatar (1 Baris)');
        }

        // Bangun daftar checklist pohon parameter pada Tabel asal
        let container = $('#listMoveParamsChecklist');
        container.empty();
        $('#inpFilterMoveParams').val('');

        function countNonGridDescendants(node) {
            let cnt = 0;
            (node.children || []).forEach(function(ch) {
                if (ch.posisi_grid) return;
                cnt += 1 + countNonGridDescendants(ch);
            });
            return cnt;
        }

        function renderChecklistNodes(nodes, depth, ancestors) {
            (nodes || []).forEach(function(n) {
                if (n.posisi_grid) return;
                let nid        = parseInt(n.id, 10);
                let nonGridCh  = (n.children || []).filter(function(c) { return !c.posisi_grid; });
                let descCount  = countNonGridDescendants(n);
                let isGroup    = (nonGridCh.length > 0 && !n.matrix_config);
                let colBadge   = '';
                if (isGroup) {
                    colBadge = '<span class="badge bg-secondary bg-opacity-75 ms-1" style="font-size:10px;">Grup &bull; ' + descCount + ' sub-item</span>';
                } else if (n.kolom_db) {
                    colBadge = '<span class="badge bg-light text-primary border ms-1 font-monospace" style="font-size:10px;">' + $('<div>').text(n.kolom_db).html() + '</span>';
                } else if ((n.children || []).some(function(c) { return !!c.posisi_grid; })) {
                    colBadge = '<span class="badge bg-info bg-opacity-25 text-dark border ms-1" style="font-size:10px;">Kolom Matriks</span>';
                }

                let padLeft = depth * 22;
                let treePrefix = depth > 0 ? '<span class="text-muted me-1" style="font-size:11px;">&lfloor;</span>' : '';
                let searchText = (String(n.nama_parameter || '') + ' ' + String(n.kolom_db || '')).toLowerCase();

                let displayMoveName = formatSingleLineParam(n.nama_parameter || 'Parameter', 80);
                let itemEl = $(
                    '<div class="move-param-item d-flex align-items-center justify-content-between py-1 px-2 border-bottom bg-white rounded mb-1" ' +
                    'data-id="' + nid + '" data-ancestors="' + ancestors.join(',') + '" data-search="' + $('<div>').text(searchText).html() + '" style="margin-left:' + padLeft + 'px;">' +
                        '<div class="d-flex align-items-center flex-grow-1" style="min-width:0;">' +
                            treePrefix +
                            '<input class="form-check-input mt-0 me-2 chk-move-param" type="checkbox" value="' + nid + '" id="chkMoveParam_' + nid + '">' +
                            '<label class="mb-0 small ' + (isGroup ? 'fw-bold text-dark' : 'text-dark') + ' text-truncate" for="chkMoveParam_' + nid + '" style="cursor:pointer;">' +
                                $('<div>').text(displayMoveName).html() +
                            '</label>' +
                            colBadge +
                        '</div>' +
                        '<span class="badge bg-info text-dark badge-move-auto d-none ms-2" style="font-size:10px;">ikut pindah otomatis</span>' +
                    '</div>'
                );
                container.append(itemEl);

                if (isGroup) {
                    renderChecklistNodes(nonGridCh, depth + 1, ancestors.concat([String(nid)]));
                }
            });
        }
        renderChecklistNodes(moveModalSourceTbl.roots, 0, []);

        // Bangun dropdown Tabel Tujuan (Tabel lain lebih dulu -> + Buat Tabel Baru -> Tabel asal sendiri di paling bawah)
        let selTarget = $('#selMoveTargetTable');
        selTarget.empty();
        let otherTables = summary.tables.filter(function(t) { return t.tableIndex !== srcIdx; });
        otherTables.forEach(function(t) {
            let typeTag = (t.type === 'matrix') ? ('Matriks ' + t.gridRows.length + ' Baris') : 'Mendatar';
            selTarget.append($('<option>').val(String(t.tableIndex)).text('Tabel ' + t.tableIndex + ': ' + t.name + ' (' + typeTag + ')'));
        });
        selTarget.append($('<option>').val('__NEW__').text('+ Buat Tabel Baru (Tabel ' + summary.nextNewTableIndex + ')'));
        selTarget.append($('<option>').val(String(srcIdx)).text('Tetap di Tabel ' + srcIdx + ': ' + moveModalSourceTbl.name + ' (ubah grup induk)'));

        // Default pilihan cerdas: pilih tabel lain pertama jika sudah multi-tabel, atau "+ Buat Tabel Baru" jika baru ada 1 tabel
        if (otherTables.length > 0) {
            selTarget.val(String(otherTables[0].tableIndex));
        } else {
            selTarget.val('__NEW__');
        }

        syncMoveCheckboxCascade();
        $('#modalMoveParamsTable').modal('show');
    });

    $(document).on('click', '#listMoveParamsChecklist .chk-move-param', function(e) {
        let enabledChks = $('#listMoveParamsChecklist .move-param-item:visible .chk-move-param:not(:disabled)');
        let curIdx = enabledChks.index(this);
        if (e.shiftKey && moveLastCheckedIdx !== null && moveLastCheckedIdx !== curIdx && curIdx >= 0) {
            let start = Math.min(moveLastCheckedIdx, curIdx);
            let end   = Math.max(moveLastCheckedIdx, curIdx);
            let state = $(this).is(':checked');
            enabledChks.slice(start, end + 1).prop('checked', state);
        }
        moveLastCheckedIdx = curIdx;
        syncMoveCheckboxCascade();
    });

    $('#inpFilterMoveParams').on('input', function() {
        let q = ($(this).val() || '').trim().toLowerCase();
        $('#listMoveParamsChecklist .move-param-item').each(function() {
            let txt = String($(this).attr('data-search') || '');
            $(this).toggleClass('d-none', q !== '' && txt.indexOf(q) === -1);
        });
    });

    $('#btnMoveSelectAll').on('click', function() {
        $('#listMoveParamsChecklist .move-param-item:visible').each(function() {
            let anc = String($(this).attr('data-ancestors') || '');
            if (anc === '') {
                $(this).find('.chk-move-param:not(:disabled)').prop('checked', true);
            }
        });
        // Jika filter aktif sehingga hanya sub-item yang terlihat, centang item terlihat yang belum terkunci
        if ($('#listMoveParamsChecklist .chk-move-param:checked').length === 0) {
            $('#listMoveParamsChecklist .move-param-item:visible .chk-move-param:not(:disabled)').prop('checked', true);
        }
        syncMoveCheckboxCascade();
    });

    $('#btnMoveClearAll').on('click', function() {
        $('#listMoveParamsChecklist .chk-move-param').prop('checked', false).prop('disabled', false).data('auto-locked', false);
        moveLastCheckedIdx = null;
        syncMoveCheckboxCascade();
    });

    $('#selMoveTargetTable').on('change', function() {
        populateMoveTargetParents();
        updateMoveParamsImpactInfo();
    });

    $('#selMoveTargetParent').on('change', function() {
        updateMoveParamsImpactInfo();
    });

    $('#formMoveParamsTable').on('submit', function(e) {
        e.preventDefault();
        let topIds = getMoveTopSelectedIds();
        if (topIds.length === 0) {
            alert('Pilih minimal 1 parameter yang ingin dipindahkan!');
            return;
        }

        let targetTbl = $('#selMoveTargetTable').val() || '';
        let targetPar = $('#selMoveTargetParent').val() || '';
        if (!targetTbl) {
            alert('Pilih tabel tujuan terlebih dahulu!');
            return;
        }

        let btn = $('#btnSubmitMoveParams');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Memindahkan...');

        $.ajax({
            url: "<?= base_url('form-builder/move-params-table') ?>",
            type: "POST",
            data: {
                revision_id: currentRevisionId,
                source_table_index: $('#moveSourceTableIndex').val(),
                param_ids: JSON.stringify(topIds),
                target_table_index: targetTbl,
                target_parent_id: targetPar
            },
            dataType: "json",
            success: function(res) {
                btn.prop('disabled', false).html('<i class="fas fa-share-square me-1"></i> Pindahkan Parameter');
                if (res && res.status === 'success') {
                    $('#modalMoveParamsTable').modal('hide');
                    if (window.currentRevision) {
                        if (res.new_layout_mode) window.currentRevision.layout_mode = res.new_layout_mode;
                        if (res.history_config !== undefined) window.currentRevision.history_config = res.history_config;
                    }
                    alert(res.message);
                    loadTableData(false, currentRevisionId);
                } else {
                    alert((res && res.message) ? res.message : 'Gagal memindahkan parameter.');
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html('<i class="fas fa-share-square me-1"></i> Pindahkan Parameter');
                console.error('Move params table error:', xhr.responseText);
                alert('Gagal memindahkan parameter! Cek Console.');
            }
        });
    });

    // ==========================================================
    // FITUR STANDAR MODEL UNIVERSAL (FOREGOING & PRODUCTION)
    // + PEMILIHAN TARGET PARAMETER (GRUP / KOLOM / MATRIKS 2D)
    // ==========================================================

    let modelTargetDraftDirty = false;

    function getModelOptionKey(m) {
        if (!m) return '';
        return m.id ? ('id:' + m.id) : ('name:' + String(m.model_name || '').trim().toUpperCase());
    }

    function findModelObjBySelectVal(selVal) {
        if (!selVal) return null;
        return (window.currentModelsList || []).find(function(m) {
            return getModelOptionKey(m) === String(selVal) || (m.id && String(m.id) === String(selVal));
        }) || null;
    }

    function getParsedModelStdTargetsConfig() {
        let raw = window.currentRevision ? window.currentRevision.model_std_targets : null;
        if (!raw) return { mode: 'auto', targets: [] };
        let parsed = (typeof raw === 'string') ? parseJsonSafe(raw) : raw;
        if (parsed && parsed.mode === 'custom' && Array.isArray(parsed.targets) && parsed.targets.length > 0) {
            return {
                mode: 'custom',
                targets: parsed.targets
            };
        }
        return { mode: 'auto', targets: [] };
    }

    function buildParamLookupContext() {
        let list = window.currentParamsList || [];
        let byId = {};
        let childrenByParent = {};
        list.forEach(function(p) {
            let sid = String(p.id);
            byId[sid] = p;
            let pid = p.parent_id ? String(p.parent_id) : '__ROOT__';
            if (!childrenByParent[pid]) childrenByParent[pid] = [];
            childrenByParent[pid].push(p);
        });

        function getBreadcrumb(p) {
            let parts = [String(p.nama_parameter || p.kolom_db || '').trim()];
            let pid = p.parent_id ? String(p.parent_id) : '';
            let guard = 0;
            while (pid && byId[pid] && guard++ < 10) {
                let nm = String(byId[pid].nama_parameter || '').trim();
                if (nm) parts.unshift(nm);
                pid = byId[pid].parent_id ? String(byId[pid].parent_id) : '';
            }
            return parts.filter(Boolean).join(' ➔ ');
        }

        function collectDescendantLeaves(nodeId, out) {
            let kids = childrenByParent[String(nodeId)] || [];
            kids.forEach(function(k) {
                let kKids = childrenByParent[String(k.id)] || [];
                if (kKids.length === 0) {
                    if (k.kolom_db) out.push(k);
                } else {
                    collectDescendantLeaves(k.id, out);
                }
            });
        }

        return { list: list, byId: byId, childrenByParent: childrenByParent, getBreadcrumb: getBreadcrumb, collectDescendantLeaves: collectDescendantLeaves };
    }

    function getAvailableModelTargetCandidates() {
        let ctx = buildParamLookupContext();
        let groups = [];
        let columns = [];
        let gridRows = [];
        let seenGrid = {};
        let leafSigByNodeId = {};

        // 1. Kumpulkan kandidat Grup Parameter (branch yang punya anak kolom_db bertipe number/text)
        ctx.list.forEach(function(p) {
            let kids = ctx.childrenByParent[String(p.id)] || [];
            if (kids.length === 0) return;
            let leaves = [];
            ctx.collectDescendantLeaves(p.id, leaves);
            let eligibleLeaves = leaves.filter(function(lf) {
                let t = String(lf.tipe_input || '').toLowerCase();
                return !!lf.kolom_db && (t === '' || t === 'number' || t === 'text');
            });
            if (eligibleLeaves.length === 0) return;

            let cols = [];
            let nonNumCols = [];
            eligibleLeaves.forEach(function(lf) {
                let c = String(lf.kolom_db).toLowerCase();
                if (!cols.includes(c)) cols.push(c);
                let t = String(lf.tipe_input || '').toLowerCase();
                if (t !== 'number') {
                    if (!nonNumCols.includes(c)) nonNumCols.push(c);
                }
            });
            let sig = cols.slice().sort().join(',');
            leafSigByNodeId[String(p.id)] = sig;

            // Lewati wrapper perantara (seperti "Sample") yang kumpulan kolom daunnya persis sama dengan induk langsungnya
            let parentIdStr = p.parent_id ? String(p.parent_id) : '';
            if (parentIdStr && leafSigByNodeId[parentIdStr] === sig) {
                return;
            }

            let gName = String(p.nama_parameter || '').trim();
            if (!gName) return;
            let path = ctx.getBreadcrumb(p);

            let key = 'grp:' + gName;
            if (groups.some(function(g) { return g.key === key; })) {
                key = 'grp:' + path;
            }

            groups.push({
                key: key,
                type: 'group',
                label: path,
                group_name: gName,
                cols: cols,
                numCount: cols.length - nonNumCols.length,
                nonNumberCols: nonNumCols
            });
        });

        // 2. Kumpulkan kandidat Kolom Spesifik (per leaf kolom_db bertipe number atau text)
        ctx.list.forEach(function(p) {
            if (!p.kolom_db) return;
            let t = String(p.tipe_input || '').toLowerCase();
            if (t !== '' && t !== 'number' && t !== 'text') return;
            let colLow = String(p.kolom_db).toLowerCase();
            let path = ctx.getBreadcrumb(p);
            columns.push({
                key: 'col:' + colLow,
                type: 'column',
                label: path,
                col: colLow,
                tipe_input: t || 'number',
                nonNumberCols: (t !== 'number') ? [colLow] : []
            });
        });

        // 3. Kumpulkan kandidat Baris Posisi Matriks 2D (hanya baris posisi_grid yang memiliki input angka)
        ctx.list.forEach(function(p) {
            if (!p.posisi_grid) return;
            let t = String(p.tipe_input || '').toLowerCase();
            if (t !== '' && t !== 'number') return;
            let gPos = String(p.posisi_grid).trim();
            if (!gPos || seenGrid[gPos]) return;
            seenGrid[gPos] = true;
            gridRows.push({
                key: 'grid:' + gPos,
                type: 'grid_row',
                label: 'Baris Matriks: ' + gPos,
                grid_pos: gPos,
                nonNumberCols: []
            });
        });

        return { groups: groups, columns: columns, gridRows: gridRows };
    }

    function resolveCustomTargetItem(t, ctx) {
        let tType = String(t.type || '').toLowerCase();
        if (tType === 'group') {
            let gName = String(t.group_name || t.label || '').trim();
            let liveCols = [];
            let nonNumCols = [];

            let matchedBranch = ctx.list.find(function(p) {
                let kids = ctx.childrenByParent[String(p.id)] || [];
                if (kids.length === 0) return false;
                let nm = String(p.nama_parameter || '').trim();
                return nm === gName || ctx.getBreadcrumb(p) === t.label;
            });

            if (matchedBranch) {
                let leaves = [];
                ctx.collectDescendantLeaves(matchedBranch.id, leaves);
                leaves.forEach(function(lf) {
                    if (!lf.kolom_db) return;
                    let lt = String(lf.tipe_input || '').toLowerCase();
                    if (lt !== '' && lt !== 'number' && lt !== 'text') return;
                    let c = String(lf.kolom_db).toLowerCase();
                    if (!liveCols.includes(c)) liveCols.push(c);
                    if (lt !== 'number' && !nonNumCols.includes(c)) nonNumCols.push(c);
                });
            }

            if (liveCols.length === 0 && Array.isArray(t.cols)) {
                t.cols.forEach(function(c) {
                    let cLow = String(c).toLowerCase();
                    if (!cLow) return;
                    liveCols.push(cLow);
                    let lf = ctx.list.find(function(p) { return String(p.kolom_db || '').toLowerCase() === cLow; });
                    if (lf && String(lf.tipe_input || '').toLowerCase() !== 'number') {
                        nonNumCols.push(cLow);
                    }
                });
            }

            return {
                key: t.key,
                type: 'group',
                label: t.label || gName,
                group_name: gName,
                cols: liveCols,
                subtitle: liveCols.length > 0 ? ('Grup — berlaku untuk: ' + liveCols.join(', ')) : 'Grup Parameter',
                hasNonNumberWarning: nonNumCols.length > 0,
                nonNumberCols: nonNumCols
            };
        }

        if (tType === 'column') {
            let colLow = String(t.col || '').toLowerCase();
            let lf = ctx.list.find(function(p) { return String(p.kolom_db || '').toLowerCase() === colLow; });
            let liveLabel = lf ? ctx.getBreadcrumb(lf) : (t.label || colLow);
            let isNonNum = lf ? (String(lf.tipe_input || '').toLowerCase() !== 'number') : false;
            return {
                key: t.key || ('col:' + colLow),
                type: 'column',
                label: liveLabel,
                col: colLow,
                subtitle: 'Kolom spesifik: ' + colLow,
                hasNonNumberWarning: isNonNum,
                nonNumberCols: isNonNum ? [colLow] : []
            };
        }

        if (tType === 'grid_row') {
            let gPos = String(t.grid_pos || t.label || '').trim();
            return {
                key: t.key || ('grid:' + gPos),
                type: 'grid_row',
                label: gPos,
                grid_pos: gPos,
                subtitle: 'Baris Posisi Matriks 2D',
                hasNonNumberWarning: false,
                nonNumberCols: []
            };
        }

        return null;
    }

    function getModelStandardItems(overrideTargetCfg) {
        let cfg = overrideTargetCfg || getParsedModelStdTargetsConfig();
        let ctx = buildParamLookupContext();

        // MODE CUSTOM: Gunakan persis target yang dipilih admin pada form ini
        if (cfg.mode === 'custom' && Array.isArray(cfg.targets) && cfg.targets.length > 0) {
            let resolved = [];
            cfg.targets.forEach(function(t) {
                let item = resolveCustomTargetItem(t, ctx);
                if (item) resolved.push(item);
            });
            if (resolved.length > 0) return resolved;
        }

        // MODE OTOMATIS (DEFAULT — 100% kompatibel dengan Matriks 2D lama)
        let items = [];
        let seen = {};

        // 1. Cek parameter kolom daun header yang memiliki anak grid numerik (misal Point 1..Point 7 di LDSM Production)
        ctx.list.forEach(function(p) {
            if (p.posisi_grid && p.parent_id) {
                let t = String(p.tipe_input || '').toLowerCase();
                if (t !== '' && t !== 'number') return;
                let parentNode = ctx.byId[String(p.parent_id)];
                if (parentNode && parentNode.nama_parameter && !seen[parentNode.nama_parameter]) {
                    seen[parentNode.nama_parameter] = true;
                    items.push({
                        key: parentNode.nama_parameter,
                        type: 'legacy',
                        label: parentNode.nama_parameter,
                        subtitle: 'Kolom Matriks 2D (Otomatis)',
                        hasNonNumberWarning: false,
                        nonNumberCols: []
                    });
                }
            }
        });

        // 2. Jika tidak ada kolom bertingkat beranak grid numerik, ambil baris posisi_grid yang bertipe angka (seperti X, Y, Z, θ di Foregoing)
        if (items.length === 0) {
            ctx.list.forEach(function(p) {
                if (p.posisi_grid) {
                    let t = String(p.tipe_input || '').toLowerCase();
                    if (t !== '' && t !== 'number') return;
                    let gPos = String(p.posisi_grid).trim();
                    if (gPos && !seen[gPos]) {
                        seen[gPos] = true;
                        items.push({
                            key: gPos,
                            type: 'legacy',
                            label: gPos,
                            subtitle: 'Baris Posisi Matriks 2D (Otomatis)',
                            hasNonNumberWarning: false,
                            nonNumberCols: []
                        });
                    }
                }
            });
        }

        // 3. Fallback: ambil semua parameter input 'number' dengan key kolom unik (col:parXXX) agar tidak bentrok nama daun
        if (items.length === 0) {
            ctx.list.forEach(function(p) {
                if (String(p.tipe_input || '').toLowerCase() === 'number' && p.kolom_db) {
                    let colLow = String(p.kolom_db).toLowerCase();
                    let k = 'col:' + colLow;
                    if (!seen[k]) {
                        seen[k] = true;
                        items.push({
                            key: k,
                            type: 'column',
                            label: ctx.getBreadcrumb(p),
                            col: colLow,
                            subtitle: 'Kolom angka: ' + colLow,
                            hasNonNumberWarning: false,
                            nonNumberCols: []
                        });
                    }
                }
            });
        }

        return items;
    }

    function updateModelTargetSummaryBadge() {
        let cfg = getParsedModelStdTargetsConfig();
        let lbl = $('#lblModelTargetSummary');
        if (cfg.mode === 'custom' && cfg.targets.length > 0) {
            let previewNames = cfg.targets.slice(0, 2).map(function(t) { return t.label || t.group_name || t.col || t.grid_pos; }).join(', ');
            if (cfg.targets.length > 2) previewNames += ' +' + (cfg.targets.length - 2) + ' lainnya';
            lbl.removeClass('bg-secondary').addClass('bg-primary')
               .text('Pilihan (' + cfg.targets.length + ' target): ' + previewNames);
        } else {
            lbl.removeClass('bg-primary').addClass('bg-secondary')
               .text('Otomatis (Default Form)');
        }
    }

    function renderModelTargetPickerUI() {
        let cfg = getParsedModelStdTargetsConfig();
        let selectedKeys = {};
        if (cfg.mode === 'custom') {
            cfg.targets.forEach(function(t) {
                selectedKeys[t.key] = true;
            });
        }

        if (cfg.mode === 'custom') {
            $('#radTargetCustom').prop('checked', true);
            $('#boxCustomTargetList').removeClass('d-none');
        } else {
            $('#radTargetAuto').prop('checked', true);
            $('#boxCustomTargetList').addClass('d-none');
        }

        let cand = getAvailableModelTargetCandidates();
        let box = $('#modelTargetChecklistContainer');
        box.empty();

        let htmlParts = [];
        let itemIdx = 0;

        function escHtml(s) { return $('<div>').text(String(s || '')).html(); }
        function escAttr(s) {
            return String(s || '')
                .replace(/&/g, '&amp;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
        }

        if (cand.groups.length > 0) {
            htmlParts.push('<div class="fw-bold small text-primary border-bottom pb-1 mb-1"><i class="fas fa-folder-open me-1"></i> Grup Parameter (1 Standar &rarr; Semua Sample di Dalamnya)</div>');
            cand.groups.forEach(function(g) {
                let chkId = 'chkMdlTgt_' + (++itemIdx);
                let isChk = selectedKeys[g.key] ? 'checked' : '';
                let payloadAttr = escAttr(JSON.stringify({
                    key: g.key,
                    type: 'group',
                    label: g.label,
                    group_name: g.group_name,
                    cols: g.cols
                }));
                let badgeCols = g.nonNumberCols.length > 0
                    ? '<span class="badge bg-warning text-dark ms-1" style="font-size:10px;">' + escHtml(g.cols.join(', ')) + ' (Ada Teks)</span>'
                    : '<span class="badge bg-success bg-opacity-75 ms-1" style="font-size:10px;">' + escHtml(g.cols.join(', ')) + '</span>';

                htmlParts.push(
                    '<div class="d-flex align-items-center justify-content-between py-1 border-bottom model-target-choice-row" data-search="' + escAttr((g.label + ' ' + g.cols.join(' ')).toLowerCase()) + '">' +
                        '<div class="form-check mb-0">' +
                            '<input class="form-check-input chk-model-target-item" type="checkbox" id="' + chkId + '" data-target="' + payloadAttr + '" ' + isChk + '>' +
                            '<label class="form-check-label small fw-semibold" for="' + chkId + '">' + escHtml(g.label) + '</label>' +
                        '</div>' +
                        '<div class="text-nowrap ms-2">' + badgeCols + '</div>' +
                    '</div>'
                );
            });
        }

        if (cand.columns.length > 0) {
            htmlParts.push('<div class="fw-bold small text-dark border-bottom pb-1 mb-1 mt-2"><i class="fas fa-columns me-1"></i> Kolom / Parameter Spesifik (Per 1 Kolom DB)</div>');
            cand.columns.forEach(function(c) {
                let chkId = 'chkMdlTgt_' + (++itemIdx);
                let isChk = selectedKeys[c.key] ? 'checked' : '';
                let payloadAttr = escAttr(JSON.stringify({
                    key: c.key,
                    type: 'column',
                    label: c.label,
                    col: c.col
                }));
                let typeBadge = c.tipe_input === 'number'
                    ? '<span class="badge bg-info text-dark ms-1" style="font-size:10px;">Angka</span>'
                    : '<span class="badge bg-warning text-dark ms-1" style="font-size:10px;">Teks</span>';
                htmlParts.push(
                    '<div class="d-flex align-items-center justify-content-between py-1 border-bottom model-target-choice-row" data-search="' + escAttr((c.label + ' ' + c.col).toLowerCase()) + '">' +
                        '<div class="form-check mb-0">' +
                            '<input class="form-check-input chk-model-target-item" type="checkbox" id="' + chkId + '" data-target="' + payloadAttr + '" ' + isChk + '>' +
                            '<label class="form-check-label small" for="' + chkId + '">' + escHtml(c.label) + '</label>' +
                        '</div>' +
                        '<div class="text-nowrap ms-2"><code class="small">' + escHtml(c.col) + '</code>' + typeBadge + '</div>' +
                    '</div>'
                );
            });
        }

        if (cand.gridRows.length > 0) {
            htmlParts.push('<div class="fw-bold small text-secondary border-bottom pb-1 mb-1 mt-2"><i class="fas fa-th me-1"></i> Baris Posisi Matriks 2D</div>');
            cand.gridRows.forEach(function(gr) {
                let chkId = 'chkMdlTgt_' + (++itemIdx);
                let isChk = selectedKeys[gr.key] ? 'checked' : '';
                let payloadAttr = escAttr(JSON.stringify({
                    key: gr.key,
                    type: 'grid_row',
                    label: gr.grid_pos,
                    grid_pos: gr.grid_pos
                }));
                htmlParts.push(
                    '<div class="d-flex align-items-center justify-content-between py-1 border-bottom model-target-choice-row" data-search="' + escAttr(gr.grid_pos.toLowerCase()) + '">' +
                        '<div class="form-check mb-0">' +
                            '<input class="form-check-input chk-model-target-item" type="checkbox" id="' + chkId + '" data-target="' + payloadAttr + '" ' + isChk + '>' +
                            '<label class="form-check-label small fw-semibold" for="' + chkId + '">Baris Posisi: ' + escHtml(gr.grid_pos) + '</label>' +
                        '</div>' +
                        '<div class="text-nowrap ms-2"><span class="badge bg-secondary" style="font-size:10px;">Matriks</span></div>' +
                    '</div>'
                );
            });
        }

        if (htmlParts.length === 0) {
            box.html('<div class="text-muted small fst-italic py-2 text-center">Belum ada parameter kolom (Angka/Teks) pada form ini.</div>');
        } else {
            box.html(htmlParts.join(''));
        }

        $('#inpFilterModelTarget').val('');
        modelTargetDraftDirty = false;
    }

    function readDraftTargetConfigFromPicker() {
        let mode = $('input[name="modelTargetMode"]:checked').val() || 'auto';
        if (mode !== 'custom') {
            return { mode: 'auto', targets: [] };
        }
        let targets = [];
        $('#modelTargetChecklistContainer .chk-model-target-item:checked').each(function() {
            let raw = $(this).attr('data-target');
            try {
                let obj = JSON.parse(raw);
                if (obj && obj.key) targets.push(obj);
            } catch (e) {}
        });
        return { mode: 'custom', targets: targets };
    }

    function saveModelTargetsToServer(draftCfg, onDone) {
        if (!currentRevisionId) {
            if (typeof onDone === 'function') onDone(false);
            return;
        }
        if (draftCfg.mode === 'custom' && (!draftCfg.targets || draftCfg.targets.length === 0)) {
            alert('Pilih minimal 1 target parameter jika menggunakan Mode Pilih Target Sendiri!');
            if (typeof onDone === 'function') onDone(false);
            return;
        }

        $.post("<?= base_url('form-builder/save-model-std-targets') ?>", {
            revision_id: currentRevisionId,
            model_std_targets: JSON.stringify(draftCfg)
        }, function(res) {
            if (res && res.status === 'success') {
                if (window.currentRevision) {
                    window.currentRevision.model_std_targets = res.model_std_targets ? JSON.stringify(res.model_std_targets) : null;
                }
                modelTargetDraftDirty = false;
                updateModelTargetSummaryBadge();
                if (typeof onDone === 'function') onDone(true);
            } else {
                alert((res && res.message) ? res.message : 'Gagal menyimpan target Standar Model.');
                if (typeof onDone === 'function') onDone(false);
            }
        }, 'json').fail(function() {
            alert('Gagal menghubungi server saat menyimpan target Standar Model.');
            if (typeof onDone === 'function') onDone(false);
        });
    }

    function loadModelsForFormBuilder(selectedKeyOrId, selectedNameFallback) {
        selectedKeyOrId = selectedKeyOrId || null;
        selectedNameFallback = selectedNameFallback || null;
        let processCode = $('#processSelect').val();
        let docType     = $('#docTypeSelect').val();
        let hasModel    = (docType === 'foregoing' || docType === 'production');

        if (!hasModel || !processCode) {
            $('#foregoingModelBar').addClass('d-none');
            return;
        }

        $('#foregoingModelBar').removeClass('d-none');

        $.getJSON("<?= base_url('model/list') ?>", { process: processCode }, function(models) {
            window.currentModelsList = models || [];
            let sel = $('#fbModelSelect');
            let copySel = $('#copyFromModelSelect');
            let prevVal = selectedKeyOrId || sel.val();

            sel.empty().append('<option value="">-- Pilih Model (' + models.length + ') --</option>');
            copySel.empty().append('<option value="">-- Copy Standar dari Model Lain --</option>');

            let tbodyCrud = $('#tbodyCrudModels');
            tbodyCrud.empty();

            models.forEach(function(m, idx) {
                let optKey = getModelOptionKey(m);
                let hasStd = m.standards && Object.keys(m.standards).length > 0;
                let badgeTxt = hasStd ? 'Sudah Diatur' : 'Belum Diatur';
                let isSel = (
                    (prevVal && (optKey === String(prevVal) || (m.id && String(m.id) === String(prevVal)))) ||
                    (selectedNameFallback && String(m.model_name || '').toUpperCase() === String(selectedNameFallback).toUpperCase())
                );

                let optEl = $('<option>').val(optKey).text(m.model_name + (hasStd ? ' ✓' : ''));
                if (isSel) optEl.prop('selected', true);
                sel.append(optEl);

                if (hasStd) {
                    copySel.append($('<option>').val(optKey).text('Copy dari: ' + m.model_name));
                }

                let actionHtml = m.id ? (
                    '<button type="button" class="btn btn-xs btn-warning py-0 px-1 me-1 btn-edit-model-item" data-id="' + m.id + '" data-name="' + $('<div>').text(m.model_name).html() + '"><i class="fas fa-edit"></i></button>' +
                    '<button type="button" class="btn btn-xs btn-danger py-0 px-1 btn-del-model-item" data-id="' + m.id + '" data-name="' + $('<div>').text(m.model_name).html() + '"><i class="fas fa-trash"></i></button>'
                ) : '<span class="badge bg-light text-secondary">Riwayat</span>';

                tbodyCrud.append(
                    '<tr>' +
                    '<td>' + (idx + 1) + '</td>' +
                    '<td class="fw-bold">' + $('<div>').text(m.model_name).html() + '</td>' +
                    '<td><span class="badge ' + (hasStd ? 'bg-success' : 'bg-secondary') + '">' + badgeTxt + '</span></td>' +
                    '<td>' + actionHtml + '</td>' +
                    '</tr>'
                );
            });

            previewSelectedModelStandardOnTable();
        });
    }

    function formatModelStdBadgeHtml(modelName, cfg) {
        let safeM = $('<div>').text(modelName || '').html();
        if (parseInt(cfg.active) === 0) {
            return '<div class="model-std-preview-badge badge bg-dark text-warning mt-1 d-block" style="font-size:10px;">' + safeM + ': OFF</div>';
        }
        let minLbl = (cfg.min !== null && cfg.min !== '' && cfg.min !== undefined) ? cfg.min : '-∞';
        let maxLbl = (cfg.max !== null && cfg.max !== '' && cfg.max !== undefined) ? cfg.max : '∞';
        return '<div class="model-std-preview-badge badge bg-warning text-dark mt-1 d-block" style="font-size:10px;">' + safeM + ': ' + minLbl + ' ~ ' + maxLbl + '</div>';
    }

    function previewSelectedModelStandardOnTable() {
        let modelObj = findModelObjBySelectVal($('#fbModelSelect').val());
        $('.model-std-preview-badge').remove();

        if (!modelObj || !modelObj.standards) return;

        Object.keys(modelObj.standards).forEach(function(key) {
            let cfg = modelObj.standards[key];
            if (!cfg || typeof cfg !== 'object') return;

            let tType = String(cfg.target_type || '').toLowerCase();
            let badgeHtml = formatModelStdBadgeHtml(modelObj.model_name, cfg);

            // 1. Target Grup (match tepat pada header th data-param-name)
            if (tType === 'group' || key.indexOf('grp:') === 0) {
                let gName = String(cfg.group_name || cfg.label || key.replace(/^grp:/, '')).trim();
                let attached = false;
                $('#visualBuilderContainer table thead th').each(function() {
                    let th = $(this);
                    let pName = String(th.attr('data-param-name') || '').trim();
                    if (pName && pName === gName) {
                        th.append(badgeHtml);
                        attached = true;
                    }
                });
                if (!attached && Array.isArray(cfg.cols)) {
                    cfg.cols.forEach(function(colCode) {
                        let cLow = String(colCode || '').toLowerCase();
                        $('#visualBuilderContainer table thead th[data-col-db="' + cLow + '"]').append(badgeHtml);
                    });
                }
                return;
            }

            // 2. Target Kolom Spesifik (match tepat pada data-col-db)
            if (tType === 'column' || key.indexOf('col:') === 0) {
                let cLow = String(cfg.col || key.replace(/^col:/, '')).toLowerCase();
                if (cLow) {
                    $('#visualBuilderContainer table thead th[data-col-db="' + cLow + '"]').append(badgeHtml);
                }
                return;
            }

            // 3. Target Baris Matriks 2D (match tepat pada data-grid-row)
            if (tType === 'grid_row' || key.indexOf('grid:') === 0) {
                let gPos = String(cfg.grid_pos || key.replace(/^grid:/, '')).trim();
                $('#visualBuilderContainer table tbody td[data-grid-row]').each(function() {
                    if (String($(this).attr('data-grid-row') || '').trim() === gPos) {
                        $(this).append(badgeHtml);
                    }
                });
                return;
            }

            // 4. Mode Legacy (X, Y, Z, θ atau Point 1..7)
            let matchedLegacyRow = false;
            $('#visualBuilderContainer table tbody td[data-grid-row]').each(function() {
                if (String($(this).attr('data-grid-row') || '').trim() === key) {
                    $(this).append(badgeHtml);
                    matchedLegacyRow = true;
                }
            });
            if (!matchedLegacyRow) {
                $('#visualBuilderContainer table thead th').each(function() {
                    let th = $(this);
                    let colTitle = String(th.attr('data-param-name') || '').trim() || th.find('.fw-semibold, .fw-bold').first().text().trim() || th.text().trim();
                    if (!colTitle) return;
                    if (colTitle === key || colTitle.indexOf(key) === 0 || key.indexOf(colTitle) === 0) {
                        th.append(badgeHtml);
                    }
                });
            }
        });
    }

    $('#fbModelSelect').on('change', function() {
        previewSelectedModelStandardOnTable();
    });

    function renderModelStdRows(standardsObj, overrideTargetCfg) {
        standardsObj = standardsObj || {};
        let rows = getModelStandardItems(overrideTargetCfg);
        let tbody = $('#tbodyModelStdRows');
        let warnBox = $('#boxModelStdTypeWarning');
        tbody.empty();
        warnBox.addClass('d-none').empty();

        if (rows.length === 0) {
            tbody.html(
                '<tr><td colspan="4" class="text-center text-muted py-4">' +
                '<i class="fas fa-info-circle text-primary me-1"></i> Belum ada parameter bertipe <b>Angka (number)</b> yang terdeteksi otomatis.<br>' +
                '<small>Klik tombol <b>Pilih Target Parameter</b> di atas untuk memilih parameter/grup yang ingin diatur oleh Standar Model.</small>' +
                '</td></tr>'
            );
            return;
        }

        let allNonNumCols = [];

        rows.forEach(function(item) {
            let cfg = standardsObj[item.key] || null;
            if (!cfg && item.type === 'grid_row' && item.grid_pos && standardsObj[item.grid_pos]) {
                cfg = standardsObj[item.grid_pos];
            }
            if (!cfg && item.type === 'group' && item.group_name && standardsObj[item.group_name]) {
                cfg = standardsObj[item.group_name];
            }
            if (!cfg) cfg = { min: '', max: '', active: 1 };

            let isAct = (cfg.active === undefined || parseInt(cfg.active) === 1);
            let minV = (cfg.min !== null && cfg.min !== undefined) ? cfg.min : '';
            let maxV = (cfg.max !== null && cfg.max !== undefined) ? cfg.max : '';

            if (item.hasNonNumberWarning && Array.isArray(item.nonNumberCols)) {
                item.nonNumberCols.forEach(function(c) {
                    if (!allNonNumCols.includes(c)) allNonNumCols.push(c);
                });
            }

            let safeLbl = $('<div>').text(item.label || item.key).html();
            let safeSub = $('<div>').text(item.subtitle || '').html();
            let warnChip = item.hasNonNumberWarning
                ? ' <span class="badge bg-warning text-dark ms-1" style="font-size:10px;" title="Tipe input parameter masih Teks. Ubah ke Angka (number) agar validasi Min/Max otomatis aktif."><i class="fas fa-exclamation-triangle"></i> Masih Teks</span>'
                : '';

            let tr = $('<tr>').addClass('model-std-row')
                .attr('data-pos', item.key)
                .attr('data-meta', JSON.stringify({
                    key: item.key,
                    type: item.type,
                    label: item.label,
                    group_name: item.group_name || null,
                    cols: item.cols || null,
                    col: item.col || null,
                    grid_pos: item.grid_pos || null
                }));

            tr.append(
                '<td class="bg-light text-start ps-3">' +
                    '<div class="fw-bold text-dark">' + safeLbl + warnChip + '</div>' +
                    (safeSub ? '<small class="text-muted">' + safeSub + '</small>' : '') +
                '</td>' +
                '<td><div class="form-check d-flex justify-content-center mb-0">' +
                    '<input class="form-check-input chk-pos-active" type="checkbox" ' + (isAct ? 'checked' : '') + '>' +
                    '<label class="form-check-label ms-1 small">Aktif</label></div></td>' +
                '<td><input type="number" step="any" class="form-control form-control-sm text-center inp-pos-min" placeholder="Min (&ge;)" value="' + minV + '" ' + (isAct ? '' : 'disabled') + '></td>' +
                '<td><input type="number" step="any" class="form-control form-control-sm text-center inp-pos-max" placeholder="Max (&le;)" value="' + maxV + '" ' + (isAct ? '' : 'disabled') + '></td>'
            );
            tbody.append(tr);
        });

        if (allNonNumCols.length > 0) {
            warnBox.removeClass('d-none').html(
                '<i class="fas fa-exclamation-triangle me-1"></i> <b>Perhatian:</b> Kolom <code>' +
                $('<div>').text(allNonNumCols.join(', ')).html() +
                '</code> saat ini masih bertipe <b>Teks (Data)</b>. Standar Model tetap bisa disimpan, namun pastikan tipe input kolom tersebut diubah menjadi <b>Angka (number)</b> di Visual Builder agar validasi batas Min/Max berjalan otomatis saat operator mengisi form.'
            );
        }
    }

    $(document).on('change', '.chk-pos-active', function() {
        let tr = $(this).closest('tr');
        let active = $(this).is(':checked');
        tr.find('.inp-pos-min, .inp-pos-max').prop('disabled', !active);
        if (!active) {
            tr.find('.inp-pos-min, .inp-pos-max').val('');
        }
    });

    $('#btnToggleModelTargetPicker').on('click', function() {
        let box = $('#boxModelTargetPicker');
        if (box.hasClass('d-none')) {
            renderModelTargetPickerUI();
            box.removeClass('d-none');
        } else {
            box.addClass('d-none');
        }
    });

    $('#btnCloseModelTargetPicker, #btnCancelModelTargets').on('click', function() {
        $('#boxModelTargetPicker').addClass('d-none');
        modelTargetDraftDirty = false;
        let modelObj = findModelObjBySelectVal($('#fbModelSelect').val());
        renderModelStdRows(modelObj ? (modelObj.standards || {}) : {});
    });

    $('input[name="modelTargetMode"]').on('change', function() {
        let isCustom = ($(this).val() === 'custom');
        $('#boxCustomTargetList').toggleClass('d-none', !isCustom);
        modelTargetDraftDirty = true;
    });

    $(document).on('change', '.chk-model-target-item', function() {
        modelTargetDraftDirty = true;
    });

    $('#inpFilterModelTarget').on('input', function() {
        let q = String($(this).val() || '').trim().toLowerCase();
        $('#modelTargetChecklistContainer .model-target-choice-row').each(function() {
            let hay = String($(this).attr('data-search') || '');
            $(this).toggleClass('d-none', q !== '' && hay.indexOf(q) === -1);
        });
    });

    $('#btnSaveModelTargets').on('click', function() {
        let draftCfg = readDraftTargetConfigFromPicker();
        let btn = $(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Menyimpan...');
        saveModelTargetsToServer(draftCfg, function(ok) {
            btn.prop('disabled', false).html('<i class="fas fa-check me-1"></i> Simpan Pilihan Target');
            if (ok) {
                $('#boxModelTargetPicker').addClass('d-none');
                let modelObj = findModelObjBySelectVal($('#fbModelSelect').val());
                renderModelStdRows(modelObj ? (modelObj.standards || {}) : {});
            }
        });
    });

    $('#btnOpenModelStd').on('click', function() {
        let selVal = $('#fbModelSelect').val();
        if (!selVal) {
            alert('Pilih Model Name terlebih dahulu di dropdown sebelah kiri tombol ini!');
            return;
        }
        let modelObj = findModelObjBySelectVal(selVal);
        if (!modelObj) return;

        $('#stdModelId').val(modelObj.id || '');
        $('#stdModelName').val(modelObj.model_name || '');
        $('#lblModalModelName').text(modelObj.model_name);
        $('#copyFromModelSelect').val('');
        $('#boxModelTargetPicker').addClass('d-none');
        modelTargetDraftDirty = false;

        updateModelTargetSummaryBadge();
        renderModelStdRows(modelObj.standards || {});

        if ($('#tbodyModelStdRows tr.model-std-row').length === 0) {
            renderModelTargetPickerUI();
            $('#radTargetCustom').prop('checked', true).trigger('change');
            $('#boxModelTargetPicker').removeClass('d-none');
        }

        $('#modalModelStd').modal('show');
    });

    $('#copyFromModelSelect').on('change', function() {
        let srcVal = $(this).val();
        if (!srcVal) return;
        let srcModel = findModelObjBySelectVal(srcVal);
        if (srcModel && srcModel.standards) {
            renderModelStdRows(srcModel.standards);
        }
    });

    function applyLivePreviewModelSimulation() {
        let lpVal = $('#lpModelSimSelect').val();
        let lpContainer = document.getElementById('livePreviewInputContainer');
        if (!lpContainer || typeof window.applyDynamicModelStandards !== 'function') return;
        if (!lpVal) {
            window.applyDynamicModelStandards(null, '', lpContainer);
            return;
        }
        let modelObj = findModelObjBySelectVal(lpVal);
        if (modelObj && modelObj.standards && Object.keys(modelObj.standards).length > 0) {
            window.applyDynamicModelStandards(modelObj.standards, modelObj.model_name, lpContainer);
        } else {
            window.applyDynamicModelStandards(null, modelObj ? modelObj.model_name : '', lpContainer);
        }
    }

    $('#lpModelSimSelect').on('change', function() {
        applyLivePreviewModelSimulation();
    });

    $('#formModelStd').on('submit', function(e) {
        e.preventDefault();
        let modelId     = $('#stdModelId').val();
        let modelName   = $('#stdModelName').val();
        let processCode = $('#processSelect').val();
        let stdPayload  = {};
        let validationErr = null;

        $('#tbodyModelStdRows tr.model-std-row').each(function() {
            let pos  = $(this).attr('data-pos');
            let meta = {};
            try { meta = JSON.parse($(this).attr('data-meta') || '{}') || {}; } catch (err) { meta = {}; }
            let act  = $(this).find('.chk-pos-active').is(':checked') ? 1 : 0;
            let minS = $(this).find('.inp-pos-min').val();
            let maxS = $(this).find('.inp-pos-max').val();
            let minN = (act && minS !== '') ? parseFloat(minS) : null;
            let maxN = (act && maxS !== '') ? parseFloat(maxS) : null;

            if (act && minN !== null && maxN !== null && !isNaN(minN) && !isNaN(maxN) && minN > maxN) {
                validationErr = 'Batas Minimum (' + minN + ') tidak boleh lebih besar dari Batas Maksimum (' + maxN + ') pada "' + (meta.label || pos) + '"!';
                return false;
            }

            let entry = {
                active: act,
                min: minN,
                max: maxN
            };

            if (meta.type && meta.type !== 'legacy') {
                entry.target_type = meta.type;
                entry.label       = meta.label || pos;
                if (meta.type === 'group') {
                    entry.group_name = meta.group_name || meta.label || pos;
                    entry.cols       = Array.isArray(meta.cols) ? meta.cols : [];
                } else if (meta.type === 'column') {
                    entry.col = meta.col || pos.replace(/^col:/, '');
                } else if (meta.type === 'grid_row') {
                    entry.grid_pos = meta.grid_pos || pos.replace(/^grid:/, '');
                }
            }

            stdPayload[pos] = entry;
        });

        if (validationErr) {
            alert(validationErr);
            return;
        }

        if (Object.keys(stdPayload).length === 0) {
            alert('Belum ada target parameter yang dipilih. Pilih target parameter terlebih dahulu!');
            return;
        }

        let doSaveStandards = function() {
            let btn = $('#btnSaveModelStd');
            btn.prop('disabled', true).text('Menyimpan...');

            $.post("<?= base_url('model/save-standards') ?>", {
                model_id: modelId,
                process_code: processCode,
                model_name: modelName,
                standards_json: JSON.stringify(stdPayload)
            }, function(res) {
                btn.prop('disabled', false).html('<i class="fas fa-save"></i> Simpan Standar Model Ini');
                if (res && res.status === 'success') {
                    $('#modalModelStd').modal('hide');
                    let savedKey = res.id ? ('id:' + res.id) : ('name:' + modelName);
                    loadModelsForFormBuilder(savedKey, modelName);
                } else {
                    alert((res && res.message) ? res.message : 'Gagal menyimpan standar model.');
                }
            }, 'json').fail(function() {
                btn.prop('disabled', false).html('<i class="fas fa-save"></i> Simpan Standar Model Ini');
                alert('Gagal menghubungi server saat menyimpan standar model.');
            });
        };

        if (modelTargetDraftDirty && !$('#boxModelTargetPicker').hasClass('d-none')) {
            let draftCfg = readDraftTargetConfigFromPicker();
            saveModelTargetsToServer(draftCfg, function(ok) {
                if (ok) {
                    $('#boxModelTargetPicker').addClass('d-none');
                    let curModelObj = findModelObjBySelectVal($('#fbModelSelect').val());
                    renderModelStdRows(curModelObj ? (curModelObj.standards || {}) : {});
                    alert('Pilihan target parameter berhasil disimpan! Silakan isi batas Min/Max pada tabel di bawah lalu klik "Simpan Standar Model Ini".');
                }
            });
            return;
        }

        doSaveStandards();
    });

    $('#btnManageModels').on('click', function() {
        $('#lblManageProc').text($('#processSelect').val().toUpperCase());
        $('#crudModelId').val('');
        $('#crudModelName').val('');
        $('#btnCancelEditModel').addClass('d-none');
        $('#btnSubmitCrudModel').html('<i class="fas fa-plus"></i> Tambah');
        $('#modalManageModels').modal('show');
    });

    $(document).on('click', '.btn-edit-model-item', function() {$('#crudModelId').val($(this).data('id'));$('#crudModelName').val($(this).data('name'));$('#btnSubmitCrudModel').html('<i class="fas fa-save"></i> Update');
        $('#btnCancelEditModel').removeClass('d-none');
    });

    $('#btnCancelEditModel').on('click', function() {
        $('#crudModelId').val('');
        $('#crudModelName').val('');
        $('#btnSubmitCrudModel').html('<i class="fas fa-plus"></i> Tambah');
        $(this).addClass('d-none');
    });

    $('#formCrudModel').on('submit', function(e) {
        e.preventDefault();
        let proc = $('#processSelect').val();
        let id   = $('#crudModelId').val();
        let name = $('#crudModelName').val().trim().toUpperCase();

        $.post("<?= base_url('model/save') ?>", {
            id: id,
            process_code: proc,
            model_name: name
        }, function(res) {
            if (res.status === 'success') {
                $('#crudModelId').val('');
                $('#crudModelName').val('');
                $('#btnSubmitCrudModel').html('<i class="fas fa-plus"></i> Tambah');
                $('#btnCancelEditModel').addClass('d-none');
                loadModelsForFormBuilder(res.id || id);
            } else {
                alert(res.message || 'Gagal menyimpan model.');
            }
        }, 'json');
    });

    $(document).on('click', '.btn-del-model-item', function() {
        let id = $(this).data('id');
        let name = $(this).data('name');
        if (confirm('Yakin ingin menghapus Model "' + name + '"?')) {
            $.post("<?= base_url('model/delete') ?>", { id: id }, function() {
                loadModelsForFormBuilder();
            }, 'json');
        }
    });
});
</script>
<?= $this->endSection(); ?>