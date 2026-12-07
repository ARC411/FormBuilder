<?php

namespace App\Libraries;

/**
 * Single Source of Truth untuk konfigurasi Template & Kolom Sistem History Startup
 * (digunakan bersama oleh Form Builder, history_table_dynamic.php, ExcelGenerator.php, dan PdfGenerator.php).
 */
class StartupHistoryConfig
{
    public const VALID_MODES = [
        'default',
        'monthly_1x',
        'monthly_shift',
        'horizontal_custom',
    ];

    public const LEFT_COL_CATALOG = [
        'no'          => 'No.',
        'date'        => 'Date',
        'day'         => 'Day',
        'shift'       => 'Shift',
        'shift_group' => 'Shift/Group',
        'machno'      => 'Mch. No.',
        'model'       => 'Model',
        'lotno'       => 'Lot No.',
        'operator'    => 'Operator',
        'status'      => 'Status Approval',
    ];

    public const RIGHT_COL_CATALOG = [
        'operator' => 'Operator',
        'checked'  => 'Checked',
        'status'   => 'Status Approval',
        'time'     => 'Time',
        'note'     => 'Note',
    ];

    private static ?array $empNameCache = null;

    /**
     * Preset default untuk masing-masing mode template.
     */
    public static function getPreset(string $mode): array
    {
        switch ($mode) {
            case 'monthly_1x':
                return [
                    'template_mode'            => 'monthly_1x',
                    'left_cols'                => ['date', 'day'],
                    'right_cols'               => ['operator', 'checked'],
                    'use_letter_codes'         => true,
                    'show_contents_box'        => true,
                    'contents_title'           => 'Contents :',
                    'contents_position'        => 'right',
                    'split_day'                => 16,
                    'two_months_side_by_side'  => true,
                    'shifts'                   => ['A', 'B', 'C'],
                    'day_lang'                 => 'id',
                    'check_item_header'        => 'Start Up Check Item',
                    'time_label'               => '1 kali / Hari',
                    'show_empty_calendar_days' => true,
                    'code_overrides'           => [],
                ];

            case 'monthly_shift':
                return [
                    'template_mode'            => 'monthly_shift',
                    'left_cols'                => ['date', 'day', 'shift'],
                    'right_cols'               => ['operator', 'checked'],
                    'use_letter_codes'         => true,
                    'show_contents_box'        => true,
                    'contents_title'           => 'Start up check item :',
                    'contents_position'        => 'right',
                    'split_day'                => 16,
                    'two_months_side_by_side'  => false,
                    'shifts'                   => ['A', 'B', 'C'],
                    'day_lang'                 => 'id',
                    'check_item_header'        => 'Start Up Check Item',
                    'time_label'               => '1 kali / Shift',
                    'show_empty_calendar_days' => true,
                    'code_overrides'           => [],
                ];

            case 'horizontal_custom':
                return [
                    'template_mode'            => 'horizontal_custom',
                    'left_cols'                => ['no', 'date', 'day', 'shift'],
                    'right_cols'               => ['operator', 'checked'],
                    'use_letter_codes'         => false,
                    'show_contents_box'        => false,
                    'contents_title'           => 'Contents :',
                    'contents_position'        => 'bottom',
                    'split_day'                => 16,
                    'two_months_side_by_side'  => false,
                    'shifts'                   => ['A', 'B', 'C'],
                    'day_lang'                 => 'id',
                    'check_item_header'        => 'Start Up Check Item',
                    'time_label'               => '',
                    'show_empty_calendar_days' => false,
                    'code_overrides'           => [],
                ];

            default:
                return [
                    'template_mode'            => 'default',
                    'left_cols'                => ['no', 'date', 'machno', 'shift_group', 'operator', 'status'],
                    'right_cols'               => [],
                    'use_letter_codes'         => false,
                    'show_contents_box'        => false,
                    'contents_title'           => 'Contents :',
                    'contents_position'        => 'bottom',
                    'split_day'                => 16,
                    'two_months_side_by_side'  => false,
                    'shifts'                   => ['A', 'B', 'C'],
                    'day_lang'                 => 'id',
                    'check_item_header'        => 'Start Up Check Item',
                    'time_label'               => '',
                    'show_empty_calendar_days' => false,
                    'code_overrides'           => [],
                ];
        }
    }

    /**
     * Normalisasi input konfigurasi (array atau JSON string) menjadi struktur valid & lengkap.
     */
    public static function normalize($rawConfig): array
    {
        if (is_string($rawConfig) && trim($rawConfig) !== '') {
            $decoded = json_decode($rawConfig, true);
            $rawConfig = is_array($decoded) ? $decoded : [];
        } elseif (!is_array($rawConfig)) {
            $rawConfig = [];
        }

        $mode = strtolower(trim((string)($rawConfig['template_mode'] ?? 'default')));
        if (!in_array($mode, self::VALID_MODES, true)) {
            $mode = 'default';
        }

        $preset = self::getPreset($mode);
        $cfg    = array_merge($preset, $rawConfig);
        $cfg['template_mode'] = $mode;

        // Sanitasi left_cols
        $leftCols = [];
        if (isset($rawConfig['left_cols']) && is_array($rawConfig['left_cols'])) {
            foreach ($rawConfig['left_cols'] as $col) {
                $colKey = strtolower(trim((string)$col));
                if (isset(self::LEFT_COL_CATALOG[$colKey]) && !in_array($colKey, $leftCols, true)) {
                    $leftCols[] = $colKey;
                }
            }
        } else {
            $leftCols = $preset['left_cols'];
        }

        // Pada monthly_shift, kolom date & shift wajib ada agar struktur 3 shift per tanggal tetap konsisten
        if ($mode === 'monthly_shift') {
            if (!in_array('date', $leftCols, true)) {
                array_unshift($leftCols, 'date');
            }
            if (!in_array('shift', $leftCols, true)) {
                $leftCols[] = 'shift';
            }
        } elseif ($mode === 'monthly_1x') {
            if (!in_array('date', $leftCols, true)) {
                array_unshift($leftCols, 'date');
            }
        }
        $cfg['left_cols'] = $leftCols;

        // Sanitasi right_cols
        $rightCols = [];
        if (isset($rawConfig['right_cols']) && is_array($rawConfig['right_cols'])) {
            foreach ($rawConfig['right_cols'] as $col) {
                $colKey = strtolower(trim((string)$col));
                if (isset(self::RIGHT_COL_CATALOG[$colKey]) && !in_array($colKey, $rightCols, true)) {
                    $rightCols[] = $colKey;
                }
            }
        } else {
            $rightCols = $preset['right_cols'];
        }
        $cfg['right_cols'] = $rightCols;

        $cfg['use_letter_codes']         = !empty($cfg['use_letter_codes']);
        $cfg['show_contents_box']        = !empty($cfg['show_contents_box']);
        $cfg['two_months_side_by_side']  = !empty($cfg['two_months_side_by_side']);
        $cfg['show_empty_calendar_days'] = isset($rawConfig['show_empty_calendar_days'])
            ? !empty($rawConfig['show_empty_calendar_days'])
            : $preset['show_empty_calendar_days'];

        $cfg['split_day'] = max(10, min(25, (int)($cfg['split_day'] ?? 16)));
        $cfg['day_lang']  = in_array(strtolower((string)($cfg['day_lang'] ?? 'id')), ['id', 'en'], true)
            ? strtolower((string)$cfg['day_lang'])
            : 'id';

        $cfg['contents_position'] = in_array(strtolower((string)($cfg['contents_position'] ?? 'bottom')), ['right', 'bottom'], true)
            ? strtolower((string)$cfg['contents_position'])
            : $preset['contents_position'];

        $cfg['contents_title']    = trim((string)($cfg['contents_title'] ?? '')) ?: $preset['contents_title'];
        $cfg['check_item_header'] = trim((string)($cfg['check_item_header'] ?? '')) ?: 'Start Up Check Item';
        $cfg['time_label']        = trim((string)($cfg['time_label'] ?? ''));

        $shifts = [];
        if (!empty($cfg['shifts']) && is_array($cfg['shifts'])) {
            foreach ($cfg['shifts'] as $s) {
                $sUp = strtoupper(trim((string)$s));
                if ($sUp !== '' && !in_array($sUp, $shifts, true)) {
                    $shifts[] = $sUp;
                }
            }
        }
        $cfg['shifts'] = !empty($shifts) ? $shifts : ['A', 'B', 'C'];

        $cfg['code_overrides'] = (isset($cfg['code_overrides']) && is_array($cfg['code_overrides']))
            ? $cfg['code_overrides']
            : [];

        // Pertahankan konfigurasi Lipat / Tumpuk Tabel (stacked_tables) untuk Production / Foregoing / Startup Horizontal
        $stackedClean = [];
        if (isset($rawConfig['stacked_tables']) && is_array($rawConfig['stacked_tables'])) {
            foreach ($rawConfig['stacked_tables'] as $tKey => $stRule) {
                $tNum = (int)$tKey;
                if ($tNum < 2 || !is_array($stRule)) {
                    continue;
                }
                $pGroup = trim((string)($stRule['parent_group'] ?? ''));
                if ($pGroup !== '') {
                    $stackedClean[(string)$tNum] = ['parent_group' => $pGroup];
                }
            }
        }
        if (!empty($stackedClean)) {
            $cfg['stacked_tables'] = $stackedClean;
        }

        return $cfg;
    }

    /**
     * Resolve konfigurasi aktif dari baris form_revisions + kategori_form.
     */
    public static function resolve(?array $revision, string $kategoriForm = ''): array
    {
        $raw = $revision['history_config'] ?? null;
        if (empty($raw)) {
            return self::getPreset('default');
        }
        return self::normalize($raw);
    }

    /**
     * Cek apakah revisi menggunakan template khusus (bukan default).
     */
    public static function isCustomTemplate(?array $revision, string $kategoriForm = ''): bool
    {
        $cfg = self::resolve($revision, $kategoriForm);
        return ($cfg['template_mode'] ?? 'default') !== 'default';
    }

    /**
     * Cek apakah revisi menggunakan mode kalender bulanan (monthly_1x atau monthly_shift).
     */
    public static function isMonthlyTemplate(?array $revision, string $kategoriForm = ''): bool
    {
        $cfg = self::resolve($revision, $kategoriForm);
        return in_array($cfg['template_mode'] ?? 'default', ['monthly_1x', 'monthly_shift'], true);
    }

    public static function getColLabel(string $colKey): string
    {
        if (isset(self::LEFT_COL_CATALOG[$colKey])) {
            return self::LEFT_COL_CATALOG[$colKey];
        }
        if (isset(self::RIGHT_COL_CATALOG[$colKey])) {
            return self::RIGHT_COL_CATALOG[$colKey];
        }
        return ucfirst($colKey);
    }

    /**
     * Konversi indeks 0-based ke huruf kolom: 0->A, 1->B, ..., 25->Z, 26->AA.
     */
    public static function indexToLetter(int $idx): string
    {
        $letter = '';
        $n = $idx;
        while ($n >= 0) {
            $letter = chr(($n % 26) + 65) . $letter;
            $n = intdiv($n, 26) - 1;
        }
        return $letter;
    }

    /**
     * Ekstrak daftar Check Item & Note Item dari treeParams Form Builder.
     * Cerdas menangani:
     * 1. Parameter standar (1 leaf per item)
     * 2. Struktur legacy 3-shift-dalam-1-row (children dengan posisi_grid A/B/C seperti fl18-s-csa)
     * 3. Memisahkan parameter "Note" / "Catatan" agar tidak ikut diberi kode huruf A/B/C/D.
     */
    public static function extractItems(array $treeParams, array $config): array
    {
        $rawItems     = [];
        $noteItem     = null;
        $hasShiftGrid = false;

        $isNoteName = static function (string $name): bool {
            $clean = strtolower(trim(preg_replace('/[^a-z0-9\s]/i', '', $name)));
            return in_array($clean, ['note', 'notes', 'catatan', 'keterangan', 'remark', 'remarks'], true);
        };

        $isShiftGridParent = static function (array $node): bool {
            if (empty($node['children']) || !is_array($node['children'])) {
                return false;
            }
            $shiftGrids = [];
            foreach ($node['children'] as $ch) {
                $pg = strtoupper(trim((string)($ch['posisi_grid'] ?? '')));
                if (!in_array($pg, ['A', 'B', 'C'], true)) {
                    return false;
                }
                $shiftGrids[$pg] = true;
            }
            return count($shiftGrids) >= 2;
        };

        $walk = static function (array $nodes, array $ancestors = []) use (&$walk, &$rawItems, &$noteItem, &$hasShiftGrid, $isNoteName, $isShiftGridParent) {
            foreach ($nodes as $node) {
                $tipe = strtolower(trim((string)($node['tipe_input'] ?? '')));
                if ($tipe === 'header_only') {
                    continue;
                }

                $name = trim((string)($node['nama_parameter'] ?? ''));

                // Kasus 1: Node adalah induk dari sub-baris Shift A/B/C (contoh: fl18-s-csa)
                if ($isShiftGridParent($node)) {
                    $hasShiftGrid = true;
                    $shiftMap     = [];
                    $firstChild   = null;
                    foreach ($node['children'] as $ch) {
                        $pg = strtoupper(trim((string)($ch['posisi_grid'] ?? '')));
                        $shiftMap[$pg] = $ch;
                        if ($firstChild === null) {
                            $firstChild = $ch;
                        }
                    }

                    $entry = [
                        'id'             => $node['id'] ?? null,
                        'raw_name'       => $name,
                        'full_label'     => $name,
                        'kolom_db'       => $firstChild['kolom_db'] ?? ($node['kolom_db'] ?? ''),
                        'tipe_input'     => $firstChild['tipe_input'] ?? ($node['tipe_input'] ?? 'dropdown_ok_ng'),
                        'batas_min'      => $firstChild['batas_min'] ?? ($node['batas_min'] ?? null),
                        'batas_max'      => $firstChild['batas_max'] ?? ($node['batas_max'] ?? null),
                        'satuan_opsi'    => $firstChild['satuan_opsi'] ?? ($node['satuan_opsi'] ?? ''),
                        'standar_nilai'  => $node['standar_nilai'] ?? ($firstChild['standar_nilai'] ?? ''),
                        'node'           => $firstChild ?: $node,
                        'shift_map'      => $shiftMap,
                        'is_shift_grid'  => true,
                    ];

                    if ($isNoteName($name) && $noteItem === null) {
                        $noteItem = $entry;
                    } else {
                        $rawItems[] = $entry;
                    }
                    continue;
                }

                // Kasus 2: Masih punya anak -> telusuri rekursif
                if (!empty($node['children']) && is_array($node['children'])) {
                    $nextAnc = $ancestors;
                    // Hindari mengulang header generik "Start Up Check Item" ke dalam label
                    if (!preg_match('/^(start\s*-?\s*up\s*check\s*item|check\s*item|hasil\s*start\s*up)/i', $name)) {
                        $nextAnc[] = $name;
                    }
                    $walk($node['children'], $nextAnc);
                    continue;
                }

                // Kasus 3: Leaf biasa
                $colDb = trim((string)($node['kolom_db'] ?? ''));
                if ($colDb === '' && $name === '') {
                    continue;
                }

                $fullLabel = !empty($ancestors) ? (implode(' - ', $ancestors) . ' - ' . $name) : $name;

                $entry = [
                    'id'            => $node['id'] ?? null,
                    'raw_name'      => $name,
                    'full_label'    => $fullLabel,
                    'kolom_db'      => $colDb,
                    'tipe_input'    => $node['tipe_input'] ?? 'text',
                    'batas_min'     => $node['batas_min'] ?? null,
                    'batas_max'     => $node['batas_max'] ?? null,
                    'satuan_opsi'   => $node['satuan_opsi'] ?? '',
                    'standar_nilai' => $node['standar_nilai'] ?? '',
                    'node'          => $node,
                    'shift_map'     => null,
                    'is_shift_grid' => false,
                ];

                if ($isNoteName($name) && $noteItem === null) {
                    $noteItem = $entry;
                } else {
                    $rawItems[] = $entry;
                }
            }
        };

        $walk($treeParams);

        $useLetterCodes = !empty($config['use_letter_codes']);
        $codeOverrides  = is_array($config['code_overrides'] ?? null) ? $config['code_overrides'] : [];

        $items            = [];
        $allShortCodeOnly = true;

        foreach ($rawItems as $idx => $item) {
            $letter = self::indexToLetter($idx);
            $tipe   = strtolower(trim((string)($item['tipe_input'] ?? '')));
            $rawNm  = trim((string)$item['raw_name']);

            // Deteksi apakah nama sudah berupa kode singkat seperti "A", "A@", "B*", "C#"
            $isAlreadyShortCode = (bool)preg_match('/^[A-Z]{1,2}\s*[\*@#]?$/i', $rawNm);
            if (!$isAlreadyShortCode) {
                $allShortCodeOnly = false;
            }

            // Simbol default berdasarkan tipe input
            $autoSymbol = '';
            if ($tipe === 'number') {
                $autoSymbol = '@';
            } elseif (in_array($tipe, ['dropdown_ok_ng', 'checkbox', 'radio', 'auto_judgment'], true)) {
                $autoSymbol = '*';
            }

            // Tentukan kode tampilan di header kolom
            $overrideKey = (string)($item['kolom_db'] ?: ($item['id'] ?: $idx));
            if (isset($codeOverrides[$overrideKey]) && trim((string)$codeOverrides[$overrideKey]) !== '') {
                $displayCode = trim((string)$codeOverrides[$overrideKey]);
            } elseif ($useLetterCodes) {
                if ($isAlreadyShortCode) {
                    $cleanCode = preg_replace('/\s+/', '', strtoupper($rawNm));
                    // Tambahkan simbol hanya jika belum ada simbol @, *, atau #
                    if (!preg_match('/[\*@#]$/', $cleanCode) && $autoSymbol !== '') {
                        $cleanCode .= $autoSymbol;
                    }
                    $displayCode = $cleanCode;
                } else {
                    $displayCode = $letter . $autoSymbol;
                }
            } else {
                $displayCode = $item['full_label'];
            }

            // Bangun teks Standard untuk kotak Contents
            $stdText = trim((string)($item['standar_nilai'] ?? ''));
            if ($stdText === '') {
                $bMin = ($item['batas_min'] !== null && $item['batas_min'] !== '') ? rtrim(rtrim((string)$item['batas_min'], '0'), '.') : null;
                $bMax = ($item['batas_max'] !== null && $item['batas_max'] !== '') ? rtrim(rtrim((string)$item['batas_max'], '0'), '.') : null;
                $unit = trim((string)($item['satuan_opsi'] ?? ''));
                if ($bMin !== null && $bMax !== null) {
                    $stdText = $bMin . ' ~ ' . $bMax . ($unit !== '' ? ' ' . $unit : '');
                } elseif ($bMin !== null) {
                    $stdText = '≥ ' . $bMin . ($unit !== '' ? ' ' . $unit : '');
                } elseif ($bMax !== null) {
                    $stdText = '≤ ' . $bMax . ($unit !== '' ? ' ' . $unit : '');
                }
            }

            $baseLetter = $isAlreadyShortCode
                ? preg_replace('/[^A-Z]/', '', strtoupper($rawNm))
                : $letter;

            $item['letter']          = $baseLetter ?: $letter;
            $item['code']            = $displayCode;
            $item['standard_text']   = $stdText;
            $item['is_short_only']   = $isAlreadyShortCode;
            $items[]                 = $item;
        }

        return [
            'items'               => $items,
            'note_item'           => $noteItem,
            'has_shift_grid'      => $hasShiftGrid,
            'all_short_code_only' => $allShortCodeOnly && !empty($items),
        ];
    }

    /**
     * Resolve EmpID dari nama / empid karyawan:
     * 1. Prioritas utama ke Secondary Database (.130 tbempinfa) via EmpModel::resolveNameToEmpId().
     * 2. Fallback lokal 1x per request dari tabel users/startup/production/foregoing/log_activity/socialization saat .130 offline.
     */
    public static function resolveEmpId($rawVal): string
    {
        $val = trim((string)$rawVal);
        if ($val === '' || $val === '-') {
            return '';
        }

        $roleSuffix = '';
        if (preg_match('/^(.*?)([\s\n]*\((?:Supervisor|Leader|Foreman|Operator|Admin|QC|Prod|Production)\))$/i', $val, $mRole)) {
            $val        = trim($mRole[1]);
            $roleSuffix = $mRole[2];
        }

        if ($val === '' || $val === '-') {
            return '';
        }

        // Jika sudah berbentuk EmpID numerik atau akun admin bawaan, kembalikan langsung
        if (preg_match('/^\d{3,10}$/', $val) || strcasecmp($val, 'admin') === 0) {
            return $val . $roleSuffix;
        }

        // 1. Prioritas utama: EmpModel::resolveNameToEmpId (.130 tbempinfa)
        try {
            if (class_exists('\App\Models\EmpModel') && method_exists('\App\Models\EmpModel', 'resolveNameToEmpId')) {
                $official = trim((string)\App\Models\EmpModel::resolveNameToEmpId($val));
                if ($official !== '' && preg_match('/\d/', $official)) {
                    return $official . $roleSuffix;
                }
            }
        } catch (\Throwable $e) {
            // Lanjut ke fallback lokal jika server .130 tidak dapat dijangkau
        }

        // 2. Fallback Lokal (1x cache per request)
        if (self::$empNameCache === null) {
            self::$empNameCache = [];
            try {
                $db = \Config\Database::connect();
                $addPair = static function ($name, $empId): void {
                    $nm = strtoupper(trim((string)preg_replace('/\s+/', ' ', (string)$name)));
                    $id = trim((string)$empId);
                    if ($nm === '' || $id === '' || $id === '-' || !preg_match('/\d/', $id)) {
                        return;
                    }
                    if (!isset(self::$empNameCache[$nm])) {
                        self::$empNameCache[$nm] = $id;
                    }
                };

                $sources = [
                    ['table' => 'users',                    'id' => 'username',           'name' => 'name'],
                    ['table' => 'startup',                  'id' => 'empid',              'name' => 'name'],
                    ['table' => 'production',               'id' => 'empid',              'name' => 'name'],
                    ['table' => 'foregoing',                'id' => 'empid',              'name' => 'name'],
                    ['table' => 'log_activity',             'id' => 'emp_id',             'name' => 'user'],
                    ['table' => 'socialization_recipients', 'id' => 'emp_no',             'name' => 'name'],
                    ['table' => 'socialization_forms',      'id' => 'trainer_empid',      'name' => 'trainer_name'],
                    ['table' => 'socialization_forms',      'id' => 'confirmed_by_empid', 'name' => 'confirmed_by_name'],
                    ['table' => 'socialization_forms',      'id' => 'created_by_empid',   'name' => 'created_by_name'],
                ];

                foreach ($sources as $src) {
                    try {
                        if (!$db->tableExists($src['table'])) {
                            continue;
                        }
                        $rows = $db->table($src['table'])
                            ->distinct()
                            ->select($src['id'] . ' AS eid, ' . $src['name'] . ' AS nm')
                            ->where($src['id'] . ' IS NOT NULL', null, false)
                            ->where($src['id'] . ' !=', '')
                            ->where($src['name'] . ' IS NOT NULL', null, false)
                            ->where($src['name'] . ' !=', '')
                            ->get()
                            ->getResultArray();
                        foreach ($rows as $r) {
                            $addPair($r['nm'] ?? '', $r['eid'] ?? '');
                        }
                    } catch (\Throwable $e) {
                        // Abaikan jika tabel/kolom tidak tersedia
                    }
                }
            } catch (\Throwable $e) {
                // Abaikan jika koneksi DB gagal
            }
        }

        $normKey = strtoupper(trim((string)preg_replace('/\s+/', ' ', $val)));
        if (isset(self::$empNameCache[$normKey])) {
            return self::$empNameCache[$normKey] . $roleSuffix;
        }

        if (strlen($normKey) >= 10) {
            foreach (self::$empNameCache as $cachedName => $cachedId) {
                if (str_starts_with($cachedName, $normKey) || str_starts_with($normKey, $cachedName)) {
                    return $cachedId . $roleSuffix;
                }
            }
        }

        return $val . $roleSuffix;
    }

    /**
     * Format nilai sel & deteksi apakah NG / di luar batas standar.
     * Mengembalikan ['text' => string, 'is_ng' => bool].
     */
    public static function formatCellValue(array $row, array $leafNode, bool $isExport = false): array
    {
        $colDb = (string)($leafNode['kolom_db'] ?? '');
        if ($colDb === '' || !array_key_exists($colDb, $row)) {
            return ['text' => '', 'is_ng' => false];
        }

        $raw = $row[$colDb];
        if ($raw === null) {
            return ['text' => '', 'is_ng' => false];
        }
        $str = trim((string)$raw);
        if ($str === '' || $str === '-') {
            return ['text' => '', 'is_ng' => false];
        }

        $upper = strtoupper($str);
        if (in_array($upper, ['OK', 'GOOD', 'V', '√', '✔', 'YES'], true)) {
            return ['text' => $isExport ? '✓' : '✓', 'is_ng' => false];
        }
        if (in_array($upper, ['NG', 'NO GOOD', 'NOT GOOD', 'X', '✗', '✖'], true)) {
            return ['text' => $isExport ? '✗' : '✗', 'is_ng' => true];
        }

        $isNg = false;
        $tipe = strtolower(trim((string)($leafNode['tipe_input'] ?? '')));
        if ($tipe === 'number' && is_numeric($str)) {
            $num  = (float)$str;
            $bMin = ($leafNode['batas_min'] !== null && $leafNode['batas_min'] !== '') ? (float)$leafNode['batas_min'] : null;
            $bMax = ($leafNode['batas_max'] !== null && $leafNode['batas_max'] !== '') ? (float)$leafNode['batas_max'] : null;
            if (($bMin !== null && $num < $bMin) || ($bMax !== null && $num > $bMax)) {
                $isNg = true;
            }
        }

        return ['text' => $str, 'is_ng' => $isNg];
    }

    /**
     * Normalisasi label Shift menjadi A / B / C.
     */
    public static function normalizeShift($rawShift): string
    {
        $s = strtoupper(trim((string)$rawShift));
        if ($s === '1' || $s === 'SHIFT 1' || $s === 'SHIFT A') return 'A';
        if ($s === '2' || $s === 'SHIFT 2' || $s === 'SHIFT B') return 'B';
        if ($s === '3' || $s === 'SHIFT 3' || $s === 'SHIFT C') return 'C';
        if (in_array($s, ['A', 'B', 'C'], true)) return $s;
        return $s !== '' && $s !== '-' ? $s : 'A';
    }

    /**
     * Nama hari singkat dari timestamp / tanggal.
     */
    public static function getDayLabel(int $year, int $month, int $day, string $lang = 'id'): string
    {
        if (!checkdate($month, $day, $year)) {
            return '';
        }
        $dow = (int)date('N', mktime(0, 0, 0, $month, $day, $year)); // 1=Mon .. 7=Sun
        $mapId = [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'];
        $mapEn = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];
        return ($lang === 'en') ? ($mapEn[$dow] ?? '') : ($mapId[$dow] ?? '');
    }

    /**
     * Nama bulan (Indonesia / Inggris).
     */
    public static function getMonthName(int $month, string $lang = 'id'): string
    {
        $id = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $en = [
            1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
            5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
            9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
        ];
        return ($lang === 'en') ? ($en[$month] ?? '') : ($id[$month] ?? '');
    }

    /**
     * Ambil nilai kolom sistem (meta column) dari satu baris data transaksi.
     */
    public static function getMetaValue(string $colKey, ?array $row, array $ctx = []): string
    {
        $dayLang = $ctx['day_lang'] ?? 'id';

        // Untuk mode kalender, date & day & shift selalu bisa berasal dari koordinat kalender meski baris kosong!
        if ($colKey === 'no') {
            return isset($ctx['row_no']) ? (string)$ctx['row_no'] : '';
        }
        if ($colKey === 'date') {
            if (isset($ctx['calendar_day'])) {
                return (string)$ctx['calendar_day'];
            }
            if ($row && !empty($row['created_at']) && $row['created_at'] !== '-') {
                $ts = strtotime((string)$row['created_at']);
                return $ts ? date('d/m/Y', $ts) : '-';
            }
            return '-';
        }
        if ($colKey === 'day') {
            if (isset($ctx['calendar_year'], $ctx['calendar_month'], $ctx['calendar_day'])) {
                return self::getDayLabel((int)$ctx['calendar_year'], (int)$ctx['calendar_month'], (int)$ctx['calendar_day'], $dayLang);
            }
            if ($row && !empty($row['created_at']) && $row['created_at'] !== '-') {
                $ts = strtotime((string)$row['created_at']);
                if ($ts) {
                    return self::getDayLabel((int)date('Y', $ts), (int)date('n', $ts), (int)date('j', $ts), $dayLang);
                }
            }
            return '-';
        }
        if ($colKey === 'shift') {
            if (isset($ctx['calendar_shift'])) {
                return (string)$ctx['calendar_shift'];
            }
            if (!$row) return '';
            return self::normalizeShift($row['shift'] ?? '');
        }

        if (!$row) {
            return '';
        }

        switch ($colKey) {
            case 'shift_group':
                $sh = trim((string)($row['shift'] ?? ''));
                $gr = trim((string)($row['group'] ?? ''));
                if ($sh === '-' ) $sh = '';
                if ($gr === '-' ) $gr = '';
                if ($sh !== '' && $gr !== '') return $sh . ' / ' . $gr;
                return $sh !== '' ? $sh : ($gr !== '' ? $gr : '-');

            case 'machno':
                $v = trim((string)($row['machno'] ?? ''));
                return ($v !== '' && $v !== '-') ? $v : '-';

            case 'model':
                $v = trim((string)($row['model'] ?? ''));
                return ($v !== '' && $v !== '-') ? $v : '-';

            case 'lotno':
                $v = trim((string)($row['lotno'] ?? ''));
                return ($v !== '' && $v !== '-') ? $v : '-';

            case 'operator':
                $rawOp = '';
                foreach (['empid', 'name', 'operator', 'nama'] as $k) {
                    $cand = trim((string)($row[$k] ?? ''));
                    if ($cand !== '' && $cand !== '-') {
                        $rawOp = $cand;
                        break;
                    }
                }
                if ($rawOp === '' && !empty($row['role']) && $row['role'] !== '-' && !empty($row[$row['role']])) {
                    $rawOp = trim((string)$row[$row['role']]);
                }
                return self::resolveEmpId($rawOp);

            case 'checked':
                // Prioritas: nama/empid approver (supervisor / leader / foreman), fallback ke tanda ✓ jika status Approved
                foreach (['supervisor', 'leader', 'foreman'] as $ak) {
                    $av = trim((string)($row[$ak] ?? ''));
                    if ($av !== '' && $av !== '-') {
                        return self::resolveEmpId($av);
                    }
                }
                $st = strtolower(trim((string)($row['status'] ?? '')));
                if ($st !== '' && $st !== '-' && (str_contains($st, 'approv') || str_contains($st, 'check') || str_contains($st, 'selesai') || $st === 'ok')) {
                    return '✓';
                }
                return '';

            case 'status':
                $st = trim((string)($row['status'] ?? ''));
                return ($st !== '' && $st !== '-') ? $st : '';

            case 'time':
                $tm = trim((string)($row['updated_at'] ?? ($row['created_at'] ?? '')));
                if ($tm !== '' && $tm !== '-') {
                    $ts = strtotime($tm);
                    return $ts ? date('H:i', $ts) : '';
                }
                return '';

            case 'note':
                if (!empty($ctx['note_text'])) {
                    return (string)$ctx['note_text'];
                }
                $nItem = $ctx['note_item'] ?? null;
                if ($nItem) {
                    $leaf = $nItem['node'] ?? $nItem;
                    if (!empty($nItem['is_shift_grid']) && isset($ctx['calendar_shift']) && isset($nItem['shift_map'][$ctx['calendar_shift']])) {
                        $leaf = $nItem['shift_map'][$ctx['calendar_shift']];
                    }
                    $col = (string)($leaf['kolom_db'] ?? '');
                    if ($col !== '' && isset($row[$col])) {
                        $nv = trim((string)$row[$col]);
                        return ($nv !== '' && $nv !== '-') ? $nv : '';
                    }
                }
                return '';
        }

        return '';
    }

    /**
     * Petakan data transaksi `$alldata` ke grid kalender bulanan (1..31, atau 1..31 x Shift A/B/C).
     * Mengembalikan array bulan-bulan terurut, masing-masing berisi:
     *   - ym: '2026-12', year: 2026, month: 12, month_name: 'Desember'
     *   - days: [ 1 => [...], ..., 31 => [...] ]
     *   - notes: [ '05/12: ...', ... ]
     */
    public static function buildMonthlyData(
        array $alldata,
        array $itemsInfo,
        array $config,
        string $dateStart = '',
        string $dateEnd = '',
        bool $isExport = false
    ): array {
        $mode     = $config['template_mode'] ?? 'monthly_1x';
        $shifts   = $config['shifts'] ?? ['A', 'B', 'C'];
        $dayLang  = $config['day_lang'] ?? 'id';
        $items    = $itemsInfo['items'] ?? [];
        $noteItem = $itemsInfo['note_item'] ?? null;

        // 1. Kumpulkan daftar bulan unik dari $alldata
        $dataMonths = [];
        foreach ($alldata as $row) {
            $rawDate = trim((string)($row['created_at'] ?? ($row['date'] ?? '')));
            if ($rawDate === '' || $rawDate === '-') continue;
            $ts = strtotime($rawDate);
            if ($ts) {
                $ym = date('Y-m', $ts);
                $dataMonths[$ym] = true;
            }
        }
        ksort($dataMonths);
        $targetMonths = array_keys($dataMonths);

        // 2. Jika data kosong atau user memilih rentang tanggal spesifik, sertakan bulan dari dateStart/dateEnd
        if (empty($targetMonths)) {
            $tsStart = ($dateStart !== '') ? strtotime($dateStart) : false;
            $tsEnd   = ($dateEnd !== '') ? strtotime($dateEnd) : false;
            if ($tsStart && $tsEnd && $tsEnd >= $tsStart) {
                $curY = (int)date('Y', $tsStart);
                $curM = (int)date('n', $tsStart);
                $endYm = date('Y-m', $tsEnd);
                $guard = 0;
                while ($guard < 12) {
                    $ym = sprintf('%04d-%02d', $curY, $curM);
                    $targetMonths[] = $ym;
                    if ($ym >= $endYm) break;
                    $curM++;
                    if ($curM > 12) { $curM = 1; $curY++; }
                    $guard++;
                }
            } elseif ($tsStart) {
                $targetMonths[] = date('Y-m', $tsStart);
            } else {
                $targetMonths[] = date('Y-m');
            }
        }

        // Untuk mode monthly_1x dengan 2 bulan berdampingan, genapkan jumlah bulan ke kelipatan 2 (mis. 1 bulan -> tambah bulan berikutnya kosong agar pas 2 blok side-by-side ala FF-D2-006)
        if ($mode === 'monthly_1x' && !empty($config['two_months_side_by_side']) && (count($targetMonths) % 2 === 1)) {
            $lastYm = end($targetMonths);
            [$ly, $lm] = array_map('intval', explode('-', $lastYm));
            $nm = $lm + 1;
            $ny = $ly;
            if ($nm > 12) { $nm = 1; $ny++; }
            $targetMonths[] = sprintf('%04d-%02d', $ny, $nm);
        }

        // 3. Inisialisasi struktur tiap bulan (tanggal 1..31)
        $months = [];
        foreach ($targetMonths as $ym) {
            [$y, $m] = array_map('intval', explode('-', $ym));
            $days = [];
            for ($d = 1; $d <= 31; $d++) {
                $validDate = checkdate($m, $d, $y);
                if ($mode === 'monthly_shift') {
                    $shiftSlots = [];
                    foreach ($shifts as $sh) {
                        $shiftSlots[$sh] = [
                            'row'        => null,
                            'cells'      => [],
                            'note_text'  => '',
                            'has_data'   => false,
                        ];
                    }
                    $days[$d] = [
                        'day'        => $d,
                        'valid_date' => $validDate,
                        'day_label'  => $validDate ? self::getDayLabel($y, $m, $d, $dayLang) : '',
                        'shifts'     => $shiftSlots,
                    ];
                } else {
                    $days[$d] = [
                        'day'        => $d,
                        'valid_date' => $validDate,
                        'day_label'  => $validDate ? self::getDayLabel($y, $m, $d, $dayLang) : '',
                        'row'        => null,
                        'cells'      => [],
                        'note_text'  => '',
                        'has_data'   => false,
                    ];
                }
            }

            $months[$ym] = [
                'ym'         => $ym,
                'year'       => $y,
                'month'      => $m,
                'month_name' => self::getMonthName($m, $dayLang),
                'days'       => $days,
                'notes'      => [],
            ];
        }

        // 4. Petakan setiap baris $alldata ke slot kalender
        foreach ($alldata as $row) {
            $rawDate = trim((string)($row['created_at'] ?? ($row['date'] ?? '')));
            if ($rawDate === '' || $rawDate === '-') continue;
            $ts = strtotime($rawDate);
            if (!$ts) continue;

            $ym = date('Y-m', $ts);
            $d  = (int)date('j', $ts);
            if (!isset($months[$ym]['days'][$d])) continue;

            if ($mode === 'monthly_shift') {
                if (!empty($itemsInfo['has_shift_grid'])) {
                    // Legacy 3-shift dalam 1 baris DB (contoh: fl18-s-csa)
                    foreach ($shifts as $sh) {
                        $cells      = [];
                        $anyFilled  = false;
                        foreach ($items as $item) {
                            $leaf = (!empty($item['is_shift_grid']) && isset($item['shift_map'][$sh]))
                                ? $item['shift_map'][$sh]
                                : ($item['node'] ?? $item);
                            $fmt = self::formatCellValue($row, $leaf, $isExport);
                            if ($fmt['text'] !== '') $anyFilled = true;
                            $cells[] = $fmt;
                        }

                        $noteStr = '';
                        if ($noteItem) {
                            $nLeaf = (!empty($noteItem['is_shift_grid']) && isset($noteItem['shift_map'][$sh]))
                                ? $noteItem['shift_map'][$sh]
                                : ($noteItem['node'] ?? $noteItem);
                            $nFmt = self::formatCellValue($row, $nLeaf, $isExport);
                            $noteStr = $nFmt['text'];
                            if ($noteStr !== '') $anyFilled = true;
                        }

                        if ($anyFilled) {
                            $months[$ym]['days'][$d]['shifts'][$sh] = [
                                'row'       => $row,
                                'cells'     => $cells,
                                'note_text' => $noteStr,
                                'has_data'  => true,
                            ];
                            if ($noteStr !== '') {
                                $months[$ym]['notes'][] = sprintf('%02d/%02d (%s): %s', $d, $months[$ym]['month'], $sh, $noteStr);
                            }
                        }
                    }
                } else {
                    // Input normal: 1 baris DB per shift
                    $sh = self::normalizeShift($row['shift'] ?? 'A');
                    if (!isset($months[$ym]['days'][$d]['shifts'][$sh])) {
                        $sh = $shifts[0] ?? 'A';
                    }
                    $cells = [];
                    foreach ($items as $item) {
                        $leaf    = $item['node'] ?? $item;
                        $cells[] = self::formatCellValue($row, $leaf, $isExport);
                    }
                    $noteStr = '';
                    if ($noteItem) {
                        $nFmt    = self::formatCellValue($row, $noteItem['node'] ?? $noteItem, $isExport);
                        $noteStr = $nFmt['text'];
                    }

                    $months[$ym]['days'][$d]['shifts'][$sh] = [
                        'row'       => $row,
                        'cells'     => $cells,
                        'note_text' => $noteStr,
                        'has_data'  => true,
                    ];
                    if ($noteStr !== '') {
                        $months[$ym]['notes'][] = sprintf('%02d/%02d (%s): %s', $d, $months[$ym]['month'], $sh, $noteStr);
                    }
                }
            } else {
                // monthly_1x: 1 baris per tanggal
                $cells = [];
                foreach ($items as $item) {
                    $leaf    = $item['node'] ?? $item;
                    $cells[] = self::formatCellValue($row, $leaf, $isExport);
                }
                $noteStr = '';
                if ($noteItem) {
                    $nFmt    = self::formatCellValue($row, $noteItem['node'] ?? $noteItem, $isExport);
                    $noteStr = $nFmt['text'];
                }

                $months[$ym]['days'][$d]['row']       = $row;
                $months[$ym]['days'][$d]['cells']     = $cells;
                $months[$ym]['days'][$d]['note_text'] = $noteStr;
                $months[$ym]['days'][$d]['has_data']  = true;

                if ($noteStr !== '') {
                    $months[$ym]['notes'][] = sprintf('%02d/%02d: %s', $d, $months[$ym]['month'], $noteStr);
                }
            }
        }

        return array_values($months);
    }

    /**
     * Susun daftar baris legenda "Contents :" / "Start up check item :"
     * otomatis dari parameter Form Builder (plus fallback catatan_sop jika nama parameter masih huruf tunggal).
     */
    public static function buildContentsLegend(array $itemsInfo, array $revision, array $config): array
    {
        $items    = $itemsInfo['items'] ?? [];
        $allShort = !empty($itemsInfo['all_short_code_only']);
        $sopRaw   = trim((string)($revision['catatan_sop'] ?? ''));

        $entries = [];
        if (!$allShort) {
            foreach ($items as $item) {
                $entries[] = [
                    'code'     => $item['letter'],
                    'symbol'   => $item['code'],
                    'title'    => $item['full_label'],
                    'standard' => $item['standard_text'],
                ];
            }
        } elseif ($sopRaw !== '') {
            // Jika parameter lama masih bernama "A", "B", "C", "D" saja, coba pecah baris "A. ... / Standard : ..." dari catatan_sop
            $parsedFromSop = [];
            $sopLines      = preg_split('/\r\n|\r|\n/', $sopRaw);
            $curEnt        = null;
            foreach ($sopLines as $sLine) {
                $tLine = trim($sLine);
                if ($tLine === '') continue;
                if (preg_match('/^([A-Z])[\.\:\)]\s*(.+)$/', $tLine, $mItem)) {
                    if ($curEnt !== null) $parsedFromSop[] = $curEnt;
                    $curEnt = [
                        'code'     => $mItem[1],
                        'symbol'   => $mItem[1],
                        'title'    => trim($mItem[2]),
                        'standard' => '',
                    ];
                } elseif ($curEnt !== null && preg_match('/^Standar[dt]?\s*:\s*(.+)$/i', $tLine, $mStd)) {
                    $curEnt['standard'] = trim($curEnt['standard'] !== '' ? ($curEnt['standard'] . ' ' . $mStd[1]) : $mStd[1]);
                } elseif ($curEnt !== null && !preg_match('/^(Note|Catatan|Start\s+up\s+check\s+item|Contents)\s*:/i', $tLine)) {
                    if ($curEnt['standard'] !== '') {
                        $curEnt['standard'] .= ' ' . $tLine;
                    } else {
                        $curEnt['title'] .= ' ' . $tLine;
                    }
                }
            }
            if ($curEnt !== null) $parsedFromSop[] = $curEnt;

            if (!empty($parsedFromSop)) {
                $entries = $parsedFromSop;
            } else {
                $entries[] = [
                    'code'     => '',
                    'symbol'   => '',
                    'title'    => $sopRaw,
                    'standard' => '',
                    'is_raw'   => true,
                ];
            }
        } else {
            foreach ($items as $item) {
                $entries[] = [
                    'code'     => $item['letter'],
                    'symbol'   => $item['code'],
                    'title'    => $item['full_label'],
                    'standard' => $item['standard_text'],
                ];
            }
        }

        // Susun footer keterangan simbol (@, *, #) standar pabrik
        $symbolNotes = [];
        $hasAt   = false;
        $hasStar = false;
        foreach ($items as $it) {
            if (str_contains((string)$it['code'], '@')) $hasAt = true;
            if (str_contains((string)$it['code'], '*')) $hasStar = true;
        }
        if ($hasAt) {
            $symbolNotes[] = '- @ Tulis hasil pemeriksaan sesuai dengan angka yang ditunjukkan pada masing-masing alat ukur.';
        }
        if ($hasStar || !$hasAt) {
            $symbolNotes[] = '- * Beri tanda (✓) jika OK/Good atau sudah dilakukan dan beri tanda (✗) jika No Good pada hasil start up check.';
        }
        $symbolNotes[] = '- Isi bagian Note (catatan) apabila melakukan penggantian part, melakukan adjustment atau kondisi tidak sesuai dengan standard.';

        return [
            'title'        => $config['contents_title'] ?? 'Contents :',
            'entries'      => $entries,
            'sop_extra'    => (!$allShort && $sopRaw !== '') ? $sopRaw : '',
            'symbol_notes' => $symbolNotes,
        ];
    }
}
