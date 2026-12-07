<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\LogActivityModel;
use CodeIgniter\CodeIgniter;

class LogActivity extends BaseController
{
    protected $session;
    public function __construct()
    {
        date_default_timezone_set('Asia/Jakarta');
        $this->LogActivityModel = new LogActivityModel();
        $this->session = \Config\Services::session();
        $this->session->start();
    }

    public function index()
    {
        if (!$this->session->has('empid')) {
            return redirect()->to(base_url('login'));
        }
        if (!$this->session->get('isadmin')) {
            return redirect()->to(base_url('home'));
        }
        $data = [
            'title' => 'Log Activity | Startup Management',
            'alldata' => $this->LogActivityModel->getAll()
        ];
        return view('log-activity', $data);
    }

}
