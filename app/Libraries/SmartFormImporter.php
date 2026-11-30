<?php

namespace App\Libraries;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

/**
 * Smart Multi-Format Checksheet Importer (CSV, Excel .xlsx/.xls, & PDF .pdf)
 * Mampu membaca baik:
 * 1) Template Resmi Form Builder (urutan, parent_urutan, nama_parameter, ...)
 * 2) Dokumen Checksheet Mentah Pabrik (kop dokumen, sel merged berjenjang,
 *    simbol Foxconn * / @ / Σ / #, aturan Shift A harian, Keterangan SOP,
 *    hingga tabel Referensi Standar Varian Model/Chip).
 */
class SmartFormImporter
{
    /**
     * Ekstrak file upload (.csv, .txt, .xlsx, .xls, .pdf) menjadi draft terstruktur siap preview/simpan.
     */
    public function parseUploadedFile(string $filePath, string $ext, string $kategoriForm = 'startup'): array
    {
        $ext = strtolower(trim($ext));
        $shiftMergeMap = []; // rowIndex => 'shift_a' | 'all' dari geometri merge Excel

        if (in_array($ext, ['xlsx', 'xls', 'ods'], true)) {
            [$grid, $shiftMergeMap] = $this->readSpreadsheetGrid($filePath);
            $sourceType = 'excel';
        } elseif ($ext === 'pdf') {
            $grid = $this->readPdfGrid($filePath);
            $sourceType = 'pdf';
        } else {
            $grid = $this->readCsvGrid($filePath);
            $sourceType = 'csv';
        }

        if (empty($grid)) {
            throw new \RuntimeException(
                $ext === 'pdf'
                    ? 'Tidak ditemukan teks tabel yang dapat dibaca di dalam PDF ini (kemungkinan PDF hasil scan gambar murni tanpa teks digital). Silakan gunakan file Excel (.xlsx/.xls) atau CSV.'
                    : 'Isi file kosong atau tidak dapat dibaca!'
            );
        }

        // Cek apakah ini Template Resmi Form Builder
        $templateHeaderIdx = $this->detectTemplateHeaderRow($grid);
        if ($templateHeaderIdx !== null) {
            return $this->parseTemplateGrid($grid, $templateHeaderIdx, $sourceType);
        }

        // Jika bukan template resmi -> Jalankan Smart Raw Factory Checksheet Parser!
        return $this->parseRawFactoryGrid($grid, $kategoriForm, $sourceType, $shiftMergeMap);
    }

    /**
     * Baca CSV secara akurat menggunakan fgetcsv() agar sel multiline ("...\n...") tidak pecah!
     */
    public function readCsvGrid(string $filePath): array
    {
        $raw = (string) @file_get_contents($filePath);
        if (trim($raw) === '') {
            return [];
        }
        if (substr($raw, 0, 3) === "\xEF\xBB\xBF") {
            $raw = substr($raw, 3);
        }

        // Deteksi delimiter terbaik dari beberapa baris awal
        $sampleLines = array_slice(preg_split("/\r\n|\n|\r/", $raw), 0, 18);
        $delimiters  = [',', ';', "\t", '|'];
        $bestDelim   = ',';
        $bestScore   = -1;

        foreach ($delimiters as $d) {
            $score = 0;
            foreach ($sampleLines as $sl) {
                if (trim($sl) === '') continue;
                $c = count(str_getcsv($sl, $d));
                if ($c > 1) {
                    $score += $c;
                }
            }
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestDelim = $d;
            }
        }

        $fp = fopen('php://temp', 'r+');
        fwrite($fp, $raw);
        rewind($fp);

        $grid = [];
        while (($row = fgetcsv($fp, 0, $bestDelim)) !== false) {
            if ($row === [null]) continue;
            $cleaned = array_map(fn($v) => $this->cleanCellText((string)($v ?? '')), $row);
            $grid[]  = $cleaned;
        }
        fclose($fp);

        return $grid;
    }

    /**
     * Baca Excel (.xlsx / .xls) Sheet Pertama lengkap dengan deteksi Merged Cells!
     */
    private function readSpreadsheetGrid(string $filePath): array
    {
        $spreadsheet = IOFactory::load($filePath);
        $sheet       = $spreadsheet->getSheet(0);
        $highestRow  = min(400, (int) $sheet->getHighestDataRow());
        $highestCol  = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());
        $highestCol  = min(60, max(1, $highestCol));

        $grid = [];
        for ($r = 1; $r <= $highestRow; $r++) {
            $rowArr = [];
            for ($c = 1; $c <= $highestCol; $c++) {
                $colLetter = Coordinate::stringFromColumnIndex($c);
                $val       = $sheet->getCell($colLetter . $r)->getFormattedValue();
                $rowArr[]  = $this->cleanCellText((string)($val ?? ''));
            }
            $grid[] = $rowArr;
        }

        // Proses Merge Ranges:
        // 1) Forward-fill vertikal pada kolom kiri (hierarki parameter/standar)
        // 2) Deteksi merge horizontal >= 3 kolom pada area pengisian shift kanan (1x/hari Shift A!)
        $shiftMergeMap = [];
        foreach ($sheet->getMergeCells() as $range) {
            [$startCell, $endCell] = Coordinate::splitRange($range)[0];
            [$c1, $r1] = Coordinate::coordinateFromString($startCell);
            [$c2, $r2] = Coordinate::coordinateFromString($endCell);
            $col1 = Coordinate::columnIndexFromString($c1);
            $col2 = Coordinate::columnIndexFromString($c2);

            if ($r1 > $highestRow) continue;
            $r2 = min($highestRow, $r2);

            $topVal = $grid[$r1 - 1][$col1 - 1] ?? '';

            // Jika merge vertikal di kolom identifikasi kiri (kolom 1..7)
            if ($r2 > $r1 && $col1 <= 7 && $topVal !== '') {
                for ($rr = $r1; $rr <= $r2; $rr++) {
                    if (($grid[$rr - 1][$col1 - 1] ?? '') === '') {
                        $grid[$rr - 1][$col1 - 1] = $topVal;
                    }
                }
            }

            // Jika merge horizontal >= 3 kolom pada area kolom hasil kanan (kolom >= 5) untuk 1 baris item
            if ($r1 === $r2 && $col1 >= 5 && ($col2 - $col1 + 1) === 3 && $topVal === '') {
                $shiftMergeMap[$r1 - 1] = 'shift_a';
            }
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return [$grid, $shiftMergeMap];
    }

    /**
     * Ekstrak teks berkoordinat (X, Y) dari file PDF murni dengan PHP (FlateDecode + BT..ET).
     */
    private function readPdfGrid(string $filePath): array
    {
        $rawPdf = (string) @file_get_contents($filePath);
        if ($rawPdf === '') {
            return [];
        }

        // Ambil ToUnicode CMap sederhana jika tersedia
        $cidMap = $this->extractPdfUnicodeMaps($rawPdf);
        $items  = []; // [['page' => int, 'y' => float, 'x' => float, 'text' => string]]

        $pageIdx = 0;
        if (preg_match_all('/stream[\r\n]+(.*?)[\r\n]*endstream/s', $rawPdf, $mStreams)) {
            foreach ($mStreams[1] as $streamData) {
                $decoded = $this->decompressPdfStream($streamData);
                if ($decoded === '' || strpos($decoded, 'BT') === false) {
                    continue;
                }
                $pageIdx++;
                if (preg_match_all('/BT\b(.*?)\bET/s', $decoded, $btBlocks)) {
                    foreach ($btBlocks[1] as $bt) {
                        $curX = 0.0;
                        $curY = 0.0;
                        $lines = preg_split('/\r\n|\n|\r/', $bt);
                        foreach ($lines as $ln) {
                            $ln = trim($ln);
                            if ($ln === '') continue;

                            if (preg_match('/(-?\d+(?:\.\d+)?)\s+(-?\d+(?:\.\d+)?)\s+(-?\d+(?:\.\d+)?)\s+(-?\d+(?:\.\d+)?)\s+(-?\d+(?:\.\d+)?)\s+(-?\d+(?:\.\d+)?)\s+Tm\b/', $ln, $mTm)) {
                                $curX = (float)$mTm[5];
                                $curY = (float)$mTm[6];
                            } elseif (preg_match('/(-?\d+(?:\.\d+)?)\s+(-?\d+(?:\.\d+)?)\s+T[dD]\b/', $ln, $mTd)) {
                                $curX += (float)$mTd[1];
                                $curY += (float)$mTd[2];
                            }

                            $txt = $this->extractPdfLineText($ln, $cidMap);
                            $txt = $this->cleanCellText($txt);
                            if ($txt !== '') {
                                $items[] = [
                                    'page' => $pageIdx,
                                    'y'    => round($curY, 1),
                                    'x'    => round($curX, 1),
                                    'text' => $txt,
                                ];
                            }
                        }
                    }
                }
            }
        }

        if (empty($items)) {
            return [];
        }

        // Kelompokkan per halaman, lalu urutkan dari atas ke bawah (Y menurun) dan kiri ke kanan (X menaik)
        usort($items, function ($a, $b) {
            if ($a['page'] !== $b['page']) return $a['page'] <=> $b['page'];
            if (abs($a['y'] - $b['y']) > 4.2) return $b['y'] <=> $a['y'];
            return $a['x'] <=> $b['x'];
        });

        $rows = [];
        $currentBucket = [];
        $bucketPage = null;
        $bucketY    = null;

        foreach ($items as $it) {
            if ($bucketPage === null || $it['page'] !== $bucketPage || abs($it['y'] - $bucketY) > 4.2) {
                if (!empty($currentBucket)) {
                    usort($currentBucket, fn($x, $y) => $x['x'] <=> $y['x']);
                    $rows[] = $this->mergeClosePdfRowTokens($currentBucket);
                }
                $currentBucket = [$it];
                $bucketPage    = $it['page'];
                $bucketY       = $it['y'];
            } else {
                $currentBucket[] = $it;
            }
        }
        if (!empty($currentBucket)) {
            usort($currentBucket, fn($x, $y) => $x['x'] <=> $y['x']);
            $rows[] = $this->mergeClosePdfRowTokens($currentBucket);
        }

        return $rows;
    }

    private function mergeClosePdfRowTokens(array $sortedTokens): array
    {
        $cells = [];
        $lastX = null;
        foreach ($sortedTokens as $tk) {
            if ($lastX !== null && ($tk['x'] - $lastX) < 14) {
                $cells[count($cells) - 1] = trim($cells[count($cells) - 1] . ' ' . $tk['text']);
            } else {
                $cells[] = $tk['text'];
            }
            $lastX = $tk['x'] + strlen($tk['text']) * 3.8;
        }
        return $cells;
    }

    private function decompressPdfStream(string $data): string
    {
        $d = @gzuncompress($data);
        if ($d !== false) return $d;
        $d = @gzinflate($data);
        if ($d !== false) return $d;
        if (strlen($data) > 2) {
            $d = @gzinflate(substr($data, 2));
            if ($d !== false) return $d;
        }
        return (strpos($data, 'BT') !== false) ? $data : '';
    }

    private function extractPdfUnicodeMaps(string $rawPdf): array
    {
        $map = [];
        if (preg_match_all('/beginbfchar(.*?)endbfchar/s', $rawPdf, $mChars)) {
            foreach ($mChars[1] as $blk) {
                if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $blk, $pairs, PREG_SET_ORDER)) {
                    foreach ($pairs as $p) {
                        $map[strtoupper($p[1])] = $this->hexToUtf8($p[2]);
                    }
                }
            }
        }
        if (preg_match_all('/beginbfrange(.*?)endbfrange/s', $rawPdf, $mRanges)) {
            foreach ($mRanges[1] as $blk) {
                if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $blk, $triples, PREG_SET_ORDER)) {
                    foreach ($triples as $tr) {
                        $start = hexdec($tr[1]);
                        $end   = hexdec($tr[2]);
                        $dst   = hexdec($tr[3]);
                        $len   = strlen($tr[1]);
                        if (($end - $start) <= 256) {
                            for ($c = $start; $c <= $end; $c++) {
                                $hexKey = strtoupper(str_pad(dechex($c), $len, '0', STR_PAD_LEFT));
                                $map[$hexKey] = mb_chr($dst + ($c - $start), 'UTF-8');
                            }
                        }
                    }
                }
            }
        }
        return $map;
    }

    private function extractPdfLineText(string $ln, array $cidMap): string
    {
        $out = '';
        if (preg_match_all('/\((?:\\\\.|[^\\\\()])*\)|<([0-9A-Fa-f\s]+)>/', $ln, $mTokens)) {
            foreach ($mTokens[0] as $tok) {
                if ($tok[0] === '(') {
                    $inner = substr($tok, 1, -1);
                    $inner = preg_replace_callback('/\\\\([0-7]{1,3}|[nrtbf()\\\\])/', function ($m) {
                        $esc = $m[1];
                        return match ($esc) {
                            'n' => ' ',
                            'r' => ' ',
                            't' => ' ',
                            '(' => '(',
                            ')' => ')',
                            '\\' => '\\',
                            default => chr(octdec($esc)),
                        };
                    }, $inner);
                    $out .= $inner;
                } elseif ($tok[0] === '<') {
                    $hex = strtoupper((string)preg_replace('/\s+/', '', substr($tok, 1, -1)));
                    if (!empty($cidMap) && strlen($hex) % 4 === 0) {
                        for ($i = 0; $i < strlen($hex); $i += 4) {
                            $chunk = substr($hex, $i, 4);
                            $out  .= $cidMap[$chunk] ?? $this->hexToUtf8($chunk);
                        }
                    } elseif (!empty($cidMap) && strlen($hex) % 2 === 0) {
                        for ($i = 0; $i < strlen($hex); $i += 2) {
                            $chunk = substr($hex, $i, 2);
                            $out  .= $cidMap[$chunk] ?? chr(hexdec($chunk));
                        }
                    } else {
                        $out .= $this->hexToUtf8($hex);
                    }
                }
            }
        }
        return $out;
    }

    private function hexToUtf8(string $hex): string
    {
        $hex = preg_replace('/[^0-9A-Fa-f]/', '', $hex);
        if ($hex === '') return '';
        if (strlen($hex) % 4 === 0) {
            $str = '';
            for ($i = 0; $i < strlen($hex); $i += 4) {
                $cp = hexdec(substr($hex, $i, 4));
                if ($cp >= 32) {
                    $str .= mb_chr($cp, 'UTF-8');
                }
            }
            if ($str !== '') return $str;
        }
        $bin = @ hex2bin(strlen($hex) % 2 === 0 ? $hex : ($hex . '0'));
        return $bin !== false ? preg_replace('/[\x00-\x1F]/', ' ', $bin) : '';
    }

    /**
     * Cek apakah 5 baris pertama merupakan header Template Resmi Form Builder.
     */
    private function detectTemplateHeaderRow(array $grid): ?int
    {
        $limit = min(5, count($grid));
        for ($r = 0; $r < $limit; $r++) {
            $norm = array_map(
                fn($h) => strtolower(trim((string)preg_replace('/[^a-zA-Z0-9_]/', '', str_replace([' ', '-'], '_', (string)$h)))),
                $grid[$r]
            );
            $hasNameCol = count(array_intersect($norm, ['nama_parameter', 'parameter_name'])) > 0;
            $hasMetaCol = count(array_intersect($norm, ['parent_urutan', 'tipe_input', 'kolom_db', 'batas_min'])) > 0;
            if ($hasNameCol && $hasMetaCol) {
                return $r;
            }
        }
        return null;
    }

    /**
     * Parse Template Resmi Form Builder menjadi format draft standar.
     */
    private function parseTemplateGrid(array $grid, int $headerIdx, string $sourceType): array
    {
        $headerRow = $grid[$headerIdx];
        $headerMap = [];
        foreach ($headerRow as $idx => $hName) {
            $cleanH = strtolower(trim((string)preg_replace('/[^a-zA-Z0-9_]/', '', str_replace([' ', '-'], '_', (string)$hName))));
            if ($cleanH !== '') {
                $headerMap[$cleanH] = $idx;
            }
        }

        $colKey = function (array $candidates) use ($headerMap): ?int {
            foreach ($candidates as $c) {
                if (isset($headerMap[$c])) return $headerMap[$c];
            }
            return null;
        };

        $idxTableIndex     = $colKey(['table_index', 'tabel', 'table', 'section']);
        $idxUrutan         = $colKey(['urutan', 'no', 'num', 'order']);
        $idxParentUrutan   = $colKey(['parent_urutan', 'parent_no', 'parent_order', 'induk_urutan']);
        $idxParentName     = $colKey(['parent_name', 'parent', 'induk', 'nama_induk']);
        $idxNamaParam      = $colKey(['nama_parameter', 'nama', 'parameter', 'parameter_name', 'item']);
        $idxKolomDb        = $colKey(['kolom_db', 'kolom', 'db_col', 'column', 'par']);
        $idxTipeInput      = $colKey(['tipe_input', 'tipe', 'type', 'input_type']);
        $idxStandarNilai   = $colKey(['standar_nilai', 'standar', 'standard', 'spec']);
        $idxBatasMin       = $colKey(['batas_min', 'min', 'lower_limit']);
        $idxBatasMax       = $colKey(['batas_max', 'max', 'upper_limit']);
        $idxStepValue      = $colKey(['step_value', 'step', 'presisi', 'decimal']);
        $idxRentangGanda   = $colKey(['rentang_ganda', 'dual_range', 'range2']);
        $idxSatuanOpsi     = $colKey(['satuan_opsi', 'satuan', 'unit', 'units']);
        $idxOpsiDropdown   = $colKey(['opsi_dropdown', 'dropdown_opsi', 'options', 'pilihan']);
        $idxTargetEvaluasi = $colKey(['target_evaluasi', 'target_eval', 'target']);
        $idxRumusOtomatis  = $colKey(['rumus_otomatis', 'rumus', 'formula', 'auto_calc']);
        $idxPosisiGrid     = $colKey(['posisi_grid', 'posisi', 'grid_pos', 'pos', 'axis', 'sample']);
        $idxIsReadonly     = $colKey(['is_readonly', 'readonly', 'kunci', 'locked']);
        $idxIsRequired     = $colKey(['is_required', 'required', 'wajib', 'mandatory']);
        $idxIsExclusive    = $colKey(['is_exclusive', 'exclusive', 'gray_out', 'saling_kunci']);
        $idxShiftRule      = $colKey(['shift_rule', 'jadwal_shift', 'shift', 'frekuensi_shift']);
        $idxMatrixConfig   = $colKey(['matrix_config', 'sub_matrix', 'matriks_config']);

        $items = [];
        $autoOrder = 1;

        for ($r = $headerIdx + 1; $r < count($grid); $r++) {
            $rowCols = $grid[$r];
            $getVal  = fn($idx) => ($idx !== null && isset($rowCols[$idx])) ? trim((string)$rowCols[$idx]) : '';

            $namaParam = $getVal($idxNamaParam);
            if ($namaParam === '') continue;

            $urutan = $getVal($idxUrutan);
            if ($urutan === '') $urutan = (string)$autoOrder;
            $autoOrder++;

            $rawMin   = str_replace(',', '.', $getVal($idxBatasMin));
            $rawMax   = str_replace(',', '.', $getVal($idxBatasMax));
            $shiftVal = strtolower($getVal($idxShiftRule) ?: 'all');
            if (!in_array($shiftVal, ['all', 'split_abc', 'shift_a', 'shift_ab', 'shift_bc'], true)) {
                $shiftVal = 'all';
            }

            $items[] = [
                'table_index'     => (int)($getVal($idxTableIndex) ?: 1),
                'urutan'          => $urutan,
                'parent_urutan'   => $getVal($idxParentUrutan),
                'parent_name'     => $getVal($idxParentName),
                'nama_parameter'  => $namaParam,
                'kolom_db'        => $getVal($idxKolomDb),
                'tipe_input'      => strtolower($getVal($idxTipeInput)),
                'standar_nilai'   => $getVal($idxStandarNilai),
                'batas_min'       => ($rawMin !== '' && is_numeric($rawMin)) ? (float)$rawMin : null,
                'batas_max'       => ($rawMax !== '' && is_numeric($rawMax)) ? (float)$rawMax : null,
                'step_value'      => $getVal($idxStepValue) ?: 'any',
                'rentang_ganda'   => $getVal($idxRentangGanda),
                'satuan_opsi'     => $getVal($idxSatuanOpsi),
                'opsi_dropdown'   => $getVal($idxOpsiDropdown),
                'target_evaluasi' => $getVal($idxTargetEvaluasi),
                'rumus_otomatis'  => $getVal($idxRumusOtomatis),
                'posisi_grid'     => $getVal($idxPosisiGrid) ?: null,
                'is_readonly'     => in_array(strtolower($getVal($idxIsReadonly)), ['1', 'true', 'yes', 'ya'], true) ? 1 : 0,
                'is_required'     => in_array(strtolower($getVal($idxIsRequired)), ['1', 'true', 'yes', 'ya'], true) ? 1 : 0,
                'is_exclusive'    => in_array(strtolower($getVal($idxIsExclusive)), ['1', 'true', 'yes', 'ya'], true) ? 1 : 0,
                'shift_rule'      => $shiftVal,
                'matrix_config'   => $getVal($idxMatrixConfig) ?: null,
            ];
        }

        return [
            'format_detected' => 'template_form_builder',
            'source_type'     => $sourceType,
            'items'           => $items,
            'catatan_sop'     => null,
            'preset_config'   => null,
        ];
    }

    /**
     * SMART PARSER DOKUMEN CHECKSHEET MENTAH PABRIK (CSV / EXCEL / PDF)
     */
    private function parseRawFactoryGrid(array $grid, string $kategoriForm, string $sourceType, array $shiftMergeMap = []): array
    {
        $totalRows = count($grid);

        // 1. Deteksi petunjuk aturan Shift dari Kop Dokumen (contoh: "No 1 ~ 3 satu kali/hari awal shift A")
        $shiftHintByNo = [];
        for ($r = 0; $r < min(20, $totalRows); $r++) {
            $joined = implode(' ', array_filter($grid[$r]));
            if (preg_match('/No\.?\s*(\d+)\s*[~\-s\/d]+\s*(\d+)[^,;\n]*(shift\s*a|satu\s*kali\s*\/\s*hari|1\s*x\s*\/\s*hari)/i', $joined, $mSh)) {
                $fromNo = (int)$mSh[1];
                $toNo   = (int)$mSh[2];
                for ($n = $fromNo; $n <= $toNo; $n++) {
                    $shiftHintByNo[$n] = 'shift_a';
                }
            }
        }

        // 2. Cari baris Header Tabel Utama
        $headerRowIdx = null;
        for ($r = 0; $r < min(45, $totalRows); $r++) {
            $lineLower = strtolower(implode(' | ', array_filter($grid[$r])));
            if (
                strpos($lineLower, 'start up check item') !== false ||
                strpos($lineLower, 'startup check item') !== false ||
                strpos($lineLower, 'check item') !== false ||
                strpos($lineLower, 'inspection item') !== false ||
                (preg_match('/\bno\.?\b/', $lineLower) && (strpos($lineLower, 'standard') !== false || strpos($lineLower, 'parameter') !== false || strpos($lineLower, 'spesifikasi') !== false))
            ) {
                $headerRowIdx = $r;
                break;
            }
        }

        if ($headerRowIdx === null) {
            $headerRowIdx = 0;
        }

        // Tentukan batas kolom hierarki kiri (sebelum kolom tanggal/shift seperti "Sen - Shift A" atau "Hasil Start Up Check")
        $headerCells = $grid[$headerRowIdx];
        $maxHierarchyCol = count($headerCells) - 1;
        foreach ($headerCells as $cIdx => $hTxt) {
            $hl = strtolower(trim($hTxt));
            if ($cIdx >= 2 && (
                preg_match('/^(sen|sel|rab|kam|jum|sab|min)\b/', $hl) ||
                strpos($hl, 'shift') !== false ||
                strpos($hl, 'hasil') !== false ||
                strpos($hl, 'data') !== false ||
                strpos($hl, 'result') !== false ||
                strpos($hl, 'date') !== false ||
                strpos($hl, 'tanggal') !== false
            )) {
                $maxHierarchyCol = $cIdx - 1;
                break;
            }
        }
        $maxHierarchyCol = max(1, min(8, $maxHierarchyCol));

        // Deteksi apakah kolom pertama adalah kolom "No"
        $firstColHdr = strtolower(trim($headerCells[0] ?? ''));
        $hasNoCol    = ($firstColHdr === 'no' || $firstColHdr === 'no.');

        // 3. Scan baris-baris Body Parameter, Keterangan SOP, & Tabel Referensi Varian
        $bodyStart      = $headerRowIdx + 1;
        $stopIdx        = $totalRows;
        $rawBodyRows    = [];
        $abcStartRowIdx = null;

        for ($r = $bodyStart; $r < $totalRows; $r++) {
            $row      = $grid[$r];
            $nonEmpty = array_values(array_filter($row, fn($v) => $v !== ''));
            if (empty($nonEmpty)) {
                continue;
            }

            $firstTxt  = strtolower($nonEmpty[0]);
            $joinedRow = strtolower(implode(' ', array_slice($nonEmpty, 0, 4)));

            // Stop jika sudah menyentuh blok Keterangan, Referensi, Daftar Perubahan, atau duplikat Kop PT. FOXCONN
            if (
                preg_match('/^(keterangan|catatan\s*:?|referensi|daftar\s+perubahan|riwayat\s+revisi|pt\.?\s*foxconn)/i', $nonEmpty[0]) ||
                strpos($joinedRow, 'daftar perubahan dokumen') !== false ||
                strpos($joinedRow, 'referensi bonding') !== false
            ) {
                $stopIdx = $r;
                break;
            }

            // Catat posisi baris pemisah A | B | C (jika ada di tengah tabel seperti FF-WB-009)
            if ($this->isShiftAbcHeaderRow($nonEmpty)) {
                if ($r > $headerRowIdx + 2 && $abcStartRowIdx === null) {
                    $abcStartRowIdx = $r;
                }
                continue;
            }

            // Lewati baris sub-header kalender / shift (Tanggal, Sen/Sel/Rab)
            if (
                strpos($joinedRow, 'tanggal (dd') !== false ||
                preg_match('/^(sen|sel|rab|kam|jum|sab|min)\s*,/', $firstTxt)
            ) {
                continue;
            }

            // Lewati baris footer sistem yang sudah otomatis dihandle oleh CMS (Operator, Checked, Status Approval)
            // Catatan: "Time"/"Waktu" hanya dianggap footer jika berada di kolom 0 (kiri paling tepi), BUKAN sub-baris "TIME" pada parameter bonding (POWER / TIME / FORCE)!
            $firstCellCol0 = trim((string)($row[0] ?? ''));
            if (preg_match('/^(operator|checked|diperiksa|approved|status\s*approval|paraf)$/i', trim($nonEmpty[0]))) {
                continue;
            }
            if ($firstCellCol0 !== '' && preg_match('/^(time|waktu)$/i', $firstCellCol0)) {
                continue;
            }

            $rawBodyRows[] = ['rowIdx' => $r, 'cells' => $row];
        }

        // 4. Bangun Pohon Parameter Rekursif (Mendukung Forward-Fill Merged Cells 2 s/d 5 Tingkat & Sub-Matriks Multi-Kolom!)
        $nodesByKey  = []; // pathKey => index in $items
        $items       = [];
        $nextUrutan  = 1;
        $prevHierarchy = [];
        $activeItemNo  = null;
        $dataStartCol  = $maxHierarchyCol + 1;
        $rawBodyCount  = count($rawBodyRows);

        for ($bIdx = 0; $bIdx < $rawBodyCount; $bIdx++) {
            $bEntry = $rawBodyRows[$bIdx];
            $rIdx   = $bEntry['rowIdx'];
            $cells  = $bEntry['cells'];

            $rawNo = $hasNoCol ? trim($cells[0] ?? '') : '';
            $startC = $hasNoCol ? 1 : 0;

            // Ambil sel-sel pada area kolom hierarki kiri
            $rawLevels = [];
            for ($c = $startC; $c <= $maxHierarchyCol; $c++) {
                $rawLevels[] = trim($cells[$c] ?? '');
            }

            // Jika seluruh kolom kiri kosong, lewati
            if ($rawNo === '' && empty(array_filter($rawLevels, fn($v) => $v !== ''))) {
                continue;
            }

            // Normalisasi nomor item (misal "5.0" -> 5)
            $itemNoInt = null;
            if ($rawNo !== '' && is_numeric($rawNo)) {
                $itemNoInt    = (int) round((float)$rawNo);
                $activeItemNo = $itemNoInt;
            }

            // Deteksi baris terjemahan/subjudul murni ber-tanda kurung, mis. "(Pemeriksaan rute gold wire)"
            $nonEmptyLvlIndices = [];
            foreach ($rawLevels as $li => $lv) {
                if ($lv !== '') $nonEmptyLvlIndices[] = $li;
            }
            if ($rawNo === '' && count($nonEmptyLvlIndices) === 1 && $nonEmptyLvlIndices[0] === 0 && preg_match('/^\*?[\(\[].+[\)\]]$/u', $rawLevels[0])) {
                // Baris keterangan bahasa Indonesia di bawah judul item: jangan jadikan item terpisah!
                continue;
            }

            // Deteksi Sub-Matriks Multi-Kolom (mis. SL-WB-002: LD/MS 1/MS 2/PD + Head A/Head B di sisi kanan!)
            if ($itemNoInt !== null) {
                $nextCells = ($bIdx + 1 < $rawBodyCount) ? $rawBodyRows[$bIdx + 1]['cells'] : [];
                $detectedSubMat = $this->detectSubMatrixHeaders($cells, $nextCells, $dataStartCol);
                if ($detectedSubMat !== null) {
                    $rootItemName = trim($rawLevels[0] ?? '');
                    if ($rootItemName === '') {
                        $rootItemName = trim(implode(' ', array_filter($rawLevels, fn($v) => $v !== '')));
                    }
                    $stdHdrTokens = [];
                    for ($c = 1; $c < count($rawLevels); $c++) {
                        if ($rawLevels[$c] !== '') {
                            $stdHdrTokens[] = $rawLevels[$c];
                        }
                    }
                    $stdHdrLabel = !empty($stdHdrTokens) ? implode(' / ', $stdHdrTokens) : 'Parameter';

                    $smParentUrutan = (string)$nextUrutan++;
                    $smShiftRule = ($activeItemNo !== null && isset($shiftHintByNo[$activeItemNo])) ? $shiftHintByNo[$activeItemNo] : 'all';
                    $smParentIdx = count($items);
                    $smConfigObj = [
                        'std_header' => $stdHdrLabel,
                        'columns'    => $detectedSubMat['columns'],
                    ];
                    $items[] = $this->makeDraftItem(
                        $smParentUrutan,
                        '',
                        $rootItemName,
                        'sub_matrix',
                        '',
                        null,
                        null,
                        $smShiftRule,
                        0,
                        0,
                        'any',
                        null,
                        json_encode($smConfigObj, JSON_UNESCAPED_UNICODE)
                    );

                    // Lewati baris header tier-2 (Head A / Head B) jika terpakai
                    if ($detectedSubMat['consumed_next_row']) {
                        $bIdx++;
                    }

                    // Konsumsi semua sub-baris milik Sub-Matriks ini (SEARCH HEIGHT, SEARCH SPEED, POWER, TIME, FORCE, ...)
                    while ($bIdx + 1 < $rawBodyCount) {
                        $subCells = $rawBodyRows[$bIdx + 1]['cells'];
                        $subNo    = $hasNoCol ? trim($subCells[0] ?? '') : '';
                        if ($subNo !== '' && is_numeric($subNo)) {
                            break; // Mulai item nomor berikutnya!
                        }
                        $subLeft = [];
                        for ($c = $startC; $c <= $maxHierarchyCol; $c++) {
                            $subLeft[] = trim($subCells[$c] ?? '');
                        }
                        $subJoined = trim(implode(' ', array_filter($subLeft, fn($v) => $v !== '')));
                        if ($subJoined === '' || $this->isJudgmentLabel($subJoined) || $this->isNoteLabel($subJoined)) {
                            break;
                        }
                        $bIdx++;

                        // Ambil label baris dari kolom sebelah kanan (kolom Standard), abaikan terjemahan "(Memeriksa...)" di col 0
                        $rowLabel = '';
                        for ($c = 1; $c < count($subLeft); $c++) {
                            if ($subLeft[$c] !== '') {
                                $rowLabel = $subLeft[$c];
                                break;
                            }
                        }
                        if ($rowLabel === '') {
                            if (preg_match('/^\*?[\(\[].+[\)\]]$/u', $subLeft[0] ?? '')) {
                                continue;
                            }
                            $rowLabel = $subLeft[0] ?? '';
                        }
                        if ($rowLabel === '') continue;

                        if (preg_match('/^(lihat\s+note|see\s+note|note\s*:)/i', $rowLabel)) {
                            $items[$smParentIdx]['standar_nilai'] = $rowLabel;
                            continue;
                        }

                        $smRowUrutan = (string)$nextUrutan++;
                        $items[] = $this->makeDraftItem($smRowUrutan, $smParentUrutan, $rowLabel, '', '', null, null, $smShiftRule, 0, 0);

                        foreach ($detectedSubMat['columns'] as $colDef) {
                            $cellUrutan = (string)$nextUrutan++;
                            $cLbl = ($colDef['group'] !== '') ? ($colDef['group'] . ' - ' . $colDef['label']) : $colDef['label'];
                            $items[] = $this->makeDraftItem(
                                $cellUrutan,
                                $smRowUrutan,
                                $cLbl,
                                $colDef['tipe_input'] ?: 'number',
                                '',
                                null,
                                null,
                                $smShiftRule,
                                0,
                                0,
                                'any',
                                $colDef['key']
                            );
                        }
                    }

                    $prevHierarchy = [];
                    continue;
                }
            }

            // Jika kolom 0 berisi subjudul bahasa Indonesia "(Pengukuran Standard Sample)" sementara kolom kanan ada nilai (seperti SL-FT-010 Holder 3),
            // kosongkan kolom 0 agar forward-fill tidak menghapus kolom Standard ("Ukur standard sample...")!
            if ($rawNo === '' && !empty($rawLevels[0]) && preg_match('/^\*?[\(\[].+[\)\]]$/u', $rawLevels[0]) && count($nonEmptyLvlIndices) > 1) {
                $rawLevels[0] = '';
            }

            // Deteksi baris khusus tunggal: Judgment (Σ) atau Note (#)
            $joinedLeft = trim(implode(' ', array_filter($rawLevels, fn($v) => $v !== '')));
            if ($this->isJudgmentLabel($joinedLeft)) {
                $cleanJudgName = trim((string)preg_replace('/\s*:\s*OK\s*(atau|\/)\s*NG.*$/i', '', $joinedLeft));
                $items[] = $this->makeDraftItem($nextUrutan++, '', $cleanJudgName ?: 'Judgment Start Up', 'auto_judgment', '', null, null, 'all', 1, 0);
                $prevHierarchy = [];
                continue;
            }
            if ($this->isNoteLabel($joinedLeft)) {
                $noteLabel = (stripos($joinedLeft, '#') === false && strtolower($joinedLeft) === 'note') ? 'Note #' : $joinedLeft;
                $items[]   = $this->makeDraftItem($nextUrutan++, '', $noteLabel, 'text', '', null, null, 'all', 0, 0);
                $prevHierarchy = [];
                continue;
            }

            // Forward-fill sel hierarki untuk sub-baris lanjutan (saat No kosong atau sama dengan baris sebelumnya)
            $isContinuation = ($rawNo === '' && !empty($prevHierarchy)) || ($itemNoInt !== null && isset($prevHierarchy['_no']) && $prevHierarchy['_no'] === $itemNoInt);
            $filledLevels   = [];
            $foundNonEmptyInRow = false;

            for ($idx = 0; $idx < count($rawLevels); $idx++) {
                $val = $rawLevels[$idx];
                if ($val !== '') {
                    $filledLevels[$idx] = $val;
                    $foundNonEmptyInRow = true;
                    // Begitu kolom tingkat lebih kanan berubah, reset cache tingkat di sebelah kanannya lagi
                    for ($k = $idx + 1; $k < count($rawLevels); $k++) {
                        unset($prevHierarchy[$k]);
                    }
                } elseif ($isContinuation && !$foundNonEmptyInRow && isset($prevHierarchy[$idx])) {
                    $filledLevels[$idx] = $prevHierarchy[$idx];
                }
            }

            if ($itemNoInt !== null) {
                $prevHierarchy['_no'] = $itemNoInt;
            }
            foreach ($filledLevels as $idx => $v) {
                $prevHierarchy[$idx] = $v;
            }

            // Padatkan urutan path dari kiri ke kanan (mengabaikan kolom tengah yang memang kosong karena colspan di Excel)
            $chain = array_values(array_filter($filledLevels, fn($v) => $v !== ''));
            if (empty($chain)) {
                continue;
            }

            // Tentukan aturan shift / mode 3 kolom (split_abc) untuk baris ini
            $shiftRule = $shiftMergeMap[$rIdx] ?? (($activeItemNo !== null && isset($shiftHintByNo[$activeItemNo])) ? $shiftHintByNo[$activeItemNo] : 'all');
            if ($abcStartRowIdx !== null && $rIdx > $abcStartRowIdx && $shiftRule === 'all') {
                // Jika baris berada di bawah pemisah A | B | C dan tidak digabung 3 kolom (bukan item visual * harian), jadikan 3 kolom Estafet (split_abc)
                if (!str_starts_with(trim($chain[0]), '*')) {
                    $shiftRule = 'split_abc';
                }
            }

            // Buat / temukan tiap node dari induk (Tingkat 1) hingga daun (Leaf terakhir)
            $parentUrutan = '';
            $pathAcc      = [];
            $rootText     = $chain[0];

            foreach ($chain as $depthIdx => $segLabel) {
                $isLeaf    = ($depthIdx === count($chain) - 1);
                $pathAcc[] = strtolower($segLabel);
                $pathKey   = ($activeItemNo ?? 'x') . '::' . implode('>>', $pathAcc);

                if (!$isLeaf) {
                    if (!isset($nodesByKey[$pathKey])) {
                        $uStr = (string)$nextUrutan++;
                        $items[] = $this->makeDraftItem($uStr, $parentUrutan, $segLabel, '', '', null, null, $shiftRule, 0, 0);
                        $nodesByKey[$pathKey] = $uStr;
                    }
                    $parentUrutan = $nodesByKey[$pathKey];
                } else {
                    // Analisis tipe input & batas Min/Max dari gabungan teks Root + Leaf!
                    [$tipe, $minVal, $maxVal, $stepVal] = $this->inferInputSpec($rootText, $segLabel);
                    $uStr = (string)$nextUrutan++;
                    $items[] = $this->makeDraftItem(
                        $uStr,
                        $parentUrutan,
                        $segLabel,
                        $tipe,
                        '',
                        $minVal,
                        $maxVal,
                        $shiftRule,
                        0,
                        1,
                        $stepVal
                    );
                    $nodesByKey[$pathKey] = $uStr;
                }
            }
        }

        // 5. Ekstrak Blok Keterangan / Catatan SOP & Blok Referensi Varian (jika ada di bawah tabel)
        $catatanSop   = $this->extractSopNotesBelow($grid, $stopIdx);
        $presetConfig = $this->extractReferencePresetsBelow($grid, $stopIdx, $items);

        // Jika ada presetConfig (seperti Referensi Bonding Parameter di FF-WB-009), isi default Min/Max dari Varian ke-1!
        if ($presetConfig !== null && !empty($presetConfig['options'][0]['rules_by_urutan'])) {
            $defaultRules = $presetConfig['options'][0]['rules_by_urutan'];
            foreach ($items as &$it) {
                $uKey = (string)$it['urutan'];
                if (isset($defaultRules[$uKey])) {
                    $it['batas_min']     = $defaultRules[$uKey]['min'];
                    $it['batas_max']     = $defaultRules[$uKey]['max'];
                    $it['standar_nilai'] = $defaultRules[$uKey]['min'] . ' ~ ' . $defaultRules[$uKey]['max'];
                }
            }
            unset($it);
        }

        return [
            'format_detected' => 'raw_factory_document',
            'source_type'     => $sourceType,
            'items'           => $items,
            'catatan_sop'     => $catatanSop,
            'preset_config'   => $presetConfig,
        ];
    }

    /**
     * Deteksi header Sub-Matriks Multi-Kolom (1 atau 2 tingkat) di sisi kanan area Hasil Start Up,
     * contoh: SL-WB-002 (LD | MS 1 | MS 2 | PD + Head A | Head B), sl56-s-wb2 (1st | 2nd), atau sl56-s-ft1 (In side | Out side).
     */
    private function detectSubMatrixHeaders(array $rowCells, array $nextRowCells, int $dataStartCol): ?array
    {
        $maxCol = max(count($rowCells), count($nextRowCells));
        if ($maxCol <= $dataStartCol + 1) {
            return null;
        }

        // Ambil irisan kanan mulai dari $dataStartCol
        $tier1Raw = [];
        $tier2Raw = [];
        for ($c = $dataStartCol; $c < $maxCol; $c++) {
            $tier1Raw[] = trim((string)($rowCells[$c] ?? ''));
            $tier2Raw[] = trim((string)($nextRowCells[$c] ?? ''));
        }

        // Trim trailing empty cells
        while (!empty($tier1Raw) && end($tier1Raw) === '' && (empty($tier2Raw) || end($tier2Raw) === '')) {
            array_pop($tier1Raw);
            if (!empty($tier2Raw)) array_pop($tier2Raw);
        }

        $t1NonEmpty = array_values(array_filter($tier1Raw, fn($v) => $v !== ''));
        if (count($t1NonEmpty) < 2) {
            return null;
        }

        // Jangan salah tangkap baris A | B | C Estafet sebagai Sub-Matriks
        if ($this->isShiftAbcHeaderRow($t1NonEmpty)) {
            return null;
        }

        // Cek apakah baris berikutnya adalah tier-2 header (seperti Head A, Head B, 1st, 2nd)
        $nextLeftEmpty = true;
        for ($c = 0; $c < $dataStartCol; $c++) {
            if (trim((string)($nextRowCells[$c] ?? '')) !== '') {
                $nextLeftEmpty = false;
                break;
            }
        }
        $t2NonEmpty = $nextLeftEmpty ? array_values(array_filter($tier2Raw, fn($v) => $v !== '')) : [];
        $hasTier2   = (count($t2NonEmpty) >= 2);

        // Cari panjang periode 1 hari (misal: LD muncul lagi di index 8 -> periode = 8 kolom!)
        $firstTok = $tier1Raw[0] ?? '';
        $period   = count($tier1Raw);
        if ($firstTok !== '') {
            for ($p = 2; $p <= min(12, count($tier1Raw) - 1); $p++) {
                if (strcasecmp($tier1Raw[$p], $firstTok) === 0) {
                    // Verifikasi token berikutnya juga cocok berulang (menghindari false positive)
                    $matchCount = 1;
                    $checkLen   = min($p, count($tier1Raw) - $p);
                    for ($k = 1; $k < $checkLen; $k++) {
                        if (strcasecmp($tier1Raw[$k], $tier1Raw[$p + $k]) === 0) {
                            $matchCount++;
                        }
                    }
                    if ($matchCount >= max(2, (int)floor($checkLen * 0.6))) {
                        $period = $p;
                        break;
                    }
                }
            }
        }

        if ($period < 2 || $period > 12) {
            return null;
        }

        $columns = [];
        if ($hasTier2) {
            $curGrp = '';
            for ($i = 0; $i < $period; $i++) {
                $g = trim((string)($tier1Raw[$i] ?? ''));
                if ($g !== '') {
                    $curGrp = $g;
                }
                $sub = trim((string)($tier2Raw[$i] ?? ''));
                if ($sub === '' && $curGrp === '') {
                    continue;
                }
                $columns[] = [
                    'key'        => 'c' . (count($columns) + 1),
                    'group'      => $sub !== '' ? $curGrp : '',
                    'label'      => $sub !== '' ? $sub : $curGrp,
                    'tipe_input' => 'number',
                ];
            }
        } else {
            for ($i = 0; $i < $period; $i++) {
                $lbl = trim((string)($tier1Raw[$i] ?? ''));
                if ($lbl === '') {
                    continue;
                }
                $tipe = preg_match('/^(j|judge|ok\/ng)$/i', $lbl) ? 'dropdown_ok_ng' : (preg_match('/^(box\s*id|remark|in\s*side|out\s*side)$/i', $lbl) ? 'text' : 'number');
                $columns[] = [
                    'key'        => 'c' . (count($columns) + 1),
                    'group'      => '',
                    'label'      => $lbl,
                    'tipe_input' => $tipe,
                ];
            }
        }

        if (count($columns) < 2) {
            return null;
        }

        return [
            'columns'           => $columns,
            'consumed_next_row' => $hasTier2,
        ];
    }

    private function makeDraftItem(
        $urutan,
        string $parentUrutan,
        string $name,
        string $tipeInput,
        string $standarNilai,
        ?float $min,
        ?float $max,
        string $shiftRule = 'all',
        int $isReadonly = 0,
        int $isRequired = 0,
        string $stepVal = 'any',
        ?string $posisiGrid = null,
        ?string $matrixConfig = null
    ): array {
        return [
            'table_index'     => 1,
            'urutan'          => (string)$urutan,
            'parent_urutan'   => $parentUrutan,
            'parent_name'     => '',
            'nama_parameter'  => $name,
            'kolom_db'        => '',
            'tipe_input'      => $tipeInput,
            'standar_nilai'   => $standarNilai,
            'batas_min'       => $min,
            'batas_max'       => $max,
            'step_value'      => $stepVal,
            'rentang_ganda'   => '',
            'satuan_opsi'     => '',
            'opsi_dropdown'   => '',
            'target_evaluasi' => $tipeInput === 'auto_judgment' ? '*' : '',
            'rumus_otomatis'  => '',
            'posisi_grid'     => $posisiGrid,
            'is_readonly'     => $isReadonly,
            'is_required'     => $isReadonly ? 0 : $isRequired,
            'is_exclusive'    => 0,
            'shift_rule'      => $shiftRule,
            'matrix_config'   => $matrixConfig,
        ];
    }

    /**
     * Deteksi otomatis tipe input & batas Min/Max dari simbol Foxconn (*, @) dan teks spesifikasi.
     */
    public function inferInputSpec(string $rootText, string $leafText): array
    {
        $combined = trim($rootText . ' ' . $leafText);
        $rootTrim = ltrim($rootText);
        $leafTrim = ltrim($leafText);

        // 1. Jika diawali '*' -> Dropdown OK / NG
        if (str_starts_with($rootTrim, '*') || str_starts_with($leafTrim, '*')) {
            return ['dropdown_ok_ng', null, null, 'any'];
        }

        // 2. Cek rentang "Min ~ Max" atau "Min - Max" (mendukung angka negatif & desimal)
        if (preg_match('/(-?\d+(?:\.\d+)?)\s*(?:~|–|—|\s-\s|s\/d)\s*(-?\d+(?:\.\d+)?)/u', $leafText, $mRange)) {
            $v1 = (float)$mRange[1];
            $v2 = (float)$mRange[2];
            return ['number', min($v1, $v2), max($v1, $v2), 'any'];
        }

        // 3. Cek angka ribuan Indonesia dengan titik (misal "600.000 point" -> max 600000, min 0)
        if (preg_match('/\b(\d{1,3}(?:\.\d{3})+)\s*(point|pcs|shot|kali|unit|cycle)\b/i', $leafText, $mThou)) {
            $maxInt = (float)str_replace('.', '', $mThou[1]);
            return ['number', 0.0, $maxInt, '1'];
        }

        // 4. Cek batas atas saja (contoh: "-80 kPa atau kurang", "maksimal 50", "<= 10")
        if (preg_match('/(-?\d+(?:\.\d+)?)\s*[a-zA-Z%°\/]*\s*(?:atau\s*kurang|maksimal|max\b)/i', $leafText, $mMax)
            || preg_match('/(?:<=|≤|maks\.?|max\.?)\s*(-?\d+(?:\.\d+)?)/iu', $leafText, $mMax)) {
            return ['number', null, (float)$mMax[1], 'any'];
        }

        // 5. Cek batas bawah saja (contoh: "minimal 2.8", ">= 10", "5 atau lebih")
        if (preg_match('/(-?\d+(?:\.\d+)?)\s*[a-zA-Z%°\/]*\s*(?:atau\s*lebih|minimal|min\b)/i', $leafText, $mMin)
            || preg_match('/(?:>=|≥|min\.?)\s*(-?\d+(?:\.\d+)?)/iu', $leafText, $mMin)) {
            return ['number', (float)$mMin[1], null, 'any'];
        }

        // 6. Jika diawali '@' -> Angka (Number)
        if (str_starts_with($rootTrim, '@') || str_starts_with($leafTrim, '@')) {
            return ['number', null, null, 'any'];
        }

        // 7. Jika mengandung kata bersih/periksa/kondisi tanpa angka -> Dropdown OK / NG
        if (preg_match('/\b(bersihkan|periksa|kondisi|check|visual)\b/i', $combined)) {
            return ['dropdown_ok_ng', null, null, 'any'];
        }

        return ['text', null, null, 'any'];
    }

    private function isShiftAbcHeaderRow(array $nonEmptyCells): bool
    {
        if (count($nonEmptyCells) < 3) return false;
        foreach ($nonEmptyCells as $c) {
            if (!in_array(strtoupper(trim($c)), ['A', 'B', 'C'], true)) {
                return false;
            }
        }
        return true;
    }

    private function isJudgmentLabel(string $txt): bool
    {
        $lw = strtolower($txt);
        return (strpos($txt, 'Σ') !== false || (bool)preg_match('/\bjudg(e|ment|ement)\b/', $lw));
    }

    private function isNoteLabel(string $txt): bool
    {
        $lw = strtolower(trim($txt));
        return ($lw === 'note' || $lw === 'note #' || str_starts_with($lw, 'note ') || $lw === 'catatan');
    }

    private function extractSopNotesBelow(array $grid, int $startIdx): ?string
    {
        $sopLines = [];
        $inSop    = false;

        for ($r = $startIdx; $r < count($grid); $r++) {
            $nonEmpty = array_values(array_filter($grid[$r], fn($v) => $v !== ''));
            if (empty($nonEmpty)) continue;

            $first = trim($nonEmpty[0]);
            if (preg_match('/^(keterangan|catatan)\s*:?$/i', $first)) {
                $inSop = true;
                continue;
            }
            if ($inSop) {
                if (preg_match('/^(referensi|model\b|pt\.?\s*foxconn|daftar\s+perubahan)/i', $first)) {
                    break;
                }
                if (in_array($first, ['@', '*', '#', 'Σ'], true) && isset($nonEmpty[1])) {
                    $sopLines[] = $first . ' : ' . ltrim($nonEmpty[1], ': ');
                } elseif (preg_match('/^[@*#Σ]\s*:/u', $first)) {
                    $sopLines[] = implode(' ', array_slice($nonEmpty, 0, 2));
                }
            }
        }

        return !empty($sopLines) ? implode("\n", $sopLines) : null;
    }

    /**
     * Ekstrak otomatis tabel Referensi Standar per Model / Tipe Chip (seperti Referensi Bonding Parameter di FF-WB-009)
     */
    private function extractReferencePresetsBelow(array $grid, int $startIdx, array $draftItems): ?array
    {
        $refHeaderIdx = null;
        for ($r = $startIdx; $r < count($grid); $r++) {
            $rowLower = array_map(fn($v) => strtolower(trim($v)), $grid[$r]);
            if (in_array('model', $rowLower, true) && (in_array('bonding parameter', $rowLower, true) || count(array_filter($rowLower)) >= 4)) {
                $refHeaderIdx = $r;
                break;
            }
        }
        if ($refHeaderIdx === null) {
            return null;
        }

        $hdr      = $grid[$refHeaderIdx];
        $modelIdx = null;
        $paramIdx = null;
        $targetColHeaders = [];

        foreach ($hdr as $cIdx => $hVal) {
            $hl = strtolower(trim($hVal));
            if ($hl === '') continue;
            if ($modelIdx === null && strpos($hl, 'model') !== false) {
                $modelIdx = $cIdx;
            } elseif ($paramIdx === null && strpos($hl, 'parameter') !== false) {
                $paramIdx = $cIdx;
            } elseif ($modelIdx !== null && $cIdx > ($paramIdx ?? $modelIdx)) {
                $targetColHeaders[$cIdx] = trim($hVal);
            }
        }

        if ($modelIdx === null || empty($targetColHeaders)) {
            return null;
        }

        // Bangun peta urutan -> full breadcrumb path pada draftItems untuk mencocokkan nama parameter!
        $byUrutan = [];
        foreach ($draftItems as $it) {
            $byUrutan[(string)$it['urutan']] = $it;
        }
        $leafBreadcrumbMap = [];
        foreach ($draftItems as $it) {
            if ($it['tipe_input'] === '') continue;
            $parts = [$it['nama_parameter']];
            $curP  = $it['parent_urutan'];
            $guard = 0;
            while ($curP !== '' && isset($byUrutan[$curP]) && $guard++ < 8) {
                array_unshift($parts, $byUrutan[$curP]['nama_parameter']);
                $curP = $byUrutan[$curP]['parent_urutan'];
            }
            $leafBreadcrumbMap[(string)$it['urutan']] = strtolower(implode(' | ', $parts));
        }

        $variants = [];
        $lastModelName = '';

        for ($r = $refHeaderIdx + 1; $r < count($grid); $r++) {
            $row      = $grid[$r];
            $nonEmpty = array_values(array_filter($row, fn($v) => $v !== ''));
            if (empty($nonEmpty)) continue;
            if (preg_match('/^(pt\.?\s*foxconn|qa\s+section|daftar\s+perubahan|note\s*:)/i', $nonEmpty[0])) {
                break;
            }

            $mName = trim($row[$modelIdx] ?? '');
            if ($mName !== '') {
                $lastModelName = $mName;
            }
            if ($lastModelName === '') continue;

            $subParamName = $paramIdx !== null ? strtolower(trim($row[$paramIdx] ?? '')) : '';

            if (!isset($variants[$lastModelName])) {
                $variants[$lastModelName] = [
                    'name'            => $lastModelName,
                    'rules_by_urutan' => [],
                ];
            }

            foreach ($targetColHeaders as $cIdx => $colHdrText) {
                $cellVal = trim($row[$cIdx] ?? '');
                if (!preg_match('/(-?\d+(?:\.\d+)?)\s*(?:~|–|-)\s*(-?\d+(?:\.\d+)?)/u', $cellVal, $mR)) {
                    continue;
                }
                $minV = min((float)$mR[1], (float)$mR[2]);
                $maxV = max((float)$mR[1], (float)$mR[2]);

                // Pecah token dari colHdrText (contoh: "SubMount - Pad" -> ["submount", "pad"], dimana submount cocok dgn "sic mount")
                $tokens = array_filter(array_map('trim', preg_split('/[\-\/]+/', strtolower($colHdrText))));
                foreach ($leafBreadcrumbMap as $uKey => $crumb) {
                    if ($subParamName !== '' && strpos($crumb, $subParamName) === false) {
                        continue;
                    }
                    $allMatch = true;
                    foreach ($tokens as $tk) {
                        $aliasMatch = (strpos($crumb, $tk) !== false)
                            || ($tk === 'submount' && (strpos($crumb, 'sic mount') !== false || strpos($crumb, 'sub mount') !== false));
                        if (!$aliasMatch) {
                            $allMatch = false;
                            break;
                        }
                    }
                    if ($allMatch) {
                        $variants[$lastModelName]['rules_by_urutan'][$uKey] = [
                            'active' => 1,
                            'min'    => $minV,
                            'max'    => $maxV,
                        ];
                    }
                }
            }
        }

        if (empty($variants)) {
            return null;
        }

        return [
            'enabled'        => 1,
            'category_type'  => 'chip_model',
            'label_dropdown' => 'Pilih Model / Tipe Chip',
            'options'        => array_values($variants),
        ];
    }

    private function cleanCellText(string $val): string
    {
        $val = str_replace(["\r\n", "\r", "\n"], ' ', $val);
        $val = preg_replace('/\s+/u', ' ', $val);
        return trim((string)$val);
    }
}
