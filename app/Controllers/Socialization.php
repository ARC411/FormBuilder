<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\EmpModel;
use App\Models\SocializationFormModel;
use App\Models\SocializationRecipientModel;
use Dompdf\Dompdf;
use Dompdf\Options;

class Socialization extends BaseController
{
    protected $session;
    protected SocializationFormModel $formModel;
    protected SocializationRecipientModel $recipientModel;
    protected static bool $tablesChecked = false;

    public const DOC_TYPE_OPTIONS = [
        'QC Plan',
        'Work Instruction',
        'OPL',
        'Record/form/LPCS',
    ];

    public const AFFECTED_DOC_OPTIONS = [
        'QC Plan',
        'Work Instruction',
        'OPL',
        'Record/form/LPCS',
        'None',
    ];

    public const METHOD_OPTIONS = [
        'Direct Training'   => 'Direct Training (Originator → Employee)',
        'Sequence Training' => 'Sequence Training (Foreman/Leader → Employee other working group)',
        'Other'             => 'Other',
    ];

    public function __construct()
    {
        $this->session = \Config\Services::session();

        if (!self::$tablesChecked) {
            try {
                SocializationFormModel::ensureTables();
                self::$tablesChecked = true;
            } catch (\Throwable $e) {
                log_message('error', 'Gagal memastikan tabel socialization: ' . $e->getMessage());
            }
        }

        $this->formModel      = new SocializationFormModel();
        $this->recipientModel = new SocializationRecipientModel();
    }

    private function requireLogin(bool $isAjax = false)
    {
        if (!$this->session->get('empid')) {
            if ($isAjax) {
                return $this->response->setStatusCode(401)->setJSON([
                    'status'  => 'error',
                    'message' => 'Silakan login terlebih dahulu.',
                ]);
            }

            return redirect()->to(base_url('login'))
                ->with('message', 'Silakan login terlebih dahulu untuk mengakses Form Sosialisasi.');
        }

        return null;
    }

    private function getCurrentUser(): array
    {
        $empid      = (string) $this->session->get('empid');
        $name       = (string) ($this->session->get('name') ?? $empid);
        $positionid = (string) ($this->session->get('positionid') ?? '');
        $deptid     = (string) ($this->session->get('deptid') ?? '');
        $isAdmin    = (bool) $this->session->get('isadmin');
        $isOperator = (stripos($positionid, 'operator') !== false);

        return [
            'empid'                 => $empid,
            'name'                  => $name,
            'positionid'            => $positionid,
            'deptid'                => $deptid,
            'is_admin'              => $isAdmin,
            'is_operator'           => $isOperator,
            'can_confirm_sec_head'  => (!$isOperator || $isAdmin),
        ];
    }

    private function canManageForm(array $form, array $user): bool
    {
        return $user['is_admin'] || ((string) $form['created_by_empid'] === $user['empid']);
    }

    private function normalizeDate(?string $val): ?string
    {
        $val = trim((string) $val);
        return $val === '' ? null : $val;
    }

    private function decodeJsonArray(?string $val): array
    {
        if (empty($val)) {
            return [];
        }
        $decoded = json_decode($val, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Halaman daftar seluruh Form Sosialisasi (EC-EG-001)
     */
    public function index()
    {
        if ($resp = $this->requireLogin()) {
            return $resp;
        }

        $user  = $this->getCurrentUser();
        $forms = $this->formModel->getAllWithSummary();

        foreach ($forms as &$f) {
            $f['doc_types_arr'] = $this->decodeJsonArray($f['doc_types'] ?? null);
        }
        unset($f);

        return view('socialization/index', [
            'title' => 'Form Sosialisasi (EC-EG-001)',
            'forms' => $forms,
            'user'  => $user,
        ]);
    }

    /**
     * Halaman buat Form Sosialisasi baru
     */
    public function create()
    {
        if ($resp = $this->requireLogin()) {
            return $resp;
        }

        $user = $this->getCurrentUser();

        return view('socialization/form', [
            'title'               => 'Buat Form Sosialisasi - EC-EG-001',
            'mode'                => 'create',
            'form'                => null,
            'docTypesSelected'    => [],
            'affectedSelected'    => [],
            'user'                => $user,
            'docTypeOptions'      => self::DOC_TYPE_OPTIONS,
            'affectedDocOptions'  => self::AFFECTED_DOC_OPTIONS,
            'methodOptions'       => self::METHOD_OPTIONS,
        ]);
    }

    /**
     * Simpan Form Sosialisasi baru + daftar penerima awal (opsional)
     */
    public function store()
    {
        if ($resp = $this->requireLogin()) {
            return $resp;
        }

        $user = $this->getCurrentUser();

        $documentNo = trim((string) $this->request->getPost('document_no'));
        $subject    = trim((string) $this->request->getPost('subject'));
        $originator = trim((string) $this->request->getPost('originator'));

        if ($documentNo === '' || $subject === '' || $originator === '') {
            return redirect()->back()->withInput()
                ->with('error', 'Document No., Subject, dan Originator wajib diisi.');
        }

        $docTypes     = (array) $this->request->getPost('doc_types');
        $affectedDocs = (array) $this->request->getPost('affected_docs');
        $method       = trim((string) $this->request->getPost('method'));
        $methodOther  = $method === 'Other' ? trim((string) $this->request->getPost('method_other')) : null;

        $trainerName = trim((string) $this->request->getPost('trainer_name'));
        if ($trainerName === '') {
            $trainerName = $user['name'];
        }

        $data = [
            'doc_types'             => json_encode(array_values($docTypes)),
            'document_no'           => $documentNo,
            'subject'               => $subject,
            'originator'            => $originator,
            'effective_date'        => $this->normalizeDate($this->request->getPost('effective_date')),
            'drf_date'              => $this->normalizeDate($this->request->getPost('drf_date')),
            'affected_docs'         => json_encode(array_values($affectedDocs)),
            'method'                => $method !== '' ? $method : 'Direct Training',
            'method_other'          => $methodOther,
            'trainer_name'          => $trainerName,
            'trainer_empid'         => $user['empid'],
            'socialization_date'    => $this->normalizeDate($this->request->getPost('socialization_date')) ?? date('Y-m-d'),
            'implementation_record' => trim((string) $this->request->getPost('implementation_record')) ?: null,
            'model_name'            => trim((string) $this->request->getPost('model_name')) ?: null,
            'lot_number'            => trim((string) $this->request->getPost('lot_number')) ?: null,
            'remarks'               => trim((string) $this->request->getPost('remarks')) ?: null,
            'status'                => 'OPEN',
            'created_by_empid'      => $user['empid'],
            'created_by_name'       => $user['name'],
        ];

        $formId = $this->formModel->insert($data, true);

        // Simpan daftar penerima awal jika diisi
        $recNames  = (array) $this->request->getPost('recipient_name');
        $recEmps   = (array) $this->request->getPost('recipient_emp_no');
        $recWgs    = (array) $this->request->getPost('recipient_wg');
        $recSigned = (array) $this->request->getPost('recipient_signed');

        $seq = 1;
        $now = date('Y-m-d H:i:s');
        $seenEmps = [];

        foreach ($recNames as $idx => $rName) {
            $rName = trim((string) $rName);
            $rEmp  = trim((string) ($recEmps[$idx] ?? ''));
            $rWg   = trim((string) ($recWgs[$idx] ?? ''));
            $isSig = !empty($recSigned[$idx]) ? 1 : 0;

            if ($rName === '' && $rEmp === '') {
                continue;
            }
            if ($rEmp !== '' && isset($seenEmps[strtolower($rEmp)])) {
                continue;
            }
            if ($rEmp !== '') {
                $seenEmps[strtolower($rEmp)] = true;
            }

            $this->recipientModel->insert([
                'form_id'         => $formId,
                'seq_no'          => $seq++,
                'name'            => $rName !== '' ? $rName : $rEmp,
                'emp_no'          => $rEmp !== '' ? $rEmp : '-',
                'wg'              => $rWg !== '' ? $rWg : null,
                'is_signed'       => $isSig,
                'signed_at'       => $isSig ? $now : null,
                'signed_by_empid' => $isSig ? $user['empid'] : null,
                'created_at'      => $now,
            ]);
        }

        return redirect()->to(base_url('sosialisasi/detail/' . $formId))
            ->with('success', 'Form Sosialisasi berhasil dibuat.');
    }

    /**
     * Halaman detail Form Sosialisasi + Stempel Sign + Konfirmasi Section Head & Doc Control
     */
    public function detail($id)
    {
        if ($resp = $this->requireLogin()) {
            return $resp;
        }

        $form = $this->formModel->find((int) $id);
        if (!$form) {
            return redirect()->to(base_url('sosialisasi'))
                ->with('error', 'Form Sosialisasi tidak ditemukan.');
        }

        $user       = $this->getCurrentUser();
        $recipients = $this->recipientModel->getByFormId((int) $id);

        $currentUserRecipient = null;
        foreach ($recipients as $r) {
            if (strcasecmp((string) $r['emp_no'], $user['empid']) === 0) {
                $currentUserRecipient = $r;
                break;
            }
        }

        return view('socialization/detail', [
            'title'                => 'Detail Form Sosialisasi - ' . $form['document_no'],
            'form'                 => $form,
            'docTypesSelected'     => $this->decodeJsonArray($form['doc_types'] ?? null),
            'affectedSelected'     => $this->decodeJsonArray($form['affected_docs'] ?? null),
            'recipients'           => $recipients,
            'user'                 => $user,
            'canManage'            => $this->canManageForm($form, $user),
            'currentUserRecipient' => $currentUserRecipient,
            'docTypeOptions'       => self::DOC_TYPE_OPTIONS,
            'affectedDocOptions'   => self::AFFECTED_DOC_OPTIONS,
            'methodOptions'        => self::METHOD_OPTIONS,
        ]);
    }

    /**
     * Halaman edit Form Sosialisasi (khusus pembuat / Admin)
     */
    public function edit($id)
    {
        if ($resp = $this->requireLogin()) {
            return $resp;
        }

        $form = $this->formModel->find((int) $id);
        if (!$form) {
            return redirect()->to(base_url('sosialisasi'))
                ->with('error', 'Form Sosialisasi tidak ditemukan.');
        }

        $user = $this->getCurrentUser();
        if (!$this->canManageForm($form, $user)) {
            return redirect()->to(base_url('sosialisasi/detail/' . $id))
                ->with('error', 'Akses ditolak: hanya pembuat form atau Admin yang dapat mengedit.');
        }

        return view('socialization/form', [
            'title'               => 'Edit Form Sosialisasi - ' . $form['document_no'],
            'mode'                => 'edit',
            'form'                => $form,
            'docTypesSelected'    => $this->decodeJsonArray($form['doc_types'] ?? null),
            'affectedSelected'    => $this->decodeJsonArray($form['affected_docs'] ?? null),
            'user'                => $user,
            'docTypeOptions'      => self::DOC_TYPE_OPTIONS,
            'affectedDocOptions'  => self::AFFECTED_DOC_OPTIONS,
            'methodOptions'       => self::METHOD_OPTIONS,
        ]);
    }

    /**
     * Simpan perubahan Form Sosialisasi (khusus pembuat / Admin)
     */
    public function update($id)
    {
        if ($resp = $this->requireLogin()) {
            return $resp;
        }

        $form = $this->formModel->find((int) $id);
        if (!$form) {
            return redirect()->to(base_url('sosialisasi'))
                ->with('error', 'Form Sosialisasi tidak ditemukan.');
        }

        $user = $this->getCurrentUser();
        if (!$this->canManageForm($form, $user)) {
            return redirect()->to(base_url('sosialisasi/detail/' . $id))
                ->with('error', 'Akses ditolak: hanya pembuat form atau Admin yang dapat mengedit.');
        }

        $documentNo = trim((string) $this->request->getPost('document_no'));
        $subject    = trim((string) $this->request->getPost('subject'));
        $originator = trim((string) $this->request->getPost('originator'));

        if ($documentNo === '' || $subject === '' || $originator === '') {
            return redirect()->back()->withInput()
                ->with('error', 'Document No., Subject, dan Originator wajib diisi.');
        }

        $docTypes     = (array) $this->request->getPost('doc_types');
        $affectedDocs = (array) $this->request->getPost('affected_docs');
        $method       = trim((string) $this->request->getPost('method'));
        $methodOther  = $method === 'Other' ? trim((string) $this->request->getPost('method_other')) : null;

        $this->formModel->update((int) $id, [
            'doc_types'             => json_encode(array_values($docTypes)),
            'document_no'           => $documentNo,
            'subject'               => $subject,
            'originator'            => $originator,
            'effective_date'        => $this->normalizeDate($this->request->getPost('effective_date')),
            'drf_date'              => $this->normalizeDate($this->request->getPost('drf_date')),
            'affected_docs'         => json_encode(array_values($affectedDocs)),
            'method'                => $method !== '' ? $method : 'Direct Training',
            'method_other'          => $methodOther,
            'trainer_name'          => trim((string) $this->request->getPost('trainer_name')) ?: $form['trainer_name'],
            'socialization_date'    => $this->normalizeDate($this->request->getPost('socialization_date')),
            'implementation_record' => trim((string) $this->request->getPost('implementation_record')) ?: null,
            'model_name'            => trim((string) $this->request->getPost('model_name')) ?: null,
            'lot_number'            => trim((string) $this->request->getPost('lot_number')) ?: null,
            'remarks'               => trim((string) $this->request->getPost('remarks')) ?: null,
        ]);

        return redirect()->to(base_url('sosialisasi/detail/' . $id))
            ->with('success', 'Perubahan Form Sosialisasi berhasil disimpan.');
    }

    /**
     * Hapus Form Sosialisasi (khusus pembuat / Admin)
     */
    public function delete($id)
    {
        if ($resp = $this->requireLogin()) {
            return $resp;
        }

        $form = $this->formModel->find((int) $id);
        if (!$form) {
            return redirect()->to(base_url('sosialisasi'))
                ->with('error', 'Form Sosialisasi tidak ditemukan.');
        }

        $user = $this->getCurrentUser();
        if (!$this->canManageForm($form, $user)) {
            return redirect()->to(base_url('sosialisasi'))
                ->with('error', 'Akses ditolak: hanya pembuat form atau Admin yang dapat menghapus.');
        }

        $this->formModel->delete((int) $id);

        return redirect()->to(base_url('sosialisasi'))
            ->with('success', 'Form Sosialisasi berhasil dihapus.');
    }

    /**
     * Karyawan yang sedang login menandatangani (Stempel) penerimaan sosialisasi
     */
    public function signSelf($id)
    {
        if ($resp = $this->requireLogin()) {
            return $resp;
        }

        $form = $this->formModel->find((int) $id);
        if (!$form) {
            return redirect()->to(base_url('sosialisasi'))
                ->with('error', 'Form Sosialisasi tidak ditemukan.');
        }

        $user = $this->getCurrentUser();
        $wg   = trim((string) $this->request->getPost('wg'));
        if ($wg === '') {
            $wg = $user['deptid'] ?: '-';
        }

        $existing = $this->recipientModel
            ->where('form_id', (int) $id)
            ->where('emp_no', $user['empid'])
            ->first();

        $now = date('Y-m-d H:i:s');

        if ($existing) {
            if ((int) $existing['is_signed'] === 1) {
                return redirect()->to(base_url('sosialisasi/detail/' . $id))
                    ->with('info', 'Anda sudah memberikan stempel tanda tangan pada form ini.');
            }

            $this->recipientModel->update($existing['id'], [
                'wg'              => $wg !== '-' ? $wg : $existing['wg'],
                'is_signed'       => 1,
                'signed_at'       => $now,
                'signed_by_empid' => $user['empid'],
            ]);
        } else {
            $this->recipientModel->insert([
                'form_id'         => (int) $id,
                'seq_no'          => $this->recipientModel->getNextSeqNo((int) $id),
                'name'            => $user['name'],
                'emp_no'          => $user['empid'],
                'wg'              => $wg,
                'is_signed'       => 1,
                'signed_at'       => $now,
                'signed_by_empid' => $user['empid'],
                'created_at'      => $now,
            ]);
        }

        return redirect()->to(base_url('sosialisasi/detail/' . $id))
            ->with('success', 'Stempel tanda tangan penerimaan sosialisasi Anda berhasil dicatat.');
    }

    /**
     * Tambah penerima sosialisasi dari halaman detail (pembuat / Admin)
     */
    public function addRecipient($id)
    {
        if ($resp = $this->requireLogin()) {
            return $resp;
        }

        $form = $this->formModel->find((int) $id);
        if (!$form) {
            return redirect()->to(base_url('sosialisasi'))
                ->with('error', 'Form Sosialisasi tidak ditemukan.');
        }

        $user = $this->getCurrentUser();
        if (!$this->canManageForm($form, $user)) {
            return redirect()->to(base_url('sosialisasi/detail/' . $id))
                ->with('error', 'Akses ditolak.');
        }

        $name     = trim((string) $this->request->getPost('name'));
        $empNo    = trim((string) $this->request->getPost('emp_no'));
        $wg       = trim((string) $this->request->getPost('wg'));
        $isSigned = $this->request->getPost('is_signed') ? 1 : 0;

        if ($name === '' || $empNo === '') {
            return redirect()->to(base_url('sosialisasi/detail/' . $id))
                ->with('error', 'Nama dan Empl. No peserta wajib diisi.');
        }

        $dup = $this->recipientModel
            ->where('form_id', (int) $id)
            ->where('emp_no', $empNo)
            ->first();

        if ($dup) {
            return redirect()->to(base_url('sosialisasi/detail/' . $id))
                ->with('error', 'Karyawan dengan Empl. No ' . $empNo . ' sudah terdaftar pada form ini.');
        }

        $now = date('Y-m-d H:i:s');
        $this->recipientModel->insert([
            'form_id'         => (int) $id,
            'seq_no'          => $this->recipientModel->getNextSeqNo((int) $id),
            'name'            => $name,
            'emp_no'          => $empNo,
            'wg'              => $wg !== '' ? $wg : null,
            'is_signed'       => $isSigned,
            'signed_at'       => $isSigned ? $now : null,
            'signed_by_empid' => $isSigned ? $user['empid'] : null,
            'created_at'      => $now,
        ]);

        return redirect()->to(base_url('sosialisasi/detail/' . $id))
            ->with('success', 'Peserta sosialisasi berhasil ditambahkan.');
    }

    /**
     * Berikan stempel tanda tangan pada baris peserta yang belum distempel
     */
    public function stampRecipient($formId, $recipientId)
    {
        if ($resp = $this->requireLogin()) {
            return $resp;
        }

        $form = $this->formModel->find((int) $formId);
        $rec  = $this->recipientModel->find((int) $recipientId);
        if (!$form || !$rec || (int) $rec['form_id'] !== (int) $formId) {
            return redirect()->to(base_url('sosialisasi'))
                ->with('error', 'Data peserta tidak ditemukan.');
        }

        $user    = $this->getCurrentUser();
        $isOwner = (strcasecmp((string) $rec['emp_no'], $user['empid']) === 0);

        if (!$isOwner && !$this->canManageForm($form, $user)) {
            return redirect()->to(base_url('sosialisasi/detail/' . $formId))
                ->with('error', 'Akses ditolak untuk memberi stempel peserta ini.');
        }

        $this->recipientModel->update((int) $recipientId, [
            'is_signed'       => 1,
            'signed_at'       => date('Y-m-d H:i:s'),
            'signed_by_empid' => $user['empid'],
        ]);

        return redirect()->to(base_url('sosialisasi/detail/' . $formId))
            ->with('success', 'Stempel tanda tangan berhasil diterapkan untuk ' . $rec['name'] . '.');
    }

    /**
     * Hapus baris peserta (pembuat / Admin)
     */
    public function deleteRecipient($formId, $recipientId)
    {
        if ($resp = $this->requireLogin()) {
            return $resp;
        }

        $form = $this->formModel->find((int) $formId);
        $rec  = $this->recipientModel->find((int) $recipientId);
        if (!$form || !$rec || (int) $rec['form_id'] !== (int) $formId) {
            return redirect()->to(base_url('sosialisasi'))
                ->with('error', 'Data peserta tidak ditemukan.');
        }

        $user = $this->getCurrentUser();
        if (!$this->canManageForm($form, $user)) {
            return redirect()->to(base_url('sosialisasi/detail/' . $formId))
                ->with('error', 'Akses ditolak.');
        }

        $this->recipientModel->delete((int) $recipientId);
        $this->recipientModel->resequence((int) $formId);

        return redirect()->to(base_url('sosialisasi/detail/' . $formId))
            ->with('success', 'Peserta berhasil dihapus dari daftar.');
    }

    /**
     * Bagian III: Konfirmasi & Stempel Section Head
     */
    public function confirmSectionHead($id)
    {
        if ($resp = $this->requireLogin()) {
            return $resp;
        }

        $form = $this->formModel->find((int) $id);
        if (!$form) {
            return redirect()->to(base_url('sosialisasi'))
                ->with('error', 'Form Sosialisasi tidak ditemukan.');
        }

        $user = $this->getCurrentUser();
        if (!$user['can_confirm_sec_head']) {
            return redirect()->to(base_url('sosialisasi/detail/' . $id))
                ->with('error', 'Akses ditolak: hanya Section Head / Non-Operator atau Admin yang dapat melakukan konfirmasi Bagian III.');
        }

        $implRecord    = trim((string) $this->request->getPost('implementation_record'));
        $confirmedDate = $this->normalizeDate($this->request->getPost('confirmed_date')) ?? date('Y-m-d');
        $newStatus     = ($form['status'] === 'RETURNED') ? 'RETURNED' : 'CONFIRMED';

        $this->formModel->update((int) $id, [
            'implementation_record' => $implRecord !== '' ? $implRecord : $form['implementation_record'],
            'confirmed_date'        => $confirmedDate,
            'confirmed_by_empid'    => $user['empid'],
            'confirmed_by_name'     => $user['name'],
            'confirmed_at'          => date('Y-m-d H:i:s'),
            'status'                => $newStatus,
        ]);

        return redirect()->to(base_url('sosialisasi/detail/' . $id))
            ->with('success', 'Bagian III berhasil dikonfirmasi dan diberi stempel Section Head.');
    }

    /**
     * Bagian IV: Return to Document Control Section (Admin / Doc Control)
     */
    public function returnDocControl($id)
    {
        if ($resp = $this->requireLogin()) {
            return $resp;
        }

        $form = $this->formModel->find((int) $id);
        if (!$form) {
            return redirect()->to(base_url('sosialisasi'))
                ->with('error', 'Form Sosialisasi tidak ditemukan.');
        }

        $user = $this->getCurrentUser();
        if (!$user['is_admin']) {
            return redirect()->to(base_url('sosialisasi/detail/' . $id))
                ->with('error', 'Akses ditolak: hanya Admin / Document Control yang dapat mencatat pengembalian Bagian IV.');
        }

        $returnDate = $this->normalizeDate($this->request->getPost('return_doc_control_date')) ?? date('Y-m-d');

        $this->formModel->update((int) $id, [
            'return_doc_control_date'     => $returnDate,
            'return_doc_control_by_empid' => $user['empid'],
            'return_doc_control_by_name'  => $user['name'],
            'return_doc_control_at'       => date('Y-m-d H:i:s'),
            'status'                      => 'RETURNED',
        ]);

        return redirect()->to(base_url('sosialisasi/detail/' . $id))
            ->with('success', 'Pengembalian ke Document Control Section (Bagian IV) berhasil dicatat.');
    }

    /**
     * AJAX Lookup data karyawan berdasarkan Empl. No (autofill Name & WG)
     */
    public function lookupEmp()
    {
        if ($resp = $this->requireLogin(true)) {
            return $resp;
        }

        $empid = trim((string) $this->request->getGet('empid'));
        if ($empid === '') {
            return $this->response->setJSON(['found' => false]);
        }

        try {
            $empModel = new EmpModel();
            $emp = $empModel->getDataEmp($empid);
            if ($emp) {
                $wg = '';
                $full = $empModel->getEmp($empid);
                if ($full && !empty($full->groupid)) {
                    $wg = (string) $full->groupid;
                } elseif (!empty($emp->deptid)) {
                    $wg = (string) $emp->deptid;
                }

                return $this->response->setJSON([
                    'found' => true,
                    'empid' => (string) $emp->empid,
                    'name'  => preg_replace('/\s+/', ' ', trim((string) $emp->name)),
                    'wg'    => trim($wg),
                ]);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Lookup emp sosialisasi gagal: ' . $e->getMessage());
        }

        return $this->response->setJSON(['found' => false]);
    }

    /**
     * Siapkan data untuk Print View & Export PDF format asli EC-EG-001
     */
    private function buildPrintData(int $id): ?array
    {
        $form = $this->formModel->find($id);
        if (!$form) {
            return null;
        }

        $recipients = $this->recipientModel->getByFormId($id);

        // Halaman 1 menampung maksimal 24 peserta (1-12 kiri, 13-24 kanan).
        // Jika > 24 peserta, sisanya masuk ke halaman lanjutan (masing-masing 60 peserta: 1-30 kiri, 31-60 kanan).
        $page1Recipients = array_slice($recipients, 0, 24);
        $extraRecipients = array_slice($recipients, 24);
        $extraPages      = !empty($extraRecipients) ? array_chunk($extraRecipients, 60) : [];
        $totalPages      = 1 + count($extraPages);

        return [
            'form'             => $form,
            'docTypesSelected' => $this->decodeJsonArray($form['doc_types'] ?? null),
            'affectedSelected' => $this->decodeJsonArray($form['affected_docs'] ?? null),
            'page1Recipients'  => $page1Recipients,
            'extraPages'       => $extraPages,
            'totalPages'       => $totalPages,
            'isPdf'            => false,
        ];
    }

    /**
     * Halaman Print View format asli EC-EG-001
     */
    public function printView($id)
    {
        if ($resp = $this->requireLogin()) {
            return $resp;
        }

        $data = $this->buildPrintData((int) $id);
        if (!$data) {
            return redirect()->to(base_url('sosialisasi'))
                ->with('error', 'Form Sosialisasi tidak ditemukan.');
        }

        return view('socialization/print', $data);
    }

    /**
     * Export PDF format asli EC-EG-001 menggunakan Dompdf
     */
    public function exportPdf($id)
    {
        if ($resp = $this->requireLogin()) {
            return $resp;
        }

        $data = $this->buildPrintData((int) $id);
        if (!$data) {
            return redirect()->to(base_url('sosialisasi'))
                ->with('error', 'Form Sosialisasi tidak ditemukan.');
        }

        $data['isPdf'] = true;
        $html = view('socialization/print', $data);

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $safeDocNo = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $data['form']['document_no']);
        $filename  = 'EC-EG-001_' . ($safeDocNo ?: $id) . '.pdf';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody($dompdf->output());
    }
}
