<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\LogActivityModel;
use App\Models\LotListModel;

class LotData extends BaseController
{
    protected $session;
    protected LotListModel $lotListModel;
    protected LogActivityModel $logActivityModel;

    public function __construct()
    {
        date_default_timezone_set('Asia/Jakarta');
        $this->session          = \Config\Services::session();
        $this->session->start();
        $this->lotListModel     = new LotListModel();
        $this->logActivityModel = new LogActivityModel();
    }

    /**
     * GET lot/list
     * Mengembalikan daftar Lot Number (tanpa masa expired) dari master lot_list
     * digabung dengan riwayat lot pada tabel production & foregoing dalam format Select2.
     */
    public function getList()
    {
        error_reporting(0);

        $device  = strtolower(trim((string) $this->request->getGet('device')));
        $process = strtolower(trim((string) $this->request->getGet('process')));
        $q       = strtoupper(trim((string) $this->request->getGet('q')));

        if ($device === '-' || $device === 'null') {
            $device = '';
        }
        if ($device === '' && $process !== '' && $process !== '-' && $process !== 'null' && strpos($process, '-') !== false) {
            $device = strtolower(trim(explode('-', $process)[0]));
        }

        $lotsMap = []; // lot_number => max_created_at

        $mergeLot = static function (array &$map, string $rawLot, string $createdAt): void {
            $lot = strtoupper(trim($rawLot));
            if ($lot === '' || $lot === '-') {
                return;
            }
            if (!isset($map[$lot]) || strcmp($createdAt, $map[$lot]) > 0) {
                $map[$lot] = $createdAt;
            }
        };

        try {
            $db = \Config\Database::connect();

            // 1. Dari master lot_list
            if ($db->tableExists('lot_list')) {
                $builder = $db->table('lot_list')
                    ->select('lot_number, MAX(created_at) AS last_at')
                    ->where('lot_number !=', '')
                    ->where('lot_number !=', '-');

                if ($device !== '') {
                    $builder->groupStart()
                        ->where('device', $device)
                        ->orWhere('device', '')
                    ->groupEnd();
                }
                if ($q !== '') {
                    $builder->like('lot_number', $q);
                }

                $rows = $builder->groupBy('lot_number')
                    ->orderBy('last_at', 'DESC')
                    ->limit(150)
                    ->get()
                    ->getResultArray();

                foreach ($rows as $r) {
                    $mergeLot($lotsMap, (string)($r['lot_number'] ?? ''), (string)($r['last_at'] ?? ''));
                }
            }

            // 2. Dari tabel transaksi (production & foregoing) tanpa batas tanggal expired
            foreach (['production', 'foregoing'] as $tbl) {
                if (!$db->tableExists($tbl)) {
                    continue;
                }
                $builder = $db->table($tbl)
                    ->select('UPPER(TRIM(lotno)) AS lot_val, MAX(created_at) AS last_at', false)
                    ->where('lotno IS NOT NULL', null, false)
                    ->where('TRIM(lotno) !=', '')
                    ->where('TRIM(lotno) !=', '-');

                if ($device !== '') {
                    $builder->where('LOWER(TRIM(device))', $device);
                }
                if ($q !== '') {
                    $builder->like('lotno', $q);
                }

                $rows = $builder->groupBy('UPPER(TRIM(lotno))', false)
                    ->orderBy('last_at', 'DESC')
                    ->limit(150)
                    ->get()
                    ->getResultArray();

                foreach ($rows as $r) {
                    $mergeLot($lotsMap, (string)($r['lot_val'] ?? ''), (string)($r['last_at'] ?? ''));
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'LotData::getList error: ' . $e->getMessage());
        }

        // Urutkan berdasarkan aktivitas terbaru DESC, lalu alfabetis ASC
        $items = [];
        foreach ($lotsMap as $lot => $lastAt) {
            $items[] = [
                'lot'     => $lot,
                'last_at' => $lastAt,
            ];
        }

        usort($items, static function ($a, $b) {
            $cmp = strcmp((string)$b['last_at'], (string)$a['last_at']);
            if ($cmp !== 0) {
                return $cmp;
            }
            return strcasecmp((string)$a['lot'], (string)$b['lot']);
        });

        $items = array_slice($items, 0, 100);
        $results = [];
        foreach ($items as $it) {
            $results[] = [
                'id'   => $it['lot'],
                'text' => $it['lot'],
            ];
        }

        return $this->response->setJSON(['results' => $results]);
    }

    /**
     * POST lot/auto-register
     * Mendaftarkan Lot Number baru dari form Input ke tabel lot_list secara otomatis.
     */
    public function autoRegister()
    {
        if (!$this->session->has('empid')) {
            return $this->response->setStatusCode(401)->setJSON([
                'status'  => 'error',
                'message' => 'Sesi login berakhir, silakan login kembali.',
            ]);
        }

        $device      = strtolower(trim((string) $this->request->getPost('device')));
        $processCode = strtolower(trim((string) $this->request->getPost('process_code')));
        $lotNumber   = strtoupper(trim((string) $this->request->getPost('lot_number')));

        if ($device === '-' || $device === 'null') {
            $device = '';
        }
        if ($device === '' && $processCode !== '' && $processCode !== '-' && strpos($processCode, '-') !== false) {
            $device = strtolower(trim(explode('-', $processCode)[0]));
        }

        if ($lotNumber === '' || $lotNumber === '-') {
            return $this->response->setJSON(['status' => 'ignored']);
        }

        $empId = trim((string) $this->session->get('empid'));

        try {
            $res = $this->lotListModel->registerLot($device, $processCode, $lotNumber, $empId);
            if ($res['status'] === 'registered') {
                $this->catatLogLot(
                    'AUTO-REGISTER LOT',
                    "Auto-register Lot Number baru '{$lotNumber}'" . ($device !== '' ? ' pada device ' . strtoupper($device) : '')
                );
            }

            return $this->response->setJSON($res);
        } catch (\Throwable $e) {
            log_message('error', 'LotData::autoRegister error: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON([
                'status'  => 'error',
                'message' => 'Gagal menyimpan Lot Number ke database.',
            ]);
        }
    }

    private function catatLogLot(string $aksi, string $detail): void
    {
        try {
            $this->logActivityModel->protect(false)->insert([
                'emp_id'        => (string) ($this->session->get('empid') ?? '-'),
                'type_activity' => $aksi,
                'activity'      => "[Lot - {$aksi}] {$detail}",
                'user'          => (string) ($this->session->get('name') ?? $this->session->get('empid') ?? '-'),
                'table_name'    => 'lot_list',
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal mencatat log LotData: ' . $e->getMessage());
        }
    }
}
