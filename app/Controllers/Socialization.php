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

    private const ALLOWED_ATTACHMENT_EXTS = ['pdf', 'xlsx', 'xls', 'docx', 'doc', 'pptx', 'ppt', 'jpg', 'jpeg', 'png', 'webp'];
    private const MAX_ATTACHMENT_SIZE     = 10485760; // 10 MB per file
    private const MAX_ATTACHMENT_COUNT    = 10;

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
        $department = strtoupper((string) ($this->session->get('department') ?? ''));
        $isAdmin    = (bool) $this->session->get('isadmin');
        $isOperator = (stripos($positionid, 'operator') !== false);
        $isQaQc     = $isAdmin
            || $department === 'QC'
            || stripos($deptid, 'QA') !== false
            || stripos($deptid, 'QC') !== false
            || stripos($deptid, 'QUALITY') !== false;

        return [
            'empid'                => $empid,
            'name'                 => $name,
            'positionid'           => $positionid,
            'deptid'               => $deptid,
            'department'           => $department,
            'is_admin'             => $isAdmin,
            'is_operator'          => $isOperator,
            'is_qa_qc'             => $isQaQc,
            'can_confirm_sec_head' => (!$isOperator || $isAdmin),
        ];
    }

    /**
     * Aksi Originator (Edit Segment 1, Tambah/Hapus Peserta, Tunjuk Sec. Head, Isi Segment 3)
     * HANYA boleh dilakukan oleh pembuat dokumen asli (created_by_empid), meskipun user lain ber-role Admin.
     */
    private function canManageForm(array $form, array $user): bool
    {
        return strcasecmp((string) ($form['created_by_empid'] ?? ''), (string) ($user['empid'] ?? '')) === 0;
    }

    /**
     * Hanya akun Section Head Objek yang secara eksplisit dipilih (exec_sec_head_empid) oleh Originator yang boleh submit Konfirmasi Executor.
     */
    private function canSubmitExecSecHead(array $form, array $user): bool
    {
        $assigned = trim((string) ($form['exec_sec_head_empid'] ?? ''));
        if ($assigned === '') {
            return false;
        }
        return strcasecmp($assigned, (string) ($user['empid'] ?? '')) === 0;
    }

    /**
     * Hanya akun Section Head Originator yang secara eksplisit dipilih (orig_sec_head_empid) oleh Originator yang boleh submit Konfirmasi Originator.
     */
    private function canSubmitOrigSecHead(array $form, array $user): bool
    {
        $assigned = trim((string) ($form['orig_sec_head_empid'] ?? ''));
        if ($assigned === '') {
            return false;
        }
        return strcasecmp($assigned, (string) ($user['empid'] ?? '')) === 0;
    }

    /**
     * Parse daftar Empl. ID yang dipisahkan koma/spasi/titik koma.
     */
    private function parseEmpIds(?string $raw): array
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return [];
        }
        $parts = preg_split('/[,;\s]+/', $raw) ?: [];
        $out   = [];
        $seen  = [];
        foreach ($parts as $p) {
            $p = trim($p);
            if ($p !== '' && !isset($seen[strtolower($p)])) {
                $seen[strtolower($p)] = true;
                $out[]                = $p;
            }
        }
        return $out;
    }

    /**
     * Menentukan apakah user yang login berhak mengakses & submit Segment 4 (QA/QC Return).
     * - Jika qa_empids dipilih spesifik (1 atau lebih akun, misal A dan B): hanya akun yang terdaftar di qa_empids.
     * - Jika qa_empids kosong (kirim ke semua QA/QC): semua user departemen QA/QC (atau Admin).
     */
    private function canSubmitQaQc(array $form, array $user): bool
    {
        $assignedIds = $this->parseEmpIds($form['qa_empids'] ?? null);
        if (!empty($assignedIds)) {
            foreach ($assignedIds as $aid) {
                if (strcasecmp($aid, (string) ($user['empid'] ?? '')) === 0) {
                    return true;
                }
            }
            return false;
        }

        $isPureQaQc = (strtoupper((string) ($user['department'] ?? '')) === 'QC')
            || (stripos((string) ($user['deptid'] ?? ''), 'QA') !== false)
            || (stripos((string) ($user['deptid'] ?? ''), 'QC') !== false)
            || (stripos((string) ($user['deptid'] ?? ''), 'QUALITY') !== false);

        return $isPureQaQc || !empty($user['is_admin']);
    }

    /**
     * Menentukan tab segment mana saja yang boleh dilihat oleh user yang sedang login.
     * - Hanya Originator pembuat form yang melihat seluruh 4 tab.
     * - User lain (termasuk Admin yang bukan Originator) hanya melihat tab yang memang menjadi tugasnya.
     */
    private function getVisibleTabs(array $form, array $user): array
    {
        if ($this->canManageForm($form, $user)) {
            return ['seg1', 'seg2', 'seg3', 'seg4'];
        }

        $tabs = ['seg1'];
        if ($this->canSubmitExecSecHead($form, $user)) {
            $tabs[] = 'seg2';
        }
        if ($this->canSubmitOrigSecHead($form, $user)) {
            $tabs[] = 'seg3';
        }
        if ($this->canSubmitQaQc($form, $user)) {
            $tabs[] = 'seg4';
        }

        return $tabs;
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

    private function getAttachmentDir(): string
    {
        $dir = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'socialization' . DIRECTORY_SEPARATOR;
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    private function decodeAttachments(?string $json): array
    {
        $items = $this->decodeJsonArray($json);
        $clean = [];
        foreach ($items as $item) {
            if (!is_array($item) || empty($item['id']) || empty($item['stored_name'])) {
                continue;
            }
            $clean[] = $item;
        }
        return $clean;
    }

    private function formHasMaterial(array $form): bool
    {
        if (trim((string) ($form['socialization_note'] ?? '')) !== '') {
            return true;
        }
        return !empty($this->decodeAttachments($form['socialization_attachments'] ?? null));
    }

    private function getMaterialViewedSessionKey(int $formId, string $empid): string
    {
        return 'soc_mat_viewed_' . $formId . '_' . strtolower(trim($empid));
    }

    private function markMaterialViewedInSession(int $formId, string $empid): void
    {
        $this->session->set($this->getMaterialViewedSessionKey($formId, $empid), time());
    }

    private function hasUserViewedMaterial(int $formId, string $empid): bool
    {
        return !empty($this->session->get($this->getMaterialViewedSessionKey($formId, $empid)));
    }

    private function validateMaterialAcknowledgment(array $form, array $user): ?string
    {
        if (!$this->formHasMaterial($form)) {
            return null;
        }
        if (!$this->hasUserViewedMaterial((int) $form['id'], (string) ($user['empid'] ?? ''))) {
            return 'Anda harus membuka/melihat Note atau Dokumen sosialisasi terlebih dahulu sebelum melakukan Sign/Approve.';
        }
        if ((string) $this->request->getPost('material_acknowledged') !== '1') {
            return 'Mohon centang konfirmasi bahwa Anda telah membaca dan memahami materi sosialisasi sebelum melakukan Sign/Approve.';
        }
        return null;
    }

    private function processUploadedAttachments(int $existingCount = 0): array
    {
        $rawFiles = $this->request->getFileMultiple('socialization_files');
        if (!is_array($rawFiles)) {
            $rawFiles = [];
        }

        $candidates = [];
        foreach ($rawFiles as $file) {
            if (!$file) {
                continue;
            }
            if ($file->getError() === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $candidates[] = $file;
        }

        if (empty($candidates)) {
            return ['ok' => true, 'error' => '', 'files' => []];
        }

        if (($existingCount + count($candidates)) > self::MAX_ATTACHMENT_COUNT) {
            return [
                'ok'    => false,
                'error' => 'Total dokumen lampiran maksimal ' . self::MAX_ATTACHMENT_COUNT . ' file per form.',
                'files' => [],
            ];
        }

        // Validasi semua file terlebih dahulu sebelum memindahkan ke disk
        $validated = [];
        foreach ($candidates as $file) {
            $origName = (string) ($file->getClientName() ?: 'document');
            $errCode  = $file->getError();

            if ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE) {
                return [
                    'ok'    => false,
                    'error' => 'File "' . $origName . '" melebihi batas ukuran unggah (maksimal 10 MB per file).',
                    'files' => [],
                ];
            }

            if (!$file->isValid() || $file->hasMoved()) {
                return [
                    'ok'    => false,
                    'error' => 'File "' . $origName . '" gagal diunggah: ' . $file->getErrorString(),
                    'files' => [],
                ];
            }

            $ext = strtolower((string) $file->getClientExtension());
            if ($ext === '') {
                $ext = strtolower((string) pathinfo($origName, PATHINFO_EXTENSION));
            }

            if (!in_array($ext, self::ALLOWED_ATTACHMENT_EXTS, true)) {
                return [
                    'ok'    => false,
                    'error' => 'Format file "' . $origName . '" tidak diizinkan. Gunakan PDF, Excel, Word, PowerPoint, atau Gambar (JPG/PNG/WEBP).',
                    'files' => [],
                ];
            }

            $size = (int) $file->getSize();
            if ($size <= 0 || $size > self::MAX_ATTACHMENT_SIZE) {
                return [
                    'ok'    => false,
                    'error' => 'Ukuran file "' . $origName . '" harus antara 1 byte hingga 10 MB.',
                    'files' => [],
                ];
            }

            $validated[] = [
                'file'      => $file,
                'orig_name' => $origName,
                'ext'       => $ext,
                'mime'      => (string) ($file->getClientMimeType() ?: 'application/octet-stream'),
                'size'      => $size,
            ];
        }

        $dir   = $this->getAttachmentDir();
        $saved = [];
        try {
            foreach ($validated as $item) {
                /** @var \CodeIgniter\HTTP\Files\UploadedFile $fileObj */
                $fileObj    = $item['file'];
                $storedName = $fileObj->getRandomName();
                $fileObj->move($dir, $storedName);

                $saved[] = [
                    'id'            => 'att_' . bin2hex(random_bytes(6)),
                    'stored_name'   => $storedName,
                    'original_name' => $item['orig_name'],
                    'ext'           => $item['ext'],
                    'mime'          => $item['mime'],
                    'size'          => $item['size'],
                    'uploaded_at'   => date('Y-m-d H:i:s'),
                ];
            }
        } catch (\Throwable $e) {
            $this->deleteAttachmentFiles($saved);
            log_message('error', 'Gagal memindahkan file lampiran sosialisasi: ' . $e->getMessage());
            return [
                'ok'    => false,
                'error' => 'Gagal menyimpan file dokumen ke server. Silakan coba lagi.',
                'files' => [],
            ];
        }

        return ['ok' => true, 'error' => '', 'files' => $saved];
    }

    private function deleteAttachmentFiles(array $attachments): void
    {
        if (empty($attachments)) {
            return;
        }
        $dir = $this->getAttachmentDir();
        foreach ($attachments as $att) {
            $stored = basename((string) ($att['stored_name'] ?? ''));
            if ($stored === '' || $stored === '.' || $stored === '..') {
                continue;
            }
            $path = $dir . $stored;
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    /**
     * Decode baris tabel III. Implementation Record (DATE | MODEL NAME | LOT NUMBER | REMARKS)
     */
    private function decodeImplRows(array $form): array
    {
        $rows = $this->decodeJsonArray($form['impl_rows'] ?? null);
        if (!empty($rows)) {
            return $rows;
        }

        // Fallback backward-compatible jika form lama mengisi kolom model_name/lot_number/remarks/implementation_record
        if (
            !empty($form['model_name']) ||
            !empty($form['lot_number']) ||
            !empty($form['remarks']) ||
            !empty($form['implementation_record'])
        ) {
            return [[
                'date'       => !empty($form['impl_submitted_at']) ? date('Y-m-d', strtotime($form['impl_submitted_at'])) : ($form['socialization_date'] ?? ''),
                'model_name' => (string) ($form['model_name'] ?? ''),
                'lot_number' => (string) ($form['lot_number'] ?? ''),
                'remarks'    => (string) ($form['remarks'] ?: ($form['implementation_record'] ?? '')),
            ]];
        }

        return [];
    }

    private function parseEmails(?string $raw): array
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return [];
        }

        $parts  = preg_split('/[,;\s]+/', $raw) ?: [];
        $emails = [];
        foreach ($parts as $p) {
            $p = strtolower(trim($p));
            if ($p !== '' && filter_var($p, FILTER_VALIDATE_EMAIL)) {
                $emails[] = $p;
            }
        }

        return array_values(array_unique($emails));
    }

    /**
     * Kirim email notifikasi workflow EC-EG-001 lengkap dengan tombol link langsung ke halaman detail form.
     */
    private function sendWorkflowEmail(?string $rawEmails, string $subject, array $form, string $stepLabel, string $instruction, string $tab = 'seg1'): array
    {
        $toEmails = $this->parseEmails($rawEmails);
        if (empty($toEmails)) {
            return [
                'sent'       => false,
                'recipients' => [],
                'error'      => 'Alamat email tujuan belum diisi atau format email tidak valid.',
            ];
        }

        $detailUrl = base_url('sosialisasi/detail/' . $form['id'] . '?tab=' . urlencode($tab));
        $docNo     = esc($form['document_no'] ?? '-');
        $docSubj   = esc($form['subject'] ?? '-');
        $origin    = esc($form['originator'] ?? '-');
        $stepSafe  = esc($stepLabel);
        $instSafe  = esc($instruction);

        $html = "
        <div style='font-family: Arial, Helvetica, sans-serif; max-width: 620px; margin: 0 auto; border: 1px solid #d0e3f5; border-radius: 8px; overflow: hidden;'>
            <div style='background: #0066b3; color: #ffffff; padding: 16px 20px;'>
                <div style='font-size: 12px; opacity: 0.9;'>PT. FOXCONN TECHNOLOGIES INDONESIA</div>
                <div style='font-size: 17px; font-weight: bold; margin-top: 2px;'>Form Sosialisasi Dokumen (EC-EG-001)</div>
            </div>
            <div style='padding: 20px; color: #1f2937; font-size: 14px; line-height: 1.55;'>
                <div style='display: inline-block; background: #e0f2fe; color: #0369a1; font-weight: bold; font-size: 12px; padding: 4px 10px; border-radius: 4px; margin-bottom: 12px;'>
                    {$stepSafe}
                </div>
                <p style='margin: 0 0 14px 0;'>{$instSafe}</p>
                <table style='width: 100%; border-collapse: collapse; margin-bottom: 18px; font-size: 13px;'>
                    <tr>
                        <td style='padding: 6px 10px; background: #f8fafc; border: 1px solid #e2e8f0; width: 150px; font-weight: bold;'>Document No.</td>
                        <td style='padding: 6px 10px; border: 1px solid #e2e8f0;'><strong>{$docNo}</strong></td>
                    </tr>
                    <tr>
                        <td style='padding: 6px 10px; background: #f8fafc; border: 1px solid #e2e8f0; font-weight: bold;'>Subject</td>
                        <td style='padding: 6px 10px; border: 1px solid #e2e8f0;'>{$docSubj}</td>
                    </tr>
                    <tr>
                        <td style='padding: 6px 10px; background: #f8fafc; border: 1px solid #e2e8f0; font-weight: bold;'>Originator</td>
                        <td style='padding: 6px 10px; border: 1px solid #e2e8f0;'>{$origin}</td>
                    </tr>
                </table>
                <div style='text-align: center; margin: 22px 0;'>
                    <a href='{$detailUrl}' style='display: inline-block; background: #0284c7; color: #ffffff; text-decoration: none; font-weight: bold; padding: 11px 24px; border-radius: 6px;'>
                        Buka Form Sosialisasi
                    </a>
                </div>
                <div style='font-size: 12px; color: #64748b; word-break: break-all;'>
                    Jika tombol tidak berfungsi, salin tautan berikut:<br>
                    <a href='{$detailUrl}' style='color: #0284c7;'>{$detailUrl}</a>
                </div>
            </div>
            <div style='background: #f1f5f9; padding: 10px 20px; font-size: 11px; color: #64748b; text-align: center;'>
                Checksheet Management System &mdash; Notifikasi Otomatis EC-EG-001
            </div>
        </div>";

        $plainText = "PT. FOXCONN TECHNOLOGIES INDONESIA\n"
            . "Form Sosialisasi Dokumen (EC-EG-001)\n\n"
            . "{$stepLabel}\n"
            . "{$instruction}\n\n"
            . "Document No.: " . ($form['document_no'] ?? '-') . "\n"
            . "Subject     : " . ($form['subject'] ?? '-') . "\n"
            . "Originator  : " . ($form['originator'] ?? '-') . "\n\n"
            . "Buka Form Sosialisasi: {$detailUrl}\n";

        try {
            $emailCfg = config('Email');
            $fromAddr = trim((string) ($emailCfg->fromEmail ?? '')) ?: 'mis@fti-foxconn.com';
            $fromName = trim((string) ($emailCfg->fromName ?? '')) ?: 'Checksheet Management System';

            $sentList   = [];
            $failedList = [];
            $lastDebug  = '';

            // Kirim satu per satu agar jika 1 alamat bermasalah/ditolak SMTP, penerima lain (seperti qa.01@fti-foxconn.com) tetap menerima email
            foreach ($toEmails as $singleTo) {
                $email = \Config\Services::email(null, false);
                $email->clear(true);
                $email->setFrom($fromAddr, $fromName);
                $email->setReplyTo($fromAddr, $fromName);
                $email->setMailType('html');
                $email->setTo($singleTo);
                $email->setSubject($subject);
                $email->setMessage($html);
                $email->setAltMessage($plainText);

                if ($email->send(false)) {
                    $sentList[] = $singleTo;
                } else {
                    $failedList[] = $singleTo;
                    $lastDebug    = (string) $email->printDebugger(['headers']);
                    log_message('error', 'Gagal kirim email sosialisasi ke ' . $singleTo . ': ' . $lastDebug);
                }
            }

            if (!empty($sentList)) {
                log_message('info', 'Email sosialisasi terkirim [' . $subject . '] ke: ' . implode(', ', $sentList));
                return [
                    'sent'       => true,
                    'recipients' => $sentList,
                    'error'      => !empty($failedList) ? ('Sebagian gagal: ' . implode(', ', $failedList)) : '',
                ];
            }

            return [
                'sent'       => false,
                'recipients' => $toEmails,
                'error'      => 'Gagal mengirim email SMTP. Silakan cek konfigurasi email server.',
            ];
        } catch (\Throwable $e) {
            log_message('error', 'Exception kirim email sosialisasi: ' . $e->getMessage());
            return [
                'sent'       => false,
                'recipients' => $toEmails,
                'error'      => 'Terjadi kesalahan saat mengirim email: ' . $e->getMessage(),
            ];
        }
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

        // Ambil daftar form_id yang sudah distempel oleh user yang sedang login
        $signedRows = $this->recipientModel
            ->select('form_id')
            ->where('emp_no', $user['empid'])
            ->where('is_signed', 1)
            ->findAll();
        $signedFormIds = [];
        foreach ($signedRows as $sr) {
            $signedFormIds[(int) $sr['form_id']] = true;
        }

        foreach ($forms as &$f) {
            $f['doc_types_arr']   = $this->decodeJsonArray($f['doc_types'] ?? null);
            $f['user_has_signed'] = isset($signedFormIds[(int) $f['id']]);
            $f['can_submit_exec'] = $this->canSubmitExecSecHead($f, $user);
            $f['can_submit_orig'] = $this->canSubmitOrigSecHead($f, $user);
            $f['can_submit_qa']   = $this->canSubmitQaQc($f, $user);
        }
        unset($f);

        return view('socialization/index', [
            'title' => 'Form Sosialisasi (EC-EG-001)',
            'forms' => $forms,
            'user'  => $user,
        ]);
    }

    /**
     * Halaman khusus Monitoring Originator (melihat status progres form yang dibuat sendiri)
     */
    public function myForms()
    {
        if ($resp = $this->requireLogin()) {
            return $resp;
        }

        $user  = $this->getCurrentUser();
        $forms = $this->formModel->getByCreatorWithSummary($user['empid']);

        $stats = [
            'total'          => count($forms),
            'need_my_action' => 0,
            'in_progress'    => 0,
            'completed'      => 0,
        ];

        foreach ($forms as &$f) {
            $f['doc_types_arr'] = $this->decodeJsonArray($f['doc_types'] ?? null);
            $status             = strtoupper((string) ($f['status'] ?? 'OPEN'));
            $signedCount        = (int) ($f['signed_recipients'] ?? 0);

            $needAction = false;
            $actionHint = '';
            if ($status === 'OPEN' && $signedCount >= 1) {
                $needAction = true;
                $actionHint = 'Kirim Notif Email ke Sec. Head Objek';
            } elseif ($status === 'EXEC_CONFIRMED') {
                $needAction = true;
                $actionHint = 'Isi Segment 3 (Implementation Record) & Kirim Email';
            }

            $f['need_my_action'] = $needAction;
            $f['action_hint']    = $actionHint;

            if ($status === 'RETURNED') {
                $stats['completed']++;
            } else {
                $stats['in_progress']++;
            }
            if ($needAction) {
                $stats['need_my_action']++;
            }
        }
        unset($f);

        return view('socialization/my_forms', [
            'title' => 'Monitoring Form Saya (Originator) - EC-EG-001',
            'forms' => $forms,
            'stats' => $stats,
            'user'  => $user,
        ]);
    }

    /**
     * Halaman buat Form Sosialisasi baru (Tahap 1: Originator)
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
            'existingAttachments' => [],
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

        // Mendukung input multi-dokumen (maks 10) maupun input tunggal
        $docList  = (array) $this->request->getPost('document_nos');
        $subjList = (array) $this->request->getPost('subjects');

        $cleanDocs = [];
        foreach ($docList as $d) {
            $d = trim((string) $d);
            if ($d !== '') {
                $cleanDocs[] = $d;
            }
        }
        $cleanSubjs = [];
        foreach ($subjList as $s) {
            $s = trim((string) $s);
            if ($s !== '') {
                $cleanSubjs[] = $s;
            }
        }

        $cleanDocs  = array_slice($cleanDocs, 0, 10);
        $cleanSubjs = array_slice($cleanSubjs, 0, 10);

        $documentNo = !empty($cleanDocs)
            ? implode(', ', $cleanDocs)
            : trim((string) $this->request->getPost('document_no'));
        $subject = !empty($cleanSubjs)
            ? implode(', ', $cleanSubjs)
            : trim((string) $this->request->getPost('subject'));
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

        $socializationNote = trim((string) $this->request->getPost('socialization_note'));
        $uploadRes         = $this->processUploadedAttachments(0);
        if (!$uploadRes['ok']) {
            return redirect()->back()->withInput()
                ->with('error', $uploadRes['error']);
        }

        if ($socializationNote === '' && empty($uploadRes['files'])) {
            return redirect()->back()->withInput()
                ->with('error', 'Wajib mengisi minimal salah satu materi sosialisasi: Note/Ringkasan Materi atau Upload Dokumen.');
        }

        $data = [
            'doc_types'                 => json_encode(array_values($docTypes)),
            'document_no'               => $documentNo,
            'subject'                   => $subject,
            'originator'                => $originator,
            'effective_date'            => $this->normalizeDate($this->request->getPost('effective_date')),
            'drf_date'                  => $this->normalizeDate($this->request->getPost('drf_date')),
            'affected_docs'             => json_encode(array_values($affectedDocs)),
            'method'                    => $method !== '' ? $method : 'Direct Training',
            'method_other'              => $methodOther,
            'trainer_name'              => $trainerName,
            'trainer_empid'             => $user['empid'],
            'socialization_date'        => $this->normalizeDate($this->request->getPost('socialization_date')) ?? date('Y-m-d'),
            'socialization_note'        => $socializationNote !== '' ? $socializationNote : null,
            'socialization_attachments' => !empty($uploadRes['files']) ? json_encode($uploadRes['files']) : null,
            'exec_sec_head_email'       => trim((string) $this->request->getPost('exec_sec_head_email')) ?: null,
            'implementation_record' => trim((string) $this->request->getPost('implementation_record')) ?: null,
            'orig_sec_head_email'   => trim((string) $this->request->getPost('orig_sec_head_email')) ?: null,
            'qa_email'              => trim((string) $this->request->getPost('qa_email')) ?: null,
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

        $seq      = 1;
        $now      = date('Y-m-d H:i:s');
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
            ->with('success', 'Form Sosialisasi berhasil dibuat. Silakan lanjutkan ke Tahap 2 (Sosialisasi & Stempel Peserta).');
    }

    /**
     * Halaman detail Form Sosialisasi dengan Alur 6 Tahap + Stempel + Notifikasi Email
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

        $user          = $this->getCurrentUser();
        $recipients    = $this->recipientModel->getByFormId((int) $id);
        $canManage     = $this->canManageForm($form, $user);
        $visibleTabs   = $this->getVisibleTabs($form, $user);
        $canSubmitExec = $this->canSubmitExecSecHead($form, $user);
        $canSubmitOrig = $this->canSubmitOrigSecHead($form, $user);
        $canSubmitQa   = $this->canSubmitQaQc($form, $user);
        $qaEmpIdsList  = $this->parseEmpIds($form['qa_empids'] ?? null);

        $signedCount = 0;
        foreach ($recipients as $r) {
            if ((int) $r['is_signed'] === 1) {
                $signedCount++;
            }
        }

        $requestedTab = trim((string) $this->request->getGet('tab'));
        if ($requestedTab === '') {
            // Arahkan otomatis ke tab tugas yang menunggu persetujuan user (selain Originator) agar Section Head / QA tidak keliru klik Sign Peserta di Tab 1
            if (!$canManage) {
                if ($canSubmitExec && empty($form['exec_confirmed_at']) && $signedCount >= 1) {
                    $requestedTab = 'seg2';
                } elseif ($canSubmitOrig && empty($form['confirmed_at']) && !empty($form['impl_submitted_at'])) {
                    $requestedTab = 'seg3';
                } elseif ($canSubmitQa && !empty($form['confirmed_at']) && empty($form['return_doc_control_at'])) {
                    $requestedTab = 'seg4';
                } else {
                    $requestedTab = 'seg1';
                }
            } else {
                $requestedTab = 'seg1';
            }
        }
        $activeTab = in_array($requestedTab, $visibleTabs, true) ? $requestedTab : 'seg1';

        $currentUserRecipient = null;
        foreach ($recipients as $r) {
            if (strcasecmp((string) $r['emp_no'], $user['empid']) === 0) {
                $currentUserRecipient = $r;
                break;
            }
        }

        $hasMaterial    = $this->formHasMaterial($form);
        $materialViewed = !$hasMaterial || $this->hasUserViewedMaterial((int) $id, (string) ($user['empid'] ?? ''));

        return view('socialization/detail', [
            'title'                => 'Detail Form Sosialisasi - ' . $form['document_no'],
            'form'                 => $form,
            'activeTab'            => $activeTab,
            'visibleTabs'          => $visibleTabs,
            'canSubmitExec'        => $canSubmitExec,
            'canSubmitOrig'        => $canSubmitOrig,
            'canSubmitQa'          => $canSubmitQa,
            'qaEmpIdsList'         => $qaEmpIdsList,
            'docTypesSelected'     => $this->decodeJsonArray($form['doc_types'] ?? null),
            'affectedSelected'     => $this->decodeJsonArray($form['affected_docs'] ?? null),
            'implRows'             => $this->decodeImplRows($form),
            'socializationNote'    => trim((string) ($form['socialization_note'] ?? '')),
            'attachments'          => $this->decodeAttachments($form['socialization_attachments'] ?? null),
            'hasMaterial'          => $hasMaterial,
            'materialViewed'       => $materialViewed,
            'recipients'           => $recipients,
            'user'                 => $user,
            'canManage'            => $canManage,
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
            'existingAttachments' => $this->decodeAttachments($form['socialization_attachments'] ?? null),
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

        // Mendukung input multi-dokumen (maks 10) maupun input tunggal
        $docList  = (array) $this->request->getPost('document_nos');
        $subjList = (array) $this->request->getPost('subjects');

        $cleanDocs = [];
        foreach ($docList as $d) {
            $d = trim((string) $d);
            if ($d !== '') {
                $cleanDocs[] = $d;
            }
        }
        $cleanSubjs = [];
        foreach ($subjList as $s) {
            $s = trim((string) $s);
            if ($s !== '') {
                $cleanSubjs[] = $s;
            }
        }

        $cleanDocs  = array_slice($cleanDocs, 0, 10);
        $cleanSubjs = array_slice($cleanSubjs, 0, 10);

        $documentNo = !empty($cleanDocs)
            ? implode(', ', $cleanDocs)
            : trim((string) $this->request->getPost('document_no'));
        $subject = !empty($cleanSubjs)
            ? implode(', ', $cleanSubjs)
            : trim((string) $this->request->getPost('subject'));
        $originator = trim((string) $this->request->getPost('originator'));

        if ($documentNo === '' || $subject === '' || $originator === '') {
            return redirect()->back()->withInput()
                ->with('error', 'Document No., Subject, dan Originator wajib diisi.');
        }

        $docTypes     = (array) $this->request->getPost('doc_types');
        $affectedDocs = (array) $this->request->getPost('affected_docs');
        $method       = trim((string) $this->request->getPost('method'));
        $methodOther  = $method === 'Other' ? trim((string) $this->request->getPost('method_other')) : null;

        $existingAttachments = $this->decodeAttachments($form['socialization_attachments'] ?? null);
        $removeIds           = array_map('strval', (array) $this->request->getPost('remove_attachment_ids'));
        $keptAttachments     = [];
        $toDeleteAttachments = [];
        foreach ($existingAttachments as $att) {
            if (in_array((string) ($att['id'] ?? ''), $removeIds, true)) {
                $toDeleteAttachments[] = $att;
            } else {
                $keptAttachments[] = $att;
            }
        }

        $uploadRes = $this->processUploadedAttachments(count($keptAttachments));
        if (!$uploadRes['ok']) {
            return redirect()->back()->withInput()
                ->with('error', $uploadRes['error']);
        }

        $finalAttachments  = array_values(array_merge($keptAttachments, $uploadRes['files']));
        $socializationNote = trim((string) $this->request->getPost('socialization_note'));

        if ($this->formHasMaterial($form) && $socializationNote === '' && empty($finalAttachments)) {
            $this->deleteAttachmentFiles($uploadRes['files']);
            return redirect()->back()->withInput()
                ->with('error', 'Form yang sudah memiliki materi sosialisasi tidak boleh dikosongkan seluruhnya. Pertahankan minimal Note atau 1 Dokumen.');
        }

        $this->deleteAttachmentFiles($toDeleteAttachments);

        $this->formModel->update((int) $id, [
            'doc_types'                 => json_encode(array_values($docTypes)),
            'document_no'               => $documentNo,
            'subject'                   => $subject,
            'originator'                => $originator,
            'effective_date'            => $this->normalizeDate($this->request->getPost('effective_date')),
            'drf_date'                  => $this->normalizeDate($this->request->getPost('drf_date')),
            'affected_docs'             => json_encode(array_values($affectedDocs)),
            'method'                    => $method !== '' ? $method : 'Direct Training',
            'method_other'              => $methodOther,
            'trainer_name'              => trim((string) $this->request->getPost('trainer_name')) ?: $form['trainer_name'],
            'socialization_date'        => $this->normalizeDate($this->request->getPost('socialization_date')),
            'socialization_note'        => $socializationNote !== '' ? $socializationNote : null,
            'socialization_attachments' => !empty($finalAttachments) ? json_encode($finalAttachments) : null,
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

        $this->deleteAttachmentFiles($this->decodeAttachments($form['socialization_attachments'] ?? null));
        $this->formModel->delete((int) $id);

        return redirect()->to(base_url('sosialisasi'))
            ->with('success', 'Form Sosialisasi berhasil dihapus.');
    }

    /**
     * Tahap 2: Karyawan yang sedang login menandatangani (Stempel) penerimaan sosialisasi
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
        if ($err = $this->validateMaterialAcknowledgment($form, $user)) {
            return redirect()->to(base_url('sosialisasi/detail/' . $id . '?tab=seg1'))
                ->with('error', $err);
        }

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

        // Mendukung input banyak peserta sekaligus (batch) maupun input tunggal
        $empNos    = (array) $this->request->getPost('emp_nos');
        $names     = (array) $this->request->getPost('names');
        $wgs       = (array) $this->request->getPost('wgs');
        $isSigneds = (array) $this->request->getPost('is_signeds');

        if (empty($empNos) && empty($names)) {
            $singleEmp  = trim((string) $this->request->getPost('emp_no'));
            $singleName = trim((string) $this->request->getPost('name'));
            if ($singleEmp !== '' || $singleName !== '') {
                $empNos    = [$singleEmp];
                $names     = [$singleName];
                $wgs       = [trim((string) $this->request->getPost('wg'))];
                $isSigneds = [$this->request->getPost('is_signed') ? 1 : 0];
            }
        }

        $now               = date('Y-m-d H:i:s');
        $seq               = $this->recipientModel->getNextSeqNo((int) $id);
        $added             = 0;
        $skipped           = [];
        $seenBatch         = [];
        $addedUnsignedEmps = [];
        $maxRows           = max(count($empNos), count($names));

        for ($i = 0; $i < $maxRows; $i++) {
            $empNo    = trim((string) ($empNos[$i] ?? ''));
            $name     = trim((string) ($names[$i] ?? ''));
            $wg       = trim((string) ($wgs[$i] ?? ''));
            $isSigned = !empty($isSigneds[$i]) ? 1 : 0;

            if ($empNo === '' && $name === '') {
                continue;
            }
            if ($empNo === '' || $name === '') {
                $skipped[] = ($empNo ?: $name) . ' (Nama & Empl. No wajib diisi)';
                continue;
            }

            $key = strtolower($empNo);
            if (isset($seenBatch[$key])) {
                continue;
            }
            $seenBatch[$key] = true;

            $dup = $this->recipientModel
                ->where('form_id', (int) $id)
                ->where('emp_no', $empNo)
                ->first();

            if ($dup) {
                $skipped[] = $empNo . ' (sudah terdaftar)';
                continue;
            }

            $this->recipientModel->insert([
                'form_id'         => (int) $id,
                'seq_no'          => $seq++,
                'name'            => $name,
                'emp_no'          => $empNo,
                'wg'              => $wg !== '' ? $wg : null,
                'is_signed'       => $isSigned,
                'signed_at'       => $isSigned ? $now : null,
                'signed_by_empid' => $isSigned ? $user['empid'] : null,
                'created_at'      => $now,
            ]);
            $added++;

            if ($isSigned === 0) {
                $addedUnsignedEmps[] = $empNo;
            }
        }

        if ($added === 0) {
            $msg = !empty($skipped)
                ? 'Tidak ada peserta baru ditambahkan: ' . implode(', ', $skipped)
                : 'Nama dan Empl. No peserta wajib diisi.';
            return redirect()->to(base_url('sosialisasi/detail/' . $id . '?tab=seg1'))
                ->with('error', $msg);
        }

        // Kirim email otomatis ke peserta yang baru ditambahkan (yang belum distempel)
        $mailInfo = '';
        if (!empty($addedUnsignedEmps)) {
            $participantEmails = [];
            try {
                $empModel = new EmpModel();
                foreach ($addedUnsignedEmps as $pEmp) {
                    $contact = $empModel->getOperatorContact($pEmp);
                    $em      = trim((string) ($contact['email'] ?? ''));
                    if ($em !== '' && filter_var($em, FILTER_VALIDATE_EMAIL)) {
                        $participantEmails[] = strtolower($em);
                    }
                }
                $participantEmails = array_values(array_unique($participantEmails));
            } catch (\Throwable $e) {
                log_message('error', 'Gagal ambil email peserta sosialisasi: ' . $e->getMessage());
            }

            if (!empty($participantEmails)) {
                $mailRes = $this->sendWorkflowEmail(
                    implode(', ', $participantEmails),
                    '[EC-EG-001] Mohon Stempel Penerimaan Sosialisasi - ' . $form['document_no'],
                    $form,
                    'SEGMENT 2: PENERIMAAN SOSIALISASI DOKUMEN',
                    'Anda telah didaftarkan sebagai peserta sosialisasi untuk dokumen berikut. Silakan buka tautan di bawah, login menggunakan Employee ID Anda, lalu klik tombol "Terima & Stempel Sign" untuk mengonfirmasi bahwa Anda telah menerima dan memahami isi dokumen.',
                    'seg1'
                );
                if ($mailRes['sent']) {
                    $mailInfo = ' Email notifikasi terkirim ke ' . count($mailRes['recipients']) . ' peserta (' . implode(', ', $mailRes['recipients']) . ').';
                } else {
                    $mailInfo = ' (Email notifikasi gagal dikirim: ' . $mailRes['error'] . ')';
                }
            } else {
                $mailInfo = ' (Tidak ada alamat email terdaftar untuk peserta yang ditambahkan.)';
            }
        }

        $okMsg = $added . ' peserta sosialisasi berhasil ditambahkan.' . $mailInfo;
        if (!empty($skipped)) {
            $okMsg .= ' Dilewati: ' . implode(', ', $skipped);
        }

        return redirect()->to(base_url('sosialisasi/detail/' . $id . '?tab=seg1'))
            ->with('success', $okMsg);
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

        if ($isOwner && !$this->canManageForm($form, $user)) {
            if ($err = $this->validateMaterialAcknowledgment($form, $user)) {
                return redirect()->to(base_url('sosialisasi/detail/' . $formId . '?tab=seg1'))
                    ->with('error', $err);
            }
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
     * Tahap 2 -> Tahap 3: Selesai Sosialisasi & Kirim Email Link ke Section Head Objek Sosialisasi
     */
    public function notifyExecSecHead($id)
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
            return redirect()->to(base_url('sosialisasi/detail/' . $id . '?tab=seg1'))
                ->with('error', 'Akses ditolak: hanya Originator / pembuat form yang dapat menunjuk & mengirim notifikasi ke Section Head Objek.');
        }

        // Pastikan minimal 1 peserta sudah mengisi/stempel sosialisasi (Segment 2)
        $signedCount = $this->recipientModel
            ->where('form_id', (int) $id)
            ->where('is_signed', 1)
            ->countAllResults();

        if ($signedCount < 1) {
            return redirect()->to(base_url('sosialisasi/detail/' . $id))
                ->with('error', 'Minimal 1 peserta harus sudah mengisi & memberikan stempel sosialisasi sebelum mengirim notifikasi email ke Section Head Objek.');
        }

        $targetEmpId = trim((string) $this->request->getPost('exec_sec_head_empid'));
        if ($targetEmpId === '') {
            $targetEmpId = trim((string) ($form['exec_sec_head_empid'] ?? ''));
        }
        $targetEmail = trim((string) $this->request->getPost('exec_sec_head_email'));
        if ($targetEmail === '') {
            $targetEmail = (string) ($form['exec_sec_head_email'] ?? '');
        }

        if ($targetEmpId === '') {
            return redirect()->to(base_url('sosialisasi/detail/' . $id . '?tab=seg1'))
                ->with('error', 'Empl. No Section Head Objek Sosialisasi wajib diisi agar tombol Approve muncul khusus di akun Section Head tersebut.');
        }

        $mailRes = $this->sendWorkflowEmail(
            $targetEmail,
            '[EC-EG-001] Mohon Konfirmasi Section Head (Executor) - ' . $form['document_no'],
            $form,
            'TAHAP 3: KONFIRMASI SECTION HEAD OBJEK SOSIALISASI (EXECUTOR)',
            'Sosialisasi dokumen kepada peserta telah selesai dilaksanakan. Mohon Section Head bagian pelaksana (PROD / ENG / dll) melakukan review dan memberikan stempel konfirmasi pada kolom "Confirmed section is executor document".',
            'seg2'
        );

        $updateData = [
            'exec_sec_head_empid' => $targetEmpId,
            'exec_sec_head_email' => $targetEmail !== '' ? $targetEmail : null,
        ];
        if (strtoupper((string) $form['status']) === 'OPEN') {
            $updateData['status'] = 'WAIT_EXEC_CONFIRM';
        }
        if ($mailRes['sent']) {
            $updateData['exec_notified_at'] = date('Y-m-d H:i:s');
        }
        $this->formModel->update((int) $id, $updateData);

        if ($mailRes['sent']) {
            return redirect()->to(base_url('sosialisasi/detail/' . $id . '?tab=seg1'))
                ->with('success', 'Section Head Objek (' . $targetEmpId . ') berhasil ditunjuk & notifikasi email terkirim ke ' . implode(', ', $mailRes['recipients']) . '.');
        }

        return redirect()->to(base_url('sosialisasi/detail/' . $id . '?tab=seg1'))
            ->with('info', 'Section Head Objek (' . $targetEmpId . ') berhasil ditunjuk (tombol Approve kini aktif di akun ' . $targetEmpId . '), namun email belum terkirim: ' . $mailRes['error']);
    }

    /**
     * Tahap 3: Konfirmasi & Stempel Section Head Objek Sosialisasi (Khusus akun exec_sec_head_empid yang ditunjuk)
     */
    public function confirmExecSectionHead($id)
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
        if (!$this->canSubmitExecSecHead($form, $user)) {
            $target = $form['exec_sec_head_empid'] ?? '-';
            return redirect()->to(base_url('sosialisasi/detail/' . $id . '?tab=seg2'))
                ->with('error', 'Akses ditolak: konfirmasi ini hanya dapat dilakukan oleh akun Section Head Objek yang ditunjuk (Empl. ID: ' . $target . ').');
        }

        $confirmedDate = $this->normalizeDate($this->request->getPost('exec_confirmed_date')) ?? date('Y-m-d');
        $curStatus     = strtoupper((string) ($form['status'] ?? 'OPEN'));
        $newStatus     = in_array($curStatus, ['OPEN', 'WAIT_EXEC_CONFIRM'], true) ? 'EXEC_CONFIRMED' : $curStatus;

        $this->formModel->update((int) $id, [
            'exec_confirmed_date'     => $confirmedDate,
            'exec_confirmed_by_empid' => $user['empid'],
            'exec_confirmed_by_name'  => $user['name'],
            'exec_confirmed_at'       => date('Y-m-d H:i:s'),
            'status'                  => $newStatus,
        ]);

        // Otomatis kirim notifikasi email ke Originator bahwa Section Head Objek sudah sign & bisa lanjut ke Segment 3
        $origEmailMsg = '';
        try {
            $empModel    = new EmpModel();
            $origContact = $empModel->getOperatorContact((string) ($form['created_by_empid'] ?? ''));
            $origEmail   = trim((string) ($origContact['email'] ?? ''));

            if ($origEmail !== '') {
                $mailRes = $this->sendWorkflowEmail(
                    $origEmail,
                    '[EC-EG-001] Section Head Objek Sudah Sign — Lanjut Segment 3 (' . $form['document_no'] . ')',
                    $form,
                    'NOTIFIKASI ORIGINATOR: LANJUT SEGMENT 3 (IMPLEMENTATION RECORD)',
                    'Section Head Objek Sosialisasi (' . $user['name'] . ') telah menyetujui dan membubuhkan stempel konfirmasi pada dokumen ini. Silakan Originator melanjutkan ke Segment 3 (III. Implementation Record).',
                    'seg3'
                );
                if ($mailRes['sent']) {
                    $origEmailMsg = ' Notifikasi email otomatis telah dikirim ke Originator (' . $origEmail . ').';
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Gagal kirim notifikasi email ke Originator setelah Exec Sec Head sign: ' . $e->getMessage());
        }

        return redirect()->to(base_url('sosialisasi/detail/' . $id . '?tab=seg2'))
            ->with('success', 'Tahap 3 berhasil dikonfirmasi (Stempel Section Head Objek / Executor).' . $origEmailMsg);
    }

    /**
     * Tahap 4 -> Tahap 5: Originator mengisi tabel III. Implementation Record (DATE | MODEL NAME | LOT NUMBER | REMARKS) & Kirim Email Link ke Section Head Originator
     */
    public function saveImplementationRecord($id)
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
            return redirect()->to(base_url('sosialisasi/detail/' . $id . '?tab=seg3'))
                ->with('error', 'Akses ditolak: hanya Originator / pembuat form atau Admin yang dapat mengisi Implementation Record (Segment 3).');
        }

        // Pastikan minimal 1 peserta sudah mengisi/stempel sosialisasi (Segment 2) sebelum Originator bisa mengisi Segment 3
        $signedCount = $this->recipientModel
            ->where('form_id', (int) $id)
            ->where('is_signed', 1)
            ->countAllResults();

        if ($signedCount < 1) {
            return redirect()->to(base_url('sosialisasi/detail/' . $id . '?tab=seg1'))
                ->with('error', 'Minimal 1 peserta harus sudah mengisi & stempel pada Segment 2 sebelum Originator dapat mengisi Segment 3.');
        }

        $dates   = (array) $this->request->getPost('impl_date');
        $models  = (array) $this->request->getPost('impl_model_name');
        $lots    = (array) $this->request->getPost('impl_lot_number');
        $remarks = (array) $this->request->getPost('impl_remarks');

        $rows = [];
        $maxRows = max(count($dates), count($models), count($lots), count($remarks));
        for ($i = 0; $i < $maxRows; $i++) {
            $d = trim((string) ($dates[$i] ?? ''));
            $m = trim((string) ($models[$i] ?? ''));
            $l = trim((string) ($lots[$i] ?? ''));
            $r = trim((string) ($remarks[$i] ?? ''));

            if ($d === '' && $m === '' && $l === '' && $r === '') {
                continue;
            }
            $rows[] = [
                'date'       => $d,
                'model_name' => $m,
                'lot_number' => $l,
                'remarks'    => $r,
            ];
        }

        if (empty($rows)) {
            return redirect()->to(base_url('sosialisasi/detail/' . $id))
                ->with('error', 'Minimal 1 baris data pada tabel III. Implementation Record (DATE / MODEL NAME / LOT NUMBER / REMARKS) wajib diisi.');
        }

        $targetEmpId = trim((string) $this->request->getPost('orig_sec_head_empid'));
        if ($targetEmpId === '') {
            $targetEmpId = trim((string) ($form['orig_sec_head_empid'] ?? ''));
        }
        $targetEmail = trim((string) $this->request->getPost('orig_sec_head_email'));
        if ($targetEmail === '') {
            $targetEmail = (string) ($form['orig_sec_head_email'] ?? '');
        }

        $curStatus = strtoupper((string) ($form['status'] ?? 'OPEN'));
        $newStatus = in_array($curStatus, ['OPEN', 'WAIT_EXEC_CONFIRM', 'EXEC_CONFIRMED'], true) ? 'WAIT_ORIG_CONFIRM' : $curStatus;
        $now       = date('Y-m-d H:i:s');

        $firstRow = $rows[0];
        $updateData = [
            'impl_rows'             => json_encode($rows),
            'model_name'            => $firstRow['model_name'] ?: null,
            'lot_number'            => $firstRow['lot_number'] ?: null,
            'remarks'               => $firstRow['remarks'] ?: null,
            'impl_submitted_at'     => $now,
            'orig_sec_head_empid'   => $targetEmpId !== '' ? $targetEmpId : null,
            'orig_sec_head_email'   => $targetEmail !== '' ? $targetEmail : null,
            'status'                => $newStatus,
        ];

        $mailRes = ['sent' => false, 'recipients' => [], 'error' => ''];
        if ($targetEmail !== '') {
            $mailRes = $this->sendWorkflowEmail(
                $targetEmail,
                '[EC-EG-001] Mohon Konfirmasi Section Head (Originator) - ' . $form['document_no'],
                $form,
                'TAHAP 5: KONFIRMASI SECTION HEAD ORIGINATOR DOCUMENT',
                'Originator telah melengkapi Segment 3 (III. Implementation Record). Mohon Section Head bagian Originator melakukan review dan memberikan stempel konfirmasi pada kolom "Confirmed section is originator document".',
                'seg3'
            );
            if ($mailRes['sent']) {
                $updateData['orig_notified_at'] = $now;
            }
        }

        $this->formModel->update((int) $id, $updateData);

        if ($targetEmail === '') {
            return redirect()->to(base_url('sosialisasi/detail/' . $id . '?tab=seg3'))
                ->with('success', 'Implementation Record (Segment 3) berhasil disimpan. (Isi email jika ingin mengirim notifikasi ke Section Head Originator).');
        }

        if ($mailRes['sent']) {
            return redirect()->to(base_url('sosialisasi/detail/' . $id . '?tab=seg3'))
                ->with('success', 'Implementation Record berhasil disimpan & email notifikasi Tahap 5 terkirim ke Section Head Originator (' . implode(', ', $mailRes['recipients']) . ').');
        }

        return redirect()->to(base_url('sosialisasi/detail/' . $id . '?tab=seg3'))
            ->with('error', 'Implementation Record berhasil disimpan, namun email ke Section Head Originator gagal dikirim: ' . $mailRes['error']);
    }

    /**
     * Tahap 5 -> Tahap 6: Konfirmasi & Stempel Section Head Originator + Otomatis Kirim Email ke Segment 4 (QA/QC)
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
        if (!$this->canSubmitOrigSecHead($form, $user)) {
            $target = $form['orig_sec_head_empid'] ?? '-';
            return redirect()->to(base_url('sosialisasi/detail/' . $id . '?tab=seg3'))
                ->with('error', 'Akses ditolak: konfirmasi ini hanya dapat dilakukan oleh akun Section Head Originator yang ditunjuk (Empl. ID: ' . $target . ').');
        }

        $confirmedDate = $this->normalizeDate($this->request->getPost('confirmed_date')) ?? date('Y-m-d');
        $qaEmpIdsArr   = $this->parseEmpIds((string) $this->request->getPost('qa_empids'));
        $qaEmailList   = $this->parseEmails((string) $this->request->getPost('qa_email'));

        // Jika memilih 1 atau lebih user QA/QC via chip/autocomplete, lengkapi otomatis email masing-masing user tersebut
        if (!empty($qaEmpIdsArr)) {
            try {
                $empModel = new EmpModel();
                foreach ($qaEmpIdsArr as $qEmp) {
                    $c  = $empModel->getOperatorContact($qEmp);
                    $em = strtolower(trim((string) ($c['email'] ?? '')));
                    if ($em !== '' && filter_var($em, FILTER_VALIDATE_EMAIL)) {
                        $qaEmailList[] = $em;
                    }
                }
                $qaEmailList = array_values(array_unique($qaEmailList));
            } catch (\Throwable $e) {
                log_message('error', 'Gagal ambil email multi QA/QC: ' . $e->getMessage());
            }
        }

        // Jika tidak memilih user spesifik & kolom email dikosongkan, kirim ke seluruh email aktif QA/QC
        if (empty($qaEmpIdsArr) && empty($qaEmailList)) {
            $autoQaEmails = [];
            try {
                $empModel     = new EmpModel();
                $autoQaEmails = $empModel->getQaQcEmails();
            } catch (\Throwable $e) {
                log_message('error', 'Gagal auto-fetch email QA/QC: ' . $e->getMessage());
            }
            $envQa = trim((string) env('email.qaEmails', ''));
            if ($envQa !== '') {
                $autoQaEmails = array_values(array_unique(array_merge($autoQaEmails, $this->parseEmails($envQa))));
            }
            $qaEmailList = $autoQaEmails;
        }

        $qaEmpIdsStr = !empty($qaEmpIdsArr) ? implode(',', $qaEmpIdsArr) : null;
        $qaEmail     = !empty($qaEmailList) ? implode(', ', $qaEmailList) : '';

        $newStatus = (strtoupper((string) $form['status']) === 'RETURNED') ? 'RETURNED' : 'CONFIRMED';
        $now       = date('Y-m-d H:i:s');

        $updateData = [
            'confirmed_date'     => $confirmedDate,
            'confirmed_by_empid' => $user['empid'],
            'confirmed_by_name'  => $user['name'],
            'confirmed_at'       => $now,
            'qa_empids'          => $qaEmpIdsStr,
            'qa_email'           => $qaEmail !== '' ? $qaEmail : null,
            'status'             => $newStatus,
        ];

        $mailRes = ['sent' => false, 'recipients' => [], 'error' => ''];
        if ($qaEmail !== '') {
            $mailRes = $this->sendWorkflowEmail(
                $qaEmail,
                '[EC-EG-001] Mohon Pencatatan Return to Document Control (QA/QC) - ' . $form['document_no'],
                $form,
                'TAHAP 6 (SEGMENT 4): RETURN TO DOCUMENT CONTROL SECTION (QA/QC)',
                'Section Head Originator telah menyetujui & memberikan stempel pada Implementation Record dokumen ini. Mohon Member QA/QC mengisi Tanggal/Bulan/Tahun pada Bagian IV (Return to Document Control Section).',
                'seg4'
            );
            if ($mailRes['sent']) {
                $updateData['qa_notified_at'] = $now;
            }
        }

        $this->formModel->update((int) $id, $updateData);

        if ($qaEmail !== '' && $mailRes['sent']) {
            return redirect()->to(base_url('sosialisasi/detail/' . $id . '?tab=seg3'))
                ->with('success', 'Tahap 5 berhasil dikonfirmasi (Stempel Section Head Originator) & email otomatis terkirim ke QA/QC (' . implode(', ', $mailRes['recipients']) . ').');
        }
        if ($qaEmail !== '' && !$mailRes['sent']) {
            return redirect()->to(base_url('sosialisasi/detail/' . $id . '?tab=seg3'))
                ->with('error', 'Tahap 5 berhasil dikonfirmasi, namun email otomatis ke QA/QC gagal dikirim: ' . $mailRes['error']);
        }

        return redirect()->to(base_url('sosialisasi/detail/' . $id . '?tab=seg3'))
            ->with('success', 'Tahap 5 berhasil dikonfirmasi (Stempel Section Head Originator). Catatan: belum ada alamat email QA/QC yang terdaftar untuk notifikasi otomatis.');
    }

    /**
     * Tahap 6: Return to Document Control Section (Member QA/QC & Admin)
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
        if (!$this->canSubmitQaQc($form, $user)) {
            return redirect()->to(base_url('sosialisasi/detail/' . $id . '?tab=seg4'))
                ->with('error', 'Akses ditolak: Anda tidak termasuk dalam akun QA/QC yang ditunjuk untuk memvalidasi Bagian IV.');
        }

        // Kunci single-validation: jika sudah ada 1 user QA/QC yang memvalidasi, user QA/QC lain tidak bisa submit ulang
        if (!empty($form['return_doc_control_at'])) {
            $byName = $form['return_doc_control_by_name'] ?: '-';
            $byTime = date('d M Y H:i', strtotime($form['return_doc_control_at']));
            return redirect()->to(base_url('sosialisasi/detail/' . $id . '?tab=seg4'))
                ->with('info', 'Segment 4 sudah divalidasi oleh ' . $byName . ' pada ' . $byTime . '. Hanya 1 validasi yang diizinkan.');
        }

        $returnDate = $this->normalizeDate($this->request->getPost('return_doc_control_date')) ?? date('Y-m-d');

        // Atomic update: pastikan hanya 1 submit pertama yang berhasil walau 2 akun QA/QC klik bersamaan
        $db = \Config\Database::connect();
        $db->table('socialization_forms')
            ->where('id', (int) $id)
            ->where('return_doc_control_at IS NULL', null, false)
            ->update([
                'return_doc_control_date'     => $returnDate,
                'return_doc_control_by_empid' => $user['empid'],
                'return_doc_control_by_name'  => $user['name'],
                'return_doc_control_at'       => date('Y-m-d H:i:s'),
                'status'                      => 'RETURNED',
            ]);

        if ($db->affectedRows() < 1) {
            return redirect()->to(base_url('sosialisasi/detail/' . $id . '?tab=seg4'))
                ->with('info', 'Segment 4 baru saja divalidasi oleh user QA/QC lain. Hanya 1 validasi yang diizinkan.');
        }

        return redirect()->to(base_url('sosialisasi/detail/' . $id . '?tab=seg4'))
            ->with('success', 'Tahap 6 (Return to Document Control Section) berhasil divalidasi oleh ' . $user['name'] . ' dan sekarang terkunci.');
    }

    /**
     * AJAX: Catat di session bahwa user yang login telah membuka/melihat materi sosialisasi (Note / Dokumen).
     */
    public function markMaterialViewed($id)
    {
        if ($resp = $this->requireLogin(true)) {
            return $resp;
        }

        $form = $this->formModel->find((int) $id);
        if (!$form) {
            return $this->response->setStatusCode(404)->setJSON([
                'ok'      => false,
                'message' => 'Form Sosialisasi tidak ditemukan.',
            ]);
        }

        $user = $this->getCurrentUser();
        $this->markMaterialViewedInSession((int) $id, (string) ($user['empid'] ?? ''));

        return $this->response->setJSON([
            'ok'     => true,
            'viewed' => true,
        ]);
    }

    /**
     * Preview inline (PDF/Gambar) atau Download file dokumen materi sosialisasi + tandai viewed di session.
     */
    public function attachment($formId, $attId)
    {
        if ($resp = $this->requireLogin()) {
            return $resp;
        }

        $form = $this->formModel->find((int) $formId);
        if (!$form) {
            return redirect()->to(base_url('sosialisasi'))
                ->with('error', 'Form Sosialisasi tidak ditemukan.');
        }

        $attachments = $this->decodeAttachments($form['socialization_attachments'] ?? null);
        $found       = null;
        foreach ($attachments as $att) {
            if ((string) ($att['id'] ?? '') === (string) $attId) {
                $found = $att;
                break;
            }
        }

        if (!$found) {
            return redirect()->to(base_url('sosialisasi/detail/' . $formId))
                ->with('error', 'Dokumen lampiran tidak ditemukan.');
        }

        $fullPath = $this->getAttachmentDir() . basename((string) $found['stored_name']);
        if (!is_file($fullPath)) {
            return redirect()->to(base_url('sosialisasi/detail/' . $formId))
                ->with('error', 'File dokumen tidak tersedia di server.');
        }

        $user = $this->getCurrentUser();
        $this->markMaterialViewedInSession((int) $formId, (string) ($user['empid'] ?? ''));

        $ext           = strtolower((string) ($found['ext'] ?? pathinfo($fullPath, PATHINFO_EXTENSION)));
        $forceDownload = ($this->request->getGet('download') === '1');
        $inlineExts    = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];
        $origName      = (string) ($found['original_name'] ?: ('document.' . $ext));
        $safeInlineName = str_replace(['"', "\r", "\n"], '', $origName);

        if (!$forceDownload && in_array($ext, $inlineExts, true)) {
            $mimeMap = [
                'pdf'  => 'application/pdf',
                'jpg'  => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png'  => 'image/png',
                'webp' => 'image/webp',
            ];
            $contentType = $mimeMap[$ext] ?? ($found['mime'] ?? 'application/octet-stream');

            return $this->response
                ->setHeader('Content-Type', $contentType)
                ->setHeader('Content-Disposition', 'inline; filename="' . $safeInlineName . '"')
                ->setHeader('Cache-Control', 'private, max-age=300')
                ->setBody((string) file_get_contents($fullPath));
        }

        return $this->response->download($fullPath, null)->setFileName($origName);
    }

    /**
     * AJAX Lookup data karyawan berdasarkan Empl. No (autofill Name, WG, dan Email)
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
            $emp      = $empModel->getDataEmp($empid);
            if ($emp) {
                $wg   = '';
                $full = $empModel->getEmp($empid);
                if ($full && !empty($full->groupid)) {
                    $wg = (string) $full->groupid;
                } elseif (!empty($emp->deptid)) {
                    $wg = (string) $emp->deptid;
                }

                $contact = $empModel->getOperatorContact($empid);

                return $this->response->setJSON([
                    'found' => true,
                    'empid' => (string) $emp->empid,
                    'name'  => preg_replace('/\s+/', ' ', trim((string) $emp->name)),
                    'wg'    => trim($wg),
                    'email' => (string) ($contact['email'] ?? ''),
                ]);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Lookup emp sosialisasi gagal: ' . $e->getMessage());
        }

        return $this->response->setJSON(['found' => false]);
    }

    /**
     * AJAX Autocomplete / Suggestion pencarian karyawan berdasarkan Nama atau Empl. No (contoh: ketik 'ro' -> ROZAK (00123), ROHAYATI (00456))
     */
    public function searchEmp()
    {
        if ($resp = $this->requireLogin(true)) {
            return $resp;
        }

        $q = trim((string) $this->request->getGet('q'));
        if (mb_strlen($q) < 2) {
            return $this->response->setJSON([]);
        }

        try {
            $empModel = new EmpModel();
            $rows     = $empModel->searchEmployees($q, 12);
            return $this->response->setJSON($rows);
        } catch (\Throwable $e) {
            log_message('error', 'searchEmp sosialisasi gagal: ' . $e->getMessage());
            return $this->response->setJSON([]);
        }
    }

    /**
     * Siapkan data untuk Print View & Export PDF format asli EC-EG-001 (Revisi: Halaman 1 = 1-20 peserta, Lanjutan = 1-60)
     */
    private function buildPrintData(int $id): ?array
    {
        $form = $this->formModel->find($id);
        if (!$form) {
            return null;
        }

        $recipients = $this->recipientModel->getByFormId($id);

        // Halaman 1 menampung maksimal 20 peserta (1-10 kiri, 11-20 kanan).
        // Jika > 20 peserta, sisanya masuk ke halaman lanjutan (masing-masing 60 peserta: 1-30 kiri, 31-60 kanan).
        $page1Recipients = array_slice($recipients, 0, 20);
        $extraRecipients = array_slice($recipients, 20);
        $extraPages      = !empty($extraRecipients) ? array_chunk($extraRecipients, 60) : [];
        $totalPages      = 1 + count($extraPages);

        return [
            'form'             => $form,
            'docTypesSelected' => $this->decodeJsonArray($form['doc_types'] ?? null),
            'affectedSelected' => $this->decodeJsonArray($form['affected_docs'] ?? null),
            'implRows'         => $this->decodeImplRows($form),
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
        $html          = view('socialization/print', $data);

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
