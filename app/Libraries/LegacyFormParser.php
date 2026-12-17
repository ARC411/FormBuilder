<?php

namespace App\Libraries;

/**
 * Mesin Pembedah File HTML/PHP Form Input Asli (V7).
 *
 * Fitur utama:
 * 1. Merender file view PHP asli secara terisolasi (tanpa $alldata) sehingga seluruh loop
 *    (foreach/for), helper custom (renderFtOkNg, sl33NumInput, sl33UnitInput, renderOkNgSelect, dll.),
 *    dan blok <select> dinamis terbaca 100% utuh sesuai tampilan operator.
 * 2. Klasifikasi akurat Startup Menurun (startup) vs Startup Mendatar (startup_horizontal),
 *    termasuk deteksi otomatis Blok Sub-Matriks Menyamping (In side/Out side, LD/MS/PD Head A/B,
 *    Box ID + J) sesuai skema SubMatrixHelper.
 * 3. Ekstraksi penuh atribut modern & legacy: data-min/data-max/min/max, changeRange/changeRange2,
 *    data-rentang-ganda, required/data-is-required, readonly, auto_judgment, is_exclusive,
 *    dropdown satuan dinamis (termasuk option[data-min/max]), rumus NG/Yield, shift_rule (split_abc),
 *    teks bertumpuk (<br> -> \n), label baris 2D (Sample 1 - Side 1), dan pembersihan teks tombol
 *    (Semua ✔ OK) & tanda bintang (*) duplikat.
 */
class LegacyFormParser
{
    /**
     * Peta fallback limit satuan dinamis (khusus file lama yang tidak menaruh data-min/max di <option>).
     */
    private const FALLBACK_UNIT_LIMITS = [
        'par015' => [['unit' => 'N', 'min' => 0.60, 'max' => 1.00], ['unit' => 'gr', 'min' => 60, 'max' => 100]],
        'par016' => [['unit' => 'N', 'min' => 0.60, 'max' => 1.40], ['unit' => 'gr', 'min' => 60, 'max' => 140]],
        'par018' => [['unit' => 'MPa', 'min' => 0.01, 'max' => 0.10], ['unit' => 'kPa', 'min' => 10, 'max' => 100], ['unit' => 'kgf/cm^2', 'min' => 0.10, 'max' => 1]],
        'par019' => [['unit' => 'MPa', 'min' => 0.005, 'max' => 0.10], ['unit' => 'kPa', 'min' => 5, 'max' => 100], ['unit' => 'kgf/cm^2', 'min' => 0.05, 'max' => 1]],
        'par020' => [['unit' => 'sec', 'min' => 0.01, 'max' => 0.15], ['unit' => 'ms', 'min' => 10, 'max' => 150]],
        'par021' => [['unit' => 'sec', 'min' => 0.005, 'max' => 0.15], ['unit' => 'ms', 'min' => 5, 'max' => 150]],
    ];

    /**
     * Cari path file legacy input (atau fallback history) untuk kode proses tertentu.
     */
    public function locateSourceFile(string $processCode, string $kategori): ?string
    {
        $cleanCode = strtolower(trim($processCode));
        $parts     = explode('-', $cleanCode);
        $device    = $parts[0] ?? '';

        $katFolder = ($kategori === 'startup_horizontal') ? 'startup' : $kategori;

        $candidatePaths = [
            APPPATH . "Views/layout/{$device}/input/{$katFolder}/{$cleanCode}.php",
            APPPATH . "Views/layout/{$device}/input/production/{$cleanCode}.php",
            APPPATH . "Views/layout/{$device}/input/startup/{$cleanCode}.php",
            APPPATH . "Views/layout/{$device}/input/foregoing/{$cleanCode}.php",
            APPPATH . "Views/layout/{$device}/history/{$katFolder}/{$cleanCode}.php",
        ];

        foreach ($candidatePaths as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        $deviceDir = APPPATH . "Views/layout/{$device}";
        if ($device !== '' && is_dir($deviceDir)) {
            $fallback = null;
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($deviceDir)
            );
            foreach ($iterator as $file) {
                if ($file->isFile() && strtolower($file->getFilename()) === $cleanCode . '.php') {
                    if (stripos($file->getPathname(), 'input') !== false) {
                        return $file->getPathname();
                    }
                    if ($fallback === null) {
                        $fallback = $file->getPathname();
                    }
                }
            }
            return $fallback;
        }

        return null;
    }

    /**
     * Parse file legacy dan simpan ulang seluruh parameter + metadata revisi ke database.
     */
    public function syncProcessToRevision(
        string $processCode,
        int $revisionId,
        string $kategori,
        $formRevModel,
        $formParamModel
    ): bool {
        $filePath = $this->locateSourceFile($processCode, $kategori);
        if (!$filePath || !is_file($filePath)) {
            return false;
        }

        $parsed = $this->parseFile($filePath, $kategori);
        if (empty($parsed['tables']) && empty($parsed['flat_items'])) {
            return false;
        }

        // 1. Update metadata revisi (kategori_form, layout_mode, catatan_sop)
        $revUpdates = [];
        if (!empty($parsed['kategori_form'])) {
            $revUpdates['kategori_form'] = $parsed['kategori_form'];
        }
        if (!empty($parsed['layout_mode'])) {
            $revUpdates['layout_mode'] = $parsed['layout_mode'];
        }
        if ($parsed['catatan_sop'] !== null) {
            $revUpdates['catatan_sop'] = $parsed['catatan_sop'];
        }
        if (!empty($revUpdates)) {
            $formRevModel->protect(false)->update($revisionId, $revUpdates);
        }

        // 2. Hapus parameter lama revisi ini & insert hasil pembedahan baru
        $formParamModel->where('revision_id', $revisionId)->delete();

        $urutan = 1;
        $insertTree = function (array $nodes, ?int $parentId) use (&$insertTree, $revisionId, $formParamModel, &$urutan): void {
            foreach ($nodes as $node) {
                $children = $node['children'] ?? [];
                unset($node['children']);

                $row = array_merge([
                    'revision_id'     => $revisionId,
                    'parent_id'       => $parentId,
                    'table_index'     => 1,
                    'nama_parameter'  => 'Parameter',
                    'kolom_db'        => null,
                    'tipe_input'      => null,
                    'batas_min'       => null,
                    'batas_max'       => null,
                    'posisi_grid'     => null,
                    'satuan_opsi'     => null,
                    'is_readonly'     => 0,
                    'is_required'     => 0,
                    'shift_rule'      => 'all',
                    'matrix_config'   => null,
                    'is_exclusive'    => 0,
                    'rumus_otomatis'  => null,
                    'standar_dinamis' => null,
                    'opsi_dropdown'   => null,
                    'step_value'      => 'any',
                    'rentang_ganda'   => null,
                    'target_evaluasi' => null,
                    'standar_nilai'   => null,
                    'urutan'          => $urutan++,
                ], $node);

                $formParamModel->protect(false)->insert($row);
                $newId = (int)$formParamModel->getInsertID();

                if (!empty($children)) {
                    $insertTree($children, $newId);
                }
            }
        };

        $insertTree($parsed['tree'], null);
        return true;
    }

    /**
     * Bedah file legacy menjadi struktur tree murni (tanpa menyentuh DB, ideal untuk unit test / dry-run).
     */
    public function parseFile(string $filePath, string $kategori): array
    {
        $rawSource = (string)file_get_contents($filePath);
        $htmlContent = $this->renderLegacyFileToHtml($filePath, $rawSource);
        $htmlContent = $this->normalizeBrokenTableMarkup($htmlContent);

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $htmlContent);
        libxml_clear_errors();
        $xpath = new \DOMXPath($dom);

        // 1. Ekstrak Catatan SOP dari <div class="note ...">
        $catatanSop = $this->extractSopNote($xpath);

        // 2. Deteksi Standar Dinamis (seperti Jenis SM-Chip -> label_die_bond_std di fl18-p-db2.php)
        $detectedDynamicStd = null;
        if (stripos($rawSource, 'label_die_bond_std') !== false && stripos($rawSource, 'sm_chip_type') !== false) {
            $detectedDynamicStd = json_encode([
                'label_dropdown' => 'Jenis SM-Chip',
                'db_col'         => 'std_die_bond',
                'prefix_text'    => 'Min: ',
                'suffix_text'    => ' N',
                'options'        => [
                    ['label' => '350 μm', 'value' => '350', 'min' => 2.8],
                    ['label' => '450 μm', 'value' => '450', 'min' => 3.6],
                    ['label' => '850 μm', 'value' => '850', 'min' => 8.7],
                ],
            ], JSON_UNESCAPED_UNICODE);
        }

        // 3. Deteksi cnt-proses value (hanya >= 2 yang benar-benar matrix_grid)
        $cntProsesVal = 1;
        $cntNodes = $xpath->query('//input[@name="cnt-proses" or @id="cnt-proses"]');
        if ($cntNodes->length > 0) {
            $cntProsesVal = max(1, (int)$cntNodes->item(0)->getAttribute('value'));
        }
        $hasFrontBack = (stripos($htmlContent, 'Front 1') !== false && stripos($htmlContent, 'Back 1') !== false);

        // 4. Analisis semua <table> di dalam dokumen
        $tableNodes = $xpath->query('//table');
        $parsedTables = [];
        foreach ($tableNodes as $tIdx => $tbl) {
            $built = $this->buildTableMatrix($tbl, $xpath, $detectedDynamicStd);
            if ($built !== null) {
                $built['table_index'] = $tIdx + 1;
                $parsedTables[] = $built;
            }
        }

        // 5. Deteksi kategori Startup (Menurun vs Mendatar) secara presisi dari struktur HTML hasil render
        $finalKategori = strtolower(trim($kategori));
        if ($finalKategori === 'startup' || $finalKategori === 'startup_horizontal') {
            $finalKategori = $this->classifyStartupOrientation($parsedTables);
        }

        // 6. Tentukan layout_mode secara akurat (Startup Menurun selalu 'standard')
        $layoutMode = 'standard';
        if ($finalKategori !== 'startup' && ($cntProsesVal >= 2 || $hasFrontBack)) {
            $layoutMode = 'matrix_grid';
        }

        // 7. Bangun pohon parameter dari setiap tabel
        $allRootNodes = [];
        foreach ($parsedTables as $tData) {
            if ($finalKategori === 'startup') {
                $roots = $this->extractStartupVerticalNodes($tData);
            } else {
                $roots = $this->extractHorizontalNodes($tData, $finalKategori);
            }
            foreach ($roots as $rn) {
                $allRootNodes[] = $rn;
            }
        }

        return [
            'kategori_form' => $finalKategori,
            'layout_mode'   => $layoutMode,
            'catatan_sop'   => $catatanSop,
            'tables'        => $parsedTables,
            'tree'          => $allRootNodes,
            'flat_items'    => $this->collectLeafDbCols($allRootNodes),
        ];
    }

    /**
     * Render file view legacy secara terisolasi tanpa $alldata (fresh-form mode).
     * Fallback ke pembersihan regex jika include gagal.
     */
    private function renderLegacyFileToHtml(string $filePath, string $rawSource): string
    {
        $rendered = null;
        $renderClosure = static function (string $__path): ?string {
            // Sengaja TIDAK mendefinisikan $alldata agar cabang else (fresh form) di file legacy berjalan
            $number = '';
            $data   = [];
            set_error_handler(static fn() => true);
            ob_start();
            try {
                include $__path;
                $buf = (string)ob_get_clean();
            } catch (\Throwable $e) {
                if (ob_get_level() > 0) {
                    ob_end_clean();
                }
                restore_error_handler();
                return null;
            }
            restore_error_handler();
            return $buf;
        };

        $rendered = $renderClosure($filePath);
        if ($rendered !== null && trim($rendered) !== '') {
            // Hapus komentar HTML dan blok <script> / <style> agar DOM bersih
            $rendered = preg_replace('/<!--.*?-->/is', '', $rendered);
            $rendered = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', (string)$rendered);
            $rendered = preg_replace('/<style\b[^>]*>.*?<\/style>/is', '', (string)$rendered);
            return (string)$rendered;
        }

        // Fallback darurat (hanya jika include gagal)
        $html = preg_replace('/<\?(?:php|=)\s*(?:echo\s+)?nl2br\(\s*[\'"](.*?)[\'"]\s*\)\s*;?\s*\?>/is', '$1', $rawSource);
        $html = preg_replace_callback(
            '/<\?(?:php\s+echo|=)\s*(?:renderOkNgSelect|renderStartupCheckSelect|renderFtOkNg)\s*\(\s*[\'"]([a-zA-Z0-9_\[\]]+)[\'"](?:(?!\?>).)*?\)\s*;?\s*\?>/is',
            static function ($m) {
                $fieldId = trim($m[1]);
                if ($fieldId === '' || preg_match('/_unit$/i', $fieldId)) {
                    return '';
                }
                $safeId = htmlspecialchars($fieldId, ENT_QUOTES, 'UTF-8');
                return '<select id="' . $safeId . '" name="' . $safeId . '" class="form-select text-center">'
                    . '<option value="-">-</option>'
                    . '<option value="✔">✔ (OK)</option>'
                    . '<option value="✖">✖ (NG)</option>'
                    . '</select>';
            },
            (string)$html
        );
        $html = preg_replace('/<\?(?:php|=).*?\?>/is', '', (string)$html);
        $html = preg_replace('/<!--.*?-->/is', '', (string)$html);
        $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', (string)$html);
        $html = preg_replace('/<style\b[^>]*>.*?<\/style>/is', '', (string)$html);
        return (string)$html;
    }

    /**
     * Perbaiki markup tabel legacy yang tidak valid (misalnya <td>/<th> langsung di dalam <tbody>/<thead> tanpa <tr>).
     */
    private function normalizeBrokenTableMarkup(string $html): string
    {
        // Perbaiki pola typo legacy "</td<td ...>" (tutup </td> tanpa '>' diikuti <td ...>) yang dipakai
        // pada 24 file Production (vi/wbqc/ft/ht/bi/cs/ldsmqc) untuk menumpuk 2-4 input dalam 1 kolom!
        // Mengubahnya ke <br> menjaga semua input bertumpuk berada di dalam 1 <td> yang sama seperti di browser.
        $html = (string)preg_replace('/<\/td\s*<td\b[^>]*>/i', '<br>', $html);

        // Perbaiki stray </tr> tepat di awal <tbody> (seperti sl33-p-db1a.php: <tbody></tr><td>...</tr>)
        $html = (string)preg_replace('/(<tbody\b[^>]*>\s*)<\/tr>/i', '$1<tr>', $html);

        // Perbaiki orphan <td>/<th> langsung di dalam <tbody>
        $html = (string)preg_replace_callback('/<tbody\b[^>]*>(.*?)<\/tbody>/is', static function ($m) {
            $inner = trim($m[1]);
            if ($inner === '') {
                return $m[0];
            }
            if (stripos($inner, '<tr') === false && preg_match('/<(td|th)\b/i', $inner)) {
                return "<tbody>\n<tr>\n" . $inner . "\n</tr>\n</tbody>";
            }
            $firstTrPos   = stripos($inner, '<tr');
            $firstCellPos = stripos($inner, '<td');
            if ($firstCellPos !== false && ($firstTrPos === false || $firstCellPos < $firstTrPos)) {
                $beforeTr = substr($inner, 0, $firstTrPos);
                $fromTr   = substr($inner, $firstTrPos);
                return "<tbody>\n<tr>\n" . $beforeTr . "\n</tr>\n" . $fromTr . "\n</tbody>";
            }
            return $m[0];
        }, $html);

        // Perbaiki orphan <th>/<td> di antara </tr> dan <tr> di dalam <thead> (seperti sl33-f-fcs.php)
        $html = (string)preg_replace_callback('/<thead\b[^>]*>(.*?)<\/thead>/is', static function ($m) {
            $inner = $m[1];
            if (stripos($inner, '<tr') === false && preg_match('/<(td|th)\b/i', $inner)) {
                return "<thead>\n<tr>\n" . trim($inner) . "\n</tr>\n</thead>";
            }
            // Bungkus sel <th>...</th> yang muncul langsung setelah </tr> sebelum <tr> berikutnya
            $fixed = preg_replace(
                '/(<\/tr>\s*)((?:<(?:th|td)\b[^>]*>.*?<\/(?:th|td)>\s*)+)(?=<tr\b|$)/is',
                "$1<tr>\n$2</tr>\n",
                $inner
            );
            return '<thead>' . $fixed . '</thead>';
        }, $html);

        if (stripos($html, '<table') === false && preg_match('/<(thead|tbody|tr|td|th)\b/i', $html)) {
            $html = "<table>\n" . $html . "\n</table>";
        }

        return $html;
    }

    /**
     * Ekstrak teks SOP dari <div class="note ..."> secara penuh (mendukung nested <div>).
     */
    private function extractSopNote(\DOMXPath $xpath): ?string
    {
        $noteDivs = $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " note ")]');
        if ($noteDivs->length === 0) {
            return null;
        }
        $parts = [];
        foreach ($noteDivs as $nd) {
            $clone = $nd->cloneNode(true);
            // Hapus heading template bawaan "Catatan SOP Pemeriksaan (...):" agar tidak dobel saat dirender ulang
            foreach ($xpath->query('.//h6[contains(., "Catatan SOP")]', $clone) as $h6) {
                $h6->parentNode->removeChild($h6);
            }
            $txt = $this->extractMultilineDomText($clone);
            if ($txt !== '') {
                $parts[] = $txt;
            }
        }
        $joined = trim(implode("\n\n", $parts));
        return $joined !== '' ? $joined : null;
    }

    /**
     * Ekstrak teks sel dengan mengonversi <br> dan pemisah blok (</p>, </div>, </li>) menjadi \n secara presisi.
     */
    private function extractMultilineDomText(\DOMNode $node): string
    {
        $innerHtml = '';
        if ($node->ownerDocument) {
            foreach ($node->childNodes as $child) {
                $innerHtml .= $node->ownerDocument->saveHTML($child);
            }
        } else {
            $innerHtml = (string)($node->textContent ?? '');
        }

        $marker = "\x01BR\x01";
        $withMarkers = preg_replace('/<br\s*\/?>[ \t]*\r?\n?/i', $marker, $innerHtml);
        $withMarkers = preg_replace('/<\/(?:div|p|li|h[1-6])>\s*/i', $marker, (string)$withMarkers);
        $plain = html_entity_decode(strip_tags((string)$withMarkers), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Jika teks punya newline nyata (misalnya di dalam <div style="white-space: pre-line">), pertahankan juga
        if (strpos($plain, $marker) === false) {
            if (strpos($innerHtml, 'pre-line') !== false || strpos($innerHtml, 'pre-wrap') !== false) {
                $rawLines = preg_split('/\r\n|\r|\n/', $plain);
                $clean = array_map(static fn($l) => trim((string)preg_replace('/[ \t]+/', ' ', $l)), $rawLines);
                while (!empty($clean) && $clean[0] === '') array_shift($clean);
                while (!empty($clean) && end($clean) === '') array_pop($clean);
                return implode("\n", $clean);
            }
            return trim((string)preg_replace('/[\t\r\n ]+/', ' ', $plain));
        }

        $collapsed = (string)preg_replace('/[\t\r\n ]+/', ' ', $plain);
        $rawLines  = explode($marker, $collapsed);
        $trimmed   = array_map(static fn($ln) => trim($ln), $rawLines);
        while (!empty($trimmed) && $trimmed[0] === '') {
            array_shift($trimmed);
        }
        while (!empty($trimmed) && end($trimmed) === '') {
            array_pop($trimmed);
        }

        $outLines  = [];
        $prevBlank = false;
        foreach ($trimmed as $ln) {
            if ($ln === '') {
                if (!$prevBlank) {
                    $outLines[] = '';
                    $prevBlank = true;
                }
            } else {
                $outLines[] = $ln;
                $prevBlank = false;
            }
        }

        return implode("\n", $outLines);
    }

    /**
     * Ekstrak teks label sel header/parameter yang bersih:
     * menghapus <button> (mis. "Semua ✔ OK"), <select>, <input>, <script>, <style>, dan tanda bintang wajib duplikat.
     */
    private function extractCellLabel(\DOMElement $cell, \DOMXPath $xpath): string
    {
        $clone = $cell->cloneNode(true);
        foreach ($xpath->query('.//button | .//select | .//input | .//textarea | .//script | .//style', $clone) as $rem) {
            if ($rem->parentNode) {
                $rem->parentNode->removeChild($rem);
            }
        }
        // Hapus <span class="text-danger">*</span> penanda wajib agar tidak tercetak dobel oleh Form Builder
        foreach ($xpath->query('.//span[contains(@class, "text-danger")]', $clone) as $sp) {
            if (trim((string)$sp->textContent) === '*' && $sp->parentNode) {
                $sp->parentNode->removeChild($sp);
            }
        }

        $text = $this->extractMultilineDomText($clone);
        // Bersihkan sisa badge shift atau ikon kosong
        return trim($text);
    }

    /**
     * Bangun matriks 2D lengkap dari satu elemen <table> (header + body) beserta metadata tiap sel.
     */
    private function buildTableMatrix(\DOMElement $table, \DOMXPath $xpath, ?string $detectedDynamicStd): ?array
    {
        $theadRowsRaw = $xpath->query('./thead/tr', $table);
        $tbodyRowsRaw = $xpath->query('./tbody/tr | ./tr', $table);

        $theadRows = [];
        foreach ($theadRowsRaw as $tr) {
            $cells = $xpath->query('./th | ./td', $tr);
            if ($cells->length === 0) {
                continue;
            }
            if ($cells->length === 1) {
                $cSpan = (int)$cells->item(0)->getAttribute('colspan');
                $cText = trim((string)$cells->item(0)->textContent);
                if (
                    $cSpan >= 8 ||
                    stripos($cText, 'MACHINE') !== false ||
                    stripos($cText, 'CHECK SHEET') !== false ||
                    stripos($cText, 'START UP') !== false ||
                    stripos($cText, 'CAP SET') !== false ||
                    stripos($cText, 'WIRE BONDING') !== false ||
                    stripos($cText, 'PRODUCTION CONTROL') !== false ||
                    stripos($cText, 'Lakukan wire pull') !== false
                ) {
                    // Jangan buang baris judul jika itu satu-satunya baris header!
                    if ($theadRowsRaw->length > 1) {
                        continue;
                    }
                }
            }
            $theadRows[] = $tr;
        }

        $tbodyRows = [];
        foreach ($tbodyRowsRaw as $tr) {
            if ($xpath->query('./th | ./td', $tr)->length > 0) {
                $tbodyRows[] = $tr;
            }
        }

        if (empty($theadRows) && empty($tbodyRows)) {
            return null;
        }

        $matrix       = [];
        $cellList     = [];
        $rowIndex     = 0;
        $maxCols      = 0;
        $numTheadRows = count($theadRows);

        $processRowGroup = function (array $rowsGroup, bool $isHeaderGroup) use (
            &$matrix,
            &$cellList,
            &$rowIndex,
            &$maxCols,
            $numTheadRows,
            $xpath,
            $detectedDynamicStd
        ): void {
            foreach ($rowsGroup as $tr) {
                $colIndex = 0;
                foreach ($tr->childNodes as $cell) {
                    if (!($cell instanceof \DOMElement)) {
                        continue;
                    }
                    $tag = strtolower($cell->nodeName);
                    if ($tag !== 'th' && $tag !== 'td') {
                        continue;
                    }

                    while (isset($matrix[$rowIndex][$colIndex])) {
                        $colIndex++;
                    }

                    $colspan = max(1, (int)$cell->getAttribute('colspan'));
                    $rowspan = max(1, (int)$cell->getAttribute('rowspan'));

                    if ($isHeaderGroup && $numTheadRows > 0) {
                        $maxAllowedSpan = max(1, $numTheadRows - $rowIndex);
                        if ($rowspan > $maxAllowedSpan) {
                            $rowspan = $maxAllowedSpan;
                        }
                    }

                    $parInputs = $xpath->query(
                        './/input[contains(@name, "par") or contains(@id, "par")] | .//select[contains(@name, "par") or contains(@id, "par")] | .//textarea[contains(@name, "par") or contains(@id, "par")]',
                        $cell
                    );
                    $anyInputs = $xpath->query(
                        './/input[not(@type="hidden" or @type="submit" or @type="button" or @type="reset")] | .//select | .//textarea',
                        $cell
                    );

                    $isLeaf = (!$isHeaderGroup) && ($parInputs->length > 0 || $anyInputs->length > 0);
                    $meta   = [
                        'name'           => '',
                        'dbCol'          => null,
                        'inputType'      => 'text',
                        'batasMin'       => null,
                        'batasMax'       => null,
                        'stdNilai'       => null,
                        'satuanOpsi'     => null,
                        'isReadonly'     => 0,
                        'isRequired'     => 0,
                        'isExclusive'    => 0,
                        'shiftRule'      => 'all',
                        'rumusOtomatis'  => null,
                        'standarDinamis' => null,
                        'opsiDropdown'   => null,
                        'stepValue'      => 'any',
                        'rentangGanda'   => null,
                        'targetEvaluasi' => null,
                        'placeholder'    => '',
                    ];

                    $cellHtml = $cell->ownerDocument ? $cell->ownerDocument->saveHTML($cell) : '';
                    $extraLeaves = [];

                    if ($isLeaf) {
                        $meta = array_merge($meta, $this->extractInputMeta($cell, $xpath, $parInputs, $anyInputs, $cellHtml));

                        // Deteksi beberapa input parXXX berbeda yang ditumpuk dalam 1 sel <td>
                        // (seperti Reject Item 2-3 baris di sl33-p-vi1 / wbqc / ft / ht, atau 1./2. di sl38-p-cs)
                        $visibleParEls = [];
                        $seenBaseInCell = [];
                        foreach ($anyInputs as $inpEl) {
                            $elNm = strtolower(trim((string)($inpEl->getAttribute('name') ?: $inpEl->getAttribute('id'))));
                            $elNm = preg_replace('/\[.*\]$/', '', $elNm);
                            if (preg_match('/_unit$/i', $elNm)) {
                                continue;
                            }
                            $elClean = preg_replace('/_val$/i', '', (string)$elNm);
                            if ($elClean !== '' && !isset($seenBaseInCell[$elClean])) {
                                $seenBaseInCell[$elClean] = true;
                                $visibleParEls[] = $inpEl;
                            }
                        }
                        if (count($visibleParEls) > 1) {
                            foreach ($visibleParEls as $vEl) {
                                $vList = new \ArrayObject([$vEl]);
                                $subMeta = $this->extractSingleElementMeta($vEl, $cell, $xpath);
                                $extraLeaves[] = $subMeta;
                            }
                        }
                    } else {
                        $name = $this->extractCellLabel($cell, $xpath);
                        $meta['name'] = $name;

                        if ($detectedDynamicStd && (stripos($cellHtml, 'label_die_bond_std') !== false || preg_match('/Min:\s*-\s*N/i', $name))) {
                            $meta['standarDinamis'] = $detectedDynamicStd;
                        }
                    }

                    $cellId = uniqid('c_', true);
                    $cellList[$cellId] = array_merge($meta, [
                        'id'          => $cellId,
                        'isLeaf'      => $isLeaf,
                        'isHeader'    => $isHeaderGroup,
                        'r'           => $rowIndex,
                        'c'           => $colIndex,
                        'rowspan'     => $rowspan,
                        'colspan'     => $colspan,
                        'extraLeaves' => $extraLeaves,
                    ]);

                    for ($r = 0; $r < $rowspan; $r++) {
                        for ($c = 0; $c < $colspan; $c++) {
                            $matrix[$rowIndex + $r][$colIndex + $c] = $cellId;
                        }
                    }
                    $colIndex += $colspan;
                    if ($colIndex > $maxCols) {
                        $maxCols = $colIndex;
                    }
                }
                $rowIndex++;
            }
        };

        $processRowGroup($theadRows, true);
        $processRowGroup($tbodyRows, false);

        return [
            'matrix'       => $matrix,
            'cellList'     => $cellList,
            'numTheadRows' => $numTheadRows,
            'totalRows'    => $rowIndex,
            'maxCols'      => $maxCols,
        ];
    }

    /**
     * Ekstrak seluruh atribut input (kolom_db, tipe_input, batas_min/max, required, satuan_opsi, rumus, dll.)
     * dari satu sel <td> yang berisi elemen form.
     */
    private function extractInputMeta(
        \DOMElement $cell,
        \DOMXPath $xpath,
        \DOMNodeList $parInputs,
        \DOMNodeList $anyInputs,
        string $cellHtml
    ): array {
        $mainNode    = ($parInputs->length > 0) ? $parInputs->item(0) : $anyInputs->item(0);
        $visibleNode = ($anyInputs->length > 0) ? $anyInputs->item(0) : $mainNode;

        // Jika mainNode adalah <input type="hidden" id="par015"> yang berpasangan dengan par015_val + par015_unit,
        // pastikan visibleNode menunjuk ke input angka (par015_val) bukan select satuan
        if ($anyInputs->length > 1) {
            foreach ($anyInputs as $cand) {
                if (strtolower($cand->nodeName) === 'input') {
                    $visibleNode = $cand;
                    break;
                }
            }
        }

        $dbCol = $mainNode->getAttribute('name') ?: $mainNode->getAttribute('id');
        if ($dbCol) {
            $dbCol = preg_replace('/\[.*\]$/', '', $dbCol);
            $dbCol = preg_replace('/_(val|unit)$/i', '', (string)$dbCol);
            $dbCol = strtolower(trim((string)$dbCol));
        }

        $stepValue = 'any';
        if ($visibleNode->hasAttribute('step') && trim($visibleNode->getAttribute('step')) !== '') {
            $stepValue = trim($visibleNode->getAttribute('step'));
        }

        // Cek apakah ada select satuan (*_unit)
        $unitSelectNodes = $xpath->query('.//select[contains(@id, "_unit") or contains(@name, "_unit")]', $cell);
        $hasUnitDropdown = ($unitSelectNodes->length > 0);

        $inputType    = 'text';
        $opsiDropdown = null;

        $mainIsSelect    = (strtolower($mainNode->nodeName) === 'select');
        $visibleIsSelect = (strtolower($visibleNode->nodeName) === 'select' && !$hasUnitDropdown);

        if (($mainIsSelect && !$hasUnitDropdown) || ($visibleIsSelect && $anyInputs->length === 1)) {
            $selEl     = $mainIsSelect ? $mainNode : $visibleNode;
            $inputType = 'dropdown_ok_ng';
            $optsQuery = $xpath->query('.//option', $selEl);
            $optList   = [];
            foreach ($optsQuery as $oq) {
                $t = trim((string)$oq->textContent);
                if ($t !== '' && stripos($t, 'pilih') === false) {
                    $optList[] = $t;
                }
            }
            $isStdOk = true;
            foreach ($optList as $ol) {
                if (!in_array($ol, ['✔', '✖', '✔ (OK)', '✖ (NG)', 'OK', 'NG', 'V', 'X', '-'], true)) {
                    $isStdOk = false;
                    break;
                }
            }
            if (!$isStdOk && !empty($optList)) {
                $inputType    = 'dropdown_custom';
                $opsiDropdown = implode(',', $optList);
            }
        } elseif (strtolower($mainNode->nodeName) === 'textarea' || strtolower($visibleNode->nodeName) === 'textarea') {
            $inputType = 'textarea';
        } else {
            $typeAttr = strtolower($visibleNode->getAttribute('type'));
            if ($typeAttr === 'date') {
                $inputType = 'date';
            } elseif ($typeAttr === 'time') {
                $inputType = 'time';
            } elseif (
                $typeAttr === 'number' ||
                $hasUnitDropdown ||
                ($visibleNode->hasAttribute('step') && $typeAttr !== 'text') ||
                $visibleNode->hasAttribute('data-min') ||
                $visibleNode->hasAttribute('data-max') ||
                stripos($cellHtml, 'changeRange') !== false ||
                in_array($dbCol, ['par013', 'par014', 'par015', 'par016'], true)
            ) {
                // Jangan paksa type="text" eksplisit jadi number kecuali ada min/max/changeRange/unitDropdown (mis. 1st Lot & Notes di sl38-f-fcs, Note di fl18-s-cs)
                $explicitTextOnly = ($typeAttr === 'text' && !$hasUnitDropdown && !$visibleNode->hasAttribute('data-min') && !$visibleNode->hasAttribute('data-max') && stripos($cellHtml, 'changeRange') === false);
                if (!$explicitTextOnly) {
                    $inputType = 'number';
                }
            }
        }

        // 1. Read-Only & Required
        $isReadonly = ($visibleNode->hasAttribute('readonly') || $mainNode->hasAttribute('readonly')) ? 1 : 0;
        $isRequired = (
            !$isReadonly && (
                $visibleNode->hasAttribute('required') ||
                $mainNode->hasAttribute('required') ||
                $visibleNode->getAttribute('data-is-required') === '1' ||
                $mainNode->getAttribute('data-is-required') === '1'
            )
        ) ? 1 : 0;

        // 2. Shift Rule (dari data-shift-rule jika ada)
        $shiftRule = strtolower(trim((string)($visibleNode->getAttribute('data-shift-rule') ?: $mainNode->getAttribute('data-shift-rule') ?: 'all')));
        if (!in_array($shiftRule, ['all', 'split_abc', 'shift_a', 'shift_ab', 'shift_bc'], true)) {
            $shiftRule = 'all';
        }

        // 3. Auto Judgment
        $targetEvaluasi = null;
        if (
            stripos($cellHtml, 'Judgment Start Up') !== false ||
            stripos($cellHtml, 'evaluateStartupJudgment') !== false ||
            stripos($cellHtml, '✔ / ✖') !== false ||
            $visibleNode->hasAttribute('data-eval-target') ||
            ($dbCol === 'par031' && $isReadonly)
        ) {
            $inputType      = 'auto_judgment';
            $isReadonly     = 1;
            $isRequired     = 0;
            $targetEvaluasi = trim((string)($visibleNode->getAttribute('data-eval-target') ?: '*')) ?: '*';
        }

        // 4. Exclusive group
        $isExclusive = (
            stripos($cellHtml, 'Tidak boleh isi keduanya') !== false ||
            stripos($cellHtml, 'togglePairLock') !== false ||
            $visibleNode->hasAttribute('data-exclusive-group')
        ) ? 1 : 0;

        // 5. Batas Min / Max & Rentang Ganda
        $batasMin     = null;
        $batasMax     = null;
        $rentangGanda = null;

        $parseBound = static function ($raw): ?float {
            if ($raw === null || trim((string)$raw) === '') {
                return null;
            }
            $s = str_replace(',', '.', trim((string)$raw));
            if (!is_numeric($s)) {
                return null;
            }
            $v = (float)$s;
            if ($v <= -999999 || $v >= 999999) {
                return null;
            }
            return $v;
        };

        // 5a. Atribut data-rentang-ganda
        $rgAttr = trim((string)($visibleNode->getAttribute('data-rentang-ganda') ?: $mainNode->getAttribute('data-rentang-ganda')));
        if ($rgAttr !== '') {
            $rentangGanda = $rgAttr;
        }

        // 5b. changeRange2(id, min1, max1, min2, max2)
        if (preg_match('/changeRange2\s*\(\s*[\'"][^\'"]+[\'"]\s*,\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*\)/i', $cellHtml, $mR2)) {
            $rentangGanda = "{$mR2[1]},{$mR2[2]},{$mR2[3]},{$mR2[4]}";
            $batasMin     = $parseBound($mR2[1]);
            $batasMax     = $parseBound($mR2[4]);
        }
        // 5c. changeRange(id, min, max)
        elseif (preg_match('/changeRange\s*\(\s*[\'"][^\'"]+[\'"]\s*,\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*\)/i', $cellHtml, $mR1)) {
            $batasMin = $parseBound($mR1[1]);
            $batasMax = $parseBound($mR1[2]);
        }

        // 5d. Atribut HTML data-min / data-orig-min / min & data-max / data-orig-max / max
        if ($batasMin === null) {
            foreach (['data-orig-min', 'data-min', 'min'] as $attr) {
                $cand = $visibleNode->getAttribute($attr);
                if ($cand !== '') {
                    $batasMin = $parseBound($cand);
                    break;
                }
            }
        }
        if ($batasMax === null) {
            foreach (['data-orig-max', 'data-max', 'max'] as $attr) {
                $cand = $visibleNode->getAttribute($attr);
                if ($cand !== '') {
                    $batasMax = $parseBound($cand);
                    break;
                }
            }
        }

        // 6. Dropdown Satuan Dinamis (baca data-min/data-max langsung dari <option>!)
        $satuanOpsi = null;
        if ($hasUnitDropdown) {
            $uOpts = $xpath->query('.//option', $unitSelectNodes->item(0));
            $uList = [];
            $hasPerOptBounds = false;
            foreach ($uOpts as $opt) {
                $uVal = trim((string)$opt->textContent);
                if ($uVal === '') {
                    continue;
                }
                $oMin = $parseBound($opt->getAttribute('data-min'));
                $oMax = $parseBound($opt->getAttribute('data-max'));
                if ($oMin !== null || $oMax !== null) {
                    $hasPerOptBounds = true;
                }
                $uList[] = [
                    'unit' => $uVal,
                    'min'  => $oMin !== null ? $oMin : $batasMin,
                    'max'  => $oMax !== null ? $oMax : $batasMax,
                ];
            }
            if ($hasPerOptBounds && !empty($uList)) {
                $satuanOpsi = json_encode($uList, JSON_UNESCAPED_UNICODE);
            } elseif ($dbCol && isset(self::FALLBACK_UNIT_LIMITS[$dbCol])) {
                $satuanOpsi = json_encode(self::FALLBACK_UNIT_LIMITS[$dbCol], JSON_UNESCAPED_UNICODE);
            } elseif (!empty($uList)) {
                $satuanOpsi = json_encode($uList, JSON_UNESCAPED_UNICODE);
            }
        }

        // 7. Rumus otomatis dari atribut data-formula-type (jika dari file hard-code Form Builder)
        $rumusOtomatis = null;
        $fType = trim((string)$visibleNode->getAttribute('data-formula-type'));
        if ($fType !== '') {
            $rumusOtomatis = json_encode([
                'type'    => $fType,
                'in_col'  => $visibleNode->getAttribute('data-formula-in') ?: 'par013',
                'out_col' => $visibleNode->getAttribute('data-formula-out') ?: 'par014',
            ], JSON_UNESCAPED_UNICODE);
            $isReadonly = 1;
            $isRequired = 0;
        }

        $placeholder = trim((string)$visibleNode->getAttribute('placeholder'));

        return [
            'dbCol'          => $dbCol ?: null,
            'inputType'      => $inputType,
            'batasMin'       => $batasMin,
            'batasMax'       => $batasMax,
            'satuanOpsi'     => $satuanOpsi,
            'isReadonly'     => $isReadonly,
            'isRequired'     => $isRequired,
            'isExclusive'    => $isExclusive,
            'shiftRule'      => $shiftRule,
            'rumusOtomatis'  => $rumusOtomatis,
            'opsiDropdown'   => $opsiDropdown,
            'stepValue'      => $stepValue,
            'rentangGanda'   => $rentangGanda,
            'targetEvaluasi' => $targetEvaluasi,
            'placeholder'    => $placeholder,
        ];
    }

    /**
     * Ekstrak metadata untuk satu elemen input spesifik di dalam sel yang menampung beberapa input bertumpuk.
     */
    private function extractSingleElementMeta(\DOMElement $el, \DOMElement $cell, \DOMXPath $xpath): array
    {
        $elHtml = $el->ownerDocument ? $el->ownerDocument->saveHTML($el) : '';
        $dbCol  = $el->getAttribute('name') ?: $el->getAttribute('id');
        if ($dbCol) {
            $dbCol = strtolower(trim((string)preg_replace('/_(val|unit)$/i', '', (string)preg_replace('/\[.*\]$/', '', $dbCol))));
        }

        $inputType    = 'text';
        $opsiDropdown = null;
        $stepValue    = ($el->hasAttribute('step') && trim($el->getAttribute('step')) !== '') ? trim($el->getAttribute('step')) : 'any';
        $placeholder  = trim((string)$el->getAttribute('placeholder'));

        if (strtolower($el->nodeName) === 'select') {
            $inputType = 'dropdown_ok_ng';
            $optList   = [];
            foreach ($xpath->query('.//option', $el) as $oq) {
                $t = trim((string)$oq->textContent);
                if ($t !== '' && stripos($t, 'pilih') === false) {
                    $optList[] = $t;
                }
            }
            $isStdOk = true;
            foreach ($optList as $ol) {
                if (!in_array($ol, ['✔', '✖', '✔ (OK)', '✖ (NG)', 'OK', 'NG', 'V', 'X', '-'], true)) {
                    $isStdOk = false;
                    break;
                }
            }
            if (!$isStdOk && !empty($optList)) {
                $inputType    = 'dropdown_custom';
                $opsiDropdown = implode(',', $optList);
            }
        } elseif (strtolower($el->nodeName) === 'textarea') {
            $inputType = 'textarea';
        } else {
            $typeAttr = strtolower($el->getAttribute('type'));
            if ($typeAttr === 'date') {
                $inputType = 'date';
            } elseif ($typeAttr === 'time') {
                $inputType = 'time';
            } elseif ($typeAttr === 'number' || $el->hasAttribute('step') || $el->hasAttribute('data-min') || $el->hasAttribute('data-max') || stripos($elHtml, 'changeRange') !== false) {
                $inputType = 'number';
            }
        }

        $isReadonly = $el->hasAttribute('readonly') ? 1 : 0;
        $isRequired = (!$isReadonly && ($el->hasAttribute('required') || $el->getAttribute('data-is-required') === '1')) ? 1 : 0;

        $parseBound = static function ($raw): ?float {
            if ($raw === null || trim((string)$raw) === '') return null;
            $s = str_replace(',', '.', trim((string)$raw));
            if (!is_numeric($s)) return null;
            $v = (float)$s;
            return ($v <= -999999 || $v >= 999999) ? null : $v;
        };

        $batasMin     = null;
        $batasMax     = null;
        $rentangGanda = trim((string)$el->getAttribute('data-rentang-ganda')) ?: null;
        if (preg_match('/changeRange2\s*\(\s*[\'"][^\'"]+[\'"]\s*,\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*\)/i', $elHtml, $mR2)) {
            $rentangGanda = "{$mR2[1]},{$mR2[2]},{$mR2[3]},{$mR2[4]}";
            $batasMin     = $parseBound($mR2[1]);
            $batasMax     = $parseBound($mR2[4]);
        } elseif (preg_match('/changeRange\s*\(\s*[\'"][^\'"]+[\'"]\s*,\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*\)/i', $elHtml, $mR1)) {
            $batasMin = $parseBound($mR1[1]);
            $batasMax = $parseBound($mR1[2]);
        }
        if ($batasMin === null) {
            foreach (['data-orig-min', 'data-min', 'min'] as $attr) {
                if ($el->getAttribute($attr) !== '') { $batasMin = $parseBound($el->getAttribute($attr)); break; }
            }
        }
        if ($batasMax === null) {
            foreach (['data-orig-max', 'data-max', 'max'] as $attr) {
                if ($el->getAttribute($attr) !== '') { $batasMax = $parseBound($el->getAttribute($attr)); break; }
            }
        }

        return [
            'dbCol'          => $dbCol ?: null,
            'inputType'      => $inputType,
            'batasMin'       => $batasMin,
            'batasMax'       => $batasMax,
            'stdNilai'       => null,
            'satuanOpsi'     => null,
            'isReadonly'     => $isReadonly,
            'isRequired'     => $isRequired,
            'isExclusive'    => 0,
            'shiftRule'      => 'all',
            'rumusOtomatis'  => null,
            'opsiDropdown'   => $opsiDropdown,
            'stepValue'      => $stepValue,
            'rentangGanda'   => $rentangGanda,
            'targetEvaluasi' => null,
            'placeholder'    => $placeholder,
        ];
    }

    /**
     * Tentukan apakah form Startup berformat Menurun (startup) atau Mendatar (startup_horizontal).
     *
     * Aturan akurat untuk seluruh 172 file:
     * - Startup Menurun: punya baris bernomor (1, 2, 3...) dan/atau kombinasi baris 1-input (single) + blok Sub-Matriks (multi).
     * - Startup Mendatar: tidak ada baris 1-input (seluruh baris input punya >1 parameter menyamping, mis. fl18-s-csa/ag/bi/tc/lc/mk),
     *   ATAU tidak punya kolom nomor baris (1, 2, 3...) dan baris multi-input >= baris single-input (mis. fl18-s-bi3).
     */
    private function classifyStartupOrientation(array $parsedTables): string
    {
        $singleRows      = 0;
        $multiRows       = 0;
        $hasNumberedRows = false;

        foreach ($parsedTables as $tData) {
            $cellList     = $tData['cellList'];
            $numTheadRows = $tData['numTheadRows'];
            $basesByRow   = [];

            foreach ($cellList as $node) {
                if ($node['isHeader'] || $node['r'] < $numTheadRows) {
                    continue;
                }
                if (!$node['isLeaf'] && $node['c'] === 0 && preg_match('/^\d+\.?$/', trim($node['name']))) {
                    $hasNumberedRows = true;
                }
                if ($node['isLeaf']) {
                    $rawCol  = strtolower((string)($node['dbCol'] ?? $node['id']));
                    $baseKey = preg_replace('/[abc]$/i', '', $rawCol);
                    $basesByRow[$node['r']][$baseKey] = true;
                }
            }

            foreach ($basesByRow as $bSet) {
                if (count($bSet) > 1) {
                    $multiRows++;
                } else {
                    $singleRows++;
                }
            }
        }

        if ($multiRows > 0 && $singleRows === 0) {
            return 'startup_horizontal';
        }
        if (!$hasNumberedRows && $multiRows > 0 && $multiRows >= $singleRows) {
            return 'startup_horizontal';
        }
        return 'startup';
    }

    /**
     * Ekstrak pohon parameter untuk STARTUP MENURUN (VERTIKAL),
     * termasuk dukungan penuh Blok Sub-Matriks Menyamping (In side | Out side, LD/MS/PD Head A/B, Box ID | J).
     */
    private function extractStartupVerticalNodes(array $tData): array
    {
        $matrix       = $tData['matrix'];
        $cellList     = $tData['cellList'];
        $numTheadRows = $tData['numTheadRows'];
        $totalRows    = $tData['totalRows'];
        $tableIdx     = $tData['table_index'];

        // Kumpulkan sel leaf per baris tbody (diurutkan kiri -> kanan)
        $leavesByRow = [];
        for ($r = $numTheadRows; $r < $totalRows; $r++) {
            $seen = [];
            $rowLeaves = [];
            if (!empty($matrix[$r])) {
                ksort($matrix[$r]);
                foreach ($matrix[$r] as $c => $cid) {
                    if (isset($seen[$cid])) {
                        continue;
                    }
                    $seen[$cid] = true;
                    $nd = $cellList[$cid];
                    if ($nd['isLeaf'] && $nd['r'] === $r) {
                        $rowLeaves[] = $nd;
                    }
                }
            }
            if (!empty($rowLeaves)) {
                $leavesByRow[$r] = $rowLeaves;
            }
        }

        $rootNodes    = [];
        $nodeRefById  = []; // cellId -> reference to node array in tree
        $consumedRows = [];

        // Helper rekursif untuk melampirkan child ke node tree menggunakan referensi path
        $attachRegularLeaf = function (array $chainIds, array $leafCell, string $leafShiftRule, bool $isAbcRow = false) use (
            &$rootNodes,
            &$nodeRefById,
            $cellList,
            $tableIdx
        ): void {
            $extraLeaves = (!$isAbcRow && !empty($leafCell['extraLeaves']) && is_array($leafCell['extraLeaves']) && count($leafCell['extraLeaves']) > 1)
                ? $leafCell['extraLeaves']
                : [];

            $buildExtraChildren = function () use ($extraLeaves, $leafCell, $tableIdx, $leafShiftRule): array {
                $kids = [];
                foreach ($extraLeaves as $eIdx => $subLf) {
                    $subMeta = array_merge($leafCell, $subLf);
                    $ph = trim((string)($subLf['placeholder'] ?? ''));
                    if ($ph !== '') {
                        $subLbl = $ph;
                    } elseif (($subLf['inputType'] ?? '') === 'dropdown_ok_ng') {
                        $subLbl = 'Judgement';
                    } else {
                        $subLbl = 'Input ' . ($eIdx + 1);
                    }
                    $kids[] = $this->makeLeafRowArray($subLbl, $subMeta, $tableIdx, $leafShiftRule);
                }
                return $kids;
            };

            $totalChain = count($chainIds);
            if ($totalChain === 0) {
                if (!empty($extraLeaves)) {
                    foreach ($buildExtraChildren() as $ek) {
                        $rootNodes[] = $ek;
                    }
                } else {
                    $rootNodes[] = $this->makeLeafRowArray($leafCell['dbCol'] ? strtoupper($leafCell['dbCol']) : 'Parameter', $leafCell, $tableIdx, $leafShiftRule);
                }
                return;
            }

            $targetList = &$rootNodes;
            foreach ($chainIds as $idx => $chId) {
                $chNode     = $cellList[$chId];
                $isLastText = ($idx === $totalChain - 1);

                if ($isLastText) {
                    if (!empty($extraLeaves)) {
                        $targetList[] = [
                            'table_index'    => $tableIdx,
                            'nama_parameter' => $chNode['name'],
                            'kolom_db'       => null,
                            'tipe_input'     => null,
                            'shift_rule'     => $leafShiftRule,
                            'is_exclusive'   => 0,
                            'children'       => $buildExtraChildren(),
                        ];
                    } else {
                        $targetList[] = $this->makeLeafRowArray($chNode['name'], $leafCell, $tableIdx, $leafShiftRule);
                    }
                    if ($leafCell['isExclusive'] && $idx > 0) {
                        $prevId = $chainIds[$idx - 1];
                        if (isset($nodeRefById[$prevId])) {
                            $nodeRefById[$prevId]['is_exclusive'] = 1;
                        }
                    }
                } else {
                    if (!isset($nodeRefById[$chId])) {
                        $newBranch = [
                            'table_index'    => $tableIdx,
                            'nama_parameter' => $chNode['name'],
                            'kolom_db'       => null,
                            'tipe_input'     => null,
                            'shift_rule'     => $leafShiftRule,
                            'is_exclusive'   => 0,
                            'children'       => [],
                        ];
                        $targetList[] = $newBranch;
                        $lastIdx = count($targetList) - 1;
                        $nodeRefById[$chId] = &$targetList[$lastIdx];
                    }
                    $targetList = &$nodeRefById[$chId]['children'];
                }
            }
        };

        for ($r = $numTheadRows; $r < $totalRows; $r++) {
            if (!empty($consumedRows[$r]) || empty($leavesByRow[$r])) {
                continue;
            }

            $rowLeaves = $leavesByRow[$r];

            // Cek apakah baris ini mode split_abc (parXXXa, parXXXb, parXXXc pada 1 baris)
            $nonAbcLeaves = [];
            $abcBaseSeen  = [];
            $isAbcRow     = false;
            foreach ($rowLeaves as $lf) {
                $rawCol = strtolower((string)($lf['dbCol'] ?? ''));
                if (preg_match('/^(par\d+)([abc])$/i', $rawCol, $mAbc)) {
                    $isAbcRow = true;
                    $base = strtolower($mAbc[1]);
                    if (!isset($abcBaseSeen[$base])) {
                        $abcBaseSeen[$base] = true;
                        $lfCopy = $lf;
                        $lfCopy['dbCol'] = $base;
                        $nonAbcLeaves[] = $lfCopy;
                    }
                } else {
                    $nonAbcLeaves[] = $lf;
                }
            }

            // KASUS 1: Baris 1 input (normal atau split_abc)
            if (count($nonAbcLeaves) === 1) {
                $leafCell      = $nonAbcLeaves[0];
                $leafShiftRule = $isAbcRow ? 'split_abc' : ($leafCell['shiftRule'] ?: 'all');
                $chainIds      = $this->collectLeftLabelChain($matrix, $cellList, $r, $leafCell['c']);
                $attachRegularLeaf($chainIds, $leafCell, $leafShiftRule, $isAbcRow);
                $consumedRows[$r] = true;
                continue;
            }

            // KASUS 2: Baris punya >= 2 input menyamping -> BLOK SUB-MATRIKS!
            $subMatrixBlock = $this->extractStartupSubMatrixBlock(
                $matrix,
                $cellList,
                $leavesByRow,
                $r,
                $numTheadRows,
                $totalRows,
                $tableIdx,
                $consumedRows
            );
            if ($subMatrixBlock !== null) {
                $rootNodes[] = $subMatrixBlock;
            }
        }

        return $rootNodes;
    }

    /**
     * Kumpulkan rantai sel teks di sebelah kiri sel input pada baris $r (melewati kolom nomor di c=0).
     */
    private function collectLeftLabelChain(array $matrix, array $cellList, int $r, int $cInput): array
    {
        $chain = [];
        for ($c = 0; $c < $cInput; $c++) {
            if (!isset($matrix[$r][$c])) {
                continue;
            }
            $leftId = $matrix[$r][$c];
            if (in_array($leftId, $chain, true)) {
                continue;
            }
            $leftNode = $cellList[$leftId];
            if ($leftNode['isLeaf'] || $leftNode['name'] === '') {
                continue;
            }
            if ($leftNode['c'] === 0 && preg_match('/^\d+\.?$/', trim($leftNode['name']))) {
                continue;
            }
            $chain[] = $leftId;
        }
        return $chain;
    }

    /**
     * Ekstrak 1 Blok Sub-Matriks Menyamping (baik multi-baris ber-rowspan seperti sl33-s-ft / sl56-s-wb1
     * maupun 1 baris multi-kolom dengan header di thead seperti fl18-s-bi2 / fl18-s-ft1).
     */
    private function extractStartupSubMatrixBlock(
        array $matrix,
        array $cellList,
        array $leavesByRow,
        int $triggerRow,
        int $numTheadRows,
        int $totalRows,
        int $tableIdx,
        array &$consumedRows
    ): ?array {
        $triggerLeaves = $leavesByRow[$triggerRow];
        $firstInputCol = $triggerLeaves[0]['c'];

        // Cari sel induk utama di sebelah kiri yang punya rowspan > 1 mencakup $triggerRow
        $ownerCell = null;
        for ($c = 0; $c < $firstInputCol; $c++) {
            if (!isset($matrix[$triggerRow][$c])) {
                continue;
            }
            $cand = $cellList[$matrix[$triggerRow][$c]];
            if ($cand['isLeaf'] || $cand['name'] === '') {
                continue;
            }
            if ($cand['c'] === 0 && preg_match('/^\d+\.?$/', trim($cand['name']))) {
                continue;
            }
            if ($cand['rowspan'] > 1) {
                $ownerCell = $cand;
                break;
            }
        }

        if ($ownerCell !== null) {
            $blockStartR = $ownerCell['r'];
            $blockEndR   = min($totalRows - 1, $ownerCell['r'] + $ownerCell['rowspan'] - 1);
            $parentName  = $ownerCell['name'];
            $ownerEndCol = $ownerCell['c'] + $ownerCell['colspan'];
        } else {
            // Single-row multi-input block (mis. fl18-s-bi2 baris 1..7, atau fl18-s-ft1 baris 1)
            $blockStartR = $triggerRow;
            $blockEndR   = $triggerRow;
            $leftChain   = $this->collectLeftLabelChain($matrix, $cellList, $triggerRow, $firstInputCol);
            if (!empty($leftChain)) {
                $firstLblCell = $cellList[$leftChain[0]];
                $parentName   = $firstLblCell['name'];
                $ownerEndCol  = $firstLblCell['c'] + $firstLblCell['colspan'];
            } else {
                $parentName  = 'Sub-Matriks';
                $ownerEndCol = 0;
            }
        }

        $subHdrRows = [];
        $dataRows   = [];
        for ($rr = $blockStartR; $rr <= $blockEndR; $rr++) {
            $consumedRows[$rr] = true;
            if (!empty($leavesByRow[$rr])) {
                $dataRows[] = $rr;
            } else {
                $subHdrRows[] = $rr;
            }
        }

        if (empty($dataRows)) {
            return null;
        }

        // Hitung posisi kolom tiap sel input dari baris data pertama yang punya jumlah input terbanyak
        $templateRow = $dataRows[0];
        foreach ($dataRows as $dr) {
            if (count($leavesByRow[$dr]) > count($leavesByRow[$templateRow])) {
                $templateRow = $dr;
            }
        }
        $templateLeaves = $leavesByRow[$templateRow];
        $minInputCol    = $templateLeaves[0]['c'];

        // Cari kolom catatan/standar yang membentang penuh di seluruh blok (mis. "Ukur standard sample pada setiap holder" di sl33-s-ft.php)
        $parentStdNote     = null;
        $fullSpanNoteCols  = [];
        $blockRowSpanTotal = $blockEndR - $blockStartR + 1;
        if ($blockRowSpanTotal > 1) {
            for ($c = $ownerEndCol; $c < $minInputCol; $c++) {
                if (!isset($matrix[$blockStartR][$c])) {
                    continue;
                }
                $midCell = $cellList[$matrix[$blockStartR][$c]];
                if (!$midCell['isLeaf'] && $midCell['name'] !== '' && $midCell['rowspan'] >= $blockRowSpanTotal) {
                    if ($parentStdNote === null) {
                        $parentStdNote = $midCell['name'];
                    } elseif (strpos($parentStdNote, $midCell['name']) === false) {
                        $parentStdNote .= "\n" . $midCell['name'];
                    }
                    for ($cc = $midCell['c']; $cc < $midCell['c'] + $midCell['colspan']; $cc++) {
                        $fullSpanNoteCols[$cc] = true;
                    }
                }
            }
        }

        // Bangun std_header dari sel teks di baris sub-header di antara ownerCell dan kolom input pertama
        $stdHdrParts = [];
        foreach ($subHdrRows as $shr) {
            for ($c = $ownerEndCol; $c < $minInputCol; $c++) {
                if (!empty($fullSpanNoteCols[$c]) || !isset($matrix[$shr][$c])) {
                    continue;
                }
                $sc = $cellList[$matrix[$shr][$c]];
                if (!$sc['isLeaf'] && $sc['name'] !== '' && !in_array($sc['name'], $stdHdrParts, true)) {
                    $stdHdrParts[] = $sc['name'];
                }
            }
        }
        $stdHeader = implode(' / ', $stdHdrParts);
        if ($stdHeader === '' && $numTheadRows > 0 && $blockStartR === $blockEndR) {
            // Ambil judul kolom Standard dari thead untuk single-row multi-input (mis. fl18-s-bi2)
            for ($c = $ownerEndCol; $c < $minInputCol; $c++) {
                for ($hr = 0; $hr < $numTheadRows; $hr++) {
                    if (!isset($matrix[$hr][$c])) continue;
                    $hc = $cellList[$matrix[$hr][$c]];
                    if ($hc['name'] !== '' && !in_array($hc['name'], $stdHdrParts, true)) {
                        $stdHdrParts[] = $hc['name'];
                    }
                }
            }
            $stdHeader = implode(' / ', $stdHdrParts);
        }

        // Bangun definisi kolom menyamping (1 tingkat atau 2 tingkat group+label)
        $columns = [];
        foreach ($templateLeaves as $cIdx => $tLeaf) {
            $colKey = 'c' . ($cIdx + 1);
            $inCol  = $tLeaf['c'];

            $hdrStack = [];
            if (!empty($subHdrRows)) {
                foreach ($subHdrRows as $shr) {
                    if (!isset($matrix[$shr][$inCol])) {
                        continue;
                    }
                    $hCell = $cellList[$matrix[$shr][$inCol]];
                    if (!$hCell['isLeaf'] && $hCell['name'] !== '' && !in_array($hCell['name'], $hdrStack, true)) {
                        $hdrStack[] = $hCell['name'];
                    }
                }
            } else {
                // Tidak ada sub-header di tbody -> baca header kolom dari <thead> tepat di atas $inCol
                for ($hr = 0; $hr < $numTheadRows; $hr++) {
                    if (!isset($matrix[$hr][$inCol])) {
                        continue;
                    }
                    $hCell = $cellList[$matrix[$hr][$inCol]];
                    $hTxt  = $hCell['name'];
                    if ($hTxt === '' || stripos($hTxt, 'Hasil Start Up') !== false || strtolower($hTxt) === 'check') {
                        continue;
                    }
                    if (!in_array($hTxt, $hdrStack, true)) {
                        $hdrStack[] = $hTxt;
                    }
                }
            }

            $group = '';
            $label = 'Col ' . ($cIdx + 1);
            if (count($hdrStack) >= 2) {
                $group = $hdrStack[0];
                $label = implode(' ', array_slice($hdrStack, 1));
            } elseif (count($hdrStack) === 1) {
                $label = $hdrStack[0];
            }

            $colTipe = $tLeaf['inputType'] ?: 'text';
            if (!in_array($colTipe, ['number', 'text', 'dropdown_ok_ng', 'dropdown_custom', 'date', 'time', 'textarea'], true)) {
                $colTipe = 'text';
            }

            $columns[] = [
                'key'           => $colKey,
                'group'         => $group,
                'label'         => $label,
                'tipe_input'    => $colTipe,
                'opsi_dropdown' => $tLeaf['opsiDropdown'] ?? '',
                'step_value'    => $tLeaf['stepValue'] ?: 'any',
                'is_required'   => $tLeaf['isRequired'] ? 1 : 0,
            ];
        }

        // Bangun baris sub-item + sel-selnya
        $rowNodes = [];
        foreach ($dataRows as $rSeq => $dr) {
            $rLabelParts = [];
            for ($c = $ownerEndCol; $c < $minInputCol; $c++) {
                if (!empty($fullSpanNoteCols[$c]) || !isset($matrix[$dr][$c])) {
                    continue;
                }
                $lc = $cellList[$matrix[$dr][$c]];
                if (!$lc['isLeaf'] && $lc['name'] !== '' && !in_array($lc['name'], $rLabelParts, true)) {
                    $rLabelParts[] = $lc['name'];
                }
            }
            $rowLabel = !empty($rLabelParts) ? implode(' - ', $rLabelParts) : ('Baris ' . ($rSeq + 1));

            // Petakan sel leaf baris ini ke kolom $columns berdasarkan posisi kolom ($c) atau urutan
            $rowLeafList = $leavesByRow[$dr];
            $cellChildren = [];
            foreach ($columns as $cIdx => $colDef) {
                $leafCell = $rowLeafList[$cIdx] ?? null;
                if (!$leafCell) {
                    continue;
                }
                $fullColLbl = SubMatrixHelper::fullColLabel($colDef);
                $cellChildren[] = [
                    'table_index'     => $tableIdx,
                    'nama_parameter'  => $fullColLbl,
                    'kolom_db'        => $leafCell['dbCol'],
                    'tipe_input'      => $leafCell['inputType'],
                    'batas_min'       => $leafCell['batasMin'],
                    'batas_max'       => $leafCell['batasMax'],
                    'posisi_grid'     => $colDef['key'],
                    'satuan_opsi'     => $leafCell['satuanOpsi'],
                    'is_readonly'     => $leafCell['isReadonly'],
                    'is_required'     => $leafCell['isRequired'],
                    'shift_rule'      => 'all',
                    'opsi_dropdown'   => $leafCell['opsiDropdown'],
                    'step_value'      => $leafCell['stepValue'],
                    'rentang_ganda'   => $leafCell['rentangGanda'],
                    'target_evaluasi' => $leafCell['targetEvaluasi'],
                    'standar_nilai'   => $leafCell['stdNilai'],
                    'children'        => [],
                ];
            }

            $rowNodes[] = [
                'table_index'    => $tableIdx,
                'nama_parameter' => $rowLabel,
                'kolom_db'       => null,
                'tipe_input'     => null,
                'shift_rule'     => 'all',
                'standar_nilai'  => null,
                'children'       => $cellChildren,
            ];
        }

        $matrixJson = json_encode([
            'columns'    => $columns,
            'std_header' => $stdHeader,
        ], JSON_UNESCAPED_UNICODE);

        return [
            'table_index'    => $tableIdx,
            'nama_parameter' => $parentName,
            'kolom_db'       => null,
            'tipe_input'     => 'sub_matrix',
            'shift_rule'     => 'all',
            'matrix_config'  => $matrixJson,
            'standar_nilai'  => $parentStdNote,
            'children'       => $rowNodes,
        ];
    }

    /**
     * Ekstrak pohon parameter untuk tabel MENDATAR (Startup Horizontal, Production, Foregoing),
     * mendukung multi-tier headers, Matriks 2D (Sample 1 / X-Y-Z-θ / Sample 1 - Side 1), dan kolom statis (header_only).
     */
    private function extractHorizontalNodes(array $tData, string $kategori): array
    {
        $matrix       = $tData['matrix'];
        $cellList     = $tData['cellList'];
        $numTheadRows = $tData['numTheadRows'];
        $tableIdx     = $tData['table_index'];

        $inputsPerCol  = [];
        $firstInputRow = [];
        $bodyLeaves    = [];

        foreach ($cellList as $node) {
            $isStaticBodyCol = ($kategori === 'startup_horizontal' && !$node['isHeader'] && !$node['isLeaf'] && $node['name'] !== '');
            if ($node['isLeaf'] || $isStaticBodyCol) {
                // Pada tabel Matriks 2D (mis. fl18-s-csa Shift A/B/C), jangan masukkan kolom label baris ("A", "B", "C") sebagai kolom statis!
                if ($isStaticBodyCol && $node['c'] === 0) {
                    // Cek apakah kolom c=0 punya >1 baris teks (label baris seperti Shift A, B, C)
                    $col0TextCount = 0;
                    foreach ($cellList as $peer) {
                        if (!$peer['isHeader'] && !$peer['isLeaf'] && $peer['c'] === 0 && $peer['name'] !== '') {
                            $col0TextCount++;
                        }
                    }
                    if ($col0TextCount > 1) {
                        continue;
                    }
                }
                $c = $node['c'];
                $inputsPerCol[$c] = ($inputsPerCol[$c] ?? 0) + 1;
                if (!isset($firstInputRow[$c]) || $node['r'] < $firstInputRow[$c]) {
                    $firstInputRow[$c] = $node['r'];
                }
                $node['_isStaticBody'] = $isStaticBodyCol;
                $bodyLeaves[] = $node;
            }
        }

        usort($bodyLeaves, static function ($a, $b) {
            if ($a['c'] === $b['c']) {
                return $a['r'] <=> $b['r'];
            }
            return $a['c'] <=> $b['c'];
        });

        // Deteksi judul kolom label baris (mis. "Sample", "Pos", "Shift", "Object/Sample") dari thead di kolom kiri
        $gridHeaderLabel = '';
        $minLeafCol = !empty($bodyLeaves) ? min(array_column($bodyLeaves, 'c')) : 0;
        if ($minLeafCol > 0 && $numTheadRows > 0) {
            $lblParts = [];
            for ($c = 0; $c < $minLeafCol; $c++) {
                // Pastikan kolom ini bukan kolom input tersendiri
                if (isset($inputsPerCol[$c])) {
                    continue;
                }
                for ($hr = $numTheadRows - 1; $hr >= 0; $hr--) {
                    if (!isset($matrix[$hr][$c])) continue;
                    $hc = $cellList[$matrix[$hr][$c]];
                    if ($hc['name'] !== '' && !in_array($hc['name'], $lblParts, true)) {
                        $lblParts[] = $hc['name'];
                        break;
                    }
                }
            }
            if (!empty($lblParts)) {
                $gridHeaderLabel = implode(' / ', $lblParts);
            }
        }

        // Pre-scan: deteksi header terdalam (colspan > 1) yang menaungi >= 2 kolom multi-baris berdampingan
        // (mis. @ Dimension Measurement & Middle Electrode (@20000 kali) di sl38-p-cs: 2 kolom x 2 baris = 1./2. & 3./4.)
        $chainByCol           = [];
        $colsPerDeepestHeader = [];
        $placeholdersByCol    = [];
        foreach ($bodyLeaves as $lcPre) {
            $colPre = $lcPre['c'];
            $phPre  = trim((string)($lcPre['placeholder'] ?? ''));
            if ($phPre !== '') {
                if (!isset($placeholdersByCol[$colPre])) {
                    $placeholdersByCol[$colPre] = [];
                }
                if (!in_array($phPre, $placeholdersByCol[$colPre], true)) {
                    $placeholdersByCol[$colPre][] = $phPre;
                }
            }
            if (isset($chainByCol[$colPre])) {
                continue;
            }
            $topLimPre = $firstInputRow[$colPre] ?? $lcPre['r'];
            $chPre = [];
            for ($rPre = 0; $rPre < $topLimPre; $rPre++) {
                if (!isset($matrix[$rPre][$colPre])) continue;
                $upIdPre = $matrix[$rPre][$colPre];
                if (in_array($upIdPre, $chPre, true)) continue;
                $upNodePre = $cellList[$upIdPre];
                if ($upNodePre['isLeaf'] || $upNodePre['name'] === '') continue;
                $chPre[] = $upIdPre;
            }
            $chainByCol[$colPre] = $chPre;
            if (!empty($chPre) && (($inputsPerCol[$colPre] ?? 1) > 1)) {
                $deepId = $chPre[count($chPre) - 1];
                $colsPerDeepestHeader[$deepId][$colPre] = true;
            }
        }

        $rootNodes   = [];
        $nodeRefById = [];
        $colOrdCounterByHdr = [];

        foreach ($bodyLeaves as $leafCell) {
            $rInput   = $leafCell['r'];
            $c        = $leafCell['c'];
            $chain    = $chainByCol[$c] ?? [];

            $totalChain    = count($chain);
            $isMultiRowCol = (($inputsPerCol[$c] ?? 1) > 1);
            $extraLeaves   = (!empty($leafCell['extraLeaves']) && is_array($leafCell['extraLeaves'])) ? $leafCell['extraLeaves'] : [];

            // KASUS KHUSUS: 1 sel <td> berisi >= 2 input parXXX bertumpuk (mis. Reject Item 2-4 baris di VI/WBQC/FT/HT atau Dimension 1./2. di CS)
            if (count($extraLeaves) > 1 && !$isMultiRowCol) {
                // Pisahkan header induk grup (colspan > 1) dari header item bertumpuk (colspan == 1 di bawahnya)
                $groupChain   = [];
                $stackedHdrs  = [];
                $passedGroup  = false;
                foreach ($chain as $chId) {
                    $chNd = $cellList[$chId];
                    if (!$passedGroup && $chNd['colspan'] > 1) {
                        $groupChain[] = $chId;
                    } else {
                        $passedGroup   = true;
                        $stackedHdrs[] = $chNd;
                    }
                }

                // Jika tidak ada header grup (mis. Dimension Measurement dengan colspan=2 dan 0 stackedHdrs), pakai seluruh $chain sebagai induk
                if (empty($stackedHdrs) && !empty($groupChain)) {
                    $parentChain = $groupChain;
                } else {
                    $parentChain = $groupChain;
                }

                $targetList = &$rootNodes;
                foreach ($parentChain as $chId) {
                    $chNode = $cellList[$chId];
                    if (!isset($nodeRefById[$chId])) {
                        $newBranch = [
                            'table_index'     => $tableIdx,
                            'nama_parameter'  => $chNode['name'],
                            'kolom_db'        => null,
                            'tipe_input'      => null,
                            'standar_dinamis' => $chNode['standarDinamis'],
                            'children'        => [],
                        ];
                        $targetList[] = $newBranch;
                        $lastIdx = count($targetList) - 1;
                        $nodeRefById[$chId] = &$targetList[$lastIdx];
                    }
                    $targetList = &$nodeRefById[$chId]['children'];
                }

                // Lampirkan setiap input bertumpuk sebagai parameter saudara di bawah grup induknya
                foreach ($extraLeaves as $sIdx => $subLf) {
                    if (isset($stackedHdrs[$sIdx]) && $stackedHdrs[$sIdx]['name'] !== '') {
                        $subName = $stackedHdrs[$sIdx]['name'];
                    } elseif (!empty($subLf['placeholder'])) {
                        $subName = $subLf['placeholder'];
                    } elseif (!empty($stackedHdrs[0]['name'])) {
                        $subName = $stackedHdrs[0]['name'] . ' (' . ($sIdx + 1) . ')';
                    } else {
                        $subName = 'Item ' . ($sIdx + 1);
                    }

                    $targetList[] = [
                        'table_index'     => $tableIdx,
                        'nama_parameter'  => $subName,
                        'kolom_db'        => $subLf['dbCol'],
                        'tipe_input'      => $subLf['inputType'],
                        'batas_min'       => $subLf['batasMin'],
                        'batas_max'       => $subLf['batasMax'],
                        'satuan_opsi'     => $subLf['satuanOpsi'],
                        'is_readonly'     => $subLf['isReadonly'],
                        'is_required'     => $subLf['isReadonly'] ? 0 : $subLf['isRequired'],
                        'shift_rule'      => 'all',
                        'rumus_otomatis'  => null,
                        'standar_dinamis' => null,
                        'standar_nilai'   => $subLf['stdNilai'],
                        'opsi_dropdown'   => $subLf['opsiDropdown'],
                        'step_value'      => $subLf['stepValue'],
                        'rentang_ganda'   => $subLf['rentangGanda'],
                        'target_evaluasi' => $subLf['targetEvaluasi'],
                        'children'        => [],
                    ];
                }
                continue;
            }

            $targetList    = &$rootNodes;

            foreach ($chain as $idx => $chId) {
                $chNode       = $cellList[$chId];
                $isLastHeader = ($idx === $totalChain - 1);

                if ($isLastHeader && !$isMultiRowCol) {
                    $autoFormula = $leafCell['rumusOtomatis'];
                    $isRo        = $leafCell['isReadonly'];
                    $dbCol       = $leafCell['dbCol'];
                    $hNameLower  = strtolower($chNode['name']);

                    if ($kategori === 'production' && $autoFormula === null) {
                        if ($dbCol === 'par015' && ($hNameLower === 'ng' || $hNameLower === 'others' || $hNameLower === 'reject')) {
                            $autoFormula = json_encode(['type' => 'ng', 'in_col' => 'par013', 'out_col' => 'par014']);
                            $isRo = 1;
                        } elseif ($dbCol === 'par016' && strpos($hNameLower, 'yield') !== false) {
                            $autoFormula = json_encode(['type' => 'yield', 'in_col' => 'par013', 'out_col' => 'par014']);
                            $isRo = 1;
                        } elseif ($dbCol === 'par019' && $hNameLower === 'ng') {
                            $autoFormula = json_encode(['type' => 'ng', 'in_col' => 'par017', 'out_col' => 'par018']);
                            $isRo = 1;
                        } elseif ($dbCol === 'par020' && $hNameLower === '%') {
                            $autoFormula = json_encode(['type' => 'yield', 'in_col' => 'par017', 'out_col' => 'par018']);
                            $isRo = 1;
                        }
                    }

                    $finalTipeInput = !empty($leafCell['_isStaticBody']) ? 'header_only' : $leafCell['inputType'];
                    $finalStdNilai  = !empty($leafCell['_isStaticBody']) ? $leafCell['name'] : $leafCell['stdNilai'];

                    $targetList[] = [
                        'table_index'     => $tableIdx,
                        'nama_parameter'  => $chNode['name'],
                        'kolom_db'        => $dbCol,
                        'tipe_input'      => $finalTipeInput,
                        'batas_min'       => $leafCell['batasMin'],
                        'batas_max'       => $leafCell['batasMax'],
                        'satuan_opsi'     => $leafCell['satuanOpsi'],
                        'is_readonly'     => $isRo,
                        'is_required'     => $isRo ? 0 : $leafCell['isRequired'],
                        'shift_rule'      => $leafCell['shiftRule'] ?: 'all',
                        'rumus_otomatis'  => $autoFormula,
                        'standar_dinamis' => $chNode['standarDinamis'],
                        'standar_nilai'   => $finalStdNilai,
                        'opsi_dropdown'   => $leafCell['opsiDropdown'],
                        'step_value'      => $leafCell['stepValue'],
                        'rentang_ganda'   => $leafCell['rentangGanda'],
                        'target_evaluasi' => $leafCell['targetEvaluasi'],
                        'children'        => [],
                    ];
                } else {
                    if (!isset($nodeRefById[$chId])) {
                        $newBranch = [
                            'table_index'     => $tableIdx,
                            'nama_parameter'  => $chNode['name'],
                            'kolom_db'        => null,
                            'tipe_input'      => null,
                            'standar_dinamis' => $chNode['standarDinamis'],
                            'children'        => [],
                        ];
                        $targetList[] = $newBranch;
                        $lastIdx = count($targetList) - 1;
                        $nodeRefById[$chId] = &$targetList[$lastIdx];
                    }
                    $targetList = &$nodeRefById[$chId]['children'];
                }
            }

            if ($isMultiRowCol || empty($chain)) {
                // Jika header terdalam menaungi >= 2 kolom multi-baris berdampingan (colspan > 1), pisahkan menjadi sub-kolom terpisah (cth: "1. / 2." dan "3. / 4.")
                if ($isMultiRowCol && !empty($chain)) {
                    $deepId = $chain[$totalChain - 1];
                    if (count($colsPerDeepestHeader[$deepId] ?? []) > 1) {
                        $subKey = $deepId . '__subc_' . $c;
                        if (!isset($nodeRefById[$subKey])) {
                            $colOrdCounterByHdr[$deepId] = ($colOrdCounterByHdr[$deepId] ?? 0) + 1;
                            $phList   = $placeholdersByCol[$c] ?? [];
                            $subTitle = !empty($phList) ? implode(' / ', $phList) : ('Kolom ' . $colOrdCounterByHdr[$deepId]);
                            $subBranch = [
                                'table_index'     => $tableIdx,
                                'nama_parameter'  => $subTitle,
                                'kolom_db'        => null,
                                'tipe_input'      => null,
                                'standar_dinamis' => null,
                                'children'        => [],
                            ];
                            $targetList[] = $subBranch;
                            $lastSubIdx = count($targetList) - 1;
                            $nodeRefById[$subKey] = &$targetList[$lastSubIdx];
                        }
                        $targetList = &$nodeRefById[$subKey]['children'];
                    }
                }

                // Bangun label baris dari sisi kiri (gabungkan Sample 1 + Side 1 jika ada label induk ber-rowspan > 1!)
                // Sekaligus tangkap judul header kolom label tsb (mis. "Label" pada sl38-f-fcs, "Pos" pada foregoing lain)
                $rowLabelParts    = [];
                $localHdrParts    = [];
                for ($cLeft = 0; $cLeft < $c; $cLeft++) {
                    if (!isset($matrix[$rInput][$cLeft])) {
                        continue;
                    }
                    $leftNode = $cellList[$matrix[$rInput][$cLeft]];
                    if (!$leftNode['isLeaf'] && $leftNode['name'] !== '' && !in_array($leftNode['name'], $rowLabelParts, true)) {
                        $rowLabelParts[] = $leftNode['name'];
                        if ($numTheadRows > 0 && !isset($inputsPerCol[$cLeft])) {
                            for ($hrL = $numTheadRows - 1; $hrL >= 0; $hrL--) {
                                if (!isset($matrix[$hrL][$cLeft])) continue;
                                $hcL = $cellList[$matrix[$hrL][$cLeft]];
                                if ($hcL['name'] !== '' && $hcL['colspan'] <= 1 && !in_array($hcL['name'], $localHdrParts, true)) {
                                    $localHdrParts[] = $hcL['name'];
                                    break;
                                }
                            }
                        }
                    }
                }
                $hasLeftRowLabel = !empty($rowLabelParts);
                $rowLabel        = $hasLeftRowLabel ? implode(' - ', $rowLabelParts) : '';
                $effectiveHdrLbl = !empty($localHdrParts) ? implode(' / ', $localHdrParts) : $gridHeaderLabel;
                $isInlineLabel   = false;

                if ($rowLabel === '' && !empty($leafCell['placeholder'])) {
                    $rowLabel      = trim((string)$leafCell['placeholder']);
                    $isInlineLabel = true;
                }

                if ($rowLabel === '' && !empty($leafCell['dbCol']) && preg_match('/^par\d+([a-z])$/i', $leafCell['dbCol'], $mSuf)) {
                    $suf = strtolower($mSuf[1]);
                    $defaultAxisMap = ($kategori === 'production')
                        ? ['a' => 'Front 1', 'b' => 'Front 2', 'c' => 'Back 1', 'd' => 'Back 2', 'e' => 'Sample 5']
                        : ['a' => 'X', 'b' => 'Y', 'c' => 'Z', 'd' => 'θ'];
                    $rowLabel = $defaultAxisMap[$suf] ?? ('Sample ' . (ord($suf) - 96));
                }

                if ($rowLabel === '') {
                    $rowLabel = strtoupper((string)($leafCell['dbCol'] ?: 'ROW'));
                }

                $isGridChild = ($isMultiRowCol || $kategori === 'foregoing');
                $gridStdVal  = $leafCell['stdNilai'];
                if ($isGridChild) {
                    if ($isInlineLabel) {
                        $gridStdVal = GridBlockHelper::INLINE_LABEL_MARKER;
                    } elseif ($effectiveHdrLbl !== '') {
                        $gridStdVal = $effectiveHdrLbl;
                    }
                }

                $targetList[] = [
                    'table_index'     => $tableIdx,
                    'nama_parameter'  => $rowLabel,
                    'kolom_db'        => $leafCell['dbCol'],
                    'tipe_input'      => $leafCell['inputType'],
                    'batas_min'       => $leafCell['batasMin'],
                    'batas_max'       => $leafCell['batasMax'],
                    'satuan_opsi'     => $leafCell['satuanOpsi'],
                    'is_readonly'     => $leafCell['isReadonly'],
                    'is_required'     => $leafCell['isReadonly'] ? 0 : $leafCell['isRequired'],
                    'shift_rule'      => $leafCell['shiftRule'] ?: 'all',
                    'opsi_dropdown'   => $leafCell['opsiDropdown'],
                    'step_value'      => $leafCell['stepValue'],
                    'rentang_ganda'   => $leafCell['rentangGanda'],
                    'target_evaluasi' => $leafCell['targetEvaluasi'],
                    'posisi_grid'     => $isGridChild ? $rowLabel : null,
                    'standar_nilai'   => $gridStdVal,
                    'children'        => [],
                ];
            }
        }

        return $rootNodes;
    }

    private function makeLeafRowArray(string $name, array $leafCell, int $tableIdx, string $shiftRule): array
    {
        return [
            'table_index'     => $tableIdx,
            'nama_parameter'  => $name,
            'kolom_db'        => $leafCell['dbCol'],
            'tipe_input'      => $leafCell['inputType'],
            'batas_min'       => $leafCell['batasMin'],
            'batas_max'       => $leafCell['batasMax'],
            'satuan_opsi'     => $leafCell['satuanOpsi'],
            'is_readonly'     => $leafCell['isReadonly'],
            'is_required'     => $leafCell['isReadonly'] ? 0 : $leafCell['isRequired'],
            'shift_rule'      => $shiftRule,
            'standar_nilai'   => $leafCell['stdNilai'],
            'opsi_dropdown'   => $leafCell['opsiDropdown'],
            'step_value'      => $leafCell['stepValue'],
            'rentang_ganda'   => $leafCell['rentangGanda'],
            'target_evaluasi' => $leafCell['targetEvaluasi'],
            'children'        => [],
        ];
    }

    private function collectLeafDbCols(array $nodes): array
    {
        $cols = [];
        foreach ($nodes as $n) {
            if (!empty($n['kolom_db'])) {
                $cols[] = strtolower((string)$n['kolom_db']);
            }
            if (!empty($n['children'])) {
                $cols = array_merge($cols, $this->collectLeafDbCols($n['children']));
            }
        }
        return $cols;
    }
}
