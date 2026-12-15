<?php

if (!function_exists('calculateWorkDate')) {
    /**
     * Menghitung Tanggal Operasional Kerja (work_date).
     * Jam kerja Shift C (Malam) adalah 23:21 s/d 06:59:59 WIB (Shift A mulai 07:00:00).
     * Jika checksheet diinput antara pukul 00:00:00 s/d 06:59:59 (dini hari s/d akhir Shift C),
     * maka tanggal kerja operasional dihitung mundur 1 hari (H-1) dari tanggal transaksi aktual.
     *
     * @param string|null $datetime Waktu transaksi aktual (Y-m-d H:i:s)
     * @param string|null $shift    Shift kerja ('A', 'B', 'C', atau '1', '2', '3')
     * @return string Tanggal kerja operasional (format Y-m-d)
     */
    function calculateWorkDate($datetime = null, $shift = null): string
    {
        $dtStr = !empty($datetime) ? trim((string)$datetime) : date('Y-m-d H:i:s');
        $ts = strtotime($dtStr);
        if (!$ts) {
            $ts = time();
        }

        $hour = (int)date('H', $ts);
        $shiftStr = strtoupper(trim((string)$shift));

        // Jika Shift C dan waktu input antara 00:00:00 s/d 06:59:59 (akhir Shift C ketat 06:59:59)
        if (($shiftStr === 'C' || $shiftStr === '3') && $hour < 7) {
            $dtDate = date('Y-m-d', $ts);
            $today = date('Y-m-d');
            // Jika tanggal sudah secara eksplisit diinput tanggal lampau (< hari ini), jangan mundurkan 2x
            if ($dtDate < $today) {
                return $dtDate;
            }
            return date('Y-m-d', strtotime('-1 day', $ts));
        }

        return date('Y-m-d', $ts);
    }
}

if (!function_exists('getRecordWorkDate')) {
    /**
     * Mengambil tanggal kerja operasional dari record checksheet.
     * Mengutamakan kolom 'work_date' jika ada, atau menghitung secara fallback dari 'created_at' dan 'shift'.
     *
     * @param array|object|null $record Data baris checksheet
     * @param string $format Format output tanggal (default 'Y-m-d')
     * @return string Tanggal kerja operasional
     */
    function getRecordWorkDate($record, string $format = 'Y-m-d'): string
    {
        if (is_object($record)) {
            $record = (array)$record;
        }
        if (!is_array($record)) {
            return '-';
        }

        $shift = strtoupper(trim((string)($record['shift'] ?? '')));
        $actualCreated = trim((string)($record['created_at_actual'] ?? ''));
        $createdAt = ($actualCreated !== '' && $actualCreated !== '-')
            ? $actualCreated
            : trim((string)($record['created_at'] ?? ''));
        $workDate = trim((string)($record['work_date'] ?? ''));

        // Jika Shift C dini hari (< 07:00 / s/d 06:59:59) dan work_date belum mundur ke H-1 (masih NULL atau sama dengan tanggal created_at)
        if (!empty($createdAt) && ($shift === 'C' || $shift === '3')) {
            $tsCreated = strtotime($createdAt);
            if ($tsCreated && (int)date('H', $tsCreated) < 7) {
                $createdDateOnly = date('Y-m-d', $tsCreated);
                if (empty($workDate) || $workDate === '0000-00-00' || $workDate === '-' || $workDate === $createdDateOnly) {
                    $workDate = date('Y-m-d', strtotime('-1 day', $tsCreated));
                }
            }
        }

        if (!empty($workDate) && $workDate !== '0000-00-00' && $workDate !== '-') {
            $ts = strtotime($workDate);
            return $ts ? date($format, $ts) : $workDate;
        }

        if (empty($createdAt) || $createdAt === '0000-00-00 00:00:00') {
            return '-';
        }

        $calcDate = calculateWorkDate($createdAt, $shift);
        $ts = strtotime($calcDate);
        return $ts ? date($format, $ts) : $calcDate;
    }
}

if (!function_exists('formatWorkDate')) {
    /**
     * Shortcut untuk format tanggal kerja d/m/Y
     */
    function formatWorkDate($record): string
    {
        return getRecordWorkDate($record, 'd/m/Y');
    }
}

if (!function_exists('getWorkDateSql')) {
    /**
     * Menghasilkan ekspresi SQL yang tangguh untuk memfilter dan mengurutkan
     * berdasarkan tanggal operasional kerja (work_date) checksheet.
     * Mengatasi kasus Shift C dini hari (< 08:00 WIB) yang work_date-nya belum mundur ke H-1 atau masih NULL.
     *
     * @param string $alias Alias tabel (contoh: 's', 'cs', atau '' untuk tanpa alias)
     * @return string Ekspresi SQL CASE WHEN
     */
    function getWorkDateSql(string $alias = 's'): string
    {
        $p = $alias !== '' ? ($alias . '.') : '';
        return "CASE 
            WHEN ({$p}`shift` = 'C' OR {$p}`shift` = '3') AND TIME({$p}`created_at`) < '07:00:00' AND ({$p}`work_date` IS NULL OR {$p}`work_date` = DATE({$p}`created_at`))
            THEN DATE(DATE_SUB({$p}`created_at`, INTERVAL 1 DAY))
            ELSE COALESCE({$p}`work_date`, DATE({$p}`created_at`))
        END";
    }
}

if (!function_exists('normalizeChecksheetRow')) {
    /**
     * Menyelaraskan 1 baris record checksheet agar work_date dan created_at
     * mencerminkan tanggal kerja operasional yang tepat untuk view dan export.
     * Jam, menit, dan detik (H:i:s) tetap dipertahankan sesuai waktu transaksi aktual.
     *
     * @param array $row Baris data checksheet
     */
    function normalizeChecksheetRow(array &$row): void
    {
        $workDate = getRecordWorkDate($row, 'Y-m-d');
        if ($workDate !== '-' && !empty($workDate)) {
            $row['work_date'] = $workDate;

            if (!empty($row['created_at']) && $row['created_at'] !== '0000-00-00 00:00:00' && $row['created_at'] !== '-') {
                $timePart = date('H:i:s', strtotime((string)$row['created_at']));
                if (!isset($row['created_at_actual'])) {
                    $row['created_at_actual'] = $row['created_at'];
                }
                $row['created_at'] = $workDate . ' ' . $timePart;
            }

            if (!empty($row['date']) && $row['date'] !== '-') {
                $row['date'] = $workDate;
            }
        }
    }
}

if (!function_exists('normalizeChecksheetData')) {
    /**
     * Menyelaraskan array records checksheet ($alldata) sebelum dikirim ke view atau export.
     *
     * @param array $alldata Kumpulan baris checksheet
     * @return array
     */
    function normalizeChecksheetData(array &$alldata): array
    {
        foreach ($alldata as &$row) {
            if (is_array($row)) {
                normalizeChecksheetRow($row);
            }
        }
        unset($row);
        return $alldata;
    }
}


if (!function_exists('getAutoShift')) {
    /**
     * Menentukan shift kerja otomatis berdasarkan jadwal operasional:
     * - Shift A: 07:00 s/d 15:40
     * - Shift B: 15:41 s/d 23:20
     * - Shift C: 23:21 s/d 06:59 (lintas hari, berakhir ketat 06:59:59)
     *
     * @param string|int|null $time Waktu (bisa 'H:i', 'H:i:s', timestamp, atau null untuk waktu saat ini)
     * @return string 'A', 'B', atau 'C'
     */
    function getAutoShift($time = null): string
    {
        if ($time === null) {
            $hi = date('H:i');
        } elseif (is_numeric($time)) {
            $hi = date('H:i', (int)$time);
        } elseif (preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', trim((string)$time))) {
            $parts = explode(':', trim((string)$time));
            $hi = sprintf('%02d:%02d', (int)$parts[0], (int)$parts[1]);
        } else {
            $ts = strtotime((string)$time);
            $hi = $ts ? date('H:i', $ts) : date('H:i');
        }

        // 07:00 s/d 15:40 => Shift A
        if ($hi >= '07:00' && $hi <= '15:40') {
            return 'A';
        }
        // 15:41 s/d 23:20 => Shift B
        if ($hi >= '15:41' && $hi <= '23:20') {
            return 'B';
        }
        // 23:21 s/d 06:59 => Shift C
        return 'C';
    }
}

if (!function_exists('getOperationalTodayYmd')) {
    /**
     * Tanggal operasional hari ini berdasarkan pergantian hari shift di 07:00:00 WIB
     * (sebelum 07:00:00 masih terhitung tanggal operasional kemarin / akhir Shift C).
     */
    function getOperationalTodayYmd(?int $timestamp = null): string
    {
        $ts = ($timestamp !== null) ? $timestamp : time();
        return date('Y-m-d', $ts - (7 * 3600));
    }
}

if (!function_exists('getMonthlyWeeklyPeriod')) {
    /**
     * Menghitung blok periode mingguan (7 hari per blok) yang dimulai dari tanggal 1 tiap bulan
     * dan tidak pernah melintas batas bulan:
     *   - Blok 1: tgl 01 s/d 07
     *   - Blok 2: tgl 08 s/d 14
     *   - Blok 3: tgl 15 s/d 21
     *   - Blok 4: tgl 22 s/d 28
     *   - Blok 5: tgl 29 s/d akhir bulan (29-30 / 29-31 / 29-29; sisa kolom dibiarkan kosong)
     *
     * Batas waktu transaksi shift:
     *   - Mulai: period_start 07:00:00 (awal Shift A)
     *   - Akhir: (period_end + 1 hari) 06:59:59 (akhir Shift C)
     *
     * @param string|null $workDateYmd Tanggal operasional (Y-m-d). Null = hari operasional saat ini.
     * @return array{period_start:string, period_end:string, start_datetime:string, end_datetime:string, total_days:int, block_number:int}
     */
    function getMonthlyWeeklyPeriod(?string $workDateYmd = null): array
    {
        $dateStr = (!empty($workDateYmd) && strtotime($workDateYmd))
            ? date('Y-m-d', strtotime($workDateYmd))
            : getOperationalTodayYmd();

        $ts          = strtotime($dateStr);
        $yearMonth   = date('Y-m', $ts);
        $dayOfMonth  = (int) date('j', $ts);
        $daysInMonth = (int) date('t', $ts);

        $blockIdx = (int) floor(($dayOfMonth - 1) / 7); // 0..4
        $startDay = ($blockIdx * 7) + 1;               // 1, 8, 15, 22, 29
        $endDay   = min($startDay + 6, $daysInMonth);  // 7, 14, 21, 28, atau akhir bulan

        $periodStart = sprintf('%s-%02d', $yearMonth, $startDay);
        $periodEnd   = sprintf('%s-%02d', $yearMonth, $endDay);
        $nextDay     = date('Y-m-d', strtotime($periodEnd . ' +1 day'));

        return [
            'period_start'   => $periodStart,
            'period_end'     => $periodEnd,
            'start_datetime' => $periodStart . ' 07:00:00',
            'end_datetime'   => $nextDay . ' 06:59:59',
            'total_days'     => ($endDay - $startDay) + 1,
            'block_number'   => $blockIdx + 1,
        ];
    }
}

if (!function_exists('getWeeklyPeriodDates')) {
    /**
     * Mengembalikan daftar tanggal kalender (Y-m-d) dalam suatu periode mingguan (maksimal 7 hari,
     * tidak melintas bulan apabila period_start dan period_end berada di bulan yang sama).
     *
     * @param string $periodStart Y-m-d
     * @param string $periodEnd   Y-m-d
     * @param bool   $sameMonthOnly Jika true, potong tanggal agar tidak melewati akhir bulan period_start
     * @return string[]
     */
    function getWeeklyPeriodDates(string $periodStart, string $periodEnd, bool $sameMonthOnly = true): array
    {
        $tsStart = strtotime($periodStart);
        $tsEnd   = strtotime($periodEnd);
        if (!$tsStart || !$tsEnd || $tsEnd < $tsStart) {
            return [];
        }

        $startMonth = date('Y-m', $tsStart);
        $dates = [];
        $cur = $tsStart;
        while ($cur <= $tsEnd && count($dates) < 7) {
            if ($sameMonthOnly && date('Y-m', $cur) !== $startMonth) {
                break;
            }
            $dates[] = date('Y-m-d', $cur);
            $cur = strtotime('+1 day', $cur);
        }
        return $dates;
    }
}

if (!function_exists('getDateRangeDates')) {
    /**
     * Mengembalikan seluruh daftar tanggal kalender (Y-m-d) dari dateStart s/d dateEnd inklusif
     * (dapat lintas bulan dan lebih dari 7 hari, dibatasi maksimal $maxDays untuk keamanan).
     *
     * @param string $dateStart Y-m-d (atau datetime valid)
     * @param string $dateEnd   Y-m-d (atau datetime valid)
     * @param int    $maxDays   Batas maksimum hari (default 93)
     * @return string[]
     */
    function getDateRangeDates(string $dateStart, string $dateEnd, int $maxDays = 93): array
    {
        $rawStartTs = strtotime($dateStart);
        $rawEndTs   = strtotime($dateEnd);
        if (!$rawStartTs || !$rawEndTs) {
            return [];
        }

        $tsStart = strtotime(date('Y-m-d', $rawStartTs));
        $tsEnd   = strtotime(date('Y-m-d', $rawEndTs));
        if (!$tsStart || !$tsEnd || $tsEnd < $tsStart) {
            return [];
        }

        $dates = [];
        $cur = $tsStart;
        while ($cur <= $tsEnd && count($dates) < $maxDays) {
            $dates[] = date('Y-m-d', $cur);
            $cur = strtotime('+1 day', $cur);
        }
        return $dates;
    }
}

if (!function_exists('getPeriodDayCount')) {
    /**
     * Jumlah hari operasional target dalam 1 periode mingguan (1..7 hari).
     */
    function getPeriodDayCount(?string $periodStart, ?string $periodEnd): int
    {
        if (empty($periodStart) || empty($periodEnd)) {
            return 7;
        }
        $dates = getWeeklyPeriodDates($periodStart, $periodEnd, false);
        $cnt = count($dates);
        return ($cnt > 0 && $cnt <= 7) ? $cnt : 7;
    }
}

if (!function_exists('formatWeeklyPeriodShiftText')) {
    /**
     * Format teks informasi periode mingguan beserta jam batas Shift A (07:00) s/d akhir Shift C (06:59).
     */
    function formatWeeklyPeriodShiftText(?string $periodStart, ?string $periodEnd): string
    {
        if (empty($periodStart) || empty($periodEnd)) {
            return '-';
        }
        $tsStart = strtotime($periodStart);
        $tsEnd   = strtotime($periodEnd);
        if (!$tsStart || !$tsEnd) {
            return esc((string)$periodStart) . ' — ' . esc((string)$periodEnd);
        }
        $nextDayTs = strtotime('+1 day', $tsEnd);
        return date('d M Y', $tsStart) . ' (07:00) — ' . date('d M Y', $tsEnd) . ' (Akhir Shift C ' . date('d M', $nextDayTs) . ' 06:59)';
    }
}

if (!function_exists('getWeeklyPeriodCloseTimestamp')) {
    /**
     * Timestamp penutupan periode mingguan: (period_end + 1 hari) pukul 07:00:00 WIB
     * setelah Shift C hari terakhir berakhir (06:59:59).
     */
    function getWeeklyPeriodCloseTimestamp(?string $periodEnd): ?int
    {
        if (empty($periodEnd)) {
            return null;
        }
        $tsEnd = strtotime(trim((string) $periodEnd));
        if (!$tsEnd) {
            return null;
        }
        $closeTs = strtotime(date('Y-m-d', $tsEnd) . ' +1 day 07:00:00');
        return $closeTs ?: null;
    }
}

if (!function_exists('isWeeklyPeriodClosed')) {
    /**
     * True jika periode mingguan sudah melewati batas tutup (period_end + 1 hari 07:00:00 WIB).
     */
    function isWeeklyPeriodClosed(?string $periodEnd, ?int $nowTs = null): bool
    {
        $closeTs = getWeeklyPeriodCloseTimestamp($periodEnd);
        if ($closeTs === null) {
            return true;
        }
        $curr = ($nowTs !== null) ? $nowTs : time();
        return $curr >= $closeTs;
    }
}

if (!function_exists('formatWeeklyPeriodOpenTime')) {
    /**
     * Format label waktu dibukanya Weekly Approval (misal: "08 Nov 2026 07:00 WIB").
     */
    function formatWeeklyPeriodOpenTime(?string $periodEnd): string
    {
        $closeTs = getWeeklyPeriodCloseTimestamp($periodEnd);
        if ($closeTs === null) {
            return '-';
        }
        return date('d M Y 07:00', $closeTs) . ' WIB';
    }
}

if (!function_exists('validateInputChecksheetDate')) {
    /**
     * Validasi tanggal header checksheet berdasarkan jam server (Asia/Jakarta).
     * - Admin (isAdmin = true): bebas memilih tanggal valid apa saja (maju atau mundur).
     * - Non-Admin (semua user selain Admin): dibatasi strictly H-1 (kemarin) s/d hari ini.
     *
     * @return array{valid:bool, date:string, min:string, max:string, error:?string}
     */
    function validateInputChecksheetDate(?string $inputDate, bool $isAdmin = false): array
    {
        $today     = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $raw       = trim((string) $inputDate);

        if ($raw === '') {
            $raw = $today;
        }

        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $raw, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return [
                'valid' => false,
                'date'  => $today,
                'min'   => $yesterday,
                'max'   => $today,
                'error' => 'GAGAL: Format atau nilai tanggal input tidak valid.',
            ];
        }

        if ($isAdmin) {
            return [
                'valid' => true,
                'date'  => $raw,
                'min'   => $yesterday,
                'max'   => $today,
                'error' => null,
            ];
        }

        if ($raw > $today) {
            return [
                'valid' => false,
                'date'  => $today,
                'min'   => $yesterday,
                'max'   => $today,
                'error' => 'GAGAL: Tanggal input tidak boleh diatur maju dari hari ini (' . date('d/m/Y', strtotime($today)) . ').',
            ];
        }

        if ($raw < $yesterday) {
            return [
                'valid' => false,
                'date'  => $today,
                'min'   => $yesterday,
                'max'   => $today,
                'error' => 'GAGAL: Tanggal input hanya boleh mundur maksimal H-1 (' . date('d/m/Y', strtotime($yesterday)) . ') s/d hari ini (' . date('d/m/Y', strtotime($today)) . ').',
            ];
        }

        return [
            'valid' => true,
            'date'  => $raw,
            'min'   => $yesterday,
            'max'   => $today,
            'error' => null,
        ];
    }
}