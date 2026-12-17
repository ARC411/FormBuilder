<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\InputModel;
use App\Models\ProductionModel;
use App\Models\EmpModel;
use CodeIgniter\CodeIgniter;

class LotHistory extends BaseController
{
    protected $session;
    protected $InputModel;
    
    public function __construct()
    {
        date_default_timezone_set('Asia/Jakarta');
        $this->InputModel = new InputModel();
        $this->ProductionModel = new ProductionModel();
        $this->EmpModel = new EmpModel();
        $this->session = \Config\Services::session();
        $this->session->start();
    }

    private function resolveDeviceFilter(): string
    {
        $role    = strtolower((string)($this->session->get('role') ?? ''));
        $isAdmin = (bool)($this->session->get('isadmin') ?? false);

        if (!$isAdmin && $role === 'sl') {
            return 'sl';
        }
        if (!$isAdmin && $role === 'fl') {
            return 'fl';
        }
        // Admin, all, qc, bebas, atau pengunjung publik melihat seluruh device
        return '';
    }

    public function index()
    {
        $data = [
            'title' => 'Lot History | Startup Management',
        ];

        return view("lot-history", $data);
    }

    public function datatable()
    {
        $r = $this->request;

        $orderData = $r->getGet('order');
        $order = (!empty($orderData) && is_array($orderData))
            ? $orderData[0]
            : ['column' => 1, 'dir' => 'desc'];

        $searchData = $r->getGet('search');
        $searchValue = (!empty($searchData) && isset($searchData['value']))
            ? trim((string)$searchData['value'])
            : '';

        $startParam = max((int)$r->getGet('start'), 0);
        $lenParam   = min(max((int)($r->getGet('length') ?: 25), 1), 100);
        $colParam   = (int)($order['column'] ?? 1);
        $dirParam   = (string)($order['dir'] ?? 'desc');
        $device     = $this->resolveDeviceFilter();

        $res = $this->ProductionModel->getLotHistoryDatatable(
            $startParam,
            $lenParam,
            $searchValue,
            $colParam,
            $dirParam,
            $device
        );

        return $this->response->setJSON([
            'draw'            => (int)$r->getGet('draw'),
            'recordsTotal'    => $res['total'],
            'recordsFiltered' => $res['filtered'],
            'data'            => $res['rows'],
        ]);
    }
}