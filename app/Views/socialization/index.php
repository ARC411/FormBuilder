<?= $this->extend('layout/templ-home'); ?>

<?= $this->section('content'); ?>
<main>
    <?= $this->include('layout/navbar'); ?>

    <div class="container-fluid px-4 pb-5">
        <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                <i class="fas fa-check-circle me-1"></i> <?= esc(session()->getFlashdata('success')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                <i class="fas fa-exclamation-triangle me-1"></i> <?= esc(session()->getFlashdata('error')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('info')): ?>
            <div class="alert alert-info alert-dismissible fade show shadow-sm" role="alert">
                <i class="fas fa-info-circle me-1"></i> <?= esc(session()->getFlashdata('info')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom">
                <div>
                    <h4 class="m-0 fw-bold text-dark">
                        <i class="fas fa-file-signature text-primary me-2"></i>Form Sosialisasi Dokumen
                    </h4>
                    <small class="text-muted">Implementation Record of Document &mdash; Doc. No. <strong>EC-EG-001</strong> (Rev. 3)</small>
                </div>
                <a href="<?= base_url('sosialisasi/create') ?>" class="btn btn-primary">
                    <i class="fas fa-plus me-1"></i> Buat Form Sosialisasi
                </a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle" id="table-sosialisasi" style="width:100%">
                        <thead class="table-light text-center">
                            <tr>
                                <th style="width: 45px;">No</th>
                                <th>Document No.</th>
                                <th>Subject</th>
                                <th>Doc Type</th>
                                <th>Originator / Trainer</th>
                                <th>Effective Date</th>
                                <th>Peserta (Stempel)</th>
                                <th>Status</th>
                                <th style="width: 190px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($forms)): ?>
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-4">
                                        Belum ada data Form Sosialisasi. Klik <strong>Buat Form Sosialisasi</strong> untuk menambahkan.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($forms as $idx => $f): ?>
                                    <?php
                                        $canManage = $user['is_admin'] || ((string) $f['created_by_empid'] === (string) $user['empid']);
                                        $totalRec  = (int) ($f['total_recipients'] ?? 0);
                                        $signedRec = (int) ($f['signed_recipients'] ?? 0);
                                        $status    = strtoupper((string) ($f['status'] ?? 'OPEN'));
                                        $badgeCls  = 'bg-warning text-dark';
                                        $statusLbl = 'OPEN';
                                        if ($status === 'CONFIRMED') {
                                            $badgeCls  = 'bg-info text-dark';
                                            $statusLbl = 'CONFIRMED (Sec. Head)';
                                        } elseif ($status === 'RETURNED') {
                                            $badgeCls  = 'bg-success';
                                            $statusLbl = 'RETURNED (Doc Control)';
                                        }
                                    ?>
                                    <tr>
                                        <td class="text-center"><?= $idx + 1 ?></td>
                                        <td class="fw-semibold">
                                            <a href="<?= base_url('sosialisasi/detail/' . $f['id']) ?>" class="text-decoration-none">
                                                <?= esc($f['document_no']) ?>
                                            </a>
                                        </td>
                                        <td><?= esc($f['subject']) ?></td>
                                        <td>
                                            <?php if (!empty($f['doc_types_arr'])): ?>
                                                <?php foreach ($f['doc_types_arr'] as $dt): ?>
                                                    <span class="badge bg-secondary me-1 mb-1"><?= esc($dt) ?></span>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div><?= esc($f['originator']) ?></div>
                                            <?php if (!empty($f['trainer_name']) && $f['trainer_name'] !== $f['originator']): ?>
                                                <small class="text-muted">Trainer: <?= esc($f['trainer_name']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center text-nowrap">
                                            <?= !empty($f['effective_date']) ? date('d M Y', strtotime($f['effective_date'])) : '-' ?>
                                        </td>
                                        <td class="text-center text-nowrap">
                                            <span class="badge <?= ($totalRec > 0 && $signedRec === $totalRec) ? 'bg-success' : 'bg-primary' ?>">
                                                <i class="fas fa-stamp me-1"></i><?= $signedRec ?> / <?= $totalRec ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge <?= $badgeCls ?>"><?= $statusLbl ?></span>
                                        </td>
                                        <td class="text-center text-nowrap">
                                            <a href="<?= base_url('sosialisasi/detail/' . $f['id']) ?>" class="btn btn-sm btn-outline-primary" title="Lihat Detail & Stempel">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="<?= base_url('sosialisasi/print/' . $f['id']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary" title="Print EC-EG-001">
                                                <i class="fas fa-print"></i>
                                            </a>
                                            <a href="<?= base_url('sosialisasi/pdf/' . $f['id']) ?>" target="_blank" class="btn btn-sm btn-outline-danger" title="Export PDF EC-EG-001">
                                                <i class="fas fa-file-pdf"></i>
                                            </a>
                                            <?php if ($canManage): ?>
                                                <a href="<?= base_url('sosialisasi/edit/' . $f['id']) ?>" class="btn btn-sm btn-outline-warning" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <form action="<?= base_url('sosialisasi/delete/' . $f['id']) ?>" method="POST" class="d-inline" onsubmit="return confirm('Hapus Form Sosialisasi <?= esc($f['document_no'], 'js') ?>?');">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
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
        if ($('#table-sosialisasi tbody tr').length > 0 && $('#table-sosialisasi tbody tr td[colspan]').length === 0) {
            $('#table-sosialisasi').DataTable({
                order: [[0, 'asc']],
                pageLength: 25,
                language: {
                    search: "Cari:",
                    lengthMenu: "Tampilkan _MENU_ data",
                    info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                    paginate: { previous: "Sebelumnya", next: "Berikutnya" }
                }
            });
        }
    });
</script>
<?= $this->endSection(); ?>
