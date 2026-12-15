<?php

namespace App\Libraries;

/**
 * Menyelaraskan data & tampilan HTML Form Checksheet Startup Mingguan (7 hari per blok bulanan):
 * - Tanggal yang terlewat tanpa input tetap ditampilkan dengan kolom "-" dan Note "Tidak terinput".
 * - Tanggal hari ini / mendatang dalam periode berjalan tetap tampil dengan kolom "-" dan Note "-".
 * - Jika dalam 1 hari ada lebih dari 1 input startup, seluruh input ditampilkan berdampingan.
 * - Pada blok akhir bulan (< 7 hari, misal tgl 29-31), sisa kolom hingga 7 dibiarkan kosong total
 *   tanpa mencampur data dari bulan lainnya.
 */
class WeeklyStartupFormatter
{
    public const SENTINEL_EMPTY_DATE = '2000-01-01';
    public const SENTINEL_EMPTY_LABEL = '01/01/2000';

    /**
     * Mempersiapkan array $displayRows dan metadata slot untuk dirender ke view startup history.
     *
     * @param array       $rawRows      Baris mentah dari StartupModel::getWeeklyChecksheetData()
     * @param string      $periodStart  Y-m-d
     * @param string      $periodEnd    Y-m-d
     * @param string|null $viewFilePath Path absolut file view (opsional, untuk deteksi step multi-row & par Note)
     * @return array{
     *     display_rows: array,
     *     slots: array,
     *     rows_per_submission: int,
     *     period_dates: string[],
     *     target_days: int,
     *     filled_days: int,
     *     actual_submissions: int
     * }
     */
    public static function prepare(
        array $rawRows,
        string $periodStart,
        string $periodEnd,
        ?string $viewFilePath = null,
        bool $padToPageMultiple = false
    ): array {
        helper('workdate');

        $periodDates = getWeeklyPeriodDates($periodStart, $periodEnd, true);
        if (empty($periodDates)) {
            $periodDates = getWeeklyPeriodDates($periodStart, $periodEnd, false);
        }
        $targetDays = count($periodDates);
        $allowedDateSet = array_flip($periodDates);
        $todayOp = getOperationalTodayYmd();

        // 1. Deteksi jumlah baris per submission (untuk template multi-row seperti step=2,3,4) dan kolom par Note
        $viewStep = self::detectViewStep($viewFilePath);
        $noteParKey = self::detectNoteParKey($viewFilePath);

        // 2. Kelompokkan data mentah per nomor dokumen (1 submission = 1..N baris par000)
        $submissions = [];
        $templateMeta = [
            'device'       => '',
            'process'      => '',
            'machno'       => '',
            'process_name' => '',
            'device_name'  => '',
            'docno'        => '',
        ];

        foreach ($rawRows as $idx => $row) {
            if (!is_array($row)) {
                continue;
            }
            if ($templateMeta['process'] === '') {
                foreach ($templateMeta as $mk => $_) {
                    if (!empty($row[$mk])) {
                        $templateMeta[$mk] = (string) $row[$mk];
                    }
                }
            }
            $numKey = !empty($row['number']) ? ('num_' . $row['number']) : ('idx_' . $idx);
            if (!isset($submissions[$numKey])) {
                $submissions[$numKey] = [];
            }
            $submissions[$numKey][] = $row;
        }

        // Hitung rowsPerSubmission final
        $maxObservedRows = 1;
        foreach ($submissions as $subRows) {
            $cnt = count($subRows);
            if ($cnt > $maxObservedRows) {
                $maxObservedRows = $cnt;
            }
        }
        $rowsPerSubmission = max(1, $viewStep > 1 ? $viewStep : $maxObservedRows);

        // 3. Kelompokkan submission yang sah (work_date masuk dalam periodDates) berdasarkan work_date
        $subsByDate = [];
        $filledDatesMap = [];
        $actualSubmissions = 0;

        foreach ($submissions as $subRows) {
            // Urutkan sub-baris berdasarkan par000 ASC
            usort($subRows, static function ($a, $b) {
                return ((int)($a['par000'] ?? 1)) <=> ((int)($b['par000'] ?? 1));
            });

            $primary = $subRows[0];
            $wDate = getRecordWorkDate($primary, 'Y-m-d');
            if ($wDate === '-' || !isset($allowedDateSet[$wDate])) {
                continue;
            }

            // Pastikan jumlah baris submission selalu tepat $rowsPerSubmission
            while (count($subRows) < $rowsPerSubmission) {
                $clone = $primary;
                $clone['par000'] = (string)(count($subRows) + 1);
                $subRows[] = $clone;
            }
            if (count($subRows) > $rowsPerSubmission) {
                $subRows = array_slice($subRows, 0, $rowsPerSubmission);
            }

            foreach ($subRows as &$sr) {
                $sr['_weekly_slot_type'] = 'actual';
            }
            unset($sr);

            if (!isset($subsByDate[$wDate])) {
                $subsByDate[$wDate] = [];
            }
            $subsByDate[$wDate][] = $subRows;
            $filledDatesMap[$wDate] = true;
            $actualSubmissions++;
        }

        // 4. Susun slot berurutan sepanjang tanggal periode (maks 7 hari dalam bulan yang sama)
        $slots = [];
        $displayRows = [];

        foreach ($periodDates as $d) {
            if (!empty($subsByDate[$d])) {
                foreach ($subsByDate[$d] as $subRows) {
                    $slots[] = [
                        'type' => 'actual',
                        'date' => $d,
                    ];
                    foreach ($subRows as $sr) {
                        $displayRows[] = $sr;
                    }
                }
            } else {
                // Tanggal tidak terisi: jika sudah terlewat (< hari operasional ini) => "Tidak terinput",
                // jika hari ini/mendatang => "-"
                $slotType = ($d < $todayOp) ? 'missing' : 'upcoming';
                $slots[] = [
                    'type' => $slotType,
                    'date' => $d,
                ];
                $placeholderSub = self::buildPlaceholderSubmission(
                    $slotType,
                    $d,
                    $rowsPerSubmission,
                    $templateMeta,
                    $noteParKey
                );
                foreach ($placeholderSub as $pr) {
                    $displayRows[] = $pr;
                }
            }
        }

        // 5. Tambahkan kolom padding bila diperlukan:
        //    - Blok < 7 hari (misal akhir bulan 29-31): pakai 'empty_pad' agar sisa kolom kosong total
        //    - Mode export ($padToPageMultiple = true) dengan > 7 kolom: genapkan ke kelipatan 7 pakai 'dash_pad' ('-')
        $slotCount = count($slots);
        $padType   = 'empty_pad';
        if ($slotCount === 0) {
            $padNeeded = 7;
        } elseif ($slotCount < 7) {
            $padNeeded = 7 - $slotCount;
        } elseif ($padToPageMultiple) {
            $padNeeded = (7 - ($slotCount % 7)) % 7;
            $padType   = 'dash_pad';
        } else {
            $padNeeded = 0;
        }
        for ($p = 0; $p < $padNeeded; $p++) {
            $slots[] = [
                'type' => $padType,
                'date' => '',
            ];
            $padSub = self::buildPlaceholderSubmission(
                $padType,
                self::SENTINEL_EMPTY_DATE,
                $rowsPerSubmission,
                $templateMeta,
                null
            );
            foreach ($padSub as $pr) {
                $displayRows[] = $pr;
            }
        }

        return [
            'display_rows'        => $displayRows,
            'slots'               => $slots,
            'rows_per_submission' => $rowsPerSubmission,
            'period_dates'        => $periodDates,
            'target_days'         => $targetDays,
            'filled_days'         => count($filledDatesMap),
            'actual_submissions'  => $actualSubmissions,
        ];
    }

    /**
     * Mempersiapkan array $displayRows dan metadata slot berdasarkan rentang tanggal bebas
     * (History / Daily Startup), mendukung lintas bulan dengan pemisahan halaman otomatis per bulan
     * saat mode export ($forExport = true).
     *
     * @param array       $rawRows      Baris mentah dari StartupModel::getAll()
     * @param string      $dateStart    Y-m-d
     * @param string      $dateEnd      Y-m-d
     * @param string|null $viewFilePath Path absolut file view
     * @param bool        $forExport    True untuk mode Excel/PDF (pad per bulan ke kelipatan 7)
     * @param int         $maxDays      Batas maksimum hari kalender
     * @return array{
     *     display_rows: array,
     *     slots: array,
     *     rows_per_submission: int,
     *     period_dates: string[],
     *     target_days: int,
     *     filled_days: int,
     *     actual_submissions: int
     * }
     */
    public static function prepareDateRange(
        array $rawRows,
        string $dateStart,
        string $dateEnd,
        ?string $viewFilePath = null,
        bool $forExport = false,
        int $maxDays = 93
    ): array {
        helper('workdate');

        $periodDates = getDateRangeDates($dateStart, $dateEnd, $maxDays);
        if (empty($periodDates)) {
            return [
                'display_rows'        => [],
                'slots'               => [],
                'rows_per_submission' => 1,
                'period_dates'        => [],
                'target_days'         => 0,
                'filled_days'         => 0,
                'actual_submissions'  => 0,
            ];
        }

        $targetDays     = count($periodDates);
        $allowedDateSet = array_flip($periodDates);
        $todayOp        = getOperationalTodayYmd();

        $viewStep   = self::detectViewStep($viewFilePath);
        $noteParKey = self::detectNoteParKey($viewFilePath);

        $submissions  = [];
        $templateMeta = [
            'device'       => '',
            'process'      => '',
            'machno'       => '',
            'process_name' => '',
            'device_name'  => '',
            'docno'        => '',
        ];

        foreach ($rawRows as $idx => $row) {
            if (!is_array($row)) {
                continue;
            }
            if ($templateMeta['process'] === '') {
                foreach ($templateMeta as $mk => $_) {
                    if (!empty($row[$mk])) {
                        $templateMeta[$mk] = (string) $row[$mk];
                    }
                }
            }
            $numKey = !empty($row['number']) ? ('num_' . $row['number']) : ('idx_' . $idx);
            if (!isset($submissions[$numKey])) {
                $submissions[$numKey] = [];
            }
            $submissions[$numKey][] = $row;
        }

        $maxObservedRows = 1;
        foreach ($submissions as $subRows) {
            $cnt = count($subRows);
            if ($cnt > $maxObservedRows) {
                $maxObservedRows = $cnt;
            }
        }
        $rowsPerSubmission = max(1, $viewStep > 1 ? $viewStep : $maxObservedRows);

        $subsByDate        = [];
        $filledDatesMap    = [];
        $actualSubmissions = 0;

        foreach ($submissions as $subRows) {
            usort($subRows, static function ($a, $b) {
                return ((int)($a['par000'] ?? 1)) <=> ((int)($b['par000'] ?? 1));
            });

            $primary = $subRows[0];
            $wDate   = getRecordWorkDate($primary, 'Y-m-d');
            if ($wDate === '-' || !isset($allowedDateSet[$wDate])) {
                continue;
            }

            while (count($subRows) < $rowsPerSubmission) {
                $clone           = $primary;
                $clone['par000'] = (string)(count($subRows) + 1);
                $subRows[]       = $clone;
            }
            if (count($subRows) > $rowsPerSubmission) {
                $subRows = array_slice($subRows, 0, $rowsPerSubmission);
            }

            foreach ($subRows as &$sr) {
                $sr['_weekly_slot_type'] = 'actual';
            }
            unset($sr);

            if (!isset($subsByDate[$wDate])) {
                $subsByDate[$wDate] = [];
            }
            $subsByDate[$wDate][]   = $subRows;
            $filledDatesMap[$wDate] = true;
            $actualSubmissions++;
        }

        // Kelompokkan tanggal periode berdasarkan bulan (Y-m) secara berurutan
        $monthGroups = [];
        foreach ($periodDates as $d) {
            $ym = substr($d, 0, 7);
            if (!isset($monthGroups[$ym])) {
                $monthGroups[$ym] = [];
            }
            $monthGroups[$ym][] = $d;
        }

        $slots       = [];
        $displayRows = [];
        $monthKeys   = array_keys($monthGroups);
        $totalMonths = count($monthKeys);

        foreach ($monthKeys as $mIdx => $ym) {
            $monthSlots       = [];
            $monthDisplayRows = [];

            foreach ($monthGroups[$ym] as $d) {
                if (!empty($subsByDate[$d])) {
                    foreach ($subsByDate[$d] as $subRows) {
                        $monthSlots[] = [
                            'type'  => 'actual',
                            'date'  => $d,
                            'month' => $ym,
                        ];
                        foreach ($subRows as $sr) {
                            $monthDisplayRows[] = $sr;
                        }
                    }
                } else {
                    $slotType = ($d < $todayOp) ? 'missing' : 'upcoming';
                    $monthSlots[] = [
                        'type'  => $slotType,
                        'date'  => $d,
                        'month' => $ym,
                    ];
                    $placeholderSub = self::buildPlaceholderSubmission(
                        $slotType,
                        $d,
                        $rowsPerSubmission,
                        $templateMeta,
                        $noteParKey
                    );
                    foreach ($placeholderSub as $pr) {
                        $monthDisplayRows[] = $pr;
                    }
                }
            }

            if ($forExport) {
                $isLastMonth     = ($mIdx === $totalMonths - 1);
                $lastDateInMonth = end($monthGroups[$ym]) ?: '';
                $monthEndYmd     = date('Y-m-t', strtotime($ym . '-01'));
                $isMonthEnded    = (!$isLastMonth || $lastDateInMonth === $monthEndYmd);
                $monthSlotCount  = count($monthSlots);
                $padNeeded       = ($monthSlotCount === 0) ? 7 : ((7 - ($monthSlotCount % 7)) % 7);
                $padType         = $isMonthEnded ? 'dash_pad' : 'empty_pad';

                for ($p = 0; $p < $padNeeded; $p++) {
                    $monthSlots[] = [
                        'type'  => $padType,
                        'date'  => '',
                        'month' => $ym,
                    ];
                    $padSub = self::buildPlaceholderSubmission(
                        $padType,
                        self::SENTINEL_EMPTY_DATE,
                        $rowsPerSubmission,
                        $templateMeta,
                        null
                    );
                    foreach ($padSub as $pr) {
                        $monthDisplayRows[] = $pr;
                    }
                }
            }

            foreach ($monthSlots as $ms) {
                $slots[] = $ms;
            }
            foreach ($monthDisplayRows as $mdr) {
                $displayRows[] = $mdr;
            }
        }

        return [
            'display_rows'        => $displayRows,
            'slots'               => $slots,
            'rows_per_submission' => $rowsPerSubmission,
            'period_dates'        => $periodDates,
            'target_days'         => $targetDays,
            'filled_days'         => count($filledDatesMap),
            'actual_submissions'  => $actualSubmissions,
        ];
    }

    /**
     * Post-processing HTML tabel hasil render template startup agar:
     * - Kolom/baris 'missing' pasti memiliki Note "Tidak terinput", Judgment "-", dan tanpa centang palsu.
     * - Kolom/baris 'upcoming' memiliki tanggal + "-", Note "-", Judgment "-".
     * - Kolom/baris 'empty_pad' (sisa akhir bulan) benar-benar kosong total tanpa tanggal/strip/centang.
     */
    public static function postProcessHtml(
        string $html,
        array $slots,
        int $rowsPerSubmission = 1
    ): string {
        if (trim($html) === '' || empty($slots)) {
            return $html;
        }

        // Cek cepat: apakah ada slot non-actual yang perlu ditangani?
        $hasSpecial = false;
        foreach ($slots as $sl) {
            if (($sl['type'] ?? 'actual') !== 'actual') {
                $hasSpecial = true;
                break;
            }
        }
        if (!$hasSpecial) {
            return $html;
        }

        $doc = new \DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $wrapped = '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="__wsf_root">' . $html . '</div></body></html>';
        $loaded = $doc->loadHTML($wrapped);
        libxml_clear_errors();

        if (!$loaded) {
            return $html;
        }

        $xpath = new \DOMXPath($doc);
        $table = $xpath->query("//table[@id='table1']")->item(0);
        if (!$table) {
            $table = $xpath->query("//table")->item(0);
        }
        if (!($table instanceof \DOMElement)) {
            return $html;
        }

        $trs = self::getDirectTableRows($table);
        if (empty($trs)) {
            return $html;
        }

        // Bangun grid 2D (rowIdx => colIdx => DOMElement) untuk memetakan colspan/rowspan secara akurat
        $grid = self::buildCellGrid($trs);
        $slotCount = count($slots);

        // Deteksi apakah tabel berorientasi VERTIKAL (1 baris tanggal horizontal berisi slotCount tanggal dd/mm/yyyy)
        $verticalDateInfo = self::detectVerticalDateRow($trs, $grid, $slotCount);
        if ($verticalDateInfo !== null) {
            self::applyVerticalPostProcess($doc, $trs, $grid, $verticalDateInfo, $slots);
        } elseif ($table->getAttribute('data-custom-vertical-footer') !== '1' && !$table->hasAttribute('data-cols-per-day')) {
            // Coba deteksi tabel berorientasi HORIZONTAL (1 slot = rowsPerSubmission baris <tr> di tbody)
            self::applyHorizontalPostProcess($doc, $table, $slots, $rowsPerSubmission);
        }

        $root = $xpath->query("//*[@id='__wsf_root']")->item(0);
        if (!$root) {
            return $html;
        }

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }
        return $out;
    }

    private static function buildPlaceholderSubmission(
        string $slotType,
        string $dateYmd,
        int $rowsPerSubmission,
        array $templateMeta,
        ?string $noteParKey
    ): array {
        $isEmptyPad = ($slotType === 'empty_pad');
        $fill = $isEmptyPad ? '' : '-';

        $rows = [];
        for ($i = 1; $i <= $rowsPerSubmission; $i++) {
            $r = [
                'id'                => 0,
                'number'            => 0,
                'par000'            => (string) $i,
                'device'            => $templateMeta['device'],
                'process'           => $templateMeta['process'],
                'machno'            => $templateMeta['machno'],
                'process_name'      => $templateMeta['process_name'],
                'device_name'       => $templateMeta['device_name'],
                'docno'             => $templateMeta['docno'],
                'lotno'             => $fill,
                'model'             => $fill,
                'empid'             => $fill,
                'name'              => $fill,
                'shift'             => '',
                'group'             => $fill,
                'status'            => $fill,
                'role'              => '',
                'foreman'           => '',
                'leader'            => '',
                'supervisor'        => '',
                'work_date'         => $dateYmd,
                'created_at'        => $dateYmd . ' 00:00:00',
                'updated_at'        => $dateYmd . ' 00:00:00',
                '_weekly_slot_type' => $slotType,
            ];

            for ($p = 1; $p <= 46; $p++) {
                $r['par' . str_pad((string) $p, 3, '0', STR_PAD_LEFT)] = $fill;
            }
            foreach (['par015_unit', 'par016_unit', 'par018_unit', 'par019_unit', 'par020_unit', 'par021_unit'] as $uk) {
                $r[$uk] = '';
            }

            if ($slotType === 'missing' && !empty($noteParKey)) {
                $r[$noteParKey] = 'Tidak terinput';
            }

            $rows[] = $r;
        }
        return $rows;
    }

    private static function detectViewStep(?string $viewFilePath): int
    {
        if (empty($viewFilePath) || !is_file($viewFilePath)) {
            return 1;
        }
        $content = @file_get_contents($viewFilePath);
        if ($content === false) {
            return 1;
        }
        if (preg_match('/\$alldata\[\$i\s*\+\s*\d+\]/', $content)) {
            if (preg_match('/\$i\s*=\s*\$i\s*\+\s*(\d+)/', $content, $m)) {
                return max(1, (int) $m[1]);
            }
            if (preg_match('/\$i\s*\+=\s*(\d+)/', $content, $m)) {
                return max(1, (int) $m[1]);
            }
        }
        return 1;
    }

    private static function detectNoteParKey(?string $viewFilePath): ?string
    {
        if (empty($viewFilePath) || !is_file($viewFilePath)) {
            return null;
        }
        $content = @file_get_contents($viewFilePath);
        if ($content === false) {
            return null;
        }
        // Pola vertikal: <td>Note ...</td> diikuti $alldata[$i]['parNNN'] dalam 450 karakter berikutnya
        if (preg_match('/<(?:td|th)[^>]*>\s*(?:Note|Catatan|Remark)[^<]*<\/(?:td|th)>.{0,450}?(par\d{3})/si', $content, $m)) {
            return $m[1];
        }
        return null;
    }

    /**
     * Ambil seluruh <tr> yang menjadi bagian tabel utama (thead, tbody, tfoot, atau langsung di table).
     *
     * @return \DOMElement[]
     */
    private static function getDirectTableRows(\DOMElement $table): array
    {
        $rows = [];
        foreach ($table->childNodes as $child) {
            if (!($child instanceof \DOMElement)) {
                continue;
            }
            $tag = strtolower($child->tagName);
            if ($tag === 'tr') {
                $rows[] = $child;
            } elseif (in_array($tag, ['thead', 'tbody', 'tfoot'], true)) {
                foreach ($child->childNodes as $sub) {
                    if ($sub instanceof \DOMElement && strtolower($sub->tagName) === 'tr') {
                        $rows[] = $sub;
                    }
                }
            }
        }
        return $rows;
    }

    /**
     * Memetakan setiap posisi (rowIdx, colIdx) ke DOMElement sel <td>/<th> pemiliknya.
     */
    private static function buildCellGrid(array $trs): array
    {
        $grid = [];
        $occupied = [];

        foreach ($trs as $rIdx => $tr) {
            $col = 0;
            foreach ($tr->childNodes as $cell) {
                if (!($cell instanceof \DOMElement)) {
                    continue;
                }
                $tag = strtolower($cell->tagName);
                if ($tag !== 'td' && $tag !== 'th') {
                    continue;
                }

                while (isset($occupied[$rIdx][$col])) {
                    $col++;
                }

                $rawColspan = trim((string) $cell->getAttribute('colspan'));
                $colspan = (ctype_digit($rawColspan) && (int) $rawColspan > 0) ? (int) $rawColspan : 1;
                $rawRowspan = trim((string) $cell->getAttribute('rowspan'));
                $rowspan = (ctype_digit($rawRowspan) && (int) $rawRowspan > 0) ? (int) $rawRowspan : 1;

                for ($rr = 0; $rr < $rowspan; $rr++) {
                    for ($cc = 0; $cc < $colspan; $cc++) {
                        $occupied[$rIdx + $rr][$col + $cc] = true;
                        $grid[$rIdx + $rr][$col + $cc] = [
                            'el'      => $cell,
                            'originR' => $rIdx,
                            'originC' => $col,
                            'colspan' => $colspan,
                            'rowspan' => $rowspan,
                        ];
                    }
                }

                $col += $colspan;
            }
        }

        return $grid;
    }

    /**
     * Cari baris tanggal horizontal pada tabel vertikal.
     *
     * @return array{date_row_idx:int, slot_cols:array<int,array{start:int,end:int}>}|null
     */
    private static function detectVerticalDateRow(array $trs, array $grid, int $slotCount): ?array
    {
        $maxCheckRows = min(count($trs), 6);
        for ($rIdx = 0; $rIdx < $maxCheckRows; $rIdx++) {
            $directCells = [];
            foreach ($trs[$rIdx]->childNodes as $cell) {
                if ($cell instanceof \DOMElement && in_array(strtolower($cell->tagName), ['td', 'th'], true)) {
                    $directCells[] = $cell;
                }
            }
            if (count($directCells) < $slotCount) {
                continue;
            }

            // Ambil $slotCount sel terakhir pada baris ini dan cek apakah semuanya berbentuk tanggal dd/mm/yyyy
            $tail = array_slice($directCells, -$slotCount);
            $allDates = true;
            foreach ($tail as $cEl) {
                $txt = trim($cEl->textContent);
                if (!preg_match('/^(?:[A-Za-z]{3},\s*)?\d{2}[\/\-]\d{2}[\/\-]\d{4}(?:\s*\*)?$/', $txt)) {
                    $allDates = false;
                    break;
                }
            }
            if (!$allDates) {
                continue;
            }

            // Petakan rentang kolom grid untuk tiap slot
            $slotCols = [];
            $rowGrid = $grid[$rIdx] ?? [];
            foreach ($tail as $sIdx => $cEl) {
                $startC = null;
                $endC = null;
                foreach ($rowGrid as $cIdx => $meta) {
                    if ($meta['el'] === $cEl) {
                        if ($startC === null) {
                            $startC = $cIdx;
                        }
                        $endC = $cIdx;
                    }
                }
                if ($startC === null) {
                    return null;
                }
                $slotCols[$sIdx] = ['start' => $startC, 'end' => $endC];
            }

            return [
                'date_row_idx' => $rIdx,
                'slot_cols'    => $slotCols,
            ];
        }

        return null;
    }

    private static function applyVerticalPostProcess(
        \DOMDocument $doc,
        array $trs,
        array $grid,
        array $dateInfo,
        array $slots
    ): void {
        $dateRowIdx = $dateInfo['date_row_idx'];
        $slotCols   = $dateInfo['slot_cols'];
        $firstDataCol = $slotCols[0]['start'];

        for ($rIdx = $dateRowIdx; $rIdx < count($trs); $rIdx++) {
            $rowGrid = $grid[$rIdx] ?? [];
            if (empty($rowGrid)) {
                continue;
            }

            // Ambil teks label di sisi kiri (< firstDataCol) untuk mengenali baris Note / Judgment / Operator / Checked
            $labelParts = [];
            $seenLabelEls = [];
            foreach ($rowGrid as $cIdx => $meta) {
                if ($cIdx >= $firstDataCol) {
                    break;
                }
                $oid = spl_object_id($meta['el']);
                if (!isset($seenLabelEls[$oid])) {
                    $seenLabelEls[$oid] = true;
                    $t = trim(preg_replace('/\s+/', ' ', $meta['el']->textContent));
                    if ($t !== '') {
                        $labelParts[] = $t;
                    }
                }
            }
            $rowLabel = strtolower(implode(' ', $labelParts));

            $isDateRow     = ($rIdx === $dateRowIdx);
            $isNoteRow     = (preg_match('/\b(note|catatan|remark)\b/i', $rowLabel) === 1);
            $isJudgmentRow = (
                strpos($rowLabel, 'judgment') !== false &&
                strpos($rowLabel, 'accuracy') === false &&
                strpos($rowLabel, 'board') === false &&
                strpos($rowLabel, 'led') === false &&
                strpos($rowLabel, 'sample') === false
            );
            $isMetaRow = (preg_match('/\b(operator|checked|approved|status)\b/i', $rowLabel) === 1);

            foreach ($slots as $sIdx => $slot) {
                $slotType = $slot['type'] ?? 'actual';
                if ($slotType === 'actual') {
                    continue;
                }

                $cStart = $slotCols[$sIdx]['start'];
                $cEnd   = $slotCols[$sIdx]['end'];
                $processedEls = [];

                for ($c = $cStart; $c <= $cEnd; $c++) {
                    if (!isset($rowGrid[$c])) {
                        continue;
                    }
                    $meta = $rowGrid[$c];
                    // Hanya modifikasi sel pada baris asalnya agar tidak memproses sel rowspan berulang kali
                    if ($meta['originR'] !== $rIdx) {
                        continue;
                    }
                    $el = $meta['el'];
                    $oid = spl_object_id($el);
                    if (isset($processedEls[$oid])) {
                        continue;
                    }
                    $processedEls[$oid] = true;

                    if ($slotType === 'empty_pad') {
                        self::setCellText($doc, $el, '');
                        self::appendInlineStyle($el, 'background-color: #fafafa;');
                        continue;
                    }

                    if ($slotType === 'dash_pad') {
                        $curTxt = trim($el->textContent);
                        // Pertahankan sub-header shift A/B/C pada template multi-row seperti Wire Bond
                        if (!$isDateRow && $rowLabel === '' && in_array($curTxt, ['A', 'B', 'C', '1', '2', '3'], true)) {
                            continue;
                        }
                        self::setCellText($doc, $el, '-');
                        self::appendInlineStyle($el, 'color: #6c757d; background-color: #fafafa;');
                        continue;
                    }

                    if ($slotType === 'missing') {
                        if ($isDateRow) {
                            self::appendInlineStyle($el, 'background-color: #fff8e1; color: #856404; font-weight: 600;');
                        } elseif ($isNoteRow) {
                            self::setCellText($doc, $el, 'Tidak terinput');
                            self::appendInlineStyle($el, 'color: #dc3545; font-style: italic; font-weight: 600; background-color: #fff5f5;');
                        } elseif ($isJudgmentRow || $isMetaRow) {
                            self::setCellText($doc, $el, '-');
                            self::appendInlineStyle($el, 'color: #6c757d; background-color: #fcfcfc;');
                        } else {
                            $curTxt = trim($el->textContent);
                            // Pertahankan sub-header shift A/B/C pada template multi-row seperti Wire Bond
                            if ($rowLabel === '' && in_array($curTxt, ['A', 'B', 'C', '1', '2', '3'], true)) {
                                continue;
                            }
                            if ($curTxt === '' || $curTxt === '✔' || $curTxt === '✖' || $curTxt === self::SENTINEL_EMPTY_LABEL || strpos($curTxt, '✔') !== false) {
                                self::setCellText($doc, $el, '-');
                            }
                            self::appendInlineStyle($el, 'color: #6c757d; background-color: #fcfcfc;');
                        }
                    } elseif ($slotType === 'upcoming') {
                        if ($isDateRow) {
                            self::appendInlineStyle($el, 'color: #6c757d; background-color: #f8f9fa;');
                        } elseif ($isJudgmentRow || $isNoteRow || $isMetaRow) {
                            self::setCellText($doc, $el, '-');
                            self::appendInlineStyle($el, 'color: #adb5bd; background-color: #fafafa;');
                        } else {
                            $curTxt = trim($el->textContent);
                            if ($rowLabel === '' && in_array($curTxt, ['A', 'B', 'C', '1', '2', '3'], true)) {
                                continue;
                            }
                            if ($curTxt === '' || $curTxt === '✔' || $curTxt === '✖' || $curTxt === self::SENTINEL_EMPTY_LABEL || strpos($curTxt, '✔') !== false) {
                                self::setCellText($doc, $el, '-');
                            }
                            self::appendInlineStyle($el, 'color: #adb5bd; background-color: #fafafa;');
                        }
                    }
                }
            }
        }
    }

    private static function applyHorizontalPostProcess(
        \DOMDocument $doc,
        \DOMElement $table,
        array $slots,
        int $rowsPerSubmission
    ): void {
        $theads = $table->getElementsByTagName('thead');
        $tbodies = $table->getElementsByTagName('tbody');
        if ($tbodies->length === 0) {
            return;
        }

        // Identifikasi indeks kolom header (Date, Note, Time, No)
        $noteColIdx = null;
        $timeColIdx = null;
        $dateColIdx = null;
        $noColIdx   = null;

        if ($theads->length > 0) {
            $headTrs = [];
            foreach ($theads as $thEl) {
                foreach ($thEl->childNodes as $tr) {
                    if ($tr instanceof \DOMElement && strtolower($tr->tagName) === 'tr') {
                        $headTrs[] = $tr;
                    }
                }
            }
            $headGrid = self::buildCellGrid($headTrs);
            foreach ($headGrid as $rGrid) {
                foreach ($rGrid as $cIdx => $meta) {
                    $txt = strtolower(trim(preg_replace('/\s+/', ' ', $meta['el']->textContent)));
                    if ($txt === 'no' || $txt === 'no.') {
                        $noColIdx = $cIdx;
                    } elseif (strpos($txt, 'date') !== false || strpos($txt, 'tanggal') !== false) {
                        $dateColIdx = $cIdx;
                    } elseif (preg_match('/\b(note|catatan|remark)\b/i', $txt)) {
                        $noteColIdx = $cIdx;
                    } elseif ($txt === 'time' || strpos($txt, 'waktu') !== false) {
                        $timeColIdx = $cIdx;
                    }
                }
            }
        }

        $tbody = $tbodies->item(0);
        $bodyTrs = [];
        foreach ($tbody->childNodes as $tr) {
            if ($tr instanceof \DOMElement && strtolower($tr->tagName) === 'tr') {
                $bodyTrs[] = $tr;
            }
        }

        $bodyGrid = self::buildCellGrid($bodyTrs);
        $step = max(1, $rowsPerSubmission);

        foreach ($slots as $sIdx => $slot) {
            $slotType = $slot['type'] ?? 'actual';
            if ($slotType === 'actual') {
                continue;
            }

            $baseRow = $sIdx * $step;
            for ($offset = 0; $offset < $step; $offset++) {
                $rIdx = $baseRow + $offset;
                if (!isset($bodyGrid[$rIdx])) {
                    continue;
                }
                $seen = [];
                foreach ($bodyGrid[$rIdx] as $cIdx => $meta) {
                    if ($meta['originR'] !== $rIdx) {
                        continue;
                    }
                    $el = $meta['el'];
                    $oid = spl_object_id($el);
                    if (isset($seen[$oid])) {
                        continue;
                    }
                    $seen[$oid] = true;

                    if ($slotType === 'empty_pad') {
                        self::setCellText($doc, $el, '');
                        self::appendInlineStyle($el, 'background-color: #fafafa;');
                    } elseif ($slotType === 'dash_pad') {
                        self::setCellText($doc, $el, '-');
                        self::appendInlineStyle($el, 'color: #6c757d; background-color: #fafafa;');
                    } elseif ($slotType === 'missing') {
                        if ($cIdx === $noColIdx || $cIdx === $dateColIdx) {
                            if ($cIdx === $dateColIdx) {
                                self::appendInlineStyle($el, 'background-color: #fff8e1; color: #856404; font-weight: 600;');
                            }
                            continue;
                        }
                        if ($noteColIdx !== null && $cIdx === $noteColIdx) {
                            self::setCellText($doc, $el, 'Tidak terinput');
                            self::appendInlineStyle($el, 'color: #dc3545; font-style: italic; font-weight: 600; background-color: #fff5f5;');
                        } elseif ($timeColIdx !== null && $cIdx === $timeColIdx) {
                            self::setCellText($doc, $el, '-');
                        } else {
                            $curTxt = trim($el->textContent);
                            if ($curTxt === '' || $curTxt === '00:00' || $curTxt === '✔' || $curTxt === self::SENTINEL_EMPTY_LABEL) {
                                self::setCellText($doc, $el, '-');
                            }
                        }
                    } elseif ($slotType === 'upcoming') {
                        if ($cIdx === $noColIdx || $cIdx === $dateColIdx) {
                            continue;
                        }
                        if (($noteColIdx !== null && $cIdx === $noteColIdx) || ($timeColIdx !== null && $cIdx === $timeColIdx)) {
                            self::setCellText($doc, $el, '-');
                        } else {
                            $curTxt = trim($el->textContent);
                            if ($curTxt === '' || $curTxt === '00:00' || $curTxt === '✔' || $curTxt === self::SENTINEL_EMPTY_LABEL) {
                                self::setCellText($doc, $el, '-');
                            }
                        }
                    }
                }
            }
        }
    }

    private static function setCellText(\DOMDocument $doc, \DOMElement $cell, string $text): void
    {
        while ($cell->firstChild) {
            $cell->removeChild($cell->firstChild);
        }
        if ($text !== '') {
            $cell->appendChild($doc->createTextNode($text));
        }
    }

    private static function appendInlineStyle(\DOMElement $el, string $extraCss): void
    {
        $existing = trim((string) $el->getAttribute('style'));
        if ($existing !== '' && substr($existing, -1) !== ';') {
            $existing .= '; ';
        }
        $el->setAttribute('style', $existing . $extraCss);
    }
}
