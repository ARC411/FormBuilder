<?php

namespace App\Libraries;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\SheetView;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ExcelGenerator
{
    public function generate(string $htmlString, array $context, ?string $outputFilePath = null)
    {
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();

        $this->populateSingleWorksheet($spreadsheet, $sheet, $htmlString, $context, true);

        $this->outputSpreadsheet($spreadsheet, $context, $outputFilePath);
    }

    /**
     * Generate 1 file Excel berisi banyak tab/sheet (1 sheet per nomor mesin saat Auto-Split aktif).
     *
     * @param array $sheetsData Daftar [ ['machNo' => 'WB-01', 'html' => ..., 'context' => [...]], ... ]
     */
    public function generateMultiSheet(array $sheetsData, array $baseContext, ?string $outputFilePath = null): void
    {
        if (empty($sheetsData)) {
            $this->generate('', $baseContext, $outputFilePath);
            return;
        }

        $spreadsheet = new Spreadsheet();
        $usedTitles  = [];

        foreach ($sheetsData as $idx => $sItem) {
            $sheet = ($idx === 0) ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();
            $rawTitle = trim((string)($sItem['machNo'] ?? ''));
            $sheetTitle = $this->sanitizeWorksheetTitle($rawTitle !== '' ? $rawTitle : ('Sheet_' . ($idx + 1)), $usedTitles);
            $sheet->setTitle($sheetTitle);

            $this->populateSingleWorksheet(
                $spreadsheet,
                $sheet,
                (string)($sItem['html'] ?? ''),
                is_array($sItem['context'] ?? null) ? $sItem['context'] : $baseContext,
                false
            );
        }

        $spreadsheet->setActiveSheetIndex(0);
        $this->outputSpreadsheet($spreadsheet, $baseContext, $outputFilePath);
    }

    private function sanitizeWorksheetTitle(string $raw, array &$usedTitles): string
    {
        $clean = preg_replace('/[\\\\\\/\\?\\*\\[\\]:]/', '-', trim($raw));
        $clean = trim((string)$clean, " '");
        if ($clean === '' || $clean === '-') {
            $clean = 'Tanpa_Mesin';
        }
        $base = mb_substr($clean, 0, 28);
        $cand = mb_substr($clean, 0, 31);
        $n    = 2;
        while (isset($usedTitles[strtolower($cand)])) {
            $sfx  = '_' . $n++;
            $cand = mb_substr($base, 0, max(1, 31 - strlen($sfx))) . $sfx;
        }
        $usedTitles[strtolower($cand)] = true;
        return $cand;
    }

    private function outputSpreadsheet(Spreadsheet $spreadsheet, array $context, ?string $outputFilePath = null): void
    {
        $procClean = strtoupper((string)($context['process'] ?? 'DOC'));
        $fileName  = 'Report_' . $procClean . '_' . date('Ymd_Hi') . '.xlsx';

        if ($outputFilePath !== null) {
            $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
            $writer->save($outputFilePath);
            return;
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $fileName . '"');
        header('Cache-Control: max-age=0');

        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save('php://output');
        exit();
    }

    private function populateSingleWorksheet(
        Spreadsheet $spreadsheet,
        Worksheet $sheet,
        string $htmlString,
        array $context,
        bool $allowDefaultSheetTitle = true
    ): void {
        extract($context);

        $histCatGrp = StartupHistoryConfig::getCategoryGroup((string)($typeProcess ?? ''));
        $histCfg    = StartupHistoryConfig::resolve($activeRevRow ?? null, (string)($typeProcess ?? ''));
        $histMode   = $histCfg['template_mode'] ?? 'default';

        if ($histCatGrp === 'startup' && $histMode === 'monthly_1x') {
            $this->populateMonthly1xSheet($spreadsheet, $sheet, $context, $histCfg, $allowDefaultSheetTitle);
            return;
        }
        if ($histCatGrp === 'startup' && $histMode === 'monthly_shift') {
            $this->populateMonthlyShiftSheet($spreadsheet, $sheet, $context, $histCfg, $allowDefaultSheetTitle);
            return;
        }
        if ($histMode === 'horizontal_custom' && $typeProcess === 'startup') {
            $typeProcess = 'startup_horizontal';
        } elseif (StartupHistoryConfig::isVerticalStartupMode($histMode) && $typeProcess === 'startup_horizontal') {
            $typeProcess = 'startup';
        }

        if (($typeProcess ?? '') === 'foregoing' && !empty($judulProses)) {
            $cleanFg = trim(preg_replace('/^(Foregoing\s+Check\s+Sheet\s+of|Foregoing\s+Check\s+Sheet|Foregoing)\s+/i', '', $judulProses));
            $cleanFg = trim(preg_replace('/\s*Foregoing\s*Check\s*Sheet.*$/i', '', $cleanFg));
            $judulProses = $cleanFg . ' Foregoing Check Sheet';
        }

        $kopContext = $context;
        $kopContext['judulProses'] = (string)($judulProses ?? '');
        $kopData = StartupHistoryConfig::resolveKopData($histCfg, $kopContext);

        $extractResult = $this->extractTableElement(
            $htmlString,
            'table1',
            $typeProcess,
            $namaApprover,
            $alldata ?? [],
            $process ?? ''
        );
        if ($extractResult === null) {
            die("Error: table1 tidak ditemukan atau format tidak sesuai.");
        }
        
        $tableElement = $extractResult['table'];
        $identityCols = $extractResult['identityCols']; 

        $grid = $this->buildGrid($tableElement);
        $headerRowCount = $this->countHeaderRows($grid);

        $defaultFontSize = ($typeProcess === 'startup') ? 12 : 14;
        $spreadsheet->getDefaultStyle()->getFont()->setName('Arial')->setSize($defaultFontSize);
        
        $tableStartRow = 6; 
        $isAbcStartup = false;
        $startupColsPerDay = max(1, (int)($tableElement->getAttribute('data-cols-per-day') ?: 0));
        if ($typeProcess === 'startup' && !empty($grid['origins'])) {
            foreach ($grid['origins'] as $gRow) {
                $firstDataCell = $gRow[$identityCols + 1] ?? null;
                $secondDataCell = $gRow[$identityCols + 2] ?? null;
                $thirdDataCell = $gRow[$identityCols + 3] ?? null;
                if (
                    $firstDataCell && $secondDataCell && $thirdDataCell &&
                    trim(strip_tags((string)($firstDataCell['value'] ?? ''))) === 'A' &&
                    trim(strip_tags((string)($secondDataCell['value'] ?? ''))) === 'B' &&
                    trim(strip_tags((string)($thirdDataCell['value'] ?? ''))) === 'C'
                ) {
                    $isAbcStartup = true;
                    break;
                }
            }
        }
        if ($isAbcStartup && $startupColsPerDay < 3) {
            $startupColsPerDay = 3;
        }
        $isMultiColStartup = ($typeProcess === 'startup' && $startupColsPerDay > 1);

        $rowsPerEntry = max(1, (int)($tableElement->getAttribute('data-rows-per-entry') ?: 1));
        if ($typeProcess === 'startup') {
            if ($startupColsPerDay === 1) {
                $PER_PAGE = 7;
            } elseif ($startupColsPerDay === 3) {
                $PER_PAGE = 21; // 7 hari × 3 kolom (A | B | C)
            } else {
                // Sub-Matriks Multi-Kolom: maksimal ~32 kolom data per halaman (Cth: 8 kol × 4 hari = 32 kol/hal ala SL-WB-002!)
                $daysPerPage = min(7, max(1, (int)floor(32 / $startupColsPerDay)));
                $PER_PAGE = $daysPerPage * $startupColsPerDay;
            }
        } else {
            $PER_PAGE = ($rowsPerEntry > 1)
                ? max($rowsPerEntry, (int)floor(20 / $rowsPerEntry) * $rowsPerEntry)
                : 20;
        }

        $dataColsCount = $isMultiColStartup
            ? max($startupColsPerDay, (int)(($grid['totalCols'] ?? ($identityCols + $startupColsPerDay)) - $identityCols))
            : count($alldata ?? []);
        $targetDataRowCount = 0;

        $startupColWidths = $this->getStartupColWidths($identityCols, $PER_PAGE);
        
        if ($typeProcess === 'startup') {
            $totalPages = max(1, (int) ceil($dataColsCount / $PER_PAGE));
            $currentRow = 1;
            
            for ($p = 0; $p < $totalPages; $p++) {
                $this->insertKopSuratVertical(
                    $sheet,
                    $currentRow,
                    $namaProduk,
                    $judulProses,
                    $noDok,
                    $machNo,
                    $tglBerlaku,
                    $namaApprover,
                    $revisi,
                    $typeProcess,
                    $identityCols,
                    $PER_PAGE,
                    $weeklyInfo ?? null,
                    $kopData
                );
                
                $tableStartRowChunk = $currentRow + 5;
                $this->writeBlockVerticalChunk(
                    $grid,
                    $sheet,
                    $tableStartRowChunk,
                    $identityCols,
                    $p,
                    $PER_PAGE
                );
                
                $lastRowOfChunk = $tableStartRowChunk + $grid['totalRows'] - 1;
                $validEndRow = $lastRowOfChunk;
                
                for ($r = $lastRowOfChunk; $r >= $tableStartRowChunk; $r--) {
                    $cellVal = (string) $sheet->getCell('B' . $r)->getValue();
                    if (stripos(trim($cellVal), 'note') !== false) {
                        $validEndRow = $r; 
                        break;
                    }
                }
                
                $lastColIdxChunk = $identityCols + 1 + $PER_PAGE;
                $lastColLetter = Coordinate::stringFromColumnIndex($lastColIdxChunk);
                
                $tableRange = "B" . $tableStartRowChunk . ":" . $lastColLetter . $validEndRow;
                $sheet->getStyle($tableRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
                
                // Font size tabel parameter/data disesuaikan agar multi-kolom (Sub-Matriks 6-8 kol) tetap muat rapi
                $startupFontSz = ($PER_PAGE >= 28) ? 11 : (($PER_PAGE >= 21) ? 12.5 : 14);
                $sheet->getStyle($tableRange)->getFont()->setSize($startupFontSz);
                
                if ($validEndRow < $lastRowOfChunk) {
                    foreach ($sheet->getMergeCells() as $mergeRange) {
                        $bounds = Coordinate::rangeBoundaries($mergeRange);
                        $mergeStartRow = (int) $bounds[0][1];
                        if ($mergeStartRow > $validEndRow && $mergeStartRow <= $lastRowOfChunk) {
                            $sheet->unmergeCells($mergeRange);
                        }
                    }

                    for ($r = $validEndRow + 1; $r <= $lastRowOfChunk; $r++) {
                        for ($c = 1; $c <= $lastColIdxChunk; $c++) {
                            $colLet = Coordinate::stringFromColumnIndex($c);
                            $sheet->setCellValue($colLet . $r, '');
                        }
                    }
                }

                $this->applyDynamicStartupRowHeights(
                    $sheet,
                    $grid,
                    $tableStartRowChunk,
                    $validEndRow,
                    $identityCols,
                    $p,
                    $PER_PAGE,
                    $startupColWidths
                );
                
                if ($p < $totalPages - 1) {
                    $sheet->setBreak("A" . $validEndRow, Worksheet::BREAK_ROW);
                }
                
                $currentRow = $validEndRow + 1;
            }
            
            $lastColIndex = $identityCols + 1 + $PER_PAGE;
            $lastRow = $validEndRow;
        } else {
            $totalDataCols = max(1, $grid['totalCols'] - $identityCols);
            $this->insertKopSuratHorizontal(
                $sheet,
                1,
                $totalDataCols,
                $namaProduk,
                $judulProses,
                $noDok,
                $machNo,
                $tglBerlaku,
                $namaApprover,
                $revisi,
                $typeProcess,
                $identityCols,
                $totalDataCols,
                $weeklyInfo ?? null,
                $kopData
            );
            
            $this->writeBlockFromGrid(
                $grid,
                $sheet,
                $tableStartRow,
                $grid['totalCols'],
                $totalDataCols,
                $identityCols,
                0,
                $totalDataCols,
                1
            );
             
            $lastColIndex = $grid['totalCols'] + 1;
            $lastRow = $tableStartRow + $grid['totalRows'] - 1;

            $dataRowCount = $grid['totalRows'] - $headerRowCount;
            $totalPages = max(1, (int) ceil($dataRowCount / $PER_PAGE));
            $targetDataRowCount = $totalPages * $PER_PAGE;
            $dummyRowsNeeded = $targetDataRowCount - $dataRowCount;

            if ($dummyRowsNeeded > 0) {
                $attrBlockTplRaw = (string)($tableElement->getAttribute('data-block-template') ?: '');
                $blockTemplate   = $attrBlockTplRaw !== '' ? json_decode($attrBlockTplRaw, true) : null;

                if (is_array($blockTemplate) && !empty($blockTemplate)) {
                    $tplLen = count($blockTemplate);
                    $d = 0;
                    while ($d < $dummyRowsNeeded) {
                        $blockSize     = min($tplLen, $dummyRowsNeeded - $d);
                        $blockStartRow = $lastRow + 1;
                        $blockEndRow   = $blockStartRow + $blockSize - 1;

                        for ($s = 0; $s < $blockSize; $s++) {
                            $rCurr = $blockStartRow + $s;
                            foreach (($blockTemplate[$s] ?? []) as $cellDef) {
                                $sheetCol = ((int)$cellDef[0]) + 1; // +1 karena kolom A adalah margin
                                if ($sheetCol < 2 || $sheetCol > $lastColIndex) {
                                    continue;
                                }
                                $rs     = max(1, min((int)$cellDef[1], $blockSize - $s));
                                $txt    = (string)($cellDef[2] ?? '-');
                                $colLet = Coordinate::stringFromColumnIndex($sheetCol);
                                $coord  = $colLet . $rCurr;
                                $sheet->setCellValue($coord, $txt);
                                $sheet->getStyle($coord)
                                    ->getAlignment()
                                    ->setVertical(Alignment::VERTICAL_CENTER)
                                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                                    ->setWrapText(true);
                                if ($rs > 1) {
                                    $sheet->mergeCells($colLet . $rCurr . ':' . $colLet . ($rCurr + $rs - 1));
                                }
                            }
                        }

                        $lastRow = $blockEndRow;
                        $d += $blockSize;
                    }
                } elseif ($typeProcess === 'foregoing') {
                    $attrGridRowsRaw = (string)($tableElement->getAttribute('data-grid-rows') ?: '');
                    $parsedGridRows  = $attrGridRowsRaw !== '' ? json_decode($attrGridRowsRaw, true) : null;
                    $posCycle        = (is_array($parsedGridRows) && !empty($parsedGridRows)) ? array_values($parsedGridRows) : ['X', 'Y', 'Z', 'θ'];
                    $cycleLen        = max(1, count($posCycle));
                    $attrPosCol      = (int)($tableElement->getAttribute('data-pos-col-idx') ?: 0);
                    $posSheetCol     = ($attrPosCol > 0) ? ($attrPosCol + 1) : 9; // +1 karena kolom A adalah margin

                    $firstDataGridRow   = $headerRowCount + 1;
                    $mergedColsForDummy = [];
                    for ($gc = 1; $gc <= $grid['totalCols']; $gc++) {
                        if (isset($grid['origins'][$firstDataGridRow][$gc])) {
                            $rsOrig = (int)($grid['origins'][$firstDataGridRow][$gc]['rowspan'] ?? 1);
                            if ($rsOrig >= $cycleLen && $cycleLen > 1) {
                                $mergedColsForDummy[$gc + 1] = true;
                            }
                        }
                    }
                    // Fallback jika data kosong (1 baris placeholder tanpa rowspan): merge semua kolom kiri sebelum kolom Pos
                    if (empty($mergedColsForDummy) && $cycleLen > 1) {
                        for ($mc = 2; $mc < min($posSheetCol, $lastColIndex + 1); $mc++) {
                            $mergedColsForDummy[$mc] = true;
                        }
                    }

                    $d = 0;
                    while ($d < $dummyRowsNeeded) {
                        $remaining     = $dummyRowsNeeded - $d;
                        $blockSize     = min($cycleLen, $remaining);
                        $blockStartRow = $lastRow + 1;
                        $blockEndRow   = $blockStartRow + $blockSize - 1;

                        for ($s = 0; $s < $blockSize; $s++) {
                            $rCurr = $blockStartRow + $s;
                            for ($c = 2; $c <= $lastColIndex; $c++) {
                                if ($s > 0 && isset($mergedColsForDummy[$c])) {
                                    continue;
                                }
                                $coord = Coordinate::stringFromColumnIndex($c) . $rCurr;
                                if ($c === $posSheetCol && $cycleLen > 1) {
                                    $sheet->setCellValue($coord, $posCycle[$s] ?? '-');
                                } else {
                                    $sheet->setCellValue($coord, '-');
                                }
                                $sheet->getStyle($coord)
                                    ->getAlignment()
                                    ->setVertical(Alignment::VERTICAL_CENTER)
                                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                            }
                        }

                        if ($blockSize > 1) {
                            foreach (array_keys($mergedColsForDummy) as $mergeColIdx) {
                                if ($mergeColIdx >= 2 && $mergeColIdx <= $lastColIndex) {
                                    $colLet = Coordinate::stringFromColumnIndex($mergeColIdx);
                                    $sheet->mergeCells($colLet . $blockStartRow . ":" . $colLet . $blockEndRow);
                                }
                            }
                        }

                        $lastRow = $blockEndRow;
                        $d += $blockSize;
                    }
                } elseif ($rowsPerEntry > 1) {
                    // Mode Lipat / Tumpuk Tabel (Stacked Table): pad dummy rows per blok $rowsPerEntry sambil meniru merge kolom identitas
                    $firstDataGridRow = $headerRowCount + 1;
                    $mergedColsForDummy = [];
                    for ($gc = 1; $gc <= $grid['totalCols']; $gc++) {
                        if (isset($grid['origins'][$firstDataGridRow][$gc])) {
                            $rsOrig = (int)($grid['origins'][$firstDataGridRow][$gc]['rowspan'] ?? 1);
                            if ($rsOrig >= $rowsPerEntry) {
                                $mergedColsForDummy[$gc + 1] = true; // +1 karena kolom A margin
                            }
                        }
                    }

                    $d = 0;
                    while ($d < $dummyRowsNeeded) {
                        $blockSize     = min($rowsPerEntry, $dummyRowsNeeded - $d);
                        $blockStartRow = $lastRow + 1;
                        $blockEndRow   = $blockStartRow + $blockSize - 1;

                        for ($s = 0; $s < $blockSize; $s++) {
                            $rCurr = $blockStartRow + $s;
                            for ($c = 2; $c <= $lastColIndex; $c++) {
                                if ($s > 0 && isset($mergedColsForDummy[$c])) {
                                    continue;
                                }
                                $coord = Coordinate::stringFromColumnIndex($c) . $rCurr;
                                $sheet->setCellValue($coord, '-');
                                $sheet->getStyle($coord)
                                    ->getAlignment()
                                    ->setVertical(Alignment::VERTICAL_CENTER)
                                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                            }
                        }

                        if ($blockSize > 1) {
                            foreach (array_keys($mergedColsForDummy) as $mergeColIdx) {
                                if ($mergeColIdx >= 2 && $mergeColIdx <= $lastColIndex) {
                                    $colLet = Coordinate::stringFromColumnIndex($mergeColIdx);
                                    $sheet->mergeCells($colLet . $blockStartRow . ":" . $colLet . $blockEndRow);
                                }
                            }
                        }

                        $lastRow = $blockEndRow;
                        $d += $blockSize;
                    }
                } else {
                    for ($d = 1; $d <= $dummyRowsNeeded; $d++) {
                        $lastRow++; 
                        for ($c = 2; $c <= $lastColIndex; $c++) { 
                            $coord = Coordinate::stringFromColumnIndex($c) . $lastRow;
                            $sheet->setCellValue($coord, '-');
                            $sheet->getStyle($coord)
                                ->getAlignment()
                                ->setVertical(Alignment::VERTICAL_CENTER)
                                ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                        }
                    }
                }
            }
        }

        $lastColLetter = Coordinate::stringFromColumnIndex($lastColIndex); 
        $headerEndRow = $tableStartRow + $headerRowCount - 1;

        if ($typeProcess !== 'startup') {
            $tableRange = "B" . $tableStartRow . ":" . $lastColLetter . $lastRow;
            $sheet->getStyle($tableRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

            for ($p = 1; $p < $totalPages; $p++) {
                $breakRow = $headerEndRow + ($p * $PER_PAGE);
                if ($breakRow < $lastRow) {
                    $sheet->setBreak("A" . $breakRow, Worksheet::BREAK_ROW);
                }
            }
        }

        $sheet->getSheetView()->setView(SheetView::SHEETVIEW_PAGE_BREAK_PREVIEW);
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);
        
        $sheet->getPageSetup()->setHorizontalCentered(true);
        $sheet->getPageSetup()->setVerticalCentered(false);
        
        if ($typeProcess !== 'startup') {
            $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(1, $headerEndRow);
        }

        $sheet->getPageSetup()->setFitToPage(true);
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);
        
        $printAreaRange = "B1:" . $lastColLetter . $lastRow;
        $sheet->getPageSetup()->setPrintArea($printAreaRange);
        $sheet->getPageMargins()->setTop(0.2)->setRight(0.2)->setLeft(0.2)->setBottom(0.2);
        
        $sheet->getColumnDimension('A')->setWidth(1); 

        if ($typeProcess === 'startup') {
            foreach ($startupColWidths as $colIdx => $wVal) {
                $colLet = Coordinate::stringFromColumnIndex($colIdx);
                $sheet->getColumnDimension($colLet)->setWidth($wVal);
            }
        } elseif ($typeProcess === 'foregoing') {
            $defaultForegoingRestWidth = 6.5;
            $totalForegoingWidth = 0.0;

            for ($col = 2; $col <= $lastColIndex; $col++) {
                $gridCol = $col - 1;
                $headerLabel = '';
                for ($hr = 1; $hr <= $headerRowCount; $hr++) {
                    if (isset($grid['origins'][$hr][$gridCol])) {
                        $hCell = $grid['origins'][$hr][$gridCol];
                        if (($hCell['colspan'] ?? 1) === 1) {
                            $headerLabel .= ' ' . strtolower(trim($hCell['value'] ?? ''));
                        }
                    }
                }
                $headerLabel = trim(preg_replace('/\s+/', ' ', $headerLabel));

                $colWidth = $defaultForegoingRestWidth;
                if ($gridCol === 1 && ($headerLabel === 'no' || $headerLabel === 'no.')) {
                    $colWidth = 4.5;
                } elseif (strpos($headerLabel, 'mch') !== false || strpos($headerLabel, 'mach') !== false) {
                    $colWidth = 11.20;
                } elseif (strpos($headerLabel, 'model') !== false) {
                    $colWidth = 15.70;
                } elseif (strpos($headerLabel, 'lot') !== false) {
                    $colWidth = 14.0;
                } elseif (strpos($headerLabel, 'operator') !== false) {
                    $colWidth = 12.0;
                } elseif (strpos($headerLabel, 'shift') !== false || strpos($headerLabel, 'group') !== false) {
                    $colWidth = 11.70;
                } elseif (strpos($headerLabel, 'date') !== false) {
                    $colWidth = 11.10;
                } elseif (strpos($headerLabel, 'day') !== false) {
                    $colWidth = 7.5;
                } elseif (strpos($headerLabel, 'checked') !== false) {
                    $colWidth = 12.0;
                } elseif (strpos($headerLabel, 'status') !== false) {
                    $colWidth = 13.5;
                } elseif (strpos($headerLabel, 'note') !== false) {
                    $colWidth = 16.0;
                } elseif (strpos($headerLabel, 'pos') !== false) {
                    $colWidth = 6.5;
                } elseif (strpos($headerLabel, 'judge') !== false || strpos($headerLabel, 'ok/ng') !== false) {
                    $colWidth = 5.8;
                }

                $colLet = Coordinate::stringFromColumnIndex($col);
                $sheet->getColumnDimension($colLet)->setWidth($colWidth);
                $totalForegoingWidth += $colWidth;
            }

            $headerRange = "B" . $tableStartRow . ":" . $lastColLetter . $headerEndRow;
            $sheet->getStyle($headerRange)->getFont()->setSize(12.5)->setBold(true);
            $sheet->getStyle($headerRange)->getAlignment()->setWrapText(true);

            if ($lastRow > $headerEndRow) {
                $dataStartRow = $headerEndRow + 1;
                $dataRange = "B" . $dataStartRow . ":" . $lastColLetter . $lastRow;
                $sheet->getStyle($dataRange)->getFont()->setSize(17.5);
                $sheet->getStyle($dataRange)
                    ->getAlignment()
                    ->setWrapText(false)
                    ->setShrinkToFit(true);
            }

            $maxPageHeightPt = $totalForegoingWidth * 5.05;
            $kopHeightPt     = (4 * 22) + 56;
            $headerRowPt     = 28;
            $headerTotalPt   = $headerRowCount * $headerRowPt;
            $idealFgRowPt    = max(38, min(62, (int) floor(($maxPageHeightPt - $kopHeightPt - $headerTotalPt) / $PER_PAGE)));

            for ($r = $tableStartRow; $r <= $headerEndRow; $r++) {
                $sheet->getRowDimension($r)->setRowHeight($headerRowPt);
            }
            for ($r = $headerEndRow + 1; $r <= $lastRow; $r++) {
                $sheet->getRowDimension($r)->setRowHeight($idealFgRowPt);
            }
        } else {
            $totalProdWidth = 0.0;

            for ($col = 2; $col <= $lastColIndex; $col++) {
                $gridCol = $col - 1;
                $headerLabel = '';
                for ($hr = 1; $hr <= $headerRowCount; $hr++) {
                    if (isset($grid['origins'][$hr][$gridCol])) {
                        $hCell = $grid['origins'][$hr][$gridCol];
                        if (($hCell['colspan'] ?? 1) === 1) {
                            $headerLabel .= ' ' . strtolower(trim($hCell['value'] ?? ''));
                        }
                    }
                }
                $headerLabel = trim(preg_replace('/\s+/', ' ', $headerLabel));

                if ($gridCol === 1 && ($headerLabel === 'no' || $headerLabel === 'no.')) {
                    $colWidth = 4.5;
                } elseif (strpos($headerLabel, 'operator') !== false) {
                    $colWidth = 10;
                } elseif (strpos($headerLabel, 'shift') !== false || strpos($headerLabel, 'group') !== false) {
                    $colWidth = 14;
                } elseif (strpos($headerLabel, 'mch') !== false || strpos($headerLabel, 'mach') !== false) {
                    $colWidth = 12;
                } elseif (strpos($headerLabel, 'model') !== false) {
                    $colWidth = 22;
                } elseif (strpos($headerLabel, 'lot') !== false) {
                    $colWidth = 19;
                } elseif (strpos($headerLabel, 'date') !== false) {
                    $colWidth = 14.55;
                } elseif (strpos($headerLabel, 'day') !== false) {
                    $colWidth = 7.5;
                } elseif (strpos($headerLabel, 'checked') !== false) {
                    $colWidth = 12.0;
                } elseif (strpos($headerLabel, 'status') !== false) {
                    $colWidth = 13.5;
                } elseif (strpos($headerLabel, 'note') !== false) {
                    $colWidth = 16.0;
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
                    $colWidth = 6.2;
                } else {
                    $colWidth = 5.2;
                }

                $colLet = Coordinate::stringFromColumnIndex($col);
                $sheet->getColumnDimension($colLet)->setWidth($colWidth);
                $totalProdWidth += $colWidth;
            }

            $headerRange = "B" . $tableStartRow . ":" . $lastColLetter . $headerEndRow;
            $sheet->getStyle($headerRange)->getFont()->setSize(12.5)->setBold(true);
            $sheet->getStyle($headerRange)->getAlignment()->setWrapText(true);

            if ($lastRow > $headerEndRow) {
                $dataStartRow = $headerEndRow + 1;
                $dataRange = "B" . $dataStartRow . ":" . $lastColLetter . $lastRow;
                $sheet->getStyle($dataRange)->getFont()->setSize(18);
                $sheet->getStyle($dataRange)
                    ->getAlignment()
                    ->setWrapText(false)
                    ->setShrinkToFit(true);
            }

            $maxPageHeightPt = $totalProdWidth * 5.05;
            $kopHeightPt     = (4 * 22) + 56;
            $headerRowPt     = ($rowsPerEntry > 1 || $headerRowCount >= 3) ? 34 : 28;
            $headerTotalPt   = $headerRowCount * $headerRowPt;
            $minDataPt       = ($rowsPerEntry > 1) ? 24 : 38;
            $idealDataRowPt  = max($minDataPt, min(68, (int) floor(($maxPageHeightPt - $kopHeightPt - $headerTotalPt) / $PER_PAGE)));

            for ($r = $tableStartRow; $r <= $headerEndRow; $r++) {
                $sheet->getRowDimension($r)->setRowHeight($headerRowPt);
            }
            for ($r = $headerEndRow + 1; $r <= $lastRow; $r++) {
                $sheet->getRowDimension($r)->setRowHeight($idealDataRowPt);
            }
        }

        // Tambahan: sisipkan kotak legenda / catatan SOP bawah bila show_contents_box aktif
        if (!empty($histCfg['show_contents_box']) && ($histMode === 'horizontal_custom' || $histCatGrp !== 'startup')) {
            $legTitle = $histCfg['contents_title'] ?? ($histCatGrp === 'startup' ? 'Contents :' : 'Catatan :');
            $legLines = [];
            if ($histCatGrp === 'startup') {
                $hcTree    = $context['treeParams'] ?? [];
                $itemsInfo = StartupHistoryConfig::extractItems($hcTree, $histCfg);
                $legend    = StartupHistoryConfig::buildContentsLegend($itemsInfo, $activeRevRow ?? [], $histCfg);
                $legTitle  = $legend['title'] ?? $legTitle;
                foreach (($legend['entries'] ?? []) as $ent) {
                    $legLines[] = !empty($ent['is_raw'])
                        ? (string)$ent['title']
                        : ($ent['code'] . '. ' . $ent['title'] . (!empty($ent['standard']) ? ' — Standard: ' . $ent['standard'] : ''));
                }
            } else {
                $sopRaw = trim((string)($activeRevRow['catatan_sop'] ?? ''));
                if ($sopRaw !== '') {
                    foreach (preg_split('/\r\n|\r|\n/', $sopRaw) as $sLn) {
                        if (trim($sLn) !== '') {
                            $legLines[] = $sLn;
                        }
                    }
                }
            }

            if (!empty($legLines)) {
                $legStartRow = $lastRow + 2;
                $legRow      = $legStartRow;
                $sheet->setCellValue('B' . $legRow, $legTitle);
                $sheet->mergeCells('B' . $legRow . ':' . $lastColLetter . $legRow);
                $sheet->getStyle('B' . $legRow)->getFont()->setBold(true)->setSize(11);
                $sheet->getStyle('B' . $legRow)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF2F2F2');
                $legRow++;
                foreach ($legLines as $lineTxt) {
                    $sheet->setCellValue('B' . $legRow, $lineTxt);
                    $sheet->mergeCells('B' . $legRow . ':' . $lastColLetter . $legRow);
                    $sheet->getStyle('B' . $legRow)->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER);
                    $sheet->getStyle('B' . $legRow)->getFont()->setSize(10);
                    $sheet->getRowDimension($legRow)->setRowHeight(max(20, (substr_count($lineTxt, "\n") + 1) * 18));
                    $legRow++;
                }
                $sheet->getStyle('B' . $legStartRow . ':' . $lastColLetter . ($legRow - 1))
                    ->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN);
                $lastRow = $legRow - 1;
                $sheet->getPageSetup()->setPrintArea('B1:' . $lastColLetter . $lastRow);
            }
        }
    }

    private function getStartupColWidths(int $identityCols, int $PER_PAGE): array
    {
        $widths = [
            1 => 1.0,
            2 => 5.0,
        ];

        if ($identityCols === 4) {
            $widths[3] = 22.0;
            $widths[4] = 15.0;
            $widths[5] = 30.0;
        } elseif ($identityCols === 3) {
            $widths[3] = 28.0;
            $widths[4] = 30.0;
        } else {
            for ($c = 3; $c <= $identityCols + 1; $c++) {
                $widths[$c] = ($c === $identityCols + 1) ? 30.0 : 20.0;
            }
        }

        $lastColIndex = $identityCols + 1 + $PER_PAGE;
        if ($PER_PAGE >= 28) {
            $singleDataWidth = 7.2;
        } elseif ($PER_PAGE >= 21) {
            $singleDataWidth = 9.5;
        } elseif ($PER_PAGE >= 12) {
            $singleDataWidth = 14.5;
        } else {
            $singleDataWidth = 29.0;
        }
        for ($c = $identityCols + 2; $c <= $lastColIndex; $c++) {
            $widths[$c] = $singleDataWidth;
        }

        return $widths;
    }

    // UPDATE: Penyesuaian rasio pemotongan string seiring dengan font-size yang diubah ke 14
    private function countWrappedLines(string $text, float $colWidth, float $charsPerUnit = 0.70): int
    {
        $text = trim($text);
        if ($text === '' || $text === '-') {
            return 1;
        }

        $effChars = max(1.0, ($colWidth - 1.2) * $charsPerUnit);
        $totalLines = 0;
        $paragraphs = preg_split('/\r\n|\r|\n/', $text);

        foreach ($paragraphs as $para) {
            $para = trim(preg_replace('/[ \t]+/', ' ', $para));
            if ($para === '') {
                $totalLines += 1;
                continue;
            }

            $words = explode(' ', $para);
            $currLen = 0;
            $pLines = 1;

            foreach ($words as $w) {
                $wLen = mb_strlen($w);
                if ($currLen === 0) {
                    $currLen = $wLen;
                    if ($currLen > $effChars) {
                        $extra = (int) ceil($currLen / $effChars) - 1;
                        $pLines += $extra;
                        $currLen = $currLen % max(1, (int) $effChars);
                    }
                } elseif (($currLen + 1 + $wLen) <= $effChars) {
                    $currLen += 1 + $wLen;
                } else {
                    $pLines++;
                    $currLen = $wLen;
                    if ($currLen > $effChars) {
                        $extra = (int) ceil($currLen / $effChars) - 1;
                        $pLines += $extra;
                        $currLen = $currLen % max(1, (int) $effChars);
                    }
                }
            }

            $totalLines += $pLines;
        }

        return max(1, $totalLines);
    }

    private function applyDynamicStartupRowHeights(
        $sheet,
        array $grid,
        int $tableStartRowChunk,
        int $validEndRow,
        int $identityCols,
        int $pageIndex,
        int $PER_PAGE,
        array $colWidths
    ): void {
        $origins = $grid['origins'] ?? [];
        $numChunkRows = $validEndRow - $tableStartRowChunk + 1;
        if ($numChunkRows <= 0) {
            return;
        }

        $dataColStartOffset = $pageIndex * $PER_PAGE;
        
        // UPDATE: Line height dinaikkan dari 15.5 jadi 18 agar pas dengan font size 14
        $lineHeightPt = 18.0;
        $paddingPt = 10.0;
        $baseMinRowHeight = 26.0;

        $minHeights = [];
        for ($r = 1; $r <= $numChunkRows; $r++) {
            $minHeights[$r] = $baseMinRowHeight;
        }

        for ($r = 1; $r <= $numChunkRows; $r++) {
            for ($c = 1; $c <= $identityCols; $c++) {
                if (!isset($origins[$r][$c])) {
                    continue;
                }
                $cell = $origins[$r][$c];
                $rs = max(1, (int) ($cell['rowspan'] ?? 1));
                $cs = min((int) ($cell['colspan'] ?? 1), $identityCols - $c + 1);
                if ($rs === 1) {
                    $wSum = 0.0;
                    for ($cc = $c + 1; $cc <= $c + $cs; $cc++) {
                        $wSum += ($colWidths[$cc] ?? 29.0);
                    }
                    $valStr = (string)($cell['value'] ?? '');
                    $lines = $this->countWrappedLines($valStr, $wSum);
                    $needed = ceil($lines * $lineHeightPt + $paddingPt);
                    if ($needed > $minHeights[$r]) {
                        $minHeights[$r] = $needed;
                    }
                }
            }

            for ($dIdx = 1; $dIdx <= $PER_PAGE; $dIdx++) {
                $gridCol = $identityCols + $dataColStartOffset + $dIdx;
                if (!isset($origins[$r][$gridCol])) {
                    continue;
                }
                $cell = $origins[$r][$gridCol];
                $rs = max(1, (int) ($cell['rowspan'] ?? 1));
                $cs = min((int) ($cell['colspan'] ?? 1), $PER_PAGE - $dIdx + 1);
                if ($rs === 1) {
                    $targetCol = $identityCols + 1 + $dIdx;
                    $wSum = 0.0;
                    for ($cc = $targetCol; $cc < $targetCol + $cs; $cc++) {
                        $wSum += ($colWidths[$cc] ?? 29.0);
                    }
                    $valStr = (string)($cell['value'] ?? '');
                    $lines = $this->countWrappedLines($valStr, $wSum);
                    $needed = ceil($lines * $lineHeightPt + $paddingPt);
                    if ($needed > $minHeights[$r]) {
                        $minHeights[$r] = $needed;
                    }
                }
            }
        }

        for ($r = 1; $r <= $numChunkRows; $r++) {
            for ($c = 1; $c <= $identityCols; $c++) {
                if (!isset($origins[$r][$c])) {
                    continue;
                }
                $cell = $origins[$r][$c];
                $rs = max(1, (int) ($cell['rowspan'] ?? 1));
                $cs = min((int) ($cell['colspan'] ?? 1), $identityCols - $c + 1);
                if ($rs > 1) {
                    $endR = min($numChunkRows, $r + $rs - 1);
                    $actualRs = max(1, $endR - $r + 1);
                    $wSum = 0.0;
                    for ($cc = $c + 1; $cc <= $c + $cs; $cc++) {
                        $wSum += ($colWidths[$cc] ?? 29.0);
                    }
                    $valStr = (string)($cell['value'] ?? '');
                    $lines = $this->countWrappedLines($valStr, $wSum);
                    $neededTotal = ceil($lines * $lineHeightPt + $paddingPt);

                    $currTotal = 0.0;
                    for ($rr = $r; $rr <= $endR; $rr++) {
                        $currTotal += $minHeights[$rr];
                    }
                    if ($neededTotal > $currTotal) {
                        $addPerRow = ceil(($neededTotal - $currTotal) / $actualRs);
                        for ($rr = $r; $rr <= $endR; $rr++) {
                            $minHeights[$rr] += $addPerRow;
                        }
                    }
                }
            }
        }

        $targetTableBudget = 1035.0;
        $rawSum = array_sum($minHeights);

        for ($r = 1; $r <= $numChunkRows; $r++) {
            $sheetRow = $tableStartRowChunk + $r - 1;
            if ($rawSum < $targetTableBudget) {
                $extraPerRow = ($targetTableBudget - $rawSum) / $numChunkRows;
                $finalH = round($minHeights[$r] + $extraPerRow, 1);
            } else {
                $scale = $targetTableBudget / max(1.0, $rawSum);
                $finalH = round(max(20.0, $minHeights[$r] * $scale), 1);
            }
            $sheet->getRowDimension($sheetRow)->setRowHeight($finalH);
        }
    }

    private function extractTableElement(
        string $html,
        string $id,
        string $typeProcess,
        string $namaApprover,
        array $alldata,
        string $process = ''
    ): ?array {
        $doc = new \DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();

        $xpath = new \DOMXPath($doc);
        $nodes = $xpath->query("//table[@id='" . $id . "']");
        $table = $nodes->length > 0 ? $nodes->item(0) : null;
        if (!$table) {
            return null;
        }

        $theads = $table->getElementsByTagName('thead');
        if ($theads->length > 0) {
            $firstThead = $theads->item(0);
            $firstTr = $firstThead->getElementsByTagName('tr')->item(0);
            if ($firstTr) {
                $firstCell = $firstTr->getElementsByTagName('th')->item(0);
                if ($firstCell && $firstCell->hasAttribute('colspan')) {
                    $firstTr->parentNode->removeChild($firstTr);
                }
            }
        }

        if ($typeProcess === 'production') {
            $this->sanitizeProductionDom($doc, $table, $alldata, $process);
        }

        $maxExistingCols = 0;
        $trs = iterator_to_array($table->getElementsByTagName('tr'));
        foreach ($trs as $tr) {
            $cols = 0;
            foreach ($tr->childNodes as $td) {
                if ($td instanceof \DOMElement && in_array(strtolower($td->tagName), ['td','th'])) {
                    $cols += (int) ($td->getAttribute('colspan') ?: 1);
                }
            }
            if ($cols > $maxExistingCols) {
                $maxExistingCols = $cols;
            }
        }

        if (strtolower($typeProcess) === 'startup') {
            $dataColsCount = count($alldata);

            // Deteksi akurat $identityCols langsung dari struktur header <thead> ("Hasil Start Up") atau baris Operator/Note,
            // BUKAN dengan ($maxExistingCols - count($alldata)) yang meleset pada tabel 3-kolom A|B|C!
            $detectedIdentityCols = null;
            foreach ($trs as $trCheck) {
                $sumBefore = 0;
                foreach ($trCheck->childNodes as $chEl) {
                    if (!($chEl instanceof \DOMElement)) continue;
                    $tagL = strtolower($chEl->tagName);
                    if ($tagL !== 'td' && $tagL !== 'th') continue;
                    $txtC = strtolower(trim($chEl->textContent));
                    if (strpos($txtC, 'hasil start up') !== false || strpos($txtC, 'hasil startup') !== false) {
                        if ($sumBefore > 0) {
                            $detectedIdentityCols = $sumBefore;
                            break 2;
                        }
                    }
                    $sumBefore += max(1, (int)($chEl->getAttribute('colspan') ?: 1));
                }
            }
            if ($detectedIdentityCols === null) {
                foreach ($trs as $trCheck) {
                    $fc = $trCheck->getElementsByTagName('td')->item(0);
                    if ($fc) {
                        $tL = strtolower(trim($fc->textContent));
                        if ($tL === 'operator' || strpos($tL, 'note') === 0) {
                            $cs = (int)($fc->getAttribute('colspan') ?: 1);
                            if ($cs >= 2) {
                                $detectedIdentityCols = $cs;
                                break;
                            }
                        }
                    }
                }
            }
            $identityCols = ($detectedIdentityCols !== null) ? $detectedIdentityCols : max(1, $maxExistingCols - $dataColsCount);

            // Deteksi apakah tabel Startup ini menggunakan layout multi-kolom dinamis (Estafet A|B|C atau Sub-Matriks)
            $isAbcStartupDom = ((int)($table->getAttribute('data-cols-per-day') ?: 0) > 1);
            if (!$isAbcStartupDom) {
                foreach ($trs as $trCheck) {
                    $cellTexts = [];
                    foreach ($trCheck->childNodes as $chEl) {
                        if ($chEl instanceof \DOMElement && in_array(strtolower($chEl->tagName), ['td', 'th'], true)) {
                            $cellTexts[] = trim($chEl->textContent);
                        }
                    }
                    for ($k = 0; $k <= count($cellTexts) - 3; $k++) {
                        if ($cellTexts[$k] === 'A' && $cellTexts[$k + 1] === 'B' && $cellTexts[$k + 2] === 'C') {
                            $isAbcStartupDom = true;
                            break 2;
                        }
                    }
                }
            }

            // Pada tabel Startup 3 kolom A|B|C dinamis atau Startup Menurun dengan footer kustom,
            // baris sistem (Operator, Checked, Status Approval, Time, Note #) sudah disusun presisi oleh history_table_dynamic.php — JANGAN dihapus/digeser!
            $isCustomVertFooter = ($table->getAttribute('data-custom-vertical-footer') === '1');
            if (!$isAbcStartupDom && !$isCustomVertFooter) {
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

                $trs = $table->getElementsByTagName('tr');
                $noteTr = null;
                foreach ($trs as $tr) {
                    if (stripos($tr->textContent, 'Note') !== false) {
                        $noteTr = $tr;
                        break;
                    }
                }

                if ($noteTr) {
                    $getVal = function($item, $keys) {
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

                    $PER_PAGE = 7;
                    $totalPages = max(1, (int) ceil($dataColsCount / $PER_PAGE));
                    $targetCols = $totalPages * $PER_PAGE;

                    $opTr = $doc->createElement('tr');
                    $tdOpLbl = $doc->createElement('td', 'Operator');
                    $tdOpLbl->setAttribute('colspan', (string) $identityCols);
                    $opTr->appendChild($tdOpLbl);

                    // 2. Render Operator & Checked by dengan resolusi Nama -> EmpID (resmi .130 + fallback lokal) & empty_pad akhir bulan
                    for ($i = 0; $i < $targetCols; $i++) {
                        if (isset($alldata[$i])) {
                            $isEmptyPad = is_array($alldata[$i]) && (($alldata[$i]['_weekly_slot_type'] ?? '') === 'empty_pad');
                            if ($isEmptyPad) {
                                $tdOpData = $doc->createElement('td', '');
                            } else {
                                $opKeys     = ['empid', 'operator', 'created_by', 'name'];
                                $opEmpId    = $getVal($alldata[$i], $opKeys);
                                $resolvedOp = StartupHistoryConfig::resolveEmpId($opEmpId);
                                $tdOpData   = $doc->createElement('td', htmlspecialchars($resolvedOp !== '' ? $resolvedOp : '-'));
                            }
                        } else {
                            $tdOpData = $doc->createElement('td', '-');
                        }
                        $opTr->appendChild($tdOpData);
                    }
                    $noteTr->parentNode->insertBefore($opTr, $noteTr);

                    $appTr = $doc->createElement('tr');
                    $tdAppLbl = $doc->createElement('td', 'Checked by');
                    $tdAppLbl->setAttribute('colspan', (string) $identityCols);
                    $appTr->appendChild($tdAppLbl);

                    for ($i = 0; $i < $targetCols; $i++) {
                        if (isset($alldata[$i])) {
                            $isEmptyPad = is_array($alldata[$i]) && (($alldata[$i]['_weekly_slot_type'] ?? '') === 'empty_pad');
                            if ($isEmptyPad) {
                                $tdAppData = $doc->createElement('td', '');
                            } else {
                                $stKeys     = ['status', 'status_approval', 'is_approved', 'approval'];
                                $rawStatus  = (string) $getVal($alldata[$i], $stKeys);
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
                                        $appText       = $resolvedClean !== '' ? $resolvedClean : (!empty($cleanStatus) ? trim($cleanStatus) : 'Approved');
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
            }
        } else {
            $identityCols = 4;
        }
        
        return ['table' => $table, 'identityCols' => $identityCols];
    }

    private function sanitizeProductionDom(\DOMDocument $doc, \DOMElement $table, array $alldata, string $process): void
    {
        $tbodies = $table->getElementsByTagName('tbody');
        if ($tbodies->length === 0) {
            return;
        }
        $tbody = $tbodies->item(0);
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
            $emp2 = trim((string) ($rowData['empid2'] ?? ''));
            $name2 = trim((string) ($rowData['name2'] ?? ''));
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
     * Ekstrak teks murni dari sel HTML (<td>/<th>) dengan mengonversi tag <br>
     * dan pemisah blok (</div>, </p>, </li>) menjadi newline (\n) secara presisi
     * serta mempertahankan baris kosong yang disengaja (\n\n) tanpa menumpuk indentasi HTML.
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

        // Runtuhkan spasi/newline indentasi HTML biasa tanpa menyentuh marker <br>
        $collapsed = (string)preg_replace('/[\t\r\n ]+/', ' ', $plain);
        $rawLines = explode($marker, $collapsed);

        // Trim tiap baris dan buang baris kosong di awal/akhir
        $trimmed = array_map(static fn($ln) => trim($ln), $rawLines);
        while (!empty($trimmed) && $trimmed[0] === '') {
            array_shift($trimmed);
        }
        while (!empty($trimmed) && end($trimmed) === '') {
            array_pop($trimmed);
        }

        // Pertahankan maksimal 1 baris kosong berturut-turut (untuk jarak paragraf Note / Keterangan)
        $outLines = [];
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
        $occupied = [];
        $origins = [];
        $currentRow = 1;
        $maxCol = 0;

        foreach ($table->getElementsByTagName('tr') as $tr) {
            $col = 1;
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
                $isHeader = ($tag === 'th') || $inThead;
                
                $origins[$currentRow][$col] = [
                    'value'    => $textContent,
                    'isHeader' => $isHeader,
                    'colspan'  => $colspan,
                    'rowspan'  => $rowspan
                ];
                for ($r = $currentRow; $r < $currentRow + $rowspan; $r++) {
                    for ($c = $col; $c < $col + $colspan; $c++) {
                        $occupied[$r][$c] = true;
                    }
                }
                $maxCol = max($maxCol, $col + $colspan - 1);
                $col += $colspan;
            }
            $currentRow++;
        }

        return [
            'origins'   => $origins,
            'occupied'  => $occupied,
            'totalRows' => $currentRow - 1,
            'totalCols' => $maxCol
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

    private function insertKopSuratHorizontal(
        $sheet,
        int $startRow,
        int $targetDataCols,
        string $namaProduk,
        string $judulProses,
        string $noDok,
        string $machNo,
        string $tglBerlaku,
        string $namaApprover,
        string $revisi,
        string $typeProcess,
        int $identityCols,
        int $PER_PAGE,
        $weeklyInfo = null,
        array $kopData = []
    ) {
        $r1 = $startRow;
        $r2 = $startRow + 1;
        $r3 = $startRow + 2;
        $r4 = $startRow + 3;
        $r5 = $startRow + 4;

        $kopEndColIndex = max(5, $identityCols + 1);
        $lastIdentityLetter = Coordinate::stringFromColumnIndex($kopEndColIndex);
        $kopFontSize = 13.5;

        $ptText = !empty($kopData['company_text'])
            ? (string)$kopData['company_text']
            : ("PT. FOXCONN TECHNOLOGIES INDONESIA\nProduction Engineering Department\nProcess Engineering Section\n" . $namaProduk);
        $sheet->setCellValue("B" . $r1, $ptText);
        $sheet->mergeCells("B" . $r1 . ":" . $lastIdentityLetter . $r4);
        $sheet->getStyle("B" . $r1)->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("B" . $r1)->getFont()->setBold(true)->setSize($kopFontSize);

        $leftBotLines = array_key_exists('left_bottom_lines', $kopData)
            ? (array)$kopData['left_bottom_lines']
            : ["MACHINE No : " . $machNo];
        $leftBotText = implode("\n", $leftBotLines);
        $sheet->setCellValue("B" . $r5, $leftBotText);
        $sheet->mergeCells("B" . $r5 . ":" . $lastIdentityLetter . $r5);
        $sheet->getStyle("B" . $r5)->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("B" . $r5)->getFont()->setBold(true)->setSize(count($leftBotLines) > 1 ? 12 : $kopFontSize);
        $sheet->getStyle("B" . $r1 . ":" . $lastIdentityLetter . $r5)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        if ($typeProcess === 'startup') {
            $totalPages = max(1, (int) ceil($targetDataCols / $PER_PAGE));
            for ($p = 0; $p < $totalPages; $p++) {
                $chunkStartCol = ($kopEndColIndex + 1) + ($p * $PER_PAGE);
                $chunkEndCol = $chunkStartCol + $PER_PAGE - 1;
                $docStartCol = $chunkEndCol - 2;

                $this->drawCenterAndRightKopSurat(
                    $sheet, $r1, $r2, $r3, $r4,
                    $chunkStartCol, $chunkEndCol, $docStartCol,
                    $namaProduk, $judulProses, $noDok, $tglBerlaku,
                    $namaApprover, $revisi, $typeProcess, $weeklyInfo, $r5, $kopData
                );
            }
        } else {
            $chunkStartCol = $kopEndColIndex + 1;
            $chunkEndCol = $identityCols + 1 + $targetDataCols;
            $docStartCol = max($chunkStartCol + 1, $chunkEndCol - 5);
            $this->drawCenterAndRightKopSurat(
                $sheet, $r1, $r2, $r3, $r4,
                $chunkStartCol, $chunkEndCol, $docStartCol,
                $namaProduk, $judulProses, $noDok, $tglBerlaku,
                $namaApprover, $revisi, $typeProcess, $weeklyInfo, $r5, $kopData
            );
        }

        $rightExtraCnt = count($kopData['right_extra_fields'] ?? []);
        for ($r = $r1; $r <= $r4; $r++) {
            $hRow = ($r === $r3 && $rightExtraCnt > 0) ? max(22, ($rightExtraCnt + 1) * 18) : 22;
            $sheet->getRowDimension($r)->setRowHeight($hRow);
        }
        $r5MaxLines = max(count($leftBotLines), count($kopData['center_bottom_lines'] ?? []), 1);
        $sheet->getRowDimension($r5)->setRowHeight(max(56, $r5MaxLines * 22 + 12));
    }

    private function drawCenterAndRightKopSurat(
        $sheet, $r1, $r2, $r3, $r4,
        $chunkStartCol, $chunkEndCol, $docStartCol,
        $namaProduk, $judulProses, $noDok, $tglBerlaku,
        $namaApprover, $revisi, $typeProcess,
        $weeklyInfo = null, $r5 = null, array $kopData = []
    ) {
        $docStartLetter = Coordinate::stringFromColumnIndex($docStartCol);
        $docEndLetter   = Coordinate::stringFromColumnIndex($chunkEndCol);

        $docNoClean = $noDok;
        $revisiClean = ($revisi !== '' && $revisi !== null) ? str_pad((string)$revisi, 2, '0', STR_PAD_LEFT) : '00';
        $docParts = explode('-', trim((string)$noDok));
        if (count($docParts) >= 4 && ctype_digit(end($docParts))) {
            $revSuffix = array_pop($docParts);
            $docNoClean = implode('-', $docParts);
            if ($revisi === '' || $revisi === null) {
                $revisiClean = str_pad($revSuffix, 2, '0', STR_PAD_LEFT);
            }
        }

        $lastKopRow = ($r5 !== null) ? $r5 : ($r4 + 1);

        $titleVal   = !empty($kopData['title']) ? (string)$kopData['title'] : $judulProses;
        $subVal     = array_key_exists('subtitle', $kopData) ? (string)$kopData['subtitle'] : ('(' . $namaProduk . ')');
        $centerText = ($subVal !== '') ? ($titleVal . "\n" . $subVal) : $titleVal;
        $centerBotLines = (array)($kopData['center_bottom_lines'] ?? []);
        $rightExtras    = (array)($kopData['right_extra_fields'] ?? []);

        $r3LblText = "Berlaku";
        $r3ValText = ": " . $tglBerlaku;
        foreach ($rightExtras as $reItem) {
            $r3LblText .= "\n" . (string)($reItem['label'] ?? 'Info');
            $r3ValText .= "\n: " . (string)($reItem['value'] ?? '-');
        }

        if ($typeProcess === 'startup') {
            $spanCols          = $chunkEndCol - $docStartCol + 1;
            $labelCols         = ($spanCols >= 4) ? (int) floor($spanCols / 2) : 1;
            $docLabelEndLetter = Coordinate::stringFromColumnIndex($docStartCol + $labelCols - 1);
            $docMidLetter      = Coordinate::stringFromColumnIndex($docStartCol + $labelCols);

            $sheet->setCellValue($docStartLetter . $r1, "Doc No.");
            if ($labelCols > 1) {
                $sheet->mergeCells($docStartLetter . $r1 . ":" . $docLabelEndLetter . $r1);
            }
            $sheet->setCellValue($docMidLetter . $r1, ": " . $docNoClean);
            $sheet->mergeCells($docMidLetter . $r1 . ":" . $docEndLetter . $r1);

            $sheet->setCellValue($docStartLetter . $r2, "Revisi");
            if ($labelCols > 1) {
                $sheet->mergeCells($docStartLetter . $r2 . ":" . $docLabelEndLetter . $r2);
            }
            $sheet->setCellValue($docMidLetter . $r2, ": " . $revisiClean);
            $sheet->mergeCells($docMidLetter . $r2 . ":" . $docEndLetter . $r2);

            $sheet->setCellValue($docStartLetter . $r3, $r3LblText);
            if ($labelCols > 1) {
                $sheet->mergeCells($docStartLetter . $r3 . ":" . $docLabelEndLetter . $r3);
            }
            $sheet->setCellValue($docMidLetter . $r3, $r3ValText);
            $sheet->mergeCells($docMidLetter . $r3 . ":" . $docEndLetter . $r3);
            if (!empty($rightExtras)) {
                $sheet->getStyle($docStartLetter . $r3 . ":" . $docEndLetter . $r3)->getAlignment()->setWrapText(true);
            }

            $sheet->setCellValue($docStartLetter . $r4, "QC");
            if ($labelCols > 1) {
                $sheet->mergeCells($docStartLetter . $r4 . ":" . $docLabelEndLetter . $r4);
            }
            $sheet->setCellValue($docMidLetter . $r4, "Production");
            $sheet->mergeCells($docMidLetter . $r4 . ":" . $docEndLetter . $r4);
            $sheet->getStyle($docStartLetter . $r4 . ":" . $docEndLetter . $r4)
                ->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getStyle($docStartLetter . $r4 . ":" . $docEndLetter . $r4)
                ->getFont()
                ->setBold(true);

            $qcBox = "";
            if (!empty($weeklyInfo['status_qc']) && in_array(strtolower((string) $weeklyInfo['status_qc']), ['approve', 'approved'])) {
                $approverQc = !empty($weeklyInfo['approver_qc']) ? $weeklyInfo['approver_qc'] : 'Approved';
                $dateQc = !empty($weeklyInfo['date_qc']) ? date('d-m-Y', strtotime($weeklyInfo['date_qc'])) : '';
                $qcBox = "Approved by:\n" . $approverQc . "\n(QC)\n" . $dateQc;
            }

            $prodBox = "";
            if (!empty($weeklyInfo['status_production']) && in_array(strtolower((string) $weeklyInfo['status_production']), ['approve', 'approved'])) {
                $approverProd = !empty($weeklyInfo['approver_production']) ? $weeklyInfo['approver_production'] : 'Approved';
                $dateProd = !empty($weeklyInfo['date_production']) ? date('d-m-Y', strtotime($weeklyInfo['date_production'])) : '';
                $prodBox = "Approved by:\n" . $approverProd . "\n(Prod)\n" . $dateProd;
            }

            $sheet->setCellValue($docStartLetter . $lastKopRow, $qcBox);
            if ($labelCols > 1) {
                $sheet->mergeCells($docStartLetter . $lastKopRow . ":" . $docLabelEndLetter . $lastKopRow);
            }
            $sheet->setCellValue($docMidLetter . $lastKopRow, $prodBox);
            $sheet->mergeCells($docMidLetter . $lastKopRow . ":" . $docEndLetter . $lastKopRow);
            $sheet->getStyle($docStartLetter . $lastKopRow . ":" . $docEndLetter . $lastKopRow)
                ->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER)
                ->setWrapText(true);
            $sheet->getStyle($docStartLetter . $lastKopRow . ":" . $docEndLetter . $lastKopRow)
                ->getFont()
                ->setBold(true)
                ->setSize(10);

            $sheet->getStyle($docStartLetter . $r1 . ":" . $docEndLetter . $r3)
                ->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                ->setVertical(Alignment::VERTICAL_CENTER);

            $midEndLetter = Coordinate::stringFromColumnIndex(max($chunkStartCol, $docStartCol - 1));
            $centerStartLetter = Coordinate::stringFromColumnIndex($chunkStartCol);

            $sheet->setCellValue($centerStartLetter . $r1, $centerText);
            $sheet->mergeCells($centerStartLetter . $r1 . ":" . $midEndLetter . $r4);
            $sheet->getStyle($centerStartLetter . $r1)
                ->getAlignment()
                ->setWrapText(true)
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getStyle($centerStartLetter . $r1)->getFont()->setBold(true)->setSize(18)->setUnderline(true);
            $sheet->mergeCells($centerStartLetter . $lastKopRow . ":" . $midEndLetter . $lastKopRow);
            if (!empty($centerBotLines)) {
                $sheet->setCellValue($centerStartLetter . $lastKopRow, implode("\n", $centerBotLines));
                $sheet->getStyle($centerStartLetter . $lastKopRow)
                    ->getAlignment()
                    ->setWrapText(true)
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getStyle($centerStartLetter . $lastKopRow)->getFont()->setBold(true)->setSize(13);
            }

            $sheet->getStyle($centerStartLetter . $r1 . ":" . $docEndLetter . $lastKopRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            $sheet->getStyle($docStartLetter . $r1 . ":" . $docEndLetter . $r4)->getFont()->setBold(true)->setSize(12);
        } else {
            $spanCols = $chunkEndCol - $docStartCol + 1;
            $labelCols = ($spanCols >= 4) ? 2 : 1;
            $docLabelEndLetter = Coordinate::stringFromColumnIndex($docStartCol + $labelCols - 1);
            $docMidLetter      = Coordinate::stringFromColumnIndex($docStartCol + $labelCols);

            $sheet->setCellValue($docStartLetter . $r1, "No. Dok / No."); 
            if ($labelCols > 1) {
                $sheet->mergeCells($docStartLetter . $r1 . ":" . $docLabelEndLetter . $r1);
            }
            $sheet->setCellValue($docMidLetter . $r1, ": " . $docNoClean);
            $sheet->mergeCells($docMidLetter . $r1 . ":" . $docEndLetter . $r1);

            $sheet->setCellValue($docStartLetter . $r2, "Revisi");       
            if ($labelCols > 1) {
                $sheet->mergeCells($docStartLetter . $r2 . ":" . $docLabelEndLetter . $r2);
            }
            $sheet->setCellValue($docMidLetter . $r2, ": " . $revisiClean);
            $sheet->mergeCells($docMidLetter . $r2 . ":" . $docEndLetter . $r2);

            $sheet->setCellValue($docStartLetter . $r3, $r3LblText);      
            if ($labelCols > 1) {
                $sheet->mergeCells($docStartLetter . $r3 . ":" . $docLabelEndLetter . $r3);
            }
            $sheet->setCellValue($docMidLetter . $r3, $r3ValText);
            $sheet->mergeCells($docMidLetter . $r3 . ":" . $docEndLetter . $r3);
            if (!empty($rightExtras)) {
                $sheet->getStyle($docStartLetter . $r3 . ":" . $docEndLetter . $r3)->getAlignment()->setWrapText(true);
            }

            $sheet->setCellValue($docStartLetter . $r4, "Checked");
            $sheet->mergeCells($docStartLetter . $r4 . ":" . $docEndLetter . $r4);
            $sheet->getStyle($docStartLetter . $r4)
                ->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getStyle($docStartLetter . $r4)
                ->getFont()
                ->setBold(true);

            $ttdText = $namaApprover !== '' ? "Approved by:\n" . $namaApprover : "";
            $sheet->setCellValue($docStartLetter . $lastKopRow, $ttdText);
            $sheet->mergeCells($docStartLetter . $lastKopRow . ":" . $docEndLetter . $lastKopRow);
            $sheet->getStyle($docStartLetter . $lastKopRow)
                ->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER)
                ->setWrapText(true);
            $sheet->getStyle($docStartLetter . $lastKopRow)
                ->getFont()
                ->setBold(true)
                ->setSize(10);

            $sheet->getStyle($docStartLetter . $r1 . ":" . $docEndLetter . $r3)
                ->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                ->setVertical(Alignment::VERTICAL_CENTER);

            $midEndLetter = Coordinate::stringFromColumnIndex(max($chunkStartCol, $docStartCol - 1));
            $centerStartLetter = Coordinate::stringFromColumnIndex($chunkStartCol);

            $sheet->setCellValue($centerStartLetter . $r1, $centerText);
            $sheet->mergeCells($centerStartLetter . $r1 . ":" . $midEndLetter . $r4);
            $sheet->getStyle($centerStartLetter . $r1)
                ->getAlignment()
                ->setWrapText(true)
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getStyle($centerStartLetter . $r1)->getFont()->setBold(true)->setSize(18)->setUnderline(true);
            $sheet->mergeCells($centerStartLetter . $lastKopRow . ":" . $midEndLetter . $lastKopRow);
            if (!empty($centerBotLines)) {
                $sheet->setCellValue($centerStartLetter . $lastKopRow, implode("\n", $centerBotLines));
                $sheet->getStyle($centerStartLetter . $lastKopRow)
                    ->getAlignment()
                    ->setWrapText(true)
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getStyle($centerStartLetter . $lastKopRow)->getFont()->setBold(true)->setSize(13);
            }

            $sheet->getStyle($centerStartLetter . $r1 . ":" . $docEndLetter . $lastKopRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            $sheet->getStyle($docStartLetter . $r1 . ":" . $docEndLetter . $r4)->getFont()->setBold(true)->setSize(12);
        }
    }

    private function writeBlockFromGrid(
        array $grid, $sheet, int $startRow, int $maxGridCols, int $targetDataCols,
        int $identityCols, int $dataColsCount, int $PER_PAGE, int $totalPages
    ) {
        $occupied = $grid['occupied'] ?? [];
        $origins = $grid['origins'] ?? [];
        $maxRow = $grid['totalRows'];
        $targetGridCols = $identityCols + $targetDataCols;

        for ($r = 1; $r <= $maxRow; $r++) {
            $targetRow = $startRow + $r - 1;
            if (isset($origins[$r])) {
                foreach ($origins[$r] as $c => $cell) {
                    if ($c > $maxGridCols) continue;

                    $targetCol = $c + 1; 
                    $cellLetter = Coordinate::stringFromColumnIndex($targetCol);
                    $coord = $cellLetter . $targetRow;
                    
                    $cleanVal = (string)($cell['value'] ?? '');
                    $lowerVal = strtolower(trim($cleanVal));
                    if ($lowerVal === 'ok') {
                        $cleanVal = '✓';
                    } elseif ($lowerVal === 'ng') {
                        $cleanVal = '✗';
                    }
                    $sheet->setCellValue($coord, $cleanVal);
                    
                    $colspan = $cell['colspan'] ?? 1; 
                    $rowspan = $cell['rowspan'] ?? 1;
                    $isHeaderCell = !empty($cell['isHeader']);

                    if ($colspan > 1 && $dataColsCount > 0 && ($c + $colspan - 1) === ($identityCols + $dataColsCount)) {
                        for ($p = 0; $p < $totalPages; $p++) {
                            $chunkStartCol = ($identityCols + 2) + ($p * $PER_PAGE);
                            $chunkEndCol = $chunkStartCol + $PER_PAGE - 1; 
                            $chunkStartLetter = Coordinate::stringFromColumnIndex($chunkStartCol);
                            $chunkEndLetter = Coordinate::stringFromColumnIndex($chunkEndCol);
                            $chunkCoord = $chunkStartLetter . $targetRow;
                            
                            $sheet->setCellValue($chunkCoord, $cleanVal);
                            $sheet->mergeCells($chunkCoord . ":" . $chunkEndLetter . ($targetRow + $rowspan - 1));
                            
                            $style = $sheet->getStyle($chunkCoord);
                            $style->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setWrapText(true);
                            if ($isHeaderCell) {
                                $style->getFont()->setBold(true);
                                $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF2F2F2');
                            }
                            
                            for ($rr = $r; $rr < $r + $rowspan; $rr++) {
                                for ($cc = ($identityCols + 1) + ($p * $PER_PAGE); $cc < ($identityCols + 1) + (($p + 1) * $PER_PAGE); $cc++) {
                                    $occupied[$rr][$cc] = true;
                                }
                            }
                        }
                        continue; 
                    }

                    $actualColspan = min($colspan, $targetGridCols - $c + 1);
                    if ($actualColspan > 1 || $rowspan > 1) {
                        $endColLetter = Coordinate::stringFromColumnIndex($targetCol + $actualColspan - 1);
                        $endRow = $targetRow + $rowspan - 1;
                        $sheet->mergeCells($coord . ":" . $endColLetter . $endRow);
                    }
                    
                    $style = $sheet->getStyle($coord);
                    $style->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setWrapText(true);
                    if ($isHeaderCell) {
                        $style->getFont()->setBold(true);
                        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF2F2F2');
                    }
                }
            }

            for ($c = 1; $c <= $targetGridCols; $c++) {
                if (empty($occupied[$r][$c])) {
                    $targetCol = $c + 1; 
                    $cellLetter = Coordinate::stringFromColumnIndex($targetCol);
                    $coord = $cellLetter . $targetRow;
                    
                    $isHeaderRow = false;
                    if (isset($origins[$r])) {
                        foreach ($origins[$r] as $origin) {
                            if ($origin['isHeader']) {
                                $isHeaderRow = true;
                                break;
                            }
                        }
                    }

                    if ($isHeaderRow) {
                        $sheet->getStyle($coord)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF2F2F2');
                        $sheet->setCellValue($coord, ''); 
                    } else {
                        $sheet->setCellValue($coord, '-');
                    }
                    $sheet->getStyle($coord)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }
            }
        }
    }

    private function insertKopSuratVertical(
        $sheet, $startRow, $namaProduk, $judulProses,
        $noDok, $machNo, $tglBerlaku, $namaApprover,
        $revisi, $typeProcess, $identityCols, $PER_PAGE,
        $weeklyInfo = null, array $kopData = []
    ) {
        $r1 = $startRow; 
        $r2 = $startRow + 1; 
        $r3 = $startRow + 2; 
        $r4 = $startRow + 3;
        $r5 = $startRow + 4;

        $kopEndColIndex = max(5, $identityCols + 1);
        $lastIdentityLetter = Coordinate::stringFromColumnIndex($kopEndColIndex);
        $kopFontSize = 13.5;

        $ptText = !empty($kopData['company_text'])
            ? (string)$kopData['company_text']
            : ("PT. FOXCONN TECHNOLOGIES INDONESIA\nProduction Engineering Department\nProcess Engineering Section\n" . $namaProduk);
        $sheet->setCellValue("B" . $r1, $ptText);
        $sheet->mergeCells("B" . $r1 . ":" . $lastIdentityLetter . $r4);
        $sheet->getStyle("B" . $r1)->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("B" . $r1)->getFont()->setBold(true)->setSize($kopFontSize);
        
        $leftBotLines = array_key_exists('left_bottom_lines', $kopData)
            ? (array)$kopData['left_bottom_lines']
            : ["MACHINE No : " . $machNo];
        $sheet->setCellValue("B" . $r5, implode("\n", $leftBotLines));
        $sheet->mergeCells("B" . $r5 . ":" . $lastIdentityLetter . $r5);
        $sheet->getStyle("B" . $r5)->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("B" . $r5)->getFont()->setBold(true)->setSize(count($leftBotLines) > 1 ? 12 : $kopFontSize);
        $sheet->getStyle("B" . $r1 . ":" . $lastIdentityLetter . $r5)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        
        $chunkStartCol = $kopEndColIndex + 1;
        $chunkEndCol = ($identityCols + 1) + $PER_PAGE; 
        // Kop kanan memakan 2 kolom hari terakhir (atau 6 sub-kolom jika mode 21 sub-kolom A-B-C)
        $docStartCol = ($PER_PAGE >= 21) ? ($chunkEndCol - 5) : ($chunkEndCol - 1); 

        $this->drawCenterAndRightKopSurat(
            $sheet, $r1, $r2, $r3, $r4,
            $chunkStartCol, $chunkEndCol, $docStartCol,
            $namaProduk, $judulProses, $noDok, $tglBerlaku,
            $namaApprover, $revisi, $typeProcess, $weeklyInfo, $r5, $kopData
        );

        $rightExtraCnt = count($kopData['right_extra_fields'] ?? []);
        for ($r = $r1; $r <= $r4; $r++) {
            $hRow = ($r === $r3 && $rightExtraCnt > 0) ? max(22, ($rightExtraCnt + 1) * 18) : 22;
            $sheet->getRowDimension($r)->setRowHeight($hRow);
        }
        $r5MaxLines = max(count($leftBotLines), count($kopData['center_bottom_lines'] ?? []), 1);
        $sheet->getRowDimension($r5)->setRowHeight(max(56, $r5MaxLines * 22 + 12)); 
    }

    private function writeBlockVerticalChunk(
        array $grid, $sheet, int $startRow,
        int $identityCols, int $pageIndex, int $PER_PAGE
    ) {
        $origins = $grid['origins'] ?? [];
        $maxRow = $grid['totalRows'];
        $dataColStartOffset = ($pageIndex * $PER_PAGE);

        for ($r = 1; $r <= $maxRow; $r++) {
            $targetRow = $startRow + $r - 1;
            
            for ($c = 1; $c <= $identityCols; $c++) {
                if (isset($origins[$r][$c])) {
                    $cell = $origins[$r][$c];
                    $targetCol = $c + 1; 
                    $coord = Coordinate::stringFromColumnIndex($targetCol) . $targetRow;
                    
                    $cellVal = (string)($cell['value'] ?? '');
                    $sheet->setCellValue($coord, $cellVal);
                    
                    $colspan = min($cell['colspan'] ?? 1, $identityCols - $c + 1);
                    $rowspan = $cell['rowspan'] ?? 1;
                    
                    if ($colspan > 1 || $rowspan > 1) {
                        $endColLetter = Coordinate::stringFromColumnIndex($targetCol + $colspan - 1);
                        $sheet->mergeCells($coord . ":" . $endColLetter . ($targetRow + $rowspan - 1));
                    }
                    
                    $isHdrCell = !empty($cell['isHeader']);
                    $isMultilineIdentity = (!$isHdrCell && $c >= 2 && strpos($cellVal, "\n") !== false);
                    $hAlign = $isMultilineIdentity ? Alignment::HORIZONTAL_LEFT : Alignment::HORIZONTAL_CENTER;
                    $style = $sheet->getStyle($coord);
                    $style->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setHorizontal($hAlign)->setWrapText(true);
                    if ($isMultilineIdentity) {
                        $style->getAlignment()->setIndent(1);
                    }
                    if ($isHdrCell) {
                        $style->getFont()->setBold(true);
                        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF2F2F2');
                    }
                }
            }
            
            $massiveHeaderCell = null;
            if (isset($origins[$r][$identityCols + 1])) {
                $checkCell = $origins[$r][$identityCols + 1];
                $checkTxt  = trim(strip_tags((string)($checkCell['value'] ?? '')));
                $isDateLike = (bool)preg_match('/\b\d{1,2}[\/\-]\d{1,2}[\/\-]\d{2,4}\b/', $checkTxt);
                $isSpanBannerText = (
                    stripos($checkTxt, 'Hasil Start Up') !== false ||
                    stripos($checkTxt, 'Hasil Startup') !== false ||
                    stripos($checkTxt, 'Start Up Check') !== false ||
                    stripos($checkTxt, 'Hasil Check') !== false ||
                    stripos($checkTxt, 'Check Result') !== false
                );
                $dataRowOriginCount = 0;
                if (isset($origins[$r])) {
                    foreach ($origins[$r] as $colK => $cellObj) {
                        if ($colK > $identityCols) {
                            $dataRowOriginCount++;
                        }
                    }
                }
                $totalDataGridCols = max(1, (int)($grid['totalCols'] ?? 0) - $identityCols);
                $isSingleFullDataSpan = (
                    $r === 1 &&
                    $dataRowOriginCount === 1 &&
                    ($checkCell['colspan'] ?? 1) >= max(2, $totalDataGridCols)
                );
                if (($checkCell['isHeader'] ?? false) && !$isDateLike && ($isSpanBannerText || $isSingleFullDataSpan)) {
                    $massiveHeaderCell = $checkCell;
                }
            }
            
            $dataIndex = 1;
            while ($dataIndex <= $PER_PAGE) {
                $gridColIndex = $identityCols + $dataColStartOffset + $dataIndex;
                $targetCol = $identityCols + 1 + $dataIndex;
                $coord = Coordinate::stringFromColumnIndex($targetCol) . $targetRow;
                
                if ($dataIndex == 1 && $massiveHeaderCell !== null) {
                    $cell = $massiveHeaderCell;
                    $sheet->setCellValue($coord, html_entity_decode(strip_tags($cell['value'] ?? '')));
                    
                    $endColLetter = Coordinate::stringFromColumnIndex($targetCol + $PER_PAGE - 1);
                    $rowspan = $cell['rowspan'] ?? 1;
                    if ($PER_PAGE > 1 || $rowspan > 1) {
                        $sheet->mergeCells($coord . ":" . $endColLetter . ($targetRow + $rowspan - 1));
                    }
                    
                    $style = $sheet->getStyle($coord);
                    $style->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setWrapText(true);
                    if (isset($cell['isHeader']) && $cell['isHeader']) {
                        $style->getFont()->setBold(true);
                        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF2F2F2');
                    }
                    
                    $dataIndex += $PER_PAGE;
                    continue;
                }
                
                if (isset($origins[$r][$gridColIndex])) {
                    $cell = $origins[$r][$gridColIndex];
                    
                    $cleanVal = (string)($cell['value'] ?? '');
                    $lowerVal = strtolower(trim($cleanVal));
                    if ($lowerVal === 'ok') {
                        $cleanVal = '✓';
                    } elseif ($lowerVal === 'ng') {
                        $cleanVal = '✗';
                    }
                    $sheet->setCellValue($coord, $cleanVal);
                    
                    $colspan = $cell['colspan'] ?? 1;
                    $rowspan = $cell['rowspan'] ?? 1;
                    $actualColspan = min($colspan, $PER_PAGE - $dataIndex + 1);
                    
                    if ($actualColspan > 1 || $rowspan > 1) {
                        $endColLetter = Coordinate::stringFromColumnIndex($targetCol + $actualColspan - 1);
                        $sheet->mergeCells($coord . ":" . $endColLetter . ($targetRow + $rowspan - 1));
                    }
                    
                    $style = $sheet->getStyle($coord);
                    $style->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setWrapText(true);
                    
                    if (isset($cell['isHeader']) && $cell['isHeader']) {
                        $style->getFont()->setBold(true);
                        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF2F2F2');
                    }
                    
                    $dataIndex += $actualColspan;
                } else {
                    if (empty($grid['occupied'][$r][$gridColIndex])) {
                        $tplFirst = $origins[$r][$identityCols + 1] ?? null;
                        $tplVal   = trim(strip_tags((string)($tplFirst['value'] ?? '')));
                        $tplSpan  = (int)($tplFirst['colspan'] ?? 1);

                        if ($PER_PAGE >= 21 && $tplSpan === 3 && (($dataIndex - 1) % 3 === 0) && ($dataIndex + 2 <= $PER_PAGE)) {
                            $isHdrPad = !empty($tplFirst['isHeader']);
                            $sheet->setCellValue($coord, $isHdrPad ? '' : '-');
                            $endPadLetter = Coordinate::stringFromColumnIndex($targetCol + 2);
                            $sheet->mergeCells($coord . ":" . $endPadLetter . $targetRow);
                            $stylePad = $sheet->getStyle($coord);
                            $stylePad->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setHorizontal(Alignment::HORIZONTAL_CENTER);
                            if ($isHdrPad) {
                                $stylePad->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF2F2F2');
                            }
                            $dataIndex += 3;
                            continue;
                        } elseif ($PER_PAGE >= 21 && $tplVal === 'A') {
                            $abcMap = [0 => 'A', 1 => 'B', 2 => 'C'];
                            $abcChar = $abcMap[($dataIndex - 1) % 3] ?? '-';
                            $sheet->setCellValue($coord, $abcChar);
                            $styleAbc = $sheet->getStyle($coord);
                            $styleAbc->getFont()->setBold(true);
                            $styleAbc->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF2F2F2');
                            $styleAbc->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setHorizontal(Alignment::HORIZONTAL_CENTER);
                            $dataIndex++;
                            continue;
                        }

                        $sheet->setCellValue($coord, '-');
                        $styleDefPad = $sheet->getStyle($coord);
                        $styleDefPad->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setHorizontal(Alignment::HORIZONTAL_CENTER);
                        if (!empty($tplFirst['isHeader'])) {
                            $styleDefPad->getFont()->setBold(true);
                            $styleDefPad->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF2F2F2');
                        }
                    }
                    $dataIndex++;
                }
            }
        }
    }

    /**
     * Helper lebar kolom otomatis untuk kolom sistem & item pada template bulanan (semua format Landscape A4).
     */
    private function getMonthlyColWidth(string $colKey, bool $isShiftMode = false, bool $wideLandscape = false): float
    {
        if ($wideLandscape) {
            switch ($colKey) {
                case 'no':          return 6.0;
                case 'date':        return 7.5;
                case 'day':         return 8.5;
                case 'shift':       return 6.5;
                case 'shift_group': return 12.0;
                case 'machno':      return 13.0;
                case 'model':       return 16.0;
                case 'lotno':       return 15.0;
                case 'operator':    return 15.5;
                case 'checked':     return 14.5;
                case 'status':      return 14.0;
                case 'time':        return 9.5;
                case 'note':        return 18.0;
                default:            return 9.0;
            }
        }

        switch ($colKey) {
            case 'no':          return 5.0;
            case 'date':        return 6.0;
            case 'day':         return 7.0;
            case 'shift':       return 5.5;
            case 'shift_group': return 10.5;
            case 'machno':      return 11.0;
            case 'model':       return 14.0;
            case 'lotno':       return 13.5;
            case 'operator':    return $isShiftMode ? 12.5 : 11.5;
            case 'checked':     return $isShiftMode ? 11.5 : 10.5;
            case 'status':      return 12.0;
            case 'time':        return 8.5;
            case 'note':        return 15.0;
            default:            return $isShiftMode ? 6.8 : 6.5;
        }
    }

    /**
     * Helper Kop Surat Resmi (PT. FOXCONN / Judul / Doc No + QC | Production) untuk template bulanan Landscape A4.
     * Pembagian lebar blok Kiri / Tengah / Kanan dihitung berdasarkan LEBAR AKTUAL KOLOM agar teks PT. FOXCONN tidak pernah terpotong.
     */
    private function drawMonthlyKopSurat(
        $sheet,
        int $startRow,
        int $lastColIdx,
        array $context,
        array $colWidths = []
    ): void {
        $namaProduk  = (string)($context['namaProduk'] ?? '');
        $judulProses = (string)($context['judulProses'] ?? '');
        $noDok       = (string)($context['noDok'] ?? '-');
        $machNo      = (string)($context['machNo'] ?? 'ALL MACHINES');
        $tglBerlaku  = (string)($context['tglBerlaku'] ?? '-');
        $revisi      = (string)($context['revisi'] ?? '00');
        $weeklyInfo  = $context['weeklyInfo'] ?? null;

        $r1 = $startRow;
        $r2 = $startRow + 1;
        $r3 = $startRow + 2;
        $r4 = $startRow + 3;
        $r5 = $startRow + 4;

        // Hitung total lebar aktual kolom B..lastColIdx
        $totalWidth = 0.0;
        for ($c = 2; $c <= $lastColIdx; $c++) {
            $totalWidth += (float)($colWidths[$c] ?? 8.0);
        }

        // Tentukan batas blok Kiri (minimal ~50 char agar "PT. FOXCONN TECHNOLOGIES INDONESIA" muat 1 baris utuh, maks 36% total lebar)
        $targetLeftW  = min(max(50.0, $totalWidth * 0.25), $totalWidth * 0.36);
        $leftStartIdx = 2;
        $leftEndIdx   = $leftStartIdx;
        $accLeft      = 0.0;
        for ($c = $leftStartIdx; $c <= $lastColIdx - 4; $c++) {
            $accLeft += (float)($colWidths[$c] ?? 8.0);
            $leftEndIdx = $c;
            if ($accLeft >= $targetLeftW) {
                break;
            }
        }

        // Tentukan batas blok Kanan (minimal ~40 char agar "Doc No. / Berlaku / QC | Production" muat lega, maks 30% total lebar)
        $targetRightW  = min(max(40.0, $totalWidth * 0.22), $totalWidth * 0.30);
        $rightStartIdx = $lastColIdx;
        $accRight      = 0.0;
        for ($c = $lastColIdx; $c >= $leftEndIdx + 2; $c--) {
            $accRight += (float)($colWidths[$c] ?? 8.0);
            $rightStartIdx = $c;
            if ($accRight >= $targetRightW && ($lastColIdx - $rightStartIdx + 1) >= 2) {
                break;
            }
        }

        // Pastikan blok Tengah punya minimal 1 kolom
        if ($rightStartIdx <= $leftEndIdx + 1) {
            $leftEndIdx    = max(2, (int)floor(($lastColIdx + 2) / 3));
            $rightStartIdx = min($lastColIdx - 1, (int)ceil((2 * $lastColIdx + 2) / 3));
        }

        $midStartIdx   = $leftEndIdx + 1;
        $midEndIdx     = max($midStartIdx, $rightStartIdx - 1);

        $leftEndLet    = Coordinate::stringFromColumnIndex($leftEndIdx);
        $midStartLet   = Coordinate::stringFromColumnIndex($midStartIdx);
        $midEndLet     = Coordinate::stringFromColumnIndex($midEndIdx);
        $rightStartLet = Coordinate::stringFromColumnIndex($rightStartIdx);
        $lastColLet    = Coordinate::stringFromColumnIndex($lastColIdx);

        $kopFont = 10.5;
        $titleSz = 16;

        $monthlyHistCfg = StartupHistoryConfig::resolve($context['activeRevRow'] ?? null, 'startup');
        $kopData        = StartupHistoryConfig::resolveKopData($monthlyHistCfg, $context);
        $leftBotLines   = (array)($kopData['left_bottom_lines'] ?? ["MACHINE No : " . $machNo]);
        $centerBotLines = (array)($kopData['center_bottom_lines'] ?? []);
        $rightExtras    = (array)($kopData['right_extra_fields'] ?? []);

        // Blok Kiri Baris 1-4: SATU sel tergabung rapi untuk Perusahaan + Dept + Section (+ Device jika standar)
        $ptText = (string)($kopData['company_text'] ?? ("PT. FOXCONN TECHNOLOGIES INDONESIA\nProduction Engineering Department\nProcess Engineering Section\n" . $namaProduk));
        $sheet->setCellValue("B{$r1}", $ptText);
        $sheet->mergeCells("B{$r1}:{$leftEndLet}{$r4}");
        $sheet->getStyle("B{$r1}")->getFont()->setBold(true)->setSize($kopFont);
        $sheet->getStyle("B{$r1}")->getAlignment()
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setHorizontal(Alignment::HORIZONTAL_LEFT)
            ->setWrapText(true)
            ->setIndent(1);

        // Blok Kiri Baris 5: Field Kiri Bawah (Default: Machine No)
        $sheet->setCellValue("B{$r5}", implode("\n", $leftBotLines));
        if ($leftEndIdx > 2) {
            $sheet->mergeCells("B{$r5}:{$leftEndLet}{$r5}");
        }
        $sheet->getStyle("B{$r5}")->getFont()->setBold(true)->setSize(count($leftBotLines) > 1 ? 9.5 : $kopFont);
        $sheet->getStyle("B{$r5}")->getAlignment()
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setHorizontal(Alignment::HORIZONTAL_LEFT)
            ->setWrapText(count($leftBotLines) > 1)
            ->setShrinkToFit(count($leftBotLines) <= 1)
            ->setIndent(1);

        // Blok Tengah: Judul Check Sheet (+ opsional field tengah bawah di baris 5)
        $titleVal   = !empty($kopData['title']) ? (string)$kopData['title'] : $judulProses;
        $subVal     = array_key_exists('subtitle', $kopData) ? (string)$kopData['subtitle'] : ('(' . $namaProduk . ')');
        $centerMain = ($subVal !== '') ? ($titleVal . "\n" . $subVal) : $titleVal;

        $sheet->setCellValue("{$midStartLet}{$r1}", $centerMain);
        if (!empty($centerBotLines)) {
            $sheet->mergeCells("{$midStartLet}{$r1}:{$midEndLet}{$r4}");
            $sheet->setCellValue("{$midStartLet}{$r5}", implode("\n", $centerBotLines));
            $sheet->mergeCells("{$midStartLet}{$r5}:{$midEndLet}{$r5}");
            $sheet->getStyle("{$midStartLet}{$r5}")->getFont()->setBold(true)->setSize(9.5);
            $sheet->getStyle("{$midStartLet}{$r5}")->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER)
                ->setWrapText(true);
        } else {
            $sheet->mergeCells("{$midStartLet}{$r1}:{$midEndLet}{$r5}");
        }
        $sheet->getStyle("{$midStartLet}{$r1}")->getFont()->setBold(true)->setSize($titleSz)->setUnderline(true);
        $sheet->getStyle("{$midStartLet}{$r1}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setWrapText(true);

        // Blok Kanan: Doc No / Revisi / Berlaku / QC | Production
        // Hanya hapus segmen revisi ke-4 bila format 4 segmen (misal FF-CS-002-04 -> FF-CS-002); JANGAN potong nomor seri 3 segmen (FF-CS-002)!
        $docNoClean  = trim((string)$noDok);
        $revisiClean = ($revisi !== '' && $revisi !== null) ? str_pad((string)$revisi, 2, '0', STR_PAD_LEFT) : '00';
        $docParts    = explode('-', $docNoClean);
        if (count($docParts) >= 4 && ctype_digit(end($docParts))) {
            $revSuffix  = array_pop($docParts);
            $docNoClean = implode('-', $docParts);
            if ($revisi === '' || $revisi === null) {
                $revisiClean = str_pad($revSuffix, 2, '0', STR_PAD_LEFT);
            }
        }

        // Bagi lebar blok kanan secara proporsional (~38-42% Label/QC di kiri, ~58-62% Nilai/Production di kanan)
        $rightTotalW = 0.0;
        for ($c = $rightStartIdx; $c <= $lastColIdx; $c++) {
            $rightTotalW += (float)($colWidths[$c] ?? 8.0);
        }
        $targetLblW = $rightTotalW * 0.40;
        $lblEndIdx  = $rightStartIdx;
        $bestDiff   = PHP_FLOAT_MAX;
        $accLblW    = 0.0;
        for ($c = $rightStartIdx; $c < $lastColIdx; $c++) {
            $accLblW += (float)($colWidths[$c] ?? 8.0);
            if ($c > $rightStartIdx && $accLblW > ($rightTotalW * 0.52)) {
                break;
            }
            $diff = abs($accLblW - $targetLblW);
            if ($diff < $bestDiff) {
                $bestDiff  = $diff;
                $lblEndIdx = $c;
            }
        }
        $valStartIdx = min($lastColIdx, $lblEndIdx + 1);
        $lblEndLet   = Coordinate::stringFromColumnIndex($lblEndIdx);
        $valStartLet = Coordinate::stringFromColumnIndex($valStartIdx);

        $mR3Lbl = 'Berlaku';
        $mR3Val = ': ' . $tglBerlaku;
        foreach ($rightExtras as $reIt) {
            $mR3Lbl .= "\n" . (string)($reIt['label'] ?? 'Info');
            $mR3Val .= "\n: " . (string)($reIt['value'] ?? '-');
        }
        $infoRows = [
            $r1 => ['Doc No.', ': ' . $docNoClean],
            $r2 => ['Revisi', ': ' . $revisiClean],
            $r3 => [$mR3Lbl, $mR3Val],
        ];
        foreach ($infoRows as $rr => [$lbl, $val]) {
            $sheet->setCellValue("{$rightStartLet}{$rr}", $lbl);
            if ($lblEndIdx > $rightStartIdx) {
                $sheet->mergeCells("{$rightStartLet}{$rr}:{$lblEndLet}{$rr}");
            }
            $sheet->setCellValue("{$valStartLet}{$rr}", $val);
            if ($lastColIdx > $valStartIdx) {
                $sheet->mergeCells("{$valStartLet}{$rr}:{$lastColLet}{$rr}");
            }
            $sheet->getStyle("{$rightStartLet}{$rr}:{$lastColLet}{$rr}")->getFont()->setBold(true)->setSize(9.5);
            $hasWrapR = ($rr === $r3 && !empty($rightExtras));
            $sheet->getStyle("{$rightStartLet}{$rr}:{$lastColLet}{$rr}")->getAlignment()
                ->setVertical(Alignment::VERTICAL_CENTER)
                ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                ->setWrapText($hasWrapR)
                ->setShrinkToFit(!$hasWrapR);
        }

        // Baris 4: QC | Production
        $sheet->setCellValue("{$rightStartLet}{$r4}", "QC");
        if ($lblEndIdx > $rightStartIdx) {
            $sheet->mergeCells("{$rightStartLet}{$r4}:{$lblEndLet}{$r4}");
        }
        $sheet->setCellValue("{$valStartLet}{$r4}", "Production");
        if ($lastColIdx > $valStartIdx) {
            $sheet->mergeCells("{$valStartLet}{$r4}:{$lastColLet}{$r4}");
        }
        $sheet->getStyle("{$rightStartLet}{$r4}:{$lastColLet}{$r4}")->getFont()->setBold(true)->setSize(9.5);
        $sheet->getStyle("{$rightStartLet}{$r4}:{$lastColLet}{$r4}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("{$rightStartLet}{$r4}:{$lastColLet}{$r4}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF2F2F2');

        // Baris 5: Stempel Approval QC | Production
        $qcBox = "";
        if (!empty($weeklyInfo['status_qc']) && in_array(strtolower((string)$weeklyInfo['status_qc']), ['approve', 'approved'])) {
            $approverQc = !empty($weeklyInfo['approver_qc']) ? $weeklyInfo['approver_qc'] : 'Approved';
            $dateQc     = !empty($weeklyInfo['date_qc']) ? date('d-m-Y', strtotime($weeklyInfo['date_qc'])) : '';
            $qcBox      = "Approved by:\n{$approverQc}\n(QC)\n{$dateQc}";
        }
        $prodBox = "";
        if (!empty($weeklyInfo['status_production']) && in_array(strtolower((string)$weeklyInfo['status_production']), ['approve', 'approved'])) {
            $approverProd = !empty($weeklyInfo['approver_production']) ? $weeklyInfo['approver_production'] : 'Approved';
            $dateProd     = !empty($weeklyInfo['date_production']) ? date('d-m-Y', strtotime($weeklyInfo['date_production'])) : '';
            $prodBox      = "Approved by:\n{$approverProd}\n(Prod)\n{$dateProd}";
        }

        $sheet->setCellValue("{$rightStartLet}{$r5}", $qcBox);
        if ($lblEndIdx > $rightStartIdx) {
            $sheet->mergeCells("{$rightStartLet}{$r5}:{$lblEndLet}{$r5}");
        }
        $sheet->setCellValue("{$valStartLet}{$r5}", $prodBox);
        if ($lastColIdx > $valStartIdx) {
            $sheet->mergeCells("{$valStartLet}{$r5}:{$lastColLet}{$r5}");
        }
        $sheet->getStyle("{$rightStartLet}{$r5}:{$lastColLet}{$r5}")->getFont()->setBold(true)->setSize(8.5);
        $sheet->getStyle("{$rightStartLet}{$r5}:{$lastColLet}{$r5}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setWrapText(true);

        // Border tegas di seluruh blok Kop Surat
        $sheet->getStyle("B{$r1}:{$lastColLet}{$r5}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        for ($rr = $r1; $rr <= $r4; $rr++) {
            $hMRow = ($rr === $r3 && !empty($rightExtras)) ? max(19, (count($rightExtras) + 1) * 15) : 19;
            $sheet->getRowDimension($rr)->setRowHeight($hMRow);
        }
        $mR5Lines = max(count($leftBotLines), count($centerBotLines), 1);
        $sheet->getRowDimension($r5)->setRowHeight(max(40, $mR5Lines * 17 + 8));
    }

    /**
     * EXPORT EXCEL TEMPLATE A: LOG BULANAN 1-31 (1x/HARI — ALA FF-D2-006 / SL-D2-006 / SL-MK-002)
     */
    private function populateMonthly1xSheet(
        Spreadsheet $spreadsheet,
        Worksheet $sheet,
        array $context,
        array $histCfg,
        bool $allowDefaultSheetTitle = true
    ): void {
        $alldata    = $context['alldata'] ?? [];
        $treeParams = $context['treeParams'] ?? [];
        $kopBoundM  = StartupHistoryConfig::getKopBoundParamCols($histCfg);
        if (!empty($kopBoundM)) {
            $treeParams = StartupHistoryConfig::filterOutKopParamNodes($treeParams, $kopBoundM);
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
        $blockCols   = count($leftCols) + $itemCnt + count($rightCols);
        $twoMonths   = !empty($histCfg['two_months_side_by_side']);
        $showRightCt = !empty($histCfg['show_contents_box']) && (($histCfg['contents_position'] ?? 'right') === 'right');

        $monthsData = StartupHistoryConfig::buildMonthlyData($alldata, $itemsInfo, $histCfg, $dateStart, $dateEnd, true);
        $monthPairs = $twoMonths ? array_chunk($monthsData, 2) : array_chunk($monthsData, 1);

        $spreadsheet->getDefaultStyle()->getFont()->setName('Arial')->setSize(9);
        if ($allowDefaultSheetTitle) {
            $sheet->setTitle('Monthly Start Up');
        }

        // Hitung posisi kolom global (mulai di col B = index 2)
        $b1Start = 2;
        $b1End   = $b1Start + $blockCols - 1;
        $gap1Col = $twoMonths ? ($b1End + 1) : null;
        $b2Start = $twoMonths ? ($gap1Col + 1) : null;
        $b2End   = $twoMonths ? ($b2Start + $blockCols - 1) : null;
        $lastTblCol = $twoMonths ? $b2End : $b1End;

        $gap2Col   = $showRightCt ? ($lastTblCol + 1) : null;
        $ctStart   = $showRightCt ? ($gap2Col + 1) : null;
        $ctEnd     = $showRightCt ? ($ctStart + 3) : null; // 4 kolom lebar untuk kotak Contents
        $lastColIdx = $showRightCt ? $ctEnd : $lastTblCol;
        $lastColLet = Coordinate::stringFromColumnIndex($lastColIdx);

        // Set lebar kolom & catat ke array $colWidths untuk kalkulasi Kop Surat yang presisi
        $colWidths = [1 => 1.2];
        $sheet->getColumnDimension('A')->setWidth(1.2);
        $setBlockWidths = function (int $startCol) use ($sheet, $leftCols, $items, $rightCols, &$colWidths) {
            $c = $startCol;
            foreach ($leftCols as $lk) {
                $w = $this->getMonthlyColWidth($lk, false, false);
                $colWidths[$c] = $w;
                $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c++))->setWidth($w);
            }
            if (!empty($items)) {
                foreach ($items as $it) {
                    $w = (mb_strlen((string)$it['code']) > 6) ? 11.0 : 6.8;
                    $colWidths[$c] = $w;
                    $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c++))->setWidth($w);
                }
            } else {
                $colWidths[$c] = 7.5;
                $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c++))->setWidth(7.5);
            }
            foreach ($rightCols as $rk) {
                $w = $this->getMonthlyColWidth($rk, false, false);
                $colWidths[$c] = $w;
                $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c++))->setWidth($w);
            }
        };
        $setBlockWidths($b1Start);
        if ($gap1Col !== null) {
            $colWidths[$gap1Col] = 2.0;
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($gap1Col))->setWidth(2.0);
            $setBlockWidths($b2Start);
        }
        if ($gap2Col !== null) {
            $colWidths[$gap2Col] = 2.0;
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($gap2Col))->setWidth(2.0);
            $ctW = [5.0, 15.0, 15.0, 13.0];
            foreach ($ctW as $off => $cw) {
                $colWidths[$ctStart + $off] = $cw;
                $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($ctStart + $off))->setWidth($cw);
            }
        }

        // AUTO-PROPORSI LANDSCAPE A4 untuk monthly_1x (termasuk jika 1 bulan saja atau sedikit item)
        $estH1x     = 110 + 18 + 34 + (31 * 15.5) + 48;
        $targetW1x  = ($estH1x * 1.40) / 5.35;
        $curW1x     = 0.0;
        for ($c = 2; $c <= $lastColIdx; $c++) {
            $curW1x += (float)($colWidths[$c] ?? 0.0);
        }
        if ($curW1x > 0 && $curW1x < $targetW1x) {
            $sc1x = min(2.0, $targetW1x / $curW1x);
            for ($c = 2; $c <= $lastColIdx; $c++) {
                if ($c === $gap1Col || $c === $gap2Col) continue;
                $newW = round(((float)$colWidths[$c]) * $sc1x, 2);
                $colWidths[$c] = $newW;
                $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setWidth($newW);
            }
        }

        $currentRow = 1;
        $totalPairs = count($monthPairs);

        foreach ($monthPairs as $pIdx => $pair) {
            $this->drawMonthlyKopSurat($sheet, $currentRow, $lastColIdx, $context, $colWidths);
            $infoRow = $currentRow + 5;
            $hdr1Row = $currentRow + 6;
            $hdr2Row = $currentRow + 7;
            $dataStartRow = $currentRow + 8;
            $dataEndRow   = $dataStartRow + 30; // 31 baris

            $sheet->getRowDimension($infoRow)->setRowHeight(18);
            $sheet->getRowDimension($hdr1Row)->setRowHeight(17);
            $sheet->getRowDimension($hdr2Row)->setRowHeight(17);

            $pairNotes = [];
            foreach ($pair as $mObj) {
                foreach (($mObj['notes'] ?? []) as $nt) $pairNotes[] = $nt;
            }

            $blockStarts = [$b1Start];
            if ($twoMonths && count($pair) > 1 && $b2Start !== null) {
                $blockStarts[] = $b2Start;
            }

            foreach ($pair as $mIdx => $mData) {
                $bStart = $blockStarts[$mIdx] ?? $b1Start;
                $bEnd   = $bStart + $blockCols - 1;
                $bStartLet = Coordinate::stringFromColumnIndex($bStart);
                $bEndLet   = Coordinate::stringFromColumnIndex($bEnd);

                // Baris Month & Year
                $halfIdx  = $bStart + (int)floor($blockCols / 2);
                $halfPrev = Coordinate::stringFromColumnIndex(max($bStart, $halfIdx - 1));
                $halfLet  = Coordinate::stringFromColumnIndex($halfIdx);
                $sheet->setCellValue("{$bStartLet}{$infoRow}", "Month : " . $mData['month_name']);
                $sheet->mergeCells("{$bStartLet}{$infoRow}:{$halfPrev}{$infoRow}");
                $sheet->setCellValue("{$halfLet}{$infoRow}", "Year : " . $mData['year']);
                $sheet->mergeCells("{$halfLet}{$infoRow}:{$bEndLet}{$infoRow}");
                $sheet->getStyle("{$bStartLet}{$infoRow}:{$bEndLet}{$infoRow}")->getFont()->setBold(true)->setSize(9.5);
                $sheet->getStyle("{$bStartLet}{$infoRow}:{$bEndLet}{$infoRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

                // Header 2 tingkat
                $c = $bStart;
                foreach ($leftCols as $lk) {
                    $colLet = Coordinate::stringFromColumnIndex($c++);
                    $sheet->setCellValue("{$colLet}{$hdr1Row}", StartupHistoryConfig::getColLabel($lk));
                    $sheet->mergeCells("{$colLet}{$hdr1Row}:{$colLet}{$hdr2Row}");
                }
                $itStartLet = Coordinate::stringFromColumnIndex($c);
                $itEndLet   = Coordinate::stringFromColumnIndex($c + $itemCnt - 1);
                $sheet->setCellValue("{$itStartLet}{$hdr1Row}", $checkHdr);
                if ($itemCnt > 1) {
                    $sheet->mergeCells("{$itStartLet}{$hdr1Row}:{$itEndLet}{$hdr1Row}");
                }
                if (!empty($items)) {
                    foreach ($items as $it) {
                        $colLet = Coordinate::stringFromColumnIndex($c++);
                        $sheet->setCellValue("{$colLet}{$hdr2Row}", $it['code']);
                    }
                } else {
                    $colLet = Coordinate::stringFromColumnIndex($c++);
                    $sheet->setCellValue("{$colLet}{$hdr2Row}", '-');
                }
                foreach ($rightCols as $rk) {
                    $colLet = Coordinate::stringFromColumnIndex($c++);
                    $sheet->setCellValue("{$colLet}{$hdr1Row}", StartupHistoryConfig::getColLabel($rk));
                    $sheet->mergeCells("{$colLet}{$hdr1Row}:{$colLet}{$hdr2Row}");
                }

                $hdrRange = "{$bStartLet}{$hdr1Row}:{$bEndLet}{$hdr2Row}";
                $sheet->getStyle($hdrRange)->getFont()->setBold(true)->setSize(9);
                $sheet->getStyle($hdrRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF2F2F2');
                $sheet->getStyle($hdrRange)->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER)
                    ->setWrapText(true);

                // Isi 31 baris tanggal 1..31
                for ($d = 1; $d <= 31; $d++) {
                    $rCurr   = $dataStartRow + ($d - 1);
                    $sheet->getRowDimension($rCurr)->setRowHeight(15.5);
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

                    $c = $bStart;
                    foreach ($leftCols as $lk) {
                        $colLet = Coordinate::stringFromColumnIndex($c++);
                        $val = StartupHistoryConfig::getMetaValue($lk, $rowObj, $metaCtx);
                        $sheet->setCellValue("{$colLet}{$rCurr}", $val);
                        if ($lk === 'date') {
                            $sheet->getStyle("{$colLet}{$rCurr}")->getFont()->setBold(true);
                        }
                    }
                    if (!empty($items)) {
                        foreach ($items as $idxIt => $it) {
                            $colLet = Coordinate::stringFromColumnIndex($c++);
                            $cell   = $slot['cells'][$idxIt] ?? ['text' => '', 'is_ng' => false];
                            $sheet->setCellValue("{$colLet}{$rCurr}", $cell['text']);
                            $isCheckOrCross = in_array(trim((string)$cell['text']), ['✓', '✔', '✗', '✖'], true);
                            if (!empty($cell['is_ng']) && !$isCheckOrCross) {
                                $sheet->getStyle("{$colLet}{$rCurr}")->getFont()->setBold(true)->getColor()->setARGB('FFDC3545');
                                $sheet->getStyle("{$colLet}{$rCurr}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFFFF0F0');
                            }
                        }
                    } else {
                        $c++;
                    }
                    foreach ($rightCols as $rk) {
                        $colLet = Coordinate::stringFromColumnIndex($c++);
                        $val = StartupHistoryConfig::getMetaValue($rk, $rowObj, $metaCtx);
                        $sheet->setCellValue("{$colLet}{$rCurr}", $val);
                    }

                    if (!$isValid) {
                        $sheet->getStyle("{$bStartLet}{$rCurr}:{$bEndLet}{$rCurr}")
                            ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF3F4F6');
                    }
                }

                $tblRange = "{$bStartLet}{$hdr1Row}:{$bEndLet}{$dataEndRow}";
                $sheet->getStyle($tblRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
                $sheet->getStyle("{$bStartLet}{$dataStartRow}:{$bEndLet}{$dataEndRow}")->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER)
                    ->setShrinkToFit(true);
            }

            // Kotak Contents & Note di sisi KANAN (ala FF-D2-006)
            if ($showRightCt && $ctStart !== null && $ctEnd !== null) {
                $ctStartLet = Coordinate::stringFromColumnIndex($ctStart);
                $ctEndLet   = Coordinate::stringFromColumnIndex($ctEnd);

                // Bangun teks lengkap Contents
                $lines = [];
                foreach (($legend['entries'] ?? []) as $ent) {
                    if (!empty($ent['is_raw'])) {
                        $lines[] = (string)$ent['title'];
                    } else {
                        $lines[] = $ent['code'] . '. ' . $ent['title'];
                        if (!empty($ent['standard'])) {
                            $lines[] = '    Standard : ' . $ent['standard'];
                        }
                        $lines[] = '';
                    }
                }
                if (!empty($legend['sop_extra'])) {
                    $lines[] = $legend['sop_extra'];
                }

                $noteBoxStart = $dataEndRow - 9; // 10 baris terbawah untuk kotak Note :
                $ctBodyEnd    = $noteBoxStart - 2;

                // Header Contents
                $sheet->setCellValue("{$ctStartLet}{$hdr1Row}", $legend['title'] ?? 'Contents :');
                $sheet->mergeCells("{$ctStartLet}{$hdr1Row}:{$ctEndLet}{$hdr2Row}");
                $sheet->getStyle("{$ctStartLet}{$hdr1Row}")->getFont()->setBold(true)->setSize(9.5);
                $sheet->getStyle("{$ctStartLet}{$hdr1Row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF2F2F2');
                $sheet->getStyle("{$ctStartLet}{$hdr1Row}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setHorizontal(Alignment::HORIZONTAL_LEFT);

                // Isi Contents
                $sheet->setCellValue("{$ctStartLet}{$dataStartRow}", trim(implode("\n", $lines)));
                $sheet->mergeCells("{$ctStartLet}{$dataStartRow}:{$ctEndLet}{$ctBodyEnd}");
                $sheet->getStyle("{$ctStartLet}{$dataStartRow}")->getFont()->setSize(8.5);
                $sheet->getStyle("{$ctStartLet}{$dataStartRow}")->getAlignment()
                    ->setVertical(Alignment::VERTICAL_TOP)
                    ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                    ->setWrapText(true);
                $sheet->getStyle("{$ctStartLet}{$hdr1Row}:{$ctEndLet}{$ctBodyEnd}")->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN);
                $sheet->getStyle("{$ctStartLet}{$hdr1Row}:{$ctEndLet}{$hdr2Row}")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN);

                // Kotak Note di kanan bawah
                $sheet->setCellValue("{$ctStartLet}{$noteBoxStart}", "Note :");
                $sheet->mergeCells("{$ctStartLet}{$noteBoxStart}:{$ctEndLet}{$noteBoxStart}");
                $sheet->getStyle("{$ctStartLet}{$noteBoxStart}")->getFont()->setBold(true)->setSize(9);
                $sheet->getStyle("{$ctStartLet}{$noteBoxStart}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF2F2F2');

                $noteBodyRow = $noteBoxStart + 1;
                $sheet->setCellValue("{$ctStartLet}{$noteBodyRow}", !empty($pairNotes) ? implode("\n", $pairNotes) : '');
                $sheet->mergeCells("{$ctStartLet}{$noteBodyRow}:{$ctEndLet}{$dataEndRow}");
                $sheet->getStyle("{$ctStartLet}{$noteBodyRow}")->getFont()->setSize(8.5);
                $sheet->getStyle("{$ctStartLet}{$noteBodyRow}")->getAlignment()
                    ->setVertical(Alignment::VERTICAL_TOP)
                    ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                    ->setWrapText(true);
                $sheet->getStyle("{$ctStartLet}{$noteBoxStart}:{$ctEndLet}{$dataEndRow}")->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN);
                $sheet->getStyle("{$ctStartLet}{$noteBoxStart}:{$ctEndLet}{$noteBoxStart}")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN);
            }

            $footerRow = $dataEndRow + 1;

            // Jika show_contents_box = true tapi posisinya di BAWAH
            if (!empty($histCfg['show_contents_box']) && !$showRightCt) {
                $sheet->setCellValue("B{$footerRow}", $legend['title'] ?? 'Contents :');
                $sheet->mergeCells("B{$footerRow}:{$lastColLet}{$footerRow}");
                $sheet->getStyle("B{$footerRow}")->getFont()->setBold(true)->setSize(9);
                $sheet->getStyle("B{$footerRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF2F2F2');
                $footerRow++;
                $ctLines = [];
                foreach (($legend['entries'] ?? []) as $ent) {
                    $ctLines[] = !empty($ent['is_raw'])
                        ? (string)$ent['title']
                        : ($ent['code'] . '. ' . $ent['title'] . (!empty($ent['standard']) ? ' (Standard: ' . $ent['standard'] . ')' : ''));
                }
                $sheet->setCellValue("B{$footerRow}", implode("\n", $ctLines));
                $sheet->mergeCells("B{$footerRow}:{$lastColLet}{$footerRow}");
                $sheet->getStyle("B{$footerRow}")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
                $sheet->getStyle("B{$footerRow}")->getFont()->setSize(8.5);
                $sheet->getRowDimension($footerRow)->setRowHeight(max(24, count($ctLines) * 14));
                $sheet->getStyle("B" . ($footerRow - 1) . ":{$lastColLet}{$footerRow}")->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN);
                $footerRow++;
            }

            // Footer Keterangan Simbol (@, *, Note)
            $sheet->setCellValue("B{$footerRow}", "Note :\n" . implode("\n", $legend['symbol_notes'] ?? []));
            $sheet->mergeCells("B{$footerRow}:{$lastColLet}{$footerRow}");
            $sheet->getStyle("B{$footerRow}")->getFont()->setSize(8);
            $sheet->getStyle("B{$footerRow}")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
            $sheet->getRowDimension($footerRow)->setRowHeight(44);

            if ($pIdx < $totalPairs - 1) {
                $sheet->setBreak("A{$footerRow}", Worksheet::BREAK_ROW);
            }
            $currentRow = $footerRow + 2;
        }

        $finalRow = max(1, $currentRow - 2);
        $sheet->getSheetView()->setView(SheetView::SHEETVIEW_PAGE_BREAK_PREVIEW);
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);
        $sheet->getPageSetup()->setHorizontalCentered(true);
        $sheet->getPageSetup()->setVerticalCentered(false);
        $sheet->getPageSetup()->setFitToPage(true);
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight($totalPairs <= 1 ? 1 : 0);
        $sheet->getPageSetup()->setPrintArea("B1:{$lastColLet}{$finalRow}");
        $sheet->getPageMargins()->setTop(0.2)->setRight(0.2)->setLeft(0.2)->setBottom(0.2);
    }

    /**
     * EXPORT EXCEL TEMPLATE B: LOG BULANAN SPLIT x SHIFT A/B/C (SEMUA LANDSCAPE A4 PROPORSIONAL — ALA FF-CS-002 / FF-VI-002 / FF-LC-002 / FF-TC-002 / FF-MK-004)
     */
    private function populateMonthlyShiftSheet(
        Spreadsheet $spreadsheet,
        Worksheet $sheet,
        array $context,
        array $histCfg,
        bool $allowDefaultSheetTitle = true
    ): void {
        $alldata    = $context['alldata'] ?? [];
        $treeParams = $context['treeParams'] ?? [];
        $kopBoundM  = StartupHistoryConfig::getKopBoundParamCols($histCfg);
        if (!empty($kopBoundM)) {
            $treeParams = StartupHistoryConfig::filterOutKopParamNodes($treeParams, $kopBoundM);
        }
        $revision   = $context['activeRevRow'] ?? [];
        $dateStart  = (string)($context['dateStart'] ?? '');
        $dateEnd    = (string)($context['dateEnd'] ?? '');

        $itemsInfo    = StartupHistoryConfig::extractItems($treeParams, $histCfg);
        $items        = $itemsInfo['items'] ?? [];
        $noteItem     = $itemsInfo['note_item'] ?? null;
        $leftCols     = $histCfg['left_cols'] ?? ['date', 'day', 'shift'];
        $rightCols    = $histCfg['right_cols'] ?? ['operator', 'checked'];
        $legend       = StartupHistoryConfig::buildContentsLegend($itemsInfo, $revision, $histCfg);
        $checkHdr     = $histCfg['check_item_header'] ?? 'Start Up Check Item';
        $dayLang      = $histCfg['day_lang'] ?? 'id';
        $splitDay     = max(10, min(25, (int)($histCfg['split_day'] ?? 16)));
        $shifts       = $histCfg['shifts'] ?? ['A', 'B', 'C'];
        $shiftCnt     = max(1, count($shifts));
        $timeLabel    = trim((string)($histCfg['time_label'] ?? '1 kali / Shift'));
        $showRightPan = !empty($histCfg['show_contents_box']) && (($histCfg['contents_position'] ?? 'right') === 'right');

        $itemCnt    = max(1, count($items));
        $blockCols  = count($leftCols) + $itemCnt + count($rightCols);

        $monthsData = StartupHistoryConfig::buildMonthlyData($alldata, $itemsInfo, $histCfg, $dateStart, $dateEnd, true);

        $spreadsheet->getDefaultStyle()->getFont()->setName('Arial')->setSize(9);
        if ($allowDefaultSheetTitle) {
            $sheet->setTitle('Monthly Shift Start Up');
        }

        // Kolom Blok Kiri (1..splitDay), spasi, Blok Kanan (splitDay+1..31), opsional Panel Kanan (Start up check item + Note)
        $b1Start    = 2; // B
        $b1End      = $b1Start + $blockCols - 1;
        $gapCol     = $b1End + 1;
        $b2Start    = $gapCol + 1;
        $b2End      = $b2Start + $blockCols - 1;
        $gap2Col    = $showRightPan ? ($b2End + 1) : null;
        $panStart   = $showRightPan ? ($gap2Col + 1) : null;
        $panEnd     = $showRightPan ? ($panStart + 3) : null; // 4 kolom panel kanan (~54 char)
        $lastColIdx = $showRightPan ? $panEnd : $b2End;

        $lastColLet = Coordinate::stringFromColumnIndex($lastColIdx);
        $b1EndLet   = Coordinate::stringFromColumnIndex($b1End);
        $b2StartLet = Coordinate::stringFromColumnIndex($b2Start);
        $b2EndLet   = Coordinate::stringFromColumnIndex($b2End);

        // Jika tanpa panel kanan, lebarkan kolom tabel (wideLandscape=true) agar tetap memenuhi A4 Landscape edge-to-edge (~200 char)!
        $useWideBlock = !$showRightPan;
        $colWidths = [1 => 1.2];
        $sheet->getColumnDimension('A')->setWidth(1.2);
        $setBlockWidths = function (int $startCol) use ($sheet, $leftCols, $items, $rightCols, $useWideBlock, &$colWidths) {
            $c = $startCol;
            foreach ($leftCols as $lk) {
                $w = $this->getMonthlyColWidth($lk, true, $useWideBlock);
                $colWidths[$c] = $w;
                $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c++))->setWidth($w);
            }
            if (!empty($items)) {
                foreach ($items as $it) {
                    $baseW = $useWideBlock ? 9.0 : 6.8;
                    $w = (mb_strlen((string)$it['code']) > 6) ? max(11.0, $baseW + 2.0) : $baseW;
                    $colWidths[$c] = $w;
                    $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c++))->setWidth($w);
                }
            } else {
                $w = $useWideBlock ? 9.0 : 6.8;
                $colWidths[$c] = $w;
                $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c++))->setWidth($w);
            }
            foreach ($rightCols as $rk) {
                $w = $this->getMonthlyColWidth($rk, true, $useWideBlock);
                $colWidths[$c] = $w;
                $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c++))->setWidth($w);
            }
        };
        $setBlockWidths($b1Start);
        $gapW = $useWideBlock ? 2.5 : 2.0;
        $colWidths[$gapCol] = $gapW;
        $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($gapCol))->setWidth($gapW);
        $setBlockWidths($b2Start);

        if ($showRightPan && $gap2Col !== null && $panStart !== null) {
            $colWidths[$gap2Col] = 2.0;
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($gap2Col))->setWidth(2.0);
            $panW = [14.0, 14.0, 14.0, 14.0]; // total 56 char agar rasio Landscape ~1.45:1 sempurna!
            foreach ($panW as $off => $pw) {
                $colWidths[$panStart + $off] = $pw;
                $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($panStart + $off))->setWidth($pw);
            }
        }

        // AUTO-PROPORSI LANDSCAPE A4 (297 x 210 mm = 1.414 : 1):
        // Apapun jumlah item ceknya (2 item ala FF-VI-002 atau 5 item ala FF-CS-002), lebarkan proporsional agar Print Preview selalu penuh edge-to-edge!
        $leftDays    = $splitDay;
        $rightDays   = 31 - $splitDay;
        $maxSideRows = max($leftDays, $rightDays) * $shiftCnt;
        $estHeightPt = 110 + 17 + 32 + ($maxSideRows * 12.8) + ($showRightPan ? 0 : 72);
        $targetTotalW = ($estHeightPt * 1.41) / 5.35; // ~205-220 Excel width units
        $curTotalW    = 0.0;
        for ($c = 2; $c <= $lastColIdx; $c++) {
            $curTotalW += (float)($colWidths[$c] ?? 0.0);
        }
        if ($curTotalW > 0 && $curTotalW < $targetTotalW) {
            $wScale = min(2.0, $targetTotalW / $curTotalW);
            for ($c = 2; $c <= $lastColIdx; $c++) {
                if ($c === $gapCol || $c === $gap2Col) continue;
                $newW = round(((float)$colWidths[$c]) * $wScale, 2);
                $colWidths[$c] = $newW;
                $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setWidth($newW);
            }
        }

        $currentRow  = 1;
        $totalMonths = count($monthsData);

        $formatEntries = static function (array $list): string {
            $out = [];
            foreach ($list as $e) {
                if (!empty($e['is_raw'])) {
                    $out[] = (string)$e['title'];
                } else {
                    $out[] = $e['code'] . '. ' . $e['title'];
                    if (!empty($e['standard'])) {
                        $out[] = '    Standard : ' . $e['standard'];
                    }
                }
            }
            return implode("\n", $out);
        };

        foreach ($monthsData as $mIdx => $mData) {
            $this->drawMonthlyKopSurat($sheet, $currentRow, $lastColIdx, $context, $colWidths);

            $infoRow      = $currentRow + 5;
            $hdr1Row      = $currentRow + 6;
            $hdr2Row      = $currentRow + 7;
            $dataStartRow = $currentRow + 8;
            $maxTableEnd  = $dataStartRow + $maxSideRows - 1;

            // Baris Month, Year, Time
            $sheet->setCellValue("B{$infoRow}", "Month : " . $mData['month_name'] . "     Year : " . $mData['year']);
            $sheet->mergeCells("B{$infoRow}:{$b1EndLet}{$infoRow}");
            $sheet->setCellValue("{$b2StartLet}{$infoRow}", $timeLabel !== '' ? ("Time : " . $timeLabel) : '');
            $sheet->mergeCells("{$b2StartLet}{$infoRow}:{$b2EndLet}{$infoRow}");
            $sheet->getStyle("B{$infoRow}:{$b2EndLet}{$infoRow}")->getFont()->setBold(true)->setSize(9.5);
            $sheet->getStyle("B{$infoRow}:{$b2EndLet}{$infoRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getRowDimension($infoRow)->setRowHeight(17);
            $sheet->getRowDimension($hdr1Row)->setRowHeight(16);
            $sheet->getRowDimension($hdr2Row)->setRowHeight(16);

            // Render blok kiri (1..splitDay) dan blok kanan (splitDay+1..31)
            $sides = [
                ['startCol' => $b1Start, 'endCol' => $b1End, 'fromDay' => 1, 'toDay' => $splitDay],
                ['startCol' => $b2Start, 'endCol' => $b2End, 'fromDay' => $splitDay + 1, 'toDay' => 31],
            ];

            foreach ($sides as $side) {
                $sStart    = $side['startCol'];
                $sEnd      = $side['endCol'];
                $sStartLet = Coordinate::stringFromColumnIndex($sStart);
                $sEndLet   = Coordinate::stringFromColumnIndex($sEnd);

                // Header 2 tingkat
                $c = $sStart;
                foreach ($leftCols as $lk) {
                    $colLet = Coordinate::stringFromColumnIndex($c++);
                    $sheet->setCellValue("{$colLet}{$hdr1Row}", StartupHistoryConfig::getColLabel($lk));
                    $sheet->mergeCells("{$colLet}{$hdr1Row}:{$colLet}{$hdr2Row}");
                }
                $itStartLet = Coordinate::stringFromColumnIndex($c);
                $itEndLet   = Coordinate::stringFromColumnIndex($c + $itemCnt - 1);
                $sheet->setCellValue("{$itStartLet}{$hdr1Row}", $checkHdr);
                if ($itemCnt > 1) {
                    $sheet->mergeCells("{$itStartLet}{$hdr1Row}:{$itEndLet}{$hdr1Row}");
                }
                if (!empty($items)) {
                    foreach ($items as $it) {
                        $colLet = Coordinate::stringFromColumnIndex($c++);
                        $sheet->setCellValue("{$colLet}{$hdr2Row}", $it['code']);
                    }
                } else {
                    $colLet = Coordinate::stringFromColumnIndex($c++);
                    $sheet->setCellValue("{$colLet}{$hdr2Row}", '-');
                }
                foreach ($rightCols as $rk) {
                    $colLet = Coordinate::stringFromColumnIndex($c++);
                    $sheet->setCellValue("{$colLet}{$hdr1Row}", StartupHistoryConfig::getColLabel($rk));
                    $sheet->mergeCells("{$colLet}{$hdr1Row}:{$colLet}{$hdr2Row}");
                }

                $hdrRange = "{$sStartLet}{$hdr1Row}:{$sEndLet}{$hdr2Row}";
                $sheet->getStyle($hdrRange)->getFont()->setBold(true)->setSize(9);
                $sheet->getStyle($hdrRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF2F2F2');
                $sheet->getStyle($hdrRange)->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER)
                    ->setWrapText(true);

                // Isi baris tanggal × shift A/B/C
                $dayOffset = 0;
                for ($d = $side['fromDay']; $d <= $side['toDay']; $d++) {
                    $dayStartR = $dataStartRow + ($dayOffset * $shiftCnt);
                    $dayEndR   = $dayStartR + $shiftCnt - 1;
                    $dayObj    = $mData['days'][$d];
                    $isValid   = !empty($dayObj['valid_date']);

                    foreach ($shifts as $sIdx => $shCode) {
                        $rCurr = $dayStartR + $sIdx;
                        $sheet->getRowDimension($rCurr)->setRowHeight(12.8);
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

                        $c = $sStart;
                        foreach ($leftCols as $lk) {
                            $colLet = Coordinate::stringFromColumnIndex($c++);
                            if (in_array($lk, ['date', 'day', 'no'], true)) {
                                if ($sIdx === 0) {
                                    $val = StartupHistoryConfig::getMetaValue($lk, $rowObj, $metaCtx);
                                    $sheet->setCellValue("{$colLet}{$dayStartR}", $val);
                                    if ($shiftCnt > 1) {
                                        $sheet->mergeCells("{$colLet}{$dayStartR}:{$colLet}{$dayEndR}");
                                    }
                                    if ($lk === 'date') {
                                        $sheet->getStyle("{$colLet}{$dayStartR}")->getFont()->setBold(true);
                                    }
                                }
                            } else {
                                $val = StartupHistoryConfig::getMetaValue($lk, $rowObj, $metaCtx);
                                $sheet->setCellValue("{$colLet}{$rCurr}", $val);
                                if ($lk === 'shift') {
                                    $sheet->getStyle("{$colLet}{$rCurr}")->getFont()->setBold(true);
                                }
                            }
                        }

                        if (!empty($items)) {
                            foreach ($items as $idxIt => $it) {
                                $colLet = Coordinate::stringFromColumnIndex($c++);
                                $cell   = $sSlot['cells'][$idxIt] ?? ['text' => '', 'is_ng' => false];
                                $sheet->setCellValue("{$colLet}{$rCurr}", $cell['text']);
                                $isCheckOrCross = in_array(trim((string)$cell['text']), ['✓', '✔', '✗', '✖'], true);
                                if (!empty($cell['is_ng']) && !$isCheckOrCross) {
                                    $sheet->getStyle("{$colLet}{$rCurr}")->getFont()->setBold(true)->getColor()->setARGB('FFDC3545');
                                    $sheet->getStyle("{$colLet}{$rCurr}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFFFF0F0');
                                }
                            }
                        } else {
                            $c++;
                        }

                        foreach ($rightCols as $rk) {
                            $colLet = Coordinate::stringFromColumnIndex($c++);
                            $val = StartupHistoryConfig::getMetaValue($rk, $rowObj, $metaCtx);
                            $sheet->setCellValue("{$colLet}{$rCurr}", $val);
                        }
                    }

                    if (!$isValid) {
                        $sheet->getStyle("{$sStartLet}{$dayStartR}:{$sEndLet}{$dayEndR}")
                            ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF3F4F6');
                    }

                    $dayOffset++;
                }

                $sideEndRow = $dataStartRow + (($side['toDay'] - $side['fromDay'] + 1) * $shiftCnt) - 1;
                $sheet->getStyle("{$sStartLet}{$hdr1Row}:{$sEndLet}{$sideEndRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
                $sheet->getStyle("{$sStartLet}{$dataStartRow}:{$sEndLet}{$sideEndRow}")->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER)
                    ->setShrinkToFit(true);
            }

            $entries = $legend['entries'] ?? [];

            if ($showRightPan && $panStart !== null && $panEnd !== null) {
                // PANEL KANAN (Start up check item + Note + Keterangan Simbol) — pas penuh setinggi tabel 48 baris!
                $panStartLet = Coordinate::stringFromColumnIndex($panStart);
                $panEndLet   = Coordinate::stringFromColumnIndex($panEnd);

                $noteBoxStart = $maxTableEnd - 15; // 16 baris terbawah untuk Note & Keterangan
                $ctBodyEnd    = $noteBoxStart - 2;

                // Header Start up check item
                $sheet->setCellValue("{$panStartLet}{$hdr1Row}", $legend['title'] ?? 'Start up check item :');
                $sheet->mergeCells("{$panStartLet}{$hdr1Row}:{$panEndLet}{$hdr2Row}");
                $sheet->getStyle("{$panStartLet}{$hdr1Row}")->getFont()->setBold(true)->setSize(9.5);
                $sheet->getStyle("{$panStartLet}{$hdr1Row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF2F2F2');
                $sheet->getStyle("{$panStartLet}{$hdr1Row}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setHorizontal(Alignment::HORIZONTAL_LEFT);

                $ctBodyText = trim($formatEntries($entries) . (!empty($legend['sop_extra']) ? ("\n\n" . $legend['sop_extra']) : ''));
                $sheet->setCellValue("{$panStartLet}{$dataStartRow}", $ctBodyText);
                $sheet->mergeCells("{$panStartLet}{$dataStartRow}:{$panEndLet}{$ctBodyEnd}");
                $sheet->getStyle("{$panStartLet}{$dataStartRow}")->getFont()->setSize(9);
                $sheet->getStyle("{$panStartLet}{$dataStartRow}")->getAlignment()
                    ->setVertical(Alignment::VERTICAL_TOP)
                    ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                    ->setWrapText(true);
                $sheet->getStyle("{$panStartLet}{$hdr1Row}:{$panEndLet}{$ctBodyEnd}")->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN);
                $sheet->getStyle("{$panStartLet}{$hdr1Row}:{$panEndLet}{$hdr2Row}")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN);

                // Kotak Note di kanan bawah
                $sheet->setCellValue("{$panStartLet}{$noteBoxStart}", "Note :");
                $sheet->mergeCells("{$panStartLet}{$noteBoxStart}:{$panEndLet}{$noteBoxStart}");
                $sheet->getStyle("{$panStartLet}{$noteBoxStart}")->getFont()->setBold(true)->setSize(9.5);
                $sheet->getStyle("{$panStartLet}{$noteBoxStart}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF2F2F2');

                $noteLines = [];
                foreach (($legend['symbol_notes'] ?? []) as $sn) $noteLines[] = $sn;
                if (!empty($mData['notes'])) {
                    $noteLines[] = '';
                    $noteLines[] = 'Catatan Transaksi :';
                    foreach ($mData['notes'] as $nt) $noteLines[] = '- ' . $nt;
                }
                $noteBodyRow = $noteBoxStart + 1;
                $sheet->setCellValue("{$panStartLet}{$noteBodyRow}", implode("\n", $noteLines));
                $sheet->mergeCells("{$panStartLet}{$noteBodyRow}:{$panEndLet}{$maxTableEnd}");
                $sheet->getStyle("{$panStartLet}{$noteBodyRow}")->getFont()->setSize(8.5);
                $sheet->getStyle("{$panStartLet}{$noteBodyRow}")->getAlignment()
                    ->setVertical(Alignment::VERTICAL_TOP)
                    ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                    ->setWrapText(true);
                $sheet->getStyle("{$panStartLet}{$noteBoxStart}:{$panEndLet}{$maxTableEnd}")->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN);
                $sheet->getStyle("{$panStartLet}{$noteBoxStart}:{$panEndLet}{$noteBoxStart}")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN);

                $pageEndRow = $maxTableEnd;
            } else {
                // AREA BAWAH (jika posisi legenda di bawah atau show_contents_box = false)
                $bottomStart = $maxTableEnd + 1;

                $leftBoxLines = ["Note :"];
                foreach (($legend['symbol_notes'] ?? []) as $sn) $leftBoxLines[] = $sn;
                if (!empty($mData['notes'])) {
                    $leftBoxLines[] = "Catatan Transaksi : " . implode(" | ", $mData['notes']);
                }

                $rightBoxLines = [];
                if (!empty($histCfg['show_contents_box']) && !empty($entries)) {
                    $halfEnt   = (int)ceil(count($entries) / 2);
                    $leftEnts  = array_slice($entries, 0, $halfEnt);
                    $rightEnts = array_slice($entries, $halfEnt);

                    if (!empty($leftEnts)) {
                        $leftBoxLines[] = "";
                        $leftBoxLines[] = ($legend['title'] ?? 'Start up check item :');
                        $leftBoxLines[] = $formatEntries($leftEnts);
                    }
                    if (!empty($rightEnts)) {
                        $rightBoxLines[] = ($legend['title'] ?? 'Start up check item :');
                        $rightBoxLines[] = $formatEntries($rightEnts);
                    }
                    if (!empty($legend['sop_extra'])) {
                        $rightBoxLines[] = "";
                        $rightBoxLines[] = $legend['sop_extra'];
                    }
                }

                $leftText  = trim(implode("\n", $leftBoxLines));
                $rightText = trim(implode("\n", $rightBoxLines));

                if ($rightText === '') {
                    // Jangan pernah tampilkan kotak kanan kosong! Lebarkan kotak Note penuh dari kiri ke kanan.
                    $lineCnt   = max(4, substr_count($leftText, "\n") + 2);
                    $bottomEnd = $bottomStart + 3;
                    $rowHtEach = max(14.0, ceil(($lineCnt * 13.5) / 4));
                    for ($rr = $bottomStart; $rr <= $bottomEnd; $rr++) {
                        $sheet->getRowDimension($rr)->setRowHeight($rowHtEach);
                    }
                    $sheet->setCellValue("B{$bottomStart}", $leftText);
                    $sheet->mergeCells("B{$bottomStart}:{$lastColLet}{$bottomEnd}");
                    $sheet->getStyle("B{$bottomStart}")->getFont()->setSize(8.5);
                    $sheet->getStyle("B{$bottomStart}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setHorizontal(Alignment::HORIZONTAL_LEFT)->setWrapText(true);
                    $sheet->getStyle("B{$bottomStart}:{$lastColLet}{$bottomEnd}")->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN);
                } else {
                    $lineCntMax = max(substr_count($leftText, "\n") + 2, substr_count($rightText, "\n") + 2, 5);
                    $bottomEnd  = $bottomStart + 4;
                    $rowHtEach  = max(14.5, ceil(($lineCntMax * 13.5) / 5));
                    for ($rr = $bottomStart; $rr <= $bottomEnd; $rr++) {
                        $sheet->getRowDimension($rr)->setRowHeight($rowHtEach);
                    }
                    $sheet->setCellValue("B{$bottomStart}", $leftText);
                    $sheet->mergeCells("B{$bottomStart}:{$b1EndLet}{$bottomEnd}");
                    $sheet->getStyle("B{$bottomStart}")->getFont()->setSize(8.5);
                    $sheet->getStyle("B{$bottomStart}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setHorizontal(Alignment::HORIZONTAL_LEFT)->setWrapText(true);
                    $sheet->getStyle("B{$bottomStart}:{$b1EndLet}{$bottomEnd}")->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN);

                    $sheet->setCellValue("{$b2StartLet}{$bottomStart}", $rightText);
                    $sheet->mergeCells("{$b2StartLet}{$bottomStart}:{$lastColLet}{$bottomEnd}");
                    $sheet->getStyle("{$b2StartLet}{$bottomStart}")->getFont()->setSize(8.5);
                    $sheet->getStyle("{$b2StartLet}{$bottomStart}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setHorizontal(Alignment::HORIZONTAL_LEFT)->setWrapText(true);
                    $sheet->getStyle("{$b2StartLet}{$bottomStart}:{$lastColLet}{$bottomEnd}")->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN);
                }

                $pageEndRow = $bottomEnd;
            }

            if ($mIdx < $totalMonths - 1) {
                $sheet->setBreak("A{$pageEndRow}", Worksheet::BREAK_ROW);
            }
            $currentRow = $pageEndRow + 2;
        }

        $finalRow = max(1, $currentRow - 2);
        $sheet->getSheetView()->setView(SheetView::SHEETVIEW_PAGE_BREAK_PREVIEW);
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);
        $sheet->getPageSetup()->setHorizontalCentered(true);
        $sheet->getPageSetup()->setVerticalCentered(false);
        $sheet->getPageSetup()->setFitToPage(true);
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight($totalMonths <= 1 ? 1 : 0);
        $sheet->getPageSetup()->setPrintArea("B1:{$lastColLet}{$finalRow}");
        $sheet->getPageMargins()->setTop(0.18)->setRight(0.18)->setLeft(0.18)->setBottom(0.18);
    }
}