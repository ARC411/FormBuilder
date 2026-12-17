<?php
// --- HELPER REKURSIF UNTUK TABEL HISTORY DINAMIS (WEB, EXCEL, & PDF) ---
if (!function_exists('histResolveEmpId')) {
    /**
     * Resolusi nama karyawan atau raw ID menjadi EmpID resmi dari database secondary (.130 tbempinfa)
     */
    function histResolveEmpId($val) {
        $resolved = \App\Libraries\StartupHistoryConfig::resolveEmpId((string)$val);
        return $resolved !== '' ? $resolved : '-';
    }
}

if (!function_exists('histFormatCheckedEmpId')) {
    /**
     * Resolusi siapa yang menyetujui (Supervisor / Leader / Foreman) ke dalam format EmpID (Jabatan)
     */
    function histFormatCheckedEmpId($row) {
        if (!is_array($row)) return '-';
        $rawStatus = strtolower(trim((string)($row['status'] ?? '')));
        if ($rawStatus === '' || $rawStatus === '-' || (strpos($rawStatus, 'approve') === false && strpos($rawStatus, 'bypass') === false && strpos($rawStatus, 'check') === false)) {
            return '-';
        }
        $spv = trim((string)($row['supervisor'] ?? ''));
        $ldr = trim((string)($row['leader'] ?? ''));
        $frm = trim((string)($row['foreman'] ?? ''));
        if ($spv !== '' && $spv !== '-') {
            return histResolveEmpId($spv) . ' (Supervisor)';
        }
        if ($ldr !== '' && $ldr !== '-') {
            return histResolveEmpId($ldr) . ' (Leader)';
        }
        if ($frm !== '' && $frm !== '-') {
            return histResolveEmpId($frm) . ' (Foreman)';
        }
        return '-';
    }
}

if (!function_exists('histPrepareTree')) {
    function histPrepareTree(array $nodes): array {
        $result = [];
        foreach ($nodes as $node) {
            if (!empty($node['children'])) {
                $node['children'] = histPrepareTree($node['children']);
            }
            if (!empty($node['standar_dinamis']) && !empty($node['children'])) {
                $dyn = is_string($node['standar_dinamis']) ? json_decode($node['standar_dinamis'], true) : $node['standar_dinamis'];
                if (is_array($dyn) && !empty($dyn['options'])) {
                    $stdCol = [
                        'id'              => 'std_' . $node['id'],
                        'parent_id'       => $node['id'],
                        'nama_parameter'  => 'Std (Min)',
                        'kolom_db'        => $dyn['db_col'] ?? 'std_die_bond',
                        'tipe_input'      => 'std_display',
                        'std_suffix'      => $dyn['suffix_text'] ?? ' N',
                        'batas_min'       => null,
                        'batas_max'       => null,
                        'satuan_opsi'     => null,
                        'standar_dinamis' => null,
                        'posisi_grid'     => null,
                        'children'        => []
                    ];
                    array_unshift($node['children'], $stdCol);
                }
            }
            $result[] = $node;
        }
        return $result;
    }
}

if (!function_exists('histCountLeaves')) {
    function histCountLeaves($node, $ignoreGridChildren = false) {
        if (\App\Libraries\SubMatrixHelper::isSubMatrixNode($node)) {
            return \App\Libraries\SubMatrixHelper::countStartupVisualRows($node);
        }
        if (empty($node['children'])) return 1;
        if ($ignoreGridChildren && !empty($node['children'][0]['posisi_grid'])) return 1;
        $count = 0;
        foreach ($node['children'] as $child) {
            $count += histCountLeaves($child, $ignoreGridChildren);
        }
        return $count;
    }
}

if (!function_exists('histGetSubtreeDepth')) {
    function histGetSubtreeDepth($node, $ignoreGridChildren = false) {
        if (\App\Libraries\SubMatrixHelper::isSubMatrixNode($node)) {
            return 2;
        }
        if (empty($node['children'])) return 1;
        if ($ignoreGridChildren && !empty($node['children'][0]['posisi_grid'])) return 1;
        $max = 0;
        foreach ($node['children'] as $child) {
            $d = histGetSubtreeDepth($child, $ignoreGridChildren);
            if ($d > $max) $max = $d;
        }
        return $max + 1;
    }
}

if (!function_exists('histFormatCellValue')) {
    function histFormatCellValue($row, $leaf, $isExport = false, $peerLeavesMap = [], $presetRulesByName = []) {
        // Jika kolom teks statis (header_only seperti pada Burn In)
        if (($leaf['tipe_input'] ?? '') === 'header_only') {
            return !empty($leaf['standar_nilai']) ? nl2br(esc($leaf['standar_nilai'])) : '-';
        }

        $colDb = trim((string)($leaf['kolom_db'] ?? ''));
        if ($colDb === '') {
            return !empty($leaf['standar_nilai']) ? nl2br(esc($leaf['standar_nilai'])) : '-';
        }

        if (($leaf['tipe_input'] ?? '') === 'std_display') {
            $rawStd = isset($row[$colDb]) ? trim((string)$row[$colDb]) : '';
            if ($rawStd === '' || $rawStd === '-') return '-';
            $suffix = $leaf['std_suffix'] ?? ' N';
            if (stripos($rawStd, trim($suffix)) === false) {
                return esc($rawStd . $suffix);
            }
            return esc($rawStd);
        }

        $rawVal = isset($row[$colDb]) ? trim((string)$row[$colDb]) : '';

        // Cek apakah baris ini memiliki preset_variant yang menimpa batas Min/Max parameter ini
        $effLeaf = $leaf;
        $rowVariant = strtolower(trim((string)($row['preset_variant'] ?? '')));
        if ($rowVariant !== '' && isset($presetRulesByName[$rowVariant][strtolower($colDb)])) {
            $pRule = $presetRulesByName[$rowVariant][strtolower($colDb)];
            if (isset($pRule['min']) && $pRule['min'] !== '' && $pRule['min'] !== null) {
                $effLeaf['batas_min'] = (float)$pRule['min'];
            }
            if (isset($pRule['max']) && $pRule['max'] !== '' && $pRule['max'] !== null) {
                $effLeaf['batas_max'] = (float)$pRule['max'];
            }
        }

        // Format Tampilan Auto Judgment di History (juga verifikasi jika ada kolom target di baris yang merah/NG)
        if (($leaf['tipe_input'] ?? '') === 'auto_judgment') {
            $hasNg = false;
            $hasActualValue = false;
            if (!empty($peerLeavesMap) && function_exists('histIsLeafValueNg')) {
                $tEval = trim((string)($leaf['target_evaluasi'] ?? '*')) ?: '*';
                $checkKeys = ($tEval === '*')
                    ? array_keys($peerLeavesMap)
                    : array_values(array_intersect(array_keys($peerLeavesMap), array_filter(array_map(fn($s) => strtolower(trim($s)), explode(',', $tEval)))));
                foreach ($checkKeys as $ck) {
                    $peerVal = trim((string)($row[$ck] ?? ''));
                    if ($peerVal === '' || $peerVal === '-') continue;
                    $hasActualValue = true;
                    $peerLeafEff = $peerLeavesMap[$ck];
                    if ($rowVariant !== '' && isset($presetRulesByName[$rowVariant][$ck])) {
                        $pr = $presetRulesByName[$rowVariant][$ck];
                        if (isset($pr['min']) && $pr['min'] !== '' && $pr['min'] !== null) $peerLeafEff['batas_min'] = (float)$pr['min'];
                        if (isset($pr['max']) && $pr['max'] !== '' && $pr['max'] !== null) $peerLeafEff['batas_max'] = (float)$pr['max'];
                    }
                    if (histIsLeafValueNg($peerVal, $peerLeafEff)) {
                        $hasNg = true;
                        break;
                    }
                }
            }
            if ($hasNg) {
                $rawVal = '✖';
            } elseif ($rawVal === '' || $rawVal === '-') {
                if (!empty($peerLeavesMap)) {
                    $rawVal = $hasActualValue ? '✔' : '-';
                } else {
                    return '-';
                }
            } elseif (!empty($peerLeavesMap) && !$hasActualValue && $rawVal !== '✖' && !in_array(strtoupper($rawVal), ['NG', 'X'], true)) {
                $rawVal = '-';
            }

            if ($rawVal === '' || $rawVal === '-') return '-';
            if ($rawVal === '✔' || in_array(strtoupper($rawVal), ['OK', 'V'], true)) {
                return $isExport ? '✔' : '<span class="badge bg-success text-white" style="font-size: 0.95rem;">✔</span>';
            } elseif ($rawVal === '✖' || in_array(strtoupper($rawVal), ['NG', 'X'], true)) {
                return $isExport ? '✖' : '<span class="badge bg-danger text-white" style="font-size: 0.95rem;">✖</span>';
            }
            return esc($rawVal);
        }

        if ($rawVal === '') return '-';

        // Normalisasi nilai legacy OK/V/NG/X pada parameter dropdown_ok_ng menjadi simbol ✔ / ✖
        if (($effLeaf['tipe_input'] ?? '') === 'dropdown_ok_ng' && $rawVal !== '-') {
            $vUp = strtoupper($rawVal);
            if ($rawVal === '✔' || $rawVal === '✓' || in_array($vUp, ['OK', 'V', '√'], true)) {
                return $isExport ? '✔' : '<span class="text-success fw-bold">✔</span>';
            }
            if ($rawVal === '✖' || $rawVal === '✗' || in_array($vUp, ['NG', 'X'], true)) {
                return $isExport ? '✖' : '<span class="text-danger fw-bold">✖</span>';
            }
        }

        if (!$isExport && ($effLeaf['tipe_input'] ?? '') === 'number' && $rawVal !== '-') {
            $min = ($effLeaf['batas_min'] !== null && $effLeaf['batas_min'] !== '') ? (float)$effLeaf['batas_min'] : null;
            $max = ($effLeaf['batas_max'] !== null && $effLeaf['batas_max'] !== '') ? (float)$effLeaf['batas_max'] : null;

            $parts = explode(' ', $rawVal, 2);
            $numPart = $parts[0] ?? '';
            $unitPart = isset($parts[1]) ? trim($parts[1]) : '';

            if ($unitPart !== '' && !empty($leaf['satuan_opsi'])) {
                $units = is_string($leaf['satuan_opsi']) ? json_decode($leaf['satuan_opsi'], true) : $leaf['satuan_opsi'];
                if (is_array($units)) {
                    foreach ($units as $u) {
                        if (isset($u['unit']) && strtolower(trim($u['unit'])) === strtolower($unitPart)) {
                            $min = ($u['min'] !== null && $u['min'] !== '') ? (float)$u['min'] : $min;
                            $max = ($u['max'] !== null && $u['max'] !== '') ? (float)$u['max'] : $max;
                            break;
                        }
                    }
                }
            }

            if (is_numeric($numPart)) {
                $fVal = (float)$numPart;
                $isOutOfRange = false;

                // Cek jika ada rentang ganda
                if (!empty($leaf['rentang_ganda'])) {
                    $rgParts = [];
                    try {
                        $rgRaw = $leaf['rentang_ganda'];
                        if (is_string($rgRaw) && (str_starts_with($rgRaw, '[') || str_starts_with($rgRaw, '{'))) {
                            $parsedRg = json_decode($rgRaw, true);
                            if (is_array($parsedRg) && count($parsedRg) >= 2) {
                                $rgParts = [
                                    (float)$parsedRg[0]['min'], (float)$parsedRg[0]['max'],
                                    (float)$parsedRg[1]['min'], (float)$parsedRg[1]['max']
                                ];
                            }
                        } elseif (is_string($rgRaw)) {
                            $rgParts = array_map('floatval', explode(',', $rgRaw));
                        }
                    } catch(\Throwable $e) {}

                    if (count($rgParts) === 4) {
                        if (!(($fVal >= $rgParts[0] && $fVal <= $rgParts[1]) || ($fVal >= $rgParts[2] && $fVal <= $rgParts[3]))) {
                            $isOutOfRange = true;
                        }
                    }
                } elseif (($min !== null && $fVal < $min) || ($max !== null && $fVal > $max)) {
                    $isOutOfRange = true;
                }

                if ($isOutOfRange) {
                    return '<span style="color: #dc3545; font-weight: bold;">' . esc($rawVal) . '</span>';
                }
            }
        }

        return esc($rawVal);
    }
}

if (!function_exists('histIsStartupJudgmentNode')) {
    function histIsStartupJudgmentNode($node) {
        if (($node['tipe_input'] ?? '') === 'auto_judgment') return true;
        $raw = trim((string)($node['nama_parameter'] ?? ''));
        if ($raw === '' || str_contains($raw, "\n") || mb_strlen($raw) > 60) {
            return false;
        }
        return (bool)preg_match('/\bjudg(e|ment|ement)\b/i', $raw);
    }
}

if (!function_exists('histIsStartupNoteNode')) {
    function histIsStartupNoteNode($node) {
        $raw = trim((string)($node['nama_parameter'] ?? ''));
        if ($raw === '' || str_contains($raw, "\n")) {
            return false;
        }
        // Hanya node khusus catatan (judul diawali Note / Catatan / Lihat Note),
        // bukan item pemeriksaan bertumpuk/panjang yang menyertakan keterangan "Note :" di dalamnya.
        return (bool)preg_match('/^(notes?|catatan|lihat\s+note|keterangan)(\s|$|[:\-\/\(#\*\.])/i', $raw);
    }
}

if (!function_exists('histIsLeafValueNg')) {
    function histIsLeafValueNg($rawVal, $leaf) {
        $rawVal = trim((string)$rawVal);
        if ($rawVal === '' || $rawVal === '-') return false;
        $vUpper = strtoupper($rawVal);
        if ($vUpper === 'NG' || $rawVal === '✖' || $vUpper === 'X') return true;

        if (($leaf['tipe_input'] ?? '') === 'number') {
            $min = ($leaf['batas_min'] !== null && $leaf['batas_min'] !== '') ? (float)$leaf['batas_min'] : null;
            $max = ($leaf['batas_max'] !== null && $leaf['batas_max'] !== '') ? (float)$leaf['batas_max'] : null;

            $parts    = explode(' ', $rawVal, 2);
            $numPart  = $parts[0] ?? '';
            $unitPart = isset($parts[1]) ? trim($parts[1]) : '';

            if (!empty($leaf['satuan_opsi'])) {
                $units = is_string($leaf['satuan_opsi']) ? json_decode($leaf['satuan_opsi'], true) : $leaf['satuan_opsi'];
                if (is_array($units) && !empty($units)) {
                    $matchedUnit = null;
                    if ($unitPart !== '') {
                        foreach ($units as $u) {
                            if (isset($u['unit']) && strtolower(trim((string)$u['unit'])) === strtolower($unitPart)) {
                                $matchedUnit = $u;
                                break;
                            }
                        }
                    }
                    if ($matchedUnit === null) {
                        $matchedUnit = $units[0];
                    }
                    if (isset($matchedUnit['min']) && $matchedUnit['min'] !== null && $matchedUnit['min'] !== '') {
                        $min = (float)$matchedUnit['min'];
                    }
                    if (isset($matchedUnit['max']) && $matchedUnit['max'] !== null && $matchedUnit['max'] !== '') {
                        $max = (float)$matchedUnit['max'];
                    }
                }
            }

            if (is_numeric($numPart)) {
                $fVal = (float)$numPart;
                if (!empty($leaf['rentang_ganda'])) {
                    $rgParts = [];
                    try {
                        $rgRaw = $leaf['rentang_ganda'];
                        if (is_string($rgRaw) && (str_starts_with($rgRaw, '[') || str_starts_with($rgRaw, '{'))) {
                            $parsedRg = json_decode($rgRaw, true);
                            if (is_array($parsedRg) && count($parsedRg) >= 2) {
                                $rgParts = [
                                    (float)$parsedRg[0]['min'], (float)$parsedRg[0]['max'],
                                    (float)$parsedRg[1]['min'], (float)$parsedRg[1]['max']
                                ];
                            }
                        } elseif (is_string($rgRaw)) {
                            $rgParts = array_map('floatval', explode(',', $rgRaw));
                        }
                    } catch (\Throwable $e) {}

                    if (count($rgParts) === 4) {
                        return !(($fVal >= $rgParts[0] && $fVal <= $rgParts[1]) || ($fVal >= $rgParts[2] && $fVal <= $rgParts[3]));
                    }
                }
                if (($min !== null && $fVal < $min) || ($max !== null && $fVal > $max)) {
                    return true;
                }
            }
        }
        return false;
    }
}

if (!function_exists('histCollectStartupMeta')) {
    function histCollectStartupMeta($nodes, &$judgDbCol, &$noteDbCol, &$regularLeafMap, $parentIsJudg = false, $parentIsNote = false, &$judgTargetEval = null) {
        foreach ($nodes as $n) {
            $curIsJudg = $parentIsJudg || histIsStartupJudgmentNode($n);
            $curIsNote = $parentIsNote || histIsStartupNoteNode($n);
            if (!empty($n['children'])) {
                histCollectStartupMeta($n['children'], $judgDbCol, $noteDbCol, $regularLeafMap, $curIsJudg, $curIsNote, $judgTargetEval);
                continue;
            }
            $col = strtolower(trim((string)($n['kolom_db'] ?? '')));
            if ($curIsNote) {
                if ($col !== '' && $noteDbCol === null) {
                    $noteDbCol = $col;
                }
            } elseif ($curIsJudg) {
                if ($col !== '' && $judgDbCol === null) {
                    $judgDbCol = $col;
                    $judgTargetEval = trim((string)($n['target_evaluasi'] ?? '*')) ?: '*';
                }
            } elseif ($col !== '') {
                $regularLeafMap[$col] = $n;
            }
        }
    }
}

if (!function_exists('histPruneStartupFooterNodes')) {
    function histPruneStartupFooterNodes($nodes) {
        $cleaned = [];
        foreach ($nodes as $n) {
            if (histIsStartupNoteNode($n)) {
                continue;
            }
            if (!empty($n['children'])) {
                $n['children'] = histPruneStartupFooterNodes($n['children']);
                if (empty($n['children'])) {
                    continue;
                }
            }
            $cleaned[] = $n;
        }
        return $cleaned;
    }
}

if (!function_exists('histBuildStartupRows')) {
    function histBuildStartupRows($nodes, $currentCol, $maxDepth, &$verticalRows, &$rowIndex, $isRootLevel = false) {
        $no = 1;
        foreach ($nodes as $node) {
            if (histIsStartupNoteNode($node)) {
                continue;
            }
            if ($isRootLevel && histIsStartupJudgmentNode($node) && empty($node['children'])) {
                if (!isset($verticalRows[$rowIndex])) $verticalRows[$rowIndex] = [];
                $verticalRows[$rowIndex][] = [
                    'type'      => 'note_label',
                    'name'      => $node['nama_parameter'],
                    'colspan'   => $maxDepth + 1,
                    'node_data' => $node,
                ];
                $verticalRows[$rowIndex][] = [
                    'type'      => 'input',
                    'node_data' => $node,
                ];
                $rowIndex++;
                continue;
            }
            if (!isset($verticalRows[$rowIndex])) $verticalRows[$rowIndex] = [];

            $rowspan  = histCountLeaves($node);
            $subDepth = histGetSubtreeDepth($node);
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
                histBuildStartupRows($node['children'], $currentCol + $colspan, $maxDepth, $verticalRows, $rowIndex, false);
            }
        }
    }
}

if (!function_exists('histBuildHorizontalHeaders')) {
    function histBuildHorizontalHeaders($nodes, $level, &$headerRows, &$headerLeaves, $maxDepth) {
        if (!isset($headerRows[$level])) $headerRows[$level] = [];
        $nodesList = array_values($nodes);
        $nCount    = count($nodesList);
        $i         = 0;

        while ($i < $nCount) {
            $node            = $nodesList[$i];
            $hasGridChildren = (!empty($node['children']) && !empty($node['children'][0]['posisi_grid']));
            $isPureLeaf      = empty($node['children']);
            $isHeaderLeaf    = ($isPureLeaf || $hasGridChildren);

            // Gabungkan otomatis 2+ leaf sejajar berurutan yang bernama sama persis (cth: (1) Usage Qty: [Angka] | [Wires/Point])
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

            $colspan   = histCountLeaves($node, true);
            $subDepth  = histGetSubtreeDepth($node, true);
            $rowspan   = max(1, ($maxDepth - $level) - ($subDepth - 1));
            $startLeaf = count($headerLeaves);

            $headerDisplay = $node['nama_parameter'];
            if (!empty($node['standar_dinamis'])) {
                $headerDisplay = 'OK:✓ / NG:X';
            }

            $headerRows[$level][] = [
                'name'       => $headerDisplay,
                'colspan'    => $colspan,
                'rowspan'    => $rowspan,
                'start_leaf' => $startLeaf,
                'node_data'  => $node
            ];

            if ($isHeaderLeaf) {
                $headerLeaves[] = $node;
            } else {
                histBuildHorizontalHeaders($node['children'], $level + $rowspan, $headerRows, $headerLeaves, $maxDepth);
            }
            $i++;
        }
    }
}

$isExportMode = !empty($is_export);
$histCatGrp     = \App\Libraries\StartupHistoryConfig::getCategoryGroup((string)($kategori_form ?? ''));
$histCfg        = \App\Libraries\StartupHistoryConfig::resolve($revision ?? null, (string)($kategori_form ?? ''));
$histMode       = $histCfg['template_mode'] ?? 'default';
$histHandledSop = false;

$preparedTree = histPrepareTree($treeParams ?? []);
$kopBoundCols = \App\Libraries\StartupHistoryConfig::getKopBoundParamCols($histCfg);
if (!empty($kopBoundCols)) {
    $preparedTree = \App\Libraries\StartupHistoryConfig::filterOutKopParamNodes($preparedTree, $kopBoundCols);
}
$lenData = count($alldata ?? []);

$tableDomId       = trim((string)($table_dom_id ?? '')) ?: 'table1';
$kopTitleOverride = trim((string)($kop_title_override ?? ''));

$kopRenderCtx = [
    'namaProduk'       => (string)($namaProduk ?? ''),
    'judulProses'      => (string)($judul_proses ?? $process_code),
    'kopTitleOverride' => $kopTitleOverride,
    'prosesInfo'       => is_array($prosesInfo ?? null) ? $prosesInfo : [],
    'machNo'           => (string)($machNo ?? 'ALL MACHINES'),
    'noDok'            => (string)($noDok ?? '-'),
    'revisi'           => (string)($revisi_label ?? '00'),
    'process'          => (string)$process_code,
    'alldata'          => $alldata ?? [],
    'pageNumber'       => (int)($page_number ?? 0),
    'pageTotal'        => (int)($page_total ?? 0),
];
$kopResolvedData  = \App\Libraries\StartupHistoryConfig::resolveKopData($histCfg, $kopRenderCtx);
$kopPreviewBanner = !$isExportMode
    ? \App\Libraries\StartupHistoryConfig::renderKopPreviewBannerHtml($histCfg, $kopRenderCtx, !empty($is_preview))
    : '';
if ($kopTitleOverride !== '') {
    $judul_proses = $kopTitleOverride;
} elseif (!empty($kopResolvedData['is_custom']) && !empty($kopResolvedData['title'])) {
    $judul_proses = $kopResolvedData['title'];
}

$machFallbackActive = \App\Libraries\StartupHistoryConfig::shouldFallbackMachCol(
    $histCfg,
    (string)($kategori_form ?? ''),
    (string)($machNo ?? ''),
    $alldata ?? [],
    $isExportMode,
    !empty($is_split_export)
);
?>

<div class="table-responsive mt-3" id="<?= esc($process_code) ?>">
    <?= !is_cli() ? csrf_field() : ''; ?>
    <input type="hidden" id="cnt-table" value="1">

    <?php if ($kopPreviewBanner !== ''): ?>
        <?= $kopPreviewBanner ?>
    <?php endif; ?>

    <?php if (!$isExportMode && $machFallbackActive): ?>
        <?php $mmDispMode = $histCfg['multi_machine_mode'] ?? 'auto'; ?>
        <div class="alert alert-info py-1 px-2 mb-2 small">
            <i class="fas fa-info-circle me-1"></i>
            Filter <b>Semua Mesin</b> aktif &amp; data berisi lebih dari 1 mesin: kolom <b>Mch. No.</b> ditampilkan sementara di layar agar data tidak ambigu.
            <?php if ($mmDispMode === 'fallback_col'): ?>
                Saat <b>Export Excel/PDF</b>, tabel tetap digabung dengan kolom <b>Mch. No.</b> otomatis.
            <?php else: ?>
                Saat <b>Export Excel/PDF</b>, dokumen otomatis <b>di-split per mesin</b> (1 sheet/halaman per mesin sesuai Kop Surat).
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($histCatGrp === 'startup' && in_array($histMode, ['monthly_1x', 'monthly_shift', 'horizontal_custom'], true)): ?>
        <?php
        $itemsInfo   = \App\Libraries\StartupHistoryConfig::extractItems($preparedTree, $histCfg);
        $hcItems     = $itemsInfo['items'] ?? [];
        $hcNoteItem  = $itemsInfo['note_item'] ?? null;
        $hcLeftCols  = $histCfg['left_cols'] ?? [];
        if ($histMode === 'horizontal_custom' && $machFallbackActive) {
            $hcLeftCols = \App\Libraries\StartupHistoryConfig::injectMachColIntoList($hcLeftCols);
        }
        $hcRightCols = $histCfg['right_cols'] ?? [];
        $hcLegend    = \App\Libraries\StartupHistoryConfig::buildContentsLegend($itemsInfo, $revision ?? [], $histCfg);
        $hcCheckHdr  = $histCfg['check_item_header'] ?? 'Start Up Check Item';
        $hcDayLang   = $histCfg['day_lang'] ?? 'id';
        $hcMachDisp  = !empty($machNo) ? (string)$machNo : '-';
        $hcItemCount = max(1, count($hcItems));
        $hcTotalCols = count($hcLeftCols) + $hcItemCount + count($hcRightCols);
        $histHandledSop = !empty($histCfg['show_contents_box']);

        $renderContentsCard = static function (array $legend, array $notesList = []) {
            ob_start();
            ?>
            <div class="border rounded bg-white p-2 h-100" style="font-size: 0.82rem; border-color: #333 !important;">
                <div class="fw-bold border-bottom pb-1 mb-2 text-dark"><?= esc($legend['title'] ?? 'Contents :') ?></div>
                <?php foreach (($legend['entries'] ?? []) as $ent): ?>
                    <?php if (!empty($ent['is_raw'])): ?>
                        <div style="white-space: pre-line; line-height: 1.5;"><?= esc($ent['title']) ?></div>
                    <?php else: ?>
                        <div class="mb-2" style="line-height: 1.35;">
                            <div><strong><?= esc($ent['code']) ?>.</strong> <?= nl2br(esc($ent['title'])) ?></div>
                            <?php if (!empty($ent['standard'])): ?>
                                <div class="text-muted ps-3">Standard : <?= nl2br(esc($ent['standard'])) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
                <?php if (!empty($legend['sop_extra'])): ?>
                    <div class="border-top pt-2 mt-2 text-secondary" style="white-space: pre-line; line-height: 1.4;"><?= esc($legend['sop_extra']) ?></div>
                <?php endif; ?>
                <div class="border-top pt-2 mt-2">
                    <div class="fw-bold mb-1">Note :</div>
                    <?php if (!empty($notesList)): ?>
                        <ul class="mb-0 ps-3">
                            <?php foreach ($notesList as $nLine): ?>
                                <li><?= esc($nLine) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <div class="text-muted fst-italic">-</div>
                    <?php endif; ?>
                </div>
            </div>
            <?php
            return ob_get_clean();
        };
        ?>

        <?php if ($histMode === 'monthly_1x'): ?>
            <!-- ========================================================================= -->
            <!-- TABEL HISTORY CUSTOM A: LOG BULANAN 1-31 (1x/HARI — ALA FF-D2-006)        -->
            <!-- ========================================================================= -->
            <?php
            $monthsData = \App\Libraries\StartupHistoryConfig::buildMonthlyData(
                $alldata ?? [],
                $itemsInfo,
                $histCfg,
                (string)($dateStart ?? ''),
                (string)($dateEnd ?? ''),
                $isExportMode
            );
            $monthPairs = !empty($histCfg['two_months_side_by_side']) ? array_chunk($monthsData, 2) : array_chunk($monthsData, 1);
            ?>
            <style>
                .hc-monthly-tbl { font-size: 0.78rem; border-color: #444 !important; margin-bottom: 0; }
                .hc-monthly-tbl th, .hc-monthly-tbl td { padding: 2px 5px !important; vertical-align: middle !important; border-color: #666 !important; }
                .hc-monthly-tbl thead th { background-color: #f1f3f5 !important; font-weight: 700; }
                .hc-day-invalid { background-color: #f3f4f6 !important; color: #adb5bd; }
                .hc-cell-ng { color: #dc3545 !important; font-weight: 700; background-color: #fff5f5 !important; }
            </style>
            <?php foreach ($monthPairs as $pairIdx => $pair): ?>
                <?php
                $pairNotes = [];
                foreach ($pair as $mObj) {
                    foreach (($mObj['notes'] ?? []) as $nTxt) $pairNotes[] = $nTxt;
                }
                ?>
                <div class="border rounded bg-white p-2 mb-3 shadow-sm">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 border-bottom pb-2 mb-2">
                        <div>
                            <h6 class="m-0 fw-bold text-uppercase"><?= esc($judul_proses ?? $process_code) ?> (REVISI <?= esc($revisi_label ?? '00') ?>)</h6>
                            <small class="text-muted">Machine No: <strong><?= esc($hcMachDisp) ?></strong><?= !empty($histCfg['time_label']) ? ' &bull; Time: <strong>' . esc($histCfg['time_label']) . '</strong>' : '' ?></small>
                        </div>
                        <span class="badge bg-primary">Template Log Bulanan 1–31 (1x/Hari)</span>
                    </div>

                    <div class="row g-2 align-items-stretch">
                        <?php
                        $showRightContents = !empty($histCfg['show_contents_box']) && (($histCfg['contents_position'] ?? 'right') === 'right');
                        $numTables = count($pair);
                        if ($showRightContents) {
                            $tblColClass = ($numTables >= 2) ? 'col-xl-4 col-lg-6' : 'col-lg-8';
                        } else {
                            $tblColClass = ($numTables >= 2) ? 'col-lg-6' : 'col-12';
                        }
                        ?>
                        <?php foreach ($pair as $mIdx => $mData): ?>
                            <div class="<?= $tblColClass ?>">
                                <div class="d-flex justify-content-between small fw-bold px-1 py-1 bg-light border border-bottom-0">
                                    <span>Month : <?= esc($mData['month_name']) ?></span>
                                    <span>Year : <?= esc($mData['year']) ?></span>
                                </div>
                                <table class="table table-bordered table-hover hc-monthly-tbl" <?= ($pairIdx === 0 && $mIdx === 0) ? 'id="' . esc($tableDomId) . '"' : '' ?>>
                                    <thead class="text-center">
                                        <tr>
                                            <?php foreach ($hcLeftCols as $lk): ?>
                                                <th rowspan="2"><?= esc(\App\Libraries\StartupHistoryConfig::getColLabel($lk)) ?></th>
                                            <?php endforeach; ?>
                                            <th colspan="<?= $hcItemCount ?>"><?= esc($hcCheckHdr) ?></th>
                                            <?php foreach ($hcRightCols as $rk): ?>
                                                <th rowspan="2"><?= esc(\App\Libraries\StartupHistoryConfig::getColLabel($rk)) ?></th>
                                            <?php endforeach; ?>
                                        </tr>
                                        <tr>
                                            <?php if (!empty($hcItems)): ?>
                                                <?php foreach ($hcItems as $it): ?>
                                                    <th title="<?= esc($it['full_label'] . ($it['standard_text'] ? ' | Std: ' . $it['standard_text'] : '')) ?>"><?= esc($it['code']) ?></th>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <th>-</th>
                                            <?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php for ($d = 1; $d <= 31; $d++): ?>
                                            <?php
                                            $slot    = $mData['days'][$d];
                                            $rowObj  = $slot['row'];
                                            $isValid = !empty($slot['valid_date']);
                                            $metaCtx = [
                                                'row_no'         => $d,
                                                'calendar_year'  => $mData['year'],
                                                'calendar_month' => $mData['month'],
                                                'calendar_day'   => $d,
                                                'day_lang'       => $hcDayLang,
                                                'note_item'      => $hcNoteItem,
                                                'note_text'      => $slot['note_text'] ?? '',
                                            ];
                                            ?>
                                            <tr class="<?= !$isValid ? 'hc-day-invalid' : '' ?>">
                                                <?php foreach ($hcLeftCols as $lk): ?>
                                                    <td class="text-center<?= $lk === 'date' ? ' fw-bold' : '' ?>"><?= esc(\App\Libraries\StartupHistoryConfig::getMetaValue($lk, $rowObj, $metaCtx)) ?></td>
                                                <?php endforeach; ?>
                                                <?php if (!empty($hcItems)): ?>
                                                    <?php foreach ($hcItems as $idxIt => $it): ?>
                                                        <?php $cell = $slot['cells'][$idxIt] ?? ['text' => '', 'is_ng' => false]; ?>
                                                        <td class="text-center<?= !empty($cell['is_ng']) ? ' hc-cell-ng' : '' ?>"><?= esc($cell['text']) ?></td>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <td class="text-center"></td>
                                                <?php endif; ?>
                                                <?php foreach ($hcRightCols as $rk): ?>
                                                    <td class="text-center"><?= esc(\App\Libraries\StartupHistoryConfig::getMetaValue($rk, $rowObj, $metaCtx)) ?></td>
                                                <?php endforeach; ?>
                                            </tr>
                                        <?php endfor; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endforeach; ?>

                        <?php if ($showRightContents): ?>
                            <div class="<?= ($numTables >= 2) ? 'col-xl-4 col-lg-12' : 'col-lg-4' ?>">
                                <?= $renderContentsCard($hcLegend, $pairNotes) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($histCfg['show_contents_box']) && !$showRightContents): ?>
                        <div class="mt-2"><?= $renderContentsCard($hcLegend, $pairNotes) ?></div>
                    <?php endif; ?>

                    <div class="mt-2 pt-2 border-top small text-secondary" style="font-size: 0.76rem;">
                        <div class="fw-bold text-dark">Keterangan :</div>
                        <?php foreach (($hcLegend['symbol_notes'] ?? []) as $sn): ?>
                            <div><?= esc($sn) ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>

        <?php elseif ($histMode === 'monthly_shift'): ?>
            <!-- ========================================================================= -->
            <!-- TABEL HISTORY CUSTOM B: LOG BULANAN SPLIT x SHIFT A/B/C (ALA FF-CS-002)   -->
            <!-- ========================================================================= -->
            <?php
            $monthsData = \App\Libraries\StartupHistoryConfig::buildMonthlyData(
                $alldata ?? [],
                $itemsInfo,
                $histCfg,
                (string)($dateStart ?? ''),
                (string)($dateEnd ?? ''),
                $isExportMode
            );
            $splitDay = max(10, min(25, (int)($histCfg['split_day'] ?? 16)));
            $hcShifts = $histCfg['shifts'] ?? ['A', 'B', 'C'];
            $shiftCnt = max(1, count($hcShifts));
            ?>
            <style>
                .hc-shift-tbl { font-size: 0.76rem; border-color: #444 !important; margin-bottom: 0; }
                .hc-shift-tbl th, .hc-shift-tbl td { padding: 1px 4px !important; vertical-align: middle !important; border-color: #666 !important; }
                .hc-shift-tbl thead th { background-color: #f1f3f5 !important; font-weight: 700; }
                .hc-day-invalid { background-color: #f3f4f6 !important; color: #adb5bd; }
                .hc-cell-ng { color: #dc3545 !important; font-weight: 700; background-color: #fff5f5 !important; }
            </style>
            <?php foreach ($monthsData as $mIdx => $mData): ?>
                <?php
                $leftRange  = [1, $splitDay];
                $rightRange = [$splitDay + 1, 31];
                $ranges     = [$leftRange, $rightRange];
                ?>
                <div class="border rounded bg-white p-2 mb-3 shadow-sm">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 border-bottom pb-2 mb-2">
                        <div>
                            <h6 class="m-0 fw-bold text-uppercase"><?= esc($judul_proses ?? $process_code) ?> (REVISI <?= esc($revisi_label ?? '00') ?>)</h6>
                            <small class="text-muted">
                                Month: <strong><?= esc($mData['month_name']) ?></strong> &bull;
                                Year: <strong><?= esc($mData['year']) ?></strong> &bull;
                                Machine No: <strong><?= esc($hcMachDisp) ?></strong>
                                <?= !empty($histCfg['time_label']) ? ' &bull; Time: <strong>' . esc($histCfg['time_label']) . '</strong>' : '' ?>
                            </small>
                        </div>
                        <span class="badge bg-success">Template Log Bulanan Split (1–<?= $splitDay ?> | <?= $splitDay + 1 ?>–31) &times; Shift</span>
                    </div>

                    <div class="row g-2 align-items-start">
                        <?php foreach ($ranges as $rIdx => $rng): ?>
                            <div class="col-xl-6 col-12">
                                <table class="table table-bordered table-hover hc-shift-tbl" <?= ($mIdx === 0 && $rIdx === 0) ? 'id="' . esc($tableDomId) . '"' : '' ?>>
                                    <thead class="text-center">
                                        <tr>
                                            <?php foreach ($hcLeftCols as $lk): ?>
                                                <th rowspan="2"><?= esc(\App\Libraries\StartupHistoryConfig::getColLabel($lk)) ?></th>
                                            <?php endforeach; ?>
                                            <th colspan="<?= $hcItemCount ?>"><?= esc($hcCheckHdr) ?></th>
                                            <?php foreach ($hcRightCols as $rk): ?>
                                                <th rowspan="2"><?= esc(\App\Libraries\StartupHistoryConfig::getColLabel($rk)) ?></th>
                                            <?php endforeach; ?>
                                        </tr>
                                        <tr>
                                            <?php if (!empty($hcItems)): ?>
                                                <?php foreach ($hcItems as $it): ?>
                                                    <th title="<?= esc($it['full_label'] . ($it['standard_text'] ? ' | Std: ' . $it['standard_text'] : '')) ?>"><?= esc($it['code']) ?></th>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <th>-</th>
                                            <?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php for ($d = $rng[0]; $d <= $rng[1]; $d++): ?>
                                            <?php
                                            $dayObj  = $mData['days'][$d];
                                            $isValid = !empty($dayObj['valid_date']);
                                            ?>
                                            <?php foreach ($hcShifts as $sIdx => $shCode): ?>
                                                <?php
                                                $sSlot   = $dayObj['shifts'][$shCode] ?? ['row' => null, 'cells' => [], 'note_text' => ''];
                                                $rowObj  = $sSlot['row'];
                                                $metaCtx = [
                                                    'row_no'         => $d,
                                                    'calendar_year'  => $mData['year'],
                                                    'calendar_month' => $mData['month'],
                                                    'calendar_day'   => $d,
                                                    'calendar_shift' => $shCode,
                                                    'day_lang'       => $hcDayLang,
                                                    'note_item'      => $hcNoteItem,
                                                    'note_text'      => $sSlot['note_text'] ?? '',
                                                ];
                                                ?>
                                                <tr class="<?= !$isValid ? 'hc-day-invalid' : '' ?>">
                                                    <?php foreach ($hcLeftCols as $lk): ?>
                                                        <?php if (in_array($lk, ['date', 'day', 'no'], true)): ?>
                                                            <?php if ($sIdx === 0): ?>
                                                                <td rowspan="<?= $shiftCnt ?>" class="text-center<?= $lk === 'date' ? ' fw-bold' : '' ?>"><?= esc(\App\Libraries\StartupHistoryConfig::getMetaValue($lk, $rowObj, $metaCtx)) ?></td>
                                                            <?php endif; ?>
                                                        <?php else: ?>
                                                            <td class="text-center<?= $lk === 'shift' ? ' fw-bold bg-light' : '' ?>"><?= esc(\App\Libraries\StartupHistoryConfig::getMetaValue($lk, $rowObj, $metaCtx)) ?></td>
                                                        <?php endif; ?>
                                                    <?php endforeach; ?>

                                                    <?php if (!empty($hcItems)): ?>
                                                        <?php foreach ($hcItems as $idxIt => $it): ?>
                                                            <?php $cell = $sSlot['cells'][$idxIt] ?? ['text' => '', 'is_ng' => false]; ?>
                                                            <td class="text-center<?= !empty($cell['is_ng']) ? ' hc-cell-ng' : '' ?>"><?= esc($cell['text']) ?></td>
                                                        <?php endforeach; ?>
                                                    <?php else: ?>
                                                        <td class="text-center"></td>
                                                    <?php endif; ?>

                                                    <?php foreach ($hcRightCols as $rk): ?>
                                                        <td class="text-center"><?= esc(\App\Libraries\StartupHistoryConfig::getMetaValue($rk, $rowObj, $metaCtx)) ?></td>
                                                    <?php endforeach; ?>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endfor; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if (!empty($histCfg['show_contents_box'])): ?>
                        <div class="mt-2"><?= $renderContentsCard($hcLegend, $mData['notes'] ?? []) ?></div>
                    <?php endif; ?>

                    <div class="mt-2 pt-2 border-top small text-secondary" style="font-size: 0.76rem;">
                        <div class="fw-bold text-dark">Keterangan :</div>
                        <?php foreach (($hcLegend['symbol_notes'] ?? []) as $sn): ?>
                            <div><?= esc($sn) ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>

        <?php else: ?>
            <!-- ========================================================================= -->
            <!-- TABEL HISTORY CUSTOM C: MENDATAR CUSTOM (KOLOM SISTEM KIRI/KANAN BEBAS)   -->
            <!-- ========================================================================= -->
            <?php
            $customNotes = [];
            ?>
            <table class="table table-bordered table-hover" id="<?= esc($tableDomId) ?>">
                <thead align="center">
                    <tr>
                        <th colspan="<?= $hcTotalCols ?>" scope="col">
                            <?= esc(mb_strtoupper((string)($judul_proses ?? $process_code), 'UTF-8')) ?> (REVISI <?= esc($revisi_label ?? '00') ?>)
                        </th>
                    </tr>
                    <tr>
                        <?php foreach ($hcLeftCols as $lk): ?>
                            <th rowspan="2"><?= esc(\App\Libraries\StartupHistoryConfig::getColLabel($lk)) ?></th>
                        <?php endforeach; ?>
                        <th colspan="<?= $hcItemCount ?>"><?= esc($hcCheckHdr) ?></th>
                        <?php foreach ($hcRightCols as $rk): ?>
                            <th rowspan="2"><?= esc(\App\Libraries\StartupHistoryConfig::getColLabel($rk)) ?></th>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <?php if (!empty($hcItems)): ?>
                            <?php foreach ($hcItems as $it): ?>
                                <th title="<?= esc($it['full_label'] . ($it['standard_text'] ? ' | Std: ' . $it['standard_text'] : '')) ?>"><?= esc($it['code']) ?></th>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <th>-</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($lenData === 0): ?>
                        <tr>
                            <?php for ($c = 0; $c < $hcTotalCols; $c++): ?>
                                <td align="center">-</td>
                            <?php endfor; ?>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($alldata as $rIdx => $rowObj): ?>
                            <?php
                            $noteText = '';
                            if ($hcNoteItem) {
                                $nFmt = \App\Libraries\StartupHistoryConfig::formatCellValue($rowObj, $hcNoteItem['node'] ?? $hcNoteItem, $isExportMode);
                                $noteText = $nFmt['text'];
                                if ($noteText !== '') {
                                    $dtLbl = (!empty($rowObj['created_at']) && $rowObj['created_at'] !== '-') ? date('d/m', strtotime((string)$rowObj['created_at'])) : ('#' . ($rIdx + 1));
                                    $customNotes[] = $dtLbl . ': ' . $noteText;
                                }
                            }
                            $metaCtx = [
                                'row_no'    => $rIdx + 1,
                                'day_lang'  => $hcDayLang,
                                'note_item' => $hcNoteItem,
                                'note_text' => $noteText,
                            ];
                            ?>
                            <tr>
                                <?php foreach ($hcLeftCols as $lk): ?>
                                    <td align="center"><?= esc(\App\Libraries\StartupHistoryConfig::getMetaValue($lk, $rowObj, $metaCtx)) ?></td>
                                <?php endforeach; ?>
                                <?php if (!empty($hcItems)): ?>
                                    <?php foreach ($hcItems as $it): ?>
                                        <?php $cell = \App\Libraries\StartupHistoryConfig::formatCellValue($rowObj, $it['node'] ?? $it, $isExportMode); ?>
                                        <td align="center" <?= !empty($cell['is_ng']) ? 'style="color:#dc3545;font-weight:bold;background:#fff5f5;"' : '' ?>><?= esc($cell['text'] !== '' ? $cell['text'] : '-') ?></td>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <td align="center">-</td>
                                <?php endif; ?>
                                <?php foreach ($hcRightCols as $rk): ?>
                                    <td align="center"><?= esc(\App\Libraries\StartupHistoryConfig::getMetaValue($rk, $rowObj, $metaCtx)) ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <?php if (!empty($histCfg['show_contents_box'])): ?>
                <div class="mt-2"><?= $renderContentsCard($hcLegend, $customNotes) ?></div>
            <?php endif; ?>
        <?php endif; ?>

    <?php elseif ($kategori_form === 'startup' || ($histCatGrp === 'startup' && \App\Libraries\StartupHistoryConfig::isVerticalStartupMode($histMode))): ?>
        <!-- ================================================================= -->
        <!-- TABEL HISTORY 1: STARTUP MENURUN (VERTIKAL)                       -->
        <!-- ================================================================= -->
        <?php
        $judgDbCol = null;
        $noteDbCol = null;
        $judgTargetEval = '*';
        $regularLeafMap = [];
        histCollectStartupMeta($preparedTree, $judgDbCol, $noteDbCol, $regularLeafMap, false, false, $judgTargetEval);
        $startupBodyTree = histPruneStartupFooterNodes($preparedTree);

        $maxDepth = 0;
        foreach ($startupBodyTree as $n) {
            $d = histGetSubtreeDepth($n);
            if ($d > $maxDepth) $maxDepth = $d;
        }
        $maxDepth = max(2, $maxDepth);
        $identityCols = $maxDepth + 1;
        $dataColsSpan = max(1, $lenData);

        $verticalRows = [];
        $rowIndex = 0;
        histBuildStartupRows($startupBodyTree, 0, $maxDepth, $verticalRows, $rowIndex, true);

        $totalVRows = count($verticalRows);
        for ($r = 0; $r < $totalVRows; $r++) {
            if (isset($verticalRows[$r][0]['type']) && $verticalRows[$r][0]['type'] === 'no' && $verticalRows[$r][0]['rowspan'] > 1) {
                $grpEnd = min($totalVRows - 1, $r + $verticalRows[$r][0]['rowspan'] - 1);
                $anchorR = null;
                $anchorIdx = null;
                $anchorName = null;

                for ($sr = $r; $sr <= $grpEnd; $sr++) {
                    $lastParamIdx = null;
                    foreach ($verticalRows[$sr] as $cIdx => $cellItem) {
                        if ($cellItem['type'] === 'param') $lastParamIdx = $cIdx;
                    }
                    if ($lastParamIdx === null) continue;
                    $pCell = $verticalRows[$sr][$lastParamIdx];

                    if ($pCell['rowspan'] === 1 && $pCell['colspan'] === 1 && strlen(trim($pCell['name'])) > 12) {
                        if ($anchorR !== null && trim($pCell['name']) === $anchorName) {
                            $verticalRows[$anchorR][$anchorIdx]['rowspan']++;
                            unset($verticalRows[$sr][$lastParamIdx]);
                            $verticalRows[$sr] = array_values($verticalRows[$sr]);
                        } else {
                            $anchorR = $sr;
                            $anchorIdx = $lastParamIdx;
                            $anchorName = trim($pCell['name']);
                        }
                    } else {
                        $anchorR = null;
                    }
                }
            }
        }

        // Deteksi apakah form Startup ini menggunakan Mode 3 Kolom Shift (A | B | C) dan/atau Blok Sub-Matriks Menyamping
        $histHasSplitAbc = false;
        foreach ($verticalRows as $vrAbc) {
            foreach ($vrAbc as $vcAbc) {
                if ($vcAbc['type'] === 'input' && strtolower(trim((string)($vcAbc['node_data']['shift_rule'] ?? ''))) === 'split_abc') {
                    $histHasSplitAbc = true;
                    break 2;
                }
            }
        }
        $histLayoutInfo = \App\Libraries\SubMatrixHelper::analyzeStartupLayout($startupBodyTree, $histHasSplitAbc);
        $histHasSubMat  = $histLayoutInfo['has_sub_matrix'];
        $histColsPerDay = $histHasSplitAbc ? 3 : $histLayoutInfo['data_span'];

        $dailySheets = [];
        $sheetCount  = 0;
        if ($histHasSplitAbc) {
            $sheetPosByNum = [];
            foreach (($alldata ?? []) as $sRow) {
                if (!is_array($sRow)) continue;
                $numKey = (string)($sRow['number'] ?? uniqid('sh_', true));
                $bNo    = (int)($sRow['par000'] ?? 1);
                if (!isset($sheetPosByNum[$numKey])) {
                    $sheetPosByNum[$numKey] = count($dailySheets);
                    $dailySheets[] = ['head' => $sRow, 1 => null, 2 => null, 3 => null];
                }
                $sPos = $sheetPosByNum[$numKey];
                if ($bNo === 1) {
                    $dailySheets[$sPos]['head'] = $sRow;
                }
                if ($bNo >= 1 && $bNo <= 3) {
                    $dailySheets[$sPos][$bNo] = $sRow;
                }
            }
            $sheetCount   = count($dailySheets);
            $dataColsSpan = max(3, $sheetCount * 3);
        } else {
            $dataColsSpan = max($histColsPerDay, max(1, $lenData) * $histColsPerDay);
        }
        // Konfigurasi Preset Varian (Model / Tipe Chip) untuk baris informasi khusus & evaluasi Min/Max per shift
        $histPresetCfg = !empty($revision['preset_config'])
            ? (is_string($revision['preset_config']) ? json_decode($revision['preset_config'], true) : $revision['preset_config'])
            : null;
        $presetRulesByName = [];
        if (is_array($histPresetCfg) && !empty($histPresetCfg['options'])) {
            foreach ($histPresetCfg['options'] as $pOpt) {
                $pNm = strtolower(trim((string)($pOpt['name'] ?? '')));
                if ($pNm !== '' && !empty($pOpt['rules']) && is_array($pOpt['rules'])) {
                    $normRules = [];
                    foreach ($pOpt['rules'] as $rk => $rv) {
                        $normRules[strtolower(trim((string)$rk))] = $rv;
                    }
                    $presetRulesByName[$pNm] = $normRules;
                }
            }
        }
        $rawPresetLbl   = trim((string)($histPresetCfg['label_dropdown'] ?? ''));
        $presetRowLabel = trim((string)preg_replace('/^pilih\s+/i', '', $rawPresetLbl));
        if ($presetRowLabel === '') {
            $presetRowLabel = 'Varian Standar';
        }
        $hasAnyPresetVal = !empty($histPresetCfg['enabled']);
        if (!$hasAnyPresetVal && !empty($alldata)) {
            foreach ($alldata as $chkRow) {
                $pvChk = trim((string)($chkRow['preset_variant'] ?? ''));
                if ($pvChk !== '' && $pvChk !== '-') {
                    $hasAnyPresetVal = true;
                    break;
                }
            }
        }
        $presetAbcRowRendered = false;

        $useVertCustom  = ($histCatGrp === 'startup' && \App\Libraries\StartupHistoryConfig::isVerticalStartupMode($histMode));
        $vertHdrRows    = $useVertCustom ? ($histCfg['vertical_header_rows'] ?? ['date']) : ['date'];
        $vertFtrRows    = $useVertCustom ? ($histCfg['vertical_footer_rows'] ?? ['operator', 'checked', 'note']) : ['operator', 'checked', 'note'];
        $vertItemHdr    = ($useVertCustom && !empty($histCfg['check_item_header'])) ? (string)$histCfg['check_item_header'] : 'Start Up Check Item';
        $vertResHdr     = ($useVertCustom && !empty($histCfg['vertical_result_header'])) ? (string)$histCfg['vertical_result_header'] : 'Hasil Start Up Check';
        $vertDayLang    = $useVertCustom ? (string)($histCfg['day_lang'] ?? 'id') : 'id';
        $vertShowDay    = $useVertCustom ? in_array('day', $vertHdrRows, true) : $histHasSubMat;
        $vertExtraTop   = $useVertCustom
            ? array_values(array_filter($vertHdrRows, static fn($k) => in_array($k, ['shift_group', 'machno', 'model', 'lotno'], true)))
            : [];

        $hariIdMap = ($vertDayLang === 'en')
            ? [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun']
            : [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'];
        $histPrevRowSplit = false;
        ?>
        <table class="table table-bordered table-hover" id="<?= esc($tableDomId) ?>" data-cols-per-day="<?= $histColsPerDay ?>"<?= $histHasSubMat ? ' data-has-submatrix="1"' : '' ?><?= $useVertCustom ? ' data-custom-vertical-footer="1"' : '' ?>>
            <thead align="center">
                <tr>
                    <th colspan="<?= $identityCols + $dataColsSpan ?>" scope="col">
                        <?= esc(mb_strtoupper((string)($judul_proses ?? $process_code), 'UTF-8')) ?> (REVISI <?= esc($revisi_label ?? '00') ?>)
                    </th>
                </tr>
                <tr>
                    <th scope="col" rowspan="2">No</th>
                    <th scope="col" colspan="<?= max(1, $maxDepth - 1) ?>" rowspan="2"><?= esc($vertItemHdr) ?></th>
                    <th scope="col" rowspan="2">Standard</th>
                    <th scope="col" colspan="<?= $dataColsSpan ?>"><?= esc($vertResHdr) ?></th>
                </tr>
                <tr>
                    <?php if ($histHasSplitAbc): ?>
                        <?php if ($sheetCount > 0): ?>
                            <?php foreach ($dailySheets as $sh): ?>
                                <?php
                                $rawDt = !empty($sh['head']['work_date']) ? (string)$sh['head']['work_date'] : (string)($sh['head']['created_at'] ?? '');
                                $tsDt  = ($rawDt !== '' && $rawDt !== '-') ? strtotime($rawDt) : false;
                                $showDayAbc = $useVertCustom ? $vertShowDay : true;
                                $dtLbl = $tsDt ? (($showDayAbc ? (($hariIdMap[(int)date('N', $tsDt)] ?? '') . ', ') : '') . date('d/m/Y', $tsDt)) : '-';
                                ?>
                                <td colspan="3" class="fw-semibold"><?= esc($dtLbl) ?></td>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <td colspan="3">-</td>
                        <?php endif; ?>
                    <?php elseif ($lenData > 0): ?>
                        <?php for ($i = 0; $i < $lenData; $i++): ?>
                            <?php
                            $rawDtI = !empty($alldata[$i]['work_date']) ? (string)$alldata[$i]['work_date'] : (string)($alldata[$i]['created_at'] ?? '');
                            $tsDtI  = ($rawDtI !== '' && $rawDtI !== '-') ? strtotime($rawDtI) : false;
                            $dtLblI = $tsDtI ? (($vertShowDay ? (($hariIdMap[(int)date('N', $tsDtI)] ?? '') . ', ') : '') . date('d/m/Y', $tsDtI)) : '-';
                            ?>
                            <td<?= $histColsPerDay > 1 ? ' colspan="' . $histColsPerDay . '" class="fw-semibold"' : '' ?>>
                                <?= esc($dtLblI) ?>
                            </td>
                        <?php endfor; ?>
                    <?php else: ?>
                        <td<?= $histColsPerDay > 1 ? ' colspan="' . $histColsPerDay . '"' : '' ?>>-</td>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php
                // Baris info tambahan di bagian atas (Shift/Group, Mch. No., Model, Lot No.) sesuai pilihan template Startup Menurun
                $vertTopMetaLabels = [
                    'shift_group' => 'Shift / Group',
                    'machno'      => 'Mch. No.',
                    'model'       => 'Model',
                    'lotno'       => 'Lot No.',
                ];
                $formatVertTopVal = static function (?array $row, string $key): string {
                    if (!is_array($row)) return '-';
                    if ($key === 'shift_group') {
                        $s = trim((string)($row['shift'] ?? ''));
                        $g = trim((string)($row['group'] ?? $row['group_name'] ?? ''));
                        $v = trim($s . ($s !== '' && $g !== '' ? ' / ' : '') . $g);
                        return $v !== '' ? $v : '-';
                    }
                    if ($key === 'machno') {
                        $v = trim((string)($row['machno'] ?? $row['machine_no'] ?? $row['mch_no'] ?? ''));
                        return $v !== '' ? $v : '-';
                    }
                    if ($key === 'model') {
                        $v = trim((string)($row['model'] ?? $row['model_name'] ?? ''));
                        return $v !== '' ? $v : '-';
                    }
                    if ($key === 'lotno') {
                        $v = trim((string)($row['lotno'] ?? $row['lot_no'] ?? ''));
                        return $v !== '' ? $v : '-';
                    }
                    return '-';
                };
                foreach ($vertExtraTop as $topKey):
                ?>
                    <tr class="table-light">
                        <td colspan="<?= $identityCols ?>"><strong><?= esc($vertTopMetaLabels[$topKey] ?? $topKey) ?></strong></td>
                        <?php if ($histHasSplitAbc): ?>
                            <?php if ($sheetCount > 0): ?>
                                <?php foreach ($dailySheets as $sh): ?>
                                    <td colspan="3" align="center"><?= esc($formatVertTopVal($sh['head'] ?? null, $topKey)) ?></td>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <td colspan="3" align="center">-</td>
                            <?php endif; ?>
                        <?php elseif ($lenData > 0): ?>
                            <?php for ($i = 0; $i < $lenData; $i++): ?>
                                <td<?= $histColsPerDay > 1 ? ' colspan="' . $histColsPerDay . '"' : '' ?> align="center"><?= esc($formatVertTopVal($alldata[$i] ?? null, $topKey)) ?></td>
                            <?php endfor; ?>
                        <?php else: ?>
                            <td<?= $histColsPerDay > 1 ? ' colspan="' . $histColsPerDay . '"' : '' ?> align="center">-</td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                <?php foreach ($verticalRows as $r): ?>
                    <?php
                    $histCurRowSplit = false;
                    foreach ($r as $cTest) {
                        if ($cTest['type'] === 'input' && strtolower(trim((string)($cTest['node_data']['shift_rule'] ?? ''))) === 'split_abc') {
                            $histCurRowSplit = true;
                            break;
                        }
                    }
                    ?>
                    <?php if ($histHasSplitAbc && $histCurRowSplit && !$histPrevRowSplit): ?>
                        <tr>
                            <td colspan="<?= $identityCols ?>" class="bg-light"></td>
                            <?php if ($sheetCount > 0): ?>
                                <?php for ($si = 0; $si < $sheetCount; $si++): ?>
                                    <td align="center" class="bg-light fw-bold">A</td>
                                    <td align="center" class="bg-light fw-bold">B</td>
                                    <td align="center" class="bg-light fw-bold">C</td>
                                <?php endfor; ?>
                            <?php else: ?>
                                <td align="center" class="bg-light fw-bold">A</td>
                                <td align="center" class="bg-light fw-bold">B</td>
                                <td align="center" class="bg-light fw-bold">C</td>
                            <?php endif; ?>
                        </tr>
                        <?php if ($hasAnyPresetVal && !$presetAbcRowRendered): $presetAbcRowRendered = true; ?>
                            <tr class="table-info">
                                <td colspan="<?= $identityCols ?>" class="fw-bold text-primary"><?= esc($presetRowLabel) ?></td>
                                <?php if ($sheetCount > 0): ?>
                                    <?php foreach ($dailySheets as $sh): ?>
                                        <?php foreach ([1, 2, 3] as $bSlot): ?>
                                            <?php
                                            $pvSlot = !empty($sh[$bSlot]['preset_variant']) ? trim((string)$sh[$bSlot]['preset_variant']) : '-';
                                            ?>
                                            <td align="center" class="fw-semibold text-primary"><?= esc($pvSlot !== '' ? $pvSlot : '-') ?></td>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <td align="center">-</td><td align="center">-</td><td align="center">-</td>
                                <?php endif; ?>
                            </tr>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php $histPrevRowSplit = $histCurRowSplit; ?>
                    <tr>
                        <?php foreach ($r as $cell): ?>
                            <?php if ($cell['type'] === 'no'): ?>
                                <td rowspan="<?= $cell['rowspan'] ?>" align="center"><?= $cell['no'] ?></td>
                            <?php elseif ($cell['type'] === 'note_label'): ?>
                                <td colspan="<?= $cell['colspan'] ?>"<?= str_contains((string)$cell['name'], "\n") ? ' class="text-start" style="line-height: 1.4;"' : '' ?>><?= nl2br(esc($cell['name'])) ?></td>
                            <?php elseif ($cell['type'] === 'param'): ?>
                                <?php $isMultiParamHist = str_contains((string)$cell['name'], "\n"); ?>
                                <td rowspan="<?= $cell['rowspan'] ?>" colspan="<?= $cell['colspan'] ?>"<?= $isMultiParamHist ? ' class="text-start" style="line-height: 1.4;"' : '' ?>>
                                    <?= nl2br(esc($cell['name'])) ?>
                                </td>
                            <?php elseif ($cell['type'] === 'submatrix_hdr1'): ?>
                                <?php
                                $hSmTiers  = \App\Libraries\SubMatrixHelper::buildHeaderTiers($cell['cfg'], $histColsPerDay);
                                $hStdHdr   = $cell['cfg']['std_header'] !== '' ? $cell['cfg']['std_header'] : '';
                                $hDayLoops = $histHasSplitAbc ? max(1, $sheetCount) : max(1, $lenData);
                                ?>
                                <td rowspan="<?= $cell['std_rowspan'] ?>" colspan="<?= $cell['std_colspan'] ?>" align="center" class="bg-light fw-bold">
                                    <?= esc($hStdHdr) ?>
                                </td>
                                <?php for ($di = 0; $di < $hDayLoops; $di++): ?>
                                    <?php foreach ($hSmTiers['tier1'] as $th1): ?>
                                        <td colspan="<?= $th1['colspan'] ?>" rowspan="<?= $th1['rowspan'] ?>" align="center" class="bg-light fw-bold">
                                            <?= esc($th1['label']) ?>
                                        </td>
                                    <?php endforeach; ?>
                                <?php endfor; ?>
                            <?php elseif ($cell['type'] === 'submatrix_hdr2'): ?>
                                <?php
                                $hSmTiers2 = \App\Libraries\SubMatrixHelper::buildHeaderTiers($cell['cfg'], $histColsPerDay);
                                $hDayLoops2 = $histHasSplitAbc ? max(1, $sheetCount) : max(1, $lenData);
                                ?>
                                <?php for ($di = 0; $di < $hDayLoops2; $di++): ?>
                                    <?php foreach ($hSmTiers2['tier2'] as $th2): ?>
                                        <td colspan="<?= $th2['colspan'] ?>" align="center" class="bg-light fw-semibold">
                                            <?= esc($th2['label']) ?>
                                        </td>
                                    <?php endforeach; ?>
                                <?php endfor; ?>
                            <?php elseif ($cell['type'] === 'submatrix_row'): ?>
                                <?php
                                $hSmRowNode = $cell['row_node'];
                                $hSmCols    = $cell['cfg']['columns'];
                                $hSmSpans   = \App\Libraries\SubMatrixHelper::calcCellSpans(count($hSmCols), $histColsPerDay);
                                $hSmCells   = \App\Libraries\SubMatrixHelper::mapRowCells($hSmRowNode, $hSmCols);
                                $hRowLabel  = (string)($hSmRowNode['nama_parameter'] ?? '-');
                                if (!empty($hSmRowNode['standar_nilai'])) {
                                    $hRowLabel .= ' (' . $hSmRowNode['standar_nilai'] . ')';
                                }
                                ?>
                                <?php $isMultiSmHist = str_contains($hRowLabel, "\n"); ?>
                                <td colspan="<?= $cell['std_colspan'] ?>" align="<?= $isMultiSmHist ? 'left' : 'center' ?>"<?= $isMultiSmHist ? ' class="text-start" style="line-height: 1.4;"' : '' ?>><?= nl2br(esc($hRowLabel)) ?></td>
                                <?php if ($histHasSplitAbc): ?>
                                    <?php if ($sheetCount > 0): ?>
                                        <?php foreach ($dailySheets as $sh): ?>
                                            <?php $smRowSrc = $sh[1] ?? $sh['head']; ?>
                                            <?php foreach ($hSmCols as $cIdx => $colDef): ?>
                                                <?php $cNode = $hSmCells[$cIdx] ?? null; ?>
                                                <td colspan="<?= $hSmSpans[$cIdx] ?>" align="center"><?= $cNode ? histFormatCellValue($smRowSrc, $cNode, $isExportMode, $regularLeafMap, $presetRulesByName) : '-' ?></td>
                                            <?php endforeach; ?>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <?php foreach ($hSmCols as $cIdx => $colDef): ?>
                                            <td colspan="<?= $hSmSpans[$cIdx] ?>" align="center">-</td>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                <?php elseif ($lenData > 0): ?>
                                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                                        <?php foreach ($hSmCols as $cIdx => $colDef): ?>
                                            <?php $cNode = $hSmCells[$cIdx] ?? null; ?>
                                            <td colspan="<?= $hSmSpans[$cIdx] ?>" align="center"><?= $cNode ? histFormatCellValue($alldata[$i], $cNode, $isExportMode, $regularLeafMap, $presetRulesByName) : '-' ?></td>
                                        <?php endforeach; ?>
                                    <?php endfor; ?>
                                <?php else: ?>
                                    <?php foreach ($hSmCols as $cIdx => $colDef): ?>
                                        <td colspan="<?= $hSmSpans[$cIdx] ?>" align="center">-</td>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            <?php elseif ($cell['type'] === 'input'): ?>
                                <?php if ($histHasSplitAbc): ?>
                                    <?php if ($sheetCount > 0): ?>
                                        <?php foreach ($dailySheets as $sh): ?>
                                            <?php if ($histCurRowSplit): ?>
                                                <?php foreach ([1, 2, 3] as $bSlot): ?>
                                                    <td align="center"><?= !empty($sh[$bSlot]) ? histFormatCellValue($sh[$bSlot], $cell['node_data'], $isExportMode, $regularLeafMap, $presetRulesByName) : '-' ?></td>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <?php
                                                // Jika baris 1 kolom ini adalah Auto-Judgment, periksa juga apakah ada nilai merah/NG di slot B atau C sesuai preset chip masing-masing!
                                                $mergedEvalRow = $sh[1] ?? $sh['head'];
                                                if (histIsStartupJudgmentNode($cell['node_data']) && !empty($regularLeafMap)) {
                                                    foreach ([2, 3] as $chkSlot) {
                                                        if (empty($sh[$chkSlot])) continue;
                                                        $slotVar = strtolower(trim((string)($sh[$chkSlot]['preset_variant'] ?? '')));
                                                        foreach ($regularLeafMap as $rcCol => $rcLeaf) {
                                                            $rcLeafEff = $rcLeaf;
                                                            if ($slotVar !== '' && isset($presetRulesByName[$slotVar][$rcCol])) {
                                                                $pr = $presetRulesByName[$slotVar][$rcCol];
                                                                if (isset($pr['min']) && $pr['min'] !== '' && $pr['min'] !== null) $rcLeafEff['batas_min'] = (float)$pr['min'];
                                                                if (isset($pr['max']) && $pr['max'] !== '' && $pr['max'] !== null) $rcLeafEff['batas_max'] = (float)$pr['max'];
                                                            }
                                                            if (isset($sh[$chkSlot][$rcCol]) && histIsLeafValueNg($sh[$chkSlot][$rcCol], $rcLeafEff)) {
                                                                $jKey = strtolower(trim((string)($cell['node_data']['kolom_db'] ?? '')));
                                                                if ($jKey !== '') $mergedEvalRow[$jKey] = '✖';
                                                                break 2;
                                                            }
                                                        }
                                                    }
                                                }
                                                ?>
                                                <td colspan="3" align="center"><?= histFormatCellValue($mergedEvalRow, $cell['node_data'], $isExportMode, $regularLeafMap, $presetRulesByName) ?></td>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <?php if ($histCurRowSplit): ?>
                                            <td align="center">-</td><td align="center">-</td><td align="center">-</td>
                                        <?php else: ?>
                                            <td colspan="3" align="center">-</td>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                <?php elseif ($lenData > 0): ?>
                                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                                        <td<?= $histColsPerDay > 1 ? ' colspan="' . $histColsPerDay . '"' : '' ?> align="center"><?= histFormatCellValue($alldata[$i], $cell['node_data'], $isExportMode, $regularLeafMap, $presetRulesByName) ?></td>
                                    <?php endfor; ?>
                                <?php else: ?>
                                    <td<?= $histColsPerDay > 1 ? ' colspan="' . $histColsPerDay . '"' : '' ?> align="center">-</td>
                                <?php endif; ?>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$histHasSplitAbc && $hasAnyPresetVal): ?>
                    <tr class="table-info">
                        <td colspan="<?= $identityCols ?>"><strong><?= esc($presetRowLabel) ?></strong></td>
                        <?php if ($lenData > 0): ?>
                            <?php for ($i = 0; $i < $lenData; $i++): ?>
                                <?php $pvRow = !empty($alldata[$i]['preset_variant']) ? trim((string)$alldata[$i]['preset_variant']) : '-'; ?>
                                <td<?= $histColsPerDay > 1 ? ' colspan="' . $histColsPerDay . '"' : '' ?> align="center" class="fw-semibold text-primary"><?= esc($pvRow !== '' ? $pvRow : '-') ?></td>
                            <?php endfor; ?>
                        <?php else: ?>
                            <td<?= $histColsPerDay > 1 ? ' colspan="' . $histColsPerDay . '"' : '' ?> align="center">-</td>
                        <?php endif; ?>
                    </tr>
                <?php endif; ?>

                <!-- BARIS SISTEM BAWAH (FOOTER) STARTUP MENURUN — DINAMIS SESUAI TEMPLATE HISTORY -->
                <?php if (in_array('operator', $vertFtrRows, true)): ?>
                <!-- 1. Operator (by EmpID dari Secondary Database .130) -->
                <tr>
                    <td colspan="<?= $identityCols ?>"><strong>Operator</strong></td>
                    <?php if ($histHasSplitAbc): ?>
                        <?php if ($sheetCount > 0): ?>
                            <?php foreach ($dailySheets as $sh): ?>
                                <?php foreach ([1, 2, 3] as $bSlot): ?>
                                    <?php
                                    $slRow = $sh[$bSlot] ?? null;
                                    $rawOp = is_array($slRow) ? (!empty($slRow['empid']) ? $slRow['empid'] : ($slRow['name'] ?? $slRow['operator'] ?? '-')) : '-';
                                    ?>
                                    <td align="center"><?= esc($slRow ? histResolveEmpId($rawOp) : '-') ?></td>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <td align="center">-</td><td align="center">-</td><td align="center">-</td>
                        <?php endif; ?>
                    <?php elseif ($lenData > 0): ?>
                        <?php for ($i = 0; $i < $lenData; $i++): 
                            $rawOp = !empty($alldata[$i]['empid']) ? $alldata[$i]['empid'] : ($alldata[$i]['name'] ?? $alldata[$i]['operator'] ?? $alldata[$i]['nama'] ?? '-');
                        ?>
                            <td<?= $histColsPerDay > 1 ? ' colspan="' . $histColsPerDay . '"' : '' ?> align="center"><?= esc(histResolveEmpId($rawOp)) ?></td>
                        <?php endfor; ?>
                    <?php else: ?>
                        <td<?= $histColsPerDay > 1 ? ' colspan="' . $histColsPerDay . '"' : '' ?> align="center">-</td>
                    <?php endif; ?>
                </tr>
                <?php endif; ?>

                <?php if (in_array('checked', $vertFtrRows, true)): ?>
                <!-- 2. Checked (by EmpID + Role) -->
                <tr>
                    <td colspan="<?= $identityCols ?>"><strong>Checked</strong></td>
                    <?php if ($histHasSplitAbc): ?>
                        <?php if ($sheetCount > 0): ?>
                            <?php foreach ($dailySheets as $sh): ?>
                                <td colspan="3" align="center"><?= esc(histFormatCheckedEmpId($sh['head'] ?? null)) ?></td>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <td colspan="3" align="center">-</td>
                        <?php endif; ?>
                    <?php elseif ($lenData > 0): ?>
                        <?php for ($i = 0; $i < $lenData; $i++): ?>
                            <td<?= $histColsPerDay > 1 ? ' colspan="' . $histColsPerDay . '"' : '' ?> align="center"><?= esc(histFormatCheckedEmpId($alldata[$i] ?? null)) ?></td>
                        <?php endfor; ?>
                    <?php else: ?>
                        <td<?= $histColsPerDay > 1 ? ' colspan="' . $histColsPerDay . '"' : '' ?> align="center">-</td>
                    <?php endif; ?>
                </tr>
                <?php endif; ?>

                <?php if (in_array('status', $vertFtrRows, true)): ?>
                <!-- 3. Status Approval -->
                <tr>
                    <td colspan="<?= $identityCols ?>"><strong>Status Approval</strong></td>
                    <?php if ($histHasSplitAbc): ?>
                        <?php if ($sheetCount > 0): ?>
                            <?php foreach ($dailySheets as $sh): ?>
                                <?php $stSh = trim((string)($sh['head']['status'] ?? '')); ?>
                                <td colspan="3" align="center"><?= esc($stSh !== '' ? $stSh : '-') ?></td>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <td colspan="3" align="center">-</td>
                        <?php endif; ?>
                    <?php elseif ($lenData > 0): ?>
                        <?php for ($i = 0; $i < $lenData; $i++): ?>
                            <?php $stRow = trim((string)($alldata[$i]['status'] ?? '')); ?>
                            <td<?= $histColsPerDay > 1 ? ' colspan="' . $histColsPerDay . '"' : '' ?> align="center"><?= esc($stRow !== '' ? $stRow : '-') ?></td>
                        <?php endfor; ?>
                    <?php else: ?>
                        <td<?= $histColsPerDay > 1 ? ' colspan="' . $histColsPerDay . '"' : '' ?> align="center">-</td>
                    <?php endif; ?>
                </tr>
                <?php endif; ?>

                <?php if (in_array('time', $vertFtrRows, true)): ?>
                <!-- 4. Time (Jam Input) -->
                <tr>
                    <td colspan="<?= $identityCols ?>"><strong>Time</strong></td>
                    <?php if ($histHasSplitAbc): ?>
                        <?php if ($sheetCount > 0): ?>
                            <?php foreach ($dailySheets as $sh): ?>
                                <?php foreach ([1, 2, 3] as $bSlot): ?>
                                    <?php
                                    $slRowT = $sh[$bSlot] ?? null;
                                    $rawTm  = is_array($slRowT) ? (string)($slRowT['updated_at'] ?? $slRowT['created_at'] ?? '') : '';
                                    $tsTm   = ($rawTm !== '' && $rawTm !== '-') ? strtotime($rawTm) : false;
                                    ?>
                                    <td align="center"><?= esc($tsTm ? date('H:i', $tsTm) : '-') ?></td>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <td align="center">-</td><td align="center">-</td><td align="center">-</td>
                        <?php endif; ?>
                    <?php elseif ($lenData > 0): ?>
                        <?php for ($i = 0; $i < $lenData; $i++):
                            $rawTmI = (string)($alldata[$i]['updated_at'] ?? $alldata[$i]['created_at'] ?? '');
                            $tsTmI  = ($rawTmI !== '' && $rawTmI !== '-') ? strtotime($rawTmI) : false;
                        ?>
                            <td<?= $histColsPerDay > 1 ? ' colspan="' . $histColsPerDay . '"' : '' ?> align="center"><?= esc($tsTmI ? date('H:i', $tsTmI) : '-') ?></td>
                        <?php endfor; ?>
                    <?php else: ?>
                        <td<?= $histColsPerDay > 1 ? ' colspan="' . $histColsPerDay . '"' : '' ?> align="center">-</td>
                    <?php endif; ?>
                </tr>
                <?php endif; ?>

                <?php if (in_array('note', $vertFtrRows, true)): ?>
                <!-- 5. Note # (selalu berada di baris paling bawah agar validEndRow Excel/PDF presisi) -->
                <tr>
                    <td colspan="<?= $identityCols ?>">Note #</td>
                    <?php if ($histHasSplitAbc): ?>
                        <?php if ($sheetCount > 0): ?>
                            <?php foreach ($dailySheets as $sh): ?>
                                <?php
                                $notesCombined = [];
                                foreach ([1 => 'A', 2 => 'B', 3 => 'C'] as $bSlot => $sName) {
                                    if (empty($sh[$bSlot])) continue;
                                    $rSlot = $sh[$bSlot];
                                    $nv = trim((string)($rSlot['note'] ?? $rSlot['catatan'] ?? ''));
                                    if (($nv === '' || $nv === '-') && !empty($noteDbCol) && isset($rSlot[$noteDbCol])) {
                                        $nv = trim((string)$rSlot[$noteDbCol]);
                                    }
                                    if ($nv !== '' && $nv !== '-' && !in_array($nv, $notesCombined, true)) {
                                        $notesCombined[] = $nv;
                                    }
                                }
                                $finalNote = !empty($notesCombined) ? implode(' | ', $notesCombined) : '-';
                                ?>
                                <td colspan="3" align="center"><?= esc($finalNote) ?></td>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <td colspan="3" align="center">-</td>
                        <?php endif; ?>
                    <?php elseif ($lenData > 0): ?>
                        <?php for ($i = 0; $i < $lenData; $i++):
                            $noteVal = trim((string)($alldata[$i]['note'] ?? $alldata[$i]['catatan'] ?? ''));
                            if (($noteVal === '' || $noteVal === '-') && !empty($noteDbCol) && isset($alldata[$i][$noteDbCol])) {
                                $noteVal = trim((string)$alldata[$i][$noteDbCol]);
                            }
                            if (($noteVal === '' || $noteVal === '-') && empty($noteDbCol)) {
                                if (!isset($regularLeafMap['par030']) && !empty($alldata[$i]['par030'])) {
                                    $noteVal = trim((string)$alldata[$i]['par030']);
                                } elseif (!isset($regularLeafMap['par023']) && !empty($alldata[$i]['par023'])) {
                                    $noteVal = trim((string)$alldata[$i]['par023']);
                                }
                            }
                        ?>
                            <td<?= $histColsPerDay > 1 ? ' colspan="' . $histColsPerDay . '"' : '' ?> align="center"><?= esc($noteVal !== '' ? $noteVal : '-') ?></td>
                        <?php endfor; ?>
                    <?php else: ?>
                        <td<?= $histColsPerDay > 1 ? ' colspan="' . $histColsPerDay . '"' : '' ?> align="center">-</td>
                    <?php endif; ?>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>

    <?php else: ?>
        <!-- ========================================================================= -->
        <!-- TABEL HISTORY 2 & 3: STARTUP MENDATAR, PRODUCTION, & FOREGOING            -->
        <!-- ========================================================================= -->
        <?php
        // Pengaturan kolom sistem custom untuk Production / Foregoing (bila template_mode != default)
        $useCustomMetaCols  = ($histCatGrp !== 'startup' && $histMode !== 'default');
        $customLeftCols     = $useCustomMetaCols ? ($histCfg['left_cols'] ?? []) : [];
        if ($useCustomMetaCols && $machFallbackActive) {
            $customLeftCols = \App\Libraries\StartupHistoryConfig::injectMachColIntoList($customLeftCols);
        }
        $customRightCols    = $useCustomMetaCols ? ($histCfg['right_cols'] ?? []) : [];
        $customDayLang      = $histCfg['day_lang'] ?? 'id';
        $customHasTimeInOut = $useCustomMetaCols && in_array('time_in_out', $customLeftCols, true);
        $customHasOpFinish  = $useCustomMetaCols && (in_array('operator_finish', $customLeftCols, true) || in_array('operator_finish', $customRightCols, true));
        $customLeftSpan     = 0;
        foreach ($customLeftCols as $clk) {
            $customLeftSpan += ($clk === 'time_in_out') ? 2 : 1;
        }
        $customRightSpan = count($customRightCols);
        $customLabelCtx  = ['category' => $histCatGrp, 'has_operator_finish' => $customHasOpFinish];

        // Cek apakah ada konfigurasi Lipat / Tumpuk Tabel (stacked_tables) di history_config JSON
        $histRawCfg     = $revision['history_config'] ?? null;
        $histCfgDecoded = is_string($histRawCfg) ? json_decode($histRawCfg, true) : (is_array($histRawCfg) ? $histRawCfg : []);
        $stackedCfgMap  = (is_array($histCfgDecoded) && isset($histCfgDecoded['stacked_tables']) && is_array($histCfgDecoded['stacked_tables']))
            ? $histCfgDecoded['stacked_tables']
            : [];

        $stackedByRootIdx = [];
        $stackedTopNodes  = [];
        if (!empty($stackedCfgMap)) {
            $hTablesMap = [];
            foreach ($preparedTree as $pNode) {
                $ti = !empty($pNode['table_index']) ? (int)$pNode['table_index'] : 1;
                $hTablesMap[$ti][] = $pNode;
            }
            ksort($hTablesMap);

            $t1Nodes = $hTablesMap[1] ?? [];
            $consumedTables = [1 => true];
            foreach ($stackedCfgMap as $tKey => $stRule) {
                $tNum = (int)$tKey;
                $pGrp = strtolower(trim((string)($stRule['parent_group'] ?? '')));
                if ($tNum < 2 || $pGrp === '' || empty($hTablesMap[$tNum])) {
                    continue;
                }
                foreach ($t1Nodes as $rIdx => $rNode) {
                    $rNm = strtolower(trim((string)($rNode['nama_parameter'] ?? '')));
                    if ($rNm === $pGrp) {
                        $stackedByRootIdx[$rIdx][] = $hTablesMap[$tNum];
                        $consumedTables[$tNum] = true;
                        break;
                    }
                }
            }

            if (!empty($stackedByRootIdx)) {
                $stackedTopNodes = $t1Nodes;
                foreach ($hTablesMap as $ti => $tNodes) {
                    if (empty($consumedTables[$ti])) {
                        foreach ($tNodes as $tn) {
                            $stackedTopNodes[] = $tn;
                        }
                    }
                }
            }
        }
        ?>

        <?php if (!empty($stackedByRootIdx)): ?>
            <!-- ========================================================================= -->
            <!-- MODE LIPAT / TUMPUK TABEL (STACKED TABLE: 2+ LAPIS HEADER & SUB-BARIS)    -->
            <!-- ========================================================================= -->
            <?php
            $blockSpecs    = [];
            $maxTiers      = 1;
            $hasTimeInTree = false;
            $allPeerLeaves = [];

            $collectLeavesForPeers = static function (array $leaves) use (&$hasTimeInTree, &$allPeerLeaves): void {
                foreach ($leaves as $lf) {
                    $cDb = strtolower(trim((string)($lf['kolom_db'] ?? '')));
                    if (in_array($cDb, ['par008', 'par009'], true)) {
                        $hasTimeInTree = true;
                    }
                    if ($cDb !== '' && ($lf['tipe_input'] ?? '') !== 'auto_judgment' && ($lf['tipe_input'] ?? '') !== 'header_only') {
                        $allPeerLeaves[$cDb] = $lf;
                    }
                }
            };

            foreach ($stackedTopNodes as $bIdx => $rootNode) {
                if (!empty($stackedByRootIdx[$bIdx])) {
                    $hasBanner  = !empty($rootNode['children']);
                    $tier0Nodes = $hasBanner ? $rootNode['children'] : [$rootNode];
                    $rootNmLow  = strtolower(trim((string)($rootNode['nama_parameter'] ?? '')));

                    $tiers = [];
                    $t0Depth = 1;
                    foreach ($tier0Nodes as $n0) {
                        $d0 = histGetSubtreeDepth($n0, true);
                        if ($d0 > $t0Depth) $t0Depth = $d0;
                    }
                    $t0Rows = []; $t0Leaves = [];
                    histBuildHorizontalHeaders($tier0Nodes, 0, $t0Rows, $t0Leaves, $t0Depth);
                    $collectLeavesForPeers($t0Leaves);
                    $tiers[] = [
                        'nodes'  => $tier0Nodes,
                        'depth'  => $t0Depth,
                        'leaves' => $t0Leaves,
                        'width'  => count($t0Leaves),
                    ];

                    foreach ($stackedByRootIdx[$bIdx] as $sNodes) {
                        // Jika Tabel 2 dibungkus 1 root duplikat bernama mirip induk (mis. "Reject Item (2)"), buka otomatis agar tidak dobel banner
                        if (count($sNodes) === 1 && !empty($sNodes[0]['children'])) {
                            $wrapNm = strtolower(trim((string)($sNodes[0]['nama_parameter'] ?? '')));
                            if ($wrapNm === $rootNmLow || ($rootNmLow !== '' && str_starts_with($wrapNm, $rootNmLow))) {
                                $sNodes = $sNodes[0]['children'];
                            }
                        }
                        $tkDepth = 1;
                        foreach ($sNodes as $nk) {
                            $dk = histGetSubtreeDepth($nk, true);
                            if ($dk > $tkDepth) $tkDepth = $dk;
                        }
                        $tkRows = []; $tkLeaves = [];
                        histBuildHorizontalHeaders($sNodes, 0, $tkRows, $tkLeaves, $tkDepth);
                        $collectLeavesForPeers($tkLeaves);
                        $tiers[] = [
                            'nodes'  => $sNodes,
                            'depth'  => $tkDepth,
                            'leaves' => $tkLeaves,
                            'width'  => count($tkLeaves),
                        ];
                    }

                    $blockWidth = 1;
                    $sumTierDepth = 0;
                    foreach ($tiers as $trItem) {
                        if ($trItem['width'] > $blockWidth) $blockWidth = $trItem['width'];
                        $sumTierDepth += $trItem['depth'];
                    }
                    $blockDepth = ($hasBanner ? 1 : 0) + $sumTierDepth;
                    if (count($tiers) > $maxTiers) {
                        $maxTiers = count($tiers);
                    }

                    $blockSpecs[] = [
                        'is_stacked' => true,
                        'banner'     => $hasBanner ? (string)($rootNode['nama_parameter'] ?? '') : '',
                        'tiers'      => $tiers,
                        'width'      => $blockWidth,
                        'depth'      => $blockDepth,
                    ];
                } else {
                    $w = histCountLeaves($rootNode, true);
                    $d = histGetSubtreeDepth($rootNode, true);
                    $uRows = []; $uLeaves = [];
                    histBuildHorizontalHeaders([$rootNode], 0, $uRows, $uLeaves, max(1, $d));
                    $collectLeavesForPeers($uLeaves);
                    $blockSpecs[] = [
                        'is_stacked' => false,
                        'node'       => $rootNode,
                        'leaves'     => $uLeaves,
                        'width'      => max(1, $w),
                        'depth'      => max(1, $d),
                    ];
                }
            }

            $headerMaxDepth = 1;
            $paramColsTotal = 0;
            foreach ($blockSpecs as $sp) {
                if ($sp['depth'] > $headerMaxDepth) $headerMaxDepth = $sp['depth'];
                $paramColsTotal += $sp['width'];
            }

            $showAutoTimeCols = (!$useCustomMetaCols && $kategori_form === 'production' && !$hasTimeInTree);
            $showFinishCols   = (!$useCustomMetaCols && !empty($show_finish_cols) && ($kategori_form === 'production'));
            if ($showAutoTimeCols || $customHasTimeInOut) {
                $headerMaxDepth = max(2, $headerMaxDepth);
            }

            // Susun matriks baris <thead> bertumpuk yang 100% persegi panjang
            $stackedHeaderRows = [];
            for ($lvl = 0; $lvl < $headerMaxDepth; $lvl++) {
                $stackedHeaderRows[$lvl] = [];
            }

            foreach ($blockSpecs as &$sp) {
                if (!$sp['is_stacked']) {
                    $tmpRows = []; $tmpLeaves = [];
                    histBuildHorizontalHeaders([$sp['node']], 0, $tmpRows, $tmpLeaves, $headerMaxDepth);
                    $sp['leaves'] = $tmpLeaves;
                    for ($lvl = 0; $lvl < $headerMaxDepth; $lvl++) {
                        foreach (($tmpRows[$lvl] ?? []) as $cell) {
                            $stackedHeaderRows[$lvl][] = $cell;
                        }
                    }
                } else {
                    $curLvl = 0;
                    if ($sp['banner'] !== '') {
                        $stackedHeaderRows[0][] = [
                            'name'    => $sp['banner'],
                            'colspan' => $sp['width'],
                            'rowspan' => 1,
                        ];
                        $curLvl = 1;
                    }
                    $tCnt = count($sp['tiers']);
                    for ($ti = 0; $ti < $tCnt; $ti++) {
                        $tierD      = $sp['tiers'][$ti]['depth'];
                        $extraSlack = ($ti === $tCnt - 1) ? max(0, $headerMaxDepth - ($curLvl + $tierD)) : 0;
                        $effDepth   = $tierD + $extraSlack;
                        $tRows = []; $tLeaves = [];
                        histBuildHorizontalHeaders($sp['tiers'][$ti]['nodes'], 0, $tRows, $tLeaves, $effDepth);
                        $sp['tiers'][$ti]['leaves'] = $tLeaves;

                        for ($sub = 0; $sub < $effDepth; $sub++) {
                            foreach (($tRows[$sub] ?? []) as $cell) {
                                $stackedHeaderRows[$curLvl + $sub][] = $cell;
                            }
                        }
                        if (count($tLeaves) < $sp['width']) {
                            $stackedHeaderRows[$curLvl][] = [
                                'name'    => '',
                                'colspan' => $sp['width'] - count($tLeaves),
                                'rowspan' => $effDepth,
                            ];
                        }
                        $curLvl += $effDepth;
                    }
                }
            }
            unset($sp);

            $metaColCount     = ($kategori_form === 'production') ? ($showFinishCols ? 9 : 7) : (($kategori_form === 'startup_horizontal') ? 6 : 7);
            $extraTimeCols    = $showAutoTimeCols ? 2 : 0;
            $leftMetaTotal    = $useCustomMetaCols ? $customLeftSpan : ($metaColCount + $extraTimeCols);
            $rightMetaTotal   = $useCustomMetaCols ? $customRightSpan : 0;
            $totalTableCols   = $leftMetaTotal + $paramColsTotal + $rightMetaTotal;

            // Deteksi apakah data DB lama tersimpan sebagai 2 baris per lot (cnt-proses=2 dengan number sama & suffix a/b)
            $isLegacySplitDb = false;
            if ($lenData >= $maxTiers && $maxTiers >= 2) {
                $sameNum = isset($alldata[0]['number'], $alldata[1]['number'])
                    && (string)$alldata[0]['number'] !== ''
                    && (string)$alldata[0]['number'] === (string)$alldata[1]['number'];
                if ($sameNum) {
                    foreach ($blockSpecs as $spChk) {
                        if (!empty($spChk['is_stacked']) && !empty($spChk['tiers'][1]['leaves'])) {
                            $firstT1Col = (string)($spChk['tiers'][1]['leaves'][0]['kolom_db'] ?? '');
                            if (preg_match('/^par\d+[a-z]$/i', $firstT1Col) && !array_key_exists($firstT1Col, $alldata[0])) {
                                $isLegacySplitDb = true;
                                break;
                            }
                        }
                    }
                }
            }
            $dataStep = $isLegacySplitDb ? $maxTiers : 1;
            ?>
            <table class="table table-bordered table-hover" id="<?= esc($tableDomId) ?>" data-rows-per-entry="<?= $maxTiers ?>">
                <thead align="center">
                    <tr>
                        <th colspan="<?= $totalTableCols ?>" scope="col">
                            <?= esc(mb_strtoupper((string)($judul_proses ?? $process_code), 'UTF-8')) ?> (REVISI <?= esc($revisi_label ?? '00') ?>)
                        </th>
                    </tr>
                    <?php for ($lvl = 0; $lvl < $headerMaxDepth; $lvl++): ?>
                        <tr>
                            <?php if ($lvl === 0): ?>
                                <?php if ($useCustomMetaCols): ?>
                                    <?php foreach ($customLeftCols as $clk): ?>
                                        <?php if ($clk === 'time_in_out'): ?>
                                            <th colspan="2" rowspan="<?= max(1, $headerMaxDepth - 1) ?>">Time</th>
                                        <?php else: ?>
                                            <th rowspan="<?= $headerMaxDepth ?>"><?= esc(\App\Libraries\StartupHistoryConfig::getColLabel($clk, $customLabelCtx)) ?></th>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php elseif ($kategori_form === 'production'): ?>
                                    <th rowspan="<?= $headerMaxDepth ?>">No.</th>
                                    <?php if ($showFinishCols): ?>
                                        <th rowspan="<?= $headerMaxDepth ?>">Operator Start</th>
                                        <th rowspan="<?= $headerMaxDepth ?>">Shift/Group</th>
                                        <th rowspan="<?= $headerMaxDepth ?>">Operator Finish</th>
                                        <th rowspan="<?= $headerMaxDepth ?>">Shift/Group</th>
                                    <?php else: ?>
                                        <th rowspan="<?= $headerMaxDepth ?>">Operator</th>
                                        <th rowspan="<?= $headerMaxDepth ?>">Shift/Group</th>
                                    <?php endif; ?>
                                    <th rowspan="<?= $headerMaxDepth ?>">Mch. No.</th>
                                    <th rowspan="<?= $headerMaxDepth ?>">Model</th>
                                    <th rowspan="<?= $headerMaxDepth ?>">Lot No.</th>
                                    <th rowspan="<?= $headerMaxDepth ?>">Date (dd/mm/yyyy)</th>
                                    <?php if ($showAutoTimeCols): ?>
                                        <th colspan="2" rowspan="<?= max(1, $headerMaxDepth - 1) ?>">Time</th>
                                    <?php endif; ?>
                                <?php elseif ($kategori_form === 'startup_horizontal'): ?>
                                    <th rowspan="<?= $headerMaxDepth ?>">No.</th>
                                    <th rowspan="<?= $headerMaxDepth ?>">Date</th>
                                    <th rowspan="<?= $headerMaxDepth ?>">Mch. No.</th>
                                    <th rowspan="<?= $headerMaxDepth ?>">Shift/Group</th>
                                    <th rowspan="<?= $headerMaxDepth ?>">Operator</th>
                                    <th rowspan="<?= $headerMaxDepth ?>">Status Approval</th>
                                <?php else: ?>
                                    <th rowspan="<?= $headerMaxDepth ?>">No.</th>
                                    <th rowspan="<?= $headerMaxDepth ?>">Mch. No.</th>
                                    <th rowspan="<?= $headerMaxDepth ?>">Model</th>
                                    <th rowspan="<?= $headerMaxDepth ?>">Lot No.</th>
                                    <th rowspan="<?= $headerMaxDepth ?>">Operator</th>
                                    <th rowspan="<?= $headerMaxDepth ?>">Shift/Group</th>
                                    <th rowspan="<?= $headerMaxDepth ?>">Date (dd/mm/yyyy)</th>
                                <?php endif; ?>
                            <?php elseif (($showAutoTimeCols || $customHasTimeInOut) && $lvl === $headerMaxDepth - 1): ?>
                                <th>IN</th>
                                <th>OUT</th>
                            <?php endif; ?>

                            <?php foreach (($stackedHeaderRows[$lvl] ?? []) as $hCell): ?>
                                <th colspan="<?= (int)$hCell['colspan'] ?>" rowspan="<?= (int)$hCell['rowspan'] ?>">
                                    <?= nl2br(esc($hCell['name'])) ?>
                                </th>
                            <?php endforeach; ?>

                            <?php if ($lvl === 0 && $useCustomMetaCols && !empty($customRightCols)): ?>
                                <?php foreach ($customRightCols as $crk): ?>
                                    <th rowspan="<?= $headerMaxDepth ?>"><?= esc(\App\Libraries\StartupHistoryConfig::getColLabel($crk, $customLabelCtx)) ?></th>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tr>
                    <?php endfor; ?>
                </thead>
                <tbody>
                    <?php if ($lenData === 0): ?>
                        <?php for ($t = 0; $t < $maxTiers; $t++): ?>
                            <tr>
                                <?php if ($t === 0): ?>
                                    <?php for ($mc = 0; $mc < $leftMetaTotal; $mc++): ?>
                                        <td rowspan="<?= $maxTiers ?>" align="center">-</td>
                                    <?php endfor; ?>
                                <?php endif; ?>
                                <?php foreach ($blockSpecs as $sp): ?>
                                    <?php if (!$sp['is_stacked']): ?>
                                        <?php if ($t === 0): ?>
                                            <?php for ($uc = 0; $uc < $sp['width']; $uc++): ?>
                                                <td rowspan="<?= $maxTiers ?>" align="center">-</td>
                                            <?php endfor; ?>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <?php $bTCnt = count($sp['tiers']); ?>
                                        <?php if ($t < $bTCnt): ?>
                                            <?php $rsA = ($t === $bTCnt - 1 && $bTCnt < $maxTiers) ? ' rowspan="' . ($maxTiers - $t) . '"' : ''; ?>
                                            <?php for ($sc = 0; $sc < $sp['width']; $sc++): ?>
                                                <td<?= $rsA ?> align="center">-</td>
                                            <?php endfor; ?>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                                <?php if ($t === 0 && $rightMetaTotal > 0): ?>
                                    <?php for ($rc = 0; $rc < $rightMetaTotal; $rc++): ?>
                                        <td rowspan="<?= $maxTiers ?>" align="center">-</td>
                                    <?php endfor; ?>
                                <?php endif; ?>
                            </tr>
                        <?php endfor; ?>
                    <?php else: ?>
                        <?php $noUrutStack = 1; ?>
                        <?php for ($i = 0; $i < $lenData; $i += $dataStep): ?>
                            <?php $baseRow = $alldata[$i]; $rowNoCur = $noUrutStack++; ?>
                            <?php $rowMetaCtx = ['row_no' => $rowNoCur, 'day_lang' => $customDayLang, 'empty_dash' => true]; ?>
                            <?php for ($t = 0; $t < $maxTiers; $t++): ?>
                                <?php $tierRow = ($isLegacySplitDb && isset($alldata[$i + $t])) ? $alldata[$i + $t] : $baseRow; ?>
                                <tr>
                                    <?php if ($t === 0): ?>
                                        <?php if ($useCustomMetaCols): ?>
                                            <?php foreach ($customLeftCols as $clk): ?>
                                                <?php if ($clk === 'time_in_out'): ?>
                                                    <td rowspan="<?= $maxTiers ?>" align="center"><?= esc(\App\Libraries\StartupHistoryConfig::getMetaValue('time_in', $baseRow, $rowMetaCtx)) ?></td>
                                                    <td rowspan="<?= $maxTiers ?>" align="center"><?= esc(\App\Libraries\StartupHistoryConfig::getMetaValue('time_out', $baseRow, $rowMetaCtx)) ?></td>
                                                <?php else: ?>
                                                    <td rowspan="<?= $maxTiers ?>" align="center"><?= esc(\App\Libraries\StartupHistoryConfig::getMetaValue($clk, $baseRow, $rowMetaCtx)) ?></td>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                        <td rowspan="<?= $maxTiers ?>" align="center"><?= $rowNoCur ?></td>
                                        <?php if ($kategori_form === 'production'): ?>
                                            <?php
                                            $op1Raw = !empty($baseRow['empid']) ? $baseRow['empid'] : (!empty($baseRow['name']) ? $baseRow['name'] : ($baseRow['operator'] ?? '-'));
                                            $op1Emp = histResolveEmpId($op1Raw);
                                            $op2Raw = !empty($baseRow['empid2']) ? $baseRow['empid2'] : ($baseRow['name2'] ?? '');
                                            $op2Emp = ($op2Raw !== '' && $op2Raw !== '-') ? histResolveEmpId($op2Raw) : '';
                                            $hasOpFinish = ($op2Emp !== '' && $op2Emp !== '-');

                                            $shiftVal = trim((string)($baseRow['shift'] ?? ''));
                                            $groupVal = trim((string)($baseRow['group'] ?? ''));
                                            $shiftGroupStartStr = ($shiftVal !== '' && $shiftVal !== '-')
                                                ? ($shiftVal . ' / ' . ($groupVal !== '' ? $groupVal : '-'))
                                                : ($groupVal !== '' ? $groupVal : '-');

                                            $shift2Val = trim((string)($baseRow['shift2'] ?? ''));
                                            $group2Val = trim((string)($baseRow['group2'] ?? ''));
                                            if ($shift2Val === '1') $shift2Val = 'A';
                                            elseif ($shift2Val === '2') $shift2Val = 'B';
                                            elseif ($shift2Val === '3') $shift2Val = 'C';
                                            $shiftGroupFinishStr = '-';
                                            if ($hasOpFinish && (($shift2Val !== '' && $shift2Val !== '-') || ($group2Val !== '' && $group2Val !== '-'))) {
                                                $shiftGroupFinishStr = ($shift2Val !== '' && $shift2Val !== '-')
                                                    ? ($shift2Val . ($group2Val !== '' && $group2Val !== '-' ? ' / ' . $group2Val : ''))
                                                    : $group2Val;
                                            }

                                            $createdRaw = trim((string)($baseRow['created_at'] ?? ''));
                                            $tsCreated  = ($createdRaw !== '' && $createdRaw !== '-') ? strtotime($createdRaw) : false;
                                            $dateStr    = $tsCreated ? date('d/m/Y', $tsCreated) : '-';
                                            $timeInStr  = (!empty($baseRow['par008']) && $baseRow['par008'] !== '-') ? date('H:i', strtotime((string)$baseRow['par008'])) : '-';
                                            $timeOutStr = ($hasOpFinish && !empty($baseRow['par009']) && $baseRow['par009'] !== '-') ? date('H:i', strtotime((string)$baseRow['par009'])) : '-';
                                            ?>
                                            <td rowspan="<?= $maxTiers ?>" align="center"><?= esc($op1Emp) ?></td>
                                            <td rowspan="<?= $maxTiers ?>" align="center"><?= esc($shiftGroupStartStr) ?></td>
                                            <?php if ($showFinishCols): ?>
                                                <td rowspan="<?= $maxTiers ?>" align="center"><?= esc($hasOpFinish ? $op2Emp : '-') ?></td>
                                                <td rowspan="<?= $maxTiers ?>" align="center"><?= esc($shiftGroupFinishStr) ?></td>
                                            <?php endif; ?>
                                            <td rowspan="<?= $maxTiers ?>" align="center"><?= esc((string)($baseRow['machno'] ?? '-')) ?></td>
                                            <td rowspan="<?= $maxTiers ?>" align="center"><?= esc((string)($baseRow['model'] ?? '-')) ?></td>
                                            <td rowspan="<?= $maxTiers ?>" align="center"><?= esc((string)($baseRow['lotno'] ?? '-')) ?></td>
                                            <td rowspan="<?= $maxTiers ?>" align="center"><?= $dateStr ?></td>
                                            <?php if ($showAutoTimeCols): ?>
                                                <td rowspan="<?= $maxTiers ?>" align="center"><?= $timeInStr ?></td>
                                                <td rowspan="<?= $maxTiers ?>" align="center"><?= $timeOutStr ?></td>
                                            <?php endif; ?>
                                        <?php elseif ($kategori_form === 'startup_horizontal'): ?>
                                            <td rowspan="<?= $maxTiers ?>" align="center"><?= (!empty($baseRow['created_at']) && $baseRow['created_at'] !== '-') ? date('d/m/Y', strtotime((string)$baseRow['created_at'])) : '-' ?></td>
                                            <td rowspan="<?= $maxTiers ?>" align="center"><?= esc((string)($baseRow['machno'] ?? '-')) ?></td>
                                            <td rowspan="<?= $maxTiers ?>" align="center"><?= esc(($baseRow['shift'] ?? '-') . ' / ' . ($baseRow['group'] ?? '-')) ?></td>
                                            <td rowspan="<?= $maxTiers ?>"><?= esc(histResolveEmpId($baseRow['empid'] ?? $baseRow['name'] ?? $baseRow['operator'] ?? $baseRow['nama'] ?? '-')) ?></td>
                                            <td rowspan="<?= $maxTiers ?>" align="center"><?= esc((string)($baseRow['status'] ?? '-')) ?></td>
                                        <?php else: ?>
                                            <?php
                                            $opRaw = !empty($baseRow['empid']) ? $baseRow['empid'] : (!empty($baseRow['name']) ? $baseRow['name'] : ($baseRow['operator'] ?? '-'));
                                            $opEmp = histResolveEmpId($opRaw);
                                            $shiftVal = trim((string)($baseRow['shift'] ?? ''));
                                            $groupVal = trim((string)($baseRow['group'] ?? ''));
                                            $shiftGroupStr = ($shiftVal !== '' && $shiftVal !== '-')
                                                ? ($shiftVal . ' / ' . ($groupVal !== '' ? $groupVal : '-'))
                                                : ($groupVal !== '' ? $groupVal : '-');
                                            $createdRaw = trim((string)($baseRow['created_at'] ?? ''));
                                            $tsCreated  = ($createdRaw !== '' && $createdRaw !== '-') ? strtotime($createdRaw) : false;
                                            $dateStr    = $tsCreated ? date('d/m/Y', $tsCreated) : '-';
                                            ?>
                                            <td rowspan="<?= $maxTiers ?>" align="center"><?= esc((string)($baseRow['machno'] ?? '-')) ?></td>
                                            <td rowspan="<?= $maxTiers ?>" align="center"><?= esc((string)($baseRow['model'] ?? '-')) ?></td>
                                            <td rowspan="<?= $maxTiers ?>" align="center"><?= esc((string)($baseRow['lotno'] ?? '-')) ?></td>
                                            <td rowspan="<?= $maxTiers ?>" align="center"><?= esc($opEmp) ?></td>
                                            <td rowspan="<?= $maxTiers ?>" align="center"><?= esc($shiftGroupStr) ?></td>
                                            <td rowspan="<?= $maxTiers ?>" align="center"><?= $dateStr ?></td>
                                        <?php endif; ?>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                    <?php foreach ($blockSpecs as $sp): ?>
                                        <?php if (!$sp['is_stacked']): ?>
                                            <?php if ($t === 0): ?>
                                                <?php foreach ($sp['leaves'] as $uLeaf): ?>
                                                    <td rowspan="<?= $maxTiers ?>" align="center"><?= histFormatCellValue($baseRow, $uLeaf, $isExportMode, $allPeerLeaves) ?></td>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <?php $bTCnt = count($sp['tiers']); ?>
                                            <?php if ($t < $bTCnt): ?>
                                                <?php
                                                $tLeaves = $sp['tiers'][$t]['leaves'];
                                                $rsSpan  = ($t === $bTCnt - 1 && $bTCnt < $maxTiers) ? ($maxTiers - $t) : 1;
                                                $rsAttr  = ($rsSpan > 1) ? ' rowspan="' . $rsSpan . '"' : '';
                                                ?>
                                                <?php foreach ($tLeaves as $tLeaf): ?>
                                                    <?php
                                                    $leafCopy = $tLeaf;
                                                    $cKey     = (string)($leafCopy['kolom_db'] ?? '');
                                                    if ($isLegacySplitDb && $cKey !== '' && !isset($tierRow[$cKey]) && preg_match('/^(par\d+)[a-z]$/i', $cKey, $mBase)) {
                                                        $leafCopy['kolom_db'] = strtolower($mBase[1]);
                                                    }
                                                    ?>
                                                    <td<?= $rsAttr ?> align="center"><?= histFormatCellValue($tierRow, $leafCopy, $isExportMode, $allPeerLeaves) ?></td>
                                                <?php endforeach; ?>
                                                <?php if (count($tLeaves) < $sp['width']): ?>
                                                    <td<?= $rsAttr ?> colspan="<?= $sp['width'] - count($tLeaves) ?>" align="center">-</td>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    <?php endforeach; ?>

                                    <?php if ($t === 0 && $useCustomMetaCols && !empty($customRightCols)): ?>
                                        <?php foreach ($customRightCols as $crk): ?>
                                            <td rowspan="<?= $maxTiers ?>" align="center"><?= esc(\App\Libraries\StartupHistoryConfig::getMetaValue($crk, $baseRow, $rowMetaCtx)) ?></td>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tr>
                            <?php endfor; ?>
                        <?php endfor; ?>
                    <?php endif; ?>
                </tbody>
            </table>

        <?php else: ?>
        <?php
        $headerMaxDepth = 0;
        foreach ($preparedTree as $node) {
            $d = histGetSubtreeDepth($node, true);
            if ($d > $headerMaxDepth) $headerMaxDepth = $d;
        }
        $headerMaxDepth = max(1, $headerMaxDepth);

        // Deteksi apakah perlu baris header 2 tingkat untuk Time (IN / OUT) sebelum membangun headerRows
        $tmpHasTimeTree = false;
        $checkTimeInTree = static function (array $nodes) use (&$checkTimeInTree, &$tmpHasTimeTree): void {
            foreach ($nodes as $nd) {
                if (!empty($nd['children']) && empty($nd['children'][0]['posisi_grid'])) {
                    $checkTimeInTree($nd['children']);
                } elseif (in_array((string)($nd['kolom_db'] ?? ''), ['par008', 'par009'], true)) {
                    $tmpHasTimeTree = true;
                }
            }
        };
        $checkTimeInTree($preparedTree);
        $showAutoTimeCols = (!$useCustomMetaCols && $kategori_form === 'production' && !$tmpHasTimeTree);
        if ($showAutoTimeCols || $customHasTimeInOut) {
            $headerMaxDepth = max(2, $headerMaxDepth);
        }

        $headerRows = [];
        $headerLeaves = [];
        histBuildHorizontalHeaders($preparedTree, 0, $headerRows, $headerLeaves, $headerMaxDepth);
        ksort($headerRows);
        for ($hlvl = 0; $hlvl < $headerMaxDepth; $hlvl++) {
            if (!isset($headerRows[$hlvl])) {
                $headerRows[$hlvl] = [];
            }
        }
        ksort($headerRows);

        // Analisa kolom Multi-Baris / Matriks (campuran 1-baris, label inline 1./2. & X./Y./r./s., dan kolom label kiri terpisah)
        $defaultGridHdr   = ($kategori_form === 'foregoing' || str_contains($process_code ?? '', '-f-')) ? 'Measure Die Bond Pos' : 'Sample / Label';
        $gridAnalysis     = \App\Libraries\GridBlockHelper::analyzeTable($headerLeaves, $defaultGridHdr);
        $labelEmitPlan    = \App\Libraries\GridBlockHelper::resolveLabelEmitPlan($gridAnalysis, $headerRows);
        $labelEmitLevels  = $labelEmitPlan['emit_levels'] ?? [];
        $hasAnyGrid       = !empty($gridAnalysis['has_any_grid']);
        $gridTotalRows    = max(1, (int)($gridAnalysis['total_rows'] ?? 1));
        $colSpecs         = $gridAnalysis['col_specs'] ?? [];
        $labelColsBefore  = $gridAnalysis['label_cols_before'] ?? [];
        $gridRowNames     = $gridAnalysis['legacy_grid_rows'] ?? [];
        $firstGridLeafIdx = $gridAnalysis['legacy_first_grid_idx'];
        $hasSuffixCols    = !empty($gridAnalysis['has_suffix_cols']);
        $maxSuffixRows    = max(1, (int)($gridAnalysis['max_suffix_rows'] ?? 1));

        $showFinishCols   = (!$useCustomMetaCols && !empty($show_finish_cols) && ($kategori_form === 'production'));
        $metaColCount     = ($kategori_form === 'production') ? ($showFinishCols ? 9 : 7) : (($kategori_form === 'startup_horizontal') ? 6 : 7);
        $extraTimeCols    = $showAutoTimeCols ? 2 : 0;
        $leftMetaTotal    = $useCustomMetaCols ? $customLeftSpan : ($metaColCount + $extraTimeCols);
        $rightMetaTotal   = $useCustomMetaCols ? $customRightSpan : 0;
        $extraLabelCols   = \App\Libraries\GridBlockHelper::countExtraLabelCols($gridAnalysis);
        $totalTableCols   = $leftMetaTotal + $extraLabelCols + count($headerLeaves) + $rightMetaTotal;

        $dummyBlockTpl    = $hasAnyGrid
            ? \App\Libraries\GridBlockHelper::buildDummyBlockTemplate($gridAnalysis, $leftMetaTotal, $rightMetaTotal)
            : [];
        $tableDataAttrs   = '';
        if ($gridTotalRows > 1) {
            $tableDataAttrs .= ' data-rows-per-entry="' . $gridTotalRows . '"';
        }
        if ($hasAnyGrid && !empty($dummyBlockTpl)) {
            $tableDataAttrs .= ' data-block-template="' . htmlspecialchars(json_encode($dummyBlockTpl, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') . '"';
        }
        if (count($labelColsBefore) === 1 && !empty($gridRowNames) && $firstGridLeafIdx !== null) {
            $posColIdx1Based = $leftMetaTotal + $firstGridLeafIdx + 1;
            $tableDataAttrs .= ' data-grid-rows="' . htmlspecialchars(json_encode($gridRowNames, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') . '" data-pos-col-idx="' . $posColIdx1Based . '"';
        }
        ?>
        <table class="table table-bordered table-hover" id="<?= esc($tableDomId) ?>"<?= $tableDataAttrs ?>>
            <thead align="center">
                <tr>
                    <th colspan="<?= $totalTableCols ?>" scope="col">
                        <?= esc(mb_strtoupper((string)($judul_proses ?? $process_code), 'UTF-8')) ?> (REVISI <?= esc($revisi_label ?? '00') ?>)
                    </th>
                </tr>
                <?php $emittedLabelCols = []; ?>
                <?php foreach ($headerRows as $level => $row): ?>
                    <tr>
                        <?php if ($level === 0): ?>
                            <?php if ($useCustomMetaCols): ?>
                                <?php foreach ($customLeftCols as $clk): ?>
                                    <?php if ($clk === 'time_in_out'): ?>
                                        <th colspan="2" rowspan="<?= max(1, $headerMaxDepth - 1) ?>">Time</th>
                                    <?php else: ?>
                                        <th rowspan="<?= $headerMaxDepth ?>"><?= esc(\App\Libraries\StartupHistoryConfig::getColLabel($clk, $customLabelCtx)) ?></th>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php elseif ($kategori_form === 'production'): ?>
                                <th rowspan="<?= $headerMaxDepth ?>">No.</th>
                                <?php if ($showFinishCols): ?>
                                    <th rowspan="<?= $headerMaxDepth ?>">Operator Start</th>
                                    <th rowspan="<?= $headerMaxDepth ?>">Shift/Group</th>
                                    <th rowspan="<?= $headerMaxDepth ?>">Operator Finish</th>
                                    <th rowspan="<?= $headerMaxDepth ?>">Shift/Group</th>
                                <?php else: ?>
                                    <th rowspan="<?= $headerMaxDepth ?>">Operator</th>
                                    <th rowspan="<?= $headerMaxDepth ?>">Shift/Group</th>
                                <?php endif; ?>
                                <th rowspan="<?= $headerMaxDepth ?>">Mch. No.</th>
                                <th rowspan="<?= $headerMaxDepth ?>">Model</th>
                                <th rowspan="<?= $headerMaxDepth ?>">Lot No.</th>
                                <th rowspan="<?= $headerMaxDepth ?>">Date (dd/mm/yyyy)</th>
                                <?php if ($showAutoTimeCols): ?>
                                    <th colspan="2" rowspan="<?= max(1, $headerMaxDepth - 1) ?>">Time</th>
                                <?php endif; ?>
                            <?php elseif ($kategori_form === 'startup_horizontal'): ?>
                                <th rowspan="<?= $headerMaxDepth ?>">No.</th>
                                <th rowspan="<?= $headerMaxDepth ?>">Date</th>
                                <th rowspan="<?= $headerMaxDepth ?>">Mch. No.</th>
                                <th rowspan="<?= $headerMaxDepth ?>">Shift/Group</th>
                                <th rowspan="<?= $headerMaxDepth ?>">Operator</th>
                                <th rowspan="<?= $headerMaxDepth ?>">Status Approval</th>
                            <?php else: ?>
                                <th rowspan="<?= $headerMaxDepth ?>">No.</th>
                                <th rowspan="<?= $headerMaxDepth ?>">Mch. No.</th>
                                <th rowspan="<?= $headerMaxDepth ?>">Model</th>
                                <th rowspan="<?= $headerMaxDepth ?>">Lot No.</th>
                                <th rowspan="<?= $headerMaxDepth ?>">Operator</th>
                                <th rowspan="<?= $headerMaxDepth ?>">Shift/Group</th>
                                <th rowspan="<?= $headerMaxDepth ?>">Date (dd/mm/yyyy)</th>
                            <?php endif; ?>
                        <?php elseif (($showAutoTimeCols || $customHasTimeInOut) && $level === $headerMaxDepth - 1): ?>
                            <th>IN</th>
                            <th>OUT</th>
                        <?php endif; ?>

                        <?php
                        foreach ($row as $col):
                            $sLeaf    = (int)($col['start_leaf'] ?? 0);
                            $origSpan = (int)$col['colspan'];
                            $targetEmitLvl = (int)($labelEmitLevels[$sLeaf] ?? 0);
                            if (isset($labelColsBefore[$sLeaf]) && empty($emittedLabelCols[$sLeaf]) && (int)$level === $targetEmitLvl):
                                $emittedLabelCols[$sLeaf] = true;
                                $lblMeta = $labelColsBefore[$sLeaf];
                        ?>
                                <th rowspan="<?= max(1, $headerMaxDepth - $level) ?>"><?= esc($lblMeta['header_label']) ?></th>
                        <?php
                            endif;
                            $extraInside = \App\Libraries\GridBlockHelper::countExtraLabelColsInside($gridAnalysis, $sLeaf, $origSpan, (int)$level, $labelEmitLevels);
                        ?>
                            <th colspan="<?= $origSpan + $extraInside ?>" rowspan="<?= $col['rowspan'] ?>">
                                <?= nl2br(esc($col['name'])) ?>
                            </th>
                        <?php endforeach; ?>

                        <?php if ($level === 0 && $useCustomMetaCols && !empty($customRightCols)): ?>
                            <?php foreach ($customRightCols as $crk): ?>
                                <th rowspan="<?= $headerMaxDepth ?>"><?= esc(\App\Libraries\StartupHistoryConfig::getColLabel($crk, $customLabelCtx)) ?></th>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </thead>

            <tbody>
                <?php if ($lenData === 0): ?>
                    <?php if ($hasAnyGrid && !empty($dummyBlockTpl)): ?>
                        <?php foreach ($dummyBlockTpl as $tplCells): ?>
                            <tr>
                                <?php foreach ($tplCells as $tc): ?>
                                    <td<?= ((int)$tc[1] > 1) ? ' rowspan="' . (int)$tc[1] . '"' : '' ?> align="center"><?= esc((string)$tc[2]) ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <?php for ($c = 0; $c < $totalTableCols; $c++): ?>
                                <td align="center">-</td>
                            <?php endfor; ?>
                        </tr>
                    <?php endif; ?>
                <?php elseif (!$hasAnyGrid): ?>
                    <!-- BARIS TUNGGAL PER TRANSAKSI (PRODUCTION & STARTUP MENDATAR) -->
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <?php $row = $alldata[$i]; $rowMetaCtx = ['row_no' => $i + 1, 'day_lang' => $customDayLang, 'empty_dash' => true]; ?>
                        <tr>
                            <?php if ($useCustomMetaCols): ?>
                                <?php foreach ($customLeftCols as $clk): ?>
                                    <?php if ($clk === 'time_in_out'): ?>
                                        <td align="center"><?= esc(\App\Libraries\StartupHistoryConfig::getMetaValue('time_in', $row, $rowMetaCtx)) ?></td>
                                        <td align="center"><?= esc(\App\Libraries\StartupHistoryConfig::getMetaValue('time_out', $row, $rowMetaCtx)) ?></td>
                                    <?php else: ?>
                                        <td align="center"><?= esc(\App\Libraries\StartupHistoryConfig::getMetaValue($clk, $row, $rowMetaCtx)) ?></td>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php else: ?>
                            <td align="center"><?= $i + 1 ?></td>
                            <?php if ($kategori_form === 'production'): ?>
                                <?php
                                $op1Raw = !empty($row['empid']) ? $row['empid'] : (!empty($row['name']) ? $row['name'] : ($row['operator'] ?? '-'));
                                $op1Emp = histResolveEmpId($op1Raw);

                                // Pertahankan logic Operator Finish & Shift/Group Finish
                                $op2Raw = !empty($row['empid2']) ? $row['empid2'] : ($row['name2'] ?? '');
                                $op2Emp = ($op2Raw !== '' && $op2Raw !== '-') ? histResolveEmpId($op2Raw) : '';
                                $hasOpFinish = ($op2Emp !== '' && $op2Emp !== '-');

                                $shiftVal = trim((string)($row['shift'] ?? ''));
                                $groupVal = trim((string)($row['group'] ?? ''));
                                $shiftGroupStartStr = ($shiftVal !== '' && $shiftVal !== '-')
                                    ? ($shiftVal . ' / ' . ($groupVal !== '' ? $groupVal : '-'))
                                    : ($groupVal !== '' ? $groupVal : '-');

                                $shift2Val = trim((string)($row['shift2'] ?? ''));
                                $group2Val = trim((string)($row['group2'] ?? ''));
                                if ($shift2Val === '1') $shift2Val = 'A';
                                elseif ($shift2Val === '2') $shift2Val = 'B';
                                elseif ($shift2Val === '3') $shift2Val = 'C';

                                $shiftGroupFinishStr = '-';
                                if ($hasOpFinish && (($shift2Val !== '' && $shift2Val !== '-') || ($group2Val !== '' && $group2Val !== '-'))) {
                                    $shiftGroupFinishStr = ($shift2Val !== '' && $shift2Val !== '-')
                                        ? ($shift2Val . ($group2Val !== '' && $group2Val !== '-' ? ' / ' . $group2Val : ''))
                                        : $group2Val;
                                }

                                $createdRaw = trim((string)($row['created_at'] ?? ''));
                                $tsCreated  = ($createdRaw !== '' && $createdRaw !== '-') ? strtotime($createdRaw) : false;
                                $dateStr    = $tsCreated ? date('d/m/Y', $tsCreated) : '-';

                                $timeInStr  = (!empty($row['par008']) && $row['par008'] !== '-') ? date('H:i', strtotime((string)$row['par008'])) : '-';
                                $timeOutStr = ($hasOpFinish && !empty($row['par009']) && $row['par009'] !== '-') ? date('H:i', strtotime((string)$row['par009'])) : '-';
                                ?>
                                <td align="center"><?= esc($op1Emp) ?></td>
                                <td align="center"><?= esc($shiftGroupStartStr) ?></td>
                                <?php if ($showFinishCols): ?>
                                    <td align="center"><?= esc($hasOpFinish ? $op2Emp : '-') ?></td>
                                    <td align="center"><?= esc($shiftGroupFinishStr) ?></td>
                                <?php endif; ?>
                                <td align="center"><?= esc((string)($row['machno'] ?? '-')) ?></td>
                                <td align="center"><?= esc((string)($row['model'] ?? '-')) ?></td>
                                <td align="center"><?= esc((string)($row['lotno'] ?? '-')) ?></td>
                                <td align="center"><?= $dateStr ?></td>
                                <?php if ($showAutoTimeCols): ?>
                                    <td align="center"><?= $timeInStr ?></td>
                                    <td align="center"><?= $timeOutStr ?></td>
                                <?php endif; ?>
                            <?php elseif ($kategori_form === 'startup_horizontal'): ?>
                                <td align="center"><?= (!empty($row['created_at']) && $row['created_at'] !== '-') ? date('d/m/Y', strtotime((string)$row['created_at'])) : '-' ?></td>
                                <td align="center"><?= esc((string)($row['machno'] ?? '-')) ?></td>
                                <td align="center"><?= esc(($row['shift'] ?? '-') . ' / ' . ($row['group'] ?? '-')) ?></td>
                                <td><?= esc(histResolveEmpId($row['empid'] ?? $row['name'] ?? $row['operator'] ?? $row['nama'] ?? '-')) ?></td>
                                <td align="center"><?= esc((string)($row['status'] ?? '-')) ?></td>
                            <?php else: ?>
                                <?php
                                $opRaw = !empty($row['empid']) ? $row['empid'] : (!empty($row['name']) ? $row['name'] : ($row['operator'] ?? '-'));
                                $opEmp = histResolveEmpId($opRaw);

                                $shiftVal = trim((string)($row['shift'] ?? ''));
                                $groupVal = trim((string)($row['group'] ?? ''));
                                $shiftGroupStr = ($shiftVal !== '' && $shiftVal !== '-') 
                                    ? ($shiftVal . ' / ' . ($groupVal !== '' ? $groupVal : '-')) 
                                    : ($groupVal !== '' ? $groupVal : '-');

                                $createdRaw = trim((string)($row['created_at'] ?? ''));
                                $tsCreated  = ($createdRaw !== '' && $createdRaw !== '-') ? strtotime($createdRaw) : false;
                                $dateStr    = $tsCreated ? date('d/m/Y', $tsCreated) : '-';
                                ?>
                                <td align="center"><?= esc((string)($row['machno'] ?? '-')) ?></td>
                                <td align="center"><?= esc((string)($row['model'] ?? '-')) ?></td>
                                <td align="center"><?= esc((string)($row['lotno'] ?? '-')) ?></td>
                                <td align="center"><?= esc($opEmp) ?></td>
                                <td align="center"><?= esc($shiftGroupStr) ?></td>
                                <td align="center"><?= $dateStr ?></td>
                            <?php endif; ?>
                            <?php endif; ?>

                            <?php
                            $horizPeerMap = [];
                            foreach ($headerLeaves as $hlPeer) {
                                $pCol = strtolower(trim((string)($hlPeer['kolom_db'] ?? '')));
                                if ($pCol !== '' && ($hlPeer['tipe_input'] ?? '') !== 'auto_judgment' && ($hlPeer['tipe_input'] ?? '') !== 'header_only') {
                                    $horizPeerMap[$pCol] = $hlPeer;
                                }
                            }
                            ?>
                            <?php foreach ($headerLeaves as $leaf): ?>
                                <td align="center"><?= histFormatCellValue($row, $leaf, $isExportMode, $horizPeerMap) ?></td>
                            <?php endforeach; ?>

                            <?php if ($useCustomMetaCols && !empty($customRightCols)): ?>
                                <?php foreach ($customRightCols as $crk): ?>
                                    <td align="center"><?= esc(\App\Libraries\StartupHistoryConfig::getMetaValue($crk, $row, $rowMetaCtx)) ?></td>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tr>
                    <?php endfor; ?>

                <?php else: ?>
                    <!-- BARIS MATRIKS / MULTI-BARIS CAMPURAN (FOREGOING / PRODUCTION / STARTUP MENDATAR) -->
                    <?php
                    $gridCount = $gridTotalRows;
                    $isSplitRowsInDb = ($hasSuffixCols && !isset($alldata[0]['par001a']) && !isset($alldata[0]['par013a']) && !isset($alldata[0]['par021a']));
                    $step = $isSplitRowsInDb ? max(1, $maxSuffixRows) : 1;
                    $noUrut = 1;

                    $matrixPeerMap = [];
                    foreach ($headerLeaves as $hlPeer) {
                        if (!empty($hlPeer['children']) && !empty($hlPeer['children'][0]['posisi_grid'])) {
                            foreach ($hlPeer['children'] as $gcPeer) {
                                $pCol = strtolower(trim((string)($gcPeer['kolom_db'] ?? '')));
                                if ($pCol !== '' && ($gcPeer['tipe_input'] ?? '') !== 'auto_judgment' && ($gcPeer['tipe_input'] ?? '') !== 'header_only') {
                                    $matrixPeerMap[$pCol] = $gcPeer;
                                }
                            }
                        } else {
                            $pCol = strtolower(trim((string)($hlPeer['kolom_db'] ?? '')));
                            if ($pCol !== '' && ($hlPeer['tipe_input'] ?? '') !== 'auto_judgment' && ($hlPeer['tipe_input'] ?? '') !== 'header_only') {
                                $matrixPeerMap[$pCol] = $hlPeer;
                            }
                        }
                    }
                    ?>
                    <?php for ($i = 0; $i < $lenData; $i += $step): ?>
                        <?php $baseRow = $alldata[$i]; $rowNoCur = $noUrut++; $rowMetaCtx = ['row_no' => $rowNoCur, 'day_lang' => $customDayLang, 'empty_dash' => true]; ?>
                        <?php for ($vRow = 0; $vRow < $gridCount; $vRow++): ?>
                            <tr>
                                <?php if ($vRow === 0): ?>
                                    <?php if ($useCustomMetaCols): ?>
                                        <?php foreach ($customLeftCols as $clk): ?>
                                            <?php if ($clk === 'time_in_out'): ?>
                                                <td rowspan="<?= $gridCount ?>" align="center"><?= esc(\App\Libraries\StartupHistoryConfig::getMetaValue('time_in', $baseRow, $rowMetaCtx)) ?></td>
                                                <td rowspan="<?= $gridCount ?>" align="center"><?= esc(\App\Libraries\StartupHistoryConfig::getMetaValue('time_out', $baseRow, $rowMetaCtx)) ?></td>
                                            <?php else: ?>
                                                <td rowspan="<?= $gridCount ?>" align="center"><?= esc(\App\Libraries\StartupHistoryConfig::getMetaValue($clk, $baseRow, $rowMetaCtx)) ?></td>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                    <td rowspan="<?= $gridCount ?>" align="center"><?= $rowNoCur ?></td>
                                    <?php if ($kategori_form === 'production'): ?>
                                        <?php
                                        $op1Raw = !empty($baseRow['empid']) ? $baseRow['empid'] : (!empty($baseRow['name']) ? $baseRow['name'] : ($baseRow['operator'] ?? '-'));
                                        $op1Emp = histResolveEmpId($op1Raw);

                                        $op2Raw = !empty($baseRow['empid2']) ? $baseRow['empid2'] : ($baseRow['name2'] ?? '');
                                        $op2Emp = ($op2Raw !== '' && $op2Raw !== '-') ? histResolveEmpId($op2Raw) : '';
                                        $hasOpFinish = ($op2Emp !== '' && $op2Emp !== '-');

                                        $shiftVal = trim((string)($baseRow['shift'] ?? ''));
                                        $groupVal = trim((string)($baseRow['group'] ?? ''));
                                        $shiftGroupStartStr = ($shiftVal !== '' && $shiftVal !== '-')
                                            ? ($shiftVal . ' / ' . ($groupVal !== '' ? $groupVal : '-'))
                                            : ($groupVal !== '' ? $groupVal : '-');

                                        $shift2Val = trim((string)($baseRow['shift2'] ?? ''));
                                        $group2Val = trim((string)($baseRow['group2'] ?? ''));
                                        if ($shift2Val === '1') $shift2Val = 'A';
                                        elseif ($shift2Val === '2') $shift2Val = 'B';
                                        elseif ($shift2Val === '3') $shift2Val = 'C';

                                        $shiftGroupFinishStr = '-';
                                        if ($hasOpFinish && (($shift2Val !== '' && $shift2Val !== '-') || ($group2Val !== '' && $group2Val !== '-'))) {
                                            $shiftGroupFinishStr = ($shift2Val !== '' && $shift2Val !== '-')
                                                ? ($shift2Val . ($group2Val !== '' && $group2Val !== '-' ? ' / ' . $group2Val : ''))
                                                : $group2Val;
                                        }

                                        $createdRaw = trim((string)($baseRow['created_at'] ?? ''));
                                        $tsCreated  = ($createdRaw !== '' && $createdRaw !== '-') ? strtotime($createdRaw) : false;
                                        $dateStr    = $tsCreated ? date('d/m/Y', $tsCreated) : '-';

                                        $timeInStr  = (!empty($baseRow['par008']) && $baseRow['par008'] !== '-') ? date('H:i', strtotime((string)$baseRow['par008'])) : '-';
                                        $timeOutStr = ($hasOpFinish && !empty($baseRow['par009']) && $baseRow['par009'] !== '-') ? date('H:i', strtotime((string)$baseRow['par009'])) : '-';
                                        ?>
                                        <td rowspan="<?= $gridCount ?>" align="center"><?= esc($op1Emp) ?></td>
                                        <td rowspan="<?= $gridCount ?>" align="center"><?= esc($shiftGroupStartStr) ?></td>
                                        <?php if ($showFinishCols): ?>
                                            <td rowspan="<?= $gridCount ?>" align="center"><?= esc($hasOpFinish ? $op2Emp : '-') ?></td>
                                            <td rowspan="<?= $gridCount ?>" align="center"><?= esc($shiftGroupFinishStr) ?></td>
                                        <?php endif; ?>
                                        <td rowspan="<?= $gridCount ?>" align="center"><?= esc((string)($baseRow['machno'] ?? '-')) ?></td>
                                        <td rowspan="<?= $gridCount ?>" align="center"><?= esc((string)($baseRow['model'] ?? '-')) ?></td>
                                        <td rowspan="<?= $gridCount ?>" align="center"><?= esc((string)($baseRow['lotno'] ?? '-')) ?></td>
                                        <td rowspan="<?= $gridCount ?>" align="center"><?= $dateStr ?></td>
                                        <?php if ($showAutoTimeCols): ?>
                                            <td rowspan="<?= $gridCount ?>" align="center"><?= $timeInStr ?></td>
                                            <td rowspan="<?= $gridCount ?>" align="center"><?= $timeOutStr ?></td>
                                        <?php endif; ?>
                                    <?php elseif ($kategori_form === 'startup_horizontal'): ?>
                                        <td rowspan="<?= $gridCount ?>" align="center"><?= (!empty($baseRow['created_at']) && $baseRow['created_at'] !== '-') ? date('d/m/Y', strtotime((string)$baseRow['created_at'])) : '-' ?></td>
                                        <td rowspan="<?= $gridCount ?>" align="center"><?= esc((string)($baseRow['machno'] ?? '-')) ?></td>
                                        <td rowspan="<?= $gridCount ?>" align="center"><?= esc(($baseRow['shift'] ?? '-') . ' / ' . ($baseRow['group'] ?? '-')) ?></td>
                                        <td rowspan="<?= $gridCount ?>"><?= esc(histResolveEmpId($baseRow['empid'] ?? $baseRow['name'] ?? $baseRow['operator'] ?? $baseRow['nama'] ?? '-')) ?></td>
                                        <td rowspan="<?= $gridCount ?>" align="center"><?= esc((string)($baseRow['status'] ?? '-')) ?></td>
                                    <?php else: ?>
                                        <?php
                                        $opRaw = !empty($baseRow['empid']) ? $baseRow['empid'] : (!empty($baseRow['name']) ? $baseRow['name'] : ($baseRow['operator'] ?? '-'));
                                        $opEmp = histResolveEmpId($opRaw);

                                        $shiftVal = trim((string)($baseRow['shift'] ?? ''));
                                        $groupVal = trim((string)($baseRow['group'] ?? ''));
                                        $shiftGroupStr = ($shiftVal !== '' && $shiftVal !== '-') 
                                            ? ($shiftVal . ' / ' . ($groupVal !== '' ? $groupVal : '-')) 
                                            : ($groupVal !== '' ? $groupVal : '-');

                                        $createdRaw = trim((string)($baseRow['created_at'] ?? ''));
                                        $tsCreated  = ($createdRaw !== '' && $createdRaw !== '-') ? strtotime($createdRaw) : false;
                                        $dateStr    = $tsCreated ? date('d/m/Y', $tsCreated) : '-';
                                        ?>
                                        <td rowspan="<?= $gridCount ?>" align="center"><?= esc((string)($baseRow['machno'] ?? '-')) ?></td>
                                        <td rowspan="<?= $gridCount ?>" align="center"><?= esc((string)($baseRow['model'] ?? '-')) ?></td>
                                        <td rowspan="<?= $gridCount ?>" align="center"><?= esc((string)($baseRow['lotno'] ?? '-')) ?></td>
                                        <td rowspan="<?= $gridCount ?>" align="center"><?= esc($opEmp) ?></td>
                                        <td rowspan="<?= $gridCount ?>" align="center"><?= esc($shiftGroupStr) ?></td>
                                        <td rowspan="<?= $gridCount ?>" align="center"><?= $dateStr ?></td>
                                    <?php endif; ?>
                                    <?php endif; ?>
                                <?php endif; ?>

                                <?php foreach ($headerLeaves as $hIdx => $hLeaf): ?>
                                    <?php
                                    if (isset($labelColsBefore[$hIdx]['slot_map'][$vRow])):
                                        $lblSlot = $labelColsBefore[$hIdx]['slot_map'][$vRow];
                                        $lblSpan = (int)$lblSlot['rowspan'];
                                    ?>
                                        <th scope="row"<?= $lblSpan > 1 ? ' rowspan="' . $lblSpan . '"' : '' ?> align="center"><?= esc($lblSlot['label']) ?></th>
                                    <?php endif; ?>

                                    <?php
                                    $spec = $colSpecs[$hIdx] ?? null;
                                    if ($spec && isset($spec['slot_map'][$vRow])):
                                        $slot     = $spec['slot_map'][$vRow];
                                        $rSpan    = (int)$slot['rowspan'];
                                        $cellCopy = $slot['node'];
                                        $colKey   = (string)($cellCopy['kolom_db'] ?? '');
                                        $isSfxCol = ($colKey !== '' && preg_match('/^(par\d+)[a-z]$/i', $colKey, $mBase));
                                        $cellRow  = ($isSplitRowsInDb && $isSfxCol && isset($alldata[$i + (int)$slot['row_idx']]))
                                            ? $alldata[$i + (int)$slot['row_idx']]
                                            : $baseRow;
                                        if ($isSfxCol && !isset($cellRow[$colKey])) {
                                            $cellCopy['kolom_db'] = strtolower($mBase[1]);
                                        }
                                        $valOut = histFormatCellValue($cellRow, $cellCopy, $isExportMode, $matrixPeerMap);
                                        if (!empty($spec['is_grid']) && ($spec['label_mode'] ?? '') === 'inline' && ($slot['label'] ?? '') !== '') {
                                            $valOut = $isExportMode
                                                ? (esc($slot['label']) . ' ' . $valOut)
                                                : ('<span class="fw-bold me-1">' . esc($slot['label']) . '</span>' . $valOut);
                                        }
                                    ?>
                                        <td<?= $rSpan > 1 ? ' rowspan="' . $rSpan . '"' : '' ?> align="center"><?= $valOut ?></td>
                                    <?php endif; ?>
                                <?php endforeach; ?>

                                <?php if ($vRow === 0 && $useCustomMetaCols && !empty($customRightCols)): ?>
                                    <?php foreach ($customRightCols as $crk): ?>
                                        <td rowspan="<?= $gridCount ?>" align="center"><?= esc(\App\Libraries\StartupHistoryConfig::getMetaValue($crk, $baseRow, $rowMetaCtx)) ?></td>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tr>
                        <?php endfor; ?>
                    <?php endfor; ?>
                <?php endif; ?>
            </tbody>
        </table>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (!empty($revision['catatan_sop']) && empty($histHandledSop)): ?>
        <div class="note mt-3 p-3 bg-light border rounded">
            <h6 class="fw-bold mb-2"><i class="fas fa-info-circle text-primary me-1"></i> Catatan SOP Pemeriksaan:</h6>
            <div class="small text-secondary" style="white-space: pre-line; line-height: 1.6;"><?= esc($revision['catatan_sop']) ?></div>
        </div>
    <?php endif; ?>
</div>