<?php

namespace App\Commands;

use App\Libraries\LongHolidayService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class SyncLongHoliday extends BaseCommand
{
    protected $group       = 'Cronjob';
    protected $name        = 'cronjob:synclongholiday';
    protected $description = 'Sinkronisasi otomatis checksheet Startup Mesin Libur sesuai jadwal Libur Panjang aktif yang sudah memasuki tanggal operasional.';
    protected $usage       = 'cronjob:synclongholiday';

    public function run(array $params)
    {
        date_default_timezone_set('Asia/Jakarta');
        helper('workdate');

        $service = new LongHolidayService();
        $res     = $service->syncDueHolidays();
        $todayOp = getOperationalTodayYmd();

        if (!empty($res['locked'])) {
            CLI::write("[{$todayOp}] Proses sinkronisasi Libur Panjang sedang berjalan di proses lain.", 'yellow');
            return;
        }

        if ((int)($res['synced_schedules'] ?? 0) === 0) {
            CLI::write("[{$todayOp}] Tidak ada jadwal Libur Panjang yang perlu digenerate hari ini.", 'yellow');
            return;
        }

        CLI::write(
            "[{$todayOp}] Sinkronisasi Libur Panjang selesai: {$res['synced_schedules']} jadwal, {$res['inserted']} dokumen baru digenerate, {$res['skipped']} dilewati (sudah terisi).",
            'green'
        );
    }
}
