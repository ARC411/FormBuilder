<?php
// --- FUNGSI HELPER REKURSIF VISUAL BUILDER ---
if (!function_exists('countLeaves')) {
    function countLeaves($node, $ignoreGridChildren = false) {
        if (\App\Libraries\SubMatrixHelper::isSubMatrixNode($node)) {
            return \App\Libraries\SubMatrixHelper::countStartupVisualRows($node);
        }
        if (empty($node['children'])) return 1;
        if ($ignoreGridChildren && !empty($node['children'][0]['posisi_grid'])) return 1;
        $count = 0;
        foreach ($node['children'] as $child) {
            $count += countLeaves($child, $ignoreGridChildren);
        }
        return $count;
    }
}

if (!function_exists('getSubtreeDepth')) {
    function getSubtreeDepth($node, $ignoreGridChildren = false) {
        if (\App\Libraries\SubMatrixHelper::isSubMatrixNode($node)) {
            return 2;
        }
        if (empty($node['children'])) return 1;
        if ($ignoreGridChildren && !empty($node['children'][0]['posisi_grid'])) return 1;
        $max = 0;
        foreach ($node['children'] as $child) {
            $d = getSubtreeDepth($child, $ignoreGridChildren);
            if ($d > $max) $max = $d;
        }
        return $max + 1;
    }
}

if (!function_exists('prepareNodeForModal')) {
    function prepareNodeForModal($node) {
        $copy = $node;
        if (\App\Libraries\SubMatrixHelper::isSubMatrixNode($copy)) {
            return $copy;
        }
        if (!empty($copy['children']) && !empty($copy['children'][0]['posisi_grid'])) {
            $firstCell = $copy['children'][0];
            $copy['tipe_input']     = $firstCell['tipe_input'] ?: 'number';
            $copy['batas_min']      = $firstCell['batas_min'];
            $copy['batas_max']      = $firstCell['batas_max'];
            $copy['satuan_opsi']    = $firstCell['satuan_opsi'];
            $copy['opsi_dropdown']  = $firstCell['opsi_dropdown'] ?? null;
            $copy['step_value']     = $firstCell['step_value'] ?? 'any';
            $copy['rentang_ganda']  = $firstCell['rentang_ganda'] ?? null;
            $copy['target_evaluasi']= $firstCell['target_evaluasi'] ?? '*';
            $copy['is_readonly']    = $firstCell['is_readonly'];
            $copy['is_required']    = $firstCell['is_required'] ?? 0;
            $copy['shift_rule']     = $firstCell['shift_rule'] ?? ($node['shift_rule'] ?? 'all');
            $copy['rumus_otomatis'] = $firstCell['rumus_otomatis'];
            $copy['is_grid_column'] = true;

            $firstStd = trim((string)($firstCell['standar_nilai'] ?? ''));
            $hdrMeta  = \App\Libraries\GridBlockHelper::parseHeaderMeta($firstStd, 'Sample / Label');
            $isInline = $hdrMeta['is_inline'];
            $copy['row_mode']               = 'multi';
            $copy['multi_row_label_mode']   = $isInline ? 'inline' : 'left_col';
            $copy['multi_row_header_label'] = $isInline ? '' : $hdrMeta['label'];
            $copy['multi_row_header_level'] = $isInline ? 0 : (int)$hdrMeta['level'];
            $gridCells = [];
            foreach ($copy['children'] as $gc) {
                if (!empty($gc['posisi_grid'])) {
                    $gridCells[] = [
                        'id'       => (int)($gc['id'] ?? 0),
                        'label'    => (string)$gc['posisi_grid'],
                        'kolom_db' => (string)($gc['kolom_db'] ?? ''),
                    ];
                }
            }
            $copy['multi_row_cells'] = $gridCells;
            $copy['children']        = [];
        } elseif (!empty($copy['children'])) {
            $cleanChildren = [];
            foreach ($copy['children'] as $ch) {
                $cleanChildren[] = prepareNodeForModal($ch);
            }
            $copy['children'] = $cleanChildren;
        }
        return $copy;
    }
}

if (!function_exists('renderRuleBadges')) {
    function renderRuleBadges($node, array $kopBoundSet = []) {
        $badges = '';
        $colDbLow = strtolower(trim((string)($node['kolom_db'] ?? '')));
        if ($colDbLow !== '' && isset($kopBoundSet[$colDbLow])) {
            $badges .= '<span class="badge bg-info text-dark d-inline-block mt-1 me-1" style="font-size:10px;" title="Operator tetap mengisi kolom ini di Form Input, tetapi di History / Excel / PDF otomatis pindah ke Kop Surat"><i class="fas fa-file-invoice"></i> Tampil di Kop Surat</span>';
        }
        $isGridReq = (!empty($node['children'][0]['posisi_grid']) && !empty($node['children'][0]['is_required']) && empty($node['children'][0]['is_readonly']));
        $isLeafReq = (empty($node['children']) && !empty($node['is_required']) && empty($node['is_readonly']));
        if ($isLeafReq || $isGridReq) {
            $badges .= '<span class="badge bg-danger text-white d-inline-block mt-1 me-1" style="font-size:10px;"><i class="fas fa-asterisk"></i> Wajib</span>';
        }
        if (\App\Libraries\SubMatrixHelper::isSubMatrixNode($node)) {
            $smCfg = \App\Libraries\SubMatrixHelper::parseConfig($node);
            $smCols = $smCfg ? $smCfg['col_count'] : 0;
            $smRows = !empty($node['children']) ? count($node['children']) : 0;
            $badges .= '<span class="badge text-white d-inline-block mt-1 me-1" style="font-size:10px; background:#6f42c1;"><i class="fas fa-th"></i> Sub-Matriks ' . $smRows . ' Baris × ' . $smCols . ' Kolom</span>';
        } elseif (!empty($node['children'][0]['posisi_grid'])) {
            $mrCount = 0;
            foreach ($node['children'] as $gc) {
                if (!empty($gc['posisi_grid'])) $mrCount++;
            }
            $mrStd = trim((string)($node['children'][0]['standar_nilai'] ?? ''));
            $mrTag = ($mrStd === \App\Libraries\GridBlockHelper::INLINE_LABEL_MARKER) ? 'Inline' : 'Label Kiri';
            $badges .= '<span class="badge text-white d-inline-block mt-1 me-1" style="font-size:10px; background:#6f42c1;"><i class="fas fa-layer-group"></i> ' . $mrCount . ' Baris (' . $mrTag . ')</span>';
        }
        $sRule = strtolower(trim((string)($node['shift_rule'] ?? ($node['children'][0]['shift_rule'] ?? 'all'))));
        if ($sRule === 'split_abc') {
            $badges .= '<span class="badge bg-primary text-white d-inline-block mt-1 me-1" style="font-size:10px;"><i class="fas fa-columns"></i> 3 Kolom Shift (A | B | C)</span>';
        } elseif ($sRule === 'shift_a') {
            $badges .= '<span class="badge bg-info bg-opacity-25 text-dark border border-info d-inline-block mt-1 me-1" style="font-size:10px;"><i class="fas fa-clock text-primary"></i> 1x/Hari (Shift A)</span>';
        } elseif ($sRule === 'shift_ab') {
            $badges .= '<span class="badge bg-info bg-opacity-25 text-dark border border-info d-inline-block mt-1 me-1" style="font-size:10px;"><i class="fas fa-clock text-primary"></i> Shift A &amp; B</span>';
        } elseif ($sRule === 'shift_bc') {
            $badges .= '<span class="badge bg-info bg-opacity-25 text-dark border border-info d-inline-block mt-1 me-1" style="font-size:10px;"><i class="fas fa-clock text-primary"></i> Shift B &amp; C</span>';
        }
        if (!empty($node['is_exclusive'])) {
            $badges .= '<span class="badge bg-info text-dark d-inline-block mt-1 me-1" style="font-size:10px;"><i class="fas fa-lock"></i> Isi Salah Satu</span>';
        }
        if (!empty($node['standar_dinamis'])) {
            $dyn = is_string($node['standar_dinamis']) ? json_decode($node['standar_dinamis'], true) : $node['standar_dinamis'];
            $lbl = $dyn['label_dropdown'] ?? 'Standar Dinamis';
            $badges .= '<span class="badge bg-warning text-dark d-inline-block mt-1 me-1" style="font-size:10px;"><i class="fas fa-sliders-h"></i> Dropdown: '.esc($lbl).'</span>';
        }
        return $badges ? '<div>'.$badges.'</div>' : '';
    }
}

if (!function_exists('renderActionButtons')) {
    function renderActionButtons($node, $canMovePrev = false, $canMoveNext = false, $isVertical = false, $compactPaired = false) {
        $modalTree = prepareNodeForModal($node);
        $rawJson = htmlspecialchars(json_encode($modalTree), ENT_QUOTES, 'UTF-8');

        $moveBtns = '';
        if ($canMovePrev) {
            $prevIcon  = $isVertical ? 'fa-arrow-up' : 'fa-arrow-left';
            $prevTitle = $isVertical ? 'Geser Urutan ke Atas' : 'Geser Urutan ke Kiri';
            $moveBtns .= '<button type="button" class="btn btn-sm btn-light border text-dark btn-move-param py-0 px-1 me-1" data-id="'.$node['id'].'" data-dir="prev" title="'.$prevTitle.'"><i class="fas '.$prevIcon.'" style="font-size:10px;"></i></button>';
        }
        if ($canMoveNext) {
            $nextIcon  = $isVertical ? 'fa-arrow-down' : 'fa-arrow-right';
            $nextTitle = $isVertical ? 'Geser Urutan ke Bawah' : 'Geser Urutan ke Kanan';
            $moveBtns .= '<button type="button" class="btn btn-sm btn-light border text-dark btn-move-param py-0 px-1 me-1" data-id="'.$node['id'].'" data-dir="next" title="'.$nextTitle.'"><i class="fas '.$nextIcon.'" style="font-size:10px;"></i></button>';
        }

        $isSubMatrix = \App\Libraries\SubMatrixHelper::isSubMatrixNode($node);
        $isPureLeaf  = empty($node['children']);
        $addChildBtn = ($isSubMatrix || $compactPaired)
            ? ''
            : '<button type="button" class="btn btn-sm btn-success btn-add-child py-0 px-1" data-id="'.$node['id'].'" data-name="'.esc($node['nama_parameter']).'" data-table-index="'.($node['table_index'] ?? 1).'" title="Tambah Sub-Parameter di Bawah Ini"><i class="fas fa-plus" style="font-size:10px;"></i></button>';

        $addPairedBtn = (!$isVertical && !$compactPaired && $isPureLeaf && empty($node['standar_dinamis']) && !$isSubMatrix)
            ? ' <button type="button" class="btn btn-sm btn-info text-dark btn-add-paired-box py-0 px-1" data-parent-id="'.($node['parent_id'] ?? '').'" data-after-id="'.$node['id'].'" data-name="'.esc($node['nama_parameter']).'" data-table-index="'.($node['table_index'] ?? 1).'" title="Tambah Kotak Input Sejajar (1 Header, 2+ Kotak Input)"><i class="fas fa-columns" style="font-size:10px;"></i></button>'
            : '';

        return '
        <div class="mt-1" style="white-space: nowrap;">
            '.$moveBtns.$addChildBtn.$addPairedBtn.'
            <button type="button" class="btn btn-sm btn-warning btn-edit-tree text-dark py-0 px-1" data-tree=\''.$rawJson.'\' title="Edit Parameter & Sub-Bagiannya"><i class="fas fa-edit" style="font-size:10px;"></i></button>
            <button type="button" class="btn btn-sm btn-danger btn-delete py-0 px-1" data-id="'.$node['id'].'" title="Hapus"><i class="fas fa-trash-alt" style="font-size:10px;"></i></button>
        </div>';
    }
}

if (!function_exists('renderInputPreview')) {
    function renderInputPreview($leaf) {
        // Jika kolom teks statis (header_only seperti "Start up Checking Item" / "Standard" di Burn In)
        if (($leaf['tipe_input'] ?? '') === 'header_only' || (empty($leaf['kolom_db']) && empty($leaf['tipe_input']))) {
            $txt = !empty($leaf['standar_nilai']) ? $leaf['standar_nilai'] : 'Teks Statis';
            return '<span class="badge bg-secondary mb-1">Teks Statis</span><div class="small fw-semibold text-wrap" style="min-width:120px;">' . nl2br(esc($txt)) . '</div>';
        }

        $html = '<small class="text-primary fw-bold d-block mb-1">[ ' . esc($leaf['kolom_db'] ?: 'Auto DB') . ' ]</small>';

        $units = [];
        if (!empty($leaf['satuan_opsi'])) {
            $decodedUnits = is_string($leaf['satuan_opsi']) ? json_decode($leaf['satuan_opsi'], true) : $leaf['satuan_opsi'];
            if (is_array($decodedUnits)) $units = $decodedUnits;
        }

        $formula = null;
        if (!empty($leaf['rumus_otomatis'])) {
            $formula = is_string($leaf['rumus_otomatis']) ? json_decode($leaf['rumus_otomatis'], true) : $leaf['rumus_otomatis'];
        }

        if ($leaf['tipe_input'] === 'dropdown_ok_ng') {
            $html .= '<select class="form-select form-select-sm text-center" disabled><option>- Pilih -</option><option>OK / V</option><option>NG / X</option></select>';
        } elseif ($leaf['tipe_input'] === 'dropdown_custom') {
            $html .= '<select class="form-select form-select-sm text-center" disabled><option>- Pilihan Khusus -</option></select>';
        } elseif ($leaf['tipe_input'] === 'date') {
            $dCfg  = \App\Libraries\DatePickerHelper::parseConfig($leaf['opsi_dropdown'] ?? null);
            $dDesc = \App\Libraries\DatePickerHelper::describeConfig($dCfg);
            $html .= '<div class="input-group input-group-sm">'
                   . '<span class="input-group-text bg-white px-2"><i class="fas fa-calendar-alt text-primary"></i></span>'
                   . '<input type="text" class="form-control text-center" placeholder="' . esc(\App\Libraries\DatePickerHelper::sampleValue($dCfg)) . '" disabled>'
                   . '</div>'
                   . '<small class="text-primary fw-semibold d-block mt-1" style="font-size:10px;">' . esc($dDesc) . '</small>';
        } elseif ($leaf['tipe_input'] === 'time') {
            $html .= '<input type="time" class="form-control form-control-sm text-center" disabled>';
        } elseif ($leaf['tipe_input'] === 'textarea') {
            $html .= '<textarea class="form-control form-control-sm" rows="2" placeholder="Catatan..." disabled></textarea>';
        } elseif ($leaf['tipe_input'] === 'number') {
            if (!empty($units)) {
                $html .= '<div class="input-group input-group-sm">';
                $html .= '<input type="number" class="form-control text-center" placeholder="Angka" disabled>';
                $html .= '<select class="form-select" style="max-width:75px;" disabled>';
                foreach ($units as $u) {
                    $html .= '<option>'.esc($u['unit'] ?? '').'</option>';
                }
                $html .= '</select></div>';
                foreach ($units as $u) {
                    if (($u['min'] ?? '') !== '' || ($u['max'] ?? '') !== '') {
                        $html .= '<small class="text-danger d-block mt-1" style="font-size:10px;">'.esc($u['unit']).': '.($u['min'] ?? '-∞').' ~ '.($u['max'] ?? '∞').'</small>';
                    }
                }
            } else {
                $html .= '<input type="number" class="form-control form-control-sm text-center" placeholder="Angka" disabled>';
                if (!is_null($leaf['batas_min']) || !is_null($leaf['batas_max'])) {
                    $minTxt = !is_null($leaf['batas_min']) ? (float)$leaf['batas_min'] : 'Bebas';
                    $maxTxt = !is_null($leaf['batas_max']) ? (float)$leaf['batas_max'] : 'Bebas';
                    $html .= '<small class="text-danger fw-semibold d-block mt-1" style="font-size:11px;">Min: '.$minTxt.' | Max: '.$maxTxt.'</small>';
                }
            }
        } else {
            $html .= '<input type="text" class="form-control form-control-sm text-center" placeholder="Data" disabled>';
        }

        if (!empty($formula['type'])) {
            $fLbl = ($formula['type'] === 'ng') ? 'Rumus NG ('.($formula['in_col']??'In').' - '.($formula['out_col']??'Out').')' : 'Rumus Yield %';
            $html .= '<span class="badge bg-secondary d-block mt-1" style="font-size:10px;"><i class="fas fa-calculator"></i> '.esc($fLbl).'</span>';
        } elseif (!empty($leaf['is_readonly'])) {
            $html .= '<span class="badge bg-secondary d-block mt-1" style="font-size:10px;"><i class="fas fa-eye"></i> Read-Only</span>';
        }

        if (!empty($leaf['standar_nilai']) && empty($leaf['posisi_grid'])) {
            $html .= '<small class="text-muted d-block mt-1" style="font-size:10px;">' . esc($leaf['standar_nilai']) . '</small>';
        }
        return $html;
    }
}

if (!function_exists('buildStartupRows')) {
    function buildStartupRows($nodes, $currentCol, $maxDepth, &$verticalRows, &$rowIndex, $isRootLevel = false) {
        $no = 1;
        $sibCount = count($nodes);
        $nodesValues = array_values($nodes);
        foreach ($nodesValues as $nIdx => $node) {
            if (!isset($verticalRows[$rowIndex])) $verticalRows[$rowIndex] = [];

            $rowspan  = countLeaves($node);
            $subDepth = getSubtreeDepth($node);
            $colspan  = max(1, $maxDepth - $currentCol - ($subDepth - 1));

            if ($isRootLevel) {
                $verticalRows[$rowIndex][] = [
                    'type'    => 'no',
                    'no'      => $no++,
                    'rowspan' => $rowspan
                ];
            }

            // Cek apakah node ini adalah Blok Sub-Matriks Menyamping (Multi-Kolom)
            $smCfg = \App\Libraries\SubMatrixHelper::parseConfig($node);
            if ($smCfg !== null) {
                $parentColspan = max(1, $maxDepth - $currentCol - 1);
                $stdColspan    = max(1, $maxDepth - $currentCol - $parentColspan);
                $verticalRows[$rowIndex][] = [
                    'type'      => 'param',
                    'name'      => $node['nama_parameter'],
                    'rowspan'   => $rowspan,
                    'colspan'   => $parentColspan,
                    'can_prev'  => ($nIdx > 0),
                    'can_next'  => ($nIdx < $sibCount - 1),
                    'node_data' => $node
                ];

                // Header Sub-Matriks Tier 1
                $verticalRows[$rowIndex][] = [
                    'type'        => 'submatrix_hdr1',
                    'cfg'         => $smCfg,
                    'std_colspan' => $stdColspan,
                    'std_rowspan' => $smCfg['header_rows'],
                    'node_data'   => $node
                ];
                $rowIndex++;

                // Header Sub-Matriks Tier 2 (jika 2 tingkat seperti LD -> Head A | Head B)
                if ($smCfg['has_groups']) {
                    if (!isset($verticalRows[$rowIndex])) $verticalRows[$rowIndex] = [];
                    $verticalRows[$rowIndex][] = [
                        'type'      => 'submatrix_hdr2',
                        'cfg'       => $smCfg,
                        'node_data' => $node
                    ];
                    $rowIndex++;
                }

                // Baris-baris Data Sub-Matriks (mis. SEARCH HEIGHT, POWER, TIME, FORCE)
                $matrixRows = !empty($node['children']) ? array_values($node['children']) : [];
                if (empty($matrixRows)) {
                    if (!isset($verticalRows[$rowIndex])) $verticalRows[$rowIndex] = [];
                    $verticalRows[$rowIndex][] = [
                        'type'        => 'submatrix_row',
                        'cfg'         => $smCfg,
                        'std_colspan' => $stdColspan,
                        'row_node'    => ['nama_parameter' => '(Belum ada baris)', 'standar_nilai' => '', 'children' => []],
                    ];
                    $rowIndex++;
                } else {
                    foreach ($matrixRows as $mRow) {
                        if (!isset($verticalRows[$rowIndex])) $verticalRows[$rowIndex] = [];
                        $verticalRows[$rowIndex][] = [
                            'type'        => 'submatrix_row',
                            'cfg'         => $smCfg,
                            'std_colspan' => $stdColspan,
                            'row_node'    => $mRow,
                        ];
                        $rowIndex++;
                    }
                }
                continue;
            }

            $verticalRows[$rowIndex][] = [
                'type'      => 'param',
                'name'      => $node['nama_parameter'],
                'rowspan'   => $rowspan,
                'colspan'   => $colspan,
                'can_prev'  => ($nIdx > 0),
                'can_next'  => ($nIdx < $sibCount - 1),
                'node_data' => $node
            ];

            if (empty($node['children'])) {
                $verticalRows[$rowIndex][] = [
                    'type'      => 'input',
                    'node_data' => $node
                ];
                $rowIndex++;
            } else {
                buildStartupRows($node['children'], $currentCol + $colspan, $maxDepth, $verticalRows, $rowIndex, false);
            }
        }
    }
}

if (!function_exists('buildHorizontalHeaders')) {
    function buildHorizontalHeaders($nodes, $level, &$headerRows, &$headerLeaves, $maxDepth) {
        if (!isset($headerRows[$level])) $headerRows[$level] = [];
        $nodesValues = array_values($nodes);
        $sibCount    = count($nodesValues);
        $nIdx        = 0;

        while ($nIdx < $sibCount) {
            $node            = $nodesValues[$nIdx];
            $hasGridChildren = (!empty($node['children']) && !empty($node['children'][0]['posisi_grid']));
            $isPureLeaf      = empty($node['children']);
            $isHeaderLeaf    = ($isPureLeaf || $hasGridChildren);

            // Gabungkan otomatis 2+ leaf sejajar berurutan dengan nama sama persis (1 header, 2+ kotak input kompak)
            if ($isPureLeaf && empty($node['standar_dinamis'])) {
                $normCur = preg_replace('/\s+/', ' ', trim((string)($node['nama_parameter'] ?? '')));
                if ($normCur !== '') {
                    $run = [$node];
                    $j   = $nIdx + 1;
                    while ($j < $sibCount) {
                        $nxt = $nodesValues[$j];
                        if (!empty($nxt['children']) || !empty($nxt['standar_dinamis'])) {
                            break;
                        }
                        $normNxt = preg_replace('/\s+/', ' ', trim((string)($nxt['nama_parameter'] ?? '')));
                        if ($normNxt !== $normCur) {
                            break;
                        }
                        $run[] = $nxt;
                        $j++;
                    }
                    if (count($run) >= 2) {
                        $startLeaf = count($headerLeaves);
                        $rowspan   = max(1, $maxDepth - $level);
                        $headerRows[$level][] = [
                            'name'            => $node['nama_parameter'],
                            'colspan'         => count($run),
                            'rowspan'         => $rowspan,
                            'start_leaf'      => $startLeaf,
                            'is_grid'         => false,
                            'is_paired_group' => true,
                            'paired_nodes'    => $run,
                            'can_prev'        => ($nIdx > 0),
                            'can_next'        => ($j < $sibCount),
                            'node_data'       => $node,
                        ];
                        foreach ($run as $rOffset => $rNode) {
                            $absIdx = $nIdx + $rOffset;
                            $rNode['_is_paired_leaf'] = true;
                            $rNode['_can_prev']       = ($absIdx > 0);
                            $rNode['_can_next']       = ($absIdx < $sibCount - 1);
                            $headerLeaves[]           = $rNode;
                        }
                        $nIdx = $j;
                        continue;
                    }
                }
            }

            $colspan   = countLeaves($node, true);
            $subDepth  = getSubtreeDepth($node, true);
            $rowspan   = max(1, ($maxDepth - $level) - ($subDepth - 1));
            $startLeaf = count($headerLeaves);

            $headerRows[$level][] = [
                'name'       => $node['nama_parameter'],
                'colspan'    => $colspan,
                'rowspan'    => $rowspan,
                'start_leaf' => $startLeaf,
                'is_grid'    => $hasGridChildren,
                'can_prev'   => ($nIdx > 0),
                'can_next'   => ($nIdx < $sibCount - 1),
                'node_data'  => $node
            ];

            if ($isHeaderLeaf) {
                $headerLeaves[] = $node;
            } else {
                buildHorizontalHeaders($node['children'], $level + $rowspan, $headerRows, $headerLeaves, $maxDepth);
            }
            $nIdx++;
        }
    }
}

$vbHistCfgResolved = \App\Libraries\StartupHistoryConfig::resolve($revision ?? null, (string)($kategori_form ?? ''));
$vbKopBoundSet     = array_flip(\App\Libraries\StartupHistoryConfig::getKopBoundParamCols($vbHistCfgResolved));
?>

<div class="card border-primary shadow">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h5 class="m-0 font-weight-bold">
            <i class="fas fa-table"></i> Visual Builder - <?= strtoupper($process_code) ?> 
            (Revisi <?= esc($revision['revisi']) ?>)
            <?php if (isset($isLatestRevision) && !$isLatestRevision): ?>
                <span class="badge bg-secondary ms-1">ARSIP</span>
            <?php endif; ?>
        </h5>
        <div class="d-flex align-items-center flex-wrap gap-2">
            <?php if (!empty($slotStats)): ?>
                <?php
                $isUnlimitedSlot = !empty($slotStats['unlimited']);
                $ovCount = (int)($slotStats['overflow_count'] ?? 0);
                ?>
                <span class="badge bg-light text-dark border" title="Kapasitas <?= esc($slotStats['max_par_label']) ?> (Kolom sistem terproteksi: <?= esc($slotStats['reserved_label']) ?>)">
                    <i class="fas fa-database text-primary"></i>
                    Slot DB: <b><?= (int)$slotStats['used_slots'] ?></b> Terpakai
                    <?php if ($isUnlimitedSlot): ?>
                        <span class="text-success fw-bold">&bull; Unlimited (&infin;)</span><?= $ovCount > 0 ? ' <small class="text-muted">(+' . $ovCount . ' JSON)</small>' : '' ?>
                    <?php else: ?>
                        / <?= (int)$slotStats['max_slots'] ?>
                    <?php endif; ?>
                </span>
            <?php endif; ?>
            <span class="badge bg-warning text-dark border border-dark">
                Kategori: <?= strtoupper($kategori_form === 'startup_horizontal' ? 'STARTUP (MENDATAR)' : ($kategori_form === 'startup' ? 'STARTUP (MENURUN)' : $kategori_form)) ?>
            </span>
        </div>
    </div>
    
    <div class="card-body">
        <?php if (isset($isLatestRevision) && !$isLatestRevision): ?>
            <div class="alert alert-warning border-warning d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div>
                    <i class="fas fa-history me-1"></i>
                    <b>Mode Lihat Revisi Arsip (Revisi <?= esc($revision['revisi']) ?>):</b>
                    Anda sedang membuka versi revisi terdahulu. Revisi aktif terbaru saat ini adalah <b>Revisi <?= esc($latestRevision['revisi'] ?? '-') ?></b>.
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-warning fw-bold text-dark btn-restore-revision" data-source-id="<?= (int)$revision['id'] ?>" data-rev="<?= esc($revision['revisi']) ?>">
                        <i class="fas fa-undo"></i> Salin Struktur Ini ke Revisi Aktif
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-dark btn-back-latest-rev" data-latest-id="<?= (int)($latestRevision['id'] ?? 0) ?>">
                        <i class="fas fa-arrow-right"></i> Kembali ke Revisi Aktif
                    </button>
                </div>
            </div>
        <?php endif; ?>

        <?php
        $vbPresetCfg = !empty($revision['preset_config'])
            ? (is_string($revision['preset_config']) ? json_decode($revision['preset_config'], true) : $revision['preset_config'])
            : null;
        ?>
        <?php if (!empty($vbPresetCfg['enabled']) && !empty($vbPresetCfg['options'])): ?>
            <div class="alert alert-info py-2 px-3 mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2 small">
                <div>
                    <i class="fas fa-layer-group text-primary me-1"></i>
                    <b>Preset Varian Aktif (<?= esc(!empty($vbPresetCfg['label_dropdown']) ? $vbPresetCfg['label_dropdown'] : 'Pilih Varian') ?>):</b>
                    <?php foreach ($vbPresetCfg['options'] as $vOpt): ?>
                        <span class="badge bg-primary me-1"><?= esc($vOpt['name'] ?? '-') ?></span>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="btn btn-xs btn-outline-primary fw-bold py-0 px-2" onclick="$('#btnOpenPresetConfig').trigger('click');">
                    <i class="fas fa-sliders-h"></i> Edit Preset Varian
                </button>
            </div>
        <?php elseif (!empty($vbPresetCfg['options'])): ?>
            <div class="alert alert-secondary py-2 px-3 mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2 small">
                <div>
                    <i class="fas fa-layer-group text-secondary me-1"></i>
                    <b>Preset Varian Tersimpan — Nonaktif Sementara<?= !empty($vbPresetCfg['label_dropdown']) ? ' (' . esc($vbPresetCfg['label_dropdown']) . ')' : '' ?>:</b>
                    <?php foreach ($vbPresetCfg['options'] as $vOpt): ?>
                        <span class="badge bg-secondary me-1"><?= esc($vOpt['name'] ?? '-') ?></span>
                    <?php endforeach; ?>
                    <span class="text-muted ms-1">(Data varian aman tersimpan, tidak tampil di Input Operator)</span>
                </div>
                <button type="button" class="btn btn-xs btn-outline-dark fw-bold py-0 px-2" onclick="$('#btnOpenPresetConfig').trigger('click');">
                    <i class="fas fa-toggle-on"></i> Aktifkan / Edit Preset
                </button>
            </div>
        <?php endif; ?>

        <?php if (empty($treeParams)): ?>
            <div class="alert alert-warning text-center">
                Belum ada parameter. Silakan klik tombol <b>"Tambah Parameter Utama"</b>.
            </div>

        <?php elseif ($kategori_form === 'startup'): ?>
            <!-- ========================================================== -->
            <!-- ENGINE 1: STARTUP MENURUN (TABEL VERTIKAL)                 -->
            <!-- ========================================================== -->
            <?php
            $verticalRows = [];
            $rowIndex = 0;
            buildStartupRows($treeParams, 0, $maxTableDepth, $verticalRows, $rowIndex, true);

            $vbHasSplitAbc = false;
            foreach ($verticalRows as $vrCheck) {
                foreach ($vrCheck as $vcCheck) {
                    if ($vcCheck['type'] === 'input' && strtolower(trim((string)($vcCheck['node_data']['shift_rule'] ?? ''))) === 'split_abc') {
                        $vbHasSplitAbc = true;
                        break 2;
                    }
                }
            }
            $vbLayoutInfo  = \App\Libraries\SubMatrixHelper::analyzeStartupLayout($treeParams, $vbHasSplitAbc);
            $vbDataColSpan = $vbLayoutInfo['data_span'];
            $vbHasSubMat   = $vbLayoutInfo['has_sub_matrix'];
            $vbPrevRowSplit = false;
            ?>

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <h6 class="fw-bold text-dark m-0">
                        <i class="fas fa-list-ul text-primary"></i> Tabel Utama Startup
                    </h6>
                    <span class="badge bg-primary">
                        <i class="fas fa-arrows-alt-v"></i> Menurun (Vertikal Checklist)
                    </span>
                </div>
                <div class="d-flex gap-2">
                    <button type="button"
                            class="btn btn-sm btn-outline-primary btn-edit-table-type py-0 px-2 fw-semibold"
                            data-table-index="1"
                            data-table-name="Tabel Utama Startup"
                            data-current-type="vertical"
                            data-kategori="startup"
                            data-grid-header="Sample / Label"
                            data-grid-rows="[]"
                            data-col-mode="suffix"
                            title="Ubah tipe layout tabel ini (Menurun Vertikal / Mendatar 1 Baris / Matriks Grid 2D) tanpa membuat ulang parameter">
                        <i class="fas fa-exchange-alt"></i> Edit Tipe Tabel
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered align-middle text-center">
                    <thead class="table-secondary text-dark">
                        <tr>
                            <th width="5%">No</th>
                            <th colspan="<?= max(1, $maxTableDepth - 1) ?>">Start up Check Item</th>
                            <?php if ($maxTableDepth > 1): ?>
                                <th>Standard</th>
                            <?php endif; ?>
                            <th colspan="<?= $vbDataColSpan ?>" width="<?= ($vbHasSplitAbc || $vbHasSubMat) ? '45%' : '24%' ?>">
                                <?php if ($vbHasSubMat && $vbHasSplitAbc): ?>
                                    Hasil Start Up (Sub-Matriks &amp; 3 Kolom A-B-C)
                                <?php elseif ($vbHasSubMat): ?>
                                    Hasil Start Up (Multi-Kolom Sub-Matriks)
                                <?php elseif ($vbHasSplitAbc): ?>
                                    Hasil Start Up (Otomatis 1 Kolom / 3 Kolom A-B-C)
                                <?php else: ?>
                                    Data
                                <?php endif; ?>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($verticalRows as $r): ?>
                            <?php
                            $vbCurRowSplit = false;
                            foreach ($r as $cTest) {
                                if ($cTest['type'] === 'input' && strtolower(trim((string)($cTest['node_data']['shift_rule'] ?? ''))) === 'split_abc') {
                                    $vbCurRowSplit = true;
                                    break;
                                }
                            }
                            ?>
                            <?php if ($vbHasSplitAbc && $vbCurRowSplit && !$vbPrevRowSplit): ?>
                                <?php $vbAbcSpans = \App\Libraries\SubMatrixHelper::calcCellSpans(3, $vbDataColSpan); ?>
                                <tr class="table-warning fw-bold text-dark">
                                    <td colspan="<?= $maxTableDepth + 1 ?>" class="bg-light text-end small text-muted fst-italic pe-3">
                                        <i class="fas fa-magic text-primary me-1"></i> Baris pemisah Shift disisipkan otomatis oleh sistem:
                                    </td>
                                    <td colspan="<?= $vbAbcSpans[0] ?>">A</td>
                                    <td colspan="<?= $vbAbcSpans[1] ?>">B</td>
                                    <td colspan="<?= $vbAbcSpans[2] ?>">C</td>
                                </tr>
                            <?php endif; ?>
                            <?php $vbPrevRowSplit = $vbCurRowSplit; ?>
                            <tr>
                                <?php foreach ($r as $cell): ?>
                                    <?php if ($cell['type'] === 'no'): ?>
                                        <td rowspan="<?= $cell['rowspan'] ?>" class="bg-light fw-bold"><?= $cell['no'] ?></td>
                                    <?php elseif ($cell['type'] === 'param'): ?>
                                        <?php $isMultiParam = str_contains((string)$cell['name'], "\n"); ?>
                                        <td rowspan="<?= $cell['rowspan'] ?>" colspan="<?= $cell['colspan'] ?>" class="p-2 <?= $isMultiParam ? 'text-start' : '' ?>">
                                            <div class="fw-semibold"<?= $isMultiParam ? ' style="line-height: 1.45;"' : '' ?>><?= nl2br(esc($cell['name'])) ?></div>
                                            <?php if (!empty($cell['node_data']['standar_nilai']) && \App\Libraries\SubMatrixHelper::isSubMatrixNode($cell['node_data'])): ?>
                                                <div class="small text-muted fst-italic mt-1" style="line-height: 1.4;"><?= nl2br(esc($cell['node_data']['standar_nilai'])) ?></div>
                                            <?php endif; ?>
                                            <?= renderRuleBadges($cell['node_data'], $vbKopBoundSet) ?>
                                            <?= renderActionButtons($cell['node_data'], !empty($cell['can_prev']), !empty($cell['can_next']), true) ?>
                                        </td>
                                    <?php elseif ($cell['type'] === 'submatrix_hdr1'): ?>
                                        <?php
                                        $smTiers = \App\Libraries\SubMatrixHelper::buildHeaderTiers($cell['cfg'], $vbDataColSpan);
                                        $stdHdrTxt = $cell['cfg']['std_header'] !== '' ? $cell['cfg']['std_header'] : 'Parameter';
                                        ?>
                                        <td rowspan="<?= $cell['std_rowspan'] ?>" colspan="<?= $cell['std_colspan'] ?>" class="fw-bold small" style="background:#efe8ff; color:#4b2991;">
                                            <?= esc($stdHdrTxt) ?>
                                        </td>
                                        <?php foreach ($smTiers['tier1'] as $th1): ?>
                                            <td colspan="<?= $th1['colspan'] ?>" rowspan="<?= $th1['rowspan'] ?>" class="fw-bold small" style="background:#e7f1ff; color:#0b4ea2;">
                                                <?= esc($th1['label']) ?>
                                            </td>
                                        <?php endforeach; ?>
                                    <?php elseif ($cell['type'] === 'submatrix_hdr2'): ?>
                                        <?php $smTiers2 = \App\Libraries\SubMatrixHelper::buildHeaderTiers($cell['cfg'], $vbDataColSpan); ?>
                                        <?php foreach ($smTiers2['tier2'] as $th2): ?>
                                            <td colspan="<?= $th2['colspan'] ?>" class="fw-semibold small" style="background:#f3f7ff; color:#1d3557;">
                                                <?= esc($th2['label']) ?>
                                            </td>
                                        <?php endforeach; ?>
                                    <?php elseif ($cell['type'] === 'submatrix_row'): ?>
                                        <?php
                                        $smRowNode  = $cell['row_node'];
                                        $smCols     = $cell['cfg']['columns'];
                                        $smSpans    = \App\Libraries\SubMatrixHelper::calcCellSpans(count($smCols), $vbDataColSpan);
                                        $smCells    = \App\Libraries\SubMatrixHelper::mapRowCells($smRowNode, $smCols);
                                        ?>
                                        <?php $isMultiSmRow = str_contains((string)($smRowNode['nama_parameter'] ?? ''), "\n"); ?>
                                        <td colspan="<?= $cell['std_colspan'] ?>" class="p-2 fw-semibold bg-white <?= $isMultiSmRow ? 'text-start' : '' ?>">
                                            <div<?= $isMultiSmRow ? ' style="line-height: 1.4;"' : '' ?>><?= nl2br(esc($smRowNode['nama_parameter'] ?? '-')) ?></div>
                                            <?php if (!empty($smRowNode['standar_nilai'])): ?>
                                                <small class="text-muted d-block"><?= nl2br(esc($smRowNode['standar_nilai'])) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <?php foreach ($smCols as $cIdx => $colDef): ?>
                                            <?php $cNode = $smCells[$cIdx] ?? null; ?>
                                            <td colspan="<?= $smSpans[$cIdx] ?>" class="p-1 bg-light">
                                                <?= $cNode ? renderInputPreview($cNode) : '<span class="text-muted small">-</span>' ?>
                                            </td>
                                        <?php endforeach; ?>
                                    <?php elseif ($cell['type'] === 'input'): ?>
                                        <?php if ($vbHasSplitAbc && $vbCurRowSplit): ?>
                                            <?php $vbAbcSpansI = \App\Libraries\SubMatrixHelper::calcCellSpans(3, $vbDataColSpan); ?>
                                            <?php foreach (['A', 'B', 'C'] as $sI => $sLbl): ?>
                                                <td colspan="<?= $vbAbcSpansI[$sI] ?>" class="p-2 bg-light">
                                                    <div class="badge bg-primary bg-opacity-10 text-primary border border-primary mb-1" style="font-size:9px;">Kolom <?= $sLbl ?></div>
                                                    <?= renderInputPreview($cell['node_data']) ?>
                                                </td>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <td colspan="<?= $vbDataColSpan ?>" class="p-2 bg-light">
                                                <?= renderInputPreview($cell['node_data']) ?>
                                            </td>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>
            <!-- ========================================================================= -->
            <!-- ENGINE 2 & 3: STARTUP MENDATAR, PRODUCTION, & FOREGOING (MATRIKS GRID)    -->
            <!-- ========================================================================= -->
            <?php
            $tablesMap = [];
            foreach ($treeParams as $node) {
                $tIdx = !empty($node['table_index']) ? (int)$node['table_index'] : 1;
                $tablesMap[$tIdx][] = $node;
            }
            ksort($tablesMap);
            $isMultiTable = (count($tablesMap) > 1);

            // Baca konfigurasi Lipat / Tumpuk Tabel (stacked_tables) & Multi-Halaman dari history_config JSON
            $vbHistCfgRaw = $revision['history_config'] ?? null;
            $vbHistCfgArr = is_string($vbHistCfgRaw) ? json_decode($vbHistCfgRaw, true) : (is_array($vbHistCfgRaw) ? $vbHistCfgRaw : []);
            $vbStackedMap = (is_array($vbHistCfgArr) && isset($vbHistCfgArr['stacked_tables']) && is_array($vbHistCfgArr['stacked_tables']))
                ? $vbHistCfgArr['stacked_tables']
                : [];
            $vbMpCfg      = \App\Libraries\StartupHistoryConfig::normalizeMultiPageConfig(
                is_array($vbHistCfgArr) ? ($vbHistCfgArr['multi_page_config'] ?? null) : null,
                (string)($process_code ?? '')
            );
            $vbMpSplitOn  = !empty($vbMpCfg['enabled']) && !empty($vbMpCfg['split_tables_as_pages']);
            $vbMpMode     = (string)($vbMpCfg['excel_mode'] ?? 'same_sheet');
            $vbMpTblMeta  = is_array($vbMpCfg['table_pages'] ?? null) ? $vbMpCfg['table_pages'] : [];

            // Daftar grup induk pada Tabel 1 yang dapat menjadi target lipatan untuk Tabel 2, 3, dst.
            $vbTable1Groups = [];
            foreach (($tablesMap[1] ?? []) as $t1Root) {
                $rName = trim((string)($t1Root['nama_parameter'] ?? ''));
                if ($rName !== '') {
                    $vbTable1Groups[] = [
                        'name'     => $rName,
                        'leaf_cnt' => countLeaves($t1Root, true),
                    ];
                }
            }
            $vbTable1GroupsJson = htmlspecialchars(json_encode($vbTable1Groups, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
            ?>

            <?php foreach ($tablesMap as $tIdx => $currentTree): ?>
                <?php
                $headerMaxDepth = 0;
                foreach ($currentTree as $node) {
                    $d = getSubtreeDepth($node, true);
                    if ($d > $headerMaxDepth) $headerMaxDepth = $d;
                }
                $headerMaxDepth = max(1, $headerMaxDepth);

                $headerRows = [];
                $headerLeaves = [];
                buildHorizontalHeaders($currentTree, 0, $headerRows, $headerLeaves, $headerMaxDepth);
                ksort($headerRows);

                $defaultGridHdr    = ($kategori_form === 'foregoing') ? 'Pos' : 'Sample / Label';
                $gridAnalysis      = \App\Libraries\GridBlockHelper::analyzeTable($headerLeaves, $defaultGridHdr);
                $labelEmitPlan     = \App\Libraries\GridBlockHelper::resolveLabelEmitPlan($gridAnalysis, $headerRows);
                $labelEmitLevels   = $labelEmitPlan['emit_levels'] ?? [];
                $labelLevelChoices = $labelEmitPlan['level_choices'] ?? [];
                $hasAnyGrid        = !empty($gridAnalysis['has_any_grid']);
                $gridTotalRows     = max(1, (int)($gridAnalysis['total_rows'] ?? 1));
                $colSpecs          = $gridAnalysis['col_specs'] ?? [];
                $labelColsBefore   = $gridAnalysis['label_cols_before'] ?? [];
                $gridRowNames      = $gridAnalysis['legacy_grid_rows'] ?? [];
                $firstGridLeafIdx  = $gridAnalysis['legacy_first_grid_idx'];
                $gridHeaderLabel   = $gridAnalysis['legacy_grid_header'] ?: $defaultGridHdr;
                $gridHeaderLevel   = (int)($gridAnalysis['legacy_grid_level'] ?? 0);
                $hasSuffixGridCol  = !empty($gridAnalysis['has_suffix_cols']);

                $detectedTableType = $hasAnyGrid ? 'matrix' : 'horizontal';
                $detectedColMode   = ($hasAnyGrid && !$hasSuffixGridCol) ? 'sequential' : 'suffix';
                $gridRowsAttrJson  = htmlspecialchars(json_encode($gridRowNames), ENT_QUOTES, 'UTF-8');
                $tblDisplayName    = $currentTree[0]['nama_parameter'] ?? ('Bagian ' . $tIdx);
                $stackParentGroup  = trim((string)($vbStackedMap[(string)$tIdx]['parent_group'] ?? ''));
                $tblPageNum        = \App\Libraries\StartupHistoryConfig::getTablePageNumber(
                    is_array($vbHistCfgArr) ? $vbHistCfgArr : [],
                    $tIdx,
                    $vbStackedMap
                );
                $isSplitPageTbl    = ($tIdx >= 2 && $stackParentGroup === '' && $tblPageNum >= 2);
                $tblPageMeta       = $vbMpTblMeta[(string)$tIdx] ?? [];
                $tblPageLabel      = trim((string)($tblPageMeta['label'] ?? ''));
                $tblPageTitle      = trim((string)($tblPageMeta['custom_title'] ?? ''));
                $tblPageModeAttr   = $isSplitPageTbl ? $vbMpMode : '';
                ?>

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2 <?= ($isMultiTable && $tIdx > 1) ? 'mt-4 pt-3 border-top' : '' ?>">
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <h6 class="fw-bold text-dark m-0">
                            <i class="fas fa-table text-primary"></i> Tabel <?= $tIdx ?>: <?= esc($tblDisplayName) ?>
                        </h6>
                        <?php if ($detectedTableType === 'matrix'): ?>
                            <span class="badge bg-info text-dark">
                                <i class="fas fa-th"></i> Matriks 2D (<?= $gridTotalRows ?> Baris)
                            </span>
                        <?php else: ?>
                            <span class="badge bg-secondary">
                                <i class="fas fa-grip-horizontal"></i> Mendatar (1 Baris)
                            </span>
                        <?php endif; ?>
                        <?php if ($tIdx >= 2 && $stackParentGroup !== ''): ?>
                            <span class="badge bg-warning text-dark border border-warning" title="Di History Web, Export Excel, dan Export PDF, tabel ini dilipat menumpuk tepat di bawah grup <?= esc($stackParentGroup) ?> (Tabel 1)">
                                <i class="fas fa-layer-group"></i> Dilipat di bawah: <?= esc($stackParentGroup) ?> (History/Excel)
                            </span>
                        <?php elseif ($isSplitPageTbl): ?>
                            <span class="badge bg-primary text-white" title="Di History Web tampil di bawah Halaman 1; di Export Excel & PDF dipisah ke Halaman <?= $tblPageNum ?>">
                                <i class="fas fa-copy"></i> Halaman <?= $tblPageNum ?><?= $tblPageLabel !== '' ? (': ' . esc($tblPageLabel)) : '' ?> (<?= $vbMpMode === 'separate_sheet' ? 'Tab Excel Berbeda' : 'Sheet Sama — Bolak-Balik' ?>)
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <button type="button"
                                class="btn btn-sm btn-outline-primary btn-edit-table-type py-0 px-2 fw-semibold"
                                data-table-index="<?= $tIdx ?>"
                                data-table-name="<?= esc($tblDisplayName) ?>"
                                data-current-type="<?= $detectedTableType ?>"
                                data-kategori="<?= esc($kategori_form) ?>"
                                data-grid-header="<?= esc($gridHeaderLabel) ?>"
                                data-grid-level="<?= $gridHeaderLevel ?>"
                                data-grid-rows="<?= $gridRowsAttrJson ?>"
                                data-col-mode="<?= $detectedColMode ?>"
                                data-stack-group="<?= esc($stackParentGroup) ?>"
                                data-table1-groups="<?= $vbTable1GroupsJson ?>"
                                data-page-mode="<?= esc($tblPageModeAttr) ?>"
                                data-page-num="<?= $tblPageNum ?>"
                                data-page-label="<?= esc($tblPageLabel) ?>"
                                data-page-title="<?= esc($tblPageTitle) ?>"
                                title="Ubah tipe layout, atur lipat/tumpuk, atau atur Halaman untuk Tabel <?= $tIdx ?>">
                            <i class="fas fa-exchange-alt"></i> Edit Tipe Tabel
                        </button>
                        <button type="button"
                                class="btn btn-sm btn-outline-dark btn-move-params-table py-0 px-2 fw-semibold"
                                data-table-index="<?= $tIdx ?>"
                                data-table-name="<?= esc($tblDisplayName) ?>"
                                data-current-type="<?= $detectedTableType ?>"
                                title="Pindahkan satu atau beberapa parameter dari Tabel <?= $tIdx ?> ke tabel lain atau ke tabel baru">
                            <i class="fas fa-share-square"></i> Pindah Parameter
                        </button>
                        <?php if ($isMultiTable): ?>
                            <button type="button" class="btn btn-sm btn-outline-success btn-add-child py-0 px-2" data-id="" data-name="" data-table-index="<?= $tIdx ?>">
                                <i class="fas fa-plus"></i> Tambah Parameter di Tabel <?= $tIdx ?>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger btn-delete-table py-0 px-2" data-table-index="<?= $tIdx ?>" data-table-name="<?= esc($tblDisplayName) ?>" title="Hapus Seluruh Tabel <?= $tIdx ?>">
                                <i class="fas fa-trash-alt"></i> Hapus Tabel <?= $tIdx ?>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($kategori_form === 'foregoing' && !$hasAnyGrid): ?>
                    <div class="mb-2 d-flex justify-content-end">
                        <button type="button" class="btn btn-sm btn-dark btn-add-matrix-row" data-rows='[]' data-table-index="<?= $tIdx ?>">
                            <i class="fas fa-list-ol"></i> + Tambah Baris Posisi (X, Y, Z, θ)
                        </button>
                    </div>
                <?php endif; ?>

                <div class="table-responsive mb-4">
                    <table class="table table-bordered align-middle text-center" style="white-space: nowrap; min-width: 100%;">
                        <thead class="table-dark">
                            <?php $emittedLabelCols = []; ?>
                            <?php foreach ($headerRows as $level => $row): ?>
                                <tr>
                                    <?php
                                    foreach ($row as $col):
                                        $sLeaf    = (int)($col['start_leaf'] ?? 0);
                                        $origSpan = (int)$col['colspan'];
                                        $targetEmitLvl = (int)($labelEmitLevels[$sLeaf] ?? 0);
                                        if (isset($labelColsBefore[$sLeaf]) && empty($emittedLabelCols[$sLeaf]) && (int)$level === $targetEmitLvl):
                                            $emittedLabelCols[$sLeaf] = true;
                                            $lblMeta     = $labelColsBefore[$sLeaf];
                                            $isPrimary   = ($sLeaf === $firstGridLeafIdx && count($labelColsBefore) === 1);
                                            $rowsJson    = htmlspecialchars(json_encode($lblMeta['labels'], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                                            $choicesJson = htmlspecialchars(json_encode($labelLevelChoices[$sLeaf] ?? [], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                                            $curLvlAttr  = (int)($lblMeta['header_level'] ?? 0);
                                            $rawStdAttr  = (string)($lblMeta['raw_standar_nilai'] ?? '');
                                    ?>
                                            <th rowspan="<?= max(1, $headerMaxDepth - $level) ?>" class="align-middle bg-secondary p-2">
                                                <div class="d-flex justify-content-center align-items-center gap-1">
                                                    <span><?= esc($lblMeta['header_label']) ?></span>
                                                    <button type="button"
                                                            class="btn btn-sm btn-warning text-dark py-0 px-1 btn-edit-matrix-header"
                                                            data-label="<?= esc($lblMeta['header_label']) ?>"
                                                            data-level="<?= $curLvlAttr ?>"
                                                            data-raw-std="<?= esc($rawStdAttr) ?>"
                                                            data-table-index="<?= $tIdx ?>"
                                                            data-is-multi-group="<?= count($labelColsBefore) > 1 ? '1' : '0' ?>"
                                                            data-level-choices="<?= $choicesJson ?>"
                                                            title="Ubah Nama &amp; Tingkat Header Kolom Ini (Misal: masukkan Sample ke Tingkat 2 di bawah Measuring)">
                                                        <i class="fas fa-edit" style="font-size:10px;"></i>
                                                    </button>
                                                </div>
                                                <?php if ($isPrimary): ?>
                                                    <button type="button" class="btn btn-xs btn-success mt-2 py-0 px-2 btn-add-matrix-row" data-rows='<?= $rowsJson ?>' data-table-index="<?= $tIdx ?>" title="Tambah Baris Baru (Misal: Y)">
                                                        <i class="fas fa-plus"></i> Tambah Baris
                                                    </button>
                                                <?php endif; ?>
                                            </th>
                                    <?php
                                        endif;
                                        $extraInside = \App\Libraries\GridBlockHelper::countExtraLabelColsInside($gridAnalysis, $sLeaf, $origSpan, (int)$level, $labelEmitLevels);
                                    ?>
                                        <?php if (!empty($col['is_paired_group'])): ?>
                                            <?php
                                            $pNodes = $col['paired_nodes'] ?? [];
                                            $lastPNode = !empty($pNodes) ? end($pNodes) : $col['node_data'];
                                            ?>
                                            <th colspan="<?= $origSpan + $extraInside ?>" rowspan="<?= $col['rowspan'] ?>" class="p-2 align-middle" data-param-id="<?= (int)($col['node_data']['id'] ?? 0) ?>" data-param-name="<?= esc(trim((string)($col['name'] ?? ''))) ?>" data-col-db="">
                                                <div>
                                                    <?= nl2br(esc($col['name'])) ?>
                                                    <span class="badge bg-info text-dark ms-1" style="font-size:9.5px;"><?= count($pNodes) ?> Kotak</span>
                                                </div>
                                                <div class="mt-1" style="white-space:nowrap;">
                                                    <button type="button" class="btn btn-sm btn-info text-dark btn-add-paired-box py-0 px-2"
                                                            data-parent-id="<?= esc((string)($col['node_data']['parent_id'] ?? '')) ?>"
                                                            data-after-id="<?= (int)($lastPNode['id'] ?? 0) ?>"
                                                            data-name="<?= esc((string)($col['name'] ?? '')) ?>"
                                                            data-table-index="<?= (int)($col['node_data']['table_index'] ?? $tIdx) ?>"
                                                            title="Tambah Kotak Input Sejajar Lagi di Bawah Header Ini">
                                                        <i class="fas fa-plus" style="font-size:9px;"></i> Kotak
                                                    </button>
                                                </div>
                                            </th>
                                        <?php else: ?>
                                            <th colspan="<?= $origSpan + $extraInside ?>" rowspan="<?= $col['rowspan'] ?>" class="p-2 align-middle" data-param-id="<?= (int)($col['node_data']['id'] ?? 0) ?>" data-param-name="<?= esc(trim((string)($col['name'] ?? ''))) ?>" data-col-db="<?= esc(strtolower(trim((string)($col['node_data']['kolom_db'] ?? '')))) ?>">
                                                <?= nl2br(esc($col['name'])) ?>
                                                <?= renderRuleBadges($col['node_data'], $vbKopBoundSet) ?>
                                                <?= renderActionButtons($col['node_data'], !empty($col['can_prev']), !empty($col['can_next']), false) ?>
                                            </th>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </thead>
                        <tbody>
                            <?php if (!$hasAnyGrid): ?>
                                <tr>
                                    <?php foreach ($headerLeaves as $leaf): ?>
                                        <?php if (!empty($leaf['_is_paired_leaf'])): ?>
                                            <td class="p-2 bg-light align-top" style="min-width:110px;">
                                                <?= renderInputPreview($leaf) ?>
                                                <?= renderRuleBadges($leaf, $vbKopBoundSet) ?>
                                                <?= renderActionButtons($leaf, !empty($leaf['_can_prev']), !empty($leaf['_can_next']), false, true) ?>
                                            </td>
                                        <?php else: ?>
                                            <td class="p-3 bg-light">
                                                <?= renderInputPreview($leaf) ?>
                                            </td>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </tr>
                            <?php else: ?>
                                <?php $isSingleLeftGroup = (count($labelColsBefore) === 1); ?>
                                <?php for ($vRow = 0; $vRow < $gridTotalRows; $vRow++): ?>
                                    <tr>
                                        <?php foreach ($headerLeaves as $hIdx => $hLeaf): ?>
                                            <?php
                                            if (isset($labelColsBefore[$hIdx]['slot_map'][$vRow])):
                                                $lblSlot   = $labelColsBefore[$hIdx]['slot_map'][$vRow];
                                                $lblSpan   = (int)$lblSlot['rowspan'];
                                                $lblRowIdx = (int)$lblSlot['row_idx'];
                                                $lblText   = (string)$lblSlot['label'];
                                                $lblCount  = (int)$labelColsBefore[$hIdx]['row_count'];
                                                $showTools = ($isSingleLeftGroup && $hIdx === $firstGridLeafIdx);
                                            ?>
                                                <td<?= $lblSpan > 1 ? ' rowspan="' . $lblSpan . '"' : '' ?> class="fw-bold bg-secondary text-white px-3 py-2 align-middle" data-grid-row="<?= esc(trim($lblText)) ?>">
                                                    <div class="fs-6 <?= $showTools ? 'mb-1' : '' ?>"><?= esc($lblText) ?></div>
                                                    <?php if ($showTools): ?>
                                                        <div class="btn-group btn-group-sm">
                                                            <?php if ($lblRowIdx > 0): ?>
                                                                <button type="button" class="btn btn-light py-0 px-1 btn-move-matrix-row" data-label="<?= esc($lblText) ?>" data-dir="up" title="Geser Naik"><i class="fas fa-arrow-up" style="font-size:10px;"></i></button>
                                                            <?php endif; ?>
                                                            <?php if ($lblRowIdx < $lblCount - 1): ?>
                                                                <button type="button" class="btn btn-light py-0 px-1 btn-move-matrix-row" data-label="<?= esc($lblText) ?>" data-dir="down" title="Geser Turun"><i class="fas fa-arrow-down" style="font-size:10px;"></i></button>
                                                            <?php endif; ?>
                                                            <button type="button" class="btn btn-warning py-0 px-1 btn-edit-matrix-row" data-label="<?= esc($lblText) ?>" title="Ubah Nama Baris"><i class="fas fa-edit" style="font-size:10px;"></i></button>
                                                            <button type="button" class="btn btn-danger py-0 px-1 btn-delete-matrix-row" data-label="<?= esc($lblText) ?>" title="Hapus Baris Ini"><i class="fas fa-trash-alt" style="font-size:10px;"></i></button>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endif; ?>

                                            <?php
                                            $spec = $colSpecs[$hIdx] ?? null;
                                            if ($spec && isset($spec['slot_map'][$vRow])):
                                                $slot  = $spec['slot_map'][$vRow];
                                                $rSpan = (int)$slot['rowspan'];
                                            ?>
                                                <td<?= $rSpan > 1 ? ' rowspan="' . $rSpan . '"' : '' ?> class="p-2 bg-light align-middle">
                                                    <?php if (!empty($spec['is_grid']) && ($spec['label_mode'] ?? '') === 'inline' && ($slot['label'] ?? '') !== ''): ?>
                                                        <div class="d-flex align-items-center justify-content-center gap-1">
                                                            <span class="badge bg-dark"><?= esc($slot['label']) ?></span>
                                                            <div><?= renderInputPreview($slot['node']) ?></div>
                                                        </div>
                                                    <?php else: ?>
                                                        <?= renderInputPreview($slot['node']) ?>
                                                        <?php if (!empty($hLeaf['_is_paired_leaf'])): ?>
                                                            <?= renderRuleBadges($hLeaf, $vbKopBoundSet) ?>
                                                            <?= renderActionButtons($hLeaf, !empty($hLeaf['_can_prev']), !empty($hLeaf['_can_next']), false, true) ?>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endfor; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>