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
        if(!$this->session->has('empid')){
            return redirect()->to(base_url()."login");
        }

        $data = [
            'title' => 'Input | Startup Management',
            'validation' => \Config\Services::validation()
        ];
        
        $device  = $this->request->getGet('device') ?? ($_GET['device'] ?? '');
        $process = $this->request->getGet('process') ?? ($_GET['process'] ?? '');

        if(empty($device) || empty($process)){
            return "";
        }

        $folder = $this->getFolderType($process);
        
        try {
            return view('/layout/'.$device."/input/".$folder."/".$process,$data);
        } catch (\Throwable $e) {
            // Kita keluarkan pesan exceptionnya agar tidak jadi Error 500 (blank) di frontend
            return "<div class='alert alert-danger shadow-sm' style='border-left:5px solid #dc3545;'><b>Form Belum Tersedia / Error:</b><br> " . $e->getMessage() . "</div>";
        }
    }

    public function formEdit()
    {
        $number = $this->request->getGet('number') ?? ($_GET['number'] ?? '');
        $data = [
            'title' => 'History | Startup Management',
            'alldata' => $this->StartupModel->getByNumber($number),
            'number' => $number
        ];
        
        if(empty($data['alldata'])) return "Data tidak ditemukan.";
        
        $folder = $this->getFolderType($data['alldata'][0]['process']);
        try {
            return view("/layout/".$data['alldata'][0]['device']."/input/".$folder."/".$data['alldata'][0]['process'],$data);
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

        if(empty($data['alldata'])) return "Data tidak ditemukan.";

        $folder = $this->getFolderType($data['alldata'][0]['process']);
        
        try {
            $machno = !empty($data['alldata'][0]['machno']) ? esc($data['alldata'][0]['machno']) : '';
            $machnoHidden = '<input type="hidden" id="detail-machno" value="' . $machno . '">';
            $tableHtml = view("/layout/".$data['alldata'][0]['device']."/history/".$folder."/".$data['alldata'][0]['process'],$data);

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
                'machnoHidden'=> $machnoHidden,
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
        if(!$this->session->has('empid')){
            session()->setFlashdata('message', 'Login terlebih dahulu');
            return redirect()->to(base_url()."login");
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

    public function createStartup()
    {
        if(!$this->session->has('empid')){
            return redirect()->to(base_url()."login");
        }

        $isEdit = !empty($this->request->getVar('number-edit'));
        $number = $isEdit ? $this->request->getVar('number-edit') : ($this->StartupModel->getLatestId()+1);
        $cnt_input = $this->request->getVar('cnt-proses') ? $this->request->getVar('cnt-proses') : 1; 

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
                'number'  => $number,
                'par000'  => $blockNo,
                'device'  => (string)$this->request->getVar('device-txt'),
                'model'   => $modelVal,
                'process' => (string)$this->request->getVar('process-txt'),
                'lotno'   => $lotnoVal,
                'machno'  => $machnoVal,
                'empid'   => $empidVal,
                'group'   => $groupVal,
                'shift'   => $shiftVal,
                'work_date' => $workDate,
                'name'    => $operatorName,
                'created_at' => $rowCreatedAt,
            ];

            for ($p = 1; $p <= 46; $p++) {
                $key = 'par' . str_pad((string)$p, 3, '0', STR_PAD_LEFT);
                $valSfx = $this->request->getVar($key . $sfx);
                if ($blockNo === 1) {
                    $finalVal = ($valSfx !== null) ? $valSfx : $this->request->getVar($key);
                    if (($finalVal === null || trim((string)$finalVal) === '') && $this->request->getVar($key . '_val') !== null) {
                        $rawNum = str_replace(',', '.', trim((string)$this->request->getVar($key . '_val')));
                        $rawUnit = trim((string)($this->request->getVar($key . '_unit') ?? ''));
                        if ($rawNum !== '') {
                            $finalVal = $rawUnit !== '' ? ($rawNum . ' ' . $rawUnit) : $rawNum;
                        }
                    }
                    $rowPayload[$key] = $finalVal;

                    if (in_array($key . '_unit', ['par015_unit', 'par016_unit', 'par018_unit', 'par019_unit', 'par020_unit', 'par021_unit']) && $this->request->getVar($key . '_unit') !== null) {
                        $rowPayload[$key . '_unit'] = trim((string)$this->request->getVar($key . '_unit'));
                    }
                } else {
                    $rowPayload[$key] = $valSfx;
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