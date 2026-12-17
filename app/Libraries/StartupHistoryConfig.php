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
        'vertical_standard',
        'vertical_full',
        'vertical_compact',
        'vertical_custom',
        'monthly_1x',
        'monthly_shift',
        'horizontal_custom',
        'prod_start_finish',
        'prod_compact_qc',
        'fg_standard_checked',
        'fg_compact',
    ];

    public const VERTICAL_HEADER_CATALOG = [
        'date'        => 'Date (Tanggal)',
        'day'         => 'Day (Nama Hari)',
        'shift_group' => 'Shift/Group',
        'machno'      => 'Mch. No.',
        'model'       => 'Model',
        'lotno'       => 'Lot No.',
    ];

    public const VERTICAL_FOOTER_CATALOG = [
        'operator' => 'Operator',
        'checked'  => 'Checked',
        'status'   => 'Status Approval',
        'time'     => 'Time',
        'note'     => 'Note #',
    ];

    public const LEFT_COL_CATALOG = [
        'no'                 => 'No.',
        'operator'           => 'Operator',
        'shift_group'        => 'Shift/Group',
        'operator_finish'    => 'Operator Finish',
        'shift_group_finish' => 'Shift/Group Finish',
        'machno'             => 'Mch. No.',
        'model'              => 'Model',
        'lotno'              => 'Lot No.',
        'date'               => 'Date',
        'day'                => 'Day',
        'shift'              => 'Shift',
        'time_in_out'        => 'Time (IN / OUT)',
        'status'             => 'Status Approval',
    ];

    public const RIGHT_COL_CATALOG = [
        'operator'        => 'Operator',
        'operator_finish' => 'Operator Finish',
        'checked'         => 'Checked',
        'status'          => 'Status Approval',
        'time'            => 'Time',
        'note'            => 'Note',
    ];

    public const KOP_VALID_PRESETS = [
        'standard',
        'record_sheet',
        'compact_center',
        'custom',
    ];

    public const KOP_VALID_SOURCES = [
        'machno',
        'device',
        'process_name',
        'static',
        'param_col',
    ];

    public const KOP_VALID_POSITIONS = [
        'left_bottom',
        'center_bottom',
        'right_info',
    ];

    public const MULTI_MACHINE_MODES = [
        'auto',
        'split_sheet',
        'fallback_col',
    ];

    public const MULTI_PAGE_EXCEL_MODES = [
        'same_sheet',
        'separate_sheet',
    ];

    public const LINKED_DOC_TYPES = [
        'production',
        'foregoing',
        'startup',
    ];

    public const DEFAULT_COMPANY_LINES = "PT. FOXCONN TECHNOLOGIES INDONESIA\nProduction Engineering Department\nProcess Engineering Section";

    private static ?array $empNameCache = null;

    /**
     * Kelompokkan kategori form menjadi 3 keluarga utama: 'startup', 'production', atau 'foregoing'.
     */
    public static function getCategoryGroup(string $kategoriForm = ''): string
    {
        $k = strtolower(trim($kategoriForm));
        if ($k === 'production') {
            return 'production';
        }
        if ($k === 'foregoing') {
            return 'foregoing';
        }
        return 'startup';
    }

    /**
     * Daftar template_mode yang sah untuk setiap kategori form.
     */
    public static function getValidModesForCategory(string $kategoriForm = ''): array
    {
        $grp = self::getCategoryGroup($kategoriForm);
        if ($grp === 'production') {
            return ['default', 'prod_start_finish', 'prod_compact_qc', 'horizontal_custom'];
        }
        if ($grp === 'foregoing') {
            return ['default', 'fg_standard_checked', 'fg_compact', 'horizontal_custom'];
        }
        return [
            'default',
            'vertical_standard',
            'vertical_full',
            'vertical_compact',
            'vertical_custom',
            'monthly_1x',
            'monthly_shift',
            'horizontal_custom',
        ];
    }

    public static function isVerticalStartupMode(string $mode): bool
    {
        return in_array(strtolower(trim($mode)), [
            'vertical_standard',
            'vertical_full',
            'vertical_compact',
            'vertical_custom',
        ], true);
    }

    public static function isHorizontalStartupMode(string $mode): bool
    {
        return in_array(strtolower(trim($mode)), [
            'monthly_1x',
            'monthly_shift',
            'horizontal_custom',
        ], true);
    }

    /**
     * Preset default untuk masing-masing mode template (sadar kategori: Startup, Production, Foregoing).
     */
    public static function getPreset(string $mode, string $kategoriForm = ''): array
    {
        $catGrp = self::getCategoryGroup($kategoriForm);

        switch ($mode) {
            case 'vertical_standard':
                return [
                    'template_mode'            => 'vertical_standard',
                    'left_cols'                => [],
                    'right_cols'               => [],
                    'vertical_header_rows'     => ['date'],
                    'vertical_footer_rows'     => ['operator', 'checked', 'note'],
                    'vertical_result_header'   => 'Hasil Start Up Check',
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

            case 'vertical_full':
                return [
                    'template_mode'            => 'vertical_full',
                    'left_cols'                => [],
                    'right_cols'               => [],
                    'vertical_header_rows'     => ['date', 'day'],
                    'vertical_footer_rows'     => ['operator', 'checked', 'status', 'time', 'note'],
                    'vertical_result_header'   => 'Hasil Start Up Check',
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

            case 'vertical_compact':
                return [
                    'template_mode'            => 'vertical_compact',
                    'left_cols'                => [],
                    'right_cols'               => [],
                    'vertical_header_rows'     => ['date'],
                    'vertical_footer_rows'     => ['operator', 'note'],
                    'vertical_result_header'   => 'Hasil Start Up Check',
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

            case 'vertical_custom':
                return [
                    'template_mode'            => 'vertical_custom',
                    'left_cols'                => [],
                    'right_cols'               => [],
                    'vertical_header_rows'     => ['date', 'day'],
                    'vertical_footer_rows'     => ['operator', 'checked', 'note'],
                    'vertical_result_header'   => 'Hasil Start Up Check',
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

            case 'prod_start_finish':
                return [
                    'template_mode'            => 'prod_start_finish',
                    'left_cols'                => ['no', 'operator', 'shift_group', 'operator_finish', 'shift_group_finish', 'machno', 'model', 'lotno', 'date', 'time_in_out'],
                    'right_cols'               => ['checked'],
                    'use_letter_codes'         => false,
                    'show_contents_box'        => false,
                    'contents_title'           => 'Catatan :',
                    'contents_position'        => 'bottom',
                    'split_day'                => 16,
                    'two_months_side_by_side'  => false,
                    'shifts'                   => ['A', 'B', 'C'],
                    'day_lang'                 => 'id',
                    'check_item_header'        => 'Production Control Item',
                    'time_label'               => '',
                    'show_empty_calendar_days' => false,
                    'code_overrides'           => [],
                ];

            case 'prod_compact_qc':
                return [
                    'template_mode'            => 'prod_compact_qc',
                    'left_cols'                => ['no', 'date', 'shift_group', 'machno', 'model', 'lotno'],
                    'right_cols'               => ['operator', 'checked'],
                    'use_letter_codes'         => false,
                    'show_contents_box'        => false,
                    'contents_title'           => 'Catatan :',
                    'contents_position'        => 'bottom',
                    'split_day'                => 16,
                    'two_months_side_by_side'  => false,
                    'shifts'                   => ['A', 'B', 'C'],
                    'day_lang'                 => 'id',
                    'check_item_header'        => 'Inspection Item',
                    'time_label'               => '',
                    'show_empty_calendar_days' => false,
                    'code_overrides'           => [],
                ];

            case 'fg_standard_checked':
                return [
                    'template_mode'            => 'fg_standard_checked',
                    'left_cols'                => ['no', 'date', 'shift_group', 'machno', 'model', 'lotno'],
                    'right_cols'               => ['operator', 'checked'],
                    'use_letter_codes'         => false,
                    'show_contents_box'        => false,
                    'contents_title'           => 'Catatan :',
                    'contents_position'        => 'bottom',
                    'split_day'                => 16,
                    'two_months_side_by_side'  => false,
                    'shifts'                   => ['A', 'B', 'C'],
                    'day_lang'                 => 'id',
                    'check_item_header'        => 'Foregoing Check Item',
                    'time_label'               => '',
                    'show_empty_calendar_days' => false,
                    'code_overrides'           => [],
                ];

            case 'fg_compact':
                return [
                    'template_mode'            => 'fg_compact',
                    'left_cols'                => ['no', 'date', 'shift', 'model', 'lotno'],
                    'right_cols'               => ['operator', 'checked', 'note'],
                    'use_letter_codes'         => false,
                    'show_contents_box'        => false,
                    'contents_title'           => 'Catatan :',
                    'contents_position'        => 'bottom',
                    'split_day'                => 16,
                    'two_months_side_by_side'  => false,
                    'shifts'                   => ['A', 'B', 'C'],
                    'day_lang'                 => 'id',
                    'check_item_header'        => 'Foregoing Check Item',
                    'time_label'               => '',
                    'show_empty_calendar_days' => false,
                    'code_overrides'           => [],
                ];

            case 'horizontal_custom':
                if ($catGrp === 'production') {
                    return [
                        'template_mode'            => 'horizontal_custom',
                        'left_cols'                => ['no', 'operator', 'shift_group', 'machno', 'model', 'lotno', 'date', 'time_in_out'],
                        'right_cols'               => ['checked'],
                        'use_letter_codes'         => false,
                        'show_contents_box'        => false,
                        'contents_title'           => 'Catatan :',
                        'contents_position'        => 'bottom',
                        'split_day'                => 16,
                        'two_months_side_by_side'  => false,
                        'shifts'                   => ['A', 'B', 'C'],
                        'day_lang'                 => 'id',
                        'check_item_header'        => 'Production Control Item',
                        'time_label'               => '',
                        'show_empty_calendar_days' => false,
                        'code_overrides'           => [],
                    ];
                }
                if ($catGrp === 'foregoing') {
                    return [
                        'template_mode'            => 'horizontal_custom',
                        'left_cols'                => ['no', 'machno', 'model', 'lotno', 'operator', 'shift_group', 'date'],
                        'right_cols'               => ['checked'],
                        'use_letter_codes'         => false,
                        'show_contents_box'        => false,
                        'contents_title'           => 'Catatan :',
                        'contents_position'        => 'bottom',
                        'split_day'                => 16,
                        'two_months_side_by_side'  => false,
                        'shifts'                   => ['A', 'B', 'C'],
                        'day_lang'                 => 'id',
                        'check_item_header'        => 'Foregoing Check Item',
                        'time_label'               => '',
                        'show_empty_calendar_days' => false,
                        'code_overrides'           => [],
                    ];
                }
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
                if ($catGrp === 'production') {
                    return [
                        'template_mode'            => 'default',
                        'left_cols'                => ['no', 'operator', 'shift_group', 'machno', 'model', 'lotno', 'date', 'time_in_out'],
                        'right_cols'               => [],
                        'use_letter_codes'         => false,
                        'show_contents_box'        => false,
                        'contents_title'           => 'Catatan :',
                        'contents_position'        => 'bottom',
                        'split_day'                => 16,
                        'two_months_side_by_side'  => false,
                        'shifts'                   => ['A', 'B', 'C'],
                        'day_lang'                 => 'id',
                        'check_item_header'        => 'Production Control Item',
                        'time_label'               => '',
                        'show_empty_calendar_days' => false,
                        'code_overrides'           => [],
                    ];
                }
                if ($catGrp === 'foregoing') {
                    return [
                        'template_mode'            => 'default',
                        'left_cols'                => ['no', 'machno', 'model', 'lotno', 'operator', 'shift_group', 'date'],
                        'right_cols'               => [],
                        'use_letter_codes'         => false,
                        'show_contents_box'        => false,
                        'contents_title'           => 'Catatan :',
                        'contents_position'        => 'bottom',
                        'split_day'                => 16,
                        'two_months_side_by_side'  => false,
                        'shifts'                   => ['A', 'B', 'C'],
                        'day_lang'                 => 'id',
                        'check_item_header'        => 'Foregoing Check Item',
                        'time_label'               => '',
                        'show_empty_calendar_days' => false,
                        'code_overrides'           => [],
                    ];
                }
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
     * Normalisasi input konfigurasi (array atau JSON string) menjadi struktur valid & lengkap sesuai kategori.
     */
    public static function normalize($rawConfig, string $kategoriForm = ''): array
    {
        if (is_string($rawConfig) && trim($rawConfig) !== '') {
            $decoded = json_decode($rawConfig, true);
            $rawConfig = is_array($decoded) ? $decoded : [];
        } elseif (!is_array($rawConfig)) {
            $rawConfig = [];
        }

        $mode = strtolower(trim((string)($rawConfig['template_mode'] ?? 'default')));
        $allowedModes = ($kategoriForm !== '')
            ? self::getValidModesForCategory($kategoriForm)
            : self::VALID_MODES;
        if (!in_array($mode, $allowedModes, true)) {
            $mode = 'default';
        }

        $preset = self::getPreset($mode, $kategoriForm);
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

        // Sanitasi baris header & footer khusus Startup Menurun (Vertikal)
        $presetVHeader = $preset['vertical_header_rows'] ?? ['date'];
        $vHeaderRows   = [];
        if (isset($rawConfig['vertical_header_rows']) && is_array($rawConfig['vertical_header_rows'])) {
            foreach ($rawConfig['vertical_header_rows'] as $vh) {
                $vhKey = strtolower(trim((string)$vh));
                if (isset(self::VERTICAL_HEADER_CATALOG[$vhKey]) && !in_array($vhKey, $vHeaderRows, true)) {
                    $vHeaderRows[] = $vhKey;
                }
            }
        } else {
            $vHeaderRows = $presetVHeader;
        }
        if (!in_array('date', $vHeaderRows, true)) {
            array_unshift($vHeaderRows, 'date');
        }
        $cfg['vertical_header_rows'] = $vHeaderRows;

        $presetVFooter = $preset['vertical_footer_rows'] ?? ['operator', 'checked', 'note'];
        $vFooterRows   = [];
        if (isset($rawConfig['vertical_footer_rows']) && is_array($rawConfig['vertical_footer_rows'])) {
            foreach ($rawConfig['vertical_footer_rows'] as $vf) {
                $vfKey = strtolower(trim((string)$vf));
                if (isset(self::VERTICAL_FOOTER_CATALOG[$vfKey]) && !in_array($vfKey, $vFooterRows, true)) {
                    $vFooterRows[] = $vfKey;
                }
            }
        } else {
            $vFooterRows = $presetVFooter;
        }
        // Pastikan 'note' selalu berada di urutan terakhir agar Excel/PDF validEndRow tidak terpotong
        if (in_array('note', $vFooterRows, true)) {
            $vFooterRows = array_values(array_filter($vFooterRows, static fn($k) => $k !== 'note'));
            $vFooterRows[] = 'note';
        }
        $cfg['vertical_footer_rows']   = $vFooterRows;
        $cfg['vertical_result_header'] = trim((string)($cfg['vertical_result_header'] ?? '')) ?: 'Hasil Start Up Check';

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

        // Sanitasi konfigurasi Kop Surat Custom (kop_config) & perilaku multi-mesin
        $cfg['kop_config'] = self::normalizeKopConfig($rawConfig['kop_config'] ?? null);
        $mmMode = strtolower(trim((string)($rawConfig['multi_machine_mode'] ?? 'auto')));
        $cfg['multi_machine_mode'] = in_array($mmMode, self::MULTI_MACHINE_MODES, true) ? $mmMode : 'auto';

        // Sanitasi konfigurasi Multi-Halaman Checksheet (multi_page_config)
        $cfg['multi_page_config'] = self::normalizeMultiPageConfig($rawConfig['multi_page_config'] ?? null);

        return $cfg;
    }

    /**
     * Resolve konfigurasi aktif dari baris form_revisions + kategori_form.
     */
    public static function resolve(?array $revision, string $kategoriForm = ''): array
    {
        $effKat = trim($kategoriForm) !== '' ? $kategoriForm : (string)($revision['kategori_form'] ?? '');
        $raw    = $revision['history_config'] ?? null;
        if (empty($raw)) {
            return self::getPreset('default', $effKat);
        }
        return self::normalize($raw, $effKat);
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
     * Cek apakah revisi Startup menggunakan template khusus Startup (monthly_1x, monthly_shift, atau horizontal_custom).
     */
    public static function isStartupCustomTemplate(?array $revision, string $kategoriForm = ''): bool
    {
        $effKat = trim($kategoriForm) !== '' ? $kategoriForm : (string)($revision['kategori_form'] ?? '');
        if (self::getCategoryGroup($effKat) !== 'startup') {
            return false;
        }
        $cfg = self::resolve($revision, $effKat);
        return in_array($cfg['template_mode'] ?? 'default', ['monthly_1x', 'monthly_shift', 'horizontal_custom'], true);
    }

    /**
     * Cek apakah revisi Production atau Foregoing menggunakan pengaturan kolom sistem custom (non-default).
     */
    public static function isCustomMetaTable(?array $revision, string $kategoriForm = ''): bool
    {
        $effKat = trim($kategoriForm) !== '' ? $kategoriForm : (string)($revision['kategori_form'] ?? '');
        if (!in_array(self::getCategoryGroup($effKat), ['production', 'foregoing'], true)) {
            return false;
        }
        $cfg = self::resolve($revision, $effKat);
        return ($cfg['template_mode'] ?? 'default') !== 'default';
    }

    /**
     * Cek apakah revisi menggunakan mode kalender bulanan (monthly_1x atau monthly_shift).
     */
    public static function isMonthlyTemplate(?array $revision, string $kategoriForm = ''): bool
    {
        $effKat = trim($kategoriForm) !== '' ? $kategoriForm : (string)($revision['kategori_form'] ?? '');
        if (self::getCategoryGroup($effKat) !== 'startup') {
            return false;
        }
        $cfg = self::resolve($revision, $effKat);
        return in_array($cfg['template_mode'] ?? 'default', ['monthly_1x', 'monthly_shift'], true);
    }

    public static function getColLabel(string $colKey, array $ctx = []): string
    {
        $catGrp = isset($ctx['category']) ? self::getCategoryGroup((string)$ctx['category']) : 'startup';
        if ($colKey === 'operator' && !empty($ctx['has_operator_finish'])) {
            return 'Operator Start';
        }
        if ($colKey === 'date' && in_array($catGrp, ['production', 'foregoing'], true)) {
            return 'Date (dd/mm/yyyy)';
        }
        if ($colKey === 'time_in_out') {
            return 'Time';
        }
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

        $emptyFallback = !empty($ctx['empty_dash']) ? '-' : '';

        if (!$row) {
            return $emptyFallback;
        }

        switch ($colKey) {
            case 'shift_group':
                $sh = trim((string)($row['shift'] ?? ''));
                $gr = trim((string)($row['group'] ?? ''));
                if ($sh === '-' ) $sh = '';
                if ($gr === '-' ) $gr = '';
                if ($sh !== '' && $gr !== '') return $sh . ' / ' . $gr;
                return $sh !== '' ? $sh : ($gr !== '' ? $gr : '-');

            case 'operator_finish':
                $op2Raw = '';
                foreach (['empid2', 'name2'] as $k2) {
                    $cand2 = trim((string)($row[$k2] ?? ''));
                    if ($cand2 !== '' && $cand2 !== '-') {
                        $op2Raw = $cand2;
                        break;
                    }
                }
                if ($op2Raw === '') {
                    return $emptyFallback !== '' ? $emptyFallback : '-';
                }
                $res2 = self::resolveEmpId($op2Raw);
                return $res2 !== '' ? $res2 : ($emptyFallback !== '' ? $emptyFallback : '-');

            case 'shift_group_finish':
                $op2Chk = trim((string)($row['empid2'] ?? ($row['name2'] ?? '')));
                $hasOp2 = ($op2Chk !== '' && $op2Chk !== '-');
                if (!$hasOp2) {
                    return $emptyFallback !== '' ? $emptyFallback : '-';
                }
                $sh2 = trim((string)($row['shift2'] ?? ''));
                $gr2 = trim((string)($row['group2'] ?? ''));
                if ($sh2 === '-') $sh2 = '';
                if ($gr2 === '-') $gr2 = '';
                if ($sh2 === '1') $sh2 = 'A';
                elseif ($sh2 === '2') $sh2 = 'B';
                elseif ($sh2 === '3') $sh2 = 'C';
                if ($sh2 !== '' && $gr2 !== '') return $sh2 . ' / ' . $gr2;
                return $sh2 !== '' ? $sh2 : ($gr2 !== '' ? $gr2 : '-');

            case 'time_in':
                $tIn = trim((string)($row['par008'] ?? ''));
                if ($tIn !== '' && $tIn !== '-') {
                    $tsIn = strtotime($tIn);
                    return $tsIn ? date('H:i', $tsIn) : $tIn;
                }
                return $emptyFallback !== '' ? $emptyFallback : '-';

            case 'time_out':
                $op2Chk = trim((string)($row['empid2'] ?? ($row['name2'] ?? '')));
                $hasOp2 = ($op2Chk !== '' && $op2Chk !== '-');
                $tOut   = trim((string)($row['par009'] ?? ''));
                if ($tOut !== '' && $tOut !== '-' && ($hasOp2 || ($tOut !== '07:00' && $tOut !== '07:00:00'))) {
                    $tsOut = strtotime($tOut);
                    return $tsOut ? date('H:i', $tsOut) : $tOut;
                }
                return $emptyFallback !== '' ? $emptyFallback : '-';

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
                $resolvedOp = self::resolveEmpId($rawOp);
                return $resolvedOp !== '' ? $resolvedOp : $emptyFallback;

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
                return $emptyFallback;

            case 'status':
                $st = trim((string)($row['status'] ?? ''));
                return ($st !== '' && $st !== '-') ? $st : $emptyFallback;

            case 'time':
                $tm = trim((string)($row['updated_at'] ?? ($row['created_at'] ?? '')));
                if ($tm !== '' && $tm !== '-') {
                    $ts = strtotime($tm);
                    return $ts ? date('H:i', $ts) : $emptyFallback;
                }
                return $emptyFallback;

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
                        return ($nv !== '' && $nv !== '-') ? $nv : $emptyFallback;
                    }
                }
                foreach (['note', 'catatan', 'remark'] as $nk) {
                    $nvDirect = trim((string)($row[$nk] ?? ''));
                    if ($nvDirect !== '' && $nvDirect !== '-') {
                        return $nvDirect;
                    }
                }
                return $emptyFallback;
        }

        return $emptyFallback;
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

    // =========================================================================
    // KONFIGURASI KOP SURAT CUSTOM & MULTI-MESIN (AUTO-SPLIT / AUTO-FALLBACK)
    // =========================================================================

    /**
     * Preset default untuk masing-masing gaya Kop Surat.
     */
    public static function getKopPreset(string $presetKey = 'standard'): array
    {
        $p = strtolower(trim($presetKey));
        switch ($p) {
            case 'record_sheet':
                return [
                    'preset'                => 'record_sheet',
                    'custom_title'          => '',
                    'show_product_subtitle' => false,
                    'company_lines'         => '',
                    'meta_fields'           => [
                        ['label' => 'Product', 'source' => 'device', 'value' => '', 'position' => 'left_bottom'],
                        ['label' => 'Process', 'source' => 'static', 'value' => '', 'position' => 'left_bottom'],
                        ['label' => 'Equipment No', 'source' => 'machno', 'value' => '', 'position' => 'center_bottom'],
                    ],
                ];

            case 'compact_center':
                return [
                    'preset'                => 'compact_center',
                    'custom_title'          => '',
                    'show_product_subtitle' => false,
                    'company_lines'         => '',
                    'meta_fields'           => [
                        ['label' => 'Machine No', 'source' => 'machno', 'value' => '', 'position' => 'left_bottom'],
                        ['label' => 'Product', 'source' => 'device', 'value' => '', 'position' => 'center_bottom'],
                        ['label' => 'Process', 'source' => 'process_name', 'value' => '', 'position' => 'center_bottom'],
                    ],
                ];

            case 'custom':
                return [
                    'preset'                => 'custom',
                    'custom_title'          => '',
                    'show_product_subtitle' => true,
                    'company_lines'         => '',
                    'meta_fields'           => [
                        ['label' => 'MACHINE No', 'source' => 'machno', 'value' => '', 'position' => 'left_bottom'],
                    ],
                ];

            default:
                return [
                    'preset'                => 'standard',
                    'custom_title'          => '',
                    'show_product_subtitle' => true,
                    'company_lines'         => '',
                    'meta_fields'           => [
                        ['label' => 'MACHINE No', 'source' => 'machno', 'value' => '', 'position' => 'left_bottom'],
                    ],
                ];
        }
    }

    /**
     * Normalisasi struktur kop_config agar aman dan konsisten.
     */
    public static function normalizeKopConfig($rawKop): array
    {
        if (is_string($rawKop) && trim($rawKop) !== '') {
            $dec = json_decode($rawKop, true);
            $rawKop = is_array($dec) ? $dec : [];
        } elseif (!is_array($rawKop)) {
            $rawKop = [];
        }

        $preset = strtolower(trim((string)($rawKop['preset'] ?? 'standard')));
        if (!in_array($preset, self::KOP_VALID_PRESETS, true)) {
            $preset = 'standard';
        }
        $def = self::getKopPreset($preset);

        $customTitle = trim((string)($rawKop['custom_title'] ?? $def['custom_title']));
        if (mb_strlen($customTitle) > 200) {
            $customTitle = mb_substr($customTitle, 0, 200);
        }

        $showSub = array_key_exists('show_product_subtitle', $rawKop)
            ? !empty($rawKop['show_product_subtitle'])
            : (bool)$def['show_product_subtitle'];

        $companyLines = str_replace(["\r\n", "\r"], "\n", (string)($rawKop['company_lines'] ?? $def['company_lines']));
        $companyLines = trim($companyLines);
        if (mb_strlen($companyLines) > 500) {
            $companyLines = mb_substr($companyLines, 0, 500);
        }

        $metaFields = [];
        if (array_key_exists('meta_fields', $rawKop) && is_array($rawKop['meta_fields'])) {
            foreach ($rawKop['meta_fields'] as $mf) {
                if (!is_array($mf)) continue;
                $label = trim((string)($mf['label'] ?? ''));
                $source = strtolower(trim((string)($mf['source'] ?? 'static')));
                if (!in_array($source, self::KOP_VALID_SOURCES, true)) {
                    $source = 'static';
                }
                $val = trim((string)($mf['value'] ?? ''));
                $pos = strtolower(trim((string)($mf['position'] ?? 'left_bottom')));
                if (!in_array($pos, self::KOP_VALID_POSITIONS, true)) {
                    $pos = 'left_bottom';
                }
                if ($label === '' && $val === '' && $source === 'static') {
                    continue;
                }
                $metaFields[] = [
                    'label'    => mb_substr($label, 0, 80),
                    'source'   => $source,
                    'value'    => mb_substr($val, 0, 120),
                    'position' => $pos,
                ];
                if (count($metaFields) >= 12) {
                    break;
                }
            }
        } else {
            $metaFields = $def['meta_fields'];
        }

        return [
            'preset'                => $preset,
            'custom_title'          => $customTitle,
            'show_product_subtitle' => $showSub,
            'company_lines'         => $companyLines,
            'meta_fields'           => $metaFields,
        ];
    }

    /**
     * Cek apakah kop_config berbeda dari bawaan Standar FTI.
     */
    public static function hasCustomKop(array $cfg): bool
    {
        $kop = self::normalizeKopConfig($cfg['kop_config'] ?? null);
        $def = self::getKopPreset('standard');

        if ($kop['preset'] !== 'standard') return true;
        if ($kop['custom_title'] !== '') return true;
        if ($kop['show_product_subtitle'] !== true) return true;
        if ($kop['company_lines'] !== '') return true;
        if (count($kop['meta_fields']) !== count($def['meta_fields'])) return true;

        $f0 = $kop['meta_fields'][0] ?? null;
        $d0 = $def['meta_fields'][0] ?? null;
        if (!$f0 || !$d0) return true;
        if (
            $f0['label'] !== $d0['label'] ||
            $f0['source'] !== $d0['source'] ||
            $f0['value'] !== $d0['value'] ||
            $f0['position'] !== $d0['position']
        ) {
            return true;
        }
        return false;
    }

    /**
     * Cek apakah history_config punya setelan non-default (template, stacked, kop custom, multi-machine, multi-page, atau legenda bawah).
     */
    public static function hasAnyNonDefaultConfig(array $cfg): bool
    {
        if (($cfg['template_mode'] ?? 'default') !== 'default') return true;
        if (!empty($cfg['stacked_tables'])) return true;
        if (self::hasCustomKop($cfg)) return true;
        if (($cfg['multi_machine_mode'] ?? 'auto') !== 'auto') return true;
        if (!empty($cfg['show_contents_box'])) return true;
        if (self::hasAnyMultiPageSetting($cfg)) return true;
        return false;
    }

    /**
     * Resolve seluruh teks siap-cetak untuk Kop Surat (dipakai bersama oleh ExcelGenerator, PdfGenerator, dan Web/Preview).
     */
    public static function resolveKopData(array $cfg, array $context): array
    {
        $kop        = self::normalizeKopConfig($cfg['kop_config'] ?? null);
        $isCustom   = self::hasCustomKop($cfg);
        $namaProduk = trim((string)($context['namaProduk'] ?? ''));
        $judulAuto  = trim((string)($context['judulProses'] ?? ''));
        $prosesInfo = is_array($context['prosesInfo'] ?? null) ? $context['prosesInfo'] : [];
        $rawProcNm  = trim((string)($prosesInfo['name'] ?? ($context['rawProcessName'] ?? '')));
        $machNo     = trim((string)($context['machNo'] ?? 'ALL MACHINES'));

        // 1. Judul dokumen utama (dukung override judul khusus per halaman multi-page)
        $pageTitleOverride = trim((string)($context['kopTitleOverride'] ?? ''));
        if ($pageTitleOverride !== '') {
            $title = $pageTitleOverride;
        } elseif ($kop['custom_title'] !== '') {
            $title = $kop['custom_title'];
        } elseif ($kop['preset'] === 'record_sheet' && $rawProcNm !== '') {
            $title = $rawProcNm;
        } else {
            $title = $judulAuto !== '' ? $judulAuto : ($rawProcNm !== '' ? $rawProcNm : strtoupper((string)($context['process'] ?? '')));
        }

        // 2. Subjudul produk di bawah judul
        $subtitle = (!empty($kop['show_product_subtitle']) && $namaProduk !== '')
            ? ('(' . $namaProduk . ')')
            : '';

        // 3. Field identitas dinamis sesuai lokasi
        $leftBottomLines   = [];
        $centerBottomLines = [];
        $rightExtraFields  = [];
        $hasDeviceInMeta   = false;
        $ctxRows           = is_array($context['alldata'] ?? null) ? $context['alldata'] : [];

        foreach ($kop['meta_fields'] as $mf) {
            $src = $mf['source'] ?? 'static';
            $lbl = trim((string)($mf['label'] ?? ''));
            $pos = $mf['position'] ?? 'left_bottom';

            if ($src === 'device' || stripos($lbl, 'product') !== false || stripos($lbl, 'device') !== false) {
                $hasDeviceInMeta = true;
            }

            if ($src === 'machno') {
                $val = ($machNo !== '') ? $machNo : '-';
            } elseif ($src === 'device') {
                $val = ($namaProduk !== '') ? $namaProduk : '-';
            } elseif ($src === 'process_name') {
                $val = ($rawProcNm !== '') ? $rawProcNm : ($judulAuto !== '' ? $judulAuto : '-');
            } elseif ($src === 'param_col') {
                $colKey = strtolower(trim((string)($mf['value'] ?? '')));
                $val    = self::extractKopParamValue($ctxRows, $colKey);
            } else {
                $val = trim((string)($mf['value'] ?? ''));
                if ($val === '') $val = '-';
            }

            $formatted = ($lbl !== '') ? ($lbl . ' : ' . $val) : $val;

            if ($pos === 'center_bottom') {
                $centerBottomLines[] = $formatted;
            } elseif ($pos === 'right_info') {
                $rightExtraFields[] = [
                    'label' => $lbl !== '' ? $lbl : 'Info',
                    'value' => $val,
                ];
            } else {
                $leftBottomLines[] = $formatted;
            }
        }

        // 4. Blok perusahaan kiri atas
        $baseComp = ($kop['company_lines'] !== '') ? $kop['company_lines'] : self::DEFAULT_COMPANY_LINES;
        if (!$isCustom || ($kop['preset'] === 'standard' && !$hasDeviceInMeta && $kop['company_lines'] === '')) {
            $companyText = ($namaProduk !== '') ? ($baseComp . "\n" . $namaProduk) : $baseComp;
        } else {
            $companyText = $baseComp;
        }

        return [
            'is_custom'           => $isCustom,
            'preset'              => $kop['preset'],
            'company_text'        => $companyText,
            'title'               => $title,
            'subtitle'            => $subtitle,
            'left_bottom_lines'   => $leftBottomLines,
            'center_bottom_lines' => $centerBottomLines,
            'right_extra_fields'  => $rightExtraFields,
            'multi_machine_mode'  => $cfg['multi_machine_mode'] ?? 'auto',
        ];
    }

    /**
     * Render pratinjau visual Kop Surat untuk tampilan Web History & Live Preview (di luar <table id="table1">).
     */
    public static function renderKopPreviewBannerHtml(array $cfg, array $context, bool $forceShow = false): string
    {
        $kopData = self::resolveKopData($cfg, $context);
        if (!$forceShow && !$kopData['is_custom']) {
            return '';
        }

        $docNoRaw    = trim((string)($context['noDok'] ?? '-'));
        $revisiRaw   = trim((string)($context['revisi'] ?? '00'));
        $revisiClean = ($revisiRaw !== '') ? str_pad($revisiRaw, 2, '0', STR_PAD_LEFT) : '00';
        $docNoClean  = $docNoRaw;
        $docParts    = explode('-', $docNoRaw);
        if (count($docParts) >= 4 && ctype_digit(end($docParts))) {
            array_pop($docParts);
            $docNoClean = implode('-', $docParts);
        }

        $compHtml = nl2br(htmlspecialchars($kopData['company_text'], ENT_QUOTES, 'UTF-8'));
        $titleHtml = '<div class="fw-bold text-uppercase" style="font-size:1rem; text-decoration:underline;">'
            . htmlspecialchars($kopData['title'], ENT_QUOTES, 'UTF-8') . '</div>';
        if ($kopData['subtitle'] !== '') {
            $titleHtml .= '<div class="small fw-semibold text-muted">'
                . htmlspecialchars($kopData['subtitle'], ENT_QUOTES, 'UTF-8') . '</div>';
        }

        $leftBotHtml = '';
        foreach ($kopData['left_bottom_lines'] as $ln) {
            $leftBotHtml .= '<div>' . htmlspecialchars($ln, ENT_QUOTES, 'UTF-8') . '</div>';
        }
        $centerBotHtml = '';
        foreach ($kopData['center_bottom_lines'] as $ln) {
            $centerBotHtml .= '<div>' . htmlspecialchars($ln, ENT_QUOTES, 'UTF-8') . '</div>';
        }
        $rightExtraHtml = '';
        foreach ($kopData['right_extra_fields'] as $rf) {
            $rightExtraHtml .= '<div><strong>' . htmlspecialchars($rf['label'], ENT_QUOTES, 'UTF-8') . ':</strong> '
                . htmlspecialchars($rf['value'], ENT_QUOTES, 'UTF-8') . '</div>';
        }

        $presetLabels = [
            'standard'       => 'Kop Standar FTI',
            'record_sheet'   => 'Kop Record Sheet (EG-LS)',
            'compact_center' => 'Kop Info Tengah',
            'custom'         => 'Kop Custom',
        ];
        $presetBadge = $presetLabels[$kopData['preset']] ?? 'Kop Custom';

        $pageNum  = (int)($context['pageNumber'] ?? 0);
        $pageTot  = (int)($context['pageTotal'] ?? 0);
        $pageHtml = ($pageTot > 1 && $pageNum >= 1)
            ? '    <div><strong>Halaman:</strong> ' . $pageNum . ' dari ' . $pageTot . '</div>'
            : '';

        return '<div class="kop-preview-banner border border-dark rounded bg-white mb-2 shadow-sm" style="font-size:0.82rem; overflow:hidden;">'
            . '<div class="row g-0">'
            . '  <div class="col-md-4 border-end border-dark d-flex flex-column justify-content-between">'
            . '    <div class="p-2 fw-bold" style="line-height:1.35;">' . $compHtml . '</div>'
            . ($leftBotHtml !== '' ? '    <div class="p-2 border-top border-dark fw-bold bg-light" style="line-height:1.35;">' . $leftBotHtml . '</div>' : '')
            . '  </div>'
            . '  <div class="col-md-5 border-end border-dark d-flex flex-column justify-content-between text-center">'
            . '    <div class="p-2 d-flex flex-column justify-content-center flex-grow-1">' . $titleHtml . '</div>'
            . ($centerBotHtml !== '' ? '    <div class="p-2 border-top border-dark fw-bold bg-light text-center" style="line-height:1.35;">' . $centerBotHtml . '</div>' : '')
            . '  </div>'
            . '  <div class="col-md-3 p-2 bg-white" style="line-height:1.45;">'
            . '    <div class="d-flex justify-content-between align-items-center mb-1"><span class="badge bg-info text-dark" style="font-size:0.68rem;">' . htmlspecialchars($presetBadge, ENT_QUOTES, 'UTF-8') . '</span></div>'
            . $pageHtml
            . '    <div><strong>Doc No:</strong> ' . htmlspecialchars($docNoClean, ENT_QUOTES, 'UTF-8') . '</div>'
            . '    <div><strong>Revisi:</strong> ' . htmlspecialchars($revisiClean, ENT_QUOTES, 'UTF-8') . '</div>'
            . $rightExtraHtml
            . '  </div>'
            . '</div>'
            . '</div>';
    }

    /**
     * Cek apakah kolom Mch. No. disembunyikan dari tabel pada konfigurasi aktif.
     */
    public static function isMachColHidden(array $cfg, string $kategoriForm): bool
    {
        $catGrp = self::getCategoryGroup($kategoriForm);
        $mode   = $cfg['template_mode'] ?? 'default';

        if ($catGrp === 'startup') {
            if (in_array($mode, ['monthly_1x', 'monthly_shift', 'horizontal_custom'], true)) {
                return !in_array('machno', $cfg['left_cols'] ?? [], true);
            }
            if (self::isVerticalStartupMode($mode)) {
                return !in_array('machno', $cfg['vertical_header_rows'] ?? [], true);
            }
            return false;
        }

        if ($mode === 'default') {
            return false;
        }
        return !in_array('machno', $cfg['left_cols'] ?? [], true);
    }

    /**
     * Ambil daftar unik nomor mesin non-kosong dari dataset transaksi.
     */
    public static function extractDistinctMachines(array $alldata): array
    {
        $seen = [];
        foreach ($alldata as $row) {
            if (!is_array($row)) continue;
            $m = strtoupper(trim((string)($row['machno'] ?? $row['machine_no'] ?? '')));
            if ($m === '' || $m === '-' || $m === 'NULL' || $m === 'ALL' || $m === 'ALL MACHINES') {
                continue;
            }
            if (!isset($seen[$m])) {
                $seen[$m] = true;
            }
        }
        return array_keys($seen);
    }

    /**
     * Kelompokkan baris data per nomor mesin untuk keperluan Auto-Split Export (Excel multi-sheet / PDF page-break).
     */
    public static function partitionRowsByMachine(
        array $alldata,
        array $cfg,
        string $kategoriForm,
        string $machFilter = ''
    ): array {
        $cleanFilter = strtoupper(trim($machFilter));
        $isSpecific  = ($cleanFilter !== '' && $cleanFilter !== 'NULL' && $cleanFilter !== 'ALL' && $cleanFilter !== 'ALL MACHINES');

        if ($isSpecific) {
            return [
                'should_split'   => false,
                'effective_mach' => $cleanFilter,
                'groups'         => [],
            ];
        }

        $mmMode     = $cfg['multi_machine_mode'] ?? 'auto';
        $machHidden = self::isMachColHidden($cfg, $kategoriForm);
        $hasKop     = self::hasCustomKop($cfg);

        $grouped = [];
        $distinctReal = [];
        foreach ($alldata as $row) {
            $m = strtoupper(trim((string)($row['machno'] ?? $row['machine_no'] ?? '')));
            if ($m === '' || $m === '-' || $m === 'NULL' || $m === 'ALL' || $m === 'ALL MACHINES') {
                $mKey = '-';
            } else {
                $mKey = $m;
                $distinctReal[$mKey] = true;
            }
            $grouped[$mKey][] = $row;
        }

        $realList = array_keys($distinctReal);

        // Jika di data sebenarnya hanya ada 1 mesin dan kop custom / kolom mesin disembunyikan / split aktif,
        // langsung isi Kop Surat dengan nomor mesin tersebut daripada "ALL MACHINES".
        if (count($realList) === 1 && ($machHidden || $hasKop || $mmMode === 'split_sheet')) {
            return [
                'should_split'   => false,
                'effective_mach' => $realList[0],
                'groups'         => [],
            ];
        }

        if (count($realList) >= 2) {
            $wantSplit = ($mmMode === 'split_sheet') || ($mmMode === 'auto' && $machHidden);
            if ($wantSplit) {
                $groups = [];
                foreach ($grouped as $mKey => $rows) {
                    $groups[] = [
                        'machno' => $mKey,
                        'rows'   => $rows,
                    ];
                }
                return [
                    'should_split'   => true,
                    'effective_mach' => null,
                    'groups'         => $groups,
                ];
            }
        }

        return [
            'should_split'   => false,
            'effective_mach' => null,
            'groups'         => [],
        ];
    }

    /**
     * Cek apakah kolom Mch. No. perlu diselipkan sementara (Auto-Fallback) agar baris antar-mesin tidak ambigu.
     */
    public static function shouldFallbackMachCol(
        array $cfg,
        string $kategoriForm,
        string $machNo,
        array $alldata,
        bool $isExport,
        bool $isSplitExport = false
    ): bool {
        if ($isSplitExport) return false;
        if (!self::isMachColHidden($cfg, $kategoriForm)) return false;

        $mUp = strtoupper(trim($machNo));
        $isAllFilter = ($mUp === '' || $mUp === 'ALL MACHINES' || $mUp === 'ALL' || $mUp === 'NULL');
        if (!$isAllFilter) return false;

        $distinct = self::extractDistinctMachines($alldata);
        $mmMode   = $cfg['multi_machine_mode'] ?? 'auto';

        if (!$isExport) {
            return count($distinct) >= 2;
        }
        return ($mmMode === 'fallback_col') && (count($distinct) >= 1);
    }

    /**
     * Sisipkan 'machno' secara rapi ke daftar left_cols (setelah 'no' atau di awal).
     */
    public static function injectMachColIntoList(array $leftCols): array
    {
        if (in_array('machno', $leftCols, true)) {
            return $leftCols;
        }
        $out = [];
        $inserted = false;
        foreach ($leftCols as $col) {
            $out[] = $col;
            if (!$inserted && $col === 'no') {
                $out[] = 'machno';
                $inserted = true;
            }
        }
        if (!$inserted) {
            array_unshift($out, 'machno');
        }
        return $out;
    }

    /**
     * Ambil nilai unik non-kosong dari kolom parameter (parXXX) milik data transaksi untuk ditampilkan di Kop Surat.
     */
    public static function extractKopParamValue(array $rows, string $colKey): string
    {
        if ($colKey === '' || empty($rows)) {
            return '-';
        }
        $seen = [];
        foreach ($rows as $r) {
            if (!is_array($r)) continue;
            $raw = $r[$colKey] ?? ($r[strtoupper($colKey)] ?? null);
            $val = trim((string)($raw ?? ''));
            if ($val === '' || $val === '-') continue;
            if (!isset($seen[$val])) {
                $seen[$val] = true;
            }
        }
        if (empty($seen)) {
            return '-';
        }
        $vals = array_keys($seen);
        if (count($vals) <= 3) {
            return implode(' / ', $vals);
        }
        return implode(' / ', array_slice($vals, 0, 3)) . ' ...';
    }

    /**
     * Ambil daftar kolom_db parameter (lowercase) yang diikat ke Kop Surat (source = 'param_col').
     */
    public static function getKopBoundParamCols(array $cfg): array
    {
        $kop  = self::normalizeKopConfig($cfg['kop_config'] ?? null);
        $cols = [];
        foreach (($kop['meta_fields'] ?? []) as $mf) {
            if (($mf['source'] ?? '') === 'param_col') {
                $c = strtolower(trim((string)($mf['value'] ?? '')));
                if ($c !== '' && !in_array($c, $cols, true)) {
                    $cols[] = $c;
                }
            }
        }
        return $cols;
    }

    /**
     * Saring keluar node parameter yang dipindahkan ke Kop Surat dari tree tabel History/Export
     * (tanpa menghapusnya dari Form Input Operator).
     */
    public static function filterOutKopParamNodes(array $treeParams, array $boundCols): array
    {
        if (empty($boundCols) || empty($treeParams)) {
            return $treeParams;
        }
        $boundSet = array_flip(array_map('strtolower', $boundCols));
        $filtered = [];

        foreach ($treeParams as $node) {
            $colDb       = strtolower(trim((string)($node['kolom_db'] ?? '')));
            $hasChildren = !empty($node['children']) && is_array($node['children']);

            if (!$hasChildren) {
                if ($colDb !== '' && isset($boundSet[$colDb])) {
                    continue;
                }
                $filtered[] = $node;
                continue;
            }

            $node['children'] = self::filterOutKopParamNodes($node['children'], $boundCols);
            // Jika semua anak dipindah ke Kop dan node induk ini hanyalah pembungkus tanpa kolom_db sendiri, ikut sembunyikan
            if (empty($node['children']) && $colDb === '') {
                continue;
            }
            $filtered[] = $node;
        }

        return $filtered;
    }

    // =========================================================================
    // MULTI-HALAMAN CHECKSHEET (2+ HALAMAN DI SHEET SAMA ATAU TAB BERBEDA)
    // =========================================================================

    public static function getDefaultMultiPageConfig(): array
    {
        return [
            'enabled'               => false,
            'excel_mode'            => 'same_sheet',
            'page1_sheet_name'      => '',
            'split_tables_as_pages' => false,
            'table_pages'           => [],
            'linked_processes'      => [],
        ];
    }

    public static function inferDocTypeFromProcessCode(string $processCode): string
    {
        $parts = explode('-', strtolower(trim($processCode)));
        $seg   = $parts[1] ?? 'p';
        if ($seg === 'f') return 'foregoing';
        if ($seg === 's') return 'startup';
        return 'production';
    }

    /**
     * Normalisasi konfigurasi multi_page_config agar aman, anti-loop, dan sesuai batas nama sheet Excel (31 karakter).
     */
    public static function normalizeMultiPageConfig($raw, string $selfProcessCode = ''): array
    {
        if (is_string($raw) && trim($raw) !== '') {
            $dec = json_decode($raw, true);
            $raw = is_array($dec) ? $dec : [];
        } elseif (!is_array($raw)) {
            $raw = [];
        }

        $excelMode = strtolower(trim((string)($raw['excel_mode'] ?? 'same_sheet')));
        if (!in_array($excelMode, self::MULTI_PAGE_EXCEL_MODES, true)) {
            $excelMode = 'same_sheet';
        }

        $page1Sheet = trim((string)($raw['page1_sheet_name'] ?? ''));
        if (mb_strlen($page1Sheet) > 31) {
            $page1Sheet = mb_substr($page1Sheet, 0, 31);
        }

        $splitTables = !empty($raw['split_tables_as_pages']);

        $tablePages = [];
        $hasAnyExplicitPage2 = false;
        if (isset($raw['table_pages']) && is_array($raw['table_pages'])) {
            foreach ($raw['table_pages'] as $tKey => $tp) {
                $tNum = (int)$tKey;
                if ($tNum < 2 || !is_array($tp)) {
                    continue;
                }
                $pageVal = isset($tp['page']) && $tp['page'] !== '' && $tp['page'] !== null
                    ? max(1, min(20, (int)$tp['page']))
                    : 0;
                $lbl   = trim((string)($tp['label'] ?? ''));
                $title = trim((string)($tp['custom_title'] ?? ''));
                if (mb_strlen($lbl) > 31) {
                    $lbl = mb_substr($lbl, 0, 31);
                }
                if (mb_strlen($title) > 200) {
                    $title = mb_substr($title, 0, 200);
                }
                if ($pageVal >= 2) {
                    $hasAnyExplicitPage2 = true;
                }
                if ($pageVal >= 1 || $lbl !== '' || $title !== '') {
                    $entry = [
                        'label'        => $lbl,
                        'custom_title' => $title,
                    ];
                    if ($pageVal >= 1) {
                        $entry['page'] = $pageVal;
                    }
                    $tablePages[(string)$tNum] = $entry;
                }
            }
        }

        $selfLow    = strtolower(trim($selfProcessCode));
        $linkedList = [];
        $seenCodes  = [];
        if (isset($raw['linked_processes']) && is_array($raw['linked_processes'])) {
            foreach ($raw['linked_processes'] as $lp) {
                if (!is_array($lp)) continue;
                $pCode = trim((string)($lp['process_code'] ?? ''));
                $pLow  = strtolower($pCode);
                if ($pLow === '' || ($selfLow !== '' && $pLow === $selfLow) || isset($seenCodes[$pLow])) {
                    continue;
                }
                $dType = strtolower(trim((string)($lp['doc_type'] ?? '')));
                if (!in_array($dType, self::LINKED_DOC_TYPES, true)) {
                    $dType = self::inferDocTypeFromProcessCode($pCode);
                }
                $lbl   = trim((string)($lp['label'] ?? ''));
                $title = trim((string)($lp['custom_title'] ?? ''));
                if (mb_strlen($lbl) > 31) {
                    $lbl = mb_substr($lbl, 0, 31);
                }
                if (mb_strlen($title) > 200) {
                    $title = mb_substr($title, 0, 200);
                }
                $seenCodes[$pLow] = true;
                $linkedList[] = [
                    'process_code' => $pCode,
                    'doc_type'     => $dType,
                    'label'        => $lbl,
                    'custom_title' => $title,
                ];
                if (count($linkedList) >= 6) {
                    break;
                }
            }
        }

        $enabled = array_key_exists('enabled', $raw)
            ? !empty($raw['enabled'])
            : ($splitTables || $hasAnyExplicitPage2 || !empty($linkedList));

        return [
            'enabled'               => $enabled,
            'excel_mode'            => $excelMode,
            'page1_sheet_name'      => $page1Sheet,
            'split_tables_as_pages' => $splitTables,
            'table_pages'           => $tablePages,
            'linked_processes'      => $linkedList,
        ];
    }

    /**
     * Cek apakah ada minimal 1 tabel (table_index >= 2) yang secara eksplisit ditetapkan ke halaman >= 2.
     */
    public static function hasExplicitTablePage2Plus(array $mp): bool
    {
        if (!empty($mp['table_pages']) && is_array($mp['table_pages'])) {
            foreach ($mp['table_pages'] as $tp) {
                if (is_array($tp) && isset($tp['page']) && (int)$tp['page'] >= 2) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Dapatkan nomor halaman (1, 2, 3, ...) yang berlaku untuk sebuah table_index pada revisi ini.
     */
    public static function getTablePageNumber(array $cfg, int $tableIndex, array $stackedMap = []): int
    {
        if ($tableIndex <= 1) {
            return 1;
        }
        if (!empty($stackedMap[(string)$tableIndex]['parent_group'])) {
            return 1;
        }
        $mp = self::normalizeMultiPageConfig($cfg['multi_page_config'] ?? null);
        if (empty($mp['enabled'])) {
            return 1;
        }
        $tpMeta = $mp['table_pages'][(string)$tableIndex] ?? null;
        if (is_array($tpMeta) && isset($tpMeta['page']) && (int)$tpMeta['page'] >= 1) {
            return (int)$tpMeta['page'];
        }
        if (!empty($mp['split_tables_as_pages'])) {
            return $tableIndex;
        }
        return 1;
    }

    /**
     * Cek apakah revisi memiliki konfigurasi multi_page_config yang sedang AKTIF menghasilkan 2+ halaman.
     */
    public static function isMultiPageActive(array $cfg): bool
    {
        $mp = self::normalizeMultiPageConfig($cfg['multi_page_config'] ?? null);
        return !empty($mp['enabled']) && (
            !empty($mp['split_tables_as_pages']) ||
            self::hasExplicitTablePage2Plus($mp) ||
            !empty($mp['linked_processes'])
        );
    }

    /**
     * Cek apakah ada pengaturan multi_page_config apa pun (aktif maupun tersimpan) agar tidak terhapus saat simpan.
     */
    public static function hasAnyMultiPageSetting(array $cfg): bool
    {
        $mp = self::normalizeMultiPageConfig($cfg['multi_page_config'] ?? null);
        if (!empty($mp['enabled'])) return true;
        if (!empty($mp['split_tables_as_pages'])) return true;
        if (!empty($mp['linked_processes'])) return true;
        if (!empty($mp['table_pages'])) return true;
        if (($mp['page1_sheet_name'] ?? '') !== '') return true;
        if (($mp['excel_mode'] ?? 'same_sheet') !== 'same_sheet') return true;
        return false;
    }

    /**
     * Kelompokkan root parameter treeParams menjadi 1 atau beberapa grup halaman berdasarkan table_index
     * (menghormati stacked_tables agar tabel yang dilipat tetap bergabung dengan Tabel 1).
     *
     * @return array Daftar grup [ ['table_indices' => [1], 'primary_table_index' => 1, 'label' => 'Hal 1', 'custom_title' => '', 'nodes' => [...]], ... ]
     */
    public static function resolveSplitTableGroups(array $treeParams, array $cfg): array
    {
        $byTbl = [];
        foreach ($treeParams as $node) {
            $tIdx = !empty($node['table_index']) ? (int)$node['table_index'] : 1;
            $byTbl[$tIdx][] = $node;
        }
        ksort($byTbl);

        $mp          = self::normalizeMultiPageConfig($cfg['multi_page_config'] ?? null);
        $page1Label  = ($mp['page1_sheet_name'] !== '') ? $mp['page1_sheet_name'] : 'Hal 1';
        $allIndices  = array_keys($byTbl);
        if (empty($allIndices)) {
            $allIndices = [1];
        }

        $hasTablePaging = !empty($mp['enabled']) && (!empty($mp['split_tables_as_pages']) || self::hasExplicitTablePage2Plus($mp));

        if (!$hasTablePaging || count($byTbl) <= 1) {
            return [[
                'page_num'            => 1,
                'table_indices'       => $allIndices,
                'primary_table_index' => (int)$allIndices[0],
                'label'               => $page1Label,
                'custom_title'        => '',
                'nodes'               => $treeParams,
            ]];
        }

        // Tabel yang aktif dilipat via stacked_tables tetap ikut di Grup Halaman 1
        $stackedMap   = is_array($cfg['stacked_tables'] ?? null) ? $cfg['stacked_tables'] : [];
        $stackedSet   = [];
        $t1GroupNames = [];
        foreach (($byTbl[1] ?? []) as $t1Node) {
            $nm = strtolower(trim((string)($t1Node['nama_parameter'] ?? '')));
            if ($nm !== '') $t1GroupNames[$nm] = true;
        }
        foreach ($stackedMap as $tKey => $stRule) {
            $tNum = (int)$tKey;
            $pGrp = strtolower(trim((string)($stRule['parent_group'] ?? '')));
            if ($tNum >= 2 && $pGrp !== '' && isset($t1GroupNames[$pGrp]) && !empty($byTbl[$tNum])) {
                $stackedSet[$tNum] = true;
            }
        }

        // Kelompokkan setiap table_index ke nomor halaman tujuannya (1, 2, 3, ...)
        $tablePagesMeta = is_array($mp['table_pages'] ?? null) ? $mp['table_pages'] : [];
        $pageBuckets    = [];
        $nextAutoPage   = 2;

        // Pastikan nextAutoPage tidak menabrak nomor halaman eksplisit yang lebih kecil
        foreach ($byTbl as $tIdx => $tNodes) {
            if ($tIdx === 1 || !empty($stackedSet[$tIdx])) {
                $targetPage = 1;
            } else {
                $tpMeta = $tablePagesMeta[(string)$tIdx] ?? [];
                if (isset($tpMeta['page']) && (int)$tpMeta['page'] >= 1) {
                    $targetPage = (int)$tpMeta['page'];
                    if ($targetPage >= $nextAutoPage) {
                        $nextAutoPage = $targetPage + 1;
                    }
                } elseif (!empty($mp['split_tables_as_pages'])) {
                    $targetPage = $nextAutoPage++;
                } else {
                    $targetPage = 1;
                }
            }

            if (!isset($pageBuckets[$targetPage])) {
                $pageBuckets[$targetPage] = [
                    'page_num'            => $targetPage,
                    'table_indices'       => [],
                    'primary_table_index' => $tIdx,
                    'label'               => ($targetPage === 1) ? $page1Label : '',
                    'custom_title'        => '',
                    'nodes'               => [],
                ];
            }

            $pageBuckets[$targetPage]['table_indices'][] = $tIdx;
            foreach ($tNodes as $n) {
                $pageBuckets[$targetPage]['nodes'][] = $n;
            }
            if ($targetPage >= 2) {
                $tpMeta = $tablePagesMeta[(string)$tIdx] ?? [];
                $lbl    = trim((string)($tpMeta['label'] ?? ''));
                $title  = trim((string)($tpMeta['custom_title'] ?? ''));
                if ($pageBuckets[$targetPage]['label'] === '' && $lbl !== '') {
                    $pageBuckets[$targetPage]['label'] = $lbl;
                }
                if ($pageBuckets[$targetPage]['custom_title'] === '' && $title !== '') {
                    $pageBuckets[$targetPage]['custom_title'] = $title;
                }
            }
        }

        ksort($pageBuckets);
        $groups  = [];
        $seqNum  = 0;
        foreach ($pageBuckets as $pKey => $bucket) {
            if (empty($bucket['nodes'])) {
                continue;
            }
            $seqNum++;
            if ($bucket['label'] === '') {
                $bucket['label'] = ($pKey === 1) ? $page1Label : ('Hal ' . $pKey);
            }
            $groups[] = $bucket;
        }

        if (empty($groups)) {
            return [[
                'page_num'            => 1,
                'table_indices'       => $allIndices,
                'primary_table_index' => (int)$allIndices[0],
                'label'               => $page1Label,
                'custom_title'        => '',
                'nodes'               => $treeParams,
            ]];
        }

        return $groups;
    }

    /**
     * Saring root node treeParams agar hanya menyisakan table_index tertentu.
     */
    public static function filterTreeByTableIndices(array $treeParams, array $allowedIndices): array
    {
        if (empty($allowedIndices)) {
            return $treeParams;
        }
        $set = [];
        foreach ($allowedIndices as $idx) {
            $set[(int)$idx] = true;
        }
        $out = [];
        foreach ($treeParams as $node) {
            $tIdx = !empty($node['table_index']) ? (int)$node['table_index'] : 1;
            if (isset($set[$tIdx])) {
                $out[] = $node;
            }
        }
        return $out;
    }
}
