<?= $this->extend('layout/templ-home'); ?>

<?= $this->section('content'); ?>
<main>
    <?= $this->include('layout/navbar'); ?>

    <link rel="stylesheet" href="<?= base_url('assets/css/daterangepicker.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/global.css') ?>">

    <div class="container-fluid">
        <div class="card shadow mb-5">
            <div class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h3 class="m-0 font-weight-bold">Machine Data</h3>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalInput">
                    <i class="fas fa-plus"></i> Add Machine
                </button>
            </div>
            <div class="card-body">
                <!-- CASCADING FILTER BAR (Seragam dengan Input, History, & Form Builder: Device -> Process -> Doc. Type) -->
                <div class="row g-2 mb-4 bg-light p-3 rounded border align-items-end">
                    <div class="col-md-3">
                        <label class="form-label fw-bold small mb-1">1. Device</label>
                        <select id="filterDevice" class="form-select form-select-sm">
                            <option value="">-- Semua Device --</option>
                            <?php foreach ($devices as $d): ?>
                                <option value="<?= esc($d['code']) ?>"><?= esc($d['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold small mb-1">2. Process</label>
                        <select id="filterProcessName" class="form-select form-select-sm" disabled>
                            <option value="">-- Pilih Device Dulu --</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold small mb-1">3. Doc. Type</label>
                        <select id="filterProcessCode" class="form-select form-select-sm" disabled>
                            <option value="">-- Pilih Process Dulu --</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="button" id="btnResetMachineFilter" class="btn btn-outline-secondary btn-sm w-100">
                            <i class="fas fa-undo"></i> Reset Filter
                        </button>
                    </div>
                </div>

                <!-- Tabel Data Machine -->
                <table class="table table-striped table-bordered table-responsive mt-3" id="table-machine" style="width:100%">
                    <thead align="center">
                        <tr>
                            <th width="5%">No.</th>
                            <th>Device</th>
                            <th>Process</th>
                            <th>Doc. Type / Code</th>
                            <th>Machine Name</th>
                            <th width="12%">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($alldata as $index => $machine): ?>
                            <?php
                            $rawPName  = trim((string)($machine['process_name'] ?? ''));
                            $basePName = $rawPName;
                            $typePos   = strpos($rawPName, ' Type ');
                            if ($typePos !== false) {
                                $basePName = trim(substr($rawPName, 0, $typePos));
                            }
                            $devCodeRow = (string)($machine['device_code'] ?? explode('-', (string)$machine['process_code'])[0]);
                            $devNameRow = (string)($machine['device_name'] ?? strtoupper($devCodeRow));
                            $docTypeRow = strtoupper((string)($machine['type'] ?? ''));
                            $docNoRow   = (string)($machine['docno'] ?? '');
                            ?>
                            <tr data-device="<?= esc(strtolower($devCodeRow)) ?>"
                                data-process-base="<?= esc(strtolower($basePName)) ?>"
                                data-process-code="<?= esc(strtolower((string)$machine['process_code'])) ?>">
                                <td class="text-center align-middle"><?= $index + 1; ?></td>
                                <td class="align-middle"><?= esc($devNameRow); ?></td>
                                <td class="align-middle"><?= esc($rawPName !== '' ? $rawPName : $machine['process_code']); ?></td>
                                <td class="align-middle">
                                    <code><?= esc($machine['process_code']); ?></code>
                                    <?php if ($docTypeRow !== ''): ?>
                                        <span class="badge bg-secondary ms-1"><?= esc($docTypeRow); ?></span>
                                    <?php endif; ?>
                                    <?php if ($docNoRow !== ''): ?>
                                        <div class="small text-muted"><?= esc($docNoRow); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="align-middle fw-semibold"><?= esc($machine['machine_name']); ?></td>
                                <td class="text-center align-middle">
                                    <button type="button" data-bs-target="#modalEdit" data-bs-toggle="modal" class="btn btn-primary btn-sm edit-button" data-id="<?= (int)$machine['id']; ?>">
                                        <i class="fa-regular fa-pen-to-square"></i>
                                    </button>
                                    <button type="button" class="btn btn-danger btn-sm delete-button" data-id="<?= (int)$machine['id']; ?>">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- MODAL INPUT MACHINE BARU (Cascading Seragam: 1. Device -> 2. Process -> 3. Doc. Type -> 4. Nama Mesin) -->
    <div class="modal fade" id="modalInput" tabindex="-1" aria-labelledby="modalInputLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="modalInputLabel"><i class="fas fa-server"></i> Registrasi Mesin Baru</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form action="<?= base_url('machine/save') ?>" method="POST">
                        <?= csrf_field(); ?>
                        
                        <div class="mb-3 row">
                            <label class="col-sm-3 col-form-label fw-bold">1. Device</label>
                            <div class="col-sm-9">
                                <select id="device" class="form-select" required>
                                    <option value="">-- Pilih Device --</option>
                                    <?php foreach ($devices as $d): ?>
                                        <option value="<?= esc($d['code']) ?>"><?= esc($d['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3 row">
                            <label class="col-sm-3 col-form-label fw-bold">2. Process</label>
                            <div class="col-sm-9">
                                <select id="modalProcessName" class="form-select" disabled required>
                                    <option value="">-- Pilih Device Dulu --</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3 row">
                            <label class="col-sm-3 col-form-label fw-bold">3. Doc. Type</label>
                            <div class="col-sm-9">
                                <select id="process_code" name="process_code" class="form-select" disabled required>
                                    <option value="">-- Pilih Process Dulu --</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3 row">
                            <label class="col-sm-3 col-form-label fw-bold">4. Nama Mesin</label>
                            <div class="col-sm-9">
                                <div id="machine-names-container">
                                    <div class="input-group mb-2 machine-name-row">
                                        <input type="text" name="machine_names[]" class="form-control machine-name-input" placeholder="Contoh : FFDB 2.14" required>
                                        <button type="button" class="btn btn-outline-danger btn-remove-machine-row d-none" title="Hapus baris">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center mt-1 mb-1">
                                    <button type="button" class="btn btn-outline-primary btn-sm" id="btnAddMachineRow">
                                        <i class="fas fa-plus me-1"></i> Tambah Mesin
                                    </button>
                                    <span class="badge bg-light text-dark border ms-2" id="machineCountBadge">1 Mesin</span>
                                </div>
                                <small class="text-muted">*Sistem akan mengubahnya menjadi huruf kapital otomatis. Klik "Tambah Mesin" atau pisahkan dengan koma (,) untuk input banyak mesin sekaligus.</small>
                            </div>
                        </div>

                        <div class="modal-footer mt-4 pb-0 pe-0">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-primary" id="btnSubmitMachine">Submit Data</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL EDIT MACHINE -->
    <div class="modal fade" id="modalEdit" tabindex="-1" aria-labelledby="modalEditLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="modalEditLabel"><i class="fa-regular fa-pen-to-square"></i> Edit Data Mesin</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="modal-body-edit">
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-2">Memuat data dari server...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if (session()->getFlashdata('message')): ?>
        <p id="msgsuccess" class="invisible"><?= session()->getFlashdata('message') ?></p>
    <?php else: ?>
        <p id="msgsuccess" class="invisible">Kosong</p>
    <?php endif; ?>

</main>

<script src="<?= base_url('assets/js/jquery.min.js') ?>"></script>
<script src="<?= base_url('assets/js/dataTable.js') ?>"></script>
<script src="<?= base_url('assets/js/dataTables.bootstrap4.js') ?>"></script>

<script>
$(document).ready(function() {
    var TYPE_ORDER = { production: 1, startup: 2, foregoing: 3 };
    var TYPE_LABEL = { production: 'Production', startup: 'Startup', foregoing: 'Foregoing' };

    function splitName(name) {
        name = $.trim(name || '');
        var i = name.indexOf(' Type ');
        if (i === -1) return { base: name, variant: '' };
        return { base: $.trim(name.substring(0, i)), variant: $.trim(name.substring(i + 1)) };
    }

    function stripRevision(docno) {
        var p = (docno || '').split('-');
        return p.length >= 4 ? p.slice(0, -1).join('-') : (docno || '');
    }

    // 1. Custom DataTables Cascading Filter (Device -> Process -> Doc. Type)
    $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
        if (settings.nTable.id !== 'table-machine') return true;
        var rowNode = settings.aoData[dataIndex].nTr;
        if (!rowNode) return true;

        var selDev  = ($('#filterDevice').val() || '').toLowerCase();
        var selProc = ($('#filterProcessName').val() || '').toLowerCase();
        var selCode = ($('#filterProcessCode').val() || '').toLowerCase();

        var rDev  = (rowNode.getAttribute('data-device') || '').toLowerCase();
        var rProc = (rowNode.getAttribute('data-process-base') || '').toLowerCase();
        var rCode = (rowNode.getAttribute('data-process-code') || '').toLowerCase();

        if (selDev && rDev !== selDev) return false;
        if (selProc && rProc !== selProc) return false;
        if (selCode && rCode !== selCode) return false;
        return true;
    });

    var dtMachine = $('#table-machine').DataTable();

    if ($('#msgsuccess').html() !== "Kosong") {
        alert($('#msgsuccess').html());
    }

    // Helper Cascading Reusable untuk Filter Tabel maupun Modal Add Machine
    function bindDeviceProcessCascade(devSel, procNameSel, docTypeSel, onFilterChange, defaultAllMode) {
        var cacheRows = [];

        $(devSel).on('change', function() {
            var dev = $(this).val();
            cacheRows = [];
            $(procNameSel).empty().append('<option value="">' + (dev ? 'Memuat...' : (defaultAllMode ? '-- Pilih Device Dulu --' : '-- Pilih Device Dulu --')) + '</option>').prop('disabled', true);
            $(docTypeSel).empty().append('<option value="">-- Pilih Process Dulu --</option>').prop('disabled', true);
            if (typeof onFilterChange === 'function') onFilterChange();

            if (!dev) return;

            $.ajax({
                url: "<?= base_url('process/list') ?>?device=" + encodeURIComponent(dev),
                dataType: 'JSON',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                success: function(rows) {
                    cacheRows = rows || [];
                    var names = [];
                    $.each(cacheRows, function(i, r) {
                        var base = splitName(r.process_name || r.name).base;
                        if (base && names.indexOf(base) === -1) names.push(base);
                    });
                    names.sort();

                    $(procNameSel).empty();
                    if (names.length === 0) {
                        $(procNameSel).append('<option value="">-- Tidak Ada Process --</option>').prop('disabled', true);
                    } else {
                        $(procNameSel).append('<option value="">' + (defaultAllMode ? '-- Semua Process --' : '-- Pilih Process --') + '</option>');
                        $.each(names, function(i, n) {
                            $(procNameSel).append(new Option(n, n));
                        });
                        $(procNameSel).prop('disabled', false);
                    }
                    if (typeof onFilterChange === 'function') onFilterChange();
                },
                error: function() {
                    $(procNameSel).empty().append('<option value="">-- Gagal Memuat --</option>').prop('disabled', true);
                }
            });
        });

        $(procNameSel).on('change', function() {
            var chosen = $(this).val();
            $(docTypeSel).empty();

            if (!chosen) {
                $(docTypeSel).append('<option value="">-- Pilih Process Dulu --</option>').prop('disabled', true);
                if (typeof onFilterChange === 'function') onFilterChange();
                return;
            }

            var matched = $.grep(cacheRows, function(r) {
                return splitName(r.process_name || r.name).base === chosen;
            });
            matched.sort(function(a, b) {
                var ta = TYPE_ORDER[a.type] || 9, tb = TYPE_ORDER[b.type] || 9;
                if (ta !== tb) return ta - tb;
                return String(a.docno || '').localeCompare(String(b.docno || ''));
            });

            $(docTypeSel).append('<option value="">' + (defaultAllMode ? '-- Semua Doc. Type --' : '-- Pilih Doc. Type --') + '</option>');
            $.each(matched, function(i, r) {
                var variant = splitName(r.process_name || r.name).variant;
                var label = stripRevision(r.docno) + ' (' + (TYPE_LABEL[r.type] || r.type) + ')' + (variant ? ' - ' + variant : '') + ' [' + r.process_code + ']';
                $(docTypeSel).append(new Option(label, r.process_code));
            });
            $(docTypeSel).prop('disabled', false);
            if (typeof onFilterChange === 'function') onFilterChange();
        });

        $(docTypeSel).on('change', function() {
            if (typeof onFilterChange === 'function') onFilterChange();
        });
    }

    // Bind Filter Bar Utama
    bindDeviceProcessCascade('#filterDevice', '#filterProcessName', '#filterProcessCode', function() {
        dtMachine.draw();
    }, true);

    $('#btnResetMachineFilter').on('click', function() {
        $('#filterDevice').val('').trigger('change');
    });

    // Bind Cascading Modal Add Machine
    bindDeviceProcessCascade('#device', '#modalProcessName', '#process_code', null, false);

    // Multi-input Nama Mesin pada Modal Add Machine
    function getParsedMachineNames() {
        var list = [];
        var seen = {};
        $('#machine-names-container .machine-name-input').each(function() {
            var raw = $(this).val() || '';
            raw.split(/[\r\n,;]+/).forEach(function(part) {
                var clean = $.trim(part).toUpperCase();
                if (clean && !seen[clean]) {
                    seen[clean] = true;
                    list.push(clean);
                }
            });
        });
        return list;
    }

    function refreshMachineRowsUI() {
        var $rows = $('#machine-names-container .machine-name-row');
        if ($rows.length <= 1) {
            $rows.find('.btn-remove-machine-row').addClass('d-none');
            $rows.find('.machine-name-input').prop('required', true);
        } else {
            $rows.find('.btn-remove-machine-row').removeClass('d-none');
            $rows.find('.machine-name-input').prop('required', false);
        }
        var parsedCount = getParsedMachineNames().length;
        var displayCount = parsedCount > 0 ? parsedCount : $rows.length;
        $('#machineCountBadge').text(displayCount + ' Mesin');
    }

    $('#btnAddMachineRow').on('click', function() {
        var $newRow = $(
            '<div class="input-group mb-2 machine-name-row">' +
                '<input type="text" name="machine_names[]" class="form-control machine-name-input" placeholder="Contoh : FFDB 2.15">' +
                '<button type="button" class="btn btn-outline-danger btn-remove-machine-row" title="Hapus baris">' +
                    '<i class="fas fa-times"></i>' +
                '</button>' +
            '</div>'
        );
        $('#machine-names-container').append($newRow);
        refreshMachineRowsUI();
        $newRow.find('.machine-name-input').focus();
    });

    $(document).on('click', '.btn-remove-machine-row', function() {
        if ($('#machine-names-container .machine-name-row').length > 1) {
            $(this).closest('.machine-name-row').remove();
            refreshMachineRowsUI();
        }
    });

    $(document).on('input', '#machine-names-container .machine-name-input', function() {
        refreshMachineRowsUI();
    });

    $('#modalInput form').on('submit', function(e) {
        var names = getParsedMachineNames();
        if (names.length === 0) {
            e.preventDefault();
            alert('Nama Mesin wajib diisi minimal 1.');
            $('#machine-names-container .machine-name-input').first().focus();
            return false;
        }
        if (!confirm('Simpan ' + names.length + ' data mesin baru ini?')) {
            e.preventDefault();
            return false;
        }
        return true;
    });

    $('#modalInput').on('hidden.bs.modal', function() {
        var $container = $('#machine-names-container');
        $container.find('.machine-name-row:not(:first)').remove();
        $container.find('.machine-name-input').val('');
        refreshMachineRowsUI();
    });

    // AJAX Load Form Edit ke dalam Modal
    $('#modalEdit').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget); 
        var id = button.data('id'); 
        var modal = $(this);
        
        modal.find('#modal-body-edit').html('<div class="text-center py-4"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div><p class="mt-2">Memuat data dari server...</p></div>');

        $.ajax({
            url: "<?= base_url('machine/edit/') ?>" + id, 
            dataType: 'html',
            success: function(data) {
                modal.find('#modal-body-edit').html(data);
            },
            error: function() {
                modal.find('#modal-body-edit').html('<p class="text-danger text-center py-4">Gagal memuat data. Periksa koneksi atau server.</p>');
            }
        });
    });

    // AJAX Hapus Data (Delete)
    $('#table-machine').on('click', '.delete-button', function() {
        var id = $(this).data('id');
        if (confirm('Yakin ingin menghapus mesin ini dari database secara permanen?')) {
            $.ajax({
                url: '<?= base_url("machine/") ?>' + id,
                type: 'DELETE',
                success: function(result) {
                    alert('Data mesin berhasil dihapus!');
                    location.reload();
                },
                error: function() {
                    alert('Terjadi kesalahan saat mencoba menghapus data.');
                }
            });
        }
    });
});
</script>
<?= $this->endSection(); ?>
