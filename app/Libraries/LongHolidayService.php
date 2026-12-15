<?php

namespace App\Libraries;

use App\Models\LongHolidayModel;
use App\Models\MachineModel;
use App\Models\WeeklyApprovalModel;

class LongHolidayService
{
    private const SYNC_LOCK_NAME = 'checksheet_long_holiday_sync';
    private const DEFAULT_NOTE   = 'Hari libur';

    /** @var array<string, array{rows_per_submission:int, note_cols:string[]}> */
    private static array $templateMetaCache = [];

    /** @var array<string, int> */
    private static array $weeklyIdCache = [];

    /** @var array<string, bool>|null */
    private static ?array $startupFieldMap = null;

    public function __construct()
    {
        date_default_timezone_set('Asia/Jakarta');
        helper('workdate');
    }

    /**
     * Sinkronkan seluruh jadwal libur panjang yang tanggal operasionalnya sudah tiba (<= hari operasional ini).
     * Aman dipanggil berulang kali (fast-path 1 query ringan bila sudah sinkron) maupun via CLI Cronjob.
     */
    public function syncDueHolidays(?string $upToDate = null): array
    {
        $todayOp = $upToDate ?: getOperationalTodayYmd();
        $holidayModel = new LongHolidayModel();
        $db = \Config\Database::connect();

        if (!$db->tableExists('long_holidays') || !$db->tableExists('startup')) {
            return ['synced_schedules' => 0, 'inserted' => 0, 'skipped' => 0];
        }

        // Fast-path: tidak perlu lock jika tidak ada jadwal yang perlu disinkronkan sampai hari ini
        $dueCheck = $db->table('long_holidays')
            ->select('id')
            ->where('start_date <=', $todayOp)
            ->groupStart()
                ->where('last_synced_date IS NULL', null, false)
                ->orWhere("last_synced_date < LEAST(`end_date`, " . $db->escape($todayOp) . ")", null, false)
            ->groupEnd()
            ->limit(1)
            ->get()
            ->getRowArray();

        if (empty($dueCheck)) {
            return ['synced_schedules' => 0, 'inserted' => 0, 'skipped' => 0];
        }

        if (!$this->acquireSyncLock($db)) {
            return ['synced_schedules' => 0, 'inserted' => 0, 'skipped' => 0, 'locked' => true];
        }

        $totalInserted = 0;
        $totalSkipped  = 0;
        $syncedCount   = 0;

        try {
            $dueSchedules = $db->table('long_holidays')
                ->where('start_date <=', $todayOp)
                ->groupStart()
                    ->where('last_synced_date IS NULL', null, false)
                    ->orWhere("last_synced_date < LEAST(`end_date`, " . $db->escape($todayOp) . ")", null, false)
                ->groupEnd()
                ->orderBy('start_date', 'ASC')
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();

            if (empty($dueSchedules)) {
                return ['synced_schedules' => 0, 'inserted' => 0, 'skipped' => 0];
            }

            $targets = $this->resolveGlobalStartupTargets();

            foreach ($dueSchedules as $sched) {
                $targetEnd = min((string)$sched['end_date'], $todayOp);
                if ((string)$sched['start_date'] > $targetEnd) {
                    continue;
                }

                $res = $this->generateMissingRowsForTargets(
                    $sched,
                    (string)$sched['start_date'],
                    $targetEnd,
                    $targets
                );

                $totalInserted += $res['inserted'];
                $totalSkipped  += $res['skipped'];
                $syncedCount++;

                $holidayModel->update((int)$sched['id'], [
                    'last_synced_date' => $targetEnd,
                ]);
            }
        } finally {
            $this->releaseSyncLock($db);
        }

        return [
            'synced_schedules' => $syncedCount,
            'inserted'         => $totalInserted,
            'skipped'          => $totalSkipped,
        ];
    }

    /**
     * Sinkronkan satu jadwal libur panjang (dipanggil saat Create / Edit jadwal).
     * Hanya men-generate tanggal <= hari operasional saat ini agar tanggal masa depan belum menumpuk sebelum harinya tiba.
     */
    public function syncScheduleById(int $scheduleId, ?string $upToDate = null): array
    {
        $todayOp = $upToDate ?: getOperationalTodayYmd();
        $holidayModel = new LongHolidayModel();
        $db = \Config\Database::connect();

        $sched = $holidayModel->find($scheduleId);
        if (empty($sched)) {
            return ['inserted' => 0, 'skipped' => 0, 'deferred' => false];
        }

        if ((string)$sched['start_date'] > $todayOp) {
            return ['inserted' => 0, 'skipped' => 0, 'deferred' => true];
        }

        if (!$this->acquireSyncLock($db)) {
            return ['inserted' => 0, 'skipped' => 0, 'deferred' => false, 'locked' => true];
        }

        try {
            $sched = $holidayModel->find($scheduleId);
            if (empty($sched) || (string)$sched['start_date'] > $todayOp) {
                return ['inserted' => 0, 'skipped' => 0, 'deferred' => true];
            }

            $targetEnd = min((string)$sched['end_date'], $todayOp);
            $targets   = $this->resolveGlobalStartupTargets();
            $res       = $this->generateMissingRowsForTargets(
                $sched,
                (string)$sched['start_date'],
                $targetEnd,
                $targets
            );

            $holidayModel->update($scheduleId, [
                'last_synced_date' => $targetEnd,
            ]);

            return [
                'inserted' => $res['inserted'],
                'skipped'  => $res['skipped'],
                'deferred' => ((string)$sched['end_date'] > $todayOp),
            ];
        } finally {
            $this->releaseSyncLock($db);
        }
    }

    /**
     * Dipanggil saat Machine Number baru ditambahkan atau diperbarui pada Master Machine.
     * Hanya mengisi jadwal libur yang SEDANG BERJALAN (start_date <= hari ini <= end_date), dari start_date s/d hari ini.
     * Jadwal yang sudah selesai sebelum mesin ditambahkan tidak di-backfill; jadwal mendatang akan otomatis ikut saat harinya tiba.
     */
    public function syncForMachine(string $processCode, string $machineName): array
    {
        $processCode = trim($processCode);
        $machineName = trim($machineName);
        if ($processCode === '' || $machineName === '') {
            return ['inserted' => 0, 'skipped' => 0];
        }

        $holidayModel = new LongHolidayModel();
        $db = \Config\Database::connect();
        $todayOp = getOperationalTodayYmd();

        $ongoingSchedules = $db->table('long_holidays')
            ->where('start_date <=', $todayOp)
            ->where('end_date >=', $todayOp)
            ->orderBy('start_date', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        if (empty($ongoingSchedules)) {
            return ['inserted' => 0, 'skipped' => 0];
        }

        $procRow = $db->table('proses')
            ->select('device')
            ->where('process_code', $processCode)
            ->get()
            ->getRowArray();

        if (empty($procRow) || empty($procRow['device'])) {
            return ['inserted' => 0, 'skipped' => 0];
        }

        $device = trim((string)$procRow['device']);
        $startupProcs = $db->table('proses')
            ->select('id, device, process_code, name, docno, revisi')
            ->where('device', $device)
            ->where('type', 'startup')
            ->groupStart()
                ->where('deleted_at IS NULL', null, false)
                ->orWhere('deleted_at', '0000-00-00 00:00:00')
            ->groupEnd()
            ->get()
            ->getResultArray();

        if (empty($startupProcs)) {
            return ['inserted' => 0, 'skipped' => 0];
        }

        $machineModel = new MachineModel();
        $machineUpper = strtoupper($machineName);
        $matchedTargets = [];

        foreach ($startupProcs as $sp) {
            $pCode = trim((string)$sp['process_code']);
            if ($pCode === '') {
                continue;
            }
            $machines = $machineModel->getMachineByProcess($pCode);
            if (empty($machines)) {
                continue;
            }

            $matchedMachines = [];
            foreach ($machines as $m) {
                $mName = trim((string)($m['machine_name'] ?? ''));
                if ($mName !== '' && strtoupper($mName) === $machineUpper) {
                    $matchedMachines[$machineUpper] = $mName;
                }
            }

            if (!empty($matchedMachines)) {
                $sp['machines'] = array_values($matchedMachines);
                $sp['meta']     = $this->detectStartupTemplateMeta($device, $pCode);
                $matchedTargets[] = $sp;
            }
        }

        if (empty($matchedTargets)) {
            return ['inserted' => 0, 'skipped' => 0];
        }

        if (!$this->acquireSyncLock($db)) {
            return ['inserted' => 0, 'skipped' => 0, 'locked' => true];
        }

        $totalInserted = 0;
        $totalSkipped  = 0;

        try {
            foreach ($ongoingSchedules as $sched) {
                $res = $this->generateMissingRowsForTargets(
                    $sched,
                    (string)$sched['start_date'],
                    $todayOp,
                    $matchedTargets,
                    $machineUpper
                );
                $totalInserted += $res['inserted'];
                $totalSkipped  += $res['skipped'];
            }
        } finally {
            $this->releaseSyncLock($db);
        }

        return [
            'inserted' => $totalInserted,
            'skipped'  => $totalSkipped,
        ];
    }

    /**
     * Saat user men-submit checksheet Startup baru pada (process, machno, work_date):
     * - Hapus data auto-libur yang masih Pending/Reject/belum Approve (baik Daily maupun Weekly).
     * - Jika data auto-libur sudah terlanjur di-Approve (Daily atau Weekly), pertahankan agar keduanya tampil berdampingan.
     * - Data input sungguhan (is_auto_holiday = 0) TIDAK pernah dihapus atau ditimpa.
     */
    public function replacePendingHolidayOnSubmit(string $processCode, string $machno, string $workDate): int
    {
        $processCode = trim($processCode);
        $machUpper   = strtoupper(trim($machno));
        $workDate    = trim($workDate);

        if ($processCode === '' || $workDate === '') {
            return 0;
        }

        $db = \Config\Database::connect();
        if (!$db->fieldExists('is_auto_holiday', 'startup')) {
            return 0;
        }

        $workDateSql = getWorkDateSql('s');
        $candidates = $db->query(
            "SELECT s.id, s.number, s.device, s.process, s.machno, s.status, s.weekly_id
             FROM `startup` AS s
             WHERE s.is_auto_holiday = 1
               AND s.par000 = 1
               AND s.process = ?
               AND UPPER(TRIM(COALESCE(s.machno, ''))) = ?
               AND ({$workDateSql}) = ?",
            [$processCode, $machUpper, $workDate]
        )->getResultArray();

        if (empty($candidates)) {
            return 0;
        }

        [$approvedWeeklyIds, $approvedDocKeys] = $this->loadApprovedWeeklyLookups($db);
        $numbersToDelete = [];

        foreach ($candidates as $row) {
            if (!$this->isAutoHolidayApproved($row, $approvedWeeklyIds, $approvedDocKeys)) {
                $num = (int)($row['number'] ?? 0);
                if ($num > 0) {
                    $numbersToDelete[] = $num;
                }
            }
        }

        $numbersToDelete = array_values(array_unique($numbersToDelete));
        if (empty($numbersToDelete)) {
            return 0;
        }

        foreach (array_chunk($numbersToDelete, 300) as $chunk) {
            $db->table('startup')
                ->where('is_auto_holiday', 1)
                ->whereIn('number', $chunk)
                ->delete();
        }

        return count($numbersToDelete);
    }

    /**
     * Menghitung jumlah dokumen auto-libur yang sudah di-Approve untuk sebuah jadwal (opsional per daftar tanggal).
     */
    public function countApprovedRowsForSchedule(int $scheduleId, ?array $onlyDates = null): int
    {
        $db = \Config\Database::connect();
        if (!$db->fieldExists('is_auto_holiday', 'startup')) {
            return 0;
        }

        $workDateSql = getWorkDateSql('s');
        $sql = "SELECT s.number, s.device, s.process, s.machno, s.status, s.weekly_id
                FROM `startup` AS s
                WHERE s.is_auto_holiday = 1 AND s.holiday_id = ? AND s.par000 = 1";
        $params = [$scheduleId];

        if ($onlyDates !== null) {
            if (empty($onlyDates)) {
                return 0;
            }
            $placeholders = implode(',', array_fill(0, count($onlyDates), '?'));
            $sql .= " AND ({$workDateSql}) IN ({$placeholders})";
            $params = array_merge($params, array_values($onlyDates));
        }

        $rows = $db->query($sql, $params)->getResultArray();
        if (empty($rows)) {
            return 0;
        }

        [$approvedWeeklyIds, $approvedDocKeys] = $this->loadApprovedWeeklyLookups($db);
        $cnt = 0;
        foreach ($rows as $row) {
            if ($this->isAutoHolidayApproved($row, $approvedWeeklyIds, $approvedDocKeys)) {
                $cnt++;
            }
        }
        return $cnt;
    }

    /**
     * Mengembalikan peta [holiday_id => approved_count] untuk seluruh jadwal.
     *
     * @return array<int, int>
     */
    public function getApprovedCountsBySchedule(): array
    {
        $db = \Config\Database::connect();
        if (!$db->fieldExists('is_auto_holiday', 'startup')) {
            return [];
        }

        $rows = $db->table('startup')
            ->select('holiday_id, device, process, machno, status, weekly_id')
            ->where('is_auto_holiday', 1)
            ->where('par000', 1)
            ->where('holiday_id IS NOT NULL', null, false)
            ->get()
            ->getResultArray();

        if (empty($rows)) {
            return [];
        }

        [$approvedWeeklyIds, $approvedDocKeys] = $this->loadApprovedWeeklyLookups($db);
        $counts = [];
        foreach ($rows as $row) {
            $hid = (int)($row['holiday_id'] ?? 0);
            if ($hid <= 0) {
                continue;
            }
            if ($this->isAutoHolidayApproved($row, $approvedWeeklyIds, $approvedDocKeys)) {
                $counts[$hid] = ($counts[$hid] ?? 0) + 1;
            }
        }
        return $counts;
    }

    /**
     * Membersihkan data auto-libur pada tanggal-tanggal yang dicabut (saat Edit atau Hapus jadwal).
     * - Jika ada jadwal lain yang masih mencakup tanggal tersebut, kepemilikan holiday_id dipindahkan ke jadwal lain.
     * - Data auto-libur yang masih Pending/Reject langsung dihapus.
     * - Data auto-libur yang sudah Approve (Daily atau Weekly) TIDAK dihapus oleh Non-Admin; hanya Admin yang bisa menghapusnya.
     */
    public function cleanupDatesForSchedule(int $scheduleId, array $removedDates, bool $isAdmin): array
    {
        $summary = [
            'deleted_pending'    => 0,
            'deleted_approved'   => 0,
            'preserved_approved' => 0,
            'reassigned'         => 0,
        ];

        $removedDates = array_values(array_unique(array_filter(array_map('trim', $removedDates))));
        if (empty($removedDates)) {
            return $summary;
        }

        $db = \Config\Database::connect();
        if (!$db->fieldExists('is_auto_holiday', 'startup')) {
            return $summary;
        }

        if (!$this->acquireSyncLock($db)) {
            return $summary;
        }

        try {
            $workDateSql = getWorkDateSql('s');
            $placeholders = implode(',', array_fill(0, count($removedDates), '?'));
            $params = array_merge([$scheduleId], $removedDates);

            $rows = $db->query(
                "SELECT s.number, s.device, s.process, s.machno, s.status, s.weekly_id, ({$workDateSql}) AS wd
                 FROM `startup` AS s
                 WHERE s.is_auto_holiday = 1
                   AND s.holiday_id = ?
                   AND s.par000 = 1
                   AND ({$workDateSql}) IN ({$placeholders})",
                $params
            )->getResultArray();

            if (empty($rows)) {
                return $summary;
            }

            $otherSchedules = $db->table('long_holidays')
                ->where('id !=', $scheduleId)
                ->orderBy('start_date', 'ASC')
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();

            [$approvedWeeklyIds, $approvedDocKeys] = $this->loadApprovedWeeklyLookups($db);

            $reassignMap = [];
            $pendingNumbers = [];
            $approvedDeleteNumbers = [];
            $affectedWeeklyIds = [];

            foreach ($rows as $row) {
                $num = (int)($row['number'] ?? 0);
                $wd  = (string)($row['wd'] ?? '');
                if ($num <= 0) {
                    continue;
                }

                // Cek apakah masih dicakup oleh jadwal libur lain
                $replacementHolidayId = null;
                foreach ($otherSchedules as $os) {
                    if ($wd >= (string)$os['start_date'] && $wd <= (string)$os['end_date']) {
                        $replacementHolidayId = (int)$os['id'];
                        break;
                    }
                }

                if ($replacementHolidayId !== null) {
                    $reassignMap[$replacementHolidayId][] = $num;
                    $summary['reassigned']++;
                    continue;
                }

                $isApproved = $this->isAutoHolidayApproved($row, $approvedWeeklyIds, $approvedDocKeys);
                if (!$isApproved) {
                    $pendingNumbers[] = $num;
                    $summary['deleted_pending']++;
                    if (!empty($row['weekly_id'])) {
                        $affectedWeeklyIds[(int)$row['weekly_id']] = true;
                    }
                } elseif ($isAdmin) {
                    $approvedDeleteNumbers[] = $num;
                    $summary['deleted_approved']++;
                    if (!empty($row['weekly_id'])) {
                        $affectedWeeklyIds[(int)$row['weekly_id']] = true;
                    }
                } else {
                    $summary['preserved_approved']++;
                }
            }

            foreach ($reassignMap as $newHolidayId => $nums) {
                foreach (array_chunk(array_unique($nums), 300) as $chunk) {
                    $db->table('startup')
                        ->where('is_auto_holiday', 1)
                        ->whereIn('number', $chunk)
                        ->update(['holiday_id' => (int)$newHolidayId]);
                }
            }

            $allDeleteNumbers = array_values(array_unique(array_merge($pendingNumbers, $approvedDeleteNumbers)));
            foreach (array_chunk($allDeleteNumbers, 300) as $chunk) {
                $db->table('startup')
                    ->where('is_auto_holiday', 1)
                    ->whereIn('number', $chunk)
                    ->delete();
            }

            // Bersihkan shell weekly_approvals kosong yang belum di-approve
            foreach (array_keys($affectedWeeklyIds) as $wid) {
                if ($wid <= 0) {
                    continue;
                }
                $wRow = $db->table('weekly_approvals')->where('id', $wid)->get()->getRowArray();
                if (empty($wRow)) {
                    continue;
                }
                if (($wRow['status_qc'] ?? '') === 'Approve' || ($wRow['status_production'] ?? '') === 'Approve') {
                    continue;
                }
                $remStartup = $db->table('startup')->where('weekly_id', $wid)->countAllResults();
                $remDocs    = $db->table('weekly_document_approvals')->where('weekly_id', $wid)->countAllResults();
                if ($remStartup === 0 && $remDocs === 0) {
                    $db->table('weekly_approvals')->where('id', $wid)->delete();
                }
            }
        } finally {
            $this->releaseSyncLock($db);
        }

        return $summary;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function resolveGlobalStartupTargets(): array
    {
        $db = \Config\Database::connect();
        $machineModel = new MachineModel();

        $procs = $db->table('proses')
            ->select('id, device, process_code, name, docno, revisi')
            ->where('type', 'startup')
            ->groupStart()
                ->where('deleted_at IS NULL', null, false)
                ->orWhere('deleted_at', '0000-00-00 00:00:00')
            ->groupEnd()
            ->orderBy('device', 'ASC')
            ->orderBy('process_code', 'ASC')
            ->get()
            ->getResultArray();

        $targets = [];
        foreach ($procs as $proc) {
            $device = trim((string)($proc['device'] ?? ''));
            $pCode  = trim((string)($proc['process_code'] ?? ''));
            if ($device === '' || $pCode === '') {
                continue;
            }

            $machines = $machineModel->getMachineByProcess($pCode);
            if (empty($machines)) {
                continue;
            }

            $uniqueMachines = [];
            foreach ($machines as $m) {
                $mName = trim((string)($m['machine_name'] ?? ''));
                if ($mName === '') {
                    continue;
                }
                $key = strtoupper($mName);
                if (!isset($uniqueMachines[$key])) {
                    $uniqueMachines[$key] = $mName;
                }
            }

            if (empty($uniqueMachines)) {
                continue;
            }

            $proc['machines'] = array_values($uniqueMachines);
            $proc['meta']     = $this->detectStartupTemplateMeta($device, $pCode);
            $targets[]        = $proc;
        }

        return $targets;
    }

    /**
     * @param list<array<string, mixed>> $targets
     * @return array{inserted:int, skipped:int}
     */
    private function generateMissingRowsForTargets(
        array $schedule,
        string $rangeStart,
        string $rangeEnd,
        array $targets,
        ?string $onlyMachineUpper = null
    ): array {
        $dates = $this->expandDateRange($rangeStart, $rangeEnd);
        if (empty($dates) || empty($targets)) {
            return ['inserted' => 0, 'skipped' => 0];
        }

        $db = \Config\Database::connect();
        $procCodes = array_values(array_unique(array_filter(array_map(
            static fn ($t) => trim((string)($t['process_code'] ?? '')),
            $targets
        ))));
        if (empty($procCodes)) {
            return ['inserted' => 0, 'skipped' => 0];
        }

        $workDateSql = getWorkDateSql('s');
        $procPlaceholders = implode(',', array_fill(0, count($procCodes), '?'));
        $existingSql = "SELECT DISTINCT s.process, UPPER(TRIM(COALESCE(s.machno, ''))) AS mach_u, ({$workDateSql}) AS wd
                        FROM `startup` AS s
                        WHERE s.par000 = 1
                          AND s.process IN ({$procPlaceholders})
                          AND ({$workDateSql}) >= ?
                          AND ({$workDateSql}) <= ?";
        $existingRows = $db->query(
            $existingSql,
            array_merge($procCodes, [$rangeStart, $rangeEnd])
        )->getResultArray();

        $existingMap = [];
        foreach ($existingRows as $er) {
            $k = trim((string)($er['process'] ?? '')) . '___' . trim((string)($er['mach_u'] ?? '')) . '___' . trim((string)($er['wd'] ?? ''));
            $existingMap[$k] = true;
        }

        $weeklyIdsByDate = [];
        foreach ($dates as $d) {
            $weeklyIdsByDate[$d] = $this->ensureWeeklyIdForDate($d);
        }

        $maxRow = $db->query("SELECT COALESCE(MAX(`number`), 0) AS max_num FROM `startup`")->getRowArray();
        $nextNumber = ((int)($maxRow['max_num'] ?? 0)) + 1;

        $fieldMap = $this->getStartupFieldMap($db);
        $noteText = trim((string)($schedule['note'] ?? ''));
        if ($noteText === '') {
            $noteText = self::DEFAULT_NOTE;
        }
        $holidayId = (int)$schedule['id'];

        $batchRows = [];
        $insertedDocs = 0;
        $skippedDocs  = 0;

        foreach ($dates as $dateYmd) {
            $createdAt = $dateYmd . ' 07:00:00';
            $weeklyId  = $weeklyIdsByDate[$dateYmd] ?? null;

            foreach ($targets as $target) {
                $device   = trim((string)$target['device']);
                $procCode = trim((string)$target['process_code']);
                $docno    = (string)($target['docno'] ?? '');
                $revisi   = (string)($target['revisi'] ?? '');
                $meta     = $target['meta'];
                $rowsPerSub = max(1, (int)($meta['rows_per_submission'] ?? 1));
                $noteCols   = is_array($meta['note_cols'] ?? null) ? $meta['note_cols'] : [];
                $noteColSet = array_flip($noteCols);

                foreach ($target['machines'] as $machName) {
                    $machUpper = strtoupper(trim((string)$machName));
                    if ($onlyMachineUpper !== null && $machUpper !== $onlyMachineUpper) {
                        continue;
                    }

                    $existKey = $procCode . '___' . $machUpper . '___' . $dateYmd;
                    if (isset($existingMap[$existKey])) {
                        $skippedDocs++;
                        continue;
                    }
                    $existingMap[$existKey] = true;

                    $docNumber = $nextNumber++;

                    for ($blockNo = 1; $blockNo <= $rowsPerSub; $blockNo++) {
                        $row = [
                            'number'          => $docNumber,
                            'device'          => $device,
                            'process'         => $procCode,
                            'model'           => '',
                            'lotno'           => '',
                            'machno'          => $machName,
                            'empid'           => '-',
                            'group'           => '-',
                            'shift'           => '-',
                            'work_date'       => $dateYmd,
                            'name'            => '-',
                            'par000'          => $blockNo,
                            'status'          => 'Pending',
                            'weekly_id'       => $weeklyId,
                            'is_auto_holiday' => 1,
                            'holiday_id'      => $holidayId,
                            'created_at'      => $createdAt,
                            'updated_at'      => $createdAt,
                        ];

                        if (isset($fieldMap['docno'])) {
                            $row['docno'] = $docno;
                        }
                        if (isset($fieldMap['revisi'])) {
                            $row['revisi'] = $revisi;
                        }
                        if (isset($fieldMap['edit_status'])) {
                            $row['edit_status'] = 0;
                        }

                        for ($p = 1; $p <= 46; $p++) {
                            $col = 'par' . str_pad((string)$p, 3, '0', STR_PAD_LEFT);
                            if (!isset($fieldMap[$col])) {
                                continue;
                            }
                            $row[$col] = isset($noteColSet[$col]) ? $noteText : '-';
                        }

                        foreach (['par015_unit', 'par016_unit', 'par018_unit', 'par019_unit', 'par020_unit', 'par021_unit'] as $uCol) {
                            if (isset($fieldMap[$uCol])) {
                                $row[$uCol] = '';
                            }
                        }

                        $batchRows[] = $row;
                        if (count($batchRows) >= 300) {
                            $db->table('startup')->insertBatch($batchRows);
                            $batchRows = [];
                        }
                    }

                    $insertedDocs++;
                }
            }
        }

        if (!empty($batchRows)) {
            $db->table('startup')->insertBatch($batchRows);
        }

        return [
            'inserted' => $insertedDocs,
            'skipped'  => $skippedDocs,
        ];
    }

    /**
     * @return array<string, bool>
     */
    private function getStartupFieldMap($db): array
    {
        if (self::$startupFieldMap !== null) {
            return self::$startupFieldMap;
        }
        $fields = $db->getFieldNames('startup');
        $map = [];
        foreach ($fields as $f) {
            $map[(string)$f] = true;
        }
        self::$startupFieldMap = $map;
        return $map;
    }

    private function ensureWeeklyIdForDate(string $dateYmd): ?int
    {
        $blk = getMonthlyWeeklyPeriod($dateYmd);
        $pStart = $blk['period_start'];
        $pEnd   = $blk['period_end'];
        $cacheKey = $pStart . '_' . $pEnd;

        if (isset(self::$weeklyIdCache[$cacheKey])) {
            return self::$weeklyIdCache[$cacheKey];
        }

        $weeklyModel = new WeeklyApprovalModel();
        $existing = $weeklyModel->where('period_start', $pStart)
            ->where('period_end', $pEnd)
            ->groupStart()
                ->where('doc_type', 'startup')
                ->orWhere('doc_type IS NULL')
                ->orWhere('doc_type', '')
            ->groupEnd()
            ->first();

        if ($existing && !empty($existing['id'])) {
            self::$weeklyIdCache[$cacheKey] = (int)$existing['id'];
            return self::$weeklyIdCache[$cacheKey];
        }

        $newId = $weeklyModel->insert([
            'doc_type'          => 'startup',
            'device'            => null,
            'process'           => null,
            'period_start'      => $pStart,
            'period_end'        => $pEnd,
            'status'            => 'Pending',
            'status_qc'         => 'Pending',
            'status_production' => 'Pending',
        ]);

        if ($newId) {
            self::$weeklyIdCache[$cacheKey] = (int)$newId;
            return (int)$newId;
        }

        return null;
    }

    /**
     * @return array{0: array<int, bool>, 1: array<string, bool>}
     */
    private function loadApprovedWeeklyLookups($db): array
    {
        $approvedWeeklyIds = [];
        if ($db->tableExists('weekly_approvals')) {
            $wRows = $db->table('weekly_approvals')
                ->select('id')
                ->groupStart()
                    ->where('status_qc', 'Approve')
                    ->orWhere('status_production', 'Approve')
                ->groupEnd()
                ->get()
                ->getResultArray();
            foreach ($wRows as $wr) {
                $approvedWeeklyIds[(int)$wr['id']] = true;
            }
        }

        $approvedDocKeys = [];
        if ($db->tableExists('weekly_document_approvals')) {
            $dRows = $db->table('weekly_document_approvals')
                ->select('weekly_id, device, process, machno')
                ->groupStart()
                    ->where('status_qc', 'Approve')
                    ->orWhere('status_production', 'Approve')
                ->groupEnd()
                ->get()
                ->getResultArray();
            foreach ($dRows as $dr) {
                $k = (int)$dr['weekly_id'] . '___'
                    . trim((string)$dr['device']) . '___'
                    . trim((string)$dr['process']) . '___'
                    . strtoupper(trim((string)$dr['machno']));
                $approvedDocKeys[$k] = true;
            }
        }

        return [$approvedWeeklyIds, $approvedDocKeys];
    }

    private function isAutoHolidayApproved(array $row, array $approvedWeeklyIds, array $approvedDocKeys): bool
    {
        $st = trim((string)($row['status'] ?? ''));
        if (!in_array($st, ['', '-', 'Pending', 'Reject', 'Request Reject'], true)) {
            return true;
        }

        $wid = (int)($row['weekly_id'] ?? 0);
        if ($wid > 0) {
            if (isset($approvedWeeklyIds[$wid])) {
                return true;
            }
            $docKey = $wid . '___'
                . trim((string)($row['device'] ?? '')) . '___'
                . trim((string)($row['process'] ?? '')) . '___'
                . strtoupper(trim((string)($row['machno'] ?? '')));
            if (isset($approvedDocKeys[$docKey])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    public function expandDateRange(string $startYmd, string $endYmd): array
    {
        $tsStart = strtotime($startYmd);
        $tsEnd   = strtotime($endYmd);
        if (!$tsStart || !$tsEnd || $tsStart > $tsEnd) {
            return [];
        }

        $dates = [];
        $cur = $tsStart;
        while ($cur <= $tsEnd) {
            $dates[] = date('Y-m-d', $cur);
            $cur = strtotime('+1 day', $cur);
        }
        return $dates;
    }

    /**
     * Deteksi jumlah baris per submission (par000) & kolom Note/Catatan/Remark untuk tiap template startup.
     *
     * @return array{rows_per_submission:int, note_cols:string[]}
     */
    public function detectStartupTemplateMeta(string $device, string $processCode): array
    {
        $cacheKey = $device . ':' . $processCode;
        if (isset(self::$templateMetaCache[$cacheKey])) {
            return self::$templateMetaCache[$cacheKey];
        }

        $inputPath   = APPPATH . 'Views/layout/' . $device . '/input/startup/' . $processCode . '.php';
        $historyPath = APPPATH . 'Views/layout/' . $device . '/history/startup/' . $processCode . '.php';

        $inputContent   = is_file($inputPath) ? (string)@file_get_contents($inputPath) : '';
        $historyContent = is_file($historyPath) ? (string)@file_get_contents($historyPath) : '';

        // 1. Deteksi rows_per_submission (selaras dengan WeeklyStartupFormatter::detectViewStep)
        $rowsPerSub = 1;
        if ($historyContent !== '' && preg_match('/\$alldata\[\$i\s*\+\s*\d+\]/', $historyContent)) {
            if (preg_match('/\$i\s*(?:=\s*\$i\s*\+|\+=)\s*(\d+)/', $historyContent, $m)) {
                $rowsPerSub = max(1, min(5, (int)$m[1]));
            }
        } elseif ($inputContent !== '' && preg_match('/name\s*=\s*["\']cnt-proses["\'][^>]*value\s*=\s*["\']?(\d+)["\']?/i', $inputContent, $m)) {
            $rowsPerSub = max(1, min(5, (int)$m[1]));
        }

        // 2. Deteksi kolom Note/Catatan/Remark
        $noteCols = [];

        // 2a. Eksplisit dari helper hcFormatStartupNote(..., 'parNNN', ...)
        if ($historyContent !== '' && preg_match("/hcFormatStartupNote\s*\([^,]+,\s*['\"](par\d{3})['\"]/i", $historyContent, $m)) {
            $noteCols[] = $m[1];
        }

        // 2b. Eksplisit dari atribut data-is-note="1" di form input
        if (empty($noteCols) && $inputContent !== '') {
            if (preg_match_all('/<[^>]*(?:data-is-note\s*=\s*["\']1["\'][^>]*name\s*=\s*["\'](par\d{3})|name\s*=\s*["\'](par\d{3})[^>]*data-is-note\s*=\s*["\']1["\'])[^>]*>/i', $inputContent, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $m) {
                    $col = !empty($m[1]) ? $m[1] : ($m[2] ?? '');
                    if ($col !== '') {
                        $noteCols[] = $col;
                    }
                }
            }
        }

        // 2c. Parsing struktur DOM tabel history (vertikal & horizontal)
        if (empty($noteCols) && $historyContent !== '') {
            $noteCols = $this->extractNoteColsFromHistoryHtml($historyContent);
        }

        // 2d. Fallback ke struktur DOM tabel input
        if (empty($noteCols) && $inputContent !== '') {
            $noteCols = $this->extractNoteColsFromInputHtml($inputContent);
        }

        $noteCols = array_values(array_unique($noteCols));

        $result = [
            'rows_per_submission' => $rowsPerSub,
            'note_cols'           => $noteCols,
        ];
        self::$templateMetaCache[$cacheKey] = $result;
        return $result;
    }

    /**
     * @return list<string>
     */
    private function extractNoteColsFromHistoryHtml(string $phpContent): array
    {
        $prepared = preg_replace_callback('/<\?(?:php|=)?([\s\S]*?)\?>/', static function ($m) {
            if (preg_match_all('/\b(par\d{3})\b/', $m[1], $pm)) {
                $tokens = [];
                foreach ($pm[1] as $par) {
                    $tokens[] = '__PAR_' . $par . '__';
                }
                return ' ' . implode(' ', $tokens) . ' ';
            }
            return ' ';
        }, $phpContent);

        if (!is_string($prepared) || trim($prepared) === '') {
            return [];
        }

        return $this->parseTableForNoteTokens($prepared, false);
    }

    /**
     * @return list<string>
     */
    private function extractNoteColsFromInputHtml(string $phpContent): array
    {
        $prepared = preg_replace('/<\?(?:php|=)?[\s\S]*?\?>/', ' ', $phpContent);
        if (!is_string($prepared) || trim($prepared) === '') {
            return [];
        }

        $found = $this->parseTableForNoteTokens($prepared, true);
        if (!empty($found)) {
            return $found;
        }

        // Fallback terakhir: input/textarea dengan placeholder Note/Catatan/Remark
        if (preg_match_all('/<(?:input|textarea)\b([^>]*)>/i', $prepared, $tags)) {
            foreach ($tags[1] as $attrs) {
                if (preg_match('/placeholder\s*=\s*["\'][^"\']*\b(note|notes|catatan|remark|remarks)\b[^"\']*["\']/i', $attrs)
                    && preg_match('/\b(?:name|id)\s*=\s*["\'](par\d{3})/i', $attrs, $nm)
                ) {
                    $found[] = $nm[1];
                }
            }
        }

        return array_values(array_unique($found));
    }

    /**
     * @return list<string>
     */
    private function parseTableForNoteTokens(string $html, bool $isInputDom): array
    {
        if (!class_exists(\DOMDocument::class)) {
            return [];
        }

        $doc = new \DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $wrapped = '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>' . $html . '</body></html>';
        $loaded = $doc->loadHTML($wrapped);
        libxml_clear_errors();
        if (!$loaded) {
            return [];
        }

        $xpath = new \DOMXPath($doc);
        $table = $xpath->query("//table[@id='table1']")->item(0);
        if (!$table) {
            $table = $xpath->query("//table")->item(0);
        }
        if (!($table instanceof \DOMElement)) {
            return [];
        }

        $trs = [];
        $headRowLimit = 0;
        $hasTbody = false;

        foreach ($table->childNodes as $child) {
            if (!($child instanceof \DOMElement)) {
                continue;
            }
            $tag = strtolower($child->tagName);
            if ($tag === 'thead') {
                foreach ($child->childNodes as $sub) {
                    if ($sub instanceof \DOMElement && strtolower($sub->tagName) === 'tr') {
                        $trs[] = $sub;
                        $headRowLimit++;
                    }
                }
            } elseif ($tag === 'tbody') {
                $hasTbody = true;
                foreach ($child->childNodes as $sub) {
                    if ($sub instanceof \DOMElement && strtolower($sub->tagName) === 'tr') {
                        $trs[] = $sub;
                    }
                }
            } elseif ($tag === 'tr') {
                $trs[] = $child;
            }
        }

        if (empty($trs)) {
            return [];
        }

        $grid = [];
        $occupied = [];
        foreach ($trs as $rIdx => $tr) {
            $col = 0;
            foreach ($tr->childNodes as $cell) {
                if (!($cell instanceof \DOMElement)) {
                    continue;
                }
                $cTag = strtolower($cell->tagName);
                if ($cTag !== 'td' && $cTag !== 'th') {
                    continue;
                }
                while (isset($occupied[$rIdx][$col])) {
                    $col++;
                }
                $csRaw = trim((string)$cell->getAttribute('colspan'));
                $rsRaw = trim((string)$cell->getAttribute('rowspan'));
                $colspan = (ctype_digit($csRaw) && (int)$csRaw > 0) ? (int)$csRaw : 1;
                $rowspan = (ctype_digit($rsRaw) && (int)$rsRaw > 0) ? (int)$rsRaw : 1;

                for ($rr = 0; $rr < $rowspan; $rr++) {
                    for ($cc = 0; $cc < $colspan; $cc++) {
                        $occupied[$rIdx + $rr][$col + $cc] = true;
                        $grid[$rIdx + $rr][$col + $cc] = [
                            'el'      => $cell,
                            'originR' => $rIdx,
                            'originC' => $col,
                        ];
                    }
                }
                $col += $colspan;
            }
        }

        $bodyStartIdx = $hasTbody ? $headRowLimit : 0;
        $found = [];

        // 1. Pola vertikal: baris di tbody berlabel Note / Catatan / Remark
        for ($rIdx = $bodyStartIdx; $rIdx < count($trs); $rIdx++) {
            $rowGrid = $grid[$rIdx] ?? [];
            $hasNoteLabel = false;
            $rowPars = [];

            foreach ($rowGrid as $meta) {
                $el = $meta['el'];
                $parsInCell = $this->extractParsFromCell($el, $isInputDom);
                if (!empty($parsInCell)) {
                    $rowPars = array_merge($rowPars, $parsInCell);
                    continue;
                }
                $txt = trim(preg_replace('/\s+/', ' ', $el->textContent));
                if ($txt !== '' && $this->isNoteLabelText($txt)) {
                    $hasNoteLabel = true;
                }
            }

            if ($hasNoteLabel && !empty($rowPars)) {
                $found = array_merge($found, $rowPars);
            }
        }

        if (!empty($found)) {
            return array_values(array_unique($found));
        }

        // 2. Pola horizontal: header di thead berlabel Note / Catatan / Remark
        $headerLimit = $headRowLimit > 0 ? $headRowLimit : min(3, count($trs));
        $noteColIndices = [];
        for ($rIdx = 0; $rIdx < $headerLimit; $rIdx++) {
            foreach ($grid[$rIdx] ?? [] as $cIdx => $meta) {
                $txt = trim(preg_replace('/\s+/', ' ', $meta['el']->textContent));
                if ($txt !== '' && $this->isNoteLabelText($txt)) {
                    $noteColIndices[$cIdx] = true;
                }
            }
        }

        if (!empty($noteColIndices)) {
            $startBody = $hasTbody ? $headRowLimit : $headerLimit;
            for ($rIdx = $startBody; $rIdx < count($trs); $rIdx++) {
                foreach (array_keys($noteColIndices) as $cIdx) {
                    if (!isset($grid[$rIdx][$cIdx])) {
                        continue;
                    }
                    $pars = $this->extractParsFromCell($grid[$rIdx][$cIdx]['el'], $isInputDom);
                    if (!empty($pars)) {
                        $found = array_merge($found, $pars);
                    }
                }
            }
        }

        return array_values(array_unique($found));
    }

    /**
     * @return list<string>
     */
    private function extractParsFromCell(\DOMElement $cell, bool $isInputDom): array
    {
        $pars = [];
        if ($isInputDom) {
            foreach (['input', 'textarea'] as $tagName) {
                foreach ($cell->getElementsByTagName($tagName) as $inp) {
                    $nameAttr = (string)($inp->getAttribute('name') ?: $inp->getAttribute('id'));
                    if (preg_match('/^(par\d{3})/', $nameAttr, $m)) {
                        $pars[] = $m[1];
                    }
                }
            }
        } else {
            if (preg_match_all('/__PAR_(par\d{3})__/', $cell->textContent, $m)) {
                $pars = $m[1];
            }
        }
        return $pars;
    }

    private function isNoteLabelText(string $text): bool
    {
        $clean = trim(preg_replace('/\s+/', ' ', $text));
        if (strlen($clean) > 40) {
            return false;
        }
        return preg_match('/\b(note|notes|catatan|remark|remarks)\b/i', $clean) === 1;
    }

    private function acquireSyncLock($db): bool
    {
        try {
            $row = $db->query("SELECT GET_LOCK(" . $db->escape(self::SYNC_LOCK_NAME) . ", 2) AS lck")->getRowArray();
            return !empty($row) && (int)($row['lck'] ?? 0) === 1;
        } catch (\Throwable $e) {
            log_message('error', 'LongHolidayService acquireSyncLock error: ' . $e->getMessage());
            return true;
        }
    }

    private function releaseSyncLock($db): void
    {
        try {
            $db->query("SELECT RELEASE_LOCK(" . $db->escape(self::SYNC_LOCK_NAME) . ")");
        } catch (\Throwable $e) {
            // Abaikan error saat release lock
        }
    }
}
