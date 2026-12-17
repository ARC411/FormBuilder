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

        $selectedMethod      = $val('method', 'Direct Training');
        $existingAttachments = is_array($existingAttachments ?? null) ? $existingAttachments : [];
        $hasExistingMaterial = ($isEdit && (trim((string) ($form['socialization_note'] ?? '')) !== '' || !empty($existingAttachments)));
    ?>

    <div class="container pb-5" style="max-width: 980px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h4 class="m-0 fw-bold">
                    <i class="fas fa-file-signature text-primary me-2"></i>
                    <?= $isEdit ? 'Edit Segment 1 &mdash; Informasi Dokumen' : 'Segment 1 &mdash; Buat Form Sosialisasi Baru' ?>
                </h4>
                <small class="text-muted">PT. FOXCONN TECHNOLOGIES INDONESIA &mdash; Implementation Record of Document (EC-EG-001 Rev. 4)</small>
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

        <form action="<?= $actionUrl ?>" method="POST" enctype="multipart/form-data" id="formSegment1">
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

            <!-- BAGIAN TAMBAHAN: MATERI & DETAIL SOSIALISASI (NOTE & UPLOAD DOKUMEN) -->
            <div class="card shadow-sm border-0 mb-4 border-start border-4 border-info">
                <div class="card-header bg-info text-dark fw-bold d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span><i class="fas fa-book-open me-2"></i>Materi &amp; Detail Sosialisasi (Untuk Dibaca Peserta Sosialisasi)</span>
                    <span class="badge bg-dark text-white">Wajib isi minimal salah satu (Note / Upload Dokumen)</span>
                </div>
                <div class="card-body">
                    <div class="alert alert-light border small py-2 mb-3">
                        <i class="fas fa-lock text-primary me-1"></i>
                        Peserta sosialisasi <strong>wajib membuka/melihat</strong> Note atau Dokumen di bawah ini terlebih dahulu sebelum tombol <strong>Sign</strong> terbuka (bersifat opsional bagi Section Head).
                    </div>

                    <div class="mb-3">
                        <label for="socialization_note" class="form-label fw-semibold">
                            <i class="fas fa-sticky-note text-warning me-1"></i> 1. Form Note / Ringkasan Materi Sosialisasi
                        </label>
                        <textarea name="socialization_note" id="socialization_note" rows="4" class="form-control" placeholder="Tuliskan poin-poin perubahan dokumen, alasan revisi, hal penting yang harus diperhatikan operator/Section Head, dll..."><?= esc($val('socialization_note')) ?></textarea>
                    </div>

                    <div class="mb-2">
                        <label for="socialization_files" class="form-label fw-semibold">
                            <i class="fas fa-file-upload text-primary me-1"></i> 2. Form Upload Dokumen Sosialisasi
                        </label>
                        <input type="file" name="socialization_files[]" id="socialization_files" class="form-control" multiple accept=".pdf,.xls,.xlsx,.doc,.docx,.ppt,.pptx,.jpg,.jpeg,.png,.webp">
                        <small class="text-muted d-block mt-1">
                            Bisa memilih lebih dari 1 file (maksimal 10 file, ukuran maks 10 MB per file). Format: PDF, Excel (<code>.xlsx/.xls</code>), Word (<code>.docx/.doc</code>), PowerPoint (<code>.pptx/.ppt</code>), Gambar (<code>.jpg/.jpeg/.png/.webp</code>).
                        </small>
                        <div id="selectedFilesPreview" class="mt-2"></div>
                    </div>

                    <?php if ($isEdit && !empty($existingAttachments)): ?>
                        <div class="mt-3 pt-3 border-top">
                            <label class="form-label fw-semibold small text-dark mb-2">
                                <i class="fas fa-paperclip me-1"></i> Dokumen Terupload Saat Ini (<?= count($existingAttachments) ?> file):
                            </label>
                            <div class="list-group list-group-flush border rounded">
                                <?php foreach ($existingAttachments as $att): ?>
                                    <?php
                                        $attId   = (string) ($att['id'] ?? '');
                                        $attName = (string) ($att['original_name'] ?? 'document');
                                        $attExt  = strtoupper((string) ($att['ext'] ?? ''));
                                        $attSize = (int) ($att['size'] ?? 0);
                                        $sizeTxt = $attSize >= 1048576
                                            ? number_format($attSize / 1048576, 2) . ' MB'
                                            : number_format(max(1, (int) round($attSize / 1024))) . ' KB';
                                    ?>
                                    <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
                                        <div class="small">
                                            <span class="badge bg-secondary me-1"><?= esc($attExt ?: 'FILE') ?></span>
                                            <a href="<?= base_url('sosialisasi/attachment/' . $form['id'] . '/' . $attId) ?>" target="_blank" class="fw-semibold text-decoration-none">
                                                <?= esc($attName) ?>
                                            </a>
                                            <span class="text-muted ms-1">(<?= esc($sizeTxt) ?>)</span>
                                        </div>
                                        <div class="form-check mb-0">
                                            <input class="form-check-input remove-existing-att-cb" type="checkbox" name="remove_attachment_ids[]" value="<?= esc($attId) ?>" id="remAtt_<?= esc($attId) ?>">
                                            <label class="form-check-label small text-danger" for="remAtt_<?= esc($attId) ?>">Hapus file ini</label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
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

        var isCreateMode        = <?= $isEdit ? 'false' : 'true' ?>;
        var hasExistingMaterial = <?= $hasExistingMaterial ? 'true' : 'false' ?>;
        var allowedExts         = ['pdf', 'xlsx', 'xls', 'docx', 'doc', 'pptx', 'ppt', 'jpg', 'jpeg', 'png', 'webp'];
        var maxFileBytes        = 10 * 1024 * 1024;
        var maxFilesTotal       = 10;

        function formatBytes(bytes) {
            if (bytes >= 1048576) {
                return (bytes / 1048576).toFixed(2) + ' MB';
            }
            return Math.max(1, Math.round(bytes / 1024)) + ' KB';
        }

        function validateSelectedFiles(files) {
            var errors = [];
            var existingKept = $('.remove-existing-att-cb').length - $('.remove-existing-att-cb:checked').length;
            if ((existingKept + files.length) > maxFilesTotal) {
                errors.push('Total file lampiran melebihi batas maksimal ' + maxFilesTotal + ' file.');
            }
            for (var i = 0; i < files.length; i++) {
                var f   = files[i];
                var ext = (f.name.split('.').pop() || '').toLowerCase();
                if (allowedExts.indexOf(ext) === -1) {
                    errors.push('Format file "' + f.name + '" tidak didukung.');
                }
                if (f.size > maxFileBytes) {
                    errors.push('Ukuran file "' + f.name + '" melebihi 10 MB.');
                }
            }
            return errors;
        }

        $('#socialization_files').on('change', function () {
            var files   = this.files || [];
            var $holder = $('#selectedFilesPreview').empty();
            if (!files.length) return;

            var errors = validateSelectedFiles(files);
            var $list  = $('<div class="border rounded bg-light p-2 small"></div>');
            $list.append('<div class="fw-semibold mb-1 text-primary">File dipilih (' + files.length + '):</div>');
            for (var i = 0; i < files.length; i++) {
                var f   = files[i];
                var ext = (f.name.split('.').pop() || '').toLowerCase();
                var bad = (allowedExts.indexOf(ext) === -1 || f.size > maxFileBytes);
                var $row = $('<div class="d-flex justify-content-between py-1 border-bottom"></div>');
                $row.append($('<span></span>').addClass(bad ? 'text-danger fw-semibold' : '').text((i + 1) + '. ' + f.name));
                $row.append($('<span></span>').addClass(bad ? 'text-danger fw-semibold' : 'text-muted').text(formatBytes(f.size)));
                $list.append($row);
            }
            $holder.append($list);

            if (errors.length) {
                $holder.append($('<div class="text-danger small fw-semibold mt-1"></div>').text(errors.join(' ')));
            }
        });

        $('#formSegment1').on('submit', function (e) {
            var noteText     = $.trim($('#socialization_note').val());
            var inputEl      = document.getElementById('socialization_files');
            var files        = inputEl && inputEl.files ? inputEl.files : [];
            var existingKept = $('.remove-existing-att-cb').length - $('.remove-existing-att-cb:checked').length;

            if (files.length > 0) {
                var fileErrors = validateSelectedFiles(files);
                if (fileErrors.length > 0) {
                    e.preventDefault();
                    alert(fileErrors.join('\n'));
                    return false;
                }
            }

            if (isCreateMode && noteText === '' && files.length === 0) {
                e.preventDefault();
                alert('Wajib mengisi minimal salah satu materi sosialisasi: Form Note atau Upload Dokumen Sosialisasi.');
                $('#socialization_note').focus();
                return false;
            }

            if (!isCreateMode && hasExistingMaterial && noteText === '' && existingKept === 0 && files.length === 0) {
                e.preventDefault();
                alert('Form yang sudah memiliki materi sosialisasi tidak boleh dikosongkan seluruhnya. Pertahankan minimal Note atau 1 Dokumen.');
                $('#socialization_note').focus();
                return false;
            }
        });
    });
</script>
<?= $this->endSection(); ?>
