<?= $this->extend('layout/templ-home'); ?>

<?= $this->section('content'); ?>
<main>
    <?= $this->include('layout/navbar'); ?>

    <?php
        $isEdit = ($mode === 'edit');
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

    <div class="container pb-5" style="max-width: 1080px;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h4 class="m-0 fw-bold">
                    <i class="fas fa-file-signature text-primary me-2"></i>
                    <?= $isEdit ? 'Edit Form Sosialisasi' : 'Buat Form Sosialisasi Baru' ?>
                </h4>
                <small class="text-muted">PT. FOXCONN TECHNOLOGIES INDONESIA &mdash; Implementation Record of Document (EC-EG-001 Rev. 3)</small>
            </div>
            <a href="<?= $isEdit ? base_url('sosialisasi/detail/' . $form['id']) : base_url('sosialisasi') ?>" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Kembali
            </a>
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

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">1. Document No. <span class="text-danger">*</span></label>
                            <input type="text" name="document_no" class="form-control" required placeholder="Contoh: WI-PE-001" value="<?= esc($val('document_no')) ?>">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">2. Subject <span class="text-danger">*</span></label>
                            <input type="text" name="subject" class="form-control" required placeholder="Judul / perihal dokumen" value="<?= esc($val('subject')) ?>">
                        </div>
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

            <!-- BAGIAN II: METHOD OF SOCIALIZATION -->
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

            <?php if (!$isEdit): ?>
            <!-- DAFTAR PENERIMA AWAL (OPSIONAL) -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-light d-flex justify-content-between align-items-center">
                    <div>
                        <span class="fw-bold"><i class="fas fa-users text-primary me-1"></i> Daftar Penerima Sosialisasi (Opsional)</span>
                        <div class="small text-muted">Bisa diisi sekarang (ketik Empl. No lalu klik cari untuk autofill), atau biarkan peserta login &amp; stempel sendiri di halaman detail.</div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="btnAddRow">
                        <i class="fas fa-user-plus me-1"></i> Tambah Baris
                    </button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0" id="recipientTable">
                            <thead class="table-light text-center">
                                <tr>
                                    <th style="width: 50px;">No</th>
                                    <th style="width: 220px;">Empl. No</th>
                                    <th>Name</th>
                                    <th style="width: 180px;">WG (Working Group)</th>
                                    <th style="width: 140px;">Stempel Sign?</th>
                                    <th style="width: 60px;">Hapus</th>
                                </tr>
                            </thead>
                            <tbody id="recipientBody">
                                <tr class="rec-row">
                                    <td class="text-center row-no">1</td>
                                    <td>
                                        <div class="input-group input-group-sm">
                                            <input type="text" name="recipient_emp_no[]" class="form-control rec-emp" placeholder="Empl. No">
                                            <button type="button" class="btn btn-outline-secondary btn-lookup" title="Cari Karyawan"><i class="fas fa-search"></i></button>
                                        </div>
                                    </td>
                                    <td><input type="text" name="recipient_name[]" class="form-control form-control-sm rec-name" placeholder="Nama Karyawan"></td>
                                    <td><input type="text" name="recipient_wg[]" class="form-control form-control-sm rec-wg" placeholder="WG / Dept"></td>
                                    <td class="text-center">
                                        <input type="hidden" name="recipient_signed[0]" value="0">
                                        <input class="form-check-input rec-signed-cb" type="checkbox" name="recipient_signed[0]" value="1" title="Centang jika langsung diberi stempel">
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-outline-danger btn-remove-row"><i class="fas fa-times"></i></button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- BAGIAN III (CATATAN AWAL) & METADATA -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-light fw-bold">
                    III. Implementation Record &amp; Informasi Tambahan (Opsional)
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Implementation Record (Catatan Implementasi)</label>
                        <textarea name="implementation_record" rows="3" class="form-control" placeholder="Catatan pelaksanaan implementasi dokumen... (dapat juga diisi/diperbarui saat Konfirmasi Section Head)"><?= esc($val('implementation_record')) ?></textarea>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Model Name</label>
                            <input type="text" name="model_name" class="form-control" placeholder="Opsional" value="<?= esc($val('model_name')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Lot Number</label>
                            <input type="text" name="lot_number" class="form-control" placeholder="Opsional" value="<?= esc($val('lot_number')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Remarks</label>
                            <input type="text" name="remarks" class="form-control" placeholder="Opsional" value="<?= esc($val('remarks')) ?>">
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="<?= $isEdit ? base_url('sosialisasi/detail/' . $form['id']) : base_url('sosialisasi') ?>" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary px-4">
                    <i class="fas fa-save me-1"></i> <?= $isEdit ? 'Simpan Perubahan' : 'Simpan Form Sosialisasi' ?>
                </button>
            </div>
        </form>
    </div>
</main>

<script src="<?= base_url('assets/js/jquery-3.7.1.min.js') ?>"></script>
<script>
    $(function () {
        // Toggle input Other pada Method of Socialization
        $('.method-radio').on('change', function () {
            if ($(this).val() === 'Other') {
                $('#methodOtherWrap').slideDown(150);
            } else {
                $('#methodOtherWrap').slideUp(150);
            }
        });

        // Jika "None" dicentang pada Affected Documents, uncheck lainnya (dan sebaliknya)
        $('.affected-doc-cb').on('change', function () {
            if ($(this).val() === 'None' && $(this).is(':checked')) {
                $('.affected-doc-cb').not(this).prop('checked', false);
            } else if ($(this).val() !== 'None' && $(this).is(':checked')) {
                $('.affected-doc-cb[value="None"]').prop('checked', false);
            }
        });

        function renumberRows() {
            $('#recipientBody tr.rec-row').each(function (i) {
                $(this).find('.row-no').text(i + 1);
                $(this).find('input[type="hidden"]').attr('name', 'recipient_signed[' + i + ']');
                $(this).find('.rec-signed-cb').attr('name', 'recipient_signed[' + i + ']');
            });
        }

        $('#btnAddRow').on('click', function () {
            var idx = $('#recipientBody tr.rec-row').length;
            var html = `
                <tr class="rec-row">
                    <td class="text-center row-no">${idx + 1}</td>
                    <td>
                        <div class="input-group input-group-sm">
                            <input type="text" name="recipient_emp_no[]" class="form-control rec-emp" placeholder="Empl. No">
                            <button type="button" class="btn btn-outline-secondary btn-lookup" title="Cari Karyawan"><i class="fas fa-search"></i></button>
                        </div>
                    </td>
                    <td><input type="text" name="recipient_name[]" class="form-control form-control-sm rec-name" placeholder="Nama Karyawan"></td>
                    <td><input type="text" name="recipient_wg[]" class="form-control form-control-sm rec-wg" placeholder="WG / Dept"></td>
                    <td class="text-center">
                        <input type="hidden" name="recipient_signed[${idx}]" value="0">
                        <input class="form-check-input rec-signed-cb" type="checkbox" name="recipient_signed[${idx}]" value="1">
                    </td>
                    <td class="text-center">
                        <button type="button" class="btn btn-sm btn-outline-danger btn-remove-row"><i class="fas fa-times"></i></button>
                    </td>
                </tr>`;
            $('#recipientBody').append(html);
        });

        $(document).on('click', '.btn-remove-row', function () {
            if ($('#recipientBody tr.rec-row').length > 1) {
                $(this).closest('tr').remove();
                renumberRows();
            } else {
                $(this).closest('tr').find('input[type="text"]').val('');
                $(this).closest('tr').find('input[type="checkbox"]').prop('checked', false);
            }
        });

        function lookupRow($row) {
            var empid = $.trim($row.find('.rec-emp').val());
            if (!empid) return;
            $.getJSON('<?= base_url('sosialisasi/lookup-emp') ?>', { empid: empid }, function (res) {
                if (res && res.found) {
                    $row.find('.rec-name').val(res.name);
                    if (res.wg) {
                        $row.find('.rec-wg').val(res.wg);
                    }
                }
            });
        }

        $(document).on('click', '.btn-lookup', function () {
            lookupRow($(this).closest('tr'));
        });

        $(document).on('blur', '.rec-emp', function () {
            var $row = $(this).closest('tr');
            if ($.trim($row.find('.rec-name').val()) === '') {
                lookupRow($row);
            }
        });
    });
</script>
<?= $this->endSection(); ?>
