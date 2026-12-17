<?php

namespace App\Libraries;

/**
 * Helper terpusat untuk menganalisis & merender kolom Multi-Baris / Matriks 2D
 * pada tabel mendatar (Production, Foregoing, Startup Mendatar).
 *
 * Mendukung 3 pola sekaligus dalam 1 tabel yang sama secara otomatis:
 * 1. Kolom 1-Baris Biasa (otomatis rowspan = totalVisualRows, mis. Input, Output, Alasan Inspeksi, Notes)
 * 2. Kolom Multi-Baris dengan Label Inline di dalam sel (standar_nilai = '__INLINE__', mis. "1." / "2." & "3." / "4." atau "X." / "Y." / "r." / "s.")
 * 3. Kolom Multi-Baris dengan Kolom Label Kiri Terpisah (mis. "Pos": X/Y/Z/θ, "Sample": Sample 1/2, atau "Visual Insp / Peel Test" 2 baris sejajar "X./Y./r./s." 4 baris!)
 *
 * Seluruh tinggi baris per transaksi diselaraskan menggunakan KPK (LCM) sehingga rowspan selalu proporsional & presisi di Web, Excel, dan PDF.
 */
class GridBlockHelper
{
    public const INLINE_LABEL_MARKER = '__INLINE__';
    public const LEVEL_SEPARATOR     = '__LVL__';

    /**
     * Parsing standar_nilai sel posisi_grid menjadi metadata label & tingkat header (0 = Tingkat 1 / Luar, 1 = Tingkat 2 / Di dalam Induk 1, dst.).
     *
     * @return array{is_inline: bool, label: string, level: int}
     */
    public static function parseHeaderMeta(string $rawStd, string $defaultLabel = 'Sample / Label'): array
    {
        $raw = trim($rawStd);
        if ($raw === self::INLINE_LABEL_MARKER) {
            return ['is_inline' => true, 'label' => '', 'level' => 0];
        }

        $level = 0;
        $label = $raw;
        if (str_contains($raw, self::LEVEL_SEPARATOR)) {
            $parts = explode(self::LEVEL_SEPARATOR, $raw, 2);
            $label = trim((string)($parts[0] ?? ''));
            $lvlN  = (int)trim((string)($parts[1] ?? '0'));
            $level = max(0, min(5, $lvlN));
        }

        return [
            'is_inline' => false,
            'label'     => ($label !== '') ? $label : $defaultLabel,
            'level'     => $level,
        ];
    }

    /**
     * Encode nama judul kolom label & tingkat header ke string standar_nilai yang 100% kompatibel mundur (level 0 = teks polos).
     */
    public static function encodeHeaderMeta(string $label, int $level = 0): string
    {
        $clean = trim($label);
        if (str_contains($clean, self::LEVEL_SEPARATOR)) {
            $clean = trim((string)explode(self::LEVEL_SEPARATOR, $clean, 2)[0]);
        }
        if ($clean === '') {
            $clean = 'Sample / Label';
        }
        $lvl = max(0, min(5, $level));
        return ($lvl > 0) ? ($clean . self::LEVEL_SEPARATOR . $lvl) : $clean;
    }

    /**
     * Analisa seluruh $headerLeaves pada 1 tabel mendatar.
     *
     * @param array  $headerLeaves          Daftar leaf header kolom (dari buildHorizontalHeaders)
     * @param string $defaultGridHeaderLbl  Judul fallback kolom label kiri (mis. 'Pos' atau 'Sample / Label')
     * @return array{
     *   has_any_grid: bool,
     *   total_rows: int,
     *   has_suffix_cols: bool,
     *   col_specs: array<int, array>,
     *   label_cols_before: array<int, array>,
     *   legacy_grid_rows: array<int, string>,
     *   legacy_first_grid_idx: ?int,
     *   legacy_grid_header: string
     * }
     */
    public static function analyzeTable(array $headerLeaves, string $defaultGridHeaderLbl = 'Sample / Label'): array
    {
        $colSpecs        = [];
        $hasAnyGrid      = false;
        $hasSuffixCols   = false;
        $maxSuffixRows   = 1;
        $rowCounts       = [1];
        $legacyGridRows  = [];
        $legacyFirstIdx  = null;
        $legacyGridHdr   = $defaultGridHeaderLbl;
        $legacyGridLvl   = 0;

        foreach ($headerLeaves as $hIdx => $hLeaf) {
            $gridKids = [];
            if (!empty($hLeaf['children']) && is_array($hLeaf['children'])) {
                foreach ($hLeaf['children'] as $ch) {
                    if (!empty($ch['posisi_grid'])) {
                        $gridKids[] = $ch;
                    }
                }
            }

            if (empty($gridKids)) {
                $colSpecs[$hIdx] = [
                    'is_grid'      => false,
                    'row_count'    => 1,
                    'label_mode'   => 'none',
                    'header_label' => '',
                    'signature'    => '',
                    'labels'       => [],
                    'rows'         => [],
                    'slot_map'     => [],
                ];
                continue;
            }

            $hasAnyGrid = true;
            $firstStd   = trim((string)($gridKids[0]['standar_nilai'] ?? ''));
            $hdrMeta    = self::parseHeaderMeta($firstStd, $defaultGridHeaderLbl);
            $isInline   = $hdrMeta['is_inline'];
            $hdrLabel   = $hdrMeta['label'];
            $hdrLevel   = $hdrMeta['level'];

            $rows = [];
            $labels = [];
            $colHasSuffix = false;
            foreach ($gridKids as $gk) {
                $lbl = trim((string)($gk['posisi_grid'] ?? $gk['nama_parameter'] ?? ''));
                $rows[] = [
                    'label' => $lbl,
                    'node'  => $gk,
                ];
                $labels[] = $lbl;

                if (!empty($gk['kolom_db']) && preg_match('/^par\d+[a-z]$/i', (string)$gk['kolom_db'])) {
                    $hasSuffixCols = true;
                    $colHasSuffix  = true;
                }
            }

            $rCnt = count($rows);
            $rowCounts[] = $rCnt;
            if ($colHasSuffix && $rCnt > $maxSuffixRows) {
                $maxSuffixRows = $rCnt;
            }

            if (!$isInline && $legacyFirstIdx === null) {
                $legacyFirstIdx = $hIdx;
                $legacyGridRows = $labels;
                $legacyGridHdr  = $hdrLabel;
                $legacyGridLvl  = $hdrLevel;
            }

            $colSpecs[$hIdx] = [
                'is_grid'           => true,
                'row_count'         => $rCnt,
                'label_mode'        => $isInline ? 'inline' : 'left_col',
                'header_label'      => $hdrLabel,
                'header_level'      => $hdrLevel,
                'raw_standar_nilai' => $firstStd,
                'signature'         => implode("\x1F", $labels),
                'labels'            => $labels,
                'rows'              => $rows,
                'slot_map'          => [],
            ];
        }

        // Hitung KPK (LCM) dari semua jumlah baris kolom agar setiap blok beda tinggi sejajar sempurna
        $totalRows = 1;
        foreach (array_unique($rowCounts) as $rc) {
            $lcm = SubMatrixHelper::lcm($totalRows, (int)$rc);
            $totalRows = ($lcm <= 24) ? $lcm : max($totalRows, (int)$rc);
        }

        // Bangun slot_map (baris visual 0..$totalRows-1 -> sel + rowspan) untuk setiap kolom
        foreach ($colSpecs as $hIdx => &$spec) {
            if (!$spec['is_grid']) {
                $spec['slot_map'][0] = [
                    'rowspan' => $totalRows,
                    'row_idx' => 0,
                    'label'   => '',
                    'node'    => $headerLeaves[$hIdx],
                ];
                continue;
            }

            $spans = SubMatrixHelper::calcCellSpans($spec['row_count'], $totalRows);
            $cursor = 0;
            foreach ($spec['rows'] as $kIdx => $rObj) {
                $sp = $spans[$kIdx] ?? 1;
                $spec['slot_map'][$cursor] = [
                    'rowspan' => $sp,
                    'row_idx' => $kIdx,
                    'label'   => $rObj['label'],
                    'node'    => $rObj['node'],
                ];
                $cursor += $sp;
            }
        }
        unset($spec);

        // Tentukan posisi kolom Label Kiri untuk setiap grup contiguous yang ber-label_mode='left_col'
        // Grup dengan daftar baris berbeda (mis. "Visual Insp|Peel Test" vs "X.|Y.|r.|s.") otomatis mendapat kolom label masing-masing!
        $labelColsBefore = [];
        $lastLeftSig     = null;
        foreach ($colSpecs as $hIdx => $spec) {
            if (!$spec['is_grid']) {
                continue;
            }
            if ($spec['label_mode'] === 'inline') {
                // Kolom inline tidak membutuhkan kolom label kiri terpisah (label tercetak di dalam sel)
                continue;
            }
            if ($lastLeftSig === null || $spec['signature'] !== $lastLeftSig) {
                $labelColsBefore[$hIdx] = [
                    'header_label'      => $spec['header_label'] ?: $defaultGridHeaderLbl,
                    'header_level'      => (int)($spec['header_level'] ?? 0),
                    'raw_standar_nilai' => (string)($spec['raw_standar_nilai'] ?? ''),
                    'labels'            => $spec['labels'],
                    'slot_map'          => $spec['slot_map'],
                    'row_count'         => $spec['row_count'],
                ];
                $lastLeftSig = $spec['signature'];
            }
        }

        return [
            'has_any_grid'          => $hasAnyGrid,
            'total_rows'            => $totalRows,
            'has_suffix_cols'       => $hasSuffixCols,
            'max_suffix_rows'       => $maxSuffixRows,
            'col_specs'             => $colSpecs,
            'label_cols_before'     => $labelColsBefore,
            'legacy_grid_rows'      => $legacyGridRows,
            'legacy_first_grid_idx' => $legacyFirstIdx,
            'legacy_grid_header'    => $legacyGridHdr,
            'legacy_grid_level'     => $legacyGridLvl,
        ];
    }

    /**
     * Bangun template blok dummy row (1 transaksi = $totalRows baris) untuk ExcelGenerator & PdfGenerator.
     * Setiap sub-baris berisi daftar [col1Based, rowspan, displayText] sehingga dummy row pada tabel campuran
     * (mis. 1-baris + 2-baris "Visual Insp/Peel Test" + 4-baris "X./Y./r./s.") ter-merge & berlabel 100% akurat.
     */
    public static function buildDummyBlockTemplate(array $analysis, int $leftMetaTotal, int $rightMetaTotal = 0): array
    {
        $totalRows       = max(1, (int)($analysis['total_rows'] ?? 1));
        $colSpecs        = $analysis['col_specs'] ?? [];
        $labelColsBefore = $analysis['label_cols_before'] ?? [];

        $rowsOut = [];
        for ($r = 0; $r < $totalRows; $r++) {
            $rowsOut[$r] = [];
        }

        $colCursor = 1;
        for ($m = 0; $m < $leftMetaTotal; $m++) {
            $rowsOut[0][] = [$colCursor, $totalRows, '-'];
            $colCursor++;
        }

        foreach ($colSpecs as $hIdx => $spec) {
            if (isset($labelColsBefore[$hIdx])) {
                $lblInfo = $labelColsBefore[$hIdx];
                foreach (($lblInfo['slot_map'] ?? []) as $vRow => $lblSlot) {
                    $rowsOut[(int)$vRow][] = [
                        $colCursor,
                        (int)($lblSlot['rowspan'] ?? 1),
                        (string)($lblSlot['label'] ?? '-'),
                    ];
                }
                $colCursor++;
            }

            foreach (($spec['slot_map'] ?? []) as $vRow => $slot) {
                $txt = '-';
                if (!empty($spec['is_grid']) && ($spec['label_mode'] ?? '') === 'inline') {
                    $slbl = trim((string)($slot['label'] ?? ''));
                    if ($slbl !== '') {
                        $txt = $slbl . ' -';
                    }
                }
                $rowsOut[(int)$vRow][] = [
                    $colCursor,
                    (int)($slot['rowspan'] ?? 1),
                    $txt,
                ];
            }
            $colCursor++;
        }

        for ($r = 0; $r < $rightMetaTotal; $r++) {
            $rowsOut[0][] = [$colCursor, $totalRows, '-'];
            $colCursor++;
        }

        return $rowsOut;
    }

    /**
     * Hitung total kolom label kiri yang akan disisipkan ke dalam tabel.
     */
    public static function countExtraLabelCols(array $analysis): int
    {
        return count($analysis['label_cols_before'] ?? []);
    }

    /**
     * Tentukan baris <thead> efektif ($emitLevels[$k]) tempat masing-masing kolom label kiri dicetak,
     * serta daftar pilihan tingkat header (beserta nama grup induknya) untuk UI Form Builder.
     *
     * @return array{emit_levels: array<int, int>, level_choices: array<int, array>}
     */
    public static function resolveLabelEmitPlan(array $analysis, array $headerRows): array
    {
        $labelColsBefore = $analysis['label_cols_before'] ?? [];
        $emitLevels      = [];
        $levelChoices    = [];

        if (empty($labelColsBefore) || empty($headerRows)) {
            return ['emit_levels' => $emitLevels, 'level_choices' => $levelChoices];
        }

        ksort($headerRows);

        foreach ($labelColsBefore as $k => $lblMeta) {
            $kInt            = (int)$k;
            $reqLevel        = max(0, (int)($lblMeta['header_level'] ?? 0));
            $availableLevels = [];
            $coveringByLevel = [];

            foreach ($headerRows as $lvl => $rowCells) {
                $lvlInt = (int)$lvl;
                foreach ($rowCells as $cell) {
                    $sLeaf = (int)($cell['start_leaf'] ?? -1);
                    $span  = max(1, (int)($cell['colspan'] ?? 1));
                    if ($sLeaf === $kInt) {
                        $availableLevels[] = $lvlInt;
                    }
                    if ($sLeaf <= $kInt && $kInt < ($sLeaf + $span)) {
                        $coveringByLevel[$lvlInt] = $cell;
                    }
                }
            }

            $availableLevels = array_values(array_unique($availableLevels));
            sort($availableLevels);

            if (empty($availableLevels)) {
                $emitLevels[$kInt]   = 0;
                $levelChoices[$kInt] = [
                    ['level' => 0, 'text' => 'Tingkat 1 — Di Luar Grup Induk (Paling Atas)'],
                ];
                continue;
            }

            // Pilih tingkat tertinggi yang tersedia <= permintaan user (aman meski kedalaman header berkurang)
            $chosen = $availableLevels[0];
            foreach ($availableLevels as $al) {
                if ($al <= $reqLevel) {
                    $chosen = $al;
                }
            }
            $emitLevels[$kInt] = $chosen;

            $choices = [];
            foreach ($availableLevels as $al) {
                if ($al === 0) {
                    $choices[] = [
                        'level' => 0,
                        'text'  => 'Tingkat 1 — Di Luar Grup Induk (Paling Atas / Sejajar)',
                    ];
                } else {
                    // Cari nama grup induk langsung di atas $al
                    $parentName = '';
                    for ($pLvl = $al - 1; $pLvl >= 0; $pLvl--) {
                        if (isset($coveringByLevel[$pLvl])) {
                            $rawNm = trim(preg_replace('/\s+/', ' ', (string)($coveringByLevel[$pLvl]['name'] ?? '')));
                            if ($rawNm !== '') {
                                $parentName = (mb_strlen($rawNm) > 48) ? (mb_substr($rawNm, 0, 47) . '…') : $rawNm;
                                break;
                            }
                        }
                    }
                    $desc = ($parentName !== '')
                        ? ('Tingkat ' . ($al + 1) . ' — Di Bawah "' . $parentName . '"')
                        : ('Tingkat ' . ($al + 1) . ' — Di Dalam Sub-Grup');
                    $choices[] = [
                        'level' => $al,
                        'text'  => $desc,
                    ];
                }
            }
            $levelChoices[$kInt] = $choices;
        }

        return [
            'emit_levels'   => $emitLevels,
            'level_choices' => $levelChoices,
        ];
    }

    /**
     * Hitung jumlah kolom label kiri yang jatuh DI DALAM rentang header ($startIdx..$startIdx+$colspan-1):
     * - Secara ketat di dalam ($startIdx < $k < $end), ATAU
     * - Tepat di tepi kiri ($k === $startIdx) tetapi label tersebut ditunda ke tingkat di bawah ($level < $emitLevels[$k]),
     *   sehingga header induk di atasnya otomatis memperlebar colspan untuk memayungi kolom label (cth: "Sample" di bawah "Measuring...").
     */
    public static function countExtraLabelColsInside(
        array $analysis,
        int $startIdx,
        int $colspan,
        int $level = 0,
        array $emitLevels = []
    ): int {
        $cnt = 0;
        $end = $startIdx + $colspan;
        foreach (($analysis['label_cols_before'] ?? []) as $k => $info) {
            $kInt = (int)$k;
            if ($kInt > $startIdx && $kInt < $end) {
                $cnt++;
            } elseif ($kInt === $startIdx && isset($emitLevels[$kInt]) && $level < (int)$emitLevels[$kInt]) {
                $cnt++;
            }
        }
        return $cnt;
    }
}
