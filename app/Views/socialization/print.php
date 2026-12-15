<?php
    $isPdf = !empty($isPdf);

    $chk = function (bool $checked): string {
        if ($checked) {
            return '<span class="cb cb-checked"><span class="cb-mark">&#10004;</span></span>';
        }
        return '<span class="cb">&nbsp;</span>';
    };

    $fmtParts = function (?string $dateStr): array {
        if (empty($dateStr)) {
            return ['d' => '', 'm' => '', 'y' => ''];
        }
        $ts = strtotime($dateStr);
        if (!$ts) {
            return ['d' => '', 'm' => '', 'y' => ''];
        }
        return [
            'd' => date('d', $ts),
            'm' => date('F', $ts),
            'y' => date('Y', $ts),
        ];
    };

    $effParts = $fmtParts($form['effective_date'] ?? null);
    $drfParts = $fmtParts($form['drf_date'] ?? null);
    $retParts = $fmtParts($form['return_doc_control_date'] ?? null);

    $renderStamp = function (?array $rec): string {
        if (!$rec || (int) ($rec['is_signed'] ?? 0) !== 1) {
            return '';
        }
        $shortName = mb_strimwidth((string) $rec['name'], 0, 16, '');
        $dt        = !empty($rec['signed_at']) ? date('d/m/y', strtotime($rec['signed_at'])) : '';
        return '<div class="stamp-mini">'
            . '<div class="st-hdr">SIGNED</div>'
            . '<div class="st-nm">' . esc($shortName) . '</div>'
            . '<div class="st-dt">' . esc($dt) . '</div>'
            . '</div>';
    };

    // Minimal 2 baris pada tabel III. Implementation Record sesuai format asli (Image 3)
    $printImplRows = is_array($implRows ?? null) ? $implRows : [];
    while (count($printImplRows) < 2) {
        $printImplRows[] = ['date' => '', 'model_name' => '', 'lot_number' => '', 'remarks' => ''];
    }

    // Simbol revisi segitiga "4" (embedded base64 agar 100% tampil di Print & Dompdf PDF)
    $rev4ImgPath = FCPATH . 'assets/img/rev4-triangle.png';
    $rev4ImgSrc  = is_file($rev4ImgPath)
        ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($rev4ImgPath))
        : base_url('assets/img/rev4-triangle.png');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>EC-EG-001 - <?= esc($form['document_no']) ?></title>
    <style>
        @page {
            size: A4 portrait;
            margin: 8mm 10mm 8mm 10mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: "DejaVu Sans", Arial, Helvetica, sans-serif;
            font-size: 8.4px;
            color: #111;
            margin: 0;
            padding: <?= $isPdf ? '0' : '14px' ?>;
            background: <?= $isPdf ? '#fff' : '#e9ecef' ?>;
        }
        .no-print {
            text-align: center;
            margin-bottom: 12px;
        }
        .no-print button, .no-print a {
            display: inline-block;
            padding: 7px 14px;
            margin: 0 4px;
            font-size: 12px;
            font-weight: bold;
            text-decoration: none;
            border-radius: 4px;
            cursor: pointer;
            border: 1px solid #333;
            background: #fff;
            color: #111;
        }
        .no-print .btn-print {
            background: #0d6efd;
            color: #fff;
            border-color: #0d6efd;
        }
        .no-print .btn-pdf {
            background: #dc3545;
            color: #fff;
            border-color: #dc3545;
        }
        .sheet {
            background: #fff;
            width: <?= $isPdf ? '100%' : '210mm' ?>;
            margin: 0 auto 14px auto;
            padding: <?= $isPdf ? '0' : '9mm 10mm' ?>;
            <?= $isPdf ? '' : 'box-shadow: 0 2px 10px rgba(0,0,0,0.15);' ?>
        }
        .page-break {
            page-break-before: always;
        }
        .company-name {
            font-size: 10.5px;
            font-weight: bold;
            margin-bottom: 3px;
        }
        .doc-title {
            text-align: center;
            font-size: 12.5px;
            font-weight: bold;
            text-decoration: underline;
            margin: 3px 0 6px 0;
        }
        table {
            border-collapse: collapse;
            width: 100%;
        }
        .section-bar {
            font-weight: bold;
            font-size: 8.8px;
            margin-top: 5px;
            margin-bottom: 2px;
        }
        .cb {
            position: relative;
            display: inline-block;
            width: 10.5px;
            height: 10.5px;
            border: 1.2px solid #111;
            text-align: center;
            line-height: 10px;
            font-size: 8px;
            vertical-align: middle;
            margin-right: 3px;
            overflow: visible;
        }
        .cb-checked {
            background: #ffffff;
        }
        .cb-mark {
            position: absolute;
            top: -4.5px;
            left: 0px;
            font-size: 15px;
            font-weight: bold;
            line-height: 1;
            color: #111;
        }
        .info-table td {
            padding: 1.5px 4px;
            vertical-align: top;
        }
        .info-table .lbl {
            width: 118px;
            white-space: nowrap;
        }
        .info-table .colon {
            width: 10px;
            text-align: center;
        }
        .doc-value-cell {
            border-bottom: 1px solid #555;
            word-wrap: break-word;
            overflow-wrap: break-word;
            line-height: 1.28;
        }
        .doc-value-compact {
            font-size: 7.4px;
            line-height: 1.22;
        }
        .date-box {
            display: inline-block;
            border-bottom: 1px solid #333;
            min-width: 52px;
            text-align: center;
            padding: 0 4px;
        }
        .rec-table th, .rec-table td {
            border: 1px solid #111;
            padding: 1.5px 3px;
            font-size: 7.8px;
            vertical-align: middle;
        }
        .rec-table th {
            background: #f2f2f2;
            text-align: center;
            font-weight: bold;
        }
        .rec-table .meta-row td {
            background: #fff;
            text-align: left;
            padding: 3px 5px;
            font-size: 8px;
        }
        .rec-table td.c-no {
            width: 19px;
            text-align: center;
        }
        .rec-table td.c-name {
            width: 115px;
        }
        .rec-table td.c-emp {
            width: 52px;
            text-align: center;
        }
        .rec-table td.c-wg {
            width: 55px;
            text-align: center;
        }
        .rec-table td.c-sign {
            width: 72px;
            text-align: center;
            height: 19.5px;
        }
        .rec-table-p2 td.c-sign {
            height: 18px;
        }
        .stamp-mini {
            display: inline-block;
            border: 1px solid #0d47a1;
            border-radius: 3px;
            padding: 1px 3px;
            color: #0d47a1;
            line-height: 1.02;
            font-size: 6.2px;
            text-align: center;
        }
        .stamp-mini .st-hdr {
            font-weight: bold;
            border-bottom: 0.5px solid #0d47a1;
            font-size: 5.8px;
        }
        .stamp-mini .st-nm {
            font-weight: bold;
            font-size: 6px;
        }
        .stamp-mini .st-dt {
            font-size: 5.6px;
        }
        .stamp-sec-head {
            display: inline-block;
            border: 1.5px solid #b71c1c;
            border-radius: 4px;
            padding: 2px 7px;
            color: #b71c1c;
            text-align: center;
            line-height: 1.1;
            margin: 1px auto;
        }
        .stamp-sec-head .st-hdr {
            font-weight: bold;
            font-size: 7px;
            border-bottom: 1px solid #b71c1c;
            margin-bottom: 1px;
        }
        .stamp-sec-head .st-nm {
            font-weight: bold;
            font-size: 7.3px;
            text-transform: uppercase;
        }
        .stamp-sec-head .st-dt {
            font-size: 6.4px;
        }
        /* Tabel III. Implementation Record sesuai Image 3 */
        .impl-table th, .impl-table td {
            border: 1px solid #111;
            padding: 3px 5px;
            font-size: 8px;
            vertical-align: middle;
        }
        .impl-table th {
            background: #f2f2f2;
            text-align: center;
            font-weight: bold;
        }
        .impl-table td {
            height: 20px;
        }
        /* Kotak Konfirmasi Section Head sesuai Image 2, 3, 5 */
        .confirm-wrap {
            width: 54%;
            margin-left: auto;
            margin-top: 4px;
        }
        .confirm-outer {
            width: 100%;
            margin-top: 4px;
            border-collapse: collapse;
        }
        .confirm-outer td.confirm-rev-cell {
            width: 46%;
            text-align: right;
            vertical-align: top;
            padding: 3px 12px 0 0;
            border: none;
        }
        .confirm-outer td.confirm-box-cell {
            width: 54%;
            vertical-align: top;
            padding: 0;
            border: none;
        }
        .rev-triangle-img {
            width: 28px;
            height: auto;
            display: inline-block;
        }
        .confirm-table td {
            border: 1px solid #111;
            padding: 2.5px 5px;
            text-align: center;
            vertical-align: middle;
            font-size: 7.8px;
        }
        .confirm-sig-cell {
            height: 44px;
            position: relative;
            vertical-align: middle;
        }
        .sec-head-label {
            font-size: 7.2px;
            font-weight: bold;
            text-align: right;
            margin-top: 2px;
        }
        .confirm-caption {
            font-size: 7.5px;
            margin-top: 2px;
            text-align: left;
        }
        .kop-table {
            width: 100%;
            margin-bottom: 4px;
        }
        .kop-table td {
            vertical-align: top;
            padding: 0;
        }
        .kop-meta {
            width: 195px;
            margin-left: auto;
            font-size: 7.5px;
            border-collapse: collapse;
        }
        .kop-meta td {
            border: 1px solid #111;
            padding: 1.5px 5px;
            vertical-align: middle;
        }
        .kop-meta td.km-lbl {
            width: 72px;
        }
        .kop-meta td.km-col {
            width: 8px;
            text-align: center;
            border-left: none;
            border-right: none;
            padding: 1.5px 1px;
        }
        .kop-meta td.km-val {
            border-left: none;
        }
        .note-small {
            font-size: 7.3px;
            font-style: italic;
            margin-top: 2px;
        }
        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
            .sheet {
                width: 100%;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>

<?php if (!$isPdf): ?>
    <div class="no-print">
        <button type="button" class="btn-print" onclick="window.print()">Print Form (EC-EG-001)</button>
        <a href="<?= base_url('sosialisasi/pdf/' . $form['id']) ?>" class="btn-pdf">Download / Open PDF</a>
        <a href="<?= base_url('sosialisasi/detail/' . $form['id']) ?>">Kembali ke Detail</a>
    </div>
<?php endif; ?>

<!-- ===================== PAGE 1 ===================== -->
<div class="sheet">
    <!-- KOP SURAT: Kiri PT. FOXCONN, Kanan Kotak Doc. No / Rev. No / Effective Date / Page -->
    <table class="kop-table">
        <tr>
            <td style="vertical-align: middle;">
                <div class="company-name" style="margin: 0;">PT. FOXCONN TECHNOLOGIES INDONESIA</div>
            </td>
            <td style="width: 205px;">
                <table class="kop-meta">
                    <tr>
                        <td class="km-lbl">Doc. No.</td>
                        <td class="km-col">:</td>
                        <td class="km-val"><strong>EC-EG-001</strong></td>
                    </tr>
                    <tr>
                        <td class="km-lbl">Rev. No</td>
                        <td class="km-col">:</td>
                        <td class="km-val">4</td>
                    </tr>
                    <tr>
                        <td class="km-lbl">Effective Date</td>
                        <td class="km-col">:</td>
                        <td class="km-val">1 Desember 2026</td>
                    </tr>
                    <tr>
                        <td class="km-lbl">Page</td>
                        <td class="km-col">:</td>
                        <td class="km-val">1 of <?= (int) $totalPages ?></td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
    <div class="doc-title">Implementation Record of Document</div>

    <!-- SECTION I (Image 1) -->
    <table class="info-table">
        <tr>
            <td colspan="3" style="padding-bottom: 3px;">
                <strong>I. Information about document :</strong>
                &nbsp;&nbsp;
                <?= $chk(in_array('QC Plan', $docTypesSelected, true)) ?> QC Plan &nbsp;&nbsp;
                <?= $chk(in_array('Work Instruction', $docTypesSelected, true)) ?> Work Instruction &nbsp;&nbsp;
                <?= $chk(in_array('OPL', $docTypesSelected, true)) ?> OPL &nbsp;&nbsp;
                <?= $chk(in_array('Record/form/LPCS', $docTypesSelected, true)) ?> Record/form/LPCS
            </td>
        </tr>
        <?php
            $docNoStr    = (string) ($form['document_no'] ?? '');
            $subjStr     = (string) ($form['subject'] ?? '');
            $docCompact  = mb_strlen($docNoStr) > 95 ? ' doc-value-compact' : '';
            $subjCompact = mb_strlen($subjStr) > 95 ? ' doc-value-compact' : '';
        ?>
        <tr>
            <td class="lbl">1. Document No.</td>
            <td class="colon">:</td>
            <td class="doc-value-cell<?= $docCompact ?>"><strong><?= esc($docNoStr) ?></strong></td>
        </tr>
        <tr>
            <td class="lbl">2. Subject</td>
            <td class="colon">:</td>
            <td class="doc-value-cell<?= $subjCompact ?>"><?= esc($subjStr) ?></td>
        </tr>
        <tr>
            <td class="lbl">3. Originator</td>
            <td class="colon">:</td>
            <td style="border-bottom: 1px solid #555;"><?= esc($form['originator']) ?></td>
        </tr>
        <tr>
            <td class="lbl">4. Effective Date</td>
            <td class="colon">:</td>
            <td>
                Date : <span class="date-box"><?= esc($effParts['d']) ?></span>
                &nbsp;&nbsp; Month : <span class="date-box" style="min-width: 80px;"><?= esc($effParts['m']) ?></span>
                &nbsp;&nbsp; Year : <span class="date-box"><?= esc($effParts['y']) ?></span>
            </td>
        </tr>
        <tr>
            <td class="lbl">5. DRF Date</td>
            <td class="colon">:</td>
            <td>
                Date : <span class="date-box"><?= esc($drfParts['d']) ?></span>
                &nbsp;&nbsp; Month : <span class="date-box" style="min-width: 80px;"><?= esc($drfParts['m']) ?></span>
                &nbsp;&nbsp; Year : <span class="date-box"><?= esc($drfParts['y']) ?></span>
            </td>
        </tr>
        <tr>
            <td colspan="3" style="padding-top: 4px;">
                This document change will also affect the change of the following document :
            </td>
        </tr>
        <tr>
            <td colspan="3" style="padding-left: 14px; padding-bottom: 3px;">
                <?= $chk(in_array('QC Plan', $affectedSelected, true)) ?> QC Plan &nbsp;&nbsp;&nbsp;
                <?= $chk(in_array('Work Instruction', $affectedSelected, true)) ?> Work Instruction &nbsp;&nbsp;&nbsp;
                <?= $chk(in_array('OPL', $affectedSelected, true)) ?> OPL &nbsp;&nbsp;&nbsp;
                <?= $chk(in_array('Record/form/LPCS', $affectedSelected, true)) ?> Record/form/LPCS &nbsp;&nbsp;&nbsp;
                <?= $chk(in_array('None', $affectedSelected, true)) ?> None
            </td>
        </tr>
    </table>

    <!-- SECTION II (Image 1) -->
    <table class="info-table" style="margin-top: 2px;">
        <tr>
            <td style="width: 145px; vertical-align: top;"><strong>II. Method of Socialization :</strong></td>
            <td>
                <div><?= $chk(($form['method'] ?? '') === 'Direct Training') ?> Direct Training (Originator &rarr; Employee)</div>
                <div style="margin-top: 1.5px;"><?= $chk(($form['method'] ?? '') === 'Sequence Training') ?> Sequence Training (Foreman/Leader &rarr; Employee other working group)</div>
                <div style="margin-top: 1.5px;">
                    <?= $chk(($form['method'] ?? '') === 'Other') ?> Other
                    <?php if (($form['method'] ?? '') === 'Other' && !empty($form['method_other'])): ?>
                        : <span style="border-bottom: 1px solid #333; padding: 0 6px;"><?= esc($form['method_other']) ?></span>
                    <?php else: ?>
                        : _______________________________
                    <?php endif; ?>
                </div>
            </td>
        </tr>
    </table>

    <div style="margin-top: 4px; margin-bottom: 3px; font-weight: bold;">
        The below recipients has received socialization and understood the contents of document
    </div>

    <!-- RECIPIENTS TABLE PAGE 1 (1-10 kiri, 11-20 kanan) -->
    <table class="rec-table">
        <thead>
            <tr class="meta-row">
                <td colspan="5"><strong>Originator / Trainer :</strong> <?= esc($form['trainer_name'] ?? '') ?></td>
                <td colspan="5"><strong>Date :</strong> <?= !empty($form['socialization_date']) ? date('d F Y', strtotime($form['socialization_date'])) : '' ?></td>
            </tr>
            <tr>
                <th>No</th>
                <th>Name</th>
                <th>Empl. No</th>
                <th>WG</th>
                <th>Sign.</th>
                <th>No</th>
                <th>Name</th>
                <th>Empl. No</th>
                <th>WG</th>
                <th>Sign.</th>
            </tr>
        </thead>
        <tbody>
            <?php for ($i = 0; $i < 10; $i++): ?>
                <?php
                    $left  = $page1Recipients[$i] ?? null;
                    $right = $page1Recipients[$i + 10] ?? null;
                ?>
                <tr>
                    <td class="c-no"><?= $i + 1 ?></td>
                    <td class="c-name"><?= $left ? esc($left['name']) : '' ?></td>
                    <td class="c-emp"><?= $left ? esc($left['emp_no']) : '' ?></td>
                    <td class="c-wg"><?= $left ? esc($left['wg'] ?? '') : '' ?></td>
                    <td class="c-sign"><?= $renderStamp($left) ?></td>

                    <td class="c-no"><?= $i + 11 ?></td>
                    <td class="c-name"><?= $right ? esc($right['name']) : '' ?></td>
                    <td class="c-emp"><?= $right ? esc($right['emp_no']) : '' ?></td>
                    <td class="c-wg"><?= $right ? esc($right['wg'] ?? '') : '' ?></td>
                    <td class="c-sign"><?= $renderStamp($right) ?></td>
                </tr>
            <?php endfor; ?>
        </tbody>
    </table>
    <div class="note-small">* Please continue to 2nd page if the column does not enough.</div>

    <!-- CONFIRMATION BLOCK #1 (Image 2): EXECUTOR DOCUMENT + SIMBOL REVISI 4 -->
    <table class="confirm-outer">
        <tr>
            <td class="confirm-rev-cell">
                <img src="<?= $rev4ImgSrc ?>" alt="Rev 4" class="rev-triangle-img">
            </td>
            <td class="confirm-box-cell">
                <table class="confirm-table">
                    <tr>
                        <td style="width: 44%; font-weight: bold; background: #f2f2f2;">Date of Confirmation</td>
                        <td style="width: 56%; font-weight: bold; background: #f2f2f2;">Signature of confirmed section</td>
                    </tr>
                    <tr>
                        <td class="confirm-sig-cell">
                            <?= !empty($form['exec_confirmed_date']) ? date('d F Y', strtotime($form['exec_confirmed_date'])) : '' ?>
                        </td>
                        <td class="confirm-sig-cell">
                            <?php if (!empty($form['exec_confirmed_at'])): ?>
                                <div class="stamp-sec-head">
                                    <div class="st-hdr">CONFIRMED (EXECUTOR)</div>
                                    <div class="st-nm"><?= esc($form['exec_confirmed_by_name']) ?></div>
                                    <div class="st-dt"><?= date('d/m/Y H:i', strtotime($form['exec_confirmed_at'])) ?></div>
                                </div>
                            <?php endif; ?>
                            <div class="sec-head-label">Section Head</div>
                        </td>
                    </tr>
                </table>
                <div class="confirm-caption">Confirmed section is executor document</div>
            </td>
        </tr>
    </table>

    <!-- SECTION III: IMPLEMENTATION RECORD (Image 3: 4-column table DATE | MODEL NAME | LOT NUMBER | REMARKS) -->
    <div class="section-bar">III. Implementation Record</div>
    <table class="impl-table">
        <thead>
            <tr>
                <th style="width: 18%;">DATE</th>
                <th style="width: 28%;">MODEL NAME</th>
                <th style="width: 24%;">LOT NUMBER</th>
                <th style="width: 30%;">REMARKS</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($printImplRows as $ir): ?>
                <tr>
                    <td style="text-align: center;"><?= !empty($ir['date']) ? date('d/m/Y', strtotime($ir['date'])) : '' ?></td>
                    <td><?= esc($ir['model_name'] ?? '') ?></td>
                    <td style="text-align: center;"><?= esc($ir['lot_number'] ?? '') ?></td>
                    <td><?= esc($ir['remarks'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- CONFIRMATION BLOCK #2 (Image 3): ORIGINATOR DOCUMENT -->
    <div class="confirm-wrap">
        <table class="confirm-table">
            <tr>
                <td style="width: 44%; font-weight: bold; background: #f2f2f2;">Date of Confirmation</td>
                <td style="width: 56%; font-weight: bold; background: #f2f2f2;">Signature of confirmed section</td>
            </tr>
            <tr>
                <td class="confirm-sig-cell">
                    <?= !empty($form['confirmed_date']) ? date('d F Y', strtotime($form['confirmed_date'])) : '' ?>
                </td>
                <td class="confirm-sig-cell">
                    <?php if (!empty($form['confirmed_at'])): ?>
                        <div class="stamp-sec-head">
                            <div class="st-hdr">CONFIRMED (ORIGINATOR)</div>
                            <div class="st-nm"><?= esc($form['confirmed_by_name']) ?></div>
                            <div class="st-dt"><?= date('d/m/Y H:i', strtotime($form['confirmed_at'])) ?></div>
                        </div>
                    <?php endif; ?>
                    <div class="sec-head-label">Section Head</div>
                </td>
            </tr>
        </table>
        <div class="confirm-caption">Confirmed section is originator document</div>
    </div>

    <!-- SECTION IV -->
    <div class="section-bar" style="margin-top: 5px;">IV. Return to Document control section</div>
    <div style="padding-left: 16px; margin-bottom: 3px;">
        Date : <span class="date-box"><?= esc($retParts['d']) ?></span>
        &nbsp;&nbsp; Month : <span class="date-box" style="min-width: 85px;"><?= esc($retParts['m']) ?></span>
        &nbsp;&nbsp; Year : <span class="date-box"><?= esc($retParts['y']) ?></span>
        <?php if (!empty($form['return_doc_control_by_name'])): ?>
            &nbsp;&nbsp; <span style="font-size: 7.2px; color: #1b5e20;"><strong>[RETURNED - <?= esc($form['return_doc_control_by_name']) ?>]</strong></span>
        <?php endif; ?>
    </div>
</div>

<!-- ===================== PAGE 2+ (KOP SURAT ATAS + TABEL 1-60 + IMAGE 5 EXECUTOR STAMP) ===================== -->
<?php foreach ($extraPages as $pageIdx => $chunk): ?>
    <?php $pageNum = $pageIdx + 2; ?>
    <div class="sheet page-break">
        <table class="kop-table">
            <tr>
                <td style="vertical-align: middle;">
                    <div class="company-name" style="margin: 0;">PT. FOXCONN TECHNOLOGIES INDONESIA</div>
                </td>
                <td style="width: 205px;">
                    <table class="kop-meta">
                        <tr>
                            <td class="km-lbl">Doc. No.</td>
                            <td class="km-col">:</td>
                            <td class="km-val"><strong>EC-EG-001</strong></td>
                        </tr>
                        <tr>
                            <td class="km-lbl">Rev. No</td>
                            <td class="km-col">:</td>
                            <td class="km-val">4</td>
                        </tr>
                        <tr>
                            <td class="km-lbl">Effective Date</td>
                            <td class="km-col">:</td>
                            <td class="km-val">1 Desember 2026</td>
                        </tr>
                        <tr>
                            <td class="km-lbl">Page</td>
                            <td class="km-col">:</td>
                            <td class="km-val"><?= $pageNum ?> of <?= (int) $totalPages ?></td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
        <div style="margin: 5px 0 4px 0; font-weight: bold;">
            The below recipients has received socialization and understood the contents of document
        </div>

        <!-- IMAGE 4: Bordered Originator/Trainer | Date + Tabel 1-30 kiri, 31-60 kanan -->
        <table class="rec-table rec-table-p2">
            <thead>
                <tr class="meta-row">
                    <td colspan="5"><strong>Originator / Trainer :</strong> <?= esc($form['trainer_name'] ?? '') ?></td>
                    <td colspan="5"><strong>Date :</strong> <?= !empty($form['socialization_date']) ? date('d F Y', strtotime($form['socialization_date'])) : '' ?></td>
                </tr>
                <tr>
                    <th>No</th>
                    <th>Name</th>
                    <th>Empl. No</th>
                    <th>WG</th>
                    <th>Sign.</th>
                    <th>No</th>
                    <th>Name</th>
                    <th>Empl. No</th>
                    <th>WG</th>
                    <th>Sign.</th>
                </tr>
            </thead>
            <tbody>
                <?php for ($i = 0; $i < 30; $i++): ?>
                    <?php
                        $left  = $chunk[$i] ?? null;
                        $right = $chunk[$i + 30] ?? null;
                    ?>
                    <tr>
                        <td class="c-no"><?= $i + 1 ?></td>
                        <td class="c-name"><?= $left ? esc($left['name']) : '' ?></td>
                        <td class="c-emp"><?= $left ? esc($left['emp_no']) : '' ?></td>
                        <td class="c-wg"><?= $left ? esc($left['wg'] ?? '') : '' ?></td>
                        <td class="c-sign"><?= $renderStamp($left) ?></td>

                        <td class="c-no"><?= $i + 31 ?></td>
                        <td class="c-name"><?= $right ? esc($right['name']) : '' ?></td>
                        <td class="c-emp"><?= $right ? esc($right['emp_no']) : '' ?></td>
                        <td class="c-wg"><?= $right ? esc($right['wg'] ?? '') : '' ?></td>
                        <td class="c-sign"><?= $renderStamp($right) ?></td>
                    </tr>
                <?php endfor; ?>
            </tbody>
        </table>

        <!-- IMAGE 5: Otomatis timpa/mirror stempel Section Head Executor dari Halaman 1 -->
        <table class="confirm-outer" style="margin-top: 8px;">
            <tr>
                <td class="confirm-rev-cell">
                    <img src="<?= $rev4ImgSrc ?>" alt="Rev 4" class="rev-triangle-img">
                </td>
                <td class="confirm-box-cell">
                    <table class="confirm-table">
                        <tr>
                            <td style="width: 44%; font-weight: bold; background: #f2f2f2;">Date of Confirmation</td>
                            <td style="width: 56%; font-weight: bold; background: #f2f2f2;">Signature of confirmed section</td>
                        </tr>
                        <tr>
                            <td class="confirm-sig-cell">
                                <?= !empty($form['exec_confirmed_date']) ? date('d F Y', strtotime($form['exec_confirmed_date'])) : '' ?>
                            </td>
                            <td class="confirm-sig-cell">
                                <?php if (!empty($form['exec_confirmed_at'])): ?>
                                    <div class="stamp-sec-head">
                                        <div class="st-hdr">CONFIRMED (EXECUTOR)</div>
                                        <div class="st-nm"><?= esc($form['exec_confirmed_by_name']) ?></div>
                                        <div class="st-dt"><?= date('d/m/Y H:i', strtotime($form['exec_confirmed_at'])) ?></div>
                                    </div>
                                <?php endif; ?>
                                <div class="sec-head-label">Section Head</div>
                            </td>
                        </tr>
                    </table>
                    <div class="confirm-caption">Confirmed section is executor document</div>
                </td>
            </tr>
        </table>
    </div>
<?php endforeach; ?>

</body>
</html>
