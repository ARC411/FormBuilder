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
        min-width: 165px;
        padding: 6px 12px;
    }
    .digital-stamp.stamp-confirmed .stamp-title {
        border-bottom-color: #b71c1c;
        font-size: 12px;
    }
    .digital-stamp.stamp-confirmed .stamp-name {
        font-size: 12px;
    }
    .digital-stamp.stamp-confirmed .stamp-date {
        font-size: 10px;
    }
    .digital-stamp.stamp-returned {
        border-color: #1b5e20;
        color: #1b5e20;
        background: rgba(27, 94, 32, 0.05);
        min-width: 165px;
        padding: 6px 12px;
    }
    .digital-stamp.stamp-returned .stamp-title {
        border-bottom-color: #1b5e20;
        font-size: 12px;
    }
</style>

<main>
    <?= $this->include('layout/navbar'); ?>

    <?php
        $status = strtoupper((string) ($form['status'] ?? 'OPEN'));
        $badgeCls = 'bg-warning text-dark';
        $statusLbl = 'OPEN';
        if ($status === 'CONFIRMED') {
            $badgeCls = 'bg-info text-dark';
            $statusLbl = 'CONFIRMED (Section Head)';
        } elseif ($status === 'RETURNED') {
            $badgeCls = 'bg-success';
            $statusLbl = 'RETURNED (Doc Control)';
        }

        $alreadySigned = ($currentUserRecipient && (int) $currentUserRecipient['is_signed'] === 1);
        $signedCount = 0;
        foreach ($recipients as $r) {
            if ((int) $r['is_signed'] === 1) {
                $signedCount++;
            }
        }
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

        <!-- Top Action Bar -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h4 class="m-0 fw-bold">
                    <i class="fas fa-file-signature text-primary me-2"></i><?= esc($form['document_no']) ?>
                    <span class="badge <?= $badgeCls ?> fs-6 ms-2"><?= $statusLbl ?></span>
                </h4>
                <small class="text-muted">PT. FOXCONN TECHNOLOGIES INDONESIA &mdash; Implementation Record of Document (EC-EG-001 Rev. 3)</small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= base_url('sosialisasi') ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-arrow-left me-1"></i> Daftar
                </a>
                <a href="<?= base_url('sosialisasi/print/' . $form['id']) ?>" target="_blank" class="btn btn-outline-dark btn-sm">
                    <i class="fas fa-print me-1"></i> Print EC-EG-001
                </a>
                <a href="<?= base_url('sosialisasi/pdf/' . $form['id']) ?>" target="_blank" class="btn btn-danger btn-sm">
                    <i class="fas fa-file-pdf me-1"></i> Export PDF
                </a>
                <?php if ($canManage): ?>
                    <a href="<?= base_url('sosialisasi/edit/' . $form['id']) ?>" class="btn btn-warning btn-sm">
                        <i class="fas fa-edit me-1"></i> Edit
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- SELF-SIGN STAMP CARD -->
        <div class="card border-0 shadow-sm mb-4 <?= $alreadySigned ? 'border-start border-4 border-success' : 'border-start border-4 border-primary' ?>">
            <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                <?php if ($alreadySigned): ?>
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
                <?php else: ?>
                    <div>
                        <h6 class="fw-bold text-primary mb-1"><i class="fas fa-stamp me-1"></i> Konfirmasi Penerimaan Sosialisasi (Stempel Digital)</h6>
                        <small class="text-muted">
                            Saya (<strong><?= esc($user['name']) ?></strong> / <?= esc($user['empid']) ?>) menyatakan telah menerima sosialisasi dan memahami isi dokumen ini.
                        </small>
                    </div>
                    <form action="<?= base_url('sosialisasi/sign/' . $form['id']) ?>" method="POST" class="d-flex flex-wrap align-items-center gap-2">
                        <?= csrf_field() ?>
                        <input type="text" name="wg" class="form-control form-control-sm" style="width: 180px;" placeholder="WG (Working Group)" value="<?= esc($currentUserRecipient['wg'] ?? $user['deptid']) ?>">
                        <button type="submit" class="btn btn-success btn-sm px-3">
                            <i class="fas fa-stamp me-1"></i> Terima &amp; Beri Stempel Sign
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- BAGIAN I & II -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-primary text-white fw-bold">
                I. Information about Document &amp; II. Method of Socialization
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <th style="width: 170px;">Document Type</th>
                                <td>:
                                    <?php foreach ($docTypeOptions as $opt): ?>
                                        <?php $isChecked = in_array($opt, $docTypesSelected, true); ?>
                                        <span class="me-2 <?= $isChecked ? 'fw-bold text-primary' : 'text-muted' ?>">
                                            <?= $isChecked ? '&#9745;' : '&#9744;' ?> <?= esc($opt) ?>
                                        </span>
                                    <?php endforeach; ?>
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
                                <th style="width: 175px;">Affected Document</th>
                                <td>:
                                    <?php foreach ($affectedDocOptions as $opt): ?>
                                        <?php $isChecked = in_array($opt, $affectedSelected, true); ?>
                                        <span class="me-2 d-inline-block <?= $isChecked ? 'fw-bold text-primary' : 'text-muted' ?>">
                                            <?= $isChecked ? '&#9745;' : '&#9744;' ?> <?= esc($opt) ?>
                                        </span>
                                    <?php endforeach; ?>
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
                            <?php if (!empty($form['model_name']) || !empty($form['lot_number']) || !empty($form['remarks'])): ?>
                                <tr>
                                    <th>Model / Lot</th>
                                    <td>: <?= esc($form['model_name'] ?: '-') ?> / <?= esc($form['lot_number'] ?: '-') ?></td>
                                </tr>
                                <tr>
                                    <th>Remarks</th>
                                    <td>: <?= esc($form['remarks'] ?: '-') ?></td>
                                </tr>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- TABEL RECIPIENTS -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <span class="fw-bold"><i class="fas fa-users text-primary me-1"></i> The below recipients has received socialization and understood the contents of document</span>
                    <span class="badge bg-primary ms-2"><?= $signedCount ?> / <?= count($recipients) ?> Stempel</span>
                </div>
                <?php if ($canManage): ?>
                    <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#collapseAddRecipient">
                        <i class="fas fa-user-plus me-1"></i> Tambah Peserta
                    </button>
                <?php endif; ?>
            </div>

            <?php if ($canManage): ?>
            <div class="collapse border-bottom bg-light-subtle" id="collapseAddRecipient">
                <div class="p-3">
                    <form action="<?= base_url('sosialisasi/recipient/add/' . $form['id']) ?>" method="POST" class="row g-2 align-items-end">
                        <?= csrf_field() ?>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold mb-1">Empl. No <span class="text-danger">*</span></label>
                            <div class="input-group input-group-sm">
                                <input type="text" name="emp_no" id="addEmpNo" class="form-control" required placeholder="Ketik Empl. No">
                                <button type="button" class="btn btn-outline-secondary" id="btnLookupAdd"><i class="fas fa-search"></i></button>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold mb-1">Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="addName" class="form-control form-control-sm" required placeholder="Nama Karyawan">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold mb-1">WG</label>
                            <input type="text" name="wg" id="addWg" class="form-control form-control-sm" placeholder="Working Group">
                        </div>
                        <div class="col-md-2">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_signed" value="1" id="addSigned">
                                <label class="form-check-label small" for="addSigned">Langsung Stempel</label>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary btn-sm w-100">
                                <i class="fas fa-plus me-1"></i> Simpan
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
                                    <th style="width: 110px;">Aksi</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recipients)): ?>
                                <tr>
                                    <td colspan="<?= $canManage ? 6 : 5 ?>" class="text-center text-muted py-4">
                                        Belum ada peserta sosialisasi. Karyawan yang login dapat langsung klik tombol <strong>Terima &amp; Beri Stempel Sign</strong> di atas.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recipients as $i => $r): ?>
                                    <?php
                                        $isRowSigned = ((int) $r['is_signed'] === 1);
                                        $canStampRow = (!$isRowSigned && ($canManage || strcasecmp((string) $r['emp_no'], $user['empid']) === 0));
                                    ?>
                                    <tr>
                                        <td class="text-center"><?= $i + 1 ?></td>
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
                                                <form action="<?= base_url('sosialisasi/recipient/stamp/' . $form['id'] . '/' . $r['id']) ?>" method="POST" class="d-inline">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="btn btn-sm btn-outline-success">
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
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- BAGIAN III & IV -->
        <div class="row g-4">
            <!-- BAGIAN III: IMPLEMENTATION RECORD & SECTION HEAD CONFIRMATION -->
            <div class="col-lg-7">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-dark text-white fw-bold">
                        III. Implementation Record &amp; Konfirmasi Section Head
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="small text-muted fw-semibold">Implementation Record:</label>
                            <div class="p-3 bg-light rounded border" style="min-height: 70px;">
                                <?= !empty($form['implementation_record']) ? nl2br(esc($form['implementation_record'])) : '<span class="text-muted fst-italic">Belum ada catatan implementasi.</span>' ?>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 p-3 border rounded mb-3">
                            <div>
                                <div class="small text-muted">Date of Confirmation:</div>
                                <div class="fw-bold"><?= !empty($form['confirmed_date']) ? date('d F Y', strtotime($form['confirmed_date'])) : '-' ?></div>
                                <div class="small text-muted mt-1">Confirmed section is executor document</div>
                            </div>
                            <div class="text-center">
                                <div class="small text-muted mb-1">Signature of confirmed section (Section Head)</div>
                                <?php if (!empty($form['confirmed_at'])): ?>
                                    <div class="digital-stamp stamp-confirmed">
                                        <div class="stamp-title">CONFIRMED</div>
                                        <div class="stamp-name"><?= esc($form['confirmed_by_name']) ?></div>
                                        <div class="stamp-date"><?= date('d/m/Y H:i', strtotime($form['confirmed_at'])) ?></div>
                                    </div>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Belum Dikonfirmasi</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if ($user['can_confirm_sec_head']): ?>
                            <form action="<?= base_url('sosialisasi/confirm/' . $form['id']) ?>" method="POST" class="border-top pt-3">
                                <?= csrf_field() ?>
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Catatan Implementation Record</label>
                                    <textarea name="implementation_record" rows="2" class="form-control form-control-sm" placeholder="Isi / perbarui catatan implementasi..."><?= esc($form['implementation_record'] ?? '') ?></textarea>
                                </div>
                                <div class="row g-2 align-items-end">
                                    <div class="col-sm-6">
                                        <label class="form-label small fw-semibold">Date of Confirmation</label>
                                        <input type="date" name="confirmed_date" class="form-control form-control-sm" value="<?= esc($form['confirmed_date'] ?: date('Y-m-d')) ?>">
                                    </div>
                                    <div class="col-sm-6">
                                        <button type="submit" class="btn btn-danger btn-sm w-100">
                                            <i class="fas fa-stamp me-1"></i> <?= !empty($form['confirmed_at']) ? 'Update Konfirmasi Section Head' : 'Confirm &amp; Stempel Section Head' ?>
                                        </button>
                                    </div>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- BAGIAN IV: RETURN TO DOCUMENT CONTROL -->
            <div class="col-lg-5">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-secondary text-white fw-bold">
                        IV. Return to Document Control Section
                    </div>
                    <div class="card-body d-flex flex-column justify-content-between">
                        <div class="text-center p-3 border rounded mb-3">
                            <div class="small text-muted mb-1">Tanggal Pengembalian ke Document Control:</div>
                            <h5 class="fw-bold mb-3">
                                <?= !empty($form['return_doc_control_date']) ? date('d F Y', strtotime($form['return_doc_control_date'])) : '-' ?>
                            </h5>
                            <?php if (!empty($form['return_doc_control_at'])): ?>
                                <div class="digital-stamp stamp-returned">
                                    <div class="stamp-title">RETURNED / DOC CONTROL</div>
                                    <div class="stamp-name"><?= esc($form['return_doc_control_by_name']) ?></div>
                                    <div class="stamp-date"><?= date('d/m/Y H:i', strtotime($form['return_doc_control_at'])) ?></div>
                                </div>
                            <?php else: ?>
                                <span class="badge bg-light text-muted border">Belum Dikembalikan ke Document Control</span>
                            <?php endif; ?>
                        </div>

                        <?php if ($user['is_admin']): ?>
                            <form action="<?= base_url('sosialisasi/return-doc/' . $form['id']) ?>" method="POST" class="border-top pt-3">
                                <?= csrf_field() ?>
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Return Date (Document Control)</label>
                                    <input type="date" name="return_doc_control_date" class="form-control form-control-sm" value="<?= esc($form['return_doc_control_date'] ?: date('Y-m-d')) ?>">
                                </div>
                                <button type="submit" class="btn btn-success btn-sm w-100">
                                    <i class="fas fa-check-double me-1"></i> <?= !empty($form['return_doc_control_at']) ? 'Update Return Date' : 'Catat Return &amp; Stempel Doc Control' ?>
                                </button>
                            </form>
                        <?php else: ?>
                            <div class="small text-muted text-center">
                                <i class="fas fa-lock me-1"></i> Pengisian Bagian IV khusus Admin / Document Control Section.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script src="<?= base_url('assets/js/jquery-3.7.1.min.js') ?>"></script>
<script>
    $(function () {
        function lookupAddEmp() {
            var empid = $.trim($('#addEmpNo').val());
            if (!empid) return;
            $.getJSON('<?= base_url('sosialisasi/lookup-emp') ?>', { empid: empid }, function (res) {
                if (res && res.found) {
                    $('#addName').val(res.name);
                    if (res.wg) {
                        $('#addWg').val(res.wg);
                    }
                }
            });
        }
        $('#btnLookupAdd').on('click', lookupAddEmp);
        $('#addEmpNo').on('blur', function () {
            if ($.trim($('#addName').val()) === '') {
                lookupAddEmp();
            }
        });
    });
</script>
<?= $this->endSection(); ?>
