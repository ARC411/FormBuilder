<?php

namespace App\Models;

use CodeIgniter\Model;

class StartupModel extends Model
{
    protected $table = 'startup';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'number','idcsheet','device','process','lotno','model','preset_variant','machno',
        'empid','group','shift','work_date','par000','par001','par002','par003','par004',
        'par005','par006','par007','par008','par009','par010','par011','par012',
        'par013','par014','par015','par016','par017','par018','par019','par020',
        'par021','par022','par023','par024','par025','par026','par027','par028',
        'par029','par030','par031','par032','par033','par034','par035','par036',
        'par037','par038','par039','par040','par041','par042','par043','par044','par045','par046','extra_params',
        'status','role','foreman','leader','supervisor','name', 'docno', 'revisi',
        'par015_unit', 'par016_unit', 'par018_unit', 'par019_unit', 'par020_unit', 
        'par021_unit', 'weekly_id', 'edit_status', 'unlocked_by', 'reject_reason', 'reject_by', 'reject_date',
        'created_at', 'updated_at', 'deleted_at'
    ];

    public function __construct()
    {
        parent::__construct();
        if (!function_exists('getWorkDateSql')) {
            helper('workdate');
        }
        $this->ensureSchema();
    }

    private function ensureSchema(): void
    {
        try {
            $db = \Config\Database::connect();
            if ($db->fieldExists('deleted_at', 'startup')) {
                $db->query("ALTER TABLE `startup` MODIFY COLUMN `deleted_at` DATETIME NULL DEFAULT NULL");
            }
            if ($db->fieldExists('updated_at', 'startup')) {
                $db->query("ALTER TABLE `startup` MODIFY COLUMN `updated_at` DATETIME NULL DEFAULT NULL");
            }
            if (!$db->fieldExists('work_date', 'startup')) {
                $db->query("ALTER TABLE `startup` ADD COLUMN `work_date` DATE NULL AFTER `shift`, ADD INDEX `idx_startup_work_date` (`work_date`)");
            }
            // Penyelarasan work_date Shift C dini hari (< 08:00 WIB) yang masih NULL atau belum mundur ke H-1
            $db->query("UPDATE `startup` 
                        SET `work_date` = DATE_SUB(DATE(`created_at`), INTERVAL 1 DAY) 
                        WHERE (`shift` = 'C' OR `shift` = '3') 
                          AND TIME(`created_at`) < '08:00:00' 
                          AND (`work_date` IS NULL OR `work_date` = DATE(`created_at`))");
            $db->query("UPDATE `startup` 
                        SET `work_date` = DATE(`created_at`) 
                        WHERE `work_date` IS NULL");
            if (!$db->fieldExists('reject_reason', 'startup')) {
                $db->query("ALTER TABLE `startup` 
                    ADD COLUMN `reject_reason` TEXT NULL AFTER `status`,
                    ADD COLUMN `reject_by` VARCHAR(100) NULL AFTER `reject_reason`,
                    ADD COLUMN `reject_date` DATETIME NULL AFTER `reject_by`");
            }
            if (!$db->fieldExists('edit_status', 'startup')) {
                $db->query("ALTER TABLE `startup` 
                    ADD COLUMN `edit_status` TINYINT(1) NOT NULL DEFAULT 0 AFTER `revisi`,
                    ADD COLUMN `unlocked_by` VARCHAR(100) NULL DEFAULT NULL AFTER `edit_status`");
            }
            if (!$db->fieldExists('par045', 'startup')) {
                $db->query("ALTER TABLE `startup` ADD COLUMN `par045` VARCHAR(30) NULL AFTER `par044`, ADD COLUMN `par046` VARCHAR(30) NULL AFTER `par045`");
            }
            if (!$db->fieldExists('preset_variant', 'startup')) {
                $db->query("ALTER TABLE `startup` ADD COLUMN `preset_variant` VARCHAR(150) NULL DEFAULT NULL AFTER `model`");
            }
            if (!$db->fieldExists('extra_params', 'startup')) {
                $afterCol = $db->fieldExists('par046', 'startup') ? ' AFTER `par046`' : '';
                $db->query("ALTER TABLE `startup` ADD COLUMN `extra_params` LONGTEXT NULL DEFAULT NULL{$afterCol}");
            }
        } catch (\Throwable $e) {
            // Abaikan jika kolom sudah ada
        }
    }

    public function getCsheet($slug = false)
    {
        if ($slug == false) {
            return $this->findAll();
        }
        return $this->where(
            ['slug' => $slug]
        )->first();
    }

    public function getRejectedCountByOperator(
        $empid = '',
        $name = ''
    ) {
        $builder = $this->db->table(
            $this->table
        );
        $builder->where('status', 'Reject');
        $builder->where('par000', '1');

        $cleanEmp = trim((string) $empid);
        $cleanName = trim((string) $name);
        $hasEmp = !empty($cleanEmp);
        $hasName = !empty($cleanName);

        if ($hasEmp) {
            $builder->groupStart();
            $builder->where('empid', $cleanEmp);
            if ($hasName) {
                $builder->orWhere('name', $cleanName);
            }
            $builder->groupEnd();
        } elseif ($hasName) {
            $builder->where('name', $cleanName);
        }

        return $builder->countAllResults();
    }

    public function getAllData(
        $empid = null,
        $name = null,
        $dateStart = null,
        $dateEnd = null
    ) {
        $whereEmp = "";
        $conds = [];

        if (!empty($empid)) {
            $escEmp = $this->db->escape(
                trim((string) $empid)
            );
            $conds[] = "TRIM(s.empid) = " . $escEmp;
        }
        if (!empty($name)) {
            $escName = $this->db->escape(
                trim((string) $name)
            );
            $conds[] = "TRIM(s.name) = " . $escName;
        }
        if (!empty($conds)) {
            $whereEmp = " AND (" . implode(" OR ", $conds) . ")";
        }

        $workDateSql = getWorkDateSql('s');
        $whereDate = "";
        if (!empty($dateStart)) {
            $tsS = strtotime($dateStart);
            $startStr = ($tsS ? date('Y-m-d', $tsS) : $dateStart);
            $whereDate .= " AND " . $workDateSql . " >= " . $this->db->escape($startStr);
        }
        if (!empty($dateEnd)) {
            $tsE = strtotime($dateEnd);
            $endStr = ($tsE ? date('Y-m-d', $tsE) : $dateEnd);
            $whereDate .= " AND " . $workDateSql . " <= " . $this->db->escape($endStr);
        }

        $query = "SELECT DISTINCT s.id, s.`number`, s.created_at, s.work_date, s.`process`, 
                  COALESCE(s.device, p.device, d.code) as device,
                  d.code as device_code,
                  COALESCE(d.name, s.device, p.device) as device_name, 
                  s.`machno`, s.`model`, s.`lotno`, s.`empid`, s.`shift`, s.`group`, s.`status`, s.`role`, 
                  s.`foreman`, s.`leader`, s.`supervisor`, s.name, 
                  COALESCE(p.name, s.process) as process_name, 
                  s.edit_status, s.unlocked_by, s.reject_reason, s.reject_by, s.reject_date
                  FROM `startup` as s
                  LEFT JOIN `proses` as p ON s.process = p.process_code 
                  LEFT JOIN `device` as d ON COALESCE(s.device, p.device) = d.code
                  WHERE s.`par000` = '1' "
                  . $whereEmp
                  . $whereDate
                  . " ORDER BY CASE WHEN s.status = 'Reject' THEN 0 ELSE 1 END, s.created_at DESC";

        $rows = $this->query(
            $query
        )->getResultArray();
        normalizeChecksheetData($rows);
        return $rows;
    }

    // Fungsi Baru: Mengambil daftar checksheet yang berstatus "Request Reject"
    public function getRequestRejectList()
    {
        return $this->db->table('startup as s')
            ->select('s.number, s.process, s.device, s.machno, s.lotno, s.empid, s.name, s.reject_reason, s.created_at, p.name as process_name')
            ->join('proses as p', 's.process = p.process_code', 'left')
            ->where('s.status', 'Request Reject')
            ->where('s.par000', '1')
            ->orderBy('s.created_at', 'DESC')
            ->get()->getResultArray();
    }

    // Update Fungsi: Menyimpan alasan reject dan mengganti status
    public function markRejectRequested($number, $reason = '')
    {
        $builder = $this->db->table(
            $this->table
        );
        return $builder
            ->where('number', (int) $number)
            ->update([
                'status' => 'Request Reject', // Diubah dari status awal agar tertangkap oleh notifikasi
                'reject_reason' => $reason,
                'edit_status' => 1
            ]);
    }

    public function updateApproval(
        $number,
        $name,
        $level,
        $action = 'Approve',
        $rejectReason = '',
        bool $isAdmin = false,
        string $positionid = ''
    ) {
        $data = $this->where(
            'number',
            $number
        )->first();

        if (!$data) {
            return false;
        }

        $curStatus = (string) ($data['status'] ?? '');
        $allowedStatuses = ['Pending', 'Reject', 'Request Reject', '', '-']; // Request Reject dimasukkan
        if (!in_array($curStatus, $allowedStatuses, true)) {
            return false;
        }

        $lvlInt = (int) $level;
        $roleName = '';
        if ($isAdmin || $lvlInt === 99 || \App\Models\EmpModel::isSupervisorOrAbove($lvlInt, $positionid)) {
            $roleName = 'supervisor';
        } elseif (\App\Models\EmpModel::isLeaderLevel($lvlInt, $positionid)) {
            $roleName = 'leader';
        } elseif (\App\Models\EmpModel::isForemanLevel($lvlInt, $positionid)) {
            $roleName = 'foreman';
        }

        if ($roleName === '') {
            return false;
        }

        $updateData = [];

        if ($action === 'Reject') {
            $updateData['status'] = 'Reject';
            $updateData['role'] = $roleName;
            $updateData['reject_reason'] = $rejectReason;
            $updateData['reject_by'] = $name;
            $updateData['reject_date'] = date('Y-m-d H:i:s');
            $updateData['edit_status'] = 0;
            $updateData['foreman'] = ($roleName === 'foreman') ? $name : null;
            $updateData['leader'] = ($roleName === 'leader') ? $name : null;
            $updateData['supervisor'] = ($roleName === 'supervisor') ? $name : null;

            return $this->where(
                'number',
                $number
            )->set(
                $updateData
            )->update();
        }

        $updateData['reject_reason'] = null;
        $updateData['reject_by'] = null;
        $updateData['reject_date'] = null;
        $updateData['edit_status'] = 0;

        if ($roleName === 'foreman') {
            $updateData['status'] = "Approve by Foreman";
            $updateData['role'] = "foreman";
            $updateData['foreman'] = $name;
        } elseif ($roleName === 'leader') {
            $updateData['role'] = "leader";
            if (empty($data['foreman'])) {
                $updateData['status'] = "Bypass Leader";
                $updateData['foreman'] = $name;
                $updateData['leader'] = $name;
            } else {
                $updateData['status'] = "Approve Leader";
                $updateData['leader'] = $name;
            }
        } elseif ($roleName === 'supervisor') {
            $updateData['role'] = "supervisor";
            $updateData['supervisor'] = $name;

            if (!empty($data['leader'])) {
                $updateData['status'] = "Approve Supervisor";
            } elseif (!empty($data['foreman'])) {
                $updateData['status'] = "Bypass Supervisor";
                $updateData['leader'] = $name;
            } else {
                $updateData['status'] = "Bypass Supervisor";
                $updateData['foreman'] = $name;
                $updateData['leader'] = $name;
            }
        }

        return $this->where(
            'number',
            $number
        )->set(
            $updateData
        )->update();
    }

    public function addProses($data)
    {
        $db = \Config\Database::connect();
        $procCode = $data['process'];
        $prosesMaster = $db->table('proses')
            ->where('process_code', $procCode)
            ->get()
            ->getRowArray();

        $latestRevRow = $db->table('form_revisions')
            ->where('process_code', $procCode)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        $activeRevisi = $data['revisi'] ?? ($latestRevRow['revisi'] ?? ($prosesMaster['revisi'] ?? '0'));

        if ($prosesMaster) {
            if (!isset($data['par041']) || $data['par041'] === null || $data['par041'] === '') {
                $data['par041'] = $prosesMaster['revisi'];
            }
            if (!isset($data['par042']) || $data['par042'] === null || $data['par042'] === '') {
                $data['par042'] = $prosesMaster['berlaku'];
            }
            $data['docno'] = $prosesMaster['docno'];
            $data['revisi'] = $prosesMaster['revisi'];
        }
        $data['revisi'] = (string)$activeRevisi;

        $numVal  = (int)$data['number'];
        $par0Val = (int)$data['par000'];
        $query   = "SELECT * FROM startup WHERE `number` = " . $numVal . " AND `par000` = " . $par0Val;
        $result  = $this->query($query)->getRow();

        if ($result == null) {
            $data['edit_status'] = 0;
            $data = \App\Libraries\ExtraParamsHelper::packForSave($data, 'startup', null);
            $this->insert($data);
            return "Add Startup";
        } else {
            // Pertahankan revisi asli saat dokumen lama diedit (jangan timpa par041 bila dipakai sebagai input parameter!)
            if (!empty($result->revisi) && $result->revisi !== '-') {
                $data['revisi'] = $result->revisi;
                if (!isset($data['par041']) || $data['par041'] === null || $data['par041'] === '') {
                    $data['par041'] = $result->revisi;
                }
            }
            if (($result->status ?? '') === 'Reject') {
                $data['status']        = 'Pending';
                $data['reject_reason'] = null;
                $data['reject_by']     = null;
                $data['reject_date']   = null;
            }
            $data['edit_status'] = 0;
            $rowId = $result->id;
            if (empty($data['created_at'])) {
                unset($data['created_at']);
            }
            $data = \App\Libraries\ExtraParamsHelper::packForSave($data, 'startup', $result->extra_params ?? null);
            $this->update(
                $rowId,
                $data
            );
            return "Update Startup";
        }
    }

    public function getByWeeklyId(
        $weekly_id,
        $periodStart = null,
        $periodEnd = null
    ) {
        $escWeekly = $this->db->escape(
            $weekly_id
        );
        $whereWeekly = "s.weekly_id = " . $escWeekly;

        $workDateSql = getWorkDateSql('s');
        if (!empty($periodStart)) {
            if (!empty($periodEnd)) {
                $tsStart = strtotime($periodStart);
                $tsEnd = strtotime($periodEnd);
                $startStr = date('Y-m-d', $tsStart);
                $endStr = date('Y-m-d', $tsEnd);
                $whereWeekly = "(s.weekly_id = "
                    . $escWeekly
                    . " OR (" . $workDateSql . " >= '"
                    . $startStr
                    . "' AND " . $workDateSql . " <= '"
                    . $endStr
                    . "'))";
            }
        }

        $sql = "SELECT DISTINCT s.id, s.number, s.created_at, s.work_date, s.process, s.device, COALESCE(s.device, p.device) as final_device, d.name as device_name, s.machno, s.model, s.lotno, s.empid, s.shift, s.group, s.status, s.role, s.foreman, s.leader, s.supervisor, p.name as process_name, s.reject_reason, s.reject_by, s.reject_date
        FROM `startup` as s
        INNER JOIN `proses` as p ON s.process = p.process_code 
        INNER JOIN `device` as d ON p.device = d.code
        WHERE "
        . $whereWeekly
        . " AND s.par000 = '1'
        ORDER BY " . $workDateSql . " ASC, s.created_at ASC, s.id ASC";

        $rows = $this->query(
            $sql
        )->getResultArray();
        normalizeChecksheetData($rows);
        return $rows;
    }

    public function getWeeklyChecksheetData(
        $weeklyId = null,
        $device = '',
        $process = '',
        $machno = '',
        $periodStart = '',
        $periodEnd = ''
    ) {
        $sql = "SELECT DISTINCT s.*, p.device as p_device, p.type, p.process_code, p.name as process_name, p.docno, d.name as device_name
                FROM `startup` as s
                INNER JOIN `proses` as p ON s.process = p.process_code 
                INNER JOIN `device` as d ON p.device = d.code
                WHERE 1=1";

        if (!empty($process)) {
            $escProc = $this->db->escape(
                $process
            );
            $sql .= " AND s.process = " . $escProc;
        }

        if (!empty($device)) {
            $escDev = $this->db->escape(
                $device
            );
            $sql .= " AND (s.device = "
                . $escDev
                . " OR p.device = "
                . $escDev
                . ")";
        }

        $hasWeekly = !empty($weeklyId);
        $hasStart = !empty($periodStart);
        $hasEnd = !empty($periodEnd);

        $workDateSql = getWorkDateSql('s');
        if ($hasWeekly && $hasStart && $hasEnd) {
            $escW = $this->db->escape(
                $weeklyId
            );
            $tsS = strtotime($periodStart);
            $tsE = strtotime($periodEnd);
            $startStr = date('Y-m-d', $tsS);
            $endStr = date('Y-m-d', $tsE);
            $sql .= " AND (s.weekly_id = "
                . $escW
                . " OR (" . $workDateSql . " >= '"
                . $startStr
                . "' AND " . $workDateSql . " <= '"
                . $endStr
                . "'))";
        } elseif ($hasWeekly) {
            $escW = $this->db->escape(
                $weeklyId
            );
            $sql .= " AND s.weekly_id = " . $escW;
        } elseif ($hasStart && $hasEnd) {
            $tsS = strtotime($periodStart);
            $tsE = strtotime($periodEnd);
            $startStr = date('Y-m-d', $tsS);
            $endStr = date('Y-m-d', $tsE);
            $sql .= " AND " . $workDateSql . " >= '"
                . $startStr
                . "' AND " . $workDateSql . " <= '"
                . $endStr
                . "'";
        }

        $ignoreMach = ['', 'ALL', 'null', '-'];
        if (!in_array((string) $machno, $ignoreMach, true)) {
            $escMach = $this->db->escape(
                $machno
            );
            $sql .= " AND s.machno = " . $escMach;
        } elseif ($machno === '-') {
            $sql .= " AND (s.machno = '' OR s.machno IS NULL OR s.machno = '-')";
        }

        $sql .= " ORDER BY " . $workDateSql . " ASC, s.created_at ASC, s.id ASC";

        $rows = \App\Libraries\ExtraParamsHelper::hydrateRows(
            $this->query($sql)->getResultArray()
        );
        normalizeChecksheetData($rows);
        return $rows;
    }

    public function getLatestId()
    {
        $query = "SELECT `number` FROM startup ORDER BY `number` DESC LIMIT 1 ";
        $result = $this->query(
            $query
        );
        if ($result == null) {
            return 0;
        }
        $row = $result->getRow();
        return $row->number ?? 0;
    }

    public function getAll(
        $dateStart = '1970-01-01',
        $dateEnd = '2070-01-01',
        $device = '',
        $process = '',
        $model = '',
        $lotno = '',
        $machno = '',
        $revisi = ''
    ) {
        $startDateOnly = empty($dateStart) ? '1970-01-01' : date('Y-m-d', strtotime($dateStart));
        $endDateOnly   = empty($dateEnd)   ? '2070-01-01' : date('Y-m-d', strtotime($dateEnd));
        $workDateSql   = getWorkDateSql('s');

        $sql = "SELECT DISTINCT s.*, p.device as p_device, p.type, p.process_code, p.name as process_name, p.docno, d.name as device_name
                FROM `startup` as s
                INNER JOIN `proses` as p ON s.process = p.process_code 
                INNER JOIN `device` as d ON p.device = d.code
                WHERE " . $workDateSql . " >= '"
                . $startDateOnly
                . "' AND " . $workDateSql . " <= '"
                . $endDateOnly
                . "' AND (s.device LIKE '%"
                . $device
                . "%' OR p.device LIKE '%"
                . $device
                . "%') AND s.process LIKE '%"
                . $process
                . "%'";

        if ($model !== '') {
            $sql .= " AND s.model LIKE '%" . $model . "%'";
        }
        if ($lotno !== '') {
            $sql .= " AND s.lotno LIKE '%" . $lotno . "%'";
        }

        $ignoreMach = ['', 'ALL', 'null', '-', 'undefined'];
        if (!in_array(trim((string)$machno), $ignoreMach, true)) {
            $sql .= " AND s.machno = '" . $machno . "'";
        }

        $sql .= " ORDER BY " . $workDateSql . " ASC, s.`number` ASC, CAST(s.`par000` AS UNSIGNED) ASC, s.created_at ASC";

        $rows = \App\Libraries\ExtraParamsHelper::hydrateRows(
            $this->query($sql)->getResultArray()
        );
        normalizeChecksheetData($rows);
        return $rows;
    }

    /**
     * Ambil seluruh baris slot (par000 = 1, 2, 3) milik lembar Estafet Harian aktif
     * pada kombinasi (process, machno, work_date) tertentu.
     */
    public function getEstafetSheetRows(string $process, string $machno, string $workDate): array
    {
        $process  = trim($process);
        $machno   = trim($machno);
        $workDate = trim($workDate);
        if ($process === '' || $machno === '' || $workDate === '') {
            return [];
        }

        $latestHead = $this->db->table('startup')
            ->select('number')
            ->where('process', $process)
            ->where('machno', $machno)
            ->where('COALESCE(work_date, DATE(created_at)) =', $workDate)
            ->orderBy('number', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        if (empty($latestHead['number'])) {
            return [];
        }

        $rows = \App\Libraries\ExtraParamsHelper::hydrateRows(
            $this->db->table('startup')
                ->where('number', (int)$latestHead['number'])
                ->orderBy('CAST(par000 AS UNSIGNED)', 'ASC')
                ->get()
                ->getResultArray()
        );
        normalizeChecksheetData($rows);
        return $rows;
    }

    public function deleteByNumber($number)
    {
        $query = "DELETE FROM `startup` WHERE `number` = ?";
        $result = $this->query(
            $query,
            [(int) $number]
        );
        return $result ? "Berhasil" : "Gagal";
    }

    public function getApprovalData(
        $dateStart = '',
        $dateEnd = '',
        $device = '',
        $process = ''
    ) {
        $startDateOnly = empty($dateStart) ? '1970-01-01' : date('Y-m-d', strtotime($dateStart));
        $endDateOnly   = empty($dateEnd)   ? date('Y-m-d') : date('Y-m-d', strtotime($dateEnd));
        $workDateSql   = getWorkDateSql('s');

        $query = "SELECT DISTINCT s.*, p.device as proc_device, p.type, p.process_code, p.name as process_name, p.docno, d.name as device_name
        FROM `startup` as s
        INNER JOIN `proses` as p ON s.process = p.process_code 
        INNER JOIN `device` as d ON p.device = d.code
        WHERE " . $workDateSql . " >= '"
        . $startDateOnly
        . "' AND " . $workDateSql . " <= '"
        . $endDateOnly
        . "' AND (s.device LIKE '%"
        . $device
        . "%' OR p.device LIKE '%"
        . $device
        . "%') AND s.process LIKE '%"
        . $process
        . "%' AND s.par000 = 1
        ORDER BY CASE 
            WHEN s.status = 'Request Reject' THEN 0 
            WHEN s.status = 'Reject' THEN 1 
            WHEN s.status = 'Pending' OR s.status IS NULL OR s.status = '' THEN 2 
            ELSE 3 
        END, s.created_at DESC";

        $rows = $this->query(
            $query
        )->getResultArray();
        normalizeChecksheetData($rows);
        return $rows;
    }

    public function getByNumber($number)
    {
        $query = "SELECT s.*, p.name as process_name, d.name as device_name, p.docno 
                  FROM startup as s
                  LEFT JOIN proses as p ON s.process = p.process_code
                  LEFT JOIN device as d ON p.device = d.code
                  WHERE s.`number` = ? 
                  ORDER BY s.`par000` ASC";

        $rows = $this->query(
            $query,
            [(int) $number]
        )->getResultArray();

        if (!empty($rows)) {
            $empModel = new \App\Models\EmpModel();
            foreach ($rows as &$r) {
                $curName = trim((string) ($r['name'] ?? ''));
                $procName = trim((string) ($r['process_name'] ?? ''));
                $isInvalidName = in_array($curName, ['', '-'], true);
                if (!$isInvalidName) {
                    $isInvalidName = (strcasecmp($curName, $procName) === 0);
                }

                if ($isInvalidName) {
                    $rowEmp = $r['empid'] ?? '';
                    if (!empty($rowEmp)) {
                        try {
                            $empData = $empModel->getDataEmp(
                                $rowEmp
                            );
                            if ($empData) {
                                $empFullName = $empData->name ?? '';
                                if (!empty($empFullName)) {
                                    $r['name'] = trim((string) $empFullName);
                                }
                            }
                        } catch (\Throwable $e) {
                            // Abaikan jika gagal koneksi ke DB second
                        }
                    }
                }
            }
            unset($r);
        }

        $rows = \App\Libraries\ExtraParamsHelper::hydrateRows($rows);
        normalizeChecksheetData($rows);
        return $rows;
    }
}
