<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\InputModel;
use App\Models\ProductionModel;
use App\Models\EmpModel;
use CodeIgniter\CodeIgniter;

class Home extends BaseController
{
    protected $session;
    protected $InputModel;
    protected $ProductionModel;
    protected $EmpModel;

    public function __construct()
    {
        date_default_timezone_set('Asia/Jakarta');
        $this->InputModel = new InputModel();
        $this->ProductionModel = new ProductionModel();
        $this->EmpModel = new EmpModel();
        $this->session = \Config\Services::session();
        $this->session->start();
    }

    public function index(): string
    {
        $data = [
            'title' => 'Input | Startup Management',
            'validation' => \Config\Services::validation()
        ];
        return view('index', $data);
    }

    public function formProduction($device, $process): string
    {
        $data = [
            'title' => 'Input | Startup Management',
            'validation' => \Config\Services::validation()
        ];
        return view("/layout/" . $device . "/input/production/" . $process, $data);
    }

    public function formStartup($device, $process): string
    {
        $data = [
            'title' => 'Input | Startup Management',
            'validation' => \Config\Services::validation()
        ];
        return view("/layout/sl56/input/startup/" . $process, $data);
    }

    public function approve()
    {
        if (!$this->session->has('empid')) {
            session()->setFlashdata('message', 'Login terlebih dahulu');
            return redirect()->to(base_url('login'));
        }
        $data = [
            'title' => 'Approval | Startup Management',
            'validation' => \Config\Services::validation()
        ];
        return view('approval', $data);
    }

    public function approval(): string
    {
        $data = [
            'title' => 'History | Startup Management',
            'alldata' => $this->ProductionModel->getAll($_GET['dateStart'], $_GET['dateEnd'], $_GET['process'], $_GET['model'], $_GET['lotno'], $_GET['machno'])
        ];

        return view("/layout/approval/" . $_GET['process'], $data);
    }

    public function ajaxAutofill()
    {
        $empid = trim((string) $this->request->getGet('empid-txt'));

        if ($empid === '') {
            return $this->response->setJSON(['found' => false]);
        }

        if (strtolower($empid) === 'admin') {
            $autoShift = function_exists('getAutoShift') ? getAutoShift() : 'A';
            return $this->response->setJSON([
                'found'        => true,
                'empid'        => 'admin',
                'name'         => 'admin',
                'position'     => 'admin',
                'positionid'   => 'admin',
                'positionname' => 'admin',
                'deptid'       => 'ADMIN',
                'department'   => 'ADMIN',
                'groupid'      => 'ADMIN',
                'acc'          => $autoShift,
                'shift'        => $autoShift,
            ]);
        }

        $q = null;
        try {
            $q = $this->EmpModel->getEmp($empid);
            if (!$q) {
                $q = $this->EmpModel->getDataEmp($empid);
            }
        } catch (\Throwable $e) {
            log_message('error', 'ajaxAutofill error: ' . $e->getMessage());
        }

        if ($q) {
            $position = trim((string)($q->positionid ?? ''));
            if ($position === '') {
                $empData = $this->EmpModel->getDataEmp($empid);
                if ($empData && !empty($empData->positionid)) {
                    $position = trim((string) $empData->positionid);
                }
            }

            $shiftNorm = \App\Models\EmpModel::normalizeShift($q->acc ?? '');
            $deptId    = trim((string)($q->deptid ?? ''));
            $deptCat   = \App\Models\EmpModel::determineDepartmentCategory($deptId);
            $cleanName = \App\Models\EmpModel::normalizeName($q->name ?? '');

            return $this->response->setJSON([
                'found'        => true,
                'empid'        => trim((string)($q->empid ?? $empid)),
                'name'         => $cleanName !== '' ? $cleanName : strtoupper($empid),
                'position'     => $position !== '' ? $position : 'Operator',
                'positionid'   => $position !== '' ? $position : 'Operator',
                'positionname' => $position !== '' ? $position : 'Operator',
                'deptid'       => $deptId,
                'department'   => $deptCat,
                'groupid'      => trim((string)($q->groupid ?? '')),
                'acc'          => $shiftNorm,
                'shift'        => $shiftNorm,
            ]);
        }

        // Fallback ke session hanya jika EmpID sama dengan user yang sedang login
        $sessEmp = trim((string) $this->session->get('empid'));
        if ($sessEmp !== '' && strcasecmp($empid, $sessEmp) === 0) {
            $sessPos   = trim((string)($this->session->get('positionid') ?: 'Operator'));
            $sessShift = \App\Models\EmpModel::normalizeShift((string)($this->session->get('shift') ?? ''));
            return $this->response->setJSON([
                'found'        => true,
                'empid'        => $sessEmp,
                'name'         => (string)($this->session->get('name') ?: $sessEmp),
                'position'     => $sessPos,
                'positionid'   => $sessPos,
                'positionname' => $sessPos,
                'deptid'       => (string)($this->session->get('deptid') ?? ''),
                'department'   => (string)($this->session->get('department') ?? ''),
                'groupid'      => (string)($this->session->get('groupid') ?? ''),
                'acc'          => $sessShift,
                'shift'        => $sessShift,
            ]);
        }

        // Kembalikan HTTP 200 dengan found=false agar form tidak error 500 dan tidak menghapus isian manual
        return $this->response->setJSON([
            'found'        => false,
            'empid'        => $empid,
            'name'         => '',
            'position'     => '',
            'positionid'   => '',
            'positionname' => '',
            'groupid'      => '',
            'acc'          => '',
            'shift'        => '',
        ]);
    }

    public function data()
    {
        $data = [
            'title' => 'History | Startup Management',
            'alldata' => $this->ProductionModel->getAll($_GET['dateStart'], $_GET['dateEnd'], $_GET['process'], $_GET['model'], $_GET['lotno'], $_GET['machno'])
        ];

        return view("/layout/" . $_GET['device'] . "/history/production/" . $_GET['process'], $data);
    }

    public function history(): string
    {
        $data = [
            'title' => 'History | Startup Management',
        ];
        return view('history', $data);
    }

    public function test2()
    {
        $data = [
            'title' => 'History | Startup Management',
            'alldata' => $this->ProductionModel->getLotHistory($_GET['dateStart'], $_GET['dateEnd'], $_GET['process'], $_GET['model'], $_GET['lotno'], $_GET['machno'], $_GET['device'])
        ];
        return view('data', $data);
    }
}