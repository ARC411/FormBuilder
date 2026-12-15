<?php

namespace App\Models;

use App\Libraries\SqlSrvTdsClient;
use CodeIgniter\Model;

class EmpModel extends Model
{
    /** @var array<string, string>|null Request-level cache for name -> empid resolution */
    private static ?array $nameToEmpIdCache = null;

    /**
     * Mengecek apakah PHP memiliki ekstensi sqlsrv bawaan.
     */
    private function canConnectSqlSrv(): bool
    {
        return extension_loaded('sqlsrv') && function_exists('sqlsrv_connect');
    }

    /**
     * Menjalankan query SELECT ke database secondary (SQL Server 192.168.132.130 / db_TMS).
     *
     * Prioritas driver otomatis:
     * 1. Native CI4 SQLSRV (`php_sqlsrv`)
     * 2. PDO SQLSRV (`pdo_sqlsrv`)
     * 3. PDO DBLIB (`pdo_dblib`)
     * 4. Pure-PHP MS-TDS 7.1 Client (`SqlSrvTdsClient`) langsung via TCP port 1433
     *
     * Mengembalikan array baris (bisa [] jika 0 data) apabila koneksi berhasil,
     * atau null apabila koneksi ke server secondary gagal / offline.
     *
     * @return list<array<string, mixed>>|null
     */
    public function querySecond(string $sql, array $params = []): ?array
    {
        // 1. Native CI4 SQLSRV driver
        if ($this->canConnectSqlSrv()) {
            try {
                $db = \Config\Database::connect('second');
                return (array) $db->query($sql, $params)->getResultArray();
            } catch (\Throwable $e) {
                log_message('error', 'EmpModel querySecond (sqlsrv) error: ' . $e->getMessage());
            }
        }

        $cfg     = config('Database');
        $secConf = is_array($cfg->second ?? null) ? $cfg->second : [];
        $host    = trim((string)($secConf['hostname'] ?? ''));
        $port    = (int)($secConf['port'] ?? 1433);
        $dbName  = (string)($secConf['database'] ?? 'db_TMS');
        $user    = (string)($secConf['username'] ?? '');
        $pass    = (string)($secConf['password'] ?? '');

        if ($host === '') {
            return null;
        }

        // 2. PDO sqlsrv / dblib fallback jika tersedia di server
        if (class_exists(\PDO::class)) {
            $drivers = \PDO::getAvailableDrivers();

            if (in_array('sqlsrv', $drivers, true)) {
                try {
                    $dsn  = "sqlsrv:Server={$host},{$port};Database={$dbName};TrustServerCertificate=1";
                    $pdo  = new \PDO($dsn, $user, $pass, [
                        \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
                        \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                    ]);
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    return $stmt->fetchAll(\PDO::FETCH_ASSOC);
                } catch (\Throwable $e) {
                    log_message('error', 'EmpModel querySecond (pdo_sqlsrv) error: ' . $e->getMessage());
                }
            }

            if (in_array('dblib', $drivers, true)) {
                try {
                    $dsn  = "dblib:host={$host}:{$port};dbname={$dbName};charset=UTF-8";
                    $pdo  = new \PDO($dsn, $user, $pass, [
                        \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
                        \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                    ]);
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    return $stmt->fetchAll(\PDO::FETCH_ASSOC);
                } catch (\Throwable $e) {
                    log_message('error', 'EmpModel querySecond (pdo_dblib) error: ' . $e->getMessage());
                }
            }
        }

        // 3. Pure-PHP MS-TDS 7.1 Client langsung ke 192.168.132.130:1433 (tanpa butuh ekstensi sqlsrv)
        try {
            $tds = SqlSrvTdsClient::fromConfig($secConf, 5);
            return $tds->query($sql, $params);
        } catch (\Throwable $e) {
            log_message('error', 'EmpModel querySecond (TDS) error: ' . $e->getMessage());
        }

        return null;
    }

    public static function normalizeName(?string $name): string
    {
        return trim((string) preg_replace('/\s+/', ' ', (string) $name));
    }

    /**
     * Normalisasi kode shift dari tbarawdata ('Shift1'/'1'/'A' -> 'A', dst).
     */
    public static function normalizeShift(?string $raw): string
    {
        $v = strtoupper(trim((string) $raw));
        if ($v === '') {
            return '';
        }
        if (str_starts_with($v, 'SHIFT')) {
            $v = trim(substr($v, 5));
        }
        return match ($v) {
            '1', 'A' => 'A',
            '2', 'B' => 'B',
            '3', 'C' => 'C',
            default  => '',
        };
    }

    /**
     * Ambil angka level jabatan dari positionid (contoh: "14,Foreman (Prod.)" -> 14, "18,Operator" -> 18).
     * Jika kosong/tidak valid, default ke 18 (Operator) agar tidak salah dianggap Foreman/Approver.
     */
    public static function parseLevel(?string $positionid): int
    {
        $parts = preg_split('/,/', trim((string) $positionid), -1, PREG_SPLIT_NO_EMPTY);
        if (!empty($parts) && is_numeric(trim($parts[0]))) {
            return (int) trim($parts[0]);
        }
        return 18;
    }

    public static function isOperatorPosition(?string $positionid, bool $isAdmin = false): bool
    {
        if ($isAdmin) {
            return false;
        }
        return stripos((string) $positionid, 'operator') !== false;
    }

    public static function isForemanLevel(int $level, ?string $positionid = ''): bool
    {
        return $level === 14
            || $level === 15
            || stripos((string) $positionid, 'foreman') !== false;
    }

    public static function isLeaderLevel(int $level, ?string $positionid = ''): bool
    {
        return $level === 10
            || stripos((string) $positionid, 'leader') !== false;
    }

    public static function isSupervisorOrAbove(int $level, ?string $positionid = ''): bool
    {
        if ($level >= 1 && $level <= 7) {
            return true;
        }
        $pos = strtolower((string) $positionid);
        return str_contains($pos, 'supervisor')
            || str_contains($pos, 'manager')
            || str_contains($pos, 'director');
    }

    /**
     * Apakah user memiliki otoritas Daily Approval (Approve / Reject checksheet harian Startup):
     * Admin, Director..Asst. Supervisor (Level 1-7), Leader (Level 10), Foreman Prod (Level 14), Foreman QC (Level 15).
     */
    public static function canApproveDaily(int $level, bool $isAdmin = false, ?string $positionid = ''): bool
    {
        return $isAdmin
            || self::isSupervisorOrAbove($level, $positionid)
            || self::isLeaderLevel($level, $positionid)
            || self::isForemanLevel($level, $positionid);
    }

    /**
     * Apakah level jabatan user memenuhi syarat Weekly Approval (QC atau Production):
     * Admin, Director..Asst. Supervisor (Level 1-7), Leader (Level 10), Foreman Prod (Level 14), Foreman QC (Level 15).
     */
    public static function canApproveWeeklyLevel(int $level, bool $isAdmin = false, ?string $positionid = ''): bool
    {
        return self::canApproveDaily($level, $isAdmin, $positionid);
    }

    public static function determineDepartmentCategory(?string $deptid): string
    {
        if (empty($deptid)) {
            return 'OTHER';
        }
        $d = strtoupper(trim($deptid));

        // QC / QA keywords
        if (
            strpos($d, 'QUALITY') !== false ||
            strpos($d, 'QC') !== false ||
            strpos($d, 'QA') !== false
        ) {
            return 'QC';
        }

        // Production keywords (FL, SL, Opto, Compound, Production, dll)
        if (
            strpos($d, 'PRODUCTION') !== false ||
            strpos($d, 'PRODUKSI') !== false ||
            strpos($d, 'FRAME LASER') !== false ||
            strpos($d, 'SINGLE LASER') !== false ||
            strpos($d, 'CHIP MAKING') !== false ||
            strpos($d, 'HOLOGRAM') !== false ||
            strpos($d, 'LED') !== false ||
            strpos($d, 'REGULATOR') !== false ||
            strpos($d, 'OPTO') !== false
        ) {
            return 'PRODUCTION';
        }

        return 'OTHER';
    }

    public static function determineRole(?string $deptid, int $level, bool $isAdmin = false): string
    {
        if ($isAdmin || ($level > 0 && $level <= 7)) {
            return 'all';
        }

        $d = strtoupper(trim((string) $deptid));
        if (strpos($d, 'FRAME LASER') !== false) {
            return 'fl';
        }
        if (strpos($d, 'SINGLE LASER') !== false) {
            return 'sl';
        }
        if (self::determineDepartmentCategory($deptid) === 'QC') {
            return 'qc';
        }

        return 'bebas';
    }

    /**
     * Ambil data karyawan lengkap untuk auto-fill operator (empid, cardid, name, positionid, deptid, groupid, shift/acc).
     * Menggunakan LEFT JOIN dari tbempinfa agar karyawan aktif yang belum punya kartu di tbtcardemp tetap terbaca.
     */
    public function getEmp($empid)
    {
        $empid = trim((string) $empid);
        if ($empid === '') {
            return null;
        }

        $sql = "
            SELECT TOP 1
                LTRIM(RTRIM(i.empid)) AS empid,
                COALESCE(NULLIF(LTRIM(RTRIM(c.cardid)), ''), NULLIF(LTRIM(RTRIM(i.cardid)), ''), '') AS cardid,
                LTRIM(RTRIM(
                    ISNULL(i.firstname, '') + ' ' + ISNULL(i.midname, '') + ' ' + ISNULL(i.lastname, '')
                )) AS name,
                LTRIM(RTRIM(ISNULL(i.positionid, ''))) AS positionid,
                LTRIM(RTRIM(ISNULL(i.deptid, ''))) AS deptid,
                COALESCE(NULLIF(LTRIM(RTRIM(s.groupid)), ''), NULLIF(LTRIM(RTRIM(i.groupid)), ''), '') AS groupid,
                (
                    SELECT TOP 1 RIGHT(LTRIM(RTRIM(a.acc)), 1)
                    FROM tbarawdata a
                    WHERE a.empid = i.empid
                      AND a.datet >= DATEADD(day, -1, CAST(GETDATE() AS date))
                      AND a.acc IS NOT NULL
                      AND LTRIM(RTRIM(a.acc)) <> ''
                    ORDER BY a.datet DESC, a.[time] DESC
                ) AS acc
            FROM tbempinfa i
            LEFT JOIN tbtcardemp c ON c.empid = i.empid AND c.datetl = '1900-01-01'
            LEFT JOIN tbtschemp s ON s.empid = i.empid AND s.datetl = '1900-01-01'
            WHERE (i.empid = ? OR c.cardid = ? OR i.cardid = ?)
              AND ISNULL(i.empstsid, '') <> '3,Not Active'
        ";

        $rows = $this->querySecond($sql, [$empid, $empid, $empid]);
        if ($rows !== null) {
            if (!empty($rows[0])) {
                $r = $rows[0];
                $rawAcc = trim((string)($r['acc'] ?? ''));
                return (object) [
                    'empid'      => trim((string)($r['empid'] ?? $empid)),
                    'cardid'     => trim((string)($r['cardid'] ?? '')),
                    'name'       => self::normalizeName($r['name'] ?? ''),
                    'positionid' => trim((string)($r['positionid'] ?? '')),
                    'deptid'     => trim((string)($r['deptid'] ?? '')),
                    'department' => self::determineDepartmentCategory($r['deptid'] ?? ''),
                    'groupid'    => trim((string)($r['groupid'] ?? '')),
                    'acc'        => self::normalizeShift($rawAcc),
                    'acc_raw'    => $rawAcc,
                ];
            }
            // Koneksi ke DB secondary (.130) sukses namun data memang tidak ada
            return null;
        }

        // Fallback lokal hanya jika server .130 benar-benar offline
        try {
            $db = \Config\Database::connect('default');
            if ($db->tableExists('tbempinfa')) {
                $row = $db->table('tbempinfa')
                    ->select("empid, empid as cardid, TRIM(CONCAT_WS(' ', COALESCE(firstname, ''), COALESCE(midname, ''), COALESCE(lastname, ''))) as name, deptid, positionid, COALESCE(groupid, '') as groupid")
                    ->where('empstsid <>', '3,Not Active')
                    ->where('empid', $empid)
                    ->get()
                    ->getRow();
                if ($row) {
                    $row->name       = self::normalizeName($row->name ?? '');
                    $row->department = self::determineDepartmentCategory($row->deptid ?? '');
                    $row->acc        = '';
                    $row->acc_raw    = '';
                    return $row;
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'getEmp fallback error: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Ambil data utama karyawan aktif berdasarkan empid dari database secondary (192.168.132.130 / db_TMS).
     */
    public function getDataEmp($empid)
    {
        $empid = trim((string) $empid);
        if ($empid === '') {
            return null;
        }

        $sql = "
            SELECT TOP 1
                LTRIM(RTRIM(i.empid)) AS empid,
                LTRIM(RTRIM(
                    ISNULL(i.firstname, '') + ' ' + ISNULL(i.midname, '') + ' ' + ISNULL(i.lastname, '')
                )) AS name,
                LTRIM(RTRIM(ISNULL(i.deptid, ''))) AS deptid,
                LTRIM(RTRIM(ISNULL(i.positionid, ''))) AS positionid,
                LTRIM(RTRIM(ISNULL(i.titleid, ''))) AS titleid,
                LTRIM(RTRIM(ISNULL(i.empstsid, ''))) AS empstsid,
                COALESCE(NULLIF(LTRIM(RTRIM(s.groupid)), ''), NULLIF(LTRIM(RTRIM(i.groupid)), ''), '') AS groupid
            FROM tbempinfa i
            LEFT JOIN tbtschemp s ON s.empid = i.empid AND s.datetl = '1900-01-01'
            WHERE ISNULL(i.empstsid, '') <> '3,Not Active'
              AND i.empid = ?
        ";

        $rows = $this->querySecond($sql, [$empid]);
        if ($rows !== null) {
            if (!empty($rows[0])) {
                $r = $rows[0];
                return (object) [
                    'empid'      => trim((string)($r['empid'] ?? $empid)),
                    'name'       => self::normalizeName($r['name'] ?? ''),
                    'deptid'     => trim((string)($r['deptid'] ?? '')),
                    'positionid' => trim((string)($r['positionid'] ?? '')),
                    'titleid'    => trim((string)($r['titleid'] ?? '')),
                    'empstsid'   => trim((string)($r['empstsid'] ?? '')),
                    'groupid'    => trim((string)($r['groupid'] ?? '')),
                ];
            }
            // Koneksi ke DB secondary (.130) sukses namun empid tidak terdaftar / Not Active
            return null;
        }

        // Fallback ke MySQL lokal hanya jika server .130 benar-benar offline
        try {
            $db = \Config\Database::connect('default');
            if ($db->tableExists('tbempinfa')) {
                $row = $db->table('tbempinfa')
                    ->select("empid, TRIM(CONCAT_WS(' ', COALESCE(firstname, ''), COALESCE(midname, ''), COALESCE(lastname, ''))) as name, deptid, positionid, titleid, empstsid, COALESCE(groupid, '') as groupid")
                    ->where('empstsid <>', '3,Not Active')
                    ->where('empid', $empid)
                    ->get()
                    ->getRow();
                if ($row) {
                    $row->name = self::normalizeName($row->name ?? '');
                    return $row;
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'getDataEmp fallback error: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Proses validasi login ke database secondary (db_TMS @ 192.168.132.130) + Super Admin lokal.
     */
    public function login($empid, $password)
    {
        $session = \Config\Services::session();
        $session->start();

        $empid    = trim((string) $empid);
        $password = trim((string) $password);

        if ($empid === '' || $password === '') {
            return false;
        }

        // 1. Validasi Super Admin Lokal
        if (strtolower($empid) === 'admin' && $password === 'admin') {
            return [
                'empid'      => 'admin',
                'name'       => 'admin',
                'positionid' => 'admin',
                'role'       => 'all',
                'deptid'     => 'ADMIN',
                'department' => 'ADMIN',
                'groupid'    => 'ADMIN',
                'level'      => 99,
                'isadmin'    => true,
            ];
        }

        // 2. Validasi Karyawan dari Database Secondary (db_TMS @ 192.168.132.130)
        // Password sementara sama dengan Emp ID (case-insensitive untuk EmpID alfanumerik spt S106458)
        if (strcasecmp($password, $empid) === 0) {
            $q = $this->getDataEmp($empid);

            if ($q) {
                $canonicalEmpId = trim((string)($q->empid ?? $empid));
                $level          = self::parseLevel($q->positionid ?? '');
                $department     = self::determineDepartmentCategory($q->deptid ?? '');
                $role           = self::determineRole($q->deptid ?? '', $level, false);

                return [
                    'empid'      => $canonicalEmpId,
                    'name'       => self::normalizeName($q->name ?? $canonicalEmpId),
                    'positionid' => trim((string)($q->positionid ?? '')),
                    'deptid'     => trim((string)($q->deptid ?? '')),
                    'department' => $department,
                    'groupid'    => trim((string)($q->groupid ?? '')),
                    'role'       => $role,
                    'level'      => $level,
                    'isadmin'    => false,
                ];
            }
        }

        // 3. Fallback: Validasi User Lokal dari tabel checksheet.users (termasuk dummy/admin lokal)
        try {
            $localDb = \Config\Database::connect('default');
            if ($localDb->tableExists('users')) {
                $u = $localDb->table('users')
                    ->where('username', $empid)
                    ->where("LOWER(state) NOT IN ('inactive', 'resign')", null, false)
                    ->get()
                    ->getRowArray();

                if ($u && ($password === (string) ($u['password'] ?? '') || strcasecmp($password, $empid) === 0)) {
                    $isLocalAdmin = (strtolower(trim((string) ($u['state'] ?? ''))) === 'admin');
                    $section      = trim((string) ($u['section'] ?? ''));
                    $department   = $isLocalAdmin ? 'ADMIN' : self::determineDepartmentCategory($section);
                    $level        = $isLocalAdmin ? 99 : (int) ($u['level'] ?? 0);

                    return [
                        'empid'      => trim((string) $u['username']),
                        'name'       => trim((string) ($u['name'] ?: $u['username'])),
                        'positionid' => $isLocalAdmin ? 'admin' : trim((string) ($u['state'] ?? '')),
                        'deptid'     => $section ?: ($isLocalAdmin ? 'ADMIN' : ''),
                        'department' => $department,
                        'groupid'    => $section ?: ($isLocalAdmin ? 'ADMIN' : ''),
                        'role'       => $isLocalAdmin ? 'all' : self::determineRole($section, $level, false),
                        'level'      => $level,
                        'isadmin'    => $isLocalAdmin,
                    ];
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Fallback login tabel users gagal: ' . $e->getMessage());
        }

        return false;
    }

    /**
     * Alias untuk Test::testEmp() dan kompatibilitas lama.
     */
    public function getAll(): array
    {
        return $this->testing();
    }

    /**
     * Daftar seluruh karyawan aktif (Permanent / Contract) dari db_TMS (.130).
     */
    public function testing(): array
    {
        $query = "
            SELECT
                LTRIM(RTRIM(empid)) AS empid,
                LTRIM(RTRIM(ISNULL(firstname, ''))) AS firstname,
                LTRIM(RTRIM(ISNULL(midname, ''))) AS midname,
                LTRIM(RTRIM(ISNULL(lastname, ''))) AS lastname,
                LTRIM(RTRIM(ISNULL(deptid, ''))) AS deptid,
                LTRIM(RTRIM(ISNULL(positionid, ''))) AS positionid,
                LTRIM(RTRIM(ISNULL(empstsid, ''))) AS empstsid
            FROM tbempinfa
            WHERE (empstsid LIKE '%Permanent%' OR empstsid LIKE '%Contract%')
            ORDER BY empid ASC
        ";

        $rows = $this->querySecond($query);
        if ($rows !== null) {
            return $rows;
        }

        // Fallback lokal hanya jika server .130 offline
        try {
            $db = \Config\Database::connect('default');
            if ($db->tableExists('tbempinfa')) {
                return (array) $db->table('tbempinfa')
                    ->select('empid, firstname, midname, lastname, deptid, positionid, empstsid')
                    ->where('empstsid <>', '3,Not Active')
                    ->get()
                    ->getResultArray();
            }
        } catch (\Throwable $e) {
            log_message('error', 'testing fallback error: ' . $e->getMessage());
        }

        return [];
    }

    /**
     * Pemetaan NAMA KARYAWAN (uppercase) -> EMPID resmi dari db_TMS (.130).
     * Di-cache per request agar pemanggilan berulang di tabel History / Export PDF & Excel sangat cepat.
     *
     * @return array<string, string>
     */
    public static function getNameToEmpIdMap(): array
    {
        if (self::$nameToEmpIdCache !== null) {
            return self::$nameToEmpIdCache;
        }

        $empMap = [];
        $model  = new self();

        $rows = $model->querySecond("SELECT empid, firstname, midname, lastname FROM tbempinfa");
        if (is_array($rows)) {
            foreach ($rows as $r) {
                $eid = trim((string)($r['empid'] ?? ''));
                if ($eid === '') {
                    continue;
                }
                $fn   = strtoupper(trim((string)($r['firstname'] ?? '')));
                $mn   = strtoupper(trim((string)($r['midname'] ?? '')));
                $ln   = strtoupper(trim((string)($r['lastname'] ?? '')));
                $full = strtoupper(self::normalizeName("{$fn} {$mn} {$ln}"));
                if ($full !== '') {
                    $empMap[$full] = $eid;
                }
                $fl = strtoupper(self::normalizeName("{$fn} {$ln}"));
                if ($fl !== '' && !isset($empMap[$fl])) {
                    $empMap[$fl] = $eid;
                }
                if ($fn !== '' && !isset($empMap[$fn])) {
                    $empMap[$fn] = $eid;
                }
            }
        }

        // Lengkapi dari tabel lokal jika ada (tbempinfa / users)
        try {
            $db = \Config\Database::connect('default');
            if (empty($empMap) && $db->tableExists('tbempinfa')) {
                $localRows = $db->table('tbempinfa')->select('empid, firstname, midname, lastname')->get()->getResultArray();
                foreach ($localRows as $r) {
                    $eid = trim((string)($r['empid'] ?? ''));
                    if ($eid === '') {
                        continue;
                    }
                    $fn   = strtoupper(trim((string)($r['firstname'] ?? '')));
                    $mn   = strtoupper(trim((string)($r['midname'] ?? '')));
                    $ln   = strtoupper(trim((string)($r['lastname'] ?? '')));
                    $full = strtoupper(self::normalizeName("{$fn} {$mn} {$ln}"));
                    if ($full !== '') {
                        $empMap[$full] = $eid;
                    }
                    $fl = strtoupper(self::normalizeName("{$fn} {$ln}"));
                    if ($fl !== '' && !isset($empMap[$fl])) {
                        $empMap[$fl] = $eid;
                    }
                    if ($fn !== '' && !isset($empMap[$fn])) {
                        $empMap[$fn] = $eid;
                    }
                }
            }
            if ($db->tableExists('users')) {
                $uRows = $db->table('users')->select('username, name')->get()->getResultArray();
                foreach ($uRows as $ur) {
                    $uname = trim((string)($ur['username'] ?? ''));
                    $fn    = strtoupper(self::normalizeName($ur['name'] ?? ''));
                    if ($uname !== '' && $fn !== '' && !isset($empMap[$fn])) {
                        $empMap[$fn] = $uname;
                    }
                }
            }
        } catch (\Throwable $e) {
            // Abaikan error tabel opsional lokal
        }

        self::$nameToEmpIdCache = $empMap;
        return self::$nameToEmpIdCache;
    }

    /**
     * Resolusi nama karyawan atau raw ID menjadi EmpID resmi (mempertahankan suffix jabatan seperti "(Supervisor)").
     */
    public static function resolveNameToEmpId(?string $val): string
    {
        $clean = trim((string) $val);
        if ($clean === '' || $clean === '-') {
            return '-';
        }

        $roleSuffix = '';
        if (preg_match('/^(.*?)\s*(\(.*?\))$/', $clean, $m)) {
            $clean      = trim($m[1]);
            $roleSuffix = ' ' . trim($m[2]);
        }

        // Jika sudah berbentuk EmpID (mengandung angka, 3-12 karakter alfanumerik)
        if (preg_match('/^[0-9A-Za-z_-]{3,12}$/', $clean) && preg_match('/\d/', $clean)) {
            return $clean . $roleSuffix;
        }

        $empMap   = self::getNameToEmpIdMap();
        $key      = strtoupper(self::normalizeName($clean));
        $resolved = $empMap[$key] ?? $clean;

        return $resolved . $roleSuffix;
    }

    /**
     * Ambil nama dan email operator secara dinamis berdasarkan empid dari database secondary (.130).
     */
    public function getOperatorContact($empid): array
    {
        $empid  = trim((string) $empid);
        $result = [
            'empid' => $empid,
            'name'  => '',
            'email' => '',
        ];

        if ($empid === '') {
            return $result;
        }

        $rows = $this->querySecond(
            "SELECT TOP 1 empid, firstname, midname, lastname, email FROM tbempinfa WHERE empid = ?",
            [$empid]
        );

        if ($rows !== null) {
            if (!empty($rows[0])) {
                $row            = $rows[0];
                $result['name'] = self::normalizeName(($row['firstname'] ?? '') . ' ' . ($row['midname'] ?? '') . ' ' . ($row['lastname'] ?? ''));
                $email          = trim((string)($row['email'] ?? ''));
                if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $result['email'] = strtolower($email);
                }
            }
            if ($result['email'] !== '') {
                return $result;
            }
        }

        // Fallback lokal hanya jika server .130 offline
        if ($result['name'] === '') {
            try {
                $db = \Config\Database::connect('default');
                if ($db->tableExists('tbempinfa')) {
                    $row = $db->table('tbempinfa')->where('empid', $empid)->get()->getRowArray();
                    if ($row) {
                        $result['name'] = self::normalizeName(($row['firstname'] ?? '') . ' ' . ($row['midname'] ?? '') . ' ' . ($row['lastname'] ?? ''));
                        if (!empty($row['email']) && filter_var(trim((string)$row['email']), FILTER_VALIDATE_EMAIL)) {
                            $result['email'] = strtolower(trim((string)$row['email']));
                        }
                    }
                }
            } catch (\Throwable $e) {
                log_message('error', 'getOperatorContact fallback error: ' . $e->getMessage());
            }
        }

        // Enrich email dari tabel lokal checksheet.users (username = empid) jika masih kosong
        if ($result['email'] === '') {
            try {
                $localDb = \Config\Database::connect('default');
                if ($localDb->tableExists('users')) {
                    $uRow = $localDb->table('users')
                        ->select('name, email')
                        ->where('username', $empid)
                        ->where("LOWER(state) NOT IN ('inactive', 'resign')", null, false)
                        ->get()
                        ->getRowArray();
                    if ($uRow && !empty($uRow['email']) && filter_var(trim((string) $uRow['email']), FILTER_VALIDATE_EMAIL)) {
                        $result['email'] = strtolower(trim((string) $uRow['email']));
                        if ($result['name'] === '' && !empty($uRow['name'])) {
                            $result['name'] = trim((string) $uRow['name']);
                        }
                    }
                }
            } catch (\Throwable $e) {
                log_message('error', 'getOperatorContact users email fallback error: ' . $e->getMessage());
            }
        }

        return $result;
    }

    /**
     * Mengambil seluruh data Foreman aktif (Prod. level 14 & QC level 15) dari server .130 (tbempinfa) beserta emailnya.
     */
    public function getForemanEmails(): array
    {
        $sql = "
            SELECT
                LTRIM(RTRIM(empid)) AS empid,
                LTRIM(RTRIM(ISNULL(firstname, ''))) AS firstname,
                LTRIM(RTRIM(ISNULL(midname, ''))) AS midname,
                LTRIM(RTRIM(ISNULL(lastname, ''))) AS lastname,
                LTRIM(RTRIM(ISNULL(deptid, ''))) AS deptid,
                LTRIM(RTRIM(ISNULL(positionid, ''))) AS positionid,
                LTRIM(RTRIM(ISNULL(email, ''))) AS email,
                LTRIM(RTRIM(ISNULL(empstsid, ''))) AS empstsid
            FROM tbempinfa
            WHERE ISNULL(empstsid, '') <> '3,Not Active'
              AND (
                  positionid LIKE '14,%'
                  OR positionid LIKE '15,%'
                  OR positionid LIKE '%FOREMAN%'
                  OR positionid LIKE '%Foreman%'
              )
        ";

        $rows = $this->querySecond($sql);
        if ($rows !== null) {
            return $rows;
        }

        // Fallback lokal hanya jika server .130 offline
        try {
            $db = \Config\Database::connect('default');
            if ($db->tableExists('tbempinfa')) {
                return (array) $db->table('tbempinfa')
                    ->where('empstsid <>', '3,Not Active')
                    ->groupStart()
                        ->like('positionid', '14,')
                        ->orLike('positionid', '15,')
                        ->orLike('positionid', 'FOREMAN')
                        ->orLike('positionid', 'Foreman')
                    ->groupEnd()
                    ->get()
                    ->getResultArray();
            }
        } catch (\Throwable $e) {
            log_message('error', 'getForemanEmails fallback error: ' . $e->getMessage());
        }

        return [];
    }

    /**
     * Mengambil daftar alamat email aktif dari departemen QA/QC (tbempinfa).
     * Menggunakan querySecond() (auto-fallback driver hingga SqlSrvTdsClient) + fallback lokal bila .130 offline.
     */
    public function getQaQcEmails(): array
    {
        $sql = "
            SELECT
                LTRIM(RTRIM(ISNULL(email, ''))) AS email
            FROM tbempinfa
            WHERE ISNULL(empstsid, '') <> '3,Not Active'
              AND (
                  deptid LIKE '%QA%'
                  OR deptid LIKE '%QC%'
                  OR deptid LIKE '%QUALITY%'
              )
        ";

        $rows = $this->querySecond($sql);

        // Fallback lokal hanya jika server .130 offline
        if ($rows === null) {
            $rows = [];
            try {
                $db = \Config\Database::connect('default');
                if ($db->tableExists('tbempinfa')) {
                    $rows = (array) $db->table('tbempinfa')
                        ->where('empstsid <>', '3,Not Active')
                        ->groupStart()
                            ->like('deptid', 'QA')
                            ->orLike('deptid', 'QC')
                            ->orLike('deptid', 'QUALITY')
                        ->groupEnd()
                        ->get()
                        ->getResultArray();
                }
            } catch (\Throwable $e) {
                log_message('error', 'getQaQcEmails fallback error: ' . $e->getMessage());
            }
        }

        $emails = [];
        foreach ($rows as $row) {
            foreach (['email', 'mail', 'email_address', 'user_email', 'work_email'] as $col) {
                if (!empty($row[$col])) {
                    $em = strtolower(trim((string) $row[$col]));
                    // Lewati domain lama ssi.sharp-world.com yang sudah tidak aktif agar tidak mengganggu pengiriman SMTP internal
                    if (filter_var($em, FILTER_VALIDATE_EMAIL) && stripos($em, 'sharp-world.com') === false) {
                        $emails[] = $em;
                        break;
                    }
                }
            }
        }

        // Gabungkan juga email aktif QA/QC dari tabel lokal checksheet.users
        try {
            $localDb = \Config\Database::connect('default');
            if ($localDb->tableExists('users')) {
                $uRows = $localDb->table('users')
                    ->select('email')
                    ->where("LOWER(state) NOT IN ('inactive', 'resign')", null, false)
                    ->groupStart()
                        ->like('section', 'QA')
                        ->orLike('section', 'QC')
                        ->orLike('section', 'QUALITY')
                    ->groupEnd()
                    ->get()
                    ->getResultArray();
                foreach ($uRows as $ur) {
                    $em = strtolower(trim((string) ($ur['email'] ?? '')));
                    if ($em !== '' && filter_var($em, FILTER_VALIDATE_EMAIL) && stripos($em, 'sharp-world.com') === false) {
                        $emails[] = $em;
                    }
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'getQaQcEmails users fallback error: ' . $e->getMessage());
        }

        return array_values(array_unique($emails));
    }

    /**
     * Pencarian karyawan aktif berdasarkan Nama atau Empl. No untuk fitur autocomplete/suggestion.
     */
    public function searchEmployees(string $keyword, int $limit = 12): array
    {
        $keyword = trim($keyword);
        if ($keyword === '') {
            return [];
        }

        $results = [];
        try {
            $db    = \Config\Database::connect('second');
            $like  = '%' . $keyword . '%';
            $limit = max(1, min(30, $limit));

            $sql = "
                SELECT TOP {$limit}
                    empid,
                    firstname,
                    midname,
                    lastname,
                    deptid,
                    positionid,
                    email
                FROM tbempinfa
                WHERE empstsid <> '3,Not Active'
                  AND (
                      empid LIKE ?
                      OR firstname LIKE ?
                      OR midname LIKE ?
                      OR lastname LIKE ?
                      OR (ISNULL(firstname, '') + ' ' + ISNULL(midname, '') + ' ' + ISNULL(lastname, '')) LIKE ?
                  )
                ORDER BY firstname ASC, empid ASC
            ";

            $rows = (array) $db->query($sql, [$like, $like, $like, $like, $like])->getResultArray();
            foreach ($rows as $row) {
                $fullName = preg_replace('/\s+/', ' ', trim(
                    ($row['firstname'] ?? '') . ' ' . ($row['midname'] ?? '') . ' ' . ($row['lastname'] ?? '')
                ));
                $emailVal = '';
                if (!empty($row['email']) && filter_var(trim((string) $row['email']), FILTER_VALIDATE_EMAIL)) {
                    $emailVal = strtolower(trim((string) $row['email']));
                }

                $results[] = [
                    'empid'      => (string) ($row['empid'] ?? ''),
                    'name'       => $fullName,
                    'wg'         => trim((string) ($row['deptid'] ?? '')),
                    'positionid' => trim((string) ($row['positionid'] ?? '')),
                    'email'      => $emailVal,
                ];
            }
        } catch (\Throwable $e) {
            // Fallback jika kolom 'email' tidak bernama persis 'email' pada beberapa tabel
            try {
                $db   = \Config\Database::connect('second');
                $like = '%' . $keyword . '%';
                $sql  = "
                    SELECT TOP {$limit} *
                    FROM tbempinfa
                    WHERE empstsid <> '3,Not Active'
                      AND (
                          empid LIKE ?
                          OR firstname LIKE ?
                          OR midname LIKE ?
                          OR lastname LIKE ?
                          OR (ISNULL(firstname, '') + ' ' + ISNULL(midname, '') + ' ' + ISNULL(lastname, '')) LIKE ?
                      )
                    ORDER BY firstname ASC, empid ASC
                ";
                $rows = (array) $db->query($sql, [$like, $like, $like, $like, $like])->getResultArray();
                foreach ($rows as $row) {
                    $fullName = preg_replace('/\s+/', ' ', trim(
                        ($row['firstname'] ?? '') . ' ' . ($row['midname'] ?? '') . ' ' . ($row['lastname'] ?? '')
                    ));
                    $emailVal = '';
                    foreach (['email', 'mail', 'email_address', 'user_email', 'work_email'] as $col) {
                        if (!empty($row[$col]) && filter_var(trim((string) $row[$col]), FILTER_VALIDATE_EMAIL)) {
                            $emailVal = strtolower(trim((string) $row[$col]));
                            break;
                        }
                    }
                    $results[] = [
                        'empid'      => (string) ($row['empid'] ?? ''),
                        'name'       => $fullName,
                        'wg'         => trim((string) ($row['deptid'] ?? '')),
                        'positionid' => trim((string) ($row['positionid'] ?? '')),
                        'email'      => $emailVal,
                    ];
                }
            } catch (\Throwable $e2) {
                log_message('error', 'searchEmployees gagal: ' . $e2->getMessage());
            }
        }

        // Lengkapi email & gabungkan juga user aktif dari tabel lokal checksheet.users (username = empid)
        try {
            $localDb = \Config\Database::connect('default');
            if ($localDb->tableExists('users')) {
                // 1) Enrich email untuk hasil dari tbempinfa yang emailnya kosong
                if (!empty($results)) {
                    $empIds = array_values(array_unique(array_filter(array_column($results, 'empid'))));
                    if (!empty($empIds)) {
                        $localRows = $localDb->table('users')
                            ->select('username, email')
                            ->whereIn('username', $empIds)
                            ->where("LOWER(state) NOT IN ('inactive', 'resign')", null, false)
                            ->get()
                            ->getResultArray();

                        $emailMap = [];
                        foreach ($localRows as $lr) {
                            $em = strtolower(trim((string) ($lr['email'] ?? '')));
                            if ($em !== '' && filter_var($em, FILTER_VALIDATE_EMAIL)) {
                                $emailMap[strtolower(trim((string) $lr['username']))] = $em;
                            }
                        }

                        foreach ($results as &$res) {
                            $key = strtolower(trim((string) $res['empid']));
                            if ($res['email'] === '' && isset($emailMap[$key])) {
                                $res['email'] = $emailMap[$key];
                            }
                        }
                        unset($res);
                    }
                }

                // 2) Tambahkan user lokal (misal dummy/admin lokal di tabel users) yang cocok dengan keyword
                $existingIds = [];
                foreach ($results as $r) {
                    $existingIds[strtolower(trim((string) $r['empid']))] = true;
                }

                $matchedLocal = $localDb->table('users')
                    ->select('username, name, email, section, state')
                    ->where("LOWER(state) NOT IN ('inactive', 'resign')", null, false)
                    ->groupStart()
                        ->like('username', $keyword)
                        ->orLike('name', $keyword)
                    ->groupEnd()
                    ->limit($limit)
                    ->get()
                    ->getResultArray();

                foreach ($matchedLocal as $ml) {
                    $uid = trim((string) ($ml['username'] ?? ''));
                    if ($uid === '' || isset($existingIds[strtolower($uid)])) {
                        continue;
                    }
                    $em = strtolower(trim((string) ($ml['email'] ?? '')));
                    if ($em !== '' && !filter_var($em, FILTER_VALIDATE_EMAIL)) {
                        $em = '';
                    }
                    $results[] = [
                        'empid'      => $uid,
                        'name'       => trim((string) ($ml['name'] ?? $uid)),
                        'wg'         => trim((string) ($ml['section'] ?? '')),
                        'positionid' => trim((string) ($ml['state'] ?? '')),
                        'email'      => $em,
                    ];
                    $existingIds[strtolower($uid)] = true;
                    if (count($results) >= $limit) {
                        break;
                    }
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Gagal enrich/search email lokal pada searchEmployees: ' . $e->getMessage());
        }

        return $results;
    }
}
