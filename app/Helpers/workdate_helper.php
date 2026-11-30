<?php

if (!function_exists('calculateWorkDate')) {
    /**
     * Menghitung Tanggal Operasional Kerja (work_date).
     * Jam kerja Shift C (Malam) adalah 23:20 s/d 07:00 WIB.
     * Jika checksheet diinput antara pukul 00:00:00 s/d 07:59:59 (dini hari s/d selesai serah terima shift),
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

        // Jika Shift C dan waktu input antara 00:00:00 s/d 07:59:59 (dini hari s/d pergantian shift)
        if (($shiftStr === 'C' || $shiftStr === '3') && $hour < 8) {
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
        $createdAt = trim((string)($record['created_at'] ?? ''));
        $workDate = trim((string)($record['work_date'] ?? ''));

        // Jika Shift C dini hari (< 08:00) dan work_date belum mundur ke H-1 (masih NULL atau sama dengan tanggal created_at)
        if (!empty($createdAt) && ($shift === 'C' || $shift === '3')) {
            $tsCreated = strtotime($createdAt);
            if ($tsCreated && (int)date('H', $tsCreated) < 8) {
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
            WHEN ({$p}`shift` = 'C' OR {$p}`shift` = '3') AND TIME({$p}`created_at`) < '08:00:00' AND ({$p}`work_date` IS NULL OR {$p}`work_date` = DATE({$p}`created_at`))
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
     * - Shift A: 07:01 s/d 15:40
     * - Shift B: 15:41 s/d 23:20
     * - Shift C: 23:21 s/d 07:00 (lintas hari)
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

        // 07:01 s/d 15:40 => Shift A
        if ($hi >= '07:01' && $hi <= '15:40') {
            return 'A';
        }
        // 15:41 s/d 23:20 => Shift B
        if ($hi >= '15:41' && $hi <= '23:20') {
            return 'B';
        }
        // 23:21 s/d 07:00 => Shift C
        return 'C';
    }
}