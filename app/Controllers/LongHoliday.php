<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Libraries\LongHolidayService;
use App\Models\EmpModel;
use App\Models\LogActivityModel;
use App\Models\LongHolidayModel;

class LongHoliday extends BaseController
{
    protected $session;
    protected LongHolidayModel $holidayModel;
    protected LongHolidayService $holidayService;
    protected LogActivityModel $logActivityModel;

    public function __construct()
    {
        date_default_timezone_set('Asia/Jakarta');
        helper('workdate');
        $this->session          = \Config\Services::session();
        $this->session->start();
        $this->holidayModel     = new LongHolidayModel();
        $this->holidayService   = new LongHolidayService();
        $this->logActivityModel = new LogActivityModel();
    }

    private function isAdminUser(): bool
    {
        $empid = strtolower(trim((string) $this->session->get('empid')));
        return !empty($this->session->get('isadmin')) || $empid === 'admin';
    }

    private function isOperatorUser(): bool
    {
        return EmpModel::isOperatorPosition(
            (string) $this->session->get('positionid'),
            $this->isAdminUser()
        );
    }

    private function buildPayload(): array
    {
        $todayOp        = getOperationalTodayYmd();
        $summary        = $this->holidayModel->getActiveAndUpcomingSummary($todayOp);
        $schedules      = $this->holidayModel->getAllSchedules();
        $approvedCounts = $this->holidayService->getApprovedCountsBySchedule();

        foreach ($schedules as &$s) {
            $sid = (int) ($s['id'] ?? 0);
            $s['approved_count'] = (int) ($approvedCounts[$sid] ?? 0);
            if ((string)$s['end_date'] < $todayOp) {
                $s['state'] = 'past';
            } elseif ((string)$s['start_date'] <= $todayOp && (string)$s['end_date'] >= $todayOp) {
                $s['state'] = 'active';
            } else {
                $s['state'] = 'upcoming';
            }
        }
        unset($s);

        return [
            'today_op'    => $todayOp,
            'is_operator' => $this->isOperatorUser(),
            'is_admin'    => $this->isAdminUser(),
            'summary'     => $summary,
            'schedules'   => $schedules,
        ];
    }

    public function list()
    {
        if (!$this->session->has('empid')) {
            return $this->response->setStatusCode(401)->setJSON([
                'status'  => 'error',
                'message' => 'Sesi login berakhir, silakan login kembali.',
            ]);
        }

        try {
            $this->holidayService->syncDueHolidays();
        } catch (\Throwable $e) {
            log_message('error', 'LongHoliday::list syncDueHolidays error: ' . $e->getMessage());
        }

        $payload = $this->buildPayload();
        $payload['status'] = 'success';

        return $this->response->setJSON($payload);
    }

    public function save()
    {
        if (!$this->session->has('empid')) {
            return $this->response->setStatusCode(401)->setJSON([
                'status'  => 'error',
                'message' => 'Sesi login berakhir, silakan login kembali.',
            ]);
        }

        if ($this->isOperatorUser()) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Akses ditolak: Pengaturan Libur Panjang hanya untuk role selain Operator.',
            ]);
        }

        $id        = (int) ($this->request->getPost('id') ?? 0);
        $startDate = trim((string) $this->request->getPost('start_date'));
        $endDate   = trim((string) $this->request->getPost('end_date'));

        if (!$this->isValidYmd($startDate) || !$this->isValidYmd($endDate)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Format tanggal mulai dan tanggal selesai wajib diisi dengan benar (YYYY-MM-DD).',
            ]);
        }

        if ($startDate > $endDate) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Tanggal Mulai tidak boleh lebih besar dari Tanggal Selesai.',
            ]);
        }

        $diffDays = (int) floor((strtotime($endDate) - strtotime($startDate)) / 86400) + 1;
        if ($diffDays > 60) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Rentang 1 jadwal Libur Panjang maksimal 60 hari.',
            ]);
        }

        $empId   = trim((string) $this->session->get('empid'));
        $empName = trim((string) ($this->session->get('name') ?? $empId));
        $isAdmin = $this->isAdminUser();

        if ($id > 0) {
            $existing = $this->holidayModel->find($id);
            if (empty($existing)) {
                return $this->response->setStatusCode(404)->setJSON([
                    'status'  => 'error',
                    'message' => 'Jadwal Libur Panjang tidak ditemukan.',
                ]);
            }

            $oldDates     = $this->holidayService->expandDateRange((string)$existing['start_date'], (string)$existing['end_date']);
            $newDates     = $this->holidayService->expandDateRange($startDate, $endDate);
            $removedDates = array_values(array_diff($oldDates, $newDates));

            $cleanup = $this->holidayService->cleanupDatesForSchedule($id, $removedDates, $isAdmin);

            $this->holidayModel->update($id, [
                'start_date'       => $startDate,
                'end_date'         => $endDate,
                'note'             => 'Hari libur',
                'updated_by_empid' => $empId,
                'updated_by_name'  => $empName,
                'last_synced_date' => null,
            ]);

            $syncRes = $this->holidayService->syncScheduleById($id);

            $this->logHolidayAction(
                'EDIT LIBUR PANJANG',
                "Mengubah jadwal Libur Panjang #{$id} dari {$existing['start_date']} s/d {$existing['end_date']} menjadi {$startDate} s/d {$endDate} (ditambahkan: {$syncRes['inserted']}, dihapus pending: {$cleanup['deleted_pending']}, dihapus approved: {$cleanup['deleted_approved']}, dipertahankan approved: {$cleanup['preserved_approved']})"
            );

            $msgParts = ["Jadwal Libur Panjang berhasil diperbarui ({$this->formatDisplayRange($startDate, $endDate)})."];
            if ($syncRes['inserted'] > 0) {
                $msgParts[] = "{$syncRes['inserted']} checksheet startup otomatis dibuat.";
            }
            if ($syncRes['deferred']) {
                $msgParts[] = 'Tanggal mendatang akan otomatis ter-generate saat harinya tiba.';
            }
            $totalDeleted = $cleanup['deleted_pending'] + $cleanup['deleted_approved'];
            if ($totalDeleted > 0) {
                $msgParts[] = "{$totalDeleted} data auto-libur pada tanggal yang dicabut telah dihapus.";
            }
            if ($cleanup['preserved_approved'] > 0) {
                $msgParts[] = "{$cleanup['preserved_approved']} data yang sudah di-Approve tetap dipertahankan (hanya Admin yang dapat menghapus).";
            }

            $payload = $this->buildPayload();
            $payload['status']  = 'success';
            $payload['message'] = implode(' ', $msgParts);
            $payload['stats']   = array_merge($syncRes, $cleanup);

            return $this->response->setJSON($payload);
        }

        $newId = (int) $this->holidayModel->insert([
            'start_date'       => $startDate,
            'end_date'         => $endDate,
            'note'             => 'Hari libur',
            'created_by_empid' => $empId,
            'created_by_name'  => $empName,
            'updated_by_empid' => $empId,
            'updated_by_name'  => $empName,
            'last_synced_date' => null,
        ]);

        $syncRes = $this->holidayService->syncScheduleById($newId);

        $this->logHolidayAction(
            'TAMBAH LIBUR PANJANG',
            "Menambahkan jadwal Libur Panjang #{$newId} ({$startDate} s/d {$endDate}) dengan note 'Hari libur' (digenerate langsung: {$syncRes['inserted']})"
        );

        $msgParts = ["Jadwal Libur Panjang berhasil disimpan ({$this->formatDisplayRange($startDate, $endDate)})."];
        if ($syncRes['inserted'] > 0) {
            $msgParts[] = "{$syncRes['inserted']} checksheet startup otomatis masuk ke History, Daily & Weekly.";
        }
        if ($syncRes['deferred']) {
            $msgParts[] = 'Tanggal mendatang akan otomatis masuk saat tanggal operasionalnya tiba (07:00 WIB).';
        } elseif ($syncRes['inserted'] === 0 && $syncRes['skipped'] > 0) {
            $msgParts[] = 'Seluruh mesin pada tanggal tersebut sudah memiliki checksheet sehingga tidak ditimpa.';
        }

        $payload = $this->buildPayload();
        $payload['status']  = 'success';
        $payload['message'] = implode(' ', $msgParts);
        $payload['stats']   = $syncRes;

        return $this->response->setJSON($payload);
    }

    public function delete($id = null)
    {
        if (!$this->session->has('empid')) {
            return $this->response->setStatusCode(401)->setJSON([
                'status'  => 'error',
                'message' => 'Sesi login berakhir, silakan login kembali.',
            ]);
        }

        if ($this->isOperatorUser()) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Akses ditolak: Pengaturan Libur Panjang hanya untuk role selain Operator.',
            ]);
        }

        $scheduleId = (int) $id;
        $existing   = $this->holidayModel->find($scheduleId);
        if (empty($existing)) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Jadwal Libur Panjang tidak ditemukan.',
            ]);
        }

        $isAdmin  = $this->isAdminUser();
        $allDates = $this->holidayService->expandDateRange((string)$existing['start_date'], (string)$existing['end_date']);
        $cleanup  = $this->holidayService->cleanupDatesForSchedule($scheduleId, $allDates, $isAdmin);

        $this->holidayModel->delete($scheduleId);

        $this->logHolidayAction(
            'HAPUS LIBUR PANJANG',
            "Menghapus jadwal Libur Panjang #{$scheduleId} ({$existing['start_date']} s/d {$existing['end_date']}) (dihapus pending: {$cleanup['deleted_pending']}, dihapus approved: {$cleanup['deleted_approved']}, dipertahankan approved: {$cleanup['preserved_approved']}, dipindahkan ke jadwal lain: {$cleanup['reassigned']})"
        );

        $msgParts = ["Jadwal Libur Panjang ({$this->formatDisplayRange((string)$existing['start_date'], (string)$existing['end_date'])}) berhasil dihapus."];
        $totalDeleted = $cleanup['deleted_pending'] + $cleanup['deleted_approved'];
        if ($totalDeleted > 0) {
            $msgParts[] = "{$totalDeleted} data auto-libur ikut dicabut.";
        }
        if ($cleanup['reassigned'] > 0) {
            $msgParts[] = "{$cleanup['reassigned']} data tetap dipertahankan karena masuk jadwal libur lain.";
        }
        if ($cleanup['preserved_approved'] > 0) {
            $msgParts[] = "{$cleanup['preserved_approved']} data yang sudah di-Approve TIDAK dihapus (hanya Admin yang dapat menghapus data sudah di-Approve).";
        }

        $payload = $this->buildPayload();
        $payload['status']  = 'success';
        $payload['message'] = implode(' ', $msgParts);
        $payload['stats']   = $cleanup;

        return $this->response->setJSON($payload);
    }

    private function isValidYmd(string $dateStr): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)) {
            return false;
        }
        [$y, $m, $d] = array_map('intval', explode('-', $dateStr));
        return checkdate($m, $d, $y);
    }

    private function formatDisplayRange(string $startYmd, string $endYmd): string
    {
        $s = date('d/m/Y', strtotime($startYmd));
        $e = date('d/m/Y', strtotime($endYmd));
        return ($s === $e) ? $s : "{$s} s/d {$e}";
    }

    private function logHolidayAction(string $aksi, string $pesan): void
    {
        try {
            $this->logActivityModel->protect(false)->insert([
                'emp_id'        => (string) ($this->session->get('empid') ?? '-'),
                'type_activity' => $aksi,
                'activity'      => '[Libur Panjang] ' . $pesan,
                'user'          => (string) ($this->session->get('name') ?? $this->session->get('empid') ?? '-'),
                'table_name'    => 'long_holidays',
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal mencatat log Libur Panjang: ' . $e->getMessage());
        }
    }
}
