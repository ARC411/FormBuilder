<?= $this->extend('layout/templ-home'); ?>

<?= $this->section('content'); ?>
<style>
    .mini-steps {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
    }
    .mini-dot {
        width: 22px;
        height: 22px;
        border-radius: 50%;
        font-size: 10px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #e9ecef;
        color: #6c757d;
    }
    .mini-dot.done {
        background: #198754;
        color: #fff;
    }
    .mini-dot.active {
        background: #0d6efd;
        color: #fff;
        box-shadow: 0 0 0 2px rgba(13, 110, 253, 0.25);
    }
</style>

<main>
    <?= $this->include('layout/navbar'); ?>

    <div class="container-fluid px-4 pb-5">
        <!-- Switcher Tabs -->
        <ul class="nav nav-pills mb-3">
            <li class="nav-item">
                <a class="nav-link" href="<?= base_url('sosialisasi') ?>">
                    <i class="fas fa-list me-1"></i> Semua Form Sosialisasi
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="<?= base_url('sosialisasi/my-forms') ?>">
                    <i class="fas fa-user-check me-1"></i> Monitoring Form Saya (Originator)
                </a>
            </li>
        </ul>

        <!-- KPI Summary Cards -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="small text-muted">Total Form Saya</div>
                        <h3 class="fw-bold text-dark mb-0"><?= (int) $stats['total'] ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm h-100 border-start border-4 border-warning">
                    <div class="card-body">
                        <div class="small text-muted">Perlu Aksi Anda</div>
                        <h3 class="fw-bold text-warning mb-0"><?= (int) $stats['need_my_action'] ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm h-100 border-start border-4 border-primary">
                    <div class="card-body">
                        <div class="small text-muted">Sedang Berjalan</div>
                        <h3 class="fw-bold text-primary mb-0"><?= (int) $stats['in_progress'] ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm h-100 border-start border-4 border-success">
                    <div class="card-body">
                        <div class="small text-muted">Selesai (QA/QC Returned)</div>
                        <h3 class="fw-bold text-success mb-0"><?= (int) $stats['completed'] ?></h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom">
                <div>
                    <h4 class="m-0 fw-bold text-dark">
                        <i class="fas fa-tasks text-primary me-2"></i>Monitoring Form Sosialisasi Saya
                    </h4>
                    <small class="text-muted">Originator: <strong><?= esc($user['name']) ?></strong> (Empl. ID: <?= esc($user['empid']) ?>) &mdash; Pantau progres setiap tahap 1 s/d 6</small>
                </div>
                <a href="<?= base_url('sosialisasi/create') ?>" class="btn btn-primary">
                    <i class="fas fa-plus me-1"></i> Buat Form Baru
                </a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle" id="table-my-forms" style="width:100%">
                        <thead class="table-light text-center">
                            <tr>
                                <th style="width: 45px;">No</th>
                                <th>Document No.</th>
                                <th>Subject</th>
                                <th>Peserta (Stempel)</th>
                                <th>Progres Tahap (1–6)</th>
                                <th>Status Saat Ini</th>
                                <th>Tindakan Berikutnya</th>
                                <th style="width: 150px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($forms)): ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        Anda belum membuat Form Sosialisasi. Klik <strong>Buat Form Baru</strong> untuk memulai.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($forms as $idx => $f): ?>
                                    <?php
                                        $totalRec  = (int) ($f['total_recipients'] ?? 0);
                                        $signedRec = (int) ($f['signed_recipients'] ?? 0);
                                        $status    = strtoupper((string) ($f['status'] ?? 'OPEN'));

                                        $statusMap = [
                                            'OPEN'              => ['bg-warning text-dark', '1-2. Sosialisasi'],
                                            'WAIT_EXEC_CONFIRM' => ['bg-primary', '3. Tunggu Sec.Head Objek'],
                                            'EXEC_CONFIRMED'    => ['bg-info text-dark', '4. Isi Impl. Record'],
                                            'WAIT_ORIG_CONFIRM' => ['bg-primary', '5. Tunggu Sec.Head Orig.'],
                                            'CONFIRMED'         => ['bg-info text-dark', '6. Tunggu QA/QC Return'],
                                            'RETURNED'          => ['bg-success', 'Selesai (Returned)'],
                                        ];
                                        [$badgeCls, $statusLbl] = $statusMap[$status] ?? ['bg-secondary', $status];

                                        $s1 = true;
                                        $s2 = !empty($f['exec_notified_at']) || !empty($f['exec_confirmed_at']);
                                        $s3 = !empty($f['exec_confirmed_at']);
                                        $s4 = !empty($f['impl_submitted_at']) || !empty($f['confirmed_at']);
                                        $s5 = !empty($f['confirmed_at']);
                                        $s6 = !empty($f['return_doc_control_at']);

                                        $dotCls = function (bool $done, bool $prev) {
                                            if ($done) return 'done';
                                            return $prev ? 'active' : '';
                                        };
                                    ?>
                                    <tr class="<?= !empty($f['need_my_action']) ? 'table-warning' : '' ?>">
                                        <td class="text-center"><?= $idx + 1 ?></td>
                                        <td class="fw-semibold">
                                            <a href="<?= base_url('sosialisasi/detail/' . $f['id']) ?>" class="text-decoration-none">
                                                <?= esc($f['document_no']) ?>
                                            </a>
                                        </td>
                                        <td><?= esc($f['subject']) ?></td>
                                        <td class="text-center text-nowrap">
                                            <span class="badge <?= $signedRec >= 1 ? 'bg-success' : 'bg-secondary' ?>">
                                                <i class="fas fa-stamp me-1"></i><?= $signedRec ?> / <?= $totalRec ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <div class="mini-steps" title="1:Doc, 2:Sosialisasi, 3:Sec.Head Objek, 4:Impl.Record, 5:Sec.Head Orig, 6:QA/QC">
                                                <span class="mini-dot <?= $dotCls($s1, true) ?>">1</span>
                                                <span class="mini-dot <?= $dotCls($s2, $s1) ?>">2</span>
                                                <span class="mini-dot <?= $dotCls($s3, $s2) ?>">3</span>
                                                <span class="mini-dot <?= $dotCls($s4, $s3) ?>">4</span>
                                                <span class="mini-dot <?= $dotCls($s5, $s4) ?>">5</span>
                                                <span class="mini-dot <?= $dotCls($s6, $s5) ?>">6</span>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge <?= $badgeCls ?>"><?= $statusLbl ?></span>
                                        </td>
                                        <td>
                                            <?php if (!empty($f['need_my_action'])): ?>
                                                <span class="badge bg-danger me-1">Perlu Aksi Anda</span>
                                                <span class="small fw-semibold"><?= esc($f['action_hint']) ?></span>
                                            <?php elseif ($status === 'OPEN'): ?>
                                                <span class="small text-muted">Menunggu minimal 1 peserta stempel sosialisasi</span>
                                            <?php elseif ($status === 'WAIT_EXEC_CONFIRM'): ?>
                                                <span class="small text-muted">Menunggu stempel Section Head Objek</span>
                                            <?php elseif ($status === 'WAIT_ORIG_CONFIRM'): ?>
                                                <span class="small text-muted">Menunggu stempel Section Head Originator</span>
                                            <?php elseif ($status === 'CONFIRMED'): ?>
                                                <span class="small text-muted">Email terkirim ke QA/QC, menunggu isi Bagian IV</span>
                                            <?php else: ?>
                                                <span class="small text-success fw-semibold"><i class="fas fa-check-circle me-1"></i>Lengkap &amp; Selesai</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center text-nowrap">
                                            <a href="<?= base_url('sosialisasi/detail/' . $f['id']) ?>" class="btn btn-sm btn-primary" title="Buka Detail & Proses">
                                                <i class="fas fa-arrow-right"></i> Buka
                                            </a>
                                            <a href="<?= base_url('sosialisasi/print/' . $f['id']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary" title="Print EC-EG-001">
                                                <i class="fas fa-print"></i>
                                            </a>
                                            <a href="<?= base_url('sosialisasi/pdf/' . $f['id']) ?>" target="_blank" class="btn btn-sm btn-outline-danger" title="PDF EC-EG-001">
                                                <i class="fas fa-file-pdf"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<script src="<?= base_url('assets/js/jquery-3.7.1.min.js') ?>"></script>
<script src="<?= base_url('assets/js/dataTables.js') ?>"></script>
<script>
    $(document).ready(function () {
        if ($('#table-my-forms tbody tr').length > 0 && $('#table-my-forms tbody tr td[colspan]').length === 0) {
            $('#table-my-forms').DataTable({
                order: [[0, 'asc']],
                pageLength: 25
            });
        }
    });
</script>
<?= $this->endSection(); ?>
