<?php

namespace App\Libraries;

/**
 * Helper terpusat untuk Blok Sub-Matriks Menyamping (Multi-Kolom) pada Startup Menurun.
 * Digunakan bersama oleh Form Builder Visual, Form Input Operator, History, Export Excel, dan Hardcode Generator.
 */
class SubMatrixHelper
{
    /**
     * Parse konfigurasi matrix_config dari sebuah node form_parameters.
     * Mengembalikan array terstruktur jika node ini adalah Blok Sub-Matriks valid, atau null jika bukan.
     */
    public static function parseConfig($node): ?array
    {
        if (!is_array($node)) {
            return null;
        }
        $raw = $node['matrix_config'] ?? null;
        if (empty($raw)) {
            return null;
        }
        $cfg = is_string($raw) ? json_decode($raw, true) : $raw;
        if (!is_array($cfg) || empty($cfg['columns']) || !is_array($cfg['columns'])) {
            return null;
        }

        $columns   = [];
        $hasGroups = false;
        foreach (array_values($cfg['columns']) as $idx => $col) {
            if (!is_array($col)) {
                continue;
            }
            $label = trim((string)($col['label'] ?? ''));
            if ($label === '') {
                $label = 'Col ' . ($idx + 1);
            }
            $group = trim((string)($col['group'] ?? ''));
            if ($group !== '') {
                $hasGroups = true;
            }
            $key = trim((string)($col['key'] ?? ''));
            if ($key === '') {
                $key = 'c' . ($idx + 1);
            }
            $tipe = trim((string)($col['tipe_input'] ?? 'number'));
            if (!in_array($tipe, ['number', 'text', 'dropdown_ok_ng', 'dropdown_custom', 'date', 'time', 'textarea'], true)) {
                $tipe = 'number';
            }
            $columns[] = [
                'key'           => $key,
                'group'         => $group,
                'label'         => $label,
                'tipe_input'    => $tipe,
                'opsi_dropdown' => $col['opsi_dropdown'] ?? '',
                'step_value'    => !empty($col['step_value']) ? (string)$col['step_value'] : 'any',
                'is_required'   => !empty($col['is_required']) ? 1 : 0,
            ];
        }

        if (empty($columns)) {
            return null;
        }

        return [
            'columns'     => $columns,
            'col_count'   => count($columns),
            'has_groups'  => $hasGroups,
            'header_rows' => $hasGroups ? 2 : 1,
            'std_header'  => trim((string)($cfg['std_header'] ?? '')),
        ];
    }

    public static function isSubMatrixNode($node): bool
    {
        return self::parseConfig($node) !== null;
    }

    public static function gcd(int $a, int $b): int
    {
        $a = abs($a);
        $b = abs($b);
        while ($b !== 0) {
            $t = $a % $b;
            $a = $b;
            $b = $t;
        }
        return max(1, $a);
    }

    public static function lcm(int $a, int $b): int
    {
        if ($a <= 0 || $b <= 0) {
            return max(1, $a, $b);
        }
        return (int)(($a * $b) / self::gcd($a, $b));
    }

    /**
     * Hitung kedalaman kolom kiri (Item + Standard) untuk pohon Startup Menurun.
     * Blok Sub-Matriks selalu dihitung kedalaman 2 (Induk + Nama Baris Sub-Matriks) agar sel level-3 tidak menambah kolom kiri.
     */
    public static function getStartupSubtreeDepth(array $node): int
    {
        if (self::isSubMatrixNode($node)) {
            return 2;
        }
        if (empty($node['children'])) {
            return 1;
        }
        $max = 0;
        foreach ($node['children'] as $ch) {
            $d = self::getStartupSubtreeDepth($ch);
            if ($d > $max) {
                $max = $d;
            }
        }
        return $max + 1;
    }

    /**
     * Hitung jumlah baris visual (untuk rowspan No & Induk) di Startup Menurun.
     */
    public static function countStartupVisualRows(array $node): int
    {
        $cfg = self::parseConfig($node);
        if ($cfg !== null) {
            $rowCount = !empty($node['children']) ? count($node['children']) : 1;
            return $cfg['header_rows'] + $rowCount;
        }
        if (empty($node['children'])) {
            return 1;
        }
        $sum = 0;
        foreach ($node['children'] as $ch) {
            $sum += self::countStartupVisualRows($ch);
        }
        return max(1, $sum);
    }

    /**
     * Analisa seluruh tree Startup Menurun untuk menentukan total colspan kolom Data (kanan).
     */
    public static function analyzeStartupLayout(array $treeParams, bool $hasSplitAbc = false): array
    {
        $widths = [];
        $hasSubMatrix = false;

        $walk = function (array $nodes) use (&$walk, &$widths, &$hasSubMatrix): void {
            foreach ($nodes as $n) {
                $cfg = self::parseConfig($n);
                if ($cfg !== null) {
                    $hasSubMatrix = true;
                    $widths[$cfg['col_count']] = true;
                } elseif (!empty($n['children'])) {
                    $walk($n['children']);
                }
            }
        };
        $walk($treeParams);

        $maxMatrixCols = !empty($widths) ? max(array_keys($widths)) : 0;

        if (!$hasSubMatrix) {
            $dataSpan = $hasSplitAbc ? 3 : 1;
        } else {
            $spanCandidates = array_keys($widths);
            if ($hasSplitAbc) {
                $spanCandidates[] = 3;
            }
            $spanLcm = 1;
            foreach ($spanCandidates as $w) {
                $spanLcm = self::lcm($spanLcm, (int)$w);
            }
            // Gunakan KPK jika <= 24 agar semua sub-matriks sejajar sempurna; selain itu pakai lebar terbesar
            $dataSpan = ($spanLcm <= 24) ? $spanLcm : max($spanCandidates);
        }

        return [
            'has_sub_matrix'  => $hasSubMatrix,
            'max_matrix_cols' => $maxMatrixCols,
            'data_span'       => max(1, $dataSpan),
        ];
    }

    /**
     * Bagi $totalDataSpan secara merata ke $colCount kolom sehingga jumlah colspan selalu persis == $totalDataSpan.
     *
     * @return int[]
     */
    public static function calcCellSpans(int $colCount, int $totalDataSpan): array
    {
        $colCount      = max(1, $colCount);
        $totalDataSpan = max($colCount, $totalDataSpan);
        $base          = intdiv($totalDataSpan, $colCount);
        $rem           = $totalDataSpan % $colCount;
        $spans         = [];
        for ($i = 0; $i < $colCount; $i++) {
            $spans[] = $base + ($i >= ($colCount - $rem) ? 1 : 0);
        }
        return $spans;
    }

    /**
     * Susun baris header 2 tingkat (Tier 1: Grup seperti LD / MS 1 / MS 2 / PD; Tier 2: Head A / Head B)
     * atau 1 tingkat (jika tidak ada grup).
     */
    public static function buildHeaderTiers(array $cfg, int $totalDataSpan): array
    {
        $columns   = $cfg['columns'];
        $cellSpans = self::calcCellSpans(count($columns), $totalDataSpan);

        if (!$cfg['has_groups']) {
            $tier1 = [];
            foreach ($columns as $i => $col) {
                $tier1[] = [
                    'label'   => $col['label'],
                    'colspan' => $cellSpans[$i],
                    'rowspan' => 1,
                    'col'     => $col,
                ];
            }
            return [
                'has_groups' => false,
                'cell_spans' => $cellSpans,
                'tier1'      => $tier1,
                'tier2'      => [],
            ];
        }

        $tier1 = [];
        $tier2 = [];
        $count = count($columns);
        $i = 0;
        while ($i < $count) {
            $grp = $columns[$i]['group'];
            if ($grp === '') {
                $tier1[] = [
                    'label'   => $columns[$i]['label'],
                    'colspan' => $cellSpans[$i],
                    'rowspan' => 2,
                    'col'     => $columns[$i],
                ];
                $i++;
                continue;
            }
            $spanSum = $cellSpans[$i];
            $tier2[] = [
                'label'   => $columns[$i]['label'],
                'colspan' => $cellSpans[$i],
                'col'     => $columns[$i],
            ];
            $j = $i + 1;
            while ($j < $count && $columns[$j]['group'] === $grp) {
                $spanSum += $cellSpans[$j];
                $tier2[] = [
                    'label'   => $columns[$j]['label'],
                    'colspan' => $cellSpans[$j],
                    'col'     => $columns[$j],
                ];
                $j++;
            }
            $tier1[] = [
                'label'   => $grp,
                'colspan' => $spanSum,
                'rowspan' => 1,
                'col'     => null,
            ];
            $i = $j;
        }

        return [
            'has_groups' => true,
            'cell_spans' => $cellSpans,
            'tier1'      => $tier1,
            'tier2'      => $tier2,
        ];
    }

    /**
     * Petakan anak-anak sel pada sebuah baris Sub-Matriks ke urutan kolom $columns.
     *
     * @return array<int, array|null>
     */
    public static function mapRowCells(array $rowNode, array $columns): array
    {
        $children = (!empty($rowNode['children']) && is_array($rowNode['children'])) ? array_values($rowNode['children']) : [];
        $byKey    = [];
        foreach ($children as $ch) {
            $pg = trim((string)($ch['posisi_grid'] ?? ''));
            if ($pg !== '' && !isset($byKey[$pg])) {
                $byKey[$pg] = $ch;
            }
        }

        $mapped = [];
        foreach ($columns as $idx => $col) {
            $k = $col['key'];
            if (isset($byKey[$k])) {
                $mapped[$idx] = $byKey[$k];
            } elseif (isset($children[$idx])) {
                $mapped[$idx] = $children[$idx];
            } else {
                $mapped[$idx] = null;
            }
        }
        return $mapped;
    }

    /**
     * Label ringkas gabungan grup + sub kolom (contoh: "LD - Head A" atau "In side").
     */
    public static function fullColLabel(array $col): string
    {
        $g = trim((string)($col['group'] ?? ''));
        $l = trim((string)($col['label'] ?? ''));
        return $g !== '' ? ($g . ' - ' . $l) : $l;
    }
}
