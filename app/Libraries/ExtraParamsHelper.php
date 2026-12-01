<?php

namespace App\Libraries;

/**
 * Helper terpusat untuk penyimpanan parameter UNLIMITED (Hybrid Native + JSON Overflow).
 * - Kolom par001..par046 (Startup), par001..par045 (Production), par001..par042 (Foregoing)
 *   tetap disimpan di kolom native tabel masing-masing agar 100% kompatibel dengan legacy.
 * - Parameter di atas batas native (par047+, dst.) otomatis dikemas ke kolom JSON `extra_params`
 *   saat disimpan, dan otomatis dibuka (hydrate) kembali ke array baris saat dibaca.
 */
class ExtraParamsHelper
{
    public static function nativeMaxPar(string $table): int
    {
        $tbl = strtolower(trim($table));
        if ($tbl === 'startup') {
            return 46;
        }
        if ($tbl === 'production') {
            return 45;
        }
        if ($tbl === 'foregoing') {
            return 42;
        }
        return 46;
    }

    public static function normalizeParKey(int $num): string
    {
        return 'par' . str_pad((string)$num, 3, '0', STR_PAD_LEFT);
    }

    public static function decodeExtra($raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }
        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Kumpulkan semua field parXXX (tak terbatas nomornya) dari request POST/GET.
     * Mendukung pasangan dropdown satuan (`parXXX_val` + `parXXX_unit`) serta suffix (`a`, `b`, `c`, dst.).
     *
     * @param mixed       $request   CodeIgniter IncomingRequest
     * @param string|null $suffix    Suffix blok ('a', 'b', 'c', ...) atau null
     * @param bool        $allowBare Apakah fallback ke field tanpa suffix (parXXX) diizinkan
     * @return array<string, mixed>  Map ['par001' => val, 'par047' => val, ...]
     */
    public static function collectPostedParams($request, ?string $suffix = null, bool $allowBare = true): array
    {
        $rawPost = (array)$request->getPost();
        $rawGet  = (array)$request->getGet();
        $source  = !empty($rawPost) ? $rawPost : $rawGet;
        if (!empty($rawPost) && !empty($rawGet)) {
            $source = array_merge($rawGet, $rawPost);
        }

        $sfx = $suffix !== null ? strtolower(trim($suffix)) : '';
        $foundNums = [];

        foreach ($source as $k => $_v) {
            if (preg_match('/^par(\d+)(?:([a-z]))?(?:_(?:val|unit))?$/i', (string)$k, $m)) {
                $num = (int)$m[1];
                if ($num >= 1) {
                    $foundNums[$num] = true;
                }
            }
        }

        if (empty($foundNums)) {
            return [];
        }

        ksort($foundNums, SORT_NUMERIC);
        $result = [];

        foreach (array_keys($foundNums) as $num) {
            $key = self::normalizeParKey($num);
            $val = null;
            $hasVal = false;

            if ($sfx !== '') {
                $kSfx = $key . $sfx;
                if (array_key_exists($kSfx, $source)) {
                    $val = $source[$kSfx];
                    $hasVal = true;
                }
                if ((!$hasVal || $val === null || trim((string)$val) === '') && array_key_exists($kSfx . '_val', $source)) {
                    $rn = str_replace(',', '.', trim((string)$source[$kSfx . '_val']));
                    $ru = trim((string)($source[$kSfx . '_unit'] ?? ''));
                    if ($rn !== '') {
                        $val = $ru !== '' ? ($rn . ' ' . $ru) : $rn;
                        $hasVal = true;
                    }
                }
            }

            if (!$hasVal && $allowBare) {
                if (array_key_exists($key, $source)) {
                    $val = $source[$key];
                    $hasVal = true;
                }
                if ((!$hasVal || $val === null || trim((string)$val) === '') && array_key_exists($key . '_val', $source)) {
                    $rn = str_replace(',', '.', trim((string)$source[$key . '_val']));
                    $ru = trim((string)($source[$key . '_unit'] ?? ''));
                    if ($rn !== '') {
                        $val = $ru !== '' ? ($rn . ' ' . $ru) : $rn;
                        $hasVal = true;
                    }
                }
            }

            if ($hasVal) {
                $result[$key] = $val;
            }
        }

        return $result;
    }

    /**
     * Kemas data baris sebelum insert/update ke DB:
     * - parXXX <= nativeMax tetap di kolom native
     * - parXXX > nativeMax dipindah ke JSON `extra_params` (digabung dengan extra lama bila ada)
     */
    public static function packForSave(array $data, string $table, $existingExtraRaw = null): array
    {
        $nativeMax = self::nativeMaxPar($table);
        $extraMap  = self::decodeExtra($existingExtraRaw);

        if (isset($data['extra_params'])) {
            $incomingExtra = self::decodeExtra($data['extra_params']);
            foreach ($incomingExtra as $ek => $ev) {
                if ($ev !== null) {
                    $extraMap[$ek] = $ev;
                }
            }
        }

        foreach (array_keys($data) as $k) {
            if (!preg_match('/^par(\d+)$/i', (string)$k, $m)) {
                continue;
            }
            $num = (int)$m[1];
            if ($num === 0) {
                continue;
            }
            if ($num > $nativeMax) {
                $normKey = self::normalizeParKey($num);
                $val     = $data[$k];
                if ($val !== null) {
                    $strVal = is_string($val) ? trim($val) : $val;
                    if ($strVal === '') {
                        unset($extraMap[$normKey]);
                    } else {
                        $extraMap[$normKey] = $val;
                    }
                }
                unset($data[$k]);
            }
        }

        $data['extra_params'] = !empty($extraMap)
            ? json_encode($extraMap, JSON_UNESCAPED_UNICODE)
            : null;

        return $data;
    }

    /**
     * Buka kolom JSON `extra_params` kembali ke array baris sehingga bisa diakses langsung
     * sebagai $row['par047'], $row['par048'], dst. secara transparan.
     */
    public static function hydrateRow(array $row): array
    {
        if (empty($row['extra_params'])) {
            return $row;
        }
        $extra = self::decodeExtra($row['extra_params']);
        foreach ($extra as $k => $v) {
            if (!array_key_exists($k, $row) || $row[$k] === null || $row[$k] === '') {
                $row[$k] = $v;
            }
        }
        return $row;
    }

    /**
     * Hydrate banyak baris sekaligus.
     */
    public static function hydrateRows(array $rows): array
    {
        if (empty($rows)) {
            return $rows;
        }
        foreach ($rows as $idx => $r) {
            if (is_array($r)) {
                $rows[$idx] = self::hydrateRow($r);
            }
        }
        return $rows;
    }
}
