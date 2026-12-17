<?php

namespace App\Libraries;

/**
 * Helper konfigurasi & rendering untuk tipe input "date" (Date Picker)
 * Mendukung pemilihan bebas kombinasi bagian tanggal: Year, Month, Date (01-31)
 * serta format output bulan: Angka (01-12) atau Nama (Inggris / Indonesia, Singkat / Lengkap).
 *
 * Disimpan di kolom form_parameters.opsi_dropdown (JSON) saat tipe_input = 'date',
 * tanpa memerlukan migrasi skema tambahan dan otomatis ikut tersalin saat revisi/clone/export.
 */
class DatePickerHelper
{
    public const VALID_PARTS = ['year', 'month', 'day'];

    public const VALID_MONTH_FORMATS = [
        'number',
        'short_en',
        'long_en',
        'short_id',
        'long_id',
    ];

    public const MONTHS_SHORT_EN = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'May', 6 => 'Jun',
        7 => 'Jul', 8 => 'Aug', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dec',
    ];

    public const MONTHS_LONG_EN = [
        1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April', 5 => 'May', 6 => 'June',
        7 => 'July', 8 => 'August', 9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
    ];

    public const MONTHS_SHORT_ID = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    public const MONTHS_LONG_ID = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    /**
     * Parse opsi_dropdown (JSON string / array / null) menjadi konfigurasi date picker terstandar.
     */
    public static function parseConfig($raw): array
    {
        $default = [
            'parts'        => ['year', 'month', 'day'],
            'month_format' => 'number',
            'is_default'   => true,
        ];

        if (empty($raw)) {
            return $default;
        }

        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
        if (!is_array($decoded) || empty($decoded['date_parts']) || !is_array($decoded['date_parts'])) {
            return $default;
        }

        $parts = [];
        foreach (self::VALID_PARTS as $vp) {
            if (in_array($vp, $decoded['date_parts'], true)) {
                $parts[] = $vp;
            }
        }
        if (empty($parts)) {
            $parts = ['year', 'month', 'day'];
        }

        $monthFormat = strtolower(trim((string)($decoded['month_format'] ?? 'number')));
        if (!in_array($monthFormat, self::VALID_MONTH_FORMATS, true)) {
            $monthFormat = 'number';
        }

        $isDefault = ($parts === ['year', 'month', 'day'] && $monthFormat === 'number');

        return [
            'parts'        => $parts,
            'month_format' => $monthFormat,
            'is_default'   => $isDefault,
        ];
    }

    /**
     * Format angka bulan (1..12) sesuai month_format.
     */
    public static function formatMonth(int $monthNum, string $monthFormat = 'number'): string
    {
        if ($monthNum < 1 || $monthNum > 12) {
            return '';
        }
        switch ($monthFormat) {
            case 'short_en':
                return self::MONTHS_SHORT_EN[$monthNum];
            case 'long_en':
                return self::MONTHS_LONG_EN[$monthNum];
            case 'short_id':
                return self::MONTHS_SHORT_ID[$monthNum];
            case 'long_id':
                return self::MONTHS_LONG_ID[$monthNum];
            default:
                return str_pad((string)$monthNum, 2, '0', STR_PAD_LEFT);
        }
    }

    /**
     * Daftar 12 opsi bulan untuk dropdown operator (value = output sebenarnya, label = kode + nama jelas).
     */
    public static function getMonthDropdownOptions(string $monthFormat = 'number'): array
    {
        $opts = [];
        for ($m = 1; $m <= 12; $m++) {
            $numStr = str_pad((string)$m, 2, '0', STR_PAD_LEFT);
            $val    = self::formatMonth($m, $monthFormat);
            if ($monthFormat === 'number') {
                $lbl = $numStr . ' (' . self::MONTHS_SHORT_EN[$m] . ')';
            } else {
                $lbl = $numStr . ' - ' . $val;
            }
            $opts[] = [
                'num'   => $numStr,
                'value' => $val,
                'label' => $lbl,
            ];
        }
        return $opts;
    }

    /**
     * Gabungkan komponen year (YYYY), monthNum (01..12), day (01..31) menjadi string output akhir.
     */
    public static function formatOutput(string $year, string $monthNum, string $day, array $cfg): string
    {
        $parts = $cfg['parts'] ?? ['year', 'month', 'day'];
        $mFmt  = $cfg['month_format'] ?? 'number';

        $hasY = in_array('year', $parts, true);
        $hasM = in_array('month', $parts, true);
        $hasD = in_array('day', $parts, true);

        $y = trim($year);
        $m = ($monthNum !== '' && is_numeric($monthNum)) ? (int)$monthNum : 0;
        $d = ($day !== '' && is_numeric($day)) ? str_pad((string)(int)$day, 2, '0', STR_PAD_LEFT) : '';

        if (($hasY && $y === '') || ($hasM && ($m < 1 || $m > 12)) || ($hasD && $d === '')) {
            return '';
        }

        $mStr = $hasM ? self::formatMonth($m, $mFmt) : '';

        if ($hasY && $hasM && $hasD) {
            return ($mFmt === 'number') ? "{$y}-{$mStr}-{$d}" : "{$d} {$mStr} {$y}";
        }
        if ($hasY && $hasM) {
            return ($mFmt === 'number') ? "{$y}-{$mStr}" : "{$mStr} {$y}";
        }
        if ($hasM && $hasD) {
            return ($mFmt === 'number') ? "{$mStr}-{$d}" : "{$d} {$mStr}";
        }
        if ($hasY && $hasD) {
            return "{$y}-{$d}";
        }
        if ($hasY) {
            return $y;
        }
        if ($hasM) {
            return $mStr;
        }
        if ($hasD) {
            return $d;
        }
        return '';
    }

    /**
     * Cocokkan token nama/angka bulan menjadi angka 2 digit '01'..'12' (atau '' jika tidak cocok).
     */
    public static function parseMonthToken(string $token): string
    {
        $t = strtolower(trim($token));
        if ($t === '') return '';

        if (preg_match('/^\d{1,2}$/', $t)) {
            $n = (int)$t;
            return ($n >= 1 && $n <= 12) ? str_pad((string)$n, 2, '0', STR_PAD_LEFT) : '';
        }

        $maps = [
            self::MONTHS_SHORT_EN,
            self::MONTHS_LONG_EN,
            self::MONTHS_SHORT_ID,
            self::MONTHS_LONG_ID,
        ];
        foreach ($maps as $map) {
            foreach ($map as $num => $name) {
                if (strtolower($name) === $t) {
                    return str_pad((string)$num, 2, '0', STR_PAD_LEFT);
                }
            }
        }
        return '';
    }

    /**
     * Parse nilai tersimpan (edit mode) kembali ke komponen ['year', 'month', 'day'] (month & day 2 digit).
     */
    public static function parseValue(string $rawVal, array $cfg): array
    {
        $res = ['year' => '', 'month' => '', 'day' => ''];
        $val = trim($rawVal);
        if ($val === '' || $val === '-') {
            return $res;
        }

        $parts = $cfg['parts'] ?? ['year', 'month', 'day'];
        $hasY  = in_array('year', $parts, true);
        $hasM  = in_array('month', $parts, true);
        $hasD  = in_array('day', $parts, true);

        // 1. ISO YYYY-MM-DD atau YYYY/MM/DD
        if (preg_match('/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})$/', $val, $m)) {
            $res['year']  = $m[1];
            $res['month'] = self::parseMonthToken($m[2]);
            $res['day']   = str_pad((string)(int)$m[3], 2, '0', STR_PAD_LEFT);
            return $res;
        }

        // 2. DD MonthName YYYY (contoh: 16 Dec 2026 / 16 Desember 2026)
        if (preg_match('/^(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})$/', $val, $m)) {
            $mn = self::parseMonthToken($m[2]);
            if ($mn !== '') {
                $res['day']   = str_pad((string)(int)$m[1], 2, '0', STR_PAD_LEFT);
                $res['month'] = $mn;
                $res['year']  = $m[3];
                return $res;
            }
        }

        // 3. YYYY-MM atau YYYY/MM (untuk Year & Month) atau YYYY-DD (untuk Year & Day)
        if (preg_match('/^(\d{4})[-\/](\d{1,2})$/', $val, $m)) {
            $res['year'] = $m[1];
            if ($hasM && !$hasD) {
                $res['month'] = self::parseMonthToken($m[2]);
            } elseif ($hasD && !$hasM) {
                $res['day'] = str_pad((string)(int)$m[2], 2, '0', STR_PAD_LEFT);
            } else {
                $res['month'] = self::parseMonthToken($m[2]);
            }
            return $res;
        }

        // 4. MonthName YYYY atau YYYY MonthName (contoh: Dec 2026 / Desember 2026 / 2026-Dec)
        if (preg_match('/^([A-Za-z]+)[\s\-\/]+(\d{4})$/', $val, $m)) {
            $mn = self::parseMonthToken($m[1]);
            if ($mn !== '') {
                $res['month'] = $mn;
                $res['year']  = $m[2];
                return $res;
            }
        }
        if (preg_match('/^(\d{4})[\s\-\/]+([A-Za-z]+)$/', $val, $m)) {
            $mn = self::parseMonthToken($m[2]);
            if ($mn !== '') {
                $res['year']  = $m[1];
                $res['month'] = $mn;
                return $res;
            }
        }

        // 5. MM-DD atau DD MonthName (Month & Day)
        if ($hasM && $hasD && !$hasY) {
            if (preg_match('/^(\d{1,2})[-\/](\d{1,2})$/', $val, $m)) {
                $res['month'] = self::parseMonthToken($m[1]);
                $res['day']   = str_pad((string)(int)$m[2], 2, '0', STR_PAD_LEFT);
                return $res;
            }
            if (preg_match('/^(\d{1,2})\s+([A-Za-z]+)$/', $val, $m)) {
                $mn = self::parseMonthToken($m[2]);
                if ($mn !== '') {
                    $res['day']   = str_pad((string)(int)$m[1], 2, '0', STR_PAD_LEFT);
                    $res['month'] = $mn;
                    return $res;
                }
            }
        }

        // 6. Single-part: Year only (YYYY)
        if ($hasY && !$hasM && !$hasD && preg_match('/^\d{4}$/', $val)) {
            $res['year'] = $val;
            return $res;
        }

        // 7. Single-part: Month only (angka 01..12 atau nama bulan)
        if ($hasM && !$hasY && !$hasD) {
            $mn = self::parseMonthToken($val);
            if ($mn !== '') {
                $res['month'] = $mn;
                return $res;
            }
        }

        // 8. Single-part: Day only (01..31)
        if ($hasD && !$hasY && !$hasM && preg_match('/^\d{1,2}$/', $val)) {
            $dn = (int)$val;
            if ($dn >= 1 && $dn <= 31) {
                $res['day'] = str_pad((string)$dn, 2, '0', STR_PAD_LEFT);
                return $res;
            }
        }

        // 9. Fallback legacy YYMM (4 digit seperti "2612") pada mode Year & Month
        if ($hasY && $hasM && !$hasD && preg_match('/^(\d{2})(\d{2})$/', $val, $m)) {
            $mn = self::parseMonthToken($m[2]);
            if ($mn !== '') {
                $res['year']  = '20' . $m[1];
                $res['month'] = $mn;
                return $res;
            }
        }

        return $res;
    }

    /**
     * Contoh nilai output realistis untuk Live Preview History.
     */
    public static function sampleValue(array $cfg): string
    {
        return self::formatOutput(date('Y'), date('m'), date('d'), $cfg);
    }

    /**
     * Ringkasan teks ramah pengguna untuk Visual Form Builder preview.
     */
    public static function describeConfig(array $cfg): string
    {
        $parts = $cfg['parts'] ?? ['year', 'month', 'day'];
        $labels = [];
        if (in_array('year', $parts, true))  $labels[] = 'Year';
        if (in_array('month', $parts, true)) $labels[] = 'Month';
        if (in_array('day', $parts, true))   $labels[] = 'Date';
        $partStr = implode(' & ', $labels);
        $sample  = self::sampleValue($cfg);
        return $partStr . ($sample !== '' ? ' (' . $sample . ')' : '');
    }

    /**
     * Render kontrol input HTML pada halaman Input/Edit Operator untuk tipe_input = 'date'.
     */
    public static function renderOperatorInput(
        string $colDb,
        string $val,
        array $cfg,
        string $roAttr,
        string $roStyle,
        string $extraInputAttrs,
        bool $isReadonly,
        bool $isRequired
    ): string {
        $parts = $cfg['parts'] ?? ['year', 'month', 'day'];
        $mFmt  = $cfg['month_format'] ?? 'number';

        $hasY = in_array('year', $parts, true);
        $hasM = in_array('month', $parts, true);
        $hasD = in_array('day', $parts, true);

        // 1. Default penuh (Year + Month + Date dengan bulan angka): native <input type="date">
        if ($hasY && $hasM && $hasD && $mFmt === 'number') {
            return '<input type="date" class="form-control text-center dyn-input-el" style="min-width: 130px; ' . $roStyle . '" id="' . esc($colDb) . '" name="' . esc($colDb) . '" value="' . esc($val) . '" ' . $roAttr . ' ' . $extraInputAttrs . '>';
        }

        $parsed = self::parseValue($val, $cfg);
        $curY   = $parsed['year'];
        $curM   = $parsed['month'];
        $curD   = $parsed['day'];

        $selRoStyle = $isReadonly ? 'pointer-events: none; background-color: #e9ecef;' : '';
        $selReqAttr = (!$isReadonly && $isRequired) ? 'required data-is-required="1"' : '';
        // Hilangkan 'required' dari extraInputAttrs jika akan dipakai pada hidden input, lalu pasang di kontrol terlihat
        $visibleExtra = trim($extraInputAttrs);
        if ($isReadonly) {
            $visibleExtra = preg_replace('/\brequired\b/', '', $visibleExtra);
        }

        // 2. Penuh (Year + Month + Date) dengan format nama bulan: native date picker + hidden formatted value
        if ($hasY && $hasM && $hasD) {
            $isoVal = ($curY !== '' && $curM !== '' && $curD !== '') ? "{$curY}-{$curM}-{$curD}" : '';
            $fmtVal = ($isoVal !== '') ? self::formatOutput($curY, $curM, $curD, $cfg) : $val;
            $html  = '<div class="dyn-date-group" data-target-col="' . esc($colDb) . '" data-date-parts="year,month,day" data-month-format="' . esc($mFmt) . '" style="min-width: 145px;">';
            $html .= '<input type="hidden" id="' . esc($colDb) . '" name="' . esc($colDb) . '" value="' . esc($fmtVal) . '">';
            $html .= '<input type="date" class="form-control form-control-sm text-center dyn-input-el dyn-date-native" '
                   . 'id="' . esc($colDb) . '_picker" data-target-col="' . esc($colDb) . '" value="' . esc($isoVal) . '" '
                   . 'style="min-width: 130px; ' . $roStyle . '" ' . $roAttr . ' ' . $visibleExtra . '>';
            $html .= '<small class="dyn-date-output-badge text-primary fw-semibold d-block mt-1" style="font-size:10px;">'
                   . ($fmtVal !== '' ? esc($fmtVal) : '')
                   . '</small>';
            $html .= '</div>';
            return $html;
        }

        // Siapkan daftar tahun (currentYear - 5 s/d currentYear + 5, plus tahun tersimpan jika di luar rentang)
        $nowY   = (int)date('Y');
        $years  = range($nowY - 5, $nowY + 5);
        if ($curY !== '' && is_numeric($curY) && !in_array((int)$curY, $years, true)) {
            $years[] = (int)$curY;
            sort($years);
        }
        $monthOpts = self::getMonthDropdownOptions($mFmt);

        // 3. Single-part: hanya 1 dropdown langsung memiliki name="parXXX"
        if (count($parts) === 1) {
            if ($hasY) {
                $html = '<select class="form-select text-center dyn-input-el" id="' . esc($colDb) . '" name="' . esc($colDb) . '" style="min-width: 96px; ' . $selRoStyle . '" ' . $visibleExtra . '>';
                $html .= '<option value="">-- Tahun --</option>';
                foreach ($years as $yOpt) {
                    $sel = ((string)$yOpt === (string)$curY) ? 'selected' : '';
                    $html .= '<option value="' . $yOpt . '" ' . $sel . '>' . $yOpt . '</option>';
                }
                $html .= '</select>';
                return $html;
            }
            if ($hasM) {
                $html = '<select class="form-select text-center dyn-input-el" id="' . esc($colDb) . '" name="' . esc($colDb) . '" style="min-width: 115px; ' . $selRoStyle . '" ' . $visibleExtra . '>';
                $html .= '<option value="">-- Bulan --</option>';
                foreach ($monthOpts as $mo) {
                    $sel = ($curM !== '' && $curM === $mo['num']) ? 'selected' : '';
                    $html .= '<option value="' . esc($mo['value']) . '" ' . $sel . '>' . esc($mo['label']) . '</option>';
                }
                $html .= '</select>';
                return $html;
            }
            // Day only (01..31)
            $html = '<select class="form-select text-center dyn-input-el" id="' . esc($colDb) . '" name="' . esc($colDb) . '" style="min-width: 86px; ' . $selRoStyle . '" ' . $visibleExtra . '>';
            $html .= '<option value="">-- Tgl --</option>';
            for ($d = 1; $d <= 31; $d++) {
                $dStr = str_pad((string)$d, 2, '0', STR_PAD_LEFT);
                $sel  = ($curD !== '' && $curD === $dStr) ? 'selected' : '';
                $html .= '<option value="' . $dStr . '" ' . $sel . '>' . $dStr . '</option>';
            }
            $html .= '</select>';
            return $html;
        }

        // 4. Multi-part (contoh: Year & Month, Month & Date, Year & Date): dropdown tergabung + hidden name="parXXX"
        $fmtVal = self::formatOutput($curY, $curM, $curD, $cfg);
        if ($fmtVal === '' && $val !== '') {
            $fmtVal = $val;
        }

        $html  = '<div class="dyn-date-group" data-target-col="' . esc($colDb) . '" data-date-parts="' . esc(implode(',', $parts)) . '" data-month-format="' . esc($mFmt) . '" style="min-width: 175px;">';
        $html .= '<input type="hidden" id="' . esc($colDb) . '" name="' . esc($colDb) . '" value="' . esc($fmtVal) . '">';
        $html .= '<div class="input-group input-group-sm flex-nowrap">';

        if ($hasY) {
            $html .= '<select class="form-select text-center dyn-input-el dyn-date-part dyn-date-part-year" '
                   . 'id="' . esc($colDb) . '_year" data-target-col="' . esc($colDb) . '" style="min-width: 80px; ' . $selRoStyle . '" ' . $visibleExtra . '>';
            $html .= '<option value="">Thn</option>';
            foreach ($years as $yOpt) {
                $sel = ((string)$yOpt === (string)$curY) ? 'selected' : '';
                $html .= '<option value="' . $yOpt . '" ' . $sel . '>' . $yOpt . '</option>';
            }
            $html .= '</select>';
        }

        if ($hasM) {
            $html .= '<select class="form-select text-center dyn-input-el dyn-date-part dyn-date-part-month" '
                   . 'id="' . esc($colDb) . '_month" data-target-col="' . esc($colDb) . '" style="min-width: 95px; ' . $selRoStyle . '" ' . $visibleExtra . '>';
            $html .= '<option value="">Bln</option>';
            foreach ($monthOpts as $mo) {
                $sel = ($curM !== '' && $curM === $mo['num']) ? 'selected' : '';
                $html .= '<option value="' . esc($mo['num']) . '" data-out="' . esc($mo['value']) . '" ' . $sel . '>' . esc($mo['label']) . '</option>';
            }
            $html .= '</select>';
        }

        if ($hasD) {
            $html .= '<select class="form-select text-center dyn-input-el dyn-date-part dyn-date-part-day" '
                   . 'id="' . esc($colDb) . '_day" data-target-col="' . esc($colDb) . '" style="min-width: 72px; ' . $selRoStyle . '" ' . $visibleExtra . '>';
            $html .= '<option value="">Tgl</option>';
            for ($d = 1; $d <= 31; $d++) {
                $dStr = str_pad((string)$d, 2, '0', STR_PAD_LEFT);
                $sel  = ($curD !== '' && $curD === $dStr) ? 'selected' : '';
                $html .= '<option value="' . $dStr . '" ' . $sel . '>' . $dStr . '</option>';
            }
            $html .= '</select>';
        }

        $html .= '</div>';
        $html .= '<small class="dyn-date-output-badge text-primary fw-semibold d-block mt-1" style="font-size:10px;">'
               . ($fmtVal !== '' ? esc($fmtVal) : '')
               . '</small>';
        $html .= '</div>';

        return $html;
    }
}
