<?php

namespace App\Libraries;

use Dompdf\Dompdf;
use Dompdf\Options;

class PdfGenerator
{
    public function generate(string $htmlString, array $context, ?string $outputFilePath = null)
    {
        ini_set('memory_limit', '1024M');
        set_time_limit(300);

        $built = $this->buildPagesAndCssForContext($htmlString, $context);
        $this->renderDompdfHtml($built['css'], $built['pagesHtml'], $context, $outputFilePath);
    }

    /**
     * Generate 1 file PDF dengan halaman terpisah per nomor mesin (Auto-Split saat Filter = Semua Mesin).
     *
     * @param array $groupsData Daftar [ ['machNo' => 'WB-01', 'html' => ..., 'context' => [...]], ... ]
     */
    public function generateMultiMachine(array $groupsData, array $baseContext, ?string $outputFilePath = null): void
    {
        ini_set('memory_limit', '1024M');
        set_time_limit(300);

        if (empty($groupsData)) {
            $this->generate('', $baseContext, $outputFilePath);
            return;
        }

        $allPagesHtml = '';
        $cssBlocks    = [];
        $seenCss      = [];
        $totalGroups  = count($groupsData);

        // Kelompokkan item per dokumen (jika Auto-Split per Mesin: tiap mesin adalah 1 dokumen; selain itu 1 dokumen utuh)
        $docGroupCounts = [];
        $itemDocKeys    = [];
        foreach ($groupsData as $gIdx => $gItem) {
            $gCtx = is_array($gItem['context'] ?? null) ? $gItem['context'] : $baseContext;
            if (!empty($gItem['docGroupKey'])) {
                $dKey = (string)$gItem['docGroupKey'];
            } elseif (!empty($gCtx['is_split_export'])) {
                $dKey = 'mach_' . (string)($gItem['machNo'] ?? $gIdx);
            } else {
                $dKey = '__single_doc__';
            }
            $itemDocKeys[$gIdx]    = $dKey;
            $docGroupCounts[$dKey] = ($docGroupCounts[$dKey] ?? 0) + 1;
        }

        // Hitung nomor halaman fisik berjalan per dokumen agar Halaman : X dari Y selalu 100% akurat
        $docRunningPage = [];
        $builtItems     = [];
        foreach ($groupsData as $gIdx => $gItem) {
            $gCtx      = is_array($gItem['context'] ?? null) ? $gItem['context'] : $baseContext;
            $dKey      = $itemDocKeys[$gIdx];
            $isMultiIn = ($docGroupCounts[$dKey] ?? 1) > 1;
            $startPage = ($docRunningPage[$dKey] ?? 0) + 1;

            if ($isMultiIn) {
                $gCtx['_pdfDocGroupKey']  = $dKey;
                $gCtx['_pdfRunningStart'] = $startPage;
                $gCtx['_pdfTotalToken']   = '__PDF_DOCTOT_' . md5($dKey) . '__';
            }

            $built = $this->buildPagesAndCssForContext(
                (string)($gItem['html'] ?? ''),
                $gCtx
            );
            $chunkCnt = max(1, (int)($built['pageCount'] ?? 1));
            $docRunningPage[$dKey] = ($docRunningPage[$dKey] ?? 0) + $chunkCnt;

            $cssStr = (string)($built['css'] ?? '');
            if ($cssStr !== '' && !isset($seenCss[$cssStr])) {
                $seenCss[$cssStr] = true;
                $cssBlocks[]      = $cssStr;
            }
            $secType = strtolower(trim((string)($gCtx['typeProcess'] ?? 'production')));
            if (!in_array($secType, ['startup', 'foregoing', 'production', 'startup_horizontal'], true)) {
                $secType = 'production';
            }
            $builtItems[] = [
                'dKey'      => $dKey,
                'secType'   => $secType,
                'pagesHtml' => (string)($built['pagesHtml'] ?? ''),
            ];
        }

        foreach ($builtItems as $gIdx => $bItem) {
            $dKey      = $bItem['dKey'];
            $pHtml     = $bItem['pagesHtml'];
            $tok       = '__PDF_DOCTOT_' . md5($dKey) . '__';
            $docTotPg  = max(1, (int)($docRunningPage[$dKey] ?? 1));
            if (strpos($pHtml, $tok) !== false) {
                $pHtml = str_replace($tok, (string)$docTotPg, $pHtml);
            }
            $breakCls = ($gIdx < $totalGroups - 1) ? ' page-break' : '';
            $allPagesHtml .= '<div class="machine-section section-type-' . $bItem['secType'] . $breakCls . '">' . $pHtml . '</div>';
        }

        // Tambahkan override tipis per-tipe section agar PDF campuran (misal Hal 1 Production + Hal 2 Foregoing) sama-sama presisi
        $cssBlocks[] = '<style>'
            . '.section-type-startup table.table-cs th { font-size: 7.5pt; }'
            . '.section-type-startup table.table-cs td { font-size: 7.0pt; padding: 1pt 1pt; white-space: normal; }'
            . '.section-type-foregoing table.table-cs th { font-size: 6.5pt; }'
            . '.section-type-foregoing table.table-cs td { font-size: 6.8pt; padding: 2.2pt 1pt; white-space: nowrap; }'
            . '.section-type-production table.table-cs th, .section-type-startup_horizontal table.table-cs th { font-size: 6.8pt; }'
            . '.section-type-production table.table-cs td, .section-type-startup_horizontal table.table-cs td { font-size: 7.6pt; padding: 2.5pt 1.2pt; white-space: nowrap; }'
            . '</style>';

        $this->renderDompdfHtml(implode("\n", $cssBlocks), $allPagesHtml, $baseContext, $outputFilePath);
    }

    private function renderDompdfHtml(string $css, string $pagesHtml, array $context, ?string $outputFilePath = null): void
    {
        $finalHtml = '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">'
            . $css
            . '</head><body>'
            . $pagesHtml
            . '</body></html>';

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'Arial');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($finalHtml, 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        if ($outputFilePath !== null) {
            file_put_contents($outputFilePath, $dompdf->output());
            return;
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $procName = isset($context['process']) ? strtoupper((string)$context['process']) : 'REPORT';
        $fileName = 'Report_' . $procName . '_' . date('Ymd_Hi') . '.pdf';
        $dompdf->stream($fileName, ['Attachment' => true]);
        exit();
    }

    private function buildPagesAndCssForContext(string $htmlString, array $context): array
    {
        extract($context);

        $typeProcess = strtolower(trim((string) ($typeProcess ?? 'production')));
        $histCatGrp  = StartupHistoryConfig::getCategoryGroup($typeProcess);
        $histCfg     = StartupHistoryConfig::resolve($activeRevRow ?? null, $typeProcess);
        $histMode    = $histCfg['template_mode'] ?? 'default';

        if ($histCatGrp === 'startup' && $histMode === 'monthly_1x') {
            return $this->buildMonthly1xPdfPayload($context, $histCfg);
        }
        if ($histCatGrp === 'startup' && $histMode === 'monthly_shift') {
            return $this->buildMonthlyShiftPdfPayload($context, $histCfg);
        }
        if ($histMode === 'horizontal_custom' && $typeProcess === 'startup') {
            $typeProcess = 'startup_horizontal';
        } elseif (StartupHistoryConfig::isVerticalStartupMode($histMode) && $typeProcess === 'startup_horizontal') {
            $typeProcess = 'startup';
        }

        // 1. Pastikan format judul Foregoing sesuai standar "{Nama Proses} Foregoing Check Sheet" (kecuali ada override judul halaman)
        $hasTitleOverride = (trim((string)($kopTitleOverride ?? '')) !== '');
        if (!$hasTitleOverride && $typeProcess === 'foregoing' && !empty($judulProses)) {
            $cleanFg = trim((string) preg_replace('/^(Foregoing\s+Check\s+Sheet\s+of|Foregoing\s+Check\s+Sheet|Foregoing)\s+/i', '', (string) $judulProses));
            $cleanFg = trim((string) preg_replace('/\s*Foregoing\s*Check\s*Sheet.*$/i', '', $cleanFg));
            $judulProses = $cleanFg . ' Foregoing Check Sheet';
        }

        $kopCtx = $context;
        $kopCtx['judulProses'] = (string)($judulProses ?? '');
        $kopData = StartupHistoryConfig::resolveKopData($histCfg, $kopCtx);

        // 2. Ekstrak elemen tabel & terapkan aturan sanitasi DOM
        $extractResult = $this->extractTableElement(
            $htmlString,
            'table1',
            $typeProcess,
            (string) ($namaApprover ?? ''),
            $alldata ?? [],
            (string) ($process ?? '')
        );

        if ($extractResult === null) {
            die("Error: Tidak ada elemen <table> yang ditemukan di view untuk dijadikan PDF!");
        }

        $tableElement     = $extractResult['table'];
        $identityColCount = $extractResult['identityCols'];

        // 3. Bangun Grid 2D dari tabel HTML
        $grid           = $this->buildGrid($tableElement);
        $headerRowCount = $this->countHeaderRows($grid);

        // 4. Siapkan helper Kop Surat per halaman (mendukung kotak Halaman : X dari Y otomatis bila > 1 halaman)
        $pdfTotalToken   = (string)($context['_pdfTotalToken'] ?? '');
        $pdfRunningStart = max(1, (int)($context['_pdfRunningStart'] ?? 1));
        $extPageNum      = (int)($context['pageNumber'] ?? 0);
        $extPageTot      = (int)($context['pageTotal'] ?? 0);
        $kopNamaProduk   = (string)($namaProduk ?? '');
        $kopJudulProses  = (string)($judulProses ?? '');
        $kopNoDok        = (string)($noDok ?? '');
        $kopMachNo       = (string)($machNo ?? '');
        $kopTglBerlaku   = (string)($tglBerlaku ?? '');
        $kopNamaApprover = (string)($namaApprover ?? '');
        $kopRevisi       = (string)($revisi ?? '');
        $kopWeeklyInfo   = $weeklyInfo ?? null;

        $makeKopHtml = function (int $chunkIdx, int $chunkTotal) use (
            $kopNamaProduk, $kopJudulProses, $kopNoDok, $kopMachNo, $kopTglBerlaku,
            $kopNamaApprover, $kopRevisi, $typeProcess, $kopWeeklyInfo, $kopData,
            $pdfTotalToken, $pdfRunningStart, $extPageNum, $extPageTot
        ): string {
            $pageMeta = null;
            if ($pdfTotalToken !== '') {
                $pageMeta = [
                    'pageNumber' => (string)($pdfRunningStart + $chunkIdx),
                    'pageTotal'  => $pdfTotalToken,
                    'forceShow'  => true,
                ];
            } elseif ($extPageTot > 1 && $extPageNum >= 1 && $chunkTotal === 1) {
                $pageMeta = [
                    'pageNumber' => (string)$extPageNum,
                    'pageTotal'  => (string)$extPageTot,
                    'forceShow'  => true,
                ];
            } elseif ($chunkTotal > 1) {
                $pageMeta = [
                    'pageNumber' => (string)($chunkIdx + 1),
                    'pageTotal'  => (string)$chunkTotal,
                    'forceShow'  => true,
                ];
            }

            return $this->buildKopSuratHtml(
                $kopNamaProduk,
                $kopJudulProses,
                $kopNoDok,
                $kopMachNo,
                $kopTglBerlaku,
                $kopNamaApprover,
                $kopRevisi,
                $typeProcess,
                $kopWeeklyInfo,
                $kopData,
                $pageMeta
            );
        };

        // 5. Bangun halaman per bagian (Startup = 7 kolom/halaman, Production & Foregoing = 20 baris/halaman)
        $pagesHtml  = '';
        $totalPages = 1;

        if ($typeProcess === 'startup') {
            $perPageCols   = 7;
            $dataColsCount = count($alldata ?? []);
            $totalPages    = max(1, (int) ceil($dataColsCount / $perPageCols));

            // Cari batas baris akhir yang sah (baris 'Note')
            $validEndRow = $grid['totalRows'];
            for ($r = $grid['totalRows']; $r >= 1; $r--) {
                $firstVal = strtolower(trim((string) ($grid['origins'][$r][1]['value'] ?? '')));
                if (strpos($firstVal, 'note') !== false) {
                    $validEndRow = $r;
                    break;
                }
            }

            for ($p = 0; $p < $totalPages; $p++) {
                $startCol  = $identityColCount + 1 + ($p * $perPageCols);
                $endCol    = $startCol + $perPageCols - 1;
                $breakCls  = ($p < $totalPages - 1) ? ' page-break' : '';
                $tableHtml = $this->buildStartupChunkTableHtml(
                    $grid,
                    $identityColCount,
                    [$startCol, $endCol],
                    $headerRowCount,
                    $validEndRow
                );
                $pagesHtml .= '<div class="page-chunk' . $breakCls . '">' . $makeKopHtml($p, $totalPages) . $tableHtml . '</div>';
            }
        } else {
            $rowsPerEntry    = max(1, (int)($tableElement->getAttribute('data-rows-per-entry') ?: 1));
            $attrPosColIdx   = (int)($tableElement->getAttribute('data-pos-col-idx') ?: 0);
            $attrGridRowsRaw = (string)($tableElement->getAttribute('data-grid-rows') ?: '');
            $parsedGridRows  = $attrGridRowsRaw !== '' ? json_decode($attrGridRowsRaw, true) : null;
            $gridRowsCycle   = (is_array($parsedGridRows) && !empty($parsedGridRows)) ? array_values($parsedGridRows) : [];
            $attrBlockTplRaw = (string)($tableElement->getAttribute('data-block-template') ?: '');
            $parsedBlockTpl  = $attrBlockTplRaw !== '' ? json_decode($attrBlockTplRaw, true) : null;
            $blockTemplate   = (is_array($parsedBlockTpl) && !empty($parsedBlockTpl)) ? $parsedBlockTpl : [];
            $perPageRows  = ($rowsPerEntry > 1)
                ? max($rowsPerEntry, (int)floor(20 / $rowsPerEntry) * $rowsPerEntry)
                : 20;
            $dataRowCount = max(0, $grid['totalRows'] - $headerRowCount);
            $totalPages   = max(1, (int) ceil($dataRowCount / $perPageRows));

            for ($p = 0; $p < $totalPages; $p++) {
                $startDataRow = $headerRowCount + 1 + ($p * $perPageRows);
                $endDataRow   = min($grid['totalRows'], $startDataRow + $perPageRows - 1);
                $breakCls     = ($p < $totalPages - 1) ? ' page-break' : '';
                $tableHtml    = $this->buildHorizontalRowChunkTableHtml(
                    $grid,
                    $headerRowCount,
                    $startDataRow,
                    $endDataRow,
                    $perPageRows,
                    $typeProcess,
                    $rowsPerEntry,
                    $attrPosColIdx,
                    $gridRowsCycle,
                    $blockTemplate
                );
                $pagesHtml .= '<div class="page-chunk' . $breakCls . '">' . $makeKopHtml($p, $totalPages) . $tableHtml . '</div>';
            }

            // Jika show_contents_box aktif, sisipkan kotak legenda / catatan SOP di bawah halaman terakhir
            if (!empty($histCfg['show_contents_box']) && ($histMode === 'horizontal_custom' || $histCatGrp !== 'startup')) {
                if ($histCatGrp === 'startup') {
                    $hcTree    = $context['treeParams'] ?? [];
                    $itemsInfo = StartupHistoryConfig::extractItems($hcTree, $histCfg);
                    $legend    = StartupHistoryConfig::buildContentsLegend($itemsInfo, $activeRevRow ?? [], $histCfg);
                    $legHtml   = '<div style="margin-top:6pt; border:0.7pt solid #000; padding:4pt 6pt; font-size:6.8pt;">';
                    $legHtml  .= '<div style="font-weight:bold; border-bottom:0.5pt solid #000; padding-bottom:2pt; margin-bottom:3pt;">'
                        . htmlspecialchars($legend['title'] ?? 'Contents :', ENT_QUOTES, 'UTF-8') . '</div>';
                    foreach (($legend['entries'] ?? []) as $ent) {
                        if (!empty($ent['is_raw'])) {
                            $legHtml .= '<div>' . nl2br(htmlspecialchars((string)$ent['title'], ENT_QUOTES, 'UTF-8')) . '</div>';
                        } else {
                            $legHtml .= '<div><strong>' . htmlspecialchars((string)$ent['code'], ENT_QUOTES, 'UTF-8') . '.</strong> '
                                . htmlspecialchars((string)$ent['title'], ENT_QUOTES, 'UTF-8')
                                . (!empty($ent['standard']) ? ' <span style="color:#444;">(Standard: ' . htmlspecialchars((string)$ent['standard'], ENT_QUOTES, 'UTF-8') . ')</span>' : '')
                                . '</div>';
                        }
                    }
                    $legHtml .= '</div>';
                    $pagesHtml .= $legHtml;
                } else {
                    $sopRaw = trim((string)($activeRevRow['catatan_sop'] ?? ''));
                    if ($sopRaw !== '') {
                        $legTitle = $histCfg['contents_title'] ?? 'Catatan :';
                        $legHtml  = '<div style="margin-top:5pt; border:0.7pt solid #000; padding:3.5pt 6pt; font-size:6.2pt; line-height:1.25;">';
                        $legHtml .= '<div style="font-weight:bold; border-bottom:0.5pt solid #000; padding-bottom:1.5pt; margin-bottom:2pt;">'
                            . htmlspecialchars((string)$legTitle, ENT_QUOTES, 'UTF-8') . '</div>';
                        $legHtml .= '<div>' . nl2br(htmlspecialchars($sopRaw, ENT_QUOTES, 'UTF-8')) . '</div>';
                        $legHtml .= '</div>';
                        $pagesHtml .= $legHtml;
                    }
                }
            }
        }

        return [
            'css'       => $this->buildStylesheet($typeProcess),
            'pagesHtml' => $pagesHtml,
            'pageCount' => max(1, (int)$totalPages),
        ];
    }

    /**
     * CSS terkalibrasi untuk A4 Landscape (841.89pt x 595.28pt)
     */
    private function buildStylesheet(string $typeProcess): string
    {
        if ($typeProcess === 'startup') {
            $hdrFontSize  = '7.5pt';
            $dataFontSize = '7.0pt';
            $cellPadding  = '1pt 1pt';
            $nowrapRule   = '';
        } elseif ($typeProcess === 'foregoing') {
            $hdrFontSize  = '6.5pt';
            $dataFontSize = '6.8pt';
            $cellPadding  = '2.2pt 1pt';
            $nowrapRule   = 'white-space: nowrap;';
        } else {
            // Production
            $hdrFontSize  = '6.8pt';
            $dataFontSize = '7.6pt';
            $cellPadding  = '2.5pt 1.2pt';
            $nowrapRule   = 'white-space: nowrap;';
        }

        return '
        <style>
            @page {
                size: A4 landscape;
                margin: 10pt 12pt 10pt 12pt;
            }
            * {
                box-sizing: border-box;
            }
            body {
                font-family: Arial, Helvetica, sans-serif;
                margin: 0;
                padding: 0;
                color: #000;
            }
            .sym {
                font-family: "DejaVu Sans", sans-serif;
            }
            .page-chunk {
                width: 100%;
                page-break-inside: avoid;
            }
            .page-break {
                page-break-after: always;
            }
            /* Kop Surat Ringkas & Proporsional */
            table.kop-table {
                width: 100%;
                border-collapse: collapse;
                table-layout: fixed;
                margin-bottom: 3pt;
                border: 0.8pt solid #000;
            }
            table.kop-table td {
                border: 0.6pt solid #000;
                padding: 1pt 3pt;
                vertical-align: middle;
                font-size: 6.5pt;
                line-height: 1.1;
            }
            table.kop-table td.kop-left {
                font-weight: bold;
                font-size: 6.5pt;
                text-align: left;
                vertical-align: middle;
            }
            table.kop-table td.kop-machine {
                font-weight: bold;
                font-size: 6.3pt;
                text-align: left;
                vertical-align: middle;
                line-height: 1.18;
            }
            table.kop-table td.kop-center-meta {
                font-weight: bold;
                font-size: 6.3pt;
                text-align: center;
                vertical-align: middle;
                line-height: 1.18;
                padding: 1pt 4pt;
            }
            table.kop-table td.kop-center {
                text-align: center;
                vertical-align: middle;
                padding: 1pt 4pt;
            }
            .kop-title {
                font-size: 10pt;
                font-weight: bold;
                text-decoration: underline;
                line-height: 1.15;
            }
            .kop-subtitle {
                font-size: 8.5pt;
                font-weight: bold;
                line-height: 1.1;
            }
            table.kop-table td.kop-info-lbl {
                font-weight: bold;
                font-size: 6pt;
                text-align: left;
                white-space: nowrap;
                padding: 0.8pt 2pt;
            }
            table.kop-table td.kop-info-val {
                font-weight: bold;
                font-size: 6pt;
                text-align: left;
                white-space: nowrap;
                padding: 0.8pt 2pt;
            }
            table.kop-table td.kop-ttd-hdr {
                font-weight: bold;
                font-size: 6pt;
                text-align: center;
                background-color: #f2f2f2;
                padding: 0.8pt 2pt;
            }
            table.kop-table td.kop-ttd-box {
                font-weight: bold;
                font-size: 5.5pt;
                text-align: center;
                vertical-align: middle;
                line-height: 1.05;
                padding: 1pt 2pt;
            }
            /* Tabel Checksheet Utama */
            table.table-cs {
                width: 100%;
                border-collapse: collapse;
                table-layout: fixed;
                border: 0.8pt solid #000;
            }
            table.table-cs th,
            table.table-cs td {
                border: 0.6pt solid #000;
                text-align: center;
                vertical-align: middle;
                word-wrap: break-word;
                overflow: hidden;
            }
            table.table-cs th {
                background-color: #f2f2f2;
                font-weight: bold;
                font-size: ' . $hdrFontSize . ';
                padding: 1pt;
                line-height: 1.05;
            }
            table.table-cs td {
                font-size: ' . $dataFontSize . ';
                padding: ' . $cellPadding . ';
                line-height: 1.05;
                ' . $nowrapRule . '
            }
            table.table-cs td.startup-id-cell {
                font-size: 7pt;
                padding: 1pt 2pt;
                white-space: normal;
                text-align: left;
            }
            tr {
                page-break-inside: avoid;
            }
        </style>';
    }

    /**
     * Format teks sel ke HTML dengan dukungan penuh simbol Unicode
     */
    private function formatPdfCellHtml(string $rawText): string
    {
        $escaped = htmlspecialchars($rawText, ENT_QUOTES, 'UTF-8');
        
        $lowerText = strtolower(trim($rawText));
        if ($lowerText === 'ok') {
            $escaped = '✓';
        } elseif ($lowerText === 'ng') {
            $escaped = '✗';
        }
        
        $escaped = str_replace(
            ['θ', '&theta;', '✓', '✔', '✖', '✗'],
            [
                '<span class="sym">&#952;</span>',
                '<span class="sym">&#952;</span>',
                '<span class="sym">&#10003;</span>',
                '<span class="sym">&#10004;</span>',
                '<span class="sym">&#10006;</span>',
                '<span class="sym">&#10007;</span>',
            ],
            $escaped
        );
        return nl2br($escaped);
    }

    private function extractTableElement(
        string $html,
        string $id,
        string $typeProcess,
        string $namaApprover,
        array $alldata,
        string $process = ''
    ): ?array {
        $doc = new \DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $utf8Html = '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">' . $html;
        $doc->loadHTML($utf8Html);
        libxml_clear_errors();

        $xpath = new \DOMXPath($doc);
        $table = $xpath->query("//table[@id='" . $id . "']")->item(0);
        if ($table === null) {
            $table = $xpath->query("//table")->item(0);
        }
        if (!($table instanceof \DOMElement)) {
            return null;
        }

        // Hapus baris judul utama di dalam <thead> pertama karena sudah ada di Kop Surat
        $theads = $table->getElementsByTagName('thead');
        if ($theads->length > 0) {
            $firstThead = $theads->item(0);
            $firstTr    = $firstThead->getElementsByTagName('tr')->item(0);
            if ($firstTr) {
                $firstCell = $firstTr->getElementsByTagName('th')->item(0);
                if ($firstCell && $firstCell->hasAttribute('colspan')) {
                    $firstTr->parentNode->removeChild($firstTr);
                }
            }
        }

        if ($typeProcess === 'production') {
            $this->sanitizeProductionDom($table, $alldata);
        }

        $maxExistingCols = 0;
        $trs = iterator_to_array($table->getElementsByTagName('tr'));
        foreach ($trs as $tr) {
            $cols = 0;
            foreach ($tr->childNodes as $td) {
                if ($td instanceof \DOMElement && in_array(strtolower($td->tagName), ['td', 'th'])) {
                    $cols += max(1, (int) ($td->getAttribute('colspan') ?: 1));
                }
            }
            if ($cols > $maxExistingCols) {
                $maxExistingCols = $cols;
            }
        }

        if ($typeProcess === 'startup') {
            $dataColsCount      = count($alldata);
            $identityCols       = max(1, $maxExistingCols - $dataColsCount);
            $isCustomVertFooter = ($table->getAttribute('data-custom-vertical-footer') === '1');
            if (!$isCustomVertFooter) {
                $this->injectStartupMetaRows($doc, $table, $alldata, $identityCols);
            }
        } else {
            $identityCols = 4;
        }

        return [
            'table'        => $table,
            'identityCols' => $identityCols,
        ];
    }

    private function injectStartupMetaRows(
        \DOMDocument $doc,
        \DOMElement $table,
        array $alldata,
        int $identityCols
    ): void {
        $trs = iterator_to_array($table->getElementsByTagName('tr'));
        foreach ($trs as $tr) {
            $firstCell = $tr->getElementsByTagName('td')->item(0) ?? $tr->getElementsByTagName('th')->item(0);
            if ($firstCell) {
                $txt = strtolower(trim($firstCell->textContent));
                $isMetaRow = (
                    strpos($txt, 'status approval') !== false ||
                    strpos($txt, 'operator') !== false ||
                    strpos($txt, 'approved by') !== false ||
                    strpos($txt, 'checked') !== false
                );
                if ($isMetaRow) {
                    $tr->parentNode->removeChild($tr);
                }
            }
        }

        $trs    = $table->getElementsByTagName('tr');
        $noteTr = null;
        foreach ($trs as $tr) {
            if (stripos($tr->textContent, 'Note') !== false) {
                $noteTr = $tr;
                break;
            }
        }

        if (!$noteTr) {
            return;
        }

        $getVal = function ($item, array $keys) {
            if (is_array($item)) {
                foreach ($keys as $k) {
                    if (isset($item[$k]) && $item[$k] !== '') {
                        return $item[$k];
                    }
                }
            } elseif (is_object($item)) {
                foreach ($keys as $k) {
                    if (isset($item->$k) && $item->$k !== '') {
                        return $item->$k;
                    }
                }
            }
            return '-';
        };

        $perPage       = 7;
        $dataColsCount = count($alldata);
        $totalPages    = max(1, (int) ceil($dataColsCount / $perPage));
        $targetCols    = $totalPages * $perPage;

        // 1. Baris Operator
        $opTr    = $doc->createElement('tr');
        $tdOpLbl = $doc->createElement('td', 'Operator');
        $tdOpLbl->setAttribute('colspan', (string) $identityCols);
        $opTr->appendChild($tdOpLbl);

        for ($i = 0; $i < $targetCols; $i++) {
            if (isset($alldata[$i])) {
                $isEmptyPad = is_array($alldata[$i]) && (($alldata[$i]['_weekly_slot_type'] ?? '') === 'empty_pad');
                if ($isEmptyPad) {
                    $tdOpData = $doc->createElement('td', '');
                } else {
                    $opEmpId    = $getVal($alldata[$i], ['empid', 'operator', 'created_by', 'name']);
                    $resolvedOp = StartupHistoryConfig::resolveEmpId($opEmpId);
                    $tdOpData   = $doc->createElement('td', htmlspecialchars($resolvedOp !== '' ? $resolvedOp : '-'));
                }
            } else {
                $tdOpData = $doc->createElement('td', '-');
            }
            $opTr->appendChild($tdOpData);
        }
        $noteTr->parentNode->insertBefore($opTr, $noteTr);

        // 2. Baris Checked by
        $appTr    = $doc->createElement('tr');
        $tdAppLbl = $doc->createElement('td', 'Checked by');
        $tdAppLbl->setAttribute('colspan', (string) $identityCols);
        $appTr->appendChild($tdAppLbl);

        for ($i = 0; $i < $targetCols; $i++) {
            if (isset($alldata[$i])) {
                $isEmptyPad = is_array($alldata[$i]) && (($alldata[$i]['_weekly_slot_type'] ?? '') === 'empty_pad');
                if ($isEmptyPad) {
                    $tdAppData = $doc->createElement('td', '');
                } else {
                    $rawStatus  = (string) $getVal($alldata[$i], ['status', 'status_approval', 'is_approved', 'approval']);
                    $status     = strtolower(trim($rawStatus));
                    $isApproved = (
                        $status !== '-' &&
                        $status !== '' &&
                        (strpos($status, 'approve') !== false || strpos($status, 'bypass') !== false || strpos($status, 'check') !== false)
                    );

                    if ($isApproved) {
                        $spv = $getVal($alldata[$i], ['supervisor']);
                        $ldr = $getVal($alldata[$i], ['leader']);
                        $frm = $getVal($alldata[$i], ['foreman']);

                        if ($spv !== '-') {
                            $resSpv  = StartupHistoryConfig::resolveEmpId($spv);
                            $appText = ($resSpv !== '' ? $resSpv : trim((string) $spv)) . "\n(Supervisor)";
                        } elseif ($ldr !== '-') {
                            $resLdr  = StartupHistoryConfig::resolveEmpId($ldr);
                            $appText = ($resLdr !== '' ? $resLdr : trim((string) $ldr)) . "\n(Leader)";
                        } elseif ($frm !== '-') {
                            $resFrm  = StartupHistoryConfig::resolveEmpId($frm);
                            $appText = ($resFrm !== '' ? $resFrm : trim((string) $frm)) . "\n(Foreman)";
                        } else {
                            $cleanStatus   = preg_replace('/^(approved?|check(ed)?)\s*(by\s*)?/i', '', trim($rawStatus));
                            $resolvedClean = !empty($cleanStatus) ? StartupHistoryConfig::resolveEmpId($cleanStatus) : '';
                            $appText       = $resolvedClean !== '' ? $resolvedClean : (!empty($cleanStatus) ? trim((string) $cleanStatus) : 'Approved');
                        }

                        $tdAppData = $doc->createElement('td');
                        $tdAppData->appendChild($doc->createTextNode($appText));
                    } else {
                        $tdAppData = $doc->createElement('td', '-');
                    }
                }
            } else {
                $tdAppData = $doc->createElement('td', '-');
            }
            $appTr->appendChild($tdAppData);
        }
        $noteTr->parentNode->insertBefore($appTr, $noteTr);
    }

    private function sanitizeProductionDom(\DOMElement $table, array $alldata): void
    {
        $tbodies = $table->getElementsByTagName('tbody');
        if ($tbodies->length === 0) {
            return;
        }
        $tbody    = $tbodies->item(0);
        $dataRows = [];
        foreach ($tbody->childNodes as $node) {
            if ($node instanceof \DOMElement && strtolower($node->tagName) === 'tr') {
                $dataRows[] = $node;
            }
        }

        foreach ($dataRows as $idx => $tr) {
            $rowData = $alldata[$idx] ?? null;
            if (!$rowData) {
                continue;
            }
            $emp2       = trim((string) ($rowData['empid2'] ?? ''));
            $name2      = trim((string) ($rowData['name2'] ?? ''));
            $noOpFinish = (($emp2 === '' || $emp2 === '-') && ($name2 === '' || $name2 === '-'));

            if ($noOpFinish) {
                foreach ($tr->childNodes as $td) {
                    if ($td instanceof \DOMElement && strtolower($td->tagName) === 'td') {
                        $cellTxt = trim($td->textContent);
                        if ($cellTxt === '07:00' || $cellTxt === '07:00:00') {
                            $td->nodeValue = '-';
                        }
                    }
                }
            }
        }
    }

    /**
     * Ekstrak teks murni dari sel HTML (<td>/<th>) dengan mengonversi <br>
     * dan pemisah blok menjadi newline (\n) secara presisi sambil mempertahankan
     * baris kosong yang disengaja (\n\n) untuk parameter bertumpuk.
     */
    private function extractDomCellText(\DOMElement $cell): string
    {
        $innerHtml = '';
        if ($cell->ownerDocument) {
            foreach ($cell->childNodes as $child) {
                $innerHtml .= $cell->ownerDocument->saveHTML($child);
            }
        } else {
            $innerHtml = (string)($cell->textContent ?? '');
        }

        $marker = "\x01BR\x01";
        $withMarkers = preg_replace('/<br\s*\/?>[ \t]*\r?\n?/i', $marker, $innerHtml);
        $withMarkers = preg_replace('/<\/(?:div|p|li)>\s*/i', $marker, (string)$withMarkers);
        $plain = html_entity_decode(strip_tags((string)$withMarkers), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        if (strpos($plain, $marker) === false) {
            return trim((string)preg_replace('/[\t\r\n ]+/', ' ', $plain));
        }

        $collapsed = (string)preg_replace('/[\t\r\n ]+/', ' ', $plain);
        $rawLines  = explode($marker, $collapsed);

        $trimmed = array_map(static fn($ln) => trim($ln), $rawLines);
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

    private function buildGrid(\DOMElement $table): array
    {
        $occupied   = [];
        $origins    = [];
        $currentRow = 1;
        $maxCol     = 0;

        foreach ($table->getElementsByTagName('tr') as $tr) {
            $col     = 1;
            $inThead = strtolower($tr->parentNode->tagName) === 'thead';

            foreach ($tr->childNodes as $cell) {
                if (!($cell instanceof \DOMElement)) {
                    continue;
                }
                $tag = strtolower($cell->tagName);
                if ($tag !== 'td' && $tag !== 'th') {
                    continue;
                }
                while (!empty($occupied[$currentRow][$col])) {
                    $col++;
                }
                $colspan = max(1, (int) ($cell->getAttribute('colspan') ?: 1));
                $rowspan = max(1, (int) ($cell->getAttribute('rowspan') ?: 1));

                $textContent = $this->extractDomCellText($cell);
                $isHeader    = ($tag === 'th') || $inThead;

                $origins[$currentRow][$col] = [
                    'value'    => $textContent,
                    'isHeader' => $isHeader,
                    'colspan'  => $colspan,
                    'rowspan'  => $rowspan,
                ];

                for ($r = $currentRow; $r < $currentRow + $rowspan; $r++) {
                    for ($c = $col; $c < $col + $colspan; $c++) {
                        $occupied[$r][$c] = true;
                    }
                }
                $maxCol = max($maxCol, $col + $colspan - 1);
                $col   += $colspan;
            }
            $currentRow++;
        }

        return [
            'origins'   => $origins,
            'occupied'  => $occupied,
            'totalRows' => $currentRow - 1,
            'totalCols' => $maxCol,
        ];
    }

    private function countHeaderRows(array $grid): int
    {
        $r = 1;
        while ($r <= $grid['totalRows']) {
            $rowOrigins = $grid['origins'][$r] ?? [];
            if (count($rowOrigins) === 1 && reset($rowOrigins)['colspan'] === $grid['totalCols']) {
                $r++;
                continue;
            }
            break;
        }
        $firstCell = $grid['origins'][$r][1] ?? null;
        if ($firstCell) {
            return ($r - 1) + $firstCell['rowspan'];
        }
        return 1;
    }

    private function buildStartupChunkTableHtml(
        array $grid,
        int $identityColCount,
        array $colRange,
        int $headerRowCount,
        int $validEndRow
    ): string {
        [$startCol, $endCol] = $colRange;
        $perPageCols = $endCol - $startCol + 1;

        $colPcts = [];
        $colPcts[1] = 2.5; // No
        if ($identityColCount === 4) {
            $colPcts[2] = 8.5; 
            $colPcts[3] = 13.0;
            $colPcts[4] = 13.5;
        } elseif ($identityColCount === 3) {
            $colPcts[2] = 16.5;
            $colPcts[3] = 18.0;
        } else {
            $remId = 34.5 / max(1, $identityColCount - 1);
            for ($c = 2; $c <= $identityColCount; $c++) {
                $colPcts[$c] = $remId;
            }
        }
        $dataColPct = round(62.5 / max(1, $perPageCols), 3); // Distribusi ruang data
        for ($d = 1; $d <= $perPageCols; $d++) {
            $colPcts[$identityColCount + $d] = $dataColPct;
        }

        $sumSpanPct = function (int $startIdx, int $span) use ($colPcts): float {
            $sum = 0.0;
            for ($i = $startIdx; $i < $startIdx + $span; $i++) {
                $sum += ($colPcts[$i] ?? 4.14);
            }
            return round($sum, 2);
        };

        // KUNCI PERBAIKAN: Hitung max rowspan secara akurat untuk validEndRow
        $maxActualRowspan = 1;
        for ($c = 1; $c <= $identityColCount; $c++) {
            if (isset($grid['origins'][$headerRowCount + 1][$c]['rowspan'])) {
                $maxActualRowspan = max($maxActualRowspan, $grid['origins'][$headerRowCount + 1][$c]['rowspan']);
            }
        }

        // Terapkan hard limit: tidak ada rowspan yang melewati validEndRow
        $html = '<table class="table-cs"><thead>';

        for ($r = 1; $r <= $validEndRow; $r++) {
            if ($r === $headerRowCount + 1) {
                $html .= '</thead><tbody>';
            }
            $html .= '<tr>';

            for ($c = 1; $c <= $identityColCount; $c++) {
                if (isset($grid['origins'][$r][$c])) {
                    $cell   = $grid['origins'][$r][$c];
                    $tag    = !empty($cell['isHeader']) ? 'th' : 'td';
                    $cls    = ($tag === 'td') ? ' class="startup-id-cell"' : '';
                    $cs     = min((int) ($cell['colspan'] ?? 1), $identityColCount - $c + 1);
                    // Dibatasi ketat agar rowspan sel identitas tidak jebol ke baris meta
                    $rs     = min((int) ($cell['rowspan'] ?? 1), $validEndRow - $r + 1);
                    $csAttr = ($cs > 1) ? ' colspan="' . $cs . '"' : '';
                    $rsAttr = ($rs > 1) ? ' rowspan="' . $rs . '"' : '';
                    $wPct   = $sumSpanPct($c, $cs);
                    $valHtml = $this->formatPdfCellHtml((string) ($cell['value'] ?? ''));
                    $html   .= "<{$tag}{$cls}{$rsAttr}{$csAttr} style='width: {$wPct}%;'>{$valHtml}</{$tag}>";
                }
            }

            $massiveHeaderCell = null;
            if (isset($grid['origins'][$r][$identityColCount + 1])) {
                $checkCell = $grid['origins'][$r][$identityColCount + 1];
                if (!empty($checkCell['isHeader']) && ((int) ($checkCell['colspan'] ?? 1)) > 2) {
                    $massiveHeaderCell = $checkCell;
                }
            }

            $dIdx = 1;
            while ($dIdx <= $perPageCols) {
                $gridCol   = $startCol + $dIdx - 1;
                $targetCol = $identityColCount + $dIdx;

                if ($dIdx === 1 && $massiveHeaderCell !== null) {
                    $rs      = min((int) ($massiveHeaderCell['rowspan'] ?? 1), $validEndRow - $r + 1);
                    $rsAttr  = ($rs > 1) ? ' rowspan="' . $rs . '"' : '';
                    $csAttr  = ($perPageCols > 1) ? ' colspan="' . $perPageCols . '"' : '';
                    $wPct    = $sumSpanPct($targetCol, $perPageCols);
                    $valHtml = $this->formatPdfCellHtml((string) ($massiveHeaderCell['value'] ?? ''));
                    $html   .= "<th{$rsAttr}{$csAttr} style='width: {$wPct}%;'>{$valHtml}</th>";
                    $dIdx   += $perPageCols;
                    continue;
                }

                if (isset($grid['origins'][$r][$gridCol])) {
                    $cell    = $grid['origins'][$r][$gridCol];
                    $tag     = !empty($cell['isHeader']) ? 'th' : 'td';
                    $cs      = min((int) ($cell['colspan'] ?? 1), $perPageCols - $dIdx + 1);
                    $rs      = min((int) ($cell['rowspan'] ?? 1), $validEndRow - $r + 1);
                    $csAttr  = ($cs > 1) ? ' colspan="' . $cs . '"' : '';
                    $rsAttr  = ($rs > 1) ? ' rowspan="' . $rs . '"' : '';
                    $wPct    = $sumSpanPct($targetCol, $cs);
                    $rawVal  = (string) ($cell['value'] ?? '');
                    $valHtml = ($rawVal !== '') ? $this->formatPdfCellHtml($rawVal) : '&nbsp;';
                    $html   .= "<{$tag}{$rsAttr}{$csAttr} style='width: {$wPct}%;'>{$valHtml}</{$tag}>";
                    $dIdx   += $cs;
                } else {
                    if (empty($grid['occupied'][$r][$gridCol])) {
                        $wPct  = $sumSpanPct($targetCol, 1);
                        $html .= "<td style='width: {$wPct}%;'>-</td>";
                    }
                    $dIdx++;
                }
            }
            $html .= '</tr>';
        }

        $html .= '</tbody></table>';
        return $html;
    }

    private function buildHorizontalRowChunkTableHtml(
        array $grid,
        int $headerRowCount,
        int $startDataRow,
        int $endDataRow,
        int $perPageRows,
        string $typeProcess,
        int $rowsPerEntry = 1,
        int $posColIdx = 0,
        array $gridRowsCycle = [],
        array $blockTemplate = []
    ): string {
        $totalCols = $grid['totalCols'];

        $colWeights = [];
        for ($col = 1; $col <= $totalCols; $col++) {
            $headerLabel  = '';
            $maxHeaderLen = 0;
            for ($hr = 1; $hr <= $headerRowCount; $hr++) {
                if (isset($grid['origins'][$hr][$col])) {
                    $hCell = $grid['origins'][$hr][$col];
                    if (((int) ($hCell['colspan'] ?? 1)) === 1) {
                        $rawV = trim((string)($hCell['value'] ?? ''));
                        if ($rawV !== '') {
                            $headerLabel .= ' ' . strtolower($rawV);
                            $flatLen = mb_strlen(preg_replace('/\s+/', ' ', $rawV));
                            if ($flatLen > $maxHeaderLen) {
                                $maxHeaderLen = $flatLen;
                            }
                        }
                    }
                }
            }
            $headerLabel = trim((string) preg_replace('/\s+/', ' ', $headerLabel));

            if ($typeProcess === 'foregoing') {
                $w = 6.6;
                if ($col === 1 && ($headerLabel === 'no' || $headerLabel === 'no.')) {
                    $w = 3.5;
                } elseif (strpos($headerLabel, 'mch') !== false || strpos($headerLabel, 'mach') !== false) {
                    $w = 9.0;
                } elseif (strpos($headerLabel, 'model') !== false) {
                    $w = 14.5;
                } elseif (strpos($headerLabel, 'lot') !== false) {
                    $w = 13.2;
                } elseif (strpos($headerLabel, 'operator') !== false) {
                    $w = 8.0;
                } elseif (strpos($headerLabel, 'shift') !== false || strpos($headerLabel, 'group') !== false) {
                    $w = 10.0;
                } elseif (strpos($headerLabel, 'date') !== false) {
                    $w = 9.8;
                } elseif (strpos($headerLabel, 'day') !== false) {
                    $w = 5.5;
                } elseif (strpos($headerLabel, 'checked') !== false || strpos($headerLabel, 'status') !== false) {
                    $w = 9.0;
                } elseif (strpos($headerLabel, 'note') !== false || strpos($headerLabel, 'remark') !== false) {
                    $w = 11.0;
                } elseif (strpos($headerLabel, 'sample') !== false) {
                    $w = 6.2;
                } elseif (strpos($headerLabel, 'pos') !== false) {
                    $w = 4.2;
                } elseif (strpos($headerLabel, 'judge') !== false || strpos($headerLabel, 'ok/ng') !== false) {
                    $w = 4.6;
                } elseif ($totalCols <= 15 && $maxHeaderLen > 14) {
                    $w = min(22.0, max(7.0, ceil($maxHeaderLen * 0.34)));
                }
            } else {
                // Production
                if ($col === 1 && ($headerLabel === 'no' || $headerLabel === 'no.')) {
                    $w = 4.5;
                } elseif (strpos($headerLabel, 'operator') !== false) {
                    $w = 9.5;
                } elseif (strpos($headerLabel, 'shift') !== false || strpos($headerLabel, 'group') !== false) {
                    $w = 12.0;
                } elseif (strpos($headerLabel, 'mch') !== false || strpos($headerLabel, 'mach') !== false) {
                    $w = 10.0;
                } elseif (strpos($headerLabel, 'model') !== false) {
                    $w = 16.5;
                } elseif (strpos($headerLabel, 'lot') !== false) {
                    $w = 15.0;
                } elseif (strpos($headerLabel, 'date') !== false) {
                    $w = 11.5;
                } elseif (strpos($headerLabel, 'day') !== false) {
                    $w = 6.0;
                } elseif (strpos($headerLabel, 'checked') !== false || strpos($headerLabel, 'status') !== false) {
                    $w = 9.5;
                } elseif (strpos($headerLabel, 'note') !== false || strpos($headerLabel, 'remark') !== false) {
                    $w = 11.5;
                } elseif (strpos($headerLabel, 'sample') !== false) {
                    $w = 7.0;
                } elseif (
                    strpos($headerLabel, 'in') !== false ||
                    strpos($headerLabel, 'out') !== false ||
                    strpos($headerLabel, 'ng') !== false ||
                    strpos($headerLabel, 'std') !== false ||
                    strpos($headerLabel, 'disp') !== false ||
                    strpos($headerLabel, 'vacuum') !== false ||
                    strpos($headerLabel, 'pressure') !== false ||
                    strpos($headerLabel, 'time') !== false
                ) {
                    $w = 6.0;
                } elseif ($totalCols <= 15) {
                    $w = min(26.0, max(6.8, ceil($maxHeaderLen * 0.38)));
                } else {
                    $w = min(12.0, max(5.2, ceil($maxHeaderLen * 0.20)));
                }
            }
            $colWeights[$col] = $w;
        }

        $totalWeight = max(1.0, array_sum($colWeights));
        $colPcts     = [];
        foreach ($colWeights as $cIdx => $w) {
            $colPcts[$cIdx] = ($w / $totalWeight) * 100.0;
        }

        $sumSpanPct = function (int $startIdx, int $span) use ($colPcts): float {
            $sum = 0.0;
            for ($i = $startIdx; $i < $startIdx + $span; $i++) {
                $sum += ($colPcts[$i] ?? 2.5);
            }
            return round($sum, 2);
        };

        $hdrRowHeightPt  = ($typeProcess === 'foregoing') ? 16.5 : (($rowsPerEntry > 1 || $headerRowCount >= 3) ? 15.0 : 16.0);
        $dataRowHeightPt = ($typeProcess === 'foregoing') ? 22.2 : (($rowsPerEntry > 1) ? 18.0 : 21.5);
        $compactStyle    = ($totalCols >= 28) ? ' style="font-size: 5.5pt;"' : '';

        $html = '<table class="table-cs"' . $compactStyle . '><thead>';

        // 1. Render Baris Header (1 .. $headerRowCount)
        for ($r = 1; $r <= $headerRowCount; $r++) {
            $html .= '<tr style="height: ' . $hdrRowHeightPt . 'pt;">';
            for ($c = 1; $c <= $totalCols; $c++) {
                if (isset($grid['origins'][$r][$c])) {
                    $cell    = $grid['origins'][$r][$c];
                    $cs      = min((int) ($cell['colspan'] ?? 1), $totalCols - $c + 1);
                    $rs      = min((int) ($cell['rowspan'] ?? 1), $headerRowCount - $r + 1);
                    $csAttr  = ($cs > 1) ? ' colspan="' . $cs . '"' : '';
                    $rsAttr  = ($rs > 1) ? ' rowspan="' . $rs . '"' : '';
                    $wPct    = $sumSpanPct($c, $cs);
                    $valHtml = $this->formatPdfCellHtml((string) ($cell['value'] ?? ''));
                    $html   .= "<th{$rsAttr}{$csAttr} style='width: {$wPct}%;'>{$valHtml}</th>";
                } elseif (empty($grid['occupied'][$r][$c])) {
                    $wPct  = $sumSpanPct($c, 1);
                    $html .= "<th style='width: {$wPct}%;'></th>";
                }
            }
            $html .= '</tr>';
        }

        $html .= '</thead><tbody>';

        // 2. Render Baris Data (Maksimal 20 baris per halaman)
        $actualRowsRendered = 0;
        if ($startDataRow <= $endDataRow && $startDataRow <= $grid['totalRows']) {
            for ($r = $startDataRow; $r <= $endDataRow; $r++) {
                $html .= '<tr style="height: ' . $dataRowHeightPt . 'pt;">';
                for ($c = 1; $c <= $totalCols; $c++) {
                    if (isset($grid['origins'][$r][$c])) {
                        $cell    = $grid['origins'][$r][$c];
                        $cs      = min((int) ($cell['colspan'] ?? 1), $totalCols - $c + 1);
                        $rs      = min((int) ($cell['rowspan'] ?? 1), $endDataRow - $r + 1);
                        $csAttr  = ($cs > 1) ? ' colspan="' . $cs . '"' : '';
                        $rsAttr  = ($rs > 1) ? ' rowspan="' . $rs . '"' : '';
                        $wPct    = $sumSpanPct($c, $cs);
                        $rawVal  = (string) ($cell['value'] ?? '');
                        $valHtml = ($rawVal !== '') ? $this->formatPdfCellHtml($rawVal) : '-';
                        $html   .= "<td{$rsAttr}{$csAttr} style='width: {$wPct}%;'>{$valHtml}</td>";
                    } elseif (empty($grid['occupied'][$r][$c])) {
                        $wPct  = $sumSpanPct($c, 1);
                        $html .= "<td style='width: {$wPct}%;'>-</td>";
                    }
                }
                $html .= '</tr>';
                $actualRowsRendered++;
            }
        }

        // 3. Tambahkan Dummy Rows hingga genap 20 baris per halaman
        $dummyNeeded = max(0, $perPageRows - $actualRowsRendered);
        if ($dummyNeeded > 0) {
            if (!empty($blockTemplate)) {
                $tplLen = count($blockTemplate);
                $d = 0;
                while ($d < $dummyNeeded) {
                    $blockSize = min($tplLen, $dummyNeeded - $d);
                    for ($s = 0; $s < $blockSize; $s++) {
                        $html .= '<tr style="height: ' . $dataRowHeightPt . 'pt;">';
                        foreach (($blockTemplate[$s] ?? []) as $cellDef) {
                            $col1   = (int)$cellDef[0];
                            if ($col1 < 1 || $col1 > $totalCols) {
                                continue;
                            }
                            $rs     = max(1, min((int)$cellDef[1], $blockSize - $s));
                            $rsAttr = ($rs > 1) ? ' rowspan="' . $rs . '"' : '';
                            $wPct   = $sumSpanPct($col1, 1);
                            $txt    = $this->formatPdfCellHtml((string)($cellDef[2] ?? '-'));
                            $html  .= "<td{$rsAttr} style='width: {$wPct}%;'>{$txt}</td>";
                        }
                        $html .= '</tr>';
                    }
                    $d += $blockSize;
                }
            } elseif ($typeProcess === 'foregoing') {
                $posCycle = !empty($gridRowsCycle) ? $gridRowsCycle : ['X', 'Y', 'Z', 'θ'];
                $cycleLen = max(1, count($posCycle));
                $posCol   = ($posColIdx > 0) ? $posColIdx : 8;

                $firstDataGridRow   = $headerRowCount + 1;
                $mergedColsForDummy = [];
                for ($gc = 1; $gc <= $totalCols; $gc++) {
                    if (isset($grid['origins'][$firstDataGridRow][$gc])) {
                        $rsOrig = (int)($grid['origins'][$firstDataGridRow][$gc]['rowspan'] ?? 1);
                        if ($rsOrig >= $cycleLen && $cycleLen > 1) {
                            $mergedColsForDummy[$gc] = true;
                        }
                    }
                }
                if (empty($mergedColsForDummy) && $cycleLen > 1) {
                    for ($mc = 1; $mc < min($posCol, $totalCols + 1); $mc++) {
                        $mergedColsForDummy[$mc] = true;
                    }
                }

                $d = 0;
                while ($d < $dummyNeeded) {
                    $blockSize = min($cycleLen, $dummyNeeded - $d);
                    for ($s = 0; $s < $blockSize; $s++) {
                        $html .= '<tr style="height: ' . $dataRowHeightPt . 'pt;">';
                        for ($c = 1; $c <= $totalCols; $c++) {
                            if (isset($mergedColsForDummy[$c])) {
                                if ($s === 0) {
                                    $rsAttr = ($blockSize > 1) ? ' rowspan="' . $blockSize . '"' : '';
                                    $wPct   = $sumSpanPct($c, 1);
                                    $html  .= "<td{$rsAttr} style='width: {$wPct}%;'>-</td>";
                                }
                            } elseif ($c === $posCol && $cycleLen > 1) {
                                $wPct   = $sumSpanPct($c, 1);
                                $posLbl = $this->formatPdfCellHtml((string)($posCycle[$s] ?? '-'));
                                $html  .= "<td style='width: {$wPct}%;'>{$posLbl}</td>";
                            } else {
                                $wPct  = $sumSpanPct($c, 1);
                                $html .= "<td style='width: {$wPct}%;'>-</td>";
                            }
                        }
                        $html .= '</tr>';
                    }
                    $d += $blockSize;
                }
            } elseif ($rowsPerEntry > 1) {
                $firstDataGridRow = $headerRowCount + 1;
                $mergedColsForDummy = [];
                for ($gc = 1; $gc <= $totalCols; $gc++) {
                    if (isset($grid['origins'][$firstDataGridRow][$gc])) {
                        $rsOrig = (int)($grid['origins'][$firstDataGridRow][$gc]['rowspan'] ?? 1);
                        if ($rsOrig >= $rowsPerEntry) {
                            $mergedColsForDummy[$gc] = true;
                        }
                    }
                }
                $d = 0;
                while ($d < $dummyNeeded) {
                    $blockSize = min($rowsPerEntry, $dummyNeeded - $d);
                    for ($s = 0; $s < $blockSize; $s++) {
                        $html .= '<tr style="height: ' . $dataRowHeightPt . 'pt;">';
                        for ($c = 1; $c <= $totalCols; $c++) {
                            if (isset($mergedColsForDummy[$c])) {
                                if ($s === 0) {
                                    $rsAttr = ($blockSize > 1) ? ' rowspan="' . $blockSize . '"' : '';
                                    $wPct   = $sumSpanPct($c, 1);
                                    $html  .= "<td{$rsAttr} style='width: {$wPct}%;'>-</td>";
                                }
                            } else {
                                $wPct  = $sumSpanPct($c, 1);
                                $html .= "<td style='width: {$wPct}%;'>-</td>";
                            }
                        }
                        $html .= '</tr>';
                    }
                    $d += $blockSize;
                }
            } else {
                for ($d = 1; $d <= $dummyNeeded; $d++) {
                    $html .= '<tr style="height: ' . $dataRowHeightPt . 'pt;">';
                    for ($c = 1; $c <= $totalCols; $c++) {
                        $wPct  = $sumSpanPct($c, 1);
                        $html .= "<td style='width: {$wPct}%;'>-</td>";
                    }
                    $html .= '</tr>';
                }
            }
        }

        $html .= '</tbody></table>';
        return $html;
    }

    private function buildKopSuratHtml(
        string $namaProduk,
        string $judulProses,
        string $noDok,
        string $machNo,
        string $tglBerlaku,
        string $namaApprover,
        string $revisi,
        string $typeProcess,
        $weeklyInfo = null,
        array $kopData = [],
        ?array $pageMeta = null
    ): string {
        $docNoClean  = $noDok;
        $revisiClean = ($revisi !== '' && $revisi !== null) ? str_pad((string)$revisi, 2, '0', STR_PAD_LEFT) : '00';
        $docParts    = explode('-', trim((string)$noDok));
        if (count($docParts) >= 4 && ctype_digit(end($docParts))) {
            $revSuffix  = array_pop($docParts);
            $docNoClean = implode('-', $docParts);
            if ($revisi === '' || $revisi === null) {
                $revisiClean = str_pad($revSuffix, 2, '0', STR_PAD_LEFT);
            }
        }

        $companyRaw = !empty($kopData['company_text'])
            ? (string)$kopData['company_text']
            : ("PT. FOXCONN TECHNOLOGIES INDONESIA\nProduction Engineering Department\nProcess Engineering Section\n" . $namaProduk);
        $ptBlockHtml = nl2br(htmlspecialchars($companyRaw, ENT_QUOTES, 'UTF-8'));

        $titleVal = !empty($kopData['title']) ? (string)$kopData['title'] : $judulProses;
        $subVal   = array_key_exists('subtitle', $kopData) ? (string)$kopData['subtitle'] : ('(' . $namaProduk . ')');
        $titleHtml = '<div class="kop-title">' . htmlspecialchars($titleVal, ENT_QUOTES, 'UTF-8') . '</div>';
        if ($subVal !== '') {
            $titleHtml .= '<div class="kop-subtitle">' . htmlspecialchars($subVal, ENT_QUOTES, 'UTF-8') . '</div>';
        }

        $leftBotLines = array_key_exists('left_bottom_lines', $kopData)
            ? (array)$kopData['left_bottom_lines']
            : ['MACHINE No : ' . $machNo];
        $machHtml = implode('<br>', array_map(
            static fn($ln) => htmlspecialchars((string)$ln, ENT_QUOTES, 'UTF-8'),
            $leftBotLines
        ));

        $centerBotLines = (array)($kopData['center_bottom_lines'] ?? []);
        $centerBotHtml  = implode('<br>', array_map(
            static fn($ln) => htmlspecialchars((string)$ln, ENT_QUOTES, 'UTF-8'),
            $centerBotLines
        ));

        $rightExtras = (array)($kopData['right_extra_fields'] ?? []);
        $extraRowsHtml = '';
        foreach ($rightExtras as $reIt) {
            $extraRowsHtml .= '<tr style="height: 7.5pt;">'
                . '<td class="kop-info-lbl" style="width: 6.5%;">' . htmlspecialchars((string)($reIt['label'] ?? 'Info'), ENT_QUOTES, 'UTF-8') . '</td>'
                . '<td class="kop-info-val" style="width: 10.5%;">: ' . htmlspecialchars((string)($reIt['value'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>'
                . '</tr>';
        }

        $hasPageRow = is_array($pageMeta) && (
            !empty($pageMeta['forceShow']) ||
            ((int)($pageMeta['pageTotal'] ?? 0) > 1 && (int)($pageMeta['pageNumber'] ?? 0) >= 1)
        );
        $pageValStr = $hasPageRow
            ? (htmlspecialchars((string)($pageMeta['pageNumber'] ?? '1'), ENT_QUOTES, 'UTF-8') . ' dari ' . htmlspecialchars((string)($pageMeta['pageTotal'] ?? '2'), ENT_QUOTES, 'UTF-8'))
            : '';

        $topRowspan = 4 + count($rightExtras) + ($hasPageRow ? 1 : 0);

        if ($typeProcess === 'startup') {
            $qcBox = '';
            if (!empty($weeklyInfo['status_qc']) && in_array(strtolower((string) $weeklyInfo['status_qc']), ['approve', 'approved'])) {
                $approverQc = htmlspecialchars(!empty($weeklyInfo['approver_qc']) ? (string) $weeklyInfo['approver_qc'] : 'Approved', ENT_QUOTES, 'UTF-8');
                $dateQc     = !empty($weeklyInfo['date_qc']) ? date('d-m-Y', strtotime((string) $weeklyInfo['date_qc'])) : '';
                $qcBox      = 'Approved by:<br>' . $approverQc . '<br>(QC)<br>' . $dateQc;
            }

            $prodBox = '';
            if (!empty($weeklyInfo['status_production']) && in_array(strtolower((string) $weeklyInfo['status_production']), ['approve', 'approved'])) {
                $approverProd = htmlspecialchars(!empty($weeklyInfo['approver_production']) ? (string) $weeklyInfo['approver_production'] : 'Approved', ENT_QUOTES, 'UTF-8');
                $dateProd     = !empty($weeklyInfo['date_production']) ? date('d-m-Y', strtotime((string) $weeklyInfo['date_production'])) : '';
                $prodBox      = 'Approved by:<br>' . $approverProd . '<br>(Prod)<br>' . $dateProd;
            }

            $firstRightHtml = $hasPageRow
                ? '<td class="kop-info-lbl" style="width: 6.5%;">Halaman</td><td class="kop-info-val" style="width: 10.5%;">: ' . $pageValStr . '</td></tr>'
                  . '<tr style="height: 7.5pt;"><td class="kop-info-lbl" style="width: 6.5%;">Doc No.</td><td class="kop-info-val" style="width: 10.5%;">: ' . htmlspecialchars($docNoClean, ENT_QUOTES, 'UTF-8') . '</td>'
                : '<td class="kop-info-lbl" style="width: 6.5%;">Doc No.</td><td class="kop-info-val" style="width: 10.5%;">: ' . htmlspecialchars($docNoClean, ENT_QUOTES, 'UTF-8') . '</td>';

            return '
            <table class="kop-table">
                <tr style="height: 7.5pt;">
                    <td rowspan="' . $topRowspan . '" class="kop-left" style="width: 23%;">' . $ptBlockHtml . '</td>
                    <td rowspan="' . $topRowspan . '" class="kop-center" style="width: 60%;">' . $titleHtml . '</td>
                    ' . $firstRightHtml . '
                </tr>
                <tr style="height: 7.5pt;">
                    <td class="kop-info-lbl" style="width: 6.5%;">Revisi</td>
                    <td class="kop-info-val" style="width: 10.5%;">: ' . htmlspecialchars((string) $revisiClean, ENT_QUOTES, 'UTF-8') . '</td>
                </tr>
                <tr style="height: 7.5pt;">
                    <td class="kop-info-lbl" style="width: 6.5%;">Berlaku</td>
                    <td class="kop-info-val" style="width: 10.5%;">: ' . htmlspecialchars($tglBerlaku, ENT_QUOTES, 'UTF-8') . '</td>
                </tr>
                ' . $extraRowsHtml . '
                <tr style="height: 7.5pt;">
                    <td class="kop-ttd-hdr" style="width: 6.5%;">QC</td>
                    <td class="kop-ttd-hdr" style="width: 10.5%;">Production</td>
                </tr>
                <tr style="height: 17pt;">
                    <td class="kop-machine" style="width: 23%;">' . $machHtml . '</td>
                    <td class="' . ($centerBotHtml !== '' ? 'kop-center-meta' : '') . '" style="width: 60%;">' . $centerBotHtml . '</td>
                    <td class="kop-ttd-box" style="width: 6.5%;">' . $qcBox . '</td>
                    <td class="kop-ttd-box" style="width: 10.5%;">' . $prodBox . '</td>
                </tr>
            </table>';
        }

        $ttdHtml = '';
        if (trim($namaApprover) !== '' && trim($namaApprover) !== '-') {
            $ttdHtml = 'Approved by:<br>' . nl2br(htmlspecialchars(trim($namaApprover), ENT_QUOTES, 'UTF-8'));
        }

        $firstRightProdHtml = $hasPageRow
            ? '<td class="kop-info-lbl" style="width: 6.5%;">Halaman</td><td class="kop-info-val" style="width: 10.5%;">: ' . $pageValStr . '</td></tr>'
              . '<tr style="height: 7.5pt;"><td class="kop-info-lbl" style="width: 6.5%;">No. Dok / No.</td><td class="kop-info-val" style="width: 10.5%;">: ' . htmlspecialchars($docNoClean, ENT_QUOTES, 'UTF-8') . '</td>'
            : '<td class="kop-info-lbl" style="width: 6.5%;">No. Dok / No.</td><td class="kop-info-val" style="width: 10.5%;">: ' . htmlspecialchars($docNoClean, ENT_QUOTES, 'UTF-8') . '</td>';

        return '
        <table class="kop-table">
            <tr style="height: 7.5pt;">
                <td rowspan="' . $topRowspan . '" class="kop-left" style="width: 23%;">' . $ptBlockHtml . '</td>
                <td rowspan="' . $topRowspan . '" class="kop-center" style="width: 60%;">' . $titleHtml . '</td>
                ' . $firstRightProdHtml . '
            </tr>
            <tr style="height: 7.5pt;">
                <td class="kop-info-lbl" style="width: 6.5%;">Revisi</td>
                <td class="kop-info-val" style="width: 10.5%;">: ' . htmlspecialchars((string) $revisiClean, ENT_QUOTES, 'UTF-8') . '</td>
            </tr>
            <tr style="height: 7.5pt;">
                <td class="kop-info-lbl" style="width: 6.5%;">Berlaku</td>
                <td class="kop-info-val" style="width: 10.5%;">: ' . htmlspecialchars($tglBerlaku, ENT_QUOTES, 'UTF-8') . '</td>
            </tr>
            ' . $extraRowsHtml . '
            <tr style="height: 7.5pt;">
                <td colspan="2" class="kop-ttd-hdr" style="width: 17%;">Checked</td>
            </tr>
            <tr style="height: 17pt;">
                <td class="kop-machine" style="width: 23%;">' . $machHtml . '</td>
                <td class="' . ($centerBotHtml !== '' ? 'kop-center-meta' : '') . '" style="width: 60%;">' . $centerBotHtml . '</td>
                <td colspan="2" class="kop-ttd-box" style="width: 17%;">' . $ttdHtml . '</td>
            </tr>
        </table>';
    }

    /**
     * EXPORT PDF TEMPLATE A: LOG BULANAN 1-31 (1x/HARI — ALA FF-D2-006 / SL-D2-006 / SL-MK-002)
     */
    private function buildMonthly1xPdfPayload(array $context, array $histCfg): array
    {
        $alldata    = $context['alldata'] ?? [];
        $treeParams = $context['treeParams'] ?? [];
        $kopBoundP  = StartupHistoryConfig::getKopBoundParamCols($histCfg);
        if (!empty($kopBoundP)) {
            $treeParams = StartupHistoryConfig::filterOutKopParamNodes($treeParams, $kopBoundP);
        }
        $revision   = $context['activeRevRow'] ?? [];
        $dateStart  = (string)($context['dateStart'] ?? '');
        $dateEnd    = (string)($context['dateEnd'] ?? '');

        $itemsInfo   = StartupHistoryConfig::extractItems($treeParams, $histCfg);
        $items       = $itemsInfo['items'] ?? [];
        $noteItem    = $itemsInfo['note_item'] ?? null;
        $leftCols    = $histCfg['left_cols'] ?? ['date', 'day'];
        $rightCols   = $histCfg['right_cols'] ?? ['operator', 'checked'];
        $legend      = StartupHistoryConfig::buildContentsLegend($itemsInfo, $revision, $histCfg);
        $checkHdr    = $histCfg['check_item_header'] ?? 'Start Up Check Item';
        $dayLang     = $histCfg['day_lang'] ?? 'id';
        $itemCnt     = max(1, count($items));
        $twoMonths   = !empty($histCfg['two_months_side_by_side']);
        $showRightCt = !empty($histCfg['show_contents_box']) && (($histCfg['contents_position'] ?? 'right') === 'right');

        $monthsData = StartupHistoryConfig::buildMonthlyData($alldata, $itemsInfo, $histCfg, $dateStart, $dateEnd, true);
        $monthPairs = $twoMonths ? array_chunk($monthsData, 2) : array_chunk($monthsData, 1);

        $kopDataMonthly  = StartupHistoryConfig::resolveKopData($histCfg, $context);
        $pdfTotalToken   = (string)($context['_pdfTotalToken'] ?? '');
        $pdfRunningStart = max(1, (int)($context['_pdfRunningStart'] ?? 1));
        $extPageNum      = (int)($context['pageNumber'] ?? 0);
        $extPageTot      = (int)($context['pageTotal'] ?? 0);

        $pagesHtml  = '';
        $totalPairs = count($monthPairs);

        foreach ($monthPairs as $pIdx => $pair) {
            $mPageMeta = null;
            if ($pdfTotalToken !== '') {
                $mPageMeta = ['pageNumber' => (string)($pdfRunningStart + $pIdx), 'pageTotal' => $pdfTotalToken, 'forceShow' => true];
            } elseif ($extPageTot > 1 && $extPageNum >= 1 && $totalPairs === 1) {
                $mPageMeta = ['pageNumber' => (string)$extPageNum, 'pageTotal' => (string)$extPageTot, 'forceShow' => true];
            } elseif ($totalPairs > 1) {
                $mPageMeta = ['pageNumber' => (string)($pIdx + 1), 'pageTotal' => (string)$totalPairs, 'forceShow' => true];
            }
            $kopHtml = $this->buildKopSuratHtml(
                (string)($context['namaProduk'] ?? ''),
                (string)($context['judulProses'] ?? ''),
                (string)($context['noDok'] ?? ''),
                (string)($context['machNo'] ?? ''),
                (string)($context['tglBerlaku'] ?? ''),
                (string)($context['namaApprover'] ?? ''),
                (string)($context['revisi'] ?? ''),
                'startup',
                $context['weeklyInfo'] ?? null,
                $kopDataMonthly,
                $mPageMeta
            );
            $pairNotes = [];
            foreach ($pair as $mObj) {
                foreach (($mObj['notes'] ?? []) as $nt) $pairNotes[] = $nt;
            }
            $breakCls = ($pIdx < $totalPairs - 1) ? ' page-break' : '';

            $numTables = count($pair);
            if ($showRightCt) {
                $tblW = ($numTables >= 2) ? '35%' : '66%';
                $ctW  = ($numTables >= 2) ? '28%' : '32%';
            } else {
                $tblW = ($numTables >= 2) ? '49%' : '100%';
                $ctW  = '0%';
            }

            $layoutColsHtml = '';
            foreach ($pair as $mIdx => $mData) {
                $thLeft = '';
                foreach ($leftCols as $lk) {
                    $thLeft .= '<th rowspan="2">' . htmlspecialchars(StartupHistoryConfig::getColLabel($lk), ENT_QUOTES, 'UTF-8') . '</th>';
                }
                $thItems = '';
                if (!empty($items)) {
                    foreach ($items as $it) {
                        $thItems .= '<th>' . htmlspecialchars((string)$it['code'], ENT_QUOTES, 'UTF-8') . '</th>';
                    }
                } else {
                    $thItems .= '<th>-</th>';
                }
                $thRight = '';
                foreach ($rightCols as $rk) {
                    $thRight .= '<th rowspan="2">' . htmlspecialchars(StartupHistoryConfig::getColLabel($rk), ENT_QUOTES, 'UTF-8') . '</th>';
                }

                $rowsHtml = '';
                for ($d = 1; $d <= 31; $d++) {
                    $slot    = $mData['days'][$d];
                    $rowObj  = $slot['row'];
                    $isValid = !empty($slot['valid_date']);
                    $metaCtx = [
                        'row_no'         => $d,
                        'calendar_year'  => $mData['year'],
                        'calendar_month' => $mData['month'],
                        'calendar_day'   => $d,
                        'day_lang'       => $dayLang,
                        'note_item'      => $noteItem,
                        'note_text'      => $slot['note_text'] ?? '',
                    ];
                    $trCls = !$isValid ? ' class="invalid-day"' : '';
                    $rowsHtml .= '<tr' . $trCls . '>';
                    foreach ($leftCols as $lk) {
                        $val = StartupHistoryConfig::getMetaValue($lk, $rowObj, $metaCtx);
                        $cls = ($lk === 'date') ? ' class="fw-b"' : '';
                        $rowsHtml .= '<td' . $cls . '>' . $this->formatPdfCellHtml($val) . '</td>';
                    }
                    if (!empty($items)) {
                        foreach ($items as $idxIt => $it) {
                            $cell = $slot['cells'][$idxIt] ?? ['text' => '', 'is_ng' => false];
                            $cls  = !empty($cell['is_ng']) ? ' class="ng-cell"' : '';
                            $rowsHtml .= '<td' . $cls . '>' . $this->formatPdfCellHtml((string)$cell['text']) . '</td>';
                        }
                    } else {
                        $rowsHtml .= '<td></td>';
                    }
                    foreach ($rightCols as $rk) {
                        $val = StartupHistoryConfig::getMetaValue($rk, $rowObj, $metaCtx);
                        $rowsHtml .= '<td>' . $this->formatPdfCellHtml($val) . '</td>';
                    }
                    $rowsHtml .= '</tr>';
                }

                $padRight = ($mIdx < $numTables - 1 || $showRightCt) ? 'padding-right:5pt;' : '';
                $layoutColsHtml .= '<td style="width:' . $tblW . '; vertical-align:top; border:none; ' . $padRight . '">'
                    . '<div class="month-bar">Month : ' . htmlspecialchars($mData['month_name'], ENT_QUOTES, 'UTF-8')
                    . ' &nbsp;&nbsp;&nbsp; Year : ' . htmlspecialchars((string)$mData['year'], ENT_QUOTES, 'UTF-8') . '</div>'
                    . '<table class="m-tbl"><thead>'
                    . '<tr>' . $thLeft . '<th colspan="' . $itemCnt . '">' . htmlspecialchars($checkHdr, ENT_QUOTES, 'UTF-8') . '</th>' . $thRight . '</tr>'
                    . '<tr>' . $thItems . '</tr>'
                    . '</thead><tbody>' . $rowsHtml . '</tbody></table>'
                    . '</td>';
            }

            if ($showRightCt) {
                $ctInner = '<div class="ct-title">' . htmlspecialchars($legend['title'] ?? 'Contents :', ENT_QUOTES, 'UTF-8') . '</div>';
                foreach (($legend['entries'] ?? []) as $ent) {
                    if (!empty($ent['is_raw'])) {
                        $ctInner .= '<div class="ct-item">' . nl2br(htmlspecialchars((string)$ent['title'], ENT_QUOTES, 'UTF-8')) . '</div>';
                    } else {
                        $ctInner .= '<div class="ct-item"><strong>' . htmlspecialchars((string)$ent['code'], ENT_QUOTES, 'UTF-8') . '.</strong> '
                            . htmlspecialchars((string)$ent['title'], ENT_QUOTES, 'UTF-8');
                        if (!empty($ent['standard'])) {
                            $ctInner .= '<div class="ct-std">Standard : ' . htmlspecialchars((string)$ent['standard'], ENT_QUOTES, 'UTF-8') . '</div>';
                        }
                        $ctInner .= '</div>';
                    }
                }
                if (!empty($legend['sop_extra'])) {
                    $ctInner .= '<div class="ct-item" style="margin-top:4pt;">' . nl2br(htmlspecialchars((string)$legend['sop_extra'], ENT_QUOTES, 'UTF-8')) . '</div>';
                }
                $noteInner = '<div class="ct-title" style="margin-top:8pt;">Note :</div>'
                    . '<div class="ct-item">' . (!empty($pairNotes) ? nl2br(htmlspecialchars(implode("\n", $pairNotes), ENT_QUOTES, 'UTF-8')) : '&nbsp;') . '</div>';

                $layoutColsHtml .= '<td style="width:' . $ctW . '; vertical-align:top; border:none;">'
                    . '<div class="ct-box">' . $ctInner . $noteInner . '</div>'
                    . '</td>';
            }

            $bottomLegendHtml = '';
            if (!empty($histCfg['show_contents_box']) && !$showRightCt) {
                $bottomLegendHtml .= '<div class="ct-box" style="margin-top:4pt;"><div class="ct-title">'
                    . htmlspecialchars($legend['title'] ?? 'Contents :', ENT_QUOTES, 'UTF-8') . '</div>';
                foreach (($legend['entries'] ?? []) as $ent) {
                    $bottomLegendHtml .= '<div class="ct-item"><strong>' . htmlspecialchars((string)$ent['code'], ENT_QUOTES, 'UTF-8') . '.</strong> '
                        . htmlspecialchars((string)$ent['title'], ENT_QUOTES, 'UTF-8')
                        . (!empty($ent['standard']) ? ' — Standard: ' . htmlspecialchars((string)$ent['standard'], ENT_QUOTES, 'UTF-8') : '')
                        . '</div>';
                }
                $bottomLegendHtml .= '</div>';
            }

            $symHtml = '<div class="sym-footer"><strong>Note :</strong><br>';
            foreach (($legend['symbol_notes'] ?? []) as $sn) {
                $symHtml .= $this->formatPdfCellHtml((string)$sn) . '<br>';
            }
            $symHtml .= '</div>';

            $pagesHtml .= '<div class="page-chunk' . $breakCls . '">'
                . $kopHtml
                . '<table style="width:100%; border-collapse:collapse; border:none;"><tr>' . $layoutColsHtml . '</tr></table>'
                . $bottomLegendHtml
                . $symHtml
                . '</div>';
        }

        $css = $this->buildStylesheet('startup') . '
        <style>
            @page { size: A4 landscape; margin: 9pt 11pt 9pt 11pt; }
            .month-bar { font-size: 7pt; font-weight: bold; margin-bottom: 2pt; }
            table.m-tbl { width: 100%; border-collapse: collapse; table-layout: fixed; border: 0.7pt solid #000; }
            table.m-tbl th, table.m-tbl td { border: 0.5pt solid #000; text-align: center; vertical-align: middle; padding: 0.9pt 1.5pt; font-size: 6.2pt; line-height: 1.05; overflow: hidden; }
            table.m-tbl th { background: #f2f2f2; font-weight: bold; font-size: 6.4pt; }
            table.m-tbl td.fw-b { font-weight: bold; }
            table.m-tbl tr.invalid-day td { background: #f3f4f6; color: #aaa; }
            table.m-tbl td.ng-cell { color: #c00; font-weight: bold; background: #fff0f0; }
            .ct-box { border: 0.7pt solid #000; padding: 4pt 5pt; font-size: 6.4pt; line-height: 1.25; }
            .ct-title { font-weight: bold; border-bottom: 0.5pt solid #000; padding-bottom: 2pt; margin-bottom: 3pt; }
            .ct-item { margin-bottom: 3pt; }
            .ct-std { padding-left: 8pt; color: #333; }
            .sym-footer { margin-top: 4pt; font-size: 6pt; line-height: 1.2; }
        </style>';

        return [
            'css'       => $css,
            'pagesHtml' => $pagesHtml,
            'pageCount' => max(1, (int)$totalPairs),
        ];
    }

    /**
     * EXPORT PDF TEMPLATE B: LOG BULANAN SPLIT x SHIFT A/B/C (ALA FF-CS-002 / FF-VI-002 / FF-LC-002 / FF-TC-002 / FF-MK-004)
     */
    private function buildMonthlyShiftPdfPayload(array $context, array $histCfg): array
    {
        $alldata    = $context['alldata'] ?? [];
        $treeParams = $context['treeParams'] ?? [];
        $kopBoundP  = StartupHistoryConfig::getKopBoundParamCols($histCfg);
        if (!empty($kopBoundP)) {
            $treeParams = StartupHistoryConfig::filterOutKopParamNodes($treeParams, $kopBoundP);
        }
        $revision   = $context['activeRevRow'] ?? [];
        $dateStart  = (string)($context['dateStart'] ?? '');
        $dateEnd    = (string)($context['dateEnd'] ?? '');

        $itemsInfo  = StartupHistoryConfig::extractItems($treeParams, $histCfg);
        $items      = $itemsInfo['items'] ?? [];
        $noteItem   = $itemsInfo['note_item'] ?? null;
        $leftCols   = $histCfg['left_cols'] ?? ['date', 'day', 'shift'];
        $rightCols  = $histCfg['right_cols'] ?? ['operator', 'checked'];
        $legend     = StartupHistoryConfig::buildContentsLegend($itemsInfo, $revision, $histCfg);
        $checkHdr   = $histCfg['check_item_header'] ?? 'Start Up Check Item';
        $dayLang    = $histCfg['day_lang'] ?? 'id';
        $splitDay     = max(10, min(25, (int)($histCfg['split_day'] ?? 16)));
        $shifts       = $histCfg['shifts'] ?? ['A', 'B', 'C'];
        $shiftCnt     = max(1, count($shifts));
        $timeLabel    = trim((string)($histCfg['time_label'] ?? '1 kali / Shift'));
        $itemCnt      = max(1, count($items));
        $showRightPan = !empty($histCfg['show_contents_box']) && (($histCfg['contents_position'] ?? 'right') === 'right');

        $monthsData = StartupHistoryConfig::buildMonthlyData($alldata, $itemsInfo, $histCfg, $dateStart, $dateEnd, true);

        $kopDataMonthly  = StartupHistoryConfig::resolveKopData($histCfg, $context);
        $pdfTotalToken   = (string)($context['_pdfTotalToken'] ?? '');
        $pdfRunningStart = max(1, (int)($context['_pdfRunningStart'] ?? 1));
        $extPageNum      = (int)($context['pageNumber'] ?? 0);
        $extPageTot      = (int)($context['pageTotal'] ?? 0);

        $pagesHtml   = '';
        $totalMonths = count($monthsData);

        $renderEnts = static function (array $list): string {
            $h = '';
            foreach ($list as $e) {
                if (!empty($e['is_raw'])) {
                    $h .= '<div class="leg-it">' . nl2br(htmlspecialchars((string)$e['title'], ENT_QUOTES, 'UTF-8')) . '</div>';
                } else {
                    $h .= '<div class="leg-it"><strong>' . htmlspecialchars((string)$e['code'], ENT_QUOTES, 'UTF-8') . '.</strong> '
                        . htmlspecialchars((string)$e['title'], ENT_QUOTES, 'UTF-8');
                    if (!empty($e['standard'])) {
                        $h .= '<div class="leg-std">Standard : ' . htmlspecialchars((string)$e['standard'], ENT_QUOTES, 'UTF-8') . '</div>';
                    }
                    $h .= '</div>';
                }
            }
            return $h;
        };

        foreach ($monthsData as $mIdx => $mData) {
            $mPageMeta = null;
            if ($pdfTotalToken !== '') {
                $mPageMeta = ['pageNumber' => (string)($pdfRunningStart + $mIdx), 'pageTotal' => $pdfTotalToken, 'forceShow' => true];
            } elseif ($extPageTot > 1 && $extPageNum >= 1 && $totalMonths === 1) {
                $mPageMeta = ['pageNumber' => (string)$extPageNum, 'pageTotal' => (string)$extPageTot, 'forceShow' => true];
            } elseif ($totalMonths > 1) {
                $mPageMeta = ['pageNumber' => (string)($mIdx + 1), 'pageTotal' => (string)$totalMonths, 'forceShow' => true];
            }
            $kopHtml = $this->buildKopSuratHtml(
                (string)($context['namaProduk'] ?? ''),
                (string)($context['judulProses'] ?? ''),
                (string)($context['noDok'] ?? ''),
                (string)($context['machNo'] ?? ''),
                (string)($context['tglBerlaku'] ?? ''),
                (string)($context['namaApprover'] ?? ''),
                (string)($context['revisi'] ?? ''),
                'startup',
                $context['weeklyInfo'] ?? null,
                $kopDataMonthly,
                $mPageMeta
            );
            $breakCls = ($mIdx < $totalMonths - 1) ? ' page-break' : '';

            $ranges = [
                [1, $splitDay],
                [$splitDay + 1, 31],
            ];

            $tblWidthPct = $showRightPan ? '36%' : '49.5%';
            $sideHtmls   = [];
            foreach ($ranges as $rIdx => $rng) {
                $thLeft = '';
                foreach ($leftCols as $lk) {
                    $thLeft .= '<th rowspan="2">' . htmlspecialchars(StartupHistoryConfig::getColLabel($lk), ENT_QUOTES, 'UTF-8') . '</th>';
                }
                $thItems = '';
                if (!empty($items)) {
                    foreach ($items as $it) {
                        $thItems .= '<th>' . htmlspecialchars((string)$it['code'], ENT_QUOTES, 'UTF-8') . '</th>';
                    }
                } else {
                    $thItems .= '<th>-</th>';
                }
                $thRight = '';
                foreach ($rightCols as $rk) {
                    $thRight .= '<th rowspan="2">' . htmlspecialchars(StartupHistoryConfig::getColLabel($rk), ENT_QUOTES, 'UTF-8') . '</th>';
                }

                $rowsHtml = '';
                for ($d = $rng[0]; $d <= $rng[1]; $d++) {
                    $dayObj  = $mData['days'][$d];
                    $isValid = !empty($dayObj['valid_date']);
                    foreach ($shifts as $sIdx => $shCode) {
                        $sSlot   = $dayObj['shifts'][$shCode] ?? ['row' => null, 'cells' => [], 'note_text' => ''];
                        $rowObj  = $sSlot['row'];
                        $metaCtx = [
                            'row_no'         => $d,
                            'calendar_year'  => $mData['year'],
                            'calendar_month' => $mData['month'],
                            'calendar_day'   => $d,
                            'calendar_shift' => $shCode,
                            'day_lang'       => $dayLang,
                            'note_item'      => $noteItem,
                            'note_text'      => $sSlot['note_text'] ?? '',
                        ];
                        $trCls = !$isValid ? ' class="invalid-day"' : '';
                        $rowsHtml .= '<tr' . $trCls . '>';
                        foreach ($leftCols as $lk) {
                            if (in_array($lk, ['date', 'day', 'no'], true)) {
                                if ($sIdx === 0) {
                                    $val = StartupHistoryConfig::getMetaValue($lk, $rowObj, $metaCtx);
                                    $cls = ($lk === 'date') ? ' class="fw-b"' : '';
                                    $rowsHtml .= '<td rowspan="' . $shiftCnt . '"' . $cls . '>' . $this->formatPdfCellHtml($val) . '</td>';
                                }
                            } else {
                                $val = StartupHistoryConfig::getMetaValue($lk, $rowObj, $metaCtx);
                                $cls = ($lk === 'shift') ? ' class="fw-b"' : '';
                                $rowsHtml .= '<td' . $cls . '>' . $this->formatPdfCellHtml($val) . '</td>';
                            }
                        }
                        if (!empty($items)) {
                            foreach ($items as $idxIt => $it) {
                                $cell = $sSlot['cells'][$idxIt] ?? ['text' => '', 'is_ng' => false];
                                $cls  = !empty($cell['is_ng']) ? ' class="ng-cell"' : '';
                                $rowsHtml .= '<td' . $cls . '>' . $this->formatPdfCellHtml((string)$cell['text']) . '</td>';
                            }
                        } else {
                            $rowsHtml .= '<td></td>';
                        }
                        foreach ($rightCols as $rk) {
                            $val = StartupHistoryConfig::getMetaValue($rk, $rowObj, $metaCtx);
                            $rowsHtml .= '<td>' . $this->formatPdfCellHtml($val) . '</td>';
                        }
                        $rowsHtml .= '</tr>';
                    }
                }

                $padR = ($rIdx === 0 || $showRightPan) ? 'padding-right:5pt;' : '';
                $sideHtmls[] = '<td style="width:' . $tblWidthPct . '; vertical-align:top; border:none; ' . $padR . '">'
                    . '<table class="ms-tbl"><thead>'
                    . '<tr>' . $thLeft . '<th colspan="' . $itemCnt . '">' . htmlspecialchars($checkHdr, ENT_QUOTES, 'UTF-8') . '</th>' . $thRight . '</tr>'
                    . '<tr>' . $thItems . '</tr>'
                    . '</thead><tbody>' . $rowsHtml . '</tbody></table>'
                    . '</td>';
            }

            $entries     = $legend['entries'] ?? [];
            $bottomTable = '';

            if ($showRightPan) {
                $panHtml = '<div class="leg-title">' . htmlspecialchars($legend['title'] ?? 'Start up check item :', ENT_QUOTES, 'UTF-8') . '</div>'
                    . $renderEnts($entries);
                if (!empty($legend['sop_extra'])) {
                    $panHtml .= '<div class="leg-it" style="margin-top:3pt;">' . nl2br(htmlspecialchars((string)$legend['sop_extra'], ENT_QUOTES, 'UTF-8')) . '</div>';
                }
                $panHtml .= '<div class="leg-title" style="margin-top:6pt; border-top:0.5pt solid #000; padding-top:3pt;">Note :</div>';
                foreach (($legend['symbol_notes'] ?? []) as $sn) {
                    $panHtml .= '<div class="leg-it">' . $this->formatPdfCellHtml((string)$sn) . '</div>';
                }
                if (!empty($mData['notes'])) {
                    $panHtml .= '<div class="leg-it"><strong>Catatan:</strong> ' . htmlspecialchars(implode(' | ', $mData['notes']), ENT_QUOTES, 'UTF-8') . '</div>';
                }
                $sideHtmls[] = '<td style="width:28%; vertical-align:top; border:none;">'
                    . '<div class="leg-box">' . $panHtml . '</div>'
                    . '</td>';
            } else {
                $leftBot = '<div class="leg-title">Note :</div>';
                foreach (($legend['symbol_notes'] ?? []) as $sn) {
                    $leftBot .= '<div class="leg-it">' . $this->formatPdfCellHtml((string)$sn) . '</div>';
                }
                if (!empty($mData['notes'])) {
                    $leftBot .= '<div class="leg-it"><strong>Catatan:</strong> ' . htmlspecialchars(implode(' | ', $mData['notes']), ENT_QUOTES, 'UTF-8') . '</div>';
                }

                $rightBot = '';
                if (!empty($histCfg['show_contents_box']) && !empty($entries)) {
                    $halfEnt   = (int)ceil(count($entries) / 2);
                    $leftEnts  = array_slice($entries, 0, $halfEnt);
                    $rightEnts = array_slice($entries, $halfEnt);
                    if (!empty($leftEnts)) {
                        $leftBot .= '<div class="leg-title" style="margin-top:3pt;">' . htmlspecialchars($legend['title'] ?? 'Start up check item :', ENT_QUOTES, 'UTF-8') . '</div>'
                            . $renderEnts($leftEnts);
                    }
                    if (!empty($rightEnts)) {
                        $rightBot .= '<div class="leg-title">' . htmlspecialchars($legend['title'] ?? 'Start up check item :', ENT_QUOTES, 'UTF-8') . '</div>'
                            . $renderEnts($rightEnts);
                    }
                    if (!empty($legend['sop_extra'])) {
                        $rightBot .= '<div class="leg-it" style="margin-top:3pt;">' . nl2br(htmlspecialchars((string)$legend['sop_extra'], ENT_QUOTES, 'UTF-8')) . '</div>';
                    }
                }

                if ($rightBot === '') {
                    $bottomTable = '<div class="leg-box" style="margin-top:3pt;">' . $leftBot . '</div>';
                } else {
                    $bottomTable = '<table style="width:100%; border-collapse:collapse; margin-top:3pt;"><tr>'
                        . '<td class="leg-box" style="width:49.5%; vertical-align:top;">' . $leftBot . '</td>'
                        . '<td style="width:1%; border:none;"></td>'
                        . '<td class="leg-box" style="width:49.5%; vertical-align:top;">' . $rightBot . '</td>'
                        . '</tr></table>';
                }
            }

            $infoLine = '<div class="ms-meta">Month : ' . htmlspecialchars($mData['month_name'], ENT_QUOTES, 'UTF-8')
                . ' &nbsp;&nbsp;&nbsp; Year : ' . htmlspecialchars((string)$mData['year'], ENT_QUOTES, 'UTF-8')
                . ($timeLabel !== '' ? ' &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Time : ' . htmlspecialchars($timeLabel, ENT_QUOTES, 'UTF-8') : '')
                . '</div>';

            $pagesHtml .= '<div class="page-chunk' . $breakCls . '">'
                . $kopHtml
                . $infoLine
                . '<table style="width:100%; border-collapse:collapse; border:none;"><tr>' . implode('', $sideHtmls) . '</tr></table>'
                . $bottomTable
                . '</div>';
        }

        $css = $this->buildStylesheet('startup') . '
        <style>
            @page { size: A4 landscape; margin: 7pt 10pt 7pt 10pt; }
            .ms-meta { font-size: 6.5pt; font-weight: bold; margin-bottom: 1.5pt; }
            table.ms-tbl { width: 100%; border-collapse: collapse; table-layout: fixed; border: 0.7pt solid #000; }
            table.ms-tbl th, table.ms-tbl td { border: 0.45pt solid #000; text-align: center; vertical-align: middle; padding: 0.3pt 1pt; font-size: 5.2pt; line-height: 0.96; overflow: hidden; }
            table.ms-tbl th { background: #f2f2f2; font-weight: bold; font-size: 5.5pt; padding: 0.8pt; }
            table.ms-tbl td.fw-b { font-weight: bold; }
            table.ms-tbl tr.invalid-day td { background: #f3f4f6; color: #aaa; }
            table.ms-tbl td.ng-cell { color: #c00; font-weight: bold; background: #fff0f0; }
            .leg-box, td.leg-box { border: 0.6pt solid #000; padding: 3pt 4pt; font-size: 5.8pt; line-height: 1.22; }
            .leg-title { font-weight: bold; margin-bottom: 2pt; }
            .leg-it { margin-bottom: 2pt; }
            .leg-std { padding-left: 8pt; color: #333; }
        </style>';

        return [
            'css'       => $css,
            'pagesHtml' => $pagesHtml,
            'pageCount' => max(1, (int)$totalMonths),
        ];
    }
}