<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Models\WeeklyApprovalModel;

class CloseWeeklyData extends BaseCommand
{
    protected $group       = 'Cronjob';
    protected $name        = 'cronjob:closeweeklydata';
    protected $description = 'Menutup data startup mingguan berbasis blok 7 hari per bulan (tgl 1-7, 8-14, 15-21, 22-28, 29-akhir bulan; shift 07:00 s/d 06:59:59).';
    protected $usage       = 'cronjob:closeweeklydata [options]';
    protected $options     = [
        '--all'       => 'Tarik semua data startup yang belum memiliki weekly_id dan kelompokkan per blok 7 hari bulanan',
        '--last-week' => 'Tutup data blok periode sebelumnya',
    ];

    public function run(array $params)
    {
        date_default_timezone_set('Asia/Jakarta');
        helper('workdate');

        try {
            (new \App\Libraries\LongHolidayService())->syncDueHolidays();
        } catch (\Throwable $e) {
            log_message('error', 'CloseWeeklyData syncDueHolidays error: ' . $e->getMessage());
        }

        $db          = \Config\Database::connect();
        $weeklyModel = new WeeklyApprovalModel();

        $isAll      = CLI::getOption('all') !== null;
        $isLastWeek = CLI::getOption('last-week') !== null;

        if ($isAll) {
            $pendingRows = $db->table('startup')
                ->select('id, shift, work_date, created_at')
                ->groupStart()
                    ->where('weekly_id', null)
                    ->orWhere('weekly_id', 0)
                ->groupEnd()
                ->get()->getResultArray();

            if (empty($pendingRows)) {
                CLI::write("Tidak ada data startup yang belum masuk ke weekly approval.", 'yellow');
                return;
            }

            CLI::write("Ditemukan " . count($pendingRows) . " baris data yang belum memiliki weekly_id. Memproses...", 'cyan');

            $weeks = [];
            foreach ($pendingRows as $row) {
                $workDate = getRecordWorkDate($row, 'Y-m-d');
                if ($workDate === '-' || empty($workDate)) {
                    continue;
                }
                $period  = getMonthlyWeeklyPeriod($workDate);
                $weekKey = $period['period_start'] . '_' . $period['period_end'];

                if (!isset($weeks[$weekKey])) {
                    $weeks[$weekKey] = [
                        'start' => $period['period_start'],
                        'end'   => $period['period_end'],
                        'ids'   => []
                    ];
                }
                $weeks[$weekKey]['ids'][] = $row['id'];
            }

            ksort($weeks);

            foreach ($weeks as $wData) {
                $existing = $weeklyModel->where('period_start', $wData['start'])
                    ->where('period_end', $wData['end'])
                    ->groupStart()
                        ->where('doc_type', 'startup')
                        ->orWhere('doc_type IS NULL')
                        ->orWhere('doc_type', '')
                    ->groupEnd()
                    ->first();

                if ($existing) {
                    $weeklyId = $existing['id'];
                } else {
                    $weeklyId = $weeklyModel->insert([
                        'doc_type'          => 'startup',
                        'device'            => null,
                        'process'           => null,
                        'period_start'      => $wData['start'],
                        'period_end'        => $wData['end'],
                        'status'            => 'Pending',
                        'status_qc'         => 'Pending',
                        'status_production' => 'Pending',
                    ]);
                }

                $chunkIds = array_chunk($wData['ids'], 500);
                foreach ($chunkIds as $chunk) {
                    $db->table('startup')->whereIn('id', $chunk)->update(['weekly_id' => $weeklyId]);
                }

                CLI::write("Periode {$wData['start']} s/d {$wData['end']} -> Weekly ID #{$weeklyId} (" . count($wData['ids']) . " baris)", 'green');
            }

            CLI::write("Selesai memproses seluruh data mingguan berbasis blok 7 hari bulanan.", 'green');
            return;
        }

        $todayOp = getOperationalTodayYmd();
        $currPeriod = getMonthlyWeeklyPeriod($todayOp);

        if ($isLastWeek) {
            $prevDate = date('Y-m-d', strtotime($currPeriod['period_start'] . ' -1 day'));
            $targetPeriod = getMonthlyWeeklyPeriod($prevDate);
        } else {
            $targetPeriod = $currPeriod;
        }

        $periodStart = $targetPeriod['period_start'];
        $periodEnd   = $targetPeriod['period_end'];
        $workDateSql = getWorkDateSql('');

        $rowsToAssign = $db->query(
            "SELECT id FROM `startup` WHERE ({$workDateSql}) >= ? AND ({$workDateSql}) <= ? AND (`weekly_id` IS NULL OR `weekly_id` = 0)",
            [$periodStart, $periodEnd]
        )->getResultArray();

        $pendingData = count($rowsToAssign);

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
                $newWeeklyId = $weeklyModel->insert([
                    'doc_type'          => 'startup',
                    'device'            => null,
                    'process'           => null,
                    'period_start'      => $periodStart,
                    'period_end'        => $periodEnd,
                    'status'            => 'Pending',
                    'status_qc'         => 'Pending',
                    'status_production' => 'Pending'
                ]);
            }

            $ids = array_column($rowsToAssign, 'id');
            foreach (array_chunk($ids, 500) as $chunk) {
                $db->table('startup')->whereIn('id', $chunk)->update(['weekly_id' => $newWeeklyId]);
            }

            CLI::write("Cronjob Berhasil: Periode {$periodStart} s/d {$periodEnd} ({$targetPeriod['start_datetime']} - {$targetPeriod['end_datetime']}) di-close ke Weekly ID #{$newWeeklyId} (Total: {$pendingData} baris).", 'green');
        } else {
            CLI::write("Cronjob Selesai: Tidak ada data baru tanpa weekly_id untuk periode {$periodStart} s/d {$periodEnd} ({$targetPeriod['start_datetime']} - {$targetPeriod['end_datetime']}).", 'yellow');
            CLI::write("Tips: Gunakan 'php spark cronjob:closeweeklydata --all' untuk menutup seluruh data yang belum terhubung.", 'cyan');
        }
    }
}
