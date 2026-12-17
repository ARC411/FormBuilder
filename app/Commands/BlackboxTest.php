<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\I18n\Time;

/**
 * Automated Blackbox Testing (Smoke Test & Thinker/Exploratory Testing)
 * untuk seluruh fitur aplikasi Checksheet Management System.
 *
 * Cara menjalankan:
 *   php spark test:blackbox
 *   php spark test:blackbox --out="writable/logs/laporan_blackbox.md"
 */
class BlackboxTest extends BaseCommand
{
    protected $group       = 'Testing';
    protected $name        = 'test:blackbox';
    protected $description = 'Menjalankan Blackbox Testing otomatis (Smoke Test & Thinker) untuk seluruh fitur dan mengekspor laporan .md';
    protected $usage       = 'test:blackbox [--url <base_url>] [--out <markdown_path>]';
    protected $options     = [
        '--url' => 'URL server lokal jika sudah berjalan (opsional, otomatis menyalakan built-in server jika kosong)',
        '--out' => 'Lokasi output file laporan Markdown (.md) [default: writable/logs/blackbox_test_report.md]',
    ];

    private string $baseUrl = '';
    private string $cookieFile = '';
    /** @var resource|null */
    private $serverProc = null;
    private array $results = [];

    public function run(array $params)
    {
        helper('workdate');

        $outOpt  = CLI::getOption('out');
        $outPath = $outOpt ? (string)$outOpt : (WRITEPATH . 'logs' . DIRECTORY_SEPARATOR . 'blackbox_test_report.md');

        $this->cookieFile = WRITEPATH . 'logs' . DIRECTORY_SEPARATOR . 'smoke_cookie_' . uniqid() . '.txt';

        CLI::newLine();
        CLI::write('========================================================================', 'cyan');
        CLI::write('  BLACKBOX TESTING RUNNER (SMOKE TEST & THINKER) - CMS FOXCONN', 'yellow');
        CLI::write('========================================================================', 'cyan');

        $db = \Config\Database::connect('default');

        try {
            $this->prepareTargetServer();
            CLI::write('Target Base URL : ' . $this->baseUrl, 'green');
            CLI::write('Output Markdown : ' . $outPath, 'green');
            CLI::newLine();

            // -----------------------------------------------------------------
            // 1. MODUL AUTHENTICATION & ACCESS CONTROL (SEBELUM LOGIN & LOGIN)
            // -----------------------------------------------------------------
            $this->runAuthAndGuardTests();

            // -----------------------------------------------------------------
            // 2. MODUL DASHBOARD / LOT HISTORY & USER DIAGNOSTICS
            // -----------------------------------------------------------------
            $this->runDashboardTests();

            // -----------------------------------------------------------------
            // 3. MODUL MASTER DATA: DEVICE
            // -----------------------------------------------------------------
            $this->runDeviceTests($db);

            // -----------------------------------------------------------------
            // 4. MODUL MASTER DATA: PROCESS
            // -----------------------------------------------------------------
            $this->runProcessTests();

            // -----------------------------------------------------------------
            // 5. MODUL MASTER DATA: MACHINE LIST
            // -----------------------------------------------------------------
            $this->runMachineTests($db);

            // -----------------------------------------------------------------
            // 6. MODUL MASTER DATA: MODEL & STANDAR UNIVERSAL
            // -----------------------------------------------------------------
            $this->runModelDataTests($db);

            // -----------------------------------------------------------------
            // 7. MODUL FORM INPUT & OPERATOR AUTOFILL
            // -----------------------------------------------------------------
            $this->runInputAndAutofillTests();

            // -----------------------------------------------------------------
            // 8. MODUL OPERATIONS: PRODUCTION (START -> MODAL 4 KOLOM -> FINISH)
            // -----------------------------------------------------------------
            $this->runProductionLifecycleTests($db);

            // -----------------------------------------------------------------
            // 9. MODUL OPERATIONS: STARTUP (SUBMIT -> DETAIL -> UNLOCK EDIT)
            // -----------------------------------------------------------------
            $this->runStartupLifecycleTests($db);

            // -----------------------------------------------------------------
            // 10. MODUL OPERATIONS: FOREGOING (MATRIKS -> DETAIL -> UNLOCK EDIT)
            // -----------------------------------------------------------------
            $this->runForegoingLifecycleTests($db);

            // -----------------------------------------------------------------
            // 11. MODUL HISTORY, PEMISAHAN OPERATOR START, EXPORT EXCEL & PDF
            // -----------------------------------------------------------------
            $this->runHistoryAndExportTests();

            // -----------------------------------------------------------------
            // 12. MODUL APPROVAL HARIAN & PUSAT APPROVAL MINGGUAN
            // -----------------------------------------------------------------
            $this->runApprovalTests();

            // -----------------------------------------------------------------
            // 13. MODUL FORM BUILDER, CSV, & GENERATOR HARD CODE PHP
            // -----------------------------------------------------------------
            $this->runFormBuilderAndHardcodeTests($db);

            // -----------------------------------------------------------------
            // 14. MODUL UTILITIES: LOG ACTIVITY, CLEANSING, & THINKER WAKTU KERJA
            // -----------------------------------------------------------------
            $this->runUtilitiesAndThinkerTimeTests();

        } finally {
            $this->cleanupTestArtifacts($db);
            $this->stopTargetServer();
            if (is_file($this->cookieFile)) {
                @unlink($this->cookieFile);
            }
        }

        // Tulis Laporan Markdown (.md)
        $mdContent = $this->buildMarkdownReport();
        $outDir    = dirname($outPath);
        if (!is_dir($outDir)) {
            @mkdir($outDir, 0777, true);
        }
        file_put_contents($outPath, $mdContent);

        // Ringkasan Akhir di Terminal
        $total  = count($this->results);
        $passed = count(array_filter($this->results, static fn($r) => $r['status'] === 'PASS'));
        $failed = $total - $passed;
        $rate   = $total > 0 ? round(($passed / $total) * 100, 2) : 0;

        CLI::newLine();
        CLI::write('========================================================================', 'cyan');
        CLI::write("  HASIL AKHIR: {$passed}/{$total} PASS ({$rate}%) | FAIL: {$failed}", $failed === 0 ? 'green' : 'red');
        CLI::write('  Laporan .md berhasil dibuat di: ' . $outPath, 'yellow');
        CLI::write('========================================================================', 'cyan');
        CLI::newLine();
    }

    // =========================================================================
    // TEST SUITES PER MODUL
    // =========================================================================

    private function runAuthAndGuardTests(): void
    {
        // TC-AUTH-01: Smoke - Halaman Login
        $t0  = microtime(true);
        $res = $this->httpRequest('GET', '/login', [], false);
        $ok  = ($res['code'] === 200 && stripos($res['body'], 'empid') !== false);
        $this->record(
            'TC-AUTH-01',
            'Authentication',
            'Smoke Test',
            'Buka Halaman Login Utama',
            'GET `/login`',
            '-',
            'HTTP 200 & menampilkan form input Employee ID dan Password',
            "HTTP {$res['code']} (" . strlen($res['body']) . ' bytes)',
            $ok,
            $t0
        );

        // TC-AUTH-02: Thinker (Security) - Guard halaman terproteksi tanpa session
        $t0   = microtime(true);
        $res1 = $this->httpRequest('GET', '/input', [], false);
        $res2 = $this->httpRequest('GET', '/production', [], false);
        $res3 = $this->httpRequest('GET', '/approve', [], false);
        $ok   = (in_array($res1['code'], [302, 303], true)
            && in_array($res2['code'], [302, 303], true)
            && in_array($res3['code'], [302, 303], true));
        $this->record(
            'TC-AUTH-02',
            'Authentication',
            'Thinker (Security)',
            'Proteksi Akses URL Tanpa Login (Session Kosong)',
            'GET `/input`, `/production`, `/approve` tanpa cookie login',
            'Session kosong',
            'Semua request ditolak dengan HTTP 302 Redirect ke `/login`',
            "Input={$res1['code']}, Prod={$res2['code']}, Approve={$res3['code']}",
            $ok,
            $t0
        );

        // TC-AUTH-03: Thinker (Negative) - Login kredensial kosong
        $t0  = microtime(true);
        $res = $this->httpRequest('POST', '/login', ['empid' => '', 'password' => ''], true);
        $ok  = ($res['code'] === 200 && stripos($res['body'], 'Employee ID and Password are required') !== false);
        $this->record(
            'TC-AUTH-03',
            'Authentication',
            'Thinker (Negative)',
            'Submit Form Login dengan Kredensial Kosong',
            'POST `/login` (follow redirect)',
            '`empid=""`, `password=""`',
            'Ditolak kembali ke `/login` dengan pesan peringatan wajib isi',
            $ok ? 'Pesan validasi muncul sesuai spesifikasi' : "HTTP {$res['code']} pesan tidak cocok",
            $ok,
            $t0
        );

        // TC-AUTH-04: Thinker (Security/Negative) - Login salah & pesan aman (tidak bocor nama tabel TMS)
        $t0  = microtime(true);
        $res = $this->httpRequest('POST', '/login', ['empid' => 'INVALID999', 'password' => 'salah123'], true);
        $hasSafeMsg  = stripos($res['body'], 'Invalid credentials, please check your Employee ID and Password.') !== false;
        $noTableLeak = stripos($res['body'], 'tbempinfa') === false;
        $ok          = ($res['code'] === 200 && $hasSafeMsg && $noTableLeak);
        $this->record(
            'TC-AUTH-04',
            'Authentication',
            'Thinker (Security)',
            'Validasi Pesan Error Login Salah (Anti Information Disclosure)',
            'POST `/login` dengan ID tidak terdaftar',
            '`empid=INVALID999`, `password=salah123`',
            'Muncul "Invalid credentials, please check your Employee ID and Password." tanpa membocorkan `tbempinfa`',
            ($hasSafeMsg ? 'Pesan kredensial aman tampil' : 'Pesan tidak tampil') . ($noTableLeak ? ', zero leak' : ', LEAK DETECTED'),
            $ok,
            $t0
        );

        // TC-AUTH-05: Smoke - Login sukses menggunakan akun Admin
        $t0  = microtime(true);
        $res = $this->httpRequest('POST', '/login', ['empid' => 'admin', 'password' => 'admin'], false);
        $ok  = (in_array($res['code'], [302, 303], true) && stripos($res['redirect_url'], 'home') !== false);
        $this->record(
            'TC-AUTH-05',
            'Authentication',
            'Smoke Test',
            'Login Valid Akun Admin & Pembentukan Session',
            'POST `/login`',
            '`empid=admin`, `password=admin`',
            'HTTP 302 Redirect menuju `/home` dan session cookie aktif',
            "HTTP {$res['code']} -> {$res['redirect_url']}",
            $ok,
            $t0
        );
    }

    private function runDashboardTests(): void
    {
        // TC-DSH-01: Smoke - Halaman Home / Lot History
        $t0  = microtime(true);
        $res = $this->httpRequest('GET', '/home');
        $ok  = ($res['code'] === 200 && !$this->hasPhpError($res['body']));
        $this->record(
            'TC-DSH-01',
            'Home / Lot History',
            'Smoke Test',
            'Render Halaman Utama Dashboard Lot History',
            'GET `/home`',
            'Session `admin` aktif',
            'HTTP 200, tabel Lot History dan navbar tampil tanpa error PHP',
            "HTTP {$res['code']} (" . strlen($res['body']) . ' bytes)',
            $ok,
            $t0
        );

        // TC-DSH-02: Thinker (Resilience) - Endpoint cek_role aman walau ekstensi sqlsrv tidak aktif di lokal
        $t0  = microtime(true);
        $res = $this->httpRequest('GET', '/auth/cek_role');
        $ok  = ($res['code'] === 200 && stripos($res['body'], 'CriticalError') === false && stripos($res['body'], 'DatabaseException') === false);
        $this->record(
            'TC-DSH-02',
            'Authentication',
            'Thinker (Resilience)',
            'Ketahanan Endpoint Diagnostik Karyawan terhadap Koneksi Kedua (.130)',
            'GET `/auth/cek_role`',
            'Lingkungan lokal tanpa driver `sqlsrv` atau tanpa jaringan `.130`',
            'HTTP 200 dengan fallback aman (tidak lempar CriticalError sqlsrv)',
            "HTTP {$res['code']}, graceful fallback berjalan",
            $ok,
            $t0
        );

        // TC-DSH-03: Regresi BUG-05 - Payload /home ringan (< 200 KB) & Server-Side DataTables /home/datatable (< 50 KB)
        $t0      = microtime(true);
        $rHome   = $this->httpRequest('GET', '/home');
        $rDt     = $this->httpRequest('GET', '/home/datatable?draw=1&start=0&length=25&order[0][column]=1&order[0][dir]=desc');
        $homeSz  = strlen($rHome['body']);
        $dtSz    = strlen($rDt['body']);
        $dtJson  = json_decode($rDt['body'], true);
        $dtValid = ($rDt['code'] === 200 && is_array($dtJson)
            && (int)($dtJson['draw'] ?? 0) === 1
            && isset($dtJson['recordsTotal'], $dtJson['recordsFiltered'])
            && is_array($dtJson['data'] ?? null)
            && count($dtJson['data']) <= 25);
        $ok03    = ($rHome['code'] === 200 && $homeSz < 204800 && $dtValid && $dtSz < 51200);
        $this->record(
            'TC-DSH-03',
            'Home / Lot History',
            'Thinker (Performance / BUG-05)',
            'Optimasi Payload `/home` (< 200 KB) & Paginasi Server-Side `/home/datatable` (< 50 KB)',
            'GET `/home` & GET `/home/datatable?draw=1&start=0&length=25`',
            'Tabel `production` ukuran penuh',
            'HTML `/home` < 200 KB & JSON `/home/datatable` HTTP 200 valid (<= 25 baris, < 50 KB)',
            sprintf('Home=%d bytes, Datatable=HTTP %d (%d bytes, rows=%d, total=%d)', $homeSz, $rDt['code'], $dtSz, is_array($dtJson['data'] ?? null) ? count($dtJson['data']) : -1, (int)($dtJson['recordsTotal'] ?? -1)),
            $ok03,
            $t0
        );
    }

    private function runDeviceTests($db): void
    {
        // TC-DEV-01: Smoke - Halaman Master Device & JSON List
        $t0   = microtime(true);
        $resP = $this->httpRequest('GET', '/device');
        $resL = $this->httpRequest('GET', '/device/list');
        $json = json_decode($resL['body'], true);
        $ok   = ($resP['code'] === 200 && !$this->hasPhpError($resP['body']) && is_array($json) && count($json) > 0);
        $this->record(
            'TC-DEV-01',
            'Master Device',
            'Smoke Test',
            'Tampil Halaman Master Device & Endpoint JSON List Device',
            'GET `/device` & GET `/device/list`',
            '-',
            'Halaman tampil HTTP 200 & JSON mengembalikan daftar device aktif',
            'HTTP 200, total device terdaftar: ' . (is_array($json) ? count($json) : 0),
            $ok,
            $t0
        );

        // TC-DEV-02: Thinker (State/CRUD) - Siklus Create -> Update -> Delete Master Device
        $t0 = microtime(true);
        $db->table('device')->where('code', 'tst9')->delete();
        $this->httpRequest('POST', '/device', ['device-code' => 'tst9', 'device-name' => 'Test Smoke Device 99']);
        $created = $db->table('device')->where('code', 'tst9')->get()->getRowArray();

        $updatedOk = false;
        $deletedOk = false;
        if ($created) {
            $this->httpRequest('POST', '/device/update', [
                'id'          => $created['id'],
                'device-code' => 'tst9',
                'device-name' => 'Test Smoke Updated 99',
            ]);
            $afterUpd  = $db->table('device')->where('id', $created['id'])->get()->getRowArray();
            $updatedOk = ($afterUpd && $afterUpd['name'] === 'Test Smoke Updated 99');

            $delRes    = $this->httpRequest('DELETE', '/device/' . $created['id']);
            $afterDel  = $db->table('device')->where('id', $created['id'])->get()->getRowArray();
            $deletedOk = ($delRes['code'] === 200 && empty($afterDel));
        }
        $ok = (!empty($created) && $updatedOk && $deletedOk);
        $this->record(
            'TC-DEV-02',
            'Master Device',
            'Thinker (State/CRUD)',
            'Siklus Penuh Tambah, Ubah, dan Hapus Master Device',
            'POST `/device` -> POST `/device/update` -> DELETE `/device/{id}`',
            '`code=tst9`, `name=Test Smoke Device 99`',
            'Data tersimpan, ter-update akurat, lalu terhapus bersih dari tabel `device`',
            sprintf('Created=%s, Updated=%s, Deleted=%s', !empty($created) ? 'OK' : 'ERR', $updatedOk ? 'OK' : 'ERR', $deletedOk ? 'OK' : 'ERR'),
            $ok,
            $t0
        );
    }

    private function runProcessTests(): void
    {
        // TC-PRC-01: Smoke - Halaman Master Process & Filter List Process
        $t0   = microtime(true);
        $resP = $this->httpRequest('GET', '/process');
        $resL = $this->httpRequest('GET', '/process/list?device=sl56&type=production');
        $json = json_decode($resL['body'], true);
        $ok   = ($resP['code'] === 200 && !$this->hasPhpError($resP['body']) && is_array($json) && count($json) > 0);
        $this->record(
            'TC-PRC-01',
            'Master Process',
            'Smoke Test',
            'Tampil Halaman Master Process & Cascading Filter Process JSON',
            'GET `/process` & GET `/process/list?device=sl56&type=production`',
            '`device=sl56`, `type=production`',
            'HTTP 200 & JSON mengembalikan daftar proses produksi SL56',
            'HTTP 200, jumlah proses SL56 production: ' . (is_array($json) ? count($json) : 0),
            $ok,
            $t0
        );

        // TC-PRC-02: Thinker (Boundary/Negative) - Detail Process Valid vs Kode Fiktif/Kosong
        $t0    = microtime(true);
        $resOk = $this->httpRequest('GET', '/process/detail?process_code=sl56-p-ldsm');
        $res404 = $this->httpRequest('GET', '/process/detail?process_code=kode-fiktif-999');
        $resEmp = $this->httpRequest('GET', '/process/detail');
        $jOk   = json_decode($resOk['body'], true);
        $jEmp  = json_decode($resEmp['body'], true);
        $ok    = ($resOk['code'] === 200 && !empty($jOk['process_code'])
            && $res404['code'] === 404
            && is_array($jEmp) && ($jEmp['status'] ?? null) === false);
        $this->record(
            'TC-PRC-02',
            'Master Process',
            'Thinker (Negative)',
            'Validasi Detail Dokumen Process pada Kode Valid, Kosong, dan Fiktif',
            'GET `/process/detail` (valid, kosong, fiktif)',
            '`sl56-p-ldsm`, `""`, `kode-fiktif-999`',
            'Kode valid -> HTTP 200 JSON docno; kosong -> status false; fiktif -> HTTP 404 JSON aman',
            "Valid={$resOk['code']}, Fiktif={$res404['code']}, EmptyStatus=" . json_encode($jEmp['status'] ?? null),
            $ok,
            $t0
        );
    }

    private function runMachineTests($db): void
    {
        // TC-MCH-01: Smoke - Halaman Master Machine & Daftar Mesin per Proses
        $t0   = microtime(true);
        $resP = $this->httpRequest('GET', '/machine');
        $resL = $this->httpRequest('GET', '/machine/list?process=sl56-p-ldsm');
        $json = json_decode($resL['body'], true);
        $ok   = ($resP['code'] === 200 && !$this->hasPhpError($resP['body']) && is_array($json));
        $this->record(
            'TC-MCH-01',
            'Master Machine',
            'Smoke Test',
            'Tampil Halaman Master Machine & Query Mesin per Process',
            'GET `/machine` & GET `/machine/list?process=sl56-p-ldsm`',
            '`process=sl56-p-ldsm`',
            'HTTP 200 & JSON daftar nomor mesin terambil tanpa error',
            'HTTP 200, jumlah mesin LDSM: ' . (is_array($json) ? count($json) : 0),
            $ok,
            $t0
        );

        // TC-MCH-02: Thinker (Boundary & Duplication) - Tambah Mesin, Tolak Duplikat, & Hapus
        $t0 = microtime(true);
        $db->table('machine_list')->where('machine_name', 'MCH-SMOKE-99')->delete();
        $this->httpRequest('POST', '/machine/save', ['process_code' => 'sl56-p-ldsm', 'machine_name' => 'mch-smoke-99']);
        // Coba insert kembar (huruf besar/kecil berbeda)
        $this->httpRequest('POST', '/machine/save', ['process_code' => 'sl56-p-ldsm', 'machine_name' => 'MCH-SMOKE-99']);
        $rows = $db->table('machine_list')->where('process_code', 'sl56-p-ldsm')->where('machine_name', 'MCH-SMOKE-99')->get()->getResultArray();
        $cntAfterDup = count($rows);
        $delOk = false;
        if ($cntAfterDup === 1) {
            $delRes = $this->httpRequest('DELETE', '/machine/' . $rows[0]['id']);
            $delOk  = ($delRes['code'] === 200);
        }
        $ok = ($cntAfterDup === 1 && $delOk);
        $this->record(
            'TC-MCH-02',
            'Master Machine',
            'Thinker (Boundary)',
            'Auto-Uppercase, Pencegahan Mesin Duplikat, dan Hapus Mesin',
            'POST `/machine/save` 2x dengan nama sama -> DELETE `/machine/{id}`',
            '`mch-smoke-99` & `MCH-SMOKE-99`',
            'Nama otomatis huruf kapital, input kedua ditolak (tetap 1 baris), dan hapus berhasil',
            "Jumlah baris tersimpan={$cntAfterDup}, Delete=" . ($delOk ? 'OK' : 'ERR'),
            $ok,
            $t0
        );
    }

    private function runModelDataTests($db): void
    {
        // TC-MDL-01: Smoke - Daftar Model Gabungan Master & Riwayat Transaksi
        $t0   = microtime(true);
        $res  = $this->httpRequest('GET', '/model/list?process=sl56-p-ldsm&type=production');
        $json = json_decode($res['body'], true);
        $ok   = ($res['code'] === 200 && is_array($json));
        $this->record(
            'TC-MDL-01',
            'Master Model',
            'Smoke Test',
            'Ambil Daftar Model & Standar JSON per Process',
            'GET `/model/list?process=sl56-p-ldsm&type=production`',
            '`process=sl56-p-ldsm`',
            'HTTP 200 & JSON array daftar model terurut alfabetis',
            'HTTP 200, total model ditemukan: ' . (is_array($json) ? count($json) : 0),
            $ok,
            $t0
        );

        // TC-MDL-02: Thinker (State/JSON) - Simpan Model, Set Standar Min/Max + Toggle OFF, & Hapus
        $t0 = microtime(true);
        $db->table('model_list')->where('model_name', 'MDL-SMOKE-99')->delete();
        $rSave = $this->httpRequest('POST', '/model/save', [
            'id'           => '',
            'process_code' => 'sl56-p-ldsm',
            'model_name'   => 'MDL-SMOKE-99',
        ]);
        $jSave   = json_decode($rSave['body'], true);
        $modelId = $jSave['id'] ?? null;
        $stdSaved = false;
        $delOk    = false;

        if ($modelId) {
            $stdPayload = json_encode([
                'Point 1 (Θc)' => ['active' => 1, 'min' => -3.0, 'max' => 3.0],
                'Point 5 (Y)'  => ['active' => 0, 'min' => null, 'max' => null],
            ], JSON_UNESCAPED_UNICODE);

            $rStd  = $this->httpRequest('POST', '/model/save-standards', [
                'model_id'       => $modelId,
                'standards_json' => $stdPayload,
            ]);
            $jStd  = json_decode($rStd['body'], true);
            $rowDb = $db->table('model_list')->where('id', $modelId)->get()->getRowArray();
            $parsed = !empty($rowDb['standards_json']) ? json_decode($rowDb['standards_json'], true) : [];
            $stdSaved = (($jStd['status'] ?? '') === 'success' && isset($parsed['Point 5 (Y)']) && (int)$parsed['Point 5 (Y)']['active'] === 0);

            $rDel  = $this->httpRequest('POST', '/model/delete', ['id' => $modelId]);
            $jDel  = json_decode($rDel['body'], true);
            $delOk = (($jDel['status'] ?? '') === 'success');
        }
        $ok = (!empty($modelId) && $stdSaved && $delOk);
        $this->record(
            'TC-MDL-02',
            'Master Model',
            'Thinker (State/JSON)',
            'Simpan Model Baru, Konfigurasi Standar Min/Max & Point OFF, lalu Hapus',
            'POST `/model/save` -> POST `/model/save-standards` -> POST `/model/delete`',
            '`MDL-SMOKE-99` (Point 1: `-3~3`, Point 5: `OFF`)',
            'Model terdaftar, JSON standar & status OFF tersimpan utuh, lalu terhapus bersih',
            sprintf('ModelID=%s, StdJSON=%s, Deleted=%s', $modelId ?: 'ERR', $stdSaved ? 'OK' : 'ERR', $delOk ? 'OK' : 'ERR'),
            $ok,
            $t0
        );
    }

    private function runInputAndAutofillTests(): void
    {
        // TC-INP-01: Smoke - Halaman Input Checksheet Utama
        $t0  = microtime(true);
        $res = $this->httpRequest('GET', '/input');
        $ok  = ($res['code'] === 200 && !$this->hasPhpError($res['body']) && stripos($res['body'], 'device-txt') !== false);
        $this->record(
            'TC-INP-01',
            'Form Input',
            'Smoke Test',
            'Buka Halaman Utama Input Checksheet Operator',
            'GET `/input`',
            '-',
            'HTTP 200 & memuat komponen form header (Device, Process, Machine, Model, Lot, Operator)',
            "HTTP {$res['code']} (" . strlen($res['body']) . ' bytes)',
            $ok,
            $t0
        );

        // TC-INP-02: Smoke & Thinker - Autofill Operator Valid vs EmpID Tidak Terdaftar
        $t0   = microtime(true);
        $rAdm = $this->httpRequest('GET', '/home/ajaxAutofill?empid-txt=admin');
        $rUnk = $this->httpRequest('GET', '/home/ajaxAutofill?empid-txt=998877');
        $jAdm = json_decode($rAdm['body'], true);
        $jUnk = json_decode($rUnk['body'], true);
        $ok   = ($rAdm['code'] === 200 && ($jAdm['found'] ?? false) === true
            && $rUnk['code'] === 200 && ($jUnk['found'] ?? true) === false);
        $this->record(
            'TC-INP-02',
            'Form Input',
            'Thinker (Resilience)',
            'Autofill Identitas Operator (Akun Terdaftar vs EmpID Manual Tidak Ditemukan)',
            'GET `/home/ajaxAutofill?empid-txt=admin` & `empid-txt=998877`',
            '`admin` & `998877`',
            'Akun valid -> `found: true`; ID asing -> tetap HTTP 200 `found: false` agar input manual tidak ter-reset',
            sprintf('AdminFound=%s, UnknownHTTP=%d (found=%s)', ($jAdm['found'] ?? false) ? 'true' : 'false', $rUnk['code'], ($jUnk['found'] ?? true) ? 'true' : 'false'),
            $ok,
            $t0
        );

        // TC-INP-03: Smoke - Render Form Input Dinamis Multi-Tabel / Matriks
        $t0   = microtime(true);
        $res  = $this->httpRequest('GET', '/form-builder/render-input?process=sl56-p-ldsm&doc_type=production');
        $json = json_decode($res['body'], true);
        $html = (string)($json['html'] ?? '');
        $ok   = ($res['code'] === 200 && ($json['status'] ?? '') === 'success'
            && stripos($html, 'par013') !== false && stripos($html, 'Front 1') !== false);
        $this->record(
            'TC-INP-03',
            'Form Input',
            'Smoke Test',
            'Render Form Input Dinamis dari Form Builder (Matriks 2D LDSM)',
            'GET `/form-builder/render-input?process=sl56-p-ldsm&doc_type=production`',
            '`process=sl56-p-ldsm`, `doc_type=production`',
            'JSON `status: success` berisi HTML tabel Quantity & matriks sampel `Front 1..Back 2`',
            'Status=' . ($json['status'] ?? 'ERR') . ', HTML=' . strlen($html) . ' bytes',
            $ok,
            $t0
        );

        // TC-INP-04: Thinker (Boundary) - Note SOP Form Valid vs Proses Tanpa File Note
        $t0   = microtime(true);
        $rVal = $this->httpRequest('GET', '/input/note-form/fl18-p-db2');
        $rMis = $this->httpRequest('GET', '/input/note-form/sl56-p-fiktif99');
        $ok   = ($rVal['code'] === 200 && $rMis['code'] === 200 && !$this->hasPhpError($rMis['body']));
        $this->record(
            'TC-INP-04',
            'Form Input',
            'Thinker (Boundary)',
            'Pemuatan Catatan SOP Standar & Fallback Aman Jika File Note Tidak Ada',
            'GET `/input/note-form/fl18-p-db2` & `/input/note-form/sl56-p-fiktif99`',
            '`fl18-p-db2` & `sl56-p-fiktif99`',
            'Keduanya HTTP 200 tanpa ViewException 500',
            "ValidHTTP={$rVal['code']}, MissingHTTP={$rMis['code']}",
            $ok,
            $t0
        );
    }

    private function runProductionLifecycleTests($db): void
    {
        // TC-PRD-01: Smoke - Halaman Monitoring Production & Server-Side DataTables
        $t0   = microtime(true);
        $resP = $this->httpRequest('GET', '/production');
        $resD = $this->httpRequest('GET', '/production/datatable?draw=1&start=0&length=5');
        $jDt  = json_decode($resD['body'], true);
        $ok   = ($resP['code'] === 200 && !$this->hasPhpError($resP['body'])
            && $resD['code'] === 200 && isset($jDt['recordsTotal'], $jDt['data']));
        $this->record(
            'TC-PRD-01',
            'Operations: Production',
            'Smoke Test',
            'Halaman Data Production & Endpoint Server-Side DataTables',
            'GET `/production` & GET `/production/datatable?draw=1&start=0&length=5`',
            '`start=0, length=5`',
            'HTTP 200 & JSON DataTables valid (`recordsTotal`, `recordsFiltered`, `data`)',
            'HTTP 200, recordsTotal=' . ($jDt['recordsTotal'] ?? 'ERR'),
            $ok,
            $t0
        );

        // TC-PRD-02: Thinker (Security) - Blokir Path Traversal pada Parameter Segment
        $t0  = microtime(true);
        $res = $this->httpRequest('GET', '/production/form?device=../../etc&process=passwd');
        $ok  = ($res['code'] === 404);
        $this->record(
            'TC-PRD-02',
            'Operations: Production',
            'Thinker (Security)',
            'Pencegahan Serangan Path Traversal pada Loader View Production',
            'GET `/production/form?device=../../etc&process=passwd`',
            '`device=../../etc`, `process=passwd`',
            'Diblokir oleh `safeSegment()` dengan HTTP 404 PageNotFoundException',
            "HTTP {$res['code']}",
            $ok,
            $t0
        );

        // TC-PRD-03: Smoke & Thinker (State/Flow) - Alur Penuh Process Start -> Modal 4 Kolom -> Operator Finish -> Delete
        $t0 = microtime(true);
        $db->table('production')->where('lotno', 'SMOKE-TEST-LOT-999')->delete();

        // Step A: Submit Process Start (4 sampel LDSM)
        $this->httpRequest('POST', '/production', [
            'cnt-proses'  => '4',
            'date'        => date('Y-m-d'),
            'device-txt'  => 'sl56',
            'process-txt' => 'sl56-p-ldsm',
            'model-txt'   => 'GH0382AA2G',
            'lotno-txt'   => 'SMOKE-TEST-LOT-999',
            'machno-txt'  => 'LDSM 1',
            'revisi-txt'  => '8',
            'empid-txt'   => '001122',
            'name-txt'    => 'OP START TEST',
            'shift-txt'   => 'A',
            'group-txt'   => '1S1GW1',
            'par013'      => '100',
            'par014'      => '100',
            'par017a'     => '0.5',
            'par017b'     => '0.5',
            'par017c'     => '0.5',
            'par017d'     => '0.5',
            'par035a'     => 'OK',
            'par036a'     => 'OK',
            'par002'      => 'SMOKE',
        ]);

        $startRows = $db->table('production')->where('lotno', 'SMOKE-TEST-LOT-999')->orderBy('id', 'ASC')->get()->getResultArray();
        $numProd   = $startRows[0]['number'] ?? null;

        $modalStartOk  = false;
        $editPageOk    = false;
        $modalFinishOk = false;
        $deleteOk      = false;

        if ($numProd && count($startRows) === 4) {
            // Cek Modal Detail di Production Control sebelum Finish
            $rModal1      = $this->httpRequest('GET', '/productions/history/' . $numProd);
            $modalStartOk = ($rModal1['code'] === 200
                && strpos($rModal1['body'], '>Operator Start<') !== false
                && strpos($rModal1['body'], '>Operator Finish<') !== false
                && strpos($rModal1['body'], '>001122<') !== false);

            // Cek Halaman Edit & Form Edit
            $rEdit      = $this->httpRequest('GET', '/production/edit/' . $numProd);
            $rEditForm  = $this->httpRequest('GET', '/production/edit/form?number=' . $numProd);
            $editPageOk = ($rEdit['code'] === 200 && $rEditForm['code'] === 200);

            // Step B: Update / Selesaikan Lot dengan Operator Finish Berbeda Shift
            $this->httpRequest('POST', '/production/update', [
                'number-edit' => (string)$numProd,
                'cnt-proses'  => '4',
                'device-txt'  => 'sl56',
                'process-txt' => 'sl56-p-ldsm',
                'model-txt'   => 'GH0382AA2G',
                'lotno-txt'   => 'SMOKE-TEST-LOT-999',
                'machno-txt'  => 'LDSM 1',
                'revisi-txt'  => '8',
                'empid-txt'   => '001122',
                'name-txt'    => 'OP START TEST',
                'shift-txt'   => 'A',
                'group-txt'   => '1S1GW1',
                'empid2-txt'  => '003344',
                'name2-txt'   => 'OP FINISH TEST',
                'shift2-txt'  => 'B',
                'group2-txt'  => '2S2GW2',
                'par013'      => '100',
                'par014'      => '100',
                'par017a'     => '0.5',
                'par035a'     => 'OK',
                'par036a'     => 'OK',
                'par002'      => 'SMOKE',
            ]);

            // Cek Modal Detail di Production Control setelah Finish (harus tampil Op Start & Op Finish terpisah!)
            $rModal2       = $this->httpRequest('GET', '/productions/history/' . $numProd);
            $modalFinishOk = ($rModal2['code'] === 200
                && strpos($rModal2['body'], '>001122<') !== false
                && strpos($rModal2['body'], '>A / 1S1GW1<') !== false
                && strpos($rModal2['body'], '>003344<') !== false
                && strpos($rModal2['body'], '>B / 2S2GW2<') !== false);

            // Step C: Cek tampilan di Halaman History (HANYA boleh tampil Op Start 001122, TIDAK boleh double 001122 / 003344!)
            $rHistView = $this->httpRequest('GET', '/history/data?typeProcess=production&device=sl56&process=sl56-p-ldsm&revisi=8&lotno=SMOKE-TEST-LOT-999&dateStart=2020-01-01&dateEnd=2030-12-31');
            $histSingleOpOk = ($rHistView['code'] === 200
                && strpos($rHistView['body'], '>001122<') !== false
                && strpos($rHistView['body'], '001122 / 003344') === false
                && strpos($rHistView['body'], 'Operator Finish') === false);

            // Hapus via endpoint
            $rDel     = $this->httpRequest('DELETE', '/production/' . $numProd);
            $deleteOk = ($rDel['code'] === 200 && trim($rDel['body']) === 'berhasil' && $histSingleOpOk);
        }

        $ok = ($numProd !== null && $modalStartOk && $editPageOk && $modalFinishOk && $deleteOk);
        $this->record(
            'TC-PRD-03',
            'Operations: Production',
            'Thinker (End-to-End Flow)',
            'Siklus Penuh Production (Start -> Modal 4 Kolom -> Finish Cross-Shift -> Verifikasi History Tunggal -> Delete)',
            'POST `/production` -> GET `/productions/history/{n}` -> POST `/production/update` -> GET `/history/data` -> DELETE',
            'Op1=`001122 (A/1S1GW1)`, Op2=`003344 (B/2S2GW2)`',
            'Modal Production menampilkan 4 kolom (Op Start, Shift, Op Finish, Shift), sedangkan Page History hanya menampilkan Op Start saja',
            sprintf('Rows=%d, ModalStart=%s, Edit=%s, ModalFinish=%s, HistSingle&Del=%s', count($startRows), $modalStartOk ? 'OK' : 'ERR', $editPageOk ? 'OK' : 'ERR', $modalFinishOk ? 'OK' : 'ERR', $deleteOk ? 'OK' : 'ERR'),
            $ok,
            $t0
        );
    }

    private function runStartupLifecycleTests($db): void
    {
        // TC-STR-01: Smoke & Thinker (End-to-End) - Halaman Startup, Create (No #1364 deleted_at error), Detail, Unlock Edit, Delete
        $t0   = microtime(true);
        $resP = $this->httpRequest('GET', '/startup');

        $db->table('startup')->where('lotno', 'SMOKE-TEST-LOT-999')->delete();
        $rPost = $this->httpRequest('POST', '/startup/create', [
            'cnt-proses'  => '1',
            'date'        => date('Y-m-d'),
            'device-txt'  => 'sl56',
            'process-txt' => 'sl56-s-db2',
            'model-txt'   => 'GH0382AA2G',
            'lotno-txt'   => 'SMOKE-TEST-LOT-999',
            'machno-txt'  => 'SLD 2-1',
            'revisi-txt'  => '0',
            'empid-txt'   => 'admin',
            'name-txt'    => 'admin',
            'shift-txt'   => 'A',
            'group-txt'   => 'ADMIN',
            'par001'      => '✔',
            'par025'      => '✔',
        ]);

        $stRow = $db->table('startup')->where('lotno', 'SMOKE-TEST-LOT-999')->orderBy('id', 'DESC')->get()->getRowArray();
        $numSt = $stRow['number'] ?? null;

        $histOk      = false;
        $editRejectOk = false;
        $delOk       = false;
        if ($numSt) {
            $rHist        = $this->httpRequest('GET', '/startup/history/' . $numSt);
            $histOk       = ($rHist['code'] === 200 && !$this->hasPhpError($rHist['body']));
            $rEditPage    = $this->httpRequest('GET', '/startup/edit/' . $numSt);
            $rEditForm    = $this->httpRequest('GET', '/startup/edit/form?number=' . $numSt);
            $rReqReject   = $this->httpRequest('POST', '/startup/request-reject/' . $numSt, ['reason' => 'Uji coba koreksi data startup']);
            $jReqReject   = json_decode($rReqReject['body'], true);
            $editRejectOk = ($rEditPage['code'] === 200 && $rEditForm['code'] === 200 && ($jReqReject['status'] ?? '') === 'success');
            $rDel         = $this->httpRequest('DELETE', '/startup/' . $numSt);
            $delOk        = ($rDel['code'] === 200 && trim($rDel['body']) === 'berhasil');
        }

        $ok = ($resP['code'] === 200 && !$this->hasPhpError($rPost['body']) && $numSt !== null && $histOk && $editRejectOk && $delOk);
        $this->record(
            'TC-STR-01',
            'Operations: Startup',
            'Thinker (End-to-End Flow)',
            'Halaman Startup, Submit Checksheet (Bebas Error #1364 deleted_at), Detail Modal, Edit Form, Request Reject, & Delete',
            'GET `/startup` -> POST `/startup/create` -> GET `/startup/history/{n}` -> GET `edit` -> POST `request-reject` -> DELETE',
            '`process=sl56-s-db2`, `lotno=SMOKE-TEST-LOT-999`',
            'Submit sukses tersimpan ke tabel `startup`, detail vertikal & form edit tampil, pengajuan reject & hapus berhasil',
            sprintf('Page=%d, SavedNum=%s, Detail=%s, Edit&ReqReject=%s, Del=%s', $resP['code'], $numSt ?: 'ERR', $histOk ? 'OK' : 'ERR', $editRejectOk ? 'OK' : 'ERR', $delOk ? 'OK' : 'ERR'),
            $ok,
            $t0
        );
    }

    private function runForegoingLifecycleTests($db): void
    {
        // TC-FRG-01: Smoke & Thinker (End-to-End) - Halaman Foregoing, Create Matriks, Detail, Edit Form, Delete
        $t0   = microtime(true);
        $resP = $this->httpRequest('GET', '/foregoing');

        $db->table('foregoing')->where('lotno', 'SMOKE-TEST-LOT-999')->delete();
        $rPost = $this->httpRequest('POST', '/foregoing/create', [
            'cnt-proses'  => '4',
            'date'        => date('Y-m-d'),
            'device-txt'  => 'fl18',
            'process-txt' => 'fl18-f-fdb1',
            'model-txt'   => 'GH15130D8C',
            'lotno-txt'   => 'SMOKE-TEST-LOT-999',
            'machno-txt'  => 'FDB 1-1',
            'revisi-txt'  => '0',
            'empid-txt'   => 'admin',
            'name-txt'    => 'admin',
            'shift-txt'   => 'A',
            'group-txt'   => 'ADMIN',
            'par001a'     => '0.01',
            'par001b'     => '0.02',
            'par001c'     => '0.01',
            'par001d'     => '0.00',
        ]);

        $fgRows = $db->table('foregoing')->where('lotno', 'SMOKE-TEST-LOT-999')->get()->getResultArray();
        $numFg  = $fgRows[0]['number'] ?? null;

        $histOk = false;
        $editOk = false;
        $delOk  = false;
        if ($numFg) {
            $rHist      = $this->httpRequest('GET', '/foregoing/history/' . $numFg);
            $histOk     = ($rHist['code'] === 200 && !$this->hasPhpError($rHist['body']));
            $rEditPage  = $this->httpRequest('GET', '/foregoing/edit/' . $numFg);
            $rEditForm  = $this->httpRequest('GET', '/foregoing/edit/form?number=' . $numFg);
            $rRejectNeg = $this->httpRequest('POST', '/foregoing/request-reject/' . $numFg, ['reason' => '']);
            $editOk     = ($rEditPage['code'] === 200 && $rEditForm['code'] === 200 && $rRejectNeg['code'] === 400);
            $rDel       = $this->httpRequest('DELETE', '/foregoing/' . $numFg);
            $delOk      = ($rDel['code'] === 200 && trim($rDel['body']) === 'berhasil');
        }

        $ok = ($resP['code'] === 200 && !$this->hasPhpError($rPost['body']) && count($fgRows) === 4 && $histOk && $editOk && $delOk);
        $this->record(
            'TC-FRG-01',
            'Operations: Foregoing',
            'Thinker (End-to-End Flow)',
            'Halaman Foregoing, Submit 4 Baris Matriks, Detail Modal, Form Edit, Validasi Reject Kosong, & Delete',
            'GET `/foregoing` -> POST `/foregoing/create` -> GET `/foregoing/history/{n}` -> GET `edit` -> DELETE',
            '`process=fl18-f-fdb1`, 4 baris matriks (`cnt-proses=4`)',
            '4 baris matriks tersimpan ke `foregoing`, tabel detail & form edit tampil rapi, alasan reject kosong ditolak 400, & hapus berhasil',
            sprintf('Page=%d, SavedRows=%d, Detail=%s, Edit&Val=%s, Del=%s', $resP['code'], count($fgRows), $histOk ? 'OK' : 'ERR', $editOk ? 'OK' : 'ERR', $delOk ? 'OK' : 'ERR'),
            $ok,
            $t0
        );
    }

    private function runHistoryAndExportTests(): void
    {
        // TC-HIS-01: Smoke - Halaman History & Endpoint Daftar Revisi
        $t0   = microtime(true);
        $resP = $this->httpRequest('GET', '/history');
        $resR = $this->httpRequest('GET', '/history/revisions?process=sl56-p-ldsm&typeProcess=production');
        $jRev = json_decode($resR['body'], true);
        $ok   = ($resP['code'] === 200 && !$this->hasPhpError($resP['body'])
            && $resR['code'] === 200 && is_array($jRev));
        $this->record(
            'TC-HIS-01',
            'History & Report',
            'Smoke Test',
            'Buka Halaman History & Ambil Daftar Revisi Dokumen per Process',
            'GET `/history` & GET `/history/revisions?process=sl56-p-ldsm&typeProcess=production`',
            '`process=sl56-p-ldsm`',
            'Halaman History tampil HTTP 200 (bebas TypeError `#type-process`) & JSON daftar revisi tersedia',
            'HTTP 200, jumlah opsi revisi: ' . (is_array($jRev['revisions'] ?? $jRev) ? count($jRev['revisions'] ?? $jRev) : 0),
            $ok,
            $t0
        );

        // TC-HIS-02: Thinker (Grid Alignment) - Kesejajaran Kolom Tabel History Dinamis (Production Matriks & Startup)
        $t0    = microtime(true);
        $rProd = $this->httpRequest('GET', '/history/data?typeProcess=production&device=sl56&process=sl56-p-ldsm&dateStart=2026-11-01&dateEnd=2026-11-30');
        $rStr  = $this->httpRequest('GET', '/history/data?typeProcess=startup&device=sl56&process=sl56-s-db2&dateStart=2026-11-01&dateEnd=2026-11-30');
        $ok    = ($rProd['code'] === 200 && strpos($rProd['body'], 'id="table1"') !== false && !$this->hasPhpError($rProd['body'])
            && $rStr['code'] === 200 && strpos($rStr['body'], 'id="table1"') !== false && !$this->hasPhpError($rStr['body']));
        $this->record(
            'TC-HIS-02',
            'History & Report',
            'Thinker (Layout/Grid)',
            'Render Tabel History Dinamis `#table1` untuk Production Matriks & Startup Vertikal',
            'GET `/history/data` (`sl56-p-ldsm` & `sl56-s-db2`)',
            'Rentang `2026-11-01` s/d `2026-11-30`',
            'Keduanya merender `<table id="table1">` sejajar tanpa pergeseran kolom atau PHP Warning',
            "ProdBytes=" . strlen($rProd['body']) . ", StartupBytes=" . strlen($rStr['body']),
            $ok,
            $t0
        );

        // TC-HIS-03: Smoke Binary Check - Export Excel (.xlsx)
        $t0     = microtime(true);
        $rExcel = $this->httpRequest('GET', '/history/exportExcel?typeProcess=production&device=sl56&process=sl56-p-ldsm&dateStart=2026-11-01&dateEnd=2026-11-30');
        // File XLSX adalah arsip ZIP yang selalu diawali magic bytes "PK\x03\x04"
        $isXlsx = ($rExcel['code'] === 200 && strlen($rExcel['body']) > 3000 && substr($rExcel['body'], 0, 2) === 'PK');
        $this->record(
            'TC-HIS-03',
            'History & Report',
            'Smoke Test',
            'Export Tabel History ke File Microsoft Excel (`.xlsx`)',
            'GET `/history/exportExcel?typeProcess=production&device=sl56&process=sl56-p-ldsm...`',
            '`sl56-p-ldsm`',
            'HTTP 200 & menghasilkan binary file `.xlsx` valid (ZIP signature `PK`, ukuran > 3 KB)',
            "HTTP {$rExcel['code']}, Size=" . strlen($rExcel['body']) . ' bytes, Magic=' . ($isXlsx ? 'PK (Valid XLSX)' : 'INVALID'),
            $isXlsx,
            $t0
        );

        // TC-HIS-04: Smoke Binary Check - Export PDF (.pdf)
        $t0   = microtime(true);
        $rPdf = $this->httpRequest('GET', '/history/exportPDF?typeProcess=production&device=sl56&process=sl56-p-ldsm&dateStart=2026-11-01&dateEnd=2026-11-30');
        $isPdf = ($rPdf['code'] === 200 && strlen($rPdf['body']) > 1000 && substr($rPdf['body'], 0, 4) === '%PDF');
        $this->record(
            'TC-HIS-04',
            'History & Report',
            'Smoke Test',
            'Export Tabel History ke Dokumen Cetak PDF Landscape (`.pdf`)',
            'GET `/history/exportPDF?typeProcess=production&device=sl56&process=sl56-p-ldsm...`',
            '`sl56-p-ldsm`',
            'HTTP 200 & menghasilkan binary dokumen PDF valid (header `%PDF-`)',
            "HTTP {$rPdf['code']}, Size=" . strlen($rPdf['body']) . ' bytes, Header=' . ($isPdf ? '%PDF (Valid PDF)' : 'INVALID'),
            $isPdf,
            $t0
        );

        // TC-HIS-05: Regresi BUG-04 - Proteksi Path Traversal & HTTP 404 Bersih pada History::dataForegoing()
        $t0      = microtime(true);
        $rTrav   = $this->httpRequest('GET', '/foregoing/data?device=../../&process=login');
        $rMiss   = $this->httpRequest('GET', '/foregoing/data?device=sl56&process=tidakada');
        $rValid  = $this->httpRequest('GET', '/foregoing/data?device=sl38&process=sl38-f-fcs&dateStart=2026-12-01&dateEnd=2026-12-15');
        $ok05    = ($rTrav['code'] === 404 && $rMiss['code'] === 404 && $rValid['code'] === 200 && !$this->hasPhpError($rValid['body']));
        $this->record(
            'TC-HIS-05',
            'History & Report',
            'Thinker (Security / BUG-04)',
            'Sanitasi Path Traversal & Penanganan View Hilang pada `GET /foregoing/data`',
            'GET `/foregoing/data` dengan `device=../../&process=login`, proses fiktif, dan proses valid',
            '`../../`, `tidakada`, dan `sl38-f-fcs`',
            'Path traversal & proses tidak ada -> HTTP 404 bersih (bukan 500); proses valid -> HTTP 200',
            "Traversal={$rTrav['code']}, Missing={$rMiss['code']}, Valid={$rValid['code']}",
            $ok05,
            $t0
        );
    }

    private function runApprovalTests(): void
    {
        // TC-APP-01: Smoke - Approval Harian / Startup
        $t0   = microtime(true);
        $rApp = $this->httpRequest('GET', '/approve');
        $ok   = ($rApp['code'] === 200 && !$this->hasPhpError($rApp['body']));
        $this->record(
            'TC-APP-01',
            'Approval System',
            'Smoke Test',
            'Buka Halaman Approval Harian / Startup',
            'GET `/approve`',
            'Session `admin`',
            'HTTP 200 & halaman Approval Harian tampil tanpa error',
            "HTTP {$rApp['code']} (" . strlen($rApp['body']) . ' bytes)',
            $ok,
            $t0
        );

        // TC-APP-02: Smoke & Thinker - Pusat Approval Mingguan, Daftar Mesin per Batch, & Sync Batch Production
        $t0      = microtime(true);
        $wModel  = new \App\Models\WeeklyApprovalModel();
        $wRow    = $wModel->orderBy('id', 'DESC')->first();
        $wId     = $wRow['id'] ?? 1;
        $rWeek   = $this->httpRequest('GET', '/approval/weekly');
        $rMachOk = $this->httpRequest('GET', '/approval/getWeeklyMachines?weekly_id=' . $wId);
        $rMachNg = $this->httpRequest('GET', '/approval/getWeeklyMachines');
        $rSync   = $this->httpRequest('GET', '/approval/sync_production', [], false);
        $ok      = ($rWeek['code'] === 200 && !$this->hasPhpError($rWeek['body'])
            && $rMachOk['code'] === 200
            && $rMachNg['code'] === 400
            && in_array($rSync['code'], [200, 302, 303], true));
        $this->record(
            'TC-APP-02',
            'Approval System',
            'Smoke & Thinker',
            'Pusat Approval Mingguan, Daftar Mesin Batch (`weekly_id` Valid vs Kosong), & Sync Production',
            'GET `/approval/weekly`, `/approval/getWeeklyMachines?weekly_id={id}`, `/approval/sync_production`',
            "`weekly_id={$wId}` & kosong",
            'Pusat Approval HTTP 200, mesin mingguan HTTP 200 JSON, tanpa `weekly_id` ditolak HTTP 400, & sync berjalan',
            "Weekly={$rWeek['code']}, MachOK={$rMachOk['code']}, MachEmpty={$rMachNg['code']}, Sync={$rSync['code']}",
            $ok,
            $t0
        );
    }

    private function runFormBuilderAndHardcodeTests($db): void
    {
        // TC-FMB-01: Smoke - Halaman Form Builder, Cascading Process, & Dokumentasi Publik
        $t0    = microtime(true);
        $rFb   = $this->httpRequest('GET', '/form-builder');
        $rPrc  = $this->httpRequest('GET', '/form-builder/get-processes?device=sl56');
        $rDoc1 = $this->httpRequest('GET', '/documentation', [], false);
        $rDoc2 = $this->httpRequest('GET', '/docs', [], false);
        $rDoc3 = $this->httpRequest('GET', '/form-builder/blueprint-studio', [], false);
        $jPrc  = json_decode($rPrc['body'], true);
        $docOk = ($rDoc1['code'] === 200 && $rDoc2['code'] === 200 && $rDoc3['code'] === 200
            && stripos($rDoc1['body'], 'Dokumentasi Resmi Sistem') !== false
            && stripos($rDoc1['body'], 'playground') === false
            && stripos($rDoc1['body'], 'INTERNAL / PRIVATE') === false);
        $ok    = ($rFb['code'] === 200 && stripos($rFb['body'], 'btnOpenExportHardcode') !== false
            && stripos($rFb['body'], 'Dokumentasi Sistem') !== false
            && $rPrc['code'] === 200 && is_array($jPrc) && $docOk);
        $this->record(
            'TC-FMB-01',
            'Form Builder',
            'Smoke Test',
            'Buka Halaman Form Builder Visual, Tombol Export Hard Code, & Dokumentasi Resmi Publik',
            'GET `/form-builder`, `/form-builder/get-processes?device=sl56`, & GET publik `/documentation`, `/docs`, `/form-builder/blueprint-studio` tanpa cookie',
            '`device=sl56` + akses publik dokumentasi',
            'HTTP 200, UI Form Builder & Dokumentasi Resmi terbuka untuk semua pengguna tanpa label private/playground',
            'HTTP 200, tombol Hardcode & Dokumentasi aktif, DocsPublic=' . ($docOk ? 'OK' : 'ERR') . ', proses SL56: ' . (is_array($jPrc) ? count($jPrc) : 0),
            $ok,
            $t0
        );

        // TC-FMB-02: Smoke - Load Visual Builder & Export CSV Parameter
        $t0    = microtime(true);
        $rLoad = $this->httpRequest('POST', '/form-builder/load', [
            'process'  => 'sl56-p-ldsm',
            'doc_type' => 'production',
        ]);
        $jLoad = json_decode($rLoad['body'], true);
        $revId = $jLoad['revision']['id'] ?? null;
        $csvOk = false;
        if ($revId) {
            $rCsv  = $this->httpRequest('GET', '/form-builder/export-csv?revision_id=' . $revId);
            $csvOk = ($rCsv['code'] === 200 && stripos($rCsv['body'], 'nama_parameter') !== false);
        }
        $ok = (($jLoad['status'] ?? '') === 'success' && !empty($jLoad['html']) && $csvOk);
        $this->record(
            'TC-FMB-02',
            'Form Builder',
            'Smoke Test',
            'Muat Tabel Visual Builder & Download CSV Struktur Parameter',
            'POST `/form-builder/load` -> GET `/form-builder/export-csv?revision_id={id}`',
            '`sl56-p-ldsm` (Rev ID: ' . ($revId ?: '-') . ')',
            'Visual Builder ter-render & file CSV terunduh lengkap dengan header parameter',
            sprintf('Load=%s, RevID=%s, CSV=%s', $jLoad['status'] ?? 'ERR', $revId ?: '-', $csvOk ? 'OK' : 'ERR'),
            $ok,
            $t0
        );

        // TC-FMB-03: Smoke & Thinker (Compiler Lint) - Export/Salin & Download Hard Code PHP (Tanpa Mengubah File Project)
        $t0 = microtime(true);
        $revRow = $db->table('form_revisions')->where('process_code', 'sl56-p-ldsm')->orderBy('id', 'DESC')->get()->getRowArray();
        $targetRevId = $revRow['id'] ?? $revId;

        $rHcJson = $this->httpRequest('GET', '/form-builder/export-hardcode?revision_id=' . $targetRevId);
        $jHc     = json_decode($rHcJson['body'], true);
        $rDlIn   = $this->httpRequest('GET', '/form-builder/export-hardcode?revision_id=' . $targetRevId . '&download=input');
        $rDlHi   = $this->httpRequest('GET', '/form-builder/export-hardcode?revision_id=' . $targetRevId . '&download=history');

        // Uji php -l pada kode PHP hasil generate di file sementara writable/logs
        $tmpIn = WRITEPATH . 'logs' . DIRECTORY_SEPARATOR . 'tmp_hc_in.php';
        $tmpHi = WRITEPATH . 'logs' . DIRECTORY_SEPARATOR . 'tmp_hc_hi.php';
        file_put_contents($tmpIn, (string)($jHc['input_code'] ?? ''));
        file_put_contents($tmpHi, (string)($jHc['history_code'] ?? ''));

        $phpBin = escapeshellarg(PHP_BINARY);
        exec($phpBin . ' -l ' . escapeshellarg($tmpIn) . ' 2>&1', $o1, $rcIn);
        exec($phpBin . ' -l ' . escapeshellarg($tmpHi) . ' 2>&1', $o2, $rcHi);
        @unlink($tmpIn);
        @unlink($tmpHi);

        $ok = (($jHc['status'] ?? '') === 'success'
            && !empty($jHc['input_code']) && !empty($jHc['history_code'])
            && $rDlIn['code'] === 200 && $rDlHi['code'] === 200
            && $rcIn === 0 && $rcHi === 0);
        $this->record(
            'TC-FMB-03',
            'Form Builder',
            'Thinker (Code Compiler)',
            'Generate, Salin JSON, Download `.php` Hard Code Input & History + Validasi Sintaks `php -l`',
            'GET `/form-builder/export-hardcode` (JSON, `download=input`, `download=history`) + `php -l`',
            '`revision_id=' . $targetRevId . '` (`sl56-p-ldsm`)',
            'JSON & file `.php` terunduh murni read-only (tanpa mengubah folder project) & lolos `php -l` 0 error',
            sprintf('JSON=%s, DlIn=%d, DlHist=%d, LintIn=%d, LintHist=%d', $jHc['status'] ?? 'ERR', $rDlIn['code'], $rDlHi['code'], $rcIn, $rcHi),
            $ok,
            $t0
        );

        // TC-FMB-04: Thinker (Negative) - Export Hardcode dengan revision_id kosong / tidak valid
        $t0   = microtime(true);
        $r400 = $this->httpRequest('GET', '/form-builder/export-hardcode');
        $r404 = $this->httpRequest('GET', '/form-builder/export-hardcode?revision_id=9999999');
        $ok   = ($r400['code'] === 400 && $r404['code'] === 404);
        $this->record(
            'TC-FMB-04',
            'Form Builder',
            'Thinker (Negative)',
            'Penanganan Error Export Hard Code Tanpa Parameter atau Revisi Fiktif',
            'GET `/form-builder/export-hardcode` & `?revision_id=9999999`',
            '`revision_id=""` & `9999999`',
            'Mengembalikan HTTP 400 Bad Request & HTTP 404 Not Found dalam format JSON rapi',
            "EmptyHTTP={$r400['code']}, MissingHTTP={$r404['code']}",
            $ok,
            $t0
        );

        // TC-FMB-05: Smoke - Live Preview Interaktif (Form Input & Simulasi Tabel History)
        $t0    = microtime(true);
        $rPrev = $this->httpRequest('GET', '/form-builder/preview?revision_id=' . $targetRevId);
        $jPrev = json_decode($rPrev['body'], true);
        $inH   = (string)($jPrev['input_html'] ?? '');
        $hiH   = (string)($jPrev['history_html'] ?? '');
        $ok    = ($rPrev['code'] === 200 && ($jPrev['status'] ?? '') === 'success'
            && stripos($inH, 'sl56-p-ldsm_preview') !== false
            && stripos($hiH, 'PRODUCTION PROCESS CONTROL SHEET') !== false
            && !$this->hasPhpError($inH) && !$this->hasPhpError($hiH));
        $this->record(
            'TC-FMB-05',
            'Form Builder',
            'Smoke Test',
            'Live Preview Modal 2 Tab (Simulasi Form Input Operator & Tabel History Data Contoh)',
            'GET `/form-builder/preview?revision_id=' . $targetRevId . '`',
            '`sl56-p-ldsm` (Rev ID: `' . $targetRevId . '`)',
            'JSON `status: success` merender HTML Input interaktif & Tabel History selaras tanpa PHP error',
            sprintf('Status=%s, InputHTML=%dB, HistHTML=%dB', $jPrev['status'] ?? 'ERR', strlen($inH), strlen($hiH)),
            $ok,
            $t0
        );

        // Siapkan revisi sandbox terisolasi tst9-p-fbtest & tst9-s-fbstartup untuk menguji mutasi Form Builder secara aman
        $oldSandboxRevs = $db->table('form_revisions')->whereIn('process_code', ['tst9-p-fbtest', 'tst9-s-fbstartup'])->get()->getResultArray();
        if (!empty($oldSandboxRevs)) {
            $oldIds = array_column($oldSandboxRevs, 'id');
            $db->table('form_parameters')->whereIn('revision_id', $oldIds)->delete();
            $db->table('form_revisions')->whereIn('id', $oldIds)->delete();
        }

        // TC-FMB-06: Thinker (Boundary & Protection) - Auto Slot Aman (Skip par001/par008/par009), Guard Duplikat, & is_required
        $t0 = microtime(true);
        $db->table('form_revisions')->insert([
            'process_code'  => 'tst9-p-fbtest',
            'revisi'        => '0',
            'kategori_form' => 'production',
            'layout_mode'   => 'matrix_grid',
            'catatan_sop'   => 'SOP Uji Otomatis Revisi 0',
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
        $sbRev0Id = (int)$db->insertID();

        // Simpan Param Alpha (auto kolom_db -> harus par002 karena par001 terproteksi di production, is_required=1)
        $rSaveA = $this->httpRequest('POST', '/form-builder/save-tree', [
            'revision_id' => $sbRev0Id,
            'tree_json'   => json_encode([
                'nama_parameter' => 'Param Alpha',
                'jenis_elemen'   => 'input',
                'tipe_input'     => 'number',
                'is_required'    => 1,
                'urutan'         => 1,
                'children'       => [],
            ]),
        ]);
        // Simpan Param Beta (auto kolom_db -> harus par003)
        $rSaveB = $this->httpRequest('POST', '/form-builder/save-tree', [
            'revision_id' => $sbRev0Id,
            'tree_json'   => json_encode([
                'nama_parameter' => 'Param Beta',
                'jenis_elemen'   => 'input',
                'tipe_input'     => 'dropdown_ok_ng',
                'is_required'    => 0,
                'urutan'         => 2,
                'children'       => [],
            ]),
        ]);
        // Coba paksa pakai kolom sistem Time IN (par008) -> harus ditolak!
        $rResv = $this->httpRequest('POST', '/form-builder/save-tree', [
            'revision_id' => $sbRev0Id,
            'tree_json'   => json_encode([
                'nama_parameter' => 'Param Ilegal Time IN',
                'kolom_db'       => 'par008',
                'jenis_elemen'   => 'input',
                'tipe_input'     => 'text',
                'urutan'         => 3,
                'children'       => [],
            ]),
        ]);
        // Coba paksa duplikat par002 -> harus ditolak!
        $rDup = $this->httpRequest('POST', '/form-builder/save-tree', [
            'revision_id' => $sbRev0Id,
            'tree_json'   => json_encode([
                'nama_parameter' => 'Param Kembar par002',
                'kolom_db'       => 'par002',
                'jenis_elemen'   => 'input',
                'tipe_input'     => 'number',
                'urutan'         => 4,
                'children'       => [],
            ]),
        ]);

        $jSaveA = json_decode($rSaveA['body'], true);
        $jSaveB = json_decode($rSaveB['body'], true);
        $jResv  = json_decode($rResv['body'], true);
        $jDup   = json_decode($rDup['body'], true);

        $sbParams = $db->table('form_parameters')->where('revision_id', $sbRev0Id)->orderBy('urutan', 'ASC')->get()->getResultArray();
        $colA     = $sbParams[0]['kolom_db'] ?? '';
        $reqA     = (int)($sbParams[0]['is_required'] ?? 0);
        $colB     = $sbParams[1]['kolom_db'] ?? '';

        $rSbPrev  = $this->httpRequest('GET', '/form-builder/preview?revision_id=' . $sbRev0Id);
        $jSbPrev  = json_decode($rSbPrev['body'], true);
        $hasReqAttr = stripos((string)($jSbPrev['input_html'] ?? ''), 'data-is-required="1"') !== false;

        $ok = (($jSaveA['status'] ?? '') === 'success' && ($jSaveB['status'] ?? '') === 'success'
            && $colA === 'par002' && $reqA === 1 && $colB === 'par003'
            && ($jResv['status'] ?? '') === 'error' && ($jDup['status'] ?? '') === 'error'
            && count($sbParams) === 2 && $hasReqAttr);
        $this->record(
            'TC-FMB-06',
            'Form Builder',
            'Thinker (Protection)',
            'Auto-Slot Aman (`par002`, Skip `par001`/`par008`), Blokir Duplikat `kolom_db`, & Flag `is_required`',
            'POST `/form-builder/save-tree` (Auto, `par008`, Duplikat `par002`) + Cek HTML `required`',
            '`tst9-p-fbtest` (`Param Alpha`, `par008`, duplikat `par002`)',
            'Slot otomatis `par002` & `par003`, `par008` & duplikat `par002` ditolak, serta atribut `required` aktif',
            sprintf('ColA=%s(req=%d), ColB=%s, BlockPar008=%s, BlockDup=%s', $colA, $reqA, $colB, $jResv['status'] ?? '?', $jDup['status'] ?? '?'),
            $ok,
            $t0
        );

        // TC-FMB-07: Smoke & Boundary - Geser Urutan Parameter dengan Tombol Panah (param-move)
        $t0      = microtime(true);
        $idBeta  = (int)($sbParams[1]['id'] ?? 0);
        $rMoveOk = $this->httpRequest('POST', '/form-builder/param-move', ['id' => $idBeta, 'direction' => 'prev']);
        $rMoveEdge = $this->httpRequest('POST', '/form-builder/param-move', ['id' => $idBeta, 'direction' => 'prev']);
        $jMoveOk   = json_decode($rMoveOk['body'], true);
        $jMoveEdge = json_decode($rMoveEdge['body'], true);

        $afterMove = $db->table('form_parameters')->where('revision_id', $sbRev0Id)->orderBy('urutan', 'ASC')->get()->getResultArray();
        $firstAfter = $afterMove[0]['nama_parameter'] ?? '';
        $ok = (($jMoveOk['status'] ?? '') === 'success'
            && $firstAfter === 'Param Beta'
            && ($jMoveEdge['status'] ?? '') === 'error');
        $this->record(
            'TC-FMB-07',
            'Form Builder',
            'Thinker (State & Boundary)',
            'Geser Urutan Kolom/Parameter 1-Klik (`param-move`) & Proteksi Batas Ujung Kiri/Atas',
            'POST `/form-builder/param-move` (`direction=prev` normal & saat sudah di ujung)',
            '`Param Beta` digeser maju ke urutan 1, lalu digeser lagi',
            'Urutan bertukar menjadi `Param Beta` -> `Param Alpha`, dan klik di batas ujung ditolak rapi',
            sprintf('Move1=%s (First=%s), EdgeGuard=%s', $jMoveOk['status'] ?? 'ERR', $firstAfter, $jMoveEdge['status'] ?? '?'),
            $ok,
            $t0
        );

        // TC-FMB-08: Thinker (Lifecycle) - Naik Revisi Menyalin SOP & Layout, Lihat Revisi Arsip, & Restore ke Revisi Aktif
        $t0    = microtime(true);
        $rUp   = $this->httpRequest('POST', '/form-builder/up-revisi', ['revision_id' => $sbRev0Id]);
        $jUp   = json_decode($rUp['body'], true);
        $sbRev1Id = (int)($jUp['new_revision_id'] ?? 0);
        $rev1Row  = $sbRev1Id ? $db->table('form_revisions')->where('id', $sbRev1Id)->get()->getRowArray() : null;
        $sopCopied = ($rev1Row && ($rev1Row['catatan_sop'] ?? '') === 'SOP Uji Otomatis Revisi 0' && ($rev1Row['layout_mode'] ?? '') === 'matrix_grid');

        // Hapus 1 parameter di Rev 1, buka Arsip Rev 0, lalu Restore Rev 0 ke Rev 1
        $rev1Param = $sbRev1Id ? $db->table('form_parameters')->where('revision_id', $sbRev1Id)->get()->getRowArray() : null;
        if ($rev1Param) {
            $this->httpRequest('POST', '/form-builder/delete', ['id' => $rev1Param['id']]);
        }
        $rLoadArc = $this->httpRequest('POST', '/form-builder/load', [
            'process'     => 'tst9-p-fbtest',
            'doc_type'    => 'production',
            'revision_id' => $sbRev0Id,
        ]);
        $jLoadArc = json_decode($rLoadArc['body'], true);
        $isArchiveDetected = (($jLoadArc['is_latest_revision'] ?? true) === false);

        $rRest = $this->httpRequest('POST', '/form-builder/restore-revisi', ['source_revision_id' => $sbRev0Id]);
        $jRest = json_decode($rRest['body'], true);
        $rev1CountAfterRestore = $sbRev1Id ? $db->table('form_parameters')->where('revision_id', $sbRev1Id)->countAllResults() : 0;

        $ok = (($jUp['status'] ?? '') === 'success' && $sopCopied && $isArchiveDetected
            && ($jRest['status'] ?? '') === 'success' && $rev1CountAfterRestore === 2);
        $this->record(
            'TC-FMB-08',
            'Form Builder',
            'Thinker (Lifecycle)',
            'Naik Revisi Menyalin `catatan_sop`/`layout_mode`, Mode Arsip Revisi Lama, & Restore ke Revisi Aktif',
            'POST `/form-builder/up-revisi` -> `/form-builder/load` (Arsip) -> `/form-builder/restore-revisi`',
            '`tst9-p-fbtest` Rev `0` -> Rev `1` -> Restore dari Rev `0`',
            'SOP & Layout tersalin utuh ke Rev 1, mode Arsip terdeteksi, dan Restore mengembalikan 2 parameter ke Rev 1',
            sprintf('SOPCopied=%s, ArchiveFlag=%s, RestoredCnt=%d', $sopCopied ? 'YES' : 'NO', $isArchiveDetected ? 'YES' : 'NO', $rev1CountAfterRestore),
            $ok,
            $t0
        );

        // TC-FMB-09: Smoke & Security - Clone Struktur dari Proses Lain + Guard AJAX 401 Saat Sesi Habis
        $t0 = microtime(true);
        $rClone = $this->httpRequest('POST', '/form-builder/clone-from', [
            'target_revision_id' => $sbRev1Id ?: $sbRev0Id,
            'source_process'     => 'sl56-p-ldsm',
        ]);
        $jClone = json_decode($rClone['body'], true);

        // Uji request AJAX tanpa cookie login -> wajib mengembalikan HTTP 401 JSON (bukan HTML <script>alert)
        $chUnauth = curl_init($this->baseUrl . '/form-builder/load');
        curl_setopt_array($chUnauth, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query(['process' => 'sl56-p-ldsm']),
            CURLOPT_HTTPHEADER     => ['X-Requested-With: XMLHttpRequest'],
            CURLOPT_TIMEOUT        => 15,
        ]);
        $unauthBody = (string)curl_exec($chUnauth);
        $unauthCode = (int)curl_getinfo($chUnauth, CURLINFO_HTTP_CODE);
        curl_close($chUnauth);
        $jUnauth = json_decode($unauthBody, true);

        $ok = (($jClone['status'] ?? '') === 'success' && (int)($jClone['count'] ?? 0) > 0
            && $unauthCode === 401 && ($jUnauth['status'] ?? '') === 'unauthorized');
        $this->record(
            'TC-FMB-09',
            'Form Builder',
            'Thinker (Clone & Auth Guard)',
            'Clone Struktur Parameter dari Proses Lain & Proteksi Sesi Habis AJAX HTTP `401` JSON',
            'POST `/form-builder/clone-from` (`sl56-p-ldsm`) & Unauthenticated AJAX POST `/form-builder/load`',
            'Clone dari `sl56-p-ldsm` + Request tanpa cookie ber-header `X-Requested-With: XMLHttpRequest`',
            'Clone menyalin seluruh pohon parameter & request AJAX tanpa sesi mengembalikan HTTP 401 JSON bersih',
            sprintf('Cloned=%d item, UnauthAJAX=HTTP %d (%s)', (int)($jClone['count'] ?? 0), $unauthCode, $jUnauth['status'] ?? 'ERR'),
            $ok,
            $t0
        );

        // TC-FMB-10: Thinker (Startup Real & Preview Parity) - Anti-Double Judgment, Anti-Salah Kolom Note # (par025/par030), Standby JS, & Filter Clone 3 Tingkat
        $t0 = microtime(true);
        $db->table('form_revisions')->insert([
            'process_code'  => 'tst9-s-fbstartup',
            'revisi'        => '0',
            'kategori_form' => 'startup',
            'layout_mode'   => 'standard',
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
        $sbStRevId = (int)$db->insertID();

        // Parameter angka reguler termasuk batas negatif (-80 kPa) & satuan_opsi (0.6~1.0 N), plus par025 & par030
        $db->table('form_parameters')->insertBatch([
            [
                'revision_id'    => $sbStRevId,
                'parent_id'      => null,
                'table_index'    => 1,
                'nama_parameter' => '@ Vacuum Pressure (-80 kPa)',
                'kolom_db'       => 'par025',
                'tipe_input'     => 'number',
                'batas_min'      => null,
                'batas_max'      => -80,
                'satuan_opsi'    => null,
                'is_readonly'    => 0,
                'urutan'         => 1,
            ],
            [
                'revision_id'    => $sbStRevId,
                'parent_id'      => null,
                'table_index'    => 1,
                'nama_parameter' => '@ Colled Load (0.6-1.0 N)',
                'kolom_db'       => 'par030',
                'tipe_input'     => 'number',
                'batas_min'      => null,
                'batas_max'      => null,
                'satuan_opsi'    => json_encode([['unit' => 'N', 'min' => 0.6, 'max' => 1.0]]),
                'is_readonly'    => 0,
                'urutan'         => 2,
            ],
            [
                'revision_id'    => $sbStRevId,
                'parent_id'      => null,
                'table_index'    => 1,
                'nama_parameter' => 'Judgement Start Up',
                'kolom_db'       => 'par031',
                'tipe_input'     => 'auto_judgment',
                'batas_min'      => null,
                'batas_max'      => null,
                'satuan_opsi'    => null,
                'is_readonly'    => 1,
                'urutan'         => 3,
            ],
            [
                'revision_id'    => $sbStRevId,
                'parent_id'      => null,
                'table_index'    => 1,
                'nama_parameter' => 'Note #',
                'kolom_db'       => 'par032',
                'tipe_input'     => 'text',
                'batas_min'      => null,
                'batas_max'      => null,
                'satuan_opsi'    => null,
                'is_readonly'    => 0,
                'urutan'         => 4,
            ],
        ]);

        $rStPrev = $this->httpRequest('GET', '/form-builder/preview?revision_id=' . $sbStRevId);
        $jStPrev = json_decode($rStPrev['body'], true);
        $stInH   = (string)($jStPrev['input_html'] ?? '');
        $stHiH   = (string)($jStPrev['history_html'] ?? '');

        // Pastikan sample data menghormati batas negatif -80 & satuan_opsi 0.6~1.0 N (tidak ada sel merah #dc3545 di preview normal!)
        $noRedSample  = (stripos($stHiH, 'color: #dc3545; font-weight: bold;') === false);
        // Pastikan Judgment default 'Judgment Start Up *' TIDAK muncul paksa, hanya 'Judgement Start Up' dari Form Builder yang tampil (tidak double!)
        $noDupJudgRow = (stripos($stHiH, 'Judgement Start Up') !== false && stripos($stHiH, 'Judgment Start Up *') === false);
        $noFalseRedX  = ($noRedSample && strpos($stHiH, 'bg-success') !== false && strpos($stHiH, 'bg-danger') === false);
        // Uji kebalikannya: Jika data aktual memiliki nilai merah di luar batas (par025 = 0 > -80), Judgment dari Form Builder WAJIB berubah jadi ✖ (bg-danger)!
        $fbCtrl     = new \App\Controllers\FormBuilder();
        $ngHistHtml = $fbCtrl->renderDetailTableByRows('tst9-s-fbstartup', 'startup', [[
            'number'     => 999888,
            'revisi'     => '0',
            'process'    => 'tst9-s-fbstartup',
            'empid'      => '002234',
            'created_at' => date('Y-m-d H:i:s'),
            'par025'     => '0',      // 0 > -80 -> MERAH (NG)!
            'par030'     => '0.8 N',  // OK
            'par031'     => '✔',      // Sengaja stale ✔ -> harus dikoreksi otomatis jadi ✖!
            'par032'     => '-',
        ]]);
        $redForcesNg = (strpos($ngHistHtml, 'bg-danger') !== false && strpos($ngHistHtml, 'bg-success') === false);

        // Uji juga jika parameter Judgment dihapus dari Form Builder -> History Startup TIDAK BOLEH memunculkan baris Judgment default!
        $db->table('form_parameters')->where('revision_id', $sbStRevId)->where('kolom_db', 'par031')->delete();
        $rNoJudgPrev = $this->httpRequest('GET', '/form-builder/preview?revision_id=' . $sbStRevId);
        $jNoJudgPrev = json_decode($rNoJudgPrev['body'], true);
        $noJudgHiH   = (string)($jNoJudgPrev['history_html'] ?? '');
        $noDefaultJudgWhenAbsent = (stripos($noJudgHiH, 'Judgment Start Up') === false && stripos($noJudgHiH, 'Judgement Start Up') === false);
        // Pastikan Note # bersih (-), Standby JS aktif, Clone 3 tingkat, & Dropdown Target Evaluasi (.sel-node-eval-mode) tersedia
        $noteClean    = (preg_match('/Note\s*#.*?<td[^>]*>-<\/td>/is', $stHiH) === 1);
        $hasStandbyJs = (strpos($stInH, 'applyContainerStandbyMode') !== false && strpos($stInH, 'data-is-note="1"') !== false);
        $rFbPage      = $this->httpRequest('GET', '/form-builder');
        $fbHtml       = $rFbPage['body'];
        $has3StepClone = (strpos($fbHtml, 'cloneDeviceSelect') !== false
            && strpos($fbHtml, 'cloneProcessNameSelect') !== false
            && strpos($fbHtml, 'cloneProcessSelect') !== false
            && strpos($fbHtml, 'lpStandbyWrapper') !== false
            && strpos($fbHtml, 'sel-node-eval-mode') !== false
            && strpos($fbHtml, 'btn-eval-set-all') !== false);

        // Sekaligus uji php -l pada Hard Code Startup hasil generate
        $rHcSt  = $this->httpRequest('GET', '/form-builder/export-hardcode?revision_id=' . $sbStRevId);
        $jHcSt  = json_decode($rHcSt['body'], true);
        $tmpStH = WRITEPATH . 'logs' . DIRECTORY_SEPARATOR . 'tmp_hc_st_hi.php';
        file_put_contents($tmpStH, (string)($jHcSt['history_code'] ?? ''));
        $phpBin = escapeshellarg(PHP_BINARY);
        exec($phpBin . ' -l ' . escapeshellarg($tmpStH) . ' 2>&1', $oSt, $rcStHi);
        @unlink($tmpStH);

        $ok = ($noDupJudgRow && $noDefaultJudgWhenAbsent && $noFalseRedX && $redForcesNg && $noteClean && $hasStandbyJs && $has3StepClone && $rcStHi === 0);
        $this->record(
            'TC-FMB-10',
            'Form Builder',
            'Thinker (Parity Input & History)',
            'Sinkronisasi Nilai Merah -> Judgment `✗`, Sample Negatif/Satuan Valid, Mode Stand By, Clone 3 Tingkat, & Dropdown Target Evaluasi',
            'GET `/form-builder/preview` (`tst9-s-fbstartup`), Uji Sel Merah (`0 > -80`) -> `✗`, & Cek UI Dropdown Target Evaluasi',
            '`par025<=-80`, `par030=0.6~1.0 N`, `par031=Judgement`, `par032=Note #`',
            'Sample normal bebas merah (`✔`), sel merah otomatis mengubah Judgment jadi `✗`, `Note #` bersih, & Dropdown Target Evaluasi aktif',
            sprintf('SampleValid=%s, RedForcesNG=%s, CleanNote=%s, EvalUI=%s', $noFalseRedX ? 'OK' : 'ERR', $redForcesNg ? 'OK' : 'ERR', $noteClean ? 'OK' : 'ERR', $has3StepClone ? 'OK' : 'ERR'),
            $ok,
            $t0
        );

        // TC-FMB-11: Thinker (Smart Importer CSV/Excel/PDF, 4-Level Tree FF-WB-009, Preset Varian Chip, & Jadwal Shift)
        $t0       = microtime(true);
        $importer = new \App\Libraries\SmartFormImporter();

        // 1. Uji Smart Parser pada CSV Dokumen Pabrik Mentah (seperti FF-WB-009 lengkap dgn Kop, 4-level Bonding, Keterangan, & Referensi Chip)
        $rawFactoryCsv = implode("\r\n", [
            'Perusahaan,PT. FOXCONN TECHNOLOGIES INDONESIA',
            'No. Dokumen,FF-WB-009',
            'Time,"No 1 ~ 3 satu kali/hari awal shift A, No.4 ~ 6 setiap shift"',
            '',
            'No,Start Up Check Item,Standard / Komponen,Parameter,Posisi,Sen - Shift A,Sen - Shift B',
            ',Tanggal (dd/mm/yy),,,,"Sen, / /",',
            '1,*Checking of gold wire route,Lap & bersihkan wire guide,,,,',
            '2,@Checking of Air Pressure,0.35 ~ 0.45 Mpa,,,,',
            '4,@ Capilary usage count,600.000 point,,,,',
            '5,@ Checking og bonding parameter,LD,Us-Pwr,Pad,,',
            '5,@ Checking og bonding parameter,LD,Us-Pwr,Lead,,',
            '5,@ Checking og bonding parameter,Sic Mount,Us-Pwr,Pad,,',
            '6,@ Checking of Temperature (PV),Temperature PV : 175 ~ 185 °C,,,,',
            ',Σ Judgment Start Up : OK atau NG,,,,,',
            ',Note,,,,,',
            ',Operator,,,,,',
            'Keterangan',
            '@,Isi kolom tsb dengan nilai di mesin',
            '*,Beri tanda V jika OK dan X jika NG',
            'Referensi Bonding Parameter',
            'Model,Bonding Parameter,LD - Pad,LD - Lead,SubMount - Pad',
            'Normal Chip,Us-Pwr,40 ~ 60,50 ~ 70,45 ~ 65',
            'Shrink Chip,Us-Pwr,25 ~ 45,50 ~ 70,25 ~ 45',
        ]);
        $tmpRawCsv = WRITEPATH . 'logs' . DIRECTORY_SEPARATOR . 'tmp_raw_factory.csv';
        file_put_contents($tmpRawCsv, $rawFactoryCsv);
        $parsedRaw = $importer->parseUploadedFile($tmpRawCsv, 'csv', 'startup');
        @unlink($tmpRawCsv);

        // 2. Uji baca Excel (.xlsx) asli menggunakan PhpSpreadsheet
        $tmpXlsx = WRITEPATH . 'logs' . DIRECTORY_SEPARATOR . 'tmp_factory.xlsx';
        $sp      = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sh      = $sp->getActiveSheet();
        $sh->setCellValue('A1', 'No');
        $sh->setCellValue('B1', 'Start Up Check Item');
        $sh->setCellValue('C1', 'Standard');
        $sh->setCellValue('A2', '1');
        $sh->setCellValue('B2', '@ Air Pressure');
        $sh->setCellValue('C2', '0.35 ~ 0.45 MPa');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($sp))->save($tmpXlsx);
        $parsedXlsx = $importer->parseUploadedFile($tmpXlsx, 'xlsx', 'startup');
        @unlink($tmpXlsx);

        // 3. Uji baca PDF (.pdf) digital hasil generate Dompdf
        $tmpPdf = WRITEPATH . 'logs' . DIRECTORY_SEPARATOR . 'tmp_factory.pdf';
        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml('<table><tr><th>No</th><th>Start Up Check Item</th><th>Standard</th></tr><tr><td>1</td><td>* Cleaning Machine</td><td>Bersihkan mesin</td></tr></table>');
        $dompdf->render();
        file_put_contents($tmpPdf, $dompdf->output());
        $parsedPdf = $importer->parseUploadedFile($tmpPdf, 'pdf', 'startup');
        @unlink($tmpPdf);

        // 4. Terapkan hasil Smart Parse ke sandbox tst9-s-fbstartup via endpoint POST /form-builder/apply-upload & cek Preset Varian + Shift Rule di Preview!
        $rApply = $this->httpRequest('POST', '/form-builder/apply-upload', [
            'revision_id'   => $sbStRevId,
            'import_mode'   => 'replace',
            'items_json'    => json_encode($parsedRaw['items'], JSON_UNESCAPED_UNICODE),
            'catatan_sop'   => $parsedRaw['catatan_sop'] ?? '',
            'preset_config' => json_encode($parsedRaw['preset_config'], JSON_UNESCAPED_UNICODE),
        ]);
        $jApply = json_decode($rApply['body'], true);

        $rWbPrev = $this->httpRequest('GET', '/form-builder/preview?revision_id=' . $sbStRevId);
        $jWbPrev = json_decode($rWbPrev['body'], true);
        $wbInH   = (string)($jWbPrev['input_html'] ?? '');
        $wbHiH   = (string)($jWbPrev['history_html'] ?? '');

        $rawDetectedOk = ($parsedRaw['format_detected'] === 'raw_factory_document'
            && !empty($parsedRaw['catatan_sop'])
            && !empty($parsedRaw['preset_config']['options'])
            && count($parsedRaw['preset_config']['options']) === 2);
        $xlsxAndPdfOk  = (!empty($parsedXlsx['items']) && !empty($parsedPdf['items']));
        $presetAndShiftRendered = (($jApply['status'] ?? '') === 'success'
            && strpos($wbInH, 'dyn-preset-variant-selector') !== false
            && strpos($wbInH, 'Shrink Chip') !== false
            && strpos($wbInH, 'data-shift-rule="shift_a"') !== false
            && strpos($wbHiH, 'Shift A') !== false
            && strpos($wbHiH, 'Shift B') !== false);

        $ok11 = ($rawDetectedOk && $xlsxAndPdfOk && $presetAndShiftRendered);
        $this->record(
            'TC-FMB-11',
            'Form Builder',
            'Thinker (Smart Import CSV/XLSX/PDF, Preset Varian, & Shift)',
            'Smart Import Dokumen Pabrik (`.csv`, `.xlsx`, `.pdf`), Pohon 4-Tingkat `FF-WB-009`, Preset Varian Chip, & Jadwal Shift A',
            'Parse CSV Mentah + `.xlsx` + `.pdf` -> POST `/form-builder/apply-upload` -> Cek Preview Varian & `shift_a`',
            '`FF-WB-009` (`LD/Sic Mount -> Us-Pwr -> Pad/Lead`, `600.000 point`, `Normal/Shrink Chip`)',
            'CSV/Excel/PDF terbaca akurat, `600.000` jadi `600000`, dropdown `Normal/Shrink Chip` & atribut `shift_a` aktif',
            sprintf('RawCSV=%s, XLSX+PDF=%s, Preset+Shift=%s', $rawDetectedOk ? 'OK' : 'ERR', $xlsxAndPdfOk ? 'OK' : 'ERR', $presetAndShiftRendered ? 'OK' : 'ERR'),
            $ok11,
            $t0
        );

        // TC-FMB-12: Thinker (Non-Destructive Preset Toggle + Estafet Harian 3 Kolom A-B-C Anti-Tumpang Tindih)
        $t0 = microtime(true);

        // 1. Uji Non-Destructive Toggle pada Preset Varian (dimatikan enabled=0 -> daftar varian TIDAK terhapus!)
        $rSavePresetOff = $this->httpRequest('POST', '/form-builder/save-preset-config', [
            'revision_id'   => $sbStRevId,
            'preset_config' => json_encode([
                'enabled'        => 0,
                'category_type'  => 'custom',
                'label_dropdown' => 'Pilih Varian Bonding',
                'options'        => [
                    ['name' => 'Normal Chip', 'rules' => ['par005' => ['active' => 1, 'min' => 40, 'max' => 60]]],
                    ['name' => 'Shrink Chip', 'rules' => ['par005' => ['active' => 1, 'min' => 25, 'max' => 45]]],
                ],
            ], JSON_UNESCAPED_UNICODE),
        ]);
        $jPresetOff = json_decode($rSavePresetOff['body'], true);
        $presetKeptWhenOff = (($jPresetOff['status'] ?? '') === 'success'
            && isset($jPresetOff['preset_config']['options'])
            && count($jPresetOff['preset_config']['options']) === 2
            && (int)($jPresetOff['preset_config']['enabled'] ?? 1) === 0);

        // 2. Bangun struktur Startup 3 Kolom (split_abc) pada tst9-s-fbstartup (No.1 Harian, No.2 Pecah A|B|C, No.3 Harian, Judgment, Note)
        $abcItems = [
            ['table_index' => 1, 'urutan' => '1', 'parent_urutan' => '', 'nama_parameter' => '* Gold Wire Route', 'kolom_db' => 'par001', 'tipe_input' => 'dropdown_ok_ng', 'shift_rule' => 'shift_a', 'is_required' => 1],
            ['table_index' => 1, 'urutan' => '2', 'parent_urutan' => '', 'nama_parameter' => '@ Bonding Parameter', 'kolom_db' => '', 'tipe_input' => '', 'shift_rule' => 'split_abc'],
            ['table_index' => 1, 'urutan' => '3', 'parent_urutan' => '2', 'nama_parameter' => 'LD Pad', 'kolom_db' => 'par004', 'tipe_input' => 'number', 'batas_min' => 40, 'batas_max' => 60, 'shift_rule' => 'all', 'is_required' => 1],
            ['table_index' => 1, 'urutan' => '4', 'parent_urutan' => '', 'nama_parameter' => '* Heater Plate', 'kolom_db' => 'par018', 'tipe_input' => 'dropdown_ok_ng', 'shift_rule' => 'shift_a', 'is_required' => 1],
            ['table_index' => 1, 'urutan' => '5', 'parent_urutan' => '', 'nama_parameter' => 'Judgment Start Up', 'kolom_db' => 'par020', 'tipe_input' => 'auto_judgment', 'target_evaluasi' => '*', 'shift_rule' => 'all', 'is_readonly' => 1],
            ['table_index' => 1, 'urutan' => '6', 'parent_urutan' => '', 'nama_parameter' => 'Note #', 'kolom_db' => 'par021', 'tipe_input' => 'text', 'shift_rule' => 'all'],
        ];
        $this->httpRequest('POST', '/form-builder/apply-upload', [
            'revision_id' => $sbStRevId,
            'import_mode' => 'replace',
            'items_json'  => json_encode($abcItems, JSON_UNESCAPED_UNICODE),
        ]);

        // Pastikan proses tst9-s-fbstartup terdaftar sementara di tabel proses & device agar endpoint History / Startup berjalan penuh
        $db->table('device')->ignore(true)->insert(['code' => 'tst9', 'name' => 'Test Smoke Device']);
        $db->table('proses')->where('process_code', 'tst9-s-fbstartup')->delete();
        $db->table('proses')->insert([
            'device'       => 'tst9',
            'process_code' => 'tst9-s-fbstartup',
            'name'         => 'Wire Bond Estafet Smoke',
            'type'         => 'startup',
            'docno'        => 'FF-WB-009',
            'revisi'       => '03',
            'berlaku'      => date('Y-m-d'),
        ]);
        $db->table('startup')->where('process', 'tst9-s-fbstartup')->delete();

        // 3. Cek Render Input Operator (harus memiliki baris A|B|C otomatis, colspan=3 untuk harian, dan par004a/b/c)
        $rInpAbc = $this->httpRequest('GET', '/form-builder/render-input?device=tst9&process=tst9-s-fbstartup&doc_type=startup');
        $jInpAbc = json_decode($rInpAbc['body'], true);
        $inpAbcHtml = (string)($jInpAbc['html'] ?? '');
        $inpAbcUiOk = (strpos($inpAbcHtml, 'id="is-split-abc-form"') !== false
            && strpos($inpAbcHtml, 'id="par004a"') !== false
            && strpos($inpAbcHtml, 'id="par004b"') !== false
            && strpos($inpAbcHtml, 'id="par004c"') !== false
            && strpos($inpAbcHtml, 'estafet-abc-header-row') !== false);

        // Aktifkan kembali Preset Varian (enabled=1) untuk menguji pemisahan preset_variant vs model & baris varian di History/Excel
        $this->httpRequest('POST', '/form-builder/save-preset-config', [
            'revision_id'   => $sbStRevId,
            'preset_config' => json_encode([
                'enabled'        => 1,
                'category_type'  => 'custom',
                'label_dropdown' => 'Pilih Varian Bonding',
                'options'        => [
                    ['name' => 'Normal Chip', 'rules' => ['par004' => ['active' => 1, 'min' => 40, 'max' => 60]]],
                    ['name' => 'Shrink Chip', 'rules' => ['par004' => ['active' => 1, 'min' => 25, 'max' => 45]]],
                ],
            ], JSON_UNESCAPED_UNICODE),
        ]);

        // 4. Simulasi Submit Giliran 1 (Pagi / Shift A dengan Normal Chip) -> tanpa mengisi B & C!
        $todayStr = date('Y-m-d');
        $this->httpRequest('POST', '/startup', [
            'cnt-proses'     => '3',
            'is_split_abc'   => '1',
            'estafet_slot'   => 'A',
            'device-txt'     => 'tst9',
            'process-txt'    => 'tst9-s-fbstartup',
            'machno-txt'     => 'MCH-SMOKE-99',
            'lotno-txt'      => 'SMOKE-TEST-LOT-999',
            'preset_variant' => 'Normal Chip',
            'revisi-txt'     => '0',
            'empid-txt'      => '002234',
            'name-txt'       => 'Operator Pagi',
            'shift-txt'      => 'A',
            'group-txt'      => '1S',
            'date'           => $todayStr,
            'par001'         => '✔',
            'par004a'        => '48',
            'par018'         => '✔',
            'par020'         => '✔',
            'par021'         => '-',
        ]);

        $rState1 = $this->httpRequest('GET', '/startup/estafet-state?process=tst9-s-fbstartup&machno=MCH-SMOKE-99&date=' . $todayStr);
        $jState1 = json_decode($rState1['body'], true);
        $stateAfterAOk = (($jState1['exists'] ?? false) === true
            && ($jState1['next_slot'] ?? '') === 'B'
            && ($jState1['filled_slots'] ?? []) === ['A']
            && ($jState1['model'] ?? '') === ''
            && ($jState1['slots_data']['A']['_preset_variant'] ?? '') === 'Normal Chip'
            && ($jState1['slots_data']['A']['par004'] ?? '') === '48');

        // 5. Simulasi Submit Giliran 2 (Sore / Shift B dengan Shrink Chip, SENGAJA kirim shift-txt='A' seolah lupa ganti shift!)
        $sheetNum = (int)($jState1['number'] ?? 0);
        $this->httpRequest('POST', '/startup', [
            'cnt-proses'     => '3',
            'is_split_abc'   => '1',
            'estafet_number' => (string)$sheetNum,
            'estafet_slot'   => 'B',
            'device-txt'     => 'tst9',
            'process-txt'    => 'tst9-s-fbstartup',
            'machno-txt'     => 'MCH-SMOKE-99',
            'lotno-txt'      => 'SMOKE-TEST-LOT-999',
            'preset_variant' => 'Shrink Chip',
            'revisi-txt'     => '0',
            'empid-txt'      => '002273',
            'name-txt'       => 'Operator Sore',
            'shift-txt'      => 'A', // <-- Simulasi human error lupa ganti shift!
            'group-txt'      => '2S',
            'date'           => $todayStr,
            'par004a'        => '48',
            'par004b'        => '32',
            'par020'         => '✔',
            'par021'         => 'Estafet Sore OK',
        ]);

        $rState2 = $this->httpRequest('GET', '/startup/estafet-state?process=tst9-s-fbstartup&machno=MCH-SMOKE-99&date=' . $todayStr);
        $jState2 = json_decode($rState2['body'], true);
        $antiCollisionOk = (($jState2['next_slot'] ?? '') === 'C'
            && ($jState2['filled_slots'] ?? []) === ['A', 'B']
            && ($jState2['model'] ?? '') === ''
            && ($jState2['slots_data']['A']['par004'] ?? '') === '48'
            && ($jState2['slots_data']['A']['_empid'] ?? '') === '002234'
            && ($jState2['slots_data']['A']['_preset_variant'] ?? '') === 'Normal Chip'
            && ($jState2['slots_data']['B']['par004'] ?? '') === '32'
            && ($jState2['slots_data']['B']['_empid'] ?? '') === '002273'
            && ($jState2['slots_data']['B']['_preset_variant'] ?? '') === 'Shrink Chip');

        // 6. Cek Tabel History (harus ada baris Varian Bonding -> Normal Chip | Shrink Chip & 32 tidak merah!), Export Excel 21-kolom presisi, & Hardcode Compiler
        $rHistAbc = $this->httpRequest('GET', '/history/data?typeProcess=startup&process=tst9-s-fbstartup&device=tst9&dateStart=' . $todayStr . '&dateEnd=' . $todayStr . '&machno=MCH-SMOKE-99');
        $histAbcBody = $rHistAbc['body'];
        $histAbcOk = ($rHistAbc['code'] === 200
            && strpos($histAbcBody, 'colspan="3"') !== false
            && strpos($histAbcBody, 'Varian Bonding') !== false
            && strpos($histAbcBody, 'Normal Chip') !== false
            && strpos($histAbcBody, 'Shrink Chip') !== false
            && strpos($histAbcBody, '>48<') !== false
            && strpos($histAbcBody, '>32<') !== false
            && strpos($histAbcBody, '>A<') !== false
            && strpos($histAbcBody, '>B<') !== false
            && strpos($histAbcBody, '>C<') !== false);

        // 7. Uji langsung file binary Export Excel (.xlsx) untuk form Estafet A|B|C (cek koordinat kolom Operator & Varian agar 0% offside!)
        $rXlsAbc = $this->httpRequest('GET', '/history/exportExcel?typeProcess=startup&process=tst9-s-fbstartup&device=tst9&dateStart=' . $todayStr . '&dateEnd=' . $todayStr . '&machno=MCH-SMOKE-99');
        $xlsAbcOk = false;
        if ($rXlsAbc['code'] === 200 && str_starts_with($rXlsAbc['body'], 'PK')) {
            $tmpXlsAbc = WRITEPATH . 'logs' . DIRECTORY_SEPARATOR . 'tmp_estafet_export.xlsx';
            file_put_contents($tmpXlsAbc, $rXlsAbc['body']);
            try {
                $spAbc = \PhpOffice\PhpSpreadsheet\IOFactory::load($tmpXlsAbc);
                $shAbc = $spAbc->getActiveSheet();
                $foundAbcAligned = false;
                $foundOpAligned  = false;
                $foundVarAligned = false;
                // Identity cols = 3 (No, Item, Standard) -> Excel cols B(2), C(3), D(4) => First Data Col A = E(5), B = F(6), C = G(7)
                for ($rr = 1; $rr <= $shAbc->getHighestRow(); $rr++) {
                    $cE = trim((string)$shAbc->getCell('E' . $rr)->getValue());
                    $cF = trim((string)$shAbc->getCell('F' . $rr)->getValue());
                    $cG = trim((string)$shAbc->getCell('G' . $rr)->getValue());
                    $cB = trim((string)$shAbc->getCell('B' . $rr)->getValue());
                    if ($cE === 'A' && $cF === 'B' && $cG === 'C') {
                        $foundAbcAligned = true;
                    }
                    if ($cB === 'Varian Bonding' && $cE === 'Normal Chip' && $cF === 'Shrink Chip') {
                        $foundVarAligned = true;
                    }
                    if ($cB === 'Operator' && $cE === '002234' && $cF === '002273') {
                        $foundOpAligned = true;
                    }
                }
                $xlsAbcOk = ($foundAbcAligned && $foundVarAligned && $foundOpAligned);
            } catch (\Throwable $e) {
                $xlsAbcOk = false;
            }
            @unlink($tmpXlsAbc);
        }

        // 8. Cek UI Master Machine memiliki Cascading Filter seragam (#filterDevice, #filterProcessName, #filterProcessCode)
        $rMachUi  = $this->httpRequest('GET', '/machine');
        $machUiOk = ($rMachUi['code'] === 200
            && strpos($rMachUi['body'], 'id="filterDevice"') !== false
            && strpos($rMachUi['body'], 'id="filterProcessName"') !== false
            && strpos($rMachUi['body'], 'id="filterProcessCode"') !== false);

        $rHcAbc = $this->httpRequest('GET', '/form-builder/export-hardcode?revision_id=' . $sbStRevId);
        $jHcAbc = json_decode($rHcAbc['body'], true);
        $tmpHcIn = WRITEPATH . 'logs' . DIRECTORY_SEPARATOR . 'tmp_hc_abc_in.php';
        $tmpHcHi = WRITEPATH . 'logs' . DIRECTORY_SEPARATOR . 'tmp_hc_abc_hi.php';
        file_put_contents($tmpHcIn, (string)($jHcAbc['input_code'] ?? ''));
        file_put_contents($tmpHcHi, (string)($jHcAbc['history_code'] ?? ''));
        exec($phpBin . ' -l ' . escapeshellarg($tmpHcIn) . ' 2>&1', $oA1, $rcAbcIn);
        exec($phpBin . ' -l ' . escapeshellarg($tmpHcHi) . ' 2>&1', $oA2, $rcAbcHi);
        @unlink($tmpHcIn);
        @unlink($tmpHcHi);

        $ok12 = ($presetKeptWhenOff && $inpAbcUiOk && $stateAfterAOk && $antiCollisionOk && $histAbcOk && $xlsAbcOk && $machUiOk && $rcAbcIn === 0 && $rcAbcHi === 0);
        $this->record(
            'TC-FMB-12',
            'Form Builder & Startup',
            'Thinker (Estafet A-B-C, Preset Variant Terpisah, Excel, & Machine Filter)',
            'Preset Non-Destruktif & Terpisah dari Model, Estafet `A -> B -> C`, Baris Chip di History/Excel 21-Kolom Presisi, & Filter Master Machine',
            'Submit `A` (Normal Chip) & `B` (Shrink Chip) -> Verifikasi `model=""`, `preset_variant` per shift, koordinat `.xlsx`, & filter `/machine`',
            '`A: Normal Chip (48)`, `B: Shrink Chip (32, shift-txt=A)`',
            '`model` bersih, `preset_variant` terpisah & tampil per shift di History + Excel tanpa offside, filter Machine seragam',
            sprintf('PresetSafe=%s, Estafet+Var=%s, Hist=%s, ExcelAligned=%s, MachFilter=%s', $presetKeptWhenOff ? 'OK' : 'ERR', ($stateAfterAOk && $antiCollisionOk) ? 'OK' : 'ERR', $histAbcOk ? 'OK' : 'ERR', $xlsAbcOk ? 'OK' : 'ERR', $machUiOk ? 'OK' : 'ERR'),
            $ok12,
            $t0
        );

        // TC-FMB-13: Thinker (Unlimited parXXX Hybrid Native + JSON extra_params & Blok Sub-Matriks 8x5 ala SL-WB-002)
        $t0 = microtime(true);
        $db->table('startup')->where('process', 'tst9-s-fbstartup')->delete();
        $db->table('form_parameters')->where('revision_id', $sbStRevId)->delete();

        // 1. Pastikan kolom migrasi extra_params & matrix_config aktif di DB
        $migSchemaOk = ($db->fieldExists('extra_params', 'startup')
            && $db->fieldExists('extra_params', 'production')
            && $db->fieldExists('extra_params', 'foregoing')
            && $db->fieldExists('matrix_config', 'form_parameters'));

        // 2. Bangun struktur SL-WB-002 + 4 item tambahan agar tembus > par046 (par047..par050 via extra_params JSON!)
        // Item 1..8 (8 slot: par001..par008) + Item 9 Sub-Matriks 8-kolom x 5-baris (40 slot: par009..par048!) + Item 10 Cleaning (par049) + Note (par050) = 50 PARAMETER!
        for ($iPre = 1; $iPre <= 8; $iPre++) {
            $this->httpRequest('POST', '/form-builder/save-tree', [
                'revision_id' => $sbStRevId,
                'tree_json'   => json_encode([
                    'nama_parameter' => '@ Check Item ' . $iPre,
                    'jenis_elemen'   => 'input',
                    'tipe_input'     => 'number',
                    'batas_min'      => 0,
                    'batas_max'      => 100,
                    'urutan'         => $iPre,
                    'children'       => [],
                ], JSON_UNESCAPED_UNICODE),
            ]);
        }

        $wb002Cols = [
            ['key' => 'c1', 'group' => 'LD',   'label' => 'Head A', 'tipe_input' => 'number'],
            ['key' => 'c2', 'group' => 'LD',   'label' => 'Head B', 'tipe_input' => 'number'],
            ['key' => 'c3', 'group' => 'MS 1', 'label' => 'Head A', 'tipe_input' => 'number'],
            ['key' => 'c4', 'group' => 'MS 1', 'label' => 'Head B', 'tipe_input' => 'number'],
            ['key' => 'c5', 'group' => 'MS 2', 'label' => 'Head A', 'tipe_input' => 'number'],
            ['key' => 'c6', 'group' => 'MS 2', 'label' => 'Head B', 'tipe_input' => 'number'],
            ['key' => 'c7', 'group' => 'PD',   'label' => 'Head A', 'tipe_input' => 'number'],
            ['key' => 'c8', 'group' => 'PD',   'label' => 'Head B', 'tipe_input' => 'number'],
        ];
        $wb002RowDefs = ['SEARCH HEIGHT', 'SEARCH SPEED', 'POWER', 'TIME', 'FORCE'];
        $wb002RowsPayload = [];
        foreach ($wb002RowDefs as $rIdx => $rTitle) {
            $cellsArr = [];
            foreach ($wb002Cols as $cIdx => $cDef) {
                $cellsArr[] = [
                    'posisi_grid'    => $cDef['key'],
                    'nama_parameter' => $cDef['group'] . ' - ' . $cDef['label'],
                    'jenis_elemen'   => 'input',
                    'tipe_input'     => 'number',
                    'batas_min'      => 10,
                    'batas_max'      => 900,
                    'urutan'         => $cIdx + 1,
                ];
            }
            $wb002RowsPayload[] = [
                'nama_parameter' => $rTitle,
                'standar_nilai'  => ($rTitle === 'TIME' ? 'ms' : ($rTitle === 'FORCE' ? 'g' : '')),
                'jenis_elemen'   => 'header',
                'urutan'         => $rIdx + 1,
                'children'       => $cellsArr,
            ];
        }

        $rSaveSm = $this->httpRequest('POST', '/form-builder/save-tree', [
            'revision_id' => $sbStRevId,
            'tree_json'   => json_encode([
                'nama_parameter' => '@ Checking of bonding parameter',
                'jenis_elemen'   => 'header',
                'tipe_input'     => 'sub_matrix',
                'standar_nilai'  => 'Lihat Note dibawah.',
                'urutan'         => 9,
                'matrix_config'  => ['std_header' => 'LD / MS / PD', 'columns' => $wb002Cols],
                'children'       => $wb002RowsPayload,
            ], JSON_UNESCAPED_UNICODE),
        ]);
        $jSaveSm = json_decode($rSaveSm['body'], true);

        // Tambah Item 10 (par049) & Note (par050) untuk menguji batas UNLIMITED jauh di atas par046!
        $rSave49 = $this->httpRequest('POST', '/form-builder/save-tree', [
            'revision_id' => $sbStRevId,
            'tree_json'   => json_encode([
                'nama_parameter' => '* Cleaning of machine',
                'jenis_elemen'   => 'input',
                'tipe_input'     => 'dropdown_ok_ng',
                'urutan'         => 10,
                'children'       => [],
            ], JSON_UNESCAPED_UNICODE),
        ]);
        $rSave50 = $this->httpRequest('POST', '/form-builder/save-tree', [
            'revision_id' => $sbStRevId,
            'tree_json'   => json_encode([
                'nama_parameter' => 'Note #',
                'jenis_elemen'   => 'input',
                'tipe_input'     => 'text',
                'urutan'         => 11,
                'children'       => [],
            ], JSON_UNESCAPED_UNICODE),
        ]);
        $jSave49 = json_decode($rSave49['body'], true);
        $jSave50 = json_decode($rSave50['body'], true);

        $smAllParams = $db->table('form_parameters')->where('revision_id', $sbStRevId)->get()->getResultArray();
        $smColsAllocated = array_values(array_filter(array_column($smAllParams, 'kolom_db')));
        $hasUnlimitedPar50 = (in_array('par047', $smColsAllocated, true)
            && in_array('par048', $smColsAllocated, true)
            && in_array('par049', $smColsAllocated, true)
            && in_array('par050', $smColsAllocated, true)
            && count($smColsAllocated) === 50);

        // 3. Uji Visual Builder & Operator Input render Sub-Matriks 8 kolom + par047..par050
        $rLoadSm = $this->httpRequest('POST', '/form-builder/load', [
            'process'  => 'tst9-s-fbstartup',
            'doc_type' => 'startup',
        ]);
        $jLoadSm = json_decode($rLoadSm['body'], true);
        $vbSmHtml = (string)($jLoadSm['html'] ?? '');
        $vbSmOk = (($jLoadSm['status'] ?? '') === 'success'
            && strpos($vbSmHtml, 'Sub-Matriks 5 Baris × 8 Kolom') !== false
            && strpos($vbSmHtml, 'Unlimited') !== false);

        $rInpSm = $this->httpRequest('GET', '/form-builder/render-input?device=tst9&process=tst9-s-fbstartup&doc_type=startup');
        $jInpSm = json_decode($rInpSm['body'], true);
        $inpSmHtml = (string)($jInpSm['html'] ?? '');
        $inpSmOk = (strpos($inpSmHtml, 'SEARCH HEIGHT') !== false
            && strpos($inpSmHtml, 'Head B') !== false
            && strpos($inpSmHtml, 'id="par047"') !== false
            && strpos($inpSmHtml, 'id="par048"') !== false
            && strpos($inpSmHtml, 'id="par049"') !== false
            && strpos($inpSmHtml, 'id="par050"') !== false);

        // 4. Submit data transaksi Startup yang mengisi par001..par050 (menguji Hybrid Native + extra_params JSON round-trip!)
        $postSm = [
            'cnt-proses'  => '1',
            'device-txt'  => 'tst9',
            'process-txt' => 'tst9-s-fbstartup',
            'machno-txt'  => 'SHIB-01',
            'model-txt'   => 'GH05TEST',
            'lotno-txt'   => 'LOT-SM01',
            'revisi-txt'  => '0',
            'empid-txt'   => 'ADMIN01',
            'name-txt'    => 'Admin Smoke',
            'group-txt'   => 'A',
            'shift-txt'   => 'A',
            'date'        => $todayStr,
        ];
        for ($p = 1; $p <= 48; $p++) {
            $postSm['par' . str_pad((string)$p, 3, '0', STR_PAD_LEFT)] = (string)(100 + $p);
        }
        $postSm['par049'] = '✔';
        $postSm['par050'] = 'OVERFLOW_NOTE_OK';
        $this->httpRequest('POST', '/startup', $postSm);

        // Baca kembali lewat StartupModel::getByNumber & cek raw DB extra_params JSON!
        $smModel = new \App\Models\StartupModel();
        $rawSavedSm = $db->table('startup')->where('process', 'tst9-s-fbstartup')->orderBy('id', 'DESC')->get()->getRowArray();
        $rawExtraJson = !empty($rawSavedSm['extra_params']) ? json_decode((string)$rawSavedSm['extra_params'], true) : [];
        $hydratedSmRows = !empty($rawSavedSm['number']) ? $smModel->getByNumber($rawSavedSm['number']) : [];
        $hyd0 = $hydratedSmRows[0] ?? [];

        $unlimitedRoundTripOk = (!empty($rawExtraJson)
            && ($rawExtraJson['par047'] ?? '') === '147'
            && ($rawExtraJson['par048'] ?? '') === '148'
            && ($rawExtraJson['par049'] ?? '') === '✔'
            && ($rawExtraJson['par050'] ?? '') === 'OVERFLOW_NOTE_OK'
            && ($hyd0['par001'] ?? '') === '101'
            && ($hyd0['par046'] ?? '') === '146'
            && ($hyd0['par047'] ?? '') === '147'
            && ($hyd0['par048'] ?? '') === '148'
            && ($hyd0['par049'] ?? '') === '✔'
            && ($hyd0['par050'] ?? '') === 'OVERFLOW_NOTE_OK');

        // 5. Uji History, Export Excel 8-Kolom (32 kol = 4 hari/halaman ala SL-WB-002), & Hardcode Generator lint!
        $rHistSm = $this->httpRequest('GET', '/history/data?typeProcess=startup&device=tst9&process=tst9-s-fbstartup&dateStart=' . $todayStr . '&dateEnd=' . $todayStr . '&machno=SHIB-01');
        $histSmBody = (string)($rHistSm['body'] ?? '');
        $histSmOk = ($rHistSm['code'] === 200
            && strpos($histSmBody, 'data-cols-per-day="8"') !== false
            && strpos($histSmBody, 'SEARCH HEIGHT') !== false
            && strpos($histSmBody, '147') !== false
            && strpos($histSmBody, '148') !== false
            && strpos($histSmBody, 'OVERFLOW_NOTE_OK') !== false);

        $rXlsSm = $this->httpRequest('GET', '/history/exportExcel?typeProcess=startup&device=tst9&process=tst9-s-fbstartup&dateStart=' . $todayStr . '&dateEnd=' . $todayStr . '&machno=SHIB-01');
        $xlsSmOk = false;
        if ($rXlsSm['code'] === 200 && strlen($rXlsSm['body']) > 2000 && substr($rXlsSm['body'], 0, 2) === 'PK') {
            $tmpXlsSm = WRITEPATH . 'logs' . DIRECTORY_SEPARATOR . 'tmp_sm_verify.xlsx';
            file_put_contents($tmpXlsSm, $rXlsSm['body']);
            try {
                $spSm = \PhpOffice\PhpSpreadsheet\IOFactory::load($tmpXlsSm);
                $shSm = $spSm->getActiveSheet();
                $found147 = false;
                $found148 = false;
                $foundNote = false;
                $foundHeadB = false;
                $hiR = $shSm->getHighestRow();
                $hiC = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($shSm->getHighestColumn());
                for ($rr = 1; $rr <= $hiR; $rr++) {
                    for ($cc = 1; $cc <= $hiC; $cc++) {
                        $vCell = trim((string)$shSm->getCell(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($cc) . $rr)->getValue());
                        if ($vCell === '147') $found147 = true;
                        if ($vCell === '148') $found148 = true;
                        if ($vCell === 'OVERFLOW_NOTE_OK') $foundNote = true;
                        if ($vCell === 'Head B') $foundHeadB = true;
                    }
                }
                // Lebar halaman Excel 8 kol x 4 hari = 32 data cols + 3 identity + 1 margin A = 36 kolom!
                $xlsSmOk = ($found147 && $found148 && $foundNote && $foundHeadB && $hiC === 36);
            } catch (\Throwable $eSmX) {
                $xlsSmOk = false;
            }
            @unlink($tmpXlsSm);
        }

        $rHcSm = $this->httpRequest('GET', '/form-builder/export-hardcode?revision_id=' . $sbStRevId);
        $jHcSm = json_decode($rHcSm['body'], true);
        $tmpHcSmIn = WRITEPATH . 'logs' . DIRECTORY_SEPARATOR . 'tmp_hc_sm_in.php';
        $tmpHcSmHi = WRITEPATH . 'logs' . DIRECTORY_SEPARATOR . 'tmp_hc_sm_hi.php';
        file_put_contents($tmpHcSmIn, (string)($jHcSm['input_code'] ?? ''));
        file_put_contents($tmpHcSmHi, (string)($jHcSm['history_code'] ?? ''));
        exec($phpBin . ' -l ' . escapeshellarg($tmpHcSmIn) . ' 2>&1', $oSm1, $rcSmIn);
        exec($phpBin . ' -l ' . escapeshellarg($tmpHcSmHi) . ' 2>&1', $oSm2, $rcSmHi);
        @unlink($tmpHcSmIn);
        @unlink($tmpHcSmHi);

        $ok13 = ($migSchemaOk && ($jSaveSm['status'] ?? '') === 'success' && ($jSave49['status'] ?? '') === 'success' && ($jSave50['status'] ?? '') === 'success'
            && $hasUnlimitedPar50 && $vbSmOk && $inpSmOk && $unlimitedRoundTripOk && $histSmOk && $xlsSmOk && $rcSmIn === 0 && $rcSmHi === 0);
        $this->record(
            'TC-FMB-13',
            'Form Builder & Startup',
            'Thinker (Unlimited parXXX & Sub-Matriks 8×5 ala SL-WB-002)',
            'Unlimited Parameter (`par001`–`par050` Hybrid Native + `extra_params` JSON) & Sub-Matriks 2-Tingkat 8×5 di Visual, Input, History, Excel 32-Kolom, & Hardcode',
            'Simpan 50 param + Sub-Matriks 8×5 -> Submit Startup `par001..par050` -> Cek `extra_params`, History, `.xlsx` (4 hari/hal = 36 col), & `php -l` Hardcode',
            '8 Item + Sub-Matriks `LD/MS1/MS2/PD [Head A|B]` × 5 Baris + `par049` + `par050`',
            '50 parameter tersimpan tanpa limit, `par047..par050` tersimpan di JSON & ter-hydrate utuh, Excel 36 kolom presisi, Hardcode valid',
            sprintf('Par50=%s, RoundTrip=%s, Hist=%s, Excel36Col=%s, Hardcode=%s', $hasUnlimitedPar50 ? 'OK' : 'ERR', $unlimitedRoundTripOk ? 'OK' : 'ERR', $histSmOk ? 'OK' : 'ERR', $xlsSmOk ? 'OK' : 'ERR', ($rcSmIn === 0 && $rcSmHi === 0) ? 'OK' : 'ERR'),
            $ok13,
            $t0
        );

        // TC-FMB-14: Thinker (SmartFormImporter Auto-Detect Sub-Matriks SL-WB-002 & 3-Tingkat SL-FT-010)
        $t0 = microtime(true);
        $slWb002Csv = implode("\n", [
            'No,Start Up Check Item,,,Standard,,,Hasil Start Up,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,',
            '1.0,Checking of gold wire route,,,Lap dan bersihkan wire guide,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,',
            ',(Pemeriksaan rute gold wire),,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,',
            '2.0,@ Checking of air pressure,,,-75 ~ -25 KPa,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,',
            '5.0,@ Checking of bonding parameter,,,LD,MS,PD,LD,,MS 1,,MS 2,,PD,,LD,,MS 1,,MS 2,,PD,',
            ',,,,,,,Head A,Head B,Head A,Head B,Head A,Head B,Head A,Head B,Head A,Head B,Head A,Head B,Head A,Head B,Head A,Head B',
            ',(Memeriksa parameter bonding),,,SEARCH HEIGHT,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,',
            ',,,,SEARCH SPEED,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,',
            ',,,,POWER,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,',
            ',,,,TIME,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,',
            ',,,,FORCE,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,',
            ',,,,Lihat Note dibawah.,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,',
            '6.0,Cleaning of machine,,,Bersihkan mesin,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,,',
        ]);
        $tmpWb002 = WRITEPATH . 'logs' . DIRECTORY_SEPARATOR . 'tmp_sl_wb_002.csv';
        file_put_contents($tmpWb002, $slWb002Csv);
        $parsedWb002 = $importer->parseUploadedFile($tmpWb002, 'csv', 'startup');
        @unlink($tmpWb002);

        $wbSmParent = null;
        $wbSmCellCnt = 0;
        foreach (($parsedWb002['items'] ?? []) as $itW) {
            if (($itW['tipe_input'] ?? '') === 'sub_matrix' && !empty($itW['matrix_config'])) {
                $wbSmParent = $itW;
            }
            if (!empty($itW['posisi_grid'])) {
                $wbSmCellCnt++;
            }
        }
        $wbSmCfgDecoded = $wbSmParent ? json_decode((string)$wbSmParent['matrix_config'], true) : null;
        $wb002AutoOk = ($wbSmParent !== null
            && is_array($wbSmCfgDecoded)
            && count($wbSmCfgDecoded['columns'] ?? []) === 8
            && $wbSmCellCnt === 40);

        $slFt010Csv = implode("\n", [
            'No,Start up Check Item,,Standard,,Hasil Start Up,,,,,,',
            '1.0,@Air Pressure,,0.4~0.6 MPa,,,,,,,,',
            '2.0,*Standard Sample Measurement,,Ukur standard sample pada setiap holder,1.0,,,,,,,',
            ',,,,2.0,,,,,,,',
            ',*(Pengukuran Standard Sample),,,3.0,,,,,,,',
            ',,,,4.0,,,,,,,',
        ]);
        $tmpFt010 = WRITEPATH . 'logs' . DIRECTORY_SEPARATOR . 'tmp_sl_ft_010.csv';
        file_put_contents($tmpFt010, $slFt010Csv);
        $parsedFt010 = $importer->parseUploadedFile($tmpFt010, 'csv', 'startup');
        @unlink($tmpFt010);

        $ftHolders = 0;
        foreach (($parsedFt010['items'] ?? []) as $itF) {
            if (in_array(trim((string)($itF['nama_parameter'] ?? '')), ['1.0', '2.0', '3.0', '4.0'], true) && !empty($itF['parent_urutan'])) {
                $ftHolders++;
            }
        }
        $ft010AutoOk = ($ftHolders === 4);

        $ok14 = ($wb002AutoOk && $ft010AutoOk);
        $this->record(
            'TC-FMB-14',
            'Form Builder',
            'Thinker (Smart Importer Sub-Matriks & 3-Tingkat)',
            'Smart Import Auto-Deteksi Sub-Matriks 2-Tingkat `SL-WB-002` (8×5 = 40 Sel) & Hirarki 3-Tingkat `SL-FT-010`',
            'Parse CSV mentah `SL-WB-002` & `SL-FT-010` lewat `SmartFormImporter::parseUploadedFile()`',
            'CSV `SL-WB-002` (`LD/MS1/MS2/PD Head A/B` × 5 baris) & `SL-FT-010` (Holder `1.0–4.0`)',
            '`SL-WB-002` terdeteksi sebagai Sub-Matriks 8 kolom × 5 baris (40 sel) dan `SL-FT-010` 4 holder tersambung utuh',
            sprintf('SL-WB-002(Cols=%d,Cells=%d), SL-FT-010(Holders=%d)', count($wbSmCfgDecoded['columns'] ?? []), $wbSmCellCnt, $ftHolders),
            $ok14,
            $t0
        );

        // TC-FMB-15: Regresi BUG-01 - Validasi Batas Toleransi Terbalik (batas_min > batas_max, negatif, rentang_ganda, satuan_opsi)
        $t0 = microtime(true);
        $rInvPos = $this->httpRequest('POST', '/form-builder/save-tree', [
            'revision_id' => $sbRev1Id,
            'tree_json'   => json_encode([
                'nama_parameter' => 'Uji Batas Terbalik Positif',
                'jenis_elemen'   => 'input',
                'tipe_input'     => 'number',
                'batas_min'      => '100',
                'batas_max'      => '50',
                'urutan'         => 90,
                'children'       => [],
            ]),
        ]);
        $rInvNeg = $this->httpRequest('POST', '/form-builder/save-tree', [
            'revision_id' => $sbRev1Id,
            'tree_json'   => json_encode([
                'nama_parameter' => 'Uji Batas Terbalik Negatif',
                'jenis_elemen'   => 'input',
                'tipe_input'     => 'number',
                'batas_min'      => '-50',
                'batas_max'      => '-80',
                'urutan'         => 91,
                'children'       => [],
            ]),
        ]);
        $rInvRg = $this->httpRequest('POST', '/form-builder/save-tree', [
            'revision_id' => $sbRev1Id,
            'tree_json'   => json_encode([
                'nama_parameter' => 'Uji Rentang Ganda Terbalik',
                'jenis_elemen'   => 'input',
                'tipe_input'     => 'number',
                'rentang_ganda'  => '10,5,20,30',
                'urutan'         => 92,
                'children'       => [],
            ]),
        ]);
        $rInvUnit = $this->httpRequest('POST', '/form-builder/save-tree', [
            'revision_id' => $sbRev1Id,
            'tree_json'   => json_encode([
                'nama_parameter' => 'Uji Satuan Opsi Terbalik',
                'jenis_elemen'   => 'input',
                'tipe_input'     => 'number',
                'satuan_opsi'    => [['unit' => 'mm', 'min' => '5', 'max' => '2']],
                'urutan'         => 93,
                'children'       => [],
            ]),
        ]);
        $rOkEq = $this->httpRequest('POST', '/form-builder/save-tree', [
            'revision_id' => $sbRev1Id,
            'tree_json'   => json_encode([
                'nama_parameter' => 'Uji Batas Sama Valid',
                'jenis_elemen'   => 'input',
                'tipe_input'     => 'number',
                'batas_min'      => '50',
                'batas_max'      => '50',
                'urutan'         => 94,
                'children'       => [],
            ]),
        ]);
        $rOkNeg = $this->httpRequest('POST', '/form-builder/save-tree', [
            'revision_id' => $sbRev1Id,
            'tree_json'   => json_encode([
                'nama_parameter' => 'Uji Batas Negatif Valid',
                'jenis_elemen'   => 'input',
                'tipe_input'     => 'number',
                'batas_min'      => '-80',
                'batas_max'      => '-50',
                'urutan'         => 95,
                'children'       => [],
            ]),
        ]);
        $jInvPos  = json_decode($rInvPos['body'], true);
        $jInvNeg  = json_decode($rInvNeg['body'], true);
        $jInvRg   = json_decode($rInvRg['body'], true);
        $jInvUnit = json_decode($rInvUnit['body'], true);
        $jOkEq    = json_decode($rOkEq['body'], true);
        $jOkNeg   = json_decode($rOkNeg['body'], true);
        $badSaved = $db->table('form_parameters')
            ->where('revision_id', $sbRev1Id)
            ->whereIn('nama_parameter', ['Uji Batas Terbalik Positif', 'Uji Batas Terbalik Negatif', 'Uji Rentang Ganda Terbalik', 'Uji Satuan Opsi Terbalik'])
            ->countAllResults();
        $ok15 = (($jInvPos['status'] ?? '') === 'error'
            && ($jInvNeg['status'] ?? '') === 'error'
            && ($jInvRg['status'] ?? '') === 'error'
            && ($jInvUnit['status'] ?? '') === 'error'
            && ($jOkEq['status'] ?? '') === 'success'
            && ($jOkNeg['status'] ?? '') === 'success'
            && $badSaved === 0);
        $this->record(
            'TC-FMB-15',
            'Form Builder',
            'Thinker (Validation / BUG-01)',
            'Tolak Batas Toleransi Terbalik (`batas_min > batas_max`, Negatif, Rentang Ganda, Satuan Opsi) & Terima Batas Valid',
            'POST `/form-builder/save-tree` dengan 4 skenario terbalik & 2 skenario valid (`50=50`, `-80..-50`)',
            '`100>50`, `-50>-80`, `10,5,20,30`, unit `5>2`, vs `50=50` & `-80..-50`',
            'Seluruh input terbalik ditolak (`status=error`, 0 masuk DB), sedangkan batas sama & negatif valid tersimpan',
            sprintf('InvPos=%s, InvNeg=%s, InvRg=%s, InvUnit=%s, OkEq=%s, OkNeg=%s, BadSaved=%d', $jInvPos['status'] ?? '?', $jInvNeg['status'] ?? '?', $jInvRg['status'] ?? '?', $jInvUnit['status'] ?? '?', $jOkEq['status'] ?? '?', $jOkNeg['status'] ?? '?', $badSaved),
            $ok15,
            $t0
        );

        // TC-FMB-16: Regresi BUG-02 - Tolak upRevisi() dari Mode Arsip (cegah duplikasi) & Sukses Atomik dari Revisi Aktif
        $t0       = microtime(true);
        $rUpArc   = $this->httpRequest('POST', '/form-builder/up-revisi', ['revision_id' => $sbRev0Id]);
        $jUpArc   = json_decode($rUpArc['body'], true);
        $cntRev1  = $db->table('form_revisions')->where('process_code', 'tst9-p-fbtest')->where('revisi', '1')->countAllResults();
        $rUpAct   = $this->httpRequest('POST', '/form-builder/up-revisi', ['revision_id' => $sbRev1Id]);
        $jUpAct   = json_decode($rUpAct['body'], true);
        $cntRev2  = $db->table('form_revisions')->where('process_code', 'tst9-p-fbtest')->where('revisi', '2')->countAllResults();
        $ok16     = (($jUpArc['status'] ?? '') === 'error'
            && $cntRev1 === 1
            && ($jUpAct['status'] ?? '') === 'success'
            && (string)($jUpAct['new_revisi'] ?? '') === '2'
            && $cntRev2 === 1);
        $this->record(
            'TC-FMB-16',
            'Form Builder',
            'Thinker (Integrity / BUG-02)',
            'Blokir `upRevisi()` dari Mode Arsip (Anti-Duplikasi Revisi) & Naik Revisi Atomik dari Revisi Aktif',
            'POST `/form-builder/up-revisi` dengan `revision_id` Arsip (Rev 0) lalu Revisi Aktif (Rev 1)',
            '`tst9-p-fbtest` Rev `0` (Arsip) vs Rev `1` (Aktif)',
            'Dari Arsip ditolak (`status=error`, Rev 1 tetap 1 baris); dari Aktif sukses membentuk Rev 2 secara atomik',
            sprintf('FromArchive=%s (Rev1Cnt=%d), FromActive=%s (Rev2Cnt=%d)', $jUpArc['status'] ?? '?', $cntRev1, $jUpAct['status'] ?? '?', $cntRev2),
            $ok16,
            $t0
        );

        // TC-FMB-17: Regresi BUG-03 - Anti Phantom Record Insert pada GET /form-builder/render-input & /form-builder/load
        $t0 = microtime(true);
        $db->table('form_revisions')->where('process_code', 'sqa-p-phantom99')->delete();
        $rPhGet  = $this->httpRequest('GET', '/form-builder/render-input?process=sqa-p-phantom99&doc_type=production');
        $rPhLoad = $this->httpRequest('POST', '/form-builder/load', ['process' => 'sqa-p-phantom99', 'doc_type' => 'production']);
        $rPhHist = $this->httpRequest('GET', '/history/revisions?process=sqa-p-phantom99&type=production');
        $phCnt   = $db->table('form_revisions')->where('process_code', 'sqa-p-phantom99')->countAllResults();
        $rValidR = $this->httpRequest('GET', '/form-builder/render-input?process=sl56-p-ldsm&doc_type=production');
        $jPhGet  = json_decode($rPhGet['body'], true);
        $jValidR = json_decode($rValidR['body'], true);
        $ok17    = ($rPhGet['code'] === 404
            && ($jPhGet['status'] ?? '') === 'error'
            && $rPhLoad['code'] === 404
            && $rPhHist['code'] === 200
            && $phCnt === 0
            && $rValidR['code'] === 200
            && ($jValidR['status'] ?? '') === 'success');
        $this->record(
            'TC-FMB-17',
            'Form Builder',
            'Thinker (Idempotency / BUG-03)',
            'Pencegahan Phantom Record Insert pada `render-input`, `load`, & `history/revisions` untuk Proses Fiktif',
            'GET `/form-builder/render-input?process=sqa-p-phantom99`, POST `/form-builder/load`, GET `/history/revisions`, & proses valid `sl56-p-ldsm`',
            '`sqa-p-phantom99` (fiktif) vs `sl56-p-ldsm` (valid)',
            'Proses fiktif -> HTTP 404 & 0 baris tersisip di `form_revisions`; proses valid -> HTTP 200 `success`',
            sprintf('PhantomGet=HTTP %d, PhantomLoad=HTTP %d, DbRows=%d, ValidGet=HTTP %d', $rPhGet['code'], $rPhLoad['code'], $phCnt, $rValidR['code']),
            $ok17,
            $t0
        );

        // Bersihkan sandbox tst9-p-fbtest & tst9-s-fbstartup segera setelah selesai
        $db->table('startup')->where('process', 'tst9-s-fbstartup')->delete();
        $db->table('proses')->where('process_code', 'tst9-s-fbstartup')->delete();
        $cleanupRevs = $db->table('form_revisions')->whereIn('process_code', ['tst9-p-fbtest', 'tst9-s-fbstartup'])->get()->getResultArray();
        if (!empty($cleanupRevs)) {
            $cIds = array_column($cleanupRevs, 'id');
            $db->table('form_parameters')->whereIn('revision_id', $cIds)->delete();
            $db->table('form_revisions')->whereIn('id', $cIds)->delete();
        }
    }

    private function runUtilitiesAndThinkerTimeTests(): void
    {
        // TC-UTL-01: Smoke - Halaman Log Activity & Simulasi Data Cleansing
        $t0   = microtime(true);
        $rLog = $this->httpRequest('GET', '/log-activity');
        $rCln = $this->httpRequest('GET', '/cleansing');
        $rShc = $this->httpRequest('GET', '/cleansing/shiftc');
        $ok   = ($rLog['code'] === 200 && !$this->hasPhpError($rLog['body'])
            && $rCln['code'] === 200 && !$this->hasPhpError($rCln['body'])
            && $rShc['code'] === 200 && !$this->hasPhpError($rShc['body']));
        $this->record(
            'TC-UTL-01',
            'Utilities & Audit',
            'Smoke Test',
            'Buka Halaman Log Activity, Preview Cleansing Mesin, & Preview Penyelarasan Shift C',
            'GET `/log-activity`, `/cleansing`, `/cleansing/shiftc`',
            '-',
            'Ketiga halaman utilitas tampil HTTP 200 dalam mode simulasi aman tanpa mengubah database',
            "Log={$rLog['code']}, Cleansing={$rCln['code']}, ShiftC={$rShc['code']}",
            $ok,
            $t0
        );

        // TC-UTL-02: Thinker (Time Simulation) - Logika Tanggal Kerja Operasional Shift C (< 08:00 WIB Mundur H-1 & Anti Double-Shift Backdate)
        $t0        = microtime(true);
        $todayDate = date('Y-m-d');
        $yestDate  = date('Y-m-d', strtotime('-1 day'));
        $backDate  = date('Y-m-d', strtotime('-5 days'));
        $wd1 = calculateWorkDate($todayDate . ' 02:30:00', 'C'); // Dini hari Shift C -> harus mundur ke H-1
        $wd2 = calculateWorkDate($todayDate . ' 07:59:59', '3'); // Batas akhir serah terima Shift 3/C (< 08:00) -> harus mundur ke H-1
        $wd3 = calculateWorkDate($todayDate . ' 08:00:00', 'C'); // Tepat jam 08:00 -> sudah hari ini
        $wd4 = calculateWorkDate($todayDate . ' 02:30:00', 'A'); // Shift A -> tetap hari ini
        $wd5 = calculateWorkDate($backDate  . ' 02:30:00', 'C'); // Tanggal input lampau eksplisit (< today) -> jangan dimundurkan 2x

        // Simulasi batas cut-off Weekly Senin 06:59 (seperti SimulateWeekly)
        $monBefore = Time::parse('2026-11-23 06:59:00');
        $monAfter  = Time::parse('2026-11-23 07:00:00');
        $isPrevWeekBefore = ((int)$monBefore->format('N') === 1 && ((int)$monBefore->format('H') < 6 || ((int)$monBefore->format('H') === 6 && (int)$monBefore->format('i') <= 59)));
        $isPrevWeekAfter  = ((int)$monAfter->format('N') === 1 && ((int)$monAfter->format('H') < 6 || ((int)$monAfter->format('H') === 6 && (int)$monAfter->format('i') <= 59)));

        $ok = ($wd1 === $yestDate
            && $wd2 === $yestDate
            && $wd3 === $todayDate
            && $wd4 === $todayDate
            && $wd5 === $backDate
            && $isPrevWeekBefore === true
            && $isPrevWeekAfter === false);
        $this->record(
            'TC-UTL-02',
            'Utilities & Workdate',
            'Thinker (Boundary Time)',
            'Simulasi Batas Waktu Operasional Shift C (`00:00-07:59` Mundur H-1, Anti Double-Shift) & Cut-Off Senin `06:59`',
            'Uji `calculateWorkDate()` & cut-off `Time::parse()` pada batas detik `07:59:59` vs `08:00:00` + tanggal lampau',
            '`02:30 (C)`, `07:59:59 (3)`, `08:00:00 (C)`, Backdate `-5d (C)`, Senin `06:59` vs `07:00`',
            "Shift C `< 08:00` hari ini mundur H-1 (`{$yestDate}`), `>= 08:00` tetap `{$todayDate}`, backdate tetap `{$backDate}`, Senin `06:59` masuk minggu sebelumnya",
            "02:30C={$wd1}, 07:59C={$wd2}, 08:00C={$wd3}, Back={$wd5}, Mon06:59=" . ($isPrevWeekBefore ? 'PrevWeek' : 'CurrWeek'),
            $ok,
            $t0
        );

        // TC-AUTH-06: Smoke - Logout & Penghancuran Session
        $t0   = microtime(true);
        $rOut = $this->httpRequest('GET', '/logout', [], false);
        $rChk = $this->httpRequest('GET', '/input', [], false);
        $ok   = (in_array($rOut['code'], [302, 303], true) && in_array($rChk['code'], [302, 303], true));
        $this->record(
            'TC-AUTH-06',
            'Authentication',
            'Smoke Test',
            'Proses Logout & Verifikasi Session Dihancurkan',
            'GET `/logout` -> coba akses ulang GET `/input`',
            'Session aktif di-logout',
            'Redirect ke `/login` & akses ulang ke `/input` kembali ditolak (HTTP 302)',
            "LogoutHTTP={$rOut['code']}, ReAccessInputHTTP={$rChk['code']}",
            $ok,
            $t0
        );
    }

    // =========================================================================
    // INFRASTRUKTUR SERVER LOKAL, CURL CLIENT, CLEANUP, & GENERATOR MARKDOWN
    // =========================================================================

    private function prepareTargetServer(): void
    {
        $customUrl = CLI::getOption('url');
        if ($customUrl) {
            $this->baseUrl = rtrim((string)$customUrl, '/');
            return;
        }

        // Nyalakan temporary PHP built-in server dengan baseURL konsisten agar redirect session 100% akurat
        $port    = 8099;
        $host    = '127.0.0.1';
        $phpBin  = escapeshellarg(PHP_BINARY);
        $docroot = escapeshellarg(FCPATH);
        $rewrite = escapeshellarg(SYSTEMPATH . 'rewrite.php');
        $cmd     = "{$phpBin} -S {$host}:{$port} -t {$docroot} {$rewrite}";

        $env = $_ENV;
        foreach ($_SERVER as $k => $v) {
            if (is_string($v) && !isset($env[$k])) {
                $env[$k] = $v;
            }
        }
        $env['app.baseURL'] = "http://{$host}:{$port}/";

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['file', WRITEPATH . 'logs' . DIRECTORY_SEPARATOR . 'smoke_server.log', 'a'],
            2 => ['file', WRITEPATH . 'logs' . DIRECTORY_SEPARATOR . 'smoke_server.log', 'a'],
        ];

        $this->serverProc = proc_open($cmd, $descriptors, $pipes, ROOTPATH, $env);
        $this->baseUrl    = "http://{$host}:{$port}";

        // Tunggu hingga port siap menerima koneksi (maks 5 detik)
        for ($i = 0; $i < 25; $i++) {
            $fp = @fsockopen($host, $port, $errno, $errstr, 0.2);
            if ($fp) {
                fclose($fp);
                return;
            }
            usleep(200000);
        }
    }

    private function stopTargetServer(): void
    {
        if (is_resource($this->serverProc)) {
            $status = proc_get_status($this->serverProc);
            if (!empty($status['running']) && !empty($status['pid'])) {
                if (stripos(PHP_OS, 'WIN') === 0) {
                    @exec('taskkill /F /T /PID ' . (int)$status['pid'] . ' >NUL 2>&1');
                } else {
                    @proc_terminate($this->serverProc, 9);
                }
            }
            @proc_close($this->serverProc);
            $this->serverProc = null;
        }
        $srvLog = WRITEPATH . 'logs' . DIRECTORY_SEPARATOR . 'smoke_server.log';
        if (is_file($srvLog)) {
            @unlink($srvLog);
        }
    }

    private function httpRequest(string $method, string $path, array $data = [], bool $followLocation = true, int $hops = 0): array
    {
        $url = str_starts_with($path, 'http') ? $path : ($this->baseUrl . '/' . ltrim($path, '/'));
        $ch  = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_COOKIEJAR, $this->cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $this->cookieFile);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));

        if (in_array(strtoupper($method), ['POST', 'PUT', 'PATCH'], true)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        }

        $body        = (string)curl_exec($ch);
        $code        = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $redirectUrl = (string)curl_getinfo($ch, CURLINFO_REDIRECT_URL);
        curl_close($ch);

        if ($followLocation && in_array($code, [301, 302, 303, 307, 308], true) && $redirectUrl !== '' && $hops < 5) {
            // Normalisasi host redirect (misal localhost:8080 dari .env) kembali ke target server aktif
            $parsed = parse_url($redirectUrl);
            $nextPath = ($parsed['path'] ?? '/') . (isset($parsed['query']) ? '?' . $parsed['query'] : '');
            return $this->httpRequest('GET', $nextPath, [], true, $hops + 1);
        }

        return [
            'code'         => $code,
            'body'         => $body,
            'redirect_url' => $redirectUrl,
        ];
    }

    private function hasPhpError(string $body): bool
    {
        $patterns = [
            'Fatal error:',
            'Parse error:',
            'Uncaught Error',
            'CodeIgniter\\Exceptions\\CriticalError',
            'CodeIgniter\\Database\\Exceptions\\DatabaseException',
            'Whoops!',
        ];
        foreach ($patterns as $p) {
            if (stripos($body, $p) !== false) {
                return true;
            }
        }
        return false;
    }

    private function cleanupTestArtifacts($db): void
    {
        try {
            $db->table('production')->where('lotno', 'SMOKE-TEST-LOT-999')->delete();
            $db->table('startup')->where('lotno', 'SMOKE-TEST-LOT-999')->delete();
            $db->table('startup')->where('process', 'tst9-s-fbstartup')->delete();
            $db->table('proses')->where('process_code', 'tst9-s-fbstartup')->delete();
            $db->table('foregoing')->where('lotno', 'SMOKE-TEST-LOT-999')->delete();
            $db->table('device')->where('code', 'tst9')->delete();
            $db->table('machine_list')->where('machine_name', 'MCH-SMOKE-99')->delete();
            $db->table('model_list')->where('model_name', 'MDL-SMOKE-99')->delete();
            $sbRevs = $db->table('form_revisions')->whereIn('process_code', ['tst9-p-fbtest', 'tst9-s-fbstartup'])->get()->getResultArray();
            if (!empty($sbRevs)) {
                $sbIds = array_column($sbRevs, 'id');
                $db->table('form_parameters')->whereIn('revision_id', $sbIds)->delete();
                $db->table('form_revisions')->whereIn('id', $sbIds)->delete();
            }
            $db->table('log_activity')
                ->groupStart()
                    ->like('activity', 'Test Smoke')
                    ->orLike('activity', 'MCH-SMOKE-99')
                    ->orLike('activity', 'MDL-SMOKE-99')
                    ->orWhere('table_name', 'tst9-p-fbtest')
                    ->orWhere('table_name', 'tst9-s-fbstartup')
                ->groupEnd()
                ->delete();

            // Bersihkan direktori kosong layout/tst9 yang dibuat oleh DeviceModel::addDevice
            $tstLayoutDir = APPPATH . 'Views' . DIRECTORY_SEPARATOR . 'layout' . DIRECTORY_SEPARATOR . 'tst9';
            if (is_dir($tstLayoutDir)) {
                $it = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($tstLayoutDir, \FilesystemIterator::SKIP_DOTS),
                    \RecursiveIteratorIterator::CHILD_FIRST
                );
                foreach ($it as $item) {
                    if ($item->isDir()) {
                        @rmdir($item->getRealPath());
                    } else {
                        @unlink($item->getRealPath());
                    }
                }
                @rmdir($tstLayoutDir);
            }
        } catch (\Throwable $e) {
            // Abaikan jika ada tabel opsional yang tidak tersedia
        }
    }

    private function record(
        string $id,
        string $module,
        string $methodType,
        string $scenario,
        string $steps,
        string $testData,
        string $expected,
        string $actual,
        bool $passed,
        float $t0
    ): void {
        $ms     = (int)round((microtime(true) - $t0) * 1000);
        $status = $passed ? 'PASS' : 'FAIL';

        $this->results[] = [
            'id'          => $id,
            'module'      => $module,
            'method_type' => $methodType,
            'scenario'    => $scenario,
            'steps'       => $steps,
            'test_data'   => $testData,
            'expected'    => $expected,
            'actual'      => $actual,
            'duration_ms' => $ms,
            'status'      => $status,
        ];

        $badgeColor = $passed ? 'green' : 'red';
        CLI::write(
            sprintf('[%s] %-10s | %-22s | %-22s | %s (%d ms)', $status, $id, $module, $methodType, $scenario, $ms),
            $badgeColor
        );
    }

    private function escMd(string $txt): string
    {
        return str_replace(['|', "\r\n", "\n"], ['\\|', ' ', ' '], trim($txt));
    }

    private function buildMarkdownReport(): string
    {
        $total   = count($this->results);
        $passed  = count(array_filter($this->results, static fn($r) => $r['status'] === 'PASS'));
        $failed  = $total - $passed;
        $rate    = $total > 0 ? round(($passed / $total) * 100, 2) : 0;
        $totalMs = array_sum(array_column($this->results, 'duration_ms'));
        $nowStr  = date('d F Y H:i:s');

        $smokeCount   = count(array_filter($this->results, static fn($r) => stripos($r['method_type'], 'Smoke') !== false));
        $thinkerCount = $total - $smokeCount;

        $md   = [];
        $md[] = '# LAPORAN BLACKBOX TESTING OTOMATIS (SMOKE TEST & THINKER)';
        $md[] = '';
        $md[] = '> **Sistem**: Checksheet Management System & Dynamic Form Builder (PT. Foxconn Technologies Indonesia)  ';
        $md[] = '> **Command Runner**: `php spark test:blackbox` (`app/Commands/BlackboxTest.php`)  ';
        $md[] = '> **Metode Pengujian**: Kombinasi **Smoke Testing** (Verifikasi Fungsi Inti) & **Thinker / Exploratory Testing** (Skenario Negatif, Batas Waktu, Keamanan, End-to-End State, & Code Linting)  ';
        $md[] = "> **Waktu Eksekusi**: {$nowStr} WIB  ";
        $md[] = "> **Ringkasan Hasil**: **{$passed} / {$total} PASS ({$rate}%)** | Fail: **{$failed}** | Smoke Test: **{$smokeCount}** | Thinker Test: **{$thinkerCount}** | Total Durasi: **{$totalMs} ms**";
        $md[] = '';
        $md[] = '---';
        $md[] = '';
        $md[] = '## RINGKASAN PER MODUL';
        $md[] = '';
        $md[] = '| Modul | Total Test Case | Smoke Test | Thinker Test | Pass | Fail | Status Modul |';
        $md[] = '| :--- | :---: | :---: | :---: | :---: | :---: | :---: |';

        $byModule = [];
        foreach ($this->results as $r) {
            $m = $r['module'];
            if (!isset($byModule[$m])) {
                $byModule[$m] = ['total' => 0, 'smoke' => 0, 'thinker' => 0, 'pass' => 0, 'fail' => 0];
            }
            $byModule[$m]['total']++;
            if (stripos($r['method_type'], 'Smoke') !== false) {
                $byModule[$m]['smoke']++;
            } else {
                $byModule[$m]['thinker']++;
            }
            if ($r['status'] === 'PASS') {
                $byModule[$m]['pass']++;
            } else {
                $byModule[$m]['fail']++;
            }
        }

        foreach ($byModule as $modName => $stat) {
            $stBadge = $stat['fail'] === 0 ? 'PASS' : 'FAIL';
            $md[]    = sprintf(
                '| **%s** | %d | %d | %d | %d | %d | **%s** |',
                $this->escMd($modName),
                $stat['total'],
                $stat['smoke'],
                $stat['thinker'],
                $stat['pass'],
                $stat['fail'],
                $stBadge
            );
        }

        $md[] = '';
        $md[] = '---';
        $md[] = '';
        $md[] = '## TABEL DETAIL SKENARIO & HASIL EKSEKUSI (SIAP COPY-PASTE KE EXCEL / SPREADSHEET)';
        $md[] = '';
        $md[] = '| Test ID | Modul | Metode Uji | Skenario Pengujian | Endpoint / Langkah Uji | Data Uji | Hasil yang Diharapkan | Hasil Aktual (Otomatis) | Waktu (ms) | Status |';
        $md[] = '| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :---: | :---: |';

        foreach ($this->results as $r) {
            $md[] = sprintf(
                '| **%s** | %s | %s | %s | %s | %s | %s | %s | %d | **%s** |',
                $this->escMd($r['id']),
                $this->escMd($r['module']),
                $this->escMd($r['method_type']),
                $this->escMd($r['scenario']),
                $this->escMd($r['steps']),
                $this->escMd($r['test_data']),
                $this->escMd($r['expected']),
                $this->escMd($r['actual']),
                $r['duration_ms'],
                $r['status']
            );
        }

        $md[] = '';
        $md[] = '---';
        $md[] = '';
        $md[] = '## CARA MENJALANKAN ULANG DI TERMINAL';
        $md[] = '```powershell';
        $md[] = 'php spark test:blackbox';
        $md[] = '```';
        $md[] = 'Seluruh data transaksi dan master sementara (`SMOKE-TEST-LOT-999`, `tst9`, `MCH-SMOKE-99`, `MDL-SMOKE-99`) dibersihkan kembali secara otomatis di akhir pengujian sehingga database tetap bersih.';
        $md[] = '';

        return implode("\n", $md);
    }
}
