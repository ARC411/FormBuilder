<?= $this->extend('layout/templ-home'); ?>

<?= $this->section('content'); ?>
<main>
    <?= $this->include('layout/navbar'); ?>

    <?php
        $isEdit    = ($mode === 'edit');
        $actionUrl = $isEdit
            ? base_url('sosialisasi/update/' . $form['id'])
            : base_url('sosialisasi/store');

        $val = function (string $key, string $default = '') use ($form) {
            $old = old($key);
            if ($old !== null) {
                return $old;
            }
            return (string) ($form[$key] ?? $default);
        };

        $selectedMethod = $val('method', 'Direct Training');
    ?>

    <div class="container pb-5" style="max-width: 980px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h4 class="m-0 fw-bold">
                    <i class="fas fa-file-signature text-primary me-2"></i>
                    <?= $isEdit ? 'Edit Segment 1 &mdash; Informasi Dokumen' : 'Segment 1 &mdash; Buat Form Sosialisasi Baru' ?>
                </h4>
                <small class="text-muted">PT. FOXCONN TECHNOLOGIES INDONESIA &mdash; Implementation Record of Document (EC-EG-001 Rev. 3)</small>
            </div>
            <a href="<?= $isEdit ? base_url('sosialisasi/detail/' . $form['id']) : base_url('sosialisasi') ?>" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left me-1"></i> Kembali
            </a>
        </div>

        <div class="alert alert-info py-2 small shadow-sm mb-3">
            <i class="fas fa-info-circle me-1"></i>
            <strong>Alur Pengisian:</strong> Isi <strong>Segment 1 (Bagian I &amp; II)</strong> terlebih dahulu lalu simpan. Setelah disimpan, daftar peserta sosialisasi (20 baris) akan terbuka untuk diisi/distempel oleh seluruh user, dan segment berikutnya akan terbuka secara bertahap.
        </div>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-triangle me-1"></i> <?= esc(session()->getFlashdata('error')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form action="<?= $actionUrl ?>" method="POST">
            <?= csrf_field() ?>

            <!-- BAGIAN I: INFORMATION ABOUT DOCUMENT -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-primary text-white fw-bold">
                    I. Information about Document
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Jenis Dokumen (Document Type)</label>
                        <div class="d-flex flex-wrap gap-3">
                            <?php foreach ($docTypeOptions as $idx => $opt): ?>
                                <?php $checked = in_array($opt, $docTypesSelected, true); ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="doc_types[]" value="<?= esc($opt) ?>" id="docType<?= $idx ?>" <?= $checked ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="docType<?= $idx ?>"><?= esc($opt) ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <?php
                        $rawDocs  = array_values(array_filter(array_map('trim', explode(',', $val('document_no'))), fn($x) => $x !== ''));
                        $rawSubjs = array_values(array_filter(array_map('trim', explode(',', $val('subject'))), fn($x) => $x !== ''));
                        $pairCount = max(1, count($rawDocs), count($rawSubjs));
                        $pairCount = min(10, $pairCount);
                    ?>
                    <div class="mb-3">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <label class="form-label fw-semibold mb-0">
                                1. Document No. &amp; 2. Subject <span class="text-danger">*</span>
                                <span class="text-muted fw-normal small">(Bisa tambah hingga 10 dokumen)</span>
                            </label>
                            <button type="button" class="btn btn-sm btn-outline-primary" id="btnAddDocPair">
                                <i class="fas fa-plus me-1"></i> Add Document &amp; Subject (<span id="docPairCount"><?= $pairCount ?></span>/10)
                            </button>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered align-middle mb-1" id="docPairTable">
                                <thead class="table-light text-center small">
                                    <tr>
                                        <th style="width: 48px;">No</th>
                                        <th style="width: 38%;">1. Document No.</th>
                                        <th>2. Subject</th>
                                        <th style="width: 48px;">Hapus</th>
                                    </tr>
                                </thead>
                                <tbody id="docPairBody">
                                    <?php for ($p = 0; $p < $pairCount; $p++): ?>
                                        <tr class="doc-pair-row">
                                            <td class="text-center doc-pair-no fw-semibold"><?= $p + 1 ?></td>
                                            <td>
                                                <input type="text" name="document_nos[]" class="form-control form-control-sm" <?= $p === 0 ? 'required' : '' ?> placeholder="Contoh: WI-PE-00<?= $p + 1 ?>" value="<?= esc($rawDocs[$p] ?? '') ?>">
                                            </td>
                                            <td>
                                                <input type="text" name="subjects[]" class="form-control form-control-sm" <?= $p === 0 ? 'required' : '' ?> placeholder="Judul / perihal dokumen <?= $p + 1 ?>" value="<?= esc($rawSubjs[$p] ?? '') ?>">
                                            </td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 btn-del-doc-pair" title="Hapus Baris"><i class="fas fa-times"></i></button>
                                            </td>
                                        </tr>
                                    <?php endfor; ?>
                                </tbody>
                            </table>
                        </div>
                        <small class="text-muted">Otomatis digabungkan rapi dengan koma (<code>doc 1, doc 2, ...</code> dan <code>subj 1, subj 2, ...</code>) pada tampilan detail &amp; PDF.</small>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">3. Originator <span class="text-danger">*</span></label>
                            <input type="text" name="originator" class="form-control" required value="<?= esc($val('originator', $user['name'])) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">4. Effective Date</label>
                            <input type="date" name="effective_date" class="form-control" value="<?= esc($val('effective_date')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">5. DRF Date</label>
                            <input type="date" name="drf_date" class="form-control" value="<?= esc($val('drf_date')) ?>">
                        </div>
                    </div>

                    <hr class="my-3">
                    <div class="mb-1">
                        <label class="form-label fw-semibold">This document change will also affect the change of the following document:</label>
                        <div class="d-flex flex-wrap gap-3">
                            <?php foreach ($affectedDocOptions as $idx => $opt): ?>
                                <?php $checked = in_array($opt, $affectedSelected, true); ?>
                                <div class="form-check">
                                    <input class="form-check-input affected-doc-cb" type="checkbox" name="affected_docs[]" value="<?= esc($opt) ?>" id="affDoc<?= $idx ?>" <?= $checked ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="affDoc<?= $idx ?>"><?= esc($opt) ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- BAGIAN II: METHOD OF SOCIALIZATION & TRAINER -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-primary text-white fw-bold">
                    II. Method of Socialization &amp; Trainer
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Method of Socialization</label>
                        <?php foreach ($methodOptions as $mKey => $mLabel): ?>
                            <div class="form-check mb-1">
                                <input class="form-check-input method-radio" type="radio" name="method" value="<?= esc($mKey) ?>" id="method_<?= md5($mKey) ?>" <?= $selectedMethod === $mKey ? 'checked' : '' ?>>
                                <label class="form-check-label" for="method_<?= md5($mKey) ?>"><?= esc($mLabel) ?></label>
                            </div>
                        <?php endforeach; ?>
                        <div class="mt-2 ms-4" id="methodOtherWrap" style="<?= $selectedMethod === 'Other' ? '' : 'display:none;' ?>">
                            <input type="text" name="method_other" class="form-control form-control-sm" style="max-width: 420px;" placeholder="Sebutkan metode sosialisasi lainnya..." value="<?= esc($val('method_other')) ?>">
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Originator / Trainer</label>
                            <input type="text" name="trainer_name" class="form-control" value="<?= esc($val('trainer_name', $user['name'])) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Date (Tanggal Sosialisasi)</label>
                            <input type="date" name="socialization_date" class="form-control" value="<?= esc($val('socialization_date', date('Y-m-d'))) ?>">
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="<?= $isEdit ? base_url('sosialisasi/detail/' . $form['id']) : base_url('sosialisasi') ?>" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary px-4">
                    <i class="fas fa-save me-1"></i> <?= $isEdit ? 'Simpan Perubahan Segment 1' : 'Simpan Segment 1 &amp; Lanjut ke Daftar Peserta' ?>
                </button>
            </div>
        </form>
    </div>
</main>

<script src="<?= base_url('assets/js/jquery-3.7.1.min.js') ?>"></script>
<script>
    $(function () {
        $('.method-radio').on('change', function () {
            if ($(this).val() === 'Other') {
                $('#methodOtherWrap').slideDown(150);
            } else {
                $('#methodOtherWrap').slideUp(150);
            }
        });

        $('.affected-doc-cb').on('change', function () {
            if ($(this).val() === 'None' && $(this).is(':checked')) {
                $('.affected-doc-cb').not(this).prop('checked', false);
            } else if ($(this).val() !== 'None' && $(this).is(':checked')) {
                $('.affected-doc-cb[value="None"]').prop('checked', false);
            }
        });

        function refreshDocPairs() {
            var rows = $('#docPairBody tr.doc-pair-row');
            rows.each(function (i) {
                $(this).find('.doc-pair-no').text(i + 1);
                $(this).find('input[name="document_nos[]"]').attr('placeholder', 'Contoh: WI-PE-00' + (i + 1));
                $(this).find('input[name="subjects[]"]').attr('placeholder', 'Judul / perihal dokumen ' + (i + 1));
            });
            $('#docPairCount').text(rows.length);
            $('#btnAddDocPair').prop('disabled', rows.length >= 10);
        }

        $('#btnAddDocPair').on('click', function () {
            var count = $('#docPairBody tr.doc-pair-row').length;
            if (count >= 10) {
                alert('Maksimal 10 dokumen dalam 1 Form Sosialisasi.');
                return;
            }
            $('#docPairBody').append(`
                <tr class="doc-pair-row">
                    <td class="text-center doc-pair-no fw-semibold">${count + 1}</td>
                    <td><input type="text" name="document_nos[]" class="form-control form-control-sm" placeholder="Contoh: WI-PE-00${count + 1}"></td>
                    <td><input type="text" name="subjects[]" class="form-control form-control-sm" placeholder="Judul / perihal dokumen ${count + 1}"></td>
                    <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 btn-del-doc-pair" title="Hapus Baris"><i class="fas fa-times"></i></button></td>
                </tr>
            `);
            refreshDocPairs();
        });

        $(document).on('click', '.btn-del-doc-pair', function () {
            if ($('#docPairBody tr.doc-pair-row').length > 1) {
                $(this).closest('tr').remove();
                refreshDocPairs();
            } else {
                $(this).closest('tr').find('input').val('');
            }
        });

        refreshDocPairs();
    });
</script>
<?= $this->endSection(); ?>
