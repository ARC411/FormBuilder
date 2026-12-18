<?= $this->extend('layout/templ-home'); ?>

<?= $this->section('content'); ?>
<style>
    .digital-stamp {
        display: inline-block;
        border: 2px solid #0d47a1;
        border-radius: 6px;
        padding: 3px 8px;
        text-align: center;
        color: #0d47a1;
        background: rgba(13, 71, 161, 0.05);
        font-family: 'Courier New', Courier, monospace;
        line-height: 1.15;
        transform: rotate(-2deg);
        min-width: 115px;
    }
    .digital-stamp .stamp-title {
        font-weight: 800;
        font-size: 10px;
        letter-spacing: 1px;
        border-bottom: 1px solid #0d47a1;
        padding-bottom: 1px;
        margin-bottom: 2px;
        text-transform: uppercase;
    }
    .digital-stamp .stamp-name {
        font-weight: 700;
        font-size: 10px;
        text-transform: uppercase;
    }
    .digital-stamp .stamp-date {
        font-size: 9px;
        opacity: 0.9;
    }
    .digital-stamp.stamp-confirmed {
        border-color: #b71c1c;
        color: #b71c1c;
        background: rgba(183, 28, 28, 0.05);
        min-width: 170px;
        padding: 6px 12px;
    }
    .digital-stamp.stamp-confirmed .stamp-title {
        border-bottom-color: #b71c1c;
        font-size: 11px;
    }
    .digital-stamp.stamp-confirmed .stamp-name {
        font-size: 11.5px;
    }
    .digital-stamp.stamp-confirmed .stamp-date {
        font-size: 9.5px;
    }
    .digital-stamp.stamp-returned {
        border-color: #1b5e20;
        color: #1b5e20;
        background: rgba(27, 94, 32, 0.05);
        min-width: 170px;
        padding: 6px 12px;
    }
    .digital-stamp.stamp-returned .stamp-title {
        border-bottom-color: #1b5e20;
        font-size: 11px;
    }

    /* Segment Navbar Tabs */
    .segment-nav {
        background: #ffffff;
        border-radius: 12px;
        padding: 8px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        border: 1px solid #e2e8f0;
    }
    .segment-nav .nav-link {
        border-radius: 8px;
        font-weight: 600;
        font-size: 0.86rem;
        color: #334155;
        padding: 10px 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }
    .segment-nav .nav-link.active {
        background: #0d6efd;
        color: #ffffff;
    }
    .segment-nav .nav-link.locked {
        opacity: 0.65;
    }
    .slot-empty-row td {
        color: #adb5bd;
        background: #fcfcfd;
        font-size: 0.83rem;
    }

    /* CTA Card Stempel Sosialisasi yang Sangat Jelas & Mencolok */
    .sign-cta-card {
        border: 2px solid #198754 !important;
        background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
        border-radius: 14px;
        box-shadow: 0 6px 20px rgba(25, 135, 84, 0.14);
    }
    .btn-sign-prominent {
        background: #198754;
        color: #ffffff;
        border: 2.5px solid #0f5132;
        font-weight: 700;
        font-size: 1rem;
        padding: 11px 24px;
        border-radius: 10px;
        box-shadow: 0 0 0 4px rgba(25, 135, 84, 0.24), 0 6px 14px rgba(25, 135, 84, 0.28);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .btn-sign-prominent:hover {
        background: #157347;
        color: #ffffff;
        transform: translateY(-1px);
        box-shadow: 0 0 0 5px rgba(25, 135, 84, 0.34), 0 8px 18px rgba(25, 135, 84, 0.35);
    }
    .btn-sign-prominent:disabled,
    .btn-sign-prominent.disabled {
        background: #6c757d;
        border-color: #495057;
        box-shadow: none;
        opacity: 0.65;
        cursor: not-allowed;
        transform: none;
    }

    /* Kartu Materi Sosialisasi & Kotak Konfirmasi */
    .material-card {
        border: 1.5px solid #bae6fd !important;
        border-left: 5px solid #0284c7 !important;
        background: linear-gradient(135deg, #f8fafc 0%, #f0f9ff 100%);
        border-radius: 12px;
    }
    .material-file-item {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 8px 12px;
    }
    .material-ack-box {
        background: #fffbeb;
        border: 1px solid #fde68a;
        border-radius: 8px;
        padding: 10px 12px;
    }
    .material-ack-box.ready {
        background: #f0fdf4;
        border-color: #bbf7d0;
    }

    /* Autocomplete Suggestion Dropdown */
    .emp-ac-wrap {
        position: relative;
    }
    .emp-ac-menu {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        z-index: 1060;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        box-shadow: 0 10px 24px rgba(15, 23, 42, 0.14);
        max-height: 230px;
        overflow-y: auto;
        display: none;
        margin-top: 2px;
    }
    .emp-ac-item {
        padding: 7px 10px;
        cursor: pointer;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.82rem;
    }
    .emp-ac-item:last-child {
        border-bottom: none;
    }
    .emp-ac-item:hover {
        background: #eff6ff;
    }
    .emp-ac-name {
        font-weight: 700;
        color: #0f172a;
    }
    .emp-ac-meta {
        font-size: 0.74rem;
        color: #64748b;
    }
</style>

<main>
    <?= $this->include('layout/navbar'); ?>

    <?php
        $status = strtoupper((string) ($form['status'] ?? 'OPEN'));
        $statusMap = [
            'OPEN'              => ['bg-warning text-dark', 'Segment 1-2: Sosialisasi'],
            'WAIT_EXEC_CONFIRM' => ['bg-primary', 'Tunggu Sec.Head Objek'],
            'EXEC_CONFIRMED'    => ['bg-info text-dark', 'Segment 3: Isi Impl. Record'],
            'WAIT_ORIG_CONFIRM' => ['bg-primary', 'Tunggu Sec.Head Orig.'],
            'CONFIRMED'         => ['bg-info text-dark', 'Segment 4: Tunggu QA/QC'],
            'RETURNED'          => ['bg-success', 'Selesai (QA/QC Returned)'],
        ];
        [$badgeCls, $statusLbl] = $statusMap[$status] ?? ['bg-secondary', $status];

        $alreadySigned = ($currentUserRecipient && (int) $currentUserRecipient['is_signed'] === 1);
        $signedCount   = 0;
        foreach ($recipients as $r) {
            if ((int) $r['is_signed'] === 1) {
                $signedCount++;
            }
        }

        $hasMinOneSigned = ($signedCount >= 1);
        $execDone        = !empty($form['exec_confirmed_at']);
        $origDone        = !empty($form['confirmed_at']);
        $qaDone          = !empty($form['return_doc_control_at']);

        $visibleTabs = is_array($visibleTabs ?? null) ? $visibleTabs : ['seg1'];
        $showSegNav  = count($visibleTabs) > 1;
        $canSeeSeg2  = in_array('seg2', $visibleTabs, true);
        $canSeeSeg3  = in_array('seg3', $visibleTabs, true);
        $canSeeSeg4  = in_array('seg4', $visibleTabs, true);

        $activeTab = $activeTab ?? 'seg1';
        if (!in_array($activeTab, $visibleTabs, true)) {
            $activeTab = 'seg1';
        }

        // Minimal 20 baris tampil di Segment 2 (bertambah otomatis jika peserta > 20)
        $displaySlotCount = max(20, count($recipients));

        $socializationNote = trim((string) ($socializationNote ?? ($form['socialization_note'] ?? '')));
        $attachments       = is_array($attachments ?? null) ? $attachments : [];
        $hasMaterial       = !empty($hasMaterial);
        $materialViewed    = !$hasMaterial || !empty($materialViewed);
    ?>

    <div class="container pb-5" style="max-width: 1140px;">
        <!-- Flash Messages -->
        <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm">
                <i class="fas fa-check-circle me-1"></i> <?= esc(session()->getFlashdata('success')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm">
                <i class="fas fa-exclamation-triangle me-1"></i> <?= esc(session()->getFlashdata('error')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('info')): ?>
            <div class="alert alert-info alert-dismissible fade show shadow-sm">
                <i class="fas fa-info-circle me-1"></i> <?= esc(session()->getFlashdata('info')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Top Header Bar -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h4 class="m-0 fw-bold">
                    <i class="fas fa-file-signature text-primary me-2"></i><?= esc($form['document_no']) ?>
                    <span class="badge <?= $badgeCls ?> fs-6 ms-2"><?= $statusLbl ?></span>
                </h4>
                <small class="text-muted">PT. FOXCONN TECHNOLOGIES INDONESIA &mdash; Implementation Record of Document (EC-EG-001 Rev. 4)</small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= base_url('sosialisasi') ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-list me-1"></i> Semua Form
                </a>
                <?php if ($canManage): ?>
                    <a href="<?= base_url('sosialisasi/my-forms') ?>" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-user-check me-1"></i> Monitoring Saya
                    </a>
                    <a href="<?= base_url('sosialisasi/edit/' . $form['id']) ?>" class="btn btn-warning btn-sm">
                        <i class="fas fa-edit me-1"></i> Edit Segment 1
                    </a>
                <?php endif; ?>
                <a href="<?= base_url('sosialisasi/print/' . $form['id']) ?>" target="_blank" class="btn btn-outline-dark btn-sm">
                    <i class="fas fa-print me-1"></i> Print
                </a>
                <a href="<?= base_url('sosialisasi/pdf/' . $form['id']) ?>" target="_blank" class="btn btn-danger btn-sm">
                    <i class="fas fa-file-pdf me-1"></i> PDF
                </a>
            </div>
        </div>

        <!-- KARTU MATERI & DETAIL SOSIALISASI (TERLIHAT DI SEMUA TAB) -->
        <?php if ($hasMaterial): ?>
        <div class="card material-card shadow-sm mb-4" id="materialDetailCard">
            <div class="card-header bg-transparent border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
                <span class="fw-bold text-dark">
                    <i class="fas fa-book-open text-primary me-2"></i>Materi &amp; Detail Sosialisasi Dokumen
                </span>
                <?php if ($materialViewed): ?>
                    <span class="badge bg-success" id="materialViewBadge">
                        <i class="fas fa-check-circle me-1"></i> Materi Sudah Dilihat
                    </span>
                <?php else: ?>
                    <span class="badge bg-warning text-dark" id="materialViewBadge">
                        <i class="fas fa-exclamation-circle me-1"></i> Belum Dilihat &mdash; Wajib Buka Note atau Dokumen Sebelum Sign Peserta
                    </span>
                <?php endif; ?>
            </div>
            <div class="card-body py-3">
                <div class="row g-3">
                    <?php if ($socializationNote !== ''): ?>
                    <div class="<?= !empty($attachments) ? 'col-md-6' : 'col-12' ?>">
                        <div class="bg-white border rounded p-3 h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="small fw-bold text-dark mb-1">
                                    <i class="fas fa-sticky-note text-warning me-1"></i> Note / Ringkasan Materi Sosialisasi
                                </div>
                                <div class="small text-secondary mb-2" style="white-space: pre-line;"><?= esc(mb_strimwidth($socializationNote, 0, 220, '...')) ?></div>
                            </div>
                            <div>
                                <button type="button" class="btn btn-sm btn-primary" id="btnOpenNoteModal">
                                    <i class="fas fa-book-reader me-1"></i> Buka &amp; Baca Note Sosialisasi
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($attachments)): ?>
                    <div class="<?= $socializationNote !== '' ? 'col-md-6' : 'col-12' ?>">
                        <div class="bg-white border rounded p-3 h-100">
                            <div class="small fw-bold text-dark mb-2">
                                <i class="fas fa-paperclip text-primary me-1"></i> Dokumen Materi Sosialisasi (<?= count($attachments) ?> file)
                            </div>
                            <div class="d-flex flex-column gap-2">
                                <?php foreach ($attachments as $att): ?>
                                    <?php
                                        $attId   = (string) ($att['id'] ?? '');
                                        $attName = (string) ($att['original_name'] ?? 'document');
                                        $attExt  = strtolower((string) ($att['ext'] ?? ''));
                                        $attSize = (int) ($att['size'] ?? 0);
                                        $sizeTxt = $attSize >= 1048576
                                            ? number_format($attSize / 1048576, 2) . ' MB'
                                            : number_format(max(1, (int) round($attSize / 1024))) . ' KB';
                                        $attUrl       = base_url('sosialisasi/attachment/' . $form['id'] . '/' . $attId);
                                        $isInlinePrev = in_array($attExt, ['pdf', 'jpg', 'jpeg', 'png', 'webp'], true);

                                        $iconCls = 'fa-file text-secondary';
                                        if ($attExt === 'pdf') {
                                            $iconCls = 'fa-file-pdf text-danger';
                                        } elseif (in_array($attExt, ['xlsx', 'xls'], true)) {
                                            $iconCls = 'fa-file-excel text-success';
                                        } elseif (in_array($attExt, ['docx', 'doc'], true)) {
                                            $iconCls = 'fa-file-word text-primary';
                                        } elseif (in_array($attExt, ['pptx', 'ppt'], true)) {
                                            $iconCls = 'fa-file-powerpoint text-warning';
                                        } elseif (in_array($attExt, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                                            $iconCls = 'fa-file-image text-info';
                                        }
                                    ?>
                                    <div class="material-file-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                                        <div class="small text-truncate" style="max-width: 62%;">
                                            <i class="fas <?= $iconCls ?> me-1"></i>
                                            <strong title="<?= esc($attName) ?>"><?= esc($attName) ?></strong>
                                            <span class="text-muted ms-1">(<?= esc(strtoupper($attExt)) ?>, <?= esc($sizeTxt) ?>)</span>
                                        </div>
                                        <div class="d-flex gap-1">
                                            <?php if ($isInlinePrev): ?>
                                                <button type="button"
                                                        class="btn btn-sm btn-primary py-0 px-2 btn-preview-attachment"
                                                        data-url="<?= esc($attUrl) ?>"
                                                        data-download-url="<?= esc($attUrl . '?download=1') ?>"
                                                        data-name="<?= esc($attName) ?>"
                                                        data-ext="<?= esc($attExt) ?>">
                                                    <i class="fas fa-eye me-1"></i> Preview
                                                </button>
                                            <?php endif; ?>
                                            <a href="<?= esc($attUrl . '?download=1') ?>"
                                               class="btn btn-sm <?= $isInlinePrev ? 'btn-outline-secondary' : 'btn-outline-primary' ?> py-0 px-2 btn-download-attachment">
                                                <i class="fas fa-download me-1"></i> <?= $isInlinePrev ? 'Download' : 'Download / Buka' ?>
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- NAVBAR / TAB PER SEGMENT (HANYA MUNCUL UNTUK ORIGINATOR, ADMIN, SEC.HEAD YANG DITUNJUK, ATAU QA/QC) -->
        <?php if ($showSegNav): ?>
        <ul class="nav nav-pills nav-fill segment-nav mb-4" id="segmentTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= $activeTab === 'seg1' ? 'active' : '' ?>" id="tab-seg1" data-bs-toggle="pill" data-bs-target="#pane-seg1" type="button" role="tab">
                    <i class="fas fa-users"></i>
                    <span>Segment 1 &amp; 2: Info &amp; Peserta</span>
                    <span class="badge <?= $signedCount >= 1 ? 'bg-success' : 'bg-secondary' ?>"><?= $signedCount ?>/<?= $displaySlotCount ?></span>
                </button>
            </li>
            <?php if ($canSeeSeg2): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= $activeTab === 'seg2' ? 'active' : '' ?> <?= !$hasMinOneSigned ? 'locked' : '' ?>" id="tab-seg2" data-bs-toggle="pill" data-bs-target="#pane-seg2" type="button" role="tab">
                    <i class="fas <?= $execDone ? 'fa-check-circle text-success' : ($hasMinOneSigned ? 'fa-stamp' : 'fa-lock') ?>"></i>
                    <span>Sec. Head Objek</span>
                </button>
            </li>
            <?php endif; ?>
            <?php if ($canSeeSeg3): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= $activeTab === 'seg3' ? 'active' : '' ?> <?= !$hasMinOneSigned ? 'locked' : '' ?>" id="tab-seg3" data-bs-toggle="pill" data-bs-target="#pane-seg3" type="button" role="tab">
                    <i class="fas <?= $origDone ? 'fa-check-circle text-success' : ($hasMinOneSigned ? 'fa-clipboard-list' : 'fa-lock') ?>"></i>
                    <span>Segment 3: Impl. Record</span>
                </button>
            </li>
            <?php endif; ?>
            <?php if ($canSeeSeg4): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= $activeTab === 'seg4' ? 'active' : '' ?> <?= !$origDone ? 'locked' : '' ?>" id="tab-seg4" data-bs-toggle="pill" data-bs-target="#pane-seg4" type="button" role="tab">
                    <i class="fas <?= $qaDone ? 'fa-check-circle text-success' : ($origDone ? 'fa-file-check' : 'fa-lock') ?>"></i>
                    <span>Segment 4: QA/QC Return</span>
                </button>
            </li>
            <?php endif; ?>
        </ul>
        <?php endif; ?>

        <div class="tab-content" id="segmentTabsContent">

            <!-- ================================================================== -->
            <!-- TAB 1: SEGMENT 1 (READ-ONLY) & SEGMENT 2 (20 BARIS PESERTA)        -->
            <!-- ================================================================== -->
            <div class="tab-pane fade <?= $activeTab === 'seg1' ? 'show active' : '' ?>" id="pane-seg1" role="tabpanel">

                <!-- SEGMENT 1: READ-ONLY VIEW (HANYA TAMPILKAN YANG DIPILIH ORIGINATOR) -->
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-primary text-white fw-bold d-flex justify-content-between align-items-center">
                        <span>Segment 1 &mdash; I. Information about Document &amp; II. Method of Socialization</span>
                        <span class="badge bg-light text-primary"><i class="fas fa-eye me-1"></i> View Only</span>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <table class="table table-sm table-borderless mb-0">
                                    <tr>
                                        <th style="width: 165px;">Document Type</th>
                                        <td>:
                                            <?php if (!empty($docTypesSelected)): ?>
                                                <?php foreach ($docTypesSelected as $dt): ?>
                                                    <span class="badge bg-primary me-1">&#9745; <?= esc($dt) ?></span>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>1. Document No.</th>
                                        <td>: <strong><?= esc($form['document_no']) ?></strong></td>
                                    </tr>
                                    <tr>
                                        <th>2. Subject</th>
                                        <td>: <?= esc($form['subject']) ?></td>
                                    </tr>
                                    <tr>
                                        <th>3. Originator</th>
                                        <td>: <?= esc($form['originator']) ?></td>
                                    </tr>
                                    <tr>
                                        <th>4. Effective Date</th>
                                        <td>: <?= !empty($form['effective_date']) ? date('d F Y', strtotime($form['effective_date'])) : '-' ?></td>
                                    </tr>
                                    <tr>
                                        <th>5. DRF Date</th>
                                        <td>: <?= !empty($form['drf_date']) ? date('d F Y', strtotime($form['drf_date'])) : '-' ?></td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-sm table-borderless mb-0">
                                    <tr>
                                        <th style="width: 170px;">Affected Document</th>
                                        <td>:
                                            <?php if (!empty($affectedSelected)): ?>
                                                <?php foreach ($affectedSelected as $af): ?>
                                                    <span class="badge bg-info text-dark me-1">&#9745; <?= esc($af) ?></span>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>Method</th>
                                        <td>:
                                            <strong><?= esc($form['method'] ?: '-') ?></strong>
                                            <?php if ($form['method'] === 'Other' && !empty($form['method_other'])): ?>
                                                (<?= esc($form['method_other']) ?>)
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>Originator / Trainer</th>
                                        <td>: <?= esc($form['trainer_name'] ?: '-') ?></td>
                                    </tr>
                                    <tr>
                                        <th>Socialization Date</th>
                                        <td>: <?= !empty($form['socialization_date']) ? date('d F Y', strtotime($form['socialization_date'])) : '-' ?></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- BANNER PENGINGAT TUGAS APPROVAL KHUSUS SECTION HEAD / QA-QC AGAR TIDAK SALAH KLIK SIGN PESERTA -->
                <?php if (!empty($canSubmitExec) && !$execDone && $hasMinOneSigned): ?>
                    <div class="alert alert-danger border-danger shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                        <div>
                            <strong><i class="fas fa-exclamation-circle me-1"></i> Tugas Anda: Approve sebagai Section Head Objek (Executor)</strong><br>
                            <small>Jangan gunakan tombol hijau Sign Peserta di bawah jika Anda bermaksud melakukan konfirmasi Section Head. Silakan buka tab <strong>Sec. Head Objek</strong>.</small>
                        </div>
                        <a href="<?= base_url('sosialisasi/detail/' . $form['id'] . '?tab=seg2') ?>" class="btn btn-danger btn-sm fw-bold">
                            <i class="fas fa-stamp me-1"></i> Buka Tab Approve Sec. Head Objek
                        </a>
                    </div>
                <?php endif; ?>
                <?php if (!empty($canSubmitOrig) && !$origDone && !empty($form['impl_submitted_at'])): ?>
                    <div class="alert alert-danger border-danger shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                        <div>
                            <strong><i class="fas fa-exclamation-circle me-1"></i> Tugas Anda: Approve sebagai Section Head Originator</strong><br>
                            <small>Jangan gunakan tombol hijau Sign Peserta di bawah jika Anda bermaksud menyetujui Implementation Record. Silakan buka tab <strong>Segment 3: Impl. Record</strong>.</small>
                        </div>
                        <a href="<?= base_url('sosialisasi/detail/' . $form['id'] . '?tab=seg3') ?>" class="btn btn-danger btn-sm fw-bold">
                            <i class="fas fa-stamp me-1"></i> Buka Tab Approve Sec. Head Originator
                        </a>
                    </div>
                <?php endif; ?>
                <?php if (!empty($canSubmitQa) && $origDone && !$qaDone): ?>
                    <div class="alert alert-success border-success shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                        <div>
                            <strong><i class="fas fa-check-double me-1"></i> Tugas Anda: Validasi Return to Document Control (QA/QC)</strong><br>
                            <small>Silakan buka tab <strong>Segment 4: QA/QC Return</strong> untuk mencatat tanggal pengembalian dokumen.</small>
                        </div>
                        <a href="<?= base_url('sosialisasi/detail/' . $form['id'] . '?tab=seg4') ?>" class="btn btn-success btn-sm fw-bold">
                            <i class="fas fa-check-double me-1"></i> Buka Tab Segment 4 QA/QC
                        </a>
                    </div>
                <?php endif; ?>

                <!-- SELF-SIGN STAMP BANNER (Jelas, Besar, Ber-outline Hijau agar User Langsung Fokus) -->
                <?php if ($alreadySigned): ?>
                    <div class="card border-0 shadow-sm mb-4 border-start border-4 border-success">
                        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                            <div>
                                <h6 class="fw-bold text-success mb-1"><i class="fas fa-check-circle me-1"></i> Anda Sudah Menandatangani (Stempel) Sosialisasi Ini</h6>
                                <small class="text-muted">
                                    Tercatat sebagai <strong><?= esc($currentUserRecipient['name']) ?></strong> (<?= esc($currentUserRecipient['emp_no']) ?>)
                                    pada <?= !empty($currentUserRecipient['signed_at']) ? date('d M Y H:i', strtotime($currentUserRecipient['signed_at'])) : '-' ?>.
                                </small>
                            </div>
                            <div class="digital-stamp">
                                <div class="stamp-title">SIGNED</div>
                                <div class="stamp-name"><?= esc($currentUserRecipient['name']) ?></div>
                                <div class="stamp-date"><?= !empty($currentUserRecipient['signed_at']) ? date('d/m/Y H:i', strtotime($currentUserRecipient['signed_at'])) : '' ?></div>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card sign-cta-card mb-4">
                        <div class="card-body p-4">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                                <div>
                                    <span class="badge bg-success mb-2"><i class="fas fa-hand-pointer me-1"></i> AKSI PESERTA SOSIALISASI</span>
                                    <h5 class="fw-bold text-success mb-1"><i class="fas fa-stamp me-1"></i> Konfirmasi Penerimaan Sosialisasi (Stempel Digital)</h5>
                                    <p class="mb-0 text-dark small">
                                        Saya (<strong><?= esc($user['name']) ?></strong> / Empl. ID: <strong><?= esc($user['empid']) ?></strong>) menyatakan telah menerima sosialisasi dan memahami isi dokumen di atas.
                                        Silakan periksa WG Anda lalu klik tombol hijau di samping untuk memberi stempel.
                                    </p>
                                </div>
                                <form action="<?= base_url('sosialisasi/sign/' . $form['id']) ?>" method="POST" class="w-100 mt-3 pt-3 border-top border-success border-opacity-25">
                                    <?= csrf_field() ?>
                                    <?php if ($hasMaterial): ?>
                                        <div class="material-ack-box mb-3">
                                            <div class="small text-danger fw-semibold mb-1 material-lock-hint" <?= $materialViewed ? 'style="display:none;"' : '' ?>>
                                                <i class="fas fa-lock me-1"></i> Tombol Sign terkunci: silakan klik <strong>Buka &amp; Baca Note</strong> atau <strong>Preview / Download Dokumen</strong> pada kartu materi di atas terlebih dahulu.
                                            </div>
                                            <div class="form-check mb-0">
                                                <input class="form-check-input material-ack-cb" type="checkbox" name="material_acknowledged" value="1" id="matAckSelfSign" <?= $materialViewed ? '' : 'disabled' ?>>
                                                <label class="form-check-label small fw-semibold text-dark" for="matAckSelfSign">
                                                    Saya sudah membaca dan memahami materi sosialisasi (Note / Dokumen) di atas.
                                                </label>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                    <div class="d-flex flex-wrap justify-content-end align-items-end gap-2">
                                        <div>
                                            <label class="form-label small fw-bold text-success mb-1">WG (Working Group)</label>
                                            <input type="text" name="wg" class="form-control border-success" style="min-width: 210px;" placeholder="WG (Working Group)" value="<?= esc($currentUserRecipient['wg'] ?? $user['deptid']) ?>">
                                        </div>
                                        <div>
                                            <button type="submit" class="btn btn-sign-prominent <?= $hasMaterial ? 'material-gated-btn' : '' ?>" <?= $hasMaterial ? 'disabled' : '' ?>>
                                                <i class="fas fa-stamp me-2"></i>KLIK DI SINI &mdash; TERIMA &amp; STEMPEL SIGN
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- SEGMENT 2: TABEL 20 BARIS PESERTA SOSIALISASI (OTOMATIS LANJUT JIKA > 20) -->
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <span class="fw-bold"><i class="fas fa-users text-primary me-1"></i> Daftar Penerima Sosialisasi (20 Baris Halaman 1<?= count($recipients) > 20 ? ' + Halaman Lanjutan' : '' ?>)</span>
                            <span class="badge bg-primary ms-2"><?= $signedCount ?> Stempel Terisi</span>
                        </div>
                        <?php if ($canManage): ?>
                            <button class="btn btn-sm btn-primary" type="button" id="btnOpenOrAddManualRec">
                                <i class="fas fa-user-plus me-1"></i> Tambah Peserta Manual
                            </button>
                        <?php endif; ?>
                    </div>

                    <?php if ($canManage): ?>
                    <div class="border-bottom bg-light-subtle" id="manualRecPanel" style="display:none;">
                        <div class="p-3">
                            <form action="<?= base_url('sosialisasi/recipient/add/' . $form['id']) ?>" method="POST" id="formManualRec">
                                <?= csrf_field() ?>
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                    <div class="small fw-bold text-primary">
                                        <i class="fas fa-users-cog me-1"></i> Tambah Peserta Manual (bisa lebih dari 1 sekaligus sebelum Simpan)
                                    </div>
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-outline-primary btn-sm" id="btnAddManualRow">
                                            <i class="fas fa-plus me-1"></i> Tambah Baris
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary btn-sm" id="btnCloseManualPanel" title="Tutup Panel">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>
                                <div id="manualRecBody">
                                    <div class="row g-2 align-items-end mb-2 manual-rec-row">
                                        <div class="col-md-3">
                                            <label class="form-label small fw-semibold mb-1">Empl. No <span class="text-danger">*</span></label>
                                            <div class="emp-ac-wrap">
                                                <div class="input-group input-group-sm">
                                                    <input type="text" name="emp_nos[]" class="form-control emp-ac-input mrec-emp" data-mode="participant-row" autocomplete="off" required placeholder="Ketik Nama / Empl. No">
                                                    <button type="button" class="btn btn-outline-secondary btn-lookup-mrec"><i class="fas fa-search"></i></button>
                                                </div>
                                                <div class="emp-ac-menu"></div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label small fw-semibold mb-1">Name <span class="text-danger">*</span></label>
                                            <div class="emp-ac-wrap">
                                                <input type="text" name="names[]" class="form-control form-control-sm emp-ac-input mrec-name" data-mode="participant-row" autocomplete="off" required placeholder="Ketik Nama (mis: ro)">
                                                <div class="emp-ac-menu"></div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label small fw-semibold mb-1">WG</label>
                                            <input type="text" name="wgs[]" class="form-control form-control-sm mrec-wg" placeholder="Working Group">
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-check mb-1">
                                                <input type="hidden" name="is_signeds[0]" value="0">
                                                <input class="form-check-input mrec-signed" type="checkbox" name="is_signeds[0]" value="1" id="mrecSigned0">
                                                <label class="form-check-label small" for="mrecSigned0">Langsung Stempel</label>
                                            </div>
                                        </div>
                                        <div class="col-md-1 text-end">
                                            <button type="button" class="btn btn-sm btn-outline-danger btn-del-mrec" title="Hapus Baris"><i class="fas fa-trash"></i></button>
                                        </div>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-end mt-2">
                                    <button type="submit" class="btn btn-primary btn-sm px-4">
                                        <i class="fas fa-save me-1"></i> Simpan Semua Peserta
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover align-middle mb-0">
                                <thead class="table-light text-center">
                                    <tr>
                                        <th style="width: 55px;">No</th>
                                        <th>Name</th>
                                        <th style="width: 140px;">Empl. No</th>
                                        <th style="width: 180px;">WG</th>
                                        <th style="width: 180px;">Sign. (Stempel)</th>
                                        <?php if ($canManage): ?>
                                            <th style="width: 90px;">Aksi</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php for ($slot = 0; $slot < $displaySlotCount; $slot++): ?>
                                        <?php $r = $recipients[$slot] ?? null; ?>
                                        <?php if ($r): ?>
                                            <?php
                                                $isRowSigned = ((int) $r['is_signed'] === 1);
                                                $canStampRow = (!$isRowSigned && ($canManage || strcasecmp((string) $r['emp_no'], $user['empid']) === 0));
                                            ?>
                                            <tr>
                                                <td class="text-center fw-semibold"><?= $slot + 1 ?></td>
                                                <td class="fw-semibold"><?= esc($r['name']) ?></td>
                                                <td class="text-center"><?= esc($r['emp_no']) ?></td>
                                                <td class="text-center"><?= esc($r['wg'] ?: '-') ?></td>
                                                <td class="text-center py-2">
                                                    <?php if ($isRowSigned): ?>
                                                        <div class="digital-stamp">
                                                            <div class="stamp-title">SIGNED</div>
                                                            <div class="stamp-name"><?= esc($r['name']) ?></div>
                                                            <div class="stamp-date"><?= !empty($r['signed_at']) ? date('d/m/Y H:i', strtotime($r['signed_at'])) : '' ?></div>
                                                        </div>
                                                    <?php elseif ($canStampRow): ?>
                                                        <?php $gateRow = ($hasMaterial && !$canManage); ?>
                                                        <form action="<?= base_url('sosialisasi/recipient/stamp/' . $form['id'] . '/' . $r['id']) ?>" method="POST" class="d-inline">
                                                            <?= csrf_field() ?>
                                                            <?php if ($gateRow): ?>
                                                                <input type="hidden" name="material_acknowledged" class="material-ack-hidden" value="0">
                                                            <?php endif; ?>
                                                            <button type="submit" class="btn btn-sm btn-outline-success <?= $gateRow ? 'material-gated-row-btn' : '' ?>" <?= $gateRow ? 'disabled title="Lihat materi & centang konfirmasi terlebih dahulu"' : '' ?>>
                                                                <i class="fas fa-stamp me-1"></i> Beri Stempel
                                                            </button>
                                                        </form>
                                                    <?php else: ?>
                                                        <span class="badge bg-light text-muted border">Menunggu Stempel</span>
                                                    <?php endif; ?>
                                                </td>
                                                <?php if ($canManage): ?>
                                                    <td class="text-center">
                                                        <form action="<?= base_url('sosialisasi/recipient/delete/' . $form['id'] . '/' . $r['id']) ?>" method="POST" class="d-inline" onsubmit="return confirm('Hapus peserta <?= esc($r['name'], 'js') ?>?');">
                                                            <?= csrf_field() ?>
                                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Peserta">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    </td>
                                                <?php endif; ?>
                                            </tr>
                                        <?php else: ?>
                                            <tr class="slot-empty-row">
                                                <td class="text-center"><?= $slot + 1 ?></td>
                                                <td colspan="<?= $canManage ? 5 : 4 ?>" class="fst-italic">Baris kosong &mdash; menunggu peserta login &amp; stempel</td>
                                            </tr>
                                        <?php endif; ?>
                                    <?php endfor; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- PILIH EMP ID & EMAIL SECTION HEAD OBJEK (KHUSUS ORIGINATOR, AKTIF JIKA >= 1 PESERTA SUDAH STEMPEL) -->
                    <?php if ($canManage): ?>
                    <div class="card-footer bg-light border-top">
                        <?php if (!$hasMinOneSigned): ?>
                            <div class="alert alert-warning mb-0 py-2 small">
                                <i class="fas fa-lock me-1"></i>
                                Pemilihan <strong>Section Head Objek Sosialisasi</strong> dan pengisian <strong>Segment 3 (Implementation Record)</strong> akan otomatis terbuka setelah <strong>minimal 1 peserta</strong> melakukan stempel sosialisasi di atas.
                            </div>
                        <?php else: ?>
                            <form action="<?= base_url('sosialisasi/notify-exec/' . $form['id']) ?>" method="POST" class="row g-2 align-items-end">
                                <?= csrf_field() ?>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold mb-1">Cari Nama / Empl. No Sec. Head Objek <span class="text-danger">*</span></label>
                                    <div class="emp-ac-wrap">
                                        <div class="input-group input-group-sm">
                                            <input type="text" name="exec_sec_head_empid" id="detail_exec_empid" class="form-control emp-email-lookup emp-ac-input" data-mode="target" data-target="#detail_exec_email" data-name-target="#detail_exec_name" autocomplete="off" required placeholder="Ketik Nama / Empl. No" value="<?= esc($form['exec_sec_head_empid'] ?? '') ?>">
                                            <button type="button" class="btn btn-outline-secondary btn-emp-email" data-target="#detail_exec_email" data-name-target="#detail_exec_name"><i class="fas fa-search"></i></button>
                                        </div>
                                        <div class="emp-ac-menu"></div>
                                    </div>
                                    <div class="small text-primary mt-1" id="detail_exec_name"></div>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label small fw-semibold mb-1">Email Notifikasi Sec. Head Objek (Saran Notif)</label>
                                    <input type="text" name="exec_sec_head_email" id="detail_exec_email" class="form-control form-control-sm" placeholder="email.sechead@company.com" value="<?= esc($form['exec_sec_head_email'] ?? '') ?>">
                                </div>
                                <div class="col-md-4">
                                    <button type="submit" class="btn btn-primary btn-sm w-100">
                                        <i class="fas fa-paper-plane me-1"></i> Tunjuk &amp; Kirim Notif Sec. Head Objek
                                    </button>
                                </div>
                                <?php if (!empty($form['exec_sec_head_empid'])): ?>
                                    <div class="col-12">
                                        <small class="text-success">
                                            <i class="fas fa-check-circle me-1"></i>
                                            Ditujukan ke akun Section Head Objek: <strong>Empl. ID <?= esc($form['exec_sec_head_empid']) ?></strong>
                                            <?php if (!empty($form['exec_notified_at'])): ?>
                                                &mdash; email terkirim pada <?= date('d M Y H:i', strtotime($form['exec_notified_at'])) ?> (<?= esc($form['exec_sec_head_email']) ?>)
                                            <?php endif; ?>.
                                        </small>
                                    </div>
                                <?php endif; ?>
                            </form>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ================================================================== -->
            <!-- TAB 2: KONFIRMASI SECTION HEAD OBJEK SOSIALISASI (EXECUTOR DOC)    -->
            <!-- ================================================================== -->
            <?php if ($canSeeSeg2): ?>
            <div class="tab-pane fade <?= $activeTab === 'seg2' ? 'show active' : '' ?>" id="pane-seg2" role="tabpanel">
                <?php if (!$hasMinOneSigned): ?>
                    <div class="alert alert-warning shadow-sm">
                        <i class="fas fa-lock me-1"></i>
                        <strong>Segment Terkunci:</strong> Minimal 1 peserta harus sudah mengisi &amp; stempel pada <strong>Segment 1 &amp; 2</strong> terlebih dahulu.
                    </div>
                <?php else: ?>
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-dark text-white fw-bold d-flex justify-content-between align-items-center">
                            <span>Konfirmasi Section Head Objek Sosialisasi (PROD / ENG / dll)</span>
                            <span class="badge bg-light text-dark">Confirmed section is executor document</span>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($form['exec_sec_head_empid'])): ?>
                                <div class="alert alert-light border py-2 small mb-3">
                                    <i class="fas fa-user-tie text-primary me-1"></i>
                                    Section Head Objek yang ditunjuk: <strong>Empl. ID <?= esc($form['exec_sec_head_empid']) ?></strong>
                                    <?php if (!empty($form['exec_sec_head_email'])): ?>
                                        (<?= esc($form['exec_sec_head_email']) ?>)
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 p-3 border rounded mb-3 bg-light-subtle">
                                <div>
                                    <div class="small text-muted">Date of Confirmation (Executor):</div>
                                    <div class="fw-bold"><?= !empty($form['exec_confirmed_date']) ? date('d F Y', strtotime($form['exec_confirmed_date'])) : '-' ?></div>
                                    <div class="small text-muted mt-1 fst-italic">Confirmed section is executor document</div>
                                    <?php if (count($recipients) > 20): ?>
                                        <div class="small text-primary mt-1"><i class="fas fa-copy me-1"></i> Stempel ini akan otomatis diterapkan juga pada Halaman 2+ saat Print/PDF.</div>
                                    <?php endif; ?>
                                </div>
                                <div class="text-center">
                                    <div class="small text-muted mb-1">Signature of confirmed section (Section Head)</div>
                                    <?php if ($execDone): ?>
                                        <div class="digital-stamp stamp-confirmed">
                                            <div class="stamp-title">CONFIRMED (EXECUTOR)</div>
                                            <div class="stamp-name"><?= esc($form['exec_confirmed_by_name']) ?></div>
                                            <div class="stamp-date"><?= date('d/m/Y H:i', strtotime($form['exec_confirmed_at'])) ?></div>
                                        </div>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Menunggu Konfirmasi Section Head Objek</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- TOMBOL SUBMIT HANYA MUNCUL DI AKUN SECTION HEAD OBJEK YANG DIPILIH (BUKAN DI AKUN ORIGINATOR) -->
                            <?php if (!empty($canSubmitExec)): ?>
                                <form action="<?= base_url('sosialisasi/confirm-exec/' . $form['id']) ?>" method="POST" class="row g-2 align-items-end border-top pt-3">
                                    <?= csrf_field() ?>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold mb-1">Date of Confirmation</label>
                                        <input type="date" name="exec_confirmed_date" class="form-control form-control-sm" value="<?= esc($form['exec_confirmed_date'] ?: date('Y-m-d')) ?>">
                                    </div>
                                    <div class="col-md-5">
                                        <button type="submit" class="btn btn-danger btn-sm w-100 fw-bold">
                                            <i class="fas fa-stamp me-1"></i> <?= $execDone ? 'Update Stempel Sec. Head Objek (Executor)' : 'Confirm &amp; Stempel Sec. Head Objek (Executor)' ?>
                                        </button>
                                    </div>
                                </form>
                            <?php else: ?>
                                <div class="small text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Mode View Only &mdash; Tombol <strong>Confirm &amp; Stempel</strong> hanya tampil saat login menggunakan akun Section Head Objek yang ditunjuk
                                    <?= !empty($form['exec_sec_head_empid']) ? '(<strong>Empl. ID ' . esc($form['exec_sec_head_empid']) . '</strong>)' : '(pilih Empl. No Section Head Objek di Tab Segment 1 &amp; 2)' ?>.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- ================================================================== -->
            <!-- TAB 3: SEGMENT 3 — III. IMPLEMENTATION RECORD & SEC.HEAD ORIGINATOR-->
            <!-- ================================================================== -->
            <?php if ($canSeeSeg3): ?>
            <div class="tab-pane fade <?= $activeTab === 'seg3' ? 'show active' : '' ?>" id="pane-seg3" role="tabpanel">
                <?php if (!$hasMinOneSigned): ?>
                    <div class="alert alert-warning shadow-sm">
                        <i class="fas fa-lock me-1"></i>
                        <strong>Segment 3 Terkunci:</strong> Minimal 1 peserta harus mengisi &amp; stempel di <strong>Segment 2</strong> terlebih dahulu sebelum Originator dapat mengisi <strong>III. Implementation Record</strong>.
                    </div>
                <?php else: ?>
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-dark text-white fw-bold d-flex justify-content-between align-items-center">
                            <span>Segment 3 &mdash; III. Implementation Record &amp; Section Head Originator</span>
                            <span class="badge bg-light text-dark">Confirmed section is originator document</span>
                        </div>
                        <div class="card-body">
                            <!-- Tampilan Tabel III. Implementation Record -->
                            <div class="mb-3">
                                <label class="small text-muted fw-semibold mb-1">III. Implementation Record (DATE | MODEL NAME | LOT NUMBER | REMARKS):</label>
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered align-middle mb-0">
                                        <thead class="table-light text-center">
                                            <tr>
                                                <th style="width: 120px;">DATE</th>
                                                <th>MODEL NAME</th>
                                                <th>LOT NUMBER</th>
                                                <th>REMARKS</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($implRows)): ?>
                                                <tr>
                                                    <td colspan="4" class="text-center text-muted fst-italic py-2">Belum diisi oleh Originator.</td>
                                                </tr>
                                            <?php else: ?>
                                                <?php foreach ($implRows as $ir): ?>
                                                    <tr>
                                                        <td class="text-center"><?= !empty($ir['date']) ? date('d/m/Y', strtotime($ir['date'])) : '-' ?></td>
                                                        <td><?= esc($ir['model_name'] ?? '') ?></td>
                                                        <td><?= esc($ir['lot_number'] ?? '') ?></td>
                                                        <td><?= esc($ir['remarks'] ?? '') ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- FORM ORIGINATOR: HANYA PENGISIAN SEGMENT 3 + PILIH EMP ID & EMAIL SEC. HEAD ORIGINATOR -->
                            <?php if ($canManage): ?>
                                <?php
                                    $editImplRows = !empty($implRows) ? $implRows : [
                                        ['date' => date('Y-m-d'), 'model_name' => '', 'lot_number' => '', 'remarks' => ''],
                                        ['date' => '', 'model_name' => '', 'lot_number' => '', 'remarks' => ''],
                                    ];
                                ?>
                                <form action="<?= base_url('sosialisasi/save-impl/' . $form['id']) ?>" method="POST" class="p-3 border rounded bg-light-subtle mb-4">
                                    <?= csrf_field() ?>
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div class="fw-bold small text-primary"><i class="fas fa-pen-alt me-1"></i> Input Segment 3 oleh Originator &amp; Pilih Section Head Originator</div>
                                        <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" id="btnAddImplRow"><i class="fas fa-plus"></i> Tambah Baris</button>
                                    </div>
                                    <div class="table-responsive mb-2">
                                        <table class="table table-sm table-bordered align-middle mb-0" id="implEditTable">
                                            <thead class="table-light text-center small">
                                                <tr>
                                                    <th style="width: 145px;">DATE</th>
                                                    <th>MODEL NAME</th>
                                                    <th>LOT NUMBER</th>
                                                    <th>REMARKS</th>
                                                    <th style="width: 38px;"></th>
                                                </tr>
                                            </thead>
                                            <tbody id="implEditBody">
                                                <?php foreach ($editImplRows as $er): ?>
                                                    <tr>
                                                        <td><input type="date" name="impl_date[]" class="form-control form-control-sm" value="<?= esc($er['date'] ?? '') ?>"></td>
                                                        <td><input type="text" name="impl_model_name[]" class="form-control form-control-sm" placeholder="Model Name" value="<?= esc($er['model_name'] ?? '') ?>"></td>
                                                        <td><input type="text" name="impl_lot_number[]" class="form-control form-control-sm" placeholder="Lot Number" value="<?= esc($er['lot_number'] ?? '') ?>"></td>
                                                        <td><input type="text" name="impl_remarks[]" class="form-control form-control-sm" placeholder="Remarks" value="<?= esc($er['remarks'] ?? '') ?>"></td>
                                                        <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger py-0 px-1 btn-del-impl"><i class="fas fa-times"></i></button></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="row g-2 align-items-end">
                                        <div class="col-md-3">
                                            <label class="form-label small fw-semibold mb-1">Cari Nama / Empl. No Sec. Head Orig. <span class="text-danger">*</span></label>
                                            <div class="emp-ac-wrap">
                                                <div class="input-group input-group-sm">
                                                    <input type="text" name="orig_sec_head_empid" id="detail_orig_empid" class="form-control emp-email-lookup emp-ac-input" data-mode="target" data-target="#detail_orig_email" data-name-target="#detail_orig_name" autocomplete="off" required placeholder="Ketik Nama / Empl. No" value="<?= esc($form['orig_sec_head_empid'] ?? '') ?>">
                                                    <button type="button" class="btn btn-outline-secondary btn-emp-email" data-target="#detail_orig_email" data-name-target="#detail_orig_name"><i class="fas fa-search"></i></button>
                                                </div>
                                                <div class="emp-ac-menu"></div>
                                            </div>
                                            <div class="small text-primary mt-1" id="detail_orig_name"></div>
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label small fw-semibold mb-1">Email Notifikasi Sec. Head Originator (Saran Notif)</label>
                                            <input type="text" name="orig_sec_head_email" id="detail_orig_email" class="form-control form-control-sm" placeholder="email.orighead@company.com" value="<?= esc($form['orig_sec_head_email'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <button type="submit" class="btn btn-primary btn-sm w-100">
                                                <i class="fas fa-paper-plane me-1"></i> Simpan &amp; Kirim Email Sec. Head Orig.
                                            </button>
                                        </div>
                                    </div>
                                    <?php if (!empty($form['orig_sec_head_empid'])): ?>
                                        <div class="small text-success mt-2">
                                            <i class="fas fa-check-circle me-1"></i>
                                            Ditujukan ke akun Section Head Originator: <strong>Empl. ID <?= esc($form['orig_sec_head_empid']) ?></strong>
                                            <?php if (!empty($form['orig_notified_at'])): ?>
                                                &mdash; email terkirim pada <?= date('d M Y H:i', strtotime($form['orig_notified_at'])) ?> (<?= esc($form['orig_sec_head_email']) ?>)
                                            <?php endif; ?>.
                                        </div>
                                    <?php endif; ?>
                                </form>
                            <?php endif; ?>

                            <!-- Status Konfirmasi Section Head Originator (Read-Only untuk Originator) -->
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 p-3 border rounded mb-3">
                                <div>
                                    <div class="small text-muted">Date of Confirmation (Originator):</div>
                                    <div class="fw-bold"><?= !empty($form['confirmed_date']) ? date('d F Y', strtotime($form['confirmed_date'])) : '-' ?></div>
                                    <div class="small text-muted mt-1 fst-italic">Confirmed section is originator document</div>
                                    <?php if (!empty($form['orig_sec_head_empid'])): ?>
                                        <div class="small text-primary mt-1">Ditujukan kepada: <strong>Empl. ID <?= esc($form['orig_sec_head_empid']) ?></strong></div>
                                    <?php endif; ?>
                                </div>
                                <div class="text-center">
                                    <div class="small text-muted mb-1">Signature of confirmed section (Section Head)</div>
                                    <?php if ($origDone): ?>
                                        <div class="digital-stamp stamp-confirmed">
                                            <div class="stamp-title">CONFIRMED (ORIGINATOR)</div>
                                            <div class="stamp-name"><?= esc($form['confirmed_by_name']) ?></div>
                                            <div class="stamp-date"><?= date('d/m/Y H:i', strtotime($form['confirmed_at'])) ?></div>
                                        </div>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Menunggu Konfirmasi Sec. Head Originator</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- TOMBOL APPROVE / SIGN HANYA MUNCUL DI AKUN SECTION HEAD ORIGINATOR YANG DIPILIH (BUKAN DI AKUN ORIGINATOR) -->
                            <?php if (!empty($canSubmitOrig)): ?>
                                <form action="<?= base_url('sosialisasi/confirm/' . $form['id']) ?>" method="POST" class="border-top pt-3">
                                    <?= csrf_field() ?>
                                    <div class="fw-bold small text-danger mb-2">
                                        <i class="fas fa-stamp me-1"></i> Konfirmasi Section Head Originator (Otomatis Kirim Email ke Segment 4 QA/QC)
                                    </div>
                                    <div class="row g-2 align-items-end">
                                        <div class="col-md-3">
                                            <label class="form-label small fw-semibold mb-1">Date of Confirmation</label>
                                            <input type="date" name="confirmed_date" class="form-control form-control-sm" value="<?= esc($form['confirmed_date'] ?: date('Y-m-d')) ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label small fw-semibold mb-1">Tambah User QA/QC (Bisa Pilih Lebih dari 1)</label>
                                            <div class="emp-ac-wrap">
                                                <div class="input-group input-group-sm">
                                                    <input type="text" id="qaMultiSearch" class="form-control emp-ac-input" data-mode="qa-multi" autocomplete="off" placeholder="Ketik Nama / Empl. No lalu pilih">
                                                    <span class="input-group-text"><i class="fas fa-user-plus"></i></span>
                                                </div>
                                                <div class="emp-ac-menu"></div>
                                            </div>
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label small fw-semibold mb-1">Daftar Email QA/QC (kosongkan = kirim semua QA/QC)</label>
                                            <input type="hidden" name="qa_empids" id="detail_qa_empids" value="<?= esc($form['qa_empids'] ?? '') ?>">
                                            <input type="text" name="qa_email" id="detail_qa_email" class="form-control form-control-sm" placeholder="Otomatis terisi dari pilihan QA/QC di samping" value="<?= esc($form['qa_email'] ?? '') ?>">
                                        </div>
                                        <div class="col-12 mt-1">
                                            <div id="qaSelectedChips" class="d-flex flex-wrap gap-1">
                                                <?php if (!empty($qaEmpIdsList)): ?>
                                                    <?php foreach ($qaEmpIdsList as $qId): ?>
                                                        <span class="badge bg-primary d-inline-flex align-items-center gap-1 py-1 px-2 qa-chip" data-empid="<?= esc($qId) ?>" data-email="">
                                                            <span>Empl. ID <?= esc($qId) ?></span>
                                                            <button type="button" class="btn-close btn-close-white btn-remove-qa-chip" style="font-size: 0.55rem;" aria-label="Hapus"></button>
                                                        </span>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </div>
                                            <small class="text-muted">Semua user QA/QC yang dipilih akan menerima email &amp; dapat mengakses Segment 4, namun <strong>hanya 1 user pertama yang submit</strong> yang divalidasi.</small>
                                        </div>
                                        <div class="col-12 mt-2">
                                            <button type="submit" class="btn btn-danger btn-sm w-100 fw-bold">
                                                <i class="fas fa-stamp me-1"></i> <?= $origDone ? 'Update Stempel Sec. Head Originator &amp; Kirim Email QA/QC' : 'Approve &amp; Stempel Sec. Head Originator (Otomatis Email QA/QC)' ?>
                                            </button>
                                        </div>
                                    </div>
                                    <?php if (!empty($form['qa_notified_at'])): ?>
                                        <div class="small text-success mt-2"><i class="fas fa-check-circle me-1"></i> Email otomatis ke QA/QC telah dikirim pada <?= date('d M Y H:i', strtotime($form['qa_notified_at'])) ?> ke <strong><?= esc($form['qa_email']) ?></strong>.</div>
                                    <?php endif; ?>
                                </form>
                            <?php else: ?>
                                <div class="small text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Tombol <strong>Approve &amp; Stempel Section Head Originator</strong> hanya akan muncul saat login di akun Section Head yang dipilih di atas.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- ================================================================== -->
            <!-- TAB 4: SEGMENT 4 — IV. RETURN TO DOCUMENT CONTROL (QA/QC)          -->
            <!-- ================================================================== -->
            <?php if ($canSeeSeg4): ?>
            <div class="tab-pane fade <?= $activeTab === 'seg4' ? 'show active' : '' ?>" id="pane-seg4" role="tabpanel">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-secondary text-white fw-bold">
                        Segment 4 &mdash; IV. Return to Document Control Section (Member QA/QC)
                    </div>
                    <div class="card-body">
                        <?php if (!empty($qaEmpIdsList)): ?>
                            <div class="alert alert-light border py-2 small mb-3">
                                <i class="fas fa-users text-primary me-1"></i>
                                User QA/QC yang ditunjuk:
                                <?php foreach ($qaEmpIdsList as $qId): ?>
                                    <span class="badge bg-primary me-1">Empl. ID <?= esc($qId) ?></span>
                                <?php endforeach; ?>
                                <span class="text-muted">(hanya 1 validasi pertama yang diterima)</span>
                            </div>
                        <?php endif; ?>

                        <div class="text-center p-4 border rounded mb-3 bg-light-subtle">
                            <div class="small text-muted mb-1">Tanggal / Bulan / Tahun Pengembalian ke Document Control:</div>
                            <h4 class="fw-bold mb-3">
                                <?= !empty($form['return_doc_control_date']) ? date('d F Y', strtotime($form['return_doc_control_date'])) : '-' ?>
                            </h4>
                            <?php if ($qaDone): ?>
                                <div class="digital-stamp stamp-returned">
                                    <div class="stamp-title">RETURNED / QA-QC</div>
                                    <div class="stamp-name"><?= esc($form['return_doc_control_by_name']) ?></div>
                                    <div class="stamp-date"><?= date('d/m/Y H:i', strtotime($form['return_doc_control_at'])) ?></div>
                                </div>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark">Menunggu Validasi Tanggal / Bulan / Tahun oleh Member QA/QC</span>
                            <?php endif; ?>
                        </div>

                        <?php if ($qaDone): ?>
                            <div class="alert alert-success text-center small mb-0">
                                <i class="fas fa-lock me-1"></i>
                                <strong>Sudah Divalidasi &amp; Terkunci:</strong> Segment 4 telah divalidasi oleh <strong><?= esc($form['return_doc_control_by_name']) ?></strong>
                                pada <?= date('d M Y H:i', strtotime($form['return_doc_control_at'])) ?>. Hanya 1 data validasi yang diizinkan.
                            </div>
                        <?php elseif (!empty($canSubmitQa)): ?>
                            <form action="<?= base_url('sosialisasi/return-doc/' . $form['id']) ?>" method="POST" class="row g-2 align-items-end justify-content-center border-top pt-3">
                                <?= csrf_field() ?>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold mb-1">Tanggal / Bulan / Tahun (Return to Document Control)</label>
                                    <input type="date" name="return_doc_control_date" class="form-control form-control-sm" value="<?= esc($form['return_doc_control_date'] ?: date('Y-m-d')) ?>">
                                </div>
                                <div class="col-md-4">
                                    <button type="submit" class="btn btn-success btn-sm w-100 fw-bold">
                                        <i class="fas fa-check-double me-1"></i> Validasi Return &amp; Stempel QA/QC
                                    </button>
                                </div>
                            </form>
                        <?php else: ?>
                            <div class="small text-muted text-center">
                                <i class="fas fa-lock me-1"></i> Pengisian Segment 4 (Bagian IV) khusus user QA/QC yang ditunjuk.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>

    <?php if ($hasMaterial): ?>
    <!-- MODAL BACA NOTE SOSIALISASI -->
    <div class="modal fade" id="modalSocializationNote" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold">
                        <i class="fas fa-sticky-note me-2"></i>Note / Ringkasan Materi Sosialisasi &mdash; <?= esc($form['document_no']) ?>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="p-3 bg-light border rounded" style="white-space: pre-wrap; font-size: 0.95rem; line-height: 1.6;"><?= esc($socializationNote) ?></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-success" data-bs-dismiss="modal">
                        <i class="fas fa-check me-1"></i> Saya Sudah Membaca Note Ini
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL PREVIEW DOKUMEN (PDF / GAMBAR) -->
    <div class="modal fade" id="modalAttachmentPreview" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold text-truncate" id="previewModalTitle">Preview Dokumen</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-2 bg-light text-center" id="previewModalBody" style="min-height: 70vh;">
                </div>
                <div class="modal-footer d-flex justify-content-between">
                    <div class="d-flex gap-2">
                        <a href="#" target="_blank" class="btn btn-outline-primary btn-sm" id="previewModalNewTab">
                            <i class="fas fa-external-link-alt me-1"></i> Buka di Tab Baru
                        </a>
                        <a href="#" class="btn btn-outline-secondary btn-sm" id="previewModalDownload">
                            <i class="fas fa-download me-1"></i> Download
                        </a>
                    </div>
                    <button type="button" class="btn btn-success btn-sm" data-bs-dismiss="modal">
                        <i class="fas fa-check me-1"></i> Selesai Membaca
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</main>

<script src="<?= base_url('assets/js/jquery-3.7.1.min.js') ?>"></script>
<script>
    $(function () {
        function reindexManualRows() {
            $('#manualRecBody .manual-rec-row').each(function (i) {
                $(this).find('input[type="hidden"]').attr('name', 'is_signeds[' + i + ']');
                $(this).find('.mrec-signed').attr('name', 'is_signeds[' + i + ']').attr('id', 'mrecSigned' + i);
                $(this).find('.form-check-label').attr('for', 'mrecSigned' + i);
            });
        }

        function appendManualRecRow() {
            var idx = $('#manualRecBody .manual-rec-row').length;
            var html = `
                <div class="row g-2 align-items-end mb-2 manual-rec-row">
                    <div class="col-md-3">
                        <div class="emp-ac-wrap">
                            <div class="input-group input-group-sm">
                                <input type="text" name="emp_nos[]" class="form-control emp-ac-input mrec-emp" data-mode="participant-row" autocomplete="off" required placeholder="Ketik Nama / Empl. No">
                                <button type="button" class="btn btn-outline-secondary btn-lookup-mrec"><i class="fas fa-search"></i></button>
                            </div>
                            <div class="emp-ac-menu"></div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="emp-ac-wrap">
                            <input type="text" name="names[]" class="form-control form-control-sm emp-ac-input mrec-name" data-mode="participant-row" autocomplete="off" required placeholder="Ketik Nama (mis: ro)">
                            <div class="emp-ac-menu"></div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <input type="text" name="wgs[]" class="form-control form-control-sm mrec-wg" placeholder="Working Group">
                    </div>
                    <div class="col-md-2">
                        <div class="form-check mb-1">
                            <input type="hidden" name="is_signeds[${idx}]" value="0">
                            <input class="form-check-input mrec-signed" type="checkbox" name="is_signeds[${idx}]" value="1" id="mrecSigned${idx}">
                            <label class="form-check-label small" for="mrecSigned${idx}">Langsung Stempel</label>
                        </div>
                    </div>
                    <div class="col-md-1 text-end">
                        <button type="button" class="btn btn-sm btn-outline-danger btn-del-mrec" title="Hapus Baris"><i class="fas fa-trash"></i></button>
                    </div>
                </div>`;
            $('#manualRecBody').append(html);
            reindexManualRows();
        }

        // Klik "Tambah Peserta Manual": jika panel masih tertutup -> buka; jika sudah terbuka -> tambah baris baru tanpa menghilangkan data sebelumnya!
        $('#btnOpenOrAddManualRec').on('click', function () {
            if ($('#manualRecPanel').is(':visible')) {
                appendManualRecRow();
            } else {
                $('#manualRecPanel').slideDown(150);
            }
        });

        $('#btnAddManualRow').on('click', function () {
            appendManualRecRow();
        });

        $('#btnCloseManualPanel').on('click', function () {
            $('#manualRecPanel').slideUp(150);
        });

        $(document).on('click', '.btn-del-mrec', function () {
            if ($('#manualRecBody .manual-rec-row').length > 1) {
                $(this).closest('.manual-rec-row').remove();
                reindexManualRows();
            } else {
                $(this).closest('.manual-rec-row').find('input[type="text"]').val('');
                $(this).closest('.manual-rec-row').find('input[type="checkbox"]').prop('checked', false);
            }
        });

        function lookupManualRow($row) {
            var empid = $.trim($row.find('.mrec-emp').val());
            if (!empid) return;
            $.getJSON('<?= base_url('sosialisasi/lookup-emp') ?>', { empid: empid }, function (res) {
                if (res && res.found) {
                    $row.find('.mrec-name').val(res.name);
                    if (res.wg) {
                        $row.find('.mrec-wg').val(res.wg);
                    }
                }
            });
        }
        $(document).on('click', '.btn-lookup-mrec', function () {
            lookupManualRow($(this).closest('.manual-rec-row'));
        });
        $(document).on('blur', '.mrec-emp', function () {
            var $row = $(this).closest('.manual-rec-row');
            if ($.trim($row.find('.mrec-name').val()) === '') {
                lookupManualRow($row);
            }
        });

        function lookupTargetEmail($btn) {
            var target     = $btn.data('target');
            var nameTarget = $btn.data('name-target');
            var empid      = $.trim($btn.closest('.input-group').find('.emp-email-lookup').val());
            if (!empid) return;
            $.getJSON('<?= base_url('sosialisasi/lookup-emp') ?>', { empid: empid }, function (res) {
                if (res && res.found) {
                    if (nameTarget) {
                        $(nameTarget).text('Terdeteksi: ' + res.name);
                    }
                    if (res.email) {
                        $(target).val(res.email);
                    } else {
                        alert('Karyawan ' + res.name + ' ditemukan, namun alamat email belum terdaftar di database. Silakan ketik email secara manual.');
                    }
                } else {
                    if (nameTarget) {
                        $(nameTarget).text('');
                    }
                    alert('Empl. No tidak ditemukan.');
                }
            });
        }

        $('.btn-emp-email').on('click', function () {
            lookupTargetEmail($(this));
        });

        // Live Autocomplete / Suggestion saat user mengetik Nama (mis: 'ro') atau Empl. No
        var acTimer = null;
        $(document).on('input', '.emp-ac-input', function () {
            var $input = $(this);
            var $wrap  = $input.closest('.emp-ac-wrap');
            var $menu  = $wrap.find('.emp-ac-menu');
            var q      = $.trim($input.val());

            clearTimeout(acTimer);
            if (q.length < 2) {
                $menu.hide().empty();
                return;
            }

            acTimer = setTimeout(function () {
                $.getJSON('<?= base_url('sosialisasi/search-emp') ?>', { q: q }, function (rows) {
                    $menu.empty();
                    if (!rows || !rows.length) {
                        $menu.html('<div class="emp-ac-item text-muted">Tidak ada karyawan cocok.</div>').show();
                        return;
                    }
                    rows.forEach(function (item) {
                        var $el = $('<div class="emp-ac-item"></div>');
                        $el.append($('<div class="emp-ac-name"></div>').text(item.name + ' (' + item.empid + ')'));
                        var metaParts = [];
                        if (item.wg) metaParts.push(item.wg);
                        if (item.email) metaParts.push(item.email);
                        if (metaParts.length) {
                            $el.append($('<div class="emp-ac-meta"></div>').text(metaParts.join(' • ')));
                        }
                        $el.data('emp', item);
                        $menu.append($el);
                    });
                    $menu.show();
                });
            }, 220);
        });

        $(document).on('mousedown', '.emp-ac-item', function (e) {
            var emp = $(this).data('emp');
            if (!emp) return;
            e.preventDefault();

            var $wrap  = $(this).closest('.emp-ac-wrap');
            var $input = $wrap.find('.emp-ac-input');
            var mode   = $input.data('mode');

            if (mode === 'participant-row') {
                var $row = $input.closest('.manual-rec-row');
                $row.find('.mrec-emp').val(emp.empid);
                $row.find('.mrec-name').val(emp.name);
                if (emp.wg) {
                    $row.find('.mrec-wg').val(emp.wg);
                }
            } else if (mode === 'qa-multi') {
                // Tambah chip user QA/QC tanpa menimpa pilihan sebelumnya
                var exists = false;
                $('#qaSelectedChips .qa-chip').each(function () {
                    if (String($(this).data('empid')).toLowerCase() === String(emp.empid).toLowerCase()) {
                        exists = true;
                    }
                });
                if (!exists) {
                    var labelTxt = emp.name + ' (' + emp.empid + ')' + (emp.email ? ' • ' + emp.email : '');
                    var $chip = $('<span class="badge bg-primary d-inline-flex align-items-center gap-1 py-1 px-2 qa-chip"></span>')
                        .attr('data-empid', emp.empid)
                        .attr('data-email', emp.email || '');
                    $chip.append($('<span></span>').text(labelTxt));
                    $chip.append('<button type="button" class="btn-close btn-close-white btn-remove-qa-chip" style="font-size: 0.55rem;" aria-label="Hapus"></button>');
                    $('#qaSelectedChips').append($chip);
                    syncQaMultiFields(emp.email || '', true);
                }
                $input.val('');
            } else if (mode === 'target') {
                $input.val(emp.empid);
                var emailTarget = $input.data('target');
                var nameTarget  = $input.data('name-target');
                if (nameTarget) {
                    $(nameTarget).text('Terpilih: ' + emp.name + ' (' + emp.empid + ')');
                }
                if (emailTarget) {
                    $(emailTarget).val(emp.email || '');
                }
            }

            $('.emp-ac-menu').hide().empty();
        });

        $(document).on('click', function (e) {
            if (!$(e.target).closest('.emp-ac-wrap').length) {
                $('.emp-ac-menu').hide();
            }
        });

        function syncQaMultiFields(changedEmail, isAdd) {
            var empIds = [];
            $('#qaSelectedChips .qa-chip').each(function () {
                var eid = $.trim(String($(this).data('empid') || ''));
                if (eid) empIds.push(eid);
            });
            $('#detail_qa_empids').val(empIds.join(','));

            var curEmails = $.trim($('#detail_qa_email').val())
                .split(/[,;\s]+/)
                .map(function (s) { return $.trim(s).toLowerCase(); })
                .filter(function (s) { return s.length > 0; });

            var targetEm = $.trim(String(changedEmail || '')).toLowerCase();
            if (isAdd && targetEm) {
                if (curEmails.indexOf(targetEm) === -1) {
                    curEmails.push(targetEm);
                }
            } else if (!isAdd && targetEm) {
                curEmails = curEmails.filter(function (s) { return s !== targetEm; });
            }
            $('#detail_qa_email').val(curEmails.join(', '));
        }

        $(document).on('click', '.btn-remove-qa-chip', function () {
            var $chip = $(this).closest('.qa-chip');
            var em    = $chip.data('email') || '';
            $chip.remove();
            syncQaMultiFields(em, false);
        });

        $('#btnAddImplRow').on('click', function () {
            $('#implEditBody').append(`
                <tr>
                    <td><input type="date" name="impl_date[]" class="form-control form-control-sm"></td>
                    <td><input type="text" name="impl_model_name[]" class="form-control form-control-sm" placeholder="Model Name"></td>
                    <td><input type="text" name="impl_lot_number[]" class="form-control form-control-sm" placeholder="Lot Number"></td>
                    <td><input type="text" name="impl_remarks[]" class="form-control form-control-sm" placeholder="Remarks"></td>
                    <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger py-0 px-1 btn-del-impl"><i class="fas fa-times"></i></button></td>
                </tr>`);
        });

        $(document).on('click', '.btn-del-impl', function () {
            if ($('#implEditBody tr').length > 1) {
                $(this).closest('tr').remove();
            } else {
                $(this).closest('tr').find('input').val('');
            }
        });

        // ==================== MATERI SOSIALISASI & PENGUNCIAN SIGN/APPROVE ====================
        var hasMaterial    = <?= $hasMaterial ? 'true' : 'false' ?>;
        var materialViewed = <?= $materialViewed ? 'true' : 'false' ?>;

        function refreshMaterialGates() {
            if (!hasMaterial) return;

            if (materialViewed) {
                $('#materialViewBadge')
                    .removeClass('bg-warning text-dark')
                    .addClass('bg-success text-white')
                    .html('<i class="fas fa-check-circle me-1"></i> Materi Sudah Dilihat');
                $('.material-lock-hint').hide();
                $('.material-ack-cb').prop('disabled', false);
            } else {
                $('.material-lock-hint').show();
                $('.material-ack-cb').prop('disabled', true);
            }

            $('.material-gated-btn').each(function () {
                var $btn    = $(this);
                var $form   = $btn.closest('form');
                var $cb     = $form.find('.material-ack-cb');
                var isReady = materialViewed && $cb.length > 0 && $cb.is(':checked');
                $btn.prop('disabled', !isReady);
                $form.find('.material-ack-box').toggleClass('ready', isReady);
            });

            var selfChecked = materialViewed && $('#matAckSelfSign').length > 0 && $('#matAckSelfSign').is(':checked');
            $('.material-ack-hidden').val(selfChecked ? '1' : '0');
            $('.material-gated-row-btn').prop('disabled', !selfChecked);
        }

        function markMaterialAsViewed() {
            if (!hasMaterial) return;
            materialViewed = true;
            refreshMaterialGates();

            $.post('<?= base_url('sosialisasi/mark-viewed/' . $form['id']) ?>', {
                '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
            });
        }

        $('#btnOpenNoteModal').on('click', function () {
            markMaterialAsViewed();
            if (window.bootstrap && bootstrap.Modal) {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalSocializationNote')).show();
            }
        });

        var currentPreviewBlobUrl = null;
        function revokePreviewBlob() {
            if (currentPreviewBlobUrl) {
                URL.revokeObjectURL(currentPreviewBlobUrl);
                currentPreviewBlobUrl = null;
            }
        }

        $(document).on('click', '.btn-preview-attachment', function () {
            var url    = $(this).data('url');
            var dlUrl  = $(this).data('download-url');
            var name   = $(this).data('name');
            var ext    = String($(this).data('ext') || '').toLowerCase();

            markMaterialAsViewed();
            revokePreviewBlob();

            $('#previewModalTitle').text(name || 'Preview Dokumen');
            $('#previewModalNewTab').attr('href', url);
            $('#previewModalDownload').attr('href', dlUrl);

            var $body = $('#previewModalBody').empty();
            if (window.bootstrap && bootstrap.Modal) {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAttachmentPreview')).show();
            }

            if (ext === 'pdf') {
                $body.html('<div class="p-5 text-center text-muted"><i class="fas fa-spinner fa-spin fa-2x mb-2"></i><div>Memuat preview PDF...</div></div>');
                fetch(url, { credentials: 'same-origin' })
                    .then(function (resp) {
                        if (!resp.ok) throw new Error('HTTP ' + resp.status);
                        return resp.blob();
                    })
                    .then(function (blob) {
                        revokePreviewBlob();
                        var pdfBlob = new Blob([blob], { type: 'application/pdf' });
                        currentPreviewBlobUrl = URL.createObjectURL(pdfBlob);
                        $('#previewModalBody').empty().append(
                            $('<iframe></iframe>')
                                .attr('src', currentPreviewBlobUrl)
                                .css({ width: '100%', height: '74vh', border: 'none', background: '#fff' })
                        );
                    })
                    .catch(function () {
                        var $fallback = $('<div class="p-4 text-center"></div>');
                        $fallback.append('<p class="mb-3 text-muted">Preview PDF tidak dapat dimuat langsung di modal.</p>');
                        $fallback.append($('<a target="_blank" class="btn btn-primary me-2"></a>').attr('href', url).html('<i class="fas fa-external-link-alt me-1"></i> Buka PDF di Tab Baru'));
                        $fallback.append($('<a class="btn btn-outline-secondary"></a>').attr('href', dlUrl).html('<i class="fas fa-download me-1"></i> Download PDF'));
                        $('#previewModalBody').empty().append($fallback);
                    });
            } else {
                $body.append(
                    $('<img>')
                        .attr('src', url)
                        .attr('alt', name)
                        .addClass('img-fluid rounded shadow-sm')
                        .css({ maxHeight: '74vh' })
                );
            }
        });

        $('#modalAttachmentPreview').on('hidden.bs.modal', function () {
            $('#previewModalBody').empty();
            revokePreviewBlob();
        });

        $(document).on('click', '.btn-download-attachment', function () {
            markMaterialAsViewed();
        });

        $(document).on('change', '.material-ack-cb', function () {
            refreshMaterialGates();
        });

        refreshMaterialGates();
    });
</script>
<?= $this->endSection(); ?>
