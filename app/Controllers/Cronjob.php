<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\WeeklyApprovalModel;

class Cronjob extends BaseController
{
    public function closeWeeklyData()
    {
        // Pastikan hanya bisa dijalankan melalui CLI / Cronjob untuk keamanan
        if (!is_cli()) {
            return "Akses ditolak. Hanya untuk Cronjob.";
        }

        date_default_timezone_set('Asia/Jakarta');
        helper('workdate');

        try {
            (new \App\Libraries\LongHolidayService())->syncDueHolidays();
        } catch (\Throwable $e) {
            log_message('error', 'Cronjob::closeWeeklyData syncDueHolidays error: ' . $e->getMessage());
        }

        $weeklyModel  = new WeeklyApprovalModel();
        $todayOp      = getOperationalTodayYmd();
        $targetPeriod = getMonthlyWeeklyPeriod($todayOp);
        $periodStart  = $targetPeriod['period_start'];
        $periodEnd    = $targetPeriod['period_end'];

        $db          = \Config\Database::connect();
        $workDateSql = getWorkDateSql('');
        $rowsToClose = $db->query(
            "SELECT id FROM `startup` WHERE ({$workDateSql}) >= ? AND ({$workDateSql}) <= ? AND (`weekly_id` IS NULL OR `weekly_id` = 0)",
            [$periodStart, $periodEnd]
        )->getResultArray();

        $pendingData = count($rowsToClose);

        if ($pendingData > 0) {
            $existing = $weeklyModel->where('period_start', $periodStart)
                ->where('period_end', $periodEnd)
                ->groupStart()
                    ->where('doc_type', 'startup')
                    ->orWhere('doc_type IS NULL')
                    ->orWhere('doc_type', '')
                ->groupEnd()
                ->first();

            if ($existing) {
                $newWeeklyId = $existing['id'];
            } else {
                $weeklyData = [
                    'doc_type'          => 'startup',
                    'device'            => null,
                    'process'           => null,
                    'period_start'      => $periodStart,
                    'period_end'        => $periodEnd,
                    'status'            => 'Pending',
                    'status_qc'         => 'Pending',
                    'status_production' => 'Pending'
                ];
                $weeklyModel->insert($weeklyData);
                $newWeeklyId = $weeklyModel->getInsertID();
            }

            $ids = array_column($rowsToClose, 'id');
            foreach (array_chunk($ids, 500) as $chunk) {
                $db->table('startup')->whereIn('id', $chunk)->update(['weekly_id' => $newWeeklyId]);
            }

            $this->sendNotification($newWeeklyId, $periodStart, $periodEnd);

            echo "Cronjob Berhasil: Periode {$periodStart} s/d {$periodEnd} di-close ke Weekly ID #{$newWeeklyId}. (Total: {$pendingData} baris)\n";
        } else {
            echo "Cronjob Selesai: Tidak ada data baru untuk periode {$periodStart} s/d {$periodEnd}.\n";
        }
    }

    private function sendNotification($weeklyId, $start, $end)
    {
        $email = \Config\Services::email();

        $to_emails = ['qc_dept@domain.com', 'production_dept@domain.com'];

        $email->setTo($to_emails);
        $email->setSubject("Approval Mingguan Diperlukan - Periode $start s/d $end");

        $message = "
        <h3>Halo Tim QC & Production,</h3>
        <p>Data Checksheet Mingguan untuk periode <b>$start (07:00)</b> sampai <b>$end (Akhir Shift C 06:59)</b> telah di-close secara otomatis oleh sistem.</p>
        <p>Mohon segera lakukan pengecekan dan Approval melalui sistem Checksheet.</p>
        <p><b>ID Approval Mingguan:</b> #$weeklyId</p>
        <br>
        <p>Terima kasih.</p>
        ";

        $email->setMessage($message);
        $email->send();
    }

    public function syncLongHoliday()
    {
        if (!is_cli()) {
            return "Akses ditolak. Hanya untuk Cronjob.";
        }

        date_default_timezone_set('Asia/Jakarta');
        helper('workdate');

        $service = new \App\Libraries\LongHolidayService();
        $res     = $service->syncDueHolidays();
        $todayOp = getOperationalTodayYmd();

        echo "Sync Libur Panjang ({$todayOp}): jadwal={$res['synced_schedules']}, inserted={$res['inserted']}, skipped={$res['skipped']}\n";
    }
}
