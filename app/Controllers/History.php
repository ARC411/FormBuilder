<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\InputModel;
use App\Models\StartupModel;
use App\Models\ProductionModel;
use App\Models\ForegoingModel;
use App\Models\EmpModel;
use App\Models\FormRevisionModel;
use App\Models\FormParameterModel;
use App\Libraries\PdfGenerator;
use App\Libraries\ExcelGenerator;

class History extends BaseController
{
    protected $session;
    protected $InputModel;
    protected $ProductionModel;
    protected $StartupModel;
    protected $ForegoingModel;
    protected $EmpModel;
    protected $formRevModel;
    protected $formParamModel;

    public function __construct()
    {
        date_default_timezone_set('Asia/Jakarta');
        $this->InputModel      = new InputModel();
        $this->ProductionModel = new ProductionModel();
        $this->StartupModel    = new StartupModel();
        $this->ForegoingModel  = new ForegoingModel();
        $this->EmpModel        = new EmpModel();
        $this->formRevModel    = new FormRevisionModel();
        $this->formParamModel  = new FormParameterModel();
        $this->session         = \Config\Services::session();
    }

    public function index(): string
    {
        error_reporting(0);
        try {
            (new \App\Libraries\LongHolidayService())->syncDueHolidays();
        } catch (\Throwable $e) {
            log_message('error', 'History::index syncDueHolidays error: ' . $e->getMessage());
        }
        $data = ['title' => 'History | Startup Management'];
        return view('history', $data);
    }

    // 1. AJAX Endpoint: Ambil Daftar Versi Revisi untuk Dropdown di History
    public function getRevisions()
    {
        $processCode = trim((string)$this->request->getGet('process'));
        $docType     = trim((string)$this->request->getGet('type'));

        if (!$processCode || $processCode === '-') {
            return $this->response->setJSON([]);
        }

        $revisions = $this->ensureProcessRevisions($processCode, $docType);
        return $this->response->setJSON($revisions);
    }

    // 2. AJAX Endpoint: Render Tabel History Berdasarkan Versi Revisi Terpilih
    public function getDataTable()
    {
        $typeProcess = trim((string)$this->request->getGet('typeProcess'));
        $process     = trim((string)$this->request->getGet('process'));
        $device      = trim((string)$this->request->getGet('device'));
        $dateStart   = trim((string)$this->request->getGet('dateStart'));
        $dateEnd     = trim((string)$this->request->getGet('dateEnd'));
        $model       = trim((string)($this->request->getGet('model') ?? ''));
        $lotno       = trim((string)($this->request->getGet('lotno') ?? ''));
        $machno      = $this->request->getGet('machno') === 'null' ? '' : trim((string)($this->request->getGet('machno') ?? ''));
        $revisi      = trim((string)($this->request->getGet('revisi') ?? ''));
        $weeklyId    = $this->request->getGet('weekly_id');

        if (!$process || !$typeProcess) {
            return '';
        }

        try {
            (new \App\Libraries\LongHolidayService())->syncDueHolidays();
        } catch (\Throwable $e) {
            log_message('error', 'History::getDataTable syncDueHolidays error: ' . $e->getMessage());
        }

        $context = $this->resolveExportContext($typeProcess, $process, $device, $dateStart, $dateEnd, $model, $lotno, $machno, $weeklyId, $revisi, false);
        $filters = [
            'dateStart' => $dateStart,
            'dateEnd'   => $dateEnd,
            'model'     => $model,
            'lotno'     => $lotno,
            'machno'    => $machno,
            'weeklyId'  => $weeklyId,
            'revisi'    => $revisi,
        ];
        $built = $this->buildMultiPageEntries($context, $filters, false);
        if (empty($built['is_multi_page'])) {
            return (string)($built['pages'][0]['html'] ?? '');
        }

        $mpCfg      = $built['multi_page_cfg'] ?? [];
        $excelMode  = (string)($mpCfg['excel_mode'] ?? 'same_sheet');
        $modeBadge  = ($excelMode === 'separate_sheet')
            ? '<span class="badge bg-info text-dark"><i class="fas fa-folder-open me-1"></i>Export Excel: Tab / Sheet Berbeda</span>'
            : '<span class="badge bg-warning text-dark"><i class="fas fa-file-excel me-1"></i>Export Excel: 1 Sheet (Atas–Bawah + Page Break)</span>';

        $totalWebPages = count($built['pages']);
        $outHtml = '<div id="' . esc($process) . '" class="multi-page-history-wrap">';
        foreach ($built['pages'] as $pg) {
            $pNum   = (int)($pg['page_num'] ?? 1);
            $pLbl   = trim((string)($pg['label'] ?? ('Hal ' . $pNum)));
            $pDesc  = trim((string)($pg['source_desc'] ?? ''));
            $isLink = (($pg['source_kind'] ?? '') === 'linked');
            $hdrBg  = $isLink ? 'bg-primary text-white' : 'bg-dark text-white';
            $icon   = $isLink ? 'fa-link text-warning' : 'fa-file-alt text-warning';
            $mtCls  = ($pNum > 1) ? 'mt-4 pt-2 border-top border-2 border-secondary ' : '';

            $outHtml .= '<div class="multi-page-section ' . $mtCls . '">'
                . '<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 px-3 py-2 mb-2 ' . $hdrBg . ' rounded shadow-sm small">'
                . '<div><i class="fas ' . $icon . ' me-1"></i> <b>Halaman ' . $pNum . ' dari ' . $totalWebPages . '</b> &mdash; ' . esc($pLbl)
                . ($pDesc !== '' ? ' <span class="text-white-50">(' . esc($pDesc) . ')</span>' : '')
                . '</div>'
                . '<div>' . $modeBadge . '</div>'
                . '</div>'
                . (string)($pg['html'] ?? '')
                . '</div>';
        }
        $outHtml .= '</div>';

        return $outHtml;
    }

    private function safeSegment($value): string
    {
        $value = trim((string) $value);
        if ($value === '' || !preg_match('/^[A-Za-z0-9_-]+$/', $value)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        return $value;
    }

    public function dataForegoing()
    {
        $req    = $this->request;
        $dStart = $req->getGet('dateStart');
        $dEnd   = $req->getGet('dateEnd');
        $dev    = $this->safeSegment($req->getGet('device'));
        $proc   = $this->safeSegment($req->getGet('process'));

        $viewPath = "layout/{$dev}/history/foregoing/{$proc}";
        if (!is_file(APPPATH . 'Views/' . $viewPath . '.php')) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $alldata = $this->ForegoingModel->getAll($dStart, $dEnd, $dev, $proc);

        $data = [
            'title'   => 'History | Startup Management',
            'alldata' => $alldata,
        ];
        return view($viewPath, $data);
    }

    public function foregoingByNumber($number)
    {
        $rows = $this->ForegoingModel->getByNumber($number);
        if (empty($rows)) {
            return "Data tidak ditemukan.";
        }

        $machno       = !empty($rows[0]['machno']) ? esc($rows[0]['machno']) : '';
        $machnoHidden = '<input type="hidden" id="detail-machno" value="' . $machno . '">';

        try {
            $fb = new \App\Controllers\FormBuilder();
            return $machnoHidden . $fb->renderDetailTableByRows($rows[0]['process'], 'foregoing', $rows);
        } catch (\Throwable $e) {
            $dev      = $this->safeSegment($rows[0]['device'] ?? '');
            $proc     = $this->safeSegment($rows[0]['process'] ?? '');
            $viewPath = "layout/{$dev}/history/foregoing/{$proc}";
            if (!is_file(APPPATH . 'Views/' . $viewPath . '.php')) {
                return $machnoHidden . "<div class='alert alert-warning mb-0'>Tampilan detail untuk proses ini belum tersedia.</div>";
            }
            return $machnoHidden . view($viewPath, ['alldata' => $rows]);
        }
    }

    private function getProsesInfo(string $processCode): array
    {
        $db  = \Config\Database::connect();
        $row = $db->table('proses')
            ->where('process_code', $processCode)
            ->get()
            ->getRowArray();
        return $row ?: [];
    }

    private function getDeviceInfo(string $deviceCode): array
    {
        $db  = \Config\Database::connect();
        $row = $db->table('device')
            ->where('code', $deviceCode)
            ->get()
            ->getRowArray();
        return $row ?: [];
    }

    private function ensureProcessRevisions(string $processCode, string $docType = ''): array
    {
        if (empty($docType)) {
            $parts    = explode('-', strtolower($processCode));
            $typeKode = $parts[1] ?? 'p';
            $docType  = ($typeKode === 's') ? 'startup' : (($typeKode === 'f') ? 'foregoing' : 'production');
        }

        $revisions = $this->formRevModel->where('process_code', $processCode)->orderBy('id', 'DESC')->findAll();
        if (empty($revisions)) {
            $prosesInfo = $this->getProsesInfo($processCode);
            if (empty($prosesInfo)) {
                return [];
            }
            $revDefault = $prosesInfo['revisi'] ?? '0';
            $this->formRevModel->protect(false)->insert([
                'process_code'  => $processCode,
                'revisi'        => (string)$revDefault,
                'kategori_form' => $docType,
                'created_at'    => date('Y-m-d H:i:s')
            ]);
            $revisions = $this->formRevModel->where('process_code', $processCode)->orderBy('id', 'DESC')->findAll();
        }
        return $revisions;
    }

    private function buildTree(array $elements, $parentId = null): array
    {
        $branch = [];
        foreach ($elements as $element) {
            if ($element['parent_id'] == $parentId) {
                $children = $this->buildTree($elements, $element['id']);
                $element['children'] = $children ?: [];
                $branch[] = $element;
            }
        }
        return $branch;
    }

    /**
     * KUNCI DATA: Mencegah data revisi lama tampil di revisi baru
     */
    private function filterDataByRevisi(array $alldata, string $selectedRevisi, bool $includeEmptyLegacy = false): array
    {
        if (empty($alldata) || $selectedRevisi === '' || strtoupper($selectedRevisi) === 'ALL') {
            return $alldata;
        }

        $filtered = [];
        $selInt   = is_numeric($selectedRevisi) ? (int)$selectedRevisi : null;

        foreach ($alldata as $row) {
            $rowRev = isset($row['revisi']) ? trim((string)$row['revisi']) : '';

            // Jika revisi kosong, HANYA boleh muncul jika yang dibuka adalah revisi paling awal/pertama
            if ($rowRev === '' || $rowRev === '-' || $rowRev === '0') {
                if ($includeEmptyLegacy && ($selInt === 0 || $selInt === 1 || $selectedRevisi === '00' || $selectedRevisi === '01')) {
                    $filtered[] = $row;
                }
                continue;
            }

            if ($selInt !== null && is_numeric($rowRev) && (int)$rowRev === $selInt) {
                $filtered[] = $row;
            } elseif (strcasecmp($rowRev, $selectedRevisi) === 0) {
                $filtered[] = $row;
            }
        }

        return $filtered;
    }

    private function resolveExportContext(
        string $typeProcess,
        string $process,
        string $device,
        string $dateStart,
        string $dateEnd,
        string $model = '',
        string $lotno = '',
        string $machno = '',
        $weeklyIdParam = null,
        string $selectedRevisi = '',
        bool $forExport = true
    ): array {
        $weeklyId       = (int) $weeklyIdParam;
        $isWeeklyExport = ($weeklyId > 0);
        $alldata = [];
        if ($typeProcess === 'production') {
            if ($weeklyId > 0) {
                // Export 1 lembar (batch weekly_id) -> sama persis dengan halaman detail_production
                $alldata = $this->ProductionModel->getByWeeklyId($weeklyId);
            } else {
                $alldata = $this->ProductionModel->getAll(
                    $dateStart,
                    $dateEnd,
                    $process,
                    $model,
                    $lotno,
                    $machno
                );
            }
        } elseif ($typeProcess === 'foregoing') {
            $alldata = $this->ForegoingModel->getAll(
                $dateStart,
                $dateEnd,
                $device,
                $process,
                $model,
                $lotno,
                $machno,
                $selectedRevisi
            );
        } else {
            if ($weeklyId > 0) {
                $wModelTmp = new \App\Models\WeeklyApprovalModel();
                $wRecTmp   = $wModelTmp->find($weeklyId);
                $wStartTmp = $wRecTmp['period_start'] ?? ($dateStart ? date('Y-m-d', strtotime($dateStart)) : '');
                $wEndTmp   = $wRecTmp['period_end'] ?? ($dateEnd ? date('Y-m-d', strtotime($dateEnd)) : '');
                $alldata   = $this->StartupModel->getWeeklyChecksheetData(
                    $weeklyId,
                    $device,
                    $process,
                    $machno,
                    $wStartTmp,
                    $wEndTmp
                );
            } else {
                $alldata = $this->StartupModel->getAll(
                    $dateStart,
                    $dateEnd,
                    $device,
                    $process,
                    $model,
                    $lotno,
                    $machno,
                    $selectedRevisi
                );
            }
        }

        // Ambil daftar revisi Form Builder untuk proses ini
        $revisionsList = $this->ensureProcessRevisions($process, $typeProcess);
        $activeRevRow  = $revisionsList[0] ?? null;
        $oldestRevRow  = !empty($revisionsList) ? end($revisionsList) : null;

        if ($selectedRevisi !== '' && strtoupper($selectedRevisi) !== 'ALL') {
            foreach ($revisionsList as $revItem) {
                if (
                    strcasecmp((string)$revItem['revisi'], $selectedRevisi) === 0 ||
                    (is_numeric($revItem['revisi']) && is_numeric($selectedRevisi) && (int)$revItem['revisi'] === (int)$selectedRevisi)
                ) {
                    $activeRevRow = $revItem;
                    break;
                }
            }
        }

        $targetRevToFilter   = ($selectedRevisi !== '' && strtoupper($selectedRevisi) !== 'ALL')
            ? $selectedRevisi
            : (string)($activeRevRow['revisi'] ?? '');
        $isOldestOrSingleRev = (count($revisionsList) <= 1) || ($activeRevRow && $oldestRevRow && $activeRevRow['id'] == $oldestRevRow['id']);
        $alldata             = array_values($this->filterDataByRevisi($alldata, $targetRevToFilter, $isOldestOrSingleRev));

        $latestDate   = 0;
        $namaApprover = '';

        foreach ($alldata as &$row) {
            $rowDate = 0;
            if (!empty($row['created_at'])) {
                $rowDate = strtotime($row['created_at']);
            } elseif (!empty($row['date'])) {
                $rowDate = strtotime($row['date']);
            }
            if ($rowDate > $latestDate) {
                $latestDate = $rowDate;
            }

            if ($namaApprover === '') {
                $spvVal = trim((string)($row['supervisor'] ?? ''));
                $ldrVal = trim((string)($row['leader'] ?? ''));
                $frmVal = trim((string)($row['foreman'] ?? ''));

                if ($spvVal !== '' && $spvVal !== '-') {
                    $namaApprover = $spvVal . "\n(Supervisor)";
                } elseif ($ldrVal !== '' && $ldrVal !== '-') {
                    $namaApprover = $ldrVal . "\n(Leader)";
                } elseif ($frmVal !== '' && $frmVal !== '-') {
                    $namaApprover = $frmVal . "\n(Foreman)";
                }
            }

            if ($typeProcess === 'production') {
                $emp2Check  = trim((string)($row['empid2'] ?? ''));
                $name2Check = trim((string)($row['name2'] ?? ''));
                $noOpFinish = (($emp2Check === '' || $emp2Check === '-') && ($name2Check === '' || $name2Check === '-'));
                if ($noOpFinish) {
                    $row['empid2'] = '-';
                    $row['name2']  = '-';
                    $row['shift2'] = '-';
                    $row['group2'] = '-';
                    $row['par009'] = '-';
                    $row['par010'] = '-';
                }
            }

            foreach ($row as $key => $value) {
                if ($value === null || trim((string)$value) === '') {
                    $row[$key] = '-';
                }
            }
        }
        unset($row);

        $prosesInfo    = $this->getProsesInfo($process);
        $deviceInfo    = $this->getDeviceInfo($device);
        $namaProduk    = $deviceInfo['name'] ?? strtoupper($device);
        $namaProsesRaw = $prosesInfo['name'] ?? strtoupper($process);

        if ($typeProcess === 'production') {
            $pattern     = '/^(Production\s+Process\s+Control\s+Sheet|Production\s+Control\s+Sheet|Produciton\s+Control\s+Sheet\s+of|Produciton\s+Control\s+Sheet)\s*/i';
            $cleanName   = trim(preg_replace($pattern, '', $namaProsesRaw));
            $judulProses = 'Production Process Control Sheet ' . $cleanName;
        } elseif ($typeProcess === 'startup' || $typeProcess === 'startup_horizontal') {
            $cleanName   = trim(preg_replace('/\s*Start\s*Up\s*Check\s*Sheet.*$/i', '', $namaProsesRaw));
            $judulProses = $cleanName . ' Start Up Check Sheet';
        } elseif ($typeProcess === 'foregoing') {
            $cleanName   = trim(preg_replace('/^(Foregoing\s+Check\s+Sheet\s+of|Foregoing\s+Check\s+Sheet|Foregoing)\s+/i', '', $namaProsesRaw));
            $cleanName   = trim(preg_replace('/\s*Foregoing\s*Check\s*Sheet.*$/i', '', $cleanName));
            $judulProses = $cleanName . ' Foregoing Check Sheet';
        } else {
            $judulProses = $namaProsesRaw;
        }

        $procParts    = explode('-', $process);
        $fallbackCode = strtoupper($procParts[2] ?? '001');
        $noDok        = $prosesInfo['docno'] ?? ('FF-' . $fallbackCode . '-001');

        $activeRevNum = $activeRevRow['revisi'] ?? (!empty($prosesInfo['revisi']) ? $prosesInfo['revisi'] : '0');
        if ($selectedRevisi !== '' && strtoupper($selectedRevisi) !== 'ALL') {
            $activeRevNum = $selectedRevisi;
        }
        $revisi = str_pad((string)$activeRevNum, 2, '0', STR_PAD_LEFT);

        $docParts = explode('-', $noDok);
        if (count($docParts) >= 4) {
            $docParts[count($docParts) - 1] = $revisi;
            $noDok = implode('-', $docParts);
        }

        $isValidMach = ($machno !== '' && $machno !== 'null' && $machno !== 'ALL');
        $machNo      = $isValidMach ? strtoupper($machno) : 'ALL MACHINES';
        $nama_mesin  = $machNo;

        $histCfgForMach = \App\Libraries\StartupHistoryConfig::resolve($activeRevRow ?? null, $typeProcess);
        if (!$isValidMach) {
            $machPartPreview = \App\Libraries\StartupHistoryConfig::partitionRowsByMachine(
                $alldata,
                $histCfgForMach,
                $typeProcess,
                ''
            );
            if (!empty($machPartPreview['effective_mach'])) {
                $machNo     = (string)$machPartPreview['effective_mach'];
                $nama_mesin = $machNo;
            }
        }

        $tglBerlaku = '-';
        $bulanIndo  = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        if ($latestDate > 0) {
            $mIdx       = (int)date('n', $latestDate) - 1;
            $tglBerlaku = date('d', $latestDate) . ' ' . $bulanIndo[$mIdx] . ' ' . date('Y', $latestDate);
        } elseif (!empty($prosesInfo['berlaku']) && $prosesInfo['berlaku'] !== '0000-00-00') {
            $ts         = strtotime($prosesInfo['berlaku']);
            $mIdx       = (int)date('n', $ts) - 1;
            $tglBerlaku = date('d', $ts) . ' ' . $bulanIndo[$mIdx] . ' ' . date('Y', $ts);
        }

        $weeklyInfo = null;
        try {
            $weeklyId = (int) ($this->request->getGet('weekly_id') ?? 0);
            if ($weeklyId <= 0 && !empty($weeklyIdParam)) {
                $weeklyId = (int) $weeklyIdParam;
            }

            if ($typeProcess === 'startup') {
                $weeklyModel = new \App\Models\WeeklyApprovalModel();
                if ($weeklyId <= 0 && !empty($alldata)) {
                    foreach ($alldata as $r) {
                        if (!empty($r['weekly_id']) && $r['weekly_id'] !== '-') {
                            $weeklyId = (int) $r['weekly_id'];
                            break;
                        }
                    }
                }
                if ($weeklyId > 0) {
                    $weeklyInfo = $weeklyModel->find($weeklyId);
                }

                if (!$weeklyInfo) {
                    $refDate      = '';
                    $firstCreated = $alldata[0]['created_at'] ?? '';
                    if (!empty($firstCreated) && $firstCreated !== '-') {
                        $refDate = $firstCreated;
                    } elseif (!empty($dateStart)) {
                        $refDate = $dateStart;
                    } elseif (!empty($dateEnd)) {
                        $refDate = $dateEnd;
                    }

                    if (!empty($refDate)) {
                        $refYmd = !empty($alldata[0]) ? getRecordWorkDate($alldata[0], 'Y-m-d') : date('Y-m-d', strtotime($refDate));
                        $blk    = getMonthlyWeeklyPeriod($refYmd !== '-' ? $refYmd : null);
                        $pStart = $blk['period_start'];
                        $pEnd   = $blk['period_end'];

                        $weeklyInfo = $weeklyModel->where('period_start', $pStart)
                            ->where('period_end', $pEnd)
                            ->where('device', null)
                            ->first();

                        if (!$weeklyInfo) {
                            $weeklyInfo = $weeklyModel->where('period_start', $pStart)
                                ->where('period_end', $pEnd)
                                ->orderBy('id', 'DESC')
                                ->first();
                        }
                    }
                }
            } elseif ($typeProcess === 'production') {
                $weeklyModel    = new \App\Models\WeeklyApprovalModel();
                $targetWeeklyId = ($weeklyId > 0) ? $weeklyId : null;
                if (!$targetWeeklyId && !empty($alldata)) {
                    foreach ($alldata as $r) {
                        if (!empty($r['weekly_id']) && $r['weekly_id'] !== '-') {
                            $targetWeeklyId = (int) $r['weekly_id'];
                            break;
                        }
                    }
                }
                if ($targetWeeklyId) {
                    $weeklyInfo = $weeklyModel->find($targetWeeklyId);
                    $weeklyId   = $targetWeeklyId;
                }
            }

            if ($weeklyInfo && $weeklyId <= 0) {
                $weeklyId = (int) ($weeklyInfo['id'] ?? 0);
            }

            // Integrasi Status Approval Khusus Dokumen (weekly_document_approvals)
            $actualDevice  = !empty($device) ? $device : ($alldata[0]['device'] ?? '');
            $actualProcess = !empty($process) ? $process : ($alldata[0]['process'] ?? '');
            $actualMach    = ($machno !== '' && $machno !== 'ALL' && $machno !== 'null' && $machno !== '-') ? $machno : ($alldata[0]['machno'] ?? '');

            if ($weeklyId > 0 && !empty($actualDevice) && !empty($actualProcess)) {
                $docModel = new \App\Models\WeeklyDocumentApprovalModel();
                $docApproval = $docModel->getDocApproval($weeklyId, $actualDevice, $actualProcess, $actualMach);
                if (!$docApproval && ($actualMach === '-' || $actualMach === '' || $actualMach === 'null')) {
                    $docApproval = $docModel->getDocApproval($weeklyId, $actualDevice, $actualProcess, '');
                    if (!$docApproval) {
                        $docApproval = $docModel->getDocApproval($weeklyId, $actualDevice, $actualProcess, '-');
                    }
                }
                if (!$docApproval && $actualMach !== '') {
                    $docApproval = $docModel->getDocApproval($weeklyId, $actualDevice, $actualProcess, '');
                }

                if ($docApproval) {
                    if (!$weeklyInfo) {
                        $weeklyInfo = [
                            'id'                  => $weeklyId,
                            'status_qc'           => $docApproval['status_qc'] ?? 'Pending',
                            'approver_qc'         => $docApproval['approver_qc'] ?? null,
                            'date_qc'             => $docApproval['date_qc'] ?? null,
                            'status_production'   => $docApproval['status_production'] ?? 'Pending',
                            'approver_production' => $docApproval['approver_production'] ?? null,
                            'date_production'     => $docApproval['date_production'] ?? null,
                        ];
                    } else {
                        if (in_array(strtolower((string)($docApproval['status_qc'] ?? '')), ['approve', 'approved'])) {
                            $weeklyInfo['status_qc']   = $docApproval['status_qc'];
                            $weeklyInfo['approver_qc'] = $docApproval['approver_qc'];
                            $weeklyInfo['date_qc']     = $docApproval['date_qc'];
                        }
                        if (in_array(strtolower((string)($docApproval['status_production'] ?? '')), ['approve', 'approved'])) {
                            $weeklyInfo['status_production']   = $docApproval['status_production'];
                            $weeklyInfo['approver_production'] = $docApproval['approver_production'];
                            $weeklyInfo['date_production']     = $docApproval['date_production'];
                        }
                    }
                }
            }

            if ($weeklyInfo) {
                if (!empty($weeklyInfo['approver_qc'])) {
                    $resQc = \App\Libraries\StartupHistoryConfig::resolveEmpId((string) $weeklyInfo['approver_qc']);
                    if ($resQc !== '') {
                        $weeklyInfo['approver_qc'] = $resQc;
                    }
                }
                if (!empty($weeklyInfo['approver_production'])) {
                    $resProd = \App\Libraries\StartupHistoryConfig::resolveEmpId((string) $weeklyInfo['approver_production']);
                    if ($resProd !== '') {
                        $weeklyInfo['approver_production'] = $resProd;
                    }
                }
            }
        } catch (\Throwable $e) {
            $weeklyInfo = null;
        }

        $rawAlldataBeforeWsf = $alldata;
        $wsfSlots      = [];
        $wsfRowsPerSub = 1;
        if ($typeProcess === 'startup') {
            $histCfgTmp  = \App\Libraries\StartupHistoryConfig::normalize($activeRevRow['history_config'] ?? null, 'startup');
            $histModeTmp = $histCfgTmp['template_mode'] ?? ($histCfgTmp['mode'] ?? 'default');
            $skipWsf     = in_array($histModeTmp, ['monthly_1x', 'monthly_shift', 'horizontal_custom'], true);

            if (!$skipWsf && !empty($activeRevRow['id'])) {
                $splitAbcCnt = $this->formParamModel
                    ->where('revision_id', $activeRevRow['id'])
                    ->where('shift_rule', 'split_abc')
                    ->countAllResults();
                if ($splitAbcCnt > 0) {
                    $skipWsf = true;
                }
            }

            if (!$skipWsf && ($forExport || (trim($model) === '' && trim($lotno) === ''))) {
                $viewFilePath = APPPATH . 'Views/layout/' . $device . '/history/' . $typeProcess . '/' . $process . '.php';
                if ($isWeeklyExport && !empty($weeklyInfo['period_start']) && !empty($weeklyInfo['period_end'])) {
                    $formatted = \App\Libraries\WeeklyStartupFormatter::prepare(
                        $alldata,
                        $weeklyInfo['period_start'],
                        $weeklyInfo['period_end'],
                        $viewFilePath,
                        $forExport
                    );
                    $alldata       = $formatted['display_rows'];
                    $wsfSlots      = $formatted['slots'];
                    $wsfRowsPerSub = $formatted['rows_per_submission'];
                } else {
                    $tsStart = !empty($dateStart) ? strtotime($dateStart) : false;
                    $tsEnd   = !empty($dateEnd) ? strtotime($dateEnd) : false;
                    if ($tsStart && $tsEnd && $tsEnd >= $tsStart) {
                        $startYmd = date('Y-m-d', $tsStart);
                        $endYmd   = date('Y-m-d', $tsEnd);
                        $diffDays = (int) floor((strtotime($endYmd) - strtotime($startYmd)) / 86400) + 1;
                        if ($forExport || $diffDays <= 93) {
                            $formatted = \App\Libraries\WeeklyStartupFormatter::prepareDateRange(
                                $alldata,
                                $startYmd,
                                $endYmd,
                                $viewFilePath,
                                $forExport
                            );
                            $alldata       = $formatted['display_rows'];
                            $wsfSlots      = $formatted['slots'];
                            $wsfRowsPerSub = $formatted['rows_per_submission'];
                        }
                    }
                }
            }
        }

        return compact(
            'alldata',
            'rawAlldataBeforeWsf',
            'namaProduk',
            'judulProses',
            'noDok',
            'machNo',
            'nama_mesin',
            'prosesInfo',
            'typeProcess',
            'process',
            'device',
            'tglBerlaku',
            'namaApprover',
            'revisi',
            'weeklyInfo',
            'activeRevRow',
            'dateStart',
            'dateEnd',
            'wsfSlots',
            'wsfRowsPerSub'
        );
    }

    /**
     * Muat (atau auto-reparse) struktur treeParams milik revisi aktif pada $context.
     */
    private function loadRevisionTreeForContext(array &$context): array
    {
        $process      = (string)($context['process'] ?? '');
        $typeProcess  = (string)($context['typeProcess'] ?? 'production');
        $activeRevRow = $context['activeRevRow'] ?? null;

        if (!$activeRevRow && $process !== '') {
            $revs                    = $this->ensureProcessRevisions($process, $typeProcess);
            $activeRevRow            = $revs[0] ?? null;
            $context['activeRevRow'] = $activeRevRow;
        }

        if (!$activeRevRow) {
            return [];
        }

        $rawParams = $this->formParamModel
            ->where('revision_id', $activeRevRow['id'])
            ->orderBy('urutan', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();

        $needsReparse = empty($rawParams);
        if (!$needsReparse) {
            $hasAnyParent = false;
            $hasAnyGrid   = false;
            foreach ($rawParams as $rp) {
                if (!empty($rp['parent_id'])) $hasAnyParent = true;
                if (!empty($rp['posisi_grid'])) $hasAnyGrid = true;
                if (
                    preg_match('/^(Input\s+)?PAR\d+[a-z]?$/i', trim($rp['nama_parameter'])) ||
                    strpos($rp['nama_parameter'], 'COL_') === 0 ||
                    $rp['nama_parameter'] === 'Elemen Kosong'
                ) {
                    $needsReparse = true;
                    break;
                }
            }
            if (!$hasAnyParent && count($rawParams) > 1) {
                $needsReparse = true;
            }
            if ($typeProcess === 'foregoing' && !$hasAnyGrid) {
                $needsReparse = true;
            }
        }

        if ($needsReparse) {
            try {
                $fb  = new \App\Controllers\FormBuilder();
                $ref = new \ReflectionMethod($fb, 'parseSingleProcess');
                $ref->setAccessible(true);
                $ref->invoke($fb, $process, $activeRevRow['id'], $typeProcess);
                $activeRevRow            = $this->formRevModel->find($activeRevRow['id']);
                $context['activeRevRow'] = $activeRevRow;
                $rawParams               = $this->formParamModel
                    ->where('revision_id', $activeRevRow['id'])
                    ->orderBy('urutan', 'ASC')
                    ->orderBy('id', 'ASC')
                    ->findAll();
            } catch (\Throwable $e) {
                log_message('error', 'Auto-reparse di History gagal: ' . $e->getMessage());
            }
        }

        if (empty($rawParams)) {
            return [];
        }

        $treeParams            = $this->buildTree($rawParams);
        $context['treeParams'] = $treeParams;
        return $treeParams;
    }

    private function renderHistoryHtml(
        array &$context,
        bool $isExport = false,
        string $tableDomId = 'table1',
        bool $usePrebuiltTree = false
    ): string {
        $process      = (string)($context['process'] ?? '');
        $typeProcess  = (string)($context['typeProcess'] ?? 'production');
        $device       = !empty($context['device']) ? (string)$context['device'] : (explode('-', $process)[0] ?? '');

        $treeParams = ($usePrebuiltTree && !empty($context['treeParams']))
            ? $context['treeParams']
            : $this->loadRevisionTreeForContext($context);
        $activeRevRow = $context['activeRevRow'] ?? null;

        if ($activeRevRow && !empty($treeParams)) {
            $context['treeParams'] = $treeParams;
            $katForm               = $activeRevRow['kategori_form'] ?? $typeProcess;
            $html = view('history_table_dynamic', [
                'process_code'       => $process,
                'judul_proses'       => $context['judulProses'] ?? $process,
                'kop_title_override' => $context['kopTitleOverride'] ?? '',
                'table_dom_id'       => $tableDomId,
                'kategori_form'      => $katForm,
                'revisi_label'       => $context['revisi'] ?? '00',
                'revision'           => $activeRevRow,
                'treeParams'         => $treeParams,
                'alldata'            => $context['alldata'],
                'is_export'          => $isExport,
                'is_split_export'    => !empty($context['is_split_export']),
                'machNo'             => $context['machNo'] ?? '',
                'namaProduk'         => $context['namaProduk'] ?? '',
                'noDok'              => $context['noDok'] ?? '',
                'prosesInfo'         => $context['prosesInfo'] ?? [],
                'dateStart'          => $context['dateStart'] ?? '',
                'dateEnd'            => $context['dateEnd'] ?? '',
                'page_number'        => (int)($context['pageNumber'] ?? 0),
                'page_total'         => (int)($context['pageTotal'] ?? 0),
            ]);
            if (!empty($context['wsfSlots'])) {
                $html = \App\Libraries\WeeklyStartupFormatter::postProcessHtml(
                    $html,
                    $context['wsfSlots'],
                    (int) ($context['wsfRowsPerSub'] ?? 1)
                );
            }
            return $html;
        }

        $safeDev  = $this->safeSegment($device);
        $safeType = $this->safeSegment($typeProcess);
        $safeProc = $this->safeSegment($process);
        $viewPath = "layout/{$safeDev}/history/{$safeType}/{$safeProc}";
        if (!is_file(APPPATH . 'Views/' . $viewPath . '.php')) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $html = view($viewPath, ['alldata' => $context['alldata']]);
        if (!empty($context['wsfSlots'])) {
            $html = \App\Libraries\WeeklyStartupFormatter::postProcessHtml(
                $html,
                $context['wsfSlots'],
                (int) ($context['wsfRowsPerSub'] ?? 1)
            );
        }
        return $html;
    }

    /**
     * Bangun daftar halaman checksheet (Halaman 1 + opsional Tabel 2+ di form yang sama + opsional proses pasangan).
     * Dipakai bersama oleh History Web (berurutan ke bawah), Export Excel (1 sheet / multi-tab), dan Export PDF.
     */
    private function buildMultiPageEntries(array $primaryContext, array $filters, bool $isExport): array
    {
        $primaryProcess = (string)($primaryContext['process'] ?? '');
        $primaryCat     = (string)($primaryContext['activeRevRow']['kategori_form'] ?? $primaryContext['typeProcess'] ?? 'production');
        $primaryCfg     = \App\Libraries\StartupHistoryConfig::resolve($primaryContext['activeRevRow'] ?? null, $primaryCat);
        $mpCfg          = \App\Libraries\StartupHistoryConfig::normalizeMultiPageConfig(
            $primaryCfg['multi_page_config'] ?? null,
            $primaryProcess
        );

        $fullTree    = $this->loadRevisionTreeForContext($primaryContext);
        $tableGroups = \App\Libraries\StartupHistoryConfig::resolveSplitTableGroups($fullTree, $primaryCfg);

        $validLinkedCount = 0;
        if (!empty($mpCfg['enabled']) && !empty($mpCfg['linked_processes'])) {
            foreach ($mpCfg['linked_processes'] as $lpChk) {
                $lpC = trim((string)($lpChk['process_code'] ?? ''));
                if ($lpC !== '' && strcasecmp($lpC, $primaryProcess) !== 0) {
                    $validLinkedCount++;
                }
            }
        }
        $estimatedTotalPages = count($tableGroups) + $validLinkedCount;

        $pages = [];
        foreach ($tableGroups as $tgIdx => $tg) {
            $pageNum       = count($pages) + 1;
            $pCtx          = $primaryContext;
            $pCtx['treeParams'] = $tg['nodes'];
            if ($estimatedTotalPages > 1) {
                $pCtx['pageNumber'] = $pageNum;
                $pCtx['pageTotal']  = $estimatedTotalPages;
            }
            $pTitleOvr     = trim((string)($tg['custom_title'] ?? ''));
            if ($pTitleOvr !== '') {
                $pCtx['kopTitleOverride'] = $pTitleOvr;
                $pCtx['judulProses']      = $pTitleOvr;
            }
            $domId = $isExport ? 'table1' : ('table' . $pageNum);
            $pHtml = $this->renderHistoryHtml($pCtx, $isExport, $domId, !empty($tg['nodes']));
            if (($pCtx['activeRevRow']['kategori_form'] ?? '') === 'startup_horizontal') {
                $pCtx['typeProcess'] = 'startup_horizontal';
            }

            $pages[] = [
                'page_num'     => $pageNum,
                'label'        => trim((string)($tg['label'] ?? ('Hal ' . $pageNum))),
                'source_kind'  => 'table',
                'source_desc'  => 'Tabel ' . implode('+', $tg['table_indices']) . ' • ' . strtoupper($primaryProcess),
                'process_code' => $primaryProcess,
                'html'         => $pHtml,
                'context'      => $pCtx,
            ];
        }

        // Lampirkan proses pasangan (1 level saja, anti-rekursi) bila Multi-Halaman aktif
        if (!empty($mpCfg['enabled']) && !empty($mpCfg['linked_processes'])) {
            $lpDateStart = trim((string)($filters['dateStart'] ?? ''));
            $lpDateEnd   = trim((string)($filters['dateEnd'] ?? ''));

            // Fallback periode jika dibuka dari weekly_id tanpa parameter dateStart/dateEnd eksplisit
            if ($lpDateStart === '' || $lpDateEnd === '') {
                $wi = is_array($primaryContext['weeklyInfo'] ?? null) ? $primaryContext['weeklyInfo'] : null;
                if ($wi && !empty($wi['period_start']) && !empty($wi['period_end'])) {
                    $lpDateStart = date('Y-m-d', strtotime((string)$wi['period_start'])) . ' 00:00:00';
                    $lpDateEnd   = date('Y-m-d', strtotime((string)$wi['period_end'])) . ' 23:59:59';
                } elseif (!empty($primaryContext['rawAlldataBeforeWsf'])) {
                    $minTs = null;
                    $maxTs = null;
                    foreach ($primaryContext['rawAlldataBeforeWsf'] as $rTmp) {
                        $ts = !empty($rTmp['created_at']) ? strtotime((string)$rTmp['created_at']) : false;
                        if ($ts) {
                            if ($minTs === null || $ts < $minTs) $minTs = $ts;
                            if ($maxTs === null || $ts > $maxTs) $maxTs = $ts;
                        }
                    }
                    if ($minTs !== null && $maxTs !== null) {
                        $lpDateStart = date('Y-m-d', $minTs) . ' 00:00:00';
                        $lpDateEnd   = date('Y-m-d', $maxTs) . ' 23:59:59';
                    }
                }
            }

            $lpModel  = (string)($filters['model'] ?? '');
            $lpLotno  = (string)($filters['lotno'] ?? '');
            $lpMachno = (string)($filters['machno'] ?? '');

            foreach ($mpCfg['linked_processes'] as $lp) {
                $lpCode = trim((string)($lp['process_code'] ?? ''));
                if ($lpCode === '' || strcasecmp($lpCode, $primaryProcess) === 0) {
                    continue;
                }
                $lpType = (string)($lp['doc_type'] ?? \App\Libraries\StartupHistoryConfig::inferDocTypeFromProcessCode($lpCode));
                $lpDev  = explode('-', $lpCode)[0] ?: (string)($primaryContext['device'] ?? '');

                try {
                    $lpCtx = $this->resolveExportContext(
                        $lpType,
                        $lpCode,
                        $lpDev,
                        $lpDateStart,
                        $lpDateEnd,
                        $lpModel,
                        $lpLotno,
                        $lpMachno,
                        null,
                        '',
                        $isExport
                    );
                    if (!empty($primaryContext['is_split_export'])) {
                        $lpCtx['is_split_export'] = true;
                        if (!empty($primaryContext['machNo']) && $primaryContext['machNo'] !== 'ALL MACHINES') {
                            $lpCtx['machNo']     = $primaryContext['machNo'];
                            $lpCtx['nama_mesin'] = $primaryContext['machNo'];
                        }
                    }
                    $lpTitleOvr = trim((string)($lp['custom_title'] ?? ''));
                    if ($lpTitleOvr !== '') {
                        $lpCtx['kopTitleOverride'] = $lpTitleOvr;
                        $lpCtx['judulProses']      = $lpTitleOvr;
                    }

                    $pageNum = count($pages) + 1;
                    if ($estimatedTotalPages > 1) {
                        $lpCtx['pageNumber'] = $pageNum;
                        $lpCtx['pageTotal']  = $estimatedTotalPages;
                    }
                    $domId   = $isExport ? 'table1' : ('table' . $pageNum);
                    $lpHtml  = $this->renderHistoryHtml($lpCtx, $isExport, $domId, false);
                    if (($lpCtx['activeRevRow']['kategori_form'] ?? '') === 'startup_horizontal') {
                        $lpCtx['typeProcess'] = 'startup_horizontal';
                    }
                    $lpLabel = trim((string)($lp['label'] ?? ''));
                    if ($lpLabel === '') {
                        $lpLabel = 'Hal ' . $pageNum;
                    }

                    $pages[] = [
                        'page_num'     => $pageNum,
                        'label'        => $lpLabel,
                        'source_kind'  => 'linked',
                        'source_desc'  => strtoupper($lpCode) . ' • ' . strtoupper($lpType),
                        'process_code' => $lpCode,
                        'html'         => $lpHtml,
                        'context'      => $lpCtx,
                    ];
                } catch (\Throwable $e) {
                    log_message('error', 'Gagal memuat proses pasangan Multi-Halaman (' . $lpCode . '): ' . $e->getMessage());
                }
            }
        }

        // Pastikan pageNumber & pageTotal final selalu akurat sesuai jumlah halaman yang berhasil dimuat
        $finalTotalPages = count($pages);
        if ($finalTotalPages > 1) {
            foreach ($pages as $idxP => &$pgRef) {
                $pgRef['page_num']              = $idxP + 1;
                $pgRef['context']['pageNumber'] = $idxP + 1;
                $pgRef['context']['pageTotal']  = $finalTotalPages;
            }
            unset($pgRef);
        } else {
            foreach ($pages as &$pgRef) {
                unset($pgRef['context']['pageNumber'], $pgRef['context']['pageTotal']);
            }
            unset($pgRef);
        }

        return [
            'pages'          => $pages,
            'multi_page_cfg' => $mpCfg,
            'is_multi_page'  => $finalTotalPages > 1,
        ];
    }

    public function exportExcel()
    {
        try {
            (new \App\Libraries\LongHolidayService())->syncDueHolidays();
        } catch (\Throwable $e) {
            log_message('error', 'History::exportExcel syncDueHolidays error: ' . $e->getMessage());
        }

        $req         = $this->request;
        $typeProcess = (string)$req->getGet('typeProcess');
        $process     = (string)$req->getGet('process');
        $device      = (string)$req->getGet('device');
        $revisi      = (string)($req->getGet('revisi') ?? '');

        $rawStart  = $req->getGet('dateStart');
        $rawEnd    = $req->getGet('dateEnd');
        $dateStart = $rawStart ? date('Y-m-d', strtotime($rawStart)) . ' 00:00:00' : '';
        $dateEnd   = $rawEnd ? date('Y-m-d', strtotime($rawEnd)) . ' 23:59:59' : '';

        $model    = (string)($req->getGet('model') ?? '');
        $lotno    = (string)($req->getGet('lotno') ?? '');
        $rawMach  = $req->getGet('machno');
        $machno   = ($rawMach === 'null') ? '' : (string)($rawMach ?? '');
        $weeklyId = $req->getGet('weekly_id');

        try {
            $context = $this->resolveExportContext(
                $typeProcess,
                $process,
                $device,
                $dateStart,
                $dateEnd,
                $model,
                $lotno,
                $machno,
                $weeklyId,
                $revisi
            );

            $_SERVER['REQUEST_URI'] = 'exportExcel';
            $effKatForm = (string)($context['activeRevRow']['kategori_form'] ?? $context['typeProcess'] ?? '');
            $histCfgExp = \App\Libraries\StartupHistoryConfig::resolve($context['activeRevRow'] ?? null, $effKatForm);
            $mpCfgExp   = \App\Libraries\StartupHistoryConfig::normalizeMultiPageConfig($histCfgExp['multi_page_config'] ?? null, $process);
            $sourceRows = $context['rawAlldataBeforeWsf'] ?? $context['alldata'] ?? [];
            $partExp    = \App\Libraries\StartupHistoryConfig::partitionRowsByMachine(
                $sourceRows,
                $histCfgExp,
                $effKatForm,
                $machno
            );

            $baseFilters = [
                'dateStart' => $dateStart,
                'dateEnd'   => $dateEnd,
                'model'     => $model,
                'lotno'     => $lotno,
                'machno'    => $machno,
                'weeklyId'  => $weeklyId,
                'revisi'    => $revisi,
            ];

            $excelGen = new ExcelGenerator();

            if (!empty($partExp['should_split']) && count($partExp['groups']) > 1) {
                $sheetSpecs = [];
                foreach ($partExp['groups'] as $grp) {
                    $chunkCtx                    = $context;
                    $chunkCtx['alldata']         = $grp['rows'];
                    $chunkCtx['rawAlldataBeforeWsf'] = $grp['rows'];
                    $chunkCtx['machNo']          = $grp['machno'];
                    $chunkCtx['nama_mesin']      = $grp['machno'];
                    $chunkCtx['is_split_export'] = true;
                    $chunkCtx['wsfSlots']        = [];
                    $chunkCtx['wsfRowsPerSub']   = 1;

                    $chunkFilters           = $baseFilters;
                    $chunkFilters['machno'] = ($grp['machno'] === 'TANPA MESIN') ? '' : $grp['machno'];

                    $chunkBuilt = $this->buildMultiPageEntries($chunkCtx, $chunkFilters, true);
                    if (!empty($chunkBuilt['is_multi_page']) && ($mpCfgExp['excel_mode'] ?? 'same_sheet') === 'same_sheet') {
                        $sheetSpecs[] = [
                            'sheetTitle' => $grp['machno'],
                            'pages'      => $chunkBuilt['pages'],
                        ];
                    } elseif (!empty($chunkBuilt['is_multi_page'])) {
                        foreach ($chunkBuilt['pages'] as $pg) {
                            $sheetSpecs[] = [
                                'sheetTitle' => $grp['machno'] . '_' . ($pg['label'] ?? ('Hal' . $pg['page_num'])),
                                'pages'      => [$pg],
                            ];
                        }
                    } else {
                        $pg0 = $chunkBuilt['pages'][0] ?? null;
                        if ($pg0) {
                            $sheetSpecs[] = [
                                'sheetTitle' => $grp['machno'],
                                'pages'      => [$pg0],
                            ];
                        }
                    }
                }

                while (ob_get_level() > 0) {
                    ob_end_clean();
                }
                $excelGen->generateMultiPageWorkbook($sheetSpecs, $context);
                return;
            }

            $built = $this->buildMultiPageEntries($context, $baseFilters, true);
            if (!empty($built['is_multi_page'])) {
                $sheetSpecs = [];
                if (($mpCfgExp['excel_mode'] ?? 'same_sheet') === 'separate_sheet') {
                    foreach ($built['pages'] as $pg) {
                        $sheetSpecs[] = [
                            'sheetTitle' => trim((string)($pg['label'] ?? '')) ?: ('Hal ' . ($pg['page_num'] ?? 1)),
                            'pages'      => [$pg],
                        ];
                    }
                } else {
                    $sheetSpecs[] = [
                        'sheetTitle' => trim((string)($mpCfgExp['page1_sheet_name'] ?? '')) ?: 'Worksheet',
                        'pages'      => $built['pages'],
                    ];
                }

                while (ob_get_level() > 0) {
                    ob_end_clean();
                }
                $excelGen->generateMultiPageWorkbook($sheetSpecs, $context);
                return;
            }

            $pg0        = $built['pages'][0] ?? null;
            $htmlString = $pg0 ? (string)$pg0['html'] : $this->renderHistoryHtml($context, true);
            $exportCtx  = $pg0 ? $pg0['context'] : $context;

            if (($exportCtx['activeRevRow']['kategori_form'] ?? '') === 'startup_horizontal') {
                $exportCtx['typeProcess'] = 'startup_horizontal';
            }

            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            $excelGen->generate($htmlString, $exportCtx);
        } catch (\Throwable $e) {
            log_message('error', 'exportExcel gagal: ' . $e->getMessage());
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            die("<h2>EXPORT EXCEL GAGAL</h2><p><b>Pesan:</b> " . esc($e->getMessage()) . "</p>");
        }
    }

    public function exportPDF()
    {
        ini_set('memory_limit', '1024M');
        set_time_limit(300);

        try {
            (new \App\Libraries\LongHolidayService())->syncDueHolidays();
        } catch (\Throwable $e) {
            log_message('error', 'History::exportPDF syncDueHolidays error: ' . $e->getMessage());
        }

        $req         = $this->request;
        $typeProcess = (string)$req->getGet('typeProcess');
        $process     = (string)$req->getGet('process');
        $device      = (string)$req->getGet('device');
        $revisi      = (string)($req->getGet('revisi') ?? '');

        $rawStart  = $req->getGet('dateStart');
        $rawEnd    = $req->getGet('dateEnd');
        $dateStart = $rawStart ? date('Y-m-d', strtotime($rawStart)) . ' 00:00:00' : '';
        $dateEnd   = $rawEnd ? date('Y-m-d', strtotime($rawEnd)) . ' 23:59:59' : '';

        $model    = (string)($req->getGet('model') ?? '');
        $lotno    = (string)($req->getGet('lotno') ?? '');
        $rawMach  = $req->getGet('machno');
        $machno   = ($rawMach === 'null') ? '' : (string)($rawMach ?? '');
        $weeklyId = $req->getGet('weekly_id');

        try {
            $context = $this->resolveExportContext(
                $typeProcess,
                $process,
                $device,
                $dateStart,
                $dateEnd,
                $model,
                $lotno,
                $machno,
                $weeklyId,
                $revisi
            );

            $_SERVER['REQUEST_URI'] = 'exportPDF';
            $effKatForm = (string)($context['activeRevRow']['kategori_form'] ?? $context['typeProcess'] ?? '');
            $histCfgExp = \App\Libraries\StartupHistoryConfig::resolve($context['activeRevRow'] ?? null, $effKatForm);
            $sourceRows = $context['rawAlldataBeforeWsf'] ?? $context['alldata'] ?? [];
            $partExp    = \App\Libraries\StartupHistoryConfig::partitionRowsByMachine(
                $sourceRows,
                $histCfgExp,
                $effKatForm,
                $machno
            );

            $baseFilters = [
                'dateStart' => $dateStart,
                'dateEnd'   => $dateEnd,
                'model'     => $model,
                'lotno'     => $lotno,
                'machno'    => $machno,
                'weeklyId'  => $weeklyId,
                'revisi'    => $revisi,
            ];

            $pdfGen = new PdfGenerator();

            if (!empty($partExp['should_split']) && count($partExp['groups']) > 1) {
                $groupsData = [];
                foreach ($partExp['groups'] as $grp) {
                    $chunkCtx                        = $context;
                    $chunkCtx['alldata']             = $grp['rows'];
                    $chunkCtx['rawAlldataBeforeWsf'] = $grp['rows'];
                    $chunkCtx['machNo']              = $grp['machno'];
                    $chunkCtx['nama_mesin']          = $grp['machno'];
                    $chunkCtx['is_split_export']     = true;
                    $chunkCtx['wsfSlots']            = [];
                    $chunkCtx['wsfRowsPerSub']       = 1;

                    $chunkFilters           = $baseFilters;
                    $chunkFilters['machno'] = ($grp['machno'] === 'TANPA MESIN') ? '' : $grp['machno'];
                    $chunkBuilt = $this->buildMultiPageEntries($chunkCtx, $chunkFilters, true);

                    foreach ($chunkBuilt['pages'] as $pg) {
                        $groupsData[] = [
                            'docGroupKey' => 'mach_' . (string)$grp['machno'],
                            'machNo'      => $grp['machno'],
                            'label'       => $pg['label'] ?? '',
                            'html'        => $pg['html'],
                            'context'     => $pg['context'],
                        ];
                    }
                }

                $pdfGen->generateMultiMachine($groupsData, $context);
                return;
            }

            $built = $this->buildMultiPageEntries($context, $baseFilters, true);
            if (!empty($built['is_multi_page'])) {
                $groupsData = [];
                foreach ($built['pages'] as $pg) {
                    $groupsData[] = [
                        'docGroupKey' => '__single_doc__',
                        'machNo'      => $pg['context']['machNo'] ?? ($context['machNo'] ?? ''),
                        'label'       => $pg['label'] ?? '',
                        'html'        => $pg['html'],
                        'context'     => $pg['context'],
                    ];
                }
                $pdfGen->generateMultiMachine($groupsData, $context);
                return;
            }

            $pg0        = $built['pages'][0] ?? null;
            $htmlString = $pg0 ? (string)$pg0['html'] : $this->renderHistoryHtml($context, true);
            $exportCtx  = $pg0 ? $pg0['context'] : $context;

            if (($exportCtx['activeRevRow']['kategori_form'] ?? '') === 'startup_horizontal') {
                $exportCtx['typeProcess'] = 'startup_horizontal';
            }

            $pdfGen->generate($htmlString, $exportCtx);
        } catch (\Throwable $e) {
            log_message('error', 'exportPDF gagal: ' . $e->getMessage());
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            die("<h2>EXPORT PDF GAGAL</h2><p><b>Pesan:</b> " . esc($e->getMessage()) . "</p>");
        }
    }
}