<?php
    $isPdf = !empty($isPdf);

    $chk = function (bool $checked): string {
        if ($checked) {
            return '<span class="cb cb-checked">&#10003;</span>';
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>EC-EG-001 - <?= esc($form['document_no']) ?></title>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm 10mm 10mm 10mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: "DejaVu Sans", Arial, Helvetica, sans-serif;
            font-size: 9px;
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
            padding: <?= $isPdf ? '0' : '10mm' ?>;
            <?= $isPdf ? '' : 'box-shadow: 0 2px 10px rgba(0,0,0,0.15);' ?>
        }
        .page-break {
            page-break-before: always;
        }
        .company-name {
            font-size: 11px;
            font-weight: bold;
            margin-bottom: 4px;
        }
        .doc-title {
            text-align: center;
            font-size: 13px;
            font-weight: bold;
            text-decoration: underline;
            margin: 4px 0 8px 0;
        }
        table {
            border-collapse: collapse;
            width: 100%;
        }
        .section-bar {
            font-weight: bold;
            font-size: 9.5px;
            margin-top: 5px;
            margin-bottom: 3px;
        }
        .cb {
            display: inline-block;
            width: 10px;
            height: 10px;
            border: 1px solid #111;
            text-align: center;
            line-height: 9px;
            font-size: 8px;
            vertical-align: middle;
            margin-right: 2px;
        }
        .cb-checked {
            font-weight: bold;
            background: #eef4ff;
        }
        .info-table td {
            padding: 2px 4px;
            vertical-align: middle;
        }
        .info-table .lbl {
            width: 120px;
            font-weight: normal;
        }
        .info-table .colon {
            width: 10px;
            text-align: center;
        }
        .date-box {
            display: inline-block;
            border-bottom: 1px solid #333;
            min-width: 55px;
            text-align: center;
            padding: 0 4px;
        }
        .rec-table th, .rec-table td {
            border: 1px solid #111;
            padding: 1.5px 3px;
            font-size: 8px;
            vertical-align: middle;
        }
        .rec-table th {
            background: #f2f2f2;
            text-align: center;
            font-weight: bold;
        }
        .rec-table td.c-no {
            width: 20px;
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
            height: 22px;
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
            line-height: 1.05;
            font-size: 6.5px;
            text-align: center;
        }
        .stamp-mini .st-hdr {
            font-weight: bold;
            border-bottom: 0.5px solid #0d47a1;
            font-size: 6px;
        }
        .stamp-mini .st-nm {
            font-weight: bold;
            font-size: 6.2px;
        }
        .stamp-mini .st-dt {
            font-size: 5.8px;
        }
        .stamp-sec-head {
            display: inline-block;
            border: 1.5px solid #b71c1c;
            border-radius: 4px;
            padding: 3px 8px;
            color: #b71c1c;
            text-align: center;
            line-height: 1.15;
            margin: 2px auto;
        }
        .stamp-sec-head .st-hdr {
            font-weight: bold;
            font-size: 8px;
            border-bottom: 1px solid #b71c1c;
            margin-bottom: 1px;
        }
        .stamp-sec-head .st-nm {
            font-weight: bold;
            font-size: 8px;
            text-transform: uppercase;
        }
        .stamp-sec-head .st-dt {
            font-size: 7px;
        }
        .impl-box {
            border: 1px solid #111;
            min-height: 44px;
            padding: 4px 6px;
            margin-bottom: 4px;
        }
        .confirm-table td {
            border: 1px solid #111;
            padding: 3px 5px;
            text-align: center;
            vertical-align: middle;
            font-size: 8px;
        }
        .footer-meta {
            margin-top: 8px;
            font-size: 7.5px;
        }
        .footer-meta td {
            border: 1px solid #111;
            padding: 2px 4px;
        }
        .note-small {
            font-size: 7.5px;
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
    <div class="company-name">PT. FOXCONN TECHNOLOGIES INDONESIA</div>
    <div class="doc-title">Implementation Record of Document</div>

    <!-- SECTION I -->
    <table class="info-table">
        <tr>
            <td colspan="3" style="padding-bottom: 4px;">
                <strong>I. Information about document :</strong>
                &nbsp;&nbsp;
                <?= $chk(in_array('QC Plan', $docTypesSelected, true)) ?> QC Plan &nbsp;&nbsp;
                <?= $chk(in_array('Work Instruction', $docTypesSelected, true)) ?> Work Instruction &nbsp;&nbsp;
                <?= $chk(in_array('OPL', $docTypesSelected, true)) ?> OPL &nbsp;&nbsp;
                <?= $chk(in_array('Record/form/LPCS', $docTypesSelected, true)) ?> Record/form/LPCS
            </td>
        </tr>
        <tr>
            <td class="lbl">1. Document No.</td>
            <td class="colon">:</td>
            <td style="border-bottom: 1px solid #555;"><strong><?= esc($form['document_no']) ?></strong></td>
        </tr>
        <tr>
            <td class="lbl">2. Subject</td>
            <td class="colon">:</td>
            <td style="border-bottom: 1px solid #555;"><?= esc($form['subject']) ?></td>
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
                &nbsp;&nbsp; Month : <span class="date-box" style="min-width: 85px;"><?= esc($effParts['m']) ?></span>
                &nbsp;&nbsp; Year : <span class="date-box"><?= esc($effParts['y']) ?></span>
            </td>
        </tr>
        <tr>
            <td class="lbl">5. DRF Date</td>
            <td class="colon">:</td>
            <td>
                Date : <span class="date-box"><?= esc($drfParts['d']) ?></span>
                &nbsp;&nbsp; Month : <span class="date-box" style="min-width: 85px;"><?= esc($drfParts['m']) ?></span>
                &nbsp;&nbsp; Year : <span class="date-box"><?= esc($drfParts['y']) ?></span>
            </td>
        </tr>
        <tr>
            <td colspan="3" style="padding-top: 5px;">
                This document change will also affect the change of the following document :
            </td>
        </tr>
        <tr>
            <td colspan="3" style="padding-left: 14px; padding-bottom: 4px;">
                <?= $chk(in_array('QC Plan', $affectedSelected, true)) ?> QC Plan &nbsp;&nbsp;&nbsp;
                <?= $chk(in_array('Work Instruction', $affectedSelected, true)) ?> Work Instruction &nbsp;&nbsp;&nbsp;
                <?= $chk(in_array('OPL', $affectedSelected, true)) ?> OPL &nbsp;&nbsp;&nbsp;
                <?= $chk(in_array('Record/form/LPCS', $affectedSelected, true)) ?> Record/form/LPCS &nbsp;&nbsp;&nbsp;
                <?= $chk(in_array('None', $affectedSelected, true)) ?> None
            </td>
        </tr>
    </table>

    <!-- SECTION II -->
    <table class="info-table" style="margin-top: 3px;">
        <tr>
            <td style="width: 150px; vertical-align: top;"><strong>II. Method of Socialization :</strong></td>
            <td>
                <div><?= $chk(($form['method'] ?? '') === 'Direct Training') ?> Direct Training (Originator &rarr; Employee)</div>
                <div style="margin-top: 2px;"><?= $chk(($form['method'] ?? '') === 'Sequence Training') ?> Sequence Training (Foreman/Leader &rarr; Employee other working group)</div>
                <div style="margin-top: 2px;">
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

    <div style="margin-top: 5px; font-weight: bold;">
        The below recipients has received socialization and understood the contents of document
    </div>
    <table style="margin: 3px 0;">
        <tr>
            <td style="width: 60%;">
                <strong>Originator / Trainer :</strong>
                <span style="border-bottom: 1px solid #333; display: inline-block; min-width: 180px; padding: 0 4px;">
                    <?= esc($form['trainer_name'] ?? '') ?>
                </span>
            </td>
            <td style="width: 40%;">
                <strong>Date :</strong>
                <span style="border-bottom: 1px solid #333; display: inline-block; min-width: 120px; padding: 0 4px;">
                    <?= !empty($form['socialization_date']) ? date('d F Y', strtotime($form['socialization_date'])) : '' ?>
                </span>
            </td>
        </tr>
    </table>

    <!-- RECIPIENTS TABLE PAGE 1 (1-12 left, 13-24 right) -->
    <table class="rec-table">
        <thead>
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
            <?php for ($i = 0; $i < 12; $i++): ?>
                <?php
                    $left  = $page1Recipients[$i] ?? null;
                    $right = $page1Recipients[$i + 12] ?? null;
                ?>
                <tr>
                    <td class="c-no"><?= $i + 1 ?></td>
                    <td class="c-name"><?= $left ? esc($left['name']) : '' ?></td>
                    <td class="c-emp"><?= $left ? esc($left['emp_no']) : '' ?></td>
                    <td class="c-wg"><?= $left ? esc($left['wg'] ?? '') : '' ?></td>
                    <td class="c-sign"><?= $renderStamp($left) ?></td>

                    <td class="c-no"><?= $i + 13 ?></td>
                    <td class="c-name"><?= $right ? esc($right['name']) : '' ?></td>
                    <td class="c-emp"><?= $right ? esc($right['emp_no']) : '' ?></td>
                    <td class="c-wg"><?= $right ? esc($right['wg'] ?? '') : '' ?></td>
                    <td class="c-sign"><?= $renderStamp($right) ?></td>
                </tr>
            <?php endfor; ?>
        </tbody>
    </table>
    <div class="note-small">* Please continue to 2nd page if the column does not enough.</div>

    <!-- SECTION III -->
    <div class="section-bar">III. Implementation Record</div>
    <div class="impl-box">
        <?= !empty($form['implementation_record']) ? nl2br(esc($form['implementation_record'])) : '&nbsp;' ?>
    </div>

    <table class="confirm-table" style="width: 58%; margin-left: auto;">
        <tr>
            <td style="width: 45%; font-weight: bold; background: #f2f2f2;">Date of Confirmation</td>
            <td style="width: 55%; font-weight: bold; background: #f2f2f2;">Signature of confirmed section</td>
        </tr>
        <tr>
            <td style="height: 46px;">
                <?= !empty($form['confirmed_date']) ? date('d F Y', strtotime($form['confirmed_date'])) : '' ?>
            </td>
            <td style="height: 46px;">
                <?php if (!empty($form['confirmed_at'])): ?>
                    <div class="stamp-sec-head">
                        <div class="st-hdr">CONFIRMED</div>
                        <div class="st-nm"><?= esc($form['confirmed_by_name']) ?></div>
                        <div class="st-dt"><?= date('d/m/Y H:i', strtotime($form['confirmed_at'])) ?></div>
                    </div>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td style="font-style: italic; font-size: 7.5px;">Confirmed section is executor document</td>
            <td style="font-weight: bold;">Section Head</td>
        </tr>
    </table>

    <!-- SECTION IV -->
    <div class="section-bar" style="margin-top: 6px;">IV. Return to Document control section</div>
    <div style="padding-left: 16px; margin-bottom: 4px;">
        Date : <span class="date-box"><?= esc($retParts['d']) ?></span>
        &nbsp;&nbsp; Month : <span class="date-box" style="min-width: 90px;"><?= esc($retParts['m']) ?></span>
        &nbsp;&nbsp; Year : <span class="date-box"><?= esc($retParts['y']) ?></span>
        <?php if (!empty($form['return_doc_control_by_name'])): ?>
            &nbsp;&nbsp; <span style="font-size: 7.5px; color: #1b5e20;"><strong>[RETURNED - <?= esc($form['return_doc_control_by_name']) ?>]</strong></span>
        <?php endif; ?>
    </div>

    <!-- FOOTER EC-EG-001 -->
    <table class="footer-meta">
        <tr>
            <td style="width: 14%;">Doc. No.</td>
            <td style="width: 22%;">: <strong>EC-EG-001</strong></td>
            <td style="width: 14%; text-align: center; background: #f2f2f2;"><strong>DATE</strong></td>
            <td style="width: 18%; text-align: center; background: #f2f2f2;"><strong>MODEL NAME</strong></td>
            <td style="width: 16%; text-align: center; background: #f2f2f2;"><strong>LOT NUMBER</strong></td>
            <td style="width: 16%; text-align: center; background: #f2f2f2;"><strong>REMARKS</strong></td>
        </tr>
        <tr>
            <td>Rev. No</td>
            <td>: 3</td>
            <td rowspan="3" style="text-align: center;"><?= !empty($form['socialization_date']) ? date('d/m/Y', strtotime($form['socialization_date'])) : '' ?></td>
            <td rowspan="3" style="text-align: center;"><?= esc($form['model_name'] ?? '') ?></td>
            <td rowspan="3" style="text-align: center;"><?= esc($form['lot_number'] ?? '') ?></td>
            <td rowspan="3" style="text-align: center;"><?= esc($form['remarks'] ?? '') ?></td>
        </tr>
        <tr>
            <td>Effective Date</td>
            <td>: 7 April 2026</td>
        </tr>
        <tr>
            <td>Page</td>
            <td>: 1 of <?= (int) $totalPages ?></td>
        </tr>
    </table>
</div>

<!-- ===================== CONTINUATION PAGES (IF RECIPIENTS > 24) ===================== -->
<?php foreach ($extraPages as $pageIdx => $chunk): ?>
    <?php $pageNum = $pageIdx + 2; ?>
    <div class="sheet page-break">
        <div class="company-name">PT. FOXCONN TECHNOLOGIES INDONESIA</div>
        <div style="margin: 6px 0 4px 0; font-weight: bold;">
            The below recipients has received socialization and understood the contents of document
        </div>
        <table style="margin: 3px 0 5px 0;">
            <tr>
                <td style="width: 60%;">
                    <strong>Originator / Trainer :</strong>
                    <span style="border-bottom: 1px solid #333; display: inline-block; min-width: 180px; padding: 0 4px;">
                        <?= esc($form['trainer_name'] ?? '') ?>
                    </span>
                </td>
                <td style="width: 40%;">
                    <strong>Date :</strong>
                    <span style="border-bottom: 1px solid #333; display: inline-block; min-width: 120px; padding: 0 4px;">
                        <?= !empty($form['socialization_date']) ? date('d F Y', strtotime($form['socialization_date'])) : '' ?>
                    </span>
                </td>
            </tr>
        </table>

        <table class="rec-table rec-table-p2">
            <thead>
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

        <table class="confirm-table" style="width: 58%; margin-left: auto; margin-top: 8px;">
            <tr>
                <td style="width: 45%; font-weight: bold; background: #f2f2f2;">Date of Confirmation</td>
                <td style="width: 55%; font-weight: bold; background: #f2f2f2;">Signature of confirmed section</td>
            </tr>
            <tr>
                <td style="height: 44px;">
                    <?= !empty($form['confirmed_date']) ? date('d F Y', strtotime($form['confirmed_date'])) : '' ?>
                </td>
                <td style="height: 44px;">
                    <?php if (!empty($form['confirmed_at'])): ?>
                        <div class="stamp-sec-head">
                            <div class="st-hdr">CONFIRMED</div>
                            <div class="st-nm"><?= esc($form['confirmed_by_name']) ?></div>
                            <div class="st-dt"><?= date('d/m/Y H:i', strtotime($form['confirmed_at'])) ?></div>
                        </div>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td style="font-style: italic; font-size: 7.5px;">Confirmed section is executor document</td>
                <td style="font-weight: bold;">Section Head</td>
            </tr>
        </table>

        <table class="footer-meta">
            <tr>
                <td style="width: 14%;">Doc. No.</td>
                <td style="width: 22%;">: <strong>EC-EG-001</strong></td>
                <td style="width: 14%; text-align: center; background: #f2f2f2;"><strong>DATE</strong></td>
                <td style="width: 18%; text-align: center; background: #f2f2f2;"><strong>MODEL NAME</strong></td>
                <td style="width: 16%; text-align: center; background: #f2f2f2;"><strong>LOT NUMBER</strong></td>
                <td style="width: 16%; text-align: center; background: #f2f2f2;"><strong>REMARKS</strong></td>
            </tr>
            <tr>
                <td>Rev. No</td>
                <td>: 3</td>
                <td rowspan="3" style="text-align: center;"><?= !empty($form['socialization_date']) ? date('d/m/Y', strtotime($form['socialization_date'])) : '' ?></td>
                <td rowspan="3" style="text-align: center;"><?= esc($form['model_name'] ?? '') ?></td>
                <td rowspan="3" style="text-align: center;"><?= esc($form['lot_number'] ?? '') ?></td>
                <td rowspan="3" style="text-align: center;"><?= esc($form['remarks'] ?? '') ?></td>
            </tr>
            <tr>
                <td>Effective Date</td>
                <td>: 7 April 2026</td>
            </tr>
            <tr>
                <td>Page</td>
                <td>: <?= $pageNum ?> of <?= (int) $totalPages ?></td>
            </tr>
        </table>
    </div>
<?php endforeach; ?>

</body>
</html>
