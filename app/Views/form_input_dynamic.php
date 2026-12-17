<?php
// --- HELPER REKURSIF UNTUK HALAMAN INPUT OPERATOR ---
if (!function_exists('opCountLeaves')) {
    function opCountLeaves($node, $ignoreGridChildren = false) {
        if (\App\Libraries\SubMatrixHelper::isSubMatrixNode($node)) {
            return \App\Libraries\SubMatrixHelper::countStartupVisualRows($node);
        }
        if (empty($node['children'])) return 1;
        if ($ignoreGridChildren && !empty($node['children'][0]['posisi_grid'])) return 1;
        $count = 0;
        foreach ($node['children'] as $child) {
            $count += opCountLeaves($child, $ignoreGridChildren);
        }
        return $count;
    }
}

if (!function_exists('opGetSubtreeDepth')) {
    function opGetSubtreeDepth($node, $ignoreGridChildren = false) {
        if (\App\Libraries\SubMatrixHelper::isSubMatrixNode($node)) {
            return 2;
        }
        if (empty($node['children'])) return 1;
        if ($ignoreGridChildren && !empty($node['children'][0]['posisi_grid'])) return 1;
        $max = 0;
        foreach ($node['children'] as $child) {
            $d = opGetSubtreeDepth($child, $ignoreGridChildren);
            if ($d > $max) $max = $d;
        }
        return $max + 1;
    }
}

if (!function_exists('opCollectTreeMeta')) {
    function opCollectTreeMeta($nodes, &$exclusiveMap, &$dynamicStdList, &$dynamicStdTargetMap, $activeExclGroup = null, $activeDynStdId = null, &$ancestorMap = [], $ancestorPath = []) {
        foreach ($nodes as $node) {
            $nodeName = trim((string)($node['nama_parameter'] ?? ''));
            $nextPath = $ancestorPath;
            if ($nodeName !== '') {
                $nextPath[] = $nodeName;
            }
            if (isset($node['id'])) {
                $ancestorMap[$node['id']] = $nextPath;
            }

            $currentExcl = $activeExclGroup;
            if (!empty($node['is_exclusive'])) {
                $currentExcl = 'excl_' . $node['id'];
            }

            $currentDynId = $activeDynStdId;
            if (!empty($node['standar_dinamis'])) {
                $dyn = is_string($node['standar_dinamis']) ? json_decode($node['standar_dinamis'], true) : $node['standar_dinamis'];
                if (is_array($dyn) && !empty($dyn['options'])) {
                    $currentDynId = 'dynstd_' . $node['id'];
                    $dyn['dom_id']  = $currentDynId;
                    $dyn['node_id'] = $node['id'];
                    $dynamicStdList[$currentDynId] = $dyn;
                }
            }

            if (empty($node['children'])) {
                if ($currentExcl) {
                    $exclusiveMap[$node['id']] = $currentExcl;
                }
                if ($currentDynId) {
                    $dynamicStdTargetMap[$node['id']] = $currentDynId;
                }
            } else {
                opCollectTreeMeta($node['children'], $exclusiveMap, $dynamicStdList, $dynamicStdTargetMap, $currentExcl, $currentDynId, $ancestorMap, $nextPath);
            }
        }
    }
}

if (!function_exists('opSplitValUnit')) {
    function opSplitValUnit($rawVal) {
        $rawVal = trim((string)$rawVal);
        if ($rawVal === '') return ['val' => '', 'unit' => ''];
        $parts = explode(' ', $rawVal, 2);
        return [
            'val'  => $parts[0] ?? '',
            'unit' => $parts[1] ?? ''
        ];
    }
}

if (!function_exists('opRenderActiveInput')) {
    function opRenderActiveInput($leaf, $kategori_form, $alldata = null, $rowIdx = 0, $exclusiveMap = [], $dynamicStdTargetMap = [], $colHeaderName = '', $colSuffix = '', $ancestorMap = []) {
        $rawColDb = trim((string)($leaf['kolom_db'] ?? ''));

        // Jika ini adalah kolom teks statis pada tabel mendatar (Contoh: "Start up Checking Item" / "Standard" di Burn In)
        if ($rawColDb === '' || ($leaf['tipe_input'] ?? '') === 'header_only') {
            $staticTxt = trim((string)($leaf['standar_nilai'] ?? ''));
            return $staticTxt !== '' ? '<div class="fw-semibold text-wrap" style="min-width: 120px;">' . nl2br(esc($staticTxt)) . '</div>' : '<span class="text-muted">-</span>';
        }

        $baseCol = preg_replace('/[a-z]$/i', '', $rawColDb);
        $colDb   = ($colSuffix !== '' && $baseCol !== '') ? (strtolower($baseCol) . strtolower($colSuffix)) : $rawColDb;

        $val = '';
        if (is_array($alldata)) {
            if (isset($alldata[$rowIdx][$colDb])) {
                $val = $alldata[$rowIdx][$colDb];
            } elseif (isset($alldata[$rowIdx][$baseCol])) {
                $val = $alldata[$rowIdx][$baseCol];
            } elseif ($rowIdx === 0 && isset($alldata[0][$rawColDb])) {
                $val = $alldata[0][$rawColDb];
            }
        }

        $min = ($leaf['batas_min'] !== null && $leaf['batas_min'] !== '') ? (float)$leaf['batas_min'] : null;
        $max = ($leaf['batas_max'] !== null && $leaf['batas_max'] !== '') ? (float)$leaf['batas_max'] : null;
        $isReadonly = !empty($leaf['is_readonly']);

        $exclGroup = $exclusiveMap[$leaf['id']] ?? '';
        if ($exclGroup !== '' && $colSuffix !== '') {
            $exclGroup .= '_' . strtolower($colSuffix);
        }
        $dynStdId  = $dynamicStdTargetMap[$leaf['id']] ?? '';

        $exclAttr   = $exclGroup ? 'data-exclusive-group="'.esc($exclGroup).'"' : '';
        $dynStdAttr = $dynStdId ? 'data-dynstd-target="'.esc($dynStdId).'"' : '';

        // Cek Rumus Otomatis
        $formula = null;
        if (!empty($leaf['rumus_otomatis'])) {
            $formula = is_string($leaf['rumus_otomatis']) ? json_decode($leaf['rumus_otomatis'], true) : $leaf['rumus_otomatis'];
        }
        $formulaAttr = '';
        if (!empty($formula['type'])) {
            $isReadonly = true;
            $inCol  = $formula['in_col'] ?? 'par013';
            $outCol = $formula['out_col'] ?? 'par014';
            if (preg_match('/^par\d+([a-z])$/i', $colDb, $mSuf)) {
                $suf = $mSuf[1];
                if (!preg_match('/[a-z]$/i', $inCol))  $inCol  .= $suf;
                if (!preg_match('/[a-z]$/i', $outCol)) $outCol .= $suf;
            }
            $formulaAttr = 'data-formula-type="'.esc($formula['type']).'" data-in-col="'.esc($inCol).'" data-out-col="'.esc($outCol).'"';
        }

        // Cek Satuan Opsi (Dropdown Satuan)
        $units = [];
        if (!empty($leaf['satuan_opsi'])) {
            $decodedUnits = is_string($leaf['satuan_opsi']) ? json_decode($leaf['satuan_opsi'], true) : $leaf['satuan_opsi'];
            if (is_array($decodedUnits)) $units = $decodedUnits;
        }

        $stepVal = (!empty($leaf['step_value']) && $leaf['step_value'] !== 'any') ? $leaf['step_value'] : 'any';
        $rgJson  = !empty($leaf['rentang_ganda']) ? (is_string($leaf['rentang_ganda']) ? $leaf['rentang_ganda'] : json_encode($leaf['rentang_ganda'], JSON_UNESCAPED_UNICODE)) : '';
        $rgAttr  = $rgJson ? 'data-rentang-ganda="'.esc($rgJson).'"' : '';

        $roAttr  = $isReadonly ? 'readonly' : '';
        $roStyle = $isReadonly ? 'background-color: #e9ecef;' : '';
        $isRequired = (!$isReadonly && !empty($leaf['is_required']));
        $reqAttr    = $isRequired ? 'required data-is-required="1"' : '';
        $shiftRule   = strtolower(trim((string)($leaf['shift_rule'] ?? 'all')));
        $shiftAttr   = ($shiftRule !== '' && $shiftRule !== 'all' && $shiftRule !== 'split_abc') ? 'data-shift-rule="'.esc($shiftRule).'"' : '';
        $leafNameLw  = strtolower(trim((string)($leaf['nama_parameter'] ?? $colHeaderName)));
        $isNoteField = (strpos($leafNameLw, 'note') !== false || strpos($leafNameLw, 'catatan') !== false);
        $noteAttr    = $isNoteField ? 'data-is-note="1"' : '';
        $slotTag     = $colSuffix !== '' ? strtoupper($colSuffix) : 'DAILY';
        $baseColAttr = 'data-base-col="'.esc(strtolower($baseCol)).'" data-estafet-slot="'.esc($slotTag).'"';
        $extraInputAttrs = trim($exclAttr . ' ' . $reqAttr . ' ' . $shiftAttr . ' ' . $noteAttr . ' ' . $baseColAttr);

        $html = '';

        // 1. TIPE DROPDOWN OK / NG (atau V / X)
        if ($leaf['tipe_input'] === 'dropdown_ok_ng') {
            if ($kategori_form === 'startup') {
                $selOk = ($val === '✔' || $val === 'OK' || $val === 'V') ? 'selected' : '';
                $selNg = ($val === '✖' || $val === 'NG' || $val === 'X') ? 'selected' : '';
                $html .= '<select class="form-control form-select dyn-input-el" id="'.esc($colDb).'" name="'.esc($colDb).'" '.$extraInputAttrs.'>
                            <option value="">-- Pilih --</option>
                            <option value="✔" '.$selOk.'>✔ (OK)</option>
                            <option value="✖" '.$selNg.'>✖ (NG)</option>
                          </select>';
            } elseif ($kategori_form === 'startup_horizontal') {
                $selMin = ($val === '-' || (!$isRequired && $val === '')) ? 'selected' : '';
                $selOk  = ($val === 'V' || $val === 'OK' || $val === '✔') ? 'selected' : '';
                $selNg  = ($val === 'X' || $val === 'NG' || $val === '✖') ? 'selected' : '';
                $optFirst = $isRequired
                    ? '<option value="" '.($val === '' ? 'selected' : '').'>-- Pilih --</option>'.($val === '-' ? '<option value="-" selected>-</option>' : '')
                    : '<option value="-" '.$selMin.'>-</option>';
                $html .= '<select class="form-select dyn-input-el" id="'.esc($colDb).'" name="'.esc($colDb).'" style="min-width: 85px;" '.$extraInputAttrs.'>
                            '.$optFirst.'
                            <option value="V" '.$selOk.'>V</option>
                            <option value="X" '.$selNg.'>X</option>
                          </select>';
            } else {
                $selMin = ($val === '-' || (!$isRequired && $val === '')) ? 'selected' : '';
                $selOk  = ($val === 'OK') ? 'selected' : '';
                $selNg  = ($val === 'NG') ? 'selected' : '';
                $optFirst = $isRequired
                    ? '<option value="" '.($val === '' ? 'selected' : '').'>-- Pilih --</option>'.($val === '-' ? '<option value="-" selected>-</option>' : '')
                    : '<option value="-" '.$selMin.'>-</option>';
                $html .= '<select class="form-select dyn-input-el" id="'.esc($colDb).'" name="'.esc($colDb).'" style="min-width: 85px;" '.$extraInputAttrs.'>
                            '.$optFirst.'
                            <option value="OK" '.$selOk.'>OK</option>
                            <option value="NG" '.$selNg.'>NG</option>
                          </select>';
            }
        }
        // 2. TIPE DROPDOWN CUSTOM (Pilihan Bebas)
        elseif ($leaf['tipe_input'] === 'dropdown_custom') {
            $customOpts = [];
            if (!empty($leaf['opsi_dropdown'])) {
                $decoded = is_string($leaf['opsi_dropdown']) ? json_decode($leaf['opsi_dropdown'], true) : $leaf['opsi_dropdown'];
                if (is_array($decoded)) {
                    $customOpts = $decoded;
                } else {
                    $customOpts = array_filter(array_map('trim', explode(',', (string)$leaf['opsi_dropdown'])));
                }
            }
            $html .= '<select class="form-select dyn-input-el" id="'.esc($colDb).'" name="'.esc($colDb).'" style="min-width: 95px;" '.$extraInputAttrs.'>';
            $html .= '<option value="">-- Pilih --</option>';
            foreach ($customOpts as $cOpt) {
                $optVal = is_array($cOpt) ? ($cOpt['value'] ?? $cOpt['label'] ?? '') : $cOpt;
                $optLbl = is_array($cOpt) ? ($cOpt['label'] ?? $cOpt['value'] ?? '') : $cOpt;
                $sel = ((string)$val === (string)$optVal) ? 'selected' : '';
                $html .= '<option value="'.esc($optVal).'" '.$sel.'>'.esc($optLbl).'</option>';
            }
            $html .= '</select>';
        }
        // 3. TIPE AUTO JUDGMENT (Ceklis ✔ / Silang ✖ Otomatis)
        elseif ($leaf['tipe_input'] === 'auto_judgment') {
            $targetEval = !empty($leaf['target_evaluasi']) ? $leaf['target_evaluasi'] : '*';
            $dispVal = ($val === '✔' || $val === 'OK') ? '✔' : (($val === '✖' || $val === 'NG') ? '✖' : ($val ?: ''));
            $bgCol = ($dispVal === '✔') ? '#d1e7dd' : (($dispVal === '✖') ? '#f8d7da' : '#f8f9fa');
            $txtCol = ($dispVal === '✔') ? '#0f5132' : (($dispVal === '✖') ? '#842029' : '#6c757d');
            $borderCol = ($dispVal === '✔') ? '#badbcc' : (($dispVal === '✖') ? '#f5c2c7' : '#ced4da');
            $html .= '<input type="text" class="form-control text-center fw-bold dyn-input-el dyn-auto-judgment" '
                   . 'id="'.esc($colDb).'" name="'.esc($colDb).'" value="'.esc($dispVal).'" '
                   . 'data-target-eval="'.esc($targetEval).'" readonly '
                   . 'style="min-width: 80px; font-size: 1.15rem; background-color: '.$bgCol.'; color: '.$txtCol.'; border-color: '.$borderCol.'; cursor: not-allowed;" '.$exclAttr.' '.$baseColAttr.'>';
        }
        // 4. TIPE WAKTU (TIME)
        elseif ($leaf['tipe_input'] === 'time') {
            $html .= '<input type="time" class="form-control text-center dyn-input-el" style="min-width: 105px; '.$roStyle.'" id="'.esc($colDb).'" name="'.esc($colDb).'" value="'.esc($val).'" '.$roAttr.' '.$extraInputAttrs.'>';
        }
        // 5. TIPE TANGGAL (DATE PICKER FLEKSIBEL: YEAR / MONTH / DATE + FORMAT BULAN)
        elseif ($leaf['tipe_input'] === 'date') {
            $dateCfg = \App\Libraries\DatePickerHelper::parseConfig($leaf['opsi_dropdown'] ?? null);
            $html .= \App\Libraries\DatePickerHelper::renderOperatorInput(
                $colDb,
                (string)$val,
                $dateCfg,
                $roAttr,
                $roStyle,
                $extraInputAttrs,
                $isReadonly,
                $isRequired
            );
        }
        // 6. TIPE TEXTAREA
        elseif ($leaf['tipe_input'] === 'textarea') {
            $html .= '<textarea class="form-control dyn-input-el" id="'.esc($colDb).'" name="'.esc($colDb).'" rows="4" style="min-width: 160px; '.$roStyle.'" '.$roAttr.' '.$extraInputAttrs.'>'.esc($val).'</textarea>';
        }
        // 7. TIPE ANGKA (NUMBER)
        elseif ($leaf['tipe_input'] === 'number') {
            if (!empty($units)) {
                $parsed = opSplitValUnit($val);
                $numVal = $parsed['val'];
                $curUnit = $parsed['unit'] ?: ($units[0]['unit'] ?? '');

                $html .= '<div class="input-group" style="min-width: 165px;">';
                $html .= '<input type="hidden" id="'.esc($colDb).'" name="'.esc($colDb).'" value="'.esc($val).'">';
                $html .= '<input type="number" step="'.esc($stepVal).'" class="form-control text-center dyn-input-el dyn-unit-val" '
                       . 'id="'.esc($colDb).'_val" data-target-col="'.esc($colDb).'" value="'.esc($numVal).'" '
                       . 'style="'.$roStyle.'" '.$roAttr.' '.$extraInputAttrs.' '.$dynStdAttr.' '.$rgAttr.'>';
                $html .= '<select class="form-select dyn-unit-sel" id="'.esc($colDb).'_unit" data-target-col="'.esc($colDb).'" style="max-width: 88px; padding-left: 6px; padding-right: 20px;">';
                foreach ($units as $u) {
                    $uName = $u['unit'] ?? '';
                    $uMin  = ($u['min'] !== null && $u['min'] !== '') ? $u['min'] : '';
                    $uMax  = ($u['max'] !== null && $u['max'] !== '') ? $u['max'] : '';
                    $sel   = ($uName === $curUnit) ? 'selected' : '';
                    $html .= '<option value="'.esc($uName).'" data-min="'.esc($uMin).'" data-max="'.esc($uMax).'" '.$sel.'>'.esc($uName).'</option>';
                }
                $html .= '</select></div>';
            } else {
                $dataMinAttr = ($min !== null) ? 'data-min="'.$min.'"' : '';
                $dataMaxAttr = ($max !== null) ? 'data-max="'.$max.'"' : '';
                $origMinAttr = ($min !== null) ? 'data-orig-min="'.$min.'"' : '';
                $origMaxAttr = ($max !== null) ? 'data-orig-max="'.$max.'"' : '';
                $origRoAttr  = 'data-orig-readonly="'.($isReadonly ? '1' : '0').'"';
                $dataColDbAttr = 'data-col-db="'.esc(strtolower($colDb)).'"';
                $dataColAttr = $colHeaderName ? 'data-col-name="'.esc($colHeaderName).'"' : '';
                $dataPosAttr = !empty($leaf['posisi_grid']) ? 'data-grid-pos="'.esc($leaf['posisi_grid']).'"' : '';
                $dataParamAttr = !empty($leaf['nama_parameter']) ? 'data-param-name="'.esc($leaf['nama_parameter']).'"' : '';
                $leafAncestors = (!empty($leaf['id']) && isset($ancestorMap[$leaf['id']])) ? $ancestorMap[$leaf['id']] : [];
                $dataAncAttr   = !empty($leafAncestors) ? 'data-ancestor-names="'.esc(json_encode($leafAncestors, JSON_UNESCAPED_UNICODE)).'"' : '';

                $legacyEvents = '';
                if ($kategori_form === 'production' && ($colDb === 'par013' || $colDb === 'par014')) {
                    $legacyEvents = 'if(typeof quantityChange1===\'function\') quantityChange1();';
                }

                $html .= '<input type="number" step="'.esc($stepVal).'" class="form-control text-center dyn-input-el dyn-number-input" '
                       . 'style="min-width: 95px; '.$roStyle.'" id="'.esc($colDb).'" name="'.esc($colDb).'" value="'.esc($val).'" '
                       . $dataMinAttr . ' ' . $dataMaxAttr . ' ' . $origMinAttr . ' ' . $origMaxAttr . ' ' . $origRoAttr . ' ' . $dataColDbAttr . ' ' . $dataColAttr . ' ' . $dataPosAttr . ' ' . $dataParamAttr . ' ' . $dataAncAttr . ' '
                       . $extraInputAttrs . ' ' . $dynStdAttr . ' ' . $formulaAttr . ' ' . $rgAttr . ' ' . $roAttr
                       . ($legacyEvents ? ' oninput="'.$legacyEvents.'" onchange="'.$legacyEvents.'"' : '') . '>';

                if (!empty($rgJson)) {
                    $decodedRg = json_decode($rgJson, true);
                    if (is_array($decodedRg)) {
                        $rgParts = [];
                        foreach ($decodedRg as $dr) {
                            $rgParts[] = ($dr['min'] ?? '') . ' ~ ' . ($dr['max'] ?? '');
                        }
                        $html .= '<small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: ' . implode(' / ', $rgParts) . '</small>';
                    }
                } elseif ($min !== null || $max !== null) {
                    $minLbl = ($min !== null) ? $min : '-∞';
                    $maxLbl = ($max !== null) ? $max : '∞';
                    $html .= '<small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: '.$minLbl.' ~ '.$maxLbl.'</small>';
                } else {
                    $html .= '<small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;"></small>';
                }
            }
        }
        // 8. TIPE TEKS BEBAS
        else {
            $html .= '<input type="text" class="form-control dyn-input-el" style="min-width: 110px; '.$roStyle.'" id="'.esc($colDb).'" name="'.esc($colDb).'" value="'.esc($val).'" '.$roAttr.' '.$extraInputAttrs.'>';
        }

        return $html;
    }
}

if (!function_exists('opRenderHeaderTitle')) {
    function opRenderHeaderTitle($node) {
        $reqStar = '';
        $isGridReq = (!empty($node['children'][0]['posisi_grid']) && !empty($node['children'][0]['is_required']) && empty($node['children'][0]['is_readonly']));
        $isLeafReq = (empty($node['children']) && !empty($node['is_required']) && empty($node['is_readonly']));
        if ($isLeafReq || $isGridReq) {
            $reqStar = ' <span class="text-danger fw-bold" title="Wajib diisi">*</span>';
        }
        $sRule = strtolower(trim((string)($node['shift_rule'] ?? 'all')));
        if ($sRule === 'shift_a') {
            $reqStar .= ' <span class="badge bg-info bg-opacity-10 text-primary border border-info fw-semibold" style="font-size:10px;" title="Diisi 1x/hari pada awal Shift A">1x/Hari (Shift A)</span>';
        } elseif ($sRule === 'shift_ab') {
            $reqStar .= ' <span class="badge bg-info bg-opacity-10 text-primary border border-info fw-semibold" style="font-size:10px;">Shift A &amp; B</span>';
        } elseif ($sRule === 'shift_bc') {
            $reqStar .= ' <span class="badge bg-info bg-opacity-10 text-primary border border-info fw-semibold" style="font-size:10px;">Shift B &amp; C</span>';
        }

        if (!empty($node['standar_dinamis'])) {
            $dyn = is_string($node['standar_dinamis']) ? json_decode($node['standar_dinamis'], true) : $node['standar_dinamis'];
            if (is_array($dyn) && !empty($dyn['options'])) {
                $prefix = $dyn['prefix_text'] ?? 'Min: ';
                $suffix = $dyn['suffix_text'] ?? ' N';
                $domId  = 'dynstd_' . $node['id'];
                return esc($prefix) . '<span id="lbl_'.$domId.'" class="fw-bold text-danger">-</span>' . esc($suffix) . $reqStar;
            }
        }
        return nl2br(esc($node['nama_parameter'])) . $reqStar;
    }
}

if (!function_exists('opBuildStartupRows')) {
    function opBuildStartupRows($nodes, $currentCol, $maxDepth, &$verticalRows, &$rowIndex, $isRootLevel = false) {
        $no = 1;
        foreach ($nodes as $node) {
            if (!isset($verticalRows[$rowIndex])) $verticalRows[$rowIndex] = [];

            $rowspan  = opCountLeaves($node);
            $subDepth = opGetSubtreeDepth($node);
            $colspan  = max(1, $maxDepth - $currentCol - ($subDepth - 1));

            if ($isRootLevel) {
                $verticalRows[$rowIndex][] = [
                    'type'    => 'no',
                    'no'      => $no++,
                    'rowspan' => $rowspan
                ];
            }

            $smCfg = \App\Libraries\SubMatrixHelper::parseConfig($node);
            if ($smCfg !== null) {
                $parentColspan = max(1, $maxDepth - $currentCol - 1);
                $stdColspan    = max(1, $maxDepth - $currentCol - $parentColspan);
                $verticalRows[$rowIndex][] = [
                    'type'      => 'param',
                    'name'      => $node['nama_parameter'],
                    'std'       => $node['standar_nilai'] ?? null,
                    'rowspan'   => $rowspan,
                    'colspan'   => $parentColspan,
                    'node_data' => $node
                ];
                $verticalRows[$rowIndex][] = [
                    'type'        => 'submatrix_hdr1',
                    'cfg'         => $smCfg,
                    'std_colspan' => $stdColspan,
                    'std_rowspan' => $smCfg['header_rows'],
                    'node_data'   => $node
                ];
                $rowIndex++;

                if ($smCfg['has_groups']) {
                    if (!isset($verticalRows[$rowIndex])) $verticalRows[$rowIndex] = [];
                    $verticalRows[$rowIndex][] = [
                        'type'      => 'submatrix_hdr2',
                        'cfg'       => $smCfg,
                        'node_data' => $node
                    ];
                    $rowIndex++;
                }

                $matrixRows = !empty($node['children']) ? array_values($node['children']) : [];
                if (empty($matrixRows)) {
                    if (!isset($verticalRows[$rowIndex])) $verticalRows[$rowIndex] = [];
                    $verticalRows[$rowIndex][] = [
                        'type'        => 'submatrix_row',
                        'cfg'         => $smCfg,
                        'std_colspan' => $stdColspan,
                        'row_node'    => ['nama_parameter' => '-', 'standar_nilai' => '', 'children' => []]
                    ];
                    $rowIndex++;
                } else {
                    foreach ($matrixRows as $mRow) {
                        if (!isset($verticalRows[$rowIndex])) $verticalRows[$rowIndex] = [];
                        $verticalRows[$rowIndex][] = [
                            'type'        => 'submatrix_row',
                            'cfg'         => $smCfg,
                            'std_colspan' => $stdColspan,
                            'row_node'    => $mRow
                        ];
                        $rowIndex++;
                    }
                }
                continue;
            }

            $verticalRows[$rowIndex][] = [
                'type'      => 'param',
                'name'      => $node['nama_parameter'],
                'std'       => $node['standar_nilai'] ?? null,
                'rowspan'   => $rowspan,
                'colspan'   => $colspan,
                'node_data' => $node
            ];

            if (empty($node['children'])) {
                $verticalRows[$rowIndex][] = [
                    'type'      => 'input',
                    'node_data' => $node
                ];
                $rowIndex++;
            } else {
                opBuildStartupRows($node['children'], $currentCol + $colspan, $maxDepth, $verticalRows, $rowIndex, false);
            }
        }
    }
}

if (!function_exists('opBuildHorizontalHeaders')) {
    function opBuildHorizontalHeaders($nodes, $level, &$headerRows, &$headerLeaves, $maxDepth) {
        if (!isset($headerRows[$level])) $headerRows[$level] = [];
        $nodesList = array_values($nodes);
        $nCount    = count($nodesList);
        $i         = 0;

        while ($i < $nCount) {
            $node            = $nodesList[$i];
            $hasGridChildren = (!empty($node['children']) && !empty($node['children'][0]['posisi_grid']));
            $isPureLeaf      = empty($node['children']);
            $isHeaderLeaf    = ($isPureLeaf || $hasGridChildren);

            // Gabungkan otomatis 2+ leaf sejajar berurutan dengan nama sama persis (1 header, 2+ kotak input sejajar)
            if ($isPureLeaf && empty($node['standar_dinamis'])) {
                $normCur = preg_replace('/\s+/', ' ', trim((string)($node['nama_parameter'] ?? '')));
                if ($normCur !== '') {
                    $run = [$node];
                    $j   = $i + 1;
                    while ($j < $nCount) {
                        $nxt = $nodesList[$j];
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
                            'name'       => $node['nama_parameter'],
                            'colspan'    => count($run),
                            'rowspan'    => $rowspan,
                            'start_leaf' => $startLeaf,
                            'node_data'  => $node,
                        ];
                        foreach ($run as $rNode) {
                            $headerLeaves[] = $rNode;
                        }
                        $i = $j;
                        continue;
                    }
                }
            }

            $colspan   = opCountLeaves($node, true);
            $subDepth  = opGetSubtreeDepth($node, true);
            $rowspan   = max(1, ($maxDepth - $level) - ($subDepth - 1));
            $startLeaf = count($headerLeaves);

            $headerRows[$level][] = [
                'name'       => $node['nama_parameter'],
                'colspan'    => $colspan,
                'rowspan'    => $rowspan,
                'start_leaf' => $startLeaf,
                'node_data'  => $node
            ];

            if ($isHeaderLeaf) {
                $headerLeaves[] = $node;
            } else {
                opBuildHorizontalHeaders($node['children'], $level + $rowspan, $headerRows, $headerLeaves, $maxDepth);
            }
            $i++;
        }
    }
}

// 1. Kumpulkan Metadata Pohon
$exclusiveMap = [];
$dynamicStdList = [];
$dynamicStdTargetMap = [];
$ancestorMap = [];
if (!empty($treeParams)) {
    opCollectTreeMeta($treeParams, $exclusiveMap, $dynamicStdList, $dynamicStdTargetMap, null, null, $ancestorMap, []);
}

// 2. Hitung cnt-proses otomatis untuk Startup Estafet A-B-C, Foregoing, Startup Mendatar, & Multi-Table Production
$cntProses = 1;
$allGridRowNames = [];
$hasSuffixCols = false;
$opHasSplitAbc = false;

if ($kategori_form === 'startup' && !empty($treeParams)) {
    $abcQueue = $treeParams;
    while (!empty($abcQueue)) {
        $currAbc = array_shift($abcQueue);
        if (strtolower(trim((string)($currAbc['shift_rule'] ?? ''))) === 'split_abc') {
            $opHasSplitAbc = true;
            break;
        }
        if (!empty($currAbc['children'])) {
            foreach ($currAbc['children'] as $chAbc) {
                $abcQueue[] = $chAbc;
            }
        }
    }
    if ($opHasSplitAbc) {
        $cntProses = 3;
    }
} elseif ($kategori_form !== 'startup' && !empty($treeParams)) {
    $maxSuffixRows = 0;
    foreach ($treeParams as $node) {
        $checkQueue = [$node];
        while (!empty($checkQueue)) {
            $curr = array_shift($checkQueue);
            if (!empty($curr['children'])) {
                if (!empty($curr['children'][0]['posisi_grid'])) {
                    $colRowCnt = 0;
                    $colHasSfx = false;
                    foreach ($curr['children'] as $gridChild) {
                        if (!empty($gridChild['posisi_grid'])) {
                            $colRowCnt++;
                            if (!in_array($gridChild['posisi_grid'], $allGridRowNames)) {
                                $allGridRowNames[] = $gridChild['posisi_grid'];
                            }
                        }
                        if (!empty($gridChild['kolom_db']) && preg_match('/^par\d+[a-z]$/i', (string)$gridChild['kolom_db'])) {
                            $hasSuffixCols = true;
                            $colHasSfx = true;
                        }
                    }
                    if ($colHasSfx && $colRowCnt > $maxSuffixRows) {
                        $maxSuffixRows = $colRowCnt;
                    }
                } else {
                    foreach ($curr['children'] as $ch) {
                        $checkQueue[] = $ch;
                    }
                }
            }
        }
    }
    if ($hasSuffixCols && $maxSuffixRows > 1) {
        $cntProses = $maxSuffixRows;
    }
}
?>

<div class="table-responsive" id="<?= esc($process_code) ?>">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="<?= $cntProses ?>">
    <input type="hidden" id="revision_id" name="revision_id" value="<?= esc($revision['id']) ?>">
    <?php if ($opHasSplitAbc): ?>
        <input type="hidden" id="is-split-abc-form" name="is_split_abc" value="1">
        <input type="hidden" id="estafet-sheet-number" name="estafet_number" value="<?= isset($number) ? esc($number) : '' ?>">
        <input type="hidden" id="estafet-active-slot" name="estafet_slot" value="A">
    <?php endif; ?>
    <?php if (isset($alldata) && isset($number)): ?>
        <input type="hidden" id="number-edit" name="number-edit" value="<?= esc($number) ?>">
    <?php endif; ?>

    <?php
    $presetConfigData = !empty($revision['preset_config'])
        ? (is_string($revision['preset_config']) ? json_decode($revision['preset_config'], true) : $revision['preset_config'])
        : null;
    $curPresetModelVal = (isset($alldata) && !empty($alldata[0]['preset_variant']) && $alldata[0]['preset_variant'] !== '-') ? (string)$alldata[0]['preset_variant'] : '';
    ?>
    <?php if (!empty($presetConfigData['enabled']) && !empty($presetConfigData['options'])): ?>
        <?php $lblPresetDrop = !empty($presetConfigData['label_dropdown']) ? $presetConfigData['label_dropdown'] : 'Pilih Varian'; ?>
        <div class="mb-3 row align-items-center bg-info bg-opacity-10 p-2 rounded border border-info mx-0">
            <label class="col-sm-3 col-form-label fw-bold text-dark">
                <i class="fas fa-sliders-h text-primary me-1"></i> <?= esc($lblPresetDrop) ?> <span class="text-danger">*</span>
            </label>
            <div class="col-sm-6">
                <select class="form-select fw-semibold dyn-preset-variant-selector" name="preset_variant" required>
                    <option value="">-- <?= esc($lblPresetDrop) ?> --</option>
                    <?php foreach ($presetConfigData['options'] as $pOpt): ?>
                        <?php
                        $pName  = (string)($pOpt['name'] ?? '');
                        $pRules = json_encode($pOpt['rules'] ?? [], JSON_UNESCAPED_UNICODE);
                        $isPSel = ($curPresetModelVal !== '' && strcasecmp($curPresetModelVal, $pName) === 0) ? 'selected' : '';
                        ?>
                        <option value="<?= esc($pName) ?>" data-rules="<?= esc($pRules) ?>" <?= $isPSel ?>><?= esc($pName) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-3 small text-muted mt-1 mt-sm-0">
                <i class="fas fa-sliders-h"></i> Batas Min/Max otomatis mengikuti pilihan ini.
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($dynamicStdList)): ?>
        <?php foreach ($dynamicStdList as $domId => $dyn): ?>
            <?php
            $dbColName  = $dyn['db_col'] ?? 'std_die_bond';
            $currentStd = (isset($alldata) && isset($alldata[0][$dbColName])) ? $alldata[0][$dbColName] : '';
            ?>
            <div class="mb-3 row align-items-center bg-light p-2 rounded border mx-0">
                <label class="col-sm-2 col-form-label fw-bold"><?= esc($dyn['label_dropdown'] ?? 'Pilih Standar') ?></label>
                <div class="col-sm-4">
                    <select class="form-select dyn-std-selector" data-dom-id="<?= esc($domId) ?>" data-db-col="<?= esc($dbColName) ?>" required>
                        <option value="" data-min="">-- Pilih <?= esc($dyn['label_dropdown'] ?? 'Standar') ?> --</option>
                        <?php foreach ($dyn['options'] as $opt): ?>
                            <?php
                            $isSelected = ($currentStd !== '' && ($currentStd == $opt['value'] || $currentStd == $opt['min'])) ? 'selected' : '';
                            ?>
                            <option value="<?= esc($opt['value']) ?>" data-min="<?= esc($opt['min']) ?>" <?= $isSelected ?>>
                                <?= esc($opt['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <input type="hidden" id="<?= esc($dbColName) ?>" name="<?= esc($dbColName) ?>" value="<?= esc($currentStd) ?>">
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if (empty($treeParams)): ?>
        <div class="alert alert-warning text-center my-3">
            Form untuk proses <b><?= strtoupper(esc($process_code)) ?></b> belum memiliki parameter.
        </div>

    <?php elseif ($kategori_form === 'startup'): ?>
        <!-- ========================================================== -->
        <!-- TABEL INPUT OPERATOR: STARTUP MENURUN (VERTIKAL)           -->
        <!-- ========================================================== -->
        <?php
        $verticalRows = [];
        $rowIndex = 0;
        opBuildStartupRows($treeParams, 0, $maxTableDepth, $verticalRows, $rowIndex, true);
        $opLayoutInfo  = \App\Libraries\SubMatrixHelper::analyzeStartupLayout($treeParams, $opHasSplitAbc);
        $opDataColSpan = $opLayoutInfo['data_span'];
        $opHasSubMat   = $opLayoutInfo['has_sub_matrix'];
        $opPrevRowSplit = false;
        ?>
        <?php if ($opHasSubMat): ?>
            <style>
                .submatrix-compact-td .form-control,
                .submatrix-compact-td .form-select { min-width: 70px !important; padding: 0.25rem 0.35rem; font-size: 0.85rem; }
                .submatrix-compact-td .dyn-std-label { font-size: 9px !important; white-space: nowrap; }
            </style>
        <?php endif; ?>
        <?php if ($opHasSplitAbc && !isset($number)): ?>
            <div id="estafetStatusBanner" class="alert alert-primary border-primary py-2 px-3 mb-2 d-flex justify-content-between align-items-center flex-wrap gap-2 small shadow-sm">
                <div id="estafetStatusText">
                    <i class="fas fa-stream me-1"></i>
                    <b>Mode Estafet Harian (A &rarr; B &rarr; C):</b> Pilih <b>Machine Number</b> di atas untuk memuat status giliran Shift mesin hari ini secara otomatis.
                </div>
                <div class="d-flex align-items-center gap-1" id="estafetSkipActions">
                    <button type="button" class="btn btn-xs btn-outline-secondary fw-bold py-0 px-2 d-none" id="btnEstafetSkipSlot" title="Gunakan jika mesin tidak beroperasi (Off) pada shift sebelumnya">
                        <i class="fas fa-step-forward"></i> Mesin Off di Kolom Ini? Lewati ke Shift Berikutnya
                    </button>
                    <button type="button" class="btn btn-xs btn-outline-danger fw-bold py-0 px-2 d-none" id="btnEstafetResetSkip">
                        <i class="fas fa-undo"></i> Batal Lewati
                    </button>
                </div>
            </div>
        <?php endif; ?>
        <table class="table table-striped-columns table-bordered align-middle text-center">
            <thead align="center">
                <tr>
                    <th colspan="<?= $maxTableDepth + 1 + $opDataColSpan ?>" scope="col">
                        <?= strtoupper(esc($process_name ?? $process_code)) ?>
                    </th>
                </tr>
                <tr>
                    <th scope="col" width="5%">No</th>
                    <th colspan="<?= max(1, $maxTableDepth - 1) ?>" scope="col">Start up Check Item</th>
                    <?php if ($maxTableDepth > 1): ?>
                        <th scope="col">Standard</th>
                    <?php endif; ?>
                    <th colspan="<?= $opDataColSpan ?>" scope="col" width="<?= ($opHasSplitAbc || $opHasSubMat) ? '45%' : '24%' ?>">
                        <?= ($opHasSplitAbc || $opHasSubMat) ? 'Hasil Start Up' : 'Data' ?>
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($verticalRows as $r): ?>
                    <?php
                    $opCurRowSplit = false;
                    foreach ($r as $cTest) {
                        if ($cTest['type'] === 'input' && strtolower(trim((string)($cTest['node_data']['shift_rule'] ?? ''))) === 'split_abc') {
                            $opCurRowSplit = true;
                            break;
                        }
                    }
                    ?>
                    <?php if ($opHasSplitAbc && $opCurRowSplit && !$opPrevRowSplit): ?>
                        <?php $opAbcSpans = \App\Libraries\SubMatrixHelper::calcCellSpans(3, $opDataColSpan); ?>
                        <tr class="table-secondary fw-bold text-dark estafet-abc-header-row">
                            <td colspan="<?= $maxTableDepth + 1 ?>" class="bg-light"></td>
                            <td colspan="<?= $opAbcSpans[0] ?>" class="estafet-col-hdr" data-slot="A">A <span class="badge bg-primary ms-1 d-none estafet-slot-pill" data-slot="A"></span></td>
                            <td colspan="<?= $opAbcSpans[1] ?>" class="estafet-col-hdr" data-slot="B">B <span class="badge bg-primary ms-1 d-none estafet-slot-pill" data-slot="B"></span></td>
                            <td colspan="<?= $opAbcSpans[2] ?>" class="estafet-col-hdr" data-slot="C">C <span class="badge bg-primary ms-1 d-none estafet-slot-pill" data-slot="C"></span></td>
                        </tr>
                    <?php endif; ?>
                    <?php $opPrevRowSplit = $opCurRowSplit; ?>
                    <tr>
                        <?php foreach ($r as $cell): ?>
                            <?php if ($cell['type'] === 'no'): ?>
                                <td rowspan="<?= $cell['rowspan'] ?>" class="fw-bold"><?= $cell['no'] ?></td>
                            <?php elseif ($cell['type'] === 'param'): ?>
                                <?php $isMultiParamOp = str_contains((string)($cell['node_data']['nama_parameter'] ?? ''), "\n"); ?>
                                <td rowspan="<?= $cell['rowspan'] ?>" colspan="<?= $cell['colspan'] ?>"<?= $isMultiParamOp ? ' class="text-start" style="line-height: 1.45;"' : '' ?>>
                                    <?= opRenderHeaderTitle($cell['node_data']) ?>
                                    <?php if (!empty($cell['std'])): ?>
                                        <div class="text-muted small"><?= nl2br(esc($cell['std'])) ?></div>
                                    <?php endif; ?>
                                </td>
                            <?php elseif ($cell['type'] === 'submatrix_hdr1'): ?>
                                <?php
                                $smTiers = \App\Libraries\SubMatrixHelper::buildHeaderTiers($cell['cfg'], $opDataColSpan);
                                $stdHdr  = $cell['cfg']['std_header'] !== '' ? $cell['cfg']['std_header'] : '';
                                ?>
                                <td rowspan="<?= $cell['std_rowspan'] ?>" colspan="<?= $cell['std_colspan'] ?>" class="fw-bold small bg-light">
                                    <?= esc($stdHdr) ?>
                                </td>
                                <?php foreach ($smTiers['tier1'] as $th1): ?>
                                    <td colspan="<?= $th1['colspan'] ?>" rowspan="<?= $th1['rowspan'] ?>" class="fw-bold small" style="background:#e9f2ff;">
                                        <?= esc($th1['label']) ?>
                                    </td>
                                <?php endforeach; ?>
                            <?php elseif ($cell['type'] === 'submatrix_hdr2'): ?>
                                <?php $smTiers2 = \App\Libraries\SubMatrixHelper::buildHeaderTiers($cell['cfg'], $opDataColSpan); ?>
                                <?php foreach ($smTiers2['tier2'] as $th2): ?>
                                    <td colspan="<?= $th2['colspan'] ?>" class="fw-semibold small" style="background:#f5f9ff;">
                                        <?= esc($th2['label']) ?>
                                    </td>
                                <?php endforeach; ?>
                            <?php elseif ($cell['type'] === 'submatrix_row'): ?>
                                <?php
                                $smRowNode = $cell['row_node'];
                                $smCols    = $cell['cfg']['columns'];
                                $smSpans   = \App\Libraries\SubMatrixHelper::calcCellSpans(count($smCols), $opDataColSpan);
                                $smCells   = \App\Libraries\SubMatrixHelper::mapRowCells($smRowNode, $smCols);
                                $compactCls = (count($smCols) >= 5) ? 'submatrix-compact-td' : '';
                                ?>
                                <?php $isMultiSmOp = str_contains((string)($smRowNode['nama_parameter'] ?? ''), "\n"); ?>
                                <td colspan="<?= $cell['std_colspan'] ?>" class="fw-semibold <?= $isMultiSmOp ? 'text-start' : '' ?>"<?= $isMultiSmOp ? ' style="line-height: 1.4;"' : '' ?>>
                                    <?= nl2br(esc($smRowNode['nama_parameter'] ?? '-')) ?>
                                    <?php if (!empty($smRowNode['standar_nilai'])): ?>
                                        <div class="text-muted small fw-normal"><?= nl2br(esc($smRowNode['standar_nilai'])) ?></div>
                                    <?php endif; ?>
                                </td>
                                <?php foreach ($smCols as $cIdx => $colDef): ?>
                                    <?php
                                    $cNode = $smCells[$cIdx] ?? null;
                                    $cLbl  = ($smRowNode['nama_parameter'] ?? '') . ' - ' . \App\Libraries\SubMatrixHelper::fullColLabel($colDef);
                                    ?>
                                    <td colspan="<?= $smSpans[$cIdx] ?>" class="estafet-daily-td <?= $compactCls ?>">
                                        <?= $cNode ? opRenderActiveInput($cNode, $kategori_form, $alldata ?? null, 0, $exclusiveMap, $dynamicStdTargetMap, $cLbl, '', $ancestorMap) : '-' ?>
                                    </td>
                                <?php endforeach; ?>
                            <?php elseif ($cell['type'] === 'input'): ?>
                                <?php if ($opHasSplitAbc && $opCurRowSplit): ?>
                                    <?php $opAbcSpansI = \App\Libraries\SubMatrixHelper::calcCellSpans(3, $opDataColSpan); ?>
                                    <?php foreach ([0 => 'a', 1 => 'b', 2 => 'c'] as $sIdx => $sSfx): ?>
                                        <td colspan="<?= $opAbcSpansI[$sIdx] ?>" class="estafet-slot-td" data-slot="<?= strtoupper($sSfx) ?>">
                                            <?= opRenderActiveInput($cell['node_data'], $kategori_form, $alldata ?? null, $sIdx, $exclusiveMap, $dynamicStdTargetMap, '', $sSfx, $ancestorMap) ?>
                                        </td>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <td colspan="<?= $opDataColSpan ?>" class="estafet-daily-td">
                                        <?= opRenderActiveInput($cell['node_data'], $kategori_form, $alldata ?? null, 0, $exclusiveMap, $dynamicStdTargetMap, '', '', $ancestorMap) ?>
                                    </td>
                                <?php endif; ?>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php else: ?>
        <!-- ========================================================================= -->
        <!-- TABEL INPUT OPERATOR: STARTUP MENDATAR, PRODUCTION, & FOREGOING           -->
        <!-- ========================================================================= -->
        <?php
        $tablesMap = [];
        foreach ($treeParams as $node) {
            $tIdx = !empty($node['table_index']) ? (int)$node['table_index'] : 1;
            $tablesMap[$tIdx][] = $node;
        }
        ksort($tablesMap);
        $isMultiTable = (count($tablesMap) > 1);
        ?>

        <?php foreach ($tablesMap as $tIdx => $currentTree): ?>
            <?php
            $headerMaxDepth = 0;
            foreach ($currentTree as $node) {
                $d = opGetSubtreeDepth($node, true);
                if ($d > $headerMaxDepth) $headerMaxDepth = $d;
            }
            $headerMaxDepth = max(1, $headerMaxDepth);

            $headerRows = [];
            $headerLeaves = [];
            opBuildHorizontalHeaders($currentTree, 0, $headerRows, $headerLeaves, $headerMaxDepth);
            ksort($headerRows);

            $defaultGridHdr  = ($kategori_form === 'foregoing') ? 'Pos' : 'Sample / Label';
            $gridAnalysis    = \App\Libraries\GridBlockHelper::analyzeTable($headerLeaves, $defaultGridHdr);
            $labelEmitPlan   = \App\Libraries\GridBlockHelper::resolveLabelEmitPlan($gridAnalysis, $headerRows);
            $labelEmitLevels = $labelEmitPlan['emit_levels'] ?? [];
            $hasAnyGrid      = !empty($gridAnalysis['has_any_grid']);
            $gridTotalRows   = max(1, (int)($gridAnalysis['total_rows'] ?? 1));
            $colSpecs        = $gridAnalysis['col_specs'] ?? [];
            $labelColsBefore = $gridAnalysis['label_cols_before'] ?? [];
            $totalTableCols  = count($headerLeaves) + \App\Libraries\GridBlockHelper::countExtraLabelCols($gridAnalysis);
            ?>

            <table class="table table-striped-columns table-bordered align-middle text-center mb-4" style="white-space: nowrap;">
                <thead align="center">
                    <?php if ($tIdx === 1): ?>
                        <tr>
                            <th colspan="<?= max(1, $totalTableCols) ?>" scope="col">
                                <?= strtoupper(esc($process_name ?? $process_code)) ?>
                            </th>
                        </tr>
                    <?php endif; ?>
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
                                    $lblMeta = $labelColsBefore[$sLeaf];
                            ?>
                                    <th class="input-form align-middle" rowspan="<?= max(1, $headerMaxDepth - $level) ?>"><?= esc($lblMeta['header_label']) ?></th>
                            <?php
                                endif;
                                $extraInside = \App\Libraries\GridBlockHelper::countExtraLabelColsInside($gridAnalysis, $sLeaf, $origSpan, (int)$level, $labelEmitLevels);
                            ?>
                                <th class="input-form align-middle" colspan="<?= $origSpan + $extraInside ?>" rowspan="<?= $col['rowspan'] ?>">
                                    <?= opRenderHeaderTitle($col['node_data']) ?>
                                    <?php if (!empty($col['node_data']['standar_nilai']) && ($col['node_data']['tipe_input'] ?? '') !== 'header_only' && $col['node_data']['standar_nilai'] !== \App\Libraries\GridBlockHelper::INLINE_LABEL_MARKER): ?>
                                        <br><small class="fw-normal"><?= nl2br(esc($col['node_data']['standar_nilai'])) ?></small>
                                    <?php endif; ?>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </thead>
                <tbody>
                    <?php if (!$hasAnyGrid): ?>
                        <tr>
                            <?php foreach ($headerLeaves as $leaf): ?>
                                <td>
                                    <?= opRenderActiveInput($leaf, $kategori_form, $alldata ?? null, 0, $exclusiveMap, $dynamicStdTargetMap, $leaf['nama_parameter'] ?? '', '', $ancestorMap) ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php else: ?>
                        <?php for ($vRow = 0; $vRow < $gridTotalRows; $vRow++): ?>
                            <tr data-grid-vrow="<?= $vRow ?>">
                                <?php foreach ($headerLeaves as $hIdx => $hLeaf): ?>
                                    <?php
                                    if (isset($labelColsBefore[$hIdx]['slot_map'][$vRow])):
                                        $lblSlot = $labelColsBefore[$hIdx]['slot_map'][$vRow];
                                        $lblSpan = (int)$lblSlot['rowspan'];
                                    ?>
                                        <th scope="row"<?= $lblSpan > 1 ? ' rowspan="' . $lblSpan . '"' : '' ?> class="align-middle"><?= esc($lblSlot['label']) ?></th>
                                    <?php endif; ?>

                                    <?php
                                    $spec = $colSpecs[$hIdx] ?? null;
                                    if ($spec && isset($spec['slot_map'][$vRow])):
                                        $slot     = $spec['slot_map'][$vRow];
                                        $rSpan    = (int)$slot['rowspan'];
                                        $cellNode = $slot['node'];
                                        $cColDb   = (string)($cellNode['kolom_db'] ?? '');
                                        $cIsSfx   = ($cColDb !== '' && preg_match('/^par\d+[a-z]$/i', $cColDb));
                                        $dataRIdx = $cIsSfx ? (int)$slot['row_idx'] : 0;
                                        $inpHtml  = opRenderActiveInput($cellNode, $kategori_form, $alldata ?? null, $dataRIdx, $exclusiveMap, $dynamicStdTargetMap, $hLeaf['nama_parameter'] ?? '', '', $ancestorMap);
                                    ?>
                                        <td<?= $rSpan > 1 ? ' rowspan="' . $rSpan . '"' : '' ?> class="align-middle">
                                            <?php if (!empty($spec['is_grid']) && ($spec['label_mode'] ?? '') === 'inline' && ($slot['label'] ?? '') !== ''): ?>
                                                <div class="d-flex align-items-center justify-content-center gap-1">
                                                    <span class="fw-bold text-secondary small flex-shrink-0" style="min-width:18px;"><?= esc($slot['label']) ?></span>
                                                    <div class="flex-grow-1"><?= $inpHtml ?></div>
                                                </div>
                                            <?php else: ?>
                                                <?= $inpHtml ?>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </tr>
                        <?php endfor; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if (!empty($revision['catatan_sop'])): ?>
        <div class="note mt-3 p-3 bg-light border rounded">
            <h6 class="fw-bold mb-2"><i class="fas fa-info-circle text-primary me-1"></i> Catatan SOP Pemeriksaan:</h6>
            <div class="small text-secondary" style="white-space: pre-line; line-height: 1.6;"><?= esc($revision['catatan_sop']) ?></div>
        </div>
    <?php endif; ?>
</div>

<script>
(function() {
    let container = document.getElementById('<?= esc($process_code) ?>');
    if (!container) return;

    // 1. FUNGSI VALIDASI RENTANG MIN / MAX & RENTANG GANDA (changeRange / changeRange2)
    function checkInputMinMax(el, triggerAlert = false) {
        if (!el || el.value === '' || el.value === '-' || el.disabled) {
            el.dataset.hasError = "0";
            el.style.backgroundColor = el.hasAttribute('readonly') ? '#e9ecef' : '';
            if (typeof syncErrorCount === 'function') syncErrorCount();
            return;
        }
        let val = parseFloat(el.value);
        let rentangGandaAttr = el.getAttribute('data-rentang-ganda');

        // Validasi Rentang Ganda (Dual Range)
        if (rentangGandaAttr && rentangGandaAttr.trim() !== '') {
            let parts = [];
            try {
                if (rentangGandaAttr.startsWith('[') || rentangGandaAttr.startsWith('{')) {
                    let parsed = JSON.parse(rentangGandaAttr);
                    if (Array.isArray(parsed) && parsed.length >= 2) {
                        parts = [
                            parseFloat(parsed[0].min), parseFloat(parsed[0].max),
                            parseFloat(parsed[1].min), parseFloat(parsed[1].max)
                        ];
                    }
                } else {
                    parts = rentangGandaAttr.split(',').map(s => parseFloat(s.trim()));
                }
            } catch(e) {}

            if (parts.length === 4 && !parts.some(isNaN)) {
                let [min1, max1, min2, max2] = parts;
                let isValid = (!isNaN(val) && ((val >= min1 && val <= max1) || (val >= min2 && val <= max2)));
                if (!isValid) {
                    el.dataset.hasError = "1";
                    el.style.backgroundColor = '#ffcccc';
                    if (triggerAlert && typeof changeRange2 === 'function' && el.id) {
                        changeRange2(el.id, min1, max1, min2, max2);
                    }
                } else {
                    el.dataset.hasError = "0";
                    el.style.backgroundColor = el.hasAttribute('readonly') ? '#e9ecef' : '';
                }
                if (typeof syncErrorCount === 'function') syncErrorCount();
                return;
            }
        }

        // Validasi Rentang Tunggal Standar
        let minAttr = el.getAttribute('data-min');
        let maxAttr = el.getAttribute('data-max');
        let min = (minAttr !== null && minAttr !== '') ? parseFloat(minAttr) : -999999999;
        let max = (maxAttr !== null && maxAttr !== '') ? parseFloat(maxAttr) : 999999999;

        if (isNaN(val) || val < min || val > max) {
            el.dataset.hasError = "1";
            el.style.backgroundColor = '#ffcccc';
        } else {
            el.dataset.hasError = "0";
            el.style.backgroundColor = el.hasAttribute('readonly') ? '#e9ecef' : '';
        }

        if (typeof syncErrorCount === 'function') syncErrorCount();

        // Hanya panggil changeRange jika user selesai ketik (change)
        if (triggerAlert && typeof changeRange === 'function' && el.id && (min > -999999999 || max < 999999999)) {
            changeRange(el.id, min, max);
        }
    }

    // 2. FUNGSI GABUNG ANGKA + DROPDOWN SATUAN
    function syncUnitInputGroup(colId, isFinishedTyping = false) {
        let valEl    = document.getElementById(colId + '_val');
        let unitEl   = document.getElementById(colId + '_unit');
        let hiddenEl = document.getElementById(colId);
        if (!valEl || !unitEl || !hiddenEl) return;

        let selectedOpt = unitEl.options[unitEl.selectedIndex];
        if (selectedOpt) {
            valEl.setAttribute('data-min', selectedOpt.getAttribute('data-min') || '');
            valEl.setAttribute('data-max', selectedOpt.getAttribute('data-max') || '');
        }

        if (valEl.value !== '') {
            hiddenEl.value = valEl.value + ' ' + unitEl.value;
        } else {
            hiddenEl.value = '';
        }

        // Jangan munculkan alert saat sedang mengetik! Hanya validasi saat selesai (change)
        if (isFinishedTyping) {
            checkInputMinMax(valEl, true);
        } else if (valEl.value === '') {
            valEl.style.backgroundColor = valEl.hasAttribute('readonly') ? '#e9ecef' : '';
        }
    }

    // 3. FUNGSI SALING MENGUNCI / GRAY OUT (HANYA BOLEH DIISI SALAH SATU)
    function enforceExclusiveGroups() {
        let groups = {};
        container.querySelectorAll('[data-exclusive-group]').forEach(function(el) {
            let grp = el.getAttribute('data-exclusive-group');
            if (!groups[grp]) groups[grp] = [];
            groups[grp].push(el);
        });

        Object.keys(groups).forEach(function(grp) {
            let items = groups[grp];
            let filledItem = items.find(function(el) {
                return el.value !== '' && el.value !== '-';
            });

            items.forEach(function(el) {
                let unitSibling = el.id.endsWith('_val') ? document.getElementById(el.id.replace('_val', '_unit')) : null;
                let filledCol = filledItem ? (filledItem.getAttribute('data-target-col') || '') : '';
                let elCol     = el.getAttribute('data-target-col') || '';
                let sameField = (filledCol !== '' && elCol === filledCol);
                if (filledItem && el !== filledItem && !sameField) {
                    el.disabled = true;
                    el.style.backgroundColor = '#e2e8f0';
                    if (unitSibling) unitSibling.disabled = true;
                } else {
                    el.disabled = false;
                    if (el.value === '' && !el.hasAttribute('readonly')) {
                        el.style.backgroundColor = '';
                    }
                    if (unitSibling) unitSibling.disabled = false;
                }
            });
        });
    }

    // 4. FUNGSI HITUNG OTOMATIS NG (IN - OUT) & YIELD % ((OUT / IN) * 100)
    function recalculateFormulas() {
        container.querySelectorAll('[data-formula-type]').forEach(function(targetEl) {
            let fType  = targetEl.getAttribute('data-formula-type');
            let inCol  = targetEl.getAttribute('data-in-col');
            let outCol = targetEl.getAttribute('data-out-col');

            let inEl  = document.getElementById(inCol);
            let outEl = document.getElementById(outCol);
            if (!inEl || !outEl) return;

            let inVal  = parseFloat(inEl.value);
            let outVal = parseFloat(outEl.value);

            if (isNaN(inVal) || isNaN(outVal)) {
                targetEl.value = '';
                targetEl.style.backgroundColor = '#e9ecef';
                return;
            }

            if (fType === 'ng') {
                let ng = inVal - outVal;
                targetEl.value = Number.isInteger(ng) ? ng : parseFloat(ng.toFixed(4));
                targetEl.style.backgroundColor = (ng < 0) ? '#ffcccc' : '#e9ecef';
            } else if (fType === 'yield') {
                if (inVal <= 0) {
                    targetEl.value = 0;
                } else {
                    let y = (outVal / inVal) * 100;
                    targetEl.value = parseFloat(y.toFixed(2));
                }
                targetEl.style.backgroundColor = (outVal > inVal || outVal < 0) ? '#ffcccc' : '#e9ecef';
            }
        });
    }

    // 5. FUNGSI DROPDOWN STANDAR DINAMIS (CONTOH: JENIS SM-CHIP ➔ MIN: 8.7 N)
    container.querySelectorAll('.dyn-std-selector').forEach(function(sel) {
        function updateStdGroup() {
            let domId     = sel.getAttribute('data-dom-id');
            let dbCol     = sel.getAttribute('data-db-col');
            let opt       = sel.options[sel.selectedIndex];
            let minVal    = opt ? opt.getAttribute('data-min') : '';
            let lblSpan   = document.getElementById('lbl_' + domId);
            let hiddenStd = document.getElementById(dbCol);

            if (lblSpan)   lblSpan.textContent = (minVal !== '' && minVal !== null) ? minVal : '-';
            if (hiddenStd) hiddenStd.value     = (minVal !== '' && minVal !== null) ? minVal : '';

            container.querySelectorAll('[data-dynstd-target="' + domId + '"]').forEach(function(inp) {
                inp.setAttribute('data-min', minVal || '');
                inp.setAttribute('min', minVal || '');
                if (inp.value !== '') {
                    checkInputMinMax(inp, false);
                }
            });
            evaluateAutoJudgments();
        }

        sel.addEventListener('change', updateStdGroup);
        if (sel.value !== '') updateStdGroup();
    });

    // 5B. FUNGSI PRESET STANDAR VARIAN MULTI-PARAMETER (MODEL / TIPE CHIP / LAINNYA - OPSI B)
    container.querySelectorAll('.dyn-preset-variant-selector').forEach(function(vSel) {
        function applyPresetVariant() {
            let opt = vSel.options[vSel.selectedIndex];
            let rulesRaw = opt ? opt.getAttribute('data-rules') : '';
            let rules = {};
            if (rulesRaw) {
                try { rules = JSON.parse(rulesRaw) || {}; } catch (e) { rules = {}; }
            }

            // Preset Varian disimpan di kolom terpisah (preset_variant), TIDAK boleh mengubah dropdown Model Name (#model-txt) di atas!

            Object.keys(rules).forEach(function(colKey) {
                let cfg = rules[colKey] || {};
                let lowKey = colKey.toLowerCase();
                let targets = Array.from(container.querySelectorAll('[data-base-col="' + lowKey + '"]'));
                if (targets.length === 0) {
                    let single = container.querySelector('#' + colKey + '_val') || container.querySelector('#' + colKey);
                    if (single) targets.push(single);
                }

                targets.forEach(function(rawTarget) {
                    let targetInp = container.querySelector('#' + rawTarget.id + '_val') || rawTarget;
                    if (!targetInp || targetInp.getAttribute('type') === 'hidden') return;

                    let cellWrap = targetInp.parentElement;
                    let stdLbl = cellWrap ? cellWrap.querySelector('.dyn-std-label') : null;
                    let isActive = (cfg.active === undefined || parseInt(cfg.active) === 1);
                    let isEstafetLocked = (targetInp.getAttribute('data-estafet-past') === '1' || targetInp.getAttribute('data-estafet-future') === '1');

                    if (!isActive) {
                        if (!isEstafetLocked) {
                            targetInp.setAttribute('type', 'text');
                            targetInp.value = '-';
                            targetInp.readOnly = true;
                            targetInp.removeAttribute('required');
                            targetInp.style.backgroundColor = '#e9ecef';
                            targetInp.dataset.hasError = '0';
                        }
                        if (stdLbl) stdLbl.textContent = 'OFF (-)';
                    } else {
                        if (!isEstafetLocked && targetInp.value === '-' && targetInp.getAttribute('data-shift-locked') !== '1') {
                            targetInp.value = '';
                            targetInp.setAttribute('type', 'number');
                            targetInp.readOnly = false;
                            targetInp.style.backgroundColor = '';
                            if (targetInp.getAttribute('data-is-required') === '1') {
                                targetInp.setAttribute('required', 'required');
                            }
                        }
                        let minV = (cfg.min !== null && cfg.min !== undefined && cfg.min !== '') ? String(cfg.min) : '';
                        let maxV = (cfg.max !== null && cfg.max !== undefined && cfg.max !== '') ? String(cfg.max) : '';
                        if (minV !== '') targetInp.setAttribute('data-min', minV); else targetInp.removeAttribute('data-min');
                        if (maxV !== '') targetInp.setAttribute('data-max', maxV); else targetInp.removeAttribute('data-max');
                        if (stdLbl) {
                            stdLbl.textContent = (minV !== '' || maxV !== '') ? ('Std: ' + (minV !== '' ? minV : '-∞') + ' ~ ' + (maxV !== '' ? maxV : '∞')) : '';
                        }
                        if (targetInp.value !== '' && targetInp.value !== '-') {
                            checkInputMinMax(targetInp, false);
                        }
                    }
                });
            });
            evaluateAutoJudgments();
        }

        vSel.addEventListener('change', applyPresetVariant);
        if (vSel.value !== '') applyPresetVariant();
    });

    // 5C. FUNGSI OTOMATIS ATURAN JADWAL SHIFT (CONTOH: NO 1~3 HANYA SHIFT A -> SHIFT B & C OTOMATIS '-')
    function resolveActiveShiftCode() {
        let lpSel = document.getElementById('lpShiftSimSelect');
        if (lpSel && !document.getElementById('form-input')) {
            return (lpSel.value || 'A').toUpperCase();
        }
        let shEl = document.getElementById('shift-txt');
        if (!shEl) return '';
        let v = (shEl.value || '').trim().toUpperCase();
        if (v === '1') return 'A';
        if (v === '2') return 'B';
        if (v === '3') return 'C';
        return v;
    }

    function isShiftAllowedForRule(rule, shiftCode) {
        if (!rule || rule === 'all' || !shiftCode) return true;
        if (rule === 'shift_a') return shiftCode === 'A';
        if (rule === 'shift_ab') return (shiftCode === 'A' || shiftCode === 'B');
        if (rule === 'shift_bc') return (shiftCode === 'B' || shiftCode === 'C');
        return true;
    }

    function applyContainerShiftRules() {
        let isStandby = !!(document.getElementById('is-standby') && document.getElementById('is-standby').checked);
        if (isStandby) return;

        let shiftCode = resolveActiveShiftCode();
        container.querySelectorAll('[data-shift-rule]').forEach(function(el) {
            if (el.getAttribute('data-estafet-past') === '1' || el.getAttribute('data-estafet-future') === '1') return;
            let rule = (el.getAttribute('data-shift-rule') || 'all').toLowerCase();
            if (rule === 'split_abc') return;
            let allowed = isShiftAllowedForRule(rule, shiftCode);
            let targetCol = el.getAttribute('data-target-col');
            let hiddenCombined = targetCol ? container.querySelector('#' + targetCol) : null;

            if (!allowed) {
                el.setAttribute('data-shift-locked', '1');
                el.dataset.hasError = '0';
                el.removeAttribute('required');

                if (el.tagName === 'SELECT') {
                    let hasDash = Array.from(el.options).some(function(o) { return o.value === '-'; });
                    if (!hasDash) {
                        let opt = document.createElement('option');
                        opt.value = '-';
                        opt.textContent = '- (Khusus Shift A)';
                        opt.className = 'shift-rule-temp-opt';
                        el.appendChild(opt);
                    }
                    el.value = '-';
                    el.style.pointerEvents = 'none';
                    el.style.backgroundColor = '#f1f5f9';
                    if (hiddenCombined) hiddenCombined.value = '-';
                } else {
                    let curType = (el.getAttribute('type') || '').toLowerCase();
                    if (curType === 'number' || curType === 'time' || curType === 'date') {
                        el.dataset.shiftOrigType = curType;
                        el.setAttribute('type', 'text');
                    }
                    el.value = '-';
                    el.readOnly = true;
                    el.style.backgroundColor = '#f1f5f9';
                    el.style.color = '#64748b';
                    if (hiddenCombined) hiddenCombined.value = '-';
                }
            } else if (el.getAttribute('data-shift-locked') === '1') {
                el.removeAttribute('data-shift-locked');
                if (el.tagName === 'SELECT') {
                    el.querySelectorAll('.shift-rule-temp-opt').forEach(function(o) { o.remove(); });
                    el.style.pointerEvents = '';
                    el.style.backgroundColor = '';
                    if (el.value === '-') el.value = '';
                    if (hiddenCombined && hiddenCombined.value === '-') hiddenCombined.value = '';
                } else {
                    if (el.dataset.shiftOrigType) {
                        if (el.value === '-') el.value = '';
                        el.setAttribute('type', el.dataset.shiftOrigType);
                        delete el.dataset.shiftOrigType;
                    } else if (el.value === '-') {
                        el.value = '';
                    }
                    let wasRo = (el.dataset.origReadonly === '1' || el.classList.contains('dyn-auto-judgment') || el.hasAttribute('data-formula-type'));
                    el.readOnly = wasRo;
                    el.style.backgroundColor = wasRo ? '#e9ecef' : '';
                    el.style.color = '';
                    if (hiddenCombined && hiddenCombined.value === '-') hiddenCombined.value = '';
                }
                if (!el.readOnly && el.getAttribute('data-is-required') === '1') {
                    el.setAttribute('required', 'required');
                }
            }
        });
        evaluateAutoJudgments();
    }

    function handleLiveShiftChange() {
        if (!document.body.contains(container)) return;
        if (isSplitAbcForm && !isEditSheetMode) {
            if (!document.getElementById('form-input')) {
                fetchMachineEstafetState();
            } else {
                let picked = resolveActiveShiftCode();
                renderEstafetBoard(lastEstafetServerState, picked || null);
            }
        } else {
            applyContainerShiftRules();
        }
    }

    if (window.jQuery) {
        window.jQuery('#shift-txt').off('change.dynFormShift').on('change.dynFormShift', handleLiveShiftChange);
        window.jQuery('#lpShiftSimSelect').off('change.dynFormShift').on('change.dynFormShift', handleLiveShiftChange);
    } else {
        let globalShiftSel = document.getElementById('shift-txt');
        if (globalShiftSel) {
            globalShiftSel.addEventListener('change', handleLiveShiftChange);
        }
        let lpShiftSel = document.getElementById('lpShiftSimSelect');
        if (lpShiftSel) {
            lpShiftSel.addEventListener('change', handleLiveShiftChange);
        }
    }

    // 6. FUNGSI EVALUASI JUDGMENT OTOMATIS (✔ OK / ✖ NG)
    function evaluateAutoJudgments() {
        let autoJudgInputs = container.querySelectorAll('.dyn-auto-judgment');
        if (autoJudgInputs.length === 0) return;

        let isStandby = (document.getElementById('is-standby') && document.getElementById('is-standby').checked);

        autoJudgInputs.forEach(function(judgInput) {
            if (isStandby) {
                judgInput.value = '-';
                judgInput.style.backgroundColor = '#e9ecef';
                judgInput.style.color = '#495057';
                judgInput.style.borderColor = '#ced4da';
                return;
            }

            let targetFilter = (judgInput.getAttribute('data-target-eval') || '*').trim();
            let targetCols = (targetFilter === '*' || targetFilter === '') ? null : targetFilter.split(',').map(s => s.trim().toLowerCase());

            let hasNg = false;
            let allFilled = true;

            let inputsToEvaluate = [];
            container.querySelectorAll('.dyn-input-el').forEach(function(inp) {
                if (inp.classList.contains('dyn-auto-judgment')) return;
                if (inp.getAttribute('data-estafet-future') === '1') return;
                let colName = (inp.getAttribute('name') || inp.id || '').toLowerCase();
                let baseColName = (inp.getAttribute('data-base-col') || '').toLowerCase();
                if (colName.endsWith('_unit')) return;
                if (targetCols && !targetCols.includes(colName) && (!baseColName || !targetCols.includes(baseColName))) return;
                inputsToEvaluate.push(inp);
            });

            let exclusiveGroups = {};
            inputsToEvaluate.forEach(function(inp) {
                let grp = inp.getAttribute('data-exclusive-group');
                if (grp) {
                    if (!exclusiveGroups[grp]) exclusiveGroups[grp] = [];
                    exclusiveGroups[grp].push(inp);
                }
            });

            inputsToEvaluate.forEach(function(inp) {
                if (inp.disabled) return;
                let val = (inp.value || '').trim();

                // Cek flag error atau styling merah
                if (inp.dataset.hasError === '1' || inp.style.backgroundColor === 'red' || inp.style.backgroundColor === 'rgb(255, 204, 204)' || inp.style.backgroundColor === '#ffcccc') {
                    hasNg = true;
                }

                // Cek nilai teks/dropdown NG
                if (val === '✖' || val === 'X' || val.toUpperCase().indexOf('NG') !== -1) {
                    hasNg = true;
                }

                // Cek kelengkapan input umum (jika bukan anggota grup eksklusif & bukan kolom Note opsional)
                if (!inp.getAttribute('data-exclusive-group')) {
                    let isOptionalNote = (inp.getAttribute('data-is-note') === '1' && inp.getAttribute('data-is-required') !== '1');
                    if (val === '' && !inp.hasAttribute('readonly') && !isOptionalNote) {
                        allFilled = false;
                    }
                }
            });

            // Cek kelengkapan grup eksklusif (minimal salah satu terisi)
            Object.keys(exclusiveGroups).forEach(function(grp) {
                let items = exclusiveGroups[grp];
                let anyFilled = items.some(el => !el.disabled && el.value.trim() !== '' && el.value.trim() !== '-');
                if (!anyFilled) {
                    allFilled = false;
                }
            });

            if (hasNg) {
                judgInput.value = '✖';
                judgInput.style.backgroundColor = '#f8d7da';
                judgInput.style.color = '#721c24';
                judgInput.style.borderColor = '#f5c6cb';
            } else if (allFilled && inputsToEvaluate.length > 0) {
                judgInput.value = '✔';
                judgInput.style.backgroundColor = '#d1e7dd';
                judgInput.style.color = '#0f5132';
                judgInput.style.borderColor = '#badbcc';
            } else {
                judgInput.value = '';
                judgInput.style.backgroundColor = '#f8f9fa';
                judgInput.style.color = '#6c757d';
                judgInput.style.borderColor = '#ced4da';
            }
        });
    }

    // Pasang Event Listener:
    // - Saat mengetik ('input'): HANYA gabung teks / hitung rumus / kunci pasangan (TANPA alert validasi)
    // - Saat selesai mengetik ('change'): BARU jalankan checkInputMinMax & changeRange!
    container.querySelectorAll('.dyn-unit-val, .dyn-unit-sel').forEach(function(el) {
        let colId = el.getAttribute('data-target-col');
        el.addEventListener('input', function() {
            syncUnitInputGroup(colId, false);
            enforceExclusiveGroups();
            evaluateAutoJudgments();
        });
        el.addEventListener('change', function() {
            syncUnitInputGroup(colId, true);
            enforceExclusiveGroups();
            evaluateAutoJudgments();
        });
        syncUnitInputGroup(colId, false);
    });

    container.querySelectorAll('.dyn-number-input').forEach(function(el) {
        el.addEventListener('input', function() {
            if (el.value === '' && !el.hasAttribute('readonly')) {
                el.style.backgroundColor = '';
                el.dataset.hasError = '0';
            }
            enforceExclusiveGroups();
            recalculateFormulas();
            evaluateAutoJudgments();
        });
        el.addEventListener('change', function() {
            checkInputMinMax(el, true);
            enforceExclusiveGroups();
            recalculateFormulas();
            evaluateAutoJudgments();
        });
    });

    // 2B. FUNGSI GABUNG & FORMAT DATE PICKER KOMPOSIT (YEAR & MONTH, MONTH & DATE, FULL + NAMA BULAN)
    const DYN_DATE_MONTH_MAPS = {
        short_en: ['', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        long_en:  ['', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
        short_id: ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
        long_id:  ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember']
    };

    function formatDynDateMonth(mNumInt, monthFmt) {
        if (!mNumInt || mNumInt < 1 || mNumInt > 12) return '';
        if (monthFmt !== 'number' && DYN_DATE_MONTH_MAPS[monthFmt]) {
            return DYN_DATE_MONTH_MAPS[monthFmt][mNumInt] || '';
        }
        return String(mNumInt).padStart(2, '0');
    }

    function syncDatePickerGroup(groupEl) {
        if (!groupEl) return;
        let colId    = groupEl.getAttribute('data-target-col');
        let hiddenEl = colId ? container.querySelector('#' + colId) : null;
        if (!hiddenEl) return;

        let partsStr = (groupEl.getAttribute('data-date-parts') || '').split(',').map(function(s) { return s.trim(); }).filter(Boolean);
        let mFmt     = groupEl.getAttribute('data-month-format') || 'number';
        let badgeEl  = groupEl.querySelector('.dyn-date-output-badge');

        let nativePicker = groupEl.querySelector('.dyn-date-native');
        if (nativePicker) {
            let iso = (nativePicker.value || '').trim();
            if (iso === '-') {
                hiddenEl.value = '-';
                if (badgeEl) badgeEl.textContent = '-';
                return;
            }
            let m = iso.match(/^(\d{4})-(\d{2})-(\d{2})$/);
            if (m) {
                let mStr = formatDynDateMonth(parseInt(m[2], 10), mFmt);
                let out  = (mFmt === 'number') ? (m[1] + '-' + mStr + '-' + m[3]) : (m[3] + ' ' + mStr + ' ' + m[1]);
                hiddenEl.value = out;
                if (badgeEl) badgeEl.textContent = out;
            } else {
                hiddenEl.value = '';
                if (badgeEl) badgeEl.textContent = '';
            }
            return;
        }

        let selY = groupEl.querySelector('.dyn-date-part-year');
        let selM = groupEl.querySelector('.dyn-date-part-month');
        let selD = groupEl.querySelector('.dyn-date-part-day');

        let hasY = partsStr.indexOf('year') !== -1;
        let hasM = partsStr.indexOf('month') !== -1;
        let hasD = partsStr.indexOf('day') !== -1;

        let yVal = selY ? (selY.value || '').trim() : '';
        let mVal = selM ? (selM.value || '').trim() : '';
        let dVal = selD ? (selD.value || '').trim() : '';

        if (yVal === '-' || mVal === '-' || dVal === '-') {
            hiddenEl.value = '-';
            if (badgeEl) badgeEl.textContent = '-';
            return;
        }

        if ((hasY && !yVal) || (hasM && !mVal) || (hasD && !dVal)) {
            hiddenEl.value = '';
            if (badgeEl) badgeEl.textContent = '';
            return;
        }

        let mStr = hasM ? formatDynDateMonth(parseInt(mVal, 10), mFmt) : '';
        let out  = '';
        if (hasY && hasM && hasD) {
            out = (mFmt === 'number') ? (yVal + '-' + mStr + '-' + dVal) : (dVal + ' ' + mStr + ' ' + yVal);
        } else if (hasY && hasM) {
            out = (mFmt === 'number') ? (yVal + '-' + mStr) : (mStr + ' ' + yVal);
        } else if (hasM && hasD) {
            out = (mFmt === 'number') ? (mStr + '-' + dVal) : (dVal + ' ' + mStr);
        } else if (hasY && hasD) {
            out = yVal + '-' + dVal;
        } else if (hasY) {
            out = yVal;
        } else if (hasM) {
            out = mStr;
        } else if (hasD) {
            out = dVal;
        }

        hiddenEl.value = out;
        if (badgeEl) badgeEl.textContent = out;
    }

    container.querySelectorAll('.dyn-date-group').forEach(function(grpEl) {
        grpEl.querySelectorAll('.dyn-date-part, .dyn-date-native').forEach(function(el) {
            el.addEventListener('change', function() {
                syncDatePickerGroup(grpEl);
                enforceExclusiveGroups();
                evaluateAutoJudgments();
            });
        });
    });

    container.querySelectorAll('.dyn-input-el:not(.dyn-number-input):not(.dyn-unit-val)').forEach(function(el) {
        el.addEventListener('change', function() {
            enforceExclusiveGroups();
            evaluateAutoJudgments();
        });
        el.addEventListener('input', function() {
            enforceExclusiveGroups();
            evaluateAutoJudgments();
        });
    });

    // Sinkronisasi penuh Mode Mesin Stand By (mengisi "-" ke parameter & "Mesin Stand By" ke kolom Note)
    function findContainerNoteElement() {
        let explicit = container.querySelector('[data-is-note="1"]');
        if (explicit) return explicit;

        let rows = container.querySelectorAll('table tbody tr');
        for (let i = rows.length - 1; i >= 0; i--) {
            let cells = rows[i].querySelectorAll('td:not(:last-child), th');
            let txt = '';
            cells.forEach(function(c) { txt += ' ' + (c.textContent || '').toLowerCase(); });
            if (txt.indexOf('note') !== -1 || txt.indexOf('catatan') !== -1) {
                let candidate = rows[i].querySelector('textarea, input[type="text"]');
                if (candidate && !candidate.classList.contains('dyn-auto-judgment')) return candidate;
            }
        }
        return null;
    }

    function applyContainerStandbyMode(isActive) {
        let noteEl = findContainerNoteElement();
        let fallbackNoteBanner = container.querySelector('.dyn-standby-note-fallback');

        if (isActive) {
            container.querySelectorAll('input, select, textarea').forEach(function(el) {
                if (el.getAttribute('data-estafet-past') === '1' || el.getAttribute('data-estafet-future') === '1') return;
                let elType = (el.getAttribute('type') || '').toLowerCase();
                let elName = el.getAttribute('name') || '';
                if (elType === 'hidden') {
                    if (elName.indexOf('par') === 0) {
                        el.value = '-';
                    }
                    return;
                }

                if (noteEl && el === noteEl) {
                    el.readOnly = false;
                    el.disabled = false;
                    el.required = true;
                    if (!el.value.trim() || el.value.trim() === '-') {
                        el.value = 'Mesin Stand By';
                    }
                    el.style.border = '2px solid #ffc107';
                    el.style.backgroundColor = '#fffde7';
                    return;
                }

                if (el.tagName === 'SELECT') {
                    if (el.required) {
                        el.dataset.origRequired = '1';
                        el.required = false;
                    }
                    let hasDash = Array.from(el.options).some(function(o) { return o.value === '-'; });
                    if (!hasDash) {
                        let opt = document.createElement('option');
                        opt.value = '-';
                        opt.textContent = '-';
                        opt.className = 'standby-temp-opt';
                        el.appendChild(opt);
                    }
                    el.value = '-';
                    el.style.pointerEvents = 'none';
                    el.style.backgroundColor = '#f8f9fa';
                    el.dataset.hasError = '0';
                } else {
                    if (!el.dataset.origReadonlySaved) {
                        el.dataset.origReadonly = el.readOnly ? '1' : '0';
                        el.dataset.origReadonlySaved = '1';
                    }
                    if (elType === 'number' || elType === 'time' || elType === 'date') {
                        el.dataset.origType = elType;
                        el.setAttribute('type', 'text');
                    }
                    if (el.required) {
                        el.dataset.origRequired = '1';
                        el.required = false;
                    }
                    el.value = '-';
                    el.readOnly = true;
                    el.style.backgroundColor = '#f8f9fa';
                    el.style.color = '#495057';
                    el.dataset.hasError = '0';
                }
            });

            // Jika form Startup ini belum punya parameter Note di tabel, tampilkan simulasi catatan otomatis
            if (!noteEl) {
                if (!fallbackNoteBanner) {
                    fallbackNoteBanner = document.createElement('div');
                    fallbackNoteBanner.className = 'dyn-standby-note-fallback alert alert-warning py-2 px-3 mt-2 mb-0 small';
                    fallbackNoteBanner.style.border = '2px solid #ffc107';
                    fallbackNoteBanner.style.backgroundColor = '#fffde7';
                    fallbackNoteBanner.innerHTML = '<i class="fas fa-pen-nib text-warning me-1"></i> <b>Note / Catatan Otomatis (Mesin Stand By):</b> <code>Mesin Stand By</code> <span class="text-muted">(Tambahkan parameter bernama <b>Note #</b> jika ingin dapat diedit langsung oleh operator di dalam tabel)</span>';
                    container.appendChild(fallbackNoteBanner);
                } else {
                    fallbackNoteBanner.classList.remove('d-none');
                }
            }
        } else {
            if (fallbackNoteBanner) {
                fallbackNoteBanner.classList.add('d-none');
            }
            container.querySelectorAll('input, select, textarea').forEach(function(el) {
                if (el.getAttribute('data-estafet-past') === '1' || el.getAttribute('data-estafet-future') === '1') return;
                let elType = (el.getAttribute('type') || '').toLowerCase();
                let elName = el.getAttribute('name') || '';
                if (elType === 'hidden') {
                    if (elName.indexOf('par') === 0 && el.value === '-') {
                        el.value = '';
                    }
                    return;
                }

                if (noteEl && el === noteEl) {
                    if (el.getAttribute('data-is-required') !== '1') {
                        el.required = false;
                    }
                    if (el.value === 'Mesin Stand By') {
                        el.value = '';
                    }
                    el.style.border = '';
                    el.style.backgroundColor = '';
                    return;
                }

                if (el.tagName === 'SELECT') {
                    el.querySelectorAll('.standby-temp-opt').forEach(function(o) { o.remove(); });
                    el.style.pointerEvents = '';
                    el.style.backgroundColor = '';
                    if (el.value === '-') {
                        let dashOpt = Array.from(el.options).find(function(o) { return o.value === '-'; });
                        el.value = dashOpt ? '-' : '';
                    }
                    if (el.dataset.origRequired === '1' || el.getAttribute('data-is-required') === '1') {
                        el.required = true;
                        delete el.dataset.origRequired;
                    }
                } else {
                    if (el.dataset.origType) {
                        if (el.value === '-') el.value = '';
                        el.setAttribute('type', el.dataset.origType);
                        delete el.dataset.origType;
                    } else if (el.value === '-') {
                        el.value = '';
                    }
                    let wasOrigRo = (el.dataset.origReadonly === '1' || el.classList.contains('dyn-auto-judgment') || el.hasAttribute('data-formula-type'));
                    el.readOnly = wasOrigRo;
                    el.style.backgroundColor = wasOrigRo ? '#e9ecef' : '';
                    el.style.color = '';
                    if (!wasOrigRo && (el.dataset.origRequired === '1' || el.getAttribute('data-is-required') === '1')) {
                        el.required = true;
                        delete el.dataset.origRequired;
                    }
                }
            });
            enforceExclusiveGroups();
            recalculateFormulas();
        }
        syncStandbyRequired();
        evaluateAutoJudgments();
    }

    // Sinkronisasi atribut required saat mode Mesin Stand By aktif/nonaktif
    function syncStandbyRequired() {
        let isStandby = !!(document.getElementById('is-standby') && document.getElementById('is-standby').checked);
        container.querySelectorAll('[data-is-required="1"]').forEach(function(el) {
            if (isStandby) {
                el.removeAttribute('required');
            } else if (!el.disabled && !el.readOnly) {
                el.setAttribute('required', 'required');
            }
        });
    }

    let standbyEl = document.getElementById('is-standby');
    if (standbyEl) {
        standbyEl.addEventListener('change', function() {
            if (!document.body.contains(container)) return;
            if (!document.getElementById('form-input')) {
                applyContainerStandbyMode(standbyEl.checked);
            } else {
                syncStandbyRequired();
                evaluateAutoJudgments();
            }
        });
        if (standbyEl.checked && !document.getElementById('form-input')) {
            applyContainerStandbyMode(true);
        }
    }

    // =========================================================================
    // 7. ENGINE ESTAFET HARIAN OTOMATIS 3 KOLOM (A -> B -> C) PER MESIN
    // =========================================================================
    let isSplitAbcForm = !!container.querySelector('#is-split-abc-form');
    let isEditSheetMode = !!container.querySelector('#number-edit');
    let lastEstafetServerState = null;
    let skippedSlotsLocal = [];

    function setElementValueAndLock(el, valStr, lockType) {
        if (!el) return;
        let isHidden = ((el.getAttribute('type') || '').toLowerCase() === 'hidden');
        if (isHidden) {
            el.value = valStr;
            return;
        }

        // Pulihkan kondisi dasar terlebih dahulu
        el.removeAttribute('data-estafet-past');
        el.removeAttribute('data-estafet-future');
        el.querySelectorAll && el.querySelectorAll('.estafet-temp-opt').forEach(function(o) { o.remove(); });

        if (lockType === 'OPEN') {
            if (el.dataset.estafetOrigType) {
                el.setAttribute('type', el.dataset.estafetOrigType);
                delete el.dataset.estafetOrigType;
            }
            let wasOrigRo = (el.classList.contains('dyn-auto-judgment') || el.hasAttribute('data-formula-type'));
            if (el.tagName === 'SELECT') {
                el.style.pointerEvents = '';
                el.style.backgroundColor = '';
                el.style.color = '';
                if (valStr !== null) el.value = valStr;
            } else {
                el.readOnly = wasOrigRo;
                el.placeholder = '';
                el.style.backgroundColor = wasOrigRo ? '#e9ecef' : '';
                el.style.color = '';
                if (valStr !== null) el.value = valStr;
            }
            if (!wasOrigRo && el.getAttribute('data-is-required') === '1') {
                el.setAttribute('required', 'required');
            }
            el.dataset.hasError = '0';
            return;
        }

        // Lock: PAST (sudah terisi oleh shift sebelumnya / dilewati '-') atau FUTURE (menunggu shift berikutnya)
        el.removeAttribute('required');
        if (lockType === 'PAST') {
            el.setAttribute('data-estafet-past', '1');
        } else {
            el.setAttribute('data-estafet-future', '1');
        }

        if (el.tagName === 'SELECT') {
            let targetV = (valStr !== null && valStr !== undefined) ? String(valStr) : '';
            if (targetV !== '') {
                let hasOpt = Array.from(el.options).some(function(o) { return o.value === targetV; });
                if (!hasOpt) {
                    let opt = document.createElement('option');
                    opt.value = targetV;
                    opt.textContent = targetV;
                    opt.className = 'estafet-temp-opt';
                    el.appendChild(opt);
                }
            }
            el.value = targetV;
            el.style.pointerEvents = 'none';
            el.style.backgroundColor = (lockType === 'PAST') ? '#eef6f0' : '#f8fafc';
            el.style.color = (lockType === 'PAST') ? '#1e293b' : '#94a3b8';
        } else {
            let curType = (el.getAttribute('type') || '').toLowerCase();
            if ((valStr === '-' || lockType === 'FUTURE') && (curType === 'number' || curType === 'time' || curType === 'date')) {
                el.dataset.estafetOrigType = curType;
                el.setAttribute('type', 'text');
            } else if (el.dataset.estafetOrigType && valStr !== '-' && lockType === 'PAST') {
                el.setAttribute('type', el.dataset.estafetOrigType);
                delete el.dataset.estafetOrigType;
            }
            el.value = (valStr !== null && valStr !== undefined) ? String(valStr) : '';
            el.readOnly = true;
            el.placeholder = (lockType === 'FUTURE') ? 'Menunggu Shift' : '';
            el.style.backgroundColor = (lockType === 'PAST') ? '#eef6f0' : '#f8fafc';
            el.style.color = (lockType === 'PAST') ? '#0f172a' : '#94a3b8';
            if (lockType === 'PAST' && el.classList.contains('dyn-number-input') && el.value !== '' && el.value !== '-') {
                checkInputMinMax(el, false);
            } else {
                el.dataset.hasError = '0';
            }
        }
    }

    function renderEstafetBoard(serverState, preferredSlot) {
        if (!isSplitAbcForm || isEditSheetMode) return;

        let isRealInputPage = !!document.getElementById('form-input');
        let machElCheck = document.getElementById('machno-txt');
        let curMachVal  = machElCheck ? (machElCheck.value || '').trim() : '';

        // Jika di halaman Input Operator dan Machine Number belum dipilih, jangan menampilkan seolah-olah Shift A kosong/terkunci!
        if (isRealInputPage && !curMachVal) {
            lastEstafetServerState = null;
            container.querySelectorAll('.estafet-col-hdr').forEach(function(hdr) {
                hdr.className = 'estafet-col-hdr fw-bold bg-light text-muted';
            });
            container.querySelectorAll('.estafet-slot-pill').forEach(function(pill) {
                pill.className = 'badge bg-warning text-dark ms-1 estafet-slot-pill';
                pill.textContent = 'Pilih Mesin';
            });
            container.querySelectorAll('[data-estafet-slot="A"], [data-estafet-slot="B"], [data-estafet-slot="C"]').forEach(function(el) {
                setElementValueAndLock(el, '', 'FUTURE');
                if (el.tagName !== 'SELECT') el.placeholder = 'Pilih Machine No. dulu';
            });
            let bannerElWait = container.querySelector('#estafetStatusBanner');
            let txtElWait    = container.querySelector('#estafetStatusText');
            let btnSkipWait  = container.querySelector('#btnEstafetSkipSlot');
            let btnResetWait = container.querySelector('#btnEstafetResetSkip');
            if (bannerElWait && txtElWait) {
                bannerElWait.className = 'alert alert-warning border-warning py-2 px-3 mb-2 d-flex justify-content-between align-items-center flex-wrap gap-2 small shadow-sm';
                txtElWait.innerHTML = '<i class="fas fa-exclamation-triangle text-warning me-1"></i> <b>Pilih <u>Machine Number</u> di atas terlebih dahulu</b> agar data Shift A / B yang sudah diinput hari ini untuk mesin tersebut otomatis dimuat &amp; terkunci aman.';
                if (btnSkipWait) btnSkipWait.classList.add('d-none');
                if (btnResetWait) btnResetWait.classList.add('d-none');
            }
            return;
        }

        lastEstafetServerState = serverState || {
            exists: false,
            number: null,
            filled_slots: [],
            next_slot: 'A',
            slots_data: { DAILY: {}, A: null, B: null, C: null }
        };

        let dbFilled = Array.isArray(lastEstafetServerState.filled_slots) ? lastEstafetServerState.filled_slots.slice() : [];
        let effectiveFilled = dbFilled.concat(skippedSlotsLocal.filter(function(s) { return dbFilled.indexOf(s) === -1; }));

        let firstAvailable = 'FULL';
        ['A', 'B', 'C'].forEach(function(s) {
            if (firstAvailable === 'FULL' && effectiveFilled.indexOf(s) === -1) {
                firstAvailable = s;
            }
        });

        let requestedShift = (preferredSlot !== undefined && preferredSlot !== null)
            ? String(preferredSlot).toUpperCase()
            : resolveActiveShiftCode();
        let shiftWarnMsg = '';
        let activeSlot = firstAvailable;

        if (firstAvailable !== 'FULL' && (requestedShift === 'A' || requestedShift === 'B' || requestedShift === 'C')) {
            if (dbFilled.indexOf(requestedShift) !== -1) {
                // Proteksi anti-tumpang tindih: shift yang dipilih sudah tersimpan di DB, arahkan ke slot kosong berikutnya!
                activeSlot = firstAvailable;
                shiftWarnMsg = 'Shift ' + requestedShift + ' sudah terisi di database (terkunci aman), otomatis diarahkan ke Kolom ' + activeSlot + '.';
            } else if (skippedSlotsLocal.indexOf(requestedShift) !== -1) {
                activeSlot = firstAvailable;
            } else {
                // Hormati pilihan Shift operator secara live saat form sudah diload!
                activeSlot = requestedShift;
            }
        }

        let numInp = container.querySelector('#estafet-sheet-number');
        let slotInp = container.querySelector('#estafet-active-slot');
        if (numInp) numInp.value = lastEstafetServerState.number ? String(lastEstafetServerState.number) : '';
        if (slotInp) slotInp.value = activeSlot;

        // Sinkronkan dropdown Shift Operator (#shift-txt) hanya jika sedang kosong atau bertabrakan dengan slot yang sudah terisi DB
        let globalShiftEl = document.getElementById('shift-txt');
        if (globalShiftEl && (activeSlot === 'A' || activeSlot === 'B' || activeSlot === 'C')) {
            if (!requestedShift || dbFilled.indexOf(requestedShift) !== -1) {
                globalShiftEl.value = activeSlot;
            }
        }

        // 1. Atur kolom HARIAN (1 Kolom Penuh)
        let dailyMap = (lastEstafetServerState.slots_data && lastEstafetServerState.slots_data.DAILY) ? lastEstafetServerState.slots_data.DAILY : {};
        let hasDbSheet = (dbFilled.length > 0);
        container.querySelectorAll('[data-estafet-slot="DAILY"]').forEach(function(el) {
            if (el.classList.contains('dyn-auto-judgment')) return;
            let baseCol = (el.getAttribute('data-base-col') || '').toLowerCase();
            let isNote = (el.getAttribute('data-is-note') === '1');
            let savedVal = (dailyMap[baseCol] !== undefined) ? dailyMap[baseCol] : null;
            let sRule = (el.getAttribute('data-shift-rule') || 'all').toLowerCase();

            if (activeSlot === 'FULL') {
                setElementValueAndLock(el, savedVal !== null ? savedVal : '-', 'PAST');
            } else if (hasDbSheet && savedVal !== null && savedVal !== '' && !isNote) {
                setElementValueAndLock(el, savedVal, 'PAST');
            } else if (!hasDbSheet && ((skippedSlotsLocal.indexOf('A') !== -1) || (activeSlot !== 'A')) && sRule === 'shift_a') {
                setElementValueAndLock(el, '-', 'PAST');
            } else {
                setElementValueAndLock(el, isNote && savedVal && savedVal !== '-' ? savedVal : '', 'OPEN');
            }
        });

        // 2. Atur 3 Kolom Shift (A | B | C)
        ['A', 'B', 'C'].forEach(function(slotCode) {
            let isDbSlot   = (dbFilled.indexOf(slotCode) !== -1);
            let isSkipSlot = (!isDbSlot && skippedSlotsLocal.indexOf(slotCode) !== -1);
            let isActive   = (slotCode === activeSlot);
            let slotValues = (lastEstafetServerState.slots_data && lastEstafetServerState.slots_data[slotCode]) ? lastEstafetServerState.slots_data[slotCode] : {};

            // Update header & highlight kolom A | B | C
            container.querySelectorAll('.estafet-col-hdr[data-slot="' + slotCode + '"]').forEach(function(hdr) {
                hdr.className = 'estafet-col-hdr fw-bold ' + (isActive ? 'bg-primary text-white' : ((isDbSlot || isSkipSlot) ? 'bg-success bg-opacity-25 text-dark' : 'bg-light text-muted'));
            });
            container.querySelectorAll('.estafet-slot-pill[data-slot="' + slotCode + '"]').forEach(function(pill) {
                if (isActive) {
                    pill.className = 'badge bg-warning text-dark ms-1 estafet-slot-pill';
                    pill.textContent = 'Giliran Aktif';
                } else if (isDbSlot) {
                    let opLbl = slotValues._empid ? ('✔ ' + slotValues._empid) : '✔ Terisi';
                    if (slotValues._preset_variant) opLbl += ' (' + slotValues._preset_variant + ')';
                    pill.className = 'badge bg-success text-white ms-1 estafet-slot-pill';
                    pill.textContent = opLbl;
                } else if (isSkipSlot) {
                    pill.className = 'badge bg-secondary text-white ms-1 estafet-slot-pill';
                    pill.textContent = 'Off (-)';
                } else {
                    pill.className = 'badge bg-light text-muted border ms-1 estafet-slot-pill';
                    pill.textContent = 'Terkunci';
                }
            });

            container.querySelectorAll('[data-estafet-slot="' + slotCode + '"]').forEach(function(el) {
                let baseCol = (el.getAttribute('data-base-col') || '').toLowerCase();
                if (isDbSlot) {
                    let v = (slotValues && slotValues[baseCol] !== undefined) ? slotValues[baseCol] : '-';
                    setElementValueAndLock(el, v, 'PAST');
                } else if (isSkipSlot) {
                    setElementValueAndLock(el, '-', 'PAST');
                } else if (isActive) {
                    setElementValueAndLock(el, '', 'OPEN');
                } else {
                    setElementValueAndLock(el, '', 'FUTURE');
                }
            });
        });

        // 3. Update Banner Status & Tombol Lewati Shift Off + Tombol Submit
        let bannerEl  = container.querySelector('#estafetStatusBanner');
        let txtEl     = container.querySelector('#estafetStatusText');
        let btnSkip   = container.querySelector('#btnEstafetSkipSlot');
        let btnReset  = container.querySelector('#btnEstafetResetSkip');
        let submitBtn = document.getElementById('submit');

        if (bannerEl && txtEl) {
            let machEl  = document.getElementById('machno-txt');
            let machVal = machEl ? (machEl.value || '').trim() : '';
            if (activeSlot === 'FULL') {
                bannerEl.className = 'alert alert-success border-success py-2 px-3 mb-2 d-flex justify-content-between align-items-center flex-wrap gap-2 small shadow-sm';
                txtEl.innerHTML = '<i class="fas fa-check-circle me-1"></i> <b>Lembar Harian Lengkap:</b> Seluruh kolom <b>Shift A, B, &amp; C</b> untuk mesin <b>' + (machVal || '-') + '</b> pada tanggal kerja ini sudah terisi penuh.';
                if (btnSkip) btnSkip.classList.add('d-none');
                if (submitBtn && document.getElementById('form-input')) submitBtn.disabled = true;
            } else {
                bannerEl.className = 'alert ' + (shiftWarnMsg ? 'alert-warning border-warning' : 'alert-primary border-primary') + ' py-2 px-3 mb-2 d-flex justify-content-between align-items-center flex-wrap gap-2 small shadow-sm';
                let prevInfo = effectiveFilled.length > 0
                    ? 'Kolom <b>' + effectiveFilled.join(', ') + '</b> sudah dikunci aman (Read-Only).'
                    : 'Lembar baru hari ini.';
                let warnHtml = shiftWarnMsg ? (' <span class="badge bg-danger text-white ms-1">' + shiftWarnMsg + '</span>') : '';
                txtEl.innerHTML = '<i class="fas fa-unlock-alt me-1"></i> <b>Giliran Input Aktif: Kolom Shift ' + activeSlot + '</b>' + (machVal ? ' (Mesin <b>' + machVal + '</b>)' : '') + ' &mdash; ' + prevInfo + ' Anda dapat langsung klik <b>Submit</b> setelah mengisi Kolom <b>' + activeSlot + '</b>.' + warnHtml;
                if (submitBtn && document.getElementById('form-input')) submitBtn.disabled = false;

                if (btnSkip) {
                    if (activeSlot === 'A' || activeSlot === 'B') {
                        let nextLbl = (activeSlot === 'A') ? 'B' : 'C';
                        btnSkip.innerHTML = '<i class="fas fa-step-forward"></i> Mesin Off di Shift ' + activeSlot + '? Lewati ke Kolom ' + nextLbl;
                        btnSkip.classList.remove('d-none');
                    } else {
                        btnSkip.classList.add('d-none');
                    }
                }
            }
            if (btnReset) {
                btnReset.classList.toggle('d-none', skippedSlotsLocal.length === 0);
            }
        }

        // Terapkan ulang aturan Preset Varian yang sedang dipilih untuk kolom yang baru terbuka
        container.querySelectorAll('.dyn-preset-variant-selector').forEach(function(pSel) {
            if (pSel.value !== '') {
                pSel.dispatchEvent(new Event('change'));
            }
        });

        applyContainerShiftRules();
        syncStandbyRequired();
        evaluateAutoJudgments();
    }

    function fetchMachineEstafetState() {
        if (!isSplitAbcForm || isEditSheetMode) return;
        // Jika berada di Live Preview Modal (tanpa #form-input), simulasikan Estafet berdasarkan #lpShiftSimSelect
        if (!document.getElementById('form-input')) {
            let simShift = resolveActiveShiftCode() || 'A';
            skippedSlotsLocal = [];
            let simFilled = [];
            let simData = { DAILY: {}, A: null, B: null, C: null };
            if (simShift === 'B' || simShift === 'C') {
                simFilled.push('A');
                simData.A = { _empid: '002234' };
                container.querySelectorAll('[data-estafet-slot="DAILY"]').forEach(function(el) {
                    let bc = (el.getAttribute('data-base-col') || '').toLowerCase();
                    if (bc && !el.classList.contains('dyn-auto-judgment')) simData.DAILY[bc] = (el.tagName === 'SELECT') ? '✔' : (el.getAttribute('data-min') || '0.40');
                });
                container.querySelectorAll('[data-estafet-slot="A"]').forEach(function(el) {
                    let bc = (el.getAttribute('data-base-col') || '').toLowerCase();
                    if (bc) simData.A[bc] = el.getAttribute('data-min') || '50';
                });
            }
            if (simShift === 'C') {
                simFilled.push('B');
                simData.B = { _empid: '002273' };
                container.querySelectorAll('[data-estafet-slot="B"]').forEach(function(el) {
                    let bc = (el.getAttribute('data-base-col') || '').toLowerCase();
                    if (bc) simData.B[bc] = el.getAttribute('data-min') || '50';
                });
            }
            renderEstafetBoard({
                exists: simFilled.length > 0,
                number: simFilled.length > 0 ? 99001 : null,
                filled_slots: simFilled,
                next_slot: simShift,
                slots_data: simData
            });
            return;
        }

        let procEl = document.getElementById('process-txt');
        let machEl = document.getElementById('machno-txt');
        let dateEl = document.getElementById('date');
        let procVal = procEl ? (procEl.value || '').trim() : '';
        let machVal = machEl ? (machEl.value || '').trim() : '';
        let dateVal = dateEl ? (dateEl.value || '').trim() : '';

        skippedSlotsLocal = [];
        if (!procVal || !machVal) {
            renderEstafetBoard(null);
            return;
        }

        let url = "<?= base_url('startup/estafet-state') ?>?process=" + encodeURIComponent(procVal) + "&machno=" + encodeURIComponent(machVal) + "&date=" + encodeURIComponent(dateVal) + "&_=" + Date.now();
        if (window.jQuery) {
            window.jQuery.ajax({
                url: url,
                type: 'GET',
                dataType: 'json',
                cache: false,
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                success: function(res) {
                    if (!document.body.contains(container)) return;
                    if (res && res.status === 'success') {
                        renderEstafetBoard(res);
                    }
                }
            });
        } else {
            fetch(url, { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (!document.body.contains(container)) return;
                    if (res && res.status === 'success') {
                        renderEstafetBoard(res);
                    }
                })
                .catch(function() {});
        }
    }

    if (isSplitAbcForm && !isEditSheetMode) {
        let btnSkipEl  = container.querySelector('#btnEstafetSkipSlot');
        let btnResetEl = container.querySelector('#btnEstafetResetSkip');
        if (btnSkipEl) {
            btnSkipEl.addEventListener('click', function() {
                let slotInp = container.querySelector('#estafet-active-slot');
                let curAct  = slotInp ? slotInp.value : 'A';
                if ((curAct === 'A' || curAct === 'B') && skippedSlotsLocal.indexOf(curAct) === -1) {
                    skippedSlotsLocal.push(curAct);
                    let nextAfterSkip = (curAct === 'A') ? 'B' : 'C';
                    let gSh = document.getElementById('shift-txt');
                    if (gSh) gSh.value = nextAfterSkip;
                    renderEstafetBoard(lastEstafetServerState, nextAfterSkip);
                }
            });
        }
        if (btnResetEl) {
            btnResetEl.addEventListener('click', function() {
                skippedSlotsLocal = [];
                renderEstafetBoard(lastEstafetServerState, '');
            });
        }

        if (window.jQuery) {
            window.jQuery('#machno-txt').off('change.estafetAbc select2:select.estafetAbc select2:clear.estafetAbc').on('change.estafetAbc select2:select.estafetAbc select2:clear.estafetAbc', function() {
                if (document.body.contains(container)) fetchMachineEstafetState();
            });
            window.jQuery('#date').off('change.estafetAbc').on('change.estafetAbc', function() {
                if (document.body.contains(container)) fetchMachineEstafetState();
            });
        }
        let lpSelEstafet = document.getElementById('lpShiftSimSelect');
        if (lpSelEstafet) {
            lpSelEstafet.addEventListener('change', function() {
                if (document.body.contains(container)) fetchMachineEstafetState();
            });
        }
        fetchMachineEstafetState();
    }

    // Ekspos fungsi validasi Min/Max & Standar Model ke scope global agar dapat dipanggil dari input.php, edit, dan Live Preview
    window.checkInputMinMax = checkInputMinMax;

    function resolveModelStdForInput(el, stds) {
        if (!stds || typeof stds !== 'object') return null;

        let colDb     = (el.getAttribute('data-col-db') || el.id || '').trim().toLowerCase();
        let baseCol   = (el.getAttribute('data-base-col') || '').trim().toLowerCase();
        let colName   = (el.getAttribute('data-col-name') || '').trim();
        let gridPos   = (el.getAttribute('data-grid-pos') || '').trim();
        let paramName = (el.getAttribute('data-param-name') || '').trim();
        let ancRaw    = el.getAttribute('data-ancestor-names') || '';
        let ancList   = [];
        if (ancRaw) {
            try {
                let parsedAnc = JSON.parse(ancRaw);
                if (Array.isArray(parsedAnc)) {
                    ancList = parsedAnc.map(function(s) { return String(s || '').trim(); }).filter(Boolean);
                }
            } catch (e) {}
        }

        let keys = Object.keys(stds);

        // Prioritas 1: Target Kolom Spesifik (target_type === 'column' atau prefix 'col:')
        for (let i = 0; i < keys.length; i++) {
            let k = keys[i];
            let c = stds[k];
            if (!c || typeof c !== 'object') continue;
            let t = String(c.target_type || '').toLowerCase();
            if (t === 'column' || k.indexOf('col:') === 0) {
                let targetCol = String(c.col || k.replace(/^col:/, '')).trim().toLowerCase();
                if (targetCol && (colDb === targetCol || baseCol === targetCol)) {
                    return c;
                }
            }
        }

        // Prioritas 2: Target Grup Parameter (target_type === 'group' atau prefix 'grp:')
        for (let j = 0; j < keys.length; j++) {
            let kg = keys[j];
            let cg = stds[kg];
            if (!cg || typeof cg !== 'object') continue;
            let tg = String(cg.target_type || '').toLowerCase();
            if (tg === 'group' || kg.indexOf('grp:') === 0) {
                let gName   = String(cg.group_name || cg.label || kg.replace(/^grp:/, '')).trim();
                let gPath   = String(cg.label || '').trim();
                let ancPath = ancList.join(' ➔ ');
                let matchByAnc = (gName && ancList.indexOf(gName) !== -1) ||
                                 (gPath && (ancPath === gPath || ancPath.indexOf(gPath + ' ➔ ') === 0));
                let matchByCol = false;
                if (Array.isArray(cg.cols)) {
                    matchByCol = cg.cols.some(function(cc) {
                        let cl = String(cc || '').trim().toLowerCase();
                        return cl && (colDb === cl || baseCol === cl);
                    });
                }
                if (matchByAnc || matchByCol) {
                    return cg;
                }
            }
        }

        // Prioritas 3: Target Baris Matriks 2D eksplisit (target_type === 'grid_row' atau prefix 'grid:')
        for (let m = 0; m < keys.length; m++) {
            let kr = keys[m];
            let cr = stds[kr];
            if (!cr || typeof cr !== 'object') continue;
            let tr = String(cr.target_type || '').toLowerCase();
            if (tr === 'grid_row' || kr.indexOf('grid:') === 0) {
                let targetPos = String(cr.grid_pos || kr.replace(/^grid:/, '')).trim();
                if (targetPos && gridPos && gridPos === targetPos) {
                    return cr;
                }
            }
        }

        // Prioritas 4: Mode Legacy (entri lama tanpa target_type, seperti X/Y/Z/θ & Point 1..7)
        for (let n = 0; n < keys.length; n++) {
            let kl = keys[n];
            let cl = stds[kl];
            if (!cl || typeof cl !== 'object') continue;
            if (cl.target_type || kl.indexOf('col:') === 0 || kl.indexOf('grp:') === 0 || kl.indexOf('grid:') === 0) continue;
            if (
                (colName && (colName === kl || colName.indexOf(kl) === 0 || kl.indexOf(colName) === 0)) ||
                (gridPos && (gridPos === kl || gridPos.indexOf(kl) === 0 || kl.indexOf(gridPos) === 0)) ||
                (paramName && (paramName === kl || paramName.indexOf(kl) === 0 || kl.indexOf(paramName) === 0))
            ) {
                return cl;
            }
        }

        return null;
    }

    function applyModelStandardsToTargetContainer(stds, modelName, targetContainer) {
        let rootEl = targetContainer || container || document.body;
        window.activeModelStandards = stds;

        rootEl.querySelectorAll('.dyn-number-input').forEach(function(el) {
            let cfg        = resolveModelStdForInput(el, stds);
            let stdLabelEl = el.parentNode ? el.parentNode.querySelector('.dyn-std-label') : null;
            let origRo     = (el.getAttribute('data-orig-readonly') === '1');
            let wasModelLocked = (el.getAttribute('data-model-locked') === '1');

            if (cfg) {
                let isAct = (cfg.active === undefined || parseInt(cfg.active) === 1);
                if (!isAct) {
                    el.setAttribute('data-model-locked', '1');
                    el.setAttribute('type', 'text');
                    el.value = '-';
                    el.readOnly = true;
                    el.removeAttribute('required');
                    el.style.backgroundColor = '#e9ecef';
                    el.dataset.hasError = '0';
                    if (stdLabelEl) {
                        stdLabelEl.className = 'dyn-std-label badge bg-secondary d-block mt-1';
                        stdLabelEl.textContent = (modelName ? modelName + ': ' : '') + 'Tidak Diukur';
                    }
                } else {
                    if (wasModelLocked) {
                        el.removeAttribute('data-model-locked');
                        el.setAttribute('type', 'number');
                        if (el.value === '-') el.value = '';
                        el.readOnly = origRo;
                        el.style.backgroundColor = origRo ? '#e9ecef' : '';
                        if (!origRo && el.getAttribute('data-is-required') === '1') {
                            el.setAttribute('required', 'required');
                        }
                    } else if (!origRo) {
                        el.readOnly = false;
                        el.style.backgroundColor = '';
                    }

                    if (cfg.min !== '' && cfg.min !== null && cfg.min !== undefined) {
                        el.setAttribute('data-min', cfg.min);
                    } else {
                        el.removeAttribute('data-min');
                    }
                    if (cfg.max !== '' && cfg.max !== null && cfg.max !== undefined) {
                        el.setAttribute('data-max', cfg.max);
                    } else {
                        el.removeAttribute('data-max');
                    }

                    let minLbl = (cfg.min !== '' && cfg.min !== null && cfg.min !== undefined) ? cfg.min : '-∞';
                    let maxLbl = (cfg.max !== '' && cfg.max !== null && cfg.max !== undefined) ? cfg.max : '∞';
                    if (stdLabelEl) {
                        stdLabelEl.className = 'dyn-std-label text-primary fw-semibold d-block mt-1';
                        stdLabelEl.style.fontSize = '10px';
                        stdLabelEl.textContent = (cfg.min !== null && cfg.min !== '' && cfg.min !== undefined) || (cfg.max !== null && cfg.max !== '' && cfg.max !== undefined)
                            ? ('Std: ' + minLbl + ' ~ ' + maxLbl)
                            : '';
                    }
                }
            } else {
                if (wasModelLocked) {
                    el.removeAttribute('data-model-locked');
                    el.setAttribute('type', 'number');
                    if (el.value === '-') el.value = '';
                    el.readOnly = origRo;
                    el.style.backgroundColor = origRo ? '#e9ecef' : '';
                    if (!origRo && el.getAttribute('data-is-required') === '1') {
                        el.setAttribute('required', 'required');
                    }
                }
                let origMin = el.getAttribute('data-orig-min');
                let origMax = el.getAttribute('data-orig-max');
                if (origMin !== null && origMin !== '') el.setAttribute('data-min', origMin); else el.removeAttribute('data-min');
                if (origMax !== null && origMax !== '') el.setAttribute('data-max', origMax); else el.removeAttribute('data-max');
                if (stdLabelEl) {
                    let defMin = (origMin !== null && origMin !== '') ? origMin : '-∞';
                    let defMax = (origMax !== null && origMax !== '') ? origMax : '∞';
                    stdLabelEl.className = 'dyn-std-label text-muted d-block mt-1';
                    stdLabelEl.style.fontSize = '10px';
                    stdLabelEl.textContent = ((origMin !== null && origMin !== '') || (origMax !== null && origMax !== '')) ? ('Std: ' + defMin + ' ~ ' + defMax) : '';
                }
            }

            checkInputMinMax(el, false);
        });

        evaluateAutoJudgments();
    }

    window.applyDynamicModelStandards = function(stds, modelName, customContainer) {
        let tgt = customContainer || document.getElementById('<?= esc($process_code) ?>') || document.getElementById('form-input') || document.body;
        applyModelStandardsToTargetContainer(stds, modelName, tgt);
    };

    enforceExclusiveGroups();
    applyContainerShiftRules();
    syncStandbyRequired();
    recalculateFormulas();
    evaluateAutoJudgments();

    <?php if (!empty($initial_model_standards) && is_array($initial_model_standards)): ?>
    applyModelStandardsToTargetContainer(
        <?= json_encode($initial_model_standards, JSON_UNESCAPED_UNICODE) ?>,
        <?= json_encode((string)($initial_model_name ?? ''), JSON_UNESCAPED_UNICODE) ?>,
        container
    );
    <?php endif; ?>
})();
</script>