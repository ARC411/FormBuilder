<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\StartupModel;
use App\Models\EmpModel;
use App\Models\LogActivityModel;

class Startup extends BaseController
{
    protected $session;
    private $StartupModel;

    public function __construct()
    {
        date_default_timezone_set('Asia/Jakarta');
        $this->StartupModel = new StartupModel();
        $this->session = \Config\Services::session();
        $this->session->start();
    }

    private function isRegularOperator(): bool
    {
        $pos = (string) $this->session->get('positionid');
        $isAdmin = (bool) $this->session->get('isadmin');
        if ($isAdmin) {
            return false;
        }
        return (stripos($pos, 'operator') !== false);
    }

    private function getFolderType($processStr)
    {
        if (empty($processStr)) return 'startup';
        $parts = explode('-', $processStr);
        if (count($parts) > 1) {
            if ($parts[1] === 'p') return 'production';
            if ($parts[1] === 'f') return 'foregoing';
        }
        return 'startup';
    }

    public function index()
    {
        if (!$this->session->has('empid')) {
            return redirect()->to(base_url('login'));
        }

        try {
            (new \App\Libraries\LongHolidayService())->syncDueHolidays();
        } catch (\Throwable $e) {
            log_message('error', 'Startup::index syncDueHolidays error: ' . $e->getMessage());
        }

        $empFilter  = $this->isRegularOperator() ? (string) $this->session->get('empid') : null;
        $nameFilter = $this->isRegularOperator() ? (string) $this->session->get('name') : null;

        $dateStart = $this->request->getGet('dateStart');
        $dateEnd   = $this->request->getGet('dateEnd');

        $data = [
            'title'      => 'Data Startup | Startup Management',
            'alldata'    => $this->StartupModel->getAllData($empFilter, $nameFilter, $dateStart, $dateEnd),
            'isOperator' => $this->isRegularOperator(),
            'dateStart'  => $dateStart,
            'dateEnd'    => $dateEnd,
        ];
        return view('startup', $data);
    }

    // PENAMBAHAN METHOD ALIAS PENTING: Mencegah 500 Method Not Found jika sistem auto-routing mencari "Startup::form()"
    public function form()
    {
        return $this->formInputStartup();
    }

    public function formInputStartup()
    {
        if (!$this->session->has('empid')) {
            return redirect()->to(base_url() . "login");
        }

        $data = [
            'title' => 'Input | Startup Management',
            'validation' => \Config\Services::validation()
        ];
        $device  = $this->request->getGet('device') ?? ($_GET['device'] ?? '');
        $process = $this->request->getGet('process') ?? ($_GET['process'] ?? '');

        if (empty($device) || empty($process)) {
            return "";
        }

        $folder = $this->getFolderType($process);

        try {
            return view('/layout/' . $device . "/input/" . $folder . "/" . $process, $data);
        } catch (\Throwable $e) {
            return "<div class='alert alert-danger shadow-sm' style='border-left:5px solid #dc3545;'><b>Form Belum Tersedia / Error:</b><br> " . $e->getMessage() . "</div>";
        }
        }

    public function formEdit()
    {
        $number  = $this->request->getGet('number') ?? ($_GET['number'] ?? '');
        $alldata = $this->StartupModel->getByNumber($number);

        if (empty($alldata)) {
            return "Data tidak ditemukan.";
        }

        $process   = $alldata[0]['process'];
        $rowRevisi = $alldata[0]['revisi'] ?? null;

        try {
            $fb  = new \App\Controllers\FormBuilder();
            $res = $fb->buildOperatorFormPayload($process, 'startup', $alldata, $number, $rowRevisi);
            if (!empty($res['html'])) {
                return $res['html'];
            }
        } catch (\Throwable $e) {
            log_message('error', 'Startup formEdit dynamic fallback: ' . $e->getMessage());
        }

        $folder = $this->getFolderType($process);
        try {
            return view("/layout/" . $alldata[0]['device'] . "/input/" . $folder . "/" . $process, [
                'title'   => 'History | Startup Management',
                'alldata' => $alldata,
                'number'  => $number
            ]);
        } catch (\Throwable $e) {
            return "<div class='alert alert-danger'>Maaf, form edit belum tersedia.</div>";
        }
    }

    public function edit($number)
    {
        if (!$this->session->has('empid')) {
            return redirect()->to(base_url('login'));
        }

        $alldata = $this->StartupModel->getByNumber($number);
        if (empty($alldata)) {
            return redirect()->to(base_url('startup'))->with('message', 'Data tidak ditemukan.');
        }

        if ($this->isRegularOperator()) {
            $docEmp  = trim((string)($alldata[0]['empid'] ?? ''));
            $docName = trim((string)($alldata[0]['name'] ?? ''));
            $sesEmp  = trim((string)$this->session->get('empid'));
            $sesName = trim((string)$this->session->get('name'));

            $isOwner = ($sesEmp !== '' && $sesEmp === $docEmp) || ($sesName !== '' && strcasecmp($sesName, $docName) === 0);
            if (!$isOwner) {
                return redirect()->to(base_url('startup'))->with('message', 'Akses ditolak: Anda hanya dapat mengedit data milik Anda sendiri.');
            }

            $isRejected = (($alldata[0]['status'] ?? '') === 'Reject');
            if (!$isRejected) {
                return redirect()->to(base_url('startup'))->with('message', 'Form masih terkunci! Form hanya dapat diperbaiki setelah di-Reject oleh Foreman pada menu Approval.');
            }
        }

        $data = [
            'title'      => 'Edit Startup | Startup Management',
            'validation' => \Config\Services::validation(),
            'alldata'    => $alldata
        ];

        return view('edit-startup', $data);
    }

    public function requestReject($number)
    {
        if (!$this->session->has('empid')) {
            return $this->response->setStatusCode(401)->setJSON(['status' => 'error', 'message' => 'Sesi login berakhir, silakan login kembali.']);
        }

        $alldata = $this->StartupModel->getByNumber($number);
        if (empty($alldata)) {
            return $this->response->setStatusCode(404)->setJSON(['status' => 'error', 'message' => 'Data checksheet tidak ditemukan.']);
        }

        $note = trim((string)$this->request->getPost('reason'));
        if ($note === '') {
            return $this->response->setStatusCode(400)->setJSON(['status' => 'error', 'message' => 'Alasan / catatan pengajuan reject wajib diisi.']);
        }

        $this->StartupModel->markRejectRequested($number, $note);

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => 'Notifikasi permintaan reject berhasil dikirim dan akan muncul di layar Approval Foreman.'
        ]);
    }

    public function startupByNumber($number)
    {
        $data = [
            'alldata' => $this->StartupModel->getByNumber($number)
        ];

        if (empty($data['alldata'])) return "Data tidak ditemukan.";

        $folder = $this->getFolderType($data['alldata'][0]['process']);

        try {
            $machno = !empty($data['alldata'][0]['machno']) ? esc($data['alldata'][0]['machno']) : '';
            $machnoHidden = '<input type="hidden" id="detail-machno" value="' . $machno . '">';
            $fb = new \App\Controllers\FormBuilder();
            $tableHtml = $fb->renderDetailTableByRows($data['alldata'][0]['process'], 'startup', $data['alldata']);

            if ($this->request->isAJAX()) {
                return $machnoHidden . $tableHtml;
            }

            $firstRow = $data['alldata'][0];
            return view('startup_detail', [
                'title'       => 'Detail Form Checksheet - ' . ($firstRow['number'] ?? $number),
                'device'      => $firstRow['device'] ?? '',
                'process'     => $firstRow['process'] ?? '',
                'machno'      => $firstRow['machno'] ?? '',
                'lotno'       => $firstRow['lotno'] ?? '',
                'number'      => $firstRow['number'] ?? $number,
                'created_at'  => $firstRow['created_at'] ?? '',
                'shift'       => $firstRow['shift'] ?? '',
                'status'      => $firstRow['status'] ?? '-',
                'tableHtml'   => $tableHtml,
                'machnoHidden' => $machnoHidden,
                'alldata'     => $data['alldata']
            ]);
        } catch (\CodeIgniter\View\Exceptions\ViewException $e) {
            if ($this->request->isAJAX()) {
                return "<div class='alert alert-danger'>Maaf, tampilan detail untuk proses ini belum tersedia.</div>";
            }
            return "<div class='container mt-4'><div class='alert alert-danger'>Maaf, tampilan detail untuk proses ini belum tersedia.</div></div>";
        }
    }

    public function data()
    {
        try {
            (new \App\Libraries\LongHolidayService())->syncDueHolidays();
        } catch (\Throwable $e) {
            log_message('error', 'Startup::data syncDueHolidays error: ' . $e->getMessage());
        }

        $processStr = $this->request->getGet('process');
        $deviceStr  = $this->request->getGet('device');
        $dateStart  = $this->request->getGet('dateStart') ?? date('Y-m-d', strtotime('-1 month'));
        $dateEnd    = $this->request->getGet('dateEnd') ?? date('Y-m-d');
        $model      = (string) ($this->request->getGet('model') ?? '');
        $lotno      = (string) ($this->request->getGet('lotno') ?? '');
        $machno     = (string) ($this->request->getGet('machno') ?? '');

        $rawAlldata = $this->StartupModel->getAll(
            $dateStart,
            $dateEnd,
            $deviceStr,
            $processStr,
            $model,
            $lotno,
            $machno
        );

        $folder        = $this->getFolderType($processStr);
        $wsfSlots      = [];
        $wsfRowsPerSub = 1;
        $displayRows   = $rawAlldata;

        if ($folder === 'startup' && trim($model) === '' && trim($lotno) === '') {
            $tsStart = strtotime((string) $dateStart);
            $tsEnd   = strtotime((string) $dateEnd);
            if ($tsStart && $tsEnd && $tsEnd >= $tsStart) {
                $startYmd = date('Y-m-d', $tsStart);
                $endYmd   = date('Y-m-d', $tsEnd);
                $diffDays = (int) floor((strtotime($endYmd) - strtotime($startYmd)) / 86400) + 1;

                if ($diffDays <= 93) {
                    $viewFilePath = APPPATH . 'Views/layout/' . $deviceStr . '/history/' . $folder . '/' . $processStr . '.php';
                    $formatted    = \App\Libraries\WeeklyStartupFormatter::prepareDateRange(
                        $rawAlldata,
                        $startYmd,
                        $endYmd,
                        $viewFilePath,
                        false
                    );
                    $displayRows   = $formatted['display_rows'];
                    $wsfSlots      = $formatted['slots'];
                    $wsfRowsPerSub = (int) ($formatted['rows_per_submission'] ?? 1);
                }
            }
        }

        $data = [
            'title'   => 'History | Startup Management',
            'alldata' => $displayRows,
        ];

        try {
            $html = view("/layout/" . $deviceStr . "/history/" . $folder . "/" . $processStr, $data);
            if (!empty($wsfSlots)) {
                $html = \App\Libraries\WeeklyStartupFormatter::postProcessHtml(
                    $html,
                    $wsfSlots,
                    $wsfRowsPerSub
                );
            }
            return $html;
        } catch (\CodeIgniter\View\Exceptions\ViewException $e) {
            return "<div class='alert alert-danger'>Maaf, tampilan history untuk proses " . $processStr . " belum tersedia (File tidak ditemukan).</div>";
        }
    }

    public function dataStartup()
    {
        return $this->data();
    }

    public function deleteStartup($number)
    {
        if (!$this->session->has('empid')) {
            session()->setFlashdata('message', 'Login terlebih dahulu');
            return redirect()->to(base_url() . "login");
        }
        $data = [
            'validation' => \Config\Services::validation(),
            'alldata' => $this->StartupModel->deleteByNumber($number)
        ];
        return "berhasil";
    }

    public function updateStartup($number = null)
    {
        return $this->createStartup();
    }

    /**
     * Endpoint AJAX Estafet Harian (A -> B -> C):
     * Mengecek sampai slot mana mesin tertentu sudah diisi pada tanggal operasional berjalan,
     * sehingga operator tidak perlu menunggu A-C penuh untuk Submit dan anti-tumpang tindih walau lupa ganti Shift.
     */
    public function estafetState()
    {
        if (!$this->session->has('empid')) {
            return $this->response->setStatusCode(401)->setJSON(['status' => 'error', 'message' => 'Unauthorized']);
        }

        $process   = trim((string)$this->request->getGet('process'));
        $machno    = trim((string)$this->request->getGet('machno'));
        $inputDate = trim((string)$this->request->getGet('date'));
        $reqShift  = strtoupper(trim((string)$this->request->getGet('shift')));
        if ($reqShift === '3') $reqShift = 'C';

        if ($process === '' || $machno === '') {
            return $this->response->setJSON([
                'status'       => 'success',
                'exists'       => false,
                'next_slot'    => 'A',
                'filled_slots' => [],
            ]);
        }

        // Tentukan tanggal operasional (work_date):
        // Jika jam 00:00-06:59 dini hari dan tanggal tidak dikunci manual, cek lembar kemarin terlebih dahulu (untuk Shift C malam)
        $nowTime = date('H:i:s');
        if ($inputDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $inputDate)) {
            $workDate = calculateWorkDate($inputDate . ' ' . $nowTime, $reqShift ?: 'A');
            $sheetRows = $this->StartupModel->getEstafetSheetRows($process, $machno, $workDate);
            if (empty($sheetRows) && $workDate !== $inputDate) {
                $workDate  = $inputDate;
                $sheetRows = $this->StartupModel->getEstafetSheetRows($process, $machno, $workDate);
            }
        } else {
            $todayDate = date('Y-m-d');
            $sheetRows = [];
            if ((int)date('H') < 7) {
                $yestDate  = date('Y-m-d', strtotime('-1 day'));
                $yestRows  = $this->StartupModel->getEstafetSheetRows($process, $machno, $yestDate);
                if (!empty($yestRows) || $reqShift === 'C') {
                    $workDate  = $yestDate;
                    $sheetRows = $yestRows;
                } else {
                    $workDate  = $todayDate;
                    $sheetRows = $this->StartupModel->getEstafetSheetRows($process, $machno, $workDate);
                }
            } else {
                $workDate  = $todayDate;
                $sheetRows = $this->StartupModel->getEstafetSheetRows($process, $machno, $workDate);
            }
        }

        if (empty($sheetRows)) {
            return $this->response->setJSON([
                'status'       => 'success',
                'exists'       => false,
                'number'       => null,
                'work_date'    => $workDate,
                'model'        => '',
                'filled_slots' => [],
                'next_slot'    => 'A',
                'slots_data'   => ['DAILY' => [], 'A' => null, 'B' => null, 'C' => null],
            ]);
        }

        // Ambil daftar kolom split_abc vs kolom harian pada revisi form ini
        $db        = \Config\Database::connect();
        $splitCols = [];
        $dailyCols = [];
        $revRow    = $db->table('form_revisions')->where('process_code', $process)->orderBy('id', 'DESC')->get()->getRowArray();
        if ($revRow) {
            $pRows = $db->table('form_parameters')->where('revision_id', $revRow['id'])->get()->getResultArray();
            foreach ($pRows as $pr) {
                $c = strtolower(trim((string)($pr['kolom_db'] ?? '')));
                if ($c === '' || !preg_match('/^par\d+$/', $c)) continue;
                if (strtolower(trim((string)($pr['shift_rule'] ?? ''))) === 'split_abc') {
                    $splitCols[$c] = true;
                } else {
                    $dailyCols[$c] = true;
                }
            }
        }

        $byBlock = [];
        foreach ($sheetRows as $sr) {
            $bNo = (int)($sr['par000'] ?? 1);
            $byBlock[$bNo] = $sr;
        }

        $slotMap     = [1 => 'A', 2 => 'B', 3 => 'C'];
        $filledSlots = [];
        $slotsData   = ['DAILY' => [], 'A' => null, 'B' => null, 'C' => null];

        if (isset($byBlock[1])) {
            foreach ($byBlock[1] as $k => $v) {
                if (!preg_match('/^par(\d+)$/i', (string)$k, $mK) || (int)$mK[1] < 1) {
                    continue;
                }
                $kNorm = strtolower((string)$k);
                if (!isset($splitCols[$kNorm]) && $v !== null && $v !== '') {
                    $slotsData['DAILY'][$kNorm] = (string)$v;
                }
            }
        }

        foreach ($slotMap as $bNo => $sCode) {
            if (!isset($byBlock[$bNo])) continue;
            $rData     = $byBlock[$bNo];
            $hasAnyVal = false;
            $extracted = [
                '_empid'          => (string)($rData['empid'] ?? ''),
                '_name'           => (string)($rData['name'] ?? ''),
                '_shift'          => (string)($rData['shift'] ?? $sCode),
                '_preset_variant' => (string)($rData['preset_variant'] ?? ''),
            ];
            $checkKeys = !empty($splitCols) ? array_keys($splitCols) : array_map(fn($n) => 'par' . str_pad((string)$n, 3, '0', STR_PAD_LEFT), range(1, 40));
            foreach ($checkKeys as $ck) {
                $v = isset($rData[$ck]) ? trim((string)$rData[$ck]) : '';
                if ($v !== '') {
                    $hasAnyVal      = true;
                    $extracted[$ck] = $v;
                }
            }
            if ($hasAnyVal) {
                $filledSlots[]     = $sCode;
                $slotsData[$sCode] = $extracted;
            }
        }

        $nextSlot = 'FULL';
        foreach (['A', 'B', 'C'] as $cand) {
            if (!in_array($cand, $filledSlots, true)) {
                $nextSlot = $cand;
                break;
            }
        }

        $headRow = $byBlock[1] ?? $sheetRows[0];

        return $this->response->setJSON([
            'status'         => 'success',
            'exists'         => !empty($filledSlots),
            'number'         => (int)($headRow['number'] ?? 0),
            'work_date'      => (string)($headRow['work_date'] ?? $workDate),
            'model'          => (string)($headRow['model'] ?? ''),
            'preset_variant' => (string)($headRow['preset_variant'] ?? ''),
            'status_appr'    => (string)($headRow['status'] ?? 'Pending'),
            'filled_slots'   => $filledSlots,
            'next_slot'      => $nextSlot,
            'slots_data'     => $slotsData,
        ]);
    }

    public function createStartup()
    {
        if (!$this->session->has('empid')) {
            return redirect()->to(base_url() . "login");
        }

        $isEdit           = !empty($this->request->getVar('number-edit'));
        $isSplitAbc       = ((string)$this->request->getVar('is_split_abc') === '1');
        $cnt_input        = (int)($this->request->getVar('cnt-proses') ?: 1);
        $processCode      = trim((string)$this->request->getVar('process-txt'));
        $machnoVal        = trim((string)$this->request->getVar('machno-txt'));
        $modelVal         = trim((string)($this->request->getVar('model-txt') ?? ''));
        $presetVariantVal = trim((string)($this->request->getVar('preset_variant') ?? ''));

        $operatorName = trim((string)$this->request->getVar('name-txt'));
        if ($operatorName === '' || $operatorName === '-') {
            $operatorName = trim((string)($this->session->get('name') ?? $this->session->get('username') ?? $this->session->get('empid') ?? ''));
        }

        $shiftVal = strtoupper(trim((string)$this->request->getVar('shift-txt')));
        if ($shiftVal === '3') $shiftVal = 'C';
        if (empty($shiftVal)) {
            helper('workdate');
            $shiftVal = getAutoShift();
        }

        $isAdmin = (bool) $this->session->get('isadmin');

        // === MODE ESTAFET HARIAN 3 KOLOM (A | B | C) ===
        // Melanjutkan lembar harian mesin yang sama tanpa menimpa isian Shift sebelumnya!
        if ($isSplitAbc && !$isEdit) {
            $rawDateInput = trim((string)($this->request->getVar('date') ?? ''));
            $dateCheck    = validateInputChecksheetDate($this->request->getVar('date'), $isAdmin);
            if (!$dateCheck['valid']) {
                session()->setFlashdata('message', $dateCheck['error']);
                return redirect()->to(base_url('input'));
            }
            $inputDate = $dateCheck['date'];
            if ($inputDate < date('Y-m-d') && $shiftVal === 'C' && (int)date('H') < 7) {
                $customCreatedAt = $inputDate . ' 23:30:00';
            } else {
                $customCreatedAt = $inputDate . ' ' . date('H:i:s');
            }

            $redirectUrl  = base_url('input');
            $rowCreatedAt = $customCreatedAt;
            $workDate     = calculateWorkDate($rowCreatedAt, $shiftVal);

            try {
                (new \App\Libraries\LongHolidayService())->replacePendingHolidayOnSubmit(
                    $processCode,
                    $machnoVal,
                    $workDate
                );
            } catch (\Throwable $e) {
                log_message('error', 'Startup::createStartup (split_abc) replacePendingHolidayOnSubmit error: ' . $e->getMessage());
            }

            $estafetNum      = (int)($this->request->getVar('estafet_number') ?: 0);
            $existingRowsRaw = [];
            if ($estafetNum > 0) {
                $existingRowsRaw = $this->StartupModel->getByNumber($estafetNum);
            }
            if (empty($existingRowsRaw) && $processCode !== '' && $machnoVal !== '') {
                $existingRowsRaw = $this->StartupModel->getEstafetSheetRows($processCode, $machnoVal, $workDate);
                if (empty($existingRowsRaw) && (int)date('H') < 7 && $rawDateInput === '') {
                    $yest = date('Y-m-d', strtotime('-1 day'));
                    $yRows = $this->StartupModel->getEstafetSheetRows($processCode, $machnoVal, $yest);
                    if (!empty($yRows)) {
                        $existingRowsRaw = $yRows;
                        $workDate        = $yest;
                    }
                }
            }

            $existingByBlock = [];
            foreach ($existingRowsRaw as $er) {
                $existingByBlock[(int)($er['par000'] ?? 1)] = $er;
            }

            $number = !empty($existingRowsRaw[0]['number'])
                ? (int)$existingRowsRaw[0]['number']
                : ($this->StartupModel->getLatestId() + 1);
            if (!empty($existingRowsRaw[0]['work_date'])) {
                $workDate = (string)$existingRowsRaw[0]['work_date'];
            }

            $slotDefs = [
                1 => ['sfx' => 'a', 'shift' => 'A'],
                2 => ['sfx' => 'b', 'shift' => 'B'],
                3 => ['sfx' => 'c', 'shift' => 'C'],
            ];

            // Ambil daftar kolom split_abc agar pengecekan slot sudah terisi akurat (termasuk saat slot B/C disubmit lebih dulu)
            $dbSplit    = \Config\Database::connect();
            $splitColsK = [];
            $revRowS    = $dbSplit->table('form_revisions')->where('process_code', $processCode)->orderBy('id', 'DESC')->get()->getRowArray();
            if ($revRowS) {
                $pRowsS = $dbSplit->table('form_parameters')->where('revision_id', $revRowS['id'])->where('shift_rule', 'split_abc')->get()->getResultArray();
                foreach ($pRowsS as $prS) {
                    $cS = strtolower(trim((string)($prS['kolom_db'] ?? '')));
                    if ($cS !== '') $splitColsK[$cS] = true;
                }
            }

            $activePostedSlot = strtoupper(trim((string)($this->request->getVar('estafet_slot') ?: '')));

            $postedDailyAll = \App\Libraries\ExtraParamsHelper::collectPostedParams($this->request, null, true);

            $anySaved = false;
            foreach ($slotDefs as $blockNo => $sDef) {
                $sfx     = $sDef['sfx'];
                $prevRow = $existingByBlock[$blockNo] ?? null;

                // Cek apakah slot ini memiliki kiriman nilai baru pada POST (UNLIMITED parXXX)
                $rawSlotPosted = \App\Libraries\ExtraParamsHelper::collectPostedParams($this->request, $sfx, false);
                $submittedSlotCols = [];
                foreach ($rawSlotPosted as $kSlot => $vSlot) {
                    if ($vSlot !== null && trim((string)$vSlot) !== '') {
                        $submittedSlotCols[$kSlot] = trim((string)$vSlot);
                    }
                }

                // Cek apakah slot split_abc ini memang sudah terisi pada submit sebelumnya (diproteksi agar tidak tertimpa!)
                $prevWasFilled = false;
                if ($prevRow !== null) {
                    $chkList = !empty($splitColsK) ? array_keys($splitColsK) : array_map(fn($n) => 'par' . str_pad((string)$n, 3, '0', STR_PAD_LEFT), range(1, 40));
                    foreach ($chkList as $kCheck) {
                        if (isset($prevRow[$kCheck]) && trim((string)$prevRow[$kCheck]) !== '') {
                            $prevWasFilled = true;
                            break;
                        }
                    }
                }

                if ($prevWasFilled) {
                    // Slot sudah dikunci dari shift sebelumnya: hanya perbarui Judgment / Note harian di blok 1 bila berubah ke NG atau ada tambahan catatan
                    if ($blockNo === 1) {
                        $patchBlock1 = [];
                        foreach ($postedDailyAll as $key => $postedDailyRaw) {
                            if ($postedDailyRaw === null) continue;
                            $postedDaily = trim((string)$postedDailyRaw);
                            $oldVal      = isset($prevRow[$key]) ? trim((string)$prevRow[$key]) : '';
                            if ($oldVal === '' && $postedDaily !== '') {
                                $patchBlock1[$key] = $postedDaily;
                            } elseif ($postedDaily === '✖' || strtoupper($postedDaily) === 'NG') {
                                $patchBlock1[$key] = $postedDaily;
                            } elseif ($postedDaily !== '' && $postedDaily !== '-' && $postedDaily !== $oldVal && $this->request->getVar($key . 'a') === null) {
                                if ($oldVal === '-') {
                                    $patchBlock1[$key] = $postedDaily;
                                }
                            }
                        }
                        if (!empty($patchBlock1)) {
                            $merged1 = array_merge($prevRow, $patchBlock1);
                            $this->StartupModel->addProses($merged1);
                        }
                    }
                    continue;
                }

                // Jika bukan blok 1 dan belum ada nilai yang diisi untuk slot ini, jangan buat baris kosong
                if ($blockNo > 1 && empty($submittedSlotCols)) {
                    continue;
                }

                // Simpan preset_variant hanya pada slot yang benar-benar aktif/diisi (bukan pada blok 1 kosong jika operator langsung isi Shift B/C)
                $slotHasOwnVariant = (!empty($submittedSlotCols) && ($activePostedSlot === '' || $activePostedSlot === $sDef['shift']));

                $rowPayload = [
                    'number'         => $number,
                    'par000'         => $blockNo,
                    'device'         => (string)$this->request->getVar('device-txt'),
                    'model'          => $modelVal !== '' ? $modelVal : (string)($existingByBlock[1]['model'] ?? ''),
                    'preset_variant' => $slotHasOwnVariant && $presetVariantVal !== '' ? $presetVariantVal : ($prevRow['preset_variant'] ?? null),
                    'process'        => $processCode,
                    'lotno'          => (string)$this->request->getVar('lotno-txt'),
                    'machno'         => $machnoVal,
                    'revisi'         => (string)($this->request->getVar('revisi-txt') ?: ''),
                    'empid'          => (string)$this->request->getVar('empid-txt'),
                    'group'          => (string)$this->request->getVar('group-txt'),
                    'shift'          => $sDef['shift'],
                    'work_date'      => $workDate,
                    'name'           => $operatorName,
                    'created_at'     => $rowCreatedAt,
                ];

                // Gabungkan semua kunci par (native 1..46 + semua overflow par047+ yang dikirim atau sudah ada)
                $allKeys = [];
                for ($p = 1; $p <= 46; $p++) {
                    $allKeys['par' . str_pad((string)$p, 3, '0', STR_PAD_LEFT)] = true;
                }
                foreach (array_keys($submittedSlotCols) as $sk) $allKeys[$sk] = true;
                if ($blockNo === 1) {
                    foreach (array_keys($postedDailyAll) as $dk) $allKeys[$dk] = true;
                    if (is_array($prevRow)) {
                        foreach (array_keys($prevRow) as $pk) {
                            if (preg_match('/^par(\d+)$/i', (string)$pk, $mPk) && (int)$mPk[1] >= 1) {
                                $allKeys[strtolower((string)$pk)] = true;
                            }
                        }
                    }
                }

                foreach (array_keys($allKeys) as $key) {
                    if (isset($submittedSlotCols[$key])) {
                        $rowPayload[$key] = $submittedSlotCols[$key];
                    } elseif ($blockNo === 1) {
                        $dailyVal = $postedDailyAll[$key] ?? null;
                        if (($dailyVal === null || trim((string)$dailyVal) === '') && isset($prevRow[$key]) && trim((string)$prevRow[$key]) !== '') {
                            $dailyVal = $prevRow[$key];
                        }
                        $rowPayload[$key] = $dailyVal;
                    } else {
                        $rowPayload[$key] = null;
                    }
                }

                $this->StartupModel->addProses($rowPayload);
                $anySaved = true;
            }

            session()->setFlashdata('message', $anySaved ? 'Input Estafet Shift Berhasil Disimpan!' : 'Seluruh slot Shift A, B, & C untuk mesin ini sudah terisi.');
            return redirect()->to($redirectUrl);
        }

        $number      = $isEdit ? $this->request->getVar('number-edit') : ($this->StartupModel->getLatestId() + 1);
        $existingRow = $isEdit ? ($this->StartupModel->getByNumber($number)[0] ?? null) : null;
        $isEditMode = $isEdit && !empty($existingRow);
        $redirectUrl = $isEditMode ? base_url('startup') : base_url('input');
        $isRegOpEdit = $isEditMode && $this->isRegularOperator();

        if ($isEditMode) {
            if ($isRegOpEdit) {
                // Operator tidak boleh mengubah header transaksi saat edit
                $modelVal     = (string)($existingRow['model'] ?? $this->request->getVar('model-txt'));
                $lotnoVal     = (string)($existingRow['lotno'] ?? $this->request->getVar('lotno-txt'));
                $machnoVal    = (string)($existingRow['machno'] ?? $this->request->getVar('machno-txt'));
                $empidVal     = (string)($existingRow['empid'] ?? $this->request->getVar('empid-txt'));
                $groupVal     = (string)($existingRow['group'] ?? $this->request->getVar('group-txt'));
                $shiftVal     = (string)($existingRow['shift'] ?? $shiftVal);
                $operatorName = (string)($existingRow['name'] ?? $operatorName);
                $rowCreatedAt = null; // Pertahankan created_at asli
                $origCreated  = !empty($existingRow['created_at']) ? $existingRow['created_at'] : date('Y-m-d H:i:s');
                $workDate     = !empty($existingRow['work_date']) ? $existingRow['work_date'] : calculateWorkDate($origCreated, $shiftVal);
            } else {
                // Non-Operator boleh mengubah header transaksi (Date hanya bisa diubah oleh Admin)
                $modelVal  = (string)$this->request->getVar('model-txt');
                $lotnoVal  = (string)$this->request->getVar('lotno-txt');
                $machnoVal = (string)$this->request->getVar('machno-txt');
                $empidVal  = (string)$this->request->getVar('empid-txt');
                $groupVal  = (string)$this->request->getVar('group-txt');

                $origCreated   = !empty($existingRow['created_at']) ? $existingRow['created_at'] : date('Y-m-d H:i:s');
                $origShiftNorm = strtoupper(trim((string)($existingRow['shift'] ?? '')));
                if ($origShiftNorm === '3') $origShiftNorm = 'C';

                if ($isAdmin) {
                    $dateCheck = validateInputChecksheetDate($this->request->getVar('date'), true);
                    if (!$dateCheck['valid']) {
                        session()->setFlashdata('message', $dateCheck['error']);
                        return redirect()->to(base_url('startup/edit/' . $number));
                    }
                    $origDate = date('Y-m-d', strtotime($origCreated));
                    $origTime = date('H:i:s', strtotime($origCreated));
                    if ($dateCheck['date'] !== $origDate) {
                        $rowCreatedAt = $dateCheck['date'] . ' ' . $origTime;
                        $workDate     = calculateWorkDate($rowCreatedAt, $shiftVal);
                    } else {
                        $rowCreatedAt = null;
                        $workDate     = ($shiftVal !== $origShiftNorm || empty($existingRow['work_date']))
                            ? calculateWorkDate($origCreated, $shiftVal)
                            : $existingRow['work_date'];
                    }
                } else {
                    // Non-Admin tidak boleh mengubah Date di halaman Edit (Option B)
                    $rowCreatedAt = null;
                    $workDate     = ($shiftVal !== $origShiftNorm || empty($existingRow['work_date']))
                        ? calculateWorkDate($origCreated, $shiftVal)
                        : $existingRow['work_date'];
                }
            }
        } else {
            $dateCheck = validateInputChecksheetDate($this->request->getVar('date'), $isAdmin);
            if (!$dateCheck['valid']) {
                session()->setFlashdata('message', $dateCheck['error']);
                return redirect()->to(base_url('input'));
            }
            $inputDate = $dateCheck['date'];
            if ($inputDate < date('Y-m-d') && $shiftVal === 'C' && (int)date('H') < 7) {
                $customCreatedAt = $inputDate . ' 23:30:00';
            } else {
                $customCreatedAt = $inputDate . ' ' . date('H:i:s');
            }

            $modelVal     = (string)$this->request->getVar('model-txt');
            $lotnoVal     = (string)$this->request->getVar('lotno-txt');
            $machnoVal    = (string)$this->request->getVar('machno-txt');
            $empidVal     = (string)$this->request->getVar('empid-txt');
            $groupVal     = (string)$this->request->getVar('group-txt');
            $rowCreatedAt = $customCreatedAt;
            $workDate     = calculateWorkDate($rowCreatedAt, $shiftVal);

            try {
                (new \App\Libraries\LongHolidayService())->replacePendingHolidayOnSubmit(
                    (string)$this->request->getVar('process-txt'),
                    $machnoVal,
                    $workDate
                );
            } catch (\Throwable $e) {
                log_message('error', 'Startup::createStartup replacePendingHolidayOnSubmit error: ' . $e->getMessage());
            }
        }

        $suffixes = ['a', 'b', 'c', 'd', 'e'];
        foreach ($suffixes as $idx => $sfx) {
            $blockNo = $idx + 1;
            $rowPayload = [
                'number'         => $number,
                'par000'         => $blockNo,
                'device'         => (string)$this->request->getVar('device-txt'),
                'model'          => $modelVal,
                'preset_variant' => $presetVariantVal !== '' ? $presetVariantVal : ($existingRow['preset_variant'] ?? null),
                'process'        => $processCode,
                'lotno'          => $lotnoVal,
                'machno'         => $machnoVal,
                'revisi'         => (string)($this->request->getVar('revisi-txt') ?: ($existingRow['revisi'] ?? '')),
                'empid'          => $empidVal,
                'group'          => $groupVal,
                'shift'          => $shiftVal,
                'work_date'      => $workDate,
                'name'           => $operatorName,
                'created_at'     => $rowCreatedAt,
            ];

            $collected = \App\Libraries\ExtraParamsHelper::collectPostedParams($this->request, $sfx, $blockNo === 1);
            for ($p = 1; $p <= 46; $p++) {
                $key = 'par' . str_pad((string)$p, 3, '0', STR_PAD_LEFT);
                $rowPayload[$key] = $collected[$key] ?? null;
                if ($blockNo === 1 && in_array($key . '_unit', ['par015_unit', 'par016_unit', 'par018_unit', 'par019_unit', 'par020_unit', 'par021_unit']) && $this->request->getVar($key . '_unit') !== null) {
                    $rowPayload[$key . '_unit'] = trim((string)$this->request->getVar($key . '_unit'));
                }
            }
            // Parameter UNLIMITED (par047+) akan otomatis dikemas ke extra_params JSON oleh StartupModel::addProses
            foreach ($collected as $cKey => $cVal) {
                if (preg_match('/^par(\d+)$/i', (string)$cKey, $mC) && (int)$mC[1] > 46) {
                    $rowPayload[$cKey] = $cVal;
                }
            }

            $res = $this->StartupModel->addProses($rowPayload);

            if ((int)$cnt_input === $blockNo) {
                session()->setFlashdata('message', $res ? ($isEdit ? 'Perbaikan Form Startup Berhasil Disimpan!' : 'Input Berhasil') : 'Input Failed!');
                return redirect()->to($redirectUrl);
            }
        }

        return redirect()->to($redirectUrl);
    }
}