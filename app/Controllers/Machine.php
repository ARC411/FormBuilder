<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\MachineModel;
use App\Models\LogActivityModel;

class Machine extends BaseController
{
    protected $session;
    protected $logActivityModel;

    public function __construct()
    {
        $this->session          = \Config\Services::session();
        $this->logActivityModel = new LogActivityModel();
    }

    public function getList()
    {
        error_reporting(0);
        $processCode = $this->request->getGet('process'); 
        
        if (empty($processCode) || $processCode === '-' || $processCode === 'null') {
            return $this->response->setJSON([]);
        }

        try {
            $machineModel = new \App\Models\MachineModel();
            $mesin = $machineModel->getMachineByProcess($processCode);
            return $this->response->setJSON($mesin);
        } catch (\Throwable $th) {
            return $this->response->setJSON([]);
        }
    }

    public function index()
    {
        if (!$this->session->get('isadmin')) {
            return redirect()->to(base_url('/'))->with('message', 'Akses Ditolak: Khusus Admin!');
        }

        $db = \Config\Database::connect();
        $rows = $db->table('machine_list as m')
            ->select('m.id, m.process_code, m.machine_name, p.device as device_code, p.name as process_name, p.docno, p.type, d.name as device_name')
            ->join('proses as p', 'p.process_code = m.process_code', 'left')
            ->join('device as d', 'd.code = p.device', 'left')
            ->orderBy('m.id', 'DESC')
            ->get()
            ->getResultArray();

        $data = [
            'title'   => 'Machine Data',
            'devices' => $db->table('device')->orderBy('name', 'ASC')->get()->getResultArray(),
            'alldata' => $rows,
        ];
        
        return view('machine', $data); 
    }

    public function getProcessesByDevice()
    {
        if (!$this->session->get('isadmin')) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Akses Ditolak']);
        }

        $deviceCode = $this->request->getGet('device_code');
        $type = $this->request->getGet('type');

        $db = \Config\Database::connect();
        $processes = $db->table('proses')
                        ->where('device', $deviceCode)
                        ->where('type', $type)
                        ->get()
                        ->getResultArray();
        
        return $this->response->setJSON($processes);
    }

    public function save()
    {
        if (!$this->session->get('isadmin')) {
            return redirect()->to(base_url('/'))->with('message', 'Akses Ditolak!');
        }

        $process_code = trim((string) $this->request->getPost('process_code'));
        $rawArray     = $this->request->getPost('machine_names');
        $rawSingle    = $this->request->getPost('machine_name');

        $rawItems = [];
        if (is_array($rawArray)) {
            $rawItems = array_merge($rawItems, $rawArray);
        } elseif ($rawArray !== null) {
            $rawItems[] = $rawArray;
        }
        if (is_array($rawSingle)) {
            $rawItems = array_merge($rawItems, $rawSingle);
        } elseif ($rawSingle !== null) {
            $rawItems[] = $rawSingle;
        }

        $machineNames = [];
        $seenInput    = [];
        foreach ($rawItems as $item) {
            $parts = preg_split('/[\r\n,;]+/', (string) $item) ?: [];
            foreach ($parts as $part) {
                $clean = strtoupper(trim($part));
                if ($clean !== '' && !isset($seenInput[$clean])) {
                    $seenInput[$clean] = true;
                    $machineNames[]    = $clean;
                }
            }
        }

        if ($process_code === '' || empty($machineNames)) {
            return redirect()->back()->with('message', 'Data tidak boleh kosong.');
        }

        $machineModel = new MachineModel();
        $existingRows = $machineModel->where('process_code', $process_code)->findAll();
        $existingSet  = [];
        foreach ($existingRows as $er) {
            $eName = strtoupper(trim((string) ($er['machine_name'] ?? '')));
            if ($eName !== '') {
                $existingSet[$eName] = true;
            }
        }

        $inserted = [];
        $skipped  = [];
        $holidayService = new \App\Libraries\LongHolidayService();

        foreach ($machineNames as $mName) {
            if (isset($existingSet[$mName])) {
                $skipped[] = $mName;
                continue;
            }

            $machineModel->insert([
                'process_code' => $process_code,
                'machine_name' => $mName,
            ]);
            $existingSet[$mName] = true;
            $inserted[] = $mName;

            try {
                $holidayService->syncForMachine($process_code, $mName);
            } catch (\Throwable $e) {
                log_message('error', 'Machine::save syncForMachine error: ' . $e->getMessage());
            }
        }

        if (empty($inserted)) {
            return redirect()->back()->with('message', 'Gagal! Mesin ' . implode(', ', $skipped) . ' sudah terdaftar.');
        }

        // Catat ke Log Activity
        $this->catatLogMesin(
            'TAMBAH MESIN',
            "Menambahkan " . count($inserted) . " Machine Number baru (" . implode(', ', $inserted) . ") pada proses " . strtoupper($process_code),
            $process_code
        );

        $msg = 'Sukses! ' . count($inserted) . ' mesin berhasil ditambahkan (' . implode(', ', $inserted) . ').';
        if (!empty($skipped)) {
            $msg .= ' Dilewati karena sudah terdaftar: ' . implode(', ', $skipped) . '.';
        }

        return redirect()->to(base_url('machine'))->with('message', $msg);
    }

    public function deleteMachine($id)
    {
        if (!$this->session->get('isadmin')) {
            return $this->response->setStatusCode(403);
        }

        $machineModel = new MachineModel();
        $oldData      = $machineModel->find($id);

        $machineModel->delete($id);

        // Catat ke Log Activity
        if ($oldData) {
            $oldName = $oldData['machine_name'] ?? ('ID ' . $id);
            $oldProc = $oldData['process_code'] ?? 'machine';
            $this->catatLogMesin(
                'HAPUS MESIN',
                "Menghapus Machine Number '{$oldName}' dari proses " . strtoupper($oldProc),
                $oldProc
            );
        }
        
        return $this->response->setJSON(['status' => 'success']);
    }

    public function editMachineForm($id)
    {
        if (!$this->session->get('isadmin')) {
            return $this->response->setStatusCode(403);
        }

        $machineModel = new MachineModel();
        $data = [
            'machine' => $machineModel->find($id)
        ];

        return view('layout/edit-machine', $data);
    }

    public function updateMachine()
    {
        if (!$this->session->get('isadmin')) {
            return redirect()->to(base_url('/'));
        }

        $id           = $this->request->getPost('id');
        $process_code = $this->request->getPost('process_code');
        $machine_name = strtoupper(trim($this->request->getPost('machine_name')));

        $machineModel = new MachineModel();
        $oldData      = $machineModel->find($id);
        
        $machineModel->update($id, [
            'process_code' => $process_code,
            'machine_name' => $machine_name
        ]);

        try {
            (new \App\Libraries\LongHolidayService())->syncForMachine((string)$process_code, (string)$machine_name);
        } catch (\Throwable $e) {
            log_message('error', 'Machine::updateMachine syncForMachine error: ' . $e->getMessage());
        }

        // Catat ke Log Activity (lengkap dengan perbandingan data lama -> baru)
        $oldName = $oldData['machine_name'] ?? '-';
        $oldProc = isset($oldData['process_code']) ? strtoupper($oldData['process_code']) : '-';
        $newProc = strtoupper($process_code);

        $this->catatLogMesin(
            'EDIT MESIN',
            "Mengubah Machine Number dari '{$oldName}' ({$oldProc}) menjadi '{$machine_name}' ({$newProc})",
            $process_code
        );

        return redirect()->to(base_url('machine'))->with('message', "Sukses! Data mesin berhasil diperbarui.");
    }

    /**
     * POST machine/auto-register
     * Mendaftarkan Machine Number baru dari halaman Input (setelah konfirmasi user).
     */
    public function autoRegister()
    {
        if (!$this->session->has('empid')) {
            return $this->response->setStatusCode(401)->setJSON([
                'status'  => 'error',
                'message' => 'Sesi login berakhir, silakan login kembali.',
            ]);
        }

        $processCode = trim((string) $this->request->getPost('process_code'));
        $rawMachine  = (string) $this->request->getPost('machine_name');
        $machineName = strtoupper(trim((string) preg_replace('/\s+/', ' ', $rawMachine)));

        if ($processCode === '' || $processCode === '-' || $machineName === '' || $machineName === '-') {
            return $this->response->setJSON(['status' => 'ignored']);
        }

        $machineModel = new MachineModel();

        // Cek baik langsung di machine_list maupun via sibling process fallback
        $directExisting = $machineModel->where('process_code', $processCode)
            ->where('UPPER(TRIM(machine_name))', $machineName)
            ->first();

        if ($directExisting) {
            return $this->response->setJSON([
                'status'       => 'exists',
                'machine_name' => $machineName,
                'process_code' => $processCode,
            ]);
        }

        $resolved = $machineModel->getMachineByProcess($processCode);
        foreach ($resolved as $rm) {
            $rmName = strtoupper(trim((string) ($rm['machine_name'] ?? '')));
            if ($rmName === $machineName) {
                return $this->response->setJSON([
                    'status'       => 'exists',
                    'machine_name' => $machineName,
                    'process_code' => $processCode,
                ]);
            }
        }

        try {
            $machineModel->insert([
                'process_code' => $processCode,
                'machine_name' => $machineName,
            ]);

            try {
                (new \App\Libraries\LongHolidayService())->syncForMachine($processCode, $machineName);
            } catch (\Throwable $e) {
                log_message('error', 'Machine::autoRegister syncForMachine error: ' . $e->getMessage());
            }

            $this->catatLogMesin(
                'AUTO-REGISTER MESIN',
                "Auto-register Machine Number baru '{$machineName}' dari halaman Input pada proses " . strtoupper($processCode),
                $processCode
            );

            return $this->response->setJSON([
                'status'       => 'registered',
                'machine_name' => $machineName,
                'process_code' => $processCode,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Machine::autoRegister error: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON([
                'status'  => 'error',
                'message' => 'Gagal menyimpan Machine Number baru ke database.',
            ]);
        }
    }

    // --- HELPER PENCATAT LOG ACTIVITY MESIN ---
    private function catatLogMesin(string $aksi, string $detail, string $processCode = '')
    {
        try {
            $tableName = $processCode !== '' ? strtoupper($processCode) : 'machine';
            $pesan     = "[Machine - {$aksi}] {$detail}";

            if (method_exists($this->logActivityModel, 'logAction')) {
                $res = $this->logActivityModel->logAction($aksi, $pesan, $tableName);
                if ($res !== false) {
                    return;
                }
            }

            $this->logActivityModel->protect(false)->insert([
                'emp_id'        => (string)($this->session->get('empid') ?? 'admin'),
                'type_activity' => $aksi,
                'activity'      => $pesan,
                'user'          => (string)($this->session->get('name') ?? $this->session->get('empid') ?? 'admin'),
                'table_name'    => $tableName,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal mencatat Log Activity Machine: ' . $e->getMessage());
        }
    }
}